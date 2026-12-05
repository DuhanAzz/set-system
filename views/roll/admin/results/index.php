<style>
    @import url('https://fonts.googleapis.com/css2?family=Courier+Prime:wght@400;700&display=swap');
    .input-time { width: 100%; border: 1px solid #e2e8f0; background: #f8fafc; padding: 6px; font-family: 'Courier Prime', monospace; font-weight: bold; text-align: center; font-size: 12pt; color: #2563eb; outline: none; border-radius: 8px; transition: all 0.2s; }
    .input-time:focus { border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2); }
    .input-rank { width: 100%; border: 1px solid #e2e8f0; background: #fff; padding: 6px; font-weight: 900; text-align: center; font-size: 12pt; color: #1e293b; outline: none; border-radius: 8px; }
    .input-rank:focus { border-color: #94a3b8; box-shadow: 0 0 0 3px rgba(148, 163, 184, 0.2); }
    .input-point { width: 100%; border: 1px solid #fcd34d; background: #fffbeb; padding: 6px; font-weight: 900; text-align: center; font-size: 13pt; color: #b45309; outline: none; border-radius: 8px; box-shadow: inset 0 2px 4px rgba(0,0,0,0.02); }
    .input-point:focus { border-color: #f59e0b; box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.3); }
    .input-status { width: 100%; border: 1px solid transparent; background: transparent; font-size: 10pt; font-weight: bold; text-align: center; cursor: pointer; outline: none; border-radius: 8px; padding: 6px; }
    .input-status:hover { background: #f1f5f9; border-color: #cbd5e1; }
    .btn-elim { font-size: 14px; font-weight: 900; padding: 6px; border-radius: 8px; background: #fee2e2; color: #ef4444; border: 1px solid #fca5a5; cursor: pointer; transition: all 0.2s; display: inline-flex; align-items: center; justify-content: center; width: 100%; box-shadow: 0 2px 4px rgba(239,68,68,0.1); }
    .btn-elim:hover { background: #ef4444; color: white; border-color: #ef4444; transform: translateY(-1px); box-shadow: 0 4px 6px rgba(239,68,68,0.2); }
    .btn-elim:active { transform: translateY(0); box-shadow: none; }
    .sticky-header { z-index: 40; margin-bottom: 24px; }
    
    /* Animations */
    @keyframes rowFade { from { background-color: #fee2e2; } to { background-color: #fef2f2; } }
    .row-eliminated { animation: rowFade 0.5s ease forwards; }
</style>

<div class="-m-6 p-6 min-h-[calc(100vh-4rem)] bg-slate-50 text-slate-800 font-sans">
    <div class="max-w-6xl mx-auto space-y-6 relative">
        
        <!-- Flash Messages -->
        <?php if (isset($_SESSION['flash_message'])): ?>
            <div class="p-4 rounded-xl border <?= $_SESSION['flash_type'] === 'success' ? 'bg-emerald-900/50 border-emerald-500/30 text-emerald-300' : 'bg-red-900/50 border-red-500/30 text-red-300' ?> <?= $_SESSION['flash_type'] === 'warning' ? 'bg-orange-900/50 border-orange-500/30 text-orange-300' : '' ?> flex items-center justify-between shadow-lg backdrop-blur-sm z-50 relative mb-4">
                <span><?= $_SESSION['flash_message'] ?></span>
                <button onclick="this.parentElement.remove()" class="text-xl">&times;</button>
            </div>
            <?php unset($_SESSION['flash_message']); unset($_SESSION['flash_type']); ?>
        <?php endif; ?>

        <?php if ($eventId > 0): ?>

        <?php if ($filter_class_id == 0): ?>
            <!-- HEADER -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm relative overflow-hidden flex flex-col md:flex-row justify-between items-center gap-4 mb-8">
                <div>
                    <h1 class="text-2xl font-black text-slate-800 uppercase italic">INPUT HASIL LOMBA</h1>
                    <p class="text-slate-500 text-sm font-medium">Validasi Posisi, Waktu, dan Diskualifikasi</p>
                </div>
            </div>

            <!-- SWIM STYLE CARDS FOR CLASSES -->
            <div class="space-y-4 pb-20">
                <?php if(empty($classes)): ?>
                    <div class="bg-white rounded-[2.5rem] p-16 text-center border border-slate-200 shadow-sm flex flex-col items-center">
                        <div class="text-6xl mb-4 grayscale opacity-30">🔍</div>
                        <h3 class="font-black text-slate-400 uppercase tracking-widest text-lg">
                            Belum Ada Kelas Lomba
                        </h3>
                        <p class="text-xs font-bold text-slate-300 mt-2">
                            Lakukan setup atau seeding terlebih dahulu.
                        </p>
                    </div>
                <?php else: ?>
                    <div class="space-y-3">
                    <?php foreach($classes as $idx => $ev): 
                        $raceNum = str_pad($ev['race_number'] ?? ($idx+1), 3, '0', STR_PAD_LEFT);
                        $genderDb = strtolower($ev['gender'] ?? '');
                        if (strpos($genderDb, 'putra') !== false) {
                            $genderLabel = 'Pa';
                        } elseif (strpos($genderDb, 'putri') !== false) {
                            $genderLabel = 'Pi';
                        } else {
                            $genderLabel = 'Pa & Pi';
                        }
                    ?>
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-4 bg-white rounded-xl border border-slate-200 hover:bg-slate-50 transition-colors shadow-sm hover:shadow-md">
                            <div class="flex items-center gap-4">
                                <div class="bg-slate-800 text-white font-black text-sm px-4 py-2 rounded-lg shadow-sm">R<?= $raceNum ?></div>
                                <div>
                                    <div class="text-sm font-black text-slate-800 uppercase tracking-widest">
                                        <?= htmlspecialchars($ev['distance_name']) ?> - <?= htmlspecialchars($ev['custom_name'] ?? $ev['group_name']) ?> <?= $genderLabel ?>
                                    </div>
                                    <div class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mt-1 flex items-center gap-2">
                                        <span class="bg-blue-50 text-blue-600 border border-blue-200 px-2 py-0.5 rounded">
                                            Kategori: <?= htmlspecialchars($ev['skate_class_name'] ?? 'Umum') ?>
                                        </span>
                                        <?php if (($ev['category_name'] ?? '') === 'EKSEBISI'): ?>
                                            <span class="bg-red-50 text-red-600 border border-red-200 px-2 py-0.5 rounded font-black">
                                                🚨 EKSEBISI
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="flex items-center gap-2">
                                <a href="?race_class_id=<?= $ev['id'] ?>" class="bg-blue-600 hover:bg-blue-700 text-white p-2 px-5 rounded-lg transition-colors flex items-center gap-2 shadow-sm font-bold uppercase text-xs tracking-widest" title="Input Hasil">
                                    <span>Pilih Lomba</span>
                                    <span class="text-sm ml-1">➡️</span>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>

        <!-- ALL-IN-ONE PAGE FOR HEAT INPUT -->
        <?php 
            $is_official = 0;
            $isDTT = false;
            $isSprint = false;
            $distNameRes = (string)($raceInfo['distance_name'] ?? '');
            $isConfigurableRound = \App\Helpers\RollScheduleHelper::isConfigurableRoundClass($distNameRes);
            $isRelayConfig = \App\Helpers\RollScheduleHelper::isRelayClass($distNameRes);
            $roundUnitCount = count($raw_results ?? []);
            if ($isRelayConfig && !empty($raw_results)) {
                $resRowsForCount = $raw_results;
                foreach ($resRowsForCount as &$rc) {
                    $rc['distance_name'] = $distNameRes;
                }
                unset($rc);
                $roundUnitCount = count(\App\Helpers\RollTeamHelper::groupEntriesByTeam($resRowsForCount));
            }
            $dttClassCfg = $isConfigurableRound
                ? \App\Helpers\RollScheduleHelper::resolveRoundModeConfig(is_array($raceInfo) ? $raceInfo : [], $eventSchedConfig ?? [])
                : null;
            $dttHasPrelim = $isConfigurableRound && \App\Helpers\RollScheduleHelper::shouldHavePreliminary(
                [
                    'distance_name'   => $distNameRes,
                    'roller_name'     => $raceInfo['skate_class_name'] ?? '',
                    'group_name'      => $raceInfo['group_name'] ?? '',
                    'dtt_mode'        => $raceInfo['dtt_mode'] ?? null,
                    'dtt_final_quota' => $raceInfo['dtt_final_quota'] ?? null,
                ],
                $roundUnitCount,
                $eventSchedConfig ?? []
            );
            if(!empty($heatsData)): 
                $firstHeat = !empty($heatsData) ? array_key_first($heatsData) : null;
                $is_official = (!empty($firstHeat) && !empty($heatsData[$firstHeat][0])) ? ($heatsData[$firstHeat][0]['is_official'] ?? 0) : 0; 
                
                if ($isRelayConfig) {
                    // Relay dapat selalu lanjut dari Kualifikasi/Semi/Perempat Final ke Final selama babak aktif belum Final
                    $isDTT = (($structural_round_name ?? 'Kualifikasi') === 'Final' || isset($heatsData['Final']));
                    $isSprint = !$isDTT;
                } elseif ($isConfigurableRound) {
                    // Jika mode Langsung Final atau peloton sudah bertanda 'Final', panel saring babak tidak ditampilkan
                    $isDTT = (!$dttHasPrelim || isset($heatsData['Final']));
                    $isSprint = !$isDTT;
                } else {
                    $isDTT = ($raceFormat !== 'PTP' && $raceFormat !== 'ELIMINASI' && count($heatsData) <= 1);
                    $isSprint = ($raceFormat !== 'PTP' && $raceFormat !== 'ELIMINASI' && count($heatsData) > 1);
                }
            endif;
            
            $hdrRaceNum = str_pad($raceInfo['race_number'] ?? '', 3, '0', STR_PAD_LEFT);
            $hdrGenderDb = strtolower($raceInfo['gender'] ?? '');
            if (strpos($hdrGenderDb, 'putra') !== false) {
                $hdrGenderLabel = 'Pa';
            } elseif (strpos($hdrGenderDb, 'putri') !== false) {
                $hdrGenderLabel = 'Pi';
            } else {
                $hdrGenderLabel = 'Pa & Pi';
            }
        ?>
        
        <!-- STICKY ACTION BAR -->
        <div class="sticky-header bg-slate-900/95 border border-slate-700 shadow-2xl rounded-2xl p-4 flex flex-col gap-3 transition-all">
            <!-- Row 1: Race Info -->
            <div class="flex items-center gap-3 text-white px-2 w-full overflow-hidden border-b border-slate-700/50 pb-3">
                <a href="<?= getenv('APP_URL') ?>/roll/admin/results" class="flex-shrink-0 flex items-center justify-center w-10 h-10 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 transition border border-slate-600" title="Kembali ke Daftar Lomba">
                    <i class="fas fa-arrow-left"></i>
                </a>
                <div class="flex flex-col min-w-0">
                    <div class="font-black text-sm tracking-widest uppercase flex items-center gap-2 truncate">
                        <span class="text-blue-400 bg-blue-400/10 px-2 py-0.5 rounded">R<?= $hdrRaceNum ?></span>
                        <span class="text-emerald-400 bg-emerald-400/10 px-2 py-0.5 rounded"><?= htmlspecialchars($raceFormat) ?></span>
                        <span class="truncate"><?= htmlspecialchars($raceInfo['distance_name'] ?? '') ?></span>
                        <?php if (($raceInfo['category_name'] ?? '') === 'EKSEBISI'): ?>
                            <span class="text-red-400 bg-red-400/10 px-2 py-0.5 rounded border border-red-400/30 ml-2">🚨 EKSEBISI</span>
                        <?php endif; ?>
                        <?php if (!empty($isConfigurableRound) && !empty($dttClassCfg)): ?>
                            <span class="<?= $dttHasPrelim ? 'text-amber-300 bg-amber-400/10 border-amber-400/30' : 'text-sky-300 bg-sky-400/10 border-sky-400/30' ?> px-2 py-0.5 rounded border text-[10px]">
                                <?= $dttHasPrelim ? '🔥 Penyisihan → Final (Top ' . (int)$dttClassCfg['final_quota'] . (!empty($isRelayConfig) ? ' Tim' : '') . ')' : '🏁 Langsung Final' ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="text-[10px] text-slate-400 font-bold uppercase tracking-widest mt-1 truncate">
                        <?= htmlspecialchars($raceInfo['custom_name'] ?? $raceInfo['group_name'] ?? '') ?> - <?= $hdrGenderLabel ?> &bull; <span class="text-slate-300"><?= htmlspecialchars($raceInfo['skate_class_name'] ?? 'Umum') ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Row 2: All Actions -->
            <div class="flex flex-wrap items-center justify-center 2xl:justify-between gap-2 w-full pb-1">
                <div class="flex flex-wrap items-center justify-center gap-2 flex-shrink-0">
                    <a href="<?= $prevUrl ?? '#' ?>" class="flex-shrink-0 h-9 px-3 flex items-center justify-center rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-[10px] transition border border-slate-700 <?= $prevClass ?? '' ?>" title="Lomba Sebelumnya">&laquo; PREV</a>
                    
                    <!-- Data Actions -->
                    <div class="flex bg-slate-800 p-1 rounded-xl border border-slate-700 gap-0.5 shadow-inner">
                        <button type="button" onclick="window.showCustomConfirm('Apakah Anda yakin ingin MERESET SELURUH DATA untuk babak dan kelas ini? Semua waktu, status, dan babak lanjutan akan terhapus secara permanen!', function() { window.location.href = '<?= getenv('APP_URL') ?>/roll/admin/results/reset_results?race_class_id=<?= $filter_class_id ?>'; });" class="whitespace-nowrap flex-shrink-0 h-7 px-2 flex items-center bg-transparent text-slate-400 rounded-lg hover:bg-red-500/20 hover:text-red-400 font-bold text-[9px] uppercase transition" title="Reset semua data dan babak">🗑️ RESET</button>
                        <a href="<?= getenv('APP_URL') ?>/roll/admin/results/export_csv?race_class_id=<?= $filter_class_id ?>&round=<?= urlencode($structural_round_name) ?>" class="whitespace-nowrap flex-shrink-0 h-7 px-2 flex items-center bg-transparent text-slate-400 rounded-lg hover:bg-slate-700 hover:text-white font-bold text-[9px] uppercase transition" title="Download Data ke CSV">📤 CSV</a>
                        <button type="button" onclick="document.getElementById('csvUploadForm').classList.toggle('hidden')" class="whitespace-nowrap flex-shrink-0 h-7 px-2 flex items-center bg-transparent text-slate-400 rounded-lg hover:bg-slate-700 hover:text-white font-bold text-[9px] uppercase transition" title="Import CSV Backup">📝 IMPORT</button>
                        <button type="button" onclick="document.getElementById('lynxUploadForm').classList.toggle('hidden')" class="whitespace-nowrap flex-shrink-0 h-7 px-2 flex items-center bg-emerald-500/20 text-emerald-400 rounded-lg hover:bg-emerald-500 hover:text-white font-bold text-[9px] uppercase transition border border-emerald-500/30" title="Import File Hardware FinishLynx">⚡ LYNX</button>
                    </div>

                    <!-- Print Actions -->
                    <div class="flex bg-slate-800 p-1 rounded-xl border border-slate-700 gap-0.5 shadow-inner">
                        <a href="<?= getenv('APP_URL') ?>/roll/admin/results/print_result?race_class_id=<?= $filter_class_id ?>&round=<?= urlencode($structural_round_name) ?>" target="_blank" class="whitespace-nowrap flex-shrink-0 h-7 px-2 flex items-center bg-transparent text-slate-400 rounded-lg hover:bg-orange-500/20 hover:text-orange-400 font-bold text-[9px] uppercase transition" title="Cetak PDF">🖨️ ALL HEAT</a>
                        <a href="<?= getenv('APP_URL') ?>/roll/admin/results/print_result?race_class_id=<?= $filter_class_id ?>&round=<?= urlencode($structural_round_name) ?>&mode=per_heat" target="_blank" class="whitespace-nowrap flex-shrink-0 h-7 px-2 flex items-center bg-transparent text-slate-400 rounded-lg hover:bg-red-500/20 hover:text-red-400 font-bold text-[9px] uppercase transition" title="Cetak PDF Per Heat">🖨️ PER HEAT</a>
                        <a href="<?= getenv('APP_URL') ?>/roll/admin/results/print_result?race_class_id=<?= $filter_class_id ?>&round=<?= urlencode($structural_round_name) ?>&mode=racebook" target="_blank" class="whitespace-nowrap flex-shrink-0 h-7 px-2 flex items-center bg-transparent text-slate-400 rounded-lg hover:bg-indigo-500/20 hover:text-indigo-400 font-bold text-[9px] uppercase transition" title="Cetak Race Book (Startlist)">🖨️ RACE BOOK</a>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-center gap-3 flex-shrink-0">
                    <!-- Dropdown Cetak Sebagai -->
                    <div class="flex items-center gap-2 bg-slate-800 p-1 px-2.5 rounded-xl border border-slate-700 shadow-inner h-9">
                        <label class="text-[9px] font-bold text-slate-500 uppercase tracking-widest whitespace-nowrap">Cetak Sebagai:</label>
                        <select name="current_round_name" form="formResult" class="h-7 bg-transparent text-slate-300 text-[10px] font-bold focus:ring-0 outline-none cursor-pointer border-0 p-0 pr-4">
                            <option value="Kualifikasi" <?= $current_round_name == 'Kualifikasi' ? 'selected' : '' ?>>Kualifikasi</option>
                            <option value="Quarter Final" <?= $current_round_name == 'Quarter Final' ? 'selected' : '' ?>>Quarter Final</option>
                            <option value="Semi Final" <?= $current_round_name == 'Semi Final' ? 'selected' : '' ?>>Semi Final</option>
                            <option value="Final" <?= $current_round_name == 'Final' ? 'selected' : '' ?>>Final</option>
                        </select>
                    </div>
                    
                    <!-- Save Action -->
                    <button type="submit" form="formResult" class="whitespace-nowrap flex-shrink-0 h-9 px-5 flex items-center justify-center bg-blue-600 text-white rounded-xl font-black text-[11px] tracking-widest uppercase hover:bg-blue-500 transition shadow-[0_0_15px_rgba(37,99,235,0.4)]">💾 SIMPAN HASIL</button>
                    
                    <a href="<?= $nextUrl ?? '#' ?>" class="flex-shrink-0 h-9 px-3 flex items-center justify-center rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-[10px] transition border border-slate-700 <?= $nextClass ?? '' ?>" title="Lomba Selanjutnya">NEXT &raquo;</a>
                </div>
            </div>
        </div>

        <div id="csvUploadForm" class="hidden w-full bg-slate-800 p-4 rounded-xl border border-slate-700 mb-6 shadow-lg">
            <label class="block text-xs font-bold text-emerald-400 mb-2 uppercase tracking-widest">Import Hasil Lomba (CSV: BIB, TIME)</label>
            <form method="POST" action="<?= getenv('APP_URL') ?>/roll/admin/results/import_csv" enctype="multipart/form-data" class="flex flex-col sm:flex-row gap-3 items-center">
                <input type="hidden" name="race_class_id" value="<?= $filter_class_id ?>">
                <input type="hidden" name="round" value="<?= htmlspecialchars($structural_round_name) ?>">
                <input type="file" name="csv_backup" accept=".csv" required class="text-sm w-full p-2 bg-slate-900 border border-slate-600 rounded-lg text-slate-300 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-bold file:bg-emerald-500 file:text-white hover:file:bg-emerald-600 cursor-pointer">
                <button type="submit" class="w-full sm:w-auto bg-emerald-600 hover:bg-emerald-500 text-white px-6 py-2.5 rounded-lg font-bold text-xs uppercase tracking-widest whitespace-nowrap shadow-md transition">Upload & Sinkron</button>
            </form>
        </div>

        <div id="lynxUploadForm" class="hidden w-full bg-slate-900 p-5 rounded-2xl border-2 border-emerald-500/50 mb-6 shadow-[0_0_20px_rgba(16,185,129,0.15)] relative overflow-hidden">
            <div class="absolute top-0 right-0 p-4 opacity-10 text-6xl">⚡</div>
            <div class="relative z-10">
                <h4 class="text-sm font-black text-emerald-400 mb-1 uppercase tracking-widest flex items-center gap-2">
                    <span class="bg-emerald-500 text-white w-6 h-6 rounded flex items-center justify-center">L</span> Import FinishLynx
                </h4>
                <p class="text-xs text-slate-400 mb-4">Upload raw CSV, Excel (.xlsx/.xls), atau PDF (.pdf) keluaran dari hardware FinishLynx untuk race ini. Sistem akan mencocokkan otomatis berdasarkan BIB Number.</p>
                <form id="lynxImportForm" method="POST" action="<?= getenv('APP_URL') ?>/roll/admin/results/import_lynx" enctype="multipart/form-data" class="flex flex-col gap-3">
                    <div class="flex flex-col sm:flex-row gap-3 items-center w-full">
                        <input type="hidden" name="race_class_id" value="<?= $filter_class_id ?>">
                        <input type="hidden" name="round" value="<?= htmlspecialchars($structural_round_name) ?>">
                        <input type="hidden" name="lynx_pdf_rows" id="lynxPdfRowsInput" value="">
                        <input type="file" id="lynxFileInput" name="lynx_csv" accept=".csv,.xlsx,.xls,.pdf" required class="text-sm w-full p-2 bg-slate-800 border border-slate-600 rounded-lg text-slate-300 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-bold file:bg-emerald-500 file:text-white hover:file:bg-emerald-600 cursor-pointer">
                        <button type="submit" id="lynxSubmitBtn" class="w-full sm:w-auto bg-gradient-to-r from-emerald-600 to-teal-500 hover:from-emerald-500 hover:to-teal-400 text-white px-8 py-2.5 rounded-lg font-black text-xs uppercase tracking-widest whitespace-nowrap shadow-lg transition">🚀 PROSES LYNX</button>
                    </div>
                    <div id="lynxPdfStatus" class="hidden text-xs font-bold px-3 py-2 rounded-lg bg-slate-800 border border-slate-700 text-emerald-300"></div>
                </form>
            </div>
        </div>

        <?php if (!empty($heatsData)): ?>
        
        <form id="formResult" action="<?= getenv('APP_URL') ?>/roll/admin/results/save_provisional_result" method="POST">
            <input type="hidden" name="race_class_id" value="<?= htmlspecialchars($filter_class_id) ?>">
            <input type="hidden" name="original_round_name" value="<?= htmlspecialchars($structural_round_name) ?>">

            <!-- TABS: Navigasi Babak -->
            <div class="mb-6 flex flex-wrap gap-2">
                <?php foreach($available_rounds as $rnd): ?>
                    <a href="?race_class_id=<?= $filter_class_id ?>&round=<?= urlencode($rnd) ?>" 
                       class="px-5 py-2.5 rounded-xl font-black text-xs uppercase tracking-widest transition-all <?= $rnd === $structural_round_name ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/30 ring-2 ring-indigo-600 ring-offset-2 ring-offset-slate-50' : 'bg-white text-slate-500 border border-slate-200 hover:bg-slate-100 hover:text-slate-800' ?>">
                        <?= htmlspecialchars($rnd) ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <!-- HEAT TABLES (DYNAMIC BASED ON RACE FORMAT) -->
            
            <?php foreach($heatsData as $heatName => $results): ?>
            <?php $totalEliminated = $totalEliminatedByHeat[$heatName] ?? 0; ?>
            
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden mb-8" data-heat="<?= htmlspecialchars($heatName) ?>">
                <!-- Heat Header -->
                <div class="px-6 py-4 border-b border-slate-200 bg-slate-50/80 flex flex-col sm:flex-row justify-between items-center gap-4">
                    <div class="flex items-center gap-4">
                        <h3 class="text-xl font-black text-slate-800 uppercase tracking-widest italic"><?= htmlspecialchars($heatName) ?> </h3>
                        <span class="px-3 py-1 bg-white border border-slate-200 rounded-lg text-[10px] font-bold text-slate-500 uppercase tracking-widest shadow-sm"><?= count($results) ?> Peserta</span>
                    </div>
                    <?php if($raceFormat === 'ELIMINASI'): ?>
                        <div class="flex items-center gap-2 bg-red-50 border border-red-100 px-4 py-1.5 rounded-xl shadow-inner">
                            <span class="text-red-500 animate-pulse">🔴</span>
                            <span class="text-xs font-black uppercase tracking-widest text-red-800">Sisa: <span class="text-base ml-1"><?= count($results) - $totalEliminated ?></span></span>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="overflow-x-auto">
                    <?php 
                    $isTeamRace = (stripos($raceInfo['distance_name'] ?? '', 'pair') !== false || stripos($raceInfo['distance_name'] ?? '', 'relay') !== false);
                    $teamSize = stripos($raceInfo['distance_name'] ?? '', 'pair') !== false ? 2 : (stripos($raceInfo['distance_name'] ?? '', 'relay') !== false ? 3 : 1);
                    if (empty($teamSize) || $teamSize < 1) $teamSize = 1;
                    ?>
                    <table class="w-full text-left border-collapse heat-table min-w-[800px]" data-heat="<?= htmlspecialchars($heatName) ?>">
                        <thead>
                            <tr class="bg-slate-100/50 text-slate-500 text-[10px] uppercase tracking-widest border-b border-slate-200">
                                <th class="p-4 font-black text-center w-12">Grid</th>
                                <?php if($isTeamRace): ?>
                                    <th class="p-4 font-black text-center w-32">Nama Tim</th>
                                    <th class="p-4 font-black">Anggota Tim</th>
                                <?php else: ?>
                                    <th class="p-4 font-black text-center w-16">BIB</th>
                                    <th class="p-4 font-black">Atlet & Klub</th>
                                <?php endif; ?>
                                
                                <?php if($raceFormat === 'ELIMINASI'): ?>
                                    <th class="p-4 font-black w-24 text-center">Aksi</th>
                                <?php endif; ?>

                                <?php if($raceFormat === 'PTP'): ?>
                                    <th class="p-4 font-black w-28 text-center bg-amber-50 text-amber-700 border-l border-r border-amber-200 shadow-inner">Poin ⭐</th>
                                <?php endif; ?>
                                
                                <th class="p-4 font-black w-40 text-center">Waktu</th>
                                <th class="p-4 font-black w-24 text-center">Rank</th>
                                <th class="p-4 font-black w-28 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            <?php 
                            if ($isTeamRace) {
                                $groupedTeams = [];
                                foreach ($results as $r) {
                                    $teamKey = $r['heat_name'] . '_' . (!empty($r['team_name']) ? $r['team_name'] : (!empty($r['club_name']) ? $r['club_name'] : ($r['bib_number'] ?? '')));
                                    if (!isset($groupedTeams[$teamKey])) {
                                        $groupedTeams[$teamKey] = [];
                                    }
                                    $groupedTeams[$teamKey][] = $r;
                                }
                                $teamChunks = array_values($groupedTeams);
                            } else {
                                $teamChunks = array_chunk($results, 1);
                            }
                            $teamIndex = 1;
                            foreach($teamChunks as $teamMembers): 
                                $isFirstMember = true;
                                $rowspan = count($teamMembers);
                                foreach($teamMembers as $r):
                            ?>
                            <?php if(!$isTeamRace || $isFirstMember): 
                                $isRowFS = in_array($r['status'], ['FS 1', 'FS']);
                                $isRowSfRr = \App\Helpers\RollMedalHelper::isSportFaultStatus($r['status'] ?? '');
                                $hasPriorFS = in_array($r['skater_id'], $prevFSSkaters ?? []);
                                $rowBgCls = $isRowSfRr ? 'bg-violet-50/60' : ($isRowFS ? 'bg-amber-50/50' : ($r['status'] !== 'OK' ? 'bg-red-50/50' : 'bg-white'));
                            ?>
                            <tr class="hover:bg-blue-50/30 transition-colors <?= $rowBgCls ?>" id="row_<?= $r['skater_id'] ?>" data-bib="<?= htmlspecialchars($r['bib_number'] ?? '') ?>" data-name="<?= htmlspecialchars(!empty($r['team_name']) && $isTeamRace && $r['team_name'] !== '-' ? $r['team_name'] : ($r['skater_name'] ?? '')) ?>" data-prev-fs="<?= $hasPriorFS ? 1 : 0 ?>">
                                <?php if($isFirstMember): ?>
                                    <input type="hidden" name="heat_name[]" value="<?= htmlspecialchars($heatName) ?>">
                                <?php endif; ?>
                                
                                <!-- GRID / NO TIM -->
                                <?php if($isTeamRace): ?>
                                    <td class="p-4 text-center align-middle">
                                        <span class="inline-flex w-7 h-7 rounded-full bg-slate-100 border border-slate-200 items-center justify-center font-bold text-slate-500 text-xs shadow-sm">
                                            <?= $teamIndex ?>
                                        </span>
                                    </td>
                                <?php else: ?>
                                    <td class="p-4 text-center">
                                        <span class="inline-flex w-7 h-7 rounded-full bg-slate-100 border border-slate-200 items-center justify-center font-bold text-slate-500 text-xs shadow-sm">
                                            <?= htmlspecialchars($r['start_grid'] ?? '-') ?>
                                        </span>
                                    </td>
                                <?php endif; ?>
                                
                                <!-- NAMA TIM -->
                                <?php if($isTeamRace): ?>
                                    <td class="p-4 text-center align-middle" style="border-right: 2px dashed #cbd5e1;">
                                        <div class="font-black text-indigo-700 bg-indigo-50 px-2 py-1.5 rounded-lg text-sm border border-indigo-200 shadow-sm leading-tight uppercase">
                                            <?= htmlspecialchars(!empty($r['team_name']) && $r['team_name'] !== '-' ? $r['team_name'] : 'Tim '.$teamIndex) ?>
                                        </div>
                                    </td>
                                <?php endif; ?>
                                
                                <!-- BIB & NAMA KLUB -->
                                <?php if($isTeamRace): ?>
                                    <td class="p-4 align-middle">
                                        <div class="flex flex-col gap-1.5">
                                        <?php foreach($teamMembers as $m): ?>
                                            <div class="flex items-center gap-2">
                                                <span class="font-black text-slate-700 bg-slate-50 px-1.5 py-0.5 rounded text-xs border border-slate-200 shadow-sm min-w-[32px] text-center"><?= htmlspecialchars($m['bib_number'] ?? '-') ?></span>
                                                <span class="font-black text-slate-800 text-sm uppercase leading-none"><?= htmlspecialchars($m['skater_name']) ?></span>
                                                <span class="text-[9px] text-slate-400 font-bold uppercase tracking-widest leading-none mt-0.5">(<?= htmlspecialchars($m['club_name'] ?? 'Independen') ?>)</span>
                                            </div>
                                        <?php endforeach; ?>
                                            <input type="hidden" name="result_id[]" value="<?= $r['result_id'] ?? '' ?>">
                                            <input type="hidden" name="skater_id[]" value="<?= $r['skater_id'] ?>">
                                            <input type="hidden" name="skater_race_class_id[]" value="<?= $r['race_class_id'] ?? '' ?>">
                                        </div>
                                    </td>
                                <?php else: ?>
                                    <td class="p-4 text-center">
                                        <span class="font-black text-slate-700 bg-slate-50 px-2 py-1 rounded-lg text-sm border border-slate-200 shadow-sm">
                                            <?= htmlspecialchars($r['bib_number'] ?? '-') ?>
                                        </span>
                                    </td>
                                    <td class="p-4">
                                        <div class="font-black text-slate-800 text-base leading-tight uppercase flex items-center gap-1.5">
                                            <span><?= htmlspecialchars($r['skater_name']) ?></span>
                                            <?php if($hasPriorFS): ?>
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-black bg-amber-100 text-amber-800 border border-amber-300" title="Memiliki 1 catatan False Start dari babak sebelumnya">FS 1</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-[10px] text-slate-400 font-bold uppercase mt-1 tracking-widest">
                                            <?= htmlspecialchars($r['club_name'] ?? 'Independen') ?>
                                        </div>
                                        <input type="hidden" name="result_id[]" value="<?= $r['result_id'] ?? '' ?>">
                                        <input type="hidden" name="skater_id[]" value="<?= $r['skater_id'] ?>">
                                        <input type="hidden" name="skater_race_class_id[]" value="<?= $r['race_class_id'] ?? '' ?>">
                                    </td>
                                <?php endif; ?>

                                <!-- ELIMINASI ACTION (If Format == Eliminasi) -->
                                <?php if($raceFormat === 'ELIMINASI'): ?>
                                    <?php if($isFirstMember): ?>
                                    <td class="p-4 text-center align-middle" rowspan="<?= $rowspan ?>">
                                        <button type="button" class="btn-elim" onclick="eliminateSkater('<?= $r['skater_id'] ?>', '<?= htmlspecialchars($heatName, ENT_QUOTES) ?>')" title="Tarik keluar lintasan (Eliminasi)">
                                            <span style="font-size: 8pt; font-weight: 900;">ELIM</span>
                                        </button>
                                    </td>
                                    <?php endif; ?>
                                <?php endif; ?>

                                <!-- POIN (If Format == PTP) -->
                                <?php if($raceFormat === 'PTP'): ?>
                                    <?php if($isFirstMember): ?>
                                    <td class="p-4 bg-amber-50/50 border-l border-r border-amber-100 align-middle" rowspan="<?= $rowspan ?>">
                                        <input type="number" step="1" name="point[]" value="<?= $r['point'] ?>" class="input-point focus:ring-2 focus:ring-amber-500" placeholder="0" tabindex="1">
                                    </td>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <?php if($isFirstMember): ?>
                                    <input type="hidden" name="point[]" value="0">
                                    <?php endif; ?>
                                <?php endif; ?>

                                <!-- WAKTU -->
                                <td class="p-4 align-middle" <?= !$isTeamRace || $isFirstMember ? '' : 'style="display:none;"' ?> style="<?= $isTeamRace ? 'border-left: 2px dashed #cbd5e1;' : '' ?>">
                                    <input type="text" name="time[]" value="<?= htmlspecialchars($r['time'] ?? '00.00.000') ?>" class="input-time <?= ($raceFormat === 'ELIMINASI' && in_array($r['status'], ['DNF', 'ELIM'])) ? 'opacity-40 bg-slate-100' : '' ?>" placeholder="00.00.000" id="time_<?= $r['skater_id'] ?>" tabindex="<?= $raceFormat === 'PTP' ? '2' : '1' ?>" <?= ($raceFormat === 'ELIMINASI' && in_array($r['status'], ['DNF', 'ELIM'])) ? 'readonly tabindex="-1"' : '' ?> autocomplete="off" onfocus="if(this.value==='00.00.000')this.value='';" onblur="if(this.value==='')this.value='00.00.000';">
                                </td>

                                <!-- RANK -->
                                <td class="p-4 align-middle" <?= !$isTeamRace || $isFirstMember ? '' : 'style="display:none;"' ?>>
                                    <input type="number" step="1" name="rank[]" value="<?= $r['rank'] ?>" class="input-rank <?= $raceFormat === 'PTP' ? 'bg-slate-50 text-slate-400 border-slate-200' : '' ?> <?= ($raceFormat === 'ELIMINASI' && in_array($r['status'], ['DNF', 'ELIM'])) ? 'bg-red-50 text-red-500' : '' ?>" id="rank_<?= $r['skater_id'] ?>" tabindex="<?= $raceFormat === 'PTP' ? '3' : '2' ?>">
                                </td>

                                <!-- STATUS -->
                                <td class="p-4 text-center relative align-middle" <?= !$isTeamRace || $isFirstMember ? '' : 'style="display:none;"' ?>>
                                    <?php 
                                        $statusClass = $isRowSfRr
                                            ? 'text-violet-700 bg-violet-100 border-violet-300 font-bold'
                                            : ($isRowFS ? 'text-amber-700 bg-amber-100 border-amber-300 font-bold' : ($r['status']!=='OK' ? 'text-red-600 bg-red-100 border-red-200 font-bold' : 'text-slate-500 bg-slate-100 hover:bg-slate-200'));
                                    ?>
                                    <select name="status[]" class="input-status <?= $statusClass ?>" onchange="handleStatusChange(this, '<?= $r['skater_id'] ?>')">
                                        <?php foreach(['OK', 'FS 1', 'FS 2', 'SF(RR)', 'DNS', 'DNF', 'DQ', 'ELIM'] as $s): ?>
                                            <?php
                                                $isOptSelected = ($r['status'] === $s)
                                                    || ($s === 'FS 1' && $r['status'] === 'FS')
                                                    || ($s === 'SF(RR)' && $isRowSfRr);
                                                $optColorCls = $s === 'FS 1'
                                                    ? 'text-amber-600 font-bold'
                                                    : ($s === 'SF(RR)' ? 'text-violet-700 font-bold' : ($s !== 'OK' ? 'text-red-600 font-bold' : ''));
                                            ?>
                                            <option value="<?= $s ?>" <?= $isOptSelected ? 'selected' : '' ?> class="<?= $optColorCls ?>"><?= $s === 'FS 2' ? 'FS 2 (DQ)' : ($s === 'SF(RR)' ? 'SF(RR) - Readjust Rank' : $s) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="button" id="swap_btn_<?= $r['skater_id'] ?>" onclick="openSwapRankModal('<?= $r['skater_id'] ?>')" class="btn-swap-rr mt-1.5 inline-flex items-center gap-1 px-2 py-0.5 rounded bg-violet-600 hover:bg-violet-700 text-white text-[9px] font-black uppercase tracking-wider shadow-sm transition <?= $isRowSfRr ? '' : 'hidden' ?>" title="Tukar posisi / peringkat dengan peserta lain di heat ini">
                                        ⇄ Tukar Posisi
                                    </button>
                                </td>
                            </tr>
                            <?php endif; ?>
                            <?php 
                                $isFirstMember = false;
                                endforeach; // end teamMembers
                                $teamIndex++;
                            endforeach; // end teamChunks
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endforeach; ?>
            
            <!-- PANEL LANGKAH SELANJUTNYA (UX BARU) -->
            <?php $isRelayUnitUI = ($isRelayConfig || \App\Helpers\RollTeamHelper::classifyDistance($distNameRes) !== null); ?>
            <?php if (!$isDTT && ($isRelayConfig || $current_round_name !== 'Final')): ?>
            <div class="mt-12 bg-white rounded-2xl border border-indigo-200 shadow-xl overflow-hidden mb-12">
                <div class="bg-indigo-600 p-4 text-white">
                    <h3 class="text-lg font-black uppercase tracking-widest flex items-center gap-2">
                        <i class="fas fa-arrow-circle-right"></i> Langkah Selanjutnya: Buat Babak Baru
                    </h3>
                    <p class="text-xs text-indigo-200 font-medium mt-1">Sistem akan menyaring <?= $isRelayUnitUI ? 'tim' : 'atlet' ?> terbaik dari babak <?= htmlspecialchars($structural_round_name ?? $current_round_name ?? 'Kualifikasi') ?> ini untuk bertanding di babak selanjutnya.</p>
                </div>
                <div class="p-6 bg-indigo-50/30 flex flex-col xl:flex-row gap-6 items-center">
                    
                    <!-- Sentence Structure Form -->
                    <div class="flex-1 flex flex-wrap items-center justify-center xl:justify-start gap-3 text-sm font-bold text-slate-700 text-center xl:text-left">
                        <span>Buat Babak</span>
                        <select name="next_round" class="h-10 px-4 text-sm font-black text-indigo-700 border-slate-300 rounded-xl shadow-sm focus:ring-indigo-500 focus:border-indigo-500 bg-white">
                            <?php 
                            $defaultAdv = \App\Helpers\RollScheduleHelper::resolveDefaultAdvancement(
                                (string)($structural_round_name ?? $current_round_name ?? 'Kualifikasi'),
                                (string)($raceInfo['distance_name'] ?? ''),
                                is_array($heatsData ?? null) ? $heatsData : [],
                                [
                                    'distance_name'   => $raceInfo['distance_name'] ?? '',
                                    'roller_name'     => $raceInfo['skate_class_name'] ?? '',
                                    'group_name'      => $raceInfo['group_name'] ?? '',
                                    'dtt_mode'        => $raceInfo['dtt_mode'] ?? null,
                                    'dtt_final_quota' => $raceInfo['dtt_final_quota'] ?? null,
                                ],
                                $eventSchedConfig ?? []
                            );
                            $savedNext = $raceInfo['next_round'] ?? '';
                            if (empty($savedNext)) {
                                $savedNext = $defaultAdv['next_round'];
                            }
                            $savedAdvCount = isset($raceInfo['advancement_count']) && (int)$raceInfo['advancement_count'] > 0
                                ? (int)$raceInfo['advancement_count']
                                : (int)$defaultAdv['count'];
                            $savedAdvRule = !empty($raceInfo['advancement_rule'])
                                ? (string)$raceInfo['advancement_rule']
                                : (string)$defaultAdv['rule'];
                            ?>
                            <option value="Perempat Final" <?= $savedNext === 'Perempat Final' ? 'selected' : '' ?>>Perempat Final</option>
                            <option value="Semi Final" <?= $savedNext === 'Semi Final' ? 'selected' : '' ?>>Semi Final</option>
                            <option value="Final" <?= $savedNext === 'Final' ? 'selected' : '' ?>>Final</option>
                        </select>
                        
                        <span>dengan mengambil</span>
                        <input type="number" name="advancement_count" value="<?= htmlspecialchars((string)$savedAdvCount) ?>" class="w-20 h-10 px-2 text-center text-lg font-black text-indigo-700 border-slate-300 rounded-xl shadow-sm focus:ring-indigo-500 focus:border-indigo-500 bg-white" placeholder="0" min="0">
                        <span><?= $isRelayUnitUI ? 'tim tercepat dari' : 'atlet tercepat dari' ?></span>
                        
                        <select name="advancement_rule" class="h-10 px-4 text-sm font-black text-indigo-700 border-slate-300 rounded-xl shadow-sm focus:ring-indigo-500 focus:border-indigo-500 bg-white">
                            <option value="overall" <?= $savedAdvRule === 'overall' ? 'selected' : '' ?>>Total Keseluruhan (Overall Time)</option>
                            <option value="per_heat" <?= $savedAdvRule === 'per_heat' ? 'selected' : '' ?>>Masing-masing Seri (Per Heat)</option>
                        </select>
                    </div>

                    <!-- Action Button -->
                    <div class="w-full xl:w-auto flex-shrink-0 mt-2 xl:mt-0">
                        <button type="button" onclick="handleGenerateNextRound()" class="w-full h-12 bg-indigo-600 hover:bg-indigo-700 text-white px-8 rounded-xl font-black text-sm uppercase tracking-widest shadow-[0_4px_15px_rgba(79,70,229,0.4)] transition-all transform hover:-translate-y-0.5 whitespace-nowrap">
                            Saring & Buat Babak 🚀
                        </button>
                    </div>
                </div>
            </div>
            <?php else: ?>
                <?php if ($current_round_name === 'Final' || ($structural_round_name ?? '') === 'Final' || !empty($heatsData['Final'])): ?>
                <div class="mt-8 text-center p-8 bg-emerald-50 rounded-2xl border border-emerald-200 shadow-sm mb-12">
                    <span class="text-4xl block mb-3">🏆</span>
                    <h3 class="text-base font-black text-emerald-800 uppercase tracking-widest">Babak Final</h3>
                    <p class="text-sm text-emerald-600 mt-2 font-bold max-w-lg mx-auto">Lomba telah mencapai babak puncak. Pastikan untuk menekan tombol SIMPAN di atas, lalu menuju halaman Publikasi Hasil untuk Mengesahkannya.</p>
                </div>
                <?php endif; ?>
            <?php endif; ?>
            
        </form>

        <!-- MODAL TUKAR POSISI SF(RR) -->
        <div id="swapRankModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
            <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 max-w-md w-full overflow-hidden">
                <div class="bg-violet-700 text-white px-5 py-4 flex items-center justify-between">
                    <div>
                        <h4 class="text-sm font-black uppercase tracking-wider">SF(RR) — Tukar Posisi Peringkat</h4>
                        <p id="swapModalSourceInfo" class="text-[11px] font-semibold text-violet-100 mt-0.5"></p>
                    </div>
                    <button type="button" onclick="closeSwapRankModal()" class="text-white/80 hover:text-white text-xl font-bold leading-none">&times;</button>
                </div>
                <div class="p-5">
                    <p class="text-xs font-bold text-slate-600 mb-3">Pilih peserta di heat yang sama untuk bertukar posisi Rank (waktu masing-masing tetap dipertahankan):</p>
                    <div id="swapModalTargets" class="space-y-2 max-h-72 overflow-y-auto"></div>
                    <div class="mt-4 pt-3 border-t border-slate-100 flex justify-end">
                        <button type="button" onclick="closeSwapRankModal()" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-black uppercase">Tutup (Atur Rank Manual)</button>
                    </div>
                </div>
            </div>
        </div>

        <script>
        function eliminateSkater(skaterId, heatName) {
            let row = document.getElementById('row_' + skaterId);
            let select = row.querySelector('.input-status');
            let rankInput = document.getElementById('rank_' + skaterId);
            let timeInput = document.getElementById('time_' + skaterId);
            
            // Set status to ELIM
            select.value = 'ELIM';
            
            // Calculate currentElimRank specifically for THIS heat table
            let tbody = document.querySelector(`.heat-table[data-heat="${heatName}"] tbody`);
            let totalSkaters = tbody.querySelectorAll('tr').length;
            let assignedRanks = 0;
            tbody.querySelectorAll('.input-rank').forEach(input => {
                if(input.value !== '') assignedRanks++;
            });
            let currentElimRank = totalSkaters - assignedRanks;
            if(currentElimRank < 1) currentElimRank = 1;
            
            // Assign rank from bottom up
            rankInput.value = currentElimRank;
            rankInput.style.background = '#fee2e2';
            rankInput.style.color = '#ef4444';
            rankInput.style.borderColor = '#fca5a5';

            // Disable time
            timeInput.value = '';
            timeInput.readOnly = true;
            timeInput.tabIndex = -1;
            timeInput.style.background = '#f1f5f9';
            timeInput.classList.add('opacity-50');
            
            // Highlight row with animation
            row.classList.add('bg-red-50/80', 'row-eliminated');
            row.classList.remove('bg-white');
            select.classList.add('text-red-600', 'bg-red-100', 'border-red-200');
            select.classList.remove('text-slate-500', 'bg-slate-100');
        }

        function isFinishEligibleStatus(statusVal) {
            const s = (statusVal || 'OK').trim().toUpperCase();
            return s === '' || s === 'OK' || s === 'FS 1' || s === 'FS' || s === 'SF(RR)' || s === 'SF (RR)';
        }

        function ensureHeatRanksPopulated(tbody) {
            if (!tbody) return;
            const rows = Array.from(tbody.querySelectorAll('tr[id^="row_"]'));
            const used = new Set();
            rows.forEach(r => {
                const st = r.querySelector('.input-status')?.value || 'OK';
                const rv = parseInt(r.querySelector('.input-rank')?.value || '', 10);
                if (isFinishEligibleStatus(st) && Number.isFinite(rv) && rv > 0) used.add(rv);
            });
            let nextRank = 1;
            rows.forEach(r => {
                const st = r.querySelector('.input-status')?.value || 'OK';
                const rankInp = r.querySelector('.input-rank');
                if (!isFinishEligibleStatus(st) || !rankInp) return;
                const cur = parseInt(rankInp.value || '', 10);
                if (!Number.isFinite(cur) || cur <= 0) {
                    while (used.has(nextRank)) nextRank++;
                    rankInp.value = String(nextRank);
                    used.add(nextRank);
                    nextRank++;
                }
            });
        }

        function reorderHeatTbodyByRank(tbody) {
            if (!tbody) return;
            const rows = Array.from(tbody.querySelectorAll('tr[id^="row_"]'));
            rows.sort((a, b) => {
                const aOk = isFinishEligibleStatus(a.querySelector('.input-status')?.value || 'OK') ? 0 : 1;
                const bOk = isFinishEligibleStatus(b.querySelector('.input-status')?.value || 'OK') ? 0 : 1;
                if (aOk !== bOk) return aOk - bOk;
                const ar = parseInt(a.querySelector('.input-rank')?.value || '', 10) || 999999;
                const br = parseInt(b.querySelector('.input-rank')?.value || '', 10) || 999999;
                if (ar !== br) return ar - br;
                return 0;
            });
            rows.forEach(r => tbody.appendChild(r));
        }

        function openSwapRankModal(sourceSkaterId) {
            const srcRow = document.getElementById('row_' + sourceSkaterId);
            if (!srcRow) return;
            const tbody = srcRow.closest('tbody');
            ensureHeatRanksPopulated(tbody);

            const srcBib = srcRow.dataset.bib || '-';
            const srcName = srcRow.dataset.name || ('Skater #' + sourceSkaterId);
            const srcRank = document.getElementById('rank_' + sourceSkaterId)?.value || '-';
            const srcTime = document.getElementById('time_' + sourceSkaterId)?.value || '-';
            document.getElementById('swapModalSourceInfo').textContent = `Atlet: ${srcBib} - ${srcName} | Rank saat ini: #${srcRank} (${srcTime})`;

            const targetsEl = document.getElementById('swapModalTargets');
            targetsEl.innerHTML = '';
            const candidates = Array.from(tbody.querySelectorAll('tr[id^="row_"]'))
                .filter(tr => tr.id !== ('row_' + sourceSkaterId))
                .filter(tr => isFinishEligibleStatus(tr.querySelector('.input-status')?.value || 'OK'));

            if (candidates.length === 0) {
                targetsEl.innerHTML = '<div class="text-xs font-bold text-slate-400 italic p-3 text-center">Tidak ada peserta lain yang finish sah di heat ini.</div>';
            } else {
                candidates.forEach(tr => {
                    const tid = tr.id.replace('row_', '');
                    const tBib = tr.dataset.bib || '-';
                    const tName = tr.dataset.name || ('Skater #' + tid);
                    const tRank = document.getElementById('rank_' + tid)?.value || '-';
                    const tTime = document.getElementById('time_' + tid)?.value || '-';
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'w-full text-left px-3.5 py-2.5 rounded-xl border border-slate-200 hover:border-violet-400 hover:bg-violet-50 transition flex items-center justify-between gap-3';
                    btn.innerHTML = `
                        <div>
                            <div class="text-xs font-black text-slate-800 uppercase">#${tRank} • ${tBib} — ${tName}</div>
                            <div class="text-[10px] font-bold text-slate-500 mt-0.5">Waktu: ${tTime}</div>
                        </div>
                        <span class="px-2 py-1 rounded-lg bg-violet-100 text-violet-700 text-[10px] font-black uppercase">Tukar ⇄</span>
                    `;
                    btn.onclick = () => applyRankSwap(String(sourceSkaterId), String(tid));
                    targetsEl.appendChild(btn);
                });
            }

            const modal = document.getElementById('swapRankModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeSwapRankModal() {
            const modal = document.getElementById('swapRankModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function applyRankSwap(srcId, targetId) {
            const srcRow = document.getElementById('row_' + srcId);
            const tgtRow = document.getElementById('row_' + targetId);
            const srcRankInp = document.getElementById('rank_' + srcId);
            const tgtRankInp = document.getElementById('rank_' + targetId);
            if (!srcRow || !tgtRow || !srcRankInp || !tgtRankInp) return;

            const tbody = srcRow.closest('tbody');
            ensureHeatRanksPopulated(tbody);

            const tmp = srcRankInp.value;
            srcRankInp.value = tgtRankInp.value;
            tgtRankInp.value = tmp;

            reorderHeatTbodyByRank(tbody);
            closeSwapRankModal();

            [srcRow, tgtRow].forEach(r => {
                r.classList.add('ring-2', 'ring-violet-400');
                setTimeout(() => r.classList.remove('ring-2', 'ring-violet-400'), 1400);
            });
        }

        function handleStatusChange(selectObj, skaterId) {
            let val = selectObj.value;
            let timeInput = document.getElementById('time_' + skaterId);
            let rankInput = document.getElementById('rank_' + skaterId);
            let pointInput = document.querySelector(`#row_${skaterId} .input-point`);
            let swapBtn = document.getElementById('swap_btn_' + skaterId);
            let row = document.getElementById('row_' + skaterId);

            // Deteksi jika memilih FS 2 atau FS 1 pada atlet yang sudah memiliki FS sebelumnya -> otomatis DQ
            if (val === 'FS 2') {
                alert('2 kali False Start (FS 2) = Otomatis DISKUALIFIKASI (DQ)!');
                selectObj.value = 'DQ';
                val = 'DQ';
            } else if (val === 'FS 1' || val === 'FS') {
                let prevFS = parseInt(row ? (row.getAttribute('data-prev-fs') || '0') : '0');
                if (prevFS >= 1) {
                    alert('PERINGATAN ATURAN LOMBA:\nAtlet ini sudah memiliki 1 catatan False Start dari babak sebelumnya.\n\nAkumulasi 2 kali False Start = Otomatis DISKUALIFIKASI (DQ)!');
                    selectObj.value = 'DQ';
                    val = 'DQ';
                }
            }

            if (swapBtn) {
                swapBtn.classList.toggle('hidden', val !== 'SF(RR)');
            }

            if (val === 'SF(RR)') {
                // Sport Fault (Readjusted Ranking): waktu & rank tetap aktif agar bisa tukar posisi
                if(timeInput) { timeInput.readOnly = false; timeInput.tabIndex = 1; timeInput.style.background = '#f5f3ff'; timeInput.classList.remove('opacity-50'); }
                if(rankInput) { rankInput.style.background = '#ede9fe'; rankInput.style.color = '#5b21b6'; }
                if(pointInput) { pointInput.style.background = '#f5f3ff'; }

                if (row) {
                    row.classList.remove('bg-red-50/80', 'bg-amber-50/50', 'bg-white', 'row-eliminated');
                    row.classList.add('bg-violet-50/60');
                }
                selectObj.className = 'input-status text-violet-700 bg-violet-100 border-violet-300 font-bold';

                const tbody = row ? row.closest('tbody') : null;
                if (tbody && tbody.querySelectorAll('tr[id^="row_"]').length > 1) {
                    openSwapRankModal(skaterId);
                }
            } else if (val === 'FS 1' || val === 'FS') {
                // False Start 1: atlet tetap bertanding, input waktu & rank tetap aktif!
                if(timeInput) { timeInput.readOnly = false; timeInput.tabIndex = 1; timeInput.style.background = '#fefce8'; timeInput.classList.remove('opacity-50'); }
                if(rankInput) { rankInput.style.background = '#fefce8'; rankInput.style.color = ''; }
                if(pointInput) { pointInput.style.background = '#fffbeb'; }

                if (row) {
                    row.classList.remove('bg-red-50/80', 'bg-violet-50/60', 'row-eliminated');
                    row.classList.add('bg-amber-50/50');
                }
                selectObj.className = 'input-status text-amber-700 bg-amber-100 border-amber-300 font-bold';
            } else if (val !== 'OK') {
                if(timeInput) { timeInput.readOnly = true; timeInput.tabIndex = -1; timeInput.style.background = '#f1f5f9'; timeInput.value = ''; timeInput.classList.add('opacity-50'); }
                if(rankInput && val !== 'DNF') { rankInput.style.background = '#f1f5f9'; rankInput.value = ''; }
                if(pointInput) { pointInput.style.background = '#f1f5f9'; pointInput.value = '0'; }
                
                if (row) {
                    row.classList.add('bg-red-50/80');
                    row.classList.remove('bg-white', 'bg-amber-50/50', 'bg-violet-50/60', 'row-eliminated');
                }
                selectObj.className = 'input-status text-red-600 bg-red-100 border-red-200 font-bold';
            } else {
                if(timeInput) { timeInput.readOnly = false; timeInput.tabIndex = 1; timeInput.style.background = '#f8fafc'; timeInput.classList.remove('opacity-50'); }
                if(rankInput) { rankInput.style.background = '#fff'; rankInput.style.color = ''; }
                if(pointInput) { pointInput.style.background = '#fffbeb'; }
                
                if (row) {
                    row.classList.remove('bg-red-50/80', 'bg-amber-50/50', 'bg-violet-50/60', 'row-eliminated');
                    row.classList.add('bg-white');
                }
                selectObj.className = 'input-status text-slate-500 bg-slate-100 hover:bg-slate-200';
            }
        }

        function handleGenerateNextRound() {
            window.showCustomConfirm(
                'Apakah Anda sudah MENYIMPAN hasil lomba untuk seri ini?\n\nPastikan Anda menekan tombol "SIMPAN" terlebih dahulu sebelum membuat babak baru agar data tidak hilang.', 
                function() { 
                    const f = document.getElementById('formResult'); 
                    const i = document.createElement('input'); 
                    i.type='hidden'; i.name='action_type'; i.value='generate'; 
                    f.appendChild(i); 
                    f.submit(); 
                }
            );
        }

        document.addEventListener('DOMContentLoaded', function() {
            // Masking input Waktu (MM:SS.ms)
            document.querySelectorAll('.input-time').forEach(input => {
                input.addEventListener('input', function (e) {
                    let v = this.value.replace(/[^\d]/g, ''); 
                    if (v.length === 0) {
                        this.value = '';
                        return;
                    }
                    if (v.length > 7) v = v.substring(v.length - 7);
                    v = v.padStart(7, '0');
                    this.value = v.substring(0, 2) + '.' + v.substring(2, 4) + '.' + v.substring(4, 7);
                    
                    // UX Pintar: Jika admin mengedit waktu, kosongkan Rank manual agar sistem otomatis meranking ulang
                    let tr = this.closest('tr');
                    let rankInput = tr ? tr.querySelector('.input-rank') : null;
                    let statusInput = tr ? tr.querySelector('.input-status') : null;
                    if (rankInput && statusInput && statusInput.value === 'OK') {
                        if (rankInput.value !== '') {
                            rankInput.value = '';
                            rankInput.style.transition = 'background 0.3s';
                            rankInput.style.background = '#fef08a'; // Flash kuning
                            setTimeout(() => { rankInput.style.background = ''; }, 500);
                        }
                    }
                });
            });

            // Vertical Tab for PTP Points
            const pointInputs = Array.from(document.querySelectorAll('.input-point'));
            pointInputs.forEach((input, index) => {
                input.addEventListener('keydown', function(e) {
                    if (e.key === 'Tab' || e.key === 'Enter' || e.key === 'ArrowDown') {
                        e.preventDefault();
                        if (index + 1 < pointInputs.length) {
                            pointInputs[index + 1].focus();
                        }
                    } else if (e.key === 'ArrowUp') {
                        e.preventDefault();
                        if (index - 1 >= 0) {
                            pointInputs[index - 1].focus();
                        }
                    }
                });
            });

            // Trigger saat load for existing status
            document.querySelectorAll('.input-status').forEach(select => {
                let val = select.value;
                if(val === 'SF(RR)' || val === 'SF (RR)') {
                    let tr = select.closest('tr');
                    if(tr) tr.classList.add('bg-violet-50/60');
                    select.className = 'input-status text-violet-700 bg-violet-100 border-violet-300 font-bold';
                } else if(val === 'FS 1' || val === 'FS') {
                    let tr = select.closest('tr');
                    if(tr) tr.classList.add('bg-amber-50/50');
                    select.className = 'input-status text-amber-700 bg-amber-100 border-amber-300 font-bold';
                } else if(val !== 'OK' || select.closest('tr').classList.contains('bg-red-50/80')) {
                    // Do not override values if it's already rendered as eliminated/DNF
                    if(val === 'DNF' && document.getElementById('rank_' + select.closest('tr').id.replace('row_', '')).value !== '') {
                        document.getElementById('rank_' + select.closest('tr').id.replace('row_', '')).style.background = '#fee2e2';
                        document.getElementById('rank_' + select.closest('tr').id.replace('row_', '')).style.color = '#ef4444';
                    }
                }
            });

            // FinishLynx PDF parser (lazy-loads pdf.js only when a .pdf file is chosen)
            const lynxForm = document.getElementById('lynxImportForm');
            const lynxFileInput = document.getElementById('lynxFileInput');
            const lynxPdfRowsInput = document.getElementById('lynxPdfRowsInput');
            const lynxPdfStatus = document.getElementById('lynxPdfStatus');
            const lynxSubmitBtn = document.getElementById('lynxSubmitBtn');

            if (lynxForm && lynxFileInput && lynxPdfRowsInput && lynxPdfStatus && lynxSubmitBtn) {
                let pdfJsPromise = null;
                let lynxParsingPdf = false;
                const PDFJS_SRC = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/2.16.105/pdf.min.js';
                const PDFJS_WORKER = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/2.16.105/pdf.worker.min.js';

                const setLynxStatus = (message, isError = false) => {
                    if (!message) {
                        lynxPdfStatus.classList.add('hidden');
                        lynxPdfStatus.textContent = '';
                        return;
                    }
                    lynxPdfStatus.textContent = message;
                    lynxPdfStatus.classList.remove('hidden', 'text-emerald-300', 'text-amber-300', 'text-rose-300', 'border-rose-500/50', 'border-slate-700');
                    lynxPdfStatus.classList.add(isError ? 'text-rose-300' : 'text-emerald-300', isError ? 'border-rose-500/50' : 'border-slate-700');
                };

                const ensurePdfJs = () => {
                    if (window.pdfjsLib) {
                        window.pdfjsLib.GlobalWorkerOptions.workerSrc = PDFJS_WORKER;
                        return Promise.resolve(window.pdfjsLib);
                    }
                    if (!pdfJsPromise) {
                        pdfJsPromise = new Promise((resolve, reject) => {
                            const s = document.createElement('script');
                            s.src = PDFJS_SRC;
                            s.onload = () => {
                                if (!window.pdfjsLib) return reject(new Error('pdf.js gagal dimuat.'));
                                window.pdfjsLib.GlobalWorkerOptions.workerSrc = PDFJS_WORKER;
                                resolve(window.pdfjsLib);
                            };
                            s.onerror = () => reject(new Error('Gagal memuat library pdf.js dari CDN.'));
                            document.head.appendChild(s);
                        });
                    }
                    return pdfJsPromise;
                };

                const normHeader = (txt) => txt.toLowerCase().replace(/[^a-z0-9]/g, '');

                const extractLynxRowsFromPdf = async (file) => {
                    const pdfjsLib = await ensurePdfJs();
                    const buf = await file.arrayBuffer();
                    const pdf = await pdfjsLib.getDocument({ data: buf }).promise;
                    const allRows = [];
                    let activeCols = null;

                    for (let p = 1; p <= pdf.numPages; p++) {
                        const page = await pdf.getPage(p);
                        const content = await page.getTextContent();
                        const items = content.items
                            .map((it) => ({
                                str: (it.str || '').trim(),
                                x: it.transform ? it.transform[4] : 0,
                                y: it.transform ? it.transform[5] : 0,
                                w: it.width || 0
                            }))
                            .filter((it) => it.str !== '');

                        items.sort((a, b) => (Math.abs(b.y - a.y) > 3 ? b.y - a.y : a.x - b.x));

                        const lines = [];
                        for (const it of items) {
                            const last = lines[lines.length - 1];
                            if (last && Math.abs(last.y - it.y) <= 3.5) {
                                last.items.push(it);
                            } else {
                                lines.push({ y: it.y, items: [it] });
                            }
                        }

                        for (const line of lines) {
                            line.items.sort((a, b) => a.x - b.x);
                            const merged = [];
                            for (const it of line.items) {
                                const prev = merged[merged.length - 1];
                                // Jangan gabungkan teks yang berdekatan jika item berikutnya tepat dimulai di batas awal kolom berikutnya (mis. Name panjang menyentuh "Heat 1")
                                const crossesCol = prev && activeCols && activeCols.some((c) => c.x > prev.x + 15 && Math.abs(it.x - c.x) <= 8);
                                if (prev && !crossesCol && (it.x - (prev.x + prev.w)) < 2.2) {
                                    prev.str += it.str;
                                    prev.w = Math.max(prev.w, (it.x + it.w) - prev.x);
                                } else {
                                    merged.push({ ...it });
                                }
                            }
                            const tokens = merged.map((it) => ({
                                ...it,
                                center: it.x + it.w / 2,
                                key: normHeader(it.str)
                            }));

                            const hasPlace = tokens.some((t) => ['place', 'pos', 'rk', 'rank'].includes(t.key));
                            const hasTime = tokens.some((t) => ['time', 'result', 'waktu', 'mark', 'nettime'].includes(t.key));

                            if (hasPlace && hasTime) {
                                activeCols = tokens.slice().sort((a, b) => a.center - b.center);
                                allRows.push(activeCols.map((c) => c.str));
                                continue;
                            }

                            if (activeCols && activeCols.length >= 2) {
                                const row = new Array(activeCols.length).fill('');
                                for (const tok of tokens) {
                                    const useStartAnchor = tok.w > 45;
                                    const tokRef = useStartAnchor ? tok.x : tok.center;
                                    let bestIdx = 0;
                                    let bestDist = Infinity;
                                    for (let i = 0; i < activeCols.length; i++) {
                                        const colRef = useStartAnchor ? activeCols[i].x : activeCols[i].center;
                                        const dist = Math.abs(tokRef - colRef);
                                        if (dist < bestDist) {
                                            bestDist = dist;
                                            bestIdx = i;
                                        }
                                    }
                                    row[bestIdx] = row[bestIdx] ? `${row[bestIdx]} ${tok.str}` : tok.str;
                                }
                                if (row.some((cell) => cell !== '')) {
                                    allRows.push(row);
                                }
                            } else {
                                allRows.push(tokens.map((t) => t.str));
                            }
                        }
                    }
                    return allRows;
                };

                lynxFileInput.addEventListener('change', async () => {
                    lynxPdfRowsInput.value = '';
                    lynxSubmitBtn.disabled = false;
                    const file = lynxFileInput.files && lynxFileInput.files[0];
                    if (!file) {
                        setLynxStatus('');
                        return;
                    }
                    if (!file.name.toLowerCase().endsWith('.pdf')) {
                        setLynxStatus('');
                        return;
                    }

                    lynxParsingPdf = true;
                    lynxSubmitBtn.disabled = true;
                    setLynxStatus(`Membaca PDF "${file.name}"...`);

                    try {
                        const rows = await extractLynxRowsFromPdf(file);
                        if (!rows.length) {
                            setLynxStatus('PDF tidak berisi teks tabel FinishLynx yang bisa dibaca.', true);
                            return;
                        }
                        lynxPdfRowsInput.value = JSON.stringify(rows);
                        lynxSubmitBtn.disabled = false;
                        setLynxStatus(`PDF siap diproses: ${rows.length} baris tabel terdeteksi. Klik PROSES LYNX untuk melanjutkan.`);
                    } catch (err) {
                        setLynxStatus(`Gagal membaca PDF: ${err && err.message ? err.message : 'Error tidak diketahui'}`, true);
                    } finally {
                        lynxParsingPdf = false;
                    }
                });

                lynxForm.addEventListener('submit', (e) => {
                    const file = lynxFileInput.files && lynxFileInput.files[0];
                    if (!file || !file.name.toLowerCase().endsWith('.pdf')) return;
                    if (lynxParsingPdf || !lynxPdfRowsInput.value) {
                        e.preventDefault();
                        setLynxStatus(lynxParsingPdf ? 'Tunggu sebentar, PDF masih sedang dibaca...' : 'Data PDF belum terbaca. Silakan pilih ulang file PDF FinishLynx.', true);
                    }
                });
            }
        });
        </script>
        
        <?php else: ?>
            <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-16 text-center">
                <div class="text-6xl mb-4 opacity-30 grayscale">👥</div>
                <h3 class="text-lg font-black text-slate-400 uppercase tracking-widest">Belum Ada Seri / Peserta</h3>
                <p class="text-xs font-bold text-slate-300 mt-2">Lakukan Startlist/Seeding pada kelas ini terlebih dahulu.</p>
            </div>
        <?php endif; ?>

        <?php endif; ?>

        <?php else: ?>
            <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-16 text-center mt-12">
                <span class="text-6xl mb-4 block grayscale opacity-40">⚠️</span>
                <h3 class="text-xl font-black text-slate-400 uppercase tracking-widest mb-2">Tidak Ada Event Aktif</h3>
                <p class="text-sm font-bold text-slate-300">Silakan pilih event aktif melalui Dashboard terlebih dahulu.</p>
            </div>
        <?php endif; ?>

    </div>
</div>
