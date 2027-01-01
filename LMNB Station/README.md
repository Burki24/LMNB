# LMNB Station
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
- Verbundene Instanz 'LMNB API'
- Gültiger Stationscode des Berliner Luftgütemessnetzes

### 3. Software-Installation

* Über den Module Store die Library 'LMNB' installieren, sofern dort verfügbar.
* Alternativ über die Modulverwaltung folgende URL hinzufügen:

`https://github.com/Burki24/LMNB`

### 4. Einrichten der Instanzen in Symcon

Die Anlage erfolgt vorzugsweise über 'LMNB Konfigurator'. Alternativ kann 'LMNB Station' unter 'Instanz hinzufügen' mithilfe des Schnellfilters gefunden und manuell mit LMNB API verbunden werden.
- Weitere Informationen zum Hinzufügen von Instanzen in der [Dokumentation der Instanzen](https://www.symcon.de/service/dokumentation/konzepte/instanzen/#Instanz_hinzufügen)

__Konfigurationsseite__:

Name | Beschreibung
---- | ------------
Stationscode | API-Code der Messstation
Aktualisierungsintervall | Abrufintervall der aktuellen Messwerte in Minuten
Messwert-Aktualität | Altersgrenze, ab der Messwerte als verzögert gelten
Messkomponenten | Auswahl der aktuellen Messwerte
IPSView-Designer | Optionale getrennte IPSView-Ausgabe sowie gemeinsame Stilquelle, Farben, Transparenz, Typografie, Rahmen und Effekte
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
Stationsinformationskarte | String | Native, an das Symcon-Farbschema angepasste HTML-Informationen zur Station
IPSView-Stationsinformationen | String | Optionale Stationsinformationsseite mit IPSView-Stil
Measurement_* | Float | Ausgewählte Schadstoffmesswerte
Historische Messwertverläufe | String | Native, an das Symcon-Farbschema angepasste historische HTML-Darstellung
IPSView – Historische Messwertverläufe | String | Optionale historische HTML-Darstellung mit IPSView-Stil
Letzte Verlaufsaktualisierung | Integer | Zeitpunkt der letzten erfolgreichen Verlaufsaktualisierung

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

Die Verlaufskurve erhält den Akzent. Der letzte Messpunkt verwendet die Ereignisfarbe, der CSV-Rahmen die Aufgabenfarbe und die Statistik die Farbe für Alle. Aktuelle, verspätete und fehlende Werte sowie Fehler und archivierte Stationen behalten ihre jeweilige Statusbedeutung.

Bei vollständigem Design verwendet der gewählte Zeitraum in Symcon eine aufgehellte Akzentfläche, in IPSView die volle Akzentfarbe. **Textkontrast der Auswahl automatisch korrigieren** passt auch die Schrift auf der Schaltfläche für den freien Zeitraum an. Die Option ist zunächst aus. Bei einem Kontrast unter 4,5 zu 1 wählt sie Schwarz oder Weiß.

Bisherige Verknüpfungen für die vier Statusfarben funktionieren weiter. Dabei behalten eigene Farbabweichungen Vorrang. Die automatische Übernahme sperrt nur die von der Zentrale gelieferten Felder. Bei fehlenden Werten oder einem Ausfall gelten wieder die lokalen Einstellungen. Messwerte und Grenzwerte bleiben unverändert.

Die Kachel zeigt die Messwerthistorie. Die Symcon-Farben gelten auch für die WebContent-Variablen mit Stationsdaten und Verlauf. Die IPSView-Ausgaben verwenden ihren eigenen Stil.

Unter **Kachel-Designer → Farben** gelten standardmäßig die Symcon-Farben.
Im **IPSView-Designer** findest du **Ausgabe und Verbindung** sowie
**Stil, Farben und Schrift**. Die **Farbzuordnung** erläutert die Farben der
jeweiligen Ausgabe. Messwerte und Warnschwellen bleiben unabhängig davon.

Die Stationsinstanz stellt eine interaktive HTML-SDK-Kachel für historische Messwertverläufe bereit. Die vorhandenen Webinhalt-Variablen „Stationsinformationskarte“ und „Historische Messwertverläufe“ sind ebenfalls für die native Symcon-Visualisierung vorgesehen und übernehmen standardmäßig deren Hell-/Dunkel- und Farbschema. Die optionalen IPSView-Ausgaben ordnen View- und Seitenhintergrund, Primär-, Aktiv-, Inaktiv-, Label-, Sekundär- und Faint-Schrift sowie neutrale Icons verbindlich den zentralen Rollen zu.

Bei aktivierter Option „IPSView-HTML-Ausgabe bereitstellen“ werden zusätzlich die getrennten Variablen „IPSView-Stationsinformationen“ und „IPSView – Historische Messwertverläufe“ angelegt. Nur diese Ausgaben verwenden den konfigurierten IPSView-Standardstil, einen benutzerdefinierten Stil oder die hellen beziehungsweise dunklen Vorgaben. Beim Deaktivieren werden ausschließlich die zusätzlichen IPSView-Variablen entfernt; die nativen Symcon-Ausgaben bleiben erhalten.

Die historische Darstellung unterstützt 24 Stunden, 7 Tage, 31 Tage, aktuellen Monat, Monatswerte, Jahreswerte sowie einen freien Zeitraum. Der aktuell dargestellte Verlauf kann direkt als CSV heruntergeladen werden. Native und IPSView-Ausgabe verwenden dieselben bereits geladenen Messdaten und lösen keine zusätzlichen API-Abfragen aus.

Die Stationsinformationen und historischen Verläufe zeigen den vollständigen BLUME-Quellenvermerk mit Abrufdatum. Im CSV-Export folgt er als Zusatzspalten auf die Messdaten. Bei Altbeständen ohne gespeichertes Abrufdatum erscheint „Abrufdatum nicht verfügbar“.

### 7. PHP-Befehlsreferenz

`boolean LMNBST_Initialize(integer $InstanzID);`
Lädt Stations- und Komponentenmetadaten neu.

`boolean LMNBST_UpdateValues(integer $InstanzID);`
Aktualisiert die aktuellen Messwerte sofort.

`boolean LMNBST_UpdateDataStatus(integer $InstanzID);`
Bewertet Aktualität, Vollständigkeit und Warnzustände ohne neuen Messwertabruf.

`string LMNBST_SendTestWarning(integer $InstanzID);`
Sendet eine Testbenachrichtigung.

`boolean LMNBST_UpdateHistory(integer $InstanzID);`
Aktualisiert den aktuell gewählten historischen Verlauf.

`string LMNBST_DeleteMeasurementVariable(integer $InstanzID, string $Core);`
Löscht gezielt eine abgewählte Messwertvariable.

## Debug-Ausgaben

Der native Symcon-Debug zeigt deutsche Meldungen mit Funktion, Zeile, Vorgang
und Ergebnis sowie Aktionen und Schnittstellenübergaben. Private Inhalte und
Zugangsdaten bleiben geschützt. Details und Abnahme: [Debug-Aufbau](../docs/DEBUG_OUTPUT.md).
