<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Invitation $inv
 * @var string|null $link
 * @var string|null $wa
 * @var list<\App\Model\Entity\Checkin> $history
 */
use App\Model\Entity\Checkin;
use App\Model\Entity\Invitation;
use App\Service\Asset;

$this->assign('title', $inv->code . ' · Undangan Bukber');
$this->append('script', '<script src="' . Asset::url('/js/vendor/qrcode.js') . '" defer></script><script src="' . Asset::url('/js/qr.js') . '" defer></script>');
$p = $inv->quota > 0 ? (int)round($inv->checked_in * 100 / $inv->quota) : 0;
$form = function (string $url, string $label, string $icon, string $cls = 'btn btn--ghost', ?string $confirm = null, array $hidden = []) use ($inv): string {
    $o = ['url' => $url];
    if ($confirm) {
        $o['data-confirm'] = $confirm;
    }
    $h = '';
    foreach ($hidden + ['version' => (string)$inv->version] as $k => $v) {
        $h .= '<input type="hidden" name="' . h($k) . '" value="' . h($v) . '">';
    }

    return $this->Form->create(null, $o) . $h . '<button class="' . h($cls) . '" type="submit">' . $this->Icon->i($icon) . h($label) . '</button>' . $this->Form->end();
};
?>
<header class="ph">
  <div><p class="ph__crumb"><a href="/admin/bukber">Undangan Bukber</a> · <code><?= h($inv->code) ?></code></p><h1><?= h($inv->name) ?></h1>
  <p class="ph__sub"><?= h(Invitation::KINDS[$inv->kind] ?? $inv->kind) ?> · <?= (int)$inv->quota ?> orang<?= $inv->angkatan ? ' · Angkatan ' . h($inv->angkatan) : '' ?> · <span class="ivs ivs--<?= h($inv->status) ?>"><?= h(Invitation::STATUSES[$inv->status] ?? $inv->status) ?></span></p></div>
  <div class="ph__actions"><a class="btn btn--ghost" href="/admin/bukber/<?= (int)$inv->id ?>/ubah"><?= $this->Icon->i('edit') ?>Ubah data</a></div>
</header>

<?php if ($inv->status === 'pending') : ?>
<div class="card decide">
  <div><h2>Pendaftaran dari situs menunggu persetujuan</h2><p>Setelah disetujui, sistem membuat kode QR dan tautan undangan untuk dikirim ke pendaftar.</p></div>
  <div class="decide__act"><?= $form('/admin/bukber/' . (int)$inv->id . '/putuskan', 'Setujui', 'check', 'btn btn--gold', null, ['aksi' => 'setujui']) ?><?= $form('/admin/bukber/' . (int)$inv->id . '/putuskan', 'Tolak', 'close', 'btn btn--ghost', 'Tolak pendaftaran ' . $inv->name . '?', ['aksi' => 'tolak']) ?></div>
</div>
<?php endif; ?>

<div class="dgrid">
  <div class="card">
    <div class="card__head"><h2>Kehadiran</h2><p><span class="att att--<?= h($inv->presence()) ?>"><b><?= (int)$inv->checked_in ?> / <?= (int)$inv->quota ?></b></span></p></div>
    <div class="bigbar" aria-hidden="true"><span class="att__fill att__fill--<?= min(100, (int)(ceil($p / 10) * 10)) ?>"></span></div>
    <p class="muted">Sisa kuota: <strong><?= $inv->remaining() ?></strong> orang<?= $inv->last_checkin_at ? ' · pindaian terakhir ' . h($inv->last_checkin_at->setTimezone('Asia/Jakarta')->format('d-m-Y H:i')) . ' WIB' : '' ?>.</p>
    <?php if ($inv->checked_in > 0) : ?>
    <?= $this->Form->create(null, ['url' => '/admin/bukber/' . (int)$inv->id . '/koreksi', 'class' => 'inline-form', 'data-confirm' => 'Kurangi jumlah hadir? Gunakan hanya bila petugas salah hitung.']) ?>
      <div class="field"><label for="f-kurangi">Koreksi: kurangi jumlah hadir</label><input id="f-kurangi" name="kurangi" type="number" min="1" max="<?= (int)$inv->checked_in ?>" value="1" required></div>
      <button class="btn btn--ghost" type="submit"><?= $this->Icon->i('arrow-left') ?>Kurangi</button>
    <?= $this->Form->end() ?>
    <?php endif; ?>
    <h3 class="card__sub">Riwayat pindaian</h3>
    <?php if ($history === []) : ?>
    <p class="muted">Belum pernah dipindai.</p>
    <?php else : ?>
    <ol class="scanlog">
      <?php foreach ($history as $c) :
            $u = $c->get('user'); ?>
      <li data-r="<?= h($c->result) ?>"><time><?= h($c->created->setTimezone('Asia/Jakarta')->format('d-m H:i:s')) ?></time><b><?= h(Checkin::RESULTS[$c->result] ?? $c->result) ?><?= $c->count ? ' (' . ($c->count > 0 ? '+' : '') . (int)$c->count . ')' : '' ?></b><span><?= h($u ? (string)$u->get('name') : '–') ?><?= $c->device ? ' · ' . h($c->device) : '' ?> · <?= h($c->method) ?></span></li>
      <?php endforeach; ?>
    </ol>
    <?php endif; ?>
  </div>
  <div>
    <div class="card">
      <div class="card__head"><h2>Undangan &amp; QR</h2></div>
