<?php

namespace App\Roll\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use PDO;

class RollPelotonController extends Controller {

    // ponytail: hardcoded lookup — extend this array when new distances are added
    private static $STARTING_LIST_DISTANCES = [
        // Endurance / Mass Start (langsung final)
        '3000m Eliminasi', '5000m Eliminasi', '10.000m Eliminasi',
        '5000m PTP', '3000m PTP',
        // Time Trial
        'DTT 200m'
    ];

    private static $TIME_TRIAL_DISTANCES = ['DTT 200m'];

    public static function resolveGenderButtonLabel(?string $rawGender): string {
        $norm = \App\Helpers\DateHelper::normalizeClassGender($rawGender);
        if ($norm === 'putra') return 'Pa';
        if ($norm === 'putri') return 'Pi';
        return 'Pa & Pi';
    }

    public static function appendClassGenderMapping(array &$group, int $classId, ?string $rawGender): void {
        $gLabel = self::resolveGenderButtonLabel($rawGender);
        $order = ['Pa' => 1, 'Pi' => 2, 'Pa & Pi' => 3];
        if (!isset($group['class_genders'])) {
            $group['class_genders'] = [];
        }
        $group['classes'][] = $classId;
        $group['class_genders'][$classId] = $gLabel;
        if (!in_array($gLabel, $group['genders'], true)) {
            $group['genders'][] = $gLabel;
        }
        usort($group['classes'], static function ($a, $b) use ($group, $order): int {
            $la = $order[$group['class_genders'][$a] ?? 'Pa & Pi'] ?? 9;
            $lb = $order[$group['class_genders'][$b] ?? 'Pa & Pi'] ?? 9;
            return $la !== $lb ? ($la <=> $lb) : ((int)$a <=> (int)$b);
        });
        usort($group['genders'], static fn($a, $b) => ($order[$a] ?? 9) <=> ($order[$b] ?? 9));
    }

    /**
     * Menentukan mekanisme lomba berdasarkan distance_name & konfigurasi DTT 200m.
     * @param array $dttOpts ['class_info' => array, 'event_cfg' => array, 'paid_units' => int]
     * @return array ['mechanism' => 'heat'|'starting_list', 'race_type' => 'sprint'|'endurance'|'time_trial']
     */
    public static function getMechanism(string $distanceName, string $rollerName = '', array $dttOpts = []): array {
        // Pemula 300m mengikuti sistem heat 300m sama seperti kategori lain; jarak Pemula lainnya (50/100/200m) starting list
        if (stripos($rollerName, 'Pemula') !== false && stripos($distanceName, '300') === false) {
            return ['mechanism' => 'starting_list', 'race_type' => 'endurance'];
        }
        $isDtt = in_array($distanceName, self::$TIME_TRIAL_DISTANCES) || \App\Helpers\RollScheduleHelper::isDttClass($distanceName);
        $isRelay = \App\Helpers\RollScheduleHelper::isRelayClass($distanceName);
        if ($isDtt || $isRelay) {
            $classInfo = is_array($dttOpts['class_info'] ?? null) ? $dttOpts['class_info'] : [];
            $classInfo['distance_name'] = $classInfo['distance_name'] ?? $distanceName;
            $classInfo['roller_name'] = $classInfo['roller_name'] ?? $rollerName;
            $eventCfg = is_array($dttOpts['event_cfg'] ?? null) ? $dttOpts['event_cfg'] : [];
            $paidUnits = (int)($dttOpts['paid_units'] ?? 0);

            $mech = \App\Helpers\RollScheduleHelper::shouldHavePreliminary($classInfo, $paidUnits, $eventCfg)
                ? 'heat'
                : 'starting_list';
            return ['mechanism' => $mech, 'race_type' => $isDtt ? 'time_trial' : 'endurance'];
        }
        if (in_array($distanceName, self::$STARTING_LIST_DISTANCES)) {
            return ['mechanism' => 'starting_list', 'race_type' => 'endurance'];
        }
        return ['mechanism' => 'heat', 'race_type' => 'sprint'];
    }

