<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\User $user
 * @var bool $mgr
 * @var bool $sa
 * @var \Cake\I18n\Date $today
 * @var array<string, int> $kpi
 * @var list<array{0:string,1:string,2:string,3:string}> $todo
 * @var list<\Konten\Model\Entity\ContentItem> $upcoming
 * @var \Agenda\Model\Entity\Agenda|null $nextAgenda
 * @var list<array{m:\Cake\I18n\Date, pub:int, post:int, all:int}> $chart
 * @var list<\Cake\Datasource\EntityInterface> $activity
 * @var array<string, string> $statuses
 */
use App\Service\IdDate;

$this->assign('title', 'Dashboard');
$hour = (int)\App\Service\Clock::now()->setTimezone('Asia/Jakarta')->format('G');
$greet = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 18 ? 'Selamat sore' : 'Selamat malam'));
$max = max(1, ...array_map(static fn(array $c): int => $c['all'], $chart ?: [['all' => 1]]));
$short = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
?>
<section class="hello">
  <div><p class="tag">Ringkasan · <?= h(IdDate::weekday($today)) ?>, <?= h(IdDate::long($today)) ?></p><h1><?= h($greet) ?>, <?= h($user->name) ?></h1>
  <p><?= $nextAgenda ? 'Agenda berikutnya: <strong>' . h($nextAgenda->title) . '</strong> · ' . h(IdDate::long($nextAgenda->starts_on)) : 'Tidak ada agenda mendatang.' ?></p></div>
<?php if ($nextAgenda) : ?>
  <div class="hello__cd" aria-label="Hitung mundur"><span title="Menuju agenda berikutnya: <?= h($nextAgenda->title) ?>"><b><?= IdDate::daysUntil($nextAgenda->starts_on) ?></b>hari ke agenda</span><span title="Menuju puncak acara 20 November 2027"><b><?= IdDate::daysUntil(new \Cake\I18n\Date('2027-11-20')) ?></b>hari ke puncak</span></div>
<?php endif; ?>
</section>

<div class="stats">
<?php if ($mgr) : ?>
  <a class="stat stat--gold" href="/admin/sponsor"><span class="stat__top">Calon sponsor baru<span class="stat__ico"><?= $this->Icon->i('handshake') ?></span></span><span class="stat__num"><?= (int)$kpi['leads'] ?></span><span class="stat__note">dari <?= (int)$kpi['leadsAll'] ?> calon sponsor</span></a>
<?php endif; ?>
  <a class="stat" href="/admin/konten"><span class="stat__top">Konten 7 hari ke depan<span class="stat__ico"><?= $this->Icon->i('calendar') ?></span></span><span class="stat__num"><?= (int)$kpi['week'] ?></span><span class="stat__note">jadwal unggahan</span></a>
  <a class="stat<?= $kpi['overdue'] > 0 ? ' stat--warn' : '' ?>" href="/admin/konten?tampil=daftar&amp;lewat=1"><span class="stat__top">Konten lewat tanggal<span class="stat__ico"><?= $this->Icon->i('alert') ?></span></span><span class="stat__num"><?= (int)$kpi['overdue'] ?></span><span class="stat__note">belum terbit / ditunda</span></a>
  <a class="stat stat--ok" href="/admin/konten?tampil=daftar&amp;status=published"><span class="stat__top">Konten terbit<span class="stat__ico"><?= $this->Icon->i('check') ?></span></span><span class="stat__num"><?= (int)$kpi['published'] ?></span><span class="stat__note">dari <?= (int)$kpi['total'] ?> konten (<?= $kpi['total'] > 0 ? (int)round($kpi['published'] * 100 / $kpi['total']) : 0 ?>%)</span></a>
<?php if (!$mgr) : ?>
  <a class="stat" href="/identitas-logo" rel="noopener"><span class="stat__top">Identitas logo<span class="stat__ico"><?= $this->Icon->i('sparkle') ?></span></span><span class="stat__num">4</span><span class="stat__note">varian resmi di situs</span></a>
<?php endif; ?>
</div>

<div class="dgrid">
  <div>
    <div class="card">
      <div class="card__head"><h2>Perlu tindakan</h2><p><?= count($todo) ?> hal</p></div>
<?php if ($todo === []) : ?>
      <ul class="todo"><li><span class="todo__ico todo__ico--ok"><?= $this->Icon->i('check') ?></span><span class="todo__body"><b>Semua beres</b><span>Tidak ada hal mendesak saat ini.</span></span></li></ul>
<?php else : ?>
      <ul class="todo">
    <?php foreach ($todo as [$icon, $title, $desc, $href]) : ?>
        <li><span class="todo__ico<?= $icon === 'info' || $icon === 'calendar' || $icon === 'users' || $icon === 'file' ? ' todo__ico--info' : '' ?>"><?= $this->Icon->i($icon) ?></span><span class="todo__body"><b><?= h($title) ?></b><span><?= h($desc) ?></span></span><a class="btn btn--ghost btn--sm" href="<?= h($href) ?>">Buka</a></li>
    <?php endforeach; ?>
      </ul>
