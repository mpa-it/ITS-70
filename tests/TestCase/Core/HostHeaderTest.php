<?php
declare(strict_types=1);

namespace App\Test\TestCase\Core;

use App\Middleware\HostHeaderMiddleware;
use Cake\Core\Configure;
use Cake\Http\Exception\BadRequestException;
use Cake\Http\Exception\InternalErrorException;
use Cake\Http\Response;
use Cake\Http\ServerRequestFactory;
use Cake\TestSuite\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

class HostHeaderTest extends TestCase
{
    private bool $debug;
    private mixed $base;

    protected function setUp(): void
    {
        parent::setUp();
        $this->debug = (bool)Configure::read('debug');
        $this->base = Configure::read('App.fullBaseUrl');
        Configure::write('debug', false);
    }

    protected function tearDown(): void
    {
        Configure::write('debug', $this->debug);
        Configure::write('App.fullBaseUrl', $this->base);
        parent::tearDown();
    }

    private function hit(string $host, string $uri = '/'): int
    {
        return $this->respond($host, $uri)->getStatusCode();
    }

    private function respond(string $host, string $uri = '/'): ResponseInterface
    {
        $req = ServerRequestFactory::fromGlobals([
            'HTTP_HOST' => $host, 'REQUEST_URI' => $uri, 'HTTPS' => 'on', 'QUERY_STRING' => (string)parse_url($uri, PHP_URL_QUERY),
        ]);
        $next = new class implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): Response
            {
                return new Response(['status' => 204]);
            }
        };

        return (new HostHeaderMiddleware())->process($req, $next);
    }

    public function testMatchingHostPassesCaseInsensitively(): void
    {
        Configure::write('App.fullBaseUrl', 'https://www.tekniksipilits70th.com');
        $this->assertSame(204, $this->hit('WWW.TeknikSipilITS70th.com'));
    }

    public function testForeignHostIsRejected(): void
    {
        Configure::write('App.fullBaseUrl', 'https://www.tekniksipilits70th.com');
        $this->expectException(BadRequestException::class);
        $this->hit('evil.example');
    }

    public function testMissingBaseUrlFailsClosedInProduction(): void
    {
        Configure::write('App.fullBaseUrl', '');
        $this->expectException(InternalErrorException::class);
        $this->hit('www.tekniksipilits70th.com');
    }

    public function testDebugModeSkipsCheck(): void
    {
        Configure::write('debug', true);
        Configure::write('App.fullBaseUrl', 'https://www.tekniksipilits70th.com');
        $this->assertSame(204, $this->hit('anything.test'));
    }

    public function testApexIsRedirectedPermanentlyToWwwKeepingPathAndQuery(): void
    {
        Configure::write('App.fullBaseUrl', 'https://www.tekniksipilits70th.com');
        $r = $this->respond('TeknikSipilITS70th.com', '/agenda/civilrun?x=1');
        $this->assertSame(301, $r->getStatusCode());
        $this->assertSame('https://www.tekniksipilits70th.com/agenda/civilrun?x=1', $r->getHeaderLine('Location'));
        foreach (['//evil.example', '/\\evil.example', '/@evil.example'] as $trick) {
            $loc = $this->respond('tekniksipilits70th.com', $trick)->getHeaderLine('Location');
            $this->assertSame('www.tekniksipilits70th.com', parse_url($loc, PHP_URL_HOST), 'tujuan selalu di host kanonik: ' . $trick);
        }
    }

    public function testAliasHostsFromEnvRedirectTemporarilyAndOthersStillFail(): void
    {
        Configure::write('App.fullBaseUrl', 'https://www.tekniksipilits70th.com');
        putenv('APP_ALIAS_HOSTS= Stagits.Multipowerabadi.co.id , lain.example.test');
        try {
            $r = $this->respond('stagits.multipowerabadi.co.id', '/admin/masuk');
            $this->assertSame(302, $r->getStatusCode());
            $this->assertSame('https://www.tekniksipilits70th.com/admin/masuk', $r->getHeaderLine('Location'));
            $this->expectException(BadRequestException::class);
            $this->hit('evil.example');
        } finally {
            putenv('APP_ALIAS_HOSTS');
        }
    }

    public function testApexRuleOnlyAppliesWhenCanonicalHostStartsWithWww(): void
    {
        Configure::write('App.fullBaseUrl', 'https://stagits.multipowerabadi.co.id');
        $this->expectException(BadRequestException::class);
        $this->hit('multipowerabadi.co.id');
    }
}
