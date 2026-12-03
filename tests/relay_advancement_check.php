<?php
require_once __DIR__ . '/../app/Helpers/RollTeamHelper.php';
require_once __DIR__ . '/../app/Helpers/RollMedalHelper.php';
require_once __DIR__ . '/../app/Helpers/RollScheduleHelper.php';

use App\Helpers\RollMedalHelper;
use App\Helpers\RollScheduleHelper;

$passed = 0;
$check = function (bool $cond, string $label) use (&$passed) {
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$label}\n");
        exit(1);
    }
    $passed++;
};

// 1. Default advancement for Relay (Kualifikasi -> Final, top 4, overall; Semi Final -> Final, top 4)
$advQual = RollScheduleHelper::resolveDefaultAdvancement('Kualifikasi', '3000M RELAY');
$check($advQual['next_round'] === 'Final' && $advQual['count'] === 4 && $advQual['rule'] === 'overall', 'Relay Kualifikasi defaults to Final top 4 overall');

$advSf = RollScheduleHelper::resolveDefaultAdvancement('Semi Final', '3000M RELAY');
$check($advSf['next_round'] === 'Final' && $advSf['count'] === 4, 'Relay Semi Final defaults to Final top 4');

// 2. parseTimeSortable treats 00.00.000 and 00:00.000 as slowest (PHP_INT_MAX), never 0
$check(RollMedalHelper::parseTimeSortable('00.00.000') === PHP_INT_MAX, '00.00.000 sorts as PHP_INT_MAX');
$check(RollMedalHelper::parseTimeSortable('00:00.000') === PHP_INT_MAX, '00:00.000 sorts as PHP_INT_MAX');
$check(RollMedalHelper::parseTimeSortable('01.42.500') < RollMedalHelper::parseTimeSortable('00.00.000'), 'Real time beats 00.00.000');

// 3. Relay Kualifikasi -> Final team grouping (same club separate via team_group_id, reserve retained, 00.00.000 not fastest)
$rawRelay = [
    // Heat 1: Team A1 (club 10, tg_a1, member 101 had 00.00.000 placeholder, member 102 has real time 01.42.500) + reserve 104
    ['skater_id' => 101, 'heat_name' => 'Heat 1', 'club_id' => 10, 'club_name' => 'KLUB A', 'team_name' => '', 'team_group_id' => 'tg_a1', 'time' => '00.00.000', 'rank' => 0],
    ['skater_id' => 102, 'heat_name' => 'Heat 1', 'club_id' => 10, 'club_name' => 'KLUB A', 'team_name' => '', 'team_group_id' => 'tg_a1', 'time' => '01.42.500', 'rank' => 2],
    // Heat 1: Team A2 (same club 10, tg_a2) -> fastest overall
    ['skater_id' => 105, 'heat_name' => 'Heat 1', 'club_id' => 10, 'club_name' => 'KLUB A', 'team_name' => '', 'team_group_id' => 'tg_a2', 'time' => '01.40.100', 'rank' => 1],
    // Heat 2: Team Zero (finished/saved with 00.00.000 — must NOT rank above real times!)
    ['skater_id' => 201, 'heat_name' => 'Heat 2', 'club_id' => 20, 'club_name' => 'KLUB B', 'team_name' => '', 'team_group_id' => 'tg_b1', 'time' => '00.00.000', 'rank' => 0],
    // Heat 2: Team C & Team D
    ['skater_id' => 301, 'heat_name' => 'Heat 2', 'club_id' => 30, 'club_name' => 'KLUB C', 'team_name' => '', 'team_group_id' => 'tg_c1', 'time' => '01.41.200', 'rank' => 1],
    ['skater_id' => 401, 'heat_name' => 'Heat 2', 'club_id' => 40, 'club_name' => 'KLUB D', 'team_name' => '', 'team_group_id' => 'tg_d1', 'time' => '01.43.800', 'rank' => 2],
];
$skaterToTeamIds = [
    101 => [101, 102, 103, 104],
    102 => [101, 102, 103, 104],
    105 => [105, 106, 107],
    201 => [201, 202, 203],
    301 => [301, 302, 303],
    401 => [401, 402, 403],
];

$grouped = RollMedalHelper::groupQualifyingEntries($rawRelay, true, $skaterToTeamIds);
$check(count($grouped) === 5, 'Two teams from same club kept separate (5 relay teams total)');

usort($grouped, [RollMedalHelper::class, 'compareAdvancementRows']);
$top4Groups = array_slice($grouped, 0, 4);
$check($top4Groups[0]['team_group_id'] === 'tg_a2' && $top4Groups[0]['time'] === '01.40.100', 'Fastest team (tg_a2, 01.40.100) seeds #1');
$check($top4Groups[1]['team_group_id'] === 'tg_c1' && $top4Groups[1]['time'] === '01.41.200', 'Second fastest team (tg_c1, 01.41.200) seeds #2');
$check($top4Groups[2]['team_group_id'] === 'tg_a1' && $top4Groups[2]['time'] === '01.42.500', 'Team tg_a1 promotes valid member time (01.42.500) and seeds #3');
$check(in_array(104, $top4Groups[2]['group_skater_ids'], true), 'Team tg_a1 retains reserve skater 104 in group_skater_ids');
$check($top4Groups[3]['team_group_id'] === 'tg_d1' && $top4Groups[3]['time'] === '01.43.800', 'Fourth fastest team (tg_d1, 01.43.800) seeds #4');
$check($grouped[4]['team_group_id'] === 'tg_b1', 'Zero-time team (00.00.000) eliminated cleanly at #5');

echo "ALL {$passed} RELAY ADVANCEMENT CHECKS PASSED\n";
