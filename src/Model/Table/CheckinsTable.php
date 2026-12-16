<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\Checkin;
use Cake\ORM\Table;

class CheckinsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('checkins');
        $this->setPrimaryKey('id');
        $this->setEntityClass(Checkin::class);
        $this->addBehavior('Timestamp', ['events' => ['Model.beforeSave' => ['created' => 'new']]]);
        $this->belongsTo('Invitations', ['foreignKey' => 'invitation_id']);
        $this->belongsTo('Users', ['foreignKey' => 'user_id']);
    }
}
