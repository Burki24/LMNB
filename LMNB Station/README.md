# LMNB Station

Das Stationsmodul bildet eine einzelne Messstation des Berliner Luftgütemessnetzes ab und ruft deren aktuelle Stundenwerte über die verbundene Instanz **LMNB Api** ab.

Die Instanz wird normalerweise über den **LMNB Konfigurator** angelegt.

## Funktionsumfang

- Laden der Stationsmetadaten und verfügbaren Messkomponenten
- Auswahl der anzulegenden und zu aktualisierenden Messwertvariablen
- Übernahme des jeweils jüngsten gültigen Stundenwerts
- Konfigurierbares Aktualisierungsintervall
- Komponentenbezogene Prüfung auf aktuelle, verzögerte, fehlende oder gestörte Messdaten
- Minütliche Neubewertung des Messwertalters auch bei deaktiviertem Messwertabruf
- Responsive Stationsinformationskarte mit Stammdaten, Aktiv-/Archivstatus, Messkomponenten, Messperioden und aktuellem Datenzustand
- Manueller Messwertabruf
- Optionale historische Messwertverläufe als responsive HTML-Grafiken
- Interaktive HTML-SDK-Kachel und bedienbare Webinhalt-Variable `HistoryHtml` mit direkter Auswahl des dargestellten Zeitraums
- Frei wählbarer Start- und Endzeitpunkt mit Stunden-, Tages-, Monats- oder Jahresaggregation
- CSV-Download des aktuell dargestellten Verlaufs mit Station, Zeitstempel, Schadstoff, Messperiode, Wert und Einheit
- Stunden-, Tages-, Monats- und Jahresverläufe mit eigener Komponentenauswahl
- Abgewählte Messwertvariablen bleiben erhalten und werden nicht mehr aktualisiert
- Einzelnes Löschen erhaltener Variablen nach ausdrücklicher Bestätigung
- Zwischenspeicherung von Stations- und Komponentenmetadaten
- Automatische Reaktion auf Verbinden und Trennen des API-Splitters
- Native Symcon-Darstellungen ohne klassische Variablenprofile

## Voraussetzungen

- Symcon ab Version 8.1
- Verbundene Instanz **LMNB Api**
- Gültiger Stationscode, beispielsweise `mc010` oder `mc124`

## Konfiguration

| Eigenschaft | Beschreibung | Standard |
|---|---|---|
| `StationCode` | API-Code der Messstation | leer |
| `UpdateInterval` | Abrufintervall in Minuten; `0` deaktiviert den Messwertabruf | `15` |
| `StaleAfterMinutes` | Zeitgrenze in Minuten, nach der der letzte Wert einer ausgewählten Komponente als veraltet gilt | `180` |
| `Components` | Gespeicherte Auswahl der anzulegenden und zu aktualisierenden Messkomponenten | alle verfügbaren Komponenten |
| `WarningsEnabled` | Aktiviert die benutzerdefinierten Warnungen und Benachrichtigungen | `false` |
| `WarningVisualizationID` | Kachelvisualisierung, an die Push-Benachrichtigungen gesendet werden | nicht gesetzt |
| `WarningTargetID` | Optionales Objekt, das beim Antippen einer Push-Benachrichtigung geöffnet wird | nicht gesetzt |
| `WarnOnDelayedData` | Warnt bei veralteten Messwerten | `true` |
| `WarnOnMissingData` | Warnt bei teilweise oder vollständig fehlenden Messwerten | `true` |
| `WarnOnApiError` | Warnt bei gestörten API-Abrufen | `true` |
| `NotifyAllClear` | Sendet eine Entwarnung, wenn keine Warnung mehr aktiv ist | `true` |
| `WarningReminderInterval` | Wiederholungsintervall aktiver Warnungen in Minuten; `0` deaktiviert Wiederholungen | `0` |
| `WarningThresholds` | Individuelle Obergrenzen und Hysteresen je Messkomponente | keine |
| `HistoryEnabled` | Aktiviert die historischen Messwertverläufe | `false` |
| `HistoryPreset` | Standardzeitraum und Aggregation des Verlaufs; eine Auswahl in der Kachel wird separat gespeichert | letzte 7 Tage / Stundenwerte |
| `HistoryUpdateInterval` | Aktualisierungsintervall des Verlaufs in Minuten; `0` deaktiviert den Verlaufstimer | `60` |
| `HistoryComponents` | Gespeicherte Komponentenauswahl für die Verlaufsdarstellung | Auswahl der aktuellen Messwerte |

