<?php
/**
 * Shared panel: Pengaturan Durasi, Proyeksi Babak Lanjutan (QF/SF/Final), & Generate Jadwal Waktu.
 * Dipakai di /roll/admin/pelotons/global dan /roll/admin/events/classes.
 */
if (empty($scheduleByDay) || !is_array($scheduleByDay)) {
    return;
}
$rawTimelineJson = $row['schedule_timeline_json'] ?? null;
$hasSavedTimeline = !empty($rawTimelineJson);
$schedDefaults = \App\Helpers\RollScheduleHelper::defaultConfig();
$schedSaved = $hasSavedTimeline
    ? \App\Helpers\RollScheduleHelper::extractEventScheduleConfig($rawTimelineJson)
    : $schedDefaults;
$schedDaySettings = $hasSavedTimeline
    ? \App\Helpers\RollScheduleHelper::extractEventDaySettings($rawTimelineJson)
    : \App\Helpers\RollScheduleHelper::sanitizeDaySettings([]);
$calcEventId = (int)($row['id'] ?? ($eventId ?? 0));
$eventDateStart = $row['event_date_start'] ?? '';
?>

<div id="scheduleCalculatorSection" class="mt-8 bg-white rounded-2xl border border-slate-200/80 shadow-xl overflow-hidden print:hidden">
    <div class="p-6 border-b border-slate-200 bg-slate-50 flex flex-wrap justify-between items-center gap-3">
        <div>
            <h3 class="text-lg font-bold text-slate-800 uppercase tracking-widest">⚙️ Pengaturan Durasi & Generate Jadwal</h3>
            <p class="text-[11px] font-bold text-slate-500 mt-1">Menghitung penyisihan, proyeksi babak Perempat Final / Semi Final / Final, jeda pergantian, buffer, dan verifikasi hasil.</p>
        </div>
        <button type="button" onclick="resetScheduleCalcDefaults()"
                class="px-3 py-1.5 rounded-lg bg-white hover:bg-slate-100 text-slate-600 border border-slate-200 text-[10px] font-black uppercase tracking-wider transition cursor-pointer">
            ↺ Reset Patokan Default
        </button>
    </div>

    <div class="p-6">
        <form id="formGenTime" onsubmit="generateScheduleTime(event)" class="space-y-6">
            <!-- Jadwal Mulai & Istirahat per Hari -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <?php foreach ($scheduleByDay as $day => $dayClasses):
                    $dayInt = (int)$day;
                    $dateStr = '';
                    if (!empty($eventDateStart) && $eventDateStart !== '0000-00-00') {
                        try {
                            $dt = new DateTime($eventDateStart);
                            if ($day > 1) {
                                $dt->modify("+" . ($day - 1) . " days");
                            }
                            $dateStr = $dt->format('d M Y');
                        } catch (Exception $e) {}
                    }
                    $savedStart = (string)($schedDaySettings['start_times'][$dayInt] ?? '07:30');
                    $savedBreakStart = array_key_exists($dayInt, $schedDaySettings['break_start_times'])
                        ? (string)$schedDaySettings['break_start_times'][$dayInt]
                        : '11:30';
                    $savedBreakEnd = array_key_exists($dayInt, $schedDaySettings['break_end_times'])
                        ? (string)$schedDaySettings['break_end_times'][$dayInt]
                        : '13:00';
                ?>
                <div class="bg-slate-50 p-4 rounded-xl border border-slate-200 space-y-3">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-widest mb-2 border-b border-slate-200 pb-2">
                        Hari Ke-<?= $dayInt ?> <?= $dateStr ? '(' . htmlspecialchars($dateStr) . ')' : '' ?>
                    </label>
                    <div>
                        <p class="text-[10px] text-slate-500 font-bold mb-1">Waktu Mulai Acara</p>
                        <input type="time" name="start_times[<?= $dayInt ?>]" class="w-full rounded-lg border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm" value="<?= htmlspecialchars($savedStart) ?>" required>
                    </div>
                    <div class="grid grid-cols-2 gap-2 pt-2 border-t border-slate-200 border-dashed">
                        <div>
                            <p class="text-[10px] text-slate-500 font-bold mb-1">Mulai Istirahat</p>
                            <input type="time" name="break_start_times[<?= $dayInt ?>]" class="w-full rounded-lg border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm" value="<?= htmlspecialchars($savedBreakStart) ?>">
                        </div>
                        <div>
                            <p class="text-[10px] text-slate-500 font-bold mb-1">Selesai Istirahat</p>
                            <input type="time" name="break_end_times[<?= $dayInt ?>]" class="w-full rounded-lg border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm" value="<?= htmlspecialchars($savedBreakEnd) ?>">
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Patokan Durasi & Pengaturan Babak Lanjutan -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Patokan Durasi Nomor Lomba -->
                <div class="bg-slate-50 p-4 rounded-xl border border-slate-200">
                    <h4 class="text-xs font-black text-slate-700 uppercase tracking-widest mb-3">⏱️ Patokan Durasi per Heat / Race (Menit)</h4>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 mb-1">200 DTT (mnt/heat)</label>
                            <input type="number" step="0.5" min="0.5" name="dur_200_dtt" value="<?= $schedSaved['dur_200_dtt'] ?>" class="w-full rounded-lg border-slate-300 text-xs font-bold">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 mb-1">300 Standard</label>
                            <input type="number" step="0.5" min="0.5" name="dur_300_std" value="<?= $schedSaved['dur_300_std'] ?>" class="w-full rounded-lg border-slate-300 text-xs font-bold">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 mb-1">500 Standard</label>
                            <input type="number" step="0.5" min="0.5" name="dur_500_std" value="<?= $schedSaved['dur_500_std'] ?>" class="w-full rounded-lg border-slate-300 text-xs font-bold">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 mb-1">500 Speed</label>
                            <input type="number" step="0.5" min="0.5" name="dur_500_spd" value="<?= $schedSaved['dur_500_spd'] ?>" class="w-full rounded-lg border-slate-300 text-xs font-bold">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 mb-1">1000 Standard</label>
                            <input type="number" step="0.5" min="0.5" name="dur_1000_std" value="<?= $schedSaved['dur_1000_std'] ?>" class="w-full rounded-lg border-slate-300 text-xs font-bold">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 mb-1">1000 Speed</label>
                            <input type="number" step="0.5" min="0.5" name="dur_1000_spd" value="<?= $schedSaved['dur_1000_spd'] ?>" class="w-full rounded-lg border-slate-300 text-xs font-bold">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 mb-1">Team Sprint (/race)</label>
                            <input type="number" step="0.5" min="0.5" name="dur_team_sprint" value="<?= $schedSaved['dur_team_sprint'] ?>" class="w-full rounded-lg border-slate-300 text-xs font-bold">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 mb-1">3000 Eliminasi</label>
                            <input type="number" step="0.5" min="0.5" name="dur_eliminasi" value="<?= $schedSaved['dur_eliminasi'] ?>" class="w-full rounded-lg border-slate-300 text-xs font-bold">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 mb-1">3000 / 5000 PTP</label>
                            <input type="number" step="0.5" min="0.5" name="dur_ptp" value="<?= $schedSaved['dur_ptp'] ?>" class="w-full rounded-lg border-slate-300 text-xs font-bold">
                        </div>
                    </div>
                </div>

                <!-- Proyeksi Babak Lanjutan, Pergantian, Buffer & Verifikasi -->
                <div class="bg-indigo-50/60 p-4 rounded-xl border border-indigo-200 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h4 class="text-xs font-black text-indigo-900 uppercase tracking-widest">🏁 Proyeksi Babak Lanjutan & Jeda</h4>
                        <label class="inline-flex items-center gap-2 cursor-pointer bg-white px-2.5 py-1 rounded-lg border border-indigo-200">
                            <input type="checkbox" name="include_next_rounds" value="1" <?= !empty($schedSaved['include_next_rounds']) ? 'checked' : '' ?> class="rounded text-indigo-600 focus:ring-indigo-500">
                            <span class="text-[11px] font-black text-indigo-800">Hitung QF / SF / Final</span>
                        </label>
                    </div>

                    <div class="grid grid-cols-3 gap-2.5 text-xs">
                        <div>
                            <label class="block text-[10px] font-bold text-slate-600 mb-1">Semi Final (+1 F) ≥ Heat</label>
                            <input type="number" min="2" max="20" name="final_min_qual_heats" value="<?= $schedSaved['final_min_qual_heats'] ?>" class="w-full rounded-lg border-slate-300 text-xs font-bold" title="Jika minimal 2 heat, tambah 1 heat Final">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-600 mb-1">SF (+2 SF + 1 F) ≥ Heat</label>
                            <input type="number" min="2" max="30" name="sf_min_qual_heats" value="<?= $schedSaved['sf_min_qual_heats'] ?>" class="w-full rounded-lg border-slate-300 text-xs font-bold" title="Jika minimal 3 heat, tambah 2 SF + 1 Final">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-600 mb-1">QF (+4 QF+2 SF+1 F) ≥</label>
                            <input type="number" min="4" max="50" name="qf_min_qual_heats" value="<?= $schedSaved['qf_min_qual_heats'] ?>" class="w-full rounded-lg border-slate-300 text-xs font-bold" title="Jika >= 7 heat, tambah 4 QF + 2 SF + 1 Final">
                        </div>
                    </div>

                    <!-- Pengaturan Default DTT 200m & Relay -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs pt-2 border-t border-indigo-200/70">
                        <div class="sm:col-span-2">
                            <label class="block text-[10px] font-bold text-indigo-900 mb-1">Mode Default DTT 200m (Bisa Diatur Berbeda Per Kelas/KU):</label>
                            <select name="dtt_mode" class="w-full rounded-lg border-slate-300 text-xs font-bold text-slate-700">
                                <option value="direct_final" <?= ($schedSaved['dtt_mode'] ?? 'direct_final') === 'direct_final' ? 'selected' : '' ?>>🏁 Langsung Final (Single Round / Time Trial)</option>
                                <option value="preliminary_final" <?= ($schedSaved['dtt_mode'] ?? 'direct_final') === 'preliminary_final' ? 'selected' : '' ?>>🔥 Ada Babak Penyisihan → Final (Pair @2 Atlet)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-indigo-900 mb-1">Kuota Final DTT (Atlet)</label>
                            <input type="number" min="2" max="32" name="dtt_final_quota" value="<?= (int)($schedSaved['dtt_final_quota'] ?? 8) ?>" class="w-full rounded-lg border-slate-300 text-xs font-bold" title="Jumlah atlet tercepat dari penyisihan yang lolos ke Final DTT (tetap berjalan pair 2 atlet/heat)">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs pt-2 border-t border-indigo-200/70">
                        <div class="sm:col-span-2">
                            <label class="block text-[10px] font-bold text-indigo-900 mb-1">Mode Default Relay (Bisa Diatur Berbeda Per Kelas/KU):</label>
                            <select name="relay_mode" class="w-full rounded-lg border-slate-300 text-xs font-bold text-slate-700">
                                <option value="direct_final" <?= ($schedSaved['relay_mode'] ?? 'direct_final') === 'direct_final' ? 'selected' : '' ?>>🏁 Langsung Final (Timed Final)</option>
                                <option value="preliminary_final" <?= ($schedSaved['relay_mode'] ?? 'direct_final') === 'preliminary_final' ? 'selected' : '' ?>>🔥 Ada Babak Penyisihan → Final</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-indigo-900 mb-1">Kuota Final Relay (Tim)</label>
                            <input type="number" min="2" max="16" name="relay_final_quota" value="<?= (int)($schedSaved['relay_final_quota'] ?? 4) ?>" class="w-full rounded-lg border-slate-300 text-xs font-bold" title="Jumlah tim tercepat dari penyisihan yang lolos ke Final Relay">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-xs pt-2 border-t border-indigo-200/70">
                        <div>
                            <label class="block text-[10px] font-bold text-slate-600 mb-1">Ganti Putra (mnt)</label>
                            <input type="number" min="0" max="30" name="buf_gender" value="<?= $schedSaved['buf_gender'] ?>" class="w-full rounded-lg border-slate-300 text-xs font-bold">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-600 mb-1">Ganti KU (mnt)</label>
                            <input type="number" min="0" max="30" name="buf_ku" value="<?= $schedSaved['buf_ku'] ?>" class="w-full rounded-lg border-slate-300 text-xs font-bold">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-600 mb-1">Buffer Nomor (mnt)</label>
                            <input type="number" min="0" max="60" name="buf_event" value="<?= $schedSaved['buf_event'] ?>" class="w-full rounded-lg border-slate-300 text-xs font-bold">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-600 mb-1">Verifikasi (mnt)</label>
                            <input type="number" min="0" max="30" name="verify_minutes" value="<?= $schedSaved['verify_minutes'] ?>" class="w-full rounded-lg border-slate-300 text-xs font-bold">
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-slate-600 mb-1">Aturan Waktu Verifikasi Hasil:</label>
                        <select name="verify_mode" class="w-full rounded-lg border-slate-300 text-xs font-bold text-slate-700">
                            <option value="once_per_knockout" <?= ($schedSaved['verify_mode'] ?? '') === 'once_per_knockout' ? 'selected' : '' ?>>1× Verifikasi (5 mnt) per Nomor yang Berlanjut — Disarankan</option>
                            <option value="per_round_transition" <?= ($schedSaved['verify_mode'] ?? '') === 'per_round_transition' ? 'selected' : '' ?>>5 mnt × Setiap Transisi Babak (QF / SF / Final)</option>
                            <option value="per_class" <?= ($schedSaved['verify_mode'] ?? '') === 'per_class' ? 'selected' : '' ?>>Minimal 1× per Setiap Nomor Lomba</option>
                            <option value="none" <?= ($schedSaved['verify_mode'] ?? '') === 'none' ? 'selected' : '' ?>>Nonaktifkan Tambahan Verifikasi Hasil</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 pt-4 border-t border-slate-100">
                <div class="flex items-center gap-3">
                    <label class="text-sm font-bold text-slate-700">Total Durasi Pemula (Jam):</label>
                    <input type="number" step="0.1" min="0" name="pemula_duration" placeholder="Otomatis" class="rounded-lg border-slate-300 w-28 text-sm focus:border-indigo-500 focus:ring-indigo-500" value="<?= ($schedDaySettings['pemula_duration'] ?? 0) > 0 ? htmlspecialchars((string)$schedDaySettings['pemula_duration']) : '' ?>">
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" id="btnPreviewSchedule" onclick="previewScheduleTime()"
                            class="bg-slate-800 hover:bg-slate-900 text-white font-bold py-3 px-5 rounded-xl shadow transition-all uppercase tracking-widest text-xs flex items-center gap-2 cursor-pointer">
                        🔍 Preview Rincian Hitungan
                    </button>
                    <button type="submit" id="btnSubmitScheduleTime"
                            class="bg-indigo-600 hover:bg-indigo-500 text-white font-bold py-3 px-7 rounded-xl shadow-lg transition-all uppercase tracking-widest text-xs flex items-center gap-2 cursor-pointer">
                        ⚡ Generate &amp; Simpan Waktu
                    </button>
                </div>
            </div>
        </form>

        <!-- Area Preview Rincian Hitungan -->
        <div id="schedulePreviewContainer" class="hidden mt-6 pt-6 border-t border-slate-200 space-y-4"></div>
    </div>
