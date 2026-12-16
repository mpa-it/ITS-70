<?php
declare(strict_types=1);

namespace Sponsorship\Model\Table;

use Cake\Datasource\EntityInterface;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\Event\EventInterface;
use Cake\ORM\Table;
use Cake\Validation\Validator;
use Sponsorship\Model\Entity\SponsorLead;

class SponsorLeadsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('sponsor_leads');
        $this->setPrimaryKey('id');
        $this->setEntityClass(SponsorLead::class);
        $this->addBehavior('Timestamp');
    }

    public function validationDefault(Validator $validator): Validator
    {
        return $validator
            ->requirePresence('name', 'create', 'Nama wajib diisi.')->notEmptyString('name', 'Nama wajib diisi.')->maxLength('name', 120)
            ->requirePresence(
                'company',
                'create',
                'Perusahaan/instansi wajib diisi.',
            )->notEmptyString('company', 'Perusahaan/instansi wajib diisi.')->maxLength('company', 160)
            ->requirePresence(
                'email',
                'create',
                'E-mail wajib diisi.',
            )->notEmptyString('email', 'E-mail wajib diisi.')->email('email', false, 'E-mail tidak valid.')->maxLength('email', 190)
            ->allowEmptyString('job_title')->maxLength('job_title', 120)
            ->allowEmptyString('phone')->maxLength('phone', 40)
            ->add('phone', 'format', ['rule' => ['custom', '/^[0-9+()\-\s.]{6,40}$/'], 'message' => 'Nomor telepon tidak valid.'])
            ->allowEmptyString('package_pref')->maxLength('package_pref', 40)
            ->allowEmptyString('message')->maxLength('message', 3000);
    }

    /** Penguncian optimis (pola sama dengan Users/Agendas). */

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

    public function getLive(int $id): SponsorLead
    {
        $l = $this->find()->where(['SponsorLeads.id' => $id, 'SponsorLeads.deleted IS' => null])->first();
        if (!$l instanceof SponsorLead) {
            throw new RecordNotFoundException('Data tidak ditemukan.');
        }

        return $l;
    }
}
