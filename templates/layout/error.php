<?php
/**
 * Tata letak halaman galat: mandiri (tanpa sel/DB) agar tetap tampil saat sistem bermasalah. Tanpa inline (CSP).
 * @var \App\View\AppView $this
 */
use App\Service\Asset;
use App\Site;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= h($this->fetch('title')) ?> · <?= h(Site::NAME) ?></title>
<link rel="icon" href="/logo/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="<?= Asset::url('/css/tokens.css') ?>">
<link rel="stylesheet" href="<?= Asset::url('/css/components.css') ?>">
<link rel="stylesheet" href="<?= Asset::url('/css/main.css') ?>">
</head>
<body class="errpage">
<a class="skip-link" href="#isi">Lewati ke konten</a>
<header class="errpage__head"><div class="wrap"><a class="brand" href="/"><span class="brand__its"><img src="/logo/its-teknik-sipil-warna.png" alt="" width="145" height="44"></span><span class="brand__sep" aria-hidden="true"></span><span class="brand__70"><img src="/logo/mark-color.svg" alt="" width="58" height="36"></span><span class="visually-hidden">Beranda · <?= h(Site::NAME) ?></span></a></div></header>
<main class="errpage__main" id="isi">
  <div class="wrap errpage__grid">
    <?= $this->fetch('content') ?>
  </div>
</main>
<footer class="errpage__foot"><div class="wrap"><span>© <?= date('Y') ?> Panitia 70th Teknik Sipil ITS</span><span><?= h(Site::TAGLINE) ?> · 1957 - 2027</span></div></footer>
</body>
</html>
