<?php
declare(strict_types=1);

namespace Agenda\View\Cell;

use Cake\View\Cell;

class FooterAgendasCell extends Cell
{
    public function display(): void
    {
        $this->set('agendas', $this->fetchTable('Agenda.Agendas')->find('published')->all());
    }
}
