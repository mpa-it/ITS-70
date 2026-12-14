<?php
/** @var \Cake\View\View $this */
use App\Site;

$this->assign('bodyClass', 'home');
$this->assign('nav', '');
$this->assign('head', '<link rel="preload" as="image" href="/media/hero-home-poster.jpg" fetchpriority="low">');
?>
<main id="isi">
<section class="hero" aria-label="Pembuka">
  <div class="hero__aurora" aria-hidden="true" data-parallax="-0.06"></div>
  <div class="hero__grid-bg" aria-hidden="true"></div>
  <p class="hero__year hero__year--a" aria-hidden="true" data-parallax="0.16">1957</p>
  <p class="hero__year hero__year--b" aria-hidden="true" data-parallax="-0.12">2027</p>
  <svg class="hero__span" viewBox="0 0 1440 400" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path pathLength="1" d="M-20 390C300 380 520 20 760 14S1240 330 1460 300"/></svg>
  <div class="wrap hero__body">
    <div class="hero__text">
      <p class="eyebrow">Goes to 70th · Teknik Sipil ITS</p>
      <h1 class="display" id="judul-hero" data-split><span>Sambung Rasa</span> <span><em>Sambang Kampus</em></span></h1>
      <p class="lead hero__lead">Rangkaian <strong>Goes to 70th Teknik Sipil ITS</strong> menuju Puncak 70 Th Civil Reunion, <strong>20 November 2027</strong> di Graha ITS, Surabaya.</p>
      <div class="btn-row"><a class="btn btn--primary" href="#agenda">Lihat Agenda 70th</a><a class="btn btn--outline" href="/identitas-logo">Identitas Logo</a></div>
    </div>
    <p class="hero__logo">
      <span class="hero__logo-in">
        <span class="hero__ring" aria-hidden="true"></span><span class="hero__ring hero__ring--2" aria-hidden="true"></span>
        <img src="/logo/logo-color.svg" alt="Logo 70 Tahun Teknik Sipil ITS, 1957 - 2027, Sambung Rasa Sambang Kampus" width="540" height="508" fetchpriority="high">
      </span>
    </p>
  </div>
  <div class="hero__foot"><div class="wrap">
    <span>1957 — 2027</span><span>Tujuh puluh tahun</span><span class="scrollcue">Gulir ke bawah</span>
  </div></div>
</section>

<section class="summit" aria-labelledby="judul-puncak">
  <video class="summit__video" data-hero data-src-webm="/media/hero-home.webm" data-src-mp4="/media/hero-home.mp4" data-parallax="0.08"
         poster="/media/hero-home-poster.jpg" muted autoplay loop playsinline preload="metadata" aria-hidden="true" tabindex="-1"></video>
  <div class="summit__glow" aria-hidden="true"></div>
  <div class="wrap">
    <p class="eyebrow eyebrow--light">Puncak 70th · Civil Reunion</p>
    <h2 class="display summit__date" id="judul-puncak" data-split>20 November 2027</h2>
    <p class="summit__place">Graha ITS · Surabaya</p>
    <div class="countdown" data-countdown="2027-11-20T00:00:00+07:00" role="timer" aria-label="Hitung mundur menuju Civil Reunion" data-reveal>
      <div class="countdown__item"><span class="countdown__num" data-d>340</span><span class="countdown__unit">Hari</span></div>
      <div class="countdown__item"><span class="countdown__num" data-h>00</span><span class="countdown__unit">Jam</span></div>
      <div class="countdown__item"><span class="countdown__num" data-m>00</span><span class="countdown__unit">Menit</span></div>
      <div class="countdown__item"><span class="countdown__num" data-s>00</span><span class="countdown__unit">Detik</span></div>
    </div>
    <p class="countdown__label">Menuju Puncak 70th · Civil Reunion</p>
  </div>
</section>

<section class="section manifesto" aria-labelledby="judul-manifesto">
  <div class="wrap manifesto__grid">
    <p class="eyebrow" id="judul-manifesto" data-reveal>Tema</p>
    <div>
      <p class="statement" data-words>Visualisasi 70 tahun keeratan alumni Teknik Sipil ITS dalam membangun individu, institusi, dan bangsa.</p>
      <div class="stats" data-stagger>
        <div class="stat" data-reveal><span class="stat__num num" data-count="70">70</span><p class="stat__label">Tahun perjalanan · 1957–2027</p></div>
        <div class="stat" data-reveal><span class="stat__num num" data-count="9">9</span><p class="stat__label">Agenda · Des 2026 – Nov 2027</p></div>
        <div class="stat" data-reveal><span class="stat__num num" data-count="1">1</span><p class="stat__label">Puncak · Civil Reunion</p></div>
      </div>
    </div>
  </div>
</section>

<section class="section section--ivory" id="agenda" aria-labelledby="judul-agenda">
  <div class="wrap">
    <div class="shead">
      <div><p class="eyebrow" data-reveal>Agenda</p><h2 class="display h-xl" id="judul-agenda" data-split>Sembilan agenda, satu <em>lengkung</em> bersama</h2></div>
      <p class="lead" data-reveal>Desember 2026 sampai November 2027. Setiap agenda adalah satu titik tumpu pada jembatan menuju Puncak Civil Reunion.</p>
    </div>
    <?= $this->cell('Agenda.Timeline') ?>
  </div>
</section>

