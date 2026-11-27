<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\ShiftRealization $shiftRealization
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Html->link(__('Edit Shift Realization'), ['action' => 'edit', $shiftRealization->id], ['class' => 'side-nav-item']) ?>
            <?= $this->Form->postLink(__('Delete Shift Realization'), ['action' => 'delete', $shiftRealization->id], ['confirm' => __('Are you sure you want to delete # {0}?', $shiftRealization->id), 'class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('List Shift Realizations'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('New Shift Realization'), ['action' => 'add'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column-responsive column-80">
        <div class="shiftRealizations view content">
            <h3><?= h($shiftRealization->id) ?></h3>
            <table>
                <tr>
                    <th><?= __('Shift') ?></th>
                    <td><?= $shiftRealization->has('shift') ? $this->Html->link($shiftRealization->shift->id, ['controller' => 'Shifts', 'action' => 'view', $shiftRealization->shift->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Shift Line') ?></th>
                    <td><?= $shiftRealization->has('shift_line') ? $this->Html->link($shiftRealization->shift_line->id, ['controller' => 'ShiftLines', 'action' => 'view', $shiftRealization->shift_line->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('User') ?></th>
                    <td><?= $shiftRealization->has('user') ? $this->Html->link($shiftRealization->user->name, ['controller' => 'Users', 'action' => 'view', $shiftRealization->user->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Shift Change') ?></th>
                    <td><?= $shiftRealization->has('shift_change') ? $this->Html->link($shiftRealization->shift_change->requester_shift, ['controller' => 'ShiftChanges', 'action' => 'view', $shiftRealization->shift_change->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Devision') ?></th>
                    <td><?= h($shiftRealization->devision) ?></td>
                </tr>
                <tr>
                    <th><?= __('Shift') ?></th>
                    <td><?= h($shiftRealization->shift) ?></td>
                </tr>
                <tr>
                    <th><?= __('Time In') ?></th>
                    <td><?= h($shiftRealization->time_in) ?></td>
                </tr>
                <tr>
                    <th><?= __('Time Out') ?></th>
                    <td><?= h($shiftRealization->time_out) ?></td>
                </tr>
                <tr>
                    <th><?= __('Description') ?></th>
                    <td><?= h($shiftRealization->description) ?></td>
                </tr>
                <tr>
                    <th><?= __('Status') ?></th>
                    <td><?= h($shiftRealization->status) ?></td>
                </tr>
                <tr>
                    <th><?= __('Is Active') ?></th>
                    <td><?= h($shiftRealization->is_active) ?></td>
                </tr>
                <tr>
                    <th><?= __('Id') ?></th>
                    <td><?= $this->Number->format($shiftRealization->id) ?></td>
                </tr>
                <tr>
                    <th><?= __('Is Create') ?></th>
                    <td><?= $this->Number->format($shiftRealization->is_create) ?></td>
                </tr>
                <tr>
                    <th><?= __('Is Update') ?></th>
                    <td><?= $this->Number->format($shiftRealization->is_update) ?></td>
                </tr>
                <tr>
                    <th><?= __('Date') ?></th>
                    <td><?= h($shiftRealization->date) ?></td>
                </tr>
                <tr>
                    <th><?= __('Created') ?></th>
                    <td><?= h($shiftRealization->created) ?></td>
                </tr>
                <tr>
                    <th><?= __('Modified') ?></th>
                    <td><?= h($shiftRealization->modified) ?></td>
                </tr>
            </table>
            <div class="text">
                <strong><?= __('Is Log') ?></strong>
                <blockquote>
                    <?= $this->Text->autoParagraph(h($shiftRealization->is_log)); ?>
                </blockquote>
            </div>
        </div>
    </div>
</div>
