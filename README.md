# Luftmessnetz Berlin LMNB

Symcon-Library für die öffentliche API des Berliner Luftgütemessnetzes. Sie stellt aktuelle Messwerte ausgewählter Stationen sowie eine berlinweite Luftqualitätsübersicht bereit.

Die Library setzt **Symcon ab Version 8.1** voraus, verwendet durchgehend `IPSModuleStrict` und legt Statusvariablen ausschließlich mit den nativen Symcon-Darstellungen an. Klassische Variablenprofile werden nicht verwendet.

## Module

Feste Status- und Webinhalt-Variablen der Stationsinstanzen werden bei `ApplyChanges()` unabhängig vom API-Cache angelegt. Bis zur verzögerten Initialisierung zeigen HTML-Karten einen Platzhalter.

| Modul | Aufgabe |
|---|---|
| [LMNB Api](LMNB%20Api) | Zentraler REST-Zugriff auf die Berliner Luftdaten-API und einheitliche Fehlerbehandlung. |
| [LMNB Konfigurator](LMNB%20Konfigurator) | Zeigt verfügbare Messstationen an und legt Stationsinstanzen an. |
| [LMNB Station](LMNB%20Station) | Stellt aktuelle Messwerte, eine responsive Stationsinformationskarte und optionale historische Messwertverläufe einer Station bereit. |
| [LMNB Übersicht](LMNB%20Uebersicht) | Fasst den Berliner Luftqualitätsindex, Meldungen und Überschreitungszahlen zusammen, vergleicht aktuelle Schadstoffwerte berlinweit, stellt einen Komponenten- und Schadstoffkatalog bereit und kann LQI- sowie Überschreitungswarnungen auslösen. |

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

Das Stationsmodul übernimmt jeweils den jüngsten gültigen Stundenwert der ausgewählten Messkomponenten. Das Standardintervall beträgt 15 Minuten und kann je Instanz angepasst oder mit `0` deaktiviert werden. Zusätzlich bewertet es jede ausgewählte Komponente getrennt auf fehlende, gestörte oder veraltete Messdaten und kann daraus sowie aus eigenen Schadstoffgrenzwerten zustandsorientierte Warnungen mit Push-Benachrichtigungen erzeugen. Ein konfigurierbarer Grenzwert legt fest, ab welchem Alter Daten als verzögert gelten; der Status und das maximale Alter werden unabhängig vom API-Abruf einmal pro Minute nachgeführt. Eine responsive Stationsinformationskarte fasst Stammdaten, Aktiv- oder Archivstatus, verfügbare Messkomponenten und Messperioden sowie den aktuellen Datenzustand zusammen. Optional erzeugt das Modul außerdem responsive historische Verlaufsdiagramme für Stunden-, Tages-, Monats- oder Jahreswerte. Sowohl die HTML-SDK-Kachel der Stationsinstanz als auch die Webinhalt-Variable `HistoryHtml` sind interaktiv bedienbar und bieten Voreinstellungen sowie einen frei wählbaren Start- und Endzeitpunkt. Die Darstellung reagiert über die tatsächlich verfügbare Breite und Höhe des jeweiligen Symcon-Kachelcontainers: Zeitraumwahl, Eingabeformular, Statistikfelder, Kartenraster und Diagrammhöhe wechseln automatisch in passende kompakte Layouts. Die Webinhalt-Darstellung sendet ihre token-geschützten Hook-Aufrufe ohne Browser-Anmeldedaten als CORS-kompatible, einfache POST-Anfragen und funktioniert dadurch auch im von Symcon isolierten Webinhalt-Frame. Jede Messkomponente wird wegen möglicher unterschiedlicher Einheiten in einer eigenen Grafik dargestellt. Die Parent-Kommunikation von Station und Übersicht wird beim Kernelstart sowie nach `FM_CONNECT`/`IM_CONNECT` verzögert initialisiert; `ApplyChanges()` und das Konfigurationsformular greifen nicht direkt auf eine möglicherweise noch nicht verfügbare Schnittstelle zu. Vor jedem synchronen API-Aufruf werden aktive Verbindung, Parent-Status und API-Modul-GUID geprüft.

Unterstützt werden abhängig von der Station unter anderem:

