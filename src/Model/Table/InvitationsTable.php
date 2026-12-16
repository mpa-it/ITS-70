<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\Invitation;
use Cake\Datasource\EntityInterface;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\Event\EventInterface;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;
use LogicException;

class InvitationsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('invitations');
        $this->setPrimaryKey('id');
        $this->setEntityClass(Invitation::class);
        $this->addBehavior('Timestamp');
        $this->hasMany('Checkins', ['foreignKey' => 'invitation_id']);
    }

    public function validationDefault(Validator $validator): Validator
    {
        return $validator
            ->requirePresence('name', 'create', 'Nama wajib diisi.')->notEmptyString('name', 'Nama wajib diisi.')->maxLength('name', 160)
            ->allowEmptyString('angkatan')->maxLength('angkatan', 40)
            ->allowEmptyString('phone')->maxLength('phone', 32)
            ->add('phone', 'format', ['rule' => ['custom', '/^\+?[0-9 ().-]{8,32}$/'], 'message' => 'Nomor WhatsApp tidak valid.'])
            ->allowEmptyString('email')->email('email', false, 'Format email tidak valid.')->maxLength('email', 254)
            ->requirePresence('kind', 'create')->inList('kind', array_keys(Invitation::KINDS), 'Jenis undangan tidak valid.')
            ->requirePresence('quota', 'create')->integer('quota', 'Jumlah orang harus angka.')
            ->range('quota', [1, Invitation::MAX_QUOTA], 'Jumlah orang 1 sampai ' . Invitation::MAX_QUOTA . '.')
            ->allowEmptyString('notes')->maxLength('notes', 500);
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add(static function (EntityInterface $e): bool {
            return $e->get('kind') !== 'individu' || (int)$e->get('quota') === 1;
        }, 'individuSatu', ['errorField' => 'quota', 'message' => 'Undangan perorangan berisi tepat 1 orang. Pilih "Kelompok/keluarga" untuk lebih dari 1.']);
        $rules->add(static function (EntityInterface $e): bool {
            return (int)$e->get('quota') >= (int)$e->get('checked_in');
        }, 'kuotaHadir', ['errorField' => 'quota', 'message' => 'Kuota tidak boleh lebih kecil dari jumlah yang sudah hadir.']);

        return $rules->add($rules->isUnique(['code']), ['errorField' => 'code']);
    }

    /** Penguncian optimis; checked_in tetap diubah lewat UPDATE atomik di layanan check-in (bukan lewat save()). */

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

    /** @param array<string, mixed> $data */
    public function newInvitation(array $data): Invitation
    {
        $i = $this->newEntity($data);
        if (!$i instanceof Invitation) {
            throw new LogicException('Entitas Invitation tidak terdaftar.');
        }

        return $i;
    }

    public function getLive(int $id): Invitation
    {
        $i = $this->find()->where(['Invitations.id' => $id, 'Invitations.deleted IS' => null])->first();
        if (!$i instanceof Invitation) {
            throw new RecordNotFoundException('Undangan tidak ditemukan.');
        }

        return $i;
    }
}
