<?php
declare(strict_types=1);

namespace App\Controller\Hr;
use App\Controller\AppController;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\IOFactory;


/**
 * Shifts Controller
 *
 * @property \App\Model\Table\ShiftsTable $Shifts
 * @method \App\Model\Entity\Shift[]|\Cake\Datasource\ResultSetInterface paginate($object = null, array $settings = [])
 */
class ShiftsController extends AppController
{
    public function initialize(): void
    {
        parent::initialize();
        $this->loadModel('Users');
        $this->loadModel('ShiftLines');
    }
    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */
    public function index()
    {
        $query = $this->Shifts->find()
            ->where(['Shifts.is_active' => 'Y'])
            ->order(['Shifts.id' => 'DESC'])
            ->contain(['KnowingUsers', 'CreatedUsers']);
        $devision = $this->request->getQuery('filterDevision');
        if (!empty($devision)) {
            $query->where(['Shifts.devision' => $devision]);
        }
        $from = \DateTime::createFromFormat('d-m-Y', (string)$this->request->getQuery('filterDateFrom'));
        $end = \DateTime::createFromFormat('d-m-Y', (string)$this->request->getQuery('filterDateEnd'));
        if ($from) {
            $query->where(['Shifts.end_date >=' => $from->format('Y-m-d')]);
        }
        if ($end) {
            $query->where(['Shifts.start_date <=' => $end->format('Y-m-d')]);
        }
        $dataRows = $this->paginate($query);
        $this->set(compact('dataRows'));
    }

