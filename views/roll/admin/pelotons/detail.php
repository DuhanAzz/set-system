<?php
// FILE: views/roll/admin/pelotons/detail.php

// Variables dari controller: $event, $classData, $classId, $heatsByRound, $unseeded, $mechanism, $raceType
$isHeat = ($mechanism === 'heat');
$isStartingList = ($mechanism === 'starting_list');
$event = $event ?? [];

$teamDistCheck = (string)($classData['distance_name'] ?? '');
$teamQuotasList = $teamQuotas ?? \App\Helpers\RollTeamHelper::getDefaultQuotas();
$isTeamRace = (\App\Helpers\RollTeamHelper::classifyDistance($teamDistCheck) !== null);
$teamQuota = $isTeamRace ? \App\Helpers\RollTeamHelper::getQuotaForDistance($teamDistCheck, $teamQuotasList) : ['inti' => 1, 'cadangan' => 0, 'max' => 1];
$isPemula = \App\Helpers\RollScheduleHelper::isPemulaTimedBlock((string)($classData['roller_name'] ?? ''), (string)($classData['group_name'] ?? ''), (string)($classData['distance_name'] ?? ''));

$raceNumStr = str_pad((string)($classData['race_number'] ?? ''), 3, '0', STR_PAD_LEFT);
$classTitleMiddle = trim(
    (!empty($classData['custom_name']) ? $classData['custom_name'] : ($classData['group_name'] ?? '')) .
    ' - ' . ($classData['gender'] ?? '') .
    ' - ' . ($classData['distance_name'] ?? '')
);

// Babak tersedia & babak aktif
$availableRounds = [];
foreach (['Kualifikasi', 'Perempat Final', 'Semi Final', 'Final'] as $rnd) {
    if (!empty($heatsByRound[$rnd])) {
        $availableRounds[] = $rnd;
    }
}
$requestedRound = trim((string)($_GET['round'] ?? ''));
$activeRound = ($requestedRound !== '' && in_array($requestedRound, $availableRounds, true))
    ? $requestedRound
    : ($availableRounds[0] ?? null);
$hasAnyHeat = !empty($availableRounds);

$startingListEntries = [];
if ($isStartingList) {
    foreach ($heatsByRound as $rnd => $heats) {
        foreach ($heats as $heatName => $members) {
            foreach ($members as $m) {
                $startingListEntries[] = $m;
            }
        }
    }
    if (empty($startingListEntries)) {
        $startingListEntries = $unseeded;
    }
}

$activeHeats = $activeRound ? ($heatsByRound[$activeRound] ?? []) : [];
$roundMeta = $isStartingList
    ? ['label' => 'FINAL', 'is_direct_final' => true]
    : \App\Helpers\RollScheduleHelper::resolveRaceBookRoundMeta((string)($activeRound ?: 'Kualifikasi'), $activeHeats, [
        'race_type'       => $raceType ?? '',
        'is_pemula'       => $isPemula,
        'distance_name'   => $classData['distance_name'] ?? '',
        'roller_name'     => $classData['roller_name'] ?? '',
        'group_name'      => $classData['group_name'] ?? '',
        'dtt_mode'        => $classData['dtt_mode'] ?? null,
        'dtt_final_quota' => $classData['dtt_final_quota'] ?? null,
        'schedule_config' => $eventSchedConfig ?? [],
    ]);

// Header logos, sponsor logos, dan tanggal event (seragam dengan live_result_sheet mode=racebook)
$rawHeader = !empty($event['header_logos']) ? json_decode($event['header_logos'], true) : [];
$headerLogos = ['left' => [], 'center' => [], 'right' => []];
if (isset($rawHeader[0]) && !is_array($rawHeader[0])) {
    $headerLogos['left'] = $rawHeader;
} elseif (is_array($rawHeader)) {
    $headerLogos = array_merge($headerLogos, $rawHeader);
}
$sponsors = !empty($event['sponsor_logos']) ? json_decode($event['sponsor_logos'], true) : [];
if (!is_array($sponsors)) $sponsors = [];

