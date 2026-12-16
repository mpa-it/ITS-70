<?php
/**
 * @var \App\View\AppView $this
 * @var list<\Agenda\Model\Entity\Agenda> $agendas
 * @var array<int, string> $states
 * @var array<string, string> $labels
 * @var array<string, string> $badges
 * @var array{total:int, done:int, live:int, upcoming:int, percent:int, peak:?\Agenda\Model\Entity\Agenda, daysToPeak:?int, first:?\Cake\I18n\Date, timePercent:int} $progress
 */
use App\Service\IdDate;

$this->assign('title', 'Agenda');
$incomplete = 0;
foreach ($agendas as $a) {
    if ($a->published && (trim((string)$a->time_text) === '' || $a->venue === 'Diumumkan panitia' || trim((string)$a->body) === '')) {
        $incomplete++;
    }
}
?>
<header class="ph"><div><p class="ph__crumb">Acara</p><h1>Agenda</h1>
<p class="ph__sub">Slug dan nomor urut tetap (alamat publik &amp; tautan lama tidak berubah). Status Akan Datang / Sedang Berlangsung / Selesai dihitung otomatis dari tanggal mulai &amp; selesai (WIB). Agenda dapat disembunyikan, bukan dihapus permanen.</p></div>
<div class="ph__actions"><a class="btn btn--ghost" href="/agenda" rel="noopener"><?= $this->Icon->i('external') ?>Lihat halaman Agenda</a></div></header>
<div class="stats">
  <div class="stat"><span class="stat__top">Selesai<span class="stat__ico"><?= $this->Icon->i('check') ?></span></span><span class="stat__num"><?= $progress['done'] ?></span><span class="stat__note">dari <?= $progress['total'] ?> agenda terbit</span></div>
  <div class="stat"><span class="stat__top">Sedang berlangsung<span class="stat__ico"><?= $this->Icon->i('sparkle') ?></span></span><span class="stat__num"><?= $progress['live'] ?></span><span class="stat__note">hari ini (WIB)</span></div>
  <div class="stat"><span class="stat__top">Akan datang<span class="stat__ico"><?= $this->Icon->i('calendar') ?></span></span><span class="stat__num"><?= $progress['upcoming'] ?></span><span class="stat__note">termasuk puncak acara</span></div>
  <div class="stat stat--gold"><span class="stat__top">Menuju puncak<span class="stat__ico"><?= $this->Icon->i('layers') ?></span></span><span class="stat__num"><?= $progress['daysToPeak'] !== null ? max(0, $progress['daysToPeak']) : '–' ?></span><span class="stat__note">hari · kemajuan rangkaian <?= $progress['percent'] ?>%</span></div>
</div>
<?php if ($incomplete > 0) : ?>
<div class="flash flash--info" role="status"><?= $incomplete ?> agenda terbit belum lengkap (waktu, lokasi, atau uraian). Pengunjung melihat "Diumumkan panitia" sampai data diisi.</div>
<?php endif; ?>
<div class="card card--flush"><div class="tablewrap" tabindex="0" role="region" aria-label="Tabel data (geser ke samping bila perlu)"><table>
  <thead><tr><th>No</th><th>Banner</th><th>Agenda</th><th>Tanggal &amp; waktu</th><th>Lokasi</th><th>Kelengkapan</th><th>Status</th><th><span class="visually-hidden">Aksi</span></th></tr></thead>
  <tbody>
<?php foreach ($agendas as $a) :
    $miss = [];
    if (trim((string)$a->time_text) === '') {
        $miss[] = 'waktu';
    }
    if ($a->venue === 'Diumumkan panitia') {
        $miss[] = 'lokasi';
    }
    if (trim((string)$a->body) === '') {
        $miss[] = 'uraian';
    }
    $st = $a->published ? ($states[$a->id] ?? 'soon') : null; ?>
    <tr>
      <td class="num-cell"><?= sprintf('%02d', $a->seq) ?></td>
      <td><?php $bn = $a->banner(); ?><img class="banner-thumb" src="<?= h($bn['small']) ?>" alt="" width="96" height="54" loading="lazy"><span class="cell-sub"><?= $bn['custom'] ? 'Unggahan' : 'Bawaan' ?></span></td>
      <td class="cell-title"><a href="/admin/agenda/<?= (int)$a->id ?>/ubah"><?= h($a->title) ?></a><span class="cell-sub">/agenda/<?= h($a->slug) ?></span></td>
      <td class="nowrap"><?= h(IdDate::long($a->starts_on)) ?><?= $a->isMultiDay() ? ' – ' . h(IdDate::long($a->lastDay())) : '' ?><span class="cell-sub"><?= h(IdDate::weekday($a->starts_on)) ?> · <?= $a->time_text ? h($a->time_text) : 'waktu belum diisi' ?></span></td>
      <td><?= h($a->venue) ?></td>
      <td><?= $miss ? '<span class="st st--review">Kurang ' . h(implode(', ', $miss)) . '</span>' : '<span class="st st--published">Lengkap</span>' ?></td>
      <td><?= $st ? '<span class="chip chip--' . h($st) . '">' . h($labels[$st] ?? $st) . '</span>' . (isset($badges[$st]) ? '<span class="cell-sub">' . h($badges[$st]) . '</span>' : '') : '<span class="st st--todo">Tidak terbit</span>' ?></td>
      <td class="rowact"><a class="btn btn--ghost btn--sm" href="/admin/agenda/<?= (int)$a->id ?>/ubah">Ubah</a>
        <?php if ($a->published) :
            ?><a href="/agenda/<?= h($a->slug) ?>" rel="noopener">Lihat</a><?php
        endif; ?>
        <?= $this->Form->create(null, ['url' => '/admin/agenda/' . (int)$a->id . '/hapus', 'data-confirm' => 'Sembunyikan agenda "' . $a->title . '"? Halaman agenda tidak lagi tampil di situs.']) ?><button class="linkbtn linkbtn--danger" type="submit">Sembunyikan</button><?= $this->Form->end() ?></td>
    </tr>
<?php endforeach; ?>
  </tbody>
</table></div></div>
