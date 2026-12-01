<?php
require_once __DIR__ . '/../app/Core/Controller.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Roll/Controllers/Admin/RollBibController.php';

use App\Roll\Controllers\Admin\RollBibController;

$passed = 0;
$check = function (bool $cond, string $label) use (&$passed) {
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$label}\n");
        exit(1);
    }
    $passed++;
};

$entries = [
    // 1. Atlet ganti gender (punya 2 skater_id berbeda, nama & tgl lahir sama, BIB ganda 045 & 192 -> harus disamakan ke 045)
    ['entry_id' => 1, 'skater_id' => 10, 'skater_name' => 'Andi Pratama', 'birth_date' => '2014-05-01', 'gender' => 'M', 'owner_club_id' => 1, 'bib_number' => '192', 'is_paid' => 1],
    ['entry_id' => 2, 'skater_id' => 88, 'skater_name' => '  andi   pratama ', 'birth_date' => '2014-05-01', 'gender' => 'F', 'owner_club_id' => 1, 'bib_number' => '045', 'is_paid' => 1],
    ['entry_id' => 3, 'skater_id' => 88, 'skater_name' => 'Andi Pratama', 'birth_date' => '2014-05-01', 'gender' => 'F', 'owner_club_id' => 1, 'bib_number' => null, 'is_paid' => 1],

    // 2. Nama sama, tgl lahir kosong, klub sama tapi gender beda -> fallback nama+klub, ikut mewarisi BIB dari entri yg sudah punya atau history
    ['entry_id' => 4, 'skater_id' => 20, 'skater_name' => 'Siti Aisyah', 'birth_date' => '', 'gender' => 'M', 'owner_club_id' => 2, 'bib_number' => '012', 'is_paid' => 1],
    ['entry_id' => 5, 'skater_id' => 21, 'skater_name' => 'Siti Aisyah', 'birth_date' => '', 'gender' => 'F', 'owner_club_id' => 5, 'bib_number' => null, 'is_paid' => 1],

    // 3. Dua atlet BERBEDA dengan nama kebetulan sama, tetapi BEDA klub DAN BEDA tgl lahir -> tetap diberi 2 BIB terpisah
    ['entry_id' => 6, 'skater_id' => 30, 'skater_name' => 'Budi Santoso', 'birth_date' => '2012-01-01', 'gender' => 'M', 'owner_club_id' => 3, 'bib_number' => '030', 'is_paid' => 1],
    ['entry_id' => 7, 'skater_id' => 31, 'skater_name' => 'Budi Santoso', 'birth_date' => '2016-06-06', 'gender' => 'M', 'owner_club_id' => 4, 'bib_number' => null, 'is_paid' => 1],

    // 4. Atlet yang seluruh entrinya sempat terhapus & di-input ulang -> harus memulihkan BIB lama dari storedBibRows (099)
    ['entry_id' => 8, 'skater_id' => 40, 'skater_name' => 'Rafi Akbar', 'birth_date' => '2013-08-17', 'gender' => 'M', 'owner_club_id' => 6, 'bib_number' => null, 'is_paid' => 1],

    // 5. Atlet belum lunas -> tidak boleh dibuatkan BIB baru
    ['entry_id' => 9, 'skater_id' => 50, 'skater_name' => 'Atlet Unpaid', 'birth_date' => '2015-02-02', 'gender' => 'F', 'owner_club_id' => 7, 'bib_number' => null, 'is_paid' => 0],

    // 6. Atlet sudah punya BIB 327 dari nomor individu, entri Relay baru belum terdeteksi is_paid -> tetap disinkronkan 327
    ['entry_id' => 10, 'skater_id' => 60, 'skater_name' => 'SANIA LITUHAYU PRAMESWARI', 'birth_date' => '2016-06-06', 'gender' => 'F', 'owner_club_id' => 60, 'bib_number' => '327', 'is_paid' => 1],
    ['entry_id' => 11, 'skater_id' => 60, 'skater_name' => 'SANIA LITUHAYU PRAMESWARI', 'birth_date' => '2016-06-06', 'gender' => 'F', 'owner_club_id' => 60, 'bib_number' => null, 'is_paid' => 0],
];

$storedHistory = [
    ['skater_id' => 40, 'skater_name_norm' => 'rafi akbar', 'birth_date' => '2013-08-17', 'owner_club_id' => 6, 'bib_number' => '099'],
];

$plan = RollBibController::resolveBibAssignmentsFromRaw($entries, $storedHistory);
$byEntry = [];
foreach ($plan['updates'] as $u) {
    $byEntry[$u['entry_id']] = $u['bib_number'];
}

$check(($byEntry[1] ?? null) === '045', 'Duplicate BIB 192 unified down to smallest BIB 045 despite different gender/skater_id');
$check(!isset($byEntry[2]), 'Smallest BIB 045 kept untouched');
$check(($byEntry[3] ?? null) === '045', 'Blank entry on gender-switched skater inherits unified BIB 045');
$check(($byEntry[5] ?? null) === '012', 'Fallback same-name athlete with different gender/club inherits BIB 012');
$check(isset($byEntry[7]) && $byEntry[7] !== '030' && $byEntry[7] === '328', 'Different birth_date + different club protects distinct kids (gets next 328)');
$check(($byEntry[8] ?? null) === '099', 'Re-created entry recovers previous BIB 099 from stored history instead of resetting');
$check(!isset($byEntry[9]), 'Unpaid athlete is not assigned a new BIB');
$check(($byEntry[11] ?? null) === '327', 'Relay entry missing BIB inherits skater existing event BIB 327');
$check($plan['new_bib_count'] === 1, 'Only 1 genuinely new BIB issued (328)');
$check($plan['unified_entries'] === 1, 'Exactly 1 duplicate BIB entry unified (192 -> 045)');

echo "ALL BIB GENERATION CHECKS PASSED ({$passed} assertions)\n";
