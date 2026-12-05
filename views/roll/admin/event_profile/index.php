<div class="-m-6 p-6 min-h-[calc(100vh-4rem)] bg-white text-slate-800 font-sans">
    <div class="max-w-7xl mx-auto space-y-6">
        
        <!-- Flash Messages (Universal Toast) -->
        <?php if (isset($_SESSION['flash_message'])): ?>
            <div id="toast-message" class="fixed bottom-10 right-10 z-[9999] min-w-[300px] p-4 rounded-xl border <?= $_SESSION['flash_type'] === 'success' ? 'bg-emerald-600 border-emerald-500 text-white' : 'bg-red-600 border-red-500 text-white' ?> flex items-center justify-between shadow-2xl transition-all duration-500 transform translate-y-0 opacity-100">
                <div class="flex items-center space-x-3">
                    <span class="text-xl"><?= $_SESSION['flash_type'] === 'success' ? '✅' : '⚠️' ?></span>
                    <span class="font-bold tracking-wide"><?= $_SESSION['flash_message'] ?></span>
                </div>
                <button onclick="this.parentElement.style.opacity='0'; setTimeout(()=>this.parentElement.remove(), 500)" class="text-2xl ml-6 hover:text-slate-200 transition-colors">&times;</button>
            </div>
            <script>
                setTimeout(() => {
                    let toast = document.getElementById('toast-message');
                    if(toast) {
                        toast.style.opacity = '0';
                        toast.style.transform = 'translateY(20px)';
                        setTimeout(() => toast.remove(), 500);
                    }
                }, 4000);
            </script>
            <?php unset($_SESSION['flash_message']); unset($_SESSION['flash_type']); ?>
        <?php endif; ?>

        <!-- HEADER -->
        <div class="bg-gradient-to-r from-slate-800 to-slate-900 rounded-2xl p-8 border border-slate-200/50 shadow-2xl relative overflow-hidden">
            <div class="absolute top-0 right-0 p-8 opacity-10">
                <span class="text-9xl">🏛️</span>
            </div>
            <div class="relative z-10 flex flex-col md:flex-row justify-between items-start md:items-center">
                <div>
                    <h1 class="text-4xl font-black text-transparent bg-clip-text bg-gradient-to-r from-blue-400 to-indigo-300 tracking-tight uppercase">Setup Kejuaraan</h1>
                    <p class="text-slate-500 mt-2 font-medium">Pengaturan Profil Utama</p>
                </div>
                <?php if(!empty($row)): ?>
                <div class="mt-4 md:mt-0 flex flex-wrap gap-2 md:gap-4">
                    <button type="button" onclick="openLandingModal()" class="bg-purple-600 hover:bg-purple-500 text-white font-bold py-3 px-6 rounded-lg shadow-lg hover:shadow-purple-500/25 transition-all flex items-center uppercase tracking-widest text-sm">
                        <span class="mr-2">🌍</span> Atur Landing Page
                    </button>
                    <button type="button" onclick="document.getElementById('profile-form').submit()" class="bg-blue-600 hover:bg-blue-500 text-white font-bold py-3 px-6 rounded-lg shadow-lg hover:shadow-blue-500/25 transition-all flex items-center uppercase tracking-widest text-sm">
                        <span class="mr-2">💾</span> Simpan Profil & Gambar
                    </button>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if(empty($row)): ?>
            <div class="bg-slate-50 rounded-2xl border border-slate-200 shadow-md p-12 text-center">
                <span class="text-6xl mb-4 block">⚠️</span>
                <h3 class="text-xl font-bold text-slate-600 mb-2">Tidak Ada Event Aktif</h3>
                <p class="text-slate-500">Silakan buat atau pilih event aktif melalui Dashboard terlebih dahulu.</p>
            </div>
        <?php else: ?>

        <div class="space-y-8">
            <!-- Profil Kejuaraan -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 w-full">
                <h3 class="text-lg font-bold text-slate-800 uppercase tracking-widest mb-4 border-b border-slate-200 pb-2">Profil Utama</h3>
                <form id="profile-form" action="<?= getenv('APP_URL') ?>/roll/admin/events/update_profile" method="POST" enctype="multipart/form-data" class="space-y-6">
                    <input type="hidden" name="event_id" value="<?= $row['id'] ?>">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <div class="md:col-span-2 lg:col-span-3">
                            <label class="block text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">Nama Kejuaraan</label>
                            <input type="text" name="event_name" value="<?= htmlspecialchars($row['event_name'] ?? '') ?>" class="w-full bg-white border border-slate-200 rounded-lg px-4 py-2 text-slate-800 focus:ring-2 focus:ring-blue-500" required>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">Mulai</label>
                            <input type="date" name="event_date_start" value="<?= htmlspecialchars($row['event_date_start'] ?? '') ?>" class="w-full bg-white border border-slate-200 rounded-lg px-4 py-2 text-slate-800 focus:ring-2 focus:ring-blue-500" required>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">Selesai</label>
                            <input type="date" name="event_date_end" value="<?= htmlspecialchars($row['event_date_end'] ?? '') ?>" class="w-full bg-white border border-slate-200 rounded-lg px-4 py-2 text-slate-800 focus:ring-2 focus:ring-blue-500" required>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">Lokasi (Opsional)</label>
                            <input type="text" name="event_location" value="<?= htmlspecialchars($row['event_location'] ?? '') ?>" class="w-full bg-white border border-slate-200 rounded-lg px-4 py-2 text-slate-800 focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">No. WA Admin (Format 628...)</label>
                            <input type="text" name="contact_phone" value="<?= htmlspecialchars($row['contact_phone'] ?? '') ?>" placeholder="6281234567890" class="w-full bg-white border border-slate-200 rounded-lg px-4 py-2 text-slate-800 focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">Status Kejuaraan</label>
                            <select name="status" class="w-full bg-white border border-slate-200 rounded-lg px-4 py-2 text-slate-800 focus:ring-2 focus:ring-blue-500 font-bold">
                                <option value="Draft" <?= (($row['status'] ?? 'Draft') == 'Draft') ? 'selected' : '' ?>>Draft (Sembunyikan)</option>
                                <option value="Published" <?= (($row['status'] ?? '') == 'Published') ? 'selected' : '' ?>>Published</option>
                                <option value="Open Registration" <?= (($row['status'] ?? '') == 'Open Registration') ? 'selected' : '' ?>>Open Registration (Terbuka Umum)</option>
                                <option value="Official Registration" <?= (($row['status'] ?? '') == 'Official Registration') ? 'selected' : '' ?>>Official Registration (Khusus Kontingen Resmi)</option>
                                <option value="Close Registration" <?= (($row['status'] ?? '') == 'Close Registration') ? 'selected' : '' ?>>Close Registration</option>
                                <option value="Running" <?= (($row['status'] ?? '') == 'Running') ? 'selected' : '' ?>>Running</option>
                                <option value="Finished" <?= (($row['status'] ?? '') == 'Finished') ? 'selected' : '' ?>>Finished</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">Model Partisipasi (Tipe Kejuaraan)</label>
                            <?php $partType = $row['participation_type'] ?? 'club'; ?>
                            <select name="participation_type" class="w-full bg-white border border-slate-200 rounded-lg px-4 py-2 text-slate-800 focus:ring-2 focus:ring-blue-500 font-bold">
                                <option value="club" <?= ($partType == 'club') ? 'selected' : '' ?>>Antar Club (Kejurklub / Terbuka)</option>
                                <option value="school" <?= ($partType == 'school') ? 'selected' : '' ?>>Antar Sekolah (Puspernas / O2SN / Pelajar)</option>
                                <option value="contingent_province" <?= ($partType == 'contingent_province') ? 'selected' : '' ?>>Antar Provinsi (Pra-PON / PON / Kejurnas)</option>
                                <option value="contingent_city" <?= ($partType == 'contingent_city') ? 'selected' : '' ?>>Antar Kota/Kabupaten (Porprov / Kejurda)</option>
                            </select>
                        </div>
                    </div>

                    <!-- SENTRALISASI PENGATURAN TARIF & KUOTA LOMBA -->
                    <div class="mb-6 pt-4 border-t border-slate-200">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
                            <div>
                                <h4 class="text-sm font-black text-slate-800 uppercase tracking-widest flex items-center gap-2">
                                    <span>💰 Sentralisasi Pengaturan Tarif & Kuota Lomba</span>
                                </h4>
                                <p class="text-[11px] text-slate-500 font-medium mt-0.5">Kelola tarif paket dasar, kuota dasar individu, biaya nomor tambahan, dan kuota tim. Batas maksimal nomor (limit) & status buka/tutup kategori diatur di menu <strong>Kelas Lomba</strong>.</p>
                            </div>
                            <a href="<?= getenv('APP_URL') ?>/roll/admin/events/classes?id=<?= $row['id'] ?>" class="bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 text-[10px] px-3 py-1 rounded-full font-bold self-start sm:self-auto flex items-center gap-1.5 transition">
                                <span>⚙️ Atur Limit di Kelas Lomba &rarr;</span>
                            </a>
                        </div>

                        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mb-5">
                            <!-- KARTU SPEED -->
                            <div class="bg-fuchsia-50/60 border border-fuchsia-200 rounded-2xl p-4 flex flex-col justify-between shadow-sm">
                                <div>
                                    <div class="flex items-center justify-between pb-3 border-b border-fuchsia-200/80 mb-3">
                                        <div class="flex items-center gap-2">
                                            <span class="w-2.5 h-2.5 rounded-full bg-fuchsia-600"></span>
                                            <span class="text-xs font-black text-fuchsia-900 uppercase tracking-wider">Kategori SPEED</span>
                                        </div>
                                        <span class="text-[9px] font-bold px-2 py-0.5 rounded-full <?= (!isset($row['is_speed_open']) || $row['is_speed_open']) ? 'bg-fuchsia-100 text-fuchsia-700' : 'bg-slate-200 text-slate-600' ?> uppercase">
                                            <?= (!isset($row['is_speed_open']) || $row['is_speed_open']) ? 'Buka' : 'Tutup' ?>
                                        </span>
                                    </div>

                                    <div class="space-y-3">
                                        <div class="grid grid-cols-2 gap-2">
                                            <div>
                                                <label class="block text-[9px] font-bold text-fuchsia-900 uppercase tracking-wider mb-1">Paket Basic (Rp)</label>
                                                <input type="number" name="fee_speed" value="<?= htmlspecialchars($row['fee_speed'] ?? '400000') ?>" class="w-full bg-white border border-fuchsia-200 rounded-lg px-2.5 py-1.5 text-xs font-black text-fuchsia-700 focus:ring-1 focus:ring-fuchsia-500 outline-none" required>
                                            </div>
                                            <div>
                                                <label class="block text-[9px] font-bold text-fuchsia-900 uppercase tracking-wider mb-1">Kuota Dasar (Ind)</label>
                                                <input type="number" name="quota_speed_basic" value="<?= htmlspecialchars($row['quota_speed_basic'] ?? 2) ?>" min="1" class="w-full bg-white border border-fuchsia-200 rounded-lg px-2.5 py-1.5 text-xs font-bold text-slate-700 text-center focus:ring-1 focus:ring-fuchsia-500 outline-none" required>
                                            </div>
                                        </div>

                                        <div>
                                            <label class="block text-[9px] font-bold text-fuchsia-900 uppercase tracking-wider mb-1">Biaya Nomor Tambahan (+Rp / nomor)</label>
                                            <input type="number" name="fee_speed_extra" value="<?= htmlspecialchars($row['fee_speed_extra'] ?? '200000') ?>" placeholder="Contoh: 200000" class="w-full bg-white border border-fuchsia-200 rounded-lg px-2.5 py-1.5 text-xs font-black text-fuchsia-700 focus:ring-1 focus:ring-fuchsia-500 outline-none">
                                        </div>
                                    </div>
                                </div>

                                <div class="mt-3 pt-2.5 border-t border-fuchsia-200/60 text-[9.5px] text-fuchsia-800 leading-tight">
                                    Paket Basic mencakup <span class="font-black"><?= $row['quota_speed_basic'] ?? 2 ?></span> nomor individu. Jika limit di Kelas Lomba lebih besar dari Kuota Dasar, kelebihannya otomatis ditagih biaya tambahan.
                                </div>
                            </div>

                            <!-- KARTU STANDAR -->
                            <div class="bg-amber-50/60 border border-amber-200 rounded-2xl p-4 flex flex-col justify-between shadow-sm">
                                <div>
                                    <div class="flex items-center justify-between pb-3 border-b border-amber-200/80 mb-3">
                                        <div class="flex items-center gap-2">
                                            <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                                            <span class="text-xs font-black text-amber-900 uppercase tracking-wider">Kategori STANDAR</span>
                                        </div>
                                        <span class="text-[9px] font-bold px-2 py-0.5 rounded-full <?= (!isset($row['is_std_open']) || $row['is_std_open']) ? 'bg-amber-100 text-amber-700' : 'bg-slate-200 text-slate-600' ?> uppercase">
                                            <?= (!isset($row['is_std_open']) || $row['is_std_open']) ? 'Buka' : 'Tutup' ?>
                                        </span>
                                    </div>

                                    <div class="space-y-3">
                                        <div class="grid grid-cols-2 gap-2">
                                            <div>
                                                <label class="block text-[9px] font-bold text-amber-900 uppercase tracking-wider mb-1">Paket Basic (Rp)</label>
                                                <input type="number" name="fee_standart" value="<?= htmlspecialchars($row['fee_standart'] ?? '350000') ?>" class="w-full bg-white border border-amber-200 rounded-lg px-2.5 py-1.5 text-xs font-black text-amber-600 focus:ring-1 focus:ring-amber-500 outline-none" required>
                                            </div>
                                            <div>
                                                <label class="block text-[9px] font-bold text-amber-900 uppercase tracking-wider mb-1">Kuota Dasar (Ind)</label>
                                                <input type="number" name="quota_std_basic" value="<?= htmlspecialchars($row['quota_std_basic'] ?? 2) ?>" min="1" class="w-full bg-white border border-amber-200 rounded-lg px-2.5 py-1.5 text-xs font-bold text-slate-700 text-center focus:ring-1 focus:ring-amber-500 outline-none" required>
                                            </div>
                                        </div>

                                        <div>
                                            <label class="block text-[9px] font-bold text-amber-900 uppercase tracking-wider mb-1">Biaya Nomor Tambahan (+Rp / nomor)</label>
                                            <input type="number" name="fee_standart_extra" value="<?= htmlspecialchars($row['fee_standart_extra'] ?? '0') ?>" placeholder="0 jika tidak ada tambahan" class="w-full bg-white border border-amber-200 rounded-lg px-2.5 py-1.5 text-xs font-black text-amber-600 focus:ring-1 focus:ring-amber-500 outline-none">
                                        </div>
                                    </div>
                                </div>

                                <div class="mt-3 pt-2.5 border-t border-amber-200/60 text-[9.5px] text-amber-800 leading-tight">
                                    Paket Basic mencakup <span class="font-black"><?= $row['quota_std_basic'] ?? 2 ?></span> nomor individu. Jika limit individu di Kelas Lomba sama dengan Kuota Dasar, atlet tidak dikenakan biaya tambahan.
                                </div>
                            </div>

                            <!-- KARTU PEMULA -->
                            <div class="bg-emerald-50/60 border border-emerald-200 rounded-2xl p-4 flex flex-col justify-between shadow-sm">
                                <div>
                                    <div class="flex items-center justify-between pb-3 border-b border-emerald-200/80 mb-3">
                                        <div class="flex items-center gap-2">
                                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                                            <span class="text-xs font-black text-emerald-900 uppercase tracking-wider">Kategori PEMULA</span>
                                        </div>
                                        <span class="text-[9px] font-bold px-2 py-0.5 rounded-full <?= (!isset($row['is_pemula_open']) || $row['is_pemula_open']) ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' ?> uppercase">
                                            <?= (!isset($row['is_pemula_open']) || $row['is_pemula_open']) ? 'Buka' : 'Tutup' ?>
                                        </span>
                                    </div>

                                    <div class="space-y-3">
                                        <div class="grid grid-cols-2 gap-2">
                                            <div>
                                                <label class="block text-[9px] font-bold text-emerald-900 uppercase tracking-wider mb-1">Paket Basic (Rp)</label>
                                                <input type="number" name="fee_pemula" value="<?= htmlspecialchars($row['fee_pemula'] ?? '250000') ?>" class="w-full bg-white border border-emerald-200 rounded-lg px-2.5 py-1.5 text-xs font-black text-emerald-600 focus:ring-1 focus:ring-emerald-500 outline-none" required>
                                            </div>
                                            <div>
                                                <label class="block text-[9px] font-bold text-emerald-900 uppercase tracking-wider mb-1">Kuota Dasar (Ind)</label>
                                                <input type="number" name="quota_pemula_basic" value="<?= htmlspecialchars($row['quota_pemula_basic'] ?? 2) ?>" min="1" class="w-full bg-white border border-emerald-200 rounded-lg px-2.5 py-1.5 text-xs font-bold text-slate-700 text-center focus:ring-1 focus:ring-emerald-500 outline-none" required>
                                            </div>
                                        </div>

                                        <div>
                                            <label class="block text-[9px] font-bold text-emerald-900 uppercase tracking-wider mb-1">Biaya Nomor Tambahan (+Rp / nomor)</label>
                                            <input type="number" name="fee_pemula_extra" value="<?= htmlspecialchars($row['fee_pemula_extra'] ?? '100000') ?>" placeholder="Contoh: 100000" class="w-full bg-white border border-emerald-200 rounded-lg px-2.5 py-1.5 text-xs font-black text-emerald-600 focus:ring-1 focus:ring-emerald-500 outline-none">
                                        </div>
                                    </div>
                                </div>

                                <div class="mt-3 pt-2.5 border-t border-emerald-200/60 text-[9.5px] text-emerald-800 leading-tight">
                                    Paket Basic mencakup <span class="font-black"><?= $row['quota_pemula_basic'] ?? 2 ?></span> nomor individu (misal 100m & 200m). Kelebihannya otomatis dihitung sebagai nomor tambahan dengan biaya ekstra.
                                </div>
                            </div>
                        </div>

                        <!-- EKSEBISI & ATURAN MIX -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl flex items-center justify-between">
                                <div>
                                    <h5 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Biaya Lomba Eksebisi</h5>
                                    <p class="text-[10px] text-slate-500 mt-0.5">Tarif pendaftaran flat untuk kategori khusus / eksebisi.</p>
                                </div>
                                <div class="w-40">
                                    <input type="number" name="fee_eksebisi" value="<?= htmlspecialchars($row['fee_eksebisi'] ?? '150000') ?>" class="w-full bg-white border border-slate-200 rounded-lg px-3 py-2 text-xs font-black text-red-600 focus:ring-1 focus:ring-red-500 outline-none text-right" required>
                                </div>
                            </div>

                            <div class="p-4 bg-indigo-50/70 border border-indigo-100 rounded-xl flex items-center justify-between">
                                <div class="pr-3">
                                    <h5 class="text-xs font-bold text-indigo-900 uppercase tracking-wider">Izinkan Pemula Ikut Kelas Standar</h5>
                                    <p class="text-[10px] text-indigo-700/80 mt-0.5">Atlet pemula dapat mendaftar standar sekaligus (dikenakan biaya 2x).</p>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer flex-shrink-0">
                                    <input type="checkbox" name="allow_pemula_standart_mix" value="1" class="sr-only peer" <?= !empty($row['allow_pemula_standart_mix']) ? 'checked' : '' ?>>
                                    <div class="w-12 h-6 bg-slate-300 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[3px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600 shadow-inner"></div>
                                </label>
                            </div>

                            <div class="p-4 bg-amber-50/70 border border-amber-200/80 rounded-xl flex items-center justify-between md:col-span-2">
                                <div class="pr-3">
                                    <h5 class="text-xs font-bold text-amber-900 uppercase tracking-wider">Izinkan Mix Kelompok Umur (Khusus Nomor Tim)</h5>
                                    <p class="text-[10px] text-amber-800/80 mt-0.5">Jika ON, atlet lintas Kelompok Umur dapat digabung dalam satu tim/relay/pair (berlaku di pendaftaran User, Token, &amp; Manual Admin). Nomor individu tetap ketat sesuai KU.</p>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer flex-shrink-0">
                                    <input type="checkbox" name="allow_team_ku_mix" value="1" class="sr-only peer" <?= !empty($row['allow_team_ku_mix']) ? 'checked' : '' ?>>
                                    <div class="w-12 h-6 bg-slate-300 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[3px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-amber-600 shadow-inner"></div>
                                </label>
                            </div>
                        </div>

                        <!-- KUOTA PEMAIN TIM (INTI & CADANGAN) -->
                        <div class="mt-5 pt-4 border-t border-slate-200/80">
                            <div class="mb-3">
                                <h5 class="text-xs font-black text-slate-800 uppercase tracking-wider flex items-center gap-2">
                                    <span>👥 Kuota Pemain Tim (Inti & Cadangan)</span>
                                </h5>
                                <p class="text-[10px] text-slate-500 mt-0.5">Atur jumlah pemain wajib (Inti) dan pemain cadangan (opsional) untuk masing-masing nomor lomba beregu.</p>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <?php
                                $teamCards = [
                                    ['key' => 'pair', 'title' => 'Pair', 'defInti' => 2, 'defCad' => 0, 'hint' => 'Nomor berpasangan (mis. Pair 500m)'],
                                    ['key' => 'ttt',  'title' => 'TTT',  'defInti' => 3, 'defCad' => 1, 'hint' => 'Team Time Trial / Team Sprint'],
                                    ['key' => 'relay','title' => 'Relay','defInti' => 3, 'defCad' => 1, 'hint' => 'Semua nomor estafet (Relay 1000m/1800m/3000m)'],
                                ];
                                foreach ($teamCards as $tc):
                                    $k = $tc['key'];
                                    $vInti = (int)($row["team_{$k}_inti"] ?? $tc['defInti']);
                                    $vCad  = (int)($row["team_{$k}_cadangan"] ?? $tc['defCad']);
                                ?>
                                <div class="bg-indigo-50/50 border border-indigo-200 rounded-xl p-3.5">
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="text-xs font-black text-indigo-900 uppercase tracking-wider"><?= $tc['title'] ?></span>
                                        <span class="text-[9px] font-bold text-indigo-700 bg-white border border-indigo-200 px-2 py-0.5 rounded-full">
                                            Total: <?= $vInti ?>–<?= $vInti + $vCad ?> Atlet
                                        </span>
                                    </div>
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label class="block text-[9px] font-bold text-indigo-900 uppercase tracking-wider mb-1">Pemain Inti</label>
                                            <input type="number" name="team_<?= $k ?>_inti" value="<?= $vInti ?>" min="1" class="w-full bg-white border border-indigo-200 rounded-lg px-2.5 py-1.5 text-xs font-bold text-slate-700 text-center focus:ring-1 focus:ring-indigo-500 outline-none" required>
                                        </div>
                                        <div>
                                            <label class="block text-[9px] font-bold text-indigo-900 uppercase tracking-wider mb-1">Cadangan</label>
                                            <input type="number" name="team_<?= $k ?>_cadangan" value="<?= $vCad ?>" min="0" class="w-full bg-white border border-indigo-200 rounded-lg px-2.5 py-1.5 text-xs font-bold text-slate-700 text-center focus:ring-1 focus:ring-indigo-500 outline-none" required>
                                        </div>
                                    </div>
                                    <p class="text-[9px] text-indigo-800/70 mt-2 leading-tight"><?= $tc['hint'] ?></p>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Rekening Pembayaran -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6 pt-4 border-t border-slate-200">
                        <div>
                            <label class="block text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">Nama Bank</label>
                            <input type="text" name="bank_name" value="<?= htmlspecialchars($row['bank_name'] ?? '') ?>" placeholder="Misal: BCA" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-4 py-2 text-slate-800 focus:ring-2 focus:ring-blue-500 font-bold" required>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">Nomor Rekening</label>
                            <input type="text" name="bank_account" value="<?= htmlspecialchars($row['bank_account'] ?? '') ?>" placeholder="Misal: 1234567890" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-4 py-2 text-slate-800 focus:ring-2 focus:ring-blue-500 font-bold" required>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">Atas Nama</label>
                            <input type="text" name="bank_account_name" value="<?= htmlspecialchars($row['bank_account_name'] ?? '') ?>" placeholder="Misal: Budi Santoso" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-4 py-2 text-slate-800 focus:ring-2 focus:ring-blue-500 font-bold" required>
                        </div>
                    </div>

                    <!-- Gambar / Media -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 pt-4 border-t border-slate-200">
                        <h4 class="text-sm font-bold text-slate-800 uppercase tracking-widest mb-2">Poster Kompetisi</h4>
                        <?php if (!empty($row['poster_image'])): ?>
                            <div class="mb-3">
                                <p class="text-xs text-slate-500 mb-1">Poster Saat Ini:</p>
                                <div class="relative inline-block group">
                                    <img src="<?= rtrim(getenv('APP_URL'), '/') ?>/uploads/logos/<?= ltrim(str_replace(['public/uploads/logos/', 'uploads/logos/'], '', $row['poster_image']), '/') ?>" class="h-32 rounded-lg border border-slate-200 shadow-sm object-cover" alt="Poster">
                                    <a href="<?= getenv('APP_URL') ?>/roll/admin/events/delete_poster?id=<?= $row['id'] ?>" onclick="return confirm('Hapus poster ini?');" class="absolute -top-2 -right-2 hidden group-hover:flex bg-red-500 text-white rounded-full w-6 h-6 items-center justify-center text-xs shadow-md hover:bg-red-600">&times;</a>
                                </div>
                            </div>
                        <?php endif; ?>
                        <input type="file" name="poster_image" accept="image/*" class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-bold file:bg-slate-700 file:text-slate-800 hover:file:bg-slate-600">
                        <p class="text-xs text-slate-500 mt-1">Satu gambar (JPG, PNG). Poster akan muncul di halaman publik.</p>
                    </div>

                        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                <h4 class="text-sm font-bold text-slate-800 uppercase tracking-widest">Logo Sponsor</h4>
                                <?php
                                $sponsorsArray = !empty($row['sponsor_logos']) ? json_decode($row['sponsor_logos'], true) : [];
                                if (!empty($sponsorsArray)):
                                ?>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <?php if (count($sponsorsArray) > 1): ?>
                                            <button type="button" onclick="reverseSponsorOrder()"
                                                    class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 text-[10px] font-black uppercase tracking-wider transition cursor-pointer"
                                                    title="Balik urutan sponsor kiri ↔ kanan">
                                                ⇄ Balik Urutan
                                            </button>
                                        <?php endif; ?>
                                        <a href="<?= getenv('APP_URL') ?>/roll/admin/events/normalize_sponsors?id=<?= $row['id'] ?>"
                                           onclick="return confirm('Rapikan & samakan ukuran seluruh logo sponsor ke standar 400x160?');"
                                           class="px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-[10px] font-black uppercase tracking-wider transition">
                                            ✨ Samakan Semua Ukuran
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <?php if (!empty($sponsorsArray)): ?>
                                <div class="mb-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                        <p class="text-[10px] text-slate-500 uppercase font-bold tracking-wider">
                                            Sponsor Saat Ini — Urutan Footer Kiri → Kanan (Geser / Drag atau klik ← →, klik ✂️ untuk Crop):
                                        </p>
                                        <span id="sponsorOrderStatus" class="text-[10px] font-bold text-slate-400"></span>
                                    </div>
                                    <div id="sponsorSortableList" class="flex flex-wrap gap-3 items-stretch">
                                        <?php
                                        $totalSponsors = count($sponsorsArray);
                                        foreach($sponsorsArray as $spIdx => $sponsorFile):
                                            $spUrl = rtrim(getenv('APP_URL'), '/') . '/' . ltrim(str_replace('public/', '', $sponsorFile), '/');
                                        ?>
                                            <div class="sponsor-sort-item relative group flex flex-col items-center gap-1.5 p-2 rounded-xl bg-slate-50 border border-slate-200 hover:border-blue-300 cursor-grab active:cursor-grabbing select-none transition"
                                                 draggable="true"
                                                 data-file="<?= htmlspecialchars($sponsorFile) ?>">
                                                <input type="hidden" name="sponsor_order[]" value="<?= htmlspecialchars($sponsorFile) ?>">
                                                <div class="flex items-center justify-between w-full text-[9px] font-black text-slate-400 px-0.5">
                                                    <span class="sponsor-order-badge px-1.5 py-0.5 rounded bg-slate-200/80 text-slate-700">#<?= $spIdx + 1 ?></span>
                                                    <span title="Tarik untuk menggeser posisi" class="tracking-tighter text-slate-400">⋮⋮ Geser</span>
                                                </div>
                                                <img src="<?= htmlspecialchars($spUrl) ?>"
                                                     draggable="false"
                                                     class="w-28 h-11 rounded bg-white border border-slate-200 object-contain object-center p-1 pointer-events-none"
                                                     alt="Sponsor">
                                                <div class="flex items-center gap-1 w-full justify-center">
                                                    <button type="button"
                                                            onclick="moveSponsorCard(this, -1)"
                                                            <?= $spIdx === 0 ? 'disabled' : '' ?>
                                                            title="Geser ke kiri"
                                                            class="btn-sponsor-left px-1.5 py-0.5 rounded bg-white hover:bg-slate-200 disabled:opacity-30 disabled:cursor-not-allowed text-slate-700 border border-slate-200 text-[9px] font-black transition cursor-pointer">
                                                        ←
                                                    </button>
                                                    <button type="button"
                                                            onclick="openSponsorCropModal(<?= htmlspecialchars(json_encode($sponsorFile)) ?>, <?= htmlspecialchars(json_encode($spUrl)) ?>)"
                                                            class="px-2 py-0.5 rounded bg-blue-50 hover:bg-blue-600 text-blue-700 hover:text-white border border-blue-200 text-[9px] font-black uppercase transition cursor-pointer">
                                                        ✂️ Crop
                                                    </button>
                                                    <a href="<?= getenv('APP_URL') ?>/roll/admin/events/delete_sponsor?id=<?= $row['id'] ?>&file=<?= urlencode($sponsorFile) ?>" onclick="return confirm('Hapus logo sponsor ini?');" class="px-2 py-0.5 rounded bg-red-50 hover:bg-red-600 text-red-600 hover:text-white border border-red-200 text-[9px] font-black uppercase transition">
                                                        Hapus
                                                    </a>
                                                    <button type="button"
                                                            onclick="moveSponsorCard(this, 1)"
                                                            <?= $spIdx === $totalSponsors - 1 ? 'disabled' : '' ?>
                                                            title="Geser ke kanan"
                                                            class="btn-sponsor-right px-1.5 py-0.5 rounded bg-white hover:bg-slate-200 disabled:opacity-30 disabled:cursor-not-allowed text-slate-700 border border-slate-200 text-[9px] font-black transition cursor-pointer">
                                                        →
                                                    </button>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <input type="file" name="sponsors[]" multiple accept="image/*" class="w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-slate-100 file:text-slate-800 hover:file:bg-slate-200">
                            <p class="text-[10px] text-slate-500 mt-2">Pilih satu/banyak gambar (JPG/PNG). Otomatis dirapikan ke ukuran standar footer cetak (400×160).</p>
                        </div>

                        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm md:col-span-2 lg:col-span-3">
                            <h4 class="text-sm font-bold text-slate-800 uppercase tracking-widest mb-4 border-b border-slate-200 pb-2">Logo Header (Dokumen Kop Surat)</h4>
                            
                            <?php 
                            // Support for legacy flat array or new structured array
                            $rawHeader = !empty($row['header_logos']) ? json_decode($row['header_logos'], true) : [];
                            $headerLogos = ['left' => [], 'center' => [], 'right' => []];
                            if (isset($rawHeader[0]) && !is_array($rawHeader[0])) {
                                // Legacy format, put them all in left or distribute
                                $headerLogos['left'] = $rawHeader;
                            } else {
                                $headerLogos = array_merge($headerLogos, $rawHeader);
                            }
                            ?>
                            
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                <?php foreach(['left' => 'Kiri', 'center' => 'Tengah', 'right' => 'Kanan'] as $pos => $label): ?>
                                <div class="bg-slate-50 p-3 rounded-lg border border-slate-200">
                                    <p class="text-xs font-bold text-slate-700 uppercase tracking-widest mb-2">Logo <?= $label ?> (Max 2)</p>
                                    
                                    <?php if (!empty($headerLogos[$pos])): ?>
                                        <div class="flex flex-wrap gap-2 mb-3">
                                            <?php foreach($headerLogos[$pos] as $logoFile): ?>
                                                <div class="relative group">
                                                    <img src="<?= rtrim(getenv('APP_URL'), '/') ?>/<?= ltrim(str_replace('public/', '', $logoFile), '/') ?>" class="h-10 rounded bg-white border border-slate-200 object-contain p-1" alt="Logo <?= $label ?>">
                                                    <a href="<?= getenv('APP_URL') ?>/roll/admin/events/delete_header_logo?id=<?= $row['id'] ?>&file=<?= urlencode($logoFile) ?>&pos=<?= $pos ?>" onclick="return confirm('Hapus logo ini?');" class="absolute -top-2 -right-2 hidden group-hover:flex bg-red-500 text-white rounded-full w-5 h-5 items-center justify-center text-xs shadow-md hover:bg-red-600">&times;</a>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>

                                    <input type="file" name="header_logos_<?= $pos ?>[]" multiple accept="image/*" class="w-full text-[10px] text-slate-500 file:mr-2 file:py-1 file:px-2 file:rounded file:border-0 file:text-[10px] file:font-bold file:bg-blue-100 file:text-blue-800 hover:file:bg-blue-200">
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <div class="pt-4 flex justify-end">
                        <button type="submit" class="bg-blue-600 hover:bg-blue-500 text-white font-bold py-3 px-8 rounded-xl shadow-lg hover:shadow-blue-500/25 transition-all uppercase tracking-widest text-sm">Simpan Profil & Gambar</button>
                    </div>
                </form>
                
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- LANDING PAGE MODAL -->
<div id="landingModal" class="fixed inset-0 z-[9999] hidden">
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" onclick="closeLandingModal()"></div>
    <div class="absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 w-full max-w-4xl max-h-[90vh] overflow-y-auto bg-white rounded-2xl shadow-2xl">
        <div class="sticky top-0 bg-white/80 backdrop-blur-md border-b border-slate-200 px-8 py-5 flex justify-between items-center z-10">
            <h3 class="text-xl font-black text-slate-800 uppercase tracking-widest">Pengaturan Landing Page</h3>
            <button type="button" onclick="closeLandingModal()" class="text-slate-400 hover:text-red-500 text-2xl transition">&times;</button>
        </div>
        <form action="<?= getenv('APP_URL') ?>/roll/admin/events/saveLandingPage" method="POST" enctype="multipart/form-data" class="p-8 space-y-6">
            <input type="hidden" name="event_id" value="<?= $row['id'] ?? 0 ?>">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">Custom URL Slug (Tanpa Spasi)</label>
                    <div class="flex items-center">
                        <span class="bg-slate-100 text-slate-500 border border-slate-200 border-r-0 rounded-l-lg px-3 py-2 text-sm font-mono">setsystem.id/</span>
                        <input type="text" name="slug" value="<?= htmlspecialchars($landing['slug'] ?? '') ?>" placeholder="indonesiarollerspeedseries" class="w-full bg-white border border-slate-200 rounded-r-lg px-4 py-2 text-slate-800 focus:ring-2 focus:ring-purple-500 font-mono text-sm" required>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">Status Halaman</label>
                    <select name="status" class="w-full bg-white border border-slate-200 rounded-lg px-4 py-2 text-slate-800 focus:ring-2 focus:ring-purple-500 font-bold">
                        <option value="Draft" <?= (($landing['status'] ?? 'Draft') == 'Draft') ? 'selected' : '' ?>>Draft (Sembunyikan)</option>
                        <option value="Published" <?= (($landing['status'] ?? 'Draft') == 'Published') ? 'selected' : '' ?>>Published (Bisa Diakses)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">Hero Title (Judul Utama)</label>
                    <input type="text" name="hero_title" value="<?= htmlspecialchars($landing['hero_title'] ?? '') ?>" placeholder="Contoh: ARENA SPORTS 2026" class="w-full bg-white border border-slate-200 rounded-lg px-4 py-2 text-slate-800 focus:ring-2 focus:ring-purple-500">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">Warna Tema (Hex Code)</label>
                    <input type="color" name="theme_color" value="<?= htmlspecialchars($landing['theme_color'] ?? '#2563eb') ?>" class="w-full h-10 p-1 bg-white border border-slate-200 rounded-lg cursor-pointer">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">Hero Subtitle</label>
                    <textarea name="hero_subtitle" rows="2" class="w-full bg-white border border-slate-200 rounded-lg px-4 py-2 text-slate-800 focus:ring-2 focus:ring-purple-500" placeholder="Contoh: The biggest roller skating competition in Indonesia."><?= htmlspecialchars($landing['hero_subtitle'] ?? '') ?></textarea>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">Deskripsi Event (About)</label>
                    <textarea name="about_text" rows="4" class="w-full bg-white border border-slate-200 rounded-lg px-4 py-2 text-slate-800 focus:ring-2 focus:ring-purple-500"><?= htmlspecialchars($landing['about_text'] ?? '') ?></textarea>
                </div>
                <div class="md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-6 p-4 border border-slate-200 rounded-xl bg-slate-50">
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">Logo Header & Footer (Opsional)</label>
                        <input type="file" name="logo_image" accept="image/png, image/jpeg, image/webp" class="w-full bg-white border border-slate-200 rounded-lg px-4 py-2 text-slate-800 text-sm">
                        <div class="text-[10px] text-slate-400 mt-1">Maks 2MB. Format: JPG/PNG.</div>
                        <?php if(!empty($landing['logo_image'])): ?>
                            <div class="flex items-center gap-3 mt-3 p-2 bg-white rounded-lg border border-slate-200">
                                <img src="<?= getenv('APP_URL') ?>/uploads/landing/<?= htmlspecialchars($landing['logo_image']) ?>" class="h-12 w-auto object-contain bg-slate-100 rounded">
                                <div class="flex-1 min-w-0">
                                    <div class="text-[10px] text-slate-400 uppercase tracking-widest font-bold">Current Logo</div>
                                    <div class="text-xs text-slate-700 font-bold truncate"><?= $landing['logo_image'] ?></div>
                                </div>
                                <label class="flex items-center gap-1 text-xs text-red-500 font-bold ml-auto cursor-pointer px-2 py-1 hover:bg-red-50 rounded transition">
                                    <input type="checkbox" name="delete_logo" value="1" class="rounded border-red-300 text-red-500 focus:ring-red-500 w-3 h-3"> Hapus
                                </label>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">Hero Image Slider</label>
                        <input type="file" name="hero_slider[]" multiple accept="image/png, image/jpeg, image/webp" class="w-full bg-white border border-slate-200 rounded-lg px-4 py-2 text-slate-800 text-sm">
                        <div class="text-[10px] text-slate-400 mt-1">Bisa pilih banyak file sekaligus. Maks 2MB/file agar server tidak hang.</div>
                        <?php if(!empty($landing['hero_slider_images'])): ?>
                            <?php $sliders = json_decode($landing['hero_slider_images'], true) ?: []; ?>
                            <div class="mt-3 p-3 bg-white rounded-lg border border-slate-200">
                                <div class="flex items-center justify-between mb-2">
                                    <div class="text-[10px] text-slate-400 uppercase tracking-widest font-bold">Current Sliders (<?= count($sliders) ?>)</div>
                                    <label class="flex items-center gap-1 text-xs text-red-500 font-bold cursor-pointer px-2 py-1 hover:bg-red-50 rounded transition">
                                        <input type="checkbox" name="delete_hero_slider" value="1" class="rounded border-red-300 text-red-500 focus:ring-red-500 w-3 h-3"> Hapus Semua
                                    </label>
                                </div>
                                <div class="flex gap-2 overflow-x-auto pb-2">
                                    <?php foreach($sliders as $slider): ?>
                                        <img src="<?= getenv('APP_URL') ?>/uploads/landing/<?= htmlspecialchars($slider) ?>" class="h-16 w-24 object-cover rounded border border-slate-200 flex-shrink-0">
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">THB (Technical Hand Book) PDF</label>
                        <input type="file" name="juknis_pdf" accept="application/pdf" class="w-full bg-white border border-slate-200 rounded-lg px-4 py-2 text-slate-800 text-sm">
                        <div class="text-[10px] text-slate-400 mt-1">Maks 5MB. Format: PDF.</div>
                        <?php if(!empty($landing['juknis_pdf'])): ?>
                            <div class="flex items-center gap-2 mt-2">
                                <div class="text-xs text-green-600 font-bold truncate max-w-[150px]">Terupload: <?= $landing['juknis_pdf'] ?></div>
                                <label class="flex items-center gap-1 text-xs text-red-500 font-bold ml-auto cursor-pointer">
                                    <input type="checkbox" name="delete_juknis" value="1" class="rounded border-red-300 text-red-500 focus:ring-red-500 w-3 h-3"> Hapus
                                </label>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">Banner Promo Merch (16:9)</label>
                        <input type="file" name="promo_image" accept="image/png, image/jpeg, image/webp" class="w-full bg-white border border-slate-200 rounded-lg px-4 py-2 text-slate-800 text-sm">
                        <div class="text-[10px] text-slate-400 mt-1">Maks 2MB. Format: JPG/PNG.</div>
                        <?php if(!empty($landing['promo_image'])): ?>
                            <div class="flex items-center gap-3 mt-3 p-2 bg-white rounded-lg border border-slate-200">
                                <img src="<?= getenv('APP_URL') ?>/uploads/landing/<?= htmlspecialchars($landing['promo_image']) ?>" class="h-12 w-20 object-cover rounded">
                                <div class="flex-1 min-w-0">
                                    <div class="text-[10px] text-slate-400 uppercase tracking-widest font-bold">Current Banner</div>
                                    <div class="text-xs text-slate-700 font-bold truncate"><?= $landing['promo_image'] ?></div>
                                </div>
                                <label class="flex items-center gap-1 text-xs text-red-500 font-bold ml-auto cursor-pointer px-2 py-1 hover:bg-red-50 rounded transition">
                                    <input type="checkbox" name="delete_promo" value="1" class="rounded border-red-300 text-red-500 focus:ring-red-500 w-3 h-3"> Hapus
                                </label>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">Kontak WhatsApp</label>
                    <input type="text" name="contact_whatsapp" value="<?= htmlspecialchars($landing['contact_whatsapp'] ?? '') ?>" placeholder="6281234567890" class="w-full bg-white border border-slate-200 rounded-lg px-4 py-2 text-slate-800 focus:ring-2 focus:ring-purple-500">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">Kontak Email</label>
                    <input type="email" name="contact_email" value="<?= htmlspecialchars($landing['contact_email'] ?? '') ?>" placeholder="info@example.com" class="w-full bg-white border border-slate-200 rounded-lg px-4 py-2 text-slate-800 focus:ring-2 focus:ring-purple-500">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">Instagram (Username/URL)</label>
                    <input type="text" name="contact_instagram" value="<?= htmlspecialchars($landing['contact_instagram'] ?? '') ?>" placeholder="https://instagram.com/akun atau @akun" class="w-full bg-white border border-slate-200 rounded-lg px-4 py-2 text-slate-800 focus:ring-2 focus:ring-purple-500">
                </div>
            </div>
            
            <div class="pt-6 border-t border-slate-200 flex justify-end gap-3">
                <?php if(!empty($landing['slug'])): ?>
                <a href="<?= getenv('APP_URL') ?>/<?= htmlspecialchars($landing['slug']) ?>" target="_blank" class="px-6 py-2.5 rounded-xl border border-slate-200 text-slate-600 font-bold hover:bg-slate-50 flex items-center gap-2">
                    Lihat Halaman
                </a>
                <?php endif; ?>
                <button type="button" onclick="closeLandingModal()" class="px-6 py-2.5 rounded-xl text-slate-500 font-bold hover:bg-slate-100">Batal</button>
                <button type="submit" class="px-8 py-2.5 bg-purple-600 text-white rounded-xl font-bold uppercase tracking-widest hover:bg-purple-700 hover:shadow-lg hover:shadow-purple-500/30 transition-all">
                    Simpan Landing Page
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openLandingModal() {
    document.getElementById('landingModal').classList.remove('hidden');
}
function closeLandingModal() {
    document.getElementById('landingModal').classList.add('hidden');
}
</script>

