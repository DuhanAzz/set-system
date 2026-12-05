<div class="max-w-5xl mx-auto font-sans mb-8">
    <div class="flex items-center gap-4 mb-6">
        <a href="<?= getenv('APP_URL') ?>/roll/admin/entries" class="w-10 h-10 rounded-full bg-white flex items-center justify-center text-slate-400 hover:text-slate-800 hover:bg-slate-50 transition shadow-sm border border-slate-200">
            ←
        </a>
        <div>
            <h1 class="text-3xl font-black uppercase italic text-slate-900 leading-none">Pendaftaran Manual</h1>
            <p class="text-xs text-slate-500 font-bold uppercase tracking-widest mt-2">Bypass Admin Mode</p>
        </div>
    </div>

    <?php if(isset($_SESSION['flash_message'])): ?>
        <div class="mb-6 p-4 rounded-xl text-sm font-bold shadow-sm flex justify-between items-center <?= $_SESSION['flash_type'] == 'error' ? 'bg-red-50 text-red-600 border border-red-200' : 'bg-emerald-50 text-emerald-600 border border-emerald-200' ?>">
            <div><?= $_SESSION['flash_message'] ?></div>
            <button onclick="this.parentElement.remove()" class="opacity-50 hover:opacity-100">&times;</button>
        </div>
        <?php unset($_SESSION['flash_message'], $_SESSION['flash_type']); ?>
    <?php endif; ?>

    <!-- TABS & ACTIONS -->
    <div class="flex justify-between items-center mb-6">
        <div class="flex gap-2">
            <button onclick="switchTab('individu')" id="tab_btn_individu" class="px-6 py-3 bg-white text-slate-500 border border-slate-200 rounded-xl font-black text-xs hover:bg-slate-50 transition uppercase tracking-widest">
                + DAFTAR INDIVIDU
            </button>
            <button onclick="switchTab('team')" id="tab_btn_team" class="px-6 py-3 bg-white text-slate-500 border border-slate-200 rounded-xl font-black text-xs hover:bg-slate-50 transition uppercase tracking-widest">
                + DAFTAR TIM / RELAY
            </button>
            <button onclick="switchTab('token')" id="tab_btn_token" class="px-6 py-3 bg-emerald-600 text-white rounded-xl font-black text-xs shadow-lg shadow-emerald-200 hover:bg-emerald-700 transition uppercase tracking-widest ml-4">
                🔑 BUAT TOKEN JALUR KHUSUS
            </button>
        </div>
        <div>
            <a href="<?= getenv('APP_URL') ?>/roll/admin/export/print_athlete_book" target="_blank" class="px-6 py-3 bg-slate-800 text-white rounded-xl font-black text-xs shadow-lg shadow-slate-200 hover:bg-slate-900 transition uppercase tracking-widest flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                BUKU ATLET
            </a>
        </div>
    </div>

    <!-- FORM INDIVIDU -->
    <div id="form_individu" class="bg-white rounded-[2.5rem] shadow-sm border border-slate-200 p-8 hidden">
        <form action="<?= getenv('APP_URL') ?>/roll/admin/entries/manual_add" method="POST">
            <input type="hidden" name="entry_type" value="individu">
            <input type="hidden" name="event_id" value="<?= $targetEventId ?>">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <!-- Kiri: Pilih Klub & Atlet -->
                <div class="space-y-4">
                    <h3 class="text-sm font-black uppercase tracking-widest text-slate-800 border-b border-slate-100 pb-2">Data Atlet</h3>
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Pilih Klub <span class="text-red-500">*</span></label>
                        <select name="club_id" id="indv_club_select" onchange="loadAthletes(this.value, 'indv_skater_select')" required class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500 transition">
                            <option value="">-- Pilih Klub --</option>
                            <?php foreach($clubs as $club): ?>
                                <option value="<?= $club['id'] ?>"><?= htmlspecialchars($club['club_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Pilih Atlet <span class="text-red-500">*</span></label>
                        <select name="skater_id" id="indv_skater_select" onchange="onSkaterSelect(this)" required disabled class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500 transition">
                            <option value="">-- Pilih Atlet --</option>
                        </select>
                        <div id="indv_athlete_info" class="mt-2 text-[10px] text-blue-600 font-bold hidden bg-blue-50 px-3 py-2 rounded-lg border border-blue-100">
                            Lahir: <span id="indv_skater_dob"></span> | Umur: <span id="indv_skater_age"></span> Thn | Gender: <span id="indv_skater_gender"></span>
                        </div>
                    </div>
                </div>

                <!-- Kanan: Pilih Nomor Lomba -->
                <div class="space-y-4">
                    <h3 class="text-sm font-black uppercase tracking-widest text-slate-800 border-b border-slate-100 pb-2">Nomor Lomba</h3>
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Pilih Kategori <span class="text-red-500">*</span></label>
                        <select id="indv_cat_select" onchange="filterIndvClasses()" required class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500 transition">
                            <option value="">-- Pilih Kategori --</option>
                            <?php 
                            $skateCats = [];
                            foreach($classes as $c) {
                                if(!isset($skateCats[$c['class_cat_id']])) {
                                    $skateCats[$c['class_cat_id']] = $c['class_name'];
                                }
                            }
                            foreach($skateCats as $catId => $catName): ?>
                                <option value="<?= $catId ?>"><?= htmlspecialchars($catName) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Pilih Nomor Lomba <span class="text-red-500">*</span></label>
                        <div id="indv_class_container" class="space-y-2 bg-slate-50 border border-slate-200 rounded-xl p-3 text-slate-800 max-h-48 overflow-y-auto">
                            <div class="text-xs text-slate-400 italic text-center p-2">- Pilih Kategori Terlebih Dahulu -</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="pt-6 border-t border-slate-100 flex justify-end">
                <button type="submit" id="btn_submit_indv" disabled class="px-8 py-3 bg-slate-300 text-white rounded-xl font-black uppercase tracking-widest text-xs transition cursor-not-allowed">
                    Simpan Individu
                </button>
            </div>
        </form>
    </div>

    <!-- FORM TIM / RELAY -->
    <div id="form_team" class="bg-white rounded-[2.5rem] shadow-sm border border-slate-200 p-8 hidden">
        <form action="<?= getenv('APP_URL') ?>/roll/admin/entries/manual_add" method="POST">
            <input type="hidden" name="entry_type" value="team">
            <input type="hidden" name="event_id" value="<?= $targetEventId ?>">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-6">
                <!-- Kiri: Info Tim & Kelas Lomba -->
                <div class="space-y-4">
                    <h3 class="text-sm font-black uppercase tracking-widest text-slate-800 border-b border-slate-100 pb-2">Identitas Tim</h3>
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Nama Tim <span class="text-red-500">*</span></label>
                        <input type="text" name="team_name" required placeholder="- Masukkan Nama Tim -" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Kategori <span class="text-red-500">*</span></label>
                            <select id="team_cat_select" onchange="filterTeamKU()" required class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                                <option value="">- Kategori -</option>
                                <?php foreach($skateCats as $catId => $catName): ?>
                                    <option value="<?= $catId ?>"><?= htmlspecialchars($catName) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Kelompok Umur <span class="text-red-500">*</span></label>
                            <select id="team_ku_select" onchange="filterTeamClasses()" required disabled class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                                <option value="">- Pilih KU -</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Nomor Lomba Relay <span class="text-red-500">*</span></label>
                        <select name="race_class_id[]" id="team_class_select" onchange="updateTeamGenderRule()" required disabled class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                            <option value="">- Pilih Nomor Lomba -</option>
                        </select>
                        <div id="team_class_info" class="mt-2 text-[10px] text-indigo-600 font-bold hidden bg-indigo-50 px-3 py-2 rounded-lg border border-indigo-100">
                            Gender yang diizinkan: <span id="team_rule_gender"></span>
                            <?php if (!empty($event['allow_team_ku_mix'])): ?>
                                <span class="ml-2 bg-amber-100 text-amber-800 px-1.5 py-0.5 rounded font-black text-[9px] uppercase">Mix KU Aktif</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Kanan: Anggota Tim (Mix-Club Support) -->
                <div class="space-y-4">
                    <h3 class="text-sm font-black uppercase tracking-widest text-slate-800 border-b border-slate-100 pb-2">Anggota Tim (Mendukung Mix-Club)</h3>
                    <p class="text-[9px] font-bold text-slate-400 uppercase">Pilih klub asal atlet, lalu pilih atletnya.</p>
                    
                    <div id="team_members_container" class="space-y-4">
                        <?php for($i=1; $i<=4; $i++): ?>
                        <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 relative team-slot">
                            <span class="absolute -left-2 -top-2 w-5 h-5 bg-indigo-600 text-white rounded-full flex items-center justify-center text-[10px] font-black"><?= $i ?></span>
                            
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <select id="team_club_select_<?= $i ?>" onchange="loadAthletes(this.value, 'team_skater_select_<?= $i ?>')" class="w-full px-2 py-2 bg-white border border-slate-200 rounded-lg text-[10px] font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                                        <option value="">- Pilih Klub -</option>
                                        <?php foreach($clubs as $club): ?>
                                            <option value="<?= $club['id'] ?>"><?= htmlspecialchars($club['club_name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div>
                                    <select name="skater_id[]" id="team_skater_select_<?= $i ?>" onchange="validateTeamMembers()" disabled <?= $i <= 2 ? 'required' : '' ?> class="team-skater-select w-full px-2 py-2 bg-white border border-slate-200 rounded-lg text-[10px] font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition disabled:opacity-50">
                                        <option value="">- Pilih Atlet -</option>
                                    </select>
                                </div>
                            </div>
                            <?php if($i > 2): ?>
                                <div id="team_req_label_<?= $i ?>" class="text-[9px] text-slate-400 mt-1 italic text-right">Opsional</div>
                            <?php else: ?>
                                <div id="team_req_label_<?= $i ?>" class="text-[9px] text-red-400 mt-1 italic text-right">Wajib Diisi</div>
                            <?php endif; ?>
                        </div>
                        <?php endfor; ?>
                    </div>
                </div>
            </div>

            <div class="pt-6 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <label class="inline-flex items-center gap-2.5 cursor-pointer bg-emerald-50 border border-emerald-200 px-4 py-2.5 rounded-xl">
                    <input type="checkbox" name="bypass_payment" value="1" checked class="w-4 h-4 text-emerald-600 border-emerald-300 rounded focus:ring-emerald-500">
                    <span class="text-xs font-bold text-emerald-800">Langsung Aktif / Bypass Admin (langsung masuk Seeding &amp; Race Book tanpa tagihan Unpaid)</span>
                </label>
                <button type="submit" id="btn_submit_team" disabled class="px-8 py-3 bg-slate-300 text-white rounded-xl font-black uppercase tracking-widest text-xs transition cursor-not-allowed">
                    Simpan Tim / Relay
                </button>
            </div>
        </form>
    </div>
    </div>

    <!-- FORM BUAT TOKEN JALUR KHUSUS -->
    <div id="form_token" class="bg-white rounded-[2.5rem] shadow-sm border border-emerald-200 p-8 relative overflow-hidden">
        <div class="absolute -right-10 -top-10 w-40 h-40 bg-emerald-50 rounded-full opacity-50 pointer-events-none"></div>
        <form action="<?= getenv('APP_URL') ?>/roll/admin/entries/generate_token" method="POST">
            <input type="hidden" name="event_id" value="<?= $targetEventId ?>">
            
            <div class="max-w-xl mb-6">
                <div class="flex items-center justify-between mb-2">
                    <h3 class="text-xl font-black uppercase tracking-widest text-emerald-800 italic">Bypass Pendaftaran</h3>
                    <label class="inline-flex items-center cursor-pointer" title="Buka/Tutup Pendaftaran Jalur Token Global">
                        <span class="text-[10px] font-black text-emerald-600 uppercase tracking-widest mr-3">Fitur Token:</span>
                        <input type="checkbox" id="token_global_toggle" value="1" <?= ($event['is_token_open'] ?? 0) ? 'checked' : '' ?> onchange="toggleTokenGlobal(this)" class="sr-only peer">
                        <div class="relative w-9 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-emerald-500"></div>
                    </label>
                </div>
                <p class="text-xs text-slate-500 font-bold">Buat token sekali pakai untuk memberikan izin pendaftaran pada klub saat event sudah berstatus "Close Registration". Token ini khusus untuk satu klub saja.</p>
            </div>

            <div class="max-w-md space-y-4">
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Pilih Klub Penerima <span class="text-red-500">*</span></label>
                    <select name="club_id" required class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 transition">
                        <option value="">-- Pilih Klub --</option>
                        <?php foreach($clubs as $club): ?>
                            <option value="<?= $club['id'] ?>"><?= htmlspecialchars($club['club_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex gap-4 mt-2">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="allow_individu" value="1" checked class="w-4 h-4 text-emerald-600 border-slate-300 rounded focus:ring-emerald-500">
                        <span class="text-xs font-bold text-slate-600">Izinkan Individu</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="allow_team" value="1" checked class="w-4 h-4 text-emerald-600 border-slate-300 rounded focus:ring-emerald-500">
                        <span class="text-xs font-bold text-slate-600">Izinkan Tim / Relay</span>
                    </label>
                </div>
            </div>
            <div class="mt-6 border-t border-slate-100 pt-6">
                <h4 class="text-xs font-black uppercase tracking-widest text-slate-800 mb-4">Pengaturan Harga Khusus (Opsional)</h4>
                <p class="text-[10px] text-slate-500 mb-4">Biarkan kosong jika ingin mengikuti harga normal event. Harga ini akan berlaku per-entri untuk pendaftaran menggunakan token ini.</p>
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Harga Kelas Speed</label>
                        <input type="number" name="custom_fee_speed" value="<?= $_SESSION['saved_custom_fee_speed'] ?? '' ?>" placeholder="Contoh: 350000" class="w-full px-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:border-emerald-500">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Harga Kelas Standart</label>
                        <input type="number" name="custom_fee_standart" value="<?= $_SESSION['saved_custom_fee_standart'] ?? '' ?>" placeholder="Contoh: 250000" class="w-full px-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:border-emerald-500">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Harga Kelas Pemula</label>
                        <input type="number" name="custom_fee_pemula" value="<?= $_SESSION['saved_custom_fee_pemula'] ?? '' ?>" placeholder="Contoh: 150000" class="w-full px-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:border-emerald-500">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Harga Tim / Relay (Per Orang)</label>
                        <input type="number" name="custom_fee_relay" value="<?= $_SESSION['saved_custom_fee_relay'] ?? '' ?>" placeholder="Contoh: 150000" class="w-full px-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:border-emerald-500">
                    </div>
                </div>
            </div>
            <div class="pt-6 mt-6 border-t border-slate-100 flex items-center gap-4">
                <button type="submit" class="px-8 py-3 bg-emerald-600 text-white rounded-xl font-black uppercase tracking-widest text-xs hover:bg-emerald-700 shadow-lg shadow-emerald-200 transition">
                    Generate Token 🔑
                </button>
            </div>
        </form>

        <?php if(isset($_SESSION['generated_token'])): ?>
            <div class="mt-8 p-6 bg-emerald-50 border-2 border-dashed border-emerald-300 rounded-2xl">
                <p class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-2">Token Berhasil Dibuat:</p>
                <div class="text-3xl font-black text-emerald-700 tracking-widest bg-white px-4 py-2 rounded-xl inline-block border border-emerald-100 shadow-sm mb-4">
                    <?= $_SESSION['generated_token'] ?>
                </div>
                <div>
                    <?php 
                        $phoneObj = $_SESSION['generated_phone'] ?? '';
                        // Format ke 62xxxx
                        $phoneFormatted = preg_replace('/[^0-9]/', '', (string)$phoneObj);
                        if(strpos($phoneFormatted, '0') === 0) $phoneFormatted = '62' . substr($phoneFormatted, 1);
                        
                        $waMsg = urlencode("Halo Pelatih,\n\nIni adalah Token Jalur Khusus untuk mendaftarkan atlet pada event " . $event['event_name'] . ".\n\n*TOKEN ANDA: " . $_SESSION['generated_token'] . "*\n\nSilakan masukkan token tersebut di halaman sistem.");
                        $waUrl = $phoneFormatted ? "https://wa.me/{$phoneFormatted}?text={$waMsg}" : "https://wa.me/?text={$waMsg}";
                    ?>
                    <a href="<?= $waUrl ?>" target="_blank" class="px-6 py-2 bg-green-500 hover:bg-green-600 text-white font-black text-xs uppercase tracking-widest rounded-lg transition inline-flex items-center gap-2">
                        <?= $phoneFormatted ? 'Kirim via WhatsApp ke Pelatih' : 'Kirim via WhatsApp' ?>
                    </a>
                </div>
            </div>
            <?php unset($_SESSION['generated_token'], $_SESSION['generated_phone']); ?>
        <?php endif; ?>
        <?php if(!empty($tokenError)): ?>
            <div class="mt-8 p-4 rounded-xl text-xs font-bold text-red-600 bg-red-50 border border-red-200">
                DB Error: <?= htmlspecialchars($tokenError) ?>
            </div>
        <?php endif; ?>

        <?php if(!empty($tokens)): ?>
        <div class="mt-10 border-t border-slate-100 pt-8">
            <h4 class="text-xs font-black text-slate-400 uppercase tracking-widest mb-4">Daftar Token yang Pernah Dibuat</h4>
            <div class="overflow-x-auto rounded-xl border border-slate-200">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead class="bg-slate-50 text-[10px] uppercase font-black text-slate-400 tracking-widest border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3">Token Code</th>
                            <th class="px-4 py-3">Nama Klub</th>
                            <th class="px-4 py-3">Dibuat Pada</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach($tokens as $t): 
                            if ($t['is_used'] == 1) {
                                $statusLabel = '<span class="px-2 py-1 bg-green-50 text-green-600 border border-green-200 rounded text-[10px] font-bold">Sudah Digunakan</span>';
                                $canDelete = true;
                            } elseif (!empty($t['redeemed_at'])) {
                                $statusLabel = '<span class="px-2 py-1 bg-orange-50 text-orange-600 border border-orange-200 rounded text-[10px] font-bold">Sedang Digunakan</span>';
                                $canDelete = false;
                            } else {
                                $statusLabel = '<span class="px-2 py-1 bg-slate-100 text-slate-500 border border-slate-200 rounded text-[10px] font-bold">Belum Digunakan</span>';
                                $canDelete = true;
                            }
                        ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-black text-emerald-600"><?= $t['token_code'] ?></td>
                            <td class="px-4 py-3 font-bold text-slate-800">
                                <?= htmlspecialchars($t['club_name']) ?>
                                <?php if($t['club_phone']): ?>
                                    <br><span class="text-[10px] text-slate-400 font-normal"><?= $t['club_phone'] ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-xs"><?= date('d/m/Y H:i', strtotime($t['created_at'])) ?></td>
                            <td class="px-4 py-3"><?= $statusLabel ?></td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <?php 
                                        $phoneObj2 = $t['club_phone'] ?? '';
                                        $phoneFormatted2 = preg_replace('/[^0-9]/', '', (string)$phoneObj2);
                                        if(strpos($phoneFormatted2, '0') === 0) $phoneFormatted2 = '62' . substr($phoneFormatted2, 1);
                                        $waMsg2 = urlencode("Halo Pelatih,\n\nIni adalah Token Jalur Khusus untuk mendaftarkan atlet pada event " . $event['event_name'] . ".\n\n*TOKEN ANDA: " . $t['token_code'] . "*\n\nSilakan masukkan token tersebut di halaman event berikut:\n" . getenv('APP_URL') . "/roll/user/explore/detail/" . $event['id']);
                                        $waUrl2 = $phoneFormatted2 ? "https://wa.me/{$phoneFormatted2}?text={$waMsg2}" : "https://wa.me/?text={$waMsg2}";
                                    ?>
                                    <a href="<?= $waUrl2 ?>" target="_blank" class="text-green-500 hover:text-green-700 text-xs font-bold uppercase tracking-widest bg-green-50 px-2 py-1 rounded">WA</a>
                                    
                                    <?php if($canDelete): ?>
                                    <form action="<?= getenv('APP_URL') ?>/roll/admin/entries/delete_token/<?= $t['id'] ?>" method="POST" onsubmit="return confirm('Hapus token ini?');">
                                        <button type="submit" class="text-red-500 hover:text-red-700 text-xs font-bold uppercase tracking-widest bg-red-50 px-2 py-1 rounded">Hapus</button>
                                    </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <?php
        $mSummary = $manualEntriesSummary ?? ['all_teams' => [], 'mix_teams' => [], 'pure_teams' => [], 'individu' => []];
        $mMixTeams = $mSummary['mix_teams'] ?? [];
        $mPureTeams = $mSummary['pure_teams'] ?? [];
        $mAllTeams = $mSummary['all_teams'] ?? [];
        $mIndividu = $mSummary['individu'] ?? [];
        $mTotalEntries = count($mAllTeams) + count($mIndividu);
    ?>
    <div id="admin_manual_entries_panel" class="mt-8 bg-white rounded-[2.5rem] shadow-sm border border-slate-200 p-8">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 border-b border-slate-100 pb-5 mb-6">
            <div>
                <h2 class="text-lg font-black uppercase italic text-slate-900 leading-none">Daftar Entri Ditambahkan Admin</h2>
                <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mt-1.5">
                    Rekap pendaftaran manual Admin (memisahkan Tim Mix Club, Tim Murni, dan Individu Bypass)
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" onclick="filterManualList('all')" id="ml_btn_all" class="ml-filter-btn px-3 py-1.5 rounded-lg text-[10px] font-black uppercase tracking-wider bg-slate-900 text-white transition">
                    Semua (<?= $mTotalEntries ?>)
                </button>
                <button type="button" onclick="filterManualList('mix')" id="ml_btn_mix" class="ml-filter-btn px-3 py-1.5 rounded-lg text-[10px] font-black uppercase tracking-wider bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100 transition">
                    🤝 Mix Club (<?= count($mMixTeams) ?>)
                </button>
                <button type="button" onclick="filterManualList('pure')" id="ml_btn_pure" class="ml-filter-btn px-3 py-1.5 rounded-lg text-[10px] font-black uppercase tracking-wider bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-100 transition">
                    🛡️ Murni (<?= count($mPureTeams) ?>)
                </button>
                <button type="button" onclick="filterManualList('individu')" id="ml_btn_individu" class="ml-filter-btn px-3 py-1.5 rounded-lg text-[10px] font-black uppercase tracking-wider bg-blue-50 text-blue-700 border border-blue-200 hover:bg-blue-100 transition">
                    👤 Individu (<?= count($mIndividu) ?>)
                </button>
            </div>
        </div>

        <?php if ($mTotalEntries === 0): ?>
            <div class="p-8 bg-slate-50 border border-dashed border-slate-200 rounded-2xl text-center">
                <p class="text-xs font-bold text-slate-400 uppercase tracking-widest">Belum ada entri manual yang ditambahkan Admin untuk event ini.</p>
            </div>
        <?php else: ?>
            <div class="mb-5">
                <input type="text" id="manual_list_search" oninput="filterManualList()" placeholder="🔍 Cari nama tim, atlet, klub, nomor lomba, atau kode invoice..." class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
            </div>

            <!-- TIM: MIX CLUB & MURNI -->
            <?php if (!empty($mAllTeams)): ?>
            <div id="ml_section_teams" class="mb-8">
                <h3 class="text-xs font-black text-slate-500 uppercase tracking-widest mb-3">Entri Tim / Relay (Mix Club &amp; Murni)</h3>
                <div class="overflow-x-auto rounded-2xl border border-slate-200">
                    <table class="w-full text-left text-xs text-slate-600">
                        <thead class="bg-slate-50 text-[10px] uppercase font-black text-slate-400 tracking-widest border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-3">Tipe &amp; Nama Tim</th>
                                <th class="px-4 py-3">Kelas / Nomor Lomba</th>
                                <th class="px-4 py-3">Anggota &amp; Asal Klub</th>
                                <th class="px-4 py-3">Invoice / Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($mAllTeams as $tm):
                                $isMix = !empty($tm['is_mix_club']);
                                $rowKind = $isMix ? 'mix' : 'pure';
                                $clubsLabel = !empty($tm['club_names']) ? implode(', ', $tm['club_names']) : '-';
                                $invCode = trim((string)($tm['manual_invoice_code'] ?? ''));
                                $payStat = trim((string)($tm['payment_status'] ?? ''));
                                $memberSearchParts = [];
                                foreach ($tm['members'] as $m) {
                                    $memberSearchParts[] = ($m['skater_name'] ?? '') . ' ' . ($m['club_name'] ?? '');
                                }
                                $searchBlob = strtolower(
                                    ($tm['display_name'] ?? '') . ' ' .
                                    ($tm['class_name'] ?? '') . ' ' .
                                    ($tm['distance_name'] ?? '') . ' ' .
                                    ($tm['group_name'] ?? '') . ' ' .
                                    $clubsLabel . ' ' .
                                    $invCode . ' ' .
                                    ($isMix ? 'mix club' : 'murni') . ' ' .
                                    implode(' ', $memberSearchParts)
                                );
                            ?>
                            <tr class="ml-item hover:bg-slate-50/70 align-top" data-kind="<?= $rowKind ?>" data-search="<?= htmlspecialchars($searchBlob, ENT_QUOTES) ?>">
                                <td class="px-4 py-3.5">
                                    <div class="mb-1.5">
                                        <?php if ($isMix): ?>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-amber-100 text-amber-800 border border-amber-300">
                                                🤝 MIX CLUB
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-indigo-100 text-indigo-800 border border-indigo-200">
                                                🛡️ MURNI
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="font-black text-slate-900 text-sm uppercase"><?= htmlspecialchars($tm['display_name']) ?></div>
                                    <div class="text-[10px] font-bold text-slate-500 mt-1">
                                        <?= count($tm['club_names'] ?? []) ?> Klub: <?= htmlspecialchars($clubsLabel) ?>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="text-[10px] font-black uppercase text-slate-500"><?= htmlspecialchars($tm['class_name'] ?? '-') ?></div>
                                    <div class="font-bold text-slate-800 mt-0.5">
                                        <?= !empty($tm['race_number']) ? htmlspecialchars($tm['race_number']) . ' - ' : '' ?><?= htmlspecialchars($tm['distance_name'] ?? '-') ?>
                                    </div>
                                    <div class="text-[10px] font-bold text-slate-500 mt-0.5">
                                        <?= htmlspecialchars($tm['group_name'] ?? '-') ?> • <?= htmlspecialchars($tm['class_gender'] ?? '-') ?>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="space-y-1.5">
                                        <?php foreach ($tm['members'] as $m): ?>
                                        <div class="flex items-center justify-between gap-2 bg-slate-50 border border-slate-200/80 rounded-lg px-2.5 py-1.5">
                                            <div>
                                                <span class="font-bold text-slate-800 uppercase"><?= htmlspecialchars($m['skater_name'] ?? '-') ?></span>
                                                <?php if (!empty($m['team_role'])): ?>
                                                    <span class="ml-1 px-1.5 py-0.5 rounded text-[8px] font-black uppercase <?= $m['team_role'] === 'cadangan' ? 'bg-amber-100 text-amber-700' : 'bg-indigo-100 text-indigo-700' ?>">
                                                        <?= htmlspecialchars($m['team_role']) ?>
                                                    </span>
                                                <?php endif; ?>
                                                <div class="text-[10px] font-semibold text-slate-500"><?= htmlspecialchars($m['club_name'] ?? '-') ?></div>
                                            </div>
                                            <form action="<?= getenv('APP_URL') ?>/roll/admin/entries/delete_entry/<?= (int)($m['entry_id'] ?? 0) ?>" method="POST" onsubmit="return confirm('Hapus anggota manual <?= htmlspecialchars(addslashes((string)($m['skater_name'] ?? ''))) ?> dari tim ini?');">
                                                <button type="submit" class="px-2 py-1 rounded bg-red-50 hover:bg-red-100 text-red-600 font-bold text-[9px] uppercase">Hapus</button>
                                            </form>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <?php if ($invCode !== ''): ?>
                                        <a href="<?= getenv('APP_URL') ?>/roll/admin/entries/manual_invoice_detail?invoice_code=<?= urlencode($invCode) ?>&event_id=<?= (int)$targetEventId ?>" class="font-black text-[11px] text-indigo-600 hover:underline block">
                                            <?= htmlspecialchars($invCode) ?>
                                        </a>
                                        <div class="mt-1 flex items-center gap-1.5 flex-wrap">
                                            <span class="inline-block px-2 py-0.5 rounded text-[9px] font-black uppercase <?= $payStat === 'Paid' ? 'bg-emerald-100 text-emerald-700' : ($payStat === 'Rejected' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700') ?>">
                                                <?= htmlspecialchars($payStat ?: 'Unpaid') ?>
                                            </span>
                                            <?php if ($payStat !== 'Paid'): ?>
                                                <form action="<?= getenv('APP_URL') ?>/roll/admin/entries/manual_invoice_action" method="POST" class="inline">
                                                    <input type="hidden" name="id" value="<?= (int)($tm['payment_id'] ?? 0) ?>">
                                                    <input type="hidden" name="invoice_code" value="<?= htmlspecialchars($invCode) ?>">
                                                    <input type="hidden" name="action" value="approve">
                                                    <input type="hidden" name="redirect_to" value="manual_add">
                                                    <button type="submit" class="px-2 py-0.5 rounded text-[9px] font-black uppercase bg-emerald-600 hover:bg-emerald-700 text-white transition" title="Tandai Lunas agar masuk Seeding &amp; printFull">
                                                        ✓ Tandai Lunas
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                        <?php if ($payStat !== 'Paid'): ?>
                                            <div class="text-[9px] font-bold text-amber-600 mt-1">Perlu Paid untuk masuk Race Book</div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="px-2 py-0.5 rounded text-[9px] font-black uppercase bg-emerald-50 text-emerald-700 border border-emerald-200">Admin Bypass</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <!-- INDIVIDU BYPASS ADMIN -->
            <?php if (!empty($mIndividu)): ?>
            <div id="ml_section_individu">
                <h3 class="text-xs font-black text-slate-500 uppercase tracking-widest mb-3">Entri Individu (Bypass Admin)</h3>
                <div class="overflow-x-auto rounded-2xl border border-slate-200">
                    <table class="w-full text-left text-xs text-slate-600">
                        <thead class="bg-slate-50 text-[10px] uppercase font-black text-slate-400 tracking-widest border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-3">Nama Atlet</th>
                                <th class="px-4 py-3">Klub Asal</th>
                                <th class="px-4 py-3">Kelas / Nomor Lomba</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($mIndividu as $ind):
                                $indInv = trim((string)($ind['manual_invoice_code'] ?? ''));
                                $indPay = trim((string)($ind['payment_status'] ?? ''));
                                $indSearch = strtolower(
                                    ($ind['skater_name'] ?? '') . ' ' .
                                    ($ind['club_name'] ?? '') . ' ' .
                                    ($ind['class_name'] ?? '') . ' ' .
                                    ($ind['distance_name'] ?? '') . ' ' .
                                    ($ind['group_name'] ?? '') . ' ' .
                                    $indInv . ' individu'
                                );
                            ?>
                            <tr class="ml-item hover:bg-slate-50/70" data-kind="individu" data-search="<?= htmlspecialchars($indSearch, ENT_QUOTES) ?>">
                                <td class="px-4 py-3 font-bold text-slate-800 uppercase">
                                    <?= htmlspecialchars($ind['skater_name'] ?? '-') ?>
                                    <span class="ml-1 text-[10px] font-bold <?= ($ind['gender'] ?? '') === 'M' ? 'text-blue-600' : 'text-pink-600' ?>">
                                        (<?= ($ind['gender'] ?? '') === 'M' ? 'Putra' : 'Putri' ?>)
                                    </span>
                                </td>
                                <td class="px-4 py-3 font-semibold text-slate-600"><?= htmlspecialchars($ind['club_name'] ?? '-') ?></td>
                                <td class="px-4 py-3">
                                    <span class="text-[10px] font-black uppercase text-slate-400"><?= htmlspecialchars($ind['class_name'] ?? '-') ?></span>
                                    <div class="font-bold text-slate-800">
                                        <?= !empty($ind['race_number']) ? htmlspecialchars($ind['race_number']) . ' - ' : '' ?><?= htmlspecialchars($ind['distance_name'] ?? '-') ?>
                                        <span class="text-slate-500 font-semibold">(<?= htmlspecialchars($ind['group_name'] ?? '-') ?>)</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <?php if ($indInv !== ''): ?>
                                        <a href="<?= getenv('APP_URL') ?>/roll/admin/entries/manual_invoice_detail?invoice=<?= urlencode($indInv) ?>&event_id=<?= (int)$targetEventId ?>" class="font-bold text-indigo-600 hover:underline"><?= htmlspecialchars($indInv) ?></a>
                                        <span class="ml-1 px-1.5 py-0.5 rounded text-[9px] font-black uppercase bg-slate-100 text-slate-700"><?= htmlspecialchars($indPay ?: 'Unpaid') ?></span>
                                    <?php else: ?>
                                        <span class="px-2 py-0.5 rounded text-[9px] font-black uppercase bg-blue-50 text-blue-700 border border-blue-200">Bypass Admin</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <form action="<?= getenv('APP_URL') ?>/roll/admin/entries/delete_entry/<?= (int)($ind['entry_id'] ?? 0) ?>" method="POST" onsubmit="return confirm('Hapus entri manual <?= htmlspecialchars(addslashes((string)($ind['skater_name'] ?? ''))) ?>?');">
                                        <button type="submit" class="px-2.5 py-1 rounded bg-red-50 hover:bg-red-100 text-red-600 font-bold text-[10px] uppercase">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <div id="ml_empty_filtered" class="hidden p-6 bg-slate-50 border border-dashed border-slate-200 rounded-2xl text-center text-xs font-bold text-slate-400 uppercase tracking-widest mt-4">
                Tidak ada entri yang cocok dengan filter atau kata kunci pencarian.
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
const eventYear = <?= (int)\App\Helpers\DateHelper::getEventYear($event['event_date_start'] ?? null) ?>;
const allClasses = <?= json_encode($classes) ?>;
const allowTeamKuMix = <?= !empty($event['allow_team_ku_mix']) ? 'true' : 'false' ?>;
const teamQuotas = <?= json_encode($teamQuotas ?? \App\Helpers\RollTeamHelper::getDefaultQuotas()) ?>;
const teamRegisteredByClass = <?= json_encode($teamRegisteredByClass ?? []) ?>;

function getTeamQuotaForDistance(distanceName) {
    const d = (distanceName || '').toLowerCase().trim();
    let type = 'relay';
    if (d.includes('pair')) type = 'pair';
    else if (/\bttt\b/.test(d) || d.includes('team time trial') || d.includes('team sprint')) type = 'ttt';
    const cfg = (teamQuotas && teamQuotas[type]) ? teamQuotas[type] : { inti: 3, cadangan: 1 };
    const inti = Math.max(1, parseInt(cfg.inti ?? 1, 10));
    const cadangan = Math.max(0, parseInt(cfg.cadangan ?? 0, 10));
    return { type, inti, cadangan, min: inti, max: inti + cadangan };
}
const ageGroups = <?php
    $agList = [];
    foreach($classes as $c) {
        if(!isset($agList[$c['age_group_id']])) {
            $agList[$c['age_group_id']] = [
                'id' => $c['age_group_id'], 
                'name' => $c['group_name'],
                'min' => $c['min_year'] ?? 0,
                'max' => $c['max_year'] ?? 99
            ];
        }
    }
    echo json_encode(array_values($agList));
?>;

let athletesCache = {}; // { club_id: [ athletes array ] }

function switchTab(tab) {
    document.getElementById('form_individu').classList.add('hidden');
    document.getElementById('form_team').classList.add('hidden');
    document.getElementById('form_token').classList.add('hidden');
    
    document.getElementById('tab_btn_individu').className = 'px-6 py-3 bg-white text-slate-500 border border-slate-200 rounded-xl font-black text-xs hover:bg-slate-50 transition uppercase tracking-widest';
    document.getElementById('tab_btn_team').className = 'px-6 py-3 bg-white text-slate-500 border border-slate-200 rounded-xl font-black text-xs hover:bg-slate-50 transition uppercase tracking-widest';
    document.getElementById('tab_btn_token').className = 'px-6 py-3 bg-white text-emerald-600 border border-emerald-200 rounded-xl font-black text-xs hover:bg-emerald-50 transition uppercase tracking-widest ml-4 shadow-sm shadow-emerald-100';
    
    if (tab === 'token') {
        document.getElementById('form_token').classList.remove('hidden');
        document.getElementById('tab_btn_token').className = 'px-6 py-3 bg-emerald-600 text-white rounded-xl font-black text-xs shadow-lg shadow-emerald-200 hover:bg-emerald-700 transition uppercase tracking-widest ml-4';
    } else if (tab === 'individu') {
        document.getElementById('form_individu').classList.remove('hidden');
        document.getElementById('tab_btn_individu').className = 'px-6 py-3 bg-blue-600 text-white rounded-xl font-black text-xs shadow-lg shadow-blue-200 hover:bg-blue-700 transition uppercase tracking-widest';
    } else if (tab === 'team') {
        document.getElementById('form_team').classList.remove('hidden');
        document.getElementById('tab_btn_team').className = 'px-6 py-3 bg-indigo-600 text-white rounded-xl font-black text-xs shadow-lg shadow-indigo-200 hover:bg-indigo-700 transition uppercase tracking-widest';
    } else if (tab === 'token') {
        document.getElementById('form_token').classList.remove('hidden');
        document.getElementById('tab_btn_token').className = 'px-6 py-3 bg-emerald-600 text-white rounded-xl font-black text-xs shadow-lg shadow-emerald-200 transition uppercase tracking-widest ml-4';
    }
}

function loadAthletes(clubId, targetSelectId) {
    const select = document.getElementById(targetSelectId);
    select.innerHTML = '<option value="">- Memuat... -</option>';
    select.disabled = true;

    if (!clubId) {
        select.innerHTML = '<option value="">- Pilih Atlet -</option>';
        if (targetSelectId === 'indv_skater_select') onSkaterSelect(select);
        if (targetSelectId.startsWith('team_skater')) validateTeamMembers();
        return;
    }

    if (athletesCache[clubId]) {
        populateAthleteSelect(targetSelectId, athletesCache[clubId]);
        return;
    }

    fetch(`<?= getenv('APP_URL') ?>/roll/admin/entries/get_athletes_by_club?club_id=${clubId}`)
        .then(res => res.json())
        .then(data => {
            athletesCache[clubId] = data;
            populateAthleteSelect(targetSelectId, data);
        })
        .catch(err => {
            console.error('Fetch error:', err);
            select.innerHTML = '<option value="">- Gagal Memuat -</option>';
        });
}

function populateAthleteSelect(targetSelectId, data) {
    const select = document.getElementById(targetSelectId);
    select.innerHTML = '<option value="">- Pilih Atlet -</option>';
    
    // Jika mode Tim, filter umur/gender/terdaftar berdasarkan nomor lomba terpilih
    let minAge = 0, maxAge = 99, targetGender = '', isTeamEksebisi = false, registeredIds = new Set();
    const isTeam = targetSelectId.startsWith('team_');
    if (isTeam) {
        const teamKuSelect = document.getElementById('team_ku_select');
        if (teamKuSelect.value) {
            const ag = ageGroups.find(a => a.id == teamKuSelect.value);
            if (ag) { minAge = ag.min; maxAge = ag.max; }
        }
        const teamClassSelect = document.getElementById('team_class_select');
        if (teamClassSelect.value) {
            const cls = allClasses.find(c => c.id == teamClassSelect.value);
            if (cls && cls.gender) targetGender = cls.gender.toLowerCase();
            if (cls && (cls.category_name || '').toUpperCase() === 'EKSEBISI') isTeamEksebisi = true;
            const regArr = teamRegisteredByClass[String(teamClassSelect.value)] || [];
            registeredIds = new Set(regArr.map(id => String(id)));
        }
    }

    data.forEach(a => {
        const dobYear = a.birth_date ? parseInt(a.birth_date.split('-')[0], 10) : 0;
        let age = (dobYear >= 1900) ? Math.max(0, eventYear - dobYear) : 0;
        if (a.is_pon_veteran == '1') age = 25;
        const genderText = a.gender === 'M' ? 'Putra' : 'Putri';
        
        const opt = document.createElement('option');
        opt.value = a.id;
        opt.dataset.dob = a.birth_date;
        opt.dataset.age = age;
        opt.dataset.gender = a.gender;
        opt.textContent = `${a.skater_name} (${age} Thn, ${genderText})`;
        
        // Logika disable untuk Tim berdasarkan sudah terdaftar / umur (saat Mix KU OFF) / gender
        if (isTeam) {
            if (registeredIds.has(String(a.id))) {
                opt.disabled = true;
                opt.textContent += ' [Sudah terdaftar]';
            } else if (!allowTeamKuMix && !isTeamEksebisi && maxAge !== 99 && (age < minAge || age > maxAge)) {
                opt.disabled = true;
                opt.textContent += ' [Umur tidak sesuai]';
            } else if (targetGender === 'putra' && a.gender === 'F') {
                opt.disabled = true;
                opt.textContent += ' [Khusus Putra]';
            } else if (targetGender === 'putri' && a.gender === 'M') {
                opt.disabled = true;
                opt.textContent += ' [Khusus Putri]';
            }
            opt.dataset.baseDisabled = opt.disabled ? '1' : '0';
            opt.dataset.baseLabel = opt.textContent;
        }

        select.appendChild(opt);
    });
    
    select.disabled = false;
    if (!isTeam) onSkaterSelect(select);
    else validateTeamMembers();
}

// --- LOGIKA INDIVIDU ---
let currentSkaterEntries = [];
let currentLockedCat = null;

function onSkaterSelect(sel) {
    const info = document.getElementById('indv_athlete_info');
    const container = document.getElementById('indv_class_container');
    const catSel = document.getElementById('indv_cat_select');
    
    currentSkaterEntries = [];
    currentLockedCat = null;
    catSel.disabled = false;
    catSel.value = "";
    container.innerHTML = '<div class="text-xs text-slate-400 italic text-center p-2">- Lengkapi Kategori Terlebih Dahulu -</div>';
    checkIndvForm();

    if (sel.value) {
        const opt = sel.options[sel.selectedIndex];
        document.getElementById('indv_skater_dob').innerText = opt.dataset.dob;
        document.getElementById('indv_skater_age').innerText = opt.dataset.age;
        document.getElementById('indv_skater_gender').innerText = opt.dataset.gender === 'M' ? 'Putra' : 'Putri';
        info.classList.remove('hidden');

        // Panggil history atlet
        fetch(`<?= getenv('APP_URL') ?>/roll/admin/entries/get_athlete_entries?skater_id=${sel.value}&event_id=${<?= $targetEventId ?>}`)
            .then(res => res.json())
            .then(data => {
                if (data.race_class_ids && data.race_class_ids.length > 0) {
                    currentSkaterEntries = data.race_class_ids;
                    currentLockedCat = data.locked_cat_id;
                    
                    if (currentLockedCat) {
                        catSel.value = currentLockedCat;
                        catSel.disabled = true; // Kunci kategori agar tidak bisa diubah jika sudah punya lomba
                        filterIndvClasses();
                    }
                }
            })
            .catch(err => console.error("Error fetching athlete history:", err));

    } else {
        info.classList.add('hidden');
    }
}

function filterIndvClasses() {
    const skaterSel = document.getElementById('indv_skater_select');
    const catSel = document.getElementById('indv_cat_select');
    const container = document.getElementById('indv_class_container');
    const btn = document.getElementById('btn_submit_indv');
    
    container.innerHTML = '';
    btn.disabled = true;
    btn.className = 'px-8 py-3 bg-slate-300 text-white rounded-xl font-black uppercase tracking-widest text-xs transition cursor-not-allowed';

    if (!skaterSel.value || !catSel.value) {
        container.innerHTML = '<div class="text-xs text-slate-400 italic text-center p-2">- Lengkapi Atlet & Kategori -</div>';
        return;
    }

    // Jika ada form submit, pastikan hidden input cat_id dikirim kalau selectnya disabled
    if (catSel.disabled) {
        let hiddenInput = document.getElementById('hidden_indv_cat_id');
        if (!hiddenInput) {
            hiddenInput = document.createElement('input');
            hiddenInput.type = 'hidden';
            hiddenInput.id = 'hidden_indv_cat_id';
            hiddenInput.name = 'indv_cat_id'; // Nama name bebas karena tak ditangkap backend
            document.getElementById('form_individu').querySelector('form').appendChild(hiddenInput);
        }
        hiddenInput.value = catSel.value;
    }

    const opt = skaterSel.options[skaterSel.selectedIndex];
    const age = parseInt(opt.dataset.age);
    const gender = opt.dataset.gender;
    const catId = catSel.value;
    let validCount = 0;

    allClasses.forEach(c => {
        const dName = (c.distance_name || '').toLowerCase();
        if (dName.includes('relay') || dName.includes('team') || dName.includes('pair')) return; // Abaikan relay

        if (c.class_cat_id == catId) {
            const isChecked = currentSkaterEntries.some(id => String(id) === String(c.id));
            
            const minYear = c.min_year ? parseInt(c.min_year) : 0;
            const maxYear = c.max_year ? parseInt(c.max_year) : 99;
            let matchesAge = (age >= minYear && age <= maxYear);
            const catGender = (c.gender || '').toLowerCase();
            let matchesGender = ((catGender === 'putra' && gender === 'M') || (catGender === 'putri' && gender === 'F') || catGender === 'campuran');
            
            const isEks = (c.category_name === 'EKSEBISI');
            if ((matchesAge && matchesGender) || isChecked || isEks) {
                const eksLabel = isEks ? ' <span class="ml-2 bg-red-100 text-red-600 px-1.5 py-0.5 rounded font-black text-[9px] uppercase tracking-widest border border-red-200">EKSEBISI</span>' : '';
                const labelText = (c.race_number ? c.race_number + ' - ' : '') + c.distance_name + ' (' + c.group_name + ')' + (!matchesAge || !matchesGender ? ' ⚠️ [Diluar Umur/Gender]' : '') + eksLabel;
                const bgClass = isChecked ? 'bg-blue-50 border-blue-200' : (isEks ? 'hover:bg-red-50 border-transparent border-l-4 border-l-red-500' : 'hover:bg-slate-100 border-transparent');
                
                const label = document.createElement('label');
                label.className = `flex items-center justify-between p-3 rounded-lg cursor-pointer transition border ${bgClass}`;
                    label.innerHTML = `
                        <div class="flex items-center gap-3">
                            <input type="checkbox" name="race_class_id[]" value="${c.id}" ${isChecked ? 'checked' : ''} class="w-4 h-4 text-blue-600 rounded border-slate-300 focus:ring-blue-500 indv-cb" onchange="checkIndvForm(this)">
                            <span class="text-xs font-bold text-slate-700 uppercase">${labelText}</span>
                        </div>
                        ${isChecked ? '<span class="text-[9px] font-black uppercase text-blue-600 tracking-widest bg-blue-100 px-2 py-1 rounded">TERDAFTAR</span>' : ''}
                    `;
                    container.appendChild(label);
                    validCount++;
            }
        }
    });

    if (validCount === 0) {
        container.innerHTML = '<div class="text-xs text-red-400 italic text-center p-2 font-bold">- Tidak ada kelas lomba untuk umur/gender atlet ini pada kategori terpilih -</div>';
    } else {
        // Cek awal tombol simpan
        checkIndvForm(null);
    }
}

function checkIndvForm(changedCheckbox = null) {
    if (changedCheckbox) {
        const lbl = changedCheckbox.closest('label');
        if (changedCheckbox.checked) {
            lbl.classList.add('bg-blue-50', 'border-blue-200');
            lbl.classList.remove('hover:bg-slate-100', 'border-transparent');
        } else {
            lbl.classList.remove('bg-blue-50', 'border-blue-200');
            lbl.classList.add('hover:bg-slate-100', 'border-transparent');
        }
    }

    const checked = document.querySelectorAll('.indv-cb:checked').length;
    const btn = document.getElementById('btn_submit_indv');
    
    // Walaupun checked = 0, kita izinkan save jika sebelumnya ada entry (artinya Hapus Semua)
    if (checked > 0 || currentSkaterEntries.length > 0) {
        btn.disabled = false;
        btn.className = 'px-8 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-black uppercase tracking-widest text-xs shadow-lg shadow-blue-200 transition cursor-pointer';
        if (checked === 0) {
            btn.innerText = "Simpan (Hapus Semua Lomba)";
            btn.className = 'px-8 py-3 bg-red-600 hover:bg-red-700 text-white rounded-xl font-black uppercase tracking-widest text-xs shadow-lg shadow-red-200 transition cursor-pointer';
        } else {
            btn.innerText = "Simpan Individu";
        }
    } else {
        btn.disabled = true;
        btn.className = 'px-8 py-3 bg-slate-300 text-white rounded-xl font-black uppercase tracking-widest text-xs transition cursor-not-allowed';
    }
}

// --- LOGIKA TIM / RELAY ---
function filterTeamKU() {
    const catId = document.getElementById('team_cat_select').value;
    const kuSelect = document.getElementById('team_ku_select');
    const classSelect = document.getElementById('team_class_select');
    
    kuSelect.innerHTML = '<option value="">- Pilih KU -</option>';
    classSelect.innerHTML = '<option value="">- Pilih Nomor Lomba -</option>';
    kuSelect.disabled = true;
    classSelect.disabled = true;
    document.getElementById('team_class_info').classList.add('hidden');
    
    // Refresh club lists to apply constraints if needed (or reset them)
    document.querySelectorAll('.team-skater-select').forEach(sel => {
        sel.innerHTML = '<option value="">- Pilih Atlet -</option>';
    });

    if (!catId) return;

    let validKUs = new Set();
    allClasses.forEach(c => {
        const dName = (c.distance_name || '').toLowerCase();
        if (c.class_cat_id == catId && (dName.includes('relay') || dName.includes('team') || dName.includes('pair'))) {
            validKUs.add(c.age_group_id);
        }
    });

    if (validKUs.size > 0) {
        kuSelect.disabled = false;
        ageGroups.forEach(ag => {
            if (validKUs.has(ag.id)) {
                const opt = document.createElement('option');
                opt.value = ag.id;
                opt.textContent = ag.name + ` (${ag.min} - ${ag.max} Thn)`;
                kuSelect.appendChild(opt);
            }
        });
    } else {
        kuSelect.innerHTML = '<option value="">- Tidak ada Relay di Kategori ini -</option>';
    }
}

function filterTeamClasses() {
    const catId = document.getElementById('team_cat_select').value;
    const kuId = document.getElementById('team_ku_select').value;
    const classSelect = document.getElementById('team_class_select');
    
    classSelect.innerHTML = '<option value="">- Pilih Nomor Lomba -</option>';
    classSelect.disabled = true;
    document.getElementById('team_class_info').classList.add('hidden');
    
    // Re-populate skaters to apply age limits
    for(let i=1; i<=4; i++) {
        const clubId = document.getElementById('team_club_select_'+i).value;
        if(clubId) loadAthletes(clubId, 'team_skater_select_'+i);
    }

    if (!catId || !kuId) return;

    let hasClasses = false;
    allClasses.forEach(c => {
        const dName = (c.distance_name || '').toLowerCase();
        if (c.class_cat_id == catId && c.age_group_id == kuId && (dName.includes('relay') || dName.includes('team') || dName.includes('pair'))) {
            hasClasses = true;
            const opt = document.createElement('option');
            opt.value = c.id;
            opt.textContent = (c.race_number ? c.race_number + ' - ' : '') + c.distance_name + ' (' + c.gender + ')';
            classSelect.appendChild(opt);
        }
    });

    if (hasClasses) classSelect.disabled = false;
}

function updateTeamGenderRule() {
    const classId = document.getElementById('team_class_select').value;
    const info = document.getElementById('team_class_info');
    const span = document.getElementById('team_rule_gender');
    
    if (classId) {
        const c = allClasses.find(x => x.id == classId);
        if (c) {
            span.innerText = c.gender.toUpperCase();
            info.classList.remove('hidden');
            
            const q = getTeamQuotaForDistance(c.distance_name);
            for(let i=1; i<=4; i++) {
                const labelEl = document.getElementById('team_req_label_' + i);
                const selectEl = document.getElementById('team_skater_select_' + i);
                const clubEl = document.getElementById('team_club_select_' + i);
                
                if (i <= q.inti) {
                    labelEl.className = 'text-[9px] text-red-400 mt-1 italic text-right';
                    labelEl.innerText = 'Wajib Diisi (Inti)';
                    clubEl.disabled = false;
                } else if (i <= q.max) {
                    labelEl.className = 'text-[9px] text-amber-600 font-bold mt-1 italic text-right';
                    labelEl.innerText = 'Cadangan (Opsional)';
                    clubEl.disabled = false;
                } else {
                    labelEl.className = 'text-[9px] text-slate-400 mt-1 italic text-right';
                    labelEl.innerText = 'Tidak Tersedia';
                    clubEl.value = '';
                    selectEl.value = '';
                    clubEl.disabled = true;
                    selectEl.disabled = true;
                }
            }
        }
    } else {
        info.classList.add('hidden');
        // Reset
        for(let i=1; i<=4; i++) {
            const labelEl = document.getElementById('team_req_label_' + i);
            const clubEl = document.getElementById('team_club_select_' + i);
            clubEl.disabled = false;
            if (i <= 2) {
                labelEl.className = 'text-[9px] text-red-400 mt-1 italic text-right';
                labelEl.innerText = 'Wajib Diisi';
            } else {
                labelEl.className = 'text-[9px] text-slate-400 mt-1 italic text-right';
                labelEl.innerText = 'Opsional';
            }
        }
    }
    
    // Re-populate skaters to apply gender limits
    for(let i=1; i<=4; i++) {
        const clubId = document.getElementById('team_club_select_'+i).value;
        if(clubId) loadAthletes(clubId, 'team_skater_select_'+i);
    }
    validateTeamMembers();
}

function syncTeamSkaterOptions() {
    const selects = Array.from(document.querySelectorAll('.team-skater-select'));
    const chosenMap = new Map();
    selects.forEach(sel => {
        if (sel.disabled || !sel.value) return;
        const val = String(sel.value);
        if (chosenMap.has(val)) {
            sel.value = '';
        } else {
            chosenMap.set(val, sel);
        }
    });

    selects.forEach(sel => {
        const curVal = String(sel.value || '');
        Array.from(sel.options).forEach(opt => {
            if (!opt.value) return;
            const val = String(opt.value);
            const baseDisabled = opt.dataset.baseDisabled === '1';
            const baseLabel = opt.dataset.baseLabel || opt.textContent;
            const owner = chosenMap.get(val);
            if (owner && owner !== sel && val !== curVal) {
                opt.disabled = true;
                opt.textContent = `${baseLabel} [Sudah dipilih]`;
            } else {
                opt.disabled = baseDisabled;
                opt.textContent = baseLabel;
            }
        });
    });
}

function validateTeamMembers() {
    syncTeamSkaterOptions();

    const btn = document.getElementById('btn_submit_team');
    const classId = document.getElementById('team_class_select').value;
    const selectedIds = new Set();
    
    document.querySelectorAll('.team-skater-select').forEach(sel => {
        if (!sel.disabled && sel.value) selectedIds.add(String(sel.value));
    });
    const selectedCount = selectedIds.size;

    let isValid = false;

    if (classId) {
        const c = allClasses.find(x => x.id == classId);
        if (c) {
            const q = getTeamQuotaForDistance(c.distance_name);
            isValid = (selectedCount >= q.min && selectedCount <= q.max);
        }
    }

    if (classId && isValid) {
        btn.disabled = false;
        btn.className = 'px-8 py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-black uppercase tracking-widest text-xs shadow-lg shadow-indigo-200 transition cursor-pointer';
    } else {
        btn.disabled = true;
        btn.className = 'px-8 py-3 bg-slate-300 text-white rounded-xl font-black uppercase tracking-widest text-xs transition cursor-not-allowed';
    }
}

<?php if(isset($_GET['form'])): ?>
// Buka tab terakhir secara otomatis
window.addEventListener('DOMContentLoaded', function() {
    switchTab('<?= htmlspecialchars($_GET['form']) ?>');
});
<?php endif; ?>
</script>

<script>
function toggleTokenGlobal(cb) {
    const isOpen = cb.checked ? 1 : 0;
    fetch(`<?= getenv('APP_URL') ?>/roll/admin/entries/toggle_token_registration`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `event_id=<?= $targetEventId ?>&is_open=${isOpen}`
    })
    .then(res => res.json())
    .then(data => {
        if (!data.success) {
            alert('Gagal mengubah status: ' + (data.message || 'Unknown error'));
            cb.checked = !cb.checked; // revert
        }
    })
    .catch(err => {
        alert('Terjadi kesalahan koneksi.');
        cb.checked = !cb.checked; // revert
    });
}

let activeManualFilter = 'all';
function filterManualList(kind) {
    if (kind !== undefined) {
        activeManualFilter = kind;
        document.querySelectorAll('.ml-filter-btn').forEach(btn => {
            btn.classList.remove('ring-2', 'ring-slate-900', 'ring-offset-1');
        });
        const activeBtn = document.getElementById('ml_btn_' + activeManualFilter);
        if (activeBtn) {
            activeBtn.classList.add('ring-2', 'ring-slate-900', 'ring-offset-1');
        }
    }

    const q = (document.getElementById('manual_list_search')?.value || '').trim().toLowerCase();
    let visTeams = 0;
    let visIndiv = 0;

    document.querySelectorAll('.ml-item').forEach(row => {
        const rowKind = row.dataset.kind || '';
        const blob = row.dataset.search || '';
        const kindMatch = (activeManualFilter === 'all') || (rowKind === activeManualFilter);
        const qMatch = !q || blob.includes(q);
        const show = kindMatch && qMatch;
        row.classList.toggle('hidden', !show);
        if (show) {
            if (rowKind === 'individu') visIndiv++;
            else visTeams++;
        }
    });

    const secTeams = document.getElementById('ml_section_teams');
    const secIndiv = document.getElementById('ml_section_individu');
    const emptyBox = document.getElementById('ml_empty_filtered');
    if (secTeams) secTeams.classList.toggle('hidden', visTeams === 0);
    if (secIndiv) secIndiv.classList.toggle('hidden', visIndiv === 0);
    if (emptyBox) emptyBox.classList.toggle('hidden', (visTeams + visIndiv) > 0);
}
</script>
