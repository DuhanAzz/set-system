<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>R<?= htmlspecialchars($classInfo['race_number'] ?? '') ?> - <?= htmlspecialchars($classInfo['distance_name'] ?? $classInfo['distance'] ?? '') ?> - <?= htmlspecialchars($classInfo['group_name'] ?? '') ?> - <?= htmlspecialchars($classInfo['gender'] ?? '') ?> (<?= htmlspecialchars($classInfo['roller_name'] ?? '') ?>) - <?= htmlspecialchars($event['event_name'] ?? 'Live Result') ?></title>
    <link rel="icon" type="image/png" href="<?= getenv('APP_URL') ?>/favicon.png?v=2">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* --- RESET & BASIC STYLES --- */
        * { box-sizing: border-box; }
        
        body {
            margin: 0; padding: 0;
            background-color: #334155;
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 10pt;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            color-adjust: exact !important;
            color: #0f172a;
        }

        /* --- OUTER CONTAINER --- */
        .sheet-container {
            width: 100%;
            display: flex;
            justify-content: center;
            padding: 70px 15px 90px 15px; /* Spasi untuk top bar dan bottom bar */
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        /* --- STRUKTUR KERTAS (A4) --- */
        .sheet {
            width: 210mm;
            min-height: 297mm;
            background: white;
            padding: 8mm 8mm 5mm 8mm; 
            position: relative;
            box-shadow: 0 10px 30px rgba(0,0,0,0.4);
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
            transition: transform 0.2s ease, zoom 0.2s ease;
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
            margin-top: auto;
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

        /* --- DESKTOP FLOATING BAR --- */
        .desktop-bar {
            position: fixed;
            top: 16px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 1000;
            background: rgba(15, 23, 42, 0.95);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(51, 65, 85, 0.8);
            border-radius: 9999px;
            padding: 8px 20px;
            display: flex;
            align-items: center;
            gap: 16px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.5);
            color: #f8fafc;
        }
        .desktop-bar a.btn-back {
            color: #cbd5e1;
            text-decoration: none;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: color 0.2s ease;
        }
        .desktop-bar a.btn-back:hover { color: #f97316; }
        .desktop-bar .divider { width: 1px; height: 16px; background-color: #475569; }
        .desktop-bar .class-tag { font-size: 11px; font-weight: 700; color: #e2e8f0; display: flex; align-items: center; gap: 8px; }
        .desktop-bar .class-tag .badge {
            background: #f97316;
            color: #fff;
            padding: 2px 7px;
            border-radius: 6px;
            font-weight: 900;
            font-size: 10px;
        }
        .desktop-bar select {
            background: #1e293b;
            color: #f8fafc;
            border: 1px solid #475569;
            border-radius: 8px;
            padding: 5px 10px;
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
            outline: none;
        }
        .desktop-bar .btn-print-action {
            background: #2563eb;
            color: white;
            border: none;
            padding: 6px 14px;
            border-radius: 8px;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: background 0.2s ease, transform 0.1s ease;
        }
        .desktop-bar .btn-print-action:hover { background: #1d4ed8; transform: translateY(-1px); }

        /* --- MOBILE BOTTOM TAB BAR --- */
        .mobile-bottom-bar {
            display: none;
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            background: rgba(15, 23, 42, 0.96);
            backdrop-filter: blur(16px);
            border-top: 1px solid rgba(51, 65, 85, 0.8);
            padding: 8px 12px calc(8px + env(safe-area-inset-bottom, 0px)) 12px;
            box-shadow: 0 -8px 24px rgba(0, 0, 0, 0.5);
            justify-content: space-around;
            align-items: center;
        }
        .mobile-bottom-bar .tab-btn {
            background: transparent;
            border: none;
            color: #94a3b8;
            font-size: 10px;
            font-weight: 800;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
            text-decoration: none;
            cursor: pointer;
            padding: 4px 8px;
            border-radius: 8px;
            transition: color 0.2s ease, background 0.2s ease;
        }
        .mobile-bottom-bar .tab-btn i { font-size: 15px; }
        .mobile-bottom-bar .tab-btn:active, .mobile-bottom-bar .tab-btn:hover { color: #f8fafc; background: rgba(51, 65, 85, 0.4); }
        .mobile-bottom-bar .tab-btn.active { color: #f97316; }

        /* --- MOBILE MODAL / BOTTOM SHEET --- */
        .nav-modal-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(4px);
            z-index: 2000;
            opacity: 0;
            transition: opacity 0.25s ease;
        }
        .nav-modal-backdrop.open { display: block; opacity: 1; }
        .nav-modal-sheet {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: #0f172a;
            border-top: 2px solid #334155;
            border-radius: 20px 20px 0 0;
            padding: 20px 20px calc(24px + env(safe-area-inset-bottom, 0px)) 20px;
            z-index: 2001;
            transform: translateY(100%);
            transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            max-height: 80vh;
            overflow-y: auto;
            color: #f8fafc;
        }
        .nav-modal-sheet.open { transform: translateY(0); }
        .nav-modal-title {
            font-size: 13px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #94a3b8;
            margin-bottom: 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .nav-modal-option {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 12px;
            padding: 12px 16px;
            margin-bottom: 8px;
            text-decoration: none;
            color: #f8fafc;
            font-weight: 700;
            font-size: 12px;
            transition: all 0.2s ease;
        }
        .nav-modal-option:hover, .nav-modal-option:active { background: #334155; border-color: #f97316; }
        .nav-modal-option.active { background: #2563eb; border-color: #60a5fa; color: #fff; }

        .mix-section-title {
            font-size: 10pt; font-weight: 900; text-transform: uppercase; letter-spacing: 0.6px;
            margin-top: 12px; margin-bottom: 4px; padding: 4px 8px;
            border-left: 4px solid #0f172a; background: #f1f5f9; color: #0f172a;
        }
        .mix-section-title.is-mix { border-left-color: #d97706; background: #fffbeb; color: #92400e; }
        .mix-switch-group {
            display: inline-flex; gap: 3px; padding: 2px;
            background: #1e293b; border: 1px solid #334155; border-radius: 9999px;
        }
        .mix-switch-pill {
            padding: 4px 10px; border-radius: 9999px; font-size: 10px; font-weight: 800;
            text-decoration: none; color: #cbd5e1; text-transform: uppercase; white-space: nowrap;
            transition: all 0.15s ease;
        }
        .mix-switch-pill:hover { color: #fff; background: rgba(255,255,255,0.08); }
        .mix-switch-pill.active { background: #2563eb; color: #fff; }
        .mix-switch-pill.active-split { background: #d97706; color: #fff; }

        /* --- RESPONSIVE MEDIA QUERIES --- */
        @media screen and (max-width: 768px) {
            .desktop-bar { display: none !important; }
            .mobile-bottom-bar { display: flex !important; }
            .sheet-container {
                padding: 15px 5px 85px 5px;
                justify-content: flex-start;
            }
            .sheet {
                margin: 0 auto;
                box-shadow: 0 4px 15px rgba(0,0,0,0.5);
            }
        }

        /* --- PRINT STYLES --- */
        @media print {
            body { background: white !important; margin: 0 !important; padding: 0 !important; }
            .sheet-container { display: block !important; padding: 0 !important; overflow: visible !important; }
            .sheet {
                margin: 0 !important;
                box-shadow: none !important;
                border: none !important;
                display: block !important;
                position: static !important;
                transform: none !important;
                zoom: 1 !important;
                width: 100% !important;
                max-width: 210mm !important;
                min-height: 297mm !important;
                padding: 8mm 8mm 5mm 8mm !important;
            }
            .sponsor-footer {
                position: fixed;
                bottom: 0;
                left: 8mm;
                right: 8mm;
                width: auto;
                background: white;
                margin-top: 0;
                padding-bottom: 5mm;
                z-index: 1000;
            }
            .footer-spacer {
                display: block;
                height: 80px;
            }
            .desktop-bar, .mobile-bottom-bar, .nav-modal-backdrop, .nav-modal-sheet {
                display: none !important;
            }
            @page { margin: 0; size: A4; }
            * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
        }
    </style>
</head>
<body>

    <?php
    $mixMode = (($mixMode ?? 'combined') === 'split') ? 'split' : 'combined';
    $hasMixUrlOverride = isset($_GET['mix_mode']) && in_array($_GET['mix_mode'], ['combined', 'split'], true);

    // Prepare Navigation Options (Round & Mode)
    $navOptions = [];
    if (!empty($webModes)) {
        foreach ($webModes as $rName => $cfg) {
            $effCfgMix = $hasMixUrlOverride ? $mixMode : ((($cfg['mix_mode'] ?? 'combined') === 'split') ? 'split' : 'combined');
            $navMixSuffix = (!empty($isRelay) && $effCfgMix === 'split') ? '&mix_mode=split' : '';
            if (!empty($cfg['show_racebook'])) {
                $navOptions[] = [
                    'round' => $rName,
                    'mode' => 'racebook',
                    'icon' => 'fa-book-open',
                    'label' => "Startlist / Race Book ({$rName})",
                    'url' => getenv('APP_URL') . "/roll/liveresult/view/{$classId}?round=" . urlencode($rName) . "&mode=racebook{$navMixSuffix}",
                    'active' => ($round === $rName && $isRaceBook)
                ];
            }
            if (!empty($cfg['result_mode'])) {
                $modeLabel = ($cfg['result_mode'] === 'per_heat') ? 'Per Heat' : 'All Heat';
                $navOptions[] = [
                    'round' => $rName,
                    'mode' => $cfg['result_mode'],
                    'icon' => 'fa-bolt',
                    'label' => "Hasil {$rName} ({$modeLabel})",
                    'url' => getenv('APP_URL') . "/roll/liveresult/view/{$classId}?round=" . urlencode($rName) . "&mode=" . urlencode($cfg['result_mode']) . $navMixSuffix,
                    'active' => ($round === $rName && !$isRaceBook && $mode === $cfg['result_mode'])
                ];
            }
        }
    }
    if (empty($navOptions)) {
        $navMixSuffix = (!empty($isRelay) && $mixMode === 'split') ? '&mix_mode=split' : '';
        foreach ($available_rounds as $rName) {
            $navOptions[] = [
                'round' => $rName,
                'mode' => 'all',
                'icon' => 'fa-bolt',
                'label' => "Hasil {$rName} (All Heat)",
                'url' => getenv('APP_URL') . "/roll/liveresult/view/{$classId}?round=" . urlencode($rName) . "&mode=all{$navMixSuffix}",
                'active' => ($round === $rName && !$isRaceBook && !$isPerHeat)
            ];
            $navOptions[] = [
                'round' => $rName,
                'mode' => 'per_heat',
                'icon' => 'fa-bolt',
                'label' => "Hasil {$rName} (Per Heat)",
                'url' => getenv('APP_URL') . "/roll/liveresult/view/{$classId}?round=" . urlencode($rName) . "&mode=per_heat{$navMixSuffix}",
                'active' => ($round === $rName && $isPerHeat)
            ];
            $navOptions[] = [
                'round' => $rName,
                'mode' => 'racebook',
                'icon' => 'fa-book-open',
                'label' => "Race Book ({$rName})",
                'url' => getenv('APP_URL') . "/roll/liveresult/view/{$classId}?round=" . urlencode($rName) . "&mode=racebook{$navMixSuffix}",
                'active' => ($round === $rName && $isRaceBook)
            ];
        }
    }

    $mixSwitchCombinedUrl = getenv('APP_URL') . "/roll/liveresult/view/{$classId}?round=" . urlencode((string)$round) . "&mode=" . urlencode((string)$mode) . "&mix_mode=combined";
    $mixSwitchSplitUrl    = getenv('APP_URL') . "/roll/liveresult/view/{$classId}?round=" . urlencode((string)$round) . "&mode=" . urlencode((string)$mode) . "&mix_mode=split";

    $rawHeader = !empty($event['header_logos']) ? json_decode($event['header_logos'], true) : [];
    $headerLogos = ['left' => [], 'center' => [], 'right' => []];
    if (isset($rawHeader[0]) && !is_array($rawHeader[0])) {
        $headerLogos['left'] = $rawHeader;
    } else {
        $headerLogos = array_merge($headerLogos, $rawHeader);
    }
    
    $sponsors = !empty($event['sponsor_logos']) ? json_decode($event['sponsor_logos'], true) : [];
    ?>

    <!-- DESKTOP FLOATING BAR -->
    <div class="desktop-bar">
        <a href="<?= getenv('APP_URL') ?>/roll/liveresult/<?= $eventId ?>" class="btn-back">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
        <div class="divider"></div>
        <div class="class-tag">
            <span class="badge">R<?= htmlspecialchars($classInfo['race_number']) ?></span>
            <span><?= htmlspecialchars($classInfo['distance_name'] ?? $classInfo['distance'] ?? '') ?> - <?= htmlspecialchars($classInfo['group_name'] ?? '') ?> - <?= htmlspecialchars($classInfo['gender'] ?? '') ?></span>
        </div>
        <?php if (!empty($navOptions) && count($navOptions) > 1): ?>
            <div class="divider"></div>
            <select onchange="if(this.value) window.location.href=this.value;">
                <?php foreach ($navOptions as $opt): ?>
                    <option value="<?= htmlspecialchars($opt['url']) ?>" <?= $opt['active'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($opt['label']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>
        <?php if (!empty($isRelay)): ?>
            <div class="divider"></div>
            <div class="mix-switch-group" title="Mode tampilan Relay Murni &amp; Relay Mix">
                <a href="<?= htmlspecialchars($mixSwitchCombinedUrl) ?>" class="mix-switch-pill <?= $mixMode === 'combined' ? 'active' : '' ?>">🔗 Jadi 1</a>
                <a href="<?= htmlspecialchars($mixSwitchSplitUrl) ?>" class="mix-switch-pill <?= $mixMode === 'split' ? 'active-split' : '' ?>">✂️ Pisah Mix</a>
            </div>
        <?php endif; ?>
        <div class="divider"></div>
        <button type="button" onclick="window.print()" class="btn-print-action">
            <i class="fas fa-print"></i> Cetak / PDF
        </button>
    </div>

    <!-- MAIN SHEET WRAPPER -->
    <div class="sheet-container">
        <div id="printSheet" class="sheet">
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
                            $currentRound = strtoupper($round ?? 'FINAL');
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

                            <?php
                            $renderClubHtml = static function (array $res): string {
                                if (!empty($res['is_mix_club']) && !empty($res['members'])) {
                                    $clubs = array_map(fn($m) => htmlspecialchars((string)($m['club_name'] ?? '-')), $res['members']);
                                    return implode('<br>', $clubs);
                                }
                                return htmlspecialchars((string)($res['club_name'] ?? '-'));
                            };
                            ?>
                            <?php if(isset($isRaceBook) && $isRaceBook): 
                                // Group by Heat Name
                                $heats = [];
                                foreach ($results as $r) {
                                    $h = $r['heat_name'] ?? 'Final';
                                    $heats[$h][] = $r;
                                }
                                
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
                                                    $rbStatus = strtoupper(trim((string)($res['status'] ?? 'OK')));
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
                            <?php else:
                                $renderResultTable = static function (array $rows, bool $useSavedRank, string $emptyMsg) use ($isRelay, $raceFormat, $renderClubHtml): void {
                                    $isRelayFlag = !empty($isRelay);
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
                                        <?php if(isset($raceFormat) && $raceFormat === 'PTP'): ?>
                                        <th class="text-center" style="width: 60px;">Poin</th>
                                        <?php endif; ?>
                                        <th class="text-center" style="width: 80px;">Waktu</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(empty($rows)): ?>
                                        <tr>
                                            <td colspan="<?= (isset($raceFormat) && $raceFormat === 'PTP' ? 6 : 5) + ($isRelayFlag ? 1 : 0) ?>" class="text-center font-bold" style="padding: 10px;"><?= htmlspecialchars($emptyMsg) ?></td>
                                        </tr>
                                    <?php else:
                                        $globalRank = 0;
                                        foreach ($rows as $res):
                                            $statusStr = strtoupper(trim((string)($res['status'] ?? 'OK')));
                                            $isOkFinish = \App\Helpers\RollMedalHelper::isOkStatus($statusStr);
                                            $isSfRr = \App\Helpers\RollMedalHelper::isSportFaultStatus($statusStr);
                                            $isFS = $isOkFinish && (in_array($statusStr, ['FS 1', 'FS'], true) || !empty($res['has_fs']));
                                            if ($isOkFinish) {
                                                $globalRank++;
                                                $displayRank = $useSavedRank
                                                    ? ((($res['rank'] ?? 0) > 0) ? $res['rank'] : '-')
                                                    : $globalRank;
                                            } else {
                                                $displayRank = $statusStr;
                                            }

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
                                                    $displayTime = htmlspecialchars((string)($res['status'] ?? $statusStr));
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
                                                    $displayTime = "<strong>" . htmlspecialchars($statusStr) . "</strong>";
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
                                            <?php if(isset($raceFormat) && $raceFormat === 'PTP'): ?>
                                            <td class="text-center font-bold" style="font-size: 11pt; vertical-align: middle;"><?= htmlspecialchars($res['point'] ?? '0') ?></td>
                                            <?php endif; ?>
                                            <td class="text-center font-bold" style="font-size: 11pt; vertical-align: middle;"><?= $displayTime ?></td>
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
    </div>

    <!-- MOBILE BOTTOM TAB BAR -->
    <div class="mobile-bottom-bar">
        <a href="<?= getenv('APP_URL') ?>/roll/liveresult/<?= $eventId ?>" class="tab-btn">
            <i class="fas fa-arrow-left"></i>
            <span>Kembali</span>
        </a>

        <?php if (!empty($navOptions) && count($navOptions) > 1): ?>
        <button type="button" onclick="openNavModal()" class="tab-btn">
            <i class="fas fa-layer-group"></i>
            <span>Babak / Mode</span>
        </button>
        <?php endif; ?>

        <button type="button" onclick="cycleZoom()" class="tab-btn">
            <i class="fas fa-magnifying-glass-plus"></i>
            <span id="zoomLabel">Zoom 100%</span>
        </button>

        <button type="button" onclick="window.print()" class="tab-btn">
            <i class="fas fa-print"></i>
            <span>Cetak / PDF</span>
        </button>
    </div>

    <!-- MOBILE MODAL / BOTTOM SHEET -->
    <div id="navModalBackdrop" class="nav-modal-backdrop" onclick="closeNavModal()"></div>
    <div id="navModalSheet" class="nav-modal-sheet">
        <div class="nav-modal-title">
            <span>Pilih Babak & Mode Tampilan</span>
            <button type="button" onclick="closeNavModal()" style="background:none; border:none; color:#94a3b8; font-size:18px; cursor:pointer;">&times;</button>
        </div>
        <?php if (!empty($isRelay)): ?>
        <div class="nav-modal-title" style="margin-top: 10px;">
            <span>Tampilan Relay Mix</span>
        </div>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 6px;">
            <a href="<?= htmlspecialchars($mixSwitchCombinedUrl) ?>" class="nav-modal-option <?= $mixMode === 'combined' ? 'active' : '' ?>" style="margin-bottom: 0; justify-content: center;">
                🔗 Jadi 1
            </a>
            <a href="<?= htmlspecialchars($mixSwitchSplitUrl) ?>" class="nav-modal-option <?= $mixMode === 'split' ? 'active' : '' ?>" style="margin-bottom: 0; justify-content: center;">
                ✂️ Pisah Mix
            </a>
        </div>
        <?php endif; ?>
        <div>
            <?php foreach ($navOptions as $opt): ?>
                <a href="<?= htmlspecialchars($opt['url']) ?>" class="nav-modal-option <?= $opt['active'] ? 'active' : '' ?>">
                    <span style="display: flex; align-items: center; gap: 10px;">
                        <i class="fas <?= htmlspecialchars($opt['icon']) ?>"></i>
                        <?= htmlspecialchars($opt['label']) ?>
                    </span>
                    <?php if ($opt['active']): ?>
                        <i class="fas fa-check"></i>
                    <?php else: ?>
                        <i class="fas fa-chevron-right" style="font-size: 10px; opacity: 0.5;"></i>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <script>
        // Modal functions
        function openNavModal() {
            document.getElementById('navModalBackdrop').classList.add('open');
            document.getElementById('navModalSheet').classList.add('open');
            document.body.style.overflow = 'hidden';
        }
        function closeNavModal() {
            document.getElementById('navModalBackdrop').classList.remove('open');
            document.getElementById('navModalSheet').classList.remove('open');
            document.body.style.overflow = '';
        }

        // Mobile Zoom cycling
        const zoomLevels = [
            { scale: 1.0, label: '100%' },
            { scale: 0.8, label: '80%' },
            { scale: 0.65, label: 'Fit' },
            { scale: 1.2, label: '120%' }
        ];
        let currentZoomIndex = 0;

        function cycleZoom() {
            currentZoomIndex = (currentZoomIndex + 1) % zoomLevels.length;
            const z = zoomLevels[currentZoomIndex];
            const sheet = document.getElementById('printSheet');
            if (sheet) {
                if ('zoom' in sheet.style) {
                    sheet.style.zoom = z.scale;
                } else {
                    sheet.style.transform = `scale(${z.scale})`;
                    sheet.style.transformOrigin = 'top left';
                }
            }
            const label = document.getElementById('zoomLabel');
            if (label) {
                label.textContent = 'Zoom ' + z.label;
            }
        }
    </script>
</body>
</html>
