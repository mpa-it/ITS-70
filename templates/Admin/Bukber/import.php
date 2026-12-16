<?php
/**
 * @var \App\View\AppView $this
 * @var array{records:list<array<string, mixed>>, errors:list<string>, total:int}|null $preview
 * @var string $token
 */
$this->assign('title', 'Impor undangan');
$valid = $preview ? count(array_filter($preview['records'], static fn(array $r): bool => empty($r['error']))) : 0;
?>
<header class="ph"><div><p class="ph__crumb"><a href="/admin/bukber">Undangan Bukber</a></p><h1>Impor daftar undangan</h1>
<p class="ph__sub">XLSX atau CSV, maks. 2 MB. Baris judul minimal berisi kolom <strong>Nama</strong>; kolom lain yang dikenali: Angkatan, No WA, Email, Jumlah, Jenis. Jumlah &gt; 1 otomatis menjadi undangan kelompok. Hasil impor langsung disetujui dan mendapat QR; nomor WA atau nama+angkatan yang sudah ada dilewati.</p></div></header>
<div class="card">
<?= $this->Form->create(null, ['url' => '/admin/bukber/impor', 'type' => 'file']) ?>
  <div class="field"><label for="f-berkas">Berkas daftar tamu</label><input id="f-berkas" name="berkas" type="file" accept=".xlsx,.csv" required></div>
  <button class="btn" type="submit"><?= $this->Icon->i('upload') ?>Pratinjau</button>
<?= $this->Form->end() ?>
</div>
<?php if ($preview) : ?>
<div class="card card--flush">
  <div class="card__head card__head--pad"><h2>Pratinjau: <?= (int)$preview['total'] ?> baris, <?= $valid ?> valid</h2></div>
  <?php if ($preview['errors']) : ?>
  <div class="flash flash--warning" role="status">Baris bermasalah akan dilewati: <?= h(implode('; ', array_slice($preview['errors'], 0, 8))) ?><?= count($preview['errors']) > 8 ? '; …' : '' ?></div>
  <?php endif; ?>
  <div class="tablewrap" tabindex="0" role="region" aria-label="Pratinjau impor (geser ke samping bila perlu)"><table>
    <thead><tr><th>Baris</th><th>Nama</th><th>Angkatan</th><th>No WA</th><th>Email</th><th>Jenis</th><th>Jumlah</th><th>Cek</th></tr></thead>
    <tbody>
    <?php foreach (array_slice($preview['records'], 0, 200) as $r) : ?>
      <tr><td class="num-cell"><?= (int)$r['line'] ?></td><td><?= h((string)$r['name']) ?></td><td><?= h((string)$r['angkatan']) ?></td><td><?= h((string)$r['phone']) ?></td><td><?= h((string)$r['email']) ?></td>
        <td><?= $r['kind'] === 'kelompok' ? 'Kelompok' : 'Perorangan' ?></td><td class="num-cell"><?= (int)$r['quota'] ?></td>
        <td><?= empty($r['error']) ? '<span class="st st--published">OK</span>' : '<span class="st st--review">' . h((string)$r['error']) . '</span>' ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php if ($valid > 0) : ?>
  <div class="savebar"><p>Hanya baris valid yang disimpan. Pratinjau berlaku 1 jam.</p><div>
    <?= $this->Form->create(null, ['url' => '/admin/bukber/impor/simpan', 'data-confirm' => 'Simpan ' . $valid . ' undangan dari berkas ini?']) ?><input type="hidden" name="token" value="<?= h($token) ?>"><button class="btn btn--gold" type="submit"><?= $this->Icon->i('check') ?>Simpan <?= $valid ?> undangan</button><?= $this->Form->end() ?>
  </div></div>
  <?php endif; ?>
</div>
<?php endif; ?>
