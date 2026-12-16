<?php
/**
 * @var \App\View\AppView $this
 * @var array{size:int, sha256:string}|null $info
 */
$this->assign('title', 'Proposal');
?>
<header class="ph">
  <div><p class="ph__crumb">Sponsorship</p><h1>Proposal sponsorship (PDF)</h1>
  <p class="ph__sub">Calon sponsor yang mencentang "minta proposal" menerima tautan pribadi berumur 30 hari. Berkas disimpan di luar folder publik; setiap unggah dan unduh tercatat di audit log.</p></div>
</header>
<div class="dgrid">
  <div class="card">
    <div class="card__head"><h2>Berkas aktif</h2></div>
<?php if ($info) : ?>
    <div class="filebox"><span class="filebox__ico"><?= $this->Icon->i('file') ?></span><span><strong>Proposal-Sponsorship-70th-Teknik-Sipil-ITS.pdf</strong><span class="cell-sub"><?= h(number_format($info['size'] / 1024, 0, ',', '.')) ?> KB · SHA-256 <code><?= h(substr($info['sha256'], 0, 16)) ?>…</code></span></span></div>
    <?= $this->Form->create(null, ['url' => '/admin/proposal/unduh']) ?><button class="btn btn--ghost" type="submit"><?= $this->Icon->i('download') ?>Unduh (dicatat di audit)</button><?= $this->Form->end() ?>
<?php else : ?>
    <div class="empty"><?= $this->Icon->i('file') ?><p><strong>Belum ada proposal.</strong><br>Email balasan ke calon sponsor menyebut "proposal dikirim terpisah" sampai berkas diunggah.</p></div>
<?php endif; ?>
  </div>
  <div class="card">
    <div class="card__head"><h2><?= $info ? 'Ganti proposal' : 'Unggah proposal' ?></h2></div>
    <?= $this->Form->create(null, ['url' => '/admin/proposal/unggah', 'type' => 'file', 'data-confirm' => $info ? 'Ganti proposal aktif? Tautan yang sudah dikirim akan mengunduh berkas baru.' : null]) ?>
      <div class="field"><label for="proposal">Berkas PDF (maks. 15 MB) <span class="req">*</span></label><input id="proposal" type="file" name="proposal" accept="application/pdf" required></div>
      <button class="btn" type="submit"><?= $this->Icon->i('upload') ?><?= $info ? 'Unggah &amp; ganti' : 'Unggah' ?></button>
    <?= $this->Form->end() ?>
  </div>
</div>
