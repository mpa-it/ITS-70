<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;

class RateHitsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('rate_hits');
        $this->setPrimaryKey('id');
    }
}
