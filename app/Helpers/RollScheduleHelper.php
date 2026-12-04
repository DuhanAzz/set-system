<?php

namespace App\Helpers;

/**
 * Menghitung estimasi jadwal & durasi perlombaan per hari,
 * mencakup penyisihan, proyeksi babak lanjutan (Perempat Final, Semi Final, Final),
 * jeda pergantian, buffer antar nomor, dan waktu verifikasi hasil.
 */
class RollScheduleHelper {

    public static function defaultConfig(): array {
        return [
            'dur_200_dtt'          => 1.5,
            'dur_300_std'          => 2.0,
            'dur_300_spd'          => 2.0,
            'dur_500_std'          => 3.0,
            'dur_500_spd'          => 2.0,
            'dur_1000_std'         => 3.5,
            'dur_1000_spd'         => 3.0,
            'dur_team_sprint'      => 3.0,
            'dur_eliminasi'        => 10.0,
            'dur_ptp'              => 10.0,
            'buf_gender'           => 2,
            'buf_ku'               => 2,
            'buf_event'            => 5,
            'verify_minutes'       => 5,
            'verify_mode'          => 'once_per_knockout',
            'include_next_rounds'  => 1,
            'final_min_qual_heats' => 2,
            'sf_min_qual_heats'    => 3,
            'qf_min_qual_heats'    => 7,
            'dtt_mode'             => 'direct_final',
            'dtt_final_quota'      => 8,
            'relay_mode'           => 'direct_final',
            'relay_final_quota'    => 4,
        ];
    }

    public static function sanitizeConfig(array $input): array {
        $def = self::defaultConfig();
        $floatKeys = [
            'dur_200_dtt', 'dur_300_std', 'dur_300_spd',
            'dur_500_std', 'dur_500_spd', 'dur_1000_std', 'dur_1000_spd',
            'dur_team_sprint', 'dur_eliminasi', 'dur_ptp',
        ];
        foreach ($floatKeys as $k) {
            if (isset($input[$k]) && $input[$k] !== '') {
                $val = (float)str_replace(',', '.', (string)$input[$k]);
                $def[$k] = max(0.5, min(60.0, $val));
            }
        }

        $intKeys = [
            'buf_gender' => [0, 30],
            'buf_ku' => [0, 30],
            'buf_event' => [0, 60],
            'verify_minutes' => [0, 30],
            'final_min_qual_heats' => [2, 20],
            'sf_min_qual_heats' => [2, 30],
            'qf_min_qual_heats' => [4, 50],
            'dtt_final_quota' => [2, 32],
            'relay_final_quota' => [2, 16],
        ];
        foreach ($intKeys as $k => [$minV, $maxV]) {
            if (isset($input[$k]) && $input[$k] !== '') {
                $def[$k] = max($minV, min($maxV, (int)$input[$k]));
            }
        }

        if ($def['sf_min_qual_heats'] < $def['final_min_qual_heats']) {
            $def['sf_min_qual_heats'] = $def['final_min_qual_heats'];
        }
        if ($def['qf_min_qual_heats'] <= $def['sf_min_qual_heats']) {
            $def['qf_min_qual_heats'] = $def['sf_min_qual_heats'] + 1;
        }

        if (isset($input['include_next_rounds'])) {
            $def['include_next_rounds'] = !empty($input['include_next_rounds']) ? 1 : 0;
        }
        if (isset($input['verify_mode']) && in_array($input['verify_mode'], ['once_per_knockout', 'per_round_transition', 'per_class', 'none'], true)) {
            $def['verify_mode'] = $input['verify_mode'];
        }
        if (isset($input['dtt_mode']) && in_array($input['dtt_mode'], ['direct_final', 'preliminary_final'], true)) {
            $def['dtt_mode'] = $input['dtt_mode'];
        }
        if (isset($input['relay_mode']) && in_array($input['relay_mode'], ['direct_final', 'preliminary_final'], true)) {
            $def['relay_mode'] = $input['relay_mode'];
        }

        return $def;
    }

    /**
     * Ekstrak config jadwal tersimpan dari roll_events.schedule_timeline_json.
     */
    public static function extractEventScheduleConfig(?string $timelineJson): array {
        if (empty($timelineJson)) {
            return self::defaultConfig();
        }
        $decoded = json_decode($timelineJson, true);
        $rawCfg = is_array($decoded['config'] ?? null) ? $decoded['config'] : [];
        return self::sanitizeConfig($rawCfg);
    }

    /**
     * Normalisasi pengaturan jam mulai, jam istirahat per hari, dan total durasi Pemula.
     */
    public static function sanitizeDaySettings(array $input, array $activeDays = []): array {
        $startTimes = [];
        $breakStarts = [];
        $breakEnds = [];

        foreach (($input['start_times'] ?? []) as $day => $val) {
            $d = (int)$day;
            if ($d > 0 && trim((string)$val) !== '') {
                $startTimes[$d] = trim((string)$val);
            }
        }
        foreach (($input['break_start_times'] ?? []) as $day => $val) {
            $d = (int)$day;
            if ($d > 0) {
                $breakStarts[$d] = trim((string)$val);
            }
        }
        foreach (($input['break_end_times'] ?? []) as $day => $val) {
            $d = (int)$day;
            if ($d > 0) {
                $breakEnds[$d] = trim((string)$val);
            }
        }

        foreach ($activeDays as $day) {
            $d = (int)$day;
            if ($d <= 0) continue;
            if (!isset($startTimes[$d]) || $startTimes[$d] === '') {
                $startTimes[$d] = '07:30';
            }
            if (!array_key_exists($d, $breakStarts)) {
                $breakStarts[$d] = '11:30';
            }
            if (!array_key_exists($d, $breakEnds)) {
                $breakEnds[$d] = '13:00';
            }
        }

        ksort($startTimes);
        ksort($breakStarts);
        ksort($breakEnds);

        $pemulaDur = 0.0;
        if (isset($input['pemula_duration']) && $input['pemula_duration'] !== '' && $input['pemula_duration'] !== null) {
            $pemulaDur = max(0.0, (float)str_replace(',', '.', (string)$input['pemula_duration']));
        }

        return [
            'start_times'       => $startTimes,
            'break_start_times' => $breakStarts,
            'break_end_times'   => $breakEnds,
            'pemula_duration'   => $pemulaDur,
        ];
    }

    /**
     * Ekstrak pengaturan harian & durasi Pemula tersimpan dari roll_events.schedule_timeline_json.
     */
    public static function extractEventDaySettings(?string $timelineJson): array {
        if (empty($timelineJson)) {
            return self::sanitizeDaySettings([]);
        }
        $decoded = json_decode($timelineJson, true);
        $rawDay = is_array($decoded['day_settings'] ?? null) ? $decoded['day_settings'] : [];
        // Fallback: ambil start_time hari dari by_day jika day_settings belum pernah tersimpan
        if (empty($rawDay['start_times']) && !empty($decoded['by_day']) && is_array($decoded['by_day'])) {
            $rawDay['start_times'] = [];
            foreach ($decoded['by_day'] as $k => $dObj) {
                $dNum = (int)($dObj['day'] ?? $k);
                if ($dNum > 0 && !empty($dObj['start_time'])) {
                    $rawDay['start_times'][$dNum] = (string)$dObj['start_time'];
                }
            }
        }
        return self::sanitizeDaySettings($rawDay);
    }

    /**
     * Pastikan kolom pengaturan DTT per kelas tersedia di roll_event_details.
     */
    public static function ensureDttColumns(\PDO $db): void {
        static $checked = [];
        $hash = spl_object_id($db);
        if (!empty($checked[$hash])) {
            return;
        }
        foreach ([
            "ALTER TABLE roll_event_details ADD COLUMN dtt_mode VARCHAR(30) DEFAULT NULL",
            "ALTER TABLE roll_event_details ADD COLUMN dtt_final_quota INT DEFAULT NULL",
        ] as $sql) {
            try { $db->exec($sql); } catch (\Throwable $e) {}
        }
        $checked[$hash] = true;
    }

