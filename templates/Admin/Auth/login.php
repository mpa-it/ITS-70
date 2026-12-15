<?php /** @var \Cake\View\View $this */ $this->assign('title', 'Masuk');
?>
<p class="tag">Panel panitia</p>
<h1>Masuk</h1>
<div class="card">
<?= $this->Form->create(null, ['url' => '/admin/masuk', 'autocomplete' => 'on']) ?>
<div class="field"><label for="email">E-mail</label><?= $this->Form->email('email', ['id' => 'email', 'required' => true, 'autocomplete' => 'username']) ?></div>
<div class="field"><label for="password">Kata sandi</label><?= $this->Form->password('password', ['id' => 'password', 'required' => true, 'autocomplete' => 'current-password']) ?></div>
<button class="btn" type="submit">Masuk</button>
<?= $this->Form->end() ?>
</div>
