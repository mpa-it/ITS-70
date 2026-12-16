<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Model\Entity\Checkin;
use App\Model\Entity\Invitation;
use App\Model\Entity\User;
use App\Service\AuditLogger;
use App\Service\Clock;
use App\Service\InvitationImporter;
use App\Service\Invitations;
use App\Service\Outbox;
use App\Service\Settings;
use App\Site;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\Http\Exception\BadRequestException;
use Cake\Http\Response;
use LogicException;
use RuntimeException;

/**
 * Undangan Civil Bukber: kelola undangan & pendaftar (Super Admin/Admin) dan pemindaian QR (juga Petugas Check-in).
 * Data kontak (WA/email) hanya untuk Super Admin/Admin; layar pemindai hanya menampilkan nama, angkatan, dan jumlah.
 */
class BukberController extends AppController
{
    private const PAGE = 50;
    private const IMPORT_MAX = 2 * 1024 * 1024;
    public const FILTERS = [
        'semua' => 'Semua', 'menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'belum' => 'Belum hadir',
        'sebagian' => 'Hadir sebagian', 'lengkap' => 'Hadir lengkap', 'nonaktif' => 'Ditolak/dicabut',
    ];

    private function svc(): Invitations
    {
        return new Invitations();
    }

    public function index(): void
    {
        $f = (string)$this->request->getQuery('tampil', 'semua');
        $f = isset(self::FILTERS[$f]) ? $f : 'semua';
        $q = trim((string)$this->request->getQuery('q', ''));
        $page = max(1, (int)$this->request->getQuery('hal', 1));
        $query = $this->svc()->table()->find()->where(['deleted IS' => null, 'event_slug' => Invitations::EVENT]);
        match ($f) {
            'menunggu' => $query->where(['status' => 'pending']),
            'disetujui' => $query->where(['status' => 'approved']),
            'belum' => $query->where(['status' => 'approved', 'checked_in' => 0]),
            'sebagian' => $query->where(['status' => 'approved', 'checked_in >' => 0])->where(fn($e) => $e->add('checked_in < quota')),
            'lengkap' => $query->where(['status' => 'approved'])->where(fn($e) => $e->add('checked_in >= quota')),
            'nonaktif' => $query->where(['status IN' => ['rejected', 'revoked']]),
            default => null,
        };
        if ($q !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
            $query->where(['OR' => ['name LIKE' => $like, 'code LIKE' => $like, 'angkatan LIKE' => $like, 'phone LIKE' => $like]]);
        }
        $total = $query->count();
        $list = $query->orderBy(['created' => 'DESC', 'id' => 'DESC'])
            ->limit(self::PAGE)->offset(($page - 1) * self::PAGE)->all()->toList();
        $this->set([
            'list' => $list, 'total' => $total, 'page' => $page, 'pages' => max(1, (int)ceil($total / self::PAGE)),
            'filter' => $f, 'filters' => self::FILTERS, 'q' => $q, 'stats' => $this->svc()->stats(),
            'rsvpOn' => (new Settings())->flag('feature.bukber_rsvp'),
        ]);
    }

    public function view(string $id): void
    {
        $inv = $this->svc()->table()->getLive((int)$id);
        $link = $inv->status === 'approved' ? $this->svc()->link($inv) : null;
        $history = $this->svc()->checkins()->find()->contain(['Users' => ['fields' => ['id', 'name']]])
            ->where(['Checkins.invitation_id' => $inv->id])->orderBy(['Checkins.id' => 'DESC'])->limit(50)->all()->toList();
        $this->set([
            'inv' => $inv, 'link' => $link, 'wa' => $link ? Invitations::waLink($inv, $link) : null, 'history' => $history,
        ]);
    }

