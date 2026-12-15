<?php /** @var \Cake\View\View $this */ $this->assign('title', 'Verifikasi dua langkah');
?>
<p class="tag">Verifikasi dua langkah</p>
<h1><?= $enroll ? 'Aktifkan 2FA' : 'Masukkan kode' ?></h1>
<div class="card">
<?php if ($enroll) : ?>
<p>Peran Anda wajib memakai aplikasi autentikator (TOTP). Tambahkan akun ke aplikasi, lalu masukkan kode 6 digit untuk mengonfirmasi.</p>
<p>Kunci manual: <code><?= h($secret) ?></code></p>
<p>URI: <code><?= h($uri) ?></code></p>
<?php endif; ?>
<?= $this->Form->create(null, ['url' => '/admin/2fa']) ?>
<div class="field"><label for="code">Kode 6 digit</label><?= $this->Form->text('code', ['id' => 'code', 'inputmode' => 'numeric', 'autocomplete' => 'one-time-code', 'maxlength' => 7, 'required' => true]) ?></div>
<button class="btn" type="submit">Verifikasi</button>
<?= $this->Form->end() ?>
</div>
