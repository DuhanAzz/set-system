<!-- HEADER -->
<div class="max-w-7xl mx-auto mb-6 flex flex-col lg:flex-row justify-between items-start lg:items-center gap-6 print:hidden">
    <div>
        <h1 class="text-4xl font-black uppercase tracking-tighter italic text-slate-900 leading-none">Global Race Book</h1>
        <p class="text-sm text-slate-500 font-bold uppercase tracking-widest mt-2">
            Pusat Kendali Cetak Buku & Auto-Seeding
        </p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="<?= getenv('APP_URL') ?>/roll/admin/export/referee" class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-black text-xs uppercase tracking-widest shadow-sm transition flex items-center gap-1.5">
            <span>⚖️</span> Rekap Atlet & Seri (Wasit)
        </a>
        <a href="<?= getenv('APP_URL') ?>/roll/admin/export/print_judge_sheets?mode=judge" target="_blank" class="px-4 py-2.5 bg-slate-800 hover:bg-slate-900 text-white rounded-xl font-black text-xs uppercase tracking-widest shadow-sm transition flex items-center gap-1.5">
            <span>⏱️</span> Blanko Juri
        </a>
    </div>
</div>

<div class="max-w-7xl mx-auto grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-6 flex items-center gap-5 shadow-sm">
        <div class="w-14 h-14 bg-indigo-50 text-indigo-600 rounded-xl flex items-center justify-center text-2xl shrink-0">👟</div>
        <div>
            <p class="text-3xl font-black text-slate-900"><?= number_format($totalPaidAthletes) ?></p>
            <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">Total Atlet Lunas</p>
        </div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-6 flex items-center gap-5 shadow-sm">
        <div class="w-14 h-14 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center text-2xl shrink-0">🏁</div>
        <div>
            <p class="text-3xl font-black text-slate-900"><?= number_format($totalClasses) ?></p>
            <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">Kelas Lomba Siap Di-generate</p>
        </div>
    </div>
</div>

