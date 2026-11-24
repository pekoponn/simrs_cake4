<?= $this->Krs->breadcrumb('HRGA', 'Jadwal Shift', 'Tampilkan') ?>
<?php
$urlTemplate = $this->Url->build(['prefix' => 'Hr', 'controller' => 'Shifts', 'action' => 'exportTemplate', '_full' => true]);
$urlImport   = $this->Url->build(['prefix' => 'Hr', 'controller' => 'Shifts', 'action' => 'importSave', '_full' => true]);
$urlGetData  = $this->Url->build(['prefix' => 'Hr', 'controller' => 'Shifts', 'action' => 'view', '_full' => true]);
?>

<div class="table-toolbar">
    <div class="btn-group">
        <?= $this->Form->create(null, ['type' => 'file', 'url' => ['action' => 'importSave'], 'id' => 'formUpload']) ?>
        <div class="portlet-body">
            <div class="note note-cyan">
                <div class="note-icon"><i class="fas fa-upload"></i></div>
                <div class="note-content">
                    <h4><b>Upload <u>Jadwal Shift</u> melalui file Excel...</b></h4>
 
                    <!-- Pilihan untuk download contoh Excel -->
                    <div class="d-flex flex-wrap m-b-15" style="gap:8px;">
                        <div style="width:220px;">
                            <?= $this->Form->control('tplDevision', ['label' => false, 'empty' => 'Pilih Devisi', 'options' => $this->Krs->devision(), 'data-placeholder' => 'Devisi...', 'class' => 'form-control select2Form', 'id' => 'tplDevision', 'error' => false]) ?>
                        </div>
                        <div style="width:300px;">
                            <div class="input-group">
                                <?php
                                echo $this->Krs->inputDateRange('tplDateFrom', ['class' => 'form-control date-picker tplDate', 'readonly' => true, 'placeholder' => 'Tanggal...', 'id' => 'tplDateFrom'], 'tplDateEnd', ['class' => 'form-control date-picker tplDate', 'readonly' => true, 'placeholder' => 'Tanggal...', 'id' => 'tplDateEnd'], 's/d', 'resetTplDate');
                                ?>
                            </div>
                        </div>
                    </div>
 
                    <!-- File + Upload + Download contoh (satu baris, kecil) -->
                    <?php
                    echo $this->Form->file('filename', ['label' => false, 'size' => '50', 'id' => 'fileShift', 'accept' => '.xlsx,.xls']);
                    echo $this->Form->button('Upload', ['class' => 'btn btn-primary', 'type' => 'button', 'escapeTitle' => false, 'data-toggle' => 'tooltip', 'data-original-title' => 'Upload', 'id' => 'btn-upload']);
                    ?>
                    <div class="btn-group dropdown">
                        <a href="javascript:void(0)" class="btn btn-inverse btn-download-template"><i class="fa fa-download"></i></a>
                        <a href="javascript:void(0)" class="btn btn-inverse dropdown-toggle" id="dropdownMenuButton" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><i class="fa fa-caret-down"></i></a>
                        <div class="dropdown-menu" aria-labelledby="dropdownMenuButton">
                            <a href="javascript:void(0)" class="dropdown-item btn-download-template">Contoh Excel</a>
                        </div>
                    </div>
                    <div class="stats-desc text-muted m-t-5"><i>Devisi dan tanggal hanya untuk download contoh Excel. Saat upload, devisi dan periode diambil otomatis dari file.</i></div>
                    <div class="stats-desc text-danger"><i>Perhatian: Proses data akan disimpan langsung tanpa melalui filter.</i></div>
                </div>
            </div>
        </div>
        <?= $this->Form->end() ?>
    </div>
</div>

