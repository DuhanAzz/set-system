<?php
/**
 * Shared partial: Ringkasan Anomali Gender/KU + Modal Koreksi Profil & Pindah Kelas Aman Admin.
 * Variabel yang diharapkan: $eventId, $anomalySummary, $eventClasses, $returnUrl
 */
$anomTot = $anomalySummary ?? ['total' => 0, 'gender' => 0, 'age' => 0, 'pon' => 0];
$corrReturnUrl = $returnUrl ?? ($_SERVER['REQUEST_URI'] ?? (getenv('APP_URL') . '/roll/admin/entries'));
$corrClassesJson = json_encode(array_map(static function ($c) {
    return [
        'id'            => (int)$c['id'],
        'race_number'   => (string)($c['race_number'] ?? ''),
        'skate_class_id'=> (int)$c['skate_class_id'],
        'distance_id'   => (int)$c['distance_id'],
        'class_name'    => (string)($c['class_name'] ?? ''),
        'distance_name' => (string)($c['distance_name'] ?? ''),
        'group_name'    => (string)($c['group_name'] ?? ''),
        'class_gender'  => (string)($c['class_gender'] ?? ''),
        'category_name' => (string)($c['category_name'] ?? ''),
        'min_year'      => (isset($c['min_year']) && $c['min_year'] !== '' && $c['min_year'] !== null) ? (int)$c['min_year'] : 0,
        'max_year'      => (isset($c['max_year']) && $c['max_year'] !== '' && $c['max_year'] !== null) ? (int)$c['max_year'] : 99,
    ];
}, $eventClasses ?? []), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?: '[]';
?>

<?php if (($anomTot['total'] ?? 0) > 0): ?>
<div class="max-w-7xl mx-auto mb-6 p-4 rounded-2xl bg-red-50 border border-red-200 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div class="flex items-start gap-3">
        <span class="text-xl leading-none">🚨</span>
        <div>
            <p class="text-xs font-black uppercase tracking-wider text-red-800">
                Terdeteksi <?= (int)$anomTot['total'] ?> Anomali Pendaftaran
            </p>
            <p class="text-[11px] font-bold text-red-700 mt-0.5">
                Salah Gender: <?= (int)($anomTot['gender'] ?? 0) ?> &bull;
                Salah KU: <?= (int)($anomTot['age'] ?? 0) ?> &bull;
                Eks-PON Non-Senior: <?= (int)($anomTot['pon'] ?? 0) ?>.
                Gunakan tombol <strong>Koreksi Profil</strong> atau <strong>Sesuaikan / Pindah Kelas</strong> pada entri yang ditandai merah di bawah.
            </p>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Modal Koreksi Profil Atlet & Sinkronisasi Kelas Otomatis -->
<div id="modalCorrectSkaterProfile" class="fixed inset-0 z-[100] hidden bg-slate-900/70 backdrop-blur-sm flex items-center justify-center p-4" onclick="if(event.target===this) closeProfileCorrectionModal()">
    <div class="bg-white w-full max-w-md rounded-2xl shadow-2xl overflow-hidden border border-slate-200">
        <div class="bg-slate-900 px-6 py-4 text-white flex items-center justify-between">
            <div>
                <h3 class="text-sm font-black uppercase tracking-wider">Koreksi Profil &amp; Sinkronkan Kelas</h3>
                <p id="corrProfileSkaterTitle" class="text-[11px] text-slate-300 font-bold mt-0.5"></p>
            </div>
            <button type="button" onclick="closeProfileCorrectionModal()" class="text-xl text-slate-300 hover:text-white">&times;</button>
        </div>
        <form method="POST" action="<?= getenv('APP_URL') ?>/roll/admin/entries/correct_skater_profile" class="p-6 space-y-4">
            <input type="hidden" name="event_id" value="<?= (int)$eventId ?>">
            <input type="hidden" name="skater_id" id="corr_skater_id">
            <input type="hidden" name="return_url" value="<?= htmlspecialchars($corrReturnUrl) ?>">

            <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-[11px] font-bold text-amber-900">
                Saat Gender atau Tanggal Lahir diubah, nomor lomba individu milik atlet yang menjadi tidak sesuai akan otomatis dipindahkan ke kelas padanan yang cocok (bila tersedia di event dan belum ada hasil lomba).
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-[10px] font-black text-slate-500 uppercase tracking-widest mb-1">Gender Atlet</label>
                    <select name="gender" id="corr_gender" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-bold text-slate-800">
                        <option value="M">Putra (M)</option>
                        <option value="F">Putri (F)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-black text-slate-500 uppercase tracking-widest mb-1">Tanggal Lahir</label>
                    <input type="date" name="birth_date" id="corr_birth_date" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-bold text-slate-800">
                </div>
            </div>

            <label class="flex items-center gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer">
                <input type="checkbox" name="is_pon_veteran" id="corr_is_pon" value="1" class="rounded text-amber-600 focus:ring-amber-500">
                <span class="text-xs font-bold text-slate-700">Atlet Veteran PON (Dipaksa masuk KU Senior)</span>
            </label>

            <div class="space-y-2 pt-1 border-t border-slate-100">
                <label class="flex items-start gap-2 cursor-pointer text-[11px] font-bold text-slate-600">
                    <input type="checkbox" name="remove_unmatched" value="1" class="mt-0.5 rounded text-red-600 focus:ring-red-500">
                    <span>Hapus otomatis entri individu lama bila kelas padanan tidak tersedia di event</span>
                </label>
                <label class="flex items-start gap-2 cursor-pointer text-[11px] font-bold text-slate-600">
                    <input type="checkbox" name="remove_invalid_team" value="1" class="mt-0.5 rounded text-red-600 focus:ring-red-500">
                    <span>Keluarkan otomatis atlet dari entri Tim/Relay bila menjadi tidak sesuai syarat</span>
                </label>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeProfileCorrectionModal()" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold uppercase cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-black uppercase tracking-wider shadow cursor-pointer">Simpan &amp; Sinkronkan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Pindah Kelas Lomba Manual -->
<div id="modalMoveEntryClass" class="fixed inset-0 z-[100] hidden bg-slate-900/70 backdrop-blur-sm flex items-center justify-center p-4" onclick="if(event.target===this) closeMoveEntryClassModal()">
    <div class="bg-white w-full max-w-md rounded-2xl shadow-2xl overflow-hidden border border-slate-200">
        <div class="bg-slate-900 px-6 py-4 text-white flex items-center justify-between">
            <div>
                <h3 class="text-sm font-black uppercase tracking-wider">Pindah Kelas Lomba</h3>
                <p id="moveClassSkaterTitle" class="text-[11px] text-slate-300 font-bold mt-0.5"></p>
            </div>
            <button type="button" onclick="closeMoveEntryClassModal()" class="text-xl text-slate-300 hover:text-white">&times;</button>
        </div>
        <form method="POST" action="<?= getenv('APP_URL') ?>/roll/admin/entries/move_entry_class" class="p-6 space-y-4">
            <input type="hidden" name="event_id" value="<?= (int)$eventId ?>">
            <input type="hidden" name="entry_id" id="move_entry_id">
            <input type="hidden" name="return_url" value="<?= htmlspecialchars($corrReturnUrl) ?>">

            <div class="text-[11px] font-bold text-slate-500 bg-slate-50 border border-slate-200 rounded-xl p-3">
                Kelas Asal: <span id="move_source_label" class="text-slate-800"></span>
            </div>

            <div>
                <label class="block text-[10px] font-black text-slate-500 uppercase tracking-widest mb-1">Pilih Kelas Tujuan (Sesuai Gender &amp; KU)</label>
                <select name="target_class_id" id="move_target_class_select" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-xs font-bold text-slate-800"></select>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeMoveEntryClassModal()" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold uppercase cursor-pointer">Batal</button>
                <button type="submit" id="btnSubmitMoveClass" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black uppercase tracking-wider shadow cursor-pointer">Pindahkan Kelas</button>
            </div>
        </form>
    </div>
</div>

<script>
const EVENT_CORRECTION_CLASSES = <?= $corrClassesJson ?>;

function parseModalBtnPayload(arg, attrName) {
    if (arg && typeof arg.getAttribute === 'function') {
        const raw = arg.getAttribute(attrName) || '{}';
        return JSON.parse(raw);
    }
    return arg || {};
}

function normCorrectionClassGender(raw) {
    const g = String(raw || '').toLowerCase().trim();
    if (['putra', 'pa', 'm', 'male', 'l', 'laki-laki'].includes(g)) return 'putra';
    if (['putri', 'pi', 'f', 'female', 'p', 'perempuan'].includes(g)) return 'putri';
    return 'campuran';
}

function openProfileCorrectionModal(arg) {
    const skater = parseModalBtnPayload(arg, 'data-profile');
    document.getElementById('corr_skater_id').value = skater.id || '';
    document.getElementById('corrProfileSkaterTitle').textContent = skater.nama || '';
    document.getElementById('corr_gender').value = (skater.raw_gender === 'F' ? 'F' : 'M');
    document.getElementById('corr_birth_date').value = String(skater.lahir || '').substring(0, 10);
    document.getElementById('corr_is_pon').checked = !!(skater.is_pon_veteran == 1);
    document.getElementById('modalCorrectSkaterProfile').classList.remove('hidden');
}

function closeProfileCorrectionModal() {
    document.getElementById('modalCorrectSkaterProfile').classList.add('hidden');
}

function openMoveEntryClassModal(arg) {
    const payload = parseModalBtnPayload(arg, 'data-move');
    document.getElementById('move_entry_id').value = payload.entry_id || '';
    document.getElementById('moveClassSkaterTitle').textContent = (payload.skater_name || '') + ' (' + (payload.skater_gender === 'F' ? 'Putri' : 'Putra') + ', ' + (payload.effective_age || 0) + ' Thn)';
    document.getElementById('move_source_label').textContent = payload.source_label || '-';

    const sel = document.getElementById('move_target_class_select');
    sel.innerHTML = '';

    const sGender = (payload.skater_gender === 'F' ? 'F' : 'M');
    const sAge = parseInt(payload.effective_age || '0', 10);
    const isPon = !!(payload.is_pon_veteran == 1);
    const curCid = parseInt(payload.race_class_id || '0', 10);

    const eligible = EVENT_CORRECTION_CLASSES.filter(c => {
        if (c.id === curCid) return false;
        const dLower = (c.distance_name || '').toLowerCase();
        if (dLower.includes('relay') || dLower.includes('team') || dLower.includes('pair') || /\bttt\b/.test(dLower)) return false;

        const cg = normCorrectionClassGender(c.class_gender);
        const gOk = (cg === 'campuran') || (cg === 'putra' && sGender === 'M') || (cg === 'putri' && sGender === 'F');
        if (!gOk) return false;

        const isEks = (c.category_name || '').toUpperCase() === 'EKSEBISI';
        if (!isEks && (sAge < c.min_year || sAge > c.max_year)) return false;
        if (isPon && !isEks && !(c.group_name || '').toLowerCase().includes('senior')) return false;
        return true;
    });

    eligible.sort((a, b) => {
        const aSame = (a.distance_id === payload.distance_id && a.skate_class_id === payload.skate_class_id) ? 0 : 1;
        const bSame = (b.distance_id === payload.distance_id && b.skate_class_id === payload.skate_class_id) ? 0 : 1;
        if (aSame !== bSame) return aSame - bSame;
        return a.id - b.id;
    });

    const submitBtn = document.getElementById('btnSubmitMoveClass');
    if (eligible.length === 0) {
        const opt = document.createElement('option');
        opt.value = '';
        opt.textContent = '- Tidak ada kelas tujuan yang memenuhi syarat -';
        sel.appendChild(opt);
        submitBtn.disabled = true;
        submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
    } else {
        eligible.forEach(c => {
            const opt = document.createElement('option');
            opt.value = String(c.id);
            const prefix = c.race_number ? ('R' + c.race_number + ' - ') : '';
            const sameTag = (c.distance_id === payload.distance_id && c.skate_class_id === payload.skate_class_id) ? ' ★ [Disarankan]' : '';
            opt.textContent = `${prefix}${c.class_name} | ${c.distance_name} - ${c.group_name} (${c.class_gender})${sameTag}`;
            sel.appendChild(opt);
        });
        submitBtn.disabled = false;
        submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
    }

    document.getElementById('modalMoveEntryClass').classList.remove('hidden');
}

function closeMoveEntryClassModal() {
    document.getElementById('modalMoveEntryClass').classList.add('hidden');
}
</script>
