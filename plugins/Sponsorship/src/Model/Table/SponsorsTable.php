<?php
declare(strict_types=1);

namespace Sponsorship\Model\Table;

use ArrayObject;
use Cake\Datasource\EntityInterface;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\Event\EventInterface;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;
use Sponsorship\Model\Entity\Sponsor;

class SponsorsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('sponsors');
        $this->setPrimaryKey('id');
        $this->setEntityClass(Sponsor::class);
        $this->addBehavior('Timestamp');
    }

    public function validationDefault(Validator $validator): Validator
    {
        return $validator
            ->requirePresence('name', 'create', 'Nama sponsor wajib diisi.')->notEmptyString('name', 'Nama sponsor wajib diisi.')->maxLength('name', 160)
            ->allowEmptyString('website')->maxLength('website', 300)
            ->add('website', 'url', ['rule' => ['custom', '#^https?://[^\s<>"]+$#i'], 'message' => 'Situs harus diawali http:// atau https://.'])
            ->requirePresence('package_slug', 'create', 'Paket wajib dipilih.')
            ->inList('package_slug', array_keys(Sponsor::RULES), 'Paket tidak valid.')
            ->allowEmptyString('agenda_slugs')->maxLength('agenda_slugs', 300)
            ->allowEmptyString('sort')->integer('sort');
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        // Jumlah agenda pilihan tidak boleh melebihi hak paket (mis. Gold maksimal 3).
        $rules->add(function (EntityInterface $e): bool|string {
            $max = Sponsor::RULES[(string)$e->get('package_slug')]['max'] ?? 0;
            $n = count(array_filter(explode(',', (string)$e->get('agenda_slugs'))));
            $all = Sponsor::RULES[(string)$e->get('package_slug')]['all'] ?? false;

            return $all || $n <= $max ? true : 'Paket ini hanya mendapat ' . $max . ' agenda pilihan.';
        }, 'agendaLimit', ['errorField' => 'agenda_slugs']);

        return $rules;
    }

    /**
     * @param \Cake\Event\EventInterface<\Cake\ORM\Table> $event
     * @param \ArrayObject<string, mixed> $data
     * @param \ArrayObject<string, mixed> $options
     */
    public function beforeMarshal(EventInterface $event, ArrayObject $data, ArrayObject $options): void
    {
        if (array_key_exists('agenda_slugs', (array)$data)) {
            $v = $data['agenda_slugs'];
            $list = is_array($v) ? $v : explode(',', trim((string)$v, ','));
            $list = array_values(array_unique(array_filter(
                array_map('strval', $list),
                static fn(string $s): bool => (bool)preg_match('/^[a-z0-9-]{1,60}$/', $s),
            )));
            $data['agenda_slugs'] = $list === [] ? null : ',' . implode(',', $list) . ',';
        }
        if (array_key_exists('published', (array)$data)) {
            $data['published'] = (string)$data['published'] === '1';
        }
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

    public function getLive(int $id): Sponsor
    {
        $s = $this->find()->where(['id' => $id, 'deleted IS' => null])->first();
        if (!$s instanceof Sponsor) {
            throw new RecordNotFoundException('Sponsor tidak ditemukan.');
        }

        return $s;
    }
}
