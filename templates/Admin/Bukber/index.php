<?php
/**
 * @var \App\View\AppView $this
 * @var list<\App\Model\Entity\Invitation> $list
 * @var int $total
 * @var int $page
 * @var int $pages
 * @var string $filter
 * @var array<string, string> $filters
 * @var string $q
 * @var array{invitations:int, pending:int, approved:int, people:int, arrived:int, remaining:int, groupsFull:int, groupsPartial:int} $stats
 * @var bool $rsvpOn
 */
use App\Model\Entity\Invitation;

$this->assign('title', 'Undangan Civil Bukber');
$url = static function (array $over) use ($filter, $q): string {
    $x = array_filter(array_merge(['tampil' => $filter === 'semua' ? null : $filter, 'q' => $q], $over), static fn($v): bool => $v !== '' && $v !== null);

    return '/admin/bukber' . ($x ? '?' . http_build_query($x) : '');
};
$pct = $stats['people'] > 0 ? (int)round($stats['arrived'] * 100 / $stats['people']) : 0;
?>
<header class="ph">
  <div><p class="ph__crumb">Acara · Civil Bukber</p><h1>Undangan &amp; check-in</h1>
  <p class="ph__sub">Satu undangan = satu kode QR. Perorangan berisi 1 orang; kelompok/keluarga berisi beberapa orang dan dapat masuk bertahap. Kuota divalidasi di server, aman dipindai beberapa petugas sekaligus.</p></div>
  <div class="ph__actions">
    <a class="btn btn--ghost" href="/admin/bukber/baru"><?= $this->Icon->i('plus') ?>Tambah undangan</a>
<?= $this->element('admin/menu', ['label' => 'Data', 'icon' => 'layers', 'items' => [
    ['label' => 'Impor daftar', 'url' => '/admin/bukber/impor', 'icon' => 'upload', 'hint' => 'Unggah daftar undangan dari berkas'],
    ['label' => 'Ekspor CSV', 'url' => '/admin/bukber/ekspor', 'icon' => 'download', 'hint' => 'Unduh daftar undangan saat ini'],
]]) ?>
    <a class="btn btn--gold" href="/admin/bukber/pindai"><?= $this->Icon->i('eye') ?>Buka pemindai</a>
  </div>
</header>

<div class="stats" data-live-stats>
  <div class="stat stat--gold"><span class="stat__top">Hadir<span class="stat__ico"><?= $this->Icon->i('check') ?></span></span><span class="stat__num"><span data-k="arrived"><?= $stats['arrived'] ?></span></span><span class="stat__note">dari <span data-k="people"><?= $stats['people'] ?></span> orang diundang (<?= $pct ?>%)</span></div>
  <div class="stat"><span class="stat__top">Belum hadir<span class="stat__ico"><?= $this->Icon->i('users') ?></span></span><span class="stat__num" data-k="remaining"><?= $stats['remaining'] ?></span><span class="stat__note">orang</span></div>
  <div class="stat"><span class="stat__top">Undangan disetujui<span class="stat__ico"><?= $this->Icon->i('ticket') ?></span></span><span class="stat__num"><?= $stats['approved'] ?></span><span class="stat__note"><?= $stats['groupsFull'] ?> lengkap · <?= $stats['groupsPartial'] ?> sebagian</span></div>
  <a class="stat<?= $stats['pending'] > 0 ? ' stat--warn' : '' ?>" href="<?= h($url(['tampil' => 'menunggu', 'hal' => null])) ?>"><span class="stat__top">Menunggu persetujuan<span class="stat__ico"><?= $this->Icon->i('alert') ?></span></span><span class="stat__num"><?= $stats['pending'] ?></span><span class="stat__note">pendaftaran situs <?= $rsvpOn ? '(formulir aktif)' : '(formulir mati)' ?></span></a>
</div>