    public static function isDttClass(string $distanceName): bool {
        return strpos(strtolower(trim($distanceName)), 'dtt') !== false;
    }

    public static function isRelayClass(string $distanceName): bool {
        return strpos(strtolower(trim($distanceName)), 'relay') !== false;
    }

    public static function isConfigurableRoundClass(string $distanceName): bool {
        return self::isDttClass($distanceName) || self::isRelayClass($distanceName);
    }

    /**
     * Tentukan mode & kuota Final efektif untuk kelas yang memiliki 2 opsi (DTT 200m atau Relay):
     * override per kelas > config event > default.
     */
    public static function resolveRoundModeConfig(array $classInfo, array $eventCfg = []): array {
        $base = !empty($eventCfg) ? self::sanitizeConfig($eventCfg) : self::defaultConfig();
        $dName = (string)($classInfo['distance_name'] ?? '');
        $isRelay = self::isRelayClass($dName);
        $modeKey = $isRelay ? 'relay_mode' : 'dtt_mode';
        $quotaKey = $isRelay ? 'relay_final_quota' : 'dtt_final_quota';
        $maxCap = $isRelay ? 16 : 32;

        $classMode = strtolower(trim((string)($classInfo['dtt_mode'] ?? '')));
        $mode = in_array($classMode, ['direct_final', 'preliminary_final'], true)
            ? $classMode
            : $base[$modeKey];

        $classQuota = (int)($classInfo['dtt_final_quota'] ?? 0);
        $quota = $classQuota > 0
            ? max(2, min($maxCap, $classQuota))
            : (int)$base[$quotaKey];

        return [
            'mode'        => $mode,
            'final_quota' => $quota,
        ];
    }

    public static function resolveDttConfig(array $classInfo, array $eventCfg = []): array {
        return self::resolveRoundModeConfig($classInfo, $eventCfg);
    }

    /**
     * Cek apakah kelas DTT 200m / Relay benar-benar memakai babak penyisihan (bukan langsung Final).
     */
    public static function shouldHavePreliminary(array $classInfo, int $paidUnits = 0, array $eventCfg = []): bool {
        $dName = (string)($classInfo['distance_name'] ?? '');
        $rName = (string)($classInfo['roller_name'] ?? '');
        $gName = (string)($classInfo['group_name'] ?? '');
        if (!self::isConfigurableRoundClass($dName) || self::isPemulaTimedBlock($rName, $gName, $dName)) {
            return false;
        }
        $cfg = self::resolveRoundModeConfig($classInfo, $eventCfg);
        if ($cfg['mode'] !== 'preliminary_final') {
            return false;
        }
        return ($paidUnits <= 0 || $paidUnits > $cfg['final_quota']);
    }

    public static function shouldDttHavePreliminary(array $classInfo, int $paidUnits = 0, array $eventCfg = []): bool {
        return self::shouldHavePreliminary($classInfo, $paidUnits, $eventCfg);
    }

    public static function resolveMinutesPerHeat(string $distanceName, string $rollerName, bool $isPemula, array $cfg): float {
        $dName = strtolower(trim($distanceName));
        $rName = strtolower(trim($rollerName));
        $isSpeed = (strpos($rName, 'speed') !== false);

        if ($isPemula) {
            if (strpos($dName, '100') !== false || strpos($dName, '200') !== false) {
                return (float)$cfg['dur_200_dtt'];
            }
            return (float)$cfg['dur_300_std'];
        }

        // Cocokkan nomor beregu sebelum 500m karena "Team Sprint (Pair) 500m +D" mengandung "500m"
        if (strpos($dName, 'team sprint') !== false || strpos($dName, 'pair') !== false || strpos($dName, 'relay') !== false || strpos($dName, 'ttt') !== false) {
            return (float)$cfg['dur_team_sprint'];
        }
        if (strpos($dName, 'eliminasi') !== false) {
            return (float)$cfg['dur_eliminasi'];
        }
        if (strpos($dName, 'ptp') !== false || strpos($dName, 'point') !== false) {
            return (float)$cfg['dur_ptp'];
        }
        if (strpos($dName, 'dtt') !== false || strpos($dName, '100m') !== false || strpos($dName, '200m') !== false || strpos($dName, '200 ') !== false) {
            return (float)$cfg['dur_200_dtt'];
        }
        if (strpos($dName, '300') !== false) {
            return $isSpeed ? (float)$cfg['dur_300_spd'] : (float)$cfg['dur_300_std'];
        }
        if (strpos($dName, '500') !== false) {
            return $isSpeed ? (float)$cfg['dur_500_spd'] : (float)$cfg['dur_500_std'];
        }
        if (strpos($dName, '1000') !== false) {
            return $isSpeed ? (float)$cfg['dur_1000_spd'] : (float)$cfg['dur_1000_std'];
        }

        return 2.0;
    }

    /**
     * Proyeksikan jumlah heat penyisihan & babak lanjutan (QF, SF, Final) untuk satu kelas lomba.
     *
     * @param array $pelotonRounds ['Kualifikasi' => ['heats' => int, 'has_final_name' => bool], ...]
     */
    /**
     * Pemula jarak non-300m (50/100/200m) digabung sebagai blok timed Starting List,
     * sedangkan Pemula 300m mengikuti aturan 300m (heat <=6 Final, >6 Kualifikasi) seperti kategori lain.
     */
    public static function resolvePemulaMode(?string $rawMode): string {
        return strtolower(trim((string)$rawMode)) === 'split' ? 'split' : 'merged';
    }

    public static function isPemulaTimedBlock(string $rollerName, string $groupName, string $distanceName): bool {
        $hasPemula = (stripos($rollerName, 'pemula') !== false || stripos($groupName, 'pemula') !== false);
        return $hasPemula && stripos($distanceName, '300') === false;
    }

