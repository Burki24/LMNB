#!/usr/bin/env python3
from hashlib import sha256
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
SHARED_SYMCON = (ROOT / 'libs/module/SymconModuleSupport.php').read_text(encoding='utf-8')
SHARED_LMNB = (ROOT / 'libs/module/LMNBModuleSupport.php').read_text(encoding='utf-8')
CONFIGURATION_FORM_HELPER_PATH = ROOT / 'libs/helper/ConfigurationFormHelper.php'
CONFIGURATION_FORM_HELPER = CONFIGURATION_FORM_HELPER_PATH.read_text(encoding='utf-8')
VARIABLE_PRESENTATION_HELPER_PATH = ROOT / 'libs/helper/VariablePresentationHelper.php'
VARIABLE_PRESENTATION_HELPER = VARIABLE_PRESENTATION_HELPER_PATH.read_text(encoding='utf-8')
STATION = (ROOT / 'LMNB Station/module.php').read_text(encoding='utf-8')
OVERVIEW = (ROOT / 'LMNB Uebersicht/module.php').read_text(encoding='utf-8')
CONFIGURATOR = (ROOT / 'LMNB Konfigurator/module.php').read_text(encoding='utf-8')

shared_symcon_markers = [
    'trait SymconModulePathSupport',
    'trait SymconParentSupport',
    'trait SymconValueSupport',
    'trait SymconDateSupport',
    'trait SymconVisualizationAssetSupport',
    'trait SymconVisualizationSupport',
    'trait SymconHttpSupport',
    'private function getParentID(): int',
    'private function hasParent(): bool',
    'private function visualizationAsset(string $filename): string',
    'private function escapeHtml(string $value): string',
    'private function sendPlainTextResponse(int $statusCode, string $message): void',
]
for marker in shared_symcon_markers:
    if marker not in SHARED_SYMCON:
        raise SystemExit(f'Missing shared Symcon helper marker: {marker}')

if 'trait SymconFormSupport' in SHARED_SYMCON:
    raise SystemExit('Legacy SymconFormSupport is still present in SymconModuleSupport.php')

for marker in [
    'trait SymconPresentationSupport',
    "require_once __DIR__ . '/../helper/VariablePresentationHelper.php';",
]:
    if marker in SHARED_SYMCON:
        raise SystemExit(f'Legacy presentation adapter is still present in SymconModuleSupport.php: {marker}')

configuration_form_helper_markers = [
    '@version 1.0.0',
    'trait ConfigurationFormHelper',
    'protected function LoadConfigurationForm(): array',
    'protected function EncodeConfigurationForm(array $form): string',
]
for marker in configuration_form_helper_markers:
    if marker not in CONFIGURATION_FORM_HELPER:
        raise SystemExit(f'Missing ConfigurationFormHelper marker: {marker}')

expected_helper_sha256 = 'fa87dd4c67f43a3838fe87110387e4c1a1b98685c13403eeb52c189246045678'
if sha256(CONFIGURATION_FORM_HELPER_PATH.read_bytes()).hexdigest() != expected_helper_sha256:
    raise SystemExit('Vendored ConfigurationFormHelper does not match upstream v1.0.0.')

variable_presentation_helper_markers = [
    '@version 1.0.0',
    'trait VariablePresentationHelper',
    'protected function BooleanPresentation(',
    'protected function TextPresentation(',
    'protected function WebContentPresentation(',
    'protected function DateTimePresentation(',
]
for marker in variable_presentation_helper_markers:
    if marker not in VARIABLE_PRESENTATION_HELPER:
        raise SystemExit(f'Missing VariablePresentationHelper marker: {marker}')

expected_variable_presentation_helper_sha256 = 'ba647c0abad739571be6fac1ab634eb1440ed1e62329b7fea3c0546c0f3c1759'
if sha256(VARIABLE_PRESENTATION_HELPER_PATH.read_bytes()).hexdigest() != expected_variable_presentation_helper_sha256:
    raise SystemExit('Vendored VariablePresentationHelper does not match upstream v1.0.0.')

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
        'use ConfigurationFormHelper;',
        'use VariablePresentationHelper;',
        'use SymconVisualizationAssetSupport;',
        'use SymconHttpSupport;',
    ],
    'LMNB Uebersicht/module.php': [
        'use LMNBConnectedApiClientSupport;',
        'use LMNBWarningSupport;',
        'use VariablePresentationHelper;',
        'use SymconVisualizationAssetSupport;',
        'use SymconHttpSupport;',
    ],
    'LMNB Konfigurator/module.php': [
        'use LMNBApiClientSupport;',
        'use ConfigurationFormHelper;',
        'use SymconDateSupport;',
    ],
}
for relative, markers in required_uses.items():
    source = (ROOT / relative).read_text(encoding='utf-8')
    for marker in markers:
        if marker not in source:
            raise SystemExit(f'{relative} is missing shared helper use: {marker}')

for relative in ['LMNB Station/module.php', 'LMNB Konfigurator/module.php']:
    source = (ROOT / relative).read_text(encoding='utf-8')
    for marker in [
        'use Burki24\\SymconModuleHelper\\ConfigurationFormHelper;',
        "require_once __DIR__ . '/../libs/helper/ConfigurationFormHelper.php';",
        '$this->LoadConfigurationForm()',
        '$this->EncodeConfigurationForm(',
    ]:
        if marker not in source:
            raise SystemExit(f'{relative} is missing ConfigurationFormHelper integration: {marker}')

for relative in ['LMNB Station/module.php', 'LMNB Uebersicht/module.php']:
    source = (ROOT / relative).read_text(encoding='utf-8')
    for marker in [
        'use Burki24\\SymconModuleHelper\\VariablePresentationHelper;',
        "require_once __DIR__ . '/../libs/helper/VariablePresentationHelper.php';",
        'use VariablePresentationHelper;',
    ]:
        if marker not in source:
            raise SystemExit(f'{relative} is missing VariablePresentationHelper integration: {marker}')
    if 'use SymconPresentationSupport;' in source:
        raise SystemExit(f'{relative} still uses the legacy SymconPresentationSupport adapter.')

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
        'loadFormTemplate(',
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
        'loadFormTemplate(',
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