<nav class="tabsbar" aria-label="Saring undangan">
<?php foreach ($filters as $k => $label) : ?>
  <a href="<?= h($url(['tampil' => $k === 'semua' ? null : $k, 'hal' => null])) ?>"<?= $filter === $k ? ' aria-current="page"' : '' ?>><?= h($label) ?></a>
<?php endforeach; ?>
</nav>
<form class="toolbar" method="get" action="/admin/bukber" role="search" aria-label="Cari undangan">
  <?php if ($filter !== 'semua') :
        ?><input type="hidden" name="tampil" value="<?= h($filter) ?>"><?php
  endif; ?>
  <label class="toolbar__search"><span class="visually-hidden">Cari</span><?= $this->Icon->i('search') ?><input type="search" name="q" value="<?= h($q) ?>" placeholder="Cari nama, kode, angkatan, atau no. WA…" maxlength="80"></label>
  <button class="btn" type="submit"><?= $this->Icon->i('filter') ?>Cari</button>
</form>

<div class="card card--flush">
<?php if ($list === []) : ?>
  <div class="empty"><?= $this->Icon->i('ticket') ?><p><strong>Belum ada undangan<?= $q !== '' || $filter !== 'semua' ? ' yang cocok' : '' ?>.</strong><br>Tambah satu per satu, impor daftar XLSX/CSV, atau aktifkan pendaftaran di situs lewat Pengaturan.</p></div>
<?php else : ?>
  <div class="tablewrap" tabindex="0" role="region" aria-label="Tabel data (geser ke samping bila perlu)"><table>
    <thead><tr><th>Kode</th><th>Nama</th><th>Jenis</th><th>Kehadiran</th><th>Status</th><th>Sumber</th><th><span class="visually-hidden">Aksi</span></th></tr></thead>
    <tbody>
    <?php foreach ($list as $i) :
        $p = $i->quota > 0 ? (int)round($i->checked_in * 100 / $i->quota) : 0; ?>
      <tr>
        <td class="nowrap"><code><?= h($i->code) ?></code></td>
        <td class="cell-title"><a href="/admin/bukber/<?= (int)$i->id ?>"><?= h($i->name) ?></a><?= $i->angkatan ? '<span class="cell-sub">Angkatan ' . h($i->angkatan) . '</span>' : '' ?></td>
        <td><?= h(Invitation::KINDS[$i->kind] ?? $i->kind) ?><span class="cell-sub"><?= (int)$i->quota ?> orang</span></td>
        <td><span class="att att--<?= h($i->presence()) ?>"><span class="att__bar"><span class="att__fill att__fill--<?= min(100, (int)(ceil($p / 10) * 10)) ?>"></span></span><b><?= (int)$i->checked_in ?>/<?= (int)$i->quota ?></b></span></td>
        <td><span class="ivs ivs--<?= h($i->status) ?>"><?= h(Invitation::STATUSES[$i->status] ?? $i->status) ?></span></td>
        <td><span class="cell-sub"><?= h(Invitation::SOURCES[$i->source] ?? $i->source) ?></span></td>
        <td class="rowact"><a class="btn btn--ghost btn--sm" href="/admin/bukber/<?= (int)$i->id ?>">Buka</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <div class="pager"><span><?= (int)$total ?> undangan<?= $pages > 1 ? ' · halaman ' . (int)$page . ' dari ' . (int)$pages : '' ?></span><?php if ($pages > 1) : ?><nav aria-label="Halaman">
    <?php for ($n = 1; $n <= $pages; $n++) :
        ?><?= $n === $page ? '<span class="is-cur" aria-current="page">' . $n . '</span>' : '<a href="' . h($url(['hal' => $n])) . '">' . $n . '</a>' ?><?php
    endfor; ?></nav><?php endif; ?></div>
<?php endif; ?>
</div>
<p class="muted"><a href="/admin/bukber/riwayat"><?= $this->Icon->i('list') ?>Riwayat pemindaian semua petugas</a></p>
