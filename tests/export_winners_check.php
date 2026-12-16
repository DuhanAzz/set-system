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

// 1. Format detection & round selection
$check(RollMedalHelper::detectRaceFormat('DTT 200M') === 'DTT', 'DTT detected');
$check(RollMedalHelper::detectRaceFormat('500M SPRINT') === 'DTT', '500M Sprint uses time-first DTT ordering');
$check(RollMedalHelper::detectRaceFormat('5000M ELIMINASI') === 'ELIMINASI', 'Eliminasi detected');
$check(RollMedalHelper::detectRaceFormat('10000M PTP') === 'PTP', 'PTP detected');
$check(RollTeamHelper::classifyDistance('TEAM SPRINT 500M') === 'ttt', 'Team Sprint detected as team race');
$check(RollTeamHelper::classifyDistance('3000M RELAY') === 'relay', 'Relay detected as team race');

$check(RollMedalHelper::selectHighestCompletedRound(['Kualifikasi', 'Final']) === 'Final', 'Final preferred when completed');
$check(RollMedalHelper::selectHighestCompletedRound(['Kualifikasi', 'Semi Final']) === 'Semi Final', 'Highest round chosen without Final');
$check(RollMedalHelper::selectHighestCompletedRound([]) === null, 'Empty rounds returns null');

// 2. hasRecordedResult prevents fake medals from unrecorded startlist rows
$check(RollMedalHelper::hasRecordedResult(['time' => '00.00.000', 'rank' => 0, 'point' => 0]) === false, 'Empty 00.00.000 row is unrecorded');
$check(RollMedalHelper::hasRecordedResult(['time' => '00.21.911', 'rank' => 0, 'point' => 0]) === true, 'Recorded time counts');
$check(RollMedalHelper::hasRecordedResult(['time' => '00.00.000', 'rank' => 2, 'point' => 0]) === true, 'Eliminasi rank > 0 counts');
$check(RollMedalHelper::hasRecordedResult(['time' => '00.00.000', 'rank' => 0, 'point' => 10]) === true, 'PTP point > 0 counts');

// 3. Multi-heat DTT: must sort by time ASC across heats, NOT heat rank ASC; FS 1 keeps podium, DQ & unrecorded stay behind
$dttRows = [
    ['skater_id' => 1, 'heat_name' => 'Heat 1', 'rank' => 1, 'time' => '00.24.000', 'status' => 'OK'],
    ['skater_id' => 2, 'heat_name' => 'Heat 3', 'rank' => 1, 'time' => '00.21.900', 'status' => 'OK'],
    ['skater_id' => 3, 'heat_name' => 'Heat 3', 'rank' => 2, 'time' => '00.22.500', 'status' => 'OK'],
    ['skater_id' => 4, 'heat_name' => 'Heat 2', 'rank' => 1, 'time' => '00.22.900', 'status' => 'FS 1'],
    ['skater_id' => 5, 'heat_name' => 'Heat 2', 'rank' => 0, 'time' => '00.20.000', 'status' => 'DQ'],
    ['skater_id' => 6, 'heat_name' => 'Heat 4', 'rank' => 0, 'time' => '00.00.000', 'status' => 'OK'],
];
$sortedDtt = RollMedalHelper::sortAndGroupRaceResults($dttRows, 'DTT', false);
$check((int)$sortedDtt[0]['skater_id'] === 2, 'Multi-heat DTT #1 is fastest Heat 3 Rank 1 (00.21.900)');
$check((int)$sortedDtt[1]['skater_id'] === 3, 'Multi-heat DTT #2 is Heat 3 Rank 2 (00.22.500) ahead of slower Heat 1 Rank 1');
$check((int)$sortedDtt[2]['skater_id'] === 4 && $sortedDtt[2]['status'] === 'FS 1', 'FS 1 ranks #3 on podium');
$check((int)$sortedDtt[3]['skater_id'] === 1, 'Heat 1 Rank 1 (00.24.000) is #4');
$check(!RollMedalHelper::isOkStatus($sortedDtt[4]['status']) || !RollMedalHelper::hasRecordedResult($sortedDtt[4]), 'DQ / unrecorded remain behind podium');

// 4. PTP: must sort by point DESC before heat/local rank
$ptpRows = [
    ['skater_id' => 10, 'heat_name' => 'Final', 'rank' => 2, 'point' => 15, 'time' => '15.10.000', 'status' => 'OK'],
    ['skater_id' => 11, 'heat_name' => 'Final', 'rank' => 1, 'point' => 10, 'time' => '15.05.000', 'status' => 'OK'],
    ['skater_id' => 12, 'heat_name' => 'Final', 'rank' => 3, 'point' => 12, 'time' => '15.12.000', 'status' => 'OK'],
];
$sortedPtp = RollMedalHelper::sortAndGroupRaceResults($ptpRows, 'PTP', false);
$check((int)$sortedPtp[0]['skater_id'] === 10, 'PTP #1 has highest points (15)');
$check((int)$sortedPtp[1]['skater_id'] === 12, 'PTP #2 has second highest points (12)');
$check((int)$sortedPtp[2]['skater_id'] === 11, 'PTP #3 has third highest points (10)');

