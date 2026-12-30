#!/usr/bin/env python3
from __future__ import annotations

import json
import re
import subprocess
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
EXPECTED_LIBRARY = {
    'id': '{1E7A03DC-E40A-4646-8D28-FBC9E73007C5}',
    'name': 'LMNB',
    'url': 'https://github.com/Burki24/LMNB',
}
EXPECTED_MODULE_METADATA = {
    'LMNB API': {
        'id': '{A2F92398-74FD-4796-888A-64C2837EC5BE}',
        'name': 'LMNB API',
        'prefix': 'LMNBAPI',
    },
    'LMNB Konfigurator': {
        'id': '{2703F71A-A1B4-4A77-A961-D3C35BF05001}',
        'name': 'LMNB Konfigurator',
        'prefix': 'LMNBKF',
    },
    'LMNB Station': {
        'id': '{47CCEF47-7875-4D72-85B2-525F2E707065}',
        'name': 'LMNB Station',
        'prefix': 'LMNBST',
    },
    'LMNB Uebersicht': {
        'id': '{F2EAAF3B-1D55-4282-A588-7DB584DC5661}',
        'name': 'LMNB Uebersicht',
        'prefix': 'LMNBU',
    },
}
EXPECTED_DATA_INTERFACES = {
    'parent': '{557422BE-DD43-4EFC-B878-BD306B54760C}',
    'child': '{ACE597E1-7978-4849-8E9C-7C4862D54E78}',
}
EXPECTED_MODULE_DIRECTORIES = {
    'LMNB API',
    'LMNB Konfigurator',
    'LMNB Station',
    'LMNB Uebersicht',
}
ALLOWED_LIBRARY_DIRECTORIES = {'actions', 'docs', 'imgs', 'libs', 'tests'}
FORBIDDEN_MODULE_CHILDREN = {
    '.github', '.style', 'actions', 'docs', 'imgs', 'libs', 'tests',
    '.gitattributes', '.gitignore', '.gitmodules', 'CHANGELOG.md', 'LICENSE', 'library.json',
}
GUID_PATTERN = re.compile(r'^\{[0-9A-Fa-f]{8}(?:-[0-9A-Fa-f]{4}){3}-[0-9A-Fa-f]{12}\}$')
STYLEPHP_COMMIT = 'ec73bf742e18b049ad5c90de09033987d3ce671e'

MODULE_README_REQUIRED_MARKERS = [
    '### Inhaltsverzeichnis',
    '### 1. Funktionsumfang',
    '### 2. Voraussetzungen',
    '### 3. Software-Installation',
    '### 4. Einrichten der Instanzen in Symcon',
    '### 5. Statusvariablen und Profile',
    '### 6. Visualisierung',
    '### 7. PHP-Befehlsreferenz',
]


