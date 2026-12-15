<?php
/** @var \App\View\AppView $this */
use App\Service\Publikasi;
use App\Site;

$this->assign('title', Site::NAME . ' · ' . Site::TAGLINE . ' · 1957–2027');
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
      <div class="btn-row"><a class="btn btn--primary" href="/agenda">Lihat Agenda 70th</a><a class="btn btn--outline" href="/sponsorship">Jadi Sponsor</a></div>
      <div class="hero__cd">
        <p class="hero__cd-label">Menuju Puncak 70th · Civil Reunion</p>
        <div class="countdown countdown--hero" data-countdown="2027-11-20T00:00:00+07:00" role="timer" aria-label="Hitung mundur menuju Civil Reunion, 20 November 2027">
          <div class="countdown__item"><span class="countdown__num" data-d><?= \App\Service\IdDate::daysUntil(new \Cake\I18n\Date('2027-11-20')) ?></span><span class="countdown__unit">Hari</span></div>
          <div class="countdown__item"><span class="countdown__num" data-h>00</span><span class="countdown__unit">Jam</span></div>
          <div class="countdown__item"><span class="countdown__num" data-m>00</span><span class="countdown__unit">Menit</span></div>
          <div class="countdown__item"><span class="countdown__num" data-s>00</span><span class="countdown__unit">Detik</span></div>
        </div>
      </div>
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
    <p class="summit__text" data-reveal>Main event puncak peringatan 70 tahun Teknik Sipil ITS yang menutup seluruh rangkaian Goes to 70th.</p>
    <p class="btn-row" data-reveal><a class="btn btn--light" href="/agenda/reunion">Rincian Civil Reunion</a><a class="btn btn--ghost" href="/agenda/reunion/kalender.ics" download>Simpan ke kalender</a></p>
  </div>
</section>

<section class="section manifesto" aria-labelledby="judul-manifesto">
  <div class="wrap manifesto__grid">
    <p class="eyebrow" id="judul-manifesto" data-reveal>Tema</p>
    <div>
      <p class="statement" data-words>Visualisasi 70 tahun keeratan alumni Teknik Sipil ITS dalam membangun individu, institusi, dan bangsa.</p>
      <div class="stats" data-stagger>
        <div class="stat" data-reveal><span class="stat__num num" data-count="70">70</span><p class="stat__label">Tahun perjalanan · 1957–2027</p></div>
        <div class="stat" data-reveal><span class="stat__num num" data-count="8">8</span><p class="stat__label">Agenda · Feb – Nov 2027</p></div>
        <div class="stat" data-reveal><span class="stat__num num" data-count="1">1</span><p class="stat__label">Puncak · Civil Reunion</p></div>
      </div>
    </div>
  </div>
</section>

<section class="section section--ivory" id="agenda" aria-labelledby="judul-agenda">
  <div class="wrap">
    <div class="shead">
      <div><p class="eyebrow" data-reveal>Agenda</p><h2 class="display h-xl" id="judul-agenda" data-split>Delapan agenda, satu <em>lengkung</em> bersama</h2></div>
      <p class="lead" data-reveal>Februari sampai November 2027. Setiap agenda adalah satu titik tumpu pada jembatan menuju Puncak Civil Reunion.</p>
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
    <p data-reveal>Jadilah bagian dari rangkaian peringatan: delapan agenda dan alumni lintas generasi dalam satu perjalanan menuju Puncak Civil Reunion.</p>
    <a class="btn btn--light" href="/sponsorship" data-reveal>Jadi Sponsor 70th</a>
  </div></div>
</section>

