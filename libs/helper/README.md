# Vendored Symcon Module Helpers

Die Dateien in diesem Verzeichnis stammen aus dem gemeinsamen Repository
[`Burki24/Symcon_ModuleHelper`](https://github.com/Burki24/Symcon_ModuleHelper).

| Datei | Upstream-Version | SHA-256 |
| --- | --- | --- |
| `ConfigurationFormHelper.php` | 1.0.0 | `fa87dd4c67f43a3838fe87110387e4c1a1b98685c13403eeb52c189246045678` |
| `DataFlowHelper.php` | 1.0.0 | `4c25828b283367692d0db1631d2b7d71ba6012883798bc5ffddb8f2d551d6dfb` |
| `DateHelper.php` | 1.0.0 | `feee6f0260ac33bb87027ecb461e23007edfdc22aeff9c44369ca03e76f80fae` |
| `HttpResponseHelper.php` | 1.1.0 | `be4fae4c23f757ab462237d8e74d2a9dca1b504937ed4d4b51c7ff76004cf1cd` |
| `IPSViewHTMLPageHelper.php` | 1.0.0 | `5cbe377be2277d40f20599d6b52dc4e0d631c03b54d3b8e14da5c9c6f48d9325` |
| `IPSViewStyleHelper.php` | 1.2.0 | `290b564748719297cc3686463c03622e820c8c28afbcbc832198014811fcb601` |
| `ParentConnectionHelper.php` | 1.0.0 | `d4f01dee721aa32e64410979ca15b2795a0fcc59c0232c0ad69e4702d9ff573c` |
| `VariableHelper.php` | 1.2.0 | `43b205a2ca87553a3a59a9e94f1c5c72fc4643cebedb080a9706139d98b30624` |
| `VariablePresentationHelper.php` | 2.0.0 | `ce620078e72bcbffed1adfdd02e8f64baf5f2b2e8e1531e3bb1ae7b32b390fb8` |
| `VisualizationAssetHelper.php` | 1.0.0 | `1693b2399bcf95d270a6d9a01df6534caad906497bd4ba9489916a951abaffcc` |
| `VisualizationThemeHelper.php` | 1.0.0 | `81ca4cdeac42ac97cecdb73305e9f68597a6037b1d50b843df11900c96c48dbf` |

`IPSViewStyleHelper.php` bringt zusätzlich seine transitive Abhängigkeit
`HelperTranslationHelper.php` und den zentralen Übersetzungskatalog
`translations/IPSViewStyleHelper.json` mit. Diese Dateien werden gemeinsam mit
dem Stil-Helper synchronisiert und sind keine eigenen Consumer-Abonnements.

Die Kopien werden bewusst mit der Library ausgeliefert; zur Laufzeit besteht keine externe Abhängigkeit.
