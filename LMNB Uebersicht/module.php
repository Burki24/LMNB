<?php

declare(strict_types=1);

class LMNBUebersicht extends IPSModuleStrict
{
    private const DATA_ID_REQUEST = '{A3E591AB-BA98-EC5E-5698-65B05B4787C0}';
    private const API_MODULE_ID = '{CF4AA9A4-D86A-D71E-4C6D-78099CD7B5A7}';

    private const TIMER_UPDATE = 'Update';
    private const TIMER_PARENT_CONNECTION = 'ParentConnection';

    private const ACTION_PARENT_CONNECTION = 'ParentConnection';
    private const PARENT_CONNECTION_DELAY_MS = 500;

    private const STATUS_PARENT_MISSING = 200;
    private const STATUS_API_ERROR = 201;
    private const STATUS_INVALID_RESPONSE = 202;
    private const STATUS_NO_DATA = 203;

    /** @var array<string, string> */
    private const COMPONENT_CAPTIONS = [
        'pm10' => 'PM10',
        'no2'  => 'NO₂',
        'o3'   => 'O₃',
        'co'   => 'CO',
        'so2'  => 'SO₂'
    ];

    /** @var array<int, string> */
    private const LQI_CAPTIONS = [
        0 => 'Not determinable',
        1 => 'Very good',
        2 => 'Good',
        3 => 'Satisfactory',
        4 => 'Sufficient',
        5 => 'Poor',
        6 => 'Very poor'
    ];

    /** @var array<int, int> */
    private const LQI_COLORS = [
        0 => 0x808080,
        1 => 0x1B8A3A,
        2 => 0x72B043,
        3 => 0xE5C100,
        4 => 0xE67E22,
        5 => 0xD64541,
        6 => 0x8B1A1A
    ];

    public function Create(): void
    {
        parent::Create();

        $this->RegisterPropertyInteger('UpdateInterval', 15);

        $this->RegisterTimer(
            self::TIMER_UPDATE,
            0,
            'LMNBU_UpdateOverview($_IPS["TARGET"]);'
        );

        $this->RegisterTimer(
            self::TIMER_PARENT_CONNECTION,
            0,
            'IPS_RequestAction($_IPS["TARGET"], "' . self::ACTION_PARENT_CONNECTION . '", true);'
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
                $this->scheduleParentConnectionCheck();
                break;

            case FM_DISCONNECT:
                $this->SendDebug(__FUNCTION__, 'LMNB API parent disconnected.', 0);
                $this->SetTimerInterval(self::TIMER_UPDATE, 0);
                $this->SetTimerInterval(self::TIMER_PARENT_CONNECTION, 0);
                $this->SetStatus(self::STATUS_PARENT_MISSING);
                break;
        }
    }

    public function RequestAction(string $Ident, mixed $Value): void
    {
        switch ($Ident) {
            case self::ACTION_PARENT_CONNECTION:
                $this->SetTimerInterval(self::TIMER_PARENT_CONNECTION, 0);
                $this->initializeParentConnection();
                break;

            default:
                throw new InvalidArgumentException('Invalid action: ' . $Ident);
        }
    }

    public function ApplyChanges(): void
    {
        parent::ApplyChanges();

        $this->RegisterMessage($this->InstanceID, FM_CONNECT);
        $this->RegisterMessage($this->InstanceID, FM_DISCONNECT);

        $this->SetTimerInterval(self::TIMER_UPDATE, 0);
        $this->SetTimerInterval(self::TIMER_PARENT_CONNECTION, 0);
        $this->SetSummary('Berlin');
        $this->maintainVariables();

        if (!$this->hasParent()) {
            $this->SetStatus(self::STATUS_PARENT_MISSING);
            $this->scheduleParentConnectionCheck();
            return;
        }

        $this->initializeParentConnection();
    }

    public function UpdateOverviewMessage(): string
    {
        return $this->UpdateOverview()
            ? $this->Translate('Overview updated successfully.')
            : $this->Translate('The overview could not be updated. Please check the module status and debug output.');
    }

    public function UpdateOverview(): bool
    {
        if (!$this->hasParent()) {
            $this->SetStatus(self::STATUS_PARENT_MISSING);
            return false;
        }

        try {
            $stationData = $this->requestApi('GetStations');
            $lqiData = $this->requestApi('GetLQIData');
            $alertData = $this->requestApi('GetAlerts');
            $exceedanceDefinitionData = $this->requestApi('GetExceeds');
            $exceedanceData = $this->requestApi('GetExceedsData');

            $stationMap = $this->buildStationMap($stationData);
            $summary = array_merge(
                $this->buildOverviewSummary($lqiData, $stationMap),
                $this->buildAlertSummary($alertData),
                $this->buildExceedanceSummary(
                    $exceedanceData,
                    $this->buildExceedanceDefinitionMap($exceedanceDefinitionData),
                    $stationMap
                )
            );

            $this->SendDebug(
                'LQISummary',
                sprintf(
                    '%d API rows, %d evaluated stations, %d indeterminate stations, highest LQI %d',
                    count($this->normalizeRows($lqiData)),
                    $summary['evaluatedStations'],
                    $summary['indeterminateStations'],
                    $summary['airQualityIndex']
                ),
                0
            );

            $this->SendDebug(
                'NoticeAndExceedanceSummary',
                sprintf(
                    '%d notices, %d stations with exceedances, %d exceedance series, %d permitted counts exceeded',
                    $summary['alertCount'],
                    $summary['exceedanceStations'],
                    $summary['exceedanceSeries'],
                    $summary['exceededAllowedCounts']
                ),
                0
            );

            if ($summary['evaluatedStations'] === 0 && $summary['indeterminateStations'] === 0) {
                $this->SetStatus(self::STATUS_NO_DATA);
                return false;
            }

            $this->writeSummaryValues($summary);
            $this->SetStatus(IS_ACTIVE);

            return true;
        } catch (Throwable $exception) {
            $this->SendDebug(__FUNCTION__, sprintf('%s: %s', $exception::class, $exception->getMessage()), 0);
            $this->SetStatus($this->statusForException($exception));

            return false;
        }
    }

