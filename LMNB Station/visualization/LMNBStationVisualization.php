<?php

declare(strict_types=1);

trait LMNBStationVisualization
{
    /**
     * GetVisualizationTile
     *
     * Liefert die interaktive Visualisierungskachel.
     *
     * Erzeugt das HTML-SDK-Dokument der Stationshistorie mit den aktuellen Daten, Assets und Aktionsparametern.
     *
     * @throws \Throwable Unveränderte Weitergabe einer Ausnahme des ursprünglichen Ablaufs
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    public function GetVisualizationTile(): string
    {
        $debugFlowResult = null;
        $debugFlowFailed = false;
        $this->DebugFlowStart(__FUNCTION__, __LINE__);
        try {
            $content = $this->buildHistoryVisualizationContent();

            return $debugFlowResult = $this->VisuToolkitTileHTML($this->RenderVisualizationHTMLPage(false, [
                'templateAsset'      => 'history.html',
                'styleAsset'         => 'history.css',
                'scriptAsset'        => 'history.js',
                'language'           => 'de',
                'classes'            => [
                    'symcon-mode', 'lmnb-history-page', 'lmnb-symcon-page',
                    ...(isset($this->VisuToolkitDesign(false)['borderRadius']) ? ['lmnb-design-radius'] : [])
                ],
                'title'              => $this->Translate('Historical measurement trends'),
                'visualizationTheme' => $this->VisualizationThemeCSS(),
                'state'              => ['html' => $content],
                'runtime'            => [
                    'csvUrl' => $this->historyCsvHookUrl()
                ],
                'translations' => [
                    'requestError' => $this->Translate('The history request could not be sent. Please reload the visualization and try again.')
                ],
                'replacements' => [
                    '{{HISTORY_CONTAINER_CLASS}}' => 'lmnb-history-tile',
                    '{{INITIAL_CONTENT}}'         => $content
                ]
            ]));
        } catch (\Throwable $debugFlowException) {
            $debugFlowFailed = true;
            $this->DebugFlowException(__FUNCTION__, __LINE__, $debugFlowException);
            throw $debugFlowException;
        } finally {
            $this->DebugFlowEnd(__FUNCTION__, __LINE__, $debugFlowResult, $debugFlowFailed, false);
        }
    }

    /**
     * refreshStationInformationHtml
     *
     * Aktualisiert die native Stationsinformationskarte und die optionale IPSView-Seite.
     *
     * Der fachliche Inhalt wird einmal aus dem aktuellen Cache erzeugt und anschließend mit dem nativen Symcon-Theme
     * sowie – sofern aktiviert – mit dem gemeinsamen IPSView-Stil gerendert.
     *
     * @return void Kein Rückgabewert
     */
    private function refreshStationInformationHtml(): void
    {
        if (!$this->VariableExists('StationInfoHtml') && !$this->VariableExists('IPSViewStationInfoHtml')) {
            return;
        }

        $station = $this->readCachedStation();
        $configuredStationCode = trim($this->ReadPropertyString('StationCode'));
        $cachedStationCode = $station['code'] ?? null;

        if (
            $station === []
            || !is_string($cachedStationCode)
            || strcasecmp($cachedStationCode, $configuredStationCode) !== 0
        ) {
            $content = $this->buildStationInformationPlaceholderContent(
                $this->Translate('Station information has not been loaded yet.')
            );
        } else {
            $content = $this->buildStationInformationContent(
                $station,
                $this->readCachedComponentDefinitions()
            );
        }

        if ($this->VariableExists('StationInfoHtml')) {
            $html = $this->renderStationInformationDocument($content, false);
            if ($this->GetStringVariableValueByIdent('StationInfoHtml') !== $html) {
                $this->SetValue('StationInfoHtml', $html);
            }
        }

        if ($this->IsIPSViewHTMLPageEnabled()) {
            $this->UpdateIPSViewHTMLVariable(
                'IPSViewStationInfoHtml',
                $this->renderStationInformationDocument($content, true)
            );
        }
    }

