<?php

namespace App\Helpers;

class RollTeamHelper {

    public static function getDefaultQuotas(): array {
        return [
            'pair'  => ['inti' => 2, 'cadangan' => 0],
            'ttt'   => ['inti' => 3, 'cadangan' => 1],
            'relay' => ['inti' => 3, 'cadangan' => 1],
        ];
    }

    /**
     * Tambah kolom kuota tim & peran anggota secara aman di luar transaksi aktif.
     */
    public static function ensureColumns($db): void {
        if (!$db) return;
        $inTx = method_exists($db, 'inTransaction') ? $db->inTransaction() : false;
        if ($inTx) return;

        $ddlStatements = [
            "ALTER TABLE roll_events ADD COLUMN team_pair_inti INT NOT NULL DEFAULT 2",
            "ALTER TABLE roll_events ADD COLUMN team_pair_cadangan INT NOT NULL DEFAULT 0",
            "ALTER TABLE roll_events ADD COLUMN team_ttt_inti INT NOT NULL DEFAULT 3",
            "ALTER TABLE roll_events ADD COLUMN team_ttt_cadangan INT NOT NULL DEFAULT 1",
            "ALTER TABLE roll_events ADD COLUMN team_relay_inti INT NOT NULL DEFAULT 3",
            "ALTER TABLE roll_events ADD COLUMN team_relay_cadangan INT NOT NULL DEFAULT 1",
            "ALTER TABLE roll_events ADD COLUMN allow_team_ku_mix TINYINT(1) NOT NULL DEFAULT 0",
            "ALTER TABLE roll_entries ADD COLUMN team_role VARCHAR(20) NULL DEFAULT NULL",
            "ALTER TABLE roll_entries ADD COLUMN team_group_id VARCHAR(40) NULL DEFAULT NULL",
            "ALTER TABLE roll_clubs ADD COLUMN province VARCHAR(100) NULL DEFAULT NULL",
        ];

        foreach ($ddlStatements as $sql) {
            try {
                $db->exec($sql);
            } catch (\Throwable $e) {}
        }
    }

    public static function extractQuotas(array $eventRow): array {
        $defaults = self::getDefaultQuotas();
        $result = [];
        foreach ($defaults as $type => $def) {
            $intiKey = "team_{$type}_inti";
            $cadKey  = "team_{$type}_cadangan";
            $inti = isset($eventRow[$intiKey]) && $eventRow[$intiKey] !== null ? (int)$eventRow[$intiKey] : $def['inti'];
            $cad  = isset($eventRow[$cadKey]) && $eventRow[$cadKey] !== null ? (int)$eventRow[$cadKey] : $def['cadangan'];
            $result[$type] = [
                'inti'     => max(1, $inti),
                'cadangan' => max(0, $cad),
            ];
        }
        return $result;
    }