    public static function projectRoundsForClass(array $classInfo, array $pelotonRounds, int $paidUnits, array $cfg): array {
        $dName = strtolower(trim((string)($classInfo['distance_name'] ?? '')));
        $rName = strtolower(trim((string)($classInfo['roller_name'] ?? '')));
        $groupName = strtolower(trim((string)($classInfo['group_name'] ?? '')));
        $isPemula = self::isPemulaTimedBlock($rName, $groupName, $dName);

        $qualData = $pelotonRounds['Kualifikasi'] ?? null;
        $actualQf = (int)($pelotonRounds['Perempat Final']['heats'] ?? 0);
        $actualSf = (int)($pelotonRounds['Semi Final']['heats'] ?? 0);
        $actualFinal = (int)($pelotonRounds['Final']['heats'] ?? 0);

        $hasPeloton = ($qualData !== null && (int)$qualData['heats'] > 0) || $actualQf > 0 || $actualSf > 0 || $actualFinal > 0;
        $hasFinalNameInQual = !empty($qualData['has_final_name']);

        $isDttClass = self::isDttClass($dName);
        $isRelayClass = self::isRelayClass($dName);
        $roundCfg = ($isDttClass || $isRelayClass) ? self::resolveRoundModeConfig($classInfo, $cfg) : null;
        $hasConfigurablePrelim = self::shouldHavePreliminary($classInfo, $paidUnits, $cfg);

        $isSingleRoundDistance = $isPemula
            || strpos($dName, 'eliminasi') !== false
            || strpos($dName, 'ptp') !== false
            || strpos($dName, 'point') !== false
            || (($isDttClass || $isRelayClass) && !$hasConfigurablePrelim)
            || strpos($dName, '100m') !== false
            || (!$isDttClass && strpos($dName, '200m') !== false);

        if ($hasPeloton) {
            $qualHeats = (int)($qualData['heats'] ?? 0);
            if ($qualHeats === 0 && $actualFinal > 0 && $actualQf === 0 && $actualSf === 0) {
                $qualHeats = $actualFinal;
                $actualFinal = 0;
                $hasFinalNameInQual = true;
            }
            if (strpos($dName, 'dtt') !== false && $hasFinalNameInQual && $qualHeats <= 1 && $paidUnits > 2) {
                $qualHeats = (int)ceil($paidUnits / 2);
            }
            $source = 'peloton_projected';
        } elseif ($paidUnits <= 0) {
            return [
                'is_empty'          => true,
                'is_pemula'         => $isPemula,
                'is_knockout'       => false,
                'qual_heats'        => 0,
                'qf_heats'          => 0,
                'sf_heats'          => 0,
                'final_heats'       => 0,
                'total_heats'       => 0,
                'round_transitions' => 0,
                'source'            => 'empty',
            ];
        } else {
            $maxLanes = (int)($classInfo['max_lanes'] ?? 0);
            if ($maxLanes <= 0) {
                if (strpos($dName, 'dtt') !== false) $maxLanes = 2;
                elseif (strpos($dName, '1000') !== false) $maxLanes = 8;
                elseif (strpos($dName, 'team sprint') !== false || strpos($dName, 'pair') !== false || strpos($dName, 'relay') !== false) $maxLanes = 4;
                else $maxLanes = 6;
            }
            $is500mSoloInit = (strpos($dName, '500') !== false && strpos($dName, 'pair') === false && strpos($dName, 'team sprint') === false && strpos($dName, 'relay') === false);
            $isRelayInit = (strpos($dName, 'relay') !== false);
            if ($isRelayInit) {
                $qualHeats = (int)ceil($paidUnits / max(1, $maxLanes));
            } elseif ($is500mSoloInit && $paidUnits >= 5 && $paidUnits <= 8) {
                $qualHeats = 2;
            } elseif ($isSingleRoundDistance && strpos($dName, 'dtt') === false && strpos($dName, '200m') === false) {
                $qualHeats = 1;
            } else {
                $qualHeats = (int)ceil($paidUnits / max(1, $maxLanes));
            }
            $source = 'entries_projected';
        }

        $isKnockout = !$isSingleRoundDistance && !$hasFinalNameInQual;
        $is1000m = (strpos($dName, '1000') !== false);
        $is300m = (strpos($dName, '300') !== false);
        $isTeamPair = (strpos($dName, 'pair') !== false || strpos($dName, 'team sprint') !== false);
        $is500mSolo = (strpos($dName, '500') !== false && !$isTeamPair);
        $qfHeats = 0;
        $sfHeats = 0;
        $finalHeats = 0;

        if ($actualQf > 0 || $actualSf > 0 || $actualFinal > 0) {
            $qfHeats = $actualQf;
            $sfHeats = $actualSf;
            $finalHeats = $actualFinal;
            // Jika QF atau SF sudah digenerate namun Final belum, tetap proyeksikan sisa babak menuju Final
            if (!empty($cfg['include_next_rounds']) && $isKnockout) {
                if ($qfHeats > 0 && $sfHeats === 0) $sfHeats = 2;
                if (($qfHeats > 0 || $sfHeats > 0) && $finalHeats === 0) $finalHeats = 1;
            }
            $source = ($finalHeats > 0) ? 'peloton_actual' : 'peloton_projected';
        } elseif ($isKnockout && !empty($cfg['include_next_rounds'])) {
            if (($isDttClass || $isRelayClass) && $hasConfigurablePrelim) {
                // DTT 200m (2 atlet/pair) & Relay (max_lanes tim/race) mode Penyisihan -> Final
                $perHeatCap = $isDttClass
                    ? 2
                    : max(1, (int)($classInfo['max_lanes'] ?? 4) ?: 4);
                $finalUnits = $paidUnits > 0 ? min($paidUnits, (int)$roundCfg['final_quota']) : (int)$roundCfg['final_quota'];
                $finalHeats = max(1, (int)ceil($finalUnits / $perHeatCap));
            } elseif ($is1000m || $is300m || $isTeamPair) {
                // 1000m (>8), 300m (>6), & Team Sprint (Pair): dari Kualifikasi langsung Final (tanpa Semi Final / Perempat Final)
                if ($qualHeats >= 2) {
                    $finalHeats = 1;
                }
            } elseif ($is500mSolo) {
                // 500m: <=4 (1 heat) Final; 5-8 (2 heat) Semi Final -> Final; >8 (>=3 heat) Kualifikasi -> Semi Final -> Final
                if ($qualHeats >= (int)$cfg['sf_min_qual_heats']) {
                    $sfHeats = 2;
                    $finalHeats = 1;
                } elseif ($qualHeats >= (int)$cfg['final_min_qual_heats']) {
                    $finalHeats = 1;
                }
            } elseif ($qualHeats >= (int)$cfg['qf_min_qual_heats']) {
                $qfHeats = 4;
                $sfHeats = 2;
                $finalHeats = 1;
            } elseif ($qualHeats >= (int)$cfg['sf_min_qual_heats']) {
                $sfHeats = 2;
                $finalHeats = 1;
            } elseif ($qualHeats >= (int)$cfg['final_min_qual_heats']) {
                $finalHeats = 1;
            }
        }

        $roundTransitions = ($qfHeats > 0 ? 1 : 0) + ($sfHeats > 0 ? 1 : 0) + ($finalHeats > 0 ? 1 : 0);
        $totalHeats = $qualHeats + $qfHeats + $sfHeats + $finalHeats;

        return [
            'is_empty'          => false,
            'is_pemula'         => $isPemula,
            'is_knockout'       => $isKnockout,
            'qual_heats'        => $qualHeats,
            'qf_heats'          => $qfHeats,
            'sf_heats'          => $sfHeats,
            'final_heats'       => $finalHeats,
            'total_heats'       => $totalHeats,
            'round_transitions' => $roundTransitions,
            'source'            => $source,
        ];
    }

