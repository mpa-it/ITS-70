<?php
/**
 * Identitas Logo "The Connecting Span": filosofi, konsep & anatomi, keterkaitan tema, proses perancangan,
 * warna, tipografi, panduan, penerapan, unduhan.
 * Sumber: dokumen resmi desainer (konsep, palet, tipografi, sketsa, mockup). Makna umum & per elemen diambil
 * dari isian admin (diisi awal dengan teks resmi lewat migrasi); uraian bentuk bersifat faktual.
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
$this->assign('description', 'Logo 70 Tahun Teknik Sipil ITS "The Connecting Span": filosofi, makna elemen, keterkaitan dengan tema, proses perancangan, warna, tipografi, panduan pemakaian, dan unduhan SVG/PNG.');
$this->assign('nav', 'logo');
$this->assign('ogImage', Site::url() . '/logo/unduh/70th-logo-berwarna.png');
$v = [
    ['A', '', 'logo-color.svg', 'Logo versi utama berwarna Biru ITS', 'Versi utama · Biru ITS di latar terang', '70th-logo-berwarna'],
    ['B', 'plate--navy', 'logo-white.svg', 'Logo versi inverse putih di latar biru', 'Versi inverse · putih di latar biru', '70th-logo-putih'],
    ['C', 'plate--grey', 'logo-black.svg', 'Logo versi monokrom hitam', 'Versi monokrom · hitam, cetak satu warna', '70th-logo-hitam'],
    ['D', '', 'mark-color.svg', 'Ikon 70 tanpa teks', 'Ikon 70 · favicon, avatar', '70th-ikon-berwarna'],
];
// Judul konsep (dokumen desainer) dan uraian bentuk (yang terlihat pada berkas logo).
$titles = [
    'logo.el_seven' => ['Angka 7', 'The Beginning'],
    'logo.el_zero' => ['Angka 0', 'The Continuity'],
    'logo.el_overlap' => ['Irisan 7 dan 0', 'The Overlap · The Connection'],
    'logo.el_span' => ['Dua lengkungan', 'The Connecting Span · The Bridge'],
    'logo.el_name' => ['Tulisan "TEKNIK SIPIL ITS"', 'Nama'],
    'logo.el_years' => ['Angka tahun "1957 - 2027"', 'Rentang 70 tahun'],
    'logo.el_tagline' => ['Tema "Sambung Rasa Sambang Kampus"', 'Tema'],
];
$shape = [
    'logo.el_seven' => 'Bidang Biru ITS yang tegas dengan potongan diagonal; warna paling dominan pada logo.',
    'logo.el_zero' => 'Cincin tebal bergradasi dari Biru ITS ke Biru Sekunder.',
    'logo.el_overlap' => 'Angka "7" dan "0" saling beririsan di bagian atas, tetapi bentuk keduanya tetap utuh.',
    'logo.el_span' => 'Dua lengkung bergradasi biru menyapu dari kaki angka "7" masuk ke cincin "0".',
    'logo.el_name' => 'Huruf Inter Black berwarna Biru ITS, rata tengah di bawah angka 70.',
    'logo.el_years' => 'Rentang 1957 sampai 2027, tujuh puluh tahun Teknik Sipil ITS, dengan huruf Inter Black.',
    'logo.el_tagline' => 'Tema rangkaian acara dengan huruf Inter Medium Italic.',
];
// Keterkaitan elemen dengan tema (dokumen desainer, slide "Konsep dan Filosofi").
$themes = [
    ['Sambung Rasa', 'Berbeda generasi, satu ikatan yang menyatukan.', 'users'],
    ['Sambang Kampus', 'Sejauh apa pun melangkah, ikatan dengan almamater tetap terjaga.', 'building'],
    ['Membangun Negeri', 'Dari ilmu yang diwariskan, lahir karya yang membangun negeri.', 'layers'],
];
$matrix = [
    ['Angka 7', 'Akar identitas bersama', 'Titik awal di kampus', 'Fondasi keilmuan'],
    ['Angka 0', 'Kesinambungan generasi', 'Ikatan yang terpelihara', 'Keberlanjutan kontribusi'],
    ['Irisan 7 dan 0', 'Kedekatan antargenerasi', 'Hubungan kampus–alumni', 'Kesatuan tujuan'],
    ['Dua lengkungan', 'Jembatan kekeluargaan', 'Penghubung alumni dan almamater', 'Infrastruktur dan konektivitas'],
    ['Biru ITS', 'Kebanggaan bersama', 'Identitas almamater', 'Karakter institusi'],
];
$steps = [
    ['Eksplorasi awal', 'Sketsa pensil: angka 7 dan 0 dengan garis bantu.', '/photo/logo/proses-1-eksplorasi.webp', 'Sketsa pensil awal angka 7 dan 0 dengan garis bantu'],
    ['Pengembangan bentuk', 'Lengkung jembatan mulai menghubungkan 7 dan 0.', '/photo/logo/proses-2-pengembangan.webp', 'Sketsa pengembangan: dua lengkung menghubungkan angka 7 dan 0'],
    ['Digitalisasi', 'Bentuk digambar ulang sebagai vektor; lengkung ditentukan dari busur lingkaran.', '/photo/logo/proses-3-digitalisasi.webp', 'Garis vektor angka 7 dan 0 dengan busur lingkaran merah sebagai konstruksi lengkung'],
    ['Hasil akhir', 'Angka 70 dalam gradasi Biru ITS.', '/logo/mark-color.svg', 'Ikon 70 hasil akhir berwarna'],
];
// Palet resmi desainer; porsi luas diukur dari render 1200 px logo-color.svg (piksel ke warna resmi terdekat).
$colors = [
    ['navy', 'Biru ITS', '#013880', '1 · 56 · 128', 'C100 M56 Y0 K50', 63.9, 'Warna identitas utama: angka "7", sisi gelap cincin, seluruh teks logo. Merepresentasikan kebanggaan terhadap almamater, keteguhan, dan karakter profesional Teknik Sipil.'],
    ['blue', 'Biru Sekunder', '#045CAE', '4 · 92 · 174', 'C100 M73 Y1 K0', 29.4, 'Badan cincin "0" dan lengkung.'],
    ['sky', 'Biru Highlight', '#49AFF7', '73 · 175 · 247', 'C63 M20 Y0 K0', 6.7, 'Sorot terang pada gradasi lengkung dan irisan.'],
];
$applications = [
    ['booth', 'Booth pameran', 1200, 726, 'wide'],
    ['billboard', 'Billboard', 960, 720, 'wide'],
    ['mug', 'Mug', 362, 285, ''],
    ['idcard', 'ID card panitia', 200, 445, ''],
    ['stiker', 'Stiker', 391, 390, ''],
    ['gantungan', 'Gantungan kunci', 368, 407, ''],
    ['sweater', 'Sweater', 518, 468, ''],
];
$toc = ['filosofi' => 'Filosofi', 'anatomi' => 'Konsep', 'tema' => 'Tema', 'proses' => 'Proses', 'warna' => 'Warna', 'tipografi' => 'Tipografi', 'panduan' => 'Panduan', 'penerapan' => 'Penerapan', 'unduh' => 'Unduh'];
?>
<main id="isi">
<section class="lghero">
  <div class="wrap lghero__grid">
    <div class="lghero__text">
      <nav class="crumbs" aria-label="Jejak halaman"><a href="/">Beranda</a> / Identitas Logo</nav>
      <p class="eyebrow">Identitas visual · 70 Tahun Teknik Sipil ITS</p>
      <h1 class="display lghero__title" data-split>The Connecting Span</h1>
      <p class="lghero__motto">Bridging Generation, Building Nation</p>
      <p class="lead">Satu kampus melahirkan ribuan perjalanan. Satu almamater menghubungkan begitu banyak generasi. Halaman ini memuat filosofi, makna elemen, proses perancangan, warna, huruf, cara pakai, dan berkas resmi logo.</p>
      <nav class="lgtoc" aria-label="Isi halaman">
<?php foreach ($toc as $id => $t) : ?>
        <a href="#<?= h($id) ?>"><?= h($t) ?></a>
<?php endforeach; ?>
      </nav>
    </div>
    <figure class="lghero__logo" data-reveal><img src="/logo/logo-color.svg" alt="Logo 70 Tahun Teknik Sipil ITS, 1957 - 2027, Sambung Rasa Sambang Kampus" width="460" height="433" fetchpriority="high"></figure>
  </div>
</section>

<section class="section lgphil" id="filosofi" aria-labelledby="judul-filosofi">
  <div class="wrap lgphil__grid">
    <aside class="lgphil__aside" data-reveal>
      <p class="lgphil__kicker">The bridge connects our generations</p>
      <blockquote class="lgphil__quote"><p>Setiap generasi memiliki zamannya sendiri. Setiap individu memiliki jalannya sendiri. Namun semuanya tetap terhubung oleh satu almamater yang sama.</p><footer>The road carries our legacy forward</footer></blockquote>
    </aside>
    <div>
      <p class="eyebrow" data-reveal>01 · Filosofi</p>
      <h2 class="display h-xl" id="judul-filosofi" data-split>Satu bentang, tujuh puluh tahun</h2>
<?php if ($meaning !== null) : ?>
      <div class="lgphil__text" data-reveal><?php foreach (preg_split('/\R{2,}/', $meaning) ?: [] as $p) :
            ?><p><?= nl2br(h($p)) ?></p><?php
                                            endforeach; ?></div>
<?php else : ?>
      <p class="lgphil__text" data-reveal><?= h(Site::TAGLINE) ?>: visualisasi 70 tahun keterhubungan alumni Teknik Sipil ITS.</p>
<?php endif; ?>
<?php if ($winner !== null) : ?>
      <p class="lgphil__credit" data-reveal><?= $this->Icon->i('sparkle') ?><span>Karya <strong><?= h($winner['name']) ?></strong><?= $winner['credit'] !== '' ? ' · ' . h($winner['credit']) : '' ?></span></p>
<?php endif; ?>
    </div>
  </div>
</section>

<section class="section section--ivory" id="anatomi" aria-labelledby="judul-anatomi">
  <div class="wrap">
    <div class="shead"><div><p class="eyebrow" data-reveal>02 · Konsep &amp; anatomi</p><h2 class="display h-xl" id="judul-anatomi" data-split>Empat gagasan, tujuh elemen</h2></div><p class="lead" data-reveal>Nomor pada gambar sesuai dengan uraian di sampingnya.</p></div>
    <div class="anat">
      <figure class="anat__fig" data-reveal>
        <img src="/logo/logo-color.svg" alt="Logo 70 dengan penanda nomor elemen" width="560" height="527" loading="lazy">
        <?php $nEl = count(LogoContent::ELEMENTS);
        for ($i = 1; $i <= $nEl; $i++) :
            ?><span class="anat__pin anat__pin--<?= $i ?>" aria-hidden="true"><?= $i ?></span><?php
        endfor; ?>
      </figure>
      <ol class="anat__list">
<?php $i = 0;
foreach (array_keys(LogoContent::ELEMENTS) as $k) :
    $i++;
    [$title, $concept] = $titles[$k]; ?>
        <li data-reveal><span class="anat__no" aria-hidden="true"><?= $i ?></span><div><p class="anat__concept"><?= h($concept) ?></p><h3><?= h($title) ?></h3><p><?= h($shape[$k]) ?></p>
    <?php if (!empty($elements[$k])) : ?>
          <p class="anat__mean"><b>Makna:</b> <?= nl2br(h((string)$elements[$k])) ?></p>
    <?php endif; ?>
        </div></li>
<?php endforeach; ?>
      </ol>
    </div>
  </div>
</section>

<section class="section" id="tema" aria-labelledby="judul-tema">
  <div class="wrap">
    <div class="shead"><div><p class="eyebrow" data-reveal>03 · Keterkaitan dengan tema</p><h2 class="display h-xl" id="judul-tema" data-split>Sambung Rasa Sambang Kampus</h2></div><p class="lead" data-reveal>Setiap elemen logo membawa tiga pesan tema peringatan 70 tahun.</p></div>
    <ul class="lgthemes">
<?php foreach ($themes as [$name, $desc, $icon]) : ?>
      <li data-reveal><span class="lgthemes__ico" aria-hidden="true"><?= $this->Icon->i($icon) ?></span><h3><?= h($name) ?></h3><p><?= h($desc) ?></p></li>
<?php endforeach; ?>
    </ul>
    <div class="tablewrap lgmatrix" tabindex="0" role="region" aria-label="Tabel keterkaitan elemen logo dengan tema (geser ke samping bila perlu)" data-reveal>
      <table>
        <caption class="visually-hidden">Makna setiap elemen logo menurut tiga pesan tema</caption>
        <thead><tr><th scope="col">Elemen logo</th><?php foreach ($themes as [$name]) :
            ?><th scope="col"><?= h($name) ?></th><?php
                                                   endforeach; ?></tr></thead>
        <tbody>
<?php foreach ($matrix as $row) : ?>
          <tr><th scope="row"><?= h($row[0]) ?></th><td><?= h($row[1]) ?></td><td><?= h($row[2]) ?></td><td><?= h($row[3]) ?></td></tr>
<?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>

<section class="section section--ivory" id="proses" aria-labelledby="judul-proses">
  <div class="wrap">
    <div class="shead"><div><p class="eyebrow" data-reveal>04 · Proses perancangan</p><h2 class="display h-xl" id="judul-proses" data-split>Dari sketsa ke vektor</h2></div><p class="lead" data-reveal>Empat tahap perancangan, dari sketsa tangan sampai logo akhir.</p></div>
    <ol class="lgsteps">
<?php foreach ($steps as $n => [$name, $desc, $src, $alt]) : ?>
      <li data-reveal><figure class="lgsteps__img"><img src="<?= h($src) ?>" alt="<?= h($alt) ?>" width="900" height="660" loading="lazy" decoding="async"></figure><p class="lgsteps__no"><?= str_pad((string)($n + 1), 2, '0', STR_PAD_LEFT) ?></p><h3><?= h($name) ?></h3><p><?= h($desc) ?></p></li>
<?php endforeach; ?>
    </ol>
  </div>
</section>

<section class="section" id="warna" aria-labelledby="judul-warna">
  <div class="wrap">
    <div class="shead"><div><p class="eyebrow" data-reveal>05 · Warna</p><h2 class="display h-xl" id="judul-warna" data-split>Tiga biru resmi</h2></div><p class="lead" data-reveal>Palet resmi dari desainer. Batang di bawah menunjukkan porsi luas tiap warna pada logo berwarna.</p></div>
    <div class="ratio" role="img" aria-label="Porsi warna pada logo: Biru ITS 63,9 persen, Biru Sekunder 29,4 persen, Biru Highlight 6,7 persen">
      <?php foreach ($colors as [$cls, $name, , , , $pct]) :
            ?><span class="ratio__seg ratio__seg--<?= h($cls) ?>"><b><?= number_format($pct, 1, ',', '') ?>%</b><small><?= h($name) ?></small></span><?php
      endforeach; ?>
    </div>
    <ul class="lgcolors lgcolors--3">
<?php foreach ($colors as [$cls, $name, $hex, $rgb, $cmyk, $pct, $use]) : ?>
      <li data-reveal><span class="lgcolors__chip lgcolors__chip--<?= h($cls) ?>" aria-hidden="true"></span><div><h3><?= h($name) ?></h3><dl><div><dt>HEX</dt><dd><code><?= h($hex) ?></code></dd></div><div><dt>RGB</dt><dd><?= h($rgb) ?></dd></div><div><dt>CMYK</dt><dd><?= h($cmyk) ?></dd></div><div><dt>Porsi</dt><dd><?= number_format($pct, 1, ',', '') ?>%</dd></div></dl><p><?= h($use) ?></p></div></li>
<?php endforeach; ?>
    </ul>
    <div class="lgsupport">
      <h3>Warna pendukung situs &amp; materi acara</h3>
      <ul>
        <li><span class="swatch swatch--gold" aria-hidden="true"></span><b>Emas</b><code>#C9A24F</code><small>Aksen tipis situs: garis, label, tombol utama. Bukan bagian logo.</small></li>
        <li><span class="swatch swatch--ivory" aria-hidden="true"></span><b>Gading</b><code>#FAF6EC</code><small>Latar terang yang hangat.</small></li>
        <li><span class="swatch swatch--white" aria-hidden="true"></span><b>Putih</b><code>#FFFFFF</code><small>Latar utama logo berwarna.</small></li>
      </ul>
    </div>
  </div>
</section>

<section class="section section--dark on-dark" id="tipografi" aria-labelledby="judul-tipo">
  <div class="wrap">
    <div class="shead"><div><p class="eyebrow eyebrow--light" data-reveal>06 · Tipografi</p><h2 class="display h-xl" id="judul-tipo" data-split>Huruf logo &amp; pendamping</h2></div><p class="lead" data-reveal>Logo memakai keluarga huruf Inter. Situs dan materi acara memakai tiga huruf bebas lisensi sebagai pendamping.</p></div>
    <article class="tlogo" data-reveal>
      <div><p class="tspec__role">Huruf pada logo</p><h3>Inter</h3><p class="tlogo__note">Inter Black untuk nama dan tahun; Inter Medium Italic untuk tema.</p></div>
      <div class="tlogo__sample"><p class="tlogo__black">TEKNIK SIPIL ITS<br>1957 - 2027</p><p class="tlogo__italic">SAMBUNG RASA SAMBANG KAMPUS</p></div>
    </article>
    <div class="tspec">
      <article class="tspec__card tspec__card--brand" data-reveal>
        <p class="tspec__role">Judul &amp; label situs</p>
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
    <div class="shead"><div><p class="eyebrow" data-reveal>07 · Panduan</p><h2 class="display h-xl" id="judul-panduan" data-split>Pakai dengan benar</h2></div><p class="lead" data-reveal>Selalu gunakan berkas resmi di bawah. Jangan menggambar ulang atau mengetik ulang teks logo.</p></div>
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

<section class="section" id="penerapan" aria-labelledby="judul-penerapan">
  <div class="wrap">
    <div class="shead"><div><p class="eyebrow" data-reveal>08 · Penerapan</p><h2 class="display h-xl" id="judul-penerapan" data-split>Logo di dunia nyata</h2></div><p class="lead" data-reveal>Contoh penerapan dari desainer (ilustrasi mockup) untuk booth, billboard, dan merchandise.</p></div>
    <ul class="lgapps">
<?php foreach ($applications as [$file, $label, $w, $h, $size]) : ?>
      <li class="lgapps__item<?= $size === 'wide' ? ' lgapps__item--wide' : '' ?>" data-reveal><figure><img src="/photo/logo/terapan-<?= h($file) ?>.webp" alt="Contoh penerapan logo 70 pada <?= h(mb_strtolower($label)) ?>" width="<?= $w ?>" height="<?= $h ?>" loading="lazy" decoding="async"><figcaption><?= h($label) ?></figcaption></figure></li>
<?php endforeach; ?>
    </ul>
  </div>
</section>

<section class="section section--ivory" id="unduh" aria-labelledby="judul-unduh">
  <div class="wrap">
    <div class="shead"><div><p class="eyebrow" data-reveal>09 · Unduh</p><h2 class="display h-xl" id="judul-unduh" data-split>Varian resmi</h2></div><p class="lead" data-reveal>Versi utama, inverse, dan monokrom sesuai pedoman desainer, ditambah ikon 70. SVG (vektor, untuk cetak &amp; desain) atau PNG transparan (untuk dokumen &amp; media sosial).</p></div>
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
