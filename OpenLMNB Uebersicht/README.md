# OpenLMNB Übersicht
Berlinweite Zusammenfassung der Luftqualitätsdaten mit LQI, Meldungen, Überschreitungen, Schadstoffvergleich, Warnungen sowie Tages- und Monatsberichten.

### Inhaltsverzeichnis

1. [Funktionsumfang](#1-funktionsumfang)
2. [Voraussetzungen](#2-voraussetzungen)
3. [Software-Installation](#3-software-installation)
4. [Einrichten der Instanzen in Symcon](#4-einrichten-der-instanzen-in-symcon)
5. [Statusvariablen und Profile](#5-statusvariablen-und-profile)
6. [Visualisierung](#6-visualisierung)
7. [PHP-Befehlsreferenz](#7-php-befehlsreferenz)

### 1. Funktionsumfang

* Berliner Luftqualitätsindex mit Spitzenstationen und bestimmenden Komponenten
* Verteilung der Stationen auf die LQI-Stufen
* Aktuelle Berliner Meldungen
* Jahresstände der Kurzzeit-Ziel- und Grenzwertüberschreitungen
* Berlinweiter Schadstoffvergleich mit Maximum, Minimum, Mittelwert und Rangliste
* Komponenten- und Schadstoffkatalog
* Konfigurierbare LQI- und gestufte Überschreitungswarnungen
* Tages- und Monatsberichte abgeschlossener Zeiträume
* CSV-Export der Tages- und Monatsberichte
* Responsive, themefähige HTML-Darstellungen

### 2. Voraussetzungen

- Symcon ab Version 9.0
- Verbundene Instanz 'OpenLMNB API'

### 3. Software-Installation

* Über den Module Store die Library 'OpenLMNB' installieren, sofern dort verfügbar.
* Alternativ über die Modulverwaltung folgende URL hinzufügen:

`https://github.com/Burki24/OpenLMNB`

### 4. Einrichten der Instanzen in Symcon

Unter 'Instanz hinzufügen' kann das 'OpenLMNB Übersicht'-Modul mithilfe des Schnellfilters gefunden werden. Anschließend OpenLMNB API als übergeordnete Instanz auswählen oder neu anlegen.  
- Weitere Informationen zum Hinzufügen von Instanzen in der [Dokumentation der Instanzen](https://www.symcon.de/service/dokumentation/konzepte/instanzen/#Instanz_hinzufügen)

__Konfigurationsseite__:

Name | Beschreibung
---- | ------------
Aktualisierungsintervall | Zyklus der berlinweiten Aktualisierung in Minuten
IPSView | Gemeinsame Stilquelle, Farben, Transparenz, Typografie, Rahmen und Effekte für eigenständige Webinhalt-Seiten
Tages- und Monatsberichte | Aktivierung der Berichte und früheste Erzeugungsstunde
Berlinweiter Schadstoffvergleich | Auswahl der zu vergleichenden Schadstoffe
LQI-Warnungen | Aktivierung und auslösende LQI-Stufe
Überschreitungswarnungen | Prozentuale Warnstufen, Restanzahl, Ausschöpfung und Überschreitung
Benachrichtigungen | Kachelvisualisierung, Sprungziel, Erinnerung und Entwarnung
Aktionen | Übersicht aktualisieren, Berichte aktualisieren und Testwarnung senden

### 5. Statusvariablen und Profile

Die Statusvariablen werden automatisch angelegt. Das Löschen einzelner Variablen kann zu Fehlfunktionen führen.

#### Statusvariablen

Name | Typ | Beschreibung
---- | --- | ------------
Berliner Luftqualitätsindex | Integer | Höchster aktueller Berliner LQI
Station(en) mit höchstem Index | String | Stationen mit dem höchsten aktuellen Index
Bestimmende Komponente(n) | String | Bestimmende Schadstoffkomponenten
Messzeitpunkt | Integer | Jüngster Zeitstempel der LQI-Daten
Ausgewertete Stationen | Integer | Stationen mit gültigem LQI
Nicht bestimmbare Stationen | Integer | Stationen ohne abschließende LQI-Bewertung
Stationen LQI 1 bis 6 | Integer | Anzahl der Stationen je LQI-Stufe
Letzte erfolgreiche Aktualisierung | Integer | Zeitpunkt der letzten erfolgreichen Gesamtaktualisierung
Meldungen | Integer/String | Anzahl und Details aktueller Meldungen
Meldungsübersicht | String | Responsive HTML-Übersicht der Meldungen
Überschreitungen | Integer/String | Stations-, Reihen- und Detailinformationen zu Überschreitungen
Überschreitungsübersicht | String | Responsive HTML-Auswertung der Überschreitungen
Berlinweiter Schadstoffvergleich | String | Vergleich und Rangliste der ausgewählten Schadstoffe
Komponenten- und Schadstoffkatalog | String | Erläuterungen, Einheiten und Messperioden
Tagesbericht Luftqualität | String | HTML-Bericht des letzten abgeschlossenen Kalendertages
Monatsbericht Luftqualität | String | HTML-Bericht des letzten abgeschlossenen Kalendermonats
Berichtszeitraum/-erzeugung | Integer | Zeitstempel zu Tages- und Monatsbericht
Warnung aktiv | Boolean | Mindestens ein LQI- oder Überschreitungswarnzustand ist aktiv
Aktive Warnungen | Integer | Anzahl aktiver Warnzustände
Warnungsdetails | String | Beschreibung aktiver Warnzustände
Letzte Warnung | Integer | Zeitpunkt der letzten Warn- oder Erinnerungsmeldung

#### Profile

Name | Typ
---- | ---
Keine klassischen Variablenprofile | -

### 6. Visualisierung

Die Übersicht stellt responsive Webinhalt-Darstellungen für Meldungen, Überschreitungen, Schadstoffvergleich, Komponenten-/Schadstoffkatalog sowie Tages- und Monatsbericht bereit.

Tages- und Monatsbericht zeigen unter anderem Maximum, Mittelwert, Minimum, höchsten Stationsmittelwert, beteiligte Stationen und Messpunkte sowie – sofern verfügbar – den historischen LQI-Verlauf. Beide Berichte können direkt als CSV heruntergeladen werden.

Alle eigenständigen Webinhalt-Seiten werden über denselben zentralen HTML-Seitenvertrag erzeugt. Im eigenen IPSView-Konfigurationsbereich stehen der IPSView-Standardstil, ein benutzerdefinierter Stil sowie helle und dunkle Vorgaben einschließlich Transparenz, Typografie, Rahmen und Effekten zur Verfügung. Kalender- beziehungsweise Messdatenfarben bleiben fachliche Inhaltsfarben; die allgemeine Oberfläche folgt vollständig dem gemeinsamen IPSView-Stilsystem.

### 7. PHP-Befehlsreferenz

`boolean OPENLMNBU_UpdateOverview(integer $InstanzID);`  
Aktualisiert alle berlinweiten Übersichtsbereiche sofort.

`string OPENLMNBU_UpdateOverviewMessage(integer $InstanzID);`  
Aktualisiert die Übersicht und liefert eine Rückmeldung.

`boolean OPENLMNBU_UpdateReports(integer $InstanzID);`  
Erzeugt die aktivierten Tages- und Monatsberichte neu.

`string OPENLMNBU_UpdateReportsMessage(integer $InstanzID);`  
Erzeugt die Berichte neu und liefert eine Rückmeldung.

`string OPENLMNBU_SendTestWarning(integer $InstanzID);`  
Sendet eine Testbenachrichtigung.
