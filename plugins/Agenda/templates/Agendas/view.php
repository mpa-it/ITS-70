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
<main id="isi">
<section class="page-hero">
  <p class="page-hero__sta" aria-hidden="true">Stasiun<b>0+<?= sprintf('%02d', $agenda->seq) ?></b></p>
  <div class="container">
    <nav class="crumbs" aria-label="Jejak halaman"><a href="/">Beranda</a> / <a href="/#agenda">Agenda</a> / <?= sprintf('%02d', $agenda->seq) ?></nav>
    <h1 class="display"><?= h($agenda->title) ?></h1>
    <p class="tag tag--light">Rangkaian <?= h(Site::NAME) ?> · <?= h(Site::TAGLINE) ?></p>
    <dl class="spec">
      <div><dt>Tanggal</dt><dd><?= h(IdDate::long($agenda->starts_on)) ?></dd></div>
      <div><dt>Lokasi</dt><dd><?= h($agenda->venue) ?></dd></div>
      <div><dt>Status</dt><dd>Informasi &amp; pendaftaran segera dibuka</dd></div>
    </dl>
  </div>
  <svg class="hero__arc" viewBox="0 0 1440 120" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="M0 120C380 14 960-26 1440 74V120Z"/></svg>
</section>
<section class="section section--tight">
  <div class="container layout">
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
<section class="sponsor on-dark" aria-labelledby="judul-sponsor">
  <div class="container"><div class="sponsor__inner">
    <p class="tag tag--light">Kemitraan</p>
    <h2 class="display" id="judul-sponsor">Sponsor <?= h($agenda->title) ?></h2>
    <p>Tumbuh bersama 70 tahun Teknik Sipil ITS.</p>
    <a class="btn btn--light" href="/sponsorship">Jadi Sponsor 70th</a>
  </div></div>
</section>
</main>
