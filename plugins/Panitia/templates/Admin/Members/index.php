<?php
/**
 * @var \Cake\View\View $this
 * @var array<int, \Panitia\Model\Entity\CommitteeRole> $roles
 * @var array<int, list<\Panitia\Model\Entity\CommitteeMember>> $byRole
 */
$this->assign('title', 'Panitia');
?>
<h1>Susunan panitia</h1>
<p><a class="btn" href="/admin/panitia/baru">Tambah anggota</a></p>
<?php foreach ($roles as $role) : ?>
<div class="card"><h2><?= h($role->name) ?></h2>
<table><thead><tr><th>Nama (tampil)</th><th>Angkatan</th><th>Gelar</th><th>Terbit</th><th></th></tr></thead><tbody>
    <?php foreach ($byRole[$role->id] ?? [] as $m) : ?>
<tr><td><?= h($m->fullName()) ?></td><td><?= h($m->angkatan ?? '-') ?></td><td><?= $m->hasTitle() ? 'terisi' : '<em>belum diisi (TODO)</em>' ?></td><td><?= $m->published ? 'ya' : 'tidak' ?></td>
<td><a href="/admin/panitia/<?= (int)$m->id ?>/ubah">Ubah</a>
        <?= $this->Form->create(null, ['url' => '/admin/panitia/' . (int)$m->id . '/hapus', 'class' => 'inline']) ?><button class="btn btn--ghost" type="submit">Sembunyikan</button><?= $this->Form->end() ?></td></tr>
    <?php endforeach; ?>
</tbody></table></div>
<?php endforeach; ?>