// 5. Team / Relay grouping via team_group_id (two teams with same club_id remain separate)
$relayRows = [
    ['skater_id' => 21, 'skater_name' => 'A1', 'bib_number' => '101', 'club_id' => 5, 'team_group_id' => 'tg_alpha', 'team_name' => 'TEAM A', 'heat_name' => 'Final', 'time' => '04.12.100', 'status' => 'OK'],
    ['skater_id' => 22, 'skater_name' => 'A2', 'bib_number' => '102', 'club_id' => 5, 'team_group_id' => 'tg_alpha', 'team_name' => 'TEAM A', 'heat_name' => 'Final', 'time' => '04.12.100', 'status' => 'OK'],
    ['skater_id' => 23, 'skater_name' => 'B1', 'bib_number' => '103', 'club_id' => 5, 'team_group_id' => 'tg_beta',  'team_name' => 'TEAM B', 'heat_name' => 'Final', 'time' => '04.10.500', 'status' => 'OK'],
    ['skater_id' => 24, 'skater_name' => 'B2', 'bib_number' => '104', 'club_id' => 5, 'team_group_id' => 'tg_beta',  'team_name' => 'TEAM B', 'heat_name' => 'Final', 'time' => '04.10.500', 'status' => 'OK'],
];
$sortedRelay = RollMedalHelper::sortAndGroupRaceResults($relayRows, 'DTT', true);
$check(count($sortedRelay) === 2, 'Two relay teams from same club kept separate via team_group_id');
$check($sortedRelay[0]['team_name'] === 'TEAM B' && count($sortedRelay[0]['members']) === 2, 'Faster TEAM B ranks #1 with 2 members');
$check($sortedRelay[1]['team_name'] === 'TEAM A' && count($sortedRelay[1]['members']) === 2, 'TEAM A ranks #2 with 2 members');

// 6. Legacy Pair entries from same club without team_group_id must split by Pair quota (2 per team), never collapsing 3+ skaters
$pairLegacyRows = [
    ['entry_id' => 101, 'created_at' => '2026-12-01 08:00:00', 'race_class_id' => 77, 'skater_id' => 31, 'skater_name' => 'P1A', 'bib_number' => '201', 'club_id' => 9, 'club_name' => 'KLUB X', 'team_group_id' => '', 'team_name' => 'KLUB X', 'heat_name' => 'Final', 'time' => '00.45.100', 'status' => 'OK'],
    ['entry_id' => 102, 'created_at' => '2026-12-01 08:00:00', 'race_class_id' => 77, 'skater_id' => 32, 'skater_name' => 'P1B', 'bib_number' => '202', 'club_id' => 9, 'club_name' => 'KLUB X', 'team_group_id' => '', 'team_name' => 'KLUB X', 'heat_name' => 'Final', 'time' => '00.00.000', 'status' => 'OK'],
    ['entry_id' => 103, 'created_at' => '2026-12-01 08:05:00', 'race_class_id' => 77, 'skater_id' => 33, 'skater_name' => 'P2A', 'bib_number' => '203', 'club_id' => 9, 'club_name' => 'KLUB X', 'team_group_id' => '', 'team_name' => 'KLUB X', 'heat_name' => 'Final', 'time' => '00.47.200', 'status' => 'OK'],
    ['entry_id' => 104, 'created_at' => '2026-12-01 08:05:00', 'race_class_id' => 77, 'skater_id' => 34, 'skater_name' => 'P2B', 'bib_number' => '204', 'club_id' => 9, 'club_name' => 'KLUB X', 'team_group_id' => '', 'team_name' => 'KLUB X', 'heat_name' => 'Final', 'time' => '00.47.200', 'status' => 'OK'],
];
$sortedPairLegacy = RollMedalHelper::sortAndGroupRaceResults($pairLegacyRows, 'DTT', true, 'PAIR 500M', RollTeamHelper::getDefaultQuotas());
$check(count($sortedPairLegacy) === 2, 'Two legacy Pair teams from same club without team_group_id split into 2 teams');
$check(count($sortedPairLegacy[0]['members']) === 2 && $sortedPairLegacy[0]['time'] === '00.45.100', 'First Pair keeps 2 members and recorded time despite empty partner time');
$check(array_column($sortedPairLegacy[0]['members'], 'name') === ['P1A', 'P1B'], 'First Pair stays [P1A, P1B] by entry_id/submit timestamp');
$check(count($sortedPairLegacy[1]['members']) === 2 && $sortedPairLegacy[1]['time'] === '00.47.200', 'Second Pair keeps 2 members [P2A, P2B]');

// 7. Asymmetric recorded Pair member: entry_id smaller has empty time, second member has recorded time -> representative keeps recorded time & 2 members
$pairAsymRows = [
    ['entry_id' => 201, 'created_at' => '2026-12-01 09:00:00', 'race_class_id' => 78, 'skater_id' => 41, 'skater_name' => 'FirstEmpty', 'bib_number' => '301', 'club_id' => 12, 'club_name' => 'KLUB Y', 'team_group_id' => 'tg_asym', 'team_name' => 'KLUB Y', 'heat_name' => 'Final', 'time' => '00.00.000', 'rank' => 0, 'status' => 'OK'],
    ['entry_id' => 202, 'created_at' => '2026-12-01 09:00:00', 'race_class_id' => 78, 'skater_id' => 42, 'skater_name' => 'SecondTimed', 'bib_number' => '302', 'club_id' => 12, 'club_name' => 'KLUB Y', 'team_group_id' => 'tg_asym', 'team_name' => 'KLUB Y', 'heat_name' => 'Final', 'time' => '00.41.500', 'rank' => 1, 'status' => 'OK'],
];
$sortedPairAsym = RollMedalHelper::sortAndGroupRaceResults($pairAsymRows, 'DTT', true, 'PAIR 500M', RollTeamHelper::getDefaultQuotas());
$check(count($sortedPairAsym) === 1 && count($sortedPairAsym[0]['members']) === 2, 'Asymmetric Pair groups into 1 team with 2 members');
$check($sortedPairAsym[0]['time'] === '00.41.500' && (int)$sortedPairAsym[0]['rank'] === 1, 'Representative inherits recorded time & rank from timed partner');

echo "ALL {$passed} WINNER EXPORT CHECKS PASSED\n";
