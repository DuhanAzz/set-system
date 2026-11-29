<?php

require_once __DIR__ . '/../app/Helpers/RollTeamHelper.php';

use App\Helpers\RollTeamHelper;

echo "--- RUNNING TEST: ROLL TEAM QUOTA & INTI/CADANGAN ---\n";

// 1. Distance classification
assert(RollTeamHelper::classifyDistance('Pair 500m') === 'pair');
assert(RollTeamHelper::classifyDistance('TTT') === 'ttt');
assert(RollTeamHelper::classifyDistance('Team Time Trial') === 'ttt');
assert(RollTeamHelper::classifyDistance('Team Sprint') === 'ttt');
assert(RollTeamHelper::classifyDistance('Relay 3000m') === 'relay');
assert(RollTeamHelper::classifyDistance('Relay 1000m') === 'relay');
assert(RollTeamHelper::classifyDistance('500m +D') === null);
echo "✓ Distance classification (Pair / TTT / Relay / Individual) [OK]\n";

// 2. Extract quotas & clamping
$quotas = RollTeamHelper::extractQuotas([
    'team_pair_inti' => 2,
    'team_pair_cadangan' => 1,
    'team_ttt_inti' => 4,
    'team_ttt_cadangan' => 0,
    'team_relay_inti' => 0,   // clamped to 1
    'team_relay_cadangan' => -2, // clamped to 0
]);
assert($quotas['pair'] === ['inti' => 2, 'cadangan' => 1]);
assert($quotas['ttt'] === ['inti' => 4, 'cadangan' => 0]);
assert($quotas['relay'] === ['inti' => 1, 'cadangan' => 0]);
echo "✓ Quota extraction & clamping [OK]\n";

// 3. Validate team count (Inti + Cadangan)
$custom = RollTeamHelper::extractQuotas([
    'team_pair_inti' => 2,
    'team_pair_cadangan' => 0,
    'team_ttt_inti' => 3,
    'team_ttt_cadangan' => 2,
    'team_relay_inti' => 3,
    'team_relay_cadangan' => 1,
]);

assert(RollTeamHelper::validateTeamCount('Pair 500m', 1, $custom) !== null);
assert(RollTeamHelper::validateTeamCount('Pair 500m', 2, $custom) === null);
assert(RollTeamHelper::validateTeamCount('Pair 500m', 3, $custom) !== null);

assert(RollTeamHelper::validateTeamCount('TTT', 2, $custom) !== null);
assert(RollTeamHelper::validateTeamCount('TTT', 3, $custom) === null);
assert(RollTeamHelper::validateTeamCount('TTT', 5, $custom) === null);
assert(RollTeamHelper::validateTeamCount('TTT', 6, $custom) !== null);

assert(RollTeamHelper::validateTeamCount('Relay 3000m', 2, $custom) !== null);
assert(RollTeamHelper::validateTeamCount('Relay 3000m', 3, $custom) === null);
assert(RollTeamHelper::validateTeamCount('Relay 3000m', 4, $custom) === null);
assert(RollTeamHelper::validateTeamCount('Relay 3000m', 5, $custom) !== null);
echo "✓ Team count validation (Pair / TTT / Relay) [OK]\n";

// 4. ensureColumns skips DDL inside active transaction
$mockDb = new class {
    public $inTx = true;
    public $execCalls = 0;
    public function inTransaction() { return $this->inTx; }
    public function exec($sql) { $this->execCalls++; return 1; }
};
RollTeamHelper::ensureColumns($mockDb);
assert($mockDb->execCalls === 0, 'DDL must not run inside active transaction');
$mockDb->inTx = false;
RollTeamHelper::ensureColumns($mockDb);
assert($mockDb->execCalls === 8, 'DDL should run for all 8 columns outside transaction');
echo "✓ ensureColumns transaction guard [OK]\n";

// 5. groupEntriesByTeam preserves pure team_name, groups by team_group_id, and keeps cadangan attached to inti
$pairSix = [];
for ($i = 1; $i <= 6; $i++) {
    $pairSix[] = [
        'entry_id' => 100 + $i,
        'race_class_id' => 55,
        'distance_name' => 'Team Sprint (Pair) 500m +D',
        'team_name' => 'Monastana',
        'team_role' => 'inti',
        'skater_name' => 'Atlet ' . $i,
        'gender' => 'M',
        'skate_class' => 'Speed',
        'group_name' => 'KU D',
        'class_gender' => 'Putra',
        'payment_status' => 'Unpaid',
    ];
}
$splitSix = RollTeamHelper::groupEntriesByTeam($pairSix, $custom);
assert(count($splitSix) === 3, '6 athletes in Pair should split into 3 teams of 2');
foreach ($splitSix as $grp) {
    assert($grp['display_name'] === 'Monastana', 'Team display name must stay pure without (Tim 1) suffix');
    assert(count($grp['members']) === 2);
    assert(RollTeamHelper::validateTeamCount('Team Sprint (Pair) 500m +D', count($grp['members']), $custom) === null);
}

