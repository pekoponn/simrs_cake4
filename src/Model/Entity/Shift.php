<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * Shift Entity
 *
 * @property int $id
 * @property \Cake\I18n\FrozenDate|null $start_date
 * @property \Cake\I18n\FrozenDate|null $end_date
 * @property string|null $devision
 * @property int|null $is_approve
 * @property \Cake\I18n\FrozenTime|null $approved
 * @property string|null $status_approve
 * @property string|null $approved_description
 * @property int|null $is_knowing
 * @property \Cake\I18n\FrozenTime|null $knowing
 * @property string|null $status_knowing
 * @property string|null $knowing_description
 * @property string|null $description
 * @property int $is_create
 * @property \Cake\I18n\FrozenTime|null $created
 * @property int $is_update
 * @property \Cake\I18n\FrozenTime|null $modified
 * @property string|null $status
 * @property string|null $is_log
 * @property string|null $is_active
 */
class Shift extends Entity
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
        'start_date' => true,
        'end_date' => true,
        'devision' => true,
        'is_approve' => true,
        'approved' => true,
        'status_approve' => true,
        'approved_description' => true,
        'is_knowing' => true,
        'knowing' => true,
        'status_knowing' => true,
        'knowing_description' => true,
        'description' => true,
        'is_create' => true,
        'created' => true,
        'is_update' => true,
        'modified' => true,
        'status' => true,
        'is_log' => true,
        'is_active' => true,
        'shift_lines' => true,
    ];
}
