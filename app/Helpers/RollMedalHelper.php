<?php

namespace App\Helpers;

require_once __DIR__ . '/RollTeamHelper.php';

class RollMedalHelper {

    private static $ROUND_ORDER = [
        'Kualifikasi'    => 1,
        'Perempat Final' => 2,
        'Semi Final'     => 3,
        'Final'          => 4,
    ];

    public static function normalizeCategory(string $className): ?string {
        $c = strtolower(trim($className));
        if (strpos($c, 'speed') !== false) return 'Speed';
        if (strpos($c, 'standar') !== false) return 'Standart';
        return null;
    }

    /**
     * Normalisasi pengaturan aturan THB agar batas medali selalu konsisten (Emas <= Perak <= Perunggu).
     */
    public static function normalizeThbRules(array $rules): array {
        $minEnabled = array_key_exists('min_rule_enabled', $rules) ? (int)!empty($rules['min_rule_enabled']) : 1;
        $excludeMix = array_key_exists('exclude_mix_club', $rules) ? (int)!empty($rules['exclude_mix_club']) : 1;
        $minGold    = max(1, (int)($rules['min_gold'] ?? 3));
        $minSilver  = max($minGold, (int)($rules['min_silver'] ?? 4));
        $minBronze  = max($minSilver, (int)($rules['min_bronze'] ?? 5));
        $countMode  = strtolower(trim((string)($rules['count_mode'] ?? 'participant')));
        if (!in_array($countMode, ['participant', 'contingent'], true)) {
            $countMode = 'participant';
        }

        return [
            'min_rule_enabled' => $minEnabled,
            'min_gold'         => $minGold,
            'min_silver'       => $minSilver,
            'min_bronze'       => $minBronze,
            'exclude_mix_club' => $excludeMix,
            'count_mode'       => $countMode,
        ];
    }

    /**
     * Ambil pengaturan aturan THB per event dari roll_events (beserta migrasi atomik kolom baru).
     */
    public static function getThbRules($db, int $eventId): array {
        $defaults = self::normalizeThbRules([]);
        if (!$db || $eventId <= 0) {
            return $defaults;
        }

        $inTx = method_exists($db, 'inTransaction') ? $db->inTransaction() : false;
        if (!$inTx) {
            try { $db->exec("ALTER TABLE roll_events ADD COLUMN thb_min_rule_enabled TINYINT(1) DEFAULT 1"); } catch (\Throwable $e) {}
            try { $db->exec("ALTER TABLE roll_events ADD COLUMN thb_min_gold INT DEFAULT 3"); } catch (\Throwable $e) {}
            try { $db->exec("ALTER TABLE roll_events ADD COLUMN thb_min_silver INT DEFAULT 4"); } catch (\Throwable $e) {}
            try { $db->exec("ALTER TABLE roll_events ADD COLUMN thb_min_bronze INT DEFAULT 5"); } catch (\Throwable $e) {}
            try { $db->exec("ALTER TABLE roll_events ADD COLUMN thb_exclude_mix_club TINYINT(1) DEFAULT 1"); } catch (\Throwable $e) {}
            try { $db->exec("ALTER TABLE roll_events ADD COLUMN thb_count_mode VARCHAR(20) DEFAULT 'participant'"); } catch (\Throwable $e) {}
        }

        try {
            $stmt = $db->prepare("SELECT thb_min_rule_enabled, thb_min_gold, thb_min_silver, thb_min_bronze, thb_exclude_mix_club, thb_count_mode FROM roll_events WHERE id = ? LIMIT 1");
            $stmt->execute([$eventId]);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            if ($row) {
                return self::normalizeThbRules([
                    'min_rule_enabled' => $row['thb_min_rule_enabled'] ?? 1,
                    'min_gold'         => $row['thb_min_gold'] ?? 3,
                    'min_silver'       => $row['thb_min_silver'] ?? 4,
                    'min_bronze'       => $row['thb_min_bronze'] ?? 5,
                    'exclude_mix_club' => $row['thb_exclude_mix_club'] ?? 1,
                    'count_mode'       => $row['thb_count_mode'] ?? 'participant',
                ]);
            }
        } catch (\Throwable $e) {}

        return $defaults;
    }

    public static function allowedRanksForCount(int $participantCount, ?array $rules = null): array {
        $r = self::normalizeThbRules($rules ?? []);
        if (empty($r['min_rule_enabled'])) {
            return $participantCount > 0 ? [1, 2, 3] : [];
        }
        $ranks = [];
        if ($participantCount >= $r['min_gold'])   $ranks[] = 1;
        if ($participantCount >= $r['min_silver']) $ranks[] = 2;
        if ($participantCount >= $r['min_bronze']) $ranks[] = 3;
        return $ranks;
    }

    public static function buildTeamKey(?string $teamName, $clubId = null, ?string $bibNumber = null, $skaterId = null, ?string $teamGroupId = null): string {
        $tg = trim((string)$teamGroupId);
        if ($tg !== '') return 'tg:' . $tg;
        $t = strtolower(trim((string)$teamName));
        if ($t !== '') return 'team:' . $t;
        if (!empty($clubId)) return 'club:' . (int)$clubId;
        $b = trim((string)$bibNumber);
        if ($b !== '') return 'bib:' . strtolower($b);
        return 'skater:' . (int)$skaterId;
    }

    public static function isOkStatus(?string $status): bool {
        $s = strtoupper(trim((string)$status));
        return in_array($s, ['', 'OK', 'FS 1', 'FS', 'SF(RR)', 'SF (RR)'], true);
    }

    public static function isSportFaultStatus(?string $status): bool {
        $s = strtoupper(preg_replace('/\s+/', '', trim((string)$status)));
        return $s === 'SF(RR)';
    }

    public static function isFalseStartStatus(?string $status): bool {
        $s = strtoupper(trim((string)$status));
        return in_array($s, ['FS 1', 'FS'], true);
    }

    /**
     * Selesaikan status hasil berdasarkan input admin dan histori FS sebelumnya:
     * - FS 1 pertama kali -> tetap 'FS 1' (tetap boleh start & diurutkan sesuai waktu/rank)
     * - FS 2 atau FS 1 saat sudah ada >=1 FS sebelumnya -> otomatis 'DQ'
     * - SF(RR) -> dinormalisasi ke 'SF(RR)' (finish sah dengan penyesuaian/tukar peringkat)
     */
    public static function resolveSubmittedResultStatus(?string $submittedStatus, int $priorFsCount = 0): string {
        $raw = strtoupper(trim((string)$submittedStatus));
        if ($raw === '' || $raw === 'OK') {
            return 'OK';
        }
        if (self::isSportFaultStatus($raw)) {
            return 'SF(RR)';
        }
        if ($raw === 'FS 2' || $raw === 'FS2' || $raw === 'FS 2 (DQ)') {
            return 'DQ';
        }
        if (self::isFalseStartStatus($raw)) {
            return $priorFsCount >= 1 ? 'DQ' : 'FS 1';
        }
        return trim((string)$submittedStatus);
    }

    /**
     * Bangun klausa ORDER BY konsisten untuk tampilan hasil (print_result, liveresult, result_book)
     * agar FS 1 tetap berada di peringkat sah dan waktu kosong ('00.00.000' / '00:00.000') selalu di bawah.
     */
    public static function buildResultOrderBy(string $raceFormat, bool $isRaceBook = false, bool $isPerHeat = false): string {
        if ($isRaceBook) {
            return "ORDER BY CAST(REPLACE(p.heat_name, 'Heat ', '') AS UNSIGNED) ASC, p.heat_name ASC, p.start_grid ASC";
        }
        $fmt = strtoupper(trim($raceFormat));
        $statusCase = "CASE WHEN COALESCE(r.status, 'OK') IN ('OK', 'FS 1', 'FS', 'SF(RR)', 'SF (RR)') THEN 0 ELSE 1 END ASC";
        $emptyRankCase = "CASE WHEN r.rank IS NULL OR CAST(r.rank AS CHAR) = '0' OR CAST(r.rank AS CHAR) = '' THEN 1 ELSE 0 END ASC";
        $emptyTimeCase = "CASE WHEN r.time IS NULL OR r.time = '' OR r.time = '00.00.000' OR r.time = '00:00.000' THEN 1 ELSE 0 END ASC";
        $heatPrefix = $isPerHeat ? "CAST(REPLACE(p.heat_name, 'Heat ', '') AS UNSIGNED) ASC, p.heat_name ASC, " : "";
        $heatTie = $isPerHeat ? "p.start_grid ASC" : "CAST(REPLACE(p.heat_name, 'Heat ', '') AS UNSIGNED) ASC, p.start_grid ASC";

        if ($fmt === 'ELIMINASI') {
            return "ORDER BY {$heatPrefix}{$statusCase}, {$emptyRankCase}, r.rank ASC, {$emptyTimeCase}, REPLACE(r.time, ':', '.') ASC, {$heatTie}";
        }
        if ($fmt === 'PTP') {
            return "ORDER BY {$heatPrefix}{$statusCase}, COALESCE(r.point, 0) DESC, {$emptyRankCase}, r.rank ASC, {$emptyTimeCase}, REPLACE(r.time, ':', '.') ASC, {$heatTie}";
        }
        // DTT, Sprint (300m/500m/1000m), Pair, Relay
        return "ORDER BY {$heatPrefix}{$statusCase}, {$emptyTimeCase}, REPLACE(r.time, ':', '.') ASC, {$emptyRankCase}, r.rank ASC, {$heatTie}";
    }

    public static function detectRaceFormat(string $distanceName): string {
        $dn = strtolower($distanceName);
        if (strpos($dn, 'eliminasi') !== false) return 'ELIMINASI';
        if (strpos($dn, 'ptp') !== false || strpos($dn, 'point') !== false) return 'PTP';
        return 'DTT';
    }

    public static function hasRecordedResult(array $row): bool {
        $time = trim((string)($row['time'] ?? ''));
        $hasTime = ($time !== '' && $time !== '00.00.000' && $time !== '00:00.000' && $time !== '-');
        $hasRank = !empty($row['rank']) && (int)$row['rank'] > 0;
        $hasPoint = isset($row['point']) && (int)$row['point'] > 0;
        return $hasTime || $hasRank || $hasPoint;
    }

    public static function isPemulaClass(array $classInfo): bool {
        foreach (['roller_name', 'skate_class_name', 'class_name', 'group_name', 'category_name'] as $k) {
            if (!empty($classInfo[$k]) && stripos((string)$classInfo[$k], 'pemula') !== false) {
                return true;
            }
        }
        return false;
    }

    /**
     * Saring hasil kategori Pemula untuk tampilan cetak podium (hanya peringkat 1-3 tanpa waktu).
     */
    public static function filterPemulaPodiumRows(array $rows, bool $useSavedRank = false): array {
        $out = [];
        $okCount = 0;
        foreach ($rows as $row) {
            $statusStr = strtoupper(trim((string)($row['status'] ?? 'OK')));
            if ($statusStr === '') {
                $statusStr = 'OK';
            }
            if (!self::isOkStatus($statusStr) || !self::hasRecordedResult($row)) {
                continue;
            }
            $savedRank = (int)($row['rank'] ?? 0);
            if ($useSavedRank && $savedRank > 0) {
                if ($savedRank > 3) {
                    continue;
                }
                $row['_pemula_rank'] = $savedRank;
                $out[] = $row;
                continue;
            }
            $okCount++;
            if ($okCount > 3) {
                break;
            }
            $row['_pemula_rank'] = $okCount;
            $out[] = $row;
        }
        return $out;
    }

    public static function selectHighestCompletedRound(array $rounds): ?string {
        $unique = array_values(array_unique(array_filter(array_map('trim', $rounds), fn($r) => $r !== '')));
        if (empty($unique)) return null;
        if (in_array('Final', $unique, true)) return 'Final';
        usort($unique, function ($a, $b) {
            return (self::$ROUND_ORDER[$a] ?? 5) <=> (self::$ROUND_ORDER[$b] ?? 5);
        });
        return end($unique) ?: null;
    }

    /**
     * Hitung kunci waktu efektif (_eff_time_sort) secara transitif ketika sebuah heat memiliki status SF(RR)
     * sehingga atlet yang diturunkan posisinya oleh juri tidak menyalip lawan di atasnya hanya karena catatan waktu lebih cepat.
     */
    public static function enrichReadjustedRankKeys(array $rows): array {
        $heatsWithSf = [];
        foreach ($rows as &$row) {
            $row['_eff_time_sort'] = self::parseTimeSortable($row['time'] ?? '');
            if (self::isSportFaultStatus($row['status'] ?? '')) {
                $h = trim((string)($row['heat_name'] ?? ''));
                $heatsWithSf[$h] = true;
            }
        }
        unset($row);

        if (empty($heatsWithSf)) {
            return $rows;
        }

        foreach (array_keys($heatsWithSf) as $targetHeat) {
            $indices = [];
            foreach ($rows as $idx => $r) {
                if (trim((string)($r['heat_name'] ?? '')) !== $targetHeat) continue;
                if (!self::isOkStatus($r['status'] ?? 'OK')) continue;
                $indices[] = $idx;
            }
            if (count($indices) <= 1) continue;

            usort($indices, static function (int $ia, int $ib) use ($rows): int {
                $ra = (!empty($rows[$ia]['rank']) && (int)$rows[$ia]['rank'] > 0) ? (int)$rows[$ia]['rank'] : PHP_INT_MAX;
                $rb = (!empty($rows[$ib]['rank']) && (int)$rows[$ib]['rank'] > 0) ? (int)$rows[$ib]['rank'] : PHP_INT_MAX;
                if ($ra !== $rb) return $ra <=> $rb;
                return $rows[$ia]['_eff_time_sort'] <=> $rows[$ib]['_eff_time_sort'];
            });

            $runningMax = 0;
            foreach ($indices as $idx) {
                $own = $rows[$idx]['_eff_time_sort'];
                if ($own !== PHP_INT_MAX) {
                    if ($own > $runningMax) {
                        $runningMax = $own;
                    }
                    $rows[$idx]['_eff_time_sort'] = max($runningMax, $own);
                } elseif (self::isSportFaultStatus($rows[$idx]['status'] ?? '') && $runningMax > 0) {
                    $rows[$idx]['_eff_time_sort'] = $runningMax;
                }
            }
        }

        return $rows;
    }