$pairFive = array_slice($pairSix, 0, 5);
$splitFive = RollTeamHelper::groupEntriesByTeam($pairFive, $custom);
assert(count($splitFive) === 3);
assert(count($splitFive[2]['members']) === 1);
assert(RollTeamHelper::validateTeamCount('Team Sprint (Pair) 500m +D', count($splitFive[2]['members']), $custom) !== null);

// Shuffled cadangan ordering from DB query (cadangan sorted last across two teams) keeps cadangan attached to inti team
$relayMixed = [
    ['entry_id' => 201, 'race_class_id' => 77, 'distance_name' => 'Relay 3000m', 'team_name' => 'Monastana', 'team_role' => 'inti', 'skater_name' => 'A1'],
    ['entry_id' => 202, 'race_class_id' => 77, 'distance_name' => 'Relay 3000m', 'team_name' => 'Monastana', 'team_role' => 'inti', 'skater_name' => 'A2'],
    ['entry_id' => 203, 'race_class_id' => 77, 'distance_name' => 'Relay 3000m', 'team_name' => 'Monastana', 'team_role' => 'inti', 'skater_name' => 'A3'],
    ['entry_id' => 205, 'race_class_id' => 77, 'distance_name' => 'Relay 3000m', 'team_name' => 'Monastana', 'team_role' => 'inti', 'skater_name' => 'B1'],
    ['entry_id' => 206, 'race_class_id' => 77, 'distance_name' => 'Relay 3000m', 'team_name' => 'Monastana', 'team_role' => 'inti', 'skater_name' => 'B2'],
    ['entry_id' => 207, 'race_class_id' => 77, 'distance_name' => 'Relay 3000m', 'team_name' => 'Monastana', 'team_role' => 'inti', 'skater_name' => 'B3'],
    ['entry_id' => 204, 'race_class_id' => 77, 'distance_name' => 'Relay 3000m', 'team_name' => 'Monastana', 'team_role' => 'cadangan', 'skater_name' => 'A4'],
];
$splitRelay = RollTeamHelper::groupEntriesByTeam($relayMixed, $custom);
assert(count($splitRelay) === 2);
assert(count($splitRelay[0]['members']) === 4 && $splitRelay[0]['members'][3]['skater_name'] === 'A4', 'Cadangan A4 must remain attached to Team A inti');
assert(count($splitRelay[1]['members']) === 3);

// Legacy 12 rows (3 Relay teams x [3 inti + 1 cadangan] without team_role) must NOT split cadangan into a 4th fake team
$legacyTwelve = [];
for ($i = 1; $i <= 12; $i++) {
    $legacyTwelve[] = ['entry_id' => 300 + $i, 'race_class_id' => 88, 'distance_name' => 'Relay 3000m', 'team_name' => 'Monastana', 'team_role' => '', 'skater_name' => 'L' . $i];
}
$splitTwelve = RollTeamHelper::groupEntriesByTeam($legacyTwelve, $custom);
assert(count($splitTwelve) === 3 && count($splitTwelve[0]['members']) === 4 && count($splitTwelve[2]['members']) === 4);

// team_group_id keeps pure identical names separate and keeps cadangan glued to its team even if out of ID order
$tgEntries = [
    ['entry_id' => 401, 'race_class_id' => 77, 'distance_name' => 'Relay 3000m', 'team_name' => 'Monastana', 'team_group_id' => 'tg_one', 'team_role' => 'inti', 'skater_name' => 'T1-1'],
    ['entry_id' => 402, 'race_class_id' => 77, 'distance_name' => 'Relay 3000m', 'team_name' => 'Monastana', 'team_group_id' => 'tg_one', 'team_role' => 'inti', 'skater_name' => 'T1-2'],
    ['entry_id' => 403, 'race_class_id' => 77, 'distance_name' => 'Relay 3000m', 'team_name' => 'Monastana', 'team_group_id' => 'tg_one', 'team_role' => 'inti', 'skater_name' => 'T1-3'],
    ['entry_id' => 404, 'race_class_id' => 77, 'distance_name' => 'Relay 3000m', 'team_name' => 'Monastana', 'team_group_id' => 'tg_two', 'team_role' => 'inti', 'skater_name' => 'T2-1'],
    ['entry_id' => 405, 'race_class_id' => 77, 'distance_name' => 'Relay 3000m', 'team_name' => 'Monastana', 'team_group_id' => 'tg_two', 'team_role' => 'inti', 'skater_name' => 'T2-2'],
    ['entry_id' => 406, 'race_class_id' => 77, 'distance_name' => 'Relay 3000m', 'team_name' => 'Monastana', 'team_group_id' => 'tg_two', 'team_role' => 'inti', 'skater_name' => 'T2-3'],
    ['entry_id' => 407, 'race_class_id' => 77, 'distance_name' => 'Relay 3000m', 'team_name' => 'Monastana', 'team_group_id' => 'tg_one', 'team_role' => 'cadangan', 'skater_name' => 'T1-CAD'],
];
$splitTg = RollTeamHelper::groupEntriesByTeam($tgEntries, $custom);
assert(count($splitTg) === 2);
assert($splitTg[0]['display_name'] === 'Monastana' && $splitTg[1]['display_name'] === 'Monastana');
assert(count($splitTg[0]['members']) === 4 && $splitTg[0]['members'][3]['skater_name'] === 'T1-CAD');
assert(count($splitTg[1]['members']) === 3);

