<?php
require_once __DIR__ . '/../app/Helpers/RollTeamHelper.php';
require_once __DIR__ . '/../app/Helpers/RollMedalHelper.php';

use App\Helpers\RollMedalHelper;

$passed = 0;
$check = function (bool $cond, string $label) use (&$passed) {
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$label}\n");
        exit(1);
    }
    $passed++;
};

// 1. normalizeThbRules count_mode normalization
$def = RollMedalHelper::normalizeThbRules([]);
$check($def['count_mode'] === 'participant', 'Default THB count_mode is participant');
$cont = RollMedalHelper::normalizeThbRules(['count_mode' => 'CONTINGENT']);
$check($cont['count_mode'] === 'contingent', 'Valid count_mode contingent normalized');
$bad = RollMedalHelper::normalizeThbRules(['count_mode' => 'unknown']);
$check($bad['count_mode'] === 'participant', 'Invalid count_mode falls back to participant');

// 2. Test data:
// Class 1 (Speed Individual): 5 athletes from 2 clubs (Klub A: 4 athletes, Klub B: 1 athlete)
//   -> participant mode: 5 peserta => Emas, Perak, Perunggu
//   -> contingent mode: 2 kontingen => Tidak dihitung (< 3)
// Class 2 (Speed Relay): 3 teams from 2 clubs (2 separate Klub A teams via team_group_id + 1 Klub B team)
//   -> participant mode: 3 unit tim => Emas only
//   -> contingent mode: 2 klub => Tidak dihitung (< 3)
// Class 3 (Standart Individual): 4 athletes from 4 clubs => [1, 2] on both modes (differs_by_mode = false)
$classes = [
    ['id' => 1, 'race_number' => 101, 'class_name' => 'Speed', 'group_name' => 'KU A', 'gender' => 'L', 'distance_name' => 'DTT 200M', 'category_name' => 'RESMI'],
    ['id' => 2, 'race_number' => 102, 'class_name' => 'Speed', 'group_name' => 'KU A', 'gender' => 'L', 'distance_name' => '3000M RELAY', 'category_name' => 'RESMI'],
    ['id' => 3, 'race_number' => 201, 'class_name' => 'Standart', 'group_name' => 'KU B', 'gender' => 'P', 'distance_name' => 'DTT 200M', 'category_name' => 'RESMI'],
];

$starting = [
    1 => [
        ['skater_id' => 1, 'club_id' => 10, 'club_name' => 'Klub A'],
        ['skater_id' => 2, 'club_id' => 10, 'club_name' => 'Klub A'],
        ['skater_id' => 3, 'club_id' => 10, 'club_name' => 'Klub A'],
        ['skater_id' => 4, 'club_id' => 10, 'club_name' => 'Klub A'],
        ['skater_id' => 5, 'club_id' => 20, 'club_name' => 'Klub B'],
    ],
    2 => [
        ['skater_id' => 11, 'club_id' => 10, 'club_name' => 'Klub A', 'team_name' => '', 'team_group_id' => 'tg_a1'],
        ['skater_id' => 12, 'club_id' => 10, 'club_name' => 'Klub A', 'team_name' => '', 'team_group_id' => 'tg_a2'],
        ['skater_id' => 13, 'club_id' => 20, 'club_name' => 'Klub B', 'team_name' => '', 'team_group_id' => 'tg_b1'],
    ],
    3 => [
        ['skater_id' => 21, 'club_id' => 10, 'club_name' => 'Klub A'],
        ['skater_id' => 22, 'club_id' => 20, 'club_name' => 'Klub B'],
        ['skater_id' => 23, 'club_id' => 30, 'club_name' => 'Klub C'],
        ['skater_id' => 24, 'club_id' => 40, 'club_name' => 'Klub D'],
    ],
];

