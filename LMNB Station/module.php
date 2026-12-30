<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/helper/VisuToolkitHelper.php';

require_once __DIR__ . '/../libs/helper/DebugFlowHelper.php';

use Burki24\SymconModuleHelper\ConfigurationFormHelper;
use Burki24\SymconModuleHelper\DateHelper;
use Burki24\SymconModuleHelper\HttpResponseHelper;
use Burki24\SymconModuleHelper\IPSViewHTMLPageHelper;
use Burki24\SymconModuleHelper\IPSViewStyleHelper;
use Burki24\SymconModuleHelper\VariableHelper;
use Burki24\SymconModuleHelper\VariablePresentationHelper;
use Burki24\SymconModuleHelper\VisualizationAssetHelper;
use Burki24\SymconModuleHelper\VisualizationThemeConfigurationHelper;

require_once __DIR__ . '/../libs/helper/ConfigurationFormHelper.php';
require_once __DIR__ . '/../libs/helper/DateHelper.php';
require_once __DIR__ . '/../libs/helper/VariableHelper.php';
require_once __DIR__ . '/../libs/helper/VariablePresentationHelper.php';
require_once __DIR__ . '/../libs/helper/VisualizationAssetHelper.php';
require_once __DIR__ . '/../libs/helper/HttpResponseHelper.php';
require_once __DIR__ . '/../libs/helper/IPSViewHTMLPageHelper.php';
require_once __DIR__ . '/../libs/helper/IPSViewStyleHelper.php';
require_once __DIR__ . '/../libs/helper/VisualizationThemeConfigurationHelper.php';
require_once __DIR__ . '/../libs/export/SymconCsvExport.php';
require_once __DIR__ . '/../libs/module/LMNBModuleSupport.php';
require_once __DIR__ . '/visualization/LMNBStationVisualization.php';

class LMNBStation extends IPSModuleStrict
{
    use \Burki24\SymconModuleHelper\VisuToolkitHelper;

    use LMNBDebugSupport;

    use LMNBStationVisualization;
    use LMNBConnectedApiClientSupport;
    use LMNBWarningSupport;
    use LMNBValueSupport;
    use VariableHelper;
    use DateHelper;
    use ConfigurationFormHelper;
    use VariablePresentationHelper;
    use VisualizationAssetHelper;
    use HttpResponseHelper;
    use IPSViewHTMLPageHelper;
    use IPSViewStyleHelper, LMNBVisuToolkitStyle {
        LMNBVisuToolkitStyle::IPSViewCustomStyle insteadof IPSViewStyleHelper;
        IPSViewStyleHelper::IPSViewCustomStyle as private LocalIPSViewCustomStyle;
    }
    use VisualizationThemeConfigurationHelper;

    protected const VISU_TOOLKIT_ROLES = ['info', 'ok', 'warning', 'error'];
    protected const VISU_TOOLKIT_IPSVIEW_ROLES = ['info', 'ok', 'warning', 'error'];

    protected const TILE_DESIGNER_AREAS = [
        'Text'        => [154, 52, 'Values and card text'],
        'Background'  => [424, 28, 'Background around the content'],
        'Accent'      => [195, 249, 'History curve and selected period'],
        'Information' => [139, 278, 'Data source links'],
        'Success'     => [264, 121, 'Active station or current reading'],
        'Warning'     => [322, 121, 'Delayed or archived data'],
        'Danger'      => [380, 121, 'Errors in station details']
    ];

    protected const IPSVIEW_DESIGNER_AREAS = [
        'Text'                    => [154, 52, 'Values and card text'],
        'ViewBackground'          => [424, 28, 'Background around the content'],
        'ControlBackground'       => [207, 89, 'Card surfaces'],
        'LabelText'               => [72, 110, 'Field labels'],
        'Border'                  => [25, 139, 'Card outlines'],
        'Line'                    => [396, 216, 'Chart grid and dividers'],
        'Shadow'                  => [449, 164, 'Card shadow'],
        'ControlActiveBackground' => [409, 95, 'Component cards in station details'],
        'TextActive'              => [267, 48, 'Selected history period'],
        'TextInactive'            => [337, 49, 'Inactive controls and unknown status'],
        'Accent'                  => [195, 249, 'History curve and selected period'],
        'Information'             => [139, 278, 'Data source links'],
        'Positive'                => [264, 121, 'Active station or current reading'],
        'Warning'                 => [322, 121, 'Delayed or archived data'],
        'Critical'                => [380, 121, 'Errors in station details']
    ];

    private const DATA_ID_REQUEST = '{557422BE-DD43-4EFC-B878-BD306B54760C}';
    private const API_MODULE_ID = '{A2F92398-74FD-4796-888A-64C2837EC5BE}';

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
    private const HISTORY_HOOK_PREFIX = 'lmnb-history-';
    private const HISTORY_HOOK_MAX_BODY_BYTES = 8_192;
    private const HISTORY_HOOK_MIN_INTERVAL_MS = 250;

