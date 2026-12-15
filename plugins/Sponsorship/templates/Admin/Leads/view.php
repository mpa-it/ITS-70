<?php
/**
 * @var \App\View\AppView $this
 * @var \Sponsorship\Model\Entity\SponsorLead $lead
 * @var array<string, string> $statuses
 * @var list<\Sponsorship\Model\Entity\SponsorPackage> $packages
 * @var \Cake\Datasource\EntityInterface|null $sponsor
 * @var array<string, string> $bank
 */
$this->assign('title', 'Detail calon sponsor');
$pkg = null;
foreach ($packages as $p) {
    if ($p->slug === $lead->package_pref) {
        $pkg = $p;
    }
}
$keys = array_keys($statuses);
$curIdx = (int)array_search($lead->status, $keys, true);
$wa = $lead->phone ? (string)preg_replace('/\D+/', '', (string)$lead->phone) : '';
if ($wa !== '' && str_starts_with($wa, '0')) {
    $wa = '62' . substr($wa, 1);
}
?>
<header class="ph">
  <div><p class="ph__crumb"><a href="/admin/sponsor">Calon Sponsor</a> · #<?= (int)$lead->id ?></p><h1><?= h($lead->company) ?></h1>
  <p class="ph__sub">Masuk <?= h($lead->created->setTimezone('Asia/Jakarta')->format('d-m-Y H:i')) ?> WIB · persetujuan data <?= h($lead->consent_text_ver) ?> pada <?= h($lead->consent_at->setTimezone('Asia/Jakarta')->format('d-m-Y H:i')) ?> WIB</p></div>
  <div class="ph__actions">
    <a class="btn btn--ghost" href="mailto:<?= h($lead->email) ?>"><?= $this->Icon->i('mail') ?>Email</a>
    <?php if ($wa !== '') :
        ?><a class="btn btn--ghost" href="https://wa.me/<?= h($wa) ?>" rel="noopener"><?= $this->Icon->i('chat') ?>WhatsApp</a><?php
    endif; ?>
    <?php if ($sponsor) :
        ?><a class="btn btn--gold" href="/admin/etalase/<?= (int)$sponsor->get('id') ?>/ubah"><?= $this->Icon->i('sparkle') ?>Lihat di etalase</a><?php
    elseif (in_array($lead->status, ['deal', 'paid'], true)) :
        ?><a class="btn btn--gold" href="/admin/etalase/baru?calon=<?= (int)$lead->id ?>"><?= $this->Icon->i('plus') ?>Tambahkan ke etalase</a><?php
    endif; ?>
  </div>
</header>

<ol class="steps-h" aria-label="Tahap tindak lanjut">
<?php foreach ($statuses as $k => $label) :
    $i = (int)array_search($k, $keys, true);
    if ($k === 'closed' && $lead->status !== 'closed') {
        continue;
    } ?>
  <li class="<?= $k === $lead->status ? 'is-cur' : ($i < $curIdx && $lead->status !== 'closed' ? 'is-done' : '') ?>"<?= $k === $lead->status ? ' aria-current="step"' : '' ?>><span><?= $i + 1 ?></span><?= h($label) ?></li>
<?php endforeach; ?>
</ol>

<div class="dgrid">
  <div>
    <div class="card">
      <div class="card__head"><h2>Data calon sponsor</h2></div>
      <dl class="kv">
        <dt>Perusahaan / instansi</dt><dd><?= h($lead->company) ?></dd>
        <dt>Narahubung</dt><dd><?= h($lead->name) ?></dd>
        <dt>Jabatan</dt><dd><?= h($lead->job_title ?? '–') ?></dd>
        <dt>Email</dt><dd><a href="mailto:<?= h($lead->email) ?>"><?= h($lead->email) ?></a></dd>
        <dt>WhatsApp / telepon</dt><dd><?= h($lead->phone ?? '–') ?></dd>
        <dt>Paket diminati</dt><dd><?= $pkg ? h($pkg->name . ' · ' . $pkg->priceLabel()) : 'Belum menentukan' ?></dd>
        <dt>Minta proposal</dt><dd><?= $lead->want_proposal ? 'Ya, tautan proposal dikirim ke email (bila proposal sudah diunggah)' : 'Tidak' ?></dd>
      </dl>
    </div>
    <div class="card"><div class="card__head"><h2>Pesan</h2></div><p><?= $lead->message ? nl2br(h($lead->message)) : '<span class="muted">Tidak ada pesan.</span>' ?></p></div>
  </div>
  <div>
    <div class="card">
      <div class="card__head"><h2>Tindak lanjut</h2></div>
      <?= $this->Form->create(null, ['url' => '/admin/sponsor/' . (int)$lead->id . '/status']) ?>
        <input type="hidden" name="version" value="<?= (int)$lead->version ?>">
        <div class="field"><label for="f-status">Status</label><select id="f-status" name="status"><?php foreach ($statuses as $k => $label) :
            ?><option value="<?= h($k) ?>"<?= $k === $lead->status ? ' selected' : '' ?>><?= h($label) ?></option><?php
                                                                                                   endforeach; ?></select></div>
        <div class="field"><label for="f-notes">Catatan internal</label><textarea id="f-notes" name="admin_notes" rows="6" maxlength="5000" placeholder="Mis. sudah ditelepon 12/1, minta proposal versi bahasa Inggris."><?= h($lead->admin_notes ?? '') ?></textarea><span class="hint">Hanya terlihat panitia. Jangan menyimpan data sensitif (KTP, rekening pribadi).</span></div>
        <button class="btn" type="submit"><?= $this->Icon->i('check') ?>Simpan</button>
      <?= $this->Form->end() ?>
    </div>
    <div class="card"><div class="card__head"><h2>Rekening penerimaan</h2></div>
      <?php if ($bank) :
            ?><dl class="kv"><?php foreach ($bank as $k => $v) :
    ?><dt><?= h($k) ?></dt><dd><?= h($v) ?></dd><?php
            endforeach; ?></dl><?php
      else :
            ?><p class="muted">Belum diisi. Super Admin dapat mengisinya di <a href="/admin/pengaturan">Pengaturan</a>.</p><?php
      endif; ?>
    </div>
    <div class="card"><div class="card__head"><h2>Pengingat</h2></div>
      <ul class="muted">
        <li>Hubungi dalam 1–2 hari kerja sesuai janji di halaman Sponsorship.</li>
        <li>Data pribadi hanya untuk menindaklanjuti sponsorship (UU No. 27/2022).</li>
        <li>Setelah sepakat, tambahkan logo ke <a href="/admin/etalase">etalase sponsor</a> agar tampil sesuai paket.</li>
      </ul>
    </div>
  </div>
</div>
