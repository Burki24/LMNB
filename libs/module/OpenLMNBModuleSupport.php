<?php

declare(strict_types=1);

use Burki24\SymconModuleHelper\DataFlowHelper;
use Burki24\SymconModuleHelper\ParentConnectionHelper;
use Burki24\SymconModuleHelper\VariableHelper;

require_once __DIR__ . '/../helper/DataFlowHelper.php';
require_once __DIR__ . '/../helper/ParentConnectionHelper.php';
require_once __DIR__ . '/../helper/VariableHelper.php';

/**
 * OpenLMNBValueSupport
 *
 * Bündelt kleine, OpenLMNB-intern verwendete String- und JSON-Konvertierungen.
 *
 * Der Trait bleibt bewusst innerhalb der OpenLMNB-Library, weil die beiden Hilfen
 * bislang keinen eigenständigen, modulübergreifenden Helper rechtfertigen.
 */
trait OpenLMNBValueSupport
{
    /**
     * stringValue
     *
     * Liest und bereinigt einen Stringwert.
     *
     * Trimmt gültige Stringwerte und liefert bei einem anderen Datentyp den angegebenen Standardwert zurück.
     *
     * @param mixed $value Zu verarbeitender Wert
     * @param string $default Standardwert für fehlende oder ungültige Daten
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function stringValue(mixed $value, string $default = ''): string
    {
        return is_string($value) ? trim($value) : $default;
    }


    /**
     * escapeHtml
     *
     * Maskiert einen dynamischen Wert für die sichere HTML-Ausgabe.
     *
     * Verwendet die zentrale Kodierung für alle Stations- und Übersichtsrenderer, damit dynamische Inhalte nicht
     * ungefiltert in eigenständige HTML-Dokumente gelangen.
     *
     * @param string $value Zu maskierender Text
     *
     * @return string HTML-sicher kodierter Text
     */
    private function escapeHtml(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * encodeJson
     *
     * Kodiert Daten als JSON.
     *
     * Kodiert den übergebenen Wert mit den innerhalb von OpenLMNB verwendeten JSON-Optionen und liefert bei einem
     * Kodierungsfehler den angegebenen Fallback zurück.
     *
     * @param mixed $value Zu verarbeitender Wert
     * @param string $fallback Rückgabewert für den Fehlerfall
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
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


/**
 * OpenLMNBVisualizationSupport
 *
 * Bündelt die gemeinsame Einbindung der zentralen IPSView- und HTML-Seiten-Helper.
 */
trait OpenLMNBVisualizationSupport
{
    /**
     * injectIPSViewStyleFormItems
     *
     * Fügt die zentralen IPSView-Stileinstellungen in das Modulformular ein.
     *
     * Durchsucht verschachtelte Formularelemente nach dem gemeinsamen Einfügemarker und ersetzt ihn durch die vom
     * IPSViewStyleHelper erzeugten, übersetzten Bedienelemente.
     *
     * @param array<int,array<string,mixed>> $elements Formularelemente des konkreten Moduls
     *
     * @return void Kein Rückgabewert
     */
    private function injectIPSViewStyleFormItems(array &$elements): void
    {
        foreach ($elements as &$element) {
            if (
                ($element['type'] ?? null) === 'ExpansionPanel'
                && ($element['caption'] ?? null) === 'IPSView'
                && isset($element['items'])
                && is_array($element['items'])
            ) {
                foreach ($element['items'] as $index => $item) {
                    if (($item['caption'] ?? null) !== 'Configure the shared IPSView style used by the standalone HTML page.') {
                        continue;
                    }

                    array_splice($element['items'], $index, 1, $this->IPSViewStyleFormItems('220px'));

                    return;
                }
            }

            if (!isset($element['items']) || !is_array($element['items'])) {
                continue;
            }

            $this->injectIPSViewStyleFormItems($element['items']);
        }
    }

    /**
     * ipsViewRootFontSize
     *
     * Ermittelt die konfigurierte Grundschriftgröße für eigenständige IPSView-Seiten.
     *
     * Verknüpft die vom Stil gelieferte Basisschriftgröße mit der eingestellten Skalierung und begrenzt das Ergebnis
     * auf einen sicheren Bereich für responsive Webinhalt-Darstellungen.
     *
     * @return string CSS-kompatible Schriftgröße in Pixeln
     */
    private function ipsViewRootFontSize(): string
    {
        $style = $this->IPSViewResolvedStyle();
        $scale = max(60, min(200, $this->ReadPropertyInteger('IPSViewStyleFontScale'))) / 100;
        $fontSize = max(8, min(64, (int) round((float) $style['FontSize'] * $scale)));

        return $fontSize . 'px';
    }

    /**
     * ipsViewStyleCss
     *
     * Liefert die zentral aufgelösten IPSView-CSS-Variablen.
     *
     * Erzeugt die gemeinsame Stilbasis für Stationsinformationen, Historien und berlinweite Übersichtsseiten, ohne
     * dass die einzelnen Module eigene Grundfarben oder Effekte festlegen.
     *
     * @return string Vollständiger CSS-Variablenblock für den Dokumentkopf
     */
    private function ipsViewStyleCss(): string
    {
        return $this->IPSViewStyleCSSVariables(':root');
    }
}

/**
 * OpenLMNBApiClientSupport
 *
 * Bündelt die gemeinsame Kommunikation der OpenLMNB-Kindmodule mit dem API-Splitter.
 *
 * Der Trait übernimmt Parent-Erkennung, Antwortvalidierung und die einheitliche
 * Behandlung von API-Transportdaten.
 */
trait OpenLMNBApiClientSupport
{
    use DataFlowHelper;
    use ParentConnectionHelper;

    /**
     * ReceiveData
     *
     * Verarbeitet eingehende Daten der Parent-Schnittstelle.
     *
     * Da die Kindmodule synchron anfragen, werden unerwartete Push-Daten lediglich protokolliert.
     *
     * @param string $JSONString JSON-Nutzdaten der Symcon-Schnittstelle
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    public function ReceiveData(string $JSONString): string
    {
        $this->SendDebug(__FUNCTION__, $JSONString, 0);

        return '';
    }

    /**
     * isParentReadyForRequests
     *
     * Prüft, ob der OpenLMNB-API-Parent für Anfragen bereit ist.
     *
     * Kontrolliert Kernelstatus, aktive Parent-Verbindung, Instanzstatus und Modul-GUID, bevor Daten an den Splitter
     * gesendet werden.
     *
     * @return bool True bei erfolgreicher beziehungsweise positiver Auswertung, sonst false
     */
    private function isParentReadyForRequests(): bool
    {
        if (IPS_GetKernelRunlevel() !== KR_READY || !$this->HasParent() || !$this->HasActiveParent()) {
            return false;
        }

        $parentID = $this->GetParentID();
        $parent = $parentID > 0 ? @IPS_GetInstance($parentID) : false;

        if (!is_array($parent)) {
            return false;
        }

        $parentModuleID = $parent['ModuleInfo']['ModuleID'] ?? null;

        return ($parent['InstanceStatus'] ?? 0) === IS_ACTIVE
            && is_string($parentModuleID)
            && strcasecmp($parentModuleID, self::API_MODULE_ID) === 0;
    }

    /**
     * requestOpenLmnbApi
     *
     * Ruft Daten über den OpenLMNB-API-Splitter ab.
     *
     * Kodiert die Anfrage, sendet sie synchron an den Parent und validiert die einheitliche Splitterantwort.
     *
     * @param string $command Auszuführender API-Befehl
     * @param ?string $code Optionaler API- oder Stationscode
     * @param array $parameters Zusätzliche Parameter für die Verarbeitung
     * @param bool $suppressInterfaceWarnings True, wenn vorübergehende Parent-Interfacefehler nicht protokolliert werden sollen
     *
     * @return array Aufbereitete Daten in der beschriebenen Struktur
     *
     * @throws \RuntimeException Wenn eine benötigte Ressource oder Schnittstelle nicht verfügbar ist
     *
     * @throws \UnexpectedValueException Wenn geladene Daten nicht der erwarteten Struktur entsprechen
     */
    private function requestOpenLmnbApi(
        string $command,
        ?string $code = null,
        array $parameters = [],
        bool $suppressInterfaceWarnings = false
    ): array {
        $request = [
            'Command'    => $command,
            'Parameters' => $parameters
        ];

        if ($code !== null && $code !== '') {
            $request['Code'] = $code;
        }

        try {
            $requestJson = $this->EncodeDataFlowMessage(self::DATA_ID_REQUEST, $request);
        } catch (JsonException $exception) {
            throw new RuntimeException('The API request could not be encoded.', 0, $exception);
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
     * statusForException
     *
     * Ermittelt den Modulstatus für eine Ausnahme.
     *
     * Ordnet bekannte Fehlerarten einem passenden Symcon-Statuscode zu und liefert für unbekannte Fehler einen allgemeinen Fehlerstatus.
     *
     * @param Throwable $exception Auszuwertende Exception
     *
     * @return int Ermittelter Ganzzahlwert
     */
    private function statusForException(Throwable $exception): int
    {
        return $exception instanceof UnexpectedValueException
            ? self::STATUS_INVALID_RESPONSE
            : self::STATUS_API_ERROR;
    }
}



/**
 * OpenLMNBConnectedApiClientSupport
 *
 * Ergänzt den allgemeinen API-Client um den Datenfluss verbundener OpenLMNB-Kindmodule.
 *
 * Station und Übersicht verwenden denselben Connect-Datenfluss und dasselbe
 * konfigurierbare Aktualisierungsintervall.
 */
trait OpenLMNBConnectedApiClientSupport
{
    use OpenLMNBApiClientSupport;

    /**
     * GetCompatibleParents
     *
     * Liefert die kompatiblen Parent-Module.
     *
     * Erzeugt die von Symcon erwartete JSON-Beschreibung für den zulässigen Datenfluss zum OpenLMNB-API-Splitter.
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    public function GetCompatibleParents(): string
    {
        return sprintf('{"type":"connect","moduleIDs":["%s"]}', self::API_MODULE_ID);
    }

    /**
     * setConfiguredTimer
     *
     * Setzt den konfigurierten Aktualisierungstimer.
     *
     * Liest das Aktualisierungsintervall der Instanz, begrenzt es auf den zulässigen Bereich und setzt den zugehörigen
     * Symcon-Timer.
     *
     * @return void Kein Rückgabewert
     */
    private function setConfiguredTimer(): void
    {
        $intervalMinutes = max(0, min(1440, $this->ReadPropertyInteger('UpdateInterval')));
        $this->SetTimerInterval(self::TIMER_UPDATE, $intervalMinutes * 60_000);
    }


    /**
     * scheduleParentConnectionCheck
     *
     * Plant die verzögerte Prüfung der Parent-Verbindung.
     *
     * Aktiviert den Parent-Initialisierungstimer mit einer kurzen instanzabhängigen Staffelung, sobald Kernel und
     * Parent grundsätzlich verfügbar sind.
     *
     * @return void Kein Rückgabewert
     *
     * @see \IPSModule::SetTimerInterval()
     */
    private function scheduleParentConnectionCheck(): void
    {
        if (IPS_GetKernelRunlevel() !== KR_READY || !$this->HasParent()) {
            return;
        }

        $staggerMilliseconds = ($this->InstanceID % 10) * 200;
        $this->SetTimerInterval(
            self::TIMER_PARENT_CONNECTION,
            self::PARENT_CONNECTION_DELAY_MS + $staggerMilliseconds
        );
    }
}

/**
 * OpenLMNBWarningSupport
 *
 * Zentralisiert die technische Verwaltung und Zustellung von OpenLMNB-Warnzuständen.
 *
 * Die fachliche Ermittlung der Warnungen verbleibt in Station und Übersicht;
 * Persistenz, Statusvariablen und Push-Zustellung werden gemeinsam umgesetzt.
 */
trait OpenLMNBWarningSupport
{
    use VariableHelper;

    /**
     * readWarningStates
     *
     * Liest die gespeicherten Warnzustände.
     *
     * Dekodiert das Warnzustandsattribut und liefert nur eine gültige Zustandsstruktur für die weitere Warnlogik
     * zurück.
     *
     * @return array Aufbereitete Daten in der beschriebenen Struktur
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
     * setWarningValues
     *
     * Aktualisiert die Warnstatusvariablen.
     *
     * Schreibt Anzahl, Aktivstatus und Detailtext der aktuell aktiven Warnungen in die dafür vorgesehenen
     * Instanzvariablen.
     *
     * @param array $states Zu verarbeitende Warnzustände
     *
     * @return void Kein Rückgabewert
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

        natcasesort($details);
        $details = array_values(array_unique($details));

        if ($this->VariableExists('WarningActive')) {
            $this->SetValue('WarningActive', $states !== []);
        }
        if ($this->VariableExists('ActiveWarningCount')) {
            $this->SetValue('ActiveWarningCount', count($states));
        }
        if ($this->VariableExists('WarningDetails')) {
            $this->SetValue('WarningDetails', implode(PHP_EOL, $details));
        }
    }

    /**
     * setLastWarning
     *
     * Speichert den Zeitpunkt der letzten Warnung.
     *
     * Aktualisiert die zugehörige Statusvariable mit dem aktuellen oder übergebenen Zeitstempel, sofern die Variable
     * vorhanden ist.
     *
     * @param int $timestamp Unix-Zeitstempel
     *
     * @return void Kein Rückgabewert
     */
    private function setLastWarning(int $timestamp): void
    {
        $this->WriteAttributeInteger('LastWarningNotification', $timestamp);
        if ($this->VariableExists('LastWarning')) {
            $this->SetValue('LastWarning', $timestamp);
        }
    }

    /**
     * postWarningNotification
     *
     * Sendet eine Warnung an die ausgewählte Visualisierung.
     *
     * Prüft die konfigurierte Visualisierung, begrenzt Titel und Text und übermittelt die Benachrichtigung über
     * VISU_PostNotification.
     *
     * @param string $title Titel der Ausgabe oder Benachrichtigung
     * @param string $text Textinhalt der Ausgabe oder Benachrichtigung
     * @param bool $recovery True für eine Entwarnung, false für eine Warnmeldung
     *
     * @return bool True bei erfolgreicher beziehungsweise positiver Auswertung, sonst false
     */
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

    /**
     * truncateNotificationText
     *
     * Kürzt einen Benachrichtigungstext auf die zulässige Länge.
     *
     * Berücksichtigt nach Möglichkeit UTF-8-Zeichen und ergänzt bei einer Kürzung ein Auslassungszeichen.
     *
     * @param string $value Zu verarbeitender Wert
     * @param int $maximumLength Maximal zulässige Zeichenanzahl
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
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
        preg_match_all('/./us', $value, $matches);
        if (isset($matches[0]) && is_array($matches[0])) {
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
}