</div>

<script>
(function() {
    const STORAGE_PREFIX = 'roll_gen_time_ev<?= $calcEventId ?>_';
    const DEFAULT_CFG = <?= json_encode($schedDefaults) ?>;
    const HAS_SAVED_TIMELINE = <?= $hasSavedTimeline ? 'true' : 'false' ?>;
    const CFG_VERSION = '2';

    function getScheduleForm() {
        return document.getElementById('formGenTime');
    }

    function restoreScheduleCalcInputs() {
        const form = getScheduleForm();
        if (!form) return;
        // Bersihkan cache patokan lama saat upgrade ke default realistis (tanpa menghapus jam mulai & istirahat)
        if (localStorage.getItem(STORAGE_PREFIX + 'cfg_ver') !== CFG_VERSION) {
            Object.keys(DEFAULT_CFG).forEach(k => localStorage.removeItem(STORAGE_PREFIX + k));
            localStorage.setItem(STORAGE_PREFIX + 'cfg_ver', CFG_VERSION);
        }
        form.querySelectorAll('input, select').forEach(el => {
            if (!el.name) return;
            // Saat DB sudah menyimpan jadwal tersinkron, nilai server selalu jadi sumber utama
            if (HAS_SAVED_TIMELINE) {
                const dbVal = (el.type === 'checkbox') ? (el.checked ? '1' : '0') : el.value;
                localStorage.setItem(STORAGE_PREFIX + el.name, dbVal);
            } else {
                const saved = localStorage.getItem(STORAGE_PREFIX + el.name);
                if (saved !== null) {
                    if (el.type === 'checkbox') {
                        el.checked = (saved === '1' || saved === 'true');
                    } else {
                        el.value = saved;
                    }
                }
            }
            el.addEventListener('change', function() {
                const val = (this.type === 'checkbox') ? (this.checked ? '1' : '0') : this.value;
                localStorage.setItem(STORAGE_PREFIX + this.name, val);
            });
        });
    }

    window.buildScheduleCalcFormData = function(previewFlag) {
        const form = getScheduleForm();
        const fd = new FormData();
        if (form) {
            form.querySelectorAll('input, select').forEach(el => {
                if (!el.name) return;
                if (el.type === 'checkbox') {
                    fd.append(el.name, el.checked ? '1' : '0');
                } else {
                    fd.append(el.name, el.value);
                }
            });
        } else {
            const getVal = (name, fallback) => {
                const v = localStorage.getItem(STORAGE_PREFIX + name);
                return v !== null ? v : fallback;
            };
            for (let i = 1; i <= 5; i++) {
                fd.append(`start_times[${i}]`, getVal(`start_times[${i}]`, '07:30'));
                fd.append(`break_start_times[${i}]`, getVal(`break_start_times[${i}]`, '11:30'));
                fd.append(`break_end_times[${i}]`, getVal(`break_end_times[${i}]`, '13:00'));
            }
            Object.keys(DEFAULT_CFG).forEach(k => {
                fd.append(k, getVal(k, String(DEFAULT_CFG[k])));
            });
            const pd = getVal('pemula_duration', '');
            if (pd) fd.append('pemula_duration', pd);
        }
        if (previewFlag) fd.append('preview', '1');
        return fd;
    };

    window.resetScheduleCalcDefaults = function() {
        const form = getScheduleForm();
        if (!form) return;
        Object.keys(DEFAULT_CFG).forEach(k => {
            const el = form.querySelector(`[name="${k}"]`);
            if (!el) return;
            if (el.type === 'checkbox') {
                el.checked = !!DEFAULT_CFG[k];
                localStorage.setItem(STORAGE_PREFIX + k, el.checked ? '1' : '0');
            } else {
                el.value = String(DEFAULT_CFG[k]);
                localStorage.setItem(STORAGE_PREFIX + k, String(DEFAULT_CFG[k]));
            }
        });
        window.previewScheduleTime();
    };

    function escapeHtml(str) {
        return String(str || '').replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
    }

    function renderSchedulePreview(byDay) {
        const box = document.getElementById('schedulePreviewContainer');
        if (!box) return;
        if (!Array.isArray(byDay) || byDay.length === 0) {
            box.innerHTML = '<div class="text-xs text-slate-400 italic">Tidak ada nomor lomba bertanggal hari yang ditemukan.</div>';
            box.classList.remove('hidden');
            return;
        }

        let html = '<h4 class="text-xs font-black uppercase tracking-widest text-slate-700">📋 Preview Estimasi Jadwal (Urutan Fase Babak: Kualifikasi → QF → SF → Final)</h4>';
        const badgeCls = (badge) => {
            if (badge === 'KUALIFIKASI') return 'bg-blue-100 text-blue-700';
            if (badge === 'PEREMPAT FINAL') return 'bg-amber-100 text-amber-700';
            if (badge === 'SEMI FINAL') return 'bg-orange-100 text-orange-700';
            return 'bg-emerald-100 text-emerald-700';
        };
        byDay.forEach(dayObj => {
            html += `
                <div class="border border-slate-200 rounded-xl overflow-hidden">
                    <div class="bg-slate-800 text-white px-4 py-2.5 flex flex-wrap justify-between items-center gap-2 text-xs">
                        <span class="font-black uppercase tracking-wider">Hari Ke-${dayObj.day} (${escapeHtml(dayObj.start_time)} – ${escapeHtml(dayObj.end_time)})</span>
                        <span class="font-bold text-emerald-300">
                            Kual: ${dayObj.total_qual_heats} | QF: ${dayObj.total_qf_heats} | SF: ${dayObj.total_sf_heats} | Final: ${dayObj.total_final_heats}
                            • Total Race: ${dayObj.total_heats} • Verifikasi: ${dayObj.total_verify_minutes} mnt • Buffer: ${dayObj.total_buffer_minutes} mnt
                        </span>
                    </div>
                    <div class="overflow-x-auto max-h-80 overflow-y-auto">
                        <table class="w-full text-left text-[11px]">
                            <thead class="bg-slate-100 text-slate-500 uppercase font-black sticky top-0">
                                <tr>
                                    <th class="p-2">No</th>
                                    <th class="p-2">Jam</th>
                                    <th class="p-2 text-center">Babak</th>
                                    <th class="p-2 text-center">Heat</th>
                                    <th class="p-2">Nomor Lomba</th>
                                    <th class="p-2 text-center">Verif + Jeda</th>
                                    <th class="p-2 text-center">Durasi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">`;
            (dayObj.items || []).forEach(it => {
                const badge = it.round_badge || 'FINAL';
                const heatCnt = it.heats || it.total_heats || 0;
                html += `
                                <tr class="hover:bg-slate-50">
                                    <td class="p-2 font-black text-slate-700">${escapeHtml(it.race_number)}</td>
                                    <td class="p-2 font-black text-indigo-600 whitespace-nowrap">${escapeHtml(it.race_time)}</td>
                                    <td class="p-2 text-center"><span class="px-2 py-0.5 rounded text-[9px] font-black uppercase ${badgeCls(badge)}">${escapeHtml(badge)}</span></td>
                                    <td class="p-2 text-center font-black">${heatCnt}</td>
                                    <td class="p-2 font-bold text-slate-700">${escapeHtml(it.label)} <span class="text-[10px] text-slate-400">(${escapeHtml(it.roller_name)})</span></td>
                                    <td class="p-2 text-center text-slate-500">${it.verify_minutes}m / ${it.buffer_minutes}m</td>
                                    <td class="p-2 text-center font-bold">${it.total_minutes} mnt</td>
                                </tr>`;
            });
            html += `
                            </tbody>
                        </table>
                    </div>
                </div>`;
        });
        box.innerHTML = html;
        box.classList.remove('hidden');
    }

    window.previewScheduleTime = async function() {
        const btn = document.getElementById('btnPreviewSchedule');
        if (btn) { btn.disabled = true; btn.textContent = 'Menghitung...'; }
        try {
            const res = await fetch(`<?= getenv('APP_URL') ?>/roll/admin/events/generate_schedule_time`, {
                method: 'POST',
                body: window.buildScheduleCalcFormData(true)
            });
            const data = await res.json();
            if (data.success) {
                renderSchedulePreview(data.by_day || []);
            } else {
                alert('Gagal preview: ' + (data.message || 'Unknown error'));
            }
        } catch (err) {
            alert('Terjadi kesalahan jaringan saat preview.');
        } finally {
            if (btn) { btn.disabled = false; btn.textContent = '🔍 Preview Rincian Hitungan'; }
        }
    };

    window.generateScheduleTime = async function(e) {
        if (e) e.preventDefault();
        const btn = document.getElementById('btnSubmitScheduleTime');
        if (btn) { btn.innerHTML = 'Memproses...'; btn.disabled = true; }
        try {
            const res = await fetch(`<?= getenv('APP_URL') ?>/roll/admin/events/generate_schedule_time`, {
                method: 'POST',
                body: window.buildScheduleCalcFormData(false)
            });
            const data = await res.json();
            if (data.success) {
                alert('Sukses: ' + data.message);
                window.location.reload();
            } else {
                alert('Gagal: ' + (data.message || 'Gagal mengenerate waktu'));
            }
        } catch (err) {
            alert('Terjadi kesalahan jaringan.');
        } finally {
            if (btn) { btn.innerHTML = '⚡ Generate &amp; Simpan Waktu'; btn.disabled = false; }
        }
    };

    document.addEventListener('DOMContentLoaded', restoreScheduleCalcInputs);
})();
</script>
