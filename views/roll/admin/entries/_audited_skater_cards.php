<?php
/**
 * Shared partial: Daftar kartu atlet teraudit (Salah Gender, Salah KU, Eks-PON) + aksi Koreksi Profil & Pindah Kelas.
 * Variabel yang diharapkan: $eventId, $groupedSkaters, $corrReturnUrl
 */
$cardReturnUrl = $corrReturnUrl ?? ($_SERVER['REQUEST_URI'] ?? (getenv('APP_URL') . '/roll/admin/entries'));
?>
<?php if (empty($groupedSkaters)): ?>
    <div class="bg-white rounded-[2.5rem] p-10 text-center border border-slate-200">
        <p class="font-bold text-slate-400 text-sm">Belum ada atlet yang didaftarkan.</p>
    </div>
<?php else: ?>
    <div class="space-y-6">
    <?php foreach ($groupedSkaters as $skaterId => $data):
        $info = $data['info'];
        $events = $data['items'];
        $isMale = ($info['gender'] == 'Putra');
        $bgHeader = $isMale ? 'bg-blue-50' : 'bg-pink-50';
        $textColor = $isMale ? 'text-blue-600' : 'text-pink-600';
        $iconColor = $isMale ? 'bg-blue-500' : 'bg-pink-500';
        $subtotal = $data['subtotal'];
        $profilePayload = htmlspecialchars(json_encode([
            'id'             => (int)($info['id'] ?? $skaterId),
            'nama'           => (string)$info['nama'],
            'raw_gender'     => (string)($info['raw_gender'] ?? ($isMale ? 'M' : 'F')),
            'lahir'          => (string)($info['lahir'] ?? ''),
            'is_pon_veteran' => (int)($info['is_pon_veteran'] ?? 0),
        ], JSON_INVALID_UTF8_SUBSTITUTE) ?: '{}', ENT_QUOTES, 'UTF-8');
    ?>
        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm card-atlet">
            <div class="p-4 flex flex-wrap justify-between items-center gap-3 border-b border-slate-100 <?= $bgHeader ?> card-header">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-full <?= $iconColor ?> text-white flex items-center justify-center text-[10px] font-black shadow-sm">
                        <?= $isMale ? 'P' : 'W' ?>
                    </div>
                    <div>
                        <h3 class="text-sm font-black text-slate-800 uppercase italic leading-tight flex items-center gap-2 flex-wrap">
                            <?= htmlspecialchars($info['nama']) ?>
                            <?php if (!empty($info['is_pon_veteran'])): ?>
                                <span class="bg-amber-100 text-amber-700 px-2 py-0.5 rounded-full text-[9px] font-black tracking-widest border border-amber-200">🏅 PON</span>
                            <?php endif; ?>
                        </h3>
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                            <?= htmlspecialchars($info['gender']) ?> &bull; Lahir: <?= !empty($info['lahir']) ? date('Y', strtotime($info['lahir'])) : '-' ?>
                            <?php if (isset($info['effective_age'])): ?>
                                (<?= (int)$info['effective_age'] ?> Thn)
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-2.5">
                    <button type="button" data-profile="<?= $profilePayload ?>" onclick="openProfileCorrectionModal(this)"
                            class="px-2.5 py-1.5 rounded-lg bg-white/90 hover:bg-slate-900 text-slate-700 hover:text-white border border-slate-300 text-[10px] font-black uppercase tracking-wider transition cursor-pointer shadow-sm"
                            title="Ubah Gender / Tgl Lahir Atlet & Migrasi Otomatis Kelas">
                        ✏️ Koreksi Profil
                    </button>
                    <div class="text-right">
                        <span class="block font-mono font-bold text-sm <?= $textColor ?>">
                            Rp <?= number_format($subtotal, 0, ',', '.') ?>
                        </span>
                    </div>
                </div>
            </div>
            <div class="divide-y divide-slate-50">
                <?php foreach ($events as $ev):
                    $audit = $ev['audit'] ?? ['has_anomaly' => false, 'badges' => []];
                    $rowHighlight = !empty($audit['has_anomaly']) ? 'bg-red-50/40 hover:bg-red-50/70' : 'hover:bg-slate-50';
                    $sugg = $ev['suggested_match'] ?? null;
                    $entryId = (int)($ev['entry_id'] ?? 0);
                    $sourceLabel = trim(($ev['class_name'] ?? '') . ' | ' . ($ev['distance_name'] ?? $ev['distance'] ?? '') . ' - KU ' . ($ev['age_group'] ?? '-') . ' (' . ($ev['class_gender'] ?? '-') . ')');
                    $movePayload = htmlspecialchars(json_encode([
                        'entry_id'       => $entryId,
                        'race_class_id'  => (int)($ev['race_class_id'] ?? 0),
                        'skate_class_id' => (int)($ev['skate_class_id'] ?? 0),
                        'distance_id'    => (int)($ev['distance_id'] ?? 0),
                        'skater_name'    => (string)$info['nama'],
                        'skater_gender'  => (string)($info['raw_gender'] ?? ($isMale ? 'M' : 'F')),
                        'effective_age'  => (int)($info['effective_age'] ?? 0),
                        'is_pon_veteran' => (int)($info['is_pon_veteran'] ?? 0),
                        'source_label'   => $sourceLabel,
                    ], JSON_INVALID_UTF8_SUBSTITUTE) ?: '{}', ENT_QUOTES, 'UTF-8');
                ?>
                    <div class="px-4 py-3 flex flex-col sm:flex-row sm:justify-between sm:items-center gap-2 transition-colors card-row <?= $rowHighlight ?>">
                        <div class="flex flex-col">
                            <span class="text-xs font-bold text-slate-700 uppercase flex items-center gap-2 flex-wrap">
                                <?php if (!empty($ev['class_name'])): ?>
                                    <span class="bg-indigo-100 text-indigo-700 px-2 py-0.5 rounded text-[9px] border border-indigo-200"><?= htmlspecialchars(strtoupper($ev['class_name'])) ?></span>
                                <?php endif; ?>
                                <?= htmlspecialchars((string)($ev['distance'] ?? '')) ?> - <?= htmlspecialchars(strtoupper((string)($ev['stroke'] ?? ''))) ?>
                                <?php if (!empty($ev['is_team']) && !empty($ev['team_name'])): ?>
                                    <span class="bg-purple-100 text-purple-700 px-2 py-0.5 rounded text-[9px] font-black border border-purple-200">Tim: <?= htmlspecialchars($ev['team_name']) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($ev['is_manual'])): ?>
                                    <span class="bg-amber-100 text-amber-700 px-2 py-0.5 rounded text-[9px] font-black tracking-widest border border-amber-200" title="Ditambahkan/Diubah oleh Admin">+ Tambahan Admin</span>
                                <?php endif; ?>
                            </span>
                            <span class="text-[10px] text-slate-400 font-medium mt-0.5 uppercase">
                                KU <?= htmlspecialchars((string)($ev['age_group'] ?? '-')) ?> &bull; Kelas <?= htmlspecialchars((string)($ev['class_gender'] ?: '-')) ?>
                            </span>
                            <?php if (!empty($audit['badges'])): ?>
                                <div class="mt-1.5 flex flex-col gap-1">
                                    <?php foreach ($audit['badges'] as $bd): ?>
                                        <div class="inline-flex items-center gap-1.5 text-red-700 bg-red-100/80 border border-red-200 rounded-md px-2 py-1 w-fit">
                                            <span class="text-[10px]">⚠️</span>
                                            <span class="text-[9px] font-black uppercase tracking-wider leading-tight">
                                                <?= htmlspecialchars($bd['label']) ?>: <?= htmlspecialchars($bd['detail']) ?>
                                            </span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <?php if ($entryId > 0): ?>
                        <div class="flex items-center gap-1.5 shrink-0 flex-wrap">
                            <?php if ($sugg):
                                $suggDesc = trim(($sugg['distance_name'] ?? '') . ' ' . ($sugg['group_name'] ?? '') . ' (' . ($sugg['class_gender'] ?? '') . ')');
                            ?>
                                <form method="POST" action="<?= getenv('APP_URL') ?>/roll/admin/entries/move_entry_class" class="inline"
                                      onsubmit="return confirm('Sesuaikan kelas <?= htmlspecialchars(addslashes($info['nama'])) ?> ke <?= htmlspecialchars(addslashes($suggDesc)) ?>?');">
                                    <input type="hidden" name="event_id" value="<?= (int)$eventId ?>">
                                    <input type="hidden" name="entry_id" value="<?= $entryId ?>">
                                    <input type="hidden" name="target_class_id" value="<?= (int)$sugg['id'] ?>">
                                    <input type="hidden" name="return_url" value="<?= htmlspecialchars($cardReturnUrl) ?>">
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[9px] font-black uppercase tracking-wider shadow-sm transition cursor-pointer">
                                        🔄 Pindah → <?= htmlspecialchars($sugg['group_name'] . ' ' . $sugg['class_gender']) ?>
                                    </button>
                                </form>
                            <?php endif; ?>

                            <?php if (empty($ev['is_team'])): ?>
                                <button type="button" data-move="<?= $movePayload ?>" onclick="openMoveEntryClassModal(this)"
                                        class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-indigo-600 text-slate-600 hover:text-white border border-slate-200 text-[9px] font-black uppercase tracking-wider transition cursor-pointer"
                                        title="Pilih kelas tujuan secara manual">
                                    ↔️ Pilih Kelas
                                </button>
                            <?php endif; ?>

                            <form method="POST" action="<?= getenv('APP_URL') ?>/roll/admin/entries/safe_delete_entry" class="inline"
                                  onsubmit="return confirm('Hapus entri ini secara aman (termasuk membersihkan peloton bila belum ada hasil lomba)?');">
                                <input type="hidden" name="event_id" value="<?= (int)$eventId ?>">
                                <input type="hidden" name="entry_id" value="<?= $entryId ?>">
                                <input type="hidden" name="return_url" value="<?= htmlspecialchars($cardReturnUrl) ?>">
                                <button type="submit" class="px-2 py-1 rounded-lg bg-red-50 hover:bg-red-600 text-red-600 hover:text-white border border-red-200 text-[9px] font-black uppercase transition cursor-pointer" title="Hapus Entri Aman">
                                    🗑️
                                </button>
                            </form>
                        </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>
    </div>
<?php endif; ?>