<div class="panel">
    <div class="panel-body">
        <div class="portlet-body form">
            <div class="table-toolbar">
                <div class="btn-group">
                    <div class="portlet-body">
                        <?= $this->Html->link('<i class="fa fa-plus"></i>', ['action' => 'add'], ['class' => 'btn btn-inverse', 'data-toggle' => 'tooltip', 'data-placement' => 'top', 'data-original-title' => 'Add', 'escape' => false, 'fullBase' => true]) ?>
                    </div>
                </div>
            </div>
            <br>
            <?= $this->Form->create(null, ['type' => 'get']) ?>
            <div class="panel-footer bg-aqua text-white p-t-10">
                <div class="row row-space-10">
                    <div class="col-md-3 m-b-10">
                        <?php
                        $dataDevision = $this->Krs->devision();
                        echo $this->Form->control('filterDevision', ['label' => false, 'empty' => 'Semua Devisi', 'options' => $dataDevision, 'data-placeholder' => 'Devisi...', 'class' => 'form-control select2Form', 'value' => $this->request->getQuery('filterDevision'), 'error' => false]);
                        ?>
                    </div>
                    <div class="col-md-4 m-b-10">
                        <div class="input-group">
                            <?php
                            echo $this->Krs->inputDateRange('filterDateFrom', array("class" => "form-control date-picker filterDate", 'readonly' => true, 'placeholder' => 'Tanggal...', 'value' => $this->request->getQuery('filterDateFrom')), 'filterDateEnd', array("class" => "form-control date-picker filterDate", 'readonly' => true, 'placeholder' => 'Tanggal...', 'value' => $this->request->getQuery('filterDateEnd')), 's/d', 'resetDate');
                            ?>
                        </div>
                    </div>
                    <div class="col-md-1">
                        <?= $this->Krs->btnSeach(); ?>
                    </div>
                </div>
            </div>
            <?= $this->Form->end() ?>

            <div class="table-responsive">
                <table class="table table-hover table-td-valign-middle">
                    <thead class="thead-dark text-center">
                        <tr>
                            <th class="text-center" width="50">#</th>
                            <th width="150">Devisi</th>
                            <th width="260">Periode</th>
                            <th width="120">Dibuat</th>
                            <th width="120">Mengetahui</th>
                            <th class="actions text-center" width="120"><?= __('Actions') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        if (count($dataRows) > 0) {
                            foreach ($dataRows as $index => $data) {
                                $linkDelete = array('action' => 'delete', $data->id);
                                $linkView = array('action' => 'view', $data->id);
                                $linkEdit = array('action' => 'edit', $data->id);
                                $linkEditAll = array('action' => 'editAll', $data->id);
                                $linkApprove = array('action' => 'approve', $data->id);
                                $linkKnowing = array('action' => 'knowing', $data->id);

                                $periode = ($data->start_date ? $data->start_date->format('d-m-Y') : '-') . ' s/d ' . ($data->end_date ? $data->end_date->format('d-m-Y') : '-');

                                if ($data->status_knowing == 'Y') {
                                    $approve = '<span class="badge badge-success"><i class="fas fa-check"></i></span>';
                                } elseif ($data->status_knowing == 'N') {
                                    $approve = '<span class="badge badge-danger"><i class="fas fa-times"></i></span>';
                                } else {
                                    $approve = '<span class="badge badge-warning"><i class="fas fa-hourglass-half"></i></span>';
                                }
                                $knowing = $data->knowing ? $data->knowing->format('d-m-Y') : '-';
                                $isKnowing = $data->knowing_user->name ?? '-';
                                $created = $data->created ? $data->created->format('d-m-Y') : '-';
                                $isCreated = $data->created_user->name ?? '-';
                        ?>
                                <tr>
                                    <td class="text-center"><?= $no; ?></td>
                                    <td><?= h($data->devision) ?></td>
                                    <td class="text-center"><?= $periode ?></td>
                                    <td class="text-center"><?= $isCreated . '<br>' . $created ?></td>
                                    <td class="text-center"><?= $approve . '<br>' . $isKnowing . '<br>' . $knowing ?></td>
                                    <td class="actions text-center">
                                        <?php
                                        if ($checkUrl['shifts']['edit'] == '1' && empty($data->knowing)) {
                                            echo $this->Krs->btn('edit', $linkEdit, $data->id);
                                        }
                                        ?>
                                        <?php
                                        if ($checkUrl['shifts']['editAll'] == '1') {
                                            echo $this->Krs->btn('editCustome', $linkEditAll, $data->id);
                                        }
                                        ?>
                                        <?php
                                        if ($checkUrl['shifts']['knowing'] == '1' && $data->status_knowing != 'Y') {
                                            echo $this->Krs->btn('knowing', $linkKnowing, $data->id);
                                        }
                                        ?>
                                        <?= $this->Krs->btn('preview', 'javascript:void(0)', $data->id, 'set_dtl') ?>
                                    </td>
                                </tr>
                        <?php $no++;
                            }
                        } else {
                            echo $this->Krs->dataNull();
                        }
                        ?>
                    </tbody>
                </table>
            </div>

            <?= $this->Krs->paginators() ?>
        </div>
    </div>
