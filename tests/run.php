<?php

declare(strict_types=1);

$root = dirname(__DIR__);
if (!chdir($root)) {
    fwrite(STDERR, "Unable to switch to the repository root.\n");
    exit(1);
}

/**
 * runTestCommand
 *
 * Führt einen einzelnen Testbefehl mit einer lesbaren Bezeichnung aus.
 *
 * Bei einem Fehler wird der zentrale Testlauf mit demselben Exit-Code beendet.
 *
 * @param string $label   Bezeichnung des ausgeführten Tests
 * @param string $command Auszuführender Kommandozeilenbefehl
 *
 * @return void
 */
function runTestCommand(string $label, string $command): void
{
    echo $label . "...\n";
    passthru($command, $exitCode);

    if ($exitCode !== 0) {
        fwrite(STDERR, $label . ' failed with exit code ' . $exitCode . ".\n");
        exit($exitCode);
    }
}

$php = escapeshellarg(PHP_BINARY);

$commands = [
    ['Verify debug flow and confidentiality', $php . ' tests/debug-output.php'],
    ['Verify vendored helper integrity', 'python3 tests/helper_integrity.py'],
    ['Validate structure', 'python3 tests/validate_structure.py'],
    ['Test shared module helpers', 'python3 tests/test_shared_module_helpers.py'],
    ['Test configurator station retention', $php . ' tests/test_configurator.php'],
    ['Test report renderer', $php . ' tests/test_report_renderer.php'],
    ['Test report aggregation', $php . ' tests/test_report_aggregation.php'],
    ['Test CSV export', $php . ' tests/test_csv_export.php'],
    ['Test parent connection helper', $php . ' tests/test_parent_connection_helper.php'],
    ['Test data flow helper', $php . ' tests/test_data_flow_helper.php'],
    ['Test variable helper', $php . ' tests/test_variable_helper.php'],
    ['Test variable presentations', $php . ' tests/test_variable_presentations.php'],
    ['Test date helper', $php . ' tests/test_date_helper.php'],
    ['Test visualization asset helper', $php . ' tests/test_visualization_asset_helper.php'],
    ['Test Visu Toolkit integration', $php . ' tests/test_visu_toolkit.php'],
    ['Test HTTP response helper', $php . ' tests/test_http_response_helper.php'],
    ['Test PHPDoc', $php . ' tests/test_phpdoc.php'],
    ['Test duplicate methods', $php . ' tests/test_duplicate_methods.php'],
    ['Test shared visualization contract', 'python3 tests/test_visualization_contract.py'],
    ['Check station history JavaScript syntax', 'node --check ' . escapeshellarg('LMNB Station/visualization/history.js')],
    ['Check station info JavaScript syntax', 'node --check ' . escapeshellarg('LMNB Station/visualization/station-info.js')],
    ['Check overview JavaScript syntax', 'node --check ' . escapeshellarg('LMNB Uebersicht/visualization/app.js')],
    ['Test overview parent lifecycle', 'python3 tests/test_overview_parent_lifecycle.py'],
    ['Test library metadata update', 'python3 tests/test_update_library_metadata.py']
];

foreach ($commands as [$label, $command]) {
    runTestCommand($label, $command);
}

echo "All LMNB tests passed.\n";
