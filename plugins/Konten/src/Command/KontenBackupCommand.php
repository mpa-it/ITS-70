<?php
declare(strict_types=1);

namespace Konten\Command;

use App\Service\AuditLogger;
use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;
use Konten\Service\ContentBackup;

/** bin/cake konten_backup [kalender|arsip|semua]: backup terjadwal (cron). Hanya menyalin data, aman diulang. */
class KontenBackupCommand extends Command
{
    public static function defaultName(): string
    {
        return 'konten_backup';
    }

    protected function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        return $parser->setDescription('Backup Kalender Konten ke storage/backups/konten.')
            ->addArgument('jenis', ['help' => 'kalender, arsip, atau semua (default)', 'default' => 'semua']);
    }

    public function execute(Arguments $args, ConsoleIo $io): int
    {
        $jenis = (string)$args->getArgument('jenis');
        $kinds = $jenis === 'semua' ? array_keys(ContentBackup::KINDS) : [$jenis];
        foreach ($kinds as $k) {
            if (!isset(ContentBackup::KINDS[$k])) {
                $io->err('Jenis tidak dikenal: ' . $k);

                return self::CODE_ERROR;
            }
        }
        $svc = new ContentBackup();
        foreach ($kinds as $k) {
            $r = $svc->create($k);
            (new AuditLogger())->log('konten.backup_created', null, 'ContentItems', null, ['jenis' => $k, 'jumlah' => $r['count'], 'via' => 'cli']);
            $io->out($r['name'] . ' (' . $r['count'] . ' konten)');
        }

        return self::CODE_SUCCESS;
    }
}