<section class="section section--dark" aria-labelledby="judul-tema">
  <div class="wrap">
    <div class="tema__head">
      <p class="eyebrow eyebrow--light" data-reveal>Sambung Rasa · Sambang Kampus</p>
      <h2 class="display h-xl" id="judul-tema" data-split>Sambung Rasa <em>Sambang Kampus</em></h2>
      <p class="lead" data-reveal>Visualisasi 70 tahun keeratan alumni Teknik Sipil ITS dalam membangun individu, institusi, dan bangsa.</p>
    </div>
    <div class="arches">
      <article class="arch-card">
        <div class="arch-wrap"><span class="arch-frame" aria-hidden="true" data-reveal="fade"></span><div class="arch" data-reveal="mask"><img src="/photo/halaman.webp" alt="" width="1600" height="900" loading="lazy" decoding="async" data-parallax="0.07"></div></div>
        <p class="tag" data-reveal>Sambung · Rasa</p><h3 class="display" data-reveal>Sambung Rasa</h3>
        <p data-reveal>Sambung rasa - menyambung kembali ikatan dan rasa kekeluargaan antar alumni lintas angkatan, yang selama 70 tahun tumbuh dari ruang kuliah, laboratorium, hingga proyek-proyek pembangunan di seluruh negeri.</p>
      </article>
      <article class="arch-card">
        <div class="arch-wrap"><span class="arch-frame" aria-hidden="true" data-reveal="fade"></span><div class="arch" data-reveal="mask"><img src="/photo/civil.webp" alt="" width="1600" height="900" loading="lazy" decoding="async" data-parallax="0.07"></div></div>
        <p class="tag" data-reveal>Sambang · Kampus</p><h3 class="display" data-reveal>Sambang Kampus</h3>
        <p data-reveal>Sambang kampus - menyambangi kampus sebagai wujud cinta almamater: kembali ke rumah ilmu yang telah membentuk individu, institusi, dan bangsa.</p>
      </article>
    </div>
  </div>
</section>

<section class="section identity" aria-labelledby="judul-logo">
  <div class="wrap identity__grid">
    <div class="identity__logo" data-reveal><img src="/logo/logo-color.svg" alt="Logo 70 Tahun Teknik Sipil ITS, 1957 - 2027, Sambung Rasa Sambang Kampus" width="460" height="433" loading="lazy" data-parallax="-0.04"></div>
    <div>
      <p class="eyebrow" data-reveal>Identitas visual</p>
      <h2 class="display h-xl" id="judul-logo" data-split>The Connecting Span</h2>
      <p class="lead" data-reveal>Logo ini menjadi identitas resmi seluruh rangkaian Goes to 70th hingga Puncak Civil Reunion.</p>
      <div class="cobrand" data-reveal>
        <img src="/logo/its-teknik-sipil-warna.png" alt="<?= h(Site::ITS_ALT) ?>" width="184" height="56" loading="lazy">
        <span class="cobrand__sep" aria-hidden="true"></span>
        <img src="/logo/logo-color.svg" alt="Logo 70 Tahun Teknik Sipil ITS" width="60" height="56" loading="lazy">
      </div>
      <p data-reveal><a class="btn btn--primary" href="/identitas-logo">Makna, varian &amp; unduhan</a></p>
    </div>
  </div>
</section>

<section class="cta on-dark" aria-labelledby="judul-sponsor">
  <img class="cta__img" src="/photo/departemen.webp" alt="" width="1600" height="900" loading="lazy" decoding="async" data-parallax="0.1">
  <div class="wrap"><div class="cta__inner">
    <p class="eyebrow eyebrow--light" data-reveal>Kemitraan</p>
    <h2 class="display h-xl" id="judul-sponsor" data-split>Tumbuh bersama 70 tahun Teknik Sipil ITS</h2>
    <p data-reveal>Jadilah bagian dari rangkaian peringatan: sembilan agenda dan alumni lintas generasi dalam satu perjalanan menuju Puncak Civil Reunion.</p>
    <a class="btn btn--light" href="/sponsorship" data-reveal>Jadi Sponsor 70th</a>
  </div></div>
</section>

<section class="section" id="kontak" aria-labelledby="judul-kontak">
  <div class="wrap contact">
    <div>
      <p class="eyebrow" data-reveal>Narahubung</p>
      <h2 class="display h-xl" id="judul-kontak" data-split>Hubungi Panitia</h2>
      <p class="lead" data-reveal>Untuk pertanyaan seputar rangkaian 70th maupun sponsorship, hubungi admin kami melalui WhatsApp pada jam kerja (09.00–17.00 WIB) atau kirim email kapan saja.</p>
      <ul class="contact__list" data-stagger>
        <li data-reveal><span class="tag">WhatsApp · Iqbal</span><a href="https://wa.me/<?= h(Site::WA_NUMBER) ?>"><?= h(Site::WA_DISPLAY) ?></a></li>
        <li data-reveal><span class="tag">Email</span><a href="mailto:<?= h(Site::EMAIL) ?>"><?= h(Site::EMAIL) ?></a></li>
        <li data-reveal><span class="tag">Media sosial</span><span><a href="<?= h(Site::INSTAGRAM) ?>" rel="noopener">Instagram</a> · <a href="<?= h(Site::TIKTOK) ?>" rel="noopener">TikTok</a> · <a href="<?= h(Site::YOUTUBE) ?>" rel="noopener">YouTube</a> (@civilits70)</span></li>
      </ul>
    </div>
    <div class="contact__photo">
      <div class="arch-wrap"><span class="arch-frame" aria-hidden="true" data-reveal="fade"></span><div class="arch" data-reveal="mask"><img src="/photo/gerbang.webp" alt="" width="1600" height="900" loading="lazy" decoding="async" data-parallax="0.06"></div></div>
      <div class="contact__place" data-reveal><p><strong>Departemen Teknik Sipil ITS</strong><br>Kampus ITS Sukolilo, Surabaya</p>
        <a class="btn btn--light" href="<?= h(Site::MAPS) ?>" rel="noopener">Buka di Google Maps</a></div>
    </div>
  </div>
</section>
</main>
