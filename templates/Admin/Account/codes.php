<?php
/**
 * @var \App\View\AppView $this
 * @var list<string> $codes
 * @var string $email
 */
$this->assign('title', 'Kode cadangan');
?>
<header class="ph"><div><p class="ph__crumb"><a href="/admin/akun">Akun saya</a></p><h1>Simpan kode cadangan Anda</h1>
<p class="ph__sub">Kode ini <strong>hanya ditampilkan sekali</strong>. Simpan di pengelola kata sandi atau cetak dan simpan di tempat aman. Setiap kode dapat dipakai satu kali untuk masuk bila ponsel autentikator tidak tersedia.</p></div></header>
<div class="card">
  <ol class="codes" aria-label="Kode cadangan untuk <?= h($email) ?>">
<?php foreach ($codes as $c) : ?>
    <li><code><?= h($c) ?></code></li>
<?php endforeach; ?>
  </ol>
  <p class="ph__actions"><button class="btn btn--ghost" type="button" data-print><?= $this->Icon->i('file') ?>Cetak</button><a class="btn" href="/admin"><?= $this->Icon->i('check') ?>Sudah saya simpan</a></p>
</div>
