<?php
declare(strict_types=1);

namespace Sponsorship\Model\Table;

use Cake\ORM\Table;

class ProposalDownloadsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('proposal_downloads');
        $this->setPrimaryKey('id');
    }
}
