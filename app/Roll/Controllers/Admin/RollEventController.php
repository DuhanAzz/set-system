<?php

namespace App\Roll\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use App\Core\UploadService;
use PDO;

class RollEventController extends Controller {

    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            header("Location: " . getenv('APP_URL') . "/roll/login");
            exit;
        }
    }

    public function index() {
        $db = Database::getInstance()->getConnection();
        \App\Helpers\RollTeamHelper::ensureColumns($db);
        $uid = $_SESSION['roll_user_id'];
        $requestedEventId = (int)($_GET['id'] ?? 0);
        if ($requestedEventId > 0) {
            $stmtCheck = $db->prepare("SELECT id FROM roll_events WHERE id = ? AND user_id = ?");
            $stmtCheck->execute([$requestedEventId, $uid]);
            if ($stmtCheck->fetch()) {
                $_SESSION['roll_admin_active_event_id'] = $requestedEventId;
            }
        }
        $eventId = $_SESSION['roll_admin_active_event_id'] ?? 0;

        if ($eventId == 0) {
            $stmtFind = $db->prepare("SELECT id FROM roll_events WHERE user_id = ? ORDER BY id DESC LIMIT 1");
            $stmtFind->execute([$uid]);
            $lastEvent = $stmtFind->fetch();
            if ($lastEvent) {
                $eventId = $lastEvent['id'];
                $_SESSION['roll_admin_active_event_id'] = $eventId;
            }
        }

        $row = [];
        $classes = [];
        if ($eventId > 0) {
            $stmt = $db->prepare("SELECT * FROM roll_events WHERE id = ? AND user_id = ?");
            $stmt->execute([$eventId, $uid]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            // Fetch Classes (roll_event_details)
            $stmtClass = $db->prepare("SELECT ed.*, d.distance_name, a.group_name, sc.class_name as roller_name
                                       FROM roll_event_details ed 
                                       LEFT JOIN roll_ref_distances d ON ed.distance_id = d.id 
                                       LEFT JOIN roll_ref_age_groups a ON ed.age_group_id = a.id 
                                       LEFT JOIN roll_ref_skate_classes sc ON ed.skate_class_id = sc.id
                                       WHERE ed.event_id = ?");
            $stmtClass->execute([$eventId]);
            $classes = $stmtClass->fetchAll(PDO::FETCH_ASSOC);
        }

        // Master dictionaries for dropdowns
        $distances = [];
        $ageGroups = [];
        $skateClasses = [];
        try {
            $db->exec("ALTER TABLE roll_ref_distances ADD COLUMN skate_class_id INT NULL DEFAULT NULL AFTER distance_name");
        } catch (\Exception $e) {}
        try { $db->exec("ALTER TABLE roll_events ADD COLUMN fee_speed_extra DECIMAL(10,2) DEFAULT 0.00 AFTER fee_speed"); } catch (\Throwable $ex) {}
        try { $db->exec("ALTER TABLE roll_events ADD COLUMN quota_speed_basic INT DEFAULT 2 AFTER fee_speed_extra"); } catch (\Throwable $ex) {}
        try { $db->exec("ALTER TABLE roll_events ADD COLUMN fee_standart_extra DECIMAL(10,2) DEFAULT 0.00 AFTER fee_standart"); } catch (\Throwable $ex) {}
        try { $db->exec("ALTER TABLE roll_events ADD COLUMN quota_std_basic INT DEFAULT 2 AFTER fee_standart_extra"); } catch (\Throwable $ex) {}
        try { $db->exec("ALTER TABLE roll_events ADD COLUMN fee_pemula_extra DECIMAL(10,2) DEFAULT 0.00 AFTER fee_pemula"); } catch (\Throwable $ex) {}
        try { $db->exec("ALTER TABLE roll_events ADD COLUMN quota_pemula_basic INT DEFAULT 2 AFTER fee_pemula_extra"); } catch (\Throwable $ex) {}
        try {
            $distances = $db->query("SELECT * FROM roll_ref_distances ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
            $ageGroups = $db->query("SELECT * FROM roll_ref_age_groups ORDER BY min_year ASC")->fetchAll(PDO::FETCH_ASSOC);
            $skateClasses = $db->query("SELECT * FROM roll_ref_skate_classes ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Exception $e) {}

        $landing = [];
        if ($eventId > 0) {
            $stmtLanding = $db->prepare("SELECT * FROM roll_event_landing_pages WHERE event_id = ?");
            $stmtLanding->execute([$eventId]);
            $landing = $stmtLanding->fetch(PDO::FETCH_ASSOC) ?: [];
        }

        return $this->view('roll/admin/event_profile/index', [
            'row' => $row,
            'landing' => $landing,
            'classes' => $classes,
            'distances' => $distances,
            'ageGroups' => $ageGroups,
            'skateClasses' => $skateClasses,
            'eventId' => $eventId
        ]);
    }

    public function classes() {
        $db = Database::getInstance()->getConnection();
        // Silent Migration
        try {
            $db->exec("ALTER TABLE roll_events ADD COLUMN is_speed_open TINYINT(1) DEFAULT 1, ADD COLUMN is_std_open TINYINT(1) DEFAULT 1, ADD COLUMN is_pemula_open TINYINT(1) DEFAULT 1");
        } catch (\Exception $e) {}
        \App\Helpers\RollScheduleHelper::ensureDttColumns($db);

        $uid = $_SESSION['roll_user_id'];
        
        $eventId = (int)($_GET['id'] ?? 0);
        if ($eventId) {
            $stmtCheck = $db->prepare("SELECT id FROM roll_events WHERE id = ? AND user_id = ?");
            $stmtCheck->execute([$eventId, $uid]);
            if ($stmtCheck->fetch()) {
                $_SESSION['roll_admin_active_event_id'] = $eventId;
            } else {
                $eventId = 0;
            }
        }
        
        if (!$eventId) {
            $eventId = $_SESSION['roll_admin_active_event_id'] ?? 0;
            if (!$eventId) {
                $stmtEvent = $db->prepare("SELECT id FROM roll_events WHERE user_id = ? ORDER BY id DESC LIMIT 1");
                $stmtEvent->execute([$uid]);
                $lastEvent = $stmtEvent->fetch(PDO::FETCH_ASSOC);
                if ($lastEvent) {
                    $eventId = $lastEvent['id'];
                    $_SESSION['roll_admin_active_event_id'] = $eventId;
                }
            }
        }

        $row = [];
        $classes = [];
        if ($eventId > 0) {
            $stmt = $db->prepare("SELECT * FROM roll_events WHERE id = ? AND user_id = ?");
            $stmt->execute([$eventId, $uid]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            $stmtClass = $db->prepare("SELECT ed.*, d.distance_name, a.group_name, sc.class_name as roller_name,
                                        (SELECT COUNT(DISTINCT heat_name) FROM roll_pelotons p WHERE p.race_class_id = ed.id) as total_heats,
                                        (SELECT COUNT(e.skater_id) FROM roll_entries e JOIN roll_skaters s ON e.skater_id = s.id JOIN roll_payments pay ON pay.club_id = s.club_id AND pay.event_id = e.event_id WHERE e.race_class_id = ed.id AND pay.status = 'Paid') as total_athletes
                                       FROM roll_event_details ed 
                                       LEFT JOIN roll_ref_distances d ON ed.distance_id = d.id 
                                       LEFT JOIN roll_ref_age_groups a ON ed.age_group_id = a.id 
                                       LEFT JOIN roll_ref_skate_classes sc ON ed.skate_class_id = sc.id
                                       WHERE ed.event_id = ?
                                       ORDER BY CAST(ed.race_number AS UNSIGNED) ASC, ed.race_number ASC, ed.gender DESC, a.id ASC");
            $stmtClass->execute([$eventId]);
            $classes = $stmtClass->fetchAll(PDO::FETCH_ASSOC);
        }

        $distances = [];
        $ageGroups = [];
        $skateClasses = [];
        try {
            $db->exec("ALTER TABLE roll_ref_distances ADD COLUMN skate_class_id INT NULL DEFAULT NULL AFTER distance_name");
        } catch (\Exception $e) {}
        try {
            $distances = $db->query("SELECT * FROM roll_ref_distances ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
            $ageGroups = $db->query("SELECT * FROM roll_ref_age_groups ORDER BY min_year ASC")->fetchAll(PDO::FETCH_ASSOC);
            $skateClasses = $db->query("SELECT * FROM roll_ref_skate_classes ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Exception $e) {}

        return $this->view('roll/admin/event_profile/classes', [
            'row' => $row,
            'classes' => $classes,
            'distances' => $distances,
            'ageGroups' => $ageGroups,
            'skateClasses' => $skateClasses,
            'eventId' => $eventId
        ]);
    }

    /**
     * Hitung ulang dan (opsional) simpan jam jadwal serta schedule_timeline_json secara seragam
     * untuk generate_schedule_time maupun reorder_races.
     */
    private function computeAndPersistEventSchedule(PDO $db, int $eventId, array $rawDaySettings, array $rawCfg, bool $persist = true): array {
        \App\Helpers\RollScheduleHelper::ensureDttColumns($db);

        $stmtCls = $db->prepare("
            SELECT ed.*, d.distance_name, a.group_name, sc.class_name as roller_name
            FROM roll_event_details ed
            LEFT JOIN roll_ref_distances d ON ed.distance_id = d.id
            LEFT JOIN roll_ref_age_groups a ON ed.age_group_id = a.id
            LEFT JOIN roll_ref_skate_classes sc ON ed.skate_class_id = sc.id
            WHERE ed.event_id = ? AND ed.race_number IS NOT NULL AND ed.race_number != ''
            ORDER BY CAST(ed.race_number AS UNSIGNED) ASC, ed.race_number ASC, ed.gender DESC, a.id ASC
        ");
        $stmtCls->execute([$eventId]);
        $classes = $stmtCls->fetchAll(PDO::FETCH_ASSOC);

        $activeDays = [];
        foreach ($classes as $c) {
            $rn = trim((string)($c['race_number'] ?? ''));
            if ($rn === '') continue;
            $dDigit = (int)substr($rn, 0, 1);
            if ($dDigit <= 0) $dDigit = 1;
            $activeDays[$dDigit] = $dDigit;
        }
        $daySettings = \App\Helpers\RollScheduleHelper::sanitizeDaySettings($rawDaySettings, array_values($activeDays));
        $cfg = \App\Helpers\RollScheduleHelper::sanitizeConfig($rawCfg);

        $stmtPel = $db->prepare("
            SELECT race_class_id,
                   COALESCE(NULLIF(TRIM(round), ''), 'Kualifikasi') as round_name,
                   COUNT(DISTINCT heat_name) as heats,
                   MAX(CASE WHEN LOWER(TRIM(heat_name)) = 'final' THEN 1 ELSE 0 END) as has_final_name
            FROM roll_pelotons
            WHERE event_id = ?
            GROUP BY race_class_id, COALESCE(NULLIF(TRIM(round), ''), 'Kualifikasi')
        ");
        $stmtPel->execute([$eventId]);
        $pelotonStatsByClass = [];
        foreach ($stmtPel->fetchAll(PDO::FETCH_ASSOC) as $pr) {
            $cid = (int)$pr['race_class_id'];
            $rnd = (string)$pr['round_name'];
            $pelotonStatsByClass[$cid][$rnd] = [
                'heats'          => (int)$pr['heats'],
                'has_final_name' => !empty($pr['has_final_name']),
            ];
        }

        // Fallback estimasi peserta lunas per kelas jika peloton belum dibuat (mendukung Relay Mix Club)
        $paidUnitsByClass = [];
        foreach ([true, false] as $useCollate) {
            try {
                $mpayJoin = $useCollate
                    ? "mpay.invoice_code COLLATE utf8mb4_unicode_ci = e.manual_invoice_code COLLATE utf8mb4_unicode_ci"
                    : "mpay.invoice_code = e.manual_invoice_code";
                $stmtPaid = $db->prepare("
                    SELECT e.race_class_id,
                           COUNT(DISTINCT COALESCE(NULLIF(e.team_group_id, ''), NULLIF(e.team_name, ''), CONCAT('s_', e.skater_id))) as paid_units
                    FROM roll_entries e
                    JOIN roll_skaters s ON e.skater_id = s.id
                    LEFT JOIN roll_payments pay ON pay.club_id = COALESCE(NULLIF(e.club_id, 0), s.club_id) AND pay.event_id = e.event_id AND (e.is_manual = 0 OR e.is_manual IS NULL)
                    LEFT JOIN roll_payments pay_s ON pay_s.club_id = s.club_id AND pay_s.event_id = e.event_id AND (e.is_manual = 0 OR e.is_manual IS NULL)
                    LEFT JOIN roll_manual_payments mpay ON {$mpayJoin} AND e.is_manual = 1
                    WHERE e.event_id = ? AND (pay.status = 'Paid' OR pay_s.status = 'Paid' OR mpay.status = 'Paid')
                    GROUP BY e.race_class_id
                ");
                $stmtPaid->execute([$eventId]);
                foreach ($stmtPaid->fetchAll(PDO::FETCH_ASSOC) as $pu) {
                    $paidUnitsByClass[(int)$pu['race_class_id']] = (int)$pu['paid_units'];
                }
                break;
            } catch (\Throwable $e) {
                $paidUnitsByClass = [];
            }
        }

        $calc = \App\Helpers\RollScheduleHelper::calculateSchedule(
            $classes,
            $pelotonStatsByClass,
            $paidUnitsByClass,
            $daySettings,
            $cfg
        );

        if ($persist) {
            if (!$db->inTransaction()) {
                try { $db->exec("ALTER TABLE roll_events ADD COLUMN schedule_timeline_json LONGTEXT NULL"); } catch (\Throwable $ex) {}
            }
            $ownTx = !$db->inTransaction();
            if ($ownTx) $db->beginTransaction();
            $stmtUpdate = $db->prepare("UPDATE roll_event_details SET race_time = ? WHERE id = ? AND event_id = ?");
            foreach ($calc['updates'] as $upd) {
                $stmtUpdate->execute([$upd['race_time'], $upd['class_id'], $eventId]);
            }
            $stmtSaveTimeline = $db->prepare("UPDATE roll_events SET schedule_timeline_json = ? WHERE id = ?");
            $stmtSaveTimeline->execute([
                json_encode([
                    'config'       => $cfg,
                    'day_settings' => $daySettings,
                    'by_day'       => $calc['by_day'],
                ]),
                $eventId
            ]);
            if ($ownTx) $db->commit();
        }

        return [
            'config'       => $cfg,
            'day_settings' => $daySettings,
            'by_day'       => $calc['by_day'],
        ];
    }

    public function generate_schedule_time() {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit;
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']); exit;
        }

        $db = Database::getInstance()->getConnection();
        $eventId = $_SESSION['roll_admin_active_event_id'] ?? 0;
        if ($eventId == 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid Event']); exit;
        }

        $isPreview = !empty($_POST['preview']);
        $daySettings = [
            'start_times'       => $_POST['start_times'] ?? [],
            'break_start_times' => $_POST['break_start_times'] ?? [],
            'break_end_times'   => $_POST['break_end_times'] ?? [],
            'pemula_duration'   => isset($_POST['pemula_duration']) ? (float)$_POST['pemula_duration'] : 0,
        ];

        try {
            $res = $this->computeAndPersistEventSchedule($db, (int)$eventId, $daySettings, $_POST, !$isPreview);

            echo json_encode([
                'success' => true,
                'preview' => $isPreview,
                'message' => $isPreview
                    ? 'Preview kalkulasi jadwal berhasil dihitung.'
                    : 'Jadwal waktu (termasuk proyeksi QF/SF/Final & verifikasi hasil) berhasil dikalkulasi dan disimpan!',
                'config'  => $res['config'],
                'by_day'  => array_values($res['by_day']),
            ]);
        } catch (\Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }

    /**
     * Pindahkan nomor lomba antar hari atau ubah urutannya tanpa menghapus peserta/peloton/hasil.
     */
    public function reorder_races() {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Metode tidak valid.']);
            exit;
        }
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }

        $db = Database::getInstance()->getConnection();
        $eventId = (int)($_POST['event_id'] ?? ($_SESSION['roll_admin_active_event_id'] ?? 0));
        $uid = (int)($_SESSION['roll_user_id'] ?? 0);

        $stmtCek = $db->prepare("SELECT id, schedule_timeline_json FROM roll_events WHERE id = ? AND user_id = ? LIMIT 1");
        $stmtCek->execute([$eventId, $uid]);
        $evtRow = $stmtCek->fetch(PDO::FETCH_ASSOC);
        if (!$evtRow) {
            echo json_encode(['success' => false, 'message' => 'Event tidak ditemukan atau akses ditolak.']);
            exit;
        }

        $rawAssignments = $_POST['assignments'] ?? '[]';
        if (is_string($rawAssignments)) {
            $decoded = json_decode($rawAssignments, true);
            $rawAssignments = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($rawAssignments) || empty($rawAssignments)) {
            echo json_encode(['success' => false, 'message' => 'Daftar perubahan nomor lomba kosong.']);
            exit;
        }

        try {
            try { $db->exec("ALTER TABLE roll_events ADD COLUMN schedule_timeline_json LONGTEXT NULL"); } catch (\Throwable $ex) {}

            $stmtIds = $db->prepare("SELECT id FROM roll_event_details WHERE event_id = ?");
            $stmtIds->execute([$eventId]);
            $existingIds = $stmtIds->fetchAll(PDO::FETCH_COLUMN);

            $updates = \App\Helpers\RollScheduleHelper::validateRaceNumberUpdates($existingIds, $rawAssignments);
            if (empty($updates)) {
                echo json_encode(['success' => false, 'message' => 'Tidak ada nomor lomba valid untuk diperbarui.']);
                exit;
            }

            $savedCfg = \App\Helpers\RollScheduleHelper::extractEventScheduleConfig($evtRow['schedule_timeline_json'] ?? null);
            $savedDaySettings = \App\Helpers\RollScheduleHelper::extractEventDaySettings($evtRow['schedule_timeline_json'] ?? null);

            $db->beginTransaction();
            $stmtUpd = $db->prepare("UPDATE roll_event_details SET race_number = ? WHERE id = ? AND event_id = ?");
            foreach ($updates as $cid => $newNumber) {
                $stmtUpd->execute([$newNumber, $cid, $eventId]);
            }
            // Sinkronkan ulang jam jadwal & timeline otomatis mengikuti urutan/hari baru dan pengaturan durasi tersimpan
            $this->computeAndPersistEventSchedule($db, (int)$eventId, $savedDaySettings, $savedCfg, true);
            $db->commit();

            $_SESSION['flash_message'] = count($updates) . ' kelas lomba berhasil diperbarui urutan / harinya dan jam jadwal + Race Book disinkronkan otomatis.';
            $_SESSION['flash_type'] = 'success';

            echo json_encode([
                'success'       => true,
                'updated_count' => count($updates),
                'message'       => $_SESSION['flash_message'],
            ]);
        } catch (\Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }

    public function update_profile() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $db = Database::getInstance()->getConnection();
            $eventId = $_POST['event_id'] ?? 0;
            $uid = $_SESSION['roll_user_id'];
            
            $eventName = $_POST['event_name'] ?? '';
            $eventDateStart = $_POST['event_date_start'] ?? '';
            $eventDateEnd = $_POST['event_date_end'] ?? '';
            $eventLoc = $_POST['event_location'] ?? '';
            $eventCity = $_POST['event_city'] ?? '';
            $raceFormat = $_POST['race_format'] ?? 'SPRINT';
            $status = $_POST['status'] ?? 'Draft';
            $participationType = $_POST['participation_type'] ?? 'club';

            // Verify Ownership
            $stmtCek = $db->prepare("SELECT id, poster_image, sponsor_logos, header_logos FROM roll_events WHERE id = ? AND user_id = ?");
            $stmtCek->execute([$eventId, $uid]);
            $evt = $stmtCek->fetch(PDO::FETCH_ASSOC);
            if (!$evt) {
                $_SESSION['flash_message'] = "Event tidak valid!";
                $_SESSION['flash_type'] = "error";
                header("Location: " . getenv('APP_URL') . "/roll/admin/events");
                exit;
            }

            $posterImage = $evt['poster_image'];
            if (isset($_FILES['poster_image']) && $_FILES['poster_image']['error'] !== UPLOAD_ERR_NO_FILE) {
                try {
                    $posterImage = UploadService::uploadImage($_FILES['poster_image'], 'logos');
                    if (!empty($evt['poster_image'])) UploadService::deleteFile('logos', $evt['poster_image']);
                } catch (\Exception $e) {}
            }

            // Handle Multiple Sponsors
            $sponsorsArray = [];
            if (!empty($evt['sponsor_logos'])) {
                $sponsorsArray = json_decode($evt['sponsor_logos'], true) ?: [];
            }
            if (!empty($_POST['sponsor_order']) && is_array($_POST['sponsor_order'])) {
                $sponsorsArray = self::mergeSponsorOrder($sponsorsArray, $_POST['sponsor_order']);
            }
            file_put_contents(__DIR__ . '/debug_sponsors.txt', print_r($_FILES['sponsors'] ?? 'no sponsors field', true) . "\n", FILE_APPEND);
            if (isset($_FILES['sponsors']) && is_array($_FILES['sponsors']['name'])) {
                $uploadDir = __DIR__ . '/../../../../public/uploads/sponsors/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                for ($i = 0; $i < count($_FILES['sponsors']['name']); $i++) {
                    $err = $_FILES['sponsors']['error'][$i];
                    if ($err === UPLOAD_ERR_OK) {
                        $tmpName = $_FILES['sponsors']['tmp_name'][$i];
                        $baseName = pathinfo((string)$_FILES['sponsors']['name'][$i], PATHINFO_FILENAME);
                        $safeBase = preg_replace("/[^a-zA-Z0-9_-]/", "_", $baseName) ?: 'sponsor';
                        $fileName = time() . '_' . rand(1000, 9999) . '_' . $safeBase . '.png';
                        if (UploadService::normalizeSponsorLogo($tmpName, $uploadDir . $fileName)) {
                            $sponsorsArray[] = 'uploads/sponsors/' . $fileName;
                        } elseif (move_uploaded_file($tmpName, $uploadDir . $fileName)) {
                            $sponsorsArray[] = 'uploads/sponsors/' . $fileName;
                        } else {
                            $_SESSION['flash_message'] = "Gagal memindahkan file upload ke folder tujuan (izin server).";
                            $_SESSION['flash_type'] = "error";
                            header("Location: " . getenv('APP_URL') . "/roll/admin/events/profile?id=" . $eventId);
                            exit;
                        }
                    } elseif ($err !== UPLOAD_ERR_NO_FILE) {
                        $_SESSION['flash_message'] = "Gagal upload sponsor (Error code: " . $err . ").";
                        $_SESSION['flash_type'] = "error";
                        header("Location: " . getenv('APP_URL') . "/roll/admin/events/profile?id=" . $eventId);
                        exit;
                    }
                }
            }
            $sponsorLogosJson = json_encode($sponsorsArray);

            // Handle Structured Header Logos (Left, Center, Right)
            $rawHeader = !empty($evt['header_logos']) ? json_decode($evt['header_logos'], true) : [];
            $headerLogosArray = ['left' => [], 'center' => [], 'right' => []];
            if (isset($rawHeader[0]) && !is_array($rawHeader[0])) {
                $headerLogosArray['left'] = $rawHeader;
            } else {
                $headerLogosArray = array_merge($headerLogosArray, $rawHeader);
            }

            foreach(['left', 'center', 'right'] as $pos) {
                $inputName = "header_logos_$pos";
                if (isset($_FILES[$inputName]) && is_array($_FILES[$inputName]['name'])) {
                    $uploadDir = __DIR__ . '/../../../../public/uploads/logos/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0777, true);
                    }
                    for ($i = 0; $i < count($_FILES[$inputName]['name']); $i++) {
                        if (count($headerLogosArray[$pos]) >= 2) break; // Max 2 logos per position
                        $err = $_FILES[$inputName]['error'][$i];
                        if ($err === UPLOAD_ERR_OK) {
                            $tmpName = $_FILES[$inputName]['tmp_name'][$i];
                            $fileName = time() . "_h_{$pos}_" . rand(1000,9999) . '_' . preg_replace("/[^a-zA-Z0-9.-]/", "_", $_FILES[$inputName]['name'][$i]);
                            if (move_uploaded_file($tmpName, $uploadDir . $fileName)) {
                                $headerLogosArray[$pos][] = 'uploads/logos/' . $fileName;
                            } else {
                                $_SESSION['flash_message'] = "Gagal memindahkan file header ke folder tujuan (izin server).";
                                $_SESSION['flash_type'] = "error";
                                header("Location: " . getenv('APP_URL') . "/roll/admin/events/profile?id=" . $eventId);
                                exit;
                            }
                        } elseif ($err !== UPLOAD_ERR_NO_FILE) {
                            $_SESSION['flash_message'] = "Gagal upload header logo $pos (Error code: " . $err . ").";
                            $_SESSION['flash_type'] = "error";
                            header("Location: " . getenv('APP_URL') . "/roll/admin/events/profile?id=" . $eventId);
                            exit;
                        }
                    }
                }
            }
            $feeSpeed = $_POST['fee_speed'] ?? 400000;
            $feeSpeedExtra = $_POST['fee_speed_extra'] ?? 0;
            $quotaSpeedBasic = (int)($_POST['quota_speed_basic'] ?? 2);

            $feeStandart = $_POST['fee_standart'] ?? 350000;
            $feeStandartExtra = $_POST['fee_standart_extra'] ?? 0;
            $quotaStdBasic = (int)($_POST['quota_std_basic'] ?? 2);

            $feePemula = $_POST['fee_pemula'] ?? 250000;
            $feePemulaExtra = $_POST['fee_pemula_extra'] ?? 0;
            $quotaPemulaBasic = (int)($_POST['quota_pemula_basic'] ?? 2);

            $feeEksebisi = $_POST['fee_eksebisi'] ?? 150000;
            $allowPemulaStandartMix = isset($_POST['allow_pemula_standart_mix']) ? 1 : 0;
            $allowTeamKuMix = isset($_POST['allow_team_ku_mix']) ? 1 : 0;
            $teamPairInti = max(1, (int)($_POST['team_pair_inti'] ?? 2));
            $teamPairCadangan = max(0, (int)($_POST['team_pair_cadangan'] ?? 0));
            $teamTttInti = max(1, (int)($_POST['team_ttt_inti'] ?? 3));
            $teamTttCadangan = max(0, (int)($_POST['team_ttt_cadangan'] ?? 1));
            $teamRelayInti = max(1, (int)($_POST['team_relay_inti'] ?? 3));
            $teamRelayCadangan = max(0, (int)($_POST['team_relay_cadangan'] ?? 1));
            $bankName = $_POST['bank_name'] ?? null;
            $bankAccount = $_POST['bank_account'] ?? null;
            $bankAccountName = $_POST['bank_account_name'] ?? null;
            $contactPhone = $_POST['contact_phone'] ?? null;
            $headerLogosJson = json_encode($headerLogosArray);

            \App\Helpers\RollTeamHelper::ensureColumns($db);

            // Limit & toggle buka/tutup kategori dikelola satu pintu di /roll/admin/events/classes
            $updateProfileSql = "UPDATE roll_events SET event_name=?, event_date_start=?, event_date_end=?, event_location=?, event_city=?, race_format=?, status=?, participation_type=?, fee_speed=?, fee_speed_extra=?, quota_speed_basic=?, fee_standart=?, fee_standart_extra=?, quota_std_basic=?, fee_pemula=?, fee_pemula_extra=?, quota_pemula_basic=?, fee_eksebisi=?, allow_pemula_standart_mix=?, allow_team_ku_mix=?, team_pair_inti=?, team_pair_cadangan=?, team_ttt_inti=?, team_ttt_cadangan=?, team_relay_inti=?, team_relay_cadangan=?, bank_name=?, bank_account=?, bank_account_name=?, contact_phone=?, poster_image=?, sponsor_logos=?, header_logos=? WHERE id=?";
            $updateProfileParams = [$eventName, $eventDateStart, $eventDateEnd, $eventLoc, $eventCity, $raceFormat, $status, $participationType, $feeSpeed, $feeSpeedExtra, $quotaSpeedBasic, $feeStandart, $feeStandartExtra, $quotaStdBasic, $feePemula, $feePemulaExtra, $quotaPemulaBasic, $feeEksebisi, $allowPemulaStandartMix, $allowTeamKuMix, $teamPairInti, $teamPairCadangan, $teamTttInti, $teamTttCadangan, $teamRelayInti, $teamRelayCadangan, $bankName, $bankAccount, $bankAccountName, $contactPhone, $posterImage, $sponsorLogosJson, $headerLogosJson, $eventId];

            try {
                $stmt = $db->prepare($updateProfileSql);
                $stmt->execute($updateProfileParams);
            } catch (\Exception $e) {
                try { $db->exec("ALTER TABLE roll_events ADD COLUMN status ENUM('Draft','Published','Open Registration','Official Registration','Close Registration','Running','Finished') DEFAULT 'Draft'"); } catch (\Exception $ex) {}
                try { $db->exec("ALTER TABLE roll_events MODIFY COLUMN status ENUM('Draft','Published','Open Registration','Official Registration','Close Registration','Running','Finished') DEFAULT 'Draft'"); } catch (\Exception $ex) {}
                try { $db->exec("ALTER TABLE roll_events ADD COLUMN participation_type ENUM('club','school','contingent_province','contingent_city') DEFAULT 'club'"); } catch (\Exception $ex) {}
                try { $db->exec("ALTER TABLE roll_events ADD COLUMN event_city VARCHAR(255) NULL"); } catch (\Exception $ex) {}
                try { $db->exec("ALTER TABLE roll_events ADD COLUMN race_format VARCHAR(50) DEFAULT 'SPRINT'"); } catch (\Exception $ex) {}
                try { $db->exec("ALTER TABLE roll_events ADD COLUMN fee_speed DECIMAL(10,2) DEFAULT 400000"); } catch (\Exception $ex) {}
                try { $db->exec("ALTER TABLE roll_events ADD COLUMN fee_speed_extra DECIMAL(10,2) DEFAULT 0.00 AFTER fee_speed"); } catch (\Exception $ex) {}
                try { $db->exec("ALTER TABLE roll_events ADD COLUMN quota_speed_basic INT DEFAULT 2 AFTER fee_speed_extra"); } catch (\Exception $ex) {}
                try { $db->exec("ALTER TABLE roll_events ADD COLUMN fee_standart DECIMAL(10,2) DEFAULT 350000"); } catch (\Exception $ex) {}
                try { $db->exec("ALTER TABLE roll_events ADD COLUMN fee_standart_extra DECIMAL(10,2) DEFAULT 0.00 AFTER fee_standart"); } catch (\Exception $ex) {}
                try { $db->exec("ALTER TABLE roll_events ADD COLUMN quota_std_basic INT DEFAULT 2 AFTER fee_standart_extra"); } catch (\Exception $ex) {}
                try { $db->exec("ALTER TABLE roll_events ADD COLUMN fee_pemula DECIMAL(10,2) DEFAULT 250000"); } catch (\Exception $ex) {}
                try { $db->exec("ALTER TABLE roll_events ADD COLUMN fee_pemula_extra DECIMAL(10,2) DEFAULT 0.00 AFTER fee_pemula"); } catch (\Exception $ex) {}
                try { $db->exec("ALTER TABLE roll_events ADD COLUMN quota_pemula_basic INT DEFAULT 2 AFTER fee_pemula_extra"); } catch (\Exception $ex) {}
                try { $db->exec("ALTER TABLE roll_events ADD COLUMN fee_eksebisi DECIMAL(10,2) DEFAULT 150000"); } catch (\Exception $ex) {}
                try { $db->exec("ALTER TABLE roll_events ADD COLUMN allow_pemula_standart_mix TINYINT(1) DEFAULT 0"); } catch (\Exception $ex) {}
                \App\Helpers\RollTeamHelper::ensureColumns($db);
                try { $db->exec("ALTER TABLE roll_events ADD COLUMN poster_image VARCHAR(255) NULL"); } catch (\Exception $ex) {}
                try { $db->exec("ALTER TABLE roll_events ADD COLUMN sponsor_logos TEXT NULL"); } catch (\Exception $ex) {}
                try { $db->exec("ALTER TABLE roll_events ADD COLUMN header_logos TEXT NULL"); } catch (\Exception $ex) {}
                
                // Retry after migration
                $stmt = $db->prepare($updateProfileSql);
                $stmt->execute($updateProfileParams);
            }

            $_SESSION['flash_message'] = "Profil Event berhasil diperbarui!";
            $_SESSION['flash_type'] = "success";
            header("Location: " . getenv('APP_URL') . "/roll/admin/events");
            exit;
        }
    }
    public function storeClass() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $db = Database::getInstance()->getConnection();
            $eventId = $_SESSION['roll_admin_active_event_id'] ?? 0;
            $uid = $_SESSION['roll_user_id'];
            
            // Verify Ownership
            $stmtCek = $db->prepare("SELECT id FROM roll_events WHERE id = ? AND user_id = ?");
            $stmtCek->execute([$eventId, $uid]);
            if (!$stmtCek->fetch()) {
                $_SESSION['flash_message'] = "Akses ditolak!";
                $_SESSION['flash_type'] = "error";
                header("Location: " . getenv('APP_URL') . "/roll/admin/events");
                exit;
            }

            $distId = $_POST['distance_id'];
            $agId = $_POST['age_group_id'];
            $catName = $_POST['category_name'];
            $teamSize = (int)($_POST['team_size'] ?? 1);
            $maxLanes = (int)($_POST['max_lanes'] ?? 6);

            // Get distance name
            $d = $db->prepare("SELECT distance_name FROM roll_ref_distances WHERE id = ?");
            $d->execute([$distId]);
            $distName = $d->fetchColumn() ?: '';

            // Find skate_class_id
            $scId = 2; // Standart
            if (strtolower($catName) === 'speed') $scId = 3;
            elseif (strtolower($catName) === 'pemula') $scId = 1;

            // Insert for both Putra and Putri
            $stmtInsert = $db->prepare("INSERT INTO roll_event_details (event_id, skate_class_id, age_group_id, distance_id, gender, race_number, race_time, distance, max_lanes, team_size, result_status) VALUES (?, ?, ?, ?, ?, '', '00:00', ?, ?, ?, 'Draft')");
            $stmtInsert->execute([$eventId, $scId, $agId, $distId, 'Putra', $distName, $maxLanes, $teamSize]);
            $stmtInsert->execute([$eventId, $scId, $agId, $distId, 'Putri', $distName, $maxLanes, $teamSize]);

            $_SESSION['flash_message'] = "Kelas Lomba berhasil ditambahkan!";
            $_SESSION['flash_type'] = "success";
            header("Location: " . getenv('APP_URL') . "/roll/admin/events");
            exit;
        }
    }

    public function delete_class($id) {
        $db = Database::getInstance()->getConnection();
        $uid = $_SESSION['roll_user_id'];

        $stmtCek = $db->prepare("SELECT ed.id FROM roll_event_details ed JOIN roll_events e ON ed.event_id = e.id WHERE ed.id = ? AND e.user_id = ?");
        $stmtCek->execute([$id, $uid]);
        if ($stmtCek->rowCount() > 0) {
            $db->prepare("DELETE FROM roll_event_details WHERE id = ?")->execute([$id]);
            $_SESSION['flash_message'] = "Kelas berhasil dihapus!";
            $_SESSION['flash_type'] = "success";
        } else {
            $_SESSION['flash_message'] = "Gagal menghapus kelas!";
            $_SESSION['flash_type'] = "error";
        }
        header("Location: " . getenv('APP_URL') . "/roll/admin/events");
        exit;
    }
    public function delete_poster() {
        $db = Database::getInstance()->getConnection();
        $eventId = $_GET['id'] ?? 0;
        $uid = $_SESSION['roll_user_id'];
        
        $stmtCek = $db->prepare("SELECT id, poster_image FROM roll_events WHERE id = ? AND user_id = ?");
        $stmtCek->execute([$eventId, $uid]);
        $evt = $stmtCek->fetch(PDO::FETCH_ASSOC);
        
        if ($evt && !empty($evt['poster_image'])) {
            $stmt = $db->prepare("UPDATE roll_events SET poster_image = NULL WHERE id = ?");
            $stmt->execute([$eventId]);
            $_SESSION['flash_message'] = "Poster berhasil dihapus!";
            $_SESSION['flash_type'] = "success";
        }
        header("Location: " . getenv('APP_URL') . "/roll/admin/events");
        exit;
    }

    public function delete_sponsor() {
        $db = Database::getInstance()->getConnection();
        $eventId = $_GET['id'] ?? 0;
        $sponsorFile = $_GET['file'] ?? '';
        $uid = $_SESSION['roll_user_id'];
        
        $stmtCek = $db->prepare("SELECT id, sponsor_logos FROM roll_events WHERE id = ? AND user_id = ?");
        $stmtCek->execute([$eventId, $uid]);
        $evt = $stmtCek->fetch(PDO::FETCH_ASSOC);
        
        if ($evt && !empty($evt['sponsor_logos'])) {
            $sponsors = json_decode($evt['sponsor_logos'], true) ?: [];
            $sponsors = array_filter($sponsors, function($val) use ($sponsorFile) {
                return $val !== $sponsorFile;
            });
            $sponsorsJson = json_encode(array_values($sponsors));
            
            $stmt = $db->prepare("UPDATE roll_events SET sponsor_logos = ? WHERE id = ?");
            $stmt->execute([$sponsorsJson, $eventId]);
            
            // Delete physical file
            $filePath = __DIR__ . '/../../../../public/' . $sponsorFile;
            if (file_exists($filePath) && strpos($sponsorFile, 'uploads/sponsors/') !== false) {
                unlink($filePath);
            }

            $_SESSION['flash_message'] = "Logo sponsor berhasil dihapus!";
            $_SESSION['flash_type'] = "success";
        }
        header("Location: " . getenv('APP_URL') . "/roll/admin/events/profile?id=" . $eventId);
        exit;
    }

    /**
     * Normalkan ulang seluruh logo sponsor event yang sudah ada ke kanvas standar 400x160 PNG (auto-trim margin).
     */
    public function normalize_sponsors() {
        $db = Database::getInstance()->getConnection();
        $eventId = (int)($_GET['id'] ?? 0);
        $uid = (int)($_SESSION['roll_user_id'] ?? 0);

        $stmtCek = $db->prepare("SELECT id, sponsor_logos FROM roll_events WHERE id = ? AND user_id = ?");
        $stmtCek->execute([$eventId, $uid]);
        $evt = $stmtCek->fetch(PDO::FETCH_ASSOC);

        if ($evt && !empty($evt['sponsor_logos'])) {
            $sponsors = json_decode($evt['sponsor_logos'], true) ?: [];
            $publicRoot = realpath(__DIR__ . '/../../../../public') ?: (__DIR__ . '/../../../../public');
            $updated = [];
            $processed = 0;

            foreach ($sponsors as $sp) {
                $rel = ltrim(str_replace('public/', '', (string)$sp), '/');
                $srcPath = $publicRoot . '/' . $rel;
                if (strpos($rel, 'uploads/sponsors/') !== 0 || !is_file($srcPath)) {
                    $updated[] = $sp;
                    continue;
                }
                $newRel = 'uploads/sponsors/' . pathinfo($rel, PATHINFO_FILENAME) . '_std_' . time() . '_' . rand(100, 999) . '.png';
                if (UploadService::normalizeSponsorLogo($srcPath, $publicRoot . '/' . $newRel)) {
                    @unlink($srcPath);
                    $updated[] = $newRel;
                    $processed++;
                } else {
                    $updated[] = $sp;
                }
            }

            $stmt = $db->prepare("UPDATE roll_events SET sponsor_logos = ? WHERE id = ?");
            $stmt->execute([json_encode($updated), $eventId]);

            $_SESSION['flash_message'] = $processed > 0
                ? "$processed logo sponsor berhasil dirapikan dan disamakan ukurannya."
                : "Tidak ada logo sponsor yang perlu diproses.";
            $_SESSION['flash_type'] = "success";
        }
        header("Location: " . getenv('APP_URL') . "/roll/admin/events/profile?id=" . $eventId);
        exit;
    }

    /**
     * Crop manual + opsional auto-trim/normalisasi logo sponsor via modal interaktif di Profil Event.
     */
    public function crop_sponsor() {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Metode tidak valid.']);
            exit;
        }

        $db = Database::getInstance()->getConnection();
        $eventId = (int)($_POST['event_id'] ?? 0);
        $sponsorFile = trim((string)($_POST['file'] ?? ''));
        $uid = (int)($_SESSION['roll_user_id'] ?? 0);

        $stmtCek = $db->prepare("SELECT id, sponsor_logos FROM roll_events WHERE id = ? AND user_id = ?");
        $stmtCek->execute([$eventId, $uid]);
        $evt = $stmtCek->fetch(PDO::FETCH_ASSOC);

        if (!$evt || empty($evt['sponsor_logos'])) {
            echo json_encode(['success' => false, 'message' => 'Event atau sponsor tidak ditemukan.']);
            exit;
        }

        $sponsors = json_decode($evt['sponsor_logos'], true) ?: [];
        $foundIdx = array_search($sponsorFile, $sponsors, true);
        if ($foundIdx === false) {
            echo json_encode(['success' => false, 'message' => 'Logo sponsor tidak terdaftar pada event ini.']);
            exit;
        }

        $rel = ltrim(str_replace('public/', '', $sponsorFile), '/');
        if (strpos($rel, 'uploads/sponsors/') !== 0) {
            echo json_encode(['success' => false, 'message' => 'Path file tidak diizinkan.']);
            exit;
        }

        $publicRoot = realpath(__DIR__ . '/../../../../public') ?: (__DIR__ . '/../../../../public');
        $srcPath = $publicRoot . '/' . $rel;
        if (!is_file($srcPath)) {
            echo json_encode(['success' => false, 'message' => 'File fisik sponsor tidak ditemukan.']);
            exit;
        }

        $cropRect = [
            'x' => (int)($_POST['crop_x'] ?? 0),
            'y' => (int)($_POST['crop_y'] ?? 0),
            'w' => (int)($_POST['crop_w'] ?? 0),
            'h' => (int)($_POST['crop_h'] ?? 0),
        ];
        $fitCanvas = !empty($_POST['fit_canvas']);
        $autoTrim = !empty($_POST['auto_trim']);

        $newRel = 'uploads/sponsors/' . pathinfo($rel, PATHINFO_FILENAME) . '_crop_' . time() . '.png';
        $ok = UploadService::normalizeSponsorLogo($srcPath, $publicRoot . '/' . $newRel, 400, 160, $cropRect, $autoTrim, $fitCanvas);
        if (!$ok) {
            echo json_encode(['success' => false, 'message' => 'Gagal memproses crop gambar.']);
            exit;
        }

        if ($srcPath !== ($publicRoot . '/' . $newRel)) {
            @unlink($srcPath);
        }
        $sponsors[$foundIdx] = $newRel;
        $stmtUpd = $db->prepare("UPDATE roll_events SET sponsor_logos = ? WHERE id = ?");
        $stmtUpd->execute([json_encode(array_values($sponsors)), $eventId]);

        echo json_encode([
            'success' => true,
            'file'    => $newRel,
            'url'     => rtrim((string)getenv('APP_URL'), '/') . '/' . $newRel,
        ]);
        exit;
    }

    /**
     * Gabungkan urutan sponsor baru dari UI dengan daftar sponsor valid di DB tanpa menghilangkan item.
     */
    public static function mergeSponsorOrder(array $existing, array $requestedOrder): array {
        $pool = array_values(array_map('strval', $existing));
        $reordered = [];

        foreach ($requestedOrder as $candidate) {
            $val = (string)$candidate;
            $idx = array_search($val, $pool, true);
            if ($idx !== false) {
                $reordered[] = $pool[$idx];
                unset($pool[$idx]);
            }
        }

        foreach ($pool as $remaining) {
            $reordered[] = $remaining;
        }

        return $reordered;
    }

    /**
     * Simpan urutan tampil logo sponsor (kiri -> kanan) via drag-and-drop atau tombol geser.
     */
    public function reorder_sponsors() {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Metode tidak valid.']);
            exit;
        }

        $db = Database::getInstance()->getConnection();
        $eventId = (int)($_POST['event_id'] ?? 0);
        $uid = (int)($_SESSION['roll_user_id'] ?? 0);

        $rawOrder = $_POST['order'] ?? [];
        if (is_string($rawOrder)) {
            $decoded = json_decode($rawOrder, true);
            $rawOrder = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($rawOrder)) {
            echo json_encode(['success' => false, 'message' => 'Format urutan tidak valid.']);
            exit;
        }

        $stmtCek = $db->prepare("SELECT id, sponsor_logos FROM roll_events WHERE id = ? AND user_id = ?");
        $stmtCek->execute([$eventId, $uid]);
        $evt = $stmtCek->fetch(PDO::FETCH_ASSOC);

        if (!$evt) {
            echo json_encode(['success' => false, 'message' => 'Event tidak ditemukan.']);
            exit;
        }

        $existing = !empty($evt['sponsor_logos']) ? (json_decode($evt['sponsor_logos'], true) ?: []) : [];
        $updated = self::mergeSponsorOrder($existing, $rawOrder);

        $stmtUpd = $db->prepare("UPDATE roll_events SET sponsor_logos = ? WHERE id = ?");
        $stmtUpd->execute([json_encode($updated), $eventId]);

        echo json_encode(['success' => true, 'sponsors' => $updated]);
        exit;
    }

    public function delete_header_logo() {
        $db = Database::getInstance()->getConnection();
        $eventId = $_GET['id'] ?? 0;
        $fileToRemove = $_GET['file'] ?? '';
        $pos = $_GET['pos'] ?? '';
        $uid = $_SESSION['roll_user_id'];
        
        $stmtCek = $db->prepare("SELECT id, header_logos FROM roll_events WHERE id = ? AND user_id = ?");
        $stmtCek->execute([$eventId, $uid]);
        if ($stmtCek->rowCount() > 0) {
            $row = $stmtCek->fetch(PDO::FETCH_ASSOC);
            $rawHeader = !empty($row['header_logos']) ? json_decode($row['header_logos'], true) : [];
            
            $headerLogos = ['left' => [], 'center' => [], 'right' => []];
            if (isset($rawHeader[0]) && !is_array($rawHeader[0])) {
                $headerLogos['left'] = $rawHeader;
            } else {
                $headerLogos = array_merge($headerLogos, $rawHeader);
            }

            if ($pos && isset($headerLogos[$pos])) {
                $headerLogos[$pos] = array_values(array_filter($headerLogos[$pos], function($f) use ($fileToRemove) {
                    return $f !== $fileToRemove;
                }));
            } else {
                // Fallback: search all positions
                foreach(['left', 'center', 'right'] as $p) {
                    $headerLogos[$p] = array_values(array_filter($headerLogos[$p], function($f) use ($fileToRemove) {
                        return $f !== $fileToRemove;
                    }));
                }
            }

            $newJson = json_encode($headerLogos);
            
            $stmtUpdate = $db->prepare("UPDATE roll_events SET header_logos = ? WHERE id = ?");
            $stmtUpdate->execute([$newJson, $eventId]);

            $uploadDir = __DIR__ . '/../../../../public/';
            $filePath = $uploadDir . ltrim($fileToRemove, '/');
            if (file_exists($filePath) && strpos($filePath, 'uploads/') !== false) {
                @unlink($filePath);
            }
            
            $_SESSION['flash_message'] = "Logo header berhasil dihapus!";
            $_SESSION['flash_type'] = "success";
        }
        
        header("Location: " . getenv('APP_URL') . "/roll/admin/events/profile?id=" . $eventId);
        exit;
    }

    public function saveMatrix() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $db = Database::getInstance()->getConnection();
            $eventId = $_POST['event_id'] ?? 0;
            $uid = $_SESSION['roll_user_id'];

            // Verify Ownership
            $stmtCek = $db->prepare("SELECT id FROM roll_events WHERE id = ? AND user_id = ?");
            $stmtCek->execute([$eventId, $uid]);
            if (!$stmtCek->fetch()) {
                $_SESSION['flash_message'] = "Akses ditolak!";
                $_SESSION['flash_type'] = "error";
                header("Location: " . getenv('APP_URL') . "/roll/admin/events");
                exit;
            }

            $matrix = $_POST['matrix'] ?? [];

            // Update limits
            $ls_ind = (int)($_POST['limit_speed_ind'] ?? 2);
            $ls_team = (int)($_POST['limit_speed_team'] ?? 1);
            $lst_ind = (int)($_POST['limit_std_ind'] ?? 2);
            $lst_team = (int)($_POST['limit_std_team'] ?? 1);
            $lp_ind = (int)($_POST['limit_pemula_ind'] ?? 2);
            $lp_team = (int)($_POST['limit_pemula_team'] ?? 1);
            
            $iso = (int)($_POST['is_speed_open'] ?? 0);
            $isto = (int)($_POST['is_std_open'] ?? 0);
            $ipo = (int)($_POST['is_pemula_open'] ?? 0);

            $stmtUpdateLimits = $db->prepare("UPDATE roll_events SET limit_speed_ind=?, limit_speed_team=?, limit_std_ind=?, limit_std_team=?, limit_pemula_ind=?, limit_pemula_team=?, is_speed_open=?, is_std_open=?, is_pemula_open=? WHERE id=?");
            $stmtUpdateLimits->execute([$ls_ind, $ls_team, $lst_ind, $lst_team, $lp_ind, $lp_team, $iso, $isto, $ipo, $eventId]);

            // Fetch distances
            $dists = [];
            foreach($db->query("SELECT id, distance_name FROM roll_ref_distances")->fetchAll() as $d) {
                $dists[$d['id']] = $d['distance_name'];
            }

            // Get existing classes
            $existing = $db->prepare("SELECT id, skate_class_id, age_group_id, distance_id, gender, category_name FROM roll_event_details WHERE event_id = ?");
            $existing->execute([$eventId]);
            $currentClasses = $existing->fetchAll(PDO::FETCH_ASSOC);

            $keptIds = [];

            // Prepare statements
            $stmtUpdate = $db->prepare("UPDATE roll_event_details SET race_number = ?, distance = ? WHERE id = ?");
            $stmtInsert = $db->prepare("INSERT INTO roll_event_details (event_id, skate_class_id, age_group_id, distance_id, gender, race_number, race_time, distance, max_lanes, result_status) VALUES (?, ?, ?, ?, ?, ?, '00:00', ?, 6, 'Draft')");
            
            $stmtUpdateEx = $db->prepare("UPDATE roll_event_details SET race_number = ?, distance = ? WHERE id = ?");
            $stmtInsertEx = $db->prepare("INSERT INTO roll_event_details (event_id, skate_class_id, age_group_id, distance_id, gender, race_number, race_time, distance, max_lanes, result_status, category_name) VALUES (?, ?, ?, ?, ?, ?, '00:00', ?, 6, 'Draft', 'EKSEBISI')");

            foreach ($matrix as $sc_id => $ag_data) {
                foreach ($ag_data as $ag_id => $dist_data) {
                    foreach ($dist_data as $dist_id => $race_number) {
                        $race_number = trim($race_number);
                        if ($race_number === '') continue;

                        $is_exhibition = false;
                        if (strpos($race_number, '#') !== false) {
                            $is_exhibition = true;
                            $race_number = str_replace('#', '', $race_number);
                        }

                        $distName = $dists[$dist_id] ?? '';

                        // Create for both Putra and Putri
                        foreach (['Putra', 'Putri'] as $gender) {
                            $foundNormalId = null;
                            $foundExhibitionId = null;
                            foreach ($currentClasses as $c) {
                                if ($c['skate_class_id'] == $sc_id && $c['age_group_id'] == $ag_id && $c['distance_id'] == $dist_id && $c['gender'] == $gender) {
                                    if (($c['category_name'] ?? '') === 'EKSEBISI') {
                                        $foundExhibitionId = $c['id'];
                                    } else {
                                        $foundNormalId = $c['id'];
                                    }
                                }
                            }

                            // 1. Process Normal Class
                            if ($foundNormalId) {
                                $stmtUpdate->execute([$race_number, $distName, $foundNormalId]);
                                $keptIds[] = $foundNormalId;
                            } else {
                                $stmtInsert->execute([$eventId, $sc_id, $ag_id, $dist_id, $gender, $race_number, $distName]);
                            }

                            // 2. Process Exhibition Class
                            if ($is_exhibition) {
                                $exhibitionDistName = $distName . ' (EKSEBISI)';
                                if ($foundExhibitionId) {
                                    $stmtUpdateEx->execute([$race_number, $exhibitionDistName, $foundExhibitionId]);
                                    $keptIds[] = $foundExhibitionId;
                                } else {
                                    $stmtInsertEx->execute([$eventId, $sc_id, $ag_id, $dist_id, $gender, $race_number, $exhibitionDistName]);
                                }
                            }
                        }
                    }
                }
            }

            // Delete classes that are no longer in the matrix
            if (!empty($currentClasses)) {
                $toDelete = [];
                foreach ($currentClasses as $c) {
                    if (!in_array($c['id'], $keptIds)) {
                        $toDelete[] = $c['id'];
                    }
                }
                if (!empty($toDelete)) {
                    $placeholders = implode(',', array_fill(0, count($toDelete), '?'));
                    $stmtDel = $db->prepare("DELETE FROM roll_event_details WHERE id IN ($placeholders)");
                    $stmtDel->execute($toDelete);
                }
            }

            $_SESSION['flash_message'] = "Matriks Kelas Lomba berhasil disimpan!";
            $_SESSION['flash_type'] = "success";
            header("Location: " . getenv('APP_URL') . "/roll/admin/events/classes?id=" . $eventId);
            exit;
        }
    }

    public function bulk_update_schedule() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $db = Database::getInstance()->getConnection();
            $eventId = $_POST['event_id'] ?? 0;
            $uid = $_SESSION['roll_user_id'];

            // Verify Ownership
            $stmtCek = $db->prepare("SELECT id FROM roll_events WHERE id = ? AND user_id = ?");
            $stmtCek->execute([$eventId, $uid]);
            if (!$stmtCek->fetch()) {
                $_SESSION['flash_message'] = "Akses ditolak!";
                $_SESSION['flash_type'] = "error";
                header("Location: " . getenv('APP_URL') . "/roll/admin/events");
                exit;
            }

            $classIds = $_POST['class_ids'] ?? [];
            $raceNumbers = $_POST['race_numbers'] ?? [];
            $raceTimes = $_POST['race_times'] ?? [];
            $ageGroupIds = $_POST['age_group_ids'] ?? [];
            $distanceIds = $_POST['distance_ids'] ?? [];
            $skateClassIds = $_POST['skate_class_ids'] ?? [];
            $genders = $_POST['genders'] ?? [];
            $maxLanes = $_POST['max_lanes'] ?? [];

            if (!empty($raceNumbers)) {
                $stmtUpdate = $db->prepare("UPDATE roll_event_details SET race_number = ?, race_time = ?, age_group_id = ?, distance_id = ?, skate_class_id = ?, gender = ?, distance = ?, max_lanes = ? WHERE id = ? AND event_id = ?");
                $stmtInsert = $db->prepare("INSERT INTO roll_event_details (event_id, distance_id, age_group_id, skate_class_id, gender, race_number, race_time, distance, max_lanes, result_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Draft')");
                
                // Fetch Distances and Age Groups for validation
                $dists = []; $ags = []; $rollers = [];
                $resD = $db->query("SELECT id, distance_name FROM roll_ref_distances")->fetchAll(PDO::FETCH_ASSOC);
                $resA = $db->query("SELECT id, group_name FROM roll_ref_age_groups")->fetchAll(PDO::FETCH_ASSOC);
                $resR = $db->query("SELECT id, class_name FROM roll_ref_skate_classes")->fetchAll(PDO::FETCH_ASSOC);
                foreach($resD as $r) $dists[$r['id']] = $r['distance_name'];
                foreach($resA as $r) $ags[$r['id']] = $r['group_name'];
                foreach($resR as $r) $rollers[$r['id']] = $r['class_name'];

                $valid = true;
                foreach ($raceNumbers as $i => $rn) {
                    $cid = $classIds[$i] ?? null;
                    $rt = $raceTimes[$i] ?? null;
                    $ag = !empty($ageGroupIds[$i]) ? $ageGroupIds[$i] : null;
                    $di = !empty($distanceIds[$i]) ? $distanceIds[$i] : null;
                    $sc = !empty($skateClassIds[$i]) ? $skateClassIds[$i] : null;
                    $gn = $genders[$i] ?? null;
                    $ml = !empty($maxLanes[$i]) ? (int)$maxLanes[$i] : 6;
                    
                    if (empty($rn) || empty($rt)) {
                        $valid = false;
                        $_SESSION['flash_message'] = "Nomor lomba dan jam acara tidak boleh kosong!";
                        break;
                    }
                    
                    $distNameOriginal = isset($dists[$di]) ? $dists[$di] : '';
                    $distName = strtoupper($distNameOriginal);
                    $agName = isset($ags[$ag]) ? strtoupper($ags[$ag]) : '';
                    $rollerName = isset($rollers[$sc]) ? strtoupper($rollers[$sc]) : '';
                    
                    $isSpeed = strpos($rollerName, 'SPEED') !== false;
                    $isSenior = strpos($agName, 'SENIOR') !== false;
                    $isJunior = strpos($agName, 'JUNIOR') !== false;

                    if (strpos($distName, 'ITT 100') !== false && (!$isSenior || !$isSpeed)) {
                        $valid = false;
                        $_SESSION['flash_message'] = "ITT 100m hanya diperbolehkan untuk kategori Speed Kelompok Umur Senior!";
                        break;
                    }
                    
                    // Relaxed backend check to rely mostly on frontend, but keeping strict ITT rule.
                    
                    if ($valid) {
                        if (!empty($cid)) {
                            $stmtUpdate->execute([$rn, $rt, $ag, $di, $sc, $gn, $distNameOriginal, $ml, $cid, $eventId]);
                        } else {
                            $stmtInsert->execute([$eventId, $di, $ag, $sc, $gn, $rn, $rt, $distNameOriginal, $ml]);
                        }
                    }
                }
                
                if ($valid) {
                    $_SESSION['flash_message'] = "Jadwal dan Kelas Lomba berhasil disimpan!";
                    $_SESSION['flash_type'] = "success";
                } else {
                    $_SESSION['flash_type'] = "error";
                }
            }
            header("Location: " . getenv('APP_URL') . "/roll/admin/events");
            exit;
        }
    }

    public function print_schedule() {
        $db = Database::getInstance()->getConnection();
        $eventId = $_SESSION['roll_admin_active_event_id'] ?? 0;
        
        if ($eventId == 0) {
            die("Event not selected.");
        }

        $stmtEvt = $db->prepare("SELECT * FROM roll_events WHERE id = ?");
        $stmtEvt->execute([$eventId]);
        $event = $stmtEvt->fetch(PDO::FETCH_ASSOC);

        $stmtClass = $db->prepare("SELECT ed.*, d.distance_name, a.group_name, sc.class_name as roller_name
                                   FROM roll_event_details ed 
                                   LEFT JOIN roll_ref_distances d ON ed.distance_id = d.id 
                                   LEFT JOIN roll_ref_age_groups a ON ed.age_group_id = a.id 
                                   LEFT JOIN roll_ref_skate_classes sc ON ed.skate_class_id = sc.id
                                   WHERE ed.event_id = ?
                                   ORDER BY CAST(ed.race_number AS UNSIGNED) ASC, ed.race_number ASC, ed.gender DESC, a.id ASC");
        $stmtClass->execute([$eventId]);
        $classes = $stmtClass->fetchAll(PDO::FETCH_ASSOC);

        return $this->view('roll/admin/event_profile/print_schedule', [
            'event' => $event,
            'classes' => $classes
        ]);
    }
    public function saveLandingPage() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: " . getenv('APP_URL') . "/roll/admin/events/profile");
            exit;
        }

        $db = Database::getInstance()->getConnection();
        $event_id = $_POST['event_id'] ?? 0;
        $slug = preg_replace('/[^a-z0-9-]/', '', strtolower($_POST['slug'] ?? ''));
        
        if (!$event_id || !$slug) {
            $_SESSION['flash_message'] = "Event ID atau Slug tidak valid!";
            $_SESSION['flash_type'] = "error";
            header("Location: " . getenv('APP_URL') . "/roll/admin/events/profile?id=" . $event_id);
            exit;
        }

        $hero_title = $_POST['hero_title'] ?? '';
        $hero_subtitle = $_POST['hero_subtitle'] ?? '';
        $about_text = $_POST['about_text'] ?? '';
        $contact_whatsapp = $_POST['contact_whatsapp'] ?? '';
        $contact_email = $_POST['contact_email'] ?? '';
        $theme_color = $_POST['theme_color'] ?? '#2563eb';
        $status = $_POST['status'] ?? 'Draft';

        // Check if slug is used by other event
        $stmtCheck = $db->prepare("SELECT id, logo_image, hero_image, juknis_pdf, promo_image FROM roll_event_landing_pages WHERE slug = ? AND event_id != ?");
        $stmtCheck->execute([$slug, $event_id]);
        if ($stmtCheck->fetchColumn()) {
            $_SESSION['flash_message'] = "Slug '{$slug}' sudah digunakan event lain!";
            $_SESSION['flash_type'] = "error";
            header("Location: " . getenv('APP_URL') . "/roll/admin/events/profile?id=" . $event_id);
            exit;
        }

        // Get existing data to keep old files if not uploaded
        $stmtExist = $db->prepare("SELECT * FROM roll_event_landing_pages WHERE event_id = ?");
        $stmtExist->execute([$event_id]);
        $existing = $stmtExist->fetch(PDO::FETCH_ASSOC) ?: [];

        $logo_image = $existing['logo_image'] ?? null;
        $hero_slider_images = $existing['hero_slider_images'] ?? null;
        $juknis_pdf = $existing['juknis_pdf'] ?? null;
        $promo_image = $existing['promo_image'] ?? null;
        $contact_instagram = $_POST['contact_instagram'] ?? '';

        $uploadDir = __DIR__ . '/../../../../public/uploads/landing/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        // Handle Deletions
        if (!empty($_POST['delete_logo'])) {
            if ($logo_image && file_exists($uploadDir . $logo_image)) unlink($uploadDir . $logo_image);
            $logo_image = null;
        }
        if (!empty($_POST['delete_hero_slider'])) {
            if ($hero_slider_images) {
                $sliders = json_decode($hero_slider_images, true) ?: [];
                foreach ($sliders as $img) {
                    if (file_exists($uploadDir . $img)) unlink($uploadDir . $img);
                }
            }
            $hero_slider_images = null;
        }
        if (!empty($_POST['delete_juknis'])) {
            if ($juknis_pdf && file_exists($uploadDir . $juknis_pdf)) unlink($uploadDir . $juknis_pdf);
            $juknis_pdf = null;
        }
        if (!empty($_POST['delete_promo'])) {
            if ($promo_image && file_exists($uploadDir . $promo_image)) unlink($uploadDir . $promo_image);
            $promo_image = null;
        }

        // Handle File Uploads
        $allowedImageTypes = ['image/jpeg', 'image/png', 'image/webp'];
        $allowedPdfTypes = ['application/pdf'];
        $maxFileSize = 2 * 1024 * 1024; // 2MB max per file to prevent server hang

        if (isset($_FILES['logo_image']) && $_FILES['logo_image']['error'] === UPLOAD_ERR_OK) {
            if (in_array($_FILES['logo_image']['type'], $allowedImageTypes) && $_FILES['logo_image']['size'] <= $maxFileSize) {
                $ext = pathinfo($_FILES['logo_image']['name'], PATHINFO_EXTENSION);
                $logo_image = 'logo_' . $event_id . '_' . time() . '.' . $ext;
                move_uploaded_file($_FILES['logo_image']['tmp_name'], $uploadDir . $logo_image);
            }
        }
        
        // Handle Multiple Hero Slider Images
        if (isset($_FILES['hero_slider']) && is_array($_FILES['hero_slider']['name'])) {
            $sliderImages = [];
            if (!empty($existing['hero_slider_images'])) {
                $sliderImages = json_decode($existing['hero_slider_images'], true) ?: [];
            }
            
            $fileCount = count($_FILES['hero_slider']['name']);
            $hasNewUploads = false;
            
            for ($i = 0; $i < $fileCount; $i++) {
                if ($_FILES['hero_slider']['error'][$i] === UPLOAD_ERR_OK) {
                    if (in_array($_FILES['hero_slider']['type'][$i], $allowedImageTypes) && $_FILES['hero_slider']['size'][$i] <= $maxFileSize) {
                        $ext = pathinfo($_FILES['hero_slider']['name'][$i], PATHINFO_EXTENSION);
                        $newName = 'hero_slide_' . $event_id . '_' . time() . '_' . $i . '.' . $ext;
                        if (move_uploaded_file($_FILES['hero_slider']['tmp_name'][$i], $uploadDir . $newName)) {
                            $sliderImages[] = $newName;
                            $hasNewUploads = true;
                        }
                    }
                }
            }
            if ($hasNewUploads) {
                $hero_slider_images = json_encode($sliderImages);
            }
        }

        if (isset($_FILES['promo_image']) && $_FILES['promo_image']['error'] === UPLOAD_ERR_OK) {
            if (in_array($_FILES['promo_image']['type'], $allowedImageTypes) && $_FILES['promo_image']['size'] <= $maxFileSize) {
                $ext = pathinfo($_FILES['promo_image']['name'], PATHINFO_EXTENSION);
                $promo_image = 'promo_' . $event_id . '_' . time() . '.' . $ext;
                move_uploaded_file($_FILES['promo_image']['tmp_name'], $uploadDir . $promo_image);
            }
        }
        if (isset($_FILES['juknis_pdf']) && $_FILES['juknis_pdf']['error'] === UPLOAD_ERR_OK) {
            if (in_array($_FILES['juknis_pdf']['type'], $allowedPdfTypes) && $_FILES['juknis_pdf']['size'] <= 5 * 1024 * 1024) { // PDF 5MB
                $ext = pathinfo($_FILES['juknis_pdf']['name'], PATHINFO_EXTENSION);
                $juknis_pdf = 'juknis_' . $event_id . '_' . time() . '.' . $ext;
                move_uploaded_file($_FILES['juknis_pdf']['tmp_name'], $uploadDir . $juknis_pdf);
            }
        }

        // Upsert
        try {
            if ($existing) {
                $stmtUpdate = $db->prepare("UPDATE roll_event_landing_pages SET slug=?, hero_title=?, hero_subtitle=?, about_text=?, contact_whatsapp=?, contact_email=?, contact_instagram=?, theme_color=?, status=?, logo_image=?, hero_slider_images=?, juknis_pdf=?, promo_image=? WHERE event_id=?");
                $stmtUpdate->execute([$slug, $hero_title, $hero_subtitle, $about_text, $contact_whatsapp, $contact_email, $contact_instagram, $theme_color, $status, $logo_image, $hero_slider_images, $juknis_pdf, $promo_image, $event_id]);
            } else {
                $stmtInsert = $db->prepare("INSERT INTO roll_event_landing_pages (event_id, slug, hero_title, hero_subtitle, about_text, contact_whatsapp, contact_email, contact_instagram, theme_color, status, logo_image, hero_slider_images, juknis_pdf, promo_image) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmtInsert->execute([$event_id, $slug, $hero_title, $hero_subtitle, $about_text, $contact_whatsapp, $contact_email, $contact_instagram, $theme_color, $status, $logo_image, $hero_slider_images, $juknis_pdf, $promo_image]);
            }

            $_SESSION['flash_message'] = "Landing Page berhasil disimpan!";
            $_SESSION['flash_type'] = "success";
        } catch (\PDOException $e) {
            $_SESSION['flash_message'] = "Gagal menyimpan: Pastikan Anda telah menjalankan skrip migrate_landing.php! (" . $e->getMessage() . ")";
            $_SESSION['flash_type'] = "error";
        }

        header("Location: " . getenv('APP_URL') . "/roll/admin/events/profile?id=" . $event_id);
        exit;
    }
}
