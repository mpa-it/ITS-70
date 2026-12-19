<?php
/**
 * Formulir lengkap konten, dikelompokkan per bagian. Kanal & PIC berupa pilihan ganda (chip).
 *
 * @var \App\View\AppView $this
 * @var \Konten\Model\Entity\ContentItem $item
 * @var array<int, string> $pillars
 * @var array<int, string> $pics
 * @var array<int, string> $allPics
 * @var array<string, string> $agendas
 * @var string $back
 */
use Konten\Model\Entity\ContentItem;

$sel = static function (string $name, array $opts, ?string $cur, string $empty = ''): string {
    $o = $empty !== '' ? '<option value="">' . h($empty) . '</option>' : '';
    foreach ($opts as $k => $label) {
        $o .= '<option value="' . h((string)$k) . '"' . ((string)$cur === (string)$k ? ' selected' : '') . '>' . h($label) . '</option>';
    }

    return '<select id="f-' . $name . '" name="' . $name . '">' . $o . '</select>';
};
$chosenCh = $item->channelList();
$chosenPic = $item->picIdList();
// PIC nonaktif yang sudah terpasang tetap ditampilkan agar tidak hilang saat disimpan
$picOpts = $pics;
foreach ($chosenPic as $pid) {
    if (!isset($picOpts[$pid]) && isset($allPics[$pid])) {
        $picOpts[$pid] = $allPics[$pid] . ' (nonaktif)';
    }
}
$v = static fn(?string $s): string => h((string)$s);
?>
<?= $this->element('form_errors', ['entity' => $item]) ?>
<?php if (!$item->isNew()) :
    ?><input type="hidden" name="version" value="<?= (int)$item->version ?>"><?php
endif; ?>
<input type="hidden" name="back" value="<?= h($back) ?>">
<input type="hidden" name="channels" value=""><input type="hidden" name="pic_ids" value="">

<section class="fsec">
  <div class="fsec__intro"><h2>Rencana</h2><p>Apa yang tayang dan kapan.</p></div>
  <div class="fgrid">
    <div class="field full"><label for="f-title">Judul / brief <span class="req">*</span></label><input id="f-title" name="title" type="text" maxlength="160" required value="<?= $v($item->title ?? '') ?>"></div>
    <div class="field"><label for="f-date">Tanggal tayang <span class="req">*</span></label><input id="f-date" type="date" name="scheduled_on" required value="<?= h($item->scheduled_on?->format('Y-m-d') ?? '') ?>"></div>
    <div class="field"><label for="f-status">Status</label><?= $sel('status', ContentItem::STATUSES, $item->status ?? 'todo') ?></div>
    <div class="field"><label for="f-topic">Topik</label><input id="f-topic" name="topic" type="text" maxlength="200" value="<?= $v($item->topic) ?>"></div>
    <div class="field"><label for="f-agenda_slug">Terkait agenda</label><?= $sel('agenda_slug', $agendas, $item->agenda_slug, '— Tidak terkait agenda —') ?></div>
  </div>
</section>

