# LMNB Api
Zentraler API-Splitter zwischen den untergeordneten LMNB-Modulen und der öffentlichen API des Berliner Luftgütemessnetzes.

### Inhaltsverzeichnis

1. [Funktionsumfang](#1-funktionsumfang)
2. [Voraussetzungen](#2-voraussetzungen)
3. [Software-Installation](#3-software-installation)
4. [Einrichten der Instanzen in Symcon](#4-einrichten-der-instanzen-in-symcon)
5. [Statusvariablen und Profile](#5-statusvariablen-und-profile)
6. [Visualisierung](#6-visualisierung)
7. [PHP-Befehlsreferenz](#7-php-befehlsreferenz)

### 1. Funktionsumfang

* Zentraler HTTPS-Zugriff auf die Berliner Luftdaten-API
* Verarbeitung der Anfragen von LMNB Konfigurator, LMNB Station und LMNB Übersicht
* Aufbau und Prüfung der API-Endpunkte und Query-Parameter
* Behandlung von cURL-, HTTP- und JSON-Fehlern
* Einheitliches Antwortformat für alle Kindmodule
* Konfigurierbares Timeout
* Manueller API-Verbindungstest

### 2. Voraussetzungen

- Symcon ab Version 8.1
- Internetzugriff auf `https://luftdaten.berlin.de/api`

### 3. Software-Installation

* Über den Module Store die Library 'Luftmessnetz Berlin LMNB' installieren, sofern dort verfügbar.
* Alternativ über die Modulverwaltung folgende URL hinzufügen:

`https://github.com/Burki24/IPS_LMNB`

### 4. Einrichten der Instanzen in Symcon

Unter 'Instanz hinzufügen' kann das 'LMNB Api'-Modul mithilfe des Schnellfilters gefunden werden. Die Instanz wird normalerweise automatisch über den Verbindungsassistenten eines LMNB-Kindmoduls angelegt.  
- Weitere Informationen zum Hinzufügen von Instanzen in der [Dokumentation der Instanzen](https://www.symcon.de/service/dokumentation/konzepte/instanzen/#Instanz_hinzufügen)

__Konfigurationsseite__:

Name | Beschreibung
---- | ------------
Timeout | Maximale Dauer einer API-Anfrage in Sekunden, Standard 15 Sekunden
API-Verbindung testen | Ruft die Stationsliste ab und prüft die Verbindung zur Berliner Luftdaten-API

### 5. Statusvariablen und Profile

Das Modul legt keine Statusvariablen und keine klassischen Variablenprofile an.

#### Statusvariablen

Name | Typ | Beschreibung
---- | --- | ------------
- | - | Keine Statusvariablen

#### Profile

Name | Typ
---- | ---
- | Keine

### 6. Visualisierung

Das Modul stellt keine eigene Visualisierung bereit.

### 7. PHP-Befehlsreferenz

`string LMNBSP_TestConnection(integer $InstanzID);`  
Prüft die Verbindung zur Berliner Luftdaten-API und liefert eine Rückmeldung.

Beispiel:  
`LMNBSP_TestConnection(12345);`
