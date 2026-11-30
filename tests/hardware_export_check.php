<?php
require_once __DIR__ . '/../app/Core/Controller.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Helpers/RollTeamHelper.php';
require_once __DIR__ . '/../app/Helpers/RollScheduleHelper.php';
require_once __DIR__ . '/../app/Roll/Controllers/Admin/RollExportController.php';

use App\Helpers\RollScheduleHelper;
use App\Helpers\RollTeamHelper;
use App\Roll\Controllers\Admin\RollExportController;

$passed = 0;
$check = function (bool $cond, string $label) use (&$passed) {
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$label}\n");
        exit(1);
    }
    $passed++;
};

$cfg = RollScheduleHelper::sanitizeConfig([
    'dtt_mode'          => 'preliminary_final',
    'dtt_final_quota'   => 8,
    'relay_mode'        => 'preliminary_final',
    'relay_final_quota' => 4,
]);

$classes = [
    // Day 1: DTT 200m Speed KU A Putri (with Kualifikasi + Final (8,7)...(2,1))
    [
        'id' => 1, 'race_number' => '101', 'distance_name' => 'DTT 200m', 'group_name' => 'KU A',
        'custom_name' => 'KU A Custom', 'gender' => 'Putri', 'class_name' => 'Speed', 'category_name' => '',
        'max_lanes' => 2, 'dtt_mode' => null, 'dtt_final_quota' => null,
    ],
    // Day 1: Team Sprint (Pair) 500m +D Speed KU D Putra (3 heats -> Kualifikasi, not Perempat Final)
    [
        'id' => 2, 'race_number' => '102', 'distance_name' => 'Team Sprint (Pair) 500m +D', 'group_name' => 'KU D',
        'custom_name' => null, 'gender' => 'Putra', 'class_name' => 'Speed', 'category_name' => '',
        'max_lanes' => 4, 'dtt_mode' => null, 'dtt_final_quota' => null,
    ],
    // Day 1: Relay 3000m Speed KU C Putri (direct_final override, 4 teams + missing cadangan attached)
    [
        'id' => 3, 'race_number' => '103', 'distance_name' => 'Relay 3000m', 'group_name' => 'KU C',
        'custom_name' => null, 'gender' => 'Putri', 'class_name' => 'Speed', 'category_name' => '',
        'max_lanes' => 4, 'dtt_mode' => 'direct_final', 'dtt_final_quota' => null,
    ],
    // Day 3: Pemula 100m U6 + U7 Putri (merged into 1 CSV FINAL)
    [
        'id' => 4, 'race_number' => '301', 'distance_name' => '100m', 'group_name' => 'U6',
        'custom_name' => null, 'gender' => 'Putri', 'class_name' => 'Pemula', 'category_name' => '',
        'max_lanes' => 6, 'dtt_mode' => null, 'dtt_final_quota' => null,
    ],
    [
        'id' => 5, 'race_number' => '303', 'distance_name' => '100m', 'group_name' => 'U7',
        'custom_name' => null, 'gender' => 'Putri', 'class_name' => 'Pemula', 'category_name' => '',
        'max_lanes' => 6, 'dtt_mode' => null, 'dtt_final_quota' => null,
    ],
    // Day 3: Pemula 300m U8 Putri (> 6 -> Kualifikasi, NOT merged!)
    [
        'id' => 6, 'race_number' => '309', 'distance_name' => '300m', 'group_name' => 'U8',
        'custom_name' => null, 'gender' => 'Putri', 'class_name' => 'Pemula', 'category_name' => '',
        'max_lanes' => 6, 'dtt_mode' => null, 'dtt_final_quota' => null,
    ],
    // Day 2: Ungenerated 300m Standart KU B Putri with 8 paid skaters -> Master Reference projects KUALIFIKASI + FINAL
    [
        'id' => 7, 'race_number' => '201', 'distance_name' => '300m', 'group_name' => 'KU B',
        'custom_name' => null, 'gender' => 'Putri', 'class_name' => 'Standart', 'category_name' => '',
        'max_lanes' => 6, 'dtt_mode' => null, 'dtt_final_quota' => null,
    ],
];

