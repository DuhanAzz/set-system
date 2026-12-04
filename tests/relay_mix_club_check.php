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

// 1. Relay Mix Club with shared team_group_id keeps distinct skater clubs intact inside 1 unified team
$mixEntries = [
    ['entry_id' => 1, 'race_class_id' => 50, 'skater_id' => 501, 'club_id' => 10, 'club_name' => 'KLUB ALPHA', 'skater_name' => 'Atlet 1', 'team_name' => 'MIX GARUDA', 'team_group_id' => 'tg_mix_9ff5bc', 'team_role' => 'inti', 'distance_name' => '3000M RELAY'],
    ['entry_id' => 2, 'race_class_id' => 50, 'skater_id' => 502, 'club_id' => 20, 'club_name' => 'KLUB BETA',  'skater_name' => 'Atlet 2', 'team_name' => 'MIX GARUDA', 'team_group_id' => 'tg_mix_9ff5bc', 'team_role' => 'inti', 'distance_name' => '3000M RELAY'],
    ['entry_id' => 3, 'race_class_id' => 50, 'skater_id' => 503, 'club_id' => 30, 'club_name' => 'KLUB GAMMA', 'skater_name' => 'Atlet 3', 'team_name' => 'MIX GARUDA', 'team_group_id' => 'tg_mix_9ff5bc', 'team_role' => 'inti', 'distance_name' => '3000M RELAY'],
];

$grouped = RollTeamHelper::groupEntriesByTeam($mixEntries, RollTeamHelper::getDefaultQuotas());
$check(count($grouped) === 1 && count($grouped[0]['members']) === 3, 'Mix Club members sharing team_group_id stay unified as 1 team of 3');
$memberClubs = array_column($grouped[0]['members'], 'club_name');
$check($memberClubs === ['KLUB ALPHA', 'KLUB BETA', 'KLUB GAMMA'], 'Each Mix Club athlete preserves their own club_name');

// 2. RollMedalHelper excludes Mix Club (>1 distinct skater club_id) when exclude_mix_club = 1
$classes = [
    ['id' => 50, 'race_number' => 110, 'class_name' => 'Speed', 'group_name' => 'KU A', 'gender' => 'L', 'distance_name' => '3000M RELAY', 'category_name' => 'RESMI'],
];
$starting = [50 => $mixEntries];
$results = [
    50 => ['Final' => [
        ['skater_id' => 501, 'club_id' => 10, 'club_name' => 'KLUB ALPHA', 'team_name' => 'MIX GARUDA', 'team_group_id' => 'tg_mix_9ff5bc', 'heat_name' => 'Final', 'time' => '04.10.000', 'status' => 'OK'],
        ['skater_id' => 502, 'club_id' => 20, 'club_name' => 'KLUB BETA',  'team_name' => 'MIX GARUDA', 'team_group_id' => 'tg_mix_9ff5bc', 'heat_name' => 'Final', 'time' => '04.10.000', 'status' => 'OK'],
        ['skater_id' => 503, 'club_id' => 30, 'club_name' => 'KLUB GAMMA', 'team_name' => 'MIX GARUDA', 'team_group_id' => 'tg_mix_9ff5bc', 'heat_name' => 'Final', 'time' => '04.10.000', 'status' => 'OK'],
    ]],
];
$teamClubs = [50 => ['tg:tg_mix_9ff5bc' => [10 => true, 20 => true, 30 => true]]];

$excluded = RollMedalHelper::computeStandingsFromData($classes, $starting, $results, $teamClubs, 'club', [
    'min_rule_enabled' => 0,
    'exclude_mix_club' => 1,
]);
$check(count($excluded['mix_exclusions']) === 1 && $excluded['mix_exclusions'][0]['club_count'] === 3, 'Relay Mix Club (3 distinct clubs) detected in mix_exclusions');
$check(empty($excluded['standings']['Speed']), 'Mix Club gold medal excluded from Juara Umum Klub when rule active');

// 3. Static verification: print_full.php prioritizes s.club_id over e.club_id when joining roll_clubs
$printFullSrc = file_get_contents(__DIR__ . '/../views/roll/admin/pelotons/print_full.php');
$check($printFullSrc !== false && strpos($printFullSrc, 'LEFT JOIN roll_clubs cl ON COALESCE(NULLIF(s.club_id, 0), e.club_id) = cl.id') !== false, 'print_full.php joins roll_clubs via skater club_id first');
$check(strpos($printFullSrc, 'LEFT JOIN roll_clubs cl ON COALESCE(NULLIF(e.club_id, 0), s.club_id) = cl.id') === false, 'print_full.php no longer overwrites skater club_id with payer e.club_id');

// 4. groupResultRowsForDisplay() & partitionMixAndPureTeams() for print_result mix_mode switch
$mixedResultRows = [
    ['heat_name' => 'Final', 'team_group_id' => 'tg_pure', 'club_id' => 10, 'club_name' => 'KLUB ALPHA', 'team_name' => 'ALPHA A', 'skater_id' => 1, 'skater_name' => 'P1', 'bib_number' => '001', 'time' => '04.12.000', 'status' => 'OK'],
    ['heat_name' => 'Final', 'team_group_id' => 'tg_pure', 'club_id' => 10, 'club_name' => 'KLUB ALPHA', 'team_name' => 'ALPHA A', 'skater_id' => 2, 'skater_name' => 'P2', 'bib_number' => '002', 'time' => '04.12.000', 'status' => 'OK'],
    ['heat_name' => 'Final', 'team_group_id' => 'tg_mix',  'club_id' => 10, 'club_name' => 'KLUB ALPHA', 'team_name' => 'MIX GARUDA', 'skater_id' => 3, 'skater_name' => 'M1', 'bib_number' => '010', 'time' => '04.09.500', 'status' => 'OK'],
    ['heat_name' => 'Final', 'team_group_id' => 'tg_mix',  'club_id' => 20, 'club_name' => 'KLUB BETA',  'team_name' => 'MIX GARUDA', 'skater_id' => 4, 'skater_name' => 'M2', 'bib_number' => '011', 'time' => '04.09.500', 'status' => 'FS 1', 'has_fs' => true],
];
$displayTeams = RollTeamHelper::groupResultRowsForDisplay($mixedResultRows, true);
$check(count($displayTeams) === 2, 'groupResultRowsForDisplay returns 1 pure + 1 mix team');
$check($displayTeams[0]['is_mix_club'] === false && empty($displayTeams[0]['has_fs']), 'Pure club team has is_mix_club = false and no FS');
$check($displayTeams[1]['is_mix_club'] === true && $displayTeams[1]['club_names'] === ['KLUB ALPHA', 'KLUB BETA'], 'Mix club team flagged true with all member club_names');
$check(!empty($displayTeams[1]['has_fs']), 'Relay team inherits has_fs = true when any member has FS 1');

$parts = RollTeamHelper::partitionMixAndPureTeams($displayTeams);
$check(count($parts['pure']) === 1 && $parts['pure'][0]['team_name'] === 'ALPHA A', 'Pure relay partition isolates pure teams');
$check(count($parts['mix']) === 1 && $parts['mix'][0]['team_name'] === 'MIX GARUDA', 'Mix relay partition isolates mix teams');

echo "ALL {$passed} RELAY MIX CLUB CHECKS PASSED\n";
