<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\NewsPost;
use App\Service\Clock;
use Cake\Datasource\EntityInterface;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\Event\EventInterface;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class NewsPostsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('news_posts');
        $this->setPrimaryKey('id');
        $this->setEntityClass(NewsPost::class);
        $this->addBehavior('Timestamp');
    }

    public function validationDefault(Validator $validator): Validator
    {
        return $validator
            ->requirePresence('title', 'create', 'Judul wajib diisi.')->notEmptyString('title', 'Judul wajib diisi.')->maxLength('title', 180)
            ->allowEmptyString('excerpt')->maxLength('excerpt', 300, 'Ringkasan maksimal 300 karakter.')
            ->allowEmptyString('body')->maxLength('body', 30000)
            ->allowEmptyString('cover_alt')->maxLength('cover_alt', 200)
            ->allowEmptyString('agenda_slug')->maxLength('agenda_slug', 80);
    }

    /**
     * Berita terbit (publik): status published, tidak dihapus, waktu terbit sudah lewat.
     *
     * @param \Cake\ORM\Query\SelectQuery<\Cake\Datasource\EntityInterface> $query
     * @return \Cake\ORM\Query\SelectQuery<\Cake\Datasource\EntityInterface>
     */
    public function findPublic(SelectQuery $query): SelectQuery
    {
        return $query->where(['NewsPosts.status' => 'published', 'NewsPosts.deleted IS' => null, 'NewsPosts.published_at <=' => Clock::now()])
            ->orderBy(['NewsPosts.published_at' => 'DESC', 'NewsPosts.id' => 'DESC']);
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

    public function getLive(int $id): NewsPost
    {
        $p = $this->find()->where(['id' => $id, 'deleted IS' => null])->first();
        if (!$p instanceof NewsPost) {
            throw new RecordNotFoundException('Berita tidak ditemukan.');
        }

        return $p;
    }
}
