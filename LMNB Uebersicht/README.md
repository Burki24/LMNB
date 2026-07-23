# LMNB Übersicht

Die Übersicht fasst den aktuellen Berliner Luftqualitätsindex, veröffentlichte Meldungen, die Überschreitungszahlen der Kurzzeit-Ziel- und Grenzwerte sowie einen berlinweiten Schadstoffvergleich zusammen. Zusätzlich stellt sie einen Komponenten- und Schadstoffkatalog sowie automatisch erzeugte Tages- und Monatsberichte bereit.

## Funktionsumfang

- Ermittlung des höchsten aktuellen LQI im Berliner Messnetz
- Anzeige aller Stationen mit dem höchsten Index
- Ermittlung der bestimmenden Schadstoffkomponenten
- Anzeige des gemeinsamen Messzeitpunkts
- Anzahl ausgewerteter und nicht abschließend bewertbarer Stationen
- Verteilung der Stationen auf die LQI-Stufen 1 bis 6
- Übernahme der aktuell veröffentlichten Meldungen aus der API
- Responsive HTML-Übersicht der Meldungen mit themegerechtem Hintergrund und gemeinsamer automatischer Hell-/Dunkel-Anpassung
- Auswertung der kumulierten Überschreitungszahlen des laufenden Kalenderjahres
- Responsive HTML-Übersicht der Überschreitungszahlen mit Erläuterung, Gruppierung nach Schadstoff/Grenzwert, Schwellenwerten, Einheiten und Fortschrittsanzeige
- Vergleich der Überschreitungszahlen mit der jeweils zulässigen Anzahl
- Berlinweiter Vergleich der jüngsten Stundenwerte ausgewählter Schadstoffe über alle aktiven Stationen
- Rangliste je Schadstoff mit höchstem Wert, Berliner Mittelwert, niedrigstem Wert und vollständiger Stationsreihenfolge
- Responsiver Komponenten- und Schadstoffkatalog aus `/api/cores` und `/api/components`
- Karten je Kernkomponente mit Beschreibung, Einheit, Messperioden, Status und verfügbaren Messreihen
- Automatischer Tagesbericht für den letzten abgeschlossenen Kalendertag auf Basis der Stundenwerte
- Automatischer Monatsbericht für den vorherigen abgeschlossenen Kalendermonat auf Basis der Tageswerte
- Responsive Berichtskarten mit Zeitraummaximum, Zeitraumdurchschnitt, Minimum, höchstem Stationsmittelwert, am häufigsten höchstbelasteter Station und LQI-Verlauf
- Direkter CSV-Download aus Tages- und Monatsbericht einschließlich Berichtsdaten und historischem LQI-Verlauf
- Manuelle Aktualisierung der Berichte unabhängig vom regulären Übersichtsabruf
- Zyklische und manuelle Aktualisierung
- Verzögerte Initialisierung nach Kernelstart sowie `FM_CONNECT`/`IM_CONNECT`; keine direkte Parent-Kommunikation aus `ApplyChanges()`
- Automatische Reaktion auf Verbinden und Trennen des API-Splitters
- Farbige native Symcon-Darstellung des LQI
- Konfigurierbare LQI- und gestufte Überschreitungswarnungen mit Push-Benachrichtigung, Erinnerungen und Entwarnung

## Voraussetzungen

- Symcon ab Version 8.1
- Verbundene Instanz **LMNB Api**

## Konfiguration

