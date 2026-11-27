<?php

declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class ShiftChange extends Entity
{
    protected $_accessible = [
        'code' => true,
        'requested_id' => true,
        'devision' => true,
        'devision_requested' => true,
        'requester_date' => true,
        'requested_date' => true,
        'requester_shift' => true,
        'requester_shift_to' => true,
        'requested_shift' => true,
        'requested_shift_to' => true,
        'reason' => true,
        'is_cancel' => true,
        'canceled' => true,
        'cancel_reason' => true,
        'is_create' => true,
        'created_by' => true,
        'created' => true,
        'is_update' => true,
        'modified' => true,
        'is_delete' => true,
        'deleted' => true,
        'delete_log' => true,
        'is_active' => true,
        'is_log' => true,
        'is_approve' => true, 'status_approve' => true, 'approved' => true,
        'is_requested_approve' => true,
        'status_requested_approve' => true,
        'requested_approved' => true,
        'is_knowing' => true, 'status_knowing' => true, 'knowing' => true,
        'desc_approve' => true, 'desc_knowing' => true,
    ];
}
