#!/usr/bin/env python3
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
SHARED_SYMCON = (ROOT / '.shared/module/SymconModuleSupport.php').read_text(encoding='utf-8')
SHARED_LMNB = (ROOT / '.shared/module/LMNBModuleSupport.php').read_text(encoding='utf-8')
STATION = (ROOT / 'LMNB Station/module.php').read_text(encoding='utf-8')
OVERVIEW = (ROOT / 'LMNB Uebersicht/module.php').read_text(encoding='utf-8')
CONFIGURATOR = (ROOT / 'LMNB Konfigurator/module.php').read_text(encoding='utf-8')

shared_symcon_markers = [
    'trait SymconModulePathSupport',
    'trait SymconParentSupport',
    'trait SymconValueSupport',
    'trait SymconDateSupport',
    'trait SymconFormSupport',
    'trait SymconPresentationSupport',
    'trait SymconVisualizationAssetSupport',
    'trait SymconVisualizationSupport',
    'trait SymconHttpSupport',
    'private function getParentID(): int',
    'private function hasParent(): bool',
    'private function loadFormTemplate(): array',
    'private function webContentPresentation(): array',
    'private function visualizationAsset(string $filename): string',
    'private function escapeHtml(string $value): string',
    'private function sendPlainTextResponse(int $statusCode, string $message): void',
]
for marker in shared_symcon_markers:
    if marker not in SHARED_SYMCON:
        raise SystemExit(f'Missing shared Symcon helper marker: {marker}')

shared_lmnb_markers = [
    'trait LMNBApiClientSupport',
    'trait LMNBConnectedApiClientSupport',
    'trait LMNBWarningSupport',
    'private function requestLmnbApi(',
    'private function isParentReadyForRequests(): bool',
    'private function postWarningNotification(',
    'private function readWarningStates(): array',
    'private function scheduleParentConnectionCheck(): void',
]
for marker in shared_lmnb_markers:
    if marker not in SHARED_LMNB:
        raise SystemExit(f'Missing shared LMNB helper marker: {marker}')

required_uses = {
    'LMNB Station/module.php': [
        'use LMNBConnectedApiClientSupport;',
        'use LMNBWarningSupport;',
        'use SymconFormSupport;',
        'use SymconPresentationSupport;',
        'use SymconVisualizationAssetSupport;',
        'use SymconHttpSupport;',
    ],
    'LMNB Uebersicht/module.php': [
        'use LMNBConnectedApiClientSupport;',
        'use LMNBWarningSupport;',
        'use SymconPresentationSupport;',
        'use SymconVisualizationAssetSupport;',
        'use SymconHttpSupport;',
    ],
    'LMNB Konfigurator/module.php': [
        'use LMNBApiClientSupport;',
        'use SymconFormSupport;',
        'use SymconDateSupport;',
    ],
}
for relative, markers in required_uses.items():
    source = (ROOT / relative).read_text(encoding='utf-8')
    for marker in markers:
        if marker not in source:
            raise SystemExit(f'{relative} is missing shared helper use: {marker}')

forbidden_local = {
    'LMNB Station/module.php': [
        'private function hasParent(',
        'private function getParentID(',
        'private function isParentReadyForRequests(',
        'private function readWarningStates(',
        'private function postWarningNotification(',
        'private function booleanPresentation(',
        'private function dateTimePresentation(',
        'private function escapeHtml(',
        'private function scheduleParentConnectionCheck(',
        'private function sendCsvError(',
        'private function scheduleInitialization(',
    ],
    'LMNB Uebersicht/module.php': [
        'private function hasParent(',
        'private function getParentID(',
        'private function isParentReadyForRequests(',
        'private function readWarningStates(',
        'private function postWarningNotification(',
        'private function booleanPresentation(',
        'private function dateTimePresentation(',
        'private function escapeHtml(',
        'private function sendReportCsvError(',
        'private function scheduleParentConnectionCheck(',
    ],
    'LMNB Konfigurator/module.php': [
        'public function ReceiveData(',
        'private function hasParent(',
        'private function getParentID(',
        'private function loadFormTemplate(',
        'private function formatDate(',
    ],
}
for relative, markers in forbidden_local.items():
    source = (ROOT / relative).read_text(encoding='utf-8')
    for marker in markers:
        if marker in source:
            raise SystemExit(f'{relative} reintroduced centralized helper method: {marker}')

# The identical module-local visualizationAsset implementations were moved to
# SymconVisualizationAssetSupport. They must not reappear in renderer traits.
for relative in [
    'LMNB Station/visualization/StationVisualization.php',
    'LMNB Uebersicht/visualization/OverviewVisualization.php',
]:
    source = (ROOT / relative).read_text(encoding='utf-8')
    if 'private function visualizationAsset(' in source:
        raise SystemExit(f'{relative} reintroduced the centralized visualizationAsset helper.')

print('Shared module helper regression test passed.')
