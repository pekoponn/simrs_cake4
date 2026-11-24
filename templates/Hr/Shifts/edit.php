<?php $dataChild = $this->Html->link('Jadwal Shift', ['action' => 'index'], ['full_base' => true]); ?>
<?= $this->Krs->breadcrumb('HRGA', $dataChild, 'Ubah') ?>

<div class="panel panel-inverse">
    <div class="panel-body">
        <?php echo $this->Form->control('is_create', ['type' => 'hidden', 'value' => $getUser->id, 'id' => 'user']); ?>
        <div class="row mb-3">
            <label class="col-form-label col-md-1">Devisi</label>
            <div class="col-md-2">
                <?php
                $dataDevision = $this->Krs->devision();
                echo $this->Form->control('devision', ['label' => false, 'empty' => false, 'options' => $dataDevision, 'data-placeholder' => 'Silakan pilih..', 'class' => 'form-control select2Form', 'value' => $shift->devision, 'error' => false, 'disabled' => true]);
                ?>
            </div>
            <label class="col-form-label col-md-1">Tanggal :</label>
            <div class="col-md-4">
                <?php
                echo $this->Krs->inputDateRange('start_date', array("class" => "form-control date-picker filterDate", 'readonly' => true, 'placeholder' => 'Tanggal...', 'value' => $shift->start_date ? $shift->start_date->format('d-m-Y') : ''), 'end_date', array("class" => "form-control date-picker filterDate", 'readonly' => true, 'placeholder' => 'Tanggal...', 'value' => $shift->end_date ? $shift->end_date->format('d-m-Y') : ''), 's/d', 'resetDate');
                ?>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-sm" id="tblShift">
                <thead></thead>
                <tbody></tbody>
            </table>
        </div>

        <button onclick="save()" class="btn btn-primary">Simpan</button>
    </div>
</div>

<style>
    #tblShift thead th { background: #f0f0f0; text-align: center; white-space: nowrap; padding: 4px 2px; font-size: 12px; }
    #tblShift td { padding: 3px 2px; }

    /* ====== UKURAN KOLOM NAMA USER (kolom kiri) ====== */
    #tblShift th:first-child, #tblShift td:first-child { position: sticky; left: 0; background: #fff; z-index: 1; min-width: 140px; text-align: left; padding-left: 6px; }
    #tblShift thead th:first-child { background: #f0f0f0; }

    /* ====== LEBAR KOLOM SHIFT (kecilkan / besarkan di sini) ====== */
    #tblShift th:not(:first-child), #tblShift td:not(:first-child) { width: 120px; min-width: 70px; max-width: 70px; }

    /* ====== LEBAR & TINGGI DROPDOWN SELECT2 DI DALAM SEL ====== */
    #tblShift .select2-container { width: 100% !important; }
    #tblShift .select2-container .select2-selection--single { height: 28px; }
    #tblShift .select2-container .select2-selection__rendered { line-height: 26px; padding-left: 4px; padding-right: 14px; font-size: 12px; }
    #tblShift .select2-container .select2-selection__arrow { height: 26px; width: 14px; }

    #tblShift .weekend { background: #fff3f3 !important; }
    #tblShift input.desc { height: 24px; font-size: 11px; padding: 2px 4px; margin-top: 3px; }
</style>

