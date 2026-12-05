<style>
    @import url('https://fonts.googleapis.com/css2?family=Roboto+Condensed:wght@400;700;900&family=Courier+Prime:wght@400;700&display=swap');
    
    * { box-sizing: border-box; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
    
    .ku-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); gap: 8px; max-height: 150px; overflow-y: auto; padding: 5px; border: 1px solid #e2e8f0; border-radius: 6px; background-color: #f8fafc; }
    .ku-item label { display: flex; align-items: center; gap: 6px; font-size: 11px; font-weight: bold; cursor: pointer; padding: 4px; border-radius: 4px; transition: background 0.2s; }
    .ku-item label:hover { background-color: #e0f2fe; }
    .ku-item input[type="checkbox"] { accent-color: #2563eb; width: 14px; height: 14px; }

    .page-wrapper { background: white; width: 210mm; margin: 20px auto; padding: 0 10mm; min-height: 297mm; position: relative; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
    
    /* KOP SURAT */
    .header-fixed { position: fixed; top: 0; left: 0; right: 0; height: 35mm; background: white; border-bottom: 3px double #000; display: grid; grid-template-columns: 110px 1fr 110px; align-items: flex-end; padding: 5px 10mm 3px 10mm; z-index: 999; display: none; }
    .header-center { display: flex; flex-direction: column; align-items: center; justify-content: flex-end; text-align: center; line-height: 1.2; color: #000; }
    .header-line-1 { font-size: 14pt; font-weight: 900; text-transform: uppercase; margin-bottom: 2px; }
    .header-line-2 { font-size: 9pt; font-weight: bold; text-transform: uppercase; }
    .header-line-3 { font-size: 9pt; font-weight: bold; text-transform: uppercase; }
    .header-line-4 { height: 3px; } 
    .header-line-5 { font-size: 18pt; font-weight: 900; text-transform: uppercase; letter-spacing: 2px; color: #000; margin-top: 2px; margin-bottom: 0px; line-height: 1; }
    .logo-img { max-height: 100px; max-width: 100%; object-fit: contain; margin-bottom: 2px; }

    /* FOOTER SPONSOR */
    .footer-fixed { position: fixed; bottom: 0; left: 0; right: 0; height: 20mm; background: white; border-top: 2px double #000; display: flex; flex-direction: column; justify-content: center; align-items: center; padding: 5px 10mm 15px 10mm; z-index: 999; display: none; }
    .footer-sponsors { display: flex; gap: 10px; align-items: center; justify-content: center; flex: 1; flex-wrap: wrap; }
    .footer-sponsors img { width: 90px; height: 34px; max-width: 90px; max-height: 34px; object-fit: contain; object-position: center; margin: 2px 6px; vertical-align: middle; }

    /* SPACER TABEL CETAK */
    .layout-table { width: 100%; border-collapse: collapse; border: none; }
    .layout-header-space { height: 42mm; } 
    .layout-footer-space { height: 25mm; }

    /* EVENT HEADER PADAT */
    .event-header { position: relative; display: flex; justify-content: space-between; align-items: flex-end; border-top: none; border-bottom: 2px solid #000; padding: 2px 0; margin-top: 10px; margin-bottom: 2px; background: #fff; font-family: 'Arial', sans-serif; min-height: 30px; }
    .eh-left-group { display: flex; flex-direction: column; justify-content: center; width: 180px; line-height: 1.1; z-index: 2; position: relative; background: white; text-align: left; }
    .eh-number { font-size: 12pt; font-weight: 900; margin-bottom: 2px; }
    .eh-date { font-size: 8pt; font-weight: bold; font-style: normal; }
    .eh-center { position: absolute; left: 50%; bottom: 3px; transform: translateX(-50%); text-align: center; width: 60%; z-index: 1; }
    .eh-title  { font-size: 11pt; font-weight: 800; text-transform: uppercase; }
    .eh-right  { width: 180px; text-align: right; z-index: 2; position: relative; background: white; display: flex; flex-direction: column; justify-content: flex-end; }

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
    .bg-total { background-color: #e0f2fe !important; color: #075985; border-left: 1px solid #ccc; }

    .block-tabel { page-break-inside: avoid; }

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
        tfoot { display: table-footer-group; }
    }
</style>

<div class="max-w-[210mm] mx-auto mb-6 space-y-4 no-print">
    <div class="bg-white p-4 rounded-xl shadow border border-slate-200 flex flex-col md:flex-row justify-between items-center gap-4">
        <div>
            <h1 class="font-bold text-lg text-slate-800">REKAPITULASI MEDALI</h1>
            <p class="text-xs text-slate-500">Pilih mode tampilan:</p>
        </div>
        <div class="flex flex-wrap gap-2 bg-slate-100 p-1 rounded-lg">
            <?php $currGrp = $groupBy ?? 'club'; ?>
            <a href="<?= getenv('APP_URL') ?>/roll/admin/medal_tally?group_by=club" class="<?= $currGrp == 'club' ? 'bg-white shadow text-blue-700 font-black' : 'text-slate-500 hover:text-slate-700' ?> px-3 py-1.5 rounded text-xs uppercase transition">
                🏆 Per Klub
            </a>
            <a href="<?= getenv('APP_URL') ?>/roll/admin/medal_tally?group_by=school" class="<?= $currGrp == 'school' ? 'bg-white shadow text-blue-700 font-black' : 'text-slate-500 hover:text-slate-700' ?> px-3 py-1.5 rounded text-xs uppercase transition">
                🏫 Per Sekolah
            </a>
            <a href="<?= getenv('APP_URL') ?>/roll/admin/medal_tally?group_by=province" class="<?= $currGrp == 'province' ? 'bg-white shadow text-blue-700 font-black' : 'text-slate-500 hover:text-slate-700' ?> px-3 py-1.5 rounded text-xs uppercase transition">
                🏛️ Per Provinsi
            </a>
            <a href="<?= getenv('APP_URL') ?>/roll/admin/medal_tally?group_by=city" class="<?= $currGrp == 'city' ? 'bg-white shadow text-blue-700 font-black' : 'text-slate-500 hover:text-slate-700' ?> px-3 py-1.5 rounded text-xs uppercase transition">
                📍 Per Kota/Kab
            </a>
            <span class="border-l border-slate-300 my-1 mx-1"></span>
            <a href="<?= getenv('APP_URL') ?>/roll/admin/medal_tally/best_skater" class="text-gray-500 hover:text-gray-700 px-3 py-1.5 rounded text-xs font-bold uppercase transition">
                🛼 Best Skater
            </a>
        </div>
    </div>

    <?php
    $thbRules = $thbRules ?? ['min_rule_enabled' => 1, 'min_gold' => 3, 'min_silver' => 4, 'min_bronze' => 5, 'exclude_mix_club' => 1, 'count_mode' => 'participant'];
    $savedThbRules = $savedThbRules ?? $thbRules;
    $previewMode = $previewMode ?? '';
    $minRuleOn = !empty($thbRules['min_rule_enabled']);
    $mixRuleOn = !empty($thbRules['exclude_mix_club']);
    $countMode = ($thbRules['count_mode'] ?? 'participant') === 'contingent' ? 'contingent' : 'participant';
    $unitLabelText = $countMode === 'contingent' ? 'kontingen' : 'peserta';
    $classReview = $classReview ?? [];
    $diffClassCount = count(array_filter($classReview, fn($cr) => !empty($cr['differs_by_mode'])));
    ?>
    <?php if ($previewMode !== ''): ?>
    <div class="bg-amber-50 border-2 border-amber-300 text-amber-900 rounded-xl px-4 py-3 flex flex-wrap items-center justify-between gap-3 no-print">
        <div class="text-xs">
            <span class="font-black uppercase">👁️ Mode Preview Aktif:</span>
            Menampilkan simulasi
            <strong><?= $previewMode === 'contingent' ? 'Per Kontingen Unik' : ($previewMode === 'off' ? 'Tanpa Batas Minimal (OFF)' : 'Per Peserta') ?></strong>
            (belum disimpan ke hasil publik).
        </div>
        <div class="flex items-center gap-2">
            <form method="POST" action="<?= getenv('APP_URL') ?>/roll/admin/medal_tally/save_rules" class="inline">
                <input type="hidden" name="group_by" value="<?= htmlspecialchars($currGrp) ?>">
                <input type="hidden" name="quick_mode" value="<?= htmlspecialchars($previewMode) ?>">
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-[11px] font-black uppercase cursor-pointer">
                    ✅ Terapkan Permanen
                </button>
            </form>
            <a href="<?= getenv('APP_URL') ?>/roll/admin/medal_tally?group_by=<?= urlencode($currGrp) ?>" class="px-3 py-1.5 rounded-lg bg-white border border-amber-300 text-amber-800 text-[11px] font-bold uppercase">
                ↺ Kembali ke Tersimpan
            </a>
        </div>
    </div>
    <?php endif; ?>

    <div class="flex flex-wrap justify-between items-center gap-2 mt-4 no-print">
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="document.getElementById('thbRulesPanel').classList.toggle('hidden')"
                    class="bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 px-4 py-2 rounded text-xs font-bold uppercase shadow-sm flex items-center gap-2 cursor-pointer">
                ⚙️ Setting Aturan THB
                <span class="px-2 py-0.5 rounded-full text-[10px] font-black <?= ($minRuleOn || $mixRuleOn) ? 'bg-blue-100 text-blue-700' : 'bg-slate-200 text-slate-600' ?>">
                    <?= $minRuleOn ? ("Min " . (int)$thbRules['min_gold'] . "/" . (int)$thbRules['min_silver'] . "/" . (int)$thbRules['min_bronze'] . " • " . ($countMode === 'contingent' ? 'Per Kontingen' : 'Per Peserta')) : 'Min OFF' ?>
                    &bull;
                    <?= $mixRuleOn ? 'Mix Eksklusif' : 'Mix Dihitung' ?>
                </span>
            </button>
            <button type="button" onclick="document.getElementById('thbReviewPanel').classList.toggle('hidden')"
                    class="bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 text-indigo-800 px-4 py-2 rounded text-xs font-bold uppercase shadow-sm flex items-center gap-2 cursor-pointer">
                🔍 Review Per Mode
                <?php if ($diffClassCount > 0): ?>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-indigo-600 text-white"><?= $diffClassCount ?> beda</span>
                <?php endif; ?>
            </button>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="<?= getenv('APP_URL') ?>/roll/admin/medal_tally/export_medal_tally_xls?group_by=<?= urlencode($currGrp) ?>&preview_mode=<?= urlencode($previewMode) ?>"
               class="bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2 rounded text-xs font-bold uppercase shadow flex items-center gap-2 no-print transition">
                📊 Export Excel (.xls)
            </a>
            <button onclick="window.print()" class="bg-slate-900 hover:bg-slate-800 text-white px-6 py-2 rounded text-xs font-bold uppercase shadow flex items-center gap-2 no-print cursor-pointer">
                🖨️ Cetak Laporan
            </button>
        </div>
    </div>

    <!-- PANEL PENGATURAN ATURAN THB PER EVENT -->
    <form id="thbRulesPanel" method="POST" action="<?= getenv('APP_URL') ?>/roll/admin/medal_tally/save_rules"
          class="hidden bg-white border-2 border-blue-200 rounded-xl p-5 shadow-md space-y-4 no-print">
        <input type="hidden" name="group_by" value="<?= htmlspecialchars($currGrp) ?>">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 pb-3">
            <div>
                <h3 class="text-xs font-black text-slate-900 uppercase tracking-wider">⚙️ Pengaturan Aturan Hitung Medali (THB)</h3>
                <p class="text-[11px] text-slate-500 mt-0.5">Atur batas minimal, basis hitungan (Per Peserta / Per Kontingen), serta aturan Relay Mix Club (berlaku juga di Export &amp; Live Public).</p>
            </div>
            <button type="button" id="btnResetThbDefault"
                    class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 text-[10px] font-black uppercase cursor-pointer self-start sm:self-auto">
                ↺ Reset Default THB (3/4/5)
            </button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- Aturan 1: Batas Minimal Peserta / Kontingen -->
            <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/70 space-y-3">
                <label class="flex items-center justify-between gap-3 cursor-pointer">
                    <div>
                        <div class="text-xs font-black text-slate-800 uppercase">1. Batas Minimal per Nomor</div>
                        <div class="text-[11px] text-slate-500">Jika dimatikan (OFF), seluruh medali Emas, Perak &amp; Perunggu tetap dihitung berapapun jumlahnya.</div>
                    </div>
                    <input type="checkbox" id="thbMinRuleCb" name="thb_min_rule_enabled" value="1" <?= $minRuleOn ? 'checked' : '' ?>
                           class="w-5 h-5 accent-blue-600 cursor-pointer flex-shrink-0">
                </label>

                <div id="thbThresholdInputs" class="space-y-3 pt-2 border-t border-slate-200 <?= $minRuleOn ? '' : 'opacity-50 pointer-events-none' ?>">
                    <div>
                        <label for="thbCountMode" class="block text-[10px] font-black text-slate-700 uppercase mb-1">Basis Hitungan Batas Minimal:</label>
                        <select id="thbCountMode" name="thb_count_mode"
                                class="w-full bg-white border border-slate-300 rounded-lg px-2.5 py-1.5 text-xs font-bold text-slate-800">
                            <option value="participant" <?= ($savedThbRules['count_mode'] ?? 'participant') === 'participant' ? 'selected' : '' ?>>Per Peserta (Jumlah Atlet / Unit Tim)</option>
                            <option value="contingent" <?= ($savedThbRules['count_mode'] ?? 'participant') === 'contingent' ? 'selected' : '' ?>>Per Kontingen (Jumlah Klub / Sekolah / Daerah Unik)</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label class="block text-[10px] font-black text-amber-700 uppercase mb-1">Min 🥇 Emas</label>
                            <input type="number" id="thbMinGold" name="thb_min_gold" min="1" value="<?= (int)$thbRules['min_gold'] ?>"
                                   class="w-full bg-white border border-slate-300 rounded-lg px-2.5 py-1.5 text-xs font-black text-center text-slate-800">
                        </div>
                        <div>
                            <label class="block text-[10px] font-black text-slate-600 uppercase mb-1">Min 🥈 Perak</label>
                            <input type="number" id="thbMinSilver" name="thb_min_silver" min="1" value="<?= (int)$thbRules['min_silver'] ?>"
                                   class="w-full bg-white border border-slate-300 rounded-lg px-2.5 py-1.5 text-xs font-black text-center text-slate-800">
                        </div>
                        <div>
                            <label class="block text-[10px] font-black text-orange-700 uppercase mb-1">Min 🥉 Perunggu</label>
                            <input type="number" id="thbMinBronze" name="thb_min_bronze" min="1" value="<?= (int)$thbRules['min_bronze'] ?>"
                                   class="w-full bg-white border border-slate-300 rounded-lg px-2.5 py-1.5 text-xs font-black text-center text-slate-800">
                        </div>
                    </div>
                </div>
                <p class="text-[10px] text-slate-500">
                    Standar THB: Min Emas <strong>3</strong> (1–2 tidak dihitung), Min Perak <strong>4</strong>, Min Perunggu <strong>5</strong>.
                </p>
            </div>

            <!-- Aturan 2: Pengecualian Relay Mix Club -->
            <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/70 flex flex-col justify-between gap-3">
                <label class="flex items-center justify-between gap-3 cursor-pointer">
                    <div>
                        <div class="text-xs font-black text-slate-800 uppercase">2. Kecualikan Relay Mix Club</div>
                        <div class="text-[11px] text-slate-500 mt-1">
                            Jika aktif (ON), tim beregu dengan anggota gabungan &gt; 1 klub tidak dimasukkan ke poin Juara Umum Klub. Jika dimatikan (OFF), medali tetap dihitung ke klub pemenang.
                        </div>
                    </div>
                    <input type="checkbox" id="thbExcludeMixCb" name="thb_exclude_mix_club" value="1" <?= $mixRuleOn ? 'checked' : '' ?>
                           class="w-5 h-5 accent-blue-600 cursor-pointer flex-shrink-0">
                </label>

                <div class="flex justify-end gap-2 pt-2 border-t border-slate-200">
                    <button type="button" onclick="document.getElementById('thbRulesPanel').classList.add('hidden')"
                            class="px-4 py-2 rounded-lg bg-white border border-slate-300 text-slate-600 text-xs font-bold uppercase cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-5 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-black uppercase shadow-sm cursor-pointer">
                        💾 Simpan &amp; Hitung Ulang
                    </button>
                </div>
            </div>
        </div>
    </form>

    <script>
    (function () {
        const minCb = document.getElementById('thbMinRuleCb');
        const box = document.getElementById('thbThresholdInputs');
        const btnReset = document.getElementById('btnResetThbDefault');
        const modeSel = document.getElementById('thbCountMode');
        if (minCb && box) {
            minCb.addEventListener('change', function () {
                box.classList.toggle('opacity-50', !minCb.checked);
                box.classList.toggle('pointer-events-none', !minCb.checked);
            });
        }
        if (btnReset) {
            btnReset.addEventListener('click', function () {
                if (minCb) minCb.checked = true;
                if (box) { box.classList.remove('opacity-50', 'pointer-events-none'); }
                if (modeSel) modeSel.value = 'participant';
                document.getElementById('thbMinGold').value = 3;
                document.getElementById('thbMinSilver').value = 4;
                document.getElementById('thbMinBronze').value = 5;
                document.getElementById('thbExcludeMixCb').checked = true;
            });
        }
    })();
    </script>

    <?php
    $champSpeed = $champions['Speed'] ?? [];
    $champStd   = $champions['Standart'] ?? [];
    ?>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 no-print">
        <div class="bg-gradient-to-br from-fuchsia-50 to-white border border-fuchsia-200 rounded-xl p-4 shadow-sm">
            <div class="text-[10px] font-black text-fuchsia-700 uppercase tracking-widest mb-1">🏆 Juara Umum Kategori SPEED</div>
            <?php if (empty($champSpeed)): ?>
                <div class="text-xs text-slate-400 italic">Belum ada perolehan medali Speed.</div>
            <?php else: ?>
                <?php foreach ($champSpeed as $cs): ?>
                    <div class="flex items-center justify-between gap-2 mt-1">
                        <div class="font-black text-slate-800 text-sm uppercase"><?= htmlspecialchars($cs['club_name']) ?></div>
                        <div class="text-[11px] font-bold text-fuchsia-700 whitespace-nowrap">
                            🥇 <?= $cs['gold'] ?> &bull; 🥈 <?= $cs['silver'] ?> &bull; 🥉 <?= $cs['bronze'] ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="bg-gradient-to-br from-amber-50 to-white border border-amber-200 rounded-xl p-4 shadow-sm">
            <div class="text-[10px] font-black text-amber-700 uppercase tracking-widest mb-1">🏆 Juara Umum Kategori STANDARD</div>
            <?php if (empty($champStd)): ?>
                <div class="text-xs text-slate-400 italic">Belum ada perolehan medali Standard.</div>
            <?php else: ?>
                <?php foreach ($champStd as $cst): ?>
                    <div class="flex items-center justify-between gap-2 mt-1">
                        <div class="font-black text-slate-800 text-sm uppercase"><?= htmlspecialchars($cst['club_name']) ?></div>
                        <div class="text-[11px] font-bold text-amber-700 whitespace-nowrap">
                            🥇 <?= $cst['gold'] ?> &bull; 🥈 <?= $cst['silver'] ?> &bull; 🥉 <?= $cst['bronze'] ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($classAudit) || !empty($mixExclusions)): ?>
    <details class="bg-white border border-slate-200 rounded-xl p-4 shadow-sm no-print">
        <summary class="cursor-pointer text-xs font-black text-slate-700 uppercase tracking-wider">
            ℹ️ Audit Aturan THB [Mode <?= $countMode === 'contingent' ? 'Per Kontingen' : 'Per Peserta' ?>] (<?= count($classAudit ?? []) ?> nomor &lt; <?= (int)$thbRules['min_bronze'] ?> <?= $unitLabelText ?>, <?= count($mixExclusions ?? []) ?> medali Relay Mix Club dikecualikan)
        </summary>
        <div class="mt-3 space-y-3 text-xs">
            <?php if (!empty($classAudit)): ?>
            <div>
                <div class="font-bold text-slate-600 uppercase text-[10px] mb-1">Penyesuaian Jumlah <?= ucfirst($unitLabelText) ?> (&lt; <?= (int)$thbRules['min_bronze'] ?>):</div>
                <ul class="list-disc pl-5 space-y-0.5 text-slate-600">
                    <?php foreach ($classAudit as $ca): ?>
                        <li>
                            <span class="font-bold text-slate-800"><?= htmlspecialchars($ca['label']) ?></span>
                            (<?= (int)($ca['participants_count'] ?? $ca['participants']) ?> peserta &bull; <?= (int)($ca['contingents_count'] ?? 0) ?> kontingen)
                            — <?= htmlspecialchars($ca['note']) ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>
            <?php if (!empty($mixExclusions)): ?>
            <div>
                <div class="font-bold text-slate-600 uppercase text-[10px] mb-1">Relay Mix Club (Dikecualikan dari Poin Juara Umum):</div>
                <ul class="list-disc pl-5 space-y-0.5 text-slate-600">
                    <?php foreach ($mixExclusions as $mx): ?>
                        <li><span class="font-bold text-slate-800"><?= htmlspecialchars($mx['label']) ?></span> — Tim <span class="font-bold"><?= htmlspecialchars($mx['team_name']) ?></span> (Rank #<?= (int)$mx['rank'] ?>, <?= (int)$mx['club_count'] ?> klub)</li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>
        </div>
    </details>
    <?php endif; ?>

    <!-- PANEL REVIEW PERBANDINGAN MODE THB -->
    <?php
    $modeCards = [
        'participant' => ['title' => 'Mode Per Peserta', 'desc' => 'Batas ' . (int)$thbRules['min_gold'] . '/' . (int)$thbRules['min_silver'] . '/' . (int)$thbRules['min_bronze'] . ' dihitung per atlet / unit tim'],
        'contingent'  => ['title' => 'Mode Per Kontingen', 'desc' => 'Batas ' . (int)$thbRules['min_gold'] . '/' . (int)$thbRules['min_silver'] . '/' . (int)$thbRules['min_bronze'] . ' dihitung per kontingen unik (' . strtolower($labelTitle ?? 'klub') . ')'],
        'off'         => ['title' => 'Tanpa Batas Min (OFF)', 'desc' => 'Semua Emas, Perak & Perunggu dihitung tanpa batas minimal'],
    ];
    $savedKey = empty($savedThbRules['min_rule_enabled'])
        ? 'off'
        : (($savedThbRules['count_mode'] ?? 'participant') === 'contingent' ? 'contingent' : 'participant');
    $reviewModes = $modeReview['modes'] ?? [];
    $entityDiffs = $modeReview['entity_diffs'] ?? ['Speed' => [], 'Standart' => []];
    ?>
    <div id="thbReviewPanel" class="<?= $previewMode !== '' ? '' : 'hidden' ?> bg-white border-2 border-indigo-200 rounded-xl p-5 shadow-md space-y-4 no-print">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 pb-3">
            <div>
                <h3 class="text-xs font-black text-indigo-950 uppercase tracking-wider">🔍 Review &amp; Simulasi Perbandingan Mode THB</h3>
                <p class="text-[11px] text-slate-500 mt-0.5">Bandingkan hasil Juara Umum, perolehan medali per klub/kontingen, dan status kelayakan tiap nomor lomba sebelum menerapkan mode.</p>
            </div>
            <button type="button" onclick="document.getElementById('thbReviewPanel').classList.add('hidden')"
                    class="px-3 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 text-[10px] font-black uppercase cursor-pointer self-start">
                ✕ Tutup
            </button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <?php foreach ($modeCards as $mKey => $mMeta):
                $mData = $reviewModes[$mKey] ?? ['champions' => [], 'class_audit' => []];
                $mSpeed = $mData['champions']['Speed'][0] ?? null;
                $mStd = $mData['champions']['Standart'][0] ?? null;
                $isSavedMode = ($savedKey === $mKey);
                $isPreviewing = ($previewMode === $mKey);
            ?>
            <div class="p-3.5 rounded-xl border <?= $isSavedMode ? 'border-blue-400 bg-blue-50/40' : ($isPreviewing ? 'border-amber-400 bg-amber-50/40' : 'border-slate-200 bg-slate-50/60') ?> flex flex-col justify-between gap-3">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <div class="text-xs font-black text-slate-900"><?= htmlspecialchars($mMeta['title']) ?></div>
                        <?php if ($isSavedMode): ?>
                            <span class="px-2 py-0.5 rounded-full bg-blue-600 text-white text-[9px] font-black uppercase">Aktif</span>
                        <?php elseif ($isPreviewing): ?>
                            <span class="px-2 py-0.5 rounded-full bg-amber-500 text-white text-[9px] font-black uppercase">Preview</span>
                        <?php endif; ?>
                    </div>
                    <p class="text-[10px] text-slate-500 mt-0.5"><?= htmlspecialchars($mMeta['desc']) ?></p>

                    <div class="mt-2.5 space-y-1.5 text-[11px]">
                        <div class="bg-white rounded-lg px-2.5 py-1.5 border border-slate-200/80">
                            <span class="text-[9px] font-black text-fuchsia-700 uppercase">JU Speed:</span>
                            <?php if ($mSpeed): ?>
                                <div class="font-black text-slate-800 truncate"><?= htmlspecialchars($mSpeed['club_name']) ?></div>
                                <div class="text-[10px] text-slate-500">🥇<?= (int)$mSpeed['gold'] ?> 🥈<?= (int)$mSpeed['silver'] ?> 🥉<?= (int)$mSpeed['bronze'] ?></div>
                            <?php else: ?>
                                <div class="text-slate-400 italic">-</div>
                            <?php endif; ?>
                        </div>
                        <div class="bg-white rounded-lg px-2.5 py-1.5 border border-slate-200/80">
                            <span class="text-[9px] font-black text-amber-700 uppercase">JU Standart:</span>
                            <?php if ($mStd): ?>
                                <div class="font-black text-slate-800 truncate"><?= htmlspecialchars($mStd['club_name']) ?></div>
                                <div class="text-[10px] text-slate-500">🥇<?= (int)$mStd['gold'] ?> 🥈<?= (int)$mStd['silver'] ?> 🥉<?= (int)$mStd['bronze'] ?></div>
                            <?php else: ?>
                                <div class="text-slate-400 italic">-</div>
                            <?php endif; ?>
                        </div>
                        <div class="text-[10px] text-slate-600 font-bold">
                            Penyesuaian: <?= count($mData['class_audit'] ?? []) ?> nomor terdampak
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-1.5 pt-2 border-t border-slate-200/80">
                    <a href="<?= getenv('APP_URL') ?>/roll/admin/medal_tally?group_by=<?= urlencode($currGrp) ?>&preview_mode=<?= urlencode($mKey) ?>"
                       class="flex-1 text-center px-2.5 py-1.5 rounded-lg bg-white hover:bg-slate-100 border border-slate-300 text-slate-700 text-[10px] font-black uppercase">
                        👁️ Preview
                    </a>
                    <?php if (!$isSavedMode): ?>
                    <form method="POST" action="<?= getenv('APP_URL') ?>/roll/admin/medal_tally/save_rules" class="flex-1">
                        <input type="hidden" name="group_by" value="<?= htmlspecialchars($currGrp) ?>">
                        <input type="hidden" name="quick_mode" value="<?= htmlspecialchars($mKey) ?>">
                        <button type="submit" class="w-full px-2.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[10px] font-black uppercase cursor-pointer">
                            ✅ Terapkan
                        </button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2">
            <div class="flex flex-wrap gap-2">
                <button type="button" data-review-tab="classes" class="thb-rev-tab px-3 py-1.5 rounded-lg text-[11px] font-black uppercase bg-indigo-600 text-white cursor-pointer">
                    📋 Review Per Nomor (<?= count($classReview) ?>)
                </button>
                <button type="button" data-review-tab="standings" class="thb-rev-tab px-3 py-1.5 rounded-lg text-[11px] font-black uppercase bg-slate-100 text-slate-700 cursor-pointer">
                    🏅 Selisih Medali Per Kontingen
                </button>
                <a id="thbExportReviewCsvBtn"
                   href="<?= getenv('APP_URL') ?>/roll/admin/medal_tally/export_thb_review_csv?group_by=<?= urlencode($currGrp) ?>&preview_mode=<?= urlencode($previewMode) ?>"
                   data-base-href="<?= getenv('APP_URL') ?>/roll/admin/medal_tally/export_thb_review_csv?group_by=<?= urlencode($currGrp) ?>&preview_mode=<?= urlencode($previewMode) ?>"
                   class="px-3 py-1.5 rounded-lg text-[11px] font-black uppercase bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm inline-flex items-center gap-1">
                    📥 Export CSV Kontingen
                </a>
            </div>
            <label class="flex items-center gap-2 text-[11px] font-bold text-slate-700 cursor-pointer">
                <input type="checkbox" id="thbReviewOnlyDiff" class="accent-indigo-600 w-4 h-4">
                Tampilkan hanya yang berubah antar mode
            </label>
        </div>

        <!-- TAB 1: REVIEW PER NOMOR -->
        <div id="thbRevPaneClasses" class="overflow-x-auto max-h-96 border border-slate-200 rounded-lg">
            <table class="w-full text-left border-collapse text-[11px]">
                <thead class="bg-slate-100 sticky top-0 text-[10px] uppercase text-slate-700">
                    <tr>
                        <th class="p-2 border-b">Nomor Lomba</th>
                        <th class="p-2 border-b text-center">Peserta</th>
                        <th class="p-2 border-b text-center">Kontingen</th>
                        <th class="p-2 border-b">Hasil Mode Peserta</th>
                        <th class="p-2 border-b">Hasil Mode Kontingen &amp; Daftar Kontingen</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($classReview)): ?>
                        <tr><td colspan="5" class="p-4 text-center text-slate-400 italic">Belum ada nomor lomba Speed / Standart.</td></tr>
                    <?php else: ?>
                        <?php foreach ($classReview as $cr):
                            $cbList = $cr['contingent_breakdown'] ?? [];
                        ?>
                        <tr class="thb-rev-row <?= !empty($cr['differs_by_mode']) ? 'bg-amber-50/70' : '' ?>" data-diff="<?= !empty($cr['differs_by_mode']) ? '1' : '0' ?>">
                            <td class="p-2 font-bold text-slate-800 align-top">
                                <?= htmlspecialchars($cr['label']) ?>
                                <?php if (!empty($cr['differs_by_mode'])): ?>
                                    <span class="ml-1 px-1.5 py-0.5 rounded bg-amber-200 text-amber-900 text-[9px] font-black uppercase">Berbeda</span>
                                <?php endif; ?>
                            </td>
                            <td class="p-2 text-center font-black align-top"><?= (int)$cr['participants_count'] ?></td>
                            <td class="p-2 text-center font-black align-top"><?= (int)$cr['contingents_count'] ?></td>
                            <td class="p-2 text-slate-700 align-top"><?= htmlspecialchars($cr['note_participant']) ?></td>
                            <td class="p-2 text-slate-700 align-top space-y-1">
                                <div class="font-semibold"><?= htmlspecialchars($cr['note_contingent']) ?></div>
                                <?php if (!empty($cbList)): ?>
                                    <div class="flex flex-wrap gap-1 pt-0.5">
                                        <?php foreach ($cbList as $cb): ?>
                                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 text-[10px] font-bold text-slate-700">
                                                <?= htmlspecialchars($cb['name']) ?>
                                                <span class="text-indigo-700 font-black">(<?= (int)$cb['count'] ?>)</span>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-[10px] text-slate-400 italic">Belum ada kontingen</div>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- TAB 2: PERBANDINGAN KLASEMEN -->
        <div id="thbRevPaneStandings" class="hidden space-y-4 max-h-96 overflow-y-auto">
            <?php foreach (['Speed' => 'Kategori SPEED', 'Standart' => 'Kategori STANDARD'] as $catKey => $catLabel):
                $diffRows = $entityDiffs[$catKey] ?? [];
            ?>
            <div>
                <div class="text-[10px] font-black uppercase text-slate-600 mb-1"><?= $catLabel ?></div>
                <div class="overflow-x-auto border border-slate-200 rounded-lg">
                    <table class="w-full text-left border-collapse text-[11px]">
                        <thead class="bg-slate-100 text-[10px] uppercase text-slate-700">
                            <tr>
                                <th class="p-2 border-b"><?= htmlspecialchars($labelTitle ?? 'Kontingen') ?></th>
                                <th class="p-2 border-b text-center">Mode Peserta (E/P/B)</th>
                                <th class="p-2 border-b text-center">Mode Kontingen (E/P/B)</th>
                                <th class="p-2 border-b text-center">Tanpa Batas (E/P/B)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php if (empty($diffRows)): ?>
                                <tr><td colspan="4" class="p-3 text-center text-slate-400 italic">Belum ada data medali.</td></tr>
                            <?php else: ?>
                                <?php foreach ($diffRows as $dr): ?>
                                <tr class="thb-rev-row <?= !empty($dr['has_diff']) ? 'bg-amber-50/70' : '' ?>" data-diff="<?= !empty($dr['has_diff']) ? '1' : '0' ?>">
                                    <td class="p-2 font-bold text-slate-800"><?= htmlspecialchars($dr['entity_name']) ?></td>
                                    <td class="p-2 text-center font-mono"><?= $dr['participant']['gold'] ?> / <?= $dr['participant']['silver'] ?> / <?= $dr['participant']['bronze'] ?></td>
                                    <td class="p-2 text-center font-mono font-bold"><?= $dr['contingent']['gold'] ?> / <?= $dr['contingent']['silver'] ?> / <?= $dr['contingent']['bronze'] ?></td>
                                    <td class="p-2 text-center font-mono text-slate-500"><?= $dr['off']['gold'] ?> / <?= $dr['off']['silver'] ?> / <?= $dr['off']['bronze'] ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script>
    (function () {
        const tabs = document.querySelectorAll('.thb-rev-tab');
        const paneClasses = document.getElementById('thbRevPaneClasses');
        const paneStandings = document.getElementById('thbRevPaneStandings');
        const diffCb = document.getElementById('thbReviewOnlyDiff');

        tabs.forEach((btn) => {
            btn.addEventListener('click', function () {
                const target = btn.getAttribute('data-review-tab');
                tabs.forEach((b) => {
                    b.classList.remove('bg-indigo-600', 'text-white');
                    b.classList.add('bg-slate-100', 'text-slate-700');
                });
                btn.classList.remove('bg-slate-100', 'text-slate-700');
                btn.classList.add('bg-indigo-600', 'text-white');
                if (paneClasses && paneStandings) {
                    paneClasses.classList.toggle('hidden', target !== 'classes');
                    paneStandings.classList.toggle('hidden', target !== 'standings');
                }
            });
        });

        const exportCsvBtn = document.getElementById('thbExportReviewCsvBtn');
        if (diffCb) {
            diffCb.addEventListener('change', function () {
                document.querySelectorAll('#thbReviewPanel .thb-rev-row').forEach((row) => {
                    const isDiff = row.getAttribute('data-diff') === '1';
                    row.classList.toggle('hidden', diffCb.checked && !isDiff);
                });
                if (exportCsvBtn) {
                    const baseHref = exportCsvBtn.getAttribute('data-base-href') || '';
                    exportCsvBtn.href = diffCb.checked ? (baseHref + '&only_diff=1') : baseHref;
                }
            });
        }
    })();
    </script>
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
        <div class="header-line-5">KLASEMEN AKHIR</div>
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
                    <?php
                    $categoryTables = [
                        ['key' => 'Speed',    'title' => 'KLASEMEN JUARA UMUM — KATEGORI SPEED'],
                        ['key' => 'Standart', 'title' => 'KLASEMEN JUARA UMUM — KATEGORI STANDARD'],
                    ];
                    $speedRows = $standings['Speed'] ?? [];
                    $stdRows   = $standings['Standart'] ?? [];
                    $hasAnyMedal = !empty($speedRows) || !empty($stdRows);
                    ?>
                    <?php if(!$hasAnyMedal): ?>
                        <div style="text-align:center; padding: 50px; font-weight: bold; color:#888; border: 2px dashed #ccc; margin-top: 15px;">
                            Belum ada data perolehan medali untuk event ini.
                        </div>
                    <?php else: ?>
                        <?php foreach ($categoryTables as $ct):
                            $rows = $standings[$ct['key']] ?? [];
                        ?>
                        <div class="block-tabel" style="margin-bottom: 18px;">
                            <div class="event-header">
                                <div class="eh-left-group">
                                    <div class="eh-number"><?= htmlspecialchars($labelTitle ?? 'REKAP KLUB / TIM') ?></div>
                                    <div class="eh-date"><?= htmlspecialchars($eventInfo['event_date_start'] ?? ($eventInfo['start_date'] ?? '')) ?></div>
                                </div>
                                <div class="eh-center"><div class="eh-title"><?= htmlspecialchars($ct['title']) ?></div></div>
                                <div class="eh-right"></div>
                            </div>

                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th class="col-rank">RANK</th>
                                        <th class="col-nama" style="width: 65%;"><?= htmlspecialchars($labelTitle ?? 'NAMA KLUB / TIM') ?></th>
                                        <th class="col-med bg-gold">E</th>
                                        <th class="col-med bg-silver">P</th>
                                        <th class="col-med bg-bronze">P</th>
                                        <th class="col-med bg-total">TOT</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($rows)): ?>
                                        <tr><td colspan="6" style="text-align:center; padding:12px; color:#888; font-style:italic;">Belum ada perolehan medali untuk kategori ini.</td></tr>
                                    <?php else: ?>
                                        <?php
                                        $tot_e = 0; $tot_p = 0; $tot_b = 0; $tot_all = 0;
                                        foreach($rows as $row):
                                            $total = (int)$row['gold'] + (int)$row['silver'] + (int)$row['bronze'];
                                            $tot_e += (int)$row['gold'];
                                            $tot_p += (int)$row['silver'];
                                            $tot_b += (int)$row['bronze'];
                                            $tot_all += $total;
                                            $isChamp = ((int)($row['rank'] ?? 0) === 1 && $total > 0);
                                        ?>
                                        <tr style="<?= $isChamp ? 'background-color: #fef9c3;' : '' ?>">
                                            <td class="col-rank"><?= (int)($row['rank'] ?? 0) ?></td>
                                            <td class="col-nama">
                                                <?= htmlspecialchars($row['club_name']) ?>
                                                <?php if ($isChamp): ?>
                                                    <span style="font-size: 7pt; background: #1e293b; color: #fff; padding: 1px 4px; border-radius: 3px; margin-left: 4px;">JUARA UMUM</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="col-med bg-gold"><?= (int)$row['gold'] ?></td>
                                            <td class="col-med bg-silver"><?= (int)$row['silver'] ?></td>
                                            <td class="col-med bg-bronze"><?= (int)$row['bronze'] ?></td>
                                            <td class="col-med bg-total"><?= $total ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                        <tr style="background-color: #cbd5e1; border-top: 2px solid #334155;">
                                            <td colspan="2" style="text-align: right; padding-right: 15px; font-weight: 900; font-size: 9pt;">TOTAL KESELURUHAN:</td>
                                            <td class="col-med bg-gold"><?= $tot_e ?></td>
                                            <td class="col-med bg-silver"><?= $tot_p ?></td>
                                            <td class="col-med bg-bronze"><?= $tot_b ?></td>
                                            <td class="col-med bg-total"><?= $tot_all ?></td>
                                        </tr>
                                    <?php endif; ?>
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
