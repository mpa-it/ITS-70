<?php
/**
 * Halaman undangan pribadi + kode QR masuk. Tidak menampilkan data kontak.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Invitation $inv
 * @var string $link
 * @var \Agenda\Model\Entity\Agenda|null $agenda
 */
use App\Model\Entity\Invitation;
use App\Service\Asset;
use App\Service\IdDate;
use App\Site;

$this->assign('title', 'Undangan Civil Bukber · ' . Site::NAME);
$this->assign('head', '<meta name="robots" content="noindex, nofollow">');
$this->assign('bodyClass', 'invite-body');
$valid = $inv->status === 'approved';
$time = $agenda ? trim((string)($agenda->time_text ?? '')) : '';
?>
<main id="isi" class="invite">
  <article class="ticket" aria-labelledby="judul-undangan">
    <header class="ticket__head">
      <img src="/logo/logo-white.svg" alt="Logo 70 Tahun Teknik Sipil ITS" width="88" height="83">
      <div><p class="ticket__eyebrow">Undangan pribadi</p><h1 id="judul-undangan">Civil Bukber</h1><p class="ticket__sub"><?= h(Site::NAME) ?></p></div>
    </header>
    <div class="ticket__body">
      <p class="ticket__to">Kepada</p>
      <p class="ticket__name"><?= h($inv->name) ?></p>
      <p class="ticket__meta"><?= $inv->angkatan ? 'Angkatan ' . h($inv->angkatan) . ' · ' : '' ?><?= h(Invitation::KINDS[$inv->kind] ?? $inv->kind) ?> · berlaku <strong><?= (int)$inv->quota ?> orang</strong></p>
<?php if ($valid) : ?>
      <div class="ticket__qr qr" id="tiket-qr" data-qr="<?= h($link) ?>" data-qr-label="Kode QR masuk Civil Bukber untuk <?= h($inv->name) ?>" data-qr-size="240"><span class="muted">Kode QR memerlukan JavaScript. Tunjukkan kode <?= h($inv->code) ?> kepada panitia.</span></div>
      <p class="ticket__code">Kode: <b><?= h($inv->code) ?></b></p>
      <?php if ($inv->checked_in > 0) : ?>
      <p class="ticket__state ticket__state--<?= $inv->remaining() > 0 ? 'part' : 'full' ?>"><?= $this->Icon->i('check') ?><?= $inv->remaining() > 0 ? (int)$inv->checked_in . ' dari ' . (int)$inv->quota . ' orang sudah masuk. Sisa ' . $inv->remaining() . '.' : 'Seluruh ' . (int)$inv->quota . ' orang sudah masuk. Selamat bersilaturahmi!' ?></p>
      <?php endif; ?>
      <p class="btn-row ticket__actions"><button class="btn btn--primary" type="button" data-qr-download="Undangan-Civil-Bukber-<?= h($inv->code) ?>.png" data-qr-for="#tiket-qr" hidden><?= $this->Icon->i('download') ?>Simpan QR ke galeri</button></p>
<?php elseif ($inv->status === 'pending') : ?>
      <p class="ticket__state ticket__state--wait"><?= $this->Icon->i('clock') ?>Pendaftaran Anda sedang ditinjau panitia.</p>
<?php else : ?>
      <p class="ticket__state ticket__state--bad"><?= $this->Icon->i('alert') ?>Undangan ini tidak berlaku lagi. Hubungi panitia bila Anda merasa ini keliru.</p>
<?php endif; ?>
    </div>
    <dl class="ticket__facts">
      <div><dt><?= $this->Icon->i('calendar') ?>Tanggal</dt><dd><?= $agenda ? h(IdDate::weekday($agenda->starts_on)) . ', ' . h(IdDate::long($agenda->starts_on)) : 'Diumumkan panitia' ?></dd></div>
      <div><dt><?= $this->Icon->i('clock') ?>Waktu</dt><dd><?= $time !== '' ? h($time) : 'Diumumkan panitia' ?></dd></div>
      <div><dt><?= $this->Icon->i('pin') ?>Lokasi</dt><dd><?= $agenda ? h($agenda->venue) : 'Diumumkan panitia' ?></dd></div>
    </dl>
    <footer class="ticket__foot">
      <p><strong>Cara masuk:</strong> tunjukkan QR ini (layar ponsel atau cetakan) kepada petugas di pintu masuk. <?= $inv->kind === 'kelompok' ? 'Satu QR berlaku untuk seluruh anggota kelompok; anggota boleh datang bertahap sampai kuota terpenuhi.' : '' ?></p>
      <p>Mohon tidak membagikan tautan atau QR ini kepada orang lain. Pertanyaan: WhatsApp <?= h(Site::WA_NAME) ?> <a href="https://wa.me/<?= h(Site::WA_NUMBER) ?>" rel="noopener"><?= h(Site::WA_DISPLAY) ?></a>.</p>
    </footer>
  </article>
  <?php if ($agenda) :
        ?><p class="invite__more"><a href="/agenda/<?= h($agenda->slug) ?>">Tentang Civil Bukber</a></p><?php
  endif; ?>
</main>
<script src="<?= Asset::url('/js/vendor/qrcode.js') ?>" defer></script>
<script src="<?= Asset::url('/js/qr.js') ?>" defer></script>
