# Unveröffentlicht

## Neu

- Station und Übersicht übernehmen auf Wunsch Farben oder das vollständige Design einer Visu Zentrale getrennt für Symcon und IPSView. Der Designakzent hat Vorrang vor Violett. Die automatische Textkontrastkorrektur ist zunächst ausgeschaltet. Bestehende Statusverknüpfungen und lokale Einstellungen bleiben erhalten.

- Station und Übersicht bieten getrennte Designer mit Farbkarten für die Symcon- und IPSView-Ausgaben.

- Stations- und Übersichtsansichten, Luftqualitätsberichte und CSV-Exporte nennen BLUME mit Abrufdatum, Datensatz und Lizenz. Meldungen zeigen den Volltext mit Link zum BLUME-Original.

# 06.12.2026 - Version 3.43 (Beta)

Vorbereitungsstand für den Beta-Kanal. Das Veröffentlichungsdatum wird bei der Freigabe eingetragen.

## Neu

- Alle vier Module erklären Abläufe im einheitlichen deutschen Debug-Aufbau mit Funktion, Zeile, Vorgangskennung, Ergebnis sowie geschützten Schnittstellen- und Fehlerdiagnosen.

## Fixes

- Bereits angelegte Stationen am verbundenen API-Splitter bleiben im Konfigurator sichtbar, wenn die Berliner API sie nicht mehr liefert oder vorübergehend ausfällt.
- Die PHP-Klasse des API-Splitters entspricht der Namensvorgabe des Symcon-SDKs.
- Symcon 10.0 meldet beim Anlegen oder Aktualisieren der Variablendarstellungen für Datenstatus, Messwertalter und Luftgüteindex keine Intervallwarnungen mehr.
- Die GitHub-Prüfungen berücksichtigen die aktuellen Schnittstellen für Visualisierungsdateien und Theme-CSS. Dadurch kann auch die automatische Aktualisierung der Bibliotheksmetadaten wieder laufen.

# Changelog

Alle wesentlichen Änderungen an der Library **LMNB** werden in dieser Datei dokumentiert.

Die Versionsnummer in `library.json` wird bei jedem Quell-Commit auf dem Branch `dev` automatisch erhöht. Reine Metadaten-Commits der GitHub Action lösen keine weitere Erhöhung aus. Das Changelog fasst deshalb sinnvolle Entwicklungsstände zusammen und bildet nicht jeden automatischen Bot-Commit einzeln ab.



## [3.3] - 2026-08-01

### Vollständige Umbenennung auf LMNB

- Repository, Library, Modulverzeichnisse und sichtbare Modulnamen wurden einheitlich auf **LMNB** umgestellt, da die Library fest an das Berliner Luftgütemessnetz gebunden und damit nicht datenquellenoffen ist.
- PHP-Klassen, Traits, gemeinsame Modulunterstützung, Visualisierungsdateien und interne Methoden verwenden jetzt durchgängig die Bezeichnung `LMNB`.
- Die öffentlichen Funktionspräfixe wurden auf `LMNBAPI`, `LMNBKF`, `LMNBST` und `LMNBU` vereinheitlicht.
- WebHooks, CSV-Dateinamen sowie CSS-, HTML- und JavaScript-Bezeichner verwenden ausschließlich `lmnb` beziehungsweise `LMNB`.
- Veraltete Modul-Aliase und sämtliche verbliebenen Bezeichnungen des früheren Namens wurden entfernt. Das von Symcon erwartete Feld `aliases` bleibt in jeder `module.json` als leeres Array erhalten.
- Repository-, Modul- und Installationslinks verweisen auf `https://github.com/Burki24/LMNB`.

### Technische Identität

- Library-, Modul- und Datenfluss-GUIDs bleiben unverändert.
- Struktur- und Regressionstests sichern die vollständige LMNB-Benennung und verhindern die erneute Aufnahme veralteter Bezeichner.


## [3.2] - 2026-07-30

### Einheitlicher IPSView-Rollenvertrag

- Station und Übersicht verwenden die kanonischen `--ipsview-role-*`-Zuordnungen des zentralen `IPSViewStyleHelper`.
- View-Hintergrund und innere Seitenfläche sind getrennt; Primär-, Aktiv-, Inaktiv-, Label-, Sekundär- und Faint-Schrift sowie neutrale Icons besitzen in allen Darstellungen dieselbe Bedeutung.
- Die Übersicht leitet untergeordnete Texte nicht mehr per `currentColor` aus der Primärschrift ab. Beschreibungen, Metadaten, Beschriftungen und Diagrammachsen reagieren nun ausschließlich auf ihre jeweilige zentrale Farbeinstellung.
- Regressionstests verhindern lokale Farbwerte und semantische Ableitungen aus der Primärschrift.
- Die vollflächigen Stations-, Historien- und Übersichtsflächen verwenden jetzt den View-Hintergrund. Dadurch wirkt „Transparenter Hintergrund“ sichtbar und der Seitenhintergrund überdeckt die primäre View-Fläche nicht mehr.

## [3.1] - 2026-07-30

### Gemeinsame Visualisierungsbasis

- `LMNB Station` und `LMNB Übersicht` verwenden jetzt den zentralen `IPSViewHTMLPageHelper` für vollständige HTML-Dokumente und denselben Bootstrap-Vertrag wie OpenHomeAlarm und OpenCalendar.
- Die native Historienkachel und die bisherigen WebContent-Variablen folgen über `VisualizationThemeHelper` automatisch dem Symcon-Design. Nur die optional aktivierbaren IPSView-Variablen verwenden den zentralen `IPSViewStyleHelper` einschließlich IPSView-Standardstil, Transparenz, Typografie, Rahmen und Effekten.
- Die bisherigen lokalen Theme-Assets und der monolithische `SymconVisualizationHelper` wurden entfernt. Modulspezifische HTML-Struktur, Messdatenfarben und Bedienlogik bleiben in LMNB; Grundfarben und Dokumenterzeugung werden ausschließlich von den gemeinsamen Helpern bereitgestellt.
- Helper-eigene Beschriftungen und Übersetzungen werden zusammen mit den zentralen Helpern synchronisiert. Die Modul-Lokalisierungen enthalten nur noch LMNB-spezifische Hinweise.
- Struktur-, Renderer- und JavaScript-Regressionstests sichern den gemeinsamen HTML-Vertrag und verhindern die Rückkehr der veralteten Theme- und Bootstrap-Implementierung.
- Die bisherige lokale `LMNBVisualizationSupport`-Zwischenschicht wurde entfernt. Station und Übersicht verwenden die Formularinjektion, skalierte Root-Schriftgröße und CSS-Variablen nun direkt aus `IPSViewStyleHelper` 1.3.
- Native Symcon-Webinhalte und IPSView-Ausgaben sind jetzt sauber getrennt: Die bisherigen acht HTML-Variablen folgen dem Symcon-Farbschema; bei aktivierter Option werden zwei zusätzliche IPSView-Variablen in der Station und sechs in der Übersicht angelegt.
- Das Aktivieren oder Deaktivieren der IPSView-Ausgabe wird zentral über `IPSViewHTMLPageHelper` gepflegt. Beim Abschalten bleiben die zusätzlichen IPSView-Variablen erhalten und werden nicht mehr aktualisiert; eine Löschung erfolgt ausschließlich nach ausdrücklicher Benutzerbestätigung. Native Kacheln und Webinhalte bleiben unverändert.
- Beide Darstellungsvarianten werden aus denselben bereits geladenen Daten erzeugt. Die zusätzliche IPSView-Ausgabe verursacht keine weiteren API-Abfragen.

## [3.0] - 2026-07-29

### Vollständige Umbenennung

- Die Library wurde vollständig von `IPS_LMNB` auf **LMNB** umbenannt.
- Library-, Modul- und Datenfluss-GUIDs wurden neu erzeugt. LMNB wird damit als eigenständige neue Symcon-Library installiert.
- Modulverzeichnisse, Modulnamen, PHP-Klassen, Traits, öffentliche Funktionspräfixe, WebHooks, CSV-Dateinamen sowie CSS- und JavaScript-Bezeichner verwenden jetzt durchgängig LMNB.
- Repository-, Modul- und Dokumentationslinks verweisen auf `https://github.com/Burki24/LMNB`.
- Die Strukturtests sichern die neue technische Identität, die neuen Datenfluss-Schnittstellen und die vollständige Verzeichnisstruktur ab.

