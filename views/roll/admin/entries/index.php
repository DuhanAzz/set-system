<div class="max-w-[95%] mx-auto mb-8 flex flex-col md:flex-row justify-between items-end gap-4">
    <div>
        <h1 class="text-3xl font-black uppercase italic text-slate-900 leading-none">Verifikasi Pendaftaran</h1>
        <p class="text-xs text-slate-500 font-bold uppercase tracking-widest mt-2">Pantau Klub & Pembayaran Masuk</p>
    </div>
    
    <div class="flex gap-3 items-center">
        <a href="<?= getenv('APP_URL') ?>/roll/admin/entries/manual_invoices" class="px-5 py-2 bg-amber-500 hover:bg-amber-600 text-white rounded-xl shadow-sm border border-amber-600 text-[11px] font-black uppercase tracking-widest transition flex items-center gap-2 h-full">
            <span class="text-lg leading-none">🧾</span> Tagihan Manual
        </a>
        <a href="<?= getenv('APP_URL') ?>/roll/admin/entries/manual_add" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl shadow-sm border border-blue-700 text-[11px] font-black uppercase tracking-widest transition flex items-center gap-2 h-full">
            <span class="text-lg leading-none">+</span> Tambah Pendaftar Manual
        </a>
        <div class="px-5 py-2 bg-white rounded-xl shadow-sm border border-slate-200 text-right">
            <span class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest">Total Pendaftar</span>
            <span class="block text-xl font-black text-slate-800"><?= count($listData) ?></span>
        </div>
    </div>
</div>

<?php if(isset($_SESSION['flash_message'])): ?>
    <?php
    $flashType = $_SESSION['flash_type'] ?? 'info';
    $flashClass = match($flashType) {
        'success' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'warning' => 'bg-amber-50 text-amber-700 border-amber-200',
        'error'   => 'bg-red-50 text-red-700 border-red-200',
        default   => 'bg-blue-50 text-blue-700 border-blue-200',
    };
    ?>
    <div class="max-w-[95%] mx-auto mb-6 p-4 rounded-xl border <?= $flashClass ?> flex items-center justify-between">
        <span class="font-bold text-sm"><?= htmlspecialchars((string)$_SESSION['flash_message']) ?></span>
        <button type="button" onclick="this.parentElement.style.display='none'" class="opacity-50 hover:opacity-100 font-bold text-sm px-2">✕</button>
    </div>
    <?php unset($_SESSION['flash_message'], $_SESSION['flash_type']); ?>
<?php endif; ?>

    <?php
        $evTotals = $auditSummary['event_totals'] ?? ['total' => 0, 'gender' => 0, 'age' => 0, 'pon' => 0];
        $auditByClub = $auditSummary['by_club'] ?? [];
    ?>
    <?php if (($evTotals['total'] ?? 0) > 0): ?>
    <div class="max-w-[95%] mx-auto mb-6 p-4 rounded-2xl border bg-red-50 border-red-200 text-red-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2 shadow-sm">
        <div class="text-xs font-bold">
            🚨 <strong>Audit Anomali Pendaftaran Event:</strong>
            Ditemukan <strong><?= (int)$evTotals['total'] ?> entri bermasalah</strong>
            (Salah Gender: <?= (int)($evTotals['gender'] ?? 0) ?> &bull; Salah KU: <?= (int)($evTotals['age'] ?? 0) ?> &bull; Eks-PON Non-Senior: <?= (int)($evTotals['pon'] ?? 0) ?>).
            Klik <em>Lihat Detail</em> pada klub bertanda merah untuk memperbaiki.
        </div>
    </div>
    <?php endif; ?>

