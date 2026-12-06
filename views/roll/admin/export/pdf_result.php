<?php
// Setup header info (seragam dengan print_result.php & print_full.php)
$eventName = strtoupper($event['event_name'] ?? '');
$eventCity = strtoupper($event['event_city'] ?? '');
$eventDate = date('d F Y', strtotime($event['event_date_start'] ?? date('Y-m-d')));
if (!empty($event['event_date_end']) && $event['event_date_end'] != '0000-00-00' && $event['event_date_end'] != $event['event_date_start']) {
    $dateRange = date('d', strtotime($event['event_date_start'])) . ' - ' . date('d F Y', strtotime($event['event_date_end']));
} else {
    $dateRange = $eventDate;
}
$dateRange = strtoupper($dateRange);

$loc = $event['event_location'] ?? '-';
if (!empty($event['event_city'])) $loc .= ' - ' . $event['event_city'];
$venueName = strtoupper($loc);

$rawHeader = !empty($event['header_logos']) ? json_decode($event['header_logos'], true) : [];
$headerLogos = ['left' => [], 'center' => [], 'right' => []];
if (isset($rawHeader[0]) && !is_array($rawHeader[0])) {
    $headerLogos['left'] = $rawHeader;
} else {
    $headerLogos = array_merge($headerLogos, $rawHeader);
}

$sponsors = !empty($event['sponsor_logos']) ? json_decode($event['sponsor_logos'], true) : [];
$mixMode = ($mixMode ?? 'combined') === 'split' ? 'split' : 'combined';
$switchParams = $_GET;
unset($switchParams['mix_mode']);
$combinedUrl = '?' . http_build_query(array_merge($switchParams, ['mix_mode' => 'combined']));
$splitUrl    = '?' . http_build_query(array_merge($switchParams, ['mix_mode' => 'split']));

