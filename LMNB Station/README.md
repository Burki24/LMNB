# LMNB Station

Das Stationsmodul bildet eine Messstation des Berliner Luftgütemessnetzes ab. Die vollständige Messwertverarbeitung wird in den folgenden Entwicklungsschritten ergänzt.

## Aktuelle Konfiguration

Eigenschaft | Beschreibung
--- | ---
`StationCode` | API-Code der Station, beispielsweise `mc124`

Die Instanz wird normalerweise über den `LMNB Konfigurator` angelegt.

## Voraussetzungen

- Symcon ab Version 8.1
- verbundene Instanz `LMNB Api`

## Statuscodes

Code | Bedeutung
--- | ---
102 | Konfiguration gültig
200 | Stationscode fehlt oder ist ungültig

## Statusvariablen und Darstellungen

In diesem Entwicklungsstand werden noch keine Statusvariablen angelegt. Später werden ausschließlich die neuen Symcon-Darstellungen verwendet; klassische Variablenprofile sind nicht vorgesehen.
