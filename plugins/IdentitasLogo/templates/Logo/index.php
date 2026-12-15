<?php
/**
 * Identitas Logo "The Connecting Span": filosofi, anatomi, warna, tipografi, panduan, unduhan.
 * Makna resmi (umum & per elemen) hanya dari isian admin; uraian bentuk & angka warna bersifat faktual
 * (warna dan proporsi diukur dari berkas logo-color.svg).
 *
 * @var \App\View\AppView $this
 * @var string|null $meaning
 * @var array{name:string, credit:string}|null $winner
 * @var bool $rules
 * @var array<string, string|null> $elements
 */
use App\Site;
use IdentitasLogo\LogoContent;

$this->assign('title', 'Identitas Logo · ' . Site::NAME);
$this->assign('description', 'Logo 70 Tahun Teknik Sipil ITS "The Connecting Span": filosofi, anatomi elemen, warna, tipografi, panduan pemakaian, dan unduhan SVG/PNG.');
$this->assign('nav', 'logo');
$this->assign('ogImage', Site::url() . '/logo/unduh/70th-logo-berwarna.png');
$v = [
    ['A', '', 'logo-color.svg', 'Logo berwarna untuk latar putih', 'Berwarna · latar putih/terang', '70th-logo-berwarna'],
    ['B', 'plate--navy', 'logo-white.svg', 'Logo putih untuk latar navy', 'Putih · latar navy/foto gelap', '70th-logo-putih'],
    ['C', 'plate--grey', 'logo-black.svg', 'Logo hitam monokrom', 'Hitam · cetak satu warna', '70th-logo-hitam'],
    ['D', '', 'mark-color.svg', 'Ikon 70 tanpa teks', 'Ikon 70 · favicon, avatar', '70th-ikon-berwarna'],
];
// Uraian bentuk (yang terlihat pada berkas logo), bukan tafsir makna.
$shape = [
    'logo.el_seven' => 'Bidang navy tegas dengan potongan diagonal; warna paling dominan pada logo.',
    'logo.el_zero' => 'Cincin tebal bergradasi dari navy ke biru, membentuk angka nol.',
    'logo.el_span' => 'Lengkung biru terang yang menyambungkan angka "7" dan "0" dalam satu gerak.',
    'logo.el_name' => 'Huruf sans-serif tebal berwarna navy, rata tengah di bawah angka 70.',
    'logo.el_years' => 'Rentang 1957 sampai 2027: tujuh puluh tahun Teknik Sipil ITS.',
    'logo.el_tagline' => 'Tema rangkaian acara, ditulis miring dengan huruf lebih ringan.',
];
// Proporsi luas warna pada logo berwarna (diukur dari render 1200 px logo-color.svg, piksel dikelompokkan ke warna terdekat).
$colors = [
    ['navy', 'Navy', '#013880', '1 · 56 · 128', 61.5, 'Angka "7", sisi gelap cincin "0", seluruh teks logo'],
    ['blue', 'Biru', '#0458A9', '4 · 88 · 169', 27.9, 'Badan cincin "0"'],
    ['span', 'Biru lengkung', '#3496E4', '52 · 150 · 228', 10.3, 'Lengkung "span"'],
    ['sky', 'Biru muda', '#49AFF7', '73 · 175 · 247', 0.3, 'Titik sorot gradasi'],
];
$toc = ['filosofi' => 'Filosofi', 'anatomi' => 'Anatomi', 'warna' => 'Warna', 'tipografi' => 'Tipografi', 'panduan' => 'Panduan', 'unduh' => 'Unduh'];
?>
<main id="isi">
<section class="lghero">
  <div class="wrap lghero__grid">
    <div class="lghero__text">
      <nav class="crumbs" aria-label="Jejak halaman"><a href="/">Beranda</a> / Identitas Logo</nav>
      <p class="eyebrow">Identitas visual · 70 Tahun Teknik Sipil ITS</p>
      <h1 class="display lghero__title" data-split>The Connecting Span</h1>
      <p class="lead">Pedoman ringkas logo peringatan 70 tahun Teknik Sipil ITS: filosofi, bagian-bagian logo, warna, huruf, cara pakai yang benar, dan berkas resmi untuk diunduh.</p>
      <nav class="lgtoc" aria-label="Isi halaman"><?php foreach ($toc as $id => $t) :
            ?><a href="#<?= h($id) ?>"><?= h($t) ?></a><?php
                                                    endforeach; ?></nav>
    </div>
    <figure class="lghero__logo" data-reveal><img src="/logo/logo-color.svg" alt="Logo 70 Tahun Teknik Sipil ITS, 1957 - 2027, Sambung Rasa Sambang Kampus" width="460" height="433" fetchpriority="high"></figure>
  </div>
