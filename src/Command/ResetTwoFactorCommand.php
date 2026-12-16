<?php
declare(strict_types=1);

namespace App\Command;

use App\Model\Entity\User;
use App\Service\AuditLogger;
use App\Service\BackupCodes;
use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;

/**
 * bin/cake reset_2fa <email>: pemulihan resmi bila autentikator hilang dan kode cadangan habis.
 * Menghapus secret TOTP & membatalkan kode cadangan; pengguna mendaftar ulang saat masuk. Tercatat di audit log.
 */
class ResetTwoFactorCommand extends Command
{
    public static function defaultName(): string
    {
        return 'reset_2fa';
    }

    protected function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        return $parser->setDescription('Reset verifikasi dua langkah satu akun staf.')
            ->addArgument('email', ['required' => true, 'help' => 'Email login akun'])
            ->addOption('ya', ['boolean' => true, 'help' => 'Lewati konfirmasi interaktif']);
    }

    public function execute(Arguments $args, ConsoleIo $io): int
    {
        $email = mb_strtolower(trim((string)$args->getArgument('email')));
        $t = $this->fetchTable('Users');
        $user = $t->find()->where(['email' => $email, 'deleted IS' => null])->first();
        if (!$user instanceof User) {
            $io->err('Akun aktif dengan email itu tidak ditemukan.');

            return self::CODE_ERROR;
        }
        if (!$args->getOption('ya') && $io->askChoice('Reset 2FA untuk ' . $user->email . '?', ['y', 'n'], 'n') !== 'y') {
            $io->out('Dibatalkan.');

            return self::CODE_SUCCESS;
        }
        $user->patch(['totp_secret_enc' => null, 'totp_confirmed_at' => null, 'totp_last_step' => null], ['guard' => false]);
        $t->saveOrFail($user);
        (new BackupCodes())->revokeAll($user->id);
        (new AuditLogger())->log('user.2fa_reset', null, 'Users', $user->id, ['via' => 'cli'], null);
        $io->out('2FA direset. Pengguna akan diminta mendaftarkan autentikator saat masuk berikutnya.');

        return self::CODE_SUCCESS;
    }
}
