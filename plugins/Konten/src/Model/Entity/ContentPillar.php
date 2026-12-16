<?php
declare(strict_types=1);

namespace Konten\Model\Entity;

use Cake\ORM\Entity;

/**
 * Master data kalender konten (dikelola admin).
 *
 * @property int $id
 * @property string $name
 * @property int $sort
 * @property bool $active
 */
class ContentPillar extends Entity
{
    protected array $_accessible = ['*' => false, 'name' => true, 'sort' => true, 'active' => true];
}
