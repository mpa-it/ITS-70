<?php
declare(strict_types=1);

namespace Panitia\Command;

use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Panitia\Service\PanitiaSeeder;

/** bin/cake panitia_seed: aman dijalankan berulang. */
class PanitiaSeedCommand extends Command
{
    public static function defaultName(): string
    {
        return 'panitia_seed';
    }

    public function execute(Arguments $args, ConsoleIo $io): int
    {
        $io->out('Baris baru ditambahkan: ' . (new PanitiaSeeder())->run());

        return self::CODE_SUCCESS;
    }
}
