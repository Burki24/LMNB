<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/helper/VisuToolkitHelper.php';

require_once __DIR__ . '/../libs/helper/DebugFlowHelper.php';

use Burki24\SymconModuleHelper\ConfigurationFormHelper;
use Burki24\SymconModuleHelper\HttpResponseHelper;
use Burki24\SymconModuleHelper\IPSViewHTMLPageHelper;
use Burki24\SymconModuleHelper\IPSViewStyleHelper;
use Burki24\SymconModuleHelper\VariablePresentationHelper;
use Burki24\SymconModuleHelper\VisualizationAssetHelper;
use Burki24\SymconModuleHelper\VisualizationThemeConfigurationHelper;

require_once __DIR__ . '/../libs/helper/ConfigurationFormHelper.php';
require_once __DIR__ . '/../libs/helper/VariablePresentationHelper.php';
require_once __DIR__ . '/../libs/helper/VisualizationAssetHelper.php';
require_once __DIR__ . '/../libs/helper/HttpResponseHelper.php';
require_once __DIR__ . '/../libs/helper/IPSViewHTMLPageHelper.php';
require_once __DIR__ . '/../libs/helper/IPSViewStyleHelper.php';
require_once __DIR__ . '/../libs/helper/VisualizationThemeConfigurationHelper.php';
require_once __DIR__ . '/../libs/export/SymconCsvExport.php';
require_once __DIR__ . '/../libs/module/LMNBModuleSupport.php';
require_once __DIR__ . '/visualization/LMNBOverviewVisualization.php';

class LMNBUebersicht extends IPSModuleStrict
{
    use \Burki24\SymconModuleHelper\VisuToolkitHelper;

    use LMNBDebugSupport;

