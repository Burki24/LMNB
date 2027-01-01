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

## Visu Toolkit

Wähle die Quelle für [Station](LMNB%20Station/README.md) und [Übersicht](LMNB%20Uebersicht/README.md) jeweils im Designer der Instanz.

Mit dem [Visu Toolkit von Heiko (pitti)](https://community.symcon.de/t/modul-visu-toolkit-html-kacheln-ohne-flackern/145216) kann eine **Visu Zentrale** die Farben mehrerer Ansichten steuern. Die Farben werden automatisch zugeordnet. Die eigene Gestaltung funktioniert auch ohne Toolkit.

1. Richte im Visu Toolkit eine **Visu Zentrale** ein. Für das vollständige Design brauchst du Visu Toolkit ab Version 1.5 und eine Kachelvisualisierung mit eigenem Design. Wähle diese Visualisierung in der Zentrale aus.
2. Öffne den Designer der gewünschten Ausgabe. Wähle unter **Gestaltungsquelle** die Zentrale und den gewünschten Umfang. Bei mehreren Zentralen helfen Name und Instanz-ID bei der Auswahl.
3. Speichere mit **Übernehmen**. Prüfe danach im Designer, welche Farben die Zentrale liefert.

| Gestaltungsquelle | Wirkung |
| --- | --- |
| **Eigene Gestaltung verwenden** | Das ist die Voreinstellung. Mit dieser Wahl gelten wieder die gespeicherten lokalen Einstellungen. |
| **Farben aus Visu Toolkit übernehmen** | Die Ansicht übernimmt die passenden Palettenfarben und Farbrollen. |
| **Vollständiges Design aus Visu Toolkit übernehmen** | Zusätzlich gelten die passenden Designwerte der Kachelvisualisierung, etwa für Hintergrund, Text und Akzent. |

**Farbrollen** beschreiben, wofür eine Farbe steht. Das Toolkit unterscheidet Information (`info`), Erfolg (`ok`), Warnung (`warning`), Fehler (`error`), Ereignis (`event`), Aufgabe (`task`), Neutral (`neutral`) und Alle (`all`). Jede Ansicht nutzt die für sie passenden Rollen.

Der Design-Akzent hebt beispielsweise den gewählten Zeitraum der Station oder die CSV-Schaltflächen der Übersicht hervor.

Beim vollständigen Design hat die **Design-Akzentfarbe** für Auswahl und Fokus Vorrang. Fehlt sie, gilt die bisherige Farbzuordnung.

**Textkontrast der Auswahl automatisch korrigieren (Design-Akzentfarbe)** ist standardmäßig aus. Schalte die Option ein, wenn der Auswahltext auf der übernommenen Akzentfarbe schwer lesbar ist. Bei einem Kontrast unter 4,5:1 wechselt die Schrift zu Schwarz oder Weiß. Die gespeicherten Farben bleiben erhalten.

**Wenn die Auswahl oder Farben fehlen**

- Ohne kompatible Zentrale und ohne gespeicherte Zuordnung bleibt die Auswahl ausgeblendet.
- Beim vollständigen Design bedeutet **16/16**, dass die Zentrale alle 16 Designparameter liefert. Welche davon die Ansicht verwendet, hängt vom Modul ab.
- Fehlt das eigene Design, bleiben die verfügbaren Toolkit-Farben aktiv. Für fehlende Werte und bei Ausfall der Zentrale gelten die bisherigen Einstellungen.

Kachel und IPSView haben jeweils eine eigene **Gestaltungsquelle**. In IPSView gilt die Übernahme nur für den eigenen Stil. Vorlagen und Medien behalten ihre Gestaltung. Bestehende Verknüpfungen für Statusfarben behalten ihre bisherige Wirkung.

## Änderungen

Die Versionshistorie steht in der [CHANGELOG.md](CHANGELOG.md).

## Spenden

Mit einer freiwilligen Spende kannst du die Weiterentwicklung dieses Projekts unterstützen.

[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](https://www.paypal.me/BurkhardKneiseler)