<?php endif; ?>
    </div>

    <div class="card">
      <div class="card__head"><h2>Sebaran konten per bulan</h2><p><span class="dot dot--published"></span> terbit · <span class="dot dot--draft"></span> lainnya · <span class="dot dot--postponed"></span> ditunda</p></div>
<?php if ($chart === []) : ?>
      <p class="muted">Belum ada konten.</p>
<?php else : ?>
      <div class="bars" role="img" aria-label="Grafik jumlah konten per bulan">
    <?php foreach ($chart as $c) :
        $rest = $c['all'] - $c['pub'] - $c['post'];
        $hPub = (int)round($c['pub'] * 100 / $max);
        $hRest = (int)round($rest * 100 / $max);
        $hPost = (int)round($c['post'] * 100 / $max); ?>
        <div class="bars__col"><div class="bars__stack"><i class="b-pub hb-<?= $hPub ?>"></i><i class="b-rest hb-<?= $hRest ?>"></i><i class="b-post hb-<?= $hPost ?>"></i></div><span><span class="bars__n"><?= (int)$c['all'] ?></span><br><span class="bars__lbl"><?= h($short[(int)$c['m']->format('n')]) ?> <?= h($c['m']->format('y')) ?></span></span></div>
    <?php endforeach; ?>
      </div>
      <div class="visually-hidden"><table><caption>Konten per bulan</caption><thead><tr><th>Bulan</th><th>Total</th><th>Terbit</th><th>Ditunda</th></tr></thead><tbody>
    <?php foreach ($chart as $c) :
        ?><tr><td><?= h($short[(int)$c['m']->format('n')] . ' ' . $c['m']->format('Y')) ?></td><td><?= (int)$c['all'] ?></td><td><?= (int)$c['pub'] ?></td><td><?= (int)$c['post'] ?></td></tr><?php
    endforeach; ?></tbody></table></div>
<?php endif; ?>
    </div>
  </div>

  <div>
    <div class="card">
      <div class="card__head"><h2>Konten 7 hari ke depan</h2><p><a href="/admin/konten">Kalender</a></p></div>
<?php if ($upcoming === []) : ?>
      <p class="muted">Tidak ada jadwal unggahan dalam 7 hari ke depan.</p>
<?php else : ?>
      <ul class="todo">
    <?php foreach ($upcoming as $i) : ?>
        <li><span class="todo__ico todo__ico--info"><?= h($i->scheduled_on->format('j')) ?></span><span class="todo__body"><b><a href="/admin/konten/<?= (int)$i->id ?>/ubah"><?= h($i->title) ?></a></b><span><?= h(IdDate::weekday($i->scheduled_on)) ?> · <?= h(implode(', ', $i->channelList()) ?: '–') ?></span></span><span class="st st--<?= h($i->status) ?>"><?= h($statuses[$i->status] ?? $i->status) ?></span></li>
    <?php endforeach; ?>
      </ul>
<?php endif; ?>
    </div>

    <div class="card">
      <div class="card__head"><h2>Pintasan</h2></div>
      <ul class="quick">
<?php if ($mgr) : ?>
        <li><a href="/admin/konten/baru"><?= $this->Icon->i('plus') ?>Tambah konten</a></li>
        <li><a href="/admin/agenda"><?= $this->Icon->i('calendar') ?>Ubah agenda</a></li>
        <li><a href="/admin/sponsor"><?= $this->Icon->i('handshake') ?>Calon sponsor</a></li>
        <li><a href="/admin/konten/ekspor"><?= $this->Icon->i('download') ?>Ekspor konten</a></li>
<?php else : ?>
        <li><a href="/admin/konten"><?= $this->Icon->i('layers') ?>Kalender konten</a></li>
        <li><a href="/admin/konten/ekspor"><?= $this->Icon->i('download') ?>Ekspor konten</a></li>
<?php endif; ?>
        <li><a href="/" rel="noopener"><?= $this->Icon->i('external') ?>Lihat situs</a></li>
        <li><a href="/admin/akun"><?= $this->Icon->i('key') ?>Akun saya</a></li>
      </ul>
    </div>

<?php if ($sa) : ?>
    <div class="card">
      <div class="card__head"><h2>Aktivitas terbaru</h2><p><a href="/admin/audit">Audit log</a></p></div>
    <?php if ($activity === []) : ?>
      <p class="muted">Belum ada aktivitas.</p>
    <?php else : ?>
      <ul class="act">
        <?php foreach ($activity as $l) :
            $created = $l->get('created'); ?>
        <li><span><?= h(\App\Service\AuditLabels::label((string)$l->get('action'))) ?><time><?= $created ? h($created->setTimezone('Asia/Jakarta')->format('d-m-Y H:i')) . ' WIB' : '' ?></time></span></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
    </div>
<?php endif; ?>
  </div>
</div>
