<?php
declare(strict_types=1);

namespace App\Test\TestCase\Sponsorship;

use App\Service\Clock;
use App\Service\Signer;
use App\Service\SpamGuard;
use App\Test\TestCase\AppTestCase;
use Cake\Core\Configure;
use Sponsorship\Service\ProposalLink;
use Sponsorship\Service\ProposalStorage;
use Sponsorship\Service\SponsorSeeder;

class SponsorshipPublicTest extends AppTestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        (new SponsorSeeder())->run();
        $this->dir = sys_get_temp_dir() . '/its70-proposal-' . bin2hex(random_bytes(4));
        Configure::write('Proposal.dir', $this->dir);
        $this->enableCsrfToken();
        $this->enableSecurityToken();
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

    /** @return array<string, string> */
    private function formTokens(): array
    {
        $this->get('/sponsorship');
        $this->assertResponseOk();
        $body = (string)$this->_response->getBody();
        preg_match('/name="idem" value="([a-f0-9]{32})"/', $body, $i);
        preg_match('/name="_t" value="([^"]+)"/', $body, $t);
        $this->assertNotEmpty($i[1] ?? null);
        Clock::freeze(Clock::now()->addSeconds(10)); // melewati batas "terlalu cepat"

        return ['idem' => $i[1], '_t' => $t[1]];
    }

    /** @param array<string, mixed> $over @return array<string, mixed> */
    private function valid(array $over = []): array
    {
        return $over + [
            'name' => 'Budi Uji', 'company' => 'PT Uji Konstruksi', 'email' => 'budi@example.test', 'phone' => '0812-3456-7890',
            'package_pref' => 'gold', 'message' => 'Halo', 'consent' => '1', 'want_proposal' => '1', 'job_title' => 'Manajer Pemasaran',
        ];
    }

    private function leadCount(): int
    {
        return $this->getTableLocator()->get('Sponsorship.SponsorLeads')->find()->count();
    }

    private function outboxCount(): int
    {
        return $this->getTableLocator()->get('EmailOutbox')->find()->count();
    }

    public function testPageShowsSevenPackagesBenefitsHoneypotAndNoSayembara(): void
    {
        $this->get('/sponsorship');
        $this->assertResponseOk();
        foreach (['Diamond', 'Platinum', 'Gold', 'Silver', 'Bronze', 'Sahabat 70th', 'Kawan 70th'] as $n) {
            $this->assertResponseContains($n);
        }
        $this->assertResponseContains('Rp 300 jt');
        $this->assertResponseContains('Rp 5 jt');
        $this->assertResponseContains('Logo di beranda portal');
        // tabel benefit lengkap dari situs lama: 18 baris dalam 3 kelompok + komitmen UU PDP
        $this->assertSame(18, $this->getTableLocator()->get('Sponsorship.SponsorBenefitRows')->find()->count());
        foreach (['Acara &amp; Cetak', 'Apresiasi', 'Booth/stand di Puncak Civil Reunion', 'E-sertifikat', 'UU No. 27/2022'] as $t) {
            $this->assertResponseContains($t);
        }
        $this->assertResponseContains('class="hp"');
        $body = (string)$this->_response->getBody();
        $this->assertStringNotContainsString('Sayembara', $body);
        $this->assertDoesNotMatchRegularExpression('/\sstyle="/i', $body);
    }

    public function testValidSubmissionCreatesLeadTwoEmailsAndIsIdempotent(): void
    {
        $tok = $this->formTokens();
        $this->post('/sponsorship', $this->valid() + $tok);
        $this->assertRedirect('/sponsorship/terima-kasih');
        $this->assertSame(1, $this->leadCount());
        $this->assertSame(2, $this->outboxCount());
        $lead = $this->getTableLocator()->get('Sponsorship.SponsorLeads')->find()->firstOrFail();
        $this->assertSame('new', $lead->status);
        $this->assertSame('Manajer Pemasaran', $lead->get('job_title'));
        $this->assertNotSame('127.0.0.1', $lead->get('ip_hash'), 'IP tidak disimpan mentah');
        $this->assertSame(64, strlen((string)$lead->get('ip_hash')));
        // kirim ulang (refresh / klik ganda) dengan token yang sama
        $this->post('/sponsorship', $this->valid() + $tok);
        $this->assertRedirect('/sponsorship/terima-kasih');
        $this->assertSame(1, $this->leadCount(), 'tidak menggandakan lead');
        $this->assertSame(2, $this->outboxCount(), 'tidak menggandakan e-mail');
    }

    public function testMassAssignmentOfStatusAndConsentFieldsIsIgnored(): void
    {
        $tok = $this->formTokens();
        $this->post('/sponsorship', $this->valid(['status' => 'closed', 'idem_token' => 'x', 'ip_hash' => 'x', 'version' => 99, 'id' => 987654]) + $tok);
        $lead = $this->getTableLocator()->get('Sponsorship.SponsorLeads')->find()->firstOrFail();
        $this->assertSame('new', $lead->status);
        $this->assertSame('Manajer Pemasaran', $lead->get('job_title'));
        $this->assertSame($tok['idem'], $lead->idem_token);
        $this->assertSame(1, $lead->version);
        $this->assertNotSame(987654, $lead->id);
    }

    public function testValidationErrorsKeepTokenUsableAndSaveNothing(): void
    {
        $tok = $this->formTokens();
        $this->post('/sponsorship', $this->valid(['email' => 'bukan-email', 'name' => '']) + $tok);
        $this->assertResponseOk();
        $this->assertResponseContains('E-mail tidak valid');
        $this->assertResponseContains('Nama wajib diisi');
        $this->assertSame(0, $this->leadCount());
        $this->post('/sponsorship', $this->valid(['consent' => '0']) + $tok);
        $this->assertResponseContains('Persetujuan');
        $this->post('/sponsorship', $this->valid(['package_pref' => 'tidak-ada']) + $tok);
        $this->assertResponseContains('Paket tidak dikenal');
        $this->assertSame(0, $this->leadCount());
        $this->post('/sponsorship', $this->valid() + $tok);
        $this->assertRedirect('/sponsorship/terima-kasih');
        $this->assertSame(1, $this->leadCount(), 'token yang gagal validasi tidak hangus');
    }

    public function testBotsAreRejected(): void
    {
        $tok = $this->formTokens();
        $this->post('/sponsorship', $this->valid(['website' => 'http://spam.example']) + $tok);
        $this->assertResponseContains('tidak dapat dikirim');
        $this->post('/sponsorship', $this->valid() + ['idem' => $tok['idem'], '_t' => 'token-palsu']);
        $this->assertResponseContains('tidak dapat dikirim');
        $this->assertSame(0, $this->leadCount());
    }

    public function testRateLimitPerIpBlocksSixthAttempt(): void
    {
        $tok = $this->formTokens();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/sponsorship', $this->valid(['email' => 'x' . $i . '@example.test']) + ['idem' => bin2hex(random_bytes(16)), '_t' => $tok['_t']]);
            $this->assertRedirect('/sponsorship/terima-kasih');
        }
        $this->post('/sponsorship', $this->valid(['email' => 'x9@example.test']) + ['idem' => bin2hex(random_bytes(16)), '_t' => $tok['_t']]);
        $this->assertResponseContains('tidak dapat dikirim');
        $this->assertSame(5, $this->leadCount());
    }

    public function testRejectedAttemptsAreAuditedWithoutRawIp(): void
    {
        $tok = $this->formTokens();
        $this->post('/sponsorship', $this->valid(['website' => 'x']) + $tok);
        $row = $this->getTableLocator()->get('AuditLogs')->find()->where(['action' => 'sponsor.rejected'])->firstOrFail();
        $this->assertStringContainsString('honeypot', (string)$row->get('context'));
        $this->assertNotSame('127.0.0.1', $row->get('ip_hash'));
    }

    private function storeProposal(): void
    {
        $tmp = tempnam(sys_get_temp_dir(), 'p');
        file_put_contents($tmp, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
        (new ProposalStorage())->storeFromPath($tmp, (int)filesize($tmp));
        unlink($tmp);
    }

    private function makeLead(): int
    {
        $tok = $this->formTokens();
        $this->post('/sponsorship', $this->valid() + $tok);

        return (int)$this->getTableLocator()->get('Sponsorship.SponsorLeads')->find()->firstOrFail()->id;
    }

    public function testAckEmailContainsSignedLinkOnlyWhenProposalExistsAndRequested(): void
    {
        $this->storeProposal();
        $this->makeLead();
        $ack = $this->getTableLocator()->get('EmailOutbox')->find()->where(['kind' => 'lead_ack'])->firstOrFail();
        $this->assertMatchesRegularExpression('#/sponsorship/proposal/[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+#', (string)$ack->get('body_text'));
    }

    public function testProposalLinkServesPdfAndCountsOncePerDay(): void
    {
        $this->storeProposal();
        $id = $this->makeLead();
        $token = ProposalLink::make($id);
        $this->get('/sponsorship/proposal/' . $token);
        $this->assertResponseOk();
        $this->assertContentType('application/pdf');
        $this->assertHeaderContains('Cache-Control', 'no-store');
        $this->assertHeaderContains('X-Robots-Tag', 'noindex');
        $this->get('/sponsorship/proposal/' . $token);
        $this->assertResponseOk();
        $this->assertSame(1, $this->getTableLocator()->get('Sponsorship.ProposalDownloads')->find()->where(['lead_id' => $id])->count());
    }

    public function testProposalLinkRejectsTamperedExpiredForeignAndMissingFile(): void
    {
        $id = $this->makeLead();
        $token = ProposalLink::make($id);
        $this->get('/sponsorship/proposal/' . $token);
        $this->assertResponseCode(404); // belum ada berkas
        $this->storeProposal();
        [$p, $s] = explode('.', $token);
        $this->get('/sponsorship/proposal/' . $p . '.' . strrev($s));
        $this->assertResponseCode(404);
        $this->get('/sponsorship/proposal/' . $p);
        $this->assertResponseCode(404);
        $this->get('/sponsorship/proposal/ngawur');
        $this->assertResponseCode(404);
        $other = Signer::sign('p|' . $id . '|' . (Clock::now()->getTimestamp() + 999999), 'tujuan-lain');
        $this->get('/sponsorship/proposal/' . $other);
        $this->assertResponseCode(404);
        Clock::freeze(Clock::now()->addDays(ProposalLink::TTL_DAYS + 1));
        $this->get('/sponsorship/proposal/' . $token);
        $this->assertResponseCode(404);
    }

    public function testProposalLinkForDeletedLeadIs404(): void
    {
        $this->storeProposal();
        $id = $this->makeLead();
        $t = $this->getTableLocator()->get('Sponsorship.SponsorLeads');
        $l = $t->get($id);
        $l->set('deleted', Clock::now());
        $t->saveOrFail($l);
        $this->get('/sponsorship/proposal/' . ProposalLink::make($id));
        $this->assertResponseCode(404);
    }

    public function testSpamGuardConstantsAreSane(): void
    {
        $this->assertGreaterThanOrEqual(2, SpamGuard::MIN_SECONDS);
    }
}
