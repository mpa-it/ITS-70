<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\User> $users
 * @var \App\Model\Entity\User $user
 * @var list<string> $roles
 * @var int $me
 */
$this->assign('title', 'Akun Staf');
$roleLabel = \App\Model\Entity\User::ROLE_LABELS;
$roleHint = ['super_admin' => 'Semua menu, termasuk akun staf, proposal, dan audit', 'admin' => 'Agenda, panitia, konten, sponsorship, pengaturan', 'medkom' => 'Kalender Konten (lihat, ubah, impor, sinkronkan; tanpa hapus/arsip/templat) dan Identitas Logo', 'medkom_its' => 'Hanya Kalender Konten, dan hanya konten milik PIC yang ditautkan ke akunnya (atur di Kalender Konten → Pilar & PIC)', 'petugas' => 'Hanya halaman pemindai QR Civil Bukber (check-in tamu)'];
$list = [];
foreach ($users as $u) {
    $list[] = $u;
}
$active = count(array_filter($list, static fn($u): bool => $u->is_active && $u->deleted === null));
?>
<header class="ph"><div><p class="ph__crumb">Sistem</p><h1>Akun Staf</h1>
<p class="ph__sub">Satu email = satu akun dengan nama sendiri. Super Admin dan Admin wajib verifikasi dua langkah. <?= $active ?> akun aktif dari <?= count($list) ?>.</p></div></header>
<div>
  <div class="card card--flush">
    <div class="tablewrap" tabindex="0" role="region" aria-label="Tabel data (geser ke samping bila perlu)"><table>
      <thead><tr><th>Nama &amp; email</th><th>Peran</th><?= $twoFactorOn ? '<th>2FA</th>' : '' ?><th>Masuk terakhir</th><th>Status</th><th><span class="visually-hidden">Aksi</span></th></tr></thead>
      <tbody>
      <?php foreach ($list as $u) :
            $on = $u->is_active && $u->deleted === null; ?>
        <tr<?= $on ? '' : ' class="row-off"' ?>>
          <td class="cell-title"><?= h($u->name) ?><?= $u->id === $me ? ' <span class="cell-sub">(Anda)</span>' : '' ?><span class="cell-sub"><?= h($u->email) ?></span></td>
          <td><?= h($roleLabel[$u->role] ?? $u->role) ?></td>
          <?php if ($twoFactorOn) : ?><td><?= $u->hasTwoFactor() ? '<span class="st st--published">Aktif</span>' : ($u->requiresTwoFactor() ? '<span class="st st--review">Belum daftar</span>' : '<span class="muted">–</span>') ?></td><?php endif; ?>
          <td class="nowrap"><?= $u->last_login_at ? h($u->last_login_at->setTimezone('Asia/Jakarta')->format('d-m-Y H:i')) . '<span class="cell-sub">WIB</span>' : '<span class="muted">Belum pernah</span>' ?></td>
          <td><?= $on ? '<span class="st st--published">Aktif</span>' : '<span class="st st--postponed">Nonaktif</span>' ?></td>
          <td class="rowact">
          <?php if ($on) : ?>
            <a href="/admin/pengguna/<?= (int)$u->id ?>/ubah">Ubah</a>
            <?php if ($u->id !== $me) : ?>
                <?php if ($u->hasTwoFactor()) :
                    ?><?= $this->Form->create(null, ['url' => '/admin/pengguna/' . (int)$u->id . '/reset-2fa', 'data-confirm' => 'Reset 2FA ' . $u->email . '? Ia harus mendaftarkan autentikator lagi saat masuk.']) ?><button class="linkbtn" type="submit">Reset 2FA</button><?= $this->Form->end() ?><?php
                endif; ?>
                <?= $this->Form->create(null, ['url' => '/admin/pengguna/' . (int)$u->id . '/nonaktifkan', 'data-confirm' => 'Nonaktifkan akun ' . $u->email . '? Ia tidak dapat masuk sampai diaktifkan kembali.']) ?><button class="linkbtn linkbtn--danger" type="submit">Nonaktifkan</button><?= $this->Form->end() ?>
            <?php endif; ?>
          <?php else : ?>
            <?= $this->Form->create(null, ['url' => '/admin/pengguna/' . (int)$u->id . '/aktifkan']) ?><button class="linkbtn" type="submit">Aktifkan</button><?= $this->Form->end() ?>
          <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </div>
  <div class="card">
    <div class="card__head"><h2>Tambah akun staf</h2><p>Kata sandi awal diberikan langsung kepada pemilik akun</p></div>
    <?= $this->Form->create($user, ['url' => '/admin/pengguna/baru', 'class' => 'fgrid']) ?>
      <div class="field"><label for="name">Nama lengkap <span class="req">*</span></label><?= $this->Form->text('name', ['id' => 'name', 'required' => true, 'maxlength' => 120]) ?><span class="hint">Dengan gelar bila ada.</span></div>
      <div class="field"><label for="email">Email <span class="req">*</span></label><?= $this->Form->email('email', ['id' => 'email', 'required' => true]) ?></div>
      <fieldset class="field full"><legend class="lbl-like">Peran <span class="req">*</span></legend>
        <?php foreach ($roles as $r) : ?>
        <label class="radio"><input type="radio" name="role" value="<?= h($r) ?>"<?= $r === 'medkom' ? ' checked' : '' ?>><span><strong><?= h($roleLabel[$r] ?? $r) ?></strong><small><?= h($roleHint[$r] ?? '') ?></small></span></label>
        <?php endforeach; ?>
      </fieldset>
      <div class="field"><label for="password">Kata sandi awal <span class="req">*</span></label><?= $this->Form->password('password', ['id' => 'password', 'required' => true, 'autocomplete' => 'new-password', 'minlength' => 12]) ?><span class="hint">Minimal 12 karakter. Sampaikan lewat jalur pribadi, bukan grup.</span></div>
      <p class="full"><button class="btn" type="submit"><?= $this->Icon->i('plus') ?>Tambah akun</button></p>
    <?= $this->Form->end() ?>
  </div>
</div>
