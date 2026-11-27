<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Query;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * ShiftRealizations Model
 *
 * @property \App\Model\Table\ShiftsTable&\Cake\ORM\Association\BelongsTo $Shifts
 * @property \App\Model\Table\ShiftLinesTable&\Cake\ORM\Association\BelongsTo $ShiftLines
 * @property \App\Model\Table\UsersTable&\Cake\ORM\Association\BelongsTo $Users
 * @property \App\Model\Table\ShiftChangesTable&\Cake\ORM\Association\BelongsTo $ShiftChanges
 *
 * @method \App\Model\Entity\ShiftRealization newEmptyEntity()
 * @method \App\Model\Entity\ShiftRealization newEntity(array $data, array $options = [])
 * @method \App\Model\Entity\ShiftRealization[] newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\ShiftRealization get($primaryKey, $options = [])
 * @method \App\Model\Entity\ShiftRealization findOrCreate($search, ?callable $callback = null, $options = [])
 * @method \App\Model\Entity\ShiftRealization patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method \App\Model\Entity\ShiftRealization[] patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\ShiftRealization|false save(\Cake\Datasource\EntityInterface $entity, $options = [])
 * @method \App\Model\Entity\ShiftRealization saveOrFail(\Cake\Datasource\EntityInterface $entity, $options = [])
 * @method \App\Model\Entity\ShiftRealization[]|\Cake\Datasource\ResultSetInterface|false saveMany(iterable $entities, $options = [])
 * @method \App\Model\Entity\ShiftRealization[]|\Cake\Datasource\ResultSetInterface saveManyOrFail(iterable $entities, $options = [])
 * @method \App\Model\Entity\ShiftRealization[]|\Cake\Datasource\ResultSetInterface|false deleteMany(iterable $entities, $options = [])
 * @method \App\Model\Entity\ShiftRealization[]|\Cake\Datasource\ResultSetInterface deleteManyOrFail(iterable $entities, $options = [])
 *
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class ShiftRealizationsTable extends Table
{
    /**
     * Initialize method
     *
     * @param array $config The configuration for the Table.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('shift_realizations');
        $this->setDisplayField('id');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Shifts', [
            'foreignKey' => 'shift_id',
            'propertyName' => 'shift_header',
            // 'joinType' => 'INNER',
        ]);
        $this->belongsTo('ShiftLines', [
            'foreignKey' => 'shift_line_id',
            'joinType' => 'INNER',
        ]);
        $this->belongsTo('Users', [
            'foreignKey' => 'user_id',
            'joinType' => 'INNER',
        ]);
        $this->belongsTo('ShiftChanges', [
            'foreignKey' => 'shift_change_id',
            'joinType' => 'INNER',
        ]);
    }

    /**
     * Default validation rules.
     *
     * @param \Cake\Validation\Validator $validator Validator instance.
     * @return \Cake\Validation\Validator
     */
    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->integer('id')
            ->allowEmptyString('id', null, 'create');

        $validator
            ->scalar('devision')
            ->maxLength('devision', 255)
            ->allowEmptyString('devision');

        $validator
            ->date('date')
            ->allowEmptyDate('date');

        $validator
            ->scalar('shift')
            ->maxLength('shift', 255)
            ->allowEmptyString('shift');

        $validator
            ->scalar('time_in')
            ->maxLength('time_in', 11)
            ->allowEmptyString('time_in');

        $validator
            ->scalar('time_out')
            ->maxLength('time_out', 11)
            ->allowEmptyString('time_out');

        $validator
            ->scalar('description')
            ->maxLength('description', 255)
            ->allowEmptyString('description');

        $validator
            ->integer('is_create')
            ->notEmptyString('is_create');

        $validator
            ->integer('is_update')
            ->notEmptyString('is_update');

        $validator
            ->scalar('status')
            ->maxLength('status', 50)
            ->allowEmptyString('status');

        $validator
            ->scalar('is_log')
            ->allowEmptyString('is_log');

        $validator
            ->scalar('is_active')
            ->allowEmptyString('is_active');

        return $validator;
    }

    /**
     * Returns a rules checker object that will be used for validating
     * application integrity.
     *
     * @param \Cake\ORM\RulesChecker $rules The rules object to be modified.
     * @return \Cake\ORM\RulesChecker
     */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->existsIn(['shift_id'], 'Shifts'), ['errorField' => 'shift_id']);
        $rules->add($rules->existsIn(['shift_line_id'], 'ShiftLines'), ['errorField' => 'shift_line_id']);
        $rules->add($rules->existsIn(['user_id'], 'Users'), ['errorField' => 'user_id']);
        $rules->add($rules->existsIn(['shift_change_id'], 'ShiftChanges'), ['errorField' => 'shift_change_id']);

        return $rules;
    }
}
