<?php /** @var \Cake\View\View $this */ $this->assign('title', 'Pengaturan');
?>
<h1>Bendera fitur</h1>
<div class="card"><table><thead><tr><th>Fitur</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($flags as $name => $on) : ?>
<tr><td><code><?= h($name) ?></code></td><td><?= $on ? 'AKTIF' : 'mati' ?></td><td>
<?= $this->Form->create(null, ['url' => '/admin/pengaturan/fitur', 'class' => 'inline']) ?>
<?= $this->Form->hidden('flag', ['value' => $name]) ?><?= $this->Form->hidden('value', ['value' => $on ? '0' : '1']) ?>
<button class="btn btn--ghost" type="submit"><?= $on ? 'Matikan' : 'Nyalakan' ?></button>
<?= $this->Form->end() ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