    /**
     * buildStationInformationPlaceholderContent
     *
     * Erstellt den Platzhalter der Stationsinformationskarte.
     *
     * Erzeugt die Theme-fähige HTML-Ausgabe, die angezeigt wird, solange Stationsmetadaten noch nicht erfolgreich
     * geladen wurden.
     *
     * @param string $message Text der Meldung oder Fehlermeldung
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function buildStationInformationPlaceholderContent(string $message): string
    {
        $content = '<main class="lmnb-station-info"><section class="lmnb-info-card lmnb-info-empty">'
            . '<h1>' . $this->escapeHtml($this->Translate('Station information')) . '</h1>'
            . '<p>' . $this->escapeHtml($message) . '</p>'
            . '</section></main>';

        return $content;
    }

    /**
     * buildStationInformationContent
     *
     * Erstellt die Stationsinformationskarte.
     *
     * Rendert Metadaten, Datenstatus, Komponenten und Messzustände als responsive, Theme-fähige HTML-Darstellung.
     *
     * @param array<string, mixed> $station Metadaten der Messstation
     * @param list<array<string, mixed>> $componentDefinitions Definitionen der Messkomponenten
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function buildStationInformationContent(array $station, array $componentDefinitions): string
    {
        $stationName = $this->stringValue(
            $station['name'] ?? null,
            $this->ReadPropertyString('StationCode')
        );
        $stationCode = $this->stringValue($station['code'] ?? null, $this->ReadPropertyString('StationCode'));
        $euCode = $this->stringValue($station['codeEu'] ?? null);
        $address = $this->stringValue($station['address'] ?? null);
        $measuringStart = $this->FormatDate($station['measuringStart'] ?? null);
        $active = ($station['active'] ?? false) === true;
        $stationTypes = $this->stationGroupCaptions($station['stationgroups'] ?? []);
        $coordinates = $this->stationCoordinateText($station);
        $componentSummaries = $this->stationComponentSummaries($station, $componentDefinitions);
        $availablePeriods = [];

        foreach ($componentSummaries as $component) {
            foreach ($component['periods'] as $periodCode => $periodCaption) {
                $availablePeriods[$periodCode] = $periodCaption;
            }
        }

        $dataStatus = $this->GetIntegerVariableValueByIdent('DataStatus', null, self::DATA_STATUS_UNKNOWN);
        $maximumAge = $this->GetIntegerVariableValueByIdent('LastMeasurementAge', null, -1);
        $lastMeasurement = $this->GetIntegerVariableValueByIdent('LastMeasurement');
        $lastSuccessfulUpdate = $this->GetIntegerVariableValueByIdent('LastSuccessfulUpdate');
        $missingComponents = $this->GetStringVariableValueByIdent('MissingComponents');
        $dataStatusCaption = $this->dataStatusCaption($dataStatus);
        $dataStatusDescription = $this->dataStatusDescription($dataStatus);
        $stationStatusCaption = $this->Translate($active ? 'Active' : 'Archived');
        $stationStatusClass = $active ? 'active' : 'archived';

        $profileItems = [
            $this->stationInformationItem($this->Translate('Station code'), $stationCode),
            $this->stationInformationItem($this->Translate('EU code'), $euCode),
            $this->stationInformationItem(
                $this->Translate('Station type'),
                $stationTypes !== [] ? implode(', ', $stationTypes) : ''
            ),
            $this->stationInformationItem($this->Translate('Measuring since'), $measuringStart),
            $this->stationInformationItem($this->Translate('Coordinates'), $coordinates)
        ];

        $dataItems = [
            $this->stationInformationItem(
                $this->Translate('Last measurement'),
                $this->formatStationTimestamp($lastMeasurement)
            ),
            $this->stationInformationItem(
                $this->Translate('Maximum measurement age'),
                $maximumAge >= 0
                    ? sprintf('%d %s', $maximumAge, $this->Translate('minutes'))
                    : ''
            ),
            $this->stationInformationItem(
                $this->Translate('Last successful update'),
                $this->formatStationTimestamp($lastSuccessfulUpdate)
            ),
            $this->stationInformationItem(
                $this->Translate('Missing measuring components'),
                $missingComponents !== '' ? $missingComponents : $this->Translate('None')
            )
        ];

        $componentCards = [];
        foreach ($componentSummaries as $component) {
            $periodBadges = [];
            foreach ($component['periods'] as $periodCaption) {
                $periodBadges[] = '<span class="lmnb-period-badge">' . $this->escapeHtml($periodCaption) . '</span>';
            }

            $unit = $component['unit'] !== ''
                ? '<span class="lmnb-component-unit">' . $this->escapeHtml($component['unit']) . '</span>'
                : '';

            $componentCards[] = '<article class="lmnb-component-card"><div class="lmnb-component-head"><div>'
                . '<strong>' . $this->escapeHtml($component['caption']) . '</strong>'
                . '<small>' . $this->escapeHtml(strtoupper($component['core'])) . '</small></div>'
                . $unit . '</div><div class="lmnb-period-list">' . implode('', $periodBadges) . '</div></article>';
        }

        if ($componentCards === []) {
            $componentCards[] = '<p class="lmnb-info-message">'
                . $this->escapeHtml($this->Translate('No active measuring components are available.'))
                . '</p>';
        }

        $measurementStates = $this->readComponentMeasurementStates();
        $selectedStatusCards = $this->buildSelectedComponentStatusCards($station, $componentDefinitions, $measurementStates);
        $retrievedAt = array_merge(
            (array) ($station['blumeRetrievedAt'] ?? []),
            array_column($measurementStates, 'retrievedAt')
        );

        $content = '<main class="lmnb-station-info">'
            . '<header class="lmnb-info-hero"><div class="lmnb-info-title"><span class="lmnb-info-eyebrow">'
            . $this->escapeHtml($this->Translate('LMNB measuring station'))
            . '</span><h1>' . $this->escapeHtml($stationName) . '</h1>'
            . ($address !== '' ? '<p>' . $this->escapeHtml($address) . '</p>' : '')
            . '</div><div class="lmnb-info-statuses"><span class="lmnb-status-badge ' . $stationStatusClass . '">'
            . $this->escapeHtml($stationStatusCaption) . '</span>'
            . '<span class="lmnb-status-badge ' . $this->dataStatusCssClass($dataStatus) . '">'
            . $this->escapeHtml($dataStatusCaption) . '</span></div></header>'
            . '<section class="lmnb-info-grid">'
            . '<article class="lmnb-info-card"><h2>' . $this->escapeHtml($this->Translate('Station profile')) . '</h2>'
            . '<dl class="lmnb-info-list">' . implode('', $profileItems) . '</dl></article>'
            . '<article class="lmnb-info-card"><div class="lmnb-card-heading"><h2>'
            . $this->escapeHtml($this->Translate('Measurement status')) . '</h2>'
            . '<span class="lmnb-status-badge ' . $this->dataStatusCssClass($dataStatus) . '">'
            . $this->escapeHtml($dataStatusCaption) . '</span></div>'
            . '<p class="lmnb-status-description">' . $this->escapeHtml($dataStatusDescription) . '</p>'
            . '<dl class="lmnb-info-list">' . implode('', $dataItems) . '</dl></article>'
            . '</section>'
            . '<section class="lmnb-info-card lmnb-components-section"><div class="lmnb-card-heading"><div><h2>'
            . $this->escapeHtml($this->Translate('Active measuring components')) . '</h2><p>'
            . $this->escapeHtml(sprintf($this->Translate('%d measuring components'), count($componentSummaries)))
            . '</p></div><div class="lmnb-period-summary"><span>'
            . $this->escapeHtml($this->Translate('Available measurement periods')) . '</span><strong>'
            . $this->escapeHtml($availablePeriods !== [] ? implode(', ', $availablePeriods) : $this->Translate('None'))
            . '</strong></div></div><div class="lmnb-component-grid">' . implode('', $componentCards) . '</div></section>'
            . '<section class="lmnb-info-card lmnb-monitoring-section"><div class="lmnb-card-heading"><div><h2>'
            . $this->escapeHtml($this->Translate('Monitored hourly values')) . '</h2><p>'
            . $this->escapeHtml($this->Translate('Status of the components selected for regular updates.'))
            . '</p></div></div><div class="lmnb-monitoring-grid">' . $selectedStatusCards . '</div></section>'
            . $this->blumeSourceHtml($retrievedAt)
            . '</main>';

        return $content;
    }

    /**
     * stationComponentSummaries
     *
     * Erstellt die Komponentenübersicht einer Station.
     *
     * Verknüpft Stations- und Komponentendaten und bereitet Namen, Einheiten, Perioden und Status für die Informationskarte auf.
     *
     * @param array<string, mixed> $station Metadaten der Messstation
     * @param list<array<string, mixed>> $componentDefinitions Definitionen der Messkomponenten
     *
     * @return list<array{core: string, caption: string, unit: string, periods: array<string, string>}> Aufbereitete Daten in der beschriebenen Struktur
     */
    private function stationComponentSummaries(array $station, array $componentDefinitions): array
    {
        $metadataByCode = [];
        foreach ($componentDefinitions as $definition) {
            $code = $definition['code'] ?? null;
            if (is_string($code) && $code !== '') {
                $metadataByCode[strtolower($code)] = $definition;
            }
        }

        $componentCodes = $station['activeComponents'] ?? [];
        if (!is_array($componentCodes)) {
            return [];
        }

        $summaries = [];
        foreach ($componentCodes as $componentCode) {
            if (!is_string($componentCode) || !$this->isValidCode($componentCode)) {
                continue;
            }

            $definition = $metadataByCode[strtolower($componentCode)] ?? [];
            $core = strtolower($this->stringValue($definition['core'] ?? null));
            $period = strtolower($this->stringValue($definition['period'] ?? null));

            if ($core === '' || $period === '') {
                $separator = strrpos($componentCode, '_');
                if ($separator === false) {
                    continue;
                }

                $core = strtolower(substr($componentCode, 0, $separator));
                $period = strtolower(substr($componentCode, $separator + 1));
            }

            if (!$this->isValidCode($core) || in_array($core, self::TECHNICAL_CORES, true)) {
                continue;
            }

            $fallback = self::FALLBACK_COMPONENTS[$core] ?? [
                'caption'       => strtoupper($core),
                'unit'          => '',
                'min'           => 0.0,
                'max'           => 0.0,
                'decimalPoints' => 2
            ];

            if (!isset($summaries[$core])) {
                $summaries[$core] = [
                    'core'     => $core,
                    'caption'  => $this->Translate($fallback['caption']),
                    'unit'     => $this->stringValue($definition['unit'] ?? null, $fallback['unit']),
                    'periods'  => []
                ];
            }

            if ($summaries[$core]['unit'] === '') {
                $summaries[$core]['unit'] = $this->stringValue($definition['unit'] ?? null, $fallback['unit']);
            }

            $summaries[$core]['periods'][$period] = $this->componentPeriodCaption($period);
        }

        uksort(
            $summaries,
            static function (string $left, string $right): int
            {
                $leftPosition = array_search($left, self::COMPONENT_ORDER, true);
                $rightPosition = array_search($right, self::COMPONENT_ORDER, true);
                $leftPosition = $leftPosition === false ? PHP_INT_MAX : $leftPosition;
                $rightPosition = $rightPosition === false ? PHP_INT_MAX : $rightPosition;

                return $leftPosition <=> $rightPosition ?: strcasecmp($left, $right);
            }
        );

        foreach ($summaries as &$summary) {
            uksort($summary['periods'], fn (string $left, string $right): int => $this->periodSortValue($left) <=> $this->periodSortValue($right));
        }
        unset($summary);

        return array_values($summaries);
    }