### Kompatibilität

- Bestehende Instanzen der früheren Library werden aufgrund der neuen GUIDs nicht übernommen. LMNB muss neu installiert und eingerichtet werden.
- Die Mindestversion bleibt Symcon 9.0.


## [1.43] - 2026-07-24

### Repository-Struktur

- Die produktiv benötigten gemeinsamen Helper wurden aus dem versteckten Ordner `.shared` in das Symcon-konforme Bibliotheksverzeichnis `libs` verschoben. Alle `require_once`-Pfade, Helper-Dokumentationen, Tests und Strukturprüfungen wurden entsprechend angepasst.
- Die Regressionstests liegen jetzt im sichtbaren Verzeichnis `tests`. Die Strukturprüfung behandelt `libs`, `tests`, `docs`, `imgs` und `actions` ausdrücklich als zulässige Bibliotheksverzeichnisse und verwechselt sie nicht mit Modulordnern.
- Kommentare und Entwicklerdokumentation wurden auf die neue Verzeichnisstruktur bereinigt.

### Style-Prüfung

- Die Symcon-StylePHP-Integration wurde vorbereitet: `.gitmodules` definiert `.style` als Submodul von `https://github.com/symcon/StylePHP`. Der gewünschte Stand ist `ec73bf742e18b049ad5c90de09033987d3ce671e`.
- Ein eigener GitHub-Workflow `Check Style` verwendet `symcon/action-style@v3`. Die Action initialisiert das `.style`-Submodul, führt PHP-CS-Fixer im Dry-Run aus und prüft zusätzlich die JSON-Formatierung.
- Die Repository-Strukturprüfung kontrolliert künftig `.gitmodules`, den Style-Workflow und in einer echten Git-Arbeitskopie auch, ob `.style` tatsächlich als Git-Submodul (`160000`) committed wurde. Bei einem reinen ZIP-Archiv wird nur die Gitlink-Prüfung übersprungen.

## [1.42] - 2026-07-23

### Refactoring

- Wiederkehrende technische Logik aus `LMNB Station`, `LMNB Übersicht` und `LMNB Konfigurator` wurde unter `.shared/module` zentralisiert. Dazu gehören Modulpfad- und Parent-Ermittlung, Formularladen, Wertkonvertierung, native Symcon-Präsentationen, LMNB-API-Kommunikation, Parent-Bereitschaft, Timer-Hilfen sowie gemeinsame Warnzustände und Push-Benachrichtigungen.
- Die zuvor doppelte Funktion zum Laden lokaler Visualisierungsassets wurde ebenfalls in den gemeinsamen Modul-Helper verschoben. Stations- und Übersichtsrenderer verwenden damit dieselbe Pfad- und Fehlerbehandlung.
- Weitere im Gesamtaudit gefundene exakte Duplikate wurden beseitigt: die verzögerte Parent-Initialisierung liegt jetzt vollständig in `LMNBConnectedApiClientSupport`, Klartext-HTTP-Fehlerantworten in `SymconHttpSupport` und die HTML-Zeichenmaskierung verwendet zentral `SymconVisualizationHelper::escapeHtml()`.
- Die öffentlichen Eigenschaften, Variablen-Idents, WebHooks, API-Kommandos und PHP-Funktionsnamen der vier Module bleiben unverändert; das Refactoring ändert ausschließlich die interne Struktur.

### PHPDoc und Qualitätssicherung

- Sämtliche benannten PHP-Funktionen und Methoden der Library, der gemeinsamen Helper und der Regressionstests besitzen nun eine einheitliche deutschsprachige PHPDoc mit Methodenname, Kurzbeschreibung, Erläuterung, Parametern und Rückgabewert. Explizit ausgelöste Exceptions werden zusätzlich mit `@throws` dokumentiert; wichtige Symcon-Lifecycle-Methoden enthalten passende `@see`-Verweise.
- Die automatisch erzeugten Platzhaltertexte wurden im abschließenden Audit fachlich überarbeitet; insbesondere Methodenbeschreibungen und Parametertexte benennen jetzt ihren tatsächlichen Zweck statt interner Variablennamen.
- Ein neuer PHPDoc-Regressionstest verhindert künftig fehlende, unvollständige oder erneut generisch erzeugte Methodendokumentation. Ein zusätzlicher Helper-Test stellt sicher, dass zentralisierte Methoden nicht wieder in einzelne Module zurückkopiert werden; ein Duplikat-Test erkennt erneut identische produktive Methodenrümpfe. Der Abschlussaudit findet keine identischen produktiven Methodenrümpfe mehr.
- Die bestehende Parent-Lifecycle-Prüfung wurde an den gemeinsamen API-Client angepasst. Die GitHub Action führt Struktur-, Helper-, PHPDoc-, Visualisierungs-, Theme-, Berichts-, CSV-, Parent- und Versionsprüfungen weiterhin vor der automatischen Metadatenaktualisierung aus.
- Alle README-Dateien wurden geprüft. Ihre vereinbarte Symcon-Struktur mit exakt sieben Abschnitten bleibt unverändert; die neue `.shared/module/README.md` dokumentiert den wiederverwendbaren Modul-Helper in derselben Struktur.


## [1.41] - 2026-07-23

### Dokumentation

- Sämtliche README-Dateien wurden auf die gewünschte schlanke Symcon-Struktur mit genau sieben Abschnitten reduziert: Funktionsumfang, Voraussetzungen, Software-Installation, Einrichten der Instanzen in Symcon, Statusvariablen und Profile, Visualisierung sowie PHP-Befehlsreferenz.
- Zusätzliche Kapitel wie Kompatibilität, Statuscodes, technische Hinweise oder weiterführende Dokumentation wurden aus den READMEs entfernt; notwendige Konfigurationsangaben stehen jetzt direkt im Abschnitt zur Einrichtung der Instanzen.
- Auch die READMEs der gemeinsamen Visualisierungs- und CSV-Helper verwenden dieselbe Grundstruktur, ohne die Helper als eigenständige Symcon-Module darzustellen.

### Qualitätssicherung

- Die Strukturprüfung akzeptiert künftig nur noch exakt diese sieben nummerierten README-Abschnitte und verhindert damit ein erneutes Anwachsen der Moduldokumentation.


## [1.40] - 2026-07-23

### Dokumentation

- Haupt-README und alle vier Modul-READMEs wurden auf eine einheitliche, Symcon-typische Dokumentationsstruktur mit Inhaltsverzeichnis, Funktionsumfang, Voraussetzungen, Kompatibilität, Software-Installation, Einrichtung, Konfiguration, Statusvariablen/Profile, PHP-Befehlsreferenz, Statuscodes und weiterführender Dokumentation gebracht.
- Jede Modul-README nennt jetzt explizit Modultyp, Modul-ID, Prefix, Modul-URL und Kompatibilitätsrahmen. Die Beschreibungen wurden auf benutzerrelevante Bedienung und Konfiguration konzentriert; interne Implementierungsdetails wurden aus den Modul-READMEs reduziert.
- Die Haupt-README wurde als Library-Einstieg gestrafft und verweist direkt auf die modulspezifischen Dokumentationen, Visualisierungen, Exporte und gemeinsamen Helper.
- Die READMEs der gemeinsamen Visualisierungs- und CSV-Helper wurden als wiederverwendbare Entwicklerdokumentationen vereinheitlicht und ausdrücklich als nicht eigenständige Symcon-Module gekennzeichnet.

### Qualitätssicherung

- Die Repository-Strukturprüfung kontrolliert nun zusätzlich die für Symcon-Moduldokumentationen erwarteten Kernabschnitte und Modul-URLs in allen vier Modul-READMEs.
- Alle lokalen README-Verweise wurden auf existierende Ziele geprüft; PHP-, JSON-, Theme-, Berichts-, CSV-, Parent-Lifecycle- und Metadatenregressionstests bleiben erfolgreich.

## [1.39] - 2026-07-23

### Hinzugefügt

