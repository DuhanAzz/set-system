<?php
namespace App\Roll\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use PDO;

class RollBibController extends Controller {
    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        if (!isset($_SESSION['roll_user_id']) || !in_array($_SESSION['role'], ['admin', 'superadmin'])) {
            header("Location: " . getenv('APP_URL') . "/roll/login");
            exit;
        }
    }

    private static function ensureBibHistoryTable($db): void {
        try {
            $db->exec("
                CREATE TABLE IF NOT EXISTS roll_event_bibs (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    event_id INT NOT NULL,
                    skater_id INT DEFAULT 0,
                    skater_name_norm VARCHAR(191) NOT NULL,
                    birth_date VARCHAR(20) DEFAULT '',
                    owner_club_id INT DEFAULT 0,
                    bib_number VARCHAR(20) NOT NULL,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    KEY idx_event_name (event_id, skater_name_norm),
                    KEY idx_event_skater (event_id, skater_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        } catch (\Throwable $e) {}
    }

    private static function formatGenderLabel(?string $rawGender): string {
        $g = strtolower(trim((string)$rawGender));
        if (in_array($g, ['m', 'male', 'l', 'man', 'putra', 'pa'], true)) return 'Putra';
        if (in_array($g, ['f', 'female', 'p', 'woman', 'putri', 'pi'], true)) return 'Putri';
        return $rawGender !== null && trim($rawGender) !== '' ? trim($rawGender) : '-';
    }

    public static function normalizeSkaterName(string $name): string {
        return preg_replace('/\s+/', ' ', strtolower(trim($name))) ?? '';
    }

    /**
     * Selesaikan penugasan & penyamaan Nomor BIB:
     * - Menyamakan atlet berdasarkan skater_id atau nama yang sama meski gender berbeda
     *   (prioritas nama+tgl lahir / nama+klub, lalu fallback nama sama bila tidak bentrok tgl lahir antar klub).
     * - Menyatukan BIB ganda milik nama atlet yang sama ke nomor terkecil yang sudah ada.
     * - Memulihkan BIB lama dari $storedBibRows bila entri sempat terhapus & di-input ulang.
     */
    public static function resolveBibAssignmentsFromRaw(array $entries, array $storedBibRows = []): array {
        $groups = [];
        $groupBySkaterId = [];
        $groupsByName = [];

        $attachToGroup = function (array $row, bool $isEntry) use (&$groups, &$groupBySkaterId, &$groupsByName): void {
            $sid = (int)($row['skater_id'] ?? 0);
            $normName = self::normalizeSkaterName((string)($row['skater_name'] ?? ($row['skater_name_norm'] ?? '')));
            $birth = trim((string)($row['birth_date'] ?? ''));
            $clubId = (int)($row['owner_club_id'] ?? 0);

            $targetGid = null;
            if ($sid > 0 && isset($groupBySkaterId[$sid])) {
                $targetGid = $groupBySkaterId[$sid];
            } elseif ($normName !== '' && !empty($groupsByName[$normName])) {
                // 1) Cocokkan tanggal lahir sama
                if ($birth !== '') {
                    foreach ($groupsByName[$normName] as $gid) {
                        if ($groups[$gid]['birth_date'] !== '' && $groups[$gid]['birth_date'] === $birth) {
                            $targetGid = $gid;
                            break;
                        }
                    }
                }
                // 2) Cocokkan klub sama (mis. ganti gender atau edit tgl lahir di klub yang sama)
                if ($targetGid === null && $clubId > 0) {
                    foreach ($groupsByName[$normName] as $gid) {
                        if (in_array($clubId, $groups[$gid]['club_ids'], true)) {
                            $targetGid = $gid;
                            break;
                        }
                    }
                }
                // 3) Fallback ke nama yang sama selama tidak jelas-jelas dua orang berbeda (beda klub & beda tgl lahir)
                if ($targetGid === null) {
                    foreach ($groupsByName[$normName] as $gid) {
                        $gBirth = $groups[$gid]['birth_date'];
                        $diffBirth = ($birth !== '' && $gBirth !== '' && $birth !== $gBirth);
                        $diffClub = ($clubId > 0 && !empty($groups[$gid]['club_ids']) && !in_array($clubId, $groups[$gid]['club_ids'], true));
                        if (!($diffBirth && $diffClub)) {
                            $targetGid = $gid;
                            break;
                        }
                    }
                }
            }

            if ($targetGid === null) {
                $targetGid = count($groups);
                $groups[$targetGid] = [
                    'skater_id'     => $sid,
                    'norm_name'     => $normName,
                    'birth_date'    => $birth,
                    'club_ids'      => $clubId > 0 ? [$clubId] : [],
                    'entries'       => [],
                    'existing_bibs' => [],
                    'has_paid'      => false,
                ];
                if ($normName !== '') {
                    $groupsByName[$normName][] = $targetGid;
                }
            } else {
                if ($groups[$targetGid]['birth_date'] === '' && $birth !== '') {
                    $groups[$targetGid]['birth_date'] = $birth;
                }
                if ($clubId > 0 && !in_array($clubId, $groups[$targetGid]['club_ids'], true)) {
                    $groups[$targetGid]['club_ids'][] = $clubId;
                }
                if ($groups[$targetGid]['skater_id'] <= 0 && $sid > 0) {
                    $groups[$targetGid]['skater_id'] = $sid;
                }
            }

            if ($sid > 0 && !isset($groupBySkaterId[$sid])) {
                $groupBySkaterId[$sid] = $targetGid;
            }

            $bibRaw = trim((string)($row['bib_number'] ?? ''));
            if ($bibRaw !== '' && (int)ltrim($bibRaw, '0') > 0) {
                $groups[$targetGid]['existing_bibs'][] = $bibRaw;
            }
            if ($isEntry) {
                $groups[$targetGid]['entries'][] = $row;
                if (!empty($row['is_paid'])) {
                    $groups[$targetGid]['has_paid'] = true;
                }
            }
        };

        // Masukkan entri dulu agar urutan registrasi/klub menentukan pengelompokan, lalu tempel riwayat BIB tersimpan
        foreach ($entries as $eRow) {
            $attachToGroup($eRow, true);
        }
        foreach ($storedBibRows as $sRow) {
            $attachToGroup($sRow, false);
        }

        $usedBibInts = [];
        $maxExistingInt = 0;
        $groupWinningBib = [];

        foreach ($groups as $gid => $grp) {
            $bestInt = null;
            foreach ($grp['existing_bibs'] as $b) {
                $num = (int)$b;
                if ($num <= 0) continue;
                if ($num > $maxExistingInt) $maxExistingInt = $num;
                if ($bestInt === null || $num < $bestInt) {
                    $bestInt = $num;
                }
            }
            if ($bestInt !== null) {
                $groupWinningBib[$gid] = str_pad((string)$bestInt, 3, '0', STR_PAD_LEFT);
                $usedBibInts[$bestInt] = true;
            }
        }

        $counter = $maxExistingInt + 1;
        $newBibCount = 0;
        $filledEntries = 0;
        $unifiedEntries = 0;
        $updates = [];
        $persistRecords = [];

        foreach ($groups as $gid => $grp) {
            if (empty($grp['entries']) && !isset($groupWinningBib[$gid])) {
                continue;
            }

            $targetBib = $groupWinningBib[$gid] ?? null;
            $hasExistingTargetBib = ($targetBib !== null);
            if ($targetBib === null && $grp['has_paid']) {
                while (isset($usedBibInts[$counter])) {
                    $counter++;
                }
                $targetBib = str_pad((string)$counter, 3, '0', STR_PAD_LEFT);
                $usedBibInts[$counter] = true;
                $counter++;
                $newBibCount++;
            }

            if ($targetBib === null) {
                continue;
            }

            foreach ($grp['entries'] as $ent) {
                $curBib = trim((string)($ent['bib_number'] ?? ''));
                $curNorm = $curBib !== '' ? str_pad((string)((int)$curBib), 3, '0', STR_PAD_LEFT) : '';
                $needsUpdate = ($curBib === '' || $curNorm !== $targetBib || $curBib !== $targetBib);
                if ($needsUpdate && (!empty($ent['is_paid']) || $curBib !== '' || $hasExistingTargetBib)) {
                    $updates[] = [
                        'entry_id'   => (int)$ent['entry_id'],
                        'bib_number' => $targetBib,
                    ];
                    if ($curBib === '') {
                        $filledEntries++;
                    } else {
                        $unifiedEntries++;
                    }
                }
            }

            if ($grp['norm_name'] !== '') {
                $persistRecords[] = [
                    'skater_id'        => (int)$grp['skater_id'],
                    'skater_name_norm' => $grp['norm_name'],
                    'birth_date'       => $grp['birth_date'],
                    'owner_club_id'    => (int)($grp['club_ids'][0] ?? 0),
                    'bib_number'       => $targetBib,
                ];
            }
        }

        return [
            'updates'          => $updates,
            'persist_records'  => $persistRecords,
            'new_bib_count'    => $newBibCount,
            'filled_entries'   => $filledEntries,
            'unified_entries'  => $unifiedEntries,
        ];
    }

    public function index() {
        $db = Database::getInstance()->getConnection();
        $eventId = (int)($_SESSION['roll_admin_active_event_id'] ?? 0);
        
        $clubs = [];
        if ($eventId > 0) {
            $stmtEntries = $db->prepare("
                SELECT e.id as entry_id, e.skater_id, e.is_manual, e.manual_invoice_code,
                       COALESCE(NULLIF(e.club_id, 0), s.club_id) as owner_club_id,
                       e.club_id as entry_club_id, s.club_id as skater_club_id,
                       c.club_name, c.city_province
                FROM roll_entries e
                JOIN roll_skaters s ON e.skater_id = s.id
                LEFT JOIN roll_clubs c ON COALESCE(NULLIF(e.club_id, 0), s.club_id) = c.id
                WHERE e.event_id = ?
            ");
            $stmtEntries->execute([$eventId]);
            $entries = $stmtEntries->fetchAll(PDO::FETCH_ASSOC);

            $paidClubIds = [];
            $clubPayStatus = [];
            $stmtPay = $db->prepare("SELECT club_id, status FROM roll_payments WHERE event_id = ?");
            $stmtPay->execute([$eventId]);
            foreach ($stmtPay->fetchAll(PDO::FETCH_ASSOC) as $p) {
                $cid = (int)$p['club_id'];
                if ($cid <= 0) continue;
                if (($p['status'] ?? '') === 'Paid') {
                    $paidClubIds[$cid] = true;
                    $clubPayStatus[$cid] = 'Paid';
                } elseif (!isset($clubPayStatus[$cid])) {
                    $clubPayStatus[$cid] = (string)($p['status'] ?? 'Unpaid');
                }
            }

            $manualByInv = [];
            $stmtMan = $db->prepare("SELECT invoice_code, status, club_id FROM roll_manual_payments WHERE event_id = ?");
            $stmtMan->execute([$eventId]);
            foreach ($stmtMan->fetchAll(PDO::FETCH_ASSOC) as $m) {
                $inv = strtolower(trim((string)($m['invoice_code'] ?? '')));
                if ($inv === '') continue;
                if (!isset($manualByInv[$inv]) || ($m['status'] ?? '') === 'Paid') {
                    $manualByInv[$inv] = $m;
                }
            }

            $clubsMap = [];
            foreach ($entries as $row) {
                $inv = strtolower(trim((string)($row['manual_invoice_code'] ?? '')));
                $isManual = !empty($row['is_manual']) || $inv !== '';
                $manRow = ($isManual && $inv !== '') ? ($manualByInv[$inv] ?? null) : null;
                $cid = (int)($row['owner_club_id'] ?? 0) ?: (int)($manRow['club_id'] ?? 0);
                if ($cid <= 0) continue;

                $isPaid = $isManual
                    ? ($manRow && ($manRow['status'] ?? '') === 'Paid')
                    : (!empty($paidClubIds[(int)($row['entry_club_id'] ?? 0)]) || !empty($paidClubIds[(int)($row['skater_club_id'] ?? 0)]));

                if (!isset($clubsMap[$cid])) {
                    $clubsMap[$cid] = [
                        'id'             => $cid,
                        'club_name'      => $row['club_name'] ?: ('Klub #' . $cid),
                        'city_province'  => $row['city_province'] ?? '-',
                        'payment_status' => $clubPayStatus[$cid] ?? 'Unpaid',
                        '_skaters'       => [],
                        '_paid_count'    => 0,
                    ];
                }
                $clubsMap[$cid]['_skaters'][(int)$row['skater_id']] = true;
                if ($isPaid) {
                    $clubsMap[$cid]['_paid_count']++;
                    $clubsMap[$cid]['payment_status'] = 'Paid';
                } elseif ($clubsMap[$cid]['payment_status'] !== 'Paid' && $manRow && !empty($manRow['status'])) {
                    $clubsMap[$cid]['payment_status'] = (string)$manRow['status'];
                }
            }

            foreach ($clubsMap as $cid => $c) {
                $c['total_athletes'] = count($c['_skaters']);
                unset($c['_skaters'], $c['_paid_count']);
                $clubs[] = $c;
            }
            usort($clubs, static fn($a, $b) => strcasecmp((string)$a['club_name'], (string)$b['club_name']));
        }

        return $this->view('roll/admin/bibs/index', ['clubs' => $clubs, 'eventId' => $eventId]);
    }

    public function detail() {
        $db = Database::getInstance()->getConnection();
        $eventId = (int)($_SESSION['roll_admin_active_event_id'] ?? 0);
        $clubId = (int)($_GET['club_id'] ?? 0);

        if ($eventId == 0 || $clubId == 0) {
            header("Location: " . getenv('APP_URL') . "/roll/admin/bibs");
            exit;
        }

        // Fetch club details
        $stmtClub = $db->prepare("SELECT club_name FROM roll_clubs WHERE id = ?");
        $stmtClub->execute([$clubId]);
        $club = $stmtClub->fetch(PDO::FETCH_ASSOC);

        // Fetch athletes and their classes for this club in this event
        $stmt = $db->prepare("
            SELECT s.id as skater_id, s.skater_name, s.gender,
                   MAX(NULLIF(e.bib_number, '')) as bib_number,
                   GROUP_CONCAT(DISTINCT CONCAT(COALESCE(sc.class_name, ''), ' ', COALESCE(d.distance_name, '')) ORDER BY ed.race_number ASC SEPARATOR '||') as classes
            FROM roll_entries e
            JOIN roll_skaters s ON e.skater_id = s.id
            JOIN roll_event_details ed ON e.race_class_id = ed.id
            LEFT JOIN roll_ref_skate_classes sc ON ed.skate_class_id = sc.id
            LEFT JOIN roll_ref_distances d ON ed.distance_id = d.id
            WHERE e.event_id = ? AND COALESCE(NULLIF(e.club_id, 0), s.club_id) = ?
            GROUP BY s.id, s.skater_name, s.gender
            ORDER BY s.gender ASC, s.skater_name ASC
        ");
        $stmt->execute([$eventId, $clubId]);
        $athletes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($athletes as &$a) {
            $a['gender'] = self::formatGenderLabel($a['gender'] ?? '');
        }
        unset($a);

        return $this->view('roll/admin/bibs/detail', [
            'clubName' => $club['club_name'] ?? 'Unknown',
            'athletes' => $athletes
        ]);
    }

    public function generate() {
        $eventId = (int)($_SESSION['roll_admin_active_event_id'] ?? 0);
        $db = Database::getInstance()->getConnection();
        
        if ($eventId == 0) {
            $_SESSION['flash_message'] = "Event ID tidak valid.";
            $_SESSION['flash_type'] = "error";
            header("Location: " . getenv('APP_URL') . "/roll/admin/bibs");
            exit;
        }

        self::ensureBibHistoryTable($db);

        // Ambil seluruh entri di event ini + status pembayaran masing-masing
        $stmt = $db->prepare("
            SELECT e.id as entry_id, e.race_class_id, e.skater_id, e.bib_number, e.is_manual, e.manual_invoice_code,
                   e.club_id as entry_club_id, s.club_id as skater_club_id,
                   COALESCE(NULLIF(e.club_id, 0), s.club_id) as owner_club_id,
                   s.skater_name, s.birth_date, s.gender,
                   c.club_name
            FROM roll_entries e
            JOIN roll_skaters s ON e.skater_id = s.id
            LEFT JOIN roll_clubs c ON COALESCE(NULLIF(e.club_id, 0), s.club_id) = c.id
            WHERE e.event_id = ?
            ORDER BY c.club_name ASC, s.gender ASC, s.skater_name ASC, e.id ASC
        ");
        $stmt->execute([$eventId]);
        $rawEntries = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($rawEntries)) {
            $_SESSION['flash_message'] = "Belum ada entri peserta pada event ini.";
            $_SESSION['flash_type'] = "error";
            header("Location: " . getenv('APP_URL') . "/roll/admin/bibs");
            exit;
        }

        $paidClubIds = [];
        $stmtPay = $db->prepare("SELECT club_id FROM roll_payments WHERE event_id = ? AND status = 'Paid'");
        $stmtPay->execute([$eventId]);
        foreach ($stmtPay->fetchAll(PDO::FETCH_COLUMN) as $cid) {
            $paidClubIds[(int)$cid] = true;
        }

        $paidManualInvs = [];
        $stmtMan = $db->prepare("SELECT invoice_code FROM roll_manual_payments WHERE event_id = ? AND status = 'Paid'");
        $stmtMan->execute([$eventId]);
        foreach ($stmtMan->fetchAll(PDO::FETCH_COLUMN) as $inv) {
            $normInv = strtolower(trim((string)$inv));
            if ($normInv !== '') $paidManualInvs[$normInv] = true;
        }

        $pelotonPairs = [];
        try {
            $stmtPel = $db->prepare("SELECT race_class_id, skater_id FROM roll_pelotons WHERE event_id = ?");
            $stmtPel->execute([$eventId]);
            foreach ($stmtPel->fetchAll(PDO::FETCH_ASSOC) as $pr) {
                $pelotonPairs[(int)$pr['race_class_id'] . '|' . (int)$pr['skater_id']] = true;
            }
        } catch (\Throwable $e) {}

        $hasAnyPaid = false;
        foreach ($rawEntries as &$ent) {
            $inv = strtolower(trim((string)($ent['manual_invoice_code'] ?? '')));
            $isManualWithInv = ($inv !== '');
            $paidClub = !empty($paidClubIds[(int)($ent['entry_club_id'] ?? 0)]) || !empty($paidClubIds[(int)($ent['skater_club_id'] ?? 0)]);
            $inPeloton = !empty($pelotonPairs[(int)($ent['race_class_id'] ?? 0) . '|' . (int)($ent['skater_id'] ?? 0)]);
            $isPaid = $isManualWithInv
                ? (!empty($paidManualInvs[$inv]) || $inPeloton)
                : ($paidClub || $inPeloton);
            $ent['is_paid'] = $isPaid ? 1 : 0;
            if ($isPaid) $hasAnyPaid = true;
        }
        unset($ent);

        if (!$hasAnyPaid) {
            $_SESSION['flash_message'] = "Tidak ada atlet dengan status Lunas (Paid) untuk di-generate BIB-nya.";
            $_SESSION['flash_type'] = "error";
            header("Location: " . getenv('APP_URL') . "/roll/admin/bibs");
            exit;
        }

        $storedBibRows = [];
        try {
            $stmtHist = $db->prepare("SELECT skater_id, skater_name_norm, birth_date, owner_club_id, bib_number FROM roll_event_bibs WHERE event_id = ?");
            $stmtHist->execute([$eventId]);
            $storedBibRows = $stmtHist->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {}

        $plan = self::resolveBibAssignmentsFromRaw($rawEntries, $storedBibRows);

        try {
            $db->beginTransaction();
            if (!empty($plan['updates'])) {
                $stmtUpdate = $db->prepare("UPDATE roll_entries SET bib_number = ? WHERE id = ? AND event_id = ?");
                foreach ($plan['updates'] as $upd) {
                    $stmtUpdate->execute([$upd['bib_number'], $upd['entry_id'], $eventId]);
                }
            }

            // Simpan/perbarui riwayat BIB per identitas atlet di event ini agar tidak hilang saat hapus/ganti kelas atau tim
            $db->prepare("DELETE FROM roll_event_bibs WHERE event_id = ?")->execute([$eventId]);
            if (!empty($plan['persist_records'])) {
                $stmtSaveHist = $db->prepare("
                    INSERT INTO roll_event_bibs (event_id, skater_id, skater_name_norm, birth_date, owner_club_id, bib_number)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                foreach ($plan['persist_records'] as $pr) {
                    $stmtSaveHist->execute([
                        $eventId,
                        $pr['skater_id'],
                        $pr['skater_name_norm'],
                        $pr['birth_date'],
                        $pr['owner_club_id'],
                        $pr['bib_number'],
                    ]);
                }
            }
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            $_SESSION['flash_message'] = "Gagal memproses BIB: " . $e->getMessage();
            $_SESSION['flash_type'] = "error";
            header("Location: " . getenv('APP_URL') . "/roll/admin/bibs");
            exit;
        }

        $parts = ["Berhasil membuat " . (int)$plan['new_bib_count'] . " Nomor BIB baru"];
        if ($plan['unified_entries'] > 0) {
            $parts[] = (int)$plan['unified_entries'] . " entri BIB ganda/ganti gender disamakan";
        }
        $_SESSION['flash_message'] = implode(', ', $parts) . " dan BIB lama tetap dipertahankan!";
        $_SESSION['flash_type'] = "success";
        header("Location: " . getenv('APP_URL') . "/roll/admin/bibs");
        exit;
    }

    public function print() {
        $eventId = (int)($_SESSION['roll_admin_active_event_id'] ?? 0);
        $db = Database::getInstance()->getConnection();
        
        if ($eventId == 0) {
            die("Event ID tidak valid.");
        }

        // Fetch Event Name
        $stmtEvt = $db->prepare("SELECT * FROM roll_events WHERE id = ?");
        $stmtEvt->execute([$eventId]);
        $event = $stmtEvt->fetch(PDO::FETCH_ASSOC);

        // Fetch all generated bibs
        $stmt = $db->prepare("
            SELECT DISTINCT e.bib_number, s.skater_name, s.gender, c.club_name
            FROM roll_entries e
            JOIN roll_skaters s ON e.skater_id = s.id
            LEFT JOIN roll_clubs c ON COALESCE(NULLIF(e.club_id, 0), s.club_id) = c.id
            WHERE e.event_id = ? AND e.bib_number IS NOT NULL AND e.bib_number != ''
            ORDER BY CAST(e.bib_number AS UNSIGNED) ASC
        ");
        $stmt->execute([$eventId]);
        $athletes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $this->view('roll/admin/bibs/print', [
            'event' => $event,
            'eventName' => $event['event_name'] ?? 'Kejuaraan',
            'athletes' => $athletes
        ]);
    }

    public function print_club() {
        $eventId = (int)($_SESSION['roll_admin_active_event_id'] ?? 0);
        $clubId = (int)($_GET['club_id'] ?? 0);
        $db = Database::getInstance()->getConnection();
        
        if ($eventId == 0 || $clubId == 0) {
            die("Event ID atau Club ID tidak valid.");
        }

        // Fetch Event Name
        $stmtEvt = $db->prepare("SELECT * FROM roll_events WHERE id = ?");
        $stmtEvt->execute([$eventId]);
        $event = $stmtEvt->fetch(PDO::FETCH_ASSOC);
        
        // Fetch Club Name
        $stmtClub = $db->prepare("SELECT club_name FROM roll_clubs WHERE id = ?");
        $stmtClub->execute([$clubId]);
        $clubName = $stmtClub->fetchColumn();

        // Fetch all generated bibs for this club
        $stmt = $db->prepare("
            SELECT DISTINCT e.bib_number, s.skater_name, s.gender, c.club_name
            FROM roll_entries e
            JOIN roll_skaters s ON e.skater_id = s.id
            LEFT JOIN roll_clubs c ON COALESCE(NULLIF(e.club_id, 0), s.club_id) = c.id
            WHERE e.event_id = ? AND COALESCE(NULLIF(e.club_id, 0), s.club_id) = ? AND e.bib_number IS NOT NULL AND e.bib_number != ''
            ORDER BY CAST(e.bib_number AS UNSIGNED) ASC
        ");
        $stmt->execute([$eventId, $clubId]);
        $athletes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if(empty($athletes)) {
            die("Belum ada Nomor BIB yang digenerate untuk klub ini.");
        }

        return $this->view('roll/admin/bibs/print', [
            'event' => $event,
            'eventName' => $event['event_name'] ?? 'Kejuaraan',
            'athletes' => $athletes,
            'customTitle' => 'Daftar Nomor BIB - ' . $clubName
        ]);
    }

    public function export_csv() {
        $eventId = (int)($_SESSION['roll_admin_active_event_id'] ?? 0);
        $db = Database::getInstance()->getConnection();
        
        if ($eventId == 0) {
            die("Event ID tidak valid.");
        }

        $stmt = $db->prepare("
            SELECT DISTINCT e.bib_number, s.skater_name, s.gender, c.club_name
            FROM roll_entries e
            JOIN roll_skaters s ON e.skater_id = s.id
            LEFT JOIN roll_clubs c ON COALESCE(NULLIF(e.club_id, 0), s.club_id) = c.id
            WHERE e.event_id = ? AND e.bib_number IS NOT NULL AND e.bib_number != ''
            ORDER BY CAST(e.bib_number AS UNSIGNED) ASC
        ");
        $stmt->execute([$eventId]);
        $athletes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $filename = "Export_BIB_Event_" . $eventId . "_" . date('Ymd_His') . ".csv";

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=' . $filename);

        $output = fopen('php://output', 'w');
        // Add CSV Headers
        fputcsv($output, ['Nomor BIB', 'Nama Atlet', 'Gender', 'Klub']);

        foreach ($athletes as $row) {
            // Use ="001" format to force Excel to treat the value as a string and keep leading zeros
            fputcsv($output, [
                '="' . $row['bib_number'] . '"',
                $row['skater_name'],
                $row['gender'],
                $row['club_name']
            ]);
        }

        fclose($output);
        exit;
    }
}
