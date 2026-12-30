<?php
/**
 * Aksi per baris/kartu: satu tombol utama yang jelas, sisanya (termasuk yang berisiko) di menu "Lainnya".
 * Item berupa tautan ('url') atau formulir POST ('post', opsional 'confirm', 'fields', 'danger').
 *
 * @var \App\View\AppView $this
 * @var array<string, mixed>|null $primary
 * @var list<array<string, mixed>> $items
 * @var string $who nama baris, dibacakan pembaca layar (mis. judul konten)
 */
$primary = $primary ?? null;
// Hanya item menu yang valid: variabel tampilan halaman bernama $items (mis. daftar entitas) ikut terwarisi ke elemen.
$items = array_values(array_filter((array)($items ?? []), static fn($it): bool => is_array($it) && isset($it['label'])));
$who = (string)($who ?? '');
$sr = $who !== '' ? '<span class="visually-hidden"> ' . h($who) . '</span>' : '';
$form = function (array $it, string $btnClass, bool $icon) use ($sr): string {
    $out = $this->Form->create(null, ['url' => $it['post'], 'class' => 'rowact__form'] + (!empty($it['confirm']) ? ['data-confirm' => $it['confirm']] : []));
    foreach ((array)($it['fields'] ?? []) as $k => $v) {
        $out .= '<input type="hidden" name="' . h((string)$k) . '" value="' . h((string)$v) . '">';
    }
    $ico = !empty($it['icon']) ? $this->Icon->i((string)$it['icon']) : '';
    if ($icon) {
        $label = '<span><b>' . h($it['label']) . '</b>' . $sr . (!empty($it['hint']) ? '<small>' . h($it['hint']) . '</small>' : '') . '</span>';
    } else {
        $label = h($it['label']) . $sr;
    }

    return $out . '<button class="' . $btnClass . '" type="submit" role="' . ($icon ? 'menuitem' : 'button') . '">' . $ico . $label . '</button>' . $this->Form->end();
};
?>
<div class="rowact">
<?php if ($primary !== null) : ?>
    <?php if (isset($primary['post'])) : ?>
        <?= $form($primary, 'btn btn--ghost btn--sm', false) ?>
    <?php else : ?>
    <a class="btn btn--ghost btn--sm" href="<?= h($primary['url']) ?>"<?= !empty($primary['external']) ? ' rel="noopener"' : '' ?>><?= !empty($primary['icon']) ? $this->Icon->i($primary['icon']) : '' ?><?= h($primary['label']) ?><?= $sr ?></a>
    <?php endif; ?>
<?php endif; ?>
<?php if ($items !== []) : ?>
  <details class="menu menu--float">
    <summary class="btn btn--ghost btn--sm" aria-haspopup="menu"><?= h($primary === null ? 'Aksi' : 'Lainnya') ?><?= $sr ?><?= $this->Icon->i('chev-down') ?></summary>
    <div class="menu__list" role="menu">
    <?php foreach ($items as $it) : ?>
        <?php if (isset($it['post'])) : ?>
            <?= $form($it, 'menu__item' . (!empty($it['danger']) ? ' menu__item--danger' : ''), true) ?>
        <?php else : ?>
      <a role="menuitem" class="menu__item<?= !empty($it['danger']) ? ' menu__item--danger' : '' ?>" href="<?= h($it['url']) ?>"<?= !empty($it['external']) ? ' rel="noopener"' : '' ?>>
            <?= !empty($it['icon']) ? $this->Icon->i($it['icon']) : '' ?><span><b><?= h($it['label']) ?></b><?= $sr ?><?= !empty($it['hint']) ? '<small>' . h($it['hint']) . '</small>' : '' ?></span>
      </a>
        <?php endif; ?>
    <?php endforeach; ?>
    </div>
  </details>
<?php endif; ?>
</div>
