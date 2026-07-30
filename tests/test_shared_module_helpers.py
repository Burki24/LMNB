#!/usr/bin/env python3
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
SYSCON_MODULE_SUPPORT_PATH = ROOT / 'libs/module/SymconModuleSupport.php'
SHARED_OPENLMNB = (ROOT / 'libs/module/OpenLMNBModuleSupport.php').read_text(encoding='utf-8')
CONFIGURATION_FORM_HELPER_PATH = ROOT / 'libs/helper/ConfigurationFormHelper.php'
DATA_FLOW_HELPER_PATH = ROOT / 'libs/helper/DataFlowHelper.php'
DATA_FLOW_HELPER = DATA_FLOW_HELPER_PATH.read_text(encoding='utf-8')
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
STATION = (ROOT / 'OpenLMNB Station/module.php').read_text(encoding='utf-8')
OVERVIEW = (ROOT / 'OpenLMNB Uebersicht/module.php').read_text(encoding='utf-8')
CONFIGURATOR = (ROOT / 'OpenLMNB Konfigurator/module.php').read_text(encoding='utf-8')
API_MODULE = (ROOT / 'OpenLMNB API/module.php').read_text(encoding='utf-8')

if SYSCON_MODULE_SUPPORT_PATH.exists():
    raise SystemExit('Obsolete libs/module/SymconModuleSupport.php is still present.')

helper_markers = {
    'DataFlowHelper': (DATA_FLOW_HELPER, [
        'trait DataFlowHelper',
        'protected function EncodeDataFlowMessage(',
        'protected function DecodeDataFlowMessage(',
        "JSON_PRESERVE_ZERO_FRACTION",
    ]),
    'ConfigurationFormHelper': (CONFIGURATION_FORM_HELPER, [
        'trait ConfigurationFormHelper',
        'protected function LoadConfigurationForm(): array',
        'protected function EncodeConfigurationForm(array $form): string',
    ]),
    'VariablePresentationHelper': (VARIABLE_PRESENTATION_HELPER, [
        'trait VariablePresentationHelper',
        'protected function BooleanPresentation(',
        'protected function TextPresentation(',
        'protected function WebContentPresentation(',
        'protected function DateTimePresentation(',
        'protected function ValuePresentation(',
    ]),
    'ParentConnectionHelper': (PARENT_CONNECTION_HELPER, [
        'trait ParentConnectionHelper',
        'protected function GetParentID(): int',
        'protected function HasParent(): bool',
        "IPS_GetInstance($this->InstanceID)",
        'IPS_InstanceExists($parentID)',
    ]),
    'VariableHelper': (VARIABLE_HELPER, [
        'trait VariableHelper',
        'protected function GetVariableIDByIdent(string $ident, ?int $parentID = null): int',
        'protected function VariableExists(string $ident, ?int $parentID = null): bool',
        'protected function GetVariableValueByIdent(string $ident, ?int $parentID = null, mixed $default = null): mixed',
        'protected function GetFloatVariableValueByIdent(string $ident, ?int $parentID = null, float $default = 0.0): float',
        'protected function GetIntegerVariableValueByIdent(string $ident, ?int $parentID = null, int $default = 0): int',
        "protected function GetStringVariableValueByIdent(string $ident, ?int $parentID = null, string $default = ''): string",
        '$resolvedParentID = $parentID ?? $this->InstanceID;',
        '@IPS_GetObjectIDByIdent($ident, $resolvedParentID)',
        'IPS_VariableExists($variableID)',
    ]),
    'DateHelper': (DATE_HELPER, [
        'trait DateHelper',
        "protected function FormatDate(mixed $value, string $format = 'd.m.Y'): string",
        'new \\DateTimeImmutable($value)',
    ]),
    'VisualizationAssetHelper': (VISUALIZATION_ASSET_HELPER, [
        'trait VisualizationAssetHelper',
        'protected function VisualizationAsset(string $filename): string',
        'private function ResolveVisualizationAssetPath(string $filename): string',
    ]),
    'HttpResponseHelper': (HTTP_RESPONSE_HELPER, [
        'trait HttpResponseHelper',
        'protected function SendPlainTextResponse(int $statusCode, string $message): void',
        'protected function SendHtmlTextResponse(int $statusCode, string $message): void',
        'private function SendResponse(int $statusCode, string $contentType, string $body): void',
        "htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')",
        "header('Content-Type: ' . $contentType . '; charset=utf-8');",
        "header('Cache-Control: no-store, max-age=0');",
        "header('X-Content-Type-Options: nosniff');",
    ]),
}
for helper_name, (source, markers) in helper_markers.items():
    for marker in markers:
        if marker not in source:
            raise SystemExit(f'Missing {helper_name} marker: {marker}')

