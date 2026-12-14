<?php
declare(strict_types=1);

namespace App\Command;

use App\Service\OutboxSender;
use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;

/** bin/cake outbox_send - dijalankan cron Hostinger tiap beberapa menit. Aman dijalankan ganda (kunci pekerjaan). */
class OutboxSendCommand extends Command
{
    public static function defaultName(): string
    {
        return 'outbox_send';
    }

    public function execute(Arguments $args, ConsoleIo $io): int
    {
        $r = (new OutboxSender())->run();
        $io->out(sprintf('terkirim=%d gagal=%d dicatat-saja=%d', $r['sent'], $r['failed'], $r['logged']));

        return self::CODE_SUCCESS;
    }
}
