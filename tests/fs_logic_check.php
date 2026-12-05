<?php
require_once __DIR__ . '/../app/Helpers/RollTeamHelper.php';
require_once __DIR__ . '/../app/Helpers/RollMedalHelper.php';

use App\Helpers\RollMedalHelper;
use App\Helpers\RollTeamHelper;

$passed = 0;
$check = function (bool $cond, string $label) use (&$passed) {
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$label}\n");
        exit(1);
    }
    $passed++;
};

// 1. FS 1 tetap sah bertanding dan layak medali / ranking
$check(RollMedalHelper::isOkStatus('OK') === true, 'OK is valid finish status');
$check(RollMedalHelper::isOkStatus('FS 1') === true, 'FS 1 is valid finish status');
$check(RollMedalHelper::isOkStatus('FS') === true, 'Legacy FS is valid finish status');
$check(RollMedalHelper::isOkStatus('DQ') === false, 'DQ is not valid finish status');

// 2. False start detection
$check(RollMedalHelper::isFalseStartStatus('FS 1') === true, 'FS 1 recognized as false start');
$check(RollMedalHelper::isFalseStartStatus('FS') === true, 'FS recognized as false start');
$check(RollMedalHelper::isFalseStartStatus('OK') === false, 'OK is not false start');

// 3. Resolusi status saat simpan:
// - Babak ini FS 1 pertama kali -> tetap FS 1
$check(RollMedalHelper::resolveSubmittedResultStatus('FS 1', 0) === 'FS 1', 'First FS 1 stays FS 1');
// - Membawa FS 1 dari babak lalu, lalu di babak ini start bersih (OK) -> tetap OK (tidak salah DQ!)
$check(RollMedalHelper::resolveSubmittedResultStatus('OK', 1) === 'OK', 'Clean start in next round with prior FS stays OK (no false DQ)');
// - Membawa FS 1 dari babak lalu, lalu di babak ini FS lagi -> otomatis DQ
$check(RollMedalHelper::resolveSubmittedResultStatus('FS 1', 1) === 'DQ', 'Second FS in next round converts to DQ');
// - Dalam babak yang sama kena 2x FS (memilih FS 2 / FS 2 (DQ)) -> otomatis DQ
$check(RollMedalHelper::resolveSubmittedResultStatus('FS 2', 0) === 'DQ', 'Direct FS 2 converts to DQ');
$check(RollMedalHelper::resolveSubmittedResultStatus('FS 2 (DQ)', 0) === 'DQ', 'FS 2 (DQ) label converts to DQ');

