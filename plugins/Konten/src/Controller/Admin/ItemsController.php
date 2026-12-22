<?php
declare(strict_types=1);

namespace Konten\Controller\Admin;

use App\Controller\Admin\AppController;
use App\Service\AuditLogger;
use App\Service\Clock;
use Cake\Database\Expression\QueryExpression;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\Http\Exception\BadRequestException;
use Cake\Http\Response;
use Cake\I18n\Date;
use Cake\ORM\Query\SelectQuery;
use Konten\Model\Entity\ContentItem;
use Konten\Model\Table\ContentItemsTable;
use Konten\Model\Table\ContentPicsTable;
use Konten\Model\Table\ContentPillarsTable;
use Konten\Service\ContentBackup;
use Konten\Service\ContentExporter;
use Konten\Service\ContentImporter;
use Konten\Service\ContentRestore;
use Konten\Service\ContentSync;
use Konten\Service\ContentTemplate;
use LogicException;
use RuntimeException;

/**
 * Kalender Konten.
 * - Super Admin + Admin: semuanya (tambah, ubah, hapus, arsip, templat Excel, impor, sinkronkan, pilar & PIC).
 * - Medkom: lihat, ubah, ubah status, ekspor, impor, sinkronkan. Tanpa hapus, arsip, tampilan arsip, dan templat.
 * - Medkom ITS: lihat, ubah, ubah status, ekspor, hanya untuk konten yang PIC-nya tertaut ke akunnya.
 * Hak per aksi ada di RequestPolicy; pembatasan per PIC ditegakkan di sini (query dan pemeriksaan per konten).
 */
class ItemsController extends AppController
{
    private const PER_PAGE = 50;
    private const IMPORT_MAX = 2 * 1024 * 1024;

    public function index(): void
    {
        $f = $this->filters();
        $today = $this->today();
        $view = $f['tampil'];
        $base = $this->filtered($f);
        $month = $f['bulan'];
        $data = ['days' => [], 'items' => [], 'pages' => 1, 'page' => 1, 'count' => 0];
        if ($view === 'kalender') {
            $start = new Date($month . '-01');
            $end = $start->addMonths(1);
            foreach ((clone $base)->where(['scheduled_on >=' => $start, 'scheduled_on <' => $end])->all() as $i) {
                if ($i instanceof ContentItem) {
                    $data['days'][$i->scheduled_on->format('Y-m-d')][] = $i;
                }
            }
        } else {
            if ($f['tanggal'] !== '') {
                $base->where(['scheduled_on' => new Date($f['tanggal'])]);
            }
            $data['count'] = (clone $base)->count();
            $data['pages'] = max(1, (int)ceil($data['count'] / self::PER_PAGE));
            $data['page'] = min($f['hal'], $data['pages']);
            $data['items'] = $base->limit(self::PER_PAGE)->offset(($data['page'] - 1) * self::PER_PAGE)->all()->toList();
        }
        $all = $this->scoped($this->items()->find()->where(['deleted IS' => null, 'archived IS' => null]));
        $total = (clone $all)->count();
        $published = (clone $all)->where(['status' => 'published'])->count();
        $overdue = (clone $all)->where(['scheduled_on <' => $today, 'status NOT IN' => ['published', 'postponed']])->count();
        $upcoming = (clone $all)->where(['scheduled_on >=' => $today, 'status NOT IN' => ['published', 'postponed']])->count();
        $this->set($data + [
            'f' => $f, 'today' => $today,
            'stats' => compact('total', 'published', 'overdue', 'upcoming'),
            'pillars' => $this->pillars()->options(), 'pics' => $this->pics()->options(),
            'canManage' => $this->canManage(), 'canImport' => !$this->isIts(), 'isIts' => $this->isIts(), 'scopeNames' => $this->scopeNames(),
        ]);
    }

    public function add(): ?Response
    {
        $t = $this->items();
        $item = $t->newEmptyEntity();
        if (!$item instanceof ContentItem) {
            throw new LogicException('Entitas ContentItem tidak terdaftar.');
        }
        $date = (string)$this->request->getQuery('tanggal', '');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && strtotime($date) !== false) {
            $item->set('scheduled_on', new Date($date));
        }
        if ($this->request->is('post')) {
            $t->patchEntity($item, $this->request->getData());
            if ($t->save($item)) {
                (new AuditLogger())->log('konten.created', $this->currentUser()->id, 'ContentItems', $item->get('id'), [], $this->request->clientIp());
                $this->Flash->success('Konten ditambahkan.');

                return $this->redirect($this->backUrl());
            }
            $this->Flash->error('Konten belum tersimpan. Periksa isian yang ditandai.');
        }
        $this->set($this->formVars($item));

