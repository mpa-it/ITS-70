<?php
/**
 * @var \App\View\AppView $this
 * @var \Agenda\Model\Entity\Agenda|null $agenda
 */
use App\Site;

$this->assign('title', 'Pendaftaran diterima · ' . Site::NAME);
$this->assign('head', '<meta name="robots" content="noindex">');
?>
<main id="isi">
<section class="pagehead">
  <div class="wrap">
    <h1 class="display h-mega">Terima <em>kasih</em></h1>
    <p class="lead">Pendaftaran Civil Bukber Anda sudah kami terima dan akan ditinjau panitia. Undangan berkode QR dikirim ke nomor WhatsApp yang Anda isi setelah disetujui.</p>
    <p class="btn-row"><a class="btn btn--primary" href="/agenda/bukber">Tentang Civil Bukber</a><a class="btn btn--outline" href="/">Kembali ke beranda</a></p>
  </div>
</section>
</main>
