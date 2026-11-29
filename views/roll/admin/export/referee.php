<?php
$filters = $filters ?? ['category' => 'ALL', 'scope' => 'paid', 'status' => 'all', 'search' => ''];
$totals = $totals ?? [];
$classes = $classes ?? [];
$categories = $categories ?? [];
$queryBase = http_build_query([
    'category' => $filters['category'] ?? 'ALL',
    'scope'    => $filters['scope'] ?? 'paid',
    'status'   => $filters['status'] ?? 'all',
    'search'   => $filters['search'] ?? '',
]);
?>

<div class="max-w-7xl mx-auto space-y-6 pb-16">
    <!-- HEADER -->
    <div class="flex flex-col lg:flex-row justify-between items-start lg:items-end gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <a href="<?= getenv('APP_URL') ?>/roll/admin/export" class="text-[11px] font-black uppercase tracking-widest text-slate-400 hover:text-slate-700 transition">← Ekspor & Laporan</a>
                <span class="text-slate-300">/</span>
                <span class="text-[11px] font-black uppercase tracking-widest text-indigo-600">Panel Wasit & Juri</span>
            </div>
            <h1 class="text-3xl font-black uppercase italic text-slate-900 leading-none">Rekap Peserta per Nomor Lomba</h1>
            <p class="text-xs text-slate-500 font-bold uppercase tracking-widest mt-2">
                <?= htmlspecialchars($event['event_name'] ?? 'Event Aktif') ?> • Persiapan Technical Meeting, Call Room & Lembar Kerja Juri
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="<?= getenv('APP_URL') ?>/roll/admin/export/print_referee_summary?<?= $queryBase ?>" target="_blank"
               class="px-4 py-2.5 bg-slate-900 hover:bg-slate-800 text-white rounded-xl font-black text-[11px] uppercase tracking-widest shadow-sm transition flex items-center gap-1.5">
                <span>🖨️</span> Cetak Rekap TM
            </a>
            <a href="<?= getenv('APP_URL') ?>/roll/admin/export/export_referee_excel?<?= $queryBase ?>"
               class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-black text-[11px] uppercase tracking-widest shadow-sm transition flex items-center gap-1.5">
                <span>📊</span> Export Excel (.xls)
            </a>
            <a href="<?= getenv('APP_URL') ?>/roll/admin/export/export_referee_csv?<?= $queryBase ?>"
               class="px-4 py-2.5 bg-teal-600 hover:bg-teal-700 text-white rounded-xl font-black text-[11px] uppercase tracking-widest shadow-sm transition flex items-center gap-1.5">
                <span>📄</span> Export CSV
            </a>
            <a href="<?= getenv('APP_URL') ?>/roll/admin/export/print_judge_sheets?mode=callroom&category=<?= urlencode($filters['category']) ?>" target="_blank"
               class="px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-black text-[11px] uppercase tracking-widest shadow-sm transition flex items-center gap-1.5">
                <span>📋</span> Call Room
            </a>
            <a href="<?= getenv('APP_URL') ?>/roll/admin/export/print_judge_sheets?mode=judge&category=<?= urlencode($filters['category']) ?>" target="_blank"
               class="px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-black text-[11px] uppercase tracking-widest shadow-sm transition flex items-center gap-1.5">
                <span>⏱️</span> Blanko Juri
            </a>
            <a href="<?= getenv('APP_URL') ?>/roll/admin/export/print_judge_sheets?mode=dq" target="_blank"
               class="px-4 py-2.5 bg-red-600 hover:bg-red-700 text-white rounded-xl font-black text-[11px] uppercase tracking-widest shadow-sm transition flex items-center gap-1.5">
                <span>🚨</span> Form Berita Acara DQ
            </a>
        </div>
    </div>

    <!-- KPI CARDS -->
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Nomor Lomba</p>
            <p class="text-2xl font-black text-slate-900 mt-1"><?= number_format($totals['total_classes'] ?? 0) ?></p>
            <p class="text-[10px] font-bold text-slate-400 mt-0.5"><?= number_format($totals['heat_classes'] ?? 0) ?> Heat / <?= number_format($totals['direct_final_classes'] ?? 0) ?> Final</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <p class="text-[10px] font-black uppercase tracking-widest text-emerald-600">Atlet Paid</p>
            <p class="text-2xl font-black text-emerald-700 mt-1"><?= number_format($totals['paid_entries'] ?? 0) ?></p>
            <p class="text-[10px] font-bold text-slate-400 mt-0.5"><?= number_format($totals['paid_athletes_unique'] ?? 0) ?> Skater Unik</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <p class="text-[10px] font-black uppercase tracking-widest text-indigo-600">Tim Beregu Paid</p>
            <p class="text-2xl font-black text-indigo-700 mt-1"><?= number_format($totals['paid_teams'] ?? 0) ?></p>
            <p class="text-[10px] font-bold text-slate-400 mt-0.5"><?= number_format($totals['unpaid_teams'] ?? 0) ?> Pending/Unpaid</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <p class="text-[10px] font-black uppercase tracking-widest text-blue-600">Estimasi Seri</p>
            <p class="text-2xl font-black text-blue-700 mt-1"><?= number_format($totals['estimated_heats'] ?? 0) ?></p>
            <p class="text-[10px] font-bold text-slate-400 mt-0.5">Total Heat / Final</p>
        </div>
        <div class="bg-amber-50 rounded-2xl border border-amber-200 p-4 shadow-sm">
            <p class="text-[10px] font-black uppercase tracking-widest text-amber-700">Peserta Minim</p>
            <p class="text-2xl font-black text-amber-700 mt-1"><?= number_format($totals['low_classes'] ?? 0) ?></p>
            <p class="text-[10px] font-bold text-amber-600 mt-0.5">Kandidat Gabung TM</p>
        </div>
        <div class="bg-rose-50 rounded-2xl border border-rose-200 p-4 shadow-sm">
            <p class="text-[10px] font-black uppercase tracking-widest text-rose-700">Kelas Kosong (0)</p>
            <p class="text-2xl font-black text-rose-700 mt-1"><?= number_format($totals['empty_classes'] ?? 0) ?></p>
            <p class="text-[10px] font-bold text-rose-600 mt-0.5">Belum Ada Starter</p>
        </div>
    </div>

    <!-- FILTER BAR -->
    <form method="GET" action="<?= getenv('APP_URL') ?>/roll/admin/export/referee" class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm grid grid-cols-1 md:grid-cols-5 gap-3 items-end">
        <div class="md:col-span-2">
            <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Cari Nomor / Jarak / KU</label>
            <input type="text" name="search" value="<?= htmlspecialchars($filters['search'] ?? '') ?>" placeholder="Contoh: 500m, Eliminasi, KU C, 104..."
                   class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>
        <div>
            <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Kategori</label>
            <select name="category" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <option value="ALL">Semua Kategori</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= htmlspecialchars($cat) ?>" <?= strcasecmp($filters['category'] ?? '', $cat) === 0 ? 'selected' : '' ?>><?= htmlspecialchars($cat) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Cakupan Hitungan</label>
            <select name="scope" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <option value="paid" <?= ($filters['scope'] ?? 'paid') === 'paid' ? 'selected' : '' ?>>Hanya Paid (Resmi Start)</option>
                <option value="all" <?= ($filters['scope'] ?? '') === 'all' ? 'selected' : '' ?>>Paid + Unpaid/Pending (Proyeksi)</option>
            </select>
        </div>
        <div class="flex gap-2">
            <div class="flex-1">
                <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Status TM</label>
                <select name="status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <option value="all" <?= ($filters['status'] ?? 'all') === 'all' ? 'selected' : '' ?>>Semua</option>
                    <option value="heat" <?= ($filters['status'] ?? '') === 'heat' ? 'selected' : '' ?>>Butuh Heat</option>
                    <option value="direct_final" <?= ($filters['status'] ?? '') === 'direct_final' ? 'selected' : '' ?>>Langsung Final</option>
                    <option value="low" <?= ($filters['status'] ?? '') === 'low' ? 'selected' : '' ?>>Minim (&lt;=3 / &lt;2 Tim)</option>
                    <option value="empty" <?= ($filters['status'] ?? '') === 'empty' ? 'selected' : '' ?>>Kosong (0)</option>
                </select>
            </div>
            <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-black text-xs uppercase tracking-widest transition">Filter</button>
        </div>
    </form>

    <!-- TABLE -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <?php if (empty($classes)): ?>
            <div class="py-20 text-center text-slate-400">
                <div class="text-5xl mb-3 opacity-40">📭</div>
                <p class="font-black uppercase tracking-widest text-sm">Tidak ada nomor lomba yang cocok dengan filter</p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-900 text-white text-[10px] font-black uppercase tracking-widest">
                        <tr>
                            <th class="py-3.5 px-4">No. Race</th>
                            <th class="py-3.5 px-4">Kelas & Nomor Lomba</th>
                            <th class="py-3.5 px-3 text-center">KU / Gender</th>
                            <th class="py-3.5 px-3 text-center">Paid</th>
                            <th class="py-3.5 px-3 text-center">Pending/Unpaid</th>
                            <th class="py-3.5 px-3 text-center">Klub</th>
                            <th class="py-3.5 px-3 text-center">Max/Seri</th>
                            <th class="py-3.5 px-3 text-center">Estimasi Seri</th>
                            <th class="py-3.5 px-3 text-center">Status TM</th>
                            <th class="py-3.5 px-4 text-right">Aksi Juri / Panitia</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        <?php foreach ($classes as $row):
                            $raceBadge = $row['race_number'] !== '' ? ('R' . str_pad($row['race_number'], 3, '0', STR_PAD_LEFT)) : '-';
                            $statusBadge = match ($row['tm_status']) {
                                'empty'        => 'bg-rose-100 text-rose-700 border-rose-200',
                                'low'          => 'bg-amber-100 text-amber-800 border-amber-200',
                                'direct_final' => 'bg-blue-100 text-blue-700 border-blue-200',
                                default        => 'bg-emerald-100 text-emerald-700 border-emerald-200',
                            };
                        ?>
                        <tr class="hover:bg-slate-50 transition">
                            <td class="py-3 px-4 whitespace-nowrap">
                                <span class="inline-block px-2.5 py-1 rounded-lg font-black text-[11px] <?= $row['is_eksebisi'] ? 'bg-red-100 text-red-700' : 'bg-slate-800 text-white' ?>">
                                    <?= htmlspecialchars($raceBadge) ?>
                                </span>
                                <?php if ($row['race_time'] !== ''): ?>
                                    <div class="text-[10px] font-bold text-slate-400 mt-1"><?= htmlspecialchars($row['race_time']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-1.5 mb-0.5">
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[9px] font-black uppercase"><?= htmlspecialchars($row['skate_class']) ?></span>
                                    <?php if ($row['is_team']): ?>
                                        <span class="px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-700 text-[9px] font-black uppercase">Beregu</span>
                                    <?php endif; ?>
                                    <?php if ($row['is_eksebisi']): ?>
                                        <span class="px-1.5 py-0.5 rounded bg-red-100 text-red-700 text-[9px] font-black uppercase">Eksebisi</span>
                                    <?php endif; ?>
                                </div>
                                <div class="font-black text-slate-800 uppercase"><?= htmlspecialchars($row['distance_name']) ?></div>
                            </td>
                            <td class="py-3 px-3 text-center whitespace-nowrap">
                                <div class="font-black text-slate-700"><?= htmlspecialchars($row['group_name']) ?></div>
                                <div class="text-[10px] font-bold text-slate-400 uppercase"><?= htmlspecialchars($row['gender']) ?></div>
                            </td>
                            <td class="py-3 px-3 text-center">
                                <?php if ($row['is_team']): ?>
                                    <div class="font-black text-indigo-700 text-sm"><?= (int)$row['paid_teams'] ?> Tim</div>
                                    <div class="text-[10px] font-bold text-slate-500">(<?= (int)$row['paid_entries'] ?> Atlet)</div>
                                <?php else: ?>
                                    <div class="font-black text-emerald-700 text-sm"><?= (int)$row['paid_entries'] ?></div>
                                    <div class="text-[10px] font-bold text-slate-400">Pa: <?= (int)$row['paid_pa'] ?> | Pi: <?= (int)$row['paid_pi'] ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-3 text-center">
                                <?php if ((int)$row['unpaid_entries'] > 0): ?>
                                    <span class="px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-700 font-black text-[11px]">
                                        +<?= $row['is_team'] ? ((int)$row['unpaid_teams'] . ' Tim / ') : '' ?><?= (int)$row['unpaid_entries'] ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-slate-300 font-bold">0</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-3 text-center font-bold text-slate-600"><?= (int)$row['paid_clubs'] ?></td>
                            <td class="py-3 px-3 text-center">
                                <div class="font-black text-slate-700"><?= (int)$row['max_lanes'] ?></div>
                                <div class="text-[9px] font-bold text-slate-400 uppercase"><?= $row['mechanism'] === 'starting_list' ? 'Start List' : 'Heat' ?></div>
                            </td>
                            <td class="py-3 px-3 text-center">
                                <div class="font-black text-blue-700 text-sm"><?= (int)$row['estimated_heats'] ?> Seri</div>
                                <?php if ((int)$row['generated_heats'] > 0): ?>
                                    <div class="text-[9px] font-bold text-emerald-600">✅ <?= (int)$row['generated_heats'] ?> Heat Ada</div>
                                <?php elseif ((int)$row['paid_entries'] > 0): ?>
                                    <div class="text-[9px] font-bold text-slate-400">Belum Seed</div>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-3 text-center whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-full border text-[10px] font-black uppercase <?= $statusBadge ?>">
                                    <?= htmlspecialchars($row['tm_status_label']) ?>
                                </span>
                            </td>
                            <td class="py-3 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <?php if ((int)$row['paid_entries'] > 0): ?>
                                        <a href="<?= getenv('APP_URL') ?>/roll/admin/export/print_judge_sheets?mode=judge&race_class_id=<?= (int)$row['class_id'] ?>" target="_blank"
                                           class="px-2.5 py-1.5 rounded-lg bg-blue-50 text-blue-700 border border-blue-200 hover:bg-blue-600 hover:text-white font-black text-[10px] uppercase transition" title="Cetak Blanko Juri Kelas Ini">
                                            ⏱️ Blanko
                                        </a>
                                        <a href="<?= getenv('APP_URL') ?>/roll/admin/export/print_judge_sheets?mode=callroom&race_class_id=<?= (int)$row['class_id'] ?>" target="_blank"
                                           class="px-2.5 py-1.5 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-600 hover:text-white font-black text-[10px] uppercase transition" title="Cetak Call Room Kelas Ini">
                                            📋 Call
                                        </a>
                                    <?php endif; ?>
                                    <?php if ((int)$row['generated_heats'] > 0): ?>
                                        <a href="<?= getenv('APP_URL') ?>/roll/admin/pelotons/detail?class_id=<?= (int)$row['class_id'] ?>" target="_blank"
                                           class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-700 border border-slate-200 hover:bg-slate-800 hover:text-white font-black text-[10px] uppercase transition">
                                            Seri
                                        </a>
                                        <a href="<?= getenv('APP_URL') ?>/roll/admin/results?race_class_id=<?= (int)$row['class_id'] ?>"
                                           class="px-2.5 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-600 hover:text-white font-black text-[10px] uppercase transition">
                                            Hasil
                                        </a>
                                    <?php elseif ($row['tm_status'] === 'low'): ?>
                                        <a href="<?= getenv('APP_URL') ?>/roll/admin/pelotons/global"
                                           class="px-2.5 py-1.5 rounded-lg bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-600 hover:text-white font-black text-[10px] uppercase transition">
                                            Gabung
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
