<?php

declare(strict_types=1);

class LMNBStation extends IPSModuleStrict
{
    private const DATA_ID_REQUEST = '{A3E591AB-BA98-EC5E-5698-65B05B4787C0}';
    private const API_MODULE_ID = '{CF4AA9A4-D86A-D71E-4C6D-78099CD7B5A7}';

    private const TIMER_UPDATE = 'Update';
    private const TIMER_HISTORY = 'History';
    private const TIMER_PARENT_CONNECTION = 'ParentConnection';
    private const TIMER_FRESHNESS = 'Freshness';
    private const PARENT_CONNECTION_DELAY_MS = 3_000;
    private const FRESHNESS_TIMER_INTERVAL_MS = 60_000;
    private const HISTORY_MAX_POINTS = 180;
    private const HISTORY_CUSTOM_PRESET = 'custom';
    private const HISTORY_TIMEZONE = 'Europe/Berlin';
    private const HISTORY_CUSTOM_MAX_HOURLY_DAYS = 366;

    /**
     * Supported history presets. Each preset maps to parameters understood by
     * /api/stations/{code}/data.
     *
     * @var array<string, array{period: string, timespan: string, caption: string, buttonCaption: string}>
     */
    private const HISTORY_PRESETS = [
        'lastday' => [
            'period'   => '1h',
            'timespan' => 'lastday',
            'caption'       => 'Last 24 hours',
            'buttonCaption' => '24 hours'
        ],
        'lastweek' => [
            'period'   => '1h',
            'timespan' => 'lastweek',
            'caption'       => 'Last 7 days',
            'buttonCaption' => '7 days'
        ],
        'lastmonth' => [
            'period'   => '24h',
            'timespan' => 'lastmonth',
            'caption'       => 'Last 31 days',
            'buttonCaption' => '31 days'
        ],
        'currentmonth' => [
            'period'   => '24h',
            'timespan' => 'currentmonth',
            'caption'       => 'Current month',
            'buttonCaption' => 'This month'
        ],
        'allmonths' => [
            'period'   => '1m',
            'timespan' => 'all',
            'caption'       => 'Monthly values since recording began',
            'buttonCaption' => 'Months'
        ],
        'allyears' => [
            'period'   => '1y',
            'timespan' => 'all',
            'caption'       => 'Annual values since recording began',
            'buttonCaption' => 'Years'
        ],
        self::HISTORY_CUSTOM_PRESET => [
            'period'   => '1h',
            'timespan' => 'custom',
            'caption'       => 'Custom period',
            'buttonCaption' => 'Custom'
        ]
    ];

    private const STATUS_INVALID_CONFIGURATION = 200;
    private const STATUS_PARENT_MISSING = 201;
    private const STATUS_API_ERROR = 202;
    private const STATUS_INVALID_RESPONSE = 203;

    private const DATA_STATUS_UNKNOWN = 0;
    private const DATA_STATUS_CURRENT = 1;
    private const DATA_STATUS_DELAYED = 2;
    private const DATA_STATUS_PARTIALLY_MISSING = 3;
    private const DATA_STATUS_NO_MEASUREMENTS = 4;
    private const DATA_STATUS_API_ERROR = 5;

    private const WARNING_KEY_DELAYED = 'data:delayed';
    private const WARNING_KEY_MISSING = 'data:missing';
    private const WARNING_KEY_API_ERROR = 'data:api_error';
    private const WARNING_TITLE_MAX_LENGTH = 32;
    private const WARNING_TEXT_MAX_LENGTH = 256;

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

        $this->RegisterMessage(0, IPS_KERNELSTARTED);
        $this->RegisterMessage($this->InstanceID, FM_CONNECT);
        $this->RegisterMessage($this->InstanceID, FM_DISCONNECT);
        $this->RegisterMessage($this->InstanceID, IM_CONNECT);
        $this->RegisterMessage($this->InstanceID, IM_DISCONNECT);

        $this->RegisterPropertyString('StationCode', '');
        $this->RegisterPropertyInteger('UpdateInterval', 15);
        $this->RegisterPropertyInteger('StaleAfterMinutes', 180);
        $this->RegisterPropertyString('Components', '[]');
        $this->RegisterPropertyBoolean('WarningsEnabled', false);
        $this->RegisterPropertyInteger('WarningVisualizationID', 0);
        $this->RegisterPropertyInteger('WarningTargetID', 0);
        $this->RegisterPropertyBoolean('WarnOnDelayedData', true);
        $this->RegisterPropertyBoolean('WarnOnMissingData', true);
        $this->RegisterPropertyBoolean('WarnOnApiError', true);
        $this->RegisterPropertyBoolean('NotifyAllClear', true);
        $this->RegisterPropertyInteger('WarningReminderInterval', 0);
        $this->RegisterPropertyString('WarningThresholds', '[]');
        $this->RegisterPropertyBoolean('HistoryEnabled', false);
        $this->RegisterPropertyString('HistoryPreset', 'lastweek');
        $this->RegisterPropertyInteger('HistoryUpdateInterval', 60);
        $this->RegisterPropertyString('HistoryComponents', '[]');

        $this->RegisterAttributeString('StationMetadata', '{}');
        $this->RegisterAttributeString('ComponentMetadata', '[]');
        $this->RegisterAttributeString('ComponentMeasurementStates', '{}');
        $this->RegisterAttributeString('WarningStates', '{}');
        $this->RegisterAttributeInteger('LastWarningNotification', 0);
        $this->RegisterAttributeString('SelectedHistoryPreset', '');
        $this->RegisterAttributeString('LastConfiguredHistoryPreset', '');
        $this->RegisterAttributeString('HistoryCustomStartDate', '');
        $this->RegisterAttributeInteger('HistoryCustomStartHour', -1);
        $this->RegisterAttributeString('HistoryCustomEndDate', '');
        $this->RegisterAttributeInteger('HistoryCustomEndHour', -1);
        $this->RegisterAttributeString('HistoryCustomPeriod', '1h');
        $this->RegisterAttributeString('HistoryVisualizationCache', '{}');

        $this->SetVisualizationType(1);

        $this->RegisterTimer(
            self::TIMER_UPDATE,
            0,
            'LMNBST_UpdateValues($_IPS["TARGET"]);'
        );

        $this->RegisterTimer(
            self::TIMER_HISTORY,
            0,
            'LMNBST_UpdateHistory($_IPS["TARGET"]);'
        );

        $this->RegisterTimer(
            self::TIMER_PARENT_CONNECTION,
            0,
            'LMNBST_Initialize($_IPS["TARGET"]);'
        );