</section>

<section class="section lgphil" id="filosofi" aria-labelledby="judul-filosofi">
  <div class="wrap lgphil__grid">
    <figure class="lgphil__img" data-reveal><img src="/photo/logo-sketsa.webp" alt="Ilustrasi proses merancang logo di meja gambar" width="1200" height="896" loading="lazy" decoding="async"></figure>
    <div>
      <p class="eyebrow" data-reveal>01 · Filosofi</p>
      <h2 class="display h-xl" id="judul-filosofi" data-split>Satu bentang, tujuh puluh tahun</h2>
<?php if ($meaning !== null) : ?>
      <div class="lgphil__text" data-reveal><?php foreach (preg_split('/\R{2,}/', $meaning) ?: [] as $p) :
            ?><p><?= nl2br(h($p)) ?></p><?php
                                            endforeach; ?></div>
<?php else : ?>
      <blockquote class="lgphil__quote" data-reveal><p><?= h(Site::TAGLINE) ?></p><footer>Tema rangkaian Goes to 70th</footer></blockquote>
      <p class="lgphil__text" data-reveal>Visualisasi 70 tahun keeratan alumni Teknik Sipil ITS dalam membangun individu, institusi, dan bangsa.</p>
<?php endif; ?>
<?php if ($winner !== null) : ?>
      <p class="lgphil__credit" data-reveal><?= $this->Icon->i('sparkle') ?><span>Karya <strong><?= h($winner['name']) ?></strong><?= $winner['credit'] !== '' ? ' · ' . h($winner['credit']) : '' ?></span></p>
<?php endif; ?>
    </div>
  </div>
</section>

<section class="section section--ivory" id="anatomi" aria-labelledby="judul-anatomi">
  <div class="wrap">
    <div class="shead"><div><p class="eyebrow" data-reveal>02 · Anatomi</p><h2 class="display h-xl" id="judul-anatomi" data-split>Enam elemen pembentuk</h2></div><p class="lead" data-reveal>Nomor pada gambar sesuai dengan uraian di sampingnya.</p></div>
    <div class="anat">
      <figure class="anat__fig" data-reveal>
        <img src="/logo/logo-color.svg" alt="Logo 70 dengan penanda nomor elemen" width="560" height="527" loading="lazy">
        <?php for ($i = 1; $i <= 6; $i++) :
            ?><span class="anat__pin anat__pin--<?= $i ?>" aria-hidden="true"><?= $i ?></span><?php
        endfor; ?>
      </figure>
      <ol class="anat__list">
<?php $i = 0;
foreach (LogoContent::ELEMENTS as $k => $label) :
    $i++; ?>
        <li data-reveal><span class="anat__no" aria-hidden="true"><?= $i ?></span><div><h3><?= h($label) ?></h3><p><?= h($shape[$k]) ?></p><?php if (!empty($elements[$k])) :
            ?><p class="anat__mean"><b>Makna:</b> <?= nl2br(h((string)$elements[$k])) ?></p><?php
                                                                                    endif; ?></div></li>
<?php endforeach; ?>
      </ol>
    </div>
  </div>
</section>

<section class="section" id="warna" aria-labelledby="judul-warna">
  <div class="wrap">
    <div class="shead"><div><p class="eyebrow" data-reveal>03 · Warna</p><h2 class="display h-xl" id="judul-warna" data-split>Palet dari logo</h2></div><p class="lead" data-reveal>Empat biru diukur langsung dari berkas logo. Batang di bawah menunjukkan porsi luas tiap warna pada logo berwarna.</p></div>
    <div class="ratio" role="img" aria-label="Porsi warna pada logo: Navy 61,5 persen, Biru 27,9 persen, Biru lengkung 10,3 persen, Biru muda 0,3 persen">
      <?php foreach ($colors as [$cls, $name, , , $pct]) :
            ?><span class="ratio__seg ratio__seg--<?= h($cls) ?>"><b><?= number_format($pct, 1, ',', '') ?>%</b><small><?= h($name) ?></small></span><?php
      endforeach; ?>
    </div>
    <ul class="lgcolors">
