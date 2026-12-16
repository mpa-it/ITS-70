<?php
/**
 * @var \App\View\AppView $this
 * @var array<string, list<\Sponsorship\Model\Entity\Sponsor>> $groups
 * @var string $mode
 * @var int $count
 */
if ($count === 0) {
    return;
}
$order = ['xl', 'l', 'm', 's', 'name'];
$title = $mode === 'agenda' ? 'Mitra agenda ini' : ($mode === 'sponsorship' ? 'Sponsor yang telah bergabung' : 'Didukung oleh');
?>
<section class="showcase showcase--<?= h($mode) ?>" aria-labelledby="judul-mitra-<?= h($mode) ?>">
  <div class="wrap">
    <p class="eyebrow" id="judul-mitra-<?= h($mode) ?>"><?= h($title) ?></p>
<?php foreach ($order as $size) :
    if (empty($groups[$size])) {
        continue;
    } ?>
    <ul class="showcase__row showcase__row--<?= h($size) ?>">
    <?php foreach ($groups[$size] as $s) :
        $inner = $s->logo_file && $size !== 'name'
            ? '<img src="/uploads/sponsor/' . h($s->logo_file) . '" alt="' . h($s->name) . '" loading="lazy" decoding="async">'
            : '<span class="showcase__name">' . h($s->name) . '</span>'; ?>
      <li><?= $s->website ? '<a href="/mitra/' . (int)$s->id . '" rel="sponsored noopener" title="' . h($s->name) . '">' . $inner . '</a>' : '<span title="' . h($s->name) . '">' . $inner . '</span>' ?></li>
    <?php endforeach; ?>
    </ul>
<?php endforeach; ?>
  </div>
</section>
