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

    private function hit(string $host): int
    {
        $req = ServerRequestFactory::fromGlobals(['HTTP_HOST' => $host, 'REQUEST_URI' => '/', 'HTTPS' => 'on']);
        $next = new class implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): Response
            {
                return new Response(['status' => 204]);
            }
        };

        return (new HostHeaderMiddleware())->process($req, $next)->getStatusCode();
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
}
