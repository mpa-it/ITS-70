<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\GalleryAlbum $a
 * @var array<string, string> $agendas
 */
$this->assign('title', 'Album baru');
?>
<header class="ph"><div><p class="ph__crumb"><a href="/admin/galeri">Galeri</a></p><h1>Album baru</h1><p class="ph__sub">Setelah disimpan, Anda dapat mengunggah foto.</p></div></header>
<div class="card">
<?= $this->Form->create($a, ['url' => '/admin/galeri/baru']) ?>
<?= $this->element('form_errors', ['entity' => $a]) ?>
<div class="fgrid">
  <div class="field full"><label for="f-t">Judul album <span class="req">*</span></label><input id="f-t" name="title" type="text" maxlength="180" required value="<?= h($a->get('title') ?? '') ?>"></div>
  <div class="field"><label for="f-d">Tanggal kegiatan</label><input id="f-d" name="event_date" type="date" value="<?= h($a->get('event_date') instanceof \Cake\I18n\Date ? $a->get('event_date')->format('Y-m-d') : '') ?>"></div>
  <div class="field"><label for="f-ag">Agenda terkait</label><select id="f-ag" name="agenda_slug"><option value="">— Tidak terkait agenda —</option><?php foreach ($agendas as $slug => $n) :
        ?><option value="<?= h($slug) ?>"><?= h($n) ?></option><?php
                                       endforeach; ?></select></div>
  <div class="field full"><label for="f-desc">Keterangan</label><textarea id="f-desc" name="description" rows="3" maxlength="3000"><?= h((string)$a->get('description')) ?></textarea></div>
</div>
<div class="savebar"><p><span class="req">*</span> wajib diisi</p><div><a class="btn btn--ghost" href="/admin/galeri">Batal</a><button class="btn" type="submit"><?= $this->Icon->i('check') ?>Buat album</button></div></div>
<?= $this->Form->end() ?>
</div>
