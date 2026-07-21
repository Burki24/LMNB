<?php

declare(strict_types=1);

class LMNBKonfigurator extends IPSModuleStrict
{
    private const DATA_ID_REQUEST = '{A3E591AB-BA98-EC5E-5698-65B05B4787C0}';
    private const API_MODULE_ID = '{CF4AA9A4-D86A-D71E-4C6D-78099CD7B5A7}';
    private const STATION_MODULE_ID = '{EBBF7B1F-2E14-D2C8-05A9-B0F4328799EF}';

    private const STATUS_API_ERROR = 200;
    private const STATUS_INVALID_RESPONSE = 201;
    private const STATUS_PARENT_MISSING = 202;

    public function Create(): void
    {
        parent::Create();

        $this->RegisterPropertyBoolean('ShowInactiveStations', false);
    }

    public function ReceiveData(string $JSONString): string
    {
        $this->SendDebug(__FUNCTION__, $JSONString, 0);

        return '';
    }

    public function ApplyChanges(): void
    {
        parent::ApplyChanges();

        $this->SetStatus($this->hasParent() ? IS_ACTIVE : self::STATUS_PARENT_MISSING);
    }

    public function GetCompatibleParents(): string
    {
        return '{"type":"require","moduleIDs":["' . self::API_MODULE_ID . '"]}';
    }

