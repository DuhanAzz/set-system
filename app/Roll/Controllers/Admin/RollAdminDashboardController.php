<?php

namespace App\Roll\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use PDO;

class RollAdminDashboardController extends Controller {

    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            header("Location: " . getenv('APP_URL') . "/roll/login");
            exit;
        }
    }

    public function index() {
        $db = Database::getInstance()->getConnection();
        $uid = $_SESSION['roll_user_id'] ?? 0;

        // 1. Get All Events for Switcher Dropdown
        $stmtAll = $db->prepare("SELECT id, event_name, status FROM roll_events WHERE user_id = ? ORDER BY id DESC");
        $stmtAll->execute([$uid]);
        $allEvents = $stmtAll->fetchAll(PDO::FETCH_ASSOC);

        // 2. Determine Active Event
        if (isset($_GET['switch_event_id'])) {
            $switchId = (int)$_GET['switch_event_id'];
            $isValid = false;
            foreach ($allEvents as $e) {
                if ($e['id'] == $switchId) {
                    $isValid = true;
                    break;
                }
            }
            if ($isValid) {
                $_SESSION['roll_admin_active_event_id'] = $switchId;
            } else {
                $_SESSION['flash_message'] = "Event tidak ditemukan atau Anda tidak memiliki akses.";
                $_SESSION['flash_type'] = "error";
            }
            header("Location: " . getenv('APP_URL') . "/roll/admin/dashboard");
            exit;
        }

        $eventId = (int)($_SESSION['roll_admin_active_event_id'] ?? 0);
        $isValidSession = false;
        if ($eventId > 0) {
            foreach ($allEvents as $e) {
                if ($e['id'] == $eventId) {
                    $isValidSession = true;
                    break;
                }
            }
        }

        if (!$isValidSession) {
            $eventId = $allEvents[0]['id'] ?? 0;
            if ($eventId > 0) {
                $_SESSION['roll_admin_active_event_id'] = $eventId;
            } else {
                unset($_SESSION['roll_admin_active_event_id']);
            }
        }

        // 3. Fetch Active Event Data
        $event = null;
        if ($eventId > 0) {
            $stmtEv = $db->prepare("SELECT * FROM roll_events WHERE id = ? AND user_id = ?");
            $stmtEv->execute([$eventId, $uid]);
            $event = $stmtEv->fetch(PDO::FETCH_ASSOC);
        }

        // Variables for View
        $eventName   = $event['event_name']       ?? 'Belum Ada Event Aktif';
        $eventLoc    = $event['event_location']   ?? '-';
        $eventDate   = $event['event_date_start'] ?? date('Y-m-d');
        $eventStatus = $event['status']           ?? 'Draft';

        // 4. Calculate Stats for this event
        $stats = ['atlet' => 0, 'entries' => 0, 'clubs' => 0, 'pending' => 0, 'paid' => 0, 'revenue' => 0];
        $chartLabels = [];
        $chartValues = [];
        
        if ($event) {
            // Entries
            $stats['entries'] = $db->prepare("SELECT COUNT(*) FROM roll_entries WHERE event_id = ?")
                ->execute([$eventId]) ? $db->query("SELECT COUNT(*) FROM roll_entries WHERE event_id = $eventId")->fetchColumn() : 0;
            $stmtEntry = $db->prepare("SELECT COUNT(*) FROM roll_entries WHERE event_id = ?");
            $stmtEntry->execute([$eventId]);
            $stats['entries'] = $stmtEntry->fetchColumn();

            // Athletes (Unique Skaters)
            $stmtSkater = $db->prepare("SELECT COUNT(DISTINCT skater_id) FROM roll_entries WHERE event_id = ?");
            $stmtSkater->execute([$eventId]);
            $stats['atlet'] = $stmtSkater->fetchColumn();

            // Clubs (Unique Clubs)
            $stmtClub = $db->prepare("SELECT COUNT(DISTINCT s.club_id) FROM roll_entries e JOIN roll_skaters s ON e.skater_id = s.id WHERE e.event_id = ?");
            $stmtClub->execute([$eventId]);
            $stats['clubs'] = $stmtClub->fetchColumn();

            // Sinkronisasi angka pembayaran & pemasukan dengan Laporan Keuangan (Klub + Token, dinamis)
            $financeReport = \App\Helpers\RollFinanceHelper::buildEventFinanceReport($db, $eventId);
            $stats['pending'] = $financeReport['totals']['count_pending'];
            $stats['paid']    = $financeReport['totals']['count_paid'];
            $stats['revenue'] = $financeReport['totals']['paid'];

            // Top 5 Clubs for Chart
            $stmtChart = $db->prepare("
                SELECT c.club_name, COUNT(e.id) as total
                FROM roll_entries e
                JOIN roll_skaters s ON e.skater_id = s.id
                JOIN roll_clubs c ON s.club_id = c.id
                WHERE e.event_id = ?
                GROUP BY c.id, c.club_name
                ORDER BY total DESC
                LIMIT 5
            ");
            $stmtChart->execute([$eventId]);
            $chartRows = $stmtChart->fetchAll(PDO::FETCH_ASSOC);
            foreach ($chartRows as $row) {
                $chartLabels[] = $row['club_name'];
                $chartValues[] = (int)$row['total'];
            }

            // --- PARTICIPANT BREAKDOWN LOGIC ---
            $breakdownData = [];
            
            $sqlBreakdown = "
                SELECT 
                    sc.class_name,
                    COALESCE(p.status, 'Unpaid') as pay_status,
                    a.group_name,
                    s.gender,
                    COUNT(DISTINCT s.id) as total_skaters
                FROM roll_entries e
                JOIN roll_skaters s ON e.skater_id = s.id
                LEFT JOIN roll_event_details ed ON e.race_class_id = ed.id
                LEFT JOIN roll_ref_skate_classes sc ON ed.skate_class_id = sc.id
                LEFT JOIN roll_ref_age_groups a ON ed.age_group_id = a.id
                LEFT JOIN roll_payments p ON p.club_id = s.club_id AND p.event_id = e.event_id
                WHERE e.event_id = ?
                GROUP BY sc.class_name, pay_status, a.group_name, s.gender
            ";
            $stmtBreakdown = $db->prepare($sqlBreakdown);
            $stmtBreakdown->execute([$eventId]);
            $breakdownRows = $stmtBreakdown->fetchAll(PDO::FETCH_ASSOC);
            
            foreach($breakdownRows as $r) {
                $rawClass = strtolower($r['class_name'] ?? '');
                $cat = 'Lainnya';
                if (strpos($rawClass, 'speed') !== false) $cat = 'Speed';
                elseif (strpos($rawClass, 'standar') !== false) $cat = 'Standart';
                elseif (strpos($rawClass, 'pemula') !== false) $cat = 'Pemula';
                
                // Terverifikasi jika Paid, selain itu Belum Terverifikasi
                $status = ($r['pay_status'] === 'Paid') ? 'Terverifikasi' : 'Belum Terverifikasi';
                $ku = $r['group_name'] ?: 'Tanpa KU';
                $gender = ($r['gender'] == 'M') ? 'Putra' : 'Putri';
                $count = (int)$r['total_skaters'];

                if (!isset($breakdownData[$cat])) {
                    $breakdownData[$cat] = [
                        'Terverifikasi' => ['total' => 0, 'details' => []],
                        'Belum Terverifikasi' => ['total' => 0, 'details' => []]
                    ];
                }
                
                $breakdownData[$cat][$status]['total'] += $count;
                
                if (!isset($breakdownData[$cat][$status]['details'][$ku])) {
                    $breakdownData[$cat][$status]['details'][$ku] = ['Putra' => 0, 'Putri' => 0];
                }
                $breakdownData[$cat][$status]['details'][$ku][$gender] += $count;
            }
            
            // Sort keys
            ksort($breakdownData);
            foreach ($breakdownData as $cat => &$stat) {
                foreach (['Terverifikasi', 'Belum Terverifikasi'] as $st) {
                    ksort($stat[$st]['details']);
                }
            }
            unset($stat);
        }

        return $this->view('roll/admin/dashboard/index', [
            'allEvents'    => $allEvents,
            'eventId'      => $eventId,
            'eventName'    => $eventName,
            'eventLoc'     => $eventLoc,
            'eventDate'    => $eventDate,
            'eventStatus'  => $eventStatus,
            'stats'        => $stats,
            'breakdownData'=> $breakdownData ?? []
        ]);
    }

    /**
     * Agregasi data klub/kontingen partisipan dari baris entri, pembayaran klub, pembayaran manual/token, dan user PIC
     * tanpa duplikasi baris akibat JOIN multi-user atau multi-pembayaran.
     */
    public static function aggregateClubParticipantsFromRaw(
        array $entries,
        array $clubPayments,
        array $manualPayments,
        array $usersByClub
    ): array {
        $paidClubIds = [];
        foreach ($clubPayments as $cp) {
            if (($cp['status'] ?? '') === 'Paid' && !empty($cp['club_id'])) {
                $paidClubIds[(int)$cp['club_id']] = true;
            }
        }

        $manualByInv = [];
        foreach ($manualPayments as $mp) {
            $code = strtolower(trim((string)($mp['invoice_code'] ?? '')));
            if ($code === '') continue;
            $existing = $manualByInv[$code] ?? null;
            if (!$existing || ($mp['status'] ?? '') === 'Paid') {
                $manualByInv[$code] = [
                    'status'        => (string)($mp['status'] ?? 'Unpaid'),
                    'club_id'       => (int)($mp['club_id'] ?? 0),
                    'club_name'     => trim((string)($mp['club_name'] ?? '')),
                    'club_province' => trim((string)($mp['club_province'] ?? '')),
                ];
            }
        }

        $clubsMap = [];
        foreach ($entries as $row) {
            $entryId = (int)($row['entry_id'] ?? 0);
            $skaterId = (int)($row['skater_id'] ?? 0);
            if ($entryId <= 0 || $skaterId <= 0) continue;

            $invCode = trim((string)($row['manual_invoice_code'] ?? ''));
            $isManual = !empty($row['is_manual']) || $invCode !== '';
            $eClubId = (int)($row['entry_club_id'] ?? 0);
            $sClubId = (int)($row['skater_club_id'] ?? 0);
            $manRow = ($isManual && $invCode !== '') ? ($manualByInv[strtolower($invCode)] ?? null) : null;
            $manClubId = (int)($manRow['club_id'] ?? 0);

            if ($isManual) {
                $isPaid = ($manRow && $manRow['status'] === 'Paid');
            } else {
                $isPaid = ($eClubId > 0 && isset($paidClubIds[$eClubId]))
                    || ($sClubId > 0 && isset($paidClubIds[$sClubId]));
            }

            $ownerClubId = $eClubId ?: $manClubId ?: $sClubId;
            $groupKey = $ownerClubId > 0
                ? ('club_' . $ownerClubId)
                : ('inv_' . ($invCode !== '' ? strtolower($invCode) : '0'));

            if (!isset($clubsMap[$groupKey])) {
                $userInfo = $ownerClubId > 0 ? ($usersByClub[$ownerClubId] ?? []) : [];
                $clubName = trim((string)($row['club_name'] ?? '')) ?: (string)($manRow['club_name'] ?? '');
                $clubProv = trim((string)($row['club_province'] ?? '')) ?: (string)($manRow['club_province'] ?? '');
                if ($clubName === '') {
                    $clubName = $ownerClubId > 0
                        ? ('Klub #' . $ownerClubId)
                        : ($invCode !== '' ? ('Token ' . $invCode) : 'Tanpa Klub');
                }
                $clubsMap[$groupKey] = [
                    'id'                 => $ownerClubId,
                    'club_name'          => $clubName,
                    'club_province'      => $clubProv,
                    'pic_name'           => (string)($userInfo['pic_name'] ?? ''),
                    'phone'              => (string)($userInfo['phone'] ?? ''),
                    '_skaters'           => [],
                    '_entries'           => [],
                    'verified_entries'   => 0,
                    'unverified_entries' => 0,
                ];
            }

            $clubsMap[$groupKey]['_skaters'][$skaterId] = true;
            if (!isset($clubsMap[$groupKey]['_entries'][$entryId])) {
                $clubsMap[$groupKey]['_entries'][$entryId] = true;
                if ($isPaid) {
                    $clubsMap[$groupKey]['verified_entries']++;
                } else {
                    $clubsMap[$groupKey]['unverified_entries']++;
                }
            }
        }

        $verifiedClubs = [];
        $unverifiedClubs = [];
        foreach ($clubsMap as $club) {
            $club['total_athletes'] = count($club['_skaters']);
            $club['total_entries'] = count($club['_entries']);
            unset($club['_skaters'], $club['_entries']);

            if ($club['verified_entries'] > 0) {
                $verifiedClubs[] = $club;
            } else {
                $unverifiedClubs[] = $club;
            }
        }

        $sortByName = static fn($a, $b) => strcasecmp((string)$a['club_name'], (string)$b['club_name']);
        usort($verifiedClubs, $sortByName);
        usort($unverifiedClubs, $sortByName);

        return [
            'verifiedClubs'   => $verifiedClubs,
            'unverifiedClubs' => $unverifiedClubs,
            'totalClubs'      => count($verifiedClubs) + count($unverifiedClubs),
        ];
    }

    private function buildEventClubsSummary(PDO $db, int $eventId): array {
        $stmtEv = $db->prepare("SELECT * FROM roll_events WHERE id = ?");
        $stmtEv->execute([$eventId]);
        $event = $stmtEv->fetch(PDO::FETCH_ASSOC) ?: [];

        try {
            $db->exec("ALTER TABLE roll_clubs ADD COLUMN province VARCHAR(100) NULL DEFAULT NULL");
        } catch (\Throwable $e) {}

        $stmtEntries = $db->prepare("
            SELECT e.id as entry_id, e.skater_id, e.club_id as entry_club_id,
                   e.is_manual, e.manual_invoice_code, s.club_id as skater_club_id,
                   COALESCE(ec.club_name, sc.club_name) as club_name,
                   COALESCE(NULLIF(ec.province, ''), NULLIF(sc.province, ''), '') as club_province
            FROM roll_entries e
            JOIN roll_skaters s ON e.skater_id = s.id
            LEFT JOIN roll_clubs ec ON NULLIF(e.club_id, 0) = ec.id
            LEFT JOIN roll_clubs sc ON NULLIF(s.club_id, 0) = sc.id
            WHERE e.event_id = ?
        ");
        $stmtEntries->execute([$eventId]);
        $entries = $stmtEntries->fetchAll(PDO::FETCH_ASSOC);

        $stmtPayClub = $db->prepare("SELECT club_id, status FROM roll_payments WHERE event_id = ?");
        $stmtPayClub->execute([$eventId]);
        $clubPayments = $stmtPayClub->fetchAll(PDO::FETCH_ASSOC);

        $stmtPayMan = $db->prepare("
            SELECT m.club_id, m.invoice_code, m.status, mc.club_name, COALESCE(mc.province, '') as club_province
            FROM roll_manual_payments m
            LEFT JOIN roll_clubs mc ON NULLIF(m.club_id, 0) = mc.id
            WHERE m.event_id = ?
        ");
        $stmtPayMan->execute([$eventId]);
        $manualPayments = $stmtPayMan->fetchAll(PDO::FETCH_ASSOC);

        $usersByClub = [];
        try {
            $stmtUsers = $db->query("SELECT club_id, nama_lengkap, phone FROM roll_users WHERE club_id IS NOT NULL AND club_id > 0 ORDER BY id ASC");
            foreach ($stmtUsers->fetchAll(PDO::FETCH_ASSOC) as $u) {
                $cid = (int)$u['club_id'];
                if (!isset($usersByClub[$cid])) {
                    $usersByClub[$cid] = ['pic_name' => '', 'phone' => ''];
                }
                if ($usersByClub[$cid]['pic_name'] === '' && !empty($u['nama_lengkap'])) {
                    $usersByClub[$cid]['pic_name'] = trim((string)$u['nama_lengkap']);
                }
                if ($usersByClub[$cid]['phone'] === '' && !empty($u['phone'])) {
                    $usersByClub[$cid]['phone'] = trim((string)$u['phone']);
                }
            }
        } catch (\Throwable $e) {}

        $grouped = self::aggregateClubParticipantsFromRaw($entries, $clubPayments, $manualPayments, $usersByClub);
        $grouped['event'] = $event;
        return $grouped;
    }

    public function clubs() {
        $db = Database::getInstance()->getConnection();
        $eventId = (int)($_SESSION['roll_admin_active_event_id'] ?? 0);
        if ($eventId == 0) {
            header("Location: " . getenv('APP_URL') . "/roll/admin/dashboard");
            exit;
        }

        $data = $this->buildEventClubsSummary($db, $eventId);

        return $this->view('roll/admin/dashboard/clubs', [
            'event'           => $data['event'],
            'verifiedClubs'   => $data['verifiedClubs'],
            'unverifiedClubs' => $data['unverifiedClubs'],
            'totalClubs'      => $data['totalClubs'],
        ]);
    }

    public function printClubs() {
        $db = Database::getInstance()->getConnection();
        $eventId = (int)($_SESSION['roll_admin_active_event_id'] ?? 0);
        if ($eventId == 0) {
            header("Location: " . getenv('APP_URL') . "/roll/admin/dashboard");
            exit;
        }

        $data = $this->buildEventClubsSummary($db, $eventId);

        return $this->view('roll/admin/dashboard/print_clubs', [
            'event'           => $data['event'],
            'verifiedClubs'   => $data['verifiedClubs'],
            'unverifiedClubs' => $data['unverifiedClubs'],
        ]);
    }

    public function api_breakdown_detail() {
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            echo json_encode(['error' => 'Unauthorized']);
            exit;
        }

        $db = \App\Core\Database::getInstance()->getConnection();
        $eventId = $_SESSION['roll_admin_active_event_id'] ?? 0;
        
        $cat = $_GET['cat'] ?? '';
        $status = $_GET['status'] ?? '';
        $ku = $_GET['ku'] ?? '';
        $gender = $_GET['gender'] ?? '';

        $sql = "
            SELECT DISTINCT
                s.skater_name, cl.club_name, sc.class_name
            FROM roll_entries e
            JOIN roll_skaters s ON e.skater_id = s.id
            LEFT JOIN roll_clubs cl ON s.club_id = cl.id
            LEFT JOIN roll_event_details ed ON e.race_class_id = ed.id
            LEFT JOIN roll_ref_skate_classes sc ON ed.skate_class_id = sc.id
            LEFT JOIN roll_ref_age_groups a ON ed.age_group_id = a.id
            LEFT JOIN roll_payments p ON p.club_id = s.club_id AND p.event_id = e.event_id
            WHERE e.event_id = ?
        ";

        $params = [$eventId];

        if ($status === 'Terverifikasi') {
            $sql .= " AND COALESCE(p.status, 'Unpaid') = 'Paid'";
        } else {
            $sql .= " AND COALESCE(p.status, 'Unpaid') != 'Paid'";
        }

        if ($ku === 'Tanpa KU') {
            $sql .= " AND (a.group_name IS NULL OR a.group_name = '')";
        } else {
            $sql .= " AND a.group_name = ?";
            $params[] = $ku;
        }

        if ($gender === 'Putra') {
            $sql .= " AND s.gender = 'M'";
        } else {
            $sql .= " AND (s.gender != 'M' OR s.gender IS NULL)";
        }

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $filteredRows = [];
        foreach ($rows as $r) {
            $rawClass = strtolower($r['class_name'] ?? '');
            $rCat = 'Lainnya';
            if (strpos($rawClass, 'speed') !== false) $rCat = 'Speed';
            elseif (strpos($rawClass, 'standar') !== false) $rCat = 'Standart';
            elseif (strpos($rawClass, 'pemula') !== false) $rCat = 'Pemula';

            if ($rCat === $cat) {
                $r['class_name'] = $r['class_name'] ?: '<i>(Tidak ada / Dihapus)</i>';
                $r['club_name'] = $r['club_name'] ?: '<i>(Tidak ada klub)</i>';
                $filteredRows[] = $r;
            }
        }

        echo json_encode($filteredRows);
        exit;
    }

}
