<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/helper/DebugFlowHelper.php';

use Burki24\SymconModuleHelper\ConfigurationFormHelper;
use Burki24\SymconModuleHelper\DateHelper;

require_once __DIR__ . '/../libs/helper/ConfigurationFormHelper.php';
require_once __DIR__ . '/../libs/helper/DateHelper.php';
require_once __DIR__ . '/../libs/module/LMNBModuleSupport.php';

class LMNBKonfigurator extends IPSModuleStrict
{
    use LMNBDebugSupport;

    use LMNBApiClientSupport;
    use DateHelper;
    use ConfigurationFormHelper;

    private const DATA_ID_REQUEST = '{557422BE-DD43-4EFC-B878-BD306B54760C}';
    private const API_MODULE_ID = '{A2F92398-74FD-4796-888A-64C2837EC5BE}';
    private const STATION_MODULE_ID = '{47CCEF47-7875-4D72-85B2-525F2E707065}';

    private const STATUS_API_ERROR = 200;
    private const STATUS_INVALID_RESPONSE = 201;
    private const STATUS_PARENT_MISSING = 202;

    private const TIMER_PARENT_CONNECTION = 'ParentConnection';
    private const PARENT_CONNECTION_DELAY_MS = 500;

    /**
     * Create
     *
     * Initialisiert die Modulinstanz.
     *
     * Registriert Eigenschaften, Attribute, Timer und weitere Ressourcen, die das Modul für den Betrieb benötigt.
     *
     * @return void Kein Rückgabewert
     *
     * @see \IPSModule::Create()
     * @throws \Throwable Unveränderte Weitergabe einer Ausnahme des ursprünglichen Ablaufs
     */
    public function Create(): void
    {
        $debugFlowResult = null;
        $debugFlowFailed = false;
        $this->DebugFlowStart(__FUNCTION__, __LINE__);
        try {
            parent::Create();

            $this->RegisterPropertyBoolean('ShowInactiveStations', false);

            $this->RegisterTimer(
                self::TIMER_PARENT_CONNECTION,
                0,
                'IPS_ApplyChanges($_IPS["TARGET"]);'
            );
        } catch (\Throwable $debugFlowException) {
            $debugFlowFailed = true;
            $this->DebugFlowException(__FUNCTION__, __LINE__, $debugFlowException);
            throw $debugFlowException;
        } finally {
            $this->DebugFlowEnd(__FUNCTION__, __LINE__, $debugFlowResult, $debugFlowFailed, true);
        }
    }

    /**
     * MessageSink
     *
     * Verarbeitet registrierte Symcon-Systemmeldungen.
     *
     * Reagiert auf Kernel- und Verbindungsereignisse und passt Timer sowie Modulstatus entsprechend an.
     *
     * @param int $TimeStamp Zeitstempel der Symcon-Nachricht
     * @param int $SenderID Objekt-ID des Absenders
     * @param int $Message Symcon-Nachrichtencode
     * @param array $Data Zusatzdaten der Symcon-Nachricht
     *
     * @return void Kein Rückgabewert
     *
     * @see \IPSModule::MessageSink()
     * @throws \Throwable Unveränderte Weitergabe einer Ausnahme des ursprünglichen Ablaufs
     */
    public function MessageSink(int $TimeStamp, int $SenderID, int $Message, array $Data): void
    {
        $debugFlowResult = null;
        $debugFlowFailed = false;
        $this->DebugFlowStart(__FUNCTION__, __LINE__, ['Quelle' => $SenderID, 'Nachricht' => $Message]);
        try {
            switch ($Message) {
                case FM_CONNECT:
                    $this->DebugFlowEvent(__FUNCTION__, __LINE__, 'AKTION', 'Verbindung zum LMNB-API-Parent hergestellt.', []);
                    $this->SetTimerInterval(self::TIMER_PARENT_CONNECTION, self::PARENT_CONNECTION_DELAY_MS);
                    break;

                case FM_DISCONNECT:
                    $this->DebugFlowEvent(__FUNCTION__, __LINE__, 'AKTION', 'Verbindung zum LMNB-API-Parent getrennt; Abrufe werden ausgesetzt.', []);
                    $this->SetTimerInterval(self::TIMER_PARENT_CONNECTION, 0);
                    $this->SetStatus(self::STATUS_PARENT_MISSING);
                    break;
            }
        } catch (\Throwable $debugFlowException) {
            $debugFlowFailed = true;
            $this->DebugFlowException(__FUNCTION__, __LINE__, $debugFlowException);
            throw $debugFlowException;
        } finally {
            $this->DebugFlowEnd(__FUNCTION__, __LINE__, $debugFlowResult, $debugFlowFailed, true);
        }
    }

