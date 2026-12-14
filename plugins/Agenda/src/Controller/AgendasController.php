<?php
declare(strict_types=1);

namespace Agenda\Controller;

use Agenda\Model\AgendaTablesTrait;
use Agenda\Service\AgendaTimeline;
use App\Controller\AppController;
use App\Service\Clock;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;

class AgendasController extends AppController
{
    use AgendaTablesTrait;

    public function view(string $slug): void
    {
        $t = $this->agendas();
        try {
            $agenda = $t->getBySlug($slug);
        } catch (RecordNotFoundException) {
            throw new NotFoundException();
        }
        $all = $this->publishedAgendas();
        $idx = 0;
        foreach ($all as $i => $a) {
            if ($a->id === $agenda->id) {
                $idx = $i;
            }
        }
        $this->viewBuilder()->setLayout('public');
        $this->set([
            'agenda' => $agenda, 'all' => $all,
            'prev' => $all[$idx - 1] ?? null, 'next' => $all[$idx + 1] ?? null,
        ]);
    }

    public function ics(string $slug): Response
    {
        try {
            $agenda = $this->agendas()->getBySlug($slug);
        } catch (RecordNotFoundException) {
            throw new NotFoundException();
        }
        $host = (string)($this->request->getUri()->getHost() ?: 'localhost');
        $body = AgendaTimeline::ics($agenda, $host, Clock::now()->format('Ymd\THis\Z'));

        return $this->response->withType('text/calendar')
            ->withHeader('Content-Disposition', 'attachment; filename="70th-' . $agenda->slug . '.ics"')
            ->withStringBody($body);
    }
}
