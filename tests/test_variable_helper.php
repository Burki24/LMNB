<?php

declare(strict_types=1);

use Burki24\SymconModuleHelper\VariableHelper;

require_once __DIR__ . '/../libs/helper/VariableHelper.php';

$objectsByIdent = [
    1001 => [
        'KnownVariable'  => 2001,
        'OtherVariable'  => 2002,
        'ObjectOnly'     => 2100,
        'FloatValue'     => 2003,
        'IntegerValue'   => 2004,
        'StringValue'    => 2005,
        'BooleanValue'   => 2006,
        'NumericOn'      => 2007,
        'NumericOff'     => 2008,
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
    2003 => true,
    2004 => true,
    2005 => true,
    2006 => true,
    2007 => true,
    2008 => true,
    3001 => true,
    5001 => true,
];

$variableValues = [
    2001 => 12.5,
    2002 => 3,
    2003 => 21.75,
    2004 => 42,
    2005 => 'Berlin',
    2006 => true,
    2007 => 1,
    2008 => 0.0,
    3001 => 7.25,
    5001 => 1_234_567_890,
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

/**
 * GetValue
 *
 * Reads a simulated Symcon variable value.
 *
 * Provides deterministic native values for the isolated helper regression test.
 *
 * @param int $variableID Simulated variable ID to read.
 *
 * @return mixed Simulated native variable value.
 */
function GetValue(int $variableID): mixed
{
    global $variableValues;

    return $variableValues[$variableID] ?? null;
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

    /**
     * VariableValue
     *
     * Exposes raw variable value lookup for the regression test.
     *
     * Delegates to the protected helper method and preserves the native variable type.
     *
     * @param string   $ident    Variable ident to read.
     * @param int|null $parentID Optional simulated parent object ID.
     * @param mixed    $default  Value returned when the variable is unavailable.
     *
     * @return mixed Native simulated variable value or the supplied default.
     */
    public function VariableValue(string $ident, ?int $parentID = null, mixed $default = null): mixed
    {
        return $this->GetVariableValueByIdent($ident, $parentID, $default);
    }

    /**
     * FloatValue
     *
     * Exposes numeric Float lookup for the regression test.
     *
     * Delegates to the protected helper method and normalizes Integer values to Float.
     *
     * @param string   $ident    Variable ident to read.
     * @param int|null $parentID Optional simulated parent object ID.
     * @param float    $default  Value returned when the variable is unavailable or incompatible.
     *
     * @return float Normalized simulated numeric value.
     */
    public function FloatValue(string $ident, ?int $parentID = null, float $default = 0.0): float
    {
        return $this->GetFloatVariableValueByIdent($ident, $parentID, $default);
    }

    /**
     * IntegerValue
     *
     * Exposes Integer lookup for the regression test.
     *
     * Delegates to the protected helper method without converting incompatible variable types.
     *
     * @param string   $ident    Variable ident to read.
     * @param int|null $parentID Optional simulated parent object ID.
     * @param int      $default  Value returned when the variable is unavailable or incompatible.
     *
     * @return int Native simulated Integer value or the supplied default.
     */
    public function IntegerValue(string $ident, ?int $parentID = null, int $default = 0): int
    {
        return $this->GetIntegerVariableValueByIdent($ident, $parentID, $default);
    }

    /**
     * StringValue
     *
     * Exposes String lookup for the regression test.
     *
     * Delegates to the protected helper method without converting incompatible variable types.
     *
     * @param string   $ident    Variable ident to read.
     * @param int|null $parentID Optional simulated parent object ID.
     * @param string   $default  Value returned when the variable is unavailable or incompatible.
     *
     * @return string Native simulated String value or the supplied default.
     */
    public function StringValue(string $ident, ?int $parentID = null, string $default = ''): string
    {
        return $this->GetStringVariableValueByIdent($ident, $parentID, $default);
    }

    /**
     * BooleanValue
     *
     * Exposes Boolean lookup for the regression test.
     *
     * Delegates to the protected helper method and accepts native or numeric Boolean states.
     *
     * @param string   $ident    Variable ident to read.
     * @param int|null $parentID Optional simulated parent object ID.
     * @param bool     $default  Value returned when the variable is unavailable or incompatible.
     *
     * @return bool Normalized simulated Boolean value.
     */
    public function BooleanValue(string $ident, ?int $parentID = null, bool $default = false): bool
    {
        return $this->GetBooleanVariableValueByIdent($ident, $parentID, $default);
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
if ($probe->VariableValue('KnownVariable') !== 12.5) {
    throw new RuntimeException('Raw variable value did not preserve its native type.');
}
if ($probe->VariableValue('MissingVariable', default: 'fallback') !== 'fallback') {
    throw new RuntimeException('Missing raw variable value did not return the requested fallback.');
}
if ($probe->FloatValue('FloatValue') !== 21.75 || $probe->FloatValue('IntegerValue') !== 42.0) {
    throw new RuntimeException('Float value lookup did not normalize numeric values correctly.');
}
if ($probe->FloatValue('StringValue', default: -1.0) !== -1.0) {
    throw new RuntimeException('Float value lookup converted an incompatible String value.');
}
if ($probe->IntegerValue('IntegerValue') !== 42) {
    throw new RuntimeException('Integer value lookup did not return the native Integer value.');
}
if ($probe->IntegerValue('FloatValue', default: -1) !== -1) {
    throw new RuntimeException('Integer value lookup converted an incompatible Float value.');
}
if ($probe->StringValue('StringValue') !== 'Berlin') {
    throw new RuntimeException('String value lookup did not return the native String value.');
}
if ($probe->StringValue('IntegerValue', default: 'fallback') !== 'fallback') {
    throw new RuntimeException('String value lookup converted an incompatible Integer value.');
}
if (!$probe->BooleanValue('BooleanValue') || !$probe->BooleanValue('NumericOn') || $probe->BooleanValue('NumericOff')) {
    throw new RuntimeException('Boolean value lookup did not normalize Boolean and numeric states correctly.');
}
if ($probe->IntegerValue('LastSynchronization', 4001) !== 1_234_567_890) {
    throw new RuntimeException('Typed value lookup did not honor the explicit parent ID.');
}

echo "VariableHelper regression test passed.\n";
