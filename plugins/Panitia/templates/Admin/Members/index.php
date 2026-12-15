<?php
/**
 * @var \App\View\AppView $this
 * @var array<int, \Panitia\Model\Entity\CommitteeRole> $roles
 * @var array<int, list<\Panitia\Model\Entity\CommitteeMember>> $byRole
 */
$this->assign('title', 'Panitia');
$total = 0;
$noTitle = 0;
foreach ($byRole as $list) {
    foreach ($list as $m) {
        $total++;
        if ($m->angkatan && !$m->hasTitle()) {
            $noTitle++;
        }
    }
}
?>
<header class="ph"><div><p class="ph__crumb">Acara</p><h1>Susunan Panitia</h1>
<p class="ph__sub">Tampil di halaman Panitia sesuai urutan jabatan. Gelar ditulis terpisah (depan/belakang) dan tidak boleh ditebak: kosongkan sampai dikonfirmasi.</p></div>
<div class="ph__actions"><a class="btn btn--ghost" href="/panitia" rel="noopener"><?= $this->Icon->i('external') ?>Lihat halaman Panitia</a><a class="btn btn--gold" href="/admin/panitia/baru"><?= $this->Icon->i('plus') ?>Tambah anggota</a></div></header>
<div class="stats">
  <div class="stat"><span class="stat__top">Anggota<span class="stat__ico"><?= $this->Icon->i('users') ?></span></span><span class="stat__num"><?= $total ?></span><span class="stat__note">dalam <?= count($roles) ?> jabatan</span></div>
  <div class="stat<?= $noTitle ? ' stat--warn' : ' stat--ok' ?>"><span class="stat__top">Gelar belum diisi<span class="stat__ico"><?= $this->Icon->i($noTitle ? 'alert' : 'check') ?></span></span><span class="stat__num"><?= $noTitle ?></span><span class="stat__note">alumni tanpa gelar tercatat</span></div>
</div>
<div class="rolegrid">
<?php foreach ($roles as $role) :
    $list = $byRole[$role->id] ?? []; ?>
  <section class="card card--flush" aria-labelledby="r-<?= (int)$role->id ?>">
    <div class="card__head"><h2 id="r-<?= (int)$role->id ?>"><?= h($role->name) ?></h2><p><?= count($list) ?> orang</p></div>
    <?php if ($list === []) : ?>
    <p class="muted pad">Belum ada anggota.</p>
    <?php else : ?>
    <ul class="mlist pad">
        <?php foreach ($list as $m) : ?>
      <li<?= $m->published ? '' : ' class="mlist__off"' ?>>
        <span><strong><?= h($m->fullName()) ?></strong><span class="cell-sub"><?= $m->angkatan ? 'Angkatan ' . h($m->angkatan) : 'Jabatan struktural' ?><?= $m->published ? '' : ' · tidak terbit' ?></span></span>
            <?= $m->angkatan && !$m->hasTitle() ? '<span class="st st--review">Gelar belum diisi</span>' : '' ?>
        <span class="mlist__n"><a href="/admin/panitia/<?= (int)$m->id ?>/ubah">Ubah</a></span>
            <?= $this->Form->create(null, ['url' => '/admin/panitia/' . (int)$m->id . '/hapus', 'data-confirm' => 'Sembunyikan ' . $m->fullName() . ' dari susunan panitia?']) ?><button class="linkbtn linkbtn--danger" type="submit">Sembunyikan</button><?= $this->Form->end() ?>
      </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </section>
<?php endforeach; ?>
</div>