    /**
     * buildSelectedComponentStatusCards
     *
     * Erstellt die Statuskarten der ausgewählten Messkomponenten.
     *
     * Bereitet Wert, Zeitstempel, Alter und Zustand jeder ausgewählten Komponente als einzelne Karte der
     * Stationsinformation auf.
     *
     * @param array<string, mixed> $station Metadaten der Messstation
     * @param list<array<string, mixed>> $componentDefinitions Definitionen der Messkomponenten
     * @param array<string, array{status: string, timestamp: int, retrievedAt: int}> $states Zuletzt gespeicherte Messzustände
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function buildSelectedComponentStatusCards(array $station, array $componentDefinitions, array $states): string
    {
        $availableComponents = $this->buildAvailableComponents($station, $componentDefinitions);
        $selectedComponents = $this->resolveSelectedComponents($availableComponents);
        if ($selectedComponents === []) {
            return '<p class="lmnb-info-message">'
                . $this->escapeHtml($this->Translate('No measuring components are selected for regular updates.'))
                . '</p>';
        }

        $staleAfterMinutes = max(1, min(10080, $this->ReadPropertyInteger('StaleAfterMinutes')));
        $now = time();
        $cards = [];

        foreach ($selectedComponents as $core => $definition) {
            $state = $states[$core] ?? null;
            $stateCode = is_array($state) && is_string($state['status'] ?? null)
                ? $state['status']
                : 'unknown';
            $timestamp = $this->stateTimestamp($state);
            $ageMinutes = $timestamp > 0 ? max(0, intdiv(max(0, $now - $timestamp), 60)) : -1;

            if ($stateCode === 'valid' && $ageMinutes > $staleAfterMinutes) {
                $displayStatus = 'delayed';
            } elseif ($stateCode === 'valid') {
                $displayStatus = 'current';
            } elseif ($stateCode === 'missing') {
                $displayStatus = 'missing';
            } elseif ($stateCode === 'api_error') {
                $displayStatus = 'error';
            } else {
                $displayStatus = 'unknown';
            }

            $caption = $this->Translate($this->stringValue($definition['caption'] ?? null, strtoupper($core)));
            $unit = $this->stringValue($definition['unit'] ?? null);
            $digits = max(0, min(6, $this->integerValue($definition['decimalPoints'] ?? null, 2)));
            $measurementValue = $this->measurementVariableValue($core);
            $valueText = $measurementValue !== null
                ? $this->formatHistoryNumber($measurementValue, $digits) . ($unit !== '' ? ' ' . $unit : '')
                : '—';
            $timeText = $timestamp > 0
                ? $this->formatStationTimestamp($timestamp)
                    . ($ageMinutes >= 0 ? ' · ' . sprintf('%d %s', $ageMinutes, $this->Translate('minutes')) : '')
                : $this->Translate('No timestamp available');

            $cards[] = '<article class="lmnb-monitor-card"><div class="lmnb-monitor-head"><div><strong>'
                . $this->escapeHtml($caption) . '</strong><small>' . $this->escapeHtml(strtoupper($core)) . '</small></div>'
                . '<span class="lmnb-status-badge ' . $displayStatus . '">'
                . $this->escapeHtml($this->componentStateCaption($displayStatus)) . '</span></div>'
                . '<div class="lmnb-monitor-value">' . $this->escapeHtml($valueText) . '</div>'
                . '<div class="lmnb-monitor-time">' . $this->escapeHtml($timeText) . '</div></article>';
        }

        return implode('', $cards);
    }

    /**
     * stationGroupCaptions
     *
     * Ermittelt lesbare Bezeichnungen der Stationsgruppen.
     *
     * Normalisiert die von der API gelieferten Gruppenangaben und übersetzt bekannte Gruppen in kompakte Beschriftungen.
     *
     * @param mixed $groups Von der API gelieferte Stationsgruppen
     *
     * @return array Aufbereitete Daten in der beschriebenen Struktur
     */
    private function stationGroupCaptions(mixed $groups): array
    {
        if (!is_array($groups)) {
            return [];
        }

        $captions = [];
        foreach ($groups as $group) {
            if (!is_string($group) || $group === '') {
                continue;
            }

            $captions[] = match (strtolower($group)) {
                'background' => $this->Translate('Background'),
                'suburb'     => $this->Translate('Suburb'),
                'traffic'    => $this->Translate('Traffic'),
                default      => $group
            };
        }

        return array_values(array_unique($captions));
    }

    /**
     * stationCoordinateText
     *
     * Formatiert die Koordinaten einer Station.
     *
     * Liest Breiten- und Längengrad aus den Stationsmetadaten und erzeugt daraus eine lesbare Koordinatenangabe.
     *
     * @param array<string, mixed> $station Metadaten der Messstation
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function stationCoordinateText(array $station): string
    {
        $coordinatePairs = [
            [$station['latitude'] ?? null, $station['longitude'] ?? null],
            [$station['lat'] ?? null, $station['lon'] ?? null],
            [$station['lat'] ?? null, $station['lng'] ?? null]
        ];

        foreach (['coordinates', 'coordinate', 'position', 'location'] as $containerKey) {
            $container = $station[$containerKey] ?? null;
            if (!is_array($container)) {
                continue;
            }

            if (array_is_list($container) && count($container) >= 2) {
                // GeoJSON and most API coordinate arrays use longitude, latitude.
                $coordinatePairs[] = [$container[1] ?? null, $container[0] ?? null];
            } else {
                $coordinatePairs[] = [$container['latitude'] ?? $container['lat'] ?? null, $container['longitude'] ?? $container['lon'] ?? $container['lng'] ?? null];
            }
        }

        foreach ($coordinatePairs as [$latitude, $longitude]) {
            $latitude = $this->coordinateValue($latitude);
            $longitude = $this->coordinateValue($longitude);
            if ($latitude === null || $longitude === null) {
                continue;
            }

            if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
                continue;
            }

            return number_format($latitude, 5, '.', '') . ', ' . number_format($longitude, 5, '.', '');
        }

        return '';
    }

    /**
     * coordinateValue
     *
     * Liest einen gültigen Koordinatenwert.
     *
     * Akzeptiert numerische Koordinatenangaben, konvertiert sie in eine Fließkommazahl und verwirft ungültige Werte.
     *
     * @param mixed $value Zu verarbeitender Wert
     *
     * @return ?float Ermittelter Fließkommawert
     */
    private function coordinateValue(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        if (is_string($value) && is_numeric(trim($value))) {
            return (float) trim($value);
        }

        return null;
    }

    /**
     * stationInformationItem
     *
     * Erzeugt einen Eintrag der Stationsinformationskarte.
     *
     * Baut aus Beschriftung und Wert ein semantisches HTML-Element für die Metadatenübersicht der Station.
     *
     * @param string $caption Anzuzeigende Beschriftung
     * @param string $value Zu verarbeitender Wert
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function stationInformationItem(string $caption, string $value): string
    {
        return '<div><dt>' . $this->escapeHtml($caption) . '</dt><dd>'
            . $this->escapeHtml($value !== '' ? $value : '—') . '</dd></div>';
    }

    /**
     * formatStationTimestamp
     *
     * Formatiert einen Stationszeitstempel.
     *
     * Wandelt einen Unix-Zeitstempel in eine lesbare lokale Datums- und Uhrzeitangabe für die Stationsinformation um.
     *
     * @param int $timestamp Unix-Zeitstempel
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function formatStationTimestamp(int $timestamp): string
    {
        return $timestamp > 0 ? date('d.m.Y H:i', $timestamp) : $this->Translate('Not available');
    }

    /**
     * dataStatusCaption
     *
     * Ermittelt die Bezeichnung eines Datenstatus.
     *
     * Ordnet dem internen Statuscode die übersetzte Kurzbezeichnung für die Stationsinformationskarte zu.
     *
     * @param int $status Interner Statuscode oder Statuswert
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function dataStatusCaption(int $status): string
    {
        return $this->Translate(match ($status) {
            self::DATA_STATUS_CURRENT           => 'Current',
            self::DATA_STATUS_DELAYED           => 'Delayed',
            self::DATA_STATUS_PARTIALLY_MISSING => 'Partially missing',
            self::DATA_STATUS_NO_MEASUREMENTS   => 'No measurements',
            self::DATA_STATUS_API_ERROR         => 'API retrieval failed',
            default                             => 'Unknown'
        });
    }

    /**
     * dataStatusDescription
     *
     * Ermittelt die Beschreibung eines Datenstatus.
     *
     * Ordnet dem internen Statuscode einen erklärenden Text für die Stationsinformationskarte zu.
     *
     * @param int $status Interner Statuscode oder Statuswert
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function dataStatusDescription(int $status): string
    {
        return $this->Translate(match ($status) {
            self::DATA_STATUS_CURRENT           => 'All selected components contain sufficiently recent measurements.',
            self::DATA_STATUS_DELAYED           => 'At least one selected component contains an outdated measurement.',
            self::DATA_STATUS_PARTIALLY_MISSING => 'At least one selected component currently has no valid measurement.',
            self::DATA_STATUS_NO_MEASUREMENTS   => 'No valid measurements are currently available for the selected components.',
            self::DATA_STATUS_API_ERROR         => 'At least one selected component could not be retrieved from the API.',
            default                             => 'No measurement status is available yet.'
        });
    }

    /**
     * dataStatusCssClass
     *
     * Ermittelt die CSS-Klasse eines Datenstatus.
     *
     * Ordnet dem internen Statuscode die semantische CSS-Klasse für Farbe und Hervorhebung zu.
     *
     * @param int $status Interner Statuscode oder Statuswert
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function dataStatusCssClass(int $status): string
    {
        return match ($status) {
            self::DATA_STATUS_CURRENT           => 'current',
            self::DATA_STATUS_DELAYED           => 'delayed',
            self::DATA_STATUS_PARTIALLY_MISSING => 'missing',
            self::DATA_STATUS_NO_MEASUREMENTS   => 'missing',
            self::DATA_STATUS_API_ERROR         => 'error',
            default                             => 'unknown'
        };
    }

    /**
     * componentStateCaption
     *
     * Ermittelt die Bezeichnung eines Komponentenstatus.
     *
     * Übersetzt den internen Zustand einer Messkomponente in eine kurze, verständliche Statusbeschriftung.
     *
     * @param string $status Interner Statuscode oder Statuswert
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function componentStateCaption(string $status): string
    {
        return $this->Translate(match ($status) {
            'current' => 'Current',
            'delayed' => 'Delayed',
            'missing' => 'Missing',
            'error'   => 'API error',
            default   => 'Unknown'
        });
    }

    /**
     * componentPeriodCaption
     *
     * Ermittelt die Bezeichnung einer Messperiode.
     *
     * Übersetzt den API-Code einer Messperiode in eine lesbare Beschriftung für die Stationsinformation.
     *
     * @param string $period Mess- oder Aggregationsperiode
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function componentPeriodCaption(string $period): string
    {
        return $this->Translate(match (strtolower($period)) {
            '1h'        => 'Hourly values',
            '8h'        => '8-hour values',
            '24h', '1d' => 'Daily values',
            '1m'        => 'Monthly values',
            '12m'       => '12-month values',
            '1y'        => 'Annual values',
            default     => strtoupper($period)
        });
    }

    /**
     * periodSortValue
     *
     * Ermittelt den Sortierwert einer Messperiode.
     *
     * Ordnet bekannten Messperioden eine feste Reihenfolge zu, damit sie konsistent von fein nach grob dargestellt werden.
     *
     * @param string $period Mess- oder Aggregationsperiode
     *
     * @return int Ermittelter Ganzzahlwert
     */
    private function periodSortValue(string $period): int
    {
        return match (strtolower($period)) {
            '1h'        => 10,
            '8h'        => 20,
            '24h', '1d' => 30,
            '1m'        => 40,
            '12m'       => 50,
            '1y'        => 60,
            default     => 100
        };
    }

