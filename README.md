# Luftmessnetz Berlin LMNB
Symcon-Library für die öffentliche API des Berliner Luftgütemessnetzes. Die Library stellt aktuelle und historische Stationsmesswerte, berlinweite Luftqualitätsauswertungen, Warnungen, Berichte und CSV-Exporte bereit.

### Inhaltsverzeichnis

1. [Funktionsumfang](#1-funktionsumfang)
2. [Voraussetzungen](#2-voraussetzungen)
3. [Software-Installation](#3-software-installation)
4. [Einrichten der Instanzen in Symcon](#4-einrichten-der-instanzen-in-symcon)
5. [Statusvariablen und Profile](#5-statusvariablen-und-profile)
6. [Visualisierung](#6-visualisierung)
7. [PHP-Befehlsreferenz](#7-php-befehlsreferenz)

### 1. Funktionsumfang

* Abruf der öffentlichen Berliner Luftgütedaten über einen gemeinsamen API-Splitter
* Konfigurator zum Auffinden und Anlegen aktiver und historischer Messstationen
* Aktuelle Stationsmesswerte mit Aktualitäts- und Störungserkennung
* Historische Stunden-, Tages-, Monats- und Jahreswerte mit frei wählbarem Zeitraum
* Stationsinformationen, Warnungen und CSV-Export
* Berliner Luftqualitätsindex, Meldungen und Überschreitungszahlen
* Berlinweiter Schadstoffvergleich und Komponenten-/Schadstoffkatalog
* Tages- und Monatsberichte mit CSV-Export
* Gemeinsame interne Helper für Parent/API-Kommunikation, Formulare, Darstellungen, Warnungen, Visualisierung und CSV-Export

### 2. Voraussetzungen

- Symcon ab Version 8.1
- Internetzugriff auf `https://luftdaten.berlin.de/api`
- Für die Entwicklung: Git mit Submodule-Unterstützung für die eingebundene Symcon-StylePHP-Prüfung

### 3. Software-Installation

* Über den Module Store die Library installieren, sofern dort verfügbar.
* Alternativ über die Modulverwaltung folgende URL hinzufügen:

`https://github.com/Burki24/IPS_LMNB`

* Wiederverwendbare interne PHP-, Visualisierungs- und Export-Helper liegen im von Symcon unterstützten Verzeichnis `libs`.
* Entwicklungs- und Regressionstests liegen im Verzeichnis `tests`.
* Die Symcon-StylePHP-Regeln werden für die Entwicklung als Git-Submodul `.style` eingebunden und in GitHub Actions mit `symcon/action-style@v3` geprüft.

### 4. Einrichten der Instanzen in Symcon

Unter 'Instanz hinzufügen' können die enthaltenen Module mithilfe des Schnellfilters gefunden werden.  
- Weitere Informationen zum Hinzufügen von Instanzen in der [Dokumentation der Instanzen](https://www.symcon.de/service/dokumentation/konzepte/instanzen/#Instanz_hinzufügen)

__Konfigurationsseite__:

Name | Beschreibung
---- | ------------
LMNB Api | Zentraler API-Splitter für die Berliner Luftdaten-API
LMNB Konfigurator | Findet Messstationen und legt LMNB-Station-Instanzen an
LMNB Station | Aktuelle und historische Werte einer einzelnen Messstation
LMNB Übersicht | Berlinweite Auswertungen, Warnungen und Berichte

### 5. Statusvariablen und Profile

Die Statusvariablen werden durch die jeweiligen Module automatisch angelegt. Das Löschen einzelner Variablen kann zu Fehlfunktionen führen.

#### Statusvariablen

Name | Typ | Beschreibung
---- | --- | ------------
LMNB Station | verschiedene | Stationsstatus, Messwerte, Warnungen, Stationsinformationen und historische Verläufe
LMNB Übersicht | verschiedene | LQI, Meldungen, Überschreitungen, Vergleiche, Katalog, Warnungen und Berichte

#### Profile

Name | Typ
---- | ---
Keine klassischen Variablenprofile | -

### 6. Visualisierung

Die Module verwenden native Symcon-Darstellungen sowie responsive HTML-Inhalte. Historische Verläufe, Stationsinformationen, Übersichten und Berichte passen sich an helle und dunkle Symcon-Kacheln an. CSV-Downloads stehen direkt in den entsprechenden Darstellungen zur Verfügung.

### 7. PHP-Befehlsreferenz

Die öffentlichen PHP-Funktionen sind in den jeweiligen Modul-READMEs dokumentiert:

* [LMNB Api](LMNB%20Api/README.md)
* [LMNB Konfigurator](LMNB%20Konfigurator/README.md)
* [LMNB Station](LMNB%20Station/README.md)
* [LMNB Übersicht](LMNB%20Uebersicht/README.md)
