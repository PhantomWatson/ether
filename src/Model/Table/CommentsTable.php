<?php
namespace App\Model\Table;

use App\Alert\CommentAlert;
use App\Model\Entity\Comment;
use App\Model\Entity\Thought;
use Cake\Event\Event;
use Cake\ORM\Query;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\ORM\TableRegistry;
use Cake\Validation\Validator;

/**
 * Comments Model
 *
 * @property \App\Model\Table\ThoughtsTable&\Cake\ORM\Association\BelongsTo $Thoughts
 * @property \App\Model\Table\UsersTable&\Cake\ORM\Association\BelongsTo $Users
 * @method \App\Model\Entity\Comment get($primaryKey, $options = [])
 * @method \App\Model\Entity\Comment newEntity($data = null, array $options = [])
 * @method \App\Model\Entity\Comment[] newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\Comment|bool save(\Cake\Datasource\EntityInterface $entity, $options = [])
 * @method \App\Model\Entity\Comment patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method \App\Model\Entity\Comment[] patchEntities($entities, array $data, array $options = [])
 * @method \App\Model\Entity\Comment findOrCreate($search, callable $callback = null, $options = [])
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 * @extends \Cake\ORM\Table<array{Timestamp: \Cake\ORM\Behavior\TimestampBehavior}, \App\Model\Entity\Comment>
 * @method \App\Model\Entity\Comment[]|\Cake\Datasource\ResultSetInterface<int, \App\Model\Entity\Comment>|false saveMany(iterable $entities, array $options = [])
 * @method \App\Model\Entity\Comment[]|\Cake\Datasource\ResultSetInterface<int, \App\Model\Entity\Comment> saveManyOrFail(iterable $entities, array $options = [])
 * @method \App\Model\Entity\Comment[]|\Cake\Datasource\ResultSetInterface<int, \App\Model\Entity\Comment>|false deleteMany(iterable $entities, array $options = [])
 * @method \App\Model\Entity\Comment[]|\Cake\Datasource\ResultSetInterface<int, \App\Model\Entity\Comment> deleteManyOrFail(iterable $entities, array $options = [])
 */
class CommentsTable extends Table
{

    /**
     * Initialize method
     *
     * @param array $config The configuration for the Table.
     * @return void
     */
    public function initialize(array $config): void
    {
        $this->setTable('comments');
        $this->setDisplayField('id');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Thoughts', [
            'foreignKey' => 'thought_id'
        ]);
        $this->belongsTo('Users', [
            'foreignKey' => 'user_id'
        ]);
    }

    /**
     * Default validation rules.
     *
     * @param \Cake\Validation\Validator $validator instance
     * @return \Cake\Validation\Validator
     */
    public function validationDefault(Validator $validator): \Cake\Validation\Validator
    {
        $validator
            ->scalar('id')
            ->numeric('id');

        $validator
            ->scalar('thought_id')
            ->numeric('thought_id')
            ->requirePresence('thought_id', 'create')
            ->add('thought_id', 'comments_enabled', [
                'rule' => function ($value, $context) {
                    $thoughtsTable = TableRegistry::getTableLocator()->get('Thoughts');
                    /** @var \App\Model\Entity\Thought $thought Thought record */
                    $thought = $thoughtsTable->find()
                        ->select([
                            'comments_enabled',
                            'hidden',
                        ])
                        ->where(['id' => $value])
                        ->first();

                    return $thought && $thought->comments_enabled && !$thought->hidden;
                },
                'message' => 'That thought has comments disabled'
            ]);

        $validator
            ->scalar('user_id')
            ->numeric('user_id')
            ->requirePresence('user_id', 'create');

        $validator
            ->scalar('comment')
            ->requirePresence('comment', 'create')
            ->allowEmptyString(
                'comment',
                'Please don\'t leave an empty comment. It would be terrible confusing to everyone.',
                false
            );

        $validator
            ->scalar('anonymous')
            ->boolean('anonymous');

        return $validator;
    }

    /**
     * Returns a rules checker object that will be used for validating
     * application integrity.
     *
     * @param \Cake\ORM\RulesChecker $rules The rules object to be modified.
     * @return \Cake\ORM\RulesChecker
     */
    public function buildRules(RulesChecker $rules): \Cake\ORM\RulesChecker
    {
        $rules->add($rules->existsIn(['thought_id'], 'Thoughts'));
        $rules->add($rules->existsIn(['user_id'], 'Users'));
        return $rules;
    }

    public function afterSave(Event $event, Comment $entity, $options): void
    {
        if ($entity->isNew()) {
            CommentAlert::send($entity);
        }
    }

    /**
     * Returns the number of comments whose body contains $word and which belong
     * to a thought that is not hidden
     *
     * @param string $word Word to search for
     * @param int|null $excludeThoughtId ID of a thought whose comments to leave out of the count
     * @return int
     */
    public function countContainingWord(string $word, ?int $excludeThoughtId = null): int
    {
        $query = $this
            ->find('all')
            ->innerJoinWith('Thoughts')
            ->where([
                'Comments.comment LIKE' => '%' . Thought::getCleanThoughtword($word) . '%',
                'Thoughts.hidden' => false,
            ]);
        if ($excludeThoughtId !== null) {
            $query->where(['Comments.thought_id !=' => $excludeThoughtId]);
        }

        return $query->count();
    }

    /**
     * Selects comments on non-hidden thoughts
     *
     * @param Query $query
     * @return Query
     */
    public function findVisible(Query $query): Query
    {
        return $query->matching('Thoughts', function (Query $q) {
            return $q->where(['Thoughts.hidden' => false]);
        });
    }
}
