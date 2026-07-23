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

    public static function themeFromInteger(int $value): string
    {
        return match ($value) {
            1       => self::THEME_LIGHT,
            2       => self::THEME_DARK,
            default => self::THEME_AUTO
        };
    }

    public static function normalizeTheme(string $value): string
    {
        $normalized = strtolower(trim($value));

        return in_array($normalized, [self::THEME_LIGHT, self::THEME_DARK], true)
            ? $normalized
            : self::THEME_AUTO;
    }

    public static function stylesheet(): string
    {
        return self::asset('symcon-visualization.css');
    }

    public static function javascript(): string
    {
        return self::asset('symcon-visualization.js');
    }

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

    public static function document(
        string $content,
        string $theme = self::THEME_AUTO,
        string $additionalCss = '',
        string $bodyClass = 'sv-document'
    ): string {
        return '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . self::assets($theme, $additionalCss)
            . '</head><body class="' . self::escapeAttribute($bodyClass) . '">'
            . $content
            . '</body></html>';
    }

    private static function asset(string $filename): string
    {
        $path = self::ASSET_DIRECTORY . DIRECTORY_SEPARATOR . $filename;
        $content = @file_get_contents($path);

        return $content === false ? '' : $content;
    }

    private static function escapeAttribute(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }
}
