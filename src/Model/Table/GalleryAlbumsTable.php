<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\GalleryAlbum;
use Cake\Datasource\EntityInterface;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\Event\EventInterface;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class GalleryAlbumsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('gallery_albums');
        $this->setPrimaryKey('id');
        $this->setEntityClass(GalleryAlbum::class);
        $this->addBehavior('Timestamp');
    }

    public function validationDefault(Validator $validator): Validator
    {
        return $validator
            ->requirePresence('title', 'create', 'Judul album wajib diisi.')->notEmptyString('title', 'Judul album wajib diisi.')->maxLength('title', 180)
            ->allowEmptyString('description')->maxLength('description', 3000)
            ->allowEmptyDate('event_date')->date('event_date', ['ymd'], 'Tanggal tidak valid.')
            ->allowEmptyString('agenda_slug')->maxLength('agenda_slug', 80);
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

    public function getLive(int $id): GalleryAlbum
    {
        $a = $this->find()->where(['id' => $id, 'deleted IS' => null])->first();
        if (!$a instanceof GalleryAlbum) {
            throw new RecordNotFoundException('Album tidak ditemukan.');
        }

        return $a;
    }
}
