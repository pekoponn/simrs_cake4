<?php $dataChild = $this->Html->link('Tukar Jaga', ['action' => 'index']); ?>
<?= $this->Krs->breadcrumb('HRGA', $dataChild, 'Buat') ?>
<div class="panel panel-inverse">
    <div class="panel-body">
        <?= $this->Form->create($shiftChange) ?>
        <div class="form-group col-md-3 p-l-0">
            <?= $this->Form->control('code', ['label' => 'Nomor Dokumen', 'type' => 'text', 'value' => $previewNumber, 'class' => 'form-control', 'readonly' => true]) ?>
        </div>
        <div class="clearfix"></div>
        <div class="row">
            <div class="col-md-6">
                <h4>Yang Meminta</h4>
                <?= $this->Form->control('is_create_display', ['label' => 'Nama', 'type' => 'text', 'value' => $getUser->name ?? '-', 'class' => 'form-control', 'readonly' => true]) ?>
                <?= $this->Form->hidden('is_create', ['value' => $currentUserId]) ?>
                <?= $this->Form->control('devision_display', ['label' => 'Divisi', 'type' => 'text', 'value' => $getUser->devision ?? '-', 'class' => 'form-control', 'readonly' => true]) ?>
                <?= $this->Form->control('requester_date', ['label' => 'Hari/Tanggal', 'type' => 'text', 'class' => 'form-control tanggal', 'placeholder' => 'Pilih Tanggal', 'required' => true, 'readonly' => true]) ?>
                <div class="row">
                    <div class="col-md-6"><?= $this->Form->control('requester_shift', ['label' => 'Shift awal', 'class' => 'form-control', 'required' => true, 'readonly' => true]) ?></div>
                    <div class="col-md-6"><?= $this->Form->control('requester_shift_to', ['label' => 'Menjadi', 'options' => [], 'empty' => 'Pilih shift', 'class' => 'form-control shift-to-select', 'required' => true]) ?></div>
                </div>
            </div>
            <div class="col-md-6">
                <h4>Yang Diminta</h4>
                <?= $this->Form->control('requested_id', ['label' => 'Nama', 'options' => [], 'empty' => 'Pilih nama', 'class' => 'form-control select2Form', 'required' => true]) ?>
                <?= $this->Form->control('devision_requested_display', ['label' => 'Divisi', 'type' => 'text', 'class' => 'form-control', 'readonly' => true, 'placeholder' => 'Divisi otomatis terisi setelah nama dipilih']) ?>
                <?= $this->Form->hidden('devision_requested', ['id' => 'devision-requested']) ?>
                <?= $this->Form->control('requested_date', ['label' => 'Hari/Tanggal', 'type' => 'text', 'class' => 'form-control tanggal', 'placeholder' => 'Mengikuti tanggal Yang Meminta', 'required' => true, 'readonly' => true]) ?>
                <div class="row">
                    <div class="col-md-6"><?= $this->Form->control('requested_shift', ['label' => 'Shift awal', 'class' => 'form-control', 'required' => true, 'readonly' => true]) ?></div>
                    <div class="col-md-6"><?= $this->Form->control('requested_shift_to', ['label' => 'Menjadi', 'options' => [], 'empty' => 'Pilih shift', 'class' => 'form-control shift-to-select', 'required' => true]) ?></div>
                </div>
            </div>
        </div>
        <hr>
        <div class="form-group m-b-15">
            <div class="d-flex align-items-center flex-nowrap">
                <label class="m-r-5 m-b-0">Catatan:</label>
                <span class="m-r-5">Tukar jaga yang telah dilakukan pada bulan</span>
                <?= $this->Form->control('note_month', ['label' => false, 'type' => 'text', 'value' => $noteMonth, 'class' => 'form-control m-r-5', 'readonly' => true, 'style' => 'width:140px']) ?>
                <span class="m-r-5">sebanyak</span>
                <?= $this->Form->control('note_count', ['label' => false, 'type' => 'text', 'value' => $noteCount, 'class' => 'form-control m-r-5', 'readonly' => true, 'style' => 'width:70px']) ?>
                <span>kali.</span>
            </div>
        </div>
        <?= $this->Form->control('reason', ['label' => 'Keperluan', 'type' => 'textarea', 'class' => 'form-control', 'rows' => 3]) ?>
        <div class="text-muted m-t-5"><i>Catatan: Dalam 1 Bulan tidak boleh melakukan tukar jaga lebih dari 5 kali</i></div>
        <div class="text-right m-t-15"><button type="button" class="btn btn-primary" id="btn-add"><i class="fa fa-save"></i> Simpan</button></div>
        <?= $this->Form->end() ?>
    </div>