<div class="max-w-7xl mx-auto">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden p-8">
        
        <?php if($totalPaidAthletes == 0): ?>
            <div class="py-10 opacity-50 text-center">
                <div class="text-5xl mb-4 grayscale">⚠️</div>
                <h3 class="font-black text-slate-400 uppercase tracking-widest text-lg">Belum Ada Atlet Terdaftar</h3>
                <p class="text-sm text-slate-400 mt-2">Pastikan peserta sudah mendaftar dan pembayaran telah diverifikasi.</p>
            </div>
        <?php else: ?>
            
            <div class="flex flex-col md:flex-row justify-between items-center gap-4 mb-6 border-b border-slate-100 pb-6">
                <div>
                    <h2 class="text-2xl font-black uppercase tracking-widest text-slate-800">Cetak Full Race Book</h2>
                    <p class="text-slate-500 font-bold uppercase text-[10px] mt-1">
                        Pilih konfigurasi halaman dan informasi yang ingin ditampilkan.
                    </p>
                </div>
                
                <?php if($hasGenerated): ?>
                    <div class="inline-flex items-center gap-2 bg-emerald-50 text-emerald-700 px-4 py-2 rounded-full border border-emerald-200 text-xs font-bold uppercase tracking-widest">
                        <span>✅</span> Race Book Sudah Di-generate
                    </div>
                <?php endif; ?>
            </div>

            <form method="POST" action="<?= getenv('APP_URL') ?>/roll/admin/pelotons/printFull" target="_blank" enctype="multipart/form-data" class="space-y-8">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <!-- Header Options -->
                    <div>
                        <h3 class="text-sm font-black uppercase tracking-widest bg-slate-100 p-3 rounded-lg mb-4 text-slate-700">Pengaturan Header</h3>
                        <div class="space-y-3">
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="checkbox" name="cfg_event_name" checked class="w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                <span class="text-sm font-bold text-slate-700">Tampilkan Nama Event</span>
                            </label>
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="checkbox" name="cfg_date" checked class="w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                <span class="text-sm font-bold text-slate-700">Tampilkan Tanggal Event</span>
                            </label>
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="checkbox" name="cfg_est_time" checked class="w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                <span class="text-sm font-bold text-slate-700">Tampilkan Estimasi Waktu</span>
                            </label>
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="checkbox" name="cfg_group" checked class="w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                <span class="text-sm font-bold text-slate-700">Tampilkan Kelompok Umur</span>
                            </label>
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="checkbox" name="cfg_gender" checked class="w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                <span class="text-sm font-bold text-slate-700">Tampilkan Gender</span>
                            </label>
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="checkbox" name="cfg_distance" checked class="w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                <span class="text-sm font-bold text-slate-700">Tampilkan Jarak Lomba</span>
                            </label>
                        </div>
                    </div>

                    <!-- Column Options -->
                    <div>
                        <h3 class="text-sm font-black uppercase tracking-widest bg-slate-100 p-3 rounded-lg mb-4 text-slate-700">Pengaturan Kolom Tabel</h3>
                        <div class="space-y-3">
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="checkbox" name="col_lane" checked class="w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                <span class="text-sm font-bold text-slate-700">Lane / Urut (Start Grid)</span>
                            </label>
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="checkbox" name="col_bib" checked class="w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                <span class="text-sm font-bold text-slate-700">No. BIB</span>
                            </label>
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="checkbox" name="col_nama" checked class="w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                <span class="text-sm font-bold text-slate-700">Nama Atlet</span>
                            </label>
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="checkbox" name="col_klub" checked class="w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                <span class="text-sm font-bold text-slate-700">Klub / Kontingen</span>
                            </label>
                        </div>
                    </div>
                </div>
                
                <div>
                    <h3 class="text-sm font-black uppercase tracking-widest bg-slate-100 p-3 rounded-lg mb-4 text-slate-700">Tambahan Halaman</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-2">Upload Custom Cover (Opsional)</label>
                            <input type="file" name="cover_image" accept="image/*" class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                        </div>
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <label class="block text-sm font-bold text-slate-700">Upload Gambar Jadwal (Opsional)</label>
                                <button type="button" onclick="quickGenerateTime(this)" class="inline-flex items-center gap-1 bg-amber-100 hover:bg-amber-200 text-amber-700 text-[10px] font-bold uppercase tracking-widest px-2 py-1 rounded-md transition-colors" title="Generate Waktu Perlombaan Otomatis">
                                    <span>⚡</span> Generate Waktu
                                </button>
                            </div>
                            <input type="file" name="schedule_image" accept="image/*" class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                            <label class="flex items-center gap-3 mt-3 cursor-pointer p-2.5 bg-slate-50 rounded-lg border border-slate-200 hover:bg-slate-100 transition-colors">
                                <input type="checkbox" name="show_schedule_auto" checked class="w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                <div>
                                    <span class="block text-sm font-bold text-slate-700">Tampilkan Susunan Acara (Order of Events)</span>
                                    <span class="block text-[10px] font-medium text-slate-500">Hapus centang untuk menyembunyikan halaman Susunan Acara pada PDF</span>
                                </div>
                            </label>
                            <label class="flex items-center gap-3 mt-2 cursor-pointer p-2.5 bg-slate-50 rounded-lg border border-slate-200 hover:bg-slate-100 transition-colors">
                                <input type="checkbox" name="show_schedule_time" checked class="w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                <div>
                                    <span class="block text-sm font-bold text-slate-700">Tampilkan Waktu pada Susunan Acara</span>
                                    <span class="block text-[10px] font-medium text-slate-500">Hapus centang untuk menyembunyikan kolom Pukul di Susunan Acara</span>
                                </div>
                            </label>
                            <div class="mt-2 p-2.5 bg-slate-50 rounded-lg border border-slate-200">
                                <label class="block text-sm font-bold text-slate-700 mb-1">Mode Tampilan Pemula (Jadwal &amp; Race Book)</label>
                                <select name="pemula_mode" class="w-full rounded-lg border-slate-300 text-xs font-bold text-slate-700">
                                    <option value="merged">🔗 Gabung Pemula (Blok per Jarak &amp; Gender)</option>
                                    <option value="split">✂️ Pisah Sesuai Jadwal (Per No. Lomba &amp; KU)</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row justify-end items-center gap-4 pt-6 border-t border-slate-100">
                    <!-- TOMBOL DOWNLOAD PDF -->
                    <button type="submit" <?= !$hasGenerated ? 'disabled' : '' ?> class="<?= $hasGenerated ? 'bg-indigo-600 hover:bg-indigo-700 shadow-lg hover:-translate-y-1' : 'bg-slate-200 text-slate-400 cursor-not-allowed pointer-events-none' ?> text-white font-black uppercase tracking-widest text-sm py-4 px-8 rounded-xl transition-all flex items-center gap-3">
                        <span class="text-xl">🖨️</span>
                        <span>Generate & Print PDF</span>
                    </button>
                </div>
                
                <?php if(!$hasGenerated): ?>
                    <p class="text-[10px] text-right text-red-500 mt-2 font-bold uppercase tracking-widest">
                        ⚠️ Generate Ulang Auto-Seeding (di bawah) terlebih dahulu untuk mengaktifkan tombol Cetak PDF
                    </p>
                <?php endif; ?>

            </form>
        <?php endif; ?>
    </div>
</div>

