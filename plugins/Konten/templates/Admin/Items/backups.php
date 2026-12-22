<?php
/**
 * @var \App\View\AppView $this
 * @var array<string, string> $kinds
 * @var int $keep
 * @var array<string, list<array{name:string, size:int, time:int}>> $lists
 */
$this->assign('title', 'Backup Kalender Konten');
?>
<header class="ph">
  <div>
    <p class="ph__crumb"><a href="/admin/konten">Kalender Konten</a></p>
    <h1>Backup</h1>
    <p class="ph__sub">Salinan penuh (semua kolom, pilar, dan PIC) disimpan di server di luar folder publik. Backup hanya menyalin data; konten tidak berubah. Sistem menyimpan <?= (int)$keep ?> backup terbaru untuk tiap jenis. Unduh dan simpan salinannya di tempat lain untuk keamanan tambahan.</p>
  </div>
  <div class="ph__actions"><a class="btn btn--ghost" href="/admin/konten/arsip"><?= $this->Icon->i('layers') ?>Arsip</a></div>
</header>

<?php foreach ($kinds as $kind => $label) : ?>
<div class="card">
  <div class="card__head">
    <h2>Backup <?= h($label) ?></h2>
    <p><?= $kind === 'kalender' ? 'Semua konten yang tampil di kalender aktif.' : 'Konten yang diarsipkan dan konten yang dihapus.' ?></p>
  </div>
    <?= $this->Form->create(null, ['url' => '/admin/konten/backup/buat', 'class' => 'toolbar']) ?>
    <input type="hidden" name="jenis" value="<?= h($kind) ?>">
    <button class="btn btn--gold" type="submit"><?= $this->Icon->i('download') ?>Buat backup sekarang</button>
    <?= $this->Form->end() ?>
    <?php if ($lists[$kind] === []) : ?>
  <p class="muted">Belum ada backup.</p>
    <?php else : ?>
  <div class="tablewrap"><table class="table">
    <thead><tr><th>Berkas</th><th>Dibuat</th><th>Ukuran</th><th></th></tr></thead>
    <tbody>
        <?php foreach ($lists[$kind] as $b) : ?>
      <tr>
        <td><?= h($b['name']) ?></td>
        <td><?= h(date('d-m-Y H:i', $b['time'])) ?></td>
        <td><?= h(number_format($b['size'] / 1024, 1, ',', '.')) ?> KB</td>
        <td class="cell-act"><?= $this->element('admin/rowact', ['who' => $b['name'],
          'primary' => ['label' => 'Unduh', 'url' => '/admin/konten/backup/unduh?berkas=' . rawurlencode($b['name']), 'icon' => 'download'],
          'items' => [['label' => 'Pulihkan dari backup ini', 'url' => '/admin/konten/backup/pulihkan?berkas=' . rawurlencode($b['name']), 'icon' => 'layers',
              'hint' => 'Ada pratinjau dulu; tidak ada yang dihapus']]]) ?></td>
      </tr>
        <?php endforeach; ?>
    </tbody>
  </table></div>
    <?php endif; ?>
</div>
<?php endforeach; ?>
