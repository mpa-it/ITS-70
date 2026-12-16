<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Model\Entity\GalleryAlbum;
use App\Model\Entity\GalleryPhoto;
use App\Model\Table\GalleryAlbumsTable;
use App\Service\AuditLogger;
use App\Service\Clock;
use App\Service\ImageProcessor;
use App\Service\Publikasi;
use App\Service\Slug;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\Http\Response;
use LogicException;
use Psr\Http\Message\UploadedFileInterface;
use RuntimeException;

/**
 * Galeri: album + foto. Semua staf dapat membuat album dan mengunggah; hanya Super Admin/Admin yang dapat menayangkan
 * atau menyembunyikan album.
 */
class GalleryController extends AppController
{
    private const MAX_PER_UPLOAD = 20;
    private const MAX_PER_ALBUM = 300;

    public function index(): void
    {
        $pub = new Publikasi();
        $rows = [];
        foreach ($this->albums()->find()->where(['deleted IS' => null])->orderBy(['created' => 'DESC'])->all() as $a) {
            if ($a instanceof GalleryAlbum) {
                $rows[] = ['album' => $a, 'cover' => $pub->cover($a), 'count' => $pub->photoCount($a->id)];
            }
        }
        $this->set(['rows' => $rows, 'canPublish' => $this->canPublish()]);
    }

    public function add(): ?Response
    {
        $t = $this->albums();
        $a = $t->newEmptyEntity();
        if ($this->request->is('post')) {
            $t->patchEntity($a, $this->request->getData());
            $a->set('slug', Slug::unique($t, Slug::make((string)$a->get('title'))));
            $a->set('published', false);
            if ($t->save($a)) {
                (new AuditLogger())->log('galeri.created', $this->currentUser()->id, 'GalleryAlbums', $a->get('id'), [], $this->request->clientIp());
                $this->Flash->success('Album dibuat. Unggah foto di bawah.');

                return $this->redirect('/admin/galeri/' . $a->get('id'));
            }
            $this->Flash->error('Album belum tersimpan. Periksa isian.');
        }
        $this->set(['a' => $a, 'agendas' => $this->agendaNames()]);

        return null;
    }

    /** Kelola album: info, tayang (Super Admin/Admin), unggah foto, keterangan, urutan, sampul. */
    public function edit(string $id): ?Response
    {
        $t = $this->albums();
        $a = $t->getLive((int)$id);
        if ($this->request->is(['post', 'put'])) {
            if ((int)$this->request->getData('version') !== $a->version) {
                $this->Flash->error('Data telah diubah pengguna lain. Muat ulang halaman.');

                return $this->redirect('/admin/galeri/' . $a->id);
            }
            $t->patchEntity($a, $this->request->getData());
            if ($this->canPublish() && $this->request->getData('published') !== null) {
                $a->set('published', (string)$this->request->getData('published') === '1');
            }
            if ($a->get('published') && (new Publikasi())->photoCount($a->id) === 0) {
                $a->setError('published', ['Unggah minimal satu foto sebelum menayangkan album.']);
            }
            try {
                if (!$a->hasErrors() && $t->save($a)) {
                    (new AuditLogger())->log(
                        'galeri.updated',
                        $this->currentUser()->id,
                        'GalleryAlbums',
                        $a->id,
                        ['tayang' => $a->published],
                        $this->request->clientIp(),
                    );
                    $this->Flash->success('Album tersimpan' . ($a->published ? ' dan tayang di situs.' : '.'));

                    return $this->redirect('/admin/galeri/' . $a->id);
                }
            } catch (RecordNotFoundException) {
                $this->Flash->error('Data telah diubah pengguna lain. Muat ulang halaman.');
            }
            $this->Flash->error('Album belum tersimpan. ' . implode(
                ' ',
                array_map(static fn($e): string => (string)(is_array($e) ? reset($e) : $e), $a->getErrors()),
            ));
        }
        $this->set([
            'a' => $a,
            'photos' => (new Publikasi())->photos($a->id),
            'agendas' => $this->agendaNames(),
            'canPublish' => $this->canPublish(),
            'max' => self::MAX_PER_UPLOAD,
        ]);

        return null;
    }