    /**
     * Supported history presets. Each preset maps to parameters understood by
     * /api/stations/{code}/data.
     *
     * @var array<string, array{period: string, timespan: string, caption: string, buttonCaption: string}>
     */
    private const HISTORY_PRESETS = [
        'lastday' => [
            'period'        => '1h',
            'timespan'      => 'lastday',
            'caption'       => 'Last 24 hours',
            'buttonCaption' => '24 hours'
        ],
        'lastweek' => [
            'period'        => '1h',
            'timespan'      => 'lastweek',
            'caption'       => 'Last 7 days',
            'buttonCaption' => '7 days'
        ],
        'lastmonth' => [
            'period'        => '24h',
            'timespan'      => 'lastmonth',
            'caption'       => 'Last 31 days',
            'buttonCaption' => '31 days'
        ],
        'currentmonth' => [
            'period'        => '24h',
            'timespan'      => 'currentmonth',
            'caption'       => 'Current month',
            'buttonCaption' => 'This month'
        ],
        'allmonths' => [
            'period'        => '1m',
            'timespan'      => 'all',
            'caption'       => 'Monthly values since recording began',
            'buttonCaption' => 'Months'
        ],
        'allyears' => [
            'period'        => '1y',
            'timespan'      => 'all',
            'caption'       => 'Annual values since recording began',
            'buttonCaption' => 'Years'
        ],
        self::HISTORY_CUSTOM_PRESET => [
            'period'        => '1h',
            'timespan'      => 'custom',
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

    /**
     * Create
     *
     * Initialisiert die Modulinstanz.
     *
     * Registriert Eigenschaften, Attribute, Timer und weitere Ressourcen, die das Modul für den Betrieb benötigt.
     *
     * @return void Kein Rückgabewert
     *
     * @see \IPSModule::Create()
     * @throws \Throwable Unveränderte Weitergabe einer Ausnahme des ursprünglichen Ablaufs
     */
    public function Create(): void
    {
        $debugFlowResult = null;
        $debugFlowFailed = false;
        $this->DebugFlowStart(__FUNCTION__, __LINE__);
        try {
            parent::Create();
            $this->RegisterVisuToolkitProperties();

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
            $this->RegisterIPSViewHTMLPageProperties();
            $this->RegisterIPSViewStyleProperties();
            $this->RegisterVisualizationThemeProperties();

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
            $this->RegisterAttributeString('HistoryHookToken', '');

            $this->SetVisualizationType(1);
            $this->registerHistoryHook();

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
        } catch (\Throwable $debugFlowException) {
            $debugFlowFailed = true;
            $this->DebugFlowException(__FUNCTION__, __LINE__, $debugFlowException);
            throw $debugFlowException;
        } finally {
            $this->DebugFlowEnd(__FUNCTION__, __LINE__, $debugFlowResult, $debugFlowFailed, true);
        }
    }

    /**
     * RequestAction
     *
     * Verarbeitet eine Aktion aus Visualisierung oder Variablenbedienung.
     *
     * Ordnet den Ident einer unterstützten Aktion zu, validiert den Wert und führt die passende Moduloperation aus.
     *
     * @param string $Ident Ident der auszuführenden Aktion
     * @param mixed $Value Übergebener Aktionswert
     *
     * @return void Kein Rückgabewert
     *
     * @see \IPSModule::RequestAction()
     * @throws \Throwable Unveränderte Weitergabe einer Ausnahme des ursprünglichen Ablaufs
     */
    public function RequestAction(string $Ident, mixed $Value): void
    {
        $debugFlowResult = null;
        $debugFlowFailed = false;
        $this->DebugFlowStart(__FUNCTION__, __LINE__, ['Aktion' => $Ident]);
        try {
            $this->DebugFlowEvent(__FUNCTION__, __LINE__, 'AKTION', 'Bedienaktion angefordert; übergebene Nutzdaten bleiben geschützt.', ['Aktion' => $Ident]);
            $notice = $this->executeHistoryAction($Ident, $Value);
            if ($notice !== '') {
                $this->pushHistoryVisualizationUpdate($notice);
            }
        } catch (\Throwable $debugFlowException) {
            $debugFlowFailed = true;
            $this->DebugFlowException(__FUNCTION__, __LINE__, $debugFlowException);
            throw $debugFlowException;
        } finally {
            $this->DebugFlowEnd(__FUNCTION__, __LINE__, $debugFlowResult, $debugFlowFailed, true);
        }
    }

    /**
     * MessageSink
     *
     * Verarbeitet registrierte Symcon-Systemmeldungen.
     *
     * Reagiert auf Kernel- und Verbindungsereignisse und passt Timer sowie Modulstatus entsprechend an.
     *
     * @param int $TimeStamp Zeitstempel der Symcon-Nachricht
     * @param int $SenderID Objekt-ID des Absenders
     * @param int $Message Symcon-Nachrichtencode
     * @param array $Data Zusatzdaten der Symcon-Nachricht
     *
     * @return void Kein Rückgabewert
     *
     * @see \IPSModule::MessageSink()
     * @throws \Throwable Unveränderte Weitergabe einer Ausnahme des ursprünglichen Ablaufs
     */
    public function MessageSink(int $TimeStamp, int $SenderID, int $Message, array $Data): void
    {
        $debugFlowResult = null;
        $debugFlowFailed = false;
        $this->DebugFlowStart(__FUNCTION__, __LINE__, ['Quelle' => $SenderID, 'Nachricht' => $Message]);
        try {
            if ($this->HandleVisuToolkitMessage($SenderID, $Message)) {
                return;
            }
            if ($this->IsIPSViewStyleMediaUpdate($SenderID, $Message)) {
                $this->refreshIPSViewVisualizationPages();

                return;
            }

            switch ($Message) {
                case IPS_KERNELSTARTED:
                    $this->DebugFlowEvent(__FUNCTION__, __LINE__, 'AKTION', 'Symcon ist betriebsbereit.', []);
                    $this->scheduleParentConnectionCheck();
                    break;

                case FM_CONNECT:
                case IM_CONNECT:
                    $this->DebugFlowEvent(__FUNCTION__, __LINE__, 'AKTION', 'LMNB-Datenschnittstelle ist verfügbar.', []);
                    $this->scheduleParentConnectionCheck();
                    break;

                case FM_DISCONNECT:
                case IM_DISCONNECT:
                    $this->DebugFlowEvent(__FUNCTION__, __LINE__, 'AKTION', 'Verbindung zum LMNB-API-Parent getrennt; Abrufe werden ausgesetzt.', []);
                    $this->SetTimerInterval(self::TIMER_UPDATE, 0);
                    $this->SetTimerInterval(self::TIMER_HISTORY, 0);
                    $this->SetTimerInterval(self::TIMER_PARENT_CONNECTION, 0);
                    $this->markDataRetrievalFailure();
                    $this->setFreshnessTimer();
                    $this->SetStatus(self::STATUS_PARENT_MISSING);
                    break;
            }
        } catch (\Throwable $debugFlowException) {
            $debugFlowFailed = true;
            $this->DebugFlowException(__FUNCTION__, __LINE__, $debugFlowException);
            throw $debugFlowException;
        } finally {
            $this->DebugFlowEnd(__FUNCTION__, __LINE__, $debugFlowResult, $debugFlowFailed, true);
        }
    }

    /**
     * ApplyChanges
     *
     * Übernimmt die aktuelle Instanzkonfiguration.
     *
     * Aktualisiert nach Konfigurationsänderungen den Modulzustand, die Timer, Variablen und Verbindungen.
     *
     * @return void Kein Rückgabewert
     *
     * @see \IPSModule::ApplyChanges()
     * @throws \Throwable Unveränderte Weitergabe einer Ausnahme des ursprünglichen Ablaufs
     */
    public function ApplyChanges(): void
    {
        $debugFlowResult = null;
        $debugFlowFailed = false;
        $this->DebugFlowStart(__FUNCTION__, __LINE__);
        try {
            parent::ApplyChanges();

            $this->RegisterIPSViewStyleMediaMessages();
            $this->SetVisualizationType(1);
            $this->registerHistoryHook();
            $this->synchronizeHistoryPresetSelection();

            $this->RegisterMessage(0, IPS_KERNELSTARTED);
            $this->ApplyVisuToolkit();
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
            $this->maintainIPSViewVariables();
            $this->maintainVariables([]);
            $this->maintainHistoryVariables();
            $this->refreshHistoryHtmlDocument();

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

            if (!$this->HasParent()) {
                $this->SetStatus(self::STATUS_PARENT_MISSING);
                return;
            }

            $this->scheduleParentConnectionCheck();
        } catch (\Throwable $debugFlowException) {
            $debugFlowFailed = true;
            $this->DebugFlowException(__FUNCTION__, __LINE__, $debugFlowException);
            throw $debugFlowException;
        } finally {
            $this->DebugFlowEnd(__FUNCTION__, __LINE__, $debugFlowResult, $debugFlowFailed, true);
        }
    }

    /**
     * GetConfigurationForm
     *
     * Erzeugt das dynamische Konfigurationsformular.
     *
     * Lädt die Formularvorlage, ergänzt Laufzeitdaten und gibt die vollständige JSON-Konfiguration an Symcon zurück.
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     *
     * @see \IPSModule::GetConfigurationForm()
     * @throws \Throwable Unveränderte Weitergabe einer Ausnahme des ursprünglichen Ablaufs
     */
    public function GetConfigurationForm(): string
    {
        $debugFlowResult = null;
        $debugFlowFailed = false;
        $this->DebugFlowStart(__FUNCTION__, __LINE__);
        try {
            try {
                $form = $this->LoadConfigurationForm();
            } catch (Throwable $exception) {
                $this->DebugFlowException(__FUNCTION__, __LINE__, $exception);

                return $debugFlowResult = $this->EncodeConfigurationForm(
                    [
                        'elements' => [
                            [
                                'type'    => 'Label',
                                'caption' => 'Invalid API response'
                            ]
                        ],
                        'actions' => [],
                        'status'  => []
                    ]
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
            } elseif (!$this->HasParent()) {
                $errorMessage = $this->Translate('No LMNB API splitter is connected. Please select or create an LMNB API parent instance.');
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
                $this->DebugFlowException(__FUNCTION__, __LINE__, $exception);

                return $debugFlowResult = $this->EncodeConfigurationForm(
                    [
                        'elements' => [
                            [
                                'type'    => 'Label',
                                'caption' => 'Invalid API response'
                            ]
                        ],
                        'actions' => [],
                        'status'  => []
                    ]
                );
            }

            if (isset($form['elements']) && is_array($form['elements'])) {
                $this->InsertIPSViewHTMLPageFormItems(
                    $form['elements'],
                    description: $this->Translate(
                        'When enabled, separate IPSView variables are created for station information and historical measurement trends. The existing Web Content variables keep the native Symcon design.'
                    )
                );
                $this->InsertVisualizationDesigners($form['elements'], $this->DesignerGuide(...));
            }

            try {
                $form = $this->VisuToolkitForm($form);
                return $debugFlowResult = $this->EncodeConfigurationForm($form);
            } catch (Throwable $exception) {
                $this->DebugFlowException(__FUNCTION__, __LINE__, $exception);

                return $debugFlowResult = $this->EncodeConfigurationForm(
                    [
                        'elements' => [],
                        'actions'  => [],
                        'status'   => []
                    ]
                );
            }
        } catch (\Throwable $debugFlowException) {
            $debugFlowFailed = true;
            $this->DebugFlowException(__FUNCTION__, __LINE__, $debugFlowException);
            throw $debugFlowException;
        } finally {
            $this->DebugFlowEnd(__FUNCTION__, __LINE__, $debugFlowResult, $debugFlowFailed, false);
        }
    }

    /**
     * DeleteMeasurementVariable
     *
     * Löscht eine nicht mehr benötigte Messwertvariable.
     *
     * Prüft den übergebenen Ident und entfernt die dynamische Messwertvariable der Station, sofern sie vorhanden und
     * löschbar ist.
     *
     * @param string $Core Kerncode der zu löschenden Messkomponente
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     * @throws \Throwable Unveränderte Weitergabe einer Ausnahme des ursprünglichen Ablaufs
     */
    public function DeleteMeasurementVariable(string $Core): string
    {
        $debugFlowResult = null;
        $debugFlowFailed = false;
        $this->DebugFlowStart(__FUNCTION__, __LINE__);
        try {
            $core = strtolower(trim($Core));
            if (!$this->isValidCode($core)) {
                return $debugFlowResult = $this->Translate('Invalid measuring component.');
            }

            $availableComponents = $this->buildAvailableComponents(
                $this->readCachedStation(),
                $this->readCachedComponentDefinitions()
            );
            $selectedComponents = $this->resolveSelectedComponents($availableComponents);

            if (isset($selectedComponents[$core])) {
                return $debugFlowResult = $this->Translate('The variable is selected and cannot be deleted.');
            }

            $ident = $this->measurementIdent($core);
            if (!$this->VariableExists($ident)) {
                return $debugFlowResult = $this->Translate('The variable does not exist.');
            }

            try {
                $deleted = $this->UnregisterVariable($ident);
            } catch (Throwable $exception) {
                $this->DebugFlowException(__FUNCTION__, __LINE__, $exception);

                return $debugFlowResult = $this->Translate('The variable could not be deleted. Please check the debug output.');
            }

            if (!$deleted || $this->VariableExists($ident)) {
                return $debugFlowResult = $this->Translate('The variable could not be deleted. Please check the debug output.');
            }

            $this->ReloadForm();

            return $debugFlowResult = $this->Translate('The variable was deleted successfully.');
        } catch (\Throwable $debugFlowException) {
            $debugFlowFailed = true;
            $this->DebugFlowException(__FUNCTION__, __LINE__, $debugFlowException);
            throw $debugFlowException;
        } finally {
            $this->DebugFlowEnd(__FUNCTION__, __LINE__, $debugFlowResult, $debugFlowFailed, false);
        }
    }

    /**
     * Initialize
     *
     * Initialisiert Stationsmetadaten und Laufzeitkontext.
     *
     * Lädt Station und Komponenten über den API-Splitter und richtet Variablen, Timer und Darstellungen für die Instanz ein.
     *
     * @return bool True bei erfolgreicher beziehungsweise positiver Auswertung, sonst false
     * @throws \Throwable Unveränderte Weitergabe einer Ausnahme des ursprünglichen Ablaufs
     */
    public function Initialize(): bool
    {
        $debugFlowResult = null;
        $debugFlowFailed = false;
        $this->DebugFlowStart(__FUNCTION__, __LINE__);
        try {
            $this->SetTimerInterval(self::TIMER_PARENT_CONNECTION, 0);

            $stationCode = trim($this->ReadPropertyString('StationCode'));
            if (!$this->isValidCode($stationCode)) {
                $this->SetStatus(self::STATUS_INVALID_CONFIGURATION);
                return $debugFlowResult = false;
            }

            if (!$this->isParentReadyForRequests()) {
                $this->DebugFlowEvent(__FUNCTION__, __LINE__, 'AKTION', 'Initialisierung verschoben: Die Parent-Schnittstelle ist noch nicht bereit.', []);
                return $debugFlowResult = false;
            }

            try {
                [$station, $componentDefinitions] = $this->loadContextFromApi($stationCode);
            } catch (Throwable $exception) {
                $this->DebugFlowException(__FUNCTION__, __LINE__, $exception);
                $this->markDataRetrievalFailure();
                $this->SetStatus($this->statusForException($exception));
                return $debugFlowResult = false;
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

            return $debugFlowResult = true;
        } catch (\Throwable $debugFlowException) {
            $debugFlowFailed = true;
            $this->DebugFlowException(__FUNCTION__, __LINE__, $debugFlowException);
            throw $debugFlowException;
        } finally {
            $this->DebugFlowEnd(__FUNCTION__, __LINE__, $debugFlowResult, $debugFlowFailed, false);
        }
    }

    /**
     * UpdateValues
     *
     * Aktualisiert die aktuellen Messwerte der Station.
     *
     * Ruft die gewählten Komponenten ab, schreibt Messwerte und Zeitstempel und aktualisiert Datenstatus sowie Warnungen.
     *
     * @return bool True bei erfolgreicher beziehungsweise positiver Auswertung, sonst false
     * @throws \Throwable Unveränderte Weitergabe einer Ausnahme des ursprünglichen Ablaufs
     */
    public function UpdateValues(): bool
    {
        $debugFlowResult = null;
        $debugFlowFailed = false;
        $this->DebugFlowStart(__FUNCTION__, __LINE__);
        try {
            $stationCode = trim($this->ReadPropertyString('StationCode'));
            if (!$this->isValidCode($stationCode)) {
                $this->setMeasurementStatusUnknown();
                $this->evaluateWarnings(false);
                $this->SetStatus(self::STATUS_INVALID_CONFIGURATION);
                return $debugFlowResult = false;
            }

            if (!$this->isParentReadyForRequests()) {
                $this->markDataRetrievalFailure();
                $this->SetStatus(self::STATUS_PARENT_MISSING);
                return $debugFlowResult = false;
            }

            $station = $this->readCachedStation();
            $componentDefinitions = $this->readCachedComponentDefinitions();

            if ($station === []) {
                try {
                    [$station, $componentDefinitions] = $this->loadContextFromApi($stationCode);
                    $this->applyStationContext($station, $componentDefinitions);
                } catch (Throwable $exception) {
                    $this->DebugFlowException(__FUNCTION__, __LINE__, $exception);
                    $this->markDataRetrievalFailure();
                    $this->SetStatus($this->statusForException($exception));
                    return $debugFlowResult = false;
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
                return $debugFlowResult = true;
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
                return $debugFlowResult = true;
            }

            $previousStates = $this->readComponentMeasurementStates();
            $measurementStates = [];
            $requestErrors = [];
            $requestFailureStatus = null;

            foreach (array_keys($selectedComponents) as $core) {
                $previousTimestamp = $this->stateTimestamp($previousStates[$core] ?? null);
                $previousRetrieval = $previousStates[$core]['retrievedAt'] ?? 0;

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

                    $retrievedAt = time();
                    $measurement = $this->findLatestMeasurement($data, $core);
                    if ($measurement === null) {
                        $measurementStates[$core] = [
                            'status'      => 'missing',
                            'timestamp'   => $previousTimestamp,
                            'retrievedAt' => $previousRetrieval
                        ];
                        $this->DebugFlowEvent(__FUNCTION__, __LINE__, 'AKTION', 'Kein aktueller numerischer Messwert; Wertübernahme übersprungen.', ['Messkomponente' => $core]);
                        continue;
                    }

                    $this->DebugFlowWriteValue($this->measurementIdent($core), $measurement['value'], __FUNCTION__, __LINE__, true);
                    $measurementStates[$core] = [
                        'status'      => 'valid',
                        'timestamp'   => $measurement['timestamp'],
                        'retrievedAt' => $retrievedAt
                    ];
                    $this->DebugFlowEvent(__FUNCTION__, __LINE__, 'EMPFANG', 'Messwert aus API übernommen.', ['Messkomponente' => $core, 'Wert' => $measurement['value'], 'Messzeitpunkt' => $measurement['timestamp']]);
                } catch (Throwable $exception) {
                    $measurementStates[$core] = [
                        'status'      => 'api_error',
                        'timestamp'   => $previousTimestamp,
                        'retrievedAt' => $previousRetrieval
                    ];
                    $requestErrors[] = sprintf('%s: %s', $core, $exception->getMessage());
                    $requestFailureStatus ??= $this->statusForException($exception);
                }
            }

            $this->writeComponentMeasurementStates($measurementStates);
            $this->evaluateMeasurementStatus($selectedComponents, $measurementStates);
            $this->evaluateWarnings(true);

            if ($requestErrors !== []) {
                $this->DebugFlowEvent(__FUNCTION__, __LINE__, 'FEHLER', 'Messkomponenten konnten nicht geladen werden; vorhandene Werte bleiben erhalten.', ['Fehleranzahl' => count($requestErrors)]);
                $this->SetStatus($requestFailureStatus ?? self::STATUS_API_ERROR);
                return $debugFlowResult = false;
            }

            // A successful API response can still contain no numeric value. This is
            // represented by the data-status variables instead of an instance error.
            $this->setLastSuccessfulUpdate(time());
            $this->SetStatus(IS_ACTIVE);

            return $debugFlowResult = true;
        } catch (\Throwable $debugFlowException) {
            $debugFlowFailed = true;
            $this->DebugFlowException(__FUNCTION__, __LINE__, $debugFlowException);
            throw $debugFlowException;
        } finally {
            $this->DebugFlowEnd(__FUNCTION__, __LINE__, $debugFlowResult, $debugFlowFailed, false);
        }
    }

    /**
     * UpdateDataStatus
     *
     * Aktualisiert den Status der Messdaten.
     *
     * Bewertet Alter, Vollständigkeit und API-Zustand der zuletzt bekannten Messwerte und aktualisiert die zugehörigen
     * Statusvariablen.
     *
     * @return bool True bei erfolgreicher beziehungsweise positiver Auswertung, sonst false
     * @throws \Throwable Unveränderte Weitergabe einer Ausnahme des ursprünglichen Ablaufs
     */
    public function UpdateDataStatus(): bool
    {
        $debugFlowResult = null;
        $debugFlowFailed = false;
        $this->DebugFlowStart(__FUNCTION__, __LINE__);
        try {
            return $debugFlowResult = $this->refreshDataStatus(true);
        } catch (\Throwable $debugFlowException) {
            $debugFlowFailed = true;
            $this->DebugFlowException(__FUNCTION__, __LINE__, $debugFlowException);
            throw $debugFlowException;
        } finally {
            $this->DebugFlowEnd(__FUNCTION__, __LINE__, $debugFlowResult, $debugFlowFailed, false);
        }
    }

    /**
     * SendTestWarning
     *
     * Sendet eine Testwarnung.
     *
     * Prüft die Benachrichtigungskonfiguration mit einer kontrollierten Testmeldung ohne Warnzustände zu verändern.
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     * @throws \Throwable Unveränderte Weitergabe einer Ausnahme des ursprünglichen Ablaufs
     */
    public function SendTestWarning(): string
    {
        $debugFlowResult = null;
        $debugFlowFailed = false;
        $this->DebugFlowStart(__FUNCTION__, __LINE__);
        try {
            if (!$this->ReadPropertyBoolean('WarningsEnabled')) {
                return $debugFlowResult = $this->Translate('User-defined warnings are disabled.');
            }

            $visualizationID = $this->ReadPropertyInteger('WarningVisualizationID');
            if ($visualizationID <= 0 || !IPS_InstanceExists($visualizationID)) {
                return $debugFlowResult = $this->Translate('No valid tile visualization has been selected.');
            }

            $stationName = $this->warningStationName();
            $sent = $this->postWarningNotification(
                $this->Translate('LMNB test'),
                sprintf($this->Translate('Test notification for %s.'), $stationName),
                false
            );

            return $debugFlowResult = $sent
                ? $this->Translate('The test notification was sent successfully.')
                : $this->Translate('The test notification could not be sent. Please check the selected visualization and debug output.');
        } catch (\Throwable $debugFlowException) {
            $debugFlowFailed = true;
            $this->DebugFlowException(__FUNCTION__, __LINE__, $debugFlowException);
            throw $debugFlowException;
        } finally {
            $this->DebugFlowEnd(__FUNCTION__, __LINE__, $debugFlowResult, $debugFlowFailed, false);
        }
    }

    /**
     * UpdateHistory
     *
     * Aktualisiert die historischen Messwertverläufe.
     *
     * Lädt den ausgewählten Zeitraum, baut die Zeitreihen auf und aktualisiert die statische sowie interaktive Darstellung.
     *
     * @return bool True bei erfolgreicher beziehungsweise positiver Auswertung, sonst false
     * @throws \Throwable Unveränderte Weitergabe einer Ausnahme des ursprünglichen Ablaufs
     */
    public function UpdateHistory(): bool
    {
        $debugFlowResult = null;
        $debugFlowFailed = false;
        $this->DebugFlowStart(__FUNCTION__, __LINE__);
        try {
            if (!$this->ReadPropertyBoolean('HistoryEnabled')) {
                return $debugFlowResult = false;
            }

            $stationCode = trim($this->ReadPropertyString('StationCode'));
            if (!$this->isValidCode($stationCode)) {
                $this->SetStatus(self::STATUS_INVALID_CONFIGURATION);
                return $debugFlowResult = false;
            }

            if (!$this->isParentReadyForRequests()) {
                $this->SetStatus(self::STATUS_PARENT_MISSING);
                return $debugFlowResult = false;
            }

            $station = $this->readCachedStation();
            $componentDefinitions = $this->readCachedComponentDefinitions();

            if ($station === []) {
                try {
                    [$station, $componentDefinitions] = $this->loadContextFromApi($stationCode);
                    $this->applyStationContext($station, $componentDefinitions);
                } catch (Throwable $exception) {
                    $this->DebugFlowException(__FUNCTION__, __LINE__, $exception);
                    $this->SetStatus($this->statusForException($exception));
                    return $debugFlowResult = false;
                }
            }

            $this->maintainHistoryVariables();
            if (!$this->VariableExists('HistoryHtml')) {
                return $debugFlowResult = false;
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
                $retrievedAt = time();

                $rows = $this->normalizeHistoryRows($data);
                $series = $this->buildHistorySeries($rows, $historyComponents, $preset['period']);

                $this->DebugFlowWriteValue(
                    'HistoryHtml',
                    $this->buildHistoryHtml($station, $historyComponents, $series, $preset, $presetKey, false, $retrievedAt),
                    __FUNCTION__,
                    __LINE__,
                    false
                );
                if ($this->IsIPSViewHTMLPageEnabled()) {
                    $this->UpdateIPSViewHTMLVariable(
                        'IPSViewHistoryHtml',
                        $this->buildHistoryHtml($station, $historyComponents, $series, $preset, $presetKey, true, $retrievedAt)
                    );
                }
                $this->DebugFlowWriteValue('HistoryLastUpdate', $retrievedAt, __FUNCTION__, __LINE__, true);
                $this->writeHistoryVisualizationCache($presetKey, $preset, $historyComponents, $series, $retrievedAt);
                $this->pushHistoryVisualizationUpdate();

                $stationActive = ($station['active'] ?? false) === true;
                $this->SetStatus($stationActive ? IS_ACTIVE : IS_INACTIVE);

                $this->DebugFlowEvent(__FUNCTION__, __LINE__, 'AKTION', 'Historische Messdaten für Darstellung aufbereitet.', ['Datensätze' => count($rows), 'Messkomponenten' => count($historyComponents), 'Zeitraumvorgabe' => $presetKey]);

                return $debugFlowResult = true;
            } catch (Throwable $exception) {
                $this->DebugFlowException(__FUNCTION__, __LINE__, $exception);
                $this->SetStatus($this->statusForException($exception));
                return $debugFlowResult = false;
            }
        } catch (\Throwable $debugFlowException) {
            $debugFlowFailed = true;
            $this->DebugFlowException(__FUNCTION__, __LINE__, $debugFlowException);
            throw $debugFlowException;
        } finally {
            $this->DebugFlowEnd(__FUNCTION__, __LINE__, $debugFlowResult, $debugFlowFailed, false);
        }
    }

    /**
     * ProcessHookData
     *
     * Verarbeitet einen eingehenden Modul-WebHook.
     *
     * Validiert die HTTP-Anfrage und leitet zulässige Aktionen oder Downloads an die zuständige Routine weiter.
     *
     * @return void Kein Rückgabewert
     * @throws \Throwable Unveränderte Weitergabe einer Ausnahme des ursprünglichen Ablaufs
     */
    protected function ProcessHookData(): void
    {
        $debugFlowResult = null;
        $debugFlowFailed = false;
        $this->DebugFlowStart(__FUNCTION__, __LINE__);
        try {
            $requestMethod = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? ''));

            if ($requestMethod === 'GET' && (string) ($_GET['download'] ?? '') === 'csv') {
                $this->sendHistoryCsvDownload();
                return;
            }

            $this->sendHistoryHookCorsHeaders();
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store, max-age=0');

            if ($requestMethod === 'OPTIONS') {
                http_response_code(204);
                return;
            }

            if ($requestMethod !== 'POST') {
                header('Allow: POST, OPTIONS');
                $this->sendHistoryHookResponse(
                    405,
                    false,
                    $this->Translate('Only POST requests are accepted for the history control.')
                );
                return;
            }

            $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
            if ($contentLength > self::HISTORY_HOOK_MAX_BODY_BYTES) {
                $this->sendHistoryHookResponse(
                    413,
                    false,
                    $this->Translate('The history request is too large.')
                );
                return;
            }

            $body = file_get_contents('php://input');
            if (!is_string($body) || strlen($body) > self::HISTORY_HOOK_MAX_BODY_BYTES) {
                $this->sendHistoryHookResponse(
                    413,
                    false,
                    $this->Translate('The history request is too large.')
                );
                return;
            }

            try {
                $request = json_decode($body, true, 16, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                $this->sendHistoryHookResponse(
                    400,
                    false,
                    $this->Translate('The history request is invalid.')
                );
                return;
            }

            if (!is_array($request) || array_is_list($request) || !is_string($request['action'] ?? null)) {
                $this->sendHistoryHookResponse(
                    400,
                    false,
                    $this->Translate('The history request is invalid.')
                );
                return;
            }

            if (!$this->acquireHistoryHookRateLimit()) {
                $this->sendHistoryHookResponse(
                    429,
                    false,
                    $this->Translate('Please wait briefly before selecting another history period.')
                );
                return;
            }

            try {
                $notice = $this->executeHistoryAction($request['action'], $request['value'] ?? null);
                if ($notice !== '') {
                    $this->pushHistoryVisualizationUpdate($notice);
                }
                $this->sendHistoryHookResponse(200, $notice === '', $notice);
            } catch (InvalidArgumentException $exception) {
                $this->sendHistoryHookResponse(400, false, $exception->getMessage());
            } catch (RuntimeException $exception) {
                $this->sendHistoryHookResponse(409, false, $exception->getMessage());
            } catch (Throwable $exception) {
                $this->DebugFlowException(__FUNCTION__, __LINE__, $exception);
                $this->sendHistoryHookResponse(
                    500,
                    false,
                    $this->Translate('The selected period could not be loaded. The last available data remains displayed.')
                );
            }
        } catch (\Throwable $debugFlowException) {
            $debugFlowFailed = true;
            $this->DebugFlowException(__FUNCTION__, __LINE__, $debugFlowException);
            throw $debugFlowException;
        } finally {
            $this->DebugFlowEnd(__FUNCTION__, __LINE__, $debugFlowResult, $debugFlowFailed, true);
        }
    }

    /**
     * executeHistoryAction
     *
     * Führt eine Aktion der historischen Verlaufsauswahl aus.
     *
     * Validiert Preset oder freien Zeitraum, aktualisiert die gespeicherte Auswahl und lädt die zugehörigen historischen Messdaten neu.
     *
     * @param string $Ident Ident der auszuführenden Aktion
     * @param mixed $Value Übergebener Aktionswert
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     *
     * @throws \InvalidArgumentException Bei ungültigen Eingabeparametern oder Aktionen
     *
     * @throws \RuntimeException Wenn eine benötigte Ressource oder Schnittstelle nicht verfügbar ist
     */
    private function executeHistoryAction(string $Ident, mixed $Value): string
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
                    return $this->Translate('The selected period could not be loaded. The last available data remains displayed.');
                }

                return '';

            case 'ApplyCustomHistoryRange':
                if (!$this->ReadPropertyBoolean('HistoryEnabled')) {
                    throw new RuntimeException($this->Translate('Historical measurement trends are disabled.'));
                }

                try {
                    $selection = $this->decodeCustomHistorySelection($Value);
                } catch (InvalidArgumentException $exception) {
                    return $exception->getMessage();
                }

                $previousPreset = $this->selectedHistoryPresetKey();
                $previousSelection = $this->customHistorySelection();

                $this->writeCustomHistorySelection($selection);
                $this->WriteAttributeString('SelectedHistoryPreset', self::HISTORY_CUSTOM_PRESET);

                if (!$this->UpdateHistory()) {
                    $this->writeCustomHistorySelection($previousSelection);
                    $this->WriteAttributeString('SelectedHistoryPreset', $previousPreset);
                    return $this->Translate('The selected custom period could not be loaded. The last available data remains displayed.');
                }

                return '';

            default:
                throw new InvalidArgumentException('Invalid Ident: ' . $Ident);
        }
    }

