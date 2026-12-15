<?php
/**
 * @var \App\View\AppView $this
 * @var string|null $meaning
 * @var array{name:string, credit:string}|null $winner
 * @var bool $rules
 */
use App\Site;

$this->assign('title', 'Identitas Logo · ' . Site::NAME);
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
<section class="phero">
  <div class="phero__aurora" aria-hidden="true"></div>
  <p class="phero__big" aria-hidden="true" data-parallax="0.12">70</p>
  <div class="wrap phero__grid">
    <div>
      <nav class="crumbs" aria-label="Jejak halaman"><a href="/">Beranda</a> / Identitas Logo</nav>
      <h1 class="display" data-split>The Connecting Span</h1>
      <?php if ($meaning !== null) :
            ?><div class="lead" data-reveal><?php foreach (preg_split('/\R{2,}/', $meaning) ?: [] as $p) :
    ?><p><?= nl2br(h($p)) ?></p><?php
            endforeach; ?></div><?php
      endif; ?>
      <?php if ($winner !== null) :
            ?><p class="muted">Karya <strong><?= h($winner['name']) ?></strong><?= $winner['credit'] !== '' ? ' · ' . h($winner['credit']) : '' ?></p><?php
      endif; ?>
    </div>
    <div class="identity__logo" data-reveal><img src="/logo/logo-color.svg" alt="" width="360" height="339" decoding="async" data-parallax="-0.04"></div>
  </div>
</section>
<section class="section section--tight">
  <div class="wrap">
    <div class="shead"><div><p class="eyebrow" data-reveal>Varian</p><h2 class="display h-xl" data-split>Empat varian resmi</h2></div><p class="lead" data-reveal>Unduh dalam format SVG (vektor) atau PNG transparan.</p></div>
    <div class="variants">
      <?php foreach ($v as [$k, $cls, $file, $alt, $cap, $dl]) : ?>
      <figure class="variant" data-reveal><div class="plate <?= h($cls) ?>"><img src="/logo/<?= h($file) ?>" alt="<?= h($alt) ?>" width="<?= $k === 'D' ? 160 : 300 ?>" height="<?= $k === 'D' ? 100 : 282 ?>" loading="lazy"><i aria-hidden="true"></i></div>
        <figcaption><b><?= h($k) ?></b><span><?= h($cap) ?></span>
          <span class="btn-row"><a href="/logo/unduh/<?= h($dl) ?>.svg" download>SVG</a><a href="/logo/unduh/<?= h($dl) ?>.png" download>PNG</a></span></figcaption></figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<section class="section section--ivory">
  <div class="wrap">
    <div class="shead"><div><p class="eyebrow" data-reveal>Co-brand</p><h2 class="display h-xl" data-split>Bersama Departemen Teknik Sipil ITS</h2></div><p class="lead" data-reveal>Logo ITS dan Departemen Teknik Sipil selalu mendampingi logo 70th, dipisah garis tipis dan sejajar pada tinggi yang sama.</p></div>
    <div class="cobrand" data-reveal>
      <img src="/logo/its-teknik-sipil-warna.png" alt="<?= h(Site::ITS_ALT) ?>" width="184" height="56" loading="lazy">
      <span class="cobrand__sep" aria-hidden="true"></span>
      <img src="/logo/logo-color.svg" alt="Logo 70 Tahun Teknik Sipil ITS" width="60" height="56" loading="lazy">
    </div>
  </div>
</section>
<section class="section" aria-labelledby="judul-palet">
  <div class="wrap">
    <div class="shead"><div><p class="eyebrow" data-reveal>Warna &amp; huruf</p><h2 class="display h-xl" id="judul-palet" data-split>Palet dari logo</h2></div><p class="lead" data-reveal>Warna diukur langsung dari berkas logo "The Connecting Span"; emas dipakai sebagai aksen tipis di materi acara.</p></div>
    <ul class="palette">
      <li><span class="swatch swatch--navy" aria-hidden="true"></span><b>Navy</b><code>#013880</code><small>Angka "7", teks logo</small></li>
      <li><span class="swatch swatch--blue" aria-hidden="true"></span><b>Biru</b><code>#0458A9</code><small>Cincin "0"</small></li>
      <li><span class="swatch swatch--span" aria-hidden="true"></span><b>Biru lengkung</b><code>#3496E4</code><small>Garis "span"</small></li>
      <li><span class="swatch swatch--sky" aria-hidden="true"></span><b>Biru muda</b><code>#49AFF7</code><small>Sorot gradasi</small></li>
      <li><span class="swatch swatch--gold" aria-hidden="true"></span><b>Emas</b><code>#C9A24F</code><small>Aksen situs &amp; materi acara</small></li>
      <li><span class="swatch swatch--ivory" aria-hidden="true"></span><b>Gading</b><code>#FAF6EC</code><small>Latar terang</small></li>
    </ul>
    <div class="typeset">
      <div><p class="typeset__sample typeset__sample--brand">Aa</p><b>Montserrat</b><small>Judul &amp; teks logo · padanan huruf logo 70th</small></div>
      <div><p class="typeset__sample typeset__sample--body">Aa</p><b>Inter</b><small>Teks isi &amp; antarmuka</small></div>
      <div><p class="typeset__sample typeset__sample--accent">1957</p><b>Cinzel</b><small>Aksen angka (minimal)</small></div>
    </div>
  </div>
</section>
<section class="section section--ivory">
  <div class="wrap">
    <div class="shead"><div><p class="eyebrow" data-reveal>Aturan pemakaian</p><h2 class="display h-xl" data-split>Batasan pemakaian</h2></div></div>
    <div class="rules">
      <?php if ($rules) : ?>
      <div class="clear-space" data-reveal><div class="clear-space__inner"><img src="/logo/logo-color.svg" alt="Contoh ruang bebas logo" width="300" height="282" loading="lazy"></div></div>
      <?php endif; ?>
      <div data-reveal><ul class="rule-list">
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
