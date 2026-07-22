# LMNB Station

Das Stationsmodul bildet eine Messstation des Berliner Luftgütemessnetzes ab und ruft deren aktuelle Stundenwerte über die verbundene Instanz `LMNB Api` ab.

## Konfiguration

Eigenschaft | Beschreibung
--- | ---
`StationCode` | API-Code der Station, beispielsweise `mc124`
`UpdateInterval` | Abrufintervall in Minuten; `0` deaktiviert den automatischen Abruf
`Components` | Auswahl der verfügbaren Stundenwerte; bei einer neuen Instanz werden zunächst alle unterstützten Komponenten ausgewählt

Die Instanz wird normalerweise über den `LMNB Konfigurator` angelegt. Das dynamische Konfigurationsformular zeigt die Stationsinformationen sowie alle an der Station aktiven, öffentlich nutzbaren Stundenwerte. Beim Verbinden oder Trennen des API-Splitters wird der Modulstatus automatisch aktualisiert.

## Statusvariablen

Variable | Beschreibung
--- | ---
`StationActive` | Aktivstatus der Messstation
`LastMeasurement` | Zeitstempel des jüngsten übernommenen Messwerts
`LastSuccessfulUpdate` | Zeitpunkt des letzten erfolgreichen API-Abrufs
`Measurement_*` | Ausgewählte Messkomponenten, beispielsweise PM10, PM2,5, NO₂ oder Ozon

Alle Variablen verwenden die neuen Symcon-Darstellungen. Klassische Variablenprofile werden nicht angelegt.

## Aktualisierung

Die API liefert Stundenwerte. Das Standardintervall beträgt 15 Minuten. Pro ausgewählter Kernkomponente wird der jüngste gültige Stundenwert aus dem Zeitraum der letzten 24 Stunden übernommen. Ein manueller Abruf ist im Konfigurationsformular über **Messwerte jetzt aktualisieren** möglich.

## Voraussetzungen

- Symcon ab Version 8.1
- verbundene Instanz `LMNB Api`

## Statuscodes

Code | Bedeutung
--- | ---
102 | Instanz aktiv
104 | Messstation ist inaktiv
200 | Stationscode fehlt oder ist ungültig
201 | LMNB-API-Splitter ist nicht verbunden
202 | API-Kommunikationsfehler
203 | Ungültige API-Antwort
