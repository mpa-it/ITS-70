<?php
/**
 * @var \Cake\View\View $this
 * @var iterable<\Konten\Model\Entity\ContentItem> $items
 * @var string $filter
 * @var bool $canManage
 */
use App\Service\IdDate;
use Konten\Model\Entity\ContentItem;
?>
<h1>Kalender konten</h1>
<p>
<?php if ($canManage) :
    ?><a class="btn" href="/admin/konten/baru">Tambah konten</a> <?php
endif; ?>
<a href="/admin/konten">Semua</a>
<?php foreach (ContentItem::STATUSES as $k => $label) :
    ?> · <a href="/admin/konten?status=<?= h($k) ?>"<?= $filter === $k ? ' aria-current="true"' : '' ?>><?= h($label) ?></a><?php
endforeach; ?>
</p>
<div class="card"><table><thead><tr><th>Tanggal</th><th>Judul</th><th>Platform</th><th>Agenda</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($items as $i) : ?>
<tr><td><?= h(IdDate::long($i->scheduled_on)) ?></td><td><?= h($i->title) ?></td><td><?= h(ContentItem::PLATFORMS[$i->platform] ?? $i->platform) ?></td><td><?= h($i->agenda_slug ?? '-') ?></td><td><?= h(ContentItem::STATUSES[$i->status] ?? $i->status) ?></td>
<td><a href="/admin/konten/<?= (int)$i->id ?>/ubah">Ubah</a>
    <?php if ($canManage) :
        ?><?= $this->Form->create(null, ['url' => '/admin/konten/' . (int)$i->id . '/hapus', 'class' => 'inline']) ?><button class="btn btn--ghost" type="submit">Sembunyikan</button><?= $this->Form->end() ?><?php
    endif; ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
