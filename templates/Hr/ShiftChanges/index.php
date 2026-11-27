<?php

/** @var \App\View\AppView $this */
?>
<?= $this->Krs->breadcrumb('HRGA', 'Tukar Jaga', 'Tampilkan') ?>
<style>
    #shift-changes-table .actions .btn { margin: 0 3px 6px 3px; }
</style>
<div class="panel panel-inverse">
    <div class="panel-body">
        <div class="table-toolbar">
            <?= $this->Html->link('<i class="fa fa-plus"></i>', ['action' => 'add'], ['class' => 'btn btn-inverse', 'escape' => false, 'title' => 'Tambah Tukar Jaga']) ?>
            <!-- Button add kepala unit -->
            <?php /* if (($checkUrl['shiftchanges']['add_headunit'] ?? 0) == 1): ?>
            <?= $this->Html->link('<i class="fa fa-plus"></i> Form Kepala Unit', ['action' => 'add_headunit'], ['class' => 'btn btn-blue m-l-10', 'escape' => false, 'title' => 'Tambah Tukar Jaga Untuk Kepala Unit']) ?>
            <?php endif; */?>
            <?php if (($checkUrl['shiftchanges']['excel'] ?? 0) == 1): ?>
            <div class="btn-group dropdown pull-right">
                <a href="javascript:void(0);" class="btn btn-success"><i class="fa fa-download"></i></a>
                <a href="javascript:void(0);" class="btn btn-success dropdown-toggle" id="dropdownMenuButton" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><i class="fa fa-angle-down"></i></a>
                <div class="dropdown-menu" aria-labelledby="dropdownMenuButton">
                    <a class="dropdown-item" href="<?= $this->Url->build(['action' => 'excel', '?' => ['filterCode' => $filterCode, 'filterUser' => $filterUser, 'filterDate' => $filterDate]]) ?>">Excel</a>
                </div>
            </div>
            <?php endif; ?>
        </div><br>
        <?= $this->Form->create(null, ['type' => 'get']) ?>
        <div class="panel-body bg-aqua m-b-15">
            <div class="row">
                <div class="col-md-3"><?= $this->Form->control('filterCode', ['label' => false, 'value' => $filterCode, 'placeholder' => 'Nomor dokumen', 'class' => 'form-control']) ?></div>
                <div class="col-md-3"><?= $this->Form->control('filterUser', ['label' => false, 'value' => ($filterUser ?? ''), 'options' => $creatorUsers, 'empty' => 'Pilih user', 'class' => 'form-control select2Form', 'data-placeholder' => 'Pilih user']) ?></div>
                <div class="col-md-3"><?= $this->Form->control('filterDate', ['label' => false, 'value' => $filterDate, 'type' => 'text', 'placeholder' => 'Tanggal', 'class' => 'form-control tanggal', 'readonly' => true]) ?></div>
                <div class="col-md-1"><button class="btn btn-warning" type="submit"><i class="fa fa-search"></i></button></div>
                <!-- <div class="col-md-1"><?= $this->Html->link('<i class="fa fa-refresh"></i>', ['action' => 'index'], ['class' => 'btn btn-default', 'escape' => false]) ?></div> -->
            </div>
        </div>
        <?= $this->Form->end() ?>
        <div class="table-responsive">
            <table id="shift-changes-table" class="table table-hover table-td-valign-middle">
                <thead class="bg-gradient-silver">
                    <tr class="text-center">
                        <th>No</th>
                        <th>Nomor Dokumen</th>
                        <th>Yang Meminta</th>
                        <th>Yang Diminta</th>
                        <th>Tanggal</th>
                        <th>Pertukaran Shift</th>
                        <th>Pembuat</th>
                        <th>Persetujuan Yang Diminta</th>
                        <th>Menyetujui</th>
                        <th>Mengetahui</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody class="text-center bg-white">
                    <?php $no = 1;
                    foreach ($shiftChanges as $row): ?>
                        <?php $isDeleted = (int)$row->is_cancel === 1; ?>
                        <tr class="<?= $isDeleted ? 'shift-change-deleted' : '' ?>" <?= $isDeleted ? ' style="background-color:#f8d7da;color:#842029;"' : '' ?>>
                            <td class="text-center"><?= $no++ ?></td>
                            <td>
                                <?= h($row->code) ?>
                                <?php if ($isDeleted): ?>
                                    <br><small class="text-danger"><strong>DIBATALKAN</strong></small>
                                    <?php if (!empty($row->cancel_reason)): ?>
                                        <br><small><strong>Alasan:</strong> <?= h($row->cancel_reason) ?></small>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <td><?= h($row->requester->name ?? '-') ?><br><small><?= h($row->requester_date ? $row->requester_date->format('d-m-Y') : '-') ?></small></td>
                            <td><?= h($row->requested->name ?? '-') ?><br><small><?= h($row->requested_date ? $row->requested_date->format('d-m-Y') : '-') ?></small></td>
                            <td class="text-center"><?= h($row->requester_date ? $row->requester_date->format('d M Y') : '-') ?></td>
                            <td><?= h($row->requester_shift) ?> menjadi <?= h($row->requester_shift_to) ?><br><?= h($row->requested_shift) ?> menjadi <?= h($row->requested_shift_to) ?></td>
                            <td>
                                <?php $creator = $row->pembuat; ?>
                                <?= h($creator->name ?? '-') ?><br>
                                <small><?= h($creator->staff ?? '-') ?><br><?= h($creator->devision ?? '-') ?></small>
                            </td>
                            <td class="text-center">
                                <?php if ($row->status_requested_approve === 'Y'): ?><i class="fa fa-check text-success"></i><br><?php elseif ($row->status_requested_approve === 'N'): ?><i class="fa fa-times text-danger"></i><br><?php endif; ?>
                                <?= $row->requested_approved === null ? ' - ' : '<b>' . h($row->requested_approve->name ?? $row->requested->name ?? '-') . '</b><br>(' . h($row->requested_approved->format('d-m-Y')) . ')' ?>
                            </td>
                            <td class="text-center">
                                <?php if ($row->status_approve === 'Y'): ?><i class="fa fa-check text-success"></i><br><?php elseif ($row->status_approve === 'N'): ?><i class="fa fa-times text-danger"></i><br><?php endif; ?>
                                <?= $row->approved === null ? ' - ' : '<b>' . h($row->menyetujui->name ?? '-') . '</b><br>(' . h($row->approved->format('d-m-Y')) . ')' ?>
                            </td>
                            <td class="text-center">
                                <?php if ($row->status_knowing === 'Y'): ?><i class="fa fa-check text-success"></i><br><?php elseif ($row->status_knowing === 'N'): ?><i class="fa fa-times text-danger"></i><br><?php endif; ?>
                                <?= $row->knowing === null ? ' - ' : '<b>' . h($row->mengetahui->name ?? '-') . '</b><br>(' . h($row->knowing->format('d-m-Y')) . ')' ?>
                            </td>
                            <td class="actions text-center">
                                <?php if (($checkUrl['shiftchanges']['view'] ?? 0) == 1): ?>
                                    <?= $this->Krs->btn('preview', 'javascript:void(0)', $row->id, 'set_dtl') ?>
                                <?php endif; ?>
                                <?php if (($checkUrl['shiftchanges']['requestedApprove'] ?? 0) == 1 && (int)$row->is_cancel !== 1 && (int)$row->requested_id === (int)($this->request->getSession()->read('Auth.id') ?? 0) && $row->requested_approved === null): ?>
                                    <?= $this->Krs->btn('requestedApprove', ['action' => 'requestedApprove', $row->id]) ?>
                                <?php endif; ?>
                                <?php if ((int)$row->is_cancel !== 1 && $row->status_requested_approve === 'Y' && ($checkUrl['shiftchanges']['approve'] ?? 0) == 1 && $row->approved === null): ?>
                                    <?= $this->Krs->btn('approve', ['action' => 'approve', $row->id]) ?>
                                <?php endif; ?>
                                <?php if ((int)$row->is_cancel !== 1 && ($checkUrl['shiftchanges']['knowing'] ?? 0) == 1 && $row->approved !== null && $row->knowing === null): ?>
                                    <?= $this->Krs->btn('knowing', ['action' => 'knowing', $row->id]) ?>
                                <?php endif; ?>
                                <?php if (($checkUrl['shiftchanges']['cancel'] ?? 0) == 1 && (int)$row->is_cancel !== 1): ?>
                                    <?= $this->Krs->btn('cancel', 'javascript:void(0)', $row->id) ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach;
                    if ($no === 1) echo $this->Krs->dataNull(); ?>
                </tbody>
            </table>
        </div>
        <?= $this->Krs->paginators() ?>
    </div>
