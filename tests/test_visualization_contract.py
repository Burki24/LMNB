#!/usr/bin/env python3
from __future__ import annotations

import json
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
REQUIRED_TEMPLATE_MARKERS = [
    '{{HTML_LANGUAGE}}',
    '{{HTML_CLASSES}}',
    '{{VIEWPORT_CONTENT}}',
    '{{ROOT_FONT_SIZE}}',
    '{{VISUALIZATION_THEME}}',
    '{{MODULE_STYLE}}',
    '{{IPSVIEW_STYLE}}',
    '{{BOOTSTRAP_JSON}}',
    '{{MODULE_SCRIPT}}',
]


def require(path: str, markers: list[str]) -> str:
    file_path = ROOT / path
    if not file_path.is_file():
        raise SystemExit(f'Missing visualization contract file: {path}')
    content = file_path.read_text(encoding='utf-8')
    for marker in markers:
        if marker not in content:
            raise SystemExit(f'{path} is missing visualization contract marker: {marker}')
    return content


for module in ['OpenLMNB Station', 'OpenLMNB Uebersicht']:
    source = require(f'{module}/module.php', [
        'use IPSViewHTMLPageHelper;',
        'use IPSViewStyleHelper;',
        'use VisualizationThemeHelper;',
        '$this->RegisterIPSViewHTMLPageProperties();',
        '$this->RegisterIPSViewStyleProperties();',
        '$this->RegisterIPSViewStyleMediaMessages();',
    ])
    if "'VisualizationTheme'" in source:
        raise SystemExit(f'{module}/module.php still registers the former module-specific theme property.')

    form = json.loads((ROOT / module / 'form.json').read_text(encoding='utf-8'))
    panels = [
        element for element in form.get('elements', [])
        if element.get('type') == 'ExpansionPanel' and element.get('caption') == 'IPSView'
    ]
    if len(panels) != 1:
        raise SystemExit(f'{module}/form.json must contain exactly one IPSView expansion panel.')
    captions = [item.get('caption') for item in panels[0].get('items', [])]
    for marker in [
        'Configure optional IPSView HTML output.',
        'Configure the shared IPSView style used by the standalone HTML page.',
    ]:
        if marker not in captions:
            raise SystemExit(f'{module}/form.json is missing visualization form marker: {marker}')


station_module = require('OpenLMNB Station/module.php', [
    "'StationInfoHtml'",
    "'HistoryHtml'",
    "'IPSViewStationInfoHtml'",
    "'IPSViewHistoryHtml'",
    '$this->MaintainIPSViewHTMLVariable(',
    '$this->UpdateIPSViewHTMLVariable(',
])
overview_module = require('OpenLMNB Uebersicht/module.php', [
    "'AlertHtml'",
    "'ExceedanceHtml'",
    "'PollutantComparisonHtml'",
    "'ComponentCatalogHtml'",
    "'DailyReportHtml'",
    "'MonthlyReportHtml'",
    "'IPSViewAlertHtml'",
    "'IPSViewExceedanceHtml'",
    "'IPSViewPollutantComparisonHtml'",
    "'IPSViewComponentCatalogHtml'",
    "'IPSViewDailyReportHtml'",
    "'IPSViewMonthlyReportHtml'",
    '$this->MaintainIPSViewHTMLVariable(',
    '$this->UpdateIPSViewHTMLVariable(',
])

for template in [
    'OpenLMNB Station/visualization/history.html',
    'OpenLMNB Station/visualization/station-info.html',
    'OpenLMNB Uebersicht/visualization/index.html',
]:
    content = require(template, REQUIRED_TEMPLATE_MARKERS + ['window.SYMC_VISUALIZATION'])
    if '<!DOCTYPE html>' not in content:
        raise SystemExit(f'{template} is not a complete HTML document.')

station_renderer = require('OpenLMNB Station/visualization/OpenLMNBStationVisualization.php', [
    '$this->RenderVisualizationHTMLPage(false, [',
    '$this->RenderVisualizationHTMLPage($ipsView, $configuration)',
    "'templateAsset'      => 'history.html'",
    "'templateAsset' => 'station-info.html'",
    "$configuration['visualizationTheme'] = $this->VisualizationThemeCSS()",
    "$configuration['rootFontSize'] = $this->IPSViewStyleRootFontSize()",
    "$configuration['ipsViewStyle'] = $this->IPSViewStyleCSSVariables(':root')",
    "'openlmnb-symcon-page'",
    "'openlmnb-ipsview-page'",
])
overview_renderer = require('OpenLMNB Uebersicht/visualization/OpenLMNBOverviewVisualization.php', [
    '$this->RenderVisualizationHTMLPage($ipsView, $configuration)',
    "'templateAsset' => 'index.html'",
    "$configuration['visualizationTheme'] = $this->VisualizationThemeCSS()",
    "$configuration['rootFontSize'] = $this->IPSViewStyleRootFontSize()",
    "$configuration['ipsViewStyle'] = $this->IPSViewStyleCSSVariables(':root')",
    "'openlmnb-symcon-page'",
    "'openlmnb-ipsview-page'",
    '$this->SetValue($nativeIdent, $nativeHtml);',
])