<?php if($eventId > 0 && !empty($groupedClasses)): ?>
<!-- ========================================== -->
<!-- BAGIAN GENERATE SERI PER KATEGORI -->
<!-- ========================================== -->
<div class="max-w-4xl mx-auto my-10 bg-white p-8 rounded-2xl shadow-xl print-hidden border border-slate-200">
    <div class="flex items-center justify-between border-b pb-4 mb-6">
        <div>
            <h2 class="text-xl font-black uppercase tracking-widest text-slate-800 flex items-center gap-2">
                <span>⚙️</span> Daftar Kelas & Generate Heat
            </h2>
            <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mt-1">Dikelompokkan berdasarkan kategori (Speed, Standard, Pemula)</p>
        </div>
        
        <div class="flex flex-wrap items-center gap-2">
            <a href="<?= getenv('APP_URL') ?>/roll/admin/events/classes?id=<?= $eventId ?>#raceReorderSection"
               class="bg-amber-50 hover:bg-amber-100 text-amber-800 font-bold uppercase tracking-widest text-[11px] py-3 px-4 rounded-xl border border-amber-200 transition-all shadow-sm flex items-center gap-1.5">
                <span class="text-sm">🔀</span>
                <span>Pindah Hari / Urutan</span>
            </a>
            <button type="button" onclick="document.getElementById('modalMerge').classList.remove('hidden')" class="bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold uppercase tracking-widest text-[11px] py-3 px-5 rounded-xl border border-indigo-200 transition-all shadow-sm flex items-center gap-2">
                <span class="text-sm">🔗</span>
                <span>Gabung Nomor Lomba</span>
            </button>
            <form id="formGenerateAuto" method="POST" action="<?= getenv('APP_URL') ?>/roll/admin/pelotons/generateAll" onsubmit="return confirm('⚡ GENERATE RACE BOOK\n\nProses ini akan menyusun daftar peserta untuk seluruh <?= $totalClasses ?> kelas lomba.\n\n• Kelas HEAT → Babak Kualifikasi (Acak Terdistribusi)\n• Kelas STARTING LIST → Daftar langsung final\n\n<?= $hasGenerated ? '⚠️ Data seeding sebelumnya akan DITIMPA!\n\n' : '' ?>Lanjutkan?')">
                <input type="hidden" name="round" value="Kualifikasi">
                <input type="hidden" name="algorithm" value="distributed">
                <input type="hidden" name="max_lanes" value="0">
                <button type="submit" class="bg-slate-800 hover:bg-slate-900 text-white font-bold uppercase tracking-widest text-[11px] py-3 px-5 rounded-xl transition-all shadow-md flex items-center gap-2">
                    <span class="text-sm">⚡</span>
                    <span>Generate Seluruh Heat</span>
                </button>
            </form>
        </div>
    </div>

    <div class="space-y-6">
        <?php foreach($groupedClasses as $category => $classes): ?>
            <div>
                <h3 class="text-sm font-black text-indigo-700 uppercase tracking-widest bg-indigo-50 px-4 py-2 rounded-lg mb-3 inline-block">
                    <?= htmlspecialchars($category) ?> (<?= count($classes) ?> Kelas)
                </h3>
                
                <div class="space-y-3 pl-2">
                    <?php foreach($classes as $rn => $clsGroup): 
                        $raceNum = str_pad($rn, 3, '0', STR_PAD_LEFT);
                        $genderLabel = implode(' & ', $clsGroup['genders']);
                        
                        // Deteksi default mekanisme (Pemula 300m disamakan dengan 300m kategori lain)
                        $isPemulaNon300 = (stripos($clsGroup['category_name'], 'Pemula') !== false && stripos($clsGroup['distance_name'], '300') === false);
                        $distNameRow = (string)($clsGroup['distance_name'] ?? '');
                        $isConfigurableRound = !$isPemulaNon300 && \App\Helpers\RollScheduleHelper::isConfigurableRoundClass($distNameRow);
                        $isRelayRow = $isConfigurableRound && \App\Helpers\RollScheduleHelper::isRelayClass($distNameRow);
                        $evCfg = $eventSchedConfig ?? \App\Helpers\RollScheduleHelper::defaultConfig();
                        $evRoundMode = $isRelayRow ? ($evCfg['relay_mode'] ?? 'direct_final') : ($evCfg['dtt_mode'] ?? 'direct_final');
                        $evRoundQuota = $isRelayRow ? (int)($evCfg['relay_final_quota'] ?? 4) : (int)($evCfg['dtt_final_quota'] ?? 8);
                        $rowPaidUnits = $isRelayRow ? (int)($clsGroup['total_teams'] ?? 0) : (int)$clsGroup['total_entries'];
                        $rowDefaultLanes = $isRelayRow ? 4 : 2;
                        $rowUnitLabel = $isRelayRow ? 'Tim' : 'atlet';
                        $resolvedRoundCfg = $isConfigurableRound ? \App\Helpers\RollScheduleHelper::resolveRoundModeConfig($clsGroup, $evCfg) : null;
                        if ($isPemulaNon300) {
                            $defaultMech = 'starting_list';
                        } else {
                            $defaultMech = \App\Roll\Controllers\Admin\RollPelotonController::getMechanism(
                                $distNameRow,
                                (string)$category,
                                [
                                    'class_info' => $clsGroup,
                                    'event_cfg'  => $evCfg,
                                    'paid_units' => $rowPaidUnits,
                                ]
                            )['mechanism'];
                        }
                        
                        $classIdsJson = htmlspecialchars(json_encode($clsGroup['classes']));
                    ?>
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-4 bg-slate-50 rounded-xl border border-slate-200 hover:bg-slate-100 transition-colors">
                            <div class="flex items-center gap-3">
                                <div class="<?= !empty($clsGroup['is_eksebisi']) ? 'bg-red-600' : 'bg-indigo-600' ?> text-white font-black text-sm px-3 py-1.5 rounded-lg shadow-sm">R<?= htmlspecialchars(str_pad($clsGroup['race_number'], 3, '0', STR_PAD_LEFT)) ?></div>
                                <div>
                                    <div class="text-sm font-black text-slate-800 uppercase tracking-widest">
                                        <?= htmlspecialchars($clsGroup['distance_name']) ?> - <?= htmlspecialchars($clsGroup['group_name']) ?> <?= $genderLabel ?>
                                        <?php if (!empty($clsGroup['is_eksebisi'])): ?>
                                            <span class="ml-2 bg-red-100 text-red-600 px-2 py-0.5 rounded font-black text-[9px] uppercase tracking-widest border border-red-200">Eksebisi</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mt-0.5 flex flex-wrap items-center gap-2">
                                        <span class="bg-slate-200 text-slate-600 px-1.5 py-0.5 rounded">
                                            Total: <?= (int)$clsGroup['total_entries'] ?> Atlet 
                                            <?php if((int)$clsGroup['total_pa'] > 0 || (int)$clsGroup['total_pi'] > 0): ?>
                                                (Pa: <?= (int)$clsGroup['total_pa'] ?>, Pi: <?= (int)$clsGroup['total_pi'] ?>)
                                            <?php endif; ?>
                                            <?php if($isRelayRow && $rowPaidUnits > 0): ?>
                                                • <?= $rowPaidUnits ?> Tim
                                            <?php endif; ?>
                                        </span>
                                        <?php if ($isConfigurableRound): ?>
                                            <span class="dtt-status-badge px-1.5 py-0.5 rounded <?= ($defaultMech === 'heat') ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-700' ?>">
                                                <?= ($defaultMech === 'heat') ? '🔥 Penyisihan → Final (Top ' . (int)$resolvedRoundCfg['final_quota'] . ($isRelayRow ? ' Tim' : '') . ')' : '🏁 Langsung Final' ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <form class="flex flex-wrap items-center gap-2 form-generate-single"
                                  data-class-ids="<?= $classIdsJson ?>"
                                  data-is-dtt="<?= $isConfigurableRound ? '1' : '0' ?>"
                                  data-paid-entries="<?= $rowPaidUnits ?>"
                                  data-default-lanes="<?= $rowDefaultLanes ?>"
                                  data-unit-label="<?= $isRelayRow ? ' Tim' : '' ?>"
                                  data-ev-dtt-mode="<?= htmlspecialchars((string)$evRoundMode) ?>"
                                  data-ev-dtt-quota="<?= $evRoundQuota ?>">
                                <?php if ($isConfigurableRound):
                                    $clsDttMode = (string)($clsGroup['dtt_mode'] ?? '');
                                    $clsDttQuota = (int)($clsGroup['dtt_final_quota'] ?? 0);
                                    $showQuotaInput = ($resolvedRoundCfg['mode'] === 'preliminary_final');
                                ?>
                                <div class="flex items-center gap-1.5 bg-amber-50 border border-amber-200 rounded-lg px-2 py-1">
                                    <select name="dtt_mode" class="dtt-mode-select bg-transparent border-0 text-[11px] font-black text-amber-900 py-0.5 pl-0 pr-5 focus:ring-0" title="Mode babak untuk kelas ini">
                                        <option value="" <?= $clsDttMode === '' ? 'selected' : '' ?>>⚙️ Ikut Event (<?= $evRoundMode === 'preliminary_final' ? 'Penyisihan' : 'Final' ?>)</option>
                                        <option value="direct_final" <?= $clsDttMode === 'direct_final' ? 'selected' : '' ?>>🏁 Langsung Final</option>
                                        <option value="preliminary_final" <?= $clsDttMode === 'preliminary_final' ? 'selected' : '' ?>>🔥 Ada Penyisihan → Final</option>
                                    </select>
                                    <div class="dtt-quota-wrap flex items-center gap-1 <?= $showQuotaInput ? '' : 'hidden' ?>">
                                        <span class="text-[10px] font-bold text-amber-800">Top</span>
                                        <input type="number" name="dtt_final_quota" min="2" max="<?= $isRelayRow ? 16 : 32 ?>"
                                               value="<?= $clsDttQuota > 0 ? $clsDttQuota : $evRoundQuota ?>"
                                               class="dtt-quota-input w-12 border-amber-300 rounded text-[11px] font-black text-amber-900 py-0.5 px-1 text-center focus:ring-amber-500"
                                               title="Jumlah <?= $rowUnitLabel ?> lolos ke Final">
                                    </div>
                                </div>
                                <?php endif; ?>
                                <div class="flex flex-col gap-1">
                                    <select name="override_mechanism" class="mech-select border-slate-300 rounded-lg text-xs font-bold text-slate-700 py-1.5 pl-2 pr-6 focus:ring-indigo-500">
                                        <option value="heat" <?= $defaultMech === 'heat' ? 'selected' : '' ?>>🔥 Heat</option>
                                        <option value="starting_list" <?= $defaultMech === 'starting_list' ? 'selected' : '' ?>>📋 Starting List</option>
                                    </select>
                                </div>
                                <div class="flex flex-col gap-1 w-16 input-max-lanes <?= $defaultMech === 'starting_list' ? 'hidden' : '' ?>">
                                    <input type="number" name="max_lanes" value="<?= (int)$clsGroup['max_lanes'] ?>" min="1" max="50" class="border-slate-300 rounded-lg text-xs font-bold text-slate-700 py-1.5 px-2 text-center focus:ring-indigo-500" title="Max Peserta per Heat">
                                </div>
                                <button type="submit" class="btn-generate-single bg-indigo-100 hover:bg-indigo-200 text-indigo-700 p-2 rounded-lg transition-colors flex items-center gap-1" title="Generate Heat Kelas Ini">
                                    <span class="text-sm">⚡</span>
                                    <span class="text-xs font-bold uppercase tracking-widest hidden sm:inline">Gen</span>
                                </button>
                                <?php if (count($clsGroup['classes']) == 1): ?>
                                    <a href="<?= getenv('APP_URL') ?>/roll/admin/pelotons/detail?class_id=<?= $clsGroup['classes'][0] ?>" target="_blank" class="bg-emerald-100 hover:bg-emerald-200 text-emerald-700 p-2 rounded-lg transition-colors flex items-center gap-1" title="Lihat Detail Seri">
                                        <span class="text-sm">👁️</span>
                                        <span class="text-xs font-bold uppercase tracking-widest hidden sm:inline">View</span>
                                    </a>
                                <?php else: ?>
                                    <div class="flex items-center gap-1">
                                    <?php foreach($clsGroup['classes'] as $idx => $cId): 
                                        $label = $clsGroup['class_genders'][$cId] ?? (($idx == 0) ? 'Pa' : 'Pi');
                                    ?>
                                        <a href="<?= getenv('APP_URL') ?>/roll/admin/pelotons/detail?class_id=<?= $cId ?>" target="_blank" class="bg-emerald-100 hover:bg-emerald-200 text-emerald-700 p-2 rounded-lg transition-colors flex items-center gap-1" title="Lihat Detail <?= $label ?>">
                                            <span class="text-sm">👁️</span>
                                            <span class="text-[10px] font-bold uppercase tracking-widest hidden sm:inline"><?= $label ?></span>
                                        </a>
                                    <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<?php if ($eventId > 0 && !empty($scheduleByDay)): ?>
