<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\Setting;
use Cake\ORM\Table;

class SettingsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('settings');
        $this->setPrimaryKey('id');
        $this->setEntityClass(Setting::class);
    }
}
