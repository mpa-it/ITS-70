<?php
/**
 * @var \Cake\View\View $this
 * @var \Agenda\Model\Entity\Agenda $agenda
 */
$this->assign('title', 'Ubah agenda');
?>
<h1>Ubah agenda <?= sprintf('%02d', $agenda->seq) ?></h1>
<div class="card">
<?= $this->Form->create($agenda, ['url' => '/admin/agenda/' . (int)$agenda->id . '/ubah']) ?>
<?= $this->element('form_errors', ['entity' => $agenda]) ?>
<?= $this->Form->hidden('version', ['value' => $agenda->version]) ?>
<div class="field"><label for="title">Judul</label><?= $this->Form->text('title', ['id' => 'title', 'required' => true, 'maxlength' => 160]) ?></div>
<div class="field"><label for="short_title">Judul singkat</label><?= $this->Form->text('short_title', ['id' => 'short_title', 'required' => true, 'maxlength' => 80]) ?></div>
<div class="field"><label for="starts_on">Tanggal</label><?= $this->Form->date('starts_on', ['id' => 'starts_on', 'required' => true, 'value' => $agenda->starts_on->format('Y-m-d')]) ?></div>
<div class="field"><label for="venue">Lokasi</label><?= $this->Form->text('venue', ['id' => 'venue', 'required' => true, 'maxlength' => 160]) ?></div>
<div class="field"><label for="time_text">Waktu (opsional, mis. 08.00-12.00 WIB)</label><?= $this->Form->text('time_text', ['id' => 'time_text', 'maxlength' => 80]) ?></div>
<div class="field"><label for="note">Catatan singkat</label><?= $this->Form->text('note', ['id' => 'note', 'maxlength' => 255]) ?></div>
<div class="field"><label for="body">Uraian (pisahkan paragraf dengan baris kosong)</label><?= $this->Form->textarea('body', ['id' => 'body', 'rows' => 8]) ?></div>
<div class="field"><label><input type="hidden" name="is_peak" value="0"><input type="checkbox" name="is_peak" value="1"<?= $agenda->is_peak ? ' checked' : '' ?>> Puncak acara</label></div>
<div class="field"><label><input type="hidden" name="published" value="0"><input type="checkbox" name="published" value="1"<?= $agenda->published ? ' checked' : '' ?>> Terbit</label></div>
<button class="btn" type="submit">Simpan</button>
<?= $this->Form->end() ?>
</div>
