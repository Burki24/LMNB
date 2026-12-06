<?php

declare(strict_types=1);

const IS_ACTIVE = 102;
const STATION_INSTANCES = [
    20001 => [10002, 'mc001'],
    20002 => [10002, 'mc002'],
    20003 => [10002, '123'],
    20004 => [10003, 'mc004']
];

class IPSModuleStrict
{
    public int $InstanceID = 10001;
    public int $status = IS_ACTIVE;
    public string $parentResponse = '';

    /**
     * SendDataToParent
     *
     * Liefert die Testantwort des Splitters.
     *
     * Der echte Datenfluss verarbeitet diese Antwort ohne Netzverbindung.
     *
     * @param string $request JSON-Anfrage an den Splitter
     * @return string Antwort des Test-Splitters
     */
    protected function SendDataToParent(string $request): string
    {
        return $this->parentResponse;
    }

    /**
     * ReadPropertyBoolean
     *
     * Liefert den Standard für die Anzeige inaktiver Stationen.
     *
     * So prüft der Test, dass vorhandene Instanzen auch mit aktivem Filter sichtbar bleiben.
     *
     * @param string $property Name der Eigenschaft
     * @return bool Der Anzeigefilter blendet inaktive Stationen standardmäßig aus
     */
    protected function ReadPropertyBoolean(string $property): bool
    {
        return false;
    }

    /**
     * Translate
     *
     * Liefert den englischen Quelltext.
     *
     * Der Test kann die Statusbeschriftung unabhängig von der Systemsprache prüfen.
     *
     * @param string $text Zu übersetzender Text
     * @return string Unveränderter Quelltext
     */
    protected function Translate(string $text): string
    {
        return $text;
    }

    /**
     * SetStatus
     *
     * Speichert den vom Modul gesetzten Status.
     *
     * Der Test prüft, dass ein API-Ausfall trotz sichtbarer Instanzen erkennbar bleibt.
     *
     * @param int $status Status der Instanz
     * @return bool Bestätigung der Statusänderung
     */
    protected function SetStatus(int $status): bool
    {
        $this->status = $status;
        return true;
    }
}

/**
 * IPS_GetInstance
 *
 * Liefert Instanzinformationen für die synthetischen Verbindungen.
 *
 * Der Konfigurator selbst hängt an Splitter 10002.
 *
 * @param int $instanceID ID der Testinstanz
 * @return array{ConnectionID: int} Verbindung zum Splitter
 */
function IPS_GetInstance(int $instanceID): array
{
    return ['ConnectionID' => $instanceID === 10001 ? 10002 : STATION_INSTANCES[$instanceID][0]];
}

/**
 * IPS_InstanceExists
 *
 * Prüft, ob die abgefragte Testinstanz existiert.
 *
 * Beide Splitter und alle konfigurierten Stationsinstanzen existieren.
 *
 * @param int $instanceID ID der gesuchten Testinstanz
 * @return bool Ob die Instanz zur Testumgebung gehört
 */
function IPS_InstanceExists(int $instanceID): bool
{
    return $instanceID === 10002 || $instanceID === 10003 || isset(STATION_INSTANCES[$instanceID]);
}

/**
 * IPS_GetInstanceListByModuleID
 *
 * Liefert die vorhandenen Stationen beider Splitter.
 *
 * Der Konfigurator muss die fremde Verbindung selbst herausfiltern.
 *
 * @param string $moduleID Modulkennung der Station
 * @return list<int> Instanz-IDs beider Splitter
 */
function IPS_GetInstanceListByModuleID(string $moduleID): array
{
    return array_keys(STATION_INSTANCES);
}

/**
 * IPS_GetConfiguration
 *
 * Liefert den gespeicherten Stationscode als Instanzkonfiguration.
 *
 * Der Konfigurator liest damit dieselbe Eigenschaft wie im laufenden System.
 *
 * @param int $instanceID ID der Stationsinstanz
 * @return string Konfiguration der Stationsinstanz als JSON
 */
function IPS_GetConfiguration(int $instanceID): string
{
    return json_encode(['StationCode' => STATION_INSTANCES[$instanceID][1]], JSON_THROW_ON_ERROR);
}

require_once __DIR__ . '/../LMNB Konfigurator/module.php';

$configurator = new LMNBKonfigurator();
$configurator->parentResponse = json_encode(['Success' => true, 'Data' => [
    ['code' => 'mc001', 'name' => 'Active station', 'active' => true],
    ['code' => 'mc002', 'active' => false],
    ['code' => 'mc003', 'active' => true],
    ['code' => 'mc005', 'active' => false]
]], JSON_THROW_ON_ERROR);
$form = json_decode($configurator->GetConfigurationForm(), true, 512, JSON_THROW_ON_ERROR);
$rows = array_column($form['actions'][0]['values'], null, 'code');

if (($rows[123]['instanceID'] ?? null) !== 20003
    || ($rows[123]['code'] ?? null) !== '123'
    || ($rows[123]['activeState'] ?? null) !== 'No API data'
    || array_key_exists('create', $rows[123])) {
    throw new RuntimeException('An existing station missing from the API must remain visible without a creation action.');
}

if (($rows['mc001']['instanceID'] ?? null) !== 20001
    || ($rows['mc002']['instanceID'] ?? null) !== 20002
    || ($rows['mc003']['create']['configuration']['StationCode'] ?? null) !== 'mc003'
    || isset($rows['mc004']) || isset($rows['mc005']) || count($rows) !== 4) {
    throw new RuntimeException('The configurator must preserve the station filter and normal creation options.');
}

foreach ([
    ['{"Success":true,"Data":[]}', IS_ACTIVE],
    ['{"Success":false,"Error":"API unavailable"}', 200],
    ['invalid JSON', 201]
] as [$response, $status]) {
    $configurator->parentResponse = $response;
    $form = json_decode($configurator->GetConfigurationForm(), true, 512, JSON_THROW_ON_ERROR);
    $rows = $form['actions'][0]['values'];
    if (array_column($rows, 'instanceID') !== [20003, 20001, 20002] || $configurator->status !== $status) {
        throw new RuntimeException('Empty, unavailable or invalid API data must retain the existing stations and report the appropriate status.');
    }
}

echo "Configurator station retention regression test passed.\n";
