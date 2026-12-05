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

// 5. Legacy Relay Mix team WITHOUT team_group_id (3 skaters across 2 clubs sharing team_name = POWER CHAIN) stays 1 team
$legacyMixEntries = [
    ['entry_id' => 101, 'race_class_id' => 60, 'skater_id' => 601, 'club_id' => 11, 'club_name' => 'Victorious Roller Club Jepara', 'skater_name' => 'MUHAMMAD RAFFASYA', 'bib_number' => '106', 'team_name' => 'POWER CHAIN', 'team_group_id' => null, 'team_role' => 'inti', 'distance_name' => 'Relay 3000m'],
    ['entry_id' => 102, 'race_class_id' => 60, 'skater_id' => 602, 'club_id' => 22, 'club_name' => 'Balance Inline Skate Academy', 'skater_name' => 'KIZASHI DZAKI', 'bib_number' => '484', 'team_name' => 'POWER CHAIN', 'team_group_id' => null, 'team_role' => 'inti', 'distance_name' => 'Relay 3000m'],
    ['entry_id' => 103, 'race_class_id' => 60, 'skater_id' => 603, 'club_id' => 22, 'club_name' => 'Balance Inline Skate Academy', 'skater_name' => 'KYOSHI RIFQIE', 'bib_number' => '485', 'team_name' => 'POWER CHAIN', 'team_group_id' => null, 'team_role' => 'inti', 'distance_name' => 'Relay 3000m'],
];
$legacyGrouped = RollTeamHelper::groupEntriesByTeam($legacyMixEntries, RollTeamHelper::getDefaultQuotas());
$check(count($legacyGrouped) === 1 && count($legacyGrouped[0]['members']) === 3 && $legacyGrouped[0]['display_name'] === 'POWER CHAIN', 'Legacy Mix team without team_group_id stays unified in 1 NAMA TIM column/group');
$legacyClubs = array_column($legacyGrouped[0]['members'], 'club_name');
$check($legacyClubs === ['Victorious Roller Club Jepara', 'Balance Inline Skate Academy', 'Balance Inline Skate Academy'], 'Legacy Mix members still keep their distinct club_name per skater');

$legacyResGrouped = RollTeamHelper::groupResultRowsForDisplay($legacyMixEntries, false);
$check(count($legacyResGrouped) === 1 && !empty($legacyResGrouped[0]['is_mix_club']), 'Legacy Mix team without team_group_id stays unified in results & flagged is_mix_club');

// 6. Two different clubs sharing identical non-empty team_name without team_group_id (> max quota) still split cleanly by club
$sameNameTwoClubs = array_merge(
    array_map(static fn($i) => ['entry_id' => 200 + $i, 'race_class_id' => 61, 'skater_id' => 700 + $i, 'club_id' => 31, 'club_name' => 'Klub A', 'skater_name' => 'A' . $i, 'team_name' => 'GARUDA', 'team_group_id' => null, 'distance_name' => 'Relay 3000m'], [1, 2, 3]),
    array_map(static fn($i) => ['entry_id' => 210 + $i, 'race_class_id' => 61, 'skater_id' => 710 + $i, 'club_id' => 32, 'club_name' => 'Klub B', 'skater_name' => 'B' . $i, 'team_name' => 'GARUDA', 'team_group_id' => null, 'distance_name' => 'Relay 3000m'], [1, 2, 3])
);
$splitTwoClubs = RollTeamHelper::groupEntriesByTeam($sameNameTwoClubs, RollTeamHelper::getDefaultQuotas());
$check(count($splitTwoClubs) === 2 && count($splitTwoClubs[0]['members']) === 3 && count($splitTwoClubs[1]['members']) === 3, 'Same team_name used by two full separate clubs (>max quota) still splits cleanly');

