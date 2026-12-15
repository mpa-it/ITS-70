<?php
/**
 * @var \Cake\View\View $this
 * @var array{size:int, sha256:string}|null $info
 */
$this->assign('title', 'Proposal');
?>
<h1>Proposal sponsorship (PDF)</h1>
<div class="card">
<?php if ($info) : ?>
<p>Berkas aktif: <?= h(number_format($info['size'] / 1024, 0, ',', '.')) ?> KB · SHA-256 <code><?= h(substr($info['sha256'], 0, 16)) ?>…</code></p>
    <?= $this->Form->create(null, ['url' => '/admin/proposal/unduh', 'class' => 'inline']) ?><button class="btn btn--ghost" type="submit">Unduh (dicatat di audit)</button><?= $this->Form->end() ?>
<?php else : ?>
<p>Belum ada proposal. Tautan di e-mail balasan akan berbunyi "proposal dikirim terpisah" sampai berkas diunggah.</p>
<?php endif; ?>
</div>
<div class="card">
<?= $this->Form->create(null, ['url' => '/admin/proposal/unggah', 'type' => 'file']) ?>
<div class="field"><label for="proposal">Unggah PDF baru (maks. 15 MB)</label><input id="proposal" type="file" name="proposal" accept="application/pdf" required></div>
<button class="btn" type="submit">Unggah &amp; ganti</button>
<?= $this->Form->end() ?>
<p>Berkas disimpan di luar folder publik dan hanya dapat diunduh lewat tautan bertanda tangan atau tombol ini.</p>
</div>
