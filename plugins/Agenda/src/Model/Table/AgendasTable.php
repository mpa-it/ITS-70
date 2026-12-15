<?php
declare(strict_types=1);

namespace Agenda\Model\Table;

use Agenda\Model\Entity\Agenda;
use Cake\Datasource\EntityInterface;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\Event\EventInterface;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class AgendasTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('agendas');
        $this->setPrimaryKey('id');
        $this->setEntityClass(Agenda::class);
        $this->addBehavior('Timestamp');
    }

    public function validationDefault(Validator $validator): Validator
    {
        return $validator
            ->requirePresence('title', 'create')->notEmptyString('title')->maxLength('title', 160)
            ->requirePresence('short_title', 'create')->notEmptyString('short_title')->maxLength('short_title', 80)
            ->requirePresence('starts_on', 'create')->date('starts_on', ['ymd'], 'Tanggal tidak valid.')
            ->requirePresence('venue', 'create')->notEmptyString('venue')->maxLength('venue', 160)
            ->allowEmptyString('time_text')->maxLength('time_text', 80)
            ->allowEmptyString('note')->maxLength('note', 255)
            ->allowEmptyString('body')->maxLength('body', 20000)
            ->boolean('is_peak')->boolean('published');
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        return $rules->add($rules->isUnique(['slug']), ['errorField' => 'slug']);
    }

    /** Penguncian optimis (sama pola dengan Users). */

    /** @param \Cake\Event\EventInterface<\Cake\ORM\Table> $event */
    public function beforeSave(EventInterface $event, EntityInterface $entity): void
    {
        if ($entity->isNew()) {
            return;
        }
        $expected = $entity->getOriginal('version');
        $current = $this->find()->select(['version'])->where(['id' => $entity->get('id')])->disableHydration()->first();
        if ($current !== null && (int)$current['version'] !== (int)$expected) {
            $event->stopPropagation();
            throw new RecordNotFoundException('Data telah diubah pengguna lain; muat ulang.');
        }
        $entity->set('version', (int)$expected + 1);
    }

    /**
     * @param \Cake\ORM\Query\SelectQuery<\Agenda\Model\Entity\Agenda> $q
     * @return \Cake\ORM\Query\SelectQuery<\Agenda\Model\Entity\Agenda>
     */
    public function findPublished(SelectQuery $q): SelectQuery
    {
        return $q->where(['Agendas.published' => true, 'Agendas.deleted IS' => null])->orderBy(['Agendas.starts_on' => 'ASC', 'Agendas.seq' => 'ASC']);
    }

    public function getBySlug(string $slug): Agenda
    {
        $a = $this->find('published')->where(['Agendas.slug' => $slug])->first();
        if (!$a instanceof Agenda) {
            throw new RecordNotFoundException('Agenda tidak ditemukan.');
        }

        return $a;
    }

    public function getLive(int $id): Agenda
    {
        $a = $this->find()->where(['Agendas.id' => $id, 'Agendas.deleted IS' => null])->first();
        if (!$a instanceof Agenda) {
            throw new RecordNotFoundException('Agenda tidak ditemukan.');
        }

        return $a;
    }
}
