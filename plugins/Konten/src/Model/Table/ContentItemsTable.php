<?php
declare(strict_types=1);

namespace Konten\Model\Table;

use ArrayObject;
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
        $url = ['rule' => ['custom', '#^https?://[^\s<>"]+$#i'], 'message' => 'Tautan harus diawali http:// atau https://.'];

        return $validator
            ->requirePresence('title', 'create', 'Judul wajib diisi.')->notEmptyString('title', 'Judul wajib diisi.')->maxLength('title', 160)
            ->allowEmptyString('topic')->maxLength('topic', 200)
            ->allowEmptyString('pillar_id')->integer('pillar_id')
            ->allowEmptyString('sub_pillar')->maxLength('sub_pillar', 60)
            ->allowEmptyString('channels')->maxLength('channels', 200)
            ->allowEmptyString('format_detail')->maxLength('format_detail', 200)
            ->allowEmptyString('pic_ids')->maxLength('pic_ids', 200)
            ->allowEmptyString('cta')->maxLength('cta', 255)
            ->allowEmptyString('revision_notes')->maxLength('revision_notes', 5000)
            ->allowEmptyString('link_draft')->maxLength('link_draft', 500)->add('link_draft', 'url', $url)
            ->allowEmptyString('link_ref')->maxLength('link_ref', 500)->add('link_ref', 'url', $url)
            ->allowEmptyString('link_published')->maxLength('link_published', 500)->add('link_published', 'url', $url)
            ->requirePresence('platform', 'create', 'Pilih minimal satu kanal.')->notEmptyString('platform', 'Pilih minimal satu kanal.')->inList(
                'platform',
                array_keys(ContentItem::PLATFORMS),
                'Platform tidak valid.',
            )
            ->requirePresence('scheduled_on', 'create')->date('scheduled_on', ['ymd'], 'Tanggal tidak valid.')
            ->requirePresence('status', 'create')->inList('status', array_keys(ContentItem::STATUSES), 'Status tidak valid.')
            ->allowEmptyString('agenda_slug')->maxLength('agenda_slug', 80)
            ->allowEmptyString('caption')->maxLength('caption', 5000)
            ->allowEmptyString('notes')->maxLength('notes', 5000);
    }

    /**
     * Normalisasi input formulir: kanal & PIC (array) -> ",A,B," (daftar putih), platform diturunkan dari kanal.
     *
     * @param \Cake\Event\EventInterface<\Cake\ORM\Table> $event
     * @param \ArrayObject<string, mixed> $data
     * @param \ArrayObject<string, mixed> $options
     */
    public function beforeMarshal(EventInterface $event, ArrayObject $data, ArrayObject $options): void
    {
        if (array_key_exists('channels', (array)$data) && !is_array($data['channels'])) {
            $data['channels'] = (string)$data['channels'] === '' ? [] : explode(',', trim((string)$data['channels'], ','));
        }
        if (isset($data['channels']) && is_array($data['channels'])) {
            $codes = array_values(array_intersect(array_keys(ContentItem::CHANNELS), array_map('strval', $data['channels'])));
            $data['channels'] = $codes === [] ? null : ',' . implode(',', $codes) . ',';
            if (empty($data['platform'])) {
                $platforms = array_values(array_unique(array_map(static fn(string $c): string => ContentItem::CHANNEL_PLATFORM[$c], $codes)));
                if ($platforms !== []) {
                    $data['platform'] = count($platforms) === 1 ? $platforms[0] : 'multi';
                }
            }
        }
        if (array_key_exists('pic_ids', (array)$data) && !is_array($data['pic_ids'])) {
            $data['pic_ids'] = (string)$data['pic_ids'] === '' ? [] : explode(',', trim((string)$data['pic_ids'], ','));
        }
        if (isset($data['pic_ids']) && is_array($data['pic_ids'])) {
            $ids = array_values(array_unique(array_filter(array_map('intval', $data['pic_ids']), static fn(int $v): bool => $v > 0)));
            sort($ids);
            $data['pic_ids'] = $ids === [] ? null : ',' . implode(',', $ids) . ',';
        }
        if (array_key_exists('pillar_id', (array)$data) && ($data['pillar_id'] === '' || $data['pillar_id'] === '0')) {
            $data['pillar_id'] = null;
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

    /** Konten aktif (tidak dihapus dan tidak diarsipkan); $archived = true untuk konten yang diarsipkan. */
    public function getLive(int $id, bool $archived = false): ContentItem
    {
        $q = $this->find()->where(['ContentItems.id' => $id, 'ContentItems.deleted IS' => null]);
        $q->where($archived ? ['ContentItems.archived IS NOT' => null] : ['ContentItems.archived IS' => null]);
        $i = $q->first();
        if (!$i instanceof ContentItem) {
            throw new RecordNotFoundException('Konten tidak ditemukan.');
        }

        return $i;
    }
}
