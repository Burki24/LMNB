<?php

declare(strict_types=1);


require_once __DIR__ . '/../.shared/visualization/SymconVisualization.php';
require_once __DIR__ . '/../.shared/export/SymconCsvExport.php';
require_once __DIR__ . '/visualization/StationVisualization.php';

class LMNBStation extends IPSModuleStrict
{
    use LMNBStationVisualization;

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
        $this->RegisterPropertyInteger('VisualizationTheme', 0);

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
        $notice = $this->executeHistoryAction($Ident, $Value);
        if ($notice !== '') {
            $this->pushHistoryVisualizationUpdate($notice);
        }
    }

    protected function ProcessHookData(): void
    {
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
            $this->SendDebug(__FUNCTION__, sprintf('%s: %s', $exception::class, $exception->getMessage()), 0);
            $this->sendHistoryHookResponse(
                500,
                false,
                $this->Translate('The selected period could not be loaded. The last available data remains displayed.')
            );
        }
    }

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


    private function registerHistoryHook(): void
    {
        if (!$this->RegisterHook($this->historyHookAddress())) {
            $this->SendDebug(__FUNCTION__, 'History WebHook could not be registered.', 0);
        }
    }

    private function historyHookAddress(): string
    {
        return self::HISTORY_HOOK_PREFIX . $this->InstanceID . '-' . $this->historyHookToken();
    }

    private function historyHookUrl(): string
    {
        return '/hook/' . rawurlencode($this->historyHookAddress());
    }

    private function historyCsvHookUrl(): string
    {
        return $this->historyHookUrl() . '?download=csv';
    }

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


    private function sendHistoryCsvDownload(): void
    {
        if (!$this->ReadPropertyBoolean('HistoryEnabled')) {
            $this->sendCsvError(409, $this->Translate('Historical measurement trends are disabled.'));
            return;
        }

        $cache = $this->readHistoryVisualizationCache();
        $components = $cache['components'] ?? null;
        $series = $cache['series'] ?? null;
        $preset = $cache['presetDefinition'] ?? null;

        if (!is_array($components) || !is_array($series) || !is_array($preset)) {
            $this->sendCsvError(404, $this->Translate('Historical data has not been loaded yet.'));
            return;
        }

        try {
            [$filename, $csv] = $this->buildHistoryCsvExport($components, $series, $preset);
            SymconCsvExportHelper::sendDownload($filename, $csv);
        } catch (Throwable $exception) {
            $this->SendDebug(__FUNCTION__, sprintf('%s: %s', $exception::class, $exception->getMessage()), 0);
            $this->sendCsvError(500, $this->Translate('The CSV export could not be created.'));
        }
    }

    /**
     * @param array<string, array<string, mixed>> $components
     * @param array<string, list<array{timestamp: int, value: float}>> $series
     * @param array<string, mixed> $preset
     *
     * @return array{0: string, 1: string}
     */
    private function buildHistoryCsvExport(array $components, array $series, array $preset): array
    {
        $station = $this->readCachedStation();
        $stationCode = $this->stringValue($station['code'] ?? null, $this->ReadPropertyString('StationCode'));
        $stationName = $this->stringValue($station['name'] ?? null, $stationCode);
        $period = is_string($preset['period'] ?? null) ? $preset['period'] : '';
        $timezone = new DateTimeZone(self::HISTORY_TIMEZONE);

        $rows = [[
            $this->Translate('Station'),
            $this->Translate('Station code'),
            $this->Translate('Measurement time'),
            $this->Translate('Pollutant'),
            $this->Translate('Code'),
            $this->Translate('Measurement period'),
            $this->Translate('Value'),
            $this->Translate('Unit')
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
                    'core' => $core,
                    'caption' => $caption,
                    'unit' => $unit,
                    'digits' => $digits,
                    'value' => (float) $value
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
                SymconCsvExportHelper::safeText($measurement['unit'])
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

    private function sendCsvError(int $statusCode, string $message): void
    {
        http_response_code($statusCode);
        header('Content-Type: text/plain; charset=utf-8');
        header('Cache-Control: no-store, max-age=0');
        header('X-Content-Type-Options: nosniff');
        echo $message;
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
        $this->registerHistoryHook();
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
