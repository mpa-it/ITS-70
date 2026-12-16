<?php /** @var \Cake\View\View $this */ ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Panel · 70th Teknik Sipil ITS</title>
<link rel="icon" href="/img/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="<?= \App\Service\Asset::url('/css/tokens.css') ?>">
<link rel="stylesheet" href="<?= \App\Service\Asset::url('/css/components.css') ?>">
<link rel="stylesheet" href="<?= \App\Service\Asset::url('/css/admin.css') ?>">
<script src="<?= \App\Service\Asset::url('/js/vendor/qrcode.js') ?>" defer></script>
<script src="<?= \App\Service\Asset::url('/js/qr.js') ?>" defer></script>
<script src="<?= \App\Service\Asset::url('/js/admin.js') ?>" defer></script>
</head>
<body class="bare-body">
<main class="bare" id="isi">
<div class="bare__brand"><img src="/logo/mark-white.svg" alt="" width="52" height="52"><span><b>Teknik Sipil ITS · 70th</b><small>Panel panitia</small></span></div>
<?= $this->Flash->render() ?>
<?= $this->fetch('content') ?>
</main>
</body>
</html>
