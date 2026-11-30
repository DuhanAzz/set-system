<?php
require_once __DIR__ . '/../app/Core/Controller.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Helpers/RollTeamHelper.php';
require_once __DIR__ . '/../app/Helpers/RollScheduleHelper.php';
require_once __DIR__ . '/../app/Roll/Controllers/Admin/RollPelotonController.php';

use App\Helpers\RollScheduleHelper;
use App\Roll\Controllers\Admin\RollPelotonController;

assert_options(ASSERT_ACTIVE, 1);
assert_options(ASSERT_BAIL, 1);

$passed = 0;
$check = function (bool $cond, string $label) use (&$passed) {
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$label}\n");
        exit(1);
    }
    $passed++;
};

// 1. Default event & per-class override resolution
$cfgDirect = RollScheduleHelper::defaultConfig();
$check($cfgDirect['dtt_mode'] === 'direct_final', 'Default event dtt_mode is direct_final');
$check($cfgDirect['dtt_final_quota'] === 8, 'Default event dtt_final_quota is 8');

$cfgPrelim = RollScheduleHelper::sanitizeConfig(['dtt_mode' => 'preliminary_final', 'dtt_final_quota' => 6]);
$check($cfgPrelim['dtt_mode'] === 'preliminary_final', 'Sanitized event dtt_mode is preliminary_final');
$check($cfgPrelim['dtt_final_quota'] === 6, 'Sanitized event dtt_final_quota is 6');

// Class override wins over event default
$resOverride = RollScheduleHelper::resolveDttConfig(['dtt_mode' => 'direct_final', 'dtt_final_quota' => 10], $cfgPrelim);
$check($resOverride['mode'] === 'direct_final', 'Per-class direct_final overrides event preliminary_final');
$check($resOverride['final_quota'] === 10, 'Per-class quota overrides event quota');

// 2. Participant threshold guard (<= quota skips preliminary)
$check(
    RollScheduleHelper::shouldDttHavePreliminary(['distance_name' => 'DTT 200m', 'roller_name' => 'Speed'], 12, $cfgPrelim) === true,
    'DTT 12 skaters > quota 6 uses preliminary'
);
$check(
    RollScheduleHelper::shouldDttHavePreliminary(['distance_name' => 'DTT 200m', 'roller_name' => 'Speed'], 6, $cfgPrelim) === false,
    'DTT 6 skaters <= quota 6 stays direct final'
);

// 3. RollPelotonController::getMechanism respects class/event DTT mode
$mechPrelim = RollPelotonController::getMechanism('DTT 200m', 'Speed', [
    'class_info' => ['dtt_mode' => 'preliminary_final', 'dtt_final_quota' => 8],
    'event_cfg' => $cfgDirect,
    'paid_units' => 15,
]);
$check($mechPrelim['mechanism'] === 'heat' && $mechPrelim['race_type'] === 'time_trial', 'DTT preliminary yields heat + time_trial');

$mechDirect = RollPelotonController::getMechanism('DTT 200m', 'Speed', [
    'class_info' => ['dtt_mode' => 'direct_final'],
    'event_cfg' => $cfgPrelim,
    'paid_units' => 15,
]);
$check($mechDirect['mechanism'] === 'starting_list' && $mechDirect['race_type'] === 'time_trial', 'DTT direct override yields starting_list + time_trial');

// 4. Schedule calculation: KU Senior preliminary (14 athletes -> 7 pairs Qual + 4 pairs Final Top 8) vs KU Junior direct final (10 athletes -> 5 pairs Final only)
$classes = [
    [
        'id' => 101,
        'race_number' => '101',
        'distance_name' => 'DTT 200m',
        'group_name' => 'KU C',
        'roller_name' => 'Speed',
        'gender' => 'Putri',
        'max_lanes' => 2,
        'dtt_mode' => 'preliminary_final',
        'dtt_final_quota' => 8,
    ],
    [
        'id' => 102,
        'race_number' => '102',
        'distance_name' => 'DTT 200m',
        'group_name' => 'KU A',
        'roller_name' => 'Speed',
        'gender' => 'Putri',
        'max_lanes' => 2,
        'dtt_mode' => 'direct_final',
        'dtt_final_quota' => null,
    ],
];
$sched = RollScheduleHelper::calculateSchedule(
    $classes,
    [],
    [101 => 14, 102 => 10],
    ['start_times' => [1 => '08:00']],
    $cfgDirect
);
$dayItems = $sched['by_day'][1]['items'] ?? [];
$check(count($dayItems) === 3, 'Expected 3 timeline items (R101 Kual, R101 Final, R102 Final), got ' . count($dayItems));
$check($dayItems[0]['race_number'] === '101' && $dayItems[0]['round_name'] === 'Kualifikasi' && $dayItems[0]['heats'] === 7, 'Item 0 is R101 Kualifikasi with 7 pairs');
$check($dayItems[1]['race_number'] === '101' && $dayItems[1]['round_name'] === 'Final' && $dayItems[1]['heats'] === 4, 'Item 1 is R101 Final with 4 pairs (Top 8)');
$check($dayItems[2]['race_number'] === '102' && $dayItems[2]['round_name'] === 'Final' && $dayItems[2]['heats'] === 5, 'Item 2 is R102 Direct Final with 5 pairs');

