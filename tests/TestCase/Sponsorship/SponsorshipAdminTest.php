<?php
declare(strict_types=1);

namespace App\Test\TestCase\Sponsorship;

use App\Service\Clock;
use App\Service\Outbox;
use App\Test\TestCase\AppTestCase;
use Cake\Core\Configure;
use Laminas\Diactoros\UploadedFile;
use Sponsorship\Service\SponsorSeeder;

class SponsorshipAdminTest extends AppTestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        (new SponsorSeeder())->run();
        $this->dir = sys_get_temp_dir() . '/its70-proposal-' . bin2hex(random_bytes(4));
        Configure::write('Proposal.dir', $this->dir);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/*') ?: [] as $f) {
            unlink($f);
        }
        if (is_dir($this->dir)) {
            rmdir($this->dir);
        }
        Configure::delete('Proposal.dir');
        parent::tearDown();
    }

    private function lead(): int
    {
        $t = $this->getTableLocator()->get('Sponsorship.SponsorLeads');
        $e = $t->newEmptyEntity();
        $e->patch([
            'idem_token' => bin2hex(random_bytes(16)), 'name' => 'Budi', 'company' => 'PT Uji', 'email' => 'b@example.test',
            'consent_at' => Clock::now(), 'consent_text_ver' => 'v1', 'ip_hash' => str_repeat('a', 64), 'status' => 'new',
        ], ['guard' => false]);

        return (int)$t->saveOrFail($e)->id;
    }

    private function pdfUpload(string $content, string $name = 'p.pdf'): UploadedFile
    {
        $f = tempnam(sys_get_temp_dir(), 'up');
        file_put_contents($f, $content);

        return new UploadedFile($f, strlen($content), UPLOAD_ERR_OK, $name, 'application/pdf');
    }

    private function upload(UploadedFile $f): void
    {
        $this->configRequest(['files' => ['proposal' => $f]]);
        $this->post('/admin/proposal/unggah', []);
        unset($this->_request['files']);
    }

    public function testAnonymousAndMedkomAreBlockedEverywhere(): void
    {
        $id = $this->lead();
        foreach (['/admin/sponsor', '/admin/sponsor/' . $id, '/admin/proposal', '/admin/outbox'] as $url) {
            $this->get($url);
            $this->assertRedirectContains('/admin/masuk');
        }
        $this->loginAs($this->makeUser('medkom'));
        foreach (['/admin/sponsor', '/admin/sponsor/' . $id, '/admin/proposal', '/admin/outbox'] as $url) {
            $this->get($url);
            $this->assertResponseCode(403);
        }
        $this->post('/admin/sponsor/' . $id . '/status', ['status' => 'closed', 'version' => 1]);
        $this->assertResponseCode(403);
    }

    public function testAdminViewsLeadIsAuditedAndChangesStatusWithConcurrencyCheck(): void
    {
        $this->loginFully('admin');
        $id = $this->lead();
        $this->get('/admin/sponsor');
        $this->assertResponseContains('PT Uji');
        $this->get('/admin/sponsor/' . $id);
        $this->assertResponseOk();
        $this->assertSame(1, $this->getTableLocator()->get('AuditLogs')->find()->where(['action' => 'sponsor.viewed'])->count());
        $this->post('/admin/sponsor/' . $id . '/status', ['status' => 'contacted', 'version' => 1]);
        $this->assertSame('contacted', $this->getTableLocator()->get('Sponsorship.SponsorLeads')->get($id)->status);
        $this->post('/admin/sponsor/' . $id . '/status', ['status' => 'closed', 'version' => 1]);
        $this->assertSame('contacted', $this->getTableLocator()->get('Sponsorship.SponsorLeads')->get($id)->status, 'versi basi ditolak');
        $this->post('/admin/sponsor/' . $id . '/status', ['status' => 'ngawur', 'version' => 2]);
        $this->assertSame('contacted', $this->getTableLocator()->get('Sponsorship.SponsorLeads')->get($id)->status);
    }

    public function testProposalIsSuperAdminOnly(): void
    {
        $this->loginFully('admin');
        $this->get('/admin/proposal');
        $this->assertResponseCode(403);
        $this->post('/admin/proposal/unduh');
        $this->assertResponseCode(403);
    }

    public function testSuperAdminUploadsOnlyRealPdfsAndDownloadIsAudited(): void
    {
        $this->loginFully('super_admin');
        $this->upload($this->pdfUpload('<?php echo 1; ?> bukan pdf'));
        $this->assertRedirect('/admin/proposal');
        $this->assertFileDoesNotExist($this->dir . '/current.pdf');
        $this->upload($this->pdfUpload("%PDF-1.4\n%%EOF\n"));
        $this->assertFileExists($this->dir . '/current.pdf');
        $this->assertSame(1, $this->getTableLocator()->get('AuditLogs')->find()->where(['action' => 'proposal.uploaded'])->count());
        $this->get('/admin/proposal/unduh');
        $this->assertResponseCode(405);
        $this->post('/admin/proposal/unduh');
        $this->assertResponseOk();
        $this->assertContentType('application/pdf');
        $this->assertSame(1, $this->getTableLocator()->get('AuditLogs')->find()->where(['action' => 'proposal.downloaded'])->count());
        $this->assertStringNotContainsString('webroot', $this->dir, 'berkas di luar webroot');
    }

    public function testOutboxPageShowsStatus(): void
    {
        $this->loginFully('super_admin');
        (new Outbox())->enqueue('x', 'lead_ack', 'a@example.test', 'S', 'B');
        $this->get('/admin/outbox');
        $this->assertResponseOk();
        $this->assertResponseContains('PENDING');
        $this->assertResponseContains('SMTP belum dikonfigurasi');
    }
}