        return null;
    }

    public function edit(string $id): ?Response
    {
        $t = $this->items();
        $item = $this->inScope($t->getLive((int)$id));
        if ($this->request->is(['post', 'put'])) {
            $data = $this->request->getData();
            if ($this->isIts()) {
                unset($data['pic_ids']); // Medkom ITS tidak boleh memindahkan konten ke/dari PIC lain
            }
            $t->patchEntity($item, $data);
            if ((int)$this->request->getData('version') !== $item->version) {
                $this->Flash->error('Data telah diubah pengguna lain. Muat ulang halaman.');
                $this->set($this->formVars($item));

                return null;
            }
            try {
                if ($t->save($item)) {
                    (new AuditLogger())->log(
                        'konten.updated',
                        $this->currentUser()->id,
                        'ContentItems',
                        $item->id,
                        ['status' => $item->status],
                        $this->request->clientIp(),
                    );
                    $this->Flash->success('Tersimpan.');

                    return $this->redirect($this->backUrl());
                }
                $this->Flash->error('Konten belum tersimpan. Periksa isian yang ditandai.');
            } catch (RecordNotFoundException) {
                $this->Flash->error('Data telah diubah pengguna lain. Muat ulang halaman.');
            }
        }
        $this->set($this->formVars($item));

        return null;
    }

    /** Ubah status langsung dari daftar/kalender (dengan cek versi). */
    public function status(string $id): ?Response
    {
        $this->request->allowMethod(['post']);
        $t = $this->items();
        $item = $this->inScope($t->getLive((int)$id));
        $status = (string)$this->request->getData('status');
        if (!isset(ContentItem::STATUSES[$status])) {
            throw new BadRequestException('Status tidak valid.');
        }
        if ((int)$this->request->getData('version') !== $item->version) {
            $this->Flash->error('Data telah diubah pengguna lain. Status tidak diubah; muat ulang halaman.');

            return $this->redirect($this->backUrl());
        }
        $old = $item->status;
        $t->patchEntity($item, ['status' => $status]);
        try {
            $t->saveOrFail($item);
            (new AuditLogger())->log(
                'konten.status',
                $this->currentUser()->id,
                'ContentItems',
                $item->id,
                ['dari' => $old, 'ke' => $status],
                $this->request->clientIp(),
            );
            $this->Flash->success('Status "' . $item->title . '" diubah menjadi ' . ContentItem::STATUSES[$status] . '.');
        } catch (RecordNotFoundException) {
            $this->Flash->error('Data telah diubah pengguna lain. Muat ulang halaman.');
        }

        return $this->redirect($this->backUrl());
    }

    public function delete(string $id): ?Response
    {
        $this->request->allowMethod(['post']);
        $t = $this->items();
        $item = $t->getLive((int)$id);
        $item->set('deleted', Clock::now());
        $item->setAccess('deleted', true);
        $t->saveOrFail($item);
        (new AuditLogger())->log('konten.deleted', $this->currentUser()->id, 'ContentItems', $item->id, [], $this->request->clientIp());
        $this->Flash->success('Konten dihapus dari kalender (hapus-lunak, tercatat di audit log; bisa dipulihkan dari Arsip → Terhapus).');

        return $this->redirect($this->backUrl());
    }

    /** Arsipkan satu konten: hilang dari kalender/daftar aktif, tetap tersimpan dan bisa dikembalikan. */
    public function archive(string $id): ?Response
    {
        $this->request->allowMethod(['post']);
        $t = $this->items();
        $item = $t->getLive((int)$id);
        $item->set('archived', Clock::now());
        $item->setAccess('archived', true);
        try {
            $t->saveOrFail($item);
            (new AuditLogger())->log('konten.archived', $this->currentUser()->id, 'ContentItems', $item->id, [], $this->request->clientIp());
            $this->Flash->success('Konten diarsipkan. Lihat di Arsip.');
        } catch (RecordNotFoundException) {
            $this->Flash->error('Data telah diubah pengguna lain. Muat ulang halaman.');
        }

        return $this->redirect($this->backUrl());
    }

    /** Kalender Konten arsip: konten yang diarsipkan dan konten yang dihapus (hapus-lunak), masing-masing bisa dipulihkan. */
    public function archived(): void
    {
        $jenis = (string)$this->request->getQuery('jenis', 'arsip') === 'terhapus' ? 'terhapus' : 'arsip';
        $q = trim(mb_substr((string)$this->request->getQuery('q', ''), 0, 80));
        $t = $this->items();
        $arsipN = $t->find()->where(['deleted IS' => null, 'archived IS NOT' => null])->count();
        $hapusN = $t->find()->where(['deleted IS NOT' => null])->count();
        $base = $jenis === 'arsip'
            ? $t->find()->where(['deleted IS' => null, 'archived IS NOT' => null])
            : $t->find()->where(['deleted IS NOT' => null]);
        if ($q !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
            $base->where(['OR' => ['title LIKE' => $like, 'topic LIKE' => $like, 'notes LIKE' => $like]]);
        }
        $count = (clone $base)->count();
        $pages = max(1, (int)ceil($count / self::PER_PAGE));
        $page = min(max(1, (int)$this->request->getQuery('hal', 1)), $pages);
        $items = $base->orderBy(['scheduled_on' => 'DESC', 'id' => 'DESC'])->limit(self::PER_PAGE)->offset(($page - 1) * self::PER_PAGE)->all()->toList();
        $liveN = $t->find()->where(['deleted IS' => null, 'archived IS' => null])->count();
        $this->set([
            'jenis' => $jenis, 'q' => $q, 'items' => $items, 'count' => $count, 'pages' => $pages, 'page' => $page,
            'arsipN' => $arsipN, 'hapusN' => $hapusN, 'liveN' => $liveN, 'today' => $this->today(),
            'pillars' => $this->pillars()->options(), 'pics' => $this->pics()->options(),
        ]);
    }

    /** Arsipkan semua konten aktif sampai tanggal tertentu (mis. sebelum mengimpor kalender baru). */
    public function archiveBulk(): ?Response
    {
        $this->request->allowMethod(['post']);
        $until = (string)$this->request->getData('sampai');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $until) || strtotime($until) === false) {
            $this->Flash->error('Pilih tanggal batas yang valid.');

            return $this->redirect('/admin/konten/arsip');
        }
        $t = $this->items();
        $where = ['deleted IS' => null, 'archived IS' => null, 'scheduled_on <=' => new Date($until)];
        $n = $t->find()->where($where)->count();
        if ($n > 0) {
            $t->updateAll(['archived' => Clock::now(), 'version' => new QueryExpression('version + 1')], $where);
            (new AuditLogger())->log(
                'konten.archived_bulk',
                $this->currentUser()->id,
                'ContentItems',
                null,
                ['sampai' => $until, 'jumlah' => $n],
                $this->request->clientIp(),
            );
        }
        $this->Flash->success($n > 0 ? $n . ' konten sampai ' . $until . ' diarsipkan.' : 'Tidak ada konten aktif sampai tanggal itu.');

        return $this->redirect('/admin/konten/arsip');
    }

    /** Kembalikan konten dari arsip, atau pulihkan konten yang dihapus (hapus-lunak). */
    public function restore(string $id): ?Response
    {
        $this->request->allowMethod(['post']);
        $t = $this->items();
        $jenis = (string)$this->request->getData('jenis') === 'terhapus' ? 'terhapus' : 'arsip';
        $item = $t->find()->where(['ContentItems.id' => (int)$id])->first();
        if (!$item instanceof ContentItem) {
            throw new RecordNotFoundException('Konten tidak ditemukan.');
        }
        if ($jenis === 'arsip' && $item->get('deleted') === null && $item->get('archived') !== null) {
            $item->set('archived', null);
            $item->setAccess('archived', true);
            $action = 'konten.unarchived';
            $msg = 'Konten dikembalikan dari arsip ke kalender.';
        } elseif ($jenis === 'terhapus' && $item->get('deleted') !== null) {
            $item->set('deleted', null);
            $item->setAccess('deleted', true);
            $action = 'konten.restored';
            $msg = 'Konten dipulihkan ke kalender.';
        } else {
            throw new RecordNotFoundException('Konten tidak ditemukan.');
        }
        try {
            $t->saveOrFail($item);
            (new AuditLogger())->log($action, $this->currentUser()->id, 'ContentItems', $item->id, [], $this->request->clientIp());
            $this->Flash->success($msg);
        } catch (RecordNotFoundException) {
            $this->Flash->error('Data telah diubah pengguna lain. Muat ulang halaman.');
        }

        return $this->redirect('/admin/konten/arsip?jenis=' . $jenis);
    }

    /** Templat Excel kosong untuk kalender konten baru (siap diunggah di Impor). */
    public function template(): Response
    {
        $bin = (new ContentTemplate())->build(
            array_values($this->pillars()->options(true)),
            array_values($this->pics()->options(true)),
        );

        return $this->response
            ->withHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->withHeader('Content-Disposition', 'attachment; filename="templat-kalender-konten-70th.xlsx"')
            ->withHeader('Cache-Control', 'no-store')
            ->withStringBody($bin);
    }

    /** Ekspor mengikuti filter yang aktif, dalam tiga format: csv (UTF-8 + BOM), xlsx (Excel), pdf. Sel berawalan rumus dinetralkan. */
    public function export(): Response
    {
        $f = $this->filters();
        $format = strtolower(trim((string)$this->request->getQuery('format', 'csv')));
        if (!isset(ContentExporter::FORMATS[$format])) {
            throw new BadRequestException('Format ekspor tidak dikenal.');
        }
        $ex = new ContentExporter();
        $rows = $ex->rows($this->filtered($f)->all(), $this->pillars()->options(), $this->pics()->options());
        $stamp = Clock::now()->setTimezone('Asia/Jakarta')->format('Ymd-Hi');
        if ($format === 'csv') {
            $body = $ex->csv($rows);
        } elseif ($format === 'xlsx') {
            $body = $ex->xlsx($rows);
        } else {
            $label = array_filter([
                $f['status'] !== '' ? 'status ' . (ContentItem::STATUSES[$f['status']] ?? '') : '',
                $f['kanal'] !== '' ? 'kanal ' . (ContentItem::CHANNELS[$f['kanal']] ?? '') : '',
                $f['q'] !== '' ? 'cari "' . $f['q'] . '"' : '',
                $f['lewat'] ? 'lewat tanggal' : '',
            ]);
            $body = $ex->pdf(
                $rows,
                'Kalender Konten 70th Teknik Sipil ITS',
                count($rows) . ' konten' . ($label !== [] ? ' | ' . implode(', ', $label) : '') . ' | dibuat '
                    . Clock::now()->setTimezone('Asia/Jakarta')->format('d-m-Y H:i') . ' WIB',
            );
        }
        (new AuditLogger())->log(
            'konten.exported',
            $this->currentUser()->id,
            'ContentItems',
            null,
            ['format' => $format, 'filter' => array_filter($f, static fn($v): bool => $v !== '' && $v !== 0 && $v !== false)],
            $this->request->clientIp(),
        );

        return $this->response
            ->withHeader('Content-Type', ContentExporter::FORMATS[$format])
            ->withHeader('Content-Disposition', 'attachment; filename="kalender-konten-70th-' . $stamp . '.' . $format . '"')
            ->withHeader('Cache-Control', 'no-store')
            ->withStringBody($body);
    }

    /** Halaman Backup: buat backup kalender aktif atau arsip, dan unduh backup yang sudah ada. */
    public function backups(): void
    {
        $svc = new ContentBackup();
        $this->set([
            'kinds' => ContentBackup::KINDS, 'keep' => ContentBackup::KEEP,
            'lists' => ['kalender' => $svc->list('kalender'), 'arsip' => $svc->list('arsip')],
        ]);
    }

    public function backupCreate(): ?Response
    {
        $this->request->allowMethod(['post']);
        $kind = (string)$this->request->getData('jenis');
        if (!isset(ContentBackup::KINDS[$kind])) {
            throw new BadRequestException('Jenis backup tidak dikenal.');
        }
        try {
            $r = (new ContentBackup())->create($kind);
        } catch (RuntimeException) {
            $this->Flash->error('Backup gagal dibuat. Periksa izin folder storage di server.');

            return $this->redirect('/admin/konten/backup');
        }
        (new AuditLogger())->log(
            'konten.backup_created',
            $this->currentUser()->id,
            'ContentItems',
            null,
            ['jenis' => $kind, 'jumlah' => $r['count']],
            $this->request->clientIp(),
        );
        $this->Flash->success('Backup ' . ContentBackup::KINDS[$kind] . ' dibuat: ' . $r['count'] . ' konten.');

        return $this->redirect('/admin/konten/backup');
    }

    /** Pratinjau pemulihan: apa yang akan ditambahkan/dikembalikan dari satu berkas backup. Belum menyimpan apa pun. */
    public function backupRestore(): void
    {
        $name = (string)$this->request->getQuery('berkas', '');
        $path = (new ContentBackup())->path($name);
        if ($path === null) {
            throw new RecordNotFoundException('Backup tidak ditemukan.');
        }
        $restore = new ContentRestore();
        try {
            $data = $restore->load($path);
        } catch (RuntimeException) {
            throw new BadRequestException('Berkas backup tidak dapat dibaca.');
        }
        $this->set(['berkas' => $name, 'meta' => ['jenis' => (string)($data['jenis'] ?? ''), 'dibuat' => (string)($data['dibuat'] ?? '')],
            'plan' => $restore->plan($data), 'modes' => ContentRestore::MODES]);
    }

    public function backupRestoreApply(): ?Response
    {
        $this->request->allowMethod(['post']);
        $name = (string)$this->request->getData('berkas');
        $mode = (string)$this->request->getData('mode');
        $path = (new ContentBackup())->path($name);
        if ($path === null || !isset(ContentRestore::MODES[$mode])) {
            throw new BadRequestException('Permintaan pemulihan tidak valid.');
        }
        try {
            $r = (new ContentRestore())->apply((new ContentRestore())->load($path), $mode);
        } catch (RuntimeException) {
            $this->Flash->error('Pemulihan gagal dan tidak mengubah data. Periksa berkas backup dan izin folder storage.');

            return $this->redirect('/admin/konten/backup');
        }
        (new AuditLogger())->log(
            'konten.backup_restored',
            $this->currentUser()->id,
            'ContentItems',
            null,
            [
                'berkas' => $name, 'mode' => $mode, 'ditambah' => $r['inserted'], 'dikembalikan' => $r['updated'],
                'dilewati' => $r['skipped'], 'cadangan' => $r['safety'],
            ],
            $this->request->clientIp(),
        );
        $this->Flash->success('Pemulihan selesai: ' . $r['inserted'] . ' ditambahkan, ' . $r['updated'] . ' dikembalikan, ' . $r['skipped']
            . ' dilewati. Kondisi sebelumnya sudah dibackup otomatis.');

        return $this->redirect('/admin/konten/backup');
    }

    public function backupDownload(): Response
    {
        $name = (string)$this->request->getQuery('berkas', '');
        $path = (new ContentBackup())->path($name);
        if ($path === null) {
            throw new RecordNotFoundException('Backup tidak ditemukan.');
        }
        (new AuditLogger())->log('konten.backup_downloaded', $this->currentUser()->id, 'ContentItems', null, ['berkas' => $name], $this->request->clientIp());

        return $this->response->withFile($path, ['download' => true, 'name' => $name])->withHeader('Cache-Control', 'no-store');
    }

    /** Impor: unggah -> pratinjau (disimpan sementara, terikat pengguna) -> simpan. */
    public function import(): ?Response
    {
        $preview = null;
        $token = '';
        if ($this->request->is('post')) {
            $file = $this->request->getUploadedFile('berkas');
            $ext = $file ? strtolower(pathinfo((string)$file->getClientFilename(), PATHINFO_EXTENSION)) : '';
            if ($file === null || $file->getError() !== UPLOAD_ERR_OK) {
                $this->Flash->error('Pilih berkas XLSX atau CSV terlebih dahulu.');
            } elseif (!in_array($ext, ['xlsx', 'csv'], true)) {
                $this->Flash->error('Format tidak didukung. Gunakan XLSX (ekspor kalender lama) atau CSV (ekspor panel ini).');
            } elseif ((int)$file->getSize() > self::IMPORT_MAX) {
                $this->Flash->error('Berkas terlalu besar (maksimal 2 MB).');
            } else {
                $tmp = $this->importDir() . bin2hex(random_bytes(8)) . '.' . $ext;
                $file->moveTo($tmp);
                try {
                    $preview = (new ContentImporter())->parse($tmp, $ext);
                    $token = bin2hex(random_bytes(16));
                    file_put_contents($this->importDir() . $token . '.json', json_encode([
                        'user' => $this->currentUser()->id, 'at' => time(), 'records' => $preview['records'],
                        'file' => (string)$file->getClientFilename(),
                    ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
                } catch (RuntimeException $e) {
                    $this->Flash->error($e->getMessage());
                } finally {
                    if (is_file($tmp)) {
                        unlink($tmp);
                    }
                }
            }
        }
        $this->set(['preview' => $preview, 'token' => $token, 'pillarNames' => $this->pillars()->options(), 'canManage' => $this->canManage()]);

        return null;
    }

    public function importApply(): ?Response
    {
        $this->request->allowMethod(['post']);
        $token = (string)$this->request->getData('token');
        $path = $this->importDir() . $token . '.json';
        if (!preg_match('/^[a-f0-9]{32}$/', $token) || !is_file($path)) {
            $this->Flash->error('Pratinjau kedaluwarsa. Unggah ulang berkas.');

            return $this->redirect('/admin/konten/impor');
        }
        $saved = json_decode((string)file_get_contents($path), true);
        unlink($path);
        if (!is_array($saved) || (int)($saved['user'] ?? 0) !== $this->currentUser()->id || time() - (int)($saved['at'] ?? 0) > 3600) {
            $this->Flash->error('Pratinjau kedaluwarsa. Unggah ulang berkas.');

            return $this->redirect('/admin/konten/impor');
        }
        /** @var list<array<string, mixed>> $records */
        $records = is_array($saved['records'] ?? null) ? $saved['records'] : [];
        $r = (new ContentImporter())->apply($records);
        (new AuditLogger())->log(
            'konten.imported',
            $this->currentUser()->id,
            'ContentItems',
            null,
            $r + ['file' => (string)($saved['file'] ?? '')],
            $this->request->clientIp(),
        );
        $this->Flash->success(sprintf(
            'Impor selesai: %d konten baru, %d dilewati (sudah ada), %d pilar baru, %d PIC baru.',
            $r['created'],
            $r['skipped'],
            $r['pillars'],
            $r['pics'],
        ));

        return $this->redirect('/admin/konten?tampil=daftar');
    }

    /** Sinkronkan: unggah -> rencana perubahan (pratinjau, disimpan sementara & terikat pengguna) -> terapkan yang dipilih. */
    public function sync(): ?Response
    {
        $plan = null;
        $token = '';
        if ($this->request->is('post')) {
            $file = $this->request->getUploadedFile('berkas');
            $ext = $file ? strtolower(pathinfo((string)$file->getClientFilename(), PATHINFO_EXTENSION)) : '';
            if ($file === null || $file->getError() !== UPLOAD_ERR_OK) {
                $this->Flash->error('Pilih berkas XLSX atau CSV terlebih dahulu.');
            } elseif (!in_array($ext, ['xlsx', 'csv'], true)) {
                $this->Flash->error('Format tidak didukung. Gunakan XLSX (ekspor kalender) atau CSV (ekspor panel ini).');
            } elseif ((int)$file->getSize() > self::IMPORT_MAX) {
                $this->Flash->error('Berkas terlalu besar (maksimal 2 MB).');
            } else {
                $tmp = $this->importDir() . bin2hex(random_bytes(8)) . '.' . $ext;
                $file->moveTo($tmp);
                try {
                    $plan = (new ContentSync())->plan($tmp, $ext);
                    $token = bin2hex(random_bytes(16));
                    file_put_contents($this->importDir() . $token . '.json', json_encode([
                        'kind' => 'sync', 'user' => $this->currentUser()->id, 'at' => time(), 'plan' => $plan,
                        'file' => (string)$file->getClientFilename(),
                    ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
                } catch (RuntimeException $e) {
                    $this->Flash->error($e->getMessage());
                } finally {
                    if (is_file($tmp)) {
                        unlink($tmp);
                    }
                }
            }
        }
        $this->set(['plan' => $plan, 'token' => $token]);

        return null;
    }

    public function syncApply(): ?Response
    {
        $this->request->allowMethod(['post']);
        $token = (string)$this->request->getData('token');
        $path = $this->importDir() . $token . '.json';
        if (!preg_match('/^[a-f0-9]{32}$/', $token) || !is_file($path)) {
            $this->Flash->error('Pratinjau kedaluwarsa. Unggah ulang berkas.');

            return $this->redirect('/admin/konten/sinkron');
        }
        $saved = json_decode((string)file_get_contents($path), true);
        unlink($path);
        if (
            !is_array($saved) || ($saved['kind'] ?? '') !== 'sync' || (int)($saved['user'] ?? 0) !== $this->currentUser()->id
            || time() - (int)($saved['at'] ?? 0) > 3600 || !is_array($saved['plan'] ?? null)
        ) {
            $this->Flash->error('Pratinjau kedaluwarsa. Unggah ulang berkas.');

            return $this->redirect('/admin/konten/sinkron');
        }
        $picked = $this->request->getData('pilih');
        $selected = is_array($picked)
            ? array_values(array_filter(array_map('strval', $picked), static fn(string $v): bool => preg_match('/^[uad]\d{1,5}$/', $v) === 1))
            : [];
        if ($selected === []) {
            $this->Flash->error('Tidak ada perubahan yang dipilih. Tidak ada yang disimpan.');

            return $this->redirect('/admin/konten/sinkron');
        }
        $r = (new ContentSync())->apply($saved['plan'], $selected);
        $audit = new AuditLogger();
        $ip = $this->request->clientIp();
        foreach ($r['events'] as [$action, $id, $meta]) {
            $audit->log($action, $this->currentUser()->id, 'ContentItems', $id, $meta, $ip);
        }
        $audit->log('konten.synced', $this->currentUser()->id, 'ContentItems', null, [
            'ditambah' => $r['added'], 'diperbarui' => $r['updated'], 'disembunyikan' => $r['deleted'],
            'konflik' => count($r['conflicts']), 'gagal' => count($r['failed']), 'file' => (string)($saved['file'] ?? ''),
        ], $ip);
        $msg = sprintf('Sinkronisasi selesai: %d ditambah, %d diperbarui, %d disembunyikan.', $r['added'], $r['updated'], $r['deleted']);
        if ($r['conflicts'] !== []) {
            $msg .= ' Dilewati karena sudah berubah sejak pratinjau: ' . implode('; ', array_slice($r['conflicts'], 0, 5)) . '.';
        }
        if ($r['failed'] !== []) {
            $msg .= ' Gagal disimpan: ' . implode('; ', array_slice($r['failed'], 0, 5)) . '.';
        }
        $this->Flash->{$r['conflicts'] === [] && $r['failed'] === [] ? 'success' : 'warning'}($msg);

        return $this->redirect('/admin/konten?tampil=daftar');
    }

    /** Kelola pilar & PIC: tambah, ganti nama, aktif/nonaktif (tidak dihapus agar konten lama tetap bermakna). */
    public function master(): ?Response
    {
        if ($this->request->is('post')) {
            $kind = (string)$this->request->getData('jenis');
            $t = match ($kind) {
                'pilar' => $this->pillars(),
                'pic' => $this->pics(),
                default => throw new BadRequestException('Jenis tidak dikenal.'),
            };
            $id = (int)$this->request->getData('id');
            $e = $id > 0 ? $t->get($id) : $t->newEmptyEntity();
            $data = [];
            if ($this->request->getData('name') !== null) {
                $data['name'] = trim((string)$this->request->getData('name'));
            }
            if ($this->request->getData('active') !== null) {
                $data['active'] = (string)$this->request->getData('active') === '1';
            }
            if ($kind === 'pic' && $this->request->getData('user_id') !== null) {
                $uid = (int)$this->request->getData('user_id');
                $ok = $uid > 0 && $this->fetchTable('Users')->find()
                    ->where(['id' => $uid, 'role' => 'medkom_its', 'is_active' => true, 'deleted IS' => null])->count() > 0;
                $data['user_id'] = $ok ? $uid : null;
            }
            if ($e->isNew()) {
                $data['sort'] = $t->find()->count() + 1;
            }
            $t->patchEntity($e, $data);
            if ($t->save($e)) {
                (new AuditLogger())->log(
                    'konten.master',
                    $this->currentUser()->id,
                    $kind === 'pilar' ? 'ContentPillars' : 'ContentPics',
                    $e->get('id'),
                    $data,
                    $this->request->clientIp(),
                );
                $this->Flash->success(($kind === 'pilar' ? 'Pilar' : 'PIC') . ' tersimpan.');
            } else {
                $err = $e->getErrors();
                $this->Flash->error('Belum tersimpan: ' . (string)(array_values($err['name'] ?? ['periksa isian'])[0] ?? 'periksa isian'));
            }

            return $this->redirect('/admin/konten/master');
        }
        $count = static function (SelectQuery $q, string $col, int $id): int {
            return (clone $q)->where([$col . ' LIKE' => '%,' . $id . ',%'])->count();
        };
        $live = $this->items()->find()->where(['deleted IS' => null, 'archived IS' => null]);
        $pillars = [];
        foreach ($this->pillars()->find()->orderBy(['sort' => 'ASC', 'name' => 'ASC'])->all() as $p) {
            $pillars[] = ['e' => $p, 'n' => (clone $live)->where(['pillar_id' => $p->get('id')])->count()];
        }
        $pics = [];
        foreach ($this->pics()->find()->orderBy(['sort' => 'ASC', 'name' => 'ASC'])->all() as $p) {
            $pics[] = ['e' => $p, 'n' => $count($live, 'pic_ids', (int)$p->get('id'))];
        }
        $its = [];
        $itsUsers = $this->fetchTable('Users')->find()
            ->where(['role' => 'medkom_its', 'is_active' => true, 'deleted IS' => null])->orderBy(['name' => 'ASC'])->all();
        foreach ($itsUsers as $u) {
            $its[(int)$u->get('id')] = (string)$u->get('name') . ' (' . (string)$u->get('email') . ')';
        }
        $this->set(compact('pillars', 'pics', 'its'));

        return null;
    }

    /**
     * Filter dari query string, semuanya di-whitelist.
     *
     * @return array{tampil:string, bulan:string, q:string, pilar:int, status:string, kanal:string, pic:int, tanggal:string, hal:int, lewat:bool}
     */
    private function filters(): array
    {
        $g = fn(string $k): string => trim((string)$this->request->getQuery($k, ''));
        $month = $g('bulan');
        if (!preg_match('/^(20\d{2})-(0[1-9]|1[0-2])$/', $month)) {
            $month = $this->today()->format('Y-m');
        }
        $date = $g('tanggal');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || strtotime($date) === false) {
            $date = '';
        }
        $status = $g('status');
        $kanal = $g('kanal');

        return [
            'tampil' => $g('tampil') === 'daftar' || $date !== '' || $g('lewat') === '1' ? 'daftar' : 'kalender',
            'bulan' => $month,
            'q' => mb_substr($g('q'), 0, 80),
            'pilar' => max(0, (int)$g('pilar')),
            'status' => isset(ContentItem::STATUSES[$status]) ? $status : '',
            'kanal' => isset(ContentItem::CHANNELS[$kanal]) ? $kanal : '',
            'pic' => max(0, (int)$g('pic')),
            'tanggal' => $date,
            'hal' => max(1, (int)$g('hal')),
            'lewat' => $g('lewat') === '1',
        ];
    }

    /**
     * @param array{tampil:string, bulan:string, q:string, pilar:int, status:string, kanal:string, pic:int, tanggal:string, hal:int, lewat:bool} $f
     * @return \Cake\ORM\Query\SelectQuery<\Cake\Datasource\EntityInterface>
     */
    private function filtered(array $f): SelectQuery
    {
        $q = $this->scoped($this->items()->find()->where(['deleted IS' => null, 'archived IS' => null]))->orderBy(['scheduled_on' => 'ASC', 'id' => 'ASC']);
        if ($f['q'] !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $f['q']) . '%';
            $q->where(['OR' => ['title LIKE' => $like, 'topic LIKE' => $like, 'notes LIKE' => $like, 'cta LIKE' => $like]]);
        }
        if ($f['pilar'] > 0) {
            $q->where(['pillar_id' => $f['pilar']]);
        }
        if ($f['status'] !== '') {
            $q->where(['status' => $f['status']]);
        }
        if ($f['kanal'] !== '') {
            $q->where(['channels LIKE' => '%,' . $f['kanal'] . ',%']);
        }
        if ($f['pic'] > 0) {
            $q->where(['pic_ids LIKE' => '%,' . $f['pic'] . ',%']);
        }
        if ($f['lewat']) {
            $q->where(['scheduled_on <' => $this->today(), 'status NOT IN' => ['published', 'postponed']]);
        }

        return $q;
    }

    /** @return array<string, mixed> */
    private function formVars(ContentItem $item): array
    {
        $agendas = [];
        foreach ($this->fetchTable('Agenda.Agendas')->find('published')->all() as $a) {
            $agendas[(string)$a->get('slug')] = (string)$a->get('title');
        }

        return [
            'item' => $item, 'pillars' => $this->pillars()->options(true) + ($item->pillar_id ? $this->pillars()->options() : []),
            'pics' => $this->pics()->options(true), 'allPics' => $this->pics()->options(), 'agendas' => $agendas,
            'canManage' => $this->canManage(), 'back' => $this->backUrl(), 'lockPic' => $this->isIts(),
        ];
    }

    /** Kembali ke tampilan asal (hanya jalur /admin/konten internal). */
    private function backUrl(): string
    {
        $b = (string)($this->request->getData('back') ?? $this->request->getQuery('back') ?? '');

        return preg_match('#^/admin/konten(\?[A-Za-z0-9_=&%.+\-]*)?$#', $b) ? $b : '/admin/konten';
    }

    /** Super Admin + Admin: tambah satu per satu, hapus, arsip, templat, pilar & PIC. */
    private function canManage(): bool
    {
        return in_array($this->currentUser()->role, ['super_admin', 'admin'], true);
    }

    private function isIts(): bool
    {
        return $this->currentUser()->role === 'medkom_its';
    }

    /** @return list<int> id PIC yang tertaut ke akun Medkom ITS yang sedang masuk. */
    private function scopePicIds(): array
    {
        return array_values(array_map('intval', $this->pics()->find()
            ->where(['user_id' => $this->currentUser()->id, 'active' => true])->all()->extract('id')->toList()));
    }

    /** @return list<string> */
    private function scopeNames(): array
    {
        if (!$this->isIts()) {
            return [];
        }

        return array_values($this->pics()->find()->where(['user_id' => $this->currentUser()->id, 'active' => true])->all()->extract('name')->toList());
    }

    /**
     * Medkom ITS hanya melihat konten yang PIC-nya tertaut ke akunnya; peran lain tidak dibatasi.
     *
     * @param \Cake\ORM\Query\SelectQuery<\Cake\Datasource\EntityInterface> $q
     * @return \Cake\ORM\Query\SelectQuery<\Cake\Datasource\EntityInterface>
     */
    private function scoped(SelectQuery $q): SelectQuery
    {
        if (!$this->isIts()) {
            return $q;
        }
        $ids = $this->scopePicIds();
        if ($ids === []) {
            return $q->where(['1 = 0']);
        }

        return $q->where(['OR' => array_map(static fn(int $id): array => ['pic_ids LIKE' => '%,' . $id . ',%'], $ids)]);
    }

    /** Konten di luar PIC Medkom ITS diperlakukan seperti tidak ada (404, bukan 403, agar tidak membocorkan keberadaannya). */
    private function inScope(ContentItem $item): ContentItem
    {
        if ($this->isIts() && array_intersect($item->picIdList(), $this->scopePicIds()) === []) {
            throw new RecordNotFoundException('Konten tidak ditemukan.');
        }

        return $item;
    }

    private function today(): Date
    {
        return new Date(Clock::now()->setTimezone('Asia/Jakarta')->format('Y-m-d'));
    }

    private function importDir(): string
    {
        $d = TMP . 'import' . DS;
        if (!is_dir($d)) {
            mkdir($d, 0700, true);
        }
        foreach (glob($d . '*') ?: [] as $old) { // sisa pratinjau/unggahan > 1 jam dibersihkan
            if (is_file($old) && filemtime($old) < time() - 3600) {
                unlink($old);
            }
        }

        return $d;
    }

    private function items(): ContentItemsTable
    {
        $t = $this->fetchTable('Konten.ContentItems');
        if (!$t instanceof ContentItemsTable) {
            throw new LogicException('ContentItemsTable tidak terdaftar.');
        }

        return $t;
    }

    private function pillars(): ContentPillarsTable
    {
        $t = $this->fetchTable('Konten.ContentPillars');
        if (!$t instanceof ContentPillarsTable) {
            throw new LogicException('ContentPillarsTable tidak terdaftar.');
        }

        return $t;
    }

    private function pics(): ContentPicsTable
    {
        $t = $this->fetchTable('Konten.ContentPics');
        if (!$t instanceof ContentPicsTable) {
            throw new LogicException('ContentPicsTable tidak terdaftar.');
        }

        return $t;
    }
}
