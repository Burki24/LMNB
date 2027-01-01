<?php

declare(strict_types=1);

require_once (getenv('SYMCON_MODULE_CI_ROOT') ?: dirname(__DIR__, 2) . '/Symcon_ModuleCI') . '/php-tests/scripts/VisuToolkitCheck.php';
VisuToolkitCheck::colors(dirname(__DIR__));

// Offline kernel for the two real LMNB renderers. No gateway or external API.
const IPS_KERNELSTARTED = 10001;
const IM_CHANGESETTINGS = 10503;
const IM_CHANGESTATUS = 10505;
const OM_UNREGISTER = 11102;

class IPSModuleStrict
{
    public int $InstanceID = 7001;
    public array $properties = [];
    public array $buffers = [];
    public array $pushes = [];

    /**
     * __call
     *
     * Supplies the minimal kernel operations for rendering.
     * Rejects unplanned calls, in particular any requests to a parent.
     *
     * @param string $method Kernel operation.
     * @param array $args Arguments from the real module.
     * @throws LogicException On an unexpected operation.
     * @return mixed Simulated kernel result.
     */
    public function __call(string $method, array $args): mixed
    {
        return match ($method) {
            'RegisterPropertyFloat', 'RegisterPropertyInteger', 'RegisterPropertyBoolean', 'RegisterPropertyString' => $this->properties[$args[0]] = $args[1],
            'ReadPropertyFloat', 'ReadPropertyInteger', 'ReadPropertyBoolean', 'ReadPropertyString'                 => $this->properties[$args[0]] ?? throw new LogicException($args[0]),
            'SetBuffer'                                                                                             => $this->buffers[$args[0]] = $args[1],
            'GetMessageList', 'GetReferenceList'                                                                    => [],
            'RegisterAttributeInteger', 'RegisterMessage', 'RegisterReference', 'UnregisterMessage',
            'UnregisterReference', 'SendDebug'                                            => null,
            'ReadAttributeString'                                                         => $args[0] === 'HistoryHookToken' ? str_repeat('a', 32) : '',
            'ReadAttributeInteger'                                                        => 0,
            'Translate'                                                                   => $args[0],
            'UpdateVisualizationValue'                                                    => $this->pushes[] = json_decode($args[0], true, 512, JSON_THROW_ON_ERROR),
            default                                                                       => throw new LogicException($method)
        };
    }

    /**
     * GetBuffer
     *
     * Reads transient helper state.
     * The shared helper checks explicitly whether this method exists.
     *
     * @param string $name Buffer key.
     * @return string Cached data or an empty string on first use.
     */
    public function GetBuffer(string $name): string
    {
        return $this->buffers[$name] ?? '';
    }
}

/**
 * IPS_InstanceExists
 *
 * Restricts lookups to test cores and their visualizations.
 * Each simulated core has one linked tile.
 *
 * @param int $id Candidate instance.
 * @return bool Whether the instance exists.
 */
function IPS_InstanceExists(int $id): bool
{
    return in_array($id, [8001, 8002, 9001, 9002], true);
}

/**
 * IPS_GetInstance
 *
 * Returns core or tile metadata.
 * The module ids match the provider check in the shared helper.
 *
 * @param int $id Test instance.
 * @return array Module identification and runtime status.
 */
function IPS_GetInstance(int $id): array
{
    return [
        'InstanceStatus' => $GLOBALS['status'][$id] ?? 102,
        'ModuleInfo'     => ['ModuleID' => $id < 9000 ? '{C0B877FD-7401-CC8A-068A-14DD88B619F5}' : '{B5B875BB-9B76-45FD-4E67-2607E45B3AC4}']
    ];
}

/**
 * IPS_GetProperty
 *
 * Links each core to its tile.
 * Other properties are absent.
 *
 * @param int $id Test core.
 * @param string $key Requested property.
 * @return int Tile id or zero.
 */
function IPS_GetProperty(int $id, string $key): int
{
    return $key === 'Visualization' ? $id + 1000 : 0;
}

/**
 * WWXVT_GetColors
 *
 * Provides a schema 1 palette.
 * Test cases can change the design independently of the roles.
 *
 * @param int $id Test core.
 * @return string Toolkit JSON.
 */
function WWXVT_GetColors(int $id): string
{
    return json_encode($GLOBALS['cores'][$id], JSON_THROW_ON_ERROR);
}

