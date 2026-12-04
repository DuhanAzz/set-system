<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Helpers/DateHelper.php';

use App\Helpers\DateHelper;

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

echo "OK ({$pass} checks passed)\n";