    public function GetConfigurationForm(): string
    {
        $values = [];
        $message = '';

        if (!$this->hasParent()) {
            $message = $this->Translate('No LMNB API splitter is connected. Please select or create an LMNB Api parent instance.');
            $this->SetStatus(self::STATUS_PARENT_MISSING);
        } else {
            try {
                $stations = $this->requestStations();
                $existingInstances = $this->getExistingStationInstances();
                $values = $this->buildConfiguratorValues($stations, $existingInstances);
                $this->SetStatus(IS_ACTIVE);
            } catch (UnexpectedValueException $exception) {
                $message = $exception->getMessage();
                $this->SetStatus(self::STATUS_INVALID_RESPONSE);
                $this->SendDebug(__FUNCTION__, $message, 0);
            } catch (Throwable $exception) {
                $message = $exception->getMessage();
                $this->SetStatus(self::STATUS_API_ERROR);
                $this->SendDebug(__FUNCTION__, sprintf('%s: %s', $exception::class, $message), 0);
            }
        }

        $elements = [
            [
                'type'    => 'Label',
                'caption' => 'Select the Berlin air quality monitoring stations to be created.'
            ],
            [
                'type'    => 'CheckBox',
                'name'    => 'ShowInactiveStations',
                'caption' => 'Show inactive/historical stations'
            ]
        ];

        if ($message !== '') {
            $elements[] = [
                'type'    => 'Label',
                'caption' => sprintf($this->Translate('The station list could not be loaded: %s'), $message)
            ];
        }

        $form = [
            'elements' => $elements,
            'actions'  => [
                [
                    'type'              => 'Configurator',
                    'name'              => 'Stations',
                    'caption'           => 'Monitoring stations',
                    'delete'            => true,
                    'discoveryInterval' => 60,
                    'sort'              => [
                        'column'    => 'code',
                        'direction' => 'ascending'
                    ],
                    'columns'           => [
                        [
                            'name'    => 'code',
                            'caption' => 'Station',
                            'width'   => '90px'
                        ],
                        [
                            'name'    => 'name',
                            'caption' => 'Name',
                            'width'   => 'auto'
                        ],
                        [
                            'name'    => 'stationType',
                            'caption' => 'Type',
                            'width'   => '120px'
                        ],
                        [
                            'name'    => 'activeState',
                            'caption' => 'Status',
                            'width'   => '90px'
                        ],
                        [
                            'name'    => 'euCode',
                            'caption' => 'EU code',
                            'width'   => '100px'
                        ],
                        [
                            'name'    => 'address',
                            'caption' => 'Address',
                            'width'   => '250px'
                        ],
                        [
                            'name'        => 'activeComponents',
                            'caption'     => 'Components',
                            'width'       => '100px',
                            'quickFilter' => false
                        ],
                        [
                            'name'        => 'measuringStart',
                            'caption'     => 'Measuring since',
                            'width'       => '120px',
                            'quickFilter' => false
                        ]
                    ],
                    'values'            => $values
                ]
            ],
            'status'   => [
                [
                    'code'    => self::STATUS_API_ERROR,
                    'icon'    => 'error',
                    'caption' => 'API communication error'
                ],
                [
                    'code'    => self::STATUS_INVALID_RESPONSE,
                    'icon'    => 'error',
                    'caption' => 'Invalid API response'
                ],
                [
                    'code'    => self::STATUS_PARENT_MISSING,
                    'icon'    => 'error',
                    'caption' => 'LMNB API splitter not connected'
                ]
            ]
        ];

        return $this->encodeForm($form);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function requestStations(): array
    {
        try {
            $request = json_encode(
                [
                    'DataID'    => self::DATA_ID_REQUEST,
                    'Command'   => 'GetStations',
                    'Parameters' => []
                ],
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
        } catch (JsonException $exception) {
            throw new RuntimeException('The API request could not be encoded.', 0, $exception);
        }

        if (!$this->hasParent()) {
            throw new RuntimeException('No LMNB API splitter is connected.');
        }

        $responseJson = $this->SendDataToParent($request);
        if (!is_string($responseJson) || $responseJson === '') {
            throw new RuntimeException('The API splitter did not return a valid response.');
        }

        try {
            $response = json_decode($responseJson, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new UnexpectedValueException('The API splitter returned invalid JSON.', 0, $exception);
        }

        if (!is_array($response) || array_is_list($response)) {
            throw new UnexpectedValueException('The API splitter response is not a JSON object.');
        }

        if (($response['Success'] ?? false) !== true) {
            $error = $response['Error'] ?? 'Unknown API error';
            throw new RuntimeException(is_string($error) ? $error : 'Unknown API error');
        }

        $stations = $response['Data'] ?? null;
        if (!is_array($stations) || !array_is_list($stations)) {
            throw new UnexpectedValueException('The station data is not a JSON array.');
        }

        return $stations;
    }

    /**
     * @return array<string, int>
     */
    private function getExistingStationInstances(): array
    {
        $instances = [];
        $parentID = $this->getParentID();

        foreach (IPS_GetInstanceListByModuleID(self::STATION_MODULE_ID) as $stationInstanceID) {
            if (!IPS_InstanceExists($stationInstanceID)) {
                continue;
            }

            $instance = IPS_GetInstance($stationInstanceID);
            if ((int) ($instance['ConnectionID'] ?? 0) !== $parentID) {
                continue;
            }

            try {
                $configuration = json_decode(
                    IPS_GetConfiguration($stationInstanceID),
                    true,
                    512,
                    JSON_THROW_ON_ERROR
                );
            } catch (JsonException $exception) {
                $this->SendDebug(
                    __FUNCTION__,
                    sprintf('Invalid configuration of station instance %d: %s', $stationInstanceID, $exception->getMessage()),
                    0
                );
                continue;
            }

            if (!is_array($configuration)) {
                continue;
            }

            $stationCode = $configuration['StationCode'] ?? null;
            if (!is_string($stationCode) || $stationCode === '') {
                continue;
            }

            if (isset($instances[$stationCode])) {
                $this->SendDebug(
                    __FUNCTION__,
                    sprintf('Multiple station instances use the code %s.', $stationCode),
                    0
                );
                continue;
            }

            $instances[$stationCode] = $stationInstanceID;
        }

        return $instances;
    }

    private function hasParent(): bool
    {
        $parentID = $this->getParentID();

        return $parentID > 0 && IPS_InstanceExists($parentID);
    }

    private function getParentID(): int
    {
        $instance = IPS_GetInstance($this->InstanceID);

        return (int) ($instance['ConnectionID'] ?? 0);
    }

    /**
     * @param list<array<string, mixed>> $stations
     * @param array<string, int>         $existingInstances
     *
     * @return list<array<string, mixed>>
     */
    private function buildConfiguratorValues(array $stations, array $existingInstances): array
    {
        $values = [];

        $showInactiveStations = $this->ReadPropertyBoolean('ShowInactiveStations');

        foreach ($stations as $station) {
            if (!is_array($station)) {
                $this->SendDebug(__FUNCTION__, 'A station entry is not a JSON object and was skipped.', 0);
                continue;
            }

            $code = $station['code'] ?? null;
            if (!is_string($code) || preg_match('/^[A-Za-z0-9_-]+$/', $code) !== 1) {
                $this->SendDebug(__FUNCTION__, 'A station without a valid code was skipped.', 0);
                continue;
            }

            $name = $this->stringValue($station['name'] ?? null, $code);
            $address = $this->normalizeWhitespace($this->stringValue($station['address'] ?? null));
            $active = ($station['active'] ?? false) === true;
            $instanceID = $existingInstances[$code] ?? 0;

            // Existing instances remain visible even if the station is now inactive.
            if (!$active && !$showInactiveStations && $instanceID === 0) {
                continue;
            }

            $activeComponents = $station['activeComponents'] ?? [];

            $values[] = [
                'code'             => $code,
                'name'             => $name,
                'stationType'      => $this->formatStationGroups($station['stationgroups'] ?? []),
                'activeState'      => $this->Translate($active ? 'Active' : 'Inactive'),
                'euCode'           => $this->stringValue($station['codeEu'] ?? null),
                'address'          => $address,
                'activeComponents' => is_array($activeComponents) ? count($activeComponents) : 0,
                'measuringStart'   => $this->formatDate($station['measuringStart'] ?? null),
                'instanceID'       => $instanceID,
                '_sortGroup'       => $active ? 0 : ($instanceID > 0 ? 1 : 2),
                'create'           => [
                    'moduleID'      => self::STATION_MODULE_ID,
                    'configuration' => [
                        'StationCode' => $code
                    ],
                    'name'          => $name,
                    'info'          => $address
                ]
            ];
        }

        usort(
            $values,
            static function (array $left, array $right): int {
                $groupComparison = ((int) $left['_sortGroup']) <=> ((int) $right['_sortGroup']);
                if ($groupComparison !== 0) {
                    return $groupComparison;
                }

                return strnatcasecmp((string) $left['code'], (string) $right['code']);
            }
        );

        foreach ($values as &$value) {
            unset($value['_sortGroup']);
        }
        unset($value);

        return $values;
    }

    private function formatStationGroups(mixed $groups): string
    {
        if (!is_array($groups)) {
            return '';
        }

        $labels = [];
        foreach ($groups as $group) {
            if (!is_string($group) || $group === '') {
                continue;
            }

            $label = match (strtolower($group)) {
                'background' => 'Background',
                'suburb'     => 'Suburb',
                'traffic'    => 'Traffic',
                default      => $group
            };

            $labels[] = $this->Translate($label);
        }

        return implode(', ', array_values(array_unique($labels)));
    }

    private function formatDate(mixed $value): string
    {
        if (!is_string($value) || $value === '') {
            return '';
        }

        try {
            return (new DateTimeImmutable($value))->format('d.m.Y');
        } catch (Exception) {
            return $value;
        }
    }

    private function normalizeWhitespace(string $value): string
    {
        $normalized = preg_replace('/\s+/u', ' ', trim($value));

        return is_string($normalized) ? $normalized : trim($value);
    }

    private function stringValue(mixed $value, string $fallback = ''): string
    {
        return is_string($value) ? $value : $fallback;
    }

    /**
     * @param array<string, mixed> $form
     */
    private function encodeForm(array $form): string
    {
        try {
            return json_encode(
                $form,
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
            );
        } catch (JsonException $exception) {
            $this->SendDebug(__FUNCTION__, $exception->getMessage(), 0);

            return '{"elements":[{"type":"Label","caption":"The configuration form could not be created."}],"actions":[],"status":[]}';
        }
    }
}