// 7. summarizeManualEntries separates Mix Club teams, Pure Club teams, and Individual entries cleanly
$manualSampleRows = [
    ['entry_id' => 301, 'race_class_id' => 70, 'skater_id' => 801, 'club_id' => 11, 'club_name' => 'KISS', 'skater_name' => 'ATLET 1', 'team_name' => 'TEAM MIX ALPHA', 'team_group_id' => 'tg_mix_1', 'team_role' => 'inti', 'distance_name' => 'Relay 1800m', 'class_name' => 'SPEED', 'group_name' => 'KU C', 'class_gender' => 'Putri', 'manual_invoice_code' => 'MAN-100', 'payment_status' => 'Paid'],
    ['entry_id' => 302, 'race_class_id' => 70, 'skater_id' => 802, 'club_id' => 22, 'club_name' => 'MEDAN INLINE SKATE', 'skater_name' => 'ATLET 2', 'team_name' => 'TEAM MIX ALPHA', 'team_group_id' => 'tg_mix_1', 'team_role' => 'inti', 'distance_name' => 'Relay 1800m', 'class_name' => 'SPEED', 'group_name' => 'KU C', 'class_gender' => 'Putri', 'manual_invoice_code' => 'MAN-100', 'payment_status' => 'Paid'],
    ['entry_id' => 303, 'race_class_id' => 70, 'skater_id' => 803, 'club_id' => 22, 'club_name' => 'MEDAN INLINE SKATE', 'skater_name' => 'ATLET 3', 'team_name' => 'TEAM MIX ALPHA', 'team_group_id' => 'tg_mix_1', 'team_role' => 'inti', 'distance_name' => 'Relay 1800m', 'class_name' => 'SPEED', 'group_name' => 'KU C', 'class_gender' => 'Putri', 'manual_invoice_code' => 'MAN-100', 'payment_status' => 'Paid'],
    ['entry_id' => 304, 'race_class_id' => 71, 'skater_id' => 804, 'club_id' => 11, 'club_name' => 'KISS', 'skater_name' => 'ATLET 4', 'team_name' => 'KISS PURE', 'team_group_id' => 'tg_pure_1', 'team_role' => 'inti', 'distance_name' => 'Relay 1800m', 'class_name' => 'SPEED', 'group_name' => 'KU C', 'class_gender' => 'Putri', 'manual_invoice_code' => 'MAN-101', 'payment_status' => 'Unpaid'],
    ['entry_id' => 305, 'race_class_id' => 71, 'skater_id' => 805, 'club_id' => 11, 'club_name' => 'KISS', 'skater_name' => 'ATLET 5', 'team_name' => 'KISS PURE', 'team_group_id' => 'tg_pure_1', 'team_role' => 'inti', 'distance_name' => 'Relay 1800m', 'class_name' => 'SPEED', 'group_name' => 'KU C', 'class_gender' => 'Putri', 'manual_invoice_code' => 'MAN-101', 'payment_status' => 'Unpaid'],
    ['entry_id' => 306, 'race_class_id' => 71, 'skater_id' => 806, 'club_id' => 11, 'club_name' => 'KISS', 'skater_name' => 'ATLET 6', 'team_name' => 'KISS PURE', 'team_group_id' => 'tg_pure_1', 'team_role' => 'inti', 'distance_name' => 'Relay 1800m', 'class_name' => 'SPEED', 'group_name' => 'KU C', 'class_gender' => 'Putri', 'manual_invoice_code' => 'MAN-101', 'payment_status' => 'Unpaid'],
    ['entry_id' => 307, 'race_class_id' => 72, 'skater_id' => 807, 'club_id' => 11, 'club_name' => 'KISS', 'skater_name' => 'ATLET INDV', 'team_name' => null, 'team_group_id' => null, 'team_role' => null, 'distance_name' => '500m +D', 'class_name' => 'SPEED', 'group_name' => 'KU D', 'class_gender' => 'Putri', 'manual_invoice_code' => null, 'payment_status' => ''],
];
$manualSum = RollTeamHelper::summarizeManualEntries($manualSampleRows, RollTeamHelper::getDefaultQuotas());
$check(count($manualSum['all_teams']) === 2, 'summarizeManualEntries detects 2 team entries');
$check(count($manualSum['mix_teams']) === 1 && $manualSum['mix_teams'][0]['display_name'] === 'TEAM MIX ALPHA' && $manualSum['mix_teams'][0]['club_names'] === ['KISS', 'MEDAN INLINE SKATE'], 'summarizeManualEntries isolates Mix Club team with distinct club names');
$check(count($manualSum['pure_teams']) === 1 && $manualSum['pure_teams'][0]['display_name'] === 'KISS PURE' && !$manualSum['pure_teams'][0]['is_mix_club'], 'summarizeManualEntries isolates Pure Club team');
$check(count($manualSum['individu']) === 1 && $manualSum['individu'][0]['skater_name'] === 'ATLET INDV', 'summarizeManualEntries separates individual admin bypass entries');

// 8. Live Result & Publish Center support mix_mode (combined vs split) and Mix Club multi-club badge
$liveSheetSrc = file_get_contents(__DIR__ . '/../views/roll/live_result_sheet.php');
$check(
    strpos($liveSheetSrc, 'MIX CLUB') !== false
    && strpos($liveSheetSrc, 'partitionMixAndPureTeams') !== false
    && strpos($liveSheetSrc, '$renderClubHtml') !== false
    && strpos($liveSheetSrc, 'mix-switch-group') === false,
    'live_result_sheet renders MIX CLUB badge & multi-club list cleanly without public mix switcher'
);
$homeCtrlSrc = file_get_contents(__DIR__ . '/../app/Roll/Controllers/HomeController.php');
$check(
    strpos($homeCtrlSrc, "\$roundCfg['mix_mode']") !== false
    && strpos($homeCtrlSrc, "'mixMode' => \$mixMode") !== false,
    'HomeController resolves mix_mode from URL or published web_modes config'
);
$publishViewSrc = file_get_contents(__DIR__ . '/../views/roll/admin/results/publish.php');
$check(
    strpos($publishViewSrc, "'mix_mode'") !== false && strpos($publishViewSrc, '🔗 Jadi 1') !== false && strpos($publishViewSrc, '✂️ Pisah Mix') !== false,
    'Admin publish view provides Jadi 1 / Pisah Mix buttons for team classes'
);

