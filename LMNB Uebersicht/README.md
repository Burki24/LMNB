# LMNB Übersicht

Fasst den aktuellen Berliner Luftqualitätsindex (LQI) aller verfügbaren Messstationen zusammen.

### Inhaltsverzeichnis

1. [Funktionsumfang](#1-funktionsumfang)
2. [Voraussetzungen](#2-voraussetzungen)
3. [Software-Installation](#3-software-installation)
4. [Einrichten der Instanz](#4-einrichten-der-instanz)
5. [Statusvariablen und Darstellungen](#5-statusvariablen-und-darstellungen)
6. [PHP-Befehlsreferenz](#6-php-befehlsreferenz)

### 1. Funktionsumfang

- Ermittelt den höchsten aktuellen LQI im Berliner Messnetz.
- Zeigt die Stationen mit dem höchsten Index an.
- Ermittelt, soweit von der API ausgewiesen, die bestimmenden Schadstoffkomponenten.
- Zählt die ausgewerteten und nicht abschließend bewertbaren Stationen.
- Zählt die Stationen je LQI-Stufe von 1 bis 6.
- Aktualisiert die Daten zyklisch über den gemeinsamen LMNB-API-Splitter.

### 2. Voraussetzungen

- Symcon ab Version 8.1
- Eine verbundene Instanz des Moduls `LMNB Api`

### 3. Software-Installation

Die Library über die Modulverwaltung installieren beziehungsweise aktualisieren.

### 4. Einrichten der Instanz

Unter **Instanz hinzufügen** das Modul **LMNB Übersicht** auswählen und mit einer vorhandenen Instanz **LMNB Api** verbinden. Die Übersicht erkennt das Verbinden und Trennen des API-Splitters automatisch.

Name | Beschreibung
--- | ---
Aktualisierungsintervall | Zyklus in Minuten; `0` deaktiviert die automatische Aktualisierung.

### 5. Statusvariablen und Darstellungen

Alle Variablen verwenden native Symcon-Darstellungen und keine klassischen Variablenprofile.

Name | Typ | Beschreibung
--- | --- | ---
Berliner Luftqualitätsindex | Integer | Höchster aktueller LQI; `0` bedeutet nicht bestimmbar.
Station(en) mit höchstem Index | String | Messstationen mit dem höchsten aktuellen LQI.
Bestimmende Komponente(n) | String | Schadstoffe, welche den höchsten LQI bestimmen.
Messzeitpunkt | Integer | Jüngster Zeitstempel der ausgewerteten LQI-Daten.
Ausgewertete Stationen | Integer | Anzahl der Stationen mit einem gültigen LQI von 1 bis 6.
Nicht abschließend bewertbare Stationen | Integer | Anzahl der Stationen mit dem Sonderstatus `U`.
Stationen mit LQI 1 bis 6 | Integer | Anzahl der Stationen je LQI-Stufe.
Letzte erfolgreiche Aktualisierung | Integer | Zeitpunkt des letzten erfolgreichen Abrufs.

### 6. PHP-Befehlsreferenz

```php
bool LMNBU_UpdateOverview(int $InstanzID);
string LMNBU_UpdateOverviewMessage(int $InstanzID);
```

`LMNBU_UpdateOverview()` aktualisiert die Übersicht sofort und liefert bei Erfolg `true` zurück. `LMNBU_UpdateOverviewMessage()` führt dieselbe Aktualisierung aus und liefert eine lokalisierte Ergebnismeldung für das Konfigurationsformular.
