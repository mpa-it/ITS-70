<?php
/**
 * @var \App\View\AppView $this
 * @var \Sponsorship\Model\Entity\Sponsor $s
 * @var array<string, string> $packages
 * @var array<string, string> $agendas
 * @var array<string, array{size:string, all:bool, max:int}> $rules
 */
$isNew = $s->isNew();
$this->assign('title', $isNew ? 'Tambah sponsor' : 'Ubah sponsor');
$chosen = $s->agendaList();
$sizeLabel = ['xl' => 'logo XL', 'l' => 'logo L', 'm' => 'logo M', 's' => 'logo S', 'name' => 'nama saja'];
$logoErr = $s->getError('logo');
?>
<header class="ph">
  <div><p class="ph__crumb"><a href="/admin/etalase">Etalase Sponsor</a></p><h1><?= $isNew ? 'Tambah sponsor' : h($s->name) ?></h1>
  <p class="ph__sub">Penempatan otomatis mengikuti paket. Logo diproses ulang menjadi PNG (maks. 800×400) agar aman dan ringan.</p></div>
  <?= !$isNew ? '<div class="ph__actions"><a class="btn btn--ghost btn--ghost-danger" href="/admin/etalase/' . (int)$s->id . '/hapus">' . $this->Icon->i('trash') . 'Hapus permanen</a></div>' : '' ?>
</header>
<div class="card">
<?= $this->Form->create($s, ['url' => $isNew ? '/admin/etalase/baru' : '/admin/etalase/' . (int)$s->id . '/ubah', 'type' => 'file']) ?>
<?= $this->element('form_errors', ['entity' => $s]) ?>
<?= !$isNew ? '<input type="hidden" name="version" value="' . (int)$s->version . '">' : '' ?>
<?= $s->lead_id ? '<input type="hidden" name="lead_id" value="' . (int)$s->lead_id . '">' : '' ?>
<input type="hidden" name="agenda_slugs" value="">
<section class="fsec">
  <div class="fsec__intro"><h2>Identitas</h2><p>Nama tampil dan situs tujuan saat logo diklik.</p></div>
  <div class="fgrid">
    <div class="field full"><label for="f-name">Nama sponsor <span class="req">*</span></label><input id="f-name" name="name" type="text" maxlength="160" required value="<?= h($s->name ?? '') ?>"></div>
    <div class="field full"><label for="f-web">Situs web</label><input id="f-web" name="website" type="url" maxlength="300" placeholder="https://" value="<?= h($s->website ?? '') ?>"><span class="hint">Klik pada logo dihitung lalu dialihkan ke alamat ini.</span></div>
  </div>
</section>
<section class="fsec">
  <div class="fsec__intro"><h2>Paket &amp; penempatan</h2><p>Sesuai tabel benefit di halaman Sponsorship.</p></div>
  <div class="fgrid">
    <div class="field full"><label for="f-pkg">Paket <span class="req">*</span></label>
      <select id="f-pkg" name="package_slug" required>
        <option value="">— Pilih paket —</option>
<?php foreach ($packages as $slug => $n) :
    $r = $rules[$slug] ?? null;
    $hint = $r ? ' — ' . $sizeLabel[$r['size']] . ($r['all'] ? ', semua agenda' : ($r['max'] > 0 ? ', ' . $r['max'] . ' agenda pilihan' : ', beranda saja')) : ''; ?>
        <option value="<?= h($slug) ?>"<?= $s->package_slug === $slug ? ' selected' : '' ?>><?= h($n . $hint) ?></option>
<?php endforeach; ?>
      </select></div>
    <fieldset class="field full"><legend class="lbl-like">Agenda pilihan</legend>
      <div class="picks">
<?php foreach ($agendas as $slug => $n) : ?>
        <label class="pick"><input type="checkbox" name="agenda_slugs[]" value="<?= h($slug) ?>"<?= in_array($slug, $chosen, true) ? ' checked' : '' ?>><span><?= h($n) ?></span></label>
<?php endforeach; ?>
      </div>
      <span class="hint">Gold maks. 3, Silver 2, Bronze 1. Diamond &amp; Platinum otomatis tampil di semua agenda; Sahabat &amp; Kawan hanya di beranda.</span>
    </fieldset>
  </div>
</section>
<section class="fsec">
  <div class="fsec__intro"><h2>Logo &amp; tayang</h2><p>PNG/JPG/WebP, maks. 2 MB. Latar transparan dianjurkan.</p></div>
  <div class="fgrid">
    <div class="field full"><label for="f-logo">Logo<?= $s->logo_file ? ' (unggah untuk mengganti)' : '' ?></label>
      <?= $s->logo_file ? '<img class="logo-preview" src="/uploads/sponsor/' . h($s->logo_file) . '" alt="Logo ' . h($s->name) . ' saat ini" width="200" height="100">' : '' ?>
      <input id="f-logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp">
      <?= $logoErr ? '<span class="error-message">' . h((string)array_values($logoErr)[0]) . '</span>' : '' ?>
    </div>
    <div class="field"><label for="f-sort">Urutan</label><input id="f-sort" name="sort" type="number" min="0" max="999" value="<?= (int)($s->sort ?? 0) ?>"><span class="hint">Angka kecil tampil lebih dulu dalam paket yang sama.</span></div>
    <div class="field"><input type="hidden" name="published" value="0"><input id="f-pub" type="checkbox" name="published" value="1"<?= $s->published ? ' checked' : '' ?>><label for="f-pub">Tayangkan di situs publik</label></div>
  </div>
</section>
<div class="savebar"><p><span class="req">*</span> wajib diisi</p><div><a class="btn btn--ghost" href="/admin/etalase">Batal</a><button class="btn" type="submit"><?= $this->Icon->i('check') ?>Simpan</button></div></div>
<?= $this->Form->end() ?>
</div>
