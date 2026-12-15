<?php
/**
 * @var \Cake\View\View $this
 * @var iterable<\Agenda\Model\Entity\Agenda> $agendas
 */
use App\Service\IdDate;
$this->assign('title', 'Agenda');
?>
<h1>Agenda</h1>
<p>Slug dan urutan tetap (URL publik &amp; tautan lama tidak berubah). Agenda dapat disembunyikan, bukan dihapus permanen.</p>
<div class="card"><table><thead><tr><th>No</th><th>Judul</th><th>Tanggal</th><th>Lokasi</th><th>Terbit</th><th></th></tr></thead><tbody>
<?php foreach ($agendas as $a) : ?>
<tr><td><?= sprintf('%02d', $a->seq) ?></td><td><?= h($a->title) ?><br><code>/agenda/<?= h($a->slug) ?></code></td><td><?= h(IdDate::long($a->starts_on)) ?></td><td><?= h($a->venue) ?></td><td><?= $a->published ? 'ya' : 'tidak' ?></td>
<td><a href="/admin/agenda/<?= (int)$a->id ?>/ubah">Ubah</a>
    <?= $this->Form->create(null, ['url' => '/admin/agenda/' . (int)$a->id . '/hapus', 'class' => 'inline']) ?><button class="btn btn--ghost" type="submit">Sembunyikan</button><?= $this->Form->end() ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