- `LMNB Station` kann den aktuell dargestellten historischen Verlauf direkt als CSV herunterladen. Exportiert werden Stationsname, Stationscode, Messzeitpunkt, Schadstoff, Code, Messperiode, Messwert und Einheit für jeden im Verlaufscache enthaltenen Messpunkt.
- Tages- und Monatsbericht der `LMNB Uebersicht` besitzen jeweils eine Schaltfläche **CSV herunterladen**. Die Datei enthält Berichtsmetadaten, Schadstoffkennzahlen, nicht verfügbare Komponenten und den historischen LQI-Verlauf.
- Berichtsdaten werden parallel zum HTML-Bericht in eigenen Instanzattributen zwischengespeichert. Der CSV-Download entspricht dadurch exakt dem sichtbaren Bericht und löst keinen zusätzlichen API-Abruf aus.
- Unter `.shared/export` steht mit `SymconCsvExportHelper` ein repositoryunabhängiger CSV-Helper bereit. Er erzeugt UTF-8-Dateien mit BOM, Semikolon-Trennung, Dezimalkomma, Schutz vor Tabellenkalkulations-Formelinterpretation und einheitlichen sicheren Download-Headern.

### Sicherheit und Qualitätssicherung

- Stations- und Berichtsexporte werden ausschließlich über tokenisierte Modul-WebHooks ausgeliefert. Die Stationsinstanz verwendet dafür ihren bestehenden History-WebHook mit einem GET-Endpunkt; die Übersicht registriert einen eigenen flüchtigen Report-WebHook.
- Die Berichtssignatur enthält die Version des gemeinsamen CSV-Helpers. Fehlt dadurch ein gültiger Berichtscache, wird der Bericht bei der nächsten erfolgreichen Übersichtaktualisierung sofort neu aufgebaut, auch vor der regulären Erzeugungsstunde.
- Ein neuer Regressionstest prüft Stations- und Berichts-CSV, UTF-8/BOM, Dezimalformatierung, LQI-Ausgabe sowie Formel-Schutz. Die GitHub Action führt den Test vor der Metadatenaktualisierung aus.
- Haupt-README sowie die READMEs von `LMNB Station` und `LMNB Uebersicht` wurden erweitert. Die READMEs von LMNB API und LMNB Konfigurator wurden geprüft; deren Funktionsumfang ist nicht betroffen.


## [1.38] - 2026-07-23

### Behoben

- Die Strukturprüfung bricht nicht mehr allein deshalb ab, weil nach einem dateibasierten oder per ZIP eingespielten Update noch die nicht mehr verwendete Datei `LMNB Station/visualization/theme.js` im Arbeitsverzeichnis liegt. Ein Überschreiben mit einem Archiv kann vorhandene Dateien technisch nicht löschen.
- Statt der bloßen Dateiexistenz prüft die GitHub Action jetzt, ob produktive Stationsdateien den alten modulspezifischen Theme-Helper noch aktiv referenzieren. Eine solche Referenz bleibt weiterhin ein Fehler; eine unreferenzierte Altdatei erzeugt nur noch einen Hinweis.
- Der zentrale Helper unter `.shared/visualization` bleibt damit die einzige aktive Theme-Implementierung, während die Metadaten-Action auch bei noch nicht bereinigten lokalen Altdateien wieder ausgeführt und die Library-Version fortgeschrieben wird.

### Dokumentation und Qualitätssicherung

- Alle Modul-READMEs sowie die README des gemeinsamen Visualisierungshelpers wurden geprüft. Da sich Bedienung und öffentliche Modulfunktionen nicht ändern, war dort keine inhaltliche Anpassung erforderlich.

## [1.37] - 2026-07-23

### Behoben

- Die LMNB-Übersicht greift während `ApplyChanges()` nicht mehr unmittelbar auf die Parent-Schnittstelle zu. Kernelstart sowie `FM_CONNECT`/`IM_CONNECT` lösen eine verzögerte Initialisierung aus; Trennmeldungen stoppen die Timer und setzen den Parent-Status.
- Vor jedem API-Aufruf prüft die Übersicht nun Kernelzustand, aktive Parent-Verbindung, Instanzstatus und die erwartete Modul-GUID des API-Splitters. Dadurch wird `SendDataToParent()` nicht mehr aufgerufen, solange Symcon die Datenfluss-Schnittstelle während eines Modulupdates noch nicht bereitgestellt hat.
- Der gemeinsame Visualisierungshelper verwendet `--content-color` weiterhin als zuverlässiges Theme-Signal, übernimmt `--card-color` aber nicht mehr ungeprüft als Dokumenthintergrund. Automatisch erkannte helle und dunkle Ansichten verwenden nun jeweils eine konsistente eigene Flächenpalette; die von Symcon gelieferte Akzent- und Schriftfarbe bleibt erhalten.
- Tages- und Monatsberichte werden neu erzeugt, sobald sich Theme-Auswahl oder Version des gemeinsamen Visualisierungshelpers ändern. Bereits gespeicherte Berichtsschlüssel können dadurch keine veralteten eingebetteten CSS-/JavaScript-Assets festhalten.
- Gemeinsame Styles werden vor dem Theme-Skript ausgegeben, um einen sichtbaren Hell-/Dunkel-Wechsel beim Laden zu vermeiden.

### Dokumentation und Qualitätssicherung

- Haupt-README, Stations-README, Übersichts-README und Helper-README dokumentieren die kohärente Theme-Palette und den verzögerten Parent-Lifecycle.
- Ein neuer Regressionstest stellt sicher, dass `ApplyChanges()` keine Parent-Kommunikation ausführt und `requestApi()` die Schnittstellenbereitschaft vor `SendDataToParent()` prüft. Die Theme-Tests verhindern außerdem eine erneute direkte Verwendung von `--card-color` als Dokumenthintergrund.
- Die READMEs von LMNB API und LMNB Konfigurator wurden geprüft; deren Funktionsumfang ist nicht betroffen.

## [1.36] - 2026-07-23

### Geändert

- Eine repositoryunabhängige Darstellungsbasis wurde unter `.shared/visualization` eingeführt. `SymconVisualizationHelper.php` bindet gemeinsame Assets ein oder erzeugt vollständige HTML-Dokumente und kann zusammen mit dem versteckten Ordner in andere Symcon-Libraries übernommen werden.
- Die zentrale JavaScript-Logik erkennt das Symcon-Theme weiterhin über die aufgelöste CSS-Schriftfarbe `--content-color`, unterstützt die Modi Automatisch, Hell und Dunkel und setzt einheitliche Dokumentklassen sowie Diagnoseattribute.
- Das gemeinsame CSS stellt konsistente Variablen für Hintergrund, Flächen, Text, Rahmen, Akzent, Statusfarben, Karten, Raster, Formulare, Buttons, Hinweise und Scrollcontainer bereit.
- `HistoryHtml`, die HTML-SDK-Verlaufskachel, `StationInfoHtml` und sämtliche Webinhalt-Variablen der LMNB-Übersicht verwenden jetzt dieselbe gemeinsame Theme- und Darstellungsbasis. Die lokalen CSS-Dateien enthalten nur noch fach- und layoutspezifische Regeln.
- Tages- und Monatsberichte erhalten dadurch erstmals denselben themegerechten Dokumenthintergrund und dieselbe Schriftfarben-Erkennung wie die Stationsdarstellungen. Das zuvor unlesbare dunkle Berichtslayout auf einer hellen Symcon-Kachel ist behoben.
- Die LMNB-Übersicht bietet zusätzlich dieselbe Theme-Auswahl Automatisch, Hell und Dunkel wie die Stationsinstanz.

### Dokumentation und Qualitätssicherung

- Haupt-README, Stations-README, Übersichts-README und eine eigenständige README des gemeinsamen Helpers dokumentieren Aufbau, CSS-Schnittstelle und Übernahme in andere Repositories wie `IPS_Kalender`.
- Die GitHub Action prüft den generischen PHP-Helper, die gemeinsame JavaScript-Theme-Erkennung sowie weiterhin Berichtsrenderer, Aggregation, Modulstruktur und Metadatenfortschreibung.
- Die READMEs von LMNB API und LMNB Konfigurator wurden geprüft; deren Funktionsumfang ist nicht betroffen.

## [1.35] - 2026-07-23

### Hinzugefügt

