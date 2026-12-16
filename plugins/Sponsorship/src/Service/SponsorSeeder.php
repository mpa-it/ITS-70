<?php
declare(strict_types=1);

namespace Sponsorship\Service;

use Cake\ORM\Locator\LocatorAwareTrait;

/**
 * Seeder idempoten (hanya menambah kode yang belum ada; tidak menimpa suntingan admin).
 * Sumber: tabel benefit situs lama (/sponsorship), disalin persis dari DOM pada 16 Desember 2026 (18 baris, 3 kelompok).
 * Satu-satunya penyesuaian: "seluruh 10 agenda" menjadi "seluruh 8 agenda" (Sayembara & Soft Launching sudah lewat).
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
        ['alumni_berkarya', 'Digital', 'Profil “Alumni Berkarya” di portal', ['✓', '✓', '–', '–', '–', '–', '–']],
        ['social_posts', 'Digital', 'Unggahan media sosial panitia', ['6×', '4×', '2×', '1×', 'Kolektif', 'Kolektif', 'Kolektif']],
        ['screen_slide', 'Digital', 'Slide di layar pengumuman & acara', ['✓', '✓', '✓', '✓', '✓', '–', '–']],
        ['logo_report', 'Digital', 'Laporan tayangan & klik logo (bulanan)', ['✓', '✓', '✓', '✓', '✓', '–', '–']],
        ['naming_rights', 'Acara & Cetak', 'Hak nama agenda (“… presented by”)', ['1 agenda', '–', '–', '–', '–', '–', '–']],
        ['city_billboard', 'Acara & Cetak', 'Baliho kota / Bundaran ITS', ['✓', '✓', '–', '–', '–', '–', '–']],
        ['venue_backdrop', 'Acara & Cetak', 'Logo di backdrop & baliho lokasi acara', ['✓', '✓', '✓', '✓', '✓', '–', '–']],
        ['shirt_idcard', 'Acara & Cetak', 'Logo di kaos & ID card panitia/peserta', ['✓', '✓', '✓', '✓', '–', '–', '–']],
        ['booth', 'Acara & Cetak', 'Booth/stand di Puncak Civil Reunion', ['6×3 m', '3×3 m', '3×3 m', 'Meja 2 m', '–', '–', '–']],
        [
            'mc_mention',
            'Acara & Cetak',
            'Penyebutan nama oleh MC',
            ['Tiap agenda', 'Tiap agenda', 'Agenda pilihan', 'Agenda pilihan', 'Kolektif', 'Kolektif', '–'],
        ],
        ['speech', 'Acara & Cetak', 'Sambutan / sesi khusus di Puncak 70th', ['Sambutan', 'Sesi 5 menit', '–', '–', '–', '–', '–']],
        ['vip_invite', 'Apresiasi', 'Undangan VIP Civil Reunion', ['10', '8', '6', '4', '2', '1', '–']],
        ['wall_name', 'Apresiasi', 'Nama di Dinding Apresiasi 70th (digital)', ['✓', '✓', '✓', '✓', '✓', '✓', '✓']],
        ['award', 'Apresiasi', 'Penghargaan', ['Plakat', 'Plakat', 'Plakat', 'Plakat', 'Plakat', 'Sertifikat', 'E-sertifikat']],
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
            $e->patch(
                [
                    'code' => $code,
                    'grp' => $grp,
                    'label' => $label,
                    'cells' => json_encode(array_combine($slugs, $cells), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    'sort' => $i + 1,
                ],
                ['guard' => false],
            );
            $br->saveOrFail($e);
            $added++;
        }

        return $added;
    }
}