<div class="max-w-[95%] mx-auto bg-white rounded-[2.5rem] shadow-sm border border-slate-200 overflow-hidden min-h-[500px]">
    
    <?php if($targetEventId == 0): ?>
        <div class="flex flex-col items-center justify-center py-32 text-center opacity-50">
            <div class="text-5xl mb-4 grayscale">⚠️</div>
            <h3 class="font-black text-slate-400 uppercase tracking-widest text-lg">Anda Belum Memilih Event Aktif</h3>
        </div>
    <?php elseif(empty($listData)): ?>
        <div class="flex flex-col items-center justify-center py-32 text-center opacity-50">
            <div class="text-5xl mb-4 grayscale">📭</div>
            <h3 class="font-black text-slate-400 uppercase tracking-widest text-lg">Belum Ada Pendaftar</h3>
        </div>
    <?php else: ?>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50 border-b border-slate-100">
                    <tr>
                        <th class="py-4 px-6 text-[9px] font-black text-slate-400 uppercase tracking-widest w-12">No</th>
                        <th class="py-4 px-4 text-[9px] font-black text-slate-400 uppercase tracking-widest">Klub / Kontingen</th>
                        <th class="py-4 px-4 text-[9px] font-black text-slate-400 uppercase tracking-widest">Ringkasan</th>
                        <th class="py-4 px-4 text-[9px] font-black text-slate-400 uppercase tracking-widest text-center">Bukti Bayar</th>
                        <th class="py-4 px-4 text-[9px] font-black text-slate-400 uppercase tracking-widest text-center">Status</th>
                        <th class="py-4 px-6 text-[9px] font-black text-slate-400 uppercase tracking-widest text-right">Aksi</th>
                    </tr>
                </thead>
                
                <tbody class="divide-y divide-slate-100">
                    <?php foreach($listData as $i => $row): 
                        $status = $row['payment_status'] ?? 'Unpaid';
                    ?>
                    <tr class="group hover:bg-slate-50 transition <?= $status == 'Pending' ? 'bg-amber-50/40' : '' ?>">
                        
                        <td class="py-4 px-6 font-black text-slate-300 italic"><?= $i + 1 ?></td>
                        
                        <td class="py-4 px-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-full bg-slate-100 flex items-center justify-center text-lg shadow-sm border border-slate-200">
                                    🛼
                                </div>
                                <div>
                                    <h4 class="font-black text-slate-800 uppercase text-xs">
                                        <?= htmlspecialchars($row['nama_lengkap']) ?>
                                    </h4>
                                    <div class="text-[10px] font-bold text-slate-400">
                                        <?= htmlspecialchars($row['email'] ?? 'No Email') ?>
                                    </div>
                                </div>
                            </div>
                        </td>

                        <td class="py-4 px-4">
                            <?php $clubAudit = $auditByClub[(int)$row['club_id']] ?? ['total' => 0, 'gender' => 0, 'age' => 0, 'pon' => 0]; ?>
                            <div class="flex flex-col gap-1">
                                <span class="inline-flex items-center gap-1 text-[10px] font-bold text-slate-500">
                                    <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                                    <?= $row['total_entries'] ?> Entri Lomba
                                </span>
                                <?php if($row['amount'] > 0): ?>
                                <span class="text-[10px] font-bold text-slate-400">
                                    Tagihan: <span class="text-emerald-600">Rp <?= number_format($row['amount'], 0, ',', '.') ?></span>
                                </span>
                                <?php endif; ?>
                                <?php if (($clubAudit['total'] ?? 0) > 0): ?>
                                    <span class="inline-flex items-center gap-1 text-[9px] font-black uppercase tracking-wider bg-red-100 text-red-700 border border-red-200 px-2 py-0.5 rounded-md w-fit mt-0.5">
                                        ⚠️ <?= (int)$clubAudit['total'] ?> Anomali
                                        (<?php
                                            $partsAudit = [];
                                            if (!empty($clubAudit['gender'])) $partsAudit[] = (int)$clubAudit['gender'] . ' Gender';
                                            if (!empty($clubAudit['age'])) $partsAudit[] = (int)$clubAudit['age'] . ' KU';
                                            if (!empty($clubAudit['pon'])) $partsAudit[] = (int)$clubAudit['pon'] . ' PON';
                                            echo implode(', ', $partsAudit);
                                        ?>)
                                    </span>
                                <?php endif; ?>
                            </div>
                        </td>

                        <td class="py-4 px-4 text-center">
                            <?php if(!empty($row['file_path'])): ?>
                                <a href="<?= getenv('APP_URL') ?>/uploads/payments/<?= htmlspecialchars($row['file_path']) ?>" target="_blank" class="inline-flex items-center gap-1 px-3 py-1 rounded-lg bg-blue-50 text-blue-600 border border-blue-200 hover:bg-blue-100 text-[9px] font-bold uppercase transition">
                                    👁️ Lihat Bukti
                                </a>
                            <?php else: ?>
                                <span class="text-[9px] font-bold text-slate-400 italic">Belum Upload</span>
                            <?php endif; ?>
                        </td>

                        <td class="py-4 px-4 text-center">
                            <?php 
                            $badgeClass = match($status) {
                                'Paid' => 'bg-emerald-100 text-emerald-700 border-emerald-200',
                                'Pending' => 'bg-amber-100 text-amber-700 border-amber-200 animate-pulse',
                                'Rejected' => 'bg-red-100 text-red-700 border-red-200',
                                default => 'bg-slate-100 text-slate-500 border-slate-200'
                            };
                            ?>
                            <span class="px-3 py-1 rounded-full text-[9px] font-black uppercase tracking-widest border <?= $badgeClass ?>">
                                <?= $status ?>
                            </span>
                        </td>

                        <td class="py-4 px-6 text-right">
                            <div class="flex items-center justify-end gap-2">
                                
                                <a href="<?= getenv('APP_URL') ?>/roll/admin/entries/detail?id=<?= $row['club_id'] ?>&event_id=<?= $targetEventId ?>" 
                                   class="px-4 py-2 rounded-lg bg-slate-800 text-white hover:bg-slate-900 text-[10px] font-black uppercase transition shadow-lg shadow-slate-200">
                                    Lihat Detail
                                </a>

                                <?php if($status == "Paid"): ?>
                                    <form method="POST" action="<?= getenv("APP_URL") ?>/roll/admin/entries" class="inline" onsubmit="return confirm('Batal Verifikasi Lunas? Status akan kembali Pending.');">
                                        <input type="hidden" name="rollback_payment_id" value="<?= $row["payment_id"] ?>">
                                        <button type="submit" class="px-3 py-2 rounded-lg bg-orange-50 text-orange-600 border border-orange-200 hover:bg-orange-500 hover:text-white text-[9px] font-black uppercase transition" title="Batal Verifikasi">
                                            ⏪ Batal
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <?php if($status == 'Pending'): ?>
                                    <form method="POST" action="<?= getenv('APP_URL') ?>/roll/admin/entries" class="inline" onsubmit="return confirm('Tolak Pembayaran ini?');">
                                        <input type="hidden" name="reject_payment_id" value="<?= $row['payment_id'] ?>">
                                        <button type="submit" class="w-8 h-8 rounded-lg bg-red-50 text-red-600 border border-red-200 hover:bg-red-500 hover:text-white flex items-center justify-center transition" title="Tolak">
                                            ✕
                                        </button>
                                    </form>
                                    <form method="POST" action="<?= getenv('APP_URL') ?>/roll/admin/entries" class="inline" onsubmit="return confirm('Verifikasi LUNAS?');">
                                        <input type="hidden" name="approve_payment_id" value="<?= $row['payment_id'] ?>">
                                        <button type="submit" class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-200 hover:bg-emerald-500 hover:text-white flex items-center justify-center transition" title="Terima">
                                            ✓
                                        </button>
                                    </form>
                                <?php endif; ?>
                                
                                <form method="POST" action="<?= getenv('APP_URL') ?>/roll/admin/entries" class="inline ml-2" onsubmit="return confirm('Hapus permanen seluruh pendaftaran klub ini? Tindakan ini tidak bisa dibatalkan.');">
                                    <input type="hidden" name="delete_club_id" value="<?= $row['club_id'] ?>">
                                    <button type="submit" class="w-8 h-8 rounded-lg bg-slate-50 text-slate-600 border border-slate-200 hover:bg-slate-500 hover:text-white flex items-center justify-center transition" title="Hapus Permanen">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </form>

                            </div>
                        </td>

                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php endif; ?>
</div>
