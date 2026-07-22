# LMNB Station

Das Stationsmodul bildet eine einzelne Messstation des Berliner Luftgütemessnetzes ab und ruft deren aktuelle Stundenwerte über die verbundene Instanz **LMNB Api** ab.

Die Instanz wird normalerweise über den **LMNB Konfigurator** angelegt.

## Funktionsumfang

- Laden der Stationsmetadaten und verfügbaren Messkomponenten
- Auswahl der anzulegenden und zu aktualisierenden Messwertvariablen
- Übernahme des jeweils jüngsten gültigen Stundenwerts
- Konfigurierbares Aktualisierungsintervall
- Manueller Messwertabruf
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
| `UpdateInterval` | Abrufintervall in Minuten; `0` deaktiviert den Timer | `15` |
| `Components` | Gespeicherte Auswahl der anzulegenden und zu aktualisierenden Messkomponenten | alle verfügbaren Komponenten |

Das dynamische Formular zeigt die Stationsinformationen und die an der Station verfügbaren öffentlichen Stundenwerte. Technische interne Komponenten werden ausgefiltert. Wird eine Komponente abgewählt, bleibt ihre bereits vorhandene Variable erhalten und wird nicht mehr aktualisiert.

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
| `LastSuccessfulUpdate` | Zeitpunkt des letzten erfolgreichen API-Abrufs |
| `Measurement_*` | Ausgewählte Messkomponenten, beispielsweise `Measurement_PM10` oder `Measurement_NO2` |

Alle Variablen verwenden native Symcon-Darstellungen. Nicht mehr ausgewählte `Measurement_*`-Variablen werden nicht automatisch gelöscht.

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
bool LMNBST_UpdateValues(int $InstanzID);
string LMNBST_DeleteMeasurementVariable(int $InstanzID, string $Core);
```

`LMNBST_UpdateValues()` aktualisiert die ausgewählten Messwerte sofort. `LMNBST_DeleteMeasurementVariable()` wird über den bestätigungspflichtigen Löschdialog des Konfigurationsformulars aufgerufen und löscht ausschließlich eine abgewählte Messwertvariable.
