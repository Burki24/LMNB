# OpenLMNB Station
Stationsmodul für aktuelle und historische Messwerte einer einzelnen Berliner Luftgütemessstation.

### Inhaltsverzeichnis

1. [Funktionsumfang](#1-funktionsumfang)
2. [Voraussetzungen](#2-voraussetzungen)
3. [Software-Installation](#3-software-installation)
4. [Einrichten der Instanzen in Symcon](#4-einrichten-der-instanzen-in-symcon)
5. [Statusvariablen und Profile](#5-statusvariablen-und-profile)
6. [Visualisierung](#6-visualisierung)
7. [PHP-Befehlsreferenz](#7-php-befehlsreferenz)

### 1. Funktionsumfang

* Aktuelle Stundenwerte der an der Station verfügbaren Messkomponenten
* Auswahl der zu aktualisierenden Messwerte
* Messwert-Aktualität und Störungserkennung je Komponente
* Responsive Stationsinformationskarte
* Historische Stunden-, Tages-, Monats- und Jahreswerte
* Vordefinierte und frei wählbare historische Zeiträume
* Interaktive HistoryHtml- und HTML-SDK-Darstellung
* CSV-Export des aktuell dargestellten historischen Verlaufs
* Benutzerdefinierte Schadstoffgrenzwerte mit Hysterese
* Warnungen bei verzögerten, fehlenden oder nicht abrufbaren Messdaten
* Push-Benachrichtigungen, Erinnerungen und Entwarnung

### 2. Voraussetzungen

- Symcon ab Version 9.0
- Verbundene Instanz 'OpenLMNB API'
- Gültiger Stationscode des Berliner Luftgütemessnetzes

### 3. Software-Installation

* Über den Module Store die Library 'OpenLMNB' installieren, sofern dort verfügbar.
* Alternativ über die Modulverwaltung folgende URL hinzufügen:

`https://github.com/Burki24/OpenLMNB`

### 4. Einrichten der Instanzen in Symcon

Die Anlage erfolgt vorzugsweise über 'OpenLMNB Konfigurator'. Alternativ kann 'OpenLMNB Station' unter 'Instanz hinzufügen' mithilfe des Schnellfilters gefunden und manuell mit OpenLMNB API verbunden werden.  
- Weitere Informationen zum Hinzufügen von Instanzen in der [Dokumentation der Instanzen](https://www.symcon.de/service/dokumentation/konzepte/instanzen/#Instanz_hinzufügen)

__Konfigurationsseite__:

Name | Beschreibung
---- | ------------
Stationscode | API-Code der Messstation
Aktualisierungsintervall | Abrufintervall der aktuellen Messwerte in Minuten
Messwert-Aktualität | Altersgrenze, ab der Messwerte als verzögert gelten
Messkomponenten | Auswahl der aktuellen Messwerte
IPSView | Gemeinsame Stilquelle, Farben, Transparenz, Typografie, Rahmen und Effekte für eigenständige Webinhalt-Seiten
Benutzerdefinierte Warnungen | Datenstatuswarnungen, Schadstoffgrenzwerte, Hysterese, Erinnerung und Entwarnung
Historische Messwertverläufe | Aktivierung, Standardzeitraum, Aktualisierungsintervall und Komponentenauswahl
Erhaltene Variablen | Gezieltes Löschen nicht mehr verwendeter Messwertvariablen

### 5. Statusvariablen und Profile

Die Statusvariablen werden automatisch angelegt. Das Löschen einzelner Variablen kann zu Fehlfunktionen führen. Abgewählte Messwertvariablen bleiben erhalten, werden jedoch nicht weiter aktualisiert.

#### Statusvariablen

Name | Typ | Beschreibung
---- | --- | ------------
Messstation aktiv | Boolean | Aktivstatus der Messstation
Messzeitpunkt | Integer | Jüngster übernommener Messzeitpunkt
Letzte erfolgreiche Aktualisierung | Integer | Letzter vollständig erfolgreicher Messwertabruf
Datenstatus | Integer | Zusammenfassender Datenstatus
Daten aktuell | Boolean | Zeigt an, ob alle ausgewählten Komponenten ausreichend aktuell sind
Messung gestört | Boolean | Zeigt verzögerte, fehlende oder gestörte Messdaten an
Maximales Messwertalter | Integer | Höchstes Alter der letzten bekannten Komponentenwerte in Minuten
Fehlende Messkomponenten | String | Fehlende oder fehlerhaft geladene Messkomponenten
Warnung aktiv | Boolean | Mindestens ein Warnzustand ist aktiv
Aktive Warnungen | Integer | Anzahl aktiver Warnzustände
Warnungsdetails | String | Beschreibung aktiver Warnzustände
Letzte Warnung | Integer | Zeitpunkt der letzten Warn- oder Erinnerungsmeldung
Stationsinformationskarte | String | Responsive HTML-Informationen zur Station
Measurement_* | Float | Ausgewählte Schadstoffmesswerte
Historische Messwertverläufe | String | Interaktive historische HTML-Darstellung
Letzte Verlaufsaktualisierung | Integer | Zeitpunkt der letzten erfolgreichen Verlaufsaktualisierung

#### Profile

Name | Typ
---- | ---
Keine klassischen Variablenprofile | -

### 6. Visualisierung

Die Stationsinstanz stellt eine interaktive HTML-SDK-Kachel für historische Messwertverläufe bereit. Zusätzlich können die Webinhalt-Variablen „Stationsinformationskarte“ und „Historische Messwertverläufe“ in IPSView oder einer anderen Webinhalt-Darstellung verwendet werden.

Die historische Darstellung unterstützt 24 Stunden, 7 Tage, 31 Tage, aktuellen Monat, Monatswerte, Jahreswerte sowie einen freien Zeitraum. Der aktuell dargestellte Verlauf kann direkt als CSV heruntergeladen werden.

Native Kachel und eigenständige Webinhalt-Seiten werden über denselben zentralen HTML-Seitenvertrag erzeugt. Die native Kachel übernimmt automatisch die Symcon-Darstellung. Für IPSView stehen im eigenen Konfigurationsbereich der IPSView-Standardstil, ein benutzerdefinierter Stil sowie helle und dunkle Vorgaben einschließlich Transparenz, Typografie, Rahmen und Effekten zur Verfügung.

### 7. PHP-Befehlsreferenz

`boolean OPENLMNBST_Initialize(integer $InstanzID);`  
Lädt Stations- und Komponentenmetadaten neu.

`boolean OPENLMNBST_UpdateValues(integer $InstanzID);`  
Aktualisiert die aktuellen Messwerte sofort.

`boolean OPENLMNBST_UpdateDataStatus(integer $InstanzID);`  
Bewertet Aktualität, Vollständigkeit und Warnzustände ohne neuen Messwertabruf.

`string OPENLMNBST_SendTestWarning(integer $InstanzID);`  
Sendet eine Testbenachrichtigung.

`boolean OPENLMNBST_UpdateHistory(integer $InstanzID);`  
Aktualisiert den aktuell gewählten historischen Verlauf.

`string OPENLMNBST_DeleteMeasurementVariable(integer $InstanzID, string $Core);`  
Löscht gezielt eine abgewählte Messwertvariable.
