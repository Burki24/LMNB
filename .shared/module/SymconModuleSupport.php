<?php

declare(strict_types=1);

/**
 * SymconModulePathSupport
 *
 * Ermittelt den Dateisystempfad des konkreten Symcon-Moduls.
 *
 * Der Trait kapselt die Reflection-basierte Pfadauflösung für gemeinsam genutzte
 * Helper, deren __DIR__ auf den versteckten .shared-Ordner verweist.
 */
trait SymconModulePathSupport
{
    /**
     * moduleDirectory
     *
     * Ermittelt das Verzeichnis des konkreten Moduls.
     *
     * Löst den Dateipfad der verwendenden Modulklasse per Reflection auf, damit gemeinsame Helper auf modulbezogene Dateien zugreifen können.
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     *
     * @throws \RuntimeException Wenn eine benötigte Ressource oder Schnittstelle nicht verfügbar ist
     */
    private function moduleDirectory(): string
    {
        $reflection = new ReflectionClass($this);
        $moduleFile = $reflection->getFileName();
        if (!is_string($moduleFile) || $moduleFile === '') {
            throw new RuntimeException('The module file path could not be determined.');
        }

        return dirname($moduleFile);
    }
}

/**
 * SymconParentSupport
 *
 * Bündelt wiederkehrende Hilfsfunktionen für Parent-Verbindungen von Symcon-Modulen.
 *
 * Der Trait liest die aktuelle ConnectionID der Instanz aus und prüft, ob die
 * zugehörige Parent-Instanz noch vorhanden ist.
 */
trait SymconParentSupport
{
    /**
     * getParentID
     *
     * Ermittelt die Parent-ID der Instanz.
     *
     * Liest die aktuelle ConnectionID aus den Instanzinformationen und liefert sie als Ganzzahl zurück.
     *
     * @return int Ermittelter Ganzzahlwert
     */
    private function getParentID(): int
    {
        $instance = IPS_GetInstance($this->InstanceID);

        return (int) ($instance['ConnectionID'] ?? 0);
    }

    /**
     * hasParent
     *
     * Prüft, ob eine gültige Parent-Instanz verbunden ist.
     *
     * Liest die aktuelle Parent-ID und stellt sicher, dass die referenzierte Symcon-Instanz noch existiert.
     *
     * @return bool True bei erfolgreicher beziehungsweise positiver Auswertung, sonst false
     */
    private function hasParent(): bool
    {
        $parentID = $this->getParentID();

        return $parentID > 0 && IPS_InstanceExists($parentID);
    }
}

/**
 * SymconValueSupport
 *
 * Zentralisiert häufig verwendete Konvertierungs- und Variablenhilfen.
 *
 * Der Trait wird von Modulen eingesetzt, die identische String-, JSON- und
 * Variablenprüfungen benötigen.
 */
trait SymconValueSupport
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
     * variableExists
     *
     * Prüft, ob eine Instanzvariable existiert.
     *
     * Sucht das untergeordnete Objekt über seinen Ident und liefert zurück, ob die Variable unter der aktuellen
     * Instanz vorhanden ist.
     *
     * @param string $ident Ident des zugehörigen Symcon-Objekts
     *
     * @return bool True bei erfolgreicher beziehungsweise positiver Auswertung, sonst false
     */
    private function variableExists(string $ident): bool
    {
        return @IPS_GetObjectIDByIdent($ident, $this->InstanceID) !== false;
    }

    /**
     * encodeJson
     *
     * Kodiert Daten als JSON.
     *
     * Kodiert den übergebenen Wert mit einheitlichen JSON-Optionen und liefert bei einem Kodierungsfehler den
     * angegebenen Fallback zurück.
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
 * SymconDateSupport
 *
 * Stellt eine gemeinsame Datumsformatierung für API-Metadaten bereit.
 */
trait SymconDateSupport
{
    /**
     * formatDate
     *
     * Formatiert ein Datum aus API- oder Konfigurationsdaten.
     *
     * Wandelt einen gültigen Datumsstring in das deutsche Format TT.MM.JJJJ um und gibt bei nicht interpretierbaren
     * Werten den ursprünglichen Text zurück.
     *
     * @param mixed $value Zu formatierender Datumswert
     *
     * @return string Formatiertes Datum oder ursprünglicher Text bei unbekanntem Format
     *
     * @see \DateTimeImmutable
     */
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
}

/**
 * SymconFormSupport
 *
 * Kapselt das Laden und Validieren einer form.json im Modulverzeichnis.
 */
trait SymconFormSupport
{
    use SymconModulePathSupport;

    /**
     * loadFormTemplate
     *
     * Lädt die Vorlage des Konfigurationsformulars.
     *
     * Liest die form.json des konkreten Moduls, dekodiert sie und liefert die validierte Formularstruktur für
     * dynamische Ergänzungen zurück.
     *
     * @return array Aufbereitete Daten in der beschriebenen Struktur
     *
     * @throws \RuntimeException Wenn eine benötigte Ressource oder Schnittstelle nicht verfügbar ist
     *
     * @throws \UnexpectedValueException Wenn geladene Daten nicht der erwarteten Struktur entsprechen
     */
    private function loadFormTemplate(): array
    {
        $path = $this->moduleDirectory() . '/form.json';

        $json = @file_get_contents($path);
        if ($json === false) {
            throw new RuntimeException('form.json could not be read.');
        }

        try {
            $form = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new UnexpectedValueException('form.json contains invalid JSON.', 0, $exception);
        }

        if (!is_array($form) || array_is_list($form)) {
            throw new UnexpectedValueException('form.json does not contain a JSON object.');
        }

        return $form;
    }
}