    /**
     * View method
     *
     * @param string|null $id Shift id.
     * @return \Cake\Http\Response|null|void Renders view
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view($id = null)
    {
        list($dataId, $dataUserId) = explode('^', $this->Krs->fDecode($id));
        $shift = $this->Shifts->get($dataId, [
            'contain' => ['KnowingUsers', 'CreatedUsers']
        ]);
        $lines = $this->Shifts->ShiftLines->find()
            ->contain(['Users'])
            ->where(['ShiftLines.shift_id' => $shift->id])
            ->all();
        $users = [];
        $matrix = [];
        foreach ($lines as $line) {
            $users[$line->user_id] = $line->user->name ?? ('User #' . $line->user_id);

            if ($line->date) {
                $matrix[$line->user_id][$line->date->format('Y-m-d')] = $line->shift;
            }
        }
        asort($users);
        $data = ['dataRows' => $shift, 'users' => $users, 'matrix' => $matrix];
        $this->set(compact('data'));
    }

    /**
     * Add method
     *
     * @return \Cake\Http\Response|null|void Redirects on successful add, renders view otherwise.
     */
    public function add()
    {
        $shift = $this->Shifts->newEmptyEntity();
        // user login (ganti sesuai cara proyek Anda mengambil user login)
        $isUser = $this->request->is('post') ? $this->request->getData('is_create') : $this->request->getAttribute('identity')->getIdentifier();
        // $me = $this->Users->get($isUser);
        // $ids = array_filter(array_map('trim', explode(',', (string)$me->user_team)));
        // $ids[] = $me->id;
        // $users = $this->Users->find()
        //     ->select(['id', 'name'])
        //     ->where(['Users.id IN' => array_unique($ids)])
        //     ->order(['Users.name' => 'ASC'])
        //     ->enableHydration(false)
        //     ->toArray();
        $usersByDevision = [];
        $allUsers = $this->Users->find()
            ->select(['id', 'name', 'devision'])
            ->where(['Users.devision IS NOT' => null, 'Users.devision !=' => ''])
            ->where(['Users.is_active' => 'Y']) // aktifkan kalau ada status user aktif
            ->order(['Users.name' => 'ASC'])
            ->enableHydration(false)
            ->toArray();
        foreach ($allUsers as $u) {
            $usersByDevision[strtoupper(trim($u['devision']))][] = ['id' => $u['id'], 'name' => $u['name']];
        }
        if ($this->request->is('post')) {
            $this->autoRender = false;
            $dataRow = $this->request->getData();
            $devKey = strtoupper(trim((string)($dataRow['devision'] ?? '')));
            $allowed = array_map('intval', array_column($usersByDevision[$devKey] ?? [], 'id'));    
            $result = ['status' => 'error', 'message' => 'Maaf data gagal disimpan, silakan masukkan data dengan benar!.'];
            $dateFrom = $dataRow['start_date'];
            $dateEnd = $dataRow['end_date'];
            $auditLog = $this->Krs->auditLog("Shifts", 'N', $isUser, "Shifts add");
            $dataAuditLog = ['is_log' => $auditLog];
            $dataDevision = ['devision' => $dataRow['devision']];
            $dataDateFrom = ['start_date' => $dateFrom];
            $dataDateEnd = ['end_date' => $dateEnd];
            $dataIsCreate = ['is_create' => $isUser];
            $shiftLine = array();
            $key = 0;
            foreach (($dataRow['lines'] ?? []) as $value) {
                $date = $value['date'] ?? '';
                $code = trim((string)($value['shift'] ?? ''));
                $okUser = in_array((int)($value['user_id'] ?? 0), $allowed, true);
                $okDate = $date >= $dateFrom && $date <= $dateEnd;
                if ($okUser && $okDate && $code !== '' && mb_strlen($code) <= 255) {
                    $parts = explode('^', $code);
                    $timeIn = !empty($parts[1]) ? str_replace('.', ':', trim($parts[1])) : null;
                    $timeOut = !empty($parts[2]) ? str_replace('.', ':', trim($parts[2])) : null;
                    $desc = mb_substr(trim((string)($value['description'] ?? '')), 0, 255);

                    $shiftLine['shift_lines'][$key]['shift_id'] = $shift->id;
                    $shiftLine['shift_lines'][$key]['user_id'] = $value['user_id'];
                    $shiftLine['shift_lines'][$key]['devision'] = $dataRow['devision'];
                    $shiftLine['shift_lines'][$key]['date'] = $date;
                    $shiftLine['shift_lines'][$key]['shift'] = trim($parts[0]);
                    $shiftLine['shift_lines'][$key]['time_in'] = $timeIn;
                    $shiftLine['shift_lines'][$key]['time_out'] = $timeOut;
                    $shiftLine['shift_lines'][$key]['description'] = ($desc !== '') ? $desc : null; 
                    $shiftLine['shift_lines'][$key]['is_create'] = $isUser;
                    $shiftLine['shift_lines'][$key]['is_log'] = $auditLog;
                    $key++;
                }
            }
            if (empty($shiftLine)) {
                $result['message'] = 'Data shift kosong';
                return $this->response->withType('application/json')->withStringBody(json_encode($result));
            }
            $shift = $this->Shifts->patchEntity($shift, array_merge($dataDevision, $dataDateFrom, $dataDateEnd, $dataIsCreate, $dataAuditLog, $shiftLine), ['associated' => ['ShiftLines']]);
            // debug($shift); die; 
            if ($this->Shifts->save($shift, ['associated' => ['ShiftLines']])) {
                $this->Flash->success(__('Terima kasih, Data berhasil disimpan.'));
                $result = ['status' => 'success'];
            } elseif (!empty($shift->id)) {
                $this->Shifts->ShiftLines->deleteAll(['shift_id' => $shift->id]);
                $this->Shifts->delete($shift);
            }
 
            return $this->response->withType('application/json')->withStringBody(json_encode($result));
        }
 
        $this->set(compact('shift', 'usersByDevision'));
    }
    /**
     * Edit method
     *
     * @param string|null $id Shift id.
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    // public function edit($id = null)
    // {
    //     $shift = $this->Shifts->find()->where(['Shifts.id' => $id, 'Shifts.is_active' => 'Y'])->firstOrFail();
 
    //     // user login (ganti sesuai cara proyek Anda mengambil user login)
    //     $isUser = $this->request->is(['post', 'put', 'patch']) ? $this->request->getData('is_create') : $this->request->getAttribute('identity')->getIdentifier();
    //     $me = $this->Users->get($isUser);
    //     $ids = array_filter(array_map('trim', explode(',', (string)$me->user_team)));
    //     $ids[] = $me->id;
    //     $users = $this->Users->find()
    //         ->select(['id', 'name'])
    //         ->where(['Users.id IN' => array_unique($ids)])
    //         ->order(['Users.name' => 'ASC'])
    //         ->enableHydration(false)
    //         ->toArray();
 
    //     // shift yang sudah tersimpan
    //     $oldLines = $this->Shifts->ShiftLines->find()->where(['ShiftLines.shift_id' => $shift->id])->all();
    //     $oldIds = array();
    //     $existing = array();
    //     foreach ($oldLines as $line) {
    //         $oldIds[] = $line->id;
    //         if ($line->date) {
    //             $existing[$line->user_id . '_' . $line->date->format('Y-m-d')] = $line->shift;
    //         }
    //     }
 
    //     if ($this->request->is(['post', 'put', 'patch'])) {
    //         $this->autoRender = false;
    //         $dataRow = $this->request->getData();
    //         $allowed = array_map('intval', array_column($users, 'id'));
    //         $result = ['status' => 'error', 'message' => 'Maaf data gagal disimpan, silakan masukkan data dengan benar!.'];
    //         $dateFrom = $dataRow['start_date'];
    //         $dateEnd = $dataRow['end_date'];
    //         $auditLog = $this->Krs->auditLog("Shifts", $id, $isUser, "Shifts edit");
    //         $dataAuditLog = ['is_log' => $auditLog];
    //         $dataIsUpdate = ['is_update' => $isUser];
 
    //         $shiftLine = array();
    //         $key = 0;
    //         foreach (($dataRow['lines'] ?? []) as $value) {
    //             $date = $value['date'] ?? '';
    //             $code = trim((string)($value['shift'] ?? ''));
    //             $okUser = in_array((int)($value['user_id'] ?? 0), $allowed, true);
    //             $okDate = $date >= $dateFrom && $date <= $dateEnd;
    //             if ($okUser && $okDate && $code !== '' && mb_strlen($code) <= 255) {
    //                 $shiftLine['shift_lines'][$key]['user_id'] = $value['user_id'];
    //                 $shiftLine['shift_lines'][$key]['date'] = $date;
    //                 $shiftLine['shift_lines'][$key]['shift'] = $code;
    //                 $shiftLine['shift_lines'][$key]['is_update'] = $isUser;
    //                 $shiftLine['shift_lines'][$key]['is_log'] = $auditLog;
    //                 $key++;
    //             }
    //         }
    //         if (empty($shiftLine)) {
    //             $result['message'] = 'Data shift kosong';
 
    //             return $this->response->withType('application/json')->withStringBody(json_encode($result));
    //         }
 
    //         // header diperbarui + detail baru ditambahkan dulu, detail lama dihapus SETELAH berhasil
    //         // (tabel MyISAM tidak ada rollback, jadi data lama aman kalau simpan gagal)
    //         $shift = $this->Shifts->patchEntity($shift, array_merge(['devision' => $dataRow['devision'], 'start_date' => $dateFrom, 'end_date' => $dateEnd], $dataAuditLog, $dataIsUpdate, $shiftLine), ['associated' => ['ShiftLines']]);
    //         if ($this->Shifts->save($shift, ['associated' => ['ShiftLines']])) {
    //             if (!empty($oldIds)) {
    //                 $this->Shifts->ShiftLines->deleteAll(['ShiftLines.id IN' => $oldIds]);
    //             }
    //             $this->Flash->success(__('Terima kasih, Data berhasil disimpan.'));
    //             $result = ['status' => 'success'];
    //         } else {
    //             // bersihkan detail baru yang setengah masuk, data lama tetap utuh
    //             $conditions = ['ShiftLines.shift_id' => $id];
    //             if (!empty($oldIds)) {
    //                 $conditions['ShiftLines.id NOT IN'] = $oldIds;
    //             }
    //             $this->Shifts->ShiftLines->deleteAll($conditions);
    //         }
 
    //         return $this->response->withType('application/json')->withStringBody(json_encode($result));
    //     }
 
    //     $this->set(compact('shift', 'users', 'existing'));
    // }
    public function edit($id = null)
    {
        $shift = $this->Shifts->find()->where(['Shifts.id' => $id, 'Shifts.is_active' => 'Y'])->firstOrFail();
        // $isUser = $this->request->is(['post', 'put', 'patch']) ? $this->request->getData('is_create') : $this->request->getAttribute('identity')->getIdentifier();
        $isUser = $this->request->getAttribute('identity')->getIdentifier();
        // ===== shift yang sudah tersimpan =====
        // di DB tersimpan terpisah (shift=P, time_in=07:00, time_out=14:00),
        // dirakit lagi jadi "P^07.00^14.00" supaya cocok dengan option di dropdown
        $oldLines = $this->Shifts->ShiftLines->find()->where(['ShiftLines.shift_id' => $shift->id])->all();
        $oldIds = array();
        $existing = array();
        $existingDesc = array(); 
        $lineUserIds = array();
        foreach ($oldLines as $line) {
            $oldIds[] = $line->id;
            $lineUserIds[] = (int)$line->user_id;
            if ($line->date) {
                $parts = [$line->shift];
                if (!empty($line->time_in)) {
                    $parts[] = str_replace(':', '.', (string)$line->time_in);
                    $parts[] = str_replace(':', '.', (string)$line->time_out);
                }
                $k = $line->user_id . '_' . $line->date->format('Y-m-d');
                $existing[$k] = implode('^', $parts);
                $existingDesc[$k] = (string)$line->description; 
            }
        }

        $users = [];
        if (!empty($lineUserIds)) {
            $users = $this->Users->find()
                ->select(['id', 'name'])
                ->where(['Users.id IN' => array_unique($lineUserIds)])
                ->order(['Users.name' => 'ASC'])
                ->enableHydration(false)
                ->toArray();
        }
    
        if ($this->request->is(['post', 'put', 'patch'])) {
            $this->autoRender = false;
            $dataRow = $this->request->getData();
            $allowed = array_map('intval', array_column($users, 'id'));
            $result = ['status' => 'error', 'message' => 'Maaf data gagal disimpan, silakan masukkan data dengan benar!.'];
            $dateFrom = $dataRow['start_date'];
            $dateEnd = $dataRow['end_date'];
            $auditLog = $this->Krs->auditLog("Shifts", $id, $isUser, "Shifts edit");
            $dataAuditLog = ['is_log' => $auditLog];
            $dataIsUpdate = ['is_update' => $isUser];
            $dataDateFrom = ['start_date' => $dateFrom];
            $dataDateEnd = ['end_date' => $dateEnd];
    
            $shiftLine = array();
            $key = 0;
            foreach (($dataRow['lines'] ?? []) as $value) {
                $date = $value['date'] ?? '';
                $code = trim((string)($value['shift'] ?? ''));
                $okUser = in_array((int)($value['user_id'] ?? 0), $allowed, true);
                $okDate = $date >= $dateFrom && $date <= $dateEnd;
                if ($okUser && $okDate && $code !== '' && mb_strlen($code) <= 255) {
                    // explode sama seperti add: "P^07.00^14.00" => shift=P, time_in=07:00, time_out=14:00
                    $parts = explode('^', $code);
                    $timeIn = !empty($parts[1]) ? str_replace('.', ':', trim($parts[1])) : null;
                    $timeOut = !empty($parts[2]) ? str_replace('.', ':', trim($parts[2])) : null;
    
                    $shiftLine['shift_lines'][$key]['user_id'] = $value['user_id'];
                    $shiftLine['shift_lines'][$key]['date'] = $date;
                    $shiftLine['shift_lines'][$key]['shift'] = trim($parts[0]);
                    $shiftLine['shift_lines'][$key]['time_in'] = $timeIn;
                    $shiftLine['shift_lines'][$key]['time_out'] = $timeOut;
                    $desc = mb_substr(trim((string)($value['description'] ?? '')), 0, 255);
                    $shiftLine['shift_lines'][$key]['description'] = ($desc !== '') ? $desc : null; 
                    $shiftLine['shift_lines'][$key]['is_create'] = $isUser;
                    $shiftLine['shift_lines'][$key]['is_update'] = $isUser;
                    $shiftLine['shift_lines'][$key]['is_log'] = $auditLog;
                    $key++;
                }
            }
            if (empty($shiftLine)) {
                $result['message'] = 'Data shift kosong';
                return $this->response->withType('application/json')->withStringBody(json_encode($result));
            }
    
            // header diperbarui + detail baru ditambahkan dulu, detail lama dihapus SETELAH berhasil
            $shift = $this->Shifts->patchEntity($shift, array_merge([$dataDateFrom,  $dataDateEnd], $dataAuditLog, $dataIsUpdate, $shiftLine), ['associated' => ['ShiftLines']]);
            if ($this->Shifts->save($shift, ['associated' => ['ShiftLines']])) {
                if (!empty($oldIds)) {
                    $this->Shifts->ShiftLines->deleteAll(['ShiftLines.id IN' => $oldIds]);
                }
                $this->Flash->success(__('Terima kasih, Data berhasil disimpan.'));
                $result = ['status' => 'success'];
            } else {
                // bersihkan detail baru yang setengah masuk, data lama tetap utuh
                $conditions = ['ShiftLines.shift_id' => $id];
                if (!empty($oldIds)) {
                    $conditions['ShiftLines.id NOT IN'] = $oldIds;
                }
                $this->Shifts->ShiftLines->deleteAll($conditions);
            }
    
            return $this->response->withType('application/json')->withStringBody(json_encode($result));
        }
    
        $this->set(compact('shift', 'users', 'existing', 'existingDesc'));
    }

    public function editAll($id = null)
    {
        $this->loadModel('ShiftHistories'); 
        $shift = $this->Shifts->find()->where(['Shifts.id' => $id, 'Shifts.is_active' => 'Y'])->firstOrFail();
        $isUser = $this->request->getAttribute('identity')->getIdentifier();
        $oldLines = $this->Shifts->ShiftLines->find()->where(['ShiftLines.shift_id' => $shift->id])->all();
        $oldIds = array();
        $existing = array();
        $existingDesc = array(); 
        $lineUserIds = array();
        foreach ($oldLines as $line) {
            $oldIds[] = $line->id;
            $lineUserIds[] = (int)$line->user_id;
            if ($line->date) {
                $parts = [$line->shift];
                if (!empty($line->time_in)) {
                    $parts[] = str_replace(':', '.', (string)$line->time_in);
                    $parts[] = str_replace(':', '.', (string)$line->time_out);
                }
                $k = $line->user_id . '_' . $line->date->format('Y-m-d');
                $existing[$k] = implode('^', $parts);
                $existingDesc[$k] = (string)$line->description; 
            }
        }

        $users = [];
        if (!empty($lineUserIds)) {
            $users = $this->Users->find()
                ->select(['id', 'name'])
                ->where(['Users.id IN' => array_unique($lineUserIds)])
                ->order(['Users.name' => 'ASC'])
                ->enableHydration(false)
                ->toArray();
        }
    
        if ($this->request->is(['post', 'put', 'patch'])) {
            $this->autoRender = false;
            $dataRow = $this->request->getData();
            $allowed = array_map('intval', array_column($users, 'id'));
            $result = ['status' => 'error', 'message' => 'Maaf data gagal disimpan, silakan masukkan data dengan benar!.'];
            $dateFrom = $dataRow['start_date'];
            $dateEnd = $dataRow['end_date'];
            $auditLog = $this->Krs->auditLog("Shifts", $id, $isUser, "Shifts edit");
            $dataAuditLog = ['is_log' => $auditLog];
            $dataIsUpdate = ['is_update' => $isUser];
            $dataDateFrom = ['start_date' => $dateFrom];
            $dataDateEnd = ['end_date' => $dateEnd];
    
            $shiftLine = array();
            $key = 0;
            foreach (($dataRow['lines'] ?? []) as $value) {
                $date = $value['date'] ?? '';
                $code = trim((string)($value['shift'] ?? ''));
                $okUser = in_array((int)($value['user_id'] ?? 0), $allowed, true);
                $okDate = $date >= $dateFrom && $date <= $dateEnd;
                if ($okUser && $okDate && $code !== '' && mb_strlen($code) <= 255) {
                    // explode sama seperti add: "P^07.00^14.00" => shift=P, time_in=07:00, time_out=14:00
                    $parts = explode('^', $code);
                    $timeIn = !empty($parts[1]) ? str_replace('.', ':', trim($parts[1])) : null;
                    $timeOut = !empty($parts[2]) ? str_replace('.', ':', trim($parts[2])) : null;
    
                    $shiftLine['shift_lines'][$key]['user_id'] = $value['user_id'];
                    $shiftLine['shift_lines'][$key]['date'] = $date;
                    $shiftLine['shift_lines'][$key]['shift'] = trim($parts[0]);
                    $shiftLine['shift_lines'][$key]['time_in'] = $timeIn;
                    $shiftLine['shift_lines'][$key]['time_out'] = $timeOut;
                    $desc = mb_substr(trim((string)($value['description'] ?? '')), 0, 255);
                    $shiftLine['shift_lines'][$key]['description'] = ($desc !== '') ? $desc : null; 
                    $shiftLine['shift_lines'][$key]['is_create'] = $isUser;
                    $shiftLine['shift_lines'][$key]['is_update'] = $isUser;
                    $shiftLine['shift_lines'][$key]['is_log'] = $auditLog;
                    $key++;
                }
            }

            
            if (empty($shiftLine)) {
                $result['message'] = 'Data shift kosong';
                return $this->response->withType('application/json')->withStringBody(json_encode($result));
            }
            // Untuk menyimpan History

            $oldMap = [];   // "userId_tanggal" => entity lama
            foreach ($oldLines as $line) {
                if ($line->date) {
                    $oldMap[$line->user_id . '_' . $line->date->format('Y-m-d')] = $line;
                }
            }
            $newIdx = [];   // "userId_tanggal" => index di $shiftLine['shift_lines']
            foreach ($shiftLine['shift_lines'] as $i => $l) {
                $newIdx[(int)$l['user_id'] . '_' . $l['date']] = $i;
            }

            $same = function ($a, $b) {
                return (string)$a === (string)$b;
            };
            $base = ['shift_id' => $shift->id, 'status' => 'editAll', 'shift_change_id' => 0, 'is_create' => $isUser, 'is_log' => $auditLog];
            $history = [];
            
            foreach ($newIdx as $k => $i) {
                $n = $shiftLine['shift_lines'][$i];   // data baru (array dari form, belum punya id)
                if (isset($oldMap[$k])) {
                    $old = $oldMap[$k];
                    // sama persis => tidak dicatat
                    if ($same($old->shift, $n['shift']) && $same($old->time_in, $n['time_in'])
                        && $same($old->time_out, $n['time_out']) && $same($old->description, $n['description'])) {
                        continue;
                    }
                    $history[] = $base + [
                        '_i' => $i,                    // penanda sementara: id baris baru diisi setelah save
                        'shift_line_id' => null,
                        'user_id' => $n['user_id'],
                        'date_old' => $old->date->format('Y-m-d'), 'date_new' => $n['date'],
                        'shift_old' => $old->shift, 'shift_new' => $n['shift'],
                        'time_in_old' => $old->time_in, 'time_in_new' => $n['time_in'],
                        'time_out_old' => $old->time_out, 'time_out_new' => $n['time_out'],
                        'description' => $n['description'],
                    ];
                } else { // ditambah: nilai lama kosong
                    $history[] = $base + [
                        '_i' => $i,
                        'shift_line_id' => null,
                        'user_id' => $n['user_id'],
                        'date_old' => null, 'date_new' => $n['date'],
                        'shift_old' => null, 'shift_new' => $n['shift'],
                        'time_in_old' => null, 'time_in_new' => $n['time_in'],
                        'time_out_old' => null, 'time_out_new' => $n['time_out'],
                        'description' => $n['description'],
                    ];
                }
            }
            foreach ($oldMap as $k => $old) { // dihapus: nilai baru kosong, id lama sudah diketahui
                if (!isset($newIdx[$k])) {
                    $history[] = $base + [
                        'shift_line_id' => $old->id,
                        'user_id' => $old->user_id,
                        'date_old' => $old->date->format('Y-m-d'), 'date_new' => null,
                        'shift_old' => $old->shift, 'shift_new' => null,
                        'time_in_old' => $old->time_in, 'time_in_new' => null,
                        'time_out_old' => $old->time_out, 'time_out_new' => null,
                        'description' => null,
                    ];
                }
            }
            // debug($history); die; 
    
            // header diperbarui + detail baru ditambahkan dulu, detail lama dihapus SETELAH berhasil
            $shift = $this->Shifts->patchEntity($shift, array_merge([$dataDateFrom,  $dataDateEnd], $dataAuditLog, $dataIsUpdate, $shiftLine), ['associated' => ['ShiftLines']]);
            if ($this->Shifts->save($shift, ['associated' => ['ShiftLines']])) {
                if (!empty($oldIds)) {
                    $this->Shifts->ShiftLines->deleteAll(['ShiftLines.id IN' => $oldIds]);
                }
                $this->Flash->success(__('Terima kasih, Data berhasil disimpan.'));
                $result = ['status' => 'success'];
            } else {
                // bersihkan detail baru yang setengah masuk, data lama tetap utuh
                $conditions = ['ShiftLines.shift_id' => $id];
                if (!empty($oldIds)) {
                    $conditions['ShiftLines.id NOT IN'] = $oldIds;
                }
                $this->Shifts->ShiftLines->deleteAll($conditions);
            }
    
            return $this->response->withType('application/json')->withStringBody(json_encode($result));
        }
    
        $this->set(compact('shift', 'users', 'existing', 'existingDesc'));
    }

    /**
     * Delete method
     *
     * @param string|null $id Shift id.
     * @return \Cake\Http\Response|null|void Redirects to index.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete($id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $shift = $this->Shifts->get($id);
        if ($this->Shifts->delete($shift)) {
            $this->Flash->success(__('The shift has been deleted.'));
        } else {
            $this->Flash->error(__('The shift could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
    }

    public function knowing($id = null)
    {
        $shift = $this->Shifts->find()->where(['Shifts.id' => $id, 'Shifts.is_active' => 'Y'])->firstOrFail();
        $isUser = $this->request->getAttribute('identity')->getIdentifier(); // ganti sesuai cara proyek Anda
        if ($this->request->is(['post', 'put', 'patch'])) {
            $dataRow = $this->request->getData();
            $auditLog = $this->Krs->auditLog("Shifts", $id, $isUser, "Shifts knowing");
            $dataLog = array('is_log' => $auditLog);
            $dataKnowing = array ('knowing' =>\Cake\I18n\FrozenTime::now());
            $dataIsKnowing = array('is_knowing' => $isUser);
            $dataStatusKnowing = array('status_knowing' => (($dataRow['status_knowing'] ?? 'N') === 'Y') ? 'Y' : 'N');
            $dataKnowingDescription = array('knowing_description' => $dataRow['knowing_description'] ?? null);
            $shift = $this->Shifts->patchEntity($shift, array_merge($dataLog, $dataKnowing, $dataIsKnowing, $dataStatusKnowing, $dataKnowingDescription));
            // debug($shift); die;
            if ($this->Shifts->save($shift)) {
                $this->Flash->success(__('Terima kasih, Data berhasil disimpan.'));
                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('Maaf data gagal disimpan, silakan masukkan data dengan benar!.'));
        }
 
        // detail shift untuk ditampilkan (readonly): $users[id => nama], $matrix[user_id][Y-m-d] = kode shift
        $lines = $this->Shifts->ShiftLines->find()
            ->contain(['Users' => ['fields' => ['id', 'name']]])
            ->where(['ShiftLines.shift_id' => $shift->id])
            ->all();
        $users = array();
        $matrix = array();
        foreach ($lines as $line) {
            $users[$line->user_id] = $line->user->name ?? ('User #' . $line->user_id);
            if ($line->date) {
                $matrix[$line->user_id][$line->date->format('Y-m-d')] = $line->shift;
            }
        }
        asort($users);
 
        $this->set(compact('shift', 'users', 'matrix'));
    }
    public function exportTemplate()
    {
        $devision = $this->request->getQuery('devision');
        $dateFrom = $this->request->getQuery('date_from');
        $dateEnd  = $this->request->getQuery('date_end');
        if (empty($devision) || empty($dateFrom) || empty($dateEnd)) {
            $this->Flash->error(__('Devisi dan range tanggal harus dipilih.'));
            return $this->redirect(['action' => 'index']);
        }
        // --- parse tanggal ---
        $start = \DateTime::createFromFormat('d-m-Y', trim($dateFrom));
        $end   = \DateTime::createFromFormat('d-m-Y', trim($dateEnd));
        if (!$start || !$end || $end < $start) {
            $this->Flash->error(__('Range tanggal tidak valid.'));
            return $this->redirect(['action' => 'index']);
        }
        $start->setTime(0, 0);
        $end->setTime(0, 0);
        // batasi biar file tidak kebesaran
        if ($start->diff($end)->days > 62) {
            $this->Flash->error(__('Range tanggal maksimal 62 hari.'));
            return $this->redirect(['action' => 'index']);
        }
        // --- ambil user di devisi yang sama ---
        $this->loadModel('Users'); // CakePHP 4.3+: $this->fetchTable('Users')
        $users = $this->Users->find()
            ->select(['id', 'name'])
            ->where([
                'Users.devision' => $devision,
                // 'Users.status' => 'Y', // aktifkan kalau ada status user aktif
            ])
            ->order(['Users.name' => 'ASC'])
            ->all();
        // --- helper nama hari & bulan ---
        $dayCode = ['MG', 'SN', 'SL', 'RB', 'KM', 'JM', 'SB']; // 0 = Minggu
        $bulan = [1 => 'JANUARI', 'FEBRUARI', 'MARET', 'APRIL', 'MEI', 'JUNI', 'JULI', 'AGUSTUS', 'SEPTEMBER', 'OKTOBER', 'NOVEMBER', 'DESEMBER'];
        $periode = $start->format('j') . ' ' . $bulan[(int)$start->format('n')] . ' ' . $start->format('Y') . ' - ' . $end->format('j') . ' ' . $bulan[(int)$end->format('n')] . ' ' . $end->format('Y');
        // --- bikin excel ---
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Jadwal Shift');
        $dates = [];
        $d = clone $start;
        while ($d <= $end) {
            $dates[] = clone $d;
            $d->modify('+1 day');
        }
        $colFirstDate = 3; // kolom C
        $colLast = $colFirstDate + count($dates) - 1;
        $lastLetter = Coordinate::stringFromColumnIndex($colLast);
        // judul
        $sheet->setCellValue('A1', 'JADWAL SHIFT ' . strtoupper($devision));
        $sheet->mergeCells("A1:{$lastLetter}1");
        $sheet->setCellValue('A2', 'PERIODE  ' . $periode);
        $sheet->mergeCells("A2:{$lastLetter}2");
        $sheet->getStyle("A1:{$lastLetter}2")->getFont()->setBold(true);
        $sheet->getStyle("A1:{$lastLetter}2")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        // header (baris 3 = kode hari, baris 4 = tanggal)
        $sheet->setCellValue('A3', 'NO');
        $sheet->mergeCells('A3:A4');
        $sheet->setCellValue('B3', 'NAMA');
        $sheet->mergeCells('B3:B4');
        foreach ($dates as $i => $date) {
            $col = Coordinate::stringFromColumnIndex($colFirstDate + $i);
            $isSunday = ((int)$date->format('w') === 0);
            $sheet->setCellValue($col . '3', $dayCode[(int)$date->format('w')]);
            $sheet->setCellValue($col . '4', (int)$date->format('j'));
            $sheet->getColumnDimension($col)->setWidth(5);
            if ($isSunday) {
                $sheet->getStyle($col . '3')->getFill()
                    ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FF0000');
                $sheet->getStyle($col . '3')->getFont()->getColor()->setRGB('FFFFFF');
            }
        }
        $sheet->getStyle("A3:{$lastLetter}4")->getFont()->setBold(true);
        $sheet->getStyle("A3:{$lastLetter}4")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);
        // isi nama (baris kosong untuk diisi shift)
        $row = 5;
        $no = 1;
        foreach ($users as $user) {
            $sheet->setCellValue('A' . $row, $no);
            $sheet->setCellValue('B' . $row, $user->name);
            $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $row++;
            $no++;
        }
        $lastRow = max($row - 1, 4);

        // border semua tabel
        $sheet->getStyle("A3:{$lastLetter}{$lastRow}")->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN);

        $sheet->getColumnDimension('A')->setWidth(5);
        $sheet->getColumnDimension('B')->setAutoSize(true);
        // --- keterangan pengisian shift ---
        $infoRow = $lastRow + 2;

        $sheet->setCellValue('A' . $infoRow, 'KETERANGAN PENGISIAN SHIFT');
        $sheet->mergeCells("A{$infoRow}:B{$infoRow}");
        $sheet->getStyle("A{$infoRow}:B{$infoRow}")->getFont()->setBold(true);

        $shiftInfo = [
            ['P', 'Pagi'],
            ['S', 'Siang'],
            ['M', 'Malam'],
            ['PS', 'Pagi dan Siang'],
            ['SM', 'Siang dan Malam'],
            ['MP', 'Malam dan Pagi'],
            ['P8', 'P8'],
            ['P9', 'P9'],
            ['P4', 'P4'],
            ['P11', 'P11'],
            ['S7', 'S7'],
            ['LM', 'Lepas Malam'],
            ['OFF', 'OFF']
        ];

        $infoRow++;

        foreach ($shiftInfo as $info) {
            $sheet->setCellValue('A' . $infoRow, $info[0]);
            $sheet->setCellValue('B' . $infoRow, $info[1]);
            $infoRow++;
        }

        $sheet->getStyle("A" . ($lastRow + 2) . ":B" . ($infoRow - 1))
            ->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN);

        // --- output download ---
        $filename = 'contoh_jadwal_shift_' . preg_replace('/[^A-Za-z0-9]+/', '_', $devision)
                . '_' . $start->format('dmY') . '-' . $end->format('dmY') . '.xlsx';

        ob_start();
        (new Xlsx($spreadsheet))->save('php://output');
        $content = ob_get_clean();

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        return $this->response
            ->withType('xlsx')
            ->withDownload($filename)
            ->withStringBody($content);
    }

    public function importSave()
    {
        $this->autoRender = false;
        $this->request->allowMethod(['post']);
        $result = ['status' => 'error', 'message' => 'Maaf data gagal disimpan, silakan masukkan data dengan benar!.'];
        $json = function ($data) {
            return $this->response->withType('application/json')->withStringBody(json_encode($data));
        };
        // ===== 1. FILE =====
        $isUser = $this->request->getAttribute('identity')->getIdentifier();
        $file = $this->request->getUploadedFile('filename');
        if (!$file || $file->getError() !== UPLOAD_ERR_OK) {
            $result['message'] = 'File gagal diupload.';
            return $json($result);
        }
        $ext = strtolower(pathinfo((string)$file->getClientFilename(), PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'xls'], true)) {
            $result['message'] = 'File harus berformat Excel (.xlsx / .xls).';
            return $json($result);
        }
        try {
            $spreadsheet = IOFactory::load($file->getStream()->getMetadata('uri'));
        } catch (\Throwable $e) {
            $result['message'] = 'File Excel tidak bisa dibaca.';
            return $json($result);
        }
        $sheet = $spreadsheet->getActiveSheet();
        // ===== 2. DEVISI & PERIODE DARI JUDUL TEMPLATE =====
        // A1 = "JADWAL SHIFT <DEVISI>"
        // A2 = "PERIODE  11 OKTOBER 2026 - 10 NOVEMBER 2026"
        $title = strtoupper(trim((string)$sheet->getCell('A1')->getValue()));
        $devRaw = trim(preg_replace('/^JADWAL SHIFT\s*/', '', $title));
        // cocokkan ke daftar devisi di Krs supaya nilainya sama persis dengan yang disimpan di add
        $devision = '';
        if (method_exists($this->Krs, 'devision')) {
            foreach ($this->Krs->devision() as $k => $v) {
                if (strtoupper(trim((string)$k)) === $devRaw || strtoupper(trim((string)$v)) === $devRaw) {
                    $devision = (string)$k;
                    break;
                }
            }
        }
        if ($devision === '') {
            $devision = $devRaw; // fallback: pakai teks dari judul
        }
        if ($devision === '' || strpos($title, 'JADWAL SHIFT') !== 0) {
            $result['message'] = 'Devisi tidak ditemukan di judul file. Pastikan memakai file dari contoh Excel.';
            return $json($result);
        }
    
