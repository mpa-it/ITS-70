<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\User $user
 * @var int $remaining
 * @var bool $twoFactorOn
 */
$this->assign('title', 'Akun saya');
$roleLabel = \App\Model\Entity\User::ROLE_LABELS;
?>
<header class="ph"><div><p class="ph__crumb">Akun</p><h1>Akun saya</h1><p class="ph__sub">Data login dan keamanan akun Anda.</p></div></header>
<div class="dgrid">
  <div class="card">
    <div class="card__head"><h2>Profil</h2></div>
    <dl class="kv">
      <dt>Nama</dt><dd><?= h($user->name) ?></dd>
      <dt>Email login</dt><dd><?= h($user->email) ?></dd>
      <dt>Peran</dt><dd><?= h($roleLabel[$user->role] ?? $user->role) ?></dd>
      <dt>Masuk terakhir</dt><dd><?= $user->last_login_at ? h($user->last_login_at->setTimezone('Asia/Jakarta')->format('d-m-Y H:i')) . ' WIB' : '–' ?></dd>
    </dl>
    <p class="muted">Perubahan nama, email, atau peran dilakukan Super Admin di menu Akun Staf.</p>
  </div>
  <div class="card">
    <div class="card__head"><h2>Masuk dengan Google</h2><p><?= $user->google_sub ? '<span class="st st--published">Terhubung</span>' : '<span class="st st--todo">Belum terhubung</span>' ?></p></div>
<?php if ($user->google_sub) : ?>
    <p>Akun ini dapat masuk lewat tombol "Masuk dengan Google" memakai akun Google beremail sama.<?= $twoFactorOn ? ' Verifikasi dua langkah tetap diminta.' : '' ?></p>
    <?= $this->Form->create(null, ['url' => '/admin/akun/google/putus', 'data-confirm' => 'Putuskan hubungan dengan akun Google? Anda tetap bisa masuk dengan email & kata sandi.']) ?>
      <button class="btn btn--ghost" type="submit"><?= $this->Icon->i('close') ?>Putuskan akun Google</button>
    <?= $this->Form->end() ?>
<?php else : ?>
    <p class="muted">Terhubung otomatis saat pertama kali masuk dengan akun Google yang emailnya sama dengan email login di atas.</p>
<?php endif; ?>
  </div>
<?php if ($twoFactorOn) : ?>
  <div>
    <div class="card">
      <div class="card__head"><h2>Verifikasi dua langkah</h2><p><?= $user->hasTwoFactor() ? '<span class="st st--published">Aktif</span>' : '<span class="st st--todo">Belum aktif</span>' ?></p></div>
<?php if ($user->hasTwoFactor()) : ?>
      <p>Kode cadangan tersisa: <strong><?= (int)$remaining ?></strong> dari 10. Pakai kode cadangan bila ponsel autentikator hilang; setiap kode hanya sekali pakai.</p>
      <?php if ($remaining <= 3) :
            ?><div class="flash flash--warning" role="status">Kode cadangan hampir habis. Buat set baru sekarang.</div><?php
      endif; ?>
      <?= $this->Form->create(null, ['url' => '/admin/akun/kode-cadangan/baru', 'data-confirm' => 'Buat set kode cadangan baru? Kode lama tidak berlaku lagi.']) ?>
        <div class="field"><label for="f-code">Kode autentikator saat ini <span class="req">*</span></label><input id="f-code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required></div>
        <button class="btn" type="submit"><?= $this->Icon->i('key') ?>Buat kode cadangan baru</button>
      <?= $this->Form->end() ?>
<?php else : ?>
      <p class="muted">Peran Anda tidak diwajibkan 2FA.</p>
<?php endif; ?>
    </div>
    <div class="card"><div class="card__head"><h2>Bila kehilangan akses</h2></div>
      <p class="muted">Bila ponsel hilang dan kode cadangan habis, minta pengelola server menjalankan <code>bin/cake.php reset_2fa email-anda</code>. Anda akan diminta mendaftarkan autentikator lagi saat masuk.</p></div>
  </div>
<?php endif; ?>
</div>
