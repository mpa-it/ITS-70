<?php /** @var \Cake\View\View $this */ $this->assign('title', 'Ubah akun staf');
?>
<h1>Ubah pengguna</h1>
<div class="card">
<?= $this->Form->create($user, ['url' => '/admin/pengguna/' . (int)$user->id . '/ubah']) ?>
<?= $this->Form->hidden('version', ['value' => $user->version]) ?>
<div class="field"><label for="name">Nama</label><?= $this->Form->text('name', ['id' => 'name', 'required' => true]) ?></div>
<div class="field"><label for="email">E-mail</label><?= $this->Form->email('email', ['id' => 'email', 'required' => true]) ?></div>
<div class="field"><label for="role">Peran</label><?= $this->Form->select('role', array_combine($roles, $roles), ['id' => 'role', 'value' => $user->role]) ?></div>
<button class="btn" type="submit">Simpan</button>
<?= $this->Form->end() ?>
</div>
