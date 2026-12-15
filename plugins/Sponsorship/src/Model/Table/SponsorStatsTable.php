<?php
declare(strict_types=1);

namespace Sponsorship\Model\Table;

use Cake\ORM\Table;

/** Statistik agregat harian per sponsor (tayangan & klik); tidak menyimpan data pengunjung. */
class SponsorStatsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('sponsor_stats');
        $this->setPrimaryKey('id');
    }
}
