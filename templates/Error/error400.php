<?php
/**
 * @var \App\View\AppView $this
 * @var string $message
 * @var string $url
 */
use App\Site;
use Cake\Core\Configure;

$this->setLayout('error');
$code = (int)$this->getResponse()->getStatusCode();
$forbidden = $code === 403;
$this->assign('title', $forbidden ? 'Akses ditolak' : 'Halaman tidak ditemukan');
?>
<p class="errpage__code num-accent" aria-hidden="true"><?= $code ?></p>
<div class="errpage__text">
  <p class="eyebrow">Galat <?= $code ?></p>
  <h1 class="display h-xl"><?= $forbidden ? 'Akses ditolak' : 'Halaman tidak ditemukan' ?></h1>
  <p class="lead"><?= $forbidden ? 'Anda tidak memiliki izin untuk membuka halaman ini.' : 'Alamat yang Anda tuju tidak tersedia atau sudah dipindahkan. Silakan lanjutkan dari salah satu tautan berikut.' ?></p>
  <p class="btn-row"><a class="btn btn--primary" href="/">Kembali ke beranda</a><a class="btn btn--outline" href="/agenda">Lihat agenda</a></p>
  <ul class="errpage__links">
    <li><a href="/sponsorship">Sponsorship</a></li><li><a href="/panitia">Susunan panitia</a></li><li><a href="/identitas-logo">Identitas logo</a></li>
    <li><a href="https://wa.me/<?= h(Site::WA_NUMBER) ?>" rel="noopener">Tanya panitia via WhatsApp</a></li>
  </ul>
  <?php if (Configure::read('debug')) :
        ?><p><code><?= h($message) ?></code></p><?php
  endif; ?>
</div>
