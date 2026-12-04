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
                    <h1 class="text-4xl font-black text-transparent bg-clip-text bg-gradient-to-r from-blue-400 to-indigo-300 tracking-tight uppercase">Kelas Lomba</h1>
                    <p class="text-slate-500 mt-2 font-medium">Manajemen Matriks dan Jadwal Tergenerate</p>
                </div>
                <?php if(!empty($row)): ?>
                <!-- Cetak Jadwal Button moved below -->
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
            <!-- Kelas Lomba -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm w-full flex flex-col">
                <div class="p-6 border-b border-slate-200 flex flex-wrap justify-between items-center gap-3 bg-white rounded-t-2xl">
                    <h3 class="text-lg font-bold text-slate-800 uppercase tracking-widest">Matriks Kelas Lomba</h3>
                    <div class="flex flex-wrap items-center gap-2">
                        <?php if (!empty($classes)): ?>
                            <a href="#raceReorderSection"
                               class="text-[10px] text-indigo-700 bg-indigo-50 hover:bg-indigo-100 px-3 py-1 rounded-full border border-indigo-200 font-black uppercase tracking-widest transition">
                                🔀 Atur Urutan &amp; Pindah Hari
                            </a>
                        <?php endif; ?>
                        <span class="text-[10px] text-slate-500 bg-slate-100 px-3 py-1 rounded-full border border-slate-200 font-bold uppercase tracking-widest">Isi Nomor Lomba (Misal: 104)</span>
                    </div>
                </div>
                
                <?php
                // Get skate_class_id
                $scSpeed = 3; $scStd = 2; $scPemula = 1;
                foreach($skateClasses as $sc) {
                    $cn = strtolower($sc['class_name']);
                    if($cn == 'speed') $scSpeed = $sc['id'];
                    if($cn == 'standart' || $cn == 'standar') $scStd = $sc['id'];
                    if($cn == 'pemula') $scPemula = $sc['id'];
                }

                // Default standard distances for sorting & fallback
                $speedDistNames = ['ITT 100m', 'ITT 200m', 'DTT 200m', '500m +D', '1000m', '3000m Eliminasi', '5000m Eliminasi', '10.000m Eliminasi', '3000m PTP', '5000m PTP', 'Pair 500m', 'Relay 3000m', 'TTT'];
                $stdDistNames = ['300m', '500m', '1000m', 'Relay 1000m', 'Relay 1800m'];
                $pemulaDistNames = ['100m', '200m'];

                // Tampilkan semua KU dari master referensi agar dinamis jika ada perubahan/penambahan
                $speedKUs = $ageGroups;
                $stdKUs = $ageGroups;
                $pemulaKUs = $ageGroups;

                // Jarak dinamis sesuai Kamus Standar (skate_class_id)
                $speedDists = array_filter($distances, function($d) use ($scSpeed, $speedDistNames) {
                    if (!empty($d['skate_class_id'])) {
                        return (int)$d['skate_class_id'] === (int)$scSpeed;
                    }
                    return in_array($d['distance_name'], $speedDistNames);
                });
                usort($speedDists, function($a, $b) use ($speedDistNames) {
                    $idxA = array_search($a['distance_name'], $speedDistNames);
                    $idxB = array_search($b['distance_name'], $speedDistNames);
                    if ($idxA !== false && $idxB !== false) return $idxA - $idxB;
                    if ($idxA !== false) return -1;
                    if ($idxB !== false) return 1;
                    return $a['id'] - $b['id'];
                });

                $stdDists = array_filter($distances, function($d) use ($scStd, $stdDistNames) {
                    if (!empty($d['skate_class_id'])) {
                        return (int)$d['skate_class_id'] === (int)$scStd;
                    }
                    return in_array($d['distance_name'], $stdDistNames);
                });
                usort($stdDists, function($a, $b) use ($stdDistNames) {
                    $idxA = array_search($a['distance_name'], $stdDistNames);
                    $idxB = array_search($b['distance_name'], $stdDistNames);
                    if ($idxA !== false && $idxB !== false) return $idxA - $idxB;
                    if ($idxA !== false) return -1;
                    if ($idxB !== false) return 1;
                    return $a['id'] - $b['id'];
                });

                $pemulaDists = array_filter($distances, function($d) use ($scPemula, $pemulaDistNames) {
                    if (!empty($d['skate_class_id'])) {
                        return (int)$d['skate_class_id'] === (int)$scPemula;
                    }
                    return in_array($d['distance_name'], $pemulaDistNames);
                });
                usort($pemulaDists, function($a, $b) use ($pemulaDistNames) {
                    $idxA = array_search($a['distance_name'], $pemulaDistNames);
                    $idxB = array_search($b['distance_name'], $pemulaDistNames);
                    if ($idxA !== false && $idxB !== false) return $idxA - $idxB;
                    if ($idxA !== false) return -1;
                    if ($idxB !== false) return 1;
                    return $a['id'] - $b['id'];
                });

                // Existing matrix: $matrixData[skate_class_id][age_group_id][distance_id] = race_number
                $matrixData = [];
                foreach ($classes as $c) {
                    if (($c['category_name'] ?? '') === 'EKSEBISI') {
                        $matrixData[$c['skate_class_id']][$c['age_group_id']][$c['distance_id']] = '#' . $c['race_number'];
                    } else {
                        if (!isset($matrixData[$c['skate_class_id']][$c['age_group_id']][$c['distance_id']]) || strpos($matrixData[$c['skate_class_id']][$c['age_group_id']][$c['distance_id']], '#') === false) {
                            $matrixData[$c['skate_class_id']][$c['age_group_id']][$c['distance_id']] = $c['race_number'];
                        }
                    }
                }
                ?>

                <div class="p-6 bg-white rounded-b-2xl">
                    <!-- TABS -->
                    <div class="flex space-x-2 border-b border-slate-200 mb-6" id="matrix-tabs">
                        <button type="button" class="px-6 py-3 text-xs font-black uppercase tracking-widest text-fuchsia-600 border-b-2 border-fuchsia-500 tab-btn transition-colors" onclick="switchTab('speed', this)">Speed</button>
                        <button type="button" class="px-6 py-3 text-xs font-bold uppercase tracking-widest text-slate-400 border-b-2 border-transparent hover:text-slate-600 tab-btn transition-colors" onclick="switchTab('standar', this)">Standar</button>
                        <button type="button" class="px-6 py-3 text-xs font-bold uppercase tracking-widest text-slate-400 border-b-2 border-transparent hover:text-slate-600 tab-btn transition-colors" onclick="switchTab('pemula', this)">Pemula</button>
                    </div>

                    <form action="<?= getenv('APP_URL') ?>/roll/admin/events/saveMatrix" method="POST">
                        <input type="hidden" name="event_id" value="<?= $eventId ?>">

                        <!-- TAB SPEED -->
                        <div id="tab-speed" class="tab-content overflow-x-auto bg-white border border-slate-200 rounded-xl shadow-sm">
                            <table class="w-full text-left border-collapse min-w-max">
                                <thead>
                                    <tr class="bg-slate-50 text-[10px] uppercase font-black tracking-widest text-fuchsia-700 border-b border-slate-200">
                                        <th class="p-4 sticky left-0 bg-slate-100 z-10 w-32 border-r border-slate-200">KU \ Jarak</th>
                                        <?php foreach($speedDists as $d): ?>
                                            <th class="p-3 text-center border-l border-slate-200" title="<?= $d['distance_name'] ?>">
                                                <?= str_replace(' Eliminasi', ' Elim', $d['distance_name']) ?>
                                            </th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 text-sm">
                                    <?php foreach($speedKUs as $ku): ?>
                                    <tr class="hover:bg-slate-50 transition-colors">
                                        <td class="p-4 text-slate-800 font-bold sticky left-0 bg-white z-10 border-r border-slate-200 text-xs">
                                            <?= htmlspecialchars($ku['group_name']) ?>
                                        </td>
                                        <?php foreach($speedDists as $d): 
                                            $val = $matrixData[$scSpeed][$ku['id']][$d['id']] ?? '';
                                        ?>
                                            <td class="p-2 border-l border-slate-200 text-center align-middle">
                                                <input type="text" name="matrix[<?= $scSpeed ?>][<?= $ku['id'] ?>][<?= $d['id'] ?>]" value="<?= htmlspecialchars($val) ?>" class="w-14 mx-auto bg-slate-50 border border-slate-200 rounded px-2 py-2 text-center text-slate-800 focus:ring-2 focus:ring-fuchsia-500 font-bold transition-all text-xs" placeholder="-">
                                            </td>
                                        <?php endforeach; ?>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- TAB STANDAR -->
                        <div id="tab-standar" class="tab-content overflow-x-auto bg-white border border-slate-200 rounded-xl shadow-sm hidden">
                            <table class="w-full text-left border-collapse min-w-max">
                                <thead>
                                    <tr class="bg-slate-50 text-[10px] uppercase font-black tracking-widest text-amber-600 border-b border-slate-200">
                                        <th class="p-4 sticky left-0 bg-slate-100 z-10 w-32 border-r border-slate-200">KU \ Jarak</th>
                                        <?php foreach($stdDists as $d): ?>
                                            <th class="p-3 text-center border-l border-slate-200"><?= $d['distance_name'] ?></th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 text-sm">
                                    <?php foreach($stdKUs as $ku): ?>
                                    <tr class="hover:bg-slate-50 transition-colors">
                                        <td class="p-4 text-slate-800 font-bold sticky left-0 bg-white z-10 border-r border-slate-200 text-xs">
                                            <?= htmlspecialchars($ku['group_name']) ?>
                                        </td>
                                        <?php foreach($stdDists as $d): 
                                            $val = $matrixData[$scStd][$ku['id']][$d['id']] ?? '';
                                        ?>
                                            <td class="p-2 border-l border-slate-200 text-center align-middle">
                                                <input type="text" name="matrix[<?= $scStd ?>][<?= $ku['id'] ?>][<?= $d['id'] ?>]" value="<?= htmlspecialchars($val) ?>" class="w-14 mx-auto bg-slate-50 border border-slate-200 rounded px-2 py-2 text-center text-slate-800 focus:ring-2 focus:ring-amber-500 font-bold transition-all text-xs" placeholder="-">
                                            </td>
                                        <?php endforeach; ?>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- TAB PEMULA -->
                        <div id="tab-pemula" class="tab-content overflow-x-auto bg-white border border-slate-200 rounded-xl shadow-sm hidden">
                            <table class="w-full text-left border-collapse min-w-max">
                                <thead>
                                    <tr class="bg-slate-50 text-[10px] uppercase font-black tracking-widest text-emerald-600 border-b border-slate-200">
                                        <th class="p-4 sticky left-0 bg-slate-100 z-10 w-32 border-r border-slate-200">KU \ Jarak</th>
                                        <?php foreach($pemulaDists as $d): ?>
                                            <th class="p-3 text-center border-l border-slate-200"><?= $d['distance_name'] ?></th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 text-sm">
                                    <?php foreach($pemulaKUs as $ku): ?>
                                    <tr class="hover:bg-slate-50 transition-colors">
                                        <td class="p-4 text-slate-800 font-bold sticky left-0 bg-white z-10 border-r border-slate-200 text-xs">
                                            <?= htmlspecialchars($ku['group_name']) ?>
                                        </td>
                                        <?php foreach($pemulaDists as $d): 
                                            $val = $matrixData[$scPemula][$ku['id']][$d['id']] ?? '';
                                        ?>
                                            <td class="p-2 border-l border-slate-200 text-center align-middle">
                                                <input type="text" name="matrix[<?= $scPemula ?>][<?= $ku['id'] ?>][<?= $d['id'] ?>]" value="<?= htmlspecialchars($val) ?>" class="w-14 mx-auto bg-slate-50 border border-slate-200 rounded px-2 py-2 text-center text-slate-800 focus:ring-2 focus:ring-emerald-500 font-bold transition-all text-xs" placeholder="-">
                                            </td>
                                        <?php endforeach; ?>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="mt-8 flex flex-col lg:flex-row justify-between items-center pt-6 border-t border-slate-200 gap-6">
                            
                            <!-- BATCH LIMITS PER KATEGORI -->
                            <div class="flex flex-wrap justify-center gap-4">
                                <!-- SPEED -->
                                <div class="bg-fuchsia-50/50 border border-fuchsia-200 p-3 rounded-xl flex flex-col shadow-sm relative pt-6">
                                    <div class="absolute top-2 right-2 left-2 flex justify-between items-center">
                                        <span class="text-[10px] font-black text-fuchsia-600 uppercase tracking-widest text-center">Limit Speed</span>
                                        <label class="inline-flex items-center cursor-pointer" title="Buka/Tutup Pendaftaran Speed">
                                            <input type="hidden" name="is_speed_open" value="0">
                                            <input type="checkbox" name="is_speed_open" value="1" <?= (!isset($row['is_speed_open']) || $row['is_speed_open']) ? 'checked' : '' ?> class="sr-only peer">
                                            <div class="relative w-7 h-4 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-3 after:w-3 after:transition-all peer-checked:bg-fuchsia-500"></div>
                                        </label>
                                    </div>
                                    <div class="flex gap-3">
                                        <div class="flex flex-col text-center">
                                            <span class="text-[9px] text-fuchsia-500 font-bold mb-1">Max Individu</span>
                                            <input type="number" name="limit_speed_ind" value="<?= htmlspecialchars($row['limit_speed_ind'] ?? 3) ?>" class="w-16 h-8 text-center bg-white border border-fuchsia-300 rounded text-fuchsia-700 font-bold text-xs focus:ring-1 focus:ring-fuchsia-500 outline-none" min="1">
                                            <span class="text-[7.5px] text-slate-400 mt-0.5">Dasar+Tambahan</span>
                                        </div>
                                        <div class="flex flex-col text-center">
                                            <span class="text-[9px] text-fuchsia-500 font-bold mb-1">Max Beregu</span>
                                            <input type="number" name="limit_speed_team" value="<?= htmlspecialchars($row['limit_speed_team'] ?? 1) ?>" class="w-16 h-8 text-center bg-white border border-fuchsia-300 rounded text-fuchsia-700 font-bold text-xs focus:ring-1 focus:ring-fuchsia-500 outline-none" min="0">
                                            <span class="text-[7.5px] text-slate-400 mt-0.5">Termasuk</span>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- STANDAR -->
                                <div class="bg-amber-50/50 border border-amber-200 p-3 rounded-xl flex flex-col shadow-sm relative pt-6">
                                    <div class="absolute top-2 right-2 left-2 flex justify-between items-center">
                                        <span class="text-[10px] font-black text-amber-600 uppercase tracking-widest text-center">Limit Standar</span>
                                        <label class="inline-flex items-center cursor-pointer" title="Buka/Tutup Pendaftaran Standar">
                                            <input type="hidden" name="is_std_open" value="0">
                                            <input type="checkbox" name="is_std_open" value="1" <?= (!isset($row['is_std_open']) || $row['is_std_open']) ? 'checked' : '' ?> class="sr-only peer">
                                            <div class="relative w-7 h-4 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-3 after:w-3 after:transition-all peer-checked:bg-amber-500"></div>
                                        </label>
                                    </div>
                                    <div class="flex gap-3">
                                        <div class="flex flex-col text-center">
                                            <span class="text-[9px] text-amber-500 font-bold mb-1">Max Individu</span>
                                            <input type="number" name="limit_std_ind" value="<?= htmlspecialchars($row['limit_std_ind'] ?? 2) ?>" class="w-16 h-8 text-center bg-white border border-amber-300 rounded text-amber-700 font-bold text-xs focus:ring-1 focus:ring-amber-500 outline-none" min="1">
                                            <span class="text-[7.5px] text-slate-400 mt-0.5">Dasar (Maks 2)</span>
                                        </div>
                                        <div class="flex flex-col text-center">
                                            <span class="text-[9px] text-amber-500 font-bold mb-1">Max Beregu</span>
                                            <input type="number" name="limit_std_team" value="<?= htmlspecialchars($row['limit_std_team'] ?? 1) ?>" class="w-16 h-8 text-center bg-white border border-amber-300 rounded text-amber-700 font-bold text-xs focus:ring-1 focus:ring-amber-500 outline-none" min="0">
                                            <span class="text-[7.5px] text-slate-400 mt-0.5">Termasuk</span>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- PEMULA -->
                                <div class="bg-emerald-50/50 border border-emerald-200 p-3 rounded-xl flex flex-col shadow-sm relative pt-6">
                                    <div class="absolute top-2 right-2 left-2 flex justify-between items-center">
                                        <span class="text-[10px] font-black text-emerald-600 uppercase tracking-widest text-center">Limit Pemula</span>
                                        <label class="inline-flex items-center cursor-pointer" title="Buka/Tutup Pendaftaran Pemula">
                                            <input type="hidden" name="is_pemula_open" value="0">
                                            <input type="checkbox" name="is_pemula_open" value="1" <?= (!isset($row['is_pemula_open']) || $row['is_pemula_open']) ? 'checked' : '' ?> class="sr-only peer">
                                            <div class="relative w-7 h-4 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-3 after:w-3 after:transition-all peer-checked:bg-emerald-500"></div>
                                        </label>
                                    </div>
                                    <div class="flex gap-3">
                                        <div class="flex flex-col text-center">
                                            <span class="text-[9px] text-emerald-500 font-bold mb-1">Max Individu</span>
                                            <input type="number" name="limit_pemula_ind" value="<?= htmlspecialchars($row['limit_pemula_ind'] ?? 3) ?>" class="w-16 h-8 text-center bg-white border border-emerald-300 rounded text-emerald-700 font-bold text-xs focus:ring-1 focus:ring-emerald-500 outline-none" min="1">
                                            <span class="text-[7.5px] text-slate-400 mt-0.5">Dasar+Tambahan</span>
                                        </div>
                                        <div class="flex flex-col text-center">
                                            <span class="text-[9px] text-emerald-500 font-bold mb-1">Max Beregu</span>
                                            <input type="number" name="limit_pemula_team" value="<?= htmlspecialchars($row['limit_pemula_team'] ?? 0) ?>" class="w-16 h-8 text-center bg-white border border-emerald-300 rounded text-emerald-700 font-bold text-xs focus:ring-1 focus:ring-emerald-500 outline-none" min="0">
                                            <span class="text-[7.5px] text-slate-400 mt-0.5">Tanpa Beregu</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <button type="submit" class="bg-blue-600 hover:bg-blue-500 text-white font-bold py-4 px-10 rounded-xl shadow-lg hover:shadow-blue-500/30 transition-all uppercase tracking-widest text-sm flex items-center gap-2 h-fit">
                                💾 Simpan Matriks & Limit
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <script>
                function switchTab(tabId, btn) {
                    document.querySelectorAll('.tab-content').forEach(el => el.classList.add('hidden'));
                    document.getElementById('tab-' + tabId).classList.remove('hidden');
                    
                    document.querySelectorAll('.tab-btn').forEach(el => {
                        el.classList.remove('text-fuchsia-600', 'border-fuchsia-500', 'text-amber-600', 'border-amber-500', 'text-emerald-600', 'border-emerald-500', 'font-black');
                        el.classList.add('text-slate-400', 'border-transparent', 'font-bold');
                    });
                    
                    btn.classList.remove('text-slate-400', 'border-transparent', 'font-bold');
                    btn.classList.add('font-black');
                    if (tabId === 'speed') btn.classList.add('text-fuchsia-600', 'border-fuchsia-500');
                    if (tabId === 'standar') btn.classList.add('text-amber-600', 'border-amber-500');
                    if (tabId === 'pemula') btn.classList.add('text-emerald-600', 'border-emerald-500');
                }
            </script>

                <?php endif; ?>
    </div>
