<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use Agenda\Service\AgendaSeeder;
use App\Model\Entity\Invitation;
use App\Service\Clock;
use App\Service\Invitations;
use App\Service\Settings;
use App\Test\TestCase\AppTestCase;
use Laminas\Diactoros\UploadedFile;

/** Undangan Civil Bukber: kelola, QR, check-in atomik & idempoten, peran petugas, halaman tamu, pendaftaran, impor. */
class BukberTest extends AppTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        (new AgendaSeeder())->run();
    }

    private function invite(string $name, int $quota = 1, string $status = 'approved'): Invitation
    {
        $svc = new Invitations();
        $t = $svc->table();
        $inv = $t->newInvitation(['name' => $name, 'kind' => $quota > 1 ? 'kelompok' : 'individu', 'quota' => $quota, 'phone' => '0812' . random_int(10000000, 99999999)]);
        $inv->patch(['code' => $svc->newCode(), 'status' => $status, 'source' => 'admin', 'event_slug' => 'bukber'], ['guard' => false]);
        $svc->issueToken($inv);
        $t->saveOrFail($inv);

        return $inv;
    }

    private function json(): array
    {
        return (array)json_decode((string)$this->_response->getBody(), true);
    }

    // ---------- Layanan check-in ----------

    public function testCheckInIsQuotaSafeIdempotentAndLogged(): void
    {
        $svc = new Invitations();
        $g = $this->invite('Keluarga Budi', 4);
        $r1 = $svc->checkIn($g->id, 3, null, 'req-aaaaaaaa1', 'Gerbang A');
        $this->assertSame('ok', $r1['result']);
        $this->assertSame(3, $r1['invitation']?->checked_in);
        $again = $svc->checkIn($g->id, 3, null, 'req-aaaaaaaa1', 'Gerbang A');
        $this->assertTrue($again['duplicate'], 'request_id sama = tidak dihitung dua kali');
        $this->assertSame(3, $svc->table()->get($g->id)->get('checked_in'));
        $over = $svc->checkIn($g->id, 2, null, 'req-aaaaaaaa2');
        $this->assertSame('over', $over['result'], 'sisa 1, minta 2 ditolak');
        $this->assertSame(3, $svc->table()->get($g->id)->get('checked_in'));
        $this->assertSame('ok', $svc->checkIn($g->id, 1, null, 'req-aaaaaaaa3')['result']);
        $full = $svc->checkIn($g->id, 1, null, 'req-aaaaaaaa4');
        $this->assertSame('full', $full['result'], 'QR yang sama dipakai lagi setelah penuh');
        $this->assertSame(4, $svc->table()->get($g->id)->get('checked_in'));
        $this->assertSame(4, $svc->checkins()->find()->where(['invitation_id' => $g->id])->count(), 'setiap pindaian (termasuk yang ditolak) tercatat; kiriman ulang tidak menambah catatan');

        $other = $this->invite('Undangan Lain', 2);
        $cross = $svc->checkIn($other->id, 1, null, 'req-aaaaaaaa1');
        $this->assertSame('ok', $cross['result'], 'request_id sama untuk undangan lain tetap dihitung');
        $this->assertFalse($cross['duplicate']);
        $this->assertSame(1, $svc->table()->get($other->id)->get('checked_in'));

        $p = $this->invite('Calon', 1, 'pending');
        $this->assertSame('pending', $svc->checkIn($p->id, 1, null, 'req-bbbbbbbb1')['result']);
        $rv = $this->invite('Dicabut', 1, 'revoked');
        $this->assertSame('revoked', $svc->checkIn($rv->id, 1, null, 'req-bbbbbbbb2')['result']);
        $this->assertSame('invalid', $svc->checkIn(999999, 1, null, 'req-bbbbbbbb3')['result']);

        $this->assertTrue($svc->adjust($svc->table()->get($g->id), 2, null));
        $this->assertSame(2, $svc->table()->get($g->id)->get('checked_in'));
        $this->assertFalse($svc->adjust($svc->table()->get($g->id), 5, null), 'tidak boleh negatif');
    }

    public function testTokenParsingAndReplacement(): void
    {
        $svc = new Invitations();
        $inv = $svc->table()->getLive($this->invite('Siti')->id);
        $token = (string)$svc->token($inv);
        $this->assertSame(22, strlen($token));
        $this->assertSame($token, Invitations::parseScan('https://stagits.multipowerabadi.co.id/u/' . $token));
        $this->assertSame($token, Invitations::parseScan($token));
        $this->assertNull(Invitations::parseScan('https://evil.example/x'));
        $this->assertSame($inv->id, $svc->findByToken($token)?->id);
        $svc->issueToken($inv);
        $svc->table()->saveOrFail($inv);
        $this->assertNull($svc->findByToken($token), 'QR lama tidak berlaku setelah diganti');
        $this->assertNotSame('', (string)$inv->get('token_enc'));
        $this->assertStringNotContainsString((string)$svc->token($inv), (string)$inv->get('token_enc'), 'token disimpan terenkripsi');
    }

    // ---------- Akses ----------

    public function testScannerRoleIsLimitedAndSeesNoContactData(): void
    {
        $inv = $this->invite('Andi');
        $this->loginFully('petugas');
        $this->get('/admin');
        $this->assertRedirect('/admin/bukber/pindai');
        $this->get('/admin/bukber/pindai');
        $this->assertResponseOk();
        $this->assertHeaderContains('Permissions-Policy', 'camera=(self)');
        foreach (['/admin/bukber', '/admin/bukber/' . $inv->id, '/admin/bukber/ekspor', '/admin/konten', '/admin/berita', '/admin/agenda', '/admin/pengaturan'] as $u) {
            $this->get($u);
            $this->assertResponseCode(403, $u);
        }
        $this->post('/admin/bukber/pindai/cek', ['qr' => Invitations::url((string)(new Invitations())->token($inv))]);
        $this->assertResponseOk();
        $data = $this->json();
        $this->assertSame('Andi', $data['invitation']['name']);
        $this->assertArrayNotHasKey('phone', $data['invitation'], 'petugas tidak menerima nomor WA');
        $this->assertStringNotContainsString((string)$inv->phone, (string)$this->_response->getBody());
        $this->post('/admin/bukber/pindai/masuk', ['id' => $inv->id, 'jumlah' => 1, 'request_id' => 'petugas-req-001', 'perangkat' => 'Gerbang B']);
        $this->assertSame('ok', $this->json()['result']);
        $this->post('/admin/bukber/pindai/masuk', ['id' => $inv->id, 'jumlah' => 1, 'request_id' => 'petugas-req-002']);
        $this->assertSame('full', $this->json()['result']);
        $this->post('/admin/bukber/pindai/cek', ['qr' => 'https://contoh.test/u/AAAAAAAAAAAAAAAAAAAAAA']);
        $this->assertSame('invalid', $this->json()['result']);
        $this->assertSame(1, (new Invitations())->checkins()->find()->where(['result' => 'invalid', 'invitation_id IS' => null])->count(), 'QR asing tercatat di riwayat');
        $this->get('/admin/bukber/pindai/cari?q=and');
        $this->assertSame('Andi', $this->json()['items'][0]['name']);
    }

    public function testCameraIsBlockedElsewhereAndMedkomHasNoAccess(): void
    {
        $this->get('/');
        $this->assertHeaderContains('Permissions-Policy', 'camera=()');
        $this->loginFully('medkom');
        foreach (['/admin/bukber', '/admin/bukber/pindai'] as $u) {
            $this->get($u);
            $this->assertResponseCode(403, $u);
        }
        $this->post('/admin/bukber/pindai/masuk', ['id' => 1, 'jumlah' => 1, 'request_id' => 'medkom-req-01']);
        $this->assertResponseCode(403);
    }

    // ---------- Admin ----------

    public function testAdminCreatesApprovesRevokesAndRegeneratesQr(): void
    {
        $this->loginFully('admin');
        $this->post('/admin/bukber/baru', ['name' => 'Keluarga Rahmat', 'kind' => 'kelompok', 'quota' => 5, 'phone' => '0812-3456-7890', 'email' => 'Rahmat@Example.Test', 'angkatan' => '1998']);
        $svc = new Invitations();
        $inv = $svc->table()->find()->where(['name' => 'Keluarga Rahmat'])->firstOrFail();
        $this->assertRedirect('/admin/bukber/' . $inv->id);
        $this->assertSame('approved', $inv->get('status'));
        $this->assertSame('rahmat@example.test', $inv->get('email'));
        $this->assertMatchesRegularExpression('/^BK-[2-9A-Z]{5}$/', (string)$inv->get('code'));
        $this->get('/admin/bukber/' . $inv->id);
        $this->assertResponseOk();
        $link = (string)$svc->link($inv);
        $this->assertResponseContains(h($link));
        $this->assertResponseContains('https://wa.me/6281234567890?text=');

        $this->post('/admin/bukber/baru', ['name' => 'Salah', 'kind' => 'individu', 'quota' => 3]);
        $this->assertSame(1, (int)$svc->table()->find()->where(['name' => 'Salah'])->firstOrFail()->get('quota'), 'perorangan selalu 1');
        $this->post('/admin/bukber/baru', ['name' => 'Kebanyakan', 'kind' => 'kelompok', 'quota' => 99]);
        $this->assertResponseContains('Jumlah orang 1 sampai 20.');

        $this->post('/admin/bukber/' . $inv->id . '/email');
        $this->assertSame(1, $this->getTableLocator()->get('EmailOutbox')->find()->where(['kind' => 'bukber_invite'])->count());
        $this->post('/admin/bukber/' . $inv->id . '/email');
        $this->assertSame(1, $this->getTableLocator()->get('EmailOutbox')->find()->where(['kind' => 'bukber_invite'])->count(), 'tidak terkirim dua kali');

        $oldToken = (string)$svc->token($inv);
        $this->post('/admin/bukber/' . $inv->id . '/token');
        $this->get('/u/' . $oldToken);
        $this->assertResponseCode(404, 'QR lama mati setelah diganti');

        $fresh = $svc->table()->get($inv->id);
        $this->post('/admin/bukber/' . $inv->id . '/putuskan', ['aksi' => 'cabut', 'version' => $fresh->get('version')]);
        $this->assertSame('revoked', $svc->table()->get($inv->id)->get('status'));
        $this->assertSame('revoked', $svc->checkIn($inv->id, 1, null, 'req-cabut-001')['result']);

        $this->post('/admin/bukber/' . $inv->id . '/putuskan', ['aksi' => 'aktifkan', 'version' => 1]);
        $this->assertSame('revoked', $svc->table()->get($inv->id)->get('status'), 'versi basi ditolak');

        $this->get('/admin/bukber/ekspor');
        $this->assertResponseOk();
        $this->assertResponseContains('Keluarga Rahmat');
        $this->assertGreaterThan(0, $this->getTableLocator()->get('AuditLogs')->find()->where(['action' => 'bukber.exported'])->count());
    }

    public function testImportCreatesApprovedInvitesAndSkipsDuplicates(): void
    {
        $this->invite('Sudah Ada');
        $csv = (string)tempnam(TMP, 'imp');
        file_put_contents($csv, "Nama;Angkatan;No WA;Email;Jumlah\nAhmad;2001;0811111111;;1\nKeluarga Sari;1995;+62 812-2222-2222;sari@example.test;4\n;;;;\nSudah Ada;;;;1\nBesar;;;;50\nAhmad Dua;2001;62811111111;;1\n");
        $this->loginFully('admin');
        $this->configRequest(['files' => ['berkas' => new UploadedFile($csv, (int)filesize($csv), UPLOAD_ERR_OK, 'tamu.csv', 'text/csv')]]);
        $this->post('/admin/bukber/impor');
        $this->assertResponseOk();
        $this->assertResponseContains('Keluarga Sari');
        $this->assertResponseContains('Jumlah orang harus 1');
        preg_match('/name="token" value="([a-f0-9]{32})"/', (string)$this->_response->getBody(), $m);
        $this->replaceRequest([]);
        $this->post('/admin/bukber/impor/simpan', ['token' => $m[1]]);
        $this->assertRedirect('/admin/bukber?tampil=disetujui');
        $t = (new Invitations())->table();
        $this->assertSame('kelompok', $t->find()->where(['name' => 'Keluarga Sari'])->firstOrFail()->get('kind'));
        $this->assertSame(4, (int)$t->find()->where(['name' => 'Keluarga Sari'])->firstOrFail()->get('quota'));
        $this->assertSame(0, $t->find()->where(['name' => 'Ahmad Dua'])->count(), 'nomor WA sama (0811.. = 62811..) dilewati');
        $this->assertSame(1, $t->find()->where(['name' => 'Sudah Ada'])->count());
        $this->assertSame(0, $t->find()->where(['name' => 'Besar'])->count());
        $this->assertNotNull($t->find()->where(['name' => 'Ahmad'])->firstOrFail()->get('token_hash'));
    }

    public function testHistoryStatsAdjustEditDeleteAndCheckinMessages(): void
    {
        $g = $this->invite('Keluarga Uji', 3);
        $p = $this->invite('Menunggu Uji', 1, 'pending');
        $this->loginFully('admin');
        $svc = new Invitations();

        foreach (
            [
                [['id' => $g->id, 'jumlah' => 2, 'request_id' => 'pintu-001'], 'ok', '2 orang masuk.'],
                [['id' => $g->id, 'jumlah' => 5, 'request_id' => 'pintu-002'], 'over', 'Sisa: 1 orang.'],
                [['id' => $p->id, 'jumlah' => 1, 'request_id' => 'pintu-003', 'metode' => 'manual'], 'pending', 'belum disetujui'],
                [['id' => 999999, 'jumlah' => 1, 'request_id' => 'pintu-004'], 'invalid', 'QR tidak dikenal.'],
            ] as [$data, $result, $msg]
        ) {
            $this->post('/admin/bukber/pindai/masuk', $data);
            $this->assertResponseOk();
            $this->assertSame($result, $this->json()['result']);
            $this->assertStringContainsString($msg, (string)$this->json()['message']);
        }
        $this->post('/admin/bukber/pindai/masuk', ['id' => $g->id, 'jumlah' => 1, 'request_id' => 'x']);
        $this->assertResponseCode(400, 'request_id terlalu pendek ditolak');

        $this->post('/admin/bukber/pindai/cek', ['id' => $g->id]);
        $this->assertSame(1, $this->json()['invitation']['remaining']);
        $this->post('/admin/bukber/pindai/cek', ['id' => 999999]);
        $this->assertFalse($this->json()['ok']);

        $this->get('/admin/bukber/statistik');
        $this->assertResponseOk();
        $this->assertHeader('Cache-Control', 'no-store');
        $stats = $this->json();
        $this->assertNotEmpty($stats['recent']);
        $this->assertSame('Keluarga Uji', $stats['recent'][array_key_last($stats['recent'])]['name']);

        $this->get('/admin/bukber/riwayat');
        $this->assertResponseOk();
        $this->assertResponseContains('Keluarga Uji');
        $this->get('/admin/bukber/riwayat?hasil=over&hal=1');
        $this->assertResponseOk();
        $this->assertResponseContains('Keluarga Uji');
        $this->assertResponseNotContains('Menunggu Uji');

        $this->get('/admin/bukber/pindai/cari?q=a');
        $this->assertSame([], $this->json()['items'], 'kata kunci < 2 huruf tidak mencari');
        $this->get('/admin/bukber/pindai/cari?q=' . rawurlencode('100%'));
        $this->assertSame([], $this->json()['items'], 'karakter wildcard di-escape');

        $this->post('/admin/bukber/' . $g->id . '/koreksi', ['kurangi' => 3]);
        $this->assertFlashMessage('Jumlah koreksi harus 1 sampai 2.');
        $this->post('/admin/bukber/' . $g->id . '/koreksi', ['kurangi' => 1]);
        $this->assertRedirect('/admin/bukber/' . $g->id);
        $this->assertSame(1, (int)$svc->table()->get($g->id)->get('checked_in'));
        $this->assertSame(1, $svc->checkins()->find()->where(['invitation_id' => $g->id, 'result' => 'undo', 'count' => -1])->count());
        $this->get('/admin/bukber/' . $g->id);
        $this->assertResponseOk();

        $this->get('/admin/bukber/' . $g->id . '/ubah');
        $this->assertResponseOk();
        $fresh = $svc->table()->get($g->id);
        $this->post('/admin/bukber/' . $g->id . '/ubah', ['version' => 0, 'name' => 'Basi', 'kind' => 'kelompok', 'quota' => 3]);
        $this->assertRedirect('/admin/bukber/' . $g->id . '/ubah');
        $this->post('/admin/bukber/' . $g->id . '/ubah', ['version' => $fresh->get('version'), 'name' => '', 'kind' => 'kelompok', 'quota' => 3]);
        $this->assertResponseOk();
        $this->assertResponseContains('Undangan belum tersimpan');
        $this->post('/admin/bukber/' . $g->id . '/ubah', [
            'version' => $fresh->get('version'), 'name' => 'Keluarga Uji Baru', 'kind' => 'kelompok', 'quota' => 4, 'email' => ' ', 'notes' => '',
        ]);
        $this->assertRedirect('/admin/bukber/' . $g->id);
        $this->assertSame('Keluarga Uji Baru', $svc->table()->get($g->id)->get('name'));

        $this->post('/admin/bukber/' . $p->id . '/putuskan', ['aksi' => 'setujui', 'version' => $svc->table()->get($p->id)->get('version')]);
        $this->assertSame('approved', $svc->table()->get($p->id)->get('status'));
        $this->post('/admin/bukber/' . $p->id . '/putuskan', ['aksi' => 'entah', 'version' => $svc->table()->get($p->id)->get('version')]);
        $this->assertFlashMessage('Permintaan tidak valid atau data telah berubah. Muat ulang halaman.');

        $noMail = $this->invite('Tanpa Email');
        $this->post('/admin/bukber/' . $noMail->id . '/email');
        $this->assertFlashMessage('Email hanya untuk undangan disetujui yang memiliki alamat email.');

        $this->post('/admin/bukber/' . $g->id . '/hapus');
        $this->assertRedirect('/admin/bukber');
        $gone = $svc->table()->get($g->id);
        $this->assertNotNull($gone->get('deleted'));
        $this->assertSame('revoked', $gone->get('status'));
        $this->get('/admin/bukber/' . $g->id);
        $this->assertResponseCode(404);

        foreach (['', '?tampil=menunggu', '?q=Menunggu'] as $qs) {
            $this->get('/admin/bukber' . $qs);
            $this->assertResponseOk();
        }
    }

    public function testImportRejectsBadUploadsAndStalePreview(): void
    {
        $this->loginFully('admin');
        $this->post('/admin/bukber/impor');
        $this->assertResponseContains('Pilih berkas XLSX atau CSV terlebih dahulu.');

        $txt = (string)tempnam(TMP, 'imp');
        file_put_contents($txt, 'halo');
        $this->configRequest(['files' => ['berkas' => new UploadedFile($txt, 4, UPLOAD_ERR_OK, 'tamu.txt', 'text/plain')]]);
        $this->post('/admin/bukber/impor');
        $this->assertResponseContains('Format tidak didukung. Gunakan XLSX atau CSV.');

        $this->replaceRequest([]);
        $this->configRequest(['files' => ['berkas' => new UploadedFile($txt, 3 * 1024 * 1024, UPLOAD_ERR_OK, 'tamu.csv', 'text/csv')]]);
        $this->post('/admin/bukber/impor');
        $this->assertResponseContains('Berkas terlalu besar (maksimal 2 MB).');

        $this->replaceRequest([]);
        $this->configRequest(['files' => ['berkas' => new UploadedFile($txt, 4, UPLOAD_ERR_OK, 'tamu.xlsx', 'application/octet-stream')]]);
        $this->post('/admin/bukber/impor');
        $this->assertResponseContains('Berkas bukan XLSX yang valid.');
        $this->assertResponseNotContains('name="token" value="');

        $this->replaceRequest([]);
        $this->post('/admin/bukber/impor/simpan', ['token' => '../../etc/passwd']);
        $this->assertRedirect('/admin/bukber/impor');
        $this->assertFlashMessage('Pratinjau kedaluwarsa. Unggah ulang berkas.');
        $this->post('/admin/bukber/impor/simpan', ['token' => str_repeat('a', 32)]);
        $this->assertRedirect('/admin/bukber/impor');

        $tok = bin2hex(random_bytes(16));
        $dir = TMP . 'import' . DS;
        file_put_contents($dir . $tok . '.json', json_encode(['user' => 999999, 'at' => time(), 'records' => []]));
        $this->post('/admin/bukber/impor/simpan', ['token' => $tok]);
        $this->assertRedirect('/admin/bukber/impor', 'pratinjau milik pengguna lain ditolak');
        $this->assertFileDoesNotExist($dir . $tok . '.json');
    }

    // ---------- Publik ----------

    public function testGuestPageShowsQrWithoutContactDataAndIsNotCached(): void
    {
        $inv = $this->invite('Dewi Lestari', 3);
        $token = (string)(new Invitations())->token($inv);
        $this->get('/u/' . $token);
        $this->assertResponseOk();
        $this->assertResponseContains('Dewi Lestari');
        $this->assertResponseContains('data-qr="' . h(Invitations::url($token)) . '"');
        $this->assertResponseNotContains((string)$inv->phone);
        $this->assertHeaderContains('Cache-Control', 'no-store');
        $this->assertHeaderContains('Referrer-Policy', 'no-referrer');
        $this->assertResponseContains('noindex');
        $this->get('/u/AAAAAAAAAAAAAAAAAAAAAA');
        $this->assertResponseCode(404);
        $this->get('/u/pendek');
        $this->assertResponseCode(404);
    }

    public function testRsvpIsClosedByDefaultThenCreatesPendingWithConsent(): void
    {
        $this->get('/bukber/daftar');
        $this->assertResponseCode(404);
        (new Settings())->setFlag('feature.bukber_rsvp', true);
        $this->enableCsrfToken();
        $this->enableSecurityToken();
        $this->get('/bukber/daftar');
        $this->assertResponseOk();
        preg_match('/name="_t" value="([^"]+)"/', (string)$this->_response->getBody(), $m);
        Clock::freeze(Clock::now()->addSeconds(10));
        $base = ['_t' => $m[1], 'website' => '', 'name' => 'Rina', 'angkatan' => '2010', 'phone' => '081355556666', 'quota' => 3];
        $this->post('/bukber/daftar', $base);
        $this->assertResponseContains('Persetujuan pemrosesan data wajib');
        $this->post('/bukber/daftar', $base + ['consent' => '1']);
        $this->assertRedirect('/bukber/terima-kasih');
        Clock::freeze(null);
        $inv = (new Invitations())->table()->find()->where(['name' => 'Rina'])->firstOrFail();
        $this->assertSame('pending', $inv->get('status'));
        $this->assertSame('rsvp', $inv->get('source'));
        $this->assertSame('kelompok', $inv->get('kind'));
        $this->assertNull($inv->get('token_hash'), 'QR baru dibuat setelah disetujui');
        $this->assertNotNull($inv->get('consent_at'));

        $this->loginFully('admin');
        $this->post('/admin/bukber/' . $inv->get('id') . '/putuskan', ['aksi' => 'setujui', 'version' => $inv->get('version')]);
        $this->assertNotNull((new Invitations())->table()->get($inv->get('id'))->get('token_hash'));
    }
}