    private static function stripReadjustedRankKeys(array $rows): array {
        foreach ($rows as &$row) {
            unset($row['_eff_time_sort']);
        }
        return $rows;
    }

    /**
     * Comparator tunggal yang aman dan transitif untuk hasil perlombaan (per-heat / all-heat / medali).
     */
    public static function compareNormalizedResultRows(array $a, array $b, string $fmt, bool $isPerHeat = false, bool $requireRecorded = false): int {
        if ($isPerHeat) {
            $ha = self::parseHeatNum($a['heat_name'] ?? '');
            $hb = self::parseHeatNum($b['heat_name'] ?? '');
            if ($ha !== $hb) return $ha <=> $hb;
            $hc = strcmp((string)($a['heat_name'] ?? ''), (string)($b['heat_name'] ?? ''));
            if ($hc !== 0) return $hc;
        }

        if ($requireRecorded) {
            $aOk = self::isOkStatus($a['status'] ?? 'OK') && (self::hasRecordedResult($a) || self::isSportFaultStatus($a['status'] ?? ''));
            $bOk = self::isOkStatus($b['status'] ?? 'OK') && (self::hasRecordedResult($b) || self::isSportFaultStatus($b['status'] ?? ''));
            if ($aOk !== $bOk) return $aOk ? -1 : 1;
        } else {
            $aOk = self::isOkStatus($a['status'] ?? 'OK') ? 0 : 1;
            $bOk = self::isOkStatus($b['status'] ?? 'OK') ? 0 : 1;
            if ($aOk !== $bOk) return $aOk <=> $bOk;
        }

        $aTimeSort = $a['_eff_time_sort'] ?? self::parseTimeSortable($a['time'] ?? '');
        $bTimeSort = $b['_eff_time_sort'] ?? self::parseTimeSortable($b['time'] ?? '');
        $aRank = (!empty($a['rank']) && (int)$a['rank'] > 0) ? (int)$a['rank'] : PHP_INT_MAX;
        $bRank = (!empty($b['rank']) && (int)$b['rank'] > 0) ? (int)$b['rank'] : PHP_INT_MAX;

        if ($fmt === 'ELIMINASI') {
            if ($aRank !== $bRank) return $aRank <=> $bRank;
            if ($aTimeSort !== $bTimeSort) return $aTimeSort <=> $bTimeSort;
        } elseif ($fmt === 'PTP') {
            $aPt = (int)($a['point'] ?? 0);
            $bPt = (int)($b['point'] ?? 0);
            if ($aPt !== $bPt) return $bPt <=> $aPt;
            if ($aRank !== $bRank) return $aRank <=> $bRank;
            if ($aTimeSort !== $bTimeSort) return $aTimeSort <=> $bTimeSort;
        } else {
            if ($aTimeSort !== $bTimeSort) return $aTimeSort <=> $bTimeSort;
            if ($aRank !== $bRank) return $aRank <=> $bRank;
            $aOwn = self::parseTimeSortable($a['time'] ?? '');
            $bOwn = self::parseTimeSortable($b['time'] ?? '');
            if ($aOwn !== $bOwn) return $aOwn <=> $bOwn;
        }

        if (!$isPerHeat) {
            $ha = self::parseHeatNum($a['heat_name'] ?? '');
            $hb = self::parseHeatNum($b['heat_name'] ?? '');
            if ($ha !== $hb) return $ha <=> $hb;
        }
        return ((int)($a['start_grid'] ?? 9999)) <=> ((int)($b['start_grid'] ?? 9999));
    }

    /**
     * Urutkan dan (untuk nomor beregu) kelompokkan baris hasil sesuai aturan resmi print_result & klasemen medali:
     * - OK, FS 1/FS, dan SF(RR) yang punya catatan hasil diutamakan; DQ/DNS/DNF dan baris kosong berada di bawah.
     * - ELIMINASI: rank ASC -> time ASC; PTP: point DESC -> rank ASC -> time ASC; DTT/Sprint/Relay: time efektif (menghormati SF(RR)) -> rank ASC.
     */
    public static function sortAndGroupRaceResults(
        array $rows,
        string $raceFormat,
        bool $isTeam = false,
        string $distanceName = '',
        ?array $quotas = null
    ): array {
        if (empty($rows)) return [];
        $fmt = strtoupper(trim($raceFormat));
        $rows = self::enrichReadjustedRankKeys($rows);

        $cmp = static fn(array $a, array $b): int => self::compareNormalizedResultRows($a, $b, $fmt, false, true);

        usort($rows, $cmp);
        if ($isTeam) {
            $rows = RollTeamHelper::groupResultRowsForDisplay($rows, true, $quotas, $distanceName);
            $rows = self::enrichReadjustedRankKeys($rows);
            usort($rows, $cmp);
        }
        return self::stripReadjustedRankKeys($rows);
    }