$results = [
    1 => ['Final' => [
        ['skater_id' => 1, 'club_id' => 10, 'club_name' => 'Klub A', 'heat_name' => 'Final', 'time' => '00.20.100', 'status' => 'OK'],
        ['skater_id' => 5, 'club_id' => 20, 'club_name' => 'Klub B', 'heat_name' => 'Final', 'time' => '00.20.500', 'status' => 'OK'],
        ['skater_id' => 2, 'club_id' => 10, 'club_name' => 'Klub A', 'heat_name' => 'Final', 'time' => '00.21.000', 'status' => 'OK'],
    ]],
    2 => ['Final' => [
        ['skater_id' => 11, 'club_id' => 10, 'club_name' => 'Klub A', 'team_name' => '', 'team_group_id' => 'tg_a1', 'heat_name' => 'Final', 'time' => '04.10.000', 'status' => 'OK'],
        ['skater_id' => 13, 'club_id' => 20, 'club_name' => 'Klub B', 'team_name' => '', 'team_group_id' => 'tg_b1', 'heat_name' => 'Final', 'time' => '04.12.000', 'status' => 'OK'],
        ['skater_id' => 12, 'club_id' => 10, 'club_name' => 'Klub A', 'team_name' => '', 'team_group_id' => 'tg_a2', 'heat_name' => 'Final', 'time' => '04.15.000', 'status' => 'OK'],
    ]],
    3 => ['Final' => [
        ['skater_id' => 21, 'club_id' => 10, 'club_name' => 'Klub A', 'heat_name' => 'Final', 'time' => '00.25.000', 'status' => 'OK'],
        ['skater_id' => 22, 'club_id' => 20, 'club_name' => 'Klub B', 'heat_name' => 'Final', 'time' => '00.25.500', 'status' => 'OK'],
        ['skater_id' => 23, 'club_id' => 30, 'club_name' => 'Klub C', 'heat_name' => 'Final', 'time' => '00.26.000', 'status' => 'OK'],
    ]],
];

$review = RollMedalHelper::buildModeReviewFromData($classes, $starting, $results, [], 'club', ['count_mode' => 'contingent']);

// Mode participant Speed: Class 1 gives Klub A (1G, 1B), Klub B (1S); Class 2 gives Klub A (1G) => Klub A = 2G, 0S, 1B; Klub B = 0G, 1S, 0B
$partSpeed = [];
foreach ($review['modes']['participant']['standings']['Speed'] as $r) {
    $partSpeed[$r['entity_name']] = $r;
}
$check(($partSpeed['Klub A']['gold'] ?? 0) === 2 && ($partSpeed['Klub A']['bronze'] ?? 0) === 1, 'Participant mode awards Class 1 & Class 2 medals to Klub A');
$check(($partSpeed['Klub B']['silver'] ?? 0) === 1, 'Participant mode awards Class 1 silver to Klub B');

// Mode contingent Speed: Class 1 & Class 2 only have 2 distinct clubs (< 3) -> 0 Speed medals!
$check(empty($review['modes']['contingent']['standings']['Speed']), 'Contingent mode excludes both 2-club Speed races (< min_gold 3)');
$check(count($review['active']['class_audit']) === 3, 'Contingent audit flags all 3 classes (< 5 kontingen)');
$check($review['active']['class_audit'][0]['unit_label'] === 'kontingen', 'Audit unit_label reflects kontingen');

// Mode contingent Standart: Class 3 has 4 athletes from 4 clubs -> Emas & Perak awarded, Perunggu withheld
$contStd = [];
foreach ($review['modes']['contingent']['standings']['Standart'] as $r) {
    $contStd[$r['entity_name']] = $r;
}
$check(($contStd['Klub A']['gold'] ?? 0) === 1 && ($contStd['Klub B']['silver'] ?? 0) === 1 && !isset($contStd['Klub C']), '4-club Standart awards Emas & Perak only');