<!-- MODAL CROP LOGO SPONSOR -->
<div id="sponsorCropModal" class="fixed inset-0 z-[10000] hidden flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-slate-900/70 backdrop-blur-sm" onclick="closeSponsorCropModal()"></div>
    <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-2xl overflow-hidden border border-slate-200">
        <div class="bg-slate-900 text-white px-6 py-4 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-black uppercase tracking-widest">✂️ Crop & Samakan Ukuran Sponsor</h3>
                <p class="text-[10px] text-slate-300 font-bold mt-0.5">Tarik (drag) pada gambar untuk memilih area logo yang ingin disimpan</p>
            </div>
            <button type="button" onclick="closeSponsorCropModal()" class="text-slate-300 hover:text-white text-2xl leading-none">&times;</button>
        </div>

        <div class="p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 bg-slate-50 p-3 rounded-xl border border-slate-200">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-[10px] font-black uppercase tracking-wider text-slate-500">Rasio:</span>
                    <button type="button" onclick="setCropRatio('free')" id="ratioBtn_free" class="crop-ratio-btn px-2.5 py-1 rounded-lg text-[10px] font-black uppercase bg-blue-600 text-white">Bebas</button>
                    <button type="button" onclick="setCropRatio(2.5)" id="ratioBtn_2.5" class="crop-ratio-btn px-2.5 py-1 rounded-lg text-[10px] font-black uppercase bg-white border border-slate-200 text-slate-600">Standar Footer (5:2)</button>
                    <button type="button" onclick="setCropRatio(1)" id="ratioBtn_1" class="crop-ratio-btn px-2.5 py-1 rounded-lg text-[10px] font-black uppercase bg-white border border-slate-200 text-slate-600">Kotak (1:1)</button>
                </div>
                <button type="button" onclick="resetCropBox()" class="px-2.5 py-1 rounded-lg text-[10px] font-black uppercase bg-slate-200 hover:bg-slate-300 text-slate-700">Reset Area</button>
            </div>

            <div class="bg-slate-100 border border-slate-200 rounded-xl p-3 flex items-center justify-center overflow-hidden">
                <canvas id="sponsorCropCanvas" class="max-w-full max-h-[360px] cursor-crosshair bg-white shadow-inner rounded"></canvas>
            </div>

            <div class="flex flex-wrap gap-4 text-xs font-bold text-slate-700">
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" id="cropAutoTrim" checked class="rounded text-blue-600">
                    <span>Auto-trim pinggir putih/transparan</span>
                </label>
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" id="cropFitCanvas" checked class="rounded text-blue-600">
                    <span>Samakan ukuran kanvas standar footer (400×160)</span>
                </label>
            </div>
        </div>

        <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex justify-end gap-3">
            <button type="button" onclick="closeSponsorCropModal()" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-500 hover:bg-slate-200">Batal</button>
            <button type="button" id="btnSaveSponsorCrop" onclick="saveSponsorCrop()" class="px-6 py-2 rounded-xl text-xs font-black uppercase tracking-widest bg-blue-600 hover:bg-blue-700 text-white shadow-md">
                Simpan Crop
            </button>
        </div>
    </div>
