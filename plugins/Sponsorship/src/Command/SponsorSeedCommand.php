<?php
declare(strict_types=1);

namespace Sponsorship\Command;

use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Sponsorship\Service\SponsorSeeder;

/** bin/cake sponsor_seed: aman dijalankan berulang. */
class SponsorSeedCommand extends Command
{
    public static function defaultName(): string
    {
        return 'sponsor_seed';
    }

    public function execute(Arguments $args, ConsoleIo $io): int
    {
        $io->out('Baris baru ditambahkan: ' . (new SponsorSeeder())->run());

        return self::CODE_SUCCESS;
    }
}
