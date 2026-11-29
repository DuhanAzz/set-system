<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tanda Terima - <?= htmlspecialchars($clubName) ?></title>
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
            .btn-print, .btn-close { display: none; }
            /* Matikan margin bawaan browser agar menggunakan padding dari .sheet */
            @page { margin: 0; size: A4; }
            * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
        }

        .invoice-box {
            border: 2px dashed #333;
            padding: 15px;
            margin-bottom: 20px;
            background: #fdfdfd;
            border-radius: 8px;
        }
    </style>
</head>
<body>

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
                                    <h1 style="margin: 0; font-size: 16pt; text-transform: uppercase;">Tanda Terima Pendaftaran</h1>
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
                        <!-- INVOICE BOX -->
                        <div class="invoice-box">
                            <table style="width: 100%; border: none;">
                                <tr>
                                    <td style="width: 60%; vertical-align: top;">
                                        <p style="margin: 0; font-size: 10pt; color: #555; text-transform: uppercase;">Dibayarkan Oleh / Klub:</p>
                                        <h2 style="margin: 5px 0 15px 0; font-size: 16pt; font-weight: 900; color: #000; text-transform: uppercase;">
                                            <?= htmlspecialchars($clubName) ?>
                                        </h2>
                                        
                                        <table style="width: 100%; font-size: 10pt;">
                                            <tr>
                                                <td style="width: 150px; font-weight: bold;">Status Verifikasi</td>
                                                <td>: 
                                                    <?php if(isset($payData['status']) && $payData['status'] === 'Paid'): ?>
                                                        <span style="color: green; font-weight: bold; text-transform: uppercase;">LUNAS (TERVERIFIKASI)</span>
                                                    <?php else: ?>
                                                        <span style="color: red; font-weight: bold; text-transform: uppercase;">BELUM LUNAS</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                            <?php
                                            $approvedAmount = isset($payData['total_amount']) ? (float)$payData['total_amount'] : 0;
                                            $selisih = $totalTagihan - $approvedAmount;
                                            $hasApprovedPayment = (isset($payData['status']) && in_array($payData['status'], ['Paid', 'Pending'])) && $approvedAmount > 0;
                                            ?>
                                            <tr>
                                                <td style="font-weight: bold;">Total Tagihan (Terbaru)</td>
                                                <td style="font-weight: bold;">: Rp <?= number_format($totalTagihan, 0, ',', '.') ?></td>
                                            </tr>
                                            <?php if($hasApprovedPayment): ?>
                                            <tr>
                                                <td style="font-weight: bold; color: #555;">Telah Dibayar (Approved)</td>
                                                <td style="color: green;">: Rp <?= number_format($approvedAmount, 0, ',', '.') ?></td>
                                            </tr>
                                            <tr>
                                                <td style="font-weight: bold;">Selisih (Invoice Ke-2)</td>
                                                <td>: 
                                                    <?php if($selisih > 0): ?>
                                                        <span style="color: red; font-weight: bold;">+ Rp <?= number_format($selisih, 0, ',', '.') ?> (KURANG BAYAR)</span>
                                                    <?php elseif($selisih < 0): ?>
                                                        <span style="color: blue; font-weight: bold;">- Rp <?= number_format(abs($selisih), 0, ',', '.') ?> (LEBIH BAYAR)</span>
                                                    <?php else: ?>
                                                        <span style="color: #888; font-weight: bold;">Rp 0 (PAS)</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                            <?php endif; ?>
                                            <tr>
                                                <td style="font-weight: bold;">Jumlah Atlet</td>
                                                <td>: <?= count($groupedSkaters) ?> Atlet</td>
                                            </tr>
                                        </table>
                                    </td>
                                    <td style="width: 40%; text-align: right; vertical-align: middle;">
                                        <?php if(isset($payData['status']) && $payData['status'] === 'Paid'): ?>
                                            <div style="border: 4px solid green; display: inline-block; padding: 15px 25px; border-radius: 10px; color: green; font-weight: 900; font-size: 24pt; transform: rotate(-10deg); opacity: 0.8; letter-spacing: 5px;">
                                                PAID
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            </table>
                        </div>
                        
                        <p style="font-size: 11pt; font-weight: bold; margin-bottom: 5px; text-transform: uppercase; border-bottom: 2px solid #000; display: inline-block; padding-bottom: 2px;">
                            Rincian Daftar Atlet
                        </p>

                        <table class="schedule-table">
                            <thead>
                                <tr>
                                    <th class="text-center" style="width: 40px;">No</th>
                                    <th>Nama Atlet</th>
                                    <th class="text-center" style="width: 80px;">Gender</th>
                                    <th>Nomor Lomba (Kelas)</th>
                                    <th class="text-right" style="width: 120px;">Biaya</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($groupedSkaters)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center">Belum ada rincian atlet.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php $no = 1; foreach($groupedSkaters as $skId => $s): ?>
                                        <tr>
                                            <td class="text-center font-bold"><?= $no++ ?></td>
                                            <td class="font-bold" style="text-transform: uppercase;"><?= htmlspecialchars($s['info']['nama']) ?></td>
                                            <td class="text-center"><?= htmlspecialchars($s['info']['gender']) ?></td>
                                            <td>
                                                <ul style="margin: 0; padding-left: 15px; font-size: 9pt;">
                                                    <?php foreach($s['items'] as $item): ?>
                                                        <li>
                                                            <?php if(!empty($item['class_name'])): ?>
                                                                <span style="display:inline-block; padding: 1px 4px; background: #eee; border: 1px solid #ccc; border-radius: 3px; font-size: 7pt; font-weight: bold; margin-right: 4px;"><?= strtoupper($item['class_name']) ?></span>
                                                            <?php endif; ?>
                                                            <?= htmlspecialchars($item['stroke'] . ' (' . $item['age_group'] . ')') ?>
                                                            <?php if(!empty($item['is_manual'])): ?>
                                                                <span style="display:inline-block; padding: 1px 4px; background: #fff3cd; border: 1px solid #ffeeba; color: #856404; border-radius: 3px; font-size: 6pt; font-weight: bold; margin-left: 4px;">+ ADMIN</span>
                                                            <?php endif; ?>
                                                        </li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            </td>
                                            <td class="text-right font-bold">
                                                Rp <?= number_format($s['subtotal'] ?? 0, 0, ',', '.') ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="4" class="text-right font-bold" style="text-transform: uppercase;">Total Tagihan (Update Terbaru)</td>
                                    <td class="text-right font-bold" style="font-size: 11pt;">Rp <?= number_format($totalTagihan, 0, ',', '.') ?></td>
                                </tr>
                                <?php if($hasApprovedPayment): ?>
                                <tr>
                                    <td colspan="4" class="text-right" style="color: #555; text-transform: uppercase;">Sudah Dibayar (Approved)</td>
                                    <td class="text-right" style="color: green;">Rp <?= number_format($approvedAmount, 0, ',', '.') ?></td>
                                </tr>
                                <tr>
                                    <td colspan="4" class="text-right font-bold" style="text-transform: uppercase;">Selisih (Sisa Pembayaran)</td>
                                    <td class="text-right font-bold" style="font-size: 11pt;">
                                        <?php if($selisih > 0): ?>
                                            <span style="color: red;">+ Rp <?= number_format($selisih, 0, ',', '.') ?></span>
                                        <?php elseif($selisih < 0): ?>
                                            <span style="color: blue;">- Rp <?= number_format(abs($selisih), 0, ',', '.') ?></span>
                                        <?php else: ?>
                                            LUNAS
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tfoot>
                        </table>
                        
                        <?php if(!empty($teams)): ?>
                        <div style="margin-top: 30px; padding-top: 15px; border-top: 1px dashed #ccc;">
                            <h2 style="font-size: 11pt; font-weight: 900; color: #333; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 10px;">Susunan Tim Relay</h2>
                            <table style="width: 100%; text-align: left; border-collapse: collapse; border: 1px solid #ccc; font-size: 10pt;">
                                <thead>
                                    <tr style="background-color: #f8fafc; text-transform: uppercase; font-weight: 900; color: #334155;">
                                        <th style="border: 1px solid #ccc; padding: 8px; text-align: center; width: 40px;">NO</th>
                                        <th style="border: 1px solid #ccc; padding: 8px;">NAMA TIM</th>
                                        <th style="border: 1px solid #ccc; padding: 8px;">NAMA ATLET</th>
                                        <th style="border: 1px solid #ccc; padding: 8px; text-align: center;">GENDER</th>
                                        <th style="border: 1px solid #ccc; padding: 8px;">NOMOR LOMBA</th>
                                        <th style="border: 1px solid #ccc; padding: 8px;">KLUB / KONTINGEN</th>
                                    </tr>
                                </thead>
                                <?php
                                $normalizedTeams = [];
                                foreach ($teams as $k => $group) {
                                    if (isset($group['members']) && is_array($group['members'])) {
                                        $normalizedTeams[] = $group;
                                    } elseif (is_array($group)) {
                                        foreach ($group as $m) {
                                            $tName = (string)($m['team_name'] ?? $k);
                                            $rName = (string)($m['race_name'] ?? '');
                                            $subKey = $rName . '|' . mb_strtoupper($tName);
                                            if (!isset($normalizedTeams[$subKey])) {
                                                $normalizedTeams[$subKey] = ['team_name' => $tName, 'race_name' => $rName, 'members' => []];
                                            }
                                            $normalizedTeams[$subKey]['members'][] = $m;
                                        }
                                    }
                                }
                                $no = 1;
                                foreach ($normalizedTeams as $tg):
                                    $teamName = (string)($tg['team_name'] ?? '-');
                                    $members  = $tg['members'] ?? [];
                                    $rowspan  = count($members);
                                    if ($rowspan === 0) continue;
                                ?>
                                <tbody style="page-break-inside: avoid; break-inside: avoid;">
                                    <?php foreach ($members as $index => $m): ?>
                                        <tr>
                                            <?php if ($index === 0): ?>
                                                <td style="border: 1px solid #ccc; border-top: 2px solid #475569; padding: 8px; text-align: center; font-weight: bold; vertical-align: middle;" rowspan="<?= $rowspan ?>"><?= $no++ ?></td>
                                                <td style="border: 1px solid #ccc; border-top: 2px solid #475569; padding: 8px; font-weight: bold; vertical-align: middle; background-color: #f8fafc;" rowspan="<?= $rowspan ?>">
                                                    <div><?= htmlspecialchars($teamName) ?></div>
                                                    <div style="font-size: 7.5pt; color: #64748b; font-weight: 600; margin-top: 2px;"><?= $rowspan ?> Atlet</div>
                                                </td>
                                            <?php endif; ?>
                                            <td style="border: 1px solid #ccc; <?= $index === 0 ? 'border-top: 2px solid #475569;' : '' ?> padding: 8px; font-weight: 600;">
                                                <?= htmlspecialchars((string)$m['skater_name']) ?>
                                                <?php if (($m['team_role'] ?? '') === 'cadangan'): ?>
                                                    <span style="display:inline-block; padding: 1px 4px; background: #fef3c7; border: 1px solid #f59e0b; color: #92400e; border-radius: 3px; font-size: 7pt; font-weight: bold; margin-left: 4px;">CADANGAN</span>
                                                <?php endif; ?>
                                            </td>
                                            <td style="border: 1px solid #ccc; <?= $index === 0 ? 'border-top: 2px solid #475569;' : '' ?> padding: 8px; text-align: center;"><?= htmlspecialchars((string)$m['gender']) ?></td>
                                            <td style="border: 1px solid #ccc; <?= $index === 0 ? 'border-top: 2px solid #475569;' : '' ?> padding: 8px; font-size: 9pt; color: #64748b; text-transform: uppercase;"><?= htmlspecialchars((string)$m['race_name']) ?></td>
                                            <td style="border: 1px solid #ccc; <?= $index === 0 ? 'border-top: 2px solid #475569;' : '' ?> padding: 8px; font-weight: 500;"><?= htmlspecialchars((string)$m['club_name']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <?php endforeach; ?>
                            </table>
                        </div>
                        <?php endif; ?>
                        
                        <p style="font-size: 8pt; margin-top: 15px; text-align: justify; color: #555;">
                            <em>* Dokumen ini adalah tanda terima resmi. Semua data atlet dan nomor lomba yang tercetak di atas telah tervalidasi dan sah mengikuti perlombaan. Harap simpan dokumen ini sebagai bukti jika terjadi perbedaan data di lapangan.</em>
                        </p>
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

    <!-- SCRIPT AUTO PRINT OPTIONAL -->
    <script>
        window.onload = function() {
            // window.print();
        };
    </script>
</body>
</html>
