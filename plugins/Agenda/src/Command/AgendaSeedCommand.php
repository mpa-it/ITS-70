<?php
declare(strict_types=1);

namespace Agenda\Command;

use Agenda\Service\AgendaSeeder;
use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;

/** bin/cake agenda_seed: aman dijalankan berulang (hanya menambah slug yang belum ada). */
class AgendaSeedCommand extends Command
{
    public static function defaultName(): string
    {
        return 'agenda_seed';
    }

    public function execute(Arguments $args, ConsoleIo $io): int
    {
        $io->out('Agenda baru ditambahkan: ' . (new AgendaSeeder())->run());

        return self::CODE_SUCCESS;
    }
}
