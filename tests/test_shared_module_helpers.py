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
PARENT_CONNECTION_HELPER_PATH = ROOT / 'libs/helper/ParentConnectionHelper.php'
PARENT_CONNECTION_HELPER = PARENT_CONNECTION_HELPER_PATH.read_text(encoding='utf-8')
VARIABLE_HELPER_PATH = ROOT / 'libs/helper/VariableHelper.php'
VARIABLE_HELPER = VARIABLE_HELPER_PATH.read_text(encoding='utf-8')
DATE_HELPER_PATH = ROOT / 'libs/helper/DateHelper.php'
DATE_HELPER = DATE_HELPER_PATH.read_text(encoding='utf-8')
VISUALIZATION_ASSET_HELPER_PATH = ROOT / 'libs/helper/VisualizationAssetHelper.php'
VISUALIZATION_ASSET_HELPER = VISUALIZATION_ASSET_HELPER_PATH.read_text(encoding='utf-8')
HTTP_RESPONSE_HELPER_PATH = ROOT / 'libs/helper/HttpResponseHelper.php'
HTTP_RESPONSE_HELPER = HTTP_RESPONSE_HELPER_PATH.read_text(encoding='utf-8')
STATION = (ROOT / 'LMNB Station/module.php').read_text(encoding='utf-8')
OVERVIEW = (ROOT / 'LMNB Uebersicht/module.php').read_text(encoding='utf-8')
CONFIGURATOR = (ROOT / 'LMNB Konfigurator/module.php').read_text(encoding='utf-8')

shared_symcon_markers = [
    'trait SymconValueSupport',
    'trait SymconVisualizationSupport',
    'private function escapeHtml(string $value): string',
]
for marker in shared_symcon_markers:
    if marker not in SHARED_SYMCON:
        raise SystemExit(f'Missing shared Symcon helper marker: {marker}')

if 'trait SymconFormSupport' in SHARED_SYMCON:
    raise SystemExit('Legacy SymconFormSupport is still present in SymconModuleSupport.php')

for marker in [
    'private function variableExists(string $ident): bool',
    '@IPS_GetObjectIDByIdent($ident, $this->InstanceID)',
]:
    if marker in SHARED_SYMCON:
        raise SystemExit(f'Legacy variable helper is still present in SymconModuleSupport.php: {marker}')

for marker in [
    'trait SymconDateSupport',
    'private function formatDate(mixed $value): string',
]:
    if marker in SHARED_SYMCON:
        raise SystemExit(f'Legacy date support is still present in SymconModuleSupport.php: {marker}')

for marker in [
    'trait SymconParentSupport',
    'private function getParentID(): int',
    'private function hasParent(): bool',
]:
    if marker in SHARED_SYMCON:
        raise SystemExit(f'Legacy parent helper is still present in SymconModuleSupport.php: {marker}')

for marker in [
    'trait SymconPresentationSupport',
    "require_once __DIR__ . '/../helper/VariablePresentationHelper.php';",
]:
    if marker in SHARED_SYMCON:
        raise SystemExit(f'Legacy presentation adapter is still present in SymconModuleSupport.php: {marker}')

for marker in [
    'trait SymconModulePathSupport',
    'trait SymconVisualizationAssetSupport',
    'private function visualizationAsset(string $filename): string',
]:
    if marker in SHARED_SYMCON:
        raise SystemExit(f'Legacy visualization asset support is still present in SymconModuleSupport.php: {marker}')

for marker in [
    'trait SymconHttpSupport',
    'private function sendPlainTextResponse(int $statusCode, string $message): void',
]:
    if marker in SHARED_SYMCON:
        raise SystemExit(f'Legacy HTTP response support is still present in SymconModuleSupport.php: {marker}')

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

parent_connection_helper_markers = [
    '@version 1.0.0',
    'trait ParentConnectionHelper',
    'protected function GetParentID(): int',
    'protected function HasParent(): bool',
    "IPS_GetInstance($this->InstanceID)",
    'IPS_InstanceExists($parentID)',
]
for marker in parent_connection_helper_markers:
    if marker not in PARENT_CONNECTION_HELPER:
        raise SystemExit(f'Missing ParentConnectionHelper marker: {marker}')

expected_parent_connection_helper_sha256 = 'd4f01dee721aa32e64410979ca15b2795a0fcc59c0232c0ad69e4702d9ff573c'
if sha256(PARENT_CONNECTION_HELPER_PATH.read_bytes()).hexdigest() != expected_parent_connection_helper_sha256:
    raise SystemExit('Vendored ParentConnectionHelper does not match upstream v1.0.0.')

