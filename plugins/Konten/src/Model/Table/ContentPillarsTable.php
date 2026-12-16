<?php
declare(strict_types=1);

namespace Konten\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;
use Konten\Model\Entity\ContentPillar;

class ContentPillarsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('content_pillars');
        $this->setPrimaryKey('id');
        $this->setDisplayField('name');
        $this->setEntityClass(ContentPillar::class);
        $this->addBehavior('Timestamp');
    }

    public function validationDefault(Validator $validator): Validator
    {
        return $validator
            ->requirePresence('name', 'create', 'Nama wajib diisi.')->notEmptyString('name', 'Nama wajib diisi.')->maxLength('name', 80)
            ->allowEmptyString('sort')->integer('sort');
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->isUnique(['name'], 'Nama sudah ada.'));

        return $rules;
    }

    /**
     * Nama -> id (yang aktif dan nonaktif), untuk impor dan tampilan.
     *
     * @return array<int, string>
     */
    public function options(bool $activeOnly = false): array
    {
        $out = [];
        $q = $this->find()->orderBy(['sort' => 'ASC', 'name' => 'ASC']);
        if ($activeOnly) {
            $q->where(['active' => true]);
        }
        foreach ($q->all() as $r) {
            if ($r instanceof ContentPillar) {
                $out[$r->id] = $r->name;
            }
        }

        return $out;
    }
}
