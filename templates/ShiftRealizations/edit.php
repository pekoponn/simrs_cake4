<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\ShiftRealization $shiftRealization
 * @var string[]|\Cake\Collection\CollectionInterface $shifts
 * @var string[]|\Cake\Collection\CollectionInterface $shiftLines
 * @var string[]|\Cake\Collection\CollectionInterface $users
 * @var string[]|\Cake\Collection\CollectionInterface $shiftChanges
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Form->postLink(
                __('Delete'),
                ['action' => 'delete', $shiftRealization->id],
                ['confirm' => __('Are you sure you want to delete # {0}?', $shiftRealization->id), 'class' => 'side-nav-item']
            ) ?>
            <?= $this->Html->link(__('List Shift Realizations'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column-responsive column-80">
        <div class="shiftRealizations form content">
            <?= $this->Form->create($shiftRealization) ?>
            <fieldset>
                <legend><?= __('Edit Shift Realization') ?></legend>
                <?php
                    echo $this->Form->control('shift_id', ['options' => $shifts]);
                    echo $this->Form->control('shift_line_id', ['options' => $shiftLines]);
                    echo $this->Form->control('user_id', ['options' => $users]);
                    echo $this->Form->control('shift_change_id', ['options' => $shiftChanges]);
                    echo $this->Form->control('devision');
                    echo $this->Form->control('date', ['empty' => true]);
                    echo $this->Form->control('shift');
                    echo $this->Form->control('time_in');
                    echo $this->Form->control('time_out');
                    echo $this->Form->control('description');
                    echo $this->Form->control('is_create');
                    echo $this->Form->control('is_update');
                    echo $this->Form->control('status');
                    echo $this->Form->control('is_log');
                    echo $this->Form->control('is_active');
                ?>
            </fieldset>
            <?= $this->Form->button(__('Submit')) ?>
            <?= $this->Form->end() ?>
        </div>
    </div>
</div>
