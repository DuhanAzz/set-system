<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Jadwal Perlombaan - <?= htmlspecialchars($event['event_name']) ?></title>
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
        .btn-switch-wrap {
            position: fixed; top: 20px; left: 20px; z-index: 9999;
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

    <?php
        $pemulaMode = \App\Helpers\RollScheduleHelper::resolvePemulaMode($_GET['pemula_mode'] ?? null);
        $mergePemula = ($pemulaMode === 'merged');
        $switchParams = $_GET;
        unset($switchParams['pemula_mode']);
        $mergedUrl = '?' . http_build_query(array_merge($switchParams, ['pemula_mode' => 'merged']));
        $splitUrl  = '?' . http_build_query(array_merge($switchParams, ['pemula_mode' => 'split']));
    ?>
    <div class="btn-switch-wrap no-print" title="Mode tampilan kategori Pemula">
        <a href="<?= htmlspecialchars($mergedUrl) ?>" class="btn-switch <?= $pemulaMode === 'merged' ? 'active' : '' ?>">
            🔗 Gabung Pemula
        </a>
        <a href="<?= htmlspecialchars($splitUrl) ?>" class="btn-switch <?= $pemulaMode === 'split' ? 'active-split' : '' ?>">
            ✂️ Pisah Sesuai Jadwal
        </a>
    </div>
    <button onclick="window.print()" class="btn-print"><i class="fas fa-print"></i> Cetak Dokumen</button>
    <button onclick="window.close()" class="btn-close"><i class="fas fa-times"></i> Tutup</button>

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
                                    <h1 style="margin: 0; font-size: 16pt; text-transform: uppercase;">Jadwal & Kategori Perlombaan</h1>
                                    <p style="margin: 5px 0 0 0; font-size: 12pt; font-weight: bold; color: #333;"><?= htmlspecialchars($event['event_name']) ?></p>
                                    <?php if(!empty($event['event_date_start'])): ?>
                                        <p style="font-size: 10pt; margin: 2px 0 0 0; color: #666;">Tanggal: <?= date('d M Y', strtotime($event['event_date_start'])) ?> - <?= date('d M Y', strtotime($event['event_date_end'])) ?></p>
                                    <?php endif; ?>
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
                            $showTimeCol = isset($_GET['show_time']) && $_GET['show_time'] == 1;
                            $hasTimelineSchedule = !empty($event['schedule_timeline_json']);
                        ?>
                        <table class="schedule-table">
                            <thead>
                                <tr>
                                    <th class="text-center" style="width: 80px;">No. Lomba</th>
                                    <?php if($showTimeCol): ?>
                                    <th class="text-center" style="width: 110px; white-space: nowrap;">Pukul</th>
                                    <?php endif; ?>
                                    <?php if($hasTimelineSchedule): ?>
                                    <th class="text-center" style="width: 95px;">Babak</th>
                                    <?php endif; ?>
                                    <th>Jarak</th>
                                    <th>Kelompok Umur</th>
                                    <th>Roller</th>
                                    <th>Putra/Putri</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($classes)): ?>
                                    <tr>
                                        <td colspan="<?= ($showTimeCol ? 6 : 5) + ($hasTimelineSchedule ? 1 : 0) ?>" class="text-center">Belum ada jadwal perlombaan yang dibuat.</td>
                                    </tr>
                                <?php else: 
                                    // Group classes by day
                                    $scheduleByDay = [];
                                    foreach ($classes as $c) {
                                        if (empty($c['race_number'])) continue;
                                        $dayDigit = (int)substr($c['race_number'], 0, 1);
                                        if ($dayDigit === 0) $dayDigit = 1;
                                        
                                        if (!isset($scheduleByDay[$dayDigit])) {
                                            $scheduleByDay[$dayDigit] = [];
                                        }
                                        $scheduleByDay[$dayDigit][] = $c;
                                    }
                                    ksort($scheduleByDay);
                                    
                                    foreach ($scheduleByDay as $day => $dayClasses): 
                                        $dateStr = '';
                                        if (!empty($event['event_date_start'])) {
                                            try {
                                                $dt = new DateTime($event['event_date_start']);
                                                if ($day > 1) {
                                                    $dt->modify("+" . ($day - 1) . " days");
                                                }
                                                $dateStr = $dt->format('d M Y');
                                            } catch(Exception $e) {}
                                        }
                                ?>
                                    <!-- Header Hari -->
                                    <?php
                                        $dayTimelineRows = $hasTimelineSchedule
                                            ? \App\Helpers\RollScheduleHelper::buildDisplayTimelineForDay((int)$day, $event['schedule_timeline_json'] ?? null, [], $mergePemula)
                                            : null;
                                        $colCount = ($showTimeCol ? 6 : 5) + ($hasTimelineSchedule ? 1 : 0);
                                    ?>
                                    <tr style="background-color: #e2e8f0;">
                                        <td colspan="<?= $colCount ?>" style="padding: 10px; font-weight: bold; text-align: center; font-size: 11pt; text-transform: uppercase;">
                                            Hari Ke-<?= $day ?> <?= $dateStr ? ' - ' . $dateStr : '' ?>
                                        </td>
                                    </tr>
                                    
                                    <?php if ($dayTimelineRows !== null): ?>
                                        <?php foreach ($dayTimelineRows as $tr):
                                            $bgStyle = !empty($tr['is_pemula_block']) ? ' style="background-color: #f1f5f9;"' : '';
                                        ?>
                                            <tr<?= $bgStyle ?>>
                                                <td class="text-center font-bold"><?= htmlspecialchars((string)($tr['race_number'] ?? '-')) ?></td>
                                                <?php if($showTimeCol): ?>
                                                <td class="text-center font-bold" style="white-space: nowrap;"><?= htmlspecialchars((string)($tr['race_time'] ?? '-')) ?></td>
                                                <?php endif; ?>
                                                <td class="text-center font-bold" style="font-size: 8pt;"><?= htmlspecialchars((string)($tr['round_badge'] ?? 'FINAL')) ?></td>
                                                <td class="font-bold"><?= htmlspecialchars((string)($tr['distance_name'] ?? '-')) ?></td>
                                                <td><?= htmlspecialchars((string)($tr['group_name'] ?? '-')) ?></td>
                                                <td class="font-bold text-blue-700"><?= htmlspecialchars((string)($tr['roller_name'] ?? '-')) ?></td>
                                                <td><?= htmlspecialchars((string)($tr['gender'] ?? '-')) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else:
                                        usort($dayClasses, function($a, $b) {
                                            $cmp = strnatcmp($a['race_number'], $b['race_number']);
                                            if ($cmp === 0) {
                                                return -strcmp($a['gender'] ?? '', $b['gender'] ?? '');
                                            }
                                            return $cmp;
                                        });

                                        $pemulaGroup = [];
                                        $renderPemulaGroupPrint = function($group) {
                                            if (empty($group)) return;
                                            $time = $group[0]['race_time'] ?? '00:00';
                                            $timeStr = (strpos($time, '-') !== false) ? $time : date('H:i', strtotime($time));
                                            $races = []; $dists = []; $kus = []; $genders = [];
                                            foreach ($group as $g) {
                                                $races[] = $g['race_number'];
                                                $dist = $g['distance_name'] ?? $g['distance'] ?? '-';
                                                if ($dist !== '-') $dists[] = $dist;
                                                if ($g['group_name']) $kus[] = $g['group_name'];
                                                $gn = $g['gender'] === 'Putra' ? 'Putra' : ($g['gender'] === 'Putri' ? 'Putri' : $g['gender']);
                                                if ($gn) $genders[] = $gn;
                                            }
                                            $racesStr = implode(' & ', array_unique($races));
                                            $distStr = implode(' & ', array_unique($dists));
                                            $kuStr = implode(', ', array_unique($kus));
                                            $genderStr = implode(' & ', array_unique($genders));
                                            ?>
                                            <tr style="background-color: #f1f5f9;">
                                                <td class="text-center font-bold"><?= htmlspecialchars($racesStr) ?></td>
                                                <?php if(isset($_GET['show_time']) && $_GET['show_time'] == 1): ?>
                                                <td class="text-center font-bold" style="white-space: nowrap;"><?= htmlspecialchars($timeStr) ?></td>
                                                <?php endif; ?>
                                                <td class="font-bold"><?= htmlspecialchars($distStr) ?></td>
                                                <td><?= htmlspecialchars($kuStr) ?></td>
                                                <td class="font-bold text-blue-700">PEMULA</td>
                                                <td><?= htmlspecialchars($genderStr) ?></td>
                                            </tr>
                                            <?php
                                        };

                                        foreach($dayClasses as $c) {
                                            $isPemula = $mergePemula && \App\Helpers\RollScheduleHelper::isPemulaTimedBlock((string)($c['roller_name'] ?? ''), (string)($c['group_name'] ?? ''), (string)($c['distance_name'] ?? $c['distance'] ?? ''));

                                            if ($isPemula) {
                                                $pemulaGroup[] = $c;
                                            } else {
                                                if (!empty($pemulaGroup)) {
                                                    $renderPemulaGroupPrint($pemulaGroup);
                                                    $pemulaGroup = [];
                                                }
                                                ?>
                                                <tr>
                                                    <td class="text-center font-bold"><?= htmlspecialchars($c['race_number']) ?></td>
                                                    <?php if(isset($_GET['show_time']) && $_GET['show_time'] == 1): ?>
                                                    <td class="text-center font-bold" style="white-space: nowrap;"><?= htmlspecialchars($c['race_time'] ?? '-') ?></td>
                                                    <?php endif; ?>
                                                    <td class="font-bold"><?= htmlspecialchars($c['distance_name'] ?? $c['distance'] ?? '-') ?></td>
                                                    <td><?= htmlspecialchars($c['group_name'] ?? 'Umum') ?></td>
                                                    <td class="font-bold text-blue-700"><?= htmlspecialchars($c['roller_name'] ?? '-') ?></td>
                                                    <td><?= htmlspecialchars($c['gender'] ?? '-') ?></td>
                                                </tr>
                                                <?php
                                            }
                                        }
                                        if (!empty($pemulaGroup)) {
                                            $renderPemulaGroupPrint($pemulaGroup);
                                        }
                                    ?>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>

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
        <?php if(!empty($sponsors)): ?>
        <div class="sponsor-footer">
            <p style="font-size: 8pt; color: #888; margin: 0 0 5px 0; text-transform: uppercase; font-weight: bold; letter-spacing: 2px;">Supported By</p>
            <div style="display: flex; flex-wrap: wrap; justify-content: center; align-items: center;">
                <?php foreach($sponsors as $sponsor): ?>
                    <img src="<?= getenv('APP_URL') ?>/<?= ltrim(str_replace('public/', '', $sponsor), '/') ?>" alt="Sponsor">
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>