    /**
     * registerHistoryHook
     *
     * Registriert den WebHook für Verlauf und CSV-Export.
     *
     * Meldet die instanzspezifische Hook-Adresse bei Symcon an und protokolliert, wenn die Registrierung nicht möglich
     * ist.
     *
     * @return void Kein Rückgabewert
     */
    private function registerHistoryHook(): void
    {
        if (!$this->RegisterHook($this->historyHookAddress())) {
            $this->DebugFlowEvent(__FUNCTION__, __LINE__, 'AKTION', 'WebHook für historische Daten konnte nicht registriert werden.', []);
        }
    }

    /**
     * historyHookAddress
     *
     * Ermittelt die eindeutige Adresse des History-WebHooks.
     *
     * Kombiniert den Hook-Präfix, die Instanz-ID und das instanzspezifische Sicherheitstoken zu einer eindeutigen WebHook-Adresse.
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function historyHookAddress(): string
    {
        return self::HISTORY_HOOK_PREFIX . $this->InstanceID . '-' . $this->historyHookToken();
    }

    /**
     * historyHookUrl
     *
     * Ermittelt die URL des History-WebHooks.
     *
     * Wandelt die registrierte History-WebHook-Adresse in den relativen Hook-Pfad für die Visualisierung um.
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function historyHookUrl(): string
    {
        return '/hook/' . rawurlencode($this->historyHookAddress());
    }

    /**
     * historyCsvHookUrl
     *
     * Ermittelt die URL für den CSV-Export der Historie.
     *
     * Erweitert die History-WebHook-URL um den Parameter für den CSV-Download des aktuell geladenen Verlaufs.
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function historyCsvHookUrl(): string
    {
        return $this->historyHookUrl() . '?download=csv';
    }

    /**
     * historyHookToken
     *
     * Ermittelt das Sicherheitstoken des History-WebHooks.
     *
     * Liest ein vorhandenes Token aus dem Instanzattribut oder erzeugt und speichert bei Bedarf ein neues zufälliges Token.
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function historyHookToken(): string
    {
        $token = $this->ReadAttributeString('HistoryHookToken');
        if (preg_match('/^[a-f0-9]{32}$/', $token) === 1) {
            return $token;
        }

        try {
            $token = bin2hex(random_bytes(16));
        } catch (Throwable) {
            $token = substr(hash('sha256', $this->InstanceID . '|' . microtime(true) . '|' . mt_rand()), 0, 32);
        }

        $this->WriteAttributeString('HistoryHookToken', $token);
        return $token;
    }

    /**
     * acquireHistoryHookRateLimit
     *
     * Prüft das Rate-Limit des History-WebHooks.
     *
     * Verhindert zu schnell aufeinanderfolgende interaktive Verlaufsanfragen und reserviert bei Erfolg den aktuellen
     * Anfragezeitpunkt.
     *
     * @return bool True bei erfolgreicher beziehungsweise positiver Auswertung, sonst false
     */
    private function acquireHistoryHookRateLimit(): bool
    {
        $now = (int) round(microtime(true) * 1000);
        $last = (int) $this->GetBuffer('HistoryHookLastRequestMs');

        if ($last > 0 && ($now - $last) < self::HISTORY_HOOK_MIN_INTERVAL_MS) {
            return false;
        }

        $this->SetBuffer('HistoryHookLastRequestMs', (string) $now);
        return true;
    }

