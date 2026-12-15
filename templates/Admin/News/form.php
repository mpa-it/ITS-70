<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\NewsPost $p
 * @var array<string, string> $agendas
 * @var bool $canPublish
 */
use App\Model\Entity\NewsPost;

$isNew = $p->isNew();
$this->assign('title', $isNew ? 'Tulis berita' : 'Ubah berita');
$statuses = NewsPost::STATUSES;
if (!$canPublish && $p->status !== 'published') {
    unset($statuses['published']);
}
$when = $p->published_at ? $p->published_at->setTimezone('Asia/Jakarta')->format('Y-m-d\TH:i') : '';
$coverErr = $p->getError('cover');
?>
<header class="ph"><div><p class="ph__crumb"><a href="/admin/berita">Berita</a></p><h1><?= $isNew ? 'Tulis berita' : h($p->title) ?></h1>
<?= !$isNew ? '<p class="ph__sub">Alamat: <code>/berita/' . h($p->slug) . '</code> · versi ' . (int)$p->version . '</p>' : '' ?></div>
<?= !$isNew && $p->status === 'published' ? '<div class="ph__actions"><a class="btn btn--ghost" href="/berita/' . h($p->slug) . '" rel="noopener">' . $this->Icon->i('eye') . 'Lihat di situs</a></div>' : '' ?></header>
<div class="card">
<?= $this->Form->create($p, ['url' => $isNew ? '/admin/berita/baru' : '/admin/berita/' . (int)$p->id . '/ubah', 'type' => 'file']) ?>
<?= $this->element('form_errors', ['entity' => $p]) ?>
<?= !$isNew ? '<input type="hidden" name="version" value="' . (int)$p->version . '">' : '' ?>
<section class="fsec">
  <div class="fsec__intro"><h2>Judul &amp; ringkasan</h2><p>Judul singkat dan jelas; ringkasan tampil di kartu berita dan pratinjau tautan.</p></div>
  <div class="fgrid">
    <div class="field full"><label for="f-title">Judul <span class="req">*</span></label><input id="f-title" name="title" type="text" maxlength="180" required value="<?= h($p->title ?? '') ?>"></div>
    <div class="field full"><label for="f-ex">Ringkasan</label><textarea id="f-ex" name="excerpt" rows="2" maxlength="300"><?= h($p->excerpt ?? '') ?></textarea><span class="hint">Maks. 300 karakter. Kosong = diambil dari kalimat awal isi.</span></div>
    <?php if (!$isNew) :
        ?><div class="field full"><input type="hidden" name="slug_baru" value="0"><input id="f-slug" type="checkbox" name="slug_baru" value="1"><label for="f-slug">Perbarui alamat (slug) dari judul baru</label></div><?php
    endif; ?>
  </div>
</section>
<section class="fsec">
  <div class="fsec__intro"><h2>Isi</h2><p>Teks biasa. Pisahkan paragraf dengan baris kosong.</p></div>
  <div class="fgrid"><div class="field full"><label for="f-body">Isi berita</label><textarea id="f-body" name="body" rows="14" maxlength="30000"><?= h($p->body ?? '') ?></textarea></div></div>
</section>
<section class="fsec">
  <div class="fsec__intro"><h2>Foto sampul</h2><p>JPG/PNG/WebP maks. 8 MB; diperkecil otomatis, lokasi GPS di foto dihapus.</p></div>
  <div class="fgrid">
    <div class="field full"><label for="f-cover">Foto sampul<?= $p->cover_file ? ' (unggah untuk mengganti)' : '' ?></label>
      <?= $p->cover_file ? '<img class="logo-preview" src="/uploads/berita/' . h(str_replace('.jpg', '-k.jpg', $p->cover_file)) . '" alt="Sampul saat ini" width="220" height="124">' : '' ?>
      <input id="f-cover" name="cover" type="file" accept="image/jpeg,image/png,image/webp">
      <?= $coverErr ? '<span class="error-message">' . h((string)array_values($coverErr)[0]) . '</span>' : '' ?></div>
    <div class="field full"><label for="f-alt">Keterangan foto</label><input id="f-alt" name="cover_alt" type="text" maxlength="200" value="<?= h($p->cover_alt ?? '') ?>"><span class="hint">Jelaskan isi foto (untuk pembaca layar dan keterangan di bawah foto).</span></div>
    <?php if ($p->cover_file) :
        ?><div class="field"><input type="hidden" name="hapus_sampul" value="0"><input id="f-rm" type="checkbox" name="hapus_sampul" value="1"><label for="f-rm">Hapus sampul</label></div><?php
    endif; ?>
  </div>
</section>
<section class="fsec">
  <div class="fsec__intro"><h2>Terbit</h2><p><?= $canPublish ? 'Atur status dan waktu terbit (bisa dijadwalkan).' : 'Pilih "Siap ditinjau" bila sudah selesai; Admin akan menerbitkan.' ?></p></div>
  <div class="fgrid">
    <div class="field"><label for="f-status">Status</label><select id="f-status" name="status"><?php foreach ($statuses as $k => $label) :
        ?><option value="<?= h($k) ?>"<?= ($p->status ?? 'draft') === $k ? ' selected' : '' ?>><?= h($label) ?></option><?php
                                                                         endforeach; ?></select></div>
    <?php if ($canPublish) :
        ?><div class="field"><label for="f-when">Waktu terbit (WIB)</label><input id="f-when" type="datetime-local" name="published_at" value="<?= h($when) ?>"><span class="hint">Kosong = sekarang. Isi waktu mendatang untuk menjadwalkan.</span></div><?php
    endif; ?>
    <div class="field full"><label for="f-ag">Agenda terkait</label><select id="f-ag" name="agenda_slug"><option value="">— Tidak terkait agenda —</option><?php foreach ($agendas as $slug => $n) :
        ?><option value="<?= h($slug) ?>"<?= $p->agenda_slug === $slug ? ' selected' : '' ?>><?= h($n) ?></option><?php
                                                                                                                 endforeach; ?></select><span class="hint">Berita juga tampil di halaman agenda tersebut.</span></div>
  </div>
</section>
<div class="savebar"><p><span class="req">*</span> wajib diisi</p><div><a class="btn btn--ghost" href="/admin/berita">Batal</a><button class="btn" type="submit"><?= $this->Icon->i('check') ?>Simpan</button></div></div>
<?= $this->Form->end() ?>
</div>
