<?php
/**
 * Panel Atur Urutan & Pindah Hari Nomor Lomba (tanpa mengubah atau menghapus peserta/peloton/hasil).
 * Dipakai di /roll/admin/events/classes.
 */
$reorderDays = \App\Helpers\RollScheduleHelper::groupClassesForReorder($classes ?? []);
if (empty($reorderDays)) {
    return;
}
$maxDayNum = max(array_keys($reorderDays));
$eventDateStart = $row['event_date_start'] ?? '';
?>

<div id="raceReorderSection" class="mt-8 bg-white rounded-2xl border border-slate-200/80 shadow-xl overflow-hidden">
    <div class="p-6 border-b border-slate-200 bg-slate-50 flex flex-wrap justify-between items-center gap-4">
        <div>
            <h3 class="text-lg font-bold text-slate-800 uppercase tracking-widest">🔀 Atur Urutan &amp; Pindah Hari Nomor Lomba</h3>
            <p class="text-[11px] font-bold text-slate-500 mt-1">
                Tarik kartu (drag &amp; drop), klik <strong>↑ / ↓</strong>, atau pilih <strong>Hari Tujuan</strong>. Data peserta, peloton, dan hasil lomba tetap aman.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <label class="inline-flex items-center gap-2 cursor-pointer bg-white px-3 py-1.5 rounded-lg border border-slate-200 text-[11px] font-bold text-slate-700">
                <input type="checkbox" id="chkAutoRenumberRaces" checked class="rounded text-indigo-600 focus:ring-indigo-500">
                <span>Auto-nomori ulang (101, 102... / 201...)</span>
            </label>
            <button type="button" onclick="addReorderDayColumn()"
                    class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-[10px] font-black uppercase tracking-wider transition cursor-pointer">
                + Tambah Hari
            </button>
        </div>
    </div>

    <div class="p-6 space-y-5">
        <div id="raceReorderGrid" class="grid grid-cols-1 lg:grid-cols-3 gap-4 items-start">
            <?php foreach ($reorderDays as $day => $dayGroups):
                $dateStr = '';
                if (!empty($eventDateStart) && $eventDateStart !== '0000-00-00') {
                    try {
                        $dt = new DateTime($eventDateStart);
                        if ($day > 1) $dt->modify('+' . ($day - 1) . ' days');
                        $dateStr = $dt->format('d M Y');
                    } catch (Exception $e) {}
                }
            ?>
            <div class="race-day-col bg-slate-50 rounded-2xl border border-slate-200 p-3 space-y-2.5 min-h-[140px]" data-day="<?= (int)$day ?>">
                <div class="flex items-center justify-between border-b border-slate-200 pb-2 px-1">
                    <div>
                        <span class="text-xs font-black text-slate-800 uppercase tracking-widest">Hari Ke-<?= (int)$day ?></span>
                        <?php if ($dateStr): ?>
                            <span class="text-[10px] font-bold text-slate-400 ml-1">(<?= htmlspecialchars($dateStr) ?>)</span>
                        <?php endif; ?>
                    </div>
                    <span class="day-count-badge px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-700 text-[10px] font-black">
                        <?= count($dayGroups) ?> Nomor
                    </span>
                </div>

                <div class="race-day-list space-y-2 min-h-[80px]" data-day="<?= (int)$day ?>">
                    <?php foreach ($dayGroups as $gIdx => $grp):
                        $cidsJson = htmlspecialchars(json_encode($grp['class_ids']));
                        $genderStr = implode(' & ', $grp['genders']);
                        $rollerLower = strtolower($grp['roller_name']);
                        $catCls = strpos($rollerLower, 'speed') !== false
                            ? 'bg-fuchsia-100 text-fuchsia-700'
                            : (strpos($rollerLower, 'pemula') !== false ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700');
                    ?>
                    <div class="race-reorder-card bg-white rounded-xl border border-slate-200 hover:border-indigo-300 p-2.5 shadow-sm cursor-grab active:cursor-grabbing select-none transition"
                         draggable="true"
                         data-class-ids="<?= $cidsJson ?>"
                         data-orig-num="<?= htmlspecialchars($grp['race_number']) ?>"
                         data-orig-day="<?= (int)$day ?>">
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="text-slate-400 text-xs font-black" title="Tarik untuk memindahkan">⋮⋮</span>
                                <span class="race-num-preview px-2 py-0.5 rounded bg-slate-800 text-white text-[10px] font-black tracking-wide">
                                    R<?= htmlspecialchars($grp['race_number']) ?>
                                </span>
                                <span class="px-1.5 py-0.5 rounded text-[9px] font-black uppercase <?= $catCls ?>">
                                    <?= htmlspecialchars($grp['roller_name']) ?>
                                </span>
                                <?php if (($grp['category_name'] ?? '') === 'EKSEBISI'): ?>
                                    <span class="px-1.5 py-0.5 rounded bg-red-100 text-red-600 text-[9px] font-black uppercase">Eks</span>
                                <?php endif; ?>
                            </div>
                            <div class="flex items-center gap-1 shrink-0">
                                <button type="button" onclick="moveRaceCardStep(this, -1)" title="Geser naik"
                                        class="btn-race-up px-1.5 py-0.5 rounded bg-slate-100 hover:bg-slate-200 disabled:opacity-30 text-[10px] font-black text-slate-700 cursor-pointer">↑</button>
                                <button type="button" onclick="moveRaceCardStep(this, 1)" title="Geser turun"
                                        class="btn-race-down px-1.5 py-0.5 rounded bg-slate-100 hover:bg-slate-200 disabled:opacity-30 text-[10px] font-black text-slate-700 cursor-pointer">↓</button>
                            </div>
                        </div>

                        <div class="text-xs font-bold text-slate-800 leading-snug">
                            <?= htmlspecialchars($grp['distance_name']) ?> — <span class="text-indigo-700"><?= htmlspecialchars($grp['group_name']) ?></span>
                            <span class="text-[10px] text-slate-500 font-semibold">(<?= htmlspecialchars($genderStr) ?>, <?= (int)$grp['total_athletes'] ?> atlet)</span>
                        </div>

                        <div class="mt-2 pt-2 border-t border-slate-100 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5">
                                <span class="text-[10px] font-bold text-slate-400 uppercase">Hari:</span>
                                <select onchange="moveRaceCardToDay(this, parseInt(this.value, 10))"
                                        class="select-target-day rounded-lg border-slate-300 text-[11px] font-bold py-0.5 px-2 bg-slate-50 text-slate-700">
                                    <?php for ($dOpt = 1; $dOpt <= max(3, $maxDayNum); $dOpt++): ?>
                                        <option value="<?= $dOpt ?>" <?= $dOpt === (int)$day ? 'selected' : '' ?>>Hari <?= $dOpt ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <input type="text"
                                   value="<?= htmlspecialchars($grp['race_number']) ?>"
                                   oninput="refreshRaceReorderPreviews()"
                                   class="input-manual-race-num hidden w-20 text-center rounded-lg border-slate-300 text-[11px] font-black py-0.5 px-1.5 text-slate-800"
                                   title="Nomor Lomba Manual">
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="flex flex-col sm:flex-row justify-between items-center gap-3 pt-4 border-t border-slate-100">
            <span id="raceReorderChangedCount" class="text-xs font-bold text-slate-500">Belum ada perubahan urutan atau hari.</span>
            <div class="flex items-center gap-2">
                <button type="button" onclick="window.location.reload()"
                        class="px-4 py-2.5 rounded-xl bg-white border border-slate-200 hover:bg-slate-100 text-slate-600 text-xs font-bold uppercase tracking-wider transition cursor-pointer">
                    ↺ Reset
                </button>
                <button type="button" id="btnSaveRaceReorder" onclick="saveRaceReorder(this)"
                        class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-50 text-white text-xs font-black uppercase tracking-widest shadow-md transition cursor-pointer">
                    💾 Simpan Urutan &amp; Hari Baru
                </button>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    const eventIdForReorder = <?= (int)($eventId ?? ($row['id'] ?? 0)) ?>;
    let maxDayKnown = <?= (int)max(3, $maxDayNum) ?>;

    function syncDaySelectors() {
        const cols = Array.from(document.querySelectorAll('#raceReorderGrid .race-day-col'));
        cols.forEach(c => {
            const d = parseInt(c.dataset.day || '1', 10);
            if (d > maxDayKnown) maxDayKnown = d;
        });

        document.querySelectorAll('#raceReorderGrid .race-reorder-card').forEach(card => {
            const col = card.closest('.race-day-col');
            const curDay = parseInt(col ? col.dataset.day : '1', 10);
            const sel = card.querySelector('.select-target-day');
            if (!sel) return;
            sel.innerHTML = '';
            for (let d = 1; d <= maxDayKnown; d++) {
                const opt = document.createElement('option');
                opt.value = String(d);
                opt.textContent = 'Hari ' + d;
                if (d === curDay) opt.selected = true;
                sel.appendChild(opt);
            }
        });
    }

    function formatRaceNumForDay(dayNum, indexZeroBased) {
        const seq = indexZeroBased + 1;
        return seq < 100 ? (String(dayNum) + String(seq).padStart(2, '0')) : (String(dayNum) + String(seq));
    }

    window.refreshRaceReorderPreviews = function() {
        const autoMode = document.getElementById('chkAutoRenumberRaces')?.checked ?? true;
        let changedClasses = 0;

        document.querySelectorAll('#raceReorderGrid .race-day-col').forEach(col => {
            const dayNum = parseInt(col.dataset.day || '1', 10);
            const list = col.querySelector('.race-day-list');
            const cards = list ? Array.from(list.querySelectorAll('.race-reorder-card')) : [];
            const countBadge = col.querySelector('.day-count-badge');
            if (countBadge) countBadge.textContent = cards.length + ' Nomor';

            cards.forEach((card, idx) => {
                const origNum = card.dataset.origNum || '';
                const manualInput = card.querySelector('.input-manual-race-num');
                const previewBadge = card.querySelector('.race-num-preview');
                const upBtn = card.querySelector('.btn-race-up');
                const downBtn = card.querySelector('.btn-race-down');
                if (upBtn) upBtn.disabled = (idx === 0);
                if (downBtn) downBtn.disabled = (idx === cards.length - 1);

                let targetNum = origNum;
                if (autoMode) {
                    targetNum = formatRaceNumForDay(dayNum, idx);
                    if (manualInput) {
                        manualInput.classList.add('hidden');
                        manualInput.value = targetNum;
                    }
                } else if (manualInput) {
                    manualInput.classList.remove('hidden');
                    targetNum = (manualInput.value || '').trim() || formatRaceNumForDay(dayNum, idx);
                }

                card.dataset.targetNum = targetNum;
                const isChanged = (targetNum !== origNum);
                if (isChanged) {
                    changedClasses++;
                    card.classList.add('ring-2', 'ring-emerald-400', 'bg-emerald-50/40');
                    if (previewBadge) {
                        previewBadge.textContent = 'R' + origNum + ' → R' + targetNum;
                        previewBadge.className = 'race-num-preview px-2 py-0.5 rounded bg-emerald-600 text-white text-[10px] font-black tracking-wide';
                    }
                } else {
                    card.classList.remove('ring-2', 'ring-emerald-400', 'bg-emerald-50/40');
                    if (previewBadge) {
                        previewBadge.textContent = 'R' + origNum;
                        previewBadge.className = 'race-num-preview px-2 py-0.5 rounded bg-slate-800 text-white text-[10px] font-black tracking-wide';
                    }
                }
            });
        });

        const statusEl = document.getElementById('raceReorderChangedCount');
        if (statusEl) {
            statusEl.textContent = changedClasses > 0
                ? (changedClasses + ' grup nomor lomba berubah posisi/hari.')
                : 'Belum ada perubahan urutan atau hari.';
            statusEl.className = changedClasses > 0 ? 'text-xs font-black text-emerald-700' : 'text-xs font-bold text-slate-500';
        }
    };

    window.addReorderDayColumn = function() {
        const grid = document.getElementById('raceReorderGrid');
        if (!grid) return;
        const existingDays = Array.from(grid.querySelectorAll('.race-day-col')).map(c => parseInt(c.dataset.day || '0', 10));
        const nextDay = (existingDays.length ? Math.max(...existingDays) : 0) + 1;
        if (nextDay > maxDayKnown) maxDayKnown = nextDay;

        const col = document.createElement('div');
        col.className = 'race-day-col bg-slate-50 rounded-2xl border border-slate-200 p-3 space-y-2.5 min-h-[140px]';
        col.dataset.day = String(nextDay);
        col.innerHTML = `
            <div class="flex items-center justify-between border-b border-slate-200 pb-2 px-1">
                <div><span class="text-xs font-black text-slate-800 uppercase tracking-widest">Hari Ke-${nextDay}</span></div>
                <span class="day-count-badge px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-700 text-[10px] font-black">0 Nomor</span>
            </div>
            <div class="race-day-list space-y-2 min-h-[80px]" data-day="${nextDay}"></div>
        `;
        grid.appendChild(col);
        syncDaySelectors();
        window.refreshRaceReorderPreviews();
    };

    window.moveRaceCardStep = function(btn, delta) {
        const card = btn ? btn.closest('.race-reorder-card') : null;
        const list = card ? card.parentElement : null;
        if (!card || !list) return;
        const sibling = delta < 0 ? card.previousElementSibling : card.nextElementSibling;
        if (!sibling || !sibling.classList.contains('race-reorder-card')) return;
        if (delta < 0) list.insertBefore(card, sibling);
        else list.insertBefore(sibling, card);
        window.refreshRaceReorderPreviews();
    };

    window.moveRaceCardToDay = function(sel, targetDay) {
        const card = sel ? sel.closest('.race-reorder-card') : null;
        let targetList = document.querySelector(`#raceReorderGrid .race-day-list[data-day="${targetDay}"]`);
        if (!targetList) {
            const grid = document.getElementById('raceReorderGrid');
            if (!grid) return;
            const col = document.createElement('div');
            col.className = 'race-day-col bg-slate-50 rounded-2xl border border-slate-200 p-3 space-y-2.5 min-h-[140px]';
            col.dataset.day = String(targetDay);
            col.innerHTML = `
                <div class="flex items-center justify-between border-b border-slate-200 pb-2 px-1">
                    <div><span class="text-xs font-black text-slate-800 uppercase tracking-widest">Hari Ke-${targetDay}</span></div>
                    <span class="day-count-badge px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-700 text-[10px] font-black">0 Nomor</span>
                </div>
                <div class="race-day-list space-y-2 min-h-[80px]" data-day="${targetDay}"></div>
            `;
            grid.appendChild(col);
            targetList = col.querySelector('.race-day-list');
        }
        if (card && targetList) {
            targetList.appendChild(card);
            const manualInput = card.querySelector('.input-manual-race-num');
            if (manualInput && !(document.getElementById('chkAutoRenumberRaces')?.checked)) {
                const cur = (manualInput.value || '').trim();
                manualInput.value = cur.length >= 2 ? (String(targetDay) + cur.slice(1)) : formatRaceNumForDay(targetDay, 0);
            }
            syncDaySelectors();
            window.refreshRaceReorderPreviews();
        }
    };

    window.saveRaceReorder = async function(btn) {
        window.refreshRaceReorderPreviews();
        const assignments = [];
        document.querySelectorAll('#raceReorderGrid .race-reorder-card').forEach(card => {
            const targetNum = (card.dataset.targetNum || '').trim();
            const origNum = (card.dataset.origNum || '').trim();
            if (!targetNum || targetNum === origNum) return;
            let classIds = [];
            try { classIds = JSON.parse(card.dataset.classIds || '[]'); } catch (e) {}
            if (classIds.length > 0) {
                assignments.push({ class_ids: classIds, race_number: targetNum });
            }
        });

        if (assignments.length === 0) {
            alert('Belum ada perubahan urutan atau hari nomor lomba.');
            return;
        }
        if (!confirm(`Simpan perubahan ${assignments.length} nomor lomba?\n\nData atlet, heat, dan hasil tetap aman. Setelah disimpan, klik ⚡ Generate & Simpan Waktu untuk menghitung ulang jam jadwal.`)) {
            return;
        }

        const origText = btn.innerHTML;
        btn.disabled = true;
        btn.textContent = 'Menyimpan...';
        try {
            const fd = new FormData();
            fd.append('event_id', String(eventIdForReorder));
            fd.append('assignments', JSON.stringify(assignments));

            const res = await fetch('<?= getenv('APP_URL') ?>/roll/admin/events/reorder_races', {
                method: 'POST',
                body: fd
            });
            const data = await res.json();
            if (data.success) {
                window.location.reload();
            } else {
                alert('Gagal: ' + (data.message || 'Gagal menyimpan urutan nomor lomba.'));
                btn.disabled = false;
                btn.innerHTML = origText;
            }
        } catch (err) {
            alert('Terjadi kesalahan jaringan.');
            btn.disabled = false;
            btn.innerHTML = origText;
        }
    };

    document.addEventListener('DOMContentLoaded', function() {
        const grid = document.getElementById('raceReorderGrid');
        const autoChk = document.getElementById('chkAutoRenumberRaces');
        if (autoChk) {
            autoChk.addEventListener('change', window.refreshRaceReorderPreviews);
        }
        if (!grid) return;

        let dragged = null;

        grid.addEventListener('dragstart', function(e) {
            if (e.target.closest('button, select, input')) {
                e.preventDefault();
                return;
            }
            const card = e.target.closest('.race-reorder-card');
            if (!card) return;
            dragged = card;
            card.classList.add('opacity-50', 'ring-2', 'ring-indigo-500');
            if (e.dataTransfer) {
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/plain', card.dataset.origNum || '');
            }
        });

        grid.addEventListener('dragover', function(e) {
            if (!dragged) return;
            e.preventDefault();
            const targetCard = e.target.closest('.race-reorder-card');
            if (targetCard && targetCard !== dragged) {
                const list = targetCard.parentElement;
                const rect = targetCard.getBoundingClientRect();
                const after = e.clientY > (rect.top + rect.height / 2);
                list.insertBefore(dragged, after ? targetCard.nextSibling : targetCard);
                return;
            }
            const targetCol = e.target.closest('.race-day-col');
            if (targetCol) {
                const list = targetCol.querySelector('.race-day-list');
                if (list && !list.contains(dragged)) {
                    list.appendChild(dragged);
                }
            }
        });

        grid.addEventListener('dragend', function() {
            if (!dragged) return;
            dragged.classList.remove('opacity-50', 'ring-2', 'ring-indigo-500');
            dragged = null;
            syncDaySelectors();
            window.refreshRaceReorderPreviews();
        });

        syncDaySelectors();
        window.refreshRaceReorderPreviews();
    });
})();
</script>
