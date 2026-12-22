<?php
/**
 * @var \App\View\AppView $this
 * @var string $berkas
 * @var array{jenis:string, dibuat:string} $meta
 * @var array{total:int, missing:int, differs:int, same:int, orphanPillars:int, sample:list<array{id:int, title:string, kind:string}>} $plan
 * @var array<string, string> $modes
 */
$this->assign('title', 'Pulihkan dari backup');
$nothing = $plan['missing'] + $plan['differs'] === 0;
?>
<header class="ph">
  <div>
    <p class="ph__crumb"><a href="/admin/konten/backup">Backup</a></p>
    <h1>Pulihkan dari backup</h1>
    <p class="ph__sub">Berkas <strong><?= h($berkas) ?></strong> (jenis <?= h($meta['jenis']) ?>, dibuat <?= h($meta['dibuat']) ?>). Ini pratinjau; belum ada yang diubah. Tidak ada konten yang dihapus. Sebelum menyimpan, kondisi saat ini dibackup otomatis sehingga pemulihan bisa dibatalkan.</p>
  </div>
</header>

<div class="stats">
  <div class="stat"><span class="stat__top">Isi backup</span><span class="stat__num"><?= (int)$plan['total'] ?></span><span class="stat__note">konten</span></div>
  <div class="stat stat--ok"><span class="stat__top">Sudah sama</span><span class="stat__num"><?= (int)$plan['same'] ?></span><span class="stat__note">tidak perlu diubah</span></div>
  <div class="stat<?= $plan['missing'] > 0 ? ' stat--warn' : '' ?>"><span class="stat__top">Hilang</span><span class="stat__num"><?= (int)$plan['missing'] ?></span><span class="stat__note">akan ditambahkan kembali</span></div>
  <div class="stat<?= $plan['differs'] > 0 ? ' stat--warn' : '' ?>"><span class="stat__top">Berbeda</span><span class="stat__num"><?= (int)$plan['differs'] ?></span><span class="stat__note">isi/status berubah sejak backup</span></div>
</div>

<?php if ($nothing) : ?>
<div class="card"><p><strong>Tidak ada yang perlu dipulihkan.</strong> Semua konten di backup ini sudah sama dengan kondisi sekarang.</p>
  <p><a class="btn btn--ghost" href="/admin/konten/backup">Kembali ke Backup</a></p></div>
<?php else : ?>
<div class="card">
  <div class="card__head"><h2>Pilih cara memulihkan</h2></div>
    <?= $this->Form->create(null, ['url' => '/admin/konten/backup/pulihkan/simpan', 'data-confirm' => 'Pulihkan sekarang? Kondisi saat ini dibackup otomatis dulu.']) ?>
    <input type="hidden" name="berkas" value="<?= h($berkas) ?>">
    <fieldset class="field">
      <legend class="visually-hidden">Mode pemulihan</legend>
      <label><input type="radio" name="mode" value="hilang" checked> <strong><?= h($modes['hilang']) ?></strong><span class="hint">Paling aman: konten yang sudah ada tidak disentuh.</span></label>
    <?php if ($plan['differs'] > 0) : ?>
      <label><input type="radio" name="mode" value="semua"> <strong><?= h($modes['semua']) ?></strong><span class="hint">Perubahan sejak backup (isi, status, arsip/hapus) dikembalikan ke versi backup.</span></label>
    <?php endif; ?>
    </fieldset>
    <?php if ($plan['orphanPillars'] > 0) : ?>
    <p class="note"><?= (int)$plan['orphanPillars'] ?> konten merujuk pilar yang sudah tidak ada; pilar tidak ikut dipulihkan.</p>
    <?php endif; ?>
    <div class="btn-row">
      <a class="btn btn--ghost" href="/admin/konten/backup">Batal</a>
      <button class="btn btn--gold" type="submit"><?= $this->Icon->i('check') ?>Pulihkan sekarang</button>
    </div>
    <?= $this->Form->end() ?>
</div>

<div class="card card--flush">
  <div class="card__head"><h2>Contoh yang terdampak</h2><p>Menampilkan hingga 25 konten pertama</p></div>
  <div class="tablewrap"><table>
    <thead><tr><th>ID</th><th>Judul</th><th>Keadaan</th></tr></thead>
    <tbody>
    <?php foreach ($plan['sample'] as $s) : ?>
      <tr><td><?= (int)$s['id'] ?></td><td><?= h($s['title']) ?></td><td><?= $s['kind'] === 'hilang' ? 'Hilang, akan ditambahkan' : 'Berbeda dari backup' ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php endif; ?>
