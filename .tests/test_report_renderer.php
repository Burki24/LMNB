<?php

declare(strict_types=1);

require_once __DIR__ . '/../.shared/visualization/SymconVisualization.php';
require_once __DIR__ . '/../LMNB Uebersicht/visualization/OverviewVisualization.php';

final class ReportRendererFixture
{
    use LMNBOverviewVisualization;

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

    public function render(array $report): string
    {
        return $this->buildAirQualityReportHtml('daily', $report);
    }

    public function Translate(string $value): string
    {
        return $value;
    }

    public function SendDebug(string $message, mixed $data, int $format): void
    {
    }

    public function ReadPropertyInteger(string $name): int
    {
        return 0;
    }

    private function reportCsvHookUrl(string $reportType): string
    {
        return '/hook/test-report?report=' . $reportType;
    }

    private function stringValue(mixed $value, string $default = ''): string
    {
        return is_string($value) ? trim($value) : $default;
    }
}

$fixture = new ReportRendererFixture();
$start = (new DateTimeImmutable('2026-07-22 00:00:00', new DateTimeZone('Europe/Berlin')))->getTimestamp();
$end = (new DateTimeImmutable('2026-07-22 23:59:59', new DateTimeZone('Europe/Berlin')))->getTimestamp();

$html = $fixture->render([
    'start' => $start,
    'end' => $end,
    'generatedAt' => $end + 3600,
    'stationCount' => 2,
    'dataPointCount' => 48,
    'worstStations' => ['042 Neukölln'],
    'unavailableComponents' => [],
    'components' => [[
        'core' => 'pm10',
        'caption' => 'Particulate matter PM10',
        'unit' => 'µg/m³',
        'digits' => 0,
        'mean' => 14.25,
        'maximum' => 28.0,
        'minimum' => 5.0,
        'maximumStation' => '042 Neukölln',
        'maximumTimestamp' => $start + 12 * 3600,
        'worstStations' => ['042 Neukölln'],
        'worstStationAverage' => 16.5,
        'stationCount' => 2,
        'dataPointCount' => 48
    ]],
    'lqi' => [
        'available' => true,
        'maximum' => 4,
        'worstStations' => ['042 Neukölln'],
        'points' => [
            ['timestamp' => $start, 'value' => 2],
            ['timestamp' => $start + 12 * 3600, 'value' => 4],
            ['timestamp' => $end - 3600, 'value' => 3]
        ]
    ]
]);

$markers = [
    'Daily report',
    'Particulate matter PM10',
    'lmnb-report-lqi-line',
    'lmnb-report-metrics',
    'window.SYMC_VISUALIZATION_CONFIG',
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

$placeholder = $fixture->render(['message' => 'No data']);
if (!str_contains($placeholder, 'No data') || !str_contains($placeholder, 'No report data available.')) {
    fwrite(STDERR, "Report placeholder rendering failed.\n");
    exit(1);
}

echo "Report renderer regression test passed.\n";
