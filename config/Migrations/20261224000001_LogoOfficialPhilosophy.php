<?php
declare(strict_types=1);

use Migrations\BaseMigration;

// phpcs:disable Generic.Files.LineLength -- teks resmi desainer disimpan utuh per paragraf/elemen

/**
 * Teks resmi identitas logo "The Connecting Span" dari dokumen desainer (filosofi & makna elemen).
 * Hanya mengisi pengaturan yang belum ada atau masih kosong: isian admin tidak pernah ditimpa.
 * Idempoten, aditif, tidak menghapus data.
 */
class LogoOfficialPhilosophy extends BaseMigration
{
    private const TEXTS = [
        'logo.meaning' => 'The Connecting Span merupakan visualisasi perjalanan 70 tahun Teknik Sipil ITS melalui gagasan tentang awal perjalanan, keterhubungan, dan keberlanjutan warisan antargenerasi.

Simbol utama dibangun melalui angka 7 dan 0 yang ditempatkan dalam komposisi saling beririsan (overlapping), menggambarkan kedekatan dan keterhubungan dalam satu kesatuan perjalanan. Namun, keduanya tetap mempertahankan bentuk dan makna masing-masing karena setiap identitas memiliki karakter yang tidak dapat dihilangkan.

Angka 7 merepresentasikan Teknik Sipil ITS sebagai titik awal perjalanan. Dari sinilah ilmu, karakter, persahabatan, dan cita-cita pertama kali dibentuk. Tarikan jalan yang bermula dari angka 7 menggambarkan langkah awal setiap generasi untuk membawa keilmuannya menuju berbagai bidang pengabdian.

Angka 0 melambangkan lingkaran keberlanjutan, tempat warisan keilmuan, ikatan kekeluargaan, dan kontribusi terus diteruskan dari satu generasi ke generasi berikutnya. Lingkaran ini merepresentasikan perjalanan yang terus hidup melampaui pergantian waktu.

Untuk menghubungkan kedua angka tanpa menghilangkan identitas masing-masing, dihadirkan dua lengkungan yang membentuk sebuah jembatan. Lengkungan yang berasal dari angka 7 melambangkan awal perjalanan, sedangkan lengkungan dari angka 0 merepresentasikan perjalanan yang memasuki lingkaran keberlanjutan. Keduanya menjadi penghubung antara awal dan masa depan, kampus dan alumni, serta generasi yang telah membangun dengan generasi yang akan meneruskan.

Warna Biru ITS (#013880) digunakan sebagai identitas utama yang merepresentasikan kebanggaan terhadap almamater, keteguhan, dan karakter profesional Teknik Sipil.

Melalui tema "Sambung Rasa Sambang Kampus", The Connecting Span menyampaikan bahwa setiap generasi memiliki perjalanan dan identitasnya masing-masing, tetapi semuanya terhubung dalam satu warisan yang sama. Jembatan menjadi simbol ikatan yang menyatukan, sementara perjalanan yang terus berlanjut merepresentasikan kontribusi Teknik Sipil ITS bagi pembangunan negeri.

Satu kampus melahirkan ribuan perjalanan. Satu almamater menghubungkan begitu banyak generasi.',
        'logo.el_seven' => 'Melambangkan kampus sebagai awal perjalanan menjadi bekal bagi setiap generasi untuk melangkah.',
        'logo.el_zero' => 'Merepresentasikan keberlanjutan, ilmu, ikatan kekeluargaan dan diteruskan dari generasi ke generasi selanjutnya.',
        'logo.el_overlap' => 'Irisan angka 7 dan 0 melambangkan dua identitas yang tetap utuh, memiliki bentuk dan makna masing-masing tetapi saling terhubung oleh almamater yang sama.',
        'logo.el_span' => 'Dua lengkungan membentuk jembatan yang menghubungkan angka 7 dan 0 tanpa menghilangkan identitas masing-masing. Lengkungan dari 7 melambangkan awal perjalanan, sedangkan lengkungan dari 0 menggambarkan keberlanjutan.',
    ];

    public function up(): void
    {
        $now = gmdate('Y-m-d H:i:s');
        foreach (self::TEXTS as $name => $value) {
            $row = $this->getQueryBuilder('select')->select(['id', 'value'])->from('settings')
                ->where(['name' => $name])->execute()->fetch('assoc');
            if ($row === false) {
                $this->getQueryBuilder('insert')->insert(['name', 'value', 'modified'])->into('settings')
                    ->values(['name' => $name, 'value' => $value, 'modified' => $now])->execute();
            } elseif (trim((string)$row['value']) === '') {
                $this->getQueryBuilder('update')->update('settings')->set(['value' => $value, 'modified' => $now])
                    ->where(['id' => $row['id']])->execute();
            }
        }
    }

    public function down(): void
    {
        // Sengaja kosong: migrasi tidak pernah menghapus data.
    }
}