Das dynamische Formular zeigt die Stationsinformationen und die an der Station verfügbaren öffentlichen Stundenwerte. Technische interne Komponenten werden ausgefiltert. Wird eine Komponente abgewählt, bleibt ihre bereits vorhandene Variable erhalten und wird nicht mehr aktualisiert.

## Bereiche des Konfigurationsformulars

- **Messwerte:** Auswahl der aktuellen Stundenwerte und des Abrufintervalls.
- **Visualisierung:** automatische Erkennung über die von Symcon bereitgestellte Schriftfarbe oder feste Auswahl von Hell beziehungsweise Dunkel als Fallback.
- **Messwert-Aktualität und Störungserkennung:** Altersgrenze für verzögerte Daten und Anzeige des daraus gebildeten Datenstatus.
- **Benutzerdefinierte Warnungen:** Push-Ziel, Datenstatuswarnungen, Wiederholungen, Entwarnung sowie Grenzwert und Hysterese je ausgewählter Komponente.
- **Historische Messwertverläufe:** Aktivierung, Standardzeitraum, Aktualisierungsintervall und eigene Komponentenauswahl.
- **Erhaltene Variablen:** Gezieltes Löschen zuvor abgewählter Messwertvariablen nach Bestätigung.

Die Verlaufsauswahl ist sowohl über die **Stationsinstanz selbst** als HTML-SDK-Kachel als auch über die Webinhalt-Variable `HistoryHtml` bedienbar. Beide Darstellungen verwenden dieselbe gespeicherte Zeitraumwahl, dieselben Verlaufsdaten und dieselbe freie Datumswahl. `HistoryHtml` kommuniziert ausschließlich über einen je Instanz registrierten, nicht erratbaren Modul-WebHook mit der Stationsinstanz. Die Variable `StationInfoHtml` kann unabhängig davon als responsive Stationsinformationskarte in die Visualisierung aufgenommen werden.

## Unterstützte Messkomponenten

Abhängig von der jeweiligen Station können unter anderem folgende Werte angelegt werden:

| Code | Messgröße | Typische Einheit |
|---|---|---|
| `pm10` | Feinstaub PM10 | µg/m³ |
| `pm2` | Feinstaub PM2,5 | µg/m³ |
| `no2` | Stickstoffdioxid | µg/m³ |
| `no` | Stickstoffmonoxid | µg/m³ |
| `nox` | Stickoxide | µg/m³ |
| `o3` | Ozon | µg/m³ |
| `co` | Kohlenmonoxid | mg/m³ |
| `so2` | Schwefeldioxid | µg/m³ |
| `chb` | Benzol | µg/m³ |
| `cht` | Toluol | µg/m³ |
| `ebc` | Elementarer Kohlenstoff | µg/m³ |

Einheit, Wertebereich und Nachkommastellen werden bevorzugt aus den Komponentenmetadaten der API übernommen.

## Statusvariablen

