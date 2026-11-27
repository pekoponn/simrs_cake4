<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\ShiftRealization[]|\Cake\Collection\CollectionInterface $shiftRealizations
 */
?>
<div class="shiftRealizations index content">
    <?= $this->Html->link(__('New Shift Realization'), ['action' => 'add'], ['class' => 'button float-right']) ?>
    <h3><?= __('Shift Realizations') ?></h3>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th><?= $this->Paginator->sort('id') ?></th>
                    <th><?= $this->Paginator->sort('shift_id') ?></th>
                    <th><?= $this->Paginator->sort('shift_line_id') ?></th>
                    <th><?= $this->Paginator->sort('user_id') ?></th>
                    <th><?= $this->Paginator->sort('shift_change_id') ?></th>
                    <th><?= $this->Paginator->sort('devision') ?></th>
                    <th><?= $this->Paginator->sort('date') ?></th>
                    <th><?= $this->Paginator->sort('shift') ?></th>
                    <th><?= $this->Paginator->sort('time_in') ?></th>
                    <th><?= $this->Paginator->sort('time_out') ?></th>
                    <th><?= $this->Paginator->sort('description') ?></th>
                    <th><?= $this->Paginator->sort('is_create') ?></th>
                    <th><?= $this->Paginator->sort('created') ?></th>
                    <th><?= $this->Paginator->sort('is_update') ?></th>
                    <th><?= $this->Paginator->sort('modified') ?></th>
                    <th><?= $this->Paginator->sort('status') ?></th>
                    <th><?= $this->Paginator->sort('is_active') ?></th>
                    <th class="actions"><?= __('Actions') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($shiftRealizations as $shiftRealization): ?>
                <tr>
                    <td><?= $this->Number->format($shiftRealization->id) ?></td>
                    <td><?= $shiftRealization->has('shift') ? $this->Html->link($shiftRealization->shift->id, ['controller' => 'Shifts', 'action' => 'view', $shiftRealization->shift->id]) : '' ?></td>
                    <td><?= $shiftRealization->has('shift_line') ? $this->Html->link($shiftRealization->shift_line->id, ['controller' => 'ShiftLines', 'action' => 'view', $shiftRealization->shift_line->id]) : '' ?></td>
                    <td><?= $shiftRealization->has('user') ? $this->Html->link($shiftRealization->user->name, ['controller' => 'Users', 'action' => 'view', $shiftRealization->user->id]) : '' ?></td>
                    <td><?= $shiftRealization->has('shift_change') ? $this->Html->link($shiftRealization->shift_change->requester_shift, ['controller' => 'ShiftChanges', 'action' => 'view', $shiftRealization->shift_change->id]) : '' ?></td>
                    <td><?= h($shiftRealization->devision) ?></td>
                    <td><?= h($shiftRealization->date) ?></td>
                    <td><?= h($shiftRealization->shift) ?></td>
                    <td><?= h($shiftRealization->time_in) ?></td>
                    <td><?= h($shiftRealization->time_out) ?></td>
                    <td><?= h($shiftRealization->description) ?></td>
                    <td><?= $this->Number->format($shiftRealization->is_create) ?></td>
                    <td><?= h($shiftRealization->created) ?></td>
                    <td><?= $this->Number->format($shiftRealization->is_update) ?></td>
                    <td><?= h($shiftRealization->modified) ?></td>
                    <td><?= h($shiftRealization->status) ?></td>
                    <td><?= h($shiftRealization->is_active) ?></td>
                    <td class="actions">
                        <?= $this->Html->link(__('View'), ['action' => 'view', $shiftRealization->id]) ?>
                        <?= $this->Html->link(__('Edit'), ['action' => 'edit', $shiftRealization->id]) ?>
                        <?= $this->Form->postLink(__('Delete'), ['action' => 'delete', $shiftRealization->id], ['confirm' => __('Are you sure you want to delete # {0}?', $shiftRealization->id)]) ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="paginator">
        <ul class="pagination">
            <?= $this->Paginator->first('<< ' . __('first')) ?>
            <?= $this->Paginator->prev('< ' . __('previous')) ?>
            <?= $this->Paginator->numbers() ?>
            <?= $this->Paginator->next(__('next') . ' >') ?>
            <?= $this->Paginator->last(__('last') . ' >>') ?>
        </ul>
        <p><?= $this->Paginator->counter(__('Page {{page}} of {{pages}}, showing {{current}} record(s) out of {{count}} total')) ?></p>
    </div>
</div>
