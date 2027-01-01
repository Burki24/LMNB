# LMNB Übersicht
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
- Verbundene Instanz 'LMNB API'

### 3. Software-Installation

* Über den Module Store die Library 'LMNB' installieren, sofern dort verfügbar.
* Alternativ über die Modulverwaltung folgende URL hinzufügen:

`https://github.com/Burki24/LMNB`

### 4. Einrichten der Instanzen in Symcon

Unter 'Instanz hinzufügen' kann das 'LMNB Übersicht'-Modul mithilfe des Schnellfilters gefunden werden. Anschließend LMNB API als übergeordnete Instanz auswählen oder neu anlegen.
- Weitere Informationen zum Hinzufügen von Instanzen in der [Dokumentation der Instanzen](https://www.symcon.de/service/dokumentation/konzepte/instanzen/#Instanz_hinzufügen)

__Konfigurationsseite__:

Name | Beschreibung
---- | ------------
Aktualisierungsintervall | Zyklus der berlinweiten Aktualisierung in Minuten
IPSView-Designer | Optionale getrennte IPSView-Ausgabe sowie gemeinsame Stilquelle, Farben, Transparenz, Typografie, Rahmen und Effekte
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
Meldungsübersicht | String | Native HTML-Übersicht der Meldungen im Symcon-Farbschema
IPSView-Meldungsübersicht | String | Optionale Meldungsübersicht mit IPSView-Stil
Überschreitungen | Integer/String | Stations-, Reihen- und Detailinformationen zu Überschreitungen
Überschreitungsübersicht | String | Native HTML-Auswertung der Überschreitungen im Symcon-Farbschema
IPSView-Überschreitungsübersicht | String | Optionale Überschreitungsübersicht mit IPSView-Stil
Berlinweiter Schadstoffvergleich | String | Nativer Vergleich und Rangliste der ausgewählten Schadstoffe
IPSView – Berlinweiter Schadstoffvergleich | String | Optionale Vergleichsseite mit IPSView-Stil
Komponenten- und Schadstoffkatalog | String | Native Erläuterungen, Einheiten und Messperioden
IPSView – Komponenten- und Schadstoffkatalog | String | Optionaler Katalog mit IPSView-Stil
Tagesbericht Luftqualität | String | Nativer HTML-Bericht des letzten abgeschlossenen Kalendertages
IPSView – Tagesbericht Luftqualität | String | Optionaler Tagesbericht mit IPSView-Stil
Monatsbericht Luftqualität | String | Nativer HTML-Bericht des letzten abgeschlossenen Kalendermonats
IPSView – Monatsbericht Luftqualität | String | Optionaler Monatsbericht mit IPSView-Stil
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

[Visu Toolkit einrichten und Gestaltungsquelle wählen](../README.md#visu-toolkit)

Wähle im Kachel-Designer und im IPSView-Designer bei Bedarf unterschiedliche Visu Zentralen. In IPSView gilt die Auswahl nur für den eigenen Stil. Vorlagen und Medien behalten ihre Gestaltung. Speichere mit **Übernehmen**.

- **Eigene Gestaltung verwenden** aktiviert wieder deine gespeicherten Farben.
- **Farben aus Visu Toolkit übernehmen** ordnet die Farbrollen automatisch zu. Violett liefert den Akzent.
- **Vollständiges Design aus Visu Toolkit übernehmen** nutzt zusätzlich die verfügbaren Hintergrund- und Textfarben, den Eckenradius und bevorzugt den Designakzent. Dafür benötigt die Zentrale ein eigenes Kacheldesign und Visu Toolkit ab 1.5.

Information, Erfolg, Warnung, Fehler und Neutral kennzeichnen Meldungen und Zustände. Die Gesamtzahl verwendet die Farbe für Alle, der Luftqualitätsbericht die Ereignisfarbe als Markierung. Die Aufgabenfarbe kann den Rahmen beim Überfahren des CSV-Downloads hervorheben. Der Designakzent hat Vorrang.

Bei vollständigem Design erhalten die CSV-Schaltflächen in Symcon eine aufgehellte Akzentfläche, in IPSView die volle Akzentfarbe. **Textkontrast der Auswahl automatisch korrigieren** passt die Schrift darauf an. Die Option ist zunächst aus. Bei einem Kontrast unter 4,5 zu 1 wählt sie Schwarz oder Weiß.

Bisherige Verknüpfungen für die vier Statusfarben funktionieren weiter. Dabei behalten eigene Farbabweichungen Vorrang. Die automatische Übernahme sperrt nur die von der Zentrale gelieferten Felder. Bei fehlenden Werten oder einem Ausfall gelten wieder die lokalen Einstellungen. Messwerte und Grenzwerte bleiben unverändert.

Die Einstellungen gelten für die WebContent-Ausgaben mit Hinweisen, Überschreitungen, Vergleichen, Komponentenkatalog und Berichten. Die Übersicht hat keine eigene HTML-SDK-Kachel.

Unter **Kachel-Designer → Farben** gelten standardmäßig die Symcon-Farben.
Im **IPSView-Designer** findest du **Ausgabe und Verbindung** sowie
**Stil, Farben und Schrift**. Die **Farbzuordnung** erläutert die Farben der
jeweiligen Ausgabe. Messwerte und Warnschwellen bleiben unabhängig davon.

Die Übersicht stellt responsive Webinhalt-Darstellungen für Meldungen, Überschreitungen, Schadstoffvergleich, Komponenten-/Schadstoffkatalog sowie Tages- und Monatsbericht bereit. Die vorhandenen Variablen sind für die native Symcon-Visualisierung vorgesehen und übernehmen automatisch deren Hell-/Dunkel- und Farbschema. Die optionalen IPSView-Ausgaben ordnen View- und Seitenhintergrund, Primär-, Aktiv-, Inaktiv-, Label-, Sekundär- und Faint-Schrift sowie neutrale Icons verbindlich den zentralen Rollen zu.

Bei aktivierter Option „IPSView-HTML-Ausgabe bereitstellen“ werden sechs zusätzliche IPSView-Variablen für Meldungen, Überschreitungen, Schadstoffvergleich, Katalog sowie Tages- und Monatsbericht angelegt. Nur diese Ausgaben verwenden den konfigurierten IPSView-Standardstil, einen benutzerdefinierten Stil oder die hellen beziehungsweise dunklen Vorgaben. Beim Deaktivieren werden ausschließlich die zusätzlichen IPSView-Variablen entfernt.

Tages- und Monatsbericht zeigen unter anderem Maximum, Mittelwert, Minimum, höchsten Stationsmittelwert, beteiligte Stationen und Messpunkte sowie – sofern verfügbar – den historischen LQI-Verlauf. Beide Berichte können direkt als CSV heruntergeladen werden. Native und IPSView-Ausgabe verwenden dieselben bereits geladenen Daten und lösen keine zusätzlichen API-Abfragen aus.

Die Webinhalte und Berichts-CSV-Dateien enthalten den BLUME-Quellenvermerk mit Abrufdatum. Zum aktuellen Luftqualitätsindex steht er in der Variable „BLUME-Datenquelle“. Die Meldungsanzeige enthält die vollständigen Texte aus der API und führt über einen Link zur Originalmeldung oder zur offiziellen BLUME-Meldungsliste.

### 7. PHP-Befehlsreferenz

`boolean LMNBU_UpdateOverview(integer $InstanzID);`
Aktualisiert alle berlinweiten Übersichtsbereiche sofort.

`string LMNBU_UpdateOverviewMessage(integer $InstanzID);`
Aktualisiert die Übersicht und liefert eine Rückmeldung.

`boolean LMNBU_UpdateReports(integer $InstanzID);`
Erzeugt die aktivierten Tages- und Monatsberichte neu.

`string LMNBU_UpdateReportsMessage(integer $InstanzID);`
Erzeugt die Berichte neu und liefert eine Rückmeldung.

`string LMNBU_SendTestWarning(integer $InstanzID);`
Sendet eine Testbenachrichtigung.

## Debug-Ausgaben

Der native Symcon-Debug zeigt deutsche Meldungen mit Funktion, Zeile, Vorgang
und Ergebnis sowie Aktionen und Schnittstellenübergaben. Private Inhalte und
Zugangsdaten bleiben geschützt. Details und Abnahme: [Debug-Aufbau](../docs/DEBUG_OUTPUT.md).
