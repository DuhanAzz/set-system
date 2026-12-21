<?php

namespace App\Roll\Controllers\Master;

use App\Core\Controller;
use App\Core\Database;
use PDO;

class RollUsersController extends Controller {

    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'master') {
            header("Location: " . getenv('APP_URL') . "/roll/login");
            exit;
        }
    }

    private function fetchUsersDataset(PDO $db, string $roleFilter, string $search): array {
        $whereClause = "WHERE 1=1";
        $params = [];

        if ($roleFilter === 'admin') {
            $whereClause .= " AND u.role = 'admin'";
        } elseif ($roleFilter === 'user') {
            $whereClause .= " AND u.role = 'user'";
        }

        if ($search !== '') {
            $whereClause .= " AND (u.username LIKE ? OR u.email LIKE ? OR u.nama_lengkap LIKE ? OR c.club_name LIKE ?)";
            $searchWildcard = '%' . $search . '%';
            $params[] = $searchWildcard;
            $params[] = $searchWildcard;
            $params[] = $searchWildcard;
            $params[] = $searchWildcard;
        }

        $query = "SELECT u.*, c.club_name, c.club_type, c.city_province as kota, c.province,
                         (SELECT COUNT(*) FROM roll_skaters WHERE club_id = c.id) as total_atlet,
                         (SELECT event_name FROM roll_events WHERE user_id = u.id ORDER BY id DESC LIMIT 1) as event_name,
                         (SELECT event_date_start FROM roll_events WHERE user_id = u.id ORDER BY id DESC LIMIT 1) as event_date_start,
                         (SELECT event_location FROM roll_events WHERE user_id = u.id ORDER BY id DESC LIMIT 1) as event_location
                  FROM roll_users u 
                  LEFT JOIN roll_clubs c ON u.club_id = c.id 
                  $whereClause
                  ORDER BY u.id DESC";
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function normalizeWaNumber(?string $raw): string {
        $digits = preg_replace('/[^0-9]/', '', (string)$raw);
        if ($digits === '' || $digits === null || strlen(ltrim($digits, '0')) < 6) {
            return '';
        }
        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }
        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }
        return $digits;
    }

    /**
     * Susun baris kontak klub/EO untuk kebutuhan ekspor undangan WA.
     *
     * @return array<int, array{no: int, entity_name: string, contact_name: string, wa_number: string, city: string, province: string, status: string}>
     */
    public static function buildContactExportRows(array $users, string $roleFilter): array {
        $rows = [];
        $no = 1;
        foreach ($users as $u) {
            $entityName = $roleFilter === 'admin'
                ? trim((string)($u['event_name'] ?? ''))
                : trim((string)($u['club_name'] ?? ''));
            if ($entityName === '') {
                $entityName = '-';
            }
            $rows[] = [
                'no'           => $no++,
                'entity_name'  => $entityName,
                'contact_name' => trim((string)($u['nama_lengkap'] ?? '')) ?: '-',
                'wa_number'    => self::normalizeWaNumber($u['phone'] ?? ''),
                'city'         => trim((string)($u['kota'] ?? '')) ?: '-',
                'province'     => trim((string)($u['province'] ?? '')) ?: '-',
                'status'       => trim((string)($u['account_status'] ?? 'pending')),
            ];
        }
        return $rows;
    }

    public function index() {
        $db = Database::getInstance()->getConnection();
        
        try { $db->exec("ALTER TABLE roll_clubs ADD COLUMN club_type ENUM('club','contingent','school') DEFAULT 'club'"); } catch (\Exception $ex) {}
        try { $db->exec("ALTER TABLE roll_clubs ADD COLUMN province VARCHAR(100) DEFAULT NULL"); } catch (\Exception $ex) {}
        try { $db->exec("ALTER TABLE roll_users ADD COLUMN temp_password VARCHAR(100) DEFAULT 'sepaturoda123'"); } catch (\Exception $ex) {}
        
        $roleFilter = $_GET['role'] ?? 'admin';
        $search = trim((string)($_GET['q'] ?? ''));
        $users = $this->fetchUsersDataset($db, $roleFilter, $search);

        return $this->view('roll/master/users/index', [
            'users' => $users,
            'targetRole' => $roleFilter,
            'search' => $search
        ]);
    }

    public function export_excel() {
        $db = Database::getInstance()->getConnection();
        $roleFilter = $_GET['role'] ?? 'user';
        $search = trim((string)($_GET['q'] ?? ''));
        $rows = self::buildContactExportRows($this->fetchUsersDataset($db, $roleFilter, $search), $roleFilter);

        $entityHeader = $roleFilter === 'admin' ? 'Nama Event' : 'Nama Club';
        $titleLabel = $roleFilter === 'admin' ? 'DAFTAR KONTAK EO / EVENT' : 'DAFTAR KONTAK KLUB & NARAHUBUNG (UNDANGAN WA)';

        $blocks = [
            '   <Row ss:Height="24"><Cell ss:MergeAcross="6" ss:StyleID="sTitle"><Data ss:Type="String">' . htmlspecialchars($titleLabel, ENT_XML1, 'UTF-8') . '</Data></Cell></Row>' . "\n",
            '   <Row ss:Height="18"><Cell ss:MergeAcross="6" ss:StyleID="sSub"><Data ss:Type="String">Diekspor pada: ' . date('d/m/Y H:i') . ' WIB | Total Data: ' . count($rows) . '</Data></Cell></Row>' . "\n",
        ];
        $hdr = '   <Row ss:Height="24">' . "\n";
        foreach (['No', $entityHeader, 'Nama Narahubung', 'No WA', 'Kota / Kabupaten', 'Provinsi', 'Status'] as $h) {
            $hdr .= \App\Helpers\RollMedalHelper::xmlCell($h, false, 'sHeader');
        }
        $blocks[] = $hdr . '   </Row>' . "\n";

        foreach ($rows as $r) {
            $blocks[] = '   <Row ss:Height="20">' . "\n"
                . \App\Helpers\RollMedalHelper::xmlCell($r['no'], true)
                . \App\Helpers\RollMedalHelper::xmlCell($r['entity_name'], false)
                . \App\Helpers\RollMedalHelper::xmlCell($r['contact_name'], false)
                . \App\Helpers\RollMedalHelper::xmlCell($r['wa_number'] !== '' ? $r['wa_number'] : '-', false)
                . \App\Helpers\RollMedalHelper::xmlCell($r['city'], false)
                . \App\Helpers\RollMedalHelper::xmlCell($r['province'], false)
                . \App\Helpers\RollMedalHelper::xmlCell(strtoupper($r['status']), false, 'sNum')
                . '   </Row>' . "\n";
        }

        $xml = \App\Helpers\RollMedalHelper::buildExcelWorkbookXml([[
            'name'   => $roleFilter === 'admin' ? 'Kontak EO' : 'Kontak Klub WA',
            'widths' => [45, 220, 180, 130, 140, 130, 80],
            'blocks' => $blocks,
        ]]);

        while (ob_get_level()) { ob_end_clean(); }
        $prefix = $roleFilter === 'admin' ? 'Kontak_EO' : 'Kontak_Club_WA';
        $filename = "{$prefix}_" . date('Ymd_His') . '.xls';
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');
        echo $xml;
        exit;
    }

    public function export_csv() {
        $db = Database::getInstance()->getConnection();
        $roleFilter = $_GET['role'] ?? 'user';
        $search = trim((string)($_GET['q'] ?? ''));
        $rows = self::buildContactExportRows($this->fetchUsersDataset($db, $roleFilter, $search), $roleFilter);

        $entityHeader = $roleFilter === 'admin' ? 'Nama_Event' : 'Nama_Club';

        while (ob_get_level()) { ob_end_clean(); }
        $prefix = $roleFilter === 'admin' ? 'Kontak_EO' : 'Kontak_Club_WA';
        $filename = "{$prefix}_" . date('Ymd_His') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
        fputcsv($out, ['No', $entityHeader, 'Nama_Narahubung', 'No_WA', 'Kota_Kabupaten', 'Provinsi', 'Status']);
        foreach ($rows as $r) {
            fputcsv($out, [
                $r['no'],
                $r['entity_name'],
                $r['contact_name'],
                $r['wa_number'],
                $r['city'],
                $r['province'],
                strtoupper($r['status']),
            ]);
        }
        fclose($out);
        exit;
    }

    public function store() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $db = Database::getInstance()->getConnection();
            $user_id = $_POST['user_id'] ?? null;
            $username = $_POST['username'] ?? '';
            $password = $_POST['password'] ?? '';
            $role = $_POST['role'] ?? 'user';
            $nama_lengkap = $_POST['nama_lengkap'] ?? '';
            $email = $_POST['email'] ?? '';
            $phone = $_POST['phone'] ?? '';
            $auto_approve = $_POST['auto_approve'] ?? 0;
            $account_status = $auto_approve ? 'active' : 'pending';
            
            $nama_detail = $_POST['nama_detail'] ?? $nama_lengkap; // Used for event or club
            $event_date_start = !empty($_POST['event_date_start']) ? $_POST['event_date_start'] : null;
            $event_location = $_POST['event_location'] ?? null;
            
            try {
                $db->beginTransaction();
                
                if (!empty($user_id)) {
                    // --- UPDATE EXISTING USER ---
                    if (!empty($password)) {
                        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                        try {
                            $stmt = $db->prepare("UPDATE roll_users SET username=?, password=?, temp_password=?, role=?, nama_lengkap=?, email=?, phone=? WHERE id=?");
                            $stmt->execute([$username, $hashedPassword, $password, $role, $nama_lengkap, $email, $phone, $user_id]);
                        } catch (\Exception $exP) {
                            $stmt = $db->prepare("UPDATE roll_users SET username=?, password=?, role=?, nama_lengkap=?, email=?, phone=? WHERE id=?");
                            $stmt->execute([$username, $hashedPassword, $role, $nama_lengkap, $email, $phone, $user_id]);
                        }
                    } else {
                        // Keep old password
                        $stmt = $db->prepare("UPDATE roll_users SET username=?, role=?, nama_lengkap=?, email=?, phone=? WHERE id=?");
                        $stmt->execute([$username, $role, $nama_lengkap, $email, $phone, $user_id]);
                    }
                    
                    // Update related event or club
                    if ($role === 'admin') {
                        $stmtEvent = $db->prepare("UPDATE roll_events SET event_name=?, event_date_start=?, event_location=? WHERE user_id=?");
                        $stmtEvent->execute([$nama_detail, $event_date_start, $event_location, $user_id]);
                    } elseif ($role === 'user') {
                        $clubType = $_POST['club_type'] ?? 'club';
                        $kota = $_POST['kota'] ?? '';
                        $province = $_POST['province'] ?? '';
                        $stmtClub = $db->prepare("UPDATE roll_clubs c JOIN roll_users u ON c.id = u.club_id SET c.club_name=?, c.club_type=?, c.city_province=?, c.province=? WHERE u.id=?");
                        $stmtClub->execute([$nama_detail, $clubType, $kota, $province, $user_id]);
                    }
                    
                    $_SESSION['flash_message'] = "Pengguna berhasil diperbarui.";
                } else {
                    // --- CREATE NEW USER ---
                    $plainPass = !empty($password) ? $password : 'sepaturoda123';
                    $hashedPassword = password_hash($plainPass, PASSWORD_DEFAULT);
                    
                    try {
                        $stmt = $db->prepare("INSERT INTO roll_users (username, password, temp_password, role, nama_lengkap, email, phone, account_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                        $stmt->execute([$username, $hashedPassword, $plainPass, $role, $nama_lengkap, $email, $phone, $account_status]);
                    } catch (\Exception $exP) {
                        $stmt = $db->prepare("INSERT INTO roll_users (username, password, role, nama_lengkap, email, phone, account_status) VALUES (?, ?, ?, ?, ?, ?, ?)");
                        $stmt->execute([$username, $hashedPassword, $role, $nama_lengkap, $email, $phone, $account_status]);
                    }
                    $newUserId = $db->lastInsertId();
                    
                    if ($role === 'admin') {
                        $stmtEvent = $db->prepare("INSERT INTO roll_events (user_id, event_name, event_date_start, event_location, status, race_format) VALUES (?, ?, ?, ?, 'Published', 'SPRINT')");
                        $stmtEvent->execute([$newUserId, $nama_detail, $event_date_start, $event_location]);
                    } elseif ($role === 'user') {
                        $clubType = $_POST['club_type'] ?? 'club';
                        $kota = $_POST['kota'] ?? '';
                        $province = $_POST['province'] ?? '';
                        $stmtClub = $db->prepare("INSERT INTO roll_clubs (club_name, club_type, city_province, province) VALUES (?, ?, ?, ?)");
                        $stmtClub->execute([$nama_detail, $clubType, $kota, $province]);
                        $newClubId = $db->lastInsertId();
                        
                        $stmtUpdateUser = $db->prepare("UPDATE roll_users SET club_id = ? WHERE id = ?");
                        $stmtUpdateUser->execute([$newClubId, $newUserId]);
                    }
                    
                    $_SESSION['flash_message'] = "Pengguna berhasil ditambahkan.";
                }
                
                $db->commit();
                $_SESSION['flash_type'] = "success";
            } catch (\Exception $e) {
                $db->rollBack();
                $_SESSION['flash_message'] = "Gagal memproses pengguna: " . $e->getMessage();
                $_SESSION['flash_type'] = "error";
            }
            header("Location: " . getenv('APP_URL') . "/roll/master/users?role=" . $role);
            exit;
        }
    }

    public function delete($id) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['delete'])) {
            $db = Database::getInstance()->getConnection();
            $idToDelete = $_POST['id'] ?? $_GET['delete'] ?? $id;
            $roleFilter = $_GET['role'] ?? 'admin';
            try {
                $db->beginTransaction();

                $stmtUser = $db->prepare("SELECT role, club_id FROM roll_users WHERE id = ? LIMIT 1");
                $stmtUser->execute([$idToDelete]);
                $userRow = $stmtUser->fetch(PDO::FETCH_ASSOC);

                $stmt = $db->prepare("DELETE FROM roll_users WHERE id = ?");
                $stmt->execute([$idToDelete]);

                $clubId = (int)($userRow['club_id'] ?? 0);
                if ($clubId > 0) {
                    $stmtOtherUsers = $db->prepare("SELECT COUNT(*) FROM roll_users WHERE club_id = ?");
                    $stmtOtherUsers->execute([$clubId]);
                    if ((int)$stmtOtherUsers->fetchColumn() === 0) {
                        // Bersihkan atlet yang belum punya riwayat lomba agar tidak meninggalkan data yatim
                        $db->prepare("
                            DELETE FROM roll_skaters
                            WHERE club_id = ?
                              AND NOT EXISTS (SELECT 1 FROM roll_entries WHERE skater_id = roll_skaters.id)
                              AND NOT EXISTS (SELECT 1 FROM roll_event_results WHERE skater_id = roll_skaters.id)
                        ")->execute([$clubId]);

                        // Hapus row roll_clubs bila tidak ada referensi historis di tabel manapun; jika ada, pertahankan hanya untuk riwayat (tersembunyi dari dropdown aktif)
                        $stmtRef = $db->prepare("
                            SELECT (SELECT COUNT(*) FROM roll_skaters WHERE club_id = ?)
                                 + (SELECT COUNT(*) FROM roll_entries WHERE club_id = ?)
                                 + (SELECT COUNT(*) FROM roll_payments WHERE club_id = ?)
                                 + (SELECT COUNT(*) FROM roll_manual_payments WHERE club_id = ?)
                                 + (SELECT COUNT(*) FROM roll_event_tokens WHERE club_id = ?)
                        ");
                        $stmtRef->execute([$clubId, $clubId, $clubId, $clubId, $clubId]);
                        if ((int)$stmtRef->fetchColumn() === 0) {
                            $db->prepare("DELETE FROM roll_clubs WHERE id = ?")->execute([$clubId]);
                        }
                    }
                }

                $db->commit();
                $_SESSION['flash_message'] = "Pengguna berhasil dihapus.";
                $_SESSION['flash_type'] = "success";
            } catch (\Exception $e) {
                if ($db->inTransaction()) $db->rollBack();
                $_SESSION['flash_message'] = "Gagal menghapus pengguna: " . $e->getMessage();
                $_SESSION['flash_type'] = "error";
            }
            header("Location: " . getenv('APP_URL') . "/roll/master/users?role=" . $roleFilter);
            exit;
        }
    }

    public function updateStatus($id) {
        $db = Database::getInstance()->getConnection();
        $status = $_GET['status'] ?? 'active';
        $roleFilter = $_GET['role'] ?? 'admin';
        $stmt = $db->prepare("UPDATE roll_users SET account_status = ? WHERE id = ?");
        $stmt->execute([$status, $id]);
        $_SESSION['flash_message'] = "Status berhasil diubah menjadi " . $status;
        $_SESSION['flash_type'] = "success";
        header("Location: " . getenv('APP_URL') . "/roll/master/users?role=" . $roleFilter);
        exit;
    }

    public function verify($id) {
        $db = Database::getInstance()->getConnection();
        $roleFilter = $_GET['role'] ?? 'admin';
        $stmt = $db->prepare("UPDATE roll_users SET account_status = 'active' WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['flash_message'] = "Akun berhasil diverifikasi.";
        $_SESSION['flash_type'] = "success";
        header("Location: " . getenv('APP_URL') . "/roll/master/users?role=" . $roleFilter);
        exit;
    }

    public function resetPassword($id) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $db = Database::getInstance()->getConnection();
            $newPassword = password_hash('sepaturoda123', PASSWORD_DEFAULT);
            try {
                $stmt = $db->prepare("UPDATE roll_users SET password = ?, temp_password = 'sepaturoda123' WHERE id = ?");
                $stmt->execute([$newPassword, $id]);
            } catch (\Exception $exP) {
                $stmt = $db->prepare("UPDATE roll_users SET password = ? WHERE id = ?");
                $stmt->execute([$newPassword, $id]);
            }
            
            $_SESSION['flash_message'] = "Password berhasil direset menjadi: sepaturoda123";
            $_SESSION['flash_type'] = "success";
            header("Location: " . getenv('APP_URL') . "/roll/master/users");
            exit;
        }
    }
}
