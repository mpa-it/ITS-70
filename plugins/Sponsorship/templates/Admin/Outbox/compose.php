<?php
/**
 * @var \App\View\AppView $this
 * @var array{segmen:string, subjek:string, isi:string} $data
 * @var array<string, string> $segments
 * @var list<\Sponsorship\Model\Entity\SponsorLead> $recipients
 * @var array{to:string, body:string}|null $preview
 * @var list<string> $errors
 * @var bool $smtp
 * @var int $max
 * @var string $me
 */
$this->assign('title', 'Tulis email');
$n = count($recipients);
?>
<header class="ph">
  <div><p class="ph__crumb"><a href="/admin/outbox">Email &amp; Outbox</a></p><h1>Tulis email ke calon sponsor</h1>
  <p class="ph__sub">Gunakan <code>{nama}</code> untuk menyapa penerima. Periksa pratinjau, kirim uji ke email Anda, lalu kirim. Penerima hanya calon sponsor yang mengisi formulir (data peserta/alumni tidak pernah dipakai).</p></div>
</header>
<?php if ($errors) : ?>
<div class="flash flash--error" role="alert"><ul><?php foreach ($errors as $e) :
    ?><li><?= h($e) ?></li><?php
                                                 endforeach; ?></ul></div>
<?php endif; ?>
<div class="dgrid">
  <div class="card">
  <?= $this->Form->create(null, ['url' => '/admin/outbox/kirim']) ?>
    <div class="field"><label for="f-seg">Segmen penerima <span class="req">*</span></label><select id="f-seg" name="segmen"><?php foreach ($segments as $k => $label) :
        ?><option value="<?= h($k) ?>"<?= $data['segmen'] === $k ? ' selected' : '' ?>><?= h($label) ?></option><?php
                                                                                                                             endforeach; ?></select><span class="hint">Segmen terpilih: <strong><?= $n ?> penerima</strong> (email ganda dihitung satu). Maksimal <?= (int)$max ?>.</span></div>
    <div class="field"><label for="f-subj">Subjek <span class="req">*</span></label><input id="f-subj" name="subjek" type="text" maxlength="150" required value="<?= h($data['subjek']) ?>" placeholder="Mis. Proposal Sponsorship 70th Teknik Sipil ITS"></div>
    <div class="field"><label for="f-body">Isi email <span class="req">*</span></label><textarea id="f-body" name="isi" rows="12" maxlength="8000" required><?= h($data['isi']) ?></textarea><span class="hint">Teks biasa. Paragraf dipisah baris kosong. Tanda tangan panitia dan keterangan berhenti berlangganan ditambahkan otomatis.</span></div>
    <p class="ph__actions">
      <button class="btn btn--ghost" type="submit" name="aksi" value="pratinjau"><?= $this->Icon->i('eye') ?>Pratinjau</button>
      <button class="btn btn--ghost" type="submit" name="aksi" value="uji"><?= $this->Icon->i('mail') ?>Kirim uji ke <?= h($me) ?></button>
    </p>
    <div class="confirmbox">
      <p><strong>Kirim ke <?= $n ?> penerima.</strong> Email yang sudah dikirim tidak dapat ditarik kembali. Untuk melanjutkan, ketik angka <strong><?= $n ?></strong>:</p>
      <div class="confirmbox__row"><label class="visually-hidden" for="f-conf">Ketik jumlah penerima</label><input id="f-conf" name="konfirmasi" type="number" inputmode="numeric" min="0" max="<?= (int)$max ?>" autocomplete="off">
      <button class="btn btn--danger" type="submit" name="aksi" value="kirim"<?= $n === 0 ? ' disabled' : '' ?>><?= $this->Icon->i('mail') ?>Kirim sekarang</button></div>
      <?php if (!$smtp) :
            ?><p class="hint">SMTP belum diatur: email akan dicatat di Outbox dan baru terkirim setelah SMTP aktif.</p><?php
      endif; ?>
    </div>
  <?= $this->Form->end() ?>
  </div>
  <div>
    <div class="card"><div class="card__head"><h2>Pratinjau</h2><p><?= $preview ? 'untuk ' . h($preview['to']) : 'tekan "Pratinjau"' ?></p></div>
      <?php if ($preview) :
            ?><p class="mail-subj"><strong>Subjek:</strong> <?= h($data['subjek']) ?></p><pre class="mail-body"><?= h($preview['body']) ?></pre><?php
      else :
            ?><p class="muted">Pratinjau memakai nama penerima pertama di segmen.</p><?php
      endif; ?>
    </div>
    <div class="card"><div class="card__head"><h2>Penerima (<?= $n ?>)</h2></div>
      <?php if ($recipients === []) :
            ?><p class="muted">Tidak ada penerima pada segmen ini.</p><?php
      else :
            ?><ul class="mlist"><?php foreach (array_slice($recipients, 0, 12) as $r) :
    ?><li><span><strong><?= h($r->company) ?></strong><span class="cell-sub"><?= h($r->name) ?> · <?= h($r->email) ?></span></span></li><?php
            endforeach; ?></ul><?= $n > 12 ? '<p class="muted">+' . ($n - 12) . ' lainnya</p>' : '' ?><?php
      endif; ?>
    </div>
  </div>
</div>
