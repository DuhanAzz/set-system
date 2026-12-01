<?php

namespace App\Helpers;

use App\Roll\Controllers\Admin\RollPelotonController;
use PDO;

class RollRefereeHelper {

    /**
     * Susun rekapitulasi jumlah atlet, tim, mekanisme babak, dan estimasi seri per nomor lomba.
     */
    public static function buildRaceClassParticipantSummary($db, int $eventId, array $filters = []): array {
        if ($eventId <= 0) {
            return ['event' => null, 'classes' => [], 'categories' => [], 'totals' => []];
        }

        $stmtEvt = $db->prepare("SELECT * FROM roll_events WHERE id = ? LIMIT 1");
        $stmtEvt->execute([$eventId]);
        $event = $stmtEvt->fetch(PDO::FETCH_ASSOC);
        if (!$event) {
            return ['event' => null, 'classes' => [], 'categories' => [], 'totals' => []];
        }

        $teamQuotas = RollTeamHelper::extractQuotas($event);
        $eventSchedConfig = RollScheduleHelper::extractEventScheduleConfig($event['schedule_timeline_json'] ?? null);
        RollScheduleHelper::ensureDttColumns($db);

        $stmtCls = $db->prepare("
            SELECT ed.id as class_id, ed.race_number, ed.race_time, ed.category_name, ed.custom_name,
                   ed.gender, ed.max_lanes, ed.result_status, ed.dtt_mode, ed.dtt_final_quota,
                   d.distance_name, a.group_name, a.min_year,
                   sc.id as skate_class_id, sc.class_name as skate_class
            FROM roll_event_details ed
            LEFT JOIN roll_ref_distances d ON ed.distance_id = d.id
            LEFT JOIN roll_ref_age_groups a ON ed.age_group_id = a.id
            LEFT JOIN roll_ref_skate_classes sc ON ed.skate_class_id = sc.id
            WHERE ed.event_id = ?
            ORDER BY sc.id ASC, CAST(ed.race_number AS UNSIGNED) ASC, ed.race_number ASC, a.min_year ASC, ed.gender ASC, ed.id ASC
        ");
        $stmtCls->execute([$eventId]);
        $classRows = $stmtCls->fetchAll(PDO::FETCH_ASSOC);

        $stmtEnt = $db->prepare("
            SELECT e.id as entry_id, e.race_class_id, e.skater_id, e.team_name, e.team_role,
                   e.team_group_id, e.created_at, e.is_manual, e.manual_invoice_code,
                   s.gender as skater_gender, s.club_id as skater_club_id,
                   COALESCE(e.club_id, s.club_id) as owner_club_id,
                   d.distance_name,
                   COALESCE(
                       CASE WHEN e.is_manual = 1 AND e.manual_invoice_code IS NOT NULL AND e.manual_invoice_code != '' THEN mpay.status ELSE pay.status END,
                       'Unpaid'
                   ) as payment_status
            FROM roll_entries e
            JOIN roll_skaters s ON e.skater_id = s.id
            LEFT JOIN roll_event_details ed ON e.race_class_id = ed.id
            LEFT JOIN roll_ref_distances d ON ed.distance_id = d.id
            LEFT JOIN roll_payments pay ON pay.club_id = s.club_id AND pay.event_id = e.event_id AND (e.is_manual = 0 OR e.is_manual IS NULL)
            LEFT JOIN roll_manual_payments mpay ON mpay.invoice_code = e.manual_invoice_code AND e.is_manual = 1
            WHERE e.event_id = ?
            ORDER BY e.id ASC
        ");
        $stmtEnt->execute([$eventId]);
        $allEntries = $stmtEnt->fetchAll(PDO::FETCH_ASSOC);

        $entriesByClass = [];
        foreach ($allEntries as $ent) {
            $cid = (int)($ent['race_class_id'] ?? 0);
            if ($cid > 0) {
                $entriesByClass[$cid][] = $ent;
            }
        }

        $pelotonHeatsByClass = [];
        try {
            $stmtPel = $db->prepare("
                SELECT race_class_id, COUNT(DISTINCT heat_name) as heat_count, COUNT(*) as peloton_entries
                FROM roll_pelotons
                WHERE event_id = ?
                GROUP BY race_class_id
            ");
            $stmtPel->execute([$eventId]);
            foreach ($stmtPel->fetchAll(PDO::FETCH_ASSOC) as $pr) {
                $pelotonHeatsByClass[(int)$pr['race_class_id']] = [
                    'heat_count' => (int)$pr['heat_count'],
                    'peloton_entries' => (int)$pr['peloton_entries'],
                ];
            }
        } catch (\Throwable $e) {}

        $scope = ($filters['scope'] ?? 'paid') === 'all' ? 'all' : 'paid';
        $catFilter = trim((string)($filters['category'] ?? 'ALL'));
        $statusFilter = trim((string)($filters['status'] ?? 'all'));
        $searchFilter = mb_strtolower(trim((string)($filters['search'] ?? '')));

        $categoriesSet = [];
        $summaryRows = [];
        $totals = [
            'total_classes' => 0,
            'empty_classes' => 0,
            'low_classes' => 0,
            'direct_final_classes' => 0,
            'heat_classes' => 0,
            'estimated_heats' => 0,
            'paid_entries' => 0,
            'unpaid_entries' => 0,
            'paid_athletes_unique' => 0,
            'all_athletes_unique' => 0,
            'paid_teams' => 0,
            'unpaid_teams' => 0,
        ];

        $paidSkatersSet = [];
        $allSkatersSet = [];

        foreach ($classRows as $cls) {
            $cid = (int)$cls['class_id'];
            $catLabel = trim((string)($cls['skate_class'] ?: 'Lainnya'));
            $categoriesSet[$catLabel] = true;

            $distName = trim((string)($cls['distance_name'] ?? ''));
            $teamType = RollTeamHelper::classifyDistance($distName);
            $isTeam = ($teamType !== null);

            $clsEntries = $entriesByClass[$cid] ?? [];
            $paidRows = [];
            $unpaidRows = [];
            $paidPa = 0;
            $paidPi = 0;
            $paidClubs = [];

            foreach ($clsEntries as $ent) {
                $isPaid = ($ent['payment_status'] === 'Paid');
                $allSkatersSet[(int)$ent['skater_id']] = true;
                if ($isPaid) {
                    $paidRows[] = $ent;
                    $paidSkatersSet[(int)$ent['skater_id']] = true;
                    $g = strtoupper(trim((string)($ent['skater_gender'] ?? '')));
                    if (in_array($g, ['M', 'MALE', 'L', 'PUTRA', 'PA'], true)) $paidPa++;
                    elseif (in_array($g, ['F', 'FEMALE', 'P', 'PUTRI', 'PI'], true)) $paidPi++;
                    if (!empty($ent['owner_club_id'])) {
                        $paidClubs[(int)$ent['owner_club_id']] = true;
                    }
                } else {
                    $unpaidRows[] = $ent;
                }
            }

            $paidCount = count($paidRows);
            $unpaidCount = count($unpaidRows);
            $totalCount = $paidCount + $unpaidCount;

            $paidTeamsCount = $isTeam ? count(RollTeamHelper::groupEntriesByTeam($paidRows, $teamQuotas)) : 0;
            $unpaidTeamsCount = $isTeam ? count(RollTeamHelper::groupEntriesByTeam($unpaidRows, $teamQuotas)) : 0;
            $totalTeamsCount = $paidTeamsCount + $unpaidTeamsCount;

            $activeUnitCount = $isTeam
                ? ($scope === 'all' ? $totalTeamsCount : $paidTeamsCount)
                : ($scope === 'all' ? $totalCount : $paidCount);

            $mechInfo = RollPelotonController::getMechanism($distName, $catLabel, [
                'class_info' => [
                    'distance_name'   => $distName,
                    'roller_name'     => $catLabel,
                    'group_name'      => $cls['group_name'] ?? '',
                    'dtt_mode'        => $cls['dtt_mode'] ?? null,
                    'dtt_final_quota' => $cls['dtt_final_quota'] ?? null,
                ],
                'event_cfg'  => $eventSchedConfig,
                'paid_units' => $activeUnitCount,
            ]);
            $maxLanes = ((int)$cls['max_lanes'] > 0)
                ? (int)$cls['max_lanes']
                : RollPelotonController::getDefaultMaxLanes($distName, $catLabel);

            if ($activeUnitCount <= 0) {
                $estimatedHeats = 0;
                $tmStatus = 'empty';
                $tmStatusLabel = 'Kosong (0)';
            } else {
                $dLower = strtolower($distName);
                $isRelayDist = (strpos($dLower, 'relay') !== false);
                $isDttDist = RollScheduleHelper::isDttClass($distName);
                $is500Solo = (strpos($dLower, '500') !== false && strpos($dLower, 'pair') === false && strpos($dLower, 'team sprint') === false && !$isRelayDist);
                if ($isRelayDist) {
                    $estimatedHeats = (int)ceil($activeUnitCount / max(1, $maxLanes));
                } elseif ($mechInfo['mechanism'] === 'starting_list') {
                    $estimatedHeats = 1;
                } elseif ($is500Solo && $activeUnitCount >= 5 && $activeUnitCount <= 8) {
                    $estimatedHeats = 2;
                } else {
                    $estimatedHeats = (int)ceil($activeUnitCount / max(1, $maxLanes));
                }

                $isLow = $isTeam ? ($activeUnitCount < 2) : ($activeUnitCount <= 3);
                if ($isLow) {
                    $tmStatus = 'low';
                    $tmStatusLabel = $isTeam ? 'Minim (<2 Tim)' : 'Minim (<=3)';
                } elseif ($estimatedHeats <= 1 || $mechInfo['mechanism'] === 'starting_list') {
                    $tmStatus = 'direct_final';
                    $tmStatusLabel = ($isRelayDist && $estimatedHeats > 1)
                        ? ($estimatedHeats . ' Seri Final')
                        : 'Langsung Final';
                } elseif ($isDttDist || $isRelayDist) {
                    $tmStatus = 'heat';
                    $roundCfgRow = RollScheduleHelper::resolveRoundModeConfig($cls, $eventSchedConfig);
                    $tmStatusLabel = $isDttDist
                        ? ($estimatedHeats . ' Pair Kualifikasi → Final (Top ' . (int)$roundCfgRow['final_quota'] . ')')
                        : ($estimatedHeats . ' Seri Kualifikasi → Final (Top ' . (int)$roundCfgRow['final_quota'] . ' Tim)');
                } else {
                    $tmStatus = 'heat';
                    $tmStatusLabel = $estimatedHeats . ' Seri Heat';
                }
            }

            // Terapkan filter
            if ($catFilter !== '' && $catFilter !== 'ALL' && strcasecmp($catFilter, $catLabel) !== 0) {
                continue;
            }
            if ($statusFilter !== '' && $statusFilter !== 'all' && $tmStatus !== $statusFilter) {
                continue;
            }

            $kuLabel = trim((string)($cls['custom_name'] ?: ($cls['group_name'] ?? '-')));
            if ($searchFilter !== '') {
                $haystack = mb_strtolower(implode(' ', [
                    $cls['race_number'] ?? '',
                    $catLabel,
                    $distName,
                    $kuLabel,
                    $cls['gender'] ?? '',
                    $cls['category_name'] ?? '',
                ]));
                if (strpos($haystack, $searchFilter) === false) {
                    continue;
                }
            }

            $pelStats = $pelotonHeatsByClass[$cid] ?? ['heat_count' => 0, 'peloton_entries' => 0];

            $row = [
                'class_id' => $cid,
                'race_number' => trim((string)($cls['race_number'] ?? '')),
                'race_time' => trim((string)($cls['race_time'] ?? '')),
                'skate_class' => $catLabel,
                'category_name' => trim((string)($cls['category_name'] ?? '')),
                'distance_name' => $distName,
                'group_name' => $kuLabel,
                'gender' => trim((string)($cls['gender'] ?? '')),
                'result_status' => trim((string)($cls['result_status'] ?? 'Draft')),
                'is_eksebisi' => (($cls['category_name'] ?? '') === 'EKSEBISI'),
                'is_team' => $isTeam,
                'team_type' => $teamType,
                'max_lanes' => $maxLanes,
                'mechanism' => $mechInfo['mechanism'],
                'race_type' => $mechInfo['race_type'],
                'paid_entries' => $paidCount,
                'unpaid_entries' => $unpaidCount,
                'total_entries' => $totalCount,
                'paid_pa' => $paidPa,
                'paid_pi' => $paidPi,
                'paid_clubs' => count($paidClubs),
                'paid_teams' => $paidTeamsCount,
                'unpaid_teams' => $unpaidTeamsCount,
                'total_teams' => $totalTeamsCount,
                'active_count' => $activeUnitCount,
                'estimated_heats' => $estimatedHeats,
                'generated_heats' => $pelStats['heat_count'],
                'tm_status' => $tmStatus,
                'tm_status_label' => $tmStatusLabel,
            ];

            $summaryRows[] = $row;

            $totals['total_classes']++;
            if ($tmStatus === 'empty') $totals['empty_classes']++;
            elseif ($tmStatus === 'low') $totals['low_classes']++;
            elseif ($tmStatus === 'direct_final') $totals['direct_final_classes']++;
            elseif ($tmStatus === 'heat') $totals['heat_classes']++;

            $totals['estimated_heats'] += $estimatedHeats;
            $totals['paid_entries'] += $paidCount;
            $totals['unpaid_entries'] += $unpaidCount;
            $totals['paid_teams'] += $paidTeamsCount;
            $totals['unpaid_teams'] += $unpaidTeamsCount;
        }

        $totals['paid_athletes_unique'] = count($paidSkatersSet);
        $totals['all_athletes_unique'] = count($allSkatersSet);

        return [
            'event' => $event,
            'classes' => $summaryRows,
            'categories' => array_keys($categoriesSet),
            'totals' => $totals,
        ];
    }

    /**
     * Siapkan data lembar kerja operasional Wasit & Juri (Call Room, Blanko Juri, & Form DQ).
     */
    public static function buildRefereeWorksheetData($db, int $eventId, array $filters = []): array {
        $summary = self::buildRaceClassParticipantSummary($db, $eventId, [
            'category' => $filters['category'] ?? 'ALL',
            'scope' => 'paid',
            'search' => $filters['search'] ?? '',
        ]);
        $event = $summary['event'];
        if (!$event) {
            return ['event' => null, 'races' => [], 'dq_rules' => []];
        }

        $targetClassId = (int)($filters['race_class_id'] ?? 0);
        $teamQuotas = RollTeamHelper::extractQuotas($event);

        $eventBibLookup = RollTeamHelper::buildEventBibLookup($db, (int)$eventId);

        // Ambil peloton yang sudah digenerate (jika ada)
        $pelotonsByClass = [];
        try {
            $stmtP = $db->prepare("
                SELECT p.race_class_id, p.round, p.heat_name, p.start_grid, p.skater_id,
                       s.skater_name, s.gender as skater_gender, e.id as entry_id, e.bib_number, e.team_name, e.team_role, e.team_group_id, e.created_at,
                       c.club_name
                FROM roll_pelotons p
                JOIN roll_skaters s ON p.skater_id = s.id
                LEFT JOIN roll_clubs c ON s.club_id = c.id
                LEFT JOIN roll_entries e ON e.skater_id = p.skater_id AND e.race_class_id = p.race_class_id AND e.event_id = p.event_id
                WHERE p.event_id = ?
                ORDER BY CASE p.round WHEN 'Kualifikasi' THEN 1 WHEN 'Perempat Final' THEN 2 WHEN 'Semi Final' THEN 3 ELSE 4 END ASC, p.heat_name ASC, p.start_grid ASC, s.skater_name ASC
            ");
            $stmtP->execute([$eventId]);
            foreach ($stmtP->fetchAll(PDO::FETCH_ASSOC) as $pr) {
                $prBib = RollTeamHelper::resolveBibFromLookup($pr, $eventBibLookup);
                if ($prBib !== '') $pr['bib_number'] = $prBib;
                $cid = (int)$pr['race_class_id'];
                $pelotonsByClass[$cid][] = $pr;
            }
        } catch (\Throwable $e) {}

        // Fallback ke entri lunas apabila suatu kelas belum di-generate ke roll_pelotons
        $paidByClass = [];
        try {
            $stmtE = $db->prepare("
                SELECT e.id as entry_id, e.race_class_id, e.skater_id, e.bib_number, e.team_name, e.team_role, e.team_group_id, e.created_at,
                       s.skater_name, s.gender as skater_gender, c.club_name, d.distance_name
                FROM roll_entries e
                JOIN roll_skaters s ON e.skater_id = s.id
                LEFT JOIN roll_clubs c ON s.club_id = c.id
                LEFT JOIN roll_event_details ed ON e.race_class_id = ed.id
                LEFT JOIN roll_ref_distances d ON ed.distance_id = d.id
                LEFT JOIN roll_payments pay ON pay.club_id = s.club_id AND pay.event_id = e.event_id AND (e.is_manual = 0 OR e.is_manual IS NULL)
                LEFT JOIN roll_manual_payments mpay ON mpay.invoice_code = e.manual_invoice_code AND e.is_manual = 1
                WHERE e.event_id = ? AND (pay.status = 'Paid' OR mpay.status = 'Paid')
                ORDER BY e.id ASC, s.skater_name ASC
            ");
            $stmtE->execute([$eventId]);
            foreach ($stmtE->fetchAll(PDO::FETCH_ASSOC) as $er) {
                $erBib = RollTeamHelper::resolveBibFromLookup($er, $eventBibLookup);
                if ($erBib !== '') $er['bib_number'] = $erBib;
                $paidByClass[(int)$er['race_class_id']][] = $er;
            }
        } catch (\Throwable $e) {}

        $races = [];
        foreach ($summary['classes'] as $cls) {
            $cid = (int)$cls['class_id'];
            if ($targetClassId > 0 && $cid !== $targetClassId) continue;
            if ((int)$cls['paid_entries'] <= 0) continue;

            $distLower = strtolower($cls['distance_name']);
            if ($cls['is_team']) {
                $sheetType = 'team';
            } elseif (strpos($distLower, 'eliminasi') !== false) {
                $sheetType = 'eliminasi';
            } elseif (strpos($distLower, 'ptp') !== false || strpos($distLower, 'point') !== false) {
                $sheetType = 'ptp';
            } elseif ($cls['race_type'] === 'time_trial' || strpos($distLower, 'itt') !== false || strpos($distLower, 'dtt') !== false) {
                $sheetType = 'time_trial';
            } else {
                $sheetType = 'sprint';
            }

            $heats = [];
            if (!empty($pelotonsByClass[$cid])) {
                foreach ($pelotonsByClass[$cid] as $row) {
                    $hKey = trim((string)$row['round']) . ' — ' . trim((string)$row['heat_name']);
                    $heats[$hKey][] = $row;
                }
            } else {
                $rawPaid = $paidByClass[$cid] ?? [];
                if ($cls['is_team']) {
                    $heats['Daftar Tim Resmi'][] = $rawPaid; // disatukan per tim di bawah
                } else {
                    foreach ($rawPaid as $idx => $row) {
                        $row['start_grid'] = $idx + 1;
                        $heats['Starting List (Belum Seeding Heat)'][] = $row;
                    }
                }
            }

            // Untuk beregu, kelompokkan ulang per tim agar anggota inti & cadangan tampil berdampingan
            if ($cls['is_team']) {
                $teamHeats = [];
                foreach ($heats as $hLabel => $rows) {
                    $flat = (isset($rows[0]) && is_array($rows[0]) && isset($rows[0][0])) ? $rows[0] : $rows;
                    foreach ($flat as &$fr) {
                        $fr['distance_name'] = $cls['distance_name'];
                        $fr['race_class_id'] = $cid;
                    }
                    unset($fr);
                    $teamHeats[$hLabel] = RollTeamHelper::groupEntriesByTeam($flat, $teamQuotas);
                }
                $heats = $teamHeats;
            }

            $races[] = [
                'class' => $cls,
                'sheet_type' => $sheetType,
                'is_seeded' => !empty($pelotonsByClass[$cid]),
                'heats' => $heats,
            ];
        }

        $dqRules = [];
        try {
            $dqRules = $db->query("SELECT kode_dq, deskripsi FROM roll_dq_rules ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {}
        if (empty($dqRules)) {
            $dqRules = [
                ['kode_dq' => 'DQ-FS', 'deskripsi' => 'False Start (2x Start Curi / Pelanggaran Start)'],
                ['kode_dq' => 'DQ-IMP', 'deskripsi' => 'Impeding / Menghalangi Lawan Secara Sengaja'],
                ['kode_dq' => 'DQ-CUT', 'deskripsi' => 'Track Cutting / Keluar Lintasan Dalam Mengambil Keuntungan'],
                ['kode_dq' => 'DQ-RLY', 'deskripsi' => 'Pelanggaran Zona Pergantian Relay / Tag Zone'],
                ['kode_dq' => 'DQ-EQP', 'deskripsi' => 'Perlengkapan Keselamatan Tidak Lengkap / Tidak Memenuhi Syarat'],
            ];
        }

        return [
            'event' => $event,
            'races' => $races,
            'dq_rules' => $dqRules,
        ];
    }

    /**
     * Siapkan header, baris data, dan baris total untuk ekspor CSV / Excel rekap nomor lomba wasit.
     */
    public static function buildExportTable(array $summary): array {
        $headers = [
            'No', 'No. Race', 'Kategori', 'Nomor Lomba / Jarak', 'Kelompok Umur', 'Gender',
            'Jenis', 'Atlet Paid', 'Atlet Pending/Unpaid', 'Total Atlet',
            'Tim Paid', 'Tim Pending/Unpaid', 'Pa (Paid)', 'Pi (Paid)',
            'Klub (Paid)', 'Max/Seri', 'Mekanisme', 'Estimasi Seri', 'Seri Ter-generate',
            'Status TM', 'Jadwal'
        ];

        $rows = [];
        $no = 1;
        foreach ($summary['classes'] ?? [] as $row) {
            $rows[] = [
                $no++,
                $row['race_number'] !== '' ? ('R' . str_pad($row['race_number'], 3, '0', STR_PAD_LEFT)) : '-',
                $row['skate_class'],
                $row['distance_name'],
                $row['group_name'],
                $row['gender'],
                $row['is_team'] ? 'Beregu' : 'Individu',
                (int)$row['paid_entries'],
                (int)$row['unpaid_entries'],
                (int)$row['total_entries'],
                $row['is_team'] ? (int)$row['paid_teams'] : 0,
                $row['is_team'] ? (int)$row['unpaid_teams'] : 0,
                (int)$row['paid_pa'],
                (int)$row['paid_pi'],
                (int)$row['paid_clubs'],
                (int)$row['max_lanes'],
                $row['mechanism'] === 'starting_list' ? 'Starting List' : 'Heat',
                (int)$row['estimated_heats'],
                (int)$row['generated_heats'],
                $row['tm_status_label'],
                $row['race_time'] !== '' ? $row['race_time'] : '-',
            ];
        }

        $totals = $summary['totals'] ?? [];
        $totalRow = [
            '', 'TOTAL', count($rows) . ' Nomor', '', '', '', '',
            (int)($totals['paid_entries'] ?? 0),
            (int)($totals['unpaid_entries'] ?? 0),
            (int)($totals['paid_entries'] ?? 0) + (int)($totals['unpaid_entries'] ?? 0),
            (int)($totals['paid_teams'] ?? 0),
            (int)($totals['unpaid_teams'] ?? 0),
            '', '', '', '', '',
            (int)($totals['estimated_heats'] ?? 0),
            '', '', ''
        ];

        return ['headers' => $headers, 'rows' => $rows, 'total_row' => $totalRow];
    }

    /**
     * Render SpreadsheetML (.xls) agar kolom, angka, dan border selalu rapi di Excel Windows/Mac.
     */
    public static function renderExcelSpreadsheetXml(array $summary): string {
        $table = self::buildExportTable($summary);
        $eventName = htmlspecialchars((string)($summary['event']['event_name'] ?? 'Event'), ENT_XML1, 'UTF-8');
        $colWidths = [35, 65, 80, 175, 85, 65, 65, 70, 95, 70, 65, 95, 60, 60, 65, 60, 85, 80, 90, 120, 75];
        $numericCols = [0, 7, 8, 9, 10, 11, 12, 13, 14, 15, 17, 18];

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<?mso-application progid="Excel.Sheet"?>' . "\n"
            . '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"' . "\n"
            . ' xmlns:o="urn:schemas-microsoft-com:office:office"' . "\n"
            . ' xmlns:x="urn:schemas-microsoft-com:office:excel"' . "\n"
            . ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">' . "\n"
            . ' <Styles>' . "\n"
            . '  <Style ss:ID="Default" ss:Name="Normal"><Alignment ss:Vertical="Center"/><Font ss:FontName="Calibri" ss:Size="10"/></Style>' . "\n"
            . '  <Style ss:ID="sTitle"><Font ss:FontName="Calibri" ss:Size="13" ss:Bold="1"/><Alignment ss:Vertical="Center"/></Style>' . "\n"
            . '  <Style ss:ID="sHeader"><Font ss:FontName="Calibri" ss:Size="10" ss:Color="#FFFFFF" ss:Bold="1"/><Interior ss:Color="#0F172A" ss:Pattern="Solid"/><Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#334155"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#334155"/></Borders></Style>' . "\n"
            . '  <Style ss:ID="sCell"><Alignment ss:Vertical="Center"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/></Borders></Style>' . "\n"
            . '  <Style ss:ID="sNum"><Alignment ss:Horizontal="Center" ss:Vertical="Center"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/></Borders></Style>' . "\n"
            . '  <Style ss:ID="sTotal"><Font ss:FontName="Calibri" ss:Size="10" ss:Bold="1"/><Interior ss:Color="#E2E8F0" ss:Pattern="Solid"/><Alignment ss:Horizontal="Center" ss:Vertical="Center"/><Borders><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="2" ss:Color="#0F172A"/><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="2" ss:Color="#0F172A"/></Borders></Style>' . "\n"
            . ' </Styles>' . "\n"
            . ' <Worksheet ss:Name="Rekap Nomor Lomba">' . "\n"
            . '  <Table>' . "\n";

        foreach ($colWidths as $w) {
            $xml .= '   <Column ss:Width="' . $w . '"/>' . "\n";
        }
        $xml .= '   <Row ss:Height="24"><Cell ss:MergeAcross="20" ss:StyleID="sTitle"><Data ss:Type="String">REKAP PESERTA PER NOMOR LOMBA - ' . $eventName . '</Data></Cell></Row>' . "\n";

        $xml .= '   <Row ss:Height="26">' . "\n";
        foreach ($table['headers'] as $h) {
            $xml .= '    <Cell ss:StyleID="sHeader"><Data ss:Type="String">' . htmlspecialchars((string)$h, ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        }
        $xml .= '   </Row>' . "\n";

        foreach ($table['rows'] as $r) {
            $xml .= '   <Row ss:Height="20">' . "\n";
            foreach ($r as $idx => $val) {
                $isNum = in_array($idx, $numericCols, true) && is_numeric($val);
                $type = $isNum ? 'Number' : 'String';
                $style = $isNum ? 'sNum' : 'sCell';
                $xml .= '    <Cell ss:StyleID="' . $style . '"><Data ss:Type="' . $type . '">' . htmlspecialchars((string)$val, ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
            }
            $xml .= '   </Row>' . "\n";
        }

        $xml .= '   <Row ss:Height="22">' . "\n";
        foreach ($table['total_row'] as $idx => $val) {
            $type = ($val !== '' && is_numeric($val)) ? 'Number' : 'String';
            $xml .= '    <Cell ss:StyleID="sTotal"><Data ss:Type="' . $type . '">' . htmlspecialchars((string)$val, ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        }
        $xml .= '   </Row>' . "\n"
            . '  </Table>' . "\n"
            . ' </Worksheet>' . "\n"
            . '</Workbook>' . "\n";

        return $xml;
    }
}
