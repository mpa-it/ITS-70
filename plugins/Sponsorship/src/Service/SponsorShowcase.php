<?php
declare(strict_types=1);

namespace Sponsorship\Service;

use App\Service\Clock;
use Cake\Database\Expression\QueryExpression;
use Cake\I18n\Date;
use Cake\ORM\Locator\LocatorAwareTrait;
use Sponsorship\Model\Entity\Sponsor;
use Throwable;

/**
 * Sponsor yang tampil di situs publik, sesuai hak paket, plus statistik agregat (tanpa data pengunjung).
 */
final class SponsorShowcase
{
    use LocatorAwareTrait;

    /** Urutan paket dari tertinggi. */
    public const ORDER = ['diamond', 'platinum', 'gold', 'silver', 'bronze', 'sahabat', 'kawan'];

    /** @return list<\Sponsorship\Model\Entity\Sponsor> */
    public function published(): array
    {
        $out = [];
        foreach (
            $this->fetchTable('Sponsorship.Sponsors')->find()->where([
            'published' => true,
            'deleted IS' => null,
            ])->orderBy(['sort' => 'ASC', 'name' => 'ASC'])->all() as $s
        ) {
            if ($s instanceof Sponsor) {
                $out[] = $s;
            }
        }
        usort(
            $out,
            static fn(Sponsor $a, Sponsor $b): int => array_search($a->package_slug, self::ORDER, true) <=> array_search(
                $b->package_slug,
                self::ORDER,
                true,
            ) ?: $a->sort <=> $b->sort,
        );

        return $out;
    }

    /**
     * Beranda: semua sponsor terbit, dikelompokkan per ukuran logo.
     *
     * @return array<string, list<\Sponsorship\Model\Entity\Sponsor>> ukuran => daftar
     */
    public function forHome(): array
    {
        $g = [];
        foreach ($this->published() as $s) {
            $g[$s->size()][] = $s;
        }

        return $g;
    }

    /** @return list<\Sponsorship\Model\Entity\Sponsor> sponsor pada halaman agenda tertentu */
    public function forAgenda(string $slug): array
    {
        return array_values(array_filter($this->published(), static fn(Sponsor $s): bool => $s->onAllAgendas() || in_array($slug, $s->agendaList(), true)));
    }

    /**
     * Catat tayangan (agregat per hari). Bot/perayap diabaikan. Kegagalan tidak boleh mengganggu halaman.
     *
     * @param list<\Sponsorship\Model\Entity\Sponsor> $sponsors
     */
    public function recordImpressions(array $sponsors, string $userAgent): void
    {
        if ($sponsors === [] || self::isBot($userAgent)) {
            return;
        }
        foreach ($sponsors as $s) {
            $this->bump($s->id, 'impressions');
        }
    }

    public function recordClick(int $sponsorId, string $userAgent): void
    {
        if (!self::isBot($userAgent)) {
            $this->bump($sponsorId, 'clicks');
        }
    }

    /**
     * Total tayangan & klik N hari terakhir per sponsor.
     *
     * @return array<int, array{impressions:int, clicks:int}>
     */
    public function stats(int $days = 30): array
    {
        $since = $this->today()->subDays($days - 1);
        $t = $this->fetchTable('Sponsorship.SponsorStats');
        $q = $t->find()->select(['sponsor_id', 'imp' => $t->find()->func()->sum('impressions'), 'clk' => $t->find()->func()->sum('clicks')])
            ->where(['day >=' => $since])->groupBy(['sponsor_id'])->disableHydration();
        $out = [];
        foreach ($q->all() as $r) {
            $out[(int)$r['sponsor_id']] = ['impressions' => (int)$r['imp'], 'clicks' => (int)$r['clk']];
        }

        return $out;
    }

    public static function isBot(string $ua): bool
    {
        return $ua === '' || (bool)preg_match('/bot|crawl|spider|slurp|preview|facebookexternalhit|curl|wget|python|headless|lighthouse/i', $ua);
    }

    private function bump(int $sponsorId, string $col): void
    {
        $t = $this->fetchTable('Sponsorship.SponsorStats');
        $day = $this->today();
        try {
            $n = $t->updateAll([new QueryExpression($col . ' = ' . $col . ' + 1')], ['sponsor_id' => $sponsorId, 'day' => $day]);
            if ($n === 0) {
                $e = $t->newEmptyEntity();
                $e->patch(
                    [
                        'sponsor_id' => $sponsorId,
                        'day' => $day,
                        'impressions' => $col === 'impressions' ? 1 : 0,
                        'clicks' => $col === 'clicks' ? 1 : 0,
                    ],
                    ['guard' => false],
                );
                $t->save($e);
            }
        } catch (Throwable) {
            // Statistik bersifat pelengkap: kegagalan (mis. balapan insert) diabaikan agar halaman tetap tampil.
        }
    }

    private function today(): Date
    {
        return new Date(Clock::now()->setTimezone('Asia/Jakarta')->format('Y-m-d'));
    }
}
