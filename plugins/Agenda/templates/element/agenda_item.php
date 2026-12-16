<?php
/**
 * Satu kartu agenda (dipakai linimasa beranda dan halaman /agenda).
 * @var \App\View\AppView $this
 * @var \Agenda\Model\Entity\Agenda $a
 * @var string $state
 * @var string $label
 * @var bool|null $ics
 * @var string|null $hl tingkat judul (h3 bawaan)
 * @var bool|null $thumb tampilkan gambar banner kecil (halaman /agenda)
 */
use Agenda\Service\AgendaTimeline;
use App\Service\IdDate;

$label = AgendaTimeline::LABEL[$state] ?? $label;
$badge = AgendaTimeline::BADGE[$state] ?? null;
$multi = $a->isMultiDay();

$hl = in_array($hl ?? 'h3', ['h3', 'h4'], true) ? ($hl ?? 'h3') : 'h3';
$time = trim((string)($a->time_text ?? ''));
?>
<li class="tl__item" data-state="<?= h($state) ?>">
  <article class="tl__card<?= !empty($thumb) ? ' tl__card--thumb' : '' ?>">
    <?php if (!empty($thumb)) :
        $bn = $a->banner(); ?><img class="tl__thumb tl__thumb--<?= h($a->focus()) ?>" src="<?= h($bn['small']) ?>" alt="" width="320" height="200" loading="lazy" decoding="async"><?php
    endif; ?>
    <p class="tl__date"><b class="tl__day"><?= h($a->starts_on->format('j')) ?></b><span class="tl__mon"><?= h(IdDate::month($a->starts_on)) ?> <?= h($a->starts_on->format('Y')) ?></span><span class="tl__wd"><?= $multi ? 's.d. ' . h(IdDate::short($a->lastDay())) : h(IdDate::weekday($a->starts_on)) ?></span></p>
    <div class="tl__body">
      <p class="tl__top"><span class="tl__ico"><?= $this->Icon->agenda($a->slug) ?></span><span class="tl__no">Agenda <?= sprintf('%02d', $a->seq) ?></span><span class="tl__chip"><?= $state === 'live' ? '<span class="pulse" aria-hidden="true"></span>' : '' ?><?= h($label) ?></span><?= $badge ? '<span class="tl__badge tl__badge--' . h($state) . '">' . h($badge) . '</span>' : '' ?></p>
      <<?= $hl ?> class="tl__title"><a class="tl__link" href="/agenda/<?= h($a->slug) ?>"><?= h($a->title) ?></a></<?= $hl ?>>
      <?php if ($a->note) :
            ?><p class="tl__desc"><?= h($a->note) ?></p><?php
      endif; ?>
      <p class="tl__meta"><span><?= $this->Icon->i('pin') ?><span class="visually-hidden">Lokasi: </span><?= h($a->venue) ?></span><?php if ($time !== '' || $state !== 'done') :
            ?><span><?= $this->Icon->i('clock') ?><span class="visually-hidden">Waktu: </span><?= $time !== '' ? h($time) : 'Waktu diumumkan panitia' ?></span><?php
                                endif; ?></p>
    </div>
    <p class="tl__actions">
      <?php if (!empty($ics) && $state !== 'done' && $state !== 'live') :
            ?><a class="tl__ics" href="/agenda/<?= h($a->slug) ?>/kalender.ics" download><?= $this->Icon->i('calendar') ?><span>Simpan ke kalender<span class="visually-hidden">: <?= h($a->title) ?></span></span></a><?php
      endif; ?>
      <span class="tl__arrow" aria-hidden="true"><?= $this->Icon->i('arrow-right') ?></span>
    </p>
  </article>
</li>
