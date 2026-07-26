#!/usr/bin/env python3
from __future__ import annotations

import json
import re
import subprocess
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
EXPECTED_MODULE_DIRECTORIES = {
    'LMNB Api',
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
            "../libs/helper/VariableHelper.php",
            "../libs/helper/DateHelper.php",
            "../libs/helper/VariablePresentationHelper.php",
            "../libs/helper/VisualizationAssetHelper.php",
            "../libs/helper/HttpResponseHelper.php",
            "../libs/visualization/SymconVisualization.php",
            "../libs/export/SymconCsvExport.php",
            "../libs/module/LMNBModuleSupport.php",
            'use LMNBConnectedApiClientSupport;',
            'use LMNBWarningSupport;',
            'use LMNBValueSupport;',
            'use VariableHelper;',
            'use DateHelper;',
            'use VariablePresentationHelper;',
            'use VisualizationAssetHelper;',
            'use HttpResponseHelper;',
            "'StationInfoHtml'",
            "'VisualizationTheme'",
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
        'README.md': [
            '### 1. Funktionsumfang',
            '### 4. Einrichten der Instanzen in Symcon',
            '### 5. Statusvariablen und Profile',
            '### 6. Visualisierung',
            'Stationsinformationskarte',
            'Historische Messwertverläufe',
            'CSV',
            '### 7. PHP-Befehlsreferenz',
        ],
        'visualization/StationVisualization.php': [
            'trait LMNBStationVisualization',
            'SymconVisualizationHelper::script(',
            'SymconVisualizationHelper::stylesheet()',
            'SymconVisualizationHelper::document(',
            'SymconVisualizationHelper::themeFromInteger(',
            'SymconVisualizationHelper::escapeHtml(',
            'SymconVisualizationHelper::escapeHtml(',
            "visualizationAsset('history.css')",
            "visualizationAsset('history.js')",
            "visualizationAsset('station-info.css')",
            "visualizationAsset('history-web-content.html')",
            'private function refreshHistoryHtmlDocument(): void',
        ],
        'visualization/history-tile.html': [
            '{{THEME_SCRIPT}}', '{{HISTORY_CSS}}', '{{HISTORY_SCRIPT}}', '{{INITIAL_MESSAGE}}', '{{CSV_URL}}'
        ],
        'visualization/history-web-content.html': [
            '{{THEME_SCRIPT}}', '{{HOOK_URL}}', '{{CSV_URL}}', '{{REQUEST_ERROR}}', '{{INITIAL_CONTENT}}'
        ],
        'visualization/history.css': [
            '.lmnb-history',
            '.lmnb-history-scroll.lmnb-width-compact',
            '.lmnb-history-scroll.lmnb-height-compact',
            'minmax(min(100%, 420px), 1fr)',
            'var(--sv-page-background)',
            'var(--sv-text)',
            'var(--sv-accent)',
            ':root.sv-theme-dark',
        ],
        'visualization/history.js': [
            'function handleMessage',
            'function lmnbUpdateHistoryResponsiveState(container)',
            "typeof ResizeObserver === 'function'",
            "container.classList.toggle('lmnb-width-compact'",
            'lmnbDispatchHistoryAction',
            'function lmnbResolveHistoryHookUrl(path)',
            'document.referrer',
            'lmnbResolveHistoryHookUrl(window.LMNB_HISTORY_WEBHOOK)',
            "'Content-Type': 'text/plain;charset=UTF-8'",
            "credentials: 'omit'",
            'window.SymconVisualization.refresh',
            'function lmnbDownloadHistoryCsv()',
            'window.LMNB_HISTORY_CSV_WEBHOOK',
        ],
        'visualization/station-info.css': [
            '.lmnb-station-info',
            'var(--sv-page-background)',
            'var(--sv-text)',
            'var(--sv-accent)',
            'var(--sv-success)',
        ],
    },
    'LMNB Uebersicht': {
        'module.php': [
            "../libs/helper/VariablePresentationHelper.php",
            "../libs/helper/VisualizationAssetHelper.php",
            "../libs/helper/HttpResponseHelper.php",
            "../libs/visualization/SymconVisualization.php",
            "../libs/export/SymconCsvExport.php",
            "../libs/module/LMNBModuleSupport.php",
            'use LMNBConnectedApiClientSupport;',
            'use LMNBWarningSupport;',
            'use LMNBValueSupport;',
            'use VariablePresentationHelper;',
            'use VisualizationAssetHelper;',
            'use HttpResponseHelper;',
            'visualization/OverviewVisualization.php',
            "'VisualizationTheme'",
            "'ReportsEnabled'",
            "'DailyReportHtml'",
            "'MonthlyReportHtml'",
            'public function UpdateReports(): bool',
            'private function updateReportsIfDue(',
            'private function buildAirQualityReportSummary(',
            "'timespan' => 'custom'",
            '$this->RegisterMessage(0, IPS_KERNELSTARTED);',
            '$this->RegisterMessage($this->InstanceID, IM_CONNECT);',
            "throw new RuntimeException('The LMNB API parent interface is not ready.');",
            'SymconVisualizationHelper::VERSION',
            '$this->RegisterHook($this->reportHookAddress())',
            'private function buildReportCsvExport(',
            "'DailyReportData'",
            "'MonthlyReportData'",
        ],
        'form.json': [
            'VisualizationSettings',
            'VisualizationTheme',
            'Automatic (Symcon)',
        ],
        'README.md': [
            '### 1. Funktionsumfang',
            '### 4. Einrichten der Instanzen in Symcon',
            '### 5. Statusvariablen und Profile',
            '### 6. Visualisierung',
            'Tagesbericht',
            'Monatsbericht',
            'CSV',
            '### 7. PHP-Befehlsreferenz',
        ],
        'visualization/OverviewVisualization.php': [
            'trait LMNBOverviewVisualization',
            'SymconVisualizationHelper::assets(',
            'SymconVisualizationHelper::themeFromInteger(',
            "visualizationAsset('web-content.css')",
            'private function buildAirQualityReportHtml(',
            'private function buildReportLqiChart(',
            'lmnb-report-lqi-line',
            'Download CSV',
            'reportCsvHookUrl',
        ],
        'visualization/web-content.css': [
            '.lmnb-web',
            'var(--sv-page-background)',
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
        'DateHelper',
        'HttpResponseHelper',
        '### 7. PHP-Befehlsreferenz',
    ],
    'libs/helper/ConfigurationFormHelper.php': [
        '@version 1.0.0',
        'trait ConfigurationFormHelper',
        'protected function LoadConfigurationForm(): array',
        'protected function EncodeConfigurationForm(array $form): string',
    ],
    'libs/helper/VariablePresentationHelper.php': [
        '@version 1.0.0',
        'trait VariablePresentationHelper',
        'protected function BooleanPresentation(',
        'protected function TextPresentation(',
        'protected function WebContentPresentation(',
        'protected function DateTimePresentation(',
    ],
    'libs/helper/ParentConnectionHelper.php': [
        '@version 1.0.0',
        'trait ParentConnectionHelper',
        'protected function GetParentID(): int',
        'protected function HasParent(): bool',
    ],
    'libs/helper/VariableHelper.php': [
        '@version 1.1.0',
        'trait VariableHelper',
        'protected function GetVariableIDByIdent(string $ident, ?int $parentID = null): int',
        'protected function VariableExists(string $ident, ?int $parentID = null): bool',
        'IPS_VariableExists($variableID)',
    ],
    'libs/helper/DateHelper.php': [
        '@version 1.0.0',
        'trait DateHelper',
        "protected function FormatDate(mixed $value, string $format = 'd.m.Y'): string",
        'new \\DateTimeImmutable($value)',
    ],
    'libs/helper/VisualizationAssetHelper.php': [
        '@version 1.0.0',
        'trait VisualizationAssetHelper',
        'protected function VisualizationAsset(string $filename): string',
        'private function ResolveVisualizationAssetPath(string $filename): string',
    ],
    'libs/helper/HttpResponseHelper.php': [
        '@version 1.1.0',
        'trait HttpResponseHelper',
        'protected function SendPlainTextResponse(int $statusCode, string $message): void',
        'protected function SendHtmlTextResponse(int $statusCode, string $message): void',
        'private function SendResponse(int $statusCode, string $contentType, string $body): void',
        "htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')",
        "header('Content-Type: ' . $contentType . '; charset=utf-8');",
        "header('Cache-Control: no-store, max-age=0');",
        "header('X-Content-Type-Options: nosniff');",
    ],
    'libs/helper/README.md': [
        'Burki24/Symcon_ModuleHelper',
        'ConfigurationFormHelper.php',
        'fa87dd4c67f43a3838fe87110387e4c1a1b98685c13403eeb52c189246045678',
        'VariablePresentationHelper.php',
        'ba647c0abad739571be6fac1ab634eb1440ed1e62329b7fea3c0546c0f3c1759',
        'ParentConnectionHelper.php',
        'd4f01dee721aa32e64410979ca15b2795a0fcc59c0232c0ad69e4702d9ff573c',
        'VariableHelper.php',
        'd1c1bb4d170ebe3d0b2976590c027f341cc3f11ecd5e43e02a0abe17340484f4',
        'DateHelper.php',
        'feee6f0260ac33bb87027ecb461e23007edfdc22aeff9c44369ca03e76f80fae',
        'VisualizationAssetHelper.php',
        '1693b2399bcf95d270a6d9a01df6534caad906497bd4ba9489916a951abaffcc',
        'HttpResponseHelper.php',
        'be4fae4c23f757ab462237d8e74d2a9dca1b504937ed4d4b51c7ff76004cf1cd',
    ],
    'libs/visualization/SymconVisualization.php': [
        'final class SymconVisualizationHelper',
        "public const VERSION = '1.1.0';",
        'public static function themeFromInteger(',
        'public static function assets(',
        'public static function document(',
        'public static function escapeHtml(',
    ],
    'libs/visualization/symcon-visualization.js': [
        "const API_NAME = 'SymconVisualization'",
        "getPropertyValue('--content-color')",
        "probe.style.color = 'var(--content-color)'",
        'const luminance = (299 *',
        "source: 'symcon-content-color'",
        "source: 'safe-fallback'",
        "root.classList.toggle(DARK_CLASS",
        'window.SYMC_VISUALIZATION_CONFIG',
    ],
    'libs/visualization/symcon-visualization.css': [
        '--sv-page-background',
        '--sv-surface',
        '--sv-text',
        '--sv-accent',
        ':root.sv-theme-dark',
        ':root.sv-theme-auto.sv-theme-light',
        '--sv-page-background: #ffffff',
        '--sv-page-background: #101317',
        '.sv-card',
        '.sv-button',
    ],
    'libs/visualization/README.md': [
        '### 1. Funktionsumfang',
        'libs/visualization',
        'SymconVisualizationHelper::assets',
        '--sv-page-background',
        '### 6. Visualisierung',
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

    validate_markers(directory / 'README.md', MODULE_README_REQUIRED_MARKERS)
    validate_readme_sections(directory / 'README.md')

    for filename, markers in REQUIRED_FEATURE_MARKERS.get(directory.name, {}).items():
        validate_markers(directory / filename, markers)

    module_ids[module_id] = directory.name



def validate_style_integration() -> None:
    """Validate the repository-level Symcon StylePHP integration."""
    validate_markers(ROOT / '.gitmodules', [
        '[submodule ".style"]',
        'path = .style',
        'url = https://github.com/symcon/StylePHP',
    ])
    validate_markers(ROOT / '.github/workflows/style.yml', [
        'name: Check Style',
        'uses: symcon/action-style@v3',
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

    compatibility = library.get('compatibility')
    if not isinstance(compatibility, dict) or compatibility.get('version') != '9.0':
        fail('library.json must require Symcon 9.0')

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
        'LMNB%20Api/README.md',
        'LMNB%20Konfigurator/README.md',
        'LMNB%20Station/README.md',
        'LMNB%20Uebersicht/README.md',
    ])
    validate_readme_sections(ROOT / 'README.md')

    for helper_readme in [ROOT / 'libs/visualization/README.md', ROOT / 'libs/export/README.md', ROOT / 'libs/module/README.md']:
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

    legacy_theme = ROOT / 'LMNB Station/visualization/theme.js'
    active_station_visualization_files = [
        ROOT / 'LMNB Station/module.php',
        ROOT / 'LMNB Station/visualization/StationVisualization.php',
        ROOT / 'LMNB Station/visualization/history-tile.html',
        ROOT / 'LMNB Station/visualization/history-web-content.html',
        ROOT / 'LMNB Station/visualization/history.js',
    ]
    for active_file in active_station_visualization_files:
        if 'theme.js' in active_file.read_text(encoding='utf-8'):
            fail(
                f'{active_file.relative_to(ROOT)} still references the obsolete module-specific theme.js'
            )
    if legacy_theme.exists():
        print(
            'NOTICE: Unreferenced legacy LMNB Station/visualization/theme.js is present. '
            'It can be deleted, but does not invalidate an archive-based update.'
        )

    for filename, markers in LIBRARY_HELPER_MARKERS.items():
        validate_markers(ROOT / filename, markers)

    repository_markers = {
        '.github/workflows/style.yml': [
            'name: Check Style',
            'uses: actions/checkout@v6',
            'uses: symcon/action-style@v3',
        ],
        '.github/workflows/update-library-metadata.yml': [
            '--base-version',
            'base_version=$(git show',
            'uses: shivammathur/setup-php@v2',
            'php-version: "8.5"',
            'php tests/test_visualization_helper.php',
            'node tests/test_theme_detection.js',
            'php tests/test_report_renderer.php',
            'php tests/test_report_aggregation.php',
            'php tests/test_csv_export.php',
            'python3 tests/test_overview_parent_lifecycle.py',
            'python3 tests/test_shared_module_helpers.py',
            'php tests/test_variable_helper.php',
            'php tests/test_date_helper.php',
            'php tests/test_visualization_asset_helper.php',
            'php tests/test_http_response_helper.php',
            'php tests/test_phpdoc.php',
        'php tests/test_duplicate_methods.php',
            'python3 tests/test_update_library_metadata.py',
        ],
        '.github/scripts/update_library_metadata.py': ['"--base-version"', 'base_version = args.base_version'],
        'tests/test_visualization_helper.php': [
            'SymconVisualizationHelper::assets',
            'Shared visualization helper regression test passed.',
        ],
        'tests/test_theme_detection.js': [
            "dataset.symconThemeSource, 'symcon-content-color'",
            "dataset.symconTheme, 'light'",
            "dataset.symconTheme, 'dark'",
            "dataset.symconThemeSource, 'safe-fallback'",
            "configuredTheme: 'dark'",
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
            'reintroduced the centralized visualizationAsset helper.',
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
        'libs/visualization/symcon-visualization.js',
        'libs/visualization/symcon-visualization.css',
        'LMNB Station/visualization/history.css',
        'LMNB Station/visualization/station-info.css',
        'LMNB Uebersicht/visualization/web-content.css',
    ]:
        content = (ROOT / relative).read_text(encoding='utf-8')
        for forbidden in forbidden_fallbacks:
            if forbidden in content:
                fail(f'{relative} must not derive the Symcon design from prefers-color-scheme')

    visualization_css = (ROOT / 'libs/visualization/symcon-visualization.css').read_text(encoding='utf-8')
    if '--sv-page-background: var(--card-color' in visualization_css:
        fail('The shared helper must not derive the document background from an inconsistent --card-color')

    print(f'Validated library {library_id}: {len(module_ids)} unique modules and library helpers')


if __name__ == '__main__':
    main()