$pelotonRows = [
    // Class 1 Kualifikasi (10 skaters across 5 heats, > quota 8)
    ['race_class_id' => 1, 'round' => 'Kualifikasi', 'heat_name' => 'Heat 1', 'start_grid' => 1, 'skater_id' => 11, 'entry_id' => 11, 'bib_number' => '11', 'team_name' => '', 'team_group_id' => null, 'team_role' => null, 'created_at' => null, 'skater_name' => 'Atlet 11', 'asal_sekolah' => '', 'kota_kabupaten' => '', 'provinsi' => 'Bali', 'club_name' => 'PENGPROV JABAR', 'club_province' => 'Jawa Barat', 'club_city' => '', 'distance_name' => 'DTT 200m', 'time' => '00:18.100'],
    ['race_class_id' => 1, 'round' => 'Kualifikasi', 'heat_name' => 'Heat 1', 'start_grid' => 2, 'skater_id' => 12, 'entry_id' => 12, 'bib_number' => '12', 'team_name' => '', 'team_group_id' => null, 'team_role' => null, 'created_at' => null, 'skater_name' => 'Atlet 12', 'asal_sekolah' => '', 'kota_kabupaten' => '', 'provinsi' => '', 'club_name' => 'KONTINGEN JATIM', 'club_province' => '', 'club_city' => '', 'distance_name' => 'DTT 200m', 'time' => '00:18.200'],
    ['race_class_id' => 1, 'round' => 'Kualifikasi', 'heat_name' => 'Heat 2', 'start_grid' => 1, 'skater_id' => 13, 'entry_id' => 13, 'bib_number' => '13', 'team_name' => '', 'team_group_id' => null, 'team_role' => null, 'created_at' => null, 'skater_name' => 'Atlet 13', 'asal_sekolah' => '', 'kota_kabupaten' => '', 'provinsi' => '', 'club_name' => 'DKI', 'club_province' => 'DKI Jakarta', 'club_city' => '', 'distance_name' => 'DTT 200m', 'time' => '00:18.300'],
    ['race_class_id' => 1, 'round' => 'Kualifikasi', 'heat_name' => 'Heat 2', 'start_grid' => 2, 'skater_id' => 14, 'entry_id' => 14, 'bib_number' => '14', 'team_name' => '', 'team_group_id' => null, 'team_role' => null, 'created_at' => null, 'skater_name' => 'Atlet 14', 'asal_sekolah' => '', 'kota_kabupaten' => '', 'provinsi' => '', 'club_name' => 'DKI', 'club_province' => 'DKI Jakarta', 'club_city' => '', 'distance_name' => 'DTT 200m', 'time' => '00:18.400'],
    ['race_class_id' => 1, 'round' => 'Kualifikasi', 'heat_name' => 'Heat 3', 'start_grid' => 1, 'skater_id' => 15, 'entry_id' => 15, 'bib_number' => '15', 'team_name' => '', 'team_group_id' => null, 'team_role' => null, 'created_at' => null, 'skater_name' => 'Atlet 15', 'asal_sekolah' => '', 'kota_kabupaten' => '', 'provinsi' => '', 'club_name' => 'BALI', 'club_province' => 'Bali', 'club_city' => '', 'distance_name' => 'DTT 200m', 'time' => '00:18.500'],
    ['race_class_id' => 1, 'round' => 'Kualifikasi', 'heat_name' => 'Heat 3', 'start_grid' => 2, 'skater_id' => 16, 'entry_id' => 16, 'bib_number' => '16', 'team_name' => '', 'team_group_id' => null, 'team_role' => null, 'created_at' => null, 'skater_name' => 'Atlet 16', 'asal_sekolah' => '', 'kota_kabupaten' => '', 'provinsi' => '', 'club_name' => 'BALI', 'club_province' => 'Bali', 'club_city' => '', 'distance_name' => 'DTT 200m', 'time' => '00:18.600'],
    ['race_class_id' => 1, 'round' => 'Kualifikasi', 'heat_name' => 'Heat 4', 'start_grid' => 1, 'skater_id' => 17, 'entry_id' => 17, 'bib_number' => '17', 'team_name' => '', 'team_group_id' => null, 'team_role' => null, 'created_at' => null, 'skater_name' => 'Atlet 17', 'asal_sekolah' => '', 'kota_kabupaten' => '', 'provinsi' => '', 'club_name' => 'DIY', 'club_province' => 'D.I. Yogyakarta', 'club_city' => '', 'distance_name' => 'DTT 200m', 'time' => '00:18.700'],
    ['race_class_id' => 1, 'round' => 'Kualifikasi', 'heat_name' => 'Heat 4', 'start_grid' => 2, 'skater_id' => 18, 'entry_id' => 18, 'bib_number' => '18', 'team_name' => '', 'team_group_id' => null, 'team_role' => null, 'created_at' => null, 'skater_name' => 'Atlet 18', 'asal_sekolah' => '', 'kota_kabupaten' => '', 'provinsi' => '', 'club_name' => 'DIY', 'club_province' => 'D.I. Yogyakarta', 'club_city' => '', 'distance_name' => 'DTT 200m', 'time' => '00:18.800'],
    ['race_class_id' => 1, 'round' => 'Kualifikasi', 'heat_name' => 'Heat 5', 'start_grid' => 1, 'skater_id' => 19, 'entry_id' => 19, 'bib_number' => '19', 'team_name' => '', 'team_group_id' => null, 'team_role' => null, 'created_at' => null, 'skater_name' => 'Atlet 19', 'asal_sekolah' => '', 'kota_kabupaten' => '', 'provinsi' => '', 'club_name' => 'BANTEN', 'club_province' => 'Banten', 'club_city' => '', 'distance_name' => 'DTT 200m', 'time' => '00:18.900'],
    ['race_class_id' => 1, 'round' => 'Kualifikasi', 'heat_name' => 'Heat 5', 'start_grid' => 2, 'skater_id' => 20, 'entry_id' => 20, 'bib_number' => '20', 'team_name' => '', 'team_group_id' => null, 'team_role' => null, 'created_at' => null, 'skater_name' => 'Atlet 20', 'asal_sekolah' => '', 'kota_kabupaten' => '', 'provinsi' => '', 'club_name' => 'BANTEN', 'club_province' => 'Banten', 'club_city' => '', 'distance_name' => 'DTT 200m', 'time' => '00:19.000'],
    // Class 1 Final (seeded as 8,7 .. 2,1 in start_grid order)
    ['race_class_id' => 1, 'round' => 'Final', 'heat_name' => 'Heat 1', 'start_grid' => 1, 'skater_id' => 18, 'entry_id' => 18, 'bib_number' => '18', 'team_name' => '', 'team_group_id' => null, 'team_role' => null, 'created_at' => null, 'skater_name' => 'Rank8', 'asal_sekolah' => '', 'kota_kabupaten' => '', 'provinsi' => '', 'club_name' => 'JABAR', 'club_province' => 'Jawa Barat', 'club_city' => '', 'distance_name' => 'DTT 200m', 'time' => null],
    ['race_class_id' => 1, 'round' => 'Final', 'heat_name' => 'Heat 1', 'start_grid' => 2, 'skater_id' => 17, 'entry_id' => 17, 'bib_number' => '17', 'team_name' => '', 'team_group_id' => null, 'team_role' => null, 'created_at' => null, 'skater_name' => 'Rank7', 'asal_sekolah' => '', 'kota_kabupaten' => '', 'provinsi' => '', 'club_name' => 'JATENG', 'club_province' => 'Jawa Tengah', 'club_city' => '', 'distance_name' => 'DTT 200m', 'time' => null],
    // Class 2 Team Sprint (3 heats)
    ['race_class_id' => 2, 'round' => 'Kualifikasi', 'heat_name' => 'Heat 1', 'start_grid' => 1, 'skater_id' => 21, 'entry_id' => 21, 'bib_number' => '21', 'team_name' => 'Pair A', 'team_group_id' => 'p1', 'team_role' => 'inti', 'created_at' => null, 'skater_name' => 'P1', 'asal_sekolah' => '', 'kota_kabupaten' => '', 'provinsi' => '', 'club_name' => 'DKI', 'club_province' => 'DKI Jakarta', 'club_city' => '', 'distance_name' => 'Team Sprint (Pair) 500m +D', 'time' => null],
    ['race_class_id' => 2, 'round' => 'Kualifikasi', 'heat_name' => 'Heat 2', 'start_grid' => 1, 'skater_id' => 22, 'entry_id' => 22, 'bib_number' => '22', 'team_name' => 'Pair B', 'team_group_id' => 'p2', 'team_role' => 'inti', 'created_at' => null, 'skater_name' => 'P2', 'asal_sekolah' => '', 'kota_kabupaten' => '', 'provinsi' => '', 'club_name' => 'DIY', 'club_province' => 'D.I. Yogyakarta', 'club_city' => '', 'distance_name' => 'Team Sprint (Pair) 500m +D', 'time' => null],
    ['race_class_id' => 2, 'round' => 'Kualifikasi', 'heat_name' => 'Heat 3', 'start_grid' => 1, 'skater_id' => 23, 'entry_id' => 23, 'bib_number' => '23', 'team_name' => 'Pair C', 'team_group_id' => 'p3', 'team_role' => 'inti', 'created_at' => null, 'skater_name' => 'P3', 'asal_sekolah' => '', 'kota_kabupaten' => '', 'provinsi' => '', 'club_name' => 'BALI', 'club_province' => 'Bali', 'club_city' => '', 'distance_name' => 'Team Sprint (Pair) 500m +D', 'time' => null],
    // Class 3 Relay 3000m (3 inti in peloton, 1 reserve missing in pelotonRows)
    ['race_class_id' => 3, 'round' => 'Kualifikasi', 'heat_name' => 'Final', 'start_grid' => 1, 'skater_id' => 31, 'entry_id' => 31, 'bib_number' => '31', 'team_name' => 'Tim Jabar', 'team_group_id' => 'tg_r1', 'team_role' => 'inti', 'created_at' => null, 'skater_name' => 'Inti 1', 'asal_sekolah' => '', 'kota_kabupaten' => '', 'provinsi' => '', 'club_name' => 'PENGPROV JABAR', 'club_province' => 'Jawa Barat', 'club_city' => '', 'distance_name' => 'Relay 3000m', 'time' => null],
    ['race_class_id' => 3, 'round' => 'Kualifikasi', 'heat_name' => 'Final', 'start_grid' => 2, 'skater_id' => 32, 'entry_id' => 32, 'bib_number' => '32', 'team_name' => 'Tim Jabar', 'team_group_id' => 'tg_r1', 'team_role' => 'inti', 'created_at' => null, 'skater_name' => 'Inti 2', 'asal_sekolah' => '', 'kota_kabupaten' => '', 'provinsi' => '', 'club_name' => 'PENGPROV JABAR', 'club_province' => 'Jawa Barat', 'club_city' => '', 'distance_name' => 'Relay 3000m', 'time' => null],
    ['race_class_id' => 3, 'round' => 'Kualifikasi', 'heat_name' => 'Final', 'start_grid' => 3, 'skater_id' => 33, 'entry_id' => 33, 'bib_number' => '33', 'team_name' => 'Tim Jabar', 'team_group_id' => 'tg_r1', 'team_role' => 'inti', 'created_at' => null, 'skater_name' => 'Inti 3', 'asal_sekolah' => '', 'kota_kabupaten' => '', 'provinsi' => '', 'club_name' => 'PENGPROV JABAR', 'club_province' => 'Jawa Barat', 'club_city' => '', 'distance_name' => 'Relay 3000m', 'time' => null],
    // Class 4 & 5 Pemula 100m merged
    ['race_class_id' => 4, 'round' => 'Kualifikasi', 'heat_name' => 'Final', 'start_grid' => 1, 'skater_id' => 41, 'entry_id' => 41, 'bib_number' => '41', 'team_name' => '', 'team_group_id' => null, 'team_role' => null, 'created_at' => null, 'skater_name' => 'Pemula U6', 'asal_sekolah' => '', 'kota_kabupaten' => '', 'provinsi' => '', 'club_name' => 'Club U6', 'club_province' => 'Jawa Timur', 'club_city' => '', 'distance_name' => '100m', 'time' => null],
    ['race_class_id' => 5, 'round' => 'Kualifikasi', 'heat_name' => 'Final', 'start_grid' => 1, 'skater_id' => 51, 'entry_id' => 51, 'bib_number' => '51', 'team_name' => '', 'team_group_id' => null, 'team_role' => null, 'created_at' => null, 'skater_name' => 'Pemula U7', 'asal_sekolah' => '', 'kota_kabupaten' => '', 'provinsi' => '', 'club_name' => 'Club U7', 'club_province' => 'Jawa Tengah', 'club_city' => '', 'distance_name' => '100m', 'time' => null],
    // Class 6 Pemula 300m separate (2 heats, 7 skaters >6)
    ['race_class_id' => 6, 'round' => 'Kualifikasi', 'heat_name' => 'Heat 1', 'start_grid' => 1, 'skater_id' => 61, 'entry_id' => 61, 'bib_number' => '61', 'team_name' => '', 'team_group_id' => null, 'team_role' => null, 'created_at' => null, 'skater_name' => 'Pemula 300 A', 'asal_sekolah' => '', 'kota_kabupaten' => '', 'provinsi' => '', 'club_name' => 'Club 300', 'club_province' => 'Banten', 'club_city' => '', 'distance_name' => '300m', 'time' => null],
    ['race_class_id' => 6, 'round' => 'Kualifikasi', 'heat_name' => 'Heat 1', 'start_grid' => 2, 'skater_id' => 62, 'entry_id' => 62, 'bib_number' => '62', 'team_name' => '', 'team_group_id' => null, 'team_role' => null, 'created_at' => null, 'skater_name' => 'Pemula 300 B', 'asal_sekolah' => '', 'kota_kabupaten' => '', 'provinsi' => '', 'club_name' => 'Club 300', 'club_province' => 'Banten', 'club_city' => '', 'distance_name' => '300m', 'time' => null],
    ['race_class_id' => 6, 'round' => 'Kualifikasi', 'heat_name' => 'Heat 1', 'start_grid' => 3, 'skater_id' => 63, 'entry_id' => 63, 'bib_number' => '63', 'team_name' => '', 'team_group_id' => null, 'team_role' => null, 'created_at' => null, 'skater_name' => 'Pemula 300 C', 'asal_sekolah' => '', 'kota_kabupaten' => '', 'provinsi' => '', 'club_name' => 'Club 300', 'club_province' => 'Banten', 'club_city' => '', 'distance_name' => '300m', 'time' => null],
    ['race_class_id' => 6, 'round' => 'Kualifikasi', 'heat_name' => 'Heat 1', 'start_grid' => 4, 'skater_id' => 64, 'entry_id' => 64, 'bib_number' => '64', 'team_name' => '', 'team_group_id' => null, 'team_role' => null, 'created_at' => null, 'skater_name' => 'Pemula 300 D', 'asal_sekolah' => '', 'kota_kabupaten' => '', 'provinsi' => '', 'club_name' => 'Club 300', 'club_province' => 'Banten', 'club_city' => '', 'distance_name' => '300m', 'time' => null],
    ['race_class_id' => 6, 'round' => 'Kualifikasi', 'heat_name' => 'Heat 2', 'start_grid' => 1, 'skater_id' => 65, 'entry_id' => 65, 'bib_number' => '65', 'team_name' => '', 'team_group_id' => null, 'team_role' => null, 'created_at' => null, 'skater_name' => 'Pemula 300 E', 'asal_sekolah' => '', 'kota_kabupaten' => '', 'provinsi' => '', 'club_name' => 'Club 300', 'club_province' => 'Banten', 'club_city' => '', 'distance_name' => '300m', 'time' => null],
    ['race_class_id' => 6, 'round' => 'Kualifikasi', 'heat_name' => 'Heat 2', 'start_grid' => 2, 'skater_id' => 66, 'entry_id' => 66, 'bib_number' => '66', 'team_name' => '', 'team_group_id' => null, 'team_role' => null, 'created_at' => null, 'skater_name' => 'Pemula 300 F', 'asal_sekolah' => '', 'kota_kabupaten' => '', 'provinsi' => '', 'club_name' => 'Club 300', 'club_province' => 'Banten', 'club_city' => '', 'distance_name' => '300m', 'time' => null],
    ['race_class_id' => 6, 'round' => 'Kualifikasi', 'heat_name' => 'Heat 2', 'start_grid' => 3, 'skater_id' => 67, 'entry_id' => 67, 'bib_number' => '67', 'team_name' => '', 'team_group_id' => null, 'team_role' => null, 'created_at' => null, 'skater_name' => 'Pemula 300 G', 'asal_sekolah' => '', 'kota_kabupaten' => '', 'provinsi' => '', 'club_name' => 'Club 300', 'club_province' => 'Banten', 'club_city' => '', 'distance_name' => '300m', 'time' => null],
];