    /**
     * Hitung jadwal lengkap per hari dan per kelas lomba.
     *
     * @param array $classes Daftar kelas dari roll_event_details (beserta distance_name, group_name, roller_name)
     * @param array $pelotonStatsByClass [class_id => ['Kualifikasi' => ['heats' => int, 'has_final_name' => bool], ...]]
     * @param array $paidUnitsByClass [class_id => int]
     * @param array $daySettings ['start_times' => [], 'break_start_times' => [], 'break_end_times' => [], 'pemula_duration' => float]
     * @param array $cfg Config hasil sanitizeConfig()
     */
    public static function calculateSchedule(
        array $classes,
        array $pelotonStatsByClass,
        array $paidUnitsByClass,
        array $daySettings,
        array $cfg
    ): array {
        $startTimes = $daySettings['start_times'] ?? [];
        $breakStartTimes = $daySettings['break_start_times'] ?? [];
        $breakEndTimes = $daySettings['break_end_times'] ?? [];
        $pemulaDurationHours = (float)($daySettings['pemula_duration'] ?? 0);

        $scheduleByDay = [];
        foreach ($classes as $c) {
            $rn = trim((string)($c['race_number'] ?? ''));
            if ($rn === '') continue;
            $dayDigit = (int)substr($rn, 0, 1);
            if ($dayDigit === 0) $dayDigit = 1;
            $scheduleByDay[$dayDigit][] = $c;
        }
        ksort($scheduleByDay);

        $updates = [];
        $byDay = [];

        foreach ($scheduleByDay as $day => $dayClasses) {
            $dayStartTime = !empty($startTimes[$day]) ? (string)$startTimes[$day] : '07:30';
            $currentTimestamp = strtotime('1970-01-01 ' . $dayStartTime);
            if ($currentTimestamp === false) {
                $currentTimestamp = strtotime('1970-01-01 07:30');
            }

            $rawBreakStart = array_key_exists($day, $breakStartTimes) ? trim((string)$breakStartTimes[$day]) : '11:30';
            $rawBreakEnd   = array_key_exists($day, $breakEndTimes) ? trim((string)$breakEndTimes[$day]) : '13:00';
            $breakStartTs = $rawBreakStart !== '' ? (int)strtotime('1970-01-01 ' . $rawBreakStart) : 0;
            $breakEndTs   = $rawBreakEnd !== '' ? (int)strtotime('1970-01-01 ' . $rawBreakEnd) : 0;

            // Urutkan berdasarkan nomor lomba lalu Putri sebelum Putra
            usort($dayClasses, function ($a, $b) {
                $cmp = strnatcmp((string)$a['race_number'], (string)$b['race_number']);
                if ($cmp !== 0) return $cmp;
                $gA = strtolower((string)($a['gender'] ?? ''));
                $gB = strtolower((string)($b['gender'] ?? ''));
                $isPutriA = (strpos($gA, 'pi') !== false || strpos($gA, 'putri') !== false);
                $isPutriB = (strpos($gB, 'pi') !== false || strpos($gB, 'putri') !== false);
                if ($isPutriA && !$isPutriB) return -1;
                if (!$isPutriA && $isPutriB) return 1;
                return 0;
            });

            $blocks = [];
            $blockOrder = [];
            $classPhases = []; // [cid => ['Kualifikasi' => '07:00 - 07:06', ...]]
            $prevSig = null;
            $blockSeq = 0;

            foreach ($dayClasses as $c) {
                $cid = (int)$c['id'];
                $dName = (string)($c['distance_name'] ?? '');
                $rName = (string)($c['roller_name'] ?? '');
                $gName = (string)($c['group_name'] ?? '');
                $isPemula = self::isPemulaTimedBlock($rName, $gName, $dName);

                if ($isPemula && $pemulaDurationHours > 0) {
                    $blockKey = '__PEMULA_BLOCK__';
                    $prevSig = '__PEMULA_BLOCK__';
                } else {
                    // Hanya gabung kelas jarak+kategori yang berurutan/kontigu agar Atur Urutan selalu dihormati
                    $sig = strtolower(trim($dName)) . '||' . strtolower(trim($rName));
                    if ($sig !== $prevSig) {
                        $blockSeq++;
                        $prevSig = $sig;
                    }
                    $blockKey = $blockSeq . '||' . $sig;
                }

                if (!isset($blocks[$blockKey])) {
                    $blocks[$blockKey] = [
                        'is_pemula_timed' => ($blockKey === '__PEMULA_BLOCK__'),
                        'classes'         => [],
                    ];
                    $blockOrder[] = $blockKey;
                }
                $blocks[$blockKey]['classes'][] = $c;
            }

            $daySummary = [
                'day'                  => $day,
                'start_time'           => date('H:i', $currentTimestamp),
                'end_time'             => date('H:i', $currentTimestamp),
                'total_classes'        => 0,
                'total_qual_heats'     => 0,
                'total_qf_heats'       => 0,
                'total_sf_heats'       => 0,
                'total_final_heats'    => 0,
                'total_heats'          => 0,
                'total_verify_minutes' => 0,
                'total_buffer_minutes' => 0,
                'items'                => [],
            ];

            $phaseOrder = ['Kualifikasi', 'Perempat Final', 'Semi Final', 'Final'];
            $phaseBadgeMap = [
                'Kualifikasi'    => 'KUALIFIKASI',
                'Perempat Final' => 'PEREMPAT FINAL',
                'Semi Final'     => 'SEMI FINAL',
                'Final'          => 'FINAL',
            ];
            $phaseShortMap = [
                'Kualifikasi'    => 'Kual',
                'Perempat Final' => 'QF',
                'Semi Final'     => 'SF',
                'Final'          => 'F',
            ];
            $hasPreviousActiveBlock = false;

            foreach ($blockOrder as $blockKey) {
                $blk = $blocks[$blockKey];

                if ($blk['is_pemula_timed']) {
                    if ($hasPreviousActiveBlock) {
                        $currentTimestamp += ((int)$cfg['buf_event'] * 60);
                        $daySummary['total_buffer_minutes'] += (int)$cfg['buf_event'];
                    }
                    $startStr = date('H:i', $currentTimestamp);
                    $currentTimestamp += (int)round($pemulaDurationHours * 3600);
                    $endStr = date('H:i', $currentTimestamp);
                    $pemulaRaceTimeStr = $startStr . ' - ' . $endStr;

                    foreach ($blk['classes'] as $pc) {
                        $pcid = (int)$pc['id'];
                        $pdName = (string)($pc['distance_name'] ?? '');
                        $prName = (string)($pc['roller_name'] ?? '');
                        $pgName = (string)($pc['group_name'] ?? '');
                        $updates[] = ['class_id' => $pcid, 'race_time' => $pemulaRaceTimeStr];
                        $daySummary['total_classes']++;
                        $daySummary['items'][] = [
                            'class_id'        => $pcid,
                            'race_number'     => $pc['race_number'],
                            'distance_name'   => $pdName,
                            'group_name'      => $pc['custom_name'] ?: $pgName,
                            'roller_name'     => $prName,
                            'gender'          => $pc['gender'] ?? '',
                            'category_name'   => $pc['category_name'] ?? '',
                            'label'           => trim($pdName . ' - ' . ($pc['custom_name'] ?: $pgName) . ' (' . ($pc['gender'] ?? '') . ')'),
                            'round_name'      => 'Final',
                            'round_badge'     => 'FINAL',
                            'heats'           => 1,
                            'qual_heats'      => 1,
                            'qf_heats'        => 0,
                            'sf_heats'        => 0,
                            'final_heats'     => 0,
                            'total_heats'     => 1,
                            'min_per_heat'    => 0,
                            'verify_minutes'  => 0,
                            'buffer_minutes'  => 0,
                            'total_minutes'   => (int)round($pemulaDurationHours * 60),
                            'race_time'       => $pemulaRaceTimeStr,
                            'is_pemula_block' => true,
                        ];
                    }
                    $daySummary['end_time'] = $endStr;
                    $hasPreviousActiveBlock = true;
                    continue;
                }

                // Kumpulkan slot fase per kelas dalam blok jarak+kategori ini
                $phaseBuckets = [
                    'Kualifikasi'    => [],
                    'Perempat Final' => [],
                    'Semi Final'     => [],
                    'Final'          => [],
                ];

                foreach ($blk['classes'] as $c) {
                    $cid = (int)$c['id'];
                    $dName = (string)($c['distance_name'] ?? '');
                    $rName = (string)($c['roller_name'] ?? '');
                    $gName = (string)($c['group_name'] ?? '');
                    $isPemula = self::isPemulaTimedBlock($rName, $gName, $dName);
                    $paidUnits = (int)($paidUnitsByClass[$cid] ?? 0);
                    $pelRounds = $pelotonStatsByClass[$cid] ?? [];

                    $proj = self::projectRoundsForClass($c, $pelRounds, $paidUnits, $cfg);
                    if (!empty($proj['is_empty'])) {
                        $updates[] = ['class_id' => $cid, 'race_time' => '-'];
                        continue;
                    }

                    $daySummary['total_classes']++;
                    $daySummary['total_qual_heats'] += $proj['qual_heats'];
                    $daySummary['total_qf_heats'] += $proj['qf_heats'];
                    $daySummary['total_sf_heats'] += $proj['sf_heats'];
                    $daySummary['total_final_heats'] += $proj['final_heats'];
                    $daySummary['total_heats'] += $proj['total_heats'];

                    $minPerHeat = self::resolveMinutesPerHeat($dName, $rName, $isPemula, $cfg);

                    $actualQf = (int)($pelRounds['Perempat Final']['heats'] ?? 0);
                    $actualSf = (int)($pelRounds['Semi Final']['heats'] ?? 0);
                    $actualFinal = (int)($pelRounds['Final']['heats'] ?? 0);

                    if ($actualQf === 0 && $actualSf === 0 && $actualFinal === 0) {
                        $fakeHeats = [];
                        for ($hi = 1; $hi <= max(1, $proj['qual_heats']); $hi++) {
                            $fakeHeats['Heat ' . $hi] = [];
                        }
                        if (!empty($pelRounds['Kualifikasi']['has_final_name'])) {
                            $fakeHeats = ['Final' => []];
                        }
                        $startMeta = self::resolveRaceBookRoundMeta('Kualifikasi', $fakeHeats, [
                            'distance_name'      => $dName,
                            'roller_name'        => $rName,
                            'group_name'         => $gName,
                            'is_pemula'          => $isPemula,
                            'total_participants' => $paidUnits,
                            'total_units'        => $paidUnits,
                            'dtt_mode'           => $c['dtt_mode'] ?? null,
                            'dtt_final_quota'    => $c['dtt_final_quota'] ?? null,
                            'schedule_config'    => $cfg,
                        ]);
                        $startPhase = match ($startMeta['label']) {
                            'FINAL'          => 'Final',
                            'SEMI FINAL'     => 'Semi Final',
                            'PEREMPAT FINAL' => 'Perempat Final',
                            default          => 'Kualifikasi',
                        };
                        if ($proj['qual_heats'] > 0) {
                            $phaseBuckets[$startPhase][] = ['class' => $c, 'heats' => $proj['qual_heats'], 'min_per_heat' => $minPerHeat, 'proj' => $proj];
                        }
                    } else {
                        if ($proj['qual_heats'] > 0) {
                            $phaseBuckets['Kualifikasi'][] = ['class' => $c, 'heats' => $proj['qual_heats'], 'min_per_heat' => $minPerHeat, 'proj' => $proj];
                        }
                    }

                    if ($proj['qf_heats'] > 0) {
                        $phaseBuckets['Perempat Final'][] = ['class' => $c, 'heats' => $proj['qf_heats'], 'min_per_heat' => $minPerHeat, 'proj' => $proj];
                    }
                    if ($proj['sf_heats'] > 0) {
                        $phaseBuckets['Semi Final'][] = ['class' => $c, 'heats' => $proj['sf_heats'], 'min_per_heat' => $minPerHeat, 'proj' => $proj];
                    }
                    if ($proj['final_heats'] > 0) {
                        $phaseBuckets['Final'][] = ['class' => $c, 'heats' => $proj['final_heats'], 'min_per_heat' => $minPerHeat, 'proj' => $proj];
                    }
                }

                $blockHasActivePhase = false;
                $hadPreviousPhaseInBlock = false;

                foreach ($phaseOrder as $phaseName) {
                    $slots = $phaseBuckets[$phaseName];
                    if (empty($slots)) continue;

                    // Buffer antar blok nomor jarak (5 mnt) pada fase pertama blok baru
                    $blockEntryBuffer = 0;
                    if (!$blockHasActivePhase && $hasPreviousActiveBlock) {
                        $blockEntryBuffer = (int)$cfg['buf_event'];
                        $currentTimestamp += ($blockEntryBuffer * 60);
                        $daySummary['total_buffer_minutes'] += $blockEntryBuffer;
                    }

                    // Verifikasi hasil (5 mnt) 1x saat transisi antar fase babak dalam blok yang sama (Kual -> SF -> Final)
                    $phaseVerifyMin = 0;
                    if ($hadPreviousPhaseInBlock && $cfg['verify_mode'] !== 'none') {
                        $phaseVerifyMin = (int)$cfg['verify_minutes'];
                        $currentTimestamp += ($phaseVerifyMin * 60);
                        $daySummary['total_verify_minutes'] += $phaseVerifyMin;
                    }

                    $prevSlotClass = null;
                    foreach ($slots as $slotIdx => $slot) {
                        $c = $slot['class'];
                        $cid = (int)$c['id'];
                        $dName = (string)($c['distance_name'] ?? '');
                        $rName = (string)($c['roller_name'] ?? '');
                        $gName = (string)($c['group_name'] ?? '');
                        $heatsInSlot = (int)$slot['heats'];
                        $minPerHeat = (float)$slot['min_per_heat'];
                        $slotRaceMin = (int)ceil($heatsInSlot * $minPerHeat);

                        $slotBufferMin = 0;
                        if ($prevSlotClass !== null) {
                            $slotBufferMin = (($prevSlotClass['group_name'] ?? '') === $gName && ($prevSlotClass['gender'] ?? '') !== ($c['gender'] ?? ''))
                                ? (int)$cfg['buf_gender']
                                : (int)$cfg['buf_ku'];
                            $currentTimestamp += ($slotBufferMin * 60);
                            $daySummary['total_buffer_minutes'] += $slotBufferMin;
                        }

                        // Mode per_class menambahkan verifikasi untuk nomor tunggal (Eliminasi/PTP/DTT) yang tidak punya transisi fase berikutnya
                        $slotVerifyMin = 0;
                        if ($cfg['verify_mode'] === 'per_class' && !$hadPreviousPhaseInBlock && ($slot['proj']['round_transitions'] ?? 0) === 0) {
                            $slotVerifyMin = (int)$cfg['verify_minutes'];
                        }
                        $totalSlotMin = $slotRaceMin + $slotVerifyMin;
                        $daySummary['total_verify_minutes'] += $slotVerifyMin;

                        if ($breakStartTs > 0 && $breakEndTs > $breakStartTs) {
                            $projectedEnd = $currentTimestamp + ($totalSlotMin * 60);
                            if ($projectedEnd > $breakStartTs && $currentTimestamp < $breakEndTs) {
                                $currentTimestamp = $breakEndTs;
                            }
                        }

                        $startStr = date('H:i', $currentTimestamp);
                        $currentTimestamp += ($totalSlotMin * 60);
                        $endStr = date('H:i', $currentTimestamp);
                        $raceTimeStr = $startStr . ' - ' . $endStr;
                        $daySummary['end_time'] = $endStr;

                        $classPhases[$cid][$phaseName] = ['start' => $startStr, 'range' => $raceTimeStr];

                        $shownVerify = ($slotIdx === 0 ? $phaseVerifyMin : 0) + $slotVerifyMin;
                        $shownBuffer = ($slotIdx === 0 ? $blockEntryBuffer : 0) + $slotBufferMin;

                        $groupLabel = !empty($c['custom_name']) ? $c['custom_name'] : $gName;
                        $daySummary['items'][] = [
                            'class_id'        => $cid,
                            'race_number'     => $c['race_number'],
                            'distance_name'   => $dName,
                            'group_name'      => $groupLabel,
                            'roller_name'     => $rName,
                            'gender'          => $c['gender'] ?? '',
                            'category_name'   => $c['category_name'] ?? '',
                            'label'           => trim($dName . ' - ' . $groupLabel . ' (' . ($c['gender'] ?? '') . ')'),
                            'round_name'      => $phaseName,
                            'round_badge'     => $phaseBadgeMap[$phaseName] ?? strtoupper($phaseName),
                            'heats'           => $heatsInSlot,
                            'qual_heats'      => $phaseName === 'Kualifikasi' ? $heatsInSlot : 0,
                            'qf_heats'        => $phaseName === 'Perempat Final' ? $heatsInSlot : 0,
                            'sf_heats'        => $phaseName === 'Semi Final' ? $heatsInSlot : 0,
                            'final_heats'     => $phaseName === 'Final' ? $heatsInSlot : 0,
                            'total_heats'     => $heatsInSlot,
                            'min_per_heat'    => $minPerHeat,
                            'verify_minutes'  => $shownVerify,
                            'buffer_minutes'  => $shownBuffer,
                            'total_minutes'   => $totalSlotMin,
                            'race_time'       => $raceTimeStr,
                            'is_pemula_block' => false,
                        ];

                        $prevSlotClass = $c;
                    }

                    $blockHasActivePhase = true;
                    $hadPreviousPhaseInBlock = true;
                }

                if ($blockHasActivePhase) {
                    $hasPreviousActiveBlock = true;
                }
            }

            // Susun ringkasan race_time per kelas pada roll_event_details
            foreach ($classPhases as $cid => $pTimes) {
                if (count($pTimes) === 1) {
                    $only = reset($pTimes);
                    $updates[] = ['class_id' => $cid, 'race_time' => $only['range']];
                } else {
                    $parts = [];
                    foreach ($phaseOrder as $pn) {
                        if (isset($pTimes[$pn])) {
                            $parts[] = ($phaseShortMap[$pn] ?? $pn) . ': ' . $pTimes[$pn]['start'];
                        }
                    }
                    $updates[] = ['class_id' => $cid, 'race_time' => implode(' | ', $parts)];
                }
            }

            $byDay[$day] = $daySummary;
        }

        return [
            'updates' => $updates,
            'by_day'  => $byDay,
        ];
    }

