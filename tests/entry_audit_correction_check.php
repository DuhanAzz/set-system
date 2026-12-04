<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Helpers/RollEntryAuditHelper.php';

use App\Helpers\DateHelper;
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

// 1. NIK parser & consistency warning
$nikMale = '3304011505160001'; // 15-05-2016, Male
$nikFem  = '3304015505160002'; // 55 -> 15-05-2016, Female
check(empty(DateHelper::checkNikProfileConsistency($nikMale, '2016-05-15', 'M')), 'valid male NIK consistent');
check(!empty(DateHelper::checkNikProfileConsistency($nikMale, '2016-05-15', 'F')), 'male NIK flagged against F');
check(empty(DateHelper::checkNikProfileConsistency($nikFem, '2016-05-15', 'F')), 'valid female NIK (+40) consistent');
check(!empty(DateHelper::checkNikProfileConsistency($nikFem, '2017-05-15', 'F')), 'female NIK flagged against wrong DOB');
check(empty(DateHelper::checkNikProfileConsistency('0000000000000000', '2016-05-15', 'M')), 'non-date NIK produces no false warning');

// 2. Setup SQLite DB mirroring real tables
$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec("CREATE TABLE roll_events (id INTEGER PRIMARY KEY, event_date_start TEXT)");
$db->exec("CREATE TABLE roll_ref_skate_classes (id INTEGER PRIMARY KEY, class_name TEXT)");
$db->exec("CREATE TABLE roll_ref_distances (id INTEGER PRIMARY KEY, distance_name TEXT)");
$db->exec("CREATE TABLE roll_ref_age_groups (id INTEGER PRIMARY KEY, group_name TEXT, min_year INTEGER, max_year INTEGER)");
$db->exec("CREATE TABLE roll_event_details (id INTEGER PRIMARY KEY, event_id INTEGER, skate_class_id INTEGER, age_group_id INTEGER, distance_id INTEGER, gender TEXT, race_number TEXT, category_name TEXT, distance TEXT)");
$db->exec("CREATE TABLE roll_skaters (id INTEGER PRIMARY KEY, club_id INTEGER, skater_name TEXT, gender TEXT, birth_date TEXT, age_group TEXT, is_pon_veteran INTEGER DEFAULT 0)");
$db->exec("CREATE TABLE roll_entries (id INTEGER PRIMARY KEY AUTOINCREMENT, event_id INTEGER, skater_id INTEGER, race_class_id INTEGER, distance_id INTEGER, club_id INTEGER, team_name TEXT, team_group_id TEXT, manual_invoice_code TEXT)");
$db->exec("CREATE TABLE roll_pelotons (id INTEGER PRIMARY KEY AUTOINCREMENT, event_id INTEGER, race_class_id INTEGER, skater_id INTEGER)");
$db->exec("CREATE TABLE roll_event_results (id INTEGER PRIMARY KEY AUTOINCREMENT, event_id INTEGER, race_class_id INTEGER, skater_id INTEGER, time TEXT, rank INTEGER, point INTEGER, is_official INTEGER DEFAULT 0, status TEXT DEFAULT 'OK')");