    public static function getDefaultMaxLanes(string $distanceName, string $rollerName = ''): int {
        $dist = strtolower($distanceName);
        
        if (strpos($dist, 'dtt') !== false) return 2;
        if (strpos($dist, '1000') !== false) return 8;
        if (strpos($dist, 'pair') !== false) return 4;
        if (strpos($dist, 'relay') !== false) return 4;
        if (strpos($dist, '500') !== false) return 6;
        if (strpos($dist, '300') !== false) return 6;
        
        return 6;
    }

    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            header("Location: " . getenv('APP_URL') . "/roll/login");
            exit;
        }
    }

    public function global() {
        $db = Database::getInstance()->getConnection();
        
        try { $db->exec("ALTER TABLE roll_event_details ADD COLUMN custom_name VARCHAR(255) NULL"); } catch (\Exception $e) {}
        
        $eventId = $_SESSION['roll_admin_active_event_id'] ?? 0;

        if ($eventId == 0) {
            $_SESSION['flash_message'] = "Pilih Event terlebih dahulu!";
            $_SESSION['flash_type'] = "warning";
            header("Location: " . getenv('APP_URL') . "/roll/admin/dashboard");
            exit;
        }

        // Statistik: total atlet lunas
        $stmt = $db->prepare("
            SELECT COUNT(DISTINCT e.skater_id) 
            FROM roll_entries e
            JOIN roll_skaters s ON e.skater_id = s.id
            LEFT JOIN roll_payments pay ON pay.club_id = s.club_id AND pay.event_id = e.event_id AND (e.is_manual = 0 OR e.is_manual IS NULL)
            LEFT JOIN roll_manual_payments mpay ON mpay.invoice_code = e.manual_invoice_code AND e.is_manual = 1
            WHERE e.event_id = ? AND (pay.status = 'Paid' OR mpay.status = 'Paid')
        ");
        $stmt->execute([$eventId]);
        $totalPaidAthletes = (int)$stmt->fetchColumn();

        // Statistik: total kelas lomba
        $stmt2 = $db->prepare("SELECT COUNT(*) FROM roll_event_details WHERE event_id = ?");
        $stmt2->execute([$eventId]);
        $totalClasses = (int)$stmt2->fetchColumn();

        // Cek apakah sudah ada data peloton (sudah pernah generate)
        $stmt3 = $db->prepare("SELECT COUNT(*) FROM roll_pelotons WHERE event_id = ?");
        $stmt3->execute([$eventId]);
        $hasGenerated = (int)$stmt3->fetchColumn() > 0;

        // Ambil daftar kelas untuk ditampilkan di bagian Generate Seri (dikelompokkan per kategori alat)
        \App\Helpers\RollScheduleHelper::ensureDttColumns($db);
        $stmtClasses = $db->prepare("
            SELECT ed.id as class_id, ed.race_number, ed.category_name, d.distance_name, a.group_name, ed.custom_name, sc.class_name as roller_name, ed.gender, ed.max_lanes,
                   ed.dtt_mode, ed.dtt_final_quota,
            (SELECT COUNT(*) FROM roll_entries e 
             JOIN roll_skaters s ON e.skater_id = s.id
             LEFT JOIN roll_payments pay ON pay.club_id = s.club_id AND pay.event_id = e.event_id AND (e.is_manual = 0 OR e.is_manual IS NULL)
             LEFT JOIN roll_manual_payments mpay ON mpay.invoice_code = e.manual_invoice_code AND e.is_manual = 1
             WHERE e.race_class_id = ed.id AND (pay.status = 'Paid' OR mpay.status = 'Paid')) as total_entries,
            (SELECT COUNT(*) FROM roll_entries e 
             JOIN roll_skaters s ON e.skater_id = s.id
             LEFT JOIN roll_payments pay ON pay.club_id = s.club_id AND pay.event_id = e.event_id AND (e.is_manual = 0 OR e.is_manual IS NULL)
             LEFT JOIN roll_manual_payments mpay ON mpay.invoice_code = e.manual_invoice_code AND e.is_manual = 1
             WHERE e.race_class_id = ed.id AND (pay.status = 'Paid' OR mpay.status = 'Paid') AND s.gender IN ('M', 'Male', 'L', 'Man', 'Putra', 'Pa')) as total_pa_entries,
            (SELECT COUNT(*) FROM roll_entries e 
             JOIN roll_skaters s ON e.skater_id = s.id
             LEFT JOIN roll_payments pay ON pay.club_id = s.club_id AND pay.event_id = e.event_id AND (e.is_manual = 0 OR e.is_manual IS NULL)
             LEFT JOIN roll_manual_payments mpay ON mpay.invoice_code = e.manual_invoice_code AND e.is_manual = 1
             WHERE e.race_class_id = ed.id AND (pay.status = 'Paid' OR mpay.status = 'Paid') AND s.gender IN ('F', 'Female', 'P', 'Woman', 'Putri', 'Pi')) as total_pi_entries
            FROM roll_event_details ed 
            LEFT JOIN roll_ref_distances d ON ed.distance_id = d.id 
            LEFT JOIN roll_ref_age_groups a ON ed.age_group_id = a.id 
            LEFT JOIN roll_ref_skate_classes sc ON ed.skate_class_id = sc.id
            WHERE ed.event_id = ?
            ORDER BY sc.id ASC, CAST(ed.race_number AS UNSIGNED) ASC, ed.race_number ASC, CASE WHEN LOWER(TRIM(ed.gender)) IN ('putra', 'pa', 'm', 'male', 'l') THEN 1 WHEN LOWER(TRIM(ed.gender)) IN ('putri', 'pi', 'f', 'female', 'p') THEN 2 ELSE 3 END ASC, a.id ASC
        ");
        $stmtClasses->execute([$eventId]);
        $allClasses = $stmtClasses->fetchAll(\PDO::FETCH_ASSOC);

        // Hitung jumlah tim lunas akurat per kelas untuk kelas beregu (Relay/Pair/TTT)
        $teamCountByClass = [];
        $buildTeamsGlobalSql = static function (bool $useUnicodeCollate): string {
            $mpayJoin = $useUnicodeCollate
                ? "mpay.invoice_code COLLATE utf8mb4_unicode_ci = e.manual_invoice_code COLLATE utf8mb4_unicode_ci"
                : "mpay.invoice_code = e.manual_invoice_code";
            return "
                SELECT e.id as entry_id, e.race_class_id, e.skater_id,
                       COALESCE(NULLIF(s.club_id, 0), e.club_id) as club_id,
                       e.team_name, e.team_group_id, e.team_role, e.created_at, d.distance_name
                FROM roll_entries e
                JOIN roll_event_details ed ON e.race_class_id = ed.id
                LEFT JOIN roll_ref_distances d ON ed.distance_id = d.id
                JOIN roll_skaters s ON e.skater_id = s.id
                LEFT JOIN roll_payments pay ON pay.club_id = COALESCE(NULLIF(e.club_id, 0), s.club_id) AND pay.event_id = e.event_id AND (e.is_manual = 0 OR e.is_manual IS NULL)
                LEFT JOIN roll_payments pay_s ON pay_s.club_id = s.club_id AND pay_s.event_id = e.event_id AND (e.is_manual = 0 OR e.is_manual IS NULL)
                LEFT JOIN roll_manual_payments mpay ON {$mpayJoin} AND e.is_manual = 1
                WHERE e.event_id = ?
                  AND (LOWER(COALESCE(d.distance_name, '')) LIKE '%relay%' OR LOWER(COALESCE(d.distance_name, '')) LIKE '%pair%' OR LOWER(COALESCE(d.distance_name, '')) LIKE '%ttt%' OR LOWER(COALESCE(d.distance_name, '')) LIKE '%team%')
                  AND (pay.status = 'Paid' OR pay_s.status = 'Paid' OR mpay.status = 'Paid')
                ORDER BY e.id ASC
            ";
        };
        \App\Helpers\RollTeamHelper::ensureColumns($db);
        $teamQuotasGlobal = \App\Helpers\RollTeamHelper::getEventQuotas($db, (int)$eventId);
        foreach ([true, false] as $useCollate) {
            try {
                $stmtTeamsAll = $db->prepare($buildTeamsGlobalSql($useCollate));
                $stmtTeamsAll->execute([$eventId]);
                $teamRowsByClass = [];
                foreach ($stmtTeamsAll->fetchAll(PDO::FETCH_ASSOC) as $tr) {
                    $teamRowsByClass[(int)$tr['race_class_id']][] = $tr;
                }
                foreach ($teamRowsByClass as $rcId => $rows) {
                    $teamCountByClass[$rcId] = count(\App\Helpers\RollTeamHelper::groupEntriesByTeam($rows, $teamQuotasGlobal));
                }
                break;
            } catch (\Throwable $e) {
                $teamCountByClass = [];
            }
        }

        $groupedClasses = [];
        foreach ($allClasses as $cls) {
            $cat = $cls['roller_name'] ?: 'Lainnya';
            $rn = $cls['race_number'];
            $isEksebisi = (($cls['category_name'] ?? '') === 'EKSEBISI');
            $groupKey = $rn . ($isEksebisi ? '_EKS' : '');
            $groupName = !empty($cls['custom_name']) ? $cls['custom_name'] : $cls['group_name'];
            
            if (!isset($groupedClasses[$cat][$groupKey])) {
                $groupedClasses[$cat][$groupKey] = [
                    'race_number' => $rn,
                    'group_name' => $groupName,
                    'distance_name' => $cls['distance_name'],
                    'category_name' => $cls['category_name'],
                    'max_lanes' => $cls['max_lanes'] > 0 ? (int)$cls['max_lanes'] : self::getDefaultMaxLanes($cls['distance_name'], $cat),
                    'dtt_mode' => $cls['dtt_mode'] ?? null,
                    'dtt_final_quota' => !empty($cls['dtt_final_quota']) ? (int)$cls['dtt_final_quota'] : null,
                    'total_entries' => 0,
                    'total_teams' => 0,
                    'total_pa' => 0,
                    'total_pi' => 0,
                    'classes' => [],
                    'genders' => []
                ];
            }
            
            $entries = (int)$cls['total_entries'];
            $groupedClasses[$cat][$groupKey]['total_entries'] += $entries;
            $groupedClasses[$cat][$groupKey]['total_teams'] += (int)($teamCountByClass[(int)$cls['class_id']] ?? 0);
            
            $groupedClasses[$cat][$groupKey]['total_pa'] += (int)$cls['total_pa_entries'];
            $groupedClasses[$cat][$groupKey]['total_pi'] += (int)$cls['total_pi_entries'];
            
            self::appendClassGenderMapping($groupedClasses[$cat][$groupKey], (int)$cls['class_id'], $cls['gender'] ?? null);
        }

        // Urutkan kategori secara eksplisit: Speed, Standard, Pemula, Lainnya
        $catOrder = ['Speed' => 1, 'Standard' => 2, 'Standart' => 2, 'Pemula' => 3];
        uksort($groupedClasses, function($a, $b) use ($catOrder) {
            $orderA = $catOrder[$a] ?? 99;
            $orderB = $catOrder[$b] ?? 99;
            if ($orderA === $orderB) {
                return strcmp($a, $b);
            }
            return $orderA <=> $orderB;
        });

        $stmtEvtRow = $db->prepare("SELECT id, event_name, event_date_start, event_date_end, schedule_timeline_json FROM roll_events WHERE id = ? LIMIT 1");
        $stmtEvtRow->execute([$eventId]);
        $eventRow = $stmtEvtRow->fetch(\PDO::FETCH_ASSOC) ?: [];
        $eventSchedConfig = \App\Helpers\RollScheduleHelper::extractEventScheduleConfig($eventRow['schedule_timeline_json'] ?? null);

        $scheduleByDay = [];
        foreach ($allClasses as $cls) {
            $rn = trim((string)($cls['race_number'] ?? ''));
            if ($rn === '') continue;
            $dayDigit = (int)substr($rn, 0, 1);
            if ($dayDigit === 0) $dayDigit = 1;
            $scheduleByDay[$dayDigit][] = $cls;
        }
        ksort($scheduleByDay);

        return $this->view('roll/admin/pelotons/global', [
            'eventId' => $eventId,
            'row' => $eventRow,
            'eventSchedConfig' => $eventSchedConfig,
            'scheduleByDay' => $scheduleByDay,
            'totalPaidAthletes' => $totalPaidAthletes,
            'totalClasses' => $totalClasses,
            'hasGenerated' => $hasGenerated,
            'groupedClasses' => $groupedClasses,
            'allClasses' => $allClasses
        ]);
    }

    /**
     * Simpan pengaturan mode & kuota Final DTT 200m per kelas/KU via AJAX.
     */
    public function save_dtt_setting() {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit;

        $eventId = (int)($_SESSION['roll_admin_active_event_id'] ?? 0);
        if ($eventId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Event aktif tidak valid.']);
            exit;
        }

        $rawIds = $_POST['class_ids'] ?? [];
        if (is_string($rawIds)) {
            $rawIds = json_decode($rawIds, true) ?: [];
        }
        $classIds = array_values(array_unique(array_filter(array_map('intval', is_array($rawIds) ? $rawIds : []))));
        if (empty($classIds)) {
            echo json_encode(['success' => false, 'message' => 'Kelas tidak ditemukan.']);
            exit;
        }

        $modeInput = strtolower(trim((string)($_POST['dtt_mode'] ?? '')));
        $dttMode = in_array($modeInput, ['direct_final', 'preliminary_final'], true) ? $modeInput : null;
        $quotaInput = (int)($_POST['dtt_final_quota'] ?? 0);
        $dttQuota = ($dttMode === 'preliminary_final' || $quotaInput > 0)
            ? max(2, min(32, $quotaInput > 0 ? $quotaInput : 8))
            : null;
        if ($dttMode === null && $quotaInput <= 0) {
            $dttQuota = null;
        }

        try {
            $db = Database::getInstance()->getConnection();
            \App\Helpers\RollScheduleHelper::ensureDttColumns($db);
            $placeholders = implode(',', array_fill(0, count($classIds), '?'));
            $stmt = $db->prepare("UPDATE roll_event_details SET dtt_mode = ?, dtt_final_quota = ? WHERE event_id = ? AND id IN ($placeholders)");
            $params = array_merge([$dttMode, $dttQuota, $eventId], $classIds);
            $stmt->execute($params);

            echo json_encode([
                'success' => true,
                'dtt_mode' => $dttMode,
                'dtt_final_quota' => $dttQuota,
            ]);
        } catch (\Throwable $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }

    public function merge_classes() {
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin' || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            die("Unauthorized");
        }

        $db = \App\Core\Database::getInstance()->getConnection();
        $eventId = $_SESSION['roll_admin_active_event_id'] ?? 0;
        
        $targetClassId = (int)($_POST['target_class_id'] ?? 0);
        $sourceClassIds = $_POST['source_class_ids'] ?? [];
        $customName = $_POST['custom_name'] ?? '';

        // Filter out target from sources to prevent accidental deletion
        $sourceClassIds = array_filter(array_map('intval', $sourceClassIds), function($id) use ($targetClassId) {
            return $id !== $targetClassId && $id > 0;
        });

        if ($eventId == 0 || $targetClassId == 0 || empty($sourceClassIds) || empty($customName)) {
            $_SESSION['flash_message'] = "Parameter penggabungan tidak lengkap (atau kelas target tidak boleh sama dengan kelas asal).";
            $_SESSION['flash_type'] = "error";
            header("Location: " . getenv('APP_URL') . "/roll/admin/pelotons/global");
            exit;
        }

        // Pastikan kolom custom_name ada sebelum transaksi
        try { $db->exec("ALTER TABLE roll_event_details ADD COLUMN custom_name VARCHAR(255) NULL"); } catch (\Exception $e) {}

        try {
            $db->beginTransaction();

            $inQuery = implode(',', $sourceClassIds);
            
            // 1. Pindahkan semua entri ke kelas target
            $stmtUpdateEntries = $db->prepare("UPDATE roll_entries SET race_class_id = ? WHERE race_class_id IN ($inQuery) AND event_id = ?");
            $stmtUpdateEntries->execute([$targetClassId, $eventId]);

            // 2. Update nama custom di kelas target
            $stmtUpdateTarget = $db->prepare("UPDATE roll_event_details SET custom_name = ? WHERE id = ? AND event_id = ?");
            $stmtUpdateTarget->execute([$customName, $targetClassId, $eventId]);

            // Hapus juga pelotons lama jika ada (termasuk kelas target agar admin WAJIB meng-generate ulang dengan atlet yang baru masuk)
            $allAffectedIds = $sourceClassIds;
            $allAffectedIds[] = $targetClassId;
            $inQueryAll = implode(',', $allAffectedIds);
            
            $stmtDeleteP = $db->prepare("DELETE FROM roll_pelotons WHERE event_id = ? AND race_class_id IN ($inQueryAll)");
            $stmtDeleteP->execute([$eventId]);

            // 3. Hapus kelas asal karena sudah ditarik
            $stmtDeleteSources = $db->prepare("DELETE FROM roll_event_details WHERE id IN ($inQuery) AND event_id = ?");
            $stmtDeleteSources->execute([$eventId]);

            $db->commit();
            $_SESSION['flash_message'] = "Berhasil! Nomor lomba telah digabung menjadi: " . htmlspecialchars($customName);
            $_SESSION['flash_type'] = "success";
            
        } catch (\Exception $e) {
            $db->rollBack();
            $_SESSION['flash_message'] = "Gagal menggabungkan: " . $e->getMessage();
            $_SESSION['flash_type'] = "error";
        }

        header("Location: " . getenv('APP_URL') . "/roll/admin/pelotons/global");
        exit;
    }

    public function update_custom_name() {
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin' || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            die("Unauthorized");
        }

        $db = \App\Core\Database::getInstance()->getConnection();
        $eventId = $_SESSION['roll_admin_active_event_id'] ?? 0;
        
        $classId = (int)($_POST['class_id'] ?? 0);
        $action = $_POST['action'] ?? ''; // 'edit' or 'reset'
        $customName = $_POST['custom_name'] ?? '';

        if ($eventId == 0 || $classId == 0) {
            $_SESSION['flash_message'] = "Parameter tidak valid.";
            $_SESSION['flash_type'] = "error";
            header("Location: " . getenv('APP_URL') . "/roll/admin/pelotons/global");
            exit;
        }

        if ($action === 'reset') {
            $stmt = $db->prepare("UPDATE roll_event_details SET custom_name = NULL WHERE id = ? AND event_id = ?");
            $stmt->execute([$classId, $eventId]);
            $_SESSION['flash_message'] = "Nama kustom berhasil di-reset ke nama asli.";
            $_SESSION['flash_type'] = "info";
        } elseif ($action === 'edit') {
            $stmt = $db->prepare("UPDATE roll_event_details SET custom_name = ? WHERE id = ? AND event_id = ?");
            $stmt->execute([$customName, $classId, $eventId]);
            $_SESSION['flash_message'] = "Nama kustom berhasil diubah menjadi: " . htmlspecialchars($customName);
            $_SESSION['flash_type'] = "success";
        }

        header("Location: " . getenv('APP_URL') . "/roll/admin/pelotons/global");
        exit;
    }

    public function category() {
        $db = \App\Core\Database::getInstance()->getConnection();
        $eventId = $_SESSION['roll_admin_active_event_id'] ?? 0;

        if ($eventId == 0) {
            $_SESSION['flash_message'] = "Pilih Event terlebih dahulu!";
            $_SESSION['flash_type'] = "warning";
            header("Location: " . getenv('APP_URL') . "/roll/admin/dashboard");
            exit;
        }

        $type = $_GET['type'] ?? 'Speed';

        // Fetch unique distances for this category
        $sqlDistances = "SELECT DISTINCT d.distance_name, d.id as distance_id
                       FROM roll_event_details ed 
                       JOIN roll_ref_distances d ON ed.distance_id = d.id 
                       JOIN roll_ref_skate_classes sc ON ed.skate_class_id = sc.id
                       WHERE ed.event_id = ? AND sc.class_name = ?
                       ORDER BY d.id ASC";
        
        $stmtDistances = $db->prepare($sqlDistances);
        $stmtDistances->execute([$eventId, $type]);
        $distances = $stmtDistances->fetchAll(\PDO::FETCH_ASSOC);

        return $this->view('roll/admin/pelotons/category', [
            'type' => $type,
            'distances' => $distances,
            'eventId' => $eventId
        ]);
    }

    public function index() {
        $db = \App\Core\Database::getInstance()->getConnection();
        $eventId = $_SESSION['roll_admin_active_event_id'] ?? 0;

        if ($eventId == 0) {
            $_SESSION['flash_message'] = "Pilih Event terlebih dahulu!";
            $_SESSION['flash_type'] = "warning";
            header("Location: " . getenv('APP_URL') . "/roll/admin/dashboard");
            exit;
        }

        $type = $_GET['type'] ?? '';
        $distance = $_GET['distance'] ?? '';

        $sqlClasses = "SELECT ed.id as class_id, ed.race_number, ed.category_name, d.distance_name, a.group_name, ed.custom_name, sc.class_name as roller_name, ed.gender, ed.max_lanes,
                       (SELECT COUNT(*) FROM roll_entries e 
                        JOIN roll_skaters s ON e.skater_id = s.id
                        LEFT JOIN roll_payments pay ON pay.club_id = s.club_id AND pay.event_id = e.event_id AND (e.is_manual = 0 OR e.is_manual IS NULL)
                        LEFT JOIN roll_manual_payments mpay ON mpay.invoice_code COLLATE utf8mb4_unicode_ci = e.manual_invoice_code COLLATE utf8mb4_unicode_ci AND e.is_manual = 1
                        WHERE e.race_class_id = ed.id AND (pay.status = 'Paid' OR mpay.status = 'Paid')) as total_paid_entries,
                       (SELECT COUNT(*) FROM roll_entries e 
                        JOIN roll_skaters s ON e.skater_id = s.id
                        LEFT JOIN roll_payments pay ON pay.club_id = s.club_id AND pay.event_id = e.event_id AND (e.is_manual = 0 OR e.is_manual IS NULL)
                        LEFT JOIN roll_manual_payments mpay ON mpay.invoice_code COLLATE utf8mb4_unicode_ci = e.manual_invoice_code COLLATE utf8mb4_unicode_ci AND e.is_manual = 1
                        WHERE e.race_class_id = ed.id AND (pay.status = 'Paid' OR mpay.status = 'Paid') AND s.gender IN ('M', 'Male', 'L', 'Man', 'Putra', 'Pa')) as total_pa_entries,
                       (SELECT COUNT(*) FROM roll_entries e 
                        JOIN roll_skaters s ON e.skater_id = s.id
                        LEFT JOIN roll_payments pay ON pay.club_id = s.club_id AND pay.event_id = e.event_id AND (e.is_manual = 0 OR e.is_manual IS NULL)
                        LEFT JOIN roll_manual_payments mpay ON mpay.invoice_code COLLATE utf8mb4_unicode_ci = e.manual_invoice_code COLLATE utf8mb4_unicode_ci AND e.is_manual = 1
                        WHERE e.race_class_id = ed.id AND (pay.status = 'Paid' OR mpay.status = 'Paid') AND s.gender IN ('F', 'Female', 'P', 'Woman', 'Putri', 'Pi')) as total_pi_entries
                       FROM roll_event_details ed 
                       LEFT JOIN roll_ref_distances d ON ed.distance_id = d.id 
                       LEFT JOIN roll_ref_age_groups a ON ed.age_group_id = a.id 
                       LEFT JOIN roll_ref_skate_classes sc ON ed.skate_class_id = sc.id
                       WHERE ed.event_id = ?";
                       
        $params = [$eventId];
        
        if (!empty($type)) {
            $sqlClasses .= " AND sc.class_name = ?";
            $params[] = $type;
        }
        if (!empty($distance)) {
            $sqlClasses .= " AND d.distance_name = ?";
            $params[] = $distance;
        }
        
        $sqlClasses .= " ORDER BY CAST(ed.race_number AS UNSIGNED) ASC, ed.race_number ASC, CASE WHEN LOWER(TRIM(ed.gender)) IN ('putra', 'pa', 'm', 'male', 'l') THEN 1 WHEN LOWER(TRIM(ed.gender)) IN ('putri', 'pi', 'f', 'female', 'p') THEN 2 ELSE 3 END ASC, a.id ASC";
        
        $stmtClasses = $db->prepare($sqlClasses);
        $stmtClasses->execute($params);
        $classes = $stmtClasses->fetchAll(\PDO::FETCH_ASSOC);

        $groupedClasses = [];
        foreach ($classes as $cls) {
            $cat = $cls['roller_name'] ?: 'Lainnya';
            $rn = $cls['race_number'];
            $isEksebisi = (($cls['category_name'] ?? '') === 'EKSEBISI');
            $groupKey = $rn . ($isEksebisi ? '_EKS' : '');
            $groupName = !empty($cls['custom_name']) ? $cls['custom_name'] : $cls['group_name'];
            
            if (!isset($groupedClasses[$groupKey])) {
                // Klasifikasi mekanisme
                $mech = self::getMechanism($cls['distance_name'] ?? '', $cat);
                
                $groupedClasses[$groupKey] = [
                    'race_number' => $rn,
                    'group_name' => $groupName,
                    'distance_name' => $cls['distance_name'],
                    'category_name' => $cls['category_name'],
                    'roller_name' => $cat,
                    'max_lanes' => $cls['max_lanes'] > 0 ? (int)$cls['max_lanes'] : self::getDefaultMaxLanes($cls['distance_name'], $cat),
                    'dtt_mode' => $cls['dtt_mode'] ?? null,
                    'dtt_final_quota' => !empty($cls['dtt_final_quota']) ? (int)$cls['dtt_final_quota'] : null,
                    'total_entries' => 0,
                    'total_pa' => 0,
                    'total_pi' => 0,
                    'classes' => [],
                    'genders' => [],
                    'total_heats' => 0,
                    'mechanism' => $mech['mechanism'],
                    'race_type' => $mech['race_type']
                ];
            }
            
            $entries = (int)$cls['total_paid_entries'];
            $cId = (int)$cls['class_id'];
            $groupedClasses[$groupKey]['total_entries'] += $entries;
            
            $groupedClasses[$groupKey]['total_pa'] += (int)$cls['total_pa_entries'];
            $groupedClasses[$groupKey]['total_pi'] += (int)$cls['total_pi_entries'];
            
            self::appendClassGenderMapping($groupedClasses[$groupKey], $cId, $cls['gender'] ?? null);

            // Hitung heats
            $stmtHeats = $db->prepare("SELECT COUNT(DISTINCT heat_name) as total_heats FROM roll_pelotons WHERE event_id = ? AND race_class_id = ?");
            $stmtHeats->execute([$eventId, $cId]);
            $groupedClasses[$groupKey]['total_heats'] += (int)$stmtHeats->fetchColumn();
        }

        return $this->view('roll/admin/pelotons/index', [
            'groupedClasses' => $groupedClasses,
            'type' => $type,
            'distance' => $distance,
            'eventId' => $eventId
        ]);
    }
    public function generateAll() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
        
        $db = Database::getInstance()->getConnection();
        $eventId = $_SESSION['roll_admin_active_event_id'] ?? 0;

        if ($eventId == 0) {
            $_SESSION['flash_message'] = "Event tidak valid.";
            $_SESSION['flash_type'] = "danger";
            header("Location: " . getenv('APP_URL') . "/roll/admin/pelotons");
            exit;
        }

        $round = $_POST['round'] ?? 'Kualifikasi';
        $algorithm = $_POST['algorithm'] ?? 'distributed';
        $maxLanes = (int)($_POST['max_lanes'] ?? 0);

        // Ambil seluruh kelas perlombaan untuk di-passing ke halaman loading
        $stmtClasses = $db->prepare("
            SELECT ed.id as class_id, ed.race_number, ed.category_name, d.distance_name, sc.class_name as roller_name
            FROM roll_event_details ed 
            LEFT JOIN roll_ref_distances d ON ed.distance_id = d.id 
            LEFT JOIN roll_ref_age_groups a ON ed.age_group_id = a.id
            LEFT JOIN roll_ref_skate_classes sc ON ed.skate_class_id = sc.id
            WHERE ed.event_id = ?
            ORDER BY CAST(ed.race_number AS UNSIGNED) ASC, ed.race_number ASC, CASE WHEN LOWER(TRIM(ed.gender)) IN ('putra', 'pa', 'm', 'male', 'l') THEN 1 WHEN LOWER(TRIM(ed.gender)) IN ('putri', 'pi', 'f', 'female', 'p') THEN 2 ELSE 3 END ASC, a.id ASC
        ");
        $stmtClasses->execute([$eventId]);
        $classes = $stmtClasses->fetchAll(PDO::FETCH_ASSOC);

        return $this->view('roll/admin/pelotons/generate', [
            'classes' => $classes,
            'eventId' => $eventId,
            'round' => $round,
            'algorithm' => $algorithm,
            'maxLanes' => $maxLanes
        ]);
    }

        public function process() {
        // Ini adalah endpoint API yang diakses via fetch (JSON)
        header('Content-Type: application/json');
        
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']); 
            exit;
        }

        $classId = (int)($_GET['class_id'] ?? 0);
        $eventId = $_SESSION['roll_admin_active_event_id'] ?? 0;
        
        $roundName = $_GET['round'] ?? 'Kualifikasi';
        $algorithm = $_GET['algorithm'] ?? 'distributed';
        $maxLanesParam = (int)($_GET['max_lanes'] ?? 0);
        $overrideMechanism = $_GET['override_mechanism'] ?? '';

        if ($classId == 0 || $eventId == 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
            exit;
        }

        $db = \App\Core\Database::getInstance()->getConnection();

        try {
            \App\Helpers\RollScheduleHelper::ensureDttColumns($db);
            \App\Helpers\RollTeamHelper::ensureColumns($db);
            $db->beginTransaction();

            // 1. Bersihkan data pelotons untuk KELAS INI dan BABAK INI
            $stmtDelete = $db->prepare("DELETE FROM roll_pelotons WHERE event_id = ? AND race_class_id = ? AND round = ?");
            $stmtDelete->execute([$eventId, $classId, $roundName]);

            // 2. Tarik atlet lunas lebih dulu agar jumlah peserta bisa menentukan mekanisme (mis. DTT Penyisihan vs Langsung Final)
            $stmtAthletes = $db->prepare("
                SELECT DISTINCT e.id as entry_id, e.skater_id, e.race_class_id,
                       COALESCE(NULLIF(s.club_id, 0), e.club_id) as club_id,
                       e.team_name, e.team_role, e.team_group_id, e.created_at
                FROM roll_entries e
                JOIN roll_skaters s ON e.skater_id = s.id
                LEFT JOIN roll_payments pay ON pay.club_id = COALESCE(NULLIF(e.club_id, 0), s.club_id) AND pay.event_id = e.event_id AND (e.is_manual = 0 OR e.is_manual IS NULL)
                LEFT JOIN roll_payments pay_s ON pay_s.club_id = s.club_id AND pay_s.event_id = e.event_id AND (e.is_manual = 0 OR e.is_manual IS NULL)
                LEFT JOIN roll_manual_payments mpay ON mpay.invoice_code COLLATE utf8mb4_unicode_ci = e.manual_invoice_code COLLATE utf8mb4_unicode_ci AND e.is_manual = 1
                WHERE e.event_id = ? AND e.race_class_id = ? AND (pay.status = 'Paid' OR pay_s.status = 'Paid' OR mpay.status = 'Paid' OR (e.is_manual = 1 AND (e.manual_invoice_code IS NULL OR e.manual_invoice_code = '')))
                ORDER BY e.id ASC
            ");
            $stmtAthletes->execute([$eventId, $classId]);
            $athletes = $stmtAthletes->fetchAll(PDO::FETCH_ASSOC);
            $totalAthletes = count($athletes);

            // 3. Tentukan maxLanes dan Mekanisme
            $stmtInfo = $db->prepare("SELECT d.distance_name, ed.max_lanes, ed.dtt_mode, ed.dtt_final_quota, sc.class_name as roller_name FROM roll_event_details ed LEFT JOIN roll_ref_distances d ON ed.distance_id = d.id LEFT JOIN roll_ref_skate_classes sc ON ed.skate_class_id = sc.id WHERE ed.id = ?");
            $stmtInfo->execute([$classId]);
            $info = $stmtInfo->fetch(PDO::FETCH_ASSOC);
            if (!$info) throw new \Exception("Kelas tidak ditemukan");

            $stmtEvCfg = $db->prepare("SELECT schedule_timeline_json FROM roll_events WHERE id = ? LIMIT 1");
            $stmtEvCfg->execute([$eventId]);
            $eventCfg = \App\Helpers\RollScheduleHelper::extractEventScheduleConfig($stmtEvCfg->fetchColumn() ?: null);

            $distName = (string)($info['distance_name'] ?? '');
            $isTeamDistance = (\App\Helpers\RollTeamHelper::classifyDistance($distName) !== null);
            $teamQuotas = $isTeamDistance ? \App\Helpers\RollTeamHelper::getEventQuotas($db, (int)$eventId) : [];
            $groupedTeams = [];
            if ($isTeamDistance && $totalAthletes > 0) {
                foreach ($athletes as &$aPre) {
                    $aPre['distance_name'] = $distName;
                }
                unset($aPre);
                $groupedTeams = \App\Helpers\RollTeamHelper::groupEntriesByTeam($athletes, $teamQuotas);
            }
            $paidUnitsCount = $isTeamDistance ? count($groupedTeams) : $totalAthletes;

            $mechanism = $overrideMechanism;
            if (empty($mechanism)) {
                $mechResult = self::getMechanism($distName, $info['roller_name'] ?? '', [
                    'class_info' => $info,
                    'event_cfg'  => $eventCfg,
                    'paid_units' => $paidUnitsCount,
                ]);
                $mechanism = $mechResult['mechanism'];
                
                if ($maxLanesParam > 0) {
                    $maxLanes = $maxLanesParam;
                } else {
                    $maxLanes = self::getDefaultMaxLanes($distName, $info['roller_name'] ?? '');
                }
            } else {
                $maxLanes = $maxLanesParam;
            }

            if ($maxLanes <= 0) {
                $maxLanes = self::getDefaultMaxLanes($distName, $info['roller_name'] ?? '');
            }

            // Simpan max_lanes yang dipilih agar dipertahankan saat reload
            if ($maxLanes > 0) {
                $stmtUpdate = $db->prepare("UPDATE roll_event_details SET max_lanes = ? WHERE id = ?");
                $stmtUpdate->execute([$maxLanes, $classId]);
            }
            
            $teamSize = $isTeamDistance ? 2 : 1; // >1 flag untuk skip shuffle anggota regu di bawah

            if ($totalAthletes > 0) {
                $flatTeams = [];
                $clubTeams = [];

                if ($isTeamDistance) {
                    if ($algorithm === 'random') {
                        shuffle($groupedTeams);
                        foreach ($groupedTeams as $tg) {
                            $memberIds = array_values(array_map('intval', array_column($tg['members'], 'skater_id')));
                            if (!empty($memberIds)) {
                                $flatTeams[] = $memberIds;
                            }
                        }
                    } else {
                        foreach ($groupedTeams as $tg) {
                            $cId = (int)($tg['members'][0]['club_id'] ?? 0);
                            $memberIds = array_values(array_map('intval', array_column($tg['members'], 'skater_id')));
                            if (!empty($memberIds)) {
                                $clubTeams[$cId][] = $memberIds;
                            }
                        }
                        foreach ($clubTeams as $tms) {
                            foreach ($tms as $t) {
                                $flatTeams[] = $t;
                            }
                        }
                    }

                    $isRelayDist = (stripos($distName, 'relay') !== false);
                    if ($mechanism === 'starting_list') {
                        $totalHeats = ($isRelayDist && count($flatTeams) > $maxLanes)
                            ? (int)ceil(count($flatTeams) / max(1, $maxLanes))
                            : 1;
                    } else {
                        $totalHeats = max(1, (int)ceil(count($flatTeams) / max(1, $maxLanes)));
                    }

                    $heatsAssigned = array_fill(1, $totalHeats, []);
                    $heatIndex = 1;
                    foreach ($flatTeams as $teamMembers) {
                        foreach ($teamMembers as $skaterId) {
                            $heatsAssigned[$heatIndex][] = $skaterId;
                        }
                        $heatIndex++;
                        if ($heatIndex > $totalHeats) {
                            $heatIndex = 1;
                        }
                    }
                } elseif ($algorithm === 'random') {
                    // Acak Penuh (Individu)
                    $allSkaters = [];
                    foreach ($athletes as $a) $allSkaters[] = $a['skater_id'];
                    shuffle($allSkaters);
                    $flatTeams = array_chunk($allSkaters, 1);

                    // 5. Hitung jumlah Seri (Heats)
                    if ($mechanism === 'starting_list') {
                        $totalHeats = 1;
                    } else {
                        $totalHeats = ceil(count($flatTeams) / $maxLanes);
                    }

                    $heatsAssigned = array_fill(1, $totalHeats, []);

                    $heatIndex = 1;
                    foreach ($flatTeams as $teamMembers) {
                        foreach ($teamMembers as $skaterId) {
                            $heatsAssigned[$heatIndex][] = $skaterId;
                        }
                        $heatIndex++;
                        if ($heatIndex > $totalHeats) $heatIndex = 1;
                    }
                } else { // 'distributed' Individu
                    $clubGroups = [];
                    foreach ($athletes as $a) {
                        $cId = $a['club_id'] ?? 0;
                        if (!isset($clubGroups[$cId])) $clubGroups[$cId] = [];
                        $clubGroups[$cId][] = $a['skater_id'];
                    }

                    if (false) {
                        // Dead branch removed; handled uniformly by RollTeamHelper above
                    } else {
                        foreach ($clubGroups as $cId => $members) {
                            $clubTeams[$cId] = [];
                            foreach ($members as $skaterId) {
                                $clubTeams[$cId][] = [$skaterId];
                            }
                        }
                        
                        // Untuk individu, urutkan klub berdasarkan jumlah partisipan
                        foreach ($clubTeams as $cId => &$members) {
                            shuffle($members);
                        }
                        unset($members);

                        uasort($clubTeams, function($a, $b) {
                            return count($b) - count($a);
                        });
                        
                        // Hitung total heats
                        $dLower = strtolower((string)($info['distance_name'] ?? ''));
                        $is500Solo = (strpos($dLower, '500') !== false && strpos($dLower, 'pair') === false && strpos($dLower, 'team sprint') === false && strpos($dLower, 'relay') === false);
                        if ($mechanism === 'starting_list') {
                            $totalHeats = 1;
                        } else {
                            $totalTeamsCount = 0;
                            foreach ($clubTeams as $teams) $totalTeamsCount += count($teams);
                            if ($roundName === 'Kualifikasi' && $is500Solo && $totalTeamsCount >= 5 && $totalTeamsCount <= 8) {
                                // 5-8 peserta di 500m langsung dibagi 2 seri Semi Final (3-4 atlet/seri)
                                $totalHeats = 2;
                            } else {
                                $totalHeats = (int)ceil($totalTeamsCount / max(1, $maxLanes));
                            }
                        }
                        
                        $heatsAssigned = array_fill(1, $totalHeats, []);

                    
                    // Sebar setiap tim dari masing-masing klub secara round-robin
                    $heatIndex = 1;
                    foreach ($clubTeams as $teams) {
                        foreach ($teams as $teamMembers) {
                            foreach ($teamMembers as $skaterId) {
                                $heatsAssigned[$heatIndex][] = $skaterId;
                            }
                            $heatIndex++;
                            if ($heatIndex > $totalHeats) {
                                $heatIndex = 1;
                            }
                        }
                    }
                }
                }

                // 7. Simpan ke Database
                $stmtInsert = $db->prepare("
                    INSERT INTO roll_pelotons (event_id, skater_id, race_class_id, round, heat_name, start_grid)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");

                foreach ($heatsAssigned as $heatIndex => $members) {
                    $heatName = ($mechanism === 'starting_list' && $totalHeats <= 1) ? "Final" : "Heat " . $heatIndex;
                    $grid = 1;
                    
                    // Jika mechanism heat dan algorithm terdistribusi, acak lagi di dalam seri
                    // TETAPI hanya jika individu (bukan regu), agar anggota regu tetap berurutan
                    if ($mechanism === 'heat' && $teamSize == 1) {
                        shuffle($members);
                    }
                    
                    foreach ($members as $skaterId) {
                        $stmtInsert->execute([
                            $eventId,
                            $skaterId,
                            $classId,
                            $roundName,
                            $heatName,
                            $grid
                        ]);
                        $grid++;
                    }
                }
            }

            $db->commit();
            echo json_encode(['success' => true]);

        } catch (\Exception $e) {
            $db->rollBack();
            file_put_contents('process_error.log', date('Y-m-d H:i:s') . " - " . $e->getMessage() . "\n", FILE_APPEND);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public function printFull() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'GET') return;
        
        $eventId = $_SESSION['roll_admin_active_event_id'] ?? 0;
        if ($eventId == 0) die("Event tidak valid.");

        $db = Database::getInstance()->getConnection();
        require_once __DIR__ . '/../../../../views/roll/admin/pelotons/print_full.php';
        exit;
    }

    public function detail() {
        $db = Database::getInstance()->getConnection();
        $eventId = $_SESSION['roll_admin_active_event_id'] ?? 0;
        $classId = (int)($_GET['class_id'] ?? 0);

        if ($eventId == 0 || $classId == 0) {
            die("Parameter tidak valid.");
        }

        // Fetch class info
        \App\Helpers\RollScheduleHelper::ensureDttColumns($db);
        $stmtCls = $db->prepare("
            SELECT ed.race_number, ed.category_name, d.distance_name, a.group_name, sc.class_name as roller_name, ed.gender, ed.custom_name, ed.dtt_mode, ed.dtt_final_quota
            FROM roll_event_details ed 
            LEFT JOIN roll_ref_distances d ON ed.distance_id = d.id 
            LEFT JOIN roll_ref_age_groups a ON ed.age_group_id = a.id 
            LEFT JOIN roll_ref_skate_classes sc ON ed.skate_class_id = sc.id
            WHERE ed.id = ? AND ed.event_id = ?
        ");
        $stmtCls->execute([$classId, $eventId]);
        $classData = $stmtCls->fetch(PDO::FETCH_ASSOC);

        if (!$classData) die("Kelas tidak ditemukan.");

        $stmtEvRow = $db->prepare("SELECT * FROM roll_events WHERE id = ? LIMIT 1");
        $stmtEvRow->execute([$eventId]);
        $event = $stmtEvRow->fetch(PDO::FETCH_ASSOC) ?: [];
        $eventSchedConfig = \App\Helpers\RollScheduleHelper::extractEventScheduleConfig($event['schedule_timeline_json'] ?? null);

        // Klasifikasi mekanisme
        $mech = self::getMechanism($classData['distance_name'] ?? '', $classData['roller_name'] ?? '', [
            'class_info' => $classData,
            'event_cfg'  => $eventSchedConfig,
        ]);

        \App\Helpers\RollTeamHelper::ensureColumns($db);
        $teamQuotas = \App\Helpers\RollTeamHelper::getEventQuotas($db, (int)$eventId);
        $eventBibLookup = \App\Helpers\RollTeamHelper::buildEventBibLookup($db, (int)$eventId);

        // Fetch heats/entries
        $stmtEntries = $db->prepare("
            SELECT e.id as entry_id, e.race_class_id, e.skater_id, s.skater_name, s.gender,
                   COALESCE(NULLIF(s.club_id, 0), e.club_id) as club_id,
                   c.club_name, c.province as club_province, c.city_province as club_city,
                   s.asal_sekolah, s.kota_kabupaten, s.provinsi, e.bib_number,
                   p.heat_name, p.start_grid, p.round, e.team_name, e.team_group_id, e.team_role, e.created_at, a.group_name
            FROM roll_entries e
            JOIN roll_skaters s ON e.skater_id = s.id
            LEFT JOIN roll_clubs c ON COALESCE(NULLIF(s.club_id, 0), e.club_id) = c.id
            LEFT JOIN roll_pelotons p ON e.skater_id = p.skater_id AND p.race_class_id = e.race_class_id AND p.event_id = e.event_id
            LEFT JOIN roll_event_details ed ON ed.id = e.race_class_id
            LEFT JOIN roll_ref_age_groups a ON ed.age_group_id = a.id
            LEFT JOIN roll_payments pay ON pay.club_id = COALESCE(NULLIF(e.club_id, 0), s.club_id) AND pay.event_id = e.event_id AND (e.is_manual = 0 OR e.is_manual IS NULL)
            LEFT JOIN roll_payments pay_s ON pay_s.club_id = s.club_id AND pay_s.event_id = e.event_id AND (e.is_manual = 0 OR e.is_manual IS NULL)
            LEFT JOIN roll_manual_payments mpay ON mpay.invoice_code COLLATE utf8mb4_unicode_ci = e.manual_invoice_code COLLATE utf8mb4_unicode_ci AND e.is_manual = 1
            WHERE e.event_id = ? AND e.race_class_id = ? AND (pay.status = 'Paid' OR pay_s.status = 'Paid' OR mpay.status = 'Paid' OR (e.is_manual = 1 AND (e.manual_invoice_code IS NULL OR e.manual_invoice_code = '')))
            ORDER BY p.round ASC, LENGTH(p.heat_name) ASC, p.heat_name ASC, p.start_grid ASC, s.skater_name ASC
        ");
        $stmtEntries->execute([$eventId, $classId]);
        
        $evtPartType = $event['participation_type'] ?? 'club';

        $fsSkaterIds = [];
        try {
            $stmtFsIds = $db->prepare("SELECT DISTINCT skater_id FROM roll_event_results WHERE event_id = ? AND race_class_id = ? AND status IN ('FS 1', 'FS')");
            $stmtFsIds->execute([$eventId, $classId]);
            $fsSkaterIds = array_fill_keys(array_map('intval', $stmtFsIds->fetchAll(PDO::FETCH_COLUMN)), true);
        } catch (\Throwable $e) {}

        $heatsByRound = [
            'Kualifikasi' => [],
            'Perempat Final' => [],
            'Semi Final' => [],
            'Final' => []
        ];
        $unseeded = [];
        $allPaidEntries = [];
        $distNameForDetail = (string)($classData['distance_name'] ?? '');
        
        foreach ($stmtEntries->fetchAll(PDO::FETCH_ASSOC) as $ent) {
            $ent['club_name'] = \App\Helpers\RollTeamHelper::resolveEntryAffiliation($ent, $evtPartType);
            $resolvedBib = \App\Helpers\RollTeamHelper::resolveBibFromLookup($ent, $eventBibLookup);
            if ($resolvedBib !== '') {
                $ent['bib_number'] = $resolvedBib;
            }
            $ent['distance_name'] = $distNameForDetail;
            $ent['has_fs'] = !empty($fsSkaterIds[(int)$ent['skater_id']]);
            $allPaidEntries[] = $ent;

            if (empty($ent['heat_name'])) {
                $unseeded[$ent['skater_id']] = $ent;
            } else {
                $round = $ent['round'] ?? 'Kualifikasi';
                $heatsByRound[$round][$ent['heat_name']][] = $ent;
            }
        }

        if (\App\Helpers\RollTeamHelper::classifyDistance($distNameForDetail) !== null && !empty($allPaidEntries)) {
            foreach ($heatsByRound as $rKey => &$rHeats) {
                if (!empty($rHeats)) {
                    $rHeats = \App\Helpers\RollTeamHelper::attachMissingReservesToHeats($rHeats, $allPaidEntries, $teamQuotas);
                }
            }
            unset($rHeats);
        }
        
        // Cek apakah mekanisme di-override menjadi starting_list saat generate
        // Ciri-cirinya: ada heat_name 'Final' di round 'Kualifikasi'
        if (!empty($heatsByRound['Kualifikasi']['Final'])) {
            $mech['mechanism'] = 'starting_list';
        } elseif (!empty($heatsByRound['Kualifikasi']) && empty($heatsByRound['Kualifikasi']['Final'])) {
            // Jika ada seri di kualifikasi tapi bukan Final (misal Seri 1), maka pasti mechanism-nya heat
            $mech['mechanism'] = 'heat';
        }
        
        $unseeded = array_values($unseeded);

        return $this->view('roll/admin/pelotons/detail', [
            'event' => $event,
            'classData' => $classData,
            'classId' => $classId,
            'heatsByRound' => $heatsByRound,
            'unseeded' => $unseeded,
            'mechanism' => $mech['mechanism'],
            'raceType' => $mech['race_type'],
            'eventSchedConfig' => $eventSchedConfig,
            'teamQuotas' => $teamQuotas,
            'isPrintStandalone' => !empty($_GET['print']),
        ]);
    }

    public function generate_custom() {
        header('Content-Type: application/json');
        
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']); 
            exit;
        }

        $classId = (int)($_POST['class_id'] ?? 0);
        $eventId = $_SESSION['roll_admin_active_event_id'] ?? 0;
        $round = $_POST['round'] ?? 'Kualifikasi';
        $algorithm = $_POST['algorithm'] ?? 'random';
        $maxPerHeat = (int)($_POST['max_per_heat'] ?? 6);

        if ($classId == 0 || $eventId == 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
            exit;
        }

        $db = Database::getInstance()->getConnection();

        try {
            $db->beginTransaction();

            // Proteksi: Cek hasil babak sebelumnya jika algoritma membutuhkan data ranking
            if (in_array($algorithm, ['winner', 'descending'])) {
                if ($round === 'Kualifikasi') {
                    throw new \Exception("Algoritma Winner/Descending tidak bisa digunakan untuk babak Kualifikasi karena belum ada catatan waktu sebelumnya.");
                }

                // Cari babak sebelumnya yang sudah ada hasil resmi
                $stmtCheckResult = $db->prepare("
                    SELECT skater_id, time, rank 
                    FROM roll_event_results 
                    WHERE event_id = ? AND race_class_id = ? AND round != ? AND is_official = 1
                    ORDER BY CASE WHEN COALESCE(status, 'OK') IN ('OK', 'FS 1', 'FS', 'SF(RR)', 'SF (RR)') THEN 0 ELSE 1 END ASC, rank IS NULL, rank ASC, time ASC
                ");
                $stmtCheckResult->execute([$eventId, $classId, $round]);
                $prevResults = $stmtCheckResult->fetchAll(PDO::FETCH_ASSOC);

                if (empty($prevResults)) {
                    throw new \Exception("Gagal: Hasil babak sebelumnya belum diinput atau belum disahkan (is_official).");
                }
            }

            // 1. Bersihkan data pelotons khusus untuk event, class, dan BABAK ini saja
            $stmtDelete = $db->prepare("DELETE FROM roll_pelotons WHERE event_id = ? AND race_class_id = ? AND round = ?");
            $stmtDelete->execute([$eventId, $classId, $round]);

            // Tarik seluruh atlet Valid (Paid)
            $stmtAthletes = $db->prepare("
                SELECT e.skater_id, s.club_id AS club_id
                FROM roll_entries e
                JOIN roll_skaters s ON e.skater_id = s.id
                LEFT JOIN roll_payments pay ON pay.club_id = s.club_id AND pay.event_id = e.event_id AND (e.is_manual = 0 OR e.is_manual IS NULL)
                LEFT JOIN roll_manual_payments mpay ON mpay.invoice_code COLLATE utf8mb4_unicode_ci = e.manual_invoice_code COLLATE utf8mb4_unicode_ci AND e.is_manual = 1
                WHERE e.event_id = ? AND e.race_class_id = ? AND (pay.status = 'Paid' OR mpay.status = 'Paid')
            ");
            $stmtAthletes->execute([$eventId, $classId]);
            $allAthletes = $stmtAthletes->fetchAll(PDO::FETCH_ASSOC);

            if (empty($allAthletes)) {
                throw new \Exception("Tidak ada atlet yang valid (Paid) di kelas ini.");
            }

            $flatAthletes = [];
            
            // LOGIC PENGURUTAN ATLET BERDASARKAN ALGORITMA
            if ($algorithm === 'random' || $algorithm === 'serpentine') {
                // Keduanya butuh sebaran berdasarkan klub (Club Distribution)
                $clubGroups = [];
                foreach ($allAthletes as $a) {
                    $cId = $a['club_id'] ?? 0;
                    if (!isset($clubGroups[$cId])) $clubGroups[$cId] = [];
                    $clubGroups[$cId][] = $a['skater_id'];
                }

                uasort($clubGroups, function($a, $b) { return count($b) - count($a); });

                foreach ($clubGroups as $members) {
                    if ($algorithm === 'random') shuffle($members); // Acak internal klub
                    foreach ($members as $m) {
                        $flatAthletes[] = $m;
                    }
                }
            } else {
                // Winner & Descending
                // Susun $flatAthletes berdasarkan urutan dari $prevResults
                
                // Ambil daftar ID atlet dari hasil sebelumnya
                $rankedIds = array_column($prevResults, 'skater_id');
                
                // Filter allAthletes yang ada di rankedIds
                foreach ($rankedIds as $rId) {
                    // Pastikan atlet ini memang terdaftar di kelas ini
                    $valid = array_filter($allAthletes, function($a) use ($rId) { return $a['skater_id'] == $rId; });
                    if (!empty($valid)) {
                        $flatAthletes[] = $rId;
                    }
                }
                
                // Jika Descending, balik urutannya (tercepat jadi di belakang)
                if ($algorithm === 'descending') {
                    $flatAthletes = array_reverse($flatAthletes);
                }
            }

            $totalAthletes = count($flatAthletes);
            $totalHeats = ceil($totalAthletes / $maxPerHeat);
            $heatsAssigned = array_fill(1, $totalHeats, []);

            // DISTRIBUSI KE HEAT
            for ($i = 0; $i < $totalAthletes; $i++) {
                $skaterId = $flatAthletes[$i];
                
                if ($algorithm === 'serpentine' || $algorithm === 'winner' || $algorithm === 'descending') {
                    // Snake System
                    $roundIdx = floor($i / $totalHeats);
                    $rem = $i % $totalHeats;
                    
                    if ($roundIdx % 2 == 0) {
                        $targetHeat = $rem + 1; // Maju
                    } else {
                        $targetHeat = $totalHeats - $rem; // Mundur
                    }
                } else {
                    // Random (Distributed) - Simple Round Robin
                    $targetHeat = ($i % $totalHeats) + 1;
                }
                
                $heatsAssigned[$targetHeat][] = $skaterId;
            }

            // SIMPAN KE DB
            $stmtInsert = $db->prepare("
                INSERT INTO roll_pelotons (event_id, skater_id, race_class_id, heat_name, start_grid, round)
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            foreach ($heatsAssigned as $heatIndex => $members) {
                $heatName = "Heat " . $heatIndex;
                $grid = 1;
                foreach ($members as $skaterId) {
                    $stmtInsert->execute([
                        $eventId,
                        $skaterId,
                        $classId,
                        $heatName,
                        $grid,
                        $round
                    ]);
                    $grid++;
                }
            }

            $db->commit();
            echo json_encode(['success' => true, 'message' => 'Berhasil membuat ' . $totalHeats . ' Heat pada babak ' . $round]);

        } catch (\Exception $e) {
            $db->rollBack();
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }

    public function generate_heat() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
        
        $db = Database::getInstance()->getConnection();
        $eventId = $_SESSION['roll_admin_active_event_id'] ?? 0;
        $distanceId = (int)($_POST['distance_id'] ?? 0);
        $categoryName = $_POST['category_name'] ?? '';

        if ($eventId > 0 && $distanceId > 0) {
            
            // Get all classes for this distance & category
            $sqlClasses = "SELECT id FROM roll_event_details WHERE event_id = ? AND distance_id = ?";
            $params = [$eventId, $distanceId];
            if (!empty($categoryName)) {
                $sqlClasses .= " AND category_name = ?";
                $params[] = $categoryName;
            }
            
            $stmtClasses = $db->prepare($sqlClasses);
            $stmtClasses->execute($params);
            $classes = $stmtClasses->fetchAll(PDO::FETCH_ASSOC);
            
            $processedCount = 0;

            foreach ($classes as $cls) {
                $classId = $cls['id'];
                
                // Get all paid skaters in this class
                $stmt = $db->prepare("
                    SELECT e.skater_id, s.club_id AS club_id 
                    FROM roll_entries e
                    JOIN roll_skaters s ON e.skater_id = s.id
                    LEFT JOIN roll_payments pay ON pay.club_id = s.club_id AND pay.event_id = e.event_id AND (e.is_manual = 0 OR e.is_manual IS NULL)
                    LEFT JOIN roll_manual_payments mpay ON mpay.invoice_code COLLATE utf8mb4_unicode_ci = e.manual_invoice_code COLLATE utf8mb4_unicode_ci AND e.is_manual = 1
                    WHERE e.event_id = ? AND e.race_class_id = ? AND (pay.status = 'Paid' OR mpay.status = 'Paid')
                ");
                $stmt->execute([$eventId, $classId]);
                $skaters = $stmt->fetchAll(PDO::FETCH_ASSOC);

                // Delete old peloton for this class
                $db->prepare("DELETE FROM roll_pelotons WHERE event_id = ? AND race_class_id = ?")->execute([$eventId, $classId]);

                if (count($skaters) > 0) {
                    $processedCount++;
                    // 1. Group & Shuffle by Club
                    $byClub = [];
                    foreach($skaters as $s) {
                        if (!isset($byClub[$s['club_id']])) $byClub[$s['club_id']] = [];
                        $byClub[$s['club_id']][] = $s['skater_id'];
                    }
                    foreach ($byClub as &$members) {
                        shuffle($members); // Randomize internal club members
                    }
                    // Sort clubs by size descending
                    uasort($byClub, function($a, $b) { return count($b) - count($a); });
                    
                    // Flatten to ranked list (spaced out by club)
                    $rankedList = [];
                    while(count($byClub) > 0) {
                        foreach($byClub as $cId => &$members) {
                            if (count($members) > 0) {
                                $rankedList[] = array_shift($members);
                            }
                            if (count($members) == 0) {
                                unset($byClub[$cId]);
                            }
                        }
                    }

                    // 2. Fetch Max Lanes from DB
                    $stmtCls = $db->prepare("SELECT max_lanes FROM roll_event_details WHERE id = ?");
                    $stmtCls->execute([$classId]);
                    $classDetails = $stmtCls->fetch(PDO::FETCH_ASSOC);
                    $maxLanes = !empty($classDetails['max_lanes']) ? (int)$classDetails['max_lanes'] : 6;
                    
                    // 3. Serpentine Distribution
                    $totalSkaters = count($rankedList);
                    $totalHeats = max(1, (int)ceil($totalSkaters / $maxLanes));
                    $heats = array_fill(1, $totalHeats, []);
                    
                    foreach ($rankedList as $i => $sId) {
                        $cycle = floor($i / $totalHeats);
                        if ($cycle % 2 == 0) {
                            $heatIndex = $i % $totalHeats;
                        } else {
                            $heatIndex = $totalHeats - 1 - ($i % $totalHeats);
                        }
                        $heatNum = $heatIndex + 1;
                        $heats[$heatNum][] = $sId;
                    }

                    // 4. Insert to Database
                    $insert = $db->prepare("INSERT INTO roll_pelotons (event_id, skater_id, race_class_id, heat_name, start_grid) VALUES (?, ?, ?, ?, ?)");
                    
                    foreach ($heats as $heatNum => $members) {
                        $heatName = "Heat " . $heatNum;
                        $grid = 1;
                        foreach ($members as $sId) {
                            $insert->execute([$eventId, $sId, $classId, $heatName, $grid]);
                            $grid++;
                        }
                    }
                }
            }
            
            $_SESSION['flash_message'] = "Berhasil memproses $processedCount kelas secara berantai menggunakan algoritma Porserosi v3.0.";
            $_SESSION['flash_type'] = "success";
        }
        
        $url = getenv('APP_URL') . "/roll/admin/pelotons?distance_id=$distanceId&cat=" . urlencode($categoryName);
        header("Location: $url");
        exit;
    }
}
