<?php if(isset($_SESSION['flash_message'])): ?>
    <div class="max-w-5xl mx-auto mb-4 bg-<?= $_SESSION['flash_type'] == 'success' ? 'emerald' : 'red' ?>-100 border border-<?= $_SESSION['flash_type'] == 'success' ? 'emerald' : 'red' ?>-400 text-<?= $_SESSION['flash_type'] == 'success' ? 'emerald' : 'red' ?>-800 px-4 py-3 rounded-lg flex items-center gap-2 shadow-sm">
        <span><?= $_SESSION['flash_type'] == 'success' ? '✅' : '❌' ?></span> <strong><?= $_SESSION['flash_message'] ?></strong>
        <?php unset($_SESSION['flash_message'], $_SESSION['flash_type']); ?>
    </div>
<?php endif; ?>

<div class="max-w-5xl mx-auto">
    <div class="mb-8 flex flex-col lg:flex-row lg:items-end justify-between gap-6 border-b border-slate-200 pb-6">
        <div>
            <h1 class="text-3xl font-black text-slate-800 uppercase italic tracking-tighter">Publikasi Live Result</h1>
            <p class="text-sm text-slate-500 font-bold mt-1">Kelola dokumen dan Live Result untuk pengguna.</p>
        </div>
        
        <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4 w-full lg:w-auto">
            <?php if ($eventId > 0): ?>
            <a href="<?= getenv('APP_URL') ?>/roll/liveresult/<?= $eventId ?>" target="_blank" class="bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl px-4 py-2 shadow-sm flex items-center justify-center gap-2 w-full sm:w-auto h-[42px] mt-auto transition-colors font-bold text-sm">
                <span>👁️</span> Lihat Live Result
            </a>
            <div class="bg-white border border-slate-200 rounded-xl px-4 py-2 shadow-sm flex items-center justify-between gap-4 w-full sm:w-auto h-[42px] mt-auto">
                <span class="text-[10px] font-black text-slate-500 uppercase tracking-wider">Publikasikan Hasil?</span>
                <label class="inline-flex items-center cursor-pointer">
                    <input type="checkbox" class="sr-only peer" onchange="toggleEventPublish(this, <?= $eventId ?>)" <?= (isset($eventInfo['is_result_published']) && $eventInfo['is_result_published'] == 1) ? 'checked' : '' ?>>
                    <div class="relative w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-500 shadow-inner"></div>
                </label>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="mb-4">
        <!-- Cover Result Book -->
        <div class="bg-indigo-50 p-5 rounded-2xl shadow-sm border border-indigo-100 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="text-3xl">📖</div>
                <div>
                    <div class="text-[10px] font-black text-indigo-400 uppercase tracking-widest mb-1">DOKUMEN</div>
                    <div class="font-black text-indigo-900 text-base">Cover Result Book</div>
                    <p class="text-xs text-indigo-600/70 font-medium mt-1 max-w-xl">Unggah file Cover untuk halaman pertama Result Book. Dapat berupa gambar (JPG/PNG) atau dokumen PDF.</p>
                </div>
            </div>
            <div class="flex flex-col sm:flex-row gap-2 w-full md:w-auto shrink-0">
                <?php if (!empty($eventInfo['cover_pdf'])): ?>
                    <div class="flex gap-1.5 w-full md:w-auto">
                        <button type="button" onclick="deleteEventPdf(<?= $eventId ?>, 'cover_result')" class="px-3 py-2 bg-red-100 text-red-600 border border-red-200 text-xs font-bold rounded-lg hover:bg-red-200 transition-colors text-center" title="Hapus Cover">🗑️</button>
                        <a href="<?= getenv('APP_URL') ?>/uploads/results/<?= htmlspecialchars($eventInfo['cover_pdf']) ?>" target="_blank" class="px-5 py-2 bg-indigo-600 text-white text-xs font-bold rounded-lg hover:bg-indigo-700 transition-colors text-center flex items-center justify-center">Lihat Cover</a>
                    </div>
                <?php endif; ?>
                <input type="file" id="pdf_cover_result" class="hidden" accept="image/*,.pdf" onchange="uploadEventPdf(this, <?= $eventId ?>, 'cover_result')">
                <button type="button" onclick="document.getElementById('pdf_cover_result').click()" class="w-full md:w-auto px-5 py-2 bg-indigo-100 text-indigo-700 border border-indigo-200 hover:bg-indigo-200 hover:border-indigo-300 text-xs font-bold rounded-lg transition-colors whitespace-nowrap">
                    <?= !empty($eventInfo['cover_pdf']) ? 'Ganti Cover' : 'Unggah Cover' ?>
                </button>
            </div>
        </div>
    </div>

    <div class="mb-8 grid grid-cols-1 md:grid-cols-2 gap-4">

        <!-- Rekap Medali Klub -->
        <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200 flex flex-col xl:flex-row items-start xl:items-center justify-between gap-4">
            <div>
                <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest mb-1">REKAPITULASI</div>
                <div class="font-black text-slate-800 text-sm">🏆 Juara Umum (Klub)</div>
            </div>
            <div class="flex flex-col sm:flex-row gap-2 w-full xl:w-auto">
                <?php if (!empty($eventInfo['medal_tally_pdf'])): ?>
                    <div class="flex gap-1.5 w-full xl:w-48">
                        <button type="button" onclick="deleteEventPdf(<?= $eventId ?>, 'medal_tally')" class="flex-1 px-2 py-2 bg-red-50 text-red-600 border border-red-200 text-[10px] font-bold rounded-lg hover:bg-red-100 transition-colors text-center" title="Hapus PDF">🗑️</button>
                        <a href="<?= getenv('APP_URL') ?>/uploads/results/<?= htmlspecialchars($eventInfo['medal_tally_pdf']) ?>" target="_blank" class="flex-[3] px-2 py-2 bg-blue-50 text-blue-600 border border-blue-200 text-[10px] font-bold rounded-lg hover:bg-blue-100 transition-colors text-center flex items-center justify-center">Lihat PDF</a>
                    </div>
                <?php endif; ?>
                <input type="file" id="pdf_medal_tally" class="hidden" accept=".pdf" onchange="uploadEventPdf(this, <?= $eventId ?>, 'medal_tally')">
                <button type="button" onclick="document.getElementById('pdf_medal_tally').click()" class="w-full xl:w-32 px-3 py-2 bg-slate-800 hover:bg-slate-900 text-white text-[10px] font-bold rounded-lg transition-colors shadow-sm whitespace-nowrap">
                    <?= !empty($eventInfo['medal_tally_pdf']) ? 'Ganti PDF' : 'Unggah PDF' ?>
                </button>
            </div>
        </div>
        
        <!-- Rekap Pesepatu Roda Terbaik -->
        <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200 flex flex-col xl:flex-row items-start xl:items-center justify-between gap-4">
            <div>
                <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest mb-1">REKAPITULASI</div>
                <div class="font-black text-slate-800 text-sm">🛼 Pesepatu Roda Terbaik</div>
            </div>
            <div class="flex flex-col sm:flex-row gap-2 w-full xl:w-auto">
                <?php if (!empty($eventInfo['best_skater_pdf'])): ?>
                    <div class="flex gap-1.5 w-full xl:w-48">
                        <button type="button" onclick="deleteEventPdf(<?= $eventId ?>, 'best_skater')" class="flex-1 px-2 py-2 bg-red-50 text-red-600 border border-red-200 text-[10px] font-bold rounded-lg hover:bg-red-100 transition-colors text-center" title="Hapus PDF">🗑️</button>
                        <a href="<?= getenv('APP_URL') ?>/uploads/results/<?= htmlspecialchars($eventInfo['best_skater_pdf']) ?>" target="_blank" class="flex-[3] px-2 py-2 bg-blue-50 text-blue-600 border border-blue-200 text-[10px] font-bold rounded-lg hover:bg-blue-100 transition-colors text-center flex items-center justify-center">Lihat PDF</a>
                    </div>
                <?php endif; ?>
                <input type="file" id="pdf_best_skater" class="hidden" accept=".pdf" onchange="uploadEventPdf(this, <?= $eventId ?>, 'best_skater')">
                <button type="button" onclick="document.getElementById('pdf_best_skater').click()" class="w-full xl:w-32 px-3 py-2 bg-slate-800 hover:bg-slate-900 text-white text-[10px] font-bold rounded-lg transition-colors shadow-sm whitespace-nowrap">
                    <?= !empty($eventInfo['best_skater_pdf']) ? 'Ganti PDF' : 'Unggah PDF' ?>
                </button>
            </div>
        </div>
        

    </div>

    <?php if(empty($classes)): ?>
        <div class="bg-white p-12 text-center rounded-[2rem] shadow-sm border border-slate-200 border-dashed">
            <span class="text-5xl block mb-4 opacity-50">📋</span>
            <h3 class="text-lg font-black text-slate-700 uppercase italic mb-2">Belum Ada Nomor Acara</h3>
            <p class="text-sm text-slate-500 font-medium">Buat nomor lomba terlebih dahulu di menu "Pengaturan Event".</p>
        </div>
    <?php else: ?>
        <div class="bg-white rounded-[2rem] shadow-sm border border-slate-200 overflow-hidden">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-100 text-[10px] font-black text-slate-400 uppercase tracking-widest border-b border-slate-200">
                        <th class="px-6 py-4 w-32 text-center">No. Lomba</th>
                        <th class="px-6 py-4">Kategori Lomba</th>
                        <th class="px-6 py-4 text-center w-32">Gender</th>
                        <th class="px-6 py-4 text-center w-32">Status Data</th>
                        <th class="px-6 py-4 text-center w-80">Live Web & Race Book 🌐</th>
                        <th class="px-6 py-4 text-right w-48">Unggah PDF Hasil</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach($classes as $index => $c): 
                        $isPublished = ($c['result_status'] == 'Published');
                        $gender = $c['gender'] ?: 'CAMPURAN';
                    ?>
                    <tr class="hover:bg-slate-50 transition-colors">
                        <td class="px-6 py-4 text-center font-black text-slate-800 text-sm">
                            <?= htmlspecialchars($c['race_number'] ?: 'No. Lomba ' . ($index + 1)) ?>
                        </td>
                        <td class="px-6 py-4">
                            <div class="font-black text-slate-800 uppercase text-sm leading-tight mb-1">
                                <?= htmlspecialchars($c['class_name'] ?? '') ?> - <?= htmlspecialchars($c['distance_name'] ?? '') ?> 
                            </div>
                            <div class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">
                                <?= htmlspecialchars($c['category_name'] ?? '') ?> • <?= htmlspecialchars($c['group_name'] ?? '') ?>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <span class="px-3 py-1 rounded-lg text-[10px] font-black uppercase tracking-widest border <?= strtolower($gender) == 'putra' ? 'bg-blue-50 text-blue-600 border-blue-200' : (strtolower($gender) == 'putri' ? 'bg-pink-50 text-pink-600 border-pink-200' : 'bg-purple-50 text-purple-600 border-purple-200') ?>">
                                <?= htmlspecialchars($gender) ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <?php if($isPublished): ?>
                                <span id="status_badge_<?= $c['id'] ?>" class="px-2 py-1 bg-emerald-100 text-emerald-700 rounded text-[9px] font-black uppercase tracking-widest">✅ Published</span>
                            <?php else: ?>
                                <span id="status_badge_<?= $c['id'] ?>" class="px-2 py-1 bg-amber-100 text-amber-700 rounded text-[9px] font-black uppercase tracking-widest">⏳ Draft</span>
                            <?php endif; ?>
                        </td>
                        <!-- KOLOM BARU: LIVE WEB & RACE BOOK -->
                        <td class="px-6 py-4" id="web_col_<?= $c['id'] ?>">
                            <div class="flex flex-col gap-2.5">
                                <?php
                                    $isTeamPublishClass = (\App\Helpers\RollTeamHelper::classifyDistance((string)($c['distance_name'] ?? '')) !== null);
                                    $isPemulaPublishClass = \App\Helpers\RollMedalHelper::isPemulaClass($c);
                                    foreach ($c['available_rounds'] as $roundName): 
                                    $modeCfg = $c['web_modes'][$roundName] ?? [];
                                    $resMode = $modeCfg['result_mode'] ?? '';
                                    $showRb = !empty($modeCfg['show_racebook']);
                                    $mixModeCfg = (($modeCfg['mix_mode'] ?? 'combined') === 'split') ? 'split' : 'combined';
                                    $mixQuerySuffix = ($isTeamPublishClass && $mixModeCfg === 'split') ? '&mix_mode=split' : '';
                                    $pemulaViewCfg = (($modeCfg['pemula_view'] ?? 'podium') === 'full') ? 'full' : 'podium';
                                    $pemulaQuerySuffix = ($isPemulaPublishClass && $pemulaViewCfg === 'full') ? '&pemula_view=full' : '';
                                ?>
                                    <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-200 shadow-sm flex flex-col gap-2">
                                        <div class="flex items-center justify-between border-b border-slate-200/60 pb-1.5">
                                            <span class="text-[10px] font-black text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded border border-indigo-200 uppercase tracking-wider">
                                                <?= htmlspecialchars($roundName) ?>
                                            </span>
                                            <div class="flex items-center gap-1.5">
                                                <?php if ($resMode): ?>
                                                    <a href="<?= getenv('APP_URL') ?>/roll/liveresult/view/<?= $c['id'] ?>?round=<?= urlencode($roundName) ?>&mode=<?= urlencode($resMode) . $mixQuerySuffix . $pemulaQuerySuffix ?>" target="_blank" class="px-2 py-0.5 bg-emerald-100 hover:bg-emerald-200 text-emerald-800 rounded text-[9px] font-black uppercase tracking-wider transition inline-flex items-center gap-1 shadow-xs" title="Preview Hasil Web">
                                                        <span>👁️</span> Hasil
                                                    </a>
                                                <?php endif; ?>
                                                <?php if ($showRb): ?>
                                                    <a href="<?= getenv('APP_URL') ?>/roll/liveresult/view/<?= $c['id'] ?>?round=<?= urlencode($roundName) ?>&mode=racebook<?= $mixQuerySuffix ?>" target="_blank" class="px-2 py-0.5 bg-purple-100 hover:bg-purple-200 text-purple-800 rounded text-[9px] font-black uppercase tracking-wider transition inline-flex items-center gap-1 shadow-xs" title="Preview Race Book">
                                                        <span>👁️</span> RaceBook
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </div>

                                        <!-- Kontrol Mode Hasil, Race Book & Tampilan Mix -->
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-0.5">
                                            <!-- Dropdown Hasil Lomba -->
                                            <div>
                                                <label class="block text-[8px] font-black uppercase text-slate-400 mb-0.5 tracking-wider">Mode Hasil</label>
                                                <select onchange="updateWebMode(<?= $c['id'] ?>, '<?= htmlspecialchars($roundName, ENT_QUOTES) ?>', 'result_mode', this.value)" class="w-full text-[10px] font-black rounded-lg border-slate-200 bg-white py-1 px-2 focus:ring-1 focus:ring-blue-500 cursor-pointer <?= $resMode ? 'text-emerald-700 border-emerald-300 bg-emerald-50/50' : 'text-slate-500' ?>">
                                                    <option value="" <?= empty($resMode) ? 'selected' : '' ?>>🚫 Nonaktif</option>
                                                    <option value="all" <?= $resMode === 'all' ? 'selected' : '' ?>>🖨️ All Heat</option>
                                                    <option value="per_heat" <?= $resMode === 'per_heat' ? 'selected' : '' ?>>🖨️ Per Heat</option>
                                                </select>
                                            </div>

                                            <!-- Toggle Race Book -->
                                            <div>
                                                <label class="block text-[8px] font-black uppercase text-slate-400 mb-0.5 tracking-wider">Race Book</label>
                                                <label class="inline-flex items-center gap-1.5 cursor-pointer mt-1">
                                                    <input type="checkbox" class="sr-only peer" onchange="updateWebMode(<?= $c['id'] ?>, '<?= htmlspecialchars($roundName, ENT_QUOTES) ?>', 'show_racebook', this.checked ? 1 : 0)" <?= $showRb ? 'checked' : '' ?>>
                                                    <div class="relative w-8 h-4 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-3 after:w-3 after:transition-all peer-checked:bg-purple-600 shadow-inner"></div>
                                                    <span class="text-[9px] font-black uppercase tracking-wider <?= $showRb ? 'text-purple-700' : 'text-slate-400' ?>">
                                                        <?= $showRb ? 'Tayang' : 'Off' ?>
                                                    </span>
                                                </label>
                                            </div>
                                        </div>

                                        <?php if ($isTeamPublishClass): ?>
                                        <div class="pt-1.5 border-t border-slate-200/70">
                                            <label class="block text-[8px] font-black uppercase text-slate-400 mb-1 tracking-wider">Tampilan Relay Mix (Live Web)</label>
                                            <div class="grid grid-cols-2 gap-1.5">
                                                <button type="button"
                                                        onclick="updateWebMode(<?= $c['id'] ?>, '<?= htmlspecialchars($roundName, ENT_QUOTES) ?>', 'mix_mode', 'combined')"
                                                        class="px-2 py-1 rounded-lg text-[10px] font-black uppercase tracking-wide border transition cursor-pointer <?= $mixModeCfg === 'combined' ? 'bg-blue-600 text-white border-blue-600 shadow-xs' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-100' ?>">
                                                    🔗 Jadi 1
                                                </button>
                                                <button type="button"
                                                        onclick="updateWebMode(<?= $c['id'] ?>, '<?= htmlspecialchars($roundName, ENT_QUOTES) ?>', 'mix_mode', 'split')"
                                                        class="px-2 py-1 rounded-lg text-[10px] font-black uppercase tracking-wide border transition cursor-pointer <?= $mixModeCfg === 'split' ? 'bg-amber-600 text-white border-amber-600 shadow-xs' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-100' ?>">
                                                    ✂️ Pisah Mix
                                                </button>
                                            </div>
                                        </div>
                                        <?php endif; ?>

                                        <?php if ($isPemulaPublishClass): ?>
                                        <div class="pt-1.5 border-t border-slate-200/70">
                                            <label class="block text-[8px] font-black uppercase text-slate-400 mb-1 tracking-wider">Tampilan Hasil Pemula (Live Web)</label>
                                            <div class="grid grid-cols-2 gap-1.5">
                                                <button type="button"
                                                        onclick="updateWebMode(<?= $c['id'] ?>, '<?= htmlspecialchars($roundName, ENT_QUOTES) ?>', 'pemula_view', 'podium')"
                                                        class="px-2 py-1 rounded-lg text-[10px] font-black uppercase tracking-wide border transition cursor-pointer <?= $pemulaViewCfg === 'podium' ? 'bg-blue-600 text-white border-blue-600 shadow-xs' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-100' ?>">
                                                    🏆 1-3 No Time
                                                </button>
                                                <button type="button"
                                                        onclick="updateWebMode(<?= $c['id'] ?>, '<?= htmlspecialchars($roundName, ENT_QUOTES) ?>', 'pemula_view', 'full')"
                                                        class="px-2 py-1 rounded-lg text-[10px] font-black uppercase tracking-wide border transition cursor-pointer <?= $pemulaViewCfg === 'full' ? 'bg-amber-600 text-white border-amber-600 shadow-xs' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-100' ?>">
                                                    📋 Semua + Waktu
                                                </button>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex flex-col gap-2">
                                <?php 
                                $displayedPdfs = [];
                                foreach ($c['available_rounds'] as $roundName): 
                                    $actualPdfKey = null;
                                    foreach ($c['pdfs'] as $k => $v) {
                                        if (strtolower($k) === strtolower($roundName)) {
                                            $actualPdfKey = $k;
                                            $displayedPdfs[] = $k;
                                            break;
                                        }
                                    }
                                ?>
                                    <div class="bg-slate-50 p-2 rounded-lg border border-slate-200 flex items-center justify-between gap-3">
                                        <div class="text-[10px] font-black text-slate-600 uppercase tracking-widest w-24 whitespace-nowrap">
                                            <?= htmlspecialchars($roundName) ?>
                                        </div>
                                        <div class="flex flex-col gap-1.5 w-32 ml-auto">
                                            <?php if ($actualPdfKey !== null): ?>
                                                <div class="flex gap-1.5 w-full">
                                                    <button type="button" onclick="deletePdf(<?= $c['id'] ?>, '<?= htmlspecialchars($actualPdfKey) ?>')" class="flex-1 px-2 py-1.5 bg-red-50 text-red-600 border border-red-200 text-[10px] font-bold rounded-lg hover:bg-red-100 transition-colors text-center" title="Hapus PDF">🗑️</button>
                                                    <a href="<?= getenv('APP_URL') ?>/uploads/results/<?= htmlspecialchars($c['pdfs'][$actualPdfKey]) ?>" target="_blank" class="flex-[3] px-2 py-1.5 bg-blue-50 text-blue-600 border border-blue-200 text-[10px] font-bold rounded-lg hover:bg-blue-100 transition-colors text-center">Lihat PDF</a>
                                                </div>
                                            <?php endif; ?>
                                            <input type="file" id="pdf_<?= $c['id'] ?>_<?= md5($roundName) ?>" class="hidden" accept=".pdf" onchange="uploadPdf(this, <?= $c['id'] ?>, '<?= htmlspecialchars($roundName) ?>')">
                                            <button type="button" onclick="document.getElementById('pdf_<?= $c['id'] ?>_<?= md5($roundName) ?>').click()" class="w-full px-3 py-1.5 bg-slate-800 hover:bg-slate-900 text-white text-[10px] font-bold rounded-lg transition-colors shadow-sm">
                                                <?= ($actualPdfKey !== null) ? 'Ganti PDF' : 'Unggah PDF' ?>
                                            </button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                                
                                <?php 
                                // Tampilkan sisa PDF yang namanya tidak terdeteksi di available_rounds agar bisa dihapus (misal karena perbedaan huruf kapital)
                                foreach ($c['pdfs'] as $k => $v): 
                                    if (!in_array($k, $displayedPdfs)):
                                ?>
                                    <div class="bg-red-50 p-2 rounded-lg border border-red-200 flex items-center justify-between gap-3 mt-2">
                                        <div class="text-[10px] font-black text-red-600 uppercase tracking-widest w-24 whitespace-nowrap">
                                            <?= htmlspecialchars($k) ?> (SISA)
                                        </div>
                                        <div class="flex flex-col gap-1.5 w-32 ml-auto">
                                            <div class="flex gap-1.5 w-full">
                                                <button type="button" onclick="deletePdf(<?= $c['id'] ?>, '<?= htmlspecialchars($k) ?>')" class="flex-[2] px-2 py-1.5 bg-red-500 text-white border border-red-600 text-[10px] font-bold rounded-lg hover:bg-red-600 transition-colors text-center" title="Hapus PDF">🗑️ Hapus</button>
                                                <a href="<?= getenv('APP_URL') ?>/uploads/results/<?= htmlspecialchars($v) ?>" target="_blank" class="flex-1 px-2 py-1.5 bg-red-100 text-red-700 border border-red-200 text-[10px] font-bold rounded-lg hover:bg-red-200 transition-colors text-center">Lihat</a>
                                            </div>
                                        </div>
                                    </div>
                                <?php 
                                    endif;
                                endforeach; 
                                ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function updateWebMode(classId, round, field, value) {
    const formData = new FormData();
    formData.append('action', 'toggle_web_mode');
    formData.append('class_id', classId);
    formData.append('round', round);
    formData.append('field', field);
    formData.append('value', value);

    fetch('<?= getenv('APP_URL') ?>/roll/admin/results/publish', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if(data.success) {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: data.message || 'Pengaturan Live Web Disimpan',
                showConfirmButton: false,
                timer: 1500
            });
            if (data.is_published) {
                const badge = document.getElementById('status_badge_' + classId);
                if (badge) {
                    badge.innerHTML = '✅ Published';
                    badge.className = 'px-2 py-1 bg-emerald-100 text-emerald-700 rounded text-[9px] font-black uppercase tracking-widest';
                }
            }
            // Auto reload after slight delay to refresh preview links if mode changed
            setTimeout(() => {
                location.reload();
            }, 800);
        } else {
            Swal.fire('Gagal!', data.message, 'error');
        }
    })
    .catch(err => {
        Swal.fire('Error!', 'Gagal menghubungi server.', 'error');
    });
}
function toggleEventPublish(checkboxElem, eventId) {
    const isChecked = checkboxElem.checked ? 1 : 0;
    const formData = new FormData();
    formData.append('action', 'toggle_event_publish');
    formData.append('event_id', eventId);
    formData.append('is_result_published', isChecked);

    fetch('<?= getenv('APP_URL') ?>/roll/admin/results/publish', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: 'Status Publikasi Global Tersimpan',
                showConfirmButton: false,
                timer: 2000
            });
        } else {
            checkboxElem.checked = !isChecked; // revert
            Swal.fire('Gagal!', data.message, 'error');
        }
    })
    .catch(error => {
        checkboxElem.checked = !isChecked;
        Swal.fire('Gagal!', 'Terjadi kesalahan sistem.', 'error');
    });
}