        $bulan = ['JANUARI' => 1, 'FEBRUARI' => 2, 'MARET' => 3, 'APRIL' => 4, 'MEI' => 5, 'JUNI' => 6, 'JULI' => 7,
            'AGUSTUS' => 8, 'SEPTEMBER' => 9, 'OKTOBER' => 10, 'NOVEMBER' => 11, 'DESEMBER' => 12];
        $periodeText = strtoupper(trim((string)$sheet->getCell('A2')->getValue()));
        $start = $end = false;
        if (preg_match('/(\d{1,2})\s+([A-Z]+)\s+(\d{4})\s*-\s*(\d{1,2})\s+([A-Z]+)\s+(\d{4})/', $periodeText, $m)
            && isset($bulan[$m[2]], $bulan[$m[5]])) {
            $start = \DateTime::createFromFormat('Y-n-j', "{$m[3]}-{$bulan[$m[2]]}-{$m[1]}");
            $end   = \DateTime::createFromFormat('Y-n-j', "{$m[6]}-{$bulan[$m[5]]}-{$m[4]}");
        }
        if (!$start || !$end || $end < $start) {
            $result['message'] = 'Periode di file tidak terbaca. Pastikan baris PERIODE di file tidak diubah.';
            return $json($result);
        }
        $start->setTime(0, 0);
        $end->setTime(0, 0);
        $totalDays = $start->diff($end)->days + 1;
        if ($totalDays > 63) {
            $result['message'] = 'Range tanggal maksimal 62 hari.';
            return $json($result);
        }
        // debug([$devision, $start, $end, $totalDays]); die;
    
