<?php
declare(strict_types=1);

namespace App\Test\TestCase\Policy;

use App\Model\Entity\User;
use App\Policy\RequestPolicy;
use Authorization\AuthorizationService;
use Authorization\IdentityDecorator;
use Authorization\Policy\MapResolver;
use Cake\Routing\Route\RedirectRoute;
use Cake\Routing\Router;
use Cake\TestSuite\TestCase;

class RequestPolicyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->loadRoutes();
    }

    /** Tidak ada rute yang boleh lolos tanpa aturan eksplisit di RequestPolicy::RULES. */
    public function testEveryRoutedActionHasAnExplicitRule(): void
    {
        $this->assertNotEmpty(Router::routes(), 'rute harus termuat');
        $missing = [];
        foreach (Router::routes() as $route) {
            if ($route instanceof RedirectRoute) {
                continue; // redirect 301 murni, tanpa controller
            }
            $d = $route->defaults;
            if (!isset($d['controller'], $d['action'])) {
                $missing[] = 'rute tanpa controller/action: ' . $route->template;
                continue;
            }
            $key = (isset($d['prefix']) ? $d['prefix'] . '/' : '') . $d['controller'];
            if (!isset(RequestPolicy::RULES[$key][$d['action']])) {
                $missing[] = "{$key}::{$d['action']} ({$route->template})";
            }
        }
        $this->assertSame([], $missing, 'Rute tanpa aturan otorisasi');
    }

    public function testNoCatchAllFallbackRoutes(): void
    {
        $this->assertNotEmpty(Router::routes());
        foreach (Router::routes() as $route) {
            $this->assertStringNotContainsString('{controller}', $route->template, 'fallbacks() tidak boleh dipakai');
        }
    }

    public function testDecisionMatrix(): void
    {
        $mk = fn(string $role, bool $active = true) => new IdentityDecorator(
            new AuthorizationService(new MapResolver()),
            (function () use ($role, $active) {
                $u = new User();
                $u->patch(['role' => $role, 'is_active' => $active], ['guard' => false]);

                return $u;
            })(),
        );
        $sa = [User::ROLE_SUPER_ADMIN];
        $this->assertFalse(RequestPolicy::decide(null, null), 'tak terdaftar = tolak');
        $this->assertTrue(RequestPolicy::decide(RequestPolicy::PUBLIC, null));
        $this->assertFalse(RequestPolicy::decide(RequestPolicy::AUTH, null));
        $this->assertTrue(RequestPolicy::decide(RequestPolicy::AUTH, $mk('medkom')));
        $this->assertFalse(RequestPolicy::decide(RequestPolicy::AUTH, $mk('medkom', false)), 'nonaktif ditolak');
        $this->assertFalse(RequestPolicy::decide(RequestPolicy::AUTH, $mk('peran_ngawur')));
        $this->assertTrue(RequestPolicy::decide($sa, $mk('super_admin')));
        $this->assertFalse(RequestPolicy::decide($sa, $mk('admin')));
        $this->assertFalse(RequestPolicy::decide($sa, $mk('medkom')));
    }
}
