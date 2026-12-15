<?php
/**
 * Formulir terpisah hanya tampil bila tambah akun gagal validasi (tambah utama ada di halaman Akun Staf).
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\User $user
 * @var list<string> $roles
 */
$this->assign('title', 'Tambah akun staf');
$roleLabel = ['super_admin' => 'Super Admin', 'admin' => 'Admin', 'medkom' => 'Medkom'];
?>
<header class="ph"><div><p class="ph__crumb"><a href="/admin/pengguna">Akun Staf</a></p><h1>Tambah akun staf</h1></div></header>
<div class="card">
<?= $this->Form->create($user, ['url' => '/admin/pengguna/baru']) ?>
<?= $this->element('form_errors', ['entity' => $user]) ?>
<div class="field"><label for="name">Nama lengkap <span class="req">*</span></label><?= $this->Form->text('name', ['id' => 'name', 'required' => true]) ?></div>
<div class="field"><label for="email">Email <span class="req">*</span></label><?= $this->Form->email('email', ['id' => 'email', 'required' => true]) ?></div>
<div class="field"><label for="role">Peran <span class="req">*</span></label><?= $this->Form->select('role', array_combine($roles, array_map(static fn(string $r): string => $roleLabel[$r] ?? $r, $roles)), ['id' => 'role']) ?></div>
<div class="field"><label for="password">Kata sandi awal (min. 12 karakter) <span class="req">*</span></label><?= $this->Form->password('password', ['id' => 'password', 'required' => true, 'autocomplete' => 'new-password']) ?></div>
<button class="btn" type="submit">Simpan</button>
<?= $this->Form->end() ?>
</div>
