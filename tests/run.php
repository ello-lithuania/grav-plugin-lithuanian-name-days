<?php

// php tests/run.php

require __DIR__ . '/../classes/NameDays.php';

use Grav\Plugin\LithuanianNameDays\NameDays;

$n = new NameDays();
$failed = 0;
$check = static function (string $what, $got, $want) use (&$failed): void {
    $ok = $got === $want;
    $failed += $ok ? 0 : 1;
    echo ($ok ? 'ok   ' : 'FAIL ') . $what . ($ok ? '' : ': ' . json_encode($got, JSON_UNESCAPED_UNICODE)) . "\n";
};
$zone = new DateTimeZone('Europe/Vilnius');

$year = [];
for ($d = new DateTimeImmutable('2028-01-01', $zone); $d->format('Y') === '2028'; $d = $d->modify('+1 day')) {
    $year[] = count($n->days($d)[0]['names']);
}
$check('a leap year has 366 days', count($year), 366);
$check('every day has a name', min($year) > 0, true);

$row = $n->days(new DateTimeImmutable('2026-12-31 23:59', $zone), 2);
$check('31 December is followed by 1 January', $row[1]['date']->format('Y-m-d'), '2027-01-01');
$check('names of 1 January', $row[1]['names'][0], 'Arvaidas');
$check('time zone is kept', $row[0]['date']->getTimezone()->getName(), 'Europe/Vilnius');
$check('summer time change', $n->days(new DateTimeImmutable('2026-03-28 03:30', $zone), 3)[2]['date']->format('m-d'), '03-30');
$check('at least 1 day', count($n->days(new DateTimeImmutable(), 0)), 1);
$check('at most 7 days', count($n->days(new DateTimeImmutable(), 99)), 7);
$check('limit', count($n->days(new DateTimeImmutable('2026-01-01'), 1, 2)[0]['names']), 2);
$check('Jonas is on 24 June', in_array('06-24', $n->datesOf(' jonas '), true), true);
$check('letters outside ASCII', in_array('01-01', $n->datesOf('ARVAIDĖ'), true), true);
$check('unknown name', $n->datesOf('Xyz'), []);
$check('missing data file', (new NameDays(__DIR__ . '/none.json'))->days(new DateTimeImmutable())[0]['names'], []);

exit($failed ? 1 : 0);