REQUIRED_FEATURE_MARKERS: dict[str, dict[str, list[str]]] = {
    'LMNB Station': {
        'module.php': [
            "../libs/helper/ConfigurationFormHelper.php",
            "../libs/helper/VariableHelper.php",
            "../libs/helper/DateHelper.php",
            "../libs/helper/VariablePresentationHelper.php",
            "../libs/helper/VisualizationAssetHelper.php",
            "../libs/helper/HttpResponseHelper.php",
            "../libs/helper/IPSViewHTMLPageHelper.php",
            "../libs/helper/IPSViewStyleHelper.php",
            "../libs/helper/VisualizationThemeConfigurationHelper.php",
            "../libs/export/SymconCsvExport.php",
            "../libs/module/LMNBModuleSupport.php",
            'use LMNBConnectedApiClientSupport;',
            'use LMNBWarningSupport;',
            'use LMNBValueSupport;',
            'use ConfigurationFormHelper;',
            'use VariableHelper;',
            'use DateHelper;',
            'use VariablePresentationHelper;',
            'use VisualizationAssetHelper;',
            'use HttpResponseHelper;',
            'use IPSViewHTMLPageHelper;',
            'use IPSViewStyleHelper, LMNBVisuToolkitStyle {',
            'LMNBVisuToolkitStyle::IPSViewCustomStyle insteadof IPSViewStyleHelper;',
            'IPSViewStyleHelper::IPSViewCustomStyle as private LocalIPSViewCustomStyle;',
            'use VisualizationThemeConfigurationHelper;',
            '$this->RegisterIPSViewHTMLPageProperties();',
            '$this->RegisterIPSViewStyleProperties();',
            '$this->RegisterIPSViewStyleMediaMessages();',
            'public function GetConfigurationForm(): string',
            '$this->InsertIPSViewHTMLPageFormItems(',
            "$this->InsertVisualizationDesigners($form['elements'], $this->DesignerGuide(...));",
            "'StationInfoHtml'",
            "'IPSViewStationInfoHtml'",
            "'IPSViewHistoryHtml'",
            '$this->maintainVariables([]);',
            '$this->refreshHistoryHtmlDocument();',
            "case 'ApplyCustomHistoryRange':",
            "'timespan' => 'custom'",
            "$this->RegisterHook($this->historyHookAddress())",
            'protected function ProcessHookData(): void',
            'Access-Control-Allow-Origin: *',
            "$requestMethod === 'OPTIONS'",
            "($_GET['download'] ?? '') === 'csv'",
            'private function buildHistoryCsvExport(',
        ],
        'form.json': [
            'IPSViewSettings',
            'Configure optional IPSView HTML output.',
            'TileSettings',
            'IPSView designer',
        ],
        'README.md': [
            '### 1. Funktionsumfang',
            '### 4. Einrichten der Instanzen in Symcon',
            '### 5. Statusvariablen und Profile',
            '### 6. Visualisierung',
            'Stationsinformationskarte',
            'Historische Messwertverläufe',
            'IPSView-Standardstil',
            'CSV',
            '### 7. PHP-Befehlsreferenz',
        ],
        'visualization/LMNBStationVisualization.php': [
            'trait LMNBStationVisualization',
            '$this->RenderVisualizationHTMLPage(false, [',
            '$this->RenderVisualizationHTMLPage($ipsView, $configuration)',
            "'templateAsset'      => 'history.html'",
            "'templateAsset' => 'station-info.html'",
            "'styleAsset'         => 'history.css'",
            "'styleAsset'    => 'station-info.css'",
            "'scriptAsset'        => 'history.js'",
            "'scriptAsset'   => 'station-info.js'",
            "$configuration['visualizationTheme'] = $this->VisualizationThemeCSS()",
            "$configuration['rootFontSize'] = $this->IPSViewStyleRootFontSize()",
            "$configuration['ipsViewStyle'] = $this->IPSViewStyleCSSVariables(':root')",
            'private function refreshHistoryHtmlDocument(): void',
            'private function refreshIPSViewVisualizationPages(): void',
        ],
        'visualization/history.html': [
            '{{HTML_LANGUAGE}}', '{{HTML_CLASSES}}', '{{VIEWPORT_CONTENT}}', '{{ROOT_FONT_SIZE}}',
            '{{VISUALIZATION_THEME}}', '{{MODULE_STYLE}}', '{{IPSVIEW_STYLE}}', '{{BOOTSTRAP_JSON}}',
            '{{MODULE_SCRIPT}}', '{{HISTORY_CONTAINER_CLASS}}', '{{INITIAL_CONTENT}}',
        ],
        'visualization/station-info.html': [
            '{{HTML_LANGUAGE}}', '{{HTML_CLASSES}}', '{{VIEWPORT_CONTENT}}', '{{ROOT_FONT_SIZE}}',
            '{{VISUALIZATION_THEME}}', '{{MODULE_STYLE}}', '{{IPSVIEW_STYLE}}', '{{BOOTSTRAP_JSON}}',
            '{{MODULE_SCRIPT}}', '{{INITIAL_CONTENT}}',
        ],
        'visualization/history.css': [
            '.lmnb-history',
            '.lmnb-history-scroll.lmnb-width-compact',
            '.lmnb-history-scroll.lmnb-height-compact',
            'minmax(min(100%, 420px), 1fr)',
            'var(--symc-background)',
            'var(--ipsview-role-view-background)',
            'var(--sv-accent)',
            'html.ipsview-mode',
        ],
        'visualization/history.js': [
            'window.SYMC_VISUALIZATION',
            'function handleMessage',
            'function lmnbUpdateHistoryResponsiveState(container)',
            "typeof ResizeObserver === 'function'",
            "container.classList.toggle('lmnb-width-compact'",
            'lmnbDispatchHistoryAction',
            'function lmnbResolveHistoryHookUrl(path)',
            'document.referrer',
            'lmnbResolveHistoryHookUrl(lmnbHistoryWebhook)',
            "'Content-Type': 'text/plain;charset=UTF-8'",
            "credentials: 'omit'",
            'function lmnbDownloadHistoryCsv()',
            'lmnbHistoryCsvWebhook',
        ],
        'visualization/station-info.css': [
            '.lmnb-station-info',
            'var(--symc-background)',
            'var(--ipsview-role-view-background)',
            'var(--sv-text)',
            'var(--sv-success)',
        ],
        'visualization/station-info.js': [
            'window.SYMC_VISUALIZATION',
            'dataset.visualizationMode',
        ],
    },
    'LMNB Uebersicht': {
        'module.php': [
            "../libs/helper/ConfigurationFormHelper.php",
            "../libs/helper/VariablePresentationHelper.php",
            "../libs/helper/VisualizationAssetHelper.php",
            "../libs/helper/HttpResponseHelper.php",
            "../libs/helper/IPSViewHTMLPageHelper.php",
            "../libs/helper/IPSViewStyleHelper.php",
            "../libs/helper/VisualizationThemeConfigurationHelper.php",
            "../libs/export/SymconCsvExport.php",
            "../libs/module/LMNBModuleSupport.php",
            'use LMNBConnectedApiClientSupport;',
            'use LMNBWarningSupport;',
            'use LMNBValueSupport;',
            'use ConfigurationFormHelper;',
            'use VariablePresentationHelper;',
            'use VisualizationAssetHelper;',
            'use HttpResponseHelper;',
            'use IPSViewHTMLPageHelper;',
            'use IPSViewStyleHelper, LMNBVisuToolkitStyle {',
            'LMNBVisuToolkitStyle::IPSViewCustomStyle insteadof IPSViewStyleHelper;',
            'IPSViewStyleHelper::IPSViewCustomStyle as private LocalIPSViewCustomStyle;',
            'use VisualizationThemeConfigurationHelper;',
            '$this->RegisterIPSViewHTMLPageProperties();',
            '$this->RegisterIPSViewStyleProperties();',
            '$this->RegisterIPSViewStyleMediaMessages();',
            'public function GetConfigurationForm(): string',
            '$this->InsertIPSViewHTMLPageFormItems(',
            "$this->InsertVisualizationDesigners($form['elements'], $this->DesignerGuide(...));",
            'visualization/LMNBOverviewVisualization.php',
            "'ReportsEnabled'",
            "'DailyReportHtml'",
            "'IPSViewAlertHtml'",
            "'IPSViewExceedanceHtml'",
            "'IPSViewPollutantComparisonHtml'",
            "'IPSViewComponentCatalogHtml'",
            "'IPSViewDailyReportHtml'",
            "'IPSViewMonthlyReportHtml'",
            "'MonthlyReportHtml'",
            'public function UpdateReports(): bool',
            'private function updateReportsIfDue(',
            'private function buildAirQualityReportSummary(',
            "'timespan' => 'custom'",
            '$this->RegisterMessage(0, IPS_KERNELSTARTED);',
            '$this->RegisterMessage($this->InstanceID, IM_CONNECT);',
            "throw new RuntimeException('The LMNB API parent interface is not ready.');",
            'self::IPSVIEW_HTML_CONTRACT_VERSION',
            '$this->RegisterHook($this->reportHookAddress())',
            'private function buildReportCsvExport(',
            "'DailyReportData'",
            "'MonthlyReportData'",
        ],
        'form.json': [
            'IPSViewSettings',
            'Configure optional IPSView HTML output.',
            'TileSettings',
            'IPSView designer',
        ],
        'README.md': [
            '### 1. Funktionsumfang',
            '### 4. Einrichten der Instanzen in Symcon',
            '### 5. Statusvariablen und Profile',
            '### 6. Visualisierung',
            'IPSView-Standardstil',
            'Tagesbericht',
            'Monatsbericht',
            'CSV',
            '### 7. PHP-Befehlsreferenz',
        ],
        'visualization/LMNBOverviewVisualization.php': [
            'trait LMNBOverviewVisualization',
            '$this->RenderVisualizationHTMLPage($ipsView, $configuration)',
            "'templateAsset' => 'index.html'",
            "'styleAsset'    => 'web-content.css'",
            "'scriptAsset'   => 'app.js'",
            "$configuration['visualizationTheme'] = $this->VisualizationThemeCSS()",
            "$configuration['rootFontSize'] = $this->IPSViewStyleRootFontSize()",
            "$configuration['ipsViewStyle'] = $this->IPSViewStyleCSSVariables(':root')",
            'private function buildAirQualityReportHtml(',
            'private function buildReportLqiChart(',
            'lmnb-report-lqi-line',
            'Download CSV',
            'reportCsvHookUrl',
            'private function refreshOverviewVisualizationPages(): void',
        ],
        'visualization/index.html': [
            '{{HTML_LANGUAGE}}', '{{HTML_CLASSES}}', '{{VIEWPORT_CONTENT}}', '{{ROOT_FONT_SIZE}}',
            '{{VISUALIZATION_THEME}}', '{{MODULE_STYLE}}', '{{IPSVIEW_STYLE}}', '{{BOOTSTRAP_JSON}}',
            '{{MODULE_SCRIPT}}', '{{CONTENT_HTML}}',
        ],
        'visualization/app.js': [
            'window.SYMC_VISUALIZATION',
            'dataset.visualizationMode',
        ],
        'visualization/web-content.css': [
            '.lmnb-web',
            'var(--symc-background)',
            'var(--ipsview-role-view-background)',
            'var(--sv-text)',
            'var(--sv-surface)',
            '.lmnb-report-metrics',
            '.lmnb-report-grid',
            '.lmnb-report-lqi-line',
            '.lmnb-report-download',
        ],
    },
}

