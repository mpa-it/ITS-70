<?php
/**
 * @var \App\View\AppView $this
 * @var array<int, \Panitia\Model\Entity\CommitteeRole> $roles
 * @var array<int, list<\Panitia\Model\Entity\CommitteeMember>> $byRole
 */
use App\Site;

$this->assign('title', 'Susunan Panitia · ' . Site::NAME);
$this->assign('description', 'Susunan Panitia 70th Teknik Sipil ITS - Departemen Teknik Sipil ITS bersama Komisariat Alumni Teknik Sipil ITS (ALSITS).');
$this->assign('nav', 'panitia');
$initials = static function (string $name): string {
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $out = '';
    foreach ($parts as $w) {
        if ($w !== '' && ctype_alpha($w[0]) && strlen($out) < 2) {
            $out .= strtoupper($w[0]);
        }
    }

    return $out !== '' ? $out : '70';
};
$pair = ['sekretaris', 'bendahara'];
$tiers = [];
foreach ($roles as $role) {
    if (empty($byRole[$role->id])) {
        continue;
    }
    if (in_array($role->slug, $pair, true) && $tiers !== [] && in_array(end($tiers)[0]->slug, $pair, true)) {
        $tiers[array_key_last($tiers)][] = $role;
    } else {
        $tiers[] = [$role];
    }
}
$total = 0;
foreach ($byRole as $list) {
    $total += count($list);
}
?>
<main id="isi">
<section class="pagehead pagehead--panitia">
  <div class="wrap pagehead__grid">
    <div>
      <nav class="crumbs" aria-label="Jejak halaman"><a href="/">Beranda</a> / Panitia</nav>
      <h1 class="display h-mega">Susunan <em>Panitia</em></h1>
      <p class="lead">Panitia 70th Teknik Sipil ITS dibentuk Departemen Teknik Sipil ITS bersama Komisariat Alumni Teknik Sipil ITS (ALSITS), lintas angkatan alumni.</p>
    </div>
    <div class="orgcard">
      <p class="orgcard__label">Diselenggarakan oleh</p>
      <img src="/logo/its-teknik-sipil-warna.png" alt="<?= h(Site::ITS_ALT) ?>" width="210" height="64">
      <p>Departemen Teknik Sipil, FTSPK – Institut Teknologi Sepuluh Nopember, bersama Komisariat Alumni Teknik Sipil ITS (ALSITS).</p>
      <dl class="figures figures--compact">
        <div><dt>Jabatan</dt><dd class="num"><?= count($tiers) > 0 ? count(array_merge(...$tiers)) : 0 ?></dd></div>
        <div><dt>Anggota</dt><dd class="num"><?= (int)$total ?></dd></div>
      </dl>
    </div>
  </div>
</section>
<section class="section section--ivory section--flush" aria-label="Bagan susunan panitia">
  <div class="wrap">
    <ol class="orgchart">
<?php foreach ($tiers as $tier) : ?>
      <li class="orgchart__tier<?= count($tier) > 1 ? ' orgchart__tier--split' : '' ?>">
    <?php foreach ($tier as $role) : ?>
        <section class="orgrole orgrole--<?= h($role->slug) ?>" aria-labelledby="peran-<?= h($role->slug) ?>">
          <h2 class="orgrole__name" id="peran-<?= h($role->slug) ?>"><?= h($role->name) ?></h2>
          <ul class="orgrole__people">
        <?php foreach ($byRole[$role->id] as $m) : ?>
            <li class="person"><span class="person__mono" aria-hidden="true"><?= $m->angkatan ? h($initials($m->name)) : $this->Icon->i('building') ?></span><span class="person__body"><span class="person__name"><?= h($m->fullName()) ?></span><?= $m->angkatan ? '<span class="person__ang">Angkatan ' . h($m->angkatan) . '</span>' : '' ?></span></li>
        <?php endforeach; ?>
          </ul>
        </section>
    <?php endforeach; ?>
      </li>
<?php endforeach; ?>
    </ol>
    <p class="note"><?= $this->Icon->i('info') ?><span>Kode angkatan (mis. S-39) menunjukkan angkatan alumni Teknik Sipil ITS. Penulisan nama dan gelar mengikuti data panitia; koreksi dapat disampaikan ke <a href="mailto:<?= h(Site::EMAIL) ?>"><?= h(Site::EMAIL) ?></a>.</span></p>
  </div>
</section>
</main>
