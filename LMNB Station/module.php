<?php

declare(strict_types=1);

class LMNBStation extends IPSModuleStrict
{
    private const DATA_ID_REQUEST = '{A3E591AB-BA98-EC5E-5698-65B05B4787C0}';
    private const API_MODULE_ID = '{CF4AA9A4-D86A-D71E-4C6D-78099CD7B5A7}';

    private const TIMER_UPDATE = 'Update';
    private const TIMER_PARENT_CONNECTION = 'ParentConnection';
    private const PARENT_CONNECTION_DELAY_MS = 500;

    private const STATUS_INVALID_CONFIGURATION = 200;
    private const STATUS_PARENT_MISSING = 201;
    private const STATUS_API_ERROR = 202;
    private const STATUS_INVALID_RESPONSE = 203;

    /**
     * Components which are present in the station metadata but are not intended
     * as public air-quality values in this module.
     */
    private const TECHNICAL_CORES = [
        'mhtemp',
        'pns-d',
        'sq-vol10',
        'sq-vol25'
    ];

    /**
     * Human-readable fallback metadata. Values returned by /api/components
     * take precedence for unit, range and decimal places.
     *
     * @var array<string, array{caption: string, unit: string, min: float, max: float, decimalPoints: int}>
     */
    private const FALLBACK_COMPONENTS = [
        'pm10' => [
            'caption'       => 'Particulate matter PM10',
            'unit'          => 'µg/m³',
            'min'           => 0.0,
            'max'           => 100.0,
            'decimalPoints' => 0
        ],
        'pm2' => [
            'caption'       => 'Particulate matter PM2.5',
            'unit'          => 'µg/m³',
            'min'           => 0.0,
            'max'           => 60.0,
            'decimalPoints' => 0
        ],
        'no2' => [
            'caption'       => 'Nitrogen dioxide (NO₂)',
            'unit'          => 'µg/m³',
            'min'           => 0.0,
            'max'           => 300.0,
            'decimalPoints' => 0
        ],
        'no' => [
            'caption'       => 'Nitrogen monoxide (NO)',
            'unit'          => 'µg/m³',
            'min'           => 0.0,
            'max'           => 300.0,
            'decimalPoints' => 0
        ],
        'nox' => [
            'caption'       => 'Nitrogen oxides (NOₓ)',
            'unit'          => 'µg/m³',
            'min'           => 0.0,
            'max'           => 500.0,
            'decimalPoints' => 0
        ],
        'o3' => [
            'caption'       => 'Ozone (O₃)',
            'unit'          => 'µg/m³',
            'min'           => 0.0,
            'max'           => 200.0,
            'decimalPoints' => 0
        ],
        'co' => [
            'caption'       => 'Carbon monoxide (CO)',
            'unit'          => 'mg/m³',
            'min'           => 0.0,
            'max'           => 3.0,
            'decimalPoints' => 1
        ],
        'so2' => [
            'caption'       => 'Sulphur dioxide (SO₂)',
            'unit'          => 'µg/m³',
            'min'           => 0.0,
            'max'           => 50.0,
            'decimalPoints' => 0
        ],
        'chb' => [
            'caption'       => 'Benzene',
            'unit'          => 'µg/m³',
            'min'           => 0.0,
            'max'           => 10.0,
            'decimalPoints' => 1
        ],
        'cht' => [
            'caption'       => 'Toluene',
            'unit'          => 'µg/m³',
            'min'           => 0.0,
            'max'           => 20.0,
            'decimalPoints' => 1
        ],
        'ebc' => [
            'caption'       => 'Elemental carbon (EBC)',
            'unit'          => 'µg/m³',
            'min'           => 0.0,
            'max'           => 20.0,
            'decimalPoints' => 1
        ]
    ];

    /** @var list<string> */
    private const COMPONENT_ORDER = [
        'pm10',
        'pm2',
        'no2',
        'no',
        'nox',
        'o3',
        'co',
        'so2',
        'chb',
        'cht',
        'ebc'
    ];

    public function Create(): void
    {
        parent::Create();

        $this->RegisterPropertyString('StationCode', '');
        $this->RegisterPropertyInteger('UpdateInterval', 15);
        $this->RegisterPropertyString('Components', '[]');

        $this->RegisterAttributeString('StationMetadata', '{}');
        $this->RegisterAttributeString('ComponentMetadata', '[]');

        $this->RegisterTimer(
            self::TIMER_UPDATE,
            0,
            'LMNBST_UpdateValues($_IPS["TARGET"]);'
        );

        $this->RegisterTimer(
            self::TIMER_PARENT_CONNECTION,
            0,
            'IPS_ApplyChanges($_IPS["TARGET"]);'
        );
    }

