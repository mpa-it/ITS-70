<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Invitation $inv
 */
use App\Model\Entity\Invitation;

$isNew = $inv->isNew();
$this->assign('title', $isNew ? 'Tambah undangan' : 'Ubah undangan');
$err = static fn(string $f): string => $inv->getError($f) ? '<span class="error-message">' . h((string)array_values($inv->getError($f))[0]) . '</span>' : '';
?>
<header class="ph"><div><p class="ph__crumb"><a href="/admin/bukber">Undangan Bukber</a><?= $isNew ? '' : ' · <code>' . h($inv->code) . '</code>' ?></p><h1><?= $isNew ? 'Tambah undangan' : h($inv->name) ?></h1>
<p class="ph__sub">Undangan dari admin langsung disetujui dan mendapat kode QR. Data kontak hanya terlihat oleh Super Admin/Admin.</p></div></header>
<div class="card">
<?= $this->Form->create($inv, ['url' => $isNew ? '/admin/bukber/baru' : '/admin/bukber/' . (int)$inv->id . '/ubah']) ?>
<?= $isNew ? '' : '<input type="hidden" name="version" value="' . (int)$inv->version . '">' ?>
<section class="fsec">
  <div class="fsec__intro"><h2>Tamu</h2><p>Nama tampil di layar pemindai saat tamu datang.</p></div>
  <div class="fgrid">
    <div class="field full"><label for="f-name">Nama <span class="req">*</span></label><input id="f-name" name="name" type="text" maxlength="160" required value="<?= h($inv->name ?? '') ?>"><?= $err('name') ?></div>
    <div class="field"><label for="f-akt">Angkatan</label><input id="f-akt" name="angkatan" type="text" maxlength="40" placeholder="mis. 2005" value="<?= h($inv->angkatan ?? '') ?>"><?= $err('angkatan') ?></div>
    <div class="field"><label for="f-phone">No. WhatsApp</label><input id="f-phone" name="phone" type="tel" maxlength="32" placeholder="08…" value="<?= h($inv->phone ?? '') ?>"><?= $err('phone') ?></div>
    <div class="field full"><label for="f-email">Email</label><input id="f-email" name="email" type="email" maxlength="254" value="<?= h($inv->email ?? '') ?>"><?= $err('email') ?><span class="hint">Opsional; dipakai bila undangan dikirim lewat email.</span></div>
  </div>
</section>
<section class="fsec">
  <div class="fsec__intro"><h2>Jenis &amp; kuota</h2><p>Satu QR kelompok berlaku untuk beberapa orang; petugas dapat memasukkan sebagian dulu, sisanya menyusul.</p></div>
  <div class="fgrid">
    <fieldset class="field full"><legend>Jenis undangan <span class="req">*</span></legend>
      <?php foreach (Invitation::KINDS as $k => $label) : ?>
      <label class="radio"><input type="radio" name="kind" value="<?= h($k) ?>"<?= ($inv->kind ?? 'individu') === $k ? ' checked' : '' ?>><span><strong><?= h($label) ?></strong><small><?= $k === 'individu' ? '1 QR untuk 1 orang' : '1 QR untuk 2–' . Invitation::MAX_QUOTA . ' orang (keluarga/rombongan)' ?></small></span></label>
      <?php endforeach; ?>
    </fieldset>
    <div class="field"><label for="f-quota">Jumlah orang (kelompok)</label><input id="f-quota" name="quota" type="number" min="1" max="<?= Invitation::MAX_QUOTA ?>" value="<?= (int)($inv->quota ?? 1) ?>"><?= $err('quota') ?><span class="hint">Perorangan otomatis 1.</span></div>
    <div class="field full"><label for="f-notes">Catatan internal</label><textarea id="f-notes" name="notes" rows="2" maxlength="500"><?= h($inv->notes ?? '') ?></textarea></div>
  </div>
</section>
<div class="savebar"><p><span class="req">*</span> wajib diisi</p><div><a class="btn btn--ghost" href="<?= $isNew ? '/admin/bukber' : '/admin/bukber/' . (int)$inv->id ?>">Batal</a><button class="btn" type="submit"><?= $this->Icon->i('check') ?>Simpan</button></div></div>
<?= $this->Form->end() ?>
</div>
