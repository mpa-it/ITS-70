<?php
/**
 * @var \App\View\AppView $this
 * @var \Konten\Model\Entity\ContentItem $item
 * @var string $back
 * @var bool $canManage
 */
$this->assign('title', 'Ubah konten');
?>
<header class="ph">
  <div><p class="ph__crumb"><a href="<?= h($back) ?>">Kalender Konten</a></p><h1>Ubah konten</h1>
  <?php if (!$item->isNew()) :
        ?><p class="ph__sub">Versi <?= (int)$item->version ?> · bila dua orang mengubah bersamaan, penyimpanan kedua ditolak agar tidak saling menimpa.</p><?php
  endif; ?></div>
</header>
<div class="card"><?= $this->Form->create($item, ['url' => '/admin/konten/' . (int)$item->id . '/ubah']) ?><?= $this->element('Konten.item_form', ['item' => $item]) ?><?= $this->Form->end() ?></div>
<?php if (!$item->isNew() && $canManage) : ?>
<div class="card">
  <h2>Arsipkan konten</h2>
  <p class="muted">Konten pindah ke Arsip: hilang dari kalender dan daftar aktif, tetapi tetap tersimpan dan bisa dikembalikan kapan saja.</p>
    <?= $this->Form->create(null, ['url' => '/admin/konten/' . (int)$item->id . '/arsip', 'data-confirm' => 'Arsipkan "' . $item->title . '"?']) ?>
  <input type="hidden" name="back" value="<?= h($back) ?>">
  <button class="btn btn--ghost" type="submit"><?= $this->Icon->i('layers') ?>Arsipkan konten</button>
    <?= $this->Form->end() ?>
</div>
<div class="card">
  <h2>Hapus konten</h2>
  <p class="muted">Konten hilang dari kalender dan daftar. Datanya tidak dihapus permanen (hapus-lunak) dan tercatat di audit log.</p>
    <?= $this->Form->create(null, ['url' => '/admin/konten/' . (int)$item->id . '/hapus', 'data-confirm' => 'Hapus "' . $item->title . '" dari Kalender Konten?']) ?>
  <input type="hidden" name="back" value="<?= h($back) ?>">
  <button class="btn btn--danger" type="submit"><?= $this->Icon->i('trash') ?>Hapus konten</button>
    <?= $this->Form->end() ?>
</div>
<?php endif; ?>
