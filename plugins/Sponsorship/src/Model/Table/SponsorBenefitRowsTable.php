<?php
declare(strict_types=1);

namespace Sponsorship\Model\Table;

use Cake\ORM\Table;
use Sponsorship\Model\Entity\SponsorBenefitRow;

class SponsorBenefitRowsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('sponsor_benefit_rows');
        $this->setPrimaryKey('id');
        $this->setEntityClass(SponsorBenefitRow::class);
        $this->addBehavior('Timestamp');
    }
}
