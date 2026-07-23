<?php

declare(strict_types=1);

trait LMNBStationVisualization
{
    public function GetVisualizationTile(): string
    {
        $message = $this->buildHistoryVisualizationMessage();

        try {
            $encodedMessage = json_encode(
                $message,
                JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES
            );
        } catch (JsonException) {
            $encodedMessage = '"{\"html\":\"\"}"';
        }

        return strtr($this->visualizationAsset('history-tile.html'), [
            '{{THEME_SCRIPT}}'    => $this->visualizationThemeScript(),
            '{{HISTORY_CSS}}'     => $this->historyCss(),
            '{{HISTORY_SCRIPT}}'  => $this->historyVisualizationScript(),
            '{{INITIAL_MESSAGE}}' => $encodedMessage,
            '{{CSV_URL}}'         => $this->encodeJavascriptValue($this->historyCsvHookUrl())
        ]);
    }

    private function refreshStationInformationHtml(): void
    {
        if (!$this->variableExists('StationInfoHtml')) {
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
            $html = $this->buildStationInformationPlaceholderHtml(
                $this->Translate('Station information has not been loaded yet.')
            );
        } else {
            $html = $this->buildStationInformationHtml(
                $station,
                $this->readCachedComponentDefinitions()
            );
        }

        if ($this->stringVariableValue('StationInfoHtml') !== $html) {
            $this->SetValue('StationInfoHtml', $html);
        }
    }

    private function buildStationInformationPlaceholderHtml(string $message): string
    {
        $content = '<main class="lmnb-station-info"><section class="lmnb-info-card lmnb-info-empty">'
            . '<h1>' . $this->escapeHtml($this->Translate('Station information')) . '</h1>'
            . '<p>' . $this->escapeHtml($message) . '</p>'
            . '</section></main>';

        return SymconVisualizationHelper::document(
            $content,
            $this->visualizationThemeMode(),
            $this->stationInformationCss()
        );
    }

    /**
     * @param array<string, mixed>       $station
     * @param list<array<string, mixed>> $componentDefinitions
     */
    private function buildStationInformationHtml(array $station, array $componentDefinitions): string
    {
        $stationName = $this->stringValue(
            $station['name'] ?? null,
            $this->ReadPropertyString('StationCode')
        );
        $stationCode = $this->stringValue($station['code'] ?? null, $this->ReadPropertyString('StationCode'));
        $euCode = $this->stringValue($station['codeEu'] ?? null);
        $address = $this->stringValue($station['address'] ?? null);
        $measuringStart = $this->formatDate($station['measuringStart'] ?? null);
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

        $dataStatus = $this->integerVariableValue('DataStatus', self::DATA_STATUS_UNKNOWN);
        $maximumAge = $this->integerVariableValue('LastMeasurementAge', -1);
        $lastMeasurement = $this->integerVariableValue('LastMeasurement', 0);
        $lastSuccessfulUpdate = $this->integerVariableValue('LastSuccessfulUpdate', 0);
        $missingComponents = $this->stringVariableValue('MissingComponents');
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

        $selectedStatusCards = $this->buildSelectedComponentStatusCards($station, $componentDefinitions);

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
            . '</main>';

        return SymconVisualizationHelper::document(
            $content,
            $this->visualizationThemeMode(),
            $this->stationInformationCss()
        );
    }

