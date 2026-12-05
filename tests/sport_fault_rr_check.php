<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Helpers/RollMedalHelper.php';

use App\Helpers\RollMedalHelper;

$passed = 0;
$check = static function (bool $cond, string $msg) use (&$passed): void {
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$msg}\n");
        exit(1);
    }
    $passed++;
};

// 1. Helper status SF(RR)
$check(RollMedalHelper::isOkStatus('SF(RR)') === true, 'SF(RR) counts as valid finish');
$check(RollMedalHelper::isOkStatus('SF (RR)') === true, 'SF (RR) with space counts as valid finish');
$check(RollMedalHelper::isSportFaultStatus('sf (rr)') === true, 'isSportFaultStatus normalizes case and spacing');
$check(RollMedalHelper::resolveSubmittedResultStatus('sf (rr)', 0) === 'SF(RR)', 'resolveSubmittedResultStatus canonicalizes SF(RR)');
$check(RollMedalHelper::isOkStatus('DQ') === false, 'DQ remains non-finish');

// 2. Single-heat Final 1000m: Skater A (01.45.100) kena SF(RR) ditukar ke Rank 2 oleh Skater B (01.45.300, Rank 1)
$finalRows = [
    ['skater_id' => 1, 'club_id' => 10, 'club_name' => 'KLUB A', 'heat_name' => 'Heat 1', 'start_grid' => 1, 'time' => '01.45.100', 'rank' => 2, 'point' => 0, 'status' => 'SF(RR)'],
    ['skater_id' => 2, 'club_id' => 20, 'club_name' => 'KLUB B', 'heat_name' => 'Heat 1', 'start_grid' => 2, 'time' => '01.45.300', 'rank' => 1, 'point' => 0, 'status' => 'OK'],
    ['skater_id' => 3, 'club_id' => 30, 'club_name' => 'KLUB C', 'heat_name' => 'Heat 1', 'start_grid' => 3, 'time' => '01.46.000', 'rank' => 3, 'point' => 0, 'status' => 'OK'],
    ['skater_id' => 4, 'club_id' => 40, 'club_name' => 'KLUB D', 'heat_name' => 'Heat 1', 'start_grid' => 4, 'time' => null,        'rank' => null, 'point' => 0, 'status' => 'DQ'],
];
$sortedFinal = RollMedalHelper::sortAndGroupRaceResults($finalRows, 'DTT', false);
$check((int)$sortedFinal[0]['skater_id'] === 2 && (int)$sortedFinal[0]['rank'] === 1, 'KLUB B promoted to #1 after swap');
$check((int)$sortedFinal[1]['skater_id'] === 1 && $sortedFinal[1]['status'] === 'SF(RR)' && $sortedFinal[1]['time'] === '01.45.100', 'KLUB A (SF(RR)) placed #2 while preserving 01.45.100 time');
$check((int)$sortedFinal[2]['skater_id'] === 3, 'KLUB C remains #3');
$check((int)$sortedFinal[3]['skater_id'] === 4 && $sortedFinal[3]['status'] === 'DQ', 'DQ remains last');

// 3. Relegation multi-posisi (fastest swimmer relegated to rank 3) maintains transitive ordering
$relegated3 = [
    ['skater_id' => 1, 'heat_name' => 'Heat 1', 'start_grid' => 1, 'time' => '01.45.100', 'rank' => 3, 'point' => 0, 'status' => 'SF(RR)'],
    ['skater_id' => 2, 'heat_name' => 'Heat 1', 'start_grid' => 2, 'time' => '01.45.300', 'rank' => 1, 'point' => 0, 'status' => 'OK'],
    ['skater_id' => 3, 'heat_name' => 'Heat 1', 'start_grid' => 3, 'time' => '01.45.800', 'rank' => 2, 'point' => 0, 'status' => 'OK'],
];
$sortedReleg3 = RollMedalHelper::sortAndGroupRaceResults($relegated3, 'DTT', false);
$check(array_column($sortedReleg3, 'skater_id') === [2, 3, 1], 'Fastest swimmer relegated to rank 3 orders cleanly as 2, 3, 1');