variable_helper_markers = [
    '@version 1.1.0',
    'trait VariableHelper',
    'protected function GetVariableIDByIdent(string $ident, ?int $parentID = null): int',
    'protected function VariableExists(string $ident, ?int $parentID = null): bool',
    '$resolvedParentID = $parentID ?? $this->InstanceID;',
    '@IPS_GetObjectIDByIdent($ident, $resolvedParentID)',
    'IPS_VariableExists($variableID)',
]
for marker in variable_helper_markers:
    if marker not in VARIABLE_HELPER:
        raise SystemExit(f'Missing VariableHelper marker: {marker}')

expected_variable_helper_sha256 = 'd1c1bb4d170ebe3d0b2976590c027f341cc3f11ecd5e43e02a0abe17340484f4'
if sha256(VARIABLE_HELPER_PATH.read_bytes()).hexdigest() != expected_variable_helper_sha256:
    raise SystemExit('Vendored VariableHelper does not match upstream v1.1.0.')

date_helper_markers = [
    '@version 1.0.0',
    'trait DateHelper',
    "protected function FormatDate(mixed $value, string $format = 'd.m.Y'): string",
    'new \\DateTimeImmutable($value)',
]
for marker in date_helper_markers:
    if marker not in DATE_HELPER:
        raise SystemExit(f'Missing DateHelper marker: {marker}')

expected_date_helper_sha256 = 'feee6f0260ac33bb87027ecb461e23007edfdc22aeff9c44369ca03e76f80fae'
if sha256(DATE_HELPER_PATH.read_bytes()).hexdigest() != expected_date_helper_sha256:
    raise SystemExit('Vendored DateHelper does not match upstream v1.0.0.')

visualization_asset_helper_markers = [
    '@version 1.0.0',
    'trait VisualizationAssetHelper',
    'protected function VisualizationAsset(string $filename): string',
    'private function ResolveVisualizationAssetPath(string $filename): string',
]
for marker in visualization_asset_helper_markers:
    if marker not in VISUALIZATION_ASSET_HELPER:
        raise SystemExit(f'Missing VisualizationAssetHelper marker: {marker}')

expected_visualization_asset_helper_sha256 = '1693b2399bcf95d270a6d9a01df6534caad906497bd4ba9489916a951abaffcc'
if sha256(VISUALIZATION_ASSET_HELPER_PATH.read_bytes()).hexdigest() != expected_visualization_asset_helper_sha256:
    raise SystemExit('Vendored VisualizationAssetHelper does not match upstream v1.0.0.')

http_response_helper_markers = [
    '@version 1.1.0',
    'trait HttpResponseHelper',
    'protected function SendPlainTextResponse(int $statusCode, string $message): void',
    'protected function SendHtmlTextResponse(int $statusCode, string $message): void',
    'private function SendResponse(int $statusCode, string $contentType, string $body): void',
    "htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')",
    "header('Content-Type: ' . $contentType . '; charset=utf-8');",
    "header('Cache-Control: no-store, max-age=0');",
    "header('X-Content-Type-Options: nosniff');",
]
for marker in http_response_helper_markers:
    if marker not in HTTP_RESPONSE_HELPER:
        raise SystemExit(f'Missing HttpResponseHelper marker: {marker}')

expected_http_response_helper_sha256 = 'be4fae4c23f757ab462237d8e74d2a9dca1b504937ed4d4b51c7ff76004cf1cd'
if sha256(HTTP_RESPONSE_HELPER_PATH.read_bytes()).hexdigest() != expected_http_response_helper_sha256:
    raise SystemExit('Vendored HttpResponseHelper does not match upstream v1.1.0.')

for marker in [
    'use Burki24\\SymconModuleHelper\\ParentConnectionHelper;',
    "require_once __DIR__ . '/../helper/ParentConnectionHelper.php';",
    'use ParentConnectionHelper;',
]:
    if marker not in SHARED_LMNB:
        raise SystemExit(f'LMNBModuleSupport.php is missing ParentConnectionHelper integration: {marker}')

for marker in [
    'use Burki24\\SymconModuleHelper\\VariableHelper;',
    "require_once __DIR__ . '/../helper/VariableHelper.php';",
    'use VariableHelper;',
    '$this->VariableExists(',
]:
    if marker not in SHARED_LMNB:
        raise SystemExit(f'LMNBModuleSupport.php is missing VariableHelper integration: {marker}')

