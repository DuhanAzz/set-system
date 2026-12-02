<?php

namespace App\Roll\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use PDO;

class RollExportController extends Controller {

    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            header("Location: " . getenv('APP_URL') . "/roll/login");
            exit;
        }
    }

    public function index() {
        $db = Database::getInstance()->getConnection();
        $eventId = $_SESSION['roll_admin_active_event_id'] ?? 0;

        if ($eventId == 0) {
            $_SESSION['flash_message'] = "Pilih Event terlebih dahulu!";
            $_SESSION['flash_type'] = "warning";
            header("Location: " . getenv('APP_URL') . "/roll/admin/dashboard");
            exit;
        }

        $stmtCats = $db->prepare("
            SELECT DISTINCT sc.class_name 
            FROM roll_event_details ed 
            JOIN roll_ref_skate_classes sc ON ed.skate_class_id = sc.id 
            WHERE ed.event_id = ? 
            ORDER BY sc.class_name
        ");
        $stmtCats->execute([$eventId]);
        $categories = $stmtCats->fetchAll(PDO::FETCH_COLUMN);

        return $this->view('roll/admin/export/index', [
            'eventId' => $eventId,
            'categories' => $categories
        ]);
    }

    /**
     * Format label babak uppercase ke bentuk slug nama file (mis. 'Semi Final' -> 'Semi_Final').
     */
    private static function formatRoundSlug(string $roundUpper): string {
        return str_replace(' ', '_', ucwords(strtolower(trim($roundUpper))));
    }

    private static function normalizeExportGender(string $gender): string {
        $g = strtolower(trim($gender));
        if (in_array($g, ['pa', 'putra', 'm', 'male', 'l', 'man'], true)) return 'Putra';
        if (in_array($g, ['pi', 'putri', 'f', 'female', 'p', 'woman'], true)) return 'Putri';
        return $gender !== '' ? ucwords(strtolower($gender)) : 'Campuran';
    }

    /**
     * Susun dataset ekspor CSV hardware & Master Reference agar 100% sinkron dengan Race Book,
     * afiliasi user (antar provinsi), cadangan tim, Pemula blok, dan mode DTT/Relay.
     *
     * @return array<int, array{
     *   race_number: string,
     *   round_display: string,
     *   round_upper: string,
     *   filename: string,
     *   info_title: string,
     *   has_peloton: bool,
     *   rows: array<int, array{bib: string, time: string, heat: string, name: string, club: string}>
     * }>
     */
    public static function assembleHardwareUnitsFromRaw(
        array $classes,
        array $pelotonRows,
        array $paidTeamEntriesByClass,
        array $paidUnitsByClass,
        array $eventCtx
    ): array {
        $partType = (string)($eventCtx['participation_type'] ?? 'club');
        $eventCfg = is_array($eventCtx['schedule_config'] ?? null)
            ? $eventCtx['schedule_config']
            : \App\Helpers\RollScheduleHelper::defaultConfig();
        $teamQuotas = is_array($eventCtx['team_quotas'] ?? null)
            ? $eventCtx['team_quotas']
            : \App\Helpers\RollTeamHelper::getDefaultQuotas();

        // Kelompokkan peloton per class_id -> round -> heat
        $pelByClass = [];
        foreach ($pelotonRows as $pr) {
            $cid = (int)($pr['race_class_id'] ?? 0);
            if ($cid <= 0) continue;
            $rnd = trim((string)($pr['round'] ?? '')) ?: 'Kualifikasi';
            $heat = trim((string)($pr['heat_name'] ?? '')) ?: 'Starting List';
            $pelByClass[$cid][$rnd][$heat][] = $pr;
        }

        // Kelompokkan unit ekspor (Pemula non-300m digabung per hari + jarak + gender seperti Race Book)
        $units = [];
        foreach ($classes as $cls) {
            $cid = (int)($cls['id'] ?? 0);
            if ($cid <= 0) continue;
            $distName = (string)($cls['distance_name'] ?? '');
            $rollerName = (string)($cls['class_name'] ?? $cls['roller_name'] ?? '');
            $groupRaw = !empty($cls['custom_name']) ? (string)$cls['custom_name'] : (string)($cls['group_name'] ?? '');
            $genderDisplay = self::normalizeExportGender((string)($cls['gender'] ?? ''));
            $raceNum = trim((string)($cls['race_number'] ?? ''));
            $dayDigit = (int)substr($raceNum, 0, 1);
            if ($dayDigit <= 0) $dayDigit = 1;
            $isPemulaBlock = \App\Helpers\RollScheduleHelper::isPemulaTimedBlock($rollerName, $groupRaw, $distName);

            $unitKey = $isPemulaBlock
                ? ($dayDigit . '_PEMULA_' . strtolower(trim($distName)) . '_' . strtoupper($genderDisplay))
                : ('CLS_' . $cid);

            if (!isset($units[$unitKey])) {
                $units[$unitKey] = [
                    'day_digit'      => $dayDigit,
                    'is_pemula'      => $isPemulaBlock,
                    'distance_name'  => $distName,
                    'roller_name'    => $rollerName ?: 'Umum',
                    'gender_raw'     => (string)($cls['gender'] ?? ''),
                    'gender_display' => $genderDisplay,
                    'is_eksebisi'    => (($cls['category_name'] ?? '') === 'EKSEBISI'),
                    'dtt_mode'       => $cls['dtt_mode'] ?? null,
                    'dtt_final_quota'=> $cls['dtt_final_quota'] ?? null,
                    'first_class'    => $cls,
                    'class_ids'      => [],
                    'race_numbers'   => [],
                    'group_names'    => [],
                    'paid_units'     => 0,
                ];
            }

            $units[$unitKey]['class_ids'][] = $cid;
            if ($raceNum !== '' && !in_array($raceNum, $units[$unitKey]['race_numbers'], true)) {
                $units[$unitKey]['race_numbers'][] = $raceNum;
            }
            if ($groupRaw !== '' && !in_array($groupRaw, $units[$unitKey]['group_names'], true)) {
                $units[$unitKey]['group_names'][] = $groupRaw;
            }
            $units[$unitKey]['paid_units'] += (int)($paidUnitsByClass[$cid] ?? 0);
        }

        $roundOrder = ['Kualifikasi' => 1, 'Perempat Final' => 2, 'Semi Final' => 3, 'Final' => 4];
        $phaseRankMap = ['KUALIFIKASI' => 1, 'PEREMPAT FINAL' => 2, 'SEMI FINAL' => 3, 'FINAL' => 4];
        $blockOrder = [];
        $items = [];
        $usedFilenames = [];

        foreach ($units as $unit) {
            $distName = $unit['distance_name'];
            $rollerName = $unit['roller_name'];
            $isTeamRace = (\App\Helpers\RollTeamHelper::classifyDistance($distName) !== null);
            $teamQuota = $isTeamRace
                ? \App\Helpers\RollTeamHelper::getQuotaForDistance($distName, $teamQuotas)
                : ['inti' => 1, 'cadangan' => 0, 'max' => 1];

            $paddedRaces = array_map(
                static fn($rn) => 'R' . str_pad((string)$rn, 3, '0', STR_PAD_LEFT),
                $unit['race_numbers'] ?: ['000']
            );
            $firstRaceNo = (string)($unit['race_numbers'][0] ?? '');
            $raceNoCol = !empty($unit['race_numbers']) ? implode(', ', $unit['race_numbers']) : '-';
            $raceHeaderPrefix = $unit['is_pemula'] && count($unit['race_numbers']) > 1
                ? ('R' . implode('_', $unit['race_numbers']))
                : $paddedRaces[0];
            $raceTitlePrefix = implode(', ', $paddedRaces);
            $groupsStr = implode(', ', $unit['group_names']);

            // Kumpulkan peloton per round untuk seluruh class_id dalam unit ini
            $roundsHeats = [];
            foreach ($unit['class_ids'] as $cid) {
                if (empty($pelByClass[$cid])) continue;
                foreach ($pelByClass[$cid] as $rnd => $heats) {
                    foreach ($heats as $hName => $members) {
                        foreach ($members as $m) {
                            $m['club_name'] = \App\Helpers\RollTeamHelper::resolveEntryAffiliation($m, $partType);
                            $roundsHeats[$rnd][$hName][] = $m;
                        }
                    }
                }
            }

            $hasPeloton = !empty($roundsHeats);
            if ($hasPeloton) {
                uksort($roundsHeats, static function ($a, $b) use ($roundOrder) {
                    $oa = $roundOrder[$a] ?? 9;
                    $ob = $roundOrder[$b] ?? 9;
                    return $oa <=> $ob;
                });
            } else {
                // Belum digenerate peloton -> proyeksikan babak dari config sistem (untuk Master Reference Sheet 1)
                $proj = \App\Helpers\RollScheduleHelper::projectRoundsForClass(
                    $unit['first_class'],
                    [],
                    $unit['paid_units'],
                    $eventCfg
                );
                if (!empty($proj['is_knockout'])) {
                    $roundsHeats['Kualifikasi'] = [];
                    if ((int)($proj['qf_heats'] ?? 0) > 0) $roundsHeats['Perempat Final'] = [];
                    if ((int)($proj['sf_heats'] ?? 0) > 0) $roundsHeats['Semi Final'] = [];
                    if ((int)($proj['final_heats'] ?? 0) > 0) $roundsHeats['Final'] = [];
                } else {
                    $roundsHeats['Final'] = [];
                }
            }

            $blockKey = $unit['day_digit'] . '||' . ($unit['is_pemula']
                ? '__PEMULA_BLOCK__'
                : (strtolower(trim($distName)) . '||' . strtolower(trim($rollerName))));
            if (!isset($blockOrder[$blockKey]) || strnatcmp($firstRaceNo, $blockOrder[$blockKey]) < 0) {
                $blockOrder[$blockKey] = $firstRaceNo;
            }

            $fullRaceTitle = $raceTitlePrefix
                . ' - ' . $distName
                . ($groupsStr !== '' ? ' - ' . $groupsStr : '')
                . ' - ' . $unit['gender_display']
                . ' | Kategori: ' . $rollerName;

            foreach ($roundsHeats as $structRound => $heatsMap) {
                if ($hasPeloton && $isTeamRace) {
                    foreach ($unit['class_ids'] as $cid) {
                        $paidList = $paidTeamEntriesByClass[$cid] ?? [];
                        if (!empty($paidList)) {
                            $heatsMap = \App\Helpers\RollTeamHelper::attachMissingReservesToHeats($heatsMap, $paidList, $teamQuotas);
                        }
                    }
                }

                $roundMeta = \App\Helpers\RollScheduleHelper::resolveRaceBookRoundMeta($structRound, $heatsMap, [
                    'distance_name'      => $distName,
                    'roller_name'        => $rollerName,
                    'group_name'         => $groupsStr,
                    'is_pemula'          => $unit['is_pemula'],
                    'dtt_mode'           => $unit['dtt_mode'],
                    'dtt_final_quota'    => $unit['dtt_final_quota'],
                    'schedule_config'    => $eventCfg,
                    'total_participants' => $unit['paid_units'],
                    'total_units'        => $unit['paid_units'],
                ]);
                $roundUpper = $roundMeta['label'];
                $roundSlug = self::formatRoundSlug($roundUpper);
                $roundDisplay = ucwords(strtolower($roundUpper));

                // Susun nama file aman & sinkron antara ZIP CSV dan Sheet 1 Master Reference
                $labelParts = [$raceHeaderPrefix, $rollerName, $distName];
                if (!$unit['is_pemula'] && $groupsStr !== '') {
                    $labelParts[] = $groupsStr;
                }
                $labelParts[] = $unit['gender_display'];
                if ($unit['is_eksebisi']) {
                    $labelParts[] = 'Eksebisi';
                }
                $labelParts[] = $roundSlug;

                $rawFilename = preg_replace('/[^A-Za-z0-9]+/', '_', implode('_', $labelParts));
                $baseName = trim((string)$rawFilename, '_');
                $safeFilename = $baseName . '.csv';
                if (isset($usedFilenames[$safeFilename])) {
                    $safeFilename = $baseName . '_' . trim((string)preg_replace('/[^A-Za-z0-9]+/', '_', $structRound), '_') . '.csv';
                }
                $usedFilenames[$safeFilename] = true;

                // Susun baris atlet (termasuk seluruh anggota tim & [CADANGAN])
                $exportRows = [];
                if ($hasPeloton) {
                    foreach ($heatsMap as $heatName => $members) {
                        if ($isTeamRace) {
                            $teamGroups = \App\Helpers\RollTeamHelper::groupEntriesByTeam($members, $teamQuotas);
                            foreach ($teamGroups as $tg) {
                                $tNameDisplay = (!empty($tg['display_name']) && $tg['display_name'] !== 'Tanpa Tim' && $tg['display_name'] !== '-')
                                    ? $tg['display_name']
                                    : '';
                                foreach ($tg['members'] as $mIdx => $m) {
                                    $isReserve = \App\Helpers\RollTeamHelper::isReserveMember($m, $mIdx, $teamQuota);
                                    $athleteName = trim((string)($m['skater_name'] ?? ''));
                                    if ($tNameDisplay !== '') {
                                        $athleteName .= ' (' . $tNameDisplay . ')';
                                    }
                                    if ($isReserve) {
                                        $athleteName .= ' [CADANGAN]';
                                    }
                                    $bibRaw = trim((string)($m['bib_number'] ?? ''));
                                    $exportRows[] = [
                                        'bib'  => $bibRaw !== '' ? str_pad($bibRaw, 3, '0', STR_PAD_LEFT) : '',
                                        'time' => !empty($m['time']) ? str_replace(':', '.', (string)$m['time']) : '',
                                        'heat' => $heatName,
                                        'name' => $athleteName,
                                        'club' => (string)($m['club_name'] ?? '-'),
                                    ];
                                }
                            }
                        } else {
                            foreach ($members as $m) {
                                $bibRaw = trim((string)($m['bib_number'] ?? ''));
                                $exportRows[] = [
                                    'bib'  => $bibRaw !== '' ? str_pad($bibRaw, 3, '0', STR_PAD_LEFT) : '',
                                    'time' => !empty($m['time']) ? str_replace(':', '.', (string)$m['time']) : '',
                                    'heat' => $heatName,
                                    'name' => trim((string)($m['skater_name'] ?? '')),
                                    'club' => (string)($m['club_name'] ?? '-'),
                                ];
                            }
                        }
                    }
                }

                $items[] = [
                    'day_digit'     => $unit['day_digit'],
                    'block_key'     => $blockKey,
                    'phase_rank'    => $phaseRankMap[$roundUpper] ?? 4,
                    'race_no_sort'  => $firstRaceNo,
                    'raw_gender'    => strtolower($unit['gender_raw']),
                    'race_number'   => $raceNoCol,
                    'round_display' => $roundDisplay,
                    'round_upper'   => $roundUpper,
                    'filename'      => $safeFilename,
                    'info_title'    => $fullRaceTitle . ' (' . $roundUpper . ')',
                    'has_peloton'   => $hasPeloton && !empty($exportRows),
                    'rows'          => $exportRows,
                ];
            }
        }

        usort($items, static function ($a, $b) use ($blockOrder) {
            if ($a['day_digit'] !== $b['day_digit']) {
                return $a['day_digit'] <=> $b['day_digit'];
            }
            if ($a['block_key'] !== $b['block_key']) {
                return strnatcmp((string)($blockOrder[$a['block_key']] ?? ''), (string)($blockOrder[$b['block_key']] ?? ''));
            }
            if ($a['phase_rank'] !== $b['phase_rank']) {
                return $a['phase_rank'] <=> $b['phase_rank'];
            }
            $cmpNo = strnatcmp($a['race_no_sort'], $b['race_no_sort']);
            if ($cmpNo !== 0) return $cmpNo;
            $isPiA = (strpos($a['raw_gender'], 'pi') !== false || strpos($a['raw_gender'], 'putri') !== false);
            $isPiB = (strpos($b['raw_gender'], 'pi') !== false || strpos($b['raw_gender'], 'putri') !== false);
            if ($isPiA && !$isPiB) return -1;
            if (!$isPiA && $isPiB) return 1;
            return 0;
        });

        return $items;
    }

    /**
     * Ambil data dari DB dan bangun dataset ekspor CSV & Master Reference.
     */
    private function buildHardwareExportDataset(PDO $db, int $eventId): array {
        \App\Helpers\RollScheduleHelper::ensureDttColumns($db);
        \App\Helpers\RollTeamHelper::ensureColumns($db);

        $stmtEvt = $db->prepare("SELECT * FROM roll_events WHERE id = ? LIMIT 1");
        $stmtEvt->execute([$eventId]);
        $event = $stmtEvt->fetch(PDO::FETCH_ASSOC) ?: [];
        $partType = (string)($event['participation_type'] ?? 'club');
        $eventCfg = \App\Helpers\RollScheduleHelper::extractEventScheduleConfig($event['schedule_timeline_json'] ?? null);
        $teamQuotas = \App\Helpers\RollTeamHelper::extractQuotas($event);

        $stmtClasses = $db->prepare("
            SELECT ed.id, ed.race_number, ed.custom_name, ed.gender, ed.category_name, ed.max_lanes, ed.dtt_mode, ed.dtt_final_quota,
                   d.distance_name, a.group_name, sc.class_name
            FROM roll_event_details ed
            LEFT JOIN roll_ref_distances d ON ed.distance_id = d.id
            LEFT JOIN roll_ref_age_groups a ON ed.age_group_id = a.id
            LEFT JOIN roll_ref_skate_classes sc ON ed.skate_class_id = sc.id
            WHERE ed.event_id = ?
            ORDER BY CAST(ed.race_number AS UNSIGNED) ASC, ed.race_number ASC, ed.gender DESC, a.id ASC
        ");
        $stmtClasses->execute([$eventId]);
        $classes = $stmtClasses->fetchAll(PDO::FETCH_ASSOC);

        $eventBibLookup = \App\Helpers\RollTeamHelper::buildEventBibLookup($db, (int)$eventId);

        $stmtPel = $db->prepare("
            SELECT p.race_class_id, p.round, p.heat_name, p.start_grid, p.skater_id,
                   e.id as entry_id, e.bib_number, e.team_name, e.team_group_id, e.team_role, e.created_at,
                   s.skater_name, s.asal_sekolah, s.kota_kabupaten, s.provinsi,
                   c.club_name, c.province as club_province, c.city_province as club_city,
                   d.distance_name, r.time
            FROM roll_pelotons p
            JOIN roll_entries e ON p.skater_id = e.skater_id AND p.race_class_id = e.race_class_id AND p.event_id = e.event_id
            JOIN roll_skaters s ON p.skater_id = s.id
            LEFT JOIN roll_event_details ed ON p.race_class_id = ed.id
            LEFT JOIN roll_ref_distances d ON ed.distance_id = d.id
            LEFT JOIN roll_clubs c ON COALESCE(NULLIF(e.club_id, 0), s.club_id) = c.id
            LEFT JOIN roll_event_results r ON p.event_id = r.event_id AND p.race_class_id = r.race_class_id AND p.skater_id = r.skater_id AND p.heat_name = r.heat_name AND p.round = r.round
            WHERE p.event_id = ?
            ORDER BY CAST(REPLACE(p.heat_name, 'Heat ', '') AS UNSIGNED) ASC, p.heat_name ASC, p.start_grid ASC, e.id ASC
        ");
        $stmtPel->execute([$eventId]);
        $pelotonRows = $stmtPel->fetchAll(PDO::FETCH_ASSOC);
        foreach ($pelotonRows as &$pr) {
            $prBib = \App\Helpers\RollTeamHelper::resolveBibFromLookup($pr, $eventBibLookup);
            if ($prBib !== '') $pr['bib_number'] = $prBib;
        }
        unset($pr);

        $paidUnitsByClass = [];
        try {
            $stmtPaid = $db->prepare("
                SELECT e.race_class_id,
                       COUNT(DISTINCT COALESCE(NULLIF(e.team_group_id, ''), NULLIF(e.team_name, ''), CONCAT('s_', e.skater_id))) as paid_units
                FROM roll_entries e
                JOIN roll_skaters s ON e.skater_id = s.id
                LEFT JOIN roll_payments pay ON pay.club_id = COALESCE(NULLIF(e.club_id, 0), s.club_id) AND pay.event_id = e.event_id AND (e.is_manual = 0 OR e.is_manual IS NULL)
                LEFT JOIN roll_payments pay_s ON pay_s.club_id = s.club_id AND pay_s.event_id = e.event_id AND (e.is_manual = 0 OR e.is_manual IS NULL)
                LEFT JOIN roll_manual_payments mpay ON mpay.invoice_code = e.manual_invoice_code AND e.is_manual = 1
                WHERE e.event_id = ? AND (pay.status = 'Paid' OR pay_s.status = 'Paid' OR mpay.status = 'Paid')
                GROUP BY e.race_class_id
            ");
            $stmtPaid->execute([$eventId]);
            foreach ($stmtPaid->fetchAll(PDO::FETCH_ASSOC) as $pu) {
                $paidUnitsByClass[(int)$pu['race_class_id']] = (int)$pu['paid_units'];
            }
        } catch (\Throwable $e) {}

        $paidTeamEntriesByClass = [];
        try {
            $stmtTeamEnt = $db->prepare("
                SELECT e.id as entry_id, e.race_class_id, e.skater_id, e.bib_number, e.team_name, e.team_group_id, e.team_role, e.created_at,
                       d.distance_name, s.skater_name, s.asal_sekolah, s.kota_kabupaten, s.provinsi,
                       c.club_name, c.province as club_province, c.city_province as club_city
                FROM roll_entries e
                JOIN roll_event_details ed ON e.race_class_id = ed.id
                LEFT JOIN roll_ref_distances d ON ed.distance_id = d.id
                JOIN roll_skaters s ON e.skater_id = s.id
                LEFT JOIN roll_clubs c ON COALESCE(NULLIF(e.club_id, 0), s.club_id) = c.id
                LEFT JOIN roll_payments pay ON pay.club_id = COALESCE(NULLIF(e.club_id, 0), s.club_id) AND pay.event_id = e.event_id AND (e.is_manual = 0 OR e.is_manual IS NULL)
                LEFT JOIN roll_payments pay_s ON pay_s.club_id = s.club_id AND pay_s.event_id = e.event_id AND (e.is_manual = 0 OR e.is_manual IS NULL)
                LEFT JOIN roll_manual_payments mpay ON mpay.invoice_code = e.manual_invoice_code AND e.is_manual = 1
                WHERE e.event_id = ?
                  AND (LOWER(COALESCE(d.distance_name, '')) LIKE '%relay%' OR LOWER(COALESCE(d.distance_name, '')) LIKE '%pair%' OR LOWER(COALESCE(d.distance_name, '')) LIKE '%ttt%')
                  AND (pay.status = 'Paid' OR pay_s.status = 'Paid' OR mpay.status = 'Paid')
                ORDER BY e.id ASC
            ");
            $stmtTeamEnt->execute([$eventId]);
            foreach ($stmtTeamEnt->fetchAll(PDO::FETCH_ASSOC) as $te) {
                $te['club_name'] = \App\Helpers\RollTeamHelper::resolveEntryAffiliation($te, $partType);
                $teBib = \App\Helpers\RollTeamHelper::resolveBibFromLookup($te, $eventBibLookup);
                if ($teBib !== '') $te['bib_number'] = $teBib;
                $paidTeamEntriesByClass[(int)$te['race_class_id']][] = $te;
            }
            foreach ($paidTeamEntriesByClass as $rcId => $teRows) {
                $paidUnitsByClass[$rcId] = count(\App\Helpers\RollTeamHelper::groupEntriesByTeam($teRows, $teamQuotas));
            }
        } catch (\Throwable $e) {}

        return self::assembleHardwareUnitsFromRaw($classes, $pelotonRows, $paidTeamEntriesByClass, $paidUnitsByClass, [
            'participation_type' => $partType,
            'schedule_config'    => $eventCfg,
            'team_quotas'        => $teamQuotas,
        ]);
    }

    public function generate_master_reference() {
        $db = Database::getInstance()->getConnection();
        $eventId = (int)($_SESSION['roll_admin_active_event_id'] ?? 0);

        if ($eventId == 0) {
            die("Event not selected.");
        }

        $items = $this->buildHardwareExportDataset($db, $eventId);

        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="Event_' . $eventId . '_Master_Reference_Lynx.xls"');

        echo '<?xml version="1.0"?>' . "\n";
        echo '<?mso-application progid="Excel.Sheet"?>' . "\n";
        echo '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet" xmlns:html="http://www.w3.org/TR/REC-html40">' . "\n";
        echo ' <Styles>' . "\n";
        echo '  <Style ss:ID="Default" ss:Name="Normal"><Alignment ss:Vertical="Bottom"/><Borders/><Font ss:FontName="Calibri" x:Family="Swiss" ss:Size="11" ss:Color="#000000"/><Interior/><NumberFormat/><Protection/></Style>' . "\n";
        echo '  <Style ss:ID="sHeader"><Alignment ss:Horizontal="Center" ss:Vertical="Center"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/></Borders><Font ss:FontName="Calibri" x:Family="Swiss" ss:Size="11" ss:Color="#FFFFFF" ss:Bold="1"/><Interior ss:Color="#1E3A8A" ss:Pattern="Solid"/></Style>' . "\n";
        echo '  <Style ss:ID="sInfoTitle"><Alignment ss:Vertical="Center"/><Font ss:FontName="Calibri" x:Family="Swiss" ss:Size="12" ss:Color="#000000" ss:Bold="1"/><Interior ss:Color="#E2E8F0" ss:Pattern="Solid"/></Style>' . "\n";
        echo ' </Styles>' . "\n";

        // SHEET 1: Referensi File CSV Lynx
        echo ' <Worksheet ss:Name="Referensi CSV Lynx">' . "\n";
        echo '  <Table>' . "\n";
        echo '   <Column ss:Width="90"/>' . "\n";
        echo '   <Column ss:Width="130"/>' . "\n";
        echo '   <Column ss:Width="460"/>' . "\n";
        echo '   <Row>' . "\n";
        echo '    <Cell ss:StyleID="sHeader"><Data ss:Type="String">NO LOMBA</Data></Cell>' . "\n";
        echo '    <Cell ss:StyleID="sHeader"><Data ss:Type="String">BABAK</Data></Cell>' . "\n";
        echo '    <Cell ss:StyleID="sHeader"><Data ss:Type="String">EKSPEKTASI NAMA FILE (LYNX)</Data></Cell>' . "\n";
        echo '   </Row>' . "\n";

        foreach ($items as $it) {
            echo '   <Row>' . "\n";
            echo '    <Cell><Data ss:Type="String">' . htmlspecialchars($it['race_number']) . '</Data></Cell>' . "\n";
            echo '    <Cell><Data ss:Type="String">' . htmlspecialchars($it['round_display']) . '</Data></Cell>' . "\n";
            echo '    <Cell><Data ss:Type="String">' . htmlspecialchars($it['filename']) . '</Data></Cell>' . "\n";
            echo '   </Row>' . "\n";
        }
        
        echo '  </Table>' . "\n";
        echo ' </Worksheet>' . "\n";

        // SHEET 2: Kumpulan Start List
        echo ' <Worksheet ss:Name="Kumpulan Start List">' . "\n";
        echo '  <Table>' . "\n";
        echo '   <Column ss:Width="80"/>' . "\n";
        echo '   <Column ss:Width="80"/>' . "\n";
        echo '   <Column ss:Width="90"/>' . "\n";
        echo '   <Column ss:Width="260"/>' . "\n";
        echo '   <Column ss:Width="200"/>' . "\n";

        foreach ($items as $it) {
            if (empty($it['has_peloton'])) continue;

            // Print INFO header
            echo '   <Row>' . "\n";
            echo '    <Cell ss:StyleID="sInfoTitle"><Data ss:Type="String">INFO</Data></Cell>' . "\n";
            echo '    <Cell ss:StyleID="sInfoTitle" ss:MergeAcross="3"><Data ss:Type="String">' . htmlspecialchars($it['info_title']) . '</Data></Cell>' . "\n";
            echo '   </Row>' . "\n";

            // Print Headers
            echo '   <Row>' . "\n";
            echo '    <Cell ss:StyleID="sHeader"><Data ss:Type="String">BIB</Data></Cell>' . "\n";
            echo '    <Cell ss:StyleID="sHeader"><Data ss:Type="String">TIME</Data></Cell>' . "\n";
            echo '    <Cell ss:StyleID="sHeader"><Data ss:Type="String">HEAT</Data></Cell>' . "\n";
            echo '    <Cell ss:StyleID="sHeader"><Data ss:Type="String">NAME</Data></Cell>' . "\n";
            echo '    <Cell ss:StyleID="sHeader"><Data ss:Type="String">CLUB</Data></Cell>' . "\n";
            echo '   </Row>' . "\n";

            // Print Athletes
            foreach ($it['rows'] as $r) {
                echo '   <Row>' . "\n";
                echo '    <Cell><Data ss:Type="String">' . htmlspecialchars($r['bib']) . '</Data></Cell>' . "\n";
                echo '    <Cell><Data ss:Type="String">' . htmlspecialchars($r['time']) . '</Data></Cell>' . "\n";
                echo '    <Cell><Data ss:Type="String">' . htmlspecialchars($r['heat']) . '</Data></Cell>' . "\n";
                echo '    <Cell><Data ss:Type="String">' . htmlspecialchars($r['name']) . '</Data></Cell>' . "\n";
                echo '    <Cell><Data ss:Type="String">' . htmlspecialchars($r['club']) . '</Data></Cell>' . "\n";
                echo '   </Row>' . "\n";
            }
            
            // Print Empty Row to separate races
            echo '   <Row><Cell><Data ss:Type="String"></Data></Cell></Row>' . "\n";
        }
        
        echo '  </Table>' . "\n";
        echo ' </Worksheet>' . "\n";
        echo '</Workbook>';
        exit;
    }

    public function generate_start_list() {
        $db = Database::getInstance()->getConnection();
        $eventId = (int)($_SESSION['roll_admin_active_event_id'] ?? 0);

        if ($eventId == 0) {
            die("Event not selected.");
        }

        $items = $this->buildHardwareExportDataset($db, $eventId);

        $zip = new \ZipArchive();
        
        $zipDir = __DIR__ . '/../../../../public/uploads/export';
        if (!is_dir($zipDir)) {
            mkdir($zipDir, 0777, true);
        }
        $zipFilename = $zipDir . '/Event_' . $eventId . '_All_CSV_' . time() . '.zip';

        if ($zip->open($zipFilename, \ZipArchive::CREATE) !== TRUE) {
            die("Cannot create zip file in " . $zipFilename);
        }

        $hasFiles = false;

        foreach ($items as $it) {
            if (empty($it['has_peloton'])) continue;

            $tempCsv = fopen('php://temp', 'r+');
            fputcsv($tempCsv, ['INFO', $it['info_title']]);
            fputcsv($tempCsv, ['BIB', 'TIME', 'HEAT', 'NAME', 'CLUB']);
            foreach ($it['rows'] as $r) {
                fputcsv($tempCsv, [
                    $r['bib'],
                    $r['time'],
                    $r['heat'],
                    $r['name'],
                    $r['club'],
                ]);
            }
            rewind($tempCsv);
            $csvContent = stream_get_contents($tempCsv);
            fclose($tempCsv);

            $zip->addFromString($it['filename'], $csvContent);
            $hasFiles = true;
        }

        $zip->close();

        if (!$hasFiles) {
            @unlink($zipFilename);
            die("Tidak ada data peloton/start list pada event ini.");
        }

        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="Event_'.$eventId.'_CSV_Results.zip"');
        header('Content-Length: ' . filesize($zipFilename));
        readfile($zipFilename);
        unlink($zipFilename);
        exit;
    }

    public function print_result_book() {
        $db = Database::getInstance()->getConnection();
        $eventId = $_SESSION['roll_admin_active_event_id'] ?? 0;
        if ($eventId == 0) die("Event not selected.");

        $stmtEvt = $db->prepare("SELECT * FROM roll_events WHERE id = ?");
        $stmtEvt->execute([$eventId]);
        $event = $stmtEvt->fetch(PDO::FETCH_ASSOC);

        $partType = $event['participation_type'] ?? 'club';
        $defaultGroup = match($partType) {
            'school' => 'school',
            'contingent_province' => 'province',
            'contingent_city' => 'city',
            default => 'club'
        };

        $medalCalc = \App\Helpers\RollMedalHelper::calculateStandings($db, (int)$eventId, [
            'groupBy' => $defaultGroup,
        ]);
        $standings = $medalCalc['standings'];
        $champions = $medalCalc['champions'];
        $medalTally = $standings['Speed'] ?? [];

        // MVP Tally
        $stmtMVP = $db->prepare("
            SELECT s.id, s.skater_name, s.gender, s.birth_date, sc.class_name as category_name, ag.group_name, c.club_name,
                SUM(CASE WHEN ranked_r.global_rank = 1 THEN 1 ELSE 0 END) as gold,
                SUM(CASE WHEN ranked_r.global_rank = 2 THEN 1 ELSE 0 END) as silver,
                SUM(CASE WHEN ranked_r.global_rank = 3 THEN 1 ELSE 0 END) as bronze
            FROM (
                SELECT r.event_id, r.race_class_id, r.skater_id, r.status, r.round,
                    (
                        SELECT COUNT(*) 
                        FROM roll_event_results r2 
                        WHERE r2.event_id = r.event_id AND r2.race_class_id = r.race_class_id 
                          AND r2.round = 'Final' AND COALESCE(r2.status, 'OK') IN ('OK', 'FS 1', 'FS')
                          AND (
                              (COALESCE(LOWER(d.distance_name), '') LIKE '%eliminasi%' AND r2.rank > 0 AND (r.rank IS NULL OR r.rank = 0 OR r2.rank < r.rank OR (r2.rank = r.rank AND CAST(REPLACE(r2.heat_name, 'Heat ', '') AS UNSIGNED) < CAST(REPLACE(r.heat_name, 'Heat ', '') AS UNSIGNED))))
                              OR (COALESCE(LOWER(d.distance_name), '') LIKE '%dtt%' AND (
                                  (r2.time != '00.00.000' AND r2.time != '' AND (r.time IS NULL OR r.time = '' OR r.time = '00.00.000' OR CAST(REPLACE(REPLACE(r2.time, ':', ''), '.', '') AS UNSIGNED) < CAST(REPLACE(REPLACE(r.time, ':', ''), '.', '') AS UNSIGNED)))
                                  OR ((r2.time = r.time OR ((r2.time IS NULL OR r2.time = '' OR r2.time = '00.00.000') AND (r.time IS NULL OR r.time = '' OR r.time = '00.00.000'))) AND CAST(REPLACE(r2.heat_name, 'Heat ', '') AS UNSIGNED) < CAST(REPLACE(r.heat_name, 'Heat ', '') AS UNSIGNED))
                              ))
                              OR (
                                  COALESCE(LOWER(d.distance_name), '') NOT LIKE '%eliminasi%' AND COALESCE(LOWER(d.distance_name), '') NOT LIKE '%dtt%' AND (
                                      (COALESCE(r2.point, 0) > COALESCE(r.point, 0))
                                      OR (
                                          COALESCE(r2.point, 0) = COALESCE(r.point, 0) AND (
                                              (r2.rank > 0 AND (r.rank IS NULL OR r.rank = 0 OR r2.rank < r.rank))
                                              OR (
                                                  (COALESCE(r2.rank, 0) = COALESCE(r.rank, 0)) AND (
                                                      (r2.time != '00.00.000' AND r2.time != '' AND (r.time IS NULL OR r.time = '' OR r.time = '00.00.000' OR CAST(REPLACE(REPLACE(r2.time, ':', ''), '.', '') AS UNSIGNED) < CAST(REPLACE(REPLACE(r.time, ':', ''), '.', '') AS UNSIGNED)))
                                                      OR (
                                                          (r2.time = r.time OR ((r2.time IS NULL OR r2.time = '' OR r2.time = '00.00.000') AND (r.time IS NULL OR r.time = '' OR r.time = '00.00.000')))
                                                          AND CAST(REPLACE(r2.heat_name, 'Heat ', '') AS UNSIGNED) < CAST(REPLACE(r.heat_name, 'Heat ', '') AS UNSIGNED)
                                                      )
                                                  )
                                              )
                                          )
                                      )
                                  )
                              )
                          )
                    ) + 1 as global_rank
                FROM roll_event_results r
                JOIN roll_event_details ed ON r.race_class_id = ed.id
                LEFT JOIN roll_ref_distances d ON ed.distance_id = d.id
                WHERE r.event_id = ? AND r.round = 'Final' AND COALESCE(r.status, 'OK') IN ('OK', 'FS 1', 'FS')
                  AND (ed.category_name != 'EKSEBISI' OR ed.category_name IS NULL)
                  AND LOWER(d.distance_name) NOT LIKE '%relay%'
                  AND LOWER(d.distance_name) NOT LIKE '%team%'
                  AND LOWER(d.distance_name) NOT LIKE '%pair%'
            ) ranked_r
            JOIN roll_skaters s ON ranked_r.skater_id = s.id
            LEFT JOIN roll_clubs c ON s.club_id = c.id
            JOIN roll_event_details ed ON ranked_r.race_class_id = ed.id
            LEFT JOIN roll_ref_skate_classes sc ON ed.skate_class_id = sc.id
            JOIN roll_ref_age_groups ag ON ed.age_group_id = ag.id
            WHERE ranked_r.global_rank IN (1, 2, 3)
            GROUP BY s.id, s.skater_name, s.gender, s.birth_date, sc.class_name, ag.group_name, c.club_name
            ORDER BY sc.class_name ASC, ag.group_name ASC, s.gender ASC, 
                     gold DESC, silver DESC, bronze DESC, s.birth_date DESC, s.skater_name ASC
        ");
        $stmtMVP->execute([$eventId]);
        $mvpTally = $stmtMVP->fetchAll(PDO::FETCH_ASSOC);

        $groupedMVP = [];
        foreach ($mvpTally as $mvp) {
            $cat = $mvp['category_name'];
            $ku = $mvp['group_name'];
            $gender = ($mvp['gender'] == 'M' || $mvp['gender'] == 'L') ? 'Putra' : 'Putri';
            
            $key = "{$cat} - {$ku} - {$gender}";
            if (!isset($groupedMVP[$key])) {
                $groupedMVP[$key] = [];
            }
            $groupedMVP[$key][] = $mvp;
        }

        // Ambil SEMUA KELAS yang PUBLISHED
        $stmtClasses = $db->prepare("
            SELECT ed.*, d.distance_name, a.group_name, sc.class_name as roller_name
            FROM roll_event_details ed
            LEFT JOIN roll_ref_distances d ON ed.distance_id = d.id
            LEFT JOIN roll_ref_age_groups a ON ed.age_group_id = a.id
            LEFT JOIN roll_ref_skate_classes sc ON ed.skate_class_id = sc.id
            WHERE ed.event_id = ? AND ed.result_status = 'Published'
            ORDER BY CAST(ed.race_number AS UNSIGNED) ASC, ed.race_number ASC, ed.gender DESC, a.id ASC
        ");
        $stmtClasses->execute([$eventId]);
        $publishedClasses = $stmtClasses->fetchAll(PDO::FETCH_ASSOC);

        $comprehensiveResults = [];

        foreach ($publishedClasses as $classInfo) {
            $pdfs = $classInfo['result_pdf'] ? json_decode($classInfo['result_pdf'], true) : [];
            if (!is_array($pdfs) && $classInfo['result_pdf']) {
                $pdfs = ['Kualifikasi' => $classInfo['result_pdf']];
            }
            
            // Hanya ambil babak Final
            $rounds = ['Final'];

            $dn = strtolower($classInfo['distance_name'] ?? '');
            $raceFormat = 'DTT';
            if (strpos($dn, 'eliminasi') !== false) {
                $raceFormat = 'ELIMINASI';
            } elseif (strpos($dn, 'ptp') !== false || strpos($dn, 'point') !== false) {
                $raceFormat = 'PTP';
            }
            $isRelay = (strpos($dn, 'relay') !== false || strpos($dn, 'pair') !== false);

            foreach ($rounds as $round) {
                // Logic urutan sama persis dengan print_result
                if ($raceFormat === 'ELIMINASI') {
                    $orderBy = "ORDER BY CASE WHEN COALESCE(r.status, 'OK') IN ('OK', 'FS 1', 'FS') THEN 0 ELSE 1 END ASC, CASE WHEN r.rank IS NULL OR CAST(r.rank AS CHAR) = '0' OR CAST(r.rank AS CHAR) = '' THEN 1 ELSE 0 END ASC, r.rank ASC, CASE WHEN r.time IS NULL OR r.time = '' OR r.time = '00.00.000' OR r.time = '00:00.000' THEN '99:99.999' ELSE r.time END ASC, CAST(REPLACE(p.heat_name, 'Heat ', '') AS UNSIGNED) ASC, p.start_grid ASC";
                } else if ($raceFormat === 'DTT') {
                    $orderBy = "ORDER BY CASE WHEN COALESCE(r.status, 'OK') IN ('OK', 'FS 1', 'FS') THEN 0 ELSE 1 END ASC, CASE WHEN r.rank IS NULL OR CAST(r.rank AS CHAR) = '0' OR CAST(r.rank AS CHAR) = '' THEN 1 ELSE 0 END ASC, r.rank ASC, CASE WHEN r.time IS NULL OR r.time = '' OR r.time = '00.00.000' OR r.time = '00:00.000' THEN 1 ELSE 0 END ASC, REPLACE(r.time, ':', '.') ASC, CAST(REPLACE(p.heat_name, 'Heat ', '') AS UNSIGNED) ASC, p.start_grid ASC";
                } else {
                    $orderBy = "ORDER BY CASE WHEN COALESCE(r.status, 'OK') IN ('OK', 'FS 1', 'FS') THEN 0 ELSE 1 END ASC, CASE WHEN r.rank IS NULL OR CAST(r.rank AS CHAR) = '0' OR CAST(r.rank AS CHAR) = '' THEN 1 ELSE 0 END ASC, r.rank ASC, r.point DESC, CASE WHEN r.time IS NULL OR r.time = '' OR r.time = '00.00.000' OR r.time = '00:00.000' THEN 1 ELSE 0 END ASC, REPLACE(r.time, ':', '.') ASC, CAST(REPLACE(p.heat_name, 'Heat ', '') AS UNSIGNED) ASC, p.start_grid ASC";
                }

                $stmtResults = $db->prepare("
                    SELECT p.skater_id, e.bib_number, e.team_name, s.skater_name, s.gender, c.city_province as city, c.club_name, p.heat_name, p.start_grid,
                           r.rank as heat_rank, r.rank, r.point, r.time, r.status, r.is_official, r.round, r.print_round_name
                    FROM roll_pelotons p
                    JOIN roll_entries e ON p.skater_id = e.skater_id AND p.race_class_id = e.race_class_id AND p.event_id = e.event_id
                    JOIN roll_skaters s ON p.skater_id = s.id
                    LEFT JOIN roll_clubs c ON s.club_id = c.id
                    LEFT JOIN roll_event_results r ON p.event_id = r.event_id AND p.race_class_id = r.race_class_id AND p.skater_id = r.skater_id AND p.heat_name = r.heat_name AND p.round = r.round
                    WHERE p.event_id = ? AND p.race_class_id = ? AND p.round = ?
                    $orderBy
                ");
                $stmtResults->execute([$eventId, $classInfo['id'], $round]);
                $roundResults = $stmtResults->fetchAll(PDO::FETCH_ASSOC);

                if (empty($roundResults)) continue;

                $stmtCheckFSBook = $db->prepare("SELECT COUNT(*) FROM roll_event_results WHERE event_id = ? AND race_class_id = ? AND skater_id = ? AND status IN ('FS 1', 'FS')");
                foreach ($roundResults as &$rr) {
                    $stmtCheckFSBook->execute([$eventId, $classInfo['id'], $rr['skater_id'] ?? 0]);
                    $rr['has_fs'] = ((int)$stmtCheckFSBook->fetchColumn() > 0) || in_array($rr['status'] ?? '', ['FS 1', 'FS'], true);
                }
                unset($rr);

                $comprehensiveResults[] = [
                    'classInfo' => $classInfo,
                    'round' => $round,
                    'raceFormat' => $raceFormat,
                    'isRelay' => $isRelay,
                    'results' => $roundResults
                ];
            }
        }

        // Render view langsung tanpa template admin (topbar/sidebar)
        require_once __DIR__ . '/../../../../views/roll/admin/export/pdf_result.php';
        exit;
    }

    public function print_race_book() {
        $db = Database::getInstance()->getConnection();
        $eventId = $_SESSION['roll_admin_active_event_id'] ?? 0;
        if ($eventId == 0) die("Event not selected.");

        $stmtEvt = $db->prepare("SELECT * FROM roll_events WHERE id = ?");
        $stmtEvt->execute([$eventId]);
        $event = $stmtEvt->fetch(PDO::FETCH_ASSOC);

        // Pelotons
        $stmtP = $db->prepare("
            SELECT p.*, s.skater_name, e.bib_number, c.club_name, d.distance_name, a.group_name, ed.category_name, ed.race_number
            FROM roll_pelotons p
            JOIN roll_skaters s ON p.skater_id = s.id
            JOIN roll_entries e ON p.skater_id = e.skater_id AND p.race_class_id = e.race_class_id AND p.event_id = e.event_id
            LEFT JOIN roll_clubs c ON s.club_id = c.id
            JOIN roll_event_details ed ON p.race_class_id = ed.id
            LEFT JOIN roll_ref_distances d ON ed.distance_id = d.id
            LEFT JOIN roll_ref_age_groups a ON ed.age_group_id = a.id
            WHERE p.event_id = ?
            ORDER BY CAST(ed.race_number AS UNSIGNED) ASC, a.min_year ASC, d.distance_name ASC, p.heat_name ASC, p.start_grid ASC
        ");
        $stmtP->execute([$eventId]);
        $pelotonsData = $stmtP->fetchAll(PDO::FETCH_ASSOC);

        // Group by Class, then Heat
        $classes = [];
        foreach ($pelotonsData as $row) {
            $classKey = $row['group_name'] . ' - ' . $row['distance_name'] . ' (' . $row['category_name'] . ')';
            $classes[$classKey]['distance'] = $row['distance_name'];
            $classes[$classKey]['format'] = $row['distance_name']; 
            $classes[$classKey]['heats'][$row['heat_name']][] = $row;
        }

        return $this->view('roll/admin/export/pdf_racebook', [
            'event' => $event,
            'classes' => $classes
        ]);
    }

    public function export_meal_vouchers() {
        $db = Database::getInstance()->getConnection();
        $eventId = $_SESSION['roll_admin_active_event_id'] ?? 0;

        if ($eventId == 0) {
            die("Event not selected.");
        }

        // Get Event Info
        $stmtEvt = $db->prepare("SELECT event_name FROM roll_events WHERE id = ?");
        $stmtEvt->execute([$eventId]);
        $eventName = $stmtEvt->fetchColumn() ?: 'Event';

        // Get all entered skaters with their race numbers
        // A skater could have multiple races on the same day, so we group by Day and skater
        $sql = "
            SELECT 
                s.skater_name, 
                e.bib_number, 
                c.club_name,
                ed.race_number
            FROM roll_entries e
            JOIN roll_skaters s ON e.skater_id = s.id
            LEFT JOIN roll_clubs c ON s.club_id = c.id
            JOIN roll_event_details ed ON e.race_class_id = ed.id
            WHERE e.event_id = ?
            ORDER BY c.club_name ASC, s.skater_name ASC
        ";
        $stmt = $db->prepare($sql);
        $stmt->execute([$eventId]);
        $rawData = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $vouchersByDay = [];
        
        foreach ($rawData as $row) {
            $rn = $row['race_number'];
            if (!$rn) continue;
            
            // Extract day from first digit of race number
            $dayDigit = (int)substr($rn, 0, 1);
            if ($dayDigit === 0) $dayDigit = 1;

            $skaterKey = $row['bib_number'] . '_' . $row['skater_name'];

            if (!isset($vouchersByDay[$dayDigit])) {
                $vouchersByDay[$dayDigit] = [];
            }

            // Ensure unique skater per day
            if (!isset($vouchersByDay[$dayDigit][$skaterKey])) {
                $vouchersByDay[$dayDigit][$skaterKey] = [
                    'skater_name' => $row['skater_name'],
                    'bib_number'  => $row['bib_number'],
                    'club_name'   => $row['club_name']
                ];
            }
        }

        ksort($vouchersByDay);

        // Generate XML Spreadsheet 2003
        $filename = "Voucher_Makan_" . preg_replace('/[^a-zA-Z0-9_-]/', '_', $eventName) . ".xls";

        header("Content-Type: application/vnd.ms-excel; charset=utf-8");
        header("Content-Disposition: attachment; filename=\"$filename\"");
        header("Pragma: no-cache");
        header("Expires: 0");

        echo '<?xml version="1.0"?>' . "\n";
        echo '<?mso-application progid="Excel.Sheet"?>' . "\n";
        echo '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"' . "\n";
        echo ' xmlns:o="urn:schemas-microsoft-com:office:office"' . "\n";
        echo ' xmlns:x="urn:schemas-microsoft-com:office:excel"' . "\n";
        echo ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"' . "\n";
        echo ' xmlns:html="http://www.w3.org/TR/REC-html40">' . "\n";

        // Styles
        echo ' <Styles>' . "\n";
        echo '  <Style ss:ID="Default" ss:Name="Normal">' . "\n";
        echo '   <Alignment ss:Vertical="Bottom"/>' . "\n";
        echo '   <Borders/>' . "\n";
        echo '   <Font ss:FontName="Calibri" x:Family="Swiss" ss:Size="11" ss:Color="#000000"/>' . "\n";
        echo '   <Interior/>' . "\n";
        echo '   <NumberFormat/>' . "\n";
        echo '   <Protection/>' . "\n";
        echo '  </Style>' . "\n";
        echo '  <Style ss:ID="sHeader">' . "\n";
        echo '   <Font ss:FontName="Calibri" x:Family="Swiss" ss:Size="11" ss:Color="#FFFFFF" ss:Bold="1"/>' . "\n";
        echo '   <Interior ss:Color="#4F81BD" ss:Pattern="Solid"/>' . "\n";
        echo '  </Style>' . "\n";
        echo ' </Styles>' . "\n";

        foreach ($vouchersByDay as $day => $skaters) {
            echo ' <Worksheet ss:Name="Hari ' . $day . '">' . "\n";
            echo '  <Table>' . "\n";
            
            // Header Row
            echo '   <Row>' . "\n";
            echo '    <Cell ss:StyleID="sHeader"><Data ss:Type="String">No.</Data></Cell>' . "\n";
            echo '    <Cell ss:StyleID="sHeader"><Data ss:Type="String">BIB</Data></Cell>' . "\n";
            echo '    <Cell ss:StyleID="sHeader"><Data ss:Type="String">Nama Atlet</Data></Cell>' . "\n";
            echo '    <Cell ss:StyleID="sHeader"><Data ss:Type="String">Klub</Data></Cell>' . "\n";
            echo '   </Row>' . "\n";

            // Data Rows
            $no = 1;
            foreach ($skaters as $skater) {
                echo '   <Row>' . "\n";
                echo '    <Cell><Data ss:Type="Number">' . $no++ . '</Data></Cell>' . "\n";
                echo '    <Cell><Data ss:Type="String">' . htmlspecialchars($skater['bib_number'] ?? '') . '</Data></Cell>' . "\n";
                echo '    <Cell><Data ss:Type="String">' . htmlspecialchars($skater['skater_name'] ?? '') . '</Data></Cell>' . "\n";
                echo '    <Cell><Data ss:Type="String">' . htmlspecialchars($skater['club_name'] ?? '') . '</Data></Cell>' . "\n";
                echo '   </Row>' . "\n";
            }

            echo '  </Table>' . "\n";
            echo ' </Worksheet>' . "\n";
        }

        echo '</Workbook>';
        exit;
    }

    public function print_athlete_book() {
        $db = \App\Core\Database::getInstance()->getConnection();
        $eventId = $_SESSION['roll_admin_active_event_id'] ?? 0;

        if ($eventId == 0) {
            die("Event not selected.");
        }

        // Get Event Info
        $stmtEvent = $db->prepare("SELECT * FROM roll_events WHERE id = ?");
        $stmtEvent->execute([$eventId]);
        $event = $stmtEvent->fetch(\PDO::FETCH_ASSOC);

        // Get Athletes Grouped by Club, ignoring relay classes
        $stmtAthletes = $db->prepare("
            SELECT DISTINCT
                s.id as skater_id,
                s.skater_name,
                s.gender,
                s.birth_date,
                e.bib_number,
                c.club_name,
                c.id as club_id,
                a.group_name as ku
            FROM roll_entries e
            JOIN roll_skaters s ON e.skater_id = s.id
            JOIN roll_clubs c ON e.club_id = c.id
            JOIN roll_event_details ed ON e.race_class_id = ed.id
            JOIN roll_ref_distances d ON ed.distance_id = d.id
            JOIN roll_ref_age_groups a ON ed.age_group_id = a.id
            LEFT JOIN roll_payments pay_club ON pay_club.club_id = e.club_id AND pay_club.event_id = e.event_id
            LEFT JOIN roll_manual_payments pay_man ON pay_man.invoice_code = e.manual_invoice_code
            WHERE e.event_id = ?
              AND (pay_club.status = 'Paid' OR pay_man.status = 'Paid')
              AND LOWER(d.distance_name) NOT LIKE '%relay%'
              AND LOWER(d.distance_name) NOT LIKE '%team%'
              AND LOWER(d.distance_name) NOT LIKE '%pair%'
            ORDER BY c.club_name ASC, a.group_name ASC, s.skater_name ASC
        ");
        $stmtAthletes->execute([$eventId]);
        $athletes = $stmtAthletes->fetchAll(\PDO::FETCH_ASSOC);

        $clubsData = [];
        foreach ($athletes as $ath) {
            $clubsData[$ath['club_name']][] = $ath;
        }

        require_once __DIR__ . '/../../../../views/roll/admin/export/athlete_book_pdf.php';
        exit;
    }

    public function export_winners_csv() {
        $db = Database::getInstance()->getConnection();
        $eventId = $_SESSION['roll_admin_active_event_id'] ?? 0;
        if ($eventId == 0) {
            die("Event not selected.");
        }

        $limitRank = $_GET['limit_rank'] ?? 'TOP3'; // TOP3, TOP5, ALL
        $filterCategory = $_GET['category'] ?? 'ALL'; // ALL or specific category
        $filterStatus = $_GET['status'] ?? 'all'; // all or published

        $stmtEvt = $db->prepare("SELECT * FROM roll_events WHERE id = ?");
        $stmtEvt->execute([$eventId]);
        $event = $stmtEvt->fetch(PDO::FETCH_ASSOC);
        $eventName = $event['event_name'] ?? ('Event_' . $eventId);

        $whereClass = "WHERE ed.event_id = ?";
        $paramsClass = [$eventId];

        if ($filterStatus === 'published') {
            $whereClass .= " AND ed.result_status = 'Published'";
        }

        if ($filterCategory !== 'ALL' && !empty($filterCategory)) {
            $whereClass .= " AND sc.class_name = ?";
            $paramsClass[] = $filterCategory;
        }

        $stmtClasses = $db->prepare("
            SELECT ed.id, ed.race_number, ed.gender, ed.category_name, ed.custom_name,
                   d.distance_name, a.group_name, sc.class_name as skate_class_name
            FROM roll_event_details ed
            LEFT JOIN roll_ref_distances d ON ed.distance_id = d.id
            LEFT JOIN roll_ref_age_groups a ON ed.age_group_id = a.id
            LEFT JOIN roll_ref_skate_classes sc ON ed.skate_class_id = sc.id
            $whereClass
            ORDER BY CAST(ed.race_number AS UNSIGNED) ASC, ed.race_number ASC, ed.gender DESC, a.id ASC
        ");
        $stmtClasses->execute($paramsClass);
        $classes = $stmtClasses->fetchAll(PDO::FETCH_ASSOC);

        $stmtRounds = $db->prepare("
            SELECT DISTINCT round 
            FROM roll_pelotons 
            WHERE event_id = ? AND race_class_id = ? 
            ORDER BY CASE round 
                WHEN 'Kualifikasi' THEN 1 
                WHEN 'Perempat Final' THEN 2 
                WHEN 'Semi Final' THEN 3 
                WHEN 'Final' THEN 4 
                ELSE 5 END
        ");

        $stmtResRounds = $db->prepare("
            SELECT DISTINCT round 
            FROM roll_event_results 
            WHERE event_id = ? AND race_class_id = ? 
            ORDER BY CASE round 
                WHEN 'Kualifikasi' THEN 1 
                WHEN 'Perempat Final' THEN 2 
                WHEN 'Semi Final' THEN 3 
                WHEN 'Final' THEN 4 
                ELSE 5 END
        ");

        $cleanEvent = preg_replace('/[^a-zA-Z0-9_-]/', '_', $eventName);
        $filename = "Rekap_Pemenang_{$cleanEvent}_" . date('Ymd_His') . ".csv";

        while (ob_get_level()) {
            ob_end_clean();
        }

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $output = fopen('php://output', 'w');
        // UTF-8 BOM for Excel
        fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

        fputcsv($output, [
            'No_Lomba',
            'Nama_Lomba',
            'Kategori',
            'Kelompok_Umur',
            'Gender',
            'Jarak',
            'Babak',
            'Peringkat',
            'Juara',
            'Medali',
            'BIB',
            'Nama_Atlet',
            'Klub',
            'Kota_Provinsi',
            'Waktu',
            'Poin',
            'Status'
        ]);

        foreach ($classes as $classInfo) {
            $classId = $classInfo['id'];

            // Tentukan babak penentu
            $stmtRounds->execute([$eventId, $classId]);
            $rounds = $stmtRounds->fetchAll(PDO::FETCH_COLUMN);

            if (empty($rounds)) {
                $stmtResRounds->execute([$eventId, $classId]);
                $rounds = $stmtResRounds->fetchAll(PDO::FETCH_COLUMN);
            }

            if (empty($rounds)) {
                continue;
            }

            if (in_array('Final', $rounds)) {
                $targetRound = 'Final';
            } else {
                $targetRound = end($rounds);
            }

            $dn = strtolower($classInfo['distance_name'] ?? '');
            $raceFormat = 'DTT';
            if (strpos($dn, 'eliminasi') !== false) {
                $raceFormat = 'ELIMINASI';
            } elseif (strpos($dn, 'ptp') !== false || strpos($dn, 'point') !== false) {
                $raceFormat = 'PTP';
            }
            $isRelay = (strpos($dn, 'relay') !== false || strpos($dn, 'pair') !== false);

            if ($raceFormat === 'ELIMINASI') {
                $orderBy = "ORDER BY CASE WHEN COALESCE(r.status, 'OK') = 'OK' THEN 0 ELSE 1 END ASC, CASE WHEN r.rank IS NULL OR CAST(r.rank AS CHAR) = '0' OR CAST(r.rank AS CHAR) = '' THEN 1 ELSE 0 END ASC, r.rank ASC, CASE WHEN r.time IS NULL OR r.time = '' OR r.time = '00.00.000' OR r.time = '00:00.000' THEN '99:99.999' ELSE r.time END ASC, CAST(REPLACE(p.heat_name, 'Heat ', '') AS UNSIGNED) ASC, p.start_grid ASC";
            } else if ($raceFormat === 'DTT') {
                $orderBy = "ORDER BY CASE WHEN COALESCE(r.status, 'OK') = 'OK' THEN 0 ELSE 1 END ASC, CASE WHEN r.rank IS NULL OR CAST(r.rank AS CHAR) = '0' OR CAST(r.rank AS CHAR) = '' THEN 1 ELSE 0 END ASC, r.rank ASC, CASE WHEN r.time IS NULL OR r.time = '' OR r.time = '00.00.000' OR r.time = '00:00.000' THEN 1 ELSE 0 END ASC, REPLACE(r.time, ':', '.') ASC, CAST(REPLACE(p.heat_name, 'Heat ', '') AS UNSIGNED) ASC, p.start_grid ASC";
            } else {
                $orderBy = "ORDER BY CASE WHEN COALESCE(r.status, 'OK') = 'OK' THEN 0 ELSE 1 END ASC, CASE WHEN r.rank IS NULL OR CAST(r.rank AS CHAR) = '0' OR CAST(r.rank AS CHAR) = '' THEN 1 ELSE 0 END ASC, r.rank ASC, r.point DESC, CASE WHEN r.time IS NULL OR r.time = '' OR r.time = '00.00.000' OR r.time = '00:00.000' THEN 1 ELSE 0 END ASC, REPLACE(r.time, ':', '.') ASC, CAST(REPLACE(p.heat_name, 'Heat ', '') AS UNSIGNED) ASC, p.start_grid ASC";
            }

            $stmtResults = $db->prepare("
                SELECT p.skater_id, e.bib_number, e.team_name, s.skater_name, s.gender, s.asal_sekolah, s.kota_kabupaten, s.provinsi, c.city_province as city, c.club_name, p.heat_name, p.start_grid,
                       r.rank as heat_rank, r.rank, r.point, r.time, r.status, r.is_official, r.round, r.print_round_name
                FROM roll_pelotons p
                JOIN roll_entries e ON p.skater_id = e.skater_id AND p.race_class_id = e.race_class_id AND p.event_id = e.event_id
                JOIN roll_skaters s ON p.skater_id = s.id
                LEFT JOIN roll_clubs c ON s.club_id = c.id
                LEFT JOIN roll_event_results r ON p.event_id = r.event_id AND p.race_class_id = r.race_class_id AND p.skater_id = r.skater_id AND p.heat_name = r.heat_name AND p.round = r.round
                WHERE p.event_id = ? AND p.race_class_id = ? AND p.round = ?
                $orderBy
            ");
            $stmtResults->execute([$eventId, $classId, $targetRound]);
            $roundResults = $stmtResults->fetchAll(PDO::FETCH_ASSOC);

            $partType = $event['participation_type'] ?? 'club';
            foreach ($roundResults as &$rRes) {
                if ($partType === 'school' && !empty($rRes['asal_sekolah'])) {
                    $rRes['club_name'] = $rRes['asal_sekolah'];
                } elseif ($partType === 'contingent_province' && !empty($rRes['provinsi'])) {
                    $rRes['club_name'] = $rRes['provinsi'];
                } elseif ($partType === 'contingent_city' && !empty($rRes['kota_kabupaten'])) {
                    $rRes['club_name'] = $rRes['kota_kabupaten'];
                }
            }
            unset($rRes);

            if (empty($roundResults)) {
                continue;
            }

            if ($isRelay) {
                $grouped = [];
                foreach ($roundResults as $r) {
                    $teamKey = $r['heat_name'] . '_' . ($r['team_name'] ?: $r['club_name'] ?: $r['bib_number']);
                    if (!isset($grouped[$teamKey])) {
                        $grouped[$teamKey] = $r;
                        $grouped[$teamKey]['members'] = [];
                    }
                    $grouped[$teamKey]['members'][] = [
                        'name' => $r['skater_name'],
                        'bib' => $r['bib_number']
                    ];
                }
                $finalList = array_values($grouped);
            } else {
                $finalList = $roundResults;
            }

            // Susun label lomba
            $genderRaw = $classInfo['gender'] ?? '';
            $genderLabel = ($genderRaw === 'M' || $genderRaw === 'L' || strtolower($genderRaw) === 'putra') ? 'PUTRA' : 'PUTRI';
            $raceNumber = str_pad($classInfo['race_number'], 3, '0', STR_PAD_LEFT);
            $raceName = trim(($classInfo['skate_class_name'] ?? '') . ' ' . ($classInfo['group_name'] ?? '') . ' ' . $genderLabel . ' ' . ($classInfo['distance_name'] ?? ''));
            if (!empty($classInfo['custom_name'])) {
                $raceName = $classInfo['custom_name'] . ' (' . $raceName . ')';
            }

            $globalRank = 0;
            foreach ($finalList as $res) {
                $statusStr = strtoupper($res['status'] ?? 'OK');
                $isOk = ($statusStr === 'OK' || empty($res['status']));

                if ($isOk) {
                    $globalRank++;
                }

                // Cek batasan ranking
                if ($limitRank === 'TOP3' && (!$isOk || $globalRank > 3)) {
                    if (!$isOk) continue;
                    break;
                }
                if ($limitRank === 'TOP5' && (!$isOk || $globalRank > 5)) {
                    if (!$isOk) continue;
                    break;
                }

                $displayRank = $isOk ? $globalRank : '-';
                $juaraLabel = $isOk ? ('Juara ' . $globalRank) : $statusStr;
                
                $medaliLabel = '-';
                if ($isOk) {
                    if ($globalRank === 1) $medaliLabel = 'EMAS';
                    elseif ($globalRank === 2) $medaliLabel = 'PERAK';
                    elseif ($globalRank === 3) $medaliLabel = 'PERUNGGU';
                }

                if ($isRelay) {
                    $bibStr = implode(', ', array_filter(array_column($res['members'] ?? [], 'bib')));
                    $skaterNameStr = implode(', ', array_filter(array_column($res['members'] ?? [], 'name')));
                    if (empty($skaterNameStr)) {
                        $skaterNameStr = $res['skater_name'] ?? '-';
                    }
                    $clubNameStr = $res['team_name'] ?: ($res['club_name'] ?? '-');
                } else {
                    $bibStr = $res['bib_number'] ?? '-';
                    $skaterNameStr = $res['skater_name'] ?? '-';
                    $clubNameStr = $res['team_name'] ?: ($res['club_name'] ?? '-');
                }

                $cityStr = $res['city'] ?? '-';
                $timeStr = (!empty($res['time']) && $res['time'] !== '00.00.000') ? $res['time'] : '-';
                $pointStr = (isset($res['point']) && $res['point'] !== null && $res['point'] !== '') ? $res['point'] : '-';

                fputcsv($output, [
                    $raceNumber,
                    $raceName,
                    strtoupper($classInfo['skate_class_name'] ?? '-'),
                    strtoupper($classInfo['group_name'] ?? '-'),
                    $genderLabel,
                    strtoupper($classInfo['distance_name'] ?? '-'),
                    strtoupper($targetRound),
                    $displayRank,
                    $juaraLabel,
                    $medaliLabel,
                    $bibStr,
                    strtoupper($skaterNameStr),
                    strtoupper($clubNameStr),
                    strtoupper($cityStr),
                    $timeStr,
                    $pointStr,
                    $statusStr
                ]);
            }
        }

        fclose($output);
        exit;
    }

    /**
     * Helper privat untuk mengumpulkan data pemenang / peserta Puspernas secara presisi
     */
    private function getPuspernasCertificateData($eventId, $limitRank = 'TOP3', $filterCategory = 'ALL', $filterStatus = 'all', $scope = 'juara') {
        $db = Database::getInstance()->getConnection();

        $stmtEvt = $db->prepare("SELECT * FROM roll_events WHERE id = ?");
        $stmtEvt->execute([$eventId]);
        $event = $stmtEvt->fetch(PDO::FETCH_ASSOC);
        if (!$event) return ['event' => null, 'items' => []];

        $whereClass = "WHERE ed.event_id = ?";
        $paramsClass = [$eventId];

        if ($filterStatus === 'published') {
            $whereClass .= " AND ed.result_status = 'Published'";
        }

        if ($filterCategory !== 'ALL' && !empty($filterCategory)) {
            $whereClass .= " AND sc.class_name = ?";
            $paramsClass[] = $filterCategory;
        }

        $stmtClasses = $db->prepare("
            SELECT ed.id, ed.race_number, ed.gender, ed.category_name, ed.custom_name,
                   d.distance_name, a.group_name, sc.class_name as skate_class_name
            FROM roll_event_details ed
            LEFT JOIN roll_ref_distances d ON ed.distance_id = d.id
            LEFT JOIN roll_ref_age_groups a ON ed.age_group_id = a.id
            LEFT JOIN roll_ref_skate_classes sc ON ed.skate_class_id = sc.id
            $whereClass
            ORDER BY CAST(ed.race_number AS UNSIGNED) ASC, ed.race_number ASC, ed.gender DESC, a.id ASC
        ");
        $stmtClasses->execute($paramsClass);
        $classes = $stmtClasses->fetchAll(PDO::FETCH_ASSOC);

        $stmtRounds = $db->prepare("
            SELECT DISTINCT round 
            FROM roll_pelotons 
            WHERE event_id = ? AND race_class_id = ? 
            ORDER BY CASE round 
                WHEN 'Kualifikasi' THEN 1 
                WHEN 'Perempat Final' THEN 2 
                WHEN 'Semi Final' THEN 3 
                WHEN 'Final' THEN 4 
                ELSE 5 END
        ");

        $stmtResRounds = $db->prepare("
            SELECT DISTINCT round 
            FROM roll_event_results 
            WHERE event_id = ? AND race_class_id = ? 
            ORDER BY CASE round 
                WHEN 'Kualifikasi' THEN 1 
                WHEN 'Perempat Final' THEN 2 
                WHEN 'Semi Final' THEN 3 
                WHEN 'Final' THEN 4 
                ELSE 5 END
        ");

        $items = [];
        $certCounter = 1;
        $eventYear = date('Y', strtotime($event['event_date_start'] ?? date('Y-m-d')));
        $cleanEventCode = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $event['event_name'] ?? 'EVENT'), 0, 8));

        foreach ($classes as $classInfo) {
            $classId = $classInfo['id'];

            $stmtRounds->execute([$eventId, $classId]);
            $rounds = $stmtRounds->fetchAll(PDO::FETCH_COLUMN);

            if (empty($rounds)) {
                $stmtResRounds->execute([$eventId, $classId]);
                $rounds = $stmtResRounds->fetchAll(PDO::FETCH_COLUMN);
            }

            if (empty($rounds)) continue;

            $targetRound = in_array('Final', $rounds) ? 'Final' : end($rounds);

            $dn = strtolower($classInfo['distance_name'] ?? '');
            $raceFormat = 'DTT';
            if (strpos($dn, 'eliminasi') !== false) {
                $raceFormat = 'ELIMINASI';
            } elseif (strpos($dn, 'ptp') !== false || strpos($dn, 'point') !== false) {
                $raceFormat = 'PTP';
            }
            $isRelay = (strpos($dn, 'relay') !== false || strpos($dn, 'pair') !== false);

            if ($raceFormat === 'ELIMINASI') {
                $orderBy = "ORDER BY CASE WHEN COALESCE(r.status, 'OK') = 'OK' THEN 0 ELSE 1 END ASC, CASE WHEN r.rank IS NULL OR CAST(r.rank AS CHAR) = '0' OR CAST(r.rank AS CHAR) = '' THEN 1 ELSE 0 END ASC, r.rank ASC, CASE WHEN r.time IS NULL OR r.time = '' OR r.time = '00.00.000' OR r.time = '00:00.000' THEN '99:99.999' ELSE r.time END ASC, CAST(REPLACE(p.heat_name, 'Heat ', '') AS UNSIGNED) ASC, p.start_grid ASC";
            } else if ($raceFormat === 'DTT') {
                $orderBy = "ORDER BY CASE WHEN COALESCE(r.status, 'OK') = 'OK' THEN 0 ELSE 1 END ASC, CASE WHEN r.rank IS NULL OR CAST(r.rank AS CHAR) = '0' OR CAST(r.rank AS CHAR) = '' THEN 1 ELSE 0 END ASC, r.rank ASC, CASE WHEN r.time IS NULL OR r.time = '' OR r.time = '00.00.000' OR r.time = '00:00.000' THEN 1 ELSE 0 END ASC, REPLACE(r.time, ':', '.') ASC, CAST(REPLACE(p.heat_name, 'Heat ', '') AS UNSIGNED) ASC, p.start_grid ASC";
            } else {
                $orderBy = "ORDER BY CASE WHEN COALESCE(r.status, 'OK') = 'OK' THEN 0 ELSE 1 END ASC, CASE WHEN r.rank IS NULL OR CAST(r.rank AS CHAR) = '0' OR CAST(r.rank AS CHAR) = '' THEN 1 ELSE 0 END ASC, r.rank ASC, r.point DESC, CASE WHEN r.time IS NULL OR r.time = '' OR r.time = '00.00.000' OR r.time = '00:00.000' THEN 1 ELSE 0 END ASC, REPLACE(r.time, ':', '.') ASC, CAST(REPLACE(p.heat_name, 'Heat ', '') AS UNSIGNED) ASC, p.start_grid ASC";
            }

            $stmtResults = $db->prepare("
                SELECT p.skater_id, e.bib_number, e.team_name, s.skater_name, s.gender, s.uid, s.birth_date,
                       s.asal_sekolah, s.kota_kabupaten, s.provinsi, c.city_province as city, c.club_name, p.heat_name, p.start_grid,
                       r.rank as heat_rank, r.rank, r.point, r.time, r.status, r.is_official, r.round, r.print_round_name
                FROM roll_pelotons p
                JOIN roll_entries e ON p.skater_id = e.skater_id AND p.race_class_id = e.race_class_id AND p.event_id = e.event_id
                JOIN roll_skaters s ON p.skater_id = s.id
                LEFT JOIN roll_clubs c ON s.club_id = c.id
                LEFT JOIN roll_event_results r ON p.event_id = r.event_id AND p.race_class_id = r.race_class_id AND p.skater_id = r.skater_id AND p.heat_name = r.heat_name AND p.round = r.round
                WHERE p.event_id = ? AND p.race_class_id = ? AND p.round = ?
                $orderBy
            ");
            $stmtResults->execute([$eventId, $classId, $targetRound]);
            $roundResults = $stmtResults->fetchAll(PDO::FETCH_ASSOC);

            if (empty($roundResults)) continue;

            $genderRaw = $classInfo['gender'] ?? '';
            $genderLabel = ($genderRaw === 'M' || $genderRaw === 'L' || strtolower($genderRaw) === 'putra') ? 'PUTRA' : 'PUTRI';
            $raceNumber = str_pad($classInfo['race_number'], 3, '0', STR_PAD_LEFT);
            $raceName = trim(($classInfo['skate_class_name'] ?? '') . ' ' . ($classInfo['group_name'] ?? '') . ' ' . $genderLabel . ' ' . ($classInfo['distance_name'] ?? ''));
            if (!empty($classInfo['custom_name'])) {
                $raceName = $classInfo['custom_name'] . ' (' . $raceName . ')';
            }

            $globalRank = 0;
            foreach ($roundResults as $res) {
                $statusStr = strtoupper($res['status'] ?? 'OK');
                $isOk = ($statusStr === 'OK' || empty($res['status']));

                if ($isOk) {
                    $globalRank++;
                }

                if ($scope === 'juara') {
                    if (!$isOk) continue;
                    if ($limitRank === 'TOP3' && $globalRank > 3) break;
                    if ($limitRank === 'TOP5' && $globalRank > 5) break;
                }

                $displayRank = $isOk ? $globalRank : '-';
                
                $juaraLabel = '-';
                $medaliLabel = '-';
                if ($isOk) {
                    if ($globalRank === 1) { $juaraLabel = 'JUARA 1'; $medaliLabel = 'EMAS'; }
                    elseif ($globalRank === 2) { $juaraLabel = 'JUARA 2'; $medaliLabel = 'PERAK'; }
                    elseif ($globalRank === 3) { $juaraLabel = 'JUARA 3'; $medaliLabel = 'PERUNGGU'; }
                    elseif ($globalRank === 4) { $juaraLabel = 'JUARA HARAPAN 1'; $medaliLabel = 'PIAGAM'; }
                    elseif ($globalRank === 5) { $juaraLabel = 'JUARA HARAPAN 2'; $medaliLabel = 'PIAGAM'; }
                    else { $juaraLabel = 'PERINGKAT ' . $globalRank; $medaliLabel = 'PARTISIPASI'; }
                } else {
                    $juaraLabel = $statusStr;
                    $medaliLabel = '-';
                }

                // Format Asal Sekolah + Kota + Provinsi Menjadi Satu Kesatuan
                $institusiPuspernas = \App\Helpers\SchoolHelper::formatInstitusi(
                    $res['asal_sekolah'],
                    $res['kota_kabupaten'],
                    $res['provinsi']
                );

                $noCert = sprintf("%03d/PUSPERNAS/ROLL/%s/%s", $certCounter++, $cleanEventCode, $eventYear);
                $timeStr = (!empty($res['time']) && $res['time'] !== '00.00.000') ? $res['time'] : '-';

                $items[] = [
                    'no' => $certCounter - 1,
                    'no_sertifikat' => $noCert,
                    'race_number' => $raceNumber,
                    'race_name' => $raceName,
                    'skate_class' => strtoupper($classInfo['skate_class_name'] ?? '-'),
                    'age_group' => strtoupper($classInfo['group_name'] ?? '-'),
                    'gender' => $genderLabel,
                    'distance' => strtoupper($classInfo['distance_name'] ?? '-'),
                    'round' => strtoupper($targetRound),
                    'rank' => $displayRank,
                    'juara' => $juaraLabel,
                    'medali' => $medaliLabel,
                    'bib' => $res['bib_number'] ?? '-',
                    'skater_name' => strtoupper($res['skater_name'] ?? '-'),
                    'uid' => $res['uid'] ?? '-',
                    'institusi_puspernas' => $institusiPuspernas,
                    'asal_sekolah' => strtoupper($res['asal_sekolah'] ?? '-'),
                    'kota_kabupaten' => strtoupper($res['kota_kabupaten'] ?? '-'),
                    'provinsi' => strtoupper($res['provinsi'] ?? '-'),
                    'club_name' => strtoupper($res['team_name'] ?: ($res['club_name'] ?? '-')),
                    'time' => $timeStr,
                    'point' => $res['point'] ?? '-',
                    'status' => $statusStr,
                    'participation_type' => $event['participation_type'] ?? 'club',
                    'event_name' => $event['event_name'] ?? '',
                    'event_date' => $event['event_date_start'] ?? '',
                    'location' => $event['location'] ?? ''
                ];
            }
        }

        return ['event' => $event, 'items' => $items];
    }

    /**
     * Ekspor CSV khusus Canva Bulk Create dengan data Institusi Puspernas sebagai 1 kesatuan
     */
    public function export_canva_puspernas() {
        $eventId = $_SESSION['roll_admin_active_event_id'] ?? 0;
        if ($eventId == 0) die("Event not selected.");

        $limitRank = $_GET['limit_rank'] ?? 'TOP3';
        $filterCategory = $_GET['category'] ?? 'ALL';
        $filterStatus = $_GET['status'] ?? 'all';
        $scope = $_GET['scope'] ?? 'juara';

        $data = $this->getPuspernasCertificateData($eventId, $limitRank, $filterCategory, $filterStatus, $scope);
        $event = $data['event'];
        $items = $data['items'];

        $cleanEvent = preg_replace('/[^a-zA-Z0-9_-]/', '_', $event['event_name'] ?? 'Event');
        $filename = "Sertifikat_Puspernas_Canva_{$cleanEvent}_" . date('Ymd_His') . ".csv";

        while (ob_get_level()) { ob_end_clean(); }

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $output = fopen('php://output', 'w');
        // UTF-8 BOM
        fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

        fputcsv($output, [
            'NO',
            'NO_SERTIFIKAT',
            'NAMA_ATLET',
            'UID',
            'INSTITUSI_PUSPERNAS',
            'ASAL_SEKOLAH',
            'KOTA_KABUPATEN',
            'PROVINSI',
            'KLUB_KONTINGEN',
            'NOMOR_LOMBA',
            'KATEGORI',
            'KELOMPOK_UMUR',
            'GENDER',
            'PERINGKAT',
            'JUARA',
            'MEDALI',
            'CATATAN_WAKTU',
            'BIB',
            'NAMA_EVENT',
            'TANGGAL_EVENT',
            'LOKASI_EVENT'
        ]);

        foreach ($items as $row) {
            fputcsv($output, [
                $row['no'],
                $row['no_sertifikat'],
                $row['skater_name'],
                $row['uid'],
                $row['institusi_puspernas'],
                $row['asal_sekolah'],
                $row['kota_kabupaten'],
                $row['provinsi'],
                $row['club_name'],
                $row['race_name'],
                $row['skate_class'],
                $row['age_group'],
                $row['gender'],
                $row['rank'],
                $row['juara'],
                $row['medali'],
                $row['time'],
                $row['bib'],
                $row['event_name'],
                $row['event_date'],
                $row['location']
            ]);
        }

        fclose($output);
        exit;
    }

    /**
     * Cetak Langsung Lembar Piagam Resmi A4 Lanskap di Browser
     */
    public function print_certificates() {
        $eventId = $_SESSION['roll_admin_active_event_id'] ?? 0;
        if ($eventId == 0) die("Event not selected.");

        $limitRank = $_GET['limit_rank'] ?? 'TOP3';
        $filterCategory = $_GET['category'] ?? 'ALL';
        $filterStatus = $_GET['status'] ?? 'all';
        $scope = $_GET['scope'] ?? 'juara';

        $data = $this->getPuspernasCertificateData($eventId, $limitRank, $filterCategory, $filterStatus, $scope);
        
        return $this->view('roll/admin/export/print_certificates', [
            'event' => $data['event'],
            'certificates' => $data['items'],
            'limitRank' => $limitRank,
            'scope' => $scope
        ]);
    }

    /**
     * Panel Wasit & Juri: Rekapitulasi Jumlah Atlet/Tim per Nomor Lomba & Proyeksi Seri.
     */
    public function referee() {
        $db = Database::getInstance()->getConnection();
        $eventId = (int)($_SESSION['roll_admin_active_event_id'] ?? 0);
        if ($eventId <= 0) {
            $_SESSION['flash_message'] = "Pilih Event terlebih dahulu!";
            $_SESSION['flash_type'] = "warning";
            header("Location: " . getenv('APP_URL') . "/roll/admin/dashboard");
            exit;
        }

        $filters = [
            'category' => $_GET['category'] ?? 'ALL',
            'scope'    => ($_GET['scope'] ?? 'paid') === 'all' ? 'all' : 'paid',
            'status'   => $_GET['status'] ?? 'all',
            'search'   => trim((string)($_GET['search'] ?? '')),
        ];

        $data = \App\Helpers\RollRefereeHelper::buildRaceClassParticipantSummary($db, $eventId, $filters);
        $data['filters'] = $filters;
        $data['eventId'] = $eventId;

        return $this->view('roll/admin/export/referee', $data);
    }

    /**
     * Cetak A4 Rekap Jumlah Atlet per Nomor Lomba untuk Technical Meeting & Chief Referee.
     */
    public function print_referee_summary() {
        $db = Database::getInstance()->getConnection();
        $eventId = (int)($_SESSION['roll_admin_active_event_id'] ?? 0);
        if ($eventId <= 0) die("Event not selected.");

        $filters = [
            'category' => $_GET['category'] ?? 'ALL',
            'scope'    => ($_GET['scope'] ?? 'paid') === 'all' ? 'all' : 'paid',
            'status'   => $_GET['status'] ?? 'all',
            'search'   => trim((string)($_GET['search'] ?? '')),
        ];

        $data = \App\Helpers\RollRefereeHelper::buildRaceClassParticipantSummary($db, $eventId, $filters);
        $data['filters'] = $filters;

        return $this->view('roll/admin/export/print_referee_summary', $data);
    }

    /**
     * Export CSV Rekap Jumlah Atlet & Tim per Nomor Lomba.
     */
    public function export_referee_csv() {
        $db = Database::getInstance()->getConnection();
        $eventId = (int)($_SESSION['roll_admin_active_event_id'] ?? 0);
        if ($eventId <= 0) die("Event not selected.");

        $filters = [
            'category' => $_GET['category'] ?? 'ALL',
            'scope'    => ($_GET['scope'] ?? 'paid') === 'all' ? 'all' : 'paid',
            'status'   => $_GET['status'] ?? 'all',
            'search'   => trim((string)($_GET['search'] ?? '')),
        ];

        $data = \App\Helpers\RollRefereeHelper::buildRaceClassParticipantSummary($db, $eventId, $filters);
        $table = \App\Helpers\RollRefereeHelper::buildExportTable($data);
        $safeName = preg_replace('/[^A-Za-z0-9_-]+/', '_', (string)($data['event']['event_name'] ?? ('Event_' . $eventId)));
        $filename = 'Rekap_Nomor_Lomba_Wasit_' . $safeName . '_' . date('Ymd_His') . '.csv';

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo "\xEF\xBB\xBF";

        $out = fopen('php://output', 'w');
        fputcsv($out, $table['headers']);
        foreach ($table['rows'] as $row) {
            fputcsv($out, $row);
        }
        fputcsv($out, $table['total_row']);
        fclose($out);
        exit;
    }

    /**
     * Export Excel (.xls) terformat rapi untuk Rekap Jumlah Atlet & Tim per Nomor Lomba.
     */
    public function export_referee_excel() {
        $db = Database::getInstance()->getConnection();
        $eventId = (int)($_SESSION['roll_admin_active_event_id'] ?? 0);
        if ($eventId <= 0) die("Event not selected.");

        $filters = [
            'category' => $_GET['category'] ?? 'ALL',
            'scope'    => ($_GET['scope'] ?? 'paid') === 'all' ? 'all' : 'paid',
            'status'   => $_GET['status'] ?? 'all',
            'search'   => trim((string)($_GET['search'] ?? '')),
        ];

        $data = \App\Helpers\RollRefereeHelper::buildRaceClassParticipantSummary($db, $eventId, $filters);
        $safeName = preg_replace('/[^A-Za-z0-9_-]+/', '_', (string)($data['event']['event_name'] ?? ('Event_' . $eventId)));
        $filename = 'Rekap_Nomor_Lomba_Wasit_' . $safeName . '_' . date('Ymd_His') . '.xls';

        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        echo \App\Helpers\RollRefereeHelper::renderExcelSpreadsheetXml($data);
        exit;
    }

    /**
     * Cetak A4 Lembar Kerja Operasional Wasit & Juri (Call Room Checklist, Blanko Juri, & Form DQ).
     */
    public function print_judge_sheets() {
        $db = Database::getInstance()->getConnection();
        $eventId = (int)($_SESSION['roll_admin_active_event_id'] ?? 0);
        if ($eventId <= 0) die("Event not selected.");

        $mode = strtolower((string)($_GET['mode'] ?? 'judge'));
        if (!in_array($mode, ['callroom', 'judge', 'dq'], true)) {
            $mode = 'judge';
        }

        $filters = [
            'category'      => $_GET['category'] ?? 'ALL',
            'race_class_id' => (int)($_GET['race_class_id'] ?? 0),
            'search'        => trim((string)($_GET['search'] ?? '')),
        ];

        $data = \App\Helpers\RollRefereeHelper::buildRefereeWorksheetData($db, $eventId, $filters);
        $data['mode'] = $mode;
        $data['filters'] = $filters;

        return $this->view('roll/admin/export/print_judge_sheets', $data);
    }
}
