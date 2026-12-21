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
 * Pemulihan akun staf dari daftar CSV (kolom: email,nama,peran,aktif) yang disimpan DI LUAR repositori.
 * Idempoten: e-mail yang sudah ada dilewati. Default hanya simulasi; tambahkan --terapkan untuk menyimpan.
 * Kata sandi diisi acak (tidak dapat ditebak); staf masuk lewat Google atau meminta reset. Tidak mengirim e-mail apa pun.
 */
class ImportStaffCommand extends Command
{
    public static function defaultName(): string
    {
        return 'import_staff';
    }

    public function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        return $parser
            ->setDescription('Pulihkan akun staf dari berkas CSV (simulasi kecuali --terapkan).')
            ->addArgument('berkas', ['help' => 'Jalur berkas CSV (email,nama,peran,aktif) di luar repositori', 'required' => true])
            ->addOption('terapkan', ['help' => 'Simpan ke basis data (tanpa opsi ini hanya simulasi)', 'boolean' => true]);
    }

    public function execute(Arguments $args, ConsoleIo $io): int
    {
        $path = (string)$args->getArgument('berkas');
        $handle = is_file($path) ? fopen($path, 'rb') : false;
        if ($handle === false) {
            $io->error('Berkas tidak ditemukan.');

            return self::CODE_ERROR;
        }
        $rows = [];
        $errors = [];
        $line = 0;
        while (($cols = fgetcsv($handle, 0, ',', '"', '')) !== false) {
            $line++;
            if ($cols === [null] || ($line === 1 && strtolower(trim((string)$cols[0])) === 'email')) {
                continue;
            }
            [$email, $name, $role, $active] = array_pad(array_map('trim', array_map('strval', $cols)), 4, '');
            $email = mb_strtolower($email);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $name === '' || !in_array($role, User::ROLES, true)) {
                $errors[] = "Baris $line tidak valid.";
                continue;
            }
            $rows[$email] = ['email' => $email, 'name' => $name, 'role' => $role, 'active' => !in_array(strtolower($active), ['0', 'tidak', 'false'], true)];
        }
        fclose($handle);
        if ($errors !== []) {
            foreach ($errors as $e) {
                $io->error($e);
            }

            return self::CODE_ERROR;
        }

        $apply = (bool)$args->getOption('terapkan');
        $users = $this->fetchTable('Users');
        if (!$users instanceof UsersTable) {
            $io->error('Tabel Users tidak tersedia.');

            return self::CODE_ERROR;
        }
        $created = 0;
        $skipped = 0;
        foreach ($rows as $r) {
            if ($users->find()->where(['email' => $r['email']])->count() > 0) {
                $io->out("Lewati (sudah ada): {$r['email']}");
                $skipped++;
                continue;
            }
            $io->out(($apply ? 'Buat' : 'Akan dibuat') . ": {$r['name']} <{$r['email']}> peran {$r['role']}" . ($r['active'] ? '' : ' (nonaktif)'));
            if ($apply) {
                $user = $users->newEntity(['email' => $r['email'], 'name' => $r['name']]);
                if ($user->hasErrors()) {
                    $io->error("Data tidak valid untuk {$r['email']}.");

                    return self::CODE_ERROR;
                }
                $user->set('role', $r['role']);
                $user->set('password_hash', UsersTable::hashPassword(bin2hex(random_bytes(24))));
                $user->set('is_active', $r['active']);
                $users->saveOrFail($user);
                (new AuditLogger())->log('user.created', null, 'Users', $user->get('id'), ['role' => $r['role'], 'via' => 'import_staff']);
            }
            $created++;
        }
        $head = $apply ? 'Dibuat' : 'Simulasi, tidak ada yang disimpan';
        $io->success("$head: $created akun; dilewati: $skipped." . ($apply ? '' : ' Jalankan lagi dengan --terapkan.'));

        return self::CODE_SUCCESS;
    }
}