LIBRARY_HELPER_MARKERS = {
    'libs/module/LMNBModuleSupport.php': [
        'trait LMNBValueSupport',
        "private function stringValue(mixed $value, string $default = ''): string",
        'private function encodeJson(mixed $value, string $fallback): string',
        'trait LMNBApiClientSupport',
        'trait LMNBConnectedApiClientSupport',
        'trait LMNBWarningSupport',
        'private function escapeHtml(string $value): string',
        'use DataFlowHelper;',
        'use VariableHelper;',
        '$this->VariableExists(',
        'private function requestLmnbApi(',
        'private function isParentReadyForRequests(): bool',
        'private function scheduleParentConnectionCheck(): void',
        'private function postWarningNotification(',
    ],
    'libs/module/README.md': [
        '### 1. Funktionsumfang',
        'libs/module',
        'LMNBApiClientSupport',
        'VisualizationAssetHelper',
        'VariableHelper',
        'DataFlowHelper',
        'DateHelper',
        'HttpResponseHelper',
        '### 7. PHP-Befehlsreferenz',
    ],
    'libs/helper/DataFlowHelper.php': [
        'trait DataFlowHelper',
        'protected function EncodeDataFlowMessage(',
        'protected function DecodeDataFlowMessage(',
        'JSON_PRESERVE_ZERO_FRACTION',
    ],
    'libs/helper/ConfigurationFormHelper.php': [
        'trait ConfigurationFormHelper',
        'protected function LoadConfigurationForm(): array',
        'protected function EncodeConfigurationForm(array $form): string',
    ],
    'libs/helper/VariablePresentationHelper.php': [
        'trait VariablePresentationHelper',
        'protected function BooleanPresentation(',
        'protected function TextPresentation(',
        'protected function WebContentPresentation(',
        'protected function DateTimePresentation(',
    ],
    'libs/helper/ParentConnectionHelper.php': [
        'trait ParentConnectionHelper',
        'protected function GetParentID(): int',
        'protected function HasParent(): bool',
    ],
    'libs/helper/VariableHelper.php': [
        'trait VariableHelper',
        'protected function GetVariableIDByIdent(string $ident, ?int $parentID = null): int',
        'protected function VariableExists(string $ident, ?int $parentID = null): bool',
        'IPS_VariableExists($variableID)',
    ],
    'libs/helper/DateHelper.php': [
        'trait DateHelper',
        "protected function FormatDate(mixed $value, string $format = 'd.m.Y'): string",
    ],
    'libs/helper/VisualizationAssetHelper.php': [
        'trait VisualizationAssetHelper',
        'protected function VisualizationAsset(string $filename): string',
        'protected function VisualizationAssetDirectory(): string',
    ],
    'libs/helper/HttpResponseHelper.php': [
        'trait HttpResponseHelper',
        'protected function SendPlainTextResponse(int $statusCode, string $message): void',
        'protected function SendHtmlTextResponse(int $statusCode, string $message): void',
        'private function SendResponse(int $statusCode, string $contentType, string $body): void',
        "htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')",
        "header('Content-Type: ' . $contentType . '; charset=utf-8');",
        "header('Cache-Control: no-store, max-age=0');",
        "header('X-Content-Type-Options: nosniff');",
    ],
    'libs/helper/IPSViewHTMLPageHelper.php': [
        'trait IPSViewHTMLPageHelper',
        'protected function RenderVisualizationHTMLPage(',
        'BuildVisualizationHTMLBootstrap',
        'IPSVIEW_HTML_CONTRACT_VERSION',
    ],
    'libs/helper/IPSViewStyleHelper.php': [
        'trait IPSViewStyleHelper',
        'protected function RegisterIPSViewStyleProperties(): void',
        'protected function IPSViewStyleFormItems(',
        'protected function InsertIPSViewStyleFormItems(',
        'protected function IPSViewStyleRootFontSize(',
        'protected function IPSViewStyleCSSVariables(',
        "require_once __DIR__ . '/HelperTranslationHelper.php';",
    ],
    'libs/helper/HelperTranslationHelper.php': [
        'trait HelperTranslationHelper',
        'protected function TranslateHelperText(',
    ],
    'libs/helper/VisualizationThemeHelper.php': [
        'trait VisualizationThemeHelper',
        'protected function VisualizationThemeCSS(array $overrides = []): string',
        '--symc-background',
        '--symc-accent',
    ],
    'libs/helper/translations/IPSViewStyleHelper.json': [
        'Surface transparency',
        'Flächentransparenz',
    ],
    'libs/helper/README.md': [
        'Burki24/Symcon_ModuleHelper',
        'ConfigurationFormHelper.php',
        'DataFlowHelper.php',
        'VariablePresentationHelper.php',
        'ParentConnectionHelper.php',
        'VariableHelper.php',
        'DateHelper.php',
        'VisualizationAssetHelper.php',
        'HttpResponseHelper.php',
        'IPSViewHTMLPageHelper.php',
        'IPSViewStyleHelper.php',
        'VisualizationThemeHelper.php',
        'HelperTranslationHelper.php',
    ],
    'libs/helper/manifest.json': [
        'Burki24/Symcon_ModuleHelper',
        'VariablePresentationHelper',
        'DataFlowHelper',
        'IPSViewHTMLPageHelper',
        'IPSViewStyleHelper',
        'VisualizationThemeHelper',
        'dependencies',
        'assets',
        'sha256',
    ],
    '.helper-sync.json': [
        'Burki24/Symcon_ModuleHelper',
        'VariablePresentationHelper',
        'DataFlowHelper',
        'IPSViewHTMLPageHelper',
        'IPSViewStyleHelper',
        'VisualizationThemeHelper',
        'libs/helper/VariablePresentationHelper.php',
        'libs/helper/DataFlowHelper.php',
    ],
    'libs/export/SymconCsvExport.php': [
        'final class SymconCsvExportHelper',
        "public const VERSION = '1.0.0';",
        "public const DELIMITER = ';';",
        'public static function render(',
        'public static function sendDownload(',
        'Content-Disposition: attachment',
    ],
    'libs/export/README.md': [
        'Symcon CSV Export Helper',
        '### 1. Funktionsumfang',
        'Semikolon',
        'SymconCsvExportHelper::sendDownload',
        '### 7. PHP-Befehlsreferenz',
    ],
}