    /**
     * ApplyChanges
     *
     * Übernimmt die aktuelle Instanzkonfiguration.
     *
     * Aktualisiert nach Konfigurationsänderungen den Modulzustand, die Timer, Variablen und Verbindungen.
     *
     * @return void Kein Rückgabewert
     *
     * @see \IPSModule::ApplyChanges()
     * @throws \Throwable Unveränderte Weitergabe einer Ausnahme des ursprünglichen Ablaufs
     */
    public function ApplyChanges(): void
    {
        $debugFlowResult = null;
        $debugFlowFailed = false;
        $this->DebugFlowStart(__FUNCTION__, __LINE__);
        try {
            parent::ApplyChanges();

            $this->RegisterMessage($this->InstanceID, FM_CONNECT);
            $this->RegisterMessage($this->InstanceID, FM_DISCONNECT);
            $this->SetTimerInterval(self::TIMER_PARENT_CONNECTION, 0);

            $this->SetStatus($this->HasParent() ? IS_ACTIVE : self::STATUS_PARENT_MISSING);
        } catch (\Throwable $debugFlowException) {
            $debugFlowFailed = true;
            $this->DebugFlowException(__FUNCTION__, __LINE__, $debugFlowException);
            throw $debugFlowException;
        } finally {
            $this->DebugFlowEnd(__FUNCTION__, __LINE__, $debugFlowResult, $debugFlowFailed, true);
        }
    }

    /**
     * GetCompatibleParents
     *
     * Liefert die kompatiblen Parent-Module.
     *
     * Erzeugt die von Symcon erwartete JSON-Beschreibung für den zulässigen Datenfluss zum LMNB-API-Splitter.
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     * @throws \Throwable Unveränderte Weitergabe einer Ausnahme des ursprünglichen Ablaufs
     */
    public function GetCompatibleParents(): string
    {
        $debugFlowResult = null;
        $debugFlowFailed = false;
        $this->DebugFlowStart(__FUNCTION__, __LINE__);
        try {
            return $debugFlowResult = '{"type":"require","moduleIDs":["' . self::API_MODULE_ID . '"]}';
        } catch (\Throwable $debugFlowException) {
            $debugFlowFailed = true;
            $this->DebugFlowException(__FUNCTION__, __LINE__, $debugFlowException);
            throw $debugFlowException;
        } finally {
            $this->DebugFlowEnd(__FUNCTION__, __LINE__, $debugFlowResult, $debugFlowFailed, false);
        }
    }

