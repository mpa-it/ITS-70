<?php
/**
 * Layar penuh pemindai QR (ponsel petugas). Tanpa sidebar agar kamera & hasil sebesar mungkin.
 *
 * @var \App\View\AppView $this
 */
use App\Service\Asset;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#011a42">
<meta name="csrf-token" content="<?= h((string)$this->request->getAttribute('csrfToken')) ?>">
<title><?= h($this->fetch('title') ?: 'Pindai') ?> · Panel 70th Teknik Sipil ITS</title>
<link rel="icon" href="/logo/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="<?= Asset::url('/css/tokens.css') ?>">
<link rel="stylesheet" href="<?= Asset::url('/css/components.css') ?>">
<link rel="stylesheet" href="<?= Asset::url('/css/admin.css') ?>">
<script src="<?= Asset::url('/js/vendor/jsqr.js') ?>" defer></script>
<script src="<?= Asset::url('/js/scan.js') ?>" defer></script>
</head>
<body class="scan-body">
<main id="isi"><?= $this->fetch('content') ?></main>
</body>
</html>