def fail(message: str) -> None:
    print(f'ERROR: {message}', file=sys.stderr)
    raise SystemExit(1)


def load_json(path: Path) -> dict[str, object]:
    try:
        data = json.loads(path.read_text(encoding='utf-8'))
    except FileNotFoundError:
        fail(f'Missing file: {path.relative_to(ROOT)}')
    except json.JSONDecodeError as exc:
        fail(f'Invalid JSON in {path.relative_to(ROOT)}: {exc}')
    if not isinstance(data, dict):
        fail(f'{path.relative_to(ROOT)} must contain a JSON object')
    return data


def validate_markers(path: Path, markers: list[str]) -> None:
    if not path.is_file():
        fail(f'Missing required file: {path.relative_to(ROOT)}')
    content = path.read_text(encoding='utf-8')
    normalized_content = re.sub(r'[ \t]+', ' ', content)

    for marker in markers:
        normalized_marker = re.sub(r'[ \t]+', ' ', marker)
        if normalized_marker not in normalized_content:
            fail(f'{path.relative_to(ROOT)} is missing required marker {marker!r}')


def validate_readme_sections(path: Path) -> None:
    content = path.read_text(encoding='utf-8')
    expected = [
        '### 1. Funktionsumfang',
        '### 2. Voraussetzungen',
        '### 3. Software-Installation',
        '### 4. Einrichten der Instanzen in Symcon',
        '### 5. Statusvariablen und Profile',
        '### 6. Visualisierung',
        '### 7. PHP-Befehlsreferenz',
    ]
    numbered = re.findall(r'^### [0-9]+\. .+$', content, flags=re.MULTILINE)
    if numbered != expected:
        fail(
            f'{path.relative_to(ROOT)} must use exactly the seven Symcon README sections; '
            f'found: {numbered!r}'
        )


