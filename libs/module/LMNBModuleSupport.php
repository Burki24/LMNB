<?php

declare(strict_types=1);

use Burki24\SymconModuleHelper\DataFlowHelper;
use Burki24\SymconModuleHelper\ParentConnectionHelper;
use Burki24\SymconModuleHelper\VariableHelper;

require_once __DIR__ . '/../helper/DataFlowHelper.php';
require_once __DIR__ . '/../helper/ParentConnectionHelper.php';
require_once __DIR__ . '/../helper/VariableHelper.php';
require_once __DIR__ . '/../helper/DebugFlowHelper.php';

/**
 * LMNBValueSupport
 *
 * Bündelt kleine, LMNB-intern verwendete String- und JSON-Konvertierungen.
 *
 * Der Trait bleibt bewusst innerhalb der LMNB-Library, weil die beiden Hilfen
 * bislang keinen eigenständigen, modulübergreifenden Helper rechtfertigen.
 */
trait LMNBValueSupport
{
    private const BLUME_DATASET_URL = 'https://daten.berlin.de/datensaetze/luftdaten-berlin';
    private const BLUME_LICENSE_URL = 'https://www.govdata.de/dl-de/by-2-0';
    private const BLUME_LICENSE = 'Datenlizenz Deutschland – Namensnennung – Version 2.0';

    /**
     * blumeSource
     *
     * Formatiert den Namensvermerk des Berliner Datenbereitstellers.
     *
     * Verwendet die Berliner Kalendertage der gespeicherten API-Abrufe.
     *
     * @param int|list<int> $retrievedAt Zeitpunkte der Datenabrufe
     * @return string Namensvermerk mit Abrufdatum
     */
    private function blumeSource(int|array $retrievedAt): string
    {
        $dates = [];
        $timezone = new DateTimeZone('Europe/Berlin');
        foreach ((array) $retrievedAt as $timestamp) {
            if (is_int($timestamp) && $timestamp > 0) {
                $date = (new DateTimeImmutable('@' . $timestamp))->setTimezone($timezone);
                $dates[$date->format('Y-m-d')] = $date->format('d.m.Y');
            }
        }
        ksort($dates);

        return 'luftdaten.berlin.de - Berliner Luftgütemessnetz / '
            . ($dates === [] ? $this->Translate('Retrieval date unavailable') : implode(', ', $dates));
    }

    /**
     * blumeSourceHtml
     *
     * Rendert den BLUME-Quellenvermerk für HTML-Ausgaben.
     *
     * Verlinkt Datensatz und Lizenz und kennzeichnet bearbeitete Daten.
     *
     * @param int|list<int> $retrievedAt Zeitpunkte der Datenabrufe
     * @param bool $processed Gibt an, ob LMNB die Daten aufbereitet hat
     * @return string HTML-Quellenvermerk
     */
    private function blumeSourceHtml(int|array $retrievedAt, bool $processed = false): string
    {
        return '<footer class="lmnb-source"><small>'
            . $this->escapeHtml($this->blumeSource($retrievedAt)) . ' · '
            . '<a href="' . self::BLUME_DATASET_URL . '" target="_blank" rel="noopener noreferrer">'
            . $this->escapeHtml($this->Translate('Dataset')) . '</a> · '
            . '<a href="' . self::BLUME_LICENSE_URL . '" target="_blank" rel="noopener noreferrer">'
            . self::BLUME_LICENSE . '</a>'
            . ($processed ? ' · ' . $this->escapeHtml($this->Translate('Data processed by LMNB')) : '')
            . '</small></footer>';
    }

