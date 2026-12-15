<?php
/**
 * Halaman daftar agenda lengkap.
 * @var \App\View\AppView $this
 * @var list<\Agenda\Model\Entity\Agenda> $agendas
 * @var array<int, string> $states
 * @var array<string, string> $labels
 * @var string $filter
 * @var array<string, string> $filters
 * @var array<string, int> $counts
 * @var \Agenda\Model\Entity\Agenda|null $nextAgenda
 * @var list<\Agenda\Model\Entity\Agenda> $all
 * @var array{total:int, done:int, live:int, upcoming:int, percent:int, peak:?\Agenda\Model\Entity\Agenda, daysToPeak:?int, first:?\Cake\I18n\Date, timePercent:int} $progress
 */
use App\Service\IdDate;
use App\Site;

$this->assign('title', 'Agenda · ' . Site::NAME);
$this->assign('description', 'Seluruh rangkaian agenda ' . Site::NAME . ': tanggal, waktu, lokasi, dan status, menuju Puncak Civil Reunion 20 November 2027.');
$this->assign('nav', 'agenda');
$groups = [];
foreach ($agendas as $a) {
    $groups[$a->starts_on->format('Y-m')][] = $a;
}
$months = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
?>
<main id="isi">
<section class="pagehead pagehead--agenda">
  <div class="wrap pagehead__grid">
    <div>
      <nav class="crumbs" aria-label="Jejak halaman"><a href="/">Beranda</a> / Agenda</nav>
      <h1 class="display h-mega">Rangkaian <em>Agenda</em> 70th</h1>
      <p class="lead">Delapan agenda sepanjang Februari–November 2027, satu perjalanan menuju Puncak Civil Reunion di Graha ITS. Pilih agenda untuk melihat rincian dan menyimpannya ke kalender.</p>
      <dl class="figures">
        <div><dt>Agenda</dt><dd class="num"><?= (int)$counts['semua'] ?></dd></div>
        <div><dt>Akan Datang</dt><dd class="num"><?= (int)$counts['mendatang'] ?></dd></div>
        <div><dt>Berlangsung</dt><dd class="num"><?= (int)$counts['berlangsung'] ?></dd></div>
        <div><dt>Selesai</dt><dd class="num"><?= (int)$counts['selesai'] ?></dd></div>
      </dl>
    </div>
<?php if ($nextAgenda) :
    $isLive = $states[$nextAgenda->id] === 'live';
    $nb = $nextAgenda->banner(); ?>
    <aside class="nextcard" aria-labelledby="judul-berikutnya">
      <img class="nextcard__img nextcard__img--<?= h($nextAgenda->focus()) ?>" src="<?= h($nb['small']) ?>" alt="" width="800" height="450" decoding="async">
      <p class="nextcard__eyebrow"><?= $this->Icon->agenda($nextAgenda->slug) ?><span id="judul-berikutnya"><?= $isLive ? 'Sedang berlangsung' : 'Agenda berikutnya' ?></span></p>
      <p class="nextcard__title"><?= h($nextAgenda->title) ?></p>
      <p class="nextcard__meta"><?= $this->Icon->i('calendar') ?><?= h(IdDate::weekday($nextAgenda->starts_on)) ?>, <?= h(IdDate::long($nextAgenda->starts_on)) ?></p>
      <p class="nextcard__meta"><?= $this->Icon->i('pin') ?><?= h($nextAgenda->venue) ?></p>
    <?php if (!$isLive) : ?>
      <div class="cdmini" data-countdown="<?= h($nextAgenda->starts_on->format('Y-m-d')) ?>T00:00:00+07:00" role="timer" aria-label="Hitung mundur menuju <?= h($nextAgenda->title) ?>">
        <span><b data-d><?= IdDate::daysUntil($nextAgenda->starts_on) ?></b>hari</span><span><b data-h>00</b>jam</span><span><b data-m>00</b>menit</span><span><b data-s>00</b>detik</span>
      </div>
    <?php endif; ?>
      <p class="btn-row"><a class="btn btn--light" href="/agenda/<?= h($nextAgenda->slug) ?>">Lihat rincian</a><?= $isLive ? '' : '<a class="btn btn--ghost" href="/agenda/' . h($nextAgenda->slug) . '/kalender.ics" download>Simpan ke kalender</a>' ?></p>
    </aside>
<?php endif; ?>
  </div>
</section>

<section class="section section--ivory section--flush" aria-labelledby="judul-daftar">
  <div class="wrap">
    <?= $this->element('Agenda.progress', ['agendas' => $all, 'states' => $states, 'progress' => $progress, 'uid' => 'agenda']) ?>
    <div class="listhead">
      <h2 class="display h-lg" id="judul-daftar"><?= $filter === 'selesai' ? 'Riwayat agenda' : 'Jadwal &amp; riwayat agenda' ?></h2>
      <nav class="tabs" aria-label="Saring agenda">
<?php foreach ($filters as $key => $text) :
    $href = $key !== 'semua' ? '/agenda?tampil=' . $key : '/agenda';
    $cur = $key === $filter ? ' aria-current="page"' : ''; ?>
        <a href="<?= h($href) ?>"<?= $cur ?>><?= h($text) ?> <span class="tabs__n"><?= (int)$counts[$key] ?></span></a>
<?php endforeach; ?>
      </nav>
    </div>
<?php if ($agendas === []) : ?>
    <div class="empty"><?= $this->Icon->i('calendar') ?><p><strong><?= $filter === 'selesai' ? 'Belum ada agenda yang selesai.' : ($filter === 'berlangsung' ? 'Tidak ada agenda yang sedang berlangsung hari ini.' : 'Belum ada agenda pada pilihan ini.') ?></strong><br>Riwayat terisi otomatis setelah tanggal agenda lewat. Lihat <a href="/agenda">seluruh agenda</a>.</p></div>
<?php else : ?>
    <div class="tl-months">
    <?php foreach ($groups as $ym => $items) :
        [$yy, $mm] = explode('-', (string)$ym); ?>
      <section class="tl-month" aria-labelledby="bln-<?= h((string)$ym) ?>">
        <h3 class="tl-month__head" id="bln-<?= h((string)$ym) ?>"><span><?= h($months[(int)$mm]) ?></span> <?= h($yy) ?></h3>
        <ol class="tl tl--page">
        <?php foreach ($items as $a) : ?>
            <?= $this->element('Agenda.agenda_item', ['a' => $a, 'state' => $states[$a->id], 'label' => $labels[$states[$a->id]], 'ics' => true, 'hl' => 'h4', 'thumb' => true]) ?>
        <?php endforeach; ?>
        </ol>
      </section>
    <?php endforeach; ?>
    </div>
<?php endif; ?>
    <p class="note"><?= $this->Icon->i('info') ?>Waktu, lokasi, biaya, dan pendaftaran tiap agenda diumumkan bertahap oleh panitia di halaman ini dan kanal resmi @civilits70.</p>
  </div>
</section>
</main>
