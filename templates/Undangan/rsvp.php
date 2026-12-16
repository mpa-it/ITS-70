<?php
/**
 * @var \App\View\AppView $this
 * @var string $timeToken
 * @var array<string, string> $errors
 * @var array<string, mixed> $old
 * @var \Agenda\Model\Entity\Agenda|null $agenda
 * @var int $max
 */
use App\Service\IdDate;
use App\Site;

$this->assign('title', 'Daftar Civil Bukber · ' . Site::NAME);
$this->assign('description', 'Pendaftaran kehadiran Civil Bukber, rangkaian ' . Site::NAME . '. Undangan berkode QR dikirim setelah disetujui panitia.');
$this->assign('nav', 'agenda');
$val = static fn(string $k): string => (string)($old[$k] ?? '');
$err = static function (string $k) use ($errors): string {
    return isset($errors[$k]) ? '<p class="form__err" id="err-' . h($k) . '">' . h($errors[$k]) . '</p>' : '';
};
$inv = static fn(string $k): string => isset($errors[$k]) ? ' aria-invalid="true" aria-describedby="err-' . h($k) . '"' : '';
?>
<main id="isi">
<section class="pagehead">
  <div class="wrap">
    <nav class="crumbs" aria-label="Jejak halaman"><a href="/">Beranda</a> / <a href="/agenda/bukber">Civil Bukber</a> / Daftar</nav>
    <h1 class="display h-mega">Daftar <em>Civil Bukber</em></h1>
    <p class="lead"><?= $agenda ? h(IdDate::weekday($agenda->starts_on)) . ', ' . h(IdDate::long($agenda->starts_on)) . ' · ' . h($agenda->venue) . '. ' : '' ?>Isi data di bawah. Panitia meninjau pendaftaran lalu mengirim undangan berkode QR lewat WhatsApp.</p>
  </div>
</section>
<section class="section section--ivory section--flush">
  <div class="wrap apply">
    <div class="apply__intro">
      <h2 class="display h-lg">Satu QR untuk Anda &amp; keluarga</h2>
      <ol class="flow">
        <li><b>Daftar</b><span>Isi nama, angkatan, nomor WhatsApp, dan jumlah orang yang hadir (maks. <?= (int)$max ?>).</span></li>
        <li><b>Ditinjau panitia</b><span>Kuota terbatas; panitia mengonfirmasi pendaftaran.</span></li>
        <li><b>Terima undangan</b><span>Tautan undangan berisi kode QR dikirim ke WhatsApp Anda.</span></li>
        <li><b>Tunjukkan QR</b><span>Petugas memindai QR di pintu masuk; satu QR berlaku untuk seluruh anggota yang didaftarkan.</span></li>
      </ol>
    </div>
    <?= $this->Form->create(null, ['url' => '/bukber/daftar', 'class' => 'form form--grid', 'novalidate' => true]) ?>
      <?= $this->Flash->render() ?>
      <input type="hidden" name="_t" value="<?= h($timeToken) ?>">
      <div class="hp" aria-hidden="true"><label for="website">Jangan diisi</label><input type="text" id="website" name="website" tabindex="-1" autocomplete="off"></div>
      <div class="form__row form__row--full"><label for="f-name">Nama lengkap <span class="req" aria-hidden="true">*</span></label><input id="f-name" name="name" type="text" maxlength="160" required autocomplete="name" value="<?= h($val('name')) ?>"<?= $inv('name') ?>><?= $err('name') ?></div>
      <div class="form__row"><label for="f-akt">Angkatan <small>(opsional)</small></label><input id="f-akt" name="angkatan" type="text" maxlength="40" inputmode="numeric" placeholder="mis. 2005" value="<?= h($val('angkatan')) ?>"<?= $inv('angkatan') ?>><?= $err('angkatan') ?></div>
      <div class="form__row"><label for="f-phone">No. WhatsApp <span class="req" aria-hidden="true">*</span></label><input id="f-phone" name="phone" type="tel" maxlength="32" required autocomplete="tel" placeholder="08…" value="<?= h($val('phone')) ?>"<?= $inv('phone') ?>><?= $err('phone') ?></div>
      <div class="form__row"><label for="f-email">E-mail <small>(opsional)</small></label><input id="f-email" name="email" type="email" maxlength="254" autocomplete="email" value="<?= h($val('email')) ?>"<?= $inv('email') ?>><?= $err('email') ?></div>
      <div class="form__row"><label for="f-quota">Jumlah orang hadir <span class="req" aria-hidden="true">*</span></label>
        <select id="f-quota" name="quota"<?= $inv('quota') ?>><?php for ($n = 1; $n <= $max; $n++) :
            ?><option value="<?= $n ?>"<?= (int)$val('quota') === $n ? ' selected' : '' ?>><?= $n === 1 ? '1 orang (saya sendiri)' : $n . ' orang (termasuk saya)' ?></option><?php
                                                     endfor; ?></select><?= $err('quota') ?></div>
      <div class="form__check"><input id="f-consent" type="checkbox" name="consent" value="1" required<?= $inv('consent') ?>><label for="f-consent">Saya menyetujui nama, angkatan, dan nomor WhatsApp saya diproses panitia untuk undangan &amp; check-in Civil Bukber sesuai <a href="/privasi">Kebijakan Privasi</a>.</label></div>
      <?= $err('consent') ?>
      <p class="form__foot"><button class="btn btn--primary" type="submit">Kirim pendaftaran</button><span>Data hanya dipakai panitia untuk undangan dan check-in acara ini.</span></p>
    <?= $this->Form->end() ?>
  </div>
</section>
</main>