def validate_module_directory(directory: Path, module_ids: dict[str, str]) -> None:
    module_json = directory / 'module.json'
    module_php = directory / 'module.php'
    if not module_json.is_file():
        fail(f'Module directory {directory.name!r} has no module.json')
    if not module_php.is_file():
        fail(f'Module directory {directory.name!r} has no module.php')

    for child in directory.iterdir():
        if child.name in FORBIDDEN_MODULE_CHILDREN:
            fail(f'Module directory {directory.name!r} contains repository-root entry {child.name!r}')
        if child.is_dir() and child.name in EXPECTED_MODULE_DIRECTORIES:
            fail(f'Module directory {directory.name!r} contains nested module directory {child.name!r}')

    module = load_json(module_json)
    module_id = module.get('id')
    module_name = module.get('name')
    if not isinstance(module_id, str) or GUID_PATTERN.fullmatch(module_id) is None:
        fail(f'{directory.name}/module.json contains no valid id')
    if not isinstance(module_name, str) or not module_name.strip():
        fail(f'{directory.name}/module.json contains no valid name')
    if module_id in module_ids:
        fail(f'Duplicate module id {module_id}: {module_ids[module_id]} and {directory.name}')

    expected = EXPECTED_MODULE_METADATA[directory.name]
    for key, value in expected.items():
        if module.get(key) != value:
            fail(f'{directory.name}/module.json field {key!r} must be {value!r}')

    if module.get('aliases') != []:
        fail(
            f'{directory.name}/module.json must define the required aliases field as an empty array'
        )

    expected_url = 'https://github.com/Burki24/LMNB/tree/dev/' + directory.name.replace(' ', '%20')
    if module.get('url') != expected_url:
        fail(f'{directory.name}/module.json contains an unexpected repository URL')

    if directory.name == 'LMNB API':
        if module.get('implemented') != [EXPECTED_DATA_INTERFACES['parent']]:
            fail('LMNB API must implement the new parent data interface')
        if module.get('childRequirements') != [EXPECTED_DATA_INTERFACES['child']]:
            fail('LMNB API must expose the new child data interface')
    else:
        if module.get('parentRequirements') != [EXPECTED_DATA_INTERFACES['parent']]:
            fail(f'{directory.name} must require the new LMNB parent data interface')
        if module.get('implemented') != [EXPECTED_DATA_INTERFACES['child']]:
            fail(f'{directory.name} must implement the new LMNB child data interface')

    validate_markers(directory / 'README.md', MODULE_README_REQUIRED_MARKERS)
    validate_readme_sections(directory / 'README.md')

    for filename, markers in REQUIRED_FEATURE_MARKERS.get(directory.name, {}).items():
        validate_markers(directory / filename, markers)

    module_ids[module_id] = directory.name