    public function upload(string $id): ?Response
    {
        $this->request->allowMethod(['post']);
        $a = $this->albums()->getLive((int)$id);
        $files = $this->request->getUploadedFiles()['foto'] ?? [];
        $files = is_array($files) ? array_values($files) : [$files];
        $photos = $this->fetchTable('GalleryPhotos');
        $existing = (new Publikasi())->photoCount($a->id);
        if ($files === []) {
            $this->Flash->error('Pilih foto terlebih dahulu.');

            return $this->redirect('/admin/galeri/' . $a->id);
        }
        if (count($files) > self::MAX_PER_UPLOAD) {
            $this->Flash->error('Maksimal ' . self::MAX_PER_UPLOAD . ' foto per unggahan.');

            return $this->redirect('/admin/galeri/' . $a->id);
        }
        $ok = 0;
        $fail = [];
        $sort = $photos->find()->where(['album_id' => $a->id])->count();
        foreach ($files as $f) {
            if ($existing + $ok >= self::MAX_PER_ALBUM) {
                $fail[] = 'batas ' . self::MAX_PER_ALBUM . ' foto per album tercapai';
                break;
            }
            if (!$f instanceof UploadedFileInterface || $f->getError() !== UPLOAD_ERR_OK) {
                $fail[] = 'satu berkas gagal diunggah';
                continue;
            }
            $tmp = tempnam(sys_get_temp_dir(), 'gal');
            if ($tmp === false) {
                throw new RuntimeException('Tidak dapat membuat berkas sementara.');
            }
            try {
                $f->moveTo($tmp);
                $r = ImageProcessor::store($tmp, (int)$f->getSize(), 'galeri/' . $a->id);
                $e = $photos->newEmptyEntity();
                $e->patch(
                    [
                        'album_id' => $a->id,
                        'file' => $r['file'],
                        'thumb_file' => $r['thumb'],
                        'width' => $r['width'],
                        'height' => $r['height'],
                        'sort' => ++$sort,
                    ],
                    ['guard' => false],
                );
                $photos->saveOrFail($e);
                $ok++;
            } catch (RuntimeException $e) {
                $fail[] = (string)$f->getClientFilename() . ': ' . $e->getMessage();
            } finally {
                if (is_file($tmp)) {
                    unlink($tmp);
                }
            }
        }
        (new AuditLogger())->log(
            'galeri.uploaded',
            $this->currentUser()->id,
            'GalleryAlbums',
            $a->id,
            ['foto' => $ok, 'gagal' => count($fail)],
            $this->request->clientIp(),
        );
        if ($ok > 0) {
            $this->Flash->success($ok . ' foto ditambahkan.');
        }
        if ($fail !== []) {
            $this->Flash->error('Sebagian tidak diproses: ' . implode('; ', array_slice($fail, 0, 5)));
        }

        return $this->redirect('/admin/galeri/' . $a->id);
    }

    /** Ubah satu foto: keterangan/urutan, jadikan sampul, atau sembunyikan. */
    public function photo(string $id, string $photoId): ?Response
    {
        $this->request->allowMethod(['post']);
        $a = $this->albums()->getLive((int)$id);
        $t = $this->fetchTable('GalleryPhotos');
        $p = $t->find()->where(['id' => (int)$photoId, 'album_id' => $a->id, 'deleted IS' => null])->first();
        if (!$p instanceof GalleryPhoto) {
            throw new RecordNotFoundException('Foto tidak ditemukan.');
        }
        $act = (string)$this->request->getData('aksi');
        if ($act === 'sampul') {
            $a->set('cover_photo_id', $p->id);
            $this->albums()->saveOrFail($a);
            $this->Flash->success('Sampul album diperbarui.');
        } elseif ($act === 'hapus') {
            $p->set('deleted', Clock::now());
            $t->saveOrFail($p);
            (new AuditLogger())->log('galeri.photo_deleted', $this->currentUser()->id, 'GalleryPhotos', $p->id, [], $this->request->clientIp());
            $this->Flash->success('Foto disembunyikan.');
        } else {
            $t->patchEntity(
                $p,
                [
                    'caption' => mb_substr(trim((string)$this->request->getData('caption')), 0, 300) ?: null,
                    'sort' => (int)$this->request->getData('sort'),
                ],
            );
            $t->saveOrFail($p);
            $this->Flash->success('Keterangan foto tersimpan.');
        }

        return $this->redirect('/admin/galeri/' . $a->id . '#foto-' . $p->id);
    }

    public function delete(string $id): ?Response
    {
        $this->request->allowMethod(['post']);
        $t = $this->albums();
        $a = $t->getLive((int)$id);
        $a->set('deleted', Clock::now());
        $a->set('published', false);
        $t->saveOrFail($a);
        (new AuditLogger())->log('galeri.deleted', $this->currentUser()->id, 'GalleryAlbums', $a->id, [], $this->request->clientIp());
        $this->Flash->success('Album "' . $a->title . '" disembunyikan.');

        return $this->redirect('/admin/galeri');
    }

    /** @return array<string, string> */
    private function agendaNames(): array
    {
        $out = [];
        foreach ($this->fetchTable('Agenda.Agendas')->find('published')->all() as $x) {
            $out[(string)$x->get('slug')] = (string)$x->get('title');
        }

        return $out;
    }

    private function canPublish(): bool
    {
        return in_array($this->currentUser()->role, ['super_admin', 'admin'], true);
    }

    private function albums(): GalleryAlbumsTable
    {
        $t = $this->fetchTable('GalleryAlbums');
        if (!$t instanceof GalleryAlbumsTable) {
            throw new LogicException('GalleryAlbumsTable tidak terdaftar.');
        }

        return $t;
    }
}