<?php if ($link) : ?>
      <div class="invqr"><div class="qr" id="inv-qr" data-qr="<?= h($link) ?>" data-qr-label="Kode QR undangan <?= h($inv->code) ?>" data-qr-size="200"><span class="muted">QR memerlukan JavaScript.</span></div>
        <div>
          <label class="lbl-like" for="inv-link">Tautan undangan pribadi</label>
          <input id="inv-link" class="copyfield" type="text" readonly value="<?= h($link) ?>">
          <p class="btn-row">
            <a class="btn btn--gold" href="<?= h((string)$wa) ?>" target="_blank" rel="noopener"><?= $this->Icon->i('chat') ?>Kirim via WhatsApp</a>
            <a class="btn btn--ghost" href="<?= h($link) ?>" target="_blank" rel="noopener noreferrer"><?= $this->Icon->i('external') ?>Lihat halaman tamu</a>
            <button class="btn btn--ghost" type="button" data-qr-download="QR-<?= h($inv->code) ?>.png" data-qr-for="#inv-qr" hidden><?= $this->Icon->i('download') ?>Unduh QR</button>
          </p>
          <?php if (!$inv->waNumber()) :
                ?><p class="muted">Nomor WA belum diisi: WhatsApp akan meminta Anda memilih kontak.</p><?php
          endif; ?>
          <?= $inv->email ? $form('/admin/bukber/' . (int)$inv->id . '/email', 'Antrekan email undangan', 'mail', 'btn btn--ghost', 'Kirim email undangan ke ' . $inv->email . '? Email tidak dapat ditarik kembali.') : '<p class="muted">Email belum diisi.</p>' ?>
          <p class="muted"><?= $inv->sent_at ? 'Email terakhir diantrekan ' . h($inv->sent_at->setTimezone('Asia/Jakarta')->format('d-m-Y H:i')) . ' WIB.' : '' ?></p>
        </div>
      </div>
<?php elseif ($inv->status === 'pending') : ?>
      <p class="muted">QR dibuat setelah pendaftaran disetujui.</p>
<?php else : ?>
      <p class="muted">Undangan <?= h(mb_strtolower(Invitation::STATUSES[$inv->status] ?? $inv->status)) ?>: QR tidak berlaku untuk masuk.</p>
<?php endif; ?>
    </div>
    <div class="card">
      <div class="card__head"><h2>Data tamu</h2></div>
      <dl class="kv">
        <div><dt>Kode</dt><dd><code><?= h($inv->code) ?></code></dd></div>
        <div><dt>No. WhatsApp</dt><dd><?= $inv->phone ? h($inv->phone) : '–' ?></dd></div>
        <div><dt>Email</dt><dd><?= $inv->email ? h($inv->email) : '–' ?></dd></div>
        <div><dt>Sumber</dt><dd><?= h(Invitation::SOURCES[$inv->source] ?? $inv->source) ?><?= $inv->consent_at ? ' · setuju PDP ' . h($inv->consent_at->setTimezone('Asia/Jakarta')->format('d-m-Y H:i')) : '' ?></dd></div>
        <?php if ($inv->notes) :
            ?><div><dt>Catatan</dt><dd><?= nl2br(h($inv->notes)) ?></dd></div><?php
        endif; ?>
      </dl>
    </div>
    <div class="card">
      <div class="card__head"><h2>Tindakan</h2></div>
      <div class="btn-row">
        <?php if ($inv->status === 'approved') : ?>
            <?= $form('/admin/bukber/' . (int)$inv->id . '/token', 'Ganti kode QR', 'key', 'btn btn--ghost', 'Buat kode QR baru? QR & tautan lama langsung tidak berlaku; kirim ulang tautan baru ke tamu.') ?>
            <?= $form('/admin/bukber/' . (int)$inv->id . '/putuskan', 'Cabut undangan', 'close', 'btn btn--ghost', 'Cabut undangan ' . $inv->name . '? QR tidak bisa dipakai masuk.', ['aksi' => 'cabut']) ?>
        <?php elseif (in_array($inv->status, ['revoked', 'rejected'], true)) : ?>
            <?= $form('/admin/bukber/' . (int)$inv->id . '/putuskan', 'Aktifkan kembali', 'check', 'btn btn--ghost', null, ['aksi' => 'aktifkan']) ?>
        <?php endif; ?>
        <?= $form('/admin/bukber/' . (int)$inv->id . '/hapus', 'Hapus', 'trash', 'btn btn--danger', 'Hapus undangan ' . $inv->code . '? QR-nya tidak berlaku lagi. Riwayat pindaian tetap tersimpan.') ?>
      </div>
    </div>
  </div>
</div>