    /**
     * sendHistoryHookCorsHeaders
     *
     * Sendet die CORS-Header des History-WebHooks.
     *
     * Setzt die für eingebettete Webinhalte benötigten HTTP-Header, damit zulässige Anfragen aus der
     * Symcon-Visualisierung verarbeitet werden können.
     *
     * @return void Kein Rückgabewert
     */
    private function sendHistoryHookCorsHeaders(): void
    {
        // Web-content variables are rendered in an isolated iframe context.
        // The unguessable hook token is the authorization boundary; browser
        // credentials are intentionally not used for these requests.
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Accept');
        header('Access-Control-Max-Age: 600');
    }

    /**
     * sendHistoryHookResponse
     *
     * Sendet eine JSON-Antwort des History-WebHooks.
     *
     * Setzt HTTP-Status und Content-Type und liefert Erfolg, Meldung und aktualisierten Verlauf als JSON an die
     * Visualisierung zurück.
     *
     * @param int $statusCode Zu sendender HTTP-Statuscode
     * @param bool $success True für eine erfolgreiche WebHook-Antwort
     * @param string $notice Optionaler Hinweistext für die Visualisierung
     *
     * @return void Kein Rückgabewert
     */
    private function sendHistoryHookResponse(int $statusCode, bool $success, string $notice = ''): void
    {
        $this->sendHistoryHookCorsHeaders();
        http_response_code($statusCode);
        echo $this->encodeJson(
            [
                'success' => $success,
                'html'    => $this->buildHistoryVisualizationContent($notice),
                'notice'  => $notice
            ],
            '{"success":false,"html":"","notice":""}'
        );
    }

    /**
     * sendHistoryCsvDownload
     *
     * Sendet den historischen Verlauf als CSV-Datei.
     *
     * Erzeugt den CSV-Inhalt aus dem aktuellen Verlaufscache und übergibt ihn mit passenden Download-Headern an den
     * Client.
     *
     * @return void Kein Rückgabewert
     */
    private function sendHistoryCsvDownload(): void
    {
        if (!$this->ReadPropertyBoolean('HistoryEnabled')) {
            $this->SendPlainTextResponse(409, $this->Translate('Historical measurement trends are disabled.'));
            return;
        }

        $cache = $this->readHistoryVisualizationCache();
        $components = $cache['components'] ?? null;
        $series = $cache['series'] ?? null;
        $preset = $cache['presetDefinition'] ?? null;

        if (!is_array($components) || !is_array($series) || !is_array($preset)) {
            $this->SendPlainTextResponse(404, $this->Translate('Historical data has not been loaded yet.'));
            return;
        }

        try {
            [$filename, $csv] = $this->buildHistoryCsvExport($components, $series, $preset, (int) ($cache['updated'] ?? 0));
            SymconCsvExportHelper::sendDownload($filename, $csv);
        } catch (Throwable $exception) {
            $this->DebugFlowException(__FUNCTION__, __LINE__, $exception);
            $this->SendPlainTextResponse(500, $this->Translate('The CSV export could not be created.'));
        }
    }

    /**
     * buildHistoryCsvExport
     *
     * Erstellt den CSV-Export des historischen Verlaufs.
     *
     * Überführt die aktuell geladenen Messreihen mit Station, Zeitpunkt, Komponente, Messperiode, Wert und Einheit in
     * das gemeinsame CSV-Exportformat.
     *
     * @param array<string, array<string, mixed>> $components Messkomponenten für die Verarbeitung
     * @param array<string, list<array{timestamp: int, value: float}>> $series Aufbereitete Messreihe beziehungsweise Liste von Messreihen
     * @param array<string, mixed> $preset Definition des ausgewählten Zeitraums
     * @param int $retrievedAt Gespeicherter Zeitpunkt des API-Abrufs
     *
     * @return array{0: string, 1: string} Aufbereitete Daten in der beschriebenen Struktur
     *
     * @throws \UnexpectedValueException Wenn geladene Daten nicht der erwarteten Struktur entsprechen
     */
    private function buildHistoryCsvExport(array $components, array $series, array $preset, int $retrievedAt = 0): array
    {
        $station = $this->readCachedStation();
        $stationCode = $this->stringValue($station['code'] ?? null, $this->ReadPropertyString('StationCode'));
        $stationName = $this->stringValue($station['name'] ?? null, $stationCode);
        $period = is_string($preset['period'] ?? null) ? $preset['period'] : '';
        $timezone = new DateTimeZone(self::HISTORY_TIMEZONE);
        $source = $this->blumeSourceMetadata($retrievedAt);

        $rows = [[
            $this->Translate('Station'),
            $this->Translate('Station code'),
            $this->Translate('Measurement time'),
            $this->Translate('Pollutant'),
            $this->Translate('Code'),
            $this->Translate('Measurement period'),
            $this->Translate('Value'),
            $this->Translate('Unit'),
            ...array_keys($source)
        ]];

        $measurements = [];
        foreach ($components as $core => $definition) {
            if (!is_string($core) || !is_array($definition)) {
                continue;
            }

            $caption = $this->Translate($this->stringValue($definition['caption'] ?? null, strtoupper($core)));
            $unit = $this->stringValue($definition['unit'] ?? null);
            $digits = is_int($definition['decimalPoints'] ?? null)
                ? max(0, min(6, $definition['decimalPoints']))
                : 2;

            $points = $series[$core] ?? [];
            if (!is_array($points)) {
                continue;
            }

            foreach ($points as $point) {
                if (!is_array($point)) {
                    continue;
                }
                $timestamp = is_int($point['timestamp'] ?? null) ? $point['timestamp'] : 0;
                $value = $point['value'] ?? null;
                if ($timestamp <= 0 || (!is_float($value) && !is_int($value))) {
                    continue;
                }

                $measurements[] = [
                    'timestamp' => $timestamp,
                    'core'      => $core,
                    'caption'   => $caption,
                    'unit'      => $unit,
                    'digits'    => $digits,
                    'value'     => (float) $value
                ];
            }
        }

        usort(
            $measurements,
            static fn (array $left, array $right): int => [$left['timestamp'], $left['core']] <=> [$right['timestamp'], $right['core']]
        );

        foreach ($measurements as $measurement) {
            $date = (new DateTimeImmutable('@' . $measurement['timestamp']))->setTimezone($timezone);
            $rows[] = [
                SymconCsvExportHelper::safeText($stationName),
                SymconCsvExportHelper::safeText($stationCode),
                $date->format('Y-m-d H:i:s'),
                SymconCsvExportHelper::safeText($measurement['caption']),
                strtoupper($measurement['core']),
                $period,
                SymconCsvExportHelper::formatNumber($measurement['value'], $measurement['digits']),
                SymconCsvExportHelper::safeText($measurement['unit']),
                ...array_values($source)
            ];
        }

        if (count($rows) === 1) {
            throw new UnexpectedValueException('No history values are available for CSV export.');
        }

        $firstTimestamp = $measurements[0]['timestamp'];
        $lastTimestamp = $measurements[count($measurements) - 1]['timestamp'];
        $filename = sprintf(
            'LMNB_%s_History_%s_%s_%s.csv',
            $stationCode !== '' ? $stationCode : (string) $this->InstanceID,
            (new DateTimeImmutable('@' . $firstTimestamp))->setTimezone($timezone)->format('Ymd_Hi'),
            (new DateTimeImmutable('@' . $lastTimestamp))->setTimezone($timezone)->format('Ymd_Hi'),
            $period !== '' ? $period : 'values'
        );

        return [$filename, SymconCsvExportHelper::render($rows)];
    }

