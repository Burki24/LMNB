<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/helper/IPSViewHTMLPageHelper.php';
require_once __DIR__ . '/../libs/module/OpenLMNBModuleSupport.php';
require_once __DIR__ . '/../OpenLMNB Uebersicht/visualization/OpenLMNBOverviewVisualization.php';

final class ReportRendererFixture
{
    use \Burki24\SymconModuleHelper\IPSViewHTMLPageHelper;
    use OpenLMNBOverviewVisualization;
    use OpenLMNBValueSupport;

    private const REPORT_TIMEZONE = 'Europe/Berlin';
    private const LQI_CAPTIONS = [
        0 => 'Not determinable',
        1 => 'Very good',
        2 => 'Good',
        3 => 'Satisfactory',
        4 => 'Sufficient',
        5 => 'Poor',
        6 => 'Very poor'
    ];

    /**
     * render
     *
     * Rendert einen Luftqualitätsbericht für den Regressionstest.
     *
     * Ruft den produktiven Berichtsrenderer mit den übergebenen Testdaten auf und liefert das erzeugte HTML zurück.
     *
     * @param array $report Aufbereitete Berichtsdaten
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    public function render(array $report): string
    {
        return $this->buildAirQualityReportHtml('daily', $report, true);
    }

    /**
     * renderNative
     *
     * Rendert denselben Bericht mit dem nativen Symcon-Farbschema.
     *
     * Prüft damit, dass die produktive Dokumenterzeugung ohne IPSView-Stilvariablen einen eigenständigen nativen
     * Webinhalt erzeugt.
     *
     * @param array $report Aufbereitete Berichtsdaten
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    public function renderNative(array $report): string
    {
        return $this->buildAirQualityReportHtml('daily', $report, false);
    }

    /**
     * Translate
     *
     * Gibt einen Testtext unverändert zurück.
     *
     * Stellt in der Testumgebung die von Symcon bereitgestellte Übersetzungsmethode nach, ohne eine tatsächliche Übersetzung auszuführen.
     *
     * @param string $value Zu verarbeitender Wert
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    public function Translate(string $value): string
    {
        return $value;
    }

    /**
     * SendDebug
     *
     * Nimmt Debug-Ausgaben der Testumgebung entgegen.
     *
     * Bildet die Symcon-Methode SendDebug im isolierten Renderer-Test als absichtliche No-Op-Methode nach.
     *
     * @param string $message Name beziehungsweise Kontext der Debug-Ausgabe
     * @param mixed $data Zu protokollierende Debug-Daten
     * @param int $format Symcon-Darstellungsformat der Debug-Daten
     *
     * @return void Kein Rückgabewert
     */
    public function SendDebug(string $message, mixed $data, int $format): void
    {
    }

    /**
     * VisualizationAsset
     *
     * Lädt ein Visualisierungsasset der Übersichtsansicht für den Regressionstest.
     *
     * Verwendet den produktiven Visualisierungsordner, damit der Renderer mit denselben CSS-Assets wie das Modul geprüft wird.
     *
     * @param string $filename Dateiname innerhalb des Visualisierungsordners
     *
     * @return string Inhalt des angeforderten Assets
     */
    protected function VisualizationAsset(string $filename): string
    {
        $content = file_get_contents(__DIR__ . '/../OpenLMNB Uebersicht/visualization/' . $filename);

        return is_string($content) ? $content : '';
    }

    /**
     * reportCsvHookUrl
     *
     * Erzeugt eine CSV-Hook-URL für den Renderer-Test.
     *
     * Stellt die URL-Erzeugung des produktiven Übersichtsmoduls innerhalb des isolierten Renderer-Tests nach.
     *
     * @param string $reportType Typ des Luftqualitätsberichts
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function reportCsvHookUrl(string $reportType): string
    {
        return '/hook/test-report?report=' . $reportType;
    }

    /**
     * VisualizationThemeCSS
     *
     * Liefert repräsentative native Symcon-Stilvariablen für den Regressionstest.
     *
     * Stellt den produktiven Theme-Helper im isolierten Renderer-Test nach, damit auch die native Ausgabe vollständig
     * geprüft werden kann.
     *
     * @return string CSS-Variablenblock der nativen Testdarstellung
     */
    private function VisualizationThemeCSS(): string
    {
        return ':root{--symc-background:#fff;--symc-text:#202124;}';
    }