def validate_no_legacy_name() -> None:
    """Reject obsolete legacy identifiers in project-owned files."""
    excluded_roots = {'.git', '.style'}
    legacy_pattern = re.compile('open' + 'lmnb', re.IGNORECASE)

    for path in ROOT.rglob('*'):
        if not path.is_file():
            continue
        relative = path.relative_to(ROOT)
        if any(part in excluded_roots for part in relative.parts):
            continue
        if relative.parts[:2] == ('tests', 'stubs'):
            continue
        try:
            content = path.read_text(encoding='utf-8')
        except UnicodeDecodeError:
            continue
        if legacy_pattern.search(content):
            fail(f'{relative} contains an obsolete legacy identifier')

    legacy_paths = [
        ROOT / ('libs/module/' + 'Open' + 'LMNBModuleSupport.php'),
        ROOT / ('LMNB Station/visualization/' + 'Open' + 'LMNBStationVisualization.php'),
        ROOT / ('LMNB Uebersicht/visualization/' + 'Open' + 'LMNBOverviewVisualization.php'),
    ]
    for path in legacy_paths:
        if path.exists():
            fail(f'Obsolete legacy path still exists: {path.relative_to(ROOT)}')


def validate_style_integration() -> None:
    """Validate the repository-level Symcon StylePHP integration."""
    validate_markers(ROOT / '.gitmodules', [
        '[submodule ".style"]',
        'path = .style',
        'url = https://github.com/symcon/StylePHP',
    ])
    validate_markers(ROOT / '.github/workflows/style.yml', [
        'name: Check Style',
        'uses: Burki24/Symcon_ModuleCI/style@v1.2.0',
    ])

    git_dir = ROOT / '.git'
    if not git_dir.exists():
        print('NOTICE: Git metadata is unavailable; .style gitlink validation is skipped for the archive.')
        return

    result = subprocess.run(
        ['git', '-C', str(ROOT), 'ls-files', '--stage', '--', '.style'],
        check=False,
        capture_output=True,
        text=True,
    )
    if result.returncode != 0:
        fail('Unable to validate the .style git submodule entry')

    entry = result.stdout.strip()
    if not entry.startswith('160000 '):
        fail(
            'The .style path must be committed as a Git submodule. '
            'Run: git submodule add https://github.com/symcon/StylePHP .style'
        )

    parts = entry.split()
    if len(parts) < 2 or parts[1] != STYLEPHP_COMMIT:
        fail(
            'The .style submodule must point to StylePHP commit '
            f'{STYLEPHP_COMMIT}; found {parts[1] if len(parts) > 1 else "unknown"}'
        )

