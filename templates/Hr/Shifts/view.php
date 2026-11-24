<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Shift $shift
 */
$dataRows = $data['dataRows'];
$users = $data['users'];
$matrix = $data['matrix'];
$shiftOptions = $this->Krs->shift(); // kode => label
$dayNames = ['MG', 'SN', 'SL', 'RB', 'KM', 'JM', 'SB'];

// daftar tanggal dari periode jadwal
$dates = [];
if ($dataRows->start_date && $dataRows->end_date) {
    for ($d = $dataRows->start_date; $d <= $dataRows->end_date; $d = $d->addDays(1)) {
        $dates[] = $d;
    }
}

$statusApprove = $dataRows->status_approve == 'Y' ? '<i class="fas fa-check text-success"></i> ' : '<i class="fas fa-times text-danger"></i> ';
$dataApprove = $dataRows->approved == null ? ' - ' : $statusApprove . '<br><b>' . h($dataRows->approved_users->name ?? '-') . '</b><br>(<i>' . $dataRows->approved->format('d-m-Y') . '</i>)';
$dataCreated = $dataRows->created == null ? ' - ' : '<b>' . h($dataRows->created_user->name ?? '-') . '</b><br>(<i>' . $dataRows->created->format('d-m-Y') . '</i>)';
$statusKnowing = $dataRows->status_knowing == 'Y' ? '<i class="fas fa-check text-success"></i> ' : '<i class="fas fa-times text-danger"></i> ';
$dataKnowing = $dataRows->knowing == null ? ' - ' : $statusKnowing . '<br><b>' . h($dataRows->knowing_user->name ?? '-') . '</b><br>(<i>' . $dataRows->knowing->format('d-m-Y') . '</i>)';
?>
<style>
    #tblShiftView thead th { background: #f0f0f0; text-align: center; white-space: nowrap; padding: 4px 2px; font-size: 12px; }
    #tblShiftView td { padding: 3px 2px; font-size: 12px; }

    /* ====== UKURAN KOLOM NAMA USER (kolom kiri) ====== */
    #tblShiftView th:first-child, #tblShiftView td:first-child { position: sticky; left: 0; background: #fff; z-index: 1; min-width: 140px; text-align: left; padding-left: 6px; }
    #tblShiftView thead th:first-child { background: #f0f0f0; }

    /* ====== LEBAR KOLOM SHIFT (kecilkan / besarkan di sini) ====== */
    #tblShiftView th:not(:first-child), #tblShiftView td:not(:first-child) { width: 45px; min-width: 45px; max-width: 45px; }

    #tblShiftView .weekend { background: #fff3f3 !important; }
</style>
<div class="modal-dialog modal-xl" role="document">
    <div class="modal-content">
        <div class="modal-header">
            <h4 class="modal-title">JADWAL SHIFT</h4>
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
        </div>
        <div class="modal-body">
            <h3 class="text-center"><strong>Jadwal Shift</strong></h3>
            <h3 class="text-center"><strong><?= h($dataRows->start_date ? $dataRows->start_date->format('d M Y') : '-') ?> s/d <?= h($dataRows->end_date ? $dataRows->end_date->format('d M Y') : '-') ?></strong></h3>
            <br>
            <div class="row m-b-5">
                <div class="col-2 col-sm-2">
                    <b>Devisi</b>
                </div>
                <div class="col-4 col-sm-4">: <i><?= h($dataRows->devision) ?></i></div>
                <div class="col-2 col-sm-2">
                    <b>Tanggal</b>
                </div>
                <div class="col-4 col-sm-4">: <i><?= $dataRows->start_date ? $dataRows->start_date->format('d M Y') : '-' ?> s/d <?= $dataRows->end_date ? $dataRows->end_date->format('d M Y') : '-' ?></i></div>
            </div>
            <br>
            <div class="table-responsive">
                <table class="table table-bordered table-sm" id="tblShiftView">
                    <thead>
                        <tr>
                            <th>Nama User</th>
                            <?php foreach ($dates as $d) : ?>
                                <th<?= ($d->format('w') == 0) ? ' class="weekend"' : '' ?>>
                                    <?= $dayNames[(int)$d->format('w')] ?><br><small><?= $d->format('d-m') ?></small>
                                </th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($users)) : ?>
                            <tr><td colspan="<?= count($dates) + 1 ?>" class="text-center">Tidak ada data shift</td></tr>
                        <?php else : ?>
                            <?php foreach ($users as $userId => $userName) : ?>
                                <tr>
                                    <td><?= h($userName) ?></td>
                                    <?php foreach ($dates as $d) : ?>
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
            <?php if (!empty($shiftOptions)) : ?>
                <small class="text-muted d-block mb-3">
                    Keterangan:
                    <?php foreach ($shiftOptions as $code => $label) : ?>
                        <b><?= h($code) ?></b> = <?= h($label) ?>&nbsp;&nbsp;
                    <?php endforeach; ?>
                </small>
            <?php endif; ?>

            <?php if (!empty($dataRows->approved_description)) : ?>
            <div class="row m-b-5">
                <div class="col-2 col-sm-3">
                    <b>Catatan Approve</b>
                </div>
                <div class="col-2 col-sm-2">:</div>
            </div>
            <div class="row m-b-5">
                <div class="col-12 col-sm-12">
                    <?= h($dataRows->approved_description) ?>
                </div>
            </div>
            <?php endif; ?>
            <?php if (!empty($dataRows->knowing_description)) : ?>
            <div class="row m-b-5">
                <div class="col-2 col-sm-3">
                    <b>Catatan Mengetahui</b>
                </div>
                <div class="col-2 col-sm-2">:</div>
            </div>
            <div class="row m-b-5">
                <div class="col-12 col-sm-12">
                    <?= h($dataRows->knowing_description) ?>
                </div>
            </div>
            <?php endif; ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr class="text-center">
                            <th width="50%">Dibuat</th>
                            <th width="50%">Mengetahui</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td align="center"><?= $dataCreated ?></td>
                            <td align="center"><?= $dataKnowing ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>