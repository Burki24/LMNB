# LMNB Api

Zentrale REST-Schnittstelle zwischen den untergeordneten LMNB-Modulen und der öffentlichen API des Berliner Luftgütemessnetzes.

### Inhaltsverzeichnis

1. [Funktionsumfang](#1-funktionsumfang)
2. [Voraussetzungen](#2-voraussetzungen)
3. [Software-Installation](#3-software-installation)
4. [Einrichten der Instanz](#4-einrichten-der-instanz)
5. [Datenfluss](#5-datenfluss)
6. [PHP-Befehlsreferenz](#6-php-befehlsreferenz)

### 1. Funktionsumfang

- Zentraler HTTPS-Zugriff auf `https://luftdaten.berlin.de/api`
- Synchrone Verarbeitung der Anfragen von Konfigurator, Station und Übersicht
- Prüfung der Befehle, Codes und Abfrageparameter
- Auswertung von HTTP- und JSON-Fehlern
- Einheitliches JSON-Antwortformat für alle Kindmodule
- Verbindungstest über das Konfigurationsformular

Unterstützte API-Befehle:

Befehl | API-Endpunkt | Code erforderlich
------ | ------------ | -----------------
`GetAlerts` | `/alerts` | Nein
`GetComponents` | `/components` | Nein
`GetComponentData` | `/components/{code}/data` | Ja
`GetCores` | `/cores` | Nein
`GetCore` | `/cores/{code}` | Ja
`GetCoreData` | `/cores/{code}/data` | Ja
`GetExceeds` | `/exceeds` | Nein
`GetExceedsData` | `/exceeds/data` | Nein
`GetLQI` | `/lqi` | Nein
`GetLQIData` | `/lqis/data` | Nein
`GetStations` | `/stations` | Nein
`GetStation` | `/stations/{code}` | Ja
`GetStationData` | `/stations/{code}/data` | Ja

### 2. Voraussetzungen

- Symcon ab Version 8.1
- Internetzugriff auf `luftdaten.berlin.de`

### 3. Software-Installation

Die Library kann über die Modulverwaltung mit folgender URL eingebunden werden:

```text
https://github.com/Burki24/IPS_LMNB
```

Für die Entwicklung wird der Branch `dev` verwendet.

### 4. Einrichten der Instanz

Die Instanz `LMNB Api` wird als übergeordnete Instanz der LMNB-Kindmodule verwendet.

Eigenschaft | Beschreibung | Standard
----------- | ------------ | --------
Timeout | Maximale Dauer einer API-Anfrage | 15 Sekunden

Über **API-Verbindung testen** wird der Endpunkt `/stations` abgerufen und die Anzahl der empfangenen Stationen ausgegeben.

### 5. Datenfluss

Ein Kindmodul sendet eine synchrone Anfrage mit der DataID:

```text
{A3E591AB-BA98-EC5E-5698-65B05B4787C0}
```

Beispiel für die Stationsliste:

```php
$request = [
    'DataID'    => '{A3E591AB-BA98-EC5E-5698-65B05B4787C0}',
    'Command'   => 'GetStations',
    'Parameters'=> []
];

$response = $this->SendDataToParent(json_encode($request, JSON_THROW_ON_ERROR));
```

Beispiel für Messdaten einer Station:

```php
$request = [
    'DataID'     => '{A3E591AB-BA98-EC5E-5698-65B05B4787C0}',
    'Command'    => 'GetStationData',
    'Code'       => 'mc124',
    'Parameters' => [
        'period' => '1h'
    ]
];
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

### 6. PHP-Befehlsreferenz

```php
string LMNBSP_TestConnection(int $InstanzID);
```

Prüft die Erreichbarkeit der API und gibt das Ergebnis als Text zurück.