$db->exec("INSERT INTO roll_events VALUES (5, '2026-12-01')");
$db->exec("INSERT INTO roll_ref_skate_classes VALUES (2, 'Standart'), (3, 'Speed')");
$db->exec("INSERT INTO roll_ref_distances VALUES (1, '500m'), (2, 'Relay 3000m')");
$db->exec("INSERT INTO roll_ref_age_groups VALUES (1, 'KU B', 8, 9), (2, 'KU C', 10, 11), (3, 'Senior', 17, 99)");
// Classes for Speed 500m: KU B Putra (101), KU B Putri (102), KU C Putra (103), KU C Putri (104), Relay KU C Putri (105)
$db->exec("INSERT INTO roll_event_details VALUES
    (101, 5, 3, 1, 1, 'Putra', '101', NULL, '500m'),
    (102, 5, 3, 1, 1, 'Putri', '101', NULL, '500m'),
    (103, 5, 3, 2, 1, 'Putra', '102', NULL, '500m'),
    (104, 5, 3, 2, 1, 'Putri', '102', NULL, '500m'),
    (105, 5, 3, 2, 2, 'Putri', '103', NULL, 'Relay 3000m')
");

// Skater 1: Putra KU C (umur 11, 2015-05-01), salah didaftarkan ke 102 (KU B Putri) & peloton ada
$db->exec("INSERT INTO roll_skaters VALUES (1, 10, 'Rafi', 'M', '2015-05-01', '11 Thn', 0)");
$db->exec("INSERT INTO roll_entries (id, event_id, skater_id, race_class_id, distance_id, club_id, manual_invoice_code) VALUES (10, 5, 1, 102, 1, 10, NULL)");
$db->exec("INSERT INTO roll_pelotons (event_id, race_class_id, skater_id) VALUES (5, 102, 1)");

// Skater 2: Token Putri KU C (umur 10, 2016-06-01), salah isi gender profil 'M' sehingga masuk 103 (KU C Putra)
$db->exec("INSERT INTO roll_skaters VALUES (2, 20, 'Siti', 'M', '2016-06-01', '10 Thn', 0)");
$db->exec("INSERT INTO roll_entries (id, event_id, skater_id, race_class_id, distance_id, club_id, manual_invoice_code) VALUES (20, 5, 2, 103, 1, 20, 'MAN-TOK-XYZ')");
$db->exec("INSERT INTO roll_pelotons (event_id, race_class_id, skater_id) VALUES (5, 103, 2)");

// Skater 3: Token Putri KU Senior (umur 12, 2014-06-01), sudah salah masuk 103 (KU C Putra 10-11)
$db->exec("INSERT INTO roll_skaters VALUES (3, 20, 'Dewi', 'F', '2014-06-01', '12 Thn', 0)");
$db->exec("INSERT INTO roll_entries (id, event_id, skater_id, race_class_id, distance_id, club_id, manual_invoice_code) VALUES (30, 5, 3, 103, 1, 20, 'MAN-TOK-XYZ')");

// 3. Test backend validator rejects mismatched gender & KU
check(DateHelper::validateSkaterEligibilityForClass($db, ['skater_name' => 'Rafi', 'gender' => 'M', 'birth_date' => '2015-05-01'], 102, '2026-12-01') !== null, 'eligibility rejects M in Putri class & wrong KU');
check(DateHelper::validateSkaterEligibilityForClass($db, ['skater_name' => 'Rafi', 'gender' => 'M', 'birth_date' => '2015-05-01'], 103, '2026-12-01') === null, 'eligibility accepts Rafi in KU C Putra (103)');

// 4. Audit summary detects anomalies for club 10 (Rafi) and token MAN-TOK-XYZ (Dewi)
$sum = RollEntryAuditHelper::fetchEventAuditSummary($db, 5);
check(($sum['event_totals']['total'] ?? 0) === 2, 'audit detects 2 anomalous entries (Rafi & Dewi)');
check(($sum['event_totals']['gender'] ?? 0) === 2, 'audit detects 2 gender mismatches');
check(($sum['event_totals']['age'] ?? 0) === 2, 'audit detects 2 age mismatches');
check(($sum['by_club'][10]['total'] ?? 0) === 1, 'club 10 shows 1 anomaly');
check(($sum['by_invoice']['MAN-TOK-XYZ']['total'] ?? 0) === 1, 'token invoice shows 1 anomaly');

// 5. Scenario A: Move entry 10 (Rafi) auto-match -> should land on 103 (KU C Putra) and clear old peloton 102
$moveRes = RollEntryAuditHelper::moveSingleEntryClass($db, 5, 10, null, 99);
check($moveRes['ok'] === true, 'auto move entry 10 succeeds');
$newCid10 = (int)$db->query("SELECT race_class_id FROM roll_entries WHERE id = 10")->fetchColumn();
check($newCid10 === 103, 'entry 10 moved from 102 to matching 103 (KU C Putra)');
$oldPelCnt = (int)$db->query("SELECT COUNT(*) FROM roll_pelotons WHERE event_id = 5 AND race_class_id = 102 AND skater_id = 1")->fetchColumn();
check($oldPelCnt === 0, 'old peloton row cleaned for skater 1 class 102');

// Guard: cannot move entry if recorded result already exists
$db->exec("INSERT INTO roll_event_results (event_id, race_class_id, skater_id, time, rank, status) VALUES (5, 103, 1, '00.45.120', 1, 'OK')");
$blockedMove = RollEntryAuditHelper::moveSingleEntryClass($db, 5, 10, 101, 99);
check($blockedMove['ok'] === false, 'blocks move when skater already has recorded result');
$blockedDel = RollEntryAuditHelper::safeDeleteEntry($db, 5, 10, 99);
check($blockedDel['ok'] === false, 'blocks safe delete when result already exists');

// 6. Scenario B: Correct Siti profile (M -> F) & auto-migrate entry 20 from 103 (KU C Putra) to 104 (KU C Putri)
$corrRes = RollEntryAuditHelper::correctSkaterProfileAndMigrate($db, 5, 2, [
    'gender' => 'F',
    'birth_date' => '2016-06-01',
    'is_pon_veteran' => 0,
], [], 99);
check($corrRes['ok'] === true && ($corrRes['moved'] ?? 0) === 1, 'profile correction migrates Siti to KU C Putri');
check($db->query("SELECT gender FROM roll_skaters WHERE id = 2")->fetchColumn() === 'F', 'Siti gender updated to F');
check((int)$db->query("SELECT race_class_id FROM roll_entries WHERE id = 20")->fetchColumn() === 104, 'Siti entry 20 migrated to 104 (KU C Putri)');
check((int)$db->query("SELECT COUNT(*) FROM roll_pelotons WHERE event_id = 5 AND race_class_id = 103 AND skater_id = 2")->fetchColumn() === 0, 'Siti old peloton 103 cleaned');

// 7. Safe delete works when no results exist (both entry 20 & invalid entry 30)
$delRes = RollEntryAuditHelper::safeDeleteEntry($db, 5, 20, 99);
check($delRes['ok'] === true, 'safe delete succeeds when no result exists');
check((int)$db->query("SELECT COUNT(*) FROM roll_entries WHERE id = 20")->fetchColumn() === 0, 'entry 20 deleted');

// Dewi (entry 30, umur 12): tidak ada kelas 500m untuk umur 12 -> uji remove_unmatched via koreksi profil atau safeDeleteEntry
$delRes30 = RollEntryAuditHelper::safeDeleteEntry($db, 5, 30, 99);
check($delRes30['ok'] === true, 'safe delete removes unmatched invalid entry 30');

// Audit after fixing/deleting should now be 0 anomalies!
$sumAfter = RollEntryAuditHelper::fetchEventAuditSummary($db, 5);
check(($sumAfter['event_totals']['total'] ?? -1) === 0, '0 anomalies left after fixes');

// Check audit logs recorded
check((int)$db->query("SELECT COUNT(*) FROM roll_entry_correction_logs")->fetchColumn() >= 3, 'correction logs recorded');

echo "OK ({$pass} checks passed)\n";
