<?php
require_once __DIR__ . '/../app/Helpers/RollMedalHelper.php';
require_once __DIR__ . '/../app/Helpers/RollTeamHelper.php';

use App\Helpers\RollMedalHelper;

$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$pdo->exec("
    CREATE TABLE roll_pelotons (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        event_id INTEGER NOT NULL,
        race_class_id INTEGER NOT NULL,
        skater_id INTEGER NOT NULL,
        round TEXT NOT NULL,
        heat_name TEXT NOT NULL,
        start_grid INTEGER NOT NULL
    );
    CREATE TABLE roll_event_results (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        event_id INTEGER NOT NULL,
        race_class_id INTEGER NOT NULL,
        round TEXT NOT NULL,
        print_round_name TEXT NULL,
        skater_id INTEGER NOT NULL,
        heat_name TEXT NOT NULL,
        time TEXT NULL,
        rank INTEGER NULL,
        point INTEGER NULL,
        status TEXT DEFAULT 'OK',
        is_official INTEGER DEFAULT 0
    );
");

// Simulasikan kelas 388 (300m +D):
// - Skater 468: heat cocok (Heat 5), waktu 00.36.064
// - Skater 1322 (lolos Final): peloton Kualifikasi di Heat 4, tapi hasil tersimpan di Heat 2 (00.35.225) + ada baris Final time=NULL
// - Skater 895 (lolos Final): punya baris kosong di Heat 5 DAN baris hasil valid di Heat 1 (00.36.240)
// - Skater 1064: DNS di Heat 3
// - Skater 999: benar-benar belum ada hasil (00.00.000) di Heat 1
$pdo->exec("
    INSERT INTO roll_pelotons (event_id, race_class_id, skater_id, round, heat_name, start_grid) VALUES
    (1, 388, 999,  'Kualifikasi', 'Heat 1', 1),
    (1, 388, 1064, 'Kualifikasi', 'Heat 3', 5),
    (1, 388, 1322, 'Kualifikasi', 'Heat 4', 5),
    (1, 388, 468,  'Kualifikasi', 'Heat 5', 4),
    (1, 388, 895,  'Kualifikasi', 'Heat 5', 5),
    (1, 388, 1322, 'Final',       'Heat 1', 1);

    INSERT INTO roll_event_results (event_id, race_class_id, round, print_round_name, skater_id, heat_name, time, rank, status, is_official) VALUES
    (1, 388, 'Kualifikasi', 'Kualifikasi', 468,  'Heat 5', '00.36.064', 1, 'OK',  1),
    (1, 388, 'Kualifikasi', 'Kualifikasi', 1322, 'Heat 2', '00.35.225', 1, 'OK',  1),
    (1, 388, 'Kualifikasi', 'Kualifikasi', 895,  'Heat 1', '00.36.240', 2, 'OK',  1),
    (1, 388, 'Kualifikasi', 'Kualifikasi', 895,  'Heat 5', NULL,        NULL, 'OK', 0),
    (1, 388, 'Kualifikasi', 'Kualifikasi', 1064, 'Heat 3', NULL,        NULL, 'DNS', 1),
    (1, 388, 'Final',       'Final',       1322, 'Heat 1', NULL,        NULL, 'OK',  0);
");

$orderAll = RollMedalHelper::buildResultOrderBy('DTT', false, false);
$stmt = $pdo->prepare("
    SELECT r.id as result_id, p.skater_id, p.heat_name, p.start_grid,
           r.rank as heat_rank, r.rank, r.point, r.time, r.status, r.is_official, r.round, r.print_round_name
    FROM roll_pelotons p
    LEFT JOIN roll_event_results r
      ON p.event_id = r.event_id
     AND p.race_class_id = r.race_class_id
     AND p.skater_id = r.skater_id
     AND p.heat_name = r.heat_name
     AND p.round = r.round
    WHERE p.event_id = 1 AND p.race_class_id = 388 AND p.round = 'Kualifikasi'
    $orderAll
");
$stmt->execute();
$rawAll = $stmt->fetchAll(PDO::FETCH_ASSOC);

$hydratedAll = RollMedalHelper::hydratePelotonResults($pdo, 1, 388, 'Kualifikasi', $rawAll, 'DTT', false, false);

assert(count($hydratedAll) === 5, 'Should preserve all 5 Kualifikasi peloton rows');
assert((int)$hydratedAll[0]['skater_id'] === 1322 && $hydratedAll[0]['time'] === '00.35.225', '1322 recovered from Heat 2 and ranked #1 overall');
assert((int)$hydratedAll[1]['skater_id'] === 468 && $hydratedAll[1]['time'] === '00.36.064', '468 ranked #2 overall');
assert((int)$hydratedAll[2]['skater_id'] === 895 && $hydratedAll[2]['time'] === '00.36.240', '895 recovered from Heat 1 over empty Heat 5 placeholder and ranked #3');
assert((int)$hydratedAll[3]['skater_id'] === 999 && empty($hydratedAll[3]['time']), '999 with no result remains empty OK before DNS');
assert((int)$hydratedAll[4]['skater_id'] === 1064 && $hydratedAll[4]['status'] === 'DNS', 'DNS stays last after empty OK rows');

// Per-heat ordering retains heat sequence
$orderPerHeat = RollMedalHelper::buildResultOrderBy('DTT', false, true);
$stmtH = $pdo->prepare("
    SELECT r.id as result_id, p.skater_id, p.heat_name, p.start_grid,
           r.rank as heat_rank, r.rank, r.point, r.time, r.status, r.is_official, r.round, r.print_round_name
    FROM roll_pelotons p
    LEFT JOIN roll_event_results r
      ON p.event_id = r.event_id
     AND p.race_class_id = r.race_class_id
     AND p.skater_id = r.skater_id
     AND p.heat_name = r.heat_name
     AND p.round = r.round
    WHERE p.event_id = 1 AND p.race_class_id = 388 AND p.round = 'Kualifikasi'
    $orderPerHeat
");
$stmtH->execute();
$hydratedPerHeat = RollMedalHelper::hydratePelotonResults($pdo, 1, 388, 'Kualifikasi', $stmtH->fetchAll(PDO::FETCH_ASSOC), 'DTT', false, true);
$heatOrder = array_column($hydratedPerHeat, 'heat_name');
assert($heatOrder === ['Heat 1', 'Heat 3', 'Heat 4', 'Heat 5', 'Heat 5'], 'Per-heat mode maintains Heat 1..5 ordering');
assert((int)$hydratedPerHeat[3]['skater_id'] === 468 && (int)$hydratedPerHeat[4]['skater_id'] === 895, 'Within Heat 5, 468 (36.064) precedes 895 (36.240)');

echo "ALL KUALIFIKASI HYDRATION CHECKS PASSED (7 assertions)\n";
