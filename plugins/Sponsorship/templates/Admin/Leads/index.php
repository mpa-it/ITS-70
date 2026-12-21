<?php
/**
 * @var \App\View\AppView $this
 * @var list<\Sponsorship\Model\Entity\SponsorLead> $leads
 * @var array<string, int> $counts
 * @var string $status
 * @var string $q
 * @var string $paket
 * @var list<\Sponsorship\Model\Entity\SponsorPackage> $packages
 * @var int $total
 * @var int $page
 * @var int $pages
 * @var int $recent
 * @var int $sponsors
 */
use Sponsorship\Model\Entity\SponsorLead;

$this->assign('title', 'Calon Sponsor');
$pkgName = [];
foreach ($packages as $p) {
    $pkgName[$p->slug] = $p->name;
}
$url = static function (array $over) use ($status, $q, $paket): string {
    $x = array_filter(array_merge(['status' => $status, 'q' => $q, 'paket' => $paket], $over), static fn($v): bool => $v !== '' && $v !== null);

    return '/admin/sponsor' . ($x ? '?' . http_build_query($x) : '');
};
$deal = ($counts['deal'] ?? 0) + ($counts['paid'] ?? 0);
?>
<header class="ph">
  <div><p class="ph__crumb">Sponsorship</p><h1>Calon Sponsor</h1>
  <p class="ph__sub">Masuk dari formulir di halaman Sponsorship. Narahubung menindaklanjuti setiap calon sponsor, lalu memperbarui statusnya. Membuka detail tercatat di audit log.</p></div>
  <div class="ph__actions">
<?= $this->element('admin/menu', ['label' => 'Lainnya', 'icon' => 'layers', 'items' => [
    ['label' => 'Ekspor CSV', 'url' => '/admin/sponsor/ekspor', 'icon' => 'download', 'hint' => 'Unduh daftar calon sponsor'],
    ['label' => 'Lihat halaman Sponsorship', 'url' => '/sponsorship', 'icon' => 'external', 'hint' => 'Tampilan publik di situs'],
]]) ?>
    <a class="btn btn--gold" href="/admin/etalase"><?= $this->Icon->i('sparkle') ?>Etalase sponsor</a>
  </div>
</header>

<div class="stats">
  <a class="stat stat--gold" href="<?= h($url(['status' => 'new', 'hal' => null])) ?>"><span class="stat__top">Calon sponsor baru<span class="stat__ico"><?= $this->Icon->i('handshake') ?></span></span><span class="stat__num"><?= (int)($counts['new'] ?? 0) ?></span><span class="stat__note">belum dihubungi</span></a>
  <div class="stat"><span class="stat__top">Masuk 30 hari<span class="stat__ico"><?= $this->Icon->i('calendar') ?></span></span><span class="stat__num"><?= (int)$recent ?></span><span class="stat__note">dari <?= (int)$counts[''] ?> total</span></div>
  <a class="stat stat--ok" href="<?= h($url(['status' => 'deal', 'hal' => null])) ?>"><span class="stat__top">Sepakat / lunas<span class="stat__ico"><?= $this->Icon->i('check') ?></span></span><span class="stat__num"><?= (int)($counts['deal'] ?? 0) ?> / <?= (int)($counts['paid'] ?? 0) ?></span><span class="stat__note"><?= $deal ?> kerja sama</span></a>
  <a class="stat" href="/admin/etalase"><span class="stat__top">Sponsor tayang<span class="stat__ico"><?= $this->Icon->i('eye') ?></span></span><span class="stat__num"><?= (int)$sponsors ?></span><span class="stat__note">di etalase situs</span></a>
</div>

<nav class="tabsbar" aria-label="Saring status">
  <a href="<?= h($url(['status' => null, 'hal' => null])) ?>"<?= $status === '' ? ' aria-current="page"' : '' ?>>Semua <span><?= (int)$counts[''] ?></span></a>