        // ===== 3. USER YANG BOLEH DIJADWALKAN (sama seperti add) =====
        $users = $this->Users->find()
            ->select(['id', 'name'])
            ->where(['Users.devision' => $devision])
            ->enableHydration(false)
            ->toArray();

        $norm = function ($s) {
            return mb_strtolower(preg_replace('/\s+/', ' ', trim((string)$s)));
        };
        $userMap = [];
        foreach ($users as $u) {
            $k = $norm($u['name']);
            if (!isset($userMap[$k])) { // kalau ada nama kembar, ambil yang pertama
                $userMap[$k] = $u['id'];
            }
        }
        // debug($userMap); die;
    
        // ===== 4. KODE SHIFT SESUAI DEVISI: "P" => "P^07.00^14.00" =====
        // $options = $this->Krs->shiftByDevision($devision);
        $krsHelper = $this->createView()->loadHelper('Krs');
        $setByDevision = [
            'CLEANING SERVICE' => 'shift1',
            'SECURITY'         => 'shift1',
            'PARKIR'           => 'shift1',
            'LAUNDRY'          => 'shift1',
            'DRIVER'           => 'shift1',
            // 'PUJASERA'         => 'shift2',
            'GIZI'             => 'shift2', //Dapur
            // 'AHLI GIZI'        => 'shift2',
        ];
        $setName = $setByDevision[strtoupper(trim($devision))] ?? 'shift';
        $options = $krsHelper->$setName();
        $codeMap = [];
        foreach ($options as $key => $label) {
            $front = strtoupper(trim(explode('^', (string)$key)[0]));
            $lbl   = strtoupper(trim((string)$label));
            foreach ([$front, $lbl, strtoupper(trim((string)$key))] as $c) {
                if ($c !== '' && !isset($codeMap[$c])) {
                    $codeMap[$c] = $key;
                }
            }
        }
        if (!isset($codeMap['LM'])) {
            $codeMap['LM'] = 'LM'; // Lepas Malam, tanpa jam (hapus kalau LM sudah ada di Krs)
        }
        // debug($codeMap); die;
    