</div>
<script>
    $(function() {
        handleFormConfirmSubmitValid('GroupAddForm', 'btn-add', 'Apakah anda ingin menyimpan data tukar jaga ini?', '<?= $this->Url->build(['prefix' => 'Hr', 'controller' => 'ShiftChanges', 'action' => 'add'], ['fullBase' => true]) ?>');
    });
</script>
<script>
    $(function() {
        var requestedUsersRequest = null;
        var shiftOptionsUrl = '<?= $this->Url->build(['prefix' => 'Hr', 'controller' => 'ShiftChanges', 'action' => 'shiftOptionsByDevision']) ?>';
        window.loadShiftOptions = function(selector, devision, selected) {
            var s = $(selector);
            s.empty().append(new Option('Pilih shift', ''));
            if (!devision) { s.val('').trigger('change'); return; }
            $.getJSON(shiftOptionsUrl, {devision: devision}, function(options) {
                $.each(options || {}, function(value, label) { s.append(new Option(label, value)); });
                if (selected && s.find('option[value="' + selected.replace(/"/g, '\\"') + '"]').length) s.val(selected);
                s.trigger('change');
            });
        }
        window.loadRequestedUsers = function() {
            var date = $('#requester-date').val();
            if (!date) return;
            $('#requested-date').val(date).datepicker('update', date);
            var s = $('#requested-id');
            if (requestedUsersRequest) requestedUsersRequest.abort();
            s.val(null).trigger('change');
            s.empty().append(new Option('Pilih nama', ''));
            requestedUsersRequest = $.getJSON('<?= $this->Url->build(['prefix' => 'Hr', 'controller' => 'ShiftChanges', 'action' => 'usersByDevision']) ?>', {
                devision: '', date: date
            }, function(rows) {
                var seen = {};
                $.each(rows, function(id, user) {
                    if (seen[id]) return;
                    seen[id] = true;
                    s.append(new Option(user.name, id));
                });
                s.trigger('change');
            });
        }
        $('#requester-date').on('change', loadRequestedUsers);
        $('#requested-id').on('change', function() {
            var userId = $(this).val(), date = $('#requester-date').val();
            if (!userId || !date) return;
            $.getJSON('<?= $this->Url->build(['prefix' => 'Hr', 'controller' => 'ShiftChanges', 'action' => 'getShiftLine']) ?>', {user_id: userId, date: date}, function(data) {
                var requestedShift = data.shift || '';
                $('#requested-shift').val(requestedShift);
                $('#requester-shift-to').val(requestedShift);
                $('#requested-shift-to').val($('#requester-shift').val());
            });
            $.getJSON('<?= $this->Url->build(['prefix' => 'Hr', 'controller' => 'ShiftChanges', 'action' => 'usersByDevision']) ?>', {date: date}, function(rows) {
                if (rows[userId]) { $('#devision-requested').val(rows[userId].devision); $('#devision-requested-display').val(rows[userId].devision); }
                loadShiftOptions('#requested-shift-to', rows[userId] ? rows[userId].devision : '', $('#requested-shift-to').val());
            });
        });
    });
    $(function() {
        $('#requester-date').on('change', function() {
            $.getJSON('<?= $this->Url->build(['prefix' => 'Hr', 'controller' => 'ShiftChanges', 'action' => 'getShiftLine']) ?>', {
                user_id: '<?= (int)$currentUserId ?>',
                date: $(this).val()
            }, function(data) {
                $('#requester-shift').val(data.shift || '');
                loadShiftOptions('#requester-shift-to', $('#devision-display').val(), $('#requester-shift-to').val());
                loadRequestedUsers();
            });
        });
    });
</script>
<script>
    $(function() {
        $('.tanggal').datepicker({
            autoclose: true,
            format: 'dd-mm-yyyy',
            todayHighlight: true,
            startDate: new Date()
        });
        $('.select2Form').select2({
            width: '100%'
        });
        $('.shift-to-select').select2({width: '100%'});
        loadShiftOptions('#requester-shift-to', $('#devision-display').val(), '');
    });
</script>
