# Luftmessnetz Berlin LMNB

Symcon-Library für die öffentliche API des Berliner Luftgütemessnetzes. Die Library setzt Symcon ab Version 8.1 voraus, verwendet durchgehend `IPSModuleStrict` und native Variablen-Darstellungen ohne klassische Profile.

Folgende Module beinhaltet das Luftmessnetz Berlin LMNB Repository:

- __LMNB Api__ ([Dokumentation](LMNB%20Api))
	Zentrale REST-Schnittstelle zur öffentlichen API des Berliner Luftgütemessnetzes.

- __LMNB Konfigurator__ ([Dokumentation](LMNB%20Konfigurator))
	Listet die verfügbaren Messstationen auf und legt Stationsinstanzen an.

- __LMNB Station__ ([Dokumentation](LMNB%20Station))
	Liest ausgewählte aktuelle Stundenwerte einer Messstation aus und stellt sie mit nativen Symcon-Darstellungen bereit.

- __LMNB Uebersicht__ ([Dokumentation](LMNB%20Uebersicht))
	Fasst den aktuellen Berliner Luftqualitätsindex aller verfügbaren Messstationen zusammen.

## Installation

Die Library kann über die Symcon-Modulverwaltung mit folgender Repository-URL installiert werden:

```text
https://github.com/Burki24/IPS_LMNB
```

Für die Entwicklung wird der Branch `dev` verwendet.
