<?php
declare(strict_types=1);

namespace Sponsorship\Service;

use Cake\ORM\Locator\LocatorAwareTrait;

/**
 * Seeder idempoten (hanya menambah kode yang belum ada; tidak menimpa suntingan admin).
 * Sumber: situs lama (halaman /sponsorship). Baris benefit lain di situs lama (mis. "Profil Alumni Berkarya"
 * dan baris offline) TIDAK ikut terbawa karena salinan yang tersedia terpotong - TODO: lengkapi dari proposal/handoff
 * (jangan menebak). Teks "10 agenda" disesuaikan menjadi "8 agenda" (tanpa Sayembara dan tanpa Soft Launching yang sudah lewat).
 */
final class SponsorSeeder
{
    use LocatorAwareTrait;

    /** @var list<array{string,string,int}> slug, nama, harga (Rp) */
    public const PACKAGES = [
        ['diamond', 'Diamond', 300000000], ['platinum', 'Platinum', 150000000], ['gold', 'Gold', 75000000],
        ['silver', 'Silver', 50000000], ['bronze', 'Bronze', 25000000], ['sahabat', 'Sahabat 70th', 10000000],
        ['kawan', 'Kawan 70th', 5000000],
    ];

    /** @var list<array{string,string,string,list<string>}> code, grup, label, sel per paket (urut PACKAGES) */
    public const BENEFITS = [
        ['logo_home', 'Digital', 'Logo di beranda portal Teknik Sipil ITS 70th', ['XL', 'L', 'M', 'M', 'S', 'S', 'Nama']],
        ['logo_all_agenda', 'Digital', 'Logo di halaman seluruh 8 agenda', ['✓', '✓', '–', '–', '–', '–', '–']],
        ['logo_pick_agenda', 'Digital', 'Logo di halaman agenda pilihan', ['✓', '✓', '3 agenda', '2 agenda', '1 agenda', '–', '–']],
        ['logo_email_footer', 'Digital', 'Logo di footer email resmi panitia', ['✓', '✓', '✓', '–', '–', '–', '–']],
    ];

    /** @return int jumlah baris baru */
    public function run(): int
    {
        $added = 0;
        $pk = $this->fetchTable('Sponsorship.SponsorPackages');
        foreach (self::PACKAGES as $i => [$slug, $name, $price]) {
            if ($pk->find()->where(['slug' => $slug])->count() > 0) {
                continue;
            }
            $e = $pk->newEmptyEntity();
            $e->patch(['slug' => $slug, 'name' => $name, 'price_idr' => $price, 'sort' => $i + 1, 'published' => true], ['guard' => false]);
            $pk->saveOrFail($e);
            $added++;
        }
        $br = $this->fetchTable('Sponsorship.SponsorBenefitRows');
        $slugs = array_column(self::PACKAGES, 0);
        foreach (self::BENEFITS as $i => [$code, $grp, $label, $cells]) {
            if ($br->find()->where(['code' => $code])->count() > 0) {
                continue;
            }
            $e = $br->newEmptyEntity();
            $e->patch(['code' => $code, 'grp' => $grp, 'label' => $label, 'cells' => json_encode(array_combine($slugs, $cells), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 'sort' => $i + 1], ['guard' => false]);
            $br->saveOrFail($e);
            $added++;
        }

        return $added;
    }
}