| Ident | Beschreibung |
|---|---|
| `StationActive` | Aktivstatus der Messstation |
| `LastMeasurement` | Zeitstempel des jüngsten übernommenen Messwerts |
| `LastSuccessfulUpdate` | Zeitpunkt des letzten vollständig erfolgreichen API-Abrufs |
| `DataStatus` | Zusammenfassender Datenstatus: unbekannt, aktuell, verzögert, teilweise fehlend, keine Messwerte oder API-Abruf gestört |
| `DataCurrent` | `true`, wenn alle ausgewählten Komponenten einen ausreichend jungen Messwert besitzen |
| `MeasurementFault` | `true` bei verzögerten, teilweise oder vollständig fehlenden Messwerten sowie einem gestörten API-Abruf |
| `LastMeasurementAge` | Höchstes Alter der jeweils letzten bekannten Messwerte aller ausgewählten Komponenten in Minuten |
| `MissingComponents` | Namen der ausgewählten Komponenten, für die kein numerischer Wert vorliegt oder deren Abruf fehlgeschlagen ist |
| `WarningActive` | `true`, sobald mindestens ein konfigurierter Warnzustand aktiv ist |
| `ActiveWarningCount` | Anzahl der gleichzeitig aktiven Warnzustände |
| `WarningDetails` | Mehrzeilige Beschreibung aller aktiven Warnzustände |
| `LastWarning` | Zeitpunkt der letzten Warn- oder Wiederholungsbenachrichtigung |
| `StationInfoHtml` | Responsive Stationsinformationskarte mit Stammdaten, Aktiv-/Archivstatus, verfügbaren Komponenten und aktuellem Messwertstatus |
| `Measurement_*` | Ausgewählte Messkomponenten, beispielsweise `Measurement_PM10` oder `Measurement_NO2` |
| `HistoryHtml` | Responsive und interaktiv bedienbare HTML-Darstellung der historischen Messwertverläufe |
| `HistoryLastUpdate` | Zeitpunkt der letzten erfolgreichen Verlaufsaktualisierung |

Alle Variablen verwenden native Symcon-Darstellungen. Nicht mehr ausgewählte `Measurement_*`-Variablen werden nicht automatisch gelöscht.


## Bedienbare Webinhalt-Variable `HistoryHtml`

Die Variable `HistoryHtml` enthält dieselben Zeitraum-Schaltflächen und dieselbe freie Datumswahl wie die HTML-SDK-Kachel der Stationsinstanz. Ein Wechsel in einer der beiden Darstellungen wird in den Instanzattributen gespeichert und beim nächsten automatischen Verlaufsabruf weiterverwendet.

Die Webinhalt-Variable ruft keine frei wählbaren Modulmethoden auf. Sie sendet ausschließlich die beiden freigegebenen Aktionen `SelectHistoryPreset` und `ApplyCustomHistoryRange` als token-geschützten POST an einen individuellen WebHook der Stationsinstanz. Der Transport verwendet keine Browser-Anmeldedaten und ist für den isolierten Ursprung des Symcon-Webinhalt-Frames CORS-kompatibel; eine einfache `text/plain`-Anfrage vermeidet unnötige Preflight-Abfragen. Der Hook-Pfad enthält ein zufälliges Token, akzeptiert nur begrenzte Anfragegrößen, prüft alle Aktions- und Datumswerte erneut serverseitig und begrenzt unmittelbar aufeinanderfolgende Aufrufe.

Für die Visualisierung kann daher wahlweise die Stationsinstanz oder die Variable **Historische Messwertverläufe** eingebunden werden. Die Instanzkachel behält ihren zusätzlichen Abstand zur Symcon-Titelleiste; die Webinhalt-Variable nutzt die gesamte eigene Inhaltsfläche ohne diesen Abstand. Ein `ResizeObserver` bewertet die tatsächlich zugewiesene Kachelbreite und -höhe. Dadurch werden die Schaltflächen bei schmalen Kacheln durch ein Auswahlfeld ersetzt, Kopfbereich und freie Zeitraumwahl gestapelt, Statistikfelder umgebrochen und Diagramme sowie Abstände für niedrige Kacheln verdichtet. Media Queries dienen als Rückfalllösung für ältere Browser.

Über **CSV herunterladen** kann genau der aktuell zwischengespeicherte und dargestellte Verlauf exportiert werden. Der Download läuft über denselben token-geschützten WebHook wie die interaktive Steuerung, verwendet jedoch ausschließlich einen GET-Aufruf mit `download=csv`. Die CSV-Datei ist UTF-8-kodiert, verwendet ein Semikolon als Trennzeichen und eine Dezimalkomma-Darstellung für Zahlen. Sie enthält eine Zeile je Messpunkt und Komponente und führt Stationsname, Stationscode, Messzeitpunkt, Schadstoff, Code, Messperiode, Messwert und Einheit auf.


## Stationsinformationskarte

Die Webinhalt-Variable `StationInfoHtml` fasst die wichtigsten Informationen der Station in einer responsiven Darstellung zusammen. Sie wird bereits während `ApplyChanges()` unabhängig vom Zustand des API-Caches angelegt. Solange Stations- und Komponentenmetadaten noch nicht verfügbar sind, zeigt sie einen Platzhalter. Nach der verzögerten Parent-Initialisierung wird die Karte automatisch aus den zwischengespeicherten Metadaten und den aktuellen Statusvariablen aufgebaut und bei jeder relevanten Aktualisierung nachgeführt.

