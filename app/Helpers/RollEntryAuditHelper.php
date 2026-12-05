<?php

namespace App\Helpers;

require_once __DIR__ . '/DateHelper.php';
require_once __DIR__ . '/RollTeamHelper.php';

class RollEntryAuditHelper {

    /**
     * Pastikan tabel log koreksi tersedia (aman dipanggil di luar transaksi).
     */
    public static function ensureLogTable(\PDO $db): void {
        if ($db->inTransaction()) {
            return;
        }
        try {
            $db->exec("
                CREATE TABLE IF NOT EXISTS roll_entry_correction_logs (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    event_id INT NOT NULL,
                    skater_id INT NOT NULL,
                    admin_user_id INT DEFAULT 0,
                    action_type VARCHAR(50) NOT NULL,
                    summary TEXT NOT NULL,
                    created_at DATETIME NOT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        } catch (\Throwable $e) {
            // SQLite test fallback or restricted DDL
            try {
                $db->exec("
                    CREATE TABLE IF NOT EXISTS roll_entry_correction_logs (
                        id INTEGER PRIMARY KEY AUTOINCREMENT,
                        event_id INTEGER NOT NULL,
                        skater_id INTEGER NOT NULL,
                        admin_user_id INTEGER DEFAULT 0,
                        action_type TEXT NOT NULL,
                        summary TEXT NOT NULL,
                        created_at TEXT NOT NULL
                    )
                ");
            } catch (\Throwable $e2) {}
        }
    }

    private static function recordLog(\PDO $db, int $eventId, int $skaterId, int $adminUserId, string $actionType, string $summary): void {
        try {
            $stmt = $db->prepare("INSERT INTO roll_entry_correction_logs (event_id, skater_id, admin_user_id, action_type, summary, created_at) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$eventId, $skaterId, $adminUserId, $actionType, $summary, date('Y-m-d H:i:s')]);
        } catch (\Throwable $e) {}
    }

    /**
     * Audit satu baris entri terhadap gender atlet, rentang umur KU, dan status veteran PON.
     */
    public static function auditEntryRow(array $entry, $eventDate, bool $allowTeamKuMix = false): array {
        $eval = DateHelper::evaluateSkaterEntryEligibility($entry, $entry, $eventDate, $allowTeamKuMix);
        $badges = [];
        $eventYear = DateHelper::getEventYear($eventDate);

        if (!empty($eval['gender_mismatch'])) {
            $sg = $eval['skater_gender'] === 'M' ? 'Putra' : ($eval['skater_gender'] === 'F' ? 'Putri' : '-');
            $cg = ucfirst((string)$eval['class_gender']);
            $badges[] = [
                'type'   => 'gender',
                'label'  => 'SALAH GENDER',
                'detail' => "Atlet {$sg} di kelas {$cg}",
            ];
        }

        if (!empty($eval['age_mismatch'])) {
            $ku = trim((string)($entry['group_name'] ?? 'KU')) ?: 'KU';
            $minAge = (isset($entry['min_year']) && $entry['min_year'] !== '' && $entry['min_year'] !== null) ? (int)$entry['min_year'] : 0;
            $maxAge = (isset($entry['max_year']) && $entry['max_year'] !== '' && $entry['max_year'] !== null) ? (int)$entry['max_year'] : 99;
            $badges[] = [
                'type'   => 'ku',
                'label'  => 'SALAH KU',
                'detail' => "Umur {$eval['age']} thn ({$eventYear}), syarat {$ku}: {$minAge}-{$maxAge} thn",
            ];
        }

        if (!empty($eval['pon_mismatch'])) {
            $badges[] = [
                'type'   => 'pon',
                'label'  => 'EKS-PON NON-SENIOR',
                'detail' => 'Atlet Eks-PON dilarang di KU non-Senior',
            ];
        }

        return [
            'has_anomaly'          => !empty($badges),
            'is_eligibility_error' => !empty($eval['gender_mismatch']) || !empty($eval['age_mismatch']),
            'gender_mismatch'      => !empty($eval['gender_mismatch']),
            'age_mismatch'         => !empty($eval['age_mismatch']),
            'pon_mismatch'         => !empty($eval['pon_mismatch']),
            'effective_age'        => $eval['age'],
            'badges'               => $badges,
        ];
    }

    /**
     * Cari kelas padanan yang cocok dari daftar kandidat (pure, dapat diuji tanpa DB).
     */
    public static function findMatchingClassInList(array $candidateClasses, array $skater, array $sourceClassRow, $eventDate): ?array {
        $srcSkateClassId = (int)($sourceClassRow['skate_class_id'] ?? 0);
        $srcDistanceId   = (int)($sourceClassRow['distance_id'] ?? 0);
        $srcCatName      = strtoupper(trim((string)($sourceClassRow['category_name'] ?? '')));
        $skaterGender    = DateHelper::normalizeSkaterGender($skater['gender'] ?? null);
        $preferredGender = $skaterGender === 'M' ? 'putra' : ($skaterGender === 'F' ? 'putri' : 'campuran');

        $exactMatches = [];
        $mixedMatches = [];

        foreach ($candidateClasses as $cand) {
            if ((int)($cand['skate_class_id'] ?? 0) !== $srcSkateClassId) continue;
            if ((int)($cand['distance_id'] ?? 0) !== $srcDistanceId) continue;
            $candCatName = strtoupper(trim((string)($cand['category_name'] ?? '')));
            if ($candCatName !== $srcCatName) continue;

            $eval = DateHelper::evaluateSkaterEntryEligibility($skater, $cand, $eventDate);
            if (!$eval['ok'] || !empty($eval['pon_mismatch'])) {
                continue;
            }

            if ($eval['class_gender'] === $preferredGender) {
                $exactMatches[] = $cand;
            } elseif ($eval['class_gender'] === 'campuran') {
                $mixedMatches[] = $cand;
            }
        }

        if (!empty($exactMatches)) {
            return $exactMatches[0];
        }
        if (!empty($mixedMatches)) {
            return $mixedMatches[0];
        }
        return null;
    }

    /**
     * Ambil daftar seluruh kelas lomba aktif pada satu event untuk audit & dropdown koreksi.
     */
    public static function fetchEventClassesForCorrection(\PDO $db, int $eventId): array {
        $stmt = $db->prepare("
            SELECT ed.id, ed.race_number, ed.skate_class_id, ed.age_group_id, ed.distance_id,
                   ed.category_name, ed.gender as class_gender,
                   a.group_name, a.min_year, a.max_year,
                   d.distance_name, sc.class_name
            FROM roll_event_details ed
            JOIN roll_ref_age_groups a ON ed.age_group_id = a.id
            JOIN roll_ref_distances d ON ed.distance_id = d.id
            JOIN roll_ref_skate_classes sc ON ed.skate_class_id = sc.id
            WHERE ed.event_id = ?
            ORDER BY sc.id ASC, a.min_year ASC, d.id ASC, ed.gender ASC
        ");
        $stmt->execute([$eventId]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public static function findMatchingReplacementClass(\PDO $db, int $eventId, array $skater, array $sourceClassRow, $eventDate, ?array $cachedClasses = null): ?array {
        $classes = $cachedClasses ?? self::fetchEventClassesForCorrection($db, $eventId);
        return self::findMatchingClassInList($classes, $skater, $sourceClassRow, $eventDate);
    }

    /**
     * Ringkasan audit anomali per klub dan per invoice token untuk satu event.
     */
    public static function fetchEventAuditSummary(\PDO $db, int $eventId): array {
        $empty = [
            'by_club'      => [],
            'by_invoice'   => [],
            'event_totals' => ['total' => 0, 'gender' => 0, 'age' => 0, 'pon' => 0],
        ];
        if ($eventId <= 0) {
            return $empty;
        }

        $stmtEv = $db->prepare("SELECT event_date_start FROM roll_events WHERE id = ? LIMIT 1");
        $stmtEv->execute([$eventId]);
        $evDate = $stmtEv->fetchColumn() ?: null;
        $allowTeamKuMix = RollTeamHelper::isTeamKuMixAllowed($db, $eventId);

        $stmt = $db->prepare("
            SELECT e.id as entry_id, e.skater_id, e.club_id as entry_club_id, e.manual_invoice_code, e.team_name,
                   s.club_id as skater_club_id, s.skater_name, s.gender, s.birth_date, s.is_pon_veteran,
                   ed.category_name, ed.gender as class_gender, d.distance_name,
                   a.group_name, a.min_year, a.max_year
            FROM roll_entries e
            JOIN roll_skaters s ON e.skater_id = s.id
            LEFT JOIN roll_event_details ed ON e.race_class_id = ed.id
            LEFT JOIN roll_ref_distances d ON ed.distance_id = d.id
            LEFT JOIN roll_ref_age_groups a ON ed.age_group_id = a.id
            WHERE e.event_id = ?
        ");
        $stmt->execute([$eventId]);

        $summary = $empty;
        foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $audit = self::auditEntryRow($row, $evDate, $allowTeamKuMix);
            if (!$audit['has_anomaly']) {
                continue;
            }

            $gInc = $audit['gender_mismatch'] ? 1 : 0;
            $aInc = $audit['age_mismatch'] ? 1 : 0;
            $pInc = $audit['pon_mismatch'] ? 1 : 0;

            $summary['event_totals']['total']++;
            $summary['event_totals']['gender'] += $gInc;
            $summary['event_totals']['age']    += $aInc;
            $summary['event_totals']['pon']    += $pInc;

            $invCode = trim((string)($row['manual_invoice_code'] ?? ''));
            if ($invCode !== '' && strpos($invCode, 'MAN-TOK-') === 0) {
                if (!isset($summary['by_invoice'][$invCode])) {
                    $summary['by_invoice'][$invCode] = ['total' => 0, 'gender' => 0, 'age' => 0, 'pon' => 0];
                }
                $summary['by_invoice'][$invCode]['total']++;
                $summary['by_invoice'][$invCode]['gender'] += $gInc;
                $summary['by_invoice'][$invCode]['age']    += $aInc;
                $summary['by_invoice'][$invCode]['pon']    += $pInc;
            } else {
                $clubId = (int)($row['skater_club_id'] ?: $row['entry_club_id'] ?: 0);
                if ($clubId > 0) {
                    if (!isset($summary['by_club'][$clubId])) {
                        $summary['by_club'][$clubId] = ['total' => 0, 'gender' => 0, 'age' => 0, 'pon' => 0];
                    }
                    $summary['by_club'][$clubId]['total']++;
                    $summary['by_club'][$clubId]['gender'] += $gInc;
                    $summary['by_club'][$clubId]['age']    += $aInc;
                    $summary['by_club'][$clubId]['pon']    += $pInc;
                }
            }
        }

        return $summary;
    }

    private static function skaterHasRecordedResultInClass(\PDO $db, int $eventId, int $classId, int $skaterId): bool {
        try {
            $stmt = $db->prepare("
                SELECT COUNT(*)
                FROM roll_event_results
                WHERE event_id = ? AND race_class_id = ? AND skater_id = ?
                  AND (
                      (time IS NOT NULL AND time != '' AND time != '00.00.000')
                      OR (rank IS NOT NULL AND rank > 0)
                      OR (point IS NOT NULL AND point > 0)
                      OR COALESCE(is_official, 0) = 1
                      OR UPPER(COALESCE(status, 'OK')) NOT IN ('', 'OK')
                  )
            ");
            $stmt->execute([$eventId, $classId, $skaterId]);
            return (int)$stmt->fetchColumn() > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    private static function deleteSkaterPelotonIfAny(\PDO $db, int $eventId, int $classId, int $skaterId): bool {
        try {
            $stmt = $db->prepare("DELETE FROM roll_pelotons WHERE event_id = ? AND race_class_id = ? AND skater_id = ?");
            $stmt->execute([$eventId, $classId, $skaterId]);
            return $stmt->rowCount() > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    private static function classHasPeloton(\PDO $db, int $eventId, int $classId): bool {
        try {
            $stmt = $db->prepare("SELECT COUNT(*) FROM roll_pelotons WHERE event_id = ? AND race_class_id = ?");
            $stmt->execute([$eventId, $classId]);
            return (int)$stmt->fetchColumn() > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Pindahkan satu entri lomba individu ke kelas tujuan yang valid secara aman.
     * Jika $targetClassId kosong/0, sistem otomatis mencari kelas padanan sesuai gender & KU atlet.
     */
    public static function moveSingleEntryClass(\PDO $db, int $eventId, int $entryId, ?int $targetClassId = null, int $adminUserId = 0): array {
        self::ensureLogTable($db);

        $stmtEv = $db->prepare("SELECT event_date_start FROM roll_events WHERE id = ? LIMIT 1");
        $stmtEv->execute([$eventId]);
        $evDate = $stmtEv->fetchColumn() ?: null;

        $stmt = $db->prepare("
            SELECT e.id as entry_id, e.event_id, e.skater_id, e.race_class_id, e.team_name, e.team_group_id,
                   s.skater_name, s.gender, s.birth_date, s.is_pon_veteran,
                   ed.skate_class_id, ed.distance_id, ed.category_name, ed.gender as class_gender,
                   d.distance_name, a.group_name, a.min_year, a.max_year
            FROM roll_entries e
            JOIN roll_skaters s ON e.skater_id = s.id
            JOIN roll_event_details ed ON e.race_class_id = ed.id
            LEFT JOIN roll_ref_distances d ON ed.distance_id = d.id
            LEFT JOIN roll_ref_age_groups a ON ed.age_group_id = a.id
            WHERE e.id = ? AND e.event_id = ?
            LIMIT 1
        ");
        $stmt->execute([$entryId, $eventId]);
        $entry = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (!$entry) {
            return ['ok' => false, 'message' => 'Data entri pendaftaran tidak ditemukan.'];
        }

        $skaterId = (int)$entry['skater_id'];
        $oldClassId = (int)$entry['race_class_id'];
        $isTeam = !empty($entry['team_name']) || RollTeamHelper::classifyDistance((string)($entry['distance_name'] ?? '')) !== null;
        if ($isTeam) {
            return ['ok' => false, 'message' => "Entri ini merupakan nomor Beregu/Tim ({$entry['distance_name']}). Keluarkan atlet atau daftarkan ulang tim di kelas yang sesuai."];
        }

        if (self::skaterHasRecordedResultInClass($db, $eventId, $oldClassId, $skaterId)) {
            return ['ok' => false, 'message' => 'Tidak dapat memindahkan kelas karena atlet sudah memiliki catatan hasil lomba pada kelas asal.'];
        }

        $eventClasses = self::fetchEventClassesForCorrection($db, $eventId);
        $targetClass = null;
        if ($targetClassId && $targetClassId > 0) {
            foreach ($eventClasses as $ec) {
                if ((int)$ec['id'] === $targetClassId) {
                    $targetClass = $ec;
                    break;
                }
            }
            if (!$targetClass) {
                return ['ok' => false, 'message' => 'Kelas tujuan tidak ditemukan pada event ini.'];
            }
        } else {
            $targetClass = self::findMatchingReplacementClass($db, $eventId, $entry, $entry, $evDate, $eventClasses);
            if (!$targetClass) {
                return ['ok' => false, 'message' => 'Tidak ditemukan kelas padanan di event ini yang sesuai dengan Gender dan KU atlet tersebut.'];
            }
            $targetClassId = (int)$targetClass['id'];
        }

        if ($targetClassId === $oldClassId) {
            return ['ok' => false, 'message' => 'Kelas tujuan sama dengan kelas saat ini.'];
        }

        $eligErr = DateHelper::validateSkaterEligibilityForClass($db, $entry, $targetClassId, $evDate);
        if ($eligErr !== null) {
            return ['ok' => false, 'message' => "Kelas tujuan tetap tidak memenuhi syarat: {$eligErr}"];
        }

        $stmtDup = $db->prepare("SELECT id FROM roll_entries WHERE event_id = ? AND skater_id = ? AND race_class_id = ? AND id != ? LIMIT 1");
        $stmtDup->execute([$eventId, $skaterId, $targetClassId, $entryId]);
        if ($stmtDup->fetch()) {
            return ['ok' => false, 'message' => "{$entry['skater_name']} sudah terdaftar pada kelas tujuan."];
        }

        try {
            $ownTx = !$db->inTransaction();
            if ($ownTx) $db->beginTransaction();

            $removedPeloton = self::deleteSkaterPelotonIfAny($db, $eventId, $oldClassId, $skaterId);
            $targetHasPeloton = self::classHasPeloton($db, $eventId, $targetClassId);

            $stmtUpd = $db->prepare("UPDATE roll_entries SET race_class_id = ?, distance_id = ? WHERE id = ? AND event_id = ?");
            $stmtUpd->execute([$targetClassId, (int)$targetClass['distance_id'] ?: null, $entryId, $eventId]);

            $descFrom = trim(($entry['distance_name'] ?? '') . ' ' . ($entry['group_name'] ?? '') . ' ' . ($entry['class_gender'] ?? ''));
            $descTo   = trim(($targetClass['distance_name'] ?? '') . ' ' . ($targetClass['group_name'] ?? '') . ' ' . ($targetClass['class_gender'] ?? ''));
            self::recordLog($db, $eventId, $skaterId, $adminUserId, 'move_class', "Pindah kelas: [{$descFrom}] -> [{$descTo}]");

            if ($ownTx) $db->commit();

            $pelNote = ($removedPeloton || $targetHasPeloton)
                ? ' Catatan: Peloton pada kelas asal/tujuan perlu di-generate ulang di menu Peloton / Global Race Book.'
                : '';

            return [
                'ok'      => true,
                'message' => "{$entry['skater_name']} berhasil dipindahkan ke {$descTo}.{$pelNote}",
            ];
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            return ['ok' => false, 'message' => 'Gagal memindahkan kelas: ' . $e->getMessage()];
        }
    }

    /**
     * Koreksi profil atlet (Gender, Tgl Lahir, status PON) dan migrasikan entri individunya secara otomatis.
     */
    public static function correctSkaterProfileAndMigrate(\PDO $db, int $eventId, int $skaterId, array $profileInput, array $options = [], int $adminUserId = 0): array {
        self::ensureLogTable($db);

        $stmtSk = $db->prepare("SELECT * FROM roll_skaters WHERE id = ? LIMIT 1");
        $stmtSk->execute([$skaterId]);
        $skater = $stmtSk->fetch(\PDO::FETCH_ASSOC);
        if (!$skater) {
            return ['ok' => false, 'message' => 'Data atlet tidak ditemukan.'];
        }

        $newGender = DateHelper::normalizeSkaterGender($profileInput['gender'] ?? ($skater['gender'] ?? ''));
        if ($newGender === '') {
            return ['ok' => false, 'message' => 'Gender harus M (Putra) atau F (Putri).'];
        }
        $newDob = trim((string)($profileInput['birth_date'] ?? ($skater['birth_date'] ?? '')));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $newDob)) {
            return ['ok' => false, 'message' => 'Format tanggal lahir tidak valid (YYYY-MM-DD).'];
        }
        $newIsPon = !empty($profileInput['is_pon_veteran']) ? 1 : 0;

        $stmtEv = $db->prepare("SELECT event_date_start FROM roll_events WHERE id = ? LIMIT 1");
        $stmtEv->execute([$eventId]);
        $evDate = $stmtEv->fetchColumn() ?: null;

        $stmtEnt = $db->prepare("
            SELECT e.id as entry_id, e.race_class_id, e.distance_id, e.team_name, e.team_group_id,
                   ed.skate_class_id, ed.distance_id as class_distance_id, ed.category_name, ed.gender as class_gender,
                   d.distance_name, a.group_name, a.min_year, a.max_year
            FROM roll_entries e
            JOIN roll_event_details ed ON e.race_class_id = ed.id
            LEFT JOIN roll_ref_distances d ON ed.distance_id = d.id
            LEFT JOIN roll_ref_age_groups a ON ed.age_group_id = a.id
            WHERE e.event_id = ? AND e.skater_id = ?
        ");
        $stmtEnt->execute([$eventId, $skaterId]);
        $entries = $stmtEnt->fetchAll(\PDO::FETCH_ASSOC);

        $newSkater = $skater;
        $newSkater['gender'] = $newGender;
        $newSkater['birth_date'] = $newDob;
        $newSkater['is_pon_veteran'] = $newIsPon;

        foreach ($entries as $ent) {
            $eval = DateHelper::evaluateSkaterEntryEligibility($newSkater, $ent, $evDate);
            if (!$eval['ok'] && self::skaterHasRecordedResultInClass($db, $eventId, (int)$ent['race_class_id'], $skaterId)) {
                return [
                    'ok'      => false,
                    'message' => "Tidak dapat mengubah profil karena {$skater['skater_name']} sudah memiliki hasil lomba pada kelas {$ent['distance_name']} {$ent['group_name']}.",
                ];
            }
        }

        $eventClasses = self::fetchEventClassesForCorrection($db, $eventId);
        $removeUnmatched = !empty($options['remove_unmatched']);
        $removeInvalidTeam = !empty($options['remove_invalid_team']);

        $moved = 0;
        $removed = 0;
        $unchanged = 0;
        $warnings = [];
        $pelotonNeedsRegen = false;

        try {
            $ownTx = !$db->inTransaction();
            if ($ownTx) $db->beginTransaction();

            $curYear = (int)date('Y');
            $bYear = (int)date('Y', strtotime($newDob));
            $ageGroupStr = max(0, $curYear - $bYear) . ' Thn';

            $stmtUpdSk = $db->prepare("UPDATE roll_skaters SET gender = ?, birth_date = ?, age_group = ?, is_pon_veteran = ? WHERE id = ?");
            $stmtUpdSk->execute([$newGender, $newDob, $ageGroupStr, $newIsPon, $skaterId]);

            foreach ($entries as $ent) {
                $eid = (int)$ent['entry_id'];
                $oldCid = (int)$ent['race_class_id'];
                $eval = DateHelper::evaluateSkaterEntryEligibility($newSkater, $ent, $evDate);

                if ($eval['ok'] && empty($eval['pon_mismatch'])) {
                    $unchanged++;
                    continue;
                }

                $isTeam = !empty($ent['team_name']) || RollTeamHelper::classifyDistance((string)($ent['distance_name'] ?? '')) !== null;
                $labelOld = trim(($ent['distance_name'] ?? '') . ' ' . ($ent['group_name'] ?? '') . ' ' . ($ent['class_gender'] ?? ''));

                if ($isTeam) {
                    if ($removeInvalidTeam) {
                        if (self::deleteSkaterPelotonIfAny($db, $eventId, $oldCid, $skaterId)) {
                            $pelotonNeedsRegen = true;
                        }
                        $db->prepare("DELETE FROM roll_entries WHERE id = ? AND event_id = ?")->execute([$eid, $eventId]);
                        $removed++;
                    } else {
                        $warnings[] = "Tim [{$labelOld}] tetap terpasang dan perlu ditinjau (atlet tidak lagi sesuai KU/Gender baru).";
                    }
                    continue;
                }

                $target = self::findMatchingReplacementClass($db, $eventId, $newSkater, $ent, $evDate, $eventClasses);
                if ($target) {
                    $newCid = (int)$target['id'];
                    $stmtDup = $db->prepare("SELECT id FROM roll_entries WHERE event_id = ? AND skater_id = ? AND race_class_id = ? AND id != ? LIMIT 1");
                    $stmtDup->execute([$eventId, $skaterId, $newCid, $eid]);
                    if ($stmtDup->fetch()) {
                        // Atlet sudah punya kelas tujuan; hapus duplikat lama
                        if (self::deleteSkaterPelotonIfAny($db, $eventId, $oldCid, $skaterId)) {
                            $pelotonNeedsRegen = true;
                        }
                        $db->prepare("DELETE FROM roll_entries WHERE id = ? AND event_id = ?")->execute([$eid, $eventId]);
                        $removed++;
                    } else {
                        if (self::deleteSkaterPelotonIfAny($db, $eventId, $oldCid, $skaterId) || self::classHasPeloton($db, $eventId, $newCid)) {
                            $pelotonNeedsRegen = true;
                        }
                        $db->prepare("UPDATE roll_entries SET race_class_id = ?, distance_id = ? WHERE id = ? AND event_id = ?")
                           ->execute([$newCid, (int)$target['distance_id'] ?: null, $eid, $eventId]);
                        $moved++;
                    }
                } elseif ($removeUnmatched) {
                    if (self::deleteSkaterPelotonIfAny($db, $eventId, $oldCid, $skaterId)) {
                        $pelotonNeedsRegen = true;
                    }
                    $db->prepare("DELETE FROM roll_entries WHERE id = ? AND event_id = ?")->execute([$eid, $eventId]);
                    $removed++;
                } else {
                    $warnings[] = "Tidak ada kelas padanan di event untuk [{$labelOld}].";
                }
            }

            $logSummary = "Profil {$skater['skater_name']}: {$skater['gender']}/{$skater['birth_date']} -> {$newGender}/{$newDob} (PON:{$newIsPon}); pindah={$moved}, hapus={$removed}, tetap={$unchanged}";
            self::recordLog($db, $eventId, $skaterId, $adminUserId, 'correct_profile', $logSummary);

            if ($ownTx) $db->commit();

            $parts = ["Profil {$skater['skater_name']} berhasil diperbarui."];
            if ($moved > 0) $parts[] = "{$moved} nomor individu otomatis dipindah ke kelas sesuai.";
            if ($removed > 0) $parts[] = "{$removed} entri lama dihapus.";
            if ($pelotonNeedsRegen) $parts[] = "Peloton pada kelas terdampak perlu di-generate ulang.";
            if (!empty($warnings)) $parts[] = implode(' ', $warnings);

            return [
                'ok'        => true,
                'moved'     => $moved,
                'removed'   => $removed,
                'unchanged' => $unchanged,
                'warnings'  => $warnings,
                'message'   => implode(' ', $parts),
            ];
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            return ['ok' => false, 'message' => 'Gagal koreksi profil: ' . $e->getMessage()];
        }
    }

    /**
     * Hapus entri aman oleh Admin sekaligus membersihkan baris peloton bila belum ada hasil lomba.
     */
    public static function safeDeleteEntry(\PDO $db, int $eventId, int $entryId, int $adminUserId = 0): array {
        self::ensureLogTable($db);
        $stmt = $db->prepare("SELECT id, skater_id, race_class_id FROM roll_entries WHERE id = ? AND event_id = ? LIMIT 1");
        $stmt->execute([$entryId, $eventId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (!$row) {
            return ['ok' => false, 'message' => 'Entri tidak ditemukan.'];
        }
        $skaterId = (int)$row['skater_id'];
        $classId  = (int)$row['race_class_id'];
        if (self::skaterHasRecordedResultInClass($db, $eventId, $classId, $skaterId)) {
            return ['ok' => false, 'message' => 'Entri tidak bisa dihapus karena sudah memiliki hasil lomba pada kelas ini.'];
        }

        try {
            $ownTx = !$db->inTransaction();
            if ($ownTx) $db->beginTransaction();

            $hadPeloton = self::deleteSkaterPelotonIfAny($db, $eventId, $classId, $skaterId);
            $db->prepare("DELETE FROM roll_entries WHERE id = ? AND event_id = ?")->execute([$entryId, $eventId]);
            self::recordLog($db, $eventId, $skaterId, $adminUserId, 'safe_delete', "Hapus entri #{$entryId} kelas #{$classId}");

            if ($ownTx) $db->commit();

            return [
                'ok'      => true,
                'message' => 'Entri berhasil dihapus secara aman.' . ($hadPeloton ? ' Peloton kelas terkait ikut dibersihkan (silakan generate ulang peloton bila perlu).' : ''),
            ];
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            return ['ok' => false, 'message' => 'Gagal menghapus entri: ' . $e->getMessage()];
        }
    }
}
