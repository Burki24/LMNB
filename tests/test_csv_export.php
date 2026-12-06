<?php

declare(strict_types=1);

class IPSModuleStrict
{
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
     * ReadAttributeString
     *
     * Liest ein simuliertes Stringattribut.
     *
     * Stellt die für den CSV-Regressionstest benötigten Stationsmetadaten ohne eine laufende Symcon-Instanz bereit.
     *
     * @param string $name Name des zu verarbeitenden Elements
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    public function ReadAttributeString(string $name): string
    {
        return match ($name) {
            'StationMetadata' => '{"code":"mc042","name":"042 Neukölln"}',
            default           => '{}'
        };
    }

    /**
     * ReadPropertyString
     *
     * Liest eine simulierte Stringeigenschaft.
     *
     * Stellt den für den CSV-Regressionstest benötigten Stationscode ohne eine laufende Symcon-Instanz bereit.
     *
     * @param string $name Name des zu verarbeitenden Elements
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    public function ReadPropertyString(string $name): string
    {
        return $name === 'StationCode' ? 'mc042' : '';
    }
}

require_once __DIR__ . '/../libs/export/SymconCsvExport.php';
require_once __DIR__ . '/../LMNB Station/module.php';
require_once __DIR__ . '/../LMNB Uebersicht/module.php';

$station = new LMNBStation();
$historyMethod = new ReflectionMethod($station, 'buildHistoryCsvExport');
$historyMethod->setAccessible(true);
$retrievedAt = (new DateTimeImmutable('2026-07-24T22:30:00+00:00'))->getTimestamp();

[$historyFilename, $historyCsv] = $historyMethod->invoke(
    $station,
    [
        'pm10' => [
            'caption'       => 'Particulate matter PM10',
            'unit'          => 'µg/m³',
            'decimalPoints' => 0
        ],
        'co' => [
            'caption'       => 'Carbon monoxide (CO)',
            'unit'          => 'mg/m³',
            'decimalPoints' => 1
        ]
    ],
    [
        'pm10' => [
            ['timestamp' => 1784776800, 'value' => 12.0],
            ['timestamp' => 1784780400, 'value' => 14.0]
        ],
        'co' => [
            ['timestamp' => 1784776800, 'value' => 0.2]
        ]
    ],
    ['period' => '1h', 'timespan' => 'lastday'],
    $retrievedAt
);

if (!str_starts_with($historyFilename, 'LMNB_mc042_History_')
    || !str_starts_with($historyCsv, "\xEF\xBB\xBF")
    || !str_contains($historyCsv, 'Station;"Station code";"Measurement time"')
    || !str_contains($historyCsv, 'Particulate matter PM10')
    || !str_contains($historyCsv, ';0,2;mg/m³;"luftdaten.berlin.de - Berliner Luftgütemessnetz / 25.07.2026"')) {
    fwrite(STDERR, "History CSV export regression test failed.\n");
    exit(1);
}

$overview = new LMNBUebersicht();
$reportMethod = new ReflectionMethod($overview, 'buildReportCsvExport');
$reportMethod->setAccessible(true);
$start = (new DateTimeImmutable('2026-07-22 00:00:00', new DateTimeZone('Europe/Berlin')))->getTimestamp();
$end = (new DateTimeImmutable('2026-07-22 23:59:59', new DateTimeZone('Europe/Berlin')))->getTimestamp();

[$reportFilename, $reportCsv] = $reportMethod->invoke($overview, 'daily', [
    'start'                 => $start,
    'end'                   => $end,
    'generatedAt'           => $end + 3600,
    'blumeRetrievedAt'      => [$retrievedAt],
    'stationCount'          => 2,
    'dataPointCount'        => 48,
    'worstStations'         => ['042 Neukölln'],
    'unavailableComponents' => ['Benzene'],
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
        'points'        => [[
            'timestamp' => $start + 12 * 3600,
            'value'     => 4,
            'stations'  => ['042 Neukölln']
        ]]
    ]
]);

if ($reportFilename !== 'LMNB_Berlin_DailyReport_20260722.csv'
    || !str_contains($reportCsv, 'Period maximum')
    || !str_contains($reportCsv, 'Particulate matter PM10')
    || !str_contains($reportCsv, 'LQI trend')
    || !str_contains($reportCsv, 'Sufficient')
    || !str_contains($reportCsv, '"Unavailable pollutants";Benzene')) {
    fwrite(STDERR, "Report CSV export regression test failed.\n");
    exit(1);
}

foreach ([$historyCsv, $reportCsv] as $csv) {
    foreach ([
        'luftdaten.berlin.de - Berliner Luftgütemessnetz / 25.07.2026',
        'https://daten.berlin.de/datensaetze/luftdaten-berlin',
        'Datenlizenz Deutschland – Namensnennung – Version 2.0 (https://www.govdata.de/dl-de/by-2-0)',
        'Data processed by LMNB'
    ] as $marker) {
        if (!str_contains($csv, $marker)) {
            fwrite(STDERR, "Missing CSV source marker: {$marker}\n");
            exit(1);
        }
    }
}

$formulaSafe = SymconCsvExportHelper::safeText('=1+1');
if ($formulaSafe !== "'=1+1") {
    fwrite(STDERR, "CSV formula protection regression test failed.\n");
    exit(1);
}

echo "CSV export regression test passed.\n";