<?php
$pub = new Publikasi();
$news = $pub->latestNews(3);
$albums = $pub->albums(3);
if ($news !== [] || $albums !== []) : ?>
<section class="section" aria-labelledby="judul-kabar">
  <div class="wrap">
    <div class="shead"><div><p class="eyebrow" data-reveal>Kabar &amp; dokumentasi</p><h2 class="display h-xl" id="judul-kabar" data-split>Kabar <em>terbaru</em></h2></div>
      <p class="btn-row" data-reveal><?= $news ? '<a class="btn btn--outline" href="/berita">Semua berita</a>' : '' ?><?= $albums ? '<a class="btn btn--outline" href="/galeri">Galeri foto</a>' : '' ?></p></div>
    <?php if ($news) :
        ?><ul class="newsgrid"><?php foreach ($news as $p) :
            ?><li><?= $this->element('news_card', ['p' => $p]) ?></li><?php
                               endforeach; ?></ul><?php
    endif; ?>
    <?php if ($albums) :
        ?><ul class="albumgrid albumgrid--home"><?php foreach ($albums as $x) :
            ?><li><?= $this->element('album_card', $x) ?></li><?php
                                                endforeach; ?></ul><?php
    endif; ?>
  </div>
</section>
<?php endif; ?>
<?= $this->cell('Sponsorship.Showcase', ['home']) ?>

<section class="section" id="kontak" aria-labelledby="judul-kontak">
  <div class="wrap contact">
    <div>
      <p class="eyebrow" data-reveal>Narahubung</p>
      <h2 class="display h-xl" id="judul-kontak" data-split>Hubungi Panitia</h2>
      <p class="lead" data-reveal>Untuk pertanyaan seputar rangkaian 70th maupun sponsorship, hubungi admin kami melalui WhatsApp pada jam kerja (09.00–17.00 WIB) atau kirim email kapan saja.</p>
      <ul class="contact__list" data-stagger>
        <li data-reveal><span class="contact__ico"><?= $this->Icon->i('chat') ?></span><span><span class="tag">WhatsApp · <?= h(Site::WA_NAME) ?></span><a href="https://wa.me/<?= h(Site::WA_NUMBER) ?>" rel="noopener"><?= h(Site::WA_DISPLAY) ?></a><small>Jam kerja, <?= h(Site::WA_HOURS) ?></small></span></li>
        <li data-reveal><span class="contact__ico"><?= $this->Icon->i('mail') ?></span><span><span class="tag">Email</span><a href="mailto:<?= h(Site::EMAIL) ?>"><?= h(Site::EMAIL) ?></a><small>Kapan saja</small></span></li>
        <li data-reveal><span class="contact__ico"><?= $this->Icon->i('instagram') ?></span><span><span class="tag">Media sosial · @civilits70</span><span class="contact__social"><a href="<?= h(Site::INSTAGRAM) ?>" rel="noopener"><?= $this->Icon->i('instagram') ?>Instagram</a><a href="<?= h(Site::TIKTOK) ?>" rel="noopener"><?= $this->Icon->i('tiktok') ?>TikTok</a><a href="<?= h(Site::YOUTUBE) ?>" rel="noopener"><?= $this->Icon->i('youtube') ?>YouTube</a></span></span></li>
      </ul>
    </div>
    <div class="place" data-reveal>
      <div class="place__map" aria-hidden="true">
        <svg viewBox="0 0 480 300" focusable="false"><path class="place__road" d="M-10 210 C120 190 210 230 300 170 S430 90 500 100"/><path class="place__road place__road--b" d="M150 -10 C170 80 160 160 200 310"/><path class="place__road place__road--c" d="M330 -10 C320 90 360 200 340 310"/><path class="place__span" d="M60 260 Q240 120 420 260"/></svg>
        <span class="place__pin"><?= $this->Icon->i('pin') ?></span>
      </div>
      <div class="place__body">
        <p class="tag">Lokasi</p>
        <h3 class="place__title">Departemen Teknik Sipil ITS</h3>
        <p class="place__addr"><?= h(Site::ADDRESS) ?></p>
        <p class="btn-row"><a class="btn btn--primary" href="<?= h(Site::MAPS_DIR) ?>" rel="noopener">Petunjuk arah</a><a class="btn btn--outline" href="<?= h(Site::MAPS) ?>" rel="noopener">Buka di Google Maps</a></p>
        <p class="place__note">Peta interaktif dibuka di Google Maps; halaman ini tidak memuat skrip atau cookie pihak ketiga.</p>
      </div>
    </div>
  </div>
</section>
</main>