    /**
     * GetConfigurationForm
     *
     * Erzeugt das dynamische Konfigurationsformular.
     *
     * Lädt die Formularvorlage, ergänzt Laufzeitdaten und gibt die vollständige JSON-Konfiguration an Symcon zurück.
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     *
     * @see \IPSModule::GetConfigurationForm()
     * @throws \Throwable Unveränderte Weitergabe einer Ausnahme des ursprünglichen Ablaufs
     */
    public function GetConfigurationForm(): string
    {
        $debugFlowResult = null;
        $debugFlowFailed = false;
        $this->DebugFlowStart(__FUNCTION__, __LINE__);
        try {
            try {
                $form = $this->LoadConfigurationForm();
            } catch (Throwable $exception) {
                $this->SetStatus(self::STATUS_INVALID_RESPONSE);
                $this->DebugFlowException(__FUNCTION__, __LINE__, $exception);

                return $debugFlowResult = $this->EncodeConfigurationForm(
                    [
                        'elements' => [
                            [
                                'type'    => 'Label',
                                'caption' => 'The configuration form could not be loaded.'
                            ]
                        ],
                        'actions' => [],
                        'status'  => []
                    ]
                );
            }

            $values = [];
            $message = '';

            if (!$this->HasParent()) {
                $message = $this->Translate('No LMNB API splitter is connected. Please select or create an LMNB API parent instance.');
                $this->SetStatus(self::STATUS_PARENT_MISSING);
            } else {
                $stations = [];
                $existingInstances = [];
                try {
                    $existingInstances = $this->getExistingStationInstances();
                    $stations = $this->requestStations();
                    $this->SetStatus(IS_ACTIVE);
                } catch (UnexpectedValueException $exception) {
                    $message = $exception->getMessage();
                    $this->SetStatus(self::STATUS_INVALID_RESPONSE);
                    $this->DebugFlowEvent(__FUNCTION__, __LINE__, 'FEHLER', 'Anfrage an LMNB-Parent abgelehnt; Verbindung oder Datenformat prüfen.', []);
                } catch (Throwable $exception) {
                    $message = $exception->getMessage();
                    $this->SetStatus(self::STATUS_API_ERROR);
                    $this->DebugFlowException(__FUNCTION__, __LINE__, $exception);
                }
                $values = $this->buildConfiguratorValues($stations, $existingInstances);
            }

            try {
                $this->setConfiguratorValues($form, 'Stations', $values);
            } catch (Throwable $exception) {
                $this->SetStatus(self::STATUS_INVALID_RESPONSE);
                $this->DebugFlowException(__FUNCTION__, __LINE__, $exception);

                return $debugFlowResult = $this->EncodeConfigurationForm(
                    [
                        'elements' => [
                            [
                                'type'    => 'Label',
                                'caption' => 'The configuration form is invalid.'
                            ]
                        ],
                        'actions' => [],
                        'status'  => []
                    ]
                );
            }

            if ($message !== '') {
                $form['elements'][] = [
                    'type'    => 'Label',
                    'caption' => sprintf($this->Translate('The station list could not be loaded: %s'), $message)
                ];
            }

            try {
                return $debugFlowResult = $this->EncodeConfigurationForm($form);
            } catch (Throwable $exception) {
                $this->SetStatus(self::STATUS_INVALID_RESPONSE);
                $this->DebugFlowException(__FUNCTION__, __LINE__, $exception);

                return $debugFlowResult = $this->EncodeConfigurationForm(
                    [
                        'elements' => [
                            [
                                'type'    => 'Label',
                                'caption' => 'The configuration form could not be created.'
                            ]
                        ],
                        'actions' => [],
                        'status'  => []
                    ]
                );
            }
        } catch (\Throwable $debugFlowException) {
            $debugFlowFailed = true;
            $this->DebugFlowException(__FUNCTION__, __LINE__, $debugFlowException);
            throw $debugFlowException;
        } finally {
            $this->DebugFlowEnd(__FUNCTION__, __LINE__, $debugFlowResult, $debugFlowFailed, false);
        }
    }

    /**
     * setConfiguratorValues
     *
     * Setzt die Werte eines Konfigurator-Feldes.
     *
     * Sucht das benannte Configurator-Element im Formular und ersetzt dessen Werte durch die aktuell geladenen
     * Stationsdaten.
     *
     * @param array<string, mixed> $form Konfigurationsformular als Array
     * @param string $name Name des zu verarbeitenden Elements
     * @param list<array<string, mixed>> $values Einträge, die dem Konfigurator-Feld zugewiesen werden
     *
     * @return void Kein Rückgabewert
     *
     * @throws \UnexpectedValueException Wenn geladene Daten nicht der erwarteten Struktur entsprechen
     */
    private function setConfiguratorValues(array &$form, string $name, array $values): void
    {
        foreach ($form['actions'] as &$action) {
            if (!is_array($action) || ($action['name'] ?? null) !== $name) {
                continue;
            }

            if (($action['type'] ?? null) !== 'Configurator') {
                throw new UnexpectedValueException(sprintf('The form field %s is not a Configurator.', $name));
            }

            $action['values'] = $values;
            unset($action);

            return;
        }
        unset($action);

        throw new UnexpectedValueException(sprintf('The Configurator field %s was not found in form.json.', $name));
    }