    /**
     * blumeSourceMetadata
     *
     * Liefert den vollständigen Quellenvermerk als Textfelder.
     *
     * Verwendet dieselben Angaben für Textvariablen und CSV-Dateien.
     *
     * @param int|list<int> $retrievedAt Zeitpunkte der Datenabrufe
     * @return array<string, string> Feldnamen mit Quellenangaben
     */
    private function blumeSourceMetadata(int|array $retrievedAt): array
    {
        return [
            $this->Translate('Data source')     => $this->blumeSource($retrievedAt),
            $this->Translate('Dataset')         => self::BLUME_DATASET_URL,
            $this->Translate('Data license')    => self::BLUME_LICENSE . ' (' . self::BLUME_LICENSE_URL . ')',
            $this->Translate('Data processing') => $this->Translate('Data processed by LMNB')
        ];
    }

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
     * Kodiert den übergebenen Wert mit den innerhalb von LMNB verwendeten JSON-Optionen und liefert bei einem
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
            $this->DebugFlowException(__FUNCTION__, __LINE__, $exception);
            return $fallback;
        }
    }
}

/**
 * LMNBApiClientSupport
 *
 * Bündelt die gemeinsame Kommunikation der LMNB-Kindmodule mit dem API-Splitter.
 *
 * Der Trait übernimmt Parent-Erkennung, Antwortvalidierung und die einheitliche
 * Behandlung von API-Transportdaten.
 */
trait LMNBApiClientSupport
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
     * @throws \Throwable Unveränderte Weitergabe einer Ausnahme des ursprünglichen Ablaufs
     */
    public function ReceiveData(string $JSONString): string
    {
        $debugFlowResult = null;
        $debugFlowFailed = false;
        $this->DebugFlowStart(__FUNCTION__, __LINE__);
        try {
            $this->DebugFlowEvent(__FUNCTION__, __LINE__, 'EMPFANG', 'Unerwartete Push-Daten vom Parent empfangen und verworfen; synchrone Anfrage erforderlich.', ['Bytes' => strlen($JSONString)]);

            return $debugFlowResult = '';
        } catch (\Throwable $debugFlowException) {
            $debugFlowFailed = true;
            $this->DebugFlowException(__FUNCTION__, __LINE__, $debugFlowException);
            throw $debugFlowException;
        } finally {
            $this->DebugFlowEnd(__FUNCTION__, __LINE__, $debugFlowResult, $debugFlowFailed, false);
        }
    }

    /**
     * isParentReadyForRequests
     *
     * Prüft, ob der LMNB-API-Parent für Anfragen bereit ist.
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
     * requestLmnbApi
     *
     * Ruft Daten über den LMNB-API-Splitter ab.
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
    private function requestLmnbApi(
        string $command,
        ?string $code = null,
        array $parameters = [],
        bool $suppressInterfaceWarnings = false
    ): array {
        $debugFlowResult = null;
        $debugFlowFailed = false;
        $this->DebugFlowStart(__FUNCTION__, __LINE__);
        try {
            $this->DebugFlowEvent(__FUNCTION__, __LINE__, 'SENDEN', 'Anfrage wird an den LMNB-API-Parent übergeben.', ['Schnittstelle' => 'LMNB API', 'Befehl' => $command]);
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

            $this->DebugFlowEvent(__FUNCTION__, __LINE__, 'EMPFANG', 'Gültige API-Antwort vom Parent übernommen.', ['Schnittstelle' => 'Parent', 'Datensätze' => count($data)]);
            return $debugFlowResult = $data;
        } catch (\Throwable $debugFlowException) {
            $debugFlowFailed = true;
            $this->DebugFlowException(__FUNCTION__, __LINE__, $debugFlowException);
            throw $debugFlowException;
        } finally {
            $this->DebugFlowEnd(__FUNCTION__, __LINE__, $debugFlowResult, $debugFlowFailed, false);
        }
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
 * LMNBConnectedApiClientSupport
 *
 * Ergänzt den allgemeinen API-Client um den Datenfluss verbundener LMNB-Kindmodule.
 *
 * Station und Übersicht verwenden denselben Connect-Datenfluss und dasselbe
 * konfigurierbare Aktualisierungsintervall.
 */
trait LMNBConnectedApiClientSupport
{
    use LMNBApiClientSupport;

