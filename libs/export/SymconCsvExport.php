<?php

declare(strict_types=1);

/**
 * Small reusable CSV helper for Symcon module WebHook downloads.
 *
 * The helper intentionally has no dependency on IPSModule/IPSModuleStrict and
 * can therefore be copied into other repositories unchanged.
 */
final class SymconCsvExportHelper
{
    public const VERSION = '1.0.0';
    public const DELIMITER = ';';

    /**
     * render
     *
     * Erzeugt den CSV-Inhalt.
     *
     * Schreibt die übergebenen Zeilen in einen temporären Stream und liefert eine UTF-8-kompatible CSV-Zeichenkette zurück.
     *
     * @param iterable<array<int, string|int|float|null>> $rows Zu verarbeitende Datenzeilen
     * @param bool $includeUtf8Bom True, wenn der CSV-Ausgabe ein UTF-8-BOM vorangestellt werden soll
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     *
     * @throws \RuntimeException Wenn eine benötigte Ressource oder Schnittstelle nicht verfügbar ist
     */
    public static function render(iterable $rows, bool $includeUtf8Bom = true): string
    {
        $stream = fopen('php://temp', 'w+b');
        if ($stream === false) {
            throw new RuntimeException('Could not create temporary CSV stream.');
        }

        try {
            if ($includeUtf8Bom) {
                fwrite($stream, "\xEF\xBB\xBF");
            }

            foreach ($rows as $row) {
                $normalized = [];
                foreach ($row as $value) {
                    if ($value === null) {
                        $normalized[] = '';
                    } elseif (is_float($value)) {
                        $normalized[] = self::formatNumber($value, 6);
                    } else {
                        $normalized[] = (string) $value;
                    }
                }

                if (fputcsv($stream, $normalized, self::DELIMITER, '"', '') === false) {
                    throw new RuntimeException('Could not write CSV row.');
                }
            }

            rewind($stream);
            $csv = stream_get_contents($stream);
            if (!is_string($csv)) {
                throw new RuntimeException('Could not read generated CSV data.');
            }

            return $csv;
        } finally {
            fclose($stream);
        }
    }

    /**
     * formatNumber
     *
     * Formatiert einen Zahlenwert für den CSV-Export.
     *
     * Begrenzt die Nachkommastellen, verwendet das deutsche Dezimalkomma und entfernt nicht benötigte nachgestellte
     * Nullen, damit Tabellenkalkulationen die exportierten Messwerte zuverlässig als Zahlen erkennen.
     *
     * @param float $value Zu formatierender Zahlenwert
     * @param int $digits Maximale Anzahl der Nachkommastellen
     *
     * @return string CSV-geeignete Dezimaldarstellung
     *
     * @see number_format()
     */
    public static function formatNumber(float $value, int $digits): string
    {
        $digits = max(0, min(12, $digits));
        $formatted = number_format($value, $digits, ',', '');

        if ($digits > 0) {
            $formatted = rtrim(rtrim($formatted, '0'), ',');
        }

        return $formatted === '-0' ? '0' : $formatted;
    }

    /**
     * safeText
     *
     * Schützt Textwerte für Tabellenkalkulationen.
     *
     * Kennzeichnet potenziell als Formel interpretierbare Inhalte, ohne deren sichtbaren Text zu verändern.
     *
     * @param string $value Zu verarbeitender Wert
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    public static function safeText(string $value): string
    {
        $value = trim($value);
        if ($value !== '' && preg_match('/^[=+\-@\t\r]/u', $value) === 1) {
            return "'" . $value;
        }

        return $value;
    }

    /**
     * sendDownload
     *
     * Sendet einen CSV-Download an den aufrufenden Client.
     *
     * Bereinigt den Dateinamen, setzt sichere HTTP-Header und gibt den erzeugten CSV-Inhalt aus.
     *
     * @param string $filename Name der zu verarbeitenden Datei
     * @param string $content Zu verarbeitender Inhalt
     *
     * @return void Kein Rückgabewert
     */
    public static function sendDownload(string $filename, string $content): void
    {
        $safeFilename = preg_replace('/[^A-Za-z0-9._-]+/', '_', $filename);
        if (!is_string($safeFilename) || $safeFilename === '') {
            $safeFilename = 'export.csv';
        }
        if (!str_ends_with(strtolower($safeFilename), '.csv')) {
            $safeFilename .= '.csv';
        }

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $safeFilename . '"');
        header('Content-Length: ' . strlen($content));
        header('Cache-Control: no-store, max-age=0');
        header('Pragma: no-cache');
        header('X-Content-Type-Options: nosniff');
        echo $content;
    }
}