    /**
     * Tentukan label babak pada header Race Book / Peloton berdasarkan babak aktif,
     * jumlah seri/heat (1 -> FINAL, 2 -> SEMI FINAL, 3-4 -> PEREMPAT FINAL, >=5 -> PENYISIHAN),
     * serta jenis lomba (time trial / endurance / pemula langsung FINAL).
     */
    public static function resolveRaceBookRoundMeta(string $roundName, array $heatsInRound, array $meta = []): array {
        $rndLower = strtolower(trim($roundName));
        if ($rndLower === 'final') {
            return ['label' => 'FINAL', 'is_direct_final' => true];
        }
        if ($rndLower === 'semi final') {
            return ['label' => 'SEMI FINAL', 'is_direct_final' => false];
        }
        if ($rndLower === 'perempat final') {
            return ['label' => 'PEREMPAT FINAL', 'is_direct_final' => false];
        }

        $heatCount = count($heatsInRound);
        $totalParticipants = 0;
        foreach ($heatsInRound as $members) {
            if (is_array($members)) {
                $totalParticipants += count($members);
            }
        }
        if ($totalParticipants === 0 && !empty($meta['total_participants'])) {
            $totalParticipants = (int)$meta['total_participants'];
        }

        if (isset($heatsInRound['Final']) || isset($heatsInRound['Starting List'])) {
            return ['label' => 'FINAL', 'is_direct_final' => true];
        }

        $raceType = strtolower((string)($meta['race_type'] ?? ''));
        $distLabel = strtolower((string)($meta['distance_name'] ?? $meta['judul'] ?? ''));
        $isDttMeta = self::isDttClass($distLabel) || $raceType === 'time_trial';
        $isRelayMeta = self::isRelayClass($distLabel);
        if (($isDttMeta || $isRelayMeta) && empty($meta['is_pemula'])) {
            $unitCount = $totalParticipants;
            if ($isRelayMeta) {
                if (isset($meta['total_units'])) {
                    $unitCount = (int)$meta['total_units'];
                } elseif (!empty($heatsInRound) && class_exists('\App\Helpers\RollTeamHelper')) {
                    $flatMembers = [];
                    foreach ($heatsInRound as $members) {
                        if (!is_array($members)) continue;
                        foreach ($members as $m) {
                            if (is_array($m)) {
                                if (empty($m['distance_name'])) $m['distance_name'] = $meta['distance_name'] ?? $meta['judul'] ?? 'Relay';
                                $flatMembers[] = $m;
                            }
                        }
                    }
                    if (!empty($flatMembers)) {
                        $quotasArg = is_array($meta['team_quotas'] ?? null) ? $meta['team_quotas'] : null;
                        $unitCount = count(\App\Helpers\RollTeamHelper::groupEntriesByTeam($flatMembers, $quotasArg));
                    }
                }
            }
            $roundInfo = [
                'distance_name'   => $meta['distance_name'] ?? $meta['judul'] ?? '',
                'roller_name'     => $meta['roller_name'] ?? '',
                'group_name'      => $meta['group_name'] ?? '',
                'dtt_mode'        => $meta['dtt_mode'] ?? null,
                'dtt_final_quota' => $meta['dtt_final_quota'] ?? null,
            ];
            $roundEventCfg = is_array($meta['schedule_config'] ?? null) ? $meta['schedule_config'] : [];
            if (self::shouldHavePreliminary($roundInfo, $unitCount, $roundEventCfg)) {
                return ['label' => 'KUALIFIKASI', 'is_direct_final' => false];
            }
            return ['label' => 'FINAL', 'is_direct_final' => ($heatCount <= 1)];
        }

        if (
            !empty($meta['is_pemula'])
            || $raceType === 'time_trial'
            || $raceType === 'endurance'
            || strpos($distLabel, 'relay') !== false
            || strpos($distLabel, 'dtt') !== false
            || strpos($distLabel, 'eliminasi') !== false
            || strpos($distLabel, 'ptp') !== false
            || strpos($distLabel, 'point') !== false
        ) {
            return ['label' => 'FINAL', 'is_direct_final' => ($heatCount <= 1)];
        }

        $isTeamSprint = (strpos($distLabel, 'pair') !== false || strpos($distLabel, 'team sprint') !== false);

        // Team Sprint / Pair (> 1 heat): selalu KUALIFIKASI -> Final (bukan Perempat Final / Semi Final)
        if ($isTeamSprint) {
            return $heatCount <= 1
                ? ['label' => 'FINAL', 'is_direct_final' => true]
                : ['label' => 'KUALIFIKASI', 'is_direct_final' => false];
        }

        // 500m individu: <= 4 FINAL, 5-8 SEMI FINAL, > 8 KUALIFIKASI
        if (!$isTeamSprint && strpos($distLabel, '500') !== false) {
            if ($totalParticipants > 0) {
                if ($totalParticipants <= 4) {
                    return ['label' => 'FINAL', 'is_direct_final' => ($heatCount <= 1)];
                }
                if ($totalParticipants <= 8) {
                    return ['label' => 'SEMI FINAL', 'is_direct_final' => false];
                }
                return ['label' => 'KUALIFIKASI', 'is_direct_final' => false];
            }
            if ($heatCount <= 1) return ['label' => 'FINAL', 'is_direct_final' => true];
            if ($heatCount === 2) return ['label' => 'SEMI FINAL', 'is_direct_final' => false];
            return ['label' => 'KUALIFIKASI', 'is_direct_final' => false];
        }

        // 300m: <= 6 peserta -> FINAL, > 6 peserta -> KUALIFIKASI
        if (strpos($distLabel, '300') !== false) {
            if ($totalParticipants > 0) {
                return $totalParticipants <= 6
                    ? ['label' => 'FINAL', 'is_direct_final' => ($heatCount <= 1)]
                    : ['label' => 'KUALIFIKASI', 'is_direct_final' => false];
            }
            return $heatCount <= 1
                ? ['label' => 'FINAL', 'is_direct_final' => true]
                : ['label' => 'KUALIFIKASI', 'is_direct_final' => false];
        }

        // 1000m hanya ada 2 kondisi: <= 8 peserta -> FINAL, > 8 peserta -> KUALIFIKASI (langsung ke Final, tanpa SF/QF)
        if (strpos($distLabel, '1000') !== false) {
            if ($totalParticipants > 0) {
                return $totalParticipants <= 8
                    ? ['label' => 'FINAL', 'is_direct_final' => ($heatCount <= 1)]
                    : ['label' => 'KUALIFIKASI', 'is_direct_final' => false];
            }
            return $heatCount <= 1
                ? ['label' => 'FINAL', 'is_direct_final' => true]
                : ['label' => 'KUALIFIKASI', 'is_direct_final' => false];
        }

        if ($heatCount <= 1) {
            return ['label' => 'FINAL', 'is_direct_final' => true];
        }

        if ($heatCount === 2) {
            return ['label' => 'SEMI FINAL', 'is_direct_final' => false];
        }
        if ($heatCount <= 4) {
            return ['label' => 'PEREMPAT FINAL', 'is_direct_final' => false];
        }

        return ['label' => 'KUALIFIKASI', 'is_direct_final' => false];
    }

