<?php

declare(strict_types=1);

use Burki24\SymconModuleHelper\VariableHelper;

require_once __DIR__ . '/../libs/helper/VariableHelper.php';

$objectsByIdent = [
    1001 => [
        'KnownVariable' => 2001,
        'OtherVariable' => 2002,
        'ObjectOnly'    => 2100,
    ],
    1002 => [
        'KnownVariable' => 3001,
    ],
    4001 => [
        'LastSynchronization' => 5001,
    ],
];

$existingVariableIDs = [
    2001 => true,
    2002 => true,
    3001 => true,
    5001 => true,
];

/**
 * IPS_GetObjectIDByIdent
 *
 * Resolves a simulated child object by ident.
 *
 * Provides deterministic Symcon lookup behavior for the isolated helper regression test.
 *
 * @param string $ident    Object ident to resolve.
 * @param int    $parentID Simulated parent instance ID.
 *
 * @return int|false Simulated object ID or false when no object exists.
 */
function IPS_GetObjectIDByIdent(string $ident, int $parentID): int|false
{
    global $objectsByIdent;

    return $objectsByIdent[$parentID][$ident] ?? false;
}

/**
 * IPS_VariableExists
 *
 * Checks whether a simulated object ID belongs to a variable.
 *
 * Provides deterministic Symcon variable validation for the isolated helper regression test.
 *
 * @param int $variableID Simulated object ID to validate.
 *
 * @return bool True if the simulated object is a variable.
 */
function IPS_VariableExists(int $variableID): bool
{
    global $existingVariableIDs;

    return $existingVariableIDs[$variableID] ?? false;
}

final class VariableHelperProbe
{
    use VariableHelper;

    /**
     * __construct
     *
     * Initializes the simulated module instance.
     *
     * Stores the instance ID used by the helper during object lookup.
     *
     * @param int $InstanceID Simulated Symcon module instance ID.
     *
     * @return void No return value.
     */
    public function __construct(public int $InstanceID)
    {
    }

    /**
     * VariableID
     *
     * Exposes variable lookup for the regression test.
     *
     * Delegates to the protected helper method without changing its result.
     *
     * @param string   $ident    Variable ident to resolve.
     * @param int|null $parentID Optional simulated parent object ID.
     *
     * @return int Resolved variable ID or 0.
     */
    public function VariableID(string $ident, ?int $parentID = null): int
    {
        return $this->GetVariableIDByIdent($ident, $parentID);
    }

    /**
     * HasVariable
     *
     * Exposes the helper existence check for the regression test.
     *
     * Delegates to the protected helper method so both lookup paths are covered.
     *
     * @param string   $ident    Variable ident to check.
     * @param int|null $parentID Optional simulated parent object ID.
     *
     * @return bool True if the variable exists.
     */
    public function HasVariable(string $ident, ?int $parentID = null): bool
    {
        return $this->VariableExists($ident, $parentID);
    }
}

$probe = new VariableHelperProbe(1001);
$otherProbe = new VariableHelperProbe(1002);

if ($probe->VariableID('KnownVariable') !== 2001) {
    throw new RuntimeException('Known variable ID was not returned correctly.');
}
if (!$probe->HasVariable('KnownVariable')) {
    throw new RuntimeException('Known variable was not detected.');
}
if ($probe->VariableID('MissingVariable') !== 0) {
    throw new RuntimeException('Missing variable must resolve to ID 0.');
}
if ($probe->HasVariable('MissingVariable')) {
    throw new RuntimeException('Missing variable must not be reported as existing.');
}
if ($probe->VariableID('ObjectOnly') !== 0) {
    throw new RuntimeException('A matching non-variable object must resolve to ID 0.');
}
if ($probe->HasVariable('ObjectOnly')) {
    throw new RuntimeException('A matching non-variable object must not be reported as a variable.');
}
if ($otherProbe->VariableID('KnownVariable') !== 3001) {
    throw new RuntimeException('Default lookup must remain scoped to the current module instance.');
}
if ($probe->VariableID('LastSynchronization', 4001) !== 5001) {
    throw new RuntimeException('Explicit parent lookup did not return the expected variable ID.');
}
if (!$probe->HasVariable('LastSynchronization', 4001)) {
    throw new RuntimeException('Explicit parent variable was not detected.');
}
if ($probe->VariableID('KnownVariable', 4001) !== 0) {
    throw new RuntimeException('Explicit parent lookup must replace the current instance scope.');
}

echo "VariableHelper regression test passed.\n";
