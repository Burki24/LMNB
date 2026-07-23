#!/usr/bin/env python3
from __future__ import annotations

import json
import re
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
EXPECTED_MODULE_DIRECTORIES = {
    'LMNB Api',
    'LMNB Konfigurator',
    'LMNB Station',
    'LMNB Uebersicht',
}
ALLOWED_LIBRARY_DIRECTORIES = {'actions', 'docs', 'imgs', 'libs'}
FORBIDDEN_MODULE_CHILDREN = {
    '.github',
    '.tests',
    '.gitattributes',
    '.gitignore',
    'CHANGELOG.md',
    'LICENSE',
    'library.json',
}
GUID_PATTERN = re.compile(r'^\{[0-9A-Fa-f]{8}(?:-[0-9A-Fa-f]{4}){3}-[0-9A-Fa-f]{12}\}$')

REQUIRED_FEATURE_MARKERS = {
    'LMNB Station': {
        'module.php': [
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
        ],
        'README.md': [
            '`StationInfoHtml`',
            'Stationsinformationskarte',
            'Frei wählbarer Start- und Endzeitpunkt',
            'visualization/StationVisualization.php',
            'bedienbare Webinhalt-Variable',
        ],
        'visualization/StationVisualization.php': [
            'trait LMNBStationVisualization',
            "visualizationAsset('history.css')",
            "visualizationAsset('history.js')",
            "visualizationAsset('theme.js')",
            "visualizationAsset('station-info.css')",
            "visualizationAsset('history-web-content.html')",
            'private function refreshHistoryHtmlDocument(): void',
            "ReadPropertyInteger('VisualizationTheme')",
        ],
        'visualization/history-tile.html': ['{{THEME_SCRIPT}}', '{{HISTORY_CSS}}', '{{HISTORY_SCRIPT}}', '{{INITIAL_MESSAGE}}'],
        'visualization/history-web-content.html': ['{{THEME_SCRIPT}}', '{{HOOK_URL}}', '{{REQUEST_ERROR}}', '{{INITIAL_CONTENT}}'],
        'visualization/history.css': [
            '.lmnb-history',
            '.lmnb-history-scroll.lmnb-width-compact',
            '.lmnb-history-scroll.lmnb-height-compact',
            'minmax(min(100%, 420px), 1fr)',
            ':root.lmnb-theme-dark',
            ':root.lmnb-theme-auto.lmnb-theme-light',
            "var(--card-color, #ffffff)",
            "var(--content-color, #18212b)",
            "var(--accent-color, #1976d2)",
            '--page-background: #ffffff',
            '--page-background: #101317',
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
            'lmnbSynchronizeSymconTheme',
        ],
        'visualization/theme.js': [
            'function lmnbDetectSymconTheme()',
            'function lmnbThemeFromContentColor()',
            "getPropertyValue('--content-color')",
            "probe.style.color = 'var(--content-color)'",
            'const luminance = (299 *',
            "source: 'symcon-content-color'",
            'MutationObserver',
            "root.classList.toggle(DARK_CLASS",
            "root.classList.toggle(AUTO_CLASS",
            "source: 'safe-fallback'",
            'window.LMNB_THEME_MODE',
        ],
        'visualization/station-info.css': [
            '.lmnb-station-info',
            ':root.lmnb-theme-dark',
            ':root.lmnb-theme-auto.lmnb-theme-light',
            'var(--card-color,#fff)',
            'var(--content-color,#17212b)',
            'var(--accent-color,#1976d2)',
            '--lmnb-page-background:#fff',
            '--lmnb-page-background:#101317',
        ],
    },
    'LMNB Uebersicht': {
        'module.php': [
            'visualization/OverviewVisualization.php',
            "'ReportsEnabled'",
            "'DailyReportHtml'",
            "'MonthlyReportHtml'",
            'public function UpdateReports(): bool',
            'private function updateReportsIfDue(',
            'private function buildAirQualityReportSummary(',
            "'timespan' => 'custom'",
        ],
        'README.md': [
            '`DailyReportHtml`',
            '`MonthlyReportHtml`',
            'Tages- und Monatsberichte',
            'LMNBU_UpdateReports',
        ],
        'visualization/OverviewVisualization.php': [
            'trait LMNBOverviewVisualization',
            "visualizationAsset('web-content.css')",
            'private function buildAirQualityReportHtml(',
            'private function buildReportLqiChart(',
            'lmnb-report-lqi-line',
        ],
        'visualization/web-content.css': [
            '.lmnb-web',
            '.lmnb-report-metrics',
            '.lmnb-report-grid',
            '.lmnb-report-lqi-line',
        ],
    },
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


def validate_module_directory(directory: Path, module_ids: dict[str, str]) -> None:
    module_json = directory / 'module.json'
    module_php = directory / 'module.php'
    if not module_json.is_file():
        fail(f'Module directory {directory.name!r} has no module.json')
    if not module_php.is_file():
        fail(f'Module directory {directory.name!r} has no module.php')

    for child in directory.iterdir():
        if child.name in FORBIDDEN_MODULE_CHILDREN:
            fail(
                f'Module directory {directory.name!r} contains repository-root entry '
                f'{child.name!r}'
            )
        if child.is_dir() and child.name in EXPECTED_MODULE_DIRECTORIES:
            fail(
                f'Module directory {directory.name!r} contains nested module directory '
                f'{child.name!r}'
            )

    module = load_json(module_json)
    module_id = module.get('id')
    module_name = module.get('name')
    if not isinstance(module_id, str) or GUID_PATTERN.fullmatch(module_id) is None:
        fail(f'{directory.name}/module.json contains no valid id')
    if not isinstance(module_name, str) or not module_name.strip():
        fail(f'{directory.name}/module.json contains no valid name')
    if module_id in module_ids:
        fail(f'Duplicate module id {module_id}: {module_ids[module_id]} and {directory.name}')

    feature_files = REQUIRED_FEATURE_MARKERS.get(directory.name, {})
    for filename, markers in feature_files.items():
        feature_path = directory / filename
        if not feature_path.is_file():
            fail(f'Missing required feature file: {directory.name}/{filename}')
        feature_content = feature_path.read_text(encoding='utf-8')
        for marker in markers:
            if marker not in feature_content:
                fail(
                    f'{directory.name}/{filename} is missing required feature marker '
                    f'{marker!r}'
                )

    module_ids[module_id] = directory.name


def main() -> None:
    library = load_json(ROOT / 'library.json')
    library_id = library.get('id')
    if not isinstance(library_id, str) or GUID_PATTERN.fullmatch(library_id) is None:
        fail('library.json contains no valid id')

    for filename in ['module.php', 'module.json', 'form.json', 'locale.json']:
        if (ROOT / filename).exists():
            fail(f'Obsolete module file in library root: {filename}')

    visible_directories = {
        path.name
        for path in ROOT.iterdir()
        if path.is_dir() and not path.name.startswith('.')
    }
    unexpected_directories = visible_directories - EXPECTED_MODULE_DIRECTORIES - ALLOWED_LIBRARY_DIRECTORIES
    if unexpected_directories:
        fail(
            'Unexpected visible library directories: '
            + ', '.join(sorted(unexpected_directories))
        )

    missing_directories = EXPECTED_MODULE_DIRECTORIES - visible_directories
    if missing_directories:
        fail('Missing module directories: ' + ', '.join(sorted(missing_directories)))

    module_ids: dict[str, str] = {}
    for module_name in sorted(EXPECTED_MODULE_DIRECTORIES):
        validate_module_directory(ROOT / module_name, module_ids)

    if len(module_ids) != len(EXPECTED_MODULE_DIRECTORIES):
        fail(
            f'Expected {len(EXPECTED_MODULE_DIRECTORIES)} modules, '
            f'validated {len(module_ids)}'
        )

    repository_markers = {
        '.github/workflows/update-library-metadata.yml': [
            '--base-version',
            'base_version=$(git show',
            'node .tests/test_theme_detection.js',
            'php .tests/test_report_renderer.php',
            'php .tests/test_report_aggregation.php',
            'python3 .tests/test_update_library_metadata.py',
        ],
        '.github/scripts/update_library_metadata.py': [
            '"--base-version"',
            'base_version = args.base_version',
        ],
        '.tests/test_update_library_metadata.py': [
            "base_version='1.14'",
            "updated['version'] != '1.15'",
        ],
        '.tests/test_theme_detection.js': [
            "dataset.lmnbThemeSource, 'symcon-content-color'",
            "dataset.lmnbTheme, 'light'",
            "dataset.lmnbTheme, 'dark'",
            "dataset.lmnbThemeSource, 'safe-fallback'",
            "configuredTheme: 'dark'",
        ],
        '.tests/test_report_renderer.php': [
            'ReportRendererFixture',
            'lmnb-report-lqi-line',
            'Report renderer regression test passed.',
        ],
        '.tests/test_report_aggregation.php': [
            'reportRequestParameters',
            'buildReportPollutantRecords',
            'Report aggregation regression test passed.',
        ],
    }
    for filename, markers in repository_markers.items():
        path = ROOT / filename
        if not path.is_file():
            fail(f'Missing required repository file: {filename}')
        content = path.read_text(encoding='utf-8')
        for marker in markers:
            if marker not in content:
                fail(f'{filename} is missing required marker {marker!r}')
        forbidden_theme_fallbacks = ["matchMedia('(prefers-color-scheme", '@media (prefers-color-scheme', '@media(prefers-color-scheme']
        if filename in {'visualization/theme.js', 'visualization/history.css', 'visualization/station-info.css'}:
            for forbidden in forbidden_theme_fallbacks:
                if forbidden in content:
                    fail(f'{filename} must not derive the Symcon design from prefers-color-scheme')

    print(f'Validated library {library_id}: {len(module_ids)} unique modules')


if __name__ == '__main__':
    main()
