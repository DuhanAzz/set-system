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
assert($mockDb->execCalls === 7, 'DDL should run for all 7 columns outside transaction');
echo "✓ ensureColumns transaction guard [OK]\n";

// 5. groupEntriesByTeam splits collided Pair/Relay teams accurately without allowing incomplete remainders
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
assert($splitSix[0]['display_name'] === 'Monastana (Tim 1)');
assert($splitSix[1]['display_name'] === 'Monastana (Tim 2)');
assert($splitSix[2]['display_name'] === 'Monastana (Tim 3)');
foreach ($splitSix as $grp) {
    assert(count($grp['members']) === 2);
    assert(RollTeamHelper::validateTeamCount('Team Sprint (Pair) 500m +D', count($grp['members']), $custom) === null);
}

$pairFive = array_slice($pairSix, 0, 5);
$splitFive = RollTeamHelper::groupEntriesByTeam($pairFive, $custom);
assert(count($splitFive) === 3);
assert(count($splitFive[2]['members']) === 1);
assert(RollTeamHelper::validateTeamCount('Team Sprint (Pair) 500m +D', count($splitFive[2]['members']), $custom) !== null);

// Shuffled cadangan ordering from DB query (cadangan sorted last across two teams) still splits by entry_id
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
assert(count($splitRelay[0]['members']) === 4 && count($splitRelay[1]['members']) === 3);
echo "✓ groupEntriesByTeam splits collided Pair/Relay groups by insertion order & role [OK]\n";

// 6. resolveUniqueTeamName auto-numbers colliding team names per (event_id, race_class_id)
if (in_array('sqlite', PDO::getAvailableDrivers(), true)) {
    $memDb = new PDO('sqlite::memory:');
    $memDb->exec("CREATE TABLE roll_entries (id INTEGER PRIMARY KEY, event_id INTEGER, race_class_id INTEGER, team_name TEXT)");
    $memDb->exec("INSERT INTO roll_entries (event_id, race_class_id, team_name) VALUES (5, 55, 'Monastana'), (5, 55, 'monastana 2')");
    assert(RollTeamHelper::resolveUniqueTeamName($memDb, 5, 55, 'Monastana') === 'Monastana 3');
    assert(RollTeamHelper::resolveUniqueTeamName($memDb, 5, 56, 'Monastana') === 'Monastana');
    echo "✓ resolveUniqueTeamName disambiguates colliding names per class [OK]\n";
}

// 7. User registration view uses '+ DAFTAR TIM' and separates collided Pair teams into distinct rows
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
assert(strpos($regHtml, 'Monastana (Tim 1)') !== false);
assert(strpos($regHtml, 'Monastana (Tim 2)') !== false);
assert(strpos($regHtml, 'Monastana (Tim 3)') !== false);
echo "✓ Registration view '+ DAFTAR TIM' & separated team rows verified [OK]\n";

echo "--- ALL TEAM QUOTA & ROLE TESTS PASSED! ---\n";
