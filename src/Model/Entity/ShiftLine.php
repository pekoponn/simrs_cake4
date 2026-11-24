<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * ShiftLine Entity
 *
 * @property int $id
 * @property int $shift_id
 * @property int $user_id
 * @property \Cake\I18n\FrozenDate|null $date
 * @property string|null $shift
 * @property int $is_create
 * @property \Cake\I18n\FrozenTime|null $created
 * @property int $is_update
 * @property \Cake\I18n\FrozenTime|null $modified
 * @property string|null $status
 * @property string|null $is_log
 * @property string|null $is_active
 *
 * @property \App\Model\Entity\User $user
 * @property \App\Model\Entity\HrgaAttendance $hrga_attendance
 */
class ShiftLine extends Entity
{
    /**
     * Fields that can be mass assigned using newEntity() or patchEntity().
     *
     * Note that when '*' is set to true, this allows all unspecified fields to
     * be mass assigned. For security purposes, it is advised to set '*' to false
     * (or remove it), and explicitly make individual fields accessible as needed.
     *
     * @var array
     */
    protected $_accessible = [
        'shift_id' => true,
        'user_id' => true,
        'shift_change_id' => true,
        'devision' => true,
        'date' => true,
        'shift' => true,
        'time_in' => true,
        'time_out' => true,
        'description' => true,
        'is_create' => true,
        'created' => true,
        'is_update' => true,
        'modified' => true,
        'status' => true,
        'is_log' => true,
        'is_active' => true,
        'user' => true,
        'hrga_attendance' => true,
    ];
}
