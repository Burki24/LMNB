# LMNB Konfigurator

Der Konfigurator lädt die öffentlich verfügbaren Messstationen des Berliner Luftgütemessnetzes über die verbundene Instanz **LMNB Api** und legt daraus **LMNB Station**-Instanzen an.

## Funktionsumfang

- Abruf der Stationsliste über den API-Splitter
- Anzeige von Stationscode, Name, Typ, Status, EU-Code, Adresse, aktiven Komponenten und Messbeginn
- Standardmäßig Anzeige nur aktiver Messstationen
- Optionales Einblenden inaktiver und historischer Stationen
- Bereits angelegte inaktive Stationsinstanzen bleiben sichtbar
- Erkennung bereits vorhandener Stationsinstanzen am gleichen API-Splitter
- Anlegen und Löschen von Stationsinstanzen
- Automatische Übergabe des API-Stationscodes an die neue Instanz
- Automatische Reaktion auf Verbinden und Trennen des API-Splitters

## Voraussetzungen

- Symcon ab Version 8.1
- Verbundene Instanz **LMNB Api**

## Einrichtung

1. Eine Instanz **LMNB Konfigurator** anlegen.
2. Im Verbindungsassistenten **LMNB Api** erstellen oder auswählen.
3. Optional **Inaktive/historische Stationen anzeigen** aktivieren.
4. In der Stationsliste die gewünschten Messstationen auswählen und anlegen.

Die Stationsliste wird beim Öffnen des Formulars neu geladen. Bereits angelegte Stationen werden über Stationscode und verbundenen API-Splitter erkannt.

## Zusammenspiel mit den anderen Modulen

Der Konfigurator verwaltet ausschließlich Instanzen vom Typ **LMNB Station**. Die **LMNB Übersicht** wird bei Bedarf separat angelegt und mit derselben **LMNB Api** verbunden. Einstellungen für Messwerte, Aktualitätsprüfung, historische Verläufe und benutzerdefinierte Stationswarnungen werden anschließend in der jeweiligen Stationsinstanz vorgenommen.

## Konfiguration

| Eigenschaft | Beschreibung | Standard |
|---|---|---|
| `ShowInactiveStations` | Zeigt zusätzlich inaktive und historische Messstationen an | `false` |

## Spalten der Stationsliste

| Spalte | Inhalt |
|---|---|
| Station | API-Stationscode, beispielsweise `mc124` |
| Name | Bezeichnung der Messstation |
| Typ | Hintergrund, Stadtrand oder Verkehr |
| Status | Aktiv oder inaktiv |
| EU-Code | Europäischer Stationscode |
| Adresse | Standort der Messstation |
| Komponenten | Anzahl aktuell aktiver Messkomponenten |
| Messbeginn | Beginn der Messreihe |

## Statuscodes

| Code | Bedeutung |
|---|---|
| `102` | Instanz aktiv |
| `200` | Kommunikation mit der API fehlgeschlagen |
| `201` | Antwort des API-Splitters ist ungültig |
| `202` | LMNB-API-Splitter ist nicht verbunden |

## Statusvariablen

Der Konfigurator legt keine Statusvariablen an.

## Weitere Dokumentation

- [Zurück zur Library-Dokumentation](../README.md)
- [LMNB Api](../LMNB%20Api/README.md)
- [LMNB Station](../LMNB%20Station/README.md)
