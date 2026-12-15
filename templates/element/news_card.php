<?php
/**
 * Kartu berita (daftar berita, beranda, agenda).
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\NewsPost $p
 */
use App\Service\IdDate;
?>
<article class="newscard">
  <a class="newscard__img" href="/berita/<?= h($p->slug) ?>" tabindex="-1" aria-hidden="true"><?= $p->cover_file ? '<img src="/uploads/berita/' . h(str_replace('.jpg', '-k.jpg', $p->cover_file)) . '" alt="" width="640" height="360" loading="lazy" decoding="async">' : '<span class="newscard__ph">' . $this->Icon->i('file') . '</span>' ?></a>
  <div class="newscard__body">
    <p class="newsmeta"><time datetime="<?= h((string)$p->published_at?->format('Y-m-d')) ?>"><?= $p->published_at ? h(IdDate::long($p->published_at->setTimezone('Asia/Jakarta'))) : '' ?></time></p>
    <h3 class="newscard__title"><a href="/berita/<?= h($p->slug) ?>"><?= h($p->title) ?></a></h3>
    <p class="newscard__sum"><?= h($p->summary(140)) ?></p>
  </div>
</article>