- Die LMNB-Übersicht erzeugt automatisch einen Tagesbericht für den letzten abgeschlossenen Kalendertag und einen Monatsbericht für den vorherigen abgeschlossenen Kalendermonat.
- Der Tagesbericht verwendet historische Stundenwerte, der Monatsbericht historische Tageswerte der bereits für den berlinweiten Vergleich ausgewählten Schadstoffe.
- Neue responsive Webinhalt-Variablen `DailyReportHtml` und `MonthlyReportHtml` zeigen Zeitraummaximum, Zeitraumdurchschnitt, Minimum, höchsten Stationsmittelwert, am häufigsten höchstbelastete Station sowie Anzahl der Stationen und Messpunkte.
- Ein historischer LQI-Verlauf fasst im Tagesbericht den höchsten Berliner LQI je Stunde und im Monatsbericht je Tag zusammen. Fehlen historische LQI-Daten, bleiben die Schadstoffauswertungen verfügbar und der Bericht kennzeichnet den fehlenden Verlauf.
- Neue Zeitvariablen dokumentieren Berichtszeitraum und Erzeugungszeitpunkt. Die öffentliche Funktion `LMNBU_UpdateReports()` und eine Formularaktion ermöglichen den erzwungenen Neuabruf.

### Verhalten und Konfiguration

- Berichte werden nach erfolgreichen Übersichtsaktualisierungen ab einer konfigurierbaren vollen Stunde geprüft. Interne Tages- und Monatsschlüssel verhindern wiederholte API-Abrufe desselben abgeschlossenen Zeitraums.
- Tagesbericht, Monatsbericht und gesamte Berichtsfunktion können getrennt aktiviert werden. Änderungen der Schadstoffauswahl oder Berichtseinstellungen invalidieren die gespeicherten Berichtszeiträume automatisch.
- Fehler einzelner Schadstoff- oder LQI-Abfragen werden isoliert behandelt. Ein Bericht kann mit den übrigen verfügbaren Komponenten erzeugt werden, ohne den regulären Übersichtsabruf fehlschlagen zu lassen.

### Dokumentation und Qualitätssicherung

- Haupt-README und README der LMNB-Übersicht dokumentieren Konfiguration, API-Auswertung, Webinhalt-Variablen, Kennzahlen, Aktualisierungslogik und öffentliche Funktionen.
- Die Visualisierungs- und Strukturprüfung wurde um Berichtscode, Renderer, CSS und einen eigenständigen Renderer-Regressionstest ergänzt.
- Die READMEs von LMNB API, LMNB Konfigurator und LMNB Station wurden geprüft; deren Funktionsumfang ist nicht betroffen.


## [1.34] - 2026-07-23

### Behoben

- Die automatische Theme-Erkennung der Stationsvisualisierungen folgt nun der im Modul `IPS_Kalender` bewährten Schriftfarbenmethode. Die von Symcon bereitgestellte CSS-Variable `--content-color` wird innerhalb des eigenen HTML-Dokuments aufgelöst und anhand ihrer Helligkeit als helles oder dunkles Kacheldesign interpretiert.
- Dunkle Schrift aktiviert das helle Design, helle Schrift das dunkle Design. Damit ist kein Zugriff auf den Elternframe und keine Auswertung potenziell abweichender Seitenhintergründe mehr erforderlich.
- `HistoryHtml`, die HTML-SDK-Verlaufskachel und `StationInfoHtml` übernehmen im Automatikmodus zusätzlich `--card-color` und `--accent-color` direkt von Symcon.
- Die festen Einstellungen Hell und Dunkel bleiben als Override erhalten. Fehlt `--content-color`, wird weiterhin deterministisch das helle Design verwendet; `prefers-color-scheme` bleibt ausgeschlossen.
- Die erkannte Schriftfarbe und die Quelle `symcon-content-color` werden zur Diagnose als Dokumentattribute hinterlegt.

### Dokumentation und Qualitätssicherung

- Haupt-README, Stations-README, Konfigurationshinweis und deutsche Übersetzung beschreiben die neue Schriftfarbenlogik.
- Die Strukturprüfung kontrolliert die Verwendung von `--content-color`, `--card-color`, `--accent-color`, die Helligkeitsberechnung und den sicheren Fallback. Ein zusätzlicher JavaScript-Regressionstest prüft helle und dunkle Symcon-Schriftfarben sowie den manuellen Override.
- Die READMEs von LMNB API, LMNB Konfigurator und LMNB Übersicht wurden geprüft; deren Funktionsumfang ist nicht betroffen.


## [1.33] - 2026-07-23

### Behoben

- Die automatische Theme-Erkennung priorisiert nun die globalen Symcon-Theme-Merkmale und die tatsächliche Hintergrundfarbe der Visualisierungsseite, bevor einzelne Webinhalt- oder Kachel-Wrapper ausgewertet werden.
- Das vom Symcon-Design unabhängige Browser- beziehungsweise Betriebssystemschema wird nicht mehr über `prefers-color-scheme` als Rückfall verwendet. Dadurch bleibt eine helle Symcon-Kachel auch bei dunkel konfiguriertem Browser hell.
- Kann ein Client den Elternkontext des Webinhalt-Frames nicht freigeben, wird deterministisch das helle Design verwendet. Über die neue Einstellung **Visualisierung → Visualisierungsdesign** kann alternativ Hell oder Dunkel fest vorgegeben werden.
- `HistoryHtml`, die HTML-SDK-Verlaufskachel und `StationInfoHtml` erhalten passend zum erkannten Design einen eigenen Dokumenthintergrund. Eine dunkle Browser-Canvas kann dadurch nicht mehr durch transparente HTML-Flächen sichtbar werden.
- Die erkannte Quelle wird als `data-lmnb-theme-source` am Dokument hinterlegt und erleichtert die Diagnose in den Browser-Entwicklerwerkzeugen.

### Dokumentation und Qualitätssicherung

- Haupt-README und README der LMNB-Station beschreiben die korrigierte Priorisierung sowie die feste Theme-Auswahl für isolierte Clients.
- Formular und deutsche Übersetzungen wurden um die Visualisierungseinstellung ergänzt.
- Die Strukturprüfung kontrolliert die neue Eigenschaft, den sicheren hellen Fallback, die expliziten Dokumenthintergründe und das Entfernen des Browser-Farbschema-Fallbacks.
- Die READMEs von LMNB API, LMNB Konfigurator und LMNB Übersicht wurden geprüft; deren Funktionsumfang ist nicht betroffen.


## [1.32] - 2026-07-23

### Behoben

- Die Verlaufsdarstellungen übernehmen nun das tatsächlich in der Symcon-Kachelvisualisierung gewählte helle oder dunkle Design, auch wenn das Betriebssystem oder der Browser ein abweichendes Farbschema bevorzugt.
- Eine gemeinsame Theme-Erkennung wertet zuerst die umgebende Symcon-Kachel anhand expliziter Theme-Klassen, Hintergrund- und Textfarben aus und verwendet `prefers-color-scheme` nur noch als Rückfalllösung.
- `color-scheme` wird passend auf `light` oder `dark` gesetzt. Dadurch bleiben auch native Datums- und Auswahlfelder sowie die transparente Frame-Fläche im gewählten Symcon-Design lesbar.
- Theme-Wechsel werden über `MutationObserver`, Media-Query-Änderungen und verzögerte Nachprüfungen erkannt, ohne die Visualisierung neu erzeugen zu müssen.
- Die gemeinsame Theme-Logik wird sowohl von der interaktiven Verlaufskachel und `HistoryHtml` als auch von der Stationsinformationskarte verwendet.

### Dokumentation und Qualitätssicherung

- Haupt-README und README der LMNB-Station beschreiben die Kopplung an das tatsächliche Symcon-Kacheldesign und die Browser-Fallbacklogik.
- Die Strukturprüfung kontrolliert das gemeinsame Theme-Asset, dessen Einbindung in alle Stationsdarstellungen sowie die expliziten Hell-/Dunkel-CSS-Zustände.
- Die READMEs von LMNB API, LMNB Konfigurator und LMNB Übersicht wurden geprüft; deren Funktionsumfang ist nicht betroffen.


## [1.31] - 2026-07-23

### Behoben

