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
        'pm2'  => 'PM2,5',
        'no2'  => 'NO₂',
        'no'   => 'NO',
        'nox'  => 'NOₓ',
        'o3'   => 'O₃',
        'co'   => 'CO',
        'so2'  => 'SO₂',
        'chb'  => 'Benzene',
        'cht'  => 'Toluene',
        'ebc'  => 'EBC'
    ];

    /** @var array<string, string> */
    private const COMPONENT_UNITS = [
        'pm10' => 'µg/m³',
        'pm2'  => 'µg/m³',
        'no2'  => 'µg/m³',
        'no'   => 'µg/m³',
        'nox'  => 'µg/m³',
        'o3'   => 'µg/m³',
        'co'   => 'mg/m³',
        'so2'  => 'µg/m³',
        'chb'  => 'µg/m³',
        'cht'  => 'µg/m³',
        'ebc'  => 'µg/m³'
    ];

    /**
     * Components available for the Berlin-wide station comparison.
     *
     * @var array<string, array{property: string, caption: string, unit: string, digits: int, default: bool}>
     */
    private const COMPARISON_COMPONENTS = [
        'pm10' => ['property' => 'ComparePM10', 'caption' => 'Particulate matter PM10', 'unit' => 'µg/m³', 'digits' => 0, 'default' => true],
        'pm2'  => ['property' => 'ComparePM2', 'caption' => 'Particulate matter PM2.5', 'unit' => 'µg/m³', 'digits' => 0, 'default' => true],
        'no2'  => ['property' => 'CompareNO2', 'caption' => 'Nitrogen dioxide (NO₂)', 'unit' => 'µg/m³', 'digits' => 0, 'default' => true],
        'o3'   => ['property' => 'CompareO3', 'caption' => 'Ozone (O₃)', 'unit' => 'µg/m³', 'digits' => 0, 'default' => true],
        'co'   => ['property' => 'CompareCO', 'caption' => 'Carbon monoxide (CO)', 'unit' => 'mg/m³', 'digits' => 1, 'default' => false],
        'no'   => ['property' => 'CompareNO', 'caption' => 'Nitrogen monoxide (NO)', 'unit' => 'µg/m³', 'digits' => 0, 'default' => false],
        'nox'  => ['property' => 'CompareNOX', 'caption' => 'Nitrogen oxides (NOₓ)', 'unit' => 'µg/m³', 'digits' => 0, 'default' => false],
        'so2'  => ['property' => 'CompareSO2', 'caption' => 'Sulphur dioxide (SO₂)', 'unit' => 'µg/m³', 'digits' => 0, 'default' => false],
        'chb'  => ['property' => 'CompareCHB', 'caption' => 'Benzene', 'unit' => 'µg/m³', 'digits' => 1, 'default' => false],
        'cht'  => ['property' => 'CompareCHT', 'caption' => 'Toluene', 'unit' => 'µg/m³', 'digits' => 1, 'default' => false],
        'ebc'  => ['property' => 'CompareEBC', 'caption' => 'Elemental carbon (EBC)', 'unit' => 'µg/m³', 'digits' => 1, 'default' => false]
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

    private const WARNING_KEY_LQI = 'lqi:berlin';
    private const WARNING_TITLE_MAX_LENGTH = 32;
    private const WARNING_TEXT_MAX_LENGTH = 256;

    private const EXCEEDANCE_SEVERITY_APPROACHING = 1;
    private const EXCEEDANCE_SEVERITY_CRITICAL = 2;
    private const EXCEEDANCE_SEVERITY_REACHED = 3;
    private const EXCEEDANCE_SEVERITY_EXCEEDED = 4;

    public function Create(): void
    {
        parent::Create();

        $this->RegisterPropertyInteger('UpdateInterval', 15);
        $this->RegisterPropertyBoolean('WarningsEnabled', false);
        $this->RegisterPropertyInteger('WarningVisualizationID', 0);
        $this->RegisterPropertyInteger('WarningTargetID', 0);
        $this->RegisterPropertyBoolean('WarnOnLQI', true);
        $this->RegisterPropertyInteger('LQIWarningThreshold', 4);
        $this->RegisterPropertyBoolean('LQIOnlyOnDeterioration', true);
        $this->RegisterPropertyBoolean('WarnOnExceedanceApproach', true);
        $this->RegisterPropertyInteger('ExceedanceWarningPercent', 80);
        $this->RegisterPropertyInteger('ExceedanceCriticalPercent', 90);
        $this->RegisterPropertyInteger('ExceedanceWarningRemainingCount', 3);
        $this->RegisterPropertyBoolean('WarnOnExceedanceLimitReached', true);
        $this->RegisterPropertyBoolean('WarnOnExceedanceLimitExceeded', true);
        $this->RegisterPropertyBoolean('NotifyAllClear', true);
        $this->RegisterPropertyInteger('WarningReminderInterval', 0);

        $this->RegisterAttributeString('WarningStates', '{}');
        $this->RegisterAttributeInteger('LastWarningNotification', 0);

        foreach (self::COMPARISON_COMPONENTS as $definition) {
            $this->RegisterPropertyBoolean($definition['property'], $definition['default']);
        }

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

        if (!$this->ReadPropertyBoolean('WarningsEnabled')) {
            $this->clearWarningState();
        }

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

    public function SendTestWarning(): string
    {
        if (!$this->ReadPropertyBoolean('WarningsEnabled')) {
            return $this->Translate('Overview warnings are disabled.');
        }

        $visualizationID = $this->ReadPropertyInteger('WarningVisualizationID');
        if ($visualizationID <= 0 || !IPS_InstanceExists($visualizationID)) {
            return $this->Translate('No valid tile visualization has been selected.');
        }

        $sent = $this->postWarningNotification(
            $this->Translate('LMNB test'),
            $this->Translate('Test notification for the Berlin air-quality overview.'),
            false
        );

        return $sent
            ? $this->Translate('The test notification was sent successfully.')
            : $this->Translate('The test notification could not be sent. Please check the selected visualization and debug output.');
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
            $componentData = $this->requestApi('GetComponents');
            $coreData = $this->requestApi('GetCores');

            $stationMap = $this->buildStationMap($stationData);
            $summary = array_merge(
                $this->buildOverviewSummary($lqiData, $stationMap),
                $this->buildAlertSummary($alertData),
                $this->buildExceedanceSummary(
                    $exceedanceData,
                    $this->buildExceedanceDefinitionMap($exceedanceDefinitionData),
                    $stationMap
                ),
                $this->buildPollutantComparisonSummary($stationData),
                $this->buildComponentCatalogSummary($componentData, $coreData)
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

            $this->SendDebug(
                'PollutantComparisonSummary',
                sprintf(
                    '%d selected components, %d components with current values, %d distinct stations',
                    $summary['comparisonSelectedComponents'],
                    $summary['comparisonAvailableComponents'],
                    $summary['comparisonStationCount']
                ),
                0
            );

            $this->SendDebug(
                'ComponentCatalogSummary',
                sprintf(
                    '%d core components, %d measurement series, %d measurement periods',
                    $summary['catalogCoreCount'],
                    $summary['catalogSeriesCount'],
                    $summary['catalogPeriodCount']
                ),
                0
            );

            if ($summary['evaluatedStations'] === 0 && $summary['indeterminateStations'] === 0) {
                $this->SetStatus(self::STATUS_NO_DATA);
                return false;
            }

            $this->writeSummaryValues($summary);
            $this->evaluateWarnings($summary, true);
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
            'AlertHtml',
            $this->Translate('Notice overview'),
            VARIABLETYPE_STRING,
            $this->webContentPresentation(),
            225,
            true
        );
        if ($created) {
            $this->SetValue('AlertHtml', $this->buildAlertHtml([]));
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
            'ExceedanceHtml',
            $this->Translate('Exceedance overview'),
            VARIABLETYPE_STRING,
            $this->webContentPresentation(),
            275,
            true
        );
        if ($created) {
            $this->SetValue('ExceedanceHtml', $this->buildExceedanceHtml([], 0, 0, 0));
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

        $created = $this->MaintainVariable(
            'PollutantComparisonHtml',
            $this->Translate('Berlin-wide pollutant comparison'),
            VARIABLETYPE_STRING,
            $this->webContentPresentation(),
            290,
            true
        );
        if ($created) {
            $this->SetValue(
                'PollutantComparisonHtml',
                $this->buildPollutantComparisonHtml([], [], count($this->selectedComparisonComponents()))
            );
        }

        $created = $this->MaintainVariable(
            'PollutantComparisonDataTime',
            $this->Translate('Pollutant comparison data time'),
            VARIABLETYPE_INTEGER,
            $this->dateTimePresentation(),
            300,
            true
        );
        if ($created) {
            $this->SetValue('PollutantComparisonDataTime', 0);
        }

        $created = $this->MaintainVariable(
            'ComponentCatalogHtml',
            $this->Translate('Component and pollutant catalog'),
            VARIABLETYPE_STRING,
            $this->webContentPresentation(),
            310,
            true
        );
        if ($created) {
            $this->SetValue('ComponentCatalogHtml', $this->buildComponentCatalogHtml([]));
        }

        $created = $this->MaintainVariable(
            'ComponentCatalogDataTime',
            $this->Translate('Component catalog data time'),
            VARIABLETYPE_INTEGER,
            $this->dateTimePresentation(),
            320,
            true
        );
        if ($created) {
            $this->SetValue('ComponentCatalogDataTime', 0);
        }

        $created = $this->MaintainVariable(
            'WarningActive',
            $this->Translate('Warning active'),
            VARIABLETYPE_BOOLEAN,
            $this->booleanPresentation($this->Translate('Yes'), $this->Translate('No')),
            330,
            true
        );
        if ($created) {
            $this->SetValue('WarningActive', false);
        }

        $created = $this->MaintainVariable(
            'ActiveWarningCount',
            $this->Translate('Active warnings'),
            VARIABLETYPE_INTEGER,
            $this->countPresentation('warnings'),
            340,
            true
        );
        if ($created) {
            $this->SetValue('ActiveWarningCount', 0);
        }

        $created = $this->MaintainVariable(
            'WarningDetails',
            $this->Translate('Warning details'),
            VARIABLETYPE_STRING,
            $this->textPresentation(true),
            350,
            true
        );
        if ($created) {
            $this->SetValue('WarningDetails', '');
        }

        $created = $this->MaintainVariable(
            'LastWarning',
            $this->Translate('Last warning'),
            VARIABLETYPE_INTEGER,
            $this->dateTimePresentation(),
            360,
            true
        );
        if ($created) {
            $this->SetValue('LastWarning', max(0, $this->ReadAttributeInteger('LastWarningNotification')));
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
    private function booleanPresentation(string $trueCaption, string $falseCaption): array
    {
        return [
            'PRESENTATION' => VARIABLE_PRESENTATION_VALUE_PRESENTATION,
            'OPTIONS'      => $this->encodeJson(
                [
                    [
                        'Value'   => false,
                        'Caption' => $falseCaption
                    ],
                    [
                        'Value'   => true,
                        'Caption' => $trueCaption
                    ]
                ],
                '[]'
            )
        ];
    }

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
    private function webContentPresentation(): array
    {
        return [
            'PRESENTATION' => VARIABLE_PRESENTATION_WEB_CONTENT,
            'HTML_TYPE'    => 0,
            'PADDING'      => true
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
        $this->SetValue('AlertHtml', $summary['alertHtml']);
        $this->SetValue('ExceedanceStations', $summary['exceedanceStations']);
        $this->SetValue('ExceedanceSeries', $summary['exceedanceSeries']);
        $this->SetValue('ExceededAllowedCounts', $summary['exceededAllowedCounts']);
        $this->SetValue('ExceedanceDetails', $summary['exceedanceDetails']);
        $this->SetValue('ExceededAllowedCountDetails', $summary['exceededAllowedCountDetails']);
        $this->SetValue('ExceedanceHtml', $summary['exceedanceHtml']);
        $this->SetValue('ExceedanceDataTime', $summary['exceedanceDataTime']);
        $this->SetValue('PollutantComparisonHtml', $summary['pollutantComparisonHtml']);
        $this->SetValue('PollutantComparisonDataTime', $summary['pollutantComparisonDataTime']);
        $this->SetValue('ComponentCatalogHtml', $summary['componentCatalogHtml']);
        $this->SetValue('ComponentCatalogDataTime', $summary['componentCatalogDataTime']);
    }

    /**
     * @param array<string, mixed>|list<array<string, mixed>> $stationData
     *
     * @return array<string, string>
     */
    private function buildStationMap(array $stationData): array
    {
        $rows = $this->normalizeStationRows($stationData);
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
     * Station metadata must not be passed through normalizeRows(), because the
     * station response itself contains list fields such as "lqis". Those lists
     * are measurement capabilities, not nested station records.
     *
     * @param array<string, mixed>|list<array<string, mixed>> $stationData
     *
     * @return list<array<string, mixed>>
     */
    private function normalizeStationRows(array $stationData): array
    {
        if (array_is_list($stationData)) {
            return array_values(
                array_filter(
                    $stationData,
                    static fn (mixed $row): bool => is_array($row)
                )
            );
        }

        foreach (['stations', 'data', 'items', 'values', 'results'] as $containerKey) {
            $container = $stationData[$containerKey] ?? null;
            if (is_array($container)) {
                $rows = $this->normalizeStationRows($container);
                if ($rows !== []) {
                    return $rows;
                }
            }
        }

        $rows = [];
        foreach ($stationData as $key => $row) {
            if (!is_array($row) || array_is_list($row)) {
                continue;
            }

            if ($this->extractStationCode($row) === '' && is_string($key) && $this->isPossibleStationCode($key)) {
                $row['code'] = $key;
            }

            if ($this->extractStationCode($row) !== '') {
                $rows[] = $row;
            }
        }

        return $rows;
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
     * @return array{alertCount: int, alertDetails: string, alertHtml: string}
     */
    private function buildAlertSummary(array $alertData): array
    {
        $alerts = $this->normalizeSimpleRows($alertData, ['alerts', 'data', 'items', 'results']);
        $details = [];
        $htmlAlerts = [];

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
            $htmlAlerts[] = [
                'level'        => $level,
                'levelCaption' => $levelCaption,
                'title'        => $title,
                'summary'      => $summary,
                'body'         => $body
            ];
        }

        return [
            'alertCount'   => count($details),
            'alertDetails' => $details !== []
                ? implode(PHP_EOL . PHP_EOL, $details)
                : $this->Translate('No current notices.'),
            'alertHtml'    => $this->buildAlertHtml($htmlAlerts)
        ];
    }

    /**
     * @param array<string, mixed>|list<array<string, mixed>> $definitionData
     *
     * @return array<string, array{
     *     code: string,
     *     core: string,
     *     name: string,
     *     maxCount: int|null,
     *     threshold: float|null,
     *     unit: string
     * }>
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

            $core = $this->normalizeComponentCode($this->stringValue($row['core'] ?? null));

            $definitions[$code] = [
                'code'      => $this->stringValue($row['component'] ?? $row['code'] ?? null),
                'core'      => $core,
                'name'      => $this->stringValue($row['name'] ?? null),
                'maxCount'  => $this->nonNegativeInteger($row['maxCount'] ?? null),
                'threshold' => $this->nonNegativeNumber($row['value'] ?? null),
                'unit'      => self::COMPONENT_UNITS[$core] ?? ''
            ];
        }

        return $definitions;
    }

    /**
     * @param array<string, mixed>|list<array<string, mixed>> $exceedanceData
     * @param array<string, array{
     *     code: string,
     *     core: string,
     *     name: string,
     *     maxCount: int|null,
     *     threshold: float|null,
     *     unit: string
     * }> $definitions
     * @param array<string, string> $stationMap
     *
     * @return array{
     *     exceedanceStations: int,
     *     exceedanceSeries: int,
     *     exceededAllowedCounts: int,
     *     exceedanceDetails: string,
     *     exceededAllowedCountDetails: string,
     *     exceedanceHtml: string,
     *     exceedanceDataTime: int,
     *     exceedanceWarningRecords: list<array<string, mixed>>
     * }
     */
    private function buildExceedanceSummary(array $exceedanceData, array $definitions, array $stationMap): array
    {
        $stationCodes = [];
        $details = [];
        $exceededDetails = [];
        $records = [];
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

            // The overview intentionally lists only series with at least one recorded exceedance.
            if ($count === 0) {
                continue;
            }

            $canonicalStationCode = $this->canonicalStationCode($stationCode);
            $stationCodes[$canonicalStationCode] = true;

            $core = $this->normalizeComponentCode($this->stringValue($row['core'] ?? null));
            $definition = $definitions[$normalizedComponentCode] ?? [
                'code'      => $componentCode,
                'core'      => $core,
                'name'      => '',
                'maxCount'  => null,
                'threshold' => null,
                'unit'      => self::COMPONENT_UNITS[$core] ?? ''
            ];

            $stationCaption = $stationMap[$canonicalStationCode]
                ?? $this->stationLabel($canonicalStationCode, '');
            $period = $this->normalizeKey($this->stringValue($row['period'] ?? null));
            $pollutantCaption = $this->exceedancePollutantCaption($row, $definition);
            $periodCaption = $this->exceedancePeriodCaption($period);
            $definitionName = trim($definition['name']);
            $maxCount = $definition['maxCount'];
            $threshold = $definition['threshold'];
            $thresholdUnit = $definition['unit'];

            $countText = $this->formatExceedanceCount($count, $period);
            $permittedText = $maxCount === null
                ? $this->Translate('No permitted maximum supplied')
                : sprintf(
                    $this->Translate('%d permitted per calendar year'),
                    $maxCount
                );
            $thresholdText = $threshold === null
                ? ''
                : sprintf(
                    $this->Translate('threshold %s %s'),
                    $this->formatNumber($threshold),
                    $thresholdUnit
                );

            $subjectParts = array_values(array_filter([
                $pollutantCaption,
                $periodCaption,
                $definitionName
            ], static fn (string $part): bool => $part !== ''));

            $detailParts = [
                sprintf('%s – %s', $stationCaption, implode(', ', $subjectParts)),
                $countText,
                $permittedText
            ];
            if ($thresholdText !== '') {
                $detailParts[] = $thresholdText;
            }

            $detail = implode(': ', [array_shift($detailParts), implode('; ', $detailParts)]);
            $details[] = $detail;

            $exceeded = $maxCount !== null && $count > $maxCount;
            if ($exceeded) {
                $exceededDetails[] = $detail;
            }

            $records[] = [
                'station'          => $stationCaption,
                'stationCode'      => $canonicalStationCode,
                'componentCode'    => $normalizedComponentCode,
                'pollutant'        => $pollutantCaption,
                'definitionName'   => $definitionName,
                'period'           => $period,
                'periodCaption'    => $periodCaption,
                'threshold'        => $threshold,
                'thresholdUnit'    => $thresholdUnit,
                'count'            => $count,
                'maxCount'         => $maxCount,
                'exceeded'         => $exceeded
            ];
        }

        natcasesort($details);
        natcasesort($exceededDetails);
        usort(
            $records,
            static function (array $left, array $right): int {
                $groupOrder = strnatcasecmp(
                    (string) $left['pollutant'] . (string) $left['periodCaption'],
                    (string) $right['pollutant'] . (string) $right['periodCaption']
                );
                if ($groupOrder !== 0) {
                    return $groupOrder;
                }

                $statusOrder = ((int) $right['exceeded']) <=> ((int) $left['exceeded']);
                if ($statusOrder !== 0) {
                    return $statusOrder;
                }

                return strnatcasecmp((string) $left['station'], (string) $right['station']);
            }
        );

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
            'exceedanceHtml'              => $this->buildExceedanceHtml(
                $records,
                count($stationCodes),
                count($details),
                count($exceededDetails)
            ),
            'exceedanceDataTime'          => $exceedanceDataTime,
            'exceedanceWarningRecords'    => $records
        ];
    }

    /**
     * @param array<string, mixed>|list<array<string, mixed>> $stationData
     *
     * @return array{
     *     pollutantComparisonHtml: string,
     *     pollutantComparisonDataTime: int,
     *     comparisonSelectedComponents: int,
     *     comparisonAvailableComponents: int,
     *     comparisonStationCount: int
     * }
     */
    private function buildPollutantComparisonSummary(array $stationData): array
    {
        $selectedComponents = $this->selectedComparisonComponents();
        $activeStations = $this->buildActiveStationMap($stationData);
        $sections = [];
        $unavailableComponents = [];
        $stationCodes = [];
        $latestTimestamp = 0;

        foreach ($selectedComponents as $core => $definition) {
            try {
                $data = $this->requestApi(
                    'GetCoreData',
                    $core,
                    [
                        'period'       => '1h',
                        'timespan'     => 'lastday',
                        'stationgroup' => 'all'
                    ]
                );

                $records = $this->buildPollutantComparisonRecords($data, $core, $activeStations);
                if ($records === []) {
                    $unavailableComponents[] = $this->Translate($definition['caption']);
                    continue;
                }

                $values = array_column($records, 'value');
                $mean = array_sum($values) / count($values);
                $maximum = max($values);
                $minimum = min($values);

                foreach ($records as $record) {
                    $stationCodes[$record['stationCode']] = true;
                    $latestTimestamp = max($latestTimestamp, $record['timestamp']);
                }

                $sections[] = [
                    'core'      => $core,
                    'caption'   => $this->Translate($definition['caption']),
                    'unit'      => $definition['unit'],
                    'digits'    => $definition['digits'],
                    'records'   => $records,
                    'mean'      => $mean,
                    'maximum'   => $maximum,
                    'minimum'   => $minimum
                ];
            } catch (Throwable $exception) {
                $this->SendDebug(
                    'PollutantComparison.' . $core,
                    sprintf('%s: %s', $exception::class, $exception->getMessage()),
                    0
                );
                $unavailableComponents[] = $this->Translate($definition['caption']);
            }
        }

        return [
            'pollutantComparisonHtml'        => $this->buildPollutantComparisonHtml(
                $sections,
                array_values(array_unique($unavailableComponents)),
                count($selectedComponents)
            ),
            'pollutantComparisonDataTime'    => $latestTimestamp,
            'comparisonSelectedComponents'   => count($selectedComponents),
            'comparisonAvailableComponents'  => count($sections),
            'comparisonStationCount'         => count($stationCodes)
        ];
    }

    /**
     * @param array<string, mixed>|list<array<string, mixed>> $componentData
     * @param array<string, mixed>|list<array<string, mixed>> $coreData
     *
     * @return array{
     *     componentCatalogHtml: string,
     *     componentCatalogDataTime: int,
     *     catalogCoreCount: int,
     *     catalogSeriesCount: int,
     *     catalogPeriodCount: int
     * }
     */
    private function buildComponentCatalogSummary(array $componentData, array $coreData): array
    {
        $catalog = $this->buildComponentCatalog($componentData, $coreData);
        $seriesCount = 0;
        $periods = [];

        foreach ($catalog as $entry) {
            $seriesCount += count($entry['series']);
            foreach (array_keys($entry['periods']) as $period) {
                $periods[$period] = true;
            }
        }

        return [
            'componentCatalogHtml'     => $this->buildComponentCatalogHtml($catalog),
            'componentCatalogDataTime' => $catalog === [] ? 0 : time(),
            'catalogCoreCount'         => count($catalog),
            'catalogSeriesCount'       => $seriesCount,
            'catalogPeriodCount'       => count($periods)
        ];
    }

    /**
     * @param array<string, mixed>|list<array<string, mixed>> $componentData
     * @param array<string, mixed>|list<array<string, mixed>> $coreData
     *
     * @return array<string, array{
     *     core: string,
     *     formula: string,
     *     name: string,
     *     description: string,
     *     units: array<string, true>,
     *     periods: array<string, true>,
     *     series: array<string, array{code: string, period: string, unit: string}>,
     *     activity: int
     * }>
     */
    private function buildComponentCatalog(array $componentData, array $coreData): array
    {
        $catalog = [];

        foreach ($this->normalizeMetadataRows($coreData, ['cores']) as $row) {
            $core = $this->extractCatalogCoreCode($row);
            if ($core === '') {
                continue;
            }

            $entry = $catalog[$core] ?? $this->newCatalogEntry($core);
            $name = $this->catalogStringValue($row, ['name', 'caption', 'title', 'label', 'shortName', 'longName']);
            $description = $this->catalogDescriptionValue($row);
            $unit = $this->catalogStringValue($row, ['unit', 'measurementUnit', 'measurement_unit']);

            if ($name !== '') {
                $entry['name'] = $name;
            }
            if ($description !== '') {
                $entry['description'] = $description;
            }
            if ($unit !== '') {
                $entry['units'][$unit] = true;
            }

            $entry['activity'] = $this->mergeCatalogActivity(
                $entry['activity'],
                $this->catalogActivity($row)
            );
            $catalog[$core] = $entry;
        }

        foreach ($this->normalizeMetadataRows($componentData, ['components']) as $row) {
            $componentCode = $this->extractCatalogComponentCode($row);
            $core = $this->extractCatalogComponentCore($row, $componentCode);
            if ($core === '') {
                continue;
            }

            $entry = $catalog[$core] ?? $this->newCatalogEntry($core);
            $name = $this->catalogStringValue($row, ['name', 'caption', 'title', 'label', 'shortName', 'longName']);
            $description = $this->catalogDescriptionValue($row);
            $period = $this->catalogStringValue($row, ['period', 'aggregation', 'interval', 'scope']);
            $unit = $this->catalogStringValue($row, ['unit', 'measurementUnit', 'measurement_unit']);

            if ($entry['name'] === '' && $name !== '') {
                $entry['name'] = $name;
            }
            if ($entry['description'] === '' && $description !== '') {
                $entry['description'] = $description;
            }
            if ($unit !== '') {
                $entry['units'][$unit] = true;
            }
            if ($period !== '') {
                $entry['periods'][$period] = true;
            }
            if ($componentCode !== '') {
                $entry['series'][$componentCode] = [
                    'code'   => $componentCode,
                    'period' => $period,
                    'unit'   => $unit
                ];
            }

            $entry['activity'] = $this->mergeCatalogActivity(
                $entry['activity'],
                $this->catalogActivity($row)
            );
            $catalog[$core] = $entry;
        }

        foreach ($catalog as $core => &$entry) {
            if ($entry['name'] === '') {
                $entry['name'] = $this->catalogFallbackName($core);
            }

            uksort(
                $entry['periods'],
                fn (string $left, string $right): int => $this->catalogPeriodPosition($left)
                    <=> $this->catalogPeriodPosition($right)
                    ?: strcasecmp($left, $right)
            );
            uasort(
                $entry['series'],
                fn (array $left, array $right): int => $this->catalogPeriodPosition($left['period'])
                    <=> $this->catalogPeriodPosition($right['period'])
                    ?: strcasecmp($left['code'], $right['code'])
            );
        }
        unset($entry);

        uksort(
            $catalog,
            static function (string $left, string $right): int {
                $order = array_keys(self::COMPARISON_COMPONENTS);
                $leftPosition = array_search($left, $order, true);
                $rightPosition = array_search($right, $order, true);
                $leftPosition = $leftPosition === false ? PHP_INT_MAX : $leftPosition;
                $rightPosition = $rightPosition === false ? PHP_INT_MAX : $rightPosition;

                return $leftPosition <=> $rightPosition ?: strcasecmp($left, $right);
            }
        );

        return $catalog;
    }

    /**
     * @return array{
     *     core: string,
     *     formula: string,
     *     name: string,
     *     description: string,
     *     units: array<string, true>,
     *     periods: array<string, true>,
     *     series: array<string, array{code: string, period: string, unit: string}>,
     *     activity: int
     * }
     */
    private function newCatalogEntry(string $core): array
    {
        return [
            'core'        => $core,
            'formula'     => self::COMPONENT_CAPTIONS[$core] ?? strtoupper($core),
            'name'        => '',
            'description' => '',
            'units'       => [],
            'periods'     => [],
            'series'      => [],
            'activity'    => 0
        ];
    }

    /**
     * @param array<string, mixed>|list<array<string, mixed>> $data
     * @param list<string>                                     $specificContainers
     *
     * @return list<array<string, mixed>>
     */
    private function normalizeMetadataRows(array $data, array $specificContainers): array
    {
        if (array_is_list($data)) {
            return array_values(array_filter($data, static fn (mixed $row): bool => is_array($row)));
        }

        foreach (array_merge($specificContainers, ['data', 'items', 'results', 'values']) as $containerKey) {
            $container = $data[$containerKey] ?? null;
            if (is_array($container)) {
                return $this->normalizeMetadataRows($container, $specificContainers);
            }
        }

        if (
            $this->catalogStringValue($data, ['code', 'core', 'name', 'caption', 'title', 'label']) !== ''
        ) {
            return [$data];
        }

        $rows = [];
        foreach ($data as $key => $value) {
            if (!is_array($value)) {
                continue;
            }

            if (!array_is_list($value) && is_string($key)) {
                if ($this->catalogStringValue($value, ['code', 'core']) === '') {
                    $value['code'] = $key;
                }
                $rows[] = $value;
                continue;
            }

            foreach ($this->normalizeMetadataRows($value, $specificContainers) as $row) {
                $rows[] = $row;
            }
        }

        return $rows;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function extractCatalogCoreCode(array $row): string
    {
        $value = $this->catalogStringValue($row, ['core', 'code', 'id', 'slug', 'pollutant']);

        return $this->normalizeCatalogCoreCode($value);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function extractCatalogComponentCode(array $row): string
    {
        $value = strtolower($this->catalogStringValue($row, ['code', 'component', 'componentCode', 'component_code', 'id']));

        return preg_replace('/[^a-z0-9_-]/', '', $value) ?? '';
    }

    /**
     * @param array<string, mixed> $row
     */
    private function extractCatalogComponentCore(array $row, string $componentCode): string
    {
        $value = $this->catalogStringValue($row, ['core', 'coreCode', 'core_code', 'pollutant']);
        if ($value !== '') {
            return $this->normalizeCatalogCoreCode($value);
        }

        if ($componentCode === '') {
            return '';
        }

        $segments = explode('_', $componentCode);

        return $this->normalizeCatalogCoreCode($segments[0] ?? '');
    }

    private function normalizeCatalogCoreCode(string $value): string
    {
        $known = $this->normalizeComponentCode($value);
        if ($known !== '') {
            return $known;
        }

        $normalized = strtolower(trim($value));
        $normalized = str_replace(['₂', '₃', '₁', '₀', ',', '.'], ['2', '3', '1', '0', '', ''], $normalized);
        $normalized = preg_replace('/_(?:1h|8h|8hg|24h|24hg|1d|1m|12m|12mg|1y)$/', '', $normalized) ?? $normalized;

        return preg_replace('/[^a-z0-9-]/', '', $normalized) ?? '';
    }

    /**
     * @param array<string, mixed> $row
     * @param list<string>         $keys
     */
    private function catalogStringValue(array $row, array $keys): string
    {
        foreach ($keys as $key) {
            $value = $row[$key] ?? null;
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }

        return '';
    }

    /**
     * @param array<string, mixed> $row
     */
    private function catalogDescriptionValue(array $row): string
    {
        $description = $this->catalogStringValue(
            $row,
            ['description', 'details', 'information', 'info', 'text', 'tooltip', 'help']
        );
        if ($description === '') {
            return '';
        }

        $plainText = html_entity_decode(strip_tags($description), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $plainText) ?? $plainText);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function catalogActivity(array $row): int
    {
        foreach (['archived', 'archive', 'isArchived', 'is_archived'] as $key) {
            if (array_key_exists($key, $row) && $this->booleanValue($row[$key])) {
                return -1;
            }
        }

        foreach (['active', 'isActive', 'is_active', 'enabled'] as $key) {
            if (!array_key_exists($key, $row)) {
                continue;
            }

            return $this->booleanValue($row[$key]) ? 1 : -1;
        }

        $status = $this->normalizeKey($this->catalogStringValue($row, ['status', 'state']));
        if (in_array($status, ['active', 'aktiv', 'online'], true)) {
            return 1;
        }
        if (in_array($status, ['archived', 'archive', 'inactive', 'inaktiv', 'offline'], true)) {
            return -1;
        }

        return 0;
    }

    private function mergeCatalogActivity(int $current, int $incoming): int
    {
        if ($current === 1 || $incoming === 1) {
            return 1;
        }

        return $current === -1 || $incoming === -1 ? -1 : 0;
    }

    private function catalogFallbackName(string $core): string
    {
        $definition = self::COMPARISON_COMPONENTS[$core] ?? null;
        if (is_array($definition)) {
            return $this->Translate($definition['caption']);
        }

        return self::COMPONENT_CAPTIONS[$core] ?? strtoupper($core);
    }

    private function catalogPeriodPosition(string $period): int
    {
        $normalized = strtolower(trim($period));
        $positions = [
            '1h'   => 10,
            '8h'   => 20,
            '8hg'  => 21,
            '24h'  => 30,
            '24hg' => 31,
            '1d'   => 32,
            '1m'   => 40,
            '12m'  => 50,
            '12mg' => 51,
            '1y'   => 60
        ];

        return $positions[$normalized] ?? 1000;
    }

    private function catalogPeriodCaption(string $period): string
    {
        return match (strtolower(trim($period))) {
            '1h'        => $this->Translate('Hourly values'),
            '8h', '8hg' => $this->Translate('Rolling 8-hour values'),
            '24h', '1d' => $this->Translate('Daily values'),
            '24hg'      => $this->Translate('Rolling 24-hour values'),
            '1m'        => $this->Translate('Monthly values'),
            '12m', '12mg' => $this->Translate('Rolling 12-month values'),
            '1y'        => $this->Translate('Annual values'),
            default     => strtoupper(trim($period))
        };
    }

    /**
     * @param array<string, array{
     *     core: string,
     *     formula: string,
     *     name: string,
     *     description: string,
     *     units: array<string, true>,
     *     periods: array<string, true>,
     *     series: array<string, array{code: string, period: string, unit: string}>,
     *     activity: int
     * }> $catalog
     */
    private function buildComponentCatalogHtml(array $catalog): string
    {
        $seriesCount = 0;
        $periods = [];
        $pollutants = [];
        $otherComponents = [];

        foreach ($catalog as $core => $entry) {
            $seriesCount += count($entry['series']);
            foreach (array_keys($entry['periods']) as $period) {
                $periods[$period] = true;
            }

            if (isset(self::COMPARISON_COMPONENTS[$core])) {
                $pollutants[$core] = $entry;
            } else {
                $otherComponents[$core] = $entry;
            }
        }

        $metrics = sprintf(
            '<div class="lmnb-metrics">'
            . '<div class="lmnb-metric"><strong>%d</strong><span>%s</span></div>'
            . '<div class="lmnb-metric"><strong>%d</strong><span>%s</span></div>'
            . '<div class="lmnb-metric"><strong>%d</strong><span>%s</span></div>'
            . '</div>',
            count($catalog),
            $this->escapeHtml($this->Translate('core components')),
            $seriesCount,
            $this->escapeHtml($this->Translate('measurement series')),
            count($periods),
            $this->escapeHtml($this->Translate('measurement periods'))
        );

        $explanation = sprintf(
            '<div class="lmnb-explainer"><strong>%s</strong><p>%s</p><p class="lmnb-muted">%s</p></div>',
            $this->escapeHtml($this->Translate('How to read the catalog')),
            $this->escapeHtml(
                $this->Translate(
                    'The catalog combines pollutant descriptions from the core-component endpoint with units, measurement periods and available series from the measuring-component endpoint.'
                )
            ),
            $this->escapeHtml(
                $this->Translate(
                    'The information is supplied by the Berlin air quality monitoring API. Availability can differ between monitoring stations and over time.'
                )
            )
        );

        if ($catalog === []) {
            $content = sprintf(
                '<div class="lmnb-empty"><div class="lmnb-empty-icon">i</div><div><strong>%s</strong><p>%s</p></div></div>',
                $this->escapeHtml($this->Translate('No component catalog data available.')),
                $this->escapeHtml($this->Translate('The API did not provide usable component or pollutant definitions.'))
            );
        } else {
            $sections = [];
            if ($pollutants !== []) {
                $sections[] = $this->buildCatalogSection(
                    $this->Translate('Air pollutants'),
                    $this->Translate('Pollutants supported by the LMNB station and Berlin-wide comparison modules.'),
                    $pollutants
                );
            }
            if ($otherComponents !== []) {
                $sections[] = $this->buildCatalogSection(
                    $this->Translate('Other measuring components'),
                    $this->Translate('Additional component definitions supplied by the API.'),
                    $otherComponents
                );
            }

            $content = '<div class="lmnb-catalog-stack">' . implode('', $sections) . '</div>';
        }

        return $this->webContentStyles()
            . '<section class="lmnb-web" aria-label="'
            . $this->escapeHtml($this->Translate('Component and pollutant catalog'))
            . '">'
            . '<header class="lmnb-header">'
            . '<div><div class="lmnb-eyebrow">'
            . $this->escapeHtml($this->Translate('Berlin air quality monitoring network'))
            . '</div><h2>'
            . $this->escapeHtml($this->Translate('Component and pollutant catalog'))
            . '</h2></div>'
            . '<div class="lmnb-counter"><strong>'
            . count($catalog)
            . '</strong><span>'
            . $this->escapeHtml($this->Translate(count($catalog) === 1 ? 'component' : 'components'))
            . '</span></div>'
            . '</header>'
            . $explanation
            . $metrics
            . $content
            . '</section>';
    }

    /**
     * @param array<string, array{
     *     core: string,
     *     formula: string,
     *     name: string,
     *     description: string,
     *     units: array<string, true>,
     *     periods: array<string, true>,
     *     series: array<string, array{code: string, period: string, unit: string}>,
     *     activity: int
     * }> $entries
     */
    private function buildCatalogSection(string $title, string $description, array $entries): string
    {
        $cards = [];
        foreach ($entries as $entry) {
            $cards[] = $this->buildCatalogCard($entry);
        }

        return '<section class="lmnb-catalog-group">'
            . '<header class="lmnb-catalog-group-head"><div><h3>'
            . $this->escapeHtml($title)
            . '</h3><p>'
            . $this->escapeHtml($description)
            . '</p></div><span class="lmnb-badge">'
            . count($entries)
            . '</span></header>'
            . '<div class="lmnb-grid lmnb-catalog-grid">'
            . implode('', $cards)
            . '</div></section>';
    }

    /**
     * @param array{
     *     core: string,
     *     formula: string,
     *     name: string,
     *     description: string,
     *     units: array<string, true>,
     *     periods: array<string, true>,
     *     series: array<string, array{code: string, period: string, unit: string}>,
     *     activity: int
     * } $entry
     */
    private function buildCatalogCard(array $entry): string
    {
        $status = '';
        $statusClass = '';
        if ($entry['activity'] === 1) {
            $status = $this->Translate('Active');
            $statusClass = ' lmnb-catalog-active';
        } elseif ($entry['activity'] === -1) {
            $status = $this->Translate('Archived');
            $statusClass = ' lmnb-catalog-archived';
        }

        $unitText = $entry['units'] === []
            ? $this->Translate('Not specified by API')
            : implode(', ', array_keys($entry['units']));
        $periodCaptions = [];
        foreach (array_keys($entry['periods']) as $period) {
            $periodCaptions[] = $this->catalogPeriodCaption($period);
        }
        $periodText = $periodCaptions === []
            ? $this->Translate('Not specified by API')
            : implode(', ', array_values(array_unique($periodCaptions)));

        $description = $entry['description'] !== ''
            ? $entry['description']
            : $this->Translate('No description supplied by the API.');

        $seriesDetails = '';
        if ($entry['series'] !== []) {
            $rows = [];
            foreach ($entry['series'] as $series) {
                $details = [];
                if ($series['period'] !== '') {
                    $details[] = $this->catalogPeriodCaption($series['period']);
                }
                if ($series['unit'] !== '') {
                    $details[] = $series['unit'];
                }

                $rows[] = '<li><code>'
                    . $this->escapeHtml($series['code'])
                    . '</code><span>'
                    . $this->escapeHtml(implode(' · ', $details))
                    . '</span></li>';
            }

            $seriesDetails = '<details class="lmnb-catalog-details"><summary>'
                . $this->escapeHtml(
                    sprintf(
                        $this->Translate('%d available measurement series'),
                        count($entry['series'])
                    )
                )
                . '</summary><ul>'
                . implode('', $rows)
                . '</ul></details>';
        }

        return '<article class="lmnb-card lmnb-catalog-card'
            . $statusClass
            . '"><div class="lmnb-card-top"><span class="lmnb-badge">'
            . $this->escapeHtml($entry['formula'])
            . '</span>'
            . ($status !== '' ? '<span class="lmnb-status">' . $this->escapeHtml($status) . '</span>' : '')
            . '</div><h3>'
            . $this->escapeHtml($entry['name'])
            . '</h3><p class="lmnb-catalog-description">'
            . $this->escapeHtml($description)
            . '</p><dl class="lmnb-catalog-facts"><div><dt>'
            . $this->escapeHtml($this->Translate('Core code'))
            . '</dt><dd><code>'
            . $this->escapeHtml($entry['core'])
            . '</code></dd></div><div><dt>'
            . $this->escapeHtml($this->Translate('Unit'))
            . '</dt><dd>'
            . $this->escapeHtml($unitText)
            . '</dd></div><div><dt>'
            . $this->escapeHtml($this->Translate('Measurement periods'))
            . '</dt><dd>'
            . $this->escapeHtml($periodText)
            . '</dd></div></dl>'
            . $seriesDetails
            . '</article>';
    }

    /**
     * @return array<string, array{property: string, caption: string, unit: string, digits: int, default: bool}>
     */
    private function selectedComparisonComponents(): array
    {
        $selected = [];

        foreach (self::COMPARISON_COMPONENTS as $core => $definition) {
            if ($this->ReadPropertyBoolean($definition['property'])) {
                $selected[$core] = $definition;
            }
        }

        return $selected;
    }

    /**
     * @param array<string, mixed>|list<array<string, mixed>> $stationData
     *
     * @return array<string, string>
     */
    private function buildActiveStationMap(array $stationData): array
    {
        $stations = [];

        foreach ($this->normalizeStationRows($stationData) as $row) {
            $code = $this->extractStationCode($row);
            if ($code === '') {
                continue;
            }

            if (array_key_exists('active', $row) && !$this->stationActiveValue($row['active'])) {
                continue;
            }

            $canonicalCode = $this->canonicalStationCode($code);
            if ($canonicalCode === '') {
                continue;
            }

            $stations[$canonicalCode] = $this->stationLabel(
                $code,
                $this->stringValue($row['name'] ?? null)
            );
        }

        return $stations;
    }

    private function stationActiveValue(mixed $value): bool
    {
        if (is_string($value)) {
            $normalized = $this->normalizeKey($value);
            if (in_array($normalized, ['active', 'online', 'aktiv'], true)) {
                return true;
            }
            if (in_array($normalized, ['inactive', 'offline', 'inaktiv', 'archived', 'archive'], true)) {
                return false;
            }
        }

        return $this->booleanValue($value);
    }

    /**
     * @param array<string, mixed>|list<array<string, mixed>> $data
     * @param array<string, string>                           $activeStations
     *
     * @return list<array{stationCode: string, station: string, value: float, timestamp: int}>
     */
    private function buildPollutantComparisonRecords(array $data, string $core, array $activeStations): array
    {
        /** @var array<string, array{stationCode: string, station: string, value: float, timestamp: int}> $latestByStation */
        $latestByStation = [];

        foreach ($this->normalizeRows($data) as $row) {
            $stationCode = $this->extractStationCode($row);
            if ($stationCode === '') {
                continue;
            }

            $canonicalStationCode = $this->canonicalStationCode($stationCode);
            if ($canonicalStationCode === '') {
                continue;
            }

            if ($activeStations !== [] && !isset($activeStations[$canonicalStationCode])) {
                continue;
            }

            $rowCore = $this->normalizeComponentCode(
                $this->stringValue($row['core'] ?? $row['component'] ?? $row['code'] ?? null)
            );
            if ($rowCore !== '' && $rowCore !== $core) {
                continue;
            }

            $period = $this->stringValue($row['period'] ?? null);
            if ($period !== '' && $period !== '1h') {
                continue;
            }

            $value = $this->measurementNumber($row['value'] ?? null);
            $timestamp = $this->extractTimestamp($row);
            if ($value === null || $timestamp <= 0) {
                continue;
            }

            $existingTimestamp = $latestByStation[$canonicalStationCode]['timestamp'] ?? -1;
            if ($timestamp < $existingTimestamp) {
                continue;
            }

            $latestByStation[$canonicalStationCode] = [
                'stationCode' => $canonicalStationCode,
                'station'     => $activeStations[$canonicalStationCode]
                    ?? $this->stationLabel($canonicalStationCode, ''),
                'value'       => $value,
                'timestamp'   => $timestamp
            ];
        }

        $records = array_values($latestByStation);
        usort(
            $records,
            static function (array $left, array $right): int {
                $valueOrder = $right['value'] <=> $left['value'];
                if ($valueOrder !== 0) {
                    return $valueOrder;
                }

                return strnatcasecmp($left['station'], $right['station']);
            }
        );

        return $records;
    }

    private function measurementNumber(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            $number = (float) $value;
            return is_finite($number) ? $number : null;
        }

        if (is_string($value)) {
            $normalized = str_replace(',', '.', trim($value));
            if ($normalized !== '' && is_numeric($normalized)) {
                $number = (float) $normalized;
                return is_finite($number) ? $number : null;
            }
        }

        return null;
    }

    /**
     * @param list<array{
     *     core: string,
     *     caption: string,
     *     unit: string,
     *     digits: int,
     *     records: list<array{stationCode: string, station: string, value: float, timestamp: int}>,
     *     mean: float,
     *     maximum: float,
     *     minimum: float
     * }> $sections
     * @param list<string> $unavailableComponents
     */
    private function buildPollutantComparisonHtml(
        array $sections,
        array $unavailableComponents,
        int $selectedComponentCount
    ): string {
        $explanation = sprintf(
            '<div class="lmnb-explainer"><strong>%s</strong><p>%s</p><p class="lmnb-muted">%s</p></div>',
            $this->escapeHtml($this->Translate('How to read the comparison')),
            $this->escapeHtml($this->Translate('For each selected pollutant, the latest available hourly value of every active monitoring station is compared. The ranking is sorted from the highest to the lowest concentration.')),
            $this->escapeHtml($this->Translate('Measurement times can differ slightly between stations. The bars show only the relative position within Berlin and are not limit-value indicators.'))
        );

        if ($selectedComponentCount === 0) {
            $content = sprintf(
                '<div class="lmnb-empty"><div class="lmnb-empty-icon">–</div><div><strong>%s</strong><p>%s</p></div></div>',
                $this->escapeHtml($this->Translate('No pollutants selected.')),
                $this->escapeHtml($this->Translate('Select at least one pollutant in the instance configuration.'))
            );
        } elseif ($sections === []) {
            $content = sprintf(
                '<div class="lmnb-empty"><div class="lmnb-empty-icon">!</div><div><strong>%s</strong><p>%s</p></div></div>',
                $this->escapeHtml($this->Translate('No current comparison data available.')),
                $this->escapeHtml($this->Translate('The API did not provide a usable hourly value for the selected pollutants.'))
            );
        } else {
            $sectionHtml = [];

            foreach ($sections as $section) {
                $records = $section['records'];
                $highest = $records[0];
                $lowest = $records[count($records) - 1];
                $unit = $section['unit'];
                $digits = $section['digits'];
                $mean = $section['mean'];
                $maximum = $section['maximum'];

                $metrics = sprintf(
                    '<div class="lmnb-comparison-metrics">'
                    . '<div class="lmnb-metric"><strong>%s %s</strong><span>%s · %s</span></div>'
                    . '<div class="lmnb-metric"><strong>%s %s</strong><span>%s · %d %s</span></div>'
                    . '<div class="lmnb-metric"><strong>%s %s</strong><span>%s · %s</span></div>'
                    . '</div>',
                    $this->escapeHtml($this->formatComparisonValue($highest['value'], $digits)),
                    $this->escapeHtml($unit),
                    $this->escapeHtml($this->Translate('Highest value')),
                    $this->escapeHtml($highest['station']),
                    $this->escapeHtml($this->formatComparisonValue($mean, $digits)),
                    $this->escapeHtml($unit),
                    $this->escapeHtml($this->Translate('Berlin average')),
                    count($records),
                    $this->escapeHtml($this->Translate('stations')),
                    $this->escapeHtml($this->formatComparisonValue($lowest['value'], $digits)),
                    $this->escapeHtml($unit),
                    $this->escapeHtml($this->Translate('Lowest value')),
                    $this->escapeHtml($lowest['station'])
                );

                $cards = [];
                foreach ($records as $index => $record) {
                    $barWidth = $maximum <= 0.0
                        ? 0
                        : max(0, min(100, (int) round(($record['value'] / $maximum) * 100)));
                    $difference = $record['value'] - $mean;
                    $differenceText = $this->comparisonDifferenceText($difference, $unit, $digits);

                    $cards[] = sprintf(
                        '<article class="lmnb-card lmnb-comparison-card">'
                        . '<div class="lmnb-comparison-card-head"><span class="lmnb-rank">#%d</span><time>%s</time></div>'
                        . '<h3>%s</h3>'
                        . '<div class="lmnb-comparison-value">%s <small>%s</small></div>'
                        . '<p>%s</p>'
                        . '<div class="lmnb-comparison-bar" aria-hidden="true"><span style="width:%d%%"></span></div>'
                        . '</article>',
                        $index + 1,
                        $this->escapeHtml(date('d.m., H:i', $record['timestamp'])),
                        $this->escapeHtml($record['station']),
                        $this->escapeHtml($this->formatComparisonValue($record['value'], $digits)),
                        $this->escapeHtml($unit),
                        $this->escapeHtml($differenceText),
                        $barWidth
                    );
                }

                $sectionTimestamp = max(array_column($records, 'timestamp'));
                $sectionHtml[] = sprintf(
                    '<section class="lmnb-comparison-group">'
                    . '<header class="lmnb-limit-header"><div><h3>%s</h3><p>%s · %s</p></div>'
                    . '<div class="lmnb-limit-rule">%s: %s</div></header>'
                    . '%s<div class="lmnb-grid lmnb-comparison-grid">%s</div></section>',
                    $this->escapeHtml($section['caption']),
                    $this->escapeHtml($this->Translate('Latest hourly values')),
                    $this->escapeHtml($unit),
                    $this->escapeHtml($this->Translate('Latest data')),
                    $this->escapeHtml(date('d.m.Y, H:i', $sectionTimestamp)),
                    $metrics,
                    implode('', $cards)
                );
            }

            $content = '<div class="lmnb-comparison-stack">' . implode('', $sectionHtml) . '</div>';
        }

        $unavailable = '';
        if ($unavailableComponents !== []) {
            $unavailable = sprintf(
                '<div class="lmnb-comparison-note"><strong>%s</strong> %s</div>',
                $this->escapeHtml($this->Translate('Without current values:')),
                $this->escapeHtml(implode(', ', $unavailableComponents))
            );
        }

        return $this->webContentStyles()
            . '<section class="lmnb-web" aria-label="'
            . $this->escapeHtml($this->Translate('Berlin-wide pollutant comparison'))
            . '"><header class="lmnb-header"><div><div class="lmnb-eyebrow">'
            . $this->escapeHtml($this->Translate('Berlin monitoring network'))
            . '</div><h2>'
            . $this->escapeHtml($this->Translate('Berlin-wide pollutant comparison'))
            . '</h2></div></header>'
            . $explanation
            . $unavailable
            . $content
            . '</section>';
    }

    private function formatComparisonValue(float $value, int $digits): string
    {
        return number_format($value, max(0, min(3, $digits)), ',', '.');
    }

    private function comparisonDifferenceText(float $difference, string $unit, int $digits): string
    {
        $threshold = 0.5 * (10 ** (-max(0, $digits)));
        if (abs($difference) < $threshold) {
            return $this->Translate('At the Berlin average');
        }

        return $difference > 0
            ? sprintf(
                $this->Translate('%s %s above the Berlin average'),
                $this->formatComparisonValue(abs($difference), $digits),
                $unit
            )
            : sprintf(
                $this->Translate('%s %s below the Berlin average'),
                $this->formatComparisonValue(abs($difference), $digits),
                $unit
            );
    }

    /**
     * @param array<string, mixed> $row
     * @param array{
     *     code: string,
     *     core: string,
     *     name: string,
     *     maxCount: int|null,
     *     threshold: float|null,
     *     unit: string
     * } $definition
     */
    private function exceedancePollutantCaption(array $row, array $definition): string
    {
        $coreCode = $this->normalizeComponentCode(
            $this->stringValue($row['core'] ?? $definition['core'] ?? null)
        );

        return $coreCode !== ''
            ? (self::COMPONENT_CAPTIONS[$coreCode] ?? strtoupper($coreCode))
            : strtoupper($this->stringValue($definition['core'] ?? $definition['code'] ?? null, '?'));
    }

    private function exceedancePeriodCaption(string $period): string
    {
        return match ($period) {
            '1h'        => $this->Translate('1-hour mean'),
            '8h', '8hg' => $this->Translate('daily maximum of the rolling 8-hour mean'),
            '24h'       => $this->Translate('daily mean'),
            default     => ''
        };
    }

    private function formatExceedanceCount(int $count, string $period): string
    {
        $caption = match ($period) {
            '1h'        => $count === 1
                ? $this->Translate('exceedance hour')
                : $this->Translate('exceedance hours'),
            '8h', '8hg', '24h' => $count === 1
                ? $this->Translate('exceedance day')
                : $this->Translate('exceedance days'),
            default     => $count === 1
                ? $this->Translate('recorded exceedance')
                : $this->Translate('recorded exceedances')
        };

        return sprintf('%d %s', $count, $caption);
    }

    private function formatNumber(float $value): string
    {
        $digits = floor($value) === $value ? 0 : 1;

        return number_format($value, $digits, ',', '.');
    }

    /**
     * @param list<array{level: string, levelCaption: string, title: string, summary: string, body: string}> $alerts
     */
    private function buildAlertHtml(array $alerts): string
    {
        $count = count($alerts);
        $content = '';

        if ($alerts === []) {
            $content = sprintf(
                '<div class="lmnb-empty"><div class="lmnb-empty-icon">✓</div><div><strong>%s</strong><p>%s</p></div></div>',
                $this->escapeHtml($this->Translate('No current notices.')),
                $this->escapeHtml($this->Translate('The monitoring network has not published any current notice.'))
            );
        } else {
            $cards = [];

            foreach ($alerts as $alert) {
                $level = match ($alert['level']) {
                    'info', 'information' => 'info',
                    'warning', 'warn'     => 'warning',
                    'error', 'danger'     => 'error',
                    default              => 'notice'
                };
                $icon = match ($level) {
                    'info'    => 'ℹ',
                    'warning' => '⚠',
                    'error'   => '⛔',
                    default   => '●'
                };

                $title = $alert['title'] !== ''
                    ? $this->escapeHtml($alert['title'])
                    : $this->escapeHtml($alert['levelCaption']);
                $summary = $alert['summary'] !== '' && $alert['summary'] !== $alert['title']
                    ? sprintf('<p class="lmnb-lead">%s</p>', $this->formatHtmlText($alert['summary']))
                    : '';
                $body = $alert['body'] !== ''
                    && $alert['body'] !== $alert['summary']
                    && $alert['body'] !== $alert['title']
                    ? sprintf('<div class="lmnb-copy">%s</div>', $this->formatHtmlText($alert['body']))
                    : '';

                $cards[] = sprintf(
                    '<article class="lmnb-card lmnb-alert lmnb-%s">'
                    . '<div class="lmnb-alert-icon" aria-hidden="true">%s</div>'
                    . '<div class="lmnb-alert-content">'
                    . '<div class="lmnb-card-top"><span class="lmnb-badge">%s</span></div>'
                    . '<h3>%s</h3>%s%s'
                    . '</div></article>',
                    $level,
                    $icon,
                    $this->escapeHtml($alert['levelCaption']),
                    $title,
                    $summary,
                    $body
                );
            }

            $content = '<div class="lmnb-stack">' . implode('', $cards) . '</div>';
        }

        return $this->webContentStyles()
            . '<section class="lmnb-web" aria-label="'
            . $this->escapeHtml($this->Translate('Notice overview'))
            . '">'
            . '<header class="lmnb-header">'
            . '<div><div class="lmnb-eyebrow">'
            . $this->escapeHtml($this->Translate('Berlin air quality monitoring network'))
            . '</div><h2>'
            . $this->escapeHtml($this->Translate('Current notices'))
            . '</h2></div>'
            . '<div class="lmnb-counter"><strong>'
            . $count
            . '</strong><span>'
            . $this->escapeHtml($count === 1 ? $this->Translate('notice') : $this->Translate('notices'))
            . '</span></div>'
            . '</header>'
            . $content
            . '</section>';
    }

    /**
     * @param list<array{
     *     station: string,
     *     componentCode: string,
     *     pollutant: string,
     *     definitionName: string,
     *     period: string,
     *     periodCaption: string,
     *     threshold: float|null,
     *     thresholdUnit: string,
     *     count: int,
     *     maxCount: int|null,
     *     exceeded: bool
     * }> $records
     */
    private function buildExceedanceHtml(
        array $records,
        int $stationCount,
        int $seriesCount,
        int $exceededCount
    ): string {
        $metrics = sprintf(
            '<div class="lmnb-metrics">'
            . '<div class="lmnb-metric"><strong>%d</strong><span>%s</span></div>'
            . '<div class="lmnb-metric"><strong>%d</strong><span>%s</span></div>'
            . '<div class="lmnb-metric %s"><strong>%d</strong><span>%s</span></div>'
            . '</div>',
            $stationCount,
            $this->escapeHtml($this->Translate('stations with at least one exceedance')),
            $seriesCount,
            $this->escapeHtml($this->Translate('station-limit combinations')),
            $exceededCount > 0 ? 'lmnb-metric-danger' : '',
            $exceededCount,
            $this->escapeHtml($this->Translate('annual permitted counts exceeded'))
        );

        $explanation = sprintf(
            '<div class="lmnb-explainer"><strong>%s</strong><p>%s</p><p class="lmnb-muted">%s</p></div>',
            $this->escapeHtml($this->Translate('How to read these figures')),
            $this->escapeHtml(
                $this->Translate(
                    'The figures count how often a pollutant threshold was exceeded during the current calendar year. They are not concentration readings.'
                )
            ),
            $this->escapeHtml(
                $this->Translate(
                    'Only station-limit combinations with at least one recorded exceedance are shown; pollutants with a value of zero are hidden.'
                )
            )
        );

        if ($records === []) {
            $content = sprintf(
                '<div class="lmnb-empty"><div class="lmnb-empty-icon">✓</div><div><strong>%s</strong><p>%s</p></div></div>',
                $this->escapeHtml($this->Translate('No recorded exceedances in the current year.')),
                $this->escapeHtml($this->Translate('All available cumulative counts are currently zero.'))
            );
        } else {
            $groups = [];

            foreach ($records as $record) {
                $groupKey = implode('|', [
                    $record['componentCode'],
                    $record['period'],
                    $record['definitionName'],
                    $record['threshold'] === null ? '' : (string) $record['threshold'],
                    $record['thresholdUnit'],
                    $record['maxCount'] === null ? '' : (string) $record['maxCount']
                ]);

                if (!isset($groups[$groupKey])) {
                    $groups[$groupKey] = [
                        'pollutant'      => $record['pollutant'],
                        'definitionName' => $record['definitionName'],
                        'period'         => $record['period'],
                        'periodCaption'  => $record['periodCaption'],
                        'threshold'      => $record['threshold'],
                        'thresholdUnit'  => $record['thresholdUnit'],
                        'maxCount'       => $record['maxCount'],
                        'records'        => []
                    ];
                }

                $groups[$groupKey]['records'][] = $record;
            }

            $sections = [];

            foreach ($groups as $group) {
                $title = trim(
                    $group['pollutant']
                    . ($group['definitionName'] !== '' ? ' – ' . $group['definitionName'] : '')
                );

                $thresholdText = $group['threshold'] === null
                    ? $this->Translate('Threshold not supplied by the API')
                    : sprintf(
                        '%s: %s %s',
                        $this->Translate('Threshold'),
                        $this->formatNumber($group['threshold']),
                        $group['thresholdUnit']
                    );

                $ruleText = $group['maxCount'] === null
                    ? $this->Translate('No annual permitted count supplied by the API')
                    : sprintf(
                        $this->Translate('Up to %d %s permitted per calendar year'),
                        $group['maxCount'],
                        $this->exceedanceUnitLabel((int) $group['maxCount'], (string) $group['period'])
                    );

                $groupRecords = $group['records'];
                usort(
                    $groupRecords,
                    static function (array $left, array $right): int {
                        $countOrder = ((int) $right['count']) <=> ((int) $left['count']);
                        if ($countOrder !== 0) {
                            return $countOrder;
                        }

                        return strnatcasecmp((string) $left['station'], (string) $right['station']);
                    }
                );

                $cards = [];
                foreach ($groupRecords as $record) {
                    $maxCount = $record['maxCount'];
                    $exceeded = $record['exceeded'];
                    $countLabel = $this->formatExceedanceCount($record['count'], $record['period']);

                    if ($maxCount === null) {
                        $statusClass = 'lmnb-neutral';
                        $remainingText = $this->Translate('No annual permitted count supplied');
                        $progress = '';
                    } else {
                        $statusClass = $exceeded ? 'lmnb-danger' : 'lmnb-ok';
                        $difference = abs($maxCount - $record['count']);

                        $remainingText = $exceeded
                            ? sprintf(
                                $this->Translate('Exceeded by %d %s'),
                                $difference,
                                $this->exceedanceUnitLabel($difference, $record['period'])
                            )
                            : sprintf(
                                $this->Translate('%d %s remaining'),
                                $difference,
                                $this->exceedanceUnitLabel($difference, $record['period'])
                            );

                        $progressValue = $maxCount === 0
                            ? 100
                            : min(100, (int) round(($record['count'] / $maxCount) * 100));
                        $progress = sprintf(
                            '<div class="lmnb-progress" role="progressbar" aria-valuemin="0" aria-valuemax="%d" aria-valuenow="%d">'
                            . '<span style="width:%d%%"></span></div>',
                            max(0, $maxCount),
                            $record['count'],
                            $progressValue
                        );
                    }

                    $cards[] = sprintf(
                        '<article class="lmnb-card lmnb-exceed %s">'
                        . '<h3>%s</h3>'
                        . '<div class="lmnb-primary-count">%s</div>'
                        . '<p class="lmnb-remaining">%s</p>%s'
                        . '</article>',
                        $statusClass,
                        $this->escapeHtml($record['station']),
                        $this->escapeHtml($countLabel),
                        $this->escapeHtml($remainingText),
                        $progress
                    );
                }

                $sections[] = sprintf(
                    '<section class="lmnb-limit-group">'
                    . '<header class="lmnb-limit-header">'
                    . '<div><h3>%s</h3><p>%s · %s</p></div>'
                    . '<div class="lmnb-limit-rule">%s</div>'
                    . '</header>'
                    . '<div class="lmnb-grid lmnb-station-grid">%s</div>'
                    . '</section>',
                    $this->escapeHtml($title),
                    $this->escapeHtml($thresholdText),
                    $this->escapeHtml((string) $group['periodCaption']),
                    $this->escapeHtml($ruleText),
                    implode('', $cards)
                );
            }

            $content = '<div class="lmnb-limit-stack">' . implode('', $sections) . '</div>';
        }

        return $this->webContentStyles()
            . '<section class="lmnb-web" aria-label="'
            . $this->escapeHtml($this->Translate('Exceedance overview'))
            . '">'
            . '<header class="lmnb-header">'
            . '<div><div class="lmnb-eyebrow">'
            . $this->escapeHtml(sprintf($this->Translate('Calendar year %d'), (int) date('Y')))
            . '</div><h2>'
            . $this->escapeHtml($this->Translate('Exceedance counts'))
            . '</h2></div>'
            . '</header>'
            . $explanation
            . $metrics
            . $content
            . '</section>';
    }

    private function exceedanceUnitLabel(int $count, string $period): string
    {
        return match ($period) {
            '1h' => $count === 1
                ? $this->Translate('hour')
                : $this->Translate('hours'),
            '8h', '8hg', '24h' => $count === 1
                ? $this->Translate('day')
                : $this->Translate('days'),
            default => $count === 1
                ? $this->Translate('occurrence')
                : $this->Translate('occurrences')
        };
    }

    private function webContentStyles(): string
    {
        return <<<'HTML'
<style>
:root { color-scheme: light dark; }
html, body {
    margin: 0;
    padding: 0;
    background: transparent !important;
}
* { box-sizing: border-box; }
.lmnb-web {
    --lmnb-info: #2563eb;
    --lmnb-warning: #d97706;
    --lmnb-danger: #dc2626;
    --lmnb-ok: #16803c;
    --lmnb-neutral: #64748b;
    color: inherit;
    background: transparent;
    font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
    font-size: 14px;
    line-height: 1.5;
    padding: clamp(10px, 2vw, 18px);
}
.lmnb-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 14px;
}
.lmnb-eyebrow {
    margin-bottom: 2px;
    color: color-mix(in srgb, currentColor 60%, transparent);
    font-size: .76rem;
    font-weight: 700;
    letter-spacing: .08em;
    text-transform: uppercase;
}
.lmnb-web h2,
.lmnb-web h3,
.lmnb-web p { margin-top: 0; }
.lmnb-web h2 {
    margin-bottom: 0;
    font-size: clamp(1.22rem, 3vw, 1.65rem);
    line-height: 1.2;
}
.lmnb-web h3 {
    margin-bottom: 5px;
    font-size: 1rem;
    line-height: 1.3;
}
.lmnb-counter {
    display: inline-flex;
    align-items: baseline;
    gap: 5px;
    padding: 7px 11px;
    border: 1px solid rgba(127, 127, 127, .22);
    border-color: color-mix(in srgb, currentColor 18%, transparent);
    border-radius: 999px;
    background: rgba(127, 127, 127, .07);
    background: color-mix(in srgb, currentColor 6%, transparent);
    white-space: nowrap;
}
.lmnb-counter strong { font-size: 1.15rem; }
.lmnb-counter span {
    color: color-mix(in srgb, currentColor 65%, transparent);
    font-size: .78rem;
}
.lmnb-stack { display: grid; gap: 12px; }
.lmnb-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 260px), 1fr));
    gap: 12px;
}
.lmnb-card,
.lmnb-empty,
.lmnb-metric {
    border: 1px solid rgba(127, 127, 127, .2);
    border-color: color-mix(in srgb, currentColor 16%, transparent);
    background: rgba(127, 127, 127, .055);
    background: color-mix(in srgb, currentColor 5%, transparent);
    box-shadow: 0 8px 24px rgba(0, 0, 0, .05);
}
.lmnb-card {
    position: relative;
    overflow: hidden;
    border-radius: 14px;
    padding: 15px;
}
.lmnb-card::before {
    position: absolute;
    inset: 0 auto 0 0;
    width: 4px;
    background: var(--lmnb-neutral);
    content: "";
}
.lmnb-card-top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 8px;
}
.lmnb-badge,
.lmnb-status {
    display: inline-flex;
    align-items: center;
    min-height: 24px;
    padding: 3px 8px;
    border-radius: 999px;
    background: color-mix(in srgb, var(--lmnb-neutral) 14%, transparent);
    color: var(--lmnb-neutral);
    font-size: .72rem;
    font-weight: 750;
    letter-spacing: .025em;
}
.lmnb-alert {
    display: grid;
    grid-template-columns: auto minmax(0, 1fr);
    gap: 12px;
}
.lmnb-alert-icon {
    display: grid;
    place-items: center;
    width: 34px;
    height: 34px;
    border-radius: 10px;
    background: color-mix(in srgb, var(--lmnb-neutral) 13%, transparent);
    color: var(--lmnb-neutral);
    font-size: 1.05rem;
    font-weight: 800;
}
.lmnb-alert-content { min-width: 0; }
.lmnb-alert.lmnb-info::before { background: var(--lmnb-info); }
.lmnb-alert.lmnb-info .lmnb-alert-icon,
.lmnb-alert.lmnb-info .lmnb-badge {
    background: color-mix(in srgb, var(--lmnb-info) 14%, transparent);
    color: var(--lmnb-info);
}
.lmnb-alert.lmnb-warning::before { background: var(--lmnb-warning); }
.lmnb-alert.lmnb-warning .lmnb-alert-icon,
.lmnb-alert.lmnb-warning .lmnb-badge {
    background: color-mix(in srgb, var(--lmnb-warning) 14%, transparent);
    color: var(--lmnb-warning);
}
.lmnb-alert.lmnb-error::before { background: var(--lmnb-danger); }
.lmnb-alert.lmnb-error .lmnb-alert-icon,
.lmnb-alert.lmnb-error .lmnb-badge {
    background: color-mix(in srgb, var(--lmnb-danger) 14%, transparent);
    color: var(--lmnb-danger);
}
.lmnb-lead {
    margin-bottom: 7px;
    color: color-mix(in srgb, currentColor 76%, transparent);
}
.lmnb-copy {
    color: color-mix(in srgb, currentColor 68%, transparent);
    overflow-wrap: anywhere;
}
.lmnb-copy a {
    color: var(--lmnb-info);
    text-decoration: none;
}
.lmnb-copy a:hover { text-decoration: underline; }
.lmnb-explainer {
    margin-bottom: 14px;
    border-left: 4px solid var(--lmnb-info);
    border-radius: 12px;
    padding: 12px 14px;
    background: color-mix(in srgb, var(--lmnb-info) 8%, transparent);
}
.lmnb-explainer p { margin: 4px 0 0; }
.lmnb-muted {
    color: color-mix(in srgb, currentColor 62%, transparent);
    font-size: .82rem;
}
.lmnb-limit-stack {
    display: grid;
    gap: 18px;
}
.lmnb-limit-group {
    border: 1px solid color-mix(in srgb, currentColor 15%, transparent);
    border-radius: 16px;
    padding: 14px;
    background: color-mix(in srgb, currentColor 3%, transparent);
}
.lmnb-limit-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 14px;
    margin-bottom: 12px;
}
.lmnb-limit-header h3 {
    margin-bottom: 3px;
    font-size: 1.08rem;
}
.lmnb-limit-header p {
    margin-bottom: 0;
    color: color-mix(in srgb, currentColor 67%, transparent);
    font-size: .82rem;
}
.lmnb-limit-rule {
    flex: 0 0 auto;
    max-width: 300px;
    border-radius: 999px;
    padding: 6px 10px;
    background: color-mix(in srgb, var(--lmnb-info) 10%, transparent);
    color: color-mix(in srgb, currentColor 82%, transparent);
    font-size: .76rem;
    font-weight: 700;
    text-align: center;
}
.lmnb-station-grid {
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 210px), 1fr));
}
.lmnb-primary-count {
    margin-top: 8px;
    font-size: 1.12rem;
    font-weight: 800;
}
.lmnb-remaining {
    margin: 3px 0 0;
    color: color-mix(in srgb, currentColor 65%, transparent);
    font-size: .8rem;
}
.lmnb-metrics {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 10px;
    margin-bottom: 14px;
}
.lmnb-metric {
    min-width: 0;
    border-radius: 12px;
    padding: 11px 12px;
}
.lmnb-metric strong {
    display: block;
    font-size: 1.35rem;
    line-height: 1.1;
}
.lmnb-metric span {
    display: block;
    margin-top: 3px;
    color: color-mix(in srgb, currentColor 62%, transparent);
    font-size: .75rem;
    overflow-wrap: anywhere;
}
.lmnb-metric-danger {
    border-color: color-mix(in srgb, var(--lmnb-danger) 35%, transparent);
    background: color-mix(in srgb, var(--lmnb-danger) 8%, transparent);
}
.lmnb-exceed.lmnb-danger::before { background: var(--lmnb-danger); }
.lmnb-exceed.lmnb-ok::before { background: var(--lmnb-ok); }
.lmnb-exceed.lmnb-neutral::before { background: var(--lmnb-neutral); }
.lmnb-danger .lmnb-status {
    background: color-mix(in srgb, var(--lmnb-danger) 14%, transparent);
    color: var(--lmnb-danger);
}
.lmnb-ok .lmnb-status {
    background: color-mix(in srgb, var(--lmnb-ok) 14%, transparent);
    color: var(--lmnb-ok);
}
.lmnb-count {
    display: inline-flex;
    align-items: baseline;
    gap: 4px;
    white-space: nowrap;
}
.lmnb-count strong { font-size: 1.25rem; }
.lmnb-count span {
    color: color-mix(in srgb, currentColor 58%, transparent);
    font-size: .78rem;
}
.lmnb-progress {
    height: 7px;
    margin-top: 12px;
    overflow: hidden;
    border-radius: 999px;
    background: rgba(127, 127, 127, .16);
    background: color-mix(in srgb, currentColor 13%, transparent);
}
.lmnb-progress span {
    display: block;
    height: 100%;
    border-radius: inherit;
    background: var(--lmnb-ok);
}
.lmnb-danger .lmnb-progress span { background: var(--lmnb-danger); }
.lmnb-empty {
    display: flex;
    align-items: center;
    gap: 12px;
    border-radius: 14px;
    padding: 17px;
}
.lmnb-empty-icon {
    display: grid;
    flex: 0 0 auto;
    place-items: center;
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: color-mix(in srgb, var(--lmnb-ok) 14%, transparent);
    color: var(--lmnb-ok);
    font-size: 1.1rem;
    font-weight: 800;
}
.lmnb-empty p {
    margin: 3px 0 0;
    color: color-mix(in srgb, currentColor 62%, transparent);
}
.lmnb-comparison-stack {
    display: grid;
    gap: 18px;
}
.lmnb-comparison-group {
    border: 1px solid color-mix(in srgb, currentColor 15%, transparent);
    border-radius: 16px;
    padding: 14px;
    background: color-mix(in srgb, currentColor 3%, transparent);
}
.lmnb-comparison-metrics {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 10px;
    margin-bottom: 12px;
}
.lmnb-comparison-grid {
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 230px), 1fr));
}
.lmnb-comparison-card::before { background: var(--lmnb-info); }
.lmnb-comparison-card-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 8px;
}
.lmnb-comparison-card-head time {
    color: color-mix(in srgb, currentColor 58%, transparent);
    font-size: .72rem;
    white-space: nowrap;
}
.lmnb-rank {
    display: inline-grid;
    min-width: 30px;
    min-height: 25px;
    place-items: center;
    border-radius: 999px;
    padding: 2px 8px;
    background: color-mix(in srgb, var(--lmnb-info) 14%, transparent);
    color: var(--lmnb-info);
    font-size: .76rem;
    font-weight: 800;
}
.lmnb-comparison-value {
    margin-top: 8px;
    font-size: 1.45rem;
    font-weight: 850;
    line-height: 1.1;
}
.lmnb-comparison-value small {
    color: color-mix(in srgb, currentColor 63%, transparent);
    font-size: .72rem;
    font-weight: 600;
}
.lmnb-comparison-card p {
    min-height: 2.4em;
    margin: 6px 0 0;
    color: color-mix(in srgb, currentColor 64%, transparent);
    font-size: .78rem;
}
.lmnb-comparison-bar {
    height: 7px;
    margin-top: 10px;
    overflow: hidden;
    border-radius: 999px;
    background: color-mix(in srgb, currentColor 13%, transparent);
}
.lmnb-comparison-bar span {
    display: block;
    height: 100%;
    border-radius: inherit;
    background: var(--lmnb-info);
}
.lmnb-comparison-note {
    margin: -3px 0 14px;
    border-radius: 10px;
    padding: 9px 11px;
    background: color-mix(in srgb, var(--lmnb-warning) 9%, transparent);
    color: color-mix(in srgb, currentColor 76%, transparent);
    font-size: .8rem;
}
.lmnb-catalog-stack {
    display: grid;
    gap: 18px;
}
.lmnb-catalog-group {
    border: 1px solid color-mix(in srgb, currentColor 15%, transparent);
    border-radius: 16px;
    padding: 14px;
    background: color-mix(in srgb, currentColor 3%, transparent);
}
.lmnb-catalog-group-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 12px;
}
.lmnb-catalog-group-head h3 {
    margin-bottom: 3px;
    font-size: 1.08rem;
}
.lmnb-catalog-group-head p {
    margin-bottom: 0;
    color: color-mix(in srgb, currentColor 65%, transparent);
    font-size: .82rem;
}
.lmnb-catalog-grid {
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 285px), 1fr));
}
.lmnb-catalog-card::before { background: var(--lmnb-info); }
.lmnb-catalog-card.lmnb-catalog-active::before { background: var(--lmnb-ok); }
.lmnb-catalog-card.lmnb-catalog-archived::before { background: var(--lmnb-neutral); }
.lmnb-catalog-card.lmnb-catalog-active .lmnb-status {
    background: color-mix(in srgb, var(--lmnb-ok) 14%, transparent);
    color: var(--lmnb-ok);
}
.lmnb-catalog-description {
    min-height: 4.4em;
    margin-bottom: 12px;
    color: color-mix(in srgb, currentColor 70%, transparent);
}
.lmnb-catalog-facts {
    display: grid;
    gap: 8px;
    margin: 0;
}
.lmnb-catalog-facts > div {
    display: grid;
    grid-template-columns: minmax(95px, .38fr) minmax(0, 1fr);
    gap: 10px;
    border-top: 1px solid color-mix(in srgb, currentColor 10%, transparent);
    padding-top: 8px;
}
.lmnb-catalog-facts dt {
    color: color-mix(in srgb, currentColor 58%, transparent);
    font-size: .75rem;
}
.lmnb-catalog-facts dd {
    margin: 0;
    overflow-wrap: anywhere;
    font-size: .82rem;
    font-weight: 650;
}
.lmnb-catalog-card code {
    border-radius: 5px;
    padding: 1px 5px;
    background: color-mix(in srgb, currentColor 8%, transparent);
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    font-size: .78rem;
}
.lmnb-catalog-details {
    margin-top: 12px;
    border-top: 1px solid color-mix(in srgb, currentColor 10%, transparent);
    padding-top: 9px;
}
.lmnb-catalog-details summary {
    cursor: pointer;
    color: var(--lmnb-info);
    font-size: .8rem;
    font-weight: 750;
}
.lmnb-catalog-details ul {
    display: grid;
    gap: 6px;
    margin: 9px 0 0;
    padding: 0;
    list-style: none;
}
.lmnb-catalog-details li {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    gap: 10px;
    font-size: .78rem;
}
.lmnb-catalog-details li span {
    color: color-mix(in srgb, currentColor 60%, transparent);
    text-align: right;
}
@media (prefers-color-scheme: dark) {
    .lmnb-web {
        --lmnb-info: #6ea8ff;
        --lmnb-warning: #fbbf5a;
        --lmnb-danger: #ff7474;
        --lmnb-ok: #58d381;
        --lmnb-neutral: #a8b3c4;
    }
    .lmnb-card,
    .lmnb-empty,
    .lmnb-metric {
        box-shadow: 0 10px 28px rgba(0, 0, 0, .18);
    }
}
@media (max-width: 520px) {
    .lmnb-header { align-items: stretch; flex-direction: column; }
    .lmnb-counter { align-self: flex-start; }
    .lmnb-metrics,
    .lmnb-comparison-metrics { grid-template-columns: 1fr; }
    .lmnb-limit-header { flex-direction: column; }
    .lmnb-limit-rule { max-width: none; align-self: stretch; }
    .lmnb-alert { grid-template-columns: 1fr; }
    .lmnb-alert-icon { width: 31px; height: 31px; }
    .lmnb-catalog-group-head { flex-direction: column; }
    .lmnb-catalog-facts > div { grid-template-columns: 1fr; gap: 2px; }
    .lmnb-catalog-details li { align-items: flex-start; flex-direction: column; gap: 3px; }
    .lmnb-catalog-details li span { text-align: left; }
}
</style>
HTML;
    }

    private function formatHtmlText(string $text): string
    {
        $escaped = $this->escapeHtml($text);
        $linked = preg_replace_callback(
            '~https?://[^\s<]+~iu',
            static function (array $matches): string {
                $url = rtrim($matches[0], '.,;:!?)');
                $suffix = substr($matches[0], strlen($url));

                return sprintf(
                    '<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>%s',
                    $url,
                    $url,
                    $suffix
                );
            },
            $escaped
        ) ?? $escaped;

        return nl2br($linked, false);
    }

    private function escapeHtml(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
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

    private function nonNegativeNumber(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return $value >= 0 ? (float) $value : null;
        }

        if (is_string($value)) {
            $normalized = str_replace(',', '.', trim($value));
            if ($normalized !== '' && is_numeric($normalized)) {
                $number = (float) $normalized;

                return $number >= 0 ? $number : null;
            }
        }

        return null;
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
        $components = array_keys(self::COMPONENT_CAPTIONS);

        foreach ($components as $component) {
            if ($normalized === $component) {
                return $component;
            }
        }

        usort(
            $components,
            static fn (string $left, string $right): int => strlen($right) <=> strlen($left)
        );

        foreach ($components as $component) {
            if (
                str_starts_with($normalized, $component)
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
    private function requestApi(string $command, ?string $code = null, array $parameters = []): array
    {
        $request = [
            'DataID'     => self::DATA_ID_REQUEST,
            'Command'    => $command,
            'Parameters' => $parameters
        ];

        if ($code !== null && $code !== '') {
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

    private function variableExists(string $ident): bool
    {
        return @IPS_GetObjectIDByIdent($ident, $this->InstanceID) !== false;
    }

    /**
     * @param array<string, mixed> $summary
     */
    private function evaluateWarnings(array $summary, bool $sendNotifications): void
    {
        if (!$this->ReadPropertyBoolean('WarningsEnabled')) {
            $this->clearWarningState();
            return;
        }

        $previousStates = $this->readWarningStates();
        $currentStates = $this->buildCurrentWarningStates($summary);
        $now = time();
        $activated = [];
        $changed = [];
        $reminders = [];
        $resolved = [];
        $reminderInterval = max(0, min(10080, $this->ReadPropertyInteger('WarningReminderInterval')));

        foreach ($currentStates as $key => &$state) {
            $previousState = $previousStates[$key] ?? null;
            $notifiedAt = is_array($previousState) && is_int($previousState['notifiedAt'] ?? null)
                ? max(0, $previousState['notifiedAt'])
                : 0;
            $state['notifiedAt'] = $notifiedAt;

            if (!is_array($previousState) || $notifiedAt <= 0) {
                $activated[$key] = $state;
                continue;
            }

            if ($this->warningStateChanged($previousState, $state)) {
                $changed[$key] = $state;
                continue;
            }

            if ($reminderInterval > 0 && ($now - $notifiedAt) >= ($reminderInterval * 60)) {
                $reminders[$key] = $state;
            }
        }
        unset($state);

        foreach ($previousStates as $key => $state) {
            if (!isset($currentStates[$key]) && is_array($state) && (int) ($state['notifiedAt'] ?? 0) > 0) {
                $resolved[$key] = $state;
            }
        }

        $newOrChanged = array_merge($activated, $changed);
        if ($sendNotifications && $newOrChanged !== []) {
            $this->sendWarningStateNotification($newOrChanged, false, false);
            foreach (array_keys($newOrChanged) as $key) {
                $currentStates[$key]['notifiedAt'] = $now;
            }
            $this->setLastWarning($now);
        }

        if ($sendNotifications && $reminders !== []) {
            $this->sendWarningStateNotification($reminders, false, true);
            foreach (array_keys($reminders) as $key) {
                $currentStates[$key]['notifiedAt'] = $now;
            }
            $this->setLastWarning($now);
        }

        if (
            $sendNotifications
            && $this->ReadPropertyBoolean('NotifyAllClear')
            && $previousStates !== []
            && $currentStates === []
            && $resolved !== []
        ) {
            $this->sendWarningStateNotification($resolved, true, false);
        }

        $this->WriteAttributeString('WarningStates', $this->encodeJson($currentStates, '{}'));
        $this->setWarningValues($currentStates);
    }

    /**
     * @param array<string, mixed> $summary
     *
     * @return array<string, array<string, mixed>>
     */
    private function buildCurrentWarningStates(array $summary): array
    {
        $states = [];

        if ($this->ReadPropertyBoolean('WarnOnLQI')) {
            $threshold = max(1, min(6, $this->ReadPropertyInteger('LQIWarningThreshold')));
            $currentLqi = is_int($summary['airQualityIndex'] ?? null)
                ? max(0, min(6, $summary['airQualityIndex']))
                : 0;

            if ($currentLqi >= $threshold) {
                $caption = $this->Translate(self::LQI_CAPTIONS[$currentLqi] ?? 'Not determinable');
                $stations = $this->stringList($summary['worstStations'] ?? null);
                $components = $this->stringList($summary['determiningComponents'] ?? null);
                $detail = sprintf(
                    $this->Translate('Berlin LQI %d – %s.'),
                    $currentLqi,
                    $caption
                );

                if ($stations !== []) {
                    $detail .= ' ' . sprintf(
                        $this->Translate('Highest at: %s.'),
                        implode(', ', $stations)
                    );
                }
                if ($components !== []) {
                    $detail .= ' ' . sprintf(
                        $this->Translate('Determining: %s.'),
                        implode(', ', $components)
                    );
                }

                $states[self::WARNING_KEY_LQI] = [
                    'detail'     => $detail,
                    'notifiedAt' => 0,
                    'type'       => 'lqi',
                    'severity'   => $currentLqi
                ];
            }
        }

        $records = $summary['exceedanceWarningRecords'] ?? [];
        if (!is_array($records)) {
            return $states;
        }

        $warnApproach = $this->ReadPropertyBoolean('WarnOnExceedanceApproach');
        $warnReached = $this->ReadPropertyBoolean('WarnOnExceedanceLimitReached');
        $warnExceeded = $this->ReadPropertyBoolean('WarnOnExceedanceLimitExceeded');
        $percentThreshold = max(0, min(100, $this->ReadPropertyInteger('ExceedanceWarningPercent')));
        $criticalPercentThreshold = max(0, min(100, $this->ReadPropertyInteger('ExceedanceCriticalPercent')));
        $remainingThreshold = max(0, min(1000, $this->ReadPropertyInteger('ExceedanceWarningRemainingCount')));

        foreach ($records as $record) {
            if (!is_array($record)) {
                continue;
            }

            $count = $record['count'] ?? null;
            $maxCount = $record['maxCount'] ?? null;
            if (!is_int($count) || !is_int($maxCount) || $maxCount < 0 || $count < 0) {
                continue;
            }

            $remaining = $maxCount - $count;
            $percentage = $maxCount > 0
                ? (int) floor(($count / $maxCount) * 100)
                : ($count > 0 ? 100 : 0);
            $approaching = $warnApproach
                && $percentThreshold > 0
                && $percentage >= $percentThreshold;
            $critical = $warnApproach && (
                ($criticalPercentThreshold > 0 && $percentage >= $criticalPercentThreshold)
                || ($remainingThreshold > 0 && $remaining <= $remainingThreshold)
            );

            $severity = 0;
            if ($count > $maxCount && $warnExceeded) {
                $severity = self::EXCEEDANCE_SEVERITY_EXCEEDED;
            } elseif ($count >= $maxCount && $warnReached) {
                $severity = self::EXCEEDANCE_SEVERITY_REACHED;
            } elseif ($critical) {
                $severity = self::EXCEEDANCE_SEVERITY_CRITICAL;
            } elseif ($approaching) {
                $severity = self::EXCEEDANCE_SEVERITY_APPROACHING;
            }

            if ($severity === 0) {
                continue;
            }

            $station = $this->stringValue($record['station'] ?? null, $this->Translate('Unknown station'));
            $stationCode = $this->canonicalStationCode($this->stringValue($record['stationCode'] ?? null));
            $componentCode = $this->normalizeKey($this->stringValue($record['componentCode'] ?? null));
            $pollutant = $this->stringValue($record['pollutant'] ?? null, strtoupper($componentCode));
            $period = $this->normalizeKey($this->stringValue($record['period'] ?? null));
            $definitionName = $this->stringValue($record['definitionName'] ?? null);
            $subject = trim(implode(', ', array_values(array_filter([
                $pollutant,
                $this->stringValue($record['periodCaption'] ?? null),
                $definitionName
            ], static fn (string $value): bool => $value !== ''))));
            $unit = $this->exceedanceUnitLabel($maxCount, $period);

            $detail = match ($severity) {
                self::EXCEEDANCE_SEVERITY_EXCEEDED => sprintf(
                    $this->Translate('%s at %s: permitted annual count exceeded (%d of %d %s).'),
                    $subject,
                    $station,
                    $count,
                    $maxCount,
                    $unit
                ),
                self::EXCEEDANCE_SEVERITY_REACHED => sprintf(
                    $this->Translate('%s at %s: permitted annual count reached (%d of %d %s).'),
                    $subject,
                    $station,
                    $count,
                    $maxCount,
                    $unit
                ),
                self::EXCEEDANCE_SEVERITY_CRITICAL => sprintf(
                    $this->Translate('%s at %s: critical annual allowance level (%d of %d %s, %d%%, %d remaining).'),
                    $subject,
                    $station,
                    $count,
                    $maxCount,
                    $unit,
                    $percentage,
                    max(0, $remaining)
                ),
                default => sprintf(
                    $this->Translate('%s at %s: annual allowance warning level (%d of %d %s, %d%%, %d remaining).'),
                    $subject,
                    $station,
                    $count,
                    $maxCount,
                    $unit,
                    $percentage,
                    max(0, $remaining)
                )
            };

            $keyParts = array_filter([$stationCode, $componentCode, $period], static fn (string $value): bool => $value !== '');
            $key = 'exceedance:' . ($keyParts !== [] ? implode(':', $keyParts) : sha1($station . '|' . $subject));
            $states[$key] = [
                'detail'     => $detail,
                'notifiedAt' => 0,
                'type'       => 'exceedance',
                'severity'   => $severity,
                'count'      => $count,
                'maxCount'   => $maxCount,
                'percentage' => $percentage,
                'remaining'  => max(0, $remaining)
            ];
        }

        return $states;
    }

    /**
     * @param array<string, mixed> $previousState
     * @param array<string, mixed> $currentState
     */
    private function warningStateChanged(array $previousState, array $currentState): bool
    {
        $previousType = $this->stringValue($previousState['type'] ?? null);
        $currentType = $this->stringValue($currentState['type'] ?? null);
        if ($previousType !== $currentType) {
            return true;
        }

        $previousSeverity = is_int($previousState['severity'] ?? null) ? $previousState['severity'] : 0;
        $currentSeverity = is_int($currentState['severity'] ?? null) ? $currentState['severity'] : 0;
        if ($previousSeverity === $currentSeverity) {
            return false;
        }

        if ($currentType === 'lqi') {
            return $currentSeverity > $previousSeverity
                || !$this->ReadPropertyBoolean('LQIOnlyOnDeterioration');
        }

        if ($currentType === 'exceedance') {
            return $currentSeverity > $previousSeverity;
        }

        return true;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function readWarningStates(): array
    {
        $json = $this->ReadAttributeString('WarningStates');
        if ($json === '' || $json === '{}') {
            return [];
        }

        try {
            $states = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return [];
        }

        return is_array($states) && !array_is_list($states) ? $states : [];
    }

    /**
     * @param array<string, array<string, mixed>> $states
     */
    private function setWarningValues(array $states): void
    {
        $details = [];
        foreach ($states as $state) {
            if (!is_array($state)) {
                continue;
            }

            $detail = $this->stringValue($state['detail'] ?? null);
            if ($detail !== '') {
                $details[] = $detail;
            }
        }

        natcasesort($details);
        $details = array_values(array_unique($details));

        if ($this->variableExists('WarningActive')) {
            $this->SetValue('WarningActive', $states !== []);
        }
        if ($this->variableExists('ActiveWarningCount')) {
            $this->SetValue('ActiveWarningCount', count($states));
        }
        if ($this->variableExists('WarningDetails')) {
            $this->SetValue('WarningDetails', implode(PHP_EOL, $details));
        }
    }

    private function clearWarningState(): void
    {
        $this->WriteAttributeString('WarningStates', '{}');
        $this->setWarningValues([]);
    }

    private function setLastWarning(int $timestamp): void
    {
        $this->WriteAttributeInteger('LastWarningNotification', $timestamp);
        if ($this->variableExists('LastWarning')) {
            $this->SetValue('LastWarning', $timestamp);
        }
    }

    /**
     * @param array<string, array<string, mixed>> $states
     */
    private function sendWarningStateNotification(array $states, bool $recovery, bool $reminder): void
    {
        $details = [];
        foreach ($states as $state) {
            if (!is_array($state)) {
                continue;
            }

            $detail = $this->stringValue($state['detail'] ?? null);
            if ($detail !== '') {
                $details[] = $detail;
            }
        }

        if ($recovery) {
            $title = $this->Translate('LMNB all clear');
            $text = $this->Translate('All warnings for the Berlin air-quality overview have been cleared.');
            $this->LogMessage($title . ': ' . $text, KL_NOTIFY);
            $this->postWarningNotification($title, $text, true);
            return;
        }

        $title = $reminder
            ? $this->Translate('LMNB warning persists')
            : $this->Translate('LMNB Berlin warning');
        $text = $details !== []
            ? implode(' | ', $details)
            : $this->Translate('A warning is active for the Berlin air-quality overview.');

        $this->LogMessage($title . ': ' . $text, KL_WARNING);
        $this->postWarningNotification($title, $text, false);
    }

    private function postWarningNotification(string $title, string $text, bool $recovery): bool
    {
        $visualizationID = $this->ReadPropertyInteger('WarningVisualizationID');
        if ($visualizationID <= 0 || !IPS_InstanceExists($visualizationID)) {
            $this->SendDebug(__FUNCTION__, 'No valid tile visualization selected; notification was only written to the log.', 0);
            return false;
        }

        $targetID = $this->ReadPropertyInteger('WarningTargetID');
        if ($targetID > 0 && !IPS_ObjectExists($targetID)) {
            $targetID = 0;
        }

        $title = $this->truncateNotificationText($title, self::WARNING_TITLE_MAX_LENGTH);
        $text = $this->truncateNotificationText($text, self::WARNING_TEXT_MAX_LENGTH);

        try {
            $result = VISU_PostNotification(
                $visualizationID,
                $title,
                $text,
                $recovery ? 'Info' : 'Warning',
                $targetID
            );
        } catch (Throwable $exception) {
            $this->SendDebug(__FUNCTION__, sprintf('%s: %s', $exception::class, $exception->getMessage()), 0);
            return false;
        }

        return $result !== false;
    }

    private function truncateNotificationText(string $value, int $maximumLength): string
    {
        if ($maximumLength < 1) {
            return '';
        }

        if (function_exists('mb_strlen') && function_exists('mb_substr')) {
            if (mb_strlen($value, 'UTF-8') <= $maximumLength) {
                return $value;
            }

            $truncated = mb_substr($value, 0, max(1, $maximumLength - 1), 'UTF-8');
            return rtrim($truncated) . '…';
        }

        $characters = [];
        preg_match_all('/./us', $value, $matches);
        if (isset($matches[0]) && is_array($matches[0])) {
            $characters = $matches[0];
        }

        if ($characters === []) {
            return strlen($value) <= $maximumLength
                ? $value
                : rtrim(substr($value, 0, max(1, $maximumLength - 1))) . '…';
        }

        if (count($characters) <= $maximumLength) {
            return $value;
        }

        return rtrim(implode('', array_slice($characters, 0, max(1, $maximumLength - 1)))) . '…';
    }

    /**
     * @return list<string>
     */
    private function stringList(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        $result = [];
        foreach ($value as $entry) {
            if (is_string($entry) && trim($entry) !== '') {
                $result[] = trim($entry);
            }
        }

        return array_values(array_unique($result));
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
