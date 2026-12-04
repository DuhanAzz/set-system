<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Helpers/RollScheduleHelper.php';

use App\Helpers\RollScheduleHelper;

$pass = 0;
function check(bool $cond, string $msg): void {
    global $pass;
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$msg}\n");
        exit(1);
    }
    $pass++;
}

// 1. resolvePemulaMode
check(RollScheduleHelper::resolvePemulaMode(null) === 'merged', 'default mode null -> merged');
check(RollScheduleHelper::resolvePemulaMode('') === 'merged', 'empty mode -> merged');
check(RollScheduleHelper::resolvePemulaMode('split') === 'split', 'split -> split');
check(RollScheduleHelper::resolvePemulaMode('SPLIT') === 'split', 'SPLIT case-insensitive -> split');

// 2. isPemulaTimedBlock
check(RollScheduleHelper::isPemulaTimedBlock('Pemula', 'KU A', '100m') === true, 'Pemula 100m is timed block');
check(RollScheduleHelper::isPemulaTimedBlock('Pemula', 'KU B', '200m') === true, 'Pemula 200m is timed block');
check(RollScheduleHelper::isPemulaTimedBlock('Pemula', 'KU C', '300m') === false, 'Pemula 300m follows standard 300m rules');
check(RollScheduleHelper::isPemulaTimedBlock('Standart', 'KU A', '100m') === false, 'Standart 100m is not Pemula block');

// 3. buildDisplayTimelineForDay merged vs split
$timelineJson = json_encode([
    'by_day' => [
        '3' => [
            'day' => 3,
            'items' => [
                [
                    'class_id' => 101, 'race_time' => '07:30 - 09:30', 'heats' => 1,
                    'race_number' => '301', 'distance_name' => '100m', 'group_name' => 'KU A',
                    'roller_name' => 'Pemula', 'gender' => 'Putri', 'round_badge' => 'FINAL',
                    'is_pemula_block' => true,
                ],
                [
                    'class_id' => 102, 'race_time' => '07:30 - 09:30', 'heats' => 1,
                    'race_number' => '302', 'distance_name' => '200m', 'group_name' => 'KU A',
                    'roller_name' => 'Pemula', 'gender' => 'Putra', 'round_badge' => 'FINAL',
                    'is_pemula_block' => true,
                ],
                [
                    'class_id' => 103, 'race_time' => '09:35 - 09:50', 'heats' => 2,
                    'race_number' => '303', 'distance_name' => '300m', 'group_name' => 'KU B',
                    'roller_name' => 'Pemula', 'gender' => 'Putri', 'round_badge' => 'KUALIFIKASI',
                    'is_pemula_block' => false,
                ],
            ],
        ],
    ],
]);
$counts = [101 => 8, 102 => 10, 103 => 7];

$mergedRows = RollScheduleHelper::buildDisplayTimelineForDay(3, $timelineJson, $counts, true);
check(is_array($mergedRows) && count($mergedRows) === 2, 'merged mode combines timed pemula block + keeps 300m separate');
check(($mergedRows[0]['roller_name'] ?? '') === 'PEMULA', 'merged row roller is PEMULA');
check(($mergedRows[0]['total_athletes'] ?? 0) === 18, 'merged row sums athletes across pemula classes');
check(!empty($mergedRows[0]['is_pemula_block']), 'merged row flagged as pemula block');
check(($mergedRows[1]['race_number'] ?? '') === '303', '300m remains separate row in merged mode');

$splitRows = RollScheduleHelper::buildDisplayTimelineForDay(3, $timelineJson, $counts, false);
check(is_array($splitRows) && count($splitRows) === 3, 'split mode preserves all 3 scheduled rows individually');
check(($splitRows[0]['race_number'] ?? '') === '301' && ($splitRows[0]['total_athletes'] ?? 0) === 8, 'split row 0 preserves race 301 & count');
check(($splitRows[1]['race_number'] ?? '') === '302' && ($splitRows[1]['group_name'] ?? '') === 'KU A', 'split row 1 preserves race 302');
check(empty($splitRows[0]['is_pemula_block']) && empty($splitRows[1]['is_pemula_block']), 'split rows are unflagged');

// 4. sortRaceBookEntriesForDay split preserves arranged race_number order across distances
$splitDayBook = [
    102 => [
        'meta' => ['nomor' => '302', 'distance_name' => '200m', 'roller_name' => 'Pemula', 'group_name' => 'KU A', 'raw_gender' => 'pi', 'is_pemula' => false, 'is_pemula_class' => true],
        'rounds' => ['Final' => ['Starting List' => []]],
    ],
    103 => [
        'meta' => ['nomor' => '303', 'distance_name' => '100m', 'roller_name' => 'Pemula', 'group_name' => 'KU B', 'raw_gender' => 'pa', 'is_pemula' => false, 'is_pemula_class' => true],
        'rounds' => ['Final' => ['Starting List' => []]],
    ],
    101 => [
        'meta' => ['nomor' => '301', 'distance_name' => '100m', 'roller_name' => 'Pemula', 'group_name' => 'KU A', 'raw_gender' => 'pa', 'is_pemula' => false, 'is_pemula_class' => true],
        'rounds' => ['Final' => ['Starting List' => []]],
    ],
    100 => [
        'meta' => ['nomor' => '301', 'distance_name' => '100m', 'roller_name' => 'Pemula', 'group_name' => 'KU A', 'raw_gender' => 'pi', 'is_pemula' => false, 'is_pemula_class' => true],
        'rounds' => ['Final' => ['Starting List' => []]],
    ],
];
$sortedSplit = RollScheduleHelper::sortRaceBookEntriesForDay($splitDayBook, false);
check(array_keys($sortedSplit) === [100, 101, 102, 103], 'split Race Book follows exact race_number order (301 Pi, 301 Pa, 302 Pi, 303 Pa)');

echo "OK ({$pass} checks passed)\n";
