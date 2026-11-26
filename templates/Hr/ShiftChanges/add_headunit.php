<?php $dataChild = $this->Html->link('Tukar Jaga', ['action' => 'index']); ?>
<?= $this->Krs->breadcrumb('HRGA', $dataChild, 'Buat Kepala Unit') ?>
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
                <?= $this->Form->control('requester_date', ['label' => 'Hari/Tanggal', 'type' => 'text', 'class' => 'form-control tanggal', 'placeholder' => '-- Pilih Tanggal --', 'required' => true, 'readonly' => true]) ?>
                <?= $this->Form->control('is_create', ['label' => 'Nama', 'options' => $users, 'empty' => 'Pilih nama', 'class' => 'form-control select2Form', 'required' => true]) ?>
                <?= $this->Form->control('devision_display', ['label' => 'Divisi', 'type' => 'text', 'value' => $getUser->devision ?? '-', 'class' => 'form-control', 'readonly' => true, 'placeholder' => 'Divisi otomatis terisi setelah nama dipilih']) ?>
                <div class="row">
                    <div class="col-md-6"><?= $this->Form->control('requester_shift', ['label' => 'Shift awal', 'class' => 'form-control', 'required' => true, 'readonly' => true]) ?></div>
                    <div class="col-md-6"><?= $this->Form->control('requester_shift_to', ['label' => 'Menjadi', 'options' => [], 'empty' => 'Pilih shift', 'class' => 'form-control shift-to-select', 'required' => true]) ?></div>
                </div>
                <hr>
                <div class="d-flex align-items-center flex-wrap" style="gap:5px">
                    <strong>Catatan:</strong><span>Tukar jaga yang telah dilakukan pada bulan</span>
                    <input type="text" id="requester-month" class="form-control" value="<?= h($noteMonth) ?>" readonly style="width:90px;flex:0 0 90px;padding:6px">
                    <span>sebanyak</span>
                    <input type="text" id="requester-count" class="form-control" value="0" readonly style="width:35px;flex:0 0 35px;padding:6px;text-align:center">
                    <span>kali.</span>
                </div>
            </div>
            <div class="col-md-6">
                <h4>Yang Diminta</h4>
                <?= $this->Form->control('requested_date', ['label' => 'Hari/Tanggal', 'type' => 'text', 'class' => 'form-control tanggal', 'placeholder' => '-- Pilih Tanggal --', 'required' => true, 'readonly' => true]) ?>
                <?= $this->Form->control('requested_id', ['label' => 'Nama', 'options' => $users, 'empty' => 'Pilih nama', 'class' => 'form-control select2Form', 'required' => true]) ?>
                <?= $this->Form->control('devision_requested_display', ['label' => 'Divisi', 'type' => 'text', 'class' => 'form-control', 'readonly' => true, 'placeholder' => 'Divisi otomatis terisi setelah nama dipilih']) ?>
                <?= $this->Form->hidden('devision_requested', ['id' => 'devision-requested']) ?>
                <div class="row">
                    <div class="col-md-6"><?= $this->Form->control('requested_shift', ['label' => 'Shift awal', 'class' => 'form-control', 'required' => true, 'readonly' => true]) ?></div>
                    <div class="col-md-6"><?= $this->Form->control('requested_shift_to', ['label' => 'Menjadi', 'options' => [], 'empty' => 'Pilih shift', 'class' => 'form-control shift-to-select', 'required' => true]) ?></div>
                </div>
                <hr>
                <div class="d-flex align-items-center flex-wrap" style="gap:5px">
                    <strong>Catatan:</strong><span>Tukar jaga yang telah dilakukan pada bulan</span>
                    <input type="text" id="requested-month" class="form-control" value="<?= h($noteMonth) ?>" readonly style="width:90px;flex:0 0 90px;padding:6px">
                    <span>sebanyak</span>
                    <input type="text" id="requested-count" class="form-control" value="0" readonly style="width:35px;flex:0 0 35px;padding:6px;text-align:center">
                    <span>kali.</span>
                </div>
            </div>
        </div>
        <hr>
        <?= $this->Form->control('reason', ['label' => 'Keperluan', 'type' => 'textarea', 'class' => 'form-control', 'rows' => 3]) ?>
        <div class="text-muted m-t-5"><i>Catatan: Dalam 1 Bulan tidak boleh melakukan tukar jaga lebih dari 5 kali</i></div>
        <div class="text-right m-t-15"><button type="button" class="btn btn-primary" id="btn-add"><i class="fa fa-save"></i> Simpan</button></div>
        <?= $this->Form->end() ?>
    </div>
</div>
<script>
    $(function() {
        handleFormConfirmSubmitValid('GroupAddForm', 'btn-add', 'Apakah anda ingin menyimpan data tukar jaga ini?', '<?= $this->Url->build(['prefix' => 'Hr', 'controller' => 'ShiftChanges', 'action' => 'add_headunit'], ['fullBase' => true]) ?>');
    });
</script>
<script>
$(function() {
    var users = <?= json_encode($userDetails, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    $('.tanggal').datepicker({autoclose: true, format: 'dd-mm-yyyy', todayHighlight: true, startDate: new Date()});
    $('.select2Form, .shift-to-select').select2({width: '100%'});
    function bindParty(name, userSelector, divisionSelector) {
        var pendingShift, pendingOptions, pendingCount;
        function refresh() {
            var userId = $(userSelector).val(), date = $('#' + name + '-date').val();
            if (pendingCount) pendingCount.abort();
            pendingCount = $.getJSON('<?= $this->Url->build(['action' => 'countCutoffChangesByUser']) ?>', {user_id: userId || 0, date: date || ''}, function(data) {
                $('#' + name + '-count').val(data.count || 0);
                $('#' + name + '-month').val(data.month || '');
            });
            var division = users[userId] || '';
            $(divisionSelector).val(division);
            if (name === 'requested') $('#devision-requested').val(division);
            $('#' + name + '-shift').val('');
            var choices = $('#' + name + '-shift-to');
            choices.empty().append(new Option('Pilih shift', '')).trigger('change');
            if (pendingShift) pendingShift.abort();
            if (pendingOptions) pendingOptions.abort();
            if (!userId) return;
            pendingOptions = $.getJSON('<?= $this->Url->build(['action' => 'shiftOptionsByDevision']) ?>', {devision: division}, function(options) {
                $.each(options || {}, function(value, label) { choices.append(new Option(label, value)); });
                choices.trigger('change');
            });
            if (!date) return;
            pendingShift = $.getJSON('<?= $this->Url->build(['action' => 'getShiftLine']) ?>', {user_id: userId, date: date}, function(data) {
                $('#' + name + '-shift').val(data.shift || '');
            });
        }
        $(userSelector).on('change', refresh);
        $('#' + name + '-date').on('change', refresh);
        refresh();
    }
    bindParty('requester', '#is-create', '#devision-display');
    bindParty('requested', '#requested-id', '#devision-requested-display');
});
</script>


