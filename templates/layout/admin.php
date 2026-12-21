<?php
/**
 * Panel admin: sidebar berikon (dapat diciutkan), bilah atas dengan jam WIB & menu pengguna, laci di mobile.
 * Tanpa inline style/script (CSP).
 *
 * @var \App\View\AppView $this
 */
use App\Service\Asset;
use App\Service\Clock;
use App\Service\IdDate;

$user = $this->request->getAttribute('identity')?->getOriginalData();
$path = $this->request->getPath();
$cur = static fn(string $href): string => $path === $href || ($href !== '/admin' && str_starts_with($path, $href . '/') && !($href === '/admin/bukber' && str_starts_with($path, '/admin/bukber/pindai'))) ? ' aria-current="page"' : '';
$groups = [];
if ($user) {
    $mgr = in_array($user->role, ['super_admin', 'admin'], true);
    $sa = $user->role === 'super_admin';
    $scanner = $user->role === 'petugas';
    $konOnly = $user->role === 'medkom_its';
    if ($scanner) {
        $groups['Civil Bukber'] = [['/admin/bukber/pindai', 'Pindai QR', 'eye']];
    } else {
        $groups['Ringkasan'] = [['/admin', 'Dashboard', 'grid']];
    }
    $acara = [];
    if ($mgr) {
        $acara[] = ['/admin/agenda', 'Agenda', 'calendar'];
        $acara[] = ['/admin/bukber', 'Undangan Bukber', 'ticket'];
        $acara[] = ['/admin/bukber/pindai', 'Pindai QR', 'eye'];
        $acara[] = ['/admin/panitia', 'Panitia', 'users'];
    }
    if ($acara) {
        $groups['Acara'] = $acara;
    }
    if ($konOnly) {
        $groups['Media & Konten'] = [['/admin/konten', 'Kalender Konten', 'layers']];
        unset($groups['Ringkasan']);
    } elseif (!$scanner) {
        $groups['Media & Konten'] = [['/admin/konten', 'Kalender Konten', 'layers'], ['/admin/berita', 'Berita', 'file'], ['/admin/galeri', 'Galeri', 'eye']];
    }
    if ($mgr) {
        $groups['Media & Konten'][] = ['/admin/identitas-logo', 'Identitas Logo', 'sparkle'];
    }
    if ($mgr) {
        $sp = [['/admin/sponsor', 'Calon Sponsor', 'handshake'], ['/admin/etalase', 'Etalase Sponsor', 'sparkle']];
        if ($sa) {
            $sp[] = ['/admin/proposal', 'Proposal', 'file'];
        }
        $sp[] = ['/admin/outbox', 'Email & Outbox', 'mail'];
        $groups['Sponsorship'] = $sp;
        $sys = [['/admin/pengaturan', 'Pengaturan', 'cog']];
        if ($sa) {
            $sys[] = ['/admin/pengguna', 'Akun Staf', 'key'];
            $sys[] = ['/admin/audit', 'Audit Log', 'shield'];
            $sys[] = ['/admin/sistem', 'Info Sistem', 'info'];
        }
        $groups['Sistem'] = $sys;
    }
}
$now = Clock::now()->setTimezone('Asia/Jakarta');
$roleLabel = \App\Model\Entity\User::ROLE_LABELS;
$initials = '';
if ($user) {
    foreach (preg_split('/\s+/', trim((string)$user->name)) ?: [] as $w) {
        if ($w !== '' && strlen($initials) < 2) {
            $initials .= mb_strtoupper(mb_substr($w, 0, 1));
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= h($this->fetch('title') ?: 'Panel') ?> · Panel 70th Teknik Sipil ITS</title>
<link rel="icon" href="/logo/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="<?= Asset::url('/css/tokens.css') ?>">
<link rel="stylesheet" href="<?= Asset::url('/css/components.css') ?>">
<link rel="stylesheet" href="<?= Asset::url('/css/admin.css') ?>">
<script src="<?= Asset::url('/js/admin.js') ?>" defer></script>
<?= $this->fetch('script') ?>
</head>
<body class="adm-body">
<a class="skip-link" href="#isi">Lewati ke konten</a>
<?php if ($user) : ?>
<div class="adm">
<aside class="adm-side" id="adm-side" aria-label="Navigasi panel">
  <a class="adm-brand" href="/admin"><img src="/logo/mark-white.svg" alt="" width="40" height="40"><span class="adm-brand__txt"><b>Teknik Sipil ITS</b><small>Panel 70th</small></span></a>
  <nav class="adm-nav">
    <?php foreach ($groups as $title => $links) : ?>
    <section><h2><?= h($title) ?></h2><ul>
        <?php foreach ($links as [$href, $label, $icon]) : ?>
      <li><a href="<?= h($href) ?>"<?= $cur($href) ?> title="<?= h($label) ?>"><?= $this->Icon->i($icon) ?><span class="lbl"><?= h($label) ?></span></a></li>
        <?php endforeach; ?>
    </ul></section>
    <?php endforeach; ?>
  </nav>
  <a class="adm-side__site" href="/" rel="noopener" title="Lihat situs publik"><?= $this->Icon->i('external') ?><span class="lbl">Lihat situs publik</span></a>
</aside>
<div class="adm-shell">
  <header class="adm-top">
    <button class="adm-iconbtn adm-burger" type="button" aria-controls="adm-side" aria-expanded="false" data-drawer><?= $this->Icon->i('menu') ?><span class="visually-hidden">Buka menu</span></button>
    <button class="adm-iconbtn adm-collapse" type="button" aria-pressed="false" data-collapse><?= $this->Icon->i('sidebar') ?><span class="visually-hidden">Ciutkan sidebar</span></button>
    <p class="adm-top__title"><?= h($this->fetch('title') ?: 'Panel') ?></p>
    <p class="adm-clock" data-clock><b data-clock-time><?= h($now->format('H:i')) ?></b><span><small>WIB</small><span data-clock-date><?= h(mb_substr(IdDate::weekday($now), 0, 3)) ?>, <?= h($now->format('j')) ?> <?= h(ucfirst(mb_strtolower(IdDate::month($now)))) ?> <?= h($now->format('Y')) ?></span></span></p>
    <details class="adm-user">
      <summary><span class="visually-hidden">Menu akun</span><span class="adm-user__av" aria-hidden="true"><?= h($initials) ?></span><span class="adm-user__id"><b><?= h($user->name) ?></b><small><?= h($roleLabel[$user->role] ?? $user->role) ?></small></span><?= $this->Icon->i('chev-down') ?></summary>
      <div class="adm-user__menu">
        <p class="adm-user__mail"><?= h($user->email) ?></p>
        <a href="/admin/akun"><?= $this->Icon->i('key') ?>Akun saya</a>
        <a href="/" rel="noopener"><?= $this->Icon->i('external') ?>Lihat situs publik</a>
        <?= $this->Form->create(null, ['url' => '/admin/keluar', 'class' => 'adm-user__out']) ?>
        <button type="submit"><?= $this->Icon->i('logout') ?>Keluar</button>
        <?= $this->Form->end() ?>
      </div>
    </details>
  </header>
  <main class="adm-main" id="isi">
    <?= $this->Flash->render() ?>
    <?= $this->fetch('content') ?>
  </main>
</div>
</div>
<div class="adm-scrim" data-scrim hidden></div>
<dialog class="dlg dlg--confirm" id="dlg-confirm" aria-labelledby="dlg-confirm-t">
  <form method="dialog">
    <p class="dlg__ico"><?= $this->Icon->i('alert') ?></p>
    <h2 id="dlg-confirm-t">Yakin?</h2>
    <p data-confirm-text>Tindakan ini akan dijalankan.</p>
    <p class="dlg__actions"><button class="btn btn--ghost" value="cancel">Batal</button><button class="btn btn--danger" value="ok" data-confirm-ok>Ya, lanjutkan</button></p>
  </form>
</dialog>
<?php else : ?>
<main class="adm-main" id="isi">
    <?= $this->Flash->render() ?>
    <?= $this->fetch('content') ?>
</main>
<?php endif; ?>
</body>
</html>