<?php foreach ($colors as [$cls, $name, $hex, $rgb, $pct, $use]) : ?>
      <li data-reveal><span class="lgcolors__chip lgcolors__chip--<?= h($cls) ?>" aria-hidden="true"></span><div><h3><?= h($name) ?></h3><dl><div><dt>HEX</dt><dd><code><?= h($hex) ?></code></dd></div><div><dt>RGB</dt><dd><?= h($rgb) ?></dd></div><div><dt>Porsi</dt><dd><?= number_format($pct, 1, ',', '') ?>%</dd></div></dl><p><?= h($use) ?></p></div></li>
<?php endforeach; ?>
    </ul>
    <div class="lgsupport">
      <h3>Warna pendukung situs &amp; materi acara</h3>
      <ul>
        <li><span class="swatch swatch--gold" aria-hidden="true"></span><b>Emas</b><code>#C9A24F</code><small>Aksen tipis: garis, label, tombol utama. Bukan bagian logo.</small></li>
        <li><span class="swatch swatch--ivory" aria-hidden="true"></span><b>Gading</b><code>#FAF6EC</code><small>Latar terang yang hangat.</small></li>
        <li><span class="swatch swatch--white" aria-hidden="true"></span><b>Putih</b><code>#FFFFFF</code><small>Latar utama logo berwarna.</small></li>
      </ul>
    </div>
  </div>
</section>

<section class="section section--dark on-dark" id="tipografi" aria-labelledby="judul-tipo">
  <div class="wrap">
    <div class="shead"><div><p class="eyebrow eyebrow--light" data-reveal>04 · Tipografi</p><h2 class="display h-xl" id="judul-tipo" data-split>Huruf pendamping</h2></div><p class="lead" data-reveal>Tiga keluarga huruf bebas lisensi (Google Fonts) untuk situs dan materi acara. Montserrat dipilih sebagai padanan bentuk huruf tebal pada logo.</p></div>
    <div class="tspec">
      <article class="tspec__card tspec__card--brand" data-reveal>
        <p class="tspec__role">Judul &amp; label</p>
        <p class="tspec__big">TEKNIK SIPIL ITS</p>
        <p class="tspec__glyphs">ABCDEFGHIJKLMNOPQRSTUVWXYZ<br>0123456789</p>
        <p class="tspec__weights"><span class="w4">Regular</span><span class="w6">SemiBold</span><span class="w8">ExtraBold</span></p>
        <h3>Montserrat</h3>
      </article>
      <article class="tspec__card tspec__card--body" data-reveal>
        <p class="tspec__role">Teks isi &amp; antarmuka</p>
        <p class="tspec__para">Rangkaian Goes to 70th menghubungkan alumni lintas angkatan menuju Puncak Civil Reunion di Graha ITS, Surabaya.</p>
        <p class="tspec__glyphs">Aa Bb Cc 123 · 16 px / 1,6</p>
        <h3>Inter</h3>
      </article>
      <article class="tspec__card tspec__card--accent" data-reveal>
        <p class="tspec__role">Aksen angka (secukupnya)</p>
        <p class="tspec__big">1957 · 2027</p>
        <p class="tspec__glyphs">Tanggal, hitung mundur, angka besar</p>
        <h3>Cinzel</h3>
      </article>
    </div>
  </div>
</section>

