<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/helper/DebugFlowHelper.php';
require_once __DIR__ . '/../libs/module/LMNBModuleSupport.php';

use Burki24\SymconModuleHelper\DataFlowHelper;

require_once __DIR__ . '/../libs/helper/DataFlowHelper.php';

class LMNBApi extends IPSModuleStrict
{
    use LMNBDebugSupport;

    use DataFlowHelper;

    private const API_BASE_URL = 'https://luftdaten.berlin.de/api';
    private const DATA_ID_REQUEST = '{557422BE-DD43-4EFC-B878-BD306B54760C}';

    private const STATUS_API_ERROR = 200;

    /**
     * Supported commands from the child modules.
     *
     * A path containing %s requires the request field "Code".
     */
    private const COMMANDS = [
        'GetAlerts'        => '/alerts',
        'GetComponents'    => '/components',
        'GetComponentData' => '/components/%s/data',
        'GetCores'         => '/cores',
        'GetCore'          => '/cores/%s',
        'GetCoreData'      => '/cores/%s/data',
        'GetExceeds'       => '/exceeds',
        'GetExceedsData'   => '/exceeds/data',
        'GetLQI'           => '/lqi',
        'GetLQIData'       => '/lqis/data',
        'GetStations'      => '/stations',
        'GetStation'       => '/stations/%s',
        'GetStationData'   => '/stations/%s/data'
    ];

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

            $this->RegisterPropertyInteger('Timeout', 15);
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

