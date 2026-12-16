<?php
/**
 * @var \App\View\AppView $this
 * @var bool $enroll
 * @var string|null $secret
 * @var string|null $uri
 */
$this->assign('title', 'Verifikasi dua langkah');
?>
<p class="tag">Verifikasi dua langkah</p>
<h1><?= $enroll ? 'Aktifkan 2FA' : 'Masukkan kode' ?></h1>
<div class="card">
<?php if ($enroll) : ?>
  <ol class="enroll">
    <li>Pasang aplikasi autentikator di ponsel (mis. Google Authenticator, Microsoft Authenticator, atau 2FAS).</li>
    <li>Pindai kode QR berikut dari aplikasi.
      <div class="qr" data-qr="<?= h((string)$uri) ?>" data-qr-label="Kode QR untuk aplikasi autentikator"><span class="muted">Kode QR memerlukan JavaScript. Gunakan kunci manual di bawah.</span></div>
      <details class="manual"><summary>Tidak bisa memindai? Masukkan kunci manual</summary><p><code class="secret"><?= h(trim(chunk_split((string)$secret, 4, ' '))) ?></code></p><p class="muted">Jenis: berbasis waktu (TOTP), 6 digit, 30 detik.</p></details></li>
    <li>Masukkan kode 6 digit yang muncul di aplikasi.</li>
  </ol>
<?php else : ?>
  <p class="muted">Buka aplikasi autentikator dan masukkan kode 6 digit. Bila ponsel tidak tersedia, masukkan salah satu kode cadangan (format XXXXX-XXXXX).</p>
<?php endif; ?>
<?= $this->Form->create(null, ['url' => '/admin/2fa']) ?>
<div class="field"><label for="code"><?= $enroll ? 'Kode 6 digit' : 'Kode 6 digit atau kode cadangan' ?></label><?= $this->Form->text('code', ['id' => 'code', 'inputmode' => $enroll ? 'numeric' : 'text', 'autocomplete' => 'one-time-code', 'maxlength' => 11, 'required' => true, 'autofocus' => true]) ?></div>
<button class="btn" type="submit"><?= $enroll ? 'Aktifkan' : 'Verifikasi' ?></button>
<?= $this->Form->end() ?>
</div>