    public function GetCompatibleParents(): string
    {
        return sprintf('{"type":"connect","moduleIDs":["%s"]}', self::API_MODULE_ID);
    }

    public function ReceiveData(string $JSONString): string
    {
        $this->SendDebug(__FUNCTION__, $JSONString, 0);

        return '';
    }

    public function MessageSink(int $TimeStamp, int $SenderID, int $Message, array $Data): void
    {
        switch ($Message) {
            case FM_CONNECT:
                $this->SendDebug(__FUNCTION__, 'LMNB API parent connected.', 0);
                $this->SetTimerInterval(self::TIMER_PARENT_CONNECTION, self::PARENT_CONNECTION_DELAY_MS);
                break;

            case FM_DISCONNECT:
                $this->SendDebug(__FUNCTION__, 'LMNB API parent disconnected.', 0);
                $this->SetTimerInterval(self::TIMER_UPDATE, 0);
                $this->SetTimerInterval(self::TIMER_PARENT_CONNECTION, 0);
                $this->SetStatus(self::STATUS_PARENT_MISSING);
                break;
        }
    }

    public function ApplyChanges(): void
    {
        parent::ApplyChanges();

        $this->RegisterMessage($this->InstanceID, FM_CONNECT);
        $this->RegisterMessage($this->InstanceID, FM_DISCONNECT);

        $this->SetTimerInterval(self::TIMER_UPDATE, 0);
        $this->SetTimerInterval(self::TIMER_PARENT_CONNECTION, 0);

        $stationCode = trim($this->ReadPropertyString('StationCode'));
        if (!$this->isValidCode($stationCode)) {
            $this->SetSummary('');
            $this->SetStatus(self::STATUS_INVALID_CONFIGURATION);
            return;
        }

        if (!$this->hasParent()) {
            $this->SetSummary($stationCode);
            $this->SetStatus(self::STATUS_PARENT_MISSING);
            return;
        }

        $apiAvailable = true;

        try {
            [$station, $componentDefinitions] = $this->loadContextFromApi($stationCode);
        } catch (Throwable $exception) {
            $apiAvailable = false;
            $this->SendDebug(__FUNCTION__, $exception->getMessage(), 0);

            $station = $this->readCachedStation();
            $componentDefinitions = $this->readCachedComponentDefinitions();

            if ($station === []) {
                $this->SetSummary($stationCode);
                $this->SetStatus($this->statusForException($exception));
                $this->setConfiguredTimer();
                return;
            }
        }

        $this->applyStationContext($station, $componentDefinitions);

        $stationActive = ($station['active'] ?? false) === true;
        $this->setStationActive($stationActive);

        if (!$stationActive) {
            $this->SetStatus(IS_INACTIVE);
            return;
        }

        $this->setConfiguredTimer();

        if (!$apiAvailable) {
            $this->SetStatus(self::STATUS_API_ERROR);
            return;
        }

        $this->SetStatus(IS_ACTIVE);

        if (IPS_GetKernelRunlevel() === KR_READY) {
            $this->UpdateValues();
        }
    }