</div>
<div class="modal fade" id="modal-detail" data-keyboard="true" tabindex="-1" role="dialog"></div>
<div class="modal fade" id="modal-cancel-shift" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Batalkan Tukar Jaga</h4><button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <?= $this->Form->create(null, ['id' => 'cancel-shift-form', 'url' => '#']) ?>
            <div class="modal-body">
                <div class="form-group"><label>Alasan Pembatalan</label><textarea name="cancel_reason" class="form-control" rows="4" required></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button><button type="submit" class="btn btn-lime">Batal Tukar Jaga</button></div>
            <?= $this->Form->end() ?>
        </div>
    </div>
</div>
<script>
    $(function() {
        $('.select2Form').select2({
            width: '100%',
            placeholder: 'Pilih user',
            allowClear: true
        });
        $('.tanggal').datepicker({
            autoclose: true,
            format: 'dd-mm-yyyy',
            todayHighlight: true
        });
        <?php foreach ($shiftChanges as $rowPreview): ?>
            handleFormPreview('btn-preview<?= (int)$rowPreview->id ?>', '<?= $this->Url->build(['prefix' => 'Hr', 'controller' => 'ShiftChanges', 'action' => 'view', (int)$rowPreview->id, '_full' => true]) ?>');
        <?php endforeach; ?>
        $('.btn-cancel-shift').on('click', function() {
            $('#cancel-shift-form').attr('action', '<?= $this->Url->build(['prefix' => 'Hr', 'controller' => 'ShiftChanges', 'action' => 'cancel']) ?>/' + $(this).data('id'));
            $('#cancel-shift-form textarea[name="cancel_reason"]').val('');
            $('#modal-cancel-shift').modal('show');
        });
        $('#cancel-shift-form').on('submit', function(event) {
            var reason = $.trim($(this).find('textarea[name="cancel_reason"]').val());
            if (!reason) {
                event.preventDefault();
                alert('Alasan pembatalan wajib diisi.');
                $(this).find('textarea[name="cancel_reason"]').focus();
            }
        });
    });
</script>
