<?php
/**
 * @var \Cake\View\View $this
 * @var iterable<\Sponsorship\Model\Entity\SponsorLead> $leads
 */
use Sponsorship\Model\Entity\SponsorLead;
$this->assign('title', 'Calon Sponsor');
?>
<h1>Minat sponsor</h1>
<div class="card"><table><thead><tr><th>#</th><th>Masuk</th><th>Perusahaan</th><th>Nama</th><th>Paket</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($leads as $l) : ?>
<tr><td><?= (int)$l->id ?></td><td><?= h($l->created->setTimezone('Asia/Jakarta')->format('d-m-Y H:i')) ?></td><td><?= h($l->company) ?></td><td><?= h($l->name) ?></td><td><?= h($l->package_pref ?? '-') ?></td><td><?= h(SponsorLead::STATUSES[$l->status] ?? $l->status) ?></td><td><a href="/admin/sponsor/<?= (int)$l->id ?>">Buka</a></td></tr>
<?php endforeach; ?>
</tbody></table></div>
