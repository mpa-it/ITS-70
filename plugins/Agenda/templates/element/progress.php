<?php
/**
 * Kemajuan rangkaian menuju puncak. Semua angka dari data agenda (status dihitung dari tanggal, WIB).
 * Ruas = satu agenda (lebar sama, tanpa gaya sebaris); batang waktu memakai <progress> bawaan peramban.
 *
 * @var \App\View\AppView $this
 * @var list<\Agenda\Model\Entity\Agenda> $agendas
 * @var array<int, string> $states
 * @var array{total:int, done:int, live:int, upcoming:int, percent:int, peak:?\Agenda\Model\Entity\Agenda, daysToPeak:?int, first:?\Cake\I18n\Date, timePercent:int} $progress
 * @var string|null $tone 'dark' untuk latar biru tua
 * @var string|null $uid akhiran id unik bila dipakai lebih dari sekali per halaman
 * @var string|null $current id agenda yang sedang dibuka (halaman rincian)
 */
use Agenda\Service\AgendaTimeline;
use App\Service\IdDate;

if ($progress['total'] === 0) {
    return;
}
$tone = ($tone ?? '') === 'dark' ? ' agprog--dark' : '';
$days = $progress['daysToPeak'];
$peak = $progress['peak'];
$headline = match (true) {
    $days === null => '',
    $days > 0 => $days . ' hari menuju puncak',
    $days === 0 => 'Hari puncak: hari ini',
    default => 'Rangkaian telah mencapai puncak',
};
?>
<section class="agprog<?= $tone ?>" aria-label="Kemajuan rangkaian agenda">
  <div class="agprog__head">
    <p class="agprog__big"><b class="num"><?= $progress['done'] ?></b><span>/ <?= $progress['total'] ?></span><small>agenda selesai</small></p>
    <dl class="agprog__legend">
      <div data-phase="done"><dt>Selesai</dt><dd><?= $progress['done'] ?></dd></div>
      <div data-phase="live"><dt>Sedang Berlangsung</dt><dd><?= $progress['live'] ?></dd></div>
      <div data-phase="soon"><dt>Akan Datang</dt><dd><?= $progress['upcoming'] ?></dd></div>
    </dl>
  </div>
  <ol class="agprog__track" aria-label="Status tiap agenda">
<?php foreach ($agendas as $a) :
    $st = $states[$a->id] ?? 'soon'; ?>
    <li data-state="<?= h($st) ?>"<?= isset($current) && (int)$current === $a->id ? ' aria-current="step"' : '' ?>><a href="/agenda/<?= h($a->slug) ?>"><span class="agprog__no"><?= sprintf('%02d', $a->seq) ?></span><span class="agprog__name"><?= h($a->short_title) ?></span><span class="visually-hidden">, <?= h(IdDate::long($a->starts_on)) ?>: <?= h(AgendaTimeline::LABEL[$st] ?? '') ?></span></a></li>
<?php endforeach; ?>
  </ol>
  <div class="agprog__time">
    <label for="agprog-<?= h($uid ?? 'utama') ?>">Perjalanan waktu<?= $progress['first'] ? ' sejak ' . h(IdDate::short($progress['first'])) : '' ?><?= $peak ? ' hingga ' . h(IdDate::short($peak->starts_on)) : '' ?></label>
    <progress id="agprog-<?= h($uid ?? 'utama') ?>" max="100" value="<?= $progress['timePercent'] ?>"><?= $progress['timePercent'] ?>%</progress>
    <p><b><?= $progress['timePercent'] ?>%</b><?= $headline !== '' ? ' · ' . h($headline) : '' ?></p>
  </div>
</section>