- Die interaktive `HistoryHtml`-Darstellung passt sich nun an die tatsächlich von Symcon zugewiesene Kachelbreite und -höhe an, statt sich ausschließlich auf die Browser-Viewportgröße zu verlassen.
- Ein `ResizeObserver` setzt kompakte Layoutzustände für schmale, sehr schmale und niedrige Kacheln und reagiert auch auf nachträgliche Größenänderungen oder das Aufklappen der Kachel.
- Kopfbereich, Zeitraumwahl, freies Datumsformular, Statistikfelder und Kartenraster brechen ohne horizontales Überlaufen um.
- Das Kartenraster verwendet flexible Mindestbreiten; Diagramme, Abstände und Karten werden in niedrigen Kacheln platzsparender dargestellt.
- Media Queries bleiben als Rückfalllösung erhalten, falls der verwendete Browser keinen `ResizeObserver` unterstützt.

### Dokumentation und Qualitätssicherung

- Haupt-README und README der LMNB-Station beschreiben die containerabhängige responsive Darstellung.
- Die Strukturprüfung kontrolliert die Größenbeobachtung und die zugehörigen kompakten CSS-Zustände.
- Die READMEs von LMNB API, LMNB Konfigurator und LMNB Übersicht wurden geprüft; deren Funktionsumfang ist nicht betroffen.

## [1.30] - 2026-07-23

### Behoben

- Die Bedienelemente der Webinhalt-Variable `HistoryHtml` erreichen den Modul-WebHook nun auch aus dem von Symcon isolierten Webinhalt-Frame.
- Hook-Antworten enthalten die erforderlichen CORS-Header; optionale Browser-Preflight-Anfragen werden mit `204 No Content` beantwortet.
- Das JavaScript löst die Hook-URL robust über Dokumentbasis oder Referrer auf, keine Browser-Anmeldedaten und einen CORS-safelisted `text/plain`-POST.
- Fehlgeschlagene Transportaufrufe werden zusätzlich in der Browserkonsole protokolliert, während die Visualisierung weiterhin einen verständlichen Hinweis anzeigt.
- Die GitHub Action leitet die nächste Versionsnummer jetzt vom vorherigen Branch-Stand ab. Eine in einem Arbeits-ZIP ältere `library.json` kann die fortlaufende Version daher nicht mehr wiederholt auf `1.14` zurücksetzen.

### Dokumentation und Qualitätssicherung

- Haupt-README und README der LMNB-Station erläutern den korrigierten WebHook-Transport.
- Ein neuer Regressionstest prüft, dass eine Arbeitskopie mit einer zurückgesetzten Version ausgehend vom vorherigen Branch-Stand korrekt weitergezählt wird.
- Die Strukturprüfung kontrolliert die CORS-/OPTIONS-Behandlung, den safelisted Webinhalt-Transport und die robuste Versionsbasis.
- Die READMEs von LMNB API, LMNB Konfigurator und LMNB Übersicht wurden geprüft; deren Funktionsumfang ist nicht betroffen.

## [1.29] - 2026-07-23

### Hinzugefügt

- Die Webinhalt-Variable `HistoryHtml` ist nun vollständig bedienbar und bietet dieselben Zeitraum-Schaltflächen sowie die freie Start-/Endauswahl wie die HTML-SDK-Kachel der Stationsinstanz.
- Jede Stationsinstanz registriert einen eigenen flüchtigen Modul-WebHook mit zufälligem Token für die beiden freigegebenen Verlaufsaktionen.
- Gemeinsame JavaScript-Transportlogik verwendet in der Instanzkachel weiterhin `requestAction()` und in `HistoryHtml` JSON-POST-Anfragen an den Modul-WebHook.

### Sicherheit und Verhalten

- Der WebHook akzeptiert ausschließlich `POST`, begrenzt die Anfragegröße und Aufruffrequenz und validiert Aktion, Preset, Aggregation sowie Datumsbereich erneut serverseitig.
- HTML-SDK-Kachel und Webinhalt-Variable teilen sich Zeitraumwahl, freien Zeitraum, Verlaufscache und automatische Aktualisierungen.
- Fehlerantworten behalten die letzten verfügbaren Diagrammdaten bei und zeigen den Hinweis direkt in der jeweiligen Darstellung an.
- Das Scrollverhalten bleibt in beiden Darstellungen gekapselt und wird an den Inhaltsgrenzen an die umgebende Symcon-Seite weitergegeben.

### Dokumentation und Qualitätssicherung

- Haupt-README und README der LMNB-Station beschreiben die interaktive Webinhalt-Variable, den Modul-WebHook und die gemeinsame Visualisierungslogik.
- Die READMEs von LMNB API, LMNB Konfigurator und LMNB Übersicht wurden geprüft; deren Funktionsumfang ist nicht betroffen.
- Die Strukturprüfung kontrolliert zusätzlich die Webinhalt-Shell, Hook-Implementierung und gemeinsame Transportlogik.

## [1.28] - 2026-07-23

### Geändert

- HTML-, CSS-, SVG- und JavaScript-Darstellungen wurden aus den großen Modulklassen von `LMNB Station` und `LMNB Übersicht` ausgelagert.
- `LMNB Station/visualization/LMNBStationVisualization.php` enthält die Renderer für Stationsinformation und historische Messwertverläufe; die HTML-SDK-Shell, Styles und JavaScript-Logik liegen in separaten Assets.
- `LMNB Uebersicht/visualization/LMNBOverviewVisualization.php` enthält die Renderer für Meldungen, Überschreitungen, Schadstoffvergleich und Komponenten-/Schadstoffkatalog; das gemeinsame Layout liegt in `web-content.css`.
- Fachlogik, API-Kommunikation, Timer, Warnungen und Variablenpflege verbleiben in den jeweiligen `module.php`-Dateien. Das sichtbare Verhalten und alle bisherigen Idents bleiben unverändert.

### Dokumentation und Qualitätssicherung

- Haupt-README sowie die Modul-READMEs von LMNB Station und LMNB Übersicht dokumentieren die neue interne Visualisierungsstruktur.
- Die READMEs von LMNB API und LMNB Konfigurator wurden geprüft; deren Struktur und Funktionsumfang sind von der Auslagerung nicht betroffen.
- Die automatische Strukturprüfung kontrolliert nun die eingebundenen Traits, HTML-Vorlagen sowie CSS- und JavaScript-Assets.

## [1.27] - 2026-07-23

### Hinzugefügt

- Frei wählbarer historischer Zeitraum in der interaktiven Kachel der LMNB-Station.
- Eingabefelder für Start- und Enddatum sowie die jeweilige Stunde.
- Wählbare Aggregation als Stunden-, Tages-, Monats- oder Jahreswerte.
- Persistente Speicherung des zuletzt verwendeten freien Zeitraums je Stationsinstanz; automatische Verlaufsaktualisierungen verwenden diese Auswahl weiter.
- API-Abfrage über `timespan=custom` mit den verschachtelten Parametern `start[date]`, `start[hour]`, `end[date]` und `end[hour]`.

### Geändert

- Die Zeitraumwahl enthält zusätzlich die Schaltfläche **Frei** und zeigt bei deren Auswahl ein responsives Eingabeformular.
- Stundenwerte sind pro freiem Abruf auf 366 Tage begrenzt, um übermäßig große API-Antworten zu vermeiden. Tages-, Monats- und Jahreswerte bleiben über den verfügbaren Stationszeitraum abrufbar.
- Der Verlaufscache speichert die verwendete Periodendefinition; vorhandene ältere Cache-Daten bleiben abwärtskompatibel lesbar.

### Dokumentation und Qualitätssicherung

- Haupt-README und README der LMNB-Station wurden um Bedienung, API-Parameter, Persistenz und Abrufgrenzen des freien Zeitraums ergänzt.
- Die READMEs von LMNB API, LMNB Konfigurator und LMNB Übersicht wurden geprüft; deren Funktionsumfang ändert sich durch die Stationskachel nicht.
- Die Strukturprüfung kontrolliert zusätzlich die Aktionsverarbeitung und Dokumentation des frei wählbaren Zeitraums.


## [1.26] - 2026-07-23

### Behoben

- Der vollständige Entwicklungsstand von `LMNB Station` wurde nach der Repository-Reparatur wiederhergestellt. Im tatsächlich veröffentlichten `dev`-Branch war noch eine ältere Stationsimplementierung ohne `StationInfoHtml` enthalten.
- Die Webinhalt-Variable `StationInfoHtml` wird wieder unabhängig vom API-Cache unmittelbar während `ApplyChanges()` registriert und zunächst mit einem Platzhalter befüllt.
- Die vollständige modulspezifische README der LMNB-Station ersetzt wieder die versehentlich verbliebene Generator-Vorlage.