| Eigenschaft | Beschreibung | Standard |
|---|---|---|
| `UpdateInterval` | Aktualisierungsintervall in Minuten; `0` deaktiviert den Timer | `15` |
| `VisualizationTheme` | Gemeinsames Design aller Webinhalt-Darstellungen: automatisch anhand der Symcon-Schriftfarbe oder fest Hell/Dunkel | `0` (automatisch) |
| `ReportsEnabled` | Aktiviert die automatische Erzeugung der Tages- und Monatsberichte | `true` |
| `DailyReportEnabled` | Erzeugt einen Bericht für den letzten abgeschlossenen Kalendertag | `true` |
| `MonthlyReportEnabled` | Erzeugt einen Bericht für den vorherigen abgeschlossenen Kalendermonat | `true` |
| `ReportUpdateHour` | Früheste volle Stunde, ab der neue Berichtszeiträume nach einem erfolgreichen Übersichtsabruf erzeugt werden | `6` |
| `ComparePM10`, `ComparePM2`, `CompareNO2`, `CompareO3` | Aufnahme der vier standardmäßig aktivierten Schadstoffe in den berlinweiten Vergleich | `true` |
| `CompareCO`, `CompareNO`, `CompareNOX`, `CompareSO2`, `CompareCHB`, `CompareCHT`, `CompareEBC` | Weitere optional auswählbare Schadstoffe | `false` |
| `WarningsEnabled` | Aktiviert LQI- und Überschreitungswarnungen | `false` |
| `WarningVisualizationID` | Kachelvisualisierung für Push-Benachrichtigungen | `0` |
| `WarningTargetID` | Optionales Sprungziel beim Antippen einer Benachrichtigung | `0` |
| `WarnOnLQI`, `LQIWarningThreshold` | LQI-Warnung und auslösende Stufe von 1 bis 6 | `true`, `4` |
| `LQIOnlyOnDeterioration` | Meldet innerhalb des Warnbereichs nur weitere Verschlechterungen | `true` |
| `WarnOnExceedanceApproach` | Aktiviert die Annäherungswarnung für Jahreskontingente | `true` |
| `ExceedanceWarningPercent` | Erste prozentuale Warnstufe; `0` deaktiviert diese Stufe | `80` |
| `ExceedanceCriticalPercent` | Zweite, höhere prozentuale Warnstufe; `0` deaktiviert diese Stufe | `90` |
| `ExceedanceWarningRemainingCount` | Verbleibende zulässige Fälle, ab denen auf die höhere Annäherungsstufe eskaliert wird; `0` deaktiviert das Kriterium | `3` |
| `WarnOnExceedanceLimitReached` | Warnt bei vollständiger Ausschöpfung | `true` |
| `WarnOnExceedanceLimitExceeded` | Warnt bei Überschreitung der zulässigen Jahresanzahl | `true` |
| `NotifyAllClear` | Sendet eine Entwarnung, wenn keine Warnung mehr aktiv ist | `true` |
| `WarningReminderInterval` | Wiederholungsintervall in Minuten; `0` deaktiviert Erinnerungen | `0` |

Beim Anlegen einer neuen Instanz wird die Verbindung zum API-Splitter nach Abschluss des Verbindungsassistenten automatisch erkannt und die erste Aktualisierung zeitversetzt ausgelöst. Während eines Repository- oder Modulupdates wartet die Übersicht auf `KR_READY` und die aktive Datenfluss-Schnittstelle. Vor `SendDataToParent()` werden zusätzlich Parent-Verbindung, Instanzstatus und die Modul-GUID von **LMNB Api** geprüft.

## Bereiche des Konfigurationsformulars

- **Aktualisierung:** Zyklus für den gemeinsamen Abruf aller Übersichtsbereiche.
- **Visualisierung:** gemeinsame automatische Theme-Erkennung oder feste Auswahl von Hell beziehungsweise Dunkel.
- **Tages- und Monatsberichte:** Aktivierung, Berichtsarten und früheste Erzeugungsstunde.
- **Berlinweiter Schadstoffvergleich:** Auswahl der Schadstoffe, die in Ranglisten und Kennzahlen einbezogen werden.
- **LQI- und Überschreitungswarnungen:** Push-Ziel, LQI-Warnstufe, erste und zweite Ausschöpfungsstufe, Restanzahl, vollständige Ausschöpfung, Überschreitung, Erinnerungen und Entwarnung.
- **Aktionen:** Sofortige Aktualisierung aller Übersichtsdaten, getrennte Aktualisierung der Berichte und Versand einer Testwarnung.

Der Komponenten- und Schadstoffkatalog wird automatisch aus `/api/cores` und `/api/components` erzeugt und benötigt keine gesonderte Aktivierung.

## Webinhalt-Variablen für die Visualisierung

