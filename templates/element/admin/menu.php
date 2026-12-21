<?php
/**
 * Menu tarik-turun untuk aksi di kepala halaman admin (details/summary: berfungsi tanpa JavaScript).
 *
 * @var \App\View\AppView $this
 * @var string $label teks tombol
 * @var string $icon nama ikon
 * @var list<array{label:string, url:string, icon?:string, hint?:string, danger?:bool}> $items
 */
?>
<details class="menu">
  <summary class="btn btn--ghost" aria-haspopup="menu"><?= $this->Icon->i($icon) ?><?= h($label) ?><?= $this->Icon->i('chev-down') ?></summary>
  <div class="menu__list" role="menu">
<?php foreach ($items as $it) : ?>
    <a role="menuitem" class="menu__item<?= !empty($it['danger']) ? ' menu__item--danger' : '' ?>" href="<?= h($it['url']) ?>">
      <?= $this->Icon->i($it['icon'] ?? 'chev-right') ?>
      <span><b><?= h($it['label']) ?></b><?php if (!empty($it['hint'])) : ?><small><?= h($it['hint']) ?></small><?php endif; ?></span>
    </a>
<?php endforeach; ?>
  </div>
</details>