<?php foreach (SponsorLead::STATUSES as $k => $label) : ?>
  <a href="<?= h($url(['status' => $k, 'hal' => null])) ?>"<?= $status === $k ? ' aria-current="page"' : '' ?>><?= h($label) ?> <span><?= (int)($counts[$k] ?? 0) ?></span></a>
<?php endforeach; ?>
</nav>

<form class="toolbar" method="get" action="/admin/sponsor" role="search" aria-label="Cari calon sponsor">
  <input type="hidden" name="status" value="<?= h($status) ?>">
  <label class="toolbar__search"><span class="visually-hidden">Cari</span><?= $this->Icon->i('search') ?><input type="search" name="q" value="<?= h($q) ?>" placeholder="Cari perusahaan, nama, atau email…" maxlength="80"></label>
  <label><span class="visually-hidden">Paket</span><select name="paket"><option value="">Semua paket</option><?php foreach ($pkgName as $slug => $n) :
        ?><option value="<?= h($slug) ?>"<?= $paket === $slug ? ' selected' : '' ?>><?= h($n) ?></option><?php
                                                                                                             endforeach; ?></select></label>
  <button class="btn" type="submit"><?= $this->Icon->i('filter') ?>Terapkan</button>
  <?php if ($q !== '' || $paket !== '') :
        ?><a class="toolbar__reset" href="<?= h($url(['q' => null, 'paket' => null])) ?>">Hapus filter</a><?php
  endif; ?>
</form>

<div class="card card--flush">
<?php if ($leads === []) : ?>
  <div class="empty"><?= $this->Icon->i('handshake') ?><p><strong>Belum ada calon sponsor<?= $status !== '' || $q !== '' || $paket !== '' ? ' yang cocok' : '' ?>.</strong><br>Bagikan tautan halaman Sponsorship ke jaringan alumni.</p></div>
<?php else : ?>
  <div class="tablewrap" tabindex="0" role="region" aria-label="Tabel data (geser ke samping bila perlu)"><table>
    <thead><tr><th>Masuk</th><th>Perusahaan &amp; narahubung</th><th>Paket diminati</th><th>Kontak</th><th>Proposal</th><th>Status</th><th><span class="visually-hidden">Aksi</span></th></tr></thead>
    <tbody>
    <?php foreach ($leads as $l) : ?>
      <tr>
        <td class="nowrap"><?= h($l->created->setTimezone('Asia/Jakarta')->format('d-m-Y')) ?><span class="cell-sub"><?= h($l->created->setTimezone('Asia/Jakarta')->format('H:i')) ?> WIB</span></td>
        <td class="cell-title"><a href="/admin/sponsor/<?= (int)$l->id ?>"><?= h($l->company) ?></a><span class="cell-sub"><?= h($l->name) ?><?= $l->job_title ? ' · ' . h($l->job_title) : '' ?></span></td>
        <td><?= h($pkgName[(string)$l->package_pref] ?? 'Belum menentukan') ?></td>
        <td><span class="cell-sub"><?= h($l->email) ?></span><?= $l->phone ? '<span class="cell-sub">' . h($l->phone) . '</span>' : '' ?></td>
        <td><?= $l->want_proposal ? 'Ya' : '–' ?></td>
        <td><span class="lst lst--<?= h($l->status) ?>"><?= h(SponsorLead::STATUSES[$l->status] ?? $l->status) ?></span></td>
        <td class="rowact"><a class="btn btn--ghost btn--sm" href="/admin/sponsor/<?= (int)$l->id ?>">Tindak lanjut</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
    <?php if ($pages > 1) : ?>
  <div class="pager"><span><?= (int)$total ?> calon sponsor · halaman <?= (int)$page ?> dari <?= (int)$pages ?></span><nav aria-label="Halaman">
        <?php for ($p = 1; $p <= $pages; $p++) :
            ?><?= $p === $page ? '<span class="is-cur" aria-current="page">' . $p . '</span>' : '<a href="' . h($url(['hal' => $p])) . '">' . $p . '</a>' ?><?php
        endfor; ?></nav></div>
    <?php endif; ?>
<?php endif; ?>
</div>
