<?php /** @var \Cake\View\View $this */ ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Panel · 70th Teknik Sipil ITS</title>
<link rel="icon" href="/img/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="/css/tokens.css">
<link rel="stylesheet" href="/css/admin.css">
</head>
<body>
<main class="bare" id="isi">
<?= $this->Flash->render() ?>
<?= $this->fetch('content') ?>
</main>
</body>
</html>
