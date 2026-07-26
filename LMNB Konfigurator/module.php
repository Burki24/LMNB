<?php

declare(strict_types=1);

use Burki24\SymconModuleHelper\ConfigurationFormHelper;
use Burki24\SymconModuleHelper\DateHelper;

require_once __DIR__ . '/../libs/helper/ConfigurationFormHelper.php';
require_once __DIR__ . '/../libs/helper/DateHelper.php';
require_once __DIR__ . '/../libs/module/SymconModuleSupport.php';
require_once __DIR__ . '/../libs/module/LMNBModuleSupport.php';

class LMNBKonfigurator extends IPSModuleStrict
{
    use LMNBApiClientSupport;
    use DateHelper;
    use ConfigurationFormHelper;

    private const DATA_ID_REQUEST = '{A3E591AB-BA98-EC5E-5698-65B05B4787C0}';
    private const API_MODULE_ID = '{CF4AA9A4-D86A-D71E-4C6D-78099CD7B5A7}';
    private const STATION_MODULE_ID = '{EBBF7B1F-2E14-D2C8-05A9-B0F4328799EF}';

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
     */
    public function Create(): void
    {
        parent::Create();

        $this->RegisterPropertyBoolean('ShowInactiveStations', false);

        $this->RegisterTimer(
            self::TIMER_PARENT_CONNECTION,
            0,
            'IPS_ApplyChanges($_IPS["TARGET"]);'
        );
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
     */
    public function MessageSink(int $TimeStamp, int $SenderID, int $Message, array $Data): void
    {
        switch ($Message) {
            case FM_CONNECT:
                $this->SendDebug(__FUNCTION__, 'LMNB API parent connected.', 0);
                $this->SetTimerInterval(self::TIMER_PARENT_CONNECTION, self::PARENT_CONNECTION_DELAY_MS);
                break;

            case FM_DISCONNECT:
                $this->SendDebug(__FUNCTION__, 'LMNB API parent disconnected.', 0);
                $this->SetTimerInterval(self::TIMER_PARENT_CONNECTION, 0);
                $this->SetStatus(self::STATUS_PARENT_MISSING);
                break;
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
     */
    public function ApplyChanges(): void
    {
        parent::ApplyChanges();

        $this->RegisterMessage($this->InstanceID, FM_CONNECT);
        $this->RegisterMessage($this->InstanceID, FM_DISCONNECT);
        $this->SetTimerInterval(self::TIMER_PARENT_CONNECTION, 0);

        $this->SetStatus($this->HasParent() ? IS_ACTIVE : self::STATUS_PARENT_MISSING);
    }

    /**
     * GetCompatibleParents
     *
     * Liefert die kompatiblen Parent-Module.
     *
     * Erzeugt die von Symcon erwartete JSON-Beschreibung für den zulässigen Datenfluss zum LMNB-API-Splitter.
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    public function GetCompatibleParents(): string
    {
        return '{"type":"require","moduleIDs":["' . self::API_MODULE_ID . '"]}';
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
     */
    public function GetConfigurationForm(): string
    {
        try {
            $form = $this->LoadConfigurationForm();
        } catch (Throwable $exception) {
            $this->SetStatus(self::STATUS_INVALID_RESPONSE);
            $this->SendDebug(__FUNCTION__, sprintf('%s: %s', $exception::class, $exception->getMessage()), 0);

            return $this->EncodeConfigurationForm(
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
            $message = $this->Translate('No LMNB API splitter is connected. Please select or create an LMNB Api parent instance.');
            $this->SetStatus(self::STATUS_PARENT_MISSING);
        } else {
            try {
                $stations = $this->requestStations();
                $existingInstances = $this->getExistingStationInstances();
                $values = $this->buildConfiguratorValues($stations, $existingInstances);
                $this->SetStatus(IS_ACTIVE);
            } catch (UnexpectedValueException $exception) {
                $message = $exception->getMessage();
                $this->SetStatus(self::STATUS_INVALID_RESPONSE);
                $this->SendDebug(__FUNCTION__, $message, 0);
            } catch (Throwable $exception) {
                $message = $exception->getMessage();
                $this->SetStatus(self::STATUS_API_ERROR);
                $this->SendDebug(__FUNCTION__, sprintf('%s: %s', $exception::class, $message), 0);
            }
        }

        try {
            $this->setConfiguratorValues($form, 'Stations', $values);
        } catch (Throwable $exception) {
            $this->SetStatus(self::STATUS_INVALID_RESPONSE);
            $this->SendDebug(__FUNCTION__, sprintf('%s: %s', $exception::class, $exception->getMessage()), 0);

            return $this->EncodeConfigurationForm(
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
            return $this->EncodeConfigurationForm($form);
        } catch (Throwable $exception) {
            $this->SetStatus(self::STATUS_INVALID_RESPONSE);
            $this->SendDebug(__FUNCTION__, sprintf('%s: %s', $exception::class, $exception->getMessage()), 0);

            return $this->EncodeConfigurationForm(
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
     * @return array<string, int> Aufbereitete Daten in der beschriebenen Struktur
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
                $this->SendDebug(
                    __FUNCTION__,
                    sprintf('Invalid configuration of station instance %d: %s', $stationInstanceID, $exception->getMessage()),
                    0
                );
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
                $this->SendDebug(
                    __FUNCTION__,
                    sprintf('Multiple station instances use the code %s.', $stationCode),
                    0
                );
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
     * Bereitet Stationsmetadaten, Aktivstatus und vorhandene Instanzen für die tabellarische Auswahl und automatische
     * Instanzerstellung auf.
     *
     * @param list<array<string, mixed>> $stations Liste der Messstationen
     * @param array<string, int> $existingInstances Nach Stationscode indizierte bereits vorhandene Stationsinstanzen
     *
     * @return list<array<string, mixed>> Aufbereitete Daten in der beschriebenen Struktur
     */
    private function buildConfiguratorValues(array $stations, array $existingInstances): array
    {
        $values = [];

        $showInactiveStations = $this->ReadPropertyBoolean('ShowInactiveStations');

        foreach ($stations as $station) {
            if (!is_array($station)) {
                $this->SendDebug(__FUNCTION__, 'A station entry is not a JSON object and was skipped.', 0);
                continue;
            }

            $code = $station['code'] ?? null;
            if (!is_string($code) || preg_match('/^[A-Za-z0-9_-]+$/', $code) !== 1) {
                $this->SendDebug(__FUNCTION__, 'A station without a valid code was skipped.', 0);
                continue;
            }

            $name = $this->stringValue($station['name'] ?? null, $code);
            $address = $this->normalizeWhitespace($this->stringValue($station['address'] ?? null));
            $active = ($station['active'] ?? false) === true;
            $instanceID = $existingInstances[$code] ?? 0;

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
