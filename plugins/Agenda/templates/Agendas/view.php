<?php
/**
 * @var \App\View\AppView $this
 * @var \Agenda\Model\Entity\Agenda $agenda
 * @var list<\Agenda\Model\Entity\Agenda> $all
 * @var array<int, string> $states
 * @var array<string, string> $labels
 * @var string $state
 * @var \Agenda\Model\Entity\Agenda|null $prev
 * @var \Agenda\Model\Entity\Agenda|null $next
 * @var array{total:int, done:int, live:int, upcoming:int, percent:int, peak:?\Agenda\Model\Entity\Agenda, daysToPeak:?int, first:?\Cake\I18n\Date, timePercent:int} $progress
 * @var int $position
 */
use Agenda\Service\AgendaTimeline;
use App\Service\IdDate;
use App\Service\Publikasi;
use App\Site;

$this->assign('title', $agenda->title . ' · Agenda ' . sprintf('%02d', $agenda->seq) . ' · ' . Site::NAME);
$this->assign('description', $agenda->title . ', ' . IdDate::long($agenda->starts_on) . '. Bagian dari rangkaian ' . Site::NAME . '.');
$this->assign('nav', 'agenda');
$this->assign('bodyClass', 'head-dark');
$wa = 'https://wa.me/' . Site::WA_NUMBER . '?text=' . rawurlencode('Halo Admin 70th Teknik Sipil ITS, saya ingin bertanya tentang ' . $agenda->title . '.');
$time = trim((string)($agenda->time_text ?? ''));
$done = $state === 'done';
$live = $state === 'live';
$bn = $agenda->banner();
$this->assign('ogImage', Site::url() . $bn['og']);
$dateText = IdDate::weekday($agenda->starts_on) . ', ' . IdDate::long($agenda->starts_on) . ($agenda->isMultiDay() ? ' – ' . IdDate::weekday($agenda->lastDay()) . ', ' . IdDate::long($agenda->lastDay()) : '');
$badge = AgendaTimeline::BADGE[$state] ?? null;
?>
<main id="isi">
<section class="evhead evhead--banner" data-state="<?= h($state) ?>">
  <img class="evhead__media evhead__media--<?= h($agenda->focus()) ?>" src="<?= h($bn['src']) ?>" srcset="<?= h($bn['small']) ?> 800w, <?= h($bn['src']) ?> 1920w" sizes="100vw" alt="<?= h($agenda->banner_alt ?: '') ?>" width="1920" height="1080" fetchpriority="high" decoding="async">
  <div class="evhead__shade" aria-hidden="true"></div>
  <p class="evhead__seq" aria-hidden="true"><?= sprintf('%02d', $agenda->seq) ?></p>
  <div class="wrap evhead__grid">
    <div>
      <nav class="crumbs crumbs--light" aria-label="Jejak halaman"><a href="/">Beranda</a> / <a href="/agenda">Agenda</a> / <?= sprintf('%02d', $agenda->seq) ?></nav>
      <p class="evhead__badge"><span class="evhead__ico"><?= $this->Icon->agenda($agenda->slug) ?></span>Agenda <?= sprintf('%02d', $agenda->seq) ?> dari <?= count($all) ?><span class="chip chip--<?= h($state) ?>"><?= $live ? '<span class="pulse" aria-hidden="true"></span>' : '' ?><?= h($labels[$state] ?? '') ?></span><?= $badge ? '<span class="chip chip--badge">' . h($badge) . '</span>' : '' ?></p>
      <h1 class="display evhead__title"><?= h($agenda->title) ?></h1>
<?php if ($agenda->note) :
    ?>      <p class="evhead__lead"><?= h($agenda->note) ?></p>
<?php endif; ?>
      <p class="btn-row">
<?php if (!$done && !$live) :
    ?><a class="btn btn--light" href="/agenda/<?= h($agenda->slug) ?>/kalender.ics" download>Simpan ke kalender</a><?php
endif; ?>
        <a class="btn btn--ghost" href="<?= h($wa) ?>" rel="noopener">Tanya panitia via WhatsApp</a></p>
    </div>
    <div class="evcard">
