<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;

/** Kode cadangan 2FA (hanya HMAC). */
class UserBackupCodesTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('user_backup_codes');
        $this->setPrimaryKey('id');
    }
}
