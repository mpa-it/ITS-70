<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Service\AuditLogger;
use App\Service\BackupCodes;
use App\Service\SecretBox;
use App\Service\Settings;
use App\Service\Totp;
use Cake\Http\Response;

/** Akun saya: ringkasan akun, status 2FA, dan kode cadangan (ditampilkan sekali saat dibuat). */
class AccountController extends AppController
{
    public function index(): void
    {
        $user = $this->users()->getLive($this->currentUser()->id);
        $this->set([
            'user' => $user, 'remaining' => (new BackupCodes())->remaining($user->id),
            'twoFactorOn' => Settings::twoFactorOn(),
        ]);
    }

    /** Tampilkan kode yang baru dibuat (sekali; dihapus dari sesi setelah dibaca). */
    public function codes(): ?Response
    {
        $session = $this->request->getSession();
        $codes = $session->consume('Auth2fa.showCodes');
        if (!is_array($codes) || $codes === []) {
            $this->Flash->info('Kode cadangan hanya ditampilkan sekali. Buat set baru bila perlu.');

            return $this->redirect('/admin/akun');
        }
        $this->set('codes', array_values(array_map('strval', $codes)));
        $this->set('email', $this->currentUser()->email);

        return null;
    }

    /** Buat set kode baru; wajib kode autentikator saat ini (mencegah penyalahgunaan sesi yang tertinggal). */
    public function regenerate(): ?Response
    {
        $this->request->allowMethod(['post']);
        $users = $this->users();
        $user = $users->getLive($this->currentUser()->id);
        if (!$user->hasTwoFactor()) {
            $this->Flash->error('Aktifkan verifikasi dua langkah terlebih dahulu.');

            return $this->redirect('/admin/akun');
        }
        $secret = (string)(new SecretBox())->open((string)$user->totp_secret_enc);
        $step = $secret === '' ? null : (new Totp())->verify($secret, (string)$this->request->getData('code'), $user->totp_last_step);
        if ($step === null) {
            $this->Flash->error('Kode autentikator tidak valid.');

            return $this->redirect('/admin/akun');
        }
        $user->set('totp_last_step', $step);
        $users->saveOrFail($user);
        $this->request->getSession()->write('Auth2fa.showCodes', (new BackupCodes())->regenerate($user->id));
        (new AuditLogger())->log('2fa.codes_regenerated', $user->id, 'Users', $user->id, [], $this->request->clientIp());

        return $this->redirect('/admin/akun/kode-cadangan');
    }

    /** Lepas tautan akun Google (masuk dengan email & kata sandi tetap berfungsi). */
    public function unlinkGoogle(): ?Response
    {
        $this->request->allowMethod(['post']);
        $users = $this->users();
        $user = $users->getLive($this->currentUser()->id);
        $user->set('google_sub', null);
        $users->saveOrFail($user);
        (new AuditLogger())->log('login.google_unlinked', $user->id, 'Users', $user->id, [], $this->request->clientIp());
        $this->Flash->success('Akun Google diputus dari akun ini.');

        return $this->redirect('/admin/akun');
    }
}
