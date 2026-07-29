<?php

declare(strict_types=1);

use Burki24\SymconModuleHelper\DataFlowHelper;

require_once __DIR__ . '/../libs/helper/DataFlowHelper.php';

final class DataFlowHelperProbe
{
    use DataFlowHelper;

    /**
     * Encode
     *
     * Exposes data-flow encoding for the regression test.
     *
     * Delegates to the protected helper method without changing the generated transport envelope.
     *
     * @param string                   $dataID  Simulated DataID.
     * @param array<string|int, mixed> $payload Simulated transport payload.
     *
     * @return string Encoded transport message.
     */
    public function Encode(string $dataID, array $payload = []): string
    {
        return $this->EncodeDataFlowMessage($dataID, $payload);
    }

    /**
     * Decode
     *
     * Exposes data-flow decoding for the regression test.
     *
     * Delegates to the protected helper method so object and DataID validation are covered in isolation.
     *
     * @param string      $json           Encoded transport message.
     * @param string|null $expectedDataID Optional expected DataID.
     *
     * @return array<string, mixed> Decoded transport message.
     */
    public function Decode(string $json, ?string $expectedDataID = null): array
    {
        return $this->DecodeDataFlowMessage($json, $expectedDataID);
    }
}

$helper = new DataFlowHelperProbe();
$dataID = '{557422BE-DD43-4EFC-B878-BD306B54760C}';
$message = $helper->Encode($dataID, ['Command' => 'GetStations', 'Value' => 1.0]);
$decoded = $helper->Decode($message, strtolower($dataID));

if (($decoded['DataID'] ?? '') !== $dataID || ($decoded['Command'] ?? '') !== 'GetStations') {
    throw new RuntimeException('DataFlowHelper did not preserve the transport envelope.');
}
if (!str_contains($message, '"Value":1.0')) {
    throw new RuntimeException('DataFlowHelper did not preserve a zero fraction.');
}

try {
    $helper->Decode('[]');
    throw new RuntimeException('DataFlowHelper accepted a JSON list as transport root.');
} catch (InvalidArgumentException) {
}

try {
    $helper->Decode('{"DataID":"{00000000-0000-0000-0000-000000000000}"}', $dataID);
    throw new RuntimeException('DataFlowHelper accepted an unexpected DataID.');
} catch (UnexpectedValueException) {
}

echo "DataFlowHelper regression test passed.\n";
