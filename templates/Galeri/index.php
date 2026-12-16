<?php
/**
 * @var \App\View\AppView $this
 * @var list<array{album:\App\Model\Entity\GalleryAlbum, cover:\App\Model\Entity\GalleryPhoto|null, count:int}> $albums
 */
use App\Site;

$this->assign('title', 'Galeri · ' . Site::NAME);
$this->assign('description', 'Dokumentasi foto rangkaian ' . Site::NAME . '.');
$this->assign('nav', 'galeri');
?>
<main id="isi">
<section class="pagehead">
  <div class="wrap">
    <nav class="crumbs" aria-label="Jejak halaman"><a href="/">Beranda</a> / Galeri</nav>
    <h1 class="display h-mega">Galeri <em>70th</em></h1>
    <p class="lead">Dokumentasi momen rangkaian Goes to 70th Teknik Sipil ITS.</p>
  </div>
</section>
<section class="section section--flush">
  <div class="wrap">
    <ul class="albumgrid"><?php foreach ($albums as $x) :
        ?><li><?= $this->element('album_card', $x) ?></li><?php
                          endforeach; ?></ul>
  </div>
</section>
</main>
