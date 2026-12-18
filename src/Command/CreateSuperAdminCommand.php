<?php
declare(strict_types=1);

namespace App\Command;

use App\Model\Entity\User;
use App\Model\Table\UsersTable;
use App\Service\AuditLogger;
use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;

/**
 * Membuat Super Admin pertama. Kata sandi dibaca dari prompt interaktif (tidak lewat argumen/env/riwayat shell).
 * Idempoten: jika e-mail sudah ada, tidak mengubah apa pun. 2FA diminta saat login pertama bila saklarnya menyala.
 */
class CreateSuperAdminCommand extends Command
{
    public static function defaultName(): string
    {
        return 'create_super_admin';
    }

    public function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        return $parser
            ->setDescription('Buat akun Super Admin (kata sandi diminta lewat prompt).')
            ->addArgument('email', ['help' => 'E-mail Super Admin', 'required' => true])
            ->addArgument('nama', ['help' => 'Nama lengkap (dengan gelar bila ada)', 'required' => true]);
    }

    public function execute(Arguments $args, ConsoleIo $io): int
    {
        $email = trim((string)$args->getArgument('email'));
        $name = trim((string)$args->getArgument('nama'));
        $users = $this->fetchTable('Users');
        if (!$users instanceof UsersTable) {
            $io->error('Tabel Users tidak tersedia.');

            return self::CODE_ERROR;
        }
        if ($users->find()->where(['email' => $email])->count() > 0) {
            $io->out('Akun dengan e-mail itu sudah ada; tidak ada perubahan.');

            return self::CODE_SUCCESS;
        }
        $password = $this->readSecret($io, 'Kata sandi (min. ' . UsersTable::MIN_PASSWORD . ' karakter): ');
        if (mb_strlen($password) < UsersTable::MIN_PASSWORD) {
            $io->error('Kata sandi terlalu pendek.');

            return self::CODE_ERROR;
        }
        $user = $users->newEntity(['email' => $email, 'name' => $name]);
        if ($user->hasErrors()) {
            $io->error('Data tidak valid: ' . json_encode($user->getErrors()));

            return self::CODE_ERROR;
        }
        $user->set('role', User::ROLE_SUPER_ADMIN);
        $user->set('password_hash', UsersTable::hashPassword($password));
        $user->set('is_active', true);
        $users->saveOrFail($user);
        (new AuditLogger())->log('user.created', null, 'Users', $user->get('id'), ['role' => User::ROLE_SUPER_ADMIN, 'via' => 'cli']);
        $io->success('Super Admin dibuat. Silakan masuk di /admin/masuk.');

        return self::CODE_SUCCESS;
    }

    private function readSecret(ConsoleIo $io, string $prompt): string
    {
        $io->out($prompt, 0);
        // Sembunyikan ketikan hanya bila terminal & shell_exec tersedia (sebagian hosting menonaktifkannya).
        $hide = function_exists('posix_isatty') && function_exists('shell_exec') && posix_isatty(STDIN)
            && !in_array('shell_exec', array_map('trim', explode(',', (string)ini_get('disable_functions'))), true);
        if ($hide) {
            shell_exec('stty -echo');
        } else {
            $io->out('(ketikan akan terlihat di layar; pastikan tidak ada yang melihat) ', 0);
        }
        $line = fgets(STDIN);
        if ($hide) {
            shell_exec('stty echo');
        }
        $io->out('');

        return rtrim((string)$line, "\r\n");
    }
}