Die Karte enthält:

- Stationsname, Stationscode, EU-Code, Adresse und Messbeginn
- Stationstyp und – sofern von der API geliefert – geografische Koordinaten
- klare Kennzeichnung als **aktiv** oder **archiviert**
- zusammenfassenden Datenstatus mit letztem Messzeitpunkt, maximalem Messwertalter, letzter erfolgreicher Aktualisierung und fehlenden Komponenten
- alle von der Station gemeldeten öffentlichen Messkomponenten mit Einheit und verfügbaren Messperioden
- Detailstatus der für den regelmäßigen Stundenabruf ausgewählten Komponenten einschließlich aktuellem Wert, Messzeitpunkt und Alter

Technische interne Komponenten werden auch in dieser Darstellung ausgefiltert. Im Modus **Automatisch (Symcon)** bestimmt die Helligkeit der tatsächlich aufgelösten Schriftfarbe `--content-color` das Design: dunkle Schrift steht für eine helle Kachel, helle Schrift für eine dunkle Kachel. Die Schrift- und Akzentfarbe werden von Symcon übernommen; Hintergrund, Karten und weitere Flächen stammen aus der dazu passenden zentralen Helper-Palette. `--card-color` wird nicht unmittelbar als Dokumenthintergrund eingesetzt, weil dieser Wert in isolierten Webinhalt-Frames von der Schriftfarbe abweichen kann. Das Verfahren benötigt keinen Zugriff auf den Elternframe und entspricht der bewährten Erkennung des Moduls `IPS_Kalender`. Fehlt `--content-color`, wird bewusst das helle Design verwendet; über **Visualisierung → Visualisierungsdesign** kann Hell oder Dunkel fest vorgegeben werden. Für die Anzeige wird in der Kachelvisualisierung die Variable **Stationsinformationskarte** (`StationInfoHtml`) eingefügt. Die Stationsinstanz selbst bleibt weiterhin der interaktiven Verlaufskachel vorbehalten.


## Messwert-Aktualität und Störungserkennung

Nach jedem Messwertabruf speichert die Station den Zustand und den letzten bekannten Zeitstempel getrennt für jede ausgewählte Komponente. Dadurch kann beispielsweise ein aktueller PM10-Wert nicht verdecken, dass NO₂ bereits seit mehreren Stunden nicht mehr aktualisiert wurde. Ein numerischer Wert von `0` bleibt dabei ausdrücklich ein gültiger Messwert; `null`, fehlende oder nicht numerische Werte gelten als fehlend.

Der Datenstatus wird nach folgender Priorität gebildet:

1. **API-Abruf gestört** – mindestens eine ausgewählte Komponente konnte nicht erfolgreich abgerufen oder verarbeitet werden.
2. **Keine Messwerte** – keine ausgewählte Komponente liefert einen gültigen numerischen Stundenwert.
3. **Teilweise fehlend** – mindestens eine, aber nicht alle ausgewählten Komponenten liefern keinen gültigen Wert.
4. **Verzögert** – alle Komponenten liefern Werte, mindestens ein jeweils letzter Wert ist aber älter als `StaleAfterMinutes`.
5. **Aktuell** – alle ausgewählten Komponenten besitzen ausreichend junge Werte.

`MeasurementFault` wird bei verzögerten, vollständig oder teilweise fehlenden Messwerten sowie bei Abruffehlern gesetzt. Die frei einstellbare Altersgrenze verhindert, dass die übliche zeitversetzte Veröffentlichung der Stundenwerte vorschnell als Störung bewertet wird. Das maximale Messwertalter wird einmal pro Minute neu berechnet, auch wenn `UpdateInterval` auf `0` steht.

## Benutzerdefinierte Warnungen

