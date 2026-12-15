<?php
/**
 * @var \Cake\View\View $this
 * @var \Sponsorship\Model\Entity\SponsorLead $lead
 * @var array<string, string> $statuses
 */
$this->assign('title', 'Detail calon sponsor');
?>
<h1>Minat sponsor #<?= (int)$lead->id ?></h1>
<div class="card"><dl>
<dt>Nama</dt><dd><?= h($lead->name) ?></dd>
<dt>Perusahaan</dt><dd><?= h($lead->company) ?></dd>
<dt>Jabatan</dt><dd><?= h($lead->job_title ?? '-') ?></dd>
<dt>E-mail</dt><dd><?= h($lead->email) ?></dd>
<dt>Telepon</dt><dd><?= h($lead->phone ?? '-') ?></dd>
<dt>Paket</dt><dd><?= h($lead->package_pref ?? '-') ?></dd>
<dt>Minta proposal</dt><dd><?= $lead->want_proposal ? 'ya' : 'tidak' ?></dd>
<dt>Pesan</dt><dd><?= nl2br(h($lead->message ?? '-')) ?></dd>
<dt>Persetujuan</dt><dd><?= h($lead->consent_at->setTimezone('Asia/Jakarta')->format('d-m-Y H:i')) ?> WIB · teks <?= h($lead->consent_text_ver) ?></dd>
</dl></div>
<div class="card">
<?= $this->Form->create(null, ['url' => '/admin/sponsor/' . (int)$lead->id . '/status']) ?>
<input type="hidden" name="version" value="<?= (int)$lead->version ?>">
<div class="field"><label for="status">Status</label><select id="status" name="status">
<?php foreach ($statuses as $k => $label) :
    ?><option value="<?= h($k) ?>"<?= $lead->status === $k ? ' selected' : '' ?>><?= h($label) ?></option><?php
endforeach; ?>
</select></div>
<button class="btn" type="submit">Simpan status</button>
<?= $this->Form->end() ?>
</div>
<p><a href="/admin/sponsor">&larr; Kembali</a></p>