if "require_once __DIR__ . '/SymconModuleSupport.php';" in SHARED_LMNB:
    raise SystemExit('LMNBModuleSupport.php still depends on SymconModuleSupport.php for parent handling.')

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
        'use VariableHelper;',
        'use DateHelper;',
        'use ConfigurationFormHelper;',
        'use VariablePresentationHelper;',
        'use VisualizationAssetHelper;',
        'use HttpResponseHelper;',
    ],
    'LMNB Uebersicht/module.php': [
        'use LMNBConnectedApiClientSupport;',
        'use LMNBWarningSupport;',
        'use VariablePresentationHelper;',
        'use VisualizationAssetHelper;',
        'use HttpResponseHelper;',
    ],
    'LMNB Konfigurator/module.php': [
        'use LMNBApiClientSupport;',
        'use ConfigurationFormHelper;',
        'use DateHelper;',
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

for relative in ['LMNB Station/module.php', 'LMNB Konfigurator/module.php']:
    source = (ROOT / relative).read_text(encoding='utf-8')
    for marker in [
        'use Burki24\\SymconModuleHelper\\DateHelper;',
        "require_once __DIR__ . '/../libs/helper/DateHelper.php';",
        'use DateHelper;',
        '$this->FormatDate(',
    ]:
        if marker not in source:
            raise SystemExit(f'{relative} is missing DateHelper integration: {marker}')
    if 'use SymconDateSupport;' in source:
        raise SystemExit(f'{relative} still uses the legacy SymconDateSupport trait.')
    if '$this->formatDate(' in source:
        raise SystemExit(f'{relative} still uses the legacy date helper spelling.')

source = STATION
for marker in [
    'use Burki24\\SymconModuleHelper\\VariableHelper;',
    "require_once __DIR__ . '/../libs/helper/VariableHelper.php';",
    'use VariableHelper;',
    '$this->VariableExists(',
    '$this->GetVariableIDByIdent(',
]:
    if marker not in source:
        raise SystemExit(f'LMNB Station/module.php is missing VariableHelper integration: {marker}')

for marker in [
    '$this->variableExists(',
    '@IPS_GetObjectIDByIdent(',
]:
    if marker in source:
        raise SystemExit(f'LMNB Station/module.php still uses legacy variable lookup: {marker}')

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

for relative in ['LMNB Station/module.php', 'LMNB Uebersicht/module.php']:
    source = (ROOT / relative).read_text(encoding='utf-8')
    for marker in [
        'use Burki24\\SymconModuleHelper\\VisualizationAssetHelper;',
        "require_once __DIR__ . '/../libs/helper/VisualizationAssetHelper.php';",
        'use VisualizationAssetHelper;',
    ]:
        if marker not in source:
            raise SystemExit(f'{relative} is missing VisualizationAssetHelper integration: {marker}')
    if 'use SymconVisualizationAssetSupport;' in source:
        raise SystemExit(f'{relative} still uses the legacy SymconVisualizationAssetSupport adapter.')

for relative in ['LMNB Station/module.php', 'LMNB Uebersicht/module.php']:
    source = (ROOT / relative).read_text(encoding='utf-8')
    for marker in [
        'use Burki24\\SymconModuleHelper\\HttpResponseHelper;',
        "require_once __DIR__ . '/../libs/helper/HttpResponseHelper.php';",
        'use HttpResponseHelper;',
        '$this->SendPlainTextResponse(',
    ]:
        if marker not in source:
            raise SystemExit(f'{relative} is missing HttpResponseHelper integration: {marker}')
    if 'use SymconHttpSupport;' in source:
        raise SystemExit(f'{relative} still uses the legacy SymconHttpSupport trait.')
    if '$this->sendPlainTextResponse(' in source:
        raise SystemExit(f'{relative} still uses the legacy HTTP response method spelling.')

forbidden_local = {
    'LMNB Station/module.php': [
        'private function hasParent(',
        'private function HasParent(',
        'private function getParentID(',
        'private function GetParentID(',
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
        'private function HasParent(',
        'private function getParentID(',
        'private function GetParentID(',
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
        'private function HasParent(',
        'private function getParentID(',
        'private function GetParentID(',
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

# The identical module-local VisualizationAsset implementations are provided by
# VisualizationAssetHelper. They must not reappear in renderer traits.
for relative in [
    'LMNB Station/visualization/StationVisualization.php',
    'LMNB Uebersicht/visualization/OverviewVisualization.php',
]:
    source = (ROOT / relative).read_text(encoding='utf-8')
    if 'private function visualizationAsset(' in source:
        raise SystemExit(f'{relative} reintroduced the centralized visualizationAsset helper.')

print('Shared module helper regression test passed.')