    /**
     * setElementProperties
     *
     * Setzt Eigenschaften eines Formularelements.
     *
     * Sucht das benannte Element im Konfigurationsformular und überschreibt die angegebenen Eigenschaften mit den
     * Laufzeitwerten.
     *
     * @param array<string, mixed> $form Konfigurationsformular als Array
     * @param string $name Name des zu verarbeitenden Elements
     * @param array<string, mixed> $properties Zu setzende Eigenschaften des Formular- oder Aktionselements
     *
     * @return void Kein Rückgabewert
     *
     * @throws \UnexpectedValueException Wenn geladene Daten nicht der erwarteten Struktur entsprechen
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
     * updateElementProperties
     *
     * Aktualisiert Eigenschaften eines Formularelements.
     *
     * Ändert Eigenschaften eines bereits geöffneten Formularelements über UpdateFormField, ohne das gesamte Formular
     * neu zu laden.
     *
     * @param array<int, mixed> $elements Liste der zu durchsuchenden Formularelemente
     * @param string $name Name des zu verarbeitenden Elements
     * @param array<string, mixed> $properties Zu setzende Eigenschaften des Formular- oder Aktionselements
     *
     * @return bool True bei erfolgreicher beziehungsweise positiver Auswertung, sonst false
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
     * setActionProperties
     *
     * Setzt Eigenschaften eines Aktionsbereichs.
     *
     * Sucht die benannte Aktion im Konfigurationsformular und überschreibt die angegebenen Eigenschaften mit den
     * Laufzeitwerten.
     *
     * @param array<string, mixed> $form Konfigurationsformular als Array
     * @param string $name Name des zu verarbeitenden Elements
     * @param array<string, mixed> $properties Zu setzende Eigenschaften des Formular- oder Aktionselements
     *
     * @return void Kein Rückgabewert
     *
     * @throws \UnexpectedValueException Wenn geladene Daten nicht der erwarteten Struktur entsprechen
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
     * setActionElementProperties
     *
     * Setzt Eigenschaften eines Elements innerhalb einer Aktion.
     *
     * Sucht ein untergeordnetes Element im angegebenen Aktionsbereich und aktualisiert dessen Eigenschaften in der
     * Formularstruktur.
     *
     * @param array<string, mixed> $form Konfigurationsformular als Array
     * @param string $name Name des zu verarbeitenden Elements
     * @param array<string, mixed> $properties Zu setzende Eigenschaften des Formular- oder Aktionselements
     *
     * @return void Kein Rückgabewert
     *
     * @throws \UnexpectedValueException Wenn geladene Daten nicht der erwarteten Struktur entsprechen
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

    /**
     * refreshDataStatus
     *
     * Berechnet den Datenstatus aus den gespeicherten Messwertzuständen neu.
     *
     * Liest die komponentenbezogenen Zustände, ermittelt fehlende oder veraltete Werte und schreibt den
     * zusammengefassten Stationsstatus.
     *
     * @param bool $sendNotifications True, wenn bei der Auswertung Benachrichtigungen versendet werden dürfen
     *
     * @return bool True bei erfolgreicher beziehungsweise positiver Auswertung, sonst false
     */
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

    /**
     * loadContextFromApi
     *
     * Lädt Stations- und Komponentenmetadaten über die API.
     *
     * Ruft die benötigten Kontextdaten vom LMNB-API-Splitter ab, speichert sie im Cache und liefert Station sowie
     * Komponentenbeschreibungen zurück.
     *
     * @param string $stationCode Code der Berliner Messstation
     * @param bool $suppressInterfaceWarnings True, wenn vorübergehende Parent-Interfacefehler nicht protokolliert werden sollen
     *
     * @return array{0: array<string, mixed>, 1: list<array<string, mixed>>} Aufbereitete Daten in der beschriebenen Struktur
     *
     * @throws \UnexpectedValueException Wenn geladene Daten nicht der erwarteten Struktur entsprechen
     */
    private function loadContextFromApi(string $stationCode, bool $suppressInterfaceWarnings = false): array
    {
        $stationData = $this->requestApi('GetStation', $stationCode, [], $suppressInterfaceWarnings);
        $stationRetrievedAt = time();
        $station = $this->normalizeStation($stationData, $stationCode);

        $componentData = $this->requestApi('GetComponents', null, [], $suppressInterfaceWarnings);
        $station['blumeRetrievedAt'] = [$stationRetrievedAt, time()];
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
     * requestApi
     *
     * Ruft Daten über den LMNB-API-Splitter ab.
     *
     * Delegiert Transport und Antwortvalidierung an den gemeinsamen API-Client und ergänzt modulspezifische Prüfungen.
     *
     * @param string $command Auszuführender API-Befehl
     * @param ?string $code Optionaler API- oder Stationscode
     * @param array $parameters Zusätzliche Parameter für die Verarbeitung
     * @param bool $suppressInterfaceWarnings True, wenn vorübergehende Parent-Interfacefehler nicht protokolliert werden sollen
     *
     * @return array<string, mixed>|list<array<string, mixed>> Aufbereitete Daten in der beschriebenen Struktur
     * @throws \Throwable Unveränderte Weitergabe einer Ausnahme des ursprünglichen Ablaufs
     */
    private function requestApi(
        string $command,
        ?string $code = null,
        array $parameters = [],
        bool $suppressInterfaceWarnings = false
    ): array {
        $debugFlowResult = null;
        $debugFlowFailed = false;
        $this->DebugFlowStart(__FUNCTION__, __LINE__);
        try {
            return $debugFlowResult = $this->requestLmnbApi($command, $code, $parameters, $suppressInterfaceWarnings);
        } catch (\Throwable $debugFlowException) {
            $debugFlowFailed = true;
            $this->DebugFlowException(__FUNCTION__, __LINE__, $debugFlowException);
            throw $debugFlowException;
        } finally {
            $this->DebugFlowEnd(__FUNCTION__, __LINE__, $debugFlowResult, $debugFlowFailed, false);
        }
    }

    /**
     * normalizeStation
     *
     * Normalisiert einen Stationsdatensatz.
     *
     * Vereinheitlicht die von der API gelieferten Stationsfelder und stellt die für Konfiguration, Variablen und
     * Visualisierung benötigten Standardwerte bereit.
     *
     * @param array<string, mixed>|list<array<string, mixed>> $stationData Geladene Stationsdaten der Berliner Luftdaten-API
     * @param string $stationCode Code der Berliner Messstation
     *
     * @return array<string, mixed> Aufbereitete Daten in der beschriebenen Struktur
     *
     * @throws \UnexpectedValueException Wenn geladene Daten nicht der erwarteten Struktur entsprechen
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
     * applyStationContext
     *
     * Übernimmt Stations- und Komponenteninformationen in die Instanz.
     *
     * Aktualisiert Stationsmetadaten, Komponentenauswahl, Variablen und Informationsdarstellung anhand der geladenen API-Daten.
     *
     * @param array<string, mixed> $station Metadaten der Messstation
     * @param list<array<string, mixed>> $componentDefinitions Definitionen der Messkomponenten
     *
     * @return void Kein Rückgabewert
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
     * buildAvailableComponents
     *
     * Erstellt die Liste der verfügbaren Messkomponenten.
     *
     * Verknüpft die Stationsmetadaten mit den Komponentenbeschreibungen und bereitet die auswählbaren Komponenten für
     * das Konfigurationsformular auf.
     *
     * @param array<string, mixed> $station Metadaten der Messstation
     * @param list<array<string, mixed>> $componentDefinitions Definitionen der Messkomponenten
     *
     * @return array<string, array<string, mixed>> Aufbereitete Daten in der beschriebenen Struktur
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
            static function (string $left, string $right): int
            {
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
     * componentMetadataByCore
     *
     * Ordnet Komponentenmetadaten nach Kerncode.
     *
     * Bereitet die Komponentenbeschreibungen so auf, dass sie über ihren LMNB-Kerncode schnell für Variablen, Warnungen und Visualisierungen verfügbar sind.
     *
     * @param list<array<string, mixed>> $componentDefinitions Definitionen der Messkomponenten
     *
     * @return array<string, array<string, mixed>> Aufbereitete Daten in der beschriebenen Struktur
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
     * resolveSelectedComponents
     *
     * Ermittelt die wirksame Messkomponentenauswahl.
     *
     * Gleicht gespeicherte Auswahl und aktuell verfügbare Komponenten ab und liefert nur gültige, weiterhin
     * verwendbare Kerncodes zurück.
     *
     * @param array<string, array<string, mixed>> $availableComponents Verfügbare Messkomponenten der Station
     *
     * @return array<string, array<string, mixed>> Aufbereitete Daten in der beschriebenen Struktur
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
            $this->DebugFlowException(__FUNCTION__, __LINE__, $exception);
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
     * buildComponentRows
     *
     * Erstellt die Zeilen der Messkomponentenauswahl.
     *
     * Bereitet verfügbare Komponenten mit Bezeichnung, Einheit, Aktivstatus und Auswahlzustand für das
     * Konfigurationsformular auf.
     *
     * @param array<string, array<string, mixed>> $availableComponents Verfügbare Messkomponenten der Station
     *
     * @return list<array<string, mixed>> Aufbereitete Daten in der beschriebenen Struktur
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
     * selectedCoreMap
     *
     * Ermittelt die ausgewählten Messkomponenten.
     *
     * Liest die konfigurierte Komponentenauswahl und liefert sie als nach Kerncode indizierte Struktur für die weitere Verarbeitung.
     *
     * @return array<string, true> Aufbereitete Daten in der beschriebenen Struktur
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
     * resolveHistoryComponents
     *
     * Ermittelt die wirksame Auswahl für historische Verläufe.
     *
     * Gleicht die konfigurierte Historienauswahl mit den verfügbaren Komponenten ab und liefert die tatsächlich
     * abrufbaren Kerncodes zurück.
     *
     * @param array<string, array<string, mixed>> $availableComponents Verfügbare Messkomponenten der Station
     *
     * @return array<string, array<string, mixed>> Aufbereitete Daten in der beschriebenen Struktur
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
            $this->DebugFlowException(__FUNCTION__, __LINE__, $exception);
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
     * buildHistoryComponentRows
     *
     * Erstellt die Zeilen der Historienkomponentenauswahl.
     *
     * Bereitet die verfügbaren Komponenten und ihren Auswahlzustand für den Bereich der historischen Verläufe im
     * Konfigurationsformular auf.
     *
     * @param array<string, array<string, mixed>> $availableComponents Verfügbare Messkomponenten der Station
     *
     * @return list<array<string, mixed>> Aufbereitete Daten in der beschriebenen Struktur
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
     * buildWarningThresholdRows
     *
     * Erstellt die Zeilen der Schadstoff-Warnschwellen.
     *
     * Bereitet je auswählbarer Komponente Aktivierung, Grenzwert, Hysterese und Einheit für die Warnkonfiguration auf.
     *
     * @param array<string, array<string, mixed>> $selectedComponents Ausgewählte Kerncodes der Messkomponenten
     *
     * @return list<array<string, mixed>> Aufbereitete Daten in der beschriebenen Struktur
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
     * configuredWarningThresholdMap
     *
     * Ermittelt die konfigurierten Warnschwellen.
     *
     * Liest die Warnkonfiguration je Schadstoff und bereitet Grenzwert, Hysterese und Aktivierungszustand für die Auswertung auf.
     *
     * @return array<string, array{enabled: bool, threshold: float, hysteresis: float}> Aufbereitete Daten in der beschriebenen Struktur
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
            $this->DebugFlowException(__FUNCTION__, __LINE__, $exception);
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
     * maintainVariables
     *
     * Pflegt die Status-, Messwert- und Webinhalt-Variablen der Stationsinstanz.
     *
     * Registriert die festen Stationsvariablen sowie die aktuell ausgewählten Messkomponenten und entfernt
     * dynamische Messwertvariablen, die nach einer Konfigurationsänderung nicht mehr benötigt werden.
     *
     * @param array<string, array<string, mixed>> $selectedComponents Metadaten der aktuell ausgewählten Messkomponenten
     *
     * @return void Kein Rückgabewert
     *
     * @see \IPSModule::MaintainVariable()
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
            $this->DebugFlowWriteValue('StationActive', false, __FUNCTION__, __LINE__, true);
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
            $this->DebugFlowWriteValue('LastMeasurement', 0, __FUNCTION__, __LINE__, true);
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
            $this->DebugFlowWriteValue('LastSuccessfulUpdate', 0, __FUNCTION__, __LINE__, true);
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
            $this->DebugFlowWriteValue('DataStatus', self::DATA_STATUS_UNKNOWN, __FUNCTION__, __LINE__, true);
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
            $this->DebugFlowWriteValue('DataCurrent', false, __FUNCTION__, __LINE__, true);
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
            $this->DebugFlowWriteValue('MeasurementFault', false, __FUNCTION__, __LINE__, true);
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
            $this->DebugFlowWriteValue('LastMeasurementAge', -1, __FUNCTION__, __LINE__, true);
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
            $this->DebugFlowWriteValue('MissingComponents', '', __FUNCTION__, __LINE__, false);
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
            $this->DebugFlowWriteValue('WarningActive', false, __FUNCTION__, __LINE__, true);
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
            $this->DebugFlowWriteValue('ActiveWarningCount', 0, __FUNCTION__, __LINE__, true);
        }

        $created = $this->MaintainVariable(
            'WarningDetails',
            $this->Translate('Warning details'),
            VARIABLETYPE_STRING,
            $this->textPresentation(true),
            110,
            true
        );
        if ($created) {
            $this->DebugFlowWriteValue('WarningDetails', '', __FUNCTION__, __LINE__, false);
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
            $this->DebugFlowWriteValue('LastWarning', max(0, $this->ReadAttributeInteger('LastWarningNotification')), __FUNCTION__, __LINE__, false);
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
            $this->DebugFlowWriteValue(
                'StationInfoHtml',
                $this->renderStationInformationDocument(
                    $this->buildStationInformationPlaceholderContent(
                        $this->Translate('Station information has not been loaded yet.')
                    ),
                    false
                ),
                __FUNCTION__,
                __LINE__,
                false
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

    /**
     * maintainIPSViewVariables
     *
     * Pflegt die optionalen, getrennten IPSView-Webinhalte der Stationsinstanz.
     *
     * Die vorhandenen Variablen StationInfoHtml und HistoryHtml bleiben native Symcon-Ausgaben. Bei aktivierter
     * IPSView-Ausgabe werden zusätzliche WebContent-Variablen mit eigenständig gerendertem IPSView-Stil angelegt.
     *
     * @return void Kein Rückgabewert
     */
    private function maintainIPSViewVariables(): void
    {
        $stationPlaceholder = $this->buildStationInformationPlaceholderContent(
            $this->Translate('Station information has not been loaded yet.')
        );

        $enabled = $this->IsIPSViewHTMLPageEnabled();
        $this->MaintainIPSViewHTMLVariable(
            'IPSViewStationInfoHtml',
            $this->Translate('IPSView station information'),
            1000,
            $enabled ? $this->renderStationInformationDocument($stationPlaceholder, true) : '',
            true
        );
        $this->MaintainIPSViewHTMLVariable(
            'IPSViewHistoryHtml',
            $this->Translate('IPSView historical measurement trends'),
            1010,
            $enabled
                ? $this->buildHistoryEmptyHtml(
                    $this->Translate('Historical data has not been loaded yet.'),
                    true
                )
                : '',
            true
        );
    }

    /**
     * maintainHistoryVariables
     *
     * Pflegt die Variablen der historischen Verlaufsdarstellung.
     *
     * Legt Webinhalt und Zeitstempelvariablen abhängig von der Historienkonfiguration an, aktualisiert sie oder
     * entfernt nicht mehr benötigte Objekte.
     *
     * @return void Kein Rückgabewert
     */
    private function maintainHistoryVariables(): void
    {
        $maintain = $this->ReadPropertyBoolean('HistoryEnabled')
            || $this->VariableExists('HistoryHtml')
            || $this->VariableExists('HistoryLastUpdate');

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
            $this->DebugFlowWriteValue('HistoryHtml', $this->buildHistoryEmptyHtml($this->Translate('Historical data has not been loaded yet.')), __FUNCTION__, __LINE__, false);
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
            $this->DebugFlowWriteValue('HistoryLastUpdate', 0, __FUNCTION__, __LINE__, true);
        }
    }

