<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Helpers/DateHelper.php';
require_once __DIR__ . '/../app/Helpers/RollTeamHelper.php';
require_once __DIR__ . '/../app/Helpers/RollEntryAuditHelper.php';

use App\Helpers\DateHelper;
use App\Helpers\RollTeamHelper;
use App\Helpers\RollEntryAuditHelper;

$pass = 0;
function check(bool $cond, string $msg): void {
    global $pass;
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$msg}\n");
        exit(1);
    }
    $pass++;
}

// 1. Effective event age (normal & PON veteran)
$evDate = '2026-12-01';
check(DateHelper::getSkaterEventAge(['birth_date' => '2016-05-10', 'is_pon_veteran' => 0], $evDate) === 10, 'normal age 2026-2016 = 10');
check(DateHelper::getSkaterEventAge(['birth_date' => '2010-05-10', 'is_pon_veteran' => 1], $evDate) === 25, 'PON veteran age = 25');

// 2. Strict KU validation via validateSkaterAgeForClass (used for both individu & tim now)
$pdo = new PDO('sqlite::memory:');
$pdo->exec('CREATE TABLE roll_ref_age_groups (id INTEGER PRIMARY KEY, group_name TEXT, min_year INTEGER, max_year INTEGER)');
$pdo->exec('CREATE TABLE roll_event_details (id INTEGER PRIMARY KEY, age_group_id INTEGER, category_name TEXT)');
$pdo->exec("INSERT INTO roll_ref_age_groups VALUES (1, 'KU B', 8, 9), (2, 'KU Senior', 17, 99)");
$pdo->exec("INSERT INTO roll_event_details VALUES (10, 1, 'SPEED'), (11, 2, 'SPEED'), (12, 1, 'EKSEBISI')");

$skaterKuB = ['skater_name' => 'Andi', 'birth_date' => '2017-03-01', 'is_pon_veteran' => 0]; // 9 thn
$skaterKuA = ['skater_name' => 'Budi', 'birth_date' => '2019-03-01', 'is_pon_veteran' => 0]; // 7 thn
$skaterKuC = ['skater_name' => 'Cici', 'birth_date' => '2015-03-01', 'is_pon_veteran' => 0]; // 11 thn
$skaterPon = ['skater_name' => 'Dodi', 'birth_date' => '2017-03-01', 'is_pon_veteran' => 1]; // 25 thn (PON)

check(DateHelper::validateSkaterAgeForClass($pdo, $skaterKuB, 10, $evDate) === null, 'age 9 allowed in KU B (8-9)');
check(DateHelper::validateSkaterAgeForClass($pdo, $skaterKuA, 10, $evDate) !== null, 'age 7 rejected from KU B team/class (8-9)');
check(DateHelper::validateSkaterAgeForClass($pdo, $skaterKuC, 10, $evDate) !== null, 'age 11 rejected from KU B team/class (8-9)');
check(DateHelper::validateSkaterAgeForClass($pdo, $skaterPon, 10, $evDate) !== null, 'PON veteran forced 25 rejected from KU B (8-9)');
check(DateHelper::validateSkaterAgeForClass($pdo, $skaterPon, 11, $evDate) === null, 'PON veteran allowed in KU Senior (17-99)');
check(DateHelper::validateSkaterAgeForClass($pdo, $skaterKuC, 12, $evDate) === null, 'EKSEBISI exempt from KU range');

// 3. Static sanity: no leftover lintas-umur bypass in views or registration controllers
$filesToCheck = [
    __DIR__ . '/../views/roll/user/entries/index.php',
    __DIR__ . '/../views/roll/user/token_entries/index.php',
    __DIR__ . '/../app/Roll/Controllers/User/RollRegistrationController.php',
    __DIR__ . '/../app/Roll/Controllers/User/RollTokenRegistrationController.php',
];
foreach ($filesToCheck as $f) {
    $src = file_get_contents($f);
    check($src !== false, "readable $f");
    check(strpos($src, 'Izinkan lintas umur') === false, "no bypass comment in $f");
}

// 4. Switch allow_team_ku_mix (ON/OFF) hanya berlaku untuk nomor tim, tidak untuk individu, gender tetap ketat
$pdoFull = new PDO('sqlite::memory:');
$pdoFull->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdoFull->exec('CREATE TABLE roll_events (id INTEGER PRIMARY KEY, allow_team_ku_mix INTEGER DEFAULT 0, team_pair_inti INTEGER DEFAULT 2, team_pair_cadangan INTEGER DEFAULT 0, team_ttt_inti INTEGER DEFAULT 3, team_ttt_cadangan INTEGER DEFAULT 1, team_relay_inti INTEGER DEFAULT 3, team_relay_cadangan INTEGER DEFAULT 1)');
$pdoFull->exec('CREATE TABLE roll_entries (id INTEGER PRIMARY KEY, event_id INTEGER)');
$pdoFull->exec('CREATE TABLE roll_clubs (id INTEGER PRIMARY KEY)');
$pdoFull->exec('CREATE TABLE roll_ref_age_groups (id INTEGER PRIMARY KEY, group_name TEXT, min_year INTEGER, max_year INTEGER)');
$pdoFull->exec('CREATE TABLE roll_ref_distances (id INTEGER PRIMARY KEY, distance_name TEXT)');
$pdoFull->exec('CREATE TABLE roll_event_details (id INTEGER PRIMARY KEY, event_id INTEGER, age_group_id INTEGER, distance_id INTEGER, category_name TEXT, gender TEXT)');

