<?php

require_once __DIR__ . '/../app/Core/Controller.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Helpers/RollTeamHelper.php';
require_once __DIR__ . '/../app/Roll/Controllers/Admin/RollPelotonController.php';
require_once __DIR__ . '/../app/Helpers/RollRefereeHelper.php';

use App\Helpers\RollRefereeHelper;

echo "--- RUNNING TEST: ROLL REFEREE SUMMARY & JUDGE WORKSHEETS ---\n";

if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
    echo "ℹ SQLite driver unavailable, skipping DB test\n";
    exit(0);
}

$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$db->exec("CREATE TABLE roll_events (id INTEGER PRIMARY KEY, event_name TEXT, header_logos TEXT, sponsor_logos TEXT, team_pair_inti INT DEFAULT 2, team_pair_cadangan INT DEFAULT 1, team_ttt_inti INT DEFAULT 3, team_ttt_cadangan INT DEFAULT 1, team_relay_inti INT DEFAULT 3, team_relay_cadangan INT DEFAULT 1)");
$db->exec("CREATE TABLE roll_ref_skate_classes (id INTEGER PRIMARY KEY, class_name TEXT)");
$db->exec("CREATE TABLE roll_ref_distances (id INTEGER PRIMARY KEY, distance_name TEXT)");
$db->exec("CREATE TABLE roll_ref_age_groups (id INTEGER PRIMARY KEY, group_name TEXT, min_year INT)");
$db->exec("CREATE TABLE roll_event_details (id INTEGER PRIMARY KEY, event_id INT, distance_id INT, skate_class_id INT, gender TEXT, age_group_id INT, category_name TEXT, max_lanes INT, result_status TEXT, race_number TEXT, race_time TEXT, custom_name TEXT)");
$db->exec("CREATE TABLE roll_clubs (id INTEGER PRIMARY KEY, club_name TEXT)");
$db->exec("CREATE TABLE roll_skaters (id INTEGER PRIMARY KEY, club_id INT, skater_name TEXT, gender TEXT)");
$db->exec("CREATE TABLE roll_entries (id INTEGER PRIMARY KEY, event_id INT, skater_id INT, race_class_id INT, bib_number TEXT, team_name TEXT, team_role TEXT, team_group_id TEXT, created_at TEXT, is_manual INT, manual_invoice_code TEXT, club_id INT)");
$db->exec("CREATE TABLE roll_payments (id INTEGER PRIMARY KEY, club_id INT, event_id INT, status TEXT)");
$db->exec("CREATE TABLE roll_manual_payments (id INTEGER PRIMARY KEY, invoice_code TEXT, status TEXT)");
$db->exec("CREATE TABLE roll_pelotons (id INTEGER PRIMARY KEY, event_id INT, skater_id INT, race_class_id INT, round TEXT, heat_name TEXT, start_grid INT)");
$db->exec("CREATE TABLE roll_dq_rules (id INTEGER PRIMARY KEY, kode_dq TEXT, deskripsi TEXT)");

$db->exec("INSERT INTO roll_events (id, event_name) VALUES (5, 'INDONESIA OPEN 2026')");
$db->exec("INSERT INTO roll_ref_skate_classes VALUES (1, 'Speed'), (2, 'Pemula')");
$db->exec("INSERT INTO roll_ref_distances VALUES (1, '500m +D'), (2, 'Team Sprint (Pair) 500m +D'), (3, '5000m Eliminasi'), (4, '100m')");
$db->exec("INSERT INTO roll_ref_age_groups VALUES (1, 'KU D', 8), (2, 'Junior', 14)");
$db->exec("INSERT INTO roll_clubs VALUES (10, 'Monastana'), (20, 'GWIS')");