function togglePublish(checkboxElem, classId) {
    const isChecked = checkboxElem.checked ? 'Published' : 'Draft';
    const formData = new FormData();
    formData.append('action', 'toggle_publish');
    formData.append('class_id', classId);
    formData.append('is_published', isChecked);

    fetch('<?= getenv('APP_URL') ?>/roll/admin/results/publish', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: 'Status Tersimpan',
                showConfirmButton: false,
                timer: 1500
            }).then(() => {
                location.reload(); // Reload to update status pill
            });
        } else {
            checkboxElem.checked = !checkboxElem.checked; 
            Swal.fire('Gagal!', data.message, 'error');
        }
    })
    .catch(error => {
        checkboxElem.checked = !checkboxElem.checked;
        Swal.fire('Gagal!', 'Terjadi kesalahan sistem.', 'error');
    });
}

function uploadPdf(inputElem, classId, roundName) {
    if (inputElem.files.length === 0) return;
    const file = inputElem.files[0];
    if (file.type !== 'application/pdf') {
        Swal.fire('Gagal!', 'Hanya file PDF yang diperbolehkan.', 'error');
        inputElem.value = '';
        return;
    }

    const formData = new FormData();
    formData.append('action', 'upload_pdf');
    formData.append('class_id', classId);
    formData.append('round', roundName);
    formData.append('result_pdf', file);

    Swal.fire({
        title: 'Mengunggah...',
        text: 'Mohon tunggu sebentar',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    fetch('<?= getenv('APP_URL') ?>/roll/admin/results/publish', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: data.message,
                showConfirmButton: false,
                timer: 1500
            }).then(() => {
                location.reload();
            });
        } else {
            Swal.fire('Gagal!', data.message, 'error');
            inputElem.value = '';
        }
    })
    .catch(error => {
        Swal.fire('Gagal!', 'Terjadi kesalahan sistem.', 'error');
        inputElem.value = '';
    });
}

