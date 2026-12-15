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
use Cake\I18n\Date;

class AgendasController extends AppController
{
    use AgendaTablesTrait;

    /** Filter tampilan daftar agenda (nilai query ?tampil=). */
    public const FILTERS = ['semua' => 'Semua', 'mendatang' => 'Mendatang', 'selesai' => 'Selesai'];

    public function index(): void
    {
        $all = $this->publishedAgendas();
        $states = AgendaTimeline::states($all, $this->today());
        $filter = (string)$this->request->getQuery('tampil', 'semua');
        if (!isset(self::FILTERS[$filter])) {
            $filter = 'semua';
        }
        $done = array_values(array_filter($all, fn($a) => $states[$a->id] === 'done'));
        $upcoming = array_values(array_filter($all, fn($a) => $states[$a->id] !== 'done'));
        $list = match ($filter) {
            'mendatang' => $upcoming,
            'selesai' => $done,
            default => $all,
        };
        $this->viewBuilder()->setLayout('public');
        $this->set([
            'agendas' => $list, 'states' => $states, 'labels' => AgendaTimeline::LABEL,
            'filter' => $filter, 'filters' => self::FILTERS,
            'counts' => ['semua' => count($all), 'mendatang' => count($upcoming), 'selesai' => count($done)],
            'nextAgenda' => $upcoming[0] ?? null,
        ]);
    }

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
        $states = AgendaTimeline::states($all, $this->today());
        $this->viewBuilder()->setLayout('public');
        $this->set([
            'agenda' => $agenda, 'all' => $all, 'states' => $states, 'labels' => AgendaTimeline::LABEL,
            'state' => $states[$agenda->id] ?? 'soon',
            'prev' => $all[$idx - 1] ?? null, 'next' => $all[$idx + 1] ?? null,
        ]);
    }

    private function today(): Date
    {
        return new Date(Clock::now()->setTimezone('Asia/Jakarta')->format('Y-m-d'));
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
