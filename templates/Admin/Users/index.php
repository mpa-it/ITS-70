<?php /** @var \Cake\View\View $this */ $this->assign('title', 'Akun Staf');
?>
<h1>Pengguna</h1>
<p><a class="btn" href="/admin/pengguna/baru">Tambah pengguna</a></p>
<div class="card"><table><thead><tr><th>Nama</th><th>E-mail</th><th>Peran</th><th>2FA</th><th>Aktif</th><th></th></tr></thead><tbody>
<?php foreach ($users as $u) : ?>
<tr><td><?= h($u->name) ?></td><td><?= h($u->email) ?></td><td><code><?= h($u->role) ?></code></td><td><?= $u->hasTwoFactor() ? 'ya' : 'belum' ?></td><td><?= $u->is_active ? 'ya' : 'tidak' ?></td>
<td><a href="/admin/pengguna/<?= (int)$u->id ?>/ubah">Ubah</a>
<?php if ($u->is_active) : ?>
<?= $this->Form->create(null, ['url' => '/admin/pengguna/' . (int)$u->id . '/nonaktifkan', 'class' => 'inline']) ?><button class="btn btn--ghost" type="submit">Nonaktifkan</button><?= $this->Form->end() ?>
<?php endif; ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
