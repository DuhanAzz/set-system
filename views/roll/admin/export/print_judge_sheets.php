<?php
$mode = $mode ?? 'judge';
$races = $races ?? [];
$dqRules = $dq_rules ?? [];
$modeTitle = match ($mode) {
    'callroom' => 'Call Room / Marshalling Checklist',
    'dq'       => 'Berita Acara Pelanggaran & Diskualifikasi (DQ)',
    default    => 'Blanko Penjurian & Pencatatan Lapangan',
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($modeTitle) ?> - <?= htmlspecialchars($event['event_name'] ?? 'Event') ?></title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0; padding: 58px 0 30px 0; background: #525659;
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 9pt; color: #0f172a;
        }
        .toolbar {
            position: fixed; top: 0; left: 0; right: 0; z-index: 999;
            background: #0f172a; color: #fff; padding: 10px 20px;
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.35);
        }
        .tab-link {
            color: #cbd5e1; text-decoration: none; font-size: 11px; font-weight: 800;
            text-transform: uppercase; padding: 6px 10px; border-radius: 6px; border: 1px solid #334155;
        }
        .tab-link.active { background: #2563eb; border-color: #2563eb; color: #fff; }
        .btn { border: none; padding: 8px 16px; border-radius: 6px; font-weight: bold; cursor: pointer; font-size: 12px; }
        .btn-print { background: #10b981; color: #fff; }
        .btn-close { background: #475569; color: #fff; }

        .sheet {
            width: 210mm; min-height: 297mm; margin: 16px auto; background: #fff;
            padding: 10mm; box-shadow: 0 0 15px rgba(0,0,0,0.45);
        }
        .doc-head { border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 14px; display: flex; justify-content: space-between; align-items: flex-end; }
        .doc-head h1 { margin: 0; font-size: 14pt; text-transform: uppercase; }
        .doc-head .meta { font-size: 8.5pt; color: #475569; font-weight: 700; margin-top: 2px; }

        .race-block { margin-bottom: 16px; page-break-inside: avoid; }
        .race-bar {
            background: #0f172a; color: #fff; padding: 5px 8px;
            display: flex; justify-content: space-between; align-items: center;
            font-size: 9pt; font-weight: 800; text-transform: uppercase;
        }
        .heat-bar {
            background: #e2e8f0; color: #0f172a; padding: 3px 8px;
            font-size: 8pt; font-weight: 800; text-transform: uppercase;
            border-left: 1px solid #334155; border-right: 1px solid #334155;
            display: flex; justify-content: space-between;
        }
        table.ws { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        table.ws th, table.ws td { border: 1px solid #334155; padding: 4px 6px; font-size: 8.5pt; }
        table.ws th { background: #f1f5f9; text-transform: uppercase; font-size: 7.5pt; }
        .text-center { text-align: center; }
        .font-bold { font-weight: 700; }
        .box-check { display: inline-block; width: 12px; height: 12px; border: 1.5px solid #0f172a; vertical-align: middle; }
        .signs { display: flex; justify-content: space-between; margin-top: 18px; page-break-inside: avoid; }
        .sign-col { width: 32%; text-align: center; font-size: 8pt; }
        .sign-space { height: 48px; }

        @media print {
            @page { size: A4 portrait; margin: 8mm; }
            body { background: #fff; padding: 0; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .toolbar { display: none !important; }
            .sheet { margin: 0; box-shadow: none; width: auto; min-height: auto; padding: 0; }
        }
    </style>
</head>
<body>
    <?php
    $qExtra = !empty($filters['race_class_id']) ? ('&race_class_id=' . (int)$filters['race_class_id']) : '';
    $qCat = '&category=' . urlencode($filters['category'] ?? 'ALL');
    ?>
    <div class="toolbar">
        <div style="display:flex;align-items:center;gap:6px;">
            <strong style="margin-right:8px;">Lembar Juri:</strong>
            <a href="?mode=callroom<?= $qCat . $qExtra ?>" class="tab-link <?= $mode === 'callroom' ? 'active' : '' ?>">Call Room</a>
            <a href="?mode=judge<?= $qCat . $qExtra ?>" class="tab-link <?= $mode === 'judge' ? 'active' : '' ?>">Blanko Juri</a>
            <a href="?mode=dq<?= $qCat . $qExtra ?>" class="tab-link <?= $mode === 'dq' ? 'active' : '' ?>">Berita Acara DQ</a>
        </div>
        <div>
            <button class="btn btn-close" onclick="window.close()">Tutup</button>
            <button class="btn btn-print" onclick="window.print()">Cetak A4</button>
        </div>
    </div>

    <div class="sheet">
        <div class="doc-head">
            <div>
                <h1><?= htmlspecialchars($modeTitle) ?></h1>
                <div class="meta"><?= htmlspecialchars($event['event_name'] ?? 'Event') ?> • Dicetak <?= date('d/m/Y H:i') ?></div>
            </div>
            <div style="font-size:8pt;text-align:right;font-weight:700;">
                Halaman Operasional Wasit & Juri
            </div>
        </div>

        <?php if ($mode === 'dq'): ?>
            <p style="font-size:8.5pt;margin:0 0 8px 0;"><strong>Catatan Resmi Pelanggaran / Diskualifikasi / Peringatan Lapangan:</strong></p>
            <table class="ws">
                <thead>
                    <tr>
                        <th width="4%">No</th>
                        <th width="9%">No. Race</th>
                        <th width="10%">Heat / Babak</th>
                        <th width="8%">BIB</th>
                        <th width="18%">Nama Atlet / Tim</th>
                        <th width="10%">Kode DQ</th>
                        <th>Uraian Kejadian / Lap</th>
                        <th width="11%">Keputusan</th>
                        <th width="10%">Paraf Juri</th>
                    </tr>
                </thead>
                <tbody>
                    <?php for ($r = 1; $r <= 14; $r++): ?>
                    <tr>
                        <td class="text-center" style="height:28px;"><?= $r ?></td>
                        <td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td>
                    </tr>
                    <?php endfor; ?>
                </tbody>
            </table>

            <p style="font-size:8.5pt;margin:14px 0 6px 0;"><strong>Referensi Kode Pelanggaran (DQ Rules):</strong></p>
            <table class="ws">
                <thead>
                    <tr><th width="16%">Kode</th><th>Deskripsi Pelanggaran</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($dqRules as $rule): ?>
                    <tr>
                        <td class="font-bold text-center"><?= htmlspecialchars($rule['kode_dq']) ?></td>
                        <td><?= htmlspecialchars($rule['deskripsi']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="signs">
                <div class="sign-col"><div>Juri Lintasan / Pengawas,</div><div class="sign-space"></div><div><strong>( ____________________ )</strong></div></div>
                <div class="sign-col"><div>Chief Referee / Wasit Kepala,</div><div class="sign-space"></div><div><strong>( ____________________ )</strong></div></div>
                <div class="sign-col"><div>Technical Delegate,</div><div class="sign-space"></div><div><strong>( ____________________ )</strong></div></div>
            </div>
        <?php elseif (empty($races)): ?>
            <p style="text-align:center;padding:30px;color:#64748b;font-weight:bold;">Belum ada peserta berstatus Paid untuk filter ini.</p>
        <?php else: ?>
            <?php foreach ($races as $rData):
                $cls = $rData['class'];
                $raceCode = $cls['race_number'] !== '' ? ('R' . str_pad($cls['race_number'], 3, '0', STR_PAD_LEFT)) : '-';
                $sheetType = $rData['sheet_type'];
            ?>
            <div class="race-block">
                <div class="race-bar">
                    <span><?= htmlspecialchars($raceCode) ?> — <?= htmlspecialchars($cls['skate_class']) ?> | <?= htmlspecialchars($cls['distance_name']) ?> — <?= htmlspecialchars($cls['group_name']) ?> (<?= htmlspecialchars($cls['gender']) ?>)</span>
                    <span><?= $cls['is_team'] ? ($cls['paid_teams'] . ' Tim / ' . $cls['paid_entries'] . ' Atlet') : ($cls['paid_entries'] . ' Atlet') ?></span>
                </div>

                <?php foreach ($rData['heats'] as $heatLabel => $items): ?>
                    <div class="heat-bar">
                        <span><?= htmlspecialchars($heatLabel) ?></span>
                        <span><?= $rData['is_seeded'] ? 'Seeded' : 'Daftar Peserta Lunas' ?></span>
                    </div>

                    <?php if ($sheetType === 'team'): ?>
                        <table class="ws">
                            <thead>
                                <tr>
                                    <th width="6%">No</th>
                                    <th width="20%">Nama Tim</th>
                                    <th>Anggota (Inti & Cadangan)</th>
                                    <th width="18%">Klub / Kontingen</th>
                                    <?php if ($mode === 'callroom'): ?>
                                        <th width="8%">Hadir</th>
                                        <th width="8%">Gear</th>
                                        <th width="8%">DNS</th>
                                    <?php else: ?>
                                        <th width="14%">Waktu Manual</th>
                                        <th width="8%">Rank</th>
                                        <th width="10%">Zona/DQ</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $idx => $tg):
                                    $clubLabel = $tg['members'][0]['club_name'] ?? '-';
                                    $memberStrs = [];
                                    foreach ($tg['members'] as $m) {
                                        $bib = !empty($m['bib_number']) ? ('[' . $m['bib_number'] . '] ') : '';
                                        $role = (($m['team_role'] ?? '') === 'cadangan') ? ' (Cad)' : '';
                                        $memberStrs[] = $bib . ($m['skater_name'] ?? '-') . $role;
                                    }
                                ?>
                                <tr>
                                    <td class="text-center font-bold"><?= $idx + 1 ?></td>
                                    <td class="font-bold"><?= htmlspecialchars($tg['display_name']) ?></td>
                                    <td><?= htmlspecialchars(implode(' • ', $memberStrs)) ?></td>
                                    <td><?= htmlspecialchars($clubLabel) ?></td>
                                    <?php if ($mode === 'callroom'): ?>
                                        <td class="text-center"><span class="box-check"></span></td>
                                        <td class="text-center"><span class="box-check"></span></td>
                                        <td class="text-center"><span class="box-check"></span></td>
                                    <?php else: ?>
                                        <td></td><td></td><td></td>
                                    <?php endif; ?>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <table class="ws">
                            <thead>
                                <tr>
                                    <th width="6%"><?= $sheetType === 'sprint' ? 'Grid' : 'Pos' ?></th>
                                    <th width="9%">BIB</th>
                                    <th>Nama Atlet</th>
                                    <th width="20%">Klub / Kontingen</th>
                                    <?php if ($mode === 'callroom'): ?>
                                        <th width="8%">Hadir</th>
                                        <th width="8%">Helm/Gear</th>
                                        <th width="8%">DNS</th>
                                        <th width="12%">Ket</th>
                                    <?php elseif ($sheetType === 'eliminasi'): ?>
                                        <th width="14%">Lap Eliminasi</th>
                                        <th width="16%">Catatan Juri</th>
                                        <th width="8%">Rank</th>
                                    <?php elseif ($sheetType === 'ptp'): ?>
                                        <th width="20%">Turus Poin Lap</th>
                                        <th width="9%">Tot. Poin</th>
                                        <th width="8%">Rank</th>
                                    <?php else: ?>
                                        <th width="16%">Waktu Stopwatch</th>
                                        <th width="8%">Rank</th>
                                        <th width="10%">Status/DQ</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $idx => $s): ?>
                                <tr>
                                    <td class="text-center font-bold"><?= (int)($s['start_grid'] ?? ($idx + 1)) ?></td>
                                    <td class="text-center font-bold"><?= htmlspecialchars($s['bib_number'] ?: '-') ?></td>
                                    <td class="font-bold"><?= htmlspecialchars($s['skater_name'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars($s['club_name'] ?? '-') ?></td>
                                    <?php if ($mode === 'callroom'): ?>
                                        <td class="text-center"><span class="box-check"></span></td>
                                        <td class="text-center"><span class="box-check"></span></td>
                                        <td class="text-center"><span class="box-check"></span></td>
                                        <td></td>
                                    <?php elseif ($sheetType === 'eliminasi' || $sheetType === 'ptp'): ?>
                                        <td></td><td></td><td></td>
                                    <?php else: ?>
                                        <td></td><td></td><td></td>
                                    <?php endif; ?>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</body>
</html>
