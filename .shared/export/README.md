# Symcon CSV Export Helper
Wiederverwendbarer Helper für CSV-Dateien und CSV-Downloads über Symcon-WebHooks. Der Helper ist kein eigenes Symcon-Modul.

### Inhaltsverzeichnis

1. [Funktionsumfang](#1-funktionsumfang)
2. [Voraussetzungen](#2-voraussetzungen)
3. [Software-Installation](#3-software-installation)
4. [Einrichten der Instanzen in Symcon](#4-einrichten-der-instanzen-in-symcon)
5. [Statusvariablen und Profile](#5-statusvariablen-und-profile)
6. [Visualisierung](#6-visualisierung)
7. [PHP-Befehlsreferenz](#7-php-befehlsreferenz)

### 1. Funktionsumfang

* UTF-8-Ausgabe mit BOM
* Semikolon als Trennzeichen
* Dezimalkomma für numerische Werte
* Schutz vor versehentlicher Formelinterpretation durch Tabellenkalkulationen
* Sichere Download-Header mit `Content-Disposition: attachment`

### 2. Voraussetzungen

- PHP-Projekt, das den Helper per `require_once` einbindet

### 3. Software-Installation

* Den Ordner `.shared/export` in die Wurzel der Ziel-Library kopieren.
* Aus einem Modulordner einbinden mit:

`require_once __DIR__ . '/../.shared/export/SymconCsvExport.php';`

### 4. Einrichten der Instanzen in Symcon

Der Helper legt keine eigene Symcon-Instanz an. Er wird von vorhandenen Modulen verwendet und kann beispielsweise über einen Modul-WebHook einen CSV-Download ausliefern.

__Konfigurationsseite__:

Name | Beschreibung
---- | ------------
CSV-Daten | Werden vom aufrufenden Modul bereitgestellt
Dateiname | Wird beim Download vom aufrufenden Modul festgelegt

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

Der Helper stellt keine eigene Visualisierung bereit. Ein aufrufendes Modul kann den CSV-Download über einen Button oder Link in seiner Darstellung anbieten.

### 7. PHP-Befehlsreferenz

`string SymconCsvExportHelper::render(array $Rows);`  
Erzeugt den CSV-Inhalt.

`string SymconCsvExportHelper::formatNumber(float $Value, integer $Decimals);`  
Formatiert einen numerischen Wert mit Dezimalkomma.

`void SymconCsvExportHelper::sendDownload(string $Filename, string $Csv);`  
Sendet den CSV-Inhalt als Download.
