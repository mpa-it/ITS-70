<?php
declare(strict_types=1);

namespace Sponsorship\Controller\Admin;

use App\Controller\Admin\AppController;
use App\Service\AuditLogger;
use App\Service\Outbox;
use App\Service\OutboxSender;
use App\Site;
use Cake\Http\Response;
use Sponsorship\Model\Entity\SponsorLead;
use Sponsorship\Model\SponsorTablesTrait;

/**
 * Email & Outbox (Super Admin + Admin). Log seluruh email (isi tidak ditampilkan di daftar karena memuat data pribadi)
 * dan email manual ke segmen calon sponsor. Pengaman: pratinjau, kirim uji ke email sendiri, konfirmasi jumlah penerima,
 * satu email per penerima per isi (dedupe), maksimal 300 penerima, tercatat di audit log. Pengiriman tetap lewat antrean.
 */
class OutboxController extends AppController
{
    use SponsorTablesTrait;

    public const STATUSES = ['PENDING' => 'Menunggu', 'SENT' => 'Terkirim', 'LOGGED' => 'Dicatat (SMTP belum aktif)', 'FAILED' => 'Gagal'];
    public const KINDS = [
        'lead_ack' => 'Tanda terima calon sponsor',
        'lead_notify' => 'Notifikasi panitia',
        'campaign' => 'Email manual',
        'campaign_test' => 'Email uji',
    ];
    private const MAX_RECIPIENTS = 300;
    private const PER_PAGE = 50;

    public function index(): void
    {
        $status = (string)$this->request->getQuery('status', '');
        $kind = (string)$this->request->getQuery('jenis', '');
        $t = $this->fetchTable('EmailOutbox');
        $base = $t->find();
        $counts = ['' => (clone $base)->count()];
        foreach (array_keys(self::STATUSES) as $k) {
            $counts[$k] = (clone $base)->where(['status' => $k])->count();
        }
        $q = (clone $base)->orderBy(['id' => 'DESC']);
        if (isset(self::STATUSES[$status])) {
            $q->where(['status' => $status]);
        } else {
            $status = '';
        }
        if (isset(self::KINDS[$kind])) {
            $q->where(['kind' => $kind]);
        } else {
            $kind = '';
        }
        $total = (clone $q)->count();
        $pages = max(1, (int)ceil($total / self::PER_PAGE));
        $page = min(max(1, (int)$this->request->getQuery('hal', 1)), $pages);
        $this->set([
            'rows' => $q->limit(self::PER_PAGE)->offset(($page - 1) * self::PER_PAGE)->all()->toList(),
            'smtp' => OutboxSender::isConfigured(), 'counts' => $counts, 'status' => $status, 'kind' => $kind,
            'page' => $page, 'pages' => $pages, 'total' => $total,
        ]);
    }

