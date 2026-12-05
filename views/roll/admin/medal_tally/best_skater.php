<style>
    @import url('https://fonts.googleapis.com/css2?family=Roboto+Condensed:wght@400;700;900&family=Courier+Prime:wght@400;700&display=swap');
    
    * { box-sizing: border-box; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
    
    .page-wrapper { background: white; width: 210mm; margin: 20px auto; padding: 0 10mm; min-height: 297mm; position: relative; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
    
    /* FOOTER SPONSOR */
    .footer-fixed { position: fixed; bottom: 0; left: 0; right: 0; height: 20mm; background: white; border-top: 2px double #000; display: flex; flex-direction: column; justify-content: center; align-items: center; padding: 5px 10mm 15px 10mm; z-index: 999; display: none; }
    .footer-sponsors { display: flex; gap: 10px; align-items: center; justify-content: center; flex: 1; flex-wrap: wrap; }
    .footer-sponsors img { width: 90px; height: 34px; max-width: 90px; max-height: 34px; object-fit: contain; object-position: center; margin: 2px 6px; vertical-align: middle; }
    
    /* KOP SURAT */
    .header-fixed { position: fixed; top: 0; left: 0; right: 0; height: 35mm; background: white; border-bottom: 3px double #000; display: grid; grid-template-columns: 110px 1fr 110px; align-items: flex-end; padding: 5px 10mm 3px 10mm; z-index: 999; display: none; }
    .header-center { display: flex; flex-direction: column; align-items: center; justify-content: flex-end; text-align: center; line-height: 1.2; color: #000; }
    .header-line-1 { font-size: 14pt; font-weight: 900; text-transform: uppercase; margin-bottom: 2px; }
    .header-line-2 { font-size: 9pt; font-weight: bold; text-transform: uppercase; }
    .header-line-3 { font-size: 9pt; font-weight: bold; text-transform: uppercase; }
    .header-line-4 { height: 3px; } 
    .header-line-5 { font-size: 18pt; font-weight: 900; text-transform: uppercase; letter-spacing: 2px; color: #000; margin-top: 2px; margin-bottom: 0px; line-height: 1; }

    /* SPACER TABEL CETAK */
    .layout-table { width: 100%; border-collapse: collapse; border: none; }
    .layout-header-space { height: 42mm; } 
    .layout-footer-space { height: 25mm; }

    /* EVENT HEADER PADAT */
    .event-header { position: relative; display: flex; justify-content: space-between; align-items: flex-end; border-top: none; border-bottom: 2px solid #000; padding: 2px 0; margin-top: 10px; margin-bottom: 2px; background: #fff; font-family: 'Arial', sans-serif; min-height: 30px; }
    .eh-left-group { display: flex; flex-direction: column; justify-content: center; width: 220px; line-height: 1.1; z-index: 2; position: relative; background: white; text-align: left; }
    .eh-number { font-size: 10pt; font-weight: 900; margin-bottom: 2px; }
    .eh-center { position: absolute; left: 50%; bottom: 3px; transform: translateX(-50%); text-align: center; width: 50%; z-index: 1; }
    .eh-title  { font-size: 11pt; font-weight: 800; text-transform: uppercase; }
    .eh-right  { width: 120px; text-align: right; z-index: 2; position: relative; background: white; display: flex; flex-direction: column; justify-content: flex-end; }

    /* TABEL KLASEMEN PADAT */
    .data-table { width: 100%; border-collapse: collapse; table-layout: fixed; font-family: 'Courier New', Courier, monospace; font-size: 8pt; margin-bottom: 8px; }
    .data-table th { background-color: #e5e7eb; border-top: 1px solid #000; border-bottom: 2px solid #000; padding: 2px 4px; font-family: 'Arial Narrow', sans-serif; font-weight: bold; font-size: 8pt; text-align: center; }
    .data-table td { padding: 4px; border-bottom: 1px solid #ccc; vertical-align: middle; }
    
    .col-rank { width: 5%; text-align: center; font-weight: bold; background: #f8f9fa; border-right: 1px solid #eee; }
    .col-nama { width: 35%; text-align: left; padding-left: 5px; font-weight: bold; line-height: 1.1; text-transform: uppercase; white-space: normal; }
    .col-tim { width: 30%; text-align: left; padding-left: 5px; white-space: normal; line-height: 1.1; }
    .col-med { width: 7.5%; text-align: center; font-weight: 900; font-size: 10pt; }
    
    .bg-gold { background-color: #fef3c7 !important; color: #92400e; }
    .bg-silver { background-color: #f3f4f6 !important; color: #374151; }
    .bg-bronze { background-color: #ffedd5 !important; color: #9a3412; }
    .bg-total { background-color: #e0f2fe !important; color: #075985; border-left: 1px solid #ccc; border-right: 1px solid #ccc; }

    .block-tabel { page-break-inside: avoid; margin-bottom: 20px; }

    @media print {
        @page { size: A4; margin: 0; }
        nav, aside, header, .sidebar, .no-print, .fixed, .navbar, .topbar, .sticky, #sidebar { display: none !important; }
        #main-wrapper { padding: 0 !important; margin: 0 !important; min-height: auto !important; background: white !important; }
        body, html { margin: 0 !important; padding: 0 !important; background: white !important; width: 100%; height: 100%; font-family: 'Arial', sans-serif; }
        .page-wrapper { margin: 0; width: 100%; box-shadow: none; padding: 0 10mm; min-height: auto; position: relative; }
        .header-fixed { display: grid !important; }
        .footer-fixed { display: flex !important; justify-content: center !important; }
        .layout-table > thead { display: table-header-group !important; }
        .data-table > thead { display: table-row-group !important; }
    }
</style>

<div class="max-w-[210mm] mx-auto mb-6 space-y-4 no-print">
    <div class="bg-white p-4 rounded-xl shadow border border-slate-200 flex flex-col md:flex-row justify-between items-center gap-4">
        <div>
            <h1 class="font-bold text-lg text-slate-800">REKAPITULASI MEDALI</h1>
            <p class="text-xs text-slate-500">Pilih mode tampilan:</p>
        </div>
        <div class="flex gap-2 bg-slate-100 p-1 rounded-lg">
            <a href="<?= getenv('APP_URL') ?>/roll/admin/medal_tally" class="text-gray-500 hover:text-gray-700 px-4 py-1.5 rounded text-xs font-bold uppercase transition">
                🏆 Juara Umum (Klub)
            </a>
            <a href="<?= getenv('APP_URL') ?>/roll/admin/medal_tally/best_skater" class="bg-white shadow text-blue-700 px-4 py-1.5 rounded text-xs font-bold uppercase transition">
                🛼 Pesepatu Roda Terbaik
            </a>
        </div>
    </div>

    <!-- Filter Form -->
    <?php
    $includeIndividu = $includeIndividu ?? true;
    $includeTeam = $includeTeam ?? false;
    $thbRules = $thbRules ?? ['min_rule_enabled' => 1, 'min_gold' => 3, 'min_silver' => 4, 'min_bronze' => 5, 'exclude_mix_club' => 1, 'count_mode' => 'participant'];
    $classBreakdown = $classBreakdown ?? [];
    $mvpSummary = $mvpSummary ?? ['total_classes' => 0, 'full_counted' => 0, 'partial_counted' => 0, 'failed_rule' => 0, 'filtered_out' => 0, 'no_result' => 0];
    $hasCustomFilter = !empty($selectedCategory) || !empty($selectedGroup) || !empty($selectedGender) || !$includeIndividu || $includeTeam;
    ?>
    <div class="bg-white p-4 rounded-xl shadow border border-slate-200 flex flex-col gap-4">
        <form method="GET" action="<?= getenv('APP_URL') ?>/roll/admin/medal_tally/best_skater" class="space-y-3 w-full">
            <input type="hidden" name="submitted" value="1">
            <div class="flex flex-col md:flex-row gap-4 w-full items-end">
                <div class="flex-1 w-full">
                    <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1 block">Kategori Lomba</label>
                    <select name="category" class="w-full text-sm border-slate-300 rounded-lg p-2 bg-slate-50 focus:border-blue-500 focus:ring-blue-500">
                        <option value="">Semua Kategori</option>
                        <?php foreach($filterCategories as $cat): ?>
                            <option value="<?= htmlspecialchars($cat) ?>" <?= ($selectedCategory == $cat) ? 'selected' : '' ?>><?= htmlspecialchars($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="flex-1 w-full">
                    <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1 block">Kelompok Umur</label>
                    <select name="group" class="w-full text-sm border-slate-300 rounded-lg p-2 bg-slate-50 focus:border-blue-500 focus:ring-blue-500">
                        <option value="">Semua Umur</option>
                        <?php foreach($filterGroups as $grp): ?>
                            <option value="<?= htmlspecialchars($grp) ?>" <?= ($selectedGroup == $grp) ? 'selected' : '' ?>><?= htmlspecialchars($grp) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="flex-1 w-full">
                    <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1 block">Jenis Kelamin</label>
                    <select name="gender" class="w-full text-sm border-slate-300 rounded-lg p-2 bg-slate-50 focus:border-blue-500 focus:ring-blue-500">
                        <option value="">Semua</option>
                        <option value="Putra" <?= ($selectedGender == 'Putra') ? 'selected' : '' ?>>Putra</option>
                        <option value="Putri" <?= ($selectedGender == 'Putri') ? 'selected' : '' ?>>Putri</option>
                    </select>
                </div>

                <div class="flex gap-2 w-full md:w-auto">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2 rounded-lg text-xs font-bold uppercase shadow-sm transition flex-1 md:flex-none cursor-pointer">
                        🔍 Filter
                    </button>
                    <?php if($hasCustomFilter): ?>
                        <a href="<?= getenv('APP_URL') ?>/roll/admin/medal_tally/best_skater" class="bg-slate-200 hover:bg-slate-300 text-slate-700 px-5 py-2 rounded-lg text-xs font-bold uppercase shadow-sm transition flex-1 md:flex-none text-center">
                            Reset
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-100">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="text-[10px] font-black text-slate-500 uppercase tracking-wider">Cakupan Nomor:</span>
                    <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border cursor-pointer text-xs font-bold transition <?= $includeIndividu ? 'bg-blue-50 border-blue-300 text-blue-800' : 'bg-slate-50 border-slate-200 text-slate-500' ?>">
                        <input type="checkbox" name="include_individu" value="1" <?= $includeIndividu ? 'checked' : '' ?> onchange="this.form.submit()" class="w-4 h-4 accent-blue-600 cursor-pointer">
                        <span>👤 Nomor Individu</span>
                    </label>
                    <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border cursor-pointer text-xs font-bold transition <?= $includeTeam ? 'bg-indigo-50 border-indigo-300 text-indigo-800' : 'bg-slate-50 border-slate-200 text-slate-500' ?>">
                        <input type="checkbox" name="include_team" value="1" <?= $includeTeam ? 'checked' : '' ?> onchange="this.form.submit()" class="w-4 h-4 accent-indigo-600 cursor-pointer">
                        <span>👥 Nomor Tim (Relay / Pair / TTT)</span>
                    </label>
                </div>

                <a href="<?= getenv('APP_URL') ?>/roll/admin/medal_tally" class="text-[10px] font-bold text-slate-600 hover:text-blue-700 bg-slate-100 px-2.5 py-1 rounded-full border border-slate-200">
                    ⚙️ Aturan THB: <?= !empty($thbRules['min_rule_enabled']) ? ('Min ' . (int)$thbRules['min_gold'] . '/' . (int)$thbRules['min_silver'] . '/' . (int)$thbRules['min_bronze'] . ' • ' . (($thbRules['count_mode'] ?? 'participant') === 'contingent' ? 'Per Kontingen' : 'Per Peserta')) : 'Min OFF' ?> &bull; <?= !empty($thbRules['exclude_mix_club']) ? 'Mix Eksklusif' : 'Mix Dihitung' ?>
                </a>
            </div>
        </form>
    </div>

    <!-- Daftar & Status Perhitungan Nomor Lomba -->
    <div class="bg-white rounded-xl shadow border border-slate-200 p-4 space-y-3 no-print">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
            <div>
                <h2 class="text-xs font-black text-slate-800 uppercase tracking-wider">📋 Status Perhitungan Nomor Lomba (<?= (int)$mvpSummary['total_classes'] ?> Nomor)</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">Menampilkan nomor yang terhitung penuh, terhitung sebagian, serta nomor yang gagal terhitung karena aturan THB atau filter.</p>
            </div>
            <div class="flex flex-wrap items-center gap-1.5 text-[10px] font-black uppercase">
                <button type="button" onclick="filterClassStatus('all', this)" class="mvp-cls-tab px-2.5 py-1 rounded-full bg-slate-900 text-white cursor-pointer">Semua (<?= (int)$mvpSummary['total_classes'] ?>)</button>
                <button type="button" onclick="filterClassStatus('issue', this)" class="mvp-cls-tab px-2.5 py-1 rounded-full bg-rose-50 text-rose-700 border border-rose-200 cursor-pointer">⚠️ Gagal / Sebagian (<?= (int)$mvpSummary['failed_rule'] + (int)$mvpSummary['partial_counted'] ?>)</button>
                <button type="button" onclick="filterClassStatus('counted', this)" class="mvp-cls-tab px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 cursor-pointer">✅ Dihitung (<?= (int)$mvpSummary['full_counted'] + (int)$mvpSummary['partial_counted'] ?>)</button>
                <button type="button" onclick="filterClassStatus('filtered', this)" class="mvp-cls-tab px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 border border-slate-200 cursor-pointer">🚫 Filter/Kosong (<?= (int)$mvpSummary['filtered_out'] + (int)$mvpSummary['no_result'] ?>)</button>
            </div>
        </div>

        <div class="overflow-x-auto max-h-72 border border-slate-200 rounded-lg">
            <table class="w-full text-left border-collapse text-[11px]">
                <thead class="bg-slate-100 sticky top-0 text-[10px] uppercase text-slate-600">
                    <tr>
                        <th class="p-2 border-b">Nomor Lomba</th>
                        <th class="p-2 border-b text-center w-20">Jenis</th>
                        <th class="p-2 border-b text-center w-28">Peserta / Kont.</th>
                        <th class="p-2 border-b text-center w-36">Status</th>
                        <th class="p-2 border-b">Keterangan Aturan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($classBreakdown)): ?>
                        <tr><td colspan="5" class="p-4 text-center text-slate-400 italic">Tidak ada nomor lomba yang cocok dengan filter.</td></tr>
                    <?php else: ?>
                        <?php foreach ($classBreakdown as $cb):
                            $st = $cb['status_code'];
                            $badgeCls = match($st) {
                                'counted_full'    => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                'partial_counted' => 'bg-amber-100 text-amber-800 border-amber-200',
                                'failed_rule'     => 'bg-rose-100 text-rose-800 border-rose-200',
                                'filtered_out'    => 'bg-slate-100 text-slate-600 border-slate-200',
                                default           => 'bg-zinc-100 text-zinc-500 border-zinc-200',
                            };
                            $stGroup = match($st) {
                                'counted_full'    => 'counted',
                                'partial_counted' => 'issue counted',
                                'failed_rule'     => 'issue',
                                default           => 'filtered',
                            };
                        ?>
                        <tr class="mvp-cls-row <?= $st === 'failed_rule' ? 'bg-rose-50/40' : ($st === 'partial_counted' ? 'bg-amber-50/40' : '') ?>" data-st="<?= htmlspecialchars($stGroup) ?>">
                            <td class="p-2 font-bold text-slate-800"><?= htmlspecialchars($cb['label']) ?></td>
                            <td class="p-2 text-center">
                                <span class="px-2 py-0.5 rounded text-[9px] font-black uppercase <?= !empty($cb['is_team']) ? 'bg-indigo-100 text-indigo-700' : 'bg-blue-50 text-blue-700' ?>">
                                    <?= !empty($cb['is_team']) ? 'Tim' : 'Individu' ?>
                                </span>
                            </td>
                            <td class="p-2 text-center font-mono font-bold text-slate-700">
                                <?= (int)$cb['participants_count'] ?> / <?= (int)$cb['contingents_count'] ?>
                            </td>
                            <td class="p-2 text-center">
                                <span class="inline-block px-2 py-0.5 rounded border text-[9px] font-black uppercase <?= $badgeCls ?>">
                                    <?= htmlspecialchars($cb['status_label']) ?>
                                </span>
                            </td>
                            <td class="p-2 text-slate-600"><?= htmlspecialchars($cb['reason']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
    function filterClassStatus(mode, btn) {
        document.querySelectorAll('.mvp-cls-tab').forEach(function (b) {
            b.classList.remove('ring-2', 'ring-blue-500');
        });
        if (btn) btn.classList.add('ring-2', 'ring-blue-500');
        document.querySelectorAll('.mvp-cls-row').forEach(function (row) {
            var st = (row.getAttribute('data-st') || '').split(' ');
            var show = (mode === 'all') || st.indexOf(mode) !== -1;
            row.classList.toggle('hidden', !show);
        });
    }
    </script>

    <?php
    $xlsQuery = http_build_query([
        'submitted'        => 1,
        'category'         => $selectedCategory ?? '',
        'group'            => $selectedGroup ?? '',
        'gender'           => $selectedGender ?? '',
        'include_individu' => $includeIndividu ? 1 : 0,
        'include_team'     => $includeTeam ? 1 : 0,
    ]);
    ?>
    <div class="flex flex-wrap justify-end items-center gap-2 mt-4 no-print">
        <a href="<?= getenv('APP_URL') ?>/roll/admin/medal_tally/export_best_skater_xls?<?= htmlspecialchars($xlsQuery) ?>"
           class="bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2 rounded text-xs font-bold uppercase shadow flex items-center gap-2 no-print transition">
            📊 Export Excel (.xls)
        </a>
        <button onclick="window.print()" class="bg-slate-900 hover:bg-slate-800 text-white px-6 py-2 rounded text-xs font-bold uppercase shadow flex items-center gap-2 no-print cursor-pointer">
            🖨️ Cetak Laporan
        </button>
    </div>
</div>

<?php
$rawHeader = !empty($eventInfo['header_logos']) ? json_decode($eventInfo['header_logos'], true) : [];
$headerLogos = ['left' => [], 'center' => [], 'right' => []];
if (isset($rawHeader[0]) && !is_array($rawHeader[0])) {
    $headerLogos['left'] = $rawHeader;
} else {
    $headerLogos = array_merge($headerLogos, $rawHeader);
}
$sponsors = !empty($eventInfo['sponsor_logos']) ? json_decode($eventInfo['sponsor_logos'], true) : [];
?>
<div class="header-fixed">
    <div style="text-align: left; vertical-align: bottom;">
        <?php if(!empty($headerLogos['left'])): ?>
            <?php foreach($headerLogos['left'] as $logo): ?>
                <img src="<?= getenv('APP_URL') ?>/<?= ltrim(str_replace('public/', '', $logo), '/') ?>" style="height: 60px; max-width: 100px; object-fit: contain; margin-right: 5px; display: inline-block;">
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <div class="header-center">
        <?php if(!empty($headerLogos['center'])): ?>
            <div style="margin-bottom: 5px;">
            <?php foreach($headerLogos['center'] as $logo): ?>
                <img src="<?= getenv('APP_URL') ?>/<?= ltrim(str_replace('public/', '', $logo), '/') ?>" style="height: 60px; max-width: 100px; object-fit: contain; margin: 0 5px; display: inline-block;">
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <div class="header-line-1"><?= htmlspecialchars($eventInfo['event_name'] ?? '') ?></div>
        <div class="header-line-2"></div>
        <div class="header-line-3"><?= htmlspecialchars($eventInfo['start_date'] ?? '') ?></div>
        <div class="header-line-4"></div>
        <div class="header-line-5">KLASEMEN MVP</div>
    </div>
    <div style="text-align: right; vertical-align: bottom;">
        <?php if(!empty($headerLogos['right'])): ?>
            <?php foreach($headerLogos['right'] as $logo): ?>
                <img src="<?= getenv('APP_URL') ?>/<?= ltrim(str_replace('public/', '', $logo), '/') ?>" style="height: 60px; max-width: 100px; object-fit: contain; margin-left: 5px; display: inline-block;">
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<div class="footer-fixed">
    <?php if(!empty($sponsors)): ?>
        <p style="font-size: 8pt; color: #888; margin: 0 0 5px 0; text-transform: uppercase; font-weight: bold; letter-spacing: 2px; text-align: center;">Supported By</p>
        <div class="footer-sponsors">
            <?php foreach($sponsors as $sponsor): ?>
                <img src="<?= getenv('APP_URL') ?>/<?= ltrim(str_replace('public/', '', $sponsor), '/') ?>" alt="Sponsor">
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<div class="page-wrapper">
    <table class="layout-table">
        <thead><tr><td><div class="layout-header-space"></div></td></tr></thead>
        <tfoot><tr><td><div class="layout-footer-space"></div></td></tr></tfoot>
        <tbody>
            <tr>
                <td>
                    <?php if(empty($groupedMVP)): ?>
                        <div style="text-align:center; padding: 50px; font-weight: bold; color:#888; border: 2px dashed #ccc; margin-top: 15px;">
                            Belum ada data pesepatu roda terbaik untuk event ini.
                        </div>
                    <?php else: ?>
                        <?php foreach($groupedMVP as $group_name => $skaters): ?>
                            <div class="block-tabel">
                                
                                <div class="event-header">
                                    <div class="eh-left-group">
                                        <div class="eh-number"><?= htmlspecialchars($group_name) ?></div>
                                    </div>
                                    <div class="eh-center"><div class="eh-title">PESEPATU RODA TERBAIK</div></div>
                                    <div class="eh-right">
                                        <div class="eh-number">MVP</div>
                                    </div>
                                </div>

                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th class="col-rank">RANK</th>
                                            <th class="col-nama">NAMA SKATER</th>
                                            <th class="col-tim">KLUB / TIM</th>
                                            <th class="col-med bg-gold" style="width:10%">EMAS</th>
                                            <th class="col-med bg-silver" style="width:10%">PERAK</th>
                                            <th class="col-med bg-bronze" style="width:10%">PERUNGGU</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $rank=1; 
                                        foreach($skaters as $row): 
                                        ?>
                                        <tr>
                                            <td class="col-rank"><?= $rank++ ?></td>
                                            <td class="col-nama">
                                                <?= htmlspecialchars($row['skater_name']) ?>
                                                <?php if(!empty($row['birth_date'])): ?>
                                                    <span style="font-size: 8px; color: #9ca3af; font-weight: normal; margin-left: 4px;">
                                                        (<?= date('d M Y', strtotime($row['birth_date'])) ?>)
                                                    </span>
                                                <?php endif; ?>
                                                <?php if(!empty($row['medals'])): ?>
                                                    <div style="font-size: 7.5pt; color: #475569; font-weight: 600; text-transform: none; margin-top: 2px; line-height: 1.25;">
                                                        <?php
                                                        $medalChips = array_map(static function (array $m): string {
                                                            $icon = $m['rank'] === 1 ? '🥇' : ($m['rank'] === 2 ? '🥈' : '🥉');
                                                            return $icon . ' ' . htmlspecialchars((string)$m['distance_name']);
                                                        }, $row['medals']);
                                                        echo implode(' &bull; ', $medalChips);
                                                        ?>
                                                    </div>
                                                <?php endif; ?>
                                                <?php if(!empty($row['blocked'])): ?>
                                                    <div class="no-print" style="font-size: 7pt; color: #b91c1c; font-weight: 600; text-transform: none; margin-top: 2px; line-height: 1.2;">
                                                        <?php
                                                        $blockedChips = array_map(static function (array $b): string {
                                                            return '✕ ' . htmlspecialchars((string)$b['distance_name']) . ' (' . htmlspecialchars((string)$b['reason']) . ')';
                                                        }, $row['blocked']);
                                                        echo implode(' &bull; ', $blockedChips);
                                                        ?>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="col-tim"><?= htmlspecialchars($row['club_name']) ?></td>
                                            <td class="col-med bg-gold"><?= $row['gold'] ?></td>
                                            <td class="col-med bg-silver"><?= $row['silver'] ?></td>
                                            <td class="col-med bg-bronze"><?= $row['bronze'] ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </td>
            </tr>
        </tbody>
    </table>
</div>