<div class="max-w-7xl mx-auto">
    <?php include __DIR__ . '/../partials/schedule_calculator_panel.php'; ?>
</div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Toggle Max Lanes input visibility
    document.querySelectorAll('.mech-select').forEach(select => {
        select.addEventListener('change', function() {
            const form = this.closest('form');
            const maxLanesContainer = form.querySelector('.input-max-lanes');
            if(this.value === 'heat') {
                maxLanesContainer.classList.remove('hidden');
            } else {
                maxLanesContainer.classList.add('hidden');
            }
        });
    });

    // Save and Restore Checkbox state for Print Configuration
    const printCheckboxes = document.querySelectorAll('input[type="checkbox"][name^="cfg_"], input[type="checkbox"][name^="col_"], input[type="checkbox"][name^="show_schedule_"]');
    printCheckboxes.forEach(cb => {
        // Restore from localStorage
        const saved = localStorage.getItem('roll_print_config_' + cb.name);
        if (saved !== null) {
            cb.checked = (saved === 'true');
        }
        // Save on change
        cb.addEventListener('change', function() {
            localStorage.setItem('roll_print_config_' + this.name, this.checked);
        });
    });

    // Handle AJAX form submission for single class generation and State Preservation
    document.querySelectorAll('.form-generate-single').forEach(form => {
        const classIds = form.getAttribute('data-class-ids');
        const isDtt = form.getAttribute('data-is-dtt') === '1';
        const mechSelect = form.querySelector('.mech-select');
        const lanesInput = form.querySelector('input[name="max_lanes"]');
        const dttSelect = form.querySelector('.dtt-mode-select');
        const dttQuotaInput = form.querySelector('.dtt-quota-input');
        const dttQuotaWrap = form.querySelector('.dtt-quota-wrap');
        const defaultLanes = form.getAttribute('data-default-lanes') || '2';
        const unitLabel = form.getAttribute('data-unit-label') || '';
        const badge = form.closest('.flex-col, .sm\\:flex-row')?.parentElement?.querySelector('.dtt-status-badge')
            || form.parentElement?.querySelector('.dtt-status-badge');

        if (isDtt) {
            // Untuk DTT/Relay, DB/config event menjadi sumber kebenaran agar Generate All selaras
            localStorage.setItem('roll_mech_' + classIds, mechSelect.value);
            localStorage.setItem('roll_lanes_' + classIds, lanesInput.value || defaultLanes);
        } else {
            // Restore state non-DTT
            const savedMech = localStorage.getItem('roll_mech_' + classIds);
            if (savedMech) {
                mechSelect.value = savedMech;
                mechSelect.dispatchEvent(new Event('change'));
            }
            const savedLanes = localStorage.getItem('roll_lanes_' + classIds);
            if (savedLanes) {
                lanesInput.value = savedLanes;
            }
        }

        if (dttSelect) {
            const syncDttSetting = async () => {
                const rawMode = dttSelect.value;
                const effMode = rawMode || (form.getAttribute('data-ev-dtt-mode') || 'direct_final');
                const maxCap = parseInt(dttQuotaInput?.max || '32', 10) || 32;
                const quotaVal = Math.max(2, Math.min(maxCap, parseInt(dttQuotaInput?.value || form.getAttribute('data-ev-dtt-quota') || '8', 10) || 8));
                const paidEntries = parseInt(form.getAttribute('data-paid-entries') || '0', 10) || 0;
                const willBePrelim = (effMode === 'preliminary_final') && (paidEntries === 0 || paidEntries > quotaVal);

                if (dttQuotaWrap) {
                    dttQuotaWrap.classList.toggle('hidden', effMode !== 'preliminary_final');
                }
                mechSelect.value = willBePrelim ? 'heat' : 'starting_list';
                if (willBePrelim) {
                    lanesInput.value = defaultLanes;
                }
                mechSelect.dispatchEvent(new Event('change'));
                localStorage.setItem('roll_mech_' + classIds, mechSelect.value);
                localStorage.setItem('roll_lanes_' + classIds, lanesInput.value || defaultLanes);

                if (badge) {
                    badge.className = 'dtt-status-badge px-1.5 py-0.5 rounded ' + (willBePrelim ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-700');
                    badge.textContent = willBePrelim
                        ? `🔥 Penyisihan → Final (Top ${quotaVal}${unitLabel})`
                        : (effMode === 'preliminary_final' && paidEntries > 0 && paidEntries <= quotaVal
                            ? `🏁 Langsung Final (≤ ${quotaVal}${unitLabel || ' atlet'})`
                            : '🏁 Langsung Final');
                }

                try {
                    const fd = new FormData();
                    fd.append('class_ids', classIds);
                    fd.append('dtt_mode', rawMode);
                    fd.append('dtt_final_quota', rawMode === 'direct_final' ? '' : String(quotaVal));
                    await fetch('<?= getenv('APP_URL') ?>/roll/admin/pelotons/save_dtt_setting', { method: 'POST', body: fd });
                } catch (err) {
                    console.error('Gagal menyimpan pengaturan DTT:', err);
                }
            };

            dttSelect.addEventListener('change', syncDttSetting);
            if (dttQuotaInput) {
                dttQuotaInput.addEventListener('change', syncDttSetting);
            }
        }
        
        // Save state on change
        if (mechSelect) {
            mechSelect.addEventListener('change', function() {
                localStorage.setItem('roll_mech_' + classIds, this.value);
            });
        }
        if (lanesInput) {
            lanesInput.addEventListener('change', function() {
                localStorage.setItem('roll_lanes_' + classIds, this.value);
            });
        }
    });

    // Intercept formGenerateAuto to save all current states before submitting
    const formAuto = document.getElementById('formGenerateAuto');
    if (formAuto) {
        formAuto.addEventListener('submit', function() {
            document.querySelectorAll('.form-generate-single').forEach(form => {
                const classIds = form.getAttribute('data-class-ids');
                const mechSelect = form.querySelector('.mech-select');
                const lanesInput = form.querySelector('input[name="max_lanes"]');
                if (mechSelect) localStorage.setItem('roll_mech_' + classIds, mechSelect.value);
                if (lanesInput) localStorage.setItem('roll_lanes_' + classIds, lanesInput.value);
            });
        });
    }

    // Handle AJAX form submission for single class generation and State Preservation
    document.querySelectorAll('.form-generate-single').forEach(form => {
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const classIds = JSON.parse(this.dataset.classIds || '[]');
            const mechanism = this.querySelector('[name="override_mechanism"]').value;
            const maxLanes = this.querySelector('[name="max_lanes"]').value;
            
            const btn = this.querySelector('.btn-generate-single');
            const originalHtml = btn.innerHTML;
            
            btn.innerHTML = '<span class="text-xs font-bold">⏳</span>';
            btn.disabled = true;
            
            try {
                // Eksekusi semua class_id sekaligus menggunakan Promise.all
                const promises = classIds.map(classId => 
                    fetch(`<?= getenv('APP_URL') ?>/roll/admin/pelotons/process?class_id=${classId}&round=Kualifikasi&algorithm=distributed&max_lanes=${maxLanes}&override_mechanism=${mechanism}`)
                    .then(res => res.json())
                );
                
                const results = await Promise.all(promises);
                const allSuccess = results.every(data => data.success);
                
                if (allSuccess) {
                    btn.classList.remove('bg-indigo-100', 'text-indigo-700');
                    btn.classList.add('bg-emerald-500', 'text-white');
                    btn.innerHTML = '<span class="text-xs font-bold">✅</span>';
                    setTimeout(() => {
                        btn.innerHTML = originalHtml;
                        btn.classList.add('bg-indigo-100', 'text-indigo-700');
                        btn.classList.remove('bg-emerald-500', 'text-white');
                        btn.disabled = false;
                    }, 2000);
                } else {
                    const errorMessages = results.filter(d => !d.success).map(d => d.message).join(', ');
                    alert('Gagal: ' + errorMessages);
                    btn.innerHTML = originalHtml;
                    btn.disabled = false;
                }
            } catch (err) {
                console.error(err);
                alert('Terjadi kesalahan jaringan saat memproses.');
                btn.innerHTML = originalHtml;
                btn.disabled = false;
            }
        });
    });

    // ----------------------------------------------------------------------
    // STATE PERSISTENCE (Menyimpan form ke localStorage agar tidak reset)
    // ----------------------------------------------------------------------
    const STORAGE_KEY = 'global_racebook_state';
    let savedState = JSON.parse(localStorage.getItem(STORAGE_KEY) || '{}');

    // Restore state
    // 1. Checkboxes & Select for Print PDF
    document.querySelectorAll('input[type="checkbox"]').forEach(cb => {
        if(savedState[cb.name] !== undefined) {
            cb.checked = savedState[cb.name];
        }
        cb.addEventListener('change', () => {
            savedState[cb.name] = cb.checked;
            localStorage.setItem(STORAGE_KEY, JSON.stringify(savedState));
        });
    });
    const pemulaModeSelect = document.querySelector('select[name="pemula_mode"]');
    if (pemulaModeSelect) {
        if (savedState['pemula_mode']) {
            pemulaModeSelect.value = savedState['pemula_mode'];
        }
        pemulaModeSelect.addEventListener('change', () => {
            savedState['pemula_mode'] = pemulaModeSelect.value;
            localStorage.setItem(STORAGE_KEY, JSON.stringify(savedState));
        });
    }

    // 2. Select and Input for Class Generation
    document.querySelectorAll('.form-generate-single').forEach((form, index) => {
        const mechSelect = form.querySelector('[name="override_mechanism"]');
        const maxLanesInput = form.querySelector('[name="max_lanes"]');
        
        // Buat ID unik berdasarkan raceNum / dataset
        const uniqueId = form.dataset.classIds; 
        
        if (savedState['mech_' + uniqueId]) {
            mechSelect.value = savedState['mech_' + uniqueId];
            // Trigger change untuk toggle visibility maxLanes
            mechSelect.dispatchEvent(new Event('change'));
        }
        
        if (savedState['maxlanes_' + uniqueId]) {
            maxLanesInput.value = savedState['maxlanes_' + uniqueId];
        }

        mechSelect.addEventListener('change', () => {
            savedState['mech_' + uniqueId] = mechSelect.value;
            localStorage.setItem(STORAGE_KEY, JSON.stringify(savedState));
        });

        maxLanesInput.addEventListener('input', () => {
            savedState['maxlanes_' + uniqueId] = maxLanesInput.value;
            localStorage.setItem(STORAGE_KEY, JSON.stringify(savedState));
        });
    });
});
async function quickGenerateTime(btn) {
    if (!confirm("Kalkulasi jadwal waktu akan memperhitungkan penyisihan, babak lanjutan (QF/SF/Final), buffer, dan verifikasi hasil. Lanjutkan?")) return;
    const originalText = btn.innerHTML;
    btn.innerHTML = '<span class="animate-spin inline-block">⏳</span> Generating...';
    btn.disabled = true;

    try {
        const formData = typeof window.buildScheduleCalcFormData === 'function'
            ? window.buildScheduleCalcFormData(false)
            : new FormData();

        const res = await fetch(`<?= getenv('APP_URL') ?>/roll/admin/events/generate_schedule_time`, {
            method: 'POST',
            body: formData
        });
        const json = await res.json();
        
        if (json.success) {
            alert('Berhasil: ' + (json.message || 'Waktu perlombaan berhasil digenerate.'));
            location.reload();
        } else {
            alert('Gagal: ' + (json.message || 'Gagal mengenerate waktu'));
            btn.innerHTML = originalText;
            btn.disabled = false;
        }
    } catch (e) {
        alert('Gagal: Terjadi kesalahan pada saat memproses response dari server.');
        btn.innerHTML = originalText;
        btn.disabled = false;
    }
}
</script>