### Qualitätssicherung

- Die Strukturprüfung kontrolliert nun zusätzlich, dass die LMNB-Station die Stationsinformationskarte im Modulcode registriert und in ihrer README dokumentiert. Damit fällt ein erneuter Rückfall auf einen älteren Stationsstand bereits vor dem Push auf.

### Dokumentation

- Haupt-README und README der LMNB-Station wurden gegen den wiederhergestellten Funktionsstand geprüft. Die READMEs der drei übrigen Module wurden ebenfalls kontrolliert; dort waren keine Änderungen erforderlich.


## [1.25] - 2026-07-23

### Behoben

- Der versehentlich mit Dateien der Repository-Wurzel überschriebene Ordner `LMNB Uebersicht` wurde vollständig auf den letzten funktionsfähigen Modulstand zurückgesetzt.
- `module.php`, `module.json`, `form.json`, `locale.json` und die modulspezifische `README.md` der Übersicht sind wieder an der vorgesehenen Stelle vorhanden.
- Fremde Root-Dateien und verschachtelte Modulordner wurden aus `LMNB Uebersicht` entfernt.

### Qualitätssicherung

- Die Strukturprüfung erwartet nun ausdrücklich die vier Modulordner der Library.
- Sie erkennt zusätzlich Repository-Dateien, Hilfsordner oder weitere LMNB-Module, die versehentlich in einen Modulordner kopiert wurden.

### Dokumentation

- Haupt-README und README der LMNB-Übersicht wurden um die erweiterte Strukturprüfung ergänzt.
- Die READMEs von LMNB API, LMNB Konfigurator und LMNB Station wurden geprüft; ihr Funktionsumfang ist von der Wiederherstellung nicht betroffen.


## [1.24] - 2026-07-23

### Behoben

- Der Ordner für die automatische Strukturprüfung wurde von `tests` in `.tests` umbenannt. Symcon interpretiert den ausgeblendeten Hilfsordner dadurch nicht mehr als vermeintlichen Modulordner.
- Die GitHub Action ruft die Strukturprüfung nun unter `.tests/validate_structure.py` auf.

### Dokumentation

- Die Haupt-README beschreibt den ausgeblendeten Prüfordner und dessen Zweck.
- Alle vier Modul-READMEs wurden auf notwendige Folgeänderungen geprüft; dort waren keine inhaltlichen Anpassungen erforderlich.


## [1.23] - 2026-07-23

### Behoben

- Alle vier Moduldeskriptoren `module.json` wurden ausdrücklich neu geschrieben und mit einer gültigen Dokumentations-URL versehen. Dadurch werden sie beim nächsten Commit sicher erneut in das Repository übernommen.
- Die fehlerhafte Ignore-Regel für `LMNB Uebersicht/README.md` wurde entfernt.

### Qualitätssicherung

- Eine automatische Strukturprüfung kontrolliert `library.json`, das Vorhandensein von `module.php` und `module.json` in jedem Modulordner, gültige und eindeutige GUIDs sowie unerlaubte Moduldateien im Hauptverzeichnis.
- Die bestehende GitHub Action führt diese Prüfung vor der Aktualisierung der Bibliotheksmetadaten aus.

### Dokumentation

- Haupt-README und README der LMNB-Übersicht wurden um Hinweise zur validierten Repository-Struktur ergänzt.
- Die READMEs von LMNB API, LMNB Konfigurator und LMNB Station wurden gegen den unveränderten Funktionsumfang geprüft.

## [1.22] - 2026-07-23

### Behoben

- Feste Statusvariablen der LMNB-Station, insbesondere die Webinhalt-Variable `StationInfoHtml`, werden nun bei jedem `ApplyChanges()` unabhängig vom bereits gefüllten Stations- und Komponenten-Cache registriert.
- Bei einer noch ausstehenden Parent-Initialisierung wird die Stationsinformationskarte sofort mit einem Platzhalter angelegt und nach erfolgreichem Laden der Metadaten automatisch aktualisiert.
- Die optionale Webinhalt-Variable `HistoryHtml` wird bei aktivierter Verlaufsfunktion ebenfalls bereits während `ApplyChanges()` angelegt und ist nicht mehr von vorhandenen Stationsmetadaten abhängig.

### Bereinigt

- Veraltete Kopien von `module.php`, `module.json`, `form.json` und `locale.json` des Übersichtsmoduls im Hauptverzeichnis wurden entfernt. Sie duplizierten die Modul-GUID der regulären `LMNB Uebersicht` und enthielten einen älteren Entwicklungsstand.

### Dokumentation

- Haupt-README und README der LMNB-Station erläutern die cache-unabhängige Variablenanlage und den anfänglichen Platzhalter der Stationsinformationskarte.
- Die READMEs von LMNB API, LMNB Konfigurator und LMNB Übersicht wurden auf notwendige Folgeänderungen geprüft; dort waren keine inhaltlichen Anpassungen erforderlich.

## [1.21] - 2026-07-23

### Hinzugefügt

- Responsive Stationsinformationskarte als neue Webinhalt-Variable `StationInfoHtml` in der LMNB-Station.
- Gemeinsame Darstellung von Stationsname, Stationscode, EU-Code, Adresse, Messbeginn, Stationstyp und – sofern von der API geliefert – geografischen Koordinaten.
- Klare Kennzeichnung aktiver und archivierter Stationen.
- Zusammenfassender Messwertstatus mit letztem Messzeitpunkt, maximalem Messwertalter, letzter erfolgreicher Aktualisierung und fehlenden Komponenten.
- Übersicht aller öffentlichen aktiven Messkomponenten mit Einheit und verfügbaren Messperioden.
- Detailkarten der für den regelmäßigen Stundenabruf ausgewählten Komponenten mit aktuellem Wert, Messzeitpunkt, Alter und komponentenbezogenem Status.

### Geändert

- Die Stationsinformationskarte wird nach Änderungen des Stationsstatus, des Datenstatus und nach erfolgreichen Aktualisierungen automatisch neu aufgebaut.
- Technische interne Komponenten bleiben auch in der Stationsinformationskarte ausgefiltert.
- Haupt-README und README der LMNB-Station wurden um Darstellung, Einbindung und Inhalt der Stationsinformationskarte ergänzt; die übrigen Modul-READMEs wurden auf erforderliche Folgeänderungen geprüft.


## [1.20] - 2026-07-22

### Hinzugefügt

- Zweite konfigurierbare prozentuale Warnstufe für zulässige jährliche Überschreitungszahlen; Standardwert 90 Prozent.
- Eigene Eskalationsstufe, wenn nur noch die konfigurierte Zahl zulässiger Überschreitungen verbleibt; Standardwert drei Fälle.
- Vier klar getrennte Warnstufen: Annäherung, kritische Annäherung, vollständig ausgeschöpft und überschritten.

### Geändert

- Die bisherige Prozentgrenze bleibt als erste Annäherungsstufe erhalten und liegt standardmäßig bei 80 Prozent.
- Beim Erreichen der zweiten Prozentgrenze oder der Restanzahl wird erneut benachrichtigt, bevor das Jahreskontingent vollständig ausgeschöpft ist.
- Haupt-README und README der LMNB-Übersicht wurden um die gestufte Überschreitungswarnung und die neue Eigenschaft `ExceedanceCriticalPercent` ergänzt.


## [1.19] - 2026-07-22

### Dokumentation

- Alle vier modulspezifischen README-Dateien wurden gegen den aktuellen Implementierungsstand geprüft und ergänzt.
- Die Haupt-README verweist nun ausdrücklich auf die Dokumentation von **LMNB API**, **LMNB Konfigurator**, **LMNB Station** und **LMNB Übersicht**.
- Der API-Splitter dokumentiert die von den einzelnen Kindmodulen verwendeten Befehle.
- Stations- und Übersichtsmodul beschreiben ihre Konfigurationsbereiche sowie die für die Visualisierung vorgesehenen Instanz- und Webinhalt-Objekte.
- Der Konfigurator erläutert die Abgrenzung zwischen Stationsanlage und separat anzulegender Berliner Übersicht.


## [1.18] - 2026-07-22

### Hinzugefügt