    /**
     * @param array<string, mixed>       $station
     * @param list<array<string, mixed>> $componentDefinitions
     *
     * @return list<array{core: string, caption: string, unit: string, periods: array<string, string>}>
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
            static function (string $left, string $right): int {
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
     * @param array<string, mixed>       $station
     * @param list<array<string, mixed>> $componentDefinitions
     */
    private function buildSelectedComponentStatusCards(array $station, array $componentDefinitions): string
    {
        $availableComponents = $this->buildAvailableComponents($station, $componentDefinitions);
        $selectedComponents = $this->resolveSelectedComponents($availableComponents);
        if ($selectedComponents === []) {
            return '<p class="lmnb-info-message">'
                . $this->escapeHtml($this->Translate('No measuring components are selected for regular updates.'))
                . '</p>';
        }

        $states = $this->readComponentMeasurementStates();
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

    /** @return list<string> */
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

    /** @param array<string, mixed> $station */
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

    private function stationInformationItem(string $caption, string $value): string
    {
        return '<div><dt>' . $this->escapeHtml($caption) . '</dt><dd>'
            . $this->escapeHtml($value !== '' ? $value : '—') . '</dd></div>';
    }

    private function formatStationTimestamp(int $timestamp): string
    {
        return $timestamp > 0 ? date('d.m.Y H:i', $timestamp) : $this->Translate('Not available');
    }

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

    private function componentPeriodCaption(string $period): string
    {
        return $this->Translate(match (strtolower($period)) {
            '1h'  => 'Hourly values',
            '8h'  => '8-hour values',
            '24h', '1d' => 'Daily values',
            '1m'  => 'Monthly values',
            '12m' => '12-month values',
            '1y'  => 'Annual values',
            default => strtoupper($period)
        });
    }

    private function periodSortValue(string $period): int
    {
        return match (strtolower($period)) {
            '1h'  => 10,
            '8h'  => 20,
            '24h', '1d' => 30,
            '1m'  => 40,
            '12m' => 50,
            '1y'  => 60,
            default => 100
        };
    }

    private function stationInformationCss(): string
    {
        return $this->visualizationAsset('station-info.css');
    }

    /**
     * @param array<string, mixed>                                  $station
     * @param array<string, array<string, mixed>>                    $components
     * @param array<string, list<array{timestamp: int, value: float}>> $series
     * @param array{period: string, timespan: string, caption: string, buttonCaption: string} $preset
     */
    private function buildHistoryHtml(
        array $station,
        array $components,
        array $series,
        array $preset,
        string $presetKey
    ): string
    {
        return $this->buildHistoryWebContentDocument(
            $this->buildHistoryContent($station, $components, $series, $preset, $presetKey, true)
        );
    }

    private function refreshHistoryHtmlDocument(): void
    {
        if (!$this->variableExists('HistoryHtml')) {
            return;
        }

        $html = $this->buildHistoryWebContentDocument($this->buildHistoryVisualizationContent());
        if ($this->stringVariableValue('HistoryHtml') !== $html) {
            $this->SetValue('HistoryHtml', $html);
        }
    }

    /**
     * @param array<string, mixed>                                  $station
     * @param array<string, array<string, mixed>>                    $components
     * @param array<string, list<array{timestamp: int, value: float}>> $series
     * @param array{period: string, timespan: string, caption: string, buttonCaption: string} $preset
     */
    private function buildHistoryContent(
        array $station,
        array $components,
        array $series,
        array $preset,
        string $presetKey,
        bool $interactive,
        string $notice = ''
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
            . '</main>';
    }

    /**
     * @param array{period: string, timespan: string, caption: string, buttonCaption: string} $preset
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
     * @param array{period: string, timespan: string, caption: string, buttonCaption: string} $preset
     */
    private function historyPresetCaption(array $preset, string $presetKey): string
    {
        return $this->Translate($presetKey === self::HISTORY_CUSTOM_PRESET ? 'Custom period' : $preset['caption']);
    }

    /**
     * @param array{period: string, timespan: string, caption: string, buttonCaption: string} $preset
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
     * @param array{startDate: string, startHour: int, endDate: string, endHour: int, period: string} $selection
     */
    private function formatCustomHistorySelection(array $selection): string
    {
        $start = $this->customHistoryDateTime($selection['startDate'], $selection['startHour']);
        $end = $this->customHistoryDateTime($selection['endDate'], $selection['endHour']);

        return $selection['period'] === '1h'
            ? $start->format('d.m.Y H:00') . ' – ' . $end->format('d.m.Y H:00')
            : $start->format('d.m.Y') . ' – ' . $end->format('d.m.Y');
    }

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

    private function buildHistoryVisualizationMessage(string $notice = ''): string
    {
        return $this->encodeJson(
            ['html' => $this->buildHistoryVisualizationContent($notice)],
            '{"html":""}'
        );
    }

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

        return $this->buildHistoryContent($station, $components, $series, $preset, $presetKey, true, $notice);
    }

