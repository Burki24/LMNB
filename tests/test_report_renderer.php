<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/helper/IPSViewHTMLPageHelper.php';
require_once __DIR__ . '/../libs/module/LMNBModuleSupport.php';
require_once __DIR__ . '/../LMNB Uebersicht/visualization/LMNBOverviewVisualization.php';

final class ReportRendererFixture
{
    use \Burki24\SymconModuleHelper\IPSViewHTMLPageHelper;
    use LMNBOverviewVisualization;
    use LMNBValueSupport;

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
        $content = file_get_contents(__DIR__ . '/../LMNB Uebersicht/visualization/' . $filename);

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
     * VisuToolkitDesign
     *
     * Simuliert eine Ausgabe mit lokalen Kartenradien.
     * Der Berichtstest hat keine verknüpfte Zentrale.
     *
     * @param bool $ipsView Ziel der Berichtsausgabe.
     * @return array Leere Designvorgaben.
     */
    private function VisuToolkitDesign(bool $ipsView): array
    {
        return [];
    }

    /**
     * VisuToolkitStatusCSS
     *
     * Simuliert eine Ausgabe ohne Farberweiterung.
     *
     * Der isolierte Renderer benötigt keine Visu-Core-Instanz.
     *
     * @return string Leeres Stylesheet.
     */
    private function VisuToolkitStatusCSS(): string
    {
        return '';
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
$retrievedAt = (new DateTimeImmutable('2026-07-24T22:30:00+00:00'))->getTimestamp();

$report = [
    'start'                 => $start,
    'end'                   => $end,
    'generatedAt'           => $end + 3600,
    'blumeRetrievedAt'      => [$retrievedAt, $start, $retrievedAt],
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

foreach ([$html, $nativeHtml] as $renderedReport) {
    foreach ([
        'luftdaten.berlin.de - Berliner Luftgütemessnetz / 22.07.2026, 25.07.2026',
        'href="https://daten.berlin.de/datensaetze/luftdaten-berlin"',
        'href="https://www.govdata.de/dl-de/by-2-0"',
        'Data processed by LMNB'
    ] as $marker) {
        if (!str_contains($renderedReport, $marker)) {
            fwrite(STDERR, "Missing report source marker: {$marker}\n");
            exit(1);
        }
    }
}

$markers = [
    'Daily report',
    'Particulate matter PM10',
    'lmnb-report-lqi-line',
    'lmnb-report-metrics',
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
    'lmnb-symcon-page'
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

$resolveAlertUrl = new ReflectionMethod($fixture, 'blumeAlertUrl');
$renderAlerts = new ReflectionMethod($fixture, 'buildAlertHtml');
$fallbackUrl = 'https://luftdaten.berlin.de/api/alerts';
$directUrl = 'https://luftdaten.berlin.de/lqi#notice';
foreach (['', '//example.org/notice', 'https://example.org/notice', 'javascript:alert(1)'] as $url) {
    if ($resolveAlertUrl->invoke($fixture, $url) !== $fallbackUrl) {
        fwrite(STDERR, "Unexpected original notice fallback for {$url}\n");
        exit(1);
    }
}

$alert = [
    'level'        => 'info',
    'levelCaption' => 'Information',
    'title'        => 'Test notice',
    'summary'      => 'Short summary',
    'body'         => 'The complete body contains < and >. End of the original notice.',
    'originalUrl'  => $resolveAlertUrl->invoke($fixture, '/lqi#notice')
];
$alertHtml = $renderAlerts->invoke($fixture, [$alert], false, $retrievedAt);
$alert['originalUrl'] = $fallbackUrl;
$fallbackHtml = $renderAlerts->invoke($fixture, [$alert], true, $retrievedAt);
if (!str_contains($alertHtml, 'href="' . $directUrl . '"')
    || !str_contains($alertHtml, '>Original notice</a>')
    || !str_contains($alertHtml, 'The complete body contains &lt; and &gt;. End of the original notice.')
    || !str_contains($alertHtml, 'Berliner Luftgütemessnetz / 25.07.2026')
    || !str_contains($fallbackHtml, 'href="' . $fallbackUrl . '"')
    || !str_contains($fallbackHtml, '>Original notices (BLUME)</a>')) {
    fwrite(STDERR, "Original notice rendering failed.\n");
    exit(1);
}

echo "Report renderer regression test passed.\n";