        // ===== 5. BACA EXCEL =====
        // header tanggal (baris 4) harus cocok dengan periode
        $dates = [];
        for ($i = 0; $i < $totalDays; $i++) {
            $date = (clone $start)->modify("+{$i} day");
            $col  = Coordinate::stringFromColumnIndex(3 + $i);
            if ((int)$sheet->getCell($col . '4')->getValue() !== (int)$date->format('j')) {
                $result['message'] = 'Tanggal di file Excel tidak sesuai periode. Silakan download contoh Excel lagi.';
                return $json($result);
            }
            $dates[] = ['col' => $col, 'date' => $date->format('Y-m-d')];
        }
    
        $rows = [];          // [user_id, date, shift(key Krs)]
        $unknown = [];       // kode tidak dikenali
        $skippedNames = [];  // nama tidak ada di daftar user
        $highestRow = $sheet->getHighestDataRow();
    
        for ($r = 5; $r <= $highestRow; $r++) {
            $name = trim((string)$sheet->getCell('B' . $r)->getValue());
            if ($name === '') {
                break; // baris kosong pertama = akhir tabel (sebelum keterangan)
            }
            $userId = $userMap[$norm($name)] ?? null;
            foreach ($dates as $d) {
                $raw = strtoupper(trim((string)$sheet->getCell($d['col'] . $r)->getValue()));
                if ($raw === '') {
                    continue;
                }
                if (!$userId) {
                    $skippedNames[$name] = true;
                    break;
                }
                if (!isset($codeMap[$raw])) {
                    $unknown[] = "{$name} ({$d['date']}): {$raw}";
                    continue;
                }
                $rows[] = ['user_id' => $userId, 'date' => $d['date'], 'shift' => $codeMap[$raw]];
            }
        }
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
    