// Class review flags difference cleanly
$crById = [];
foreach ($review['class_review'] as $cr) {
    $crById[$cr['race_class_id']] = $cr;
}
$check($crById[1]['participants_count'] === 5 && $crById[1]['contingents_count'] === 2 && $crById[1]['differs_by_mode'] === true, 'Class 1 flagged differing between participant (5) and contingent (2)');
$check($crById[1]['contingent_names'] === ['Klub A', 'Klub B'], 'Class 1 contingent_names sorted by count desc (Klub A, Klub B)');
$check($crById[1]['contingent_summary'] === 'Klub A (4), Klub B (1)', 'Class 1 contingent_summary lists participant counts per contingent');
$check($crById[2]['participants_count'] === 3 && $crById[2]['contingents_count'] === 2 && $crById[2]['differs_by_mode'] === true, 'Class 2 Relay team_group_id keeps 3 teams separate while counting 2 clubs');
$check($crById[2]['contingent_summary'] === 'Klub A (2), Klub B (1)', 'Class 2 Relay contingent_summary counts unique teams per contingent');
$check($crById[3]['participants_count'] === 4 && $crById[3]['contingents_count'] === 4 && $crById[3]['differs_by_mode'] === false, 'Class 3 has no mode difference');

// Entity diffs
$diffSpeedByName = [];
foreach ($review['entity_diffs']['Speed'] as $ed) {
    $diffSpeedByName[$ed['entity_name']] = $ed;
}
$check(($diffSpeedByName['Klub A']['has_diff'] ?? false) === true, 'Entity diff detects change for Klub A in Speed');
$check(($diffSpeedByName['Klub A']['off']['gold'] ?? 0) === 2 && ($diffSpeedByName['Klub A']['off']['bronze'] ?? 0) === 2, 'OFF mode awards Klub A 2G 2B across Class 1 & Class 2');
$check(($diffSpeedByName['Klub B']['off']['silver'] ?? 0) === 2, 'OFF mode awards both Class 1 & Class 2 Silvers to Klub B');

// Best Skater: Individu only vs Individu + Tim, plus class status & failed rule tracking
$bestClasses = array_merge($classes, [
    ['id' => 4, 'race_number' => '4', 'gender' => 'Putra', 'category_name' => '', 'class_name' => 'Speed', 'group_name' => 'KU A', 'min_year' => 2015, 'distance_name' => '200m Dual TT'],
]);
$bestStarting = $starting;
$bestStarting[4] = [
    ['skater_id' => 501, 'club_id' => 1, 'club_name' => 'Klub A'],
    ['skater_id' => 502, 'club_id' => 2, 'club_name' => 'Klub B'],
];
$bestResults = $results;
$bestResults[4] = ['Final' => [
    ['skater_id' => 501, 'skater_name' => 'Skater Mini', 'skater_gender' => 'M', 'birth_date' => '2016-01-01', 'club_id' => 1, 'club_name' => 'Klub A', 'heat_name' => 'Final', 'time' => '00.20.100', 'rank' => 1, 'status' => 'OK'],
    ['skater_id' => 502, 'skater_name' => 'Skater Mini 2', 'skater_gender' => 'M', 'birth_date' => '2016-02-01', 'club_id' => 2, 'club_name' => 'Klub B', 'heat_name' => 'Final', 'time' => '00.21.100', 'rank' => 2, 'status' => 'OK'],
]];

$bestIndvOnly = RollMedalHelper::calculateBestSkatersFromData($bestClasses, $bestStarting, $bestResults, [], [
    'include_individu' => true,
    'include_team'     => false,
    'thbRules'         => ['min_rule_enabled' => 1, 'min_gold' => 3, 'min_silver' => 4, 'min_bronze' => 5, 'exclude_mix_club' => 1, 'count_mode' => 'participant'],
]);
$bestStatusById = [];
foreach ($bestIndvOnly['class_breakdown'] as $cb) {
    $bestStatusById[$cb['race_class_id']] = $cb;
}
$check($bestStatusById[1]['status_code'] === 'counted_full', 'Best Skater marks 5-skater Speed class as counted_full');
$check($bestStatusById[2]['status_code'] === 'filtered_out', 'Best Skater marks Relay class as filtered_out when include_team is false');
$check($bestStatusById[3]['status_code'] === 'partial_counted', 'Best Skater marks 4-skater Standart class as partial_counted (Bronze excluded)');
$check($bestStatusById[4]['status_code'] === 'failed_rule', 'Best Skater marks 2-skater class as failed_rule (< min_gold 3)');
$check($bestIndvOnly['summary']['failed_rule'] === 1 && $bestIndvOnly['summary']['filtered_out'] === 1, 'Best Skater summary counts failed_rule and filtered_out classes');