    private function maintainVariables(): void
    {
        $created = $this->MaintainVariable(
            'AirQualityIndex',
            $this->Translate('Berlin air quality index'),
            VARIABLETYPE_INTEGER,
            $this->lqiPresentation(),
            10,
            true
        );
        if ($created) {
            $this->SetValue('AirQualityIndex', 0);
        }

        $created = $this->MaintainVariable(
            'WorstStations',
            $this->Translate('Station(s) with highest index'),
            VARIABLETYPE_STRING,
            $this->textPresentation(true),
            20,
            true
        );
        if ($created) {
            $this->SetValue('WorstStations', '');
        }

        $created = $this->MaintainVariable(
            'DeterminingComponents',
            $this->Translate('Determining component(s)'),
            VARIABLETYPE_STRING,
            $this->textPresentation(false),
            30,
            true
        );
        if ($created) {
            $this->SetValue('DeterminingComponents', '');
        }

        $created = $this->MaintainVariable(
            'LastMeasurement',
            $this->Translate('Measurement time'),
            VARIABLETYPE_INTEGER,
            $this->dateTimePresentation(),
            40,
            true
        );
        if ($created) {
            $this->SetValue('LastMeasurement', 0);
        }

        $created = $this->MaintainVariable(
            'EvaluatedStations',
            $this->Translate('Evaluated stations'),
            VARIABLETYPE_INTEGER,
            $this->countPresentation(),
            50,
            true
        );
        if ($created) {
            $this->SetValue('EvaluatedStations', 0);
        }

        $created = $this->MaintainVariable(
            'IndeterminateStations',
            $this->Translate('Stations not determinable'),
            VARIABLETYPE_INTEGER,
            $this->countPresentation(),
            60,
            true
        );
        if ($created) {
            $this->SetValue('IndeterminateStations', 0);
        }

        for ($lqi = 1; $lqi <= 6; $lqi++) {
            $created = $this->MaintainVariable(
                'StationsLQI' . $lqi,
                sprintf($this->Translate('Stations with LQI %d'), $lqi),
                VARIABLETYPE_INTEGER,
                $this->countPresentation(),
                90 + ($lqi * 10),
                true
            );

            if ($created) {
                $this->SetValue('StationsLQI' . $lqi, 0);
            }
        }

        $created = $this->MaintainVariable(
            'LastSuccessfulUpdate',
            $this->Translate('Last successful update'),
            VARIABLETYPE_INTEGER,
            $this->dateTimePresentation(),
            200,
            true
        );
        if ($created) {
            $this->SetValue('LastSuccessfulUpdate', 0);
        }

        $created = $this->MaintainVariable(
            'AlertCount',
            $this->Translate('Published notices'),
            VARIABLETYPE_INTEGER,
            $this->countPresentation('notices'),
            210,
            true
        );
        if ($created) {
            $this->SetValue('AlertCount', 0);
        }

        $created = $this->MaintainVariable(
            'AlertDetails',
            $this->Translate('Notice details'),
            VARIABLETYPE_STRING,
            $this->textPresentation(true),
            220,
            true
        );
        if ($created) {
            $this->SetValue('AlertDetails', '');
        }

        $created = $this->MaintainVariable(
            'ExceedanceStations',
            $this->Translate('Stations with recorded exceedances'),
            VARIABLETYPE_INTEGER,
            $this->countPresentation(),
            230,
            true
        );
        if ($created) {
            $this->SetValue('ExceedanceStations', 0);
        }

        $created = $this->MaintainVariable(
            'ExceedanceSeries',
            $this->Translate('Series with recorded exceedances'),
            VARIABLETYPE_INTEGER,
            $this->countPresentation('series'),
            240,
            true
        );
        if ($created) {
            $this->SetValue('ExceedanceSeries', 0);
        }

        $created = $this->MaintainVariable(
            'ExceededAllowedCounts',
            $this->Translate('Permitted exceedance counts exceeded'),
            VARIABLETYPE_INTEGER,
            $this->countPresentation('series'),
            250,
            true
        );
        if ($created) {
            $this->SetValue('ExceededAllowedCounts', 0);
        }

        $created = $this->MaintainVariable(
            'ExceedanceDetails',
            $this->Translate('Exceedance details'),
            VARIABLETYPE_STRING,
            $this->textPresentation(true),
            260,
            true
        );
        if ($created) {
            $this->SetValue('ExceedanceDetails', '');
        }

        $created = $this->MaintainVariable(
            'ExceededAllowedCountDetails',
            $this->Translate('Exceeded-count details'),
            VARIABLETYPE_STRING,
            $this->textPresentation(true),
            270,
            true
        );
        if ($created) {
            $this->SetValue('ExceededAllowedCountDetails', '');
        }

        $created = $this->MaintainVariable(
            'ExceedanceDataTime',
            $this->Translate('Exceedance data time'),
            VARIABLETYPE_INTEGER,
            $this->dateTimePresentation(),
            280,
            true
        );
        if ($created) {
            $this->SetValue('ExceedanceDataTime', 0);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function lqiPresentation(): array
    {
        $intervals = [];

        foreach (self::LQI_CAPTIONS as $value => $caption) {
            $intervals[] = [
                'IntervalMinValue' => $value,
                'IntervalMaxValue' => $value + 1,
                'ConstantActive'   => true,
                'ConstantValue'    => $value === 0
                    ? $this->Translate($caption)
                    : sprintf('%d – %s', $value, $this->Translate($caption)),
                'ConversionFactor' => 1,
                'PrefixActive'     => false,
                'PrefixValue'      => '',
                'SuffixActive'     => false,
                'SuffixValue'      => '',
                'DigitsActive'     => false,
                'DigitsValue'      => 0,
                'IconActive'       => false,
                'IconValue'        => '',
                'ColorActive'      => true,
                'Color'            => self::LQI_COLORS[$value]
            ];
        }

        return [
            'PRESENTATION'     => VARIABLE_PRESENTATION_VALUE_PRESENTATION,
            'MIN'              => 0,
            'MAX'              => 6,
            'INTERVALS_ACTIVE' => true,
            'INTERVALS'        => $this->encodeJson($intervals, '[]')
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function textPresentation(bool $multiline): array
    {
        return [
            'PRESENTATION' => VARIABLE_PRESENTATION_VALUE_PRESENTATION,
            'MULTILINE'    => $multiline
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function countPresentation(string $suffix = 'stations'): array
    {
        return [
            'PRESENTATION' => VARIABLE_PRESENTATION_VALUE_PRESENTATION,
            'MIN'          => 0,
            'SUFFIX'       => ' ' . $this->Translate($suffix)
        ];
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
     * @param array<string, mixed> $summary
     */
    private function writeSummaryValues(array $summary): void
    {
        $this->SetValue('AirQualityIndex', $summary['airQualityIndex']);
        $this->SetValue('WorstStations', implode(', ', $summary['worstStations']));
        $this->SetValue('DeterminingComponents', implode(', ', $summary['determiningComponents']));
        $this->SetValue('LastMeasurement', $summary['lastMeasurement']);
        $this->SetValue('EvaluatedStations', $summary['evaluatedStations']);
        $this->SetValue('IndeterminateStations', $summary['indeterminateStations']);

        for ($lqi = 1; $lqi <= 6; $lqi++) {
            $this->SetValue('StationsLQI' . $lqi, $summary['classCounts'][$lqi]);
        }

        $this->SetValue('LastSuccessfulUpdate', time());
        $this->SetValue('AlertCount', $summary['alertCount']);
        $this->SetValue('AlertDetails', $summary['alertDetails']);
        $this->SetValue('ExceedanceStations', $summary['exceedanceStations']);
        $this->SetValue('ExceedanceSeries', $summary['exceedanceSeries']);
        $this->SetValue('ExceededAllowedCounts', $summary['exceededAllowedCounts']);
        $this->SetValue('ExceedanceDetails', $summary['exceedanceDetails']);
        $this->SetValue('ExceededAllowedCountDetails', $summary['exceededAllowedCountDetails']);
        $this->SetValue('ExceedanceDataTime', $summary['exceedanceDataTime']);
    }

    /**
     * @param array<string, mixed>|list<array<string, mixed>> $stationData
     *
     * @return array<string, string>
     */
    private function buildStationMap(array $stationData): array
    {
        $rows = $this->normalizeRows($stationData);
        $map = [];

        foreach ($rows as $row) {
            $code = $this->extractStationCode($row);
            if ($code === '') {
                continue;
            }

            $name = $this->stringValue($row['name'] ?? null);
            $label = $this->stationLabel($code, $name);
            $map[$this->canonicalStationCode($code)] = $label;
        }

        return $map;
    }

    /**
     * @param array<string, mixed>|list<array<string, mixed>> $lqiData
     * @param array<string, string>                           $stationMap
     *
     * @return array{
     *     airQualityIndex: int,
     *     worstStations: list<string>,
     *     determiningComponents: list<string>,
     *     lastMeasurement: int,
     *     evaluatedStations: int,
     *     indeterminateStations: int,
     *     classCounts: array<int, int>
     * }
     */
    private function buildOverviewSummary(array $lqiData, array $stationMap): array
    {
        $rows = $this->normalizeRows($lqiData);
        $records = [];

        foreach ($rows as $row) {
            $stationCode = $this->extractStationCode($row);
            if ($stationCode === '') {
                $this->SendDebug(__FUNCTION__, 'An LQI row without a station code was skipped.', 0);
                continue;
            }

            $canonicalCode = $this->canonicalStationCode($stationCode);
            if ($canonicalCode === '') {
                continue;
            }

            if (!isset($records[$canonicalCode])) {
                $records[$canonicalCode] = [
                    'code'                => $stationCode,
                    'latestTimestamp'     => 0,
                    'overallPresent'      => false,
                    'overallTimestamp'    => 0,
                    'overallValue'        => null,
                    'indeterminate'       => false,
                    'components'          => []
                ];
            }

            $timestamp = $this->extractTimestamp($row);
            $records[$canonicalCode]['latestTimestamp'] = max(
                $records[$canonicalCode]['latestTimestamp'],
                $timestamp
            );

            $overall = $this->extractOverallLqi($row);
            if ($overall['present'] && $timestamp >= $records[$canonicalCode]['overallTimestamp']) {
                $records[$canonicalCode]['overallPresent'] = true;
                $records[$canonicalCode]['overallTimestamp'] = $timestamp;
                $records[$canonicalCode]['overallValue'] = $overall['value'];
                $records[$canonicalCode]['indeterminate'] = $overall['indeterminate'];
            }

            foreach ($this->extractComponentLqis($row) as $component => $value) {
                $existingTimestamp = $records[$canonicalCode]['components'][$component]['timestamp'] ?? -1;
                if ($timestamp < $existingTimestamp) {
                    continue;
                }

                $records[$canonicalCode]['components'][$component] = [
                    'value'     => $value,
                    'timestamp' => $timestamp
                ];
            }
        }

        $classCounts = array_fill(1, 6, 0);
        $evaluatedStations = 0;
        $indeterminateStations = 0;
        $lastMeasurement = 0;
        $airQualityIndex = 0;
        $stationResults = [];

        foreach ($records as $canonicalCode => $record) {
            $lastMeasurement = max($lastMeasurement, (int) $record['latestTimestamp']);

            $componentValues = [];
            foreach ($record['components'] as $component => $componentData) {
                $componentValues[$component] = (int) $componentData['value'];
                $lastMeasurement = max($lastMeasurement, (int) $componentData['timestamp']);
            }

            $overallValue = $record['overallValue'];
            if ($record['overallPresent'] !== true && $componentValues !== []) {
                $overallValue = max($componentValues);
            }

            if ($record['indeterminate'] === true && $overallValue === null) {
                $indeterminateStations++;
                continue;
            }

            if (!is_int($overallValue) || $overallValue < 1 || $overallValue > 6) {
                continue;
            }

            $evaluatedStations++;
            $classCounts[$overallValue]++;
            $airQualityIndex = max($airQualityIndex, $overallValue);

            $determiningComponents = [];
            foreach ($componentValues as $component => $componentValue) {
                if ($componentValue === $overallValue) {
                    $determiningComponents[] = $component;
                }
            }

            $stationResults[] = [
                'code'                  => $canonicalCode,
                'index'                 => $overallValue,
                'determiningComponents' => $determiningComponents
            ];
        }

        $worstStations = [];
        $determiningComponents = [];

        if ($airQualityIndex > 0) {
            foreach ($stationResults as $stationResult) {
                if ($stationResult['index'] !== $airQualityIndex) {
                    continue;
                }

                $code = $stationResult['code'];
                $worstStations[] = $stationMap[$code] ?? $this->stationLabel($code, '');

                foreach ($stationResult['determiningComponents'] as $component) {
                    $determiningComponents[$component] = true;
                }
            }
        }

        natcasesort($worstStations);
        $worstStations = array_values(array_unique($worstStations));

        $componentCaptions = [];
        foreach (array_keys($determiningComponents) as $component) {
            $componentCaptions[] = self::COMPONENT_CAPTIONS[$component] ?? strtoupper($component);
        }
        sort($componentCaptions, SORT_NATURAL | SORT_FLAG_CASE);

        if ($airQualityIndex > 0 && $componentCaptions === []) {
            $componentCaptions[] = $this->Translate('Not specified by API');
        }

        return [
            'airQualityIndex'       => $airQualityIndex,
            'worstStations'         => $worstStations,
            'determiningComponents' => $componentCaptions,
            'lastMeasurement'       => $lastMeasurement,
            'evaluatedStations'     => $evaluatedStations,
            'indeterminateStations' => $indeterminateStations,
            'classCounts'           => $classCounts
        ];
    }

    /**
     * @param array<string, mixed>|list<array<string, mixed>> $alertData
     *
     * @return array{alertCount: int, alertDetails: string}
     */
    private function buildAlertSummary(array $alertData): array
    {
        $alerts = $this->normalizeSimpleRows($alertData, ['alerts', 'data', 'items', 'results']);
        $details = [];

        foreach ($alerts as $alert) {
            $level = $this->normalizeKey($this->stringValue($alert['level'] ?? null));
            $levelCaption = match ($level) {
                'info', 'information' => $this->Translate('Information'),
                'warning', 'warn'     => $this->Translate('Warning'),
                'error', 'danger'     => $this->Translate('Error'),
                default              => $this->Translate('Notice')
            };

            $title = $this->htmlToPlainText($this->stringValue($alert['title'] ?? null));
            $summary = $this->htmlToPlainText($this->stringValue($alert['summary'] ?? null));
            $body = $this->htmlToPlainText($this->stringValue($alert['body'] ?? null));

            if ($title === '' && $summary === '' && $body === '') {
                continue;
            }

            $lines = [];
            $lines[] = $title !== ''
                ? sprintf('[%s] %s', $levelCaption, $title)
                : sprintf('[%s]', $levelCaption);

            if ($summary !== '' && $summary !== $title) {
                $lines[] = $summary;
            }

            if ($body !== '' && $body !== $summary && $body !== $title) {
                $lines[] = $body;
            }

            $details[] = implode(PHP_EOL, $lines);
        }

        return [
            'alertCount'   => count($details),
            'alertDetails' => $details !== []
                ? implode(PHP_EOL . PHP_EOL, $details)
                : $this->Translate('No current notices.')
        ];
    }

    /**
     * @param array<string, mixed>|list<array<string, mixed>> $definitionData
     *
     * @return array<string, array{code: string, core: string, name: string, maxCount: int|null}>
     */
    private function buildExceedanceDefinitionMap(array $definitionData): array
    {
        $definitions = [];

        foreach ($this->normalizeSimpleRows($definitionData, ['exceeds', 'data', 'items', 'results']) as $row) {
            if (!$this->booleanValue($row['active'] ?? true)) {
                continue;
            }

            $code = $this->normalizeKey($this->stringValue($row['code'] ?? $row['component'] ?? null));
            if ($code === '') {
                continue;
            }

            $definitions[$code] = [
                'code'     => $this->stringValue($row['component'] ?? $row['code'] ?? null),
                'core'     => $this->stringValue($row['core'] ?? null),
                'name'     => $this->stringValue($row['name'] ?? null),
                'maxCount' => $this->nonNegativeInteger($row['maxCount'] ?? null)
            ];
        }

        return $definitions;
    }

    /**
     * @param array<string, mixed>|list<array<string, mixed>>                      $exceedanceData
     * @param array<string, array{code: string, core: string, name: string, maxCount: int|null}> $definitions
     * @param array<string, string>                                                $stationMap
     *
     * @return array{
     *     exceedanceStations: int,
     *     exceedanceSeries: int,
     *     exceededAllowedCounts: int,
     *     exceedanceDetails: string,
     *     exceededAllowedCountDetails: string,
     *     exceedanceDataTime: int
     * }
     */
    private function buildExceedanceSummary(array $exceedanceData, array $definitions, array $stationMap): array
    {
        $stationCodes = [];
        $details = [];
        $exceededDetails = [];
        $exceedanceDataTime = 0;

        foreach ($this->normalizeRows($exceedanceData) as $row) {
            $stationCode = $this->extractStationCode($row);
            $componentCode = $this->stringValue($row['component'] ?? $row['code'] ?? null);
            $normalizedComponentCode = $this->normalizeKey($componentCode);
            $count = $this->nonNegativeInteger($row['value'] ?? null);

            if ($stationCode === '' || $normalizedComponentCode === '' || $count === null) {
                continue;
            }

            $exceedanceDataTime = max($exceedanceDataTime, $this->extractTimestamp($row));

            if ($count === 0) {
                continue;
            }

            $canonicalStationCode = $this->canonicalStationCode($stationCode);
            $stationCodes[$canonicalStationCode] = true;

            $definition = $definitions[$normalizedComponentCode] ?? [
                'code'     => $componentCode,
                'core'     => $this->stringValue($row['core'] ?? null),
                'name'     => '',
                'maxCount' => null
            ];

            $stationCaption = $stationMap[$canonicalStationCode]
                ?? $this->stationLabel($canonicalStationCode, '');
            $componentCaption = $this->exceedanceComponentCaption($row, $definition);
            $definitionName = trim($definition['name']);
            $subject = $definitionName !== ''
                ? sprintf('%s, %s', $componentCaption, $definitionName)
                : $componentCaption;

            $maxCount = $definition['maxCount'];
            $countText = $maxCount === null
                ? sprintf($this->Translate('%d recorded exceedances'), $count)
                : sprintf($this->Translate('%d of %d permitted exceedances'), $count, $maxCount);

            $detail = sprintf('%s – %s: %s', $stationCaption, $subject, $countText);
            $details[] = $detail;

            if ($maxCount !== null && $count > $maxCount) {
                $exceededDetails[] = $detail;
            }
        }

        natcasesort($details);
        natcasesort($exceededDetails);

        return [
            'exceedanceStations'          => count($stationCodes),
            'exceedanceSeries'            => count($details),
            'exceededAllowedCounts'       => count($exceededDetails),
            'exceedanceDetails'           => $details !== []
                ? implode(PHP_EOL, array_values($details))
                : $this->Translate('No recorded exceedances in the current year.'),
            'exceededAllowedCountDetails' => $exceededDetails !== []
                ? implode(PHP_EOL, array_values($exceededDetails))
                : $this->Translate('No permitted exceedance count has been exceeded.'),
            'exceedanceDataTime'           => $exceedanceDataTime
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @param array{code: string, core: string, name: string, maxCount: int|null} $definition
     */
    private function exceedanceComponentCaption(array $row, array $definition): string
    {
        $coreCode = $this->normalizeComponentCode(
            $this->stringValue($row['core'] ?? $definition['core'] ?? null)
        );
        $coreCaption = $coreCode !== ''
            ? (self::COMPONENT_CAPTIONS[$coreCode] ?? strtoupper($coreCode))
            : strtoupper($this->stringValue($definition['core'] ?? $definition['code'] ?? null, '?'));

        $period = $this->normalizeKey($this->stringValue($row['period'] ?? null));
        $periodCaption = match ($period) {
            '1h'  => $this->Translate('1 hour'),
            '8h', '8hg' => $this->Translate('8 hours, rolling'),
            '24h' => $this->Translate('24 hours'),
            default => ''
        };

        return $periodCaption === ''
            ? $coreCaption
            : sprintf('%s (%s)', $coreCaption, $periodCaption);
    }

    /**
     * @param array<string, mixed>|list<array<string, mixed>> $data
     * @param list<string>                                    $containerKeys
     *
     * @return list<array<string, mixed>>
     */
    private function normalizeSimpleRows(array $data, array $containerKeys): array
    {
        if (array_is_list($data)) {
            return array_values(array_filter($data, static fn (mixed $row): bool => is_array($row)));
        }

        foreach ($containerKeys as $containerKey) {
            $container = $data[$containerKey] ?? null;
            if (is_array($container)) {
                return $this->normalizeSimpleRows($container, $containerKeys);
            }
        }

        return $data !== [] ? [$data] : [];
    }

    private function htmlToPlainText(string $html): string
    {
        if ($html === '') {
            return '';
        }

        $text = preg_replace_callback(
            '~<a\b[^>]*\bhref\s*=\s*(["\'])(.*?)\1[^>]*>(.*?)</a>~isu',
            static function (array $matches): string {
                $caption = trim(strip_tags($matches[3]));
                $url = trim($matches[2]);

                if ($caption === '' || preg_match('~^https?://~i', $url) !== 1) {
                    return $caption;
                }

                return sprintf('%s (%s)', $caption, $url);
            },
            $html
        ) ?? $html;

        $text = preg_replace('~<(?:br\s*/?|/p|/div|/li|li\b[^>]*)>~iu', PHP_EOL, $text) ?? $text;
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = preg_replace('/[ \t]+/u', ' ', $text) ?? $text;
        $text = preg_replace('/ *\n */u', "\n", $text) ?? $text;
        $text = preg_replace('/\n{3,}/u', "\n\n", $text) ?? $text;

        return trim($text);
    }

    private function nonNegativeInteger(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value >= 0 ? $value : null;
        }

        if (is_float($value) && floor($value) === $value) {
            $integer = (int) $value;
            return $integer >= 0 ? $integer : null;
        }

        if (is_string($value) && preg_match('/^\d+$/', trim($value)) === 1) {
            return (int) trim($value);
        }

        return null;
    }

    private function booleanValue(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value) || is_float($value)) {
            return $value !== 0;
        }

        if (is_string($value)) {
            return in_array(strtolower(trim($value)), ['1', 'true', 'yes', 'on'], true);
        }

        return false;
    }

    /**
     * @param array<string, mixed>|list<array<string, mixed>> $data
     *
     * @return list<array<string, mixed>>
     */
    private function normalizeRows(array $data): array
    {
        if (array_is_list($data)) {
            $rows = [];

            foreach ($data as $row) {
                if (!is_array($row)) {
                    continue;
                }

                $nestedRows = null;
                foreach (['data', 'items', 'values', 'results', 'lqis'] as $containerKey) {
                    $container = $row[$containerKey] ?? null;
                    if (is_array($container)) {
                        $nestedRows = $this->normalizeRows($container);
                        break;
                    }
                }

                if ($nestedRows === null) {
                    $rows[] = $row;
                    continue;
                }

                $parentStationCode = $this->extractStationCode($row);
                $parentTimestamp = $this->extractTimestamp($row);

                foreach ($nestedRows as $nestedRow) {
                    if ($this->extractStationCode($nestedRow) === '' && $parentStationCode !== '') {
                        $nestedRow['station'] = $parentStationCode;
                    }

                    if ($this->extractTimestamp($nestedRow) === 0 && $parentTimestamp > 0) {
                        $nestedRow['timestamp'] = $parentTimestamp;
                    }

                    $rows[] = $nestedRow;
                }
            }

            return $rows;
        }

        foreach (['data', 'items', 'values', 'results', 'lqis', 'stations'] as $containerKey) {
            $container = $data[$containerKey] ?? null;
            if (is_array($container)) {
                $rows = $this->normalizeRows($container);
                if ($rows !== []) {
                    $parentStationCode = $this->extractStationCode($data);
                    $parentTimestamp = $this->extractTimestamp($data);

                    foreach ($rows as &$row) {
                        if ($this->extractStationCode($row) === '' && $parentStationCode !== '') {
                            $row['station'] = $parentStationCode;
                        }

                        if ($this->extractTimestamp($row) === 0 && $parentTimestamp > 0) {
                            $row['timestamp'] = $parentTimestamp;
                        }
                    }
                    unset($row);

                    return $rows;
                }
            }
        }

        if ($this->looksLikeDataRow($data)) {
            return [$data];
        }

        $rows = [];
        foreach ($data as $key => $value) {
            if (!is_array($value)) {
                continue;
            }

            if (!array_is_list($value)) {
                if ($this->extractStationCode($value) === '' && is_string($key) && $this->isPossibleStationCode($key)) {
                    $value['station'] = $key;
                }

                if ($this->looksLikeDataRow($value)) {
                    $rows[] = $value;
                    continue;
                }
            }

            foreach ($this->normalizeRows($value) as $row) {
                if ($this->extractStationCode($row) === '' && is_string($key) && $this->isPossibleStationCode($key)) {
                    $row['station'] = $key;
                }
                $rows[] = $row;
            }
        }

        return $rows;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function looksLikeDataRow(array $row): bool
    {
        if ($this->extractStationCode($row) !== '') {
            return true;
        }

        foreach (array_keys($row) as $key) {
            if (!is_string($key)) {
                continue;
            }

            $normalizedKey = $this->normalizeKey($key);
            if (in_array($normalizedKey, ['lqi', 'overalllqi', 'airqualityindex', 'datetime', 'timestamp'], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function extractStationCode(array $row): string
    {
        foreach (['station', 'stationCode', 'station_code', 'measuringStation', 'code'] as $key) {
            if (!array_key_exists($key, $row)) {
                continue;
            }

            $value = $row[$key];
            if (is_string($value) || is_int($value)) {
                $code = trim((string) $value);
                if ($this->isPossibleStationCode($code)) {
                    return $code;
                }
            }

            if (is_array($value)) {
                foreach (['code', 'stationCode', 'id'] as $nestedKey) {
                    $nestedValue = $value[$nestedKey] ?? null;
                    if (is_string($nestedValue) || is_int($nestedValue)) {
                        $code = trim((string) $nestedValue);
                        if ($this->isPossibleStationCode($code)) {
                            return $code;
                        }
                    }
                }
            }
        }

        return '';
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array{present: bool, value: int|null, indeterminate: bool}
     */
    private function extractOverallLqi(array $row): array
    {
        $lqiCode = $this->extractLqiCode($row);
        if (in_array($lqiCode, ['lqi', 'overalllqi', 'airqualityindex'], true)) {
            foreach (['value', 'index', 'grade', 'note'] as $valueKey) {
                if (array_key_exists($valueKey, $row)) {
                    return $this->parseLqiValue($row[$valueKey], true);
                }
            }
        }

        $singleComponent = $this->extractComponentCode($row);
        $rawComponentCode = $this->extractRawComponentCode($row);

        if (in_array($rawComponentCode, ['lqi', 'overalllqi', 'airqualityindex'], true)) {
            foreach (['value', 'lqi', 'index'] as $valueKey) {
                if (array_key_exists($valueKey, $row)) {
                    return $this->parseLqiValue($row[$valueKey], true);
                }
            }
        }

        foreach ($row as $key => $value) {
            if (!is_string($key)) {
                continue;
            }

            $normalizedKey = $this->normalizeKey($key);
            if (!in_array($normalizedKey, ['lqi', 'overalllqi', 'totallqi', 'airqualityindex', 'overallindex'], true)) {
                continue;
            }

            // In /api/lqis/data the field named "lqi" can contain the
            // series code (for example pm10 or no2), while the actual index
            // is stored in "value". Such a code must not be parsed as the
            // station's overall index.
            if ($normalizedKey === 'lqi' && ($singleComponent !== '' || $lqiCode !== '')) {
                continue;
            }

            if (is_array($value)) {
                foreach (['value', 'lqi', 'index'] as $nestedKey) {
                    if (array_key_exists($nestedKey, $value)) {
                        return $this->parseLqiValue($value[$nestedKey], true);
                    }
                }
            }

            return $this->parseLqiValue($value, true);
        }

        return [
            'present'       => false,
            'value'         => null,
            'indeterminate' => false
        ];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, int>
     */
    private function extractComponentLqis(array $row): array
    {
        $components = [];

        // The Berlin API returns LQI data as rows with an LQI code and a separate
        // value, for example: {"station":"mc010","lqi":"pm10","value":2}.
        $lqiCode = $this->normalizeComponentCode($this->extractLqiCode($row));
        if ($lqiCode !== '') {
            foreach (['value', 'index', 'grade', 'note'] as $valueKey) {
                if (!array_key_exists($valueKey, $row)) {
                    continue;
                }

                $parsed = $this->parseLqiValue($row[$valueKey], false);
                if ($parsed['value'] !== null) {
                    $components[$lqiCode] = $parsed['value'];
                }
                break;
            }
        }

        foreach ($row as $key => $value) {
            if (!is_string($key)) {
                continue;
            }

            $normalizedKey = $this->normalizeKey($key);
            foreach (array_keys(self::COMPONENT_CAPTIONS) as $component) {
                if (!$this->keyRepresentsComponent($normalizedKey, $component)) {
                    continue;
                }

                $parsed = $this->parseLqiValue($value, false);
                if ($parsed['value'] !== null) {
                    $components[$component] = $parsed['value'];
                }
            }
        }

        foreach (['components', 'componentLqis', 'component_lqis', 'indices', 'values'] as $containerKey) {
            $container = $row[$containerKey] ?? null;
            if (!is_array($container)) {
                continue;
            }

            if (array_is_list($container)) {
                foreach ($container as $entry) {
                    if (!is_array($entry)) {
                        continue;
                    }

                    $component = $this->extractComponentCode($entry);
                    if ($component === '') {
                        continue;
                    }

                    foreach (['lqi', 'index', 'value'] as $valueKey) {
                        if (!array_key_exists($valueKey, $entry)) {
                            continue;
                        }

                        $parsed = $this->parseLqiValue($entry[$valueKey], false);
                        if ($parsed['value'] !== null) {
                            $components[$component] = $parsed['value'];
                        }
                        break;
                    }
                }
            } else {
                foreach ($container as $componentKey => $componentValue) {
                    if (!is_string($componentKey)) {
                        continue;
                    }

                    $component = $this->normalizeComponentCode($componentKey);
                    if ($component === '') {
                        continue;
                    }

                    if (is_array($componentValue)) {
                        foreach (['lqi', 'index', 'value'] as $valueKey) {
                            if (array_key_exists($valueKey, $componentValue)) {
                                $componentValue = $componentValue[$valueKey];
                                break;
                            }
                        }
                    }

                    $parsed = $this->parseLqiValue($componentValue, false);
                    if ($parsed['value'] !== null) {
                        $components[$component] = $parsed['value'];
                    }
                }
            }
        }

        $singleComponent = $this->extractComponentCode($row);
        if ($singleComponent !== '') {
            foreach (['lqi', 'index', 'value'] as $valueKey) {
                if (!array_key_exists($valueKey, $row)) {
                    continue;
                }

                $parsed = $this->parseLqiValue($row[$valueKey], false);
                if ($parsed['value'] !== null) {
                    $components[$singleComponent] = $parsed['value'];
                }
                break;
            }
        }

        return $components;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function extractComponentCode(array $row): string
    {
        $rawComponentCode = $this->extractRawComponentCode($row);

        return $rawComponentCode === '' ? '' : $this->normalizeComponentCode($rawComponentCode);
    }

    /**
     * Returns the LQI series code used by /api/lqis/data. The field named
     * "lqi" can either contain the series code (lqi, pm10, no2, o3, co, so2)
     * or, in alternative response formats, the actual numeric index value.
     */
    private function extractLqiCode(array $row): string
    {
        foreach (['lqiCode', 'lqi_code', 'indexCode', 'index_code'] as $key) {
            $value = $row[$key] ?? null;
            if (is_string($value) && trim($value) !== '') {
                return $this->normalizeKey($value);
            }
        }

        $value = $row['lqi'] ?? null;
        if (!is_string($value)) {
            return '';
        }

        $normalized = $this->normalizeKey($value);
        if (in_array($normalized, ['lqi', 'overalllqi', 'airqualityindex'], true)) {
            return $normalized;
        }

        return $this->normalizeComponentCode($normalized);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function extractRawComponentCode(array $row): string
    {
        foreach (['core', 'component', 'componentCode', 'component_code', 'pollutant'] as $key) {
            $value = $row[$key] ?? null;
            if (is_string($value)) {
                return $this->normalizeKey($value);
            }
        }

        return '';
    }

    private function normalizeComponentCode(string $value): string
    {
        $normalized = $this->normalizeKey($value);

        foreach (array_keys(self::COMPONENT_CAPTIONS) as $component) {
            if (
                $normalized === $component
                || str_starts_with($normalized, $component)
                || str_ends_with($normalized, $component)
                || str_starts_with($normalized, 'lqi' . $component)
                || str_starts_with($normalized, 'index' . $component)
            ) {
                return $component;
            }
        }

        return '';
    }

    private function keyRepresentsComponent(string $normalizedKey, string $component): bool
    {
        return $normalizedKey === $component
            || str_starts_with($normalizedKey, 'lqi' . $component)
            || str_starts_with($normalizedKey, $component . 'lqi')
            || str_starts_with($normalizedKey, 'index' . $component)
            || str_starts_with($normalizedKey, $component . 'index');
    }

    /**
     * @return array{present: bool, value: int|null, indeterminate: bool}
     */
    private function parseLqiValue(mixed $value, bool $recognizeIndeterminate): array
    {
        if ($value === null && $recognizeIndeterminate) {
            return ['present' => true, 'value' => null, 'indeterminate' => true];
        }

        if (is_int($value) && $value >= 1 && $value <= 6) {
            return ['present' => true, 'value' => $value, 'indeterminate' => false];
        }

        if (is_float($value) && floor($value) === $value && $value >= 1 && $value <= 6) {
            return ['present' => true, 'value' => (int) $value, 'indeterminate' => false];
        }

        if (is_string($value)) {
            $trimmed = trim($value);
            if (preg_match('/^[1-6]$/', $trimmed) === 1) {
                return ['present' => true, 'value' => (int) $trimmed, 'indeterminate' => false];
            }

            if ($recognizeIndeterminate) {
                $normalized = $this->normalizeKey($trimmed);
                if (in_array($normalized, ['u', 'unknown', 'undetermined', 'unbestimmt', 'nichtbestimmbar'], true)) {
                    return ['present' => true, 'value' => null, 'indeterminate' => true];
                }
            }
        }

        return [
            'present'       => $value !== null,
            'value'         => null,
            'indeterminate' => false
        ];
    }

    /**
     * @param array<string, mixed> $row
     */
    private function extractTimestamp(array $row): int
    {
        foreach (['datetime', 'dateTime', 'timestamp', 'time', 'measuredAt', 'measurementTime', 'date'] as $key) {
            if (!array_key_exists($key, $row)) {
                continue;
            }

            $timestamp = $this->parseTimestamp($row[$key]);
            if ($timestamp > 0) {
                return $timestamp;
            }
        }

        return 0;
    }

    private function parseTimestamp(mixed $value): int
    {
        if (is_int($value)) {
            return $value > 20_000_000_000 ? (int) floor($value / 1000) : max(0, $value);
        }

        if (is_float($value)) {
            $timestamp = (int) floor($value);
            return $timestamp > 20_000_000_000 ? (int) floor($timestamp / 1000) : max(0, $timestamp);
        }

        if (!is_string($value) || trim($value) === '') {
            return 0;
        }

        $timestamp = strtotime($value);

        return $timestamp === false ? 0 : $timestamp;
    }

    /**
     * @return array<string, mixed>|list<array<string, mixed>>
     */
    private function requestApi(string $command): array
    {
        $request = [
            'DataID'    => self::DATA_ID_REQUEST,
            'Command'   => $command,
            'Parameters' => []
        ];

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

    private function stationLabel(string $code, string $name): string
    {
        $publicCode = $this->publicStationCode($code);
        $name = trim($name);

        if ($name === '') {
            return $publicCode !== '' ? $publicCode : strtoupper($code);
        }

        if ($publicCode !== '' && preg_match('/^' . preg_quote($publicCode, '/') . '\b/u', $name) !== 1) {
            return $publicCode . ' ' . $name;
        }

        return $name;
    }

    private function canonicalStationCode(string $code): string
    {
        $normalized = strtolower(trim($code));
        $normalized = preg_replace('/[^a-z0-9_-]/', '', $normalized) ?? '';

        if (preg_match('/^\d{1,3}$/', $normalized) === 1) {
            return 'mc' . str_pad($normalized, 3, '0', STR_PAD_LEFT);
        }

        return $normalized;
    }

    private function publicStationCode(string $code): string
    {
        $canonical = $this->canonicalStationCode($code);

        if (preg_match('/^(?:mc|mp)(\d+)$/', $canonical, $matches) === 1) {
            return $matches[1];
        }

        return strtoupper($code);
    }

    private function isPossibleStationCode(string $code): bool
    {
        return preg_match('/^(?:(?:mc|mp))?\d{1,4}$/i', trim($code)) === 1;
    }

    private function normalizeKey(string $key): string
    {
        $normalized = strtolower($key);
        $normalized = str_replace(['₂', '₃', '₁', '₀'], ['2', '3', '1', '0'], $normalized);

        return preg_replace('/[^a-z0-9]/', '', $normalized) ?? '';
    }

    private function stringValue(mixed $value, string $default = ''): string
    {
        return is_string($value) ? trim($value) : $default;
    }

    private function scheduleParentConnectionCheck(): void
    {
        $this->SetTimerInterval(
            self::TIMER_PARENT_CONNECTION,
            self::PARENT_CONNECTION_DELAY_MS
        );
    }

    private function initializeParentConnection(): void
    {
        if (!$this->hasParent()) {
            $this->SetTimerInterval(self::TIMER_UPDATE, 0);
            $this->SetStatus(self::STATUS_PARENT_MISSING);
            return;
        }

        $this->setConfiguredTimer();
        $this->SetStatus(IS_ACTIVE);

        if (IPS_GetKernelRunlevel() === KR_READY) {
            $this->UpdateOverview();
        }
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
