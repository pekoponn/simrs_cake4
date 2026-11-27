<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;

class ShiftChangesTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('shift_changes');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Requester', ['className' => 'Users', 'foreignKey' => 'is_create']);
        $this->belongsTo('Requested', ['className' => 'Users', 'foreignKey' => 'requested_id']);
        $this->belongsTo('Menyetujui', ['className' => 'Users', 'foreignKey' => 'is_approve']);
        $this->belongsTo('RequestedApprove', ['className' => 'Users', 'foreignKey' => 'is_requested_approve']);
        $this->belongsTo('Mengetahui', ['className' => 'Users', 'foreignKey' => 'is_knowing']);
        $this->belongsTo('Pembuat', ['className' => 'Users', 'foreignKey' => 'created_by']);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator->scalar('code')->maxLength('code', 100)->notEmptyString('code');
        $validator->integer('requested_id')->notEmptyString('requested_id');
        $validator->date('requester_date')->notEmptyDate('requester_date');
        $validator->scalar('devision')->maxLength('devision', 100)->allowEmptyString('devision');
        $validator->scalar('devision_requested')->maxLength('devision_requested', 100)->allowEmptyString('devision_requested');
        $validator->date('requested_date')->notEmptyDate('requested_date');
        $validator->scalar('requester_shift')->maxLength('requester_shift', 50)->notEmptyString('requester_shift');
        $validator->scalar('requester_shift_to')->maxLength('requester_shift_to', 50)->notEmptyString('requester_shift_to');
        $validator->scalar('requested_shift')->maxLength('requested_shift', 50)->notEmptyString('requested_shift');
        $validator->scalar('requested_shift_to')->maxLength('requested_shift_to', 50)->notEmptyString('requested_shift_to');
        $validator->scalar('reason')->maxLength('reason', 255)->allowEmptyString('reason');
        $validator->integer('is_cancel')->allowEmptyString('is_cancel');
        $validator->dateTime('canceled')->allowEmptyDateTime('canceled');
        $validator->scalar('cancel_reason')->maxLength('cancel_reason', 255)->allowEmptyString('cancel_reason');
        $validator->integer('is_create')->allowEmptyString('is_create');
        $validator->integer('created_by')->allowEmptyString('created_by');
        $validator->integer('is_update')->allowEmptyString('is_update');
        $validator->integer('is_delete')->allowEmptyString('is_delete');
        $validator->scalar('delete_log')->allowEmptyString('delete_log');
        $validator->scalar('is_active')->inList('is_active', ['Y', 'N']);
        $validator->scalar('is_log')->allowEmptyString('is_log');
        $validator->scalar('desc_approve')->allowEmptyString('desc_approve');
        $validator->scalar('desc_knowing')->allowEmptyString('desc_knowing');
        $validator->integer('is_approve')->allowEmptyString('is_approve');
        $validator->integer('is_requested_approve')->allowEmptyString('is_requested_approve');
        $validator->scalar('status_requested_approve')->allowEmptyString('status_requested_approve');
        $validator->dateTime('requested_approved')->allowEmptyDateTime('requested_approved');
        $validator->integer('is_requested_approve')->allowEmptyString('is_requested_approve');
        $validator->scalar('status_requested_approve')->allowEmptyString('status_requested_approve');
        $validator->scalar('status_approve')->allowEmptyString('status_approve');
        $validator->integer('is_knowing')->allowEmptyString('is_knowing');
        $validator->scalar('status_knowing')->allowEmptyString('status_knowing');
        return $validator;
    }
}