    public function add(): ?Response
    {
        $t = $this->svc()->table();
        $inv = $t->newInvitation([]);
        if ($this->request->is('post')) {
            $inv = $t->newInvitation($this->formData());
            $inv->patch(
                ['code' => $this->svc()->newCode(), 'status' => 'approved', 'source' => 'admin', 'event_slug' => Invitations::EVENT],
                ['guard' => false],
            );
            $this->svc()->issueToken($inv);
            if ($t->save($inv)) {
                (new AuditLogger())->log(
                    'bukber.created',
                    $this->currentUser()->id,
                    'Invitations',
                    $inv->id,
                    ['kode' => $inv->code],
                    $this->request->clientIp(),
                );
                $this->Flash->success('Undangan ' . $inv->code . ' dibuat. Kirim tautannya lewat WhatsApp atau email.');

                return $this->redirect('/admin/bukber/' . $inv->id);
            }
            $this->Flash->error('Undangan belum tersimpan. Periksa isian yang ditandai.');
        }
        $this->set(['inv' => $inv]);
        $this->viewBuilder()->setTemplate('form');

        return null;
    }

    public function edit(string $id): ?Response
    {
        $t = $this->svc()->table();
        $inv = $t->getLive((int)$id);
        if ($this->request->is(['post', 'put'])) {
            if ((int)$this->request->getData('version') !== $inv->version) {
                $this->Flash->error('Data telah diubah pengguna lain. Muat ulang halaman.');

                return $this->redirect('/admin/bukber/' . $inv->id . '/ubah');
            }
            $t->patchEntity($inv, $this->formData());
            try {
                if ($t->save($inv)) {
                    (new AuditLogger())->log(
                        'bukber.updated',
                        $this->currentUser()->id,
                        'Invitations',
                        $inv->id,
                        ['kode' => $inv->code],
                        $this->request->clientIp(),
                    );
                    $this->Flash->success('Undangan tersimpan.');

                    return $this->redirect('/admin/bukber/' . $inv->id);
                }
            } catch (RecordNotFoundException) {
                $this->Flash->error('Data telah diubah pengguna lain. Muat ulang halaman.');
            }
            $this->Flash->error('Undangan belum tersimpan. Periksa isian yang ditandai.');
        }
        $this->set(['inv' => $inv]);
        $this->viewBuilder()->setTemplate('form');

        return null;
    }

    /** Setujui / tolak / cabut / aktifkan kembali. */
    public function decide(string $id): ?Response
    {
        $this->request->allowMethod(['post']);
        $t = $this->svc()->table();
        $inv = $t->getLive((int)$id);
        $act = (string)$this->request->getData('aksi');
        $to = ['setujui' => 'approved', 'tolak' => 'rejected', 'cabut' => 'revoked', 'aktifkan' => 'approved'][$act] ?? null;
        if ($to === null || (int)$this->request->getData('version') !== $inv->version) {
            $this->Flash->error('Permintaan tidak valid atau data telah berubah. Muat ulang halaman.');

            return $this->redirect('/admin/bukber/' . $inv->id);
        }
        $inv->set('status', $to);
        if ($to === 'approved' && !$inv->token_hash) {
            $this->svc()->issueToken($inv);
        }
        $saved = false;
        try {
            $saved = (bool)$t->save($inv);
            (new AuditLogger())->log(
                [
                    'setujui' => 'bukber.approved',
                    'aktifkan' => 'bukber.approved',
                    'tolak' => 'bukber.rejected',
                    'cabut' => 'bukber.revoked',
                ][$act] ?? 'bukber.updated',
                $this->currentUser()->id,
                'Invitations',
                $inv->id,
                ['kode' => $inv->code],
                $this->request->clientIp(),
            );
        } catch (RecordNotFoundException) {
            // versi berubah di antara pemeriksaan dan penyimpanan
        }
        if (!$saved) {
            $this->Flash->error('Data telah diubah pengguna lain atau tidak valid. Muat ulang halaman.');

            return $this->redirect('/admin/bukber/' . $inv->id);
        }
        $this->Flash->success(match ($act) {
            'setujui', 'aktifkan' => 'Undangan disetujui; QR berlaku. Kirim tautannya ke tamu.',
            'tolak' => 'Pendaftaran ditolak.',
            default => 'Undangan dicabut; QR tidak bisa dipakai masuk.',
        });

        return $this->redirect('/admin/bukber/' . $inv->id);
    }

