<?php

declare(strict_types=1);

use Burki24\SymconModuleHelper\VisualizationAssetHelper;

require_once __DIR__ . '/../libs/helper/VisualizationAssetHelper.php';

final class VisualizationAssetHelperProbe
{
    use VisualizationAssetHelper;

    /** @var list<array{message:string,data:mixed,format:int}> */
    public array $debugMessages = [];

    /**
     * LoadAsset
     *
     * Loads a visualization asset through the protected helper API.
     *
     * Exposes the helper method only for this isolated regression test.
     *
     * @param string $filename File name inside the visualization directory.
     *
     * @return string Loaded file contents or an empty string on failure.
     */
    public function LoadAsset(string $filename): string
    {
        return $this->VisualizationAsset($filename);
    }

    /**
     * SendDebug
     *
     * Captures helper debug output in the isolated test environment.
     *
     * Mirrors the Symcon module method used when an asset cannot be loaded.
     *
     * @param string $message Debug context.
     * @param mixed  $data    Debug payload.
     * @param int    $format  Symcon debug format.
     *
     * @return void No return value.
     */
    public function SendDebug(string $message, mixed $data, int $format): void
    {
        $this->debugMessages[] = [
            'message' => $message,
            'data'    => $data,
            'format'  => $format
        ];
    }
}

$visualizationDirectory = __DIR__ . '/visualization';
$assetPath = $visualizationDirectory . '/helper-asset.txt';

if (!is_dir($visualizationDirectory) && !mkdir($visualizationDirectory) && !is_dir($visualizationDirectory)) {
    throw new RuntimeException('Visualization test directory could not be created.');
}

file_put_contents($assetPath, 'OpenLMNB visualization asset');

try {
    $probe = new VisualizationAssetHelperProbe();

    if ($probe->LoadAsset('helper-asset.txt') !== 'OpenLMNB visualization asset') {
        throw new RuntimeException('Visualization asset was not loaded from the concrete module directory.');
    }

    if ($probe->LoadAsset('missing-asset.txt') !== '') {
        throw new RuntimeException('Missing visualization asset must return an empty string.');
    }

    if (count($probe->debugMessages) !== 1) {
        throw new RuntimeException('Missing visualization asset must emit exactly one debug message.');
    }

    $debug = $probe->debugMessages[0];
    if ($debug['message'] !== 'VisualizationAsset') {
        throw new RuntimeException('Unexpected visualization asset debug context.');
    }
    if (!is_string($debug['data']) || !str_contains($debug['data'], 'missing-asset.txt')) {
        throw new RuntimeException('Missing visualization asset path was not included in debug output.');
    }
} finally {
    if (is_file($assetPath)) {
        unlink($assetPath);
    }
    if (is_dir($visualizationDirectory)) {
        rmdir($visualizationDirectory);
    }
}

echo "VisualizationAssetHelper regression test passed.\n";
