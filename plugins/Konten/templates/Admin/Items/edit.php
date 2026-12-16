<?php
/**
 * @var \App\View\AppView $this
 * @var \Konten\Model\Entity\ContentItem $item
 * @var string $back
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
