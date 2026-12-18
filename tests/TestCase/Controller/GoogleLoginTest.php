<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Service\GoogleOAuth;
use App\Test\TestCase\AppTestCase;
use Cake\Http\Client;
use Cake\Http\Client\Response as ClientResponse;

/** Masuk dengan Google: hanya staf terdaftar, validasi state/nonce/aud/email, 2FA tetap wajib, tidak bisa ambil alih akun. */
class GoogleLoginTest extends AppTestCase
{
    private const CID = 'uji-client-id.apps.googleusercontent.com';

    protected function setUp(): void
    {
        parent::setUp();
        putenv('GOOGLE_CLIENT_ID=' . self::CID);
        putenv('GOOGLE_CLIENT_SECRET=rahasia-uji');
    }

    protected function tearDown(): void
    {
        putenv('GOOGLE_CLIENT_ID');
        putenv('GOOGLE_CLIENT_SECRET');
        Client::clearMockResponses();
        parent::tearDown();
    }

    /** @return array{state:string, nonce:string} */
    private function begin(): array
    {
        $this->get('/admin/masuk/google');
        $this->assertResponseCode(302);
        $loc = (string)$this->_response->getHeaderLine('Location');
        $this->assertStringStartsWith(GoogleOAuth::AUTH_URL . '?', $loc);
        parse_str((string)parse_url($loc, PHP_URL_QUERY), $q);
        $this->assertSame(self::CID, $q['client_id']);
        $this->assertSame('S256', $q['code_challenge_method']);
        $this->assertNotEmpty($q['code_challenge']);
        $this->assertSame('openid email profile', $q['scope']);

        return ['state' => (string)$q['state'], 'nonce' => (string)$q['nonce']];
    }

    /** @param array<string, mixed> $claims */
    private function mockToken(array $claims, int $status = 200): void
    {
        $b64 = static fn(string $s): string => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
        $jwt = $b64('{"alg":"RS256"}') . '.' . $b64((string)json_encode($claims)) . '.sig';
        Client::addMockResponse('POST', GoogleOAuth::TOKEN_URL, new ClientResponse(['HTTP/1.1 ' . $status, 'Content-Type: application/json'], (string)json_encode(['id_token' => $jwt, 'access_token' => 'x'])));
    }

    /** @return array<string, mixed> */
    private function claims(string $nonce, array $over = []): array
    {
        return $over + [
            'iss' => 'https://accounts.google.com', 'aud' => self::CID, 'sub' => '1122334455', 'email' => 'admin@example.test',
            'email_verified' => true, 'nonce' => $nonce, 'iat' => time(), 'exp' => time() + 3600, 'name' => 'Admin Uji',
        ];
    }

    public function testButtonHiddenAndRouteClosedWithoutCredentials(): void
    {
        putenv('GOOGLE_CLIENT_ID');
        $this->get('/admin/masuk');
        $this->assertResponseOk();
        $this->assertResponseNotContains('Masuk dengan Google');
        $this->get('/admin/masuk/google');
        $this->assertRedirect('/admin/masuk');
    }

    public function testValidLoginBindsAccountAndStillRequiresTwoFactor(): void
    {
        $this->enableTwoFactor();
        $u = $this->makeUser('admin', 'Admin@Example.Test');
        $this->get('/admin/masuk');
        $this->assertResponseContains('Masuk dengan Google');
        $s = $this->begin();
        $this->mockToken($this->claims($s['nonce']));
        $this->get('/admin/masuk/google/kembali?state=' . urlencode($s['state']) . '&code=kode-uji');
        $this->assertRedirect('/admin');
        $this->assertSame('1122334455', $this->getTableLocator()->get('Users')->get($u->id)->get('google_sub'));
        $log = $this->getTableLocator()->get('AuditLogs')->find()->where(['action' => 'login.success'])->orderBy(['id' => 'DESC'])->firstOrFail();
        $this->assertStringContainsString('google', (string)$log->get('context'));
        $this->get('/admin');
        $this->assertRedirect('/admin/2fa', 'Admin tetap wajib 2FA setelah masuk dengan Google');
    }