    /** Ganti kode QR (QR lama langsung tidak berlaku), mis. bila tautan tersebar ke orang lain. */
    public function token(string $id): ?Response
    {
        $this->request->allowMethod(['post']);
        $t = $this->svc()->table();
        $inv = $t->getLive((int)$id);
        $this->svc()->issueToken($inv);
        $inv->set('sent_at', null);
        $t->saveOrFail($inv);
        (new AuditLogger())->log('bukber.token', $this->currentUser()->id, 'Invitations', $inv->id, ['kode' => $inv->code], $this->request->clientIp());
        $this->Flash->success('Kode QR baru dibuat. QR & tautan lama tidak berlaku lagi; kirim ulang tautan baru ke tamu.');

        return $this->redirect('/admin/bukber/' . $inv->id);
    }

    /** Antrekan email undangan (terkirim saat SMTP aktif; tidak bisa ditarik kembali, jadi satu per klik dan tidak berulang). */
    public function email(string $id): ?Response
    {
        $this->request->allowMethod(['post']);
        $t = $this->svc()->table();
        $inv = $t->getLive((int)$id);
        $link = $this->svc()->link($inv);
        if ($inv->status !== 'approved' || $link === null || !$inv->email) {
            $this->Flash->error('Email hanya untuk undangan disetujui yang memiliki alamat email.');

            return $this->redirect('/admin/bukber/' . $inv->id);
        }
        $body = Invitations::waText($inv, $link);
        $new = (new Outbox())->enqueue(
            'bukber:' . $inv->id . ':' . substr((string)$inv->token_hash, 0, 12),
            'bukber_invite',
            (string)$inv->email,
            'Undangan Civil Bukber · ' . Site::NAME,
            $body,
        );
        if ($new) {
            $inv->set('sent_at', Clock::now());
            $t->saveOrFail($inv);
            (new AuditLogger())->log('bukber.emailed', $this->currentUser()->id, 'Invitations', $inv->id, ['kode' => $inv->code], $this->request->clientIp());
            $this->Flash->success('Email undangan masuk antrean Outbox (terkirim saat SMTP aktif).');
        } else {
            $this->Flash->info('Email untuk QR ini sudah pernah diantrekan. Ganti kode QR bila perlu mengirim ulang.');
        }

        return $this->redirect('/admin/bukber/' . $inv->id);
    }

    /** Koreksi jumlah hadir (salah hitung di pintu masuk). */
    public function adjust(string $id): ?Response
    {
        $this->request->allowMethod(['post']);
        $inv = $this->svc()->table()->getLive((int)$id);
        $n = (int)$this->request->getData('kurangi');
        if ($n < 1 || $n > $inv->checked_in) {
            $this->Flash->error('Jumlah koreksi harus 1 sampai ' . $inv->checked_in . '.');
        } elseif ($this->svc()->adjust($inv, $n, $this->currentUser()->id)) {
            (new AuditLogger())->log('bukber.adjusted', $this->currentUser()->id, 'Invitations', $inv->id, ['kurangi' => $n], $this->request->clientIp());
            $this->Flash->success('Jumlah hadir dikurangi ' . $n . '.');
        } else {
            $this->Flash->error('Koreksi gagal karena data berubah. Muat ulang halaman.');
        }

        return $this->redirect('/admin/bukber/' . $inv->id);
    }

    public function delete(string $id): ?Response
    {
        $this->request->allowMethod(['post']);
        $t = $this->svc()->table();
        $inv = $t->getLive((int)$id);
        $inv->set('deleted', Clock::now());
        $inv->set('status', 'revoked');
        $t->saveOrFail($inv);
        (new AuditLogger())->log('bukber.deleted', $this->currentUser()->id, 'Invitations', $inv->id, ['kode' => $inv->code], $this->request->clientIp());
        $this->Flash->success('Undangan ' . $inv->code . ' dihapus; QR-nya tidak berlaku lagi.');

        return $this->redirect('/admin/bukber');
    }

