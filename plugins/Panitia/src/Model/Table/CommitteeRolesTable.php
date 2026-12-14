<?php
declare(strict_types=1);

namespace Panitia\Model\Table;

use Cake\ORM\Table;
use Panitia\Model\Entity\CommitteeRole;

class CommitteeRolesTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('committee_roles');
        $this->setPrimaryKey('id');
        $this->setEntityClass(CommitteeRole::class);
        $this->hasMany('CommitteeMembers', ['className' => 'Panitia.CommitteeMembers', 'foreignKey' => 'role_id']);
    }
}