Die Warnungsfunktion ist standardmäßig deaktiviert. Nach der Aktivierung können drei Zustände der Messwertüberwachung einzeln ausgewählt werden: verzögerte Daten, fehlende Daten und API-Abruffehler. Zusätzlich kann für jede aktuell ausgewählte Messkomponente eine eigene Obergrenze mit Hysterese hinterlegt werden. Eine Grenzwertwarnung wird aktiv, sobald der Messwert den Grenzwert erreicht oder überschreitet. Sie wird erst aufgehoben, wenn der Wert unter `Grenzwert − Hysterese` fällt.

Warnungen arbeiten zustandsorientiert. Beim erstmaligen Aktivwerden wird genau eine Benachrichtigung ausgelöst. Ein optionales Wiederholungsintervall erinnert an weiterhin bestehende Warnungen; der Wert `0` deaktiviert Wiederholungen. Eine Entwarnung kann gesendet werden, sobald keine Warnung mehr aktiv ist. Wechsel zwischen verschiedenen Fehlerzuständen erzeugen eine neue Warnung, aber keine irreführende Zwischen-Entwarnung.

Push-Benachrichtigungen werden über die ausgewählte Symcon-Kachelvisualisierung versendet. Das optionale Sprungziel legt fest, welches Objekt beim Antippen geöffnet wird. Unabhängig von der Push-Konfiguration werden aktive Warnungen in den Statusvariablen dargestellt und im Symcon-Log protokolliert. Über **Testbenachrichtigung senden** lässt sich die Konfiguration prüfen.

Bei fehlenden oder fehlerhaften Komponentenabrufen bleiben bereits aktive Schadstoffgrenzwertwarnungen erhalten. Erst ein wieder gültiger Messwert unterhalb der Rücksetzschwelle kann eine solche Warnung aufheben; dadurch entsteht bei einem Kommunikationsfehler keine falsche Entwarnung.

## Historische Messwertverläufe

Der Verlauf ist optional und standardmäßig deaktiviert. Nach der Aktivierung erzeugt die Station weiterhin eine Webinhalt-Variable mit einer separaten, responsiven Grafik je ausgewählter Messkomponente. Zusätzlich stellt die Stationsinstanz eine interaktive HTML-SDK-Kachel bereit. In dieser Kachel kann der dargestellte Zeitraum unmittelbar gewechselt werden, ohne die Instanzkonfiguration zu öffnen. Dadurch werden unterschiedliche Einheiten weiterhin nicht auf einer gemeinsamen Achse vermischt.

Verfügbare Voreinstellungen:

- letzte 24 Stunden als Stundenwerte
- letzte 7 Tage als Stundenwerte
- letzte 31 Tage als Tageswerte
- aktueller Monat als Tageswerte
- Monatswerte seit Aufzeichnungsbeginn
- Jahreswerte seit Aufzeichnungsbeginn

In beiden interaktiven Darstellungen stehen Schaltflächen für **24 Stunden**, **7 Tage**, **31 Tage**, **aktueller Monat**, **Monatswerte**, **Jahreswerte** und **Frei** zur Verfügung. Auf schmalen Kacheln wechselt die Bedienung automatisch zu einem Auswahlfeld. Über **Frei** lassen sich Anfangs- und Enddatum, bei Stundenwerten zusätzlich die jeweilige Stunde, sowie die Messperiode **Stundenwerte**, **Tageswerte**, **Monatswerte** oder **Jahreswerte** festlegen. Die API-Anfrage verwendet dafür `timespan=custom` und die Parameter `start[date]`, `start[hour]`, `end[date]` und `end[hour]`.

Aus Leistungsgründen begrenzt das Modul einen einzelnen freien Abruf von Stundenwerten auf 366 Tage. Tages-, Monats- und Jahreswerte können über den gesamten verfügbaren Stationszeitraum abgefragt werden. Während des API-Abrufs wird ein Ladezustand angezeigt. Die zuletzt gewählte Voreinstellung oder der freie Zeitraum wird instanzbezogen gespeichert und bei den folgenden automatischen Verlaufsaktualisierungen beibehalten. Die Eigenschaft `HistoryPreset` definiert weiterhin den Standardzeitraum und setzt die Laufzeitauswahl auf diesen Wert zurück, sobald die Konfiguration geändert und übernommen wird.