</div>

<script>
(function() {
    const eventIdForCrop = <?= (int)($row['id'] ?? 0) ?>;
    let cropFileRel = '';
    let cropImg = null;
    let cropRatio = 'free';
    let sel = { x: 0, y: 0, w: 0, h: 0 };
    let dragging = false;
    let startPt = { x: 0, y: 0 };

    function getCanvas() { return document.getElementById('sponsorCropCanvas'); }

    function drawCropCanvas() {
        const canvas = getCanvas();
        if (!canvas || !cropImg) return;
        const ctx = canvas.getContext('2d');
        ctx.clearRect(0, 0, canvas.width, canvas.height);

        // Checkerboard latar transparan
        const sz = 10;
        for (let y = 0; y < canvas.height; y += sz) {
            for (let x = 0; x < canvas.width; x += sz) {
                ctx.fillStyle = ((x / sz + y / sz) % 2 === 0) ? '#f8fafc' : '#e2e8f0';
                ctx.fillRect(x, y, sz, sz);
            }
        }
        ctx.drawImage(cropImg, 0, 0, canvas.width, canvas.height);

        if (sel.w > 2 && sel.h > 2) {
            ctx.fillStyle = 'rgba(15, 23, 42, 0.45)';
            ctx.fillRect(0, 0, canvas.width, sel.y);
            ctx.fillRect(0, sel.y + sel.h, canvas.width, canvas.height - (sel.y + sel.h));
            ctx.fillRect(0, sel.y, sel.x, sel.h);
            ctx.fillRect(sel.x + sel.w, sel.y, canvas.width - (sel.x + sel.w), sel.h);

            ctx.strokeStyle = '#2563eb';
            ctx.lineWidth = 2;
            ctx.strokeRect(sel.x, sel.y, sel.w, sel.h);
        }
    }

    window.openSponsorCropModal = function(fileRel, url) {
        cropFileRel = fileRel;
        cropImg = new Image();
        cropImg.onload = function() {
            const canvas = getCanvas();
            const maxW = 580, maxH = 340;
            const sc = Math.min(maxW / cropImg.naturalWidth, maxH / cropImg.naturalHeight, 1);
            canvas.width = Math.max(120, Math.round(cropImg.naturalWidth * sc));
            canvas.height = Math.max(80, Math.round(cropImg.naturalHeight * sc));
            resetCropBox();
            document.getElementById('sponsorCropModal').classList.remove('hidden');
        };
        cropImg.src = url + (url.indexOf('?') === -1 ? '?v=' : '&v=') + Date.now();
    };

    window.closeSponsorCropModal = function() {
        document.getElementById('sponsorCropModal').classList.add('hidden');
    };

    window.resetCropBox = function() {
        const canvas = getCanvas();
        if (!canvas) return;
        sel = { x: 0, y: 0, w: canvas.width, h: canvas.height };
        if (cropRatio !== 'free') {
            const r = parseFloat(cropRatio);
            if (canvas.width / canvas.height > r) {
                sel.w = Math.round(canvas.height * r);
                sel.x = Math.round((canvas.width - sel.w) / 2);
            } else {
                sel.h = Math.round(canvas.width / r);
                sel.y = Math.round((canvas.height - sel.h) / 2);
            }
        }
        drawCropCanvas();
    };

    window.setCropRatio = function(r) {
        cropRatio = r;
        document.querySelectorAll('.crop-ratio-btn').forEach(btn => {
            btn.className = 'crop-ratio-btn px-2.5 py-1 rounded-lg text-[10px] font-black uppercase bg-white border border-slate-200 text-slate-600';
        });
        const activeBtn = document.getElementById('ratioBtn_' + r);
        if (activeBtn) activeBtn.className = 'crop-ratio-btn px-2.5 py-1 rounded-lg text-[10px] font-black uppercase bg-blue-600 text-white';
        resetCropBox();
    };

    document.addEventListener('DOMContentLoaded', function() {
        const canvas = getCanvas();
        if (!canvas) return;
        function pt(e) {
            const rect = canvas.getBoundingClientRect();
            return {
                x: Math.max(0, Math.min(canvas.width, (e.clientX - rect.left) * (canvas.width / rect.width))),
                y: Math.max(0, Math.min(canvas.height, (e.clientY - rect.top) * (canvas.height / rect.height)))
            };
        }
        canvas.addEventListener('mousedown', function(e) {
            dragging = true;
            startPt = pt(e);
            sel = { x: startPt.x, y: startPt.y, w: 0, h: 0 };
        });
        window.addEventListener('mousemove', function(e) {
            if (!dragging) return;
            const cur = pt(e);
            let x = Math.min(startPt.x, cur.x);
            let y = Math.min(startPt.y, cur.y);
            let w = Math.abs(cur.x - startPt.x);
            let h = Math.abs(cur.y - startPt.y);
            if (cropRatio !== 'free' && w > 0) {
                h = w / parseFloat(cropRatio);
                if (y + h > canvas.height) {
                    h = canvas.height - y;
                    w = h * parseFloat(cropRatio);
                }
            }
            sel = { x: Math.round(x), y: Math.round(y), w: Math.round(w), h: Math.round(h) };
            drawCropCanvas();
        });
        window.addEventListener('mouseup', function() {
            if (!dragging) return;
            dragging = false;
            if (sel.w < 8 || sel.h < 8) resetCropBox();
        });
    });

    window.saveSponsorCrop = function() {
        const canvas = getCanvas();
        if (!canvas || !cropImg || !cropFileRel) return;
        const scaleX = cropImg.naturalWidth / canvas.width;
        const scaleY = cropImg.naturalHeight / canvas.height;
        const btn = document.getElementById('btnSaveSponsorCrop');
        btn.disabled = true;
        btn.textContent = 'Menyimpan...';

        const fd = new FormData();
        fd.append('event_id', String(eventIdForCrop));
        fd.append('file', cropFileRel);
        fd.append('crop_x', String(Math.round(sel.x * scaleX)));
        fd.append('crop_y', String(Math.round(sel.y * scaleY)));
        fd.append('crop_w', String(Math.max(10, Math.round(sel.w * scaleX))));
        fd.append('crop_h', String(Math.max(10, Math.round(sel.h * scaleY))));
        fd.append('auto_trim', document.getElementById('cropAutoTrim').checked ? '1' : '0');
        fd.append('fit_canvas', document.getElementById('cropFitCanvas').checked ? '1' : '0');

        fetch('<?= getenv('APP_URL') ?>/roll/admin/events/crop_sponsor', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    window.location.reload();
                } else {
                    alert(data.message || 'Gagal menyimpan crop.');
                    btn.disabled = false;
                    btn.textContent = 'Simpan Crop';
                }
            })
            .catch(() => {
                alert('Terjadi kesalahan jaringan.');
                btn.disabled = false;
                btn.textContent = 'Simpan Crop';
            });
    };

    // Drag-and-drop & tombol geser urutan sponsor (kiri <-> kanan)
    function refreshSponsorBadges() {
        const list = document.getElementById('sponsorSortableList');
        if (!list) return [];
        const cards = Array.from(list.querySelectorAll('.sponsor-sort-item'));
        const files = [];
        cards.forEach((card, idx) => {
            const badge = card.querySelector('.sponsor-order-badge');
            if (badge) badge.textContent = '#' + (idx + 1);
            const leftBtn = card.querySelector('.btn-sponsor-left');
            const rightBtn = card.querySelector('.btn-sponsor-right');
            if (leftBtn) leftBtn.disabled = (idx === 0);
            if (rightBtn) rightBtn.disabled = (idx === cards.length - 1);
            if (card.dataset.file) files.push(card.dataset.file);
        });
        return files;
    }

    function persistSponsorOrder() {
        const files = refreshSponsorBadges();
        const statusEl = document.getElementById('sponsorOrderStatus');
        if (statusEl) {
            statusEl.textContent = 'Menyimpan urutan...';
            statusEl.className = 'text-[10px] font-bold text-amber-600';
        }
        const fd = new FormData();
        fd.append('event_id', String(eventIdForCrop));
        fd.append('order', JSON.stringify(files));

        fetch('<?= getenv('APP_URL') ?>/roll/admin/events/reorder_sponsors', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                if (!statusEl) return;
                if (data.success) {
                    statusEl.textContent = '✓ Urutan tersimpan';
                    statusEl.className = 'text-[10px] font-bold text-emerald-600';
                } else {
                    statusEl.textContent = data.message || 'Gagal menyimpan urutan';
                    statusEl.className = 'text-[10px] font-bold text-red-600';
                }
            })
            .catch(() => {
                if (!statusEl) return;
                statusEl.textContent = 'Gagal terhubung ke server';
                statusEl.className = 'text-[10px] font-bold text-red-600';
            });
    }

    window.moveSponsorCard = function(btn, delta) {
        const list = document.getElementById('sponsorSortableList');
        const card = btn ? btn.closest('.sponsor-sort-item') : null;
        if (!list || !card) return;
        const sibling = delta < 0 ? card.previousElementSibling : card.nextElementSibling;
        if (!sibling || !sibling.classList.contains('sponsor-sort-item')) return;
        if (delta < 0) {
            list.insertBefore(card, sibling);
        } else {
            list.insertBefore(sibling, card);
        }
        persistSponsorOrder();
    };

    window.reverseSponsorOrder = function() {
        const list = document.getElementById('sponsorSortableList');
        if (!list) return;
        const cards = Array.from(list.querySelectorAll('.sponsor-sort-item'));
        cards.reverse().forEach(c => list.appendChild(c));
        persistSponsorOrder();
    };

    document.addEventListener('DOMContentLoaded', function() {
        const list = document.getElementById('sponsorSortableList');
        if (!list) return;
        let draggedCard = null;
        let initialOrder = '';

        list.addEventListener('dragstart', function(e) {
            if (e.target.closest('button, a')) {
                e.preventDefault();
                return;
            }
            const card = e.target.closest('.sponsor-sort-item');
            if (!card) return;
            draggedCard = card;
            initialOrder = refreshSponsorBadges().join('|');
            card.classList.add('opacity-50', 'ring-2', 'ring-blue-500');
            if (e.dataTransfer) {
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/plain', card.dataset.file || '');
            }
        });

        list.addEventListener('dragover', function(e) {
            if (!draggedCard) return;
            e.preventDefault();
            const target = e.target.closest('.sponsor-sort-item');
            if (!target || target === draggedCard) return;
            const rect = target.getBoundingClientRect();
            const insertAfter = e.clientX > (rect.left + rect.width / 2);
            list.insertBefore(draggedCard, insertAfter ? target.nextSibling : target);
        });

        list.addEventListener('dragend', function() {
            if (!draggedCard) return;
            draggedCard.classList.remove('opacity-50', 'ring-2', 'ring-blue-500');
            draggedCard = null;
            const currentOrder = refreshSponsorBadges().join('|');
            if (currentOrder !== initialOrder) {
                persistSponsorOrder();
            }
        });
    });
})();
</script>