    /**
     * GetCompatibleParents
     *
     * Liefert die kompatiblen Parent-Module.
     *
     * Erzeugt die von Symcon erwartete JSON-Beschreibung für den zulässigen Datenfluss zum LMNB-API-Splitter.
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     * @throws \Throwable Unveränderte Weitergabe einer Ausnahme des ursprünglichen Ablaufs
     */
    public function GetCompatibleParents(): string
    {
        $debugFlowResult = null;
        $debugFlowFailed = false;
        $this->DebugFlowStart(__FUNCTION__, __LINE__);
        try {
            return $debugFlowResult = sprintf('{"type":"connect","moduleIDs":["%s"]}', self::API_MODULE_ID);
        } catch (\Throwable $debugFlowException) {
            $debugFlowFailed = true;
            $this->DebugFlowException(__FUNCTION__, __LINE__, $debugFlowException);
            throw $debugFlowException;
        } finally {
            $this->DebugFlowEnd(__FUNCTION__, __LINE__, $debugFlowResult, $debugFlowFailed, false);
        }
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
 * LMNBWarningSupport
 *
 * Zentralisiert die technische Verwaltung und Zustellung von LMNB-Warnzuständen.
 *
 * Die fachliche Ermittlung der Warnungen verbleibt in Station und Übersicht;
 * Persistenz, Statusvariablen und Push-Zustellung werden gemeinsam umgesetzt.
 */
trait LMNBWarningSupport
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
            $this->DebugFlowWriteValue('WarningActive', $states !== [], __FUNCTION__, __LINE__, false);
        }
        if ($this->VariableExists('ActiveWarningCount')) {
            $this->DebugFlowWriteValue('ActiveWarningCount', count($states), __FUNCTION__, __LINE__, false);
        }
        if ($this->VariableExists('WarningDetails')) {
            $this->DebugFlowWriteValue('WarningDetails', implode(PHP_EOL, $details), __FUNCTION__, __LINE__, false);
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
            $this->DebugFlowWriteValue('LastWarning', $timestamp, __FUNCTION__, __LINE__, false);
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
     * @throws \Throwable Unveränderte Weitergabe einer Ausnahme des ursprünglichen Ablaufs
     */
    private function postWarningNotification(string $title, string $text, bool $recovery): bool
    {
        $debugFlowResult = null;
        $debugFlowFailed = false;
        $this->DebugFlowStart(__FUNCTION__, __LINE__);
        try {
            $visualizationID = $this->ReadPropertyInteger('WarningVisualizationID');
            if ($visualizationID <= 0 || !IPS_InstanceExists($visualizationID)) {
                $this->DebugFlowEvent(__FUNCTION__, __LINE__, 'AKTION', 'Benachrichtigung nur ins Protokoll geschrieben: Keine gültige Kachelvisualisierung ausgewählt.', []);
                return $debugFlowResult = false;
            }

            $targetID = $this->ReadPropertyInteger('WarningTargetID');
            if ($targetID > 0 && !IPS_ObjectExists($targetID)) {
                $targetID = 0;
            }

            $title = $this->truncateNotificationText($title, self::WARNING_TITLE_MAX_LENGTH);
            $text = $this->truncateNotificationText($text, self::WARNING_TEXT_MAX_LENGTH);

            try {
                $this->DebugFlowEvent(__FUNCTION__, __LINE__, 'SENDEN', 'Warnung an die Kachelvisualisierung übergeben; Nachrichtentext bleibt geschützt.', ['Zielinstanz' => $visualizationID, 'Sprungziel' => $targetID, 'Entwarnung' => $recovery]);
                $result = VISU_PostNotification(
                    $visualizationID,
                    $title,
                    $text,
                    $recovery ? 'Info' : 'Warning',
                    $targetID
                );
            } catch (Throwable $exception) {
                $this->DebugFlowException(__FUNCTION__, __LINE__, $exception);
                return $debugFlowResult = false;
            }

            $this->DebugFlowEvent(__FUNCTION__, __LINE__, $result !== false ? 'EMPFANG' : 'FEHLER', $result !== false ? 'Visualisierung hat die Benachrichtigung angenommen; Anzeige beim Benutzer ist nicht bestätigt.' : 'Visualisierung hat die Benachrichtigung abgelehnt.', ['Zielinstanz' => $visualizationID]);
            return $debugFlowResult = $result !== false;
        } catch (\Throwable $debugFlowException) {
            $debugFlowFailed = true;
            $this->DebugFlowException(__FUNCTION__, __LINE__, $debugFlowException);
            throw $debugFlowException;
        } finally {
            $this->DebugFlowEnd(__FUNCTION__, __LINE__, $debugFlowResult, $debugFlowFailed, false);
        }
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

/**
 * LMNBDebugSupport
 *
 * Verbindet die vier LMNB-Module mit dem gemeinsamen Debug-Aufbau.
 *
 * Schützt ältere Helper-Diagnosen am nativen Ausgang ohne die vendorten Quellen zu ändern.
 */
trait LMNBDebugSupport
{
    use \Burki24\SymconModuleHelper\DebugFlowHelper;

    /**
     * SendDebug
     *
     * Vereinheitlicht ältere Helper-Diagnosen.
     *
     * Überführt diese ohne deren Rohdaten in den gemeinsamen Debug-Aufbau.
     *
     * @param string $Message Native Debug-Kategorie
     * @param string $Data Geschützte native Diagnose
     * @param int $Format Natives Datenformat
     * @return bool Ergebnis des nativen Debug-Kanals
     */
    protected function SendDebug(string $Message, string $Data, int $Format): bool
    {
        if (str_starts_with($Message, static::class . ' | ')) {
            return parent::SendDebug($Message, $Data, $Format);
        }
        $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 2);
        $standalone = $this->debugFlowCalls === [];
        if ($standalone) {
            $this->DebugFlowStart(__FUNCTION__, __LINE__);
        }
        try {
            $this->DebugFlowEvent($trace[1]['function'] ?? 'Modulhilfe', (int) ($trace[0]['line'] ?? __LINE__), 'FEHLER', 'Die gemeinsame Modulhilfe meldet einen nicht abgeschlossenen Vorgang; Rohdaten bleiben geschützt.', [
                'Quelldatei' => basename((string) ($trace[0]['file'] ?? 'module.php'))
            ]);
        } finally {
            if ($standalone) {
                $this->DebugFlowEnd(__FUNCTION__, __LINE__);
            }
        }
        return true;
    }
}

/** Gemeinsame Farbübernahme für Station und Übersicht. */
trait LMNBVisuToolkitStyle
{
    protected const VISU_TOOLKIT_DESIGN_OUTPUTS = ['tile', 'ipsview'];
    protected const VISU_TOOLKIT_SELECTION_OUTPUTS = ['tile', 'ipsview'];
    protected const VISU_TOOLKIT_BINDINGS = [
        'info'    => ['VisualizationThemeInformationColor', 'IPSViewStyleInformationColor'],
        'ok'      => ['VisualizationThemeSuccessColor', 'IPSViewStylePositiveColor'],
        'warning' => ['VisualizationThemeWarningColor', 'IPSViewStyleWarningColor'],
        'error'   => ['VisualizationThemeDangerColor', 'IPSViewStyleCriticalColor'],
        'violet'  => ['VisualizationThemeAccentColor', 'IPSViewStyleAccentColor'],
        'neutral' => [],
        'event'   => [],
        'task'    => [],
        'all'     => []
    ];

    /**
     * IPSViewCustomStyle
     *
     * Ermittelt die Statusfarben und den Akzent für den eigenen IPSView-Stil.
     *
     * Ergänzt die lokalen Farben vor der Berechnung der abgeleiteten IPSView-Farben.
     *
     * @return array Zusammengeführte Farbwerte.
     */
    private function IPSViewCustomStyle(): array
    {
        return $this->VisuToolkitIPSViewStyle($this->LocalIPSViewCustomStyle());
    }
}
