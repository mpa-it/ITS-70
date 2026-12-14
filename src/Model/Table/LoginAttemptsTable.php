<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;

class LoginAttemptsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('login_attempts');
        $this->setPrimaryKey('id');
    }
}
