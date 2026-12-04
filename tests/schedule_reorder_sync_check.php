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

// 1. Round-trip day_settings & auto-default for moved Day 4
$timelineSample = json_encode([
    'config' => RollScheduleHelper::sanitizeConfig(['dur_500_spd' => 2.5]),
    'day_settings' => RollScheduleHelper::sanitizeDaySettings([
        'start_times'       => [1 => '08:00', 2 => '07:45'],
        'break_start_times' => [1 => '12:00', 2 => ''],
        'break_end_times'   => [1 => '13:15', 2 => ''],
        'pemula_duration'   => 2.5,
    ]),
    'by_day' => [],
]);

$extractedDay = RollScheduleHelper::extractEventDaySettings($timelineSample);
check(($extractedDay['start_times'][1] ?? '') === '08:00', 'extracts day 1 start time');
check(($extractedDay['break_start_times'][2] ?? 'x') === '', 'preserves intentionally empty day 2 break');
check((float)($extractedDay['pemula_duration'] ?? 0) === 2.5, 'preserves pemula_duration 2.5');

$expandedForDay4 = RollScheduleHelper::sanitizeDaySettings($extractedDay, [1, 2, 4]);
check(($expandedForDay4['start_times'][4] ?? '') === '07:30', 'defaults missing day 4 start time to 07:30');
check(($expandedForDay4['break_start_times'][4] ?? '') === '11:30', 'defaults missing day 4 break start');
check(($expandedForDay4['break_end_times'][4] ?? '') === '13:00', 'defaults missing day 4 break end');

// 2. Non-contiguous order preservation between Atur Urutan, calculateSchedule, and sortRaceBookEntriesForDay
$classes = [
    ['id' => 11, 'race_number' => '101', 'distance_name' => 'DTT 200m', 'roller_name' => 'Speed', 'group_name' => 'KU A', 'gender' => 'Putri', 'max_lanes' => 2],
    ['id' => 12, 'race_number' => '102', 'distance_name' => '1000m',    'roller_name' => 'Speed', 'group_name' => 'KU A', 'gender' => 'Putri', 'max_lanes' => 8],
    ['id' => 13, 'race_number' => '103', 'distance_name' => 'DTT 200m', 'roller_name' => 'Speed', 'group_name' => 'Senior', 'gender' => 'Putri', 'max_lanes' => 2],
    ['id' => 14, 'race_number' => '104', 'distance_name' => '500m',     'roller_name' => 'Speed', 'group_name' => 'KU A', 'gender' => 'Putri', 'max_lanes' => 6],
    ['id' => 15, 'race_number' => '105', 'distance_name' => '500m',     'roller_name' => 'Speed', 'group_name' => 'KU B', 'gender' => 'Putri', 'max_lanes' => 6],
    ['id' => 41, 'race_number' => '401', 'distance_name' => '1000m',    'roller_name' => 'Speed', 'group_name' => 'Senior', 'gender' => 'Putra', 'max_lanes' => 8],
];
$paid = [11 => 4, 12 => 6, 13 => 4, 14 => 4, 15 => 4, 41 => 5];
$cfg = RollScheduleHelper::sanitizeConfig(['include_next_rounds' => 0]);

$calc = RollScheduleHelper::calculateSchedule($classes, [], $paid, $extractedDay, $cfg);
check(isset($calc['by_day'][1]) && isset($calc['by_day'][4]), 'calculates both day 1 and newly moved day 4');

$schedOrderDay1 = array_map(static fn($it) => (int)$it['class_id'], $calc['by_day'][1]['items']);
check($schedOrderDay1 === [11, 12, 13, 14, 15], 'calculateSchedule preserves non-contiguous race order 101->102->103->104->105');

// Verify Race Book produces exact same sequence 11 -> 12 -> 13 -> 14 -> 15 even when input array is scrambled
$dayFullBook = [
    13 => ['meta' => ['nomor' => '103', 'distance_name' => 'DTT 200m', 'roller_name' => 'Speed', 'group_name' => 'Senior', 'raw_gender' => 'pi'], 'rounds' => ['Final' => ['Final' => []]]],
    15 => ['meta' => ['nomor' => '105', 'distance_name' => '500m', 'roller_name' => 'Speed', 'group_name' => 'KU B', 'raw_gender' => 'pi'], 'rounds' => ['Kualifikasi' => ['Heat 1' => []]]],
    11 => ['meta' => ['nomor' => '101', 'distance_name' => 'DTT 200m', 'roller_name' => 'Speed', 'group_name' => 'KU A', 'raw_gender' => 'pi'], 'rounds' => ['Final' => ['Final' => []]]],
    14 => ['meta' => ['nomor' => '104', 'distance_name' => '500m', 'roller_name' => 'Speed', 'group_name' => 'KU A', 'raw_gender' => 'pi'], 'rounds' => ['Kualifikasi' => ['Heat 1' => []]]],
    12 => ['meta' => ['nomor' => '102', 'distance_name' => '1000m', 'roller_name' => 'Speed', 'group_name' => 'KU A', 'raw_gender' => 'pi'], 'rounds' => ['Kualifikasi' => ['Heat 1' => []]]],
];
$sortedBook = RollScheduleHelper::sortRaceBookEntriesForDay($dayFullBook, true);
check(array_keys($sortedBook) === [11, 12, 13, 14, 15], 'sortRaceBookEntriesForDay matches calculateSchedule order 101->102->103->104->105');

// 3. Contiguous same-distance classes still group phase ranks (Kualifikasi before Semi Final) within their contiguous run
$contiguousPhaseBook = [
    14 => ['meta' => ['nomor' => '104', 'distance_name' => '500m', 'roller_name' => 'Speed', 'group_name' => 'KU A', 'raw_gender' => 'pi'], 'rounds' => ['Semi Final' => ['Semi Final 1' => [], 'Semi Final 2' => []]]],
    15 => ['meta' => ['nomor' => '105', 'distance_name' => '500m', 'roller_name' => 'Speed', 'group_name' => 'KU B', 'raw_gender' => 'pi'], 'rounds' => ['Kualifikasi' => ['Heat 1' => [], 'Heat 2' => [], 'Heat 3' => [], 'Heat 4' => [], 'Heat 5' => []]]],
];
$sortedContiguous = RollScheduleHelper::sortRaceBookEntriesForDay($contiguousPhaseBook, true);
check(array_keys($sortedContiguous) === [15, 14], 'contiguous block still places Kualifikasi (105) before Semi Final (104)');

echo "OK ({$pass} checks passed)\n";