    public function GetConfigurationForm(): string
    {
        try {
            $form = $this->loadFormTemplate();
        } catch (Throwable $exception) {
            $this->SendDebug(__FUNCTION__, sprintf('%s: %s', $exception::class, $exception->getMessage()), 0);

            return $this->encodeJson(
                [
                    'elements' => [
                        [
                            'type'    => 'Label',
                            'caption' => 'Invalid API response'
                        ]
                    ],
                    'actions' => [],
                    'status'  => []
                ],
                '{"elements":[],"actions":[],"status":[]}'
            );
        }

        $stationCode = trim($this->ReadPropertyString('StationCode'));
        $station = [];
        $componentDefinitions = [];
        $errorMessage = '';

        if (!$this->isValidCode($stationCode)) {
            $errorMessage = $this->Translate('The station code is missing or invalid.');
        } elseif (!$this->hasParent()) {
            $errorMessage = $this->Translate('No LMNB API splitter is connected. Please select or create an LMNB Api parent instance.');
        } else {
            try {
                [$station, $componentDefinitions] = $this->loadContextFromApi($stationCode);
            } catch (Throwable $exception) {
                $this->SendDebug(__FUNCTION__, $exception->getMessage(), 0);
                $errorMessage = sprintf(
                    $this->Translate('The station information could not be loaded: %s'),
                    $exception->getMessage()
                );
                $station = $this->readCachedStation();
                $componentDefinitions = $this->readCachedComponentDefinitions();
            }
        }

        $availableComponents = $this->buildAvailableComponents($station, $componentDefinitions);
        $componentRows = $this->buildComponentRows($availableComponents);
        $retainedVariableRows = $this->buildRetainedVariableRows($availableComponents);

        try {
            $this->setElementProperties(
                $form,
                'StationInformation',
                [
                    'visible' => $station !== [],
                    'items'   => $station !== [] ? $this->buildStationInformationElements($station) : []
                ]
            );

            $this->setElementProperties(
                $form,
                'FormMessage',
                [
                    'visible' => $errorMessage !== '',
                    'caption' => $errorMessage
                ]
            );

            $this->setElementProperties(
                $form,
                'NoComponents',
                [
                    'visible' => $componentRows === []
                ]
            );

            $this->setElementProperties(
                $form,
                'Components',
                [
                    'visible'  => $componentRows !== [],
                    'rowCount' => min(12, max(4, count($componentRows))),
                    'values'   => $componentRows
                ]
            );

            $this->setActionProperties(
                $form,
                'UpdateValues',
                [
                    'onClick' => 'echo LMNBST_UpdateValues($id) ? "' . addslashes($this->Translate('Values updated successfully.')) . '" : "' . addslashes($this->Translate('The values could not be updated. Please check the module status and debug output.')) . '";'
                ]
            );

            $this->setActionProperties(
                $form,
                'RetainedVariablesPanel',
                [
                    'visible' => $retainedVariableRows !== []
                ]
            );

            $this->setActionElementProperties(
                $form,
                'RetainedVariables',
                [
                    'rowCount' => min(12, max(2, count($retainedVariableRows))),
                    'values'   => $retainedVariableRows
                ]
            );
        } catch (Throwable $exception) {
            $this->SendDebug(__FUNCTION__, sprintf('%s: %s', $exception::class, $exception->getMessage()), 0);

            return $this->encodeJson(
                [
                    'elements' => [
                        [
                            'type'    => 'Label',
                            'caption' => 'Invalid API response'
                        ]
                    ],
                    'actions' => [],
                    'status'  => []
                ],
                '{"elements":[],"actions":[],"status":[]}'
            );
        }

        return $this->encodeJson($form, '{"elements":[],"actions":[],"status":[]}');
    }

