<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\GalleryAlbum $album
 * @var list<\App\Model\Entity\GalleryPhoto> $photos
 * @var \Cake\Datasource\EntityInterface|null $agenda
 * @var list<array{album:\App\Model\Entity\GalleryAlbum, cover:\App\Model\Entity\GalleryPhoto|null, count:int}> $others
 */
use App\Service\IdDate;
use App\Site;

$this->assign('title', $album->title . ' · Galeri · ' . Site::NAME);
$this->assign('description', 'Galeri foto ' . $album->title . ' · ' . count($photos) . ' foto.');
$this->assign('nav', 'galeri');
$base = '/uploads/galeri/' . (int)$album->id . '/';
?>
<main id="isi">
<section class="pagehead pagehead--album">
  <div class="wrap">
    <nav class="crumbs" aria-label="Jejak halaman"><a href="/">Beranda</a> / <a href="/galeri">Galeri</a></nav>
    <h1 class="display h-xl"><?= h($album->title) ?></h1>
    <p class="newsmeta"><?= $album->event_date ? h(IdDate::long($album->event_date)) . ' · ' : '' ?><?= count($photos) ?> foto<?= $agenda ? ' · <a href="/agenda/' . h((string)$agenda->get('slug')) . '">' . h((string)$agenda->get('title')) . '</a>' : '' ?></p>
    <?= $album->description ? '<p class="lead">' . nl2br(h($album->description)) . '</p>' : '' ?>
  </div>
</section>
<section class="section section--flush">
  <div class="wrap">
    <ul class="photogrid" data-lightbox>
<?php foreach ($photos as $i => $p) : ?>
      <li><a href="<?= h($base . $p->file) ?>" data-caption="<?= h($p->caption ?? '') ?>" data-index="<?= (int)$i ?>"><img src="<?= h($base . $p->thumb_file) ?>" alt="<?= h($p->caption ?: 'Foto ' . ($i + 1) . ' dari ' . $album->title) ?>" width="<?= (int)min(640, $p->width) ?>" height="<?= (int)($p->width > 0 ? round(min(640, $p->width) * $p->height / $p->width) : 480) ?>" loading="lazy" decoding="async"></a><?= $p->caption ? '<span class="photogrid__cap">' . h($p->caption) . '</span>' : '' ?></li>
<?php endforeach; ?>
    </ul>
  </div>
</section>
<?php if ($others !== []) : ?>
<section class="section section--ivory" aria-labelledby="judul-album-lain">
  <div class="wrap">
    <h2 class="display h-lg" id="judul-album-lain">Album lainnya</h2>
    <ul class="albumgrid"><?php foreach (array_slice($others, 0, 3) as $x) :
        ?><li><?= $this->element('album_card', $x) ?></li><?php
                          endforeach; ?></ul>
  </div>
</section>
<?php endif; ?>
<dialog class="lightbox" id="lightbox" aria-label="Penampil foto">
  <figure><img src="" alt="" data-lb-img><figcaption data-lb-cap></figcaption></figure>
  <button class="lightbox__btn lightbox__close" type="button" data-lb-close aria-label="Tutup"><?= $this->Icon->i('close') ?></button>
  <button class="lightbox__btn lightbox__prev" type="button" data-lb-prev aria-label="Foto sebelumnya"><?= $this->Icon->i('chev-left') ?></button>
  <button class="lightbox__btn lightbox__next" type="button" data-lb-next aria-label="Foto berikutnya"><?= $this->Icon->i('chev-right') ?></button>
  <p class="lightbox__count" data-lb-count></p>
</dialog>
</main>
