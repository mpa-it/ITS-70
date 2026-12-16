<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\NewsPost $post
 * @var list<\App\Model\Entity\NewsPost> $more
 * @var \Cake\Datasource\EntityInterface|null $agenda
 */
use App\Service\IdDate;
use App\Site;

$this->assign('title', $post->title . ' · Berita · ' . Site::NAME);
$this->assign('description', $post->summary(160));
$this->assign('nav', 'berita');
if ($post->cover_file) {
    $this->assign('ogImage', Site::url() . '/uploads/berita/' . $post->cover_file);
}
$url = Site::url() . '/berita/' . $post->slug;
$wa = 'https://wa.me/?text=' . rawurlencode($post->title . ' — ' . $url);
?>
<main id="isi">
<article class="post">
  <header class="post__head">
    <div class="wrap wrap--narrow">
      <nav class="crumbs" aria-label="Jejak halaman"><a href="/">Beranda</a> / <a href="/berita">Berita</a></nav>
      <h1 class="display post__title"><?= h($post->title) ?></h1>
      <p class="newsmeta"><time datetime="<?= h((string)$post->published_at?->format('c')) ?>"><?= $post->published_at ? h(IdDate::weekday($post->published_at->setTimezone('Asia/Jakarta')) . ', ' . IdDate::long($post->published_at->setTimezone('Asia/Jakarta'))) : '' ?></time> · Panitia 70th Teknik Sipil ITS · <?= $post->readingMinutes() ?> menit baca</p>
    </div>
  </header>
<?php if ($post->cover_file) : ?>
  <figure class="post__cover wrap"><img src="/uploads/berita/<?= h($post->cover_file) ?>" alt="<?= h($post->cover_alt ?? '') ?>" width="1600" height="900" decoding="async"><?= $post->cover_alt ? '<figcaption>' . h($post->cover_alt) . '</figcaption>' : '' ?></figure>
<?php endif; ?>
  <div class="wrap wrap--narrow post__body prose">
<?php if ($post->excerpt) :
    ?>    <p class="post__lead"><?= h($post->excerpt) ?></p>
<?php endif; ?>
<?php foreach (preg_split('/\R{2,}/', trim((string)$post->body)) ?: [] as $para) : ?>
    <p><?= nl2br(h($para)) ?></p>
<?php endforeach; ?>
<?php if ($agenda) : ?>
    <a class="post__agenda" href="/agenda/<?= h((string)$agenda->get('slug')) ?>"><?= $this->Icon->agenda((string)$agenda->get('slug')) ?><span><small>Agenda terkait</small><strong><?= h((string)$agenda->get('title')) ?></strong><?= h(IdDate::long($agenda->get('starts_on'))) ?></span><?= $this->Icon->i('arrow-right') ?></a>
<?php endif; ?>
    <p class="post__share"><a class="btn btn--outline" href="<?= h($wa) ?>" rel="noopener"><?= $this->Icon->i('chat') ?>Bagikan via WhatsApp</a><a class="btn btn--outline" href="/berita">Semua berita</a></p>
  </div>
</article>
<?php if ($more !== []) : ?>
<section class="section section--ivory" aria-labelledby="judul-lain">
  <div class="wrap">
    <h2 class="display h-lg" id="judul-lain">Kabar lainnya</h2>
    <ul class="newsgrid"><?php foreach ($more as $p) :
        ?><li><?= $this->element('news_card', ['p' => $p]) ?></li><?php
                         endforeach; ?></ul>
  </div>
</section>
<?php endif; ?>
</main>
