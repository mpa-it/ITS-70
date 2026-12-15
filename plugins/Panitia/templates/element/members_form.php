<?php
/**
 * @var \App\View\AppView $this
 * @var \Panitia\Model\Entity\CommitteeMember $member
 * @var array<int, \Panitia\Model\Entity\CommitteeRole> $roles
 */
?>
<?= $this->element('form_errors', ['entity' => $member]) ?>
<?= !$member->isNew() ? '<input type="hidden" name="version" value="' . (int)$member->version . '">' : '' ?>
<section class="fsec">
  <div class="fsec__intro"><h2>Jabatan</h2><p>Menentukan posisi di bagan panitia.</p></div>
  <div class="fgrid"><div class="field full"><label for="role_id">Jabatan <span class="req">*</span></label><select id="role_id" name="role_id">
<?php foreach ($roles as $r) : ?>
    <option value="<?= (int)$r->id ?>"<?= (int)($member->role_id ?? 0) === $r->id ? ' selected' : '' ?>><?= h($r->name) ?></option>
<?php endforeach; ?>
  </select></div></div>
</section>
<section class="fsec">
  <div class="fsec__intro"><h2>Nama &amp; gelar</h2><p>Tampil: gelar depan + nama + gelar belakang. Jangan menebak gelar.</p></div>
  <div class="fgrid">
    <div class="field"><label for="title_prefix">Gelar depan</label><?= $this->Form->text('title_prefix', ['id' => 'title_prefix', 'maxlength' => 40, 'placeholder' => 'mis. Prof., Dr.']) ?></div>
    <div class="field"><label for="title_suffix">Gelar belakang</label><?= $this->Form->text('title_suffix', ['id' => 'title_suffix', 'maxlength' => 80, 'placeholder' => 'mis. S.T., M.T.']) ?></div>
    <div class="field full"><label for="name">Nama (tanpa gelar) <span class="req">*</span></label><?= $this->Form->text('name', ['id' => 'name', 'required' => true, 'maxlength' => 120]) ?></div>
    <div class="field"><label for="angkatan">Angkatan</label><?= $this->Form->text('angkatan', ['id' => 'angkatan', 'maxlength' => 10, 'placeholder' => 'S-39']) ?><span class="hint">Format S-xx. Kosong untuk jabatan struktural (mis. Dekan).</span></div>
    <div class="field"><input type="hidden" name="published" value="0"><input id="f-pub" type="checkbox" name="published" value="1"<?= $member->published ?? true ? ' checked' : '' ?>><label for="f-pub">Terbit di halaman Panitia</label></div>
  </div>
</section>
<div class="savebar"><p><span class="req">*</span> wajib diisi</p><div><a class="btn btn--ghost" href="/admin/panitia">Batal</a><button class="btn" type="submit"><?= $this->Icon->i('check') ?>Simpan</button></div></div>
