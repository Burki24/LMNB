<?php

declare(strict_types=1);

use Burki24\SymconModuleHelper\VariableHelper;

require_once __DIR__ . '/../libs/helper/VariableHelper.php';

$objectsByIdent = [
    1001 => [
        'KnownVariable' => 2001,
        'OtherVariable' => 2002,
    ],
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
     * @param string $ident Variable ident to resolve.
     *
     * @return int Resolved variable ID or 0.
     */
    public function VariableID(string $ident): int
    {
        return $this->GetVariableIDByIdent($ident);
    }

    /**
     * HasVariable
     *
     * Exposes the helper existence check for the regression test.
     *
     * Delegates to the protected helper method so both lookup paths are covered.
     *
     * @param string $ident Variable ident to check.
     *
     * @return bool True if the variable exists.
     */
    public function HasVariable(string $ident): bool
    {
        return $this->VariableExists($ident);
    }
}

$probe = new VariableHelperProbe(1001);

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

echo "VariableHelper regression test passed.\n";