    /**
     * Tentukan default babak lanjutan, kuota lolos, dan aturan kelolosan pada halaman Input Hasil (results/index.php)
     * sesuai protokol TD (DTT 200m mode penyisihan -> top N ke Final, 300m -> 6, 500m -> 8 ke SF / win 1,2 ke final, 1000m -> 8).
     */
    /**
     * Susun pair Final DTT dari peringkat terlambat ke tercepat dalam urutan (8,7), (6,5), (4,3), (2,1).
     * Input harus terurut tercepat lebih dulu [rank1, rank2, ..., rankN].
     *
     * @return array<int, array> Map nomor heat (1-based) => daftar item pair-nya
     */
    public static function orderDttKnockoutHeats(array $rankedGroups, int $perHeat = 2): array {
        if (empty($rankedGroups)) {
            return [];
        }
        $cap = max(1, $perHeat);
        $chunks = array_reverse(array_map('array_reverse', array_chunk(array_values($rankedGroups), $cap)));
        $heats = [];
        foreach ($chunks as $idx => $pair) {
            $heats[$idx + 1] = $pair;
        }
        return $heats;
    }

    public static function resolveDefaultAdvancement(
        string $currentRound,
        string $distanceName,
        array $heatsData = [],
        array $classInfo = [],
        array $eventCfg = []
    ): array {
        $rndLower = strtolower(trim($currentRound));
        $dist = strtolower(trim($distanceName));
        $is500Solo = (strpos($dist, '500') !== false && strpos($dist, 'pair') === false && strpos($dist, 'team sprint') === false && strpos($dist, 'relay') === false);
        $isTeamPair = (strpos($dist, 'pair') !== false || strpos($dist, 'team sprint') !== false);

        if (self::isConfigurableRoundClass($distanceName) && $rndLower === 'kualifikasi') {
            if (empty($classInfo['distance_name'])) {
                $classInfo['distance_name'] = $distanceName;
            }
            $roundCfg = self::resolveRoundModeConfig($classInfo, $eventCfg);
            return [
                'next_round' => 'Final',
                'count'      => (int)$roundCfg['final_quota'],
                'rule'       => 'overall',
            ];
        }

        if ($rndLower === 'perempat final') {
            return ['next_round' => 'Semi Final', 'count' => 8, 'rule' => 'overall'];
        }
        if ($rndLower === 'semi final' || $rndLower === 'final') {
            return [
                'next_round' => 'Final',
                'count'      => ($is500Solo || $isTeamPair || self::isRelayClass($distanceName)) ? 4 : 6,
                'rule'       => 'per_heat',
            ];
        }

        if (strpos($dist, '1000') !== false) {
            return ['next_round' => 'Final', 'count' => 8, 'rule' => 'overall'];
        }
        if (strpos($dist, '300') !== false) {
            return ['next_round' => 'Final', 'count' => 6, 'rule' => 'overall'];
        }

        $totalParticipants = 0;
        foreach ($heatsData as $members) {
            if (is_array($members)) $totalParticipants += count($members);
        }

        if ($is500Solo) {
            if (($totalParticipants > 0 && $totalParticipants <= 8) || ($totalParticipants === 0 && count($heatsData) <= 2)) {
                return ['next_round' => 'Final', 'count' => 4, 'rule' => 'per_heat'];
            }
            return ['next_round' => 'Semi Final', 'count' => 8, 'rule' => 'overall'];
        }

        if ($isTeamPair) {
            $heatsCnt = count($heatsData);
            return [
                'next_round' => 'Final',
                'count'      => 4,
                'rule'       => ($heatsCnt === 2 && $totalParticipants >= 16) ? 'per_heat' : 'overall',
            ];
        }

        return [
            'next_round' => count($heatsData) <= 2 ? 'Final' : 'Semi Final',
            'count'      => count($heatsData) <= 2 ? 4 : 8,
            'rule'       => 'overall',
        ];
    }

