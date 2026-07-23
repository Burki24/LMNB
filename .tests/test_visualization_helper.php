<?php

declare(strict_types=1);

require_once __DIR__ . '/../.shared/visualization/SymconVisualization.php';

if (SymconVisualizationHelper::themeFromInteger(0) !== 'auto'
    || SymconVisualizationHelper::themeFromInteger(1) !== 'light'
    || SymconVisualizationHelper::themeFromInteger(2) !== 'dark') {
    fwrite(STDERR, "Theme mapping failed.\n");
    exit(1);
}


if (SymconVisualizationHelper::VERSION !== '1.1.0') {
    fwrite(STDERR, "Unexpected visualization helper version.
");
    exit(1);
}

$stylesheet = SymconVisualizationHelper::stylesheet();
if (str_contains($stylesheet, '--sv-page-background: var(--card-color')) {
    fwrite(STDERR, "Automatic document backgrounds must not inherit an inconsistent --card-color.
");
    exit(1);
}
if (!str_contains($stylesheet, '--sv-page-background: #ffffff')
    || !str_contains($stylesheet, '--sv-page-background: #101317')) {
    fwrite(STDERR, "Stable automatic light/dark backgrounds are missing.
");
    exit(1);
}

$assets = SymconVisualizationHelper::assets('dark', '.fixture{display:block}');
$markers = [
    'window.SYMC_VISUALIZATION_CONFIG',
    'symcon-visualization-theme',
    '--sv-page-background',
    '.sv-card',
    '.fixture{display:block}'
];
if (strpos($assets, '<style>') === false
    || strpos($assets, '<script>') === false
    || strpos($assets, '<style>') > strpos($assets, '<script>')) {
    fwrite(STDERR, "Shared styles must be emitted before the theme script.
");
    exit(1);
}

foreach ($markers as $marker) {
    if (!str_contains($assets, $marker)) {
        fwrite(STDERR, "Missing visualization helper marker: {$marker}\n");
        exit(1);
    }
}

$document = SymconVisualizationHelper::document('<main>Fixture</main>', 'auto');
if (!str_starts_with($document, '<!doctype html>') || !str_contains($document, '<main>Fixture</main>')) {
    fwrite(STDERR, "Visualization document generation failed.\n");
    exit(1);
}

foreach (['LMNB', 'Kalender'] as $repositoryName) {
    if (str_contains(SymconVisualizationHelper::javascript(), $repositoryName)
        || str_contains(SymconVisualizationHelper::stylesheet(), $repositoryName)) {
        fwrite(STDERR, "Shared assets contain repository-specific name: {$repositoryName}\n");
        exit(1);
    }
}

echo "Shared visualization helper regression test passed.\n";
