<?php
/**
 * Tata letak publik. Tanpa style/script inline (CSP ketat).
 * @var \App\View\AppView $this
 */
use App\Service\Publikasi;
use App\Site;

$title = $this->fetch('title') ?: Site::NAME . ' · ' . Site::TAGLINE;
$desc = $this->fetch('description') ?: 'Rangkaian peringatan 70 tahun Teknik Sipil ITS (1957 - 2027) menuju Puncak Civil Reunion, 20 November 2027 di Graha ITS, Surabaya.';
$nav = (string)$this->fetch('nav');
$pub = new Publikasi();
$items = [['/agenda', 'Agenda', 'agenda']];
if ($pub->hasNews()) {
    $items[] = ['/berita', 'Berita', 'berita'];
}
if ($pub->hasGallery()) {
    $items[] = ['/galeri', 'Galeri', 'galeri'];
}
$items = array_merge($items, [['/identitas-logo', 'Identitas Logo', 'identitas'], ['/sponsorship', 'Sponsorship', 'sponsorship'], ['/panitia', 'Panitia', 'panitia'], ['/#kontak', 'Kontak', 'kontak']]);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php if (Site::isStaging()) : ?><meta name="robots" content="noindex, nofollow"><?php endif; ?>
<title><?= h($title) ?></title>
<meta name="description" content="<?= h($desc) ?>">
<meta name="theme-color" content="#013880">
<link rel="canonical" href="<?= h(Site::url() . $this->request->getPath()) ?>">
<meta property="og:type" content="website">
<meta property="og:locale" content="id_ID">
<meta property="og:site_name" content="<?= h(Site::NAME) ?>">
<meta property="og:title" content="<?= h($title) ?>">
<meta property="og:description" content="<?= h($desc) ?>">
<meta property="og:url" content="<?= h(Site::url() . $this->request->getPath()) ?>">
<meta property="og:image" content="<?= h($this->fetch('ogImage') ?: Site::url() . '/media/hero-home-poster.jpg') ?>">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="/logo/favicon.svg" type="image/svg+xml">
<link rel="preload" href="/fonts/montserrat-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="/fonts/inter-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
<?= $this->fetch('head') ?>
<link rel="stylesheet" href="<?= \App\Service\Asset::url('/css/tokens.css') ?>">
<link rel="stylesheet" href="<?= \App\Service\Asset::url('/css/components.css') ?>">
<link rel="stylesheet" href="<?= \App\Service\Asset::url('/css/main.css') ?>">
<script src="<?= \App\Service\Asset::url('/js/site.js') ?>" defer></script>
<?php if ((new \App\Service\Settings())->flag('feature.depth')) : ?>
<link rel="stylesheet" href="<?= \App\Service\Asset::url('/css/depth.css') ?>">
<script src="<?= \App\Service\Asset::url('/js/depth.js') ?>" defer></script>
<?php endif; ?>
</head>
<body class="<?= h($this->fetch('bodyClass')) ?>">
<a class="skip-link" href="#isi">Lewati ke konten</a>
<div class="progress" aria-hidden="true"></div>
<header class="site-header">
  <div class="wrap">
    <a class="brand" href="/">
      <span class="brand__its"><img class="brand__on-light" src="/logo/its-teknik-sipil-warna.png" alt="" width="145" height="44"><img class="brand__on-dark" src="/logo/its-teknik-sipil-putih.png" alt="" width="145" height="44"></span>
      <span class="brand__sep" aria-hidden="true"></span>
      <span class="visually-hidden">Beranda · <?= h(Site::NAME) ?>, Departemen Teknik Sipil ITS</span>
      <span class="brand__70"><img class="brand__on-light" src="/logo/mark-color.svg" alt="" width="58" height="36"><img class="brand__on-dark" src="/logo/mark-white.svg" alt="" width="58" height="36"></span>
    </a>
    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav" aria-label="Buka menu"><span></span></button>
    <nav class="nav" id="site-nav" aria-label="Navigasi utama">
      <ul>
<?php foreach ($items as [$href, $label, $key]) : ?>
        <li><a href="<?= h($href) ?>"<?= $nav === $key ? ' aria-current="page"' : '' ?>><?= h($label) ?></a></li>
<?php endforeach; ?>
      </ul>
      <a class="btn btn--light" href="/sponsorship">Jadi Sponsor</a>