    public function compose(): ?Response
    {
        $data = [
            'segmen' => (string)$this->request->getData('segmen', ''), 'subjek' => trim((string)$this->request->getData('subjek', '')),
            'isi' => trim((string)$this->request->getData('isi', 'Halo {nama},' . "\n\n")),
        ];
        if (!isset($this->segments()[$data['segmen']])) {
            $data['segmen'] = 'all';
        }
        $recipients = $this->recipients($data['segmen']);
        $preview = null;
        $errors = [];
        if ($this->request->is('post')) {
            if ($data['subjek'] === '' || mb_strlen($data['subjek']) > 150) {
                $errors[] = 'Subjek wajib diisi (maks. 150 karakter).';
            }
            if (mb_strlen($data['isi']) < 10 || mb_strlen($data['isi']) > 8000) {
                $errors[] = 'Isi email minimal 10 dan maksimal 8.000 karakter.';
            }
            $action = (string)$this->request->getData('aksi');
            if ($errors === [] && $action === 'uji') {
                $me = $this->currentUser();
                (new Outbox())->enqueue(
                    'campaign-test:' . $me->id . ':' . sha1($data['subjek'] . $data['isi'] . microtime()),
                    'campaign_test',
                    $me->email,
                    '[UJI] ' . $data['subjek'],
                    $this->render1($data['isi'], $me->name),
                );
                (new AuditLogger())->log('email.test', $me->id, 'EmailOutbox', null, ['subjek' => $data['subjek']], $this->request->clientIp());
                $this->Flash->success('Email uji dimasukkan ke antrean untuk ' . $me->email . '.');
            } elseif ($errors === [] && $action === 'kirim') {
                $confirm = (int)$this->request->getData('konfirmasi');
                if ($recipients === []) {
                    $errors[] = 'Segmen ini tidak memiliki penerima.';
                } elseif (count($recipients) > self::MAX_RECIPIENTS) {
                    $errors[] = 'Maksimal ' . self::MAX_RECIPIENTS . ' penerima per pengiriman.';
                } elseif ($confirm !== count($recipients)) {
                    $errors[] = 'Ketik jumlah penerima (' . count($recipients) . ') untuk mengonfirmasi pengiriman.';
                } else {
                    $sig = sha1($data['subjek'] . "\n" . $data['isi']);
                    $queued = 0;
                    foreach ($recipients as $l) {
                        if (
                            (new Outbox())->enqueue(
                                'campaign:' . $sig . ':' . $l->id,
                                'campaign',
                                $l->email,
                                $data['subjek'],
                                $this->render1($data['isi'], $l->name),
                            )
                        ) {
                            $queued++;
                        }
                    }
                    (new AuditLogger())->log(
                        'email.campaign',
                        $this->currentUser()->id,
                        'EmailOutbox',
                        null,
                        ['segmen' => $data['segmen'], 'penerima' => count($recipients), 'baru' => $queued, 'subjek' => $data['subjek']],
                        $this->request->clientIp(),
                    );
                    $skipped = count($recipients) - $queued;
                    $note = $skipped > 0 ? ' (' . $skipped . ' dilewati karena isi yang sama sudah pernah dikirim ke penerima itu)' : '';
                    $this->Flash->success($queued . ' email dimasukkan ke antrean' . $note . '.');

                    return $this->redirect('/admin/outbox?jenis=campaign');
                }
            }
            if ($recipients !== []) {
                $preview = ['to' => $recipients[0]->email, 'body' => $this->render1($data['isi'], $recipients[0]->name)];
            }
        }
        $this->set([
            'data' => $data, 'segments' => $this->segments(), 'recipients' => $recipients, 'preview' => $preview, 'errors' => $errors,
            'smtp' => OutboxSender::isConfigured(), 'max' => self::MAX_RECIPIENTS, 'me' => $this->currentUser()->email,
        ]);

        return null;
    }

    /** @return array<string, string> */
    private function segments(): array
    {
        $out = ['all' => 'Semua calon sponsor (kecuali Ditutup)'];
        foreach (SponsorLead::STATUSES as $k => $v) {
            $out[$k] = 'Calon sponsor berstatus ' . $v;
        }
        $out['proposal'] = 'Calon sponsor yang meminta proposal';

        return $out;
    }

    /** @return list<\Sponsorship\Model\Entity\SponsorLead> */
    private function recipients(string $segment): array
    {
        $q = $this->leads()->find()->where(['deleted IS' => null])->orderBy(['id' => 'ASC']);
        if ($segment === 'all') {
            $q->where(['status !=' => 'closed']);
        } elseif ($segment === 'proposal') {
            $q->where(['want_proposal' => true, 'status !=' => 'closed']);
        } elseif (isset(SponsorLead::STATUSES[$segment])) {
            $q->where(['status' => $segment]);
        }
        $out = [];
        $seen = [];
        foreach ($q->all() as $l) {
            if ($l instanceof SponsorLead && !isset($seen[mb_strtolower($l->email)])) {
                $seen[mb_strtolower($l->email)] = true;
                $out[] = $l;
            }
        }

        return $out;
    }

    private function render1(string $body, string $name): string
    {
        return str_replace('{nama}', $name, $body) . "\n\n--\nPanitia 70th Teknik Sipil ITS\n" . Site::EMAIL . ' · WhatsApp ' . Site::WA_DISPLAY . "\n"
            . 'Anda menerima email ini karena mengajukan minat sponsorship di ' . Site::url()
                . '/sponsorship. Balas email ini bila tidak ingin dihubungi lagi.' . "\n";
    }
}
