<?php
/** @var \Cake\View\View $this */
use App\Site;

$this->assign('bodyClass', 'home');
$this->assign('head', '<link rel="preload" as="image" href="/media/hero-home-poster.jpg" fetchpriority="high">');
?>
<main id="isi">
<section class="hero">
  <div class="hero__sky">
    <div class="container hero__grid">
      <div class="hero__inner">
        <p class="tag">Goes to 70th · Teknik Sipil ITS</p>
        <h1 class="display" id="judul-hero"><span>Sambung Rasa</span><span><em>Sambang Kampus</em></span></h1>
        <p class="dim" aria-label="1957 sampai 2027, tujuh puluh tahun"><b>1957</b><i>70 TAHUN</i><b>2027</b></p>
        <p class="hero__lead">Rangkaian <strong>Goes to 70th Teknik Sipil ITS</strong> menuju Puncak 70 Th Civil Reunion, <strong>20 November 2027</strong> di Graha ITS, Surabaya.</p>
        <div class="btn-row hero__cta"><a class="btn btn--light" href="#agenda">Lihat Agenda 70th</a><a class="btn btn--ghost" href="/identitas-logo">Identitas Logo</a></div>
      </div>
      <p class="hero__logo"><img src="/logo/logo-color.svg" alt="Logo 70 Tahun Teknik Sipil ITS, 1957 - 2027, Sambung Rasa Sambang Kampus" width="360" height="339"></p>
    </div>
  </div>
  <div class="hero__deck">
    <video class="hero__video" data-hero data-src-webm="/media/hero-home.webm" data-src-mp4="/media/hero-home.mp4"
           poster="/media/hero-home-poster.jpg" muted autoplay loop playsinline preload="metadata" aria-hidden="true" tabindex="-1"></video>
    <div class="hero__ruler" aria-hidden="true"></div>
    <div class="container hero__deck-in">
      <p class="hero__when">Puncak 70th · Civil Reunion<strong>20 November 2027 · Graha ITS</strong></p>
      <div class="countdown" data-countdown="2027-11-20T00:00:00+07:00" role="timer" aria-label="Hitung mundur menuju Civil Reunion">
        <p class="countdown__label">Menuju Puncak 70th · Civil Reunion</p>
        <div class="countdown__item"><span class="countdown__num" data-d>340</span><span class="countdown__unit">Hari</span></div>
        <div class="countdown__item"><span class="countdown__num" data-h>00</span><span class="countdown__unit">Jam</span></div>
        <div class="countdown__item"><span class="countdown__num" data-m>00</span><span class="countdown__unit">Menit</span></div>
        <div class="countdown__item"><span class="countdown__num" data-s>00</span><span class="countdown__unit">Detik</span></div>
      </div>
    </div>
  </div>
</section>

<section class="section" id="agenda" aria-labelledby="judul-agenda">
  <div class="container">
    <div class="s-head"><p class="tag s-head__no">01 — Agenda</p>
      <div><h2 class="display" id="judul-agenda">Sembilan agenda,<br>satu lengkung bersama</h2>
      <p>Desember 2026 sampai November 2027. Setiap agenda adalah satu titik tumpu pada jembatan menuju Puncak Civil Reunion.</p></div></div>
    <?= $this->cell('Agenda.Timeline') ?>
  </div>
</section>

<section class="section tema" aria-labelledby="judul-tema">
  <div class="container">
    <div class="s-head"><p class="tag tag--light s-head__no">02 — Tema</p>
      <div><h2 class="display" id="judul-tema">Sambung Rasa <em>Sambang Kampus</em></h2>
      <p>Visualisasi 70 tahun keeratan alumni Teknik Sipil ITS dalam membangun individu, institusi, dan bangsa.</p></div></div>
    <div class="pillars">
      <svg class="pillars__span" viewBox="0 0 200 64" aria-hidden="true" focusable="false"><path d="M0 64 Q100 -40 200 64"/><circle cx="100" cy="14" r="6"/></svg>
      <article class="pillar pillar--a"><p class="tag tag--light">Sambung · Rasa</p><h3 class="display">Sambung Rasa</h3><p>Sambung rasa - menyambung kembali ikatan dan rasa kekeluargaan antar alumni lintas angkatan, yang selama 70 tahun tumbuh dari ruang kuliah, laboratorium, hingga proyek-proyek pembangunan di seluruh negeri.</p></article>
      <article class="pillar pillar--b"><p class="tag tag--light">Sambang · Kampus</p><h3 class="display">Sambang Kampus</h3><p>Sambang kampus - menyambangi kampus sebagai wujud cinta almamater: kembali ke rumah ilmu yang telah membentuk individu, institusi, dan bangsa.</p></article>
    </div>
  </div>