// 4 race classes:
// 101: Speed 500m +D KU D Putra (max_lanes=6) -> 8 Paid + 2 Unpaid => 2 estimated heats
// 102: Speed Pair 500m +D Junior Putra (max_lanes=4) -> 2 Teams Paid (2 Inti + 1 Cadangan = 6 entries) => Direct Final (1 seri, 2 tim)
// 103: Speed 5000m Eliminasi Junior Putri -> 0 entries => Kosong
// 104: Pemula 100m KU D Putra -> 2 Paid => Minim (<=3)
$db->exec("INSERT INTO roll_event_details (id, event_id, distance_id, skate_class_id, gender, age_group_id, category_name, max_lanes, race_number, race_time) VALUES
    (101, 5, 1, 1, 'Putra', 1, 'SPEED', 6, '101', '08:00'),
    (102, 5, 2, 1, 'Putra', 2, 'SPEED', 4, '102', '09:30'),
    (103, 5, 3, 1, 'Putri', 2, 'SPEED', 20, '103', '10:00'),
    (104, 5, 4, 2, 'Putra', 1, 'PEMULA', 4, '104', '11:00')
");

$db->exec("INSERT INTO roll_payments VALUES (1, 10, 5, 'Paid'), (2, 20, 5, 'Unpaid')");

for ($i = 1; $i <= 8; $i++) {
    $db->exec("INSERT INTO roll_skaters VALUES ($i, 10, 'Skater $i', 'M')");
    $db->exec("INSERT INTO roll_entries (id, event_id, skater_id, race_class_id, bib_number, is_manual) VALUES ($i, 5, $i, 101, '10$i', 0)");
}
for ($i = 9; $i <= 10; $i++) {
    $db->exec("INSERT INTO roll_skaters VALUES ($i, 20, 'Unpaid $i', 'M')");
    $db->exec("INSERT INTO roll_entries (id, event_id, skater_id, race_class_id, bib_number, is_manual) VALUES ($i, 5, $i, 101, '', 0)");
}

// 2 Pair teams with same name 'Monastana', separated by team_group_id, each 2 Inti + 1 Cadangan
for ($i = 11; $i <= 16; $i++) {
    $tg = $i <= 13 ? 'tg_a' : 'tg_b';
    $role = ($i === 13 || $i === 16) ? 'cadangan' : 'inti';
    $db->exec("INSERT INTO roll_skaters VALUES ($i, 10, 'Pair $i', 'M')");
    $db->exec("INSERT INTO roll_entries (id, event_id, skater_id, race_class_id, bib_number, team_name, team_role, team_group_id, is_manual) VALUES ($i, 5, $i, 102, '2$i', 'Monastana', '$role', '$tg', 0)");
}

// 2 Pemula entries
for ($i = 17; $i <= 18; $i++) {
    $db->exec("INSERT INTO roll_skaters VALUES ($i, 10, 'Pem $i', 'M')");
    $db->exec("INSERT INTO roll_entries (id, event_id, skater_id, race_class_id, bib_number, is_manual) VALUES ($i, 5, $i, 104, '3$i', 0)");
}

$summary = RollRefereeHelper::buildRaceClassParticipantSummary($db, 5, ['scope' => 'paid']);
assert($summary['totals']['total_classes'] === 4);
assert($summary['totals']['paid_entries'] === 16);
assert($summary['totals']['unpaid_entries'] === 2);
assert($summary['totals']['paid_teams'] === 2);
assert($summary['totals']['empty_classes'] === 1);
assert($summary['totals']['low_classes'] === 1);
assert($summary['totals']['heat_classes'] === 1);
assert($summary['totals']['direct_final_classes'] === 1);
assert($summary['totals']['estimated_heats'] === 4, '2 heats (101) + 1 final (102) + 0 (103) + 1 final (104) = 4');

$c101 = $summary['classes'][0];
assert($c101['paid_entries'] === 8 && $c101['unpaid_entries'] === 2 && $c101['estimated_heats'] === 2 && $c101['tm_status'] === 'heat');
$c102 = $summary['classes'][1];
assert($c102['is_team'] === true && $c102['paid_teams'] === 2 && $c102['paid_entries'] === 6 && $c102['tm_status'] === 'direct_final');
$c103 = $summary['classes'][2];
assert($c103['tm_status'] === 'empty' && $c103['estimated_heats'] === 0);
$c104 = $summary['classes'][3];
assert($c104['tm_status'] === 'low' && $c104['estimated_heats'] === 1);
echo "✓ buildRaceClassParticipantSummary counts athletes, teams, estimated heats & TM statuses [OK]\n";

// Worksheet generation & view rendering
$ws = RollRefereeHelper::buildRefereeWorksheetData($db, 5);
assert(count($ws['races']) === 3, 'Only non-empty Paid classes appear on judge worksheets');
assert($ws['races'][1]['sheet_type'] === 'team');
assert(count($ws['races'][1]['heats']['Daftar Tim Resmi']) === 2);
assert(count($ws['dq_rules']) >= 5);

putenv('APP_URL=https://setsystem.id');
extract($summary);
$filters = ['category' => 'ALL', 'scope' => 'paid', 'status' => 'all', 'search' => ''];
ob_start();
include __DIR__ . '/../views/roll/admin/export/referee.php';
$refHtml = (string)ob_get_clean();
assert(strpos($refHtml, '2 Tim') !== false && strpos($refHtml, '2 Seri Heat') !== false && strpos($refHtml, 'Kosong (0)') !== false);

ob_start();
include __DIR__ . '/../views/roll/admin/export/print_referee_summary.php';
$sumPrintHtml = (string)ob_get_clean();
assert(strpos($sumPrintHtml, 'Chief Referee') !== false);

extract($ws);
foreach (['callroom', 'judge', 'dq'] as $mode) {
    ob_start();
    include __DIR__ . '/../views/roll/admin/export/print_judge_sheets.php';
    $wsHtml = (string)ob_get_clean();
    assert(!empty($wsHtml));
}
echo "✓ Referee panel, TM print summary, Call Room, Blanko Juri & DQ form views render cleanly [OK]\n";
echo "--- ALL REFEREE & JUDGE TESTS PASSED! ---\n";
