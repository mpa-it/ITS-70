<?php
declare(strict_types=1);

namespace Sponsorship\Controller\Admin;

use App\Controller\Admin\AppController;
use App\Service\AuditLogger;
use App\Service\Clock;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\Http\Response;
use LogicException;
use RuntimeException;
use Sponsorship\Model\Entity\Sponsor;
use Sponsorship\Model\SponsorTablesTrait;
use Sponsorship\Model\Table\SponsorsTable;
use Sponsorship\Service\LogoProcessor;
use Sponsorship\Service\SponsorShowcase;

/** Etalase sponsor (Super Admin + Admin): logo, paket, agenda pilihan, tayang/tidak, statistik 30 hari. */
class SponsorsController extends AppController
{
    use SponsorTablesTrait;

    public function index(): void
    {
        $list = [];
        foreach ($this->sponsors()->find()->where(['deleted IS' => null])->all() as $s) {
            if ($s instanceof Sponsor) {
                $list[] = $s;
            }
        }
        usort($list, static fn(Sponsor $a, Sponsor $b): int => array_search($a->package_slug, SponsorShowcase::ORDER, true) <=> array_search($b->package_slug, SponsorShowcase::ORDER, true) ?: strcmp($a->name, $b->name));
        $stats = (new SponsorShowcase())->stats(30);
        $this->set(['list' => $list, 'stats' => $stats, 'packages' => $this->packageNames(), 'agendas' => $this->agendaNames()]);
    }

    public function add(): ?Response
    {
        $t = $this->sponsors();
        $s = $t->newEmptyEntity();
        if (!$s instanceof Sponsor) {
            throw new LogicException('Entitas Sponsor tidak terdaftar.');
        }
        $leadId = (int)$this->request->getQuery('calon', 0);
        if ($leadId > 0 && !$this->request->is('post')) {
            try {
                $lead = $this->leads()->getLive($leadId);
                $s->patch(['name' => $lead->company, 'package_slug' => $lead->package_pref ?? '', 'lead_id' => $lead->id], ['guard' => false]);
            } catch (RecordNotFoundException) {
            }
        }

        return $this->save($s, true);
    }

    public function edit(string $id): ?Response
    {
        return $this->save($this->sponsors()->getLive((int)$id), false);
    }

    public function delete(string $id): ?Response
    {
        $this->request->allowMethod(['post']);
        $t = $this->sponsors();
        $s = $t->getLive((int)$id);
        $s->set('deleted', Clock::now());
        $s->set('published', false);
        $t->saveOrFail($s);
        (new AuditLogger())->log('etalase.deleted', $this->currentUser()->id, 'Sponsors', $s->id, [], $this->request->clientIp());
        $this->Flash->success('Sponsor "' . $s->name . '" disembunyikan dari situs.');

        return $this->redirect('/admin/etalase');
    }

    private function save(Sponsor $s, bool $isNew): ?Response
    {
        $t = $this->sponsors();
        if ($this->request->is(['post', 'put'])) {
            $data = (array)$this->request->getData();
            if (!$isNew && (int)($data['version'] ?? 0) !== $s->version) {
                $this->Flash->error('Data telah diubah pengguna lain. Muat ulang halaman.');

                return $this->redirect('/admin/etalase/' . $s->id . '/ubah');
            }
            $data += ['agenda_slugs' => []];
            $t->patchEntity($s, $data);
            $file = $this->request->getUploadedFile('logo');
            if ($file !== null && $file->getError() === UPLOAD_ERR_OK) {
                $tmp = tempnam(sys_get_temp_dir(), 'logo');
                if ($tmp === false) {
                    throw new RuntimeException('Tidak dapat membuat berkas sementara.');
                }
                try {
                    $file->moveTo($tmp);
                    $s->set('logo_file', LogoProcessor::store($tmp, (int)$file->getSize()));
                } catch (RuntimeException $e) {
                    $s->setError('logo', [$e->getMessage()]);
                } finally {
                    @unlink($tmp);
                }
            } elseif ($file !== null && $file->getError() !== UPLOAD_ERR_NO_FILE) {
                $s->setError('logo', ['Unggah logo gagal (kode ' . $file->getError() . ').']);
            }
            if ($s->get('published') && empty($s->logo_file) && $s->package_slug !== 'kawan' && !$s->getError('logo')) {
                $s->setError('logo', ['Unggah logo sebelum menayangkan sponsor (paket Kawan 70th cukup nama).']);
            }
            try {
                $t->checkRules($s, $s->isNew() ? 'create' : 'update'); // tampilkan semua galat sekaligus (mis. batas agenda paket)
                if (!$s->hasErrors() && $t->save($s)) {
                    (new AuditLogger())->log($isNew ? 'etalase.created' : 'etalase.updated', $this->currentUser()->id, 'Sponsors', $s->id, ['paket' => $s->package_slug, 'tayang' => $s->published], $this->request->clientIp());
                    $this->Flash->success('Sponsor tersimpan' . ($s->published ? ' dan tayang di situs.' : ' (belum tayang).'));

                    return $this->redirect('/admin/etalase');
                }
            } catch (RecordNotFoundException) {
                $this->Flash->error('Data telah diubah pengguna lain. Muat ulang halaman.');
            }
            $this->Flash->error('Sponsor belum tersimpan. Periksa isian yang ditandai.');
        }
        $this->set(['s' => $s, 'packages' => $this->packageNames(), 'agendas' => $this->agendaNames(), 'rules' => Sponsor::RULES]);
        $this->viewBuilder()->setTemplate('form');

        return null;
    }

    /** @return array<string, string> */
    private function packageNames(): array
    {
        $out = [];
        foreach ($this->packages() as $p) {
            $out[$p->slug] = $p->name . ' · ' . $p->priceLabel();
        }

        return $out;
    }

    /** @return array<string, string> */
    private function agendaNames(): array
    {
        $out = [];
        foreach ($this->fetchTable('Agenda.Agendas')->find('published')->all() as $a) {
            $out[(string)$a->get('slug')] = explode(' · ', (string)$a->get('title'))[0];
        }

        return $out;
    }

    private function sponsors(): SponsorsTable
    {
        $t = $this->fetchTable('Sponsorship.Sponsors');
        if (!$t instanceof SponsorsTable) {
            throw new LogicException('SponsorsTable tidak terdaftar.');
        }

        return $t;
    }
}