<section class="fsec">
  <div class="fsec__intro"><h2>Klasifikasi</h2><p>Pilar, kanal, format, dan penanggung jawab.</p></div>
  <div class="fgrid">
    <div class="field"><label for="f-pillar_id">Pilar</label><?= $sel('pillar_id', $pillars, $item->pillar_id !== null ? (string)$item->pillar_id : null, '— Pilih pilar —') ?></div>
    <div class="field"><label for="f-sub">Sub-pilar</label><input id="f-sub" name="sub_pillar" type="text" maxlength="60" value="<?= $v($item->sub_pillar) ?>"></div>
    <fieldset class="field full"><legend class="lbl-like">Kanal <span class="req">*</span></legend>
      <div class="picks"><?php foreach (ContentItem::CHANNELS as $k => $n) :
            ?><label class="pick"><input type="checkbox" name="channels[]" value="<?= h($k) ?>"<?= in_array($k, $chosenCh, true) ? ' checked' : '' ?>><span><?= h($n) ?></span></label><?php
                         endforeach; ?></div>
      <?php if (!$chosenCh && !$item->isNew()) :
            ?><span class="hint">Platform tersimpan: <?= h(ContentItem::PLATFORMS[$item->platform] ?? $item->platform) ?>.</span><?php
      endif; ?>
    </fieldset>
    <div class="field full"><label for="f-format">Detail kanal / format</label><input id="f-format" name="format_detail" type="text" maxlength="200" value="<?= $v($item->format_detail) ?>"><span class="hint">Mis. carousel 5 slide, reels 30 detik.</span></div>
    <fieldset class="field full"><legend class="lbl-like">PIC</legend>
      <?php if (!empty($lockPic)) :
            ?><span class="hint">PIC: <?= h(implode(', ', array_map(static fn(int $pid): string => $allPics[$pid] ?? '', $chosenPic)) ?: '–') ?>. Perubahan PIC dilakukan oleh Admin.</span><?php
      elseif ($picOpts === []) :
            ?><span class="hint">Belum ada PIC. Tambahkan di menu Pilar &amp; PIC.</span><?php
      else :
            ?><div class="picks"><?php foreach ($picOpts as $id => $n) :
    ?><label class="pick"><input type="checkbox" name="pic_ids[]" value="<?= (int)$id ?>"<?= in_array($id, $chosenPic, true) ? ' checked' : '' ?>><span><?= h($n) ?></span></label><?php
            endforeach; ?></div><?php
      endif; ?>
    </fieldset>
  </div>
</section>

<section class="fsec">
  <div class="fsec__intro"><h2>Isi &amp; arahan</h2><p>Brief untuk desainer/videografer dan ajakan bertindak.</p></div>
  <div class="fgrid">
    <div class="field full"><label for="f-cta">CTA (ajakan bertindak)</label><input id="f-cta" name="cta" type="text" maxlength="255" value="<?= $v($item->cta) ?>"></div>
    <div class="field full"><label for="f-notes">Catatan / brief</label><textarea id="f-notes" name="notes" rows="4" maxlength="5000"><?= $v($item->notes) ?></textarea></div>
    <div class="field full"><label for="f-rev">Catatan revisi</label><textarea id="f-rev" name="revision_notes" rows="3" maxlength="5000"><?= $v($item->revision_notes) ?></textarea></div>
    <div class="field full"><label for="f-caption">Caption</label><textarea id="f-caption" name="caption" rows="4" maxlength="5000"><?= $v($item->caption) ?></textarea></div>
  </div>
</section>

<section class="fsec">
  <div class="fsec__intro"><h2>Tautan</h2><p>Draf, referensi, dan unggahan yang sudah terbit.</p></div>
  <div class="fgrid">
    <div class="field"><label for="f-ld">Link draf</label><input id="f-ld" name="link_draft" type="url" maxlength="500" placeholder="https://" value="<?= $v($item->link_draft) ?>"></div>
    <div class="field"><label for="f-lr">Link referensi</label><input id="f-lr" name="link_ref" type="url" maxlength="500" placeholder="https://" value="<?= $v($item->link_ref) ?>"></div>
    <div class="field full"><label for="f-lp">Link terbit</label><input id="f-lp" name="link_published" type="url" maxlength="500" placeholder="https://" value="<?= $v($item->link_published) ?>"><?php if ($item->link_published) :
        ?><a class="hint" href="<?= $v($item->link_published) ?>" rel="noopener noreferrer" target="_blank">Buka unggahan</a><?php
                                                                                                                                                                 endif; ?></div>
  </div>
</section>

<div class="savebar"><p><span class="req">*</span> wajib diisi</p><div><a class="btn btn--ghost" href="<?= h($back) ?>">Batal</a><button class="btn" type="submit"><?= $this->Icon->i('check') ?>Simpan</button></div></div>
