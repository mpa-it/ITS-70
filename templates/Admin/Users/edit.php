<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\User $user
 * @var list<string> $roles
 */
$this->assign('title', 'Ubah akun staf');
$roleLabel = ['super_admin' => 'Super Admin', 'admin' => 'Admin', 'medkom' => 'Medkom'];
?>
<header class="ph"><div><p class="ph__crumb"><a href="/admin/pengguna">Akun Staf</a></p><h1><?= h($user->name) ?></h1><p class="ph__sub">Perubahan peran tercatat di audit log.</p></div></header>
<div class="card">
<?= $this->Form->create($user, ['url' => '/admin/pengguna/' . (int)$user->id . '/ubah']) ?>
<?= $this->element('form_errors', ['entity' => $user]) ?>
<?= $this->Form->hidden('version', ['value' => $user->version]) ?>
<div class="field"><label for="name">Nama lengkap <span class="req">*</span></label><?= $this->Form->text('name', ['id' => 'name', 'required' => true]) ?></div>
<div class="field"><label for="email">Email <span class="req">*</span></label><?= $this->Form->email('email', ['id' => 'email', 'required' => true]) ?></div>
<div class="field"><label for="role">Peran <span class="req">*</span></label><?= $this->Form->select('role', array_combine($roles, array_map(static fn(string $r): string => $roleLabel[$r] ?? $r, $roles)), ['id' => 'role', 'value' => $user->role]) ?></div>
<div class="savebar"><p>Kata sandi tidak dapat dilihat atau diubah di sini.</p><div><a class="btn btn--ghost" href="/admin/pengguna">Batal</a><button class="btn" type="submit"><?= $this->Icon->i('check') ?>Simpan</button></div></div>
<?= $this->Form->end() ?>
</div>
