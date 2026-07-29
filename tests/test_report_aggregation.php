<?php

declare(strict_types=1);

class IPSModuleStrict
{
}

require_once __DIR__ . '/../OpenLMNB Uebersicht/module.php';

$instance = new OPENLMNBUebersicht();
$timezone = new DateTimeZone('Europe/Berlin');
$start = new DateTimeImmutable('2026-07-22 00:00:00', $timezone);
$end = new DateTimeImmutable('2026-07-22 23:59:59', $timezone);

$parametersMethod = new ReflectionMethod($instance, 'reportRequestParameters');
$parametersMethod->setAccessible(true);
$parameters = $parametersMethod->invoke($instance, '1h', $start, $end);

if (($parameters['period'] ?? null) !== '1h'
    || ($parameters['timespan'] ?? null) !== 'custom'
    || ($parameters['start']['date'] ?? null) !== '22.07.2026'
    || ($parameters['start']['hour'] ?? null) !== '00'
    || ($parameters['end']['hour'] ?? null) !== '23') {
    fwrite(STDERR, "Unexpected report request parameters.\n");
    exit(1);
}

$recordsMethod = new ReflectionMethod($instance, 'buildReportPollutantRecords');
$recordsMethod->setAccessible(true);
$data = [
    ['station' => 'mc042', 'core' => 'pm10', 'period' => '1h', 'datetime' => '2026-07-22T01:00:00+02:00', 'value' => 12],
    ['station' => 'mc042', 'core' => 'pm10_1h', 'period' => '1h', 'datetime' => '2026-07-22T02:00:00+02:00', 'value' => '14,5'],
    ['station' => 'mc171', 'core' => 'pm10', 'period' => '1h', 'datetime' => '2026-07-22T01:00:00+02:00', 'value' => 20],
    ['station' => 'mc171', 'core' => 'pm10', 'period' => '24h', 'datetime' => '2026-07-22T00:00:00+02:00', 'value' => 99],
    ['station' => 'mc171', 'core' => 'no2', 'period' => '1h', 'datetime' => '2026-07-22T03:00:00+02:00', 'value' => 88],
    ['station' => 'mc999', 'core' => 'pm10', 'period' => '1h', 'datetime' => '2026-07-22T04:00:00+02:00', 'value' => 77],
    ['station' => 'mc042', 'core' => 'pm10', 'period' => '1h', 'datetime' => '2026-07-23T01:00:00+02:00', 'value' => 66],
];
$activeStations = [
    'mc042' => '042 Neukölln',
    'mc171' => '171 Mitte',
];
$records = $recordsMethod->invoke(
    $instance,
    $data,
    'pm10',
    '1h',
    $activeStations,
    $start->getTimestamp(),
    $end->getTimestamp()
);

if (count($records) !== 3) {
    fwrite(STDERR, 'Expected 3 filtered report records, got ' . count($records) . ".\n");
    exit(1);
}

$values = array_column($records, 'value');
if ($values !== [12.0, 20.0, 14.5]) {
    fwrite(STDERR, 'Unexpected report values: ' . json_encode($values) . "\n");
    exit(1);
}

if (($records[0]['station'] ?? '') !== '042 Neukölln' || ($records[1]['station'] ?? '') !== '171 Mitte') {
    fwrite(STDERR, "Station labels were not preserved.\n");
    exit(1);
}

echo "Report aggregation regression test passed.\n";
