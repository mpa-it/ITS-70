<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Model\Entity\NewsPost;
use App\Model\Table\NewsPostsTable;
use App\Service\AuditLogger;
use App\Service\Clock;
use App\Service\ImageProcessor;
use App\Service\Slug;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\Http\Response;
use Cake\I18n\DateTime;
use LogicException;
use RuntimeException;

/**
 * Berita. Semua staf dapat menulis & mengubah; hanya Super Admin/Admin yang dapat menerbitkan dan menyembunyikan.
 * Medkom mengajukan dengan status "Siap ditinjau".
 */
class NewsController extends AppController
{
    public function index(): void
    {
        $status = (string)$this->request->getQuery('status', '');
        $q = mb_substr(trim((string)$this->request->getQuery('q', '')), 0, 80);
        $base = $this->posts()->find()->where(['deleted IS' => null]);
        $counts = ['' => (clone $base)->count()];
        foreach (array_keys(NewsPost::STATUSES) as $k) {
            $counts[$k] = (clone $base)->where(['status' => $k])->count();
        }
        $list = (clone $base)->orderBy(['modified' => 'DESC']);
        if (isset(NewsPost::STATUSES[$status])) {
            $list->where(['status' => $status]);
        } else {
            $status = '';
        }
        if ($q !== '') {
            $list->where(['title LIKE' => '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%']);
        }
        $this->set(['posts' => $list->limit(100)->all()->toList(), 'counts' => $counts, 'status' => $status, 'q' => $q, 'canPublish' => $this->canPublish()]);
    }

    public function add(): ?Response
    {
        $p = $this->posts()->newEmptyEntity();
        if (!$p instanceof NewsPost) {
            throw new LogicException('Entitas NewsPost tidak terdaftar.');
        }

        return $this->save($p);
    }

    public function edit(string $id): ?Response
    {
        return $this->save($this->posts()->getLive((int)$id));
    }

    public function delete(string $id): ?Response
    {
        $this->request->allowMethod(['post']);
        $t = $this->posts();
        $p = $t->getLive((int)$id);
        $p->set('deleted', Clock::now());
        $t->saveOrFail($p);
        (new AuditLogger())->log('berita.deleted', $this->currentUser()->id, 'NewsPosts', $p->id, [], $this->request->clientIp());
        $this->Flash->success('Berita "' . $p->title . '" disembunyikan.');

        return $this->redirect('/admin/berita');
    }

    private function save(NewsPost $p): ?Response
    {
        $t = $this->posts();
        $isNew = $p->isNew();
        if ($this->request->is(['post', 'put'])) {
            if (!$isNew && (int)$this->request->getData('version') !== $p->version) {
                $this->Flash->error('Data telah diubah pengguna lain. Muat ulang halaman.');

                return $this->redirect('/admin/berita/' . $p->id . '/ubah');
            }
            $t->patchEntity($p, $this->request->getData());
            $status = (string)$this->request->getData('status', 'draft');
            if (!isset(NewsPost::STATUSES[$status]) || ($status === 'published' && !$this->canPublish())) {
                $status = $p->status === 'published' && !$this->canPublish() ? 'published' : 'review';
            }
            $p->set('status', $status);
            $when = (string)$this->request->getData('published_at');
            if ($status === 'published') {
                $p->set(
                    'published_at',
                    preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $when) ? new DateTime($when, 'Asia/Jakarta') : ($p->published_at ?? Clock::now()),
                );
            }
            if ($isNew || $this->request->getData('slug_baru') === '1') {
                $p->set('slug', Slug::unique($t, Slug::make((string)$p->title), $isNew ? null : $p->id));
            }
            if ($isNew) {
                $p->set('author_id', $this->currentUser()->id);
            }
            $file = $this->request->getUploadedFile('cover');
            if ($file !== null && $file->getError() === UPLOAD_ERR_OK) {
                $tmp = tempnam(sys_get_temp_dir(), 'brt');
                if ($tmp === false) {
                    throw new RuntimeException('Tidak dapat membuat berkas sementara.');
                }
                try {
                    $file->moveTo($tmp);
                    $p->set('cover_file', ImageProcessor::store($tmp, (int)$file->getSize(), 'berita')['file']);
                } catch (RuntimeException $e) {
                    $p->setError('cover', [$e->getMessage()]);
                } finally {
                    if (is_file($tmp)) {
                        unlink($tmp);
                    }
                }
            } elseif ($file !== null && $file->getError() !== UPLOAD_ERR_NO_FILE) {
                $p->setError('cover', ['Unggah foto gagal (kode ' . $file->getError() . ').']);
            }
            if ($this->request->getData('hapus_sampul') === '1') {
                $p->set('cover_file', null);
            }
            if ($status === 'published' && trim((string)$p->body) === '') {
                $p->setError('body', ['Isi berita wajib diisi sebelum terbit.']);
            }
            try {
                if (!$p->hasErrors() && $t->save($p)) {
                    (new AuditLogger())->log(
                        $isNew ? 'berita.created' : 'berita.updated',
                        $this->currentUser()->id,
                        'NewsPosts',
                        $p->id,
                        ['status' => $p->status],
                        $this->request->clientIp(),
                    );
                    $this->Flash->success(match ($p->status) {
                        'published' => 'Berita terbit.',
                        'review' => 'Berita diajukan untuk ditinjau.',
                        default => 'Draf tersimpan.',
                    });

                    return $this->redirect('/admin/berita/' . $p->id . '/ubah');
                }
            } catch (RecordNotFoundException) {
                $this->Flash->error('Data telah diubah pengguna lain. Muat ulang halaman.');
            }
            $this->Flash->error('Berita belum tersimpan. Periksa isian yang ditandai.');
        }
        $agendas = [];
        foreach ($this->fetchTable('Agenda.Agendas')->find('published')->all() as $a) {
            $agendas[(string)$a->get('slug')] = (string)$a->get('title');
        }
        $this->set(['p' => $p, 'agendas' => $agendas, 'canPublish' => $this->canPublish()]);
        $this->viewBuilder()->setTemplate('form');

        return null;
    }

    private function canPublish(): bool
    {
        return in_array($this->currentUser()->role, ['super_admin', 'admin'], true);
    }

    private function posts(): NewsPostsTable
    {
        $t = $this->fetchTable('NewsPosts');
        if (!$t instanceof NewsPostsTable) {
            throw new LogicException('NewsPostsTable tidak terdaftar.');
        }

        return $t;
    }
}
