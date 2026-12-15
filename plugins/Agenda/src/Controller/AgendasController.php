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
    public const FILTERS = ['semua' => 'Semua', 'mendatang' => 'Akan Datang', 'berlangsung' => 'Sedang Berlangsung', 'selesai' => 'Selesai'];

    public function index(): void
    {
        $all = $this->publishedAgendas();
        $states = AgendaTimeline::states($all, $this->today());
        $filter = (string)$this->request->getQuery('tampil', 'semua');
        if (!isset(self::FILTERS[$filter])) {
            $filter = 'semua';
        }
        $byPhase = ['mendatang' => [], 'berlangsung' => [], 'selesai' => []];
        foreach ($all as $a) {
            $byPhase[AgendaTimeline::PHASE[$states[$a->id]]][] = $a;
        }
        $list = $filter === 'semua' ? $all : $byPhase[$filter];
        $this->viewBuilder()->setLayout('public');
        $this->set([
            'agendas' => $list, 'all' => $all, 'states' => $states, 'labels' => AgendaTimeline::LABEL,
            'filter' => $filter, 'filters' => self::FILTERS,
            'counts' => ['semua' => count($all)] + array_map('count', $byPhase),
            'nextAgenda' => $byPhase['berlangsung'][0] ?? $byPhase['mendatang'][0] ?? null,
            'progress' => AgendaTimeline::progress($all, $states, $this->today()),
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
            'progress' => AgendaTimeline::progress($all, $states, $this->today()), 'position' => $idx + 1,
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
