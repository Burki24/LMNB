<?php

declare(strict_types=1);

/** Minimal native boundary: all transport data is synthetic and no HTTP call is made. */
class IPSModuleStrict
{
    public int $InstanceID = 12345;
    public array $debug = [];
    public bool $brokenDebug = false;
    /**
     * SendDebug
     *
     * Erfasst native Debug-Ausgaben für den Regressionstest.
     *
     * Simuliert auch einen ausgefallenen Debug-Kanal ohne Netzwerkzugriff.
     *
     * @param string $Message Native Kategorie
     * @param string $Data Strukturierte Debug-Nutzlast
     * @param int $Format Natives Format
     * @return bool Ergebnis des Kanals
     * @throws RuntimeException Bei simuliertem Kanalausfall
     */
    protected function SendDebug(string $Message, string $Data, int $Format): bool
    {
        if ($this->brokenDebug) {
            throw new RuntimeException('synthetic-private-channel-secret');
        }
        $this->debug[] = ['Message' => $Message, 'Data' => $Data];
        return true;
    }
    /**
     * SetStatus
     *
     * Simuliert die native Statusausgabe.
     *
     * Verhindert Abhängigkeiten von einer laufenden Symcon-Instanz.
     *
     * @param int $Status Angeforderter Status
     * @return bool Annahme der Ausgabe
     */
    protected function SetStatus(int $Status): bool
    {
        return true;
    }
}

require_once __DIR__ . '/../LMNB API/module.php';

final class DebugLmnbClient extends IPSModuleStrict
{
    use LMNBDebugSupport;
    use LMNBApiClientSupport;
    private const DATA_ID_REQUEST = '{557422BE-DD43-4EFC-B878-BD306B54760C}';
    public int $requests = 0;
    public bool $reject = false;
    /**
     * Run
     *
     * Ruft den echten Parent-Client auf.
     *
     * Prüft den öffentlichen Verarbeitungspfad mit synthetischen Antworten.
     *
     * @return array Unveränderte API-Daten
     */
    public function Run(): array
    {
        return $this->requestLmnbApi('GetStations');
    }
    /**
     * Legacy
     *
     * Löst eine ältere Helper-Diagnose aus.
     *
     * Verwendet einen synthetischen Geheimwert zur Prüfung des Ausgangsadapters.
     *
     * @return void Kein Rückgabewert
     */
    public function Legacy(): void
    {
        $this->SendDebug('Legacy', 'synthetic-private-token', 0);
    }
    /**
     * SendDataToParent
     *
     * Simuliert den nativen Parent-Transport.
     *
     * Zählt tatsächliche Übergaben und liefert kontrollierte Antworten.
     *
     * @param string $Data Tatsächlich übergebene Anfrage
     * @return string Synthetische Splitterantwort
     */
    protected function SendDataToParent(string $Data): string
    {
        ++$this->requests;
        return $this->reject
            ? '{"Success":false,"Error":"synthetic-private-token"}'
            : '{"Success":true,"Data":[{"name":"synthetic-private-token"}]}';
    }
}

/**
 * checkDebug
 *
 * Prüft eine beobachtbare Debug-Anforderung.
 *
 * Bricht den Regressionstest bei abweichendem Verhalten mit klarer Meldung ab.
 *
 * @param bool $condition Beobachtetes Ergebnis
 * @param string $message Erklärung der Anforderung
 * @return void Kein Rückgabewert
 * @throws RuntimeException Bei nicht erfüllter Anforderung
 */
function checkDebug(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$client = new DebugLmnbClient();
checkDebug($client->Run() === [['name' => 'synthetic-private-token']], 'Successful parent payload must remain unchanged.');
checkDebug($client->requests === 1, 'Logging must not repeat the parent request.');
$first = array_map(static fn (array $row): array => json_decode($row['Data'], true, 512, JSON_THROW_ON_ERROR), $client->debug);
checkDebug(count(array_unique(array_column($first, 'Vorgang'))) === 1, 'One request needs one operation identifier.');
checkDebug(str_contains(json_encode($first, JSON_UNESCAPED_UNICODE), 'Gültige API-Antwort'), 'Successful response must explain acceptance.');
$client->Legacy();
$client->reject = true;
try {
    $client->Run();
    throw new LogicException('Rejected API data must preserve the exception contract.');
} catch (RuntimeException $exception) {
    checkDebug($exception->getMessage() === 'synthetic-private-token', 'Original exception contract must be preserved.');
}
checkDebug($client->requests === 2, 'Rejected request must also be performed exactly once.');
$api = new LMNBApi();
$response = json_decode($api->ForwardData('{invalid synthetic-private-token'), true, 512, JSON_THROW_ON_ERROR);
checkDebug($response['Success'] === false && $response['ErrorCode'] === 'INVALID_JSON', 'Malformed child JSON needs the original structured rejection.');
$rows = array_merge($client->debug, $api->debug);
$depth = [];
foreach ($rows as $row) {
    checkDebug(!str_contains($row['Data'], 'synthetic-private-token'), 'Payload, legacy and exception secrets must never appear in debug.');
    checkDebug(preg_match('/ \| (START|ENDE|AKTION|SENDEN|EMPFANG|FEHLER) \| [A-Za-z_]+:\d+$/', $row['Message']) === 1, 'Envelope needs event, function and real line.');
    $data = json_decode($row['Data'], true, 512, JSON_THROW_ON_ERROR);
    $key = $data['Vorgang'] . ':' . $data['Aufruf'];
    $depth[$key] = ($depth[$key] ?? 0) + (str_contains($row['Message'], ' | START | ') ? 1 : (str_contains($row['Message'], ' | ENDE | ') ? -1 : 0));
}
checkDebug(array_sum(array_map('abs', $depth)) === 0, 'Success, rejection, legacy diagnostics and exceptions need balanced starts and ends.');
$client->brokenDebug = true;
$client->reject = false;
checkDebug($client->Run() === [['name' => 'synthetic-private-token']] && $client->requests === 3, 'Broken debug channel must not change the request or result.');
echo "LMNB debug flow, confidentiality and unchanged parent behavior passed.\n";