| Ident | Inhalt |
|---|---|
| `AlertHtml` | Aktuell veröffentlichte Berliner Meldungen |
| `ExceedanceHtml` | Jahresstände der Kurzzeit-Ziel- und Grenzwertüberschreitungen |
| `PollutantComparisonHtml` | Berlinweiter Vergleich der ausgewählten Schadstoffe |
| `ComponentCatalogHtml` | Komponenten- und Schadstoffkatalog mit Messperioden und Messreihen |
| `DailyReportHtml` | Bericht für den letzten abgeschlossenen Kalendertag |
| `MonthlyReportHtml` | Bericht für den vorherigen abgeschlossenen Kalendermonat |

Diese Variablen können unabhängig voneinander als Webinhalt in die Symcon-Visualisierung aufgenommen werden.

## Auswertung

Die Übersicht lädt:

- Stationsmetadaten über `GetStations`
- aktuelle LQI-Daten über `GetLQIData`
- veröffentlichte Meldungen über `GetAlerts`
- Definitionen der Kurzzeit-Ziel- und Grenzwerte über `GetExceeds`
- aktuelle Überschreitungszahlen über `GetExceedsData`
- berlinweite Stundenwerte der ausgewählten Schadstoffe über `GetCoreData` mit `period=1h`, `timespan=lastday` und `stationgroup=all`
- Kernkomponenten über `GetCores`
- Messkomponenten und verfügbare Messreihen über `GetComponents`
- historische Stunden- und Tageswerte der für den berlinweiten Vergleich ausgewählten Schadstoffe über `GetCoreData` mit frei definiertem Start- und Endzeitpunkt
- historische LQI-Daten über `GetLQIData` für den LQI-Verlauf der Berichte, sofern der API-Endpunkt für den Zeitraum auswertbare Daten liefert

### Luftqualitätsindex

Die Antwort von `/lqis/data` enthält pro Station ein verschachteltes Array mit dem Gesamt-LQI und den Einzelbewertungen der Komponenten. Das Modul übernimmt den expliziten Gesamtwert `component = lqi`. Ein `null`-Wert gilt als nicht bestimmbar.

Die bestimmenden Komponenten sind diejenigen Einzelkomponenten, deren `grade` dem höchsten Gesamt-LQI der jeweiligen Spitzenstation entspricht.

### Meldungen

Die API kann Informations-, Warn- oder Fehlermeldungen mit Titel, Kurztext und HTML-Inhalt liefern. Das Modul wandelt den Inhalt in lesbaren Text um und erhält vorhandene HTTP-Links in Klammern.

Eine leere Meldungsliste ist ein gültiger Zustand und wird als **Keine aktuellen Meldungen** dargestellt.

Zusätzlich erzeugt das Modul eine Webinhalt-Variable mit einer responsiven Kartenansicht. Die Darstellung verwendet einen eigenen, zum Symcon-Theme passenden Hintergrund; Farben und Kontraste folgen der gemeinsamen automatischen Schriftfarbenerkennung.

### Kurzzeit-Ziel- und Grenzwerte

`/exceeds/data` liefert pro Station und Messreihe die Anzahl der im laufenden Kalenderjahr erfassten Überschreitungen. Das Modul vergleicht diese Anzahl mit `maxCount` aus `/exceeds`.

Dabei werden getrennt ausgewiesen:

- Stationen mit mindestens einer erfassten Überschreitung
- Stations-/Messreihen-Kombinationen mit mindestens einer Überschreitung
- Kombinationen, bei denen die zulässige Überschreitungszahl bereits überschritten wurde
- Detailzeilen im Format `Station – Komponente, Definition: aktuell von zulässig`

Ein Messwert `null` bedeutet, dass für diese Stations-/Messreihen-Kombination kein auswertbarer Wert vorliegt. Ein Wert `0` ist gültig, wird aber nicht als erfasste Überschreitung gezählt.

Die zusätzliche Webinhalt-Variable stellt die Jahreswerte verständlich gruppiert nach Schadstoff, Bewertungszeitraum und Grenz-/Zielwert dar. Die angezeigten Zahlen sind **Zählwerte von Überschreitungen** und keine Konzentrationsmesswerte. Der zugehörige Schwellenwert wird separat mit Einheit ausgegeben, beispielsweise `120 µg/m³`.

