<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\GalleryAlbum $a
 * @var list<\App\Model\Entity\GalleryPhoto> $photos
 * @var array<string, string> $agendas
 * @var bool $canPublish
 * @var int $max
 */
$this->assign('title', 'Kelola album');
$base = '/uploads/galeri/' . (int)$a->id . '/';
$coverId = $a->cover_photo_id ?: ($photos[0]->id ?? null);
?>
<header class="ph"><div><p class="ph__crumb"><a href="/admin/galeri">Galeri</a></p><h1><?= h($a->title) ?></h1>
<p class="ph__sub"><?= count($photos) ?> foto · <?= $a->published ? 'tayang di situs' : 'belum tayang' ?> · alamat <code>/galeri/<?= h($a->slug) ?></code></p></div>
<div class="ph__actions"><?= $a->published && $photos ? '<a class="btn btn--ghost" href="/galeri/' . h($a->slug) . '" rel="noopener">' . $this->Icon->i('eye') . 'Lihat di situs</a>' : '' ?>
<?php if ($canPublish) :
    ?><?= $this->Form->create(null, ['url' => '/admin/galeri/' . (int)$a->id . '/hapus', 'data-confirm' => 'Sembunyikan album ini dari situs dan panel?']) ?><button class="btn btn--ghost btn--ghost-danger" type="submit"><?= $this->Icon->i('trash') ?>Sembunyikan album</button><?= $this->Form->end() ?><?php
endif; ?></div></header>
<div class="dgrid">
  <div class="card">
    <div class="card__head"><h2>Unggah foto</h2><p>Maks. <?= (int)$max ?> foto sekali unggah · JPG/PNG/WebP ≤ 8 MB</p></div>
    <?= $this->Form->create(null, ['url' => '/admin/galeri/' . (int)$a->id . '/unggah', 'type' => 'file']) ?>
      <div class="field"><label for="f-foto">Pilih foto <span class="req">*</span></label><input id="f-foto" type="file" name="foto[]" accept="image/jpeg,image/png,image/webp" multiple required><span class="hint">Foto diperkecil otomatis (maks. 1920 px) dan metadata/lokasi GPS dihapus. Pastikan ada izin dari orang yang terlihat jelas.</span></div>
      <button class="btn" type="submit"><?= $this->Icon->i('upload') ?>Unggah</button>
    <?= $this->Form->end() ?>
  </div>
  <div class="card">
    <div class="card__head"><h2>Info album</h2></div>
    <?= $this->Form->create($a, ['url' => '/admin/galeri/' . (int)$a->id]) ?>
      <input type="hidden" name="version" value="<?= (int)$a->version ?>">
      <div class="field"><label for="f-t">Judul <span class="req">*</span></label><input id="f-t" name="title" type="text" maxlength="180" required value="<?= h($a->title) ?>"></div>
      <div class="field"><label for="f-d">Tanggal kegiatan</label><input id="f-d" name="event_date" type="date" value="<?= h((string)$a->event_date?->format('Y-m-d')) ?>"></div>
      <div class="field"><label for="f-ag">Agenda terkait</label><select id="f-ag" name="agenda_slug"><option value="">— Tidak terkait agenda —</option><?php foreach ($agendas as $slug => $n) :
            ?><option value="<?= h($slug) ?>"<?= $a->agenda_slug === $slug ? ' selected' : '' ?>><?= h($n) ?></option><?php
                                         endforeach; ?></select></div>
      <div class="field"><label for="f-desc">Keterangan</label><textarea id="f-desc" name="description" rows="3" maxlength="3000"><?= h((string)$a->description) ?></textarea></div>
      <?php if ($canPublish) :
            ?><div class="field"><input type="hidden" name="published" value="0"><input id="f-pub" type="checkbox" name="published" value="1"<?= $a->published ? ' checked' : '' ?>><label for="f-pub">Tayangkan di situs</label></div><?php
      endif; ?>
      <button class="btn" type="submit"><?= $this->Icon->i('check') ?>Simpan info</button>
    <?= $this->Form->end() ?>
  </div>
</div>
<div class="card">
  <div class="card__head"><h2>Foto (<?= count($photos) ?>)</h2><p>Urutan kecil tampil lebih dulu.</p></div>
<?php if ($photos === []) : ?>
  <div class="empty"><?= $this->Icon->i('upload') ?><p><strong>Belum ada foto.</strong><br>Unggah foto di atas.</p></div>
<?php else : ?>
  <ul class="admphotos">
  <?php foreach ($photos as $p) : ?>
    <li id="foto-<?= (int)$p->id ?>">
      <img src="<?= h($base . $p->thumb_file) ?>" alt="<?= h($p->caption ?? '') ?>" width="320" height="240" loading="lazy">
      <?= $p->id === $coverId ? '<span class="st st--published admphotos__cover">Sampul</span>' : '' ?>
      <?= $this->Form->create(null, ['url' => '/admin/galeri/' . (int)$a->id . '/foto/' . (int)$p->id, 'class' => 'admphotos__form']) ?>
        <label class="visually-hidden" for="c-<?= (int)$p->id ?>">Keterangan foto</label><input id="c-<?= (int)$p->id ?>" name="caption" type="text" maxlength="300" placeholder="Keterangan…" value="<?= h($p->caption ?? '') ?>">
        <label class="visually-hidden" for="s-<?= (int)$p->id ?>">Urutan</label><input id="s-<?= (int)$p->id ?>" name="sort" type="number" min="0" max="9999" value="<?= (int)$p->sort ?>">
        <button class="btn btn--sm" type="submit" name="aksi" value="simpan">Simpan</button>
      <?= $this->Form->end() ?>
      <p class="admphotos__act">
        <?= $p->id !== $coverId ? $this->Form->create(null, ['url' => '/admin/galeri/' . (int)$a->id . '/foto/' . (int)$p->id]) . '<input type="hidden" name="aksi" value="sampul"><button class="linkbtn" type="submit">Jadikan sampul</button>' . $this->Form->end() : '' ?>
        <?= $this->Form->create(null, ['url' => '/admin/galeri/' . (int)$a->id . '/foto/' . (int)$p->id, 'data-confirm' => 'Sembunyikan foto ini?']) ?><input type="hidden" name="aksi" value="hapus"><button class="linkbtn linkbtn--danger" type="submit">Sembunyikan</button><?= $this->Form->end() ?>
      </p>
    </li>
  <?php endforeach; ?>
  </ul>
<?php endif; ?>
</div>
