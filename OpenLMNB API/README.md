# OpenLMNB API
Zentraler API-Splitter zwischen den untergeordneten OpenLMNB-Modulen und der öffentlichen API des Berliner Luftgütemessnetzes.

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
* Verarbeitung der Anfragen von OpenLMNB Konfigurator, OpenLMNB Station und OpenLMNB Übersicht
* Aufbau und Prüfung der API-Endpunkte und Query-Parameter
* Behandlung von cURL-, HTTP- und JSON-Fehlern
* Einheitliches Antwortformat für alle Kindmodule
* Konfigurierbares Timeout
* Manueller API-Verbindungstest

### 2. Voraussetzungen

- Symcon ab Version 9.0
- Internetzugriff auf `https://luftdaten.berlin.de/api`

### 3. Software-Installation

* Über den Module Store die Library 'OpenLMNB' installieren, sofern dort verfügbar.
* Alternativ über die Modulverwaltung folgende URL hinzufügen:

`https://github.com/Burki24/OpenLMNB`

### 4. Einrichten der Instanzen in Symcon

Unter 'Instanz hinzufügen' kann das 'OpenLMNB API'-Modul mithilfe des Schnellfilters gefunden werden. Die Instanz wird normalerweise automatisch über den Verbindungsassistenten eines OpenLMNB-Kindmoduls angelegt.  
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

`string OPENLMNBAPI_TestConnection(integer $InstanzID);`  
Prüft die Verbindung zur Berliner Luftdaten-API und liefert eine Rückmeldung.

Beispiel:  
`OPENLMNBAPI_TestConnection(12345);`
