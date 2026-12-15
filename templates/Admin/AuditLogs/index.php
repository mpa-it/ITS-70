<?php /** @var \Cake\View\View $this */ $this->assign('title', 'Audit Log');
?>
<h1>Log audit</h1>
<?php if ($brokenAt !== null) : ?><p class="warn"><strong>Rantai hash putus pada baris #<?= (int)$brokenAt ?>.</strong> Kemungkinan ada perubahan langsung di basis data.</p>
<?php else : ?><p>Rantai hash utuh.</p><?php endif; ?>
<div class="card"><table><thead><tr><th>#</th><th>Waktu (UTC)</th><th>Aksi</th><th>Pengguna</th><th>Entitas</th><th>Konteks</th></tr></thead><tbody>
<?php foreach ($logs as $l) : ?>
<tr><td><?= (int)$l->id ?></td><td><?= h($l->created->format('Y-m-d H:i:s')) ?></td><td><code><?= h($l->action) ?></code></td><td><?= h((string)$l->user_id) ?></td><td><?= h($l->entity . ' ' . $l->entity_id) ?></td><td><code><?= h((string)$l->context) ?></code></td></tr>
<?php endforeach; ?>
</tbody></table></div>
