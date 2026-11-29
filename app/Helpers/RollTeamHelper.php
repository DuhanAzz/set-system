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
            "ALTER TABLE roll_entries ADD COLUMN team_role VARCHAR(20) NULL DEFAULT NULL",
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

    /**
     * Pastikan nama tim unik dalam event + race_class_id yang sama agar tim berbeda tidak menyatu di DB.
     */
    public static function resolveUniqueTeamName($db, int $eventId, int $raceClassId, string $desiredName): string {
        $base = preg_replace('/\s+/', ' ', trim($desiredName));
        if ($base === '') $base = 'Tim';
        if (!$db || $eventId <= 0 || $raceClassId <= 0) return $base;

        try {
            $stmt = $db->prepare("
                SELECT DISTINCT team_name
                FROM roll_entries
                WHERE event_id = ? AND race_class_id = ? AND team_name IS NOT NULL AND team_name != ''
            ");
            $stmt->execute([$eventId, $raceClassId]);
            $existing = [];
            foreach ($stmt->fetchAll(\PDO::FETCH_COLUMN) as $name) {
                $existing[mb_strtolower(trim((string)$name))] = true;
            }
            if (!isset($existing[mb_strtolower($base)])) {
                return $base;
            }
            $n = 2;
            while (isset($existing[mb_strtolower($base . ' ' . $n)])) {
                $n++;
            }
            return $base . ' ' . $n;
        } catch (\Throwable $e) {
            return $base;
        }
    }

    /**
     * Kelompokkan entri nomor tim per tim. Jika beberapa tim di DB terlanjur memakai (race_class_id, team_name)
     * yang sama sehingga melebihi kuota maksimal tim, pisahkan per kelompok tim sesuai urutan pendaftaran & peran.
     *
     * @return array<int, array{team_name: string, display_name: string, race_class_id: int, members: array}>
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
            $bKey = $rcId . '|' . mb_strtolower($tName !== '' ? $tName : 'Tanpa Tim');
            $buckets[$bKey][] = $ent;
        }

        $groups = [];
        foreach ($buckets as $bucket) {
            $rawName = trim((string)($bucket[0]['team_name'] ?? ''));
            $baseLabel = $rawName !== '' ? $rawName : 'Tanpa Tim';
            $rcId = (int)($bucket[0]['race_class_id'] ?? ($bucket[0]['class_id'] ?? 0));
            $distName = (string)($bucket[0]['distance_name'] ?? '');
            $q = self::getQuotaForDistance($distName, $quotas);

            if (count($bucket) <= $q['max']) {
                $groups[] = [
                    'team_name'     => $baseLabel,
                    'display_name'  => $baseLabel,
                    'race_class_id' => $rcId,
                    'members'       => $bucket,
                ];
                continue;
            }

            // Urutkan berdasarkan ID insert asli supaya anggota yang disubmit bersamaan tetap berdampingan
            usort($bucket, static function ($a, $b) {
                $idA = (int)($a['entry_id'] ?? ($a['id'] ?? 0));
                $idB = (int)($b['entry_id'] ?? ($b['id'] ?? 0));
                return $idA <=> $idB;
            });

            $chunks = self::splitOversizedBucket($bucket, $q['inti'], $q['max']);
            $multi = count($chunks) > 1;
            foreach ($chunks as $idx => $members) {
                $groups[] = [
                    'team_name'     => $baseLabel,
                    'display_name'  => $multi ? ($baseLabel . ' (Tim ' . ($idx + 1) . ')') : $baseLabel,
                    'race_class_id' => $rcId,
                    'members'       => $members,
                ];
            }
        }

        return $groups;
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
            foreach ($bucket as $m) {
                $role = strtolower((string)($m['team_role'] ?? 'inti'));
                if (!empty($cur) && (count($cur) >= $max || ($role === 'inti' && $curInti >= $inti))) {
                    $chunks[] = $cur;
                    $cur = [];
                    $curInti = 0;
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
}
