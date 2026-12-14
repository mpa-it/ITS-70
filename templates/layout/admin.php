<?php
/** @var \Cake\View\View $this */
$user = $this->request->getAttribute('identity')?->getOriginalData();
?>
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
<header class="adm-bar"><nav class="adm-bar__in" aria-label="Navigasi panel">
<?php if ($user) : ?><a href="/admin">Ringkasan</a><a href="/admin/konten">Konten</a><a href="/admin/identitas-logo">Identitas Logo</a><?php endif; ?>
<?php if ($user && in_array($user->role, ['super_admin', 'admin'], true)) : ?><a href="/admin/agenda">Agenda</a><a href="/admin/panitia">Panitia</a><a href="/admin/sponsor">Sponsor</a><a href="/admin/outbox">Outbox</a><a href="/admin/pengaturan">Pengaturan</a><?php endif; ?>
<?php if ($user && $user->role === 'super_admin') : ?><a href="/admin/proposal">Proposal</a><a href="/admin/pengguna">Pengguna</a><a href="/admin/audit">Audit</a><?php endif; ?>
<?php if ($user) : ?>
<?= $this->Form->create(null, ['url' => '/admin/keluar', 'class' => 'inline']) ?>
<button class="btn btn--ghost" type="submit">Keluar</button>
<?= $this->Form->end() ?>
<?php endif; ?>
</nav></header>
<main class="adm-main" id="isi">
<?= $this->Flash->render() ?>
<?= $this->fetch('content') ?>
</main>
</body>
</html>