def main() -> None:
    library = load_json(ROOT / 'library.json')
    library_id = library.get('id')
    if not isinstance(library_id, str) or GUID_PATTERN.fullmatch(library_id) is None:
        fail('library.json contains no valid id')

    for key, value in EXPECTED_LIBRARY.items():
        if library.get(key) != value:
            fail(f'library.json field {key!r} must be {value!r}')

    version = library.get('version')
    if not isinstance(version, str) or not version.startswith('3.'):
        fail('The fully renamed LMNB library must remain on major version 3')

    compatibility = library.get('compatibility')
    if not isinstance(compatibility, dict) or compatibility.get('version') != '9.0':
        fail('library.json must require Symcon 9.0')

    validate_no_legacy_name()
    validate_style_integration()

    for filename in ['module.php', 'module.json', 'form.json', 'locale.json']:
        if (ROOT / filename).exists():
            fail(f'Obsolete module file in library root: {filename}')

    obsolete_symcon_support = ROOT / 'libs/module/SymconModuleSupport.php'
    if obsolete_symcon_support.exists():
        fail('Obsolete libs/module/SymconModuleSupport.php is still present')

    validate_markers(ROOT / 'README.md', [
        '### Inhaltsverzeichnis',
        '### 1. Funktionsumfang',
        '### 2. Voraussetzungen',
        '### 3. Software-Installation',
        '### 4. Einrichten der Instanzen in Symcon',
        '### 5. Statusvariablen und Profile',
        '### 6. Visualisierung',
        '### 7. PHP-Befehlsreferenz',
        'LMNB%20API/README.md',
        'LMNB%20Konfigurator/README.md',
        'LMNB%20Station/README.md',
        'LMNB%20Uebersicht/README.md',
    ])
    validate_readme_sections(ROOT / 'README.md')

    for helper_readme in [ROOT / 'libs/export/README.md', ROOT / 'libs/module/README.md']:
        validate_readme_sections(helper_readme)

    visible_directories = {
        path.name for path in ROOT.iterdir()
        if path.is_dir() and not path.name.startswith('.')
    }
    unexpected = visible_directories - EXPECTED_MODULE_DIRECTORIES - ALLOWED_LIBRARY_DIRECTORIES
    if unexpected:
        fail('Unexpected visible library directories: ' + ', '.join(sorted(unexpected)))
    missing = EXPECTED_MODULE_DIRECTORIES - visible_directories
    if missing:
        fail('Missing module directories: ' + ', '.join(sorted(missing)))

    module_ids: dict[str, str] = {}
    for module_name in sorted(EXPECTED_MODULE_DIRECTORIES):
        validate_module_directory(ROOT / module_name, module_ids)

    obsolete_visualization_paths = [
        ROOT / 'libs/visualization',
        ROOT / 'LMNB Station/visualization/theme.js',
        ROOT / 'LMNB Station/visualization/history-tile.html',
        ROOT / 'LMNB Station/visualization/history-web-content.html',
    ]
    for obsolete_path in obsolete_visualization_paths:
        if obsolete_path.exists():
            fail(f'Obsolete visualization path is still present: {obsolete_path.relative_to(ROOT)}')

    for filename, markers in LIBRARY_HELPER_MARKERS.items():
        validate_markers(ROOT / filename, markers)

    obsolete_shared_workflow = ROOT / '.github/workflows/shared-ci.yml'
    if obsolete_shared_workflow.exists():
        fail('Obsolete pilot workflow is still present: .github/workflows/shared-ci.yml')

    repository_markers = {
        '.github/workflows/tests.yml': [
            'name: Tests',
            'tests:',
            'name: tests',
            'uses: actions/checkout@v6',
            'uses: Burki24/Symcon_ModuleCI/php-tests@v1.0.0',
        ],
        '.github/workflows/style.yml': [
            'name: Check Style',
            'style:',
            'name: style',
            'uses: actions/checkout@v6',
            'uses: Burki24/Symcon_ModuleCI/style@v1.2.0',
        ],
        '.github/workflows/update-library-metadata.yml': [
            'uses: actions/create-github-app-token@v3',
            'permission-contents: write',
            'uses: Burki24/Symcon_ModuleCI/php-tests@v1.0.0',
            '--base-version',
            'base_version=$(git show',
            'git config user.name "${APP_SLUG}[bot]"',
            'git push origin "HEAD:${GITHUB_REF_NAME}"',
        ],
        'tests/run.php': [
            'tests/helper_integrity.py',
            'tests/validate_structure.py',
            'tests/test_shared_module_helpers.py',
            'tests/test_report_renderer.php',
            'tests/test_report_aggregation.php',
            'tests/test_csv_export.php',
            'tests/test_parent_connection_helper.php',
            'tests/test_data_flow_helper.php',
            'tests/test_variable_helper.php',
            'tests/test_date_helper.php',
            'tests/test_visualization_asset_helper.php',
            'tests/test_http_response_helper.php',
            'tests/test_phpdoc.php',
            'tests/test_duplicate_methods.php',
            'tests/test_visualization_contract.py',
            'LMNB Station/visualization/history.js',
            'LMNB Station/visualization/station-info.js',
            'LMNB Uebersicht/visualization/app.js',
            'tests/test_overview_parent_lifecycle.py',
            'tests/test_update_library_metadata.py',
            'All LMNB tests passed.',
        ],
        '.github/scripts/update_library_metadata.py': ['"--base-version"', 'base_version = args.base_version'],
        'tests/test_visualization_contract.py': [
            'Shared visualization HTML contract regression test passed.',
            'window.SYMC_VISUALIZATION',
            'RenderVisualizationHTMLPage',
        ],
        'tests/test_report_renderer.php': ['ReportRendererFixture', 'lmnb-report-lqi-line', 'Report renderer regression test passed.'],
        'tests/test_report_aggregation.php': ['reportRequestParameters', 'buildReportPollutantRecords', 'Report aggregation regression test passed.'],
        'tests/test_csv_export.php': ['buildHistoryCsvExport', 'buildReportCsvExport', 'CSV export regression test passed.'],
        'tests/test_overview_parent_lifecycle.py': [
            'ApplyChanges must not access the parent interface directly.',
            'requestApi must verify parent readiness before delegating to the shared API client.',
            'Overview parent lifecycle regression test passed.',
        ],
        'tests/test_shared_module_helpers.py': [
            'Shared module helper regression test passed.',
            'reintroduced the centralized VisualizationAsset helper.',
        ],
        'tests/test_variable_helper.php': [
            'VariableHelperProbe',
            'VariableHelper regression test passed.',
        ],
        'tests/test_date_helper.php': [
            'DateHelperProbe',
            'DateHelper regression test passed.',
        ],
        'tests/test_visualization_asset_helper.php': [
            'VisualizationAssetHelperProbe',
            'VisualizationAssetHelper regression test passed.',
        ],
        'tests/test_http_response_helper.php': [
            'HttpResponseHelperProbe',
            'HttpResponseHelper regression test passed.',
        ],
        'tests/test_phpdoc.php': [
            'PHPDoc coverage regression test passed for %d named functions.',
            'PHPDoc benötigt Kurzbeschreibung und Erläuterung.',
        ],
        'tests/test_update_library_metadata.py': ["base_version='1.14'", "updated['version'] != '1.15'"],
    }
    for filename, markers in repository_markers.items():
        validate_markers(ROOT / filename, markers)

    forbidden_fallbacks = ["matchMedia('(prefers-color-scheme", '@media (prefers-color-scheme', '@media(prefers-color-scheme']
    for relative in [
        'LMNB Station/visualization/history.css',
        'LMNB Station/visualization/station-info.css',
        'LMNB Uebersicht/visualization/web-content.css',
    ]:
        content = (ROOT / relative).read_text(encoding='utf-8')
        for forbidden in forbidden_fallbacks:
            if forbidden in content:
                fail(f'{relative} must not derive the design from prefers-color-scheme')
        if '.sv-theme-' in content:
            fail(f'{relative} still depends on the removed local visualization theme classes')

    print(f'Validated library {library_id}: {len(module_ids)} unique modules and library helpers')


if __name__ == '__main__':
    main()