// 5. Race Book badge & advancement defaults
$rbKual = RollScheduleHelper::resolveRaceBookRoundMeta('Kualifikasi', ['Heat 1' => [1, 2], 'Heat 2' => [3, 4], 'Heat 3' => [5, 6], 'Heat 4' => [7, 8], 'Heat 5' => [9, 10]], [
    'distance_name' => 'DTT 200m',
    'roller_name' => 'Speed',
    'dtt_mode' => 'preliminary_final',
    'dtt_final_quota' => 8,
]);
$check($rbKual['label'] === 'KUALIFIKASI' && $rbKual['is_direct_final'] === false, 'RaceBook labels preliminary DTT as KUALIFIKASI');

$rbDirect = RollScheduleHelper::resolveRaceBookRoundMeta('Kualifikasi', ['Heat 1' => [1, 2], 'Heat 2' => [3, 4]], [
    'distance_name' => 'DTT 200m',
    'roller_name' => 'Speed',
    'dtt_mode' => 'direct_final',
]);
$check($rbDirect['label'] === 'FINAL', 'RaceBook labels direct_final DTT pairs as FINAL');

$adv = RollScheduleHelper::resolveDefaultAdvancement('Kualifikasi', 'DTT 200m', [], ['dtt_mode' => 'preliminary_final', 'dtt_final_quota' => 6], $cfgDirect);
$check($adv['next_round'] === 'Final' && $adv['count'] === 6 && $adv['rule'] === 'overall', 'Advancement defaults to Final Top 6 overall');

// 6. Team Sprint (Pair) 500m +D (>1 heat) labels KUALIFIKASI (not PEREMPAT FINAL) and projects Kualifikasi -> Final
$tsMeta3 = RollScheduleHelper::resolveRaceBookRoundMeta('Kualifikasi', [
    'Heat 1' => [1, 2, 3, 4],
    'Heat 2' => [5, 6, 7, 8],
    'Heat 3' => [9, 10, 11, 12],
], ['distance_name' => 'Team Sprint (Pair) 500m +D', 'roller_name' => 'Speed']);
$check($tsMeta3['label'] === 'KUALIFIKASI' && $tsMeta3['is_direct_final'] === false, 'Team Sprint Pair 3 heats labels KUALIFIKASI, not PEREMPAT FINAL');

$tsProj = RollScheduleHelper::projectRoundsForClass(['distance_name' => 'Team Sprint (Pair) 500m +D', 'roller_name' => 'Speed', 'max_lanes' => 4], [], 12, $cfgDirect);
$check($tsProj['qual_heats'] === 3 && $tsProj['qf_heats'] === 0 && $tsProj['sf_heats'] === 0 && $tsProj['final_heats'] === 1, 'Team Sprint Pair 12 teams projects 3 Kualifikasi -> 1 Final without QF/SF');

// 7. Relay 3000m configurable mode (direct_final vs preliminary_final, per-class override, team-count aware)
$cfgRelayPrelim = RollScheduleHelper::sanitizeConfig(['relay_mode' => 'preliminary_final', 'relay_final_quota' => 4]);
$check($cfgRelayPrelim['relay_mode'] === 'preliminary_final' && $cfgRelayPrelim['relay_final_quota'] === 4, 'Default sanitized relay config works');

$mechRelayPrelim = RollPelotonController::getMechanism('Relay 3000m', 'Speed', [
    'class_info' => ['dtt_mode' => 'preliminary_final', 'dtt_final_quota' => 4],
    'event_cfg' => $cfgDirect,
    'paid_units' => 6,
]);
$check($mechRelayPrelim['mechanism'] === 'heat' && $mechRelayPrelim['race_type'] === 'endurance', 'Relay preliminary (6 teams > 4) yields heat');

$mechRelaySmall = RollPelotonController::getMechanism('Relay 3000m', 'Speed', [
    'class_info' => ['dtt_mode' => 'preliminary_final', 'dtt_final_quota' => 4],
    'event_cfg' => $cfgDirect,
    'paid_units' => 4,
]);
$check($mechRelaySmall['mechanism'] === 'starting_list', 'Relay (4 teams <= quota 4) stays direct Final');