    /**
     * requestStations
     *
     * Lädt die Messstationen über den LMNB-API-Splitter.
     *
     * Prüft die Parent-Verbindung, fordert die Stationsliste an und stellt sicher, dass die Antwort eine Liste von
     * Stationsdatensätzen enthält.
     *
     * @return list<array<string, mixed>> Aufbereitete Daten in der beschriebenen Struktur
     *
     * @throws \RuntimeException Wenn eine benötigte Ressource oder Schnittstelle nicht verfügbar ist
     *
     * @throws \UnexpectedValueException Wenn geladene Daten nicht der erwarteten Struktur entsprechen
     */
    private function requestStations(): array
    {
        if (!$this->HasParent()) {
            throw new RuntimeException('No LMNB API splitter is connected.');
        }

        $stations = $this->requestLmnbApi('GetStations');
        if (!array_is_list($stations)) {
            throw new UnexpectedValueException('The station data is not a JSON array.');
        }

        return $stations;
    }

    /**
     * getExistingStationInstances
     *
     * Ermittelt bereits angelegte Stationsinstanzen.
     *
     * Durchsucht die vorhandenen LMNB-Stationsinstanzen am gleichen Parent und ordnet ihre konfigurierten
     * Stationscodes den Instanz-IDs zu.
     *
     * @return array<int|string, int> Nach Stationscode indizierte Instanz-IDs
     */
    private function getExistingStationInstances(): array
    {
        $instances = [];
        $parentID = $this->GetParentID();

        foreach (IPS_GetInstanceListByModuleID(self::STATION_MODULE_ID) as $stationInstanceID) {
            if (!IPS_InstanceExists($stationInstanceID)) {
                continue;
            }

            $instance = IPS_GetInstance($stationInstanceID);
            if ((int) ($instance['ConnectionID'] ?? 0) !== $parentID) {
                continue;
            }

            try {
                $configuration = json_decode(
                    IPS_GetConfiguration($stationInstanceID),
                    true,
                    512,
                    JSON_THROW_ON_ERROR
                );
            } catch (JsonException $exception) {
                $this->DebugFlowException(__FUNCTION__, __LINE__, $exception);
                continue;
            }

            if (!is_array($configuration)) {
                continue;
            }

            $stationCode = $configuration['StationCode'] ?? null;
            if (!is_string($stationCode) || $stationCode === '') {
                continue;
            }

            if (isset($instances[$stationCode])) {
                $this->DebugFlowEvent(__FUNCTION__, __LINE__, 'AKTION', 'Stationscode mehrfach konfiguriert; weitere Instanz wird übersprungen.', ['Stationskennung' => $stationCode, 'Instanz' => $stationInstanceID]);
                continue;
            }

            $instances[$stationCode] = $stationInstanceID;
        }

        return $instances;
    }

