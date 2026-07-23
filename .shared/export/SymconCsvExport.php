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
     * @param iterable<array<int, string|int|float|null>> $rows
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
     * Prevent spreadsheet formula interpretation for text values originating
     * from API metadata while preserving their visible content.
     */
    public static function safeText(string $value): string
    {
        $value = trim($value);
        if ($value !== '' && preg_match('/^[=+\-@\t\r]/u', $value) === 1) {
            return "'" . $value;
        }

        return $value;
    }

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
