<?php

declare(strict_types=1);

use Burki24\SymconModuleHelper\ParentConnectionHelper;

require_once __DIR__ . '/../libs/helper/ParentConnectionHelper.php';

$instances = [
    1001 => ['ConnectionID' => 2001],
    1002 => ['ConnectionID' => 0],
];
$existingInstances = [2001 => true];

/**
 * IPS_GetInstance
 *
 * Liefert simulierte Instanzinformationen.
 *
 * Stellt für den Regressionstest deterministische ConnectionIDs bereit, ohne eine laufende Symcon-Installation zu benötigen.
 *
 * @param int $instanceID ID der simulierten Modulinstanz
 *
 * @return array<string,int> Simulierte Instanzinformationen
 */
function IPS_GetInstance(int $instanceID): array
{
    global $instances;

    return $instances[$instanceID] ?? [];
}

/**
 * IPS_InstanceExists
 *
 * Prüft eine simulierte Instanz-ID.
 *
 * Bildet für den Regressionstest die Symcon-Existenzprüfung auf einer lokalen Testtabelle ab.
 *
 * @param int $instanceID Zu prüfende Instanz-ID
 *
 * @return bool True, wenn die simulierte Instanz existiert, sonst false
 */
function IPS_InstanceExists(int $instanceID): bool
{
    global $existingInstances;

    return $existingInstances[$instanceID] ?? false;
}

final class ParentConnectionHelperProbe
{
    use ParentConnectionHelper;

    /**
     * __construct
     *
     * Initialisiert die Testinstanz.
     *
     * Übernimmt die simulierte Symcon-Instanz-ID, auf die der Helper während des Regressionstests zugreift.
     *
     * @param int $InstanceID Simulierte Modulinstanz-ID
     *
     * @return void Kein Rückgabewert
     */
    public function __construct(public int $InstanceID)
    {
    }

    /**
     * ParentID
     *
     * Gibt die Parent-ID des Helpers zurück.
     *
     * Macht die geschützte Helper-Methode ausschließlich für den Regressionstest aufrufbar.
     *
     * @return int Ermittelte Parent-Instanz-ID
     */
    public function ParentID(): int
    {
        return $this->GetParentID();
    }

    /**
     * ParentExists
     *
     * Gibt den Existenzstatus des Parents zurück.
     *
     * Macht die geschützte Helper-Methode ausschließlich für den Regressionstest aufrufbar.
     *
     * @return bool True, wenn die Parent-Instanz existiert, sonst false
     */
    public function ParentExists(): bool
    {
        return $this->HasParent();
    }
}

$connected = new ParentConnectionHelperProbe(1001);
if ($connected->ParentID() !== 2001) {
    throw new RuntimeException('Connected parent ID was not returned correctly.');
}
if (!$connected->ParentExists()) {
    throw new RuntimeException('Existing parent instance was not detected.');
}

$disconnected = new ParentConnectionHelperProbe(1002);
if ($disconnected->ParentID() !== 0) {
    throw new RuntimeException('Disconnected instance must return parent ID 0.');
}
if ($disconnected->ParentExists()) {
    throw new RuntimeException('Disconnected instance must not report an existing parent.');
}

$instances[1003] = ['ConnectionID' => 2999];
$missingParent = new ParentConnectionHelperProbe(1003);
if ($missingParent->ParentExists()) {
    throw new RuntimeException('Missing parent instance was reported as existing.');
}

echo "ParentConnectionHelper regression test passed.\n";