$dateStr = '';
$startTs = strtotime((string)($event['event_date_start'] ?? ''));
$endTs = strtotime((string)($event['event_date_end'] ?? ''));
if ($startTs && $endTs) {
    $indMonths = ['JANUARI','FEBRUARI','MARET','APRIL','MEI','JUNI','JULI','AGUSTUS','SEPTEMBER','OKTOBER','NOVEMBER','DESEMBER'];
    $m1 = $indMonths[(int)date('n', $startTs) - 1];
    $m2 = $indMonths[(int)date('n', $endTs) - 1];
    $dateStr = (date('m Y', $startTs) === date('m Y', $endTs))
        ? date('d', $startTs) . ' - ' . date('d', $endTs) . ' ' . $m2 . ' ' . date('Y', $endTs)
        : date('d', $startTs) . ' ' . $m1 . ' - ' . date('d', $endTs) . ' ' . $m2 . ' ' . date('Y', $endTs);
}
$isPrintStandalone = !empty($isPrintStandalone);
$backUrl = getenv('APP_URL') . '/roll/admin/pelotons/detail?class_id=' . (int)$classId . ($activeRound ? '&round=' . urlencode($activeRound) : '');
$printUrl = $backUrl . '&print=1';
?>
<?php if ($isPrintStandalone): ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RACE <?= htmlspecialchars($raceNumStr) ?> - <?= htmlspecialchars($classTitleMiddle) ?> (<?= htmlspecialchars($roundMeta['label']) ?>)</title>
    <link rel="icon" type="image/png" href="<?= getenv('APP_URL') ?>/favicon.png?v=2">
<?php endif; ?>

