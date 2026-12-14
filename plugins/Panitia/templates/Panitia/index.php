<?php
/**
 * @var \Cake\View\View $this
 * @var array<int, \Panitia\Model\Entity\CommitteeRole> $roles
 * @var array<int, list<\Panitia\Model\Entity\CommitteeMember>> $byRole
 */
use App\Site;

$this->assign('title', 'Susunan Panitia · ' . Site::NAME);
$this->assign('description', 'Susunan Panitia 70th Teknik Sipil ITS - Departemen Teknik Sipil ITS bersama Komisariat Alumni Teknik Sipil ITS (ALSITS).');
$this->assign('nav', 'panitia');
?>
<main id="isi">
<section class="section">
  <div class="container">
    <div class="s-head"><p class="tag s-head__no">Panitia</p>
      <div><h1 class="display">Susunan Panitia</h1>
      <p>Panitia 70th Teknik Sipil ITS - Departemen Teknik Sipil ITS bersama Komisariat Alumni Teknik Sipil ITS (ALSITS). Angka dalam kurung menunjukkan angkatan.</p></div></div>
    <dl class="committee">
<?php foreach ($roles as $role) :
    if (empty($byRole[$role->id])) {
        continue;
    } ?>
      <div class="committee__role"><dt><?= h($role->name) ?></dt>
        <dd><ul>
    <?php foreach ($byRole[$role->id] as $m) : ?>
          <li><?= h($m->fullName()) ?><?= $m->angkatan ? ' <span class="committee__ang">(' . h($m->angkatan) . ')</span>' : '' ?></li>
    <?php endforeach; ?>
        </ul></dd></div>
<?php endforeach; ?>
    </dl>
  </div>
</section>
</main>
