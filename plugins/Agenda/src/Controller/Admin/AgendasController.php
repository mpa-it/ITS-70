<?php
declare(strict_types=1);

namespace Agenda\Controller\Admin;

use Agenda\Model\AgendaTablesTrait;
use Agenda\Model\Entity\Agenda;
use Agenda\Service\AgendaTimeline;
use App\Controller\Admin\AppController;
use App\Service\AuditLogger;
use App\Service\Clock;
use App\Service\ImageProcessor;
use App\Service\PublicDir;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\Http\Response;
use Cake\I18n\Date;
use RuntimeException;

/** Super Admin + Admin. Slug dan urutan tidak dapat diubah dari form (menjaga URL & tautan lama). */
class AgendasController extends AppController
{
    use AgendaTablesTrait;

    public function index(): void
    {
        $list = [];
        foreach ($this->agendas()->find()->where(['deleted IS' => null])->orderBy(['starts_on' => 'ASC', 'seq' => 'ASC'])->all() as $a) {
            if ($a instanceof Agenda) {
                $list[] = $a;
            }
        }
        $today = new Date(Clock::now()->setTimezone('Asia/Jakarta')->format('Y-m-d'));
        $pub = array_values(array_filter($list, static fn($a): bool => (bool)$a->published));
        $states = AgendaTimeline::states($pub, $today);
        $this->set([
            'agendas' => $list, 'states' => $states, 'labels' => AgendaTimeline::LABEL, 'badges' => AgendaTimeline::BADGE,
            'progress' => AgendaTimeline::progress($pub, $states, $today),
        ]);
    }

    public function edit(string $id): ?Response
    {
        $t = $this->agendas();
        $agenda = $t->getLive((int)$id);
        $this->set('focusOptions', Agenda::FOCUS);
        if ($this->request->is(['post', 'put'])) {
            $oldBanner = $agenda->banner_file;
            $t->patchEntity($agenda, $this->request->getData());
            if ((int)$this->request->getData('version') !== $agenda->version) {
                $this->Flash->error('Data telah diubah pengguna lain. Muat ulang halaman.');
                $this->set('agenda', $agenda);

                return null;
            }
            $this->applyBanner($agenda);
            try {
                if (!$agenda->hasErrors() && $t->save($agenda)) {
                    if ($oldBanner && $oldBanner !== $agenda->banner_file) {
                        self::removeBanner($oldBanner);
                    }
                    (new AuditLogger())->log(
                        'agenda.updated',
                        $this->currentUser()->id,
                        'Agendas',
                        $agenda->id,
                        [
                            'slug' => $agenda->slug,
                            'banner' => $agenda->banner_file !== $oldBanner ? ($agenda->banner_file ? 'diganti' : 'dihapus') : 'tetap',
                        ],
                        $this->request->clientIp(),
                    );
                    $this->Flash->success('Agenda tersimpan.');

                    return $this->redirect('/admin/agenda');
                }
            } catch (RecordNotFoundException) {
                $this->Flash->error('Data telah diubah pengguna lain. Muat ulang halaman.');
            }
            if ($agenda->banner_file && $agenda->banner_file !== $oldBanner) {
                self::removeBanner($agenda->banner_file); // simpan gagal: buang berkas baru agar tidak menumpuk
                $agenda->set('banner_file', $oldBanner);
            }
            if ($agenda->hasErrors()) {
                $this->Flash->error('Agenda belum tersimpan. Periksa isian yang ditandai.');
            }
        }
        $this->set('agenda', $agenda);

        return null;
    }

    /** Banner: JPG/PNG/WebP maks 8 MB, digambar ulang tanpa metadata (ImageProcessor). */
    private function applyBanner(Agenda $agenda): void
    {
        $file = $this->request->getUploadedFile('banner');
        if ($file !== null && $file->getError() === UPLOAD_ERR_OK) {
            $tmp = tempnam(sys_get_temp_dir(), 'agd');
            if ($tmp === false) {
                throw new RuntimeException('Tidak dapat membuat berkas sementara.');
            }
            try {
                $file->moveTo($tmp);
                $stored = ImageProcessor::store($tmp, (int)$file->getSize(), 'agenda');
                if ($stored['width'] < 1200) {
                    self::removeBanner($stored['file']);
                    throw new RuntimeException('Lebar banner minimal 1200 piksel agar tetap tajam di layar lebar.');
                }
                $agenda->set('banner_file', $stored['file']);
            } catch (RuntimeException $e) {
                $agenda->setError('banner', [$e->getMessage()]);
            } finally {
                if (is_file($tmp)) {
                    unlink($tmp);
                }
            }
        } elseif ($file !== null && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            $agenda->setError('banner', ['Unggah banner gagal (kode ' . $file->getError() . ').']);
        } elseif ($this->request->getData('hapus_banner') === '1') {
            $agenda->set('banner_file', null);
        }
    }

    private static function removeBanner(string $file): void
    {
        if (!preg_match('/^[a-f0-9]{24}\.jpg$/', $file)) {
            return; // hanya nama yang dibuat ImageProcessor
        }
        $dir = PublicDir::path() . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'agenda' . DIRECTORY_SEPARATOR;
        if (is_file($dir . $file)) {
            unlink($dir . $file);
        }
        if (is_file($dir . str_replace('.jpg', '-k.jpg', $file))) {
            unlink($dir . str_replace('.jpg', '-k.jpg', $file));
        }
    }

    public function delete(string $id): ?Response
    {
        $this->request->allowMethod(['post']);
        $t = $this->agendas();
        $agenda = $t->getLive((int)$id);
        $agenda->set('deleted', Clock::now());
        $agenda->setAccess('deleted', true);
        $t->saveOrFail($agenda);
        (new AuditLogger())->log('agenda.deleted', $this->currentUser()->id, 'Agendas', $agenda->id, ['slug' => $agenda->slug], $this->request->clientIp());
        $this->Flash->success('Agenda disembunyikan (hapus-lunak).');

        return $this->redirect('/admin/agenda');
    }
}