$paidTeamEntriesByClass = [
    3 => [
        ['entry_id' => 31, 'race_class_id' => 3, 'skater_id' => 31, 'bib_number' => '31', 'team_name' => 'Tim Jabar', 'team_group_id' => 'tg_r1', 'team_role' => 'inti', 'created_at' => null, 'distance_name' => 'Relay 3000m', 'skater_name' => 'Inti 1', 'club_name' => 'Jawa Barat'],
        ['entry_id' => 32, 'race_class_id' => 3, 'skater_id' => 32, 'bib_number' => '32', 'team_name' => 'Tim Jabar', 'team_group_id' => 'tg_r1', 'team_role' => 'inti', 'created_at' => null, 'distance_name' => 'Relay 3000m', 'skater_name' => 'Inti 2', 'club_name' => 'Jawa Barat'],
        ['entry_id' => 33, 'race_class_id' => 3, 'skater_id' => 33, 'bib_number' => '33', 'team_name' => 'Tim Jabar', 'team_group_id' => 'tg_r1', 'team_role' => 'inti', 'created_at' => null, 'distance_name' => 'Relay 3000m', 'skater_name' => 'Inti 3', 'club_name' => 'Jawa Barat'],
        ['entry_id' => 34, 'race_class_id' => 3, 'skater_id' => 34, 'bib_number' => '34', 'team_name' => 'Tim Jabar', 'team_group_id' => 'tg_r1', 'team_role' => 'cadangan', 'created_at' => null, 'distance_name' => 'Relay 3000m', 'skater_name' => 'Reserve 4', 'club_name' => 'Jawa Barat'],
    ],
];