// Pair team with explicit cadangan (2 inti + 1 cadangan) keeps cadangan attached even when caller falls back to default quotas (pair max=2) or same timestamp
$pairWithCad = [
    ['entry_id' => 501, 'race_class_id' => 55, 'distance_name' => 'Team Sprint (Pair) 500m +D', 'team_name' => 'Monastana', 'team_role' => 'inti', 'created_at' => '2026-11-29 10:00:00', 'skater_name' => 'P1-1'],
    ['entry_id' => 502, 'race_class_id' => 55, 'distance_name' => 'Team Sprint (Pair) 500m +D', 'team_name' => 'Monastana', 'team_role' => 'inti', 'created_at' => '2026-11-29 10:00:00', 'skater_name' => 'P1-2'],
    ['entry_id' => 503, 'race_class_id' => 55, 'distance_name' => 'Team Sprint (Pair) 500m +D', 'team_name' => 'Monastana', 'team_role' => 'cadangan', 'created_at' => '2026-11-29 10:00:00', 'skater_name' => 'P1-CAD'],
    ['entry_id' => 504, 'race_class_id' => 55, 'distance_name' => 'Team Sprint (Pair) 500m +D', 'team_name' => 'Monastana', 'team_role' => 'inti', 'created_at' => '2026-11-29 10:01:00', 'skater_name' => 'P2-1'],
    ['entry_id' => 505, 'race_class_id' => 55, 'distance_name' => 'Team Sprint (Pair) 500m +D', 'team_name' => 'Monastana', 'team_role' => 'inti', 'created_at' => '2026-11-29 10:01:00', 'skater_name' => 'P2-2'],
    ['entry_id' => 506, 'race_class_id' => 55, 'distance_name' => 'Team Sprint (Pair) 500m +D', 'team_name' => 'Monastana', 'team_role' => 'cadangan', 'created_at' => '2026-11-29 10:01:00', 'skater_name' => 'P2-CAD'],
];
$splitPairCadDefault = RollTeamHelper::groupEntriesByTeam($pairWithCad);
assert(count($splitPairCadDefault) === 2, 'Two Pair teams each with cadangan must split into 2 teams of 3, keeping cadangan attached');
assert(count($splitPairCadDefault[0]['members']) === 3 && $splitPairCadDefault[0]['members'][2]['skater_name'] === 'P1-CAD');
assert(count($splitPairCadDefault[1]['members']) === 3 && $splitPairCadDefault[1]['members'][2]['skater_name'] === 'P2-CAD');
echo "✓ groupEntriesByTeam keeps pure team name & keeps cadangan attached to inti team [OK]\n";

// 6. User registration view uses '+ DAFTAR TIM' and separates collided Pair teams into distinct rows with pure team name
require_once __DIR__ . '/../app/Helpers/DateHelper.php';
putenv('APP_URL=https://setsystem.id');
$event = ['id' => 5, 'event_name' => 'Test Event', 'status' => 'Open Registration', 'event_date_start' => '2026-12-04'];
$athletes = [];
$classes = [];
$existingEntries = $pairSix;
$isLocked = false;
$isRegistrationActive = true;
$isContingent = false;
$individualDistances = [];
$distancesByCat = ['Pemula' => [], 'Standart' => [], 'Speed' => []];
$teamQuotas = $custom;
ob_start();
include __DIR__ . '/../views/roll/user/entries/index.php';
$regHtml = (string)ob_get_clean();
assert(strpos($regHtml, '+ DAFTAR TIM') !== false, 'Button must say + DAFTAR TIM');
assert(strpos($regHtml, '+ DAFTAR RELAY') === false, 'Old + DAFTAR RELAY text should be replaced');
assert(substr_count($regHtml, 'Monastana') >= 3);
assert(strpos($regHtml, '(Tim 1)') === false, 'Must not append (Tim 1) suffix');
echo "✓ Registration view '+ DAFTAR TIM' & separated pure team rows verified [OK]\n";

echo "--- ALL TEAM QUOTA & ROLE TESTS PASSED! ---\n";