<?php if ($done) : ?>
      <p class="evcard__done"><?= $this->Icon->i('check') ?>Agenda ini telah terlaksana. Kabar &amp; foto ada di bagian bawah halaman bila sudah diterbitkan panitia.</p>
<?php elseif ($live) : ?>
      <p class="evcard__live"><span class="pulse" aria-hidden="true"></span>Agenda ini sedang berlangsung<?= $agenda->isMultiDay() ? ' hingga ' . h(IdDate::long($agenda->lastDay())) : ' hari ini' ?>.</p>
<?php else : ?>
      <p class="evcard__label">Menuju <?= h(explode(' · ', $agenda->title)[0]) ?></p>
      <div class="countdown countdown--card" data-countdown="<?= h($agenda->starts_on->format('Y-m-d')) ?>T00:00:00+07:00" role="timer" aria-label="Hitung mundur menuju <?= h($agenda->title) ?>">
        <div class="countdown__item"><span class="countdown__num" data-d><?= IdDate::daysUntil($agenda->starts_on) ?></span><span class="countdown__unit">Hari</span></div>
        <div class="countdown__item"><span class="countdown__num" data-h>00</span><span class="countdown__unit">Jam</span></div>
        <div class="countdown__item"><span class="countdown__num" data-m>00</span><span class="countdown__unit">Menit</span></div>
        <div class="countdown__item"><span class="countdown__num" data-s>00</span><span class="countdown__unit">Detik</span></div>
      </div>
<?php endif; ?>
      <dl class="facts">
        <div><dt><?= $this->Icon->i('calendar') ?>Tanggal</dt><dd><?= h($dateText) ?></dd></div>
        <div><dt><?= $this->Icon->i('clock') ?>Waktu</dt><dd><?= $time !== '' ? h($time) : ($done ? '–' : 'Diumumkan panitia') ?></dd></div>
        <div><dt><?= $this->Icon->i('pin') ?>Lokasi</dt><dd><?= h($agenda->venue) ?></dd></div>
        <div><dt><?= $this->Icon->i('ticket') ?>Pendaftaran</dt><dd><?= $done || $live ? 'Ditutup' : 'Informasi &amp; pendaftaran segera dibuka' ?></dd></div>
      </dl>
    </div>
  </div>
</section>

<section class="section section--tight section--progress" aria-label="Posisi agenda dalam rangkaian">
  <div class="wrap">
    <?= $this->element('Agenda.progress', ['agendas' => $all, 'states' => $states, 'progress' => $progress, 'current' => (string)$agenda->id, 'uid' => 'rincian']) ?>
  </div>
</section>
<section class="section section--tight">
  <div class="wrap layout">
    <article class="prose">
      <p class="eyebrow">Tentang agenda</p>
      <h2 class="display h-lg"><?= h(explode(' · ', $agenda->title)[0]) ?></h2>
<?php if ($agenda->body) : ?>
      <?php foreach (preg_split('/\R{2,}/', trim($agenda->body)) ?: [] as $para) :
            ?><p><?= nl2br(h($para)) ?></p><?php
      endforeach; ?>
<?php elseif ($done) : ?>
      <p>Agenda ini telah terlaksana sebagai bagian dari rangkaian <strong><?= h(Site::NAME) ?></strong> bertema <em><?= h(Site::TAGLINE) ?></em>, menuju Puncak Civil Reunion pada 20 November 2027 di Graha ITS. Dokumentasi akan ditampilkan di halaman ini bila diterbitkan panitia.</p>
<?php else : ?>
      <p>Agenda ini merupakan bagian dari rangkaian <strong><?= h(Site::NAME) ?></strong> bertema <em><?= h(Site::TAGLINE) ?></em>, menuju Puncak Civil Reunion pada 20 November 2027 di Graha ITS. Rincian acara, biaya, dan pendaftaran akan diumumkan di halaman ini serta kanal resmi panitia.</p>
<?php endif; ?>
<?php if (!$done) : ?>
      <div class="steps">
        <h3>Cara mengikuti</h3>
        <ol>
          <li><span><strong>Simpan tanggalnya.</strong> Unduh berkas kalender agar tidak terlewat.</span></li>
          <li><span><strong>Pantau pengumuman.</strong> Rincian dan pendaftaran diumumkan di halaman ini serta Instagram, TikTok, dan YouTube @civilits70.</span></li>
          <li><span><strong>Tanyakan langsung.</strong> Hubungi <?= h(Site::WA_NAME) ?> via WhatsApp <?= h(Site::WA_DISPLAY) ?> pada jam kerja, <?= h(Site::WA_HOURS) ?>.</span></li>
        </ol>
      </div>
