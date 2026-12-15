<?php
/**
 * @var \App\View\AppView $this
 * @var list<\App\Model\Entity\NewsPost> $posts
 * @var int $page
 * @var int $pages
 * @var int $total
 */
use App\Service\IdDate;
use App\Site;

$this->assign('title', 'Berita · ' . Site::NAME);
$this->assign('description', 'Kabar terbaru rangkaian ' . Site::NAME . ': persiapan agenda, cerita alumni, dan pengumuman panitia.');
$this->assign('nav', 'berita');
$lead = $page === 1 ? array_shift($posts) : null;
$date = static fn($p): string => $p->published_at ? IdDate::long($p->published_at->setTimezone('Asia/Jakarta')) : '';
?>
<main id="isi">
<section class="pagehead">
  <div class="wrap">
    <nav class="crumbs" aria-label="Jejak halaman"><a href="/">Beranda</a> / Berita</nav>
    <h1 class="display h-mega">Kabar <em>70th</em></h1>
    <p class="lead">Persiapan agenda, cerita alumni, dan pengumuman resmi Panitia 70th Teknik Sipil ITS.</p>
  </div>
</section>
<section class="section section--flush">
  <div class="wrap">
<?php if ($lead) : ?>
    <article class="newslead">
      <a class="newslead__img" href="/berita/<?= h($lead->slug) ?>" tabindex="-1" aria-hidden="true"><?= $lead->cover_file ? '<img src="/uploads/berita/' . h($lead->cover_file) . '" alt="" width="1200" height="675" decoding="async">' : '<span class="newscard__ph">' . $this->Icon->i('file') . '</span>' ?></a>
      <div class="newslead__body">
        <p class="newsmeta"><time datetime="<?= h((string)$lead->published_at?->format('Y-m-d')) ?>"><?= h($date($lead)) ?></time> · <?= $lead->readingMinutes() ?> menit baca</p>
        <h2 class="newslead__title"><a href="/berita/<?= h($lead->slug) ?>"><?= h($lead->title) ?></a></h2>
        <p><?= h($lead->summary(260)) ?></p>
        <p><a class="link-arrow" href="/berita/<?= h($lead->slug) ?>">Baca selengkapnya<span class="visually-hidden">: <?= h($lead->title) ?></span></a></p>
      </div>
    </article>
<?php endif; ?>
<?php if ($posts !== []) : ?>
    <ul class="newsgrid">
    <?php foreach ($posts as $p) : ?>
      <li><?= $this->element('news_card', ['p' => $p]) ?></li>
    <?php endforeach; ?>
    </ul>
<?php endif; ?>
<?php if ($pages > 1) : ?>
    <nav class="pagin" aria-label="Halaman berita">
    <?php for ($i = 1; $i <= $pages; $i++) :
        ?><?= $i === $page ? '<span aria-current="page">' . $i . '</span>' : '<a href="/berita' . ($i > 1 ? '?hal=' . $i : '') . '">' . $i . '</a>' ?><?php
    endfor; ?>
    </nav>
<?php endif; ?>
  </div>
</section>
</main>
