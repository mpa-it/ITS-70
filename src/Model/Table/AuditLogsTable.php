<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\AuditLog;
use Cake\Datasource\EntityInterface;
use Cake\Event\EventInterface;
use Cake\ORM\Table;
use LogicException;

/** Append-only: update dan delete ditolak di lapisan model. */
class AuditLogsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('audit_logs');
        $this->setPrimaryKey('id');
        $this->setEntityClass(AuditLog::class);
    }

    /** @param \Cake\Event\EventInterface<\Cake\ORM\Table> $event */
    public function beforeSave(EventInterface $event, EntityInterface $entity): void
    {
        if (!$entity->isNew()) {
            $event->stopPropagation();
            throw new LogicException('Log audit tidak dapat diubah.');
        }
    }

    /** @param \Cake\Event\EventInterface<\Cake\ORM\Table> $event */
    public function beforeDelete(EventInterface $event, EntityInterface $entity): void
    {
        $event->stopPropagation();
        throw new LogicException('Log audit tidak dapat dihapus.');
    }
}