function deletePdf(classId, roundName) {
    Swal.fire({
        title: `Hapus PDF ${roundName}?`,
        text: "Jika dihapus, PDF untuk babak ini akan hilang dari layar penonton.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#94a3b8',
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('action', 'delete_pdf');
            formData.append('class_id', classId);
            formData.append('round', roundName);

            fetch('<?= getenv('APP_URL') ?>/roll/admin/results/publish', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: data.message,
                        showConfirmButton: false,
                        timer: 1500
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire('Gagal!', data.message, 'error');
                }
            })
            .catch(error => {
                Swal.fire('Gagal!', 'Terjadi kesalahan sistem.', 'error');
            });
        }
    });
}

function uploadEventPdf(inputElem, eventId, type) {
    if (inputElem.files.length === 0) return;
    const file = inputElem.files[0];
    if (type === 'cover_result') {
        if (file.type !== 'application/pdf' && !file.type.startsWith('image/')) {
            Swal.fire('Gagal!', 'Hanya file PDF atau Gambar yang diperbolehkan untuk Cover.', 'error');
            inputElem.value = '';
            return;
        }
    } else {
        if (file.type !== 'application/pdf') {
            Swal.fire('Gagal!', 'Hanya file PDF yang diperbolehkan.', 'error');
            inputElem.value = '';
            return;
        }
    }

    const formData = new FormData();
    formData.append('action', 'upload_event_pdf');
    formData.append('event_id', eventId);
    formData.append('type', type);
    formData.append('event_pdf', file);

    Swal.fire({
        title: 'Mengunggah...',
        text: 'Mohon tunggu sebentar',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    fetch('<?= getenv('APP_URL') ?>/roll/admin/results/publish', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: data.message,
                showConfirmButton: false,
                timer: 1500
            }).then(() => {
                location.reload();
            });
        } else {
            Swal.fire('Gagal!', data.message, 'error');
            inputElem.value = '';
        }
    })
    .catch(error => {
        Swal.fire('Gagal!', 'Terjadi kesalahan sistem.', 'error');
        inputElem.value = '';
    });
}

function deleteEventPdf(eventId, type) {
    let title = type === 'medal_tally' ? 'Juara Umum' : 'Pesepatu Roda Terbaik';
    Swal.fire({
        title: `Hapus PDF ${title}?`,
        text: "File PDF rekapitulasi ini akan dihapus dari sistem.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#94a3b8',
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('action', 'delete_event_pdf');
            formData.append('event_id', eventId);
            formData.append('type', type);

            fetch('<?= getenv('APP_URL') ?>/roll/admin/results/publish', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: data.message,
                        showConfirmButton: false,
                        timer: 1500
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire('Gagal!', data.message, 'error');
                }
            })
            .catch(error => {
                Swal.fire('Gagal!', 'Terjadi kesalahan sistem.', 'error');
            });
        }
    });
}
</script>