- Konfigurierbare LQI- und Überschreitungswarnungen in der LMNB-Übersicht.
- LQI-Warnstufe von 1 bis 6 mit optionaler Benachrichtigung ausschließlich bei Verschlechterungen innerhalb des Warnbereichs.
- Annäherungswarnung für zulässige jährliche Überschreitungszahlen anhand eines prozentualen Ausschöpfungsgrades und/oder einer verbleibenden Restanzahl.
- Getrennte Warnstufen für vollständig ausgeschöpfte und bereits überschrittene Jahreskontingente.
- Zustandsorientierte Push-Benachrichtigungen über eine auswählbare Kachelvisualisierung mit optionalem Sprungziel, Erinnerungsintervall und Entwarnung.
- Neue Statusvariablen `WarningActive`, `ActiveWarningCount`, `WarningDetails` und `LastWarning` in der LMNB-Übersicht.
- Testfunktion für die Benachrichtigungskonfiguration der Übersicht.

### Geändert

- Eine LQI-Meldung wird beim erstmaligen Erreichen der Warnstufe sowie bei einer weiteren Verschlechterung ausgelöst. Verbesserungen innerhalb des Warnbereichs können optional ebenfalls gemeldet werden.
- Überschreitungswarnungen werden erst bei Aktivierung oder beim Wechsel in eine höhere Stufe erneut gesendet; unveränderte Zustände erzeugen nur bei konfiguriertem Erinnerungsintervall weitere Meldungen.
- Warnungszustände werden nur nach einem erfolgreichen Gesamtabruf neu bewertet, damit vorübergehende API-Fehler keine falsche Entwarnung auslösen.


## [1.17] - 2026-07-22

### Hinzugefügt

- Responsiver Komponenten- und Schadstoffkatalog in der LMNB-Übersicht.
- Zusammenführung der Kernkomponenten aus `/api/cores` mit Einheiten, Messperioden und verfügbaren Messreihen aus `/api/components`.
- Getrennte Darstellung der vom Modul unterstützten Luftschadstoffe und weiterer von der API gelieferter Messkomponenten.
- Kartenansicht mit Kerncode, Formel/Kurzbezeichnung, Beschreibung, Einheit, Messperioden, Aktiv-/Archivstatus und aufklappbarer Liste der Messreihen.
- Neue Statusvariablen `ComponentCatalogHtml` und `ComponentCatalogDataTime`.

### Geändert

- Die LMNB-Übersicht lädt Komponenten- und Kernkomponentenmetadaten gemeinsam mit den übrigen Übersichtsdaten.
- Hauptdokumentation und Modulbeschreibung wurden um den Komponenten- und Schadstoffkatalog ergänzt.


## [1.16] - 2026-07-22

### Hinzugefügt

- Benutzerdefinierte Warnungen in der LMNB-Station auf Basis des vorhandenen Datenstatus und eigener Schadstoffgrenzwerte.
- Konfigurierbare Push-Benachrichtigungen über eine ausgewählte Symcon-Kachelvisualisierung mit optionalem Sprungziel.
- Getrennte Warnoptionen für verzögerte Messwerte, fehlende Messwerte und gestörte API-Abrufe.
- Individuelle Obergrenze und Hysterese je ausgewählter Messkomponente.
- Optionale Wiederholung weiterhin aktiver Warnungen sowie Entwarnung, sobald alle Warnzustände aufgehoben sind.
- Neue Statusvariablen `WarningActive`, `ActiveWarningCount`, `WarningDetails` und `LastWarning`.
- Testfunktion für die konfigurierte Push-Benachrichtigung.

### Geändert

- Grenzwertwarnungen werden nur anhand gültiger Komponentenstände neu bewertet. Bei einem vorübergehenden Abruffehler bleibt eine bereits aktive Grenzwertwarnung bestehen, bis wieder ein gültiger Messwert vorliegt.
- Benachrichtigungen werden zustandsorientiert versendet und nicht bei jedem Aktualisierungszyklus erneut ausgelöst. Das optionale Wiederholungsintervall kann dieses Verhalten gezielt ergänzen.
- Warnungen werden zusätzlich im Symcon-Log dokumentiert; ohne ausgewählte Kachelvisualisierung bleiben Statusvariablen und Logeintrag funktionsfähig.

## [1.15] - 2026-07-22

### Hinzugefügt

- Komponentenbezogene Messwert-Aktualitäts- und Störungserkennung in der LMNB-Station.
- Konfigurierbare Zeitgrenze `StaleAfterMinutes`; standardmäßig gelten Messwerte nach 180 Minuten als verzögert.
- Neue Statusvariablen `DataStatus`, `DataCurrent`, `MeasurementFault`, `LastMeasurementAge` und `MissingComponents` mit nativen Symcon-Darstellungen.
- Minütliche Neubewertung des maximalen Messwertalters, auch wenn der zyklische API-Abruf deaktiviert ist.
- Zwischenspeicherung des letzten bekannten Messzeitpunkts je ausgewählter Komponente.

### Geändert

- Ein erfolgreicher API-Abruf ohne numerischen Wert wird nicht mehr pauschal als Modul-Kommunikationsfehler behandelt, sondern als teilweise oder vollständig fehlender Messwert ausgewiesen.
- Numerische Nullwerte bleiben gültige Messwerte; `null`, fehlende und nicht numerische Werte werden als fehlend erkannt.
- Der Status „Verzögert“ und die Störungsvariable werden erst gesetzt, wenn mindestens der jeweils letzte Wert einer ausgewählten Komponente die konfigurierte Altersgrenze überschreitet. Ein aktueller Wert einer anderen Komponente kann dies nicht verdecken.
- Bei API-Fehlern bleiben vorhandene Messwerte und deren letzte Zeitstempel erhalten; der Datenstatus weist den Abruffehler separat aus.


## [1.14] - 2026-07-22

### Hinzugefügt

- Interaktive HTML-SDK-Kachel für historische Messwertverläufe der LMNB-Station.
- Direkte Zeitraumwahl zwischen 24 Stunden, 7 Tagen, 31 Tagen, aktuellem Monat sowie Monats- und Jahreswerten seit Aufzeichnungsbeginn.
- Responsive Schaltflächenleiste mit Auswahlfeld für schmale Darstellungen und sichtbarem Ladezustand.
- Die zuletzt in der Kachel gewählte Zeitspanne wird instanzbezogen gespeichert und auch vom Verlaufstimer weiterverwendet.

### Behoben

- Die interaktive Stationskachel reserviert oberhalb ihres Inhalts den Bereich der nativen Symcon-Kachelüberschrift. Eigene Überschrift und Zeitraumwahl werden dadurch nicht mehr von der Symcon-Titelleiste überdeckt und bleiben bedienbar.
- Mausrad- und Touch-Scrollbewegungen bleiben innerhalb der interaktiven Stationskachel gekapselt, solange dort weiterer Inhalt in Bewegungsrichtung vorhanden ist. Am oberen beziehungsweise unteren Ende wird die Scrollbewegung wieder an die übergeordnete Symcon-Seite weitergegeben.

### Geändert

- `HistoryPreset` bleibt der konfigurierte Standardzeitraum; Änderungen daran setzen die Laufzeitauswahl der Kachel gezielt auf den neuen Standard zurück.
- Die bisherige Webinhalt-Variable `HistoryHtml` bleibt als statische, abwärtskompatible Darstellung erhalten.
- Fehlgeschlagene Zeitraumwechsel belassen die zuletzt verfügbaren Daten in der Kachel und zeigen einen Hinweis an.


## [1.13] - 2026-07-22

### Hinzugefügt

- Berlinweiter Schadstoffvergleich in der LMNB-Übersicht als responsive Webinhalt-Variable.
- Konfigurierbare Auswahl von PM10, PM2,5, NO₂, O₃, CO, NO, NOₓ, SO₂, Benzol, Toluol und EBC; PM10, PM2,5, NO₂ und O₃ sind standardmäßig aktiviert.
- Je Schadstoff werden der jüngste Stundenwert aller aktiven Stationen, der höchste und niedrigste Wert, der Berliner Mittelwert sowie eine vollständige absteigende Stationsrangliste angezeigt.
- Stationskarten zeigen Messwert, Einheit, individuellen Messzeitpunkt, Abweichung vom Berliner Mittelwert und einen relativen Vergleichsbalken.
- Schadstoffe ohne auswertbare aktuelle Stundenwerte werden dynamisch aus der Ranglistenansicht ausgeblendet und separat benannt.