Je nach Bewertungszeitraum werden die Zählwerte als Überschreitungsstunden oder Überschreitungstage bezeichnet. Pro Station wird der vollständige Stationsname aus der API angezeigt, beispielsweise `085 Friedrichshagen`. Zusätzlich wird dargestellt, wie viele Fälle bereits erfasst wurden und wie viele bis zur zulässigen Jahresanzahl verbleiben. Innerhalb jeder Schadstoff-/Grenzwertgruppe werden die Stationskarten absteigend nach der Anzahl der Überschreitungen sortiert; bei gleichem Wert folgt die Sortierung nach Stationsname. Station-Grenzwert-Kombinationen mit dem Wert `0` werden in der HTML-Übersicht bewusst ausgeblendet; dadurch erscheinen nur Schadstoffe, für die im laufenden Jahr tatsächlich mindestens eine Überschreitung erfasst wurde.

Der Hintergrund ist transparent und die Darstellung reagiert auf Hell- und Dunkelmodus.

### Berlinweiter Schadstoffvergleich

Für jeden in der Instanzkonfiguration ausgewählten Schadstoff lädt das Modul die Stundenwerte der letzten 24 Stunden über `/cores/{code}/data`. Pro aktiver Messstation wird ausschließlich der jüngste gültige Stundenwert verwendet. Stationen ohne auswertbaren Wert erscheinen für den betreffenden Schadstoff nicht.

Standardmäßig sind PM10, PM2,5, NO₂ und O₃ aktiviert. Zusätzlich können CO, NO, NOₓ, SO₂, Benzol, Toluol und EBC ausgewählt werden. Die dargestellten Schadstoffgruppen entstehen damit aus der Konfiguration und den tatsächlich verfügbaren API-Daten.

Die responsive Webinhalt-Ansicht zeigt je Schadstoff:

- höchsten Messwert einschließlich Station
- Berliner Mittelwert aller einbezogenen Stationen
- niedrigsten Messwert einschließlich Station
- vollständige Rangliste von der höchsten zur niedrigsten Konzentration
- Abweichung jeder Station vom Berliner Mittelwert
- Messzeitpunkt jedes einzelnen Stationswertes
- einen relativen Balken bezogen auf den höchsten Berliner Stationswert

Die Balken dienen ausschließlich dem berlinweiten Vergleich und stellen keine Grenz- oder Zielwerte dar. Da jede Station ihren jeweils jüngsten verfügbaren Stundenwert liefert, können sich die Messzeitpunkte geringfügig unterscheiden.

### Komponenten- und Schadstoffkatalog

Der Katalog führt die Metadaten der beiden API-Ebenen zusammen:

- `/api/cores` liefert Kernkomponenten beziehungsweise Schadstoffdefinitionen und deren Beschreibungen.
- `/api/components` liefert die konkreten Messreihen mit Code, Einheit und Messperiode.

Die responsive Webinhalt-Ansicht trennt die vom Stations- und Vergleichsmodul unterstützten Luftschadstoffe von weiteren durch die API gelieferten Messkomponenten. Jede Karte zeigt – soweit von der API vorhanden – Kerncode, Formel oder Kurzbezeichnung, ausführlichen Namen, Beschreibung, Einheit, Messperioden sowie Aktiv- oder Archivstatus. Die konkreten Messreihencodes können innerhalb der Karte aufgeklappt werden.

Fehlen einzelne Metadaten in der API, bleibt die Komponente sichtbar und der fehlende Wert wird entsprechend gekennzeichnet. Dadurch ist der Katalog auch gegenüber neuen oder bislang unbekannten Komponenten robust.

### Tages- und Monatsberichte

Die Berichte beziehen sich bewusst auf **abgeschlossene Zeiträume**, damit sich die Kennzahlen nach der Erzeugung nicht mehr verändern:

- Der Tagesbericht umfasst den vollständigen Vortag von 00:00 bis 23:59 Uhr und verwendet Stundenwerte (`period=1h`).
- Der Monatsbericht umfasst den vollständigen vorherigen Kalendermonat und verwendet Tageswerte (`period=24h`).

Für die Schadstoffauswahl werden dieselben Einstellungen verwendet wie beim berlinweiten Schadstoffvergleich. Dadurch müssen die gewünschten Komponenten nur an einer Stelle gepflegt werden. Pro Schadstoff enthält der Bericht:

