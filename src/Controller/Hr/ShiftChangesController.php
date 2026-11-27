<?php
declare(strict_types=1);

namespace App\Controller\Hr;

use App\Controller\AppController;
use Cake\Http\CallbackStream;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ShiftChangesController extends AppController
{
    public function beforeFilter(\Cake\Event\EventInterface $event)
    {
        // DashedRoute converts add-headunit to camelCase; keep the module's
        // underscore action name for dispatch and its permission check.
        if (\Cake\Utility\Inflector::underscore((string)$this->request->getParam('action')) === 'add_headunit') {
            $this->setRequest($this->request->withParam('action', 'add_headunit'));
        }
        parent::beforeFilter($event);
    }

    public function initialize(): void
    {
        parent::initialize();
        $this->loadModel('ShiftChanges');
        $this->loadModel('Users');
        $this->loadModel('ShiftRealizations');
        $this->loadModel('ShiftHistories');
    }

    public function index()
    {
        $session = $this->getRequest()->getSession();
        $auth = $session->read('Auth');
        $currentUserId = (int)($auth['id'] ?? 0);
        $rules = $this->Krs->_rule((string)($auth['rules'] ?? ''));
        $shiftRules = $rules['shiftchanges'] ?? [];
        $filterCode = trim((string)$this->request->getQuery('filterCode', ''));
        $filterUser = $this->request->getQuery('filterUser');
        $filterDate = $this->request->getQuery('filterDate');
        $conditions = [];
        if ($filterCode !== '') $conditions['ShiftChanges.code LIKE'] = '%' . $filterCode . '%';
        if ($filterUser !== null && $filterUser !== '') $conditions['ShiftChanges.is_create'] = (int)$filterUser;
        if (!empty($filterDate)) $conditions['ShiftChanges.requester_date'] = preg_match('/^\d{2}-\d{2}-\d{4}$/', $filterDate) ? $this->Krs->dateTo($filterDate) : $filterDate;
        $query = $this->ShiftChanges->find('all', [
            'contain' => ['Requester', 'Requested', 'Pembuat', 'RequestedApprove', 'Menyetujui', 'Mengetahui'],
            'order' => ['ShiftChanges.created' => 'DESC'],
        ])->where($conditions);
        // Follow the HR modules: kepala unit sees the requests from users in
        // their user_team; full-access users see all requests.
        if (($shiftRules['viewAll'] ?? 0) != 1) {
            $requestedView = ($shiftRules['viewRequested'] ?? 0) == 1;
            if (($shiftRules['viewDevision'] ?? 0) == 1) {
                $teamIds = array_filter(array_map('trim', explode(',', (string)($auth['user_team'] ?? ''))));
                $teamIds[] = (string)$currentUserId;
                $scope = ['ShiftChanges.is_create IN' => array_values(array_unique($teamIds))];
                if ($requestedView) $query->where(['OR' => [$scope, 'ShiftChanges.requested_id' => $currentUserId]]); else $query->where($scope);
            } else {
                if ($requestedView) $query->where(['OR' => ['ShiftChanges.is_create' => $currentUserId, 'ShiftChanges.requested_id' => $currentUserId]]);
                else $query->where(['ShiftChanges.is_create' => $currentUserId]);
            }
        }
        $shiftChanges = $this->paginate($query, ['limit' => 15]);
        $creatorIds = $this->ShiftChanges->find()->select(['is_create'])->distinct(['is_create']);
        $requestedIds = $this->ShiftChanges->find()->select(['requested_id'])->distinct(['requested_id']);
        $creatorUsers = $this->Users->find('list', ['keyField' => 'id', 'valueField' => 'name', 'order' => ['name' => 'ASC']])->where([
            'OR' => [
                ['Users.id IN' => $creatorIds],
                ['Users.id IN' => $requestedIds],
            ],
        ]);
        $this->set(compact('shiftChanges', 'creatorUsers', 'filterCode', 'filterUser', 'filterDate'));
    }

    /** Export the currently filtered shift-change list to Excel. */
    public function export()
    {
        $session = $this->getRequest()->getSession();
        $auth = $session->read('Auth');
        $currentUserId = (int)($auth['id'] ?? 0);
        $rules = $this->Krs->_rule((string)($auth['rules'] ?? ''));
        $shiftRules = $rules['shiftchanges'] ?? [];
        if (($shiftRules['excel'] ?? 0) != 1) {
            $this->Flash->error('Anda tidak berwenang melakukan export Tukar Jaga.');
            return $this->redirect(['action' => 'index']);
        }
        $filterCode = trim((string)$this->request->getQuery('filterCode', ''));
        $filterUser = $this->request->getQuery('filterUser');
        $filterDate = $this->request->getQuery('filterDate');
        $conditions = [];
        if ($filterCode !== '') $conditions['ShiftChanges.code LIKE'] = '%' . $filterCode . '%';
        if ($filterUser !== null && $filterUser !== '') $conditions['ShiftChanges.is_create'] = (int)$filterUser;
        if (!empty($filterDate)) $conditions['ShiftChanges.requester_date'] = preg_match('/^\d{2}-\d{2}-\d{4}$/', $filterDate) ? $this->Krs->dateTo($filterDate) : $filterDate;
        $query = $this->ShiftChanges->find('all', ['contain' => ['Requester', 'Requested', 'Pembuat', 'RequestedApprove', 'Menyetujui', 'Mengetahui'], 'order' => ['ShiftChanges.created' => 'DESC']])->where($conditions);
        if (($shiftRules['viewAll'] ?? 0) != 1) {
            $requestedView = ($shiftRules['viewRequested'] ?? 0) == 1;
            if (($shiftRules['viewDevision'] ?? 0) == 1) {
                $teamIds = array_filter(array_map('trim', explode(',', (string)($auth['user_team'] ?? ''))));
                $teamIds[] = (string)$currentUserId;
                $scope = ['ShiftChanges.is_create IN' => array_values(array_unique($teamIds))];
                if ($requestedView) $query->where(['OR' => [$scope, 'ShiftChanges.requested_id' => $currentUserId]]); else $query->where($scope);
            } else {
                if ($requestedView) $query->where(['OR' => ['ShiftChanges.is_create' => $currentUserId, 'ShiftChanges.requested_id' => $currentUserId]]);
                else $query->where(['ShiftChanges.is_create' => $currentUserId]);
            }
        }
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet()->setTitle('Tukar Jaga');
        $headers = ['No', 'Nomor Dokumen', 'Yang Meminta', 'Yang Diminta', 'Tanggal', 'Pertukaran Shift', 'Menyetujui', 'Mengetahui', 'Dibatalkan'];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:I1')->getFont()->setBold(true);
        $sheet->getStyle('A1:I1')->getAlignment()->setHorizontal('center');
        $rowNumber = 2; $no = 1;
        foreach ($query->all() as $row) {
            $approval = $row->approved ? (($row->menyetujui->name ?? '-') . ' (' . $row->approved->format('d-m-Y') . ')') : '-';
            $knowing = $row->knowing ? (($row->mengetahui->name ?? '-') . ' (' . $row->knowing->format('d-m-Y') . ')') : '-';
            $cancelled = (int)$row->is_cancel === 1 ? ((string)$row->cancel_reason ?: 'Ya') : '-';
            $sheet->fromArray([$no++, (string)$row->code, (string)($row->requester->name ?? '-') . ' (' . ($row->requester_date ? $row->requester_date->format('d-m-Y') : '-') . ')', (string)($row->requested->name ?? '-') . ' (' . ($row->requested_date ? $row->requested_date->format('d-m-Y') : '-') . ')', $row->requester_date ? $row->requester_date->format('d-m-Y') : '-', (string)$row->requester_shift . ' menjadi ' . (string)$row->requester_shift_to . ' | ' . (string)$row->requested_shift . ' menjadi ' . (string)$row->requested_shift_to, $approval, $knowing, $cancelled], null, 'A' . $rowNumber++);
        }
        foreach (range('A', 'I') as $column) $sheet->getColumnDimension($column)->setAutoSize(true);
        $writer = new Xlsx($spreadsheet);
        $stream = new CallbackStream(function () use ($writer) { $writer->save('php://output'); });
        return $this->response->withType('xlsx')->withHeader('Content-Disposition', 'attachment;filename="Tukar_Jaga-' . date('Ymd-His') . '.xlsx"')->withBody($stream);
    }

    /** Backward-compatible download action used by the export dropdown. */
    public function excel()
    {
        return $this->export();
    }

    public function add()
    {
        $shiftChange = $this->ShiftChanges->newEmptyEntity();
        $currentUserId = $this->getCurrentUserId();
        $currentUser = $currentUserId ? $this->Users->get($currentUserId) : null;
        $months = [1=>'Januari', 2=>'Februari', 3=>'Maret', 4=>'April', 5=>'Mei', 6=>'Juni', 7=>'Juli', 8=>'Agustus', 9=>'September', 10=>'Oktober', 11=>'November', 12=>'Desember'];
        [$cutoffStart] = $this->cutoffRange();
        $noteMonth = $months[(int)$cutoffStart->format('n')];
        $noteCount = $this->countCutoffChanges($currentUserId);
        $last = $this->ShiftChanges->find()->select(['id'])->order(['id' => 'DESC'])->first();
        $nextSequence = $last ? ((int)$last->id + 1) : 1;
        $previewNumber = str_pad((string)$nextSequence, 5, '0', STR_PAD_LEFT) . '/TUKARJAGA/HRD-GA/' . date('m/Y');
        if ($this->request->is('post')) {
            $data = $this->request->getData();
            $data['is_create'] = $currentUserId;
            $data['created_by'] = $currentUserId;
            $data['devision'] = $currentUser->devision ?? null;
            $last = $this->ShiftChanges->find()->select(['id'])->order(['id' => 'DESC'])->first();
            $sequence = $last ? ((int)$last->id + 1) : 1;
            $data['code'] = str_pad((string)$sequence, 5, '0', STR_PAD_LEFT) . '/TUKARJAGA/HRD-GA/' . date('m/Y');
            foreach (['requester_date', 'requested_date'] as $field) {
                if (!empty($data[$field])) {
                    $data[$field] = $this->Krs->dateTo($data[$field]);
                }
            }
            // Head-unit requests store only the shift code; the time range is
            // resolved later when the approved change is applied to the roster.
            foreach (['requester_shift', 'requester_shift_to', 'requested_shift', 'requested_shift_to'] as $field) {
                if (isset($data[$field]) && is_string($data[$field])) {
                    $data[$field] = trim(explode('^', $data[$field], 2)[0]);
                }
            }
            $maxPerCutoff = 5;
            $today = new \DateTimeImmutable('today');
            $requesterDate = !empty($data['requester_date']) ? \DateTimeImmutable::createFromFormat('Y-m-d', (string)$data['requester_date']) : false;
            if (!$requesterDate || $requesterDate < $today) {
                $this->Flash->error('Tanggal requester tidak boleh lebih kecil dari hari ini.');
                return $this->redirect(['action' => 'add']);
            }
            if ($this->countCutoffChanges($currentUserId, $data['requester_date']) >= $maxPerCutoff) {
                $this->Flash->error('Anda sudah melakukan tukar jaga 5 kali pada periode cut-off tanggal tersebut.');
                return $this->redirect(['action' => 'add']);
            }
            $requestedId = (int)($data['requested_id'] ?? 0);
            if ($requestedId && $this->countCutoffChanges($requestedId, $data['requester_date']) >= $maxPerCutoff) {
                $this->Flash->error('Pegawai yang diminta sudah melakukan tukar jaga 5 kali pada periode cut-off tanggal tersebut.');
                return $this->redirect(['action' => 'add']);
            }
            $shiftChange = $this->ShiftChanges->patchEntity($shiftChange, $data);
            if ($this->ShiftChanges->save($shiftChange)) {
                $this->Flash->success('Data tukar jaga berhasil disimpan.');
                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error('Data gagal disimpan. Silakan periksa kembali isian.');
        }
        $users = $this->Users->find('list', [
            'keyField' => 'id',
            'valueField' => 'name',
            'limit' => 500,
            'order' => ['Users.name' => 'ASC'],
        ]);
        $this->set(compact('shiftChange', 'users', 'previewNumber', 'currentUserId', 'noteMonth', 'noteCount'));
    }

    public function add_headunit()
    {
        $shiftChange = $this->ShiftChanges->newEmptyEntity();
        $currentUserId = $this->getCurrentUserId();
        $currentUser = $currentUserId ? $this->Users->get($currentUserId) : null;
        $teamIds = array_values(array_unique(array_filter(array_map('intval', explode(',', (string)($currentUser->user_team ?? ''))), static function ($id) { return $id > 0; })));
        $teamConditions = $teamIds ? ['Users.id IN' => $teamIds] : ['Users.id' => 0];
        $months = [1=>'Januari', 2=>'Februari', 3=>'Maret', 4=>'April', 5=>'Mei', 6=>'Juni', 7=>'Juli', 8=>'Agustus', 9=>'September', 10=>'Oktober', 11=>'November', 12=>'Desember'];
        [$cutoffStart] = $this->cutoffRange();
        $noteMonth = $months[(int)$cutoffStart->format('n')];
        $noteCount = $this->countCutoffChanges($currentUserId);
        $last = $this->ShiftChanges->find()->select(['id'])->order(['id' => 'DESC'])->first();
        $nextSequence = $last ? ((int)$last->id + 1) : 1;
        $previewNumber = str_pad((string)$nextSequence, 5, '0', STR_PAD_LEFT) . '/TUKARJAGA/HRD-GA/' . date('m/Y');
        if ($this->request->is('post')) {
            $data = $this->request->getData();
            $requesterId = (int)($data['is_create'] ?? 0);
            $requester = $this->Users->find()->where($teamConditions)->where(['Users.id' => $requesterId])->first();
            $requested = $this->Users->find()->where($teamConditions)->where(['Users.id' => (int)($data['requested_id'] ?? 0)])->first();
            if (!$requester || !$requested || $requesterId === (int)$requested->id) {
                $this->Flash->error('Pilih dua pegawai yang berbeda dari anggota tim Anda untuk tukar jaga.');
                return $this->redirect(['action' => 'add_headunit']);
            }
            $data['is_create'] = $requesterId;
            $data['created_by'] = $currentUserId;
            $data['devision'] = $requester->devision;
            $data['devision_requested'] = $requested->devision;
            $last = $this->ShiftChanges->find()->select(['id'])->order(['id' => 'DESC'])->first();
            $sequence = $last ? ((int)$last->id + 1) : 1;
            $data['code'] = str_pad((string)$sequence, 5, '0', STR_PAD_LEFT) . '/TUKARJAGA/HRD-GA/' . date('m/Y');
            foreach (['requester_date', 'requested_date'] as $field) {
                if (!empty($data[$field])) {
                    $data[$field] = $this->Krs->dateTo($data[$field]);
                }
            }
            foreach (['requester_shift', 'requester_shift_to', 'requested_shift', 'requested_shift_to'] as $field) {
                if (isset($data[$field]) && is_string($data[$field])) {
                    $data[$field] = trim(explode('^', $data[$field], 2)[0]);
                }
            }
            $maxPerCutoff = 5;
            $today = new \DateTimeImmutable('today');
            $requesterDate = !empty($data['requester_date']) ? \DateTimeImmutable::createFromFormat('Y-m-d', (string)$data['requester_date']) : false;
            if (!$requesterDate || $requesterDate < $today) {
                $this->Flash->error('Tanggal requester tidak boleh lebih kecil dari hari ini.');
                return $this->redirect(['action' => 'add_headunit']);
            }
            $requestedDate = !empty($data['requested_date']) ? \DateTimeImmutable::createFromFormat('Y-m-d', (string)$data['requested_date']) : false;
            if (!$requestedDate || $requestedDate < $today) {
                $this->Flash->error('Tanggal pegawai yang diminta tidak boleh lebih kecil dari hari ini.');
                return $this->redirect(['action' => 'add_headunit']);
            }
            if ($this->countCutoffChanges($requesterId, $data['requester_date']) >= $maxPerCutoff) {
                $this->Flash->error('Anda sudah melakukan tukar jaga 5 kali pada periode cut-off tanggal tersebut.');
                return $this->redirect(['action' => 'add_headunit']);
            }
            $requestedId = (int)($data['requested_id'] ?? 0);
            if ($requestedId && $this->countCutoffChanges($requestedId, $data['requested_date']) >= $maxPerCutoff) {
                $this->Flash->error('Pegawai yang diminta sudah melakukan tukar jaga 5 kali pada periode cut-off tanggal tersebut.');
                return $this->redirect(['action' => 'add_headunit']);
            }
            $data['status_approve'] = 'Y';
            $data['is_approve'] = $currentUserId;
            $data['approved'] = new \Cake\I18n\FrozenTime();
            $shiftChange = $this->ShiftChanges->patchEntity($shiftChange, $data);
            if ($this->ShiftChanges->save($shiftChange)) {
                $this->Flash->success('Data tukar jaga berhasil disimpan.');
                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error('Data gagal disimpan. Silakan periksa kembali isian.');
        }
        $users = $this->Users->find('list', [
            'keyField' => 'id',
            'valueField' => 'name',
            'order' => ['Users.name' => 'ASC'],
        ])->where($teamConditions);
        $userDetails = [];
        foreach ($this->Users->find()->select(['id', 'devision'])->where($teamConditions)->all() as $user) {
            $userDetails[$user->id] = (string)$user->devision;
        }
        $this->set(compact('shiftChange', 'users', 'userDetails', 'previewNumber', 'currentUserId', 'noteMonth', 'noteCount'));
    }

    private function cutoffRange(?string $refDate = null): array
    {
        $reference = $refDate ? new \DateTimeImmutable($refDate) : new \DateTimeImmutable('today');
        if ((int)$reference->format('d') >= 11) {
            $start = $reference->setDate((int)$reference->format('Y'), (int)$reference->format('m'), 11)->setTime(0, 0, 0);
            $end = $start->modify('+1 month')->setDate((int)$start->modify('+1 month')->format('Y'), (int)$start->modify('+1 month')->format('m'), 10)->setTime(23, 59, 59);
        } else {
            $end = $reference->setDate((int)$reference->format('Y'), (int)$reference->format('m'), 10)->setTime(23, 59, 59);
            $start = $end->modify('-1 month')->setDate((int)$end->modify('-1 month')->format('Y'), (int)$end->modify('-1 month')->format('m'), 11)->setTime(0, 0, 0);
        }
        return [$start, $end];
    }

    private function countCutoffChanges(int $userId, ?string $refDate = null): int
    {
        [$start, $end] = $this->cutoffRange($refDate);
        return $this->ShiftChanges->find()->where([
            'OR' => [
                'ShiftChanges.is_create' => $userId,
                'ShiftChanges.requested_id' => $userId,
            ],
            'ShiftChanges.requester_date >=' => $start->format('Y-m-d'),
            'ShiftChanges.requester_date <=' => $end->format('Y-m-d'),
            'AND' => [
                'OR' => [
                    'ShiftChanges.is_cancel IS' => null,
                    'ShiftChanges.is_cancel' => 0,
                ],
            ],
        ])->count();
    }

    public function view($id = null)
    {
        $shiftChange = $this->ShiftChanges->get($id, ['contain' => ['Requester', 'Requested', 'Menyetujui', 'Mengetahui']]);
        $this->set(compact('shiftChange'));
    }

    public function requestedApprove($id = null)
    {
        $row = $this->ShiftChanges->get($id);
        $auth = $this->getRequest()->getSession()->read('Auth');
        $rules = $this->Krs->_rule((string)($auth['rules'] ?? ''));
        if (($rules['shiftchanges']['requestedApprove'] ?? 0) != 1 || (int)$row->requested_id !== $this->getCurrentUserId() || (int)$row->is_cancel === 1) {
            $this->Flash->error('Anda tidak berwenang menyetujui tukar jaga ini.');
            return $this->redirect(['action' => 'index']);
        }
        if ($this->request->is(['post', 'put', 'patch'])) {
            $data = $this->request->getData();
            $row->is_requested_approve = $this->getCurrentUserId();
            $row->status_requested_approve = (($data['status_requested_approve'] ?? 'N') === 'Y') ? 'Y' : 'N';
            $row->requested_approved = new \Cake\I18n\FrozenTime();
            if ($this->ShiftChanges->save($row)) $this->Flash->success('Persetujuan pegawai yang diminta berhasil disimpan.');
            return $this->redirect(['action' => 'index']);
        }
        $this->set('shiftChange', $row);
    }
    public function approve($id = null)
    {
        $row = $this->ShiftChanges->get($id, ['contain' => ['Requester', 'Requested', 'Menyetujui', 'Mengetahui']]);
        if (!$this->canProcessApproval($row, 'approve')) {
            $this->Flash->error('Anda tidak berwenang menyetujui tukar jaga ini.');
            return $this->redirect(['action' => 'index']);
        }
        if ($this->request->is(['post', 'put', 'patch'])) {
            $data = $this->request->getData();
            $data['is_approve'] = $this->getCurrentUserId();
            $data['approved'] = new \Cake\I18n\FrozenTime();
            if ($this->ShiftChanges->save($this->ShiftChanges->patchEntity($row, $data))) { $this->Flash->success('Tukar jaga berhasil disetujui.'); return $this->redirect(['action' => 'index']); }
        }
        $this->set('shiftChange', $row);
    }

    public function knowing($id = null)
    {
        $row = $this->ShiftChanges->get($id, ['contain' => ['Requester', 'Requested', 'Menyetujui', 'Mengetahui']]);
        if (!$this->canProcessApproval($row, 'knowing')) {
            $this->Flash->error('Anda tidak berwenang mengetahui tukar jaga ini.');
            return $this->redirect(['action' => 'index']);
        }
        if ($row->status_approve !== 'Y') {
            $this->Flash->error('Tukar jaga belum disetujui, belum bisa diketahui.');
            return $this->redirect(['action' => 'index']);
        }
        if ($this->request->is(['post', 'put', 'patch'])) {
            $data = $this->request->getData();
            $userId = $this->getCurrentUserId();
            $data['is_knowing'] = $userId;
            $data['knowing'] = new \Cake\I18n\FrozenTime();
            $connection = $this->ShiftChanges->getConnection();
            try {
                $connection->transactional(function () use ($row, $data, $userId) {
                    $lineSpecs = [
                        ['user' => (int)$row->is_create, 'date' => $row->requester_date, 'new' => $row->requester_shift_to],
                        ['user' => (int)$row->requested_id, 'date' => $row->requested_date, 'new' => $row->requested_shift_to],
                    ];
                    foreach ($lineSpecs as $spec) {
                        $line = $this->ShiftRealizations->find()->where([
                            'user_id' => $spec['user'], 'date' => $spec['date'], 'is_active' => 'Y',
                        ])->first();
                        if (!$line) {
                            throw new \RuntimeException('Jadwal shift tidak ditemukan untuk proses tukar jaga.');
                        }
                        // A combined code (PS/SM/MP) occupies one line per
                        // component in shift realizations. Reuse the existing line
                        // for the first component and insert the rest.
                        $newCode = strtoupper(trim((string)$spec['new']));
                        $newFront = trim(explode('^', $newCode, 2)[0]);
                        $parts = in_array($newFront, ['PS', 'PM', 'SM', 'MP'], true) ? str_split($newFront) : [$newCode];
                        $oldLine = clone $line;
                        foreach ($parts as $index => $part) {
                            [$timeInNew, $timeOutNew] = $this->shiftTimesFor($part, $line->user_id);
                            if ($index === 0) {
                                $target = $line;
                            } else {
                                $target = $this->ShiftRealizations->newEntity([
                                    'shift_id' => $line->shift_id, 'user_id' => $line->user_id,
                                    'devision' => $line->devision, 'date' => $line->date,
                                    'is_active' => 'Y', 'is_create' => $userId,
                                    'is_log' => 'Tukar Jaga #' . $row->id,
                                ]);
                            }
                            $history = $this->ShiftHistories->newEntity([
                                'shift_id' => $line->shift_id, 'shift_realization_id' => $index === 0 ? $line->id : null,
                                'shift_change_id' => $row->id, 'user_id' => $line->user_id,
                                'date_old' => $index === 0 ? $line->date : null, 'date_new' => $line->date,
                                'shift_old' => $index === 0 ? $line->shift : null, 'shift_new' => $part,
                                'time_in_old' => $index === 0 ? $line->time_in : null, 'time_out_old' => $index === 0 ? $line->time_out : null,
                                'time_in_new' => $timeInNew, 'time_out_new' => $timeOutNew,
                                'status' => 'tukar jaga', 'is_create' => $userId, 'is_log' => 'Tukar Jaga #' . $row->id,
                            ]);
                            $target->shift = $part; $target->time_in = $timeInNew; $target->time_out = $timeOutNew; $target->is_update = $userId;
                            $this->ShiftRealizations->saveOrFail($target);
                            if ($index > 0) $history->shift_realization_id = $target->id;
                            $this->ShiftHistories->saveOrFail($history);
                        }
                    }
                    $this->ShiftChanges->saveOrFail($this->ShiftChanges->patchEntity($row, $data));
                });
                $this->Flash->success('Tukar jaga berhasil diketahui dan jadwal berhasil diperbarui.');
                return $this->redirect(['action' => 'index']);
            } catch (\Throwable $e) {
                $this->Flash->error($e->getMessage());
            }
        }
        $this->set('shiftChange', $row);
    }

    public function cancel($id = null)
    {
        $row = $this->ShiftChanges->get($id);
        $userId = $this->getCurrentUserId();
        $auth = $this->getRequest()->getSession()->read('Auth');
        $rules = $this->Krs->_rule((string)($auth['rules'] ?? ''));
        if (($rules['shiftchanges']['cancel'] ?? 0) != 1) {
            $this->Flash->error('Anda tidak berwenang membatalkan tukar jaga ini.');
            return $this->redirect(['action' => 'index']);
        }
        if ((int)$row->is_cancel === 1) {
            $this->Flash->error('Tukar jaga ini sudah dibatalkan.');
            return $this->redirect(['action' => 'index']);
        }
        $cancelReason = trim((string)$this->request->getData('cancel_reason'));
        if ($this->request->is(['post', 'put', 'patch']) && $cancelReason === '') {
            $this->Flash->error('Alasan pembatalan wajib diisi.');
            return $this->redirect(['action' => 'index']);
        }
        try {
            $this->ShiftChanges->getConnection()->transactional(function () use ($row, $userId, $cancelReason) {
                if ($row->status_knowing === 'Y') {
                    $specs = [
                        ['user' => (int)$row->is_create, 'date' => $row->requester_date, 'old' => $row->requester_shift, 'new' => $row->requester_shift_to],
                        ['user' => (int)$row->requested_id, 'date' => $row->requested_date, 'old' => $row->requested_shift, 'new' => $row->requested_shift_to],
                    ];
                    foreach ($specs as $spec) {
                        $lines = $this->ShiftRealizations->find()->where(['user_id' => $spec['user'], 'date' => $spec['date'], 'is_active' => 'Y'])->orderAsc('id')->all()->toArray();
                        $line = $lines[0] ?? null;
                        if (!$line) {
                            throw new \RuntimeException('Jadwal hasil tukar jaga tidak ditemukan.');
                        }
                        [$inOld, $outOld] = [$line->time_in, $line->time_out];
                        [$inNew, $outNew] = $this->shiftTimesFor((string)$spec['old'], (int)$line->user_id);
                        $history = $this->ShiftHistories->newEntity([
                            'shift_id' => $line->shift_id, 'shift_realization_id' => $line->id, 'shift_change_id' => $row->id,
                            'user_id' => $line->user_id, 'date_old' => $line->date, 'date_new' => $line->date,
                            'shift_old' => $line->shift, 'shift_new' => $spec['old'], 'time_in_old' => $inOld, 'time_out_old' => $outOld,
                            'time_in_new' => $inNew, 'time_out_new' => $outNew, 'status' => 'batal tukar jaga', 'is_create' => $userId,
                            'is_log' => 'Pembatalan Tukar Jaga #' . $row->id,
                        ]);
                        $this->ShiftHistories->saveOrFail($history);
                        $line->shift = $spec['old']; $line->time_in = $inNew; $line->time_out = $outNew;
                        $line->is_update = $userId;
                        $this->ShiftRealizations->saveOrFail($line);
                        // Combined shifts created by the exchange occupy extra
                        // rows; remove those rows when the exchange is cancelled.
                        foreach (array_slice($lines, 1) as $extra) {
                            $this->ShiftRealizations->deleteOrFail($extra);
                        }
                    }
                }
                $row->is_cancel = 1; $row->canceled = new \Cake\I18n\FrozenTime();
                $row->cancel_reason = $cancelReason; $row->is_update = $userId;
                $this->ShiftChanges->saveOrFail($row);
            });
            $this->Flash->success('Tukar jaga berhasil dibatalkan.');
        } catch (\Throwable $e) {
            $this->Flash->error($e->getMessage());
        }
        return $this->redirect(['action' => 'index']);
    }

    public function usersByDevision()
    {
        $this->request->allowMethod(['get']);
        $devision = (string)$this->request->getQuery('devision');
        $date = (string)$this->request->getQuery('date');
        if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $date)) $date = $this->Krs->dateTo($date);
        $lineQuery = $this->ShiftRealizations->find()->select(['user_id'])->where(['date' => $date, 'is_active' => 'Y']);
        $conditions = ['id IN' => $lineQuery];
        if ($devision !== '') $conditions['devision'] = $devision;
        $users = $this->Users->find()->select(['id', 'name', 'devision'])->where($conditions)->order(['name' => 'ASC'])->all();
        $result = [];
        foreach ($users as $user) $result[(string)$user->id] = ['name' => (string)$user->name, 'devision' => (string)($user->devision ?? '')];
        return $this->response->withType('application/json')->withStringBody(json_encode($result));
    }

    public function countCutoffChangesByUser()
    {
        $this->request->allowMethod(['get']);
        $userId = (int)$this->request->getQuery('user_id');
        $date = (string)$this->request->getQuery('date');
        if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $date)) $date = $this->Krs->dateTo($date);
        [$start] = $this->cutoffRange($date ?: null);
        $months = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        return $this->response->withType('application/json')->withStringBody(json_encode([
            'month' => $months[(int)$start->format('n')],
            'count' => $userId > 0 ? $this->countCutoffChanges($userId, $date ?: null) : 0,
        ]));
    }

    public function getShiftLine()
    {
        $this->request->allowMethod(['get']);
        $userId = (int)$this->request->getQuery('user_id');
        $date = (string)$this->request->getQuery('date');
        if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $date)) $date = $this->Krs->dateTo($date);
        $line = $this->ShiftRealizations->find()->select(['shift'])->where(['user_id' => $userId, 'date' => $date, 'is_active' => 'Y'])->first();
        return $this->response->withType('application/json')->withStringBody(json_encode(['shift' => $line ? $line->shift : '']));
    }

    /** Return the shift choices assigned to a division, with the standard
     * Krs shift list as fallback for divisions without a specific mapping.
     */
    public function shiftOptionsByDevision()
    {
        $this->request->allowMethod(['get']);
        $devision = strtoupper(trim((string)$this->request->getQuery('devision', '')));
        $setByDevision = [
            'CLEANING SERVICE' => 'shift1',
            'SECURITY' => 'shift1',
            'PARKIR' => 'shift1',
            'LAUNDRY' => 'shift1',
            'DRIVER' => 'shift1',
            'GIZI' => 'shift2',
        ];
        $krs = $this->createView()->loadHelper('Krs');
        $method = $setByDevision[$devision] ?? 'shift';
        $options = $krs->{$method}();
        return $this->response->withType('application/json')->withStringBody(json_encode($options));
    }

    /**
     * HR approval is available only to users with the matching rule and to
     * the kepala unit (the user whose user_team contains the requester).
     */
    private function canProcessApproval($row, string $action): bool
    {
        if ((int)$row->is_cancel === 1) {
            return false;
        }
        $auth = $this->getRequest()->getSession()->read('Auth');
        $userId = (int)($auth['id'] ?? 0);
        $rules = $this->Krs->_rule((string)($auth['rules'] ?? ''));
        $rule = $rules['shiftchanges'] ?? [];
        if ($userId <= 0 || ($rule[$action] ?? 0) != 1) {
            return false;
        }
        if (($rule['viewAll'] ?? 0) == 1) {
            return true;
        }
        if (($rule['viewDevision'] ?? 0) != 1) {
            return (int)$row->is_create === $userId;
        }
        $team = array_filter(array_map('trim', explode(',', (string)($auth['user_team'] ?? ''))));
        return in_array((string)$row->is_create, $team, true) || (int)$row->is_create === $userId;
    }

    private function shiftTimesFor(string $code, int $userId): array
    {
        $user = $this->Users->find()->select(['id', 'devision'])->where(['id' => $userId])->first();
        $devision = strtoupper(trim((string)($user->devision ?? '')));
        $sets = in_array($devision, ['CLEANING SERVICE', 'SECURITY', 'PARKIR', 'LAUNDRY', 'DRIVER'], true)
            ? [
                'P^07.00^15.00', 'S^15.00^23.00', 'M^23.00^07.00',
                'PS^07.00^23.00', 'SM^15.00^07.00', 'MP^23.00^15.00',
                'P9^09.00^17.00', 'P11^11.00^19.00', 'OFF', 'P4^08.00^16.00',
                'S7^12.00^21.00', 'LM',
            ]
            : (strtoupper($devision) === 'GIZI'
                ? ['P^05.00^13.00', 'S^13.00^21.00', 'P8^08.00^16.00']
                : [
                    'P^07.00^14.00', 'S^14.00^21.00', 'M^21.00^07.00',
                    'PS^07.00^21.00', 'SM^14.00^07.00', 'MP^21.00^14.00',
                    'P9^09.00^16.00', 'S12^12.00^19.00', 'OFF', 'LM',
                ]);
        foreach ($sets as $key) {
                if ($key === $code || str_starts_with($key, $code . '^')) {
                    $parts = explode('^', $key);
                    return [$parts[1] ?? null, $parts[2] ?? null];
                }
        }
        return [null, null];
    }
}