## [1.12] - 2026-07-22

### Behoben

- Die LMNB-Station kommuniziert in `ApplyChanges()` und beim Aufbau des Konfigurationsformulars nicht mehr direkt mit dem API-Splitter. Die Initialisierung erfolgt nach `IPS_KERNELSTARTED`, `FM_CONNECT` beziehungsweise `IM_CONNECT` zeitversetzt über einen eigenen Timer.
- Während Kernelstart und Repository-/Modulupdates wird dadurch nicht mehr auf eine noch nicht verfügbare Parent-Schnittstelle zugegriffen.
- Historische SVG-Diagramme verwenden vollständig namespacete CSS-Klassen sowie explizite Inline-Attribute für Linie, Raster und Achsen. Dadurch können Symcon-Stile die Verlaufslinie nicht mehr füllen oder anderweitig verfälschen.
- Das Konfigurationsformular nutzt ausschließlich zwischengespeicherte Stationsmetadaten und wird nach erfolgreicher verzögerter Initialisierung automatisch neu geladen.


## [1.11] - 2026-07-22

### Behoben

- SVG-Koordinaten der historischen Diagramme werden unabhängig von der Server-Ländereinstellung mit Dezimalpunkt erzeugt; dadurch entstehen unter deutscher Locale keine fehlerhaften Zickzack-Kurven mehr.
- Das Konfigurationsformular verwendet während eines Modulupdates vorhandene Stations- und Komponentenmetadaten aus dem Cache und löst keine sichtbare Interface-Warnung mehr aus.
- Historische Diagramme erhalten mehr Mindestbreite, eine klarere Linienführung, dezente Rasterlinien und eine Markierung des jüngsten Messpunkts.


## [1.10] - 2026-07-22

### Hinzugefügt

- Optionale historische Messwertverläufe in der LMNB-Station.
- Responsive Webinhalt-Darstellung mit separater Grafik je Messkomponente.
- Voreinstellungen für 24 Stunden, 7 Tage, 31 Tage, den aktuellen Monat sowie Monats- und Jahreswerte seit Aufzeichnungsbeginn.
- Eigene Komponentenauswahl und separates Aktualisierungsintervall für historische Werte.
- Kennzahlen für aktuellen, minimalen, mittleren und maximalen Wert sowie den ausgewerteten Zeitraum.
- Transparenter Hintergrund und automatische Anpassung an helle und dunkle Visualisierungen.
- Historische Verläufe können auch für inaktive Stationen abgerufen werden, sofern die API Daten bereitstellt.

## [1.9] - 2026-07-22

### Geändert

- Stationskarten werden innerhalb jeder Schadstoff-/Grenzwertgruppe absteigend nach der Anzahl der Überschreitungen sortiert.
- Bei identischer Überschreitungszahl erfolgt die Sortierung nach Stationsname.
- Die bestehende Trennung nach Schadstoff, Bewertungszeitraum und Grenz-/Zielwert bleibt erhalten.

## [1.8] - 2026-07-22

### Geändert

- Stationskarten der Überschreitungsübersicht zeigen den vollständigen Stationsnamen aus der API, beispielsweise `085 Friedrichshagen`, statt nur der Stationsnummer.
- Die Verarbeitung der Stationsmetadaten wurde von der allgemeinen Messdaten-Normalisierung getrennt, damit Listenfelder wie `lqis` nicht fälschlich als verschachtelte Datensätze behandelt werden.

## [1.7] - 2026-07-22

### Geändert

- Überschreitungsübersicht verständlich nach Schadstoff, Bewertungszeitraum und Grenz-/Zielwert gruppiert.
- Schwellenwerte werden mit der passenden Konzentrationseinheit dargestellt.
- Überschreitungszahlen werden ausdrücklich als Stunden- oder Tageszählwerte erläutert und nicht mehr mit Konzentrationsmesswerten verwechselt.
- Stationskarten zeigen erfasste Fälle sowie die verbleibende oder überschrittene zulässige Jahresanzahl.
- Messreihen mit dem Wert `0` werden in der HTML-Übersicht als ausgeblendete Nullwerte erklärt.

## [1.6] - 2026-07-22

### Hinzugefügt

- Responsive Webinhalt-Variable für veröffentlichte Meldungen.
- Responsive Webinhalt-Variable für Überschreitungszahlen mit Kennzahlen, Statuskarten und Fortschrittsanzeigen.
- Transparenter Hintergrund sowie automatische Anpassung an helle und dunkle Visualisierungen.
- Sichere HTML-Aufbereitung mit maskierten Inhalten und anklickbaren HTTP-/HTTPS-Links.

## [1.5] - 2026-07-22

### Hinzugefügt

- Übernahme der aktuell veröffentlichten Meldungen aus `/api/alerts` in die LMNB-Übersicht.
- Aufbereitung von HTML-Meldungstexten als lesbarer Text unter Erhalt von HTTP-Links.
- Auswertung der kumulierten Überschreitungszahlen aus `/api/exceeds/data`.
- Vergleich mit den aktiven Definitionen und zulässigen Überschreitungszahlen aus `/api/exceeds`.
- Separate Anzeige von Stationen und Messreihen mit Überschreitungen sowie bereits überschrittenen zulässigen Höchstzahlen.

### Geändert

- Dokumentation der LMNB-Übersicht und Haupt-README um Meldungen und Kurzzeit-Ziel- und Grenzwerte erweitert.

## [1.3] - 2026-07-22

### Geändert

- Abgewählte Messwertvariablen der Stationsinstanz bleiben erhalten und werden nicht mehr aktualisiert.
- Erhaltene Variablen können einzeln über eine bestätigungspflichtige Aktion gelöscht werden.
- Beschriftungen und Dokumentation wurden an das selbstbestimmte Variablenmanagement angepasst.

## [1.2] - 2026-07-22

### Hinzugefügt

- Zentrales Changelog für die Library.
- Vollständige Installations-, Architektur- und Nutzungshinweise in der Hauptdokumentation.
- Einheitlich aufgebaute Dokumentationen für API-Splitter, Konfigurator, Station und Übersicht.
- Dokumentation der automatischen Versions-, Build- und Datumsverwaltung durch GitHub Actions.

### Geändert

- Modulbeschreibungen, Statuscodes, öffentliche Funktionen und Statusvariablen wurden an den aktuellen Implementierungsstand angeglichen.
- Entwicklungs- und Testablauf mit GitHub Desktop wurde dokumentiert.

## [1.1] - 2026-07-22

### Hinzugefügt

- Automatische Aktualisierung von `version`, `build` und `date` in `library.json` bei Quell-Commits auf `dev`.
- API-Splitter für die öffentliche Berliner Luftdaten-API.
- Konfigurator zum Anzeigen und Anlegen von Messstationen.
- Optionaler Filter für inaktive und historische Stationen.
- Stationsmodul mit auswählbaren Messkomponenten und zyklischer Aktualisierung.
- Berliner LQI-Übersicht mit höchstem Index, bestimmenden Komponenten und Verteilung der Stationen auf die LQI-Stufen.
- Automatische Reaktion der Kindmodule auf das Verbinden und Trennen des API-Splitters.

### Geändert

- Sämtliche Module basieren auf `IPSModuleStrict` und setzen Symcon 8.1 voraus.
- Statusvariablen verwenden ausschließlich native Symcon-Darstellungen; klassische Variablenprofile werden nicht angelegt.
- Statische Konfigurationselemente wurden in die jeweiligen `form.json`-Dateien ausgelagert.
- Datenfluss zwischen API-Splitter und Kindmodulen wurde vereinheitlicht und abgesichert.

### Behoben

- Kompatibilitätsprobleme beim nachträglichen Verbinden neuer Instanzen mit dem API-Splitter.
- Verarbeitung der verschachtelten Antwortstruktur von `/lqis/data`.
- Fehlerhafte Status-Icons und fehlende Datenflussdefinitionen.
- Ungültige oder nicht verbundene Parent-Instanzen werden ohne PHP-Warnungen behandelt.

## [1.0] - 2026-07-20

### Hinzugefügt

- Grundgerüst der Library mit den Modulen `LMNB API`, `LMNB Konfigurator`, `LMNB Station` und `LMNB Uebersicht`.
- Grundlegende Modul- und Library-Metadaten.
