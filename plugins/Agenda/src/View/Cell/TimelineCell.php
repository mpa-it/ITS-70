<?php
declare(strict_types=1);

namespace Agenda\View\Cell;

use Agenda\Model\AgendaTablesTrait;
use Agenda\Service\AgendaTimeline;
use App\Service\Clock;
use Cake\I18n\Date;
use Cake\View\Cell;

/** Lengkung jembatan + daftar baris stasiun. Seluruhnya dihitung dari data agenda. */
class TimelineCell extends Cell
{
    use AgendaTablesTrait;

    public function display(): void
    {
        $agendas = $this->publishedAgendas();
        $today = new Date(Clock::now()->setTimezone('Asia/Jakarta')->format('Y-m-d'));
        $states = AgendaTimeline::states($agendas, $today);
        $this->set([
            'agendas' => $agendas,
            'states' => $states,
            'labels' => AgendaTimeline::LABEL,
            'progress' => AgendaTimeline::progress($agendas, $states, $today),
        ]);
    }
}