    /**
     * buildHistoryHtml
     *
     * Erstellt die HTML-Ausgabe eines historischen Verlaufs.
     *
     * Rendert Kopfbereich, Zeitraumwahl, Statistik, Messwertkarten und Diagramme für den aktuell geladenen Verlauf.
     *
     * @param array<string, mixed> $station Metadaten der Messstation
     * @param array<string, array<string, mixed>> $components Messkomponenten für die Verarbeitung
     * @param array<string, list<array{timestamp: int, value: float}>> $series Aufbereitete Messreihe beziehungsweise Liste von Messreihen
     * @param array{period: string, timespan: string, caption: string, buttonCaption: string} $preset Definition des ausgewählten Zeitraums
     * @param string $presetKey Schlüssel des ausgewählten Zeitraums
     * @param bool $ipsView True für die optionale IPSView-Ausgabe, false für die native Symcon-Ausgabe
     * @param int $retrievedAt Zeitpunkt des API-Abrufs
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function buildHistoryHtml(
        array $station,
        array $components,
        array $series,
        array $preset,
        string $presetKey,
        bool $ipsView = false,
        int $retrievedAt = 0
    ): string {
        return $this->buildHistoryWebContentDocument(
            $this->buildHistoryContent($station, $components, $series, $preset, $presetKey, true, '', $retrievedAt),
            $ipsView
        );
    }

    /**
     * refreshHistoryHtmlDocument
     *
     * Aktualisiert das Webinhalt-Dokument der Historie.
     *
     * Erzeugt HistoryHtml aus dem vorhandenen Verlaufscache neu, ohne dafür einen zusätzlichen API-Abruf auszulösen.
     *
     * @return void Kein Rückgabewert
     */
    private function refreshHistoryHtmlDocument(): void
    {
        if (!$this->VariableExists('HistoryHtml') && !$this->VariableExists('IPSViewHistoryHtml')) {
            return;
        }

        $content = $this->buildHistoryVisualizationContent();
        if ($this->VariableExists('HistoryHtml')) {
            $html = $this->buildHistoryWebContentDocument($content, false);
            if ($this->GetStringVariableValueByIdent('HistoryHtml') !== $html) {
                $this->SetValue('HistoryHtml', $html);
            }
        }

        if ($this->IsIPSViewHTMLPageEnabled()) {
            $this->UpdateIPSViewHTMLVariable(
                'IPSViewHistoryHtml',
                $this->buildHistoryWebContentDocument($content, true)
            );
        }
    }