// 4. hydratePelotonResults re-sorts even when all rows already have times (changed === false, hasSportFault === true)
$pdo = new PDO('sqlite::memory:');
$pdo->exec('CREATE TABLE roll_event_results (id INTEGER PRIMARY KEY, event_id INTEGER, race_class_id INTEGER, skater_id INTEGER, heat_name TEXT, rank INTEGER, point INTEGER, time TEXT, status TEXT, is_official INTEGER, round TEXT, print_round_name TEXT)');
$pdo->exec("INSERT INTO roll_event_results VALUES
    (1, 5, 396, 1, 'Heat 1', 2, 0, '01.45.100', 'SF(RR)', 0, 'Final', 'Final'),
    (2, 5, 396, 2, 'Heat 1', 1, 0, '01.45.300', 'OK',     0, 'Final', 'Final')
");
// Raw SQL ordered by time ASC would wrongly put skater 1 first; hydratePelotonResults corrects to rank order
$rawTimeAsc = [
    ['result_id' => 1, 'skater_id' => 1, 'heat_name' => 'Heat 1', 'start_grid' => 1, 'rank' => 2, 'point' => 0, 'time' => '01.45.100', 'status' => 'SF(RR)', 'round' => 'Final'],
    ['result_id' => 2, 'skater_id' => 2, 'heat_name' => 'Heat 1', 'start_grid' => 2, 'rank' => 1, 'point' => 0, 'time' => '01.45.300', 'status' => 'OK',     'round' => 'Final'],
];
$hydratedAll = RollMedalHelper::hydratePelotonResults($pdo, 5, 396, 'Final', $rawTimeAsc, 'DTT', false, false);
$check((int)$hydratedAll[0]['skater_id'] === 2 && (int)$hydratedAll[1]['skater_id'] === 1, 'hydratePelotonResults enforces SF(RR) swapped order in all mode');
$hydratedPerHeat = RollMedalHelper::hydratePelotonResults($pdo, 5, 396, 'Final', $rawTimeAsc, 'DTT', false, true);
$check((int)$hydratedPerHeat[0]['skater_id'] === 2 && (int)$hydratedPerHeat[1]['skater_id'] === 1, 'hydratePelotonResults enforces SF(RR) swapped order in per_heat mode');

// 5. Advancement (generate_next_round): enrichReadjustedRankKeys + compareAdvancementRows promotes Heat Winner #1 ahead of relegated #2 SF(RR)
$advInput = RollMedalHelper::enrichReadjustedRankKeys([
    ['skater_id' => 1, 'heat_name' => 'Heat 1', 'rank' => 2, 'time' => '01.45.100', 'status' => 'SF(RR)'],
    ['skater_id' => 2, 'heat_name' => 'Heat 1', 'rank' => 1, 'time' => '01.45.300', 'status' => 'OK'],
]);
usort($advInput, [RollMedalHelper::class, 'compareAdvancementRows']);
$check((int)$advInput[0]['skater_id'] === 2 && (int)$advInput[1]['skater_id'] === 1, 'Advancement picks promoted rank 1 ahead of faster SF(RR) rank 2');

// 6. Medal tally (computeStandingsFromData): Gold -> KLUB B (#1), Silver -> KLUB A (#2 SF(RR)), Bronze -> KLUB C (#3)
$standings = RollMedalHelper::computeStandingsFromData(
    [['id' => 396, 'race_number' => '211', 'class_name' => 'Speed', 'distance_name' => '1000m', 'group_name' => 'KU A', 'gender' => 'Putri']],
    [396 => [
        ['skater_id' => 1, 'club_id' => 10, 'club_name' => 'KLUB A'],
        ['skater_id' => 2, 'club_id' => 20, 'club_name' => 'KLUB B'],
        ['skater_id' => 3, 'club_id' => 30, 'club_name' => 'KLUB C'],
        ['skater_id' => 4, 'club_id' => 40, 'club_name' => 'KLUB D'],
    ]],
    [396 => ['Final' => $finalRows]],
    [],
    'club',
    ['min_rule_enabled' => 1, 'min_gold' => 3, 'min_silver' => 4, 'min_bronze' => 4]
);
$speedRows = [];
foreach ($standings['standings']['Speed'] as $t) {
    $speedRows[$t['club_name']] = $t;
}
$check(($speedRows['KLUB B']['gold'] ?? 0) === 1, 'KLUB B earns Gold medal after opponent SF(RR) swap');
$check(($speedRows['KLUB A']['silver'] ?? 0) === 1 && ($speedRows['KLUB A']['gold'] ?? 0) === 0, 'KLUB A (SF(RR) #2) earns Silver, not Gold');
$check(($speedRows['KLUB C']['bronze'] ?? 0) === 1, 'KLUB C earns Bronze medal');
$check(!isset($speedRows['KLUB D']), 'KLUB D (DQ) receives zero medals');

echo "ALL {$passed} SPORT FAULT SF(RR) CHECKS PASSED\n";