/**
 * IPS_GetInstanceListByModuleID
 *
 * Lists both available test cores.
 * The form must support separate selections.
 *
 * @param string $moduleID Module filter.
 * @return array Available core ids.
 */
function IPS_GetInstanceListByModuleID(string $moduleID): array
{
    return [8001, 8002];
}

/**
 * IPS_GetObjectIDByIdent
 *
 * Simulates an empty variable tree.
 * Updating the style must not require existing measurements.
 *
 * @param string $ident Variable ident.
 * @param int $parent Parent id.
 * @return bool No cached variables.
 */
function IPS_GetObjectIDByIdent(string $ident, int $parent): bool
{
    return false;
}

require_once __DIR__ . '/../LMNB Station/module.php';
require_once __DIR__ . '/../LMNB Uebersicht/module.php';

$check = static function (bool $ok, string $case): void
{
    if (!$ok) {
        throw new RuntimeException($case);
    }
};
$fixture = [
    'version' => 1,
    'roles'   => [
        'info'    => '#1188CC', 'ok' => '#11BB66', 'warning' => '#CC9900', 'error' => '#BB3300',
        'neutral' => '#888888', 'all' => '#7733CC', 'event' => '#FF8800', 'task' => '#2244CC'
    ],
    'palette' => ['violet' => '#9911CC'],
    'design'  => [
        'accentColor'        => '#00CDAB', 'onAccentColor' => '#FFFFFF', 'defaultCardColor' => '#FFFFFF',
        'onDefaultCardColor' => '#000000', 'borderRadius' => 3, 'primaryBackgroundColor' => '#112233', 'secondaryBackgroundColor' => '#E9E9E9'
    ]
];
$pages = [];
foreach ([new LMNBStation(), new LMNBUebersicht()] as $module) {
    $cores = [8001 => $fixture, 8002 => $fixture];
    $cores[8002]['roles']['info'] = '#445566';
    $call = static fn (string $name, mixed ...$args): mixed => (new ReflectionMethod($module, $name))->invoke($module, ...$args);
    foreach (['RegisterVisualizationThemeProperties', 'RegisterIPSViewStyleProperties', 'RegisterVisuToolkitProperties'] as $name) {
        $call($name);
    }
    $p = &$module->properties;
    $p['IPSViewStyleSource'] = 0;
    $css = static fn (bool $ips = false): string => $call('VisuToolkitStatusCSS', $ips);
    $apply = static fn () => $call('ApplyVisuToolkit');
    $apply();
    $check($css() === '' && $css(true) === '', 'No automatic opt-in');
    $check(!$p['TileAutoSelectionContrast'] && !$p['IPSViewAutoSelectionContrast'], 'Contrast defaults off');
    $p['VisuToolkitInstance'] = 8001;
    $p['IPSViewVisuToolkitInstance'] = 8002;
    $apply();
    $check(str_contains($css(), '--symc-info:#1188CC') && !str_contains($css(), '--visu-toolkit-'), 'Legacy status link');
    $p['VisualizationThemeUseCustomColors'] = true;
    $p['VisualizationThemeInformationColor'] = 0x112211;
    $p['IPSViewStyleInformationColor'] = 0x113311;
    $check(!str_contains($css(), '--symc-info:') && $call('IPSViewCustomStyle')['Information'] === '#113311', 'Legacy custom colors');
    $p['VisuToolkitColorSource'] = 8001;
    $p['IPSViewVisuToolkitColorSource'] = 8002;
    $apply();
    foreach ($fixture['roles'] + $fixture['palette'] as $role => $color) {
        $check(str_contains($css(), '--visu-toolkit-' . $role . ':' . $color), $role);
    }
    $check(!str_contains($css(), 'design-accent') && str_contains($css(true), '--visu-toolkit-info:#445566'), 'Independent palettes');
    $p['VisuToolkitUseDesign'] = $p['IPSViewVisuToolkitUseDesign'] = true;
    $apply();
    $check(str_contains($css(), '--visu-toolkit-selection:#D1F6F0;') && str_contains($css(), '--visu-toolkit-selection-text:#000000;'), 'Tile blend');
    $check(str_contains($css(true), '--visu-toolkit-selection:#00CDAB;') && str_contains($css(true), '--visu-toolkit-selection-text:#FFFFFF;'), 'Solid IPSView accent');
    $p['IPSViewAutoSelectionContrast'] = true;
    $apply();
    $check(str_contains($css(true), '--visu-toolkit-selection-text:#000000') && str_contains($css(), '--visu-toolkit-on-accent:#FFFFFF'), 'Independent correction');
    $p['TileAutoSelectionContrast'] = true;
    $apply();
    $check(str_contains($css(), '--visu-toolkit-on-accent:#000000'), 'Tile contrast');
    foreach ([false, true] as $ips) {
        $docs = $module instanceof LMNBStation ? [
            'history' => $call('buildHistoryWebContentDocument', '<div class="lmnb-history"></div>', $ips),
            'station' => $call('renderStationInformationDocument', '<div class="lmnb-station-info"></div>', $ips)
        ] : [
            'overview' => $call('renderOverviewWebContentDocument', '<div class="lmnb-web"><div class="lmnb-source"></div></div>', 'Test', $ips)
        ];
        foreach ($docs as $kind => $html) {
            $check(str_contains($html, $css($ips)), 'Rendered design for ' . $kind);
            $pages[$kind . (int) $ips] = $html;
        }
    }
    $form = json_decode(file_get_contents(dirname((new ReflectionClass($module))->getFileName()) . '/form.json'), true, 512, JSON_THROW_ON_ERROR);
    $build = function (array $form): array
    {
        $this->InsertVisualizationDesigners($form['elements'], $this->DesignerGuide(...));
        return $this->VisuToolkitForm($form);
    };
    $form = $build->call($module, $form);
    VisuToolkitCheck::form($form['elements'], 8001);
    $fields = [];
    $collect = static function (array $items) use (&$fields, &$collect): void
    {
        foreach ($items as $item) {
            if (isset($item['name'])) {
                $fields[$item['name']] = $item;
            }
            $collect($item['items'] ?? []);
        }
    };
    $collect($form['elements']);
    foreach (['', 'IPSView'] as $prefix) {
        $check(isset($fields[$prefix . 'VisuToolkitDesignSelection']), 'Design selector');
        $check(isset($fields[($prefix ?: 'Tile') . 'AutoSelectionContrast']), 'Contrast control');
        $check($fields[$prefix ? 'IPSViewStyleAccentColor' : 'VisualizationThemeAccentColor']['enabled'] === false, 'Bound color locked');
    }
    $check(str_contains($css(), '--symc-background:#FFFFFF;'), 'Native theme tokens');
    if ($module instanceof LMNBStation) {
        $p['HistoryEnabled'] = false;
        $p['HistoryPreset'] = 'lastweek';
        $p['StationCode'] = '';
        $pages['tile'] = $module->GetVisualizationTile();
        $check(str_contains($pages['tile'], 'id="visu-toolkit-status"'), 'Native SDK layer');
    }
    $cores[8001]['design']['accentColor'] = '#112244';
    unset($cores[8001]['design']['borderRadius']);
    $check($call('HandleVisuToolkitMessage', 9001, IM_CHANGESETTINGS), 'Linked tile change');
    $check(str_contains($css(), '--visu-toolkit-design-accent:#112244') && str_contains($css(true), '--visu-toolkit-design-accent:#00CDAB'), 'Independent live update');
    if ($module instanceof LMNBStation) {
        $pages['push'] = end($module->pushes);
        $check($pages['push']['colors']['--visu-toolkit-design-accent'] === '#112244', 'SDK push');
    }
    $cores[8001] = $fixture;
    $p['IPSViewStyleSource'] = 3;
    $apply();
    $check($css(true) === '' && $css() !== '', 'Protected preset');
    $p['IPSViewStyleSource'] = 0;
    $status[8001] = 104;
    $apply();
    $check($css() === '' && $css(true) !== '', 'Offline provider');
    $status[8001] = 102;
    $apply();
    $check(str_contains($css(), '#00CDAB'), 'Recovery');
    $p['VisuToolkitColorSource'] = $p['IPSViewVisuToolkitColorSource'] = 0;
    $apply();
    $check($css() === '' && $css(true) === '', 'Explicit off supersedes legacy links');
    $check($p['VisualizationThemeInformationColor'] === 0x112211 && $p['IPSViewStyleInformationColor'] === 0x113311, 'Local values preserved');
}
echo in_array('--browser', $argv, true) ? json_encode($pages, JSON_THROW_ON_ERROR) : "LMNB Visu Toolkit tests passed.\n";
