<?php
/**
 * @var \App\View\AppView $this
 * @var \Cake\Datasource\EntityInterface $settings
 */
$this->assign('title', 'Speaker Panggilan');
$ivSec = max(0, (int)$settings->repeat_interval_seconds);
$csrf = (string)$this->request->getAttribute('csrfToken');
$u = function (string $action) {
    return $this->Url->build(['controller' => 'VoiceCalls', 'action' => $action]);
};
?>
<?= $this->Krs->breadcrumb('Pengaturan', 'Speaker Panggilan') ?>

<style>
    .vc-now { min-height:84px; border:2px dashed #cbd5e1; border-radius:8px; padding:12px 16px; background:#f8fafc; }
    .vc-now.active { border-style:solid; border-color:#16a34a; background:#f0fdf4; }
    .vc-now-code { font-size:34px; font-weight:800; color:#123e59; line-height:1.1; }
    .vc-now-text { color:#475569; margin-top:4px; }
    .vc-table td, .vc-table th { vertical-align:middle !important; font-size:12px; }
    .vc-hint { color:#6b7280; font-size:12px; margin-top:6px; }
    #vc-recent-wrap { overflow-y:auto; }
    #vc-recent-wrap thead th { position:sticky; top:0; background:#fff; z-index:1; }
</style>

<div class="row">
    <div class="col-md-7">
        <div class="panel panel-inverse">
            <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-volume-up"></i> Speaker Panggilan</h4></div>
            <div class="panel-body">
                <div style="margin-bottom:12px;">
                    <button type="button" id="vc-test" class="btn btn-default"><i class="fa fa-play"></i> Tes Suara</button>
                    <span id="vc-status" class="label label-warning" style="margin-left:8px;">Memeriksa izin suara...</span>
                </div>
                <div id="vc-now" class="vc-now"><span class="text-muted">Tidak ada panggilan yang sedang diputar.</span></div>
                <div class="vc-hint">
                    Suara otomatis aktif begitu halaman ini dibuka di PC admisi yang tersambung ke speaker. Biarkan tab tetap terbuka
                    (jangan di-minimize). Bila status berwarna kuning, browser meminta izin suara: klik satu kali di mana saja pada halaman ini.
                    Selama suara belum aktif, panggilan menunggu di antrean dan tidak hilang.
                </div>
            </div>
        </div>

        <div class="panel panel-inverse">
            <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-list-ol"></i> Antrean Suara</h4></div>
            <div class="panel-body" style="padding:0;">
                <table class="table table-bordered vc-table" style="margin:0;">
                    <thead><tr><th>Ditekan</th><th>Sumber</th><th>Nomor</th><th>Tujuan</th><th>Status</th><th style="width:70px;"></th></tr></thead>
                    <tbody id="vc-active"><tr><td colspan="6" class="text-center text-muted" style="padding:18px;">Memuat...</td></tr></tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-5">
        <div class="panel panel-inverse">
            <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-cog"></i> Pengaturan Waktu</h4></div>
            <div class="panel-body">
                <?= $this->Form->create(null, ['url' => ['action' => 'saveSettings']]) ?>
                <div class="form-group">
                    <label>Jeda antar suara (detik)</label>
                    <input type="number" name="gap_seconds" min="1" max="30" class="form-control input-sm" value="<?= h($settings->gap_seconds) ?>">
                </div>
                <div class="form-group">
                    <label>Panggilan diulang berapa kali</label>
                    <input type="number" name="repeat_count" min="0" max="20" class="form-control input-sm" value="<?= h($settings->repeat_count) ?>">
                    <div class="vc-hint">Di luar panggilan pertama. Isi 0 untuk mematikan panggil ulang.</div>
                </div>
                <div class="form-group">
                    <label>Diulang setiap</label><br>
                    <input type="number" name="interval_minutes" min="0" max="59" class="form-control input-sm" style="width:90px;display:inline-block;" value="<?= (int)floor($ivSec / 60) ?>"> menit
                    <input type="number" name="interval_seconds" min="0" max="59" class="form-control input-sm" style="width:90px;display:inline-block;margin-left:10px;" value="<?= $ivSec % 60 ?>"> detik
                    <div class="vc-hint">Minimal 10 detik.</div>
                </div>
                <div class="checkbox">
                    <label><input type="checkbox" name="repeat_admisi" value="1"<?= !empty($settings->repeat_admisi) ? ' checked' : '' ?>> Panggil ulang juga untuk admisi</label>
                    <div class="vc-hint">Poli berhenti diulang begitu pasien ditekan "Sudah Datang". Admisi diulang sesuai jumlah di atas atau dihentikan manual.</div>
                </div>
                <div class="form-group">
                    <label>Kecepatan suara (0.5 – 1.5)</label>
                    <input type="number" name="speech_rate" min="0.5" max="1.5" step="0.05" class="form-control input-sm" value="<?= h($settings->speech_rate) ?>">
                </div>
                <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-save"></i> Simpan Pengaturan</button>
                <?= $this->Form->end() ?>
            </div>
        </div>

        <div class="panel panel-inverse">
            <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-history"></i> Riwayat Terakhir</h4></div>
            <div class="panel-body" style="padding:0;">
                <div id="vc-recent-wrap">
                <table class="table table-bordered vc-table" style="margin:0;">
                    <thead><tr><th>Ditekan</th><th>Sumber</th><th>Nomor</th><th>Bunyi</th><th>Berhenti karena</th></tr></thead>
                    <tbody id="vc-recent"><tr><td colspan="5" class="text-center text-muted" style="padding:14px;">-</td></tr></tbody>
                </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var URL_STATE = '<?= $u('state') ?>';
    var URL_CLAIM = '<?= $u('claim') ?>';
    var URL_DONE  = '<?= $u('done') ?>';
    var URL_STOP  = '<?= $u('stop') ?>';
    var CSRF = '<?= h($csrf) ?>';
    var TOKEN = 'hub-' + Math.random().toString(36).slice(2, 10);

    var enabled = false, busy = false, voice = null, audioCtx = null;

    var REASONS = {
        finished: 'Selesai (ulangan habis)',
        patient_arrived: 'Pasien sudah datang',
        visit_done: 'Pemeriksaan selesai',
        visit_cancelled: 'Kunjungan dibatalkan',
        visit_changed: 'Status kunjungan berubah',
        repeat_expired: 'Batas ulang habis',
        manual: 'Dihentikan manual',
        replaced: 'Diganti panggilan baru',
        expired: 'Kedaluwarsa (speaker tidak aktif)',
        registration_done: 'Registrasi sudah dilengkapi',
        day_reset: 'Reset harian'
    };

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c];
        });
    }
    function fmtSec(n) {
        n = Math.max(0, parseInt(n, 10) || 0);
        var m = Math.floor(n / 60), s = n % 60;
        return m > 0 ? m + ' mnt ' + s + ' dtk' : s + ' dtk';
    }
    function srcLabel(s) {
        return s === 'admisi' ? '<span class="label label-info">Admisi</span>' : '<span class="label label-primary">Poli</span>';
    }
    function targetText(i) {
        return esc(i.source === 'admisi' ? (i.destination || '-') : (i.polyclinic_name || '-'));
    }

    function post(url, data) {
        return fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {'X-CSRF-Token': CSRF, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'},
            body: new URLSearchParams(data || {})
        }).then(function (r) { return r.json(); });
    }

    // ── Suara ────────────────────────────────────────────────────────────
    function loadVoice() {
        if (!('speechSynthesis' in window)) return;
        var v = window.speechSynthesis.getVoices();
        voice = v.find(function (x) { return x.lang === 'id-ID'; })
             || v.find(function (x) { return x.lang && x.lang.toLowerCase().indexOf('id') === 0; })
             || null;
    }
    if ('speechSynthesis' in window) {
        loadVoice();
        window.speechSynthesis.onvoiceschanged = loadVoice;
    }

    function chime() {
        try {
            if (!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)();
            if (audioCtx.state === 'suspended') audioCtx.resume();
            [880, 1108.73].forEach(function (freq, i) {
                var osc = audioCtx.createOscillator(), gain = audioCtx.createGain();
                var t = audioCtx.currentTime + i * 0.22;
                osc.type = 'sine';
                osc.frequency.value = freq;
                gain.gain.setValueAtTime(0.0001, t);
                gain.gain.exponentialRampToValueAtTime(0.3, t + 0.02);
                gain.gain.exponentialRampToValueAtTime(0.0001, t + 0.2);
                osc.connect(gain).connect(audioCtx.destination);
                osc.start(t);
                osc.stop(t + 0.22);
            });
        } catch (e) {}
    }

    function speak(text, rate, done) {
        var finished = false;
        function finish(ok) { if (finished) return; finished = true; done(ok !== false); }
        if (!('speechSynthesis' in window)) { finish(true); return; }
        try {
            window.speechSynthesis.cancel();
            var u = new SpeechSynthesisUtterance(text);
            u.lang = 'id-ID';
            if (voice) u.voice = voice;
            u.rate = rate || 0.9;
            u.pitch = 1;
            u.volume = 1;
            u.onend = function () { finish(true); };
            u.onerror = function (e) { finish(!(e && e.error === 'not-allowed')); };
            window.speechSynthesis.speak(u);
            setTimeout(function () { finish(true); }, 20000); // pengaman bila onend tidak dipanggil
        } catch (e) { finish(true); }
    }

    // ── Tombol ───────────────────────────────────────────────────────────
    function keepAwake() {
        if ('wakeLock' in navigator) {
            navigator.wakeLock.request('screen').catch(function () {});
        }
    }
    document.addEventListener('visibilitychange', function () {
        if (enabled && document.visibilityState === 'visible') keepAwake();
    });

    function setStatus(on) {
        var st = document.getElementById('vc-status');
        st.className = on ? 'label label-success' : 'label label-warning';
        st.textContent = on ? 'Suara aktif' : 'Menunggu izin suara: klik satu kali di halaman ini';
    }
    function activate() {
        enabled = true;
        loadVoice();
        keepAwake();
        setStatus(true);
        tick();
    }
    // Cek diam-diam (volume 0) apakah browser mengizinkan suara tanpa klik.
    function probeSpeech(cb) {
        if (!('speechSynthesis' in window)) { cb(true); return; }
        var settled = false;
        function finish(ok) { if (settled) return; settled = true; cb(ok); }
        try {
            var u = new SpeechSynthesisUtterance('.');
            u.volume = 0;
            u.lang = 'id-ID';
            u.onstart = function () { finish(true); };
            u.onend = function () { finish(true); };
            u.onerror = function (e) { finish(!(e && e.error === 'not-allowed')); };
            window.speechSynthesis.speak(u);
            setTimeout(function () { finish(false); }, 2000);
        } catch (e) { finish(false); }
    }
    // Browser menolak suara otomatis: aktifkan pada klik/tombol pertama di halaman.
    function waitForGesture() {
        setStatus(false);
        var events = ['click', 'keydown', 'touchstart'];
        function onGesture() {
            events.forEach(function (ev) { document.removeEventListener(ev, onGesture, true); });
            chime();
            activate();
        }
        events.forEach(function (ev) { document.addEventListener(ev, onGesture, true); });
    }
    document.getElementById('vc-test').addEventListener('click', function () {
        loadVoice();
        chime();
        setTimeout(function () { speak('Tes suara panggilan. Nomor antrean A 1, silakan menuju admisi satu.', 0.9, function () {}); }, 700);
    });

    // ── Pemutar: satu per satu, jeda sesuai pengaturan ───────────────────
    function showNow(item) {
        var box = document.getElementById('vc-now');
        box.className = 'vc-now active';
        box.innerHTML = '<div class="vc-now-code">' + esc(item.queue_code) + ' ' + srcLabel(item.source) + '</div>'
            + '<div class="vc-now-text">' + esc(item.message) + '</div>';
    }
    function hideNow() {
        var box = document.getElementById('vc-now');
        box.className = 'vc-now';
        box.innerHTML = '<span class="text-muted">Tidak ada panggilan yang sedang diputar.</span>';
    }

    function tick() {
        if (!enabled || busy) return;
        busy = true;
        post(URL_CLAIM, {token: TOKEN}).then(function (res) {
            if (!res || !res.item) { busy = false; return; }
            var item = res.item, s = res.settings || {};
            var gap = (parseInt(s.gap_seconds, 10) || 3) * 1000;
            showNow(item);
            chime();
            setTimeout(function () {
                speak(item.message, parseFloat(s.speech_rate) || 0.9, function (ok) {
                    if (!ok) { // browser menolak suara: jangan ditandai selesai
                        enabled = false; hideNow(); busy = false; waitForGesture();
                        return;
                    }
                    post(URL_DONE + '/' + item.id, {token: TOKEN}).catch(function () {}).then(function () {
                        hideNow();
                        refresh();
                        setTimeout(function () { busy = false; tick(); }, gap);
                    });
                });
            }, 700);
        }).catch(function () {
            setTimeout(function () { busy = false; }, 3000);
        });
    }
    setInterval(tick, 1500);

    // ── Tabel antrean & riwayat ──────────────────────────────────────────
    function statusLabel(i) {
        if (i.playing) return '<span class="label label-success">Sedang diputar</span>';
        if (i.play_count === 0) {
            return i.due_in <= 0 ? '<span class="label label-warning">Antre suara</span>'
                                 : '<span class="label label-default">Dijadwalkan ' + fmtSec(i.due_in) + '</span>';
        }
        return '<span class="label label-default">Ulang ke-' + i.play_count + ' dari ' + i.repeat_total + ' dalam ' + fmtSec(i.due_in) + '</span>';
    }

    function render(data) {
        var a = data.active || [], r = data.recent || [];
        document.getElementById('vc-active').innerHTML = a.length ? a.map(function (i) {
            return '<tr><td>' + esc(i.created) + '</td><td>' + srcLabel(i.source) + '</td><td><strong>' + esc(i.queue_code) + '</strong></td>'
                 + '<td>' + targetText(i) + '</td><td>' + statusLabel(i) + '</td>'
                 + '<td class="text-center"><button type="button" class="btn btn-xs btn-danger" data-stop="' + i.id + '">Stop</button></td></tr>';
        }).join('') : '<tr><td colspan="6" class="text-center text-muted" style="padding:18px;">Belum ada panggilan.</td></tr>';

        document.getElementById('vc-recent').innerHTML = r.length ? r.map(function (i) {
            return '<tr><td>' + esc(i.created) + '</td><td>' + srcLabel(i.source) + '</td><td>' + esc(i.queue_code) + '</td>'
                 + '<td class="text-center">' + i.play_count + 'x</td><td>' + esc(REASONS[i.stop_reason] || i.stop_reason || '-') + '</td></tr>';
        }).join('') : '<tr><td colspan="5" class="text-center text-muted" style="padding:14px;">-</td></tr>';
        fitRecent();
    }

    function fitRecent() {
        var wrap = document.getElementById('vc-recent-wrap');
        var row = document.querySelector('#vc-recent tr');
        var head = wrap.querySelector('thead');
        if (!row || !head) return;
        wrap.style.maxHeight = (head.offsetHeight + row.offsetHeight * 5 + 2) + 'px';
    }

    function refresh() {
        fetch(URL_STATE, {credentials: 'same-origin', headers: {'Accept': 'application/json'}})
            .then(function (r) { return r.json(); }).then(render).catch(function () {});
    }
    document.getElementById('vc-active').addEventListener('click', function (e) {
        var b = e.target.closest('[data-stop]');
        if (!b) return;
        b.disabled = true;
        post(URL_STOP + '/' + b.getAttribute('data-stop')).then(refresh).catch(refresh);
    });
    setInterval(refresh, 2500);
    refresh();
    probeSpeech(function (ok) { if (ok) { activate(); } else { waitForGesture(); } });
})();
</script>