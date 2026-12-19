<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Middleware\TwoFactorMiddleware;
use App\Model\Entity\User;
use App\Service\AuditLogger;
use App\Service\Clock;
use App\Service\GoogleOAuth;
use App\Service\LoginThrottle;
use Authentication\PasswordHasher\DefaultPasswordHasher;
use Cake\Http\Response;
use RuntimeException;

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
        $this->set('googleEnabled', GoogleOAuth::enabled());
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

        return $this->signIn($user, 'password');
    }

    /** Mulai masuk dengan Google (khusus staf terdaftar). */
    public function google(): ?Response
    {
        if ($this->Authentication->getIdentity() !== null) {
            return $this->redirect('/admin');
        }
        if (!GoogleOAuth::enabled()) {
            $this->Flash->error('Masuk dengan Google belum diaktifkan.');

            return $this->redirect('/admin/masuk');
        }

        return $this->redirect((new GoogleOAuth())->authorizationUrl($this->request->getSession()));
    }

    /** Kembali dari Google: validasi, cocokkan dengan akun staf aktif, lalu proses yang sama dengan masuk biasa (2FA bila saklarnya menyala). */
    public function googleCallback(): ?Response
    {
        if (!GoogleOAuth::enabled()) {
            return $this->redirect('/admin/masuk');
        }
        $ip = $this->request->clientIp();
        $audit = new AuditLogger();
        $throttle = new LoginThrottle();
        try {
            $g = (new GoogleOAuth())->complete($this->request->getQueryParams(), $this->request->getSession());
        } catch (RuntimeException $e) {
            $audit->log('login.google_failed', null, null, null, ['why' => $e->getMessage()], $ip);
            $this->Flash->error($e->getMessage());

            return $this->redirect('/admin/masuk');
        }
        $denied = 'Akun Google ini tidak terdaftar sebagai staf aktif. Hubungi Super Admin.';
        if ($throttle->isBlocked($g['email'], $ip)) {
            $audit->log('login.blocked', null, null, null, ['method' => 'google'], $ip);
            $this->Flash->error('Terlalu banyak percobaan. Coba lagi nanti.');

            return $this->redirect('/admin/masuk');
        }
        $users = $this->users();
        $user = $users->find('active')->where(['Users.google_sub' => $g['sub']])->first();
        if (!$user instanceof User) {
            $byEmail = $users->find('active')
                ->where(fn($exp, $q) => $exp->eq($q->func()->lower(['Users.email' => 'identifier']), $g['email']))
                ->first();
            $byEmail = $byEmail instanceof User ? $byEmail : null;
            // Akun yang sudah terikat ke akun Google lain tidak boleh diambil alih lewat email yang sama.
            if ($byEmail !== null && ($byEmail->get('google_sub') === null || $byEmail->get('google_sub') === $g['sub'])) {
                $byEmail->set('google_sub', $g['sub']);
                $user = $byEmail;
            }
        }
        $throttle->record($g['email'], $ip, $user instanceof User);
        if (!$user instanceof User) {
            $audit->log('login.google_denied', null, null, null, [], $ip);
            $this->Flash->error($denied);

            return $this->redirect('/admin/masuk');
        }

        return $this->signIn($user, 'google');
    }

    private function signIn(User $user, string $method): ?Response
    {
        $users = $this->users();
        // Rotasi ID sesi (anti session fixation) lalu tetapkan identitas.
        $this->request->getSession()->renew();
        $this->request->getSession()->delete(TwoFactorMiddleware::SESSION_KEY);
        $this->Authentication->setIdentity($user);
        $user->set('last_login_at', Clock::now());
        $users->saveOrFail($user);
        (new AuditLogger())->log('login.success', $user->id, 'Users', $user->id, ['method' => $method], $this->request->clientIp());

        return $this->redirect(match ($user->role) {
            User::ROLE_SCANNER => '/admin/bukber/pindai',
            User::ROLE_MEDKOM_ITS => '/admin/konten',
            default => '/admin',
        });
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