- Zeitraummaximum mit Station und Messzeitpunkt
- Mittelwert aller auswertbaren Stations-/Zeitwerte
- Zeitraumminimum
- höchsten Stationsmittelwert und die zugehörige Station beziehungsweise Stationen
- Anzahl einbezogener Stationen und Messwerte

Die übergreifende Kennzahl **Am häufigsten höchstbelastete Station** zählt, bei wie vielen ausgewählten Schadstoffen eine Station den höchsten Stationsmittelwert aufweist. Konzentrationen unterschiedlicher Einheiten werden dabei nicht mathematisch miteinander verrechnet.

Der LQI-Verlauf zeigt je Stunde im Tagesbericht beziehungsweise je Tag im Monatsbericht den höchsten auswertbaren Berliner LQI. Kann die API für den angefragten historischen Zeitraum keine LQI-Daten liefern, bleibt der Schadstoffbericht dennoch verfügbar und der LQI-Bereich weist transparent auf die fehlenden Verlaufsdaten hin.

Nach jeder erfolgreichen Aktualisierung der Übersicht prüft das Modul ab der konfigurierten vollen Stunde, ob ein neuer abgeschlossener Tages- oder Monatszeitraum vorliegt. Fehlt ein Berichtscache oder wurde er durch eine Konfigurations-, Theme- oder Exportänderung invalidiert, wird er bereits bei der nächsten erfolgreichen Übersichtaktualisierung neu erzeugt, auch wenn die reguläre Erzeugungsstunde noch nicht erreicht ist. Bereits erzeugte Zeiträume werden anhand interner Schlüssel nicht erneut abgerufen. Die Aktion **Tages- und Monatsberichte jetzt aktualisieren** erzwingt einen sofortigen Neuabruf der aktivierten Berichte.

Die Berichte werden als eigenständige responsive Webinhalt-Variablen ausgegeben. Die Cache-Signatur enthält neben Berichtseinstellungen und Schadstoffauswahl auch die Theme-Auswahl, `SymconVisualizationHelper::VERSION` und die Exportversion. Nach einer Änderung des gemeinsamen Helpers oder der Exportstruktur werden vorhandene Berichte dadurch beim nächsten erfolgreichen Übersichtsabruf automatisch neu erzeugt.

Jeder erzeugte Tages- und Monatsbericht bietet **CSV herunterladen**. Exportiert werden die Berichtsmetadaten, die Kennzahlen aller ausgewerteten Schadstoffe, nicht verfügbare Komponenten sowie der historische LQI-Verlauf. Die Berichtsdaten werden zusammen mit dem HTML-Bericht als Instanzattribut zwischengespeichert, sodass der Download exakt den aktuell dargestellten Bericht exportiert und keinen zusätzlichen API-Abruf auslöst. Der individuelle WebHook-Pfad enthält ein zufälliges Token. Die CSV-Datei wird in UTF-8 mit BOM, Semikolon als Trennzeichen und Dezimalkomma ausgegeben.

## LQI- und Überschreitungswarnungen

Die Übersicht bewertet Warnungen ausschließlich nach einem erfolgreichen Gesamtabruf. Vorübergehende Kommunikationsfehler löschen dadurch keine bestehenden Warnzustände.

Die LQI-Warnung wird aktiv, sobald der höchste Berliner LQI die konfigurierte Stufe erreicht. Beim ersten Erreichen und bei einer weiteren Verschlechterung wird einmalig benachrichtigt. Ist `LQIOnlyOnDeterioration` deaktiviert, werden auch Verbesserungen innerhalb des weiterhin aktiven Warnbereichs gemeldet. Unterhalb der Warnstufe wird der Zustand aufgehoben.

Für jede Stations-/Messreihen-Kombination mit einer von der API gelieferten zulässigen Jahresanzahl wird der aktuelle Ausschöpfungsgrad berechnet. Die Überschreitungswarnung besitzt vier aufeinander aufbauende Stufen:

1. **Annäherung:** erste prozentuale Grenze, standardmäßig 80 Prozent
2. **Kritische Annäherung:** zweite prozentuale Grenze, standardmäßig 90 Prozent, oder nur noch die konfigurierte Restanzahl, standardmäßig drei Fälle
3. **Vollständig ausgeschöpft:** die zulässige Jahresanzahl ist erreicht
4. **Überschritten:** die zulässige Jahresanzahl wurde überschritten

