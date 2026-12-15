<?php
/**
 * @var list<\Agenda\Model\Entity\Agenda> $agendas
 * @var array<int, string> $states
 * @var array<string, string> $labels
 */
use App\Service\IdDate;

$n = count($agendas);
if ($n === 0) {
    return;
}
$step = $n > 1 ? 1000 / ($n - 1) : 0;
$kini = null;
foreach ($agendas as $i => $a) {
    if ($states[$a->id] !== 'done') {
        $kini = max(60, 100 + (int)round(($i - 0.5) * $step));
        break;
    }
}
?>
<svg class="span-graphic" viewBox="0 20 1200 230" role="img" aria-label="Lini masa <?= $n ?> agenda, digambar sebagai jembatan lengkung">
<path class="arch" pathLength="1" d="M40 170 Q600 -60 1160 170"/><line class="deck" x1="20" y1="170" x2="1180" y2="170"/>
<?php foreach ($agendas as $i => $a) :
    $x = 100 + (int)round($i * $step);
    $t = ($x - 40) / 1120;
    $y = 170 - 460 * $t + 460 * $t * $t;
    $state = $states[$a->id];
    $cls = ['done' => 'node node--done', 'next' => 'node node--next', 'peak' => 'node node--peak'][$state] ?? 'node';
    $r = $state === 'peak' ? 13 : 9; ?>
<line class="hanger" x1="<?= $x ?>" y1="<?= round($y, 1) ?>" x2="<?= $x ?>" y2="170"/>
<circle class="<?= $cls ?>" cx="<?= $x ?>" cy="170" r="<?= $r ?>"/>
<text class="lbl lbl--no" x="<?= $x ?>" y="208"><?= sprintf('%02d', $a->seq) ?></text>
<text class="lbl" x="<?= $x ?>" y="228"><?= h(IdDate::short($a->starts_on)) ?></text>
<?php endforeach; ?>
<?php if ($kini !== null) : ?>
<path class="now" d="M<?= $kini ?> 150 l7 -9 l-7 -9 l-7 9 z"/><text class="now-lbl" x="<?= $kini ?>" y="122">KINI</text>
<?php endif; ?>
</svg>
<ol class="tl" data-reveal="fade">
<?php $year = null; foreach ($agendas as $a) :
    $y = $a->starts_on->format('Y');
    if ($y !== $year) :
        $year = $y; ?>
<li class="tl__year" aria-hidden="true"><?= h($y) ?></li>
    <?php endif;
    $state = $states[$a->id];
    $time = trim((string)($a->time_text ?? '')); ?>
<li class="tl__item" data-state="<?= h($state) ?>"><a class="tl__card" href="/agenda/<?= h($a->slug) ?>">
<span class="tl__date"><b class="tl__day"><?= h($a->starts_on->format('j')) ?></b><span class="tl__mon"><?= h(IdDate::month($a->starts_on)) ?></span><span class="tl__wd"><?= h(IdDate::weekday($a->starts_on)) ?></span></span>
<span class="tl__body"><span class="tl__top"><span class="tl__no">Agenda <?= sprintf('%02d', $a->seq) ?></span><span class="tl__chip"><?= h($labels[$state]) ?></span></span>
<span class="tl__title"><?= h($a->title) ?></span>
    <?= $a->note ? '<span class="tl__desc">' . h($a->note) . '</span>' : '' ?>
<span class="tl__meta"><span><i class="ico ico--pin" aria-hidden="true"></i><span class="visually-hidden">Lokasi: </span><?= h($a->venue) ?></span><span><i class="ico ico--clock" aria-hidden="true"></i><span class="visually-hidden">Waktu: </span><?= $time !== '' ? h($time) : 'Waktu diumumkan panitia' ?></span></span></span>
<span class="tl__arrow" aria-hidden="true">→</span></a></li>
<?php endforeach; ?>
</ol>
