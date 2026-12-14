<?php
/**
 * Tata letak publik. Tanpa style/script inline (CSP ketat).
 * @var \Cake\View\View $this
 */
use App\Site;

$title = $this->fetch('title') ?: Site::NAME . ' · ' . Site::TAGLINE;
$desc = $this->fetch('description') ?: 'Rangkaian peringatan 70 tahun Teknik Sipil ITS (1957 - 2027) menuju Puncak Civil Reunion, 20 November 2027 di Graha ITS, Surabaya.';
$nav = (string)$this->fetch('nav');
$items = [['/#agenda', 'Agenda', 'agenda'], ['/identitas-logo', 'Identitas Logo', 'identitas'], ['/sponsorship', 'Sponsorship', 'sponsorship'], ['/panitia', 'Panitia', 'panitia'], ['/#kontak', 'Kontak', 'kontak']];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?></title>
<meta name="description" content="<?= h($desc) ?>">
<meta name="theme-color" content="#013880">
<link rel="icon" href="/logo/favicon.svg" type="image/svg+xml">
<link rel="preload" href="/fonts/inter-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
<?= $this->fetch('head') ?>
<link rel="stylesheet" href="/css/tokens.css">
<link rel="stylesheet" href="/css/site.css">
<link rel="stylesheet" href="/css/luxe.css">
<link rel="preload" href="/fonts/montserrat-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
<script src="/js/site.js" defer></script>
</head>
<body class="<?= h($this->fetch('bodyClass')) ?>">
<a class="skip-link" href="#isi">Lewati ke konten</a>
<header class="site-header site-header--solid">
  <div class="container">
    <a class="brand" href="/">
      <span class="brand__its"><img src="/logo/its-teknik-sipil-warna.png" alt="" width="145" height="44"></span>
      <span class="brand__sep" aria-hidden="true"></span>
      <span class="visually-hidden">Beranda · <?= h(Site::NAME) ?>, Departemen Teknik Sipil ITS</span>
      <span class="brand__70"><img src="/logo/mark-color.svg" alt="" width="58" height="36"></span>
    </a>
    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav" aria-label="Buka menu"><span></span></button>
    <nav class="nav" id="site-nav" aria-label="Navigasi utama">
      <ul>
<?php foreach ($items as [$href, $label, $key]) : ?>
        <li><a href="<?= h($href) ?>"<?= $nav === $key ? ' aria-current="page"' : '' ?>><?= h($label) ?></a></li>
<?php endforeach; ?>
      </ul>
      <a class="btn btn--light" href="/sponsorship">Jadi Sponsor</a>
    </nav>
  </div>
</header>
<?= $this->fetch('content') ?>
<footer class="site-footer">
  <div class="container">
    <div class="footer__org">
      <img src="/logo/its-teknik-sipil-putih.png" alt="<?= h(Site::ITS_ALT) ?>" width="250" height="76">
      <div><span class="tag">Diselenggarakan oleh</span>
        <p>Departemen Teknik Sipil, Fakultas Teknik Sipil, Perencanaan, dan Kebumian (FTSPK) &ndash; Institut Teknologi Sepuluh Nopember, Surabaya, bersama Panitia 70th Teknik Sipil ITS.</p></div>
    </div>
    <div class="footer__grid">
      <div class="footer__brand">
        <div class="plate footer__logo"><img src="/logo/logo-color.svg" alt="Logo 70 Tahun Teknik Sipil ITS, 1957 - 2027" width="230" height="216"><i aria-hidden="true"></i></div>
      </div>
      <div><h2>Rangkaian 70th</h2><?= $this->cell('Agenda.FooterAgendas') ?></div>
      <div><h2>Tautan penting</h2><ul>
        <li><a href="/identitas-logo">Identitas Logo</a></li><li><a href="/sponsorship">Sponsorship</a></li>
        <li><a href="/panitia">Susunan Panitia</a></li><li><a href="/privasi">Kebijakan Privasi</a></li>
        <?php if ((new \App\Service\Settings())->flag('feature.verifikasi')) : ?><li><a href="/verifikasi">Verifikasi Sertifikat</a></li><?php endif; ?></ul></div>
      <div><h2>Narahubung</h2><ul>
        <li><?= h(Site::WA_NAME) ?> · <a href="https://wa.me/<?= h(Site::WA_NUMBER) ?>"><?= h(Site::WA_DISPLAY) ?></a></li>
        <li><a href="mailto:<?= h(Site::EMAIL) ?>"><?= h(Site::EMAIL) ?></a></li>
        <li><a href="<?= h(Site::INSTAGRAM) ?>" rel="noopener">Instagram @civilits70</a></li>
        <li><a href="<?= h(Site::TIKTOK) ?>" rel="noopener">TikTok @civilits70</a></li>
        <li><a href="<?= h(Site::YOUTUBE) ?>" rel="noopener">YouTube @civilits70</a></li></ul></div>
    </div>
    <div class="footer__bottom"><span>© <?= date('Y') ?> Panitia 70th Teknik Sipil ITS</span><span>SAMBUNG RASA SAMBANG KAMPUS · 1957 - 2027</span></div>
  </div>
</footer>
</body>
</html>
