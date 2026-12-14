<?php
/**
 * @var \Cake\View\View $this
 * @var \Konten\Model\Entity\ContentItem $item
 */
use Konten\Model\Entity\ContentItem;

$sel = static function (string $name, array $opts, ?string $cur): string {
    $o = '';
    foreach ($opts as $k => $label) {
        $o .= '<option value="' . h((string)$k) . '"' . ((string)$cur === (string)$k ? ' selected' : '') . '>' . h($label) . '</option>';
    }

    return '<select id="' . $name . '" name="' . $name . '">' . $o . '</select>';
};
?>
<?= $this->element('form_errors', ['entity' => $item]) ?>
<?php if (!$item->isNew()) :
    ?><input type="hidden" name="version" value="<?= (int)$item->version ?>"><?php
endif; ?>
<div class="field"><label for="title">Judul</label><?= $this->Form->text('title', ['id' => 'title', 'required' => true, 'maxlength' => 160]) ?></div>
<div class="field"><label for="platform">Platform</label><?= $sel('platform', ContentItem::PLATFORMS, $item->platform ?? 'instagram') ?></div>
<div class="field"><label for="scheduled_on">Tanggal tayang</label><input id="scheduled_on" type="date" name="scheduled_on" required value="<?= h($item->scheduled_on?->format('Y-m-d') ?? '') ?>"></div>
<div class="field"><label for="status">Status</label><?= $sel('status', ContentItem::STATUSES, $item->status ?? 'idea') ?></div>
<div class="field"><label for="agenda_slug">Terkait agenda (slug, opsional)</label><?= $this->Form->text('agenda_slug', ['id' => 'agenda_slug', 'maxlength' => 80]) ?></div>
<div class="field"><label for="caption">Caption</label><?= $this->Form->textarea('caption', ['id' => 'caption', 'rows' => 5]) ?></div>
<div class="field"><label for="notes">Catatan internal</label><?= $this->Form->textarea('notes', ['id' => 'notes', 'rows' => 3]) ?></div>
<button class="btn" type="submit">Simpan</button>
