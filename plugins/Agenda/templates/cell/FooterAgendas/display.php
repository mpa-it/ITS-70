<?php
/**
 * @var iterable<\Agenda\Model\Entity\Agenda> $agendas
 */
?>
<ul>
<?php foreach ($agendas as $a) : ?>
  <li><a href="/agenda/<?= h($a->slug) ?>"><?= h(explode(' · ', $a->title)[0]) ?></a></li>
<?php endforeach; ?>
</ul>
