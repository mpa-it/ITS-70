<?php
/**
 * @var \App\View\AppView $this
 * @var list<\App\Model\Entity\NewsPost> $posts
 * @var array<string, int> $counts
 * @var string $status
 * @var string $q
 * @var bool $canPublish
 */
use App\Model\Entity\NewsPost;
use App\Service\IdDate;

$this->assign('title', 'Berita');
$stCls = ['draft' => 'todo', 'review' => 'review', 'published' => 'published'];
$url = static function (array $over) use ($status, $q): string {
    $x = array_filter(array_merge(['status' => $status, 'q' => $q], $over), static fn($v): bool => $v !== '' && $v !== null);

    return '/admin/berita' . ($x ? '?' . http_build_query($x) : '');
};
?>
<header class="ph"><div><p class="ph__crumb">Media &amp; Konten</p><h1>Berita</h1>
<p class="ph__sub">Kabar untuk halaman Berita di situs. Menu Berita baru muncul di situs setelah ada berita terbit. <?= $canPublish ? 'Anda dapat menerbitkan.' : 'Ajukan "Siap ditinjau"; Admin yang menerbitkan.' ?></p></div>
<div class="ph__actions"><a class="btn btn--gold" href="/admin/berita/baru"><?= $this->Icon->i('plus') ?>Tulis berita</a></div></header>
<nav class="tabsbar" aria-label="Saring status">
  <a href="<?= h($url(['status' => null])) ?>"<?= $status === '' ? ' aria-current="page"' : '' ?>>Semua <span><?= (int)$counts[''] ?></span></a>
<?php foreach (NewsPost::STATUSES as $k => $label) : ?>
  <a href="<?= h($url(['status' => $k])) ?>"<?= $status === $k ? ' aria-current="page"' : '' ?>><?= h($label) ?> <span><?= (int)($counts[$k] ?? 0) ?></span></a>
<?php endforeach; ?>
</nav>
<form class="toolbar" method="get" action="/admin/berita" role="search" aria-label="Cari berita">
  <input type="hidden" name="status" value="<?= h($status) ?>">
  <label class="toolbar__search"><span class="visually-hidden">Cari judul</span><?= $this->Icon->i('search') ?><input type="search" name="q" value="<?= h($q) ?>" placeholder="Cari judul berita…" maxlength="80"></label>
  <button class="btn" type="submit"><?= $this->Icon->i('filter') ?>Cari</button>
</form>
<div class="card card--flush">
<?php if ($posts === []) : ?>
  <div class="empty"><?= $this->Icon->i('file') ?><p><strong>Belum ada berita<?= $status !== '' || $q !== '' ? ' yang cocok' : '' ?>.</strong><br>Tulis kabar pertama, mis. persiapan agenda berikutnya.</p></div>
<?php else : ?>
  <div class="tablewrap" tabindex="0" role="region" aria-label="Tabel data (geser ke samping bila perlu)"><table>
    <thead><tr><th>Sampul</th><th>Judul</th><th>Status</th><th>Terbit</th><th>Diubah</th><th><span class="visually-hidden">Aksi</span></th></tr></thead>
    <tbody>
    <?php foreach ($posts as $p) : ?>
      <tr>
        <td><?= $p->cover_file ? '<img class="logo-thumb" src="/uploads/berita/' . h(str_replace('.jpg', '-k.jpg', $p->cover_file)) . '" alt="" width="96" height="54">' : '<span class="muted">–</span>' ?></td>
        <td class="cell-title"><a href="/admin/berita/<?= (int)$p->id ?>/ubah"><?= h($p->title) ?></a><span class="cell-sub">/berita/<?= h($p->slug) ?></span></td>
        <td><span class="st st--<?= h($stCls[$p->status] ?? 'todo') ?>"><?= h(NewsPost::STATUSES[$p->status] ?? $p->status) ?></span></td>
        <td class="nowrap"><?= $p->published_at ? h(IdDate::short($p->published_at->setTimezone('Asia/Jakarta'))) : '–' ?></td>
        <td class="nowrap cell-sub"><?= h($p->modified->setTimezone('Asia/Jakarta')->format('d-m-Y H:i')) ?></td>
        <td class="rowact"><a href="/admin/berita/<?= (int)$p->id ?>/ubah">Ubah</a>
          <?= $p->status === 'published' ? '<a href="/berita/' . h($p->slug) . '" rel="noopener">Lihat</a>' : '' ?>
          <?php if ($canPublish) :
                ?><?= $this->Form->create(null, ['url' => '/admin/berita/' . (int)$p->id . '/hapus', 'data-confirm' => 'Sembunyikan berita "' . $p->title . '"?']) ?><button class="linkbtn linkbtn--danger" type="submit">Sembunyikan</button><?= $this->Form->end() ?><?php
          endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
</div>
