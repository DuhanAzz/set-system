<?php
$filters = $filters ?? ['category' => 'ALL', 'scope' => 'paid', 'status' => 'all', 'search' => ''];
$totals = $totals ?? [];
$classes = $classes ?? [];

$rawHeader = !empty($event['header_logos']) ? json_decode($event['header_logos'], true) : [];
$headerLogos = ['left' => [], 'center' => [], 'right' => []];
if (isset($rawHeader[0]) && !is_array($rawHeader[0])) {
    $headerLogos['left'] = $rawHeader;
} elseif (is_array($rawHeader)) {
    $headerLogos = array_merge($headerLogos, $rawHeader);
}
$sponsors = !empty($event['sponsor_logos']) ? json_decode($event['sponsor_logos'], true) : [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Peserta per Nomor Lomba (Wasit & TM) - <?= htmlspecialchars($event['event_name'] ?? 'Event') ?></title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0; padding: 58px 0 30px 0;
            background: #525659;
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 9.5pt;
            color: #0f172a;
        }
        .toolbar {
            position: fixed; top: 0; left: 0; right: 0; z-index: 999;
            background: #0f172a; color: #fff; padding: 10px 20px;
            display: flex; align-items: center; justify-content: space-between; gap: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.35);
        }
        .toolbar label { font-size: 12px; display: inline-flex; align-items: center; gap: 6px; margin-right: 12px; cursor: pointer; }
        .btn { border: none; padding: 8px 16px; border-radius: 6px; font-weight: bold; cursor: pointer; font-size: 12px; }
        .btn-print { background: #2563eb; color: #fff; }
        .btn-close { background: #475569; color: #fff; }

        .sheet {
            width: 210mm; min-height: 297mm; margin: 16px auto; background: #fff;
            padding: 10mm 10mm 12mm 10mm; box-shadow: 0 0 15px rgba(0,0,0,0.45);
        }
        .kop { width: 100%; border-bottom: 3px double #0f172a; padding-bottom: 8px; margin-bottom: 12px; }
        .kop td { vertical-align: middle; }
        .kop img { max-height: 46px; width: auto; object-fit: contain; }
        .title { font-size: 14pt; font-weight: 900; text-transform: uppercase; margin: 0; }
        .subtitle { font-size: 9pt; color: #475569; margin: 3px 0 0 0; font-weight: 700; text-transform: uppercase; }

        .summary-strip {
            display: grid; grid-template-columns: repeat(5, 1fr); gap: 6px; margin-bottom: 10px;
        }
        .sum-box { border: 1px solid #cbd5e1; border-radius: 4px; padding: 6px 8px; background: #f8fafc; }
        .sum-box .lbl { font-size: 7pt; text-transform: uppercase; color: #64748b; font-weight: 800; }
        .sum-box .val { font-size: 11pt; font-weight: 900; margin-top: 2px; }

        table.data { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.data th, table.data td { border: 1px solid #334155; padding: 4px 6px; font-size: 8.5pt; }
        table.data th { background: #0f172a; color: #fff; text-transform: uppercase; font-size: 7.5pt; }
        table.data tr:nth-child(even) td { background: #f8fafc; }
        .text-center { text-align: center; }
        .font-bold { font-weight: 700; }
        .badge { display: inline-block; padding: 1px 5px; border-radius: 3px; font-size: 7pt; font-weight: 800; text-transform: uppercase; }
        .b-empty { background: #fee2e2; color: #991b1b; }
        .b-low { background: #fef3c7; color: #92400e; }
        .b-final { background: #dbeafe; color: #1e40af; }
        .b-heat { background: #d1fae5; color: #065f46; }

        body.hide-empty tr.row-empty { display: none; }
        body.hide-unpaid .col-unpaid { display: none; }

        .signs { display: flex; justify-content: space-between; margin-top: 24px; page-break-inside: avoid; }
        .sign-col { width: 38%; text-align: center; font-size: 8.5pt; }
        .sign-space { height: 52px; }
        .sponsors { margin-top: 16px; border-top: 1px dashed #cbd5e1; padding-top: 8px; text-align: center; }
        .sponsors img { width: 90px; height: 34px; max-width: 90px; max-height: 34px; object-fit: contain; object-position: center; margin: 2px 6px; vertical-align: middle; }

        @media print {
            @page { size: A4 portrait; margin: 8mm; }
            body { background: #fff; padding: 0; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .toolbar { display: none !important; }
            .sheet { margin: 0; box-shadow: none; width: auto; min-height: auto; padding: 0; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div>
            <strong>Rekap Nomor Lomba Wasit & TM</strong>
            <label style="margin-left:16px;"><input type="checkbox" checked onchange="document.body.classList.toggle('hide-empty', !this.checked)"> Tampilkan Kelas Kosong (0)</label>
            <label><input type="checkbox" checked onchange="document.body.classList.toggle('hide-unpaid', !this.checked)"> Tampilkan Pending/Unpaid</label>
        </div>
        <div>
            <button class="btn btn-close" onclick="window.close()">Tutup</button>
            <button class="btn btn-print" onclick="window.print()">Cetak A4</button>
        </div>
    </div>

    <div class="sheet">
        <table class="kop">
            <tr>
                <td width="20%"><?php foreach ($headerLogos['left'] as $l): ?><img src="<?= getenv('APP_URL') ?>/uploads/headers/<?= htmlspecialchars($l) ?>"><?php endforeach; ?></td>
                <td class="text-center">
                    <h1 class="title">Rekapitulasi Peserta per Nomor Lomba</h1>
                    <p class="subtitle"><?= htmlspecialchars($event['event_name'] ?? 'Event') ?> • Cakupan: <?= ($filters['scope'] ?? 'paid') === 'all' ? 'Paid + Proyeksi Pending/Unpaid' : 'Peserta Lunas (Paid)' ?></p>
                </td>
                <td width="20%" style="text-align:right;"><?php foreach ($headerLogos['right'] as $r): ?><img src="<?= getenv('APP_URL') ?>/uploads/headers/<?= htmlspecialchars($r) ?>"><?php endforeach; ?></td>
            </tr>
        </table>

        <div class="summary-strip">
            <div class="sum-box"><div class="lbl">Nomor Lomba</div><div class="val"><?= (int)($totals['total_classes'] ?? 0) ?></div></div>
            <div class="sum-box"><div class="lbl">Atlet Paid (Unik)</div><div class="val"><?= (int)($totals['paid_entries'] ?? 0) ?> (<?= (int)($totals['paid_athletes_unique'] ?? 0) ?>)</div></div>
            <div class="sum-box"><div class="lbl">Tim Beregu Paid</div><div class="val"><?= (int)($totals['paid_teams'] ?? 0) ?> Tim</div></div>
            <div class="sum-box"><div class="lbl">Estimasi Total Seri</div><div class="val"><?= (int)($totals['estimated_heats'] ?? 0) ?> Seri</div></div>
            <div class="sum-box"><div class="lbl">Kosong / Minim</div><div class="val"><?= (int)($totals['empty_classes'] ?? 0) ?> / <?= (int)($totals['low_classes'] ?? 0) ?></div></div>
        </div>

        <table class="data">
            <thead>
                <tr>
                    <th width="8%">Race</th>
                    <th width="11%">Kategori</th>
                    <th>Nomor Lomba / Jarak</th>
                    <th width="13%">KU & Gender</th>
                    <th width="12%">Paid</th>
                    <th class="col-unpaid" width="10%">Pending</th>
                    <th width="7%">Max/Seri</th>
                    <th width="8%">Est. Seri</th>
                    <th width="13%">Status TM</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($classes as $row):
                    $raceCode = $row['race_number'] !== '' ? ('R' . str_pad($row['race_number'], 3, '0', STR_PAD_LEFT)) : '-';
                    $badgeCls = match ($row['tm_status']) {
                        'empty' => 'b-empty', 'low' => 'b-low', 'direct_final' => 'b-final', default => 'b-heat',
                    };
                ?>
                <tr class="<?= $row['tm_status'] === 'empty' ? 'row-empty' : '' ?>">
                    <td class="text-center font-bold"><?= htmlspecialchars($raceCode) ?></td>
                    <td><?= htmlspecialchars($row['skate_class']) ?></td>
                    <td class="font-bold"><?= htmlspecialchars($row['distance_name']) ?><?= $row['is_eksebisi'] ? ' [EKS]' : '' ?></td>
                    <td class="text-center"><?= htmlspecialchars($row['group_name']) ?> (<?= htmlspecialchars($row['gender']) ?>)</td>
                    <td class="text-center font-bold">
                        <?= $row['is_team'] ? ((int)$row['paid_teams'] . ' Tim (' . (int)$row['paid_entries'] . ')') : ((int)$row['paid_entries'] . ' Atlet') ?>
                    </td>
                    <td class="text-center col-unpaid"><?= (int)$row['unpaid_entries'] ?></td>
                    <td class="text-center"><?= (int)$row['max_lanes'] ?></td>
                    <td class="text-center font-bold"><?= (int)$row['estimated_heats'] ?></td>
                    <td class="text-center"><span class="badge <?= $badgeCls ?>"><?= htmlspecialchars($row['tm_status_label']) ?></span></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="signs">
            <div class="sign-col">
                <div>Technical Delegate,</div>
                <div class="sign-space"></div>
                <div><strong>( ________________________ )</strong></div>
            </div>
            <div class="sign-col">
                <div>Chief Referee / Wasit Kepala,</div>
                <div class="sign-space"></div>
                <div><strong>( ________________________ )</strong></div>
            </div>
        </div>

        <?php if (!empty($sponsors)): ?>
            <div class="sponsors">
                <?php foreach ($sponsors as $sp): ?><img src="<?= getenv('APP_URL') ?>/<?= ltrim(str_replace('public/', '', htmlspecialchars((string)$sp)), '/') ?>" alt="Sponsor"><?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