Die Variable `HistoryHtml` bleibt für bestehende Visualisierungen erhalten und ist nun ebenfalls vollständig bedienbar. Bei aktivierter Verlaufsfunktion wird sie bereits während `ApplyChanges()` angelegt, auch wenn die Stationsmetadaten zu diesem Zeitpunkt noch nicht geladen wurden. In der Kachelvisualisierung kann daher wahlweise die **Instanz LMNB Station** oder die Variable **Historische Messwertverläufe** verwendet werden; beide greifen auf dieselbe gespeicherte Zeitraumwahl zu.

Die interaktive Instanzkachel berücksichtigt den von Symcon überlagerten Titelbereich mit einem eigenen oberen Abstand. Dadurch beginnen Überschrift und Zeitraumwahl unterhalb der nativen Kachelüberschrift und bleiben vollständig sichtbar sowie bedienbar.
Der Verlauf besitzt einen eigenen Scrollbereich. Mausrad- und Touchbewegungen scrollen zunächst ausschließlich den Inhalt der Kachel. Sobald der obere oder untere Rand erreicht ist und in der jeweiligen Richtung kein weiterer Kachel-Inhalt vorhanden ist, wird die Bewegung wieder an die umgebende Symcon-Seite weitergereicht.

Jede Grafik zeigt den aktuellen, minimalen, mittleren und maximalen Wert sowie den ausgewerteten Zeitraum. Im Automatikmodus wird `--content-color` innerhalb des eigenen HTML-Dokuments aufgelöst und aus der Schrifthelligkeit das Symcon-Design bestimmt: dunkle Schrift aktiviert das helle, helle Schrift das dunkle Design. Schrift und Akzent folgen Symcon, während Hintergrund, Karten, Raster und Eingabeflächen aus einer konsistenten zentralen Hell-/Dunkel-Palette stammen. Dadurch kann ein unpassender `--card-color` des isolierten Frames nicht mehr dunklen Hintergrund mit dunkler Schrift kombinieren. Das Browser- oder Betriebssystemschema wird ausdrücklich nicht ausgewertet; fehlt die Symcon-Schriftfarbe, bleibt das helle Design der sichere Rückfall. Über **Visualisierung → Visualisierungsdesign** kann Hell oder Dunkel fest eingestellt werden. Die SVG-Koordinaten werden unabhängig von der Ländereinstellung des Symcon-Servers mit Dezimalpunkt erzeugt. Sämtliche SVG-Klassen sind mit dem Modulpräfix versehen; zusätzlich werden für Linie, Raster und Achsen explizite Darstellungsattribute verwendet. Dadurch können Styles der Symcon-Visualisierung die Diagramme nicht überlagern. Zur Begrenzung der HTML-Größe wird die dargestellte Kurve bei sehr langen Zeitreihen gleichmäßig auf höchstens 180 Punkte reduziert. Die Kennzahlen werden weiterhin aus allen gültigen API-Werten berechnet.

`ApplyChanges()` und `GetConfigurationForm()` führen keine direkte Parent-Kommunikation aus. Beim Kernelstart sowie nach dem Verbinden oder erneuten Bereitstellen der Datenfluss-Schnittstelle wird die API-Initialisierung zeitversetzt gestartet. Das Modul reagiert dazu auf `IPS_KERNELSTARTED`, `FM_CONNECT` und `IM_CONNECT`. Das Konfigurationsformular verwendet ausschließlich vorhandene Stations- und Komponentenmetadaten aus dem Modulcache und wird nach erfolgreicher Initialisierung automatisch neu geladen. Dadurch entstehen während eines Repository- oder Modulupdates keine Zugriffe auf eine noch nicht verfügbare Schnittstelle.

## Erhaltene Variablen

Abgewählte Messwertvariablen bleiben im Objektbaum bestehen. Dadurch bleiben benutzerdefinierte Einstellungen, Referenzen und gegebenenfalls aufgezeichnete Werte erhalten.

Im Aktionsbereich **Erhaltene Variablen** können diese Variablen einzeln gelöscht werden. Vor jeder Löschung zeigt Symcon eine Ja/Nein-Sicherheitsabfrage an. Ohne ausdrückliche Bestätigung findet keine Löschung statt.

## Aktualisierung

Die API liefert Stundenwerte. Das Modul sucht je ausgewählter Kernkomponente den jüngsten gültigen Datensatz mit `period = 1h`. Das Standardintervall beträgt 15 Minuten.