    /**
     * buildConfiguratorValues
     *
     * Erstellt die Einträge des Stationskonfigurators.
     *
     * Bereitet Stationsmetadaten und vorhandene Instanzen für die tabellarische Auswahl auf. Instanzen am gleichen
     * Splitter bleiben auch ohne API-Daten sichtbar.
     *
     * @param list<array<string, mixed>> $stations Liste der Messstationen
     * @param array<int|string, int> $existingInstances Nach Stationscode indizierte vorhandene Stationsinstanzen
     *
     * @return list<array<string, mixed>> Aufbereitete Daten in der beschriebenen Struktur
     */
    private function buildConfiguratorValues(array $stations, array $existingInstances): array
    {
        $values = [];
        $unlistedInstances = $existingInstances;

        $showInactiveStations = $this->ReadPropertyBoolean('ShowInactiveStations');

        foreach ($stations as $station) {
            if (!is_array($station)) {
                $this->DebugFlowEvent(__FUNCTION__, __LINE__, 'AKTION', 'Stationseintrag ohne JSON-Objekt übersprungen.', []);
                continue;
            }

            $code = $station['code'] ?? null;
            if (!is_string($code) || preg_match('/^[A-Za-z0-9_-]+$/', $code) !== 1) {
                $this->DebugFlowEvent(__FUNCTION__, __LINE__, 'AKTION', 'Stationseintrag ohne gültigen Stationscode übersprungen.', []);
                continue;
            }

            $name = $this->stringValue($station['name'] ?? null, $code);
            $address = $this->normalizeWhitespace($this->stringValue($station['address'] ?? null));
            $active = ($station['active'] ?? false) === true;
            $instanceID = $existingInstances[$code] ?? 0;
            unset($unlistedInstances[$code]);

            // Existing instances remain visible even if the station is now inactive.
            if (!$active && !$showInactiveStations && $instanceID === 0) {
                continue;
            }

            $activeComponents = $station['activeComponents'] ?? [];

            $values[] = [
                'code'             => $code,
                'name'             => $name,
                'stationType'      => $this->formatStationGroups($station['stationgroups'] ?? []),
                'activeState'      => $this->Translate($active ? 'Active' : 'Inactive'),
                'euCode'           => $this->stringValue($station['codeEu'] ?? null),
                'address'          => $address,
                'activeComponents' => is_array($activeComponents) ? count($activeComponents) : 0,
                'measuringStart'   => $this->FormatDate($station['measuringStart'] ?? null),
                'instanceID'       => $instanceID,
                '_sortGroup'       => $active ? 0 : ($instanceID > 0 ? 1 : 2),
                'create'           => [
                    'moduleID'      => self::STATION_MODULE_ID,
                    'configuration' => [
                        'StationCode' => $code
                    ],
                    'name'          => $name,
                    'info'          => $address
                ]
            ];
        }

        foreach ($unlistedInstances as $code => $instanceID) {
            $values[] = [
                'code'             => (string) $code,
                'name'             => (string) $code,
                'stationType'      => '',
                'activeState'      => $this->Translate('No API data'),
                'euCode'           => '',
                'address'          => '',
                'activeComponents' => '',
                'measuringStart'   => '',
                'instanceID'       => $instanceID,
                '_sortGroup'       => 1
            ];
        }

        usort(
            $values,
            static function (array $left, array $right): int
            {
                $groupComparison = ((int) $left['_sortGroup']) <=> ((int) $right['_sortGroup']);
                if ($groupComparison !== 0) {
                    return $groupComparison;
                }

                return strnatcasecmp((string) $left['code'], (string) $right['code']);
            }
        );

        foreach ($values as &$value) {
            unset($value['_sortGroup']);
        }
        unset($value);

        return $values;
    }

    /**
     * formatStationGroups
     *
     * Formatiert die Stationsgruppen.
     *
     * Übersetzt bekannte Gruppencodes und fasst die eindeutigen Bezeichnungen zu einer lesbaren Liste zusammen.
     *
     * @param mixed $groups Von der API gelieferte Stationsgruppen
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function formatStationGroups(mixed $groups): string
    {
        if (!is_array($groups)) {
            return '';
        }

        $labels = [];
        foreach ($groups as $group) {
            if (!is_string($group) || $group === '') {
                continue;
            }

            $label = match (strtolower($group)) {
                'background' => 'Background',
                'suburb'     => 'Suburb',
                'traffic'    => 'Traffic',
                default      => $group
            };

            $labels[] = $this->Translate($label);
        }

        return implode(', ', array_values(array_unique($labels)));
    }

    /**
     * normalizeWhitespace
     *
     * Normalisiert Leerraum in einem Text.
     *
     * Trimmt den Wert und ersetzt Folgen von Leerraumzeichen durch jeweils ein einzelnes Leerzeichen.
     *
     * @param string $value Zu verarbeitender Wert
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function normalizeWhitespace(string $value): string
    {
        $normalized = preg_replace('/\s+/u', ' ', trim($value));

        return is_string($normalized) ? $normalized : trim($value);
    }

    /**
     * stringValue
     *
     * Liest einen Stringwert aus API-Daten.
     *
     * Übernimmt einen gültigen String unverändert und liefert bei einem anderen Datentyp den angegebenen Fallback zurück.
     *
     * @param mixed $value Zu verarbeitender Wert
     * @param string $fallback Rückgabewert für den Fehlerfall
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function stringValue(mixed $value, string $fallback = ''): string
    {
        return is_string($value) ? $value : $fallback;
    }

}
