# Gemeinsame Modul-Helper
Wiederverwendbare PHP-Traits für gemeinsame Symcon- und LMNB-Modulfunktionen.

### Inhaltsverzeichnis

1. [Funktionsumfang](#1-funktionsumfang)
2. [Voraussetzungen](#2-voraussetzungen)
3. [Software-Installation](#3-software-installation)
4. [Einrichten der Instanzen in Symcon](#4-einrichten-der-instanzen-in-symcon)
5. [Statusvariablen und Profile](#5-statusvariablen-und-profile)
6. [Visualisierung](#6-visualisierung)
7. [PHP-Befehlsreferenz](#7-php-befehlsreferenz)

### 1. Funktionsumfang

* Gemeinsame Modulpfad-, Wert-, JSON- und Datumsfunktionen.
* Gemeinsame LMNB-API-Kommunikation für die Kindmodule.
* Gemeinsames Laden modulbezogener Visualisierungsassets.
* Gemeinsame technische Verwaltung von Warnzuständen und Push-Benachrichtigungen.
* Gemeinsame Parent-Initialisierung sowie sichere Klartextantworten für Modul-WebHooks.

### 2. Voraussetzungen

- Symcon ab Version 9.0

### 3. Software-Installation

* Die Helper sind Bestandteil der Library und werden automatisch mitinstalliert.
* Sie sind keine eigenständigen Symcon-Module.

### 4. Einrichten der Instanzen in Symcon

Keine eigene Instanz erforderlich. Die Traits werden von den LMNB-Modulen per `require_once` eingebunden.

__Konfigurationsseite__:

Name | Beschreibung
---- | ------------
- | Keine eigene Konfiguration

### 5. Statusvariablen und Profile

Die Helper legen selbst keine Statusvariablen oder Profile an.

#### Statusvariablen

Name | Typ | Beschreibung
---- | --- | ------------
- | - | Keine eigenen Statusvariablen

#### Profile

Name | Typ
---- | ---
- | -

### 6. Visualisierung

Die Modul-Helper erzeugen keine eigene Visualisierung. `SymconVisualizationAssetSupport` lädt lediglich modulbezogene Visualisierungsassets für die verwendenden Module.

### 7. PHP-Befehlsreferenz

Die Traits unter `libs/module` sind interne Bibliotheksbausteine und stellen keine globalen PHP-Befehle bereit. Für Parent-Verbindungen verwendet `LMNBApiClientSupport` den gemeinsamen `ParentConnectionHelper` aus `libs/helper`. Für die gemeinsame API-Kommunikation wird `LMNBApiClientSupport`, für verbundene Kindmodule `LMNBConnectedApiClientSupport`, für modulbezogene Visualisierungsassets `SymconVisualizationAssetSupport` und für sichere WebHook-Klartextantworten `SymconHttpSupport` verwendet.