for marker in [
    'use Burki24\\SymconModuleHelper\\DataFlowHelper;',
    "require_once __DIR__ . '/../helper/DataFlowHelper.php';",
    'use DataFlowHelper;',
    '$this->EncodeDataFlowMessage(',
]:
    if marker not in SHARED_OPENLMNB:
        raise SystemExit(f'OpenLMNBModuleSupport.php is missing DataFlowHelper integration: {marker}')

for marker in [
    'use Burki24\\SymconModuleHelper\\ParentConnectionHelper;',
    "require_once __DIR__ . '/../helper/ParentConnectionHelper.php';",
    'use ParentConnectionHelper;',
]:
    if marker not in SHARED_OPENLMNB:
        raise SystemExit(f'OpenLMNBModuleSupport.php is missing ParentConnectionHelper integration: {marker}')

for marker in [
    'use Burki24\\SymconModuleHelper\\VariableHelper;',
    "require_once __DIR__ . '/../helper/VariableHelper.php';",
    'use VariableHelper;',
    '$this->VariableExists(',
]:
    if marker not in SHARED_OPENLMNB:
        raise SystemExit(f'OpenLMNBModuleSupport.php is missing VariableHelper integration: {marker}')

if "require_once __DIR__ . '/SymconModuleSupport.php';" in SHARED_OPENLMNB:
    raise SystemExit('OpenLMNBModuleSupport.php still depends on SymconModuleSupport.php for parent handling.')

for obsolete in [
    'trait OpenLMNBVisualizationSupport',
    'injectIPSViewStyleFormItems',
    'ipsViewRootFontSize',
    'ipsViewStyleCss',
]:
    if obsolete in SHARED_OPENLMNB:
        raise SystemExit(f'OpenLMNBModuleSupport.php still contains obsolete visualization adapter: {obsolete}')

shared_openlmnb_markers = [
    'trait OpenLMNBValueSupport',
    "private function stringValue(mixed $value, string $default = ''): string",
    'private function encodeJson(mixed $value, string $fallback): string',
    'trait OpenLMNBApiClientSupport',
    'trait OpenLMNBConnectedApiClientSupport',
    'trait OpenLMNBWarningSupport',
    'private function requestOpenLmnbApi(',
    'private function isParentReadyForRequests(): bool',
    'private function postWarningNotification(',
    'private function readWarningStates(): array',
    'private function scheduleParentConnectionCheck(): void',
]
for marker in shared_openlmnb_markers:
    if marker not in SHARED_OPENLMNB:
        raise SystemExit(f'Missing shared OpenLMNB helper marker: {marker}')

required_uses = {
    'OpenLMNB Station/module.php': [
        'use OpenLMNBConnectedApiClientSupport;',
        'use OpenLMNBWarningSupport;',
        'use OpenLMNBValueSupport;',
        'use VariableHelper;',
        'use DateHelper;',
        'use ConfigurationFormHelper;',
        'use VariablePresentationHelper;',
        'use VisualizationAssetHelper;',
        'use HttpResponseHelper;',
    ],
    'OpenLMNB Uebersicht/module.php': [
        'use OpenLMNBConnectedApiClientSupport;',
        'use OpenLMNBWarningSupport;',
        'use OpenLMNBValueSupport;',
        'use VariablePresentationHelper;',
        'use VisualizationAssetHelper;',
        'use HttpResponseHelper;',
    ],
    'OpenLMNB Konfigurator/module.php': [
        'use OpenLMNBApiClientSupport;',
        'use ConfigurationFormHelper;',
        'use DateHelper;',
    ],
}
for relative, markers in required_uses.items():
    source = (ROOT / relative).read_text(encoding='utf-8')
    for marker in markers:
        if marker not in source:
            raise SystemExit(f'{relative} is missing shared helper use: {marker}')

for relative in ['OpenLMNB Station/module.php', 'OpenLMNB Uebersicht/module.php', 'OpenLMNB Konfigurator/module.php']:
    source = (ROOT / relative).read_text(encoding='utf-8')
    for marker in [
        'SymconModuleSupport.php',
        'use SymconValueSupport;',
        'use SymconVisualizationSupport;',
    ]:
        if marker in source:
            raise SystemExit(f'{relative} still depends on obsolete Symcon module support: {marker}')

