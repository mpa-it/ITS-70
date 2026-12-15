<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\GalleryAlbum $album
 * @var \App\Model\Entity\GalleryPhoto|null $cover
 * @var int $count
 */
use App\Service\IdDate;
?>
<a class="albumcard" href="/galeri/<?= h($album->slug) ?>">
  <span class="albumcard__img"><?= $cover ? '<img src="/uploads/galeri/' . (int)$album->id . '/' . h($cover->thumb_file) . '" alt="" width="640" height="480" loading="lazy" decoding="async">' : '' ?><span class="albumcard__n"><?= $this->Icon->i('layers') ?><?= (int)$count ?> foto</span></span>
  <span class="albumcard__body"><strong><?= h($album->title) ?></strong><?= $album->event_date ? '<small>' . h(IdDate::long($album->event_date)) . '</small>' : '' ?></span>
</a>