    /**
     * @return array<string, mixed>
     */
    private function loadFormTemplate(): array
    {
        $formPath = __DIR__ . '/form.json';
        if (!is_file($formPath) || !is_readable($formPath)) {
            throw new RuntimeException('The form.json file could not be read.');
        }

        $formJson = file_get_contents($formPath);
        if (!is_string($formJson) || $formJson === '') {
            throw new RuntimeException('The form.json file could not be read.');
        }

        try {
            $form = json_decode($formJson, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new UnexpectedValueException('The form.json file contains invalid JSON.', 0, $exception);
        }

        if (!is_array($form) || array_is_list($form)) {
            throw new UnexpectedValueException('The form.json root element is not a JSON object.');
        }

        if (!isset($form['elements']) || !is_array($form['elements'])) {
            throw new UnexpectedValueException('The form.json file does not contain a valid elements section.');
        }

        if (!isset($form['actions']) || !is_array($form['actions'])) {
            throw new UnexpectedValueException('The form.json file does not contain a valid actions section.');
        }

        if (!isset($form['status']) || !is_array($form['status'])) {
            throw new UnexpectedValueException('The form.json file does not contain a valid status section.');
        }

        return $form;
    }

    /**
     * @param array<string, mixed> $form
     * @param array<string, mixed> $properties
     */
    private function setElementProperties(array &$form, string $name, array $properties): void
    {
        if (!isset($form['elements']) || !is_array($form['elements'])) {
            throw new UnexpectedValueException('The configuration form does not contain a valid elements section.');
        }

        if ($this->updateElementProperties($form['elements'], $name, $properties)) {
            return;
        }

        throw new UnexpectedValueException(sprintf('The form element %s was not found in form.json.', $name));
    }

    /**
     * @param array<int, mixed>    $elements
     * @param array<string, mixed> $properties
     */
    private function updateElementProperties(array &$elements, string $name, array $properties): bool
    {
        foreach ($elements as &$element) {
            if (!is_array($element)) {
                continue;
            }

            if (($element['name'] ?? null) === $name) {
                $element = array_replace($element, $properties);
                unset($element);

                return true;
            }

            if (isset($element['items']) && is_array($element['items']) && $this->updateElementProperties($element['items'], $name, $properties)) {
                unset($element);

                return true;
            }
        }
        unset($element);

        return false;
    }

    /**
     * @param array<string, mixed> $form
     * @param array<string, mixed> $properties
     */
    private function setActionProperties(array &$form, string $name, array $properties): void
    {
        if (!isset($form['actions']) || !is_array($form['actions'])) {
            throw new UnexpectedValueException('The configuration form does not contain a valid actions section.');
        }

        foreach ($form['actions'] as &$action) {
            if (!is_array($action) || ($action['name'] ?? null) !== $name) {
                continue;
            }

            $action = array_replace($action, $properties);
            unset($action);

            return;
        }
        unset($action);

        throw new UnexpectedValueException(sprintf('The form action %s was not found in form.json.', $name));
    }

    /**
     * @param array<string, mixed> $form
     * @param array<string, mixed> $properties
     */
    private function setActionElementProperties(array &$form, string $name, array $properties): void
    {
        if (!isset($form['actions']) || !is_array($form['actions'])) {
            throw new UnexpectedValueException('The configuration form does not contain a valid actions section.');
        }

        if ($this->updateElementProperties($form['actions'], $name, $properties)) {
            return;
        }

        throw new UnexpectedValueException(sprintf('The form action element %s was not found in form.json.', $name));
    }

    public function DeleteMeasurementVariable(string $Core): string
    {
        $core = strtolower(trim($Core));
        if (!$this->isValidCode($core)) {
            return $this->Translate('Invalid measuring component.');
        }

        $availableComponents = $this->buildAvailableComponents(
            $this->readCachedStation(),
            $this->readCachedComponentDefinitions()
        );
        $selectedComponents = $this->resolveSelectedComponents($availableComponents);

        if (isset($selectedComponents[$core])) {
            return $this->Translate('The variable is selected and cannot be deleted.');
        }

        $ident = $this->measurementIdent($core);
        if (!$this->variableExists($ident)) {
            return $this->Translate('The variable does not exist.');
        }

        try {
            $deleted = $this->UnregisterVariable($ident);
        } catch (Throwable $exception) {
            $this->SendDebug(__FUNCTION__, sprintf('%s: %s', $exception::class, $exception->getMessage()), 0);

            return $this->Translate('The variable could not be deleted. Please check the debug output.');
        }

        if (!$deleted || $this->variableExists($ident)) {
            return $this->Translate('The variable could not be deleted. Please check the debug output.');
        }

        $this->ReloadForm();

        return $this->Translate('The variable was deleted successfully.');
    }

    public function UpdateValues(): bool
    {
        $stationCode = trim($this->ReadPropertyString('StationCode'));
        if (!$this->isValidCode($stationCode)) {
            $this->SetStatus(self::STATUS_INVALID_CONFIGURATION);
            return false;
        }

        if (!$this->hasParent()) {
            $this->SetStatus(self::STATUS_PARENT_MISSING);
            return false;
        }

        $station = $this->readCachedStation();
        $componentDefinitions = $this->readCachedComponentDefinitions();

        if ($station === []) {
            try {
                [$station, $componentDefinitions] = $this->loadContextFromApi($stationCode);
                $this->applyStationContext($station, $componentDefinitions);
            } catch (Throwable $exception) {
                $this->SendDebug(__FUNCTION__, $exception->getMessage(), 0);
                $this->SetStatus($this->statusForException($exception));
                return false;
            }
        }

        $stationActive = ($station['active'] ?? false) === true;
        $this->setStationActive($stationActive);

        if (!$stationActive) {
            $this->SetTimerInterval(self::TIMER_UPDATE, 0);
            $this->SetStatus(IS_INACTIVE);
            return true;
        }

        $availableComponents = $this->buildAvailableComponents($station, $componentDefinitions);
        $selectedComponents = $this->resolveSelectedComponents($availableComponents);
        $this->maintainVariables($selectedComponents);

        if ($selectedComponents === []) {
            $this->setLastSuccessfulUpdate(time());
            $this->SetStatus(IS_ACTIVE);
            return true;
        }

        $latestTimestamp = 0;
        $errors = [];

        foreach ($selectedComponents as $core => $definition) {
            try {
                $data = $this->requestApi(
                    'GetStationData',
                    $stationCode,
                    [
                        'core'     => $core,
                        'period'   => '1h',
                        'timespan' => 'lastday'
                    ]
                );

                $measurement = $this->findLatestMeasurement($data, $core);
                if ($measurement === null) {
                    $errors[] = sprintf('%s: no current value', $core);
                    continue;
                }

                $this->SetValue($this->measurementIdent($core), $measurement['value']);
                $latestTimestamp = max($latestTimestamp, $measurement['timestamp']);
                $this->SendDebug(
                    __FUNCTION__,
                    sprintf('%s = %s at %s', $core, (string) $measurement['value'], date(DATE_ATOM, $measurement['timestamp'])),
                    0
                );
            } catch (Throwable $exception) {
                $errors[] = sprintf('%s: %s', $core, $exception->getMessage());
            }
        }

        if ($latestTimestamp > 0) {
            $this->setLastMeasurement($latestTimestamp);
        }

        if ($errors !== []) {
            $this->SendDebug(__FUNCTION__, implode(' | ', $errors), 0);
            $this->SetStatus(self::STATUS_API_ERROR);
            return false;
        }

        $this->setLastSuccessfulUpdate(time());
        $this->SetStatus(IS_ACTIVE);

        return true;
    }

    /**
     * @return array{0: array<string, mixed>, 1: list<array<string, mixed>>}
     */
    private function loadContextFromApi(string $stationCode): array
    {
        $stationData = $this->requestApi('GetStation', $stationCode);
        $station = $this->normalizeStation($stationData, $stationCode);

        $componentData = $this->requestApi('GetComponents');
        if (!is_array($componentData) || !array_is_list($componentData)) {
            throw new UnexpectedValueException('The component metadata is not a JSON array.');
        }

        $componentDefinitions = [];
        foreach ($componentData as $component) {
            if (is_array($component)) {
                $componentDefinitions[] = $component;
            }
        }

        $this->WriteAttributeString('StationMetadata', $this->encodeJson($station, '{}'));
        $this->WriteAttributeString('ComponentMetadata', $this->encodeJson($componentDefinitions, '[]'));

        return [$station, $componentDefinitions];
    }

    /**
     * @return array<string, mixed>|list<array<string, mixed>>
     */
    private function requestApi(string $command, ?string $code = null, array $parameters = []): array
    {
        $request = [
            'DataID'    => self::DATA_ID_REQUEST,
            'Command'   => $command,
            'Parameters' => $parameters
        ];

        if ($code !== null) {
            $request['Code'] = $code;
        }

        $requestJson = $this->encodeJson($request, '');
        if ($requestJson === '') {
            throw new RuntimeException('The API request could not be encoded.');
        }

        $responseJson = $this->SendDataToParent($requestJson);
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

        $data = $response['Data'] ?? null;
        if (!is_array($data)) {
            throw new UnexpectedValueException('The API response does not contain valid data.');
        }

        return $data;
    }

    /**
     * @param array<string, mixed>|list<array<string, mixed>> $stationData
     *
     * @return array<string, mixed>
     */
    private function normalizeStation(array $stationData, string $stationCode): array
    {
        if (!array_is_list($stationData)) {
            $station = $stationData;
        } elseif (count($stationData) === 1 && is_array($stationData[0])) {
            $station = $stationData[0];
        } else {
            throw new UnexpectedValueException('The station endpoint returned an unexpected data structure.');
        }

        $returnedCode = $station['code'] ?? null;
        if (!is_string($returnedCode) || strcasecmp($returnedCode, $stationCode) !== 0) {
            throw new UnexpectedValueException('The API response does not match the configured station.');
        }

        return $station;
    }

    /**
     * @param array<string, mixed>       $station
     * @param list<array<string, mixed>> $componentDefinitions
     */
    private function applyStationContext(array $station, array $componentDefinitions): void
    {
        $stationName = $this->stringValue($station['name'] ?? null, $this->ReadPropertyString('StationCode'));
        $this->SetSummary($stationName);

        $availableComponents = $this->buildAvailableComponents($station, $componentDefinitions);
        $selectedComponents = $this->resolveSelectedComponents($availableComponents);
        $this->maintainVariables($selectedComponents);
    }

    /**
     * @param array<string, mixed>       $station
     * @param list<array<string, mixed>> $componentDefinitions
     *
     * @return array<string, array<string, mixed>>
     */
    private function buildAvailableComponents(array $station, array $componentDefinitions): array
    {
        $metadataByCore = $this->componentMetadataByCore($componentDefinitions);
        $activeComponents = $station['activeComponents'] ?? [];

        if (!is_array($activeComponents)) {
            return [];
        }

        $available = [];

        foreach ($activeComponents as $componentCode) {
            if (!is_string($componentCode) || !str_ends_with($componentCode, '_1h')) {
                continue;
            }

            $core = substr($componentCode, 0, -3);
            if (!$this->isValidCode($core) || in_array($core, self::TECHNICAL_CORES, true)) {
                continue;
            }

            $fallback = self::FALLBACK_COMPONENTS[$core] ?? [
                'caption'       => strtoupper($core),
                'unit'          => '',
                'min'           => 0.0,
                'max'           => 0.0,
                'decimalPoints' => 2
            ];

            $apiMetadata = $metadataByCore[$core] ?? [];

            $available[$core] = [
                'core'          => $core,
                'componentCode' => $componentCode,
                'caption'       => $fallback['caption'],
                'unit'          => $this->stringValue($apiMetadata['unit'] ?? null, $fallback['unit']),
                'min'           => $this->numericValue($apiMetadata['min'] ?? null, $fallback['min']),
                'max'           => $this->numericValue($apiMetadata['max'] ?? null, $fallback['max']),
                'decimalPoints' => $this->integerValue($apiMetadata['decimalPoints'] ?? null, $fallback['decimalPoints'])
            ];
        }

        uksort(
            $available,
            static function (string $left, string $right): int {
                $leftPosition = array_search($left, self::COMPONENT_ORDER, true);
                $rightPosition = array_search($right, self::COMPONENT_ORDER, true);

                $leftPosition = $leftPosition === false ? PHP_INT_MAX : $leftPosition;
                $rightPosition = $rightPosition === false ? PHP_INT_MAX : $rightPosition;

                return $leftPosition <=> $rightPosition ?: strcasecmp($left, $right);
            }
        );

        return $available;
    }

    /**
     * @param list<array<string, mixed>> $componentDefinitions
     *
     * @return array<string, array<string, mixed>>
     */
    private function componentMetadataByCore(array $componentDefinitions): array
    {
        $metadata = [];

        foreach ($componentDefinitions as $component) {
            $code = $component['code'] ?? null;
            $core = $component['core'] ?? null;
            $period = $component['period'] ?? null;

            if (!is_string($code) || !is_string($core) || $period !== '1h' || $code !== $core . '_1h') {
                continue;
            }

            $metadata[$core] = $component;
        }

        return $metadata;
    }

    /**
     * @param array<string, array<string, mixed>> $availableComponents
     *
     * @return array<string, array<string, mixed>>
     */
    private function resolveSelectedComponents(array $availableComponents): array
    {
        $configuration = trim($this->ReadPropertyString('Components'));
        if ($configuration === '' || $configuration === '[]') {
            return $availableComponents;
        }

        try {
            $rows = json_decode($configuration, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            $this->SendDebug(__FUNCTION__, 'Invalid component configuration: ' . $exception->getMessage(), 0);
            return $availableComponents;
        }

        if (!is_array($rows) || !array_is_list($rows)) {
            return $availableComponents;
        }

        $selected = [];

        foreach ($rows as $row) {
            if (!is_array($row) || ($row['create'] ?? false) !== true) {
                continue;
            }

            $core = $row['core'] ?? null;
            if (!is_string($core) || !isset($availableComponents[$core])) {
                continue;
            }

            $selected[$core] = $availableComponents[$core];
        }

        return $selected;
    }

    /**
     * @param array<string, array<string, mixed>> $availableComponents
     *
     * @return list<array<string, mixed>>
     */
    private function buildComponentRows(array $availableComponents): array
    {
        $selected = $this->selectedCoreMap();
        $useDefaults = trim($this->ReadPropertyString('Components')) === '' || trim($this->ReadPropertyString('Components')) === '[]';
        $rows = [];

        foreach ($availableComponents as $core => $definition) {
            $rows[] = [
                'create' => $useDefaults || isset($selected[$core]),
                'name'   => $this->Translate($this->stringValue($definition['caption'] ?? null, strtoupper($core))),
                'core'   => $core,
                'unit'   => $this->stringValue($definition['unit'] ?? null)
            ];
        }

        return $rows;
    }

    /**
     * @return array<string, true>
     */
    private function selectedCoreMap(): array
    {
        $configuration = trim($this->ReadPropertyString('Components'));
        if ($configuration === '' || $configuration === '[]') {
            return [];
        }

        try {
            $rows = json_decode($configuration, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return [];
        }

        if (!is_array($rows) || !array_is_list($rows)) {
            return [];
        }

        $selected = [];

        foreach ($rows as $row) {
            if (!is_array($row) || ($row['create'] ?? false) !== true) {
                continue;
            }

            $core = $row['core'] ?? null;
            if (is_string($core) && $this->isValidCode($core)) {
                $selected[$core] = true;
            }
        }

        return $selected;
    }

    /**
     * @param array<string, array<string, mixed>> $selectedComponents
     */
    private function maintainVariables(array $selectedComponents): void
    {
        $stationActiveCreated = $this->MaintainVariable(
            'StationActive',
            $this->Translate('Station active'),
            VARIABLETYPE_BOOLEAN,
            [
                'PRESENTATION' => VARIABLE_PRESENTATION_VALUE_PRESENTATION,
                'OPTIONS'      => $this->encodeJson(
                    [
                        [
                            'Value'   => false,
                            'Caption' => $this->Translate('Inactive')
                        ],
                        [
                            'Value'   => true,
                            'Caption' => $this->Translate('Active')
                        ]
                    ],
                    '[]'
                )
            ],
            10,
            true
        );

        if ($stationActiveCreated) {
            $this->SetValue('StationActive', false);
        }

        $this->MaintainVariable(
            'LastMeasurement',
            $this->Translate('Last measurement'),
            VARIABLETYPE_INTEGER,
            $this->dateTimePresentation(),
            20,
            true
        );

        $this->MaintainVariable(
            'LastSuccessfulUpdate',
            $this->Translate('Last successful update'),
            VARIABLETYPE_INTEGER,
            $this->dateTimePresentation(),
            30,
            true
        );

        $position = 100;

        foreach ($selectedComponents as $core => $definition) {
            $ident = $this->measurementIdent($core);

            $this->MaintainVariable(
                $ident,
                $this->Translate($this->stringValue($definition['caption'] ?? null, strtoupper($core))),
                VARIABLETYPE_FLOAT,
                $this->measurementPresentation($definition),
                $position,
                true
            );

            $position += 10;
        }
    }

    /**
     * @param array<string, mixed> $definition
     *
     * @return array<string, mixed>
     */
    private function measurementPresentation(array $definition): array
    {
        $presentation = [
            'PRESENTATION' => VARIABLE_PRESENTATION_VALUE_PRESENTATION,
            'DIGITS'       => max(0, min(6, $this->integerValue($definition['decimalPoints'] ?? null, 2)))
        ];

        $unit = $this->stringValue($definition['unit'] ?? null);
        if ($unit !== '') {
            $presentation['SUFFIX'] = ' ' . $unit;
        }

        $minimum = $definition['min'] ?? null;
        $maximum = $definition['max'] ?? null;

        if (is_int($minimum) || is_float($minimum)) {
            $presentation['MIN'] = $minimum;
        }

        if (is_int($maximum) || is_float($maximum)) {
            $presentation['MAX'] = $maximum;
        }

        return $presentation;
    }

    /**
     * @return array<string, mixed>
     */
    private function dateTimePresentation(): array
    {
        return [
            'PRESENTATION'    => VARIABLE_PRESENTATION_DATE_TIME,
            'DATE'            => 1,
            'MONTH_TEXT'      => true,
            'DAY_OF_THE_WEEK' => true,
            'TIME'            => 1
        ];
    }

    /**
     * @param array<string, array<string, mixed>> $availableComponents
     *
     * @return list<array<string, mixed>>
     */
    private function buildRetainedVariableRows(array $availableComponents): array
    {
        $selectedComponents = $this->resolveSelectedComponents($availableComponents);
        $rows = [];

        foreach ($this->existingMeasurementVariables() as $core => $variable) {
            if (isset($selectedComponents[$core])) {
                continue;
            }

            $rows[] = [
                'name'           => $variable['name'],
                'core'           => $core,
                'deleteVariable' => $this->Translate('Delete')
            ];
        }

        usort(
            $rows,
            static fn (array $left, array $right): int => strcasecmp((string) $left['name'], (string) $right['name'])
        );

        return $rows;
    }

    /**
     * @return array<string, array{id: int, name: string}>
     */
    private function existingMeasurementVariables(): array
    {
        $variables = [];
        $prefix = 'Measurement_';

        foreach (IPS_GetChildrenIDs($this->InstanceID) as $childID) {
            $object = IPS_GetObject($childID);
            $ident = $object['ObjectIdent'] ?? '';

            if (!is_string($ident) || !str_starts_with($ident, $prefix)) {
                continue;
            }

            $core = strtolower(substr($ident, strlen($prefix)));
            if (!$this->isValidCode($core)) {
                continue;
            }

            $variables[$core] = [
                'id'   => $childID,
                'name' => IPS_GetName($childID)
            ];
        }

        return $variables;
    }

    /**
     * @param array<string, mixed>|list<array<string, mixed>> $data
     *
     * @return array{value: float, timestamp: int}|null
     */
    private function findLatestMeasurement(array $data, string $core): ?array
    {
        if (!array_is_list($data)) {
            throw new UnexpectedValueException('The measuring data is not a JSON array.');
        }

        $latest = null;

        foreach ($data as $entry) {
            if (!is_array($entry)) {
                continue;
            }

            if (($entry['core'] ?? null) !== $core || ($entry['period'] ?? null) !== '1h') {
                continue;
            }

            $value = $entry['value'] ?? null;
            $dateTime = $entry['datetime'] ?? null;

            if ((!is_int($value) && !is_float($value)) || !is_string($dateTime) || $dateTime === '') {
                continue;
            }

            try {
                $timestamp = (new DateTimeImmutable($dateTime))->getTimestamp();
            } catch (Exception) {
                continue;
            }

            if ($latest === null || $timestamp > $latest['timestamp']) {
                $latest = [
                    'value'     => (float) $value,
                    'timestamp' => $timestamp
                ];
            }
        }

        return $latest;
    }

    /**
     * @param array<string, mixed> $station
     *
     * @return list<array<string, mixed>>
     */
    private function buildStationInformationElements(array $station): array
    {
        $stationGroups = $station['stationgroups'] ?? [];
        $groupNames = [];

        if (is_array($stationGroups)) {
            foreach ($stationGroups as $group) {
                if (!is_string($group)) {
                    continue;
                }

                $groupNames[] = match ($group) {
                    'background' => $this->Translate('Background'),
                    'suburb'     => $this->Translate('Suburb'),
                    'traffic'    => $this->Translate('Traffic'),
                    default      => $group
                };
            }
        }

        $measuringStart = $this->formatDate($station['measuringStart'] ?? null);
        $active = ($station['active'] ?? false) === true;

        return [
            [
                'type'    => 'Label',
                'caption' => sprintf('%s: %s', $this->Translate('Name'), $this->stringValue($station['name'] ?? null))
            ],
            [
                'type'    => 'Label',
                'caption' => sprintf('%s: %s', $this->Translate('Status'), $this->Translate($active ? 'Active' : 'Inactive'))
            ],
            [
                'type'    => 'Label',
                'caption' => sprintf('%s: %s', $this->Translate('Type'), implode(', ', $groupNames))
            ],
            [
                'type'    => 'Label',
                'caption' => sprintf('%s: %s', $this->Translate('EU code'), $this->stringValue($station['codeEu'] ?? null))
            ],
            [
                'type'    => 'Label',
                'caption' => sprintf('%s: %s', $this->Translate('Address'), $this->stringValue($station['address'] ?? null))
            ],
            [
                'type'    => 'Label',
                'caption' => sprintf('%s: %s', $this->Translate('Measuring since'), $measuringStart)
            ]
        ];
    }

    /** @return array<string, mixed> */
    private function readCachedStation(): array
    {
        try {
            $station = json_decode($this->ReadAttributeString('StationMetadata'), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return [];
        }

        return is_array($station) && !array_is_list($station) ? $station : [];
    }

    /** @return list<array<string, mixed>> */
    private function readCachedComponentDefinitions(): array
    {
        try {
            $definitions = json_decode($this->ReadAttributeString('ComponentMetadata'), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return [];
        }

        if (!is_array($definitions) || !array_is_list($definitions)) {
            return [];
        }

        return array_values(array_filter($definitions, 'is_array'));
    }

    private function setStationActive(bool $active): void
    {
        if ($this->variableExists('StationActive')) {
            $this->SetValue('StationActive', $active);
        }
    }

    private function setLastMeasurement(int $timestamp): void
    {
        if ($this->variableExists('LastMeasurement')) {
            $this->SetValue('LastMeasurement', $timestamp);
        }
    }

    private function setLastSuccessfulUpdate(int $timestamp): void
    {
        if ($this->variableExists('LastSuccessfulUpdate')) {
            $this->SetValue('LastSuccessfulUpdate', $timestamp);
        }
    }

    private function variableExists(string $ident): bool
    {
        return @IPS_GetObjectIDByIdent($ident, $this->InstanceID) !== false;
    }

    private function setConfiguredTimer(): void
    {
        $intervalMinutes = max(0, min(1440, $this->ReadPropertyInteger('UpdateInterval')));
        $this->SetTimerInterval(self::TIMER_UPDATE, $intervalMinutes * 60_000);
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

    private function measurementIdent(string $core): string
    {
        $normalized = preg_replace('/[^A-Za-z0-9_]/', '_', strtoupper($core));

        return 'Measurement_' . ($normalized ?? strtoupper($core));
    }

    private function isValidCode(string $code): bool
    {
        return $code !== '' && preg_match('/^[A-Za-z0-9_-]+$/', $code) === 1;
    }

    private function stringValue(mixed $value, string $default = ''): string
    {
        return is_string($value) ? trim($value) : $default;
    }

    private function numericValue(mixed $value, float $default): float
    {
        return is_int($value) || is_float($value) ? (float) $value : $default;
    }

    private function integerValue(mixed $value, int $default): int
    {
        return is_int($value) ? $value : $default;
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

    private function statusForException(Throwable $exception): int
    {
        return $exception instanceof UnexpectedValueException
            ? self::STATUS_INVALID_RESPONSE
            : self::STATUS_API_ERROR;
    }

    private function encodeJson(mixed $value, string $fallback): string
    {
        try {
            return json_encode(
                $value,
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
        } catch (JsonException $exception) {
            $this->SendDebug(__FUNCTION__, $exception->getMessage(), 0);
            return $fallback;
        }
    }
}
