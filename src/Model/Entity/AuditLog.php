<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $action
 * @property string|null $entity
 * @property string|null $entity_id
 * @property string|null $context
 * @property string|null $ip_hash
 * @property string $prev_hash
 * @property string $row_hash
 * @property \Cake\I18n\DateTime $created
 */
class AuditLog extends Entity
{
}
