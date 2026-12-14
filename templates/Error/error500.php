<?php
/**
 * @var \App\View\AppView $this
 * @var string $message
 * @var string $url
 */
use Cake\Core\Configure;

$this->setLayout('error');
$this->assign('title', 'Terjadi kesalahan');
?>
<p class="tag">Galat 500</p>
<h1>Terjadi kesalahan</h1>
<p>Maaf, terjadi gangguan di sisi server. Silakan coba lagi beberapa saat.</p>
<?php if (Configure::read('debug')) : ?><p><code><?= h($message) ?></code></p><?php endif; ?>
