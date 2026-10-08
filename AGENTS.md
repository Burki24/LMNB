# Projektregeln für LMNB

Vor Änderungen zuerst `../SymconDevelopment/AGENTS.md`,
`../SymconDevelopment/ARCHITECTURE.md`, die dort genannten Prinzipien und
die auf die Aufgabe bezogenen Standards lesen. Projektkontext und Verträge
stehen in `README.md` und den README-Dateien der betroffenen Module.

Konfigurierte fremde Symcon-Variablen werden ausschließlich durch ihre
Variablen-ID identifiziert; Namen und Pfade sind keine Ersatzschlüssel.
Es gilt `../SymconDevelopment/standards/SOURCE_VARIABLE_IDENTITY.md`.
Stationscodes und Messkomponenten der Berliner API sind externe fachliche
Kennungen, die Idents selbst erzeugter Messwertvariablen Modulschlüssel –
beide sind von der Identität einer konfigurierten Symcon-Quelle zu unterscheiden.

Vor Änderungen Arbeitsbaum, API-/Datenflussverträge und Tests prüfen.
`libs/helper` enthält synchronisierte Kopien und wird nicht lokal geändert.
Kein installiertes Modul ändern und keinen Commit, Push oder Release ohne
ausdrücklichen Auftrag auslösen.
