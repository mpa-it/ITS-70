<?php
declare(strict_types=1);

namespace Konten\Model\Table;

use Cake\Datasource\EntityInterface;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\Event\EventInterface;
use Cake\ORM\Table;
use Cake\Validation\Validator;
use Konten\Model\Entity\ContentItem;

class ContentItemsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('content_items');
        $this->setPrimaryKey('id');
        $this->setEntityClass(ContentItem::class);
        $this->addBehavior('Timestamp');
    }

    public function validationDefault(Validator $validator): Validator
    {
        return $validator
            ->requirePresence('title', 'create', 'Judul wajib diisi.')->notEmptyString('title', 'Judul wajib diisi.')->maxLength('title', 160)
            ->requirePresence('platform', 'create')->inList('platform', array_keys(ContentItem::PLATFORMS), 'Platform tidak valid.')
            ->requirePresence('scheduled_on', 'create')->date('scheduled_on', ['ymd'], 'Tanggal tidak valid.')
            ->requirePresence('status', 'create')->inList('status', array_keys(ContentItem::STATUSES), 'Status tidak valid.')
            ->allowEmptyString('agenda_slug')->maxLength('agenda_slug', 80)
            ->allowEmptyString('caption')->maxLength('caption', 5000)
            ->allowEmptyString('notes')->maxLength('notes', 5000);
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

    public function getLive(int $id): ContentItem
    {
        $i = $this->find()->where(['ContentItems.id' => $id, 'ContentItems.deleted IS' => null])->first();
        if (!$i instanceof ContentItem) {
            throw new RecordNotFoundException('Konten tidak ditemukan.');
        }

        return $i;
    }
}
