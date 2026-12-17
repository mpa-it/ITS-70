<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Test\TestCase\AppTestCase;

class SiteAccessTest extends AppTestCase
{
    public function testSecurityHeadersAndNonceCsp(): void
    {
        $this->get('/');
        $this->assertResponseOk();
        $csp = $this->_response->getHeaderLine('Content-Security-Policy');
        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-[A-Za-z0-9_-]{20,}'/", $csp);
        $this->assertStringNotContainsString('unsafe-inline', $csp);
        $this->assertStringNotContainsString('unsafe-eval', $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString('frame-src https://www.google.com https://maps.google.com', $csp, 'hanya Google Maps yang boleh dibingkai');
        $this->assertResponseContains('<iframe class="place__frame" src="https://www.google.com/maps?q=Departemen%20Teknik%20Sipil%20FTSPK%20ITS');
        $this->assertResponseContains('loading="lazy"');
        $this->assertSame('nosniff', $this->_response->getHeaderLine('X-Content-Type-Options'));
        $this->assertSame('DENY', $this->_response->getHeaderLine('X-Frame-Options'));
        $this->assertNotSame('', $this->_response->getHeaderLine('Referrer-Policy'));
        $this->assertNotSame('', $this->_response->getHeaderLine('Permissions-Policy'));
    }

    public function testNonceChangesPerRequest(): void
    {
        $this->get('/');
        $a = $this->_response->getHeaderLine('Content-Security-Policy');
        $this->get('/');
        $this->assertNotSame($a, $this->_response->getHeaderLine('Content-Security-Policy'));
    }

    public function testErrorPagesAlsoCarrySecurityHeaders(): void
    {
        foreach (['/tidak-ada', '/admin/tidak-ada'] as $url) {
            $this->get($url);
            $this->assertResponseCode(404);
            $this->assertStringContainsString("default-src 'self'", $this->_response->getHeaderLine('Content-Security-Policy'), $url);
            $this->assertSame('nosniff', $this->_response->getHeaderLine('X-Content-Type-Options'), $url);
        }
    }

    public function testHealth(): void
    {
        $this->get('/health');
        $this->assertResponseCode(200);
        $this->assertContentType('application/json');
        $this->assertSame(['status' => 'ok', 'db' => 'ok'], json_decode((string)$this->_response->getBody(), true));
        $this->assertSame('no-store', $this->_response->getHeaderLine('Cache-Control'));
    }

    public function testUnknownAndFallbackRoutesAre404(): void
    {
        foreach (['/pages/home', '/users/index', '/admin/tidak-ada', '/audit-logs', '/health/index'] as $url) {
            $this->get($url);
            $this->assertResponseCode(404, $url);
        }
    }

    public function testAdminRequiresLogin(): void
    {
        foreach (['/admin', '/admin/pengguna', '/admin/pengaturan', '/admin/audit', '/admin/2fa'] as $url) {
            $this->get($url);
            $this->assertRedirect('/admin/masuk', $url);
        }
    }
}