$items = RollExportController::assembleHardwareUnitsFromRaw(
    $classes,
    $pelotonRows,
    $paidTeamEntriesByClass,
    [1 => 10, 2 => 10, 3 => 1, 4 => 1, 5 => 1, 6 => 10, 7 => 8],
    ['participation_type' => 'contingent_province', 'schedule_config' => $cfg, 'team_quotas' => RollTeamHelper::getDefaultQuotas()]
);

// Find items by filename/content
$byClassAndRound = [];
foreach ($items as $it) {
    $byClassAndRound[] = $it;
}

// 1. Chronological order check: R101 Kualifikasi -> R101 Final -> R102 Kualifikasi -> R103 Final -> R201 Kualifikasi -> R201 Final -> Pemula 100m Final -> Pemula 300m Kualifikasi
$check($items[0]['race_number'] === '101' && $items[0]['round_upper'] === 'KUALIFIKASI', 'First item is R101 Kualifikasi');
$check($items[1]['race_number'] === '101' && $items[1]['round_upper'] === 'FINAL', 'Second item is R101 Final');
$check($items[1]['rows'][0]['name'] === 'Rank8' && $items[1]['rows'][1]['name'] === 'Rank7', 'DTT Final preserves Heat 1 (8,7) start_grid order');

// 2. Contingent province affiliation follows user account (club_province > noisy skater.provinsi; fallback club_name)
$check($items[0]['rows'][0]['club'] === 'Jawa Barat', 'Uses user club_province over skater.provinsi Bali');
$check($items[0]['rows'][1]['club'] === 'KONTINGEN JATIM', 'Falls back to user club_name when club_province empty');
$check(strpos($items[0]['filename'], 'KU_A_Custom') !== false, 'Uses custom_name in CSV filename');
$check($items[0]['rows'][0]['time'] === '00.18.100', 'Replaces : with . in TIME format');

