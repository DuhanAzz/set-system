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

// Simulasikan kelas 368 (skema penuh: skater 918 punya hasil Kualifikasi & naik ke Semi Final, tapi baris roll_pelotons Kualifikasi hilang)
$pdoFull = new PDO('sqlite::memory:');
$pdoFull->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdoFull->exec("
    CREATE TABLE roll_clubs (
        id INTEGER PRIMARY KEY,
        club_name TEXT,
        city_province TEXT,
        province TEXT
    );
    CREATE TABLE roll_skaters (
        id INTEGER PRIMARY KEY,
        club_id INTEGER,
        skater_name TEXT,
        gender TEXT,
        asal_sekolah TEXT,
        kota_kabupaten TEXT,
        provinsi TEXT
    );
    CREATE TABLE roll_entries (
        id INTEGER PRIMARY KEY,
        event_id INTEGER,
        race_class_id INTEGER,
        skater_id INTEGER,
        club_id INTEGER,
        bib_number TEXT,
        team_name TEXT,
        team_group_id TEXT,
        team_role TEXT,
        created_at TEXT
    );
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

    INSERT INTO roll_clubs (id, club_name, city_province, province) VALUES
    (10, 'MEDAN INLINE SKATE', 'MEDAN', 'SUMATERA UTARA'),
    (11, 'KISS', 'MEDAN', 'SUMATERA UTARA');

    INSERT INTO roll_skaters (id, club_id, skater_name, gender) VALUES
    (1467, 11, 'SITI KHODIJAH', 'Putri'),
    (918,  10, 'SURI ALZIRA MAUZA', 'Putri'),
    (900,  10, 'ATIKA ZAHIRA', 'Putri');

    INSERT INTO roll_entries (id, event_id, race_class_id, skater_id, club_id, bib_number, created_at) VALUES
    (1, 5, 368, 1467, 11, '1467', '2026-12-01 10:00:00'),
    (2, 5, 368, 918,  10, '918',  '2026-12-01 10:01:00'),
    (3, 5, 368, 900,  10, '900',  '2026-12-01 10:02:00');

    -- 918 ada di peloton Semi Final, namun baris peloton Kualifikasi-nya hilang/tidak terbentuk
    INSERT INTO roll_pelotons (event_id, race_class_id, skater_id, round, heat_name, start_grid) VALUES
    (5, 368, 1467, 'Kualifikasi', 'Heat 1', 1),
    (5, 368, 900,  'Kualifikasi', 'Heat 2', 1),
    (5, 368, 1467, 'Semi Final',  'Heat 1', 1),
    (5, 368, 918,  'Semi Final',  'Heat 1', 2),
    (5, 368, 900,  'Semi Final',  'Heat 2', 1);

    -- Hasil Kualifikasi tersimpan untuk ketiganya
    INSERT INTO roll_event_results (event_id, race_class_id, round, print_round_name, skater_id, heat_name, time, rank, status, is_official) VALUES
    (5, 368, 'Kualifikasi', 'Kualifikasi', 1467, 'Heat 1', '00.49.120', 1, 'OK', 1),
    (5, 368, 'Kualifikasi', 'Kualifikasi', 918,  'Heat 2', '00.50.350', 2, 'OK', 1),
    (5, 368, 'Kualifikasi', 'Kualifikasi', 900,  'Heat 2', '00.50.800', 3, 'OK', 1),
    (5, 368, 'Semi Final',  'Semi Final',  1467, 'Heat 1', '00.48.900', 1, 'OK', 1),
    (5, 368, 'Semi Final',  'Semi Final',  918,  'Heat 1', '00.49.700', 2, 'OK', 1);
");

$stmtFull = $pdoFull->prepare("
    SELECT r.id as result_id, p.skater_id, e.club_id, e.id as entry_id, e.race_class_id, e.bib_number,
           e.team_name, e.team_group_id, e.team_role, e.created_at,
           s.skater_name, s.gender, s.asal_sekolah, s.kota_kabupaten, s.provinsi,
           c.city_province as club_city, c.province as club_province, c.city_province as city, c.club_name,
           p.heat_name, p.start_grid, r.rank as heat_rank, r.rank, r.point, r.time, r.status, r.is_official, r.round, r.print_round_name
    FROM roll_pelotons p
    JOIN roll_skaters s ON p.skater_id = s.id
    JOIN roll_entries e ON p.skater_id = e.skater_id AND p.race_class_id = e.race_class_id AND p.event_id = e.event_id
    LEFT JOIN roll_clubs c ON COALESCE(NULLIF(s.club_id, 0), e.club_id) = c.id
    LEFT JOIN roll_event_results r ON p.skater_id = r.skater_id AND p.race_class_id = r.race_class_id AND p.event_id = r.event_id AND p.heat_name = r.heat_name AND p.round = r.round
    WHERE p.event_id = 5 AND p.race_class_id = 368 AND p.round = 'Kualifikasi'
    $orderAll
");
$stmtFull->execute();
$rawFull = $stmtFull->fetchAll(PDO::FETCH_ASSOC);
assert(count($rawFull) === 2, 'Raw peloton query misses 918 before hydration');

$recoveredFull = RollMedalHelper::hydratePelotonResults($pdoFull, 5, 368, 'Kualifikasi', $rawFull, 'STANDARD', false, false);
assert(count($recoveredFull) === 3, 'Hydration recovers 918 from roll_event_results into Kualifikasi');
assert((int)$recoveredFull[1]['skater_id'] === 918 && $recoveredFull[1]['bib_number'] === '918' && $recoveredFull[1]['club_name'] === 'MEDAN INLINE SKATE', '918 retains bib, club_name, and ranks #2 overall by time 00.50.350');

// Pastikan mode=racebook pada Kualifikasi juga memulihkan 918 dan menjaga urutan Heat 1 -> Heat 2
$orderRb = RollMedalHelper::buildResultOrderBy('STANDARD', true, false);
$stmtRb = $pdoFull->prepare("
    SELECT r.id as result_id, p.skater_id, e.club_id, e.id as entry_id, e.race_class_id, e.bib_number,
           e.team_name, e.team_group_id, e.team_role, e.created_at,
           s.skater_name, s.gender, s.asal_sekolah, s.kota_kabupaten, s.provinsi,
           c.city_province as club_city, c.province as club_province, c.city_province as city, c.club_name,
           p.heat_name, p.start_grid, r.rank as heat_rank, r.rank, r.point, r.time, r.status, r.is_official, r.round, r.print_round_name
    FROM roll_pelotons p
    JOIN roll_skaters s ON p.skater_id = s.id
    JOIN roll_entries e ON p.skater_id = e.skater_id AND p.race_class_id = e.race_class_id AND p.event_id = e.event_id
    LEFT JOIN roll_clubs c ON COALESCE(NULLIF(s.club_id, 0), e.club_id) = c.id
    LEFT JOIN roll_event_results r ON p.skater_id = r.skater_id AND p.race_class_id = r.race_class_id AND p.event_id = r.event_id AND p.heat_name = r.heat_name AND p.round = r.round
    WHERE p.event_id = 5 AND p.race_class_id = 368 AND p.round = 'Kualifikasi'
    $orderRb
");
$stmtRb->execute();
$recoveredRb = RollMedalHelper::hydratePelotonResults($pdoFull, 5, 368, 'Kualifikasi', $stmtRb->fetchAll(PDO::FETCH_ASSOC), 'STANDARD', true, false);
assert(count($recoveredRb) === 3 && (int)$recoveredRb[2]['skater_id'] === 918 && $recoveredRb[2]['heat_name'] === 'Heat 2', 'Racebook mode recovers 918 into Heat 2 cleanly');

echo "ALL KUALIFIKASI HYDRATION CHECKS PASSED (11 assertions)\n";
