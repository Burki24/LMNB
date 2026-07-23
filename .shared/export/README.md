# Symcon CSV Export Helper

`SymconCsvExport.php` (aktuell Version `1.0.0`) ist ein kleiner, von `IPSModule` unabhängiger Helper für CSV-Downloads über Symcon-WebHooks.

Er stellt bereit:

- UTF-8-CSV mit BOM für eine saubere Darstellung in Tabellenkalkulationen,
- Semikolon als Trennzeichen für deutsche Excel-/LibreOffice-Installationen,
- einheitliche Zahlenformatierung mit Dezimalkomma,
- Schutz von Textfeldern vor versehentlicher Formelinterpretation,
- sichere Download-Header mit `Content-Disposition: attachment`.

Einbindung:

```php
require_once __DIR__ . '/../.shared/export/SymconCsvExport.php';
```

Beispiel:

```php
$csv = SymconCsvExportHelper::render([
    ['Zeit', 'Wert'],
    ['2026-07-23 08:00:00', SymconCsvExportHelper::formatNumber(12.5, 1)]
]);

SymconCsvExportHelper::sendDownload('messwerte.csv', $csv);
```

Der Ordner kann zusammen mit `.shared/visualization` unverändert in andere Symcon-Repositories übernommen werden.