$pdoFull->exec("INSERT INTO roll_events (id, allow_team_ku_mix) VALUES (100, 0), (101, 1)");
$pdoFull->exec("INSERT INTO roll_ref_age_groups VALUES (1, 'KU B', 8, 9), (2, 'KU C', 10, 11)");
$pdoFull->exec("INSERT INTO roll_ref_distances VALUES (1, '1000m'), (2, 'Relay 1800m'), (3, 'Pair 500m'), (4, 'Team Sprint TTT')");
$pdoFull->exec("INSERT INTO roll_event_details VALUES
    (201, 100, 2, 1, 'SPEED', 'Putra'),
    (202, 100, 2, 2, 'SPEED', 'Putra'),
    (203, 101, 2, 3, 'SPEED', 'Putri'),
    (204, 101, 2, 4, 'SPEED', 'Campuran')
");

check(RollTeamHelper::isTeamKuMixAllowed($pdoFull, 100) === false, 'event 100 has allow_team_ku_mix OFF');
check(RollTeamHelper::isTeamKuMixAllowed($pdoFull, 101) === true, 'event 101 has allow_team_ku_mix ON');

$boyKuB = ['skater_name' => 'Andi', 'birth_date' => '2017-03-01', 'gender' => 'M', 'is_pon_veteran' => 0]; // 9 thn (KU B)
$girlKuB = ['skater_name' => 'Rina', 'birth_date' => '2017-03-01', 'gender' => 'F', 'is_pon_veteran' => 0]; // 9 thn (KU B)

// Saat OFF (false): baik individu maupun tim ditolak untuk beda KU
check(DateHelper::validateSkaterEligibilityForClass($pdoFull, $boyKuB, 201, $evDate, false) !== null, 'OFF: individual wrong KU rejected');
check(DateHelper::validateSkaterEligibilityForClass($pdoFull, $boyKuB, 202, $evDate, false) !== null, 'OFF: relay wrong KU rejected');

// Saat ON (true): tim beda KU diterima jika gender cocok, individu tetap ditolak, gender salah tetap ditolak
check(DateHelper::validateSkaterEligibilityForClass($pdoFull, $boyKuB, 201, $evDate, true) !== null, 'ON: individual 1000m wrong KU STILL rejected');
check(DateHelper::validateSkaterEligibilityForClass($pdoFull, $boyKuB, 202, $evDate, true) === null, 'ON: Relay 1800m Putra allows KU B boy into KU C team');
check(DateHelper::validateSkaterEligibilityForClass($pdoFull, $boyKuB, 203, $evDate, true) !== null, 'ON: Pair 500m Putri STILL rejects male skater despite mix KU ON');
check(DateHelper::validateSkaterEligibilityForClass($pdoFull, $girlKuB, 203, $evDate, true) === null, 'ON: Pair 500m Putri allows KU B girl into KU C team');
check(DateHelper::validateSkaterEligibilityForClass($pdoFull, $boyKuB, 204, $evDate, true) === null, 'ON: Team Sprint TTT Campuran allows cross-KU boy');

// Audit helper tidak menandai SALAH KU pada tim saat allow_team_ku_mix ON, tapi tetap menandai individu & salah gender
$auditTeamOk = RollEntryAuditHelper::auditEntryRow([
    'skater_name' => 'Andi', 'gender' => 'M', 'birth_date' => '2017-03-01', 'is_pon_veteran' => 0,
    'class_gender' => 'Putra', 'category_name' => 'SPEED', 'distance_name' => 'Relay 1800m', 'team_name' => 'TIM A',
    'group_name' => 'KU C', 'min_year' => 10, 'max_year' => 11,
], $evDate, true);
check($auditTeamOk['age_mismatch'] === false && $auditTeamOk['has_anomaly'] === false, 'Audit allows mixed-KU team row when switch is ON');

$auditIndvWrong = RollEntryAuditHelper::auditEntryRow([
    'skater_name' => 'Andi', 'gender' => 'M', 'birth_date' => '2017-03-01', 'is_pon_veteran' => 0,
    'class_gender' => 'Putra', 'category_name' => 'SPEED', 'distance_name' => '1000m', 'team_name' => '',
    'group_name' => 'KU C', 'min_year' => 10, 'max_year' => 11,
], $evDate, true);
check($auditIndvWrong['age_mismatch'] === true && $auditIndvWrong['has_anomaly'] === true, 'Audit STILL flags wrong-KU individual row when team switch is ON');

echo "OK ({$pass} checks passed)\n";