        // debug($rows); debug($unknown); debug($skippedNames); die;
    
        if (!empty($unknown)) {
            $msg = "Kode shift tidak dikenali:\n" . implode("\n", array_slice($unknown, 0, 10));
            if (count($unknown) > 10) {
                $msg .= "\n... dan " . (count($unknown) - 10) . " lainnya";
            }
            $result['message'] = $msg;
            return $json($result);
        }
        if (empty($rows)) {
            $result['message'] = 'Data shift kosong, tidak ada yang bisa diimport.';
            return $json($result);
        }
    
        // ===== 6. MAPPING KE shift_lines (sama persis seperti add) =====
        $auditLog = $this->Krs->auditLog('Shifts', 'N', $isUser, 'Shifts importSave');
        $shiftLine = [];
        foreach ($rows as $key => $value) {
            $parts   = explode('^', $value['shift']);
            $timeIn  = !empty($parts[1]) ? str_replace('.', ':', trim($parts[1])) : null;
            $timeOut = !empty($parts[2]) ? str_replace('.', ':', trim($parts[2])) : null;
    
            $shiftLine['shift_lines'][$key]['user_id']   = $value['user_id'];
            $shiftLine['shift_lines'][$key]['date']      = $value['date'];
            $shiftLine['shift_lines'][$key]['shift']     = trim($parts[0]);
            $shiftLine['shift_lines'][$key]['time_in']   = $timeIn;
            $shiftLine['shift_lines'][$key]['time_out']  = $timeOut;
            $shiftLine['shift_lines'][$key]['is_create'] = $isUser;
            $shiftLine['shift_lines'][$key]['is_log']    = $auditLog;
        }
        // debug($shiftLine); die;
    
