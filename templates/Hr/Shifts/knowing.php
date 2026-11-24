<?php $dataChild = $this->Html->link('Jadwal Shift', ['action' => 'index'], ['full_base' => true]); ?>
<?= $this->Krs->breadcrumb('HRGA', $dataChild, 'Mengetahui') ?>
<?php
$dayNames = ['MG', 'SN', 'SL', 'RB', 'KM', 'JM', 'SB'];
$shiftOptions = $this->Krs->shift(); // kode => label
// daftar tanggal dari periode jadwal
$dates = [];
if ($shift->start_date && $shift->end_date) {
    for ($d = $shift->start_date; $d <= $shift->end_date; $d = $d->addDays(1)) {
        $dates[] = $d;
    }
}
?>

<div class="panel panel-inverse">
    <?= $this->Form->create($shift, ['id' => 'GroupAddForm']) ?>
    <div class="panel-body">        
        <div class="row mb-2">
            <div class="col-md-2 col-sm-3"><b>Devisi</b></div>
            <div class="col-md-10 col-sm-9">: <?= h($shift->devision) ?></div>
        </div>
        <div class="row mb-3">
            <div class="col-md-2 col-sm-3"><b>Tanggal</b></div>
            <div class="col-md-10 col-sm-9">: <?= $shift->start_date ? $shift->start_date->format('d-m-Y') : '-' ?> s/d <?= $shift->end_date ? $shift->end_date->format('d-m-Y') : '-' ?></div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-sm" id="tblShift">
                <thead>
                    <tr>
                        <th>Nama User</th>
                        <?php foreach ($dates as $d): ?>
                            <th<?= ($d->format('w') == 0) ? ' class="weekend"' : '' ?>>
                                <?= $dayNames[(int)$d->format('w')] ?><br><small><?= $d->format('d-m') ?></small>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr><td colspan="<?= count($dates) + 1 ?>" class="text-center">Tidak ada data shift</td></tr>
                    <?php else: ?>
                        <?php foreach ($users as $userId => $userName): ?>
                            <tr>
                                <td><?= h($userName) ?></td>
                                <?php foreach ($dates as $d): ?>
                                    <?php
                                    $code = $matrix[$userId][$d->format('Y-m-d')] ?? '';
                                    $label = $shiftOptions[$code] ?? $code;
                                    ?>
                                    <td class="text-center<?= ($d->format('w') == 0) ? ' weekend' : '' ?>" title="<?= h($label) ?>"><?= $code !== '' ? h($code) : '-' ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if (!empty($shiftOptions)): ?>
            <small class="text-muted d-block mb-3">
                Keterangan:
                <?php foreach ($shiftOptions as $code => $label): ?>
                    <b><?= h($code) ?></b> = <?= h($label) ?>&nbsp;&nbsp;
                <?php endforeach; ?>
            </small>
        <?php endif; ?>

        <!-- Isian yang bisa diubah: hanya mengetahui + catatan -->
        <div class="row">
            <div class="form-group">
                <div class="form-check">
                    <?= $this->Form->checkbox('status_knowing', ['value' => 'Y', 'hiddenField' => 'N', 'checked' => ($shift->status_knowing !== 'N'), 'id' => 'checkbox-approve', 'class' => 'form-check-input']); ?>
                    <label for="checkbox-approve" class="form-check-label ml-1">
                        Mengetahui Jadwal Shift ini
                    </label>
                </div>
                <small class="text-muted d-block ml-4 mt-1">
                    Centang untuk mengetahui, hapus centang untuk menolak
                </small>
            </div>
        </div>
        <div class="row mb-3">
            <div class="col-md-12">
                <label for="knowing-description"><b>Catatan</b></label>
                <?= $this->Form->control('knowing_description', ['label' => false, 'type' => 'textarea', 'rows' => 3, 'class' => 'form-control', 'id' => 'knowing-description', 'placeholder' => 'Catatan (opsional)...', 'error' => false]); ?>
            </div>
        </div>
    </div>
    <div class="panel-footer text-right bg-warning">
        <?php
        echo $this->Form->button('Mengetahui', ['class' => 'btn btn-primary', 'type' => 'button', 'escape' => false, 'id' => 'btn-add']);
        ?>
    </div>
    <?= $this->Form->end() ?>
</div>

<style>
    #tblShift thead th { background: #f0f0f0; text-align: center; white-space: nowrap; padding: 4px 2px; font-size: 12px; }
    #tblShift td { padding: 3px 2px; font-size: 12px; }

    /* ====== UKURAN KOLOM NAMA USER (kolom kiri) ====== */
    #tblShift th:first-child, #tblShift td:first-child { position: sticky; left: 0; background: #fff; z-index: 1; min-width: 140px; text-align: left; padding-left: 6px; }
    #tblShift thead th:first-child { background: #f0f0f0; }

    /* ====== LEBAR KOLOM SHIFT (kecilkan / besarkan di sini) ====== */
    #tblShift th:not(:first-child), #tblShift td:not(:first-child) { width: 45px; min-width: 45px; max-width: 45px; }

    #tblShift .weekend { background: #fff3f3 !important; }
</style>

<script>
    $(document).ready(() => {
        var confirmTitle = "Apakah anda ingin mengetahui data tersebut ?";
        var formAction = "<?php echo $this->Url->build(['prefix' => 'Hr', 'controller' => 'Shifts', 'action' => 'knowing', $shift->id], ['fullBase' => true]); ?>";
        handleFormConfirmSubmitValid('GroupAddForm', 'btn-add', confirmTitle, formAction);
        $('.select2').select2({
            allowClear: true,
            placeholder: 'Pilih salah satu status',
        });
    });
</script>