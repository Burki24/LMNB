# LMNB Api

Zentrale REST-Schnittstelle zwischen den untergeordneten LMNB-Modulen und der öffentlichen API des Berliner Luftgütemessnetzes.

## Funktionsumfang

- Zentraler HTTPS-Zugriff auf `https://luftdaten.berlin.de/api`
- Synchrone Verarbeitung der Anfragen von Konfigurator, Station und Übersicht
- Aufbau und Prüfung der API-Endpunkte und Query-Parameter
- Behandlung von cURL-, HTTP- und JSON-Fehlern
- Einheitliches Antwortformat für alle Kindmodule
- Konfigurierbares Timeout
- Manueller API-Verbindungstest

## Voraussetzungen

- Symcon ab Version 8.1
- Internetzugriff auf `luftdaten.berlin.de`

## Konfiguration

| Eigenschaft | Beschreibung | Standard |
|---|---|---|
| `Timeout` | Maximale Dauer einer API-Anfrage in Sekunden | `15` |

Über **API-Verbindung testen** wird `/stations` abgerufen. Die Rückmeldung enthält bei Erfolg die Anzahl der geladenen Stationen.

## Unterstützte Befehle

| Befehl | API-Endpunkt | Code erforderlich |
|---|---|---|
| `GetAlerts` | `/alerts` | Nein |
| `GetComponents` | `/components` | Nein |
| `GetComponentData` | `/components/{code}/data` | Ja |
| `GetCores` | `/cores` | Nein |
| `GetCore` | `/cores/{code}` | Ja |
| `GetCoreData` | `/cores/{code}/data` | Ja |
| `GetExceeds` | `/exceeds` | Nein |
| `GetExceedsData` | `/exceeds/data` | Nein |
| `GetLQI` | `/lqi` | Nein |
| `GetLQIData` | `/lqis/data` | Nein |
| `GetStations` | `/stations` | Nein |
| `GetStation` | `/stations/{code}` | Ja |
| `GetStationData` | `/stations/{code}/data` | Ja |

## Verwendung durch die LMNB-Module

| Modul | Verwendete Befehle |
|---|---|
| **LMNB Konfigurator** | `GetStations` |
| **LMNB Station** | `GetStation`, `GetComponents`, `GetStationData` |
| **LMNB Übersicht** | `GetStations`, `GetLQIData`, `GetAlerts`, `GetExceeds`, `GetExceedsData`, `GetCoreData`, `GetCores`, `GetComponents` |

Der API-Splitter enthält bewusst keine fachliche Auswertung. Auswahl, Zusammenführung, Statusbewertung, Warnlogik und HTML-Darstellungen werden von den jeweiligen Kindmodulen übernommen.

## Datenfluss

Anfragen der Kindmodule verwenden:

```text
{A3E591AB-BA98-EC5E-5698-65B05B4787C0}
```

Beispiel:

```php
$request = [
    'DataID'     => '{A3E591AB-BA98-EC5E-5698-65B05B4787C0}',
    'Command'    => 'GetStationData',
    'Code'       => 'mc124',
    'Parameters' => [
        'period' => '1h'
    ]
];

$response = $this->SendDataToParent(
    json_encode($request, JSON_THROW_ON_ERROR)
);
```

Erfolgreiche Antwort:

```json
{
    "Success": true,
    "StatusCode": 200,
    "Data": [],
    "Command": "GetStations"
}
```

Fehlerantwort:

```json
{
    "Success": false,
    "StatusCode": 0,
    "ErrorCode": "INVALID_REQUEST",
    "Error": "Fehlerbeschreibung",
    "Data": null
}
```

## Statuscodes

| Code | Bedeutung |
|---|---|
| `102` | Instanz aktiv |
| `200` | API-Kommunikationsfehler |

## Öffentliche Funktion

```php
string LMNBSP_TestConnection(int $InstanzID);
```

Prüft die Erreichbarkeit der API und gibt eine lokalisierte Ergebnismeldung zurück.

## Weitere Dokumentation

- [Zurück zur Library-Dokumentation](../README.md)
- [LMNB Konfigurator](../LMNB%20Konfigurator/README.md)
- [LMNB Station](../LMNB%20Station/README.md)
- [LMNB Übersicht](../LMNB%20Uebersicht/README.md)