<?php endif; ?>
      <nav class="pager" aria-label="Agenda lain">
<?php if ($prev) :
    ?><a href="/agenda/<?= h($prev->slug) ?>"><small><?= $this->Icon->i('arrow-left') ?>Sebelumnya</small><b><?= h($prev->title) ?></b></a><?php
endif; ?>
<?php if ($next) :
    ?><a class="pager__next" href="/agenda/<?= h($next->slug) ?>"><small>Berikutnya<?= $this->Icon->i('arrow-right') ?></small><b><?= h($next->title) ?></b></a><?php
endif; ?>
      </nav>
    </article>
    <aside class="aside" aria-label="Informasi pendukung">
      <div class="panel"><h2>Rangkaian 70th</h2><ol class="stations">
<?php foreach ($all as $x) : ?>
        <li data-state="<?= h($states[$x->id] ?? 'soon') ?>"<?= $x->id === $agenda->id ? ' aria-current="step"' : '' ?>><a href="/agenda/<?= h($x->slug) ?>"><?= h(explode(' · ', $x->title)[0]) ?></a><small><?= h(IdDate::long($x->starts_on)) ?></small></li>
<?php endforeach; ?>
      </ol><p class="panel__more"><a href="/agenda">Semua agenda</a></p></div>
      <div class="panel"><h2>Narahubung panitia</h2>
        <ul class="contacts">
          <li><?= $this->Icon->i('chat') ?><a href="<?= h($wa) ?>" rel="noopener">WhatsApp <?= h(Site::WA_NAME) ?> · <?= h(Site::WA_DISPLAY) ?></a><small><?= h(Site::WA_HOURS) ?></small></li>
          <li><?= $this->Icon->i('mail') ?><a href="mailto:<?= h(Site::EMAIL) ?>"><?= h(Site::EMAIL) ?></a></li>
        </ul></div>
    </aside>
  </div>
</section>
<?php
$pub = new Publikasi();
$news = $pub->latestNews(3, $agenda->slug);
$albums = $pub->albums(3, $agenda->slug);
if ($news !== [] || $albums !== []) : ?>
<section class="section section--ivory" aria-labelledby="judul-kabar-agenda">
  <div class="wrap">
    <h2 class="display h-lg" id="judul-kabar-agenda">Kabar &amp; foto <?= h(explode(' · ', $agenda->title)[0]) ?></h2>
    <?php if ($news) :
        ?><ul class="newsgrid"><?php foreach ($news as $p) :
    ?><li><?= $this->element('news_card', ['p' => $p]) ?></li><?php
        endforeach; ?></ul><?php
    endif; ?>
    <?php if ($albums) :
        ?><ul class="albumgrid albumgrid--home"><?php foreach ($albums as $x) :
    ?><li><?= $this->element('album_card', $x) ?></li><?php
        endforeach; ?></ul><?php
    endif; ?>
  </div>
</section>
<?php endif; ?>
<?= $this->cell('Sponsorship.Showcase', ['agenda', $agenda->slug]) ?>
<?php if (!$done) : ?>
<section class="cta on-dark" aria-labelledby="judul-sponsor">
  <img class="cta__img" src="/photo/departemen.webp" alt="" width="1600" height="900" loading="lazy" decoding="async" data-parallax="0.1">
  <div class="wrap"><div class="cta__inner">
    <p class="eyebrow eyebrow--light" data-reveal>Kemitraan</p>
    <h2 class="display h-xl" id="judul-sponsor" data-split>Hadir bersama <?= h(explode(' · ', $agenda->title)[0]) ?></h2>
    <p data-reveal>Logo mitra tampil di halaman agenda, materi acara, dan kanal resmi panitia sesuai paket sponsorship.</p>
    <a class="btn btn--light" href="/sponsorship" data-reveal>Lihat paket sponsorship</a>
  </div></div>
</section>
<?php endif; ?>
</main>