</div>

<div class="modal fade" id="modal-detail" data-keyboard="true" tabindex="-1" role="dialog">
</div>

<!-- Script 1: download contoh & upload (berdiri sendiri, tidak terpengaruh error script lain) -->
<script>
    $(function () {
        var urlTemplate = '<?= $urlTemplate ?>';
        var urlImport   = '<?= $urlImport ?>';

        // ===== Download contoh Excel =====
        $(document).on('click', '.btn-download-template', function (e) {
            e.preventDefault();

            var devision = $('#tplDevision').val();
            var dateFrom = $('#tplDateFrom').val();
            var dateEnd  = $('#tplDateEnd').val();

            if (!devision || !dateFrom || !dateEnd) {
                alert('Pilih devisi dan range tanggal dulu.');
                return;
            }

            window.location.href = urlTemplate + '?' + $.param({
                devision: devision,
                date_from: dateFrom,
                date_end: dateEnd
            });
        });

        // ===== Upload Excel (devisi & periode dibaca dari file) =====
        $('#btn-upload').on('click', function () {
            var file = $('#fileShift')[0].files[0];
            if (!file) {
                alert('Pilih file Excel dulu.');
                return;
            }

            var fd = new FormData();
            fd.append('filename', file);

            var $btn = $(this).prop('disabled', true);

            $.ajax({
                method: 'POST',
                url: urlImport,
                data: fd,
                processData: false,
                contentType: false,
                dataType: 'json',
                headers: {'X-CSRF-Token': $('meta[name="csrfToken"]').attr('content')},
                success: function (data) {
                    if (data.status === 'success') {
                        window.location.reload();
                    } else {
                        alert(data.message || 'Gagal upload data.');
                        $btn.prop('disabled', false);
                    }
                },
                error: function () {
                    alert('Terjadi error saat upload.');
                    $btn.prop('disabled', false);
                }
            });
        });
    });
</script>

<!-- Script 2: bawaan halaman (preview, datepicker) -->
<script>
    $(document).ready(function() {
        $('.dateRange').daterangepicker({
            startDate: moment(),
            endDate: moment().add(30, 'day'),
            locale: {
                format: 'DD/MM/YYYY'
            }
        });
        <?php
        if (count($dataRows) > 0) {
            foreach ($dataRows as $rowPreview) {
                $linkData = $this->Krs->fEncode($rowPreview['id'] . '^' . $getUser->id);
                echo 'handleFormPreview("btn-preview' . $rowPreview['id'] . '", "' . $urlGetData . '/' . $linkData . '");';
            }
        }
        ?>
        if (typeof datePickerReset === 'function') {
            datePickerReset('input-daterange', 'resetDate', 'filterDate', 'dd-mm-yyyy');
            datePickerReset('input-daterange', 'resetTplDate', 'tplDate', 'dd-mm-yyyy');
        }
    });
</script>