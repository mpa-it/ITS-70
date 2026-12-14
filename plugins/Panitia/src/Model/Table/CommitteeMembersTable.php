<?php
declare(strict_types=1);

namespace Panitia\Model\Table;

use Cake\Datasource\EntityInterface;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\Event\EventInterface;
use Cake\ORM\Table;
use Cake\Validation\Validator;
use Panitia\Model\Entity\CommitteeMember;

class CommitteeMembersTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('committee_members');
        $this->setPrimaryKey('id');
        $this->setEntityClass(CommitteeMember::class);
        $this->addBehavior('Timestamp');
        $this->belongsTo('CommitteeRoles', ['className' => 'Panitia.CommitteeRoles', 'foreignKey' => 'role_id']);
    }

    public function validationDefault(Validator $validator): Validator
    {
        return $validator
            ->requirePresence('name', 'create', 'Nama wajib diisi.')->notEmptyString('name', 'Nama wajib diisi.')->maxLength('name', 120)
            ->allowEmptyString('title_prefix')->maxLength('title_prefix', 40)
            ->allowEmptyString('title_suffix')->maxLength('title_suffix', 80)
            ->allowEmptyString('angkatan')
            ->add('angkatan', 'format', ['rule' => ['custom', '/^S-\d{1,3}$/'], 'message' => 'Format angkatan: S-32.'])
            ->boolean('published');
    }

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

    public function getLive(int $id): CommitteeMember
    {
        $m = $this->find()->where(['CommitteeMembers.id' => $id, 'CommitteeMembers.deleted IS' => null])->first();
        if (!$m instanceof CommitteeMember) {
            throw new RecordNotFoundException('Anggota tidak ditemukan.');
        }

        return $m;
    }
}
