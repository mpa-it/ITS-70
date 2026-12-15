<?php /** @var \Cake\View\View $this */ $this->assign('title', 'Tambah akun staf');
?>
<h1>Tambah pengguna</h1>
<div class="card">
<?= $this->Form->create($user, ['url' => '/admin/pengguna/baru']) ?>
<div class="field"><label for="name">Nama (dengan gelar bila ada)</label><?= $this->Form->text('name', ['id' => 'name', 'required' => true]) ?></div>
<div class="field"><label for="email">E-mail</label><?= $this->Form->email('email', ['id' => 'email', 'required' => true]) ?></div>
<div class="field"><label for="role">Peran</label><?= $this->Form->select('role', array_combine($roles, $roles), ['id' => 'role']) ?></div>
<div class="field"><label for="password">Kata sandi awal (min. 12 karakter)</label><?= $this->Form->password('password', ['id' => 'password', 'required' => true, 'autocomplete' => 'new-password']) ?></div>
<button class="btn" type="submit">Simpan</button>
<?= $this->Form->end() ?>
</div>
