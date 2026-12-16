<?php /** @var \Cake\View\View $this */ ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($this->fetch('title') ?: 'Goes to 70th Teknik Sipil ITS') ?></title>
<link rel="icon" href="/img/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="<?= \App\Service\Asset::url('/css/tokens.css') ?>">
<link rel="stylesheet" href="<?= \App\Service\Asset::url('/css/admin.css') ?>">
</head>
<body>
<main class="bare" id="isi"><?= $this->fetch('content') ?></main>
</body>
</html>