<section class="section" id="panduan" aria-labelledby="judul-panduan">
  <div class="wrap">
    <div class="shead"><div><p class="eyebrow" data-reveal>05 · Panduan</p><h2 class="display h-xl" id="judul-panduan" data-split>Pakai dengan benar</h2></div><p class="lead" data-reveal>Selalu gunakan berkas resmi di bawah. Jangan menggambar ulang atau mengetik ulang teks logo.</p></div>
    <h3 class="dodont__head dodont__head--do"><?= $this->Icon->i('check') ?>Boleh</h3>
    <ul class="dodont">
      <li data-reveal><div class="dodont__plate"><img src="/logo/logo-color.svg" alt="" width="160" height="151" loading="lazy"></div><p>Logo berwarna di atas latar putih atau gading.</p></li>
      <li data-reveal><div class="dodont__plate dodont__plate--navy"><img src="/logo/logo-white.svg" alt="" width="160" height="151" loading="lazy"></div><p>Logo putih di atas navy.</p></li>
      <li data-reveal><div class="dodont__plate dodont__plate--photo"><img class="dodont__bg" src="/photo/gerbang-civil-k.webp" alt="" width="800" height="457" loading="lazy"><img src="/logo/logo-white.svg" alt="" width="160" height="151" loading="lazy"></div><p>Logo putih di atas foto yang digelapkan.</p></li>
      <li data-reveal><div class="dodont__plate dodont__plate--grey"><img src="/logo/logo-black.svg" alt="" width="160" height="151" loading="lazy"></div><p>Logo hitam untuk cetak satu warna.</p></li>
    </ul>
    <h3 class="dodont__head dodont__head--dont"><?= $this->Icon->i('close') ?>Jangan</h3>
    <ul class="dodont dodont--dont">
      <li data-reveal><div class="dodont__plate"><img class="x-stretch" src="/logo/logo-color.svg" alt="" width="160" height="151" loading="lazy"></div><p>Meregangkan atau memipihkan.</p></li>
      <li data-reveal><div class="dodont__plate"><img class="x-rotate" src="/logo/logo-color.svg" alt="" width="160" height="151" loading="lazy"></div><p>Memutar atau memiringkan.</p></li>
      <li data-reveal><div class="dodont__plate"><img class="x-recolor" src="/logo/logo-color.svg" alt="" width="160" height="151" loading="lazy"></div><p>Mengganti warna atau menambah bayangan.</p></li>
      <li data-reveal><div class="dodont__plate dodont__plate--low"><img src="/logo/logo-color.svg" alt="" width="160" height="151" loading="lazy"></div><p>Menaruh di latar berkontras rendah.</p></li>
    </ul>
<?php if ($rules) : ?>
    <div class="rules">
      <div class="clear-space" data-reveal><div class="clear-space__inner"><img src="/logo/logo-color.svg" alt="Contoh ruang bebas logo" width="300" height="282" loading="lazy"></div></div>
      <div data-reveal><ul class="rule-list">
        <li><strong>Ruang bebas:</strong> sisakan jarak minimal setinggi angka "7" pada logo di semua sisi.</li>
        <li><strong>Ukuran minimum:</strong> lockup penuh 24 mm / 120 px lebar; ikon 70 saja 10 mm / 32 px lebar.</li>
      </ul></div>
    </div>
<?php endif; ?>
    <div class="lgcobrand" data-reveal>
      <div><h3>Co-brand bersama Departemen</h3><p>Logo ITS dan Departemen Teknik Sipil selalu mendampingi logo 70th, dipisah garis tipis dan sejajar pada tinggi yang sama.</p></div>
      <div class="cobrand">
        <img src="/logo/its-teknik-sipil-warna.png" alt="<?= h(Site::ITS_ALT) ?>" width="184" height="56" loading="lazy">
        <span class="cobrand__sep" aria-hidden="true"></span>
        <img src="/logo/logo-color.svg" alt="Logo 70 Tahun Teknik Sipil ITS" width="60" height="56" loading="lazy">
      </div>
    </div>
  </div>
</section>

<section class="section section--ivory" id="unduh" aria-labelledby="judul-unduh">
  <div class="wrap">
    <div class="shead"><div><p class="eyebrow" data-reveal>06 · Unduh</p><h2 class="display h-xl" id="judul-unduh" data-split>Empat varian resmi</h2></div><p class="lead" data-reveal>SVG (vektor, untuk cetak &amp; desain) atau PNG transparan (untuk dokumen &amp; media sosial).</p></div>
    <div class="variants">
      <?php foreach ($v as [$k, $cls, $file, $alt, $cap, $dl]) : ?>
      <figure class="variant" data-reveal><div class="plate <?= h($cls) ?>"><img src="/logo/<?= h($file) ?>" alt="<?= h($alt) ?>" width="<?= $k === 'D' ? 160 : 300 ?>" height="<?= $k === 'D' ? 100 : 282 ?>" loading="lazy"><i aria-hidden="true"></i></div>
        <figcaption><b><?= h($k) ?></b><span><?= h($cap) ?></span>
          <span class="btn-row"><a href="/logo/unduh/<?= h($dl) ?>.svg" download>SVG<span class="visually-hidden"> <?= h($cap) ?></span></a><a href="/logo/unduh/<?= h($dl) ?>.png" download>PNG<span class="visually-hidden"> <?= h($cap) ?></span></a></span></figcaption></figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>
</main>
