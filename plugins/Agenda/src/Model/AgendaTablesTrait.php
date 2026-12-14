<?php
declare(strict_types=1);

namespace Agenda\Model;

use Agenda\Model\Entity\Agenda;
use Agenda\Model\Table\AgendasTable;
use Cake\ORM\Locator\LocatorAwareTrait;
use LogicException;

/** Akses bertipe ke AgendasTable (menjaga PHPStan level 8 tanpa baseline). */
trait AgendaTablesTrait
{
    use LocatorAwareTrait;

    protected function agendas(): AgendasTable
    {
        $t = $this->fetchTable('Agenda.Agendas');
        if (!$t instanceof AgendasTable) {
            throw new LogicException('AgendasTable tidak terdaftar.');
        }

        return $t;
    }

    /** @return list<\Agenda\Model\Entity\Agenda> */
    protected function publishedAgendas(): array
    {
        $out = [];
        foreach ($this->agendas()->find('published')->all() as $a) {
            if ($a instanceof Agenda) {
                $out[] = $a;
            }
        }

        return $out;
    }
}