/**
 * SymconPresentationSupport
 *
 * Stellt wiederverwendbare native Symcon-Darstellungen für Statusvariablen bereit.
 */
trait SymconPresentationSupport
{
    /**
     * booleanPresentation
     *
     * Erstellt die Darstellung für einen booleschen Wert.
     *
     * Erzeugt die native Symcon-Präsentation mit den übergebenen Beschriftungen für den Wahr- und Falsch-Zustand.
     *
     * @param string $trueCaption Beschriftung für den Wahr-Zustand
     * @param string $falseCaption Beschriftung für den Falsch-Zustand
     *
     * @return array Aufbereitete Daten in der beschriebenen Struktur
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
     * textPresentation
     *
     * Erstellt die Darstellung für einen Textwert.
     *
     * Erzeugt die native Symcon-Textdarstellung und aktiviert bei Bedarf die mehrzeilige Ausgabe.
     *
     * @param bool $multiline True für eine mehrzeilige Textdarstellung
     *
     * @return array Aufbereitete Daten in der beschriebenen Struktur
     */
    private function textPresentation(bool $multiline = false): array
    {
        return [
            'PRESENTATION' => VARIABLE_PRESENTATION_VALUE_PRESENTATION,
            'MULTILINE'    => $multiline
        ];
    }

    /**
     * webContentPresentation
     *
     * Erstellt die Darstellung für Webinhalt.
     *
     * Liefert die native Symcon-Präsentation für HTML-Inhalte zurück, die als Webinhalt in der Visualisierung angezeigt werden.
     *
     * @return array Aufbereitete Daten in der beschriebenen Struktur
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
     * dateTimePresentation
     *
     * Erstellt die Darstellung für Datum und Uhrzeit.
     *
     * Liefert die native Symcon-Präsentation für Zeitstempel mit Datum und Uhrzeit zurück.
     *
     * @return array Aufbereitete Daten in der beschriebenen Struktur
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
}

/**
 * SymconVisualizationAssetSupport
 *
 * Lädt modulbezogene Visualisierungsassets aus einem gemeinsamen Pfadschema.
 *
 * Der Trait ersetzt identische Asset-Lader in mehreren Modulen und verwendet den
 * konkreten Modulpfad statt des .shared-Verzeichnisses als Ausgangspunkt.
 */
trait SymconVisualizationAssetSupport
{
    use SymconModulePathSupport;

    /**
     * visualizationAsset
     *
     * Lädt eine Datei aus dem Visualisierungsverzeichnis des Moduls.
     *
     * Ermittelt den Pfad relativ zum konkreten Modul und liest das angeforderte CSS-, JavaScript- oder HTML-Asset ein.
     *
     * @param string $filename Name der zu verarbeitenden Datei
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function visualizationAsset(string $filename): string
    {
        $path = $this->moduleDirectory() . '/visualization/' . $filename;
        $content = @file_get_contents($path);
        if ($content === false) {
            $this->SendDebug(__FUNCTION__, 'Visualization asset could not be loaded: ' . $path, 0);

            return '';
        }

        return $content;
    }
}



/**
 * SymconHttpSupport
 *
 * Bündelt kleine, wiederkehrende HTTP-Antworten für Modul-WebHooks.
 *
 * Der Trait setzt sichere Standard-Header und liefert Klartextantworten mit
 * einem expliziten HTTP-Status an den aufrufenden Client aus.
 */
trait SymconHttpSupport
{
    /**
     * sendPlainTextResponse
     *
     * Sendet eine Klartextantwort über einen Modul-WebHook.
     *
     * Setzt HTTP-Status, Zeichensatz, Cache-Schutz und nosniff-Header und gibt anschließend den übergebenen Text aus.
     *
     * @param int $statusCode Zu sendender HTTP-Statuscode
     * @param string $message Text der HTTP-Antwort
     *
     * @return void Kein Rückgabewert
     *
     * @see http_response_code()
     * @see header()
     */
    private function sendPlainTextResponse(int $statusCode, string $message): void
    {
        http_response_code($statusCode);
        header('Content-Type: text/plain; charset=utf-8');
        header('Cache-Control: no-store, max-age=0');
        header('X-Content-Type-Options: nosniff');
        echo $message;
    }
}

/**
 * SymconVisualizationSupport
 *
 * Stellt kleine, modulübergreifende Hilfen für HTML-Renderer bereit.
 */
trait SymconVisualizationSupport
{
    /**
     * escapeHtml
     *
     * Maskiert Text für eine sichere HTML-Ausgabe.
     *
     * Kodiert HTML-Sonderzeichen mit UTF-8, damit dynamische Inhalte nicht als Markup interpretiert werden.
     *
     * @param string $value Zu verarbeitender Wert
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function escapeHtml(string $value): string
    {
        return SymconVisualizationHelper::escapeHtml($value);
    }
}
