<?php
/**
 * @var \App\View\AppView $this
 * @var string $message
 * @var string $url
 */
use App\Site;
use Cake\Core\Configure;

$this->setLayout('error');
$this->assign('title', 'Terjadi kesalahan');
?>
<p class="errpage__code num-accent" aria-hidden="true">500</p>
<div class="errpage__text">
  <p class="eyebrow">Galat 500</p>
  <h1 class="display h-xl">Terjadi kesalahan</h1>
  <p class="lead">Maaf, terjadi gangguan di sisi server. Silakan muat ulang halaman beberapa saat lagi. Bila berlanjut, kabari panitia.</p>
  <p class="btn-row"><a class="btn btn--primary" href="/">Kembali ke beranda</a><a class="btn btn--outline" href="mailto:<?= h(Site::EMAIL) ?>">Kabari panitia</a></p>
  <?php if (Configure::read('debug')) :
        ?><p><code><?= h($message) ?></code></p><?php
  endif; ?>
</div>
