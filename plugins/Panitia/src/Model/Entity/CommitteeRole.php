<?php
declare(strict_types=1);

namespace Panitia\Model\Entity;

use Cake\ORM\Entity;

/**
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property int $sort
 * @property list<\Panitia\Model\Entity\CommitteeMember>|null $committee_members
 */
class CommitteeRole extends Entity
{
    protected array $_accessible = ['*' => false];
}