<style>
<?php if ($isPrintStandalone): ?>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 64px 15px 40px 15px; background: #334155; font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; }
    .standalone-bar { position: fixed; top: 14px; left: 50%; transform: translateX(-50%); z-index: 1000; background: rgba(15, 23, 42, 0.95); border: 1px solid #334155; border-radius: 9999px; padding: 8px 18px; display: flex; align-items: center; gap: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.45); }
    .standalone-btn { border: none; border-radius: 9999px; padding: 7px 14px; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
    .standalone-btn-back { background: #1e293b; color: #e2e8f0; }
    .standalone-btn-print { background: #059669; color: #fff; }
<?php endif; ?>
    /* FORMAT RACE BOOK IDENTIK DENGAN LIVE RESULT (mode=racebook) */
    .racebook-sheet {
        width: 210mm;
        min-height: 297mm;
        background: white;
        padding: 8mm 8mm 5mm 8mm;
        margin: 0 auto;
        position: relative;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.25);
        display: flex;
        flex-direction: column;
        color: #0f172a;
        font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
        font-size: 10pt;
    }
    table.master-layout { width: 100%; border: none; border-collapse: collapse; }
    table.master-layout > thead > tr > td,
    table.master-layout > tbody > tr > td,
    table.master-layout > tfoot > tr > td { padding: 0; border: none; vertical-align: top; }

    .kop-surat { width: 100%; border: none; margin-bottom: 14px; border-bottom: 3px double #000; padding-bottom: 10px; margin-top: 0; }
    .kop-surat td { padding: 0; border: none; }

    .rb-class-header { display: flex; justify-content: space-between; align-items: flex-end; border-bottom: 2px solid #000; padding-bottom: 2px; margin-bottom: 4px; margin-top: 10px; page-break-inside: avoid; }
    .rb-class-left { display: flex; flex-direction: column; gap: 2px; min-width: 120px; }
    .rb-race-badge { font-size: 9pt; font-weight: 900; background: #000; color: #fff; display: inline-block; padding: 2px 6px; border-radius: 4px 4px 0 0; align-self: flex-start; }
    .rb-class-date { font-size: 7.5pt; font-weight: bold; color: #555; }
    .rb-class-center { flex-grow: 1; text-align: center; font-size: 13pt; font-weight: 900; text-transform: uppercase; color: #000; font-style: italic; line-height: 1.2; }
    .rb-class-right { min-width: 120px; text-align: right; font-size: 9pt; font-weight: 900; color: #000; text-transform: uppercase; }

    .heat-title { font-size: 9pt; font-weight: 900; text-transform: uppercase; margin-bottom: 2px; margin-top: 6px; border-bottom: 1px dashed #000; padding-bottom: 2px; }
    .rb-table { table-layout: fixed; width: 100%; border-collapse: collapse; font-size: 10pt; margin-bottom: 3mm; margin-top: 1mm; border: 1px solid #000; }
    .rb-table th { border: 1px solid #000; padding: 4px; background: #f0f0f0; font-weight: bold; font-size: 9pt; text-transform: uppercase; color: #000; overflow-wrap: break-word; }
    .rb-table td { border: 1px solid #000; padding: 4px; vertical-align: middle; color: #000; font-size: 10pt; overflow-wrap: break-word; }
    .badge-cadangan { display: inline-block; margin-left: 5px; padding: 1px 4px; font-size: 6.5pt; font-weight: 900; text-transform: uppercase; background-color: #fef3c7; color: #92400e; border: 1px solid #d97706; border-radius: 2px; vertical-align: middle; }
    .row-cadangan { background-color: #fffbeb; }

    .sponsor-footer { position: relative; margin-top: auto; text-align: center; border-top: 1px dashed #ccc; padding-top: 10px; width: 100%; }
    .sponsor-footer img { width: 90px; height: 34px; max-width: 90px; max-height: 34px; object-fit: contain; object-position: center; margin: 2px 6px; vertical-align: middle; }
    .footer-spacer { display: none; }

    @media print {
        @page { margin: 0; size: A4 portrait; }
        html, body {
            background: white !important;
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            min-height: 0 !important;
            height: auto !important;
        }
        body > *:not(#main-wrapper):not(.racebook-sheet) { display: none !important; }
        .print-hidden, .no-print, aside, header, nav, #logo-sidebar, #globalConfirmModal { display: none !important; }
        #main-wrapper {
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            max-width: none !important;
            min-height: 0 !important;
            height: auto !important;
            background: white !important;
            display: block !important;
        }
        .racebook-sheet {
            box-sizing: border-box !important;
            margin: 0 auto !important;
            box-shadow: none !important;
            border: none !important;
            display: block !important;
            width: 210mm !important;
            max-width: 100% !important;
            min-height: 0 !important;
            height: auto !important;
            overflow: visible !important;
            padding: 8mm 8mm 5mm 8mm !important;
        }
        .sponsor-footer { position: fixed !important; bottom: 0 !important; left: 8mm !important; right: 8mm !important; width: auto !important; background: white !important; margin-top: 0 !important; padding-bottom: 5mm !important; z-index: 1000 !important; }
        .footer-spacer { display: block; height: 80px; }
        * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
    }
</style>

<?php if ($isPrintStandalone): ?>
</head>
<body>
<div class="standalone-bar print-hidden">
    <a href="<?= htmlspecialchars($backUrl) ?>" onclick="if (window.opener) { window.close(); return false; }" class="standalone-btn standalone-btn-back">⬅ Tutup</a>
    <button type="button" onclick="window.print()" class="standalone-btn standalone-btn-print">🖨️ Cetak / PDF</button>
</div>
<?php else: ?>
<div class="max-w-7xl mx-auto mb-6 flex flex-col sm:flex-row justify-between items-center gap-4 print-hidden px-4">
    <div>
        <a href="<?= getenv('APP_URL') ?>/roll/admin/pelotons" class="bg-slate-800 text-white px-4 py-2.5 rounded-xl font-bold text-xs uppercase tracking-widest hover:bg-slate-700 transition inline-flex items-center gap-2">
            <span>⬅</span> Kembali
        </a>
    </div>
    
    <div class="flex flex-wrap items-center justify-center gap-2">
        <?php if($raceType === 'time_trial'): ?>
            <div class="bg-blue-50 text-blue-700 px-4 py-2 rounded-xl border border-blue-200 text-xs font-black uppercase tracking-widest flex items-center gap-2">
                <span>⏱️</span> Time Trial
            </div>
        <?php elseif($isStartingList): ?>
            <div class="bg-purple-50 text-purple-700 px-4 py-2 rounded-xl border border-purple-200 text-xs font-black uppercase tracking-widest flex items-center gap-2">
                <span>📋</span> Starting List
            </div>
        <?php else: ?>
            <div class="bg-orange-50 text-orange-700 px-4 py-2 rounded-xl border border-orange-200 text-xs font-black uppercase tracking-widest flex items-center gap-2">
                <span>🔥</span> Heat System
            </div>
        <?php endif; ?>

        <?php if (count($availableRounds) > 1): ?>
            <div class="flex items-center gap-1 bg-slate-100 p-1 rounded-xl border border-slate-200">
                <?php foreach ($availableRounds as $rOpt): ?>
                    <a href="<?= getenv('APP_URL') ?>/roll/admin/pelotons/detail?class_id=<?= (int)$classId ?>&round=<?= urlencode($rOpt) ?>"
                       class="px-3 py-1.5 rounded-lg text-[10px] font-black uppercase tracking-wider transition <?= $rOpt === $activeRound ? 'bg-slate-900 text-white shadow-sm' : 'text-slate-600 hover:bg-white' ?>">
                        <?= htmlspecialchars($rOpt) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <a href="<?= htmlspecialchars($printUrl) ?>" target="_blank" rel="noopener" class="bg-emerald-600 text-white px-6 py-2.5 rounded-xl font-bold text-xs uppercase tracking-widest hover:bg-emerald-500 transition shadow-lg inline-flex items-center gap-2">
        <span>🖨️</span> Cetak Halaman
    </a>
</div>
<?php endif; ?>

<!-- KERTAS A4 RACE BOOK (IDENTIK DENGAN LIVE RESULT MODE=RACEBOOK) -->
<div class="racebook-sheet overflow-x-auto">
    <table class="master-layout">
        <!-- REPEATING KOP SURAT -->
        <thead>
            <tr>
                <td>
                    <table class="kop-surat">
                        <tr>
                            <td style="width: 25%; text-align: left; vertical-align: middle;">
                                <?php if(!empty($headerLogos['left'])): ?>
                                    <?php foreach($headerLogos['left'] as $logo): ?>
                                        <img src="<?= getenv('APP_URL') ?>/<?= ltrim(str_replace('public/', '', $logo), '/') ?>" style="height: 60px; max-width: 100px; object-fit: contain; margin-right: 5px; display: inline-block;">
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </td>
                            <td style="width: 50%; text-align: center; vertical-align: middle;">
                                <?php if(!empty($headerLogos['center'])): ?>
                                    <div style="margin-bottom: 10px;">
                                    <?php foreach($headerLogos['center'] as $logo): ?>
                                        <img src="<?= getenv('APP_URL') ?>/<?= ltrim(str_replace('public/', '', $logo), '/') ?>" style="height: 60px; max-width: 100px; object-fit: contain; margin: 0 5px; display: inline-block;">
                                    <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                                <h1 style="margin: 0; font-size: 16pt; font-weight: bold; text-transform: uppercase;">STARTLIST / RACE BOOK</h1>
                                <?php if (!empty($event['event_name'])): ?>
                                    <p style="margin: 5px 0 0 0; font-size: 12pt; font-weight: bold; color: #333;"><?= htmlspecialchars($event['event_name']) ?></p>
                                <?php endif; ?>
                            </td>
                            <td style="width: 25%; text-align: right; vertical-align: middle;">
                                <?php if(!empty($headerLogos['right'])): ?>
                                    <?php foreach($headerLogos['right'] as $logo): ?>
                                        <img src="<?= getenv('APP_URL') ?>/<?= ltrim(str_replace('public/', '', $logo), '/') ?>" style="height: 60px; max-width: 100px; object-fit: contain; margin-left: 5px; display: inline-block;">
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </thead>

        <!-- MAIN CONTENT -->
        <tbody>
            <tr>
                <td>
                    <div class="rb-class-header">
                        <div class="rb-class-left">
                            <div class="rb-race-badge">RACE <?= htmlspecialchars($raceNumStr) ?></div>
                            <?php if ($dateStr): ?>
                                <div class="rb-class-date"><?= htmlspecialchars($dateStr) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="rb-class-center"><?= htmlspecialchars($classTitleMiddle) ?></div>
                        <div class="rb-class-right"><?= htmlspecialchars($roundMeta['label']) ?></div>
                    </div>

                    <?php if($isHeat): ?>
                        <?php if(!$hasAnyHeat): ?>
                            <div style="text-align:center; padding: 50px; font-weight:bold; color: #888;">BELUM ADA HEAT PADA KELAS INI</div>
                        <?php else: ?>
                            <?php foreach(['Kualifikasi', 'Perempat Final', 'Semi Final', 'Final'] as $rnd): 
                                if ($rnd !== $activeRound) continue;
                                $roundHeats = $heatsByRound[$rnd] ?? [];
                                if(empty($roundHeats)) continue;
                            ?>
                                <?php foreach($roundHeats as $heatName => $members):
                                    $displayHeatTitle = ($roundMeta['is_direct_final'] && count($roundHeats) === 1 && stripos((string)$heatName, 'heat') === 0)
                                        ? 'Final'
                                        : $heatName;
                                    $teamGroups = $isTeamRace ? \App\Helpers\RollTeamHelper::groupEntriesByTeam($members, $teamQuotasList) : [];
                                    $participantLabelCount = $isTeamRace ? count($teamGroups) . ' TIM' : count($members) . ' ATLET';
                                ?>
                                    <div class="heat-title">
                                        <?= htmlspecialchars($displayHeatTitle) ?>
                                        <span style="font-size: 8pt; color: #666; font-weight: normal; margin-left: 10px;">(<?= $participantLabelCount ?>)</span>
                                    </div>

                                    <table class="rb-table">
                                        <thead>
                                            <tr>
                                                <th style="width: 40px; text-align: center;">NO</th>
                                                <?php if($isTeamRace): ?>
                                                    <th style="width: 20%; text-align: left;">NAMA TIM</th>
                                                <?php endif; ?>
                                                <th style="width: 60px; text-align: center;">NO. BIB</th>
                                                <th style="width: <?= $isTeamRace ? '24%' : '38%' ?>; text-align: left;">NAMA ATLET</th>
                                                <th style="text-align: left;">KLUB / KONTINGEN</th>
                                                <th style="width: 44px; text-align: center; font-size: 8pt;">KET</th>
                                                <th style="width: 130px; text-align: center;">HASIL</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if($isTeamRace): ?>
                                                <?php 
                                                $teamIndex = 1;
                                                foreach($teamGroups as $tg): 
                                                    $teamMembers = $tg['members'];
                                                    $first = true;
                                                    $rowspan = count($teamMembers);
                                                    $teamDisplayName = !empty($tg['display_name']) && $tg['display_name'] !== 'Tanpa Tim' && $tg['display_name'] !== '-'
                                                        ? $tg['display_name']
                                                        : 'Regu ' . $teamIndex;
                                                    $teamHasFs = false;
                                                    foreach ($teamMembers as $tmCheck) {
                                                        if (!empty($tmCheck['has_fs'])) { $teamHasFs = true; break; }
                                                    }
                                                    foreach($teamMembers as $memberIdx => $m):
                                                        $isCadangan = \App\Helpers\RollTeamHelper::isReserveMember($m, $memberIdx, $teamQuota);
                                                ?>
                                                <tr class="<?= $isCadangan ? 'row-cadangan' : '' ?>">
                                                    <?php if($first): ?>
                                                        <td rowspan="<?= $rowspan ?>" style="text-align: center; font-weight: bold; font-size: 11pt;"><?= $teamIndex ?></td>
                                                        <td rowspan="<?= $rowspan ?>" style="font-weight: bold; text-transform: uppercase;"><?= htmlspecialchars($teamDisplayName) ?></td>
                                                    <?php endif; ?>
                                                    <td style="text-align: center; font-weight: bold; font-size: 12pt; background-color: #f8fafc;"><?= htmlspecialchars($m['bib_number'] ?? '-') ?></td>
                                                    <td style="font-weight: bold; text-transform: uppercase;">
                                                        <?= htmlspecialchars($m['skater_name']) ?>
                                                        <?php if($isCadangan): ?><span class="badge-cadangan">Cadangan</span><?php endif; ?>
                                                    </td>
                                                    <td style="font-weight: bold; color: #444;"><?= htmlspecialchars($m['club_name'] ?? '-') ?></td>
                                                    <?php if($first): ?>
                                                        <td rowspan="<?= $rowspan ?>" style="text-align: center; padding: 2px; font-size: 8pt; font-weight: 900; color: #dc2626;"><?= $teamHasFs ? 'FS 1' : '&nbsp;' ?></td>
                                                        <td rowspan="<?= $rowspan ?>" style="text-align: center;">&nbsp;</td>
                                                    <?php endif; ?>
                                                </tr>
                                                <?php 
                                                    $first = false;
                                                    endforeach; 
                                                    $teamIndex++;
                                                endforeach; 
                                                ?>
                                            <?php else: ?>
                                                <?php foreach($members as $idx => $m): ?>
                                                <tr>
                                                    <td style="text-align: center; font-weight: bold; font-size: 11pt;"><?= htmlspecialchars($m['start_grid'] ?? ($idx + 1)) ?></td>
                                                    <td style="text-align: center; font-weight: bold; font-size: 12pt; background-color: #f8fafc;"><?= htmlspecialchars($m['bib_number'] ?? '-') ?></td>
                                                    <td style="font-weight: bold; text-transform: uppercase;"><?= htmlspecialchars($m['skater_name']) ?></td>
                                                    <td style="font-weight: bold; color: #444;"><?= htmlspecialchars($m['club_name'] ?? '-') ?></td>
                                                    <td style="text-align: center; padding: 2px; font-size: 8pt; font-weight: 900; color: #dc2626;"><?= !empty($m['has_fs']) ? 'FS 1' : '&nbsp;' ?></td>
                                                    <td style="text-align: center;">&nbsp;</td>
                                                </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                            <?php if(empty($members)): ?>
                                                <tr><td colspan="<?= $isTeamRace ? 7 : 6 ?>" style="text-align: center; padding: 10px; color: #888;">&lt;Belum ada atlet&gt;</td></tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    <?php else: ?>
                        <?php if(empty($startingListEntries)): ?>
                            <div style="text-align:center; padding: 50px; font-weight:bold; color: #888;">BELUM ADA DATA STARTING LIST</div>
                        <?php else: ?>
                            <?php 
                            $startingHeats = $activeRound ? ($heatsByRound[$activeRound] ?? []) : ($heatsByRound['Kualifikasi'] ?? []);
                            if(empty($startingHeats) && !empty($unseeded)) {
                                $startingHeats['Final'] = $unseeded;
                            }
                            foreach($startingHeats as $grpName => $grpMembers):
                                $teamGroups = $isTeamRace ? \App\Helpers\RollTeamHelper::groupEntriesByTeam($grpMembers, $teamQuotasList) : [];
                                $participantLabelCount = $isTeamRace ? count($teamGroups) . ' TIM' : count($grpMembers) . ' ATLET';
                            ?>
                                <div class="heat-title">
                                    <?= htmlspecialchars($grpName) ?>
                                    <span style="font-size: 8pt; color: #666; font-weight: normal; margin-left: 10px;">(<?= $participantLabelCount ?>)</span>
                                </div>

                                <table class="rb-table">
                                    <thead>
                                        <tr>
                                            <th style="width: 40px; text-align: center;">NO</th>
                                            <?php if($isTeamRace): ?>
                                                <th style="width: 20%; text-align: left;">NAMA TIM</th>
                                            <?php endif; ?>
                                            <th style="width: 60px; text-align: center;">NO. BIB</th>
                                            <th style="width: <?= $isTeamRace ? '24%' : '38%' ?>; text-align: left;">NAMA ATLET</th>
                                            <th style="text-align: left;">KLUB / KONTINGEN</th>
                                            <th style="width: 44px; text-align: center; font-size: 8pt;">KET</th>
                                            <th style="width: 130px; text-align: center;">HASIL</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if($isTeamRace): ?>
                                            <?php 
                                            $teamIndex = 1;
                                            foreach($teamGroups as $tg): 
                                                $teamMembers = $tg['members'];
                                                $first = true;
                                                $rowspan = count($teamMembers);
                                                $teamDisplayName = !empty($tg['display_name']) && $tg['display_name'] !== 'Tanpa Tim' && $tg['display_name'] !== '-'
                                                    ? $tg['display_name']
                                                    : 'Regu ' . $teamIndex;
                                                $teamHasFs = false;
                                                foreach ($teamMembers as $tmCheck) {
                                                    if (!empty($tmCheck['has_fs'])) { $teamHasFs = true; break; }
                                                }
                                                foreach($teamMembers as $memberIdx => $m):
                                                    $isCadangan = \App\Helpers\RollTeamHelper::isReserveMember($m, $memberIdx, $teamQuota);
                                            ?>
                                            <tr class="<?= $isCadangan ? 'row-cadangan' : '' ?>">
                                                <?php if($first): ?>
                                                    <td rowspan="<?= $rowspan ?>" style="text-align: center; font-weight: bold; font-size: 11pt;"><?= $teamIndex ?></td>
                                                    <td rowspan="<?= $rowspan ?>" style="font-weight: bold; text-transform: uppercase;"><?= htmlspecialchars($teamDisplayName) ?></td>
                                                <?php endif; ?>
                                                <td style="text-align: center; font-weight: bold; font-size: 12pt; background-color: #f8fafc;"><?= htmlspecialchars($m['bib_number'] ?? '-') ?></td>
                                                <td style="font-weight: bold; text-transform: uppercase;">
                                                    <?= htmlspecialchars($m['skater_name']) ?>
                                                    <?php if($isCadangan): ?><span class="badge-cadangan">Cadangan</span><?php endif; ?>
                                                </td>
                                                <td style="font-weight: bold; color: #444;"><?= htmlspecialchars($m['club_name'] ?? '-') ?></td>
                                                <?php if($first): ?>
                                                    <td rowspan="<?= $rowspan ?>" style="text-align: center; padding: 2px; font-size: 8pt; font-weight: 900; color: #dc2626;"><?= $teamHasFs ? 'FS 1' : '&nbsp;' ?></td>
                                                    <td rowspan="<?= $rowspan ?>" style="text-align: center;">&nbsp;</td>
                                                <?php endif; ?>
                                            </tr>
                                            <?php 
                                                $first = false;
                                                endforeach; 
                                                $teamIndex++;
                                            endforeach; 
                                            ?>
                                        <?php elseif ($isPemula): ?>
                                            <?php
                                            $byGroup = [];
                                            foreach ($grpMembers as $m) {
                                                $g = $m['group_name'] ?? 'Lainnya';
                                                $byGroup[$g][] = $m;
                                            }
                                            $overallIndex = 1;
                                            foreach ($byGroup as $gName => $gMembers):
                                            ?>
                                                <tr>
                                                    <td colspan="6" style="background-color: #e2e8f0; font-weight: bold; text-align: center; font-size: 9pt; padding: 4px; border: 1px solid #000; text-transform: uppercase;">
                                                        <?= htmlspecialchars($gName) ?>
                                                    </td>
                                                </tr>
                                                <?php foreach ($gMembers as $m): ?>
                                                <tr>
                                                    <td style="text-align: center; font-weight: bold; font-size: 11pt;"><?= $raceType === 'time_trial' ? $overallIndex++ : htmlspecialchars($m['start_grid'] ?? '-') ?></td>
                                                    <td style="text-align: center; font-weight: bold; font-size: 12pt; background-color: #f8fafc;"><?= htmlspecialchars($m['bib_number'] ?? '-') ?></td>
                                                    <td style="font-weight: bold; text-transform: uppercase;"><?= htmlspecialchars($m['skater_name']) ?></td>
                                                    <td style="font-weight: bold; color: #444;"><?= htmlspecialchars($m['club_name'] ?? '-') ?></td>
                                                    <td style="text-align: center; padding: 2px; font-size: 8pt; font-weight: 900; color: #dc2626;"><?= !empty($m['has_fs']) ? 'FS 1' : '&nbsp;' ?></td>
                                                    <td style="text-align: center;">&nbsp;</td>
                                                </tr>
                                                <?php endforeach; ?>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <?php foreach($grpMembers as $idx => $m): ?>
                                            <tr>
                                                <td style="text-align: center; font-weight: bold; font-size: 11pt;"><?= $raceType === 'time_trial' ? ($idx + 1) : htmlspecialchars($m['start_grid'] ?? '-') ?></td>
                                                <td style="text-align: center; font-weight: bold; font-size: 12pt; background-color: #f8fafc;"><?= htmlspecialchars($m['bib_number'] ?? '-') ?></td>
                                                <td style="font-weight: bold; text-transform: uppercase;"><?= htmlspecialchars($m['skater_name']) ?></td>
                                                <td style="font-weight: bold; color: #444;"><?= htmlspecialchars($m['club_name'] ?? '-') ?></td>
                                                <td style="text-align: center; padding: 2px; font-size: 8pt; font-weight: 900; color: #dc2626;"><?= !empty($m['has_fs']) ? 'FS 1' : '&nbsp;' ?></td>
                                                <td style="text-align: center;">&nbsp;</td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    <?php endif; ?>
                </td>
            </tr>
        </tbody>

        <!-- SPACER FOR FIXED FOOTER ON PRINT -->
        <tfoot>
            <tr>
                <td>
                    <div class="footer-spacer"></div>
                </td>
            </tr>
        </tfoot>
    </table>

    <!-- SPONSOR FOOTER -->
    <div class="sponsor-footer">
        <?php if(!empty($sponsors)): ?>
            <p style="font-size: 8pt; color: #888; margin: 0 0 5px 0; text-transform: uppercase; font-weight: bold; letter-spacing: 2px;">Supported By</p>
            <div style="display: flex; flex-wrap: wrap; justify-content: center; align-items: center;">
                <?php foreach($sponsors as $sponsor): ?>
                    <img src="<?= getenv('APP_URL') ?>/<?= ltrim(str_replace('public/', '', $sponsor), '/') ?>" alt="Sponsor">
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <div style="position: absolute; bottom: 0; right: 0; font-size: 7.5pt; color: #555; font-style: italic;">
            Dicetak pada: <?php 
                $tz = new DateTimeZone('Asia/Jakarta');
                $dt = new DateTime('now', $tz);
                echo $dt->format('d/m/Y H:i:s') . ' WIB';
            ?>
        </div>
    </div>
</div>
<?php if ($isPrintStandalone): ?>
<script>
    window.addEventListener('load', function () {
        setTimeout(function () { window.print(); }, 250);
    });
</script>
</body>
</html>
<?php endif; ?>
