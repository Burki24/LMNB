# Symcon Visualization Helper
Wiederverwendbarer Helper für konsistente responsive HTML-Darstellungen in Symcon. Der Helper ist kein eigenes Symcon-Modul.

### Inhaltsverzeichnis

1. [Funktionsumfang](#1-funktionsumfang)
2. [Voraussetzungen](#2-voraussetzungen)
3. [Software-Installation](#3-software-installation)
4. [Einrichten der Instanzen in Symcon](#4-einrichten-der-instanzen-in-symcon)
5. [Statusvariablen und Profile](#5-statusvariablen-und-profile)
6. [Visualisierung](#6-visualisierung)
7. [PHP-Befehlsreferenz](#7-php-befehlsreferenz)

### 1. Funktionsumfang

* Automatische Hell-/Dunkel-Erkennung anhand von `--content-color`
* Manuelle Modi `auto`, `light` und `dark`
* Gemeinsame Farb-, Flächen- und Typografievariablen
* Karten, Raster, Buttons, Formularelemente, Hinweise und Scrollcontainer
* Einbindung gemeinsamer CSS- und JavaScript-Assets
* Erzeugung vollständiger HTML-Dokumente

### 2. Voraussetzungen

- Symcon ab Version 8.1 für die LMNB-Verwendung
- PHP-Projekt, das den Helper per `require_once` einbindet

### 3. Software-Installation

* Den Ordner `.shared/visualization` in die Wurzel der Ziel-Library kopieren.
* Aus einem Modulordner einbinden mit:

`require_once __DIR__ . '/../.shared/visualization/SymconVisualization.php';`

### 4. Einrichten der Instanzen in Symcon

Der Helper legt keine eigene Symcon-Instanz an. Er wird von vorhandenen Modulen verwendet.

__Konfigurationsseite__:

Name | Beschreibung
---- | ------------
Theme-Modus | `auto`, `light` oder `dark`; wird vom aufrufenden Modul festgelegt
Modulspezifisches CSS | Kann zusätzlich zu den gemeinsamen Styles eingebunden werden

### 5. Statusvariablen und Profile

Der Helper legt keine Statusvariablen und keine Variablenprofile an.

#### Statusvariablen

Name | Typ | Beschreibung
---- | --- | ------------
- | - | Keine Statusvariablen

#### Profile

Name | Typ
---- | ---
- | Keine

### 6. Visualisierung

Die gemeinsame CSS-Schnittstelle verwendet Variablen wie `--sv-page-background`, `--sv-surface`, `--sv-text`, `--sv-border`, `--sv-accent`, `--sv-success`, `--sv-warning` und `--sv-danger`. Wiederverwendbare Klassen beginnen mit `sv-`.

Im Automatikmodus wird die aufgelöste Symcon-Schriftfarbe `--content-color` ausgewertet. Dunkle Schrift steht für ein helles Kacheldesign, helle Schrift für ein dunkles Kacheldesign.

### 7. PHP-Befehlsreferenz

`string SymconVisualizationHelper::assets(string $Theme = 'auto', string $AdditionalCss = '');`  
Liefert die gemeinsamen CSS- und JavaScript-Assets.

`string SymconVisualizationHelper::document(string $Content, string $Theme = 'auto', string $AdditionalCss = '');`  
Erzeugt ein vollständiges HTML-Dokument.


`string SymconVisualizationHelper::escapeHtml(string $Value);`  
Maskiert einen Text zentral für die sichere Ausgabe innerhalb von HTML-Inhalten.