        // ===== 7. SIMPAN =====
        $shift = $this->Shifts->newEmptyEntity();
        $shift = $this->Shifts->patchEntity($shift, array_merge([
            'devision'   => $devision,
            'start_date' => $start->format('Y-m-d'),
            'end_date'   => $end->format('Y-m-d'),
            'is_create'  => $isUser,
            'is_log'     => $auditLog,
        ], $shiftLine), ['associated' => ['ShiftLines']]);
    
        // debug($shift); die;  // <-- buka komentar ini untuk cek terakhir sebelum kesimpan
    
        try {
            $saved = $this->Shifts->save($shift, ['associated' => ['ShiftLines']]);
        } catch (\Throwable $e) {
            $saved = false;
            $result['message'] = 'Error simpan: ' . $e->getMessage();
        }
    
        if ($saved) {
            $info = !empty($skippedNames)
                ? ' Nama dilewati (tidak ada di daftar user kamu): ' . implode(', ', array_keys($skippedNames)) . '.'
                : '';
            $this->Flash->success(__('Terima kasih, Data berhasil diimport.') . $info);
            $result = ['status' => 'success'];
        } else {
            if ($shift->getErrors()) { // tampilkan alasan validasi supaya gampang dicari
                $result['message'] = 'Gagal simpan: ' . json_encode($shift->getErrors());
            }
            if (!empty($shift->id)) { // rollback kalau sempat kesimpan sebagian
                $this->Shifts->ShiftLines->deleteAll(['shift_id' => $shift->id]);
                $this->Shifts->delete($shift);
            }
        }
    
        return $json($result);
    }
}
