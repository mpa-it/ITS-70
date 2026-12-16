<?php
declare(strict_types=1);

namespace Sponsorship\Controller\Admin;

use App\Controller\Admin\AppController;
use App\Service\AuditLogger;
use App\Service\Clock;
use App\Service\Settings;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\Http\Response;
use LogicException;
use Sponsorship\Model\Entity\SponsorLead;
use Sponsorship\Model\SponsorTablesTrait;

/** Super Admin + Admin. Data pribadi: setiap pembukaan detail dan ekspor dicatat di audit log. */
class LeadsController extends AppController
{
    use SponsorTablesTrait;

    private const PER_PAGE = 30;

    public function index(): void
    {
        $status = (string)$this->request->getQuery('status', '');
        if (!isset(SponsorLead::STATUSES[$status])) {
            $status = '';
        }
        $q = mb_substr(trim((string)$this->request->getQuery('q', '')), 0, 80);
        $paket = (string)$this->request->getQuery('paket', '');
        $slugs = array_map(static fn($p): string => $p->slug, $this->packages());
        if (!in_array($paket, $slugs, true)) {
            $paket = '';
        }
        $base = $this->leads()->find()->where(['deleted IS' => null]);
        $counts = ['' => (clone $base)->count()];
        foreach (array_keys(SponsorLead::STATUSES) as $k) {
            $counts[$k] = (clone $base)->where(['status' => $k])->count();
        }
        $list = (clone $base)->orderBy(['id' => 'DESC']);
        if ($status !== '') {
            $list->where(['status' => $status]);
        }
        if ($paket !== '') {
            $list->where(['package_pref' => $paket]);
        }
        if ($q !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
            $list->where(['OR' => ['company LIKE' => $like, 'name LIKE' => $like, 'email LIKE' => $like]]);
        }
        $total = (clone $list)->count();
        $pages = max(1, (int)ceil($total / self::PER_PAGE));
        $page = min(max(1, (int)$this->request->getQuery('hal', 1)), $pages);
        $since = Clock::now()->subDays(30);
        $this->set([
            'leads' => $list->limit(self::PER_PAGE)->offset(($page - 1) * self::PER_PAGE)->all()->toList(),
            'counts' => $counts, 'status' => $status, 'q' => $q, 'paket' => $paket, 'packages' => $this->packages(),
            'total' => $total, 'page' => $page, 'pages' => $pages,
            'recent' => (clone $base)->where(['created >=' => $since])->count(),
            'sponsors' => $this->fetchTable('Sponsorship.Sponsors')->find()->where(['deleted IS' => null, 'published' => true])->count(),
        ]);
    }

    public function view(string $id): void
    {
        $lead = $this->leads()->getLive((int)$id);
        (new AuditLogger())->log('sponsor.viewed', $this->currentUser()->id, 'SponsorLeads', $lead->id, [], $this->request->clientIp());
        $sponsor = $this->fetchTable('Sponsorship.Sponsors')->find()->where(['lead_id' => $lead->id, 'deleted IS' => null])->first();
        $st = new Settings();
        $bank = array_filter([
            'Bank' => (string)$st->get('bank.name', ''),
            'Rekening' => (string)$st->get('bank.account', ''),
            'Atas nama' => (string)$st->get('bank.holder', ''),
        ]);
        $this->set(['lead' => $lead, 'statuses' => SponsorLead::STATUSES, 'packages' => $this->packages(), 'sponsor' => $sponsor, 'bank' => $bank]);
    }

    /** Ubah status dan/atau catatan internal (cek versi). */
    public function status(string $id): ?Response
    {
        $this->request->allowMethod(['post']);
        $t = $this->leads();
        $lead = $t->getLive((int)$id);
        $new = (string)$this->request->getData('status');
        if (!array_key_exists($new, SponsorLead::STATUSES)) {
            $this->Flash->error('Status tidak valid.');

            return $this->redirect('/admin/sponsor/' . $lead->id);
        }
        if ((int)$this->request->getData('version') !== $lead->version) {
            $this->Flash->error('Data telah diubah pengguna lain. Muat ulang halaman.');

            return $this->redirect('/admin/sponsor/' . $lead->id);
        }
        $old = $lead->status;
        $lead->set('status', $new);
        $notes = $this->request->getData('admin_notes');
        if (is_string($notes)) {
            $lead->set('admin_notes', mb_substr(trim($notes), 0, 5000) ?: null);
        }
        try {
            $t->saveOrFail($lead);
            (new AuditLogger())->log(
                'sponsor.status',
                $this->currentUser()->id,
                'SponsorLeads',
                $lead->id,
                ['dari' => $old, 'ke' => $new],
                $this->request->clientIp(),
            );
            $this->Flash->success('Calon sponsor diperbarui: ' . SponsorLead::STATUSES[$new] . '.');
        } catch (RecordNotFoundException) {
            $this->Flash->error('Data telah diubah pengguna lain. Muat ulang halaman.');
        }

        return $this->redirect('/admin/sponsor/' . $lead->id);
    }

    /** Ekspor CSV calon sponsor (data pribadi: dicatat di audit log). */
    public function export(): Response
    {
        $fh = fopen('php://temp', 'w+');
        if ($fh === false) {
            throw new LogicException('Tidak dapat membuat berkas sementara.');
        }
        fwrite($fh, "\xEF\xBB\xBF");
        $cell = static fn(?string $v): string => preg_match('/^[=+\-@\t\r]/', (string)$v) ? "'" . $v : (string)$v;
        fputcsv(
            $fh,
            ['Masuk (WIB)', 'Perusahaan', 'Nama', 'Jabatan', 'Email', 'Telepon', 'Paket', 'Minta proposal', 'Status', 'Catatan internal'],
            ',',
            '"',
            '',
        );
        $n = 0;
        foreach ($this->leads()->find()->where(['deleted IS' => null])->orderBy(['id' => 'ASC'])->all() as $l) {
            if (!$l instanceof SponsorLead) {
                continue;
            }
            fputcsv($fh, array_map($cell, [
                $l->created->setTimezone('Asia/Jakarta')->format('Y-m-d H:i'), $l->company, $l->name, $l->job_title, $l->email, $l->phone,
                $l->package_pref, $l->want_proposal ? 'ya' : 'tidak', SponsorLead::STATUSES[$l->status] ?? $l->status, $l->admin_notes,
            ]), ',', '"', '');
            $n++;
        }
        rewind($fh);
        $csv = (string)stream_get_contents($fh);
        fclose($fh);
        (new AuditLogger())->log('sponsor.exported', $this->currentUser()->id, 'SponsorLeads', null, ['baris' => $n], $this->request->clientIp());

        return $this->response->withType('csv')->withCharset('UTF-8')
            ->withHeader(
                'Content-Disposition',
                'attachment; filename="calon-sponsor-70th-' . Clock::now()->setTimezone('Asia/Jakarta')->format('Ymd-Hi') . '.csv"',
            )
            ->withHeader('Cache-Control', 'private, no-store')
            ->withStringBody($csv);
    }
}
