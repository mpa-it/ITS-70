<?php
/**
 * @var \App\View\AppView $this
 * @var string $message
 * @var string $url
 */
use Cake\Core\Configure;

$this->setLayout('error');
$code = (int)$this->getResponse()->getStatusCode();
$this->assign('title', $code === 403 ? 'Akses ditolak' : 'Halaman tidak ditemukan');
?>
<p class="tag">Galat <?= $code ?></p>
<h1><?= $code === 403 ? 'Akses ditolak' : 'Halaman tidak ditemukan' ?></h1>
<p><?= $code === 403 ? 'Anda tidak memiliki izin untuk membuka halaman ini.' : 'Alamat yang Anda tuju tidak tersedia.' ?></p>
<?php if (Configure::read('debug')) : ?><p><code><?= h($message) ?></code></p><?php endif; ?>
