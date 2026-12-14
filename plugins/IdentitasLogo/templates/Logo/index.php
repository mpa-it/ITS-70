<?php
/**
 * @var \Cake\View\View $this
 * @var string|null $meaning
 * @var array{name:string, credit:string}|null $winner
 * @var bool $rules
 */
use App\Site;

$this->assign('title', 'Identitas Logo');
$this->assign('description', 'Logo 70 Tahun Teknik Sipil ITS "The Connecting Span": varian, unduhan SVG/PNG, dan panduan pemakaian.');
$this->assign('nav', 'logo');
$v = [
    ['A', '', 'logo-color.svg', 'Logo berwarna untuk latar putih', 'Berwarna · latar putih/terang', '70th-logo-berwarna'],
    ['B', 'plate--navy', 'logo-white.svg', 'Logo putih untuk latar navy', 'Putih · latar navy/foto gelap', '70th-logo-putih'],
    ['C', 'plate--grey', 'logo-black.svg', 'Logo hitam monokrom', 'Hitam · cetak satu warna', '70th-logo-hitam'],
    ['D', '', 'mark-color.svg', 'Ikon 70 tanpa teks', 'Ikon 70 · favicon, avatar', '70th-ikon-berwarna'],
];
?>
<main id="isi">
<section class="section blueprint">
  <div class="container">
    <div class="s-head"><p class="tag s-head__no">Identitas logo</p>
      <div><h1 class="display">The Connecting Span</h1>
        <?php if ($meaning !== null) :
            ?><?php foreach (preg_split('/\R{2,}/', $meaning) ?: [] as $p) :
    ?><p><?= nl2br(h($p)) ?></p><?php
            endforeach; ?><?php
        endif; ?>
        <?php if ($winner !== null) :
            ?><p class="muted">Karya <strong><?= h($winner['name']) ?></strong><?= $winner['credit'] !== '' ? ' · ' . h($winner['credit']) : '' ?></p><?php
        endif; ?>
      </div></div>
    <div class="variants">
      <?php foreach ($v as [$k, $cls, $file, $alt, $cap, $dl]) : ?>
      <figure class="variant"><div class="plate <?= h($cls) ?>"><img src="/logo/<?= h($file) ?>" alt="<?= h($alt) ?>" width="<?= $k === 'D' ? 160 : 300 ?>" height="<?= $k === 'D' ? 100 : 282 ?>"><i aria-hidden="true"></i></div>
        <figcaption><b><?= h($k) ?></b><span><?= h($cap) ?></span>
          <span class="btn-row"><a href="/logo/unduh/<?= h($dl) ?>.svg" download>SVG</a> · <a href="/logo/unduh/<?= h($dl) ?>.png" download>PNG</a></span></figcaption></figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<section class="section">
  <div class="container">
    <div class="s-head"><p class="tag s-head__no">Co-brand</p>
      <div><h2 class="display">Bersama Departemen Teknik Sipil ITS</h2><p>Logo ITS dan Departemen Teknik Sipil selalu mendampingi logo 70th, dipisah garis tipis dan sejajar pada tinggi yang sama.</p></div></div>
    <div class="cobrand">
      <img src="/logo/its-teknik-sipil-warna.png" alt="<?= h(Site::ITS_ALT) ?>" width="184" height="56">
      <span class="cobrand__sep" aria-hidden="true"></span>
      <img src="/logo/logo-color.svg" alt="Logo 70 Tahun Teknik Sipil ITS" width="60" height="56">
    </div>
  </div>
</section>
<section class="section section--paper2">
  <div class="container">
    <div class="s-head"><p class="tag s-head__no">Aturan pemakaian</p><div><h2 class="display">Batasan pemakaian</h2></div></div>
    <div class="rules">
      <?php if ($rules) : ?>
      <div class="clear-space"><div class="clear-space__inner"><img src="/logo/logo-color.svg" alt="Contoh ruang bebas logo" width="300" height="282"></div></div>
      <?php endif; ?>
      <div><ul class="rule-list">
        <?php if ($rules) : ?>
        <li><strong>Ruang bebas:</strong> sisakan jarak minimal setinggi angka "7" pada logo di semua sisi.</li>
        <li><strong>Ukuran minimum:</strong> lockup penuh 24 mm / 120 px lebar; ikon 70 saja 10 mm / 32 px lebar.</li>
        <?php endif; ?>
        <li><strong>Jangan</strong> mengubah proporsi, memiringkan, memutar, mewarnai ulang, menambah bayangan, atau menaruh di atas latar berkontras rendah.</li>
        <li>Gunakan varian putih di atas foto/video gelap atau navy; hitam hanya untuk cetak satu warna.</li></ul>
      </div>
    </div>
  </div>
</section>
</main>