<!-- MODAL MERGE CLASSES -->
<div id="modalMerge" class="fixed inset-0 z-[100] hidden">
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" onclick="document.getElementById('modalMerge').classList.add('hidden')"></div>
    <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-full max-w-2xl bg-white rounded-3xl shadow-2xl overflow-hidden border border-slate-200 flex flex-col max-h-[90vh]">
        <div class="p-6 bg-slate-50 border-b border-slate-200 flex justify-between items-center shrink-0">
            <div>
                <h3 class="text-lg font-black uppercase tracking-widest text-slate-800">🔗 Gabung Nomor Lomba (Hard Merge)</h3>
                <p class="text-xs text-slate-500 font-bold mt-1">Peserta akan dipindahkan permanen ke Kelas Target.</p>
            </div>
            <button type="button" onclick="document.getElementById('modalMerge').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 text-2xl font-bold">&times;</button>
        </div>
        <div class="p-6 overflow-y-auto">
            <form method="POST" action="<?= getenv('APP_URL') ?>/roll/admin/pelotons/merge_classes">
                <div class="mb-4">
                    <label class="block text-[10px] font-black text-slate-500 uppercase tracking-widest mb-2">Kelas Target (Tujuan)</label>
                    <select name="target_class_id" required class="w-full border-slate-200 rounded-xl shadow-sm text-sm focus:ring-indigo-500 focus:border-indigo-500 font-bold text-slate-700">
                        <option value="">-- Pilih Kelas Target --</option>
                        <?php foreach($allClasses as $c): ?>
                            <option value="<?= $c['class_id'] ?>">
                                <?= htmlspecialchars(($c['custom_name'] ?: $c['group_name']) . ' - ' . $c['gender'] . ' - ' . $c['distance_name'] . ' (' . ($c['roller_name'] ?: 'Eksebisi') . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="mb-4">
                    <label class="block text-[10px] font-black text-slate-500 uppercase tracking-widest mb-2">Kelas Asal (Yang Akan Digabung & Dihapus)</label>
                    <div class="max-h-48 overflow-y-auto border border-slate-200 rounded-xl p-3 bg-slate-50 space-y-2">
                        <?php foreach($allClasses as $c): ?>
                            <label class="flex items-center gap-3 cursor-pointer p-2 hover:bg-white rounded-lg transition">
                                <input type="checkbox" name="source_class_ids[]" value="<?= $c['class_id'] ?>" class="w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                <span class="text-xs font-bold text-slate-700">
                                    <?= htmlspecialchars(($c['custom_name'] ?: $c['group_name']) . ' - ' . $c['gender'] . ' - ' . $c['distance_name'] . ' (' . ($c['roller_name'] ?: 'Eksebisi') . ')') ?>
                                    <span class="text-[9px] text-slate-400 ml-1">(<?= $c['total_entries'] ?> Atlet)</span>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="mb-6">
                    <label class="block text-[10px] font-black text-slate-500 uppercase tracking-widest mb-2">Nama Kelompok Umur Baru (Kustom)</label>
                    <input type="text" name="custom_name" required placeholder="Contoh: SENIOR, JUNIOR" class="w-full border-slate-200 rounded-xl shadow-sm text-sm focus:ring-indigo-500 focus:border-indigo-500 font-bold text-slate-800 uppercase">
                    <p class="text-[9px] text-slate-400 font-bold mt-1">Ini akan menggantikan nama Kelompok Umur (misal 'JUNIOR' menjadi 'SENIOR, JUNIOR') di buku hasil.</p>
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-slate-100 mb-6">
                    <button type="button" onclick="document.getElementById('modalMerge').classList.add('hidden')" class="px-5 py-3 rounded-xl font-black text-xs uppercase tracking-widest text-slate-500 hover:bg-slate-100 transition">Tutup</button>
                    <button type="submit" onclick="return confirm('Yakin ingin menggabungkan? Semua entri dari Kelas Asal akan dipindahkan permanen ke Kelas Target, dan Kelas Asal akan dihapus.')" class="px-5 py-3 rounded-xl font-black text-xs uppercase tracking-widest bg-indigo-600 text-white shadow-lg hover:bg-indigo-700 transition">Proses Penggabungan</button>
                </div>
            </form>

            <!-- DAFTAR KELAS YANG SUDAH DIGABUNG / DIUBAH NAMANYA -->
            <?php
            $customClasses = array_filter($allClasses, function($c) {
                return !empty($c['custom_name']);
            });
            ?>
            <?php if(!empty($customClasses)): ?>
                <div class="mt-8 border-t-2 border-dashed border-slate-200 pt-6">
                    <h4 class="text-[11px] font-black uppercase tracking-widest text-slate-800 mb-4 flex items-center gap-2">
                        <span class="text-indigo-500">📝</span> Kelola Kelas Kustom (Hasil Gabungan)
                    </h4>
                    <div class="space-y-3">
                        <?php foreach($customClasses as $cc): ?>
                            <div class="bg-white border border-slate-200 rounded-xl p-4 flex flex-col md:flex-row justify-between items-start md:items-center gap-4 shadow-sm">
                                <div>
                                    <h5 class="text-xs font-black text-slate-900"><?= htmlspecialchars($cc['custom_name']) ?></h5>
                                    <p class="text-[9px] text-slate-500 font-bold mt-1">Asli: <?= htmlspecialchars($cc['group_name']) ?> - <?= htmlspecialchars($cc['gender']) ?> - <?= htmlspecialchars($cc['distance_name']) ?></p>
                                </div>
                                <div class="flex gap-2 w-full md:w-auto mt-2 md:mt-0">
                                    <form method="POST" action="<?= getenv('APP_URL') ?>/roll/admin/pelotons/update_custom_name" class="flex gap-2 w-full md:w-auto">
                                        <input type="hidden" name="class_id" value="<?= $cc['class_id'] ?>">
                                        <input type="hidden" name="action" value="edit">
                                        <input type="text" name="custom_name" value="<?= htmlspecialchars($cc['custom_name']) ?>" required class="w-full md:w-48 text-xs border-slate-200 rounded-lg py-1 px-2 focus:border-indigo-500 focus:ring-indigo-500 font-bold text-slate-700 uppercase">
                                        <button type="submit" class="bg-indigo-50 hover:bg-indigo-600 hover:text-white text-indigo-600 font-bold text-[9px] uppercase tracking-widest px-3 py-1 rounded-lg transition shrink-0">Simpan</button>
                                    </form>
                                    <form method="POST" action="<?= getenv('APP_URL') ?>/roll/admin/pelotons/update_custom_name" onsubmit="return confirm('Yakin ingin mereset ke nama asli? (PERHATIAN: Atlet yang sudah dipindah TIDAK akan otomatis kembali ke kelas asalnya karena ini Hard Merge)')">
                                        <input type="hidden" name="class_id" value="<?= $cc['class_id'] ?>">
                                        <input type="hidden" name="action" value="reset">
                                        <button type="submit" class="bg-red-50 hover:bg-red-600 hover:text-white text-red-600 font-bold text-[9px] uppercase tracking-widest px-3 py-2 rounded-lg transition shrink-0" title="Reset Nama">✕</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>