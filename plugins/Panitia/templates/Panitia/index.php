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
<section class="phero">
  <div class="phero__aurora" aria-hidden="true"></div>
  <p class="phero__big" aria-hidden="true" data-parallax="0.12">70</p>
  <div class="wrap phero__grid">
    <div>
      <nav class="crumbs" aria-label="Jejak halaman"><a href="/">Beranda</a> / Panitia</nav>
      <h1 class="display" data-split>Susunan Panitia</h1>
      <p class="lead" data-reveal>Panitia 70th Teknik Sipil ITS - Departemen Teknik Sipil ITS bersama Komisariat Alumni Teknik Sipil ITS (ALSITS). Angka dalam kurung menunjukkan angkatan.</p>
    </div>
    <div class="arch-wrap"><span class="arch-frame" aria-hidden="true" data-reveal="fade"></span><div class="arch" data-reveal="mask"><img src="/photo/halaman.webp" alt="" width="1600" height="900" decoding="async" data-parallax="0.06"></div></div>
  </div>
</section>
<section class="section section--tight">
  <div class="wrap">
    <dl class="committee" data-stagger>
<?php foreach ($roles as $role) :
    if (empty($byRole[$role->id])) {
        continue;
    } ?>
      <div class="committee__role" data-reveal><dt><?= h($role->name) ?></dt>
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
