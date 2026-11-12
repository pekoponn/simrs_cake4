<div class="modal-dialog modal-lg" role="document"><div class="modal-content">
<div class="modal-header"><h4 class="modal-title">Data : <?= h($shiftChange->code) ?></h4><button type="button" class="close" data-dismiss="modal">×</button></div>
<div class="modal-body"><h3 class="text-center"><strong>Form Tukar Jaga</strong></h3><br>
<div class="row m-b-5"><div class="col-2"><b>Yang Meminta</b></div><div class="col-4">: <i><?= h($shiftChange->requester->name ?? '-') ?></i></div><div class="col-2"><b>Yang Diminta</b></div><div class="col-4">: <i><?= h($shiftChange->requested->name ?? '-') ?></i></div></div>
<div class="row m-b-5"><div class="col-2"><b>Tanggal</b></div><div class="col-4">: <i><?= h($shiftChange->requester_date?->format('d M Y')) ?></i></div><div class="col-2"><b>Keperluan</b></div><div class="col-4">: <i><?= h($shiftChange->reason ?: '-') ?></i></div></div>
<div class="row m-b-5"><div class="col-2"><b>Pertukaran Shift</b></div><div class="col-10">: <i><?= h($shiftChange->requester_shift) ?> menjadi <?= h($shiftChange->requester_shift_to) ?> / <?= h($shiftChange->requested_shift) ?> menjadi <?= h($shiftChange->requested_shift_to) ?></i></div></div>
<div class="row m-b-5">
    <div class="col-2"><b>Catatan Approve</b></div>
    <div class="col-4">: <i><?= h($shiftChange->desc_approve ?: '-') ?></i></div>
</div>
<div class="row m-b-5">
    <div class="col-2"><b>Catatan Mengetahui</b></div>
    <div class="col-10">: <i><?= h($shiftChange->desc_knowing ?: '-') ?></i></div>
</div>
<div class="table-responsive"><table class="table table-hover"><thead><tr class="text-center"><th width="50%">Menyetujui</th><th width="50%">Mengetahui</th></tr></thead><tbody><tr><td class="text-center"><?= $shiftChange->status_approve === 'Y' ? '<i class="fa fa-check text-success"></i><br>Disetujui' : ($shiftChange->status_approve === 'N' ? '<i class="fa fa-times text-danger"></i><br>Ditolak' : '-') ?></td><td class="text-center"><?= $shiftChange->status_knowing === 'Y' ? '<i class="fa fa-check text-success"></i><br>Diketahui' : ($shiftChange->status_knowing === 'N' ? '<i class="fa fa-times text-danger"></i><br>Ditolak' : '-') ?></td></tr></tbody></table></div>
</div></div></div>
