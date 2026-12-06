# LMNB Konfigurator
Der Konfigurator lädt die verfügbaren Messstationen des Berliner Luftgütemessnetzes und legt daraus LMNB-Station-Instanzen an.

### Inhaltsverzeichnis

1. [Funktionsumfang](#1-funktionsumfang)
2. [Voraussetzungen](#2-voraussetzungen)
3. [Software-Installation](#3-software-installation)
4. [Einrichten der Instanzen in Symcon](#4-einrichten-der-instanzen-in-symcon)
5. [Statusvariablen und Profile](#5-statusvariablen-und-profile)
6. [Visualisierung](#6-visualisierung)
7. [PHP-Befehlsreferenz](#7-php-befehlsreferenz)

### 1. Funktionsumfang

* Abruf der Stationsliste über LMNB API
* Anzeige von Stationscode, Name, Typ, Status, EU-Code, Adresse, Komponenten und Messbeginn
* Standardmäßig Anzeige aktiver Messstationen
* Optionales Einblenden inaktiver und historischer Stationen
* Erkennung bereits angelegter Stationsinstanzen
* Anlegen und Löschen von LMNB-Station-Instanzen
* Automatische Übergabe des Stationscodes und der API-Verbindung

### 2. Voraussetzungen

- Symcon ab Version 9.0
- Verbundene Instanz 'LMNB API'

### 3. Software-Installation

* Über den Module Store die Library 'LMNB' installieren, sofern dort verfügbar.
* Alternativ über die Modulverwaltung folgende URL hinzufügen:

`https://github.com/Burki24/LMNB`

### 4. Einrichten der Instanzen in Symcon

Unter 'Instanz hinzufügen' kann das 'LMNB Konfigurator'-Modul mithilfe des Schnellfilters gefunden werden. Anschließend LMNB API als übergeordnete Instanz auswählen oder neu anlegen.
- Weitere Informationen zum Hinzufügen von Instanzen in der [Dokumentation der Instanzen](https://www.symcon.de/service/dokumentation/konzepte/instanzen/#Instanz_hinzufügen)

__Konfigurationsseite__:

Name | Beschreibung
---- | ------------
Inaktive/historische Stationen anzeigen | Zeigt zusätzlich inaktive und historische Messstationen an
Stationsliste | Zeigt die gefundenen Stationen und ermöglicht das Anlegen oder Löschen der zugehörigen LMNB-Station-Instanzen. Bereits angelegte Stationen am verbundenen API-Splitter bleiben bei fehlenden API-Daten mit dem Status „Ohne API-Daten“ sichtbar.

### 5. Statusvariablen und Profile

Das Modul legt keine Statusvariablen und keine klassischen Variablenprofile an.

#### Statusvariablen

Name | Typ | Beschreibung
---- | --- | ------------
- | - | Keine Statusvariablen

#### Profile

Name | Typ
---- | ---
- | Keine

### 6. Visualisierung

Das Modul stellt keine eigene Kachelvisualisierung bereit. Die Stationsliste befindet sich im Konfigurationsformular.

### 7. PHP-Befehlsreferenz

Das Modul stellt keine zusätzlichen öffentlichen Benutzerfunktionen bereit. Die Bedienung erfolgt über das Konfigurationsformular.

## Debug-Ausgaben

Der native Symcon-Debug zeigt deutsche Meldungen mit Funktion, Zeile, Vorgang
und Ergebnis sowie Aktionen und Schnittstellenübergaben. Private Inhalte und
Zugangsdaten bleiben geschützt. Details und Abnahme: [Debug-Aufbau](../docs/DEBUG_OUTPUT.md).
