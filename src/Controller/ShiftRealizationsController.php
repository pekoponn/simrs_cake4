<?php
declare(strict_types=1);

namespace App\Controller;

/**
 * ShiftRealizations Controller
 *
 * @property \App\Model\Table\ShiftRealizationsTable $ShiftRealizations
 * @method \App\Model\Entity\ShiftRealization[]|\Cake\Datasource\ResultSetInterface paginate($object = null, array $settings = [])
 */
class ShiftRealizationsController extends AppController
{
    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */
    public function index()
    {
        $this->paginate = [
            'contain' => ['Shifts', 'ShiftLines', 'Users', 'ShiftChanges'],
        ];
        $shiftRealizations = $this->paginate($this->ShiftRealizations);

        $this->set(compact('shiftRealizations'));
    }

    /**
     * View method
     *
     * @param string|null $id Shift Realization id.
     * @return \Cake\Http\Response|null|void Renders view
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view($id = null)
    {
        $shiftRealization = $this->ShiftRealizations->get($id, [
            'contain' => ['Shifts', 'ShiftLines', 'Users', 'ShiftChanges'],
        ]);

        $this->set(compact('shiftRealization'));
    }

    /**
     * Add method
     *
     * @return \Cake\Http\Response|null|void Redirects on successful add, renders view otherwise.
     */
    public function add()
    {
        $shiftRealization = $this->ShiftRealizations->newEmptyEntity();
        if ($this->request->is('post')) {
            $shiftRealization = $this->ShiftRealizations->patchEntity($shiftRealization, $this->request->getData());
            if ($this->ShiftRealizations->save($shiftRealization)) {
                $this->Flash->success(__('The shift realization has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The shift realization could not be saved. Please, try again.'));
        }
        $shifts = $this->ShiftRealizations->Shifts->find('list', ['limit' => 200]);
        $shiftLines = $this->ShiftRealizations->ShiftLines->find('list', ['limit' => 200]);
        $users = $this->ShiftRealizations->Users->find('list', ['limit' => 200]);
        $shiftChanges = $this->ShiftRealizations->ShiftChanges->find('list', ['limit' => 200]);
        $this->set(compact('shiftRealization', 'shifts', 'shiftLines', 'users', 'shiftChanges'));
    }

    /**
     * Edit method
     *
     * @param string|null $id Shift Realization id.
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit($id = null)
    {
        $shiftRealization = $this->ShiftRealizations->get($id, [
            'contain' => [],
        ]);
        if ($this->request->is(['patch', 'post', 'put'])) {
            $shiftRealization = $this->ShiftRealizations->patchEntity($shiftRealization, $this->request->getData());
            if ($this->ShiftRealizations->save($shiftRealization)) {
                $this->Flash->success(__('The shift realization has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The shift realization could not be saved. Please, try again.'));
        }
        $shifts = $this->ShiftRealizations->Shifts->find('list', ['limit' => 200]);
        $shiftLines = $this->ShiftRealizations->ShiftLines->find('list', ['limit' => 200]);
        $users = $this->ShiftRealizations->Users->find('list', ['limit' => 200]);
        $shiftChanges = $this->ShiftRealizations->ShiftChanges->find('list', ['limit' => 200]);
        $this->set(compact('shiftRealization', 'shifts', 'shiftLines', 'users', 'shiftChanges'));
    }

    /**
     * Delete method
     *
     * @param string|null $id Shift Realization id.
     * @return \Cake\Http\Response|null|void Redirects to index.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete($id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $shiftRealization = $this->ShiftRealizations->get($id);
        if ($this->ShiftRealizations->delete($shiftRealization)) {
            $this->Flash->success(__('The shift realization has been deleted.'));
        } else {
            $this->Flash->error(__('The shift realization could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
    }
}
