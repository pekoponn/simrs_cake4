<?php $dataChild = $this->Html->link('Tukar Jaga', ['action' => 'index'], ['full_base' => true]); ?>
<?= $this->Krs->breadcrumb('HRGA', $dataChild, 'Mengetahui') ?>
<div class="panel panel-inverse">
<?= $this->Form->create($shiftChange) ?>
<div class="panel-body"><div class="table-toolbar"><div class="card border-0"><div class="card-body">
<h4 class="card-title">Form Tukar Jaga</h4><hr>
<div class="row m-b-15"><div class="col-sm-12">
<div class="row"><div class="col-2 col-sm-2"><b>Nomor Dokumen</b></div><div class="col-4 col-sm-4">: <?= h($shiftChange->code) ?></div></div>
<div class="row"><div class="col-2 col-sm-2"><b>Yang Meminta</b></div><div class="col-4 col-sm-4">: <?= h($shiftChange->requester->name ?? '-') ?></div></div>
<div class="row"><div class="col-2 col-sm-2"><b>Yang Diminta</b></div><div class="col-4 col-sm-4">: <?= h($shiftChange->requested->name ?? '-') ?></div></div>
<div class="row"><div class="col-2 col-sm-2"><b>Tanggal</b></div><div class="col-4 col-sm-4">: <?= h($shiftChange->requester_date?->format('d M Y')) ?></div></div>
<div class="row"><div class="col-2 col-sm-2"><b>Pertukaran Shift</b></div><div class="col-6 col-sm-6">: <?= h($shiftChange->requester_shift) ?> menjadi <?= h($shiftChange->requester_shift_to) ?> / <?= h($shiftChange->requested_shift) ?> menjadi <?= h($shiftChange->requested_shift_to) ?></div></div>
<div class="row"><div class="col-2 col-sm-2"><b>Keperluan</b></div><div class="col-6 col-sm-6">: <?= h($shiftChange->reason ?: '-') ?></div></div>
<div class="row"><div class="col-2 col-sm-2"><b>Catatan Penyetuju</b></div><div class="col-6 col-sm-6">: <?= h($shiftChange->desc_approve ?: 'Tidak ada catatan') ?></div></div>
<div class="row m-b-15"><div class="col-6 col-sm-6"><?= $this->Form->control('desc_knowing', ['label'=>'Catatan Mengetahui','class'=>'form-control','type'=>'textarea','rows'=>3]) ?></div></div>
<div class="row"><div class="form-group"><div class="form-check"><?= $this->Form->checkbox('status_knowing', ['value'=>'Y','hiddenField'=>'N','checked'=>true,'id'=>'checkbox-knowing','class'=>'form-check-input']) ?> <label for="checkbox-knowing" class="form-check-label ml-1">Mengetahui Tukar Jaga ini</label></div><small class="text-muted d-block ml-4 mt-1">Centang untuk mengetahui, hapus centang untuk menolak</small></div></div>
</div></div></div></div></div>
<div class="panel-footer text-right bg-warning"><?= $this->Form->button('Mengetahui', ['class'=>'btn btn-primary','type'=>'button','id'=>'btn-add']) ?></div>
<?= $this->Form->end() ?></div>
<script>$(document).ready(function(){handleFormConfirmSubmitValid('GroupAddForm','btn-add','Apakah anda ingin mengetahui data tersebut ?','<?= $this->Url->build(['prefix'=>'Hr','controller'=>'ShiftChanges','action'=>'knowing',$shiftChange->id],['fullBase'=>true]) ?>');});</script>