    public function import(): void
    {
        $preview = null;
        $token = '';
        if ($this->request->is('post')) {
            $file = $this->request->getUploadedFile('berkas');
            $ext = $file ? strtolower(pathinfo((string)$file->getClientFilename(), PATHINFO_EXTENSION)) : '';
            if ($file === null || $file->getError() !== UPLOAD_ERR_OK) {
                $this->Flash->error('Pilih berkas XLSX atau CSV terlebih dahulu.');
            } elseif (!in_array($ext, ['xlsx', 'csv'], true)) {
                $this->Flash->error('Format tidak didukung. Gunakan XLSX atau CSV.');
            } elseif ((int)$file->getSize() > self::IMPORT_MAX) {
                $this->Flash->error('Berkas terlalu besar (maksimal 2 MB).');
            } else {
                $tmp = $this->importDir() . bin2hex(random_bytes(8)) . '.' . $ext;
                $file->moveTo($tmp);
                try {
                    $preview = (new InvitationImporter())->parse($tmp, $ext);
                    $token = bin2hex(random_bytes(16));
                    file_put_contents($this->importDir() . $token . '.json', json_encode([
                        'user' => $this->currentUser()->id, 'at' => time(), 'records' => $preview['records'], 'file' => (string)$file->getClientFilename(),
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
        $this->set(['preview' => $preview, 'token' => $token]);
    }

    public function importApply(): ?Response
    {
        $this->request->allowMethod(['post']);
        $token = (string)$this->request->getData('token');
        $path = $this->importDir() . $token . '.json';
        if (preg_match('/^[a-f0-9]{32}$/', $token) !== 1 || !is_file($path)) {
            $this->Flash->error('Pratinjau kedaluwarsa. Unggah ulang berkas.');

            return $this->redirect('/admin/bukber/impor');
        }
        $saved = json_decode((string)file_get_contents($path), true);
        unlink($path);
        if (!is_array($saved) || (int)($saved['user'] ?? 0) !== $this->currentUser()->id || time() - (int)($saved['at'] ?? 0) > 3600) {
            $this->Flash->error('Pratinjau kedaluwarsa. Unggah ulang berkas.');

            return $this->redirect('/admin/bukber/impor');
        }
        /** @var list<array<string, mixed>> $records */
        $records = is_array($saved['records'] ?? null) ? $saved['records'] : [];
        $r = (new InvitationImporter())->apply($records);
        (new AuditLogger())->log(
            'bukber.imported',
            $this->currentUser()->id,
            'Invitations',
            null,
            $r + ['file' => (string)($saved['file'] ?? '')],
            $this->request->clientIp(),
        );
        $this->Flash->success(sprintf(
            'Impor selesai: %d undangan baru, %d dilewati (sudah ada), %d tidak valid.',
            $r['created'],
            $r['skipped'],
            $r['invalid'],
        ));

        return $this->redirect('/admin/bukber?tampil=disetujui');
    }

    /** Ekspor CSV (berisi data pribadi & tautan undangan: dicatat di audit log). */
    public function export(): Response
    {
        $fh = fopen('php://temp', 'w+');
        if ($fh === false) {
            throw new LogicException('Tidak dapat membuat berkas sementara.');
        }
        fwrite($fh, "\xEF\xBB\xBF");
        $cell = static fn(mixed $v): string => preg_match('/^[=+\-@\t\r]/', (string)$v) ? "'" . $v : (string)$v;
        fputcsv($fh, ['Kode', 'Nama', 'Angkatan', 'Jenis', 'Kuota', 'Hadir', 'Status', 'Sumber', 'No WA', 'Email', 'Tautan undangan'], ',', '"', '');
        $svc = $this->svc();
        $n = 0;
        foreach ($svc->table()->find()->where(['deleted IS' => null, 'event_slug' => Invitations::EVENT])->orderBy(['id' => 'ASC'])->all() as $i) {
            if (!$i instanceof Invitation) {
                continue;
            }
            fputcsv($fh, array_map($cell, [
                $i->code, $i->name, $i->angkatan, Invitation::KINDS[$i->kind] ?? $i->kind, $i->quota, $i->checked_in,
                Invitation::STATUSES[$i->status] ?? $i->status, Invitation::SOURCES[$i->source] ?? $i->source,
                $i->phone, $i->email, $i->status === 'approved' ? (string)$svc->link($i) : '',
            ]), ',', '"', '');
            $n++;
        }
        rewind($fh);
        $csv = (string)stream_get_contents($fh);
        fclose($fh);
        (new AuditLogger())->log('bukber.exported', $this->currentUser()->id, 'Invitations', null, ['baris' => $n], $this->request->clientIp());

        return $this->response->withType('csv')->withCharset('UTF-8')
            ->withHeader('Content-Disposition', 'attachment; filename="undangan-bukber-' . Clock::now()->format('Ymd-His') . '.csv"')
            ->withHeader('Cache-Control', 'no-store')
            ->withStringBody($csv);
    }

    /** Riwayat pemindaian (semua petugas, semua perangkat). */
    public function history(): void
    {
        $page = max(1, (int)$this->request->getQuery('hal', 1));
        $res = (string)$this->request->getQuery('hasil', '');
        $q = $this->svc()->checkins()->find()->contain([
            'Invitations' => ['fields' => ['id', 'code', 'name', 'quota']],
            'Users' => ['fields' => ['id', 'name']],
        ]);
        if (isset(Checkin::RESULTS[$res])) {
            $q->where(['Checkins.result' => $res]);
        }
        $total = $q->count();
        $rows = $q->orderBy(['Checkins.id' => 'DESC'])->limit(self::PAGE)->offset(($page - 1) * self::PAGE)->all()->toList();
        $this->set(['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => max(1, (int)ceil($total / self::PAGE)), 'res' => $res]);
    }

    /** Angka langsung + 12 pindaian terakhir (dipakai dasbor & pemindai, dimuat ulang tiap beberapa detik). */
    public function stats(): Response
    {
        $recent = [];
        $rows = $this->svc()->checkins()->find()->contain(['Invitations' => ['fields' => ['id', 'code', 'name']]])
            ->orderBy(['Checkins.id' => 'DESC'])->limit(12)->all();
        foreach ($rows as $c) {
            if (!$c instanceof Checkin) {
                continue;
            }
            $inv = $c->get('invitation');
            $recent[] = [
                'at' => $c->created->setTimezone('Asia/Jakarta')->format('H:i:s'), 'result' => $c->result,
                'label' => Checkin::RESULTS[$c->result] ?? $c->result, 'count' => $c->count,
                'name' => $inv instanceof Invitation ? $inv->name : '–', 'code' => $inv instanceof Invitation ? $inv->code : '',
                'device' => (string)$c->device,
            ];
        }

        return $this->json(['stats' => $this->svc()->stats(), 'recent' => $recent]);
    }

    /** Layar pemindai (kamera ponsel). */
    public function scan(): void
    {
        $this->viewBuilder()->setLayout('scanner');
        $this->set(['stats' => $this->svc()->stats(), 'user' => $this->currentUser()]);
    }

    /** Cek isi QR tanpa mengubah apa pun (untuk menampilkan nama & sisa kuota sebelum konfirmasi kelompok). */
    public function lookup(): Response
    {
        $this->request->allowMethod(['post']);
        $raw = (string)$this->request->getData('qr');
        $id = (int)$this->request->getData('id');
        $svc = $this->svc();
        $inv = null;
        if ($id > 0) {
            $found = $svc->table()->find()->where(['id' => $id, 'deleted IS' => null])->first();
            $inv = $found instanceof Invitation ? $found : null;
        } else {
            $token = Invitations::parseScan($raw);
            $inv = $token !== null ? $svc->findByToken($token) : null;
        }
        if ($inv === null) {
            // QR asing/lama tetap dicatat (tanpa isi QR) agar upaya pemakaian QR palsu atau yang sudah diganti terlihat di riwayat.
            $svc->checkIn(
                null,
                1,
                $this->currentUser()->id,
                bin2hex(random_bytes(16)),
                (string)$this->request->getData('perangkat'),
                $id > 0 ? 'manual' : 'qr',
            );

            return $this->json(['ok' => false, 'result' => 'invalid', 'message' => 'QR tidak dikenal. Bukan undangan Civil Bukber atau QR sudah diganti.']);
        }

        return $this->json(['ok' => true, 'invitation' => $this->publicShape($inv)]);
    }

    /** Check-in: atomik & idempoten (request_id dari perangkat). */
    public function checkin(): Response
    {
        $this->request->allowMethod(['post']);
        $id = (int)$this->request->getData('id');
        $count = (int)$this->request->getData('jumlah');
        $rid = (string)$this->request->getData('request_id');
        $method = (string)$this->request->getData('metode') === 'manual' ? 'manual' : 'qr';
        if ($id < 1 || $count < 1 || strlen($rid) < 8) {
            throw new BadRequestException('Permintaan tidak lengkap.');
        }
        $r = $this->svc()->checkIn($id, $count, $this->currentUser()->id, $rid, (string)$this->request->getData('perangkat'), $method);
        $msg = match ($r['result']) {
            'ok' => $r['count'] . ' orang masuk.',
            'full' => 'Kuota QR ini sudah terpakai seluruhnya. Jangan izinkan masuk tanpa konfirmasi panitia inti.',
            'over' => 'Melebihi sisa kuota. Sisa: ' . ($r['invitation']?->remaining() ?? 0) . ' orang.',
            'revoked' => 'Undangan ini dicabut/ditolak. Arahkan ke meja panitia.',
            'pending' => 'Undangan belum disetujui panitia. Arahkan ke meja panitia.',
            default => 'QR tidak dikenal.',
        };

        return $this->json([
            'ok' => $r['result'] === 'ok', 'result' => $r['result'], 'duplicate' => $r['duplicate'], 'count' => $r['count'], 'message' => $msg,
            'invitation' => $r['invitation'] ? $this->publicShape($r['invitation']) : null,
        ]);
    }

    /** Cari tamu tanpa QR (HP mati, QR rusak): nama, kode, atau angkatan. Hanya data yang perlu untuk pintu masuk. */
    public function search(): Response
    {
        $q = trim((string)$this->request->getQuery('q', ''));
        if (mb_strlen($q) < 2) {
            return $this->json(['items' => []]);
        }
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
        $items = [];
        foreach (
            $this->svc()->table()->find()->where(['deleted IS' => null, 'event_slug' => Invitations::EVENT])
                ->where(['OR' => ['name LIKE' => $like, 'code LIKE' => $like, 'angkatan LIKE' => $like]])
                ->orderBy(['name' => 'ASC'])->limit(15)->all() as $i
        ) {
            if ($i instanceof Invitation) {
                $items[] = $this->publicShape($i);
            }
        }

        return $this->json(['items' => $items]);
    }

    /** @return array<string, mixed> */
    private function publicShape(Invitation $i): array
    {
        return [
            'id' => $i->id, 'code' => $i->code, 'name' => $i->name, 'angkatan' => (string)$i->angkatan,
            'kind' => $i->kind, 'kindLabel' => Invitation::KINDS[$i->kind] ?? $i->kind, 'quota' => $i->quota,
            'checkedIn' => $i->checked_in, 'remaining' => $i->remaining(), 'status' => $i->status,
            'statusLabel' => Invitation::STATUSES[$i->status] ?? $i->status,
        ];
    }

    /** @param array<string, mixed> $data */
    private function json(array $data): Response
    {
        return $this->response->withType('json')->withHeader('Cache-Control', 'no-store')
            ->withStringBody((string)json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    /** @return array<string, mixed> */
    private function formData(): array
    {
        $d = (array)$this->request->getData();
        $out = array_intersect_key($d, array_flip(['kind', 'name', 'angkatan', 'phone', 'email', 'quota', 'notes']));
        if (($out['kind'] ?? '') === 'individu') {
            $out['quota'] = 1;
        }
        foreach (['angkatan', 'phone', 'email', 'notes'] as $k) {
            if (isset($out[$k]) && trim((string)$out[$k]) === '') {
                $out[$k] = null;
            }
        }
        if (isset($out['email']) && is_string($out['email'])) {
            $out['email'] = mb_strtolower(trim($out['email']));
        }

        return $out;
    }

    private function importDir(): string
    {
        $d = TMP . 'import' . DS;
        if (!is_dir($d)) {
            mkdir($d, 0700, true);
        }
        foreach (glob($d . '*') ?: [] as $old) {
            if (is_file($old) && filemtime($old) < time() - 3600) {
                unlink($old);
            }
        }

        return $d;
    }

    /** Peran Petugas tidak punya data kontak; dipakai template untuk menyembunyikan menu lain. */
    public static function isScannerOnly(User $u): bool
    {
        return $u->role === User::ROLE_SCANNER;
    }
}