    public function testStateIsSingleUseAndMustMatch(): void
    {
        $this->makeUser('admin');
        $s = $this->begin();
        $this->mockToken($this->claims($s['nonce']));
        $this->get('/admin/masuk/google/kembali?state=palsu&code=kode-uji');
        $this->assertRedirect('/admin/masuk');
        $this->get('/admin/masuk/google/kembali?state=' . urlencode($s['state']) . '&code=kode-uji');
        $this->assertRedirect('/admin/masuk', 'state sudah terpakai (sekali pakai)');
        $this->get('/admin/pengaturan');
        $this->assertRedirectContains('/admin/masuk');
    }

    public function testInvalidClaimsAreRejected(): void
    {
        $this->makeUser('admin');
        foreach (
            [
                'aud salah' => ['aud' => 'aplikasi-lain'],
                'iss salah' => ['iss' => 'https://evil.example'],
                'kedaluwarsa' => ['exp' => time() - 3600],
                'email belum terverifikasi' => ['email_verified' => false],
                'nonce salah' => ['nonce' => 'lain'],
            ] as $why => $over
        ) {
            $s = $this->begin();
            Client::clearMockResponses();
            $this->mockToken($this->claims($s['nonce'], $over));
            $this->get('/admin/masuk/google/kembali?state=' . urlencode($s['state']) . '&code=kode-uji');
            $this->assertRedirect('/admin/masuk', $why);
            $this->get('/admin/pengaturan');
            $this->assertRedirectContains('/admin/masuk', $why . ': tidak boleh masuk');
        }
        $this->assertGreaterThanOrEqual(5, $this->getTableLocator()->get('AuditLogs')->find()->where(['action' => 'login.google_failed'])->count());
    }

    public function testUnknownEmailAndAccountTakeoverAreDenied(): void
    {
        $s = $this->begin();
        $this->mockToken($this->claims($s['nonce'], ['email' => 'orang.lain@gmail.com']));
        $this->get('/admin/masuk/google/kembali?state=' . urlencode($s['state']) . '&code=kode-uji');
        $this->assertRedirect('/admin/masuk');
        $this->assertFlashMessage('Akun Google ini tidak terdaftar sebagai staf aktif. Hubungi Super Admin.');

        $u = $this->makeUser('medkom', 'medkom@example.test');
        $t = $this->getTableLocator()->get('Users');
        $row = $t->get($u->id);
        $row->set('google_sub', 'sub-asli');
        $t->saveOrFail($row);
        Client::clearMockResponses();
        $s = $this->begin();
        $this->mockToken($this->claims($s['nonce'], ['email' => 'medkom@example.test', 'sub' => 'sub-penyusup']));
        $this->get('/admin/masuk/google/kembali?state=' . urlencode($s['state']) . '&code=kode-uji');
        $this->assertRedirect('/admin/masuk', 'akun Google lain beremail sama tidak boleh mengambil alih');
        $this->assertSame('sub-asli', $t->get($u->id)->get('google_sub'));
    }

    public function testInactiveStaffCannotLoginAndScannerLandsOnScanner(): void
    {
        $this->makeUser('admin', 'nonaktif@example.test', false);
        $s = $this->begin();
        $this->mockToken($this->claims($s['nonce'], ['email' => 'nonaktif@example.test']));
        $this->get('/admin/masuk/google/kembali?state=' . urlencode($s['state']) . '&code=kode-uji');
        $this->assertRedirect('/admin/masuk');

        $this->makeUser('petugas', 'petugas@example.test');
        Client::clearMockResponses();
        $s = $this->begin();
        $this->mockToken($this->claims($s['nonce'], ['email' => 'petugas@example.test', 'sub' => '999']));
        $this->get('/admin/masuk/google/kembali?state=' . urlencode($s['state']) . '&code=kode-uji');
        $this->assertRedirect('/admin/bukber/pindai');
    }

    public function testUserCanUnlinkGoogle(): void
    {
        $u = $this->loginFully('medkom');
        $t = $this->getTableLocator()->get('Users');
        $row = $t->get($u->id);
        $row->set('google_sub', 'abc');
        $t->saveOrFail($row);
        $this->get('/admin/akun');
        $this->assertResponseContains('Terhubung');
        $this->post('/admin/akun/google/putus');
        $this->assertRedirect('/admin/akun');
        $this->assertNull($t->get($u->id)->get('google_sub'));
    }
}