    /**
     * Tentukan default pilihan babak lanjutan pada halaman Input Hasil (results/index.php).
     */
    public static function resolveDefaultNextRound(string $currentRound, string $distanceName, array $heatsData = []): string {
        return self::resolveDefaultAdvancement($currentRound, $distanceName, $heatsData)['next_round'];
    }

    /**
     * Urutkan daftar halaman Race Book per hari berdasarkan blok jarak+kategori lalu urutan fase babak:
     * Kualifikasi -> Perempat Final -> Semi Final -> Final (agar yang masih Kualifikasi selalu di depan Semi/Final).
     */
    public static function sortRaceBookEntriesForDay(array $dayFullBook, bool $mergePemula = true): array {
        $blockOrder = [];
        $rankMap = [
            'KUALIFIKASI'    => 1,
            'PEREMPAT FINAL' => 2,
            'SEMI FINAL'     => 3,
            'FINAL'          => 4,
        ];

        // Urutkan lebih dulu menurut nomor lomba lalu Putri-sebelum-Putra agar pengelompokan blok kontigu persis mengikuti Atur Urutan & Jadwal
        $orderedEntries = [];
        foreach ($dayFullBook as $cid => $data) {
            $meta = $data['meta'] ?? [];
            $orderedEntries[] = [
                'cid'        => $cid,
                'data'       => $data,
                'race_no'    => (string)($meta['nomor'] ?? ''),
                'raw_gender' => strtolower((string)($meta['raw_gender'] ?? '')),
            ];
        }
        usort($orderedEntries, static function ($a, $b) {
            $cmpNo = strnatcmp($a['race_no'], $b['race_no']);
            if ($cmpNo !== 0) return $cmpNo;
            $isPiA = (strpos($a['raw_gender'], 'pi') !== false || strpos($a['raw_gender'], 'putri') !== false);
            $isPiB = (strpos($b['raw_gender'], 'pi') !== false || strpos($b['raw_gender'], 'putri') !== false);
            if ($isPiA && !$isPiB) return -1;
            if (!$isPiA && $isPiB) return 1;
            return 0;
        });

        $items = [];
        $prevSig = null;
        $blockSeq = 0;
        foreach ($orderedEntries as $entry) {
            $cid = $entry['cid'];
            $data = $entry['data'];
            $meta = $data['meta'] ?? [];
            $dKey = strtolower(trim((string)($meta['distance_name'] ?? '')));
            $rKey = strtolower(trim((string)($meta['roller_name'] ?? '')));
            $isSplitPemula = !$mergePemula && (
                !empty($meta['is_pemula_class'])
                || self::isPemulaTimedBlock(
                    (string)($meta['roller_name'] ?? ''),
                    (string)($meta['group_name'] ?? ''),
                    (string)($meta['distance_name'] ?? '')
                )
            );
            if ($mergePemula && !empty($meta['is_pemula'])) {
                $blockKey = '__PEMULA_BLOCK__';
                $prevSig = '__PEMULA_BLOCK__';
            } elseif ($isSplitPemula) {
                // Pisah sesuai jadwal: jaga tiap kelas Pemula terurut langsung menurut No. Lomba + gender
                $blockKey = '__PEMULA_SPLIT__||' . (string)$cid;
                $prevSig = '__PEMULA_SPLIT__';
            } else {
                $sig = $dKey . '||' . $rKey;
                if ($sig !== $prevSig) {
                    $blockSeq++;
                    $prevSig = $sig;
                }
                $blockKey = $blockSeq . '||' . $sig;
            }

            $raceNo = $entry['race_no'];
            if (!isset($blockOrder[$blockKey])) {
                $blockOrder[$blockKey] = $raceNo;
            } elseif (strnatcmp($raceNo, $blockOrder[$blockKey]) < 0) {
                $blockOrder[$blockKey] = $raceNo;
            }

            $rounds = $data['rounds'] ?? [];
            $logicalOrder = ['Kualifikasi', 'Perempat Final', 'Semi Final', 'Final'];
            $activeRoundName = 'Kualifikasi';
            $activeHeats = [];
            foreach ($logicalOrder as $lr) {
                if (isset($rounds[$lr])) {
                    $activeRoundName = $lr;
                    $activeHeats = $rounds[$lr];
                    break;
                }
            }
            if (empty($activeHeats) && !empty($rounds)) {
                $firstK = array_key_first($rounds);
                $activeRoundName = (string)$firstK;
                $activeHeats = $rounds[$firstK];
            }

            $roundMeta = self::resolveRaceBookRoundMeta($activeRoundName, $activeHeats, $meta);
            $phaseRank = $rankMap[$roundMeta['label']] ?? 4;

            $items[] = [
                'cid'        => $cid,
                'data'       => $data,
                'block_key'  => $blockKey,
                'phase_rank' => $phaseRank,
                'race_no'    => $raceNo,
                'raw_gender' => $entry['raw_gender'],
            ];
        }

        usort($items, function ($a, $b) use ($blockOrder) {
            if ($a['block_key'] !== $b['block_key']) {
                $cmpBlock = strnatcmp((string)$blockOrder[$a['block_key']], (string)$blockOrder[$b['block_key']]);
                if ($cmpBlock !== 0) {
                    return $cmpBlock;
                }
            }
            if ($a['phase_rank'] !== $b['phase_rank']) {
                return $a['phase_rank'] <=> $b['phase_rank'];
            }
            $cmpNo = strnatcmp($a['race_no'], $b['race_no']);
            if ($cmpNo !== 0) return $cmpNo;
            $isPiA = (strpos($a['raw_gender'], 'pi') !== false || strpos($a['raw_gender'], 'putri') !== false);
            $isPiB = (strpos($b['raw_gender'], 'pi') !== false || strpos($b['raw_gender'], 'putri') !== false);
            if ($isPiA && !$isPiB) return -1;
            if (!$isPiA && $isPiB) return 1;
            return 0;
        });

        $sorted = [];
        foreach ($items as $it) {
            $sorted[$it['cid']] = $it['data'];
        }
        return $sorted;
    }