    /**
     * buildHistoryContent
     *
     * Erstellt den sichtbaren Inhalt der Verlaufsdarstellung.
     *
     * Fasst Zeitraumsteuerung, Hinweise und gerenderte Messwertkarten zu dem in Kachel und Webinhalt verwendeten
     * HTML-Inhalt zusammen.
     *
     * @param array<string, mixed> $station Metadaten der Messstation
     * @param array<string, array<string, mixed>> $components Messkomponenten für die Verarbeitung
     * @param array<string, list<array{timestamp: int, value: float}>> $series Aufbereitete Messreihe beziehungsweise Liste von Messreihen
     * @param array{period: string, timespan: string, caption: string, buttonCaption: string} $preset Definition des ausgewählten Zeitraums
     * @param string $presetKey Schlüssel des ausgewählten Zeitraums
     * @param bool $interactive True für eine bedienbare Darstellung, false für statischen Webinhalt
     * @param string $notice Optionaler Hinweistext für die Visualisierung
     * @param int $retrievedAt Zeitpunkt des API-Abrufs
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function buildHistoryContent(
        array $station,
        array $components,
        array $series,
        array $preset,
        string $presetKey,
        bool $interactive,
        string $notice = '',
        int $retrievedAt = 0
    ): string {
        $stationName = $this->stringValue($station['name'] ?? null, $this->ReadPropertyString('StationCode'));
        $cards = [];

        foreach ($components as $core => $definition) {
            $points = $series[$core] ?? [];
            $cards[] = $this->buildHistoryCard($core, $definition, $points, $preset['period']);
        }

        if ($cards === []) {
            $cards[] = '<article class="lmnb-history-card lmnb-history-empty"><strong>'
                . $this->escapeHtml($this->Translate('No measuring components have been selected for the history.'))
                . '</strong></article>';
        }

        $noticeHtml = $notice !== ''
            ? '<div class="lmnb-history-notice" role="status">' . $this->escapeHtml($notice) . '</div>'
            : '';

        return '<main id="lmnb-history-root" class="lmnb-history">'
            . '<header class="lmnb-history-header"><div><h1>'
            . $this->escapeHtml($this->Translate('Historical measurement trends'))
            . '</h1><p>' . $this->escapeHtml($stationName) . '</p></div>'
            . $this->buildHistoryPeriodSelector($preset, $presetKey, $interactive)
            . '</header>'
            . $noticeHtml
            . '<section class="lmnb-history-grid">' . implode('', $cards) . '</section>'
            . $this->blumeSourceHtml($retrievedAt, true)
            . '</main>';
    }

    /**
     * buildHistoryPeriodSelector
     *
     * Erstellt die Bedienelemente der Zeitraumwahl.
     *
     * Rendert Preset-Schaltflächen, kompakte Auswahl, CSV-Download und bei Bedarf das Formular für einen freien
     * Zeitraum.
     *
     * @param array{period: string, timespan: string, caption: string, buttonCaption: string} $preset Definition des ausgewählten Zeitraums
     * @param string $presetKey Schlüssel des ausgewählten Zeitraums
     * @param bool $interactive True für eine bedienbare Darstellung, false für statischen Webinhalt
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function buildHistoryPeriodSelector(array $preset, string $presetKey, bool $interactive): string
    {
        $summary = $this->historySelectionSummary($preset, $presetKey);

        if (!$interactive) {
            return '<div class="lmnb-history-period">'
                . $this->escapeHtml($this->historyPresetCaption($preset, $presetKey))
                . '<small>' . $this->escapeHtml($summary) . '</small></div>';
        }

        $buttons = [];
        $options = [];

        foreach (self::HISTORY_PRESETS as $key => $definition) {
            $active = $key === $presetKey;
            $caption = $this->Translate($definition['buttonCaption']);
            $fullCaption = $this->Translate($definition['caption']);

            $buttons[] = '<button type="button" class="lmnb-history-period-button' . ($active ? ' active' : '')
                . '" data-preset="' . $this->escapeHtml($key)
                . '" aria-pressed="' . ($active ? 'true' : 'false')
                . '" title="' . $this->escapeHtml($fullCaption)
                . '" onclick="lmnbSelectHistoryPreset(\'' . $this->escapeHtml($key) . '\')">'
                . $this->escapeHtml($caption) . '</button>';

            $options[] = '<option value="' . $this->escapeHtml($key) . '"' . ($active ? ' selected' : '') . '>'
                . $this->escapeHtml($fullCaption) . '</option>';
        }

        $customForm = $presetKey === self::HISTORY_CUSTOM_PRESET
            ? $this->buildCustomHistoryRangeForm()
            : '';

        return '<div class="lmnb-history-period lmnb-history-period-interactive">'
            . '<div class="lmnb-history-period-toolbar"><div class="lmnb-history-period-buttons" role="group" aria-label="'
            . $this->escapeHtml($this->Translate('Select displayed period')) . '">' . implode('', $buttons) . '</div>'
            . '<button type="button" class="lmnb-history-period-button lmnb-history-download-button"'
            . ' onclick="lmnbDownloadHistoryCsv()" title="'
            . $this->escapeHtml($this->Translate('Download displayed history as CSV')) . '">'
            . $this->escapeHtml($this->Translate('Download CSV')) . '</button></div>'
            . '<div class="lmnb-history-period-compact"><select class="lmnb-history-period-select" aria-label="'
            . $this->escapeHtml($this->Translate('Select displayed period'))
            . '" onchange="lmnbSelectHistoryPreset(this.value)">' . implode('', $options) . '</select>'
            . '<button type="button" class="lmnb-history-period-button lmnb-history-download-button"'
            . ' onclick="lmnbDownloadHistoryCsv()" title="'
            . $this->escapeHtml($this->Translate('Download displayed history as CSV')) . '">'
            . $this->escapeHtml($this->Translate('CSV')) . '</button></div>'
            . '<small>' . $this->escapeHtml($summary) . '</small>'
            . '<span class="lmnb-history-loading" aria-live="polite">'
            . $this->escapeHtml($this->Translate('Loading historical values...')) . '</span>'
            . $customForm . '</div>';
    }

    /**
     * historyPresetCaption
     *
     * Ermittelt die Bezeichnung eines Historienpresets.
     *
     * Liefert die übersetzte Kurzbezeichnung für ein vordefiniertes oder frei gewähltes Verlaufsintervall.
     *
     * @param array{period: string, timespan: string, caption: string, buttonCaption: string} $preset Definition des ausgewählten Zeitraums
     * @param string $presetKey Schlüssel des ausgewählten Zeitraums
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function historyPresetCaption(array $preset, string $presetKey): string
    {
        return $this->Translate($presetKey === self::HISTORY_CUSTOM_PRESET ? 'Custom period' : $preset['caption']);
    }

    /**
     * historySelectionSummary
     *
     * Erstellt die Zusammenfassung der aktuellen Historienauswahl.
     *
     * Formatiert Zeitraum und Aggregationsperiode der aktiven Auswahl als kompakten Informationstext für die Verlaufskachel.
     *
     * @param array{period: string, timespan: string, caption: string, buttonCaption: string} $preset Definition des ausgewählten Zeitraums
     * @param string $presetKey Schlüssel des ausgewählten Zeitraums
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function historySelectionSummary(array $preset, string $presetKey): string
    {
        $periodCaption = $this->Translate($this->historyPeriodCaption($preset['period']));
        if ($presetKey !== self::HISTORY_CUSTOM_PRESET) {
            return $periodCaption;
        }

        $selection = $this->customHistorySelection();
        $range = $this->formatCustomHistorySelection($selection);

        return $periodCaption . ' · ' . $range;
    }

    /**
     * formatCustomHistorySelection
     *
     * Formatiert den frei gewählten Historienzeitraum.
     *
     * Bereitet Start, Ende und Messperiode der aktuellen freien Auswahl für Beschriftungen und Eingabefelder der
     * Visualisierung auf.
     *
     * @param array{startDate: string, startHour: int, endDate: string, endHour: int, period: string} $selection Ausgewählte Zeitraumkonfiguration
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function formatCustomHistorySelection(array $selection): string
    {
        $start = $this->customHistoryDateTime($selection['startDate'], $selection['startHour']);
        $end = $this->customHistoryDateTime($selection['endDate'], $selection['endHour']);

        return $selection['period'] === '1h'
            ? $start->format('d.m.Y H:00') . ' – ' . $end->format('d.m.Y H:00')
            : $start->format('d.m.Y') . ' – ' . $end->format('d.m.Y');
    }

    /**
     * buildCustomHistoryRangeForm
     *
     * Erstellt das Formular für einen freien Historienzeitraum.
     *
     * Rendert Datums-, Stunden- und Periodenauswahl sowie die Aktion zum Laden des benutzerdefinierten Zeitbereichs.
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function buildCustomHistoryRangeForm(): string
    {
        $selection = $this->customHistorySelection();
        $hourOptions = [];
        for ($hour = 0; $hour <= 23; $hour++) {
            $hourOptions[$hour] = sprintf('%02d:00', $hour);
        }

        $startHourOptions = [];
        $endHourOptions = [];
        foreach ($hourOptions as $hour => $caption) {
            $startHourOptions[] = '<option value="' . $hour . '"'
                . ($hour === $selection['startHour'] ? ' selected' : '') . '>' . $caption . '</option>';
            $endHourOptions[] = '<option value="' . $hour . '"'
                . ($hour === $selection['endHour'] ? ' selected' : '') . '>' . $caption . '</option>';
        }

        $periodOptions = [];
        foreach (['1h', '24h', '1m', '1y'] as $period) {
            $periodOptions[] = '<option value="' . $period . '"'
                . ($period === $selection['period'] ? ' selected' : '') . '>'
                . $this->escapeHtml($this->Translate($this->historyPeriodCaption($period))) . '</option>';
        }

        return '<form class="lmnb-history-custom" onsubmit="lmnbApplyCustomHistoryRange(event)">'
            . '<label><span>' . $this->escapeHtml($this->Translate('From')) . '</span>'
            . '<div class="lmnb-history-custom-date"><input id="lmnb-history-custom-start-date" type="date" value="'
            . $this->escapeHtml($selection['startDate']) . '" required>'
            . '<select id="lmnb-history-custom-start-hour" aria-label="'
            . $this->escapeHtml($this->Translate('Start hour')) . '">' . implode('', $startHourOptions) . '</select></div></label>'
            . '<label><span>' . $this->escapeHtml($this->Translate('To')) . '</span>'
            . '<div class="lmnb-history-custom-date"><input id="lmnb-history-custom-end-date" type="date" value="'
            . $this->escapeHtml($selection['endDate']) . '" required>'
            . '<select id="lmnb-history-custom-end-hour" aria-label="'
            . $this->escapeHtml($this->Translate('End hour')) . '">' . implode('', $endHourOptions) . '</select></div></label>'
            . '<label><span>' . $this->escapeHtml($this->Translate('Aggregation')) . '</span>'
            . '<select id="lmnb-history-custom-period">' . implode('', $periodOptions) . '</select></label>'
            . '<button type="submit" class="lmnb-history-custom-apply">'
            . $this->escapeHtml($this->Translate('Apply period')) . '</button>'
            . '<p class="lmnb-history-custom-hint">'
            . $this->escapeHtml(sprintf(
                $this->Translate('For performance reasons, hourly values are limited to %d days per request.'),
                self::HISTORY_CUSTOM_MAX_HOURLY_DAYS
            )) . '</p></form>';
    }

    /**
     * buildHistoryVisualizationMessage
     *
     * Erstellt eine Nachricht für die HTML-SDK-Verlaufskachel.
     *
     * Kodiert aktualisierten HTML-Inhalt und optionale Hinweise in das von UpdateVisualizationValue erwartete
     * Nachrichtenformat.
     *
     * @param string $notice Optionaler Hinweistext für die Visualisierung
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function buildHistoryVisualizationMessage(string $notice = ''): string
    {
        return $this->encodeJson(
            ['html' => $this->buildHistoryVisualizationContent($notice)],
            '{"html":""}'
        );
    }

    /**
     * buildHistoryVisualizationContent
     *
     * Erstellt den Inhalt der HTML-SDK-Verlaufskachel.
     *
     * Rendert den aktuellen Verlauf mit interaktiver Steuerung und dem für die Instanzkachel benötigten Layout.
     *
     * @param string $notice Optionaler Hinweistext für die Visualisierung
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function buildHistoryVisualizationContent(string $notice = ''): string
    {
        $presetKey = $this->selectedHistoryPresetKey();
        $preset = $this->historyPreset($presetKey);
        $station = $this->readCachedStation();

        if (!$this->ReadPropertyBoolean('HistoryEnabled')) {
            return $this->buildHistoryPlaceholderContent(
                $station,
                $preset,
                $presetKey,
                $this->Translate('Historical measurement trends are disabled. Enable them in the instance configuration.'),
                $notice,
                false
            );
        }

        $cache = $this->readHistoryVisualizationCache();
        $cachePreset = $cache['preset'] ?? null;
        $cachedPresetDefinition = $cache['presetDefinition'] ?? null;
        $components = $cache['components'] ?? null;
        $series = $cache['series'] ?? null;

        if (
            !is_string($cachePreset)
            || !isset(self::HISTORY_PRESETS[$cachePreset])
            || !is_array($components)
            || !is_array($series)
        ) {
            return $this->buildHistoryPlaceholderContent(
                $station,
                $preset,
                $presetKey,
                $this->Translate('Historical data has not been loaded yet.'),
                $notice
            );
        }

        $presetKey = $cachePreset;
        if (
            is_array($cachedPresetDefinition)
            && is_string($cachedPresetDefinition['period'] ?? null)
            && is_string($cachedPresetDefinition['timespan'] ?? null)
            && is_string($cachedPresetDefinition['caption'] ?? null)
            && is_string($cachedPresetDefinition['buttonCaption'] ?? null)
        ) {
            $preset = [
                'period'        => $cachedPresetDefinition['period'],
                'timespan'      => $cachedPresetDefinition['timespan'],
                'caption'       => $cachedPresetDefinition['caption'],
                'buttonCaption' => $cachedPresetDefinition['buttonCaption']
            ];
        } else {
            $preset = $this->historyPreset($presetKey);
        }

        return $this->buildHistoryContent($station, $components, $series, $preset, $presetKey, true, $notice, (int) ($cache['updated'] ?? 0));
    }

    /**
     * buildHistoryPlaceholderContent
     *
     * Erstellt einen Platzhalter für die Verlaufskachel.
     *
     * Zeigt einen verständlichen Hinweis, solange die Historie deaktiviert ist oder noch keine verwertbaren
     * Verlaufsdaten vorliegen.
     *
     * @param array<string, mixed> $station Metadaten der Messstation
     * @param array{period: string, timespan: string, caption: string, buttonCaption: string} $preset Definition des ausgewählten Zeitraums
     * @param string $presetKey Schlüssel des ausgewählten Zeitraums
     * @param string $message Text der Meldung oder Fehlermeldung
     * @param string $notice Optionaler Hinweistext für die Visualisierung
     * @param bool $interactive True für eine bedienbare Darstellung, false für statischen Webinhalt
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function buildHistoryPlaceholderContent(
        array $station,
        array $preset,
        string $presetKey,
        string $message,
        string $notice = '',
        bool $interactive = true
    ): string {
        $stationName = $this->stringValue($station['name'] ?? null, $this->ReadPropertyString('StationCode'));
        $noticeHtml = $notice !== ''
            ? '<div class="lmnb-history-notice" role="status">' . $this->escapeHtml($notice) . '</div>'
            : '';

        return '<main id="lmnb-history-root" class="lmnb-history">'
            . '<header class="lmnb-history-header"><div><h1>'
            . $this->escapeHtml($this->Translate('Historical measurement trends'))
            . '</h1><p>' . $this->escapeHtml($stationName) . '</p></div>'
            . $this->buildHistoryPeriodSelector($preset, $presetKey, $interactive)
            . '</header>'
            . $noticeHtml
            . '<section class="lmnb-history-grid"><article class="lmnb-history-card lmnb-history-empty"><strong>'
            . $this->escapeHtml($message)
            . '</strong></article></section></main>';
    }

    /**
     * writeHistoryVisualizationCache
     *
     * Speichert den gerenderten Verlaufscache.
     *
     * Kodiert die aufbereiteten Verlaufsergebnisse und legt sie für Webinhalt, Instanzkachel und CSV-Export im
     * Instanzattribut ab.
     *
     * @param string $presetKey Schlüssel des ausgewählten Zeitraums
     * @param array $preset Definition des ausgewählten Zeitraums
     * @param array<string, array<string, mixed>> $components Messkomponenten für die Verarbeitung
     * @param array<string, list<array{timestamp: int, value: float}>> $series Aufbereitete Messreihe beziehungsweise Liste von Messreihen
     * @param int $retrievedAt Zeitpunkt des API-Abrufs
     *
     * @return void Kein Rückgabewert
     */
    private function writeHistoryVisualizationCache(
        string $presetKey,
        array $preset,
        array $components,
        array $series,
        int $retrievedAt
    ): void {
        $this->WriteAttributeString(
            'HistoryVisualizationCache',
            $this->encodeJson(
                [
                    'preset'           => $presetKey,
                    'presetDefinition' => $preset,
                    'components'       => $components,
                    'series'           => $series,
                    'updated'          => $retrievedAt
                ],
                '{}'
            )
        );
    }