    /**
     * @param array<string, mixed> $station
     * @param array{period: string, timespan: string, caption: string, buttonCaption: string} $preset
     */
    private function buildHistoryPlaceholderContent(
        array $station,
        array $preset,
        string $presetKey,
        string $message,
        string $notice = '',
        bool $interactive = true
    ): string
    {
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
     * @param array<string, array<string, mixed>>                    $components
     * @param array<string, list<array{timestamp: int, value: float}>> $series
     */
    private function writeHistoryVisualizationCache(
        string $presetKey,
        array $preset,
        array $components,
        array $series
    ): void
    {
        $this->WriteAttributeString(
            'HistoryVisualizationCache',
            $this->encodeJson(
                [
                    'preset'           => $presetKey,
                    'presetDefinition' => $preset,
                    'components'       => $components,
                    'series'           => $series,
                    'updated'          => time()
                ],
                '{}'
            )
        );
    }

    /**
     * @return array<string, mixed>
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

    private function pushHistoryVisualizationUpdate(string $notice = ''): void
    {
        try {
            $this->UpdateVisualizationValue($this->buildHistoryVisualizationMessage($notice));
        } catch (Throwable $exception) {
            $this->SendDebug(__FUNCTION__, sprintf('%s: %s', $exception::class, $exception->getMessage()), 0);
        }
    }

    private function historyVisualizationScript(): string
    {
        return $this->visualizationAsset('history.js');
    }

    private function visualizationThemeScript(): string
    {
        return SymconVisualizationHelper::script($this->visualizationThemeMode());
    }

    private function visualizationThemeMode(): string
    {
        return SymconVisualizationHelper::themeFromInteger(
            $this->ReadPropertyInteger('VisualizationTheme')
        );
    }

    /**
     * @param array<string, mixed>                    $definition
     * @param list<array{timestamp: int, value: float}> $points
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

    private function historyStat(string $caption, float $value, int $digits, string $unit): string
    {
        return '<div><span>' . $this->escapeHtml($caption) . '</span><strong>'
            . $this->escapeHtml($this->formatHistoryNumber($value, $digits))
            . ($unit !== '' ? '<small> ' . $this->escapeHtml($unit) . '</small>' : '')
            . '</strong></div>';
    }

    /**
     * @param list<array{timestamp: int, value: float}> $allPoints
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

    private function formatSvgNumber(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }

    /**
     * @param list<array{timestamp: int, value: float}> $points
     *
     * @return list<array{timestamp: int, value: float}>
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

    private function buildHistoryEmptyHtml(string $message): string
    {
        $presetKey = $this->selectedHistoryPresetKey();
        $preset = $this->historyPreset($presetKey);

        return $this->buildHistoryWebContentDocument(
            $this->buildHistoryPlaceholderContent(
                $this->readCachedStation(),
                $preset,
                $presetKey,
                $message
            )
        );
    }

    private function buildHistoryWebContentDocument(string $content): string
    {
        return strtr($this->visualizationAsset('history-web-content.html'), [
            '{{THEME_SCRIPT}}'    => $this->visualizationThemeScript(),
            '{{HISTORY_CSS}}'       => $this->historyCss(),
            '{{HISTORY_SCRIPT}}'    => $this->historyVisualizationScript(),
            '{{INITIAL_CONTENT}}'   => $content,
            '{{HOOK_URL}}'          => $this->encodeJavascriptValue($this->historyHookUrl()),
            '{{CSV_URL}}'           => $this->encodeJavascriptValue($this->historyCsvHookUrl()),
            '{{REQUEST_ERROR}}'     => $this->encodeJavascriptValue(
                $this->Translate('The history request could not be sent. Please reload the visualization and try again.')
            )
        ]);
    }

    private function encodeJavascriptValue(string $value): string
    {
        try {
            return json_encode(
                $value,
                JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES
            );
        } catch (JsonException) {
            return '""';
        }
    }

    private function historyCss(): string
    {
        return SymconVisualizationHelper::stylesheet() . "\n" . $this->visualizationAsset('history.css');
    }

    private function historyPeriodCaption(string $period): string
    {
        return match ($period) {
            '1h'  => 'Hourly values',
            '24h' => 'Daily values',
            '1m'  => 'Monthly values',
            '1y'  => 'Annual values',
            default => $period
        };
    }

    private function formatHistoryRange(int $start, int $end, string $period): string
    {
        return $this->formatHistoryTimestamp($start, $period) . ' – ' . $this->formatHistoryTimestamp($end, $period);
    }

    private function formatHistoryTimestamp(int $timestamp, string $period): string
    {
        return match ($period) {
            '1h'  => date('d.m. H:i', $timestamp),
            '24h' => date('d.m.Y', $timestamp),
            '1m'  => date('m/Y', $timestamp),
            '1y'  => date('Y', $timestamp),
            default => date('d.m.Y H:i', $timestamp)
        };
    }

    private function formatHistoryNumber(float $value, int $digits): string
    {
        $formatted = number_format($value, $digits, '.', '');

        if ($digits > 0) {
            $formatted = rtrim(rtrim($formatted, '0'), '.');
        }

        return $formatted;
    }

    private function escapeHtml(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function visualizationAsset(string $filename): string
    {
        $path = __DIR__ . '/' . $filename;
        $content = @file_get_contents($path);
        if ($content === false) {
            $this->SendDebug(__FUNCTION__, 'Visualization asset could not be loaded: ' . $path, 0);
            return '';
        }

        return $content;
    }
}
