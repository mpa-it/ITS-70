<?php
declare(strict_types=1);

namespace App\Controller;

use Agenda\Model\Entity\Agenda;
use App\Service\AuditLogger;
use App\Service\Clock;
use App\Service\Invitations;
use App\Service\RateLimiter;
use App\Service\Settings;
use App\Service\SpamGuard;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;

/**
 * Halaman undangan pribadi (/u/{token}) dan pendaftaran Civil Bukber dari situs (bila bendera fitur menyala).
 * Halaman undangan tidak diindeks, tidak di-cache, dan tidak mengirim Referer (token ada di URL).
 */
class UndanganController extends AppController
{
    public function view(string $token): Response
    {
        $ip = $this->request->clientIp();
        if (!(new RateLimiter())->allow('undangan_view', $ip, 120, 3600)) {
            return $this->response->withStatus(429)->withStringBody('Terlalu banyak permintaan. Coba lagi nanti.');
        }
        $svc = new Invitations();
        $inv = $svc->findByToken($token);
        if ($inv === null) {
            throw new NotFoundException();
        }
        $this->viewBuilder()->setLayout('public');
        $this->set([
            'inv' => $inv, 'link' => Invitations::url($token), 'agenda' => $this->agenda(),
        ]);
        $this->response = $this->response
            ->withHeader('Cache-Control', 'no-store, private')
            ->withHeader('Referrer-Policy', 'no-referrer')
            ->withHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');

        return $this->render();
    }

    /** Formulir pendaftaran: data minimum, persetujuan PDP, anti-spam; hasilnya menunggu persetujuan panitia. */
    public function rsvp(): ?Response
    {
        if (!(new Settings())->flag('feature.bukber_rsvp')) {
            throw new NotFoundException();
        }
        $this->viewBuilder()->setLayout('public');
        $guard = new SpamGuard();
        $errors = [];
        $old = [];
        if ($this->request->is('post')) {
            $data = (array)$this->request->getData();
            $ip = $this->request->clientIp();
            $why = $guard->check($data, 'bukber_rsvp', $ip);
            $old = $data;
            if ($why !== null) {
                (new AuditLogger())->log('bukber.rsvp', null, 'Invitations', null, ['ditolak' => $why], $ip);
                $this->Flash->error('Formulir tidak dapat dikirim. Muat ulang halaman, tunggu beberapa detik, lalu coba lagi.');
            } elseif ((string)($data['consent'] ?? '') !== '1') {
                $errors['consent'] = 'Persetujuan pemrosesan data wajib dicentang.';
            } else {
                $svc = new Invitations();
                $t = $svc->table();
                $quota = max(1, (int)($data['quota'] ?? 1));
                $kind = $quota > 1 ? 'kelompok' : 'individu';
                $inv = $t->newInvitation([
                    'name' => trim((string)($data['name'] ?? '')), 'angkatan' => trim((string)($data['angkatan'] ?? '')) ?: null,
                    'phone' => trim((string)($data['phone'] ?? '')) ?: null,
                    'email' => mb_strtolower(trim((string)($data['email'] ?? ''))) ?: null,
                    'quota' => $quota, 'kind' => $kind,
                ]);
                if ($inv->phone === null) {
                    $inv->setError('phone', ['Nomor WhatsApp wajib diisi agar panitia dapat mengirim undangan.']);
                }
                if ($quota > 6) {
                    $inv->setError('quota', ['Pendaftaran di situs maksimal 6 orang per kelompok. Hubungi panitia untuk rombongan lebih besar.']);
                }
                $inv->patch(
                    [
                        'code' => $svc->newCode(),
                        'status' => 'pending',
                        'source' => 'rsvp',
                        'event_slug' => Invitations::EVENT,
                        'consent_at' => Clock::now(),
                    ],
                    ['guard' => false],
                );
                if (!$inv->hasErrors() && $t->save($inv)) {
                    (new AuditLogger())->log('bukber.rsvp', null, 'Invitations', $inv->id, ['kode' => $inv->code], $ip);

                    return $this->redirect('/bukber/terima-kasih');
                }
                foreach ($inv->getErrors() as $field => $msgs) {
                    $errors[$field] = (string)array_values((array)$msgs)[0];
                }
            }
        }
        $this->set(['timeToken' => $guard->issueTimeToken(), 'errors' => $errors, 'old' => $old, 'agenda' => $this->agenda(), 'max' => 6]);

        return null;
    }

    public function thanks(): void
    {
        if (!(new Settings())->flag('feature.bukber_rsvp')) {
            throw new NotFoundException();
        }
        $this->viewBuilder()->setLayout('public');
        $this->set('agenda', $this->agenda());
    }

    private function agenda(): ?Agenda
    {
        $a = $this->fetchTable('Agenda.Agendas')->find('published')->where(['Agendas.slug' => 'bukber'])->first();

        return $a instanceof Agenda ? $a : null;
    }
}