    use LMNBOverviewVisualization;
    use LMNBConnectedApiClientSupport;
    use LMNBWarningSupport;
    use LMNBValueSupport;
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
        'Accent'      => [414, 57, 'Report download button'],
        'Information' => [52, 226, 'Notice marker and source links'],
        'Success'     => [145, 134, 'Values within the permitted range'],
        'Warning'     => [338, 128, 'Warning notices and approaching limits'],
        'Danger'      => [397, 128, 'Errors and exceeded limits']
    ];

    protected const IPSVIEW_DESIGNER_AREAS = [
        'Text'                      => [154, 52, 'Values and card text'],
        'ViewBackground'            => [424, 28, 'Background around the content'],
        'ControlBackground'         => [207, 89, 'Card surfaces'],
        'LabelText'                 => [72, 110, 'Field labels'],
        'Border'                    => [25, 139, 'Card outlines'],
        'Line'                      => [396, 216, 'Chart grid and dividers'],
        'Shadow'                    => [449, 164, 'Card shadow'],
        'ControlInactiveBackground' => [255, 134, 'Background of progress bars'],
        'TextInactive'              => [189, 232, 'Neutral status badges'],
        'Accent'                    => [414, 57, 'Report download button'],
        'Information'               => [52, 226, 'Notice marker and source links'],
        'Positive'                  => [145, 134, 'Values within the permitted range'],
        'Warning'                   => [338, 128, 'Warning notices and approaching limits'],
        'Critical'                  => [397, 128, 'Errors and exceeded limits']
    ];

    private const DATA_ID_REQUEST = '{557422BE-DD43-4EFC-B878-BD306B54760C}';
    private const API_MODULE_ID = '{A2F92398-74FD-4796-888A-64C2837EC5BE}';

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

    private const REPORT_TIMEZONE = 'Europe/Berlin';
    private const REPORT_HOOK_PREFIX = 'lmnb-report-';

    private const WARNING_KEY_LQI = 'lqi:berlin';
    private const WARNING_TITLE_MAX_LENGTH = 32;
    private const WARNING_TEXT_MAX_LENGTH = 256;

    private const EXCEEDANCE_SEVERITY_APPROACHING = 1;
    private const EXCEEDANCE_SEVERITY_CRITICAL = 2;
    private const EXCEEDANCE_SEVERITY_REACHED = 3;
    private const EXCEEDANCE_SEVERITY_EXCEEDED = 4;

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

            $this->RegisterPropertyInteger('UpdateInterval', 15);
            $this->RegisterIPSViewHTMLPageProperties();
            $this->RegisterIPSViewStyleProperties();
            $this->RegisterVisualizationThemeProperties();
            $this->RegisterPropertyBoolean('ReportsEnabled', true);
            $this->RegisterPropertyBoolean('DailyReportEnabled', true);
            $this->RegisterPropertyBoolean('MonthlyReportEnabled', true);
            $this->RegisterPropertyInteger('ReportUpdateHour', 6);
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

            $this->RegisterAttributeString('DailyReportKey', '');
            $this->RegisterAttributeString('MonthlyReportKey', '');
            $this->RegisterAttributeString('DailyReportData', '{}');
            $this->RegisterAttributeString('MonthlyReportData', '{}');
            $this->RegisterAttributeString('ReportConfigurationSignature', '');
            $this->RegisterAttributeString('ReportHookToken', '');
            $this->registerReportHook();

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
                $this->refreshOverviewVisualizationPages();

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
                    $this->SetTimerInterval(self::TIMER_PARENT_CONNECTION, 0);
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
     *
     * @throws \InvalidArgumentException Bei ungültigen Eingabeparametern oder Aktionen
     */
    public function RequestAction(string $Ident, mixed $Value): void
    {
        $debugFlowResult = null;
        $debugFlowFailed = false;
        $this->DebugFlowStart(__FUNCTION__, __LINE__, ['Aktion' => $Ident]);
        try {
            $this->DebugFlowEvent(__FUNCTION__, __LINE__, 'AKTION', 'Bedienaktion angefordert; übergebene Nutzdaten bleiben geschützt.', ['Aktion' => $Ident]);
            switch ($Ident) {
                case self::ACTION_PARENT_CONNECTION:
                    $this->SetTimerInterval(self::TIMER_PARENT_CONNECTION, 0);
                    $this->initializeParentConnection();
                    break;

                default:
                    throw new InvalidArgumentException('Invalid action: ' . $Ident);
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
            $this->registerReportHook();
            $this->RegisterMessage(0, IPS_KERNELSTARTED);
            $this->ApplyVisuToolkit();
            $this->RegisterMessage($this->InstanceID, FM_CONNECT);
            $this->RegisterMessage($this->InstanceID, FM_DISCONNECT);
            $this->RegisterMessage($this->InstanceID, IM_CONNECT);
            $this->RegisterMessage($this->InstanceID, IM_DISCONNECT);

            $this->SetTimerInterval(self::TIMER_UPDATE, 0);
            $this->SetTimerInterval(self::TIMER_PARENT_CONNECTION, 0);
            $this->SetSummary('Berlin');
            $this->maintainVariables();
            $this->maintainIPSViewVariables();
            $this->synchronizeReportConfiguration();
            $this->refreshOverviewVisualizationPages();

            if (!$this->ReadPropertyBoolean('WarningsEnabled')) {
                $this->clearWarningState();
            }

            // During kernel start and repository/module updates the parent interface can
            // temporarily be unavailable although the connection ID already exists.
            // Never communicate with the parent from ApplyChanges itself. Initialization
            // is deferred until KR_READY and after the data-flow interface has reconnected.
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
     * Erzeugt das Konfigurationsformular einschließlich der gemeinsamen IPSView-Stileinstellungen.
     *
     * Lädt die statische Modulkonfiguration, fügt den zentral übersetzten IPSView-Stilbereich ein und liefert bei
     * einem unerwarteten Fehler ein gültiges leeres Ersatzformular zurück.
     *
     * @return string JSON-kodiertes Konfigurationsformular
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
                if (isset($form['elements']) && is_array($form['elements'])) {
                    $this->InsertIPSViewHTMLPageFormItems(
                        $form['elements'],
                        description: $this->Translate(
                            'When enabled, separate IPSView variables are created for notices, exceedances, pollutant comparisons, the component catalog and reports. The existing Web Content variables keep the native Symcon design.'
                        )
                    );
                    $this->InsertVisualizationDesigners($form['elements'], $this->DesignerGuide(...));
                }

                $form = $this->VisuToolkitForm($form);
                return $debugFlowResult = $this->EncodeConfigurationForm($form);
            } catch (Throwable $exception) {
                $this->DebugFlowException(__FUNCTION__, __LINE__, $exception);

                return $debugFlowResult = $this->EncodeConfigurationForm([
                    'elements' => [],
                    'actions'  => [],
                    'status'   => []
                ]);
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
     * UpdateOverviewMessage
     *
     * Aktualisiert die Übersicht und liefert einen Ergebnistext.
     *
     * Startet eine sofortige Aktualisierung der berlinweiten Übersicht und gibt eine übersetzte Erfolgs- oder
     * Fehlermeldung für das Konfigurationsformular zurück.
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     * @throws \Throwable Unveränderte Weitergabe einer Ausnahme des ursprünglichen Ablaufs
     */
    public function UpdateOverviewMessage(): string
    {
        $debugFlowResult = null;
        $debugFlowFailed = false;
        $this->DebugFlowStart(__FUNCTION__, __LINE__);
        try {
            return $debugFlowResult = $this->UpdateOverview()
                ? $this->Translate('Overview updated successfully.')
                : $this->Translate('The overview could not be updated. Please check the module status and debug output.');
        } catch (\Throwable $debugFlowException) {
            $debugFlowFailed = true;
            $this->DebugFlowException(__FUNCTION__, __LINE__, $debugFlowException);
            throw $debugFlowException;
        } finally {
            $this->DebugFlowEnd(__FUNCTION__, __LINE__, $debugFlowResult, $debugFlowFailed, false);
        }
    }

    /**
     * UpdateReportsMessage
     *
     * Aktualisiert die Berichte und liefert einen Ergebnistext.
     *
     * Prüft die Berichtskonfiguration, startet eine sofortige Neuerzeugung der aktivierten Berichte und gibt eine
     * übersetzte Rückmeldung zurück.
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     * @throws \Throwable Unveränderte Weitergabe einer Ausnahme des ursprünglichen Ablaufs
     */
    public function UpdateReportsMessage(): string
    {
        $debugFlowResult = null;
        $debugFlowFailed = false;
        $this->DebugFlowStart(__FUNCTION__, __LINE__);
        try {
            if (!$this->ReadPropertyBoolean('ReportsEnabled')) {
                return $debugFlowResult = $this->Translate('Daily and monthly reports are disabled.');
            }

            if (!$this->ReadPropertyBoolean('DailyReportEnabled') && !$this->ReadPropertyBoolean('MonthlyReportEnabled')) {
                return $debugFlowResult = $this->Translate('No report type is enabled.');
            }

            return $debugFlowResult = $this->UpdateReports()
                ? $this->Translate('Daily and monthly reports updated successfully.')
                : $this->Translate('The reports could not be updated completely. Please check the debug output.');
        } catch (\Throwable $debugFlowException) {
            $debugFlowFailed = true;
            $this->DebugFlowException(__FUNCTION__, __LINE__, $debugFlowException);
            throw $debugFlowException;
        } finally {
            $this->DebugFlowEnd(__FUNCTION__, __LINE__, $debugFlowResult, $debugFlowFailed, false);
        }
    }

    /**
     * UpdateReports
     *
     * Aktualisiert Tages- und Monatsberichte.
     *
     * Erzeugt die aktivierten Berichte unabhängig von der regulären Fälligkeitsprüfung neu.
     *
     * @return bool True bei erfolgreicher beziehungsweise positiver Auswertung, sonst false
     * @throws \Throwable Unveränderte Weitergabe einer Ausnahme des ursprünglichen Ablaufs
     */
    public function UpdateReports(): bool
    {
        $debugFlowResult = null;
        $debugFlowFailed = false;
        $this->DebugFlowStart(__FUNCTION__, __LINE__);
        try {
            if (!$this->ReadPropertyBoolean('ReportsEnabled')) {
                return $debugFlowResult = false;
            }

            if (!$this->isParentReadyForRequests()) {
                $this->SetStatus(self::STATUS_PARENT_MISSING);
                return $debugFlowResult = false;
            }

            try {
                $stationData = $this->requestApi('GetStations');
                $stationRetrievedAt = time();

                return $debugFlowResult = $this->updateReportsIfDue($stationData, $stationRetrievedAt, true);
            } catch (Throwable $exception) {
                $this->DebugFlowException(__FUNCTION__, __LINE__, $exception);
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
                return $debugFlowResult = $this->Translate('Overview warnings are disabled.');
            }

            $visualizationID = $this->ReadPropertyInteger('WarningVisualizationID');
            if ($visualizationID <= 0 || !IPS_InstanceExists($visualizationID)) {
                return $debugFlowResult = $this->Translate('No valid tile visualization has been selected.');
            }

            $sent = $this->postWarningNotification(
                $this->Translate('LMNB test'),
                $this->Translate('Test notification for the Berlin air-quality overview.'),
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
     * UpdateOverview
     *
     * Aktualisiert die berlinweite Luftqualitätsübersicht.
     *
     * Ruft LQI-, Stations-, Meldungs- und Überschreitungsdaten ab und schreibt daraus die Status- und HTML-Ausgaben.
     *
     * @return bool True bei erfolgreicher beziehungsweise positiver Auswertung, sonst false
     * @throws \Throwable Unveränderte Weitergabe einer Ausnahme des ursprünglichen Ablaufs
     */
    public function UpdateOverview(): bool
    {
        $debugFlowResult = null;
        $debugFlowFailed = false;
        $this->DebugFlowStart(__FUNCTION__, __LINE__);
        try {
            if (!$this->isParentReadyForRequests()) {
                $this->SetStatus(self::STATUS_PARENT_MISSING);
                return $debugFlowResult = false;
            }

            try {
                $stationData = $this->requestApi('GetStations');
                $stationRetrievedAt = time();
                $lqiData = $this->requestApi('GetLQIData');
                $lqiRetrievedAt = time();
                $alertData = $this->requestApi('GetAlerts');
                $alertsRetrievedAt = time();
                $exceedanceDefinitionData = $this->requestApi('GetExceeds');
                $exceedanceDefinitionRetrievedAt = time();
                $exceedanceData = $this->requestApi('GetExceedsData');
                $exceedanceRetrievedAt = time();
                $componentData = $this->requestApi('GetComponents');
                $componentRetrievedAt = time();
                $coreData = $this->requestApi('GetCores');
                $catalogRetrievedAt = time();

                $stationMap = $this->buildStationMap($stationData);
                $summary = array_merge(
                    $this->buildOverviewSummary($lqiData, $stationMap),
                    $this->buildAlertSummary($alertData, $alertsRetrievedAt),
                    $this->buildExceedanceSummary(
                        $exceedanceData,
                        $this->buildExceedanceDefinitionMap($exceedanceDefinitionData),
                        $stationMap,
                        [$stationRetrievedAt, $exceedanceDefinitionRetrievedAt, $exceedanceRetrievedAt]
                    ),
                    $this->buildPollutantComparisonSummary($stationData, $stationRetrievedAt),
                    $this->buildComponentCatalogSummary($componentData, $coreData, [$componentRetrievedAt, $catalogRetrievedAt])
                );
                $summary['lqiSource'] = implode(PHP_EOL, $this->blumeSourceMetadata([$stationRetrievedAt, $lqiRetrievedAt]));

                $this->DebugFlowEvent(__FUNCTION__, __LINE__, 'AKTION', 'Luftqualitätsindex ausgewertet.', ['AusgewerteteStationen' => $summary['evaluatedStations'], 'UnbestimmbareStationen' => $summary['indeterminateStations'], 'HöchsterIndex' => $summary['airQualityIndex']]);

                $this->DebugFlowEvent(__FUNCTION__, __LINE__, 'AKTION', 'Meldungen und Überschreitungen ausgewertet.', ['Meldungen' => $summary['alertCount'], 'StationenMitÜberschreitungen' => $summary['exceedanceStations'], 'Überschreitungsreihen' => $summary['exceedanceSeries']]);

                $this->DebugFlowEvent(__FUNCTION__, __LINE__, 'AKTION', 'Schadstoffvergleich ausgewertet.', ['AusgewählteKomponenten' => $summary['comparisonSelectedComponents'], 'VerfügbareKomponenten' => $summary['comparisonAvailableComponents'], 'Stationen' => $summary['comparisonStationCount']]);

                $this->DebugFlowEvent(__FUNCTION__, __LINE__, 'AKTION', 'Messkomponentenkatalog ausgewertet.', ['Komponenten' => $summary['catalogCoreCount'], 'Messreihen' => $summary['catalogSeriesCount'], 'Messperioden' => $summary['catalogPeriodCount']]);

                if ($summary['evaluatedStations'] === 0 && $summary['indeterminateStations'] === 0) {
                    $this->SetStatus(self::STATUS_NO_DATA);
                    return $debugFlowResult = false;
                }

                $this->writeSummaryValues($summary);
                $this->evaluateWarnings($summary, true);
                $this->SetStatus(IS_ACTIVE);

                try {
                    $this->updateReportsIfDue($stationData, $stationRetrievedAt, false);
                } catch (Throwable $reportException) {
                    $this->DebugFlowException(__FUNCTION__, __LINE__, $reportException);
                }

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
            if ($requestMethod !== 'GET') {
                http_response_code(405);
                header('Allow: GET');
                header('Content-Type: text/plain; charset=utf-8');
                echo $this->Translate('Only GET requests are accepted for CSV downloads.');
                return;
            }

            $reportType = strtolower((string) ($_GET['report'] ?? ''));
            if (!in_array($reportType, ['daily', 'monthly'], true)) {
                $this->SendPlainTextResponse(400, $this->Translate('Invalid report type.'));
                return;
            }

            $this->sendReportCsvDownload($reportType);
        } catch (\Throwable $debugFlowException) {
            $debugFlowFailed = true;
            $this->DebugFlowException(__FUNCTION__, __LINE__, $debugFlowException);
            throw $debugFlowException;
        } finally {
            $this->DebugFlowEnd(__FUNCTION__, __LINE__, $debugFlowResult, $debugFlowFailed, true);
        }
    }

    /**
     * registerReportHook
     *
     * Registriert den WebHook für Berichtsexporte.
     *
     * Meldet die instanzspezifische Hook-Adresse bei Symcon an, über die Tages- und Monatsberichte als CSV
     * heruntergeladen werden können.
     *
     * @return void Kein Rückgabewert
     */
    private function registerReportHook(): void
    {
        if (!$this->RegisterHook($this->reportHookAddress())) {
            $this->DebugFlowEvent(__FUNCTION__, __LINE__, 'AKTION', 'WebHook für Berichtsexporte konnte nicht registriert werden.', []);
        }
    }

    /**
     * reportHookAddress
     *
     * Ermittelt die eindeutige Adresse des Berichts-WebHooks.
     *
     * Kombiniert Hook-Präfix, Instanz-ID und Sicherheitstoken zu einer eindeutigen Adresse für CSV-Downloads.
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function reportHookAddress(): string
    {
        return self::REPORT_HOOK_PREFIX . $this->InstanceID . '-' . $this->reportHookToken();
    }

    /**
     * reportHookToken
     *
     * Ermittelt das Sicherheitstoken des Berichts-WebHooks.
     *
     * Liest ein vorhandenes Token aus dem Instanzattribut oder erzeugt und speichert bei Bedarf ein neues zufälliges Token.
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function reportHookToken(): string
    {
        $token = $this->ReadAttributeString('ReportHookToken');
        if (preg_match('/^[a-f0-9]{32}$/', $token) === 1) {
            return $token;
        }

        try {
            $token = bin2hex(random_bytes(16));
        } catch (Throwable) {
            $token = substr(hash('sha256', $this->InstanceID . '|' . microtime(true) . '|' . mt_rand()), 0, 32);
        }

        $this->WriteAttributeString('ReportHookToken', $token);
        return $token;
    }

    /**
     * reportCsvHookUrl
     *
     * Ermittelt die Download-URL für einen Berichts-CSV-Export.
     *
     * Erzeugt aus der WebHook-Adresse und dem Berichtstyp die URL, über die der Tages- oder Monatsbericht als CSV abgerufen wird.
     *
     * @param string $reportType Typ des Luftqualitätsberichts
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function reportCsvHookUrl(string $reportType): string
    {
        return '/hook/' . rawurlencode($this->reportHookAddress()) . '?report=' . rawurlencode($reportType);
    }

    /**
     * sendReportCsvDownload
     *
     * Sendet einen Bericht als CSV-Datei.
     *
     * Liest die gespeicherten Berichtsdaten, erzeugt den CSV-Inhalt und liefert ihn mit passenden Download-Headern an
     * den Client aus.
     *
     * @param string $reportType Typ des Luftqualitätsberichts
     *
     * @return void Kein Rückgabewert
     */
    private function sendReportCsvDownload(string $reportType): void
    {
        $enabled = $this->ReadPropertyBoolean('ReportsEnabled')
            && ($reportType === 'daily'
                ? $this->ReadPropertyBoolean('DailyReportEnabled')
                : $this->ReadPropertyBoolean('MonthlyReportEnabled'));
        if (!$enabled) {
            $this->SendPlainTextResponse(409, $this->Translate('The selected report is disabled.'));
            return;
        }

        $report = $this->readReportData($reportType);
        if ($report === []) {
            $this->SendPlainTextResponse(404, $this->Translate('No report data is available for CSV export.'));
            return;
        }

        try {
            [$filename, $csv] = $this->buildReportCsvExport($reportType, $report);
            SymconCsvExportHelper::sendDownload($filename, $csv);
        } catch (Throwable $exception) {
            $this->DebugFlowException(__FUNCTION__, __LINE__, $exception);
            $this->SendPlainTextResponse(500, $this->Translate('The CSV export could not be created.'));
        }
    }

    /**
     * buildReportCsvExport
     *
     * Erstellt den CSV-Export eines Berichts.
     *
     * Überführt Kennzahlen, Stationsbezug, Messpunktanzahlen und LQI-Verlauf des Tages- oder Monatsberichts in das
     * gemeinsame CSV-Exportformat.
     *
     * @param string $reportType Typ des Luftqualitätsberichts
     * @param array<string, mixed> $report Aufbereitete Berichtsdaten
     *
     * @return array{0: string, 1: string} Aufbereitete Daten in der beschriebenen Struktur
     *
     * @throws \UnexpectedValueException Wenn geladene Daten nicht der erwarteten Struktur entsprechen
     */
    private function buildReportCsvExport(string $reportType, array $report): array
    {
        $start = is_int($report['start'] ?? null) ? $report['start'] : 0;
        $end = is_int($report['end'] ?? null) ? $report['end'] : 0;
        if ($start <= 0 || $end <= 0) {
            throw new UnexpectedValueException('Report period is missing.');
        }

        $timezone = new DateTimeZone(self::REPORT_TIMEZONE);
        $startDate = (new DateTimeImmutable('@' . $start))->setTimezone($timezone);
        $endDate = (new DateTimeImmutable('@' . $end))->setTimezone($timezone);
        $isMonthly = $reportType === 'monthly';
        $reportCaption = $this->Translate($isMonthly ? 'Monthly report' : 'Daily report');
        $worstStations = is_array($report['worstStations'] ?? null)
            ? array_values(array_filter($report['worstStations'], 'is_string'))
            : [];

        $rows = [
            [$this->Translate('Report'), $reportCaption],
            [$this->Translate('Period start'), $startDate->format('Y-m-d H:i:s')],
            [$this->Translate('Period end'), $endDate->format('Y-m-d H:i:s')],
            [$this->Translate('Generated at'), $this->formatReportCsvTimestamp((int) ($report['generatedAt'] ?? 0))],
            [$this->Translate('Evaluated data points'), (string) ((int) ($report['dataPointCount'] ?? 0))],
            [$this->Translate('Covered stations'), (string) ((int) ($report['stationCount'] ?? 0))],
            [$this->Translate('Most frequently highest station'), SymconCsvExportHelper::safeText(implode(', ', $worstStations))]
        ];
        foreach ($this->blumeSourceMetadata($this->reportBlumeRetrievals($report)) as $label => $value) {
            $rows[] = [$label, $value];
        }
        $rows[] = [];
        $rows[] = [
            $this->Translate('Pollutant'),
            $this->Translate('Code'),
            $this->Translate('Unit'),
            $this->Translate('Period maximum'),
            $this->Translate('Maximum time'),
            $this->Translate('Maximum station'),
            $this->Translate('Period average'),
            $this->Translate('Period minimum'),
            $this->Translate('Worst station average'),
            $this->Translate('Worst station'),
            $this->Translate('Covered stations'),
            $this->Translate('Evaluated data points')
        ];

        $components = is_array($report['components'] ?? null) ? $report['components'] : [];
        foreach ($components as $component) {
            if (!is_array($component)) {
                continue;
            }

            $digits = is_int($component['digits'] ?? null) ? max(0, min(6, $component['digits'])) : 2;
            $componentWorstStations = is_array($component['worstStations'] ?? null)
                ? array_values(array_filter($component['worstStations'], 'is_string'))
                : [];

            $rows[] = [
                SymconCsvExportHelper::safeText($this->stringValue($component['caption'] ?? null)),
                strtoupper($this->stringValue($component['core'] ?? null)),
                SymconCsvExportHelper::safeText($this->stringValue($component['unit'] ?? null)),
                SymconCsvExportHelper::formatNumber((float) ($component['maximum'] ?? 0.0), $digits),
                $this->formatReportCsvTimestamp((int) ($component['maximumTimestamp'] ?? 0)),
                SymconCsvExportHelper::safeText($this->stringValue($component['maximumStation'] ?? null)),
                SymconCsvExportHelper::formatNumber((float) ($component['mean'] ?? 0.0), $digits),
                SymconCsvExportHelper::formatNumber((float) ($component['minimum'] ?? 0.0), $digits),
                SymconCsvExportHelper::formatNumber((float) ($component['worstStationAverage'] ?? 0.0), $digits),
                SymconCsvExportHelper::safeText(implode(', ', $componentWorstStations)),
                (string) ((int) ($component['stationCount'] ?? 0)),
                (string) ((int) ($component['dataPointCount'] ?? 0))
            ];
        }

        $unavailable = is_array($report['unavailableComponents'] ?? null)
            ? array_values(array_filter($report['unavailableComponents'], 'is_string'))
            : [];
        if ($unavailable !== []) {
            $rows[] = [];
            $rows[] = [
                $this->Translate('Unavailable pollutants'),
                SymconCsvExportHelper::safeText(implode(', ', $unavailable))
            ];
        }

        $lqi = is_array($report['lqi'] ?? null) ? $report['lqi'] : [];
        $rows[] = [];
        $rows[] = [$this->Translate('LQI trend')];
        $rows[] = [
            $this->Translate('Measurement time'),
            $this->Translate('LQI'),
            $this->Translate('LQI rating'),
            $this->Translate('Station(s) with highest index')
        ];

        $points = is_array($lqi['points'] ?? null) ? $lqi['points'] : [];
        foreach ($points as $point) {
            if (!is_array($point)) {
                continue;
            }
            $timestamp = is_int($point['timestamp'] ?? null) ? $point['timestamp'] : 0;
            $value = is_int($point['value'] ?? null) ? $point['value'] : 0;
            $stations = is_array($point['stations'] ?? null)
                ? array_values(array_filter($point['stations'], 'is_string'))
                : [];
            if ($timestamp <= 0 || $value < 1 || $value > 6) {
                continue;
            }

            $rows[] = [
                $this->formatReportCsvTimestamp($timestamp),
                (string) $value,
                $this->Translate(self::LQI_CAPTIONS[$value] ?? 'Not determinable'),
                SymconCsvExportHelper::safeText(implode(', ', $stations))
            ];
        }

        if ($points === []) {
            $rows[] = [$this->Translate('No historical LQI data available for this period.')];
        }

        $filename = $isMonthly
            ? 'LMNB_Berlin_MonthlyReport_' . $startDate->format('Ym') . '.csv'
            : 'LMNB_Berlin_DailyReport_' . $startDate->format('Ymd') . '.csv';

        return [$filename, SymconCsvExportHelper::render($rows)];
    }

    /**
     * formatReportCsvTimestamp
     *
     * Formatiert einen Zeitstempel für den Berichtsexport.
     *
     * Wandelt den gespeicherten Unix-Zeitstempel in eine lesbare lokale Datums- und Uhrzeitangabe für die CSV-Datei
     * um.
     *
     * @param int $timestamp Unix-Zeitstempel
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function formatReportCsvTimestamp(int $timestamp): string
    {
        if ($timestamp <= 0) {
            return '';
        }

        return (new DateTimeImmutable('@' . $timestamp))
            ->setTimezone(new DateTimeZone(self::REPORT_TIMEZONE))
            ->format('Y-m-d H:i:s');
    }

    /**
     * writeReportData
     *
     * Speichert aufbereitete Berichtsdaten.
     *
     * Kodiert Tages- oder Monatsbericht und legt ihn für Webinhalt und CSV-Export im zugehörigen Instanzattribut ab.
     *
     * @param string $reportType Typ des Luftqualitätsberichts
     * @param array $report Aufbereitete Berichtsdaten
     *
     * @return void Kein Rückgabewert
     */
    private function writeReportData(string $reportType, array $report): void
    {
        $attribute = $reportType === 'monthly' ? 'MonthlyReportData' : 'DailyReportData';
        $this->WriteAttributeString($attribute, $this->encodeJson($report, '{}'));
    }

    /**
     * readReportData
     *
     * Liest gespeicherte Berichtsdaten.
     *
     * Dekodiert den Tages- oder Monatsbericht aus dem zugehörigen Attribut und liefert eine validierte Datenstruktur
     * zurück.
     *
     * @param string $reportType Typ des Luftqualitätsberichts
     *
     * @return array<string, mixed> Aufbereitete Daten in der beschriebenen Struktur
     */
    private function readReportData(string $reportType): array
    {
        $attribute = $reportType === 'monthly' ? 'MonthlyReportData' : 'DailyReportData';

        try {
            $report = json_decode($this->ReadAttributeString($attribute), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return [];
        }

        return is_array($report) && !array_is_list($report) ? $report : [];
    }

    /**
     * clearReportData
     *
     * Löscht gespeicherte Berichtsdaten.
     *
     * Setzt Cache, Zeitraum und Erzeugungszeit der angegebenen Berichtsart zurück und leert die zugehörigen Ausgaben.
     *
     * @param string $reportType Typ des Luftqualitätsberichts
     *
     * @return void Kein Rückgabewert
     */
    private function clearReportData(string $reportType): void
    {
        $attribute = $reportType === 'monthly' ? 'MonthlyReportData' : 'DailyReportData';
        $this->WriteAttributeString($attribute, '{}');
    }

    /**
     * maintainVariables
     *
     * Pflegt die Status- und Webinhalt-Variablen der Übersichtsinstanz.
     *
     * Registriert alle von der Übersicht benötigten Symcon-Variablen mit ihren nativen Darstellungen und setzt
     * Initialwerte für neu angelegte Objekte.
     *
     * @return void Kein Rückgabewert
     *
     * @see \IPSModule::MaintainVariable()
     */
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
            $this->DebugFlowWriteValue('AirQualityIndex', 0, __FUNCTION__, __LINE__, true);
        }

        $this->MaintainVariable(
            'LQIDataSource',
            $this->Translate('BLUME data source'),
            VARIABLETYPE_STRING,
            $this->textPresentation(true),
            15,
            true
        );

        $created = $this->MaintainVariable(
            'WorstStations',
            $this->Translate('Station(s) with highest index'),
            VARIABLETYPE_STRING,
            $this->textPresentation(true),
            20,
            true
        );
        if ($created) {
            $this->DebugFlowWriteValue('WorstStations', '', __FUNCTION__, __LINE__, true);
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
            $this->DebugFlowWriteValue('DeterminingComponents', '', __FUNCTION__, __LINE__, false);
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
            $this->DebugFlowWriteValue('LastMeasurement', 0, __FUNCTION__, __LINE__, true);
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
            $this->DebugFlowWriteValue('EvaluatedStations', 0, __FUNCTION__, __LINE__, true);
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
            $this->DebugFlowWriteValue('IndeterminateStations', 0, __FUNCTION__, __LINE__, true);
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
                $this->DebugFlowWriteValue('StationsLQI' . $lqi, 0, __FUNCTION__, __LINE__, false);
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
            $this->DebugFlowWriteValue('LastSuccessfulUpdate', 0, __FUNCTION__, __LINE__, true);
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
            $this->DebugFlowWriteValue('AlertCount', 0, __FUNCTION__, __LINE__, true);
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
            $this->DebugFlowWriteValue('AlertDetails', '', __FUNCTION__, __LINE__, false);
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
            $this->DebugFlowWriteValue('AlertHtml', $this->buildAlertHtml([]), __FUNCTION__, __LINE__, false);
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
            $this->DebugFlowWriteValue('ExceedanceStations', 0, __FUNCTION__, __LINE__, true);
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
            $this->DebugFlowWriteValue('ExceedanceSeries', 0, __FUNCTION__, __LINE__, false);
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
            $this->DebugFlowWriteValue('ExceededAllowedCounts', 0, __FUNCTION__, __LINE__, true);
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
            $this->DebugFlowWriteValue('ExceedanceDetails', '', __FUNCTION__, __LINE__, false);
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
            $this->DebugFlowWriteValue('ExceededAllowedCountDetails', '', __FUNCTION__, __LINE__, true);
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
            $this->DebugFlowWriteValue('ExceedanceHtml', $this->buildExceedanceHtml([], 0, 0, 0), __FUNCTION__, __LINE__, false);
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
            $this->DebugFlowWriteValue('ExceedanceDataTime', 0, __FUNCTION__, __LINE__, true);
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
            $this->DebugFlowWriteValue(
                'PollutantComparisonHtml',
                $this->buildPollutantComparisonHtml([], [], count($this->selectedComparisonComponents())),
                __FUNCTION__,
                __LINE__,
                false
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
            $this->DebugFlowWriteValue('PollutantComparisonDataTime', 0, __FUNCTION__, __LINE__, true);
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
            $this->DebugFlowWriteValue('ComponentCatalogHtml', $this->buildComponentCatalogHtml([]), __FUNCTION__, __LINE__, false);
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
            $this->DebugFlowWriteValue('ComponentCatalogDataTime', 0, __FUNCTION__, __LINE__, true);
        }

        $created = $this->MaintainVariable(
            'DailyReportHtml',
            $this->Translate('Daily air quality report'),
            VARIABLETYPE_STRING,
            $this->webContentPresentation(),
            321,
            true
        );
        if ($created) {
            $this->DebugFlowWriteValue(
                'DailyReportHtml',
                $this->buildAirQualityReportHtml('daily', [
                    'message' => $this->Translate('The daily report has not been generated yet.')
                ]),
                __FUNCTION__,
                __LINE__,
                false
            );
        }

        $created = $this->MaintainVariable(
            'DailyReportPeriodStart',
            $this->Translate('Daily report period'),
            VARIABLETYPE_INTEGER,
            $this->dateTimePresentation(),
            322,
            true
        );
        if ($created) {
            $this->DebugFlowWriteValue('DailyReportPeriodStart', 0, __FUNCTION__, __LINE__, true);
        }

        $created = $this->MaintainVariable(
            'DailyReportGeneratedAt',
            $this->Translate('Daily report generated at'),
            VARIABLETYPE_INTEGER,
            $this->dateTimePresentation(),
            323,
            true
        );
        if ($created) {
            $this->DebugFlowWriteValue('DailyReportGeneratedAt', 0, __FUNCTION__, __LINE__, true);
        }

        $created = $this->MaintainVariable(
            'MonthlyReportHtml',
            $this->Translate('Monthly air quality report'),
            VARIABLETYPE_STRING,
            $this->webContentPresentation(),
            324,
            true
        );
        if ($created) {
            $this->DebugFlowWriteValue(
                'MonthlyReportHtml',
                $this->buildAirQualityReportHtml('monthly', [
                    'message' => $this->Translate('The monthly report has not been generated yet.')
                ]),
                __FUNCTION__,
                __LINE__,
                false
            );
        }

        $created = $this->MaintainVariable(
            'MonthlyReportPeriodStart',
            $this->Translate('Monthly report period'),
            VARIABLETYPE_INTEGER,
            $this->dateTimePresentation(),
            325,
            true
        );
        if ($created) {
            $this->DebugFlowWriteValue('MonthlyReportPeriodStart', 0, __FUNCTION__, __LINE__, true);
        }

        $created = $this->MaintainVariable(
            'MonthlyReportGeneratedAt',
            $this->Translate('Monthly report generated at'),
            VARIABLETYPE_INTEGER,
            $this->dateTimePresentation(),
            326,
            true
        );
        if ($created) {
            $this->DebugFlowWriteValue('MonthlyReportGeneratedAt', 0, __FUNCTION__, __LINE__, true);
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
            $this->DebugFlowWriteValue('WarningActive', false, __FUNCTION__, __LINE__, true);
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
            $this->DebugFlowWriteValue('ActiveWarningCount', 0, __FUNCTION__, __LINE__, true);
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
            $this->DebugFlowWriteValue('WarningDetails', '', __FUNCTION__, __LINE__, false);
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
            $this->DebugFlowWriteValue('LastWarning', max(0, $this->ReadAttributeInteger('LastWarningNotification')), __FUNCTION__, __LINE__, false);
        }
    }

    /**
     * maintainIPSViewVariables
     *
     * Pflegt die optionalen, getrennten IPSView-Webinhalte der berlinweiten Übersicht.
     *
     * Die vorhandenen WebContent-Variablen bleiben native Symcon-Ausgaben. Bei aktivierter IPSView-Ausgabe werden
     * zusätzliche Variablen mit identischem fachlichem Inhalt und dem gemeinsamen IPSView-Stil angelegt.
     *
     * @return void Kein Rückgabewert
     */
    private function maintainIPSViewVariables(): void
    {
        $enabled = $this->IsIPSViewHTMLPageEnabled();

        $this->MaintainIPSViewHTMLVariable(
            'IPSViewAlertHtml',
            $this->Translate('IPSView notice overview'),
            1000,
            $enabled ? $this->buildAlertHtml([], true) : '',
            true
        );
        $this->MaintainIPSViewHTMLVariable(
            'IPSViewExceedanceHtml',
            $this->Translate('IPSView exceedance overview'),
            1010,
            $enabled ? $this->buildExceedanceHtml([], 0, 0, 0, true) : '',
            true
        );
        $this->MaintainIPSViewHTMLVariable(
            'IPSViewPollutantComparisonHtml',
            $this->Translate('IPSView Berlin-wide pollutant comparison'),
            1020,
            $enabled ? $this->buildPollutantComparisonHtml([], [], count($this->selectedComparisonComponents()), true) : '',
            true
        );
        $this->MaintainIPSViewHTMLVariable(
            'IPSViewComponentCatalogHtml',
            $this->Translate('IPSView component and pollutant catalog'),
            1030,
            $enabled ? $this->buildComponentCatalogHtml([], true) : '',
            true
        );
        $this->MaintainIPSViewHTMLVariable(
            'IPSViewDailyReportHtml',
            $this->Translate('IPSView daily air quality report'),
            1040,
            $enabled
                ? $this->buildAirQualityReportHtml('daily', [
                    'message' => $this->Translate('The daily report has not been generated yet.')
                ], true)
                : '',
            true
        );
        $this->MaintainIPSViewHTMLVariable(
            'IPSViewMonthlyReportHtml',
            $this->Translate('IPSView monthly air quality report'),
            1050,
            $enabled
                ? $this->buildAirQualityReportHtml('monthly', [
                    'message' => $this->Translate('The monthly report has not been generated yet.')
                ], true)
                : '',
            true
        );
    }

    /**
     * updateReportHtmlVariables
     *
     * Schreibt einen Bericht in die native Symcon-Variable und die optionale IPSView-Variable.
     *
     * Rendert den fachlichen Bericht ohne zusätzlichen API-Abruf für beide Zielsysteme und aktualisiert die
     * IPSView-Variable nur bei aktivierter optionaler Ausgabe.
     *
     * @param string $reportType Typ des Luftqualitätsberichts
     * @param array<string,mixed> $report Aufbereitete Berichtsdaten oder Platzhaltermeldung
     *
     * @return void Kein Rückgabewert
     */
    private function updateReportHtmlVariables(string $reportType, array $report): void
    {
        $nativeIdent = $reportType === 'monthly' ? 'MonthlyReportHtml' : 'DailyReportHtml';
        $ipsViewIdent = $reportType === 'monthly' ? 'IPSViewMonthlyReportHtml' : 'IPSViewDailyReportHtml';

        $this->DebugFlowWriteValue($nativeIdent, $this->buildAirQualityReportHtml($reportType, $report, false), __FUNCTION__, __LINE__, false);
        if ($this->IsIPSViewHTMLPageEnabled()) {
            $this->UpdateIPSViewHTMLVariable(
                $ipsViewIdent,
                $this->buildAirQualityReportHtml($reportType, $report, true)
            );
        }
    }

    /**
     * synchronizeReportConfiguration
     *
     * Synchronisiert die Berichtskonfiguration.
     *
     * Vergleicht die wirksame Berichtskonfiguration mit der gespeicherten Signatur und invalidiert Berichte, wenn
     * relevante Einstellungen geändert wurden.
     *
     * @return void Kein Rückgabewert
     */
    private function synchronizeReportConfiguration(): void
    {
        $signature = sha1($this->encodeJson([
            'enabled'              => $this->ReadPropertyBoolean('ReportsEnabled'),
            'daily'                => $this->ReadPropertyBoolean('DailyReportEnabled'),
            'monthly'              => $this->ReadPropertyBoolean('MonthlyReportEnabled'),
            'hour'                 => max(0, min(23, $this->ReadPropertyInteger('ReportUpdateHour'))),
            'components'           => array_keys($this->selectedComparisonComponents()),
            'htmlContractVersion'  => self::IPSVIEW_HTML_CONTRACT_VERSION,
            'csvExportVersion'     => SymconCsvExportHelper::VERSION
        ], '{}'));

        if ($signature !== $this->ReadAttributeString('ReportConfigurationSignature')) {
            $this->WriteAttributeString('ReportConfigurationSignature', $signature);
            $this->WriteAttributeString('DailyReportKey', '');
            $this->WriteAttributeString('MonthlyReportKey', '');
            $this->clearReportData('daily');
            $this->clearReportData('monthly');
        }

        if (!$this->ReadPropertyBoolean('ReportsEnabled')) {
            $message = $this->Translate('Daily and monthly reports are disabled in the instance configuration.');
            $this->updateReportHtmlVariables('daily', ['message' => $message]);
            $this->DebugFlowWriteValue('DailyReportPeriodStart', 0, __FUNCTION__, __LINE__, true);
            $this->DebugFlowWriteValue('DailyReportGeneratedAt', 0, __FUNCTION__, __LINE__, true);
            $this->updateReportHtmlVariables('monthly', ['message' => $message]);
            $this->DebugFlowWriteValue('MonthlyReportPeriodStart', 0, __FUNCTION__, __LINE__, true);
            $this->DebugFlowWriteValue('MonthlyReportGeneratedAt', 0, __FUNCTION__, __LINE__, true);
            $this->WriteAttributeString('DailyReportKey', '');
            $this->WriteAttributeString('MonthlyReportKey', '');
            $this->clearReportData('daily');
            $this->clearReportData('monthly');
        }
    }

    /**
     * updateReportsIfDue
     *
     * Aktualisiert fällige Tages- und Monatsberichte.
     *
     * Prüft Berichtszeitraum, Erzeugungszeit und Konfiguration und erstellt nur die Berichte neu, die fällig oder
     * ausdrücklich erzwungen sind.
     *
     * @param array<string, mixed>|list<array<string, mixed>> $stationData Geladene Stationsdaten der Berliner Luftdaten-API
     * @param int $stationRetrievedAt Zeitpunkt des Abrufs der Stationsliste
     * @param bool $force True, wenn die Berichtserzeugung unabhängig vom gespeicherten Zeitraum erzwungen wird
     *
     * @return bool True bei erfolgreicher beziehungsweise positiver Auswertung, sonst false
     */
    private function updateReportsIfDue(array $stationData, int $stationRetrievedAt, bool $force): bool
    {
        if (!$this->ReadPropertyBoolean('ReportsEnabled')) {
            return true;
        }

        $timezone = new DateTimeZone(self::REPORT_TIMEZONE);
        $now = new DateTimeImmutable('now', $timezone);
        $reportHour = max(0, min(23, $this->ReadPropertyInteger('ReportUpdateHour')));

        $reportDataMissing = ($this->ReadPropertyBoolean('DailyReportEnabled') && $this->ReadAttributeString('DailyReportKey') === '')
            || ($this->ReadPropertyBoolean('MonthlyReportEnabled') && $this->ReadAttributeString('MonthlyReportKey') === '');

        if (!$force && !$reportDataMissing && (int) $now->format('G') < $reportHour) {
            return true;
        }

        $success = true;
        $activeStations = $this->buildActiveStationMap($stationData);

        if ($this->ReadPropertyBoolean('DailyReportEnabled')) {
            $start = $now->setTime(0, 0)->modify('-1 day');
            $end = $start->setTime(23, 59, 59);
            $key = $start->format('Y-m-d');

            if ($force || $this->ReadAttributeString('DailyReportKey') !== $key) {
                try {
                    $report = $this->buildAirQualityReportSummary('daily', $start, $end, $activeStations, $stationRetrievedAt);
                    $this->writeReportData('daily', $report);
                    $this->updateReportHtmlVariables('daily', $report);
                    $this->DebugFlowWriteValue('DailyReportPeriodStart', $start->getTimestamp(), __FUNCTION__, __LINE__, true);
                    $this->DebugFlowWriteValue('DailyReportGeneratedAt', time(), __FUNCTION__, __LINE__, true);
                    $this->WriteAttributeString('DailyReportKey', $key);
                } catch (Throwable $exception) {
                    $success = false;
                    $this->DebugFlowException(__FUNCTION__, __LINE__, $exception);
                }
            }
        } else {
            $this->updateReportHtmlVariables('daily', [
                'message' => $this->Translate('The daily report is disabled in the instance configuration.')
            ]);
            $this->DebugFlowWriteValue('DailyReportPeriodStart', 0, __FUNCTION__, __LINE__, true);
            $this->DebugFlowWriteValue('DailyReportGeneratedAt', 0, __FUNCTION__, __LINE__, true);
            $this->WriteAttributeString('DailyReportKey', '');
            $this->clearReportData('daily');
        }

        if ($this->ReadPropertyBoolean('MonthlyReportEnabled')) {
            $start = $now->modify('first day of last month')->setTime(0, 0);
            $end = $start->modify('last day of this month')->setTime(23, 59, 59);
            $key = $start->format('Y-m');

            if ($force || $this->ReadAttributeString('MonthlyReportKey') !== $key) {
                try {
                    $report = $this->buildAirQualityReportSummary('monthly', $start, $end, $activeStations, $stationRetrievedAt);
                    $this->writeReportData('monthly', $report);
                    $this->updateReportHtmlVariables('monthly', $report);
                    $this->DebugFlowWriteValue('MonthlyReportPeriodStart', $start->getTimestamp(), __FUNCTION__, __LINE__, true);
                    $this->DebugFlowWriteValue('MonthlyReportGeneratedAt', time(), __FUNCTION__, __LINE__, true);
                    $this->WriteAttributeString('MonthlyReportKey', $key);
                } catch (Throwable $exception) {
                    $success = false;
                    $this->DebugFlowException(__FUNCTION__, __LINE__, $exception);
                }
            }
        } else {
            $this->updateReportHtmlVariables('monthly', [
                'message' => $this->Translate('The monthly report is disabled in the instance configuration.')
            ]);
            $this->DebugFlowWriteValue('MonthlyReportPeriodStart', 0, __FUNCTION__, __LINE__, true);
            $this->DebugFlowWriteValue('MonthlyReportGeneratedAt', 0, __FUNCTION__, __LINE__, true);
            $this->WriteAttributeString('MonthlyReportKey', '');
            $this->clearReportData('monthly');
        }

        return $success;
    }

    /**
     * buildAirQualityReportSummary
     *
     * Erstellt die Zusammenfassung eines Luftqualitätsberichts.
     *
     * Aggregiert historische Schadstoffdaten über aktive Stationen und ermittelt Maximum, Minimum, Mittelwerte,
     * Stationsrangfolge und LQI-Verlauf.
     *
     * @param string $reportType Typ des Luftqualitätsberichts
     * @param DateTimeImmutable $start Beginn des auszuwertenden Zeitraums
     * @param DateTimeImmutable $end Ende des auszuwertenden Zeitraums
     * @param array<string, string> $activeStations Nach Stationscode indizierte aktive Messstationen
     * @param int $stationRetrievedAt Zeitpunkt des Abrufs der Stationsliste
     *
     * @return array<string, mixed> Aufbereitete Daten in der beschriebenen Struktur
     *
     * @throws \UnexpectedValueException Wenn geladene Daten nicht der erwarteten Struktur entsprechen
     */
    private function buildAirQualityReportSummary(
        string $reportType,
        DateTimeImmutable $start,
        DateTimeImmutable $end,
        array $activeStations,
        int $stationRetrievedAt
    ): array {
        $period = $reportType === 'monthly' ? '24h' : '1h';
        $sections = [];
        $unavailableComponents = [];
        $allStations = [];
        $totalDataPoints = 0;
        $worstStationScores = [];
        $blumeRetrievedAt = [$stationRetrievedAt];

        foreach ($this->selectedComparisonComponents() as $core => $definition) {
            try {
                $data = $this->requestApi(
                    'GetCoreData',
                    $core,
                    $this->reportRequestParameters($period, $start, $end)
                );
                $blumeRetrievedAt[] = time();
                $records = $this->buildReportPollutantRecords(
                    $data,
                    $core,
                    $period,
                    $activeStations,
                    $start->getTimestamp(),
                    $end->getTimestamp()
                );

                if ($records === []) {
                    $unavailableComponents[] = $this->Translate($definition['caption']);
                    continue;
                }

                $values = array_column($records, 'value');
                $stationValues = [];
                foreach ($records as $record) {
                    $stationValues[$record['station']][] = $record['value'];
                    $allStations[$record['stationCode']] = true;
                }

                $stationAverages = [];
                foreach ($stationValues as $station => $stationMeasurements) {
                    $stationAverages[$station] = array_sum($stationMeasurements) / count($stationMeasurements);
                }
                arsort($stationAverages, SORT_NUMERIC);
                $highestStationAverage = $stationAverages !== [] ? (float) reset($stationAverages) : 0.0;
                $worstStations = [];
                foreach ($stationAverages as $station => $average) {
                    if (abs($average - $highestStationAverage) > 0.000001) {
                        break;
                    }
                    $worstStations[] = $station;
                    $worstStationScores[$station] = ($worstStationScores[$station] ?? 0) + 1;
                }

                $maximum = max($values);
                $minimum = min($values);
                $maximumRecords = array_values(array_filter(
                    $records,
                    static fn (array $record): bool => abs($record['value'] - $maximum) < 0.000001
                ));
                $maximumRecord = $maximumRecords[0];

                $sections[] = [
                    'core'                => $core,
                    'caption'             => $this->Translate($definition['caption']),
                    'unit'                => $definition['unit'],
                    'digits'              => $definition['digits'],
                    'mean'                => array_sum($values) / count($values),
                    'maximum'             => $maximum,
                    'minimum'             => $minimum,
                    'maximumStation'      => $maximumRecord['station'],
                    'maximumTimestamp'    => $maximumRecord['timestamp'],
                    'worstStations'       => $worstStations,
                    'worstStationAverage' => $highestStationAverage,
                    'stationCount'        => count($stationAverages),
                    'dataPointCount'      => count($records)
                ];
                $totalDataPoints += count($records);
            } catch (Throwable $exception) {
                $this->DebugFlowException(__FUNCTION__, __LINE__, $exception);
                $unavailableComponents[] = $this->Translate($definition['caption']);
            }
        }

        arsort($worstStationScores, SORT_NUMERIC);
        $overallWorstStations = [];
        if ($worstStationScores !== []) {
            $highestScore = (int) reset($worstStationScores);
            foreach ($worstStationScores as $station => $score) {
                if ($score !== $highestScore) {
                    break;
                }
                $overallWorstStations[] = $station;
            }
        }

        $lqi = $this->buildReportLqiSummary($reportType, $start, $end, $activeStations);
        if (isset($lqi['retrievedAt'])) {
            $blumeRetrievedAt[] = $lqi['retrievedAt'];
        }

        if ($sections === [] && ($lqi['available'] ?? false) !== true) {
            throw new UnexpectedValueException('The API did not provide usable report data for the requested period.');
        }

        return [
            'start'                 => $start->getTimestamp(),
            'end'                   => $end->getTimestamp(),
            'generatedAt'           => time(),
            'blumeRetrievedAt'      => $blumeRetrievedAt,
            'period'                => $period,
            'components'            => $sections,
            'unavailableComponents' => array_values(array_unique($unavailableComponents)),
            'stationCount'          => count($allStations),
            'dataPointCount'        => $totalDataPoints,
            'worstStations'         => $overallWorstStations,
            'lqi'                   => $lqi
        ];
    }

    /**
     * buildReportLqiSummary
     *
     * Erstellt die LQI-Zusammenfassung eines Berichts.
     *
     * Verdichtet historische LQI-Daten auf Stunden- oder Tagesebene und ermittelt den höchsten Index sowie den Verlauf
     * im Berichtszeitraum.
     *
     * @param string $reportType Typ des Luftqualitätsberichts
     * @param DateTimeImmutable $start Beginn des auszuwertenden Zeitraums
     * @param DateTimeImmutable $end Ende des auszuwertenden Zeitraums
     * @param array $activeStations Nach Stationscode indizierte aktive Messstationen
     *
     * @return array<string, mixed> Aufbereitete Daten in der beschriebenen Struktur
     */
    private function buildReportLqiSummary(
        string $reportType,
        DateTimeImmutable $start,
        DateTimeImmutable $end,
        array $activeStations
    ): array {
        $parameters = $this->reportRequestParameters(null, $start, $end);

        try {
            $data = $this->requestApi('GetLQIData', null, $parameters);
        } catch (Throwable $firstException) {
            unset($parameters['stationgroup']);

            try {
                $data = $this->requestApi('GetLQIData', null, $parameters);
            } catch (Throwable $exception) {
                $this->DebugFlowException(__FUNCTION__, __LINE__, $exception);

                return ['available' => false, 'points' => []];
            }
        }

        $retrievedAt = time();
        $groups = [];
        $maximum = 0;
        $worstStations = [];
        $recordCount = 0;

        foreach ($this->normalizeRows($data) as $row) {
            $timestamp = $this->extractTimestamp($row);
            if ($timestamp < $start->getTimestamp() || $timestamp > $end->getTimestamp()) {
                continue;
            }

            $stationCode = $this->canonicalStationCode($this->extractStationCode($row));
            if ($stationCode === '') {
                continue;
            }
            if ($activeStations !== [] && !isset($activeStations[$stationCode])) {
                continue;
            }

            $overall = $this->extractOverallLqi($row);
            $value = $overall['value'];
            if (!is_int($value)) {
                $components = $this->extractComponentLqis($row);
                $value = $components !== [] ? max($components) : null;
            }
            if (!is_int($value) || $value < 1 || $value > 6) {
                continue;
            }

            $recordCount++;
            $measurementTime = (new DateTimeImmutable('@' . $timestamp))
                ->setTimezone(new DateTimeZone(self::REPORT_TIMEZONE));
            $bucket = $reportType === 'monthly'
                ? $measurementTime->format('Y-m-d')
                : $measurementTime->format('Y-m-d H:00');
            $station = $activeStations[$stationCode] ?? $this->stationLabel($stationCode, '');

            if (!isset($groups[$bucket]) || $value > $groups[$bucket]['value']) {
                $groups[$bucket] = [
                    'timestamp' => $timestamp,
                    'value'     => $value,
                    'stations'  => [$station]
                ];
            } elseif ($value === $groups[$bucket]['value']) {
                $groups[$bucket]['stations'][] = $station;
            }

            if ($value > $maximum) {
                $maximum = $value;
                $worstStations = [$station];
            } elseif ($value === $maximum) {
                $worstStations[] = $station;
            }
        }

        ksort($groups, SORT_STRING);
        $points = [];
        foreach ($groups as $group) {
            $points[] = [
                'timestamp' => (int) $group['timestamp'],
                'value'     => (int) $group['value'],
                'stations'  => array_values(array_unique($group['stations']))
            ];
        }

        return [
            'available'     => $points !== [],
            'maximum'       => $maximum,
            'worstStations' => array_values(array_unique($worstStations)),
            'points'        => $points,
            'recordCount'   => $recordCount,
            'retrievedAt'   => $retrievedAt
        ];
    }

    /**
     * reportRequestParameters
     *
     * Erstellt die API-Parameter für einen Bericht.
     *
     * Formatiert Start, Ende und optionale Messperiode in die Parameterstruktur für historische Berichtsabfragen.
     *
     * @param ?string $period Mess- oder Aggregationsperiode
     * @param DateTimeImmutable $start Beginn des auszuwertenden Zeitraums
     * @param DateTimeImmutable $end Ende des auszuwertenden Zeitraums
     *
     * @return array<string, mixed> Aufbereitete Daten in der beschriebenen Struktur
     */
    private function reportRequestParameters(
        ?string $period,
        DateTimeImmutable $start,
        DateTimeImmutable $end
    ): array {
        $parameters = [
            'timespan'     => 'custom',
            'stationgroup' => 'all',
            'start'        => [
                'date' => $start->format('d.m.Y'),
                'hour' => $start->format('H')
            ],
            'end' => [
                'date' => $end->format('d.m.Y'),
                'hour' => $end->format('H')
            ]
        ];

        if ($period !== null) {
            $parameters['period'] = $period;
        }

        return $parameters;
    }

    /**
     * buildReportPollutantRecords
     *
     * Erstellt die Messdatensätze eines Berichtsschadstoffs.
     *
     * Normalisiert historische Messwerte, filtert den Berichtszeitraum und ordnet jedem Messpunkt Station, Wert und
     * Zeitstempel zu.
     *
     * @param array<string, mixed>|list<array<string, mixed>> $data Zu verarbeitende Datenstruktur
     * @param string $core Code der Kernkomponente
     * @param string $period Mess- oder Aggregationsperiode
     * @param array<string, string> $activeStations Nach Stationscode indizierte aktive Messstationen
     * @param int $startTimestamp Unix-Zeitstempel des Zeitraumstarts
     * @param int $endTimestamp Unix-Zeitstempel des Zeitraumendes
     *
     * @return list<array{stationCode: string, station: string, value: float, timestamp: int}> Aufbereitete Daten in der beschriebenen Struktur
     */
    private function buildReportPollutantRecords(
        array $data,
        string $core,
        string $period,
        array $activeStations,
        int $startTimestamp,
        int $endTimestamp
    ): array {
        $records = [];

        foreach ($this->normalizeRows($data) as $row) {
            $stationCode = $this->canonicalStationCode($this->extractStationCode($row));
            if ($stationCode === '') {
                continue;
            }
            if ($activeStations !== [] && !isset($activeStations[$stationCode])) {
                continue;
            }

            $rowCore = $this->normalizeComponentCode(
                $this->stringValue($row['core'] ?? $row['component'] ?? $row['code'] ?? null)
            );
            if ($rowCore !== '' && $rowCore !== $core) {
                continue;
            }

            $rowPeriod = $this->stringValue($row['period'] ?? null);
            if ($rowPeriod !== '' && $rowPeriod !== $period) {
                continue;
            }

            $value = $this->measurementNumber($row['value'] ?? null);
            $timestamp = $this->extractTimestamp($row);
            if ($value === null || $timestamp < $startTimestamp || $timestamp > $endTimestamp) {
                continue;
            }

            $key = $stationCode . '|' . $timestamp;
            $records[$key] = [
                'stationCode' => $stationCode,
                'station'     => $activeStations[$stationCode] ?? $this->stationLabel($stationCode, ''),
                'value'       => $value,
                'timestamp'   => $timestamp
            ];
        }

        $records = array_values($records);
        usort(
            $records,
            static fn (array $left, array $right): int => $left['timestamp'] <=> $right['timestamp']
                ?: strnatcasecmp($left['station'], $right['station'])
        );

        return $records;
    }

    /**
     * lqiPresentation
     *
     * Erstellt die Darstellung für den Berliner Luftgüteindex.
     *
     * Erzeugt die native Symcon-Wertedarstellung mit Beschriftungen und Farben für die LQI-Stufen von 0 bis 6.
     *
     * @return array<string, mixed> Aufbereitete Daten in der beschriebenen Struktur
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
                'ColorValue'       => self::LQI_COLORS[$value]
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
     * countPresentation
     *
     * Erstellt die Darstellung für eine Übersichtszahl.
     *
     * Liefert eine native Symcon-Wertedarstellung für nichtnegative Zählerwerte und ergänzt die übersetzte Einheit.
     *
     * @param string $suffix Übersetzbarer Einheitentext der Zählerdarstellung
     *
     * @return array<string, mixed> Aufbereitete Daten in der beschriebenen Struktur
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
     * writeSummaryValues
     *
     * Schreibt die Werte der aktuellen Übersicht.
     *
     * Überträgt LQI, Stationsverteilung, Meldungen, Überschreitungen und HTML-Darstellungen aus der berechneten
     * Zusammenfassung in die Instanzvariablen.
     *
     * @param array<string, mixed> $summary Aufbereitete Zusammenfassung
     *
     * @return void Kein Rückgabewert
     */
    private function writeSummaryValues(array $summary): void
    {
        $this->DebugFlowWriteValue('AirQualityIndex', $summary['airQualityIndex'], __FUNCTION__, __LINE__, true);
        $this->DebugFlowWriteValue('LQIDataSource', $summary['lqiSource'], __FUNCTION__, __LINE__, false);
        $this->DebugFlowWriteValue('WorstStations', implode(', ', $summary['worstStations']), __FUNCTION__, __LINE__, true);
        $this->DebugFlowWriteValue('DeterminingComponents', implode(', ', $summary['determiningComponents']), __FUNCTION__, __LINE__, false);
        $this->DebugFlowWriteValue('LastMeasurement', $summary['lastMeasurement'], __FUNCTION__, __LINE__, true);
        $this->DebugFlowWriteValue('EvaluatedStations', $summary['evaluatedStations'], __FUNCTION__, __LINE__, true);
        $this->DebugFlowWriteValue('IndeterminateStations', $summary['indeterminateStations'], __FUNCTION__, __LINE__, true);

        for ($lqi = 1; $lqi <= 6; $lqi++) {
            $this->DebugFlowWriteValue('StationsLQI' . $lqi, $summary['classCounts'][$lqi], __FUNCTION__, __LINE__, false);
        }

        $this->DebugFlowWriteValue('LastSuccessfulUpdate', time(), __FUNCTION__, __LINE__, true);
        $this->DebugFlowWriteValue('AlertCount', $summary['alertCount'], __FUNCTION__, __LINE__, true);
        $this->DebugFlowWriteValue('AlertDetails', $summary['alertDetails'], __FUNCTION__, __LINE__, false);
        $this->DebugFlowWriteValue('AlertHtml', $summary['alertHtml'], __FUNCTION__, __LINE__, false);
        if ($this->IsIPSViewHTMLPageEnabled()) {
            $this->UpdateIPSViewHTMLVariable('IPSViewAlertHtml', $summary['ipsViewAlertHtml']);
        }
        $this->DebugFlowWriteValue('ExceedanceStations', $summary['exceedanceStations'], __FUNCTION__, __LINE__, true);
        $this->DebugFlowWriteValue('ExceedanceSeries', $summary['exceedanceSeries'], __FUNCTION__, __LINE__, false);
        $this->DebugFlowWriteValue('ExceededAllowedCounts', $summary['exceededAllowedCounts'], __FUNCTION__, __LINE__, true);
        $this->DebugFlowWriteValue('ExceedanceDetails', $summary['exceedanceDetails'], __FUNCTION__, __LINE__, false);
        $this->DebugFlowWriteValue('ExceededAllowedCountDetails', $summary['exceededAllowedCountDetails'], __FUNCTION__, __LINE__, true);
        $this->DebugFlowWriteValue('ExceedanceHtml', $summary['exceedanceHtml'], __FUNCTION__, __LINE__, false);
        if ($this->IsIPSViewHTMLPageEnabled()) {
            $this->UpdateIPSViewHTMLVariable('IPSViewExceedanceHtml', $summary['ipsViewExceedanceHtml']);
        }
        $this->DebugFlowWriteValue('ExceedanceDataTime', $summary['exceedanceDataTime'], __FUNCTION__, __LINE__, true);
        $this->DebugFlowWriteValue('PollutantComparisonHtml', $summary['pollutantComparisonHtml'], __FUNCTION__, __LINE__, false);
        if ($this->IsIPSViewHTMLPageEnabled()) {
            $this->UpdateIPSViewHTMLVariable(
                'IPSViewPollutantComparisonHtml',
                $summary['ipsViewPollutantComparisonHtml']
            );
        }
        $this->DebugFlowWriteValue('PollutantComparisonDataTime', $summary['pollutantComparisonDataTime'], __FUNCTION__, __LINE__, true);
        $this->DebugFlowWriteValue('ComponentCatalogHtml', $summary['componentCatalogHtml'], __FUNCTION__, __LINE__, false);
        if ($this->IsIPSViewHTMLPageEnabled()) {
            $this->UpdateIPSViewHTMLVariable(
                'IPSViewComponentCatalogHtml',
                $summary['ipsViewComponentCatalogHtml']
            );
        }
        $this->DebugFlowWriteValue('ComponentCatalogDataTime', $summary['componentCatalogDataTime'], __FUNCTION__, __LINE__, true);
    }

    /**
     * buildStationMap
     *
     * Erstellt eine Stationszuordnung nach Code.
     *
     * Bereitet die geladenen Stationsmetadaten als schnell zugreifbare Map für Auswertungen, Beschriftungen und
     * Warnungen auf.
     *
     * @param array<string, mixed>|list<array<string, mixed>> $stationData Geladene Stationsdaten der Berliner Luftdaten-API
     *
     * @return array<string, string> Aufbereitete Daten in der beschriebenen Struktur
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
     * normalizeStationRows
     *
     * Normalisiert Stationsdatensätze.
     *
     * Vereinheitlicht unterschiedliche API-Antwortstrukturen und liefert eine flache Liste verwertbarer
     * Stationsobjekte zurück.
     *
     * @param array<string, mixed>|list<array<string, mixed>> $stationData Geladene Stationsdaten der Berliner Luftdaten-API
     *
     * @return list<array<string, mixed>> Aufbereitete Daten in der beschriebenen Struktur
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
     * buildOverviewSummary
     *
     * Erstellt die aktuelle Berliner Luftqualitätsübersicht.
     *
     * Fasst LQI-Daten, Meldungen, Überschreitungen, Stationsinformationen und Visualisierungsinhalte zu einer
     * gemeinsamen Ergebnisstruktur zusammen.
     *
     * @param array<string, mixed>|list<array<string, mixed>> $lqiData Von der API geladene Daten des Berliner Luftgüteindex
     * @param array<string, string> $stationMap Nach Stationscode indizierte Stationsinformationen
     *
     * @return array{ airQualityIndex: int, worstStations: list<string>, determiningComponents: list<string>, lastMeasurement: int, evaluatedStations: int, indeterminateStations: int, classCounts: array<int, int> } Aufbereitete Daten in der beschriebenen Struktur
     */
    private function buildOverviewSummary(array $lqiData, array $stationMap): array
    {
        $rows = $this->normalizeRows($lqiData);
        $records = [];

        foreach ($rows as $row) {
            $stationCode = $this->extractStationCode($row);
            if ($stationCode === '') {
                $this->DebugFlowEvent(__FUNCTION__, __LINE__, 'AKTION', 'LQI-Zeile ohne Stationscode übersprungen.', []);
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
     * buildAlertSummary
     *
     * Erstellt die Zusammenfassung der veröffentlichten Meldungen.
     *
     * Normalisiert und klassifiziert die aktuellen LMNB-Meldungen und bereitet Anzahl, Detailtext und HTML-Darstellung
     * auf.
     *
     * @param array<string, mixed>|list<array<string, mixed>> $alertData Von der API geladene aktuelle Meldungen
     * @param int $retrievedAt Zeitpunkt des API-Abrufs
     *
     * @return array{alertCount: int, alertDetails: string, alertHtml: string} Aufbereitete Daten in der beschriebenen Struktur
     */
    private function buildAlertSummary(array $alertData, int $retrievedAt = 0): array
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
                default               => $this->Translate('Notice')
            };

            $title = $this->htmlToPlainText($this->stringValue($alert['title'] ?? null));
            $summary = $this->htmlToPlainText($this->stringValue($alert['summary'] ?? null));
            $body = $this->htmlToPlainText($this->stringValue($alert['body'] ?? null));
            $originalUrl = $this->blumeAlertUrl($this->stringValue($alert['url'] ?? $alert['link'] ?? null));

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

            $lines[] = $originalUrl;
            $details[] = implode(PHP_EOL, $lines);
            $htmlAlerts[] = [
                'level'        => $level,
                'levelCaption' => $levelCaption,
                'title'        => $title,
                'summary'      => $summary,
                'body'         => $body,
                'originalUrl'  => $originalUrl
            ];
        }

        return [
            'alertCount'       => count($details),
            'alertDetails'     => ($details !== [] ? implode(PHP_EOL . PHP_EOL, $details) : $this->Translate('No current notices.'))
                . PHP_EOL . PHP_EOL . implode(PHP_EOL, $this->blumeSourceMetadata($retrievedAt)),
            'alertHtml'        => $this->buildAlertHtml($htmlAlerts, false, $retrievedAt),
            'ipsViewAlertHtml' => $this->IsIPSViewHTMLPageEnabled() ? $this->buildAlertHtml($htmlAlerts, true, $retrievedAt) : ''
        ];
    }

    /**
     * buildExceedanceDefinitionMap
     *
     * Erstellt die Zuordnung der Überschreitungsdefinitionen.
     *
     * Ordnet Grenzwertdefinitionen anhand ihrer Codes, Schadstoffe und zulässigen Anzahlen für die spätere Auswertung
     * zu.
     *
     * @param array<string, mixed>|list<array<string, mixed>> $definitionData Von der API geladene Überschreitungsdefinitionen
     *
     * @return array<string, array{ code: string, core: string, name: string, maxCount: int|null, threshold: float|null, unit: string }> Aufbereitete Daten in der beschriebenen Struktur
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
     * buildExceedanceSummary
     *
     * Erstellt die Zusammenfassung der Grenzwertüberschreitungen.
     *
     * Verknüpft Überschreitungsdaten mit Definitionen und Stationen und berechnet aktuelle Anzahl, Restkontingent und
     * Überschreitungsstatus.
     *
     * @param array<string, mixed>|list<array<string, mixed>> $exceedanceData Von der API geladene Überschreitungsdaten
     * @param array<string, array{ code: string, core: string, name: string, maxCount: int|null, threshold: float|null, unit: string }> $definitions Nach Code indizierte Überschreitungsdefinitionen
     * @param array<string, string> $stationMap Nach Stationscode indizierte Stationsinformationen
     * @param list<int> $retrievedAt Zeitpunkte der API-Abrufe
     *
     * @return array{ exceedanceStations: int, exceedanceSeries: int, exceededAllowedCounts: int, exceedanceDetails: string, exceededAllowedCountDetails: string, exceedanceHtml: string, exceedanceDataTime: int, exceedanceWarningRecords: list<array<string, mixed>> } Aufbereitete Daten in der beschriebenen Struktur
     */
    private function buildExceedanceSummary(array $exceedanceData, array $definitions, array $stationMap, array $retrievedAt = []): array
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
            static function (array $left, array $right): int
            {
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
                count($exceededDetails),
                false,
                $retrievedAt
            ),
            'ipsViewExceedanceHtml'       => $this->IsIPSViewHTMLPageEnabled() ? $this->buildExceedanceHtml(
                $records,
                count($stationCodes),
                count($details),
                count($exceededDetails),
                true,
                $retrievedAt
            ) : '',
            'exceedanceDataTime'          => $exceedanceDataTime,
            'exceedanceWarningRecords'    => $records
        ];
    }

    /**
     * buildPollutantComparisonSummary
     *
     * Erstellt den berlinweiten Schadstoffvergleich.
     *
     * Aggregiert die aktuellen Messwerte ausgewählter Schadstoffe über alle aktiven Stationen und ermittelt Rangliste,
     * Minimum, Maximum und Mittelwert.
     *
     * @param array<string, mixed>|list<array<string, mixed>> $stationData Geladene Stationsdaten der Berliner Luftdaten-API
     * @param int $stationRetrievedAt Zeitpunkt des Abrufs der Stationsliste
     *
     * @return array{ pollutantComparisonHtml: string, pollutantComparisonDataTime: int, comparisonSelectedComponents: int, comparisonAvailableComponents: int, comparisonStationCount: int } Aufbereitete Daten in der beschriebenen Struktur
     */
    private function buildPollutantComparisonSummary(array $stationData, int $stationRetrievedAt = 0): array
    {
        $selectedComponents = $this->selectedComparisonComponents();
        $activeStations = $this->buildActiveStationMap($stationData);
        $sections = [];
        $unavailableComponents = [];
        $stationCodes = [];
        $latestTimestamp = 0;
        $retrievedAt = [$stationRetrievedAt];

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
                $retrievedAt[] = time();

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
                $this->DebugFlowException(__FUNCTION__, __LINE__, $exception);
                $unavailableComponents[] = $this->Translate($definition['caption']);
            }
        }

        return [
            'pollutantComparisonHtml'        => $this->buildPollutantComparisonHtml(
                $sections,
                array_values(array_unique($unavailableComponents)),
                count($selectedComponents),
                false,
                $retrievedAt
            ),
            'ipsViewPollutantComparisonHtml' => $this->IsIPSViewHTMLPageEnabled() ? $this->buildPollutantComparisonHtml(
                $sections,
                array_values(array_unique($unavailableComponents)),
                count($selectedComponents),
                true,
                $retrievedAt
            ) : '',
            'pollutantComparisonDataTime'    => $latestTimestamp,
            'comparisonSelectedComponents'   => count($selectedComponents),
            'comparisonAvailableComponents'  => count($sections),
            'comparisonStationCount'         => count($stationCodes)
        ];
    }

    /**
     * buildComponentCatalogSummary
     *
     * Erstellt die Zusammenfassung des Komponenten- und Schadstoffkatalogs.
     *
     * Verknüpft Core- und Komponentenmetadaten, trennt unterstützte Schadstoffe von weiteren Messgrößen und rendert
     * die Katalogdarstellung.
     *
     * @param array<string, mixed>|list<array<string, mixed>> $componentData Von der API geladene Komponentenmetadaten
     * @param array<string, mixed>|list<array<string, mixed>> $coreData Von der API geladene Kernkomponentenmetadaten
     * @param list<int> $retrievedAt Zeitpunkte der API-Abrufe
     *
     * @return array{ componentCatalogHtml: string, componentCatalogDataTime: int, catalogCoreCount: int, catalogSeriesCount: int, catalogPeriodCount: int } Aufbereitete Daten in der beschriebenen Struktur
     */
    private function buildComponentCatalogSummary(array $componentData, array $coreData, array $retrievedAt = []): array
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
            'componentCatalogHtml'        => $this->buildComponentCatalogHtml($catalog, false, $retrievedAt),
            'ipsViewComponentCatalogHtml' => $this->IsIPSViewHTMLPageEnabled() ? $this->buildComponentCatalogHtml($catalog, true, $retrievedAt) : '',
            'componentCatalogDataTime'    => $catalog === [] ? 0 : time(),
            'catalogCoreCount'            => count($catalog),
            'catalogSeriesCount'          => $seriesCount,
            'catalogPeriodCount'          => count($periods)
        ];
    }

    /**
     * buildComponentCatalog
     *
     * Erstellt den Komponenten- und Schadstoffkatalog.
     *
     * Führt Core- und Komponentenmetadaten je Kerncode zusammen und sammelt Namen, Beschreibungen, Einheiten,
     * Messperioden und Aktivstatus.
     *
     * @param array<string, mixed>|list<array<string, mixed>> $componentData Von der API geladene Komponentenmetadaten
     * @param array<string, mixed>|list<array<string, mixed>> $coreData Von der API geladene Kernkomponentenmetadaten
     *
     * @return array<string, array{ core: string, formula: string, name: string, description: string, units: array<string, true>, periods: array<string, true>, series: array<string, array{code: string, period: string, unit: string}>, activity: int }> Aufbereitete Daten in der beschriebenen Struktur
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
            static function (string $left, string $right): int
            {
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
     * newCatalogEntry
     *
     * Erzeugt einen neuen Katalogeintrag.
     *
     * Initialisiert die einheitliche Datenstruktur für einen Schadstoff oder eine weitere Messkomponente mit leeren
     * Metadaten und Sammlungen.
     *
     * @param string $core Code der Kernkomponente
     *
     * @return array{ core: string, formula: string, name: string, description: string, units: array<string, true>, periods: array<string, true>, series: array<string, array{code: string, period: string, unit: string}>, activity: int } Aufbereitete Daten in der beschriebenen Struktur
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
     * normalizeMetadataRows
     *
     * Normalisiert Metadatensätze der API.
     *
     * Vereinheitlicht unterschiedliche Antwortformen der Core- und Komponentenendpunkte und liefert eine flache Liste
     * von Metadatensätzen zurück.
     *
     * @param array<string, mixed>|list<array<string, mixed>> $data Zu verarbeitende Datenstruktur
     * @param list<string> $specificContainers Zusätzliche bekannte Container-Schlüssel der API-Antwort
     *
     * @return list<array<string, mixed>> Aufbereitete Daten in der beschriebenen Struktur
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
     * extractCatalogCoreCode
     *
     * Extrahiert den Kerncode eines Katalogeintrags.
     *
     * Liest den Schadstoff- beziehungsweise Core-Code aus den möglichen Feldern eines Metadatensatzes und normalisiert
     * ihn.
     *
     * @param array<string, mixed> $row Zu verarbeitender API- oder Ergebnisdatensatz
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function extractCatalogCoreCode(array $row): string
    {
        $value = $this->catalogStringValue($row, ['core', 'code', 'id', 'slug', 'pollutant']);

        return $this->normalizeCatalogCoreCode($value);
    }

    /**
     * extractCatalogComponentCode
     *
     * Extrahiert den Code einer Messkomponente.
     *
     * Liest den eindeutigen Serien- oder Komponentencode aus den bekannten Feldern eines API-Metadatensatzes.
     *
     * @param array<string, mixed> $row Zu verarbeitender API- oder Ergebnisdatensatz
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function extractCatalogComponentCode(array $row): string
    {
        $value = strtolower($this->catalogStringValue($row, ['code', 'component', 'componentCode', 'component_code', 'id']));

        return preg_replace('/[^a-z0-9_-]/', '', $value) ?? '';
    }

    /**
     * extractCatalogComponentCore
     *
     * Extrahiert den Kerncode einer Messkomponente.
     *
     * Ermittelt aus dem Komponentendatensatz die zugehörige Kernkomponente und normalisiert den Code für die
     * Katalogzuordnung.
     *
     * @param array<string, mixed> $row Zu verarbeitender API- oder Ergebnisdatensatz
     * @param string $componentCode Code der Messkomponente oder Messreihe
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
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

    /**
     * normalizeCatalogCoreCode
     *
     * Normalisiert einen Katalog-Kerncode.
     *
     * Bereinigt Schreibweise und bekannte Varianten eines Kerncodes, damit Metadaten und Messreihen zuverlässig
     * zusammengeführt werden können.
     *
     * @param string $value Zu verarbeitender Wert
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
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
     * catalogStringValue
     *
     * Liest den ersten verfügbaren Textwert aus einem Katalogeintrag.
     *
     * Durchsucht die angegebenen Schlüssel in Reihenfolge und liefert den ersten nichtleeren Stringwert zurück.
     *
     * @param array<string, mixed> $row Zu verarbeitender API- oder Ergebnisdatensatz
     * @param list<string> $keys In Prioritätsreihenfolge zu prüfende Feldnamen
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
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
     * catalogDescriptionValue
     *
     * Ermittelt die Beschreibung eines Katalogeintrags.
     *
     * Liest die verfügbaren Beschreibungsfelder eines Komponenten- oder Schadstoffdatensatzes und liefert den besten Textwert zurück.
     *
     * @param array<string, mixed> $row Zu verarbeitender API- oder Ergebnisdatensatz
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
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
     * catalogActivity
     *
     * Ermittelt den Aktivitätsstatus eines Katalogeintrags.
     *
     * Bewertet die von der API gelieferten Aktivitätsmerkmale und ordnet den Eintrag aktiv, archiviert oder unbekannt zu.
     *
     * @param array<string, mixed> $row Zu verarbeitender API- oder Ergebnisdatensatz
     *
     * @return int Ermittelter Ganzzahlwert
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

    /**
     * mergeCatalogActivity
     *
     * Führt Aktivitätsangaben eines Katalogeintrags zusammen.
     *
     * Kombiniert vorhandenen und neu ermittelten Aktivstatus so, dass aktive beziehungsweise archivierte Informationen
     * nicht verloren gehen.
     *
     * @param int $current Bereits ermittelter Aktivitätsstatus
     * @param int $incoming Neu hinzukommender Aktivitätsstatus
     *
     * @return int Ermittelter Ganzzahlwert
     */
    private function mergeCatalogActivity(int $current, int $incoming): int
    {
        if ($current === 1 || $incoming === 1) {
            return 1;
        }

        return $current === -1 || $incoming === -1 ? -1 : 0;
    }

    /**
     * catalogFallbackName
     *
     * Ermittelt einen Ersatznamen für einen Schadstoff.
     *
     * Liefert für bekannte Kerncodes eine lesbare Bezeichnung und verwendet andernfalls den Kerncode selbst.
     *
     * @param string $core Code der Kernkomponente
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function catalogFallbackName(string $core): string
    {
        $definition = self::COMPARISON_COMPONENTS[$core] ?? null;
        if (is_array($definition)) {
            return $this->Translate($definition['caption']);
        }

        return self::COMPONENT_CAPTIONS[$core] ?? strtoupper($core);
    }

    /**
     * catalogPeriodPosition
     *
     * Ermittelt die Sortierposition einer Katalogperiode.
     *
     * Ordnet Messperioden einer festen Reihenfolge zu, damit sie im Komponenten- und Schadstoffkatalog konsistent sortiert werden.
     *
     * @param string $period Mess- oder Aggregationsperiode
     *
     * @return int Ermittelter Ganzzahlwert
     */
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

    /**
     * catalogPeriodCaption
     *
     * Ermittelt die Bezeichnung einer Katalogperiode.
     *
     * Übersetzt den API-Code einer Messperiode in eine lesbare Beschriftung für den Komponenten- und Schadstoffkatalog.
     *
     * @param string $period Mess- oder Aggregationsperiode
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function catalogPeriodCaption(string $period): string
    {
        return match (strtolower(trim($period))) {
            '1h'          => $this->Translate('Hourly values'),
            '8h', '8hg'   => $this->Translate('Rolling 8-hour values'),
            '24h', '1d'   => $this->Translate('Daily values'),
            '24hg'        => $this->Translate('Rolling 24-hour values'),
            '1m'          => $this->Translate('Monthly values'),
            '12m', '12mg' => $this->Translate('Rolling 12-month values'),
            '1y'          => $this->Translate('Annual values'),
            default       => strtoupper(trim($period))
        };
    }

    /**
     * selectedComparisonComponents
     *
     * Ermittelt die für den Berlinvergleich ausgewählten Schadstoffe.
     *
     * Liest die konfigurierte Vergleichsauswahl, entfernt unbekannte Einträge und liefert eine stabile Liste unterstützter Kerncodes zurück.
     *
     * @return array<string, array{property: string, caption: string, unit: string, digits: int, default: bool}> Aufbereitete Daten in der beschriebenen Struktur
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
     * buildActiveStationMap
     *
     * Erstellt die Zuordnung aktiver Stationen.
     *
     * Filtert die Stationsdaten auf aktive Messstationen und liefert eine nach Stationscode indizierte Namenszuordnung
     * für Vergleiche und Berichte.
     *
     * @param array<string, mixed>|list<array<string, mixed>> $stationData Geladene Stationsdaten der Berliner Luftdaten-API
     *
     * @return array<string, string> Aufbereitete Daten in der beschriebenen Struktur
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

    /**
     * stationActiveValue
     *
     * Ermittelt den Aktivstatus einer Station.
     *
     * Interpretiert die unterschiedlichen Aktivitätsfelder der API und liefert true, false oder null bei unbekanntem
     * Status zurück.
     *
     * @param mixed $value Zu verarbeitender Wert
     *
     * @return bool True bei erfolgreicher beziehungsweise positiver Auswertung, sonst false
     */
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
     * buildPollutantComparisonRecords
     *
     * Erstellt die Datensätze für den Schadstoffvergleich.
     *
     * Filtert aktuelle Messwerte auf aktive Stationen und den gewünschten Schadstoff und bereitet Wert, Station und
     * Zeitstempel für die Rangliste auf.
     *
     * @param array<string, mixed>|list<array<string, mixed>> $data Zu verarbeitende Datenstruktur
     * @param string $core Code der Kernkomponente
     * @param array<string, string> $activeStations Nach Stationscode indizierte aktive Messstationen
     *
     * @return list<array{stationCode: string, station: string, value: float, timestamp: int}> Aufbereitete Daten in der beschriebenen Struktur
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
            static function (array $left, array $right): int
            {
                $valueOrder = $right['value'] <=> $left['value'];
                if ($valueOrder !== 0) {
                    return $valueOrder;
                }

                return strnatcasecmp($left['station'], $right['station']);
            }
        );

        return $records;
    }

    /**
     * measurementNumber
     *
     * Liest einen Messwert als Fließkommazahl.
     *
     * Akzeptiert numerische API-Werte und liefert sie als Float oder null, wenn kein verwertbarer Messwert vorliegt.
     *
     * @param mixed $value Zu verarbeitender Wert
     *
     * @return ?float Ermittelter Fließkommawert
     */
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
     * normalizeSimpleRows
     *
     * Normalisiert einfache API-Datensätze.
     *
     * Vereinheitlicht Listen und containerartige Antwortstrukturen, ohne verschachtelte Messdaten rekursiv aufzulösen.
     *
     * @param array<string, mixed>|list<array<string, mixed>> $data Zu verarbeitende Datenstruktur
     * @param list<string> $containerKeys Bekannte Schlüssel für verschachtelte Datencontainer
     *
     * @return list<array<string, mixed>> Aufbereitete Daten in der beschriebenen Struktur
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

    /**
     * htmlToPlainText
     *
     * Konvertiert HTML in Klartext.
     *
     * Entfernt Markup, dekodiert HTML-Entitäten und bereitet den Text für Statusvariablen, Benachrichtigungen oder Exporte auf.
     *
     * @param string $html Zu konvertierender HTML-Text
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function htmlToPlainText(string $html): string
    {
        if ($html === '') {
            return '';
        }

        $text = preg_replace_callback(
            '~<a\b[^>]*\bhref\s*=\s*(["\'])(.*?)\1[^>]*>(.*?)</a>~isu',
            static function (array $matches): string
            {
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

    /**
     * nonNegativeNumber
     *
     * Liest eine nichtnegative Fließkommazahl.
     *
     * Konvertiert einen numerischen Wert und liefert nur Werte größer oder gleich null; ungültige oder negative Eingaben ergeben null.
     *
     * @param mixed $value Zu verarbeitender Wert
     *
     * @return ?float Ermittelter Fließkommawert
     */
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

    /**
     * nonNegativeInteger
     *
     * Liest eine nichtnegative Ganzzahl.
     *
     * Konvertiert einen numerischen Wert und liefert nur Ganzzahlen größer oder gleich null; ungültige oder negative Eingaben ergeben null.
     *
     * @param mixed $value Zu verarbeitender Wert
     *
     * @return ?int Ermittelter Ganzzahlwert
     */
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

    /**
     * booleanValue
     *
     * Interpretiert einen API-Wert als booleschen Zustand.
     *
     * Akzeptiert boolesche, numerische und bekannte textuelle Darstellungen und liefert bei nicht bestimmbaren Werten
     * null zurück.
     *
     * @param mixed $value Zu verarbeitender Wert
     *
     * @return bool True bei erfolgreicher beziehungsweise positiver Auswertung, sonst false
     */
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
     * normalizeRows
     *
     * Normalisiert verschachtelte API-Datensätze.
     *
     * Durchläuft bekannte Containerstrukturen rekursiv und liefert eine flache Liste der erkannten Datenzeilen zurück.
     *
     * @param array<string, mixed>|list<array<string, mixed>> $data Zu verarbeitende Datenstruktur
     *
     * @return list<array<string, mixed>> Aufbereitete Daten in der beschriebenen Struktur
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
     * looksLikeDataRow
     *
     * Prüft, ob ein Array wie ein API-Datensatz aufgebaut ist.
     *
     * Erkennt anhand typischer Schlüssel, ob eine Struktur bereits eine Datenzeile darstellt oder weiter rekursiv
     * aufgelöst werden sollte.
     *
     * @param array<string, mixed> $row Zu verarbeitender API- oder Ergebnisdatensatz
     *
     * @return bool True bei erfolgreicher beziehungsweise positiver Auswertung, sonst false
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
     * extractStationCode
     *
     * Extrahiert den Stationscode aus einem Datensatz.
     *
     * Prüft die bekannten Felder und verschachtelten Strukturen eines API-Datensatzes und liefert den normalisierten
     * Stationscode zurück.
     *
     * @param array<string, mixed> $row Zu verarbeitender API- oder Ergebnisdatensatz
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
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
     * extractOverallLqi
     *
     * Extrahiert den Gesamt-LQI eines Datensatzes.
     *
     * Prüft die bekannten LQI-Felder und liefert den gültigen Gesamtindex der Station oder null, wenn keiner
     * bestimmbar ist.
     *
     * @param array<string, mixed> $row Zu verarbeitender API- oder Ergebnisdatensatz
     *
     * @return array{present: bool, value: int|null, indeterminate: bool} Aufbereitete Daten in der beschriebenen Struktur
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
     * extractComponentLqis
     *
     * Extrahiert die komponentenbezogenen LQI-Werte.
     *
     * Durchsucht den Datensatz nach Schadstoffindizes und liefert die gültigen LQI-Werte nach normalisiertem Kerncode
     * geordnet zurück.
     *
     * @param array<string, mixed> $row Zu verarbeitender API- oder Ergebnisdatensatz
     *
     * @return array<string, int> Aufbereitete Daten in der beschriebenen Struktur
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
     * extractComponentCode
     *
     * Extrahiert den Komponenten- oder Schadstoffcode.
     *
     * Liest den fachlichen Code aus den bekannten Feldern eines Datensatzes und normalisiert ihn für weitere
     * Auswertungen.
     *
     * @param array<string, mixed> $row Zu verarbeitender API- oder Ergebnisdatensatz
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function extractComponentCode(array $row): string
    {
        $rawComponentCode = $this->extractRawComponentCode($row);

        return $rawComponentCode === '' ? '' : $this->normalizeComponentCode($rawComponentCode);
    }

    /**
     * extractLqiCode
     *
     * Extrahiert den LQI-Code aus einem Wert.
     *
     * Liest den Index aus numerischen oder strukturierten API-Werten und liefert nur zulässige LQI-Stufen zurück.
     *
     * @param array $row Zu verarbeitender API- oder Ergebnisdatensatz
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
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
     * extractRawComponentCode
     *
     * Extrahiert einen unveränderten Komponentencode.
     *
     * Liest den Komponentenbezeichner aus den möglichen Feldern, ohne bereits eine fachliche Normalisierung
     * vorzunehmen.
     *
     * @param array<string, mixed> $row Zu verarbeitender API- oder Ergebnisdatensatz
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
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

    /**
     * normalizeComponentCode
     *
     * Normalisiert einen Komponenten- oder Schadstoffcode.
     *
     * Vereinheitlicht Schreibweise und bekannte Varianten, damit Messdaten zuverlässig den unterstützten
     * Kernkomponenten zugeordnet werden.
     *
     * @param string $value Zu verarbeitender Wert
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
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

    /**
     * keyRepresentsComponent
     *
     * Prüft, ob ein Schlüssel eine Messkomponente bezeichnet.
     *
     * Vergleicht den normalisierten Schlüssel mit bekannten Schadstoff- und Komponentenbezeichnern der LMNB-Daten.
     *
     * @param string $normalizedKey Bereits normalisierter Schlüsselname
     * @param string $component Zu prüfender Komponenten- oder Schadstoffcode
     *
     * @return bool True bei erfolgreicher beziehungsweise positiver Auswertung, sonst false
     */
    private function keyRepresentsComponent(string $normalizedKey, string $component): bool
    {
        return $normalizedKey === $component
            || str_starts_with($normalizedKey, 'lqi' . $component)
            || str_starts_with($normalizedKey, $component . 'lqi')
            || str_starts_with($normalizedKey, 'index' . $component)
            || str_starts_with($normalizedKey, $component . 'index');
    }

    /**
     * parseLqiValue
     *
     * Interpretiert einen möglichen LQI-Wert.
     *
     * Konvertiert numerische oder textuelle Indexangaben und akzeptiert ausschließlich Werte im gültigen Berliner
     * LQI-Bereich.
     *
     * @param mixed $value Zu verarbeitender Wert
     * @param bool $recognizeIndeterminate True, wenn nicht bestimmbare LQI-Werte ausdrücklich erkannt werden sollen
     *
     * @return array{present: bool, value: int|null, indeterminate: bool} Aufbereitete Daten in der beschriebenen Struktur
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
     * extractTimestamp
     *
     * Extrahiert timestamp.
     *
     * Liest die benötigten Teilinformationen aus einer größeren Datenstruktur heraus.
     *
     * @param array<string, mixed> $row Zu verarbeitender API- oder Ergebnisdatensatz
     *
     * @return int Ermittelter Ganzzahlwert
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

    /**
     * parseTimestamp
     *
     * Parst timestamp.
     *
     * Interpretiert den Eingangswert und wandelt ihn in die intern benötigte Form um.
     *
     * @param mixed $value Zu verarbeitender Wert
     *
     * @return int Ermittelter Ganzzahlwert
     */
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
     * requestApi
     *
     * Ruft Daten über den LMNB-API-Splitter ab.
     *
     * Delegiert Transport und Antwortvalidierung an den gemeinsamen API-Client und ergänzt modulspezifische Prüfungen.
     *
     * @param string $command Auszuführender API-Befehl
     * @param ?string $code Optionaler API- oder Stationscode
     * @param array $parameters Zusätzliche Parameter für die Verarbeitung
     *
     * @return array<string, mixed>|list<array<string, mixed>> Aufbereitete Daten in der beschriebenen Struktur
     *
     * @throws \RuntimeException Wenn eine benötigte Ressource oder Schnittstelle nicht verfügbar ist
     */
    private function requestApi(string $command, ?string $code = null, array $parameters = []): array
    {
        $debugFlowResult = null;
        $debugFlowFailed = false;
        $this->DebugFlowStart(__FUNCTION__, __LINE__);
        try {
            if (!$this->isParentReadyForRequests()) {
                throw new RuntimeException('The LMNB API parent interface is not ready.');
            }

            return $debugFlowResult = $this->requestLmnbApi($command, $code, $parameters);
        } catch (\Throwable $debugFlowException) {
            $debugFlowFailed = true;
            $this->DebugFlowException(__FUNCTION__, __LINE__, $debugFlowException);
            throw $debugFlowException;
        } finally {
            $this->DebugFlowEnd(__FUNCTION__, __LINE__, $debugFlowResult, $debugFlowFailed, false);
        }
    }

    /**
     * stationLabel
     *
     * Erstellt eine lesbare Stationsbezeichnung.
     *
     * Kombiniert Stationscode und Stationsname so, dass für Listen, Warnungen und Berichte eine eindeutige Bezeichnung entsteht.
     *
     * @param string $code Optionaler API- oder Stationscode
     * @param string $name Name des zu verarbeitenden Elements
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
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

    /**
     * canonicalStationCode
     *
     * Ermittelt die kanonische Form eines Stationscodes.
     *
     * Bereinigt bekannte Präfixe und Schreibvarianten und liefert einen stabilen internen Stationscode für Vergleiche
     * und Zuordnungen.
     *
     * @param string $code Optionaler API- oder Stationscode
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function canonicalStationCode(string $code): string
    {
        $normalized = strtolower(trim($code));
        $normalized = preg_replace('/[^a-z0-9_-]/', '', $normalized) ?? '';

        if (preg_match('/^\d{1,3}$/', $normalized) === 1) {
            return 'mc' . str_pad($normalized, 3, '0', STR_PAD_LEFT);
        }

        return $normalized;
    }

    /**
     * publicStationCode
     *
     * Bereitet einen Stationscode für die Ausgabe auf.
     *
     * Normalisiert den internen Stationscode auf die öffentlich verwendete Schreibweise der Berliner Messstation.
     *
     * @param string $code Optionaler API- oder Stationscode
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function publicStationCode(string $code): string
    {
        $canonical = $this->canonicalStationCode($code);

        if (preg_match('/^(?:mc|mp)(\d+)$/', $canonical, $matches) === 1) {
            return $matches[1];
        }

        return strtoupper($code);
    }

    /**
     * isPossibleStationCode
     *
     * Prüft die Plausibilität eines Stationscodes.
     *
     * Akzeptiert nur nichtleere Codes mit der erwarteten Zeichenstruktur und weist offensichtlich ungeeignete
     * Schlüssel zurück.
     *
     * @param string $code Optionaler API- oder Stationscode
     *
     * @return bool True bei erfolgreicher beziehungsweise positiver Auswertung, sonst false
     */
    private function isPossibleStationCode(string $code): bool
    {
        return preg_match('/^(?:(?:mc|mp))?\d{1,4}$/i', trim($code)) === 1;
    }

    /**
     * normalizeKey
     *
     * Normalisiert key.
     *
     * Überführt die Eingangsdaten in die intern erwartete einheitliche Form.
     *
     * @param string $key Zu prüfender Schlüsselname
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function normalizeKey(string $key): string
    {
        $normalized = strtolower($key);
        $normalized = str_replace(['₂', '₃', '₁', '₀'], ['2', '3', '1', '0'], $normalized);

        return preg_replace('/[^a-z0-9]/', '', $normalized) ?? '';
    }

    /**
     * evaluateWarnings
     *
     * Bewertet warnings.
     *
     * Analysiert die Eingangsdaten und leitet daraus den benötigten Zustand ab.
     *
     * @param array<string, mixed> $summary Aufbereitete Zusammenfassung
     * @param bool $sendNotifications True, wenn bei der Auswertung Benachrichtigungen versendet werden dürfen
     *
     * @return void Kein Rückgabewert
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
     * buildCurrentWarningStates
     *
     * Erstellt die aktuellen Warnzustände der Übersicht.
     *
     * Bewertet LQI-Schwelle und gestufte Überschreitungskriterien und erzeugt daraus die persistierbare
     * Zustandsstruktur für Warnung, Eskalation und Entwarnung.
     *
     * @param array<string, mixed> $summary Aufbereitete Zusammenfassung
     *
     * @return array<string, array<string, mixed>> Aufbereitete Daten in der beschriebenen Struktur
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
     * warningStateChanged
     *
     * Prüft, ob sich ein Warnzustand relevant geändert hat.
     *
     * Vergleicht vorherigen und aktuellen Typ, Schweregrad und LQI und entscheidet, ob eine neue Benachrichtigung
     * ausgelöst werden soll.
     *
     * @param array<string, mixed> $previousState Zuvor gespeicherter Warnzustand
     * @param array<string, mixed> $currentState Neu berechneter Warnzustand
     *
     * @return bool True bei erfolgreicher beziehungsweise positiver Auswertung, sonst false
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
     * clearWarningState
     *
     * Löscht alle Warnzustände der Übersicht.
     *
     * Leert das gespeicherte Warnzustandsattribut und setzt die zusammenfassenden Warnstatusvariablen zurück.
     *
     * @return void Kein Rückgabewert
     */
    private function clearWarningState(): void
    {
        $this->WriteAttributeString('WarningStates', '{}');
        $this->setWarningValues([]);
    }

    /**
     * sendWarningStateNotification
     *
     * Sendet eine Benachrichtigung zu Übersichtswarnungen.
     *
     * Fasst LQI- und Überschreitungswarnungen zu Titel und Meldung zusammen, protokolliert sie und übermittelt sie an
     * die konfigurierte Visualisierung.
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

    /**
     * stringList
     *
     * Normalisiert eine Eingabe zu einer Stringliste.
     *
     * Übernimmt Stringwerte aus Arrays oder kodierten Daten, entfernt leere Einträge und liefert eine bereinigte Liste zurück.
     *
     * @param mixed $value Zu verarbeitender Wert
     *
     * @return list<string> Aufbereitete Daten in der beschriebenen Struktur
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

    /**
     * initializeParentConnection
     *
     * Initialisiert die Verbindung zum LMNB-API-Parent.
     *
     * Prüft den aktuellen Parent-Zustand und startet erst nach einer verfügbaren Datenfluss-Schnittstelle die erste Aktualisierung der Übersicht.
     *
     * @return void Kein Rückgabewert
     */
    private function initializeParentConnection(): void
    {
        $this->SetTimerInterval(self::TIMER_PARENT_CONNECTION, 0);

        if (!$this->isParentReadyForRequests()) {
            $this->SetTimerInterval(self::TIMER_UPDATE, 0);
            $this->SetStatus(self::STATUS_PARENT_MISSING);
            $this->DebugFlowEvent(__FUNCTION__, __LINE__, 'AKTION', 'Initialisierung verschoben: Die Parent-Schnittstelle ist noch nicht bereit.', []);
            return;
        }

        $this->setConfiguredTimer();
        $this->UpdateOverview();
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
        <rect x="41" y="124" width="254" height="19" rx="8" fill="#dae3ef"/><rect x="41" y="124" width="124" height="19" rx="8" fill="#36866e"/>
        <rect x="351" y="36" width="69" height="28" rx="6" fill="#dce8f7" stroke="#2764a5"/>
        <text x="367" y="55" font-size="15" fill="#255990">PDF</text>
        <rect x="320" y="112" width="34" height="32" rx="8" fill="#bc7813"/><rect x="380" y="112" width="34" height="32" rx="8" fill="#b83d4b"/>
        <path d="M52 208v57" stroke="#2b72b1" stroke-width="7"/><path d="M75 232h121M75 257h91" stroke="#667589" stroke-width="8"/>
        <path d="M232 270l42-46 34 31 30-28 79 31" fill="none" stroke="#617c91" stroke-width="4"/>
        SVG;
        return $this->VisualizationDesignerColorGuide(
            $ipsView,
            $style,
            'WebContent for notices, exceedances, comparisons, component catalog and reports. The diagram does not change pollutant colors or thresholds.',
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
            $this->refreshOverviewVisualizationPages();
        }
    }
}