// 9. attachMissingTeamMembersToResultRows catches 4th reserve member from another club omitted from roll_pelotons
$pdoRes = new PDO('sqlite::memory:');
$pdoRes->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdoRes->exec("CREATE TABLE roll_events (id INTEGER, team_pair_inti INTEGER, team_pair_cadangan INTEGER, team_ttt_inti INTEGER, team_ttt_cadangan INTEGER, team_relay_inti INTEGER, team_relay_cadangan INTEGER)");
$pdoRes->exec("CREATE TABLE roll_clubs (id INTEGER, club_name TEXT, province TEXT, city_province TEXT)");
$pdoRes->exec("CREATE TABLE roll_skaters (id INTEGER, club_id INTEGER, skater_name TEXT, gender TEXT, asal_sekolah TEXT, kota_kabupaten TEXT, provinsi TEXT)");
$pdoRes->exec("CREATE TABLE roll_entries (id INTEGER, event_id INTEGER, race_class_id INTEGER, skater_id INTEGER, club_id INTEGER, bib_number TEXT, team_name TEXT, team_group_id TEXT, team_role TEXT, is_manual INTEGER, manual_invoice_code TEXT, created_at TEXT)");
$pdoRes->exec("CREATE TABLE roll_payments (id INTEGER, event_id INTEGER, club_id INTEGER, status TEXT)");
$pdoRes->exec("CREATE TABLE roll_manual_payments (id INTEGER, event_id INTEGER, invoice_code TEXT, status TEXT)");
$pdoRes->exec("INSERT INTO roll_events VALUES (5, 2, 0, 3, 1, 3, 1)");
$pdoRes->exec("INSERT INTO roll_clubs VALUES (10, 'BISC', '', ''), (20, 'KLUB LUAR', '', '')");
$pdoRes->exec("INSERT INTO roll_skaters VALUES (1,10,'Inti 1','P','','',''), (2,10,'Inti 2','P','','',''), (3,10,'Inti 3','P','','',''), (4,20,'Cadangan Mix','P','','','')");
$pdoRes->exec("INSERT INTO roll_entries VALUES
    (1,5,464,1,10,'1022','BISC','tg_bisc','inti',1,NULL,'2026-12-01'),
    (2,5,464,2,10,'1025','BISC','tg_bisc','inti',1,NULL,'2026-12-01'),
    (3,5,464,3,10,'1034','BISC','tg_bisc','inti',1,NULL,'2026-12-01'),
    (4,5,464,4,10,'999','BISC','tg_bisc','cadangan',1,NULL,'2026-12-01')");
$pelotonOnly3 = [
    ['skater_id' => 1, 'entry_id' => 1, 'club_id' => 10, 'club_name' => 'BISC', 'bib_number' => '1022', 'team_name' => 'BISC', 'team_group_id' => 'tg_bisc', 'team_role' => 'inti', 'skater_name' => 'Inti 1', 'heat_name' => 'Heat 1', 'round' => 'Final', 'time' => '04.36.570', 'status' => 'OK'],
    ['skater_id' => 2, 'entry_id' => 2, 'club_id' => 10, 'club_name' => 'BISC', 'bib_number' => '1025', 'team_name' => 'BISC', 'team_group_id' => 'tg_bisc', 'team_role' => 'inti', 'skater_name' => 'Inti 2', 'heat_name' => 'Heat 1', 'round' => 'Final', 'time' => '04.36.570', 'status' => 'OK'],
    ['skater_id' => 3, 'entry_id' => 3, 'club_id' => 10, 'club_name' => 'BISC', 'bib_number' => '1034', 'team_name' => 'BISC', 'team_group_id' => 'tg_bisc', 'team_role' => 'inti', 'skater_name' => 'Inti 3', 'heat_name' => 'Heat 1', 'round' => 'Final', 'time' => '04.36.570', 'status' => 'OK'],
];
$hydratedWithReserve = RollTeamHelper::attachMissingTeamMembersToResultRows($pdoRes, 5, 464, $pelotonOnly3, 'Relay 1800m');
$groupedWithReserve = RollTeamHelper::groupResultRowsForDisplay($hydratedWithReserve, true, null, 'Relay 1800m');
$splitAfterReserve = RollTeamHelper::partitionMixAndPureTeams($groupedWithReserve);
$check(
    count($splitAfterReserve['pure']) === 0
    && count($splitAfterReserve['mix']) === 1
    && count($splitAfterReserve['mix'][0]['members']) === 4
    && $splitAfterReserve['mix'][0]['club_names'] === ['BISC', 'KLUB LUAR'],
    'Missing reserve from another club in roll_entries is attached so team splits into MIX instead of Murni'
);

echo "ALL {$passed} RELAY MIX CLUB CHECKS PASSED\n";