<script>
    // user yang boleh dijadwalkan (diri sendiri + user_team + user yang sudah ada di jadwal ini)
    var users = <?= json_encode($users, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    // semua set shift dari Krs Helper (format: kode => label)
    var shiftSets = {
        shift:  <?= json_encode($this->Krs->shift(),  JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
        shift1: <?= json_encode($this->Krs->shift1(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
        shift2: <?= json_encode($this->Krs->shift2(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
    };

    // mapping devisi => set shift (HARUS sama dengan add dan importSave)
    var shiftByDevision = {
        'CLEANING SERVICE': 'shift1',
        'SECURITY': 'shift1',
        'PARKIR': 'shift1',
        'LAUNDRY': 'shift1',
        'DRIVER': 'shift1',
        'GIZI': 'shift2'
    };

    // ambil opsi shift sesuai devisi yang sedang dipilih
    function getShiftOptions() {
        var dev = String($('#devision').val() || '').toUpperCase().trim();
        return shiftSets[shiftByDevision[dev] || 'shift'];
    }

    var dayNames = ['MG', 'SN', 'SL', 'RB', 'KM', "JM", 'SB'];
    var dateFormats = ['DD-MM-YYYY', 'YYYY-MM-DD'];
    // shift yang sudah tersimpan: key = userId_tanggal => "P^07.00^14.00" (dirakit di controller)
    var values = <?= json_encode((object)$existing, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    var descs  = <?= json_encode((object)$existingDesc, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    function escAttr(s) {
        return String(s || '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }

    $(document).ready(() => {
        // bangun ulang tabel setiap tanggal berubah
        $('input[name="start_date"], input[name="end_date"]').on('change changeDate', function() {
            setTimeout(buildTable, 50);
        });

        // ganti devisi => set shift bisa beda, jadi pilihan lama dikosongkan lalu tabel dibangun ulang
        // $('#devision').on('change', function() {
        //     values = {};
        //     buildTable();
        // });

        $('#tblShift').on('change', 'select.shift', function() {
            values[$(this).data('key')] = $(this).val();
        });
        $('#tblShift').on('input', 'input.desc', function() {
            descs[$(this).data('key')] = $(this).val();
        });

        // tampilkan tabel langsung dengan data yang sudah tersimpan
        setTimeout(buildTable, 100);

        $('.resetDate').click(function() {
            let target = $(this).data('target');
            $('input[name="' + target + '"]').datepicker('update', '');
            setTimeout(buildTable, 50);
        });
    });

    function getRange() {
        var from = $('input[name="start_date"]').val();
        var end = $('input[name="end_date"]').val();
        if (!from || !end) return null;
        return {
            start: moment(from, dateFormats, true),
            finish: moment(end, dateFormats, true)
        };
    }

    function buildTable() {
        var range = getRange();
        if (!range) {
            $('#tblShift thead').html('');
            $('#tblShift tbody').html('');
            return;
        }

        var start = range.start;
        var finish = range.finish;
        if (!start.isValid() || !finish.isValid()) return;

        if (finish.isBefore(start)) {
            alert('Tanggal akhir tidak boleh lebih kecil dari tanggal awal');
            return;
        }
        if (finish.diff(start, 'days') > 30) {
            alert('Rentang tanggal maksimal 31 hari');
            return;
        }

        var dates = [];
        for (var d = start.clone(); !d.isAfter(finish); d.add(1, 'days')) {
            dates.push(d.clone());
        }

        var head = '<tr><th>Nama User</th>';
        dates.forEach(function(d) {
            var wk = (d.day() === 0) ? ' class="weekend"' : '';
            head += '<th' + wk + '>' + dayNames[d.day()] + '<br><small>' + d.format('DD-MM') + '</small></th>';
        });
        head += '</tr>';
        $('#tblShift thead').html(head);

        // opsi shift mengikuti devisi yang dipilih
        var shiftOptions = getShiftOptions();

        var body = '';
        users.forEach(function(u) {
            body += '<tr><td>' + $('<div>').text(u.name).html() + '</td>';
            dates.forEach(function(d) {
                var key = u.id + '_' + d.format('YYYY-MM-DD');
                var wk = (d.day() === 0) ? ' class="weekend"' : '';
                body += '<td' + wk + '><select class="form-control shift select2Form" data-key="' + key + '">';
                body += '<option value="">-</option>';
                for (var code in shiftOptions) {
                    var sel = (values[key] === code) ? ' selected' : '';
                    body += '<option value="' + code + '"' + sel + '>' + $('<div>').text(shiftOptions[code]).html() + '</option>';
                }
                body += '</select>';
                body += '<input type="text" class="form-control desc" data-key="' + key + '" maxlength="255" placeholder="Ket..." value="' + escAttr(descs[key]) + '">';
                body += '</td>';
            });
            body += '</tr>';
        });
        $('#tblShift tbody').html(body);

        // select2 dipasang SETELAH isi tabel dibuat, hanya untuk select shift
        // (select devisi di atas tidak ikut di-init ulang)
        $('#tblShift select.shift').select2({
            width: '100%',            // ikut lebar sel (diatur di CSS "LEBAR KOLOM SHIFT")
            dropdownAutoWidth: true,  // daftar pilihan boleh lebih lebar dari sel
            minimumResultsForSearch: Infinity // sembunyikan kotak search, shift cuma sedikit
        });
    }

    function save() {
        var range = getRange();
        if (!$('#devision').val() || !range) {
            alert('Devisi dan tanggal wajib diisi');
            return;
        }
        if (!range.start.isValid() || !range.finish.isValid()) {
            alert('Format tanggal tidak valid');
            return;
        }

        // 1 baris = 1 user + 1 tanggal (hanya yang diisi)
        var lines = [];
        $('#tblShift select.shift').each(function() {
            var val = $(this).val();
            if (val === '') return;
            var keyStr = $(this).data('key');
            var key = keyStr.split('_');
            lines.push({ user_id: key[0], date: key[1], shift: val, description: (descs[keyStr] || '').trim() });
        });

        if (lines.length === 0) {
            alert('Belum ada shift yang dipilih');
            return;
        }

        $.ajax({
            method: 'POST',
            url: '<?php echo $this->Url->build(['prefix' => 'Hr', 'controller' => 'Shifts', 'action' => 'edit', $shift->id, '_full' => true]) ?>',
            dataType: 'json',
            contentType: 'application/json', // dikirim sebagai JSON supaya 'lines' sampai ke controller sebagai array
            data: JSON.stringify({
                is_create: $('#user').val(),
                devision: $('#devision').val(),
                start_date: range.start.format('YYYY-MM-DD'),
                end_date: range.finish.format('YYYY-MM-DD'),
                lines: lines
            }),
            headers: {
                'X-CSRF-Token': $('meta[name="csrfToken"]').attr('content')
            },
            success: function(data) {
                if (data.status == 'success') {
                    window.location.href = '<?php echo $this->Url->build(['action' => 'index']) ?>';
                } else {
                    alert(data.message ? data.message : 'error mengirim data');
                }
            },
            error: function(err) {
                alert('error ambil data');
            }
        });
    }
</script>