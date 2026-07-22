# Luftmessnetz Berlin LMNB

Symcon-Library für die öffentliche API des Berliner Luftgütemessnetzes. Sie stellt aktuelle Messwerte ausgewählter Stationen sowie eine berlinweite Luftqualitätsübersicht bereit.

Die Library setzt **Symcon ab Version 8.1** voraus, verwendet durchgehend `IPSModuleStrict` und legt Statusvariablen ausschließlich mit den nativen Symcon-Darstellungen an. Klassische Variablenprofile werden nicht verwendet.

## Module

| Modul | Aufgabe |
|---|---|
| [LMNB Api](LMNB%20Api) | Zentraler REST-Zugriff auf die Berliner Luftdaten-API und einheitliche Fehlerbehandlung. |
| [LMNB Konfigurator](LMNB%20Konfigurator) | Zeigt verfügbare Messstationen an und legt Stationsinstanzen an. |
| [LMNB Station](LMNB%20Station) | Ruft ausgewählte Messkomponenten einer Station ab und stellt sie als Statusvariablen bereit. |
| [LMNB Übersicht](LMNB%20Uebersicht) | Fasst den aktuellen Berliner Luftqualitätsindex aller verfügbaren Stationen zusammen. |

## Architektur und Datenfluss

```text
LMNB Konfigurator ─┐
LMNB Station ──────┼── LMNB Api ── HTTPS ── luftdaten.berlin.de/api
LMNB Übersicht ────┘
```

Die Kindmodule senden synchrone Anfragen an den gemeinsamen API-Splitter. Der Splitter übernimmt URL-Aufbau, HTTPS-Kommunikation, JSON-Decodierung und die einheitliche Rückgabe von Erfolgs- oder Fehlermeldungen.

| Richtung | DataID |
|---|---|
| Kindmodul → API-Splitter | `{A3E591AB-BA98-EC5E-5698-65B05B4787C0}` |
| API-Splitter → Kindmodul | `{691BD341-39A4-B11C-58E9-F8CE2FE0FA58}` |

## Voraussetzungen

- Symcon 8.1 oder neuer
- Internetzugriff auf `https://luftdaten.berlin.de/api`
- PHP-cURL-Unterstützung der Symcon-Installation

## Installation

Die Library kann in der Symcon-Modulverwaltung über folgende Repository-URL eingebunden werden:

```text
https://github.com/Burki24/IPS_LMNB
```

Der aktuelle Entwicklungsstand wird im Branch `dev` gepflegt.

## Erste Einrichtung

1. Eine Instanz **LMNB Konfigurator** anlegen.
2. Im Verbindungsassistenten eine Instanz **LMNB Api** erstellen oder eine vorhandene Instanz auswählen.
3. Im Konfigurator die gewünschten aktiven Messstationen auswählen.
4. Bei Bedarf die Option **Inaktive/historische Stationen anzeigen** aktivieren.
5. Optional eine Instanz **LMNB Übersicht** anlegen und mit derselben **LMNB Api** verbinden.

Neu verbundene Kindmodule erkennen den API-Splitter automatisch. Beim Trennen wird der Aktualisierungstimer beendet und der Modulstatus entsprechend gesetzt.

## Messwerte und Aktualisierung

Das Stationsmodul übernimmt jeweils den jüngsten gültigen Stundenwert der ausgewählten Messkomponenten. Das Standardintervall beträgt 15 Minuten und kann je Instanz angepasst oder mit `0` deaktiviert werden.

Unterstützt werden abhängig von der Station unter anderem:

- PM10 und PM2,5
- Stickstoffdioxid, Stickstoffmonoxid und Stickoxide
- Ozon
- Kohlenmonoxid und Schwefeldioxid
- Benzol und Toluol
- elementarer Kohlenstoff

Die Übersicht wertet die aktuelle Antwort des Endpunkts `/lqis/data` aus und zeigt den höchsten Berliner LQI, die betroffenen Stationen, bestimmende Komponenten und die Verteilung der Stationen auf die LQI-Stufen an.

## Technische Grundsätze

- `declare(strict_types=1)` und `IPSModuleStrict` in allen Modulen
- Mindestversion Symcon 8.1
- Statische Formularstruktur in `form.json`
- Dynamische Formulardaten über `GetConfigurationForm()`
- Native Variablen-Darstellungen statt klassischer Profile
- Einheitliche Status- und Fehlerbehandlung
- Automatische Parent-Lifecycle-Verarbeitung über `FM_CONNECT` und `FM_DISCONNECT`

## Automatische Versionierung

Ein GitHub-Workflow aktualisiert bei jedem Quell-Commit auf `dev` die Metadaten in `library.json`:

| Feld | Bedeutung |
|---|---|
| `version` | Erhöhung der Minor-Komponente, beispielsweise `1.1 → 1.2`. |
| `build` | Die ersten sieben Zeichen des Quell-Commit-Hashs als Dezimalzahl. |
| `date` | Unix-Zeitstempel des Quell-Commits. |

Der Workflow erzeugt anschließend einen eigenen Commit nach diesem Muster:

```text
CHORE: Update library metadata to v1.2 (abcdef0)
```

Dieser Bot-Commit löst keinen weiteren Workflow-Lauf aus. Vor neuen lokalen Änderungen sollte in GitHub Desktop immer **Fetch origin** beziehungsweise **Pull origin** ausgeführt werden.

## Entwicklung und Prüfung

Empfohlener Ablauf mit GitHub Desktop:

1. Branch `dev` auswählen und **Fetch origin** ausführen.
2. Änderungen lokal in das Repository übernehmen.
3. Änderungen unter **Changes** kontrollieren.
4. Mit einer eindeutigen Commit-Nachricht nach `dev` committen.
5. **Push origin** ausführen.
6. Nach dem automatischen Metadaten-Commit erneut **Fetch origin / Pull origin** ausführen.

Vor einem Commit sollten mindestens PHP-Syntax, JSON-Dateien, Datenflussdefinitionen und das Verhalten in einer aktuellen Symcon-Installation geprüft werden.

## Dokumentation

- [Changelog](CHANGELOG.md)
- [LMNB Api](LMNB%20Api)
- [LMNB Konfigurator](LMNB%20Konfigurator)
- [LMNB Station](LMNB%20Station)
- [LMNB Übersicht](LMNB%20Uebersicht)

## Lizenz

Siehe [LICENSE](LICENSE).
