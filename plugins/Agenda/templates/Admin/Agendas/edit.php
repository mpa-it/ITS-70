<?php
/**
 * @var \App\View\AppView $this
 * @var \Agenda\Model\Entity\Agenda $agenda
 * @var array<string, string> $focusOptions
 */
$this->assign('title', 'Ubah agenda');
?>
<header class="ph"><div><p class="ph__crumb"><a href="/admin/agenda">Agenda</a> · <?= sprintf('%02d', $agenda->seq) ?></p><h1><?= h($agenda->title) ?></h1>
<p class="ph__sub">Alamat publik tetap <code>/agenda/<?= h($agenda->slug) ?></code>. Jangan menebak waktu atau lokasi: kosongkan sampai dipastikan panitia.</p></div>
<div class="ph__actions"><a class="btn btn--ghost" href="/agenda/<?= h($agenda->slug) ?>" rel="noopener"><?= $this->Icon->i('eye') ?>Lihat di situs</a></div></header>
<div class="card">
<?= $this->Form->create($agenda, ['url' => '/admin/agenda/' . (int)$agenda->id . '/ubah', 'type' => 'file']) ?>
<?= $this->element('form_errors', ['entity' => $agenda]) ?>
<?= $this->Form->hidden('version', ['value' => $agenda->version]) ?>
<section class="fsec">
  <div class="fsec__intro"><h2>Judul</h2><p>Tampil di beranda, halaman agenda, dan kalender.</p></div>
  <div class="fgrid">
    <div class="field full"><label for="title">Judul lengkap <span class="req">*</span></label><?= $this->Form->text('title', ['id' => 'title', 'required' => true, 'maxlength' => 160]) ?></div>
    <div class="field"><label for="short_title">Judul singkat <span class="req">*</span></label><?= $this->Form->text('short_title', ['id' => 'short_title', 'required' => true, 'maxlength' => 80]) ?><span class="hint">Untuk menu dan daftar ringkas.</span></div>
    <div class="field"><label for="note">Keterangan singkat</label><?= $this->Form->text('note', ['id' => 'note', 'maxlength' => 255]) ?><span class="hint">Satu kalimat di bawah judul (opsional).</span></div>
  </div>
</section>
<section class="fsec">
  <div class="fsec__intro"><h2>Jadwal &amp; tempat</h2><p>Waktu dan lokasi tampil di kartu agenda dan berkas kalender.</p></div>
  <div class="fgrid">
    <div class="field"><label for="starts_on">Tanggal mulai <span class="req">*</span></label><?= $this->Form->date('starts_on', ['id' => 'starts_on', 'required' => true, 'value' => $agenda->starts_on->format('Y-m-d')]) ?></div>
    <div class="field"><label for="ends_on">Tanggal selesai</label><?= $this->Form->date('ends_on', ['id' => 'ends_on', 'value' => $agenda->ends_on?->format('Y-m-d')]) ?><span class="hint">Isi hanya bila agenda lebih dari sehari. Selama rentang ini status = "Sedang Berlangsung".</span></div>
    <div class="field"><label for="time_text">Waktu</label><?= $this->Form->text('time_text', ['id' => 'time_text', 'maxlength' => 80, 'placeholder' => 'mis. 08.00–12.00 WIB']) ?><span class="hint">Kosong = "Diumumkan panitia".</span></div>
    <div class="field full"><label for="venue">Lokasi <span class="req">*</span></label><?= $this->Form->text('venue', ['id' => 'venue', 'required' => true, 'maxlength' => 160]) ?><span class="hint">Tulis "Diumumkan panitia" bila belum pasti.</span></div>
  </div>
</section>
<?php $bn = $agenda->banner();
$bErr = $agenda->getError('banner'); ?>
<section class="fsec">
  <div class="fsec__intro"><h2>Banner</h2><p>Gambar latar di atas halaman agenda, diberi gradasi biru tua agar teks tetap terbaca. Minimal lebar 1200 px, rasio lebar (16:9 atau 3:2), JPG/PNG/WebP maks 8 MB. Metadata &amp; lokasi GPS dibuang otomatis.</p></div>
  <div class="fgrid">
    <div class="field full"><span class="lbl-like">Banner saat ini · <?= $bn['custom'] ? 'unggahan panitia' : 'gambar bawaan' ?></span>
      <figure class="banner-preview banner-preview--<?= h($agenda->focus()) ?>"><img src="<?= h($bn['small']) ?>" alt="<?= h($agenda->banner_alt ?: 'Banner ' . $agenda->title) ?>" width="640" height="360"><figcaption><?= h($agenda->title) ?></figcaption></figure></div>
    <div class="field full"><label for="f-banner"><?= $bn['custom'] ? 'Ganti banner' : 'Unggah banner sendiri' ?></label>
      <input id="f-banner" name="banner" type="file" accept="image/jpeg,image/png,image/webp"<?= $bErr ? ' aria-invalid="true" aria-describedby="f-banner-err"' : '' ?>>
      <?= $bErr ? '<span class="error-message" id="f-banner-err">' . h((string)array_values($bErr)[0]) . '</span>' : '' ?></div>
    <div class="field"><label for="banner_alt">Keterangan gambar</label><?= $this->Form->text('banner_alt', ['id' => 'banner_alt', 'maxlength' => 200, 'placeholder' => 'mis. Suasana buka bersama alumni']) ?><span class="hint">Untuk pembaca layar.</span></div>
    <div class="field"><label for="banner_focus">Fokus potongan</label><?= $this->Form->select('banner_focus', $focusOptions, ['id' => 'banner_focus', 'value' => $agenda->focus()]) ?><span class="hint">Bagian gambar yang dipertahankan saat dipotong di layar ponsel.</span></div>
    <?php if ($bn['custom']) :
        ?><div class="field"><input type="hidden" name="hapus_banner" value="0"><input id="f-rmb" type="checkbox" name="hapus_banner" value="1"><label for="f-rmb">Hapus unggahan, kembali ke gambar bawaan</label></div><?php
    endif; ?>
  </div>
</section>
<section class="fsec">
  <div class="fsec__intro"><h2>Uraian</h2><p>Bagian "Tentang agenda". Pisahkan paragraf dengan baris kosong.</p></div>
  <div class="fgrid"><div class="field full"><label for="body">Uraian</label><?= $this->Form->textarea('body', ['id' => 'body', 'rows' => 8]) ?></div></div>
</section>
<section class="fsec">
  <div class="fsec__intro"><h2>Tampilan</h2><p>Terbit = tampil di situs.</p></div>
  <div class="fgrid">
    <div class="field"><input type="hidden" name="published" value="0"><input id="f-pub" type="checkbox" name="published" value="1"<?= $agenda->published ? ' checked' : '' ?>><label for="f-pub">Terbit di situs</label></div>
    <div class="field"><input type="hidden" name="is_peak" value="0"><input id="f-peak" type="checkbox" name="is_peak" value="1"<?= $agenda->is_peak ? ' checked' : '' ?>><label for="f-peak">Puncak acara</label></div>
  </div>
</section>
<div class="savebar"><p><span class="req">*</span> wajib diisi</p><div><a class="btn btn--ghost" href="/admin/agenda">Batal</a><button class="btn" type="submit"><?= $this->Icon->i('check') ?>Simpan</button></div></div>
<?= $this->Form->end() ?>
</div>
