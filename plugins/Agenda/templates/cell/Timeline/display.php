<?php
/**
 * @var \App\View\AppView $this
 * @var list<\Agenda\Model\Entity\Agenda> $agendas
 * @var array<int, string> $states
 * @var array<string, string> $labels
 * @var array{total:int, done:int, live:int, upcoming:int, percent:int, peak:?\Agenda\Model\Entity\Agenda, daysToPeak:?int, first:?\Cake\I18n\Date, timePercent:int} $progress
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
<?= $this->element('Agenda.progress', ['agendas' => $agendas, 'states' => $states, 'progress' => $progress, 'uid' => 'beranda']) ?>
<svg class="span-graphic" viewBox="0 20 1200 230" role="img" aria-label="Lini masa <?= $n ?> agenda, digambar sebagai jembatan lengkung">
<path class="arch" pathLength="1" d="M40 170 Q600 -60 1160 170"/><line class="deck" x1="20" y1="170" x2="1180" y2="170"/>
<?php foreach ($agendas as $i => $a) :
    $x = 100 + (int)round($i * $step);
    $t = ($x - 40) / 1120;
    $y = 170 - 460 * $t + 460 * $t * $t;
    $state = $states[$a->id];
    $cls = ['done' => 'node node--done', 'live' => 'node node--live', 'next' => 'node node--next', 'peak' => 'node node--peak'][$state] ?? 'node';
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
    <?php endif; ?>
    <?= $this->element('Agenda.agenda_item', ['a' => $a, 'state' => $states[$a->id], 'label' => $labels[$states[$a->id]]]) ?>
<?php endforeach; ?>
</ol>
<p class="tl__more"><a class="btn btn--outline" href="/agenda">Lihat halaman agenda lengkap</a></p>
