<?php
/**
 * @var \Cake\View\View $this
 * @var \Konten\Model\Entity\ContentItem $item
 */
?>
<h1>Ubah konten</h1>
<div class="card"><?= $this->Form->create($item, ['url' => '/admin/konten/' . (int)$item->id . '/ubah']) ?><?= $this->element('Konten.item_form', ['item' => $item]) ?><?= $this->Form->end() ?></div>