for source, label in [(station_renderer, 'station'), (overview_renderer, 'overview')]:
    for obsolete in [
        'SymconVisualizationHelper::',
        'history-web-content.html',
        'history-tile.html',
        'window.OPENLMNB_HISTORY_',
        'ipsViewRootFontSize',
        'ipsViewStyleCss',
    ]:
        if obsolete in source:
            raise SystemExit(f'The {label} renderer still contains obsolete visualization code: {obsolete}')

history_script = require('OpenLMNB Station/visualization/history.js', [
    'window.SYMC_VISUALIZATION',
    'openLmnbVisualization.mode',
    'openLmnbVisualization.runtime',
    'openLmnbVisualization.translations',
    'function handleMessage',
])
for obsolete in ['window.OPENLMNB_HISTORY_WEBHOOK', 'window.OPENLMNB_HISTORY_CSV_WEBHOOK']:
    if obsolete in history_script:
        raise SystemExit(f'History JavaScript still contains obsolete bootstrap global: {obsolete}')

for path in [
    'OpenLMNB Station/visualization/history.css',
    'OpenLMNB Station/visualization/station-info.css',
    'OpenLMNB Uebersicht/visualization/web-content.css',
]:
    css = require(path, ['var(--symc-background)', 'html.ipsview-mode', 'var(--ipsview-role-view-background)', 'var(--ipsview-role-text-primary)'])
    if '.sv-theme-' in css:
        raise SystemExit(f'{path} still depends on the removed local theme classes.')
    if re.search(r'#[0-9A-Fa-f]{3,8}|rgba?\(', css):
        raise SystemExit(f'{path} defines a module-local color instead of using shared semantic style tokens.')
    if re.search(r'color:\s*color-mix\([^;]*currentColor', css):
        raise SystemExit(f'{path} derives semantic text colors from primary text instead of using the shared role contract.')

for path in [
    'OpenLMNB Station/visualization/history.css',
    'OpenLMNB Station/visualization/station-info.css',
    'OpenLMNB Uebersicht/visualization/web-content.css',
]:
    css = (ROOT / path).read_text(encoding='utf-8')
    for marker in [
        '--sv-view-background: var(--ipsview-role-view-background);',
        '--sv-page-background: var(--ipsview-role-page-background);',
        '--sv-text: var(--ipsview-role-text-primary);',
        '--sv-text-active: var(--ipsview-role-text-active);',
        '--sv-text-inactive: var(--ipsview-role-text-inactive);',
        '--sv-text-label: var(--ipsview-role-text-label);',
        '--sv-text-secondary: var(--ipsview-role-text-secondary);',
        '--sv-text-faint: var(--ipsview-role-text-faint);',
        '--sv-icon: var(--ipsview-role-icon);',
    ]:
        if marker not in css:
            raise SystemExit(f'{path} is missing canonical IPSView role mapping: {marker}')

canvas_contracts = {
    'OpenLMNB Station/visualization/history.css': (
        '.openlmnb-history',
        'background: var(--view-background);',
        'background: var(--page-background);',
    ),
    'OpenLMNB Station/visualization/station-info.css': (
        '.openlmnb-station-info',
        'background:var(--openlmnb-view-background)',
        'background:var(--openlmnb-page-background)',
    ),
    'OpenLMNB Uebersicht/visualization/web-content.css': (
        '.openlmnb-web',
        'background: var(--sv-view-background);',
        'background: var(--sv-page-background);',
    ),
}
for path, (selector, view_background, page_background) in canvas_contracts.items():
    css = (ROOT / path).read_text(encoding='utf-8')
    if selector not in css or view_background not in css:
        raise SystemExit(f'{path} does not apply the view background to its full visualization canvas.')
    if page_background in css:
        raise SystemExit(f'{path} still overlays the view background with the page background.')

obsolete_paths = [
    ROOT / 'libs/visualization',
    ROOT / 'OpenLMNB Station/visualization/history-tile.html',
    ROOT / 'OpenLMNB Station/visualization/history-web-content.html',
]
for path in obsolete_paths:
    if path.exists():
        raise SystemExit(f'Obsolete visualization asset is still present: {path.relative_to(ROOT)}')

print('Shared visualization HTML contract regression test passed.')