        $this->RegisterTimer(
            self::TIMER_FRESHNESS,
            0,
            'LMNBST_UpdateDataStatus($_IPS["TARGET"]);'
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

    public function RequestAction(string $Ident, mixed $Value): void
    {
        switch ($Ident) {
            case 'SelectHistoryPreset':
                if (!is_string($Value) || !isset(self::HISTORY_PRESETS[$Value])) {
                    throw new InvalidArgumentException($this->Translate('Invalid history period.'));
                }

                if (!$this->ReadPropertyBoolean('HistoryEnabled')) {
                    throw new RuntimeException($this->Translate('Historical measurement trends are disabled.'));
                }

                $previousPreset = $this->selectedHistoryPresetKey();
                if ($Value === self::HISTORY_CUSTOM_PRESET) {
                    $this->ensureCustomHistorySelectionStored();
                }
                $this->WriteAttributeString('SelectedHistoryPreset', $Value);

                if (!$this->UpdateHistory()) {
                    $this->WriteAttributeString('SelectedHistoryPreset', $previousPreset);
                    $this->pushHistoryVisualizationUpdate(
                        $this->Translate('The selected period could not be loaded. The last available data remains displayed.')
                    );
                }
                break;

            case 'ApplyCustomHistoryRange':
                if (!$this->ReadPropertyBoolean('HistoryEnabled')) {
                    throw new RuntimeException($this->Translate('Historical measurement trends are disabled.'));
                }

                try {
                    $selection = $this->decodeCustomHistorySelection($Value);
                } catch (InvalidArgumentException $exception) {
                    $this->pushHistoryVisualizationUpdate($exception->getMessage());
                    break;
                }

                $previousPreset = $this->selectedHistoryPresetKey();
                $previousSelection = $this->customHistorySelection();

                $this->writeCustomHistorySelection($selection);
                $this->WriteAttributeString('SelectedHistoryPreset', self::HISTORY_CUSTOM_PRESET);

                if (!$this->UpdateHistory()) {
                    $this->writeCustomHistorySelection($previousSelection);
                    $this->WriteAttributeString('SelectedHistoryPreset', $previousPreset);
                    $this->pushHistoryVisualizationUpdate(
                        $this->Translate('The selected custom period could not be loaded. The last available data remains displayed.')
                    );
                }
                break;

            default:
                throw new InvalidArgumentException('Invalid Ident: ' . $Ident);
        }
    }

    public function GetVisualizationTile(): string
    {
        $message = $this->buildHistoryVisualizationMessage();

        try {
            $encodedMessage = json_encode(
                $message,
                JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
            );
        } catch (JsonException) {
            $encodedMessage = '"{\"html\":\"\"}"';
        }

        return '<style>' . $this->historyCss() . '</style>'
            . '<div id="lmnb-history-container" class="lmnb-history-tile"></div>'
            . '<script>' . $this->historyVisualizationScript() . '</script>'
            . '<script>handleMessage(' . $encodedMessage . ');</script>';
    }

    public function MessageSink(int $TimeStamp, int $SenderID, int $Message, array $Data): void
    {
        switch ($Message) {
            case IPS_KERNELSTARTED:
                $this->SendDebug(__FUNCTION__, 'Symcon kernel is ready.', 0);
                $this->scheduleInitialization();
                break;

            case FM_CONNECT:
            case IM_CONNECT:
                $this->SendDebug(__FUNCTION__, 'LMNB data-flow interface is available.', 0);
                $this->scheduleInitialization();
                break;

            case FM_DISCONNECT:
            case IM_DISCONNECT:
                $this->SendDebug(__FUNCTION__, 'LMNB API parent disconnected.', 0);
                $this->SetTimerInterval(self::TIMER_UPDATE, 0);
                $this->SetTimerInterval(self::TIMER_HISTORY, 0);
                $this->SetTimerInterval(self::TIMER_PARENT_CONNECTION, 0);
                $this->markDataRetrievalFailure();
                $this->setFreshnessTimer();
                $this->SetStatus(self::STATUS_PARENT_MISSING);
                break;
        }
    }

    public function ApplyChanges(): void
    {
        parent::ApplyChanges();

        $this->SetVisualizationType(1);
        $this->synchronizeHistoryPresetSelection();

        $this->RegisterMessage(0, IPS_KERNELSTARTED);
        $this->RegisterMessage($this->InstanceID, FM_CONNECT);
        $this->RegisterMessage($this->InstanceID, FM_DISCONNECT);
        $this->RegisterMessage($this->InstanceID, IM_CONNECT);
        $this->RegisterMessage($this->InstanceID, IM_DISCONNECT);

        $this->SetTimerInterval(self::TIMER_UPDATE, 0);
        $this->SetTimerInterval(self::TIMER_HISTORY, 0);
        $this->SetTimerInterval(self::TIMER_PARENT_CONNECTION, 0);
        $this->SetTimerInterval(self::TIMER_FRESHNESS, 0);

        // Fixed status and visualization variables must not depend on an
        // already populated API cache. Repository updates call ApplyChanges()
        // before the deferred parent initialization may have completed.
        // Register the base variables immediately and show placeholders until
        // station metadata is available.
        $this->maintainVariables([]);
        $this->maintainHistoryVariables();

        $stationCode = trim($this->ReadPropertyString('StationCode'));
        if (!$this->isValidCode($stationCode)) {
            $this->SetSummary('');
            $this->setMeasurementStatusUnknown();
            $this->evaluateWarnings(false);
            $this->SetStatus(self::STATUS_INVALID_CONFIGURATION);
            return;
        }

        $this->SetSummary($stationCode);

        $station = $this->readCachedStation();
        $componentDefinitions = $this->readCachedComponentDefinitions();
        $cachedStationCode = $station['code'] ?? null;

        if (!is_string($cachedStationCode) || strcasecmp($cachedStationCode, $stationCode) !== 0) {
            $station = [];
            $componentDefinitions = [];
        }

        if ($station !== []) {
            $this->applyStationContext($station, $componentDefinitions);
            $stationActive = ($station['active'] ?? false) === true;
            $this->setStationActive($stationActive);
            if ($stationActive) {
                $this->setFreshnessTimer();
                $this->refreshDataStatus(false);
            } else {
                $this->setMeasurementStatusUnknown();
                $this->evaluateWarnings(false);
            }
        }

        // During kernel start and repository/module updates the parent interface can
        // temporarily be unavailable although the connection ID already exists.
        // Never communicate with the parent from ApplyChanges itself. Initialization
        // is deferred until KR_READY and after the interface has had time to reconnect.
        if (IPS_GetKernelRunlevel() !== KR_READY) {
            return;
        }

        if (!$this->hasParent()) {
            $this->SetStatus(self::STATUS_PARENT_MISSING);
            return;
        }

        $this->scheduleInitialization();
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
        $station = $this->readCachedStation();
        $componentDefinitions = $this->readCachedComponentDefinitions();
        $errorMessage = '';

        $cachedStationCode = $station['code'] ?? null;
        if (!is_string($cachedStationCode) || strcasecmp($cachedStationCode, $stationCode) !== 0) {
            $station = [];
        }

        if (!$this->isValidCode($stationCode)) {
            $errorMessage = $this->Translate('The station code is missing or invalid.');
        } elseif (!$this->hasParent()) {
            $errorMessage = $this->Translate('No LMNB API splitter is connected. Please select or create an LMNB Api parent instance.');
        } elseif ($station === [] || $componentDefinitions === []) {
            $errorMessage = sprintf(
                $this->Translate('The station information could not be loaded: %s'),
                $this->Translate('Initialization is still pending. The form will be reloaded automatically.')
            );
        }

        $availableComponents = $this->buildAvailableComponents($station, $componentDefinitions);
        $componentRows = $this->buildComponentRows($availableComponents);
        $historyComponentRows = $this->buildHistoryComponentRows($availableComponents);
        $retainedVariableRows = $this->buildRetainedVariableRows($availableComponents);
        $warningThresholdRows = $this->buildWarningThresholdRows(
            $this->resolveSelectedComponents($availableComponents)
        );
        $warningsEnabled = $this->ReadPropertyBoolean('WarningsEnabled');
        $historyEnabled = $this->ReadPropertyBoolean('HistoryEnabled');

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

            $this->setElementProperties(
                $form,
                'NoWarningComponents',
                [
                    'visible' => $warningThresholdRows === []
                ]
            );

            $this->setElementProperties(
                $form,
                'WarningThresholds',
                [
                    'visible'  => $warningThresholdRows !== [],
                    'rowCount' => min(12, max(4, count($warningThresholdRows))),
                    'values'   => $warningThresholdRows
                ]
            );

            $this->setElementProperties(
                $form,
                'HistoryPreset',
                [
                    'enabled' => $historyEnabled
                ]
            );

            $this->setElementProperties(
                $form,
                'HistoryUpdateInterval',
                [
                    'enabled' => $historyEnabled
                ]
            );

            $this->setElementProperties(
                $form,
                'NoHistoryComponents',
                [
                    'visible' => $historyComponentRows === []
                ]
            );

            $this->setElementProperties(
                $form,
                'HistoryComponents',
                [
                    'visible'  => $historyComponentRows !== [],
                    'enabled'  => $historyEnabled,
                    'rowCount' => min(12, max(4, count($historyComponentRows))),
                    'values'   => $historyComponentRows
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
                'SendTestWarning',
                [
                    'visible' => $warningsEnabled,
                    'onClick' => 'echo LMNBST_SendTestWarning($id);'
                ]
            );

            $this->setActionProperties(
                $form,
                'UpdateHistory',
                [
                    'visible' => $historyEnabled,
                    'onClick' => 'echo LMNBST_UpdateHistory($id) ? "' . addslashes($this->Translate('Historical values updated successfully.')) . '" : "' . addslashes($this->Translate('The historical values could not be updated. Please check the module status and debug output.')) . '";'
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

    public function Initialize(): bool
    {
        $this->SetTimerInterval(self::TIMER_PARENT_CONNECTION, 0);

        $stationCode = trim($this->ReadPropertyString('StationCode'));
        if (!$this->isValidCode($stationCode)) {
            $this->SetStatus(self::STATUS_INVALID_CONFIGURATION);
            return false;
        }

        if (!$this->isParentReadyForRequests()) {
            $this->SendDebug(__FUNCTION__, 'Initialization postponed because the parent interface is not ready.', 0);
            return false;
        }

        try {
            [$station, $componentDefinitions] = $this->loadContextFromApi($stationCode);
        } catch (Throwable $exception) {
            $this->SendDebug(__FUNCTION__, sprintf('%s: %s', $exception::class, $exception->getMessage()), 0);
            $this->markDataRetrievalFailure();
            $this->SetStatus($this->statusForException($exception));
            return false;
        }

        $this->applyStationContext($station, $componentDefinitions);
        $this->maintainHistoryVariables();

        $stationActive = ($station['active'] ?? false) === true;
        $this->setStationActive($stationActive);

        if ($stationActive) {
            $this->setConfiguredTimer();
            $this->setFreshnessTimer();
            $this->SetStatus(IS_ACTIVE);
            $this->UpdateValues();
        } else {
            $this->SetTimerInterval(self::TIMER_UPDATE, 0);
            $this->SetTimerInterval(self::TIMER_FRESHNESS, 0);
            $this->setMeasurementStatusUnknown();
            $this->evaluateWarnings(false);
            $this->SetStatus(IS_INACTIVE);
        }

        $this->setHistoryTimer();
        if ($this->ReadPropertyBoolean('HistoryEnabled')) {
            $this->UpdateHistory();
        }

        $this->ReloadForm();

        return true;
    }

    public function UpdateValues(): bool
    {
        $stationCode = trim($this->ReadPropertyString('StationCode'));
        if (!$this->isValidCode($stationCode)) {
            $this->setMeasurementStatusUnknown();
            $this->evaluateWarnings(false);
            $this->SetStatus(self::STATUS_INVALID_CONFIGURATION);
            return false;
        }

        if (!$this->isParentReadyForRequests()) {
            $this->markDataRetrievalFailure();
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
                $this->markDataRetrievalFailure();
                $this->SetStatus($this->statusForException($exception));
                return false;
            }
        }

        $stationActive = ($station['active'] ?? false) === true;
        $this->setStationActive($stationActive);

        if (!$stationActive) {
            $this->SetTimerInterval(self::TIMER_UPDATE, 0);
            $this->SetTimerInterval(self::TIMER_FRESHNESS, 0);
            $this->setMeasurementStatusUnknown();
            $this->evaluateWarnings(false);
            $this->SetStatus(IS_INACTIVE);
            return true;
        }

        $availableComponents = $this->buildAvailableComponents($station, $componentDefinitions);
        $selectedComponents = $this->resolveSelectedComponents($availableComponents);
        $this->maintainVariables($selectedComponents);
        $this->setFreshnessTimer();

        if ($selectedComponents === []) {
            $this->WriteAttributeString('ComponentMeasurementStates', '{}');
            $this->setMeasurementStatusUnknown();
            $this->evaluateWarnings(true);
            $this->setLastSuccessfulUpdate(time());
            $this->SetStatus(IS_ACTIVE);
            return true;
        }

        $previousStates = $this->readComponentMeasurementStates();
        $measurementStates = [];
        $requestErrors = [];
        $requestFailureStatus = null;

        foreach (array_keys($selectedComponents) as $core) {
            $previousTimestamp = $this->stateTimestamp($previousStates[$core] ?? null);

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
                    $measurementStates[$core] = [
                        'status'    => 'missing',
                        'timestamp' => $previousTimestamp
                    ];
                    $this->SendDebug(__FUNCTION__, sprintf('%s: no current numeric value', $core), 0);
                    continue;
                }

                $this->SetValue($this->measurementIdent($core), $measurement['value']);
                $measurementStates[$core] = [
                    'status'    => 'valid',
                    'timestamp' => $measurement['timestamp']
                ];
                $this->SendDebug(
                    __FUNCTION__,
                    sprintf('%s = %s at %s', $core, (string) $measurement['value'], date(DATE_ATOM, $measurement['timestamp'])),
                    0
                );
            } catch (Throwable $exception) {
                $measurementStates[$core] = [
                    'status'    => 'api_error',
                    'timestamp' => $previousTimestamp
                ];
                $requestErrors[] = sprintf('%s: %s', $core, $exception->getMessage());
                $requestFailureStatus ??= $this->statusForException($exception);
            }
        }

        $this->writeComponentMeasurementStates($measurementStates);
        $this->evaluateMeasurementStatus($selectedComponents, $measurementStates);
        $this->evaluateWarnings(true);

        if ($requestErrors !== []) {
            $this->SendDebug(__FUNCTION__, implode(' | ', $requestErrors), 0);
            $this->SetStatus($requestFailureStatus ?? self::STATUS_API_ERROR);
            return false;
        }

        // A successful API response can still contain no numeric value. This is
        // represented by the data-status variables instead of an instance error.
        $this->setLastSuccessfulUpdate(time());
        $this->SetStatus(IS_ACTIVE);

        return true;
    }

    public function UpdateDataStatus(): bool
    {
        return $this->refreshDataStatus(true);
    }

    private function refreshDataStatus(bool $sendNotifications): bool
    {
        $station = $this->readCachedStation();
        if ($station === [] || ($station['active'] ?? false) !== true) {
            $this->setMeasurementStatusUnknown();
            $this->evaluateWarnings(false);
            return false;
        }

        $availableComponents = $this->buildAvailableComponents(
            $station,
            $this->readCachedComponentDefinitions()
        );
        $selectedComponents = $this->resolveSelectedComponents($availableComponents);
        $this->evaluateMeasurementStatus($selectedComponents);
        $this->evaluateWarnings($sendNotifications);

        return true;
    }

    public function SendTestWarning(): string
    {
        if (!$this->ReadPropertyBoolean('WarningsEnabled')) {
            return $this->Translate('User-defined warnings are disabled.');
        }

        $visualizationID = $this->ReadPropertyInteger('WarningVisualizationID');
        if ($visualizationID <= 0 || !IPS_InstanceExists($visualizationID)) {
            return $this->Translate('No valid tile visualization has been selected.');
        }

        $stationName = $this->warningStationName();
        $sent = $this->postWarningNotification(
            $this->Translate('LMNB test'),
            sprintf($this->Translate('Test notification for %s.'), $stationName),
            false
        );

        return $sent
            ? $this->Translate('The test notification was sent successfully.')
            : $this->Translate('The test notification could not be sent. Please check the selected visualization and debug output.');
    }

    public function UpdateHistory(): bool
    {
        if (!$this->ReadPropertyBoolean('HistoryEnabled')) {
            return false;
        }

        $stationCode = trim($this->ReadPropertyString('StationCode'));
        if (!$this->isValidCode($stationCode)) {
            $this->SetStatus(self::STATUS_INVALID_CONFIGURATION);
            return false;
        }

        if (!$this->isParentReadyForRequests()) {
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

        $this->maintainHistoryVariables();
        if (!$this->variableExists('HistoryHtml')) {
            return false;
        }

        $availableComponents = $this->buildAvailableComponents($station, $componentDefinitions);
        $historyComponents = $this->resolveHistoryComponents($availableComponents);
        $presetKey = $this->selectedHistoryPresetKey();
        $preset = $this->historyPreset($presetKey);

        try {
            $data = $this->requestApi(
                'GetStationData',
                $stationCode,
                $this->historyRequestParameters($presetKey, $preset)
            );

            $rows = $this->normalizeHistoryRows($data);
            $series = $this->buildHistorySeries($rows, $historyComponents, $preset['period']);
            $html = $this->buildHistoryHtml($station, $historyComponents, $series, $preset, $presetKey);

            $this->SetValue('HistoryHtml', $html);
            $this->SetValue('HistoryLastUpdate', time());
            $this->writeHistoryVisualizationCache($presetKey, $preset, $historyComponents, $series);
            $this->pushHistoryVisualizationUpdate();

            $stationActive = ($station['active'] ?? false) === true;
            $this->SetStatus($stationActive ? IS_ACTIVE : IS_INACTIVE);

            $this->SendDebug(
                __FUNCTION__,
                sprintf(
                    '%d API rows, %d selected components, preset %s',
                    count($rows),
                    count($historyComponents),
                    $presetKey
                ),
                0
            );

            return true;
        } catch (Throwable $exception) {
            $this->SendDebug(__FUNCTION__, sprintf('%s: %s', $exception::class, $exception->getMessage()), 0);
            $this->SetStatus($this->statusForException($exception));
            return false;
        }
    }

    /**
     * @return array{0: array<string, mixed>, 1: list<array<string, mixed>>}
     */
    private function loadContextFromApi(string $stationCode, bool $suppressInterfaceWarnings = false): array
    {
        $stationData = $this->requestApi('GetStation', $stationCode, [], $suppressInterfaceWarnings);
        $station = $this->normalizeStation($stationData, $stationCode);

        $componentData = $this->requestApi('GetComponents', null, [], $suppressInterfaceWarnings);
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
    private function requestApi(
        string $command,
        ?string $code = null,
        array $parameters = [],
        bool $suppressInterfaceWarnings = false
    ): array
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

        $responseJson = $suppressInterfaceWarnings
            ? @$this->SendDataToParent($requestJson)
            : $this->SendDataToParent($requestJson);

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
     * @param array<string, array<string, mixed>> $availableComponents
     *
     * @return array<string, array<string, mixed>>
     */
    private function resolveHistoryComponents(array $availableComponents): array
    {
        $configuration = trim($this->ReadPropertyString('HistoryComponents'));
        if ($configuration === '' || $configuration === '[]') {
            return $this->resolveSelectedComponents($availableComponents);
        }

        try {
            $rows = json_decode($configuration, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            $this->SendDebug(__FUNCTION__, 'Invalid history component configuration: ' . $exception->getMessage(), 0);
            return $this->resolveSelectedComponents($availableComponents);
        }

        if (!is_array($rows) || !array_is_list($rows)) {
            return $this->resolveSelectedComponents($availableComponents);
        }

        $selected = [];

        foreach ($rows as $row) {
            if (!is_array($row) || ($row['show'] ?? false) !== true) {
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
    private function buildHistoryComponentRows(array $availableComponents): array
    {
        $configuration = trim($this->ReadPropertyString('HistoryComponents'));
        $useDefaults = $configuration === '' || $configuration === '[]';
        $selected = [];

        if ($useDefaults) {
            $selected = array_fill_keys(array_keys($this->resolveSelectedComponents($availableComponents)), true);
        } else {
            try {
                $rows = json_decode($configuration, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                $rows = [];
            }

            if (is_array($rows) && array_is_list($rows)) {
                foreach ($rows as $row) {
                    if (!is_array($row) || ($row['show'] ?? false) !== true) {
                        continue;
                    }

                    $core = $row['core'] ?? null;
                    if (is_string($core) && $this->isValidCode($core)) {
                        $selected[$core] = true;
                    }
                }
            }
        }

        $result = [];

        foreach ($availableComponents as $core => $definition) {
            $result[] = [
                'show' => isset($selected[$core]),
                'name' => $this->Translate($this->stringValue($definition['caption'] ?? null, strtoupper($core))),
                'core' => $core,
                'unit' => $this->stringValue($definition['unit'] ?? null)
            ];
        }

        return $result;
    }

    /**
     * @param array<string, array<string, mixed>> $selectedComponents
     *
     * @return list<array<string, mixed>>
     */
    private function buildWarningThresholdRows(array $selectedComponents): array
    {
        $configured = $this->configuredWarningThresholdMap();
        $rows = [];

        foreach ($selectedComponents as $core => $definition) {
            $saved = $configured[$core] ?? [];
            $rows[] = [
                'enabled'    => ($saved['enabled'] ?? false) === true,
                'name'       => $this->Translate($this->stringValue($definition['caption'] ?? null, strtoupper($core))),
                'core'       => $core,
                'unit'       => $this->stringValue($definition['unit'] ?? null),
                'threshold'  => $this->numericValue($saved['threshold'] ?? null, 0.0),
                'hysteresis' => max(0.0, $this->numericValue($saved['hysteresis'] ?? null, 0.0))
            ];
        }

        return $rows;
    }

    /**
     * @return array<string, array{enabled: bool, threshold: float, hysteresis: float}>
     */
    private function configuredWarningThresholdMap(): array
    {
        $configuration = trim($this->ReadPropertyString('WarningThresholds'));
        if ($configuration === '' || $configuration === '[]') {
            return [];
        }

        try {
            $rows = json_decode($configuration, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            $this->SendDebug(__FUNCTION__, 'Invalid warning threshold configuration: ' . $exception->getMessage(), 0);
            return [];
        }

        if (!is_array($rows) || !array_is_list($rows)) {
            return [];
        }

        $thresholds = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $core = $row['core'] ?? null;
            $threshold = $row['threshold'] ?? null;
            $hysteresis = $row['hysteresis'] ?? 0;

            if (!is_string($core) || !$this->isValidCode($core) || (!is_int($threshold) && !is_float($threshold))) {
                continue;
            }

            $thresholds[$core] = [
                'enabled'    => ($row['enabled'] ?? false) === true,
                'threshold'  => (float) $threshold,
                'hysteresis' => is_int($hysteresis) || is_float($hysteresis)
                    ? max(0.0, (float) $hysteresis)
                    : 0.0
            ];
        }

        return $thresholds;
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
            $this->booleanPresentation($this->Translate('Active'), $this->Translate('Inactive')),
            10,
            true
        );

        if ($stationActiveCreated) {
            $this->SetValue('StationActive', false);
        }

        $created = $this->MaintainVariable(
            'LastMeasurement',
            $this->Translate('Last measurement'),
            VARIABLETYPE_INTEGER,
            $this->dateTimePresentation(),
            20,
            true
        );
        if ($created) {
            $this->SetValue('LastMeasurement', 0);
        }

        $created = $this->MaintainVariable(
            'LastSuccessfulUpdate',
            $this->Translate('Last successful update'),
            VARIABLETYPE_INTEGER,
            $this->dateTimePresentation(),
            30,
            true
        );
        if ($created) {
            $this->SetValue('LastSuccessfulUpdate', 0);
        }

        $created = $this->MaintainVariable(
            'DataStatus',
            $this->Translate('Data status'),
            VARIABLETYPE_INTEGER,
            $this->dataStatusPresentation(),
            40,
            true
        );
        if ($created) {
            $this->SetValue('DataStatus', self::DATA_STATUS_UNKNOWN);
        }

        $created = $this->MaintainVariable(
            'DataCurrent',
            $this->Translate('Data current'),
            VARIABLETYPE_BOOLEAN,
            $this->booleanPresentation($this->Translate('Yes'), $this->Translate('No')),
            50,
            true
        );
        if ($created) {
            $this->SetValue('DataCurrent', false);
        }

        $created = $this->MaintainVariable(
            'MeasurementFault',
            $this->Translate('Measurement fault'),
            VARIABLETYPE_BOOLEAN,
            $this->booleanPresentation($this->Translate('Yes'), $this->Translate('No')),
            60,
            true
        );
        if ($created) {
            $this->SetValue('MeasurementFault', false);
        }

        $created = $this->MaintainVariable(
            'LastMeasurementAge',
            $this->Translate('Maximum measurement age'),
            VARIABLETYPE_INTEGER,
            $this->measurementAgePresentation(),
            70,
            true
        );
        if ($created) {
            $this->SetValue('LastMeasurementAge', -1);
        }

        $created = $this->MaintainVariable(
            'MissingComponents',
            $this->Translate('Missing measuring components'),
            VARIABLETYPE_STRING,
            $this->textPresentation(),
            80,
            true
        );
        if ($created) {
            $this->SetValue('MissingComponents', '');
        }

        $created = $this->MaintainVariable(
            'WarningActive',
            $this->Translate('Warning active'),
            VARIABLETYPE_BOOLEAN,
            $this->booleanPresentation($this->Translate('Yes'), $this->Translate('No')),
            90,
            true
        );
        if ($created) {
            $this->SetValue('WarningActive', false);
        }

        $created = $this->MaintainVariable(
            'ActiveWarningCount',
            $this->Translate('Active warnings'),
            VARIABLETYPE_INTEGER,
            $this->countPresentation(),
            100,
            true
        );
        if ($created) {
            $this->SetValue('ActiveWarningCount', 0);
        }

        $created = $this->MaintainVariable(
            'WarningDetails',
            $this->Translate('Warning details'),
            VARIABLETYPE_STRING,
            $this->multilineTextPresentation(),
            110,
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
            120,
            true
        );
        if ($created) {
            $this->SetValue('LastWarning', max(0, $this->ReadAttributeInteger('LastWarningNotification')));
        }

        $created = $this->MaintainVariable(
            'StationInfoHtml',
            $this->Translate('Station information card'),
            VARIABLETYPE_STRING,
            $this->webContentPresentation(),
            130,
            true
        );

        if ($created) {
            $this->SetValue(
                'StationInfoHtml',
                $this->buildStationInformationPlaceholderHtml(
                    $this->Translate('Station information has not been loaded yet.')
                )
            );
        }

        $position = 200;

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

        $this->refreshStationInformationHtml();
    }

    private function maintainHistoryVariables(): void
    {
        $maintain = $this->ReadPropertyBoolean('HistoryEnabled')
            || $this->variableExists('HistoryHtml')
            || $this->variableExists('HistoryLastUpdate');

        if (!$maintain) {
            return;
        }

        $created = $this->MaintainVariable(
            'HistoryHtml',
            $this->Translate('Historical measurement trends'),
            VARIABLETYPE_STRING,
            $this->webContentPresentation(),
            500,
            true
        );

        if ($created) {
            $this->SetValue('HistoryHtml', $this->buildHistoryEmptyHtml($this->Translate('Historical data has not been loaded yet.')));
        }

        $created = $this->MaintainVariable(
            'HistoryLastUpdate',
            $this->Translate('Last history update'),
            VARIABLETYPE_INTEGER,
            $this->dateTimePresentation(),
            510,
            true
        );

        if ($created) {
            $this->SetValue('HistoryLastUpdate', 0);
        }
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

    /**
     * @return array<string, mixed>
     */
    private function dataStatusPresentation(): array
    {
        $captions = [
            self::DATA_STATUS_UNKNOWN           => 'Unknown',
            self::DATA_STATUS_CURRENT           => 'Current',
            self::DATA_STATUS_DELAYED           => 'Delayed',
            self::DATA_STATUS_PARTIALLY_MISSING => 'Partially missing',
            self::DATA_STATUS_NO_MEASUREMENTS   => 'No measurements',
            self::DATA_STATUS_API_ERROR         => 'API retrieval failed'
        ];
        $intervals = [];

        foreach ($captions as $value => $caption) {
            $intervals[] = [
                'IntervalMinValue' => $value,
                'IntervalMaxValue' => $value + 1,
                'ConstantActive'   => true,
                'ConstantValue'    => $this->Translate($caption),
                'ConversionFactor' => 1,
                'PrefixActive'     => false,
                'PrefixValue'      => '',
                'SuffixActive'     => false,
                'SuffixValue'      => '',
                'DigitsActive'     => false,
                'DigitsValue'      => 0,
                'IconActive'       => false,
                'IconValue'        => '',
                'ColorActive'      => false,
                'Color'            => -1
            ];
        }

        return [
            'PRESENTATION'     => VARIABLE_PRESENTATION_VALUE_PRESENTATION,
            'MIN'              => self::DATA_STATUS_UNKNOWN,
            'MAX'              => self::DATA_STATUS_API_ERROR,
            'INTERVALS_ACTIVE' => true,
            'INTERVALS'        => $this->encodeJson($intervals, '[]')
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function measurementAgePresentation(): array
    {
        return [
            'PRESENTATION'     => VARIABLE_PRESENTATION_VALUE_PRESENTATION,
            'MIN'              => -1,
            'SUFFIX'           => ' ' . $this->Translate('minutes'),
            'INTERVALS_ACTIVE' => true,
            'INTERVALS'        => $this->encodeJson(
                [
                    [
                        'IntervalMinValue' => -1,
                        'IntervalMaxValue' => 0,
                        'ConstantActive'   => true,
                        'ConstantValue'    => $this->Translate('Unknown'),
                        'ConversionFactor' => 1,
                        'PrefixActive'     => false,
                        'PrefixValue'      => '',
                        'SuffixActive'     => false,
                        'SuffixValue'      => '',
                        'DigitsActive'     => false,
                        'DigitsValue'      => 0,
                        'IconActive'       => false,
                        'IconValue'        => '',
                        'ColorActive'      => false,
                        'Color'            => -1
                    ]
                ],
                '[]'
            )
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function textPresentation(): array
    {
        return [
            'PRESENTATION' => VARIABLE_PRESENTATION_VALUE_PRESENTATION,
            'MULTILINE'    => false
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function multilineTextPresentation(): array
    {
        return [
            'PRESENTATION' => VARIABLE_PRESENTATION_VALUE_PRESENTATION,
            'MULTILINE'    => true
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function countPresentation(): array
    {
        return [
            'PRESENTATION' => VARIABLE_PRESENTATION_VALUE_PRESENTATION,
            'MIN'          => 0,
            'DIGITS'       => 0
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

    private function refreshStationInformationHtml(): void
    {
        if (!$this->variableExists('StationInfoHtml')) {
            return;
        }

        $station = $this->readCachedStation();
        $configuredStationCode = trim($this->ReadPropertyString('StationCode'));
        $cachedStationCode = $station['code'] ?? null;

        if (
            $station === []
            || !is_string($cachedStationCode)
            || strcasecmp($cachedStationCode, $configuredStationCode) !== 0
        ) {
            $html = $this->buildStationInformationPlaceholderHtml(
                $this->Translate('Station information has not been loaded yet.')
            );
        } else {
            $html = $this->buildStationInformationHtml(
                $station,
                $this->readCachedComponentDefinitions()
            );
        }

        if ($this->stringVariableValue('StationInfoHtml') !== $html) {
            $this->SetValue('StationInfoHtml', $html);
        }
    }

    private function buildStationInformationPlaceholderHtml(string $message): string
    {
        return '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<style>' . $this->stationInformationCss() . '</style></head><body>'
            . '<main class="lmnb-station-info"><section class="lmnb-info-card lmnb-info-empty">'
            . '<h1>' . $this->escapeHtml($this->Translate('Station information')) . '</h1>'
            . '<p>' . $this->escapeHtml($message) . '</p>'
            . '</section></main></body></html>';
    }

    /**
     * @param array<string, mixed>       $station
     * @param list<array<string, mixed>> $componentDefinitions
     */
    private function buildStationInformationHtml(array $station, array $componentDefinitions): string
    {
        $stationName = $this->stringValue(
            $station['name'] ?? null,
            $this->ReadPropertyString('StationCode')
        );
        $stationCode = $this->stringValue($station['code'] ?? null, $this->ReadPropertyString('StationCode'));
        $euCode = $this->stringValue($station['codeEu'] ?? null);
        $address = $this->stringValue($station['address'] ?? null);
        $measuringStart = $this->formatDate($station['measuringStart'] ?? null);
        $active = ($station['active'] ?? false) === true;
        $stationTypes = $this->stationGroupCaptions($station['stationgroups'] ?? []);
        $coordinates = $this->stationCoordinateText($station);
        $componentSummaries = $this->stationComponentSummaries($station, $componentDefinitions);
        $availablePeriods = [];

        foreach ($componentSummaries as $component) {
            foreach ($component['periods'] as $periodCode => $periodCaption) {
                $availablePeriods[$periodCode] = $periodCaption;
            }
        }

        $dataStatus = $this->integerVariableValue('DataStatus', self::DATA_STATUS_UNKNOWN);
        $maximumAge = $this->integerVariableValue('LastMeasurementAge', -1);
        $lastMeasurement = $this->integerVariableValue('LastMeasurement', 0);
        $lastSuccessfulUpdate = $this->integerVariableValue('LastSuccessfulUpdate', 0);
        $missingComponents = $this->stringVariableValue('MissingComponents');
        $dataStatusCaption = $this->dataStatusCaption($dataStatus);
        $dataStatusDescription = $this->dataStatusDescription($dataStatus);
        $stationStatusCaption = $this->Translate($active ? 'Active' : 'Archived');
        $stationStatusClass = $active ? 'active' : 'archived';

        $profileItems = [
            $this->stationInformationItem($this->Translate('Station code'), $stationCode),
            $this->stationInformationItem($this->Translate('EU code'), $euCode),
            $this->stationInformationItem(
                $this->Translate('Station type'),
                $stationTypes !== [] ? implode(', ', $stationTypes) : ''
            ),
            $this->stationInformationItem($this->Translate('Measuring since'), $measuringStart),
            $this->stationInformationItem($this->Translate('Coordinates'), $coordinates)
        ];

        $dataItems = [
            $this->stationInformationItem(
                $this->Translate('Last measurement'),
                $this->formatStationTimestamp($lastMeasurement)
            ),
            $this->stationInformationItem(
                $this->Translate('Maximum measurement age'),
                $maximumAge >= 0
                    ? sprintf('%d %s', $maximumAge, $this->Translate('minutes'))
                    : ''
            ),
            $this->stationInformationItem(
                $this->Translate('Last successful update'),
                $this->formatStationTimestamp($lastSuccessfulUpdate)
            ),
            $this->stationInformationItem(
                $this->Translate('Missing measuring components'),
                $missingComponents !== '' ? $missingComponents : $this->Translate('None')
            )
        ];

        $componentCards = [];
        foreach ($componentSummaries as $component) {
            $periodBadges = [];
            foreach ($component['periods'] as $periodCaption) {
                $periodBadges[] = '<span class="lmnb-period-badge">' . $this->escapeHtml($periodCaption) . '</span>';
            }

            $unit = $component['unit'] !== ''
                ? '<span class="lmnb-component-unit">' . $this->escapeHtml($component['unit']) . '</span>'
                : '';

            $componentCards[] = '<article class="lmnb-component-card"><div class="lmnb-component-head"><div>'
                . '<strong>' . $this->escapeHtml($component['caption']) . '</strong>'
                . '<small>' . $this->escapeHtml(strtoupper($component['core'])) . '</small></div>'
                . $unit . '</div><div class="lmnb-period-list">' . implode('', $periodBadges) . '</div></article>';
        }

        if ($componentCards === []) {
            $componentCards[] = '<p class="lmnb-info-message">'
                . $this->escapeHtml($this->Translate('No active measuring components are available.'))
                . '</p>';
        }

        $selectedStatusCards = $this->buildSelectedComponentStatusCards($station, $componentDefinitions);

        return '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<style>' . $this->stationInformationCss() . '</style></head><body>'
            . '<main class="lmnb-station-info">'
            . '<header class="lmnb-info-hero"><div class="lmnb-info-title"><span class="lmnb-info-eyebrow">'
            . $this->escapeHtml($this->Translate('LMNB measuring station'))
            . '</span><h1>' . $this->escapeHtml($stationName) . '</h1>'
            . ($address !== '' ? '<p>' . $this->escapeHtml($address) . '</p>' : '')
            . '</div><div class="lmnb-info-statuses"><span class="lmnb-status-badge ' . $stationStatusClass . '">'
            . $this->escapeHtml($stationStatusCaption) . '</span>'
            . '<span class="lmnb-status-badge ' . $this->dataStatusCssClass($dataStatus) . '">'
            . $this->escapeHtml($dataStatusCaption) . '</span></div></header>'
            . '<section class="lmnb-info-grid">'
            . '<article class="lmnb-info-card"><h2>' . $this->escapeHtml($this->Translate('Station profile')) . '</h2>'
            . '<dl class="lmnb-info-list">' . implode('', $profileItems) . '</dl></article>'
            . '<article class="lmnb-info-card"><div class="lmnb-card-heading"><h2>'
            . $this->escapeHtml($this->Translate('Measurement status')) . '</h2>'
            . '<span class="lmnb-status-badge ' . $this->dataStatusCssClass($dataStatus) . '">'
            . $this->escapeHtml($dataStatusCaption) . '</span></div>'
            . '<p class="lmnb-status-description">' . $this->escapeHtml($dataStatusDescription) . '</p>'
            . '<dl class="lmnb-info-list">' . implode('', $dataItems) . '</dl></article>'
            . '</section>'
            . '<section class="lmnb-info-card lmnb-components-section"><div class="lmnb-card-heading"><div><h2>'
            . $this->escapeHtml($this->Translate('Active measuring components')) . '</h2><p>'
            . $this->escapeHtml(sprintf($this->Translate('%d measuring components'), count($componentSummaries)))
            . '</p></div><div class="lmnb-period-summary"><span>'
            . $this->escapeHtml($this->Translate('Available measurement periods')) . '</span><strong>'
            . $this->escapeHtml($availablePeriods !== [] ? implode(', ', $availablePeriods) : $this->Translate('None'))
            . '</strong></div></div><div class="lmnb-component-grid">' . implode('', $componentCards) . '</div></section>'
            . '<section class="lmnb-info-card lmnb-monitoring-section"><div class="lmnb-card-heading"><div><h2>'
            . $this->escapeHtml($this->Translate('Monitored hourly values')) . '</h2><p>'
            . $this->escapeHtml($this->Translate('Status of the components selected for regular updates.'))
            . '</p></div></div><div class="lmnb-monitoring-grid">' . $selectedStatusCards . '</div></section>'
            . '</main></body></html>';
    }

    /**
     * @param array<string, mixed>       $station
     * @param list<array<string, mixed>> $componentDefinitions
     *
     * @return list<array{core: string, caption: string, unit: string, periods: array<string, string>}>
     */
    private function stationComponentSummaries(array $station, array $componentDefinitions): array
    {
        $metadataByCode = [];
        foreach ($componentDefinitions as $definition) {
            $code = $definition['code'] ?? null;
            if (is_string($code) && $code !== '') {
                $metadataByCode[strtolower($code)] = $definition;
            }
        }

        $componentCodes = $station['activeComponents'] ?? [];
        if (!is_array($componentCodes)) {
            return [];
        }

        $summaries = [];
        foreach ($componentCodes as $componentCode) {
            if (!is_string($componentCode) || !$this->isValidCode($componentCode)) {
                continue;
            }

            $definition = $metadataByCode[strtolower($componentCode)] ?? [];
            $core = strtolower($this->stringValue($definition['core'] ?? null));
            $period = strtolower($this->stringValue($definition['period'] ?? null));

            if ($core === '' || $period === '') {
                $separator = strrpos($componentCode, '_');
                if ($separator === false) {
                    continue;
                }

                $core = strtolower(substr($componentCode, 0, $separator));
                $period = strtolower(substr($componentCode, $separator + 1));
            }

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

            if (!isset($summaries[$core])) {
                $summaries[$core] = [
                    'core'     => $core,
                    'caption'  => $this->Translate($fallback['caption']),
                    'unit'     => $this->stringValue($definition['unit'] ?? null, $fallback['unit']),
                    'periods'  => []
                ];
            }

            if ($summaries[$core]['unit'] === '') {
                $summaries[$core]['unit'] = $this->stringValue($definition['unit'] ?? null, $fallback['unit']);
            }

            $summaries[$core]['periods'][$period] = $this->componentPeriodCaption($period);
        }

        uksort(
            $summaries,
            static function (string $left, string $right): int {
                $leftPosition = array_search($left, self::COMPONENT_ORDER, true);
                $rightPosition = array_search($right, self::COMPONENT_ORDER, true);
                $leftPosition = $leftPosition === false ? PHP_INT_MAX : $leftPosition;
                $rightPosition = $rightPosition === false ? PHP_INT_MAX : $rightPosition;

                return $leftPosition <=> $rightPosition ?: strcasecmp($left, $right);
            }
        );

        foreach ($summaries as &$summary) {
            uksort($summary['periods'], fn (string $left, string $right): int => $this->periodSortValue($left) <=> $this->periodSortValue($right));
        }
        unset($summary);

        return array_values($summaries);
    }

    /**
     * @param array<string, mixed>       $station
     * @param list<array<string, mixed>> $componentDefinitions
     */
    private function buildSelectedComponentStatusCards(array $station, array $componentDefinitions): string
    {
        $availableComponents = $this->buildAvailableComponents($station, $componentDefinitions);
        $selectedComponents = $this->resolveSelectedComponents($availableComponents);
        if ($selectedComponents === []) {
            return '<p class="lmnb-info-message">'
                . $this->escapeHtml($this->Translate('No measuring components are selected for regular updates.'))
                . '</p>';
        }

        $states = $this->readComponentMeasurementStates();
        $staleAfterMinutes = max(1, min(10080, $this->ReadPropertyInteger('StaleAfterMinutes')));
        $now = time();
        $cards = [];

        foreach ($selectedComponents as $core => $definition) {
            $state = $states[$core] ?? null;
            $stateCode = is_array($state) && is_string($state['status'] ?? null)
                ? $state['status']
                : 'unknown';
            $timestamp = $this->stateTimestamp($state);
            $ageMinutes = $timestamp > 0 ? max(0, intdiv(max(0, $now - $timestamp), 60)) : -1;

            if ($stateCode === 'valid' && $ageMinutes > $staleAfterMinutes) {
                $displayStatus = 'delayed';
            } elseif ($stateCode === 'valid') {
                $displayStatus = 'current';
            } elseif ($stateCode === 'missing') {
                $displayStatus = 'missing';
            } elseif ($stateCode === 'api_error') {
                $displayStatus = 'error';
            } else {
                $displayStatus = 'unknown';
            }

            $caption = $this->Translate($this->stringValue($definition['caption'] ?? null, strtoupper($core)));
            $unit = $this->stringValue($definition['unit'] ?? null);
            $digits = max(0, min(6, $this->integerValue($definition['decimalPoints'] ?? null, 2)));
            $measurementValue = $this->measurementVariableValue($core);
            $valueText = $measurementValue !== null
                ? $this->formatHistoryNumber($measurementValue, $digits) . ($unit !== '' ? ' ' . $unit : '')
                : '—';
            $timeText = $timestamp > 0
                ? $this->formatStationTimestamp($timestamp)
                    . ($ageMinutes >= 0 ? ' · ' . sprintf('%d %s', $ageMinutes, $this->Translate('minutes')) : '')
                : $this->Translate('No timestamp available');

            $cards[] = '<article class="lmnb-monitor-card"><div class="lmnb-monitor-head"><div><strong>'
                . $this->escapeHtml($caption) . '</strong><small>' . $this->escapeHtml(strtoupper($core)) . '</small></div>'
                . '<span class="lmnb-status-badge ' . $displayStatus . '">'
                . $this->escapeHtml($this->componentStateCaption($displayStatus)) . '</span></div>'
                . '<div class="lmnb-monitor-value">' . $this->escapeHtml($valueText) . '</div>'
                . '<div class="lmnb-monitor-time">' . $this->escapeHtml($timeText) . '</div></article>';
        }

        return implode('', $cards);
    }

    /** @return list<string> */
    private function stationGroupCaptions(mixed $groups): array
    {
        if (!is_array($groups)) {
            return [];
        }

        $captions = [];
        foreach ($groups as $group) {
            if (!is_string($group) || $group === '') {
                continue;
            }

            $captions[] = match (strtolower($group)) {
                'background' => $this->Translate('Background'),
                'suburb'     => $this->Translate('Suburb'),
                'traffic'    => $this->Translate('Traffic'),
                default      => $group
            };
        }

        return array_values(array_unique($captions));
    }

    /** @param array<string, mixed> $station */
    private function stationCoordinateText(array $station): string
    {
        $coordinatePairs = [
            [$station['latitude'] ?? null, $station['longitude'] ?? null],
            [$station['lat'] ?? null, $station['lon'] ?? null],
            [$station['lat'] ?? null, $station['lng'] ?? null]
        ];

        foreach (['coordinates', 'coordinate', 'position', 'location'] as $containerKey) {
            $container = $station[$containerKey] ?? null;
            if (!is_array($container)) {
                continue;
            }

            if (array_is_list($container) && count($container) >= 2) {
                // GeoJSON and most API coordinate arrays use longitude, latitude.
                $coordinatePairs[] = [$container[1] ?? null, $container[0] ?? null];
            } else {
                $coordinatePairs[] = [$container['latitude'] ?? $container['lat'] ?? null, $container['longitude'] ?? $container['lon'] ?? $container['lng'] ?? null];
            }
        }

        foreach ($coordinatePairs as [$latitude, $longitude]) {
            $latitude = $this->coordinateValue($latitude);
            $longitude = $this->coordinateValue($longitude);
            if ($latitude === null || $longitude === null) {
                continue;
            }

            if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
                continue;
            }

            return number_format($latitude, 5, '.', '') . ', ' . number_format($longitude, 5, '.', '');
        }

        return '';
    }

    private function coordinateValue(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        if (is_string($value) && is_numeric(trim($value))) {
            return (float) trim($value);
        }

        return null;
    }

    private function stationInformationItem(string $caption, string $value): string
    {
        return '<div><dt>' . $this->escapeHtml($caption) . '</dt><dd>'
            . $this->escapeHtml($value !== '' ? $value : '—') . '</dd></div>';
    }

    private function formatStationTimestamp(int $timestamp): string
    {
        return $timestamp > 0 ? date('d.m.Y H:i', $timestamp) : $this->Translate('Not available');
    }

    private function dataStatusCaption(int $status): string
    {
        return $this->Translate(match ($status) {
            self::DATA_STATUS_CURRENT           => 'Current',
            self::DATA_STATUS_DELAYED           => 'Delayed',
            self::DATA_STATUS_PARTIALLY_MISSING => 'Partially missing',
            self::DATA_STATUS_NO_MEASUREMENTS   => 'No measurements',
            self::DATA_STATUS_API_ERROR         => 'API retrieval failed',
            default                             => 'Unknown'
        });
    }

    private function dataStatusDescription(int $status): string
    {
        return $this->Translate(match ($status) {
            self::DATA_STATUS_CURRENT           => 'All selected components contain sufficiently recent measurements.',
            self::DATA_STATUS_DELAYED           => 'At least one selected component contains an outdated measurement.',
            self::DATA_STATUS_PARTIALLY_MISSING => 'At least one selected component currently has no valid measurement.',
            self::DATA_STATUS_NO_MEASUREMENTS   => 'No valid measurements are currently available for the selected components.',
            self::DATA_STATUS_API_ERROR         => 'At least one selected component could not be retrieved from the API.',
            default                             => 'No measurement status is available yet.'
        });
    }

    private function dataStatusCssClass(int $status): string
    {
        return match ($status) {
            self::DATA_STATUS_CURRENT           => 'current',
            self::DATA_STATUS_DELAYED           => 'delayed',
            self::DATA_STATUS_PARTIALLY_MISSING => 'missing',
            self::DATA_STATUS_NO_MEASUREMENTS   => 'missing',
            self::DATA_STATUS_API_ERROR         => 'error',
            default                             => 'unknown'
        };
    }

    private function componentStateCaption(string $status): string
    {
        return $this->Translate(match ($status) {
            'current' => 'Current',
            'delayed' => 'Delayed',
            'missing' => 'Missing',
            'error'   => 'API error',
            default   => 'Unknown'
        });
    }

    private function componentPeriodCaption(string $period): string
    {
        return $this->Translate(match (strtolower($period)) {
            '1h'  => 'Hourly values',
            '8h'  => '8-hour values',
            '24h', '1d' => 'Daily values',
            '1m'  => 'Monthly values',
            '12m' => '12-month values',
            '1y'  => 'Annual values',
            default => strtoupper($period)
        });
    }

    private function periodSortValue(string $period): int
    {
        return match (strtolower($period)) {
            '1h'  => 10,
            '8h'  => 20,
            '24h', '1d' => 30,
            '1m'  => 40,
            '12m' => 50,
            '1y'  => 60,
            default => 100
        };
    }

    private function stationInformationCss(): string
    {
        return <<<'CSS'
:root{color-scheme:light dark;--lmnb-text:#17212b;--lmnb-muted:#64717d;--lmnb-border:rgba(23,33,43,.16);--lmnb-surface:rgba(255,255,255,.64);--lmnb-surface-strong:rgba(255,255,255,.82);--lmnb-accent:#1976d2;--lmnb-active:#198754;--lmnb-active-bg:rgba(25,135,84,.14);--lmnb-archive:#6c757d;--lmnb-archive-bg:rgba(108,117,125,.14);--lmnb-current:#198754;--lmnb-current-bg:rgba(25,135,84,.14);--lmnb-delayed:#b26a00;--lmnb-delayed-bg:rgba(255,170,0,.17);--lmnb-missing:#b45309;--lmnb-missing-bg:rgba(245,158,11,.17);--lmnb-error:#c62828;--lmnb-error-bg:rgba(198,40,40,.14);--lmnb-unknown:#66717c;--lmnb-unknown-bg:rgba(102,113,124,.14)}
*{box-sizing:border-box}html,body{margin:0;padding:0;background:transparent;color:var(--lmnb-text);font-family:system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif}.lmnb-station-info{padding:12px;display:grid;gap:14px}.lmnb-info-hero{display:flex;justify-content:space-between;align-items:flex-start;gap:18px;padding:4px 2px}.lmnb-info-eyebrow{display:block;color:var(--lmnb-muted);font-size:.75rem;font-weight:750;letter-spacing:.08em;text-transform:uppercase}.lmnb-info-title h1{margin:.18rem 0 0;font-size:clamp(1.25rem,2.6vw,1.8rem);line-height:1.15}.lmnb-info-title p{margin:.4rem 0 0;color:var(--lmnb-muted)}.lmnb-info-statuses{display:flex;flex-wrap:wrap;justify-content:flex-end;gap:7px}.lmnb-status-badge{display:inline-flex;align-items:center;justify-content:center;border:1px solid currentColor;border-radius:999px;padding:4px 9px;font-size:.74rem;font-weight:750;line-height:1.1;white-space:nowrap}.lmnb-status-badge.active{color:var(--lmnb-active);background:var(--lmnb-active-bg)}.lmnb-status-badge.archived{color:var(--lmnb-archive);background:var(--lmnb-archive-bg)}.lmnb-status-badge.current{color:var(--lmnb-current);background:var(--lmnb-current-bg)}.lmnb-status-badge.delayed{color:var(--lmnb-delayed);background:var(--lmnb-delayed-bg)}.lmnb-status-badge.missing{color:var(--lmnb-missing);background:var(--lmnb-missing-bg)}.lmnb-status-badge.error{color:var(--lmnb-error);background:var(--lmnb-error-bg)}.lmnb-status-badge.unknown{color:var(--lmnb-unknown);background:var(--lmnb-unknown-bg)}.lmnb-info-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.lmnb-info-card{border:1px solid var(--lmnb-border);border-radius:13px;background:var(--lmnb-surface);padding:14px;box-shadow:0 1px 3px rgba(0,0,0,.05)}.lmnb-info-card h1,.lmnb-info-card h2{margin:0}.lmnb-info-card h2{font-size:1rem}.lmnb-card-heading{display:flex;justify-content:space-between;align-items:flex-start;gap:12px}.lmnb-card-heading p{margin:.3rem 0 0;color:var(--lmnb-muted);font-size:.84rem}.lmnb-info-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px 16px;margin:13px 0 0}.lmnb-info-list div{min-width:0}.lmnb-info-list dt{color:var(--lmnb-muted);font-size:.74rem;font-weight:650}.lmnb-info-list dd{margin:.2rem 0 0;font-weight:650;overflow-wrap:anywhere}.lmnb-status-description{margin:.8rem 0 0;color:var(--lmnb-muted);font-size:.88rem;line-height:1.4}.lmnb-components-section,.lmnb-monitoring-section{display:grid;gap:13px}.lmnb-period-summary{text-align:right;color:var(--lmnb-muted);font-size:.72rem}.lmnb-period-summary span,.lmnb-period-summary strong{display:block}.lmnb-period-summary strong{margin-top:.2rem;color:var(--lmnb-text);font-size:.8rem}.lmnb-component-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:9px}.lmnb-component-card,.lmnb-monitor-card{border:1px solid var(--lmnb-border);border-radius:10px;background:var(--lmnb-surface-strong);padding:10px;min-width:0}.lmnb-component-head,.lmnb-monitor-head{display:flex;justify-content:space-between;align-items:flex-start;gap:8px}.lmnb-component-head strong,.lmnb-monitor-head strong{display:block;font-size:.87rem;line-height:1.2}.lmnb-component-head small,.lmnb-monitor-head small{display:block;margin-top:.22rem;color:var(--lmnb-muted);font-size:.68rem;font-weight:750;letter-spacing:.05em}.lmnb-component-unit{color:var(--lmnb-muted);font-size:.72rem;white-space:nowrap}.lmnb-period-list{display:flex;flex-wrap:wrap;gap:5px;margin-top:9px}.lmnb-period-badge{border-radius:6px;background:rgba(25,118,210,.12);color:var(--lmnb-accent);padding:3px 6px;font-size:.68rem;font-weight:700}.lmnb-monitoring-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(205px,1fr));gap:9px}.lmnb-monitor-value{margin-top:11px;font-size:1.18rem;font-weight:780}.lmnb-monitor-time{margin-top:4px;color:var(--lmnb-muted);font-size:.72rem}.lmnb-info-message,.lmnb-info-empty p{margin:.2rem 0;color:var(--lmnb-muted)}.lmnb-info-empty{min-height:120px;display:flex;flex-direction:column;justify-content:center;align-items:center;text-align:center}
@media(prefers-color-scheme:dark){:root{--lmnb-text:#edf2f7;--lmnb-muted:#a9b4bf;--lmnb-border:rgba(237,242,247,.16);--lmnb-surface:rgba(20,27,34,.62);--lmnb-surface-strong:rgba(20,27,34,.82);--lmnb-accent:#74b9ff;--lmnb-active:#69d39b;--lmnb-archive:#adb5bd;--lmnb-current:#69d39b;--lmnb-delayed:#ffc56b;--lmnb-missing:#ffc56b;--lmnb-error:#ff8a8a;--lmnb-unknown:#b4bdc6}}
@media(max-width:720px){.lmnb-info-hero,.lmnb-card-heading{flex-direction:column}.lmnb-info-statuses{justify-content:flex-start}.lmnb-info-grid{grid-template-columns:1fr}.lmnb-info-list{grid-template-columns:1fr}.lmnb-period-summary{text-align:left}.lmnb-component-grid,.lmnb-monitoring-grid{grid-template-columns:1fr}}
CSS;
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

    /** @return array<string, array{status: string, timestamp: int}> */
    private function readComponentMeasurementStates(): array
    {
        try {
            $states = json_decode(
                $this->ReadAttributeString('ComponentMeasurementStates'),
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (JsonException) {
            return [];
        }

        if (!is_array($states) || array_is_list($states)) {
            return [];
        }

        $result = [];
        foreach ($states as $core => $state) {
            if (!is_string($core) || !$this->isValidCode($core) || !is_array($state)) {
                continue;
            }

            $status = $state['status'] ?? null;
            if (!is_string($status) || !in_array($status, ['valid', 'missing', 'api_error'], true)) {
                continue;
            }

            $result[$core] = [
                'status'    => $status,
                'timestamp' => $this->stateTimestamp($state)
            ];
        }

        return $result;
    }

    /**
     * @param array<string, array{status: string, timestamp: int}> $states
     */
    private function writeComponentMeasurementStates(array $states): void
    {
        $this->WriteAttributeString(
            'ComponentMeasurementStates',
            $this->encodeJson($states, '{}')
        );
    }

    private function stateTimestamp(mixed $state): int
    {
        if (!is_array($state)) {
            return 0;
        }

        $timestamp = $state['timestamp'] ?? null;

        return is_int($timestamp) && $timestamp > 0 ? $timestamp : 0;
    }

    /**
     * @param array<string, array<string, mixed>>                       $selectedComponents
     * @param array<string, array{status: string, timestamp: int}>|null $states
     */
    private function evaluateMeasurementStatus(array $selectedComponents, ?array $states = null): void
    {
        if ($selectedComponents === []) {
            $this->setMeasurementStatusUnknown();
            return;
        }

        $states ??= $this->readComponentMeasurementStates();
        if ($states === []) {
            $this->setMeasurementStatusUnknown();
            return;
        }

        $missingCores = [];
        $apiErrorCores = [];
        $staleCores = [];
        $timestamps = [];
        $validCount = 0;
        $now = time();
        $staleAfterMinutes = max(1, min(10080, $this->ReadPropertyInteger('StaleAfterMinutes')));

        foreach (array_keys($selectedComponents) as $core) {
            $state = $states[$core] ?? null;
            if (!is_array($state)) {
                $missingCores[] = $core;
                continue;
            }

            $timestamp = $this->stateTimestamp($state);
            if ($timestamp > 0) {
                $timestamps[] = $timestamp;
            }

            $stateStatus = $state['status'] ?? null;
            if ($stateStatus === 'api_error') {
                $apiErrorCores[] = $core;
                continue;
            }

            if ($stateStatus !== 'valid' || $timestamp <= 0) {
                $missingCores[] = $core;
                continue;
            }

            $validCount++;
            $ageMinutes = max(0, intdiv(max(0, $now - $timestamp), 60));
            if ($ageMinutes > $staleAfterMinutes) {
                $staleCores[] = $core;
            }
        }

        $maximumAge = -1;
        if ($timestamps !== []) {
            $oldestTimestamp = min($timestamps);
            $maximumAge = max(0, intdiv(max(0, $now - $oldestTimestamp), 60));
            $this->setLastMeasurement(max($timestamps));
        } else {
            $this->setLastMeasurement(0);
        }

        if ($apiErrorCores !== []) {
            $dataStatus = self::DATA_STATUS_API_ERROR;
        } elseif ($validCount === 0) {
            $dataStatus = self::DATA_STATUS_NO_MEASUREMENTS;
        } elseif ($missingCores !== []) {
            $dataStatus = self::DATA_STATUS_PARTIALLY_MISSING;
        } elseif ($staleCores !== []) {
            $dataStatus = self::DATA_STATUS_DELAYED;
        } else {
            $dataStatus = self::DATA_STATUS_CURRENT;
        }

        $fault = in_array(
            $dataStatus,
            [
                self::DATA_STATUS_DELAYED,
                self::DATA_STATUS_PARTIALLY_MISSING,
                self::DATA_STATUS_NO_MEASUREMENTS,
                self::DATA_STATUS_API_ERROR
            ],
            true
        );

        $affectedCores = array_values(array_unique(array_merge($missingCores, $apiErrorCores)));
        $missingComponents = $this->componentCaptionList($affectedCores, $selectedComponents);

        $this->setMeasurementStatusValues(
            $dataStatus,
            $dataStatus === self::DATA_STATUS_CURRENT,
            $fault,
            $maximumAge,
            $missingComponents
        );
    }

    /**
     * @param list<string>                            $cores
     * @param array<string, array<string, mixed>>      $components
     */
    private function componentCaptionList(array $cores, array $components): string
    {
        $captions = [];

        foreach ($cores as $core) {
            $definition = $components[$core] ?? [];
            $caption = $this->stringValue($definition['caption'] ?? null, strtoupper($core));
            $captions[] = $this->Translate($caption);
        }

        return implode(', ', $captions);
    }

    private function markDataRetrievalFailure(bool $sendNotifications = true): void
    {
        $station = $this->readCachedStation();
        if ($station === []) {
            $this->setMeasurementStatusValues(
                self::DATA_STATUS_API_ERROR,
                false,
                true,
                -1,
                ''
            );
            $this->evaluateWarnings($sendNotifications);
            return;
        }

        $selectedComponents = $this->resolveSelectedComponents(
            $this->buildAvailableComponents($station, $this->readCachedComponentDefinitions())
        );
        if ($selectedComponents === []) {
            $this->setMeasurementStatusValues(
                self::DATA_STATUS_API_ERROR,
                false,
                true,
                -1,
                ''
            );
            $this->evaluateWarnings($sendNotifications);
            return;
        }

        $previousStates = $this->readComponentMeasurementStates();
        $states = [];
        foreach (array_keys($selectedComponents) as $core) {
            $states[$core] = [
                'status'    => 'api_error',
                'timestamp' => $this->stateTimestamp($previousStates[$core] ?? null)
            ];
        }

        $this->writeComponentMeasurementStates($states);
        $this->evaluateMeasurementStatus($selectedComponents, $states);
        $this->evaluateWarnings($sendNotifications);
    }

    private function setMeasurementStatusUnknown(): void
    {
        $this->setMeasurementStatusValues(
            self::DATA_STATUS_UNKNOWN,
            false,
            false,
            -1,
            ''
        );
    }

    private function setMeasurementStatusValues(
        int $dataStatus,
        bool $dataCurrent,
        bool $measurementFault,
        int $maximumAge,
        string $missingComponents
    ): void
    {
        if ($this->variableExists('DataStatus')) {
            $this->SetValue('DataStatus', $dataStatus);
        }
        if ($this->variableExists('DataCurrent')) {
            $this->SetValue('DataCurrent', $dataCurrent);
        }
        if ($this->variableExists('MeasurementFault')) {
            $this->SetValue('MeasurementFault', $measurementFault);
        }
        if ($this->variableExists('LastMeasurementAge')) {
            $this->SetValue('LastMeasurementAge', $maximumAge);
        }
        if ($this->variableExists('MissingComponents')) {
            $this->SetValue('MissingComponents', $missingComponents);
        }

        $this->refreshStationInformationHtml();
    }

    private function setStationActive(bool $active): void
    {
        if ($this->variableExists('StationActive')) {
            $this->SetValue('StationActive', $active);
        }

        $this->refreshStationInformationHtml();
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

        $this->refreshStationInformationHtml();
    }

    private function variableExists(string $ident): bool
    {
        return @IPS_GetObjectIDByIdent($ident, $this->InstanceID) !== false;
    }

    private function scheduleInitialization(): void
    {
        if (IPS_GetKernelRunlevel() !== KR_READY || !$this->hasParent()) {
            return;
        }

        $staggerMilliseconds = ($this->InstanceID % 10) * 200;
        $this->SetTimerInterval(
            self::TIMER_PARENT_CONNECTION,
            self::PARENT_CONNECTION_DELAY_MS + $staggerMilliseconds
        );
    }

    private function setConfiguredTimer(): void
    {
        $intervalMinutes = max(0, min(1440, $this->ReadPropertyInteger('UpdateInterval')));
        $this->SetTimerInterval(self::TIMER_UPDATE, $intervalMinutes * 60_000);
    }

    private function setFreshnessTimer(): void
    {
        $station = $this->readCachedStation();
        $stationActive = ($station['active'] ?? false) === true;
        $this->SetTimerInterval(
            self::TIMER_FRESHNESS,
            $stationActive ? self::FRESHNESS_TIMER_INTERVAL_MS : 0
        );
    }

    private function setHistoryTimer(): void
    {
        if (!$this->ReadPropertyBoolean('HistoryEnabled')) {
            $this->SetTimerInterval(self::TIMER_HISTORY, 0);
            return;
        }

        $intervalMinutes = max(0, min(10080, $this->ReadPropertyInteger('HistoryUpdateInterval')));
        $this->SetTimerInterval(self::TIMER_HISTORY, $intervalMinutes * 60_000);
    }

    private function hasParent(): bool
    {
        $parentID = $this->getParentID();

        return $parentID > 0 && IPS_InstanceExists($parentID);
    }

    private function isParentReadyForRequests(): bool
    {
        if (IPS_GetKernelRunlevel() !== KR_READY || !$this->hasParent() || !$this->HasActiveParent()) {
            return false;
        }

        $parentID = $this->getParentID();
        $parent = $parentID > 0 ? @IPS_GetInstance($parentID) : false;

        if (!is_array($parent)) {
            return false;
        }

        $parentModuleID = $parent['ModuleInfo']['ModuleID'] ?? null;

        return ($parent['InstanceStatus'] ?? 0) === IS_ACTIVE
            && is_string($parentModuleID)
            && strcasecmp($parentModuleID, self::API_MODULE_ID) === 0;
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

    private function synchronizeHistoryPresetSelection(): void
    {
        $configuredPreset = $this->configuredHistoryPresetKey();
        $lastConfiguredPreset = $this->ReadAttributeString('LastConfiguredHistoryPreset');
        $selectedPreset = $this->ReadAttributeString('SelectedHistoryPreset');

        if ($lastConfiguredPreset !== $configuredPreset || !isset(self::HISTORY_PRESETS[$selectedPreset])) {
            $this->WriteAttributeString('SelectedHistoryPreset', $configuredPreset);
        }

        if ($lastConfiguredPreset !== $configuredPreset) {
            $this->WriteAttributeString('LastConfiguredHistoryPreset', $configuredPreset);
        }
    }

    private function configuredHistoryPresetKey(): string
    {
        $preset = $this->ReadPropertyString('HistoryPreset');

        return isset(self::HISTORY_PRESETS[$preset]) && $preset !== self::HISTORY_CUSTOM_PRESET
            ? $preset
            : 'lastweek';
    }

    private function selectedHistoryPresetKey(): string
    {
        $preset = $this->ReadAttributeString('SelectedHistoryPreset');

        return isset(self::HISTORY_PRESETS[$preset]) ? $preset : $this->configuredHistoryPresetKey();
    }

    /**
     * @return array{period: string, timespan: string, caption: string, buttonCaption: string}
     */
    private function historyPreset(?string $presetKey = null): array
    {
        $presetKey ??= $this->selectedHistoryPresetKey();
        $preset = self::HISTORY_PRESETS[$presetKey] ?? self::HISTORY_PRESETS['lastweek'];

        if ($presetKey === self::HISTORY_CUSTOM_PRESET) {
            $preset['period'] = $this->customHistorySelection()['period'];
        }

        return $preset;
    }

    /**
     * @param array{period: string, timespan: string, caption: string, buttonCaption: string} $preset
     *
     * @return array<string, mixed>
     */
    private function historyRequestParameters(string $presetKey, array $preset): array
    {
        if ($presetKey !== self::HISTORY_CUSTOM_PRESET) {
            return [
                'period'   => $preset['period'],
                'timespan' => $preset['timespan']
            ];
        }

        $selection = $this->customHistorySelection();
        $this->validateCustomHistoryRange($selection);

        return [
            'period'   => $selection['period'],
            'timespan' => 'custom',
            'start'    => [
                'date' => $this->apiHistoryDate($selection['startDate']),
                'hour' => sprintf('%02d', $selection['startHour'])
            ],
            'end'      => [
                'date' => $this->apiHistoryDate($selection['endDate']),
                'hour' => sprintf('%02d', $selection['endHour'])
            ]
        ];
    }

    /**
     * @return array{startDate: string, startHour: int, endDate: string, endHour: int, period: string}
     */
    private function customHistorySelection(): array
    {
        $timezone = new DateTimeZone(self::HISTORY_TIMEZONE);
        $now = new DateTimeImmutable('now', $timezone);
        $end = $now->setTime((int) $now->format('G'), 0);
        $start = $end->modify('-7 days');

        $startDate = $this->ReadAttributeString('HistoryCustomStartDate');
        $endDate = $this->ReadAttributeString('HistoryCustomEndDate');
        $startHour = $this->ReadAttributeInteger('HistoryCustomStartHour');
        $endHour = $this->ReadAttributeInteger('HistoryCustomEndHour');
        $period = $this->ReadAttributeString('HistoryCustomPeriod');

        if (!$this->isIsoHistoryDate($startDate)) {
            $startDate = $start->format('Y-m-d');
        }
        if (!$this->isIsoHistoryDate($endDate)) {
            $endDate = $end->format('Y-m-d');
        }
        if ($startHour < 0 || $startHour > 23) {
            $startHour = (int) $start->format('G');
        }
        if ($endHour < 0 || $endHour > 23) {
            $endHour = (int) $end->format('G');
        }
        if (!in_array($period, ['1h', '24h', '1m', '1y'], true)) {
            $period = '1h';
        }

        return [
            'startDate' => $startDate,
            'startHour' => $startHour,
            'endDate'   => $endDate,
            'endHour'   => $endHour,
            'period'    => $period
        ];
    }

    private function ensureCustomHistorySelectionStored(): void
    {
        $this->writeCustomHistorySelection($this->customHistorySelection());
    }

    /**
     * @param array{startDate: string, startHour: int, endDate: string, endHour: int, period: string} $selection
     */
    private function writeCustomHistorySelection(array $selection): void
    {
        $this->WriteAttributeString('HistoryCustomStartDate', $selection['startDate']);
        $this->WriteAttributeInteger('HistoryCustomStartHour', $selection['startHour']);
        $this->WriteAttributeString('HistoryCustomEndDate', $selection['endDate']);
        $this->WriteAttributeInteger('HistoryCustomEndHour', $selection['endHour']);
        $this->WriteAttributeString('HistoryCustomPeriod', $selection['period']);
    }

    /**
     * @return array{startDate: string, startHour: int, endDate: string, endHour: int, period: string}
     */
    private function decodeCustomHistorySelection(mixed $value): array
    {
        if (!is_string($value) || trim($value) === '') {
            throw new InvalidArgumentException($this->Translate('The custom history selection is invalid.'));
        }

        try {
            $decoded = json_decode($value, true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new InvalidArgumentException($this->Translate('The custom history selection is invalid.'), 0, $exception);
        }

        if (!is_array($decoded) || array_is_list($decoded)) {
            throw new InvalidArgumentException($this->Translate('The custom history selection is invalid.'));
        }

        $selection = [
            'startDate' => is_string($decoded['startDate'] ?? null) ? trim($decoded['startDate']) : '',
            'startHour' => is_int($decoded['startHour'] ?? null) ? $decoded['startHour'] : -1,
            'endDate'   => is_string($decoded['endDate'] ?? null) ? trim($decoded['endDate']) : '',
            'endHour'   => is_int($decoded['endHour'] ?? null) ? $decoded['endHour'] : -1,
            'period'    => is_string($decoded['period'] ?? null) ? trim($decoded['period']) : ''
        ];

        $this->validateCustomHistoryRange($selection);

        return $selection;
    }

    /**
     * @param array{startDate: string, startHour: int, endDate: string, endHour: int, period: string} $selection
     */
    private function validateCustomHistoryRange(array $selection): void
    {
        if (
            !$this->isIsoHistoryDate($selection['startDate'])
            || !$this->isIsoHistoryDate($selection['endDate'])
            || $selection['startHour'] < 0
            || $selection['startHour'] > 23
            || $selection['endHour'] < 0
            || $selection['endHour'] > 23
            || !in_array($selection['period'], ['1h', '24h', '1m', '1y'], true)
        ) {
            throw new InvalidArgumentException($this->Translate('The custom history selection is invalid.'));
        }

        $start = $this->customHistoryDateTime($selection['startDate'], $selection['startHour']);
        $end = $this->customHistoryDateTime($selection['endDate'], $selection['endHour']);

        if ($start > $end) {
            throw new InvalidArgumentException($this->Translate('The start of the custom period must not be after its end.'));
        }

        $spanDays = (int) floor(($end->getTimestamp() - $start->getTimestamp()) / 86400);
        if ($selection['period'] === '1h' && $spanDays > self::HISTORY_CUSTOM_MAX_HOURLY_DAYS) {
            throw new InvalidArgumentException(sprintf(
                $this->Translate('Hourly values can be loaded for a maximum of %d days per request.'),
                self::HISTORY_CUSTOM_MAX_HOURLY_DAYS
            ));
        }
    }

    private function isIsoHistoryDate(string $value): bool
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return false;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone(self::HISTORY_TIMEZONE));
        $errors = DateTimeImmutable::getLastErrors();

        return $date instanceof DateTimeImmutable
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            && $date->format('Y-m-d') === $value;
    }

    private function customHistoryDateTime(string $date, int $hour): DateTimeImmutable
    {
        $dateTime = DateTimeImmutable::createFromFormat(
            '!Y-m-d H',
            sprintf('%s %02d', $date, $hour),
            new DateTimeZone(self::HISTORY_TIMEZONE)
        );

        if (!$dateTime instanceof DateTimeImmutable) {
            throw new InvalidArgumentException($this->Translate('The custom history selection is invalid.'));
        }

        return $dateTime;
    }

    private function apiHistoryDate(string $isoDate): string
    {
        return $this->customHistoryDateTime($isoDate, 0)->format('d.m.Y');
    }

    /**
     * @param array<string, mixed>|list<array<string, mixed>> $data
     *
     * @return list<array<string, mixed>>
     */
    private function normalizeHistoryRows(array $data): array
    {
        $rows = [];
        $this->collectHistoryRows($data, $rows);

        return $rows;
    }

    /**
     * @param array<string, mixed>|list<array<string, mixed>> $value
     * @param list<array<string, mixed>>                      $rows
     */
    private function collectHistoryRows(array $value, array &$rows): void
    {
        if (!array_is_list($value)) {
            if (isset($value['datetime'], $value['core'], $value['period'])) {
                $rows[] = $value;
                return;
            }

            foreach (['data', 'items', 'results'] as $key) {
                if (isset($value[$key]) && is_array($value[$key])) {
                    $this->collectHistoryRows($value[$key], $rows);
                }
            }
            return;
        }

        foreach ($value as $entry) {
            if (is_array($entry)) {
                $this->collectHistoryRows($entry, $rows);
            }
        }
    }

    /**
     * @param list<array<string, mixed>>                  $rows
     * @param array<string, array<string, mixed>>         $components
     *
     * @return array<string, list<array{timestamp: int, value: float}>>
     */
    private function buildHistorySeries(array $rows, array $components, string $period): array
    {
        $series = [];

        foreach ($components as $core => $_definition) {
            $series[$core] = [];
        }

        /** @var array<string, array<int, float>> $valuesByCore */
        $valuesByCore = [];

        foreach ($rows as $row) {
            $core = $row['core'] ?? null;
            if (!is_string($core) || !isset($components[$core]) || ($row['period'] ?? null) !== $period) {
                continue;
            }

            $value = $row['value'] ?? null;
            $dateTime = $row['datetime'] ?? null;

            if ((!is_int($value) && !is_float($value)) || !is_string($dateTime) || $dateTime === '') {
                continue;
            }

            try {
                $timestamp = (new DateTimeImmutable($dateTime))->getTimestamp();
            } catch (Exception) {
                continue;
            }

            $valuesByCore[$core][$timestamp] = (float) $value;
        }

        foreach ($series as $core => $_values) {
            $values = $valuesByCore[$core] ?? [];
            ksort($values, SORT_NUMERIC);

            foreach ($values as $timestamp => $value) {
                $series[$core][] = [
                    'timestamp' => (int) $timestamp,
                    'value'     => $value
                ];
            }
        }

        return $series;
    }

    /**
     * @param array<string, mixed>                                  $station
     * @param array<string, array<string, mixed>>                    $components
     * @param array<string, list<array{timestamp: int, value: float}>> $series
     * @param array{period: string, timespan: string, caption: string, buttonCaption: string} $preset
     */
    private function buildHistoryHtml(
        array $station,
        array $components,
        array $series,
        array $preset,
        string $presetKey
    ): string
    {
        return '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<style>' . $this->historyCss() . '</style></head><body>'
            . $this->buildHistoryContent($station, $components, $series, $preset, $presetKey, false)
            . '</body></html>';
    }

    /**
     * @param array<string, mixed>                                  $station
     * @param array<string, array<string, mixed>>                    $components
     * @param array<string, list<array{timestamp: int, value: float}>> $series
     * @param array{period: string, timespan: string, caption: string, buttonCaption: string} $preset
     */
    private function buildHistoryContent(
        array $station,
        array $components,
        array $series,
        array $preset,
        string $presetKey,
        bool $interactive,
        string $notice = ''
    ): string {
        $stationName = $this->stringValue($station['name'] ?? null, $this->ReadPropertyString('StationCode'));
        $cards = [];

        foreach ($components as $core => $definition) {
            $points = $series[$core] ?? [];
            $cards[] = $this->buildHistoryCard($core, $definition, $points, $preset['period']);
        }

        if ($cards === []) {
            $cards[] = '<article class="lmnb-history-card lmnb-history-empty"><strong>'
                . $this->escapeHtml($this->Translate('No measuring components have been selected for the history.'))
                . '</strong></article>';
        }

        $noticeHtml = $notice !== ''
            ? '<div class="lmnb-history-notice" role="status">' . $this->escapeHtml($notice) . '</div>'
            : '';

        return '<main id="lmnb-history-root" class="lmnb-history">'
            . '<header class="lmnb-history-header"><div><h1>'
            . $this->escapeHtml($this->Translate('Historical measurement trends'))
            . '</h1><p>' . $this->escapeHtml($stationName) . '</p></div>'
            . $this->buildHistoryPeriodSelector($preset, $presetKey, $interactive)
            . '</header>'
            . $noticeHtml
            . '<section class="lmnb-history-grid">' . implode('', $cards) . '</section>'
            . '</main>';
    }

    /**
     * @param array{period: string, timespan: string, caption: string, buttonCaption: string} $preset
     */
    private function buildHistoryPeriodSelector(array $preset, string $presetKey, bool $interactive): string
    {
        $summary = $this->historySelectionSummary($preset, $presetKey);

        if (!$interactive) {
            return '<div class="lmnb-history-period">'
                . $this->escapeHtml($this->historyPresetCaption($preset, $presetKey))
                . '<small>' . $this->escapeHtml($summary) . '</small></div>';
        }

        $buttons = [];
        $options = [];

        foreach (self::HISTORY_PRESETS as $key => $definition) {
            $active = $key === $presetKey;
            $caption = $this->Translate($definition['buttonCaption']);
            $fullCaption = $this->Translate($definition['caption']);

            $buttons[] = '<button type="button" class="lmnb-history-period-button' . ($active ? ' active' : '')
                . '" data-preset="' . $this->escapeHtml($key)
                . '" aria-pressed="' . ($active ? 'true' : 'false')
                . '" title="' . $this->escapeHtml($fullCaption)
                . '" onclick="lmnbSelectHistoryPreset(\'' . $this->escapeHtml($key) . '\')">'
                . $this->escapeHtml($caption) . '</button>';

            $options[] = '<option value="' . $this->escapeHtml($key) . '"' . ($active ? ' selected' : '') . '>'
                . $this->escapeHtml($fullCaption) . '</option>';
        }

        $customForm = $presetKey === self::HISTORY_CUSTOM_PRESET
            ? $this->buildCustomHistoryRangeForm()
            : '';

        return '<div class="lmnb-history-period lmnb-history-period-interactive">'
            . '<div class="lmnb-history-period-buttons" role="group" aria-label="'
            . $this->escapeHtml($this->Translate('Select displayed period')) . '">' . implode('', $buttons) . '</div>'
            . '<select class="lmnb-history-period-select" aria-label="'
            . $this->escapeHtml($this->Translate('Select displayed period'))
            . '" onchange="lmnbSelectHistoryPreset(this.value)">' . implode('', $options) . '</select>'
            . '<small>' . $this->escapeHtml($summary) . '</small>'
            . '<span class="lmnb-history-loading" aria-live="polite">'
            . $this->escapeHtml($this->Translate('Loading historical values...')) . '</span>'
            . $customForm . '</div>';
    }

    /**
     * @param array{period: string, timespan: string, caption: string, buttonCaption: string} $preset
     */
    private function historyPresetCaption(array $preset, string $presetKey): string
    {
        return $this->Translate($presetKey === self::HISTORY_CUSTOM_PRESET ? 'Custom period' : $preset['caption']);
    }

    /**
     * @param array{period: string, timespan: string, caption: string, buttonCaption: string} $preset
     */
    private function historySelectionSummary(array $preset, string $presetKey): string
    {
        $periodCaption = $this->Translate($this->historyPeriodCaption($preset['period']));
        if ($presetKey !== self::HISTORY_CUSTOM_PRESET) {
            return $periodCaption;
        }

        $selection = $this->customHistorySelection();
        $range = $this->formatCustomHistorySelection($selection);

        return $periodCaption . ' · ' . $range;
    }

    /**
     * @param array{startDate: string, startHour: int, endDate: string, endHour: int, period: string} $selection
     */
    private function formatCustomHistorySelection(array $selection): string
    {
        $start = $this->customHistoryDateTime($selection['startDate'], $selection['startHour']);
        $end = $this->customHistoryDateTime($selection['endDate'], $selection['endHour']);

        return $selection['period'] === '1h'
            ? $start->format('d.m.Y H:00') . ' – ' . $end->format('d.m.Y H:00')
            : $start->format('d.m.Y') . ' – ' . $end->format('d.m.Y');
    }

    private function buildCustomHistoryRangeForm(): string
    {
        $selection = $this->customHistorySelection();
        $hourOptions = [];
        for ($hour = 0; $hour <= 23; $hour++) {
            $hourOptions[$hour] = sprintf('%02d:00', $hour);
        }

        $startHourOptions = [];
        $endHourOptions = [];
        foreach ($hourOptions as $hour => $caption) {
            $startHourOptions[] = '<option value="' . $hour . '"'
                . ($hour === $selection['startHour'] ? ' selected' : '') . '>' . $caption . '</option>';
            $endHourOptions[] = '<option value="' . $hour . '"'
                . ($hour === $selection['endHour'] ? ' selected' : '') . '>' . $caption . '</option>';
        }

        $periodOptions = [];
        foreach (['1h', '24h', '1m', '1y'] as $period) {
            $periodOptions[] = '<option value="' . $period . '"'
                . ($period === $selection['period'] ? ' selected' : '') . '>'
                . $this->escapeHtml($this->Translate($this->historyPeriodCaption($period))) . '</option>';
        }

        return '<form class="lmnb-history-custom" onsubmit="lmnbApplyCustomHistoryRange(event)">'
            . '<label><span>' . $this->escapeHtml($this->Translate('From')) . '</span>'
            . '<div class="lmnb-history-custom-date"><input id="lmnb-history-custom-start-date" type="date" value="'
            . $this->escapeHtml($selection['startDate']) . '" required>'
            . '<select id="lmnb-history-custom-start-hour" aria-label="'
            . $this->escapeHtml($this->Translate('Start hour')) . '">' . implode('', $startHourOptions) . '</select></div></label>'
            . '<label><span>' . $this->escapeHtml($this->Translate('To')) . '</span>'
            . '<div class="lmnb-history-custom-date"><input id="lmnb-history-custom-end-date" type="date" value="'
            . $this->escapeHtml($selection['endDate']) . '" required>'
            . '<select id="lmnb-history-custom-end-hour" aria-label="'
            . $this->escapeHtml($this->Translate('End hour')) . '">' . implode('', $endHourOptions) . '</select></div></label>'
            . '<label><span>' . $this->escapeHtml($this->Translate('Aggregation')) . '</span>'
            . '<select id="lmnb-history-custom-period">' . implode('', $periodOptions) . '</select></label>'
            . '<button type="submit" class="lmnb-history-custom-apply">'
            . $this->escapeHtml($this->Translate('Apply period')) . '</button>'
            . '<p class="lmnb-history-custom-hint">'
            . $this->escapeHtml(sprintf(
                $this->Translate('For performance reasons, hourly values are limited to %d days per request.'),
                self::HISTORY_CUSTOM_MAX_HOURLY_DAYS
            )) . '</p></form>';
    }

    private function buildHistoryVisualizationMessage(string $notice = ''): string
    {
        return $this->encodeJson(
            ['html' => $this->buildHistoryVisualizationContent($notice)],
            '{"html":""}'
        );
    }

    private function buildHistoryVisualizationContent(string $notice = ''): string
    {
        $presetKey = $this->selectedHistoryPresetKey();
        $preset = $this->historyPreset($presetKey);
        $station = $this->readCachedStation();

        if (!$this->ReadPropertyBoolean('HistoryEnabled')) {
            return $this->buildHistoryPlaceholderContent(
                $station,
                $preset,
                $presetKey,
                $this->Translate('Historical measurement trends are disabled. Enable them in the instance configuration.'),
                $notice,
                false
            );
        }

        $cache = $this->readHistoryVisualizationCache();
        $cachePreset = $cache['preset'] ?? null;
        $cachedPresetDefinition = $cache['presetDefinition'] ?? null;
        $components = $cache['components'] ?? null;
        $series = $cache['series'] ?? null;

        if (
            !is_string($cachePreset)
            || !isset(self::HISTORY_PRESETS[$cachePreset])
            || !is_array($components)
            || !is_array($series)
        ) {
            return $this->buildHistoryPlaceholderContent(
                $station,
                $preset,
                $presetKey,
                $this->Translate('Historical data has not been loaded yet.'),
                $notice
            );
        }

        $presetKey = $cachePreset;
        if (
            is_array($cachedPresetDefinition)
            && is_string($cachedPresetDefinition['period'] ?? null)
            && is_string($cachedPresetDefinition['timespan'] ?? null)
            && is_string($cachedPresetDefinition['caption'] ?? null)
            && is_string($cachedPresetDefinition['buttonCaption'] ?? null)
        ) {
            $preset = [
                'period'        => $cachedPresetDefinition['period'],
                'timespan'      => $cachedPresetDefinition['timespan'],
                'caption'       => $cachedPresetDefinition['caption'],
                'buttonCaption' => $cachedPresetDefinition['buttonCaption']
            ];
        } else {
            $preset = $this->historyPreset($presetKey);
        }

        return $this->buildHistoryContent($station, $components, $series, $preset, $presetKey, true, $notice);
    }

    /**
     * @param array<string, mixed> $station
     * @param array{period: string, timespan: string, caption: string, buttonCaption: string} $preset
     */
    private function buildHistoryPlaceholderContent(
        array $station,
        array $preset,
        string $presetKey,
        string $message,
        string $notice = '',
        bool $interactive = true
    ): string
    {
        $stationName = $this->stringValue($station['name'] ?? null, $this->ReadPropertyString('StationCode'));
        $noticeHtml = $notice !== ''
            ? '<div class="lmnb-history-notice" role="status">' . $this->escapeHtml($notice) . '</div>'
            : '';

        return '<main id="lmnb-history-root" class="lmnb-history">'
            . '<header class="lmnb-history-header"><div><h1>'
            . $this->escapeHtml($this->Translate('Historical measurement trends'))
            . '</h1><p>' . $this->escapeHtml($stationName) . '</p></div>'
            . $this->buildHistoryPeriodSelector($preset, $presetKey, $interactive)
            . '</header>'
            . $noticeHtml
            . '<section class="lmnb-history-grid"><article class="lmnb-history-card lmnb-history-empty"><strong>'
            . $this->escapeHtml($message)
            . '</strong></article></section></main>';
    }

    /**
     * @param array<string, array<string, mixed>>                    $components
     * @param array<string, list<array{timestamp: int, value: float}>> $series
     */
    private function writeHistoryVisualizationCache(
        string $presetKey,
        array $preset,
        array $components,
        array $series
    ): void
    {
        $this->WriteAttributeString(
            'HistoryVisualizationCache',
            $this->encodeJson(
                [
                    'preset'           => $presetKey,
                    'presetDefinition' => $preset,
                    'components'       => $components,
                    'series'           => $series,
                    'updated'          => time()
                ],
                '{}'
            )
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function readHistoryVisualizationCache(): array
    {
        try {
            $cache = json_decode($this->ReadAttributeString('HistoryVisualizationCache'), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return [];
        }

        return is_array($cache) && !array_is_list($cache) ? $cache : [];
    }

    private function pushHistoryVisualizationUpdate(string $notice = ''): void
    {
        try {
            $this->UpdateVisualizationValue($this->buildHistoryVisualizationMessage($notice));
        } catch (Throwable $exception) {
            $this->SendDebug(__FUNCTION__, sprintf('%s: %s', $exception::class, $exception->getMessage()), 0);
        }
    }

    private function historyVisualizationScript(): string
    {
        return <<<'JAVASCRIPT'
function handleMessage(message) {
    let data = message;

    if (typeof message === 'string') {
        try {
            data = JSON.parse(message);
        } catch (error) {
            return;
        }
    }

    if (!data || typeof data.html !== 'string') {
        return;
    }

    if (window.lmnbHistoryLoadingTimer) {
        clearTimeout(window.lmnbHistoryLoadingTimer);
        window.lmnbHistoryLoadingTimer = null;
    }

    const container = document.getElementById('lmnb-history-container');
    if (container) {
        lmnbInitializeHistoryScroll(container);
        container.innerHTML = data.html;
    }
}

function lmnbInitializeHistoryScroll(container) {
    if (!container || container.dataset.lmnbScrollIsolation === 'true') {
        return;
    }

    container.dataset.lmnbScrollIsolation = 'true';

    const canScroll = (deltaY) => {
        const maxScrollTop = Math.max(container.scrollHeight - container.clientHeight, 0);

        if (deltaY < 0) {
            return container.scrollTop > 0;
        }

        if (deltaY > 0) {
            return container.scrollTop < maxScrollTop - 1;
        }

        return false;
    };

    container.addEventListener('wheel', (event) => {
        let deltaY = event.deltaY;

        if (event.deltaMode === WheelEvent.DOM_DELTA_LINE) {
            deltaY *= 16;
        } else if (event.deltaMode === WheelEvent.DOM_DELTA_PAGE) {
            deltaY *= Math.max(container.clientHeight, 1);
        }

        if (!canScroll(deltaY)) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();
        container.scrollTop += deltaY;
    }, {capture: true, passive: false});

    let lastTouchY = null;

    container.addEventListener('touchstart', (event) => {
        lastTouchY = event.touches.length === 1 ? event.touches[0].clientY : null;
    }, {capture: true, passive: true});

    container.addEventListener('touchmove', (event) => {
        if (lastTouchY === null || event.touches.length !== 1) {
            return;
        }

        const currentTouchY = event.touches[0].clientY;
        const deltaY = lastTouchY - currentTouchY;
        lastTouchY = currentTouchY;

        if (!canScroll(deltaY)) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();
        container.scrollTop += deltaY;
    }, {capture: true, passive: false});

    const resetTouch = () => {
        lastTouchY = null;
    };

    container.addEventListener('touchend', resetTouch, {capture: true, passive: true});
    container.addEventListener('touchcancel', resetTouch, {capture: true, passive: true});
}

function lmnbSetHistoryLoading(loading) {
    const root = document.getElementById('lmnb-history-root');
    if (!root) {
        return null;
    }

    root.classList.toggle('is-loading', loading);
    root.querySelectorAll('button, select, input').forEach((element) => {
        element.disabled = loading;
    });

    if (window.lmnbHistoryLoadingTimer) {
        clearTimeout(window.lmnbHistoryLoadingTimer);
        window.lmnbHistoryLoadingTimer = null;
    }

    if (loading) {
        window.lmnbHistoryLoadingTimer = setTimeout(() => {
            lmnbSetHistoryLoading(false);
        }, 30000);
    }

    return root;
}

function lmnbSelectHistoryPreset(preset) {
    const root = document.getElementById('lmnb-history-root');
    if (!root || root.classList.contains('is-loading')) {
        return;
    }

    lmnbSetHistoryLoading(true);

    try {
        requestAction('SelectHistoryPreset', preset);
    } catch (error) {
        lmnbSetHistoryLoading(false);
    }
}

function lmnbApplyCustomHistoryRange(event) {
    event.preventDefault();

    const root = document.getElementById('lmnb-history-root');
    if (!root || root.classList.contains('is-loading')) {
        return;
    }

    const startDate = document.getElementById('lmnb-history-custom-start-date');
    const startHour = document.getElementById('lmnb-history-custom-start-hour');
    const endDate = document.getElementById('lmnb-history-custom-end-date');
    const endHour = document.getElementById('lmnb-history-custom-end-hour');
    const period = document.getElementById('lmnb-history-custom-period');

    if (!startDate || !startHour || !endDate || !endHour || !period || !startDate.value || !endDate.value) {
        return;
    }

    const payload = {
        startDate: startDate.value,
        startHour: Number.parseInt(startHour.value, 10),
        endDate: endDate.value,
        endHour: Number.parseInt(endHour.value, 10),
        period: period.value
    };

    const start = new Date(`${payload.startDate}T${String(payload.startHour).padStart(2, '0')}:00:00`);
    const end = new Date(`${payload.endDate}T${String(payload.endHour).padStart(2, '0')}:00:00`);
    if (!Number.isFinite(start.getTime()) || !Number.isFinite(end.getTime())) {
        return;
    }

    lmnbSetHistoryLoading(true);

    try {
        requestAction('ApplyCustomHistoryRange', JSON.stringify(payload));
    } catch (error) {
        lmnbSetHistoryLoading(false);
    }
}
JAVASCRIPT;
    }

    /**
     * @param array<string, mixed>                    $definition
     * @param list<array{timestamp: int, value: float}> $points
     */
    private function buildHistoryCard(string $core, array $definition, array $points, string $period): string
    {
        $caption = $this->Translate($this->stringValue($definition['caption'] ?? null, strtoupper($core)));
        $unit = $this->stringValue($definition['unit'] ?? null);
        $digits = max(0, min(6, $this->integerValue($definition['decimalPoints'] ?? null, 2)));

        if ($points === []) {
            return '<article class="lmnb-history-card lmnb-history-empty"><div class="lmnb-history-card-head"><h2>'
                . $this->escapeHtml($caption) . '</h2><span>' . $this->escapeHtml($unit) . '</span></div><p>'
                . $this->escapeHtml($this->Translate('No historical values are available for this component and period.'))
                . '</p></article>';
        }

        $values = array_column($points, 'value');
        $minimum = min($values);
        $maximum = max($values);
        $average = array_sum($values) / count($values);
        $latest = $points[array_key_last($points)]['value'];
        $firstTimestamp = $points[0]['timestamp'];
        $lastTimestamp = $points[array_key_last($points)]['timestamp'];

        return '<article class="lmnb-history-card"><div class="lmnb-history-card-head"><div><h2>'
            . $this->escapeHtml($caption) . '</h2><p>'
            . $this->escapeHtml($this->formatHistoryRange($firstTimestamp, $lastTimestamp, $period))
            . '</p></div><span>' . $this->escapeHtml($unit) . '</span></div>'
            . '<div class="lmnb-history-stats">'
            . $this->historyStat($this->Translate('Latest'), $latest, $digits, $unit)
            . $this->historyStat($this->Translate('Minimum'), $minimum, $digits, $unit)
            . $this->historyStat($this->Translate('Average'), $average, $digits, $unit)
            . $this->historyStat($this->Translate('Maximum'), $maximum, $digits, $unit)
            . '</div>'
            . $this->buildHistorySvg($points, $digits, $period, $unit, $caption)
            . '<footer>' . sprintf(
                $this->escapeHtml($this->Translate('%d valid measuring points')),
                count($points)
            ) . '</footer></article>';
    }

    private function historyStat(string $caption, float $value, int $digits, string $unit): string
    {
        return '<div><span>' . $this->escapeHtml($caption) . '</span><strong>'
            . $this->escapeHtml($this->formatHistoryNumber($value, $digits))
            . ($unit !== '' ? '<small> ' . $this->escapeHtml($unit) . '</small>' : '')
            . '</strong></div>';
    }

    /**
     * @param list<array{timestamp: int, value: float}> $allPoints
     */
    private function buildHistorySvg(array $allPoints, int $digits, string $period, string $unit, string $caption): string
    {
        $points = $this->sampleHistoryPoints($allPoints, self::HISTORY_MAX_POINTS);
        $values = array_column($points, 'value');
        $minimum = min($values);
        $maximum = max($values);

        if (abs($maximum - $minimum) < 0.000001) {
            $padding = max(1.0, abs($maximum) * 0.1);
            $minimum -= $padding;
            $maximum += $padding;
        } else {
            $padding = ($maximum - $minimum) * 0.08;
            $minimum -= $padding;
            $maximum += $padding;
        }

        $width = 800.0;
        $height = 270.0;
        $left = 68.0;
        $right = 20.0;
        $top = 18.0;
        $bottom = 46.0;
        $plotWidth = $width - $left - $right;
        $plotHeight = $height - $top - $bottom;
        $range = $maximum - $minimum;
        $firstTimestamp = $points[0]['timestamp'];
        $lastTimestamp = $points[array_key_last($points)]['timestamp'];
        $timeRange = max(1, $lastTimestamp - $firstTimestamp);

        $polylinePoints = [];
        $coordinates = [];

        foreach ($points as $point) {
            $x = $left + (($point['timestamp'] - $firstTimestamp) / $timeRange) * $plotWidth;
            $y = $top + (($maximum - $point['value']) / $range) * $plotHeight;

            $polylinePoints[] = $this->formatSvgNumber($x) . ',' . $this->formatSvgNumber($y);
            $coordinates[] = ['x' => $x, 'y' => $y];
        }

        $grid = [];
        for ($index = 0; $index <= 4; $index++) {
            $fraction = $index / 4;
            $y = $top + $fraction * $plotHeight;
            $value = $maximum - $fraction * $range;

            $grid[] = '<line class="lmnb-history-gridline" style="stroke:var(--grid) !important;stroke-width:1 !important" x1="' . $this->formatSvgNumber($left)
                . '" y1="' . $this->formatSvgNumber($y)
                . '" x2="' . $this->formatSvgNumber($width - $right)
                . '" y2="' . $this->formatSvgNumber($y)
                . '"/><text class="lmnb-history-axis-label lmnb-history-axis-y" style="fill:var(--muted) !important;font-size:12px !important;text-anchor:end" x="' . $this->formatSvgNumber($left - 9)
                . '" y="' . $this->formatSvgNumber($y + 4)
                . '">' . $this->escapeHtml($this->formatHistoryNumber($value, $digits)) . '</text>';
        }

        $xLabels = [];
        $tickCount = min(5, count($points));
        $used = [];

        for ($index = 0; $index < $tickCount; $index++) {
            $pointIndex = $tickCount === 1
                ? 0
                : (int) round($index * (count($points) - 1) / ($tickCount - 1));

            if (isset($used[$pointIndex])) {
                continue;
            }

            $used[$pointIndex] = true;
            $point = $points[$pointIndex];
            $x = $left + (($point['timestamp'] - $firstTimestamp) / $timeRange) * $plotWidth;

            $anchorClass = $pointIndex === 0
                ? ' start'
                : ($pointIndex === count($points) - 1 ? ' end' : '');

            $xLabels[] = '<line class="lmnb-history-gridline lmnb-history-gridline-vertical" style="stroke:var(--grid) !important;stroke-width:1 !important;opacity:.55" x1="' . $this->formatSvgNumber($x)
                . '" y1="' . $this->formatSvgNumber($top)
                . '" x2="' . $this->formatSvgNumber($x)
                . '" y2="' . $this->formatSvgNumber($height - $bottom)
                . '"/><text class="lmnb-history-axis-label lmnb-history-axis-x' . $anchorClass . '" style="fill:var(--muted) !important;font-size:12px !important;text-anchor:middle" x="' . $this->formatSvgNumber($x)
                . '" y="' . $this->formatSvgNumber($height - 14)
                . '">' . $this->escapeHtml($this->formatHistoryTimestamp($point['timestamp'], $period)) . '</text>';
        }

        $latestCoordinate = $coordinates[array_key_last($coordinates)];
        $aria = sprintf(
            '%s, %s, %d %s',
            $caption,
            $unit,
            count($allPoints),
            $this->Translate('valid measuring points')
        );

        return '<div class="lmnb-history-chart"><svg class="lmnb-history-svg" viewBox="0 0 800 270" preserveAspectRatio="xMidYMid meet" role="img" aria-label="'
            . $this->escapeHtml($aria) . '">'
            . implode('', $grid)
            . implode('', $xLabels)
            . '<polyline class="lmnb-history-series-line" points="' . implode(' ', $polylinePoints)
            . '" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke" style="fill:none !important;stroke:var(--accent) !important;stroke-width:2.6 !important"/>'
            . '<circle class="lmnb-history-latest-point" cx="' . $this->formatSvgNumber($latestCoordinate['x'])
            . '" cy="' . $this->formatSvgNumber($latestCoordinate['y'])
            . '" r="5" style="fill:var(--accent) !important;stroke:var(--surface) !important;stroke-width:3 !important"/>'
            . '</svg></div>';
    }

    private function formatSvgNumber(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }

    /**
     * @param list<array{timestamp: int, value: float}> $points
     *
     * @return list<array{timestamp: int, value: float}>
     */
    private function sampleHistoryPoints(array $points, int $maximum): array
    {
        $count = count($points);
        if ($count <= $maximum || $maximum < 2) {
            return $points;
        }

        $sampled = [];
        $used = [];

        for ($index = 0; $index < $maximum; $index++) {
            $sourceIndex = (int) round($index * ($count - 1) / ($maximum - 1));
            if (isset($used[$sourceIndex])) {
                continue;
            }
            $used[$sourceIndex] = true;
            $sampled[] = $points[$sourceIndex];
        }

        return $sampled;
    }

    private function buildHistoryEmptyHtml(string $message): string
    {
        return '<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<style>' . $this->historyCss() . '</style></head><body><main class="lmnb-history"><article class="lmnb-history-card lmnb-history-empty"><strong>'
            . $this->escapeHtml($message) . '</strong></article></main></body></html>';
    }

    private function historyCss(): string
    {
        return <<<'CSS'
:root{color-scheme:light dark;--text:#18212b;--muted:#5f6b78;--border:rgba(24,33,43,.16);--surface:rgba(255,255,255,.62);--accent:#1976d2;--accent-soft:rgba(25,118,210,.14);--grid:rgba(24,33,43,.12);--notice-bg:rgba(255,170,0,.14);--notice-border:rgba(255,170,0,.38)}
*{box-sizing:border-box}html,body{margin:0;padding:0;background:transparent;color:var(--text);font-family:system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif}.lmnb-history-tile{height:100vh;max-height:100vh;overflow-x:hidden;overflow-y:auto;overscroll-behavior-y:auto;scrollbar-gutter:stable;-webkit-overflow-scrolling:touch}.lmnb-history{position:relative;padding:12px}.lmnb-history-tile>.lmnb-history{padding-top:72px}.lmnb-history-header{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;margin:0 0 14px}.lmnb-history-header h1{font-size:clamp(1.1rem,2.2vw,1.55rem);line-height:1.2;margin:0}.lmnb-history-header p,.lmnb-history-card-head p{margin:.3rem 0 0;color:var(--muted)}.lmnb-history-period{text-align:right;font-weight:700}.lmnb-history-period small{display:block;color:var(--muted);font-weight:500;margin-top:.35rem}.lmnb-history-period-buttons{display:flex;justify-content:flex-end;flex-wrap:wrap;gap:5px}.lmnb-history-period-button{appearance:none;border:1px solid var(--border);border-radius:8px;padding:6px 9px;background:var(--surface);color:var(--text);font:inherit;font-size:.78rem;font-weight:650;line-height:1;cursor:pointer;transition:background .15s,border-color .15s,transform .15s}.lmnb-history-period-button:hover{border-color:var(--accent);transform:translateY(-1px)}.lmnb-history-period-button.active{border-color:var(--accent);background:var(--accent-soft);color:var(--accent)}.lmnb-history-period-button:disabled,.lmnb-history-period-select:disabled,.lmnb-history-custom input:disabled,.lmnb-history-custom select:disabled,.lmnb-history-custom button:disabled{cursor:wait;opacity:.62}.lmnb-history-period-select{display:none;width:100%;max-width:260px;border:1px solid var(--border);border-radius:9px;padding:7px 28px 7px 9px;background:var(--surface);color:var(--text);font:inherit;font-weight:650}.lmnb-history-loading{display:none;color:var(--muted);font-size:.76rem;font-weight:500;margin-top:.35rem}.lmnb-history.is-loading .lmnb-history-loading{display:block}.lmnb-history.is-loading .lmnb-history-period-interactive>small{display:none}.lmnb-history-custom{display:grid;grid-template-columns:minmax(190px,1fr) minmax(190px,1fr) minmax(150px,.72fr) auto;align-items:end;gap:8px;margin-top:9px;padding:10px;border:1px solid var(--border);border-radius:11px;background:var(--surface);text-align:left}.lmnb-history-custom label>span{display:block;margin:0 0 4px;color:var(--muted);font-size:.72rem;font-weight:650}.lmnb-history-custom input,.lmnb-history-custom select{width:100%;min-width:0;border:1px solid var(--border);border-radius:8px;padding:7px 8px;background:color-mix(in srgb,var(--surface) 86%,var(--border));color:var(--text);font:inherit;font-size:.8rem}.lmnb-history-custom-date{display:grid;grid-template-columns:minmax(128px,1fr) 78px;gap:5px}.lmnb-history-custom-apply{appearance:none;border:1px solid var(--accent);border-radius:8px;padding:8px 11px;background:var(--accent);color:#fff;font:inherit;font-size:.8rem;font-weight:700;white-space:nowrap;cursor:pointer}.lmnb-history-custom-hint{grid-column:1/-1;margin:0;color:var(--muted);font-size:.7rem;font-weight:500;line-height:1.35}.lmnb-history-notice{margin:-4px 0 12px;padding:9px 11px;border:1px solid var(--notice-border);border-radius:10px;background:var(--notice-bg);font-size:.84rem}.lmnb-history-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(520px,1fr));gap:14px}.lmnb-history-card{min-width:0;border:1px solid var(--border);border-radius:14px;padding:14px;background:var(--surface);box-shadow:0 5px 18px rgba(0,0,0,.05)}.lmnb-history-card-head{display:flex;justify-content:space-between;align-items:flex-start;gap:10px}.lmnb-history-card-head h2{font-size:1rem;margin:0}.lmnb-history-card-head>span{color:var(--muted);white-space:nowrap}.lmnb-history-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:7px;margin:12px 0}.lmnb-history-stats div{padding:7px 8px;border-radius:9px;background:color-mix(in srgb,var(--surface) 70%,var(--border))}.lmnb-history-stats span{display:block;color:var(--muted);font-size:.73rem}.lmnb-history-stats strong{display:block;margin-top:2px;font-size:.94rem}.lmnb-history-stats small{font-weight:500;color:var(--muted)}.lmnb-history-chart{width:100%;overflow:hidden;border-radius:10px;background:color-mix(in srgb,var(--surface) 82%,var(--border));margin-top:4px}.lmnb-history-chart svg{display:block;width:100%;height:auto;aspect-ratio:80/27}.lmnb-history-gridline{stroke:var(--grid);stroke-width:1}.lmnb-history-gridline-vertical{opacity:.55}.lmnb-history-axis-label{fill:var(--muted);font-size:12px}.lmnb-history-axis-y{text-anchor:end}.lmnb-history-axis-x{text-anchor:middle}.lmnb-history-axis-x.start{text-anchor:start!important}.lmnb-history-axis-x.end{text-anchor:end!important}.lmnb-history-series-line{fill:none!important;stroke:var(--accent)!important;stroke-width:2.6;stroke-linecap:round;stroke-linejoin:round;vector-effect:non-scaling-stroke}.lmnb-history-latest-point{fill:var(--accent)!important;stroke:var(--surface)!important;stroke-width:3;vector-effect:non-scaling-stroke}.lmnb-history-card footer{color:var(--muted);font-size:.76rem;margin-top:4px}.lmnb-history-empty{display:grid;place-items:center;min-height:120px;text-align:center;color:var(--muted)}
@media(max-width:980px){.lmnb-history-custom{grid-template-columns:repeat(2,minmax(0,1fr))}.lmnb-history-custom-apply{align-self:end}.lmnb-history-custom-hint{grid-column:1/-1}}@media(max-width:760px){.lmnb-history-period-buttons{display:none}.lmnb-history-period-select{display:block}.lmnb-history-period-interactive{min-width:220px}.lmnb-history-custom{grid-template-columns:1fr}.lmnb-history-custom-hint{grid-column:auto}}
@media(max-width:560px){.lmnb-history{padding:8px}.lmnb-history-grid{grid-template-columns:1fr}.lmnb-history-header{display:block}.lmnb-history-period{text-align:left;margin-top:8px}.lmnb-history-period-select{max-width:none}.lmnb-history-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.lmnb-history-card{padding:11px}}
@media(prefers-color-scheme:dark){:root{--text:#edf2f7;--muted:#aeb9c5;--border:rgba(237,242,247,.17);--surface:rgba(20,27,35,.56);--accent:#74b9ff;--accent-soft:rgba(116,185,255,.16);--grid:rgba(237,242,247,.13);--notice-bg:rgba(255,181,71,.13);--notice-border:rgba(255,181,71,.34)}.lmnb-history-card{box-shadow:0 5px 18px rgba(0,0,0,.18)}}
CSS;
    }

    private function historyPeriodCaption(string $period): string
    {
        return match ($period) {
            '1h'  => 'Hourly values',
            '24h' => 'Daily values',
            '1m'  => 'Monthly values',
            '1y'  => 'Annual values',
            default => $period
        };
    }

    private function formatHistoryRange(int $start, int $end, string $period): string
    {
        return $this->formatHistoryTimestamp($start, $period) . ' – ' . $this->formatHistoryTimestamp($end, $period);
    }

    private function formatHistoryTimestamp(int $timestamp, string $period): string
    {
        return match ($period) {
            '1h'  => date('d.m. H:i', $timestamp),
            '24h' => date('d.m.Y', $timestamp),
            '1m'  => date('m/Y', $timestamp),
            '1y'  => date('Y', $timestamp),
            default => date('d.m.Y H:i', $timestamp)
        };
    }

    private function formatHistoryNumber(float $value, int $digits): string
    {
        $formatted = number_format($value, $digits, '.', '');

        if ($digits > 0) {
            $formatted = rtrim(rtrim($formatted, '0'), '.');
        }

        return $formatted;
    }

    private function escapeHtml(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function evaluateWarnings(bool $sendNotifications): void
    {
        if (!$this->ReadPropertyBoolean('WarningsEnabled')) {
            $this->WriteAttributeString('WarningStates', '{}');
            $this->setWarningValues([]);
            return;
        }

        $previousStates = $this->readWarningStates();
        $currentStates = $this->buildCurrentWarningStates($previousStates);
        $now = time();
        $activated = [];
        $reminders = [];
        $resolved = [];
        $reminderInterval = max(0, min(10080, $this->ReadPropertyInteger('WarningReminderInterval')));

        foreach ($currentStates as $key => &$state) {
            $previousState = $previousStates[$key] ?? null;
            $notifiedAt = is_array($previousState) && is_int($previousState['notifiedAt'] ?? null)
                ? max(0, $previousState['notifiedAt'])
                : 0;
            $state['notifiedAt'] = $notifiedAt;

            if ($notifiedAt <= 0) {
                $activated[$key] = $state;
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

        if ($sendNotifications && $activated !== []) {
            $this->sendWarningStateNotification($activated, false, false);
            foreach (array_keys($activated) as $key) {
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
     * @param array<string, array<string, mixed>> $previousStates
     *
     * @return array<string, array{detail: string, notifiedAt: int, type: string}>
     */
    private function buildCurrentWarningStates(array $previousStates): array
    {
        $warnings = [];
        $dataStatus = $this->integerVariableValue('DataStatus', self::DATA_STATUS_UNKNOWN);
        $maximumAge = $this->integerVariableValue('LastMeasurementAge', -1);
        $missingComponents = $this->stringVariableValue('MissingComponents');

        if ($dataStatus === self::DATA_STATUS_DELAYED && $this->ReadPropertyBoolean('WarnOnDelayedData')) {
            $warnings[self::WARNING_KEY_DELAYED] = [
                'detail'     => $maximumAge >= 0
                    ? sprintf($this->Translate('Measurements are delayed; maximum age is %d minutes.'), $maximumAge)
                    : $this->Translate('Measurements are delayed.'),
                'notifiedAt' => 0,
                'type'       => 'data'
            ];
        }

        if (
            in_array($dataStatus, [self::DATA_STATUS_PARTIALLY_MISSING, self::DATA_STATUS_NO_MEASUREMENTS], true)
            && $this->ReadPropertyBoolean('WarnOnMissingData')
        ) {
            $warnings[self::WARNING_KEY_MISSING] = [
                'detail'     => $missingComponents !== ''
                    ? sprintf($this->Translate('Measurements are missing for: %s.'), $missingComponents)
                    : $this->Translate('No current measurements are available.'),
                'notifiedAt' => 0,
                'type'       => 'data'
            ];
        }

        if ($dataStatus === self::DATA_STATUS_API_ERROR && $this->ReadPropertyBoolean('WarnOnApiError')) {
            $warnings[self::WARNING_KEY_API_ERROR] = [
                'detail'     => $this->Translate('The LMNB API retrieval is currently disrupted.'),
                'notifiedAt' => 0,
                'type'       => 'data'
            ];
        }

        $station = $this->readCachedStation();
        $availableComponents = $this->buildAvailableComponents(
            $station,
            $this->readCachedComponentDefinitions()
        );
        $selectedComponents = $this->resolveSelectedComponents($availableComponents);
        $thresholds = $this->configuredWarningThresholdMap();
        $measurementStates = $this->readComponentMeasurementStates();

        foreach ($thresholds as $core => $thresholdDefinition) {
            if (($thresholdDefinition['enabled'] ?? false) !== true || !isset($selectedComponents[$core])) {
                continue;
            }

            $key = 'threshold:' . $core;
            $measurementState = $measurementStates[$core] ?? null;
            $stateValid = is_array($measurementState)
                && ($measurementState['status'] ?? null) === 'valid'
                && $this->stateTimestamp($measurementState) > 0;

            if (!$stateValid) {
                if (isset($previousStates[$key]) && is_array($previousStates[$key])) {
                    $warnings[$key] = [
                        'detail'     => $this->stringValue($previousStates[$key]['detail'] ?? null),
                        'notifiedAt' => 0,
                        'type'       => 'threshold'
                    ];
                }
                continue;
            }

            $value = $this->measurementVariableValue($core);
            if ($value === null) {
                continue;
            }

            $threshold = $thresholdDefinition['threshold'];
            $hysteresis = max(0.0, $thresholdDefinition['hysteresis']);
            $wasActive = isset($previousStates[$key]);
            $active = $wasActive
                ? $value >= ($threshold - $hysteresis)
                : $value >= $threshold;

            if (!$active) {
                continue;
            }

            $definition = $selectedComponents[$core];
            $caption = $this->Translate($this->stringValue($definition['caption'] ?? null, strtoupper($core)));
            $unit = $this->stringValue($definition['unit'] ?? null);
            $digits = max(0, min(6, $this->integerValue($definition['decimalPoints'] ?? null, 2)));
            $valueText = $this->formatHistoryNumber($value, $digits);
            $thresholdText = $this->formatHistoryNumber($threshold, $digits);
            $unitSuffix = $unit !== '' ? ' ' . $unit : '';

            $warnings[$key] = [
                'detail'     => sprintf(
                    $this->Translate('%s is %s%s; configured threshold is %s%s.'),
                    $caption,
                    $valueText,
                    $unitSuffix,
                    $thresholdText,
                    $unitSuffix
                ),
                'notifiedAt' => 0,
                'type'       => 'threshold'
            ];
        }

        return $warnings;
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

        $stationName = $this->warningStationName();
        if ($recovery) {
            $title = $this->Translate('LMNB all clear');
            $text = sprintf($this->Translate('All warnings for %s have been cleared.'), $stationName);
            $this->LogMessage($title . ': ' . $text, KL_NOTIFY);
            $this->postWarningNotification($title, $text, true);
            return;
        }

        $title = $reminder
            ? $this->Translate('LMNB warning persists')
            : $this->Translate('LMNB warning');
        $detailText = implode(' | ', $details);
        $text = $detailText !== ''
            ? $stationName . ': ' . $detailText
            : sprintf($this->Translate('A warning is active for %s.'), $stationName);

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

    private function warningStationName(): string
    {
        $station = $this->readCachedStation();
        return $this->stringValue(
            $station['name'] ?? null,
            $this->ReadPropertyString('StationCode')
        );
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
        if (preg_match_all('/./us', $value, $matches) === 1 || $matches[0] !== []) {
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

    private function measurementVariableValue(string $core): ?float
    {
        $variableID = @IPS_GetObjectIDByIdent($this->measurementIdent($core), $this->InstanceID);
        if ($variableID === false) {
            return null;
        }

        $value = GetValue($variableID);
        return is_int($value) || is_float($value) ? (float) $value : null;
    }

    private function integerVariableValue(string $ident, int $fallback): int
    {
        $variableID = @IPS_GetObjectIDByIdent($ident, $this->InstanceID);
        if ($variableID === false) {
            return $fallback;
        }

        $value = GetValue($variableID);
        return is_int($value) ? $value : $fallback;
    }

    private function stringVariableValue(string $ident): string
    {
        $variableID = @IPS_GetObjectIDByIdent($ident, $this->InstanceID);
        if ($variableID === false) {
            return '';
        }

        $value = GetValue($variableID);
        return is_string($value) ? $value : '';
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