    public static function getEventQuotas($db, int $eventId): array {
        $defaults = self::getDefaultQuotas();
        if (!$eventId || !$db) return $defaults;

        self::ensureColumns($db);

        try {
            $stmt = $db->prepare("
                SELECT team_pair_inti, team_pair_cadangan,
                       team_ttt_inti, team_ttt_cadangan,
                       team_relay_inti, team_relay_cadangan
                FROM roll_events WHERE id = ?
            ");
            $stmt->execute([$eventId]);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            if ($row) {
                return self::extractQuotas($row);
            }
        } catch (\Throwable $e) {}

        return $defaults;
    }

    /**
     * Cek apakah event mengizinkan mix kelompok umur khusus untuk nomor tim/beregu.
     */
    public static function isTeamKuMixAllowed($db, int $eventId): bool {
        if (!$eventId || !$db) return false;
        self::ensureColumns($db);
        try {
            $stmt = $db->prepare("SELECT allow_team_ku_mix FROM roll_events WHERE id = ? LIMIT 1");
            $stmt->execute([$eventId]);
            return !empty($stmt->fetchColumn());
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Klasifikasikan nama jarak ke jenis nomor tim: 'pair', 'ttt', 'relay', atau null (individu).
     */
    public static function classifyDistance(string $distanceName): ?string {
        $d = strtolower(trim($distanceName));
        if ($d === '') return null;

        if (strpos($d, 'pair') !== false) {
            return 'pair';
        }
        if (preg_match('/\bttt\b/', $d) || strpos($d, 'team time trial') !== false || strpos($d, 'team sprint') !== false) {
            return 'ttt';
        }
        if (strpos($d, 'relay') !== false || strpos($d, 'team') !== false) {
            return 'relay';
        }
        return null;
    }

    public static function getQuotaForDistance(string $distanceName, array $quotas): array {
        $type = self::classifyDistance($distanceName) ?? 'relay';
        $defaults = self::getDefaultQuotas();
        $cfg = $quotas[$type] ?? $defaults[$type];
        $inti = max(1, (int)($cfg['inti'] ?? 1));
        $cadangan = max(0, (int)($cfg['cadangan'] ?? 0));

        return [
            'type'     => $type,
            'inti'     => $inti,
            'cadangan' => $cadangan,
            'min'      => $inti,
            'max'      => $inti + $cadangan,
        ];
    }

    public static function validateTeamCount(string $distanceName, int $count, array $quotas, string $labelSuffix = ''): ?string {
        $q = self::getQuotaForDistance($distanceName, $quotas);
        $label = trim($distanceName . ($labelSuffix ? ' ' . $labelSuffix : ''));

        if ($count < $q['min'] || $count > $q['max']) {
            if ($q['cadangan'] > 0) {
                return "Validasi Gagal: Kelas {$label} harus terdiri dari {$q['inti']} sampai {$q['max']} atlet ({$q['inti']} Inti + maks {$q['cadangan']} Cadangan). Anda mendaftar {$count} atlet.";
            }
            return "Validasi Gagal: Kelas {$label} harus terdiri dari tepat {$q['inti']} atlet ({$q['inti']} Inti). Anda mendaftar {$count} atlet.";
        }

        return null;
    }

    public static function generateTeamGroupId(): string {
        try {
            return 'tg_' . bin2hex(random_bytes(8));
        } catch (\Throwable $e) {
            return 'tg_' . str_replace('.', '', uniqid('', true));
        }
    }

    /**
     * Kelompokkan entri nomor tim per tim. Prioritaskan team_group_id agar nama tim murni
     * dari popup tetap utuh dan cadangan selalu melekat ke tim intinya. Untuk data lama tanpa
     * team_group_id yang melebihi kuota maksimal, pisahkan berdasarkan waktu submit / peran.
     *
     * @return array<int, array{team_name: string, display_name: string, team_group_id: string, race_class_id: int, members: array}>
     */
    public static function groupEntriesByTeam(array $entries, ?array $quotas = null): array {
        $quotas = $quotas ?? self::getDefaultQuotas();
        $buckets = [];
        foreach ($entries as $ent) {
            $dName = (string)($ent['distance_name'] ?? '');
            if (empty($ent['team_name']) && self::classifyDistance($dName) === null) {
                continue;
            }
            $rcId = (int)($ent['race_class_id'] ?? ($ent['class_id'] ?? 0));
            $tName = trim((string)($ent['team_name'] ?? ''));
            $tgId = trim((string)($ent['team_group_id'] ?? ''));
            $cId = (int)($ent['club_id'] ?? 0);
            $cName = mb_strtolower(trim((string)($ent['club_name'] ?? '')));
            $clubKey = $cId > 0 ? ('c' . $cId) : ($cName !== '' && $cName !== '-' ? ('n' . $cName) : '');
            $bKey = $tgId !== ''
                ? ('tg|' . $tgId)
                : ($tName !== ''
                    ? ($rcId . '|name|' . mb_strtolower($tName))
                    : ($rcId . '|' . $clubKey . '|tanpa tim'));
            $buckets[$bKey][] = $ent;
        }

        $groups = [];
        foreach ($buckets as $bucket) {
            $rawName = trim((string)($bucket[0]['team_name'] ?? ''));
            $baseLabel = $rawName !== '' ? $rawName : 'Tanpa Tim';
            $rcId = (int)($bucket[0]['race_class_id'] ?? ($bucket[0]['class_id'] ?? 0));
            $tgId = trim((string)($bucket[0]['team_group_id'] ?? ''));
            $distName = (string)($bucket[0]['distance_name'] ?? '');
            $q = self::getQuotaForDistance($distName, $quotas);

            if ($tgId !== '' || count($bucket) <= $q['max']) {
                $groups[] = [
                    'team_name'     => $baseLabel,
                    'display_name'  => $baseLabel,
                    'team_group_id' => $tgId,
                    'race_class_id' => $rcId,
                    'members'       => self::sortTeamMembers($bucket),
                ];
                continue;
            }

            // Data lama tanpa team_group_id yang melebihi kuota: cek lebih dulu apakah ada bentrok nama antarklub murni
            $subBuckets = [$bucket];
            if ($tNameFirst = trim((string)($bucket[0]['team_name'] ?? ''))) {
                $byClub = [];
                foreach ($bucket as $m) {
                    $mcId = (int)($m['club_id'] ?? 0);
                    $mcName = mb_strtolower(trim((string)($m['club_name'] ?? '')));
                    $mcKey = $mcId > 0 ? ('c' . $mcId) : ($mcName !== '' && $mcName !== '-' ? ('n' . $mcName) : 'none');
                    $byClub[$mcKey][] = $m;
                }
                if (count($byClub) > 1) {
                    $allClubChunksValid = true;
                    foreach ($byClub as $cbMembers) {
                        if (count($cbMembers) < max(1, $q['inti'])) {
                            $allClubChunksValid = false;
                            break;
                        }
                    }
                    if ($allClubChunksValid) {
                        $subBuckets = array_values($byClub);
                    }
                }
            }

            foreach ($subBuckets as $subBucket) {
                if (count($subBucket) <= $q['max']) {
                    $groups[] = [
                        'team_name'     => $baseLabel,
                        'display_name'  => $baseLabel,
                        'team_group_id' => '',
                        'race_class_id' => $rcId,
                        'members'       => self::sortTeamMembers($subBucket),
                    ];
                    continue;
                }

                // Urutkan berdasar ID insert agar tim asli berdekatan
                usort($subBucket, static function ($a, $b) {
                    $idA = (int)($a['entry_id'] ?? ($a['id'] ?? 0));
                    $idB = (int)($b['entry_id'] ?? ($b['id'] ?? 0));
                    return $idA <=> $idB;
                });

                $chunks = self::splitBySubmitTimestamp($subBucket, $q['inti'], $q['max'])
                    ?? self::splitOversizedBucket($subBucket, $q['inti'], $q['max']);

                foreach ($chunks as $members) {
                    $groups[] = [
                        'team_name'     => $baseLabel,
                        'display_name'  => $baseLabel,
                        'team_group_id' => '',
                        'race_class_id' => $rcId,
                        'members'       => self::sortTeamMembers($members),
                    ];
                }
            }
        }

        return $groups;
    }

    private static function sortTeamMembers(array $members): array {
        usort($members, static function ($a, $b) {
            $rA = (strtolower((string)($a['team_role'] ?? '')) === 'cadangan') ? 1 : 0;
            $rB = (strtolower((string)($b['team_role'] ?? '')) === 'cadangan') ? 1 : 0;
            if ($rA !== $rB) return $rA <=> $rB;
            $idA = (int)($a['entry_id'] ?? ($a['id'] ?? 0));
            $idB = (int)($b['entry_id'] ?? ($b['id'] ?? 0));
            return $idA <=> $idB;
        });
        return $members;
    }

    private static function splitBySubmitTimestamp(array $bucket, int $inti, int $max): ?array {
        $prevTs = null;
        $chunks = [];
        $cur = [];
        $curInti = 0;
        foreach ($bucket as $m) {
            $rawTs = $m['created_at'] ?? null;
            if (empty($rawTs)) {
                return null;
            }
            $ts = is_numeric($rawTs) ? (int)$rawTs : strtotime((string)$rawTs);
            if ($ts === false) {
                return null;
            }
            $role = strtolower(trim((string)($m['team_role'] ?? '')));
            if (!empty($cur)) {
                $timeBreak = ($ts - $prevTs) > 1;
                $roleBreak = ($role === 'inti' && $curInti >= $inti)
                    || ($role !== '' && $role !== 'cadangan' && count($cur) >= $max);
                if ($timeBreak || $roleBreak) {
                    $chunks[] = $cur;
                    $cur = [];
                    $curInti = 0;
                }
            }
            $cur[] = $m;
            if ($role !== 'cadangan') {
                $curInti++;
            }
            $prevTs = $ts;
        }
        if (!empty($cur)) {
            $chunks[] = $cur;
        }
        if (count($chunks) < 2) {
            return null;
        }
        foreach ($chunks as $c) {
            if (count($c) > $max) {
                return null;
            }
        }
        return $chunks;
    }

    private static function splitOversizedBucket(array $bucket, int $inti, int $max): array {
        $hasRoles = false;
        foreach ($bucket as $m) {
            if (!empty($m['team_role'])) {
                $hasRoles = true;
                break;
            }
        }

        if ($hasRoles) {
            $chunks = [];
            $cur = [];
            $curInti = 0;
            foreach ($bucket as $idx => $m) {
                $role = strtolower(trim((string)($m['team_role'] ?? '')));
                if (!empty($cur)) {
                    $isExplicitCad = ($role === 'cadangan');
                    $shouldSplit = ($role === 'inti' && $curInti >= $inti)
                        || (!$isExplicitCad && count($cur) >= $max);
                    if ($shouldSplit) {
                        $chunks[] = $cur;
                        $cur = [];
                        $curInti = 0;
                    }
                }
                $cur[] = $m;
                if ($role !== 'cadangan') {
                    $curInti++;
                }
            }
            if (!empty($cur)) {
                $chunks[] = $cur;
            }
            return $chunks;
        }

        $total = count($bucket);
        if ($max > $inti && $total % $max === 0) {
            return array_chunk($bucket, $max);
        }
        if ($inti > 0 && $total % $inti === 0) {
            return array_chunk($bucket, $inti);
        }

        $chunks = [];
        $offset = 0;
        while ($offset < $total) {
            $rem = $total - $offset;
            if ($rem <= $max) {
                $take = $rem;
            } elseif ($rem - $max < $inti && $rem >= ($inti * 2)) {
                $take = $rem - $inti;
            } else {
                $take = $max;
            }
            $chunks[] = array_slice($bucket, $offset, $take);
            $offset += $take;
        }
        return $chunks;
    }

    /**
     * Tentukan label KLUB / KONTINGEN dari akun pendaftar (e.club_id -> roll_clubs) sesuai tipe kejuaraan.
     */
    public static function resolveEntryAffiliation(array $row, string $partType): string {
        $clubName = trim((string)($row['club_name'] ?? ''));
        $clubProvince = trim((string)($row['club_province'] ?? ''));
        $clubCity = trim((string)($row['club_city'] ?? ''));

        if ($partType === 'school') {
            $school = trim((string)($row['asal_sekolah'] ?? ''));
            return $school !== '' ? $school : ($clubName !== '' ? $clubName : '-');
        }
        if ($partType === 'contingent_province') {
            if ($clubProvince !== '' && $clubProvince !== '-') return $clubProvince;
            if ($clubName !== '' && $clubName !== '-') return $clubName;
            $skaterProv = trim((string)($row['provinsi'] ?? ''));
            if ($skaterProv !== '' && $skaterProv !== '-') return $skaterProv;
            if ($clubCity !== '' && $clubCity !== '-') return $clubCity;
            return '-';
        }
        if ($partType === 'contingent_city') {
            if ($clubCity !== '' && $clubCity !== '-') return $clubCity;
            $kota = trim((string)($row['kota_kabupaten'] ?? ''));
            if ($kota !== '' && $kota !== '-') return $kota;
            return $clubName !== '' ? $clubName : '-';
        }
        return $clubName !== '' ? $clubName : '-';
    }

    /**
     * Cek apakah anggota tim berstatus cadangan (eksplisit dari team_role atau posisi melebihi kuota inti).
     */
    public static function isReserveMember(array $member, int $indexInTeam, array $quota): bool {
        $role = strtolower(trim((string)($member['team_role'] ?? '')));
        if ($role === 'cadangan') {
            return true;
        }
        return $role === '' && $indexInTeam >= max(1, (int)($quota['inti'] ?? 1));
    }

    /**
     * Lampirkan atlet cadangan yang sudah lunas ke heat timnya jika belum masuk row roll_pelotons.
     */
    public static function attachMissingReservesToHeats(array $heatsByName, array $paidEntriesInClass, array $quotas): array {
        if (empty($heatsByName) || empty($paidEntriesInClass)) {
            return $heatsByName;
        }

        $skaterHeatMap = [];
        foreach ($heatsByName as $hName => $members) {
            if (!is_array($members)) continue;
            foreach ($members as $m) {
                $sid = (int)($m['skater_id'] ?? 0);
                if ($sid > 0 && !isset($skaterHeatMap[$sid])) {
                    $skaterHeatMap[$sid] = $hName;
                }
            }
        }

        $groupedTeams = self::groupEntriesByTeam($paidEntriesInClass, $quotas);
        foreach ($groupedTeams as $tg) {
            $targetHeat = null;
            foreach ($tg['members'] as $tm) {
                $sid = (int)($tm['skater_id'] ?? 0);
                if ($sid > 0 && isset($skaterHeatMap[$sid])) {
                    $targetHeat = $skaterHeatMap[$sid];
                    break;
                }
            }
            if ($targetHeat === null) continue;

            foreach ($tg['members'] as $tm) {
                $sid = (int)($tm['skater_id'] ?? 0);
                if ($sid <= 0 || isset($skaterHeatMap[$sid])) continue;
                $tm['start_grid'] = $tm['start_grid'] ?? '';
                $heatsByName[$targetHeat][] = $tm;
                $skaterHeatMap[$sid] = $targetHeat;
            }
        }

        return $heatsByName;
    }

    /**
     * Lengkapi anggota tim beregu (mis. cadangan atau susulan dari manual_add) yang tercatat di roll_entries
     * untuk tim yang sudah tampil di $results babak ini agar deteksi Mix Club & daftar anggota selalu identik
     * dengan /roll/admin/entries/manual_add dan Race Book printFull.
     */
    public static function attachMissingTeamMembersToResultRows(
        \PDO $db,
        int $eventId,
        int $classId,
        array $results,
        string $distanceName = '',
        ?array $quotas = null
    ): array {
        if (!$db || $eventId <= 0 || $classId <= 0 || empty($results)) {
            return $results;
        }
        $quotas = $quotas ?? self::getEventQuotas($db, $eventId);

        $classEntries = self::fetchAllWithCollateFallback($db, static function (bool $useCollate): string {
            $paidSql = self::paidEntrySqlParts('e', 's', $useCollate);
            return "
                SELECT e.id as entry_id, e.race_class_id, e.skater_id,
                       COALESCE(NULLIF(s.club_id, 0), e.club_id) as club_id,
                       e.bib_number, e.team_name, e.team_group_id, e.team_role, e.created_at,
                       s.skater_name, s.gender, s.asal_sekolah, s.kota_kabupaten, s.provinsi,
                       c.city_province as club_city, c.province as club_province, c.city_province as city, c.club_name
                FROM roll_entries e
                JOIN roll_skaters s ON e.skater_id = s.id
                LEFT JOIN roll_clubs c ON COALESCE(NULLIF(s.club_id, 0), e.club_id) = c.id
                {$paidSql['joins']}
                WHERE e.event_id = ? AND e.race_class_id = ? AND {$paidSql['where']}
                ORDER BY e.id ASC
            ";
        }, [$eventId, $classId]);

        if (empty($classEntries)) {
            return $results;
        }

        if ($distanceName !== '') {
            foreach ($classEntries as &$ce) {
                $ce['distance_name'] = $distanceName;
            }
            unset($ce);
        }

        $presentBySkater = [];
        foreach ($results as $r) {
            $sid = (int)($r['skater_id'] ?? 0);
            if ($sid > 0 && !isset($presentBySkater[$sid])) {
                $presentBySkater[$sid] = $r;
            }
        }

        foreach (self::groupEntriesByTeam($classEntries, $quotas) as $tg) {
            $anchor = null;
            foreach ($tg['members'] as $tm) {
                $sid = (int)($tm['skater_id'] ?? 0);
                if ($sid > 0 && isset($presentBySkater[$sid])) {
                    $anchor = $presentBySkater[$sid];
                    break;
                }
            }
            if ($anchor === null) {
                continue;
            }

            foreach ($tg['members'] as $tm) {
                $sid = (int)($tm['skater_id'] ?? 0);
                if ($sid <= 0 || isset($presentBySkater[$sid])) {
                    continue;
                }
                $newRow = $anchor;
                $newRow['skater_id']     = $sid;
                $newRow['entry_id']      = $tm['entry_id'] ?? ($anchor['entry_id'] ?? null);
                $newRow['club_id']       = (int)($tm['club_id'] ?? 0);
                $newRow['bib_number']    = $tm['bib_number'] ?? '';
                $newRow['team_name']     = $tm['team_name'] ?? ($anchor['team_name'] ?? null);
                $newRow['team_group_id'] = $tm['team_group_id'] ?? ($anchor['team_group_id'] ?? null);
                $newRow['team_role']     = $tm['team_role'] ?? null;
                $newRow['created_at']    = $tm['created_at'] ?? ($anchor['created_at'] ?? null);
                $newRow['skater_name']   = $tm['skater_name'] ?? '-';
                $newRow['gender']        = $tm['gender'] ?? ($anchor['gender'] ?? '');
                $newRow['asal_sekolah']  = $tm['asal_sekolah'] ?? '';
                $newRow['kota_kabupaten']= $tm['kota_kabupaten'] ?? '';
                $newRow['provinsi']      = $tm['provinsi'] ?? '';
                $newRow['club_city']     = $tm['club_city'] ?? '';
                $newRow['club_province'] = $tm['club_province'] ?? '';
                $newRow['city']          = $tm['city'] ?? '';
                $newRow['club_name']     = $tm['club_name'] ?? '';
                $results[] = $newRow;
                $presentBySkater[$sid] = $newRow;
            }
        }

        return $results;
    }

    /**
     * Kumpulkan nomor BIB resmi yang sudah dimiliki atlet di event ini (per skater_id dan per nama ternormalisasi)
     * agar entri lain milik atlet yang sama (mis. nomor Relay) tidak tampil kosong ('-') sebelum generate ulang BIB.
     */
    public static function buildEventBibLookup(\PDO $db, int $eventId): array {
        $bySkater = [];
        $byName = [];
        if (!$db || $eventId <= 0) {
            return ['by_skater' => [], 'by_name' => []];
        }

        $register = static function (int $sid, string $name, string $bib) use (&$bySkater, &$byName): void {
            $bibTrim = trim($bib);
            if ($bibTrim === '' || (int)ltrim($bibTrim, '0') <= 0) {
                return;
            }
            $bibPad = str_pad((string)((int)$bibTrim), 3, '0', STR_PAD_LEFT);
            if ($sid > 0) {
                if (!isset($bySkater[$sid]) || (int)$bibPad < (int)$bySkater[$sid]) {
                    $bySkater[$sid] = $bibPad;
                }
            }
            $normName = preg_replace('/\s+/', ' ', strtolower(trim($name))) ?? '';
            if ($normName !== '') {
                if (!isset($byName[$normName]) || (int)$bibPad < (int)$byName[$normName]) {
                    $byName[$normName] = $bibPad;
                }
            }
        };

        try {
            $stmt = $db->prepare("
                SELECT e.skater_id, s.skater_name, e.bib_number
                FROM roll_entries e
                JOIN roll_skaters s ON e.skater_id = s.id
                WHERE e.event_id = ? AND e.bib_number IS NOT NULL AND TRIM(e.bib_number) != ''
            ");
            $stmt->execute([$eventId]);
            foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $r) {
                $register((int)($r['skater_id'] ?? 0), (string)($r['skater_name'] ?? ''), (string)($r['bib_number'] ?? ''));
            }
        } catch (\Throwable $e) {}

        try {
            $stmtH = $db->prepare("
                SELECT skater_id, skater_name_norm, bib_number
                FROM roll_event_bibs
                WHERE event_id = ? AND bib_number IS NOT NULL AND TRIM(bib_number) != ''
            ");
            $stmtH->execute([$eventId]);
            foreach ($stmtH->fetchAll(\PDO::FETCH_ASSOC) as $r) {
                $register((int)($r['skater_id'] ?? 0), (string)($r['skater_name_norm'] ?? ''), (string)($r['bib_number'] ?? ''));
            }
        } catch (\Throwable $e) {}

        return ['by_skater' => $bySkater, 'by_name' => $byName];
    }

    /**
     * Ambil BIB baris jika sudah terisi; bila kosong, cari dari peta BIB event berdasarkan skater_id atau nama.
     */
    public static function resolveBibFromLookup(array $row, array $bibLookup): string {
        $raw = trim((string)($row['bib_number'] ?? ''));
        if ($raw !== '' && (int)ltrim($raw, '0') > 0) {
            return $raw;
        }
        $sid = (int)($row['skater_id'] ?? 0);
        if ($sid > 0 && !empty($bibLookup['by_skater'][$sid])) {
            return (string)$bibLookup['by_skater'][$sid];
        }
        $normName = preg_replace('/\s+/', ' ', strtolower(trim((string)($row['skater_name'] ?? '')))) ?? '';
        if ($normName !== '' && !empty($bibLookup['by_name'][$normName])) {
            return (string)$bibLookup['by_name'][$normName];
        }
        return '';
    }

    /**
     * Kelompokkan baris hasil lomba beregu (Relay / Team Sprint / Pair) untuk tampilan cetak & live result,
     * memisahkan tim berbeda meski nama tim/klub sama via team_group_id, club_id, atau batas kuota per tim.
     */
    public static function groupResultRowsForDisplay(array $rows, bool $includeHeatInKey = true, ?array $quotas = null, string $fallbackDistance = ''): array {
        if (empty($rows)) return [];

        $quotas = $quotas ?? self::getDefaultQuotas();
        $bucketsByHeat = [];
        foreach (array_values($rows) as $idx => $r) {
            $r['_group_orig_idx'] = $idx;
            $hKey = $includeHeatInKey ? trim((string)($r['heat_name'] ?? '')) : '__ALL__';
            if (empty($r['distance_name']) && $fallbackDistance !== '') {
                $r['distance_name'] = $fallbackDistance;
            }
            $bucketsByHeat[$hKey][] = $r;
        }

        $out = [];
        foreach ($bucketsByHeat as $hKey => $heatRows) {
            $sampleDist = trim((string)($heatRows[0]['distance_name'] ?? $fallbackDistance));
            $canUseQuotaSplit = ($sampleDist !== '' && self::classifyDistance($sampleDist) !== null);

            if ($canUseQuotaSplit) {
                $groups = self::groupEntriesByTeam($heatRows, $quotas);
                foreach ($groups as $gInfo) {
                    $members = $gInfo['members'];
                    if (empty($members)) continue;
                    $rep = self::pickGroupRepresentative($members);
                    $minOrigIdx = PHP_INT_MAX;
                    $rep['members'] = [];
                    $seen = [];
                    $hasFs = false;
                    foreach ($members as $mr) {
                        if (isset($mr['_group_orig_idx']) && (int)$mr['_group_orig_idx'] < $minOrigIdx) {
                            $minOrigIdx = (int)$mr['_group_orig_idx'];
                        }
                        $rowStatus = strtoupper(trim((string)($mr['status'] ?? '')));
                        if (!empty($mr['has_fs']) || in_array($rowStatus, ['FS 1', 'FS'], true)) {
                            $hasFs = true;
                        }
                        $sid = (int)($mr['skater_id'] ?? 0);
                        if ($sid <= 0 || empty($seen[$sid])) {
                            if ($sid > 0) $seen[$sid] = true;
                            $rep['members'][] = [
                                'name'      => $mr['skater_name'] ?? '-',
                                'bib'       => $mr['bib_number'] ?? '-',
                                'club_id'   => (int)($mr['club_id'] ?? 0),
                                'club_name' => trim((string)($mr['club_name'] ?? '')) ?: '-',
                            ];
                        }
                    }
                    if ($hasFs) {
                        $rep['has_fs'] = true;
                    }
                    $rep['_group_orig_idx'] = $minOrigIdx;
                    $rep['is_team_grouped'] = true;
                    $out[] = array_merge($rep, self::detectTeamClubMix($rep['members']));
                }
                continue;
            }

            $grouped = [];
            foreach ($heatRows as $r) {
                $tgId = trim((string)($r['team_group_id'] ?? ''));
                $heatPart = $includeHeatInKey ? ($hKey . '|') : '';
                if ($tgId !== '') {
                    $teamKey = $heatPart . 'tg:' . $tgId;
                } else {
                    $tName = mb_strtolower(trim((string)($r['team_name'] ?? '')));
                    $cId = (int)($r['club_id'] ?? 0);
                    $cName = mb_strtolower(trim((string)($r['club_name'] ?? '')));
                    $clubPart = $cId > 0 ? ('c' . $cId) : $cName;
                    $teamKey = $heatPart . ($tName !== ''
                        ? ('name:' . $tName)
                        : ($clubPart . '|' . ($cName !== '' ? $cName : (string)($r['bib_number'] ?? $r['skater_id'] ?? ''))));
                }
                $grouped[$teamKey][] = $r;
            }
            foreach ($grouped as $bucketRows) {
                $g = self::pickGroupRepresentative($bucketRows);
                $g['members'] = [];
                $seenSkaters = [];
                $minOrigIdx = PHP_INT_MAX;
                $hasFs = false;
                foreach ($bucketRows as $r) {
                    if (isset($r['_group_orig_idx']) && (int)$r['_group_orig_idx'] < $minOrigIdx) {
                        $minOrigIdx = (int)$r['_group_orig_idx'];
                    }
                    $rowStatus = strtoupper(trim((string)($r['status'] ?? '')));
                    if (!empty($r['has_fs']) || in_array($rowStatus, ['FS 1', 'FS'], true)) {
                        $hasFs = true;
                    }
                    $sid = (int)($r['skater_id'] ?? 0);
                    if ($sid <= 0 || empty($seenSkaters[$sid])) {
                        if ($sid > 0) $seenSkaters[$sid] = true;
                        $g['members'][] = [
                            'name'      => $r['skater_name'] ?? '-',
                            'bib'       => $r['bib_number'] ?? '-',
                            'club_id'   => (int)($r['club_id'] ?? 0),
                            'club_name' => trim((string)($r['club_name'] ?? '')) ?: '-',
                        ];
                    }
                }
                if ($hasFs) {
                    $g['has_fs'] = true;
                }
                $g['_group_orig_idx'] = $minOrigIdx;
                $g['is_team_grouped'] = true;
                $out[] = array_merge($g, self::detectTeamClubMix($g['members']));
            }
        }

        // Pertahankan urutan lintas heat sesuai urutan baris input (mode=all tidak kembali dikelompokkan per heat)
        usort($out, static fn(array $a, array $b): int => ($a['_group_orig_idx'] ?? 0) <=> ($b['_group_orig_idx'] ?? 0));
        foreach ($out as &$row) {
            unset($row['_group_orig_idx']);
        }
        unset($row);

        return $out;
    }

    private static function pickGroupRepresentative(array $members): array {
        $okStatuses = ['', 'OK', 'FS 1', 'FS', 'SF(RR)', 'SF (RR)'];
        foreach ($members as $m) {
            $status = strtoupper(trim((string)($m['status'] ?? 'OK')));
            $time = trim((string)($m['time'] ?? ''));
            $hasTime = ($time !== '' && $time !== '00.00.000' && $time !== '00:00.000' && $time !== '-');
            $hasRank = !empty($m['rank']) && (int)$m['rank'] > 0;
            $hasPoint = isset($m['point']) && (int)$m['point'] > 0;
            if (in_array($status, $okStatuses, true) && ($hasTime || $hasRank || $hasPoint)) {
                return $m;
            }
        }
        foreach ($members as $m) {
            $status = strtoupper(trim((string)($m['status'] ?? 'OK')));
            if (!in_array($status, $okStatuses, true)) {
                return $m;
            }
        }
        return $members[0];
    }

    /**
     * Ambil daftar skater_id anggota satu regu pada kelas/babak/heat tertentu sesuai pengelompokan resmi UI & Race Book.
     *
     * @return int[]
     */
    public static function resolveTeamPeerSkaterIds(
        \PDO $db,
        int $eventId,
        int $classId,
        string $round,
        string $heatName,
        int $skaterId,
        ?array $quotas = null
    ): array {
        if ($eventId <= 0 || $classId <= 0 || $skaterId <= 0) {
            return $skaterId > 0 ? [$skaterId] : [];
        }
        $quotas = $quotas ?? self::getEventQuotas($db, $eventId);

        $rows = [];
        try {
            $stmt = $db->prepare("
                SELECT e.id as entry_id, p.race_class_id, p.skater_id,
                       COALESCE(NULLIF(s.club_id, 0), e.club_id) as club_id,
                       c.club_name, e.team_name, e.team_group_id, e.team_role, e.created_at,
                       d.distance_name
                FROM roll_pelotons p
                JOIN roll_entries e ON p.skater_id = e.skater_id AND p.race_class_id = e.race_class_id AND p.event_id = e.event_id
                JOIN roll_skaters s ON p.skater_id = s.id
                LEFT JOIN roll_clubs c ON COALESCE(NULLIF(s.club_id, 0), e.club_id) = c.id
                LEFT JOIN roll_event_details ed ON p.race_class_id = ed.id
                LEFT JOIN roll_ref_distances d ON ed.distance_id = d.id
                WHERE p.event_id = ? AND p.race_class_id = ? AND p.heat_name = ? AND p.round = ?
                ORDER BY p.start_grid ASC, e.id ASC
            ");
            $stmt->execute([$eventId, $classId, $heatName, $round]);
            $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            $stmt = $db->prepare("
                SELECT e.id as entry_id, p.race_class_id, p.skater_id,
                       COALESCE(NULLIF(s.club_id, 0), e.club_id) as club_id,
                       c.club_name, e.team_name, '' as team_group_id, '' as team_role, e.created_at,
                       d.distance_name
                FROM roll_pelotons p
                JOIN roll_entries e ON p.skater_id = e.skater_id AND p.race_class_id = e.race_class_id AND p.event_id = e.event_id
                JOIN roll_skaters s ON p.skater_id = s.id
                LEFT JOIN roll_clubs c ON COALESCE(NULLIF(s.club_id, 0), e.club_id) = c.id
                LEFT JOIN roll_event_details ed ON p.race_class_id = ed.id
                LEFT JOIN roll_ref_distances d ON ed.distance_id = d.id
                WHERE p.event_id = ? AND p.race_class_id = ? AND p.heat_name = ? AND p.round = ?
                ORDER BY p.start_grid ASC, e.id ASC
            ");
            $stmt->execute([$eventId, $classId, $heatName, $round]);
            $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        }

        foreach (self::groupEntriesByTeam($rows, $quotas) as $tg) {
            $memberIds = array_values(array_unique(array_filter(array_map('intval', array_column($tg['members'], 'skater_id')))));
            if (in_array($skaterId, $memberIds, true)) {
                return $memberIds;
            }
        }
        return [$skaterId];
    }

    /**
     * Hitung daftar klub unik anggota tim dan tentukan apakah tim berstatus Mix Club (>1 klub).
     *
     * @return array{club_ids: array, club_names: array, is_mix_club: bool}
     */
    public static function detectTeamClubMix(array $members): array {
        $clubIds = [];
        $clubNames = [];
        foreach ($members as $mem) {
            $mcId = (int)($mem['club_id'] ?? 0);
            if ($mcId > 0) $clubIds[$mcId] = true;
            $mcName = trim((string)($mem['club_name'] ?? ''));
            if ($mcName !== '' && $mcName !== '-') {
                $clubNames[mb_strtolower($mcName)] = $mcName;
            }
        }
        return [
            'club_ids'    => array_keys($clubIds),
            'club_names'  => array_values($clubNames),
            'is_mix_club' => (count($clubIds) > 1 || count($clubNames) > 1),
        ];
    }

    /**
     * Kelompokkan daftar entri manual admin menjadi Tim (Mix Club / Murni) dan Individu.
     *
     * @return array{all_teams: array, mix_teams: array, pure_teams: array, individu: array}
     */
    public static function summarizeManualEntries(array $rows, ?array $quotas = null): array {
        $teamRows = [];
        $indivRows = [];
        foreach ($rows as $row) {
            $dName = (string)($row['distance_name'] ?? '');
            if (!empty($row['team_name']) || self::classifyDistance($dName) !== null) {
                $teamRows[] = $row;
            } else {
                $indivRows[] = $row;
            }
        }

        $groupedTeams = self::groupEntriesByTeam($teamRows, $quotas);
        foreach ($groupedTeams as &$gt) {
            $first = $gt['members'][0] ?? [];
            $gt = array_merge($gt, self::detectTeamClubMix($gt['members']), [
                'class_name'          => (string)($first['class_name'] ?? '-'),
                'distance_name'       => (string)($first['distance_name'] ?? '-'),
                'group_name'          => (string)($first['group_name'] ?? '-'),
                'class_gender'        => (string)($first['class_gender'] ?? '-'),
                'race_number'         => (string)($first['race_number'] ?? ''),
                'manual_invoice_code' => (string)($first['manual_invoice_code'] ?? ''),
                'payment_id'          => (int)($first['payment_id'] ?? 0),
                'payment_status'      => (string)($first['payment_status'] ?? ''),
                'created_at'          => (string)($first['created_at'] ?? ''),
            ]);
        }
        unset($gt);

        $parts = self::partitionMixAndPureTeams($groupedTeams);
        return [
            'all_teams'  => $groupedTeams,
            'mix_teams'  => $parts['mix'],
            'pure_teams' => $parts['pure'],
            'individu'   => $indivRows,
        ];
    }

    /**
     * Pisahkan daftar tim beregu menjadi dua kelompok: Relay Murni (1 klub) dan Relay Mix (>1 klub).
     *
     * @return array{pure: array, mix: array}
     */
    public static function partitionMixAndPureTeams(array $groupedRows): array {
        $pure = [];
        $mix = [];
        foreach ($groupedRows as $row) {
            if (!empty($row['is_mix_club'])) {
                $mix[] = $row;
            } else {
                $pure[] = $row;
            }
        }
        return ['pure' => $pure, 'mix' => $mix];
    }

    /**
     * Ambil daftar klub aktif untuk dropdown pendaftaran/administrasi:
     * mengecualikan klub yatim (akunnya sudah dihapus di roll_users) dan akun berstatus suspended.
     */
    public static function getActiveClubs(\PDO $db): array {
        $stmt = $db->prepare("
            SELECT c.id, c.club_name
            FROM roll_clubs c
            WHERE EXISTS (
                SELECT 1
                FROM roll_users u
                WHERE u.club_id = c.id
                  AND u.role = 'user'
                  AND (u.account_status IS NULL OR u.account_status != 'suspended')
            )
            ORDER BY c.club_name ASC
        ");
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Klausa SQL seragam untuk menarik entri sah (klub lunas, invoice token lunas, atau entri manual admin).
     *
     * @return array{joins: string, where: string}
     */
    public static function paidEntrySqlParts(string $entryAlias = 'e', string $skaterAlias = 's', bool $useUnicodeCollate = true): array {
        $mpayJoin = $useUnicodeCollate
            ? "mpay.invoice_code COLLATE utf8mb4_unicode_ci = {$entryAlias}.manual_invoice_code COLLATE utf8mb4_unicode_ci"
            : "mpay.invoice_code = {$entryAlias}.manual_invoice_code";

        $joins = "
            LEFT JOIN roll_payments pay ON pay.club_id = COALESCE(NULLIF({$entryAlias}.club_id, 0), {$skaterAlias}.club_id) AND pay.event_id = {$entryAlias}.event_id AND ({$entryAlias}.is_manual = 0 OR {$entryAlias}.is_manual IS NULL)
            LEFT JOIN roll_payments pay_s ON pay_s.club_id = {$skaterAlias}.club_id AND pay_s.event_id = {$entryAlias}.event_id AND ({$entryAlias}.is_manual = 0 OR {$entryAlias}.is_manual IS NULL)
            LEFT JOIN roll_manual_payments mpay ON {$mpayJoin} AND {$entryAlias}.is_manual = 1
        ";
        $where = "(pay.status = 'Paid' OR pay_s.status = 'Paid' OR mpay.status = 'Paid' OR ({$entryAlias}.is_manual = 1 AND ({$entryAlias}.manual_invoice_code IS NULL OR {$entryAlias}.manual_invoice_code = '' OR ({$entryAlias}.manual_invoice_code NOT LIKE 'MAN-TOK-%' AND COALESCE(mpay.status, '') != 'Rejected'))))";

        return ['joins' => $joins, 'where' => $where];
    }

    /**
     * Jalankan query dengan fallback tanpa COLLATE utf8mb4_unicode_ci bila kolasi tabel server berbeda.
     */
    public static function fetchAllWithCollateFallback(\PDO $db, callable $sqlBuilder, array $params = []): array {
        $lastEx = null;
        foreach ([true, false] as $useCollate) {
            try {
                $stmt = $db->prepare($sqlBuilder($useCollate));
                $stmt->execute($params);
                return $stmt->fetchAll(\PDO::FETCH_ASSOC);
            } catch (\Throwable $e) {
                $lastEx = $e;
            }
        }
        if ($lastEx) {
            throw $lastEx;
        }
        return [];
    }
}
