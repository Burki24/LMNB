<?php

declare(strict_types=1);

use Burki24\SymconModuleHelper\DateHelper;

require_once __DIR__ . '/../libs/helper/DateHelper.php';

final class DateHelperProbe
{
    use DateHelper;

    /**
     * Format
     *
     * Exposes date formatting for the regression test.
     *
     * Delegates to the protected helper method without changing its result.
     *
     * @param mixed  $value  Date value to format.
     * @param string $format DateTime output format.
     *
     * @return string Formatted date or helper fallback.
     */
    public function Format(mixed $value, string $format = 'd.m.Y'): string
    {
        return $this->FormatDate($value, $format);
    }
}

$probe = new DateHelperProbe();

if ($probe->Format('2026-07-26') !== '26.07.2026') {
    throw new RuntimeException('Default date format was not applied correctly.');
}
if ($probe->Format('2026-07-26', 'Y/m/d') !== '2026/07/26') {
    throw new RuntimeException('Custom date format was not applied correctly.');
}
if ($probe->Format('not-a-date') !== 'not-a-date') {
    throw new RuntimeException('Unparseable date text must be preserved.');
}
if ($probe->Format('Europe/Definitely_Not_A_Timezone') !== 'Europe/Definitely_Not_A_Timezone') {
    throw new RuntimeException('Malformed timezone-like text must be preserved.');
}
if ($probe->Format('') !== '') {
    throw new RuntimeException('Empty date text must remain empty.');
}
if ($probe->Format(null) !== '') {
    throw new RuntimeException('Non-string date values must return an empty string.');
}

echo "DateHelper regression test passed.\n";