for relative in ['OpenLMNB Station/module.php', 'OpenLMNB Konfigurator/module.php']:
    source = (ROOT / relative).read_text(encoding='utf-8')
    for marker in [
        'use Burki24\\SymconModuleHelper\\ConfigurationFormHelper;',
        "require_once __DIR__ . '/../libs/helper/ConfigurationFormHelper.php';",
        '$this->LoadConfigurationForm()',
        '$this->EncodeConfigurationForm(',
    ]:
        if marker not in source:
            raise SystemExit(f'{relative} is missing ConfigurationFormHelper integration: {marker}')

for relative in ['OpenLMNB Station/module.php', 'OpenLMNB Konfigurator/module.php']:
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
    '$this->GetVariableValueByIdent(',
    '$this->GetIntegerVariableValueByIdent(',
    '$this->GetStringVariableValueByIdent(',
]:
    if marker not in source:
        raise SystemExit(f'OpenLMNB Station/module.php is missing VariableHelper integration: {marker}')

for marker in [
    '$this->variableExists(',
    '@IPS_GetObjectIDByIdent(',
]:
    if marker in source:
        raise SystemExit(f'OpenLMNB Station/module.php still uses legacy variable lookup: {marker}')

for relative in ['OpenLMNB Station/module.php', 'OpenLMNB Uebersicht/module.php']:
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

for relative in ['OpenLMNB Station/module.php', 'OpenLMNB Uebersicht/module.php']:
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

for relative in ['OpenLMNB Station/module.php', 'OpenLMNB Uebersicht/module.php']:
    source = (ROOT / relative).read_text(encoding='utf-8')
    for marker in [
        'use Burki24\\SymconModuleHelper\\IPSViewStyleHelper;',
        "require_once __DIR__ . '/../libs/helper/IPSViewStyleHelper.php';",
        'use IPSViewStyleHelper;',
        "$this->InsertIPSViewStyleFormItems($form['elements'], colorWidth: '220px');",
    ]:
        if marker not in source:
            raise SystemExit(f'{relative} is missing central IPSViewStyleHelper integration: {marker}')
    if 'use OpenLMNBVisualizationSupport;' in source:
        raise SystemExit(f'{relative} still uses the obsolete OpenLMNBVisualizationSupport trait.')

for relative in ['OpenLMNB Station/module.php', 'OpenLMNB Uebersicht/module.php']:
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
    'OpenLMNB Station/module.php': [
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
        'private function integerVariableValue(',
        'private function stringVariableValue(',
        'loadFormTemplate(',
    ],
    'OpenLMNB Uebersicht/module.php': [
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
    'OpenLMNB Konfigurator/module.php': [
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

# Visualization assets and HTML escaping are provided by the shared helpers.
# Renderer traits consume these methods but must not reimplement them.
for relative in [
    'OpenLMNB Station/visualization/OpenLMNBStationVisualization.php',
    'OpenLMNB Uebersicht/visualization/OpenLMNBOverviewVisualization.php',
]:
    source = (ROOT / relative).read_text(encoding='utf-8')
    if 'private function visualizationAsset(' in source or 'private function VisualizationAsset(' in source:
        raise SystemExit(f'{relative} reintroduced the centralized VisualizationAsset helper.')
    if 'private function escapeHtml(' in source:
        raise SystemExit(f'{relative} reintroduced the centralized escapeHtml helper.')
    if '$this->escapeHtml(' not in source:
        raise SystemExit(f'{relative} is missing shared OpenLMNBValueSupport HTML escaping.')
    if 'SymconVisualizationHelper::' in source:
        raise SystemExit(f'{relative} still references the obsolete local visualization helper.')


for marker in [
    'use Burki24\\SymconModuleHelper\\DataFlowHelper;',
    "require_once __DIR__ . '/../libs/helper/DataFlowHelper.php';",
    'use DataFlowHelper;',
    '$this->DecodeDataFlowMessage($JSONString, self::DATA_ID_REQUEST)',
]:
    if marker not in API_MODULE:
        raise SystemExit(f'OpenLMNB API/module.php is missing DataFlowHelper integration: {marker}')

if 'json_decode($JSONString' in API_MODULE:
    raise SystemExit('OpenLMNB API/module.php still decodes Symcon data-flow JSON directly.')

print('Shared module helper regression test passed.')