Ein manueller Abruf ist im Konfigurationsformular über **Messwerte jetzt aktualisieren** oder per PHP möglich.

## Statuscodes

| Code | Bedeutung |
|---|---|
| `102` | Instanz aktiv |
| `104` | Messstation ist inaktiv |
| `200` | Stationscode fehlt oder ist ungültig |
| `201` | LMNB-API-Splitter ist nicht verbunden |
| `202` | API-Kommunikationsfehler |
| `203` | Ungültige API-Antwort |

## Öffentliche Funktionen

```php
bool LMNBST_Initialize(int $InstanzID);
bool LMNBST_UpdateValues(int $InstanzID);
bool LMNBST_UpdateDataStatus(int $InstanzID);
string LMNBST_SendTestWarning(int $InstanzID);
bool LMNBST_UpdateHistory(int $InstanzID);
string LMNBST_DeleteMeasurementVariable(int $InstanzID, string $Core);
```

`LMNBST_Initialize()` lädt Stations- und Komponentenmetadaten neu und richtet die Aktualisierung nach einer verfügbaren Parent-Schnittstelle ein. `LMNBST_UpdateValues()` aktualisiert die ausgewählten aktuellen Messwerte sofort. `LMNBST_UpdateDataStatus()` bewertet Alter und Vollständigkeit der zuletzt bekannten Komponentenwerte ohne einen neuen API-Abruf und wertet dabei die konfigurierten Warnungen aus. `LMNBST_SendTestWarning()` sendet eine Testbenachrichtigung an die ausgewählte Kachelvisualisierung. `LMNBST_UpdateHistory()` lädt den aktuell ausgewählten historischen Verlauf neu; ohne Kachelauswahl entspricht dieser dem konfigurierten Standardzeitraum. `LMNBST_DeleteMeasurementVariable()` wird über den bestätigungspflichtigen Löschdialog des Konfigurationsformulars aufgerufen und löscht ausschließlich eine abgewählte Messwertvariable.

## Weitere Dokumentation

- [Zurück zur Library-Dokumentation](../README.md)
- [LMNB Api](../LMNB%20Api/README.md)
- [LMNB Konfigurator](../LMNB%20Konfigurator/README.md)
- [LMNB Übersicht](../LMNB%20Uebersicht/README.md)

## Interne Visualisierungsstruktur

Die Darstellungen sind vom Modulcode getrennt und liegen unter `visualization/`:

- `visualization/StationVisualization.php` bündelt die PHP-Renderer für Stationsinformation, Verlaufskarten und SVG-Diagramme als Trait.
- `visualization/history-tile.html` bildet die statische HTML-Shell der interaktiven HTML-SDK-Kachel.
- `visualization/history.css` enthält das containerabhängige responsive Layout der Verlaufskachel und der Webinhalt-Variable.
- `visualization/history.js` übernimmt Nachrichtenverarbeitung, Zeitraumwahl, Größenbeobachtung per `ResizeObserver` und gekapseltes Scrollverhalten.
- `visualization/station-info.css` enthält ausschließlich das stationsspezifische Layout der Stationsinformationskarte.
- `../.shared/visualization/SymconVisualization.php` mit `SymconVisualizationHelper`, `symcon-visualization.js` und `symcon-visualization.css` liefern die gemeinsame repositoryübergreifende Theme-Erkennung, Farbvariablen, Typografie, Flächen, Karten, Formulare, Buttons und Scrollgrundlagen.

Die lokalen Styles verwenden nur noch gemeinsame `--sv-*`-Variablen. Dadurch folgen `HistoryHtml`, die HTML-SDK-Kachel und `StationInfoHtml` derselben Darstellung wie die Webinhalt-Ansichten der LMNB-Übersicht. Der vollständige versteckte Helper-Ordner kann in andere Symcon-Libraries kopiert werden, ohne als Modul erkannt zu werden. `module.php` bleibt für Eigenschaften, Attribute, Timer, API-Abfragen, Datenaufbereitung, Warnlogik und Symcon-Variablen zuständig. Die Auslagerung verändert weder Idents noch die Bedienung der bestehenden Visualisierungen.
