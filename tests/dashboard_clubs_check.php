<?php
require_once __DIR__ . '/../app/Core/Controller.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Roll/Controllers/Admin/RollAdminDashboardController.php';

use App\Roll\Controllers\Admin\RollAdminDashboardController;

$passed = 0;
$check = function (bool $cond, string $label) use (&$passed) {
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$label}\n");
        exit(1);
    }
    $passed++;
};

$entries = [
    // Club 1: legacy entries with entry_club_id=0 (must fallback to skater_club_id=1), paid via roll_payments
    ['entry_id' => 1, 'skater_id' => 101, 'entry_club_id' => 0, 'skater_club_id' => 1, 'is_manual' => 0, 'manual_invoice_code' => null, 'club_name' => 'Alpha Club', 'club_province' => 'Jawa Barat'],
    ['entry_id' => 2, 'skater_id' => 101, 'entry_club_id' => 0, 'skater_club_id' => 1, 'is_manual' => 0, 'manual_invoice_code' => null, 'club_name' => 'Alpha Club', 'club_province' => 'Jawa Barat'],

    // Club 2: mixed Paid manual token + Unpaid draft token
    ['entry_id' => 3, 'skater_id' => 201, 'entry_club_id' => 2, 'skater_club_id' => 9, 'is_manual' => 1, 'manual_invoice_code' => 'MAN-TOK-A', 'club_name' => 'Beta Kontingen', 'club_province' => 'DKI Jakarta'],
    ['entry_id' => 4, 'skater_id' => 202, 'entry_club_id' => 2, 'skater_club_id' => 9, 'is_manual' => 1, 'manual_invoice_code' => 'MAN-TOK-B', 'club_name' => 'Beta Kontingen', 'club_province' => 'DKI Jakarta'],

    // Club 3: unpaid regular registration
    ['entry_id' => 5, 'skater_id' => 301, 'entry_club_id' => 3, 'skater_club_id' => 3, 'is_manual' => 0, 'manual_invoice_code' => null, 'club_name' => 'Gamma Club', 'club_province' => 'Bali'],
];

$clubPayments = [
    ['club_id' => 1, 'status' => 'Paid'],
    ['club_id' => 3, 'status' => 'Pending'],
];

$manualPayments = [
    ['club_id' => 2, 'invoice_code' => 'man-tok-a', 'status' => 'Paid', 'club_name' => 'Beta Kontingen', 'club_province' => 'DKI Jakarta'],
    ['club_id' => 2, 'invoice_code' => 'MAN-TOK-B', 'status' => 'Pending', 'club_name' => 'Beta Kontingen', 'club_province' => 'DKI Jakarta'],
];

$usersByClub = [
    1 => ['pic_name' => 'Coach Alpha', 'phone' => '08111'],
    2 => ['pic_name' => 'PIC Beta', 'phone' => '08222'],
];

$res = RollAdminDashboardController::aggregateClubParticipantsFromRaw($entries, $clubPayments, $manualPayments, $usersByClub);

$check($res['totalClubs'] === 3, 'Total participating clubs equals 3 (no dropped legacy entries)');
$check(count($res['verifiedClubs']) === 2, 'Verified clubs count equals 2');
$check(count($res['unverifiedClubs']) === 1, 'Unverified clubs count equals 1');

$alpha = $res['verifiedClubs'][0];
$check($alpha['club_name'] === 'Alpha Club' && $alpha['total_athletes'] === 1 && $alpha['total_entries'] === 2 && $alpha['verified_entries'] === 2, 'Alpha Club legacy entry_club_id=0 verified accurately without duplicate inflation');

$beta = $res['verifiedClubs'][1];
$check($beta['club_name'] === 'Beta Kontingen' && $beta['club_province'] === 'DKI Jakarta' && $beta['verified_entries'] === 1 && $beta['unverified_entries'] === 1 && $beta['total_athletes'] === 2, 'Beta Kontingen accurately separates paid vs pending token entries and keeps province');

$gamma = $res['unverifiedClubs'][0];
$check($gamma['club_name'] === 'Gamma Club' && $gamma['unverified_entries'] === 1, 'Gamma Club pending appears in unverifiedClubs');

echo "ALL DASHBOARD CLUBS CHECKS PASSED ({$passed} assertions)\n";
