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
<link rel="stylesheet" href="<?= \App\Service\Asset::url('/css/tokens.css') ?>">
<link rel="stylesheet" href="<?= \App\Service\Asset::url('/css/components.css') ?>">
<link rel="stylesheet" href="<?= \App\Service\Asset::url('/css/admin.css') ?>">
</head>
<body>
<a class="skip-link" href="#isi">Lewati ke konten</a>
<?php
$path = $this->request->getPath();
$cur = static fn(string $href): string => ($path === $href || ($href !== '/admin' && str_starts_with($path, $href . '/'))) ? ' aria-current="page"' : '';
$groups = [];
if ($user) {
    $groups['Ringkasan'] = [['/admin', 'Dashboard']];
    $groups['Konten'] = [['/admin/konten', 'Kalender Konten'], ['/admin/identitas-logo', 'Identitas Logo']];
    if (in_array($user->role, ['super_admin', 'admin'], true)) {
        $groups['Konten'] = array_merge([['/admin/agenda', 'Agenda']], $groups['Konten'], [['/admin/panitia', 'Panitia']]);
        $groups['Sponsor'] = [['/admin/sponsor', 'Data Sponsor'], ['/admin/outbox', 'Outbox Email']];
        $groups['Sistem'] = [['/admin/pengaturan', 'Pengaturan']];
    }
    if ($user->role === 'super_admin') {
        $groups['Sponsor'][] = ['/admin/proposal', 'Proposal'];
        $groups['Sistem'] = array_merge($groups['Sistem'] ?? [], [['/admin/pengguna', 'Pengguna'], ['/admin/audit', 'Audit Log']]);
    }
}
?>
<?php if ($user) : ?>
<div class="adm">
<aside class="adm-side">
<a class="adm-brand" href="/admin"><img src="/logo/mark-white.svg" alt="" width="40" height="40"><span><b>Teknik Sipil ITS</b><small>Panel 70th</small></span></a>
<nav class="adm-nav" aria-label="Navigasi panel">
<?php foreach ($groups as $title => $links) : ?>
<section><h2><?= h($title) ?></h2><ul>
<?php foreach ($links as [$href, $label]) : ?><li><a href="<?= h($href) ?>"<?= $cur($href) ?>><?= h($label) ?></a></li>
<?php endforeach; ?></ul></section>
<?php endforeach; ?>
</nav>
<div class="adm-user"><div><b><?= h($user->name) ?></b><small><?= h(str_replace('_', ' ', $user->role)) ?></small></div>
<?= $this->Form->create(null, ['url' => '/admin/keluar', 'class' => 'inline']) ?>
<button class="btn btn--ghost" type="submit">Keluar</button>
<?= $this->Form->end() ?></div>
</aside>
<main class="adm-main" id="isi">
<?= $this->Flash->render() ?>
<?= $this->fetch('content') ?>
</main>
</div>
<?php else : ?>
<main class="adm-main" id="isi">
<?= $this->Flash->render() ?>
<?= $this->fetch('content') ?>
</main>
<?php endif; ?>
</body>
</html>