    /**
     * Ambil baris jadwal tersusun per fase babak untuk satu hari dari schedule_timeline_json,
     * menggabungkan blok Pemula timed menjadi satu baris ringkasan bila perlu.
     */
    public static function buildDisplayTimelineForDay(int $day, ?string $timelineJson, array $athleteCountsByClass = [], bool $mergePemula = true): ?array {
        if (empty($timelineJson)) return null;
        $decoded = json_decode($timelineJson, true);
        if (!is_array($decoded) || empty($decoded['by_day'])) return null;

        $dayItems = null;
        foreach ($decoded['by_day'] as $k => $dObj) {
            if ((int)($dObj['day'] ?? $k) === $day && !empty($dObj['items'])) {
                $dayItems = $dObj['items'];
                break;
            }
        }
        if (empty($dayItems)) return null;

        $rows = [];
        $pemulaBuf = [];
        $flushPemula = function () use (&$pemulaBuf, &$rows, $athleteCountsByClass) {
            if (empty($pemulaBuf)) return;
            $races = []; $dists = []; $kus = []; $genders = [];
            $heatsSum = 0; $athletesSum = 0;
            foreach ($pemulaBuf as $p) {
                if (!empty($p['race_number'])) $races[] = $p['race_number'];
                if (!empty($p['distance_name'])) $dists[] = $p['distance_name'];
                if (!empty($p['group_name'])) $kus[] = $p['group_name'];
                $gStr = (string)($p['gender'] ?? '');
                if (stripos($gStr, 'putra') !== false || stripos($gStr, 'pa') !== false) $genders[] = 'Putra';
                elseif (stripos($gStr, 'putri') !== false || stripos($gStr, 'pi') !== false) $genders[] = 'Putri';
                elseif ($gStr !== '') $genders[] = $gStr;
                $heatsSum += (int)($p['heats'] ?? 1);
                $athletesSum += (int)($athleteCountsByClass[(int)($p['class_id'] ?? 0)] ?? 0);
            }
            $rows[] = [
                'class_id'        => 0,
                'race_time'       => $pemulaBuf[0]['race_time'] ?? '-',
                'heats'           => $heatsSum,
                'race_number'     => implode(' & ', array_unique($races)),
                'distance_name'   => implode(' & ', array_unique($dists)),
                'group_name'      => implode(', ', array_unique($kus)),
                'roller_name'     => 'PEMULA',
                'gender'          => implode(' & ', array_unique($genders)),
                'round_badge'     => 'FINAL',
                'category_name'   => '',
                'total_athletes'  => $athletesSum,
                'is_pemula_block' => true,
            ];
            $pemulaBuf = [];
        };

        foreach ($dayItems as $it) {
            if ($mergePemula && !empty($it['is_pemula_block'])) {
                $pemulaBuf[] = $it;
                continue;
            }
            $flushPemula();
            $cid = (int)($it['class_id'] ?? 0);
            $it['total_athletes'] = (int)($athleteCountsByClass[$cid] ?? ($it['total_athletes'] ?? 0));
            if (!$mergePemula) {
                $it['is_pemula_block'] = false;
            }
            $rows[] = $it;
        }
        $flushPemula();

        return $rows;
    }

    /**
     * Kelompokkan kelas lomba per hari dan nomor lomba untuk UI Atur Urutan & Pindah Hari.
     */
    public static function groupClassesForReorder(array $classes): array {
        $byDay = [];
        foreach ($classes as $c) {
            $rn = trim((string)($c['race_number'] ?? ''));
            if ($rn === '') continue;
            $dayDigit = (int)substr($rn, 0, 1);
            if ($dayDigit <= 0) $dayDigit = 1;

            $groupKey = $dayDigit . '||' . $rn
                . '||' . (int)($c['skate_class_id'] ?? 0)
                . '||' . (int)($c['distance_id'] ?? 0)
                . '||' . (int)($c['age_group_id'] ?? 0)
                . '||' . (string)($c['category_name'] ?? '');

            if (!isset($byDay[$dayDigit][$groupKey])) {
                $byDay[$dayDigit][$groupKey] = [
                    'day'            => $dayDigit,
                    'race_number'    => $rn,
                    'skate_class_id' => (int)($c['skate_class_id'] ?? 0),
                    'distance_name'  => (string)($c['distance_name'] ?? ($c['distance'] ?? '-')),
                    'group_name'     => (string)(!empty($c['custom_name']) ? $c['custom_name'] : ($c['group_name'] ?? '-')),
                    'roller_name'    => (string)($c['roller_name'] ?? '-'),
                    'category_name'  => (string)($c['category_name'] ?? ''),
                    'class_ids'      => [],
                    'genders'        => [],
                    'total_athletes' => 0,
                    'total_heats'    => 0,
                ];
            }

            $byDay[$dayDigit][$groupKey]['class_ids'][] = (int)$c['id'];
            $g = (string)($c['gender'] ?? '');
            $gLabel = stripos($g, 'putra') !== false || strtoupper($g) === 'PA' ? 'Pa' : (stripos($g, 'putri') !== false || strtoupper($g) === 'PI' ? 'Pi' : $g);
            if ($gLabel !== '' && !in_array($gLabel, $byDay[$dayDigit][$groupKey]['genders'], true)) {
                $byDay[$dayDigit][$groupKey]['genders'][] = $gLabel;
            }
            $byDay[$dayDigit][$groupKey]['total_athletes'] += (int)($c['total_athletes'] ?? 0);
            $byDay[$dayDigit][$groupKey]['total_heats'] += (int)($c['total_heats'] ?? 0);
        }

        ksort($byDay);
        foreach ($byDay as $day => $groups) {
            $list = array_values($groups);
            usort($list, fn($a, $b) => strnatcmp((string)$a['race_number'], (string)$b['race_number']));
            $byDay[$day] = $list;
        }
        return $byDay;
    }

    /**
     * Validasi & sanitasi payload perubahan nomor lomba agar hanya kelas milik event yang diupdate.
     *
     * @return array<int, string> [class_id => sanitized_race_number]
     */
    public static function validateRaceNumberUpdates(array $existingClassIds, array $assignments): array {
        $allowed = array_flip(array_map('intval', $existingClassIds));
        $updates = [];
        foreach ($assignments as $row) {
            if (!is_array($row)) continue;
            $rawNum = preg_replace('/[^A-Za-z0-9_-]+/', '', trim((string)($row['race_number'] ?? '')));
            $rawNum = substr((string)$rawNum, 0, 20);
            if ($rawNum === '') continue;

            $cids = [];
            if (!empty($row['class_ids']) && is_array($row['class_ids'])) {
                $cids = $row['class_ids'];
            } elseif (isset($row['class_id'])) {
                $cids = [$row['class_id']];
            }
            foreach ($cids as $cid) {
                $intCid = (int)$cid;
                if ($intCid > 0 && isset($allowed[$intCid])) {
                    $updates[$intCid] = $rawNum;
                }
            }
        }
        return $updates;
    }
}