$bestWithTeam = RollMedalHelper::calculateBestSkatersFromData($bestClasses, $bestStarting, $bestResults, [], [
    'include_individu' => true,
    'include_team'     => true,
    'thbRules'         => ['min_rule_enabled' => 1, 'min_gold' => 3, 'min_silver' => 4, 'min_bronze' => 5, 'exclude_mix_club' => 1, 'count_mode' => 'participant'],
]);
$bestTeamStatusById = [];
foreach ($bestWithTeam['class_breakdown'] as $cb) {
    $bestTeamStatusById[$cb['race_class_id']] = $cb;
}
$check($bestTeamStatusById[2]['status_code'] === 'partial_counted', 'Best Skater includes Relay class when include_team checkbox is enabled');

// XLS SpreadsheetML output contains both worksheets, MVP rows, and status breakdown
$xlsXml = RollMedalHelper::renderBestSkaterExcelXml($bestIndvOnly, ['event_name' => 'Kejuaraan Uji']);
$check(
    strpos($xlsXml, '<Worksheet ss:Name="Klasemen MVP">') !== false
    && strpos($xlsXml, '<Worksheet ss:Name="Status Nomor Lomba">') !== false
    && strpos($xlsXml, 'Gagal Aturan THB') !== false
    && strpos($xlsXml, '200m Dual TT') !== false
    && @simplexml_load_string($xlsXml) !== false,
    'renderBestSkaterExcelXml exports valid SpreadsheetML XML with both worksheets and rule status'
);

$tallyXlsXml = RollMedalHelper::renderMedalTallyExcelXml($review['active'], ['event_name' => 'Kejuaraan Uji'], 'NAMA KLUB / TIM');
$check(
    strpos($tallyXlsXml, '<Worksheet ss:Name="Juara Umum">') !== false
    && strpos($tallyXlsXml, '<Worksheet ss:Name="Audit THB &amp; Mix">') !== false
    && strpos($tallyXlsXml, 'RINCIAN NOMOR EMAS') !== false
    && strpos($tallyXlsXml, 'NOMOR GUGUR ATURAN (0 POIN)') !== false
    && strpos($tallyXlsXml, 'Podium 1 (Emas)') !== false
    && strpos($tallyXlsXml, 'TOTAL KESELURUHAN') !== false
    && @simplexml_load_string($tallyXlsXml) !== false,
    'renderMedalTallyExcelXml exports valid SpreadsheetML XML with gold/silver/bronze breakdown and pass/fail status'
);

// Contingent mode triggers blocked-only clubs & failed class checks in XLS breakdown
$contTallyXls = RollMedalHelper::renderMedalTallyExcelXml($review['modes']['contingent'], ['event_name' => 'Kejuaraan Uji'], 'NAMA KLUB / TIM');
$check(
    strpos($contTallyXls, 'Gagal Aturan THB') !== false
    && strpos($contTallyXls, 'Dihitung Sebagian') !== false
    && strpos($contTallyXls, '[GAGAL:') !== false
    && @simplexml_load_string($contTallyXls) !== false,
    'renderMedalTallyExcelXml highlights failed THB classes and blocked podium slots clearly'
);

echo "ALL {$passed} THB MODE & REVIEW CHECKS PASSED\n";
