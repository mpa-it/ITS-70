<?php
declare(strict_types=1);

namespace App\Test\TestCase;

use App\Model\Entity\User;
use App\Model\Table\UsersTable;
use App\Service\Clock;
use App\Service\Settings;
use Cake\Datasource\ConnectionManager;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use OTPHP\TOTP;

abstract class AppTestCase extends TestCase
{
    use IntegrationTestTrait {
        _sendRequest as private traitSendRequest;
    }

    public const PASSWORD = 'kata-sandi-uji-12345';

    protected function setUp(): void
    {
        parent::setUp();
        $conn = ConnectionManager::get('test');
        foreach (['agendas', 'content_items', 'committee_members', 'committee_roles', 'sponsor_leads', 'sponsor_packages', 'sponsor_benefit_rows', 'proposal_downloads', 'email_outbox', 'rate_hits', 'users', 'login_attempts', 'settings', 'audit_logs', 'job_locks', 'idempotency_keys', 'invitations', 'checkins', 'content_pillars', 'content_pics'] as $t) {
            $conn->execute("DELETE FROM {$t}");
        }
        Clock::freeze(null);
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        Clock::freeze(null);
        parent::tearDown();
    }

    /** Sesi CLI direset tiap Session::start(); bawa data sesi antar-permintaan agar alur login nyata teruji. */
    protected function _sendRequest(array|string $url, string $method, array|string $data = []): void
    {
        $this->traitSendRequest($url, $method, $data);
        $this->_session = $_SESSION ?? [];
    }

    protected function makeUser(string $role, ?string $email = null, bool $active = true): User
    {
        $t = $this->getTableLocator()->get('Users');
        $u = $t->newEmptyEntity();
        $u->patch([
            'email' => $email ?? $role . '@example.test', 'name' => 'Uji ' . $role, 'role' => $role,
            'password_hash' => UsersTable::hashPassword(self::PASSWORD), 'is_active' => $active,
        ], ['guard' => false]);

        return $t->saveOrFail($u);
    }

    /** Nyalakan saklar verifikasi autentikator (bawaan mati) untuk tes alur 2FA. */
    protected function enableTwoFactor(): void
    {
        (new Settings())->setFlag('feature.two_factor', true);
    }

    /** Login penuh, termasuk 2FA bila saklarnya menyala (Super Admin/Admin wajib TOTP). */
    protected function loginFully(string $role): User
    {
        $u = $this->makeUser($role);
        $this->loginAs($u);
        if (in_array($role, User::TWO_FACTOR_ROLES, true) && Settings::twoFactorOn()) {
            $this->get('/admin/2fa');
            $secret = $_SESSION['Auth2fa']['pending'] ?? null;
            $this->post('/admin/2fa', ['code' => TOTP::createFromSecret($secret)->now()]);
        }

        return $u;
    }

    protected function loginAs(User $u): void
    {
        $this->enableCsrfToken();
        $this->enableSecurityToken();
        $this->post('/admin/masuk', ['email' => $u->email, 'password' => self::PASSWORD]);
    }
}