// 4. Hitung medali & sorting untuk atlet FS 1 yang finish tercepat (Rank 1)
$classes = [
    ['id' => 10, 'class_name' => 'Speed', 'distance_name' => '500m +D', 'category_name' => ''],
];
$startingByClass = [
    10 => [
        ['skater_id' => 1, 'club_id' => 100, 'club_name' => 'Klub A'],
        ['skater_id' => 2, 'club_id' => 200, 'club_name' => 'Klub B'],
        ['skater_id' => 3, 'club_id' => 300, 'club_name' => 'Klub C'],
        ['skater_id' => 4, 'club_id' => 400, 'club_name' => 'Klub D'],
    ],
];
$resultsByClass = [
    10 => [
        'Final' => [
            ['skater_id' => 1, 'club_id' => 100, 'club_name' => 'Klub A', 'round' => 'Final', 'heat_name' => 'Final', 'rank' => 1, 'point' => 0, 'time' => '00.45.100', 'status' => 'FS 1'],
            ['skater_id' => 2, 'club_id' => 200, 'club_name' => 'Klub B', 'round' => 'Final', 'heat_name' => 'Final', 'rank' => 2, 'point' => 0, 'time' => '00.46.200', 'status' => 'OK'],
            ['skater_id' => 4, 'club_id' => 400, 'club_name' => 'Klub D', 'round' => 'Final', 'heat_name' => 'Final', 'rank' => 3, 'point' => 0, 'time' => '00.47.300', 'status' => 'OK'],
            ['skater_id' => 3, 'club_id' => 300, 'club_name' => 'Klub C', 'round' => 'Final', 'heat_name' => 'Final', 'rank' => null, 'point' => 0, 'time' => null, 'status' => 'DQ'],
        ],
    ],
];
$rankedResult = RollMedalHelper::computeStandingsFromData($classes, $startingByClass, $resultsByClass, [], 'club', ['min_rule_enabled' => 0]);
$speedKlub = [];
foreach ($rankedResult['standings']['Speed'] ?? [] as $row) {
    $speedKlub[$row['entity_name']] = $row;
}
$check(($speedKlub['Klub A']['gold'] ?? 0) === 1, 'FS 1 rank 1 finisher keeps Gold medal');
$check(($speedKlub['Klub B']['silver'] ?? 0) === 1, 'OK rank 2 finisher keeps Silver medal');
$check(($speedKlub['Klub D']['bronze'] ?? 0) === 1, 'OK rank 3 finisher keeps Bronze medal');
$check(($speedKlub['Klub C']['bronze'] ?? 0) === 0 && ($speedKlub['Klub C']['gold'] ?? 0) === 0, 'DQ athlete (2x FS) earns no medal');

// 5. buildResultOrderBy() covers DTT, Eliminasi, PTP with FS 1 & '00:00.000' handling
$dttOrder = RollMedalHelper::buildResultOrderBy('DTT', false, false);
$check(strpos($dttOrder, "'OK', 'FS 1', 'FS'") !== false && strpos($dttOrder, "'SF(RR)'") !== false, 'DTT orderBy treats FS 1 and SF(RR) alongside OK');
$check(strpos($dttOrder, "00:00.000") !== false, 'DTT orderBy pushes 00:00.000 empty times to bottom');
$check(strpos($dttOrder, "REPLACE(r.time, ':', '.') ASC") < strpos($dttOrder, "r.rank ASC"), 'DTT All-Heat sorts by time before heat rank');

$elimOrder = RollMedalHelper::buildResultOrderBy('ELIMINASI', false, false);
$check(strpos($elimOrder, "r.rank ASC") < strpos($elimOrder, "REPLACE(r.time, ':', '.') ASC"), 'Eliminasi sorts by rank before time');

$ptpOrder = RollMedalHelper::buildResultOrderBy('PTP', false, false);
$check(strpos($ptpOrder, "COALESCE(r.point, 0) DESC") !== false, 'PTP sorts by points DESC');

// 6. groupResultRowsForDisplay() keeps two teams from same club separate when team_group_id differs
$relayDisplay = RollTeamHelper::groupResultRowsForDisplay([
    ['heat_name' => 'Heat 1', 'team_group_id' => 'tg_1', 'club_id' => 10, 'club_name' => 'JATIM', 'team_name' => '', 'skater_id' => 1, 'skater_name' => 'A', 'bib_number' => '001'],
    ['heat_name' => 'Heat 1', 'team_group_id' => 'tg_1', 'club_id' => 10, 'club_name' => 'JATIM', 'team_name' => '', 'skater_id' => 2, 'skater_name' => 'B', 'bib_number' => '002'],
    ['heat_name' => 'Heat 1', 'team_group_id' => 'tg_2', 'club_id' => 10, 'club_name' => 'JATIM', 'team_name' => '', 'skater_id' => 3, 'skater_name' => 'C', 'bib_number' => '003'],
]);
$check(count($relayDisplay) === 2 && count($relayDisplay[0]['members']) === 2 && count($relayDisplay[1]['members']) === 1, 'Relay display keeps distinct team_group_id teams from same club separate');

echo "ALL FS LOGIC CHECKS PASSED ({$passed} assertions)\n";
