<?php
/**
 * @var \App\View\AppView $this
 * @var list<array{album:\App\Model\Entity\GalleryAlbum, cover:\App\Model\Entity\GalleryPhoto|null, count:int}> $rows
 * @var bool $canPublish
 */
use App\Service\IdDate;

$this->assign('title', 'Galeri');
?>
<header class="ph"><div><p class="ph__crumb">Media &amp; Konten</p><h1>Galeri</h1>
<p class="ph__sub">Album foto dokumentasi. Menu Galeri muncul di situs setelah ada album tayang yang berisi foto.<?= $canPublish ? '' : ' Admin yang menayangkan album.' ?></p></div>
<div class="ph__actions"><a class="btn btn--gold" href="/admin/galeri/baru"><?= $this->Icon->i('plus') ?>Album baru</a></div></header>
<?php if ($rows === []) : ?>
<div class="empty"><?= $this->Icon->i('layers') ?><p><strong>Belum ada album.</strong><br>Buat album untuk setiap agenda, lalu unggah fotonya.</p></div>
<?php else : ?>
<ul class="admalbums">
<?php foreach ($rows as $x) :
    $a = $x['album']; ?>
  <li><a href="/admin/galeri/<?= (int)$a->id ?>">
    <span class="admalbums__img"><?= $x['cover'] ? '<img src="/uploads/galeri/' . (int)$a->id . '/' . h($x['cover']->thumb_file) . '" alt="" width="320" height="240" loading="lazy">' : $this->Icon->i('layers') ?></span>
    <span class="admalbums__body"><strong><?= h($a->title) ?></strong><small><?= (int)$x['count'] ?> foto<?= $a->event_date ? ' · ' . h(IdDate::short($a->event_date)) : '' ?></small><?= $a->published ? '<span class="st st--published">Tayang</span>' : '<span class="st st--todo">Belum tayang</span>' ?></span>
  </a></li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
