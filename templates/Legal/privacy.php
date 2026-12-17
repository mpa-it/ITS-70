<?php
/** @var \App\View\AppView $this */
use App\Site;

$this->assign('title', 'Kebijakan Privasi · ' . Site::NAME);
$this->assign('description', 'Kebijakan privasi situs Goes to 70th Teknik Sipil ITS sesuai UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi.');
?>
<main id="isi">
<section class="phero phero--doc">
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
  <ul class="pvsum" aria-label="Ringkasan kebijakan">
    <li><?= $this->Icon->i('check') ?><span><strong>Tanpa cookie pelacak</strong> iklan dan tanpa akun pengunjung.</span></li>
    <li><?= $this->Icon->i('check') ?><span><strong>Tidak dijual</strong> dan tidak dibagikan kepada sponsor.</span></li>
    <li><?= $this->Icon->i('check') ?><span><strong>Hak Anda</strong>: akses, perbaikan, dan penghapusan data.</span></li>
  </ul>
  <div class="doc">
  <nav class="doc__toc" aria-label="Daftar isi">
    <p>Daftar isi</p>
    <ol>
        <li><a href="#b1">Pengendali data</a></li>
        <li><a href="#b2">Data yang kami kumpulkan</a></li>
        <li><a href="#b3">Tujuan pemrosesan</a></li>
        <li><a href="#b4">Dasar pemrosesan</a></li>
        <li><a href="#b5">Akses dan keamanan</a></li>
        <li><a href="#b6">Retensi</a></li>
        <li><a href="#b7">Hak Anda</a></li>
        <li><a href="#b8">Kontak</a></li>
    </ol>
  </nav>
  <div class="prose">
    <h2 id="b1">1. Pengendali data</h2>
    <p>Pengendali data adalah Panitia 70th Teknik Sipil ITS, Departemen Teknik Sipil, Institut Teknologi Sepuluh Nopember, yang mengelola situs ini.</p>

    <h2 id="b2">2. Data yang kami kumpulkan</h2>
    <ul>
      <li><strong>Formulir sponsorship:</strong> nama, perusahaan/institusi, jabatan (bila diisi), email, nomor telepon/WhatsApp, dan pesan Anda.</li>
      <li><strong>Undangan &amp; pendaftaran Civil Bukber:</strong> nama, angkatan (bila diisi), nomor WhatsApp, email (bila diisi), dan jumlah orang dalam undangan. Pemindaian QR di pintu masuk mencatat waktu, jumlah orang yang masuk, petugas, dan nama perangkat pemindai.</li>
      <li><strong>Bukti persetujuan:</strong> versi teks persetujuan dan waktu pengiriman. Alamat IP tidak disimpan apa adanya, hanya sidik hash satu arah untuk membatasi penyalahgunaan formulir.</li>
      <li><strong>Data teknis keamanan:</strong> log akses dan log audit aktivitas pengelola situs. Pengelola yang masuk dengan akun Google: kami hanya menerima ID akun, nama, dan email dari Google.</li>
      <li>Situs ini tidak memakai akun pengunjung dan tidak memasang cookie pelacak iklan.</li>
      <li><strong>Peta lokasi (Google Maps):</strong> bagian Lokasi di beranda menampilkan peta dari Google. Saat peta dimuat, peramban Anda terhubung langsung ke Google, yang dapat menerima alamat IP dan data teknis peramban serta memasang cookie sesuai <a href="https://policies.google.com/privacy?hl=id" rel="noopener">Kebijakan Privasi Google</a>. Panitia tidak menerima data tersebut.</li>
    </ul>

    <h2 id="b3">3. Tujuan pemrosesan</h2>
    <ul>
      <li>Menanggapi minat sponsorship dan mengirimkan proposal.</li>
      <li>Mengirim undangan berkode QR dan mencatat kehadiran tamu Civil Bukber (termasuk mencegah pemakaian undangan ganda).</li>
      <li>Mengirim email tanda terima dan menindaklanjuti komunikasi dengan panitia.</li>
      <li>Menjaga keamanan situs dan mencegah spam.</li>
    </ul>

    <h2 id="b4">4. Dasar pemrosesan</h2>
    <p>Persetujuan Anda yang diberikan secara eksplisit saat mengirim formulir (Pasal 20 ayat (2) huruf a UU No. 27/2022).</p>

    <h2 id="b5">5. Akses dan keamanan</h2>
    <ul>
      <li>Data hanya dapat diakses pengelola yang berwenang sesuai perannya; setiap aksi tercatat di log audit. Petugas pemindai di pintu masuk hanya melihat nama, angkatan, dan jumlah orang, bukan nomor WhatsApp atau email.</li>
      <li>Tautan undangan bersifat pribadi; mohon tidak dibagikan. Panitia dapat mengganti kode QR bila tautan tersebar.</li>
      <li>Data tidak dijual dan tidak dibagikan kepada pihak ketiga di luar keperluan kegiatan.</li>
      <li>Koneksi terenkripsi (HTTPS) dan akses admin dilindungi autentikasi dua faktor.</li>
    </ul>

    <h2 id="b6">6. Retensi</h2>
    <p>Data disimpan selama rangkaian peringatan 70 tahun berlangsung dan paling lama 2 (dua) tahun setelah Main Event Puncak (20 November 2027), kemudian dihapus atau dianonimkan.</p>

    <h2 id="b7">7. Hak Anda</h2>
    <ul>
      <li>Mendapatkan informasi dan salinan data pribadi Anda.</li>
      <li>Memperbaiki data yang tidak akurat.</li>
      <li>Menarik persetujuan dan meminta penghapusan data.</li>
      <li>Mengajukan keberatan atas pemrosesan tertentu dan menyampaikan pengaduan.</li>
    </ul>

    <h2 id="b8">8. Kontak</h2>
    <p>Permintaan terkait data pribadi dapat disampaikan melalui <a href="mailto:<?= h(Site::EMAIL) ?>"><?= h(Site::EMAIL) ?></a> atau WhatsApp <?= h(Site::WA_NAME) ?> (<a href="https://wa.me/<?= h(Site::WA_NUMBER) ?>"><?= h(Site::WA_DISPLAY) ?></a>).</p>
  </div>
  </div>
  </div>
</section>
</main>