    /**
     * Lengkapi hasil peloton yang hilang karena mismatch heat_name antara roll_pelotons dan roll_event_results
     * (misalnya akibat re-generate peloton atau import FinishLynx/CSV beda heat) serta urutkan ulang bila ada data terisi.
     */
    public static function hydratePelotonResults(
        \PDO $db,
        int $eventId,
        int $classId,
        string $round,
        array $rows,
        string $raceFormat = 'DTT',
        bool $isRaceBook = false,
        bool $isPerHeat = false
    ): array {
        if ($eventId <= 0 || $classId <= 0 || $round === '') {
            return $rows;
        }

        try {
            $stmt = $db->prepare("
                SELECT r.id as result_id, r.skater_id, r.heat_name, r.rank, r.point, r.time, r.status, r.is_official, r.round, r.print_round_name,
                       COALESCE(NULLIF(s.club_id, 0), e.club_id) as club_id,
                       e.id as entry_id, e.bib_number, e.team_name, e.team_group_id, e.team_role, e.created_at,
                       s.skater_name, s.gender, s.asal_sekolah, s.kota_kabupaten, s.provinsi,
                       c.city_province as club_city, c.province as club_province, c.city_province as city, c.club_name
                FROM roll_event_results r
                LEFT JOIN roll_skaters s ON r.skater_id = s.id
                LEFT JOIN roll_entries e ON r.event_id = e.event_id AND r.race_class_id = e.race_class_id AND r.skater_id = e.skater_id
                LEFT JOIN roll_clubs c ON COALESCE(NULLIF(s.club_id, 0), e.club_id) = c.id
                WHERE r.event_id = ? AND r.race_class_id = ? AND r.round = ?
                ORDER BY r.id DESC
            ");
            $stmt->execute([$eventId, $classId, $round]);
            $candidatesRaw = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            try {
                $stmt = $db->prepare("
                    SELECT id as result_id, skater_id, heat_name, rank, point, time, status, is_official, round, print_round_name
                    FROM roll_event_results
                    WHERE event_id = ? AND race_class_id = ? AND round = ?
                    ORDER BY id DESC
                ");
                $stmt->execute([$eventId, $classId, $round]);
                $candidatesRaw = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            } catch (\Throwable $e2) {
                $stmt = $db->prepare("
                    SELECT id as result_id, skater_id, heat_name, rank, point, time, status, 0 as is_official, round, '' as print_round_name
                    FROM roll_event_results
                    WHERE event_id = ? AND race_class_id = ? AND round = ?
                    ORDER BY id DESC
                ");
                $stmt->execute([$eventId, $classId, $round]);
                $candidatesRaw = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            }
        }

        if (empty($candidatesRaw)) {
            return $rows;
        }

        $bySkater = [];
        foreach ($candidatesRaw as $cand) {
            $sid = (int)($cand['skater_id'] ?? 0);
            if ($sid > 0) {
                $bySkater[$sid][] = $cand;
            }
        }

        $presentSkaters = [];
        $changed = false;
        foreach ($rows as &$r) {
            $sid = (int)($r['skater_id'] ?? 0);
            if ($sid > 0) {
                $presentSkaters[$sid] = true;
            }
            $status = trim((string)($r['status'] ?? 'OK'));
            if (self::hasRecordedResult($r) || !self::isOkStatus($status)) {
                continue;
            }
            if ($sid <= 0 || empty($bySkater[$sid])) {
                continue;
            }

            $targetHeat = trim((string)($r['heat_name'] ?? ''));
            $picked = null;
            foreach ($bySkater[$sid] as $cand) {
                $candRecorded = self::hasRecordedResult($cand) || !self::isOkStatus($cand['status'] ?? 'OK');
                if ($candRecorded && trim((string)($cand['heat_name'] ?? '')) === $targetHeat) {
                    $picked = $cand;
                    break;
                }
            }
            if ($picked === null) {
                foreach ($bySkater[$sid] as $cand) {
                    if (self::hasRecordedResult($cand) || !self::isOkStatus($cand['status'] ?? 'OK')) {
                        $picked = $cand;
                        break;
                    }
                }
            }
            if ($picked === null) {
                continue;
            }

            if (array_key_exists('result_id', $r)) {
                $r['result_id'] = $picked['result_id'];
            }
            if (array_key_exists('heat_rank', $r)) {
                $r['heat_rank'] = $picked['rank'];
            }
            $r['rank'] = $picked['rank'];
            $r['point'] = $picked['point'];
            $r['time'] = $picked['time'];
            $r['status'] = $picked['status'] ?: 'OK';
            $r['is_official'] = $picked['is_official'] ?? ($r['is_official'] ?? 0);
            $r['round'] = $picked['round'] ?? $round;
            if (array_key_exists('print_round_name', $r)) {
                $r['print_round_name'] = $picked['print_round_name'];
            }
            $changed = true;
        }
        unset($r);

        // Pulihkan atlet yang sudah punya hasil resmi/tersimpan pada babak ini (termasuk yang sudah naik ke Semi Final / Final) meski baris roll_pelotons babaknya hilang
        foreach ($bySkater as $sid => $candList) {
            if (!empty($presentSkaters[$sid])) {
                continue;
            }
            $picked = null;
            foreach ($candList as $cand) {
                if (self::hasRecordedResult($cand) || !self::isOkStatus($cand['status'] ?? 'OK')) {
                    $picked = $cand;
                    break;
                }
            }
            if ($picked === null) {
                continue;
            }
            if (array_key_exists('entry_id', $picked) && $picked['entry_id'] === null) {
                continue;
            }

            $heatName = trim((string)($picked['heat_name'] ?? ''));
            if ($heatName === '') {
                $heatName = ($round === 'Final') ? 'Final' : 'Heat 1';
            }

            $rows[] = [
                'result_id'       => $picked['result_id'] ?? null,
                'skater_id'       => $sid,
                'club_id'         => (int)($picked['club_id'] ?? 0),
                'entry_id'        => $picked['entry_id'] ?? null,
                'race_class_id'   => $classId,
                'bib_number'      => $picked['bib_number'] ?? '',
                'team_name'       => $picked['team_name'] ?? null,
                'team_group_id'   => $picked['team_group_id'] ?? null,
                'team_role'       => $picked['team_role'] ?? null,
                'created_at'      => $picked['created_at'] ?? null,
                'skater_name'     => $picked['skater_name'] ?? ('Skater #' . $sid),
                'gender'          => $picked['gender'] ?? '',
                'asal_sekolah'    => $picked['asal_sekolah'] ?? '',
                'kota_kabupaten'  => $picked['kota_kabupaten'] ?? '',
                'provinsi'        => $picked['provinsi'] ?? '',
                'club_city'       => $picked['club_city'] ?? '',
                'club_province'   => $picked['club_province'] ?? '',
                'city'            => $picked['city'] ?? '',
                'club_name'       => $picked['club_name'] ?? '',
                'heat_name'       => $heatName,
                'start_grid'      => null,
                'heat_rank'       => $picked['rank'] ?? null,
                'rank'            => $picked['rank'] ?? null,
                'point'           => $picked['point'] ?? null,
                'time'            => $picked['time'] ?? null,
                'status'          => !empty($picked['status']) ? $picked['status'] : 'OK',
                'is_official'     => $picked['is_official'] ?? 0,
                'round'           => $picked['round'] ?? $round,
                'print_round_name'=> $picked['print_round_name'] ?? '',
            ];
            $presentSkaters[$sid] = true;
            $changed = true;
        }

        $hasSportFault = false;
        foreach ($rows as $chkRow) {
            if (self::isSportFaultStatus($chkRow['status'] ?? '')) {
                $hasSportFault = true;
                break;
            }
        }

        if ($changed || $hasSportFault) {
            $fmt = strtoupper(trim($raceFormat));
            if ($isRaceBook) {
                usort($rows, static function (array $a, array $b): int {
                    $ha = self::parseHeatNum($a['heat_name'] ?? '');
                    $hb = self::parseHeatNum($b['heat_name'] ?? '');
                    if ($ha !== $hb) return $ha <=> $hb;
                    $hc = strcmp((string)($a['heat_name'] ?? ''), (string)($b['heat_name'] ?? ''));
                    if ($hc !== 0) return $hc;
                    return ((int)($a['start_grid'] ?? 9999)) <=> ((int)($b['start_grid'] ?? 9999));
                });
            } else {
                $rows = self::enrichReadjustedRankKeys($rows);
                usort($rows, static fn(array $a, array $b): int => self::compareNormalizedResultRows($a, $b, $fmt, $isPerHeat, false));
                $rows = self::stripReadjustedRankKeys($rows);
            }
        }

        return $rows;
    }

    /**
     * Parse waktu & status dari keluaran FinishLynx (CSV, Excel, atau PDF).
     * Mendukung format 15.132, 1:37.675, NT, DNS, DNF, DSQ/DQ, serta kolom Place.
     */
    public static function parseLynxTimeAndStatus(?string $rawTime, ?string $rawPlace = null): array {
        $timeRaw = trim((string)$rawTime);
        // Lepas penanda qualifier FinishLynx (mis. "41.835 q", "41.835q", "00.21.911*") tanpa merusak kode status DQ/DSQ
        $timeClean = trim((string)preg_replace('/(?<=\d)\s*[qQ*]+\s*$/', '', str_replace('*', '', $timeRaw)));
        $timeUpper = strtoupper($timeClean);
        $placeTrim = trim((string)$rawPlace);
        $placeUpper = strtoupper($placeTrim);
        $rank = (ctype_digit($placeTrim) && (int)$placeTrim > 0) ? (int)$placeTrim : null;

        if (in_array($placeUpper, ['DNS', 'DNF', 'DSQ', 'DQ', 'SCR', 'ELIM'], true)) {
            $st = ($placeUpper === 'DSQ') ? 'DQ' : (($placeUpper === 'SCR') ? 'DNS' : $placeUpper);
            return ['time' => '00.00.000', 'status' => $st, 'rank' => null, 'keep_status_if_existing' => false];
        }

        if (in_array($timeUpper, ['DNS', 'DNF', 'DSQ', 'DQ', 'SCR', 'ELIM'], true)) {
            $st = ($timeUpper === 'DSQ') ? 'DQ' : (($timeUpper === 'SCR') ? 'DNS' : $timeUpper);
            return ['time' => '00.00.000', 'status' => $st, 'rank' => null, 'keep_status_if_existing' => false];
        }

        if ($timeUpper === 'NT') {
            return [
                'time' => '00.00.000',
                'status' => 'OK',
                'rank' => $rank,
                'keep_status_if_existing' => ($rank === null),
            ];
        }

        if ($timeClean === '') {
            return [
                'time' => '00.00.000',
                'status' => ($rank !== null) ? 'OK' : 'DNF',
                'rank' => $rank,
                'keep_status_if_existing' => false,
            ];
        }

        $normalized = str_replace(':', '.', $timeClean);
        $parts = explode('.', $normalized);
        if (count($parts) === 3 && is_numeric($parts[0]) && is_numeric($parts[1])) {
            $mm = str_pad((string)(int)$parts[0], 2, '0', STR_PAD_LEFT);
            $ss = str_pad((string)(int)$parts[1], 2, '0', STR_PAD_LEFT);
            $ms = str_pad(substr(preg_replace('/\D/', '', $parts[2]) ?? '', 0, 3), 3, '0', STR_PAD_RIGHT);
            return ['time' => "{$mm}.{$ss}.{$ms}", 'status' => 'OK', 'rank' => $rank, 'keep_status_if_existing' => false];
        }
        if (count($parts) === 2 && is_numeric($parts[0])) {
            $ss = str_pad((string)(int)$parts[0], 2, '0', STR_PAD_LEFT);
            $ms = str_pad(substr(preg_replace('/\D/', '', $parts[1]) ?? '', 0, 3), 3, '0', STR_PAD_RIGHT);
            return ['time' => "00.{$ss}.{$ms}", 'status' => 'OK', 'rank' => $rank, 'keep_status_if_existing' => false];
        }

        return ['time' => '00.00.000', 'status' => 'OK', 'rank' => $rank, 'keep_status_if_existing' => true];
    }

    /**
     * Ekstrak daftar hasil FinishLynx dari tabel mentah (CSV / XLSX / hasil parse PDF).
     * Mendukung header standar (`Place, Id/Bib, ..., Time`) maupun header PDF Lynx (`Place, Name, Affiliation, Time, Points`)
     * di mana BIB berada bersama heat di kolom Affiliation (mis. "97 Final").
     */
    public static function parseLynxTableRows(array $rowsToProcess): array {
        $headerFound = false;
        $idxPlace = 0;
        $idxBib = null;
        $idxName = null;
        $idxAffiliation = null;
        $idxTime = null;
        $idxPoints = null;
        $entries = [];

        foreach ($rowsToProcess as $data) {
            if (!is_array($data)) continue;
            if (count($data) === 1 && !empty($data[0])) {
                $split = preg_split('/\s{2,}/', trim((string)$data[0]));
                if (is_array($split) && count($split) >= 2) {
                    $data = $split;
                }
            }

            $joinedLower = strtolower(trim(implode(' ', array_map('strval', $data))));
            if ($joinedLower === '') continue;

            // Cek header (juga menangani header berulang di halaman PDF ke-2 dst.)
            $isHeaderRow = false;
            $hasPlace = false;
            $hasTime = false;
            $hasIdOrAffil = false;
            foreach ($data as $cell) {
                $c = strtolower(trim((string)$cell));
                if (strpos($c, 'place') !== false) $hasPlace = true;
                if (strpos($c, 'time') !== false) $hasTime = true;
                if ($c === 'id' || strpos($c, 'bib') !== false || strpos($c, 'affiliation') !== false || strpos($c, 'heat') !== false || $c === 'name') {
                    $hasIdOrAffil = true;
                }
            }
            if ($hasPlace && ($hasTime || $hasIdOrAffil)) {
                $isHeaderRow = true;
            }

            if ($isHeaderRow) {
                $headerFound = true;
                $idxPlace = 0;
                $idxBib = null;
                $idxName = null;
                $idxAffiliation = null;
                $idxTime = null;
                $idxPoints = null;
                foreach ($data as $idx => $val) {
                    $v = strtolower(trim((string)$val));
                    if (strpos($v, 'place') !== false) {
                        $idxPlace = $idx;
                    } elseif ($v === 'id' || strpos($v, 'bib') !== false) {
                        $idxBib = $idx;
                    } elseif (strpos($v, 'name') !== false) {
                        if ($idxName === null || $v === 'name') {
                            $idxName = $idx;
                        }
                    } elseif (strpos($v, 'affiliation') !== false || strpos($v, 'heat') !== false) {
                        $idxAffiliation = $idx;
                    } elseif (strpos($v, 'time') !== false) {
                        $idxTime = $idx;
                    } elseif (strpos($v, 'point') !== false || $v === 'pts') {
                        $idxPoints = $idx;
                    }
                }
                continue;
            }

            if (!$headerFound || count($data) < 2) continue;

            // Abaikan baris footer/metadata PDF Lynx
            if (strpos($joinedLower, 'copyright') !== false || preg_match('/^page\s+\d+\s+of\s+\d+/', $joinedLower)) {
                continue;
            }

            $rawPlace = trim((string)($data[$idxPlace] ?? ''));
            $rawTime = $idxTime !== null ? trim((string)($data[$idxTime] ?? '')) : '';
            if ($rawTime === '' && ($idxTime === null || !isset($data[$idxTime]))) {
                foreach ($data as $idx => $cell) {
                    if ($idx === $idxPlace) continue;
                    $cTrim = trim((string)$cell);
                    if (preg_match('/^(?:NT|DNS|DNF|DSQ|DQ|SCR|(?:\d+[:.])?\d+\.\d+(?:\s*[qQ])?\*?)$/i', $cTrim)) {
                        $rawTime = $cTrim;
                        break;
                    }
                }
            }
            if ($rawPlace === '' && $rawTime === '') {
                continue;
            }

            $bib = $idxBib !== null ? trim((string)($data[$idxBib] ?? '')) : '';
            $nameRaw = $idxName !== null ? trim((string)($data[$idxName] ?? '')) : '';
            $affilRaw = $idxAffiliation !== null ? trim((string)($data[$idxAffiliation] ?? '')) : '';
            $heatHint = $affilRaw;

            if ($bib !== '' && preg_match('/^(\d+)\s+([A-Za-z].*)$/', $bib, $bm)) {
                $bib = $bm[1];
                if ($heatHint === '') $heatHint = trim($bm[2]);
            }

            // Format PDF Lynx baru: BIB ada di depan kolom Name (mis. "716_NAZEA..." atau "1293, ASSYIFA...") dan Heat di kolom Affiliation ("Heat 1")
            if ($bib === '' && $nameRaw !== '' && preg_match('/^(\d{1,5})\s*[,_-](.*)$/', $nameRaw, $nm)) {
                $bib = $nm[1];
                if ($heatHint === '' && preg_match('/((?:Semi(?:final)?|Heat)\s*\d+|Final)\s*$/i', $nm[2], $hm)) {
                    $heatHint = trim($hm[1]);
                }
            }

            // Pada template PDF Lynx lama, BIB berada di kolom Affiliation (mis. "97 Final" atau "97 Heat 1")
            if ($bib === '' && $affilRaw !== '') {
                if (preg_match('/^(\d+)(?:\s+(.*))?$/', $affilRaw, $m)) {
                    $bib = $m[1];
                    $heatHint = trim($m[2] ?? '');
                }
            }

            // Fallback kolom Name tanpa koma bila Affiliation juga tidak berisi BIB
            if ($bib === '' && $nameRaw !== '' && preg_match('/^(\d{1,5})(?:\s+(.*))?$/', $nameRaw, $nm)) {
                $bib = $nm[1];
                if ($heatHint === '' && !empty($nm[2]) && preg_match('/((?:Semi(?:final)?|Heat)\s*\d+|Final)\s*$/i', $nm[2], $hm)) {
                    $heatHint = trim($hm[1]);
                }
            }

            // Fallback pencarian BIB bila kolom bergeser saat parsing spasi
            if ($bib === '') {
                foreach ($data as $idx => $cell) {
                    if ($idx === $idxPlace || $idx === $idxTime || $idx === $idxPoints) continue;
                    $cTrim = trim((string)$cell);
                    if (preg_match('/^(\d{1,5})(?:[,_\s-]+(.+))?$/', $cTrim, $m)) {
                        $bib = $m[1];
                        if ($heatHint === '' && !empty($m[2])) $heatHint = trim($m[2]);
                        break;
                    }
                }
            }
            if ($bib === '' || !preg_match('/\d/', $bib)) continue;

            $rawPoints = $idxPoints !== null ? trim((string)($data[$idxPoints] ?? '')) : '';
            $pointVal = ($rawPoints !== '' && is_numeric($rawPoints)) ? (int)$rawPoints : null;

            $parsed = self::parseLynxTimeAndStatus($rawTime, $rawPlace);
            $entries[] = [
                'place'                   => $rawPlace,
                'bib'                     => $bib,
                'heat'                    => $heatHint,
                'time'                    => $parsed['time'],
                'status'                  => $parsed['status'],
                'rank'                    => $parsed['rank'],
                'point'                   => $pointVal,
                'keep_status_if_existing' => $parsed['keep_status_if_existing'],
            ];
        }

        return [
            'header_found' => $headerFound,
            'entries'      => $entries,
        ];
    }

    public static function parseTimeSortable(?string $time): int {
        $t = trim((string)$time);
        if ($t === '' || $t === '00.00.000' || $t === '00:00.000') {
            return PHP_INT_MAX;
        }
        $digits = preg_replace('/\D+/', '', $t);
        return $digits === '' ? PHP_INT_MAX : (int)$digits;
    }

    public static function compareAdvancementRows(array $a, array $b): int {
        $aTime = $a['_eff_time_sort'] ?? self::parseTimeSortable($a['time'] ?? '');
        $bTime = $b['_eff_time_sort'] ?? self::parseTimeSortable($b['time'] ?? '');
        if ($aTime !== $bTime) return $aTime <=> $bTime;
        $aRank = (!empty($a['rank']) && (int)$a['rank'] > 0) ? (int)$a['rank'] : PHP_INT_MAX;
        $bRank = (!empty($b['rank']) && (int)$b['rank'] > 0) ? (int)$b['rank'] : PHP_INT_MAX;
        return $aRank <=> $bRank;
    }

    /**
     * Kelompokkan hasil babak penyisihan per unit tanding (tim beregu atau skater individu)
     * sambil menjaga pemisahan tim via team_group_id / club_id dan memilih catatan waktu/rank terbaik antar anggota tim.
     */
    public static function groupQualifyingEntries(array $rawResults, bool $isRelay, array $skaterToTeamIds = []): array {
        $grouped = [];
        foreach ($rawResults as $r) {
            if ($isRelay) {
                $heat = trim((string)($r['heat_name'] ?? ''));
                $tgId = trim((string)($r['team_group_id'] ?? ''));
                if ($tgId !== '') {
                    $teamKey = $heat . '|tg:' . $tgId;
                } else {
                    $cId = (int)($r['club_id'] ?? 0);
                    $tName = strtolower(trim((string)($r['team_name'] ?? '')));
                    $cName = strtolower(trim((string)($r['club_name'] ?? '')));
                    $fallback = $tName !== '' ? $tName : ($cName !== '' ? $cName : (string)($r['bib_number'] ?? $r['skater_id'] ?? ''));
                    $teamKey = $heat . '|c' . $cId . '|' . $fallback;
                }
            } else {
                $teamKey = (string)($r['skater_id'] ?? '');
            }

            if (!isset($grouped[$teamKey])) {
                $grouped[$teamKey] = $r;
                $grouped[$teamKey]['group_skater_ids'] = ($isRelay && !empty($skaterToTeamIds[(int)($r['skater_id'] ?? 0)]))
                    ? array_values(array_map('intval', $skaterToTeamIds[(int)$r['skater_id']]))
                    : [];
            } else {
                // Jika baris awal anggota tim belum punya waktu/rank sah, ambil dari anggota tim yang punya catatan sah
                if (self::parseTimeSortable($grouped[$teamKey]['time'] ?? '') === PHP_INT_MAX && self::parseTimeSortable($r['time'] ?? '') !== PHP_INT_MAX) {
                    $grouped[$teamKey]['time'] = $r['time'];
                }
                if (empty($grouped[$teamKey]['rank']) && !empty($r['rank'])) {
                    $grouped[$teamKey]['rank'] = $r['rank'];
                }
            }

            $sid = (int)($r['skater_id'] ?? 0);
            if ($sid > 0 && !in_array($sid, $grouped[$teamKey]['group_skater_ids'], true)) {
                $grouped[$teamKey]['group_skater_ids'][] = $sid;
            }
        }
        return array_values($grouped);
    }

    private static function parseHeatNum(?string $heatName): int {
        $digits = preg_replace('/\D+/', '', (string)$heatName);
        return $digits === '' ? PHP_INT_MAX : (int)$digits;
    }

    private static function resolveEntity(array $row, string $groupBy): array {
        if ($groupBy === 'school') {
            $name = trim((string)($row['asal_sekolah'] ?? '')) ?: 'TANPA SEKOLAH';
            $region = trim((string)($row['kota_kabupaten'] ?? '')) ?: '-';
            return ['key' => 'school:' . strtolower($name), 'name' => $name, 'region' => $region];
        }
        if ($groupBy === 'province') {
            $name = trim((string)($row['provinsi'] ?? ''))
                ?: trim((string)($row['club_province'] ?? ''))
                ?: trim((string)($row['city_province'] ?? ''))
                ?: 'TANPA PROVINSI';
            return ['key' => 'prov:' . strtolower($name), 'name' => $name, 'region' => ''];
        }
        if ($groupBy === 'city') {
            $name = trim((string)($row['kota_kabupaten'] ?? '')) ?: trim((string)($row['city_province'] ?? '')) ?: 'TANPA KOTA/KAB';
            $region = trim((string)($row['provinsi'] ?? '')) ?: '-';
            return ['key' => 'city:' . strtolower($name), 'name' => $name, 'region' => $region];
        }
        $clubId = (int)($row['club_id'] ?? 0);
        $name = trim((string)($row['club_name'] ?? '')) ?: 'TANPA KLUB';
        $region = trim((string)($row['city_province'] ?? '')) ?: '-';
        $key = $clubId > 0 ? ('club:' . $clubId) : ('clubname:' . strtolower($name));
        return ['key' => $key, 'name' => $name, 'region' => $region];
    }

    private static function formatEligibilityNote(array $allowedRanks, int $count, string $unitLabel, array $rules): string {
        if (empty($rules['min_rule_enabled'])) {
            return $count > 0
                ? "Semua medali dihitung ({$count} {$unitLabel}; batas minimal OFF)"
                : "Belum ada {$unitLabel} terdaftar";
        }
        if ($count <= 0) {
            return "Belum ada {$unitLabel} terdaftar";
        }
        if (empty($allowedRanks)) {
            return "Tidak dihitung ke Juara Umum ({$unitLabel} < {$rules['min_gold']})";
        }
        if (count($allowedRanks) < 3) {
            $medalNames = [];
            if (in_array(1, $allowedRanks, true)) $medalNames[] = 'Emas';
            if (in_array(2, $allowedRanks, true)) $medalNames[] = 'Perak';
            if (in_array(3, $allowedRanks, true)) $medalNames[] = 'Perunggu';
            return 'Hanya ' . implode(' & ', $medalNames) . " dihitung ({$count} {$unitLabel})";
        }
        return "Semua medali dihitung ({$count} {$unitLabel})";
    }

    /**
     * Hitung klasemen Juara Umum Klub (Speed & Standart) langsung dari data array (testable tanpa DB).
     */
    public static function computeStandingsFromData(
        array $classes,
        array $startingParticipantsByClass,
        array $resultsByClass,
        array $teamClubsByClass,
        string $groupBy = 'club',
        array $thbRules = []
    ): array {
        $rules = self::normalizeThbRules($thbRules);
        $isContingentMode = ($rules['count_mode'] === 'contingent');
        $unitLabel = $isContingentMode ? 'kontingen' : 'peserta';
        $tallies = ['Speed' => [], 'Standart' => []];
        $blockedByEntity = ['Speed' => [], 'Standart' => []];
        $classAudit = [];
        $classReview = [];
        $mixExclusions = [];

        foreach ($classes as $cls) {
            $classId = (int)($cls['id'] ?? 0);
            $category = self::normalizeCategory((string)($cls['class_name'] ?? ''));
            if ($category === null) {
                continue; // Hanya Speed & Standart
            }
            if (($cls['category_name'] ?? '') === 'EKSEBISI') {
                continue;
            }

            $distName = (string)($cls['distance_name'] ?? '');
            $isTeam = RollTeamHelper::classifyDistance($distName) !== null;

            // Hitung jumlah peserta/tim & jumlah kontingen unik dari starting list babak awal
            $startRows = $startingParticipantsByClass[$classId] ?? [];
            $uniqueParticipants = [];
            $uniqueContingents = [];
            $contingentParticipantSets = [];
            foreach ($startRows as $sr) {
                if ($isTeam) {
                    $pKey = self::buildTeamKey($sr['team_name'] ?? '', $sr['club_id'] ?? 0, $sr['bib_number'] ?? '', $sr['skater_id'] ?? 0, $sr['team_group_id'] ?? null);
                } else {
                    $pKey = 'skater:' . (int)($sr['skater_id'] ?? 0);
                }
                $uniqueParticipants[$pKey] = true;
                $cEntity = self::resolveEntity($sr, $groupBy);
                $uniqueContingents[$cEntity['key']] = $cEntity['name'];
                $contingentParticipantSets[$cEntity['key']][$pKey] = true;
            }
            $contingentBreakdown = [];
            foreach ($uniqueContingents as $cKey => $cName) {
                $contingentBreakdown[] = [
                    'key'   => $cKey,
                    'name'  => $cName,
                    'count' => count($contingentParticipantSets[$cKey] ?? []),
                ];
            }
            usort($contingentBreakdown, function ($a, $b) {
                if ($a['count'] !== $b['count']) return $b['count'] <=> $a['count'];
                return strcasecmp($a['name'], $b['name']);
            });
            $contingentNames = array_column($contingentBreakdown, 'name');
            $contingentSummary = implode(', ', array_map(fn($cb) => $cb['name'] . ' (' . $cb['count'] . ')', $contingentBreakdown));

            $participantCount = count($uniqueParticipants);
            $contingentCount = count($uniqueContingents);
            $effectiveCount = $isContingentMode ? $contingentCount : $participantCount;

            $allowedRanks = self::allowedRanksForCount($effectiveCount, $rules);
            $participantRule = array_merge($rules, ['min_rule_enabled' => 1, 'count_mode' => 'participant']);
            $contingentRule = array_merge($rules, ['min_rule_enabled' => 1, 'count_mode' => 'contingent']);
            $allowedParticipant = self::allowedRanksForCount($participantCount, $participantRule);
            $allowedContingent = self::allowedRanksForCount($contingentCount, $contingentRule);

            $classLabel = trim(
                (!empty($cls['race_number']) ? $cls['race_number'] . ' - ' : '') .
                $category . ' ' .
                ($cls['group_name'] ?? '') . ' ' .
                ($cls['gender'] ?? '') . ' ' .
                $distName
            );

            $note = self::formatEligibilityNote($allowedRanks, $effectiveCount, $unitLabel, $rules);
            $reviewEntry = [
                'race_class_id'        => $classId,
                'label'                => $classLabel,
                'category'             => $category,
                'is_team'              => $isTeam,
                'participants_count'   => $participantCount,
                'contingents_count'    => $contingentCount,
                'contingent_names'     => $contingentNames,
                'contingent_breakdown' => $contingentBreakdown,
                'contingent_summary'   => $contingentSummary,
                'effective_count'      => $effectiveCount,
                'unit_label'           => $unitLabel,
                'allowed_ranks'        => $allowedRanks,
                'allowed_participant'  => $allowedParticipant,
                'allowed_contingent'   => $allowedContingent,
                'note_participant'     => self::formatEligibilityNote($allowedParticipant, $participantCount, 'peserta', $participantRule),
                'note_contingent'      => self::formatEligibilityNote($allowedContingent, $contingentCount, 'kontingen', $contingentRule),
                'differs_by_mode'      => ($allowedParticipant !== $allowedContingent),
                'note'                 => $note,
                'calc_status'          => 'Belum Ada Hasil',
                'podium_1'             => '-',
                'podium_2'             => '-',
                'podium_3'             => '-',
            ];

            if (!empty($rules['min_rule_enabled']) && $effectiveCount > 0 && $effectiveCount < $rules['min_bronze']) {
                $classAudit[] = [
                    'race_class_id'      => $classId,
                    'label'              => $classLabel,
                    'category'           => $category,
                    'participants'       => $effectiveCount,
                    'participants_count' => $participantCount,
                    'contingents_count'  => $contingentCount,
                    'contingent_summary' => $contingentSummary,
                    'unit_label'         => $unitLabel,
                    'allowed_ranks'      => $allowedRanks,
                    'note'               => $note,
                ];
            }

            // Pilih babak penentu: 'Final' jika ada, atau babak tertinggi yang punya hasil
            $roundsMap = $resultsByClass[$classId] ?? [];
            $validRows = [];
            if (!empty($roundsMap)) {
                if (isset($roundsMap['Final'])) {
                    $targetRound = 'Final';
                } else {
                    $roundNames = array_keys($roundsMap);
                    usort($roundNames, function ($a, $b) {
                        $oa = self::$ROUND_ORDER[$a] ?? 5;
                        $ob = self::$ROUND_ORDER[$b] ?? 5;
                        return $oa <=> $ob;
                    });
                    $targetRound = end($roundNames);
                }
                $rawRows = $roundsMap[$targetRound] ?? [];
                $validRows = array_values(array_filter($rawRows, fn($r) => self::isOkStatus($r['status'] ?? 'OK')));
            }

            if (empty($validRows)) {
                if (empty($allowedRanks)) {
                    $reviewEntry['calc_status'] = 'Gagal Aturan THB';
                }
                $classReview[] = $reviewEntry;
                continue;
            }

            // Untuk nomor beregu, agregasikan 1 baris per unit tim di heat tersebut agar 1 tim = 1 medali
            if ($isTeam) {
                $teamContenders = [];
                foreach ($validRows as $r) {
                    $tKey = self::buildTeamKey($r['team_name'] ?? '', $r['club_id'] ?? 0, $r['bib_number'] ?? '', $r['skater_id'] ?? 0, $r['team_group_id'] ?? null);
                    $contenderKey = ($r['heat_name'] ?? '') . '|' . $tKey;
                    if (!isset($teamContenders[$contenderKey])) {
                        $r['_team_key'] = $tKey;
                        $teamContenders[$contenderKey] = $r;
                    }
                }
                $contenders = array_values($teamContenders);
            } else {
                $contenders = $validRows;
            }

            // Urutkan peringkat global lintas heat (menghormati SF(RR) / penyesuaian rank)
            $contenders = self::sortContendersForMedal($contenders, $distName);
            $countedRanksInClass = [];
            $blockedRanksInClass = [];

            foreach ($contenders as $idx => $winner) {
                $globalRank = $idx + 1;
                if ($globalRank > 3) break;

                $entity = self::resolveEntity($winner, $groupBy);
                $eKey = $entity['key'];
                $winnerDisplay = $isTeam
                    ? (trim((string)($winner['team_name'] ?? '')) ?: $entity['name'])
                    : (trim((string)($winner['skater_name'] ?? '')) !== '' ? trim((string)$winner['skater_name']) . ' (' . $entity['name'] . ')' : $entity['name']);
                $medalWord = $globalRank === 1 ? 'Emas' : ($globalRank === 2 ? 'Perak' : 'Perunggu');

                $isRankAllowed = in_array($globalRank, $allowedRanks, true);
                if (!$isRankAllowed) {
                    $needMin = $globalRank === 1 ? $rules['min_gold'] : ($globalRank === 2 ? $rules['min_silver'] : $rules['min_bronze']);
                    $failReason = $effectiveCount === 0
                        ? 'Belum ada startlist'
                        : "THB {$medalWord}: {$effectiveCount} {$unitLabel} < min {$needMin}";
                    $reviewEntry['podium_' . $globalRank] = $winnerDisplay . ' [GAGAL: ' . $failReason . ']';
                    $blockedRanksInClass[] = $globalRank;
                    $blockedByEntity[$category][$eKey]['entity_name'] = $entity['name'];
                    $blockedByEntity[$category][$eKey]['events'][] = "{$classLabel} [{$medalWord}] ({$failReason})";
                    continue;
                }

                // Cek Relay Mix Club (hanya untuk nomor beregu jika aturan aktif)
                if ($isTeam && !empty($rules['exclude_mix_club'])) {
                    $tKey = $winner['_team_key'] ?? self::buildTeamKey($winner['team_name'] ?? '', $winner['club_id'] ?? 0, $winner['bib_number'] ?? '', $winner['skater_id'] ?? 0, $winner['team_group_id'] ?? null);
                    $teamClubIds = $teamClubsByClass[$classId][$tKey] ?? [];
                    if (count($teamClubIds) > 1) {
                        $teamLabel = trim((string)($winner['team_name'] ?? '')) ?: $tKey;
                        $mixExclusions[] = [
                            'race_class_id' => $classId,
                            'label'         => $classLabel,
                            'team_name'     => $teamLabel,
                            'rank'          => $globalRank,
                            'club_count'    => count($teamClubIds),
                        ];
                        $failReason = 'Mix Club (' . count($teamClubIds) . ' klub)';
                        $reviewEntry['podium_' . $globalRank] = $winnerDisplay . ' [GAGAL: ' . $failReason . ']';
                        $blockedRanksInClass[] = $globalRank;
                        $blockedByEntity[$category][$eKey]['entity_name'] = $entity['name'];
                        $blockedByEntity[$category][$eKey]['events'][] = "{$classLabel} [{$medalWord}] ({$failReason})";
                        continue; // Tim Mix Club tidak masuk poin Juara Umum Klub
                    }
                }

                if (!isset($tallies[$category][$eKey])) {
                    $tallies[$category][$eKey] = [
                        'entity_name'   => $entity['name'],
                        'club_name'     => $entity['name'],
                        'region_name'   => $entity['region'],
                        'gold'          => 0,
                        'silver'        => 0,
                        'bronze'        => 0,
                        'total'         => 0,
                        'rank'          => 0,
                        'gold_events'   => [],
                        'silver_events' => [],
                        'bronze_events' => [],
                        'blocked_events'=> [],
                    ];
                }

                if ($globalRank === 1) {
                    $tallies[$category][$eKey]['gold']++;
                    $tallies[$category][$eKey]['gold_events'][] = $classLabel;
                } elseif ($globalRank === 2) {
                    $tallies[$category][$eKey]['silver']++;
                    $tallies[$category][$eKey]['silver_events'][] = $classLabel;
                } elseif ($globalRank === 3) {
                    $tallies[$category][$eKey]['bronze']++;
                    $tallies[$category][$eKey]['bronze_events'][] = $classLabel;
                }
                $countedRanksInClass[] = $globalRank;
                $reviewEntry['podium_' . $globalRank] = $winnerDisplay . ' [TERHITUNG]';
            }

            $totalPodiums = min(3, count($contenders));
            if (empty($countedRanksInClass)) {
                $reviewEntry['calc_status'] = 'Gagal Aturan THB';
            } elseif (count($countedRanksInClass) < $totalPodiums || !empty($blockedRanksInClass)) {
                $reviewEntry['calc_status'] = 'Dihitung Sebagian';
            } else {
                $reviewEntry['calc_status'] = 'Dihitung Penuh';
            }
            $classReview[] = $reviewEntry;
        }

        // Sort & beri rank kompetisi standar (1, 1, 3, ...)
        $standings = [];
        $champions = [];
        $blockedOnly = ['Speed' => [], 'Standart' => []];
        foreach (['Speed', 'Standart'] as $cat) {
            foreach ($tallies[$cat] as $eKey => &$tallyRow) {
                $tallyRow['blocked_events'] = $blockedByEntity[$cat][$eKey]['events'] ?? [];
            }
            unset($tallyRow);

            foreach ($blockedByEntity[$cat] as $eKey => $bInfo) {
                if (!isset($tallies[$cat][$eKey])) {
                    $blockedOnly[$cat][] = [
                        'entity_name'    => $bInfo['entity_name'],
                        'club_name'      => $bInfo['entity_name'],
                        'blocked_events' => $bInfo['events'],
                    ];
                }
            }
            usort($blockedOnly[$cat], fn($a, $b) => strcasecmp($a['entity_name'], $b['entity_name']));

            $rows = array_values($tallies[$cat]);
            foreach ($rows as &$r) {
                $r['total'] = $r['gold'] + $r['silver'] + $r['bronze'];
            }
            unset($r);

            usort($rows, function ($a, $b) {
                if ($a['gold'] !== $b['gold']) return $b['gold'] <=> $a['gold'];
                if ($a['silver'] !== $b['silver']) return $b['silver'] <=> $a['silver'];
                if ($a['bronze'] !== $b['bronze']) return $b['bronze'] <=> $a['bronze'];
                return strcasecmp($a['entity_name'], $b['entity_name']);
            });

            $prevMedalKey = null;
            $currentRank = 0;
            foreach ($rows as $idx => &$r) {
                $medalKey = $r['gold'] . '-' . $r['silver'] . '-' . $r['bronze'];
                if ($medalKey !== $prevMedalKey) {
                    $currentRank = $idx + 1;
                    $prevMedalKey = $medalKey;
                }
                $r['rank'] = $currentRank;
            }
            unset($r);

            $standings[$cat] = $rows;
            $champions[$cat] = array_values(array_filter($rows, fn($r) => $r['rank'] === 1 && $r['total'] > 0));
        }

        return [
            'standings'      => $standings,
            'champions'      => $champions,
            'blocked_only'   => $blockedOnly,
            'class_audit'    => $classAudit,
            'class_review'   => $classReview,
            'mix_exclusions' => $mixExclusions,
            'thb_rules'      => $rules,
        ];
    }

    /**
     * Simulasikan perbandingan hasil perolehan medali antara mode Per Peserta, Per Kontingen, dan Tanpa Batas Minimal (OFF).
     */
    public static function buildModeReviewFromData(
        array $classes,
        array $startingParticipantsByClass,
        array $resultsByClass,
        array $teamClubsByClass,
        string $groupBy = 'club',
        array $thbRules = []
    ): array {
        $activeRules = self::normalizeThbRules($thbRules);
        $active = self::computeStandingsFromData($classes, $startingParticipantsByClass, $resultsByClass, $teamClubsByClass, $groupBy, $activeRules);

        $modeConfigs = [
            'participant' => array_merge($activeRules, ['min_rule_enabled' => 1, 'count_mode' => 'participant']),
            'contingent'  => array_merge($activeRules, ['min_rule_enabled' => 1, 'count_mode' => 'contingent']),
            'off'         => array_merge($activeRules, ['min_rule_enabled' => 0, 'count_mode' => 'participant']),
        ];

        $modes = [];
        foreach ($modeConfigs as $mKey => $cfg) {
            $modes[$mKey] = self::computeStandingsFromData(
                $classes,
                $startingParticipantsByClass,
                $resultsByClass,
                $teamClubsByClass,
                $groupBy,
                $cfg
            );
        }

        $entityDiffs = ['Speed' => [], 'Standart' => []];
        foreach (['Speed', 'Standart'] as $cat) {
            $map = [];
            foreach ($modeConfigs as $mKey => $_) {
                foreach ($modes[$mKey]['standings'][$cat] ?? [] as $row) {
                    $name = $row['entity_name'];
                    $nKey = strtolower($name);
                    if (!isset($map[$nKey])) {
                        $map[$nKey] = [
                            'entity_name' => $name,
                            'participant' => ['gold' => 0, 'silver' => 0, 'bronze' => 0, 'total' => 0, 'rank' => null],
                            'contingent'  => ['gold' => 0, 'silver' => 0, 'bronze' => 0, 'total' => 0, 'rank' => null],
                            'off'         => ['gold' => 0, 'silver' => 0, 'bronze' => 0, 'total' => 0, 'rank' => null],
                            'has_diff'    => false,
                        ];
                    }
                    $map[$nKey][$mKey] = [
                        'gold'   => (int)$row['gold'],
                        'silver' => (int)$row['silver'],
                        'bronze' => (int)$row['bronze'],
                        'total'  => (int)$row['total'],
                        'rank'   => (int)$row['rank'],
                    ];
                }
            }
            $diffRows = array_values($map);
            foreach ($diffRows as &$dr) {
                $sigP = $dr['participant']['gold'] . '-' . $dr['participant']['silver'] . '-' . $dr['participant']['bronze'];
                $sigC = $dr['contingent']['gold'] . '-' . $dr['contingent']['silver'] . '-' . $dr['contingent']['bronze'];
                $sigO = $dr['off']['gold'] . '-' . $dr['off']['silver'] . '-' . $dr['off']['bronze'];
                $dr['has_diff'] = ($sigP !== $sigC) || ($sigP !== $sigO);
            }
            unset($dr);

            usort($diffRows, function ($a, $b) {
                if ($a['off']['gold'] !== $b['off']['gold']) return $b['off']['gold'] <=> $a['off']['gold'];
                if ($a['off']['silver'] !== $b['off']['silver']) return $b['off']['silver'] <=> $a['off']['silver'];
                if ($a['off']['bronze'] !== $b['off']['bronze']) return $b['off']['bronze'] <=> $a['off']['bronze'];
                return strcasecmp($a['entity_name'], $b['entity_name']);
            });
            $entityDiffs[$cat] = $diffRows;
        }

        return [
            'active'       => $active,
            'modes'        => $modes,
            'class_review' => $active['class_review'],
            'entity_diffs' => $entityDiffs,
        ];
    }

    private static function loadStandingsDataset($db, int $eventId, bool $publishedOnly): array {
        if (!$db || $eventId <= 0) {
            return [[], [], [], []];
        }

        $publishedSql = $publishedOnly ? " AND ed.result_status = 'Published'" : '';
        $stmtClasses = $db->prepare("
            SELECT ed.id, ed.race_number, ed.gender, ed.category_name, ed.result_status,
                   d.distance_name, a.group_name, a.min_year, skc.class_name
            FROM roll_event_details ed
            LEFT JOIN roll_ref_distances d ON ed.distance_id = d.id
            LEFT JOIN roll_ref_age_groups a ON ed.age_group_id = a.id
            LEFT JOIN roll_ref_skate_classes skc ON ed.skate_class_id = skc.id
            WHERE ed.event_id = ?
              AND (ed.category_name != 'EKSEBISI' OR ed.category_name IS NULL)
              {$publishedSql}
            ORDER BY CAST(ed.race_number AS UNSIGNED) ASC, ed.race_number ASC, ed.id ASC
        ");
        $stmtClasses->execute([$eventId]);
        $classes = $stmtClasses->fetchAll(\PDO::FETCH_ASSOC);

        if (empty($classes)) {
            return [[], [], [], []];
        }

        try {
            $stmtPeloton = $db->prepare("
                SELECT p.race_class_id, p.round, p.skater_id, e.team_name, e.team_group_id, e.bib_number,
                       COALESCE(NULLIF(s.club_id, 0), e.club_id) as club_id,
                       s.asal_sekolah, s.kota_kabupaten, s.provinsi,
                       c.club_name, c.city_province, c.province as club_province
                FROM roll_pelotons p
                JOIN roll_skaters s ON p.skater_id = s.id
                LEFT JOIN roll_entries e ON p.skater_id = e.skater_id AND p.race_class_id = e.race_class_id AND p.event_id = e.event_id
                LEFT JOIN roll_clubs c ON COALESCE(NULLIF(s.club_id, 0), e.club_id) = c.id
                WHERE p.event_id = ?
            ");
            $stmtPeloton->execute([$eventId]);
            $pelotonRows = $stmtPeloton->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $ex) {
            $stmtPeloton = $db->prepare("
                SELECT p.race_class_id, p.round, p.skater_id, e.team_name, '' as team_group_id, e.bib_number,
                       s.club_id, s.asal_sekolah, s.kota_kabupaten, s.provinsi,
                       c.club_name, c.city_province, '' as club_province
                FROM roll_pelotons p
                JOIN roll_skaters s ON p.skater_id = s.id
                LEFT JOIN roll_entries e ON p.skater_id = e.skater_id AND p.race_class_id = e.race_class_id AND p.event_id = e.event_id
                LEFT JOIN roll_clubs c ON s.club_id = c.id
                WHERE p.event_id = ?
            ");
            $stmtPeloton->execute([$eventId]);
            $pelotonRows = $stmtPeloton->fetchAll(\PDO::FETCH_ASSOC);
        }

        $pelotonByClassRound = [];
        foreach ($pelotonRows as $pr) {
            $pelotonByClassRound[(int)$pr['race_class_id']][$pr['round']][] = $pr;
        }

        try {
            $stmtPaidEntries = $db->prepare("
                SELECT e.race_class_id, e.skater_id, e.team_name, e.team_group_id, e.bib_number,
                       COALESCE(NULLIF(s.club_id, 0), e.club_id) as club_id,
                       s.asal_sekolah, s.kota_kabupaten, s.provinsi,
                       c.club_name, c.city_province, c.province as club_province
                FROM roll_entries e
                JOIN roll_skaters s ON e.skater_id = s.id
                LEFT JOIN roll_clubs c ON COALESCE(NULLIF(s.club_id, 0), e.club_id) = c.id
                LEFT JOIN roll_payments pay ON pay.club_id = COALESCE(NULLIF(e.club_id, 0), s.club_id) AND pay.event_id = e.event_id AND (e.is_manual = 0 OR e.is_manual IS NULL)
                LEFT JOIN roll_manual_payments mpay ON mpay.invoice_code = e.manual_invoice_code AND e.is_manual = 1
                WHERE e.event_id = ? AND (pay.status = 'Paid' OR mpay.status = 'Paid')
            ");
            $stmtPaidEntries->execute([$eventId]);
            $paidRows = $stmtPaidEntries->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $ex) {
            $stmtPaidEntries = $db->prepare("
                SELECT e.race_class_id, e.skater_id, e.team_name, '' as team_group_id, e.bib_number,
                       s.club_id, s.asal_sekolah, s.kota_kabupaten, s.provinsi,
                       c.club_name, c.city_province, '' as club_province
                FROM roll_entries e
                JOIN roll_skaters s ON e.skater_id = s.id
                LEFT JOIN roll_clubs c ON s.club_id = c.id
                LEFT JOIN roll_payments pay ON pay.club_id = s.club_id AND pay.event_id = e.event_id AND (e.is_manual = 0 OR e.is_manual IS NULL)
                LEFT JOIN roll_manual_payments mpay ON mpay.invoice_code = e.manual_invoice_code AND e.is_manual = 1
                WHERE e.event_id = ? AND (pay.status = 'Paid' OR mpay.status = 'Paid')
            ");
            $stmtPaidEntries->execute([$eventId]);
            $paidRows = $stmtPaidEntries->fetchAll(\PDO::FETCH_ASSOC);
        }

        $paidByClass = [];
        $teamClubsByClass = [];
        foreach ($paidRows as $pe) {
            $cid = (int)$pe['race_class_id'];
            $paidByClass[$cid][] = $pe;
            $tKey = self::buildTeamKey($pe['team_name'] ?? '', $pe['club_id'] ?? 0, $pe['bib_number'] ?? '', $pe['skater_id'] ?? 0, $pe['team_group_id'] ?? null);
            if (!empty($pe['club_id'])) {
                $teamClubsByClass[$cid][$tKey][(int)$pe['club_id']] = true;
            }
        }

        try {
            $stmtAllTeamEntries = $db->prepare("
                SELECT e.race_class_id, e.skater_id, e.team_name, e.team_group_id, e.bib_number,
                       COALESCE(NULLIF(s.club_id, 0), e.club_id) as club_id
                FROM roll_entries e
                JOIN roll_skaters s ON e.skater_id = s.id
                WHERE e.event_id = ?
            ");
            $stmtAllTeamEntries->execute([$eventId]);
            $allEntryRows = $stmtAllTeamEntries->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $ex) {
            $stmtAllTeamEntries = $db->prepare("
                SELECT e.race_class_id, e.skater_id, e.team_name, '' as team_group_id, e.bib_number, s.club_id
                FROM roll_entries e
                JOIN roll_skaters s ON e.skater_id = s.id
                WHERE e.event_id = ?
            ");
            $stmtAllTeamEntries->execute([$eventId]);
            $allEntryRows = $stmtAllTeamEntries->fetchAll(\PDO::FETCH_ASSOC);
        }

        foreach ($allEntryRows as $ae) {
            $cid = (int)$ae['race_class_id'];
            $tKey = self::buildTeamKey($ae['team_name'] ?? '', $ae['club_id'] ?? 0, $ae['bib_number'] ?? '', $ae['skater_id'] ?? 0, $ae['team_group_id'] ?? null);
            if (!empty($ae['club_id'])) {
                $teamClubsByClass[$cid][$tKey][(int)$ae['club_id']] = true;
            }
        }

        $startingParticipantsByClass = [];
        foreach ($classes as $cls) {
            $cid = (int)$cls['id'];
            if (!empty($pelotonByClassRound[$cid])) {
                $roundNames = array_keys($pelotonByClassRound[$cid]);
                usort($roundNames, function ($a, $b) {
                    $oa = self::$ROUND_ORDER[$a] ?? 5;
                    $ob = self::$ROUND_ORDER[$b] ?? 5;
                    return $oa <=> $ob;
                });
                $earliestRound = reset($roundNames);
                $startingParticipantsByClass[$cid] = $pelotonByClassRound[$cid][$earliestRound];
            } else {
                $startingParticipantsByClass[$cid] = $paidByClass[$cid] ?? [];
            }
        }

        try {
            $stmtRes = $db->prepare("
                SELECT r.race_class_id, r.round, r.heat_name, r.skater_id, r.time, r.rank, r.point, r.status,
                       e.team_name, e.team_group_id, e.bib_number,
                       COALESCE(NULLIF(s.club_id, 0), e.club_id) as club_id,
                       s.skater_name, s.gender as skater_gender, s.birth_date,
                       s.asal_sekolah, s.kota_kabupaten, s.provinsi,
                       c.club_name, c.city_province, c.province as club_province
                FROM roll_event_results r
                JOIN roll_skaters s ON r.skater_id = s.id
                LEFT JOIN roll_entries e ON r.skater_id = e.skater_id AND r.race_class_id = e.race_class_id AND r.event_id = e.event_id
                LEFT JOIN roll_clubs c ON COALESCE(NULLIF(s.club_id, 0), e.club_id) = c.id
                WHERE r.event_id = ?
            ");
            $stmtRes->execute([$eventId]);
            $resRows = $stmtRes->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $ex) {
            $stmtRes = $db->prepare("
                SELECT r.race_class_id, r.round, r.heat_name, r.skater_id, r.time, r.rank, r.point, r.status,
                       e.team_name, '' as team_group_id, e.bib_number,
                       s.club_id, s.skater_name, s.gender as skater_gender, s.birth_date,
                       s.asal_sekolah, s.kota_kabupaten, s.provinsi,
                       c.club_name, c.city_province, '' as club_province
                FROM roll_event_results r
                JOIN roll_skaters s ON r.skater_id = s.id
                LEFT JOIN roll_clubs c ON s.club_id = c.id
                LEFT JOIN roll_entries e ON r.skater_id = e.skater_id AND r.race_class_id = e.race_class_id AND r.event_id = e.event_id
                WHERE r.event_id = ?
            ");
            $stmtRes->execute([$eventId]);
            $resRows = $stmtRes->fetchAll(\PDO::FETCH_ASSOC);
        }

        $resultsByClass = [];
        foreach ($resRows as $rr) {
            $cid = (int)$rr['race_class_id'];
            $rnd = $rr['round'] ?: 'Final';
            $resultsByClass[$cid][$rnd][] = $rr;
            $tKey = self::buildTeamKey($rr['team_name'] ?? '', $rr['club_id'] ?? 0, $rr['bib_number'] ?? '', $rr['skater_id'] ?? 0, $rr['team_group_id'] ?? null);
            if (!empty($rr['club_id'])) {
                $teamClubsByClass[$cid][$tKey][(int)$rr['club_id']] = true;
            }
        }

        return [$classes, $startingParticipantsByClass, $resultsByClass, $teamClubsByClass];
    }

    /**
     * Urutkan contender per kelas untuk penetapan medali (Emas/Perak/Perunggu) secara konsisten.
     */
    private static function sortContendersForMedal(array $contenders, string $distName): array {
        $contenders = self::enrichReadjustedRankKeys($contenders);
        $dn = strtolower($distName);
        $isElim = strpos($dn, 'eliminasi') !== false;
        $isDtt  = strpos($dn, 'dtt') !== false;

        usort($contenders, function ($a, $b) use ($isElim, $isDtt) {
            if ($isElim) {
                $ar = (!empty($a['rank']) && (int)$a['rank'] > 0) ? (int)$a['rank'] : PHP_INT_MAX;
                $br = (!empty($b['rank']) && (int)$b['rank'] > 0) ? (int)$b['rank'] : PHP_INT_MAX;
                if ($ar !== $br) return $ar <=> $br;
                return self::parseHeatNum($a['heat_name'] ?? '') <=> self::parseHeatNum($b['heat_name'] ?? '');
            }
            if ($isDtt) {
                $at = $a['_eff_time_sort'] ?? self::parseTimeSortable($a['time'] ?? '');
                $bt = $b['_eff_time_sort'] ?? self::parseTimeSortable($b['time'] ?? '');
                if ($at !== $bt) return $at <=> $bt;
                $ar = (!empty($a['rank']) && (int)$a['rank'] > 0) ? (int)$a['rank'] : PHP_INT_MAX;
                $br = (!empty($b['rank']) && (int)$b['rank'] > 0) ? (int)$b['rank'] : PHP_INT_MAX;
                if ($ar !== $br) return $ar <=> $br;
                return self::parseHeatNum($a['heat_name'] ?? '') <=> self::parseHeatNum($b['heat_name'] ?? '');
            }
            $ap = (int)($a['point'] ?? 0);
            $bp = (int)($b['point'] ?? 0);
            if ($ap !== $bp) return $bp <=> $ap;

            $ar = (!empty($a['rank']) && (int)$a['rank'] > 0) ? (int)$a['rank'] : PHP_INT_MAX;
            $br = (!empty($b['rank']) && (int)$b['rank'] > 0) ? (int)$b['rank'] : PHP_INT_MAX;
            if ($ar !== $br) return $ar <=> $br;

            $at = $a['_eff_time_sort'] ?? self::parseTimeSortable($a['time'] ?? '');
            $bt = $b['_eff_time_sort'] ?? self::parseTimeSortable($b['time'] ?? '');
            if ($at !== $bt) return $at <=> $bt;

            return self::parseHeatNum($a['heat_name'] ?? '') <=> self::parseHeatNum($b['heat_name'] ?? '');
        });

        return $contenders;
    }

    private static function normalizeSkaterGenderLabel(?string $rawGender): string {
        $g = strtoupper(trim((string)$rawGender));
        if (in_array($g, ['M', 'L', 'PUTRA', 'MALE', 'PA'], true)) {
            return 'Putra';
        }
        return 'Putri';
    }

    /**
     * Hitung klasemen Pesepatu Roda Terbaik (Best Skater / MVP) beserta audit detail status tiap nomor lomba.
     */
    public static function calculateBestSkatersFromData(
        array $classes,
        array $startingParticipantsByClass,
        array $resultsByClass,
        array $teamClubsByClass,
        array $options = []
    ): array {
        $categoryFilter  = trim((string)($options['category'] ?? ''));
        $groupFilter     = trim((string)($options['group'] ?? ''));
        $genderFilter    = trim((string)($options['gender'] ?? ''));
        $includeIndividu = array_key_exists('include_individu', $options) ? !empty($options['include_individu']) : true;
        $includeTeam     = !empty($options['include_team']);
        $rules           = self::normalizeThbRules($options['thbRules'] ?? []);
        $isContingentMode = ($rules['count_mode'] === 'contingent');
        $unitLabel       = $isContingentMode ? 'kontingen' : 'peserta';
        $groupBy         = $options['groupBy'] ?? 'club';

        $skaterTallies = [];
        $groupMeta = [];
        $classBreakdown = [];
        $summaryCounts = [
            'total_classes'   => 0,
            'full_counted'    => 0,
            'partial_counted' => 0,
            'failed_rule'     => 0,
            'filtered_out'    => 0,
            'no_result'       => 0,
        ];

        foreach ($classes as $cls) {
            $catRaw = trim((string)($cls['class_name'] ?? ''));
            $kuRaw  = trim((string)($cls['group_name'] ?? ''));
            $clsGenderRaw = trim((string)($cls['gender'] ?? ''));

            if ($categoryFilter !== '' && strcasecmp($catRaw, $categoryFilter) !== 0) {
                continue;
            }
            if ($groupFilter !== '' && strcasecmp($kuRaw, $groupFilter) !== 0) {
                continue;
            }
            if ($genderFilter !== '' && $clsGenderRaw !== '' && stripos($clsGenderRaw, $genderFilter) === false && strcasecmp($clsGenderRaw, 'CAMPURAN') !== 0) {
                continue;
            }

            $classId  = (int)($cls['id'] ?? 0);
            $distName = (string)($cls['distance_name'] ?? '');
            $isTeam   = RollTeamHelper::classifyDistance($distName) !== null;
            $classLabel = trim(
                (!empty($cls['race_number']) ? 'R' . $cls['race_number'] . ' • ' : '') .
                ($catRaw !== '' ? $catRaw . ' • ' : '') .
                ($kuRaw !== '' ? $kuRaw . ' • ' : '') .
                ($clsGenderRaw !== '' ? $clsGenderRaw . ' • ' : '') .
                $distName
            );

            $startRows = $startingParticipantsByClass[$classId] ?? [];
            $uniqueParticipants = [];
            $uniqueContingents = [];
            foreach ($startRows as $sr) {
                $pKey = $isTeam
                    ? self::buildTeamKey($sr['team_name'] ?? '', $sr['club_id'] ?? 0, $sr['bib_number'] ?? '', $sr['skater_id'] ?? 0, $sr['team_group_id'] ?? null)
                    : ('skater:' . (int)($sr['skater_id'] ?? 0));
                $uniqueParticipants[$pKey] = true;
                $cEntity = self::resolveEntity($sr, $groupBy);
                $uniqueContingents[$cEntity['key']] = true;
            }
            $participantCount = count($uniqueParticipants);
            $contingentCount  = count($uniqueContingents);
            $effectiveCount   = $isContingentMode ? $contingentCount : $participantCount;
            $allowedRanks     = self::allowedRanksForCount($effectiveCount, $rules);

            $summaryCounts['total_classes']++;

            $roundsMap = $resultsByClass[$classId] ?? [];
            $targetRound = '';
            $validRows = [];
            if (!empty($roundsMap)) {
                if (isset($roundsMap['Final'])) {
                    $targetRound = 'Final';
                } else {
                    $roundNames = array_keys($roundsMap);
                    usort($roundNames, fn($a, $b) => (self::$ROUND_ORDER[$a] ?? 5) <=> (self::$ROUND_ORDER[$b] ?? 5));
                    $targetRound = (string)end($roundNames);
                }
                $rawRows = $roundsMap[$targetRound] ?? [];
                $validRows = array_values(array_filter($rawRows, fn($r) => self::isOkStatus($r['status'] ?? 'OK')));
            }

            $baseAudit = [
                'race_class_id'      => $classId,
                'race_number'        => (string)($cls['race_number'] ?? ''),
                'label'              => $classLabel,
                'distance_name'      => $distName,
                'category_name'      => $catRaw,
                'group_name'         => $kuRaw,
                'gender'             => $clsGenderRaw,
                'is_team'            => $isTeam,
                'participants_count' => $participantCount,
                'contingents_count'  => $contingentCount,
                'effective_count'    => $effectiveCount,
                'unit_label'         => $unitLabel,
                'target_round'       => $targetRound,
                'allowed_ranks'      => $allowedRanks,
                'counted_ranks'      => [],
                'mix_skipped'        => [],
                'status_code'        => 'counted_full',
                'status_label'       => '',
                'reason'             => '',
            ];

            // 1. Cek Filter Checkbox Individu / Tim
            if (($isTeam && !$includeTeam) || (!$isTeam && !$includeIndividu)) {
                $baseAudit['status_code']  = 'filtered_out';
                $baseAudit['status_label'] = 'Dikecualikan Filter';
                $baseAudit['reason']       = $isTeam
                    ? 'Checkbox "Nomor Tim (Relay / Pair)" tidak dicentang.'
                    : 'Checkbox "Nomor Individu" tidak dicentang.';
                $summaryCounts['filtered_out']++;
                $classBreakdown[] = $baseAudit;
                continue;
            }

            // 2. Cek apakah ada hasil sah
            if (empty($validRows)) {
                $baseAudit['status_code']  = 'no_result';
                $baseAudit['status_label'] = 'Belum Ada Hasil';
                $baseAudit['reason']       = 'Belum ada catatan hasil finish sah pada nomor ini.';
                $summaryCounts['no_result']++;
                $classBreakdown[] = $baseAudit;
                continue;
            }

            // 3. Cek batas minimal THB (jika tidak ada rank pun yang diizinkan, gagal aturan)
            if (empty($allowedRanks)) {
                $baseAudit['status_code']  = 'failed_rule';
                $baseAudit['status_label'] = 'Gagal Aturan THB';
                $baseAudit['reason']       = ($effectiveCount === 0)
                    ? "Belum ada data peserta/startlist sah untuk dicek batas minimal."
                    : "Hanya {$effectiveCount} {$unitLabel} (minimal Emas butuh {$rules['min_gold']} {$unitLabel}).";
                $summaryCounts['failed_rule']++;
                $classBreakdown[] = $baseAudit;
                continue;
            }

            // Bangun contenders & simpan anggota regu bila nomor Tim
            $teamMembersByContender = [];
            if ($isTeam) {
                $teamContenders = [];
                foreach ($validRows as $r) {
                    $tKey = self::buildTeamKey($r['team_name'] ?? '', $r['club_id'] ?? 0, $r['bib_number'] ?? '', $r['skater_id'] ?? 0, $r['team_group_id'] ?? null);
                    $cKey = ($r['heat_name'] ?? '') . '|' . $tKey;
                    if (!isset($teamContenders[$cKey])) {
                        $r['_team_key'] = $tKey;
                        $r['_contender_key'] = $cKey;
                        $teamContenders[$cKey] = $r;
                    }
                    $sid = (int)($r['skater_id'] ?? 0);
                    if ($sid > 0) {
                        $teamMembersByContender[$cKey][$sid] = $r;
                    }
                }
                $contenders = array_values($teamContenders);
            } else {
                $contenders = $validRows;
            }

            $contenders = self::sortContendersForMedal($contenders, $distName);

            foreach ($contenders as $idx => $winner) {
                $globalRank = $idx + 1;
                if ($globalRank > 3) break;

                $isRankAllowed = in_array($globalRank, $allowedRanks, true);
                $isMixExcluded = false;
                $skipReason = '';

                if (!$isRankAllowed) {
                    $needMin = $globalRank === 2 ? $rules['min_silver'] : ($globalRank === 3 ? $rules['min_bronze'] : $rules['min_gold']);
                    $medalWord = $globalRank === 1 ? 'Emas' : ($globalRank === 2 ? 'Perak' : 'Perunggu');
                    $skipReason = "THB {$medalWord}: {$effectiveCount} {$unitLabel} < min {$needMin}";
                } elseif ($isTeam && !empty($rules['exclude_mix_club'])) {
                    $tKey = $winner['_team_key'] ?? self::buildTeamKey($winner['team_name'] ?? '', $winner['club_id'] ?? 0, $winner['bib_number'] ?? '', $winner['skater_id'] ?? 0, $winner['team_group_id'] ?? null);
                    $teamClubIds = $teamClubsByClass[$classId][$tKey] ?? [];
                    if (count($teamClubIds) > 1) {
                        $isMixExcluded = true;
                        $skipReason = 'Tim Mix Club (' . count($teamClubIds) . ' klub) dikecualikan THB';
                        $baseAudit['mix_skipped'][] = trim((string)($winner['team_name'] ?? '')) ?: $tKey;
                    }
                }

                $awardRows = $isTeam
                    ? array_values($teamMembersByContender[$winner['_contender_key'] ?? ''] ?? [$winner])
                    : [$winner];

                if ($isRankAllowed && !$isMixExcluded) {
                    $baseAudit['counted_ranks'][] = $globalRank;
                }

                foreach ($awardRows as $memRow) {
                    $sid = (int)($memRow['skater_id'] ?? 0);
                    if ($sid <= 0) continue;

                    $skGender = self::normalizeSkaterGenderLabel($memRow['skater_gender'] ?? ($clsGenderRaw ?: 'Putri'));
                    if ($genderFilter !== '' && strcasecmp($skGender, $genderFilter) !== 0) {
                        continue;
                    }

                    $gKey = "{$catRaw} - {$kuRaw} - {$skGender}";
                    if (!isset($groupMeta[$gKey])) {
                        $groupMeta[$gKey] = [
                            'category' => $catRaw,
                            'min_year' => (int)($cls['min_year'] ?? 0),
                            'group'    => $kuRaw,
                            'gender'   => $skGender,
                        ];
                    }

                    if (!isset($skaterTallies[$gKey][$sid])) {
                        $skaterTallies[$gKey][$sid] = [
                            'id'            => $sid,
                            'skater_name'   => (string)($memRow['skater_name'] ?? ('Skater #' . $sid)),
                            'gender'        => $skGender,
                            'birth_date'    => $memRow['birth_date'] ?? null,
                            'category_name' => $catRaw,
                            'group_name'    => $kuRaw,
                            'club_name'     => (string)($memRow['club_name'] ?? '-'),
                            'gold'          => 0,
                            'silver'        => 0,
                            'bronze'        => 0,
                            'medals'        => [],
                            'blocked'       => [],
                        ];
                    }

                    $shortDist = trim($distName . ($isTeam ? ' [Tim]' : ''));
                    if ($isRankAllowed && !$isMixExcluded) {
                        if ($globalRank === 1) $skaterTallies[$gKey][$sid]['gold']++;
                        elseif ($globalRank === 2) $skaterTallies[$gKey][$sid]['silver']++;
                        elseif ($globalRank === 3) $skaterTallies[$gKey][$sid]['bronze']++;
                        $skaterTallies[$gKey][$sid]['medals'][] = [
                            'rank'          => $globalRank,
                            'distance_name' => $shortDist,
                            'is_team'       => $isTeam,
                            'race_class_id' => $classId,
                        ];
                    } else {
                        $skaterTallies[$gKey][$sid]['blocked'][] = [
                            'rank'          => $globalRank,
                            'distance_name' => $shortDist,
                            'reason'        => $skipReason,
                        ];
                    }
                }
            }

            if (empty($baseAudit['counted_ranks'])) {
                $baseAudit['status_code']  = 'failed_rule';
                $baseAudit['status_label'] = 'Gagal Aturan THB';
                $baseAudit['reason']       = !empty($baseAudit['mix_skipped'])
                    ? 'Pemenang berstatus Tim Mix Club (dikecualikan THB).'
                    : self::formatEligibilityNote($allowedRanks, $effectiveCount, $unitLabel, $rules);
                $summaryCounts['failed_rule']++;
            } elseif (count($baseAudit['counted_ranks']) < min(3, count($contenders))) {
                $baseAudit['status_code']  = 'partial_counted';
                $baseAudit['status_label'] = 'Dihitung Sebagian';
                $baseAudit['reason']       = self::formatEligibilityNote($allowedRanks, $effectiveCount, $unitLabel, $rules);
                if (!empty($baseAudit['mix_skipped'])) {
                    $baseAudit['reason'] .= ' • Mix dikecualikan: ' . implode(', ', $baseAudit['mix_skipped']);
                }
                $summaryCounts['partial_counted']++;
            } else {
                $baseAudit['status_code']  = 'counted_full';
                $baseAudit['status_label'] = 'Dihitung Penuh';
                $baseAudit['reason']       = !empty($rules['min_rule_enabled'])
                    ? "Semua podium 1–3 sah ({$effectiveCount} {$unitLabel})."
                    : "Semua podium 1–3 dihitung (Batas minimal OFF).";
                $summaryCounts['full_counted']++;
            }

            $classBreakdown[] = $baseAudit;
        }

        // Urutkan kelompok sesuai urutan baku (category ASC -> min_year DESC -> group_name ASC -> Putra dulu)
        $orderedGroupKeys = array_keys($skaterTallies);
        usort($orderedGroupKeys, static function (string $ka, string $kb) use ($groupMeta): int {
            $ma = $groupMeta[$ka];
            $mb = $groupMeta[$kb];
            $cCmp = strcasecmp($ma['category'], $mb['category']);
            if ($cCmp !== 0) return $cCmp;
            if ($ma['min_year'] !== $mb['min_year']) return $mb['min_year'] <=> $ma['min_year'];
            $gCmp = strcasecmp($ma['group'], $mb['group']);
            if ($gCmp !== 0) return $gCmp;
            return ($ma['gender'] === $mb['gender']) ? 0 : ($ma['gender'] === 'Putra' ? -1 : 1);
        });

        $groupedMVP = [];
        foreach ($orderedGroupKeys as $gKey) {
            $rows = array_values(array_filter(
                $skaterTallies[$gKey],
                static fn(array $r): bool => ($r['gold'] + $r['silver'] + $r['bronze']) > 0
            ));
            if (empty($rows)) {
                continue;
            }
            usort($rows, static function (array $a, array $b): int {
                if ($a['gold'] !== $b['gold']) return $b['gold'] <=> $a['gold'];
                if ($a['silver'] !== $b['silver']) return $b['silver'] <=> $a['silver'];
                if ($a['bronze'] !== $b['bronze']) return $b['bronze'] <=> $a['bronze'];
                $bdCmp = strcmp((string)($b['birth_date'] ?? ''), (string)($a['birth_date'] ?? ''));
                if ($bdCmp !== 0) return $bdCmp;
                return strcasecmp($a['skater_name'], $b['skater_name']);
            });
            $groupedMVP[$gKey] = $rows;
        }

        return [
            'grouped_mvp'     => $groupedMVP,
            'class_breakdown' => $classBreakdown,
            'summary'         => $summaryCounts,
            'thb_rules'       => $rules,
            'filters'         => [
                'include_individu' => $includeIndividu,
                'include_team'     => $includeTeam,
            ],
        ];
    }

    /**
     * Ambil data event dari DB dan hitung klasemen Best Skater + status seluruh nomor lomba.
     */
    public static function calculateBestSkaters($db, int $eventId, array $options = []): array {
        $thbRules = $options['thbRules'] ?? self::getThbRules($db, $eventId);
        $options['thbRules'] = $thbRules;

        list($classes, $startingParticipantsByClass, $resultsByClass, $teamClubsByClass) =
            self::loadStandingsDataset($db, $eventId, !empty($options['publishedOnly']));

        return self::calculateBestSkatersFromData(
            $classes,
            $startingParticipantsByClass,
            $resultsByClass,
            $teamClubsByClass,
            $options
        );
    }

    private static function xmlCell(mixed $value, bool $isNum = false, string $styleOverride = ''): string {
        $esc = htmlspecialchars((string)$value, ENT_XML1, 'UTF-8');
        $type = ($isNum && is_numeric($value)) ? 'Number' : 'String';
        $style = $styleOverride !== '' ? $styleOverride : ($type === 'Number' ? 'sNum' : 'sCell');
        return '    <Cell ss:StyleID="' . $style . '"><Data ss:Type="' . $type . '">' . $esc . '</Data></Cell>' . "\n";
    }

    /**
     * Render workbook SpreadsheetML (.xls) dengan gaya baku dari daftar worksheet.
     *
     * @param array<int, array{name: string, widths: int[], blocks: array}> $sheets
     */
    private static function buildExcelWorkbookXml(array $sheets): string {
        $esc = static fn($v): string => htmlspecialchars((string)$v, ENT_XML1, 'UTF-8');
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<?mso-application progid="Excel.Sheet"?>' . "\n"
            . '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"' . "\n"
            . ' xmlns:o="urn:schemas-microsoft-com:office:office"' . "\n"
            . ' xmlns:x="urn:schemas-microsoft-com:office:excel"' . "\n"
            . ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">' . "\n"
            . ' <Styles>' . "\n"
            . '  <Style ss:ID="Default" ss:Name="Normal"><Alignment ss:Vertical="Center"/><Font ss:FontName="Calibri" ss:Size="10"/></Style>' . "\n"
            . '  <Style ss:ID="sTitle"><Font ss:FontName="Calibri" ss:Size="13" ss:Bold="1"/><Alignment ss:Vertical="Center"/></Style>' . "\n"
            . '  <Style ss:ID="sSection"><Font ss:FontName="Calibri" ss:Size="11" ss:Bold="1" ss:Color="#0F172A"/><Interior ss:Color="#F1F5F9" ss:Pattern="Solid"/><Alignment ss:Vertical="Center"/></Style>' . "\n"
            . '  <Style ss:ID="sSub"><Font ss:FontName="Calibri" ss:Size="9" ss:Italic="1" ss:Color="#475569"/><Alignment ss:Vertical="Center"/></Style>' . "\n"
            . '  <Style ss:ID="sHeader"><Font ss:FontName="Calibri" ss:Size="10" ss:Color="#FFFFFF" ss:Bold="1"/><Interior ss:Color="#0F172A" ss:Pattern="Solid"/><Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#334155"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#334155"/></Borders></Style>' . "\n"
            . '  <Style ss:ID="sCell"><Alignment ss:Vertical="Center" ss:WrapText="1"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/></Borders></Style>' . "\n"
            . '  <Style ss:ID="sNum"><Alignment ss:Horizontal="Center" ss:Vertical="Center"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/></Borders></Style>' . "\n"
            . '  <Style ss:ID="sTotal"><Font ss:FontName="Calibri" ss:Size="10" ss:Bold="1"/><Interior ss:Color="#E2E8F0" ss:Pattern="Solid"/><Alignment ss:Horizontal="Center" ss:Vertical="Center"/><Borders><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="2" ss:Color="#0F172A"/><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="2" ss:Color="#0F172A"/></Borders></Style>' . "\n"
            . ' </Styles>' . "\n";

        foreach ($sheets as $sheet) {
            $xml .= ' <Worksheet ss:Name="' . $esc($sheet['name']) . '">' . "\n"
                . '  <Table>' . "\n";
            foreach ($sheet['widths'] ?? [] as $w) {
                $xml .= '   <Column ss:Width="' . (int)$w . '"/>' . "\n";
            }
            foreach ($sheet['blocks'] ?? [] as $rowXml) {
                $xml .= $rowXml;
            }
            $xml .= '  </Table>' . "\n"
                . ' </Worksheet>' . "\n";
        }

        return $xml . '</Workbook>' . "\n";
    }

    private static function formatThbSummaryText(array $rules): string {
        $mixText = !empty($rules['exclude_mix_club']) ? 'Mix Club Eksklusif' : 'Mix Club Dihitung';
        if (empty($rules['min_rule_enabled'])) {
            return 'Batas Minimal THB: OFF | ' . $mixText;
        }
        return 'Min Emas ' . (int)($rules['min_gold'] ?? 3)
            . ' / Perak ' . (int)($rules['min_silver'] ?? 4)
            . ' / Perunggu ' . (int)($rules['min_bronze'] ?? 5)
            . ' (' . (($rules['count_mode'] ?? 'participant') === 'contingent' ? 'Per Kontingen' : 'Per Peserta') . ') | '
            . $mixText;
    }

    /**
     * Render SpreadsheetML (.xls) untuk Klasemen Best Skater / MVP dan Audit Status Nomor Lomba.
     */
    public static function renderBestSkaterExcelXml(array $bestCalc, array $eventInfo = []): string {
        $esc = static fn($v): string => htmlspecialchars((string)$v, ENT_XML1, 'UTF-8');
        $eventName = trim((string)($eventInfo['event_name'] ?? 'Event'));
        $filters = $bestCalc['filters'] ?? [];
        $scopeParts = [];
        if (!empty($filters['include_individu'])) $scopeParts[] = 'Individu';
        if (!empty($filters['include_team'])) $scopeParts[] = 'Tim (Relay/Pair/TTT)';
        $scopeText = !empty($scopeParts) ? implode(' + ', $scopeParts) : 'Tidak ada cakupan';
        $thbText = self::formatThbSummaryText($bestCalc['thb_rules'] ?? []);

        $mvpRowsXml = [
            '   <Row ss:Height="24"><Cell ss:MergeAcross="10" ss:StyleID="sTitle"><Data ss:Type="String">PESEPATU RODA TERBAIK (MVP) - ' . $esc($eventName) . '</Data></Cell></Row>' . "\n",
            '   <Row ss:Height="18"><Cell ss:MergeAcross="10" ss:StyleID="sSub"><Data ss:Type="String">Cakupan: ' . $esc($scopeText) . ' | ' . $esc($thbText) . '</Data></Cell></Row>' . "\n",
        ];
        $hdr = '   <Row ss:Height="24">' . "\n";
        foreach (['Kelompok', 'Rank', 'Nama Skater', 'Tgl Lahir', 'Klub / Tim', 'Emas', 'Perak', 'Perunggu', 'Total', 'Rincian Nomor Medali Terhitung', 'Nomor Gugur Aturan'] as $h) {
            $hdr .= self::xmlCell($h, false, 'sHeader');
        }
        $mvpRowsXml[] = $hdr . '   </Row>' . "\n";

        foreach (($bestCalc['grouped_mvp'] ?? []) as $groupName => $skaters) {
            $rank = 1;
            foreach ($skaters as $row) {
                $total = (int)($row['gold'] ?? 0) + (int)($row['silver'] ?? 0) + (int)($row['bronze'] ?? 0);
                $birth = !empty($row['birth_date']) ? date('Y-m-d', strtotime((string)$row['birth_date'])) : '';
                $medalsTxt = implode(', ', array_map(static function (array $m): string {
                    $lbl = $m['rank'] === 1 ? 'Emas' : ($m['rank'] === 2 ? 'Perak' : 'Perunggu');
                    return $lbl . ': ' . ($m['distance_name'] ?? '');
                }, $row['medals'] ?? []));
                $blockedTxt = implode(', ', array_map(static function (array $b): string {
                    return ($b['distance_name'] ?? '') . ' (' . ($b['reason'] ?? '') . ')';
                }, $row['blocked'] ?? []));

                $mvpRowsXml[] = '   <Row ss:Height="20">' . "\n"
                    . self::xmlCell($groupName)
                    . self::xmlCell($rank++, true)
                    . self::xmlCell($row['skater_name'] ?? '')
                    . self::xmlCell($birth)
                    . self::xmlCell($row['club_name'] ?? '-')
                    . self::xmlCell((int)($row['gold'] ?? 0), true)
                    . self::xmlCell((int)($row['silver'] ?? 0), true)
                    . self::xmlCell((int)($row['bronze'] ?? 0), true)
                    . self::xmlCell($total, true)
                    . self::xmlCell($medalsTxt)
                    . self::xmlCell($blockedTxt)
                    . '   </Row>' . "\n";
            }
        }

        $statusRowsXml = [
            '   <Row ss:Height="24"><Cell ss:MergeAcross="5" ss:StyleID="sTitle"><Data ss:Type="String">STATUS PERHITUNGAN NOMOR LOMBA - ' . $esc($eventName) . '</Data></Cell></Row>' . "\n",
        ];
        $hdrSt = '   <Row ss:Height="24">' . "\n";
        foreach (['Nomor Lomba', 'Jenis', 'Peserta', 'Kontingen', 'Status', 'Keterangan Aturan'] as $h) {
            $hdrSt .= self::xmlCell($h, false, 'sHeader');
        }
        $statusRowsXml[] = $hdrSt . '   </Row>' . "\n";

        foreach (($bestCalc['class_breakdown'] ?? []) as $cb) {
            $statusRowsXml[] = '   <Row ss:Height="20">' . "\n"
                . self::xmlCell($cb['label'] ?? '')
                . self::xmlCell(!empty($cb['is_team']) ? 'Tim' : 'Individu')
                . self::xmlCell((int)($cb['participants_count'] ?? 0), true)
                . self::xmlCell((int)($cb['contingents_count'] ?? 0), true)
                . self::xmlCell($cb['status_label'] ?? '')
                . self::xmlCell($cb['reason'] ?? '')
                . '   </Row>' . "\n";
        }

        return self::buildExcelWorkbookXml([
            ['name' => 'Klasemen MVP', 'widths' => [150, 45, 175, 85, 165, 50, 50, 60, 50, 230, 210], 'blocks' => $mvpRowsXml],
            ['name' => 'Status Nomor Lomba', 'widths' => [240, 70, 65, 75, 115, 290], 'blocks' => $statusRowsXml],
        ]);
    }

    /**
     * Render SpreadsheetML (.xls) untuk Rekapitulasi Medali Juara Umum (Speed & Standart) beserta Audit THB & Mix Club.
     */
    public static function renderMedalTallyExcelXml(array $calc, array $eventInfo = [], string $labelTitle = 'NAMA KLUB / TIM'): string {
        $esc = static fn($v): string => htmlspecialchars((string)$v, ENT_XML1, 'UTF-8');
        $eventName = trim((string)($eventInfo['event_name'] ?? 'Event'));
        $thbText = self::formatThbSummaryText($calc['thb_rules'] ?? []);
        $standings = $calc['standings'] ?? [];
        $blockedOnly = $calc['blocked_only'] ?? [];

        $tallyRows = [
            '   <Row ss:Height="24"><Cell ss:MergeAcross="9" ss:StyleID="sTitle"><Data ss:Type="String">KLASEMEN JUARA UMUM MEDALI - ' . $esc($eventName) . '</Data></Cell></Row>' . "\n",
            '   <Row ss:Height="18"><Cell ss:MergeAcross="9" ss:StyleID="sSub"><Data ss:Type="String">Pengelompokan: ' . $esc($labelTitle) . ' | ' . $esc($thbText) . '</Data></Cell></Row>' . "\n",
        ];

        foreach (['Speed' => 'KATEGORI SPEED', 'Standart' => 'KATEGORI STANDARD'] as $catKey => $catTitle) {
            $tallyRows[] = '   <Row ss:Height="12"></Row>' . "\n";
            $tallyRows[] = '   <Row ss:Height="22"><Cell ss:MergeAcross="9" ss:StyleID="sSection"><Data ss:Type="String">' . $esc($catTitle) . '</Data></Cell></Row>' . "\n";
            $hdr = '   <Row ss:Height="24">' . "\n";
            foreach (['RANK', $labelTitle, 'EMAS', 'PERAK', 'PERUNGGU', 'TOTAL', 'RINCIAN NOMOR EMAS', 'RINCIAN NOMOR PERAK', 'RINCIAN NOMOR PERUNGGU', 'NOMOR GUGUR ATURAN (0 POIN)'] as $h) {
                $hdr .= self::xmlCell($h, false, 'sHeader');
            }
            $tallyRows[] = $hdr . '   </Row>' . "\n";

            $catRows = $standings[$catKey] ?? [];
            $totG = 0; $totS = 0; $totB = 0; $totAll = 0;
            if (empty($catRows)) {
                $tallyRows[] = '   <Row ss:Height="20"><Cell ss:MergeAcross="9" ss:StyleID="sCell"><Data ss:Type="String">Belum ada perolehan medali untuk kategori ini.</Data></Cell></Row>' . "\n";
            } else {
                foreach ($catRows as $r) {
                    $g = (int)($r['gold'] ?? 0);
                    $s = (int)($r['silver'] ?? 0);
                    $b = (int)($r['bronze'] ?? 0);
                    $t = $g + $s + $b;
                    $totG += $g; $totS += $s; $totB += $b; $totAll += $t;
                    $tallyRows[] = '   <Row ss:Height="22">' . "\n"
                        . self::xmlCell((int)($r['rank'] ?? 0), true)
                        . self::xmlCell($r['club_name'] ?? ($r['entity_name'] ?? '-'))
                        . self::xmlCell($g, true)
                        . self::xmlCell($s, true)
                        . self::xmlCell($b, true)
                        . self::xmlCell($t, true)
                        . self::xmlCell(implode(', ', $r['gold_events'] ?? []))
                        . self::xmlCell(implode(', ', $r['silver_events'] ?? []))
                        . self::xmlCell(implode(', ', $r['bronze_events'] ?? []))
                        . self::xmlCell(implode(', ', $r['blocked_events'] ?? []))
                        . '   </Row>' . "\n";
                }
                $tallyRows[] = '   <Row ss:Height="22">' . "\n"
                    . self::xmlCell('', false, 'sTotal')
                    . self::xmlCell('TOTAL KESELURUHAN', false, 'sTotal')
                    . self::xmlCell($totG, true, 'sTotal')
                    . self::xmlCell($totS, true, 'sTotal')
                    . self::xmlCell($totB, true, 'sTotal')
                    . self::xmlCell($totAll, true, 'sTotal')
                    . self::xmlCell('', false, 'sTotal')
                    . self::xmlCell('', false, 'sTotal')
                    . self::xmlCell('', false, 'sTotal')
                    . self::xmlCell('', false, 'sTotal')
                    . '   </Row>' . "\n";
            }

            if (!empty($blockedOnly[$catKey])) {
                $tallyRows[] = '   <Row ss:Height="20"><Cell ss:MergeAcross="9" ss:StyleID="sSub"><Data ss:Type="String">Klub / Tim dengan Podium Gugur Aturan Saja (0 Poin Resmi):</Data></Cell></Row>' . "\n";
                foreach ($blockedOnly[$catKey] as $bo) {
                    $tallyRows[] = '   <Row ss:Height="20">' . "\n"
                        . self::xmlCell('-')
                        . self::xmlCell($bo['club_name'] ?? ($bo['entity_name'] ?? '-'))
                        . self::xmlCell(0, true)
                        . self::xmlCell(0, true)
                        . self::xmlCell(0, true)
                        . self::xmlCell(0, true)
                        . self::xmlCell('')
                        . self::xmlCell('')
                        . self::xmlCell('')
                        . self::xmlCell(implode(', ', $bo['blocked_events'] ?? []))
                        . '   </Row>' . "\n";
                }
            }
        }

        $auditRows = [
            '   <Row ss:Height="24"><Cell ss:MergeAcross="8" ss:StyleID="sTitle"><Data ss:Type="String">AUDIT ATURAN THB &amp; STATUS PER NOMOR LOMBA - ' . $esc($eventName) . '</Data></Cell></Row>' . "\n",
            '   <Row ss:Height="22"><Cell ss:MergeAcross="8" ss:StyleID="sSection"><Data ss:Type="String">STATUS KELAYAKAN &amp; RINCIAN PODIUM PER NOMOR</Data></Cell></Row>' . "\n",
        ];
        $hdrAudit = '   <Row ss:Height="24">' . "\n";
        foreach (['Nomor Lomba', 'Kategori', 'Peserta', 'Kontingen', 'Status', 'Keterangan Aturan', 'Podium 1 (Emas)', 'Podium 2 (Perak)', 'Podium 3 (Perunggu)'] as $h) {
            $hdrAudit .= self::xmlCell($h, false, 'sHeader');
        }
        $auditRows[] = $hdrAudit . '   </Row>' . "\n";
        foreach (($calc['class_review'] ?? []) as $cr) {
            $auditRows[] = '   <Row ss:Height="22">' . "\n"
                . self::xmlCell($cr['label'] ?? '')
                . self::xmlCell($cr['category'] ?? '')
                . self::xmlCell((int)($cr['participants_count'] ?? 0), true)
                . self::xmlCell((int)($cr['contingents_count'] ?? 0), true)
                . self::xmlCell($cr['calc_status'] ?? '-')
                . self::xmlCell($cr['note'] ?? '')
                . self::xmlCell($cr['podium_1'] ?? '-')
                . self::xmlCell($cr['podium_2'] ?? '-')
                . self::xmlCell($cr['podium_3'] ?? '-')
                . '   </Row>' . "\n";
        }

        $mixList = $calc['mix_exclusions'] ?? [];
        if (!empty($mixList)) {
            $auditRows[] = '   <Row ss:Height="12"></Row>' . "\n";
            $auditRows[] = '   <Row ss:Height="22"><Cell ss:MergeAcross="8" ss:StyleID="sSection"><Data ss:Type="String">RELAY MIX CLUB DIKECUALIKAN DARI POIN KLUB</Data></Cell></Row>' . "\n";
            $hdrMix = '   <Row ss:Height="24">' . "\n";
            foreach (['Nomor Lomba', 'Nama Tim', 'Rank Podium', 'Jumlah Klub', 'Status', 'Keterangan', '', '', ''] as $h) {
                $hdrMix .= self::xmlCell($h, false, 'sHeader');
            }
            $auditRows[] = $hdrMix . '   </Row>' . "\n";
            foreach ($mixList as $mx) {
                $auditRows[] = '   <Row ss:Height="20">' . "\n"
                    . self::xmlCell($mx['label'] ?? '')
                    . self::xmlCell($mx['team_name'] ?? '')
                    . self::xmlCell((int)($mx['rank'] ?? 0), true)
                    . self::xmlCell((int)($mx['club_count'] ?? 0), true)
                    . self::xmlCell('Dikecualikan')
                    . self::xmlCell('Gabungan >1 klub tidak dihitung ke Juara Umum Klub')
                    . self::xmlCell('')
                    . self::xmlCell('')
                    . self::xmlCell('')
                    . '   </Row>' . "\n";
            }
        }

        return self::buildExcelWorkbookXml([
            ['name' => 'Juara Umum', 'widths' => [45, 190, 50, 50, 60, 50, 210, 210, 210, 230], 'blocks' => $tallyRows],
            ['name' => 'Audit THB & Mix', 'widths' => [210, 70, 55, 65, 115, 190, 180, 180, 180], 'blocks' => $auditRows],
        ]);
    }

    /**
     * Ambil data event dari database dan hitung klasemen Juara Umum Klub.
     */
    public static function calculateStandings($db, int $eventId, array $options = []): array {
        $groupBy = $options['groupBy'] ?? 'club';
        $publishedOnly = !empty($options['publishedOnly']);
        $thbRules = $options['thbRules'] ?? self::getThbRules($db, $eventId);

        list($classes, $startingParticipantsByClass, $resultsByClass, $teamClubsByClass) =
            self::loadStandingsDataset($db, $eventId, $publishedOnly);

        return self::computeStandingsFromData($classes, $startingParticipantsByClass, $resultsByClass, $teamClubsByClass, $groupBy, $thbRules);
    }

    /**
     * Hitung klasemen aktif sekaligus perbandingan/review seluruh mode THB dalam 1 kali query DB.
     */
    public static function calculateStandingsWithReview($db, int $eventId, array $options = []): array {
        $groupBy = $options['groupBy'] ?? 'club';
        $publishedOnly = !empty($options['publishedOnly']);
        $thbRules = $options['thbRules'] ?? self::getThbRules($db, $eventId);

        list($classes, $startingParticipantsByClass, $resultsByClass, $teamClubsByClass) =
            self::loadStandingsDataset($db, $eventId, $publishedOnly);

        return self::buildModeReviewFromData($classes, $startingParticipantsByClass, $resultsByClass, $teamClubsByClass, $groupBy, $thbRules);
    }
}
