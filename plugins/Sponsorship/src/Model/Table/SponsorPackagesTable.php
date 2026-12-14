<?php
declare(strict_types=1);

namespace Sponsorship\Model\Table;

use Cake\ORM\Table;
use Sponsorship\Model\Entity\SponsorPackage;

class SponsorPackagesTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('sponsor_packages');
        $this->setPrimaryKey('id');
        $this->setEntityClass(SponsorPackage::class);
        $this->addBehavior('Timestamp');
    }
}
