<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Middleware\TwoFactorMiddleware;
use App\Service\AuditLogger;
use App\Service\BackupCodes;
use App\Service\Clock;
use App\Service\LoginThrottle;
use App\Service\SecretBox;
use App\Service\Settings;
use App\Service\Totp;
use Cake\Http\Response;

/** Pendaftaran (pertama kali) dan verifikasi TOTP. Secret dienkripsi di DB; kode tidak bisa dipakai ulang. */
class TwoFactorController extends AppController
{
    public function index(): ?Response
    {
        $this->viewBuilder()->setLayout('admin_bare');
        $session = $this->request->getSession();
        $users = $this->users();
        $user = $users->getLive($this->currentUser()->id);
        $totp = new Totp();
        $box = new SecretBox();
        $ip = $this->request->clientIp();
        $throttle = new LoginThrottle(5, 20, 900);
        $key = '2fa:' . $user->id;

        if (!Settings::twoFactorOn() || !$user->requiresTwoFactor() || $session->read(TwoFactorMiddleware::SESSION_KEY) === $user->id) {
            return $this->redirect('/admin');
        }
        $enroll = !$user->hasTwoFactor();
        if ($enroll) {
            $pending = $session->read('Auth2fa.pending');
            if (!is_string($pending)) {
                $pending = $totp->newSecret();
                $session->write('Auth2fa.pending', $pending);
            }
            $this->set('uri', $totp->uri($pending, $user->email));
            $this->set('secret', $pending);
        }
        $this->set('enroll', $enroll);

        if ($this->request->is('post')) {
            if ($throttle->isBlocked($key, $ip)) {
                $this->Flash->error('Terlalu banyak percobaan. Coba lagi nanti.');

                return null;
            }
            $input = (string)$this->request->getData('code');
            // Kode cadangan (hanya untuk akun yang sudah aktif 2FA): satu kali pakai
            if (!$enroll && BackupCodes::looksLike($input)) {
                $ok = (new BackupCodes())->consume($user->id, $input);
                $throttle->record($key, $ip, $ok);
                if (!$ok) {
                    (new AuditLogger())->log('2fa.failed', $user->id, 'Users', $user->id, ['via' => 'kode_cadangan'], $ip);
                    $this->Flash->error('Kode cadangan tidak valid atau sudah dipakai.');

                    return null;
                }
                $session->renew();
                $session->write(TwoFactorMiddleware::SESSION_KEY, $user->id);
                $left = (new BackupCodes())->remaining($user->id);
                (new AuditLogger())->log('2fa.backup_used', $user->id, 'Users', $user->id, ['sisa' => $left], $ip);
                $this->Flash->warning('Masuk dengan kode cadangan. Sisa ' . $left . ' kode. Buat ulang kode di menu Akun saya bila hampir habis.');

                return $this->redirect('/admin/akun');
            }
            $secret = $enroll ? (string)$session->read('Auth2fa.pending') : (string)$box->open((string)$user->totp_secret_enc);
            $step = $secret === '' ? null : $totp->verify($secret, $input, $user->totp_last_step);
            $throttle->record($key, $ip, $step !== null);
            if ($step === null) {
                (new AuditLogger())->log('2fa.failed', $user->id, 'Users', $user->id, [], $ip);
                $this->Flash->error('Kode tidak valid.');

                return null;
            }
            if ($enroll) {
                $user->set('totp_secret_enc', $box->seal($secret));
                $user->set('totp_confirmed_at', Clock::now());
                $session->delete('Auth2fa.pending');
            }
            $user->set('totp_last_step', $step);
            $users->saveOrFail($user);
            $session->renew();
            $session->write(TwoFactorMiddleware::SESSION_KEY, $user->id);
            (new AuditLogger())->log($enroll ? '2fa.enrolled' : '2fa.verified', $user->id, 'Users', $user->id, [], $ip);
            if ($enroll) {
                // Kode cadangan ditampilkan sekali, segera setelah 2FA aktif
                $session->write('Auth2fa.showCodes', (new BackupCodes())->regenerate($user->id));

                return $this->redirect('/admin/akun/kode-cadangan');
            }

            return $this->redirect('/admin');
        }

        return null;
    }
}