Die Prozent- und Restanzahlkriterien können jeweils mit `0` deaktiviert werden. Beim Wechsel in eine höhere Stufe wird erneut benachrichtigt. Eine sinkende Zählung erzeugt keine neue Meldung; aufgehoben wird ein Warnzustand erst, wenn kein aktives Kriterium mehr erfüllt ist. Unveränderte Zustände werden nur wiederholt, wenn ein Erinnerungsintervall größer als `0` eingestellt ist.

Auch ohne ausgewählte Kachelvisualisierung werden Warnungen in den Statusvariablen und im Symcon-Log dokumentiert.

## LQI-Stufen

| Wert | Bewertung |
|---|---|
| `0` | Nicht bestimmbar |
| `1` | Sehr gut |
| `2` | Gut |
| `3` | Befriedigend |
| `4` | Ausreichend |
| `5` | Mangelhaft |
| `6` | Ungenügend |

## Statusvariablen

| Ident | Typ | Beschreibung |
|---|---|---|
| `AirQualityIndex` | Integer | Höchster aktueller Berliner LQI |
| `WorstStations` | String | Stationen mit dem höchsten aktuellen Index |
| `DeterminingComponents` | String | Bestimmende Schadstoffkomponenten |
| `LastMeasurement` | Integer | Jüngster Zeitstempel der ausgewerteten LQI-Daten |
| `EvaluatedStations` | Integer | Anzahl der Stationen mit gültigem LQI |
| `IndeterminateStations` | Integer | Anzahl nicht abschließend bewertbarer Stationen |
| `StationsLQI1` bis `StationsLQI6` | Integer | Anzahl der Stationen je LQI-Stufe |
| `LastSuccessfulUpdate` | Integer | Zeitpunkt des letzten erfolgreichen Gesamtabrufs |
| `AlertCount` | Integer | Anzahl aktuell veröffentlichter Meldungen |
| `AlertDetails` | String | Aufbereitete Meldungstexte |
| `AlertHtml` | String | Responsive HTML-Übersicht der Meldungen mit Webinhalt-Darstellung |
| `ExceedanceStations` | Integer | Anzahl Stationen mit mindestens einer erfassten Überschreitung |
| `ExceedanceSeries` | Integer | Anzahl Stations-/Messreihen-Kombinationen mit Überschreitungen |
| `ExceededAllowedCounts` | Integer | Anzahl Kombinationen oberhalb der zulässigen Überschreitungszahl |
| `ExceedanceDetails` | String | Alle Kombinationen mit mindestens einer Überschreitung |
| `ExceededAllowedCountDetails` | String | Kombinationen oberhalb der zulässigen Überschreitungszahl |
| `ExceedanceHtml` | String | Responsive HTML-Übersicht der Überschreitungszahlen mit Webinhalt-Darstellung |
| `ExceedanceDataTime` | Integer | Zeitstempel des jüngsten Überschreitungsdatensatzes |
| `PollutantComparisonHtml` | String | Responsive Ranglistenansicht des berlinweiten Schadstoffvergleichs |
| `PollutantComparisonDataTime` | Integer | Jüngster Zeitstempel der verwendeten Vergleichsdaten |
| `ComponentCatalogHtml` | String | Responsiver Komponenten- und Schadstoffkatalog |
| `ComponentCatalogDataTime` | Integer | Zeitpunkt der letzten erfolgreichen Katalogaufbereitung |
| `DailyReportHtml` | String | Responsiver Tagesbericht als Webinhalt |
| `DailyReportPeriodStart` | Integer | Beginn des im Tagesbericht ausgewerteten Kalendertags |
| `DailyReportGeneratedAt` | Integer | Zeitpunkt der letzten erfolgreichen Erzeugung des Tagesberichts |
| `MonthlyReportHtml` | String | Responsiver Monatsbericht als Webinhalt |
| `MonthlyReportPeriodStart` | Integer | Beginn des im Monatsbericht ausgewerteten Kalendermonats |
| `MonthlyReportGeneratedAt` | Integer | Zeitpunkt der letzten erfolgreichen Erzeugung des Monatsberichts |
| `WarningActive` | Boolean | Mindestens eine LQI- oder Überschreitungswarnung ist aktiv |
| `ActiveWarningCount` | Integer | Anzahl aktiver Warnzustände |
| `WarningDetails` | String | Details aller aktiven Warnzustände |
| `LastWarning` | Integer | Zeitpunkt der letzten versendeten Warn- oder Erinnerungsmeldung |