    /**
     * dataStatusPresentation
     *
     * Erstellt die Darstellung für den Datenstatus.
     *
     * Erzeugt die native Symcon-Wertedarstellung für aktuelle, verzögerte, fehlende und gestörte Messdaten.
     *
     * @return array<string, mixed> Aufbereitete Daten in der beschriebenen Struktur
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
                'ColorValue'       => -1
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
     * measurementAgePresentation
     *
     * Erstellt die Darstellung für das Messwertalter.
     *
     * Erzeugt die native Symcon-Zahlendarstellung für das Alter eines Messwertes in Minuten.
     *
     * @return array<string, mixed> Aufbereitete Daten in der beschriebenen Struktur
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
                        'ColorValue'       => -1
                    ]
                ],
                '[]'
            )
        ];
    }

    /**
     * countPresentation
     *
     * Erstellt die Darstellung für eine Messwertanzahl.
     *
     * Liefert eine native Symcon-Wertedarstellung für nichtnegative Zählerwerte der Stationsinstanz.
     *
     * @return array<string, mixed> Aufbereitete Daten in der beschriebenen Struktur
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
     * measurementPresentation
     *
     * Erstellt die Darstellung für einen Messwert.
     *
     * Leitet Einheit, Nachkommastellen und Wertebereich aus der Komponentenbeschreibung ab und erzeugt die passende native Symcon-Präsentation.
     *
     * @param array<string, mixed> $definition Grenzwert- oder Komponentenbeschreibung für die Auswertung
     *
     * @return array<string, mixed> Aufbereitete Daten in der beschriebenen Struktur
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
     * buildRetainedVariableRows
     *
     * Erstellt die Liste beibehaltener Messwertvariablen.
     *
     * Bereitet vorhandene, aktuell nicht ausgewählte Messwertvariablen für die kontrollierte Beibehaltung oder
     * Löschung im Formular auf.
     *
     * @param array<string, array<string, mixed>> $availableComponents Verfügbare Messkomponenten der Station
     *
     * @return list<array<string, mixed>> Aufbereitete Daten in der beschriebenen Struktur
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
     * existingMeasurementVariables
     *
     * Ermittelt bereits vorhandene Messwertvariablen.
     *
     * Durchsucht die untergeordneten Objekte der Instanz und liefert die vorhandenen dynamischen Messwertvariablen nach Ident geordnet zurück.
     *
     * @return array<string, array{id: int, name: string}> Aufbereitete Daten in der beschriebenen Struktur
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
     * findLatestMeasurement
     *
     * Ermittelt den neuesten Messwert einer Komponente.
     *
     * Durchsucht die gelieferten Messreihen nach dem jüngsten gültigen Datensatz für den angeforderten Kerncode.
     *
     * @param array<string, mixed>|list<array<string, mixed>> $data Zu verarbeitende Datenstruktur
     * @param string $core Code der Kernkomponente
     *
     * @return array{value: float, timestamp: int}|null Aufbereitete Daten in der beschriebenen Struktur
     *
     * @throws \UnexpectedValueException Wenn geladene Daten nicht der erwarteten Struktur entsprechen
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
     * buildStationInformationElements
     *
     * Erstellt die Stationsinformationen für das Konfigurationsformular.
     *
     * Bereitet Name, Adresse, Typ, Messbeginn, EU-Code und weitere Metadaten als Anzeigeelemente der Stationsinstanz
     * auf.
     *
     * @param array<string, mixed> $station Metadaten der Messstation
     *
     * @return list<array<string, mixed>> Aufbereitete Daten in der beschriebenen Struktur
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

        $measuringStart = $this->FormatDate($station['measuringStart'] ?? null);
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

    /**
     * readCachedStation
     *
     * Liest die zwischengespeicherten Stationsmetadaten.
     *
     * Dekodiert das Stationsattribut und liefert einen gültigen Stationsdatensatz oder eine leere Struktur zurück.
     *
     * @return array Aufbereitete Daten in der beschriebenen Struktur
     */
    private function readCachedStation(): array
    {
        try {
            $station = json_decode($this->ReadAttributeString('StationMetadata'), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return [];
        }

        return is_array($station) && !array_is_list($station) ? $station : [];
    }

    /**
     * readCachedComponentDefinitions
     *
     * Liest die zwischengespeicherten Komponentenmetadaten.
     *
     * Dekodiert das Komponentenattribut und liefert die zuletzt erfolgreich geladenen Komponentenbeschreibungen
     * zurück.
     *
     * @return array Aufbereitete Daten in der beschriebenen Struktur
     */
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

    /**
     * readComponentMeasurementStates
     *
     * Liest die gespeicherten Zustände der Messkomponenten.
     *
     * Dekodiert die komponentenbezogenen Zeitstempel und Statuswerte aus dem Instanzattribut und normalisiert die
     * Struktur.
     *
     * @return array Aufbereitete Daten in der beschriebenen Struktur
     */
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
                'status'      => $status,
                'timestamp'   => $this->stateTimestamp($state),
                'retrievedAt' => (int) ($state['retrievedAt'] ?? 0)
            ];
        }

        return $result;
    }

    /**
     * writeComponentMeasurementStates
     *
     * Speichert die Zustände der Messkomponenten.
     *
     * Kodiert die komponentenbezogenen Zeitstempel und Statuswerte und schreibt sie in das zugehörige Instanzattribut.
     *
     * @param array<string, array{status: string, timestamp: int, retrievedAt: int}> $states Zu verarbeitende Warnzustände
     *
     * @return void Kein Rückgabewert
     */
    private function writeComponentMeasurementStates(array $states): void
    {
        $this->WriteAttributeString(
            'ComponentMeasurementStates',
            $this->encodeJson($states, '{}')
        );
    }

    /**
     * stateTimestamp
     *
     * Ermittelt den Zeitstempel eines Messzustands.
     *
     * Liest aus einer Zustandsstruktur den Messzeitpunkt und liefert bei fehlenden oder ungültigen Angaben den neutralen Zeitstempel zurück.
     *
     * @param mixed $state Gespeicherter Zustand einer Messkomponente
     *
     * @return int Ermittelter Ganzzahlwert
     */
    private function stateTimestamp(mixed $state): int
    {
        if (!is_array($state)) {
            return 0;
        }

        $timestamp = $state['timestamp'] ?? null;

        return is_int($timestamp) && $timestamp > 0 ? $timestamp : 0;
    }

    /**
     * evaluateMeasurementStatus
     *
     * Bewertet Aktualität und Vollständigkeit der Messwerte.
     *
     * Vergleicht die komponentenbezogenen Zeitstempel mit der konfigurierten Altersgrenze und ermittelt daraus
     * Gesamtstatus, Alter und fehlende Komponenten.
     *
     * @param array<string, array<string, mixed>> $selectedComponents Ausgewählte Kerncodes der Messkomponenten
     * @param array<string, array{status: string, timestamp: int}>|null $states Zu verarbeitende Warnzustände
     *
     * @return void Kein Rückgabewert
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
     * componentCaptionList
     *
     * Erstellt eine lesbare Liste von Komponentenbezeichnungen.
     *
     * Ordnet Kerncodes ihren bekannten Namen zu und fasst die resultierenden Bezeichnungen zu einer kompakten Textliste zusammen.
     *
     * @param list<string> $cores Liste der Kerncodes von Messkomponenten
     * @param array<string, array<string, mixed>> $components Messkomponenten für die Verarbeitung
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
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

    /**
     * markDataRetrievalFailure
     *
     * Markiert einen fehlgeschlagenen Messdatenabruf.
     *
     * Aktualisiert Datenstatus und Störungsvariablen und stößt bei aktivierter Option die Warnung für einen API-Abruffehler an.
     *
     * @param bool $sendNotifications True, wenn bei der Auswertung Benachrichtigungen versendet werden dürfen
     *
     * @return void Kein Rückgabewert
     */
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
                'status'      => 'api_error',
                'timestamp'   => $this->stateTimestamp($previousStates[$core] ?? null),
                'retrievedAt' => $previousStates[$core]['retrievedAt'] ?? 0
            ];
        }

        $this->writeComponentMeasurementStates($states);
        $this->evaluateMeasurementStatus($selectedComponents, $states);
        $this->evaluateWarnings($sendNotifications);
    }

    /**
     * setMeasurementStatusUnknown
     *
     * Setzt den Messdatenstatus auf unbekannt.
     *
     * Initialisiert die Statusvariablen mit neutralen Werten, solange noch keine belastbare Bewertung der Messdaten
     * möglich ist.
     *
     * @return void Kein Rückgabewert
     */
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

    /**
     * setMeasurementStatusValues
     *
     * Schreibt die berechneten Messdatenstatuswerte.
     *
     * Aktualisiert Datenstatus, Aktualitätsflag, Störungsflag, maximales Alter und fehlende Komponenten in den
     * Instanzvariablen.
     *
     * @param int $dataStatus Zusammengefasster Status der Messdaten
     * @param bool $dataCurrent True, wenn alle relevanten Messdaten ausreichend aktuell sind
     * @param bool $measurementFault True, wenn mindestens eine relevante Messung als gestört gilt
     * @param int $maximumAge Maximales Alter der relevanten Messwerte in Minuten
     * @param string $missingComponents Liste fehlender oder nicht verwertbarer Messkomponenten
     *
     * @return void Kein Rückgabewert
     */
    private function setMeasurementStatusValues(
        int $dataStatus,
        bool $dataCurrent,
        bool $measurementFault,
        int $maximumAge,
        string $missingComponents
    ): void {
        if ($this->VariableExists('DataStatus')) {
            $this->DebugFlowWriteValue('DataStatus', $dataStatus, __FUNCTION__, __LINE__, true);
        }
        if ($this->VariableExists('DataCurrent')) {
            $this->DebugFlowWriteValue('DataCurrent', $dataCurrent, __FUNCTION__, __LINE__, true);
        }
        if ($this->VariableExists('MeasurementFault')) {
            $this->DebugFlowWriteValue('MeasurementFault', $measurementFault, __FUNCTION__, __LINE__, true);
        }
        if ($this->VariableExists('LastMeasurementAge')) {
            $this->DebugFlowWriteValue('LastMeasurementAge', $maximumAge, __FUNCTION__, __LINE__, true);
        }
        if ($this->VariableExists('MissingComponents')) {
            $this->DebugFlowWriteValue('MissingComponents', $missingComponents, __FUNCTION__, __LINE__, false);
        }

        $this->refreshStationInformationHtml();
    }

    /**
     * setStationActive
     *
     * Aktualisiert den Aktivstatus der Station.
     *
     * Schreibt den von der API gemeldeten Aktiv- beziehungsweise Archivstatus in die zugehörige Statusvariable.
     *
     * @param bool $active Aktivstatus der Station
     *
     * @return void Kein Rückgabewert
     */
    private function setStationActive(bool $active): void
    {
        if ($this->VariableExists('StationActive')) {
            $this->DebugFlowWriteValue('StationActive', $active, __FUNCTION__, __LINE__, true);
        }

        $this->refreshStationInformationHtml();
    }

    /**
     * setLastMeasurement
     *
     * Speichert den Zeitpunkt des letzten Messwertes.
     *
     * Aktualisiert den jüngsten bekannten Messzeitpunkt der Station und erneuert anschließend die
     * Stationsinformationskarte.
     *
     * @param int $timestamp Unix-Zeitstempel
     *
     * @return void Kein Rückgabewert
     */
    private function setLastMeasurement(int $timestamp): void
    {
        if ($this->VariableExists('LastMeasurement')) {
            $this->DebugFlowWriteValue('LastMeasurement', $timestamp, __FUNCTION__, __LINE__, true);
        }
    }

    /**
     * setLastSuccessfulUpdate
     *
     * Speichert den Zeitpunkt der letzten erfolgreichen Aktualisierung.
     *
     * Schreibt den übergebenen Zeitstempel in die Statusvariable und aktualisiert anschließend die
     * Stationsinformationskarte.
     *
     * @param int $timestamp Unix-Zeitstempel
     *
     * @return void Kein Rückgabewert
     */
    private function setLastSuccessfulUpdate(int $timestamp): void
    {
        if ($this->VariableExists('LastSuccessfulUpdate')) {
            $this->DebugFlowWriteValue('LastSuccessfulUpdate', $timestamp, __FUNCTION__, __LINE__, true);
        }

        $this->refreshStationInformationHtml();
    }

    /**
     * setFreshnessTimer
     *
     * Setzt den Timer für die Aktualitätsprüfung.
     *
     * Aktiviert die regelmäßige Neubewertung des Messwertalters nur für aktive Stationen und deaktiviert sie bei
     * archivierten Stationen.
     *
     * @return void Kein Rückgabewert
     */
    private function setFreshnessTimer(): void
    {
        $station = $this->readCachedStation();
        $stationActive = ($station['active'] ?? false) === true;
        $this->SetTimerInterval(
            self::TIMER_FRESHNESS,
            $stationActive ? self::FRESHNESS_TIMER_INTERVAL_MS : 0
        );
    }

    /**
     * setHistoryTimer
     *
     * Setzt den Timer für historische Verläufe.
     *
     * Übernimmt das konfigurierte Aktualisierungsintervall der Historie und deaktiviert den Timer, wenn die
     * Verlaufsfunktion ausgeschaltet ist.
     *
     * @return void Kein Rückgabewert
     */
    private function setHistoryTimer(): void
    {
        if (!$this->ReadPropertyBoolean('HistoryEnabled')) {
            $this->SetTimerInterval(self::TIMER_HISTORY, 0);
            return;
        }

        $intervalMinutes = max(0, min(10080, $this->ReadPropertyInteger('HistoryUpdateInterval')));
        $this->SetTimerInterval(self::TIMER_HISTORY, $intervalMinutes * 60_000);
    }

    /**
     * measurementIdent
     *
     * Erzeugt den Variablen-Ident eines Messwertes.
     *
     * Normalisiert den Kerncode einer Messkomponente und bildet daraus einen stabilen Symcon-Ident für die zugehörige Messwertvariable.
     *
     * @param string $core Code der Kernkomponente
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function measurementIdent(string $core): string
    {
        $normalized = preg_replace('/[^A-Za-z0-9_]/', '_', strtoupper($core));

        return 'Measurement_' . ($normalized ?? strtoupper($core));
    }

    /**
     * isValidCode
     *
     * Prüft einen API- oder Stationscode.
     *
     * Akzeptiert nur nichtleere Codes aus Buchstaben, Ziffern, Unterstrich und Bindestrich, damit sie sicher in
     * API-Pfaden verwendet werden können.
     *
     * @param string $code Optionaler API- oder Stationscode
     *
     * @return bool True bei erfolgreicher beziehungsweise positiver Auswertung, sonst false
     */
    private function isValidCode(string $code): bool
    {
        return $code !== '' && preg_match('/^[A-Za-z0-9_-]+$/', $code) === 1;
    }

    /**
     * numericValue
     *
     * Liest einen numerischen Wert mit Fallback.
     *
     * Konvertiert gültige numerische Eingaben in eine Fließkommazahl und liefert andernfalls den angegebenen Standardwert zurück.
     *
     * @param mixed $value Zu verarbeitender Wert
     * @param float $default Standardwert für fehlende oder ungültige Daten
     *
     * @return float Ermittelter Fließkommawert
     */
    private function numericValue(mixed $value, float $default): float
    {
        return is_int($value) || is_float($value) ? (float) $value : $default;
    }

    /**
     * integerValue
     *
     * Liest einen Ganzzahlwert mit Fallback.
     *
     * Konvertiert gültige numerische Eingaben in eine Ganzzahl und liefert andernfalls den angegebenen Standardwert zurück.
     *
     * @param mixed $value Zu verarbeitender Wert
     * @param int $default Standardwert für fehlende oder ungültige Daten
     *
     * @return int Ermittelter Ganzzahlwert
     */
    private function integerValue(mixed $value, int $default): int
    {
        return is_int($value) ? $value : $default;
    }

    /**
     * synchronizeHistoryPresetSelection
     *
     * Synchronisiert Standard- und Laufzeitpreset der Historie.
     *
     * Übernimmt Änderungen am konfigurierten Standardzeitraum in die Laufzeitauswahl und verwirft nicht mehr gültige
     * Presets.
     *
     * @return void Kein Rückgabewert
     */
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

    /**
     * configuredHistoryPresetKey
     *
     * Ermittelt das konfigurierte Standardpreset der Historie.
     *
     * Liest die Instanzeigenschaft für den Standardzeitraum und stellt sicher, dass nur ein bekanntes Preset zurückgegeben wird.
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function configuredHistoryPresetKey(): string
    {
        $preset = $this->ReadPropertyString('HistoryPreset');

        return isset(self::HISTORY_PRESETS[$preset]) && $preset !== self::HISTORY_CUSTOM_PRESET
            ? $preset
            : 'lastweek';
    }

    /**
     * selectedHistoryPresetKey
     *
     * Ermittelt das aktuell ausgewählte Historienpreset.
     *
     * Liest die Laufzeitauswahl aus dem Attribut und fällt bei einer ungültigen Auswahl auf das konfigurierte Standardpreset zurück.
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function selectedHistoryPresetKey(): string
    {
        $preset = $this->ReadAttributeString('SelectedHistoryPreset');

        return isset(self::HISTORY_PRESETS[$preset]) ? $preset : $this->configuredHistoryPresetKey();
    }

    /**
     * historyPreset
     *
     * Liefert die Definition eines Historienpresets.
     *
     * Ermittelt anhand des Preset-Schlüssels Zeitraum, Aggregationsperiode und weitere Parameter für die historische Abfrage.
     *
     * @param ?string $presetKey Schlüssel des ausgewählten Zeitraums
     *
     * @return array{period: string, timespan: string, caption: string, buttonCaption: string} Aufbereitete Daten in der beschriebenen Struktur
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
     * historyRequestParameters
     *
     * Erstellt die API-Parameter für einen historischen Abruf.
     *
     * Überführt Preset oder freien Zeitraum in die von der Berliner Luftdaten-API erwarteten Start-, End- und Periodenparameter.
     *
     * @param string $presetKey Schlüssel des ausgewählten Zeitraums
     * @param array{period: string, timespan: string, caption: string, buttonCaption: string} $preset Definition des ausgewählten Zeitraums
     *
     * @return array<string, mixed> Aufbereitete Daten in der beschriebenen Struktur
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
     * customHistorySelection
     *
     * Liest den gespeicherten freien Historienzeitraum.
     *
     * Dekodiert die persistierte Laufzeitauswahl und liefert einen validierten Start-, End- und Periodenbereich zurück.
     *
     * @return array{startDate: string, startHour: int, endDate: string, endHour: int, period: string} Aufbereitete Daten in der beschriebenen Struktur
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

    /**
     * ensureCustomHistorySelectionStored
     *
     * Stellt eine gültige freie Historienauswahl sicher.
     *
     * Prüft das gespeicherte Attribut und legt bei fehlenden oder ungültigen Daten einen sinnvollen Standardzeitraum ab.
     *
     * @return void Kein Rückgabewert
     */
    private function ensureCustomHistorySelectionStored(): void
    {
        $this->writeCustomHistorySelection($this->customHistorySelection());
    }

    /**
     * writeCustomHistorySelection
     *
     * Speichert einen frei gewählten Historienzeitraum.
     *
     * Kodiert Start, Ende und Messperiode der validierten Auswahl und schreibt sie in das zugehörige Instanzattribut.
     *
     * @param array{startDate: string, startHour: int, endDate: string, endHour: int, period: string} $selection Ausgewählte Zeitraumkonfiguration
     *
     * @return void Kein Rückgabewert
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
     * decodeCustomHistorySelection
     *
     * Dekodiert und validiert einen freien Historienzeitraum.
     *
     * Prüft Datum, Stunde und Messperiode aus der übergebenen Nutzlast und liefert eine normalisierte Auswahlstruktur zurück.
     *
     * @param mixed $value Zu verarbeitender Wert
     *
     * @return array{startDate: string, startHour: int, endDate: string, endHour: int, period: string} Aufbereitete Daten in der beschriebenen Struktur
     *
     * @throws \InvalidArgumentException Bei ungültigen Eingabeparametern oder Aktionen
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
     * validateCustomHistoryRange
     *
     * Validiert einen frei gewählten Historienzeitraum.
     *
     * Prüft Reihenfolge, maximale Spannweite und zulässige Messperiode und weist ungültige oder zu große Abfragen
     * zurück.
     *
     * @param array{startDate: string, startHour: int, endDate: string, endHour: int, period: string} $selection Ausgewählte Zeitraumkonfiguration
     *
     * @return void Kein Rückgabewert
     *
     * @throws \InvalidArgumentException Bei ungültigen Eingabeparametern oder Aktionen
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

    /**
     * isIsoHistoryDate
     *
     * Prüft ein Datum im ISO-Format.
     *
     * Validiert, ob der übergebene Text exakt ein gültiges Kalenderdatum im Format YYYY-MM-DD beschreibt.
     *
     * @param string $value Zu verarbeitender Wert
     *
     * @return bool True bei erfolgreicher beziehungsweise positiver Auswertung, sonst false
     */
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

    /**
     * customHistoryDateTime
     *
     * Erzeugt einen Zeitpunkt für einen freien Historienbereich.
     *
     * Kombiniert ISO-Datum und Stunde zu einem validierten DateTimeImmutable-Objekt in der lokalen Zeitzone.
     *
     * @param string $date Kalenderdatum im Format YYYY-MM-DD
     * @param int $hour Stunde des Tages von 0 bis 23
     *
     * @return DateTimeImmutable Ergebnis von customHistoryDateTime
     *
     * @throws \InvalidArgumentException Bei ungültigen Eingabeparametern oder Aktionen
     */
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

    /**
     * apiHistoryDate
     *
     * Formatiert ein Datum für die historische API-Abfrage.
     *
     * Wandelt ein ISO-Datum in das von der Berliner Luftdaten-API erwartete Datumsformat um.
     *
     * @param string $isoDate Kalenderdatum im ISO-Format YYYY-MM-DD
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function apiHistoryDate(string $isoDate): string
    {
        return $this->customHistoryDateTime($isoDate, 0)->format('d.m.Y');
    }

    /**
     * normalizeHistoryRows
     *
     * Normalisiert historische API-Datensätze.
     *
     * Vereinheitlicht unterschiedliche Antwortformen der API und liefert eine flache Liste historischer Messdatensätze
     * zurück.
     *
     * @param array<string, mixed>|list<array<string, mixed>> $data Zu verarbeitende Datenstruktur
     *
     * @return list<array<string, mixed>> Aufbereitete Daten in der beschriebenen Struktur
     */
    private function normalizeHistoryRows(array $data): array
    {
        $rows = [];
        $this->collectHistoryRows($data, $rows);

        return $rows;
    }

    /**
     * collectHistoryRows
     *
     * Sammelt historische Messdatensätze rekursiv.
     *
     * Durchläuft verschachtelte API-Strukturen und übernimmt alle erkannten Messdatensätze in eine gemeinsame
     * Ergebnisliste.
     *
     * @param array<string, mixed>|list<array<string, mixed>> $value Zu verarbeitender Wert
     * @param list<array<string, mixed>> $rows Zu verarbeitende Datenzeilen
     *
     * @return void Kein Rückgabewert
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
     * buildHistorySeries
     *
     * Erstellt die historischen Messreihen.
     *
     * Ordnet normalisierte Messdatensätze den ausgewählten Komponenten zu und bereitet Zeitpunkte, Werte und Metadaten
     * für Diagramm und CSV-Export auf.
     *
     * @param list<array<string, mixed>> $rows Zu verarbeitende Datenzeilen
     * @param array<string, array<string, mixed>> $components Messkomponenten für die Verarbeitung
     * @param string $period Mess- oder Aggregationsperiode
     *
     * @return array<string, list<array{timestamp: int, value: float}>> Aufbereitete Daten in der beschriebenen Struktur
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
     * evaluateWarnings
     *
     * Bewertet warnings.
     *
     * Analysiert die Eingangsdaten und leitet daraus den benötigten Zustand ab.
     *
     * @param bool $sendNotifications True, wenn bei der Auswertung Benachrichtigungen versendet werden dürfen
     *
     * @return void Kein Rückgabewert
     */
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
     * buildCurrentWarningStates
     *
     * Erstellt die aktuellen Warnzustände der Übersicht.
     *
     * Bewertet LQI-Schwelle und gestufte Überschreitungskriterien und erzeugt daraus die persistierbare
     * Zustandsstruktur für Warnung, Eskalation und Entwarnung.
     *
     * @param array<string, array<string, mixed>> $previousStates Zuvor gespeicherte Warnzustände
     *
     * @return array<string, array{detail: string, notifiedAt: int, type: string}> Aufbereitete Daten in der beschriebenen Struktur
     */
    private function buildCurrentWarningStates(array $previousStates): array
    {
        $warnings = [];
        $dataStatus = $this->GetIntegerVariableValueByIdent('DataStatus', null, self::DATA_STATUS_UNKNOWN);
        $maximumAge = $this->GetIntegerVariableValueByIdent('LastMeasurementAge', null, -1);
        $missingComponents = $this->GetStringVariableValueByIdent('MissingComponents');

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
     * sendWarningStateNotification
     *
     * Sendet eine Benachrichtigung zu Stationswarnungen.
     *
     * Fasst Schadstoff- und Datenstatuswarnungen zu Titel und Meldung zusammen, protokolliert sie und übermittelt sie
     * an die konfigurierte Visualisierung.
     *
     * @param array<string, array<string, mixed>> $states Zu verarbeitende Warnzustände
     * @param bool $recovery True für eine Entwarnung, false für eine Warnmeldung
     * @param bool $reminder True, wenn die Meldung als wiederholte Erinnerung versendet wird
     *
     * @return void Kein Rückgabewert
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

    /**
     * warningStationName
     *
     * Ermittelt den Stationsnamen für Warnmeldungen.
     *
     * Verwendet den bekannten Stationsnamen und fällt bei fehlenden Metadaten auf den Stationscode oder eine neutrale Bezeichnung zurück.
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function warningStationName(): string
    {
        $station = $this->readCachedStation();
        return $this->stringValue(
            $station['name'] ?? null,
            $this->ReadPropertyString('StationCode')
        );
    }

    /**
     * measurementVariableValue
     *
     * Liest den aktuellen Wert einer Messkomponente.
     *
     * Ermittelt die Messwertvariable über den Kerncode und liefert ihren numerischen Wert oder null, wenn kein gültiger Wert vorhanden ist.
     *
     * @param string $core Code der Kernkomponente
     *
     * @return ?float Ermittelter Fließkommawert
     */
    private function measurementVariableValue(string $core): ?float
    {
        $value = $this->GetVariableValueByIdent($this->measurementIdent($core));
        return is_int($value) || is_float($value) ? (float) $value : null;
    }

    /**
     * DesignerGuide
     *
     * Erzeugt die Farbzuordnung für die gewählte Ausgabe.
     *
     * Die Grafik verwendet Beispieldaten und die übersetzten Feldnamen des Formulars.
     *
     * @param bool $ipsView Ausgabe für IPSView wählen
     * @param array $style Formularfelder der gewählten Ausgabe
     * @return array Farbkarte mit nummerierter Legende
     */
    private function DesignerGuide(bool $ipsView, array $style): array
    {
        $drawing = <<<'SVG'
        <rect x="10" y="12" width="460" height="297" rx="14" fill="#eaf1f7"/>
        <path d="M37 52h123" stroke="#1b3959" stroke-width="12"/>
        <rect x="30" y="82" width="420" height="84" rx="9" fill="#b4c3d1"/>
        <rect x="25" y="78" width="420" height="84" rx="9" fill="white" stroke="#a3b8c5" stroke-width="2"/>
        <path d="M45 110h86" stroke="#4c6484" stroke-width="9"/>
        <rect x="25" y="183" width="420" height="109" rx="8" fill="#fff"/>
        <path d="M42 216h382M42 249h382" stroke="#a9bbcc" stroke-width="2"/>
        <text x="44" y="144" font-size="16" fill="#314865">PM10</text>
        <rect x="240" y="94" width="180" height="53" rx="6" fill="#dbeaf3"/>
        <circle cx="264" cy="121" r="13" fill="#208562"/><circle cx="322" cy="121" r="13" fill="#b37810"/><circle cx="380" cy="121" r="13" fill="#bc4046"/>
        <path d="M42 259L124 233 195 248 251 205 302 234 412 201" fill="none" stroke="#2474ab" stroke-width="5"/>
        <rect x="204" y="34" width="72" height="36" rx="7" fill="#b6def2"/>
        <text x="216" y="58" font-size="15" fill="#284c66">24 h</text><text x="302" y="58" font-size="15" fill="#586b7a">7 d</text>
        <path d="M46 278h91" stroke="#2562ad" stroke-width="5"/>
        SVG;
        return $this->VisualizationDesignerColorGuide(
            $ipsView,
            $style,
            'The tile shows measurement history. Station details and history also use these colors in the corresponding WebContent outputs. Status thresholds remain unchanged.',
            $drawing,
            $ipsView ? static::IPSVIEW_DESIGNER_AREAS : static::TILE_DESIGNER_AREAS
        );
    }

    /**
     * RefreshVisuToolkitPages
     *
     * Aktualisiert gespeicherte HTML-Ausgaben nach einer Farbänderung.
     *
     * Die interaktive Kachel empfängt ihre Farben über eine separate Nachricht.
     *
     * @param bool $tile Änderung der Kachelfarben.
     * @param bool $ipsView Änderung der IPSView-Farben.
     * @return void
     */
    private function RefreshVisuToolkitPages(bool $tile, bool $ipsView): void
    {
        if ($tile || $ipsView) {
            $this->refreshStationInformationHtml();
            $this->refreshHistoryHtmlDocument();
        }
    }
}