$relaySched = RollScheduleHelper::calculateSchedule(
    [
        [
            'id' => 201,
            'race_number' => '201',
            'distance_name' => 'Relay 3000m',
            'group_name' => 'KU D',
            'roller_name' => 'Speed',
            'gender' => 'Putra',
            'max_lanes' => 4,
            'dtt_mode' => 'preliminary_final',
            'dtt_final_quota' => 4,
        ],
    ],
    [],
    [201 => 7], // 7 teams
    ['start_times' => [2 => '08:00']],
    $cfgDirect
);
$relayItems = $relaySched['by_day'][2]['items'] ?? [];
$check(count($relayItems) === 2, 'Relay 7 teams (preliminary_final Top 4) generates 2 timeline items (Kualifikasi & Final)');
$check($relayItems[0]['round_name'] === 'Kualifikasi' && $relayItems[0]['heats'] === 2, 'Relay Qualifikasi has ceil(7/4)=2 heats');
$check($relayItems[1]['round_name'] === 'Final' && $relayItems[1]['heats'] === 1, 'Relay Final Top 4 has ceil(4/4)=1 heat');

// Ensure RaceBook counts Relay TEAMS (not 24 athletes) when resolving KUALIFIKASI vs FINAL
$relayMembers4Teams = [];
for ($t = 1; $t <= 4; $t++) {
    for ($m = 1; $m <= 4; $m++) {
        $relayMembers4Teams[] = ['skater_id' => $t * 10 + $m, 'team_name' => "Tim {$t}", 'team_group_id' => "tg_{$t}"];
    }
}
$rbRelay4Teams = RollScheduleHelper::resolveRaceBookRoundMeta('Kualifikasi', [
    'Heat 1' => array_slice($relayMembers4Teams, 0, 8),
    'Heat 2' => array_slice($relayMembers4Teams, 8, 8),
], ['distance_name' => 'Relay 3000m', 'roller_name' => 'Speed', 'dtt_mode' => 'preliminary_final', 'dtt_final_quota' => 4]);
$check($rbRelay4Teams['label'] === 'FINAL', 'Relay with 4 teams (16 athletes) <= quota 4 resolves FINAL, not KUALIFIKASI');

$relayMembers6Teams = $relayMembers4Teams;
for ($t = 5; $t <= 6; $t++) {
    for ($m = 1; $m <= 4; $m++) {
        $relayMembers6Teams[] = ['skater_id' => $t * 10 + $m, 'team_name' => "Tim {$t}", 'team_group_id' => "tg_{$t}"];
    }
}
$rbRelay6Teams = RollScheduleHelper::resolveRaceBookRoundMeta('Kualifikasi', [
    'Heat 1' => array_slice($relayMembers6Teams, 0, 12),
    'Heat 2' => array_slice($relayMembers6Teams, 12, 12),
], ['distance_name' => 'Relay 3000m', 'roller_name' => 'Speed', 'dtt_mode' => 'preliminary_final', 'dtt_final_quota' => 4]);
$check($rbRelay6Teams['label'] === 'KUALIFIKASI' && $rbRelay6Teams['is_direct_final'] === false, 'Relay with 6 teams > quota 4 resolves KUALIFIKASI');

$advRelay = RollScheduleHelper::resolveDefaultAdvancement('Kualifikasi', 'Relay 3000m', [], ['dtt_mode' => 'preliminary_final', 'dtt_final_quota' => 4], $cfgDirect);
$check($advRelay['next_round'] === 'Final' && $advRelay['count'] === 4 && $advRelay['rule'] === 'overall', 'Relay advancement defaults to Final Top 4 overall');

// 8. DTT Final pair order: Heat 1 (8,7), Heat 2 (6,5), Heat 3 (4,3), Heat 4 (2,1)
$dttHeats8 = RollScheduleHelper::orderDttKnockoutHeats([1, 2, 3, 4, 5, 6, 7, 8], 2);
$check(
    $dttHeats8 === [1 => [8, 7], 2 => [6, 5], 3 => [4, 3], 4 => [2, 1]],
    'DTT 8 finalists paired as Heat 1 (8,7), Heat 2 (6,5), Heat 3 (4,3), Heat 4 (2,1)'
);
$dttHeats5 = RollScheduleHelper::orderDttKnockoutHeats([1, 2, 3, 4, 5], 2);
$check(
    $dttHeats5 === [1 => [5], 2 => [4, 3], 3 => [2, 1]],
    'DTT 5 finalists paired as Heat 1 (5), Heat 2 (4,3), Heat 3 (2,1)'
);

echo "ALL CHECKS PASSED ({$passed} assertions)\n";
