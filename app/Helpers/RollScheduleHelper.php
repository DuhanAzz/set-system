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

        return $def;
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

        $isSingleRoundDistance = $isPemula
            || strpos($dName, 'relay') !== false
            || strpos($dName, 'eliminasi') !== false
            || strpos($dName, 'ptp') !== false
            || strpos($dName, 'point') !== false
            || strpos($dName, 'dtt') !== false
            || strpos($dName, '100m') !== false
            || strpos($dName, '200m') !== false;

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
        $is500mSolo = (strpos($dName, '500') !== false && strpos($dName, 'pair') === false && strpos($dName, 'team sprint') === false);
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
            if ($is1000m || $is300m) {
                // 1000m (>8) & 300m (>6): dari Kualifikasi langsung Final (tanpa Semi Final / Perempat Final)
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
            if (empty($startTimes[$day])) continue;

            $currentTimestamp = strtotime('1970-01-01 ' . $startTimes[$day]);
            if ($currentTimestamp === false) continue;

            $breakStartTs = !empty($breakStartTimes[$day]) ? (int)strtotime('1970-01-01 ' . $breakStartTimes[$day]) : 0;
            $breakEndTs   = !empty($breakEndTimes[$day]) ? (int)strtotime('1970-01-01 ' . $breakEndTimes[$day]) : 0;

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

            $pemulaBlockAssigned = false;
            $pemulaRaceTimeStr = '';
            $prevNonPemula = null;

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

            foreach ($dayClasses as $c) {
                $cid = (int)$c['id'];
                $dName = (string)($c['distance_name'] ?? '');
                $rName = (string)($c['roller_name'] ?? '');
                $gName = (string)($c['group_name'] ?? '');
                $isPemula = self::isPemulaTimedBlock($rName, $gName, $dName);

                if ($isPemula && $pemulaDurationHours > 0) {
                    if (!$pemulaBlockAssigned) {
                        $startStr = date('H:i', $currentTimestamp);
                        $currentTimestamp += (int)round($pemulaDurationHours * 3600);
                        $endStr = date('H:i', $currentTimestamp);
                        $pemulaRaceTimeStr = $startStr . ' - ' . $endStr;
                        $pemulaBlockAssigned = true;
                    }
                    $updates[] = ['class_id' => $cid, 'race_time' => $pemulaRaceTimeStr];
                    $daySummary['total_classes']++;
                    $daySummary['items'][] = [
                        'class_id'       => $cid,
                        'race_number'    => $c['race_number'],
                        'label'          => trim($dName . ' - ' . ($c['custom_name'] ?: $gName) . ' (' . $c['gender'] . ')'),
                        'roller_name'    => $rName,
                        'race_time'      => $pemulaRaceTimeStr,
                        'qual_heats'     => 1,
                        'qf_heats'       => 0,
                        'sf_heats'       => 0,
                        'final_heats'    => 0,
                        'total_heats'    => 1,
                        'min_per_heat'   => 0,
                        'verify_minutes' => 0,
                        'buffer_minutes' => 0,
                        'total_minutes'  => (int)round($pemulaDurationHours * 60),
                        'is_pemula_block'=> true,
                    ];
                    $daySummary['end_time'] = date('H:i', $currentTimestamp);
                    continue;
                }

                $proj = self::projectRoundsForClass(
                    $c,
                    $pelotonStatsByClass[$cid] ?? [],
                    (int)($paidUnitsByClass[$cid] ?? 0),
                    $cfg
                );

                if (!empty($proj['is_empty'])) {
                    $updates[] = ['class_id' => $cid, 'race_time' => '-'];
                    $daySummary['items'][] = [
                        'class_id'        => $cid,
                        'race_number'     => $c['race_number'],
                        'label'           => trim($dName . ' - ' . ($c['custom_name'] ?: $gName) . ' (' . $c['gender'] . ')') . ' [Kosong]',
                        'roller_name'     => $rName,
                        'race_time'       => '-',
                        'qual_heats'      => 0,
                        'qf_heats'        => 0,
                        'sf_heats'        => 0,
                        'final_heats'     => 0,
                        'total_heats'     => 0,
                        'min_per_heat'    => 0,
                        'verify_minutes'  => 0,
                        'buffer_minutes'  => 0,
                        'total_minutes'   => 0,
                        'is_pemula_block' => false,
                    ];
                    continue;
                }

                $bufferMinutes = 0;
                if ($prevNonPemula !== null || $pemulaBlockAssigned) {
                    $bufferMinutes = (int)$cfg['buf_event'];
                    if (
                        $prevNonPemula !== null
                        && ($prevNonPemula['distance_name'] ?? '') === $dName
                        && ($prevNonPemula['roller_name'] ?? '') === $rName
                    ) {
                        if (($prevNonPemula['gender'] ?? '') !== ($c['gender'] ?? '')) {
                            $bufferMinutes = (int)$cfg['buf_gender'];
                        } elseif (($prevNonPemula['group_name'] ?? '') !== $gName) {
                            $bufferMinutes = (int)$cfg['buf_ku'];
                        }
                    }
                    $currentTimestamp += ($bufferMinutes * 60);
                }

                $minPerHeat = self::resolveMinutesPerHeat($dName, $rName, $isPemula, $cfg);
                $raceMinutes = (int)ceil($proj['total_heats'] * $minPerHeat);

                $verifyMinutes = 0;
                if ($cfg['verify_mode'] === 'once_per_knockout') {
                    $verifyMinutes = ($proj['round_transitions'] > 0) ? (int)$cfg['verify_minutes'] : 0;
                } elseif ($cfg['verify_mode'] === 'per_round_transition') {
                    $verifyMinutes = $proj['round_transitions'] * (int)$cfg['verify_minutes'];
                } elseif ($cfg['verify_mode'] === 'per_class') {
                    $roundsCount = max(1, $proj['round_transitions']);
                    $verifyMinutes = $roundsCount * (int)$cfg['verify_minutes'];
                }

                $totalMinutes = $raceMinutes + $verifyMinutes;

                if ($breakStartTs > 0 && $breakEndTs > $breakStartTs) {
                    $projectedEnd = $currentTimestamp + ($totalMinutes * 60);
                    if ($projectedEnd > $breakStartTs && $currentTimestamp < $breakEndTs) {
                        $currentTimestamp = $breakEndTs;
                    }
                }

                $startStr = date('H:i', $currentTimestamp);
                $currentTimestamp += ($totalMinutes * 60);
                $endStr = date('H:i', $currentTimestamp);
                $raceTimeStr = $startStr . ' - ' . $endStr;

                $updates[] = ['class_id' => $cid, 'race_time' => $raceTimeStr];

                $daySummary['total_classes']++;
                $daySummary['total_qual_heats'] += $proj['qual_heats'];
                $daySummary['total_qf_heats'] += $proj['qf_heats'];
                $daySummary['total_sf_heats'] += $proj['sf_heats'];
                $daySummary['total_final_heats'] += $proj['final_heats'];
                $daySummary['total_heats'] += $proj['total_heats'];
                $daySummary['total_verify_minutes'] += $verifyMinutes;
                $daySummary['total_buffer_minutes'] += $bufferMinutes;
                $daySummary['end_time'] = $endStr;

                $daySummary['items'][] = [
                    'class_id'        => $cid,
                    'race_number'     => $c['race_number'],
                    'label'           => trim($dName . ' - ' . ($c['custom_name'] ?: $gName) . ' (' . $c['gender'] . ')'),
                    'roller_name'     => $rName,
                    'race_time'       => $raceTimeStr,
                    'qual_heats'      => $proj['qual_heats'],
                    'qf_heats'        => $proj['qf_heats'],
                    'sf_heats'        => $proj['sf_heats'],
                    'final_heats'     => $proj['final_heats'],
                    'total_heats'     => $proj['total_heats'],
                    'min_per_heat'    => $minPerHeat,
                    'verify_minutes'  => $verifyMinutes,
                    'buffer_minutes'  => $bufferMinutes,
                    'total_minutes'   => $totalMinutes,
                    'is_pemula_block' => false,
                ];

                $prevNonPemula = $c;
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

        if (isset($heatsInRound['Final']) || isset($heatsInRound['Starting List'])) {
            return ['label' => 'FINAL', 'is_direct_final' => true];
        }

        $raceType = strtolower((string)($meta['race_type'] ?? ''));
        $distLabel = strtolower((string)($meta['distance_name'] ?? $meta['judul'] ?? ''));
        if (!empty($meta['is_pemula']) || $raceType === 'time_trial' || $raceType === 'endurance' || strpos($distLabel, 'relay') !== false) {
            return ['label' => 'FINAL', 'is_direct_final' => ($heatCount <= 1)];
        }

        $isTeamSprint = (strpos($distLabel, 'pair') !== false || strpos($distLabel, 'team sprint') !== false);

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
     * sesuai protokol TD (300m -> 6 best time to final, 500m -> 8 to SF / win 1,2 to final, 1000m -> 8 best time to final).
     */
    public static function resolveDefaultAdvancement(string $currentRound, string $distanceName, array $heatsData = []): array {
        $rndLower = strtolower(trim($currentRound));
        $dist = strtolower(trim($distanceName));
        $is500Solo = (strpos($dist, '500') !== false && strpos($dist, 'pair') === false && strpos($dist, 'team sprint') === false && strpos($dist, 'relay') === false);
        $isTeamPair = (strpos($dist, 'pair') !== false || strpos($dist, 'team sprint') !== false);

        if ($rndLower === 'perempat final') {
            return ['next_round' => 'Semi Final', 'count' => 8, 'rule' => 'overall'];
        }
        if ($rndLower === 'semi final' || $rndLower === 'final') {
            return [
                'next_round' => 'Final',
                'count'      => ($is500Solo || $isTeamPair) ? 4 : 6,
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
}
