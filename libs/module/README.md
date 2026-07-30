# Gemeinsame Modul-Helper
Interne PHP-Traits für gemeinsam genutzte OpenLMNB-Modulfunktionen.

### Inhaltsverzeichnis

1. [Funktionsumfang](#1-funktionsumfang)
2. [Voraussetzungen](#2-voraussetzungen)
3. [Software-Installation](#3-software-installation)
4. [Einrichten der Instanzen in Symcon](#4-einrichten-der-instanzen-in-symcon)
5. [Statusvariablen und Profile](#5-statusvariablen-und-profile)
6. [Visualisierung](#6-visualisierung)
7. [PHP-Befehlsreferenz](#7-php-befehlsreferenz)

### 1. Funktionsumfang

* OpenLMNB-interne String- und JSON-Konvertierungen über `OpenLMNBValueSupport`; Datumsformatierung erfolgt über den gemeinsamen `DateHelper` aus `libs/helper`.
* Gemeinsame OpenLMNB-API-Kommunikation für die Kindmodule.
* Gemeinsame technische Verwaltung von Warnzuständen und Push-Benachrichtigungen.
* Gemeinsame Parent-Initialisierung; sichere Klartextantworten für Modul-WebHooks werden über den gemeinsamen `HttpResponseHelper` aus `libs/helper` bereitgestellt.

### 2. Voraussetzungen

- Symcon ab Version 9.0

### 3. Software-Installation

* Die Helper sind Bestandteil der Library und werden automatisch mitinstalliert.
* Sie sind keine eigenständigen Symcon-Module.

### 4. Einrichten der Instanzen in Symcon

Keine eigene Instanz erforderlich. Die Traits werden von den OpenLMNB-Modulen per `require_once` eingebunden.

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

Die Modul-Helper erzeugen keine fachliche Visualisierung. `OpenLMNBVisualizationSupport` bindet jedoch den zentralen IPSView-Stil in die Modulformulare ein und liefert gemeinsame Schrift- und CSS-Werte. Modulbezogene Assets werden über `VisualizationAssetHelper` geladen; vollständige Dokumente erzeugt `IPSViewHTMLPageHelper`.

### 7. PHP-Befehlsreferenz

Die Traits unter `libs/module` sind ausschließlich OpenLMNB-interne Bibliotheksbausteine und stellen keine globalen PHP-Befehle bereit. `OpenLMNBValueSupport` bündelt die innerhalb von Station und Übersicht benötigten String- und JSON-Konvertierungen. Für Parent-Verbindungen verwendet `OpenLMNBApiClientSupport` den gemeinsamen `ParentConnectionHelper` aus `libs/helper`. Datenfluss-Nachrichten werden über den gemeinsamen `DataFlowHelper` kodiert und validiert. Instanzvariablen werden über den gemeinsamen `VariableHelper` aus `libs/helper` aufgelöst und geprüft. Datumswerte werden über den gemeinsamen `DateHelper` aus `libs/helper` formatiert. Für die gemeinsame API-Kommunikation wird `OpenLMNBApiClientSupport`, für verbundene Kindmodule `OpenLMNBConnectedApiClientSupport` verwendet. Sichere WebHook-Klartextantworten stellt der gemeinsame `HttpResponseHelper` aus `libs/helper` bereit. Modulbezogene Visualisierungsassets werden über den gemeinsamen `VisualizationAssetHelper` aus `libs/helper` geladen. `OpenLMNBVisualizationSupport` verbindet außerdem `IPSViewStyleHelper`, `IPSViewHTMLPageHelper` und `VisualizationThemeHelper` mit den Stations- und Übersichtsmodulen.
