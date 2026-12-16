<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>R<?= htmlspecialchars($classInfo['race_number']) ?> - <?= htmlspecialchars($classInfo['distance_name'] ?? $classInfo['distance'] ?? '') ?> - <?= htmlspecialchars($classInfo['group_name'] ?? '') ?> - <?= htmlspecialchars($classInfo['gender'] ?? '') ?> (<?= htmlspecialchars($classInfo['roller_name'] ?? '') ?>)</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* --- RESET & COLOR SETTINGS --- */
        * { box-sizing: border-box; }
        
        body {
            margin: 0; padding: 0;
            background-color: #525659;
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 10pt;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            color-adjust: exact !important;
        }

        /* --- STRUKTUR KERTAS (A4) --- */
        .sheet {
            width: 210mm;
            min-height: 297mm;
            background: white;
            margin: 30px auto;
            /* Padding atas 8mm, Kiri-Kanan 8mm, Bawah 5mm agar area lebih luas */
            padding: 8mm 8mm 5mm 8mm; 
            position: relative;
            box-shadow: 0 0 15px rgba(0,0,0,0.5);
            display: flex;
            flex-direction: column;
        }

        /* --- HEADER (KOP SURAT) --- */
        .kop-surat { width: 100%; border: none; margin-bottom: 20px; border-bottom: 3px double #000; padding-bottom: 10px; margin-top: 0; }
        .kop-surat td { padding: 0; border: none; }
        
        /* --- MAIN TABLE --- */
        table.master-layout { width: 100%; border: none; border-collapse: collapse; flex-grow: 1; }
        table.master-layout > thead > tr > td { padding: 0; border: none; }
        table.master-layout > tbody > tr > td { padding: 0; border: none; }
        table.master-layout > tfoot > tr > td { padding: 0; border: none; }

        table.schedule-table { width: 100%; border-collapse: collapse; margin-top: 10px; page-break-inside: auto; }
        table.schedule-table tr { page-break-inside: avoid; page-break-after: auto; }
        table.schedule-table thead { display: table-header-group; }
        table.schedule-table th, table.schedule-table td { border: 1px solid #000; padding: 6px; text-align: left; font-size: 10pt; }
        table.schedule-table th { background-color: #f0f0f0; font-weight: bold; text-transform: uppercase; font-size: 9pt; }
        
        .text-center { text-align: center; }
        .font-bold { font-weight: bold; }

        /* --- FOOTER --- */
        .sponsor-footer {
            margin-top: auto; /* Push to bottom in flex container */
            text-align: center;
            border-top: 1px dashed #ccc;
            padding-top: 10px;
            width: 100%;
        }
        .sponsor-footer img { 
            width: 90px;
            height: 34px;
            max-width: 90px;
            max-height: 34px;
            object-fit: contain;
            object-position: center;
            margin: 2px 6px;
            vertical-align: middle;
        }

        .btn-print {
            position: fixed; top: 20px; right: 20px; z-index: 9999;
            background: #0f172a; color: white; border: none; padding: 12px 24px;
            border-radius: 8px; font-weight: bold; cursor: pointer;
            box-shadow: 0 4px 12px rgba(0,0,0,0.3); text-transform: uppercase;
            transition: transform 0.2s ease;
        }
        .btn-close {
            position: fixed; top: 20px; right: 180px; z-index: 9999;
            background: #475569; color: white; border: none; padding: 12px 24px;
            border-radius: 8px; font-weight: bold; cursor: pointer;
            box-shadow: 0 4px 12px rgba(0,0,0,0.3); text-transform: uppercase;
            transition: transform 0.2s ease;
        }
        .btn-print:hover, .btn-close:hover { transform: scale(1.05); }

        .btn-switch-stack {
            position: fixed; top: 20px; left: 20px; z-index: 9999;
            display: flex; flex-direction: column; gap: 6px; align-items: flex-start;
        }
        .btn-switch-wrap {
            display: inline-flex; gap: 4px; padding: 4px;
            background: rgba(15, 23, 42, 0.92); border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
        }
        .btn-switch {
            padding: 8px 14px; border-radius: 7px; font-size: 9pt; font-weight: bold;
            text-decoration: none; text-transform: uppercase; letter-spacing: 0.4px;
            color: #cbd5e1; transition: all 0.15s ease; white-space: nowrap;
        }
        .btn-switch:hover { color: #fff; background: rgba(255,255,255,0.1); }
        .btn-switch.active { background: #2563eb; color: #fff; }
        .btn-switch.active-split { background: #d97706; color: #fff; }
        .mix-section-title {
            font-size: 10pt; font-weight: 900; text-transform: uppercase; letter-spacing: 0.6px;
            margin-top: 12px; margin-bottom: 4px; padding: 4px 8px;
            border-left: 4px solid #0f172a; background: #f1f5f9; color: #0f172a;
        }
        .mix-section-title.is-mix { border-left-color: #d97706; background: #fffbeb; color: #92400e; }

        @media print {
            body { background: white; margin: 0; }
            .sheet {
                margin: 0; box-shadow: none; border: none; display: block;
                position: static !important; /* CRITICAL: ensures fixed footer anchors to the page */
            }
            .sponsor-footer {
                position: fixed;
                bottom: 0;
                left: 8mm; /* Sesuaikan dengan padding kertas */
                right: 8mm;
                width: auto;
                background: white;
                margin-top: 0;
                padding-bottom: 5mm; /* Jarak ke ujung bawah kertas */
                z-index: 1000;
            }
            .footer-spacer {
                display: block;
                height: 80px; /* Jarak kosong di akhir tabel agar tidak tertimpa footer fixed */
            }
            .btn-print, .btn-close, .btn-switch-wrap, .no-print { display: none !important; }
            /* Matikan margin bawaan browser agar menggunakan padding dari .sheet */
            @page { margin: 0; size: A4; }
            * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
        }
    </style>
</head>
<body>

    <button onclick="window.print()" class="btn-print"><i class="fas fa-print"></i> Cetak Dokumen</button>
    <button onclick="window.close()" class="btn-close"><i class="fas fa-times"></i> Tutup</button>

    <?php
    $isPemulaClass = !empty($isPemula) || \App\Helpers\RollMedalHelper::isPemulaClass($classInfo ?? []);
    $pemulaView = ($pemulaView ?? ($_GET['pemula_view'] ?? 'podium')) === 'full' ? 'full' : 'podium';
    $isPemulaPodiumOnly = $isPemulaClass && empty($isRaceBook) && $pemulaView !== 'full';
    if (!empty($isRelay) || ($isPemulaClass && empty($isRaceBook))):
        $switchParams = $_GET;
    ?>
    <div class="btn-switch-stack no-print">
        <?php if (!empty($isRelay)):
            $mixMode = ($mixMode ?? 'combined') === 'split' ? 'split' : 'combined';
            $mixParams = $switchParams;
            unset($mixParams['mix_mode']);
            $combinedUrl = '?' . http_build_query(array_merge($mixParams, ['mix_mode' => 'combined']));
            $splitUrl    = '?' . http_build_query(array_merge($mixParams, ['mix_mode' => 'split']));
        ?>
        <div class="btn-switch-wrap" title="Mode tampilan Relay Murni & Relay Mix">
            <a href="<?= htmlspecialchars($combinedUrl) ?>" class="btn-switch <?= $mixMode === 'combined' ? 'active' : '' ?>">
                🔗 Gabung Murni + Mix
            </a>
            <a href="<?= htmlspecialchars($splitUrl) ?>" class="btn-switch <?= $mixMode === 'split' ? 'active-split' : '' ?>">
                ✂️ Pisah Murni &amp; Mix
            </a>
        </div>
        <?php endif; ?>
        <?php if ($isPemulaClass && empty($isRaceBook)):
            $pemParams = $switchParams;
            unset($pemParams['pemula_view']);
            $podiumUrl = '?' . http_build_query(array_merge($pemParams, ['pemula_view' => 'podium']));
            $fullUrl   = '?' . http_build_query(array_merge($pemParams, ['pemula_view' => 'full']));
        ?>
        <div class="btn-switch-wrap" title="Mode tampilan hasil Pemula">
            <a href="<?= htmlspecialchars($podiumUrl) ?>" class="btn-switch <?= $pemulaView === 'podium' ? 'active' : '' ?>">
                🏆 Podium 1-3 (Tanpa Waktu)
            </a>
            <a href="<?= htmlspecialchars($fullUrl) ?>" class="btn-switch <?= $pemulaView === 'full' ? 'active-split' : '' ?>">
                📋 Semua + Waktu
            </a>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php
    $rawHeader = !empty($event['header_logos']) ? json_decode($event['header_logos'], true) : [];
    $headerLogos = ['left' => [], 'center' => [], 'right' => []];
    if (isset($rawHeader[0]) && !is_array($rawHeader[0])) {
        $headerLogos['left'] = $rawHeader;
    } else {
        $headerLogos = array_merge($headerLogos, $rawHeader);
    }
    
    $sponsors = !empty($event['sponsor_logos']) ? json_decode($event['sponsor_logos'], true) : [];
    ?>

    <div class="sheet">
        <!-- Master table layout to enforce repeating headers and footers -->
        <table class="master-layout">
            
            <!-- REPEATING HEADER -->
            <thead>
                <tr>
                    <td>
                        <table class="kop-surat">
                            <tr>
                                <td style="width: 25%; text-align: left; vertical-align: middle;">
                                    <?php if(!empty($headerLogos['left'])): ?>
                                        <?php foreach($headerLogos['left'] as $logo): ?>
                                            <img src="<?= getenv('APP_URL') ?>/<?= ltrim(str_replace('public/', '', $logo), '/') ?>" style="height: 60px; max-width: 100px; object-fit: contain; margin-right: 5px;">
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </td>
                                <td style="width: 50%; text-align: center; vertical-align: middle;">
                                    <?php if(!empty($headerLogos['center'])): ?>
                                        <div style="margin-bottom: 10px;">
                                        <?php foreach($headerLogos['center'] as $logo): ?>
                                            <img src="<?= getenv('APP_URL') ?>/<?= ltrim(str_replace('public/', '', $logo), '/') ?>" style="height: 60px; max-width: 100px; object-fit: contain; margin: 0 5px;">
                                        <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                    <h1 style="margin: 0; font-size: 16pt; text-transform: uppercase;">
                                        <?= isset($isRaceBook) && $isRaceBook ? 'STARTLIST / RACE BOOK' : 'Hasil Perlombaan' ?>
                                    </h1>
                                    <p style="margin: 5px 0 0 0; font-size: 12pt; font-weight: bold; color: #333;"><?= htmlspecialchars($event['event_name']) ?></p>
                                </td>
                                <td style="width: 25%; text-align: right; vertical-align: middle;">
                                    <?php if(!empty($headerLogos['right'])): ?>
                                        <?php foreach($headerLogos['right'] as $logo): ?>
                                            <img src="<?= getenv('APP_URL') ?>/<?= ltrim(str_replace('public/', '', $logo), '/') ?>" style="height: 60px; max-width: 100px; object-fit: contain; margin-left: 5px;">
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
                        <?php 
                        $currentRound = 'KUALIFIKASI';
                        if (!empty($results) && !empty($results[0])) {
                            if (!empty($results[0]['print_round_name'])) {
                                $currentRound = $results[0]['print_round_name'];
                            } elseif (!empty($results[0]['round'])) {
                                $currentRound = $results[0]['round'];
                            }
                        }
                        ?>
                        <?php if(!isset($isRaceBook) || !$isRaceBook): ?>
                        <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 5px;">
                            <div style="font-size: 11pt; font-weight: bold; color: #333; text-align: left; text-transform: uppercase;">
                                R<?= htmlspecialchars($classInfo['race_number']) ?> - 
                                <?= htmlspecialchars($classInfo['distance_name'] ?? $classInfo['distance'] ?? '') ?> - 
                                <?= htmlspecialchars($classInfo['group_name'] ?? '') ?> - 
                                <?= htmlspecialchars($classInfo['gender'] ?? '') ?> 
                                (<?= htmlspecialchars($classInfo['roller_name'] ?? '') ?>)
                            </div>
                            <div style="font-size: 11pt; font-weight: bold; color: #333; text-align: right; text-transform: uppercase;">
                                <?= htmlspecialchars($currentRound) ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        <?php if(isset($isRaceBook) && $isRaceBook): 
                            // Group by Heat Name
                            $heats = [];
                            foreach ($results as $r) {
                                $h = $r['heat_name'] ?? 'Final';
                                $heats[$h][] = $r;
                            }
                            
                            $isHeat = (stripos($currentRound, 'Final') === false);
                            
                            if (empty($heats)): ?>
                                <table class="schedule-table">
                                    <tr><td class="text-center">Belum ada startlist.</td></tr>
                                </table>
                            <?php else: ?>
                                <?php
                                $start = strtotime($event['event_date_start'] ?? '');
                                $end = strtotime($event['event_date_end'] ?? '');
                                $dateStr = '';
                                if ($start && $end) {
                                    $ind = ['JANUARI','FEBRUARI','MARET','APRIL','MEI','JUNI','JULI','AGUSTUS','SEPTEMBER','OKTOBER','NOVEMBER','DESEMBER'];
                                    $m1 = $ind[date('n', $start)-1];
                                    $m2 = $ind[date('n', $end)-1];
                                    if (date('m Y', $start) == date('m Y', $end)) {
                                        $dateStr = date('d', $start) . ' - ' . date('d', $end) . ' ' . $m2 . ' ' . date('Y', $end);
                                    } else {
                                        $dateStr = date('d', $start) . ' ' . $m1 . ' - ' . date('d', $end) . ' ' . $m2 . ' ' . date('Y', $end);
                                    }
                                }
                                ?>
                                <div style="display: flex; justify-content: space-between; align-items: flex-end; border-bottom: 2px solid #000; padding-bottom: 2px; margin-bottom: 4px; margin-top: 10px; page-break-inside: avoid;">
                                    <div style="display: flex; flex-direction: column; gap: 2px; min-width: 120px;">
                                        <div style="font-size: 9pt; font-weight: 900; background: #000; color: #fff; display: inline-block; padding: 2px 6px; border-radius: 4px 4px 0 0; align-self: flex-start;">RACE <?= htmlspecialchars(str_pad($classInfo['race_number'], 3, '0', STR_PAD_LEFT)) ?></div>
                                        <?php if($dateStr): ?>
                                            <div style="font-size: 7.5pt; font-weight: bold; color: #555;"><?= $dateStr ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div style="flex-grow: 1; text-align: center;">
                                        <div style="font-size: 13pt; font-weight: 900; text-transform: uppercase; color: #000; font-style: italic;">
                                            <?= htmlspecialchars($classInfo['group_name'] ?? '') ?> - <?= htmlspecialchars($classInfo['gender'] ?? '') ?> - <?= htmlspecialchars($classInfo['distance_name'] ?? $classInfo['distance'] ?? '') ?>
                                        </div>
                                    </div>
                                    <div style="min-width: 120px; text-align: right; font-size: 9pt; font-weight: 900; color: #000; text-transform: uppercase;">
                                        <?= htmlspecialchars($currentRound) ?>
                                    </div>
                                </div>
                                
                                <?php
                                $mixMode = ($mixMode ?? 'combined') === 'split' ? 'split' : 'combined';
                                $renderClubHtml = static function (array $res): string {
                                    if (!empty($res['is_mix_club']) && !empty($res['members'])) {
                                        $clubs = array_map(fn($m) => htmlspecialchars((string)($m['club_name'] ?? '-')), $res['members']);
                                        return implode('<br>', $clubs);
                                    }
                                    return htmlspecialchars((string)($res['club_name'] ?? '-'));
                                };
                                $renderRaceBookHeatTable = static function (array $rows, bool $isRelayFlag) use ($renderClubHtml): void {
                                ?>
                                    <table style="table-layout: fixed; width: 100%; border-collapse: collapse; font-size: 10pt; margin-bottom: 2mm; margin-top: 1mm; border: 1px solid #000;">
                                        <thead>
                                            <tr>
                                                <th style="width: 40px; text-align: center; border: 1px solid #000; padding: 4px; background: #f0f0f0; font-weight: bold; font-size: 9pt;">NO</th>
                                                <?php if($isRelayFlag): ?>
                                                <th style="width: 20%; border: 1px solid #000; padding: 4px; background: #f0f0f0; font-weight: bold; font-size: 9pt; text-align: left;">NAMA TIM</th>
                                                <?php endif; ?>
                                                <th style="width: 60px; text-align: center; border: 1px solid #000; padding: 4px; background: #f0f0f0; font-weight: bold; font-size: 9pt;">NO. BIB</th>
                                                <th style="width: <?= $isRelayFlag ? '24%' : '38%' ?>; border: 1px solid #000; padding: 4px; background: #f0f0f0; font-weight: bold; font-size: 9pt; text-align: left;">NAMA ATLET</th>
                                                <th style="border: 1px solid #000; padding: 4px; background: #f0f0f0; font-weight: bold; font-size: 9pt; text-align: left;">KLUB / KONTINGEN</th>
                                                <th style="width: 44px; text-align: center; border: 1px solid #000; padding: 4px; background: #f0f0f0; font-weight: bold; font-size: 8pt;">KET</th>
                                                <th style="width: 130px; text-align: center; border: 1px solid #000; padding: 4px; background: #f0f0f0; font-weight: bold; font-size: 9pt;">HASIL</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if(empty($rows)): ?>
                                                <tr><td colspan="<?= $isRelayFlag ? 7 : 6 ?>" class="text-center" style="padding: 8px; border: 1px solid #000;">Tidak ada peserta.</td></tr>
                                            <?php else: foreach ($rows as $idx => $res):
                                                $rbStatus = strtoupper(trim((string)($res['status'] ?? '')));
                                                $rbHasFs = !empty($res['has_fs']) || in_array($rbStatus, ['FS 1', 'FS'], true);
                                            ?>
                                            <tr>
                                                <td style="text-align: center; border: 1px solid #000; padding: 4px; font-weight: bold; font-size: 11pt; vertical-align: middle;"><?= ($idx + 1) ?></td>
                                                <?php if($isRelayFlag): ?>
                                                <td style="border: 1px solid #000; padding: 4px; font-weight: bold; text-transform: uppercase; vertical-align: middle;">
                                                    <?= htmlspecialchars($res['team_name'] ?: $res['club_name']) ?>
                                                    <?php if(!empty($res['is_mix_club'])): ?><div style="font-size: 7pt; color: #b45309; font-weight: 900;">MIX CLUB</div><?php endif; ?>
                                                </td>
                                                <?php endif; ?>
                                                <td style="text-align: center; border: 1px solid #000; padding: 4px; font-weight: bold; font-size: 12pt; background-color: #f8fafc; vertical-align: middle;">
                                                    <?php if(!empty($res['is_team_grouped']) && !empty($res['members'])): ?>
                                                        <?php foreach($res['members'] as $midx => $m): ?>
                                                            <?= htmlspecialchars($m['bib'] ?? '-') ?><?= $midx < count($res['members']) - 1 ? '<br>' : '' ?>
                                                        <?php endforeach; ?>
                                                    <?php else: ?>
                                                        <?= htmlspecialchars($res['bib_number'] ?? '-') ?>
                                                    <?php endif; ?>
                                                </td>
                                                <td style="border: 1px solid #000; padding: 4px; font-weight: bold; text-transform: uppercase; vertical-align: middle;">
                                                    <?php if(!empty($res['is_team_grouped']) && !empty($res['members'])): ?>
                                                        <?php foreach($res['members'] as $midx => $m): ?>
                                                            <?= htmlspecialchars($m['name'] ?? '-') ?><?= $midx < count($res['members']) - 1 ? '<br>' : '' ?>
                                                        <?php endforeach; ?>
                                                    <?php else: ?>
                                                        <?= htmlspecialchars($res['skater_name'] ?? '-') ?>
                                                    <?php endif; ?>
                                                </td>
                                                <td style="border: 1px solid #000; padding: 4px; font-weight: bold; color: #444; vertical-align: middle;"><?= $renderClubHtml($res) ?></td>
                                                <td style="text-align: center; border: 1px solid #000; padding: 2px; vertical-align: middle; font-size: 8pt; font-weight: 900; color: #dc2626;"><?= $rbHasFs ? 'FS 1' : '&nbsp;' ?></td>
                                                <td style="text-align: center; border: 1px solid #000; padding: 4px; vertical-align: middle;">&nbsp;</td>
                                            </tr>
                                            <?php endforeach; endif; ?>
                                        </tbody>
                                    </table>
                                <?php }; ?>

                                <?php foreach ($heats as $heatName => $heatMembers):
                                    $isRelayFlag = !empty($isRelay);
                                    $finalHeatMembers = $isRelayFlag
                                        ? \App\Helpers\RollTeamHelper::groupResultRowsForDisplay($heatMembers, true, null, (string)($classInfo['distance_name'] ?? ''))
                                        : $heatMembers;
                                ?>
                                    <div style="font-size: 9pt; font-weight: 900; text-transform: uppercase; margin-bottom: 2px; margin-top: 4px; border-bottom: 1px dashed #000; padding-bottom: 2px;">
                                        <?= htmlspecialchars($heatName) ?> <span style="font-size: 8pt; color: #666; font-weight: normal; margin-left: 10px;">(<?= $isRelayFlag ? count($finalHeatMembers) . ' TIM / ' . count($heatMembers) . ' ATLET' : count($heatMembers) . ' ATLET' ?>)</span>
                                    </div>
                                    <?php if ($isRelayFlag && $mixMode === 'split'):
                                        $parts = \App\Helpers\RollTeamHelper::partitionMixAndPureTeams($finalHeatMembers);
                                    ?>
                                        <div class="mix-section-title">Relay Murni (Klub)</div>
                                        <?php $renderRaceBookHeatTable($parts['pure'], true); ?>
                                        <div class="mix-section-title is-mix">Relay Mix (Gabungan Klub)</div>
                                        <?php $renderRaceBookHeatTable($parts['mix'], true); ?>
                                    <?php else: ?>
                                        <?php $renderRaceBookHeatTable($finalHeatMembers, $isRelayFlag); ?>
                                    <?php endif; ?>
                                <?php endforeach; 
                            endif; ?>
                        <?php else: ?>
                        <?php
                            $mixMode = ($mixMode ?? 'combined') === 'split' ? 'split' : 'combined';
                            $renderClubHtml = static function (array $res): string {
                                if (!empty($res['is_mix_club']) && !empty($res['members'])) {
                                    $clubs = array_map(fn($m) => htmlspecialchars((string)($m['club_name'] ?? '-')), $res['members']);
                                    return implode('<br>', $clubs);
                                }
                                return htmlspecialchars((string)($res['club_name'] ?? '-'));
                            };
                            $renderResultTable = static function (array $rows, bool $useSavedRank, string $emptyMsg) use ($isRelay, $raceFormat, $renderClubHtml, $isPemulaPodiumOnly): void {
                                $isRelayFlag = !empty($isRelay);
                                $showPoinCol = !$isPemulaPodiumOnly && isset($raceFormat) && $raceFormat === 'PTP';
                                $showTimeCol = !$isPemulaPodiumOnly;
                                if ($isPemulaPodiumOnly) {
                                    $rows = \App\Helpers\RollMedalHelper::filterPemulaPodiumRows($rows, $useSavedRank);
                                }
                                $colSpan = 4 + ($isRelayFlag ? 1 : 0) + ($showPoinCol ? 1 : 0) + ($showTimeCol ? 1 : 0);
                        ?>
                        <table class="schedule-table">
                            <thead>
                                <tr>
                                    <th class="text-center" style="width: 50px;">Rank</th>
                                    <?php if($isRelayFlag): ?>
                                    <th>Nama Tim</th>
                                    <?php endif; ?>
                                    <th class="text-center" style="width: 50px;">BIB</th>
                                    <th>Nama Atlet</th>
                                    <th>Klub</th>
                                    <?php if($showPoinCol): ?>
                                    <th class="text-center" style="width: 60px;">Poin</th>
                                    <?php endif; ?>
                                    <?php if($showTimeCol): ?>
                                    <th class="text-center" style="width: 80px;">Waktu</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($rows)): ?>
                                    <tr>
                                        <td colspan="<?= $colSpan ?>" class="text-center font-bold" style="padding: 10px;"><?= htmlspecialchars($emptyMsg) ?></td>
                                    </tr>
                                <?php else:
                                    $globalRank = 0;
                                    foreach ($rows as $res):
                                        $statusStr = strtoupper(trim((string)($res['status'] ?? 'OK')));
                                        $isOkFinish = \App\Helpers\RollMedalHelper::isOkStatus($statusStr);
                                        $isSfRr = \App\Helpers\RollMedalHelper::isSportFaultStatus($statusStr);
                                        if ($isPemulaPodiumOnly && isset($res['_pemula_rank'])) {
                                            $displayRank = (int)$res['_pemula_rank'];
                                        } elseif ($isOkFinish) {
                                            $globalRank++;
                                            $displayRank = $useSavedRank
                                                ? ((($res['rank'] ?? 0) > 0) ? $res['rank'] : '-')
                                                : $globalRank;
                                        } else {
                                            $displayRank = $statusStr;
                                        }
                                        $isFS = $isOkFinish && (in_array($statusStr, ['FS 1', 'FS'], true) || !empty($res['has_fs']));

                                        if ($useSavedRank) {
                                            $displayTime = '-';
                                            if ($isOkFinish && (!empty($res['time']) || $isSfRr)) {
                                                $displayTime = !empty($res['time']) ? htmlspecialchars($res['time']) : '-';
                                                if ($isFS) {
                                                    $displayTime .= ' <span style="font-size: 8pt; font-weight: bold; color: #dc2626; margin-left: 2px;">fs1</span>';
                                                }
                                                if ($isSfRr) {
                                                    $displayTime .= ' <span style="font-size: 8pt; font-weight: bold; color: #6d28d9; margin-left: 2px;">SF(RR)</span>';
                                                }
                                            } elseif (!$isOkFinish) {
                                                $displayTime = '<strong>' . htmlspecialchars($statusStr) . '</strong>';
                                            }
                                        } else {
                                            $displayTime = htmlspecialchars($res['time'] ?? '00.00.000');
                                            if ($isOkFinish && $isFS && !empty($res['time']) && $res['time'] !== '00.00.000') {
                                                $displayTime .= ' <span style="font-size: 8pt; font-weight: bold; color: #dc2626; margin-left: 2px;">fs1</span>';
                                            }
                                            if ($isOkFinish && $isSfRr) {
                                                if (empty($res['time']) || $res['time'] === '00.00.000') {
                                                    $displayTime = '-';
                                                }
                                                $displayTime .= ' <span style="font-size: 8pt; font-weight: bold; color: #6d28d9; margin-left: 2px;">SF(RR)</span>';
                                            } elseif (!$isOkFinish) {
                                                $displayTime = '<strong>' . htmlspecialchars($statusStr) . '</strong>';
                                            }
                                        }
                                ?>
                                    <tr>
                                        <td class="text-center font-bold" style="font-size: 12pt; vertical-align: middle;"><?= htmlspecialchars((string)$displayRank) ?></td>
                                        <?php if($isRelayFlag): ?>
                                        <td class="font-bold" style="vertical-align: middle; text-transform: uppercase;">
                                            <?= htmlspecialchars($res['team_name'] ?: $res['club_name']) ?>
                                            <?php if(!empty($res['is_mix_club'])): ?><div style="font-size: 7pt; color: #b45309; font-weight: 900;">MIX CLUB</div><?php endif; ?>
                                        </td>
                                        <?php endif; ?>
                                        <td class="text-center font-bold" style="font-size: 12pt; vertical-align: middle;">
                                            <?php if(!empty($res['is_team_grouped']) && !empty($res['members'])): ?>
                                                <?php foreach($res['members'] as $idx => $m): ?>
                                                    <?= htmlspecialchars($m['bib'] ?? '-') ?><?= $idx < count($res['members']) - 1 ? '<br>' : '' ?>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <?= htmlspecialchars($res['bib_number'] ?? '-') ?>
                                            <?php endif; ?>
                                        </td>
                                        <td class="font-bold" style="vertical-align: middle;">
                                            <?php if(!empty($res['is_team_grouped']) && !empty($res['members'])): ?>
                                                <?php foreach($res['members'] as $idx => $m): ?>
                                                    <?= htmlspecialchars($m['name'] ?? '-') ?><?= $idx < count($res['members']) - 1 ? '<br>' : '' ?>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <?= htmlspecialchars($res['skater_name'] ?? '-') ?>
                                            <?php endif; ?>
                                        </td>
                                        <td style="vertical-align: middle;"><?= $renderClubHtml($res) ?></td>
                                        <?php if($showPoinCol): ?>
                                        <td class="text-center font-bold" style="font-size: 11pt; vertical-align: middle;"><?= htmlspecialchars($res['point'] ?? '0') ?></td>
                                        <?php endif; ?>
                                        <?php if($showTimeCol): ?>
                                        <td class="text-center font-bold" style="font-size: 11pt; vertical-align: middle;"><?= $displayTime ?></td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                        <?php
                            };

                            if (isset($isPerHeat) && $isPerHeat):
                                $heats = [];
                                foreach ($results as $res) {
                                    $heats[$res['heat_name']][] = $res;
                                }
                                foreach ($heats as $heatName => $heatResults):
                                    $finalList = !empty($isRelay)
                                        ? \App\Helpers\RollTeamHelper::groupResultRowsForDisplay($heatResults, true, null, (string)($classInfo['distance_name'] ?? ''))
                                        : $heatResults;
                        ?>
                        <div style="font-size: 11pt; font-weight: 900; text-transform: uppercase; margin-bottom: 5px; margin-top: 15px; border-bottom: 2px solid #000; padding-bottom: 3px; display: flex; justify-content: space-between; align-items: center;">
                            <div><?= htmlspecialchars($heatName) ?></div>
                        </div>
                        <?php if (!empty($isRelay) && $mixMode === 'split'):
                            $parts = \App\Helpers\RollTeamHelper::partitionMixAndPureTeams($finalList);
                        ?>
                            <div class="mix-section-title">Relay Murni (Klub)</div>
                            <?php $renderResultTable($parts['pure'], true, 'Tidak ada peserta Relay Murni di heat ini.'); ?>
                            <div class="mix-section-title is-mix">Relay Mix (Gabungan Klub)</div>
                            <?php $renderResultTable($parts['mix'], true, 'Tidak ada peserta Relay Mix di heat ini.'); ?>
                        <?php else: ?>
                            <?php $renderResultTable($finalList, true, 'Belum ada hasil untuk heat ini.'); ?>
                        <?php endif; ?>
                        <?php endforeach; else:
                            $finalList = !empty($isRelay)
                                ? \App\Helpers\RollTeamHelper::groupResultRowsForDisplay($results, true, null, (string)($classInfo['distance_name'] ?? ''))
                                : $results;
                            if (!empty($isRelay) && $mixMode === 'split'):
                                $parts = \App\Helpers\RollTeamHelper::partitionMixAndPureTeams($finalList);
                        ?>
                            <div class="mix-section-title">🏅 Hasil Relay Murni (Klub)</div>
                            <?php $renderResultTable($parts['pure'], false, 'Tidak ada hasil Relay Murni pada nomor ini.'); ?>
                            <div class="mix-section-title is-mix">🤝 Hasil Relay Mix (Gabungan Klub)</div>
                            <?php $renderResultTable($parts['mix'], false, 'Tidak ada hasil Relay Mix pada nomor ini.'); ?>
                        <?php else: ?>
                            <?php $renderResultTable($finalList, false, 'Belum ada hasil perlombaan.'); ?>
                        <?php endif; endif; endif; ?>

                    </td>
                </tr>
            </tbody>

            <!-- REPEATING FOOTER SPACER -->
            <tfoot>
                <tr>
                    <td>
                        <div class="footer-spacer"></div>
                    </td>
                </tr>
            </tfoot>
        </table>

        <!-- ACTUAL FIXED FOOTER -->
        <div class="sponsor-footer" style="position: relative;">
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
</body>
</html>
