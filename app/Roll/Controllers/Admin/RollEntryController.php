<?php

namespace App\Roll\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use PDO;

class RollEntryController extends Controller {

    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            header("Location: " . getenv('APP_URL') . "/roll/login");
            exit;
        }
    }

    public function index() {
        $db = Database::getInstance()->getConnection();
        $targetEventId = $_SESSION['roll_admin_active_event_id'] ?? 0;
        try { $db->exec("ALTER TABLE roll_events ADD COLUMN is_token_open TINYINT(1) DEFAULT 0"); } catch (\Exception $e) {}

        if ($targetEventId == 0) {
            $_SESSION['flash_message'] = "Pilih Event terlebih dahulu!";
            $_SESSION['flash_type'] = "warning";
            header("Location: " . getenv('APP_URL') . "/roll/admin/dashboard");
            exit;
        }

        // Handle Action Approve/Reject Pembayaran
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $paymentIdApprove = (int)($_POST['approve_payment_id'] ?? 0);
            $paymentIdReject  = (int)($_POST['reject_payment_id'] ?? 0);
            
            if ($paymentIdApprove > 0) {
                try {
                    $stmt = $db->prepare("UPDATE roll_payments SET status = 'Paid', created_at = NOW() WHERE id = ? AND event_id = ?");
                    $stmt->execute([$paymentIdApprove, $targetEventId]);
                    $_SESSION['flash_type'] = 'success'; 
                    $_SESSION['flash_message'] = 'Pembayaran Lunas! Klub diverifikasi.';
                } catch (\Exception $e) {}
                header("Location: " . getenv('APP_URL') . "/roll/admin/entries"); exit;
            }
            
            $paymentIdRollback = (int)($_POST["rollback_payment_id"] ?? 0);
            if ($paymentIdRollback > 0) {
                try {
                    $stmt = $db->prepare("UPDATE roll_payments SET status = 'Unpaid', created_at = NOW() WHERE id = ? AND event_id = ?");
                    $stmt->execute([$paymentIdRollback, $targetEventId]);
                    $_SESSION["flash_type"] = "info";
                    $_SESSION["flash_message"] = "Verifikasi Dibatalkan. Status kembali Belum Lunas (Unpaid).";
                } catch (\Exception $e) {}
                header("Location: " . getenv("APP_URL") . "/roll/admin/entries"); exit;
            }
            if ($paymentIdReject > 0) {
                try {
                    $stmt = $db->prepare("UPDATE roll_payments SET status = 'Rejected', created_at = NOW() WHERE id = ? AND event_id = ?");
                    $stmt->execute([$paymentIdReject, $targetEventId]);
                    $_SESSION['flash_type'] = 'warning'; 
                    $_SESSION['flash_message'] = 'Pembayaran Ditolak.';
                } catch (\Exception $e) {}
                header("Location: " . getenv('APP_URL') . "/roll/admin/entries"); exit;
            }

            $deleteClubId = (int)($_POST["delete_club_id"] ?? 0);
            if ($deleteClubId > 0) {
                try {
                    $db->beginTransaction();
                    self::deleteClubEventEntries($db, $deleteClubId, (int)$targetEventId);
                    $db->commit();

                    $_SESSION["flash_type"] = "success";
                    $_SESSION["flash_message"] = "Seluruh pendaftaran klub & bukti bayar berhasil dihapus permanen.";
                } catch (\Throwable $e) {
                    if ($db->inTransaction()) {
                        $db->rollBack();
                    }
                    $_SESSION["flash_type"] = "error";
                    $_SESSION["flash_message"] = "Gagal menghapus pendaftaran: " . $e->getMessage();
                }
                header("Location: " . getenv('APP_URL') . "/roll/admin/entries"); exit;
            }
        }

        // Fetch entry fees for dynamic calculation with safe helper
        $eventFees = \App\Helpers\RollFinanceHelper::getEventFees($db, $targetEventId);

        // Query List Klub & Payments
        try {
            $sql = "SELECT 
                        p.id as payment_id,
                        p.status as payment_status,
                        p.payment_proof as file_path,
                        p.total_amount as amount,
                        p.event_id,
                        c.id as club_id,
                        c.club_name as nama_lengkap,
                        u.email,
                        (SELECT COUNT(*) FROM roll_entries e JOIN roll_skaters s ON e.skater_id = s.id WHERE s.club_id = c.id AND e.event_id = ? AND (e.manual_invoice_code IS NULL OR e.manual_invoice_code NOT LIKE 'MAN-TOK-%')) as total_entries
                    FROM roll_clubs c
                    LEFT JOIN roll_payments p ON p.club_id = c.id AND p.event_id = ?
                    LEFT JOIN roll_users u ON u.club_id = c.id
                    WHERE (SELECT COUNT(*) FROM roll_entries e JOIN roll_skaters s ON e.skater_id = s.id WHERE s.club_id = c.id AND e.event_id = ? AND (e.manual_invoice_code IS NULL OR e.manual_invoice_code NOT LIKE 'MAN-TOK-%')) > 0
                    ORDER BY 
                        CASE WHEN p.status = 'Pending' THEN 1 ELSE 2 END, 
                        p.created_at DESC";
            
            $stmt = $db->prepare($sql);
            $stmt->execute([$targetEventId, $targetEventId, $targetEventId]);
            $listData = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Calculate dynamic amount always to ensure correctness regardless of old DB values
            foreach ($listData as &$row) {
                $stmtEntries = $db->prepare("
                    SELECT s.id as skater_id, sc.class_name, d.distance_name, e.team_name, e.race_class_id
                    FROM roll_entries e
                    JOIN roll_skaters s ON e.skater_id = s.id
                    LEFT JOIN roll_event_details ed ON e.race_class_id = ed.id
                    LEFT JOIN roll_ref_skate_classes sc ON ed.skate_class_id = sc.id
                    LEFT JOIN roll_ref_distances d ON ed.distance_id = d.id
                    WHERE s.club_id = ? AND e.event_id = ? AND (e.manual_invoice_code IS NULL OR e.manual_invoice_code NOT LIKE 'MAN-TOK-%')
                ");
                $stmtEntries->execute([$row['club_id'], $targetEventId]);
                $entriesData = $stmtEntries->fetchAll(PDO::FETCH_ASSOC);
                
                $financeCalc = \App\Helpers\RollFinanceHelper::calculateTotalTagihan($entriesData, $eventFees);
                $row['amount'] = $financeCalc['total_amount'];
            }
        } catch (\Throwable $e) {
            $listData = [];
        }

        $auditSummary = \App\Helpers\RollEntryAuditHelper::fetchEventAuditSummary($db, (int)$targetEventId);

        return $this->view('roll/admin/entries/index', [
            'listData'      => $listData,
            'targetEventId' => $targetEventId,
            'auditSummary'  => $auditSummary,
        ]);
    }

    /**
     * Audit seluruh baris entri klub/invoice untuk detail & manual_invoice_detail.
     */
    private function buildAuditedGroupedSkaters(PDO $db, int $eventId, array $allEntries, array $skaterFees, ?string $eventDate): array {
        $eventClasses = \App\Helpers\RollEntryAuditHelper::fetchEventClassesForCorrection($db, $eventId);
        $allowTeamKuMix = \App\Helpers\RollTeamHelper::isTeamKuMixAllowed($db, $eventId);
        $groupedSkaters = [];
        $anomalySummary = ['total' => 0, 'gender' => 0, 'age' => 0, 'pon' => 0];

        foreach ($allEntries as $ent) {
            $sId = (int)$ent['skater_id'];
            $audit = \App\Helpers\RollEntryAuditHelper::auditEntryRow($ent, $eventDate, $allowTeamKuMix);
            if ($audit['has_anomaly']) {
                $anomalySummary['total']++;
                if ($audit['gender_mismatch']) $anomalySummary['gender']++;
                if ($audit['age_mismatch']) $anomalySummary['age']++;
                if ($audit['pon_mismatch']) $anomalySummary['pon']++;
            }

            $isTeamItem = !empty($ent['team_name']) || \App\Helpers\RollTeamHelper::classifyDistance((string)($ent['distance_name'] ?? '')) !== null;
            $suggestedMatch = null;
            if ($audit['is_eligibility_error'] && !$isTeamItem) {
                $suggestedMatch = \App\Helpers\RollEntryAuditHelper::findMatchingReplacementClass(
                    $db,
                    $eventId,
                    $ent,
                    $ent,
                    $eventDate,
                    $eventClasses
                );
            }

            if (!isset($groupedSkaters[$sId])) {
                $rawGender = \App\Helpers\DateHelper::normalizeSkaterGender($ent['gender'] ?? null);
                $groupedSkaters[$sId] = [
                    'info' => [
                        'id'             => $sId,
                        'nama'           => $ent['skater_name'],
                        'gender'         => $rawGender === 'F' ? 'Putri' : 'Putra',
                        'raw_gender'     => $rawGender ?: 'M',
                        'lahir'          => $ent['birth_date'],
                        'effective_age'  => \App\Helpers\DateHelper::getSkaterEventAge($ent, $eventDate),
                        'is_pon_veteran' => (int)($ent['is_pon_veteran'] ?? 0),
                    ],
                    'items'    => [],
                    'subtotal' => $skaterFees[$sId] ?? 0,
                ];
            }

            $groupedSkaters[$sId]['items'][] = [
                'entry_id'        => (int)($ent['entry_id'] ?? 0),
                'race_class_id'   => (int)($ent['race_class_id'] ?? 0),
                'skate_class_id'  => (int)($ent['skate_class_id'] ?? 0),
                'distance_id'     => (int)($ent['distance_id'] ?? 0),
                'distance'        => $ent['distance'],
                'distance_name'   => $ent['distance_name'] ?? $ent['distance'],
                'stroke'          => $ent['category_name'] ?: $ent['distance_name'],
                'age_group'       => $ent['group_name'],
                'class_gender'    => $ent['class_gender'] ?? '',
                'class_name'      => $ent['class_name'] ?? '',
                'team_name'       => $ent['team_name'] ?? null,
                'is_team'         => $isTeamItem,
                'is_manual'       => $ent['is_manual'],
                'audit'           => $audit,
                'suggested_match' => $suggestedMatch,
            ];
        }

        return [
            'groupedSkaters' => $groupedSkaters,
            'anomalySummary' => $anomalySummary,
            'eventClasses'   => $eventClasses,
        ];
    }

    private function resolveSafeReturnUrl(?string $rawUrl, string $fallback): string {
        $url = trim((string)$rawUrl);
        if ($url === '') return $fallback;
        $appUrl = rtrim((string)getenv('APP_URL'), '/');
        if (strpos($url, '/') === 0 || ($appUrl !== '' && strpos($url, $appUrl) === 0)) {
            return $url;
        }
        return $fallback;
    }

    public function move_entry_class() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit;
        $db = Database::getInstance()->getConnection();
        $eventId = (int)($_POST['event_id'] ?? ($_SESSION['roll_admin_active_event_id'] ?? 0));
        $entryId = (int)($_POST['entry_id'] ?? 0);
        $targetClassId = isset($_POST['target_class_id']) && $_POST['target_class_id'] !== '' ? (int)$_POST['target_class_id'] : null;
        $adminId = (int)($_SESSION['roll_user_id'] ?? 0);

        $res = \App\Helpers\RollEntryAuditHelper::moveSingleEntryClass($db, $eventId, $entryId, $targetClassId, $adminId);
        $_SESSION['flash_message'] = $res['message'];
        $_SESSION['flash_type'] = !empty($res['ok']) ? 'success' : 'error';

        $redirect = $this->resolveSafeReturnUrl($_POST['return_url'] ?? '', getenv('APP_URL') . '/roll/admin/entries');
        header('Location: ' . $redirect);
        exit;
    }

    public function correct_skater_profile() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit;
        $db = Database::getInstance()->getConnection();
        $eventId = (int)($_POST['event_id'] ?? ($_SESSION['roll_admin_active_event_id'] ?? 0));
        $skaterId = (int)($_POST['skater_id'] ?? 0);
        $adminId = (int)($_SESSION['roll_user_id'] ?? 0);

        $res = \App\Helpers\RollEntryAuditHelper::correctSkaterProfileAndMigrate(
            $db,
            $eventId,
            $skaterId,
            [
                'gender'         => $_POST['gender'] ?? '',
                'birth_date'     => $_POST['birth_date'] ?? '',
                'is_pon_veteran' => !empty($_POST['is_pon_veteran']) ? 1 : 0,
            ],
            [
                'remove_unmatched'    => !empty($_POST['remove_unmatched']),
                'remove_invalid_team' => !empty($_POST['remove_invalid_team']),
            ],
            $adminId
        );
        $_SESSION['flash_message'] = $res['message'];
        $_SESSION['flash_type'] = !empty($res['ok']) ? (!empty($res['warnings']) ? 'warning' : 'success') : 'error';

        $redirect = $this->resolveSafeReturnUrl($_POST['return_url'] ?? '', getenv('APP_URL') . '/roll/admin/entries');
        header('Location: ' . $redirect);
        exit;
    }

    public function safe_delete_entry() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit;
        $db = Database::getInstance()->getConnection();
        $eventId = (int)($_POST['event_id'] ?? ($_SESSION['roll_admin_active_event_id'] ?? 0));
        $entryId = (int)($_POST['entry_id'] ?? 0);
        $adminId = (int)($_SESSION['roll_user_id'] ?? 0);

        $res = \App\Helpers\RollEntryAuditHelper::safeDeleteEntry($db, $eventId, $entryId, $adminId);
        $_SESSION['flash_message'] = $res['message'];
        $_SESSION['flash_type'] = !empty($res['ok']) ? 'success' : 'error';

        $redirect = $this->resolveSafeReturnUrl($_POST['return_url'] ?? '', getenv('APP_URL') . '/roll/admin/entries');
        header('Location: ' . $redirect);
        exit;
    }

    /**
     * Hapus permanen entri reguler & bukti bayar klub pada event tertentu.
     * Ownership entri reguler berada di roll_skaters.club_id (roll_entries.club_id sering NULL).
     */
    public static function deleteClubEventEntries(PDO $db, int $clubId, int $eventId): int {
        $stmtDelE = $db->prepare("
            DELETE FROM roll_entries
            WHERE event_id = ?
              AND (club_id = ? OR skater_id IN (SELECT id FROM roll_skaters WHERE club_id = ?))
              AND (manual_invoice_code IS NULL OR manual_invoice_code NOT LIKE 'MAN-TOK-%')
        ");
        $stmtDelE->execute([$eventId, $clubId, $clubId]);
        $deletedEntries = $stmtDelE->rowCount();

        $stmtDelP = $db->prepare("DELETE FROM roll_payments WHERE club_id = ? AND event_id = ?");
        $stmtDelP->execute([$clubId, $eventId]);

        return $deletedEntries;
    }

    public function detail() {
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            header("Location: " . getenv('APP_URL') . "/roll/login");
            exit;
        }
        
        $db = Database::getInstance()->getConnection();
        $eventId = (int)($_GET['event_id'] ?? 0);
        $targetClubId = (int)($_GET['id'] ?? 0);
        
        if ($eventId == 0 || $targetClubId == 0) {
            die("Parameter URL tidak lengkap.");
        }
        
        // --- HANDLE POST AKSI ---
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_type'])) {
            $payId = (int)($_POST['payment_id'] ?? 0);
            $action = $_POST['action_type']; 
            
            if ($payId > 0) {
                try {
                    $newStatus = 'Pending';
                    if ($action === 'approve') $newStatus = 'Paid';
                    elseif ($action === 'reject') $newStatus = 'Rejected';
                    elseif ($action === 'rollback') $newStatus = 'Unpaid';
                    
                    $stmt = $db->prepare("UPDATE roll_payments SET status = ?, created_at = NOW() WHERE id = ?");
                    $stmt->execute([$newStatus, $payId]);
                    
                    $_SESSION['flash_type'] = 'success';
                    $_SESSION['flash_message'] = 'Status pembayaran berhasil diperbarui!';
                } catch (\Exception $e) {
                    $_SESSION['flash_type'] = 'error';
                    $_SESSION['flash_message'] = 'Gagal memperbarui status.';
                }
            } else if ($action === 'approve') {
                 // Insert if doesn't exist
                 $stmt = $db->prepare("INSERT INTO roll_payments (event_id, club_id, status) VALUES (?, ?, 'Paid')");
                 $stmt->execute([$eventId, $targetClubId]);
                 
                 $_SESSION['flash_type'] = 'success';
                 $_SESSION['flash_message'] = 'Status pembayaran berhasil disetujui!';
            }
            
            header("Location: " . getenv('APP_URL') . "/roll/admin/entries/detail?id=$targetClubId&event_id=$eventId");
            exit;
        }
        
        // 2. AMBIL DATA EVENT
        $stmtEvt = $db->prepare("SELECT * FROM roll_events WHERE id = ? LIMIT 1");
        $stmtEvt->execute([$eventId]);
        $eventData = $stmtEvt->fetch(PDO::FETCH_ASSOC);
        if (!$eventData) die("Event tidak ditemukan");
        
        // AMBIL DATA KLUB
        $stmtClub = $db->prepare("SELECT c.club_name, u.email, u.phone FROM roll_clubs c LEFT JOIN roll_users u ON u.club_id = c.id WHERE c.id = ?");
        $stmtClub->execute([$targetClubId]);
        $clubData = $stmtClub->fetch(PDO::FETCH_ASSOC);
        
        $clubName = $clubData['club_name'] ?? 'Klub ID: ' . $targetClubId;
        $emailUser = $clubData['email'] ?? 'No Email';
        $phoneUser = $clubData['phone'] ?? '';
        
        // AMBIL DATA PEMBAYARAN
        $stmtPay = $db->prepare("SELECT * FROM roll_payments WHERE event_id = ? AND club_id = ? LIMIT 1");
        $stmtPay->execute([$eventId, $targetClubId]);
        $payData = $stmtPay->fetch(PDO::FETCH_ASSOC);
        
        // AMBIL SEMUA ENTRI ATLET DARI KLUB INI
        $sqlEntries = "SELECT e.id as entry_id, e.team_name, e.team_role,
                              s.id as skater_id, s.skater_name, s.gender, s.birth_date, s.is_pon_veteran,
                              ed.skate_class_id, ed.distance_id, ed.gender as class_gender,
                              a.group_name, a.min_year, a.max_year, d.distance_name, ed.category_name, ed.distance, e.race_class_id, sc.class_name, e.is_manual
                       FROM roll_entries e
                       JOIN roll_skaters s ON e.skater_id = s.id
                       LEFT JOIN roll_event_details ed ON e.race_class_id = ed.id
                       LEFT JOIN roll_ref_distances d ON ed.distance_id = d.id
                       LEFT JOIN roll_ref_age_groups a ON ed.age_group_id = a.id
                       LEFT JOIN roll_ref_skate_classes sc ON ed.skate_class_id = sc.id
                       WHERE e.event_id = ? AND s.club_id = ? AND (e.manual_invoice_code IS NULL OR e.manual_invoice_code NOT LIKE 'MAN-TOK-%')
                       ORDER BY s.skater_name ASC";
        $stmtE = $db->prepare($sqlEntries);
        $stmtE->execute([$eventId, $targetClubId]);
        $allEntries = $stmtE->fetchAll(PDO::FETCH_ASSOC);
        
        $financeCalc = \App\Helpers\RollFinanceHelper::calculateTotalTagihan($allEntries, $eventData);
        $totalTagihan = $financeCalc['total_amount'];
        $skaterFees = $financeCalc['skater_fees'];

        $auditBundle = $this->buildAuditedGroupedSkaters($db, $eventId, $allEntries, $skaterFees, $eventData['event_date_start'] ?? null);
        $regCtx = \App\Roll\Controllers\User\RollRegistrationController::loadClubEventContext($db, $eventId, $targetClubId, false, true);

        return $this->view('roll/admin/entries/detail', [
            'eventId'        => $eventId,
            'eventName'      => $eventData['event_name'] ?? ('Event #' . $eventId),
            'targetUserId'   => $targetClubId,
            'clubName'       => $clubName,
            'emailUser'      => $emailUser,
            'phoneUser'      => $phoneUser,
            'payData'        => $payData,
            'groupedSkaters' => $auditBundle['groupedSkaters'],
            'anomalySummary' => $auditBundle['anomalySummary'],
            'eventClasses'   => $auditBundle['eventClasses'],
            'totalTagihan'   => $totalTagihan,
            'distancesByCat' => $regCtx['distancesByCat'] ?? [],
        ]);
    }

    /**
     * Pintasan Export CSV pendaftaran lomba individu klub dari sisi Admin (/roll/admin/entries/detail).
     */
    public function export_reg_csv() {
        $db = Database::getInstance()->getConnection();
        $eventId = (int)($_GET['event_id'] ?? 0);
        $targetClubId = (int)($_GET['id'] ?? 0);
        if ($eventId <= 0 || $targetClubId <= 0) {
            die("Parameter URL tidak lengkap.");
        }

        $ctx = \App\Roll\Controllers\User\RollRegistrationController::loadClubEventContext($db, $eventId, $targetClubId, false, true);
        if (empty($ctx['event'])) {
            die("Event tidak ditemukan.");
        }

        \App\Roll\Controllers\User\RollRegistrationController::streamEventCsv($ctx);
    }

    /**
     * Pintasan Preview & Validasi Upload CSV pendaftaran lomba individu klub dari sisi Admin.
     */
    public function preview_reg_csv() {
        header('Content-Type: application/json');
        $eventId = (int)($_GET['event_id'] ?? $_POST['event_id'] ?? 0);
        $targetClubId = (int)($_GET['id'] ?? $_POST['club_id'] ?? 0);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $eventId <= 0 || $targetClubId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Permintaan tidak valid.']);
            exit;
        }

        $db = Database::getInstance()->getConnection();
        $ctx = \App\Roll\Controllers\User\RollRegistrationController::loadClubEventContext($db, $eventId, $targetClubId, false, true);
        if (empty($ctx['event'])) {
            echo json_encode(['success' => false, 'message' => 'Event tidak ditemukan.']);
            exit;
        }
        if (empty($_FILES['csv_file']['tmp_name']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['success' => false, 'message' => 'Gagal mengunggah file CSV.']);
            exit;
        }

        $content = file_get_contents($_FILES['csv_file']['tmp_name']);
        if ($content === false) {
            echo json_encode(['success' => false, 'message' => 'File CSV tidak dapat dibaca.']);
            exit;
        }

        $sessKey = 'roll_admin_reg_import_preview_' . $targetClubId . '_' . $eventId;
        echo json_encode(\App\Roll\Controllers\User\RollRegistrationController::buildPreviewPayload($db, $eventId, $ctx, $content, $sessKey));
        exit;
    }

    /**
     * Pintasan Konfirmasi Simpan Import CSV pendaftaran lomba individu klub dari sisi Admin.
     */
    public function confirm_reg_csv() {
        $eventId = (int)($_GET['event_id'] ?? $_POST['event_id'] ?? 0);
        $targetClubId = (int)($_GET['id'] ?? $_POST['club_id'] ?? 0);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $eventId <= 0 || $targetClubId <= 0) {
            header("Location: " . getenv('APP_URL') . "/roll/admin/entries");
            exit;
        }

        $db = Database::getInstance()->getConnection();
        $ctx = \App\Roll\Controllers\User\RollRegistrationController::loadClubEventContext($db, $eventId, $targetClubId, false, true);
        if (empty($ctx['event'])) {
            $_SESSION['flash_message'] = "Event tidak ditemukan.";
            $_SESSION['flash_type'] = "error";
            header("Location: " . getenv('APP_URL') . "/roll/admin/entries/detail?id=$targetClubId&event_id=$eventId");
            exit;
        }

        $sessKey = 'roll_admin_reg_import_preview_' . $targetClubId . '_' . $eventId;
        $res = \App\Roll\Controllers\User\RollRegistrationController::executeCsvImport(
            $db,
            $eventId,
            $ctx,
            $sessKey,
            (string)($_POST['import_token'] ?? ''),
            true
        );
        $_SESSION['flash_message'] = $res['message'];
        $_SESSION['flash_type'] = $res['ok'] ? 'success' : 'error';

        header("Location: " . getenv('APP_URL') . "/roll/admin/entries/detail?id=$targetClubId&event_id=$eventId");
        exit;
    }

    private static function invoiceTokenSecret(): string {
        return getenv('APP_KEY')
            ?: ((string)getenv('DB_NAME') . '|' . (string)getenv('DB_USER') . '|' . (string)getenv('DB_PASS') . '|setsystem-roll-invoice-v1');
    }

    /**
     * Buat token HMAC-SHA256 unik untuk akses publik baca-saja invoice klub tertentu tanpa login.
     */
    public static function makePublicInvoiceToken(int $clubId, int $eventId): string {
        return substr(hash_hmac('sha256', "roll_inv|{$clubId}|{$eventId}", self::invoiceTokenSecret()), 0, 24);
    }

    /**
     * Validasi token tautan invoice publik.
     */
    public static function verifyPublicInvoiceToken(int $clubId, int $eventId, string $token): bool {
        if ($clubId <= 0 || $eventId <= 0 || $token === '') {
            return false;
        }
        return hash_equals(self::makePublicInvoiceToken($clubId, $eventId), $token);
    }

    /**
     * Kelompokkan entri relay/tim berdasarkan (race_class_id + nama tim) & pecah otomatis bila tim kembar tergabung melebihi kuota.
     */
    public static function collectRelayTeamGroups(array $allEntries, ?array $quotas = null): array {
        $rawGroups = \App\Helpers\RollTeamHelper::groupEntriesByTeam($allEntries, $quotas);
        $teams = [];
        foreach ($rawGroups as $grp) {
            $first = $grp['members'][0];
            $teamName = !empty($first['team_name'])
                ? trim((string)$grp['display_name'])
                : ('Tim ' . ($first['club_name'] ?? 'Klub') . ' - ' . ($first['group_name'] ?? ''));
            $rawCName = trim((string)($first['class_name'] ?? ''));
            $raceName = ($rawCName !== '' ? strtoupper($rawCName) . ' - ' : '')
                . ($first['distance_name'] ?? '') . ' - ' . ($first['group_name'] ?? '');
            $classGender = trim((string)($first['class_gender'] ?? ''));
            if ($classGender !== '' && stripos($raceName, $classGender) === false) {
                $raceName .= ' (' . strtoupper($classGender) . ')';
            }

            $members = [];
            foreach ($grp['members'] as $ent) {
                $members[] = [
                    'team_name'   => $teamName,
                    'skater_name' => $ent['skater_name'] ?? '-',
                    'gender'      => ($ent['gender'] ?? 'M') == 'M' ? 'Putra' : 'Putri',
                    'team_role'   => $ent['team_role'] ?? '',
                    'club_name'   => $ent['club_name'] ?? 'Klub Pendaftar',
                    'race_name'   => $raceName,
                ];
            }

            usort($members, static function ($a, $b) {
                $rA = (($a['team_role'] ?? '') === 'cadangan') ? 1 : 0;
                $rB = (($b['team_role'] ?? '') === 'cadangan') ? 1 : 0;
                if ($rA !== $rB) return $rA <=> $rB;
                return strcasecmp((string)$a['skater_name'], (string)$b['skater_name']);
            });

            $teams[] = [
                'team_name' => $teamName,
                'race_name' => $raceName,
                'members'   => $members,
            ];
        }

        usort($teams, static function ($a, $b) {
            $cRace = strcasecmp((string)$a['race_name'], (string)$b['race_name']);
            if ($cRace !== 0) return $cRace;
            return strcasecmp((string)$a['team_name'], (string)$b['team_name']);
        });

        return $teams;
    }

    /**
     * Bangun data invoice / tanda terima klub untuk dipakai bersama oleh Admin maupun User Checkout.
     */
    public static function buildClubInvoicePrintData($db, int $eventId, int $targetClubId): ?array {
        if ($eventId <= 0 || $targetClubId <= 0) {
            return null;
        }

        $stmtEvt = $db->prepare("SELECT * FROM roll_events WHERE id = ? LIMIT 1");
        $stmtEvt->execute([$eventId]);
        $eventData = $stmtEvt->fetch(PDO::FETCH_ASSOC);
        if (!$eventData) {
            return null;
        }

        $stmtClub = $db->prepare("SELECT club_name FROM roll_clubs WHERE id = ?");
        $stmtClub->execute([$targetClubId]);
        $clubData = $stmtClub->fetch(PDO::FETCH_ASSOC);
        $clubName = $clubData['club_name'] ?? 'Klub ID: ' . $targetClubId;

        $stmtPay = $db->prepare("SELECT * FROM roll_payments WHERE event_id = ? AND club_id = ? LIMIT 1");
        $stmtPay->execute([$eventId, $targetClubId]);
        $payData = $stmtPay->fetch(PDO::FETCH_ASSOC);

        $sqlEntries = "SELECT e.id as entry_id, s.id as skater_id, s.skater_name, s.gender, s.birth_date, s.is_pon_veteran, a.group_name, d.distance_name, ed.category_name, ed.distance, ed.gender as class_gender, e.race_class_id, sc.class_name, e.is_manual, e.team_name, e.team_role, e.team_group_id, e.created_at, c.club_name
                       FROM roll_entries e
                       JOIN roll_skaters s ON e.skater_id = s.id
                       LEFT JOIN roll_clubs c ON COALESCE(NULLIF(s.club_id, 0), e.club_id) = c.id
                       LEFT JOIN roll_event_details ed ON e.race_class_id = ed.id
                       LEFT JOIN roll_ref_distances d ON ed.distance_id = d.id
                       LEFT JOIN roll_ref_age_groups a ON ed.age_group_id = a.id
                       LEFT JOIN roll_ref_skate_classes sc ON ed.skate_class_id = sc.id
                       WHERE e.event_id = ? AND s.club_id = ? AND (e.manual_invoice_code IS NULL OR e.manual_invoice_code NOT LIKE 'MAN-TOK-%')
                       ORDER BY e.id ASC, s.skater_name ASC";
        $stmtE = $db->prepare($sqlEntries);
        $stmtE->execute([$eventId, $targetClubId]);
        $allEntries = $stmtE->fetchAll(PDO::FETCH_ASSOC);

        $financeCalc = \App\Helpers\RollFinanceHelper::calculateTotalTagihan($allEntries, $eventData);
        $totalTagihan = $financeCalc['total_amount'];
        $skaterFees = $financeCalc['skater_fees'];

        $groupedSkaters = [];
        foreach ($allEntries as $ent) {
            $sId = $ent['skater_id'];
            if (!isset($groupedSkaters[$sId])) {
                $groupedSkaters[$sId] = [
                    'info' => [
                        'nama' => $ent['skater_name'],
                        'gender' => $ent['gender'] == 'M' ? 'Putra' : 'Putri',
                        'is_pon_veteran' => $ent['is_pon_veteran'] ?? 0
                    ],
                    'items' => [],
                    'subtotal' => $skaterFees[$sId] ?? 0
                ];
            }

            $rawCName = $ent['class_name'] ?? '';
            $groupedSkaters[$sId]['items'][] = [
                'distance' => $ent['distance'],
                'stroke' => $ent['category_name'] ?: $ent['distance_name'],
                'age_group' => $ent['group_name'],
                'class_name' => $rawCName,
                'is_manual' => $ent['is_manual']
            ];
        }
        $teams = self::collectRelayTeamGroups($allEntries, \App\Helpers\RollTeamHelper::extractQuotas($eventData));

        return [
            'teams'          => $teams,
            'event'          => $eventData,
            'clubName'       => $clubName,
            'payData'        => $payData,
            'groupedSkaters' => $groupedSkaters,
            'totalTagihan'   => $totalTagihan,
        ];
    }

    public function print_invoice() {
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            die("Unauthorized");
        }

        $db = Database::getInstance()->getConnection();
        $eventId = (int)($_GET['event_id'] ?? 0);
        $targetClubId = (int)($_GET['id'] ?? 0);

        if ($eventId == 0 || $targetClubId == 0) {
            die("Parameter URL tidak lengkap.");
        }

        $invoiceData = self::buildClubInvoicePrintData($db, $eventId, $targetClubId);
        if (!$invoiceData) {
            die("Event tidak ditemukan");
        }

        return $this->view('roll/admin/entries/print_invoice', $invoiceData);
    }

    public function get_athletes_by_club() {
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            echo json_encode([]);
            exit;
        }

        $db = Database::getInstance()->getConnection();
        $club_id = (int)($_GET['club_id'] ?? 0);
        
        $stmt = $db->prepare("SELECT id, skater_name, gender, birth_date, is_pon_veteran FROM roll_skaters WHERE club_id = ? ORDER BY skater_name ASC");
        $stmt->execute([$club_id]);
        $athletes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        header('Content-Type: application/json');
        echo json_encode($athletes);
        exit;
    }

    public function manual_add() {
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            header("Location: " . getenv('APP_URL') . "/roll/login");
            exit;
        }

        $db = Database::getInstance()->getConnection();
        $targetEventId = $_SESSION['roll_admin_active_event_id'] ?? 0;
        try { $db->exec("ALTER TABLE roll_events ADD COLUMN is_token_open TINYINT(1) DEFAULT 0"); } catch (\Exception $e) {}

        if ($targetEventId == 0) {
            $_SESSION['flash_message'] = "Pilih Event terlebih dahulu!";
            $_SESSION['flash_type'] = "warning";
            header("Location: " . getenv('APP_URL') . "/roll/admin/dashboard");
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $entry_type     = $_POST['entry_type'] ?? 'individu';
            $skater_ids     = isset($_POST['skater_id']) ? (is_array($_POST['skater_id']) ? $_POST['skater_id'] : [$_POST['skater_id']]) : [];
            $race_class_ids = isset($_POST['race_class_id']) ? (is_array($_POST['race_class_id']) ? $_POST['race_class_id'] : [$_POST['race_class_id']]) : [];
            $team_name      = isset($_POST['team_name']) ? trim($_POST['team_name']) : null;
            $entry_type = $_POST['entry_type'] ?? 'individu';
            $targetEventId = $_POST['event_id'] ?? null;
            $club_id = $_POST['club_id'] ?? null;
            $race_class_ids = $_POST['race_class_id'] ?? [];
            
            if (!$targetEventId || empty($race_class_ids)) {
                $_SESSION['flash_message'] = "Event atau Kelas Lomba belum dipilih.";
                $_SESSION['flash_type'] = "error";
                header("Location: " . getenv('APP_URL') . "/roll/admin/entries/manual_add?form=" . urlencode($entry_type));
                exit;
            }

            $successCount = 0;
            $failMessages = [];
            
            // Generate manual invoice code
            $invoice_code = 'MAN-' . time() . '-' . rand(100, 999);
            $invoice_code_eks = 'MAN-' . time() . '-EKS-' . rand(10, 99);
            $manualEntriesInserted = [];
            $eksebisiEntriesInserted = [];

            \App\Helpers\RollTeamHelper::ensureColumns($db);
            $teamGroupIdManual = null;
            $manualTeamQuota = null;
            $bypassTeamPayment = ($entry_type === 'team' && !empty($_POST['bypass_payment']));
            if ($entry_type === 'team') {
                $team_name = trim($_POST['team_name'] ?? '');
                $rawTeamSkaters = array_values(array_filter(array_map('intval', $_POST['skater_id'] ?? [])));
                $skater_ids = array_values(array_unique($rawTeamSkaters));

                if (count($skater_ids) !== count($rawTeamSkaters)) {
                    $_SESSION['flash_message'] = "Atlet yang sama tidak boleh dipilih lebih dari satu kali dalam satu tim.";
                    $_SESSION['flash_type'] = "error";
                    header("Location: " . getenv('APP_URL') . "/roll/admin/entries/manual_add?form=team");
                    exit;
                }

                if (count($skater_ids) < 2) {
                    $_SESSION['flash_message'] = "Tim minimal 2 orang.";
                    $_SESSION['flash_type'] = "error";
                    header("Location: " . getenv('APP_URL') . "/roll/admin/entries/manual_add?form=team");
                    exit;
                }

                // first skater determines the club if not specified or for redirection
                $firstSkaterId = reset($skater_ids);

                // Get club of first skater
                $stmtFs = $db->prepare("SELECT club_id FROM roll_skaters WHERE id = ?");
                $stmtFs->execute([$firstSkaterId]);
                $firstSkaterClubId = $stmtFs->fetchColumn();

                if (!$team_name) {
                    $team_name = "Team " . rand(1000, 9999);
                }
                $teamGroupIdManual = \App\Helpers\RollTeamHelper::generateTeamGroupId();
                $manualRaceClassId = (int)($race_class_ids[0] ?? 0);
                $stmtDistManual = $db->prepare("SELECT d.distance_name FROM roll_event_details c LEFT JOIN roll_ref_distances d ON c.distance_id = d.id WHERE c.id = ?");
                $stmtDistManual->execute([$manualRaceClassId]);
                $manualDistName = (string)($stmtDistManual->fetchColumn() ?: '');
                $manualQuotas = \App\Helpers\RollTeamHelper::getEventQuotas($db, (int)$targetEventId);
                $manualTeamQuota = \App\Helpers\RollTeamHelper::getQuotaForDistance($manualDistName, $manualQuotas);

                // Validasi gender & kelompok umur anggota tim sesuai status allow_team_ku_mix event
                $allowTeamKuMix = \App\Helpers\RollTeamHelper::isTeamKuMixAllowed($db, (int)$targetEventId);
                $stmtEvDateManual = $db->prepare("SELECT event_date_start FROM roll_events WHERE id = ? LIMIT 1");
                $stmtEvDateManual->execute([(int)$targetEventId]);
                $evDateManual = $stmtEvDateManual->fetchColumn() ?: null;

                $teamEligErrors = [];
                $stmtTeamChk = $db->prepare("SELECT skater_name, gender, birth_date, is_pon_veteran FROM roll_skaters WHERE id = ?");
                foreach ($skater_ids as $chkSid) {
                    $stmtTeamChk->execute([(int)$chkSid]);
                    $chkSkater = $stmtTeamChk->fetch(PDO::FETCH_ASSOC);
                    if (!$chkSkater) {
                        $teamEligErrors[] = "Atlet ID {$chkSid} tidak ditemukan.";
                        continue;
                    }
                    foreach ((array)$race_class_ids as $chkCid) {
                        $eligErr = \App\Helpers\DateHelper::validateSkaterEligibilityForClass($db, $chkSkater, (int)$chkCid, $evDateManual, $allowTeamKuMix);
                        if ($eligErr !== null) {
                            $teamEligErrors[] = $eligErr;
                        }
                    }
                }
                if (!empty($teamEligErrors)) {
                    $_SESSION['flash_message'] = "Gagal mendaftarkan tim: " . implode(" ", array_unique($teamEligErrors));
                    $_SESSION['flash_type'] = "error";
                    header("Location: " . getenv('APP_URL') . "/roll/admin/entries/manual_add?form=team");
                    exit;
                }
            } else {
                // individu
                $skater_id = $_POST['skater_id'] ?? null;
                if (is_array($skater_id)) $skater_id = reset($skater_id);
                $skater_ids = [(int)$skater_id];
                $firstSkaterClubId = $club_id;
            }

            foreach ($skater_ids as $skaterIdx => $skater_id) {
                if ($skater_id === 0) continue;
                
                // Cari data skater
                $stmtOwn = $db->prepare("SELECT skater_name, gender, birth_date, club_id FROM roll_skaters WHERE id = ?");
                $stmtOwn->execute([$skater_id]);
                $skater = $stmtOwn->fetch(PDO::FETCH_ASSOC);
                
                if (!$skater) continue;
                
                $skater_name = $skater['skater_name'];

                if ($entry_type === 'individu') {
                    // --- LOGIKA SINKRONISASI INDIVIDU ---
                    // 1. Ambil entri individu lama
                    $stmtOld = $db->prepare("
                        SELECT e.race_class_id 
                        FROM roll_entries e 
                        JOIN roll_event_details ed ON e.race_class_id = ed.id 
                        JOIN roll_ref_distances d ON ed.distance_id = d.id 
                        WHERE e.skater_id = ? AND e.event_id = ? 
                        AND LOWER(d.distance_name) NOT LIKE '%relay%' 
                        AND LOWER(d.distance_name) NOT LIKE '%team%' 
                        AND LOWER(d.distance_name) NOT LIKE '%pair%'
                    ");
                    $stmtOld->execute([$skater_id, $targetEventId]);
                    $oldClasses = $stmtOld->fetchAll(PDO::FETCH_COLUMN);

                    $toDelete = array_diff($oldClasses, $race_class_ids);
                    $toInsert = array_diff($race_class_ids, $oldClasses);

                    // 2. Hapus yang di-uncheck
                    if (!empty($toDelete)) {
                        $inQuery = implode(',', array_fill(0, count($toDelete), '?'));
                        $stmtDel = $db->prepare("DELETE FROM roll_entries WHERE skater_id = ? AND event_id = ? AND race_class_id IN ($inQuery)");
                        $delParams = array_merge([$skater_id, $targetEventId], $toDelete);
                        $stmtDel->execute($delParams);
                    }
                    
                    $classesToProcess = $toInsert;
                } else {
                    // --- LOGIKA TIM ---
                    // Tim selalu insert baru, duplicate ditangani saat insert loop
                    $classesToProcess = $race_class_ids;
                }

                foreach ($classesToProcess as $race_class_id) {
                    $race_class_id = (int)$race_class_id;

                    $stmtDist = $db->prepare("SELECT d.id FROM roll_event_details c JOIN roll_ref_distances d ON c.distance_id = d.id WHERE c.id = ?");
                    $stmtDist->execute([$race_class_id]);
                    $distance_id = $stmtDist->fetchColumn() ?: null;

                    // Cek duplikasi
                    $stmtDup = $db->prepare("SELECT id FROM roll_entries WHERE skater_id = ? AND race_class_id = ? AND event_id = ?");
                    $stmtDup->execute([$skater_id, $race_class_id, $targetEventId]);
                    if ($stmtDup->fetch()) {
                        $failMessages[] = "$skater_name sudah terdaftar di nomor lomba ini.";
                        continue;
                    }

                    $stmtCat = $db->prepare("SELECT category_name FROM roll_event_details WHERE id = ?");
                    $stmtCat->execute([$race_class_id]);
                    $isEksebisi = $stmtCat->fetchColumn() === 'EKSEBISI';

                    $invCode = $isEksebisi ? $invoice_code_eks : ($entry_type === 'team' && !$bypassTeamPayment ? $invoice_code : null);

                    if ($entry_type === 'team') {
                        $manualTeamRole = $manualTeamQuota ? ($skaterIdx < $manualTeamQuota['inti'] ? 'inti' : 'cadangan') : null;
                        $stmtInsert = $db->prepare("INSERT INTO roll_entries (event_id, skater_id, race_class_id, distance_id, team_name, team_role, team_group_id, club_id, is_manual, manual_invoice_code) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?)");
                        $res = $stmtInsert->execute([$targetEventId, $skater_id, $race_class_id, $distance_id, $team_name, $manualTeamRole, $teamGroupIdManual, $firstSkaterClubId, $invCode]);
                    } else {
                        // Individu: is_manual = 1
                        $stmtInsert = $db->prepare("INSERT INTO roll_entries (event_id, skater_id, race_class_id, distance_id, club_id, is_manual, manual_invoice_code) VALUES (?, ?, ?, ?, ?, 1, ?)");
                        $res = $stmtInsert->execute([$targetEventId, $skater_id, $race_class_id, $distance_id, $club_id, $invCode]);
                    }

                    if ($res) {
                        if ($isEksebisi) {
                            $eksebisiEntriesInserted[] = $db->lastInsertId();
                        } else if ($entry_type === 'team' && !$bypassTeamPayment) {
                            $manualEntriesInserted[] = $db->lastInsertId();
                        }
                        $successCount++;
                    }
                }
            }

            if (!empty($eksebisiEntriesInserted)) {
                $inQueryEks = implode(',', array_fill(0, count($eksebisiEntriesInserted), '?'));
                $sqlE = "SELECT DISTINCT skater_id FROM roll_entries WHERE id IN ($inQueryEks)";
                $stmtE = $db->prepare($sqlE);
                $stmtE->execute($eksebisiEntriesInserted);
                $uniqueSkatersEks = $stmtE->rowCount();

                $stmtFeeEks = $db->prepare("SELECT fee_eksebisi FROM roll_events WHERE id = ?");
                $stmtFeeEks->execute([$targetEventId]);
                $feeEks = (float)$stmtFeeEks->fetchColumn() ?: 150000;
                
                $totalEks = $uniqueSkatersEks * $feeEks;
                
                $stmtPM = $db->prepare("INSERT INTO roll_manual_payments (event_id, invoice_code, total_amount, status) VALUES (?, ?, ?, 'Unpaid')");
                $stmtPM->execute([$targetEventId, $invoice_code_eks, $totalEks]);
                
                $failMessages[] = "Invoice Eksebisi ($invoice_code_eks) diterbitkan terpisah sejumlah " . number_format($totalEks) . ".";
            }

            if ($entry_type === 'team' && $successCount > 0 && !empty($manualEntriesInserted)) {
                // Hitung tagihan khusus entri Tim yang baru masuk
                $inQuery = implode(',', array_fill(0, count($manualEntriesInserted), '?'));
                $sqlM = "SELECT e.skater_id, sc.class_name, d.distance_name, e.team_name, e.race_class_id 
                         FROM roll_entries e
                         JOIN roll_event_details ed ON e.race_class_id = ed.id
                         LEFT JOIN roll_ref_skate_classes sc ON ed.skate_class_id = sc.id
                         LEFT JOIN roll_ref_distances d ON ed.distance_id = d.id
                         WHERE e.id IN ($inQuery)";
                $stmtM = $db->prepare($sqlM);
                $stmtM->execute($manualEntriesInserted);
                $mRows = $stmtM->fetchAll(PDO::FETCH_ASSOC);

                $eventFees = \App\Helpers\RollFinanceHelper::getEventFees($db, $targetEventId);
                
                $financeCalc = \App\Helpers\RollFinanceHelper::calculateTotalTagihan($mRows, $eventFees);
                $totalAmount = $financeCalc['total_amount'];

                // Insert ke tagihan terisolasi (roll_manual_payments)
                $stmtPM = $db->prepare("INSERT INTO roll_manual_payments (event_id, invoice_code, total_amount, status) VALUES (?, ?, ?, 'Unpaid')");
                $stmtPM->execute([$targetEventId, $invoice_code, $totalAmount]);

                $msg = "Berhasil mendaftarkan $successCount entri Tim manual. Invoice $invoice_code telah diterbitkan.";
                if (!empty($failMessages)) {
                    $msg .= " Peringatan: " . implode(" ", array_unique($failMessages));
                }
                $_SESSION['flash_message'] = $msg;
                $_SESSION['flash_type'] = "success";
            } else if ($entry_type === 'team' && $successCount > 0) {
                $msg = "Berhasil mendaftarkan $successCount entri Tim manual (Admin Bypass — langsung masuk Seeding & Race Book saat Generate).";
                if (!empty($failMessages)) {
                    $msg .= " Peringatan: " . implode(" ", array_unique($failMessages));
                }
                $_SESSION['flash_message'] = $msg;
                $_SESSION['flash_type'] = "success";
            } else if ($successCount > 0 || !empty($toDelete)) {
                // Jika individu, atau jika hanya menghapus entri individu
                $msg = "Berhasil mensinkronkan data pendaftaran individu dengan klub.";
                if (!empty($failMessages)) {
                    $msg .= " Peringatan: " . implode(" ", array_unique($failMessages));
                }
                $_SESSION['flash_message'] = $msg;
                $_SESSION['flash_type'] = "success";
                header("Location: " . getenv('APP_URL') . "/roll/admin/entries/manual_add?form=" . urlencode($entry_type));
                exit;
            } else if ($successCount > 0) {
                 $_SESSION['flash_message'] = "Berhasil memodifikasi entri.";
                 $_SESSION['flash_type'] = "success";
            } else {
                $_SESSION['flash_message'] = "Tidak ada penambahan/perubahan pendaftaran baru. " . (!empty($failMessages) ? implode(" ", array_unique($failMessages)) : "");
                $_SESSION['flash_type'] = "error";
            }

            // Redirect ke halaman manual add
            header("Location: " . getenv('APP_URL') . "/roll/admin/entries/manual_add?form=" . urlencode($entry_type));
            exit;
        }

        // --- GET Method: Tampilkan Form ---
        \App\Helpers\RollTeamHelper::ensureColumns($db);
        $stmtEvent = $db->prepare("SELECT * FROM roll_events WHERE id = ?");
        $stmtEvent->execute([$targetEventId]);
        $event = $stmtEvent->fetch(PDO::FETCH_ASSOC);

        // Get Active Clubs (kecualikan klub yang akun user-nya sudah dihapus atau suspended)
        $clubs = \App\Helpers\RollTeamHelper::getActiveClubs($db);

        // Get Participating Clubs
        $stmtPartClubs = $db->prepare("
            SELECT DISTINCT c.id, c.club_name 
            FROM roll_clubs c
            JOIN roll_entries e ON c.id = e.club_id
            WHERE e.event_id = ?
            ORDER BY c.club_name ASC
        ");
        $stmtPartClubs->execute([$targetEventId]);
        $participatingClubs = $stmtPartClubs->fetchAll(PDO::FETCH_ASSOC);

        // Get Active Classes for this event
        $classes = [];
        if ($event) {
            $stmtClasses = $db->prepare("
                SELECT c.*, a.group_name, a.min_year, a.max_year, d.distance_name, skc.class_name, skc.id as class_cat_id
                FROM roll_event_details c
                JOIN roll_ref_age_groups a ON c.age_group_id = a.id
                JOIN roll_ref_distances d ON c.distance_id = d.id
                JOIN roll_ref_skate_classes skc ON c.skate_class_id = skc.id
                WHERE c.event_id = ?
                ORDER BY a.min_year ASC, c.category_name ASC, d.id ASC
            ");
            $stmtClasses->execute([$event['id']]);
            $classes = $stmtClasses->fetchAll(PDO::FETCH_ASSOC);
        }
        $tokens = [];
        $tokenError = null;
        try {
            $stmtTokens = $db->prepare("
                SELECT t.*, c.club_name, 
                       (SELECT u.phone FROM roll_users u WHERE u.club_id = c.id LIMIT 1) as club_phone,
                       (SELECT COUNT(*) FROM roll_entries e WHERE e.manual_invoice_code = t.manual_invoice_code) as entry_count
                FROM roll_event_tokens t
                JOIN roll_clubs c ON t.club_id = c.id
                WHERE t.event_id = ?
                ORDER BY t.created_at DESC
            ");
            $stmtTokens->execute([$targetEventId]);
            $tokens = $stmtTokens->fetchAll(PDO::FETCH_ASSOC);
        } catch (\PDOException $e) {
            $tokenError = $e->getMessage();
        }

        // Peta atlet yang sudah terdaftar di tiap kelas Tim / Relay event ini agar tidak dipilih ulang
        $teamRegisteredByClass = [];
        if ($targetEventId) {
            $stmtTeamReg = $db->prepare("
                SELECT e.race_class_id, e.skater_id
                FROM roll_entries e
                JOIN roll_event_details ed ON e.race_class_id = ed.id
                JOIN roll_ref_distances d ON ed.distance_id = d.id
                WHERE e.event_id = ?
                  AND (LOWER(d.distance_name) LIKE '%relay%' OR LOWER(d.distance_name) LIKE '%team%' OR LOWER(d.distance_name) LIKE '%pair%')
            ");
            $stmtTeamReg->execute([$targetEventId]);
            foreach ($stmtTeamReg->fetchAll(PDO::FETCH_ASSOC) as $tr) {
                $cid = (string)$tr['race_class_id'];
                $teamRegisteredByClass[$cid][] = (int)$tr['skater_id'];
            }
        }

        // Daftar entri yang ditambahkan langsung oleh Admin (is_manual = 1 & bukan invoice token user)
        $teamQuotas = \App\Helpers\RollTeamHelper::extractQuotas($event ?: []);
        $manualEntriesSummary = ['all_teams' => [], 'mix_teams' => [], 'pure_teams' => [], 'individu' => []];
        if ($targetEventId) {
            $manualRows = [];
            try {
                $stmtManualList = $db->prepare("
                    SELECT e.id as entry_id, e.event_id, e.race_class_id, e.skater_id, e.team_name, e.team_role, e.team_group_id,
                           e.manual_invoice_code, e.created_at,
                           COALESCE(NULLIF(s.club_id, 0), e.club_id) as club_id,
                           s.skater_name, s.gender, c.club_name,
                           ed.race_number, ed.category_name, ed.gender as class_gender,
                           d.distance_name, a.group_name, sc.class_name,
                           mp.id as payment_id, mp.status as payment_status
                    FROM roll_entries e
                    JOIN roll_skaters s ON e.skater_id = s.id
                    LEFT JOIN roll_clubs c ON COALESCE(NULLIF(s.club_id, 0), e.club_id) = c.id
                    LEFT JOIN roll_event_details ed ON e.race_class_id = ed.id
                    LEFT JOIN roll_ref_distances d ON ed.distance_id = d.id
                    LEFT JOIN roll_ref_age_groups a ON ed.age_group_id = a.id
                    LEFT JOIN roll_ref_skate_classes sc ON ed.skate_class_id = sc.id
                    LEFT JOIN roll_manual_payments mp ON mp.event_id = e.event_id AND mp.invoice_code COLLATE utf8mb4_unicode_ci = e.manual_invoice_code COLLATE utf8mb4_unicode_ci
                    WHERE e.event_id = ?
                      AND e.is_manual = 1
                      AND (e.manual_invoice_code IS NULL OR e.manual_invoice_code = '' OR e.manual_invoice_code NOT LIKE 'MAN-TOK-%')
                    ORDER BY e.id DESC
                ");
                $stmtManualList->execute([$targetEventId]);
                $manualRows = $stmtManualList->fetchAll(PDO::FETCH_ASSOC);
            } catch (\Throwable $e) {
                try {
                    $stmtManualList = $db->prepare("
                        SELECT e.id as entry_id, e.event_id, e.race_class_id, e.skater_id, e.team_name, e.team_role, e.team_group_id,
                               e.manual_invoice_code, e.created_at,
                               COALESCE(NULLIF(s.club_id, 0), e.club_id) as club_id,
                               s.skater_name, s.gender, c.club_name,
                               ed.race_number, ed.category_name, ed.gender as class_gender,
                               d.distance_name, a.group_name, sc.class_name,
                               0 as payment_id, '' as payment_status
                        FROM roll_entries e
                        JOIN roll_skaters s ON e.skater_id = s.id
                        LEFT JOIN roll_clubs c ON COALESCE(NULLIF(s.club_id, 0), e.club_id) = c.id
                        LEFT JOIN roll_event_details ed ON e.race_class_id = ed.id
                        LEFT JOIN roll_ref_distances d ON ed.distance_id = d.id
                        LEFT JOIN roll_ref_age_groups a ON ed.age_group_id = a.id
                        LEFT JOIN roll_ref_skate_classes sc ON ed.skate_class_id = sc.id
                        WHERE e.event_id = ?
                          AND e.is_manual = 1
                          AND (e.manual_invoice_code IS NULL OR e.manual_invoice_code = '' OR e.manual_invoice_code NOT LIKE 'MAN-TOK-%')
                        ORDER BY e.id DESC
                    ");
                    $stmtManualList->execute([$targetEventId]);
                    $manualRows = $stmtManualList->fetchAll(PDO::FETCH_ASSOC);
                } catch (\Throwable $e2) {
                    $manualRows = [];
                }
            }
            $manualEntriesSummary = \App\Helpers\RollTeamHelper::summarizeManualEntries($manualRows, $teamQuotas);
        }

        return $this->view('roll/admin/entries/create', [
            'event'   => $event,
            'clubs'   => $clubs,
            'participatingClubs' => $participatingClubs,
            'classes' => $classes,
            'targetEventId' => $targetEventId,
            'tokens'  => $tokens,
            'tokenError' => $tokenError,
            'teamQuotas' => $teamQuotas,
            'teamRegisteredByClass' => $teamRegisteredByClass,
            'manualEntriesSummary' => $manualEntriesSummary,
        ]);
    }

    public function get_athlete_entries() {
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            echo json_encode([]);
            exit;
        }

        $db = Database::getInstance()->getConnection();
        $skater_id = (int)($_GET['skater_id'] ?? 0);
        $event_id = (int)($_GET['event_id'] ?? 0);

        if ($skater_id == 0 || $event_id == 0) {
            echo json_encode(['race_class_ids' => [], 'locked_cat_id' => null]);
            exit;
        }

        // Ambil semua entri atlet di event ini
        $stmt = $db->prepare("
            SELECT e.race_class_id, ed.skate_class_id, d.distance_name, skc.id as class_cat_id
            FROM roll_entries e
            JOIN roll_event_details ed ON e.race_class_id = ed.id
            JOIN roll_ref_distances d ON ed.distance_id = d.id
            JOIN roll_ref_skate_classes skc ON ed.skate_class_id = skc.id
            WHERE e.skater_id = ? AND e.event_id = ?
        ");
        $stmt->execute([$skater_id, $event_id]);
        $entries = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $race_class_ids = [];
        $locked_cat_id = null;

        foreach ($entries as $ent) {
            $dName = strtolower($ent['distance_name']);
            // Abaikan team/relay dari locked category logic (atau sertakan saja jika kita asumsikan semua kelas mengunci kategori)
            // Sebaiknya tim tidak diubah lewat form individu, jadi kita hanya load kelas individu
            if (strpos($dName, 'relay') !== false || strpos($dName, 'team') !== false || strpos($dName, 'pair') !== false) {
                continue;
            }
            $race_class_ids[] = $ent['race_class_id'];
            if (!$locked_cat_id) {
                $locked_cat_id = $ent['class_cat_id']; // Kunci kategori dari entri pertama
            }
        }

        header('Content-Type: application/json');
        echo json_encode([
            'race_class_ids' => $race_class_ids,
            'locked_cat_id' => $locked_cat_id
        ]);
        exit;
    }
    private function getManualPaymentOrDraft($db, int $eventId, string $invoiceCode): ?array {
        $stmtPay = $db->prepare("SELECT * FROM roll_manual_payments WHERE event_id = ? AND invoice_code = ? LIMIT 1");
        $stmtPay->execute([$eventId, $invoiceCode]);
        $payData = $stmtPay->fetch(PDO::FETCH_ASSOC);
        if ($payData) {
            return $payData;
        }

        // Draf token: belum submit bukti bayar (belum ada di roll_manual_payments), tetapi sudah ada entri di roll_entries
        $stmtDraft = $db->prepare("
            SELECT COALESCE(t.club_id, MAX(e.club_id), MAX(s.club_id)) as club_id, MAX(e.created_at) as created_at, COUNT(e.id) as cnt
            FROM roll_entries e
            JOIN roll_skaters s ON e.skater_id = s.id
            LEFT JOIN roll_event_tokens t ON t.manual_invoice_code COLLATE utf8mb4_unicode_ci = e.manual_invoice_code COLLATE utf8mb4_unicode_ci
            WHERE e.event_id = ? AND e.manual_invoice_code = ?
            GROUP BY t.club_id
        ");
        $stmtDraft->execute([$eventId, $invoiceCode]);
        $draft = $stmtDraft->fetch(PDO::FETCH_ASSOC);
        if ($draft && (int)$draft['cnt'] > 0) {
            return [
                'id' => 0,
                'club_id' => (int)($draft['club_id'] ?? 0),
                'event_id' => $eventId,
                'invoice_code' => $invoiceCode,
                'total_amount' => 0,
                'payment_proof' => null,
                'status' => 'Unpaid',
                'created_at' => $draft['created_at'] ?? null,
            ];
        }
        return null;
    }

    private function applyManualInvoiceStatus($db, int $eventId, int $payId, string $invoiceCode, string $action): bool {
        $newStatus = 'Pending';
        if ($action === 'approve') $newStatus = 'Paid';
        elseif ($action === 'reject') $newStatus = 'Rejected';
        elseif ($action === 'rollback') $newStatus = 'Unpaid';

        if ($payId > 0) {
            $stmt = $db->prepare("UPDATE roll_manual_payments SET status = ? WHERE id = ?");
            return $stmt->execute([$newStatus, $payId]);
        }

        if ($invoiceCode !== '' && strpos($invoiceCode, 'MAN-TOK-') !== 0) {
            $stmtByCode = $db->prepare("UPDATE roll_manual_payments SET status = ? WHERE event_id = ? AND invoice_code = ?");
            $stmtByCode->execute([$newStatus, $eventId, $invoiceCode]);
            if ($stmtByCode->rowCount() > 0) {
                return true;
            }
        }

        // Jika belum ada record roll_manual_payments (draf token atau entri manual lama), buat record baru
        if ($invoiceCode !== '') {
            $draft = $this->getManualPaymentOrDraft($db, $eventId, $invoiceCode);
            if ($draft) {
                $stmtEnt = $db->prepare("
                    SELECT e.skater_id, sc.class_name, d.distance_name, e.team_name, e.race_class_id
                    FROM roll_entries e
                    LEFT JOIN roll_event_details ed ON e.race_class_id = ed.id
                    LEFT JOIN roll_ref_skate_classes sc ON ed.skate_class_id = sc.id
                    LEFT JOIN roll_ref_distances d ON ed.distance_id = d.id
                    WHERE e.event_id = ? AND e.manual_invoice_code = ?
                ");
                $stmtEnt->execute([$eventId, $invoiceCode]);
                $entRows = $stmtEnt->fetchAll(PDO::FETCH_ASSOC);
                $fees = strpos($invoiceCode, 'MAN-TOK-') === 0
                    ? \App\Helpers\RollFinanceHelper::getTokenInvoiceFees($db, $eventId, $invoiceCode)
                    : \App\Helpers\RollFinanceHelper::getEventFees($db, $eventId);
                $calc = \App\Helpers\RollFinanceHelper::calculateTotalTagihan($entRows, $fees);

                try { $db->exec("ALTER TABLE roll_manual_payments ADD COLUMN club_id INT NULL"); } catch (\Throwable $e) {}
                try { $db->exec("ALTER TABLE roll_manual_payments ADD COLUMN created_at DATETIME NULL"); } catch (\Throwable $e) {}
                $stmtIns = $db->prepare("INSERT INTO roll_manual_payments (club_id, event_id, total_amount, payment_proof, status, invoice_code, created_at) VALUES (?, ?, ?, '', ?, ?, NOW())");
                $ok = $stmtIns->execute([(int)$draft['club_id'], $eventId, (float)$calc['total_amount'], $newStatus, $invoiceCode]);
                if ($ok && $newStatus === 'Paid' && strpos($invoiceCode, 'MAN-TOK-') === 0) {
                    $db->prepare("UPDATE roll_event_tokens SET is_used = 1, used_at = COALESCE(used_at, NOW()) WHERE event_id = ? AND manual_invoice_code = ?")->execute([$eventId, $invoiceCode]);
                }
                return $ok;
            }
        }
        return false;
    }

    public function manual_invoice_detail() {
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            header("Location: " . getenv('APP_URL') . "/roll/login");
            exit;
        }
        
        $db = \App\Core\Database::getInstance()->getConnection();
        $eventId = (int)($_GET['event_id'] ?? 0);
        $invoiceCode = $_GET['invoice_code'] ?? ($_GET['invoice'] ?? '');
        
        if ($eventId == 0 || empty($invoiceCode)) {
            die("Parameter URL tidak lengkap.");
        }
        
        // --- HANDLE POST AKSI ---
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_type'])) {
            $payId = (int)($_POST['payment_id'] ?? 0);
            $action = $_POST['action_type']; 
            
            try {
                if ($this->applyManualInvoiceStatus($db, $eventId, $payId, $invoiceCode, $action)) {
                    $_SESSION['flash_type'] = 'success';
                    $_SESSION['flash_message'] = 'Status pembayaran berhasil diperbarui!';
                } else {
                    $_SESSION['flash_type'] = 'error';
                    $_SESSION['flash_message'] = 'Gagal memperbarui status.';
                }
            } catch (\Exception $e) {
                $_SESSION['flash_type'] = 'error';
                $_SESSION['flash_message'] = 'Gagal memperbarui status.';
            }
            
            header("Location: " . getenv('APP_URL') . "/roll/admin/entries/manual_invoice_detail?invoice_code=" . urlencode($invoiceCode) . "&event_id=" . $eventId);
            exit;
        }
        
        // 2. AMBIL DATA EVENT
        $stmtEvt = $db->prepare("SELECT * FROM roll_events WHERE id = ? LIMIT 1");
        $stmtEvt->execute([$eventId]);
        $eventData = $stmtEvt->fetch(PDO::FETCH_ASSOC);
        if (!$eventData) die("Event tidak ditemukan");
        
        // AMBIL DATA PEMBAYARAN MANUAL ATAU DRAF TOKEN
        $payData = $this->getManualPaymentOrDraft($db, $eventId, $invoiceCode);
        if (!$payData) die("Invoice tidak ditemukan");
        
        // AMBIL DATA KLUB/PENGIRIM (Dari pendaftar pertama)
        $clubName = 'Invoice Manual: ' . $invoiceCode;
        $emailUser = '-';
        $phoneUser = '-';
        
        $stmtClub = $db->prepare("SELECT c.club_name, u.email, u.phone FROM roll_entries e JOIN roll_clubs c ON e.club_id = c.id LEFT JOIN roll_users u ON u.club_id = c.id WHERE e.manual_invoice_code = ? LIMIT 1");
        $stmtClub->execute([$invoiceCode]);
        $clubData = $stmtClub->fetch(\PDO::FETCH_ASSOC);
        if ($clubData) {
            $clubName = $clubData['club_name'];
            $emailUser = $clubData['email'] ?? '-';
            $phoneUser = $clubData['phone'] ?? '-';
        }
        
        $stmtEvtTok = $db->prepare("SELECT event_date_start FROM roll_events WHERE id = ? LIMIT 1");
        $stmtEvtTok->execute([$eventId]);
        $evDateTok = $stmtEvtTok->fetchColumn() ?: null;

        // AMBIL SEMUA ENTRI ATLET DARI INVOICE INI
        $sqlEntries = "SELECT e.id as entry_id, s.id as skater_id, s.skater_name, s.gender, s.birth_date, s.is_pon_veteran,
                              ed.skate_class_id, ed.distance_id, ed.gender as class_gender,
                              a.group_name, a.min_year, a.max_year, d.distance_name, ed.category_name, ed.distance, e.race_class_id, sc.class_name, e.is_manual, e.team_name, e.team_role, c.club_name
                       FROM roll_entries e
                       JOIN roll_skaters s ON e.skater_id = s.id
                       LEFT JOIN roll_clubs c ON COALESCE(NULLIF(s.club_id, 0), e.club_id) = c.id
                       LEFT JOIN roll_event_details ed ON e.race_class_id = ed.id
                       LEFT JOIN roll_ref_distances d ON ed.distance_id = d.id
                       LEFT JOIN roll_ref_age_groups a ON ed.age_group_id = a.id
                       LEFT JOIN roll_ref_skate_classes sc ON ed.skate_class_id = sc.id
                       WHERE e.event_id = ? AND e.manual_invoice_code = ?
                       ORDER BY s.skater_name ASC";
        $stmtE = $db->prepare($sqlEntries);
        $stmtE->execute([$eventId, $invoiceCode]);
        $allEntries = $stmtE->fetchAll(\PDO::FETCH_ASSOC);
        
        $invoiceFees = \App\Helpers\RollFinanceHelper::getTokenInvoiceFees($db, $eventId, $invoiceCode);
        $financeCalc = \App\Helpers\RollFinanceHelper::calculateTotalTagihan($allEntries, $invoiceFees);
        $useDynamic = count($allEntries) > 0 && (strpos($invoiceCode, 'MAN-TOK-') === 0 || empty($payData['total_amount']));
        $totalTagihan = $useDynamic ? $financeCalc['total_amount'] : ($payData['total_amount'] ?? 0);
        $skaterFees = $useDynamic ? ($financeCalc['skater_fees'] ?? []) : [];
        if (!$useDynamic) {
            $skaterCount = count(array_unique(array_column($allEntries, 'skater_id')));
            $feePerSkater = $skaterCount > 0 ? ($totalTagihan / $skaterCount) : 0;
            foreach ($allEntries as $e) {
                $skaterFees[$e['skater_id']] = $feePerSkater;
            }
        }

        $auditBundle = $this->buildAuditedGroupedSkaters($db, $eventId, $allEntries, $skaterFees, $evDateTok);

        return $this->view('roll/admin/entries/manual_invoice_detail', [
            'eventId'        => $eventId,
            'invoiceCode'    => $invoiceCode,
            'clubName'       => $clubName,
            'emailUser'      => $emailUser,
            'phoneUser'      => $phoneUser,
            'payData'        => $payData,
            'groupedSkaters' => $auditBundle['groupedSkaters'],
            'anomalySummary' => $auditBundle['anomalySummary'],
            'eventClasses'   => $auditBundle['eventClasses'],
            'totalTagihan'   => $totalTagihan
        ]);
    }

    public function print_manual_invoice() {
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            die("Unauthorized");
        }
        
        $db = \App\Core\Database::getInstance()->getConnection();
        $eventId = (int)($_GET['event_id'] ?? 0);
        $invoiceCode = $_GET['invoice_code'] ?? ($_GET['invoice'] ?? '');
        
        if ($eventId == 0 || empty($invoiceCode)) {
            die("Parameter URL tidak lengkap.");
        }
        
        $stmtEvt = $db->prepare("SELECT * FROM roll_events WHERE id = ? LIMIT 1");
        $stmtEvt->execute([$eventId]);
        $eventData = $stmtEvt->fetch(\PDO::FETCH_ASSOC);
        if (!$eventData) die("Event tidak ditemukan");
        
        $clubName = 'Invoice Manual: ' . $invoiceCode;
        $stmtClub = $db->prepare("SELECT c.club_name FROM roll_entries e JOIN roll_clubs c ON e.club_id = c.id WHERE e.manual_invoice_code = ? LIMIT 1");
        $stmtClub->execute([$invoiceCode]);
        $clubData = $stmtClub->fetch(\PDO::FETCH_ASSOC);
        if ($clubData) {
            $clubName = $clubData['club_name'];
        }
        
        $payData = $this->getManualPaymentOrDraft($db, $eventId, $invoiceCode);
        if (!$payData) die("Invoice tidak ditemukan");
        
        $sqlEntries = "SELECT e.id as entry_id, s.id as skater_id, s.skater_name, s.gender, s.birth_date, s.is_pon_veteran, a.group_name, d.distance_name, ed.category_name, ed.distance, ed.gender as class_gender, e.race_class_id, sc.class_name, e.is_manual, e.team_name, e.team_role, e.team_group_id, e.created_at, c.club_name
                       FROM roll_entries e
                       JOIN roll_skaters s ON e.skater_id = s.id
                       LEFT JOIN roll_clubs c ON COALESCE(NULLIF(s.club_id, 0), e.club_id) = c.id
                       LEFT JOIN roll_event_details ed ON e.race_class_id = ed.id
                       LEFT JOIN roll_ref_distances d ON ed.distance_id = d.id
                       LEFT JOIN roll_ref_age_groups a ON ed.age_group_id = a.id
                       LEFT JOIN roll_ref_skate_classes sc ON ed.skate_class_id = sc.id
                       WHERE e.event_id = ? AND e.manual_invoice_code = ?
                       ORDER BY e.id ASC, s.skater_name ASC";
        $stmtE = $db->prepare($sqlEntries);
        $stmtE->execute([$eventId, $invoiceCode]);
        $allEntries = $stmtE->fetchAll(\PDO::FETCH_ASSOC);
        
        $invoiceFees = \App\Helpers\RollFinanceHelper::getTokenInvoiceFees($db, $eventId, $invoiceCode);
        $financeCalc = \App\Helpers\RollFinanceHelper::calculateTotalTagihan($allEntries, $invoiceFees);
        $useDynamic = count($allEntries) > 0 && (strpos($invoiceCode, 'MAN-TOK-') === 0 || empty($payData['total_amount']));
        $totalTagihan = $useDynamic ? $financeCalc['total_amount'] : ($payData['total_amount'] ?? 0);
        $skaterFees = $useDynamic ? ($financeCalc['skater_fees'] ?? []) : [];
        if (!$useDynamic) {
            $skaterCount = count(array_unique(array_column($allEntries, 'skater_id')));
            $feePerSkater = $skaterCount > 0 ? ($totalTagihan / $skaterCount) : 0;
            foreach ($allEntries as $e) {
                $skaterFees[$e['skater_id']] = $feePerSkater;
            }
        }
        
        $groupedSkaters = [];
        foreach($allEntries as $ent) {
            $sId = $ent['skater_id'];
            if(!isset($groupedSkaters[$sId])) {
                $groupedSkaters[$sId] = [
                    'info' => [
                        'nama' => $ent['skater_name'],
                        'gender' => $ent['gender'] == 'M' ? 'Putra' : 'Putri',
                        'is_pon_veteran' => $ent['is_pon_veteran'] ?? 0
                    ],
                    'items' => [],
                    'subtotal' => $skaterFees[$sId] ?? 0
                ];
            }
            
            $rawCName = $ent['class_name'] ?? '';
            
            $groupedSkaters[$sId]['items'][] = [
                'distance' => $ent['distance'],
                'stroke' => $ent['category_name'] ?: $ent['distance_name'],
                'age_group' => $ent['group_name'],
                'class_name' => $rawCName,
                'is_manual' => $ent['is_manual']
            ];
        }
        $teams = self::collectRelayTeamGroups($allEntries, \App\Helpers\RollTeamHelper::extractQuotas($eventData));
        
        return $this->view('roll/admin/entries/print_manual_invoice', [
            'teams' => $teams,
            'event' => $eventData,
            'clubName' => $clubName,
            'payData' => $payData,
            'groupedSkaters' => $groupedSkaters,
            'totalTagihan' => $totalTagihan,
            'invoiceCode' => $invoiceCode
        ]);
    }

    public function manual_invoices() {
        try {
            if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
                header("Location: " . getenv('APP_URL') . "/roll/login");
                exit;
            }

            $db = \App\Core\Database::getInstance()->getConnection();
            $targetEventId = $_SESSION['roll_admin_active_event_id'] ?? 0;
        try { $db->exec("ALTER TABLE roll_events ADD COLUMN is_token_open TINYINT(1) DEFAULT 0"); } catch (\Exception $e) {}

            // 1. Invoice token yang sudah punya record di roll_manual_payments
            $stmt = $db->prepare("
                SELECT p.*, 
                       c.club_name,
                       COUNT(DISTINCT e.id) as total_entries
                FROM roll_manual_payments p
                LEFT JOIN roll_clubs c ON p.club_id = c.id
                LEFT JOIN roll_entries e ON p.invoice_code COLLATE utf8mb4_unicode_ci = e.manual_invoice_code COLLATE utf8mb4_unicode_ci
                WHERE p.event_id = ? AND p.invoice_code LIKE 'MAN-TOK-%'
                GROUP BY p.id, c.club_name
                ORDER BY p.created_at DESC
            ");
            $stmt->execute([$targetEventId]);
            $paidOrSubmittedInvoices = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // 2. Draf token: sudah mengisi pendaftaran di roll_entries (tampil di user/token_checkout/detail) tapi belum kirim bukti bayar
            $stmtDrafts = $db->prepare("
                SELECT 0 as id,
                       COALESCE(t.club_id, MAX(e.club_id), MAX(s.club_id)) as club_id,
                       e.event_id,
                       0 as total_amount,
                       NULL as payment_proof,
                       'Unpaid' as status,
                       e.manual_invoice_code as invoice_code,
                       MAX(e.created_at) as created_at,
                       COALESCE(tc.club_name, MAX(ec.club_name)) as club_name,
                       COUNT(DISTINCT e.id) as total_entries
                FROM roll_entries e
                JOIN roll_skaters s ON e.skater_id = s.id
                LEFT JOIN roll_event_tokens t ON t.manual_invoice_code COLLATE utf8mb4_unicode_ci = e.manual_invoice_code COLLATE utf8mb4_unicode_ci
                LEFT JOIN roll_clubs tc ON t.club_id = tc.id
                LEFT JOIN roll_clubs ec ON COALESCE(e.club_id, s.club_id) = ec.id
                LEFT JOIN roll_manual_payments mp ON mp.invoice_code COLLATE utf8mb4_unicode_ci = e.manual_invoice_code COLLATE utf8mb4_unicode_ci AND mp.event_id = e.event_id
                WHERE e.event_id = ?
                  AND e.manual_invoice_code LIKE 'MAN-TOK-%'
                  AND mp.id IS NULL
                GROUP BY e.event_id, e.manual_invoice_code, t.club_id, tc.club_name
                ORDER BY MAX(e.created_at) DESC
            ");
            $stmtDrafts->execute([$targetEventId]);
            $draftInvoices = $stmtDrafts->fetchAll(PDO::FETCH_ASSOC);

            $invoices = array_merge($paidOrSubmittedInvoices, $draftInvoices);
            usort($invoices, function($a, $b) {
                $tA = !empty($a['created_at']) ? strtotime((string)$a['created_at']) : 0;
                $tB = !empty($b['created_at']) ? strtotime((string)$b['created_at']) : 0;
                return $tB <=> $tA;
            });

            // Ambil detail entri & hitung tagihan dinamis untuk setiap invoice token (termasuk Draf)
            $baseFees = \App\Helpers\RollFinanceHelper::getEventFees($db, (int)$targetEventId);
            $invoiceDetails = [];
            foreach ($invoices as &$inv) {
                $code = $inv['invoice_code'];
                $stmtEnt = $db->prepare("
                    SELECT e.*, s.skater_name, c.club_name, d.distance_name, a.group_name, sc.class_name
                    FROM roll_entries e
                    JOIN roll_skaters s ON e.skater_id = s.id
                    LEFT JOIN roll_clubs c ON e.club_id = c.id
                    LEFT JOIN roll_event_details ed ON e.race_class_id = ed.id
                    LEFT JOIN roll_ref_distances d ON ed.distance_id = d.id
                    LEFT JOIN roll_ref_age_groups a ON ed.age_group_id = a.id
                    LEFT JOIN roll_ref_skate_classes sc ON ed.skate_class_id = sc.id
                    WHERE e.event_id = ? AND e.manual_invoice_code = ?
                ");
                $stmtEnt->execute([$targetEventId, $code]);
                $rows = $stmtEnt->fetchAll(PDO::FETCH_ASSOC);
                $invoiceDetails[$code] = $rows;

                if (count($rows) > 0) {
                    $invFees = \App\Helpers\RollFinanceHelper::getTokenInvoiceFees($db, (int)$targetEventId, $code, $baseFees);
                    $calc = \App\Helpers\RollFinanceHelper::calculateTotalTagihan($rows, $invFees);
                    $inv['total_amount'] = $calc['total_amount'];
                }
            }
            unset($inv);

            return $this->view('roll/admin/entries/manual_invoices', [
                'invoices'       => $invoices,
                'invoiceDetails' => $invoiceDetails,
                'targetEventId'  => $targetEventId,
                'auditSummary'   => \App\Helpers\RollEntryAuditHelper::fetchEventAuditSummary($db, (int)$targetEventId),
            ]);
        } catch (\Throwable $e) {
            die("FATAL ERROR IN MANUAL INVOICES: " . $e->getMessage() . " | LINE: " . $e->getLine());
        }
    }

    public function manual_invoice_action() {
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin' || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            die("Unauthorized");
        }

        $db = \App\Core\Database::getInstance()->getConnection();
        $eventId = (int)($_SESSION['roll_admin_active_event_id'] ?? 0);
        $action = $_POST['action'] ?? '';
        $id = (int)($_POST['id'] ?? 0);
        $invoiceCode = trim((string)($_POST['invoice_code'] ?? ''));

        if (in_array($action, ['approve', 'reject', 'rollback'], true)) {
            $ok = $this->applyManualInvoiceStatus($db, $eventId, $id, $invoiceCode, $action);
            if ($ok) {
                $msgs = [
                    'approve' => ['Invoice Token berhasil disetujui (Paid).', 'success'],
                    'reject'  => ['Invoice Token ditolak (Rejected).', 'error'],
                    'rollback'=> ['Invoice Token dibatalkan (Unpaid).', 'info'],
                ];
                [$_SESSION['flash_message'], $_SESSION['flash_type']] = $msgs[$action];
            } else {
                $_SESSION['flash_message'] = "Gagal memperbarui status invoice.";
                $_SESSION['flash_type'] = "error";
            }
        } elseif ($action === 'delete') {
            try {
                $db->beginTransaction();
                $invCode = $invoiceCode;
                if ($id > 0) {
                    $stmtInv = $db->prepare("SELECT invoice_code FROM roll_manual_payments WHERE id = ?");
                    $stmtInv->execute([$id]);
                    $invCode = $stmtInv->fetchColumn() ?: $invCode;
                }

                if ($invCode) {
                    $stmtDelE = $db->prepare("DELETE FROM roll_entries WHERE manual_invoice_code = ?");
                    $stmtDelE->execute([$invCode]);
                }

                if ($id > 0) {
                    $stmtDel = $db->prepare("DELETE FROM roll_manual_payments WHERE id = ?");
                    $stmtDel->execute([$id]);
                }

                $db->commit();
                $_SESSION['flash_message'] = "Invoice Token & entri terkait berhasil dihapus.";
                $_SESSION['flash_type'] = "success";
            } catch (\Exception $e) {
                $db->rollBack();
                $_SESSION['flash_message'] = "Gagal menghapus: " . $e->getMessage();
                $_SESSION['flash_type'] = "error";
            }
        } elseif ($action === 'upload_proof' && isset($_FILES['payment_proof'])) {
            // Kita bisa memanfaatkan upload yang ada, tapi karena admin panel, biasanya langsung approve.
            // Biarkan saja jika dibutuhkan nanti.
        }

        if (($_POST['redirect_to'] ?? '') === 'manual_add') {
            header("Location: " . getenv('APP_URL') . "/roll/admin/entries/manual_add");
            exit;
        }
        header("Location: " . getenv('APP_URL') . "/roll/admin/entries/manual_invoices");
        exit;
    }

    public function generate_token() {
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            header("Location: " . getenv('APP_URL') . "/roll/login");
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $db = Database::getInstance()->getConnection();
            $event_id = $_POST['event_id'] ?? 0;
            $club_id = $_POST['club_id'] ?? 0;
            $allow_individu = isset($_POST['allow_individu']) ? 1 : 0;
            $allow_team = isset($_POST['allow_team']) ? 1 : 0;
            
            $custom_fee_speed = isset($_POST['custom_fee_speed']) && $_POST['custom_fee_speed'] !== '' ? (float)$_POST['custom_fee_speed'] : null;
            $custom_fee_standart = isset($_POST['custom_fee_standart']) && $_POST['custom_fee_standart'] !== '' ? (float)$_POST['custom_fee_standart'] : null;
            $custom_fee_pemula = isset($_POST['custom_fee_pemula']) && $_POST['custom_fee_pemula'] !== '' ? (float)$_POST['custom_fee_pemula'] : null;
            $custom_fee_relay = isset($_POST['custom_fee_relay']) && $_POST['custom_fee_relay'] !== '' ? (float)$_POST['custom_fee_relay'] : null;

            if ($event_id && $club_id) {
                // Generate a random 6-character token, e.g., T-8A9F2C
                $token = 'T-' . strtoupper(substr(md5(time() . rand()), 0, 6));
                $manual_invoice_code = 'MAN-TOK-' . $token;

                try {
                    // Try to add the columns if they don't exist yet (separate statements to prevent one duplicate failing others)
                    try { $db->exec("ALTER TABLE roll_event_tokens ADD COLUMN custom_fee_speed DECIMAL(10,2) NULL"); } catch (\Exception $e) {}
                    try { $db->exec("ALTER TABLE roll_event_tokens ADD COLUMN custom_fee_standart DECIMAL(10,2) NULL"); } catch (\Exception $e) {}
                    try { $db->exec("ALTER TABLE roll_event_tokens ADD COLUMN custom_fee_pemula DECIMAL(10,2) NULL"); } catch (\Exception $e) {}
                    try { $db->exec("ALTER TABLE roll_event_tokens ADD COLUMN custom_fee_relay DECIMAL(10,2) NULL"); } catch (\Exception $e) {}

                    $stmt = $db->prepare("INSERT INTO roll_event_tokens (event_id, club_id, token_code, manual_invoice_code, allow_individu, allow_team, custom_fee_speed, custom_fee_standart, custom_fee_pemula, custom_fee_relay) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$event_id, $club_id, $token, $manual_invoice_code, $allow_individu, $allow_team, $custom_fee_speed, $custom_fee_standart, $custom_fee_pemula, $custom_fee_relay]);

                    // Fetch club phone
                    $stmtPhone = $db->prepare("SELECT u.phone FROM roll_users u WHERE u.club_id = ? LIMIT 1");
                    $stmtPhone->execute([$club_id]);
                    $phone = $stmtPhone->fetchColumn();

                    // Simpan preferensi harga ke session agar tidak perlu mengetik ulang
                    $_SESSION['saved_custom_fee_speed'] = $custom_fee_speed;
                    $_SESSION['saved_custom_fee_standart'] = $custom_fee_standart;
                    $_SESSION['saved_custom_fee_pemula'] = $custom_fee_pemula;
                    $_SESSION['saved_custom_fee_relay'] = $custom_fee_relay;

                    $_SESSION['generated_token'] = $token;
                    $_SESSION['generated_phone'] = $phone ?: '';
                    $_SESSION['flash_message'] = "Token berhasil dibuat!";
                    $_SESSION['flash_type'] = "success";
                } catch (\PDOException $e) {
                    $_SESSION['flash_message'] = "Gagal membuat token: " . $e->getMessage() . ". (Pastikan Anda sudah menjalankan inject_sql.php)";
                    $_SESSION['flash_type'] = "error";
                }
            }
        }
        header("Location: " . getenv('APP_URL') . "/roll/admin/entries/manual_add?form=token");
        exit;
    }

    public function delete_token($token_id) {
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            header("Location: " . getenv('APP_URL') . "/roll/login");
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $db = \App\Core\Database::getInstance()->getConnection();
            $stmt = $db->prepare("DELETE FROM roll_event_tokens WHERE id = ?");
            if ($stmt->execute([$token_id])) {
                $_SESSION['flash_message'] = "Token berhasil dihapus.";
                $_SESSION['flash_type'] = "success";
            } else {
                $_SESSION['flash_message'] = "Gagal menghapus token.";
                $_SESSION['flash_type'] = "error";
            }
        }
        header("Location: " . getenv('APP_URL') . "/roll/admin/entries/manual_add?form=token");
        exit;
    }

    public function delete_entry($entry_id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit;
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') exit;
        $db = \App\Core\Database::getInstance()->getConnection();
        $stmt = $db->prepare("DELETE FROM roll_entries WHERE id = ?");
        $stmt->execute([$entry_id]);
        $_SESSION['flash_message'] = "Entri berhasil dihapus secara paksa (Force Delete).";
        $_SESSION['flash_type'] = "success";
        header("Location: " . $_SERVER['HTTP_REFERER']);
        exit;
    }


    public function toggle_token_registration() {
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid method']);
            exit;
        }

        $eventId = (int)($_POST['event_id'] ?? 0);
        $isOpen = (int)($_POST['is_open'] ?? 0);

        if (!$eventId) {
            echo json_encode(['success' => false, 'message' => 'Event ID required']);
            exit;
        }

        $db = \App\Core\Database::getInstance()->getConnection();
        $stmt = $db->prepare("UPDATE roll_events SET is_token_open = ? WHERE id = ?");
        
        if ($stmt->execute([$isOpen, $eventId])) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Database error']);
        }
        exit;
    }
}
