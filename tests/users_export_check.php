<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Core/Controller.php';
require_once __DIR__ . '/../app/Helpers/RollMedalHelper.php';
require_once __DIR__ . '/../app/Roll/Controllers/Master/RollUsersController.php';

use App\Helpers\RollMedalHelper;
use App\Roll\Controllers\Master\RollUsersController;

$pass = 0;
function check(bool $cond, string $msg): void {
    global $pass;
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$msg}\n");
        exit(1);
    }
    $pass++;
}

// 1. WhatsApp number normalization
check(RollUsersController::normalizeWaNumber('0812-3456-7890') === '6281234567890', '08... normalized to 628...');
check(RollUsersController::normalizeWaNumber('+62 813-9988-7766') === '6281399887766', '+62... formatted to 628...');
check(RollUsersController::normalizeWaNumber('8123456789') === '628123456789', 'leading 8 prefixed with 62');
check(RollUsersController::normalizeWaNumber('-') === '', 'dash returns empty string');
check(RollUsersController::normalizeWaNumber('0') === '', 'single zero returns empty string');

// 2. Contact rows extraction for user/club role & admin/event role
$sampleClubs = [
    [
        'club_name'      => 'GWIS Jakarta',
        'nama_lengkap'   => 'Budi Santoso',
        'phone'          => '08123456789',
        'kota'           => 'Jakarta Selatan',
        'province'       => 'DKI Jakarta',
        'account_status' => 'active',
    ],
    [
        'club_name'      => '',
        'nama_lengkap'   => 'Rina',
        'phone'          => '',
        'kota'           => '',
        'province'       => '',
        'account_status' => 'pending',
    ],
];
$clubRows = RollUsersController::buildContactExportRows($sampleClubs, 'user');
check(count($clubRows) === 2, 'returns 2 contact rows');
check($clubRows[0]['no'] === 1 && $clubRows[0]['entity_name'] === 'GWIS Jakarta', 'row 1 keeps club name');
check($clubRows[0]['contact_name'] === 'Budi Santoso' && $clubRows[0]['wa_number'] === '628123456789', 'row 1 keeps contact name & 62 WA');
check($clubRows[1]['entity_name'] === '-' && $clubRows[1]['wa_number'] === '', 'row 2 falls back safely');

// 3. SpreadsheetML XML workbook builds cleanly using shared RollMedalHelper
$hdr = '   <Row ss:Height="24">' . RollMedalHelper::xmlCell('No', false, 'sHeader') . RollMedalHelper::xmlCell('No WA', false, 'sHeader') . '</Row>' . "\n";
$xml = RollMedalHelper::buildExcelWorkbookXml([[
    'name' => 'Kontak Klub WA',
    'widths' => [45, 130],
    'blocks' => [$hdr],
]]);
check(strpos($xml, '<Workbook') !== false && strpos($xml, 'Kontak Klub WA') !== false, 'SpreadsheetML workbook XML renders cleanly');

echo "ALL {$pass} USER CONTACT EXPORT CHECKS PASSED\n";