            $this->SetStatus(IS_ACTIVE);
        } catch (\Throwable $debugFlowException) {
            $debugFlowFailed = true;
            $this->DebugFlowException(__FUNCTION__, __LINE__, $debugFlowException);
            throw $debugFlowException;
        } finally {
            $this->DebugFlowEnd(__FUNCTION__, __LINE__, $debugFlowResult, $debugFlowFailed, true);
        }
    }

    /**
     * ForwardData
     *
     * Verarbeitet eine Anfrage eines verbundenen Kindmoduls.
     *
     * Dekodiert die Splitter-Nutzdaten, führt die angeforderte API-Operation aus und liefert eine einheitliche Antwort zurück.
     *
     * @param string $JSONString JSON-Nutzdaten der Symcon-Schnittstelle
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     * @throws \Throwable Unveränderte Weitergabe einer Ausnahme des ursprünglichen Ablaufs
     */
    public function ForwardData(string $JSONString): string
    {
        $debugFlowResult = null;
        $debugFlowFailed = false;
        $this->DebugFlowStart(__FUNCTION__, __LINE__);
        try {
            try {
                $request = $this->DecodeDataFlowMessage($JSONString, self::DATA_ID_REQUEST);

                $command = $request['Command'] ?? null;
                if (!is_string($command) || $command === '') {
                    return $debugFlowResult = $this->encodeResponse($this->errorResponse(
                        'MISSING_COMMAND',
                        'Im Datenpaket fehlt ein gültiger Befehl.'
                    ));
                }

                $endpoint = $this->resolveEndpoint($command, $request['Code'] ?? null);
                $parameters = $this->normalizeParameters($request['Parameters'] ?? []);

                $this->DebugFlowEvent(__FUNCTION__, __LINE__, 'EMPFANG', 'Gültige Kindanfrage an die Berliner Luftdaten-API weitergeleitet.', ['Befehl' => $command]);

                $response = $this->requestApi($endpoint, $parameters);
                $response['Command'] = $command;

                return $debugFlowResult = $this->encodeResponse($response);
            } catch (JsonException $exception) {
                $this->DebugFlowException(__FUNCTION__, __LINE__, $exception);

                return $debugFlowResult = $this->encodeResponse($this->errorResponse(
                    'INVALID_JSON',
                    'Das empfangene Datenpaket enthält ungültiges JSON.'
                ));
            } catch (UnexpectedValueException $exception) {
                $this->DebugFlowException(__FUNCTION__, __LINE__, $exception);

                return $debugFlowResult = $this->encodeResponse($this->errorResponse(
                    'INVALID_DATA_ID',
                    'Das Datenpaket verwendet eine unbekannte DataID.'
                ));
            } catch (InvalidArgumentException $exception) {
                $this->DebugFlowException(__FUNCTION__, __LINE__, $exception);

                return $debugFlowResult = $this->encodeResponse($this->errorResponse(
                    'INVALID_REQUEST',
                    $exception->getMessage()
                ));
            } catch (Throwable $exception) {
                $this->DebugFlowException(__FUNCTION__, __LINE__, $exception);

                return $debugFlowResult = $this->encodeResponse($this->errorResponse(
                    'INTERNAL_ERROR',
                    'Bei der Verarbeitung der API-Anfrage ist ein interner Fehler aufgetreten.'
                ));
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
     * TestConnection
     *
     * Prüft die Verbindung zur Berliner Luftdaten-API.
     *
     * Führt einen kleinen API-Abruf aus und liefert eine für die Konfigurationsoberfläche geeignete Statusmeldung zurück.
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     * @throws \Throwable Unveränderte Weitergabe einer Ausnahme des ursprünglichen Ablaufs
     */
    public function TestConnection(): string
    {
        $debugFlowResult = null;
        $debugFlowFailed = false;
        $this->DebugFlowStart(__FUNCTION__, __LINE__);
        try {
            $response = $this->requestApi('/stations', []);

            if ($response['Success'] !== true) {
                return $debugFlowResult = sprintf(
                    $this->Translate('The air data API is not reachable: %s'),
                    (string) ($response['Error'] ?? $this->Translate('Unknown error'))
                );
            }

            $stationCount = is_array($response['Data']) ? count($response['Data']) : 0;

            return $debugFlowResult = sprintf(
                $this->Translate('The air data API is reachable. Loaded stations: %d'),
                $stationCount
            );
        } catch (\Throwable $debugFlowException) {
            $debugFlowFailed = true;
            $this->DebugFlowException(__FUNCTION__, __LINE__, $debugFlowException);
            throw $debugFlowException;
        } finally {
            $this->DebugFlowEnd(__FUNCTION__, __LINE__, $debugFlowResult, $debugFlowFailed, false);
        }
    }

    /**
     * resolveEndpoint
     *
     * Ermittelt den API-Endpunkt für einen Befehl.
     *
     * Prüft den angeforderten LMNB-Befehl und setzt bei codeabhängigen Endpunkten den validierten und URL-kodierten
     * Code ein.
     *
     * @param string $command Auszuführender API-Befehl
     * @param mixed $code Optionaler API- oder Stationscode
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     *
     * @throws \InvalidArgumentException Bei ungültigen Eingabeparametern oder Aktionen
     */
    private function resolveEndpoint(string $command, mixed $code): string
    {
        if (!array_key_exists($command, self::COMMANDS)) {
            throw new InvalidArgumentException(sprintf('Der Befehl "%s" wird nicht unterstützt.', $command));
        }

        $endpoint = self::COMMANDS[$command];
        if (!str_contains($endpoint, '%s')) {
            return $endpoint;
        }

        if (!is_string($code) || $code === '') {
            throw new InvalidArgumentException(sprintf('Für den Befehl "%s" fehlt der erforderliche Code.', $command));
        }

        if (preg_match('/^[A-Za-z0-9_-]+$/', $code) !== 1) {
            throw new InvalidArgumentException('Der übergebene Code enthält ungültige Zeichen.');
        }

        return sprintf($endpoint, rawurlencode($code));
    }

    /**
     * normalizeParameters
     *
     * Validiert und normalisiert API-Parameter.
     *
     * Prüft Namen und Werte der übergebenen Parameter rekursiv und liefert eine für den HTTP-Aufruf geeignete
     * Parameterstruktur zurück.
     *
     * @param mixed $parameters Zusätzliche Parameter für die Verarbeitung
     *
     * @return array<string, mixed> Aufbereitete Daten in der beschriebenen Struktur
     *
     * @throws \InvalidArgumentException Bei ungültigen Eingabeparametern oder Aktionen
     */
    private function normalizeParameters(mixed $parameters): array
    {
        if ($parameters === null) {
            return [];
        }

        if (!is_array($parameters)) {
            throw new InvalidArgumentException('Die API-Parameter müssen als JSON-Objekt übergeben werden.');
        }

        foreach ($parameters as $name => $value) {
            if (!is_string($name) || $name === '') {
                throw new InvalidArgumentException('Jeder API-Parameter benötigt einen gültigen Namen.');
            }

            if (!$this->isValidParameterValue($value)) {
                throw new InvalidArgumentException(sprintf('Der API-Parameter "%s" enthält einen ungültigen Wert.', $name));
            }
        }

        return $parameters;
    }

    /**
     * isValidParameterValue
     *
     * Prüft einen API-Parameterwert.
     *
     * Akzeptiert skalare Werte, null und rekursiv gültige Arrays und weist nicht unterstützte Datentypen zurück.
     *
     * @param mixed $value Zu verarbeitender Wert
     *
     * @return bool True bei erfolgreicher beziehungsweise positiver Auswertung, sonst false
     */
    private function isValidParameterValue(mixed $value): bool
    {
        if ($value === null || is_scalar($value)) {
            return true;
        }

        if (!is_array($value)) {
            return false;
        }

        foreach ($value as $nestedValue) {
            if (!$this->isValidParameterValue($nestedValue)) {
                return false;
            }
        }

        return true;
    }

    /**
     * requestApi
     *
     * Ruft Daten über den LMNB-API-Splitter ab.
     *
     * Delegiert Transport und Antwortvalidierung an den gemeinsamen API-Client und ergänzt modulspezifische Prüfungen.
     *
     * @param string $endpoint Relativer Endpunkt der Berliner Luftdaten-API
     * @param array<string, mixed> $parameters Zusätzliche Parameter für die Verarbeitung
     *
     * @return array<string, mixed> Aufbereitete Daten in der beschriebenen Struktur
     * @throws \Throwable Unveränderte Weitergabe einer Ausnahme des ursprünglichen Ablaufs
     */
    private function requestApi(string $endpoint, array $parameters): array
    {
        $debugFlowResult = null;
        $debugFlowFailed = false;
        $this->DebugFlowStart(__FUNCTION__, __LINE__);
        try {
            $this->DebugFlowEvent(__FUNCTION__, __LINE__, 'SENDEN', 'HTTP-Abfrage an die öffentliche Berliner Luftdaten-API wird ausgeführt.', ['Schnittstelle' => 'Berliner Luftdaten-API', 'Parameteranzahl' => count($parameters)]);
            $query = http_build_query($parameters, '', '&', PHP_QUERY_RFC3986);
            $url = self::API_BASE_URL . $endpoint . ($query !== '' ? '?' . $query : '');
            $timeout = max(1, min(60, $this->ReadPropertyInteger('Timeout')));

            $curl = curl_init($url);
            if ($curl === false) {
                $this->SetStatus(self::STATUS_API_ERROR);

                return $debugFlowResult = $this->errorResponse('CURL_INIT_FAILED', 'Die HTTP-Anfrage konnte nicht initialisiert werden.');
            }

            curl_setopt_array($curl, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPGET        => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS      => 3,
                CURLOPT_CONNECTTIMEOUT => min(5, $timeout),
                CURLOPT_TIMEOUT        => $timeout,
                CURLOPT_ENCODING       => '',
                CURLOPT_HTTPHEADER     => [
                    'Accept: application/json',
                    'User-Agent: LMNB/3.0'
                ],
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2
            ]);

            $startedAt = microtime(true);
            $body = curl_exec($curl);
            $duration = microtime(true) - $startedAt;
            $httpStatus = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
            $curlErrorNumber = curl_errno($curl);
            $curlError = curl_error($curl);
            curl_close($curl);

            $this->DebugFlowEvent(__FUNCTION__, __LINE__, 'EMPFANG', 'HTTP-Antwort der Berliner Luftdaten-API empfangen.', ['HTTPStatus' => $httpStatus, 'DauerMillisekunden' => (int) round($duration * 1000), 'Bytes' => is_string($body) ? strlen($body) : 0, 'Transportfehlernummer' => $curlErrorNumber]);

            if ($body === false || $curlErrorNumber !== 0) {
                $this->SetStatus(self::STATUS_API_ERROR);

                return $debugFlowResult = $this->errorResponse(
                    'CURL_ERROR',
                    $curlError !== '' ? $curlError : 'Die API-Anfrage ist fehlgeschlagen.',
                    $httpStatus
                );
            }

            if ($httpStatus < 200 || $httpStatus >= 300) {
                $this->SetStatus(self::STATUS_API_ERROR);
                $this->DebugFlowEvent(__FUNCTION__, __LINE__, 'FEHLER', 'Die Luftdaten-API hat die Anfrage mit einem HTTP-Fehler beantwortet; Antwortinhalt bleibt geschützt.', ['HTTPStatus' => $httpStatus]);

                return $debugFlowResult = $this->errorResponse(
                    'HTTP_ERROR',
                    sprintf('Die Luftdaten-API antwortete mit HTTP-Status %d.', $httpStatus),
                    $httpStatus
                );
            }

            try {
                $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException $exception) {
                $this->SetStatus(self::STATUS_API_ERROR);
                $this->DebugFlowException(__FUNCTION__, __LINE__, $exception);

                return $debugFlowResult = $this->errorResponse(
                    'INVALID_API_RESPONSE',
                    'Die Luftdaten-API lieferte keine gültige JSON-Antwort.',
                    $httpStatus
                );
            }

            $this->SetStatus(IS_ACTIVE);

            return $debugFlowResult = [
                'Success'    => true,
                'StatusCode' => $httpStatus,
                'Data'       => $data
            ];
        } catch (\Throwable $debugFlowException) {
            $debugFlowFailed = true;
            $this->DebugFlowException(__FUNCTION__, __LINE__, $debugFlowException);
            throw $debugFlowException;
        } finally {
            $this->DebugFlowEnd(__FUNCTION__, __LINE__, $debugFlowResult, $debugFlowFailed, false);
        }
    }

    /**
     * errorResponse
     *
     * Erstellt eine einheitliche API-Fehlerantwort.
     *
     * Fasst Fehlercode, Meldung und optionalen HTTP-Status in der internen Antwortstruktur des API-Splitters zusammen.
     *
     * @param string $errorCode Interner maschinenlesbarer Fehlercode
     * @param string $message Text der Meldung oder Fehlermeldung
     * @param int $httpStatus HTTP-Status der zugrunde liegenden API-Anfrage
     *
     * @return array<string, mixed> Aufbereitete Daten in der beschriebenen Struktur
     */
    private function errorResponse(string $errorCode, string $message, int $httpStatus = 0): array
    {
        $this->DebugFlowEvent(__FUNCTION__, __LINE__, 'FEHLER', 'API-Anfrage fehlgeschlagen; strukturierte Fehlerantwort wird zurückgegeben.', ['Fehlerkennung' => $errorCode, 'HTTPStatus' => $httpStatus]);
        return [
            'Success'    => false,
            'StatusCode' => $httpStatus,
            'ErrorCode'  => $errorCode,
            'Error'      => $message,
            'Data'       => null
        ];
    }

    /**
     * encodeResponse
     *
     * Kodiert eine Splitter-Antwort als JSON.
     *
     * Wandelt die interne Antwortstruktur in JSON um und liefert bei einem Kodierungsfehler eine definierte
     * Fehlerantwort zurück.
     *
     * @param array<string, mixed> $response Zu kodierende interne Antwortstruktur
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function encodeResponse(array $response): string
    {
        try {
            return json_encode(
                $response,
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
        } catch (JsonException $exception) {
            $this->DebugFlowException(__FUNCTION__, __LINE__, $exception);

            return '{"Success":false,"StatusCode":0,"ErrorCode":"JSON_ENCODING_ERROR","Error":"Die Modulantwort konnte nicht als JSON kodiert werden.","Data":null}';
        }
    }

}
