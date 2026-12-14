<?php
/** @var \Cake\View\View $this */
use App\Site;

$this->assign('title', 'Kebijakan Privasi · ' . Site::NAME);
$this->assign('description', 'Kebijakan privasi situs Goes to 70th Teknik Sipil ITS sesuai UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi.');
?>
<main id="isi">
<section class="phero">
  <div class="phero__aurora" aria-hidden="true"></div>
  <div class="wrap phero__grid phero__grid--solo">
    <div>
      <nav class="crumbs" aria-label="Jejak halaman"><a href="/">Beranda</a> / Privasi</nav>
      <h1 class="display" data-split>Kebijakan Privasi</h1>
      <p class="lead" data-reveal>Sesuai Undang-Undang No. 27 Tahun 2022 tentang Pelindungan Data Pribadi.</p>
    </div>
  </div>
</section>
<section class="section section--tight">
  <div class="wrap">
  <div class="prose">
    <h2>1. Pengendali data</h2>
    <p>Pengendali data adalah Panitia 70th Teknik Sipil ITS, Departemen Teknik Sipil, Institut Teknologi Sepuluh Nopember, yang mengelola situs ini.</p>

    <h2>2. Data yang kami kumpulkan</h2>
    <ul>
      <li><strong>Formulir sponsorship:</strong> nama, perusahaan/institusi, jabatan (bila diisi), email, nomor telepon/WhatsApp, dan pesan Anda.</li>
      <li><strong>Bukti persetujuan:</strong> versi teks persetujuan dan waktu pengiriman. Alamat IP tidak disimpan apa adanya, hanya sidik hash satu arah untuk membatasi penyalahgunaan formulir.</li>
      <li><strong>Data teknis keamanan:</strong> log akses dan log audit aktivitas pengelola situs.</li>
      <li>Situs ini tidak memakai akun pengunjung dan tidak memasang cookie pelacak iklan.</li>
    </ul>

    <h2>3. Tujuan pemrosesan</h2>
    <ul>
      <li>Menanggapi minat sponsorship dan mengirimkan proposal.</li>
      <li>Mengirim email tanda terima dan menindaklanjuti komunikasi dengan panitia.</li>
      <li>Menjaga keamanan situs dan mencegah spam.</li>
    </ul>

    <h2>4. Dasar pemrosesan</h2>
    <p>Persetujuan Anda yang diberikan secara eksplisit saat mengirim formulir (Pasal 20 ayat (2) huruf a UU No. 27/2022).</p>

    <h2>5. Akses dan keamanan</h2>
    <ul>
      <li>Data hanya dapat diakses pengelola yang berwenang sesuai perannya; setiap aksi tercatat di log audit.</li>
      <li>Data tidak dijual dan tidak dibagikan kepada pihak ketiga di luar keperluan kegiatan.</li>
      <li>Koneksi terenkripsi (HTTPS) dan akses admin dilindungi autentikasi dua faktor.</li>
    </ul>

    <h2>6. Retensi</h2>
    <p>Data disimpan selama rangkaian peringatan 70 tahun berlangsung dan paling lama 2 (dua) tahun setelah Main Event Puncak (20 November 2027), kemudian dihapus atau dianonimkan.</p>

    <h2>7. Hak Anda</h2>
    <ul>
      <li>Mendapatkan informasi dan salinan data pribadi Anda.</li>
      <li>Memperbaiki data yang tidak akurat.</li>
      <li>Menarik persetujuan dan meminta penghapusan data.</li>
      <li>Mengajukan keberatan atas pemrosesan tertentu dan menyampaikan pengaduan.</li>
    </ul>

    <h2>8. Kontak</h2>
    <p>Permintaan terkait data pribadi dapat disampaikan melalui <a href="mailto:<?= h(Site::EMAIL) ?>"><?= h(Site::EMAIL) ?></a> atau WhatsApp <?= h(Site::WA_NAME) ?> (<a href="https://wa.me/<?= h(Site::WA_NUMBER) ?>"><?= h(Site::WA_DISPLAY) ?></a>).</p>
  </div>
  </div>
</section>
</main>
