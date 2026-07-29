#!/usr/bin/env python3
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
MODULE = ROOT / 'OpenLMNB Uebersicht' / 'module.php'
SHARED = ROOT / 'libs' / 'module' / 'OpenLMNBModuleSupport.php'
source = MODULE.read_text(encoding='utf-8')
shared_source = SHARED.read_text(encoding='utf-8')

module_required = [
    '$this->RegisterMessage(0, IPS_KERNELSTARTED);',
    '$this->RegisterMessage($this->InstanceID, IM_CONNECT);',
    '$this->RegisterMessage($this->InstanceID, IM_DISCONNECT);',
    "throw new RuntimeException('The OpenLMNB API parent interface is not ready.');",
    '$this->scheduleParentConnectionCheck();',
    'use OpenLMNBConnectedApiClientSupport;',
]
for marker in module_required:
    if marker not in source:
        raise SystemExit(f'Missing overview lifecycle marker: {marker}')

shared_required = [
    'private function isParentReadyForRequests(): bool',
    '!$this->HasActiveParent()',
    'strcasecmp($parentModuleID, self::API_MODULE_ID) === 0',
    '$this->SendDataToParent($requestJson)',
]
for marker in shared_required:
    if marker not in shared_source:
        raise SystemExit(f'Missing shared API lifecycle marker: {marker}')

apply_start = source.index('    public function ApplyChanges(): void')
apply_end = source.index('    public function UpdateOverviewMessage(): string', apply_start)
apply_body = source[apply_start:apply_end]
if '$this->initializeParentConnection();' in apply_body:
    raise SystemExit('ApplyChanges must not access the parent interface directly.')
if 'IPS_GetKernelRunlevel() !== KR_READY' not in apply_body:
    raise SystemExit('ApplyChanges must wait for KR_READY.')

request_start = source.index('    private function requestApi(')
request_end = source.index('    private function stationLabel(', request_start)
request_body = source[request_start:request_end]
guard_position = request_body.index('isParentReadyForRequests()')
delegate_position = request_body.index('requestOpenLmnbApi(')
if guard_position >= delegate_position:
    raise SystemExit('requestApi must verify parent readiness before delegating to the shared API client.')

print('Overview parent lifecycle regression test passed.')
