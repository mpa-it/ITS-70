<?php
/**
 * @var \Cake\View\View $this
 * @var \Panitia\Model\Entity\CommitteeMember $member
 * @var array<int, \Panitia\Model\Entity\CommitteeRole> $roles
 */
?>
<?= $this->element('form_errors', ['entity' => $member]) ?>
<?php if (!$member->isNew()) :
    ?><input type="hidden" name="version" value="<?= (int)$member->version ?>"><?php
endif; ?>
<div class="field"><label for="role_id">Peran</label><select id="role_id" name="role_id">
<?php foreach ($roles as $r) :
    ?><option value="<?= (int)$r->id ?>"<?= (int)($member->role_id ?? 0) === $r->id ? ' selected' : '' ?>><?= h($r->name) ?></option><?php
endforeach; ?>
</select></div>
<div class="field"><label for="title_prefix">Gelar depan (mis. Prof., Dr.)</label><?= $this->Form->text('title_prefix', ['id' => 'title_prefix', 'maxlength' => 40]) ?></div>
<div class="field"><label for="name">Nama (tanpa gelar)</label><?= $this->Form->text('name', ['id' => 'name', 'required' => true, 'maxlength' => 120]) ?></div>
<div class="field"><label for="title_suffix">Gelar belakang (mis. S.T., M.T., Ph.D.)</label><?= $this->Form->text('title_suffix', ['id' => 'title_suffix', 'maxlength' => 80]) ?></div>
<div class="field"><label for="angkatan">Angkatan (format S-32)</label><?= $this->Form->text('angkatan', ['id' => 'angkatan', 'maxlength' => 10]) ?></div>
<div class="field"><label><input type="hidden" name="published" value="0"><input type="checkbox" name="published" value="1"<?= $member->published ?? true ? ' checked' : '' ?>> Terbit</label></div>
<p>Jangan menebak gelar: kosongkan bila belum dikonfirmasi.</p>
<button class="btn" type="submit">Simpan</button>