$renderClubHtml = static function (array $res): string {
    if (!empty($res['is_mix_club']) && !empty($res['members'])) {
        $clubs = array_map(fn($m) => htmlspecialchars((string)($m['club_name'] ?? '-')), $res['members']);
        return implode('<br>', $clubs);
    }
    return htmlspecialchars((string)($res['club_name'] ?? '-'));
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Result Book - <?= htmlspecialchars($event['event_name'] ?? '') ?></title>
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
            padding: 8mm 8mm 5mm 8mm;
            position: relative;
            box-shadow: 0 0 15px rgba(0,0,0,0.5);
            display: flex;
            flex-direction: column;
        }

        .full-page {
            width: 210mm;
            height: 297mm;
            margin: 30px auto;
            background: white;
            display: flex;
            justify-content: center;
            align-items: center;
            overflow: hidden;
            box-shadow: 0 0 15px rgba(0,0,0,0.5);
            page-break-after: always;
        }
        .full-page-img { width: 100%; height: 100%; object-fit: contain; }

        /* --- HEADER (KOP SURAT) --- */
        .kop-surat { width: 100%; border: none; margin-bottom: 16px; border-bottom: 3px double #000; padding-bottom: 10px; margin-top: 0; }
        .kop-surat td { padding: 0; border: none; }

        /* --- MASTER TABLE --- */
        table.master-layout { width: 100%; border: none; border-collapse: collapse; flex-grow: 1; }
        table.master-layout > thead > tr > td,
        table.master-layout > tbody > tr > td,
        table.master-layout > tfoot > tr > td { padding: 0; border: none; }

        /* --- EVENT HEADER & RACE HEADER --- */
        .event-header {
            position: relative; display: flex; justify-content: space-between; align-items: flex-end;
            border-bottom: 2px solid #000; padding: 4px 0; margin-top: 12px; margin-bottom: 4px;
            background: #fff; min-height: 30px; page-break-inside: avoid;
        }
        .eh-left-group { display: flex; flex-direction: column; justify-content: center; width: 180px; line-height: 1.15; z-index: 2; position: relative; background: #fff; text-align: left; }
        .eh-number { font-size: 10pt; font-weight: 900; margin-bottom: 2px; text-transform: uppercase; }
        .eh-date { font-size: 8pt; font-weight: bold; color: #444; }
        .eh-center { position: absolute; left: 50%; bottom: 4px; transform: translateX(-50%); text-align: center; width: 62%; z-index: 1; }
        .eh-title { font-size: 11pt; font-weight: 900; text-transform: uppercase; font-style: italic; color: #000; }
        .eh-right { width: 140px; text-align: right; z-index: 2; position: relative; background: #fff; }

        .race-header {
            display: flex; justify-content: space-between; align-items: flex-end;
            border-bottom: 2px solid #000; padding-bottom: 4px; margin: 16px 0 6px 0;
            page-break-inside: avoid;
        }
        .race-badge { font-size: 8.5pt; font-weight: 900; background: #000; color: #fff; padding: 2px 7px; border-radius: 3px; letter-spacing: 0.4px; }
        .race-title { font-size: 11pt; font-weight: 900; text-transform: uppercase; font-style: italic; color: #000; text-align: center; flex: 1; padding: 0 8px; }
        .race-round { font-size: 9pt; font-weight: 900; text-transform: uppercase; color: #000; white-space: nowrap; }

        /* --- DATA & SCHEDULE TABLES --- */
        table.schedule-table,
        table.data-table { width: 100%; border-collapse: collapse; margin-top: 6px; margin-bottom: 12px; page-break-inside: auto; }
        table.schedule-table tr,
        table.data-table tr { page-break-inside: avoid; page-break-after: auto; }
        table.schedule-table thead,
        table.data-table thead { display: table-header-group; }
        table.schedule-table th, table.schedule-table td,
        table.data-table th, table.data-table td { border: 1px solid #000; padding: 5px 6px; text-align: left; font-size: 9.5pt; vertical-align: middle; }
        table.schedule-table th,
        table.data-table th { background-color: #f0f0f0; font-weight: bold; text-transform: uppercase; font-size: 8.5pt; }

        .text-center { text-align: center !important; }
        .font-bold { font-weight: bold; }
        .section-title { font-size: 13pt; font-weight: 900; margin: 10px 0 8px 0; border-bottom: 2px solid #000; padding-bottom: 4px; text-transform: uppercase; text-align: center; }

        /* --- MEDAL TALLY CELLS --- */
        .col-rank { width: 7%; text-align: center !important; font-weight: bold; background: #f8f9fa; }
        .col-nama { text-align: left; font-weight: bold; line-height: 1.15; text-transform: uppercase; white-space: normal; }
        .col-med { width: 7.5%; text-align: center !important; font-weight: 900; font-size: 10pt; }
        .bg-gold { background-color: #fef3c7 !important; color: #92400e; }
        .bg-silver { background-color: #f3f4f6 !important; color: #374151; }
        .bg-bronze { background-color: #ffedd5 !important; color: #9a3412; }
        .bg-total { background-color: #e0f2fe !important; color: #075985; }

        .mix-section-title {
            font-size: 9.5pt; font-weight: 900; text-transform: uppercase; letter-spacing: 0.5px;
            margin-top: 8px; margin-bottom: 4px; padding: 4px 8px;
            border-left: 4px solid #0f172a; background: #f1f5f9; color: #0f172a;
        }
        .mix-section-title.is-mix { border-left-color: #d97706; background: #fffbeb; color: #92400e; }

        /* --- FOOTER SPONSOR --- */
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
        .footer-spacer { display: none; }

        /* --- FLOATING CONTROLS (SCREEN ONLY) --- */
        .btn-print {
            position: fixed; top: 20px; right: 20px; z-index: 9999;
            background: #0f172a; color: white; border: none; padding: 12px 24px;
            border-radius: 8px; font-weight: bold; cursor: pointer;
            box-shadow: 0 4px 12px rgba(0,0,0,0.3); text-transform: uppercase;
            transition: transform 0.2s ease;
        }
        .btn-close {
            position: fixed; top: 20px; right: 215px; z-index: 9999;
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

        .pdf-container canvas { width: 100%; max-width: 194mm; display: block; margin: 0 auto 8px auto; page-break-after: always; }

        @media print {
            body { background: white; margin: 0; }
            .full-page {
                margin: 0; box-shadow: none; width: 100%; height: 100vh;
                page-break-after: always;
            }
            .sheet {
                margin: 0; box-shadow: none; border: none; display: block;
                position: static !important;
                width: 100%;
                min-height: auto;
                padding: 8mm 8mm 5mm 8mm;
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
            .btn-print, .btn-close, .btn-switch-wrap, .no-print { display: none !important; }
            @page { margin: 0; size: A4 portrait; }
        }
    </style>
</head>
<body>

    <button onclick="window.print()" class="btn-print"><i class="fas fa-print"></i> Cetak Dokumen</button>
    <button onclick="window.close()" class="btn-close"><i class="fas fa-times"></i> Tutup</button>

    <div class="btn-switch-wrap no-print" title="Mode tampilan Relay Murni &amp; Relay Mix">
        <a href="<?= htmlspecialchars($combinedUrl) ?>" class="btn-switch <?= $mixMode === 'combined' ? 'active' : '' ?>">
            🔗 Gabung Murni + Mix
        </a>
        <a href="<?= htmlspecialchars($splitUrl) ?>" class="btn-switch <?= $mixMode === 'split' ? 'active-split' : '' ?>">
            ✂️ Pisah Murni &amp; Mix
        </a>
    </div>

    <?php if (!empty($event['cover_pdf'])):
        $ext = strtolower(pathinfo($event['cover_pdf'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)):
    ?>
        <div class="full-page">
            <img src="<?= getenv('APP_URL') ?>/uploads/results/<?= htmlspecialchars($event['cover_pdf']) ?>" class="full-page-img" alt="Cover Result Book">
        </div>
    <?php else: ?>
        <div class="sheet" style="page-break-after: always;">
            <div id="pdf-cover" class="pdf-container"></div>
        </div>
    <?php endif; ?>
    <?php endif; ?>

    <div class="sheet">
        <table class="master-layout">
            <!-- REPEATING HEADER (KOP SURAT) -->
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
                                        <div style="margin-bottom: 8px;">
                                        <?php foreach($headerLogos['center'] as $logo): ?>
                                            <img src="<?= getenv('APP_URL') ?>/<?= ltrim(str_replace('public/', '', $logo), '/') ?>" style="height: 60px; max-width: 100px; object-fit: contain; margin: 0 5px;">
                                        <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                    <h1 style="margin: 0; font-size: 16pt; text-transform: uppercase;">Result Book (Hasil Resmi)</h1>
                                    <p style="margin: 4px 0 0 0; font-size: 12pt; font-weight: bold; color: #333;"><?= htmlspecialchars($event['event_name'] ?? '') ?></p>
                                    <p style="margin: 2px 0 0 0; font-size: 8.5pt; font-weight: bold; color: #555;"><?= htmlspecialchars($venueName) ?> | <?= htmlspecialchars($dateRange) ?></p>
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
                        <!-- 1. KLASEMEN MEDALI -->
                        <?php if(!empty($event['medal_tally_pdf'])): ?>
                            <div id="pdf-medal" class="pdf-container"></div>
                        <?php else: ?>
                            <?php
                                $partType = $event['participation_type'] ?? 'club';
                                $labelMedalBase = match($partType) {
                                    'school' => 'REKAPITULASI JUARA UMUM (SEKOLAH)',
                                    'contingent_province' => 'KLASEMEN MEDALI KONTINGEN PROVINSI',
                                    'contingent_city' => 'KLASEMEN MEDALI KONTINGEN KOTA/KAB',
                                    default => 'REKAPITULASI JUARA UMUM (KLUB)'
                                };
                                $colEntityHeader = match($partType) {
                                    'school' => 'NAMA SEKOLAH',
                                    'contingent_province' => 'KONTINGEN PROVINSI',
                                    'contingent_city' => 'KONTINGEN KOTA / KAB',
                                    default => 'NAMA KLUB / TIM'
                                };
                                $bookStandings = $standings ?? ['Speed' => $medalTally ?? [], 'Standart' => []];
                                $bookCategories = [
                                    ['key' => 'Speed',    'label' => $labelMedalBase . ' — SPEED'],
                                    ['key' => 'Standart', 'label' => $labelMedalBase . ' — STANDARD'],
                                ];
                            ?>
                            <?php foreach ($bookCategories as $bc):
                                $catRows = $bookStandings[$bc['key']] ?? [];
                            ?>
                            <div class="event-header">
                                <div class="eh-left-group">
                                    <div class="eh-number"><?= htmlspecialchars($colEntityHeader) ?></div>
                                    <div class="eh-date">KLASEMEN AKHIR</div>
                                </div>
                                <div class="eh-center"><div class="eh-title"><?= htmlspecialchars($bc['label']) ?></div></div>
                                <div class="eh-right"></div>
                            </div>
                            <table class="data-table" style="margin-bottom: 18px;">
                                <thead>
                                    <tr>
                                        <th class="col-rank">RANK</th>
                                        <th class="col-nama" style="width: 63%;"><?= htmlspecialchars($colEntityHeader) ?></th>
                                        <th class="col-med bg-gold">E</th>
                                        <th class="col-med bg-silver">P</th>
                                        <th class="col-med bg-bronze">P</th>
                                        <th class="col-med bg-total">TOT</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(empty($catRows)): ?>
                                        <tr><td colspan="6" class="text-center">Belum ada medali tercatat untuk kategori ini.</td></tr>
                                    <?php else: ?>
                                        <?php
                                        $tot_e = 0; $tot_p = 0; $tot_b = 0; $tot_all = 0;
                                        foreach($catRows as $mt):
                                            $total = (int)$mt['gold'] + (int)$mt['silver'] + (int)$mt['bronze'];
                                            $tot_e += (int)$mt['gold'];
                                            $tot_p += (int)$mt['silver'];
                                            $tot_b += (int)$mt['bronze'];
                                            $tot_all += $total;
                                            $isChamp = ((int)($mt['rank'] ?? 0) === 1 && $total > 0);
                                        ?>
                                        <tr style="<?= $isChamp ? 'background-color: #fef9c3;' : '' ?>">
                                            <td class="col-rank font-bold" style="font-size: 10.5pt;"><?= (int)($mt['rank'] ?? 0) ?></td>
                                            <td class="col-nama font-bold">
                                                <?= htmlspecialchars($mt['club_name']) ?>
                                                <?php if ($isChamp): ?>
                                                    <span style="font-size: 7pt; background: #1e293b; color: #fff; padding: 1px 4px; border-radius: 3px; margin-left: 4px;">JUARA UMUM</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="col-med bg-gold"><?= (int)$mt['gold'] ?></td>
                                            <td class="col-med bg-silver"><?= (int)$mt['silver'] ?></td>
                                            <td class="col-med bg-bronze"><?= (int)$mt['bronze'] ?></td>
                                            <td class="col-med bg-total"><?= $total ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                        <tr style="background-color: #f1f5f9; border-top: 2px solid #000;">
                                            <td colspan="2" style="text-align: right; font-weight: 900; padding: 5px 10px;">GRAND TOTAL MEDALI</td>
                                            <td class="col-med bg-gold" style="font-size: 10.5pt;"><?= $tot_e ?></td>
                                            <td class="col-med bg-silver" style="font-size: 10.5pt;"><?= $tot_p ?></td>
                                            <td class="col-med bg-bronze" style="font-size: 10.5pt;"><?= $tot_b ?></td>
                                            <td class="col-med bg-total" style="font-size: 10.5pt; font-weight: 900;"><?= $tot_all ?></td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <div style="page-break-before: always;"></div>

                        <!-- 2. REKAPITULASI PESEPATU RODA TERBAIK (MVP) -->
                        <?php if(!empty($event['best_skater_pdf'])): ?>
                            <div id="pdf-mvp" class="pdf-container"></div>
                        <?php else: ?>
                            <div class="event-header">
                                <div class="eh-left-group">
                                    <div class="eh-number">REKAP ATLET</div>
                                    <div class="eh-date">KLASEMEN AKHIR</div>
                                </div>
                                <div class="eh-center"><div class="eh-title">REKAPITULASI PESEPATU RODA TERBAIK</div></div>
                                <div class="eh-right"></div>
                            </div>
                            <table class="data-table" style="margin-bottom: 20px;">
                                <thead>
                                    <tr>
                                        <th class="col-rank" style="width: 12%;">POS</th>
                                        <th class="col-nama" style="width: 34%;">NAMA ATLET</th>
                                        <th style="width: 24%;">TIM / KLUB</th>
                                        <th class="col-med bg-gold">E</th>
                                        <th class="col-med bg-silver">P</th>
                                        <th class="col-med bg-bronze">P</th>
                                        <th class="col-med bg-total">TOT</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(empty($groupedMVP)): ?>
                                        <tr><td colspan="7" class="text-center">Belum ada data pesepatu roda terbaik.</td></tr>
                                    <?php else: ?>
                                        <?php foreach($groupedMVP as $groupKey => $skaters): ?>
                                            <tr>
                                                <td colspan="7" style="background: #e2e8f0; font-weight: 900; font-size: 9.5pt; text-transform: uppercase;">
                                                    <?= htmlspecialchars($groupKey) ?>
                                                </td>
                                            </tr>
                                            <?php
                                            $rank = 1;
                                            foreach($skaters as $idx => $s):
                                                $total = (int)$s['gold'] + (int)$s['silver'] + (int)$s['bronze'];
                                                if ($idx > 0) {
                                                    $prev = $skaters[$idx - 1];
                                                    if (!($prev['gold'] == $s['gold'] && $prev['silver'] == $s['silver'] && $prev['bronze'] == $s['bronze'])) {
                                                        $rank = $idx + 1;
                                                    }
                                                }
                                                if ($rank > 5) continue;
                                            ?>
                                            <tr>
                                                <td class="text-center font-bold" style="color: #333;">Pos <?= $rank ?></td>
                                                <td class="col-nama font-bold"><?= htmlspecialchars($s['skater_name']) ?></td>
                                                <td style="font-size: 8.5pt; font-weight: bold; color: #444;"><?= htmlspecialchars($s['club_name'] ?? '-') ?></td>
                                                <td class="col-med bg-gold"><?= (int)$s['gold'] ?></td>
                                                <td class="col-med bg-silver"><?= (int)$s['silver'] ?></td>
                                                <td class="col-med bg-bronze"><?= (int)$s['bronze'] ?></td>
                                                <td class="col-med bg-total"><?= $total ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>

                        <div style="page-break-before: always;"></div>

                        <!-- 3. HASIL PERLOMBAAN PER NOMOR -->
                        <div class="section-title">HASIL PERLOMBAAN</div>

                        <?php
                        $renderBookResultTable = static function (array $rows, bool $isRelayFlag, string $raceFormat, string $emptyMsg) use ($renderClubHtml): void {
                        ?>
                        <table class="schedule-table">
                            <thead>
                                <tr>
                                    <th class="text-center" style="width: 48px;">Rank</th>
                                    <?php if($isRelayFlag): ?>
                                    <th>Nama Tim</th>
                                    <?php endif; ?>
                                    <th class="text-center" style="width: 54px;">BIB</th>
                                    <th>Nama Atlet</th>
                                    <th>Klub</th>
                                    <?php if($raceFormat === 'PTP'): ?>
                                    <th class="text-center" style="width: 55px;">Poin</th>
                                    <?php endif; ?>
                                    <th class="text-center" style="width: 85px;">Waktu</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($rows)): ?>
                                    <tr>
                                        <td colspan="<?= ($raceFormat === 'PTP' ? 6 : 5) + ($isRelayFlag ? 1 : 0) ?>" class="text-center font-bold" style="padding: 10px;"><?= htmlspecialchars($emptyMsg) ?></td>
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
                                            $displayRank = $globalRank;
                                        } else {
                                            $displayRank = $statusStr;
                                        }

                                        $displayTime = htmlspecialchars($res['time'] ?? '00.00.000');
                                        if ($isOkFinish && $isFS && !empty($res['time']) && $res['time'] !== '00.00.000') {
                                            $displayTime .= ' <span style="font-size: 7pt; font-weight: bold; color: #dc2626;">fs1</span>';
                                        }
                                        if ($isOkFinish && $isSfRr) {
                                            if (empty($res['time']) || $res['time'] === '00.00.000') {
                                                $displayTime = '-';
                                            }
                                            $displayTime .= ' <span style="font-size: 7pt; font-weight: bold; color: #6d28d9;">SF(RR)</span>';
                                        } elseif (!$isOkFinish) {
                                            $displayTime = '<strong>' . htmlspecialchars($statusStr) . '</strong>';
                                        }
                                ?>
                                    <tr>
                                        <td class="text-center font-bold" style="font-size: 11pt;"><?= htmlspecialchars((string)$displayRank) ?></td>
                                        <?php if($isRelayFlag): ?>
                                        <td class="font-bold" style="text-transform: uppercase;">
                                            <?= htmlspecialchars($res['team_name'] ?: $res['club_name']) ?>
                                            <?php if(!empty($res['is_mix_club'])): ?><div style="font-size: 7pt; color: #b45309; font-weight: 900;">MIX CLUB</div><?php endif; ?>
                                        </td>
                                        <?php endif; ?>
                                        <td class="text-center font-bold" style="font-size: 11pt;">
                                            <?php if(!empty($res['is_team_grouped']) && !empty($res['members'])): ?>
                                                <?php foreach($res['members'] as $idx => $m): ?>
                                                    <?= htmlspecialchars($m['bib'] ?? '-') ?><?= $idx < count($res['members']) - 1 ? '<br>' : '' ?>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <?= htmlspecialchars($res['bib_number'] ?? '-') ?>
                                            <?php endif; ?>
                                        </td>
                                        <td class="font-bold">
                                            <?php if(!empty($res['is_team_grouped']) && !empty($res['members'])): ?>
                                                <?php foreach($res['members'] as $idx => $m): ?>
                                                    <?= htmlspecialchars($m['name'] ?? '-') ?><?= $idx < count($res['members']) - 1 ? '<br>' : '' ?>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <?= htmlspecialchars($res['skater_name'] ?? '-') ?>
                                            <?php endif; ?>
                                        </td>
                                        <td style="color: #444; font-weight: bold;"><?= $renderClubHtml($res) ?></td>
                                        <?php if($raceFormat === 'PTP'): ?>
                                        <td class="text-center font-bold" style="font-size: 10pt;"><?= htmlspecialchars($res['point'] ?? '0') ?></td>
                                        <?php endif; ?>
                                        <td class="text-center font-bold" style="font-size: 10pt;"><?= $displayTime ?></td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                        <?php }; ?>

                        <?php if (!empty($comprehensiveResults)): ?>
                            <?php foreach ($comprehensiveResults as $cr):
                                $classInfo = $cr['classInfo'];
                                $round = $cr['round'];
                                $raceFormat = $cr['raceFormat'];
                                $isRelay = !empty($cr['isRelay']);
                                $results = $cr['results'];
                                $classPdfs = !empty($classInfo['result_pdf']) ? json_decode($classInfo['result_pdf'], true) : [];
                                $classPdfFile = $classPdfs[$round] ?? null;
                            ?>
                                <?php if($classPdfFile): ?>
                                    <div class="pdf-container class-pdf" data-url="<?= getenv('APP_URL') ?>/uploads/results/<?= htmlspecialchars($classPdfFile) ?>"></div>
                                <?php else: ?>
                                    <div class="race-header">
                                        <span class="race-badge">RACE <?= htmlspecialchars(str_pad((string)$classInfo['race_number'], 3, '0', STR_PAD_LEFT)) ?></span>
                                        <span class="race-title">
                                            <?= htmlspecialchars($classInfo['group_name'] ?? '') ?> - <?= htmlspecialchars($classInfo['gender'] ?? '') ?> - <?= htmlspecialchars($classInfo['distance_name'] ?? $classInfo['distance'] ?? '') ?>
                                            <?= !empty($classInfo['roller_name']) ? '(' . htmlspecialchars($classInfo['roller_name']) . ')' : '' ?>
                                        </span>
                                        <span class="race-round">HASIL <?= htmlspecialchars(strtoupper($round)) ?></span>
                                    </div>
                                    <?php
                                    $finalList = $isRelay
                                        ? \App\Helpers\RollTeamHelper::groupResultRowsForDisplay($results, true, null, (string)($classInfo['distance_name'] ?? ''))
                                        : $results;
                                    if ($isRelay && $mixMode === 'split'):
                                        $parts = \App\Helpers\RollTeamHelper::partitionMixAndPureTeams($finalList);
                                    ?>
                                        <div class="mix-section-title">🏅 Hasil Relay Murni (Klub)</div>
                                        <?php $renderBookResultTable($parts['pure'], true, $raceFormat, 'Tidak ada hasil Relay Murni pada nomor ini.'); ?>
                                        <div class="mix-section-title is-mix">🤝 Hasil Relay Mix (Gabungan Klub)</div>
                                        <?php $renderBookResultTable($parts['mix'], true, $raceFormat, 'Tidak ada hasil Relay Mix pada nomor ini.'); ?>
                                    <?php else: ?>
                                        <?php $renderBookResultTable($finalList, $isRelay, $raceFormat, 'Belum ada hasil perlombaan.'); ?>
                                    <?php endif; ?>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center font-bold" style="padding: 20px; border: 1px dashed #ccc;">Belum ada hasil yang dipublikasikan (Published).</div>
                        <?php endif; ?>
                    </td>
                </tr>
            </tbody>

            <!-- REPEATING FOOTER SPACER -->
            <tfoot>
                <tr>
                    <td><div class="footer-spacer"></div></td>
                </tr>
            </tfoot>
        </table>

        <!-- FOOTER SPONSOR -->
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

    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/2.16.105/pdf.min.js"></script>
    <script>
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/2.16.105/pdf.worker.min.js';

        async function renderPdf(url, containerId) {
            try {
                const loadingTask = pdfjsLib.getDocument(url);
                const pdf = await loadingTask.promise;
                const container = document.getElementById(containerId);
                if (!container) return;

                for (let pageNum = 1; pageNum <= pdf.numPages; pageNum++) {
                    const page = await pdf.getPage(pageNum);
                    const viewport = page.getViewport({ scale: 1.5 });
                    const canvas = document.createElement('canvas');
                    const context = canvas.getContext('2d');
                    canvas.height = viewport.height;
                    canvas.width = viewport.width;
                    await page.render({ canvasContext: context, viewport: viewport }).promise;
                    container.appendChild(canvas);
                }
            } catch (err) {
                console.error('Error rendering PDF: ', err);
            }
        }

        async function loadAllPdfs() {
            const promises = [];

            <?php if (!empty($event['cover_pdf'])):
                $ext = strtolower(pathinfo($event['cover_pdf'], PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)):
            ?>
                promises.push(renderPdf("<?= getenv('APP_URL') ?>/uploads/results/<?= htmlspecialchars($event['cover_pdf']) ?>", 'pdf-cover'));
            <?php endif; endif; ?>

            <?php if (!empty($event['medal_tally_pdf'])): ?>
                promises.push(renderPdf("<?= getenv('APP_URL') ?>/uploads/results/<?= htmlspecialchars($event['medal_tally_pdf']) ?>", 'pdf-medal'));
            <?php endif; ?>

            <?php if (!empty($event['best_skater_pdf'])): ?>
                promises.push(renderPdf("<?= getenv('APP_URL') ?>/uploads/results/<?= htmlspecialchars($event['best_skater_pdf']) ?>", 'pdf-mvp'));
            <?php endif; ?>

            document.querySelectorAll('.class-pdf').forEach((container, index) => {
                const url = container.getAttribute('data-url');
                const id = 'pdf-class-' + index;
                container.id = id;
                promises.push(renderPdf(url, id));
            });

            if (promises.length > 0) {
                await Promise.all(promises);
            }
        }

        window.addEventListener('load', loadAllPdfs);
    </script>
</body>
</html>