## Statuscodes

| Code | Bedeutung |
|---|---|
| `102` | Instanz aktiv |
| `200` | LMNB-API-Splitter ist nicht verbunden |
| `201` | API-Kommunikationsfehler |
| `202` | Ungültige API-Antwort |
| `203` | Keine aktuellen LQI-Daten verfügbar |

## Öffentliche Funktionen

```php
bool LMNBU_UpdateOverview(int $InstanzID);
string LMNBU_UpdateOverviewMessage(int $InstanzID);
bool LMNBU_UpdateReports(int $InstanzID);
string LMNBU_UpdateReportsMessage(int $InstanzID);
string LMNBU_SendTestWarning(int $InstanzID);
```

`LMNBU_UpdateOverview()` aktualisiert alle Bereiche der Übersicht sofort. `LMNBU_UpdateOverviewMessage()` führt dieselbe Aktualisierung aus und gibt eine lokalisierte Ergebnismeldung für das Konfigurationsformular zurück. `LMNBU_UpdateReports()` erzeugt die aktivierten Tages- und Monatsberichte unabhängig von deren internem Aktualitätsschlüssel neu; `LMNBU_UpdateReportsMessage()` ergänzt die lokalisierte Rückmeldung für das Konfigurationsformular.

`LMNBU_SendTestWarning()` prüft die ausgewählte Kachelvisualisierung und sendet eine Testbenachrichtigung.

## Weitere Dokumentation

- [Zurück zur Library-Dokumentation](../README.md)
- [LMNB Api](../LMNB%20Api/README.md)
- [LMNB Station](../LMNB%20Station/README.md)

## Moduldeskriptor

Der Modulordner enthält ausschließlich die Dateien der LMNB-Übersicht, darunter eine eigene `module.json` mit eindeutiger Modul-GUID und direktem Verweis auf diese Dokumentation. Die automatische Repository-Prüfung erkennt fehlende Moduldateien sowie versehentlich in diesen Ordner kopierte Dateien oder Verzeichnisse der Repository-Wurzel.

## Interne Visualisierungsstruktur

Die HTML-Ausgabe der Meldungs-, Überschreitungs-, Schadstoffvergleichs-, Katalog- sowie Tages- und Monatsberichtsansichten liegt unter `visualization/`:

- `visualization/OverviewVisualization.php` enthält die fachlichen Renderer als Trait.
- `visualization/web-content.css` enthält nur noch das übersichtsspezifische responsive Layout und baut auf den zentralen `--sv-*`-Variablen auf.
- `../.shared/visualization/SymconVisualization.php` mit `SymconVisualizationHelper`, `symcon-visualization.js` und `symcon-visualization.css` werden von jeder Webinhalt-Variable eingebunden und liefern Theme-Erkennung, Dokumenthintergrund, Typografie, Flächen, Karten, Raster und semantische Statusfarben. `--content-color` bestimmt das Theme und die Schrift, `--accent-color` die Hervorhebung. Der Helper verwendet eine eigene zusammenpassende Flächenpalette und übernimmt `--card-color` nicht ungeprüft als Dokumenthintergrund.

Damit verwenden Meldungen, Überschreitungen, Schadstoffvergleich, Katalog sowie Tages- und Monatsberichte dieselbe Darstellungsbasis wie die LMNB-Station. Der Helper ist repositoryunabhängig und kann vollständig in andere Symcon-Libraries übernommen werden. `SymconVisualizationHelper::VERSION` ermöglicht eine gezielte Invalidierung zwischengespeicherter vollständiger HTML-Dokumente. Die API-Auswertung, Zusammenfassungen, Statusvariablen, Warnungen und Timer verbleiben in `module.php`. Variablen-Idents bleiben unverändert; ergänzt wurde lediglich die gemeinsame Theme-Auswahl.