// 3. Team Sprint (Pair) 500m +D 3 heats labeled KUALIFIKASI (not Perempat Final)
$check($items[2]['race_number'] === '102' && $items[2]['round_upper'] === 'KUALIFIKASI', 'Team Sprint Pair 3 heats resolves KUALIFIKASI');

// 4. Relay 3000m direct_final labeled FINAL + includes missing cadangan tagged [CADANGAN]
$check($items[3]['race_number'] === '103' && $items[3]['round_upper'] === 'FINAL', 'Relay direct_final resolves FINAL');
$check(count($items[3]['rows']) === 4, 'Relay includes all 3 inti + 1 attached cadangan');
$check($items[3]['rows'][3]['name'] === 'Reserve 4 (Tim Jabar) [CADANGAN]', 'Reserve athlete tagged with team name and [CADANGAN]');

// 5. Ungenerated Day 2 300m 8 skaters projected into KUALIFIKASI + FINAL for Master Reference Sheet 1
$check($items[4]['race_number'] === '201' && $items[4]['round_upper'] === 'KUALIFIKASI' && $items[4]['has_peloton'] === false, 'Ungenerated 300m projects KUALIFIKASI in Master Reference');
$check($items[5]['race_number'] === '201' && $items[5]['round_upper'] === 'FINAL' && $items[5]['has_peloton'] === false, 'Ungenerated 300m projects FINAL in Master Reference');

// 6. Pemula 100m merged vs Pemula 300m separate & Kualifikasi
$check($items[6]['race_number'] === '301, 303' && $items[6]['round_upper'] === 'FINAL' && count($items[6]['rows']) === 2, 'Pemula 100m U6+U7 merged into 1 FINAL CSV');
$check($items[7]['race_number'] === '309' && $items[7]['round_upper'] === 'KUALIFIKASI', 'Pemula 300m stays separate and resolves KUALIFIKASI when >6');

echo "ALL HARDWARE EXPORT CHECKS PASSED ({$passed} assertions)\n";
