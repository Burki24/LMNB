# LMNB Übersicht

Die Übersicht fasst den aktuellen Berliner Luftqualitätsindex aller von der API gelieferten Messstationen zusammen.

## Funktionsumfang

- Ermittlung des höchsten aktuellen LQI im Berliner Messnetz
- Anzeige aller Stationen mit dem höchsten Index
- Ermittlung der bestimmenden Schadstoffkomponenten
- Anzeige des gemeinsamen Messzeitpunkts
- Anzahl ausgewerteter und nicht abschließend bewertbarer Stationen
- Verteilung der Stationen auf die LQI-Stufen 1 bis 6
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

- die Stationsmetadaten über `GetStations`
- die aktuellen LQI-Daten über `GetLQIData`

Die Antwort von `/lqis/data` enthält pro Station ein verschachteltes Array mit dem Gesamt-LQI und den Einzelbewertungen der Komponenten. Das Modul übernimmt den expliziten Gesamtwert `component = lqi`. Ein `null`-Wert gilt als nicht bestimmbar.

Die bestimmenden Komponenten sind diejenigen Einzelkomponenten, deren `grade` dem höchsten Gesamt-LQI der jeweiligen Spitzenstation entspricht.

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
| `LastSuccessfulUpdate` | Integer | Zeitpunkt des letzten erfolgreichen Abrufs |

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

`LMNBU_UpdateOverview()` aktualisiert die Übersicht sofort. `LMNBU_UpdateOverviewMessage()` führt dieselbe Aktualisierung aus und gibt eine lokalisierte Ergebnismeldung für das Konfigurationsformular zurück.
