# Symcon Visualization Helper

Der Ordner enthält eine **repository-unabhängige Basis für HTML-SDK- und Web-Content-Darstellungen** in Symcon.

## Dateien

- `SymconVisualization.php` lädt die gemeinsamen Assets und erzeugt Konfiguration, Asset-Tags oder vollständige HTML-Dokumente.
- `symcon-visualization.js` erkennt das Symcon-Design über `--content-color`, unterstützt `auto`, `light` und `dark` und setzt einheitliche Dokumentklassen und Diagnoseattribute.
- `symcon-visualization.css` enthält kohärente Hell-/Dunkel-Paletten, Theme-Variablen, Basistypografie, Flächen, Karten, Raster, Buttons, Formulare, Hinweise und Scrollcontainer.

## Wiederverwendung in anderen Repositories

Den vollständigen Ordner `.shared/visualization` in die Wurzel einer anderen Symcon-Library kopieren. Der führende Punkt verhindert, dass Symcon den Ordner als Modul interpretiert.

Im Modul laden:

```php
require_once __DIR__ . '/../.shared/visualization/SymconVisualization.php';
```

Assets in eine vorhandene HTML-Ausgabe einfügen:

```php
$html = SymconVisualizationHelper::assets('auto', $moduleSpecificCss)
    . '<main class="sv-page">...</main>';
```

Ein vollständiges Dokument erzeugen:

```php
$html = SymconVisualizationHelper::document(
    '<main class="sv-page">...</main>',
    'auto',
    $moduleSpecificCss
);
```

Für eine feste Darstellung können `light` oder `dark` übergeben werden. Im Modus `auto` gilt:

- dunkle Symcon-Schriftfarbe → helles Kacheldesign
- helle Symcon-Schriftfarbe → dunkles Kacheldesign
- fehlt `--content-color`, wird deterministisch das helle Design verwendet

`--content-color` dient dabei als Theme-Signal und als Schriftfarbe, `--accent-color` als Akzent. `--card-color` wird bewusst **nicht** direkt als Dokumenthintergrund verwendet: In isolierten Webinhalt-Frames kann diese Variable einen verschachtelten oder zeitlich veralteten Kartenwert enthalten, der nicht zur Schriftfarbe passt. Der Helper wählt deshalb nach der erkannten Schrifthelligkeit eine vollständig zusammenpassende helle oder dunkle Flächenpalette. Das Browser- oder Betriebssystemschema wird ebenfalls nicht als Theme-Quelle verwendet.

`SymconVisualizationHelper::VERSION` kennzeichnet Änderungen an den eingebetteten Assets. Module mit zwischengespeicherten vollständigen HTML-Dokumenten können diese Versionsnummer in ihre Cache-Signatur aufnehmen und Darstellungen nach einem Helper-Update automatisch neu erzeugen.

## Gemeinsame CSS-Schnittstelle

Wichtige Variablen:

- `--sv-page-background`
- `--sv-surface` und `--sv-surface-strong`
- `--sv-text` und `--sv-muted`
- `--sv-border`, `--sv-grid` und `--sv-shadow`
- `--sv-accent` und `--sv-accent-soft`
- `--sv-info`, `--sv-success`, `--sv-warning`, `--sv-danger`, `--sv-neutral`

Wiederverwendbare Klassen beginnen mit `sv-`, beispielsweise `sv-page`, `sv-scroll`, `sv-header`, `sv-grid`, `sv-card`, `sv-metrics`, `sv-button`, `sv-input`, `sv-badge` und `sv-notice`.

Repository-spezifisches Layout bleibt in den jeweiligen Modulen und baut ausschließlich auf diesen gemeinsamen Variablen und Grundbausteinen auf.
