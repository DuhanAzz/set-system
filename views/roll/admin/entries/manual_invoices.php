<div class="max-w-[95%] mx-auto mb-8 flex flex-col md:flex-row justify-between items-end gap-4">
    <div>
        <h1 class="text-3xl font-black uppercase italic text-slate-900 leading-none">Tagihan Token</h1>
        <p class="text-xs text-slate-500 font-bold uppercase tracking-widest mt-2">Daftar tagihan pendaftaran jalur token (MAN-TOK).</p>
    </div>
    
    <div class="flex gap-3 items-center">
        <a href="<?= getenv('APP_URL') ?>/roll/admin/entries" class="px-5 py-2 bg-slate-600 hover:bg-slate-700 text-white rounded-xl shadow-sm border border-slate-700 text-[11px] font-black uppercase tracking-widest transition flex items-center gap-2 h-full">
            <span class="text-lg leading-none">🔙</span> Kembali ke Reguler
        </a>
    </div>
</div>

<?php if(isset($_SESSION['flash_message'])): ?>
    <?php
    $ftTok = $_SESSION['flash_type'] ?? 'success';
    $flashClsTok = $ftTok === 'error'
        ? 'bg-red-50 text-red-700 border border-red-200'
        : ($ftTok === 'warning' ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200');
    ?>
    <div class="max-w-[95%] mx-auto mb-6 p-4 rounded-xl <?= $flashClsTok ?> flex items-center justify-between">
        <div class="flex items-center gap-3">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <span class="font-bold text-sm"><?= htmlspecialchars((string)$_SESSION['flash_message']) ?></span>
        </div>
        <button onclick="this.parentElement.style.display='none'" class="opacity-50 hover:opacity-100"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg></button>
    </div>
    <?php unset($_SESSION['flash_message'], $_SESSION['flash_type']); ?>
<?php endif; ?>

<?php $auditByInvoice = $auditSummary['by_invoice'] ?? []; ?>

<div class="max-w-[95%] mx-auto">
    <?php if(empty($invoices)): ?>
        <div class="flex flex-col items-center justify-center py-32 text-center opacity-50 bg-white rounded-3xl border border-slate-200 shadow-sm">
            <div class="text-5xl mb-4 grayscale">📭</div>
            <h3 class="font-black text-slate-400 uppercase tracking-widest text-lg">Belum Ada Tagihan Token</h3>
        </div>
    <?php else: ?>

        <?php
        $terkirimInvoices = array_filter($invoices, fn($inv) => $inv['status'] !== 'Unpaid');
        $drafInvoices = array_filter($invoices, fn($inv) => $inv['status'] === 'Unpaid');
        
        $tables = [
            'Terkirim <span class="text-xs text-slate-400 font-bold normal-case">*Sudah mengirim (terverifikasi/belum terverifikasi)</span>' => $terkirimInvoices,
            'Draf <span class="text-xs text-slate-400 font-bold normal-case">*Belum mengirimkan ke admin</span>' => $drafInvoices,
        ];
        ?>

        <?php foreach($tables as $title => $tableInvoices): ?>
        <?php if(empty($tableInvoices)) continue; ?>
        
        <h3 class="font-black text-slate-800 uppercase text-lg mb-3 mt-6 ml-2"><?= $title ?></h3>
        <div class="bg-white rounded-3xl shadow-sm border border-slate-200 overflow-hidden mb-8">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[10px] font-black text-slate-400 uppercase tracking-widest">
                        <th class="py-4 px-6 w-16">#</th>
                        <th class="py-4 px-4">Nama Club</th>
                        <th class="py-4 px-4">Invoice / Kode Token</th>
                        <th class="py-4 px-4">Tagihan & Entri</th>
                        <th class="py-4 px-4 text-center">Bukti Transfer</th>
                        <th class="py-4 px-4 text-center">Status</th>
                        <th class="py-4 px-6 text-right">Aksi</th>
                    </tr>
                </thead>
                
                <tbody class="divide-y divide-slate-100">
                    <?php 
                    $i = 0;
                    foreach($tableInvoices as $inv): 
                        $i++;
                        $code = $inv['invoice_code'];
                        $details = $invoiceDetails[$code] ?? [];
                        $status = $inv['status'];
                    ?>
                    <tr class="group hover:bg-slate-50 transition <?= $status == 'Pending' ? 'bg-amber-50/40' : '' ?>">
                        
                        <td class="py-4 px-6 font-black text-slate-300 italic"><?= $i ?></td>
                        
                        <td class="py-4 px-4">
                            <div class="font-black text-slate-700 text-xs uppercase">
                                <?= htmlspecialchars($inv['club_name'] ?? 'Independen') ?>
                            </div>
                        </td>

                        <td class="py-4 px-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-full bg-slate-100 flex items-center justify-center text-lg shadow-sm border border-slate-200">
                                    🎫
                                </div>
                                <div>
                                    <h4 class="font-black text-slate-800 uppercase text-xs">
                                        <?= htmlspecialchars($code) ?>
                                    </h4>
                                    <div class="text-[10px] font-bold text-slate-400">
                                        <?= date('d M Y H:i', strtotime($inv['created_at'])) ?>
                                    </div>
                                </div>
                            </div>
                        </td>

                        <td class="py-4 px-4">
                            <?php $invAudit = $auditByInvoice[$code] ?? ['total' => 0, 'gender' => 0, 'age' => 0, 'pon' => 0]; ?>
                            <div class="flex flex-col gap-1">
                                <span class="inline-flex items-center gap-1 text-[10px] font-bold text-slate-500">
                                    <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                                    <?= count($details) ?> Entri Atlet
                                </span>
                                <?php if($inv['total_amount'] > 0): ?>
                                <span class="text-[10px] font-bold text-slate-400">
                                    Tagihan: <span class="text-emerald-600">Rp <?= number_format($inv['total_amount'], 0, ',', '.') ?></span>
                                </span>
                                <?php endif; ?>
                                <?php if (($invAudit['total'] ?? 0) > 0): ?>
                                    <span class="inline-flex items-center gap-1 text-[9px] font-black uppercase tracking-wider bg-red-100 text-red-700 border border-red-200 px-2 py-0.5 rounded-md w-fit mt-0.5">
                                        ⚠️ <?= (int)$invAudit['total'] ?> Anomali
                                        (<?php
                                            $partsTok = [];
                                            if (!empty($invAudit['gender'])) $partsTok[] = (int)$invAudit['gender'] . ' Gender';
                                            if (!empty($invAudit['age'])) $partsTok[] = (int)$invAudit['age'] . ' KU';
                                            if (!empty($invAudit['pon'])) $partsTok[] = (int)$invAudit['pon'] . ' PON';
                                            echo implode(', ', $partsTok);
                                        ?>)
                                    </span>
                                <?php endif; ?>
                            </div>
                        </td>

                        <td class="py-4 px-4 text-center">
                            <?php if(!empty($inv['payment_proof'])): ?>
                                <a href="<?= getenv('APP_URL') ?>/uploads/payments/<?= htmlspecialchars($inv['payment_proof']) ?>" target="_blank" class="inline-flex items-center gap-1 px-3 py-1 rounded-lg bg-blue-50 text-blue-600 border border-blue-200 hover:bg-blue-100 text-[9px] font-bold uppercase transition">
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
                                
                                <a href="<?= getenv('APP_URL') ?>/roll/admin/entries/manual_invoice_detail?invoice_code=<?= urlencode($inv['invoice_code']) ?>&event_id=<?= $targetEventId ?>" class="px-4 py-2 rounded-lg bg-slate-800 text-white hover:bg-slate-900 text-[10px] font-black uppercase transition shadow-lg shadow-slate-200 inline-block text-center">
                                    Lihat Detail
                                </a>

                                <?php if($status === 'Paid'): ?>
                                    <form method="POST" action="<?= getenv('APP_URL') ?>/roll/admin/entries/manual_invoice_action" class="inline" onsubmit="return confirm('Batal Verifikasi Lunas? Status akan kembali Unpaid.');">
                                        <input type="hidden" name="id" value="<?= $inv['id'] ?>">
                                        <input type="hidden" name="action" value="rollback">
                                        <button type="submit" class="px-3 py-2 rounded-lg bg-orange-50 text-orange-600 border border-orange-200 hover:bg-orange-500 hover:text-white text-[9px] font-black uppercase transition" title="Batal Verifikasi">
                                            ⏪ Batal
                                        </button>
                                    </form>
                                <?php elseif($status === 'Pending' || $status === 'Unpaid'): ?>
                                    <form method="POST" action="<?= getenv('APP_URL') ?>/roll/admin/entries/manual_invoice_action" class="inline" onsubmit="return confirm('Tolak Pembayaran ini?');">
                                        <input type="hidden" name="id" value="<?= $inv['id'] ?>">
                                        <input type="hidden" name="invoice_code" value="<?= htmlspecialchars($inv['invoice_code']) ?>">
                                        <input type="hidden" name="action" value="reject">
                                        <button type="submit" class="w-8 h-8 rounded-lg bg-red-50 text-red-600 border border-red-200 hover:bg-red-500 hover:text-white flex items-center justify-center transition" title="Tolak">
                                            ✕
                                        </button>
                                    </form>
                                    <form method="POST" action="<?= getenv('APP_URL') ?>/roll/admin/entries/manual_invoice_action" class="inline" onsubmit="return confirm('Verifikasi LUNAS?');">
                                        <input type="hidden" name="id" value="<?= $inv['id'] ?>">
                                        <input type="hidden" name="invoice_code" value="<?= htmlspecialchars($inv['invoice_code']) ?>">
                                        <input type="hidden" name="action" value="approve">
                                        <button type="submit" class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-200 hover:bg-emerald-500 hover:text-white flex items-center justify-center transition" title="Terima">
                                            ✓
                                        </button>
                                    </form>
                                <?php endif; ?>
                                
                                <form method="POST" action="<?= getenv('APP_URL') ?>/roll/admin/entries/manual_invoice_action" class="inline ml-2" onsubmit="return confirm('Hapus permanen tagihan dan SELURUH entri terkait? Tindakan ini tidak bisa dibatalkan.');">
                                    <input type="hidden" name="id" value="<?= $inv['id'] ?>">
                                    <input type="hidden" name="invoice_code" value="<?= htmlspecialchars($inv['invoice_code']) ?>">
                                    <input type="hidden" name="action" value="delete">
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
        <?php endforeach; ?>

    <?php endif; ?>
</div>
