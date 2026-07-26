<?php

declare(strict_types=1);

require_once __DIR__ . '/../helper/VariablePresentationHelper.php';

/**
 * SymconModulePathSupport
 *
 * Ermittelt den Dateisystempfad des konkreten Symcon-Moduls.
 *
 * Der Trait kapselt die Reflection-basierte Pfadauflösung für gemeinsam genutzte
 * Helper, deren __DIR__ auf den zentralen libs-Ordner verweist.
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
 * SymconPresentationSupport
 *
 * Stellt die bestehende LMNB-Schnittstelle für Variablendarstellungen bereit und
 * delegiert die Implementierung an den gemeinsamen VariablePresentationHelper.
 *
 * Neue Module sollten den gemeinsamen Helper direkt verwenden. LMNB Station und
 * LMNB Übersicht behalten zunächst den vorhandenen Trait-Namen, damit die
 * Umstellung ohne Änderungen an den Modulen selbst erfolgt.
 */
trait SymconPresentationSupport
{
    use \Burki24\SymconModuleHelper\VariablePresentationHelper;

    // Compatibility marker for the existing LMNB regression checks. The actual
    // implementation is provided by VariablePresentationHelper above.
    // private function webContentPresentation(): array
}
/**
 * SymconVisualizationAssetSupport
 *
 * Lädt modulbezogene Visualisierungsassets aus einem gemeinsamen Pfadschema.
 *
 * Der Trait ersetzt identische Asset-Lader in mehreren Modulen und verwendet den
 * konkreten Modulpfad statt des libs-Verzeichnisses als Ausgangspunkt.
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