<?php $staff = $this->request->getAttribute('identity'); ?>
      <a class="nav__login" href="<?= $staff ? '/admin' : '/admin/masuk' ?>" rel="nofollow" title="<?= $staff ? 'Buka panel panitia' : 'Masuk panitia/admin' ?>"><?= $this->Icon->i($staff ? 'grid' : 'key') ?><span class="nav__login-txt"><?= $staff ? 'Panel panitia' : 'Masuk panitia' ?></span></a>
    </nav>
  </div>
</header>
<?= $this->fetch('content') ?>
<footer class="site-footer">
  <div class="footer__org">
    <div class="wrap">
      <img class="org-its" src="/logo/its-teknik-sipil-warna.png" alt="<?= h(Site::ITS_ALT) ?>" width="210" height="64" loading="lazy">
      <img class="org-70" src="/logo/logo-color.svg" alt="Logo 70 Tahun Teknik Sipil ITS, 1957 - 2027, Sambung Rasa Sambang Kampus" width="102" height="96" loading="lazy">
      <div><span class="tag">Diselenggarakan oleh</span>
        <p>Departemen Teknik Sipil, Fakultas Teknik Sipil, Perencanaan, dan Kebumian (FTSPK) &ndash; Institut Teknologi Sepuluh Nopember, Surabaya, bersama Panitia 70th Teknik Sipil ITS.</p></div>
    </div>
  </div>
  <div class="footer__main">
    <p class="footer__mark" aria-hidden="true">1957 · 2027</p>
    <div class="wrap">
      <div class="footer__grid">
        <div>
          <p class="footer__lead">Sambung Rasa <em>Sambang Kampus</em></p>
          <a class="link-arrow" href="/sponsorship">Jadi Sponsor 70th</a>
        </div>
        <div><h2>Rangkaian 70th</h2><?= $this->cell('Agenda.FooterAgendas') ?></div>
        <div><h2>Tautan penting</h2><ul>
          <li><a href="/agenda">Semua Agenda</a></li><?= $pub->hasNews() ? '<li><a href="/berita">Berita</a></li>' : '' ?><?= $pub->hasGallery() ? '<li><a href="/galeri">Galeri</a></li>' : '' ?><li><a href="/identitas-logo">Identitas Logo</a></li><li><a href="/sponsorship">Sponsorship</a></li>
          <li><a href="/panitia">Susunan Panitia</a></li><li><a href="/privasi">Kebijakan Privasi</a></li>
          <?php if ((new \App\Service\Settings())->flag('feature.verifikasi')) : ?><li><a href="/verifikasi">Verifikasi Sertifikat</a></li><?php endif; ?></ul></div>
        <div><h2>Narahubung</h2><ul>
          <li><?= h(Site::WA_NAME) ?> · <a href="https://wa.me/<?= h(Site::WA_NUMBER) ?>"><?= h(Site::WA_DISPLAY) ?></a><br><small>WhatsApp, jam kerja <?= h(Site::WA_HOURS) ?></small></li>
          <li><a href="mailto:<?= h(Site::EMAIL) ?>"><?= h(Site::EMAIL) ?></a></li>
          <li><a href="<?= h(Site::INSTAGRAM) ?>" rel="noopener">Instagram @civilits70</a></li>
          <li><a href="<?= h(Site::TIKTOK) ?>" rel="noopener">TikTok @civilits70</a></li>
          <li><a href="<?= h(Site::YOUTUBE) ?>" rel="noopener">YouTube @civilits70</a></li></ul></div>
      </div>
      <div class="footer__bottom"><span>© <?= date('Y') ?> Panitia 70th Teknik Sipil ITS</span><span>SAMBUNG RASA SAMBANG KAMPUS · 1957 - 2027</span></div>
    </div>
  </div>
</footer>
<aside class="wafab-wrap" aria-label="Bantuan cepat"><a class="wafab" href="https://wa.me/<?= h(Site::WA_NUMBER) ?>?text=<?= rawurlencode('Halo Admin 70th Teknik Sipil ITS, saya ingin bertanya.') ?>" rel="noopener"><?= $this->Icon->i('chat') ?><span>Tanya panitia</span><span class="visually-hidden"> via WhatsApp <?= h(Site::WA_DISPLAY) ?></span></a></aside>
</body>
</html>
