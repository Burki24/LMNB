<?php

declare(strict_types=1);

trait LMNBOverviewVisualization
{
    private const BLUME_ALERTS_URL = 'https://luftdaten.berlin.de/api/alerts';

    /**
     * blumeAlertUrl
     *
     * Ermittelt den Link zur Originalmeldung.
     *
     * Nutzt bei fehlendem Einzel-Link die offizielle Meldungsliste der API.
     *
     * @param string $url Von der API bereitgestellter Meldungslink
     * @return string Sichere URL der Originalmeldung oder Meldungsliste
     */
    private function blumeAlertUrl(string $url): string
    {
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            $url = 'https://luftdaten.berlin.de' . $url;
        }
        $parts = parse_url($url);
        if (filter_var($url, FILTER_VALIDATE_URL) !== false
            && is_array($parts)
            && ($parts['scheme'] ?? '') === 'https'
            && !isset($parts['user']) && !isset($parts['pass'])
            && !isset($parts['port'])
            && in_array(strtolower($parts['host'] ?? ''), ['luftdaten.berlin.de', 'www.berlin.de'], true)) {
            return $url;
        }

        return self::BLUME_ALERTS_URL;
    }

    /**
     * reportBlumeRetrievals
     *
     * Liest die gespeicherten Abrufzeitpunkte eines Berichts.
     *
     * Ältere Berichte speichern nur den Zeitpunkt des damaligen Abruflaufs als Erstellungszeit.
     *
     * @param array<string, mixed> $report Gespeicherter Bericht
     * @return int|list<int> Abrufzeitpunkte des Berichts
     */
    private function reportBlumeRetrievals(array $report): int|array
    {
        return is_array($report['blumeRetrievedAt'] ?? null)
            ? $report['blumeRetrievedAt']
            : (int) ($report['generatedAt'] ?? 0);
    }

    /**
     * buildComponentCatalogHtml
     *
     * Erstellt die HTML-Darstellung des Komponenten- und Schadstoffkatalogs.
     *
     * Rendert Katalogeinträge, Metadaten und Statusgruppen als responsive, Theme-fähige Webinhalt-Darstellung.
     *
     * @param array<string, array{ core: string, formula: string, name: string, description: string, units: array<string, true>, periods: array<string, true>, series: array<string, array{code: string, period: string, unit: string}>, activity: int }> $catalog Aufbereiteter Komponenten- und Schadstoffkatalog
     * @param bool $ipsView True für die optionale IPSView-Ausgabe, false für die native Symcon-Ausgabe
     * @param list<int> $retrievedAt Zeitpunkte der API-Abrufe
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function buildComponentCatalogHtml(array $catalog, bool $ipsView = false, array $retrievedAt = []): string
    {
        $seriesCount = 0;
        $periods = [];
        $pollutants = [];
        $otherComponents = [];

        foreach ($catalog as $core => $entry) {
            $seriesCount += count($entry['series']);
            foreach (array_keys($entry['periods']) as $period) {
                $periods[$period] = true;
            }

            if (isset(self::COMPARISON_COMPONENTS[$core])) {
                $pollutants[$core] = $entry;
            } else {
                $otherComponents[$core] = $entry;
            }
        }

        $metrics = sprintf(
            '<div class="lmnb-metrics">'
            . '<div class="lmnb-metric"><strong>%d</strong><span>%s</span></div>'
            . '<div class="lmnb-metric"><strong>%d</strong><span>%s</span></div>'
            . '<div class="lmnb-metric"><strong>%d</strong><span>%s</span></div>'
            . '</div>',
            count($catalog),
            $this->escapeHtml($this->Translate('core components')),
            $seriesCount,
            $this->escapeHtml($this->Translate('measurement series')),
            count($periods),
            $this->escapeHtml($this->Translate('measurement periods'))
        );

        $explanation = sprintf(
            '<div class="lmnb-explainer"><strong>%s</strong><p>%s</p><p class="lmnb-muted">%s</p></div>',
            $this->escapeHtml($this->Translate('How to read the catalog')),
            $this->escapeHtml(
                $this->Translate(
                    'The catalog combines pollutant descriptions from the core-component endpoint with units, measurement periods and available series from the measuring-component endpoint.'
                )
            ),
            $this->escapeHtml(
                $this->Translate(
                    'The information is supplied by the Berlin air quality monitoring API. Availability can differ between monitoring stations and over time.'
                )
            )
        );

        if ($catalog === []) {
            $content = sprintf(
                '<div class="lmnb-empty"><div class="lmnb-empty-icon">i</div><div><strong>%s</strong><p>%s</p></div></div>',
                $this->escapeHtml($this->Translate('No component catalog data available.')),
                $this->escapeHtml($this->Translate('The API did not provide usable component or pollutant definitions.'))
            );
        } else {
            $sections = [];
            if ($pollutants !== []) {
                $sections[] = $this->buildCatalogSection(
                    $this->Translate('Air pollutants'),
                    $this->Translate('Pollutants supported by the LMNB station and Berlin-wide comparison modules.'),
                    $pollutants
                );
            }
            if ($otherComponents !== []) {
                $sections[] = $this->buildCatalogSection(
                    $this->Translate('Other measuring components'),
                    $this->Translate('Additional component definitions supplied by the API.'),
                    $otherComponents
                );
            }

            $content = '<div class="lmnb-catalog-stack">' . implode('', $sections) . '</div>';
        }

        return $this->renderOverviewWebContentDocument(
            '<section class="lmnb-web" aria-label="'
            . $this->escapeHtml($this->Translate('Component and pollutant catalog'))
            . '">'
            . '<header class="lmnb-header">'
            . '<div><div class="lmnb-eyebrow">'
            . $this->escapeHtml($this->Translate('Berlin air quality monitoring network'))
            . '</div><h2>'
            . $this->escapeHtml($this->Translate('Component and pollutant catalog'))
            . '</h2></div>'
            . '<div class="lmnb-counter"><strong>'
            . count($catalog)
            . '</strong><span>'
            . $this->escapeHtml($this->Translate(count($catalog) === 1 ? 'component' : 'components'))
            . '</span></div>'
            . '</header>'
            . $explanation
            . $metrics
            . $content
            . '</section>',
            $this->Translate('Component and pollutant catalog'),
            $ipsView,
            $retrievedAt
        );
    }

    /**
     * buildCatalogSection
     *
     * Erstellt einen Abschnitt des Komponenten- und Schadstoffkatalogs.
     *
     * Rendert Überschrift, Beschreibung und Kartenraster für eine Gruppe von Katalogeinträgen.
     *
     * @param string $title Titel der Ausgabe oder Benachrichtigung
     * @param string $description Beschreibung des dargestellten Katalogabschnitts
     * @param array<string, array{ core: string, formula: string, name: string, description: string, units: array<string, true>, periods: array<string, true>, series: array<string, array{code: string, period: string, unit: string}>, activity: int }> $entries Katalogeinträge des darzustellenden Abschnitts
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function buildCatalogSection(string $title, string $description, array $entries): string
    {
        $cards = [];
        foreach ($entries as $entry) {
            $cards[] = $this->buildCatalogCard($entry);
        }

        return '<section class="lmnb-catalog-group">'
            . '<header class="lmnb-catalog-group-head"><div><h3>'
            . $this->escapeHtml($title)
            . '</h3><p>'
            . $this->escapeHtml($description)
            . '</p></div><span class="lmnb-badge">'
            . count($entries)
            . '</span></header>'
            . '<div class="lmnb-grid lmnb-catalog-grid">'
            . implode('', $cards)
            . '</div></section>';
    }

    /**
     * buildCatalogCard
     *
     * Erstellt eine Karte des Komponenten- und Schadstoffkatalogs.
     *
     * Rendert Name, Formel, Beschreibung, Einheiten, Messperioden, Seriencodes und Aktivstatus eines einzelnen
     * Katalogeintrags.
     *
     * @param array{ core: string, formula: string, name: string, description: string, units: array<string, true>, periods: array<string, true>, series: array<string, array{code: string, period: string, unit: string}>, activity: int } $entry Einzelner Eintrag des Komponenten- und Schadstoffkatalogs
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function buildCatalogCard(array $entry): string
    {
        $status = '';
        $statusClass = '';
        if ($entry['activity'] === 1) {
            $status = $this->Translate('Active');
            $statusClass = ' lmnb-catalog-active';
        } elseif ($entry['activity'] === -1) {
            $status = $this->Translate('Archived');
            $statusClass = ' lmnb-catalog-archived';
        }

        $unitText = $entry['units'] === []
            ? $this->Translate('Not specified by API')
            : implode(', ', array_keys($entry['units']));
        $periodCaptions = [];
        foreach (array_keys($entry['periods']) as $period) {
            $periodCaptions[] = $this->catalogPeriodCaption($period);
        }
        $periodText = $periodCaptions === []
            ? $this->Translate('Not specified by API')
            : implode(', ', array_values(array_unique($periodCaptions)));

        $description = $entry['description'] !== ''
            ? $entry['description']
            : $this->Translate('No description supplied by the API.');

        $seriesDetails = '';
        if ($entry['series'] !== []) {
            $rows = [];
            foreach ($entry['series'] as $series) {
                $details = [];
                if ($series['period'] !== '') {
                    $details[] = $this->catalogPeriodCaption($series['period']);
                }
                if ($series['unit'] !== '') {
                    $details[] = $series['unit'];
                }

                $rows[] = '<li><code>'
                    . $this->escapeHtml($series['code'])
                    . '</code><span>'
                    . $this->escapeHtml(implode(' · ', $details))
                    . '</span></li>';
            }

            $seriesDetails = '<details class="lmnb-catalog-details"><summary>'
                . $this->escapeHtml(
                    sprintf(
                        $this->Translate('%d available measurement series'),
                        count($entry['series'])
                    )
                )
                . '</summary><ul>'
                . implode('', $rows)
                . '</ul></details>';
        }

        return '<article class="lmnb-card lmnb-catalog-card'
            . $statusClass
            . '"><div class="lmnb-card-top"><span class="lmnb-badge">'
            . $this->escapeHtml($entry['formula'])
            . '</span>'
            . ($status !== '' ? '<span class="lmnb-status">' . $this->escapeHtml($status) . '</span>' : '')
            . '</div><h3>'
            . $this->escapeHtml($entry['name'])
            . '</h3><p class="lmnb-catalog-description">'
            . $this->escapeHtml($description)
            . '</p><dl class="lmnb-catalog-facts"><div><dt>'
            . $this->escapeHtml($this->Translate('Core code'))
            . '</dt><dd><code>'
            . $this->escapeHtml($entry['core'])
            . '</code></dd></div><div><dt>'
            . $this->escapeHtml($this->Translate('Unit'))
            . '</dt><dd>'
            . $this->escapeHtml($unitText)
            . '</dd></div><div><dt>'
            . $this->escapeHtml($this->Translate('Measurement periods'))
            . '</dt><dd>'
            . $this->escapeHtml($periodText)
            . '</dd></div></dl>'
            . $seriesDetails
            . '</article>';
    }

    /**
     * buildPollutantComparisonHtml
     *
     * Erstellt die HTML-Darstellung des berlinweiten Schadstoffvergleichs.
     *
     * Rendert Kennzahlen, Stationsranglisten und Hinweise für alle ausgewählten Vergleichskomponenten.
     *
     * @param list<array{ core: string, caption: string, unit: string, digits: int, records: list<array{stationCode: string, station: string, value: float, timestamp: int}>, mean: float, maximum: float, minimum: float }> $sections Aufbereitete Abschnitte des Schadstoffvergleichs
     * @param list<string> $unavailableComponents Schadstoffe ohne verwertbare Vergleichsdaten
     * @param int $selectedComponentCount Anzahl der für den Vergleich ausgewählten Schadstoffe
     * @param bool $ipsView True für die optionale IPSView-Ausgabe, false für die native Symcon-Ausgabe
     * @param list<int> $retrievedAt Zeitpunkte der API-Abrufe
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function buildPollutantComparisonHtml(
        array $sections,
        array $unavailableComponents,
        int $selectedComponentCount,
        bool $ipsView = false,
        array $retrievedAt = []
    ): string {
        $explanation = sprintf(
            '<div class="lmnb-explainer"><strong>%s</strong><p>%s</p><p class="lmnb-muted">%s</p></div>',
            $this->escapeHtml($this->Translate('How to read the comparison')),
            $this->escapeHtml($this->Translate('For each selected pollutant, the latest available hourly value of every active monitoring station is compared. The ranking is sorted from the highest to the lowest concentration.')),
            $this->escapeHtml($this->Translate('Measurement times can differ slightly between stations. The bars show only the relative position within Berlin and are not limit-value indicators.'))
        );

        if ($selectedComponentCount === 0) {
            $content = sprintf(
                '<div class="lmnb-empty"><div class="lmnb-empty-icon">–</div><div><strong>%s</strong><p>%s</p></div></div>',
                $this->escapeHtml($this->Translate('No pollutants selected.')),
                $this->escapeHtml($this->Translate('Select at least one pollutant in the instance configuration.'))
            );
        } elseif ($sections === []) {
            $content = sprintf(
                '<div class="lmnb-empty"><div class="lmnb-empty-icon">!</div><div><strong>%s</strong><p>%s</p></div></div>',
                $this->escapeHtml($this->Translate('No current comparison data available.')),
                $this->escapeHtml($this->Translate('The API did not provide a usable hourly value for the selected pollutants.'))
            );
        } else {
            $sectionHtml = [];

            foreach ($sections as $section) {
                $records = $section['records'];
                $highest = $records[0];
                $lowest = $records[count($records) - 1];
                $unit = $section['unit'];
                $digits = $section['digits'];
                $mean = $section['mean'];
                $maximum = $section['maximum'];

                $metrics = sprintf(
                    '<div class="lmnb-comparison-metrics">'
                    . '<div class="lmnb-metric"><strong>%s %s</strong><span>%s · %s</span></div>'
                    . '<div class="lmnb-metric"><strong>%s %s</strong><span>%s · %d %s</span></div>'
                    . '<div class="lmnb-metric"><strong>%s %s</strong><span>%s · %s</span></div>'
                    . '</div>',
                    $this->escapeHtml($this->formatComparisonValue($highest['value'], $digits)),
                    $this->escapeHtml($unit),
                    $this->escapeHtml($this->Translate('Highest value')),
                    $this->escapeHtml($highest['station']),
                    $this->escapeHtml($this->formatComparisonValue($mean, $digits)),
                    $this->escapeHtml($unit),
                    $this->escapeHtml($this->Translate('Berlin average')),
                    count($records),
                    $this->escapeHtml($this->Translate('stations')),
                    $this->escapeHtml($this->formatComparisonValue($lowest['value'], $digits)),
                    $this->escapeHtml($unit),
                    $this->escapeHtml($this->Translate('Lowest value')),
                    $this->escapeHtml($lowest['station'])
                );

                $cards = [];
                foreach ($records as $index => $record) {
                    $barWidth = $maximum <= 0.0
                        ? 0
                        : max(0, min(100, (int) round(($record['value'] / $maximum) * 100)));
                    $difference = $record['value'] - $mean;
                    $differenceText = $this->comparisonDifferenceText($difference, $unit, $digits);

                    $cards[] = sprintf(
                        '<article class="lmnb-card lmnb-comparison-card">'
                        . '<div class="lmnb-comparison-card-head"><span class="lmnb-rank">#%d</span><time>%s</time></div>'
                        . '<h3>%s</h3>'
                        . '<div class="lmnb-comparison-value">%s <small>%s</small></div>'
                        . '<p>%s</p>'
                        . '<div class="lmnb-comparison-bar" aria-hidden="true"><span style="width:%d%%"></span></div>'
                        . '</article>',
                        $index + 1,
                        $this->escapeHtml(date('d.m., H:i', $record['timestamp'])),
                        $this->escapeHtml($record['station']),
                        $this->escapeHtml($this->formatComparisonValue($record['value'], $digits)),
                        $this->escapeHtml($unit),
                        $this->escapeHtml($differenceText),
                        $barWidth
                    );
                }

                $sectionTimestamp = max(array_column($records, 'timestamp'));
                $sectionHtml[] = sprintf(
                    '<section class="lmnb-comparison-group">'
                    . '<header class="lmnb-limit-header"><div><h3>%s</h3><p>%s · %s</p></div>'
                    . '<div class="lmnb-limit-rule">%s: %s</div></header>'
                    . '%s<div class="lmnb-grid lmnb-comparison-grid">%s</div></section>',
                    $this->escapeHtml($section['caption']),
                    $this->escapeHtml($this->Translate('Latest hourly values')),
                    $this->escapeHtml($unit),
                    $this->escapeHtml($this->Translate('Latest data')),
                    $this->escapeHtml(date('d.m.Y, H:i', $sectionTimestamp)),
                    $metrics,
                    implode('', $cards)
                );
            }

            $content = '<div class="lmnb-comparison-stack">' . implode('', $sectionHtml) . '</div>';
        }

        $unavailable = '';
        if ($unavailableComponents !== []) {
            $unavailable = sprintf(
                '<div class="lmnb-comparison-note"><strong>%s</strong> %s</div>',
                $this->escapeHtml($this->Translate('Without current values:')),
                $this->escapeHtml(implode(', ', $unavailableComponents))
            );
        }

        return $this->renderOverviewWebContentDocument(
            '<section class="lmnb-web" aria-label="'
            . $this->escapeHtml($this->Translate('Berlin-wide pollutant comparison'))
            . '"><header class="lmnb-header"><div><div class="lmnb-eyebrow">'
            . $this->escapeHtml($this->Translate('Berlin monitoring network'))
            . '</div><h2>'
            . $this->escapeHtml($this->Translate('Berlin-wide pollutant comparison'))
            . '</h2></div></header>'
            . $explanation
            . $unavailable
            . $content
            . '</section>',
            $this->Translate('Berlin-wide pollutant comparison'),
            $ipsView,
            $retrievedAt
        );
    }

    /**
     * formatComparisonValue
     *
     * Formatiert einen Messwert des Schadstoffvergleichs.
     *
     * Rundet den Wert entsprechend der Komponente und ergänzt die zugehörige Einheit für die Webinhalt-Darstellung.
     *
     * @param float $value Zu verarbeitender Wert
     * @param int $digits Anzahl der Nachkommastellen
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function formatComparisonValue(float $value, int $digits): string
    {
        return number_format($value, max(0, min(3, $digits)), ',', '.');
    }

    /**
     * comparisonDifferenceText
     *
     * Formatiert die Differenz eines Vergleichswerts.
     *
     * Bereitet Vorzeichen, Nachkommastellen und Einheit für die Abweichungsanzeige im berlinweiten Schadstoffvergleich auf.
     *
     * @param float $difference Zu formatierende Differenz zwischen Messwerten
     * @param string $unit Einheit des Messwertes
     * @param int $digits Anzahl der Nachkommastellen
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function comparisonDifferenceText(float $difference, string $unit, int $digits): string
    {
        $threshold = 0.5 * (10 ** (-max(0, $digits)));
        if (abs($difference) < $threshold) {
            return $this->Translate('At the Berlin average');
        }

        return $difference > 0
            ? sprintf(
                $this->Translate('%s %s above the Berlin average'),
                $this->formatComparisonValue(abs($difference), $digits),
                $unit
            )
            : sprintf(
                $this->Translate('%s %s below the Berlin average'),
                $this->formatComparisonValue(abs($difference), $digits),
                $unit
            );
    }

    /**
     * exceedancePollutantCaption
     *
     * Ermittelt die Schadstoffbezeichnung einer Überschreitung.
     *
     * Verwendet die verfügbaren Reihen- und Definitionsdaten, um eine verständliche Bezeichnung für den betroffenen Schadstoff zu erzeugen.
     *
     * @param array<string, mixed> $row Zu verarbeitender API- oder Ergebnisdatensatz
     * @param array{ code: string, core: string, name: string, maxCount: int|null, threshold: float|null, unit: string } $definition Grenzwert- oder Komponentenbeschreibung für die Auswertung
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function exceedancePollutantCaption(array $row, array $definition): string
    {
        $coreCode = $this->normalizeComponentCode(
            $this->stringValue($row['core'] ?? $definition['core'] ?? null)
        );

        return $coreCode !== ''
            ? (self::COMPONENT_CAPTIONS[$coreCode] ?? strtoupper($coreCode))
            : strtoupper($this->stringValue($definition['core'] ?? $definition['code'] ?? null, '?'));
    }

    /**
     * exceedancePeriodCaption
     *
     * Ermittelt die Bezeichnung eines Überschreitungszeitraums.
     *
     * Übersetzt den Periodencode einer Grenzwertdefinition in eine lesbare zeitliche Bezugsangabe.
     *
     * @param string $period Mess- oder Aggregationsperiode
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function exceedancePeriodCaption(string $period): string
    {
        return match ($period) {
            '1h'        => $this->Translate('1-hour mean'),
            '8h', '8hg' => $this->Translate('daily maximum of the rolling 8-hour mean'),
            '24h'       => $this->Translate('daily mean'),
            default     => ''
        };
    }

    /**
     * formatExceedanceCount
     *
     * Formatiert eine Anzahl von Überschreitungen.
     *
     * Erzeugt aus Anzahl, Bezugsperiode und Grenzwertdefinition eine kompakte, grammatikalisch passende Beschriftung.
     *
     * @param int $count Zu formatierende Anzahl
     * @param string $period Mess- oder Aggregationsperiode
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function formatExceedanceCount(int $count, string $period): string
    {
        $caption = match ($period) {
            '1h'        => $count === 1
                ? $this->Translate('exceedance hour')
                : $this->Translate('exceedance hours'),
            '8h', '8hg', '24h' => $count === 1
                ? $this->Translate('exceedance day')
                : $this->Translate('exceedance days'),
            default     => $count === 1
                ? $this->Translate('recorded exceedance')
                : $this->Translate('recorded exceedances')
        };

        return sprintf('%d %s', $count, $caption);
    }

    /**
     * formatNumber
     *
     * Formatiert einen Zahlenwert für die Übersichtsvisualisierung.
     *
     * Wählt abhängig vom Zahlenwert null oder eine Nachkommastelle und erzeugt eine deutsch formatierte Ausgabe
     * für Kennzahlen, Grenzwerte und Vergleichswerte der HTML-Darstellungen.
     *
     * @param float $value Zu formatierender Zahlenwert
     *
     * @return string Lokalisiert formatierter Zahlenwert
     *
     * @see number_format()
     */
    private function formatNumber(float $value): string
    {
        $digits = floor($value) === $value ? 0 : 1;

        return number_format($value, $digits, ',', '.');
    }

    /**
     * buildAlertHtml
     *
     * Erstellt die HTML-Darstellung der aktuellen Meldungen.
     *
     * Rendert veröffentlichte LMNB-Hinweise mit Schweregrad, Titel und Beschreibung als responsive Karten.
     *
     * @param list<array{level: string, levelCaption: string, title: string, summary: string, body: string, originalUrl?: string}> $alerts Aufbereitete Liste der aktuellen Meldungen
     * @param bool $ipsView True für die optionale IPSView-Ausgabe, false für die native Symcon-Ausgabe
     * @param int $retrievedAt Zeitpunkt des API-Abrufs
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function buildAlertHtml(array $alerts, bool $ipsView = false, int $retrievedAt = 0): string
    {
        $count = count($alerts);
        $content = '';

        if ($alerts === []) {
            $content = sprintf(
                '<div class="lmnb-empty"><div class="lmnb-empty-icon">✓</div><div><strong>%s</strong><p>%s</p></div></div>',
                $this->escapeHtml($this->Translate('No current notices.')),
                $this->escapeHtml($this->Translate('The monitoring network has not published any current notice.'))
            );
        } else {
            $cards = [];

            foreach ($alerts as $alert) {
                $level = match ($alert['level']) {
                    'info', 'information' => 'info',
                    'warning', 'warn'     => 'warning',
                    'error', 'danger'     => 'error',
                    default               => 'notice'
                };
                $icon = match ($level) {
                    'info'    => 'ℹ',
                    'warning' => '⚠',
                    'error'   => '⛔',
                    default   => '●'
                };

                $title = $alert['title'] !== ''
                    ? $this->escapeHtml($alert['title'])
                    : $this->escapeHtml($alert['levelCaption']);
                $summary = $alert['summary'] !== '' && $alert['summary'] !== $alert['title']
                    ? sprintf('<p class="lmnb-lead">%s</p>', $this->formatHtmlText($alert['summary']))
                    : '';
                $body = $alert['body'] !== ''
                    && $alert['body'] !== $alert['summary']
                    && $alert['body'] !== $alert['title']
                    ? sprintf('<div class="lmnb-copy">%s</div>', $this->formatHtmlText($alert['body']))
                    : '';
                $originalUrl = $alert['originalUrl'] ?? self::BLUME_ALERTS_URL;
                $original = '<p class="lmnb-original-notice"><a href="' . $this->escapeHtml($originalUrl) . '" target="_blank" rel="noopener noreferrer">'
                    . $this->escapeHtml($this->Translate($originalUrl === self::BLUME_ALERTS_URL ? 'Original notices (BLUME)' : 'Original notice'))
                    . '</a></p>';

                $cards[] = sprintf(
                    '<article class="lmnb-card lmnb-alert lmnb-%s">'
                    . '<div class="lmnb-alert-icon" aria-hidden="true">%s</div>'
                    . '<div class="lmnb-alert-content">'
                    . '<div class="lmnb-card-top"><span class="lmnb-badge">%s</span></div>'
                    . '<h3>%s</h3>%s%s%s'
                    . '</div></article>',
                    $level,
                    $icon,
                    $this->escapeHtml($alert['levelCaption']),
                    $title,
                    $summary,
                    $body,
                    $original
                );
            }

            $content = '<div class="lmnb-stack">' . implode('', $cards) . '</div>';
        }

        return $this->renderOverviewWebContentDocument(
            '<section class="lmnb-web" aria-label="'
            . $this->escapeHtml($this->Translate('Notice overview'))
            . '">'
            . '<header class="lmnb-header">'
            . '<div><div class="lmnb-eyebrow">'
            . $this->escapeHtml($this->Translate('Berlin air quality monitoring network'))
            . '</div><h2>'
            . $this->escapeHtml($this->Translate('Current notices'))
            . '</h2></div>'
            . '<div class="lmnb-counter"><strong>'
            . $count
            . '</strong><span>'
            . $this->escapeHtml($count === 1 ? $this->Translate('notice') : $this->Translate('notices'))
            . '</span></div>'
            . '</header>'
            . $content
            . '</section>',
            $this->Translate('Notice overview'),
            $ipsView,
            $retrievedAt
        );
    }

    /**
     * buildExceedanceHtml
     *
     * Erstellt die HTML-Darstellung der Grenzwertüberschreitungen.
     *
     * Rendert Grenzwertgruppen, Stationskarten, aktuelle Anzahlen und verbleibende zulässige Überschreitungen.
     *
     * @param list<array{ station: string, componentCode: string, pollutant: string, definitionName: string, period: string, periodCaption: string, threshold: float|null, thresholdUnit: string, count: int, maxCount: int|null, exceeded: bool }> $records Aufbereitete Datensätze für die Darstellung
     * @param int $stationCount Anzahl der ausgewerteten Stationen
     * @param int $seriesCount Anzahl der ausgewerteten Messreihen
     * @param int $exceededCount Anzahl der bereits überschrittenen Grenzwertdefinitionen
     * @param bool $ipsView True für die optionale IPSView-Ausgabe, false für die native Symcon-Ausgabe
     * @param list<int> $retrievedAt Zeitpunkte der API-Abrufe
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function buildExceedanceHtml(
        array $records,
        int $stationCount,
        int $seriesCount,
        int $exceededCount,
        bool $ipsView = false,
        array $retrievedAt = []
    ): string {
        $metrics = sprintf(
            '<div class="lmnb-metrics">'
            . '<div class="lmnb-metric"><strong>%d</strong><span>%s</span></div>'
            . '<div class="lmnb-metric"><strong>%d</strong><span>%s</span></div>'
            . '<div class="lmnb-metric %s"><strong>%d</strong><span>%s</span></div>'
            . '</div>',
            $stationCount,
            $this->escapeHtml($this->Translate('stations with at least one exceedance')),
            $seriesCount,
            $this->escapeHtml($this->Translate('station-limit combinations')),
            $exceededCount > 0 ? 'lmnb-metric-danger' : '',
            $exceededCount,
            $this->escapeHtml($this->Translate('annual permitted counts exceeded'))
        );

        $explanation = sprintf(
            '<div class="lmnb-explainer"><strong>%s</strong><p>%s</p><p class="lmnb-muted">%s</p></div>',
            $this->escapeHtml($this->Translate('How to read these figures')),
            $this->escapeHtml(
                $this->Translate(
                    'The figures count how often a pollutant threshold was exceeded during the current calendar year. They are not concentration readings.'
                )
            ),
            $this->escapeHtml(
                $this->Translate(
                    'Only station-limit combinations with at least one recorded exceedance are shown; pollutants with a value of zero are hidden.'
                )
            )
        );

        if ($records === []) {
            $content = sprintf(
                '<div class="lmnb-empty"><div class="lmnb-empty-icon">✓</div><div><strong>%s</strong><p>%s</p></div></div>',
                $this->escapeHtml($this->Translate('No recorded exceedances in the current year.')),
                $this->escapeHtml($this->Translate('All available cumulative counts are currently zero.'))
            );
        } else {
            $groups = [];

            foreach ($records as $record) {
                $groupKey = implode('|', [
                    $record['componentCode'],
                    $record['period'],
                    $record['definitionName'],
                    $record['threshold'] === null ? '' : (string) $record['threshold'],
                    $record['thresholdUnit'],
                    $record['maxCount'] === null ? '' : (string) $record['maxCount']
                ]);

                if (!isset($groups[$groupKey])) {
                    $groups[$groupKey] = [
                        'pollutant'      => $record['pollutant'],
                        'definitionName' => $record['definitionName'],
                        'period'         => $record['period'],
                        'periodCaption'  => $record['periodCaption'],
                        'threshold'      => $record['threshold'],
                        'thresholdUnit'  => $record['thresholdUnit'],
                        'maxCount'       => $record['maxCount'],
                        'records'        => []
                    ];
                }

                $groups[$groupKey]['records'][] = $record;
            }

            $sections = [];

            foreach ($groups as $group) {
                $title = trim(
                    $group['pollutant']
                    . ($group['definitionName'] !== '' ? ' – ' . $group['definitionName'] : '')
                );

                $thresholdText = $group['threshold'] === null
                    ? $this->Translate('Threshold not supplied by the API')
                    : sprintf(
                        '%s: %s %s',
                        $this->Translate('Threshold'),
                        $this->formatNumber($group['threshold']),
                        $group['thresholdUnit']
                    );

                $ruleText = $group['maxCount'] === null
                    ? $this->Translate('No annual permitted count supplied by the API')
                    : sprintf(
                        $this->Translate('Up to %d %s permitted per calendar year'),
                        $group['maxCount'],
                        $this->exceedanceUnitLabel((int) $group['maxCount'], (string) $group['period'])
                    );

                $groupRecords = $group['records'];
                usort(
                    $groupRecords,
                    static function (array $left, array $right): int
                    {
                        $countOrder = ((int) $right['count']) <=> ((int) $left['count']);
                        if ($countOrder !== 0) {
                            return $countOrder;
                        }

                        return strnatcasecmp((string) $left['station'], (string) $right['station']);
                    }
                );

                $cards = [];
                foreach ($groupRecords as $record) {
                    $maxCount = $record['maxCount'];
                    $exceeded = $record['exceeded'];
                    $countLabel = $this->formatExceedanceCount($record['count'], $record['period']);

                    if ($maxCount === null) {
                        $statusClass = 'lmnb-neutral';
                        $remainingText = $this->Translate('No annual permitted count supplied');
                        $progress = '';
                    } else {
                        $statusClass = $exceeded ? 'lmnb-danger' : 'lmnb-ok';
                        $difference = abs($maxCount - $record['count']);

                        $remainingText = $exceeded
                            ? sprintf(
                                $this->Translate('Exceeded by %d %s'),
                                $difference,
                                $this->exceedanceUnitLabel($difference, $record['period'])
                            )
                            : sprintf(
                                $this->Translate('%d %s remaining'),
                                $difference,
                                $this->exceedanceUnitLabel($difference, $record['period'])
                            );

                        $progressValue = $maxCount === 0
                            ? 100
                            : min(100, (int) round(($record['count'] / $maxCount) * 100));
                        $progress = sprintf(
                            '<div class="lmnb-progress" role="progressbar" aria-valuemin="0" aria-valuemax="%d" aria-valuenow="%d">'
                            . '<span style="width:%d%%"></span></div>',
                            max(0, $maxCount),
                            $record['count'],
                            $progressValue
                        );
                    }

                    $cards[] = sprintf(
                        '<article class="lmnb-card lmnb-exceed %s">'
                        . '<h3>%s</h3>'
                        . '<div class="lmnb-primary-count">%s</div>'
                        . '<p class="lmnb-remaining">%s</p>%s'
                        . '</article>',
                        $statusClass,
                        $this->escapeHtml($record['station']),
                        $this->escapeHtml($countLabel),
                        $this->escapeHtml($remainingText),
                        $progress
                    );
                }

                $sections[] = sprintf(
                    '<section class="lmnb-limit-group">'
                    . '<header class="lmnb-limit-header">'
                    . '<div><h3>%s</h3><p>%s · %s</p></div>'
                    . '<div class="lmnb-limit-rule">%s</div>'
                    . '</header>'
                    . '<div class="lmnb-grid lmnb-station-grid">%s</div>'
                    . '</section>',
                    $this->escapeHtml($title),
                    $this->escapeHtml($thresholdText),
                    $this->escapeHtml((string) $group['periodCaption']),
                    $this->escapeHtml($ruleText),
                    implode('', $cards)
                );
            }

            $content = '<div class="lmnb-limit-stack">' . implode('', $sections) . '</div>';
        }

        return $this->renderOverviewWebContentDocument(
            '<section class="lmnb-web" aria-label="'
            . $this->escapeHtml($this->Translate('Exceedance overview'))
            . '">'
            . '<header class="lmnb-header">'
            . '<div><div class="lmnb-eyebrow">'
            . $this->escapeHtml(sprintf($this->Translate('Calendar year %d'), (int) date('Y')))
            . '</div><h2>'
            . $this->escapeHtml($this->Translate('Exceedance counts'))
            . '</h2></div>'
            . '</header>'
            . $explanation
            . $metrics
            . $content
            . '</section>',
            $this->Translate('Exceedance overview'),
            $ipsView,
            $retrievedAt
        );
    }

    /**
     * exceedanceUnitLabel
     *
     * Ermittelt die Einheit für eine Überschreitungsanzahl.
     *
     * Erzeugt abhängig von Anzahl und Bezugsperiode eine grammatikalisch passende Beschriftung für die Überschreitungszählung.
     *
     * @param int $count Zu formatierende Anzahl
     * @param string $period Mess- oder Aggregationsperiode
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function exceedanceUnitLabel(int $count, string $period): string
    {
        return match ($period) {
            '1h' => $count === 1
                ? $this->Translate('hour')
                : $this->Translate('hours'),
            '8h', '8hg', '24h' => $count === 1
                ? $this->Translate('day')
                : $this->Translate('days'),
            default => $count === 1
                ? $this->Translate('occurrence')
                : $this->Translate('occurrences')
        };
    }

    /**
     * buildAirQualityReportHtml
     *
     * Erstellt die HTML-Darstellung eines Luftqualitätsberichts.
     *
     * Rendert Zeitraum, Schadstoffkennzahlen, auffällige Stationen, LQI-Verlauf und CSV-Aktion für Tages- oder
     * Monatsbericht.
     *
     * @param string $reportType Typ des Luftqualitätsberichts
     * @param array<string, mixed> $report Aufbereitete Berichtsdaten
     * @param bool $ipsView True für die optionale IPSView-Ausgabe, false für die native Symcon-Ausgabe
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function buildAirQualityReportHtml(string $reportType, array $report, bool $ipsView = false): string
    {
        $isMonthly = $reportType === 'monthly';
        $title = $this->Translate($isMonthly ? 'Monthly report' : 'Daily report');
        $eyebrow = $this->Translate($isMonthly ? 'Completed calendar month' : 'Completed calendar day');
        $message = $this->stringValue($report['message'] ?? null);

        $periodLabel = '';
        $start = is_int($report['start'] ?? null) ? $report['start'] : 0;
        $end = is_int($report['end'] ?? null) ? $report['end'] : 0;
        if ($start > 0 && $end > 0) {
            $periodLabel = $isMonthly
                ? $this->formatReportDate($start, 'm/Y')
                : $this->formatReportDate($start, 'd.m.Y');
        }

        $download = $message === ''
            ? '<a class="lmnb-report-download" href="'
                . $this->escapeHtml($this->reportCsvHookUrl($reportType))
                . '" title="' . $this->escapeHtml($this->Translate('Download report as CSV')) . '">'
                . $this->escapeHtml($this->Translate('Download CSV')) . '</a>'
            : '';

        $header = '<header class="lmnb-header lmnb-report-header"><div><div class="lmnb-eyebrow">'
            . $this->escapeHtml($eyebrow)
            . '</div><h2>'
            . $this->escapeHtml($title)
            . '</h2>'
            . ($periodLabel !== '' ? '<p class="lmnb-report-period">' . $this->escapeHtml($periodLabel) . '</p>' : '')
            . '</div>' . $download . '</header>';

        if ($message !== '') {
            $content = '<div class="lmnb-empty"><div class="lmnb-empty-icon">i</div><div><strong>'
                . $this->escapeHtml($this->Translate('No report data available.'))
                . '</strong><p>'
                . $this->escapeHtml($message)
                . '</p></div></div>';

            return $this->renderOverviewWebContentDocument(
                '<section class="lmnb-web lmnb-report" aria-label="'
                . $this->escapeHtml($title)
                . '">'
                . $header
                . $content
                . '</section>',
                $title,
                $ipsView
            );
        }

        /** @var list<array<string, mixed>> $components */
        $components = is_array($report['components'] ?? null) ? $report['components'] : [];
        /** @var list<string> $worstStations */
        $worstStations = is_array($report['worstStations'] ?? null) ? $report['worstStations'] : [];
        $stationCount = is_int($report['stationCount'] ?? null) ? $report['stationCount'] : 0;
        $dataPointCount = is_int($report['dataPointCount'] ?? null) ? $report['dataPointCount'] : 0;
        $worstStationText = $worstStations !== []
            ? implode(', ', $worstStations)
            : $this->Translate('No common worst station');

        $metrics = '<div class="lmnb-metrics lmnb-report-metrics">'
            . $this->reportMetric((string) $dataPointCount, $this->Translate('Evaluated data points'))
            . $this->reportMetric((string) $stationCount, $this->Translate('Covered stations'))
            . $this->reportMetric((string) count($components), $this->Translate('Evaluated pollutants'))
            . $this->reportMetric($worstStationText, $this->Translate('Most frequently highest station'), true)
            . '</div>';

        $lqi = is_array($report['lqi'] ?? null) ? $report['lqi'] : [];
        $lqiHtml = $this->buildReportLqiHtml($lqi, $isMonthly);

        $cards = [];
        foreach ($components as $component) {
            if (!is_array($component)) {
                continue;
            }

            $digits = is_int($component['digits'] ?? null) ? $component['digits'] : 0;
            $unit = $this->stringValue($component['unit'] ?? null);
            $mean = is_float($component['mean'] ?? null) || is_int($component['mean'] ?? null)
                ? (float) $component['mean']
                : 0.0;
            $maximum = is_float($component['maximum'] ?? null) || is_int($component['maximum'] ?? null)
                ? (float) $component['maximum']
                : 0.0;
            $minimum = is_float($component['minimum'] ?? null) || is_int($component['minimum'] ?? null)
                ? (float) $component['minimum']
                : 0.0;
            $worstStationAverage = is_float($component['worstStationAverage'] ?? null) || is_int($component['worstStationAverage'] ?? null)
                ? (float) $component['worstStationAverage']
                : 0.0;
            $componentWorstStations = is_array($component['worstStations'] ?? null)
                ? array_values(array_filter($component['worstStations'], 'is_string'))
                : [];
            $maximumStation = $this->stringValue($component['maximumStation'] ?? null);
            $maximumTimestamp = is_int($component['maximumTimestamp'] ?? null) ? $component['maximumTimestamp'] : 0;
            $componentStationCount = is_int($component['stationCount'] ?? null) ? $component['stationCount'] : 0;
            $componentDataPointCount = is_int($component['dataPointCount'] ?? null) ? $component['dataPointCount'] : 0;

            $cards[] = '<article class="lmnb-card lmnb-report-card">'
                . '<div class="lmnb-card-top"><div><span class="lmnb-badge">'
                . $this->escapeHtml(strtoupper($this->stringValue($component['core'] ?? null)))
                . '</span><h3>'
                . $this->escapeHtml($this->stringValue($component['caption'] ?? null))
                . '</h3></div><span class="lmnb-report-unit">'
                . $this->escapeHtml($unit)
                . '</span></div>'
                . '<div class="lmnb-report-values">'
                . $this->reportValue($this->Translate('Period maximum'), $maximum, $unit, $digits)
                . $this->reportValue($this->Translate('Period average'), $mean, $unit, $digits)
                . $this->reportValue($this->Translate('Period minimum'), $minimum, $unit, $digits)
                . $this->reportValue($this->Translate('Worst station average'), $worstStationAverage, $unit, $digits)
                . '</div>'
                . '<p class="lmnb-report-detail">'
                . $this->escapeHtml(sprintf(
                    $this->Translate('Maximum at %s on %s'),
                    $maximumStation !== '' ? $maximumStation : '–',
                    $maximumTimestamp > 0 ? $this->formatReportDate($maximumTimestamp, $isMonthly ? 'd.m.Y' : 'd.m.Y H:i') : '–'
                ))
                . '</p><p class="lmnb-report-detail">'
                . $this->escapeHtml(sprintf(
                    $this->Translate('Highest station mean at: %s'),
                    $componentWorstStations !== [] ? implode(', ', $componentWorstStations) : '–'
                ))
                . '</p><p class="lmnb-muted lmnb-report-count">'
                . $this->escapeHtml(sprintf(
                    $this->Translate('%d stations · %d values'),
                    $componentStationCount,
                    $componentDataPointCount
                ))
                . '</p></article>';
        }

        $componentsHtml = $cards !== []
            ? '<div class="lmnb-grid lmnb-report-grid">' . implode('', $cards) . '</div>'
            : '<div class="lmnb-empty"><div class="lmnb-empty-icon">i</div><div><strong>'
                . $this->escapeHtml($this->Translate('No report data available.'))
                . '</strong><p>'
                . $this->escapeHtml($this->Translate('The report could not yet be generated from usable API data.'))
                . '</p></div></div>';

        $unavailable = is_array($report['unavailableComponents'] ?? null)
            ? array_values(array_filter($report['unavailableComponents'], 'is_string'))
            : [];
        $unavailableHtml = $unavailable !== []
            ? '<p class="lmnb-muted lmnb-report-unavailable"><strong>'
                . $this->escapeHtml($this->Translate('Unavailable pollutants:'))
                . '</strong> '
                . $this->escapeHtml(implode(', ', $unavailable))
                . '</p>'
            : '';

        $generatedAt = is_int($report['generatedAt'] ?? null) ? $report['generatedAt'] : 0;
        $footer = $generatedAt > 0
            ? '<footer class="lmnb-report-footer">'
                . $this->escapeHtml(sprintf(
                    $this->Translate('Generated on %s'),
                    $this->formatReportDate($generatedAt, 'd.m.Y H:i')
                ))
                . '</footer>'
            : '';

        return $this->renderOverviewWebContentDocument(
            '<section class="lmnb-web lmnb-report" aria-label="'
            . $this->escapeHtml($title)
            . '">'
            . $header
            . $metrics
            . $lqiHtml
            . $unavailableHtml
            . $componentsHtml
            . $footer
            . '</section>',
            $title,
            $ipsView,
            $this->reportBlumeRetrievals($report)
        );
    }

    /**
     * reportMetric
     *
     * Erzeugt ein Kennzahlenfeld für einen Bericht.
     *
     * Baut aus Wert und Beschriftung ein HTML-Element für die kompakte Kennzahlenübersicht des Tages- oder Monatsberichts.
     *
     * @param string $value Zu verarbeitender Wert
     * @param string $caption Anzuzeigende Beschriftung
     * @param bool $wide True für ein Kennzahlenfeld über die volle verfügbare Breite
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function reportMetric(string $value, string $caption, bool $wide = false): string
    {
        return '<div class="lmnb-metric' . ($wide ? ' lmnb-report-metric-wide' : '') . '"><strong>'
            . $this->escapeHtml($value)
            . '</strong><span>'
            . $this->escapeHtml($caption)
            . '</span></div>';
    }

    /**
     * reportValue
     *
     * Formatiert einen Messwert für einen Bericht.
     *
     * Formatiert Zahlenwert, Nachkommastellen und Einheit und bindet das Ergebnis als beschrifteten Berichtswert ein.
     *
     * @param string $caption Anzuzeigende Beschriftung
     * @param float $value Zu verarbeitender Wert
     * @param string $unit Einheit des Messwertes
     * @param int $digits Anzahl der Nachkommastellen
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function reportValue(string $caption, float $value, string $unit, int $digits): string
    {
        return '<div><span>'
            . $this->escapeHtml($caption)
            . '</span><strong>'
            . $this->escapeHtml($this->formatComparisonValue($value, $digits))
            . ($unit !== '' ? ' <small>' . $this->escapeHtml($unit) . '</small>' : '')
            . '</strong></div>';
    }

    /**
     * buildReportLqiHtml
     *
     * Erstellt den HTML-Bereich für den LQI-Verlauf eines Berichts.
     *
     * Bereitet höchsten LQI, zeitliche Entwicklung und verfügbare Verlaufspunkte für die Berichtsansicht auf.
     *
     * @param array<string, mixed> $lqi Aufbereitete LQI-Daten des Berichts
     * @param bool $isMonthly True für einen Monatsbericht, false für einen Tagesbericht
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function buildReportLqiHtml(array $lqi, bool $isMonthly): string
    {
        if (($lqi['available'] ?? false) !== true) {
            return '<section class="lmnb-report-lqi"><div class="lmnb-card lmnb-report-lqi-card">'
                . '<h3>' . $this->escapeHtml($this->Translate('LQI trend')) . '</h3>'
                . '<p class="lmnb-muted">'
                . $this->escapeHtml($this->Translate('No historical LQI data available for this period.'))
                . '</p></div></section>';
        }

        $maximum = is_int($lqi['maximum'] ?? null) ? $lqi['maximum'] : 0;
        $worstStations = is_array($lqi['worstStations'] ?? null)
            ? array_values(array_filter($lqi['worstStations'], 'is_string'))
            : [];
        $points = is_array($lqi['points'] ?? null) ? $lqi['points'] : [];
        $caption = $maximum > 0
            ? sprintf('%d – %s', $maximum, $this->Translate(self::LQI_CAPTIONS[$maximum] ?? 'Not determinable'))
            : $this->Translate('Not determinable');

        return '<section class="lmnb-report-lqi"><div class="lmnb-card lmnb-report-lqi-card">'
            . '<div class="lmnb-card-top"><div><span class="lmnb-badge">LQI</span><h3>'
            . $this->escapeHtml($this->Translate('LQI trend'))
            . '</h3></div><div class="lmnb-report-lqi-maximum"><span>'
            . $this->escapeHtml($this->Translate('Highest LQI'))
            . '</span><strong>'
            . $this->escapeHtml($caption)
            . '</strong></div></div>'
            . $this->buildReportLqiChart($points, $isMonthly)
            . '<p class="lmnb-report-detail">'
            . $this->escapeHtml(sprintf(
                $this->Translate('Highest LQI at: %s'),
                $worstStations !== [] ? implode(', ', $worstStations) : '–'
            ))
            . '</p></div></section>';
    }

    /**
     * buildReportLqiChart
     *
     * Erstellt das SVG-Diagramm des LQI-Verlaufs.
     *
     * Skaliert die LQI-Zeitreihe in den Zeichenbereich und rendert Linie, Punkte, Raster und Achsenbeschriftungen.
     *
     * @param list<array<string, mixed>> $points Zu verarbeitende Messpunkte
     * @param bool $isMonthly True für einen Monatsbericht, false für einen Tagesbericht
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function buildReportLqiChart(array $points, bool $isMonthly): string
    {
        $valid = [];
        foreach ($points as $point) {
            if (!is_array($point)) {
                continue;
            }
            $timestamp = is_int($point['timestamp'] ?? null) ? $point['timestamp'] : 0;
            $value = is_int($point['value'] ?? null) ? $point['value'] : 0;
            if ($timestamp > 0 && $value >= 1 && $value <= 6) {
                $valid[] = ['timestamp' => $timestamp, 'value' => $value];
            }
        }

        if ($valid === []) {
            return '';
        }

        $width = 920;
        $height = 190;
        $left = 34;
        $right = 12;
        $top = 12;
        $bottom = 30;
        $plotWidth = $width - $left - $right;
        $plotHeight = $height - $top - $bottom;
        $count = count($valid);
        $firstTimestamp = $valid[0]['timestamp'];
        $lastTimestamp = $valid[$count - 1]['timestamp'];
        $timeSpan = max(1, $lastTimestamp - $firstTimestamp);
        $polyline = [];

        foreach ($valid as $point) {
            $x = $count === 1
                ? $left + ($plotWidth / 2)
                : $left + ($plotWidth * (($point['timestamp'] - $firstTimestamp) / $timeSpan));
            $y = $top + (($plotHeight * (6 - $point['value'])) / 5);
            $polyline[] = number_format($x, 2, '.', '') . ',' . number_format($y, 2, '.', '');
        }

        $grid = [];
        for ($value = 1; $value <= 6; $value++) {
            $y = $top + (($plotHeight * (6 - $value)) / 5);
            $grid[] = '<line x1="' . $left . '" y1="' . $y . '" x2="' . ($width - $right) . '" y2="' . $y . '" />'
                . '<text x="' . ($left - 9) . '" y="' . ($y + 4) . '">' . $value . '</text>';
        }

        $labelIndexes = array_values(array_unique([0, (int) floor(($count - 1) / 2), $count - 1]));
        $labels = [];
        foreach ($labelIndexes as $index) {
            $x = $count === 1
                ? $left + ($plotWidth / 2)
                : $left + ($plotWidth * (($valid[$index]['timestamp'] - $firstTimestamp) / $timeSpan));
            $format = $isMonthly ? 'd.m.' : 'H:i';
            $labels[] = '<text class="lmnb-report-axis-label" x="' . $x . '" y="' . ($height - 7) . '">'
                . $this->escapeHtml($this->formatReportDate($valid[$index]['timestamp'], $format))
                . '</text>';
        }

        return '<div class="lmnb-report-chart"><svg viewBox="0 0 ' . $width . ' ' . $height . '" role="img" aria-label="'
            . $this->escapeHtml($this->Translate('LQI trend'))
            . '"><g class="lmnb-report-grid-lines">'
            . implode('', $grid)
            . '</g><polyline class="lmnb-report-lqi-line" points="'
            . implode(' ', $polyline)
            . '"/><g class="lmnb-report-axis">'
            . implode('', $labels)
            . '</g></svg></div>';
    }

    /**
     * formatReportDate
     *
     * Formatiert ein Datum für die Berichtsdarstellung.
     *
     * Wandelt einen gespeicherten Datumswert abhängig von der gewünschten Ausgabeform in eine lesbare lokale
     * Beschriftung um.
     *
     * @param int $timestamp Unix-Zeitstempel
     * @param string $format Gewünschtes Ausgabeformat des Datums
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function formatReportDate(int $timestamp, string $format): string
    {
        $date = (new DateTimeImmutable('@' . $timestamp))->setTimezone(new DateTimeZone(self::REPORT_TIMEZONE));

        return $date->format($format);
    }

    /**
     * renderOverviewWebContentDocument
     *
     * Erzeugt ein vollständiges eigenständiges Dokument der berlinweiten Übersicht.
     *
     * Übergibt den modulspezifischen Inhalt, Titel, Assets und den zentralen IPSView-Stil an den gemeinsamen
     * HTML-Seitenvertrag.
     *
     * @param string $content Bereits sicher aufbereiteter Inhalt der jeweiligen Übersichtsseite
     * @param string $title Dokumenttitel der jeweiligen Übersichtsseite
     * @param bool $ipsView True für die optionale IPSView-Ausgabe, false für die native Symcon-Ausgabe
     * @param int|list<int> $retrievedAt Zeitpunkte der API-Abrufe
     *
     * @return string Vollständig gerendertes HTML-Dokument
     */
    private function renderOverviewWebContentDocument(
        string $content,
        string $title,
        bool $ipsView = false,
        int|array $retrievedAt = 0
    ): string {
        if (!str_contains($content, 'class="lmnb-source"')) {
            $content .= $this->blumeSourceHtml($retrievedAt, true);
        }
        $configuration = [
            'templateAsset' => 'index.html',
            'styleAsset'    => 'web-content.css',
            'scriptAsset'   => 'app.js',
            'language'      => 'de',
            'classes'       => [
                $ipsView ? 'ipsview-mode' : 'symcon-mode',
                'lmnb-overview-page',
                $ipsView ? 'lmnb-ipsview-page' : 'lmnb-symcon-page'
            ],
            'title'         => $title,
            'state'         => null,
            'runtime'       => null,
            'translations'  => [],
            'options'       => [],
            'replacements'  => [
                '{{CONTENT_HTML}}' => $content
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
     * refreshOverviewVisualizationPages
     *
     * Aktualisiert die nativen und optionalen Übersichtsseiten ohne neuen API-Abruf.
     *
     * Extrahiert den fachlichen Inhalt aus aktuellen oder älteren Webinhalt-Dokumenten. Dadurch werden vorhandene
     * Installationen beim Modulupdate unmittelbar auf das native Symcon-Theme umgestellt; aktivierte IPSView-Seiten
     * erhalten parallel denselben Inhalt mit dem gemeinsamen IPSView-Stil.
     *
     * @return void Kein Rückgabewert
     */
    private function refreshOverviewVisualizationPages(): void
    {
        $pages = [
            'AlertHtml'               => ['IPSViewAlertHtml', $this->Translate('Notice overview')],
            'ExceedanceHtml'          => ['IPSViewExceedanceHtml', $this->Translate('Exceedance overview')],
            'PollutantComparisonHtml' => ['IPSViewPollutantComparisonHtml', $this->Translate('Berlin-wide pollutant comparison')],
            'ComponentCatalogHtml'    => ['IPSViewComponentCatalogHtml', $this->Translate('Component and pollutant catalog')],
            'DailyReportHtml'         => ['IPSViewDailyReportHtml', $this->Translate('Daily air quality report')],
            'MonthlyReportHtml'       => ['IPSViewMonthlyReportHtml', $this->Translate('Monthly air quality report')]
        ];

        foreach ($pages as $nativeIdent => [$ipsViewIdent, $title]) {
            if (!$this->VariableExists($nativeIdent)) {
                continue;
            }

            $content = $this->extractOverviewVisualizationContent(
                $this->GetStringVariableValueByIdent($nativeIdent)
            );
            if ($content === '') {
                continue;
            }

            $retrievedAt = match ($nativeIdent) {
                'DailyReportHtml'   => $this->reportBlumeRetrievals($this->readReportData('daily')),
                'MonthlyReportHtml' => $this->reportBlumeRetrievals($this->readReportData('monthly')),
                default             => $this->GetIntegerVariableValueByIdent('LastSuccessfulUpdate')
            };
            $nativeHtml = $this->renderOverviewWebContentDocument($content, $title, false, $retrievedAt);
            if ($this->GetStringVariableValueByIdent($nativeIdent) !== $nativeHtml) {
                $this->SetValue($nativeIdent, $nativeHtml);
            }

            if ($this->IsIPSViewHTMLPageEnabled()) {
                $this->UpdateIPSViewHTMLVariable(
                    $ipsViewIdent,
                    $this->renderOverviewWebContentDocument($content, $title, true, $retrievedAt)
                );
            }
        }
    }

    /**
     * extractOverviewVisualizationContent
     *
     * Extrahiert den fachlichen Inhalt aus aktuellen und älteren Webinhalt-Dokumenten.
     *
     * Erkennt sowohl den neuen gemeinsamen Dokumentrahmen als auch die frühere direkte Abschnittsausgabe, damit
     * bestehende Variablen beim Modulupdate ohne erneuten Datenabruf neu gestaltet werden können.
     *
     * @param string $html Bestehendes vollständiges oder älteres Webinhalt-Dokument
     *
     * @return string Extrahierter fachlicher HTML-Inhalt oder eine leere Zeichenfolge
     */
    private function extractOverviewVisualizationContent(string $html): string
    {
        if (preg_match('~<main id="lmnb-content">(.*)</main>\s*<script>~sU', $html, $match) === 1) {
            return trim($match[1]);
        }

        $sectionPosition = strpos($html, '<section class="lmnb-web');
        if ($sectionPosition === false) {
            return '';
        }

        return trim(substr($html, $sectionPosition));
    }

    /**
     * formatHtmlText
     *
     * Bereitet einen Text für die HTML-Ausgabe auf.
     *
     * Bereinigt den übergebenen Text und maskiert ihn für die sichere Verwendung innerhalb der Übersichts-Webinhalte.
     *
     * @param string $text Textinhalt der Ausgabe oder Benachrichtigung
     *
     * @return string Erzeugter beziehungsweise aufbereiteter String
     */
    private function formatHtmlText(string $text): string
    {
        $escaped = $this->escapeHtml($text);
        $linked = preg_replace_callback(
            '~https?://[^\s<]+~iu',
            static function (array $matches): string
            {
                $url = rtrim($matches[0], '.,;:!?)');
                $suffix = substr($matches[0], strlen($url));

                return sprintf(
                    '<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>%s',
                    $url,
                    $url,
                    $suffix
                );
            },
            $escaped
        ) ?? $escaped;

        return nl2br($linked, false);
    }

}
