<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Middleware\TwoFactorMiddleware;
use App\Service\AuditLogger;
use App\Service\Clock;
use App\Service\LoginThrottle;
use Authentication\PasswordHasher\DefaultPasswordHasher;
use Cake\Http\Response;

class AuthController extends AppController
{
    /** Hash tiruan agar waktu respons tidak membedakan akun ada/tidak ada (anti user-enumeration). */
    private const DUMMY = '$argon2id$v=19$m=65536,t=4,p=1$c29tZXNhbHRzb21lc2FsdA$Z0o3sQz0r4B2m6mCwq2l8x6y3n0S0W7yVtV9Lx2L4yE';

    public function login(): ?Response
    {
        $this->viewBuilder()->setLayout('admin_bare');
        if ($this->Authentication->getIdentity() !== null) {
            return $this->redirect('/admin');
        }
        if (!$this->request->is('post')) {
            return null;
        }
        $email = trim((string)$this->request->getData('email'));
        $password = (string)$this->request->getData('password');
        $ip = $this->request->clientIp();
        $throttle = new LoginThrottle();
        $audit = new AuditLogger();
        $generic = 'E-mail atau kata sandi salah, atau terlalu banyak percobaan. Coba lagi nanti.';

        if ($email === '' || $password === '' || $throttle->isBlocked($email, $ip)) {
            $audit->log('login.blocked', null, null, null, [], $ip);
            $this->Flash->error($generic);

            return null;
        }
        $users = $this->users();
        $user = $users->findActiveByEmail($email);
        $hasher = new DefaultPasswordHasher(['hashType' => PASSWORD_ARGON2ID]);
        $ok = $hasher->check($password, $user ? (string)$user->password_hash : self::DUMMY) && $user !== null;
        $throttle->record($email, $ip, $ok);
        if (!$ok) {
            $audit->log('login.failed', null, null, null, [], $ip);
            $this->Flash->error($generic);

            return null;
        }
        // Rotasi ID sesi (anti session fixation) lalu tetapkan identitas.
        $this->request->getSession()->renew();
        $this->request->getSession()->delete(TwoFactorMiddleware::SESSION_KEY);
        $this->Authentication->setIdentity($user);
        $user->set('last_login_at', Clock::now());
        $users->saveOrFail($user);
        $audit->log('login.success', $user->id, 'Users', $user->id, [], $ip);

        return $this->redirect('/admin');
    }

    public function logout(): ?Response
    {
        $this->request->allowMethod(['post']);
        $id = $this->currentUser()->id;
        $this->Authentication->logout();
        $this->request->getSession()->destroy();
        (new AuditLogger())->log('logout', $id, null, null, [], $this->request->clientIp());

        return $this->redirect('/admin/masuk');
    }
}
