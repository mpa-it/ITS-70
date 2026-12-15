<?php
/**
 * @var \App\View\AppView $this
 * @var list<\Agenda\Model\Entity\Agenda> $agendas
 * @var array<int, string> $states
 * @var array<string, string> $labels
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
<p class="ph__sub">Slug dan nomor urut tetap (alamat publik &amp; tautan lama tidak berubah). Status Selesai/Berikutnya dihitung otomatis dari tanggal. Agenda dapat disembunyikan, bukan dihapus permanen.</p></div>
<div class="ph__actions"><a class="btn btn--ghost" href="/agenda" rel="noopener"><?= $this->Icon->i('external') ?>Lihat halaman Agenda</a></div></header>
<?php if ($incomplete > 0) : ?>
<div class="flash flash--info" role="status"><?= $incomplete ?> agenda terbit belum lengkap (waktu, lokasi, atau uraian). Pengunjung melihat "Diumumkan panitia" sampai data diisi.</div>
<?php endif; ?>
<div class="card card--flush"><div class="tablewrap" tabindex="0" role="region" aria-label="Tabel data (geser ke samping bila perlu)"><table>
  <thead><tr><th>No</th><th>Agenda</th><th>Tanggal &amp; waktu</th><th>Lokasi</th><th>Kelengkapan</th><th>Status</th><th><span class="visually-hidden">Aksi</span></th></tr></thead>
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
      <td class="cell-title"><a href="/admin/agenda/<?= (int)$a->id ?>/ubah"><?= h($a->title) ?></a><span class="cell-sub">/agenda/<?= h($a->slug) ?></span></td>
      <td class="nowrap"><?= h(IdDate::long($a->starts_on)) ?><span class="cell-sub"><?= h(IdDate::weekday($a->starts_on)) ?> · <?= $a->time_text ? h($a->time_text) : 'waktu belum diisi' ?></span></td>
      <td><?= h($a->venue) ?></td>
      <td><?= $miss ? '<span class="st st--review">Kurang ' . h(implode(', ', $miss)) . '</span>' : '<span class="st st--published">Lengkap</span>' ?></td>
      <td><?= $st ? '<span class="chip chip--' . h($st) . '">' . h($labels[$st] ?? $st) . '</span>' : '<span class="st st--todo">Tidak terbit</span>' ?></td>
      <td class="rowact"><a class="btn btn--ghost btn--sm" href="/admin/agenda/<?= (int)$a->id ?>/ubah">Ubah</a>
        <?php if ($a->published) :
            ?><a href="/agenda/<?= h($a->slug) ?>" rel="noopener">Lihat</a><?php
        endif; ?>
        <?= $this->Form->create(null, ['url' => '/admin/agenda/' . (int)$a->id . '/hapus', 'data-confirm' => 'Sembunyikan agenda "' . $a->title . '"? Halaman agenda tidak lagi tampil di situs.']) ?><button class="linkbtn linkbtn--danger" type="submit">Sembunyikan</button><?= $this->Form->end() ?></td>
    </tr>
<?php endforeach; ?>
  </tbody>
</table></div></div>
