# LMNB Konfigurator

Der Konfigurator lädt die öffentlich verfügbaren Messstationen des Berliner Luftgütemessnetzes über die verbundene `LMNB Api`-Instanz und legt daraus `LMNB Station`-Instanzen an.

## Funktionsumfang

- Abruf der Stationsliste über den API-Splitter
- Anzeige von Stationscode, Name, Typ, Status, EU-Code, Adresse, aktiven Komponenten und Messbeginn
- Standardmäßig nur aktive Messstationen; historische Stationen können optional eingeblendet werden
- Bereits angelegte inaktive Stationsinstanzen bleiben sichtbar
- Erkennung bereits angelegter Stationsinstanzen am gleichen API-Splitter
- Anlegen und Löschen von `LMNB Station`-Instanzen
- Übergabe des API-Stationscodes, beispielsweise `mc124`, an die neue Stationsinstanz

## Voraussetzungen

- Symcon ab Version 8.1
- verbundene Instanz `LMNB Api`

## Einrichtung

1. Eine Instanz `LMNB Konfigurator` anlegen.
2. Den kompatiblen Parent `LMNB Api` auswählen beziehungsweise automatisch anlegen lassen.
3. Optional **Inaktive/historische Stationen anzeigen** aktivieren.
4. In der Stationsliste die gewünschten Messstationen auswählen und anlegen.

Die Stationsliste wird beim Öffnen der Konfiguration neu von der Berliner Luftdaten-API geladen. Bereits angelegte Stationen bleiben auch sichtbar, wenn sie inzwischen inaktiv sind.

## Statuscodes

Code | Bedeutung
--- | ---
102 | Instanz aktiv
200 | Kommunikation mit der API fehlgeschlagen
201 | Antwort des API-Splitters ist ungültig
202 | LMNB-API-Splitter ist nicht verbunden

## Statusvariablen und Darstellungen

Der Konfigurator legt keine Statusvariablen an.