    /**
     * IPSViewStyleRootFontSize
     *
     * Liefert eine deterministische Schriftgröße für den isolierten Renderer-Test.
     *
     * Verhindert, dass der Regressionstest von einer Symcon-Instanzkonfiguration abhängig ist.
     *
     * @return string CSS-kompatible Schriftgröße
     */
    private function IPSViewStyleRootFontSize(): string
    {
        return '16px';
    }

    /**
     * IPSViewStyleCSSVariables
     *
     * Liefert repräsentative gemeinsame Stilvariablen für den isolierten Renderer-Test.
     *
     * Stellt einen minimalen, aber gültigen IPSView-Stil bereit, damit der gemeinsame Dokumentvertrag vollständig
     * geprüft werden kann.
     *
     * @param string $selector CSS-Selektor für den Variablenblock
     * @param string|null $document Im Test nicht benötigtes Quelldokument
     *
     * @return string CSS-Variablenblock der Testdarstellung
     */
    private function IPSViewStyleCSSVariables(string $selector = ':root', ?string $document = null): string
    {
        return $selector . '{--ipsview-background:#fff;--ipsview-text:#202124;}';
    }
}

$fixture = new ReportRendererFixture();
$start = (new DateTimeImmutable('2026-07-22 00:00:00', new DateTimeZone('Europe/Berlin')))->getTimestamp();
$end = (new DateTimeImmutable('2026-07-22 23:59:59', new DateTimeZone('Europe/Berlin')))->getTimestamp();

$report = [
    'start'                 => $start,
    'end'                   => $end,
    'generatedAt'           => $end + 3600,
    'stationCount'          => 2,
    'dataPointCount'        => 48,
    'worstStations'         => ['042 Neukölln'],
    'unavailableComponents' => [],
    'components'            => [[
        'core'                => 'pm10',
        'caption'             => 'Particulate matter PM10',
        'unit'                => 'µg/m³',
        'digits'              => 0,
        'mean'                => 14.25,
        'maximum'             => 28.0,
        'minimum'             => 5.0,
        'maximumStation'      => '042 Neukölln',
        'maximumTimestamp'    => $start + 12 * 3600,
        'worstStations'       => ['042 Neukölln'],
        'worstStationAverage' => 16.5,
        'stationCount'        => 2,
        'dataPointCount'      => 48
    ]],
    'lqi' => [
        'available'     => true,
        'maximum'       => 4,
        'worstStations' => ['042 Neukölln'],
        'points'        => [
            ['timestamp' => $start, 'value' => 2],
            ['timestamp' => $start + 12 * 3600, 'value' => 4],
            ['timestamp' => $end - 3600, 'value' => 3]
        ]
    ]
];

$html = $fixture->render($report);
$nativeHtml = $fixture->renderNative($report);

$markers = [
    'Daily report',
    'Particulate matter PM10',
    'openlmnb-report-lqi-line',
    'openlmnb-report-metrics',
    'window.SYMC_VISUALIZATION',
    '"contractVersion":1',
    '"mode":"ipsview"',
    '--sv-page-background',
    '042 Neukölln',
    '22.07.2026',
    'Download CSV',
    '/hook/test-report?report=daily'
];

foreach ($markers as $marker) {
    if (!str_contains($html, $marker)) {
        fwrite(STDERR, "Missing report renderer marker: {$marker}\n");
        exit(1);
    }
}

foreach ([
    '"mode":"symcon"',
    '--symc-background',
    'openlmnb-symcon-page'
] as $marker) {
    if (!str_contains($nativeHtml, $marker)) {
        fwrite(STDERR, "Missing native report renderer marker: {$marker}\n");
        exit(1);
    }
}

if (str_contains($nativeHtml, '--ipsview-background:#fff')) {
    fwrite(STDERR, "Native report unexpectedly contains IPSView style variables.\n");
    exit(1);
}

$placeholder = $fixture->render(['message' => 'No data']);
if (!str_contains($placeholder, 'No data') || !str_contains($placeholder, 'No report data available.')) {
    fwrite(STDERR, "Report placeholder rendering failed.\n");
    exit(1);
}

echo "Report renderer regression test passed.\n";