</div>


<?php
// Group classes by day
$scheduleByDay = [];
foreach ($classes as $c) {
    if (empty($c['race_number'])) continue;
    $dayDigit = (int)substr($c['race_number'], 0, 1);
    if ($dayDigit === 0) $dayDigit = 1; // Fallback
    
    if (!isset($scheduleByDay[$dayDigit])) {
        $scheduleByDay[$dayDigit] = [];
    }
    $scheduleByDay[$dayDigit][] = $c;
}
ksort($scheduleByDay);

?>

<?php if (!empty($scheduleByDay)): ?>
<?php include __DIR__ . '/../partials/race_reorder_panel.php'; ?>
<?php include __DIR__ . '/../partials/schedule_calculator_panel.php'; ?>

<?php
$pemulaMode = \App\Helpers\RollScheduleHelper::resolvePemulaMode($_GET['pemula_mode'] ?? null);
$mergePemula = ($pemulaMode === 'merged');
$pemulaSwitchParams = $_GET;
unset($pemulaSwitchParams['pemula_mode']);
$pemulaMergedUrl = '?' . http_build_query(array_merge($pemulaSwitchParams, ['pemula_mode' => 'merged'])) . '#generatedScheduleSection';
$pemulaSplitUrl  = '?' . http_build_query(array_merge($pemulaSwitchParams, ['pemula_mode' => 'split'])) . '#generatedScheduleSection';
?>
<div id="generatedScheduleSection" class="mt-8 bg-white rounded-2xl border border-slate-200/50 shadow-xl overflow-hidden">
    <div class="p-6 border-b border-slate-200 bg-slate-50 flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
        <div class="flex flex-wrap items-center gap-3">
            <h3 class="text-lg font-bold text-slate-800 uppercase tracking-widest">Jadwal Lomba Tergenerate</h3>
            <div class="inline-flex items-center gap-1 p-1 bg-slate-200/80 rounded-lg border border-slate-200">
                <a href="<?= htmlspecialchars($pemulaMergedUrl) ?>"
                   class="px-3 py-1.5 rounded-md text-[11px] font-black uppercase tracking-wider transition <?= $pemulaMode === 'merged' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' ?>">
                    🔗 Gabung Pemula
                </a>
                <a href="<?= htmlspecialchars($pemulaSplitUrl) ?>"
                   class="px-3 py-1.5 rounded-md text-[11px] font-black uppercase tracking-wider transition <?= $pemulaMode === 'split' ? 'bg-amber-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' ?>">
                    ✂️ Pisah Sesuai Jadwal
                </a>
            </div>
        </div>
        <form action="<?= getenv('APP_URL') ?>/roll/admin/events/print_schedule" target="_blank" method="GET" class="flex items-center gap-4 bg-white px-4 py-2 rounded-xl border border-slate-200 shadow-sm">
            <input type="hidden" name="pemula_mode" value="<?= htmlspecialchars($pemulaMode) ?>">
            <label class="flex items-center gap-2 cursor-pointer text-[11px] font-bold text-slate-600 uppercase tracking-widest">
                <input type="checkbox" name="show_time" value="1" checked class="rounded border-slate-300 text-indigo-600 shadow-sm focus:ring-indigo-500 w-4 h-4">
                Tampilkan Waktu
            </label>
            <button type="submit" class="bg-indigo-600 hover:bg-indigo-500 text-white font-bold py-2.5 px-5 rounded-lg shadow hover:shadow-indigo-500/25 transition-all flex items-center text-xs uppercase tracking-widest">
                <span class="mr-2 text-base">🖨️</span> Cetak Jadwal
            </button>
        </form>
    </div>
    
    <div class="p-6">
        <?php foreach ($scheduleByDay as $day => $dayClasses): 
            $dateStr = '';
            if (!empty($row['event_date_start'])) {
                try {
                    $dt = new DateTime($row['event_date_start']);
                    if ($day > 1) {
                        $dt->modify("+" . ($day - 1) . " days");
                    }
                    $dateStr = $dt->format('d M Y');
                } catch(Exception $e) {}
            }
        ?>
        <div class="mb-8">
            <h4 class="text-md font-bold text-blue-600 uppercase tracking-widest border-b-2 border-blue-100 pb-2 mb-4">
                Hari Ke-<?= $day ?> <?= $dateStr ? '<span class="text-slate-400 font-normal">('.$dateStr.')</span>' : '' ?>
            </h4>
            <div class="overflow-x-auto rounded-xl border border-slate-200 shadow-sm">
                <?php
                    $athleteCounts = [];
                    foreach ($dayClasses as $dc) {
                        $athleteCounts[(int)$dc['id']] = (int)($dc['total_athletes'] ?? 0);
                    }
                    $dayTimelineRows = \App\Helpers\RollScheduleHelper::buildDisplayTimelineForDay((int)$day, $row['schedule_timeline_json'] ?? null, $athleteCounts, $mergePemula);
                ?>
                <table class="w-full text-left text-sm text-slate-600">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[10px] uppercase font-black tracking-wider text-slate-400">
                        <tr>
                            <th class="p-3">Waktu (Pukul)</th>
                            <?php if ($dayTimelineRows !== null): ?>
                                <th class="p-3 text-center">Babak</th>
                            <?php endif; ?>
                            <th class="p-3 text-center">Heat</th>
                            <th class="p-3">No. Lomba</th>
                            <th class="p-3">Jarak</th>
                            <th class="p-3">Kelompok Umur</th>
                            <th class="p-3">Kategori</th>
                            <th class="p-3">Gender</th>
                            <th class="p-3 text-center">Peserta</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if ($dayTimelineRows !== null): ?>
                            <?php foreach ($dayTimelineRows as $tr):
                                $badge = (string)($tr['round_badge'] ?? 'FINAL');
                                $badgeCls = match ($badge) {
                                    'KUALIFIKASI'    => 'bg-blue-100 text-blue-700',
                                    'PEREMPAT FINAL' => 'bg-amber-100 text-amber-700',
                                    'SEMI FINAL'     => 'bg-orange-100 text-orange-700',
                                    default          => 'bg-emerald-100 text-emerald-700',
                                };
                                $rowBg = !empty($tr['is_pemula_block']) ? 'hover:bg-slate-50 bg-blue-50/30' : 'hover:bg-slate-50';
                                $gVal = (string)($tr['gender'] ?? '-');
                            ?>
                            <tr class="<?= $rowBg ?>">
                                <td class="p-3 font-black text-indigo-600 whitespace-nowrap"><?= htmlspecialchars((string)($tr['race_time'] ?? '-')) ?></td>
                                <td class="p-3 text-center"><span class="px-2 py-0.5 rounded text-[10px] font-black uppercase <?= $badgeCls ?>"><?= htmlspecialchars($badge) ?></span></td>
                                <td class="p-3 text-center font-bold text-slate-700">
                                    <span class="bg-emerald-50 text-emerald-700 px-2 py-1 rounded text-xs"><?= (int)($tr['heats'] ?? 0) ?></span>
                                </td>
                                <td class="p-3 font-bold text-slate-800">
                                    <?= htmlspecialchars((string)($tr['race_number'] ?? '-')) ?>
                                    <?php if (($tr['category_name'] ?? '') === 'EKSEBISI'): ?>
                                        <span class="ml-2 bg-red-100 text-red-600 px-2 py-0.5 rounded font-black text-[9px] uppercase tracking-widest border border-red-200">Eksebisi</span>
                                    <?php endif; ?>
                                </td>
                                <td class="p-3 text-blue-600 font-bold uppercase"><?= htmlspecialchars((string)($tr['distance_name'] ?? '-')) ?></td>
                                <td class="p-3 font-bold text-slate-700 uppercase"><?= htmlspecialchars((string)($tr['group_name'] ?? '-')) ?></td>
                                <td class="p-3 text-xs uppercase font-bold tracking-widest text-slate-500"><?= htmlspecialchars((string)($tr['roller_name'] ?? '-')) ?></td>
                                <td class="p-3 text-xs font-bold">
                                    <?php if ($gVal === 'Putra'): ?>
                                        <span class="text-blue-600 bg-blue-50 px-2 py-1 rounded">🔵 Putra</span>
                                    <?php elseif ($gVal === 'Putri'): ?>
                                        <span class="text-pink-600 bg-pink-50 px-2 py-1 rounded">🔴 Putri</span>
                                    <?php else: ?>
                                        <?= htmlspecialchars($gVal) ?>
                                    <?php endif; ?>
                                </td>
                                <td class="p-3 text-center font-bold text-slate-700">
                                    <span class="bg-indigo-50 text-indigo-700 px-2 py-1 rounded text-xs"><?= (int)($tr['total_athletes'] ?? 0) ?></span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                        <?php 
                        usort($dayClasses, function($a, $b) {
                            $cmp = strnatcmp($a['race_number'], $b['race_number']);
                            if ($cmp === 0) {
                                return -strcmp($a['gender'] ?? '', $b['gender'] ?? '');
                            }
                            return $cmp;
                        });

                        $pemulaGroup = [];
                        $renderPemulaGroup = function($group) {
                            if (empty($group)) return;
                            $time = $group[0]['race_time'] ?? '-';
                            $heats = 0; $athletes = 0;
                            $races = []; $dists = []; $kus = []; $genders = [];
                            foreach ($group as $g) {
                                $heats += (int)($g['total_heats'] ?? 0);
                                $athletes += (int)($g['total_athletes'] ?? 0);
                                
                                $raceLabel = $g['race_number'];
                                if (($g['category_name'] ?? '') === 'EKSEBISI') {
                                    $raceLabel .= ' <span class="text-red-500 font-black">(Eks)</span>';
                                }
                                $races[] = $raceLabel;
                                
                                $dist = $g['distance_name'] ?? $g['distance'];
                                if ($dist) $dists[] = $dist;
                                if ($g['group_name']) $kus[] = $g['group_name'];
                                $gn = $g['gender'] === 'Putra' ? '🔵 Putra' : ($g['gender'] === 'Putri' ? '🔴 Putri' : $g['gender']);
                                if ($gn) $genders[] = $gn;
                            }
                            $racesStr = implode(' & ', array_unique($races));
                            $distStr = implode(' & ', array_unique($dists));
                            $kuStr = implode(', ', array_unique($kus));
                            $genderStr = implode(' & ', array_unique($genders));
                            ?>
                            <tr class="hover:bg-slate-50 bg-blue-50/30">
                                <td class="p-3 font-black text-indigo-600"><?= htmlspecialchars($time) ?></td>
                                <td class="p-3 text-center font-bold text-slate-700">
                                    <span class="bg-emerald-50 text-emerald-700 px-2 py-1 rounded text-xs"><?= $heats ?></span>
                                </td>
                                <td class="p-3 font-bold text-slate-800"><?= htmlspecialchars($racesStr) ?></td>
                                <td class="p-3 text-blue-600 font-bold uppercase"><?= htmlspecialchars($distStr) ?></td>
                                <td class="p-3 font-bold text-slate-700 uppercase"><?= htmlspecialchars($kuStr) ?></td>
                                <td class="p-3 text-xs uppercase font-bold tracking-widest text-slate-500">PEMULA</td>
                                <td class="p-3 text-xs font-bold"><?= $genderStr ?></td>
                                <td class="p-3 text-center font-bold text-slate-700">
                                    <span class="bg-indigo-50 text-indigo-700 px-2 py-1 rounded text-xs"><?= $athletes ?></span>
                                </td>
                            </tr>
                            <?php
                        };

                        foreach ($dayClasses as $c) {
                            $isPemula = $mergePemula && \App\Helpers\RollScheduleHelper::isPemulaTimedBlock((string)($c['roller_name'] ?? ''), (string)($c['group_name'] ?? ''), (string)($c['distance_name'] ?? $c['distance'] ?? ''));

                            if ($isPemula) {
                                $pemulaGroup[] = $c;
                            } else {
                                if (!empty($pemulaGroup)) {
                                    $renderPemulaGroup($pemulaGroup);
                                    $pemulaGroup = [];
                                }
                                ?>
                                <tr class="hover:bg-slate-50">
                                    <td class="p-3 font-black text-indigo-600"><?= htmlspecialchars($c['race_time'] ?? '-') ?></td>
                                    <td class="p-3 text-center font-bold text-slate-700">
                                        <span class="bg-emerald-50 text-emerald-700 px-2 py-1 rounded text-xs"><?= (int)($c['total_heats'] ?? 0) ?></span>
                                    </td>
                                    <td class="p-3 font-bold text-slate-800">
                                        <?= htmlspecialchars($c['race_number']) ?>
                                        <?php if (($c['category_name'] ?? '') === 'EKSEBISI'): ?>
                                            <span class="ml-2 bg-red-100 text-red-600 px-2 py-0.5 rounded font-black text-[9px] uppercase tracking-widest border border-red-200">Eksebisi</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="p-3 text-blue-600 font-bold uppercase">
                                        <?= htmlspecialchars($c['distance_name'] ?? $c['distance']) ?>
                                    </td>
                                    <td class="p-3 font-bold text-slate-700 uppercase"><?= htmlspecialchars($c['group_name'] ?? '-') ?></td>
                                    <td class="p-3 text-xs uppercase font-bold tracking-widest text-slate-500"><?= htmlspecialchars($c['roller_name'] ?? '-') ?></td>
                                    <td class="p-3 text-xs font-bold">
                                        <?php if ($c['gender'] === 'Putra'): ?>
                                            <span class="text-blue-600 bg-blue-50 px-2 py-1 rounded">🔵 Putra</span>
                                        <?php elseif ($c['gender'] === 'Putri'): ?>
                                            <span class="text-pink-600 bg-pink-50 px-2 py-1 rounded">🔴 Putri</span>
                                        <?php else: ?>
                                            <?= htmlspecialchars($c['gender']) ?>
                                        <?php endif; ?>
                                    </td>
                                    <td class="p-3 text-center font-bold text-slate-700">
                                        <span class="bg-indigo-50 text-indigo-700 px-2 py-1 rounded text-xs"><?= (int)($c['total_athletes'] ?? 0) ?></span>
                                    </td>
                                </tr>
                                <?php
                            }
                        }
                        if (!empty($pemulaGroup)) {
                            $renderPemulaGroup($pemulaGroup);
                        }
                        ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

