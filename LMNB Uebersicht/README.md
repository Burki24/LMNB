# LMNB Übersicht

Die Übersicht fasst den aktuellen Berliner Luftqualitätsindex, veröffentlichte Meldungen sowie die Überschreitungszahlen der Kurzzeit-Ziel- und Grenzwerte zusammen.

## Funktionsumfang

- Ermittlung des höchsten aktuellen LQI im Berliner Messnetz
- Anzeige aller Stationen mit dem höchsten Index
- Ermittlung der bestimmenden Schadstoffkomponenten
- Anzeige des gemeinsamen Messzeitpunkts
- Anzahl ausgewerteter und nicht abschließend bewertbarer Stationen
- Verteilung der Stationen auf die LQI-Stufen 1 bis 6
- Übernahme der aktuell veröffentlichten Meldungen aus der API
- Responsive HTML-Übersicht der Meldungen mit transparentem Hintergrund und automatischer Hell-/Dunkel-Anpassung
- Auswertung der kumulierten Überschreitungszahlen des laufenden Kalenderjahres
- Responsive HTML-Übersicht der Überschreitungszahlen mit Erläuterung, Gruppierung nach Schadstoff/Grenzwert, Schwellenwerten, Einheiten und Fortschrittsanzeige
- Vergleich der Überschreitungszahlen mit der jeweils zulässigen Anzahl
- Zyklische und manuelle Aktualisierung
- Automatische Reaktion auf Verbinden und Trennen des API-Splitters
- Farbige native Symcon-Darstellung des LQI

## Voraussetzungen

- Symcon ab Version 8.1
- Verbundene Instanz **LMNB Api**

## Konfiguration

| Eigenschaft | Beschreibung | Standard |
|---|---|---|
| `UpdateInterval` | Aktualisierungsintervall in Minuten; `0` deaktiviert den Timer | `15` |

Beim Anlegen einer neuen Instanz wird die Verbindung zum API-Splitter nach Abschluss des Verbindungsassistenten automatisch erkannt und die erste Aktualisierung ausgelöst.

## Auswertung

Die Übersicht lädt:

- Stationsmetadaten über `GetStations`
- aktuelle LQI-Daten über `GetLQIData`
- veröffentlichte Meldungen über `GetAlerts`
- Definitionen der Kurzzeit-Ziel- und Grenzwerte über `GetExceeds`
- aktuelle Überschreitungszahlen über `GetExceedsData`

### Luftqualitätsindex

Die Antwort von `/lqis/data` enthält pro Station ein verschachteltes Array mit dem Gesamt-LQI und den Einzelbewertungen der Komponenten. Das Modul übernimmt den expliziten Gesamtwert `component = lqi`. Ein `null`-Wert gilt als nicht bestimmbar.

Die bestimmenden Komponenten sind diejenigen Einzelkomponenten, deren `grade` dem höchsten Gesamt-LQI der jeweiligen Spitzenstation entspricht.

### Meldungen

Die API kann Informations-, Warn- oder Fehlermeldungen mit Titel, Kurztext und HTML-Inhalt liefern. Das Modul wandelt den Inhalt in lesbaren Text um und erhält vorhandene HTTP-Links in Klammern.

Eine leere Meldungsliste ist ein gültiger Zustand und wird als **Keine aktuellen Meldungen** dargestellt.

Zusätzlich erzeugt das Modul eine Webinhalt-Variable mit einer responsiven Kartenansicht. Der Hintergrund bleibt transparent; Farben und Kontraste passen sich über CSS automatisch an helle und dunkle Visualisierungen an.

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
```

`LMNBU_UpdateOverview()` aktualisiert alle Bereiche der Übersicht sofort. `LMNBU_UpdateOverviewMessage()` führt dieselbe Aktualisierung aus und gibt eine lokalisierte Ergebnismeldung für das Konfigurationsformular zurück.