- PM10 und PM2,5
- Stickstoffdioxid, Stickstoffmonoxid und Stickoxide
- Ozon
- Kohlenmonoxid und Schwefeldioxid
- Benzol und Toluol
- elementarer Kohlenstoff

Die Übersicht wertet den aktuellen Berliner LQI aus und ergänzt ihn um veröffentlichte Meldungen sowie die kumulierten Überschreitungszahlen der Kurzzeit-Ziel- und Grenzwerte des laufenden Kalenderjahres. Meldungen und Überschreitungszahlen werden zusätzlich als responsive Webinhalt-Variablen mit eigenem themegerechtem Hintergrund und gemeinsamer automatischer Hell-/Dunkel-Anpassung bereitgestellt. Die Überschreitungsansicht gruppiert die Werte nach Schadstoff und Regelwerk, erläutert die Zählweise und zeigt Schwellenwerte einschließlich Einheit. Ein weiterer responsiver Webinhalt vergleicht die jüngsten Stundenwerte ausgewählter Schadstoffe über alle aktiven Stationen und erstellt je Schadstoff eine absteigende Rangliste mit höchstem Wert, Berliner Mittelwert und niedrigstem Wert. Zusätzlich kombiniert ein Komponenten- und Schadstoffkatalog die Beschreibungen der Kernkomponenten aus `/api/cores` mit Einheiten, Messperioden und verfügbaren Messreihen aus `/api/components`. Zustandsorientierte Warnungen können auf einen konfigurierbaren Berliner LQI sowie gestuft auf die Annäherung, kritische Ausschöpfung, vollständige Ausschöpfung oder Überschreitung zulässiger Jahreskontingente reagieren und optional Push-Benachrichtigungen senden. Standardmäßig werden die Prozentstufen bei 80 und 90 Prozent sowie eine Restanzahl von drei zulässigen Fällen ausgewertet.

## Automatische Entwicklungsversionsnummer

Die GitHub Action erhöht `library.json` auf dem Branch `dev` nach jedem Quell-Commit. Als Ausgangswert verwendet sie die Version des vorherigen Branch-Standes und nicht mehr blind den möglicherweise aus einem Arbeits-ZIP übernommenen Wert der aktuellen Arbeitskopie. Dadurch kann eine ältere `library.json` die fortlaufende Versionsnummer nicht mehr auf einen früheren Stand zurücksetzen. Ein Regressionstest unter `.tests/test_update_library_metadata.py` prüft dieses Verhalten.

## Technische Grundsätze

- `declare(strict_types=1)` und `IPSModuleStrict` in allen Modulen
- Mindestversion Symcon 8.1
- Statische Formularstruktur in `form.json`
- Dynamische Formulardaten über `GetConfigurationForm()`
- Native Variablen-Darstellungen statt klassischer Profile
- Einheitliche Status- und Fehlerbehandlung
- Automatische Parent-Lifecycle-Verarbeitung über `FM_CONNECT` und `FM_DISCONNECT`
- Locale-unabhängige und gegen Symcon-Stylekonflikte gekapselte SVG-Erzeugung für historische Diagramme
- Interaktive Zeitraumwahl der Stationsverläufe einschließlich freiem Start-/Endzeitpunkt und wählbarer Aggregation über das abgesicherte Symcon HTML-SDK
- Verzögerte Parent-Initialisierung nach Kernel- und Datenflussbereitschaft
- Cache-Fallback im Stationsformular während eines Modulupdates
- Komponentenbezogene Aktualitäts- und Störungsbewertung mit eigenem Minutentimer
- Benutzerdefinierte Datenstatus- und Schadstoffgrenzwertwarnungen mit Hysterese, Wiederholung und Entwarnung
- Responsive Stationsinformationskarte aus Stationsmetadaten, Komponentenverfügbarkeit und aktuellem Datenstatus
- Responsiver Komponenten- und Schadstoffkatalog aus Kernkomponenten- und Messreihenmetadaten der API
- LQI- und gestufte Überschreitungswarnungen mit 80-/90-Prozentstufen, Restanzahl, vollständiger Ausschöpfung, Überschreitung, Wiederholung und Entwarnung
- Automatische responsive Tages- und Monatsberichte mit Maximum, Durchschnitt, Minimum, höchstem Stationsmittelwert, höchstbelasteter Station und historischem LQI-Verlauf
- CSV-Export des aktuell dargestellten Stationsverlaufs sowie der erzeugten Tages- und Monatsberichte über abgesicherte Modul-WebHooks

