<?php

declare(strict_types=1);

class IPSModuleStrict
{
    /**
     * Translate
     *
     * Gibt den Quelltext für diesen Test ohne Symcon-Sprachdateien aus.
     *
     * So lässt sich das Intervallformat unabhängig von der Systemsprache prüfen.
     *
     * @param string $text Zu übersetzender Text
     * @return string Unveränderter Quelltext
     */
    protected function Translate(string $text): string
    {
        return $text;
    }
}

const VARIABLE_PRESENTATION_VALUE_PRESENTATION = '{3319437D-7CDE-699D-750A-3C6A3841FA75}';

require_once __DIR__ . '/../LMNB Station/module.php';
require_once __DIR__ . '/../LMNB Uebersicht/module.php';

$station = new LMNBStation();
$overview = new LMNBUebersicht();

foreach ([
    [$station, 'dataStatusPresentation', false, [-1, -1, -1, -1, -1, -1]],
    [$station, 'measurementAgePresentation', false, [-1]],
    [$overview, 'lqiPresentation', true, [0x808080, 0x1B8A3A, 0x72B043, 0xE5C100, 0xE67E22, 0xD64541, 0x8B1A1A]]
] as [$module, $method, $colorActive, $expectedColors]) {
    $presentation = (new ReflectionMethod($module, $method))->invoke($module);
    $intervals = json_decode($presentation['INTERVALS'], true, 512, JSON_THROW_ON_ERROR);

    foreach ($intervals as $interval) {
        if (array_key_exists('Color', $interval)) {
            fwrite(STDERR, "$method: INTERVALS contains the unknown key Color.\n");
            exit(1);
        }
    }

    if ($presentation['INTERVALS_ACTIVE'] !== true
        || array_column($intervals, 'ColorActive') !== array_fill(0, count($expectedColors), $colorActive)
        || array_column($intervals, 'ColorValue') !== $expectedColors) {
        fwrite(STDERR, "$method: unexpected interval colors.\n");
        exit(1);
    }
}

echo "Variable presentation interval regression test passed.\n";