</section>

<section class="section blueprint" aria-labelledby="judul-logo">
  <div class="container logo-feature">
    <div class="plate"><img src="/logo/logo-color.svg" alt="Logo 70 Tahun Teknik Sipil ITS, 1957 - 2027, Sambung Rasa Sambang Kampus" width="440" height="414"><i aria-hidden="true"></i></div>
    <div>
      <p class="tag">03 — Identitas visual</p>
      <h2 class="display h-xl" id="judul-logo">The Connecting Span</h2>
      <p>Logo ini menjadi identitas resmi seluruh rangkaian Goes to 70th hingga Puncak Civil Reunion. [TODO: naskah makna logo dari pembuat/panitia - jangan diisi tafsir tanpa persetujuan.]</p>
      <div class="cobrand">
        <img src="/logo/its-teknik-sipil-warna.png" alt="<?= h(Site::ITS_ALT) ?>" width="184" height="56">
        <span class="cobrand__sep" aria-hidden="true"></span>
        <img src="/logo/logo-color.svg" alt="Logo 70 Tahun Teknik Sipil ITS" width="60" height="56">
      </div>
      <p><a class="btn btn--primary" href="/identitas-logo">Makna, varian &amp; unduhan</a></p>
    </div>
  </div>
</section>

<section class="sponsor on-dark" aria-labelledby="judul-sponsor">
  <div class="container"><div class="sponsor__inner">
    <p class="tag tag--light">04 — Kemitraan</p>
    <h2 class="display" id="judul-sponsor">Tumbuh bersama<br>70 tahun Teknik Sipil ITS</h2>
    <p>Jadilah bagian dari rangkaian peringatan: sembilan agenda dan alumni lintas generasi dalam satu perjalanan menuju Puncak Civil Reunion.</p>
    <a class="btn btn--light" href="/sponsorship">Jadi Sponsor 70th</a>
  </div></div>
</section>

<section class="section" id="kontak" aria-labelledby="judul-kontak">
  <div class="container contact">
    <div><p class="tag">05 — Narahubung</p><h2 class="display" id="judul-kontak">Hubungi Panitia</h2>
      <p>Untuk pertanyaan seputar rangkaian 70th maupun sponsorship, hubungi admin kami melalui WhatsApp pada jam kerja (09.00–17.00 WIB) atau kirim email kapan saja.</p>
      <ul class="contact__list">
        <li><span class="tag">WhatsApp · Iqbal</span><a href="https://wa.me/<?= h(Site::WA_NUMBER) ?>"><?= h(Site::WA_DISPLAY) ?></a></li>
        <li><span class="tag">Email</span><a href="mailto:<?= h(Site::EMAIL) ?>"><?= h(Site::EMAIL) ?></a></li>
        <li><span class="tag">Media sosial</span><span><a href="<?= h(Site::INSTAGRAM) ?>" rel="noopener">Instagram</a> · <a href="<?= h(Site::TIKTOK) ?>" rel="noopener">TikTok</a> · <a href="<?= h(Site::YOUTUBE) ?>" rel="noopener">YouTube</a> (@civilits70)</span></li>
      </ul></div>
    <div class="contact__photo"><div class="contact__place"><p><strong>Departemen Teknik Sipil ITS</strong><br>Kampus ITS Sukolilo, Surabaya</p>
      <a class="btn btn--light" href="<?= h(Site::MAPS) ?>" rel="noopener">Buka di Google Maps</a></div></div>
  </div>
</section>
</main>
