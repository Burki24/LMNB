# LMNB

[![Symcon](https://img.shields.io/badge/Symcon-PHPModul-brown.svg)](https://www.symcon.de)
[![Symcon Version](https://img.shields.io/badge/Symcon%20Version-9.0%2B-blue.svg)](library.json)
[![License](https://img.shields.io/badge/License-MIT-brightgreen.svg)](LICENSE)
[![Check Style](https://github.com/Burki24/LMNB/actions/workflows/style.yml/badge.svg?branch=dev)](https://github.com/Burki24/LMNB/actions/workflows/style.yml?query=branch%3Adev)
[![Tests](https://github.com/Burki24/LMNB/actions/workflows/tests.yml/badge.svg?branch=dev)](https://github.com/Burki24/LMNB/actions/workflows/tests.yml?query=branch%3Adev)
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](#spenden)

Symcon-Library für die öffentliche API des Berliner Luftgütemessnetzes. Die Library stellt aktuelle und historische Stationsmesswerte, berlinweite Luftqualitätsauswertungen, Warnungen, Berichte und CSV-Exporte bereit.

Die Messdaten stammen aus der [REST-API des Berliner Luftgütemessnetzes (BLUME)](https://luftdaten.berlin.de/api/doc) und stehen unter der [Datenlizenz Deutschland – Namensnennung – Version 2.0](https://www.govdata.de/dl-de/by-2-0). In den Anzeigen, Berichten und CSV-Dateien nennt LMNB die [Datenquelle](https://daten.berlin.de/datensaetze/luftdaten-berlin) mit dem gespeicherten Abrufdatum in Berliner Ortszeit und kennzeichnet aufbereitete Daten.

### Inhaltsverzeichnis

1. [Funktionsumfang](#1-funktionsumfang)
2. [Voraussetzungen](#2-voraussetzungen)
3. [Software-Installation](#3-software-installation)
4. [Einrichten der Instanzen in Symcon](#4-einrichten-der-instanzen-in-symcon)
5. [Statusvariablen und Profile](#5-statusvariablen-und-profile)
6. [Visualisierung](#6-visualisierung)
7. [PHP-Befehlsreferenz](#7-php-befehlsreferenz)
8. [Änderungen](#änderungen)
9. [Spenden](#spenden)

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

- Symcon ab Version 9.0
- Internetzugriff auf `https://luftdaten.berlin.de/api`

### 3. Software-Installation

* Über den Module Store die Library installieren, sofern dort verfügbar.
* Alternativ über die Modulverwaltung folgende URL hinzufügen:

`https://github.com/Burki24/LMNB`

### 4. Einrichten der Instanzen in Symcon

Unter 'Instanz hinzufügen' können die enthaltenen Module mithilfe des Schnellfilters gefunden werden.  
- Weitere Informationen zum Hinzufügen von Instanzen in der [Dokumentation der Instanzen](https://www.symcon.de/service/dokumentation/konzepte/instanzen/#Instanz_hinzufügen)

__Konfigurationsseite__:

Name | Beschreibung
---- | ------------
LMNB API | Zentraler API-Splitter für die Berliner Luftdaten-API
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

Station und Übersicht besitzen getrennte Designer für Symcon und IPSView.

Unter **Kachel-Designer → Farben** gelten standardmäßig die Symcon-Farben.
Im **IPSView-Designer** findest du **Ausgabe und Verbindung** sowie
**Stil, Farben und Schrift**. Die **Farbzuordnung** erläutert die Farben der
jeweiligen Ausgabe. Messwerte und Warnschwellen bleiben unabhängig davon.

Die Module verwenden native Symcon-Darstellungen sowie responsive, vollständige HTML-Dokumente. Die vorhandenen Webinhalt-Variablen übernehmen automatisch das Symcon-Design. In Station und Übersicht kann zusätzlich eine getrennte IPSView-Ausgabe aktiviert werden; erst dann werden eigene IPSView-Variablen mit gemeinsamem Stil, IPSView-Standardstil oder benutzerdefinierten Vorgaben angelegt. Native und IPSView-Ausgabe verwenden dieselben geladenen Daten und denselben zentralen HTML- und Bootstrap-Vertrag. CSV-Downloads stehen direkt in den entsprechenden Darstellungen zur Verfügung.

### 7. PHP-Befehlsreferenz

Die öffentlichen PHP-Funktionen sind in den jeweiligen Modul-READMEs dokumentiert und verwenden einheitlich die Präfixe `LMNBAPI`, `LMNBKF`, `LMNBST` und `LMNBU`. Library- und Modul-GUIDs bleiben unverändert:

* [LMNB API](LMNB%20API/README.md)
* [LMNB Konfigurator](LMNB%20Konfigurator/README.md)
* [LMNB Station](LMNB%20Station/README.md)
* [LMNB Übersicht](LMNB%20Uebersicht/README.md)

Station und Übersicht können für Symcon und IPSView getrennt Farben oder das vollständige Design aus Pittis Visu Toolkit übernehmen. Wähle im jeweiligen Designer die **Gestaltungsquelle** und speichere mit **Übernehmen**. Bei IPSView gilt die Auswahl nur für den eigenen Stil. Die automatische Kontrastkorrektur ist optional und zunächst ausgeschaltet. Bestehende Verknüpfungen für Statusfarben behalten ihre bisherige Wirkung. Ohne Verknüpfung bleibt die Darstellung unverändert.

## Änderungen

Die Versionshistorie steht in der [CHANGELOG.md](CHANGELOG.md).

## Spenden

Mit einer freiwilligen Spende kannst du die Weiterentwicklung dieses Projekts unterstützen.

[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](https://www.paypal.me/BurkhardKneiseler)
