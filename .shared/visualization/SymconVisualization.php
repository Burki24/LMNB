<?php

declare(strict_types=1);

/**
 * Shared presentation helper for responsive Symcon Web Content and HTML-SDK views.
 *
 * The helper is deliberately independent from a concrete repository. Copy the
 * complete .shared/visualization directory into another Symcon library and load
 * this file from the affected modules.
 */
final class SymconVisualizationHelper
{
    public const VERSION = '1.1.0';

    public const THEME_AUTO = 'auto';
    public const THEME_LIGHT = 'light';
    public const THEME_DARK = 'dark';

    private const ASSET_DIRECTORY = __DIR__;

    /**
     * themeFromInteger
     *
     * Wandelt die numerische Theme-Einstellung in einen Theme-Namen um.
     *
     * Ordnet die Symcon-Konfiguration den gemeinsamen Werten auto, light oder dark zu.
     *
     * @param int $value Zu verarbeitender Wert
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    public static function themeFromInteger(int $value): string
    {
        return match ($value) {
            1       => self::THEME_LIGHT,
            2       => self::THEME_DARK,
            default => self::THEME_AUTO
        };
    }

    /**
     * normalizeTheme
     *
     * Normalisiert eine Theme-Angabe.
     *
     * Akzeptiert nur die unterstützten Theme-Namen und verwendet bei unbekannten Werten automatisch den Auto-Modus.
     *
     * @param string $value Zu verarbeitender Wert
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    public static function normalizeTheme(string $value): string
    {
        $normalized = strtolower(trim($value));

        return in_array($normalized, [self::THEME_LIGHT, self::THEME_DARK], true)
            ? $normalized
            : self::THEME_AUTO;
    }

    /**
     * stylesheet
     *
     * Lädt das gemeinsame Visualisierungs-Stylesheet.
     *
     * Liest die zentralen CSS-Regeln des Symcon-Visualisierungshelpers und stellt sie zur Einbettung in HTML-Ausgaben bereit.
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    public static function stylesheet(): string
    {
        return self::asset('symcon-visualization.css');
    }

    /**
     * javascript
     *
     * Lädt das gemeinsame Visualisierungs-JavaScript.
     *
     * Liest die zentrale Theme- und Initialisierungslogik des Symcon-Visualisierungshelpers ein.
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    public static function javascript(): string
    {
        return self::asset('symcon-visualization.js');
    }

    /**
     * script
     *
     * Erzeugt den JavaScript-Block für die Visualisierung.
     *
     * Bettet das gemeinsame Visualisierungs-JavaScript ein und übergibt den gewünschten Theme-Modus an die Initialisierung.
     *
     * @param string $theme Gewünschter Darstellungsmodus
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    public static function script(string $theme = self::THEME_AUTO): string
    {
        $configuration = [
            'theme' => self::normalizeTheme($theme)
        ];

        try {
            $encoded = json_encode(
                $configuration,
                JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES
            );
        } catch (JsonException) {
            $encoded = '{"theme":"auto"}';
        }

        return 'window.SYMC_VISUALIZATION_CONFIG=' . $encoded . ";\n" . self::javascript();
    }

    /**
     * assets
     *
     * Erzeugt die gemeinsamen Visualisierungs-Assets.
     *
     * Kombiniert Basis-CSS, optionales Modul-CSS und das initialisierte Theme-JavaScript für eine HTML-Ausgabe.
     *
     * @param string $theme Gewünschter Darstellungsmodus
     * @param string $additionalCss Zusätzliche modulspezifische CSS-Regeln
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    public static function assets(string $theme = self::THEME_AUTO, string $additionalCss = ''): string
    {
        $styles = self::stylesheet();
        if ($additionalCss !== '') {
            $styles .= "\n" . $additionalCss;
        }

        // Load the palette before JavaScript applies the detected theme. This
        // prevents a visible dark/light flash and keeps the helper deterministic
        // in isolated Symcon Web Content frames.
        return '<style>' . $styles . '</style><script>' . self::script($theme) . '</script>';
    }

    /**
     * document
     *
     * Erzeugt ein vollständiges HTML-Dokument.
     *
     * Bettet Inhalt und gemeinsame Visualisierungs-Assets in ein responsives HTML-Grundgerüst ein.
     *
     * @param string $content Zu verarbeitender Inhalt
     * @param string $theme Gewünschter Darstellungsmodus
     * @param string $additionalCss Zusätzliche modulspezifische CSS-Regeln
     * @param string $bodyClass Zusätzliche CSS-Klasse für das HTML-Dokument
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    public static function document(
        string $content,
        string $theme = self::THEME_AUTO,
        string $additionalCss = '',
        string $bodyClass = 'sv-document'
    ): string {
        return '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . self::assets($theme, $additionalCss)
            . '</head><body class="' . self::escapeHtml($bodyClass) . '">'
            . $content
            . '</body></html>';
    }

    /**
     * asset
     *
     * Lädt ein Asset des gemeinsamen Visualisierungshelpers.
     *
     * Prüft den angeforderten Dateinamen und liest die zugehörige Datei aus dem gemeinsamen Visualisierungsverzeichnis ein.
     *
     * @param string $filename Name der zu verarbeitenden Datei
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private static function asset(string $filename): string
    {
        $path = self::ASSET_DIRECTORY . DIRECTORY_SEPARATOR . $filename;
        $content = @file_get_contents($path);

        return $content === false ? '' : $content;
    }

    /**
     * escapeHtml
     *
     * Maskiert Text für eine sichere HTML-Ausgabe.
     *
     * Kodiert HTML-Sonderzeichen einschließlich Anführungszeichen mit UTF-8 und kann dadurch für Text- und
     * Attributwerte der gemeinsamen Visualisierungen verwendet werden.
     *
     * @param string $value Zu maskierender Text
     *
     * @return string HTML-sicher kodierter Text
     *
     * @see htmlspecialchars()
     */
    public static function escapeHtml(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }
}
