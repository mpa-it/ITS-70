<?php
/**
 * @var \Cake\View\View $this
 * @var \Agenda\Model\Entity\Agenda $agenda
 * @var list<\Agenda\Model\Entity\Agenda> $all
 * @var \Agenda\Model\Entity\Agenda|null $prev
 * @var \Agenda\Model\Entity\Agenda|null $next
 */
use App\Service\IdDate;
use App\Site;

$this->assign('title', $agenda->title . ' · Agenda ' . sprintf('%02d', $agenda->seq) . ' · ' . Site::NAME);
$this->assign('description', $agenda->title . ', ' . IdDate::long($agenda->starts_on) . '. Bagian dari rangkaian ' . Site::NAME . '.');
$this->assign('nav', 'agenda');
$wa = 'https://wa.me/' . Site::WA_NUMBER . '?text=' . rawurlencode('Halo Admin 70th Teknik Sipil ITS, saya ingin bertanya tentang ' . $agenda->title . '.');
?>
<?php
$photos = ['halaman', 'civil', 'gerbang', 'departemen', 'ring'];
$photo = $photos[((int)$agenda->seq) % count($photos)];
?>
<main id="isi">
<section class="phero">
  <div class="phero__aurora" aria-hidden="true"></div>
  <p class="phero__big" aria-hidden="true" data-parallax="0.12"><?= sprintf('%02d', $agenda->seq) ?></p>
  <div class="wrap phero__grid">
    <div>
      <nav class="crumbs" aria-label="Jejak halaman"><a href="/">Beranda</a> / <a href="/#agenda">Agenda</a> / <?= sprintf('%02d', $agenda->seq) ?></nav>
      <h1 class="display" data-split><?= h($agenda->title) ?></h1>
      <p class="eyebrow phero__sub">Rangkaian <?= h(Site::NAME) ?> · <?= h(Site::TAGLINE) ?></p>
      <dl class="spec" data-stagger>
        <div data-reveal><dt>Tanggal</dt><dd><?= h(IdDate::long($agenda->starts_on)) ?></dd></div>
        <div data-reveal><dt>Waktu</dt><dd><?= trim((string)($agenda->time_text ?? '')) !== '' ? h($agenda->time_text) : 'Diumumkan panitia' ?></dd></div>
        <div data-reveal><dt>Lokasi</dt><dd><?= h($agenda->venue) ?></dd></div>
        <div data-reveal><dt>Status</dt><dd>Informasi &amp; pendaftaran segera dibuka</dd></div>
      </dl>
    </div>
    <div class="arch-wrap"><span class="arch-frame" aria-hidden="true" data-reveal="fade"></span><div class="arch" data-reveal="mask"><img src="/photo/<?= h($photo) ?>.webp" alt="" width="1600" height="900" decoding="async" data-parallax="0.06"></div></div>
  </div>
</section>
<section class="section section--tight">
  <div class="wrap layout">
    <article class="prose">
      <h2>Tentang agenda</h2>
<?php if ($agenda->note) :
    ?><p><?= h($agenda->note) ?></p><?php
endif; ?>
<?php if ($agenda->body) : ?>
      <?php foreach (preg_split('/\R{2,}/', trim($agenda->body)) ?: [] as $para) :
            ?><p><?= nl2br(h($para)) ?></p><?php
      endforeach; ?>
<?php else : ?>
      <p>Agenda ini merupakan bagian dari rangkaian <strong><?= h(Site::NAME) ?></strong> bertema <em><?= h(Site::TAGLINE) ?></em>, menuju Puncak Civil Reunion pada 20 November 2027 di Graha ITS. Rincian acara, biaya, dan pendaftaran akan diumumkan di halaman ini serta kanal resmi panitia.</p>
<?php endif; ?>
      <p class="btn-row"><a class="btn btn--primary" href="/agenda/<?= h($agenda->slug) ?>/kalender.ics" download>Simpan ke Kalender</a>
        <a class="btn btn--outline" href="<?= h($wa) ?>" rel="noopener">Tanya Panitia</a></p>
      <div class="pager">
<?php if ($prev) :
    ?><a href="/agenda/<?= h($prev->slug) ?>"><small>← Sebelumnya</small><b><?= h($prev->title) ?></b></a><?php
endif; ?>
<?php if ($next) :
    ?><a href="/agenda/<?= h($next->slug) ?>"><small>Berikutnya →</small><b><?= h($next->title) ?></b></a><?php
endif; ?>
      </div>
    </article>
    <aside class="aside" aria-label="Informasi pendukung">
      <div class="panel"><h2>Rangkaian 70th</h2><ol class="stations">
<?php foreach ($all as $x) : ?>
        <li<?= $x->id === $agenda->id ? ' aria-current="step"' : '' ?>><a href="/agenda/<?= h($x->slug) ?>"><?= h(explode(' · ', $x->title)[0]) ?></a><br><small><?= h(IdDate::long($x->starts_on)) ?></small></li>
<?php endforeach; ?>
      </ol></div>
      <div class="panel"><h2>Narahubung panitia</h2><p><?= h(Site::WA_NAME) ?><br><a href="https://wa.me/<?= h(Site::WA_NUMBER) ?>">WhatsApp <?= h(Site::WA_DISPLAY) ?></a><br><a href="mailto:<?= h(Site::EMAIL) ?>">Email panitia</a></p></div>
    </aside>
  </div>
</section>
<section class="cta on-dark" aria-labelledby="judul-sponsor">
  <img class="cta__img" src="/photo/departemen.webp" alt="" width="1600" height="900" loading="lazy" decoding="async" data-parallax="0.1">
  <div class="wrap"><div class="cta__inner">
    <p class="eyebrow eyebrow--light" data-reveal>Kemitraan</p>
    <h2 class="display h-xl" id="judul-sponsor" data-split>Sponsor <?= h($agenda->title) ?></h2>
    <p data-reveal>Tumbuh bersama 70 tahun Teknik Sipil ITS.</p>
    <a class="btn btn--light" href="/sponsorship" data-reveal>Jadi Sponsor 70th</a>
  </div></div>
</section>
</main>