    /**
     * readHistoryVisualizationCache
     *
     * Liest den gerenderten Verlaufscache.
     *
     * Dekodiert die zuletzt gespeicherten Verlaufsdaten und liefert eine validierte Struktur für Darstellung und
     * Export zurück.
     *
     * @return array<string, mixed> Aufbereitete Daten in der beschriebenen Struktur
     */
    private function readHistoryVisualizationCache(): array
    {
        try {
            $cache = json_decode($this->ReadAttributeString('HistoryVisualizationCache'), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return [];
        }

        return is_array($cache) && !array_is_list($cache) ? $cache : [];
    }

    /**
     * pushHistoryVisualizationUpdate
     *
     * Aktualisiert die interaktive Verlaufskachel.
     *
     * Überträgt den neu gerenderten Verlauf und optional einen Hinweis über UpdateVisualizationValue an die HTML-SDK-Darstellung.
     *
     * @param string $notice Optionaler Hinweistext für die Visualisierung
     *
     * @return void Kein Rückgabewert
     */
    private function pushHistoryVisualizationUpdate(string $notice = ''): void
    {
        try {
            $this->UpdateVisualizationValue($this->buildHistoryVisualizationMessage($notice));
        } catch (Throwable $exception) {
            $this->SendDebug(__FUNCTION__, sprintf('%s: %s', $exception::class, $exception->getMessage()), 0);
        }
    }

    /**
     * buildHistoryCard
     *
     * Erstellt eine Messwertkarte des historischen Verlaufs.
     *
     * Rendert Statistik, Einheit, Zeitraum und SVG-Diagramm einer einzelnen ausgewählten Messkomponente.
     *
     * @param string $core Code der Kernkomponente
     * @param array<string, mixed> $definition Grenzwert- oder Komponentenbeschreibung für die Auswertung
     * @param list<array{timestamp: int, value: float}> $points Zu verarbeitende Messpunkte
     * @param string $period Mess- oder Aggregationsperiode
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function buildHistoryCard(string $core, array $definition, array $points, string $period): string
    {
        $caption = $this->Translate($this->stringValue($definition['caption'] ?? null, strtoupper($core)));
        $unit = $this->stringValue($definition['unit'] ?? null);
        $digits = max(0, min(6, $this->integerValue($definition['decimalPoints'] ?? null, 2)));

        if ($points === []) {
            return '<article class="lmnb-history-card lmnb-history-empty"><div class="lmnb-history-card-head"><h2>'
                . $this->escapeHtml($caption) . '</h2><span>' . $this->escapeHtml($unit) . '</span></div><p>'
                . $this->escapeHtml($this->Translate('No historical values are available for this component and period.'))
                . '</p></article>';
        }

        $values = array_column($points, 'value');
        $minimum = min($values);
        $maximum = max($values);
        $average = array_sum($values) / count($values);
        $latest = $points[array_key_last($points)]['value'];
        $firstTimestamp = $points[0]['timestamp'];
        $lastTimestamp = $points[array_key_last($points)]['timestamp'];

        return '<article class="lmnb-history-card"><div class="lmnb-history-card-head"><div><h2>'
            . $this->escapeHtml($caption) . '</h2><p>'
            . $this->escapeHtml($this->formatHistoryRange($firstTimestamp, $lastTimestamp, $period))
            . '</p></div><span>' . $this->escapeHtml($unit) . '</span></div>'
            . '<div class="lmnb-history-stats">'
            . $this->historyStat($this->Translate('Latest'), $latest, $digits, $unit)
            . $this->historyStat($this->Translate('Minimum'), $minimum, $digits, $unit)
            . $this->historyStat($this->Translate('Average'), $average, $digits, $unit)
            . $this->historyStat($this->Translate('Maximum'), $maximum, $digits, $unit)
            . '</div>'
            . $this->buildHistorySvg($points, $digits, $period, $unit, $caption)
            . '<footer>' . sprintf(
                $this->escapeHtml($this->Translate('%d valid measuring points')),
                count($points)
            ) . '</footer></article>';
    }

    /**
     * historyStat
     *
     * Erzeugt ein Statistikfeld für den Verlauf.
     *
     * Formatiert Beschriftung, Zahlenwert und Einheit als kompakte Statistik innerhalb einer Messwertkarte.
     *
     * @param string $caption Anzuzeigende Beschriftung
     * @param float $value Zu verarbeitender Wert
     * @param int $digits Anzahl der Nachkommastellen
     * @param string $unit Einheit des Messwertes
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function historyStat(string $caption, float $value, int $digits, string $unit): string
    {
        return '<div><span>' . $this->escapeHtml($caption) . '</span><strong>'
            . $this->escapeHtml($this->formatHistoryNumber($value, $digits))
            . ($unit !== '' ? '<small> ' . $this->escapeHtml($unit) . '</small>' : '')
            . '</strong></div>';
    }

    /**
     * buildHistorySvg
     *
     * Erstellt das SVG-Diagramm einer Messreihe.
     *
     * Skaliert Zeit- und Messwerte in den Zeichenbereich und rendert Raster, Achsen, Linie sowie Beschriftungen als
     * responsives SVG.
     *
     * @param list<array{timestamp: int, value: float}> $allPoints Vollständige Liste der verfügbaren Messpunkte
     * @param int $digits Anzahl der Nachkommastellen
     * @param string $period Mess- oder Aggregationsperiode
     * @param string $unit Einheit des Messwertes
     * @param string $caption Anzuzeigende Beschriftung
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function buildHistorySvg(array $allPoints, int $digits, string $period, string $unit, string $caption): string
    {
        $points = $this->sampleHistoryPoints($allPoints, self::HISTORY_MAX_POINTS);
        $values = array_column($points, 'value');
        $minimum = min($values);
        $maximum = max($values);

        if (abs($maximum - $minimum) < 0.000001) {
            $padding = max(1.0, abs($maximum) * 0.1);
            $minimum -= $padding;
            $maximum += $padding;
        } else {
            $padding = ($maximum - $minimum) * 0.08;
            $minimum -= $padding;
            $maximum += $padding;
        }

        $width = 800.0;
        $height = 270.0;
        $left = 68.0;
        $right = 20.0;
        $top = 18.0;
        $bottom = 46.0;
        $plotWidth = $width - $left - $right;
        $plotHeight = $height - $top - $bottom;
        $range = $maximum - $minimum;
        $firstTimestamp = $points[0]['timestamp'];
        $lastTimestamp = $points[array_key_last($points)]['timestamp'];
        $timeRange = max(1, $lastTimestamp - $firstTimestamp);

        $polylinePoints = [];
        $coordinates = [];

        foreach ($points as $point) {
            $x = $left + (($point['timestamp'] - $firstTimestamp) / $timeRange) * $plotWidth;
            $y = $top + (($maximum - $point['value']) / $range) * $plotHeight;

            $polylinePoints[] = $this->formatSvgNumber($x) . ',' . $this->formatSvgNumber($y);
            $coordinates[] = ['x' => $x, 'y' => $y];
        }

        $grid = [];
        for ($index = 0; $index <= 4; $index++) {
            $fraction = $index / 4;
            $y = $top + $fraction * $plotHeight;
            $value = $maximum - $fraction * $range;

            $grid[] = '<line class="lmnb-history-gridline" style="stroke:var(--grid) !important;stroke-width:1 !important" x1="' . $this->formatSvgNumber($left)
                . '" y1="' . $this->formatSvgNumber($y)
                . '" x2="' . $this->formatSvgNumber($width - $right)
                . '" y2="' . $this->formatSvgNumber($y)
                . '"/><text class="lmnb-history-axis-label lmnb-history-axis-y" style="fill:var(--muted) !important;font-size:12px !important;text-anchor:end" x="' . $this->formatSvgNumber($left - 9)
                . '" y="' . $this->formatSvgNumber($y + 4)
                . '">' . $this->escapeHtml($this->formatHistoryNumber($value, $digits)) . '</text>';
        }

        $xLabels = [];
        $tickCount = min(5, count($points));
        $used = [];

        for ($index = 0; $index < $tickCount; $index++) {
            $pointIndex = $tickCount === 1
                ? 0
                : (int) round($index * (count($points) - 1) / ($tickCount - 1));

            if (isset($used[$pointIndex])) {
                continue;
            }

            $used[$pointIndex] = true;
            $point = $points[$pointIndex];
            $x = $left + (($point['timestamp'] - $firstTimestamp) / $timeRange) * $plotWidth;

            $anchorClass = $pointIndex === 0
                ? ' start'
                : ($pointIndex === count($points) - 1 ? ' end' : '');

            $xLabels[] = '<line class="lmnb-history-gridline lmnb-history-gridline-vertical" style="stroke:var(--grid) !important;stroke-width:1 !important;opacity:.55" x1="' . $this->formatSvgNumber($x)
                . '" y1="' . $this->formatSvgNumber($top)
                . '" x2="' . $this->formatSvgNumber($x)
                . '" y2="' . $this->formatSvgNumber($height - $bottom)
                . '"/><text class="lmnb-history-axis-label lmnb-history-axis-x' . $anchorClass . '" style="fill:var(--muted) !important;font-size:12px !important;text-anchor:middle" x="' . $this->formatSvgNumber($x)
                . '" y="' . $this->formatSvgNumber($height - 14)
                . '">' . $this->escapeHtml($this->formatHistoryTimestamp($point['timestamp'], $period)) . '</text>';
        }

        $latestCoordinate = $coordinates[array_key_last($coordinates)];
        $aria = sprintf(
            '%s, %s, %d %s',
            $caption,
            $unit,
            count($allPoints),
            $this->Translate('valid measuring points')
        );

        return '<div class="lmnb-history-chart"><svg class="lmnb-history-svg" viewBox="0 0 800 270" preserveAspectRatio="xMidYMid meet" role="img" aria-label="'
            . $this->escapeHtml($aria) . '">'
            . implode('', $grid)
            . implode('', $xLabels)
            . '<polyline class="lmnb-history-series-line" points="' . implode(' ', $polylinePoints)
            . '" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke" style="fill:none !important;stroke:var(--accent) !important;stroke-width:2.6 !important"/>'
            . '<circle class="lmnb-history-latest-point" cx="' . $this->formatSvgNumber($latestCoordinate['x'])
            . '" cy="' . $this->formatSvgNumber($latestCoordinate['y'])
            . '" r="5" style="fill:var(--accent) !important;stroke:var(--surface) !important;stroke-width:3 !important"/>'
            . '</svg></div>';
    }

    /**
     * formatSvgNumber
     *
     * Formatiert eine Zahl für SVG-Koordinaten.
     *
     * Erzeugt eine locale-unabhängige Dezimaldarstellung mit Punkt als Trennzeichen und entfernt überflüssige
     * Nachkommastellen.
     *
     * @param float $value Zu verarbeitender Wert
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function formatSvgNumber(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }

    /**
     * sampleHistoryPoints
     *
     * Reduziert eine Messpunktreihe für die Diagrammdarstellung.
     *
     * Wählt bei großen Datenmengen repräsentative Punkte aus und bewahrt dabei Anfang, Ende und den zeitlichen Verlauf.
     *
     * @param list<array{timestamp: int, value: float}> $points Zu verarbeitende Messpunkte
     * @param int $maximum Maximale Anzahl der zurückzugebenden Messpunkte
     *
     * @return list<array{timestamp: int, value: float}> Aufbereitete Daten in der beschriebenen Struktur
     */
    private function sampleHistoryPoints(array $points, int $maximum): array
    {
        $count = count($points);
        if ($count <= $maximum || $maximum < 2) {
            return $points;
        }

        $sampled = [];
        $used = [];

        for ($index = 0; $index < $maximum; $index++) {
            $sourceIndex = (int) round($index * ($count - 1) / ($maximum - 1));
            if (isset($used[$sourceIndex])) {
                continue;
            }
            $used[$sourceIndex] = true;
            $sampled[] = $points[$sourceIndex];
        }

        return $sampled;
    }

    /**
     * buildHistoryEmptyHtml
     *
     * Erstellt die Leerdarstellung eines Verlaufs.
     *
     * Rendert einen Hinweis, wenn für die ausgewählte Komponente oder den gewählten Zeitraum keine Messwerte vorhanden
     * sind.
     *
     * @param string $message Text der Meldung oder Fehlermeldung
     * @param bool $ipsView True für die optionale IPSView-Ausgabe, false für die native Symcon-Ausgabe
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function buildHistoryEmptyHtml(string $message, bool $ipsView = false): string
    {
        $presetKey = $this->selectedHistoryPresetKey();
        $preset = $this->historyPreset($presetKey);

        return $this->buildHistoryWebContentDocument(
            $this->buildHistoryPlaceholderContent(
                $this->readCachedStation(),
                $preset,
                $presetKey,
                $message
            ),
            $ipsView
        );
    }

    /**
     * buildHistoryWebContentDocument
     *
     * Erstellt das vollständige HistoryHtml-Dokument.
     *
     * Kombiniert gemeinsamen Visualisierungshelper, modulspezifische Styles, Interaktionsskript und gerenderten
     * Verlaufsinhalt zu einem eigenständigen Webinhalt.
     *
     * @param string $content Zu verarbeitender Inhalt
     * @param bool $ipsView True für die optionale IPSView-Ausgabe, false für die native Symcon-Ausgabe
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function buildHistoryWebContentDocument(string $content, bool $ipsView = false): string
    {
        $configuration = [
            'templateAsset' => 'history.html',
            'styleAsset'    => 'history.css',
            'scriptAsset'   => 'history.js',
            'language'      => 'de',
            'classes'       => [
                $ipsView ? 'ipsview-mode' : 'symcon-mode',
                'lmnb-history-page',
                $ipsView ? 'lmnb-ipsview-page' : 'lmnb-symcon-page'
            ],
            'title'         => $this->Translate('Historical measurement trends'),
            'state'         => ['html' => $content],
            'runtime'       => [
                'hookUrl' => $this->historyHookUrl(),
                'csvUrl'  => $this->historyCsvHookUrl()
            ],
            'translations' => [
                'requestError' => $this->Translate('The history request could not be sent. Please reload the visualization and try again.')
            ],
            'replacements' => [
                '{{HISTORY_CONTAINER_CLASS}}' => 'lmnb-history-web-content',
                '{{INITIAL_CONTENT}}'         => $content
            ]
        ];

        if (isset($this->VisuToolkitDesign($ipsView)['borderRadius'])) {
            $configuration['classes'][] = 'lmnb-design-radius';
        }
        if ($ipsView) {
            $configuration['rootFontSize'] = $this->IPSViewStyleRootFontSize();
            $configuration['ipsViewStyle'] = $this->IPSViewStyleCSSVariables(':root') . $this->VisuToolkitStatusCSS(true);
        } else {
            $configuration['visualizationTheme'] = $this->VisualizationThemeCSS() . $this->VisuToolkitStatusCSS();
        }

        return $this->RenderVisualizationHTMLPage($ipsView, $configuration);
    }

    /**
     * renderStationInformationDocument
     *
     * Erzeugt das vollständige Dokument der eigenständigen Stationsinformationsseite.
     *
     * Übergibt den modulspezifischen Inhalt, die Assets und den zentralen IPSView-Stil an den gemeinsamen
     * HTML-Seitenvertrag.
     *
     * @param string $content Bereits sicher aufbereiteter Inhalt der Stationsinformation
     * @param bool $ipsView True für die optionale IPSView-Ausgabe, false für die native Symcon-Ausgabe
     *
     * @return string Vollständig gerendertes HTML-Dokument
     */
    private function renderStationInformationDocument(string $content, bool $ipsView = false): string
    {
        $configuration = [
            'templateAsset' => 'station-info.html',
            'styleAsset'    => 'station-info.css',
            'scriptAsset'   => 'station-info.js',
            'language'      => 'de',
            'classes'       => [
                $ipsView ? 'ipsview-mode' : 'symcon-mode',
                'lmnb-station-info-page',
                $ipsView ? 'lmnb-ipsview-page' : 'lmnb-symcon-page'
            ],
            'title'         => $this->Translate('Station information'),
            'state'         => null,
            'runtime'       => null,
            'translations'  => [],
            'options'       => [],
            'replacements'  => [
                '{{INITIAL_CONTENT}}' => $content
            ]
        ];

        if (isset($this->VisuToolkitDesign($ipsView)['borderRadius'])) {
            $configuration['classes'][] = 'lmnb-design-radius';
        }
        if ($ipsView) {
            $configuration['rootFontSize'] = $this->IPSViewStyleRootFontSize();
            $configuration['ipsViewStyle'] = $this->IPSViewStyleCSSVariables(':root') . $this->VisuToolkitStatusCSS(true);
        } else {
            $configuration['visualizationTheme'] = $this->VisualizationThemeCSS() . $this->VisuToolkitStatusCSS();
        }

        return $this->RenderVisualizationHTMLPage($ipsView, $configuration);
    }

    /**
     * refreshIPSViewVisualizationPages
     *
     * Aktualisiert die optionalen IPSView-Seiten der Stationsinstanz.
     *
     * Rendert Stationsinformationen und historischen Verlauf nach Änderungen an der gemeinsamen IPSView-Stilquelle
     * erneut, ohne Messdaten neu von der API anzufordern.
     *
     * @return void Kein Rückgabewert
     */
    private function refreshIPSViewVisualizationPages(): void
    {
        if (!$this->IsIPSViewHTMLPageEnabled()) {
            return;
        }

        $this->refreshStationInformationHtml();
        $this->refreshHistoryHtmlDocument();
    }

    /**
     * historyPeriodCaption
     *
     * Ermittelt die Bezeichnung einer Historienperiode.
     *
     * Übersetzt den API-Code der Aggregationsperiode in eine lesbare Beschriftung für die Verlaufsausgabe.
     *
     * @param string $period Mess- oder Aggregationsperiode
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function historyPeriodCaption(string $period): string
    {
        return match ($period) {
            '1h'    => 'Hourly values',
            '24h'   => 'Daily values',
            '1m'    => 'Monthly values',
            '1y'    => 'Annual values',
            default => $period
        };
    }

    /**
     * formatHistoryRange
     *
     * Formatiert den Zeitraum eines Verlaufs.
     *
     * Erzeugt abhängig von Preset und Messperiode eine lesbare Start-/Endangabe für den Kopf der Verlaufsdarstellung.
     *
     * @param int $start Beginn des auszuwertenden Zeitraums
     * @param int $end Ende des auszuwertenden Zeitraums
     * @param string $period Mess- oder Aggregationsperiode
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function formatHistoryRange(int $start, int $end, string $period): string
    {
        return $this->formatHistoryTimestamp($start, $period) . ' – ' . $this->formatHistoryTimestamp($end, $period);
    }

    /**
     * formatHistoryTimestamp
     *
     * Formatiert einen Zeitstempel des Verlaufs.
     *
     * Wandelt einen Unix-Zeitstempel passend zur verwendeten Messperiode in eine kompakte Datums- oder Uhrzeitangabe
     * um.
     *
     * @param int $timestamp Unix-Zeitstempel
     * @param string $period Mess- oder Aggregationsperiode
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function formatHistoryTimestamp(int $timestamp, string $period): string
    {
        return match ($period) {
            '1h'    => date('d.m. H:i', $timestamp),
            '24h'   => date('d.m.Y', $timestamp),
            '1m'    => date('m/Y', $timestamp),
            '1y'    => date('Y', $timestamp),
            default => date('d.m.Y H:i', $timestamp)
        };
    }

    /**
     * formatHistoryNumber
     *
     * Formatiert einen Messwert des Verlaufs.
     *
     * Rundet den Zahlenwert auf die vorgegebenen Nachkommastellen und erzeugt eine lokalisierte Ausgabe für Statistik
     * und Diagramm.
     *
     * @param float $value Zu verarbeitender Wert
     * @param int $digits Anzahl der Nachkommastellen
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function formatHistoryNumber(float $value, int $digits): string
    {
        $formatted = number_format($value, $digits, '.', '');

        if ($digits > 0) {
            $formatted = rtrim(rtrim($formatted, '0'), '.');
        }

        return $formatted;
    }

}