## Interne Visualisierungsstruktur

Die umfangreichen HTML-, CSS-, SVG- und JavaScript-Darstellungen sind aus den Modulklassen ausgelagert. `LMNB Station` lädt seine fachlichen Verlaufs- und Stationslayouts aus `LMNB Station/visualization`, während `LMNB Übersicht` ihre Meldungs-, Überschreitungs-, Vergleichs-, Katalog- und Berichtsansichten aus `LMNB Uebersicht/visualization` bezieht. Die PHP-Dateien in diesen Unterordnern werden als Traits in die jeweilige Modulklasse eingebunden; die API-, Status-, Timer- und Warnlogik verbleibt in den `module.php`-Dateien.

Repositoryübergreifend nutzbare Darstellungsgrundlagen liegen zentral unter `.shared/visualization`. `SymconVisualization.php` stellt die Klasse `SymconVisualizationHelper` bereit und bindet die gemeinsamen Assets ein oder erzeugt vollständige HTML-Dokumente. `symcon-visualization.js` erkennt das Symcon-Design im Automatikmodus über die aufgelöste Schriftfarbe `--content-color`: dunkle Schrift kennzeichnet eine helle, helle Schrift eine dunkle Kachel. Schrift- und Akzentfarbe werden von Symcon übernommen; der Dokumenthintergrund und alle Flächen stammen dagegen aus einer zusammenpassenden Helper-Palette. `--card-color` wird nicht ungeprüft als Seitenhintergrund verwendet, weil er in isolierten Frames vom erkannten Textdesign abweichen kann. Browser- und Betriebssystemschema bleiben bewusst unberücksichtigt. `symcon-visualization.css` stellt einheitliche Theme-Variablen, Typografie, Flächen, Karten, Raster, Formulare, Buttons, Hinweise und Scrollcontainer bereit. Station und Übersicht verwenden dadurch dieselbe visuelle Basis. Der vollständige versteckte Ordner kann in andere Symcon-Repositories wie `IPS_Kalender` übernommen werden, ohne dass Symcon ihn als Modul interpretiert.

Repositoryübergreifend nutzbar ist außerdem `.shared/export/SymconCsvExport.php`. Der Helper erzeugt einheitliche UTF-8-CSV-Dateien mit Semikolon-Trennung, deutscher Dezimaldarstellung, Schutz von Textwerten vor Formelinterpretation und sicheren Download-Headern. Er ist nicht an LMNB oder eine Symcon-Modulbasisklasse gebunden und kann zusammen mit seiner README ebenfalls in andere Repositories übernommen werden.

Die automatische Strukturprüfung kontrolliert die gemeinsamen Helper-Assets, deren Verwendung durch beide Visualisierungsmodule und das Fehlen alter modulspezifischer Theme-Duplikate.

## Dokumentation

Jedes Modul enthält eine eigene, auf seinen Funktionsumfang abgestimmte README-Datei:

- [LMNB Api](LMNB%20Api/README.md)
- [LMNB Konfigurator](LMNB%20Konfigurator/README.md)
- [LMNB Station](LMNB%20Station/README.md)
- [LMNB Übersicht](LMNB%20Uebersicht/README.md)
- [Gemeinsamer Symcon-Visualisierungshelper](.shared/visualization/README.md)
- [Gemeinsamer Symcon-CSV-Exporthelper](.shared/export/README.md)
- [Changelog](CHANGELOG.md)

## Lizenz

Siehe [MIT-LICENSE](LICENSE).

## Repository-Prüfung

Vor der automatischen Aktualisierung der Bibliotheksmetadaten prüft `.tests/validate_structure.py`, ob genau die vier vorgesehenen Modulordner vorhanden sind, jeder Modulordner eine gültige `module.json` und `module.php` besitzt, die GUIDs eindeutig sind und keine Repository-Wurzel oder weiteren Module versehentlich in einen Modulordner kopiert wurden. Zusätzlich werden veraltete Moduldateien im Hauptverzeichnis erkannt. Die ausgeblendeten Ordnernamen `.tests` und `.shared` verhindern, dass Symcon Prüf- oder Helperverzeichnisse als Module interpretiert.
