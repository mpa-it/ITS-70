<?php
declare(strict_types=1);

namespace Konten\Command;

use App\Service\AuditLogger;
use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;
use Konten\Service\ContentImporter;
use RuntimeException;

/**
 * bin/cake konten_import <berkas.xlsx|csv> [--simpan]
 * Tanpa --simpan hanya pratinjau. Aman diulang: konten yang sudah ada (tanggal + judul sama) dilewati.
 */
class KontenImportCommand extends Command
{
    public static function defaultName(): string
    {
        return 'konten_import';
    }

    protected function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        return $parser->setDescription('Impor Kalender Konten dari XLSX ekspor kalender lama atau CSV ekspor panel.')
            ->addArgument('berkas', ['required' => true, 'help' => 'Jalur berkas .xlsx atau .csv'])
            ->addOption('simpan', ['boolean' => true, 'help' => 'Simpan ke basis data (tanpa ini hanya pratinjau).']);
    }

    public function execute(Arguments $args, ConsoleIo $io): int
    {
        $path = (string)$args->getArgument('berkas');
        if (!is_file($path)) {
            $io->err('Berkas tidak ditemukan: ' . $path);

            return self::CODE_ERROR;
        }
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $imp = new ContentImporter();
        try {
            $p = $imp->parse($path, $ext);
        } catch (RuntimeException $e) {
            $io->err($e->getMessage());

            return self::CODE_ERROR;
        }
        $io->out(sprintf(
            'Baru: %d · sudah ada (dilewati): %d · tidak valid: %d · peringatan: %d · baris judul bulan: %d',
            count($p['records']),
            $p['existing'],
            count($p['invalid']),
            count($p['warnings']),
            $p['skippedHeaders'],
        ));
        $io->out('Pilar baru: ' . ($p['pillarsNew'] === [] ? '-' : implode(', ', $p['pillarsNew'])));
        $io->out('PIC baru: ' . ($p['picsNew'] === [] ? '-' : implode(', ', $p['picsNew'])));
        foreach ($p['invalid'] as [$line, $why]) {
            $io->out("  baris {$line}: {$why}");
        }
        foreach ($p['warnings'] as [$line, $why]) {
            $io->out("  (peringatan) baris {$line}: {$why}");
        }
        if (!$args->getOption('simpan')) {
            $io->out('Pratinjau saja. Jalankan ulang dengan --simpan untuk menyimpan.');

            return self::CODE_SUCCESS;
        }
        $r = $imp->apply($p['records']);
        (new AuditLogger())->log('konten.imported', null, 'ContentItems', null, $r + ['via' => 'cli'], null);
        $io->out(sprintf('Tersimpan: %d konten · dilewati: %d · pilar baru: %d · PIC baru: %d', $r['created'], $r['skipped'], $r['pillars'], $r['pics']));

        return self::CODE_SUCCESS;
    }
}
