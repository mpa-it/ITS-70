<?php
declare(strict_types=1);

namespace Sponsorship\Controller;

use Agenda\Model\Entity\Agenda;
use App\Controller\AppController;
use App\Service\AuditLogger;
use App\Service\Clock;
use App\Service\IdempotencyGuard;
use App\Service\RateLimiter;
use App\Service\SpamGuard;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;
use Cake\I18n\Date;
use Sponsorship\Model\SponsorTablesTrait;
use Sponsorship\Service\DownloadLog;
use Sponsorship\Service\LeadService;
use Sponsorship\Service\ProposalLink;
use Sponsorship\Service\ProposalStorage;

class SponsorshipController extends AppController
{
    use SponsorTablesTrait;

    public function index(): ?Response
    {
        $this->viewBuilder()->setLayout('public');
        $guard = new SpamGuard();
        $errors = [];
        $old = [];
        if ($this->request->is('post')) {
            $data = $this->request->getData();
            $ip = $this->request->clientIp();
            $why = $guard->check($data, 'sponsor_form', $ip);
            if ($why !== null) {
                // Pesan generik: tidak membocorkan aturan deteksi ke bot. Penolakan dicatat untuk pemantauan.
                (new AuditLogger())->log('sponsor.rejected', null, 'SponsorLeads', null, ['why' => $why], $ip);
                $this->Flash->error('Formulir tidak dapat dikirim. Muat ulang halaman, tunggu beberapa detik, lalu coba lagi.');
                $old = $data;
            } else {
                $res = (new LeadService())->submit(
                    array_intersect_key($data, array_flip(['name', 'company', 'job_title', 'email', 'phone', 'package_pref', 'message'])),
                    (string)($data['idem'] ?? ''),
                    $ip,
                    (string)($data['consent'] ?? '') === '1',
                    (string)($data['want_proposal'] ?? '') === '1',
                );
                if ($res['status'] === 'created' || $res['status'] === 'duplicate') {
                    return $this->redirect('/sponsorship/terima-kasih');
                }
                $errors = $res['errors'];
                $old = $data;
            }
        }
        $this->set([
            'packages' => $this->packages(), 'rows' => $this->benefitRows(), 'agendas' => $this->agendaList(),
            'idem' => (new IdempotencyGuard())->issue(), 'timeToken' => $guard->issueTimeToken(),
            'errors' => $errors, 'old' => $old,
        ]);

        return null;
    }

    /**
     * Agenda yang masih bisa disponsori (belum lewat, WIB). Agenda yang sudah selesai tetap ada di /agenda sebagai riwayat.
     *
     * @return list<\Agenda\Model\Entity\Agenda>
     */
    private function agendaList(): array
    {
        $today = new Date(Clock::now()->setTimezone('Asia/Jakarta')->format('Y-m-d'));
        $out = [];
        foreach ($this->fetchTable('Agenda.Agendas')->find('published')->all() as $a) {
            if ($a instanceof Agenda && !$a->lastDay()->lessThan($today)) {
                $out[] = $a;
            }
        }

        return $out;
    }

    public function thanks(): void
    {
        $this->viewBuilder()->setLayout('public');
    }

    /** Unduh via tautan bertanda tangan. Semua kegagalan -> 404 yang sama (tidak membocorkan alasan). */
    public function proposal(string $token): Response
    {
        $ip = $this->request->clientIp();
        if (!(new RateLimiter())->allow('proposal_dl', $ip, 30, 3600)) {
            return $this->response->withStatus(429)->withStringBody('Terlalu banyak permintaan.');
        }
        $leadId = ProposalLink::verify($token);
        $storage = new ProposalStorage();
        if ($leadId === null || !$storage->exists()) {
            throw new NotFoundException();
        }
        try {
            $this->leads()->getLive($leadId);
        } catch (RecordNotFoundException) {
            throw new NotFoundException();
        }
        (new DownloadLog())->record($leadId, 'link', $ip);

        return $this->response
            ->withFile($storage->path(), ['download' => true, 'name' => 'Proposal-Sponsorship-70th-Teknik-Sipil-ITS.pdf'])
            ->withHeader('Cache-Control', 'private, no-store')
            ->withHeader('X-Robots-Tag', 'noindex, nofollow');
    }
}
