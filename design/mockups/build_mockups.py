#!/usr/bin/env python3
"""Generate the static design mockups (index, agenda, identitas-logo, styleguide).
Mockups only: the real site renders these from CakePHP templates. No inline style/script (CSP-ready)."""
import os, html

OUT = os.path.dirname(os.path.abspath(__file__))
SITE = "Goes to 70th Teknik Sipil ITS"
TAGLINE = "SAMBUNG RASA SAMBANG KAMPUS"

# (no, slug, judul, tanggal, lokasi, status, catatan, badge)
AGENDAS = [
    (1, "launching", "Soft Launching Logo 70th", "13 Desember 2026", "Civil Expo", "Telah berlangsung",
     "Pengumuman pemenang dan peluncuran logo resmi di Civil Expo.", "done"),
    (2, "bukber", "Civil Bukber", "20 Februari 2027", "Diumumkan panitia", "Agenda berikutnya", "", "next"),
    (3, "halalbihalal", "Halal Bihalal", "19 Maret 2027", "Diumumkan panitia", "Segera", "", "soon"),
    (4, "golf", "Civil Golf", "22 Mei 2027", "Diumumkan panitia", "Segera", "", "soon"),
    (5, "civilcare", "Baksos (Civil Care)", "28 Agustus 2027", "Diumumkan panitia", "Segera", "", "soon"),
    (6, "civilrun", "ITS Ultra Maraton x Civil Run", "19 September 2027", "Diumumkan panitia", "Segera", "", "soon"),
    (7, "ricec", "RICEC 2027", "5 Oktober 2027", "Diumumkan panitia", "Segera",
     "Resilient Infrastructure & Civil Engineering Conference · ITS × NTU Taiwan", "soon"),
    (8, "talkshow", "Talkshow Roadmap 100 Tahun Teknik Sipil", "19 November 2027", "Diumumkan panitia", "Segera", "", "soon"),
    (9, "reunion", "Puncak 70 Th Teknik Sipil ITS · Civil Reunion", "20 November 2027", "Graha ITS, Surabaya", "Segera", "", "soon"),
]
NAV = [("/#agenda", "Agenda"), ("identitas-logo.html", "Identitas Logo"), ("sponsorship.html", "Sponsorship"),
       ("panitia.html", "Panitia"), ("/#kontak", "Kontak")]
ARC = '<svg class="hero__arc" viewBox="0 0 1440 120" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="M0 120C380 14 960-26 1440 74V120Z"/></svg>'
e = html.escape


def head(title, desc, page_class="", preload_poster=False):
    poster = '<link rel="preload" as="image" href="assets/media/hero-home-poster.jpg" fetchpriority="high">\n' if preload_poster else ""
    return f"""<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{e(title)}</title>
<meta name="description" content="{e(desc)}">
<meta name="theme-color" content="#013880">
<link rel="icon" href="assets/logo/favicon.svg" type="image/svg+xml">
<link rel="preload" href="assets/fonts/archivo-latin-wdth-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="assets/fonts/inter-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
{poster}<link rel="stylesheet" href="assets/css/tokens.css">
<link rel="stylesheet" href="assets/css/site.css">
<script src="assets/js/site.js" defer></script>
</head>
<body class="{page_class}">
<a class="skip-link" href="#isi">Lewati ke konten</a>
"""


ITS_ALT = "Institut Teknologi Sepuluh Nopember, Departemen Teknik Sipil"


def header(solid=False, current=""):
    li = "".join(
        f'<li><a href="{h}"{" aria-current=&quot;page&quot;" if h == current else ""}>{n}</a></li>'.replace("&quot;", '"')
        for h, n in NAV)
    return f"""<header class="site-header site-header--solid">
  <div class="container">
    <a class="brand" href="index.html">
      <span class="brand__its">
        <img src="assets/logo/its-teknik-sipil-warna.png" alt="" width="145" height="44">
      </span>
      <span class="brand__sep" aria-hidden="true"></span>
      <span class="visually-hidden">Beranda · Goes to 70th Teknik Sipil ITS, Departemen Teknik Sipil ITS</span>
      <span class="brand__70">
        <img src="assets/logo/mark-color.svg" alt="" width="58" height="36">
      </span>
    </a>
    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav" aria-label="Buka menu"><span></span></button>
    <nav class="nav" id="site-nav" aria-label="Navigasi utama">
      <ul>{li}</ul>
      <a class="btn btn--light" href="sponsorship.html">Jadi Sponsor</a>
    </nav>
  </div>
</header>
"""


def footer():
    ag = "".join(f'<li><a href="agenda-{s}.html">{e(t.split(" · ")[0])}</a></li>' for _, s, t, *_ in AGENDAS)
    return f"""<footer class="site-footer">
  <div class="container">
    <div class="footer__org">
      <img src="assets/logo/its-teknik-sipil-putih.png" alt="{ITS_ALT}" width="250" height="76">
      <div><span class="tag">Diselenggarakan oleh</span>
        <p>Departemen Teknik Sipil, Fakultas Teknik Sipil, Perencanaan, dan Kebumian (FTSPK) &ndash; Institut Teknologi Sepuluh Nopember, Surabaya, bersama Panitia 70th Teknik Sipil ITS.</p></div>
    </div>
    <div class="footer__grid">
      <div class="footer__brand">
        <div class="plate footer__logo"><img src="assets/logo/logo-color.svg" alt="Logo 70 Tahun Teknik Sipil ITS, 1957 - 2027" width="230" height="216"><i aria-hidden="true"></i></div>
      </div>
      <div><h2>Rangkaian 70th</h2><ul>{ag}</ul></div>
      <div><h2>Tautan penting</h2><ul>
        <li><a href="identitas-logo.html">Identitas Logo</a></li><li><a href="sponsorship.html">Sponsorship</a></li>
        <li><a href="panitia.html">Susunan Panitia</a></li><li><a href="privasi.html">Kebijakan Privasi</a></li>
        <li><a href="verifikasi.html">Verifikasi Sertifikat</a></li></ul></div>
      <div><h2>Narahubung</h2><ul>
        <li>Iqbal · <a href="https://wa.me/628113328445">0811-3328-445</a></li>
        <li><a href="mailto:official.civilits70@gmail.com">official.civilits70@gmail.com</a></li>
        <li><a href="https://www.instagram.com/civilits70/" rel="noopener">Instagram @civilits70</a></li>
        <li><a href="https://www.tiktok.com/@civilits70" rel="noopener">TikTok @civilits70</a></li>
        <li><a href="https://www.youtube.com/@civilits70" rel="noopener">YouTube @civilits70</a></li></ul></div>
    </div>
    <div class="footer__bottom"><span>© 2026 Panitia 70th Teknik Sipil ITS</span><span>{TAGLINE} · 1957 - 2027</span></div>
  </div>
</footer>
</body>
</html>
"""


SHORT = {"Desember": "DES", "Februari": "FEB", "Maret": "MAR", "Mei": "MEI", "Agustus": "AGU", "September": "SEP",
         "Oktober": "OKT", "November": "NOV"}


def short_date(d):
    day, mon, yr = d.split()
    return f"{int(day):02d} {SHORT[mon]} {yr}"


def span_graphic():
    """Lengkung jembatan = lini masa. Dek = waktu, gantungan = agenda. Posisi 'KINI' statis di mockup
    (produksi: dihitung dari tanggal server)."""
    xs = [100 + i * 125 for i in range(9)]
    out = ['<svg class="span-graphic" viewBox="0 20 1200 230" role="img" aria-label="Lini masa sembilan agenda dari 13 Desember 2026 sampai 20 November 2027, digambar sebagai jembatan lengkung">',
           '<path class="arch" d="M40 170 Q600 -60 1160 170"/>', '<line class="deck" x1="20" y1="170" x2="1180" y2="170"/>']
    for i, (x, a) in enumerate(zip(xs, AGENDAS)):
        t = (x - 40) / 1120
        y = 170 - 460 * t + 460 * t * t
        state = a[7]
        cls = {"done": "node node--done", "next": "node node--next", "peak": "node node--peak"}.get(state, "node")
        r = 13 if state == "peak" else 9
        out.append(f'<line class="hanger" x1="{x}" y1="{y:.1f}" x2="{x}" y2="170"/>')
        out.append(f'<circle class="{cls}" cx="{x}" cy="170" r="{r}"/>')
        out.append(f'<text class="lbl lbl--no" x="{x}" y="208">{a[0]:02d}</text>')
        out.append(f'<text class="lbl" x="{x}" y="228">{short_date(a[3])}</text>')
    out.append('<path class="now" d="M160 150 l7 -9 l-7 -9 l-7 9 z"/><text class="now-lbl" x="160" y="122">KINI</text>')
    out.append('</svg>')
    return "".join(out)


def row(a, year_state=None):
    no, slug, title, date, venue, status, note, state = a
    st = {"done": "Selesai", "next": "Berikutnya", "soon": "Segera", "peak": "Puncak"}[state]
    if state == "peak":
        st = "Puncak acara"
    small = f"<small>{e(note)}</small>" if note else ""
    return (f'<li><a class="row" data-state="{state}" href="agenda-{slug}.html"><span class="row__no">STA {no:02d}</span>'
            f'<span class="row__date">{e(date)}</span><span class="row__title">{e(title)}{small}</span>'
            f'<span class="row__venue">{e(venue)}</span><span class="row__status">{st}</span><span class="row__arrow" aria-hidden="true">→</span></a></li>')


def home():
    rows = ('<li class="rows__year" aria-hidden="true">2026</li>' + row(AGENDAS[0]) +
            '<li class="rows__year" aria-hidden="true">2027</li>' + "".join(row(a) for a in AGENDAS[1:]))
    return head("Goes to 70th Teknik Sipil ITS · Sambung Rasa Sambang Kampus",
                "Rangkaian peringatan 70 tahun Teknik Sipil ITS (1957 - 2027) menuju Puncak Civil Reunion, 20 November 2027 di Graha ITS, Surabaya.", preload_poster=True) + header() + f"""
<main id="isi">
<section class="hero">
  <div class="hero__sky">
    <div class="container hero__grid">
      <div class="hero__inner">
        <p class="tag">Goes to 70th · Teknik Sipil ITS</p>
        <h1 class="display" id="judul-hero"><span>Sambung Rasa</span><span><em>Sambang Kampus</em></span></h1>
        <p class="dim" aria-label="1957 sampai 2027, tujuh puluh tahun"><b>1957</b><i>70 TAHUN</i><b>2027</b></p>
        <p class="hero__lead">Rangkaian <strong>Goes to 70th Teknik Sipil ITS</strong> menuju Puncak 70 Th Civil Reunion, <strong>20 November 2027</strong> di Graha ITS, Surabaya.</p>
        <div class="btn-row hero__cta"><a class="btn btn--light" href="#agenda">Lihat Agenda 70th</a><a class="btn btn--ghost" href="identitas-logo.html">Identitas Logo</a></div>
      </div>
      <p class="hero__logo"><img src="assets/logo/logo-color.svg" alt="Logo 70 Tahun Teknik Sipil ITS, 1957 - 2027, Sambung Rasa Sambang Kampus" width="360" height="339"></p>
    </div>
  </div>
  <div class="hero__deck">
    <video class="hero__video" data-hero data-src-webm="assets/media/hero-home.webm" data-src-mp4="assets/media/hero-home.mp4"
           poster="assets/media/hero-home-poster.jpg" muted autoplay loop playsinline preload="metadata" aria-hidden="true" tabindex="-1"></video>
    <div class="hero__ruler" aria-hidden="true"></div>
    <div class="container hero__deck-in">
      <p class="hero__when">Puncak 70th · Civil Reunion<strong>20 November 2027 · Graha ITS</strong></p>
      <div class="countdown" data-countdown="2027-11-20T00:00:00+07:00" role="timer" aria-label="Hitung mundur menuju Civil Reunion">
        <p class="countdown__label">Menuju Puncak 70th · Civil Reunion</p>
        <div class="countdown__item"><span class="countdown__num" data-d>340</span><span class="countdown__unit">Hari</span></div>
        <div class="countdown__item"><span class="countdown__num" data-h>00</span><span class="countdown__unit">Jam</span></div>
        <div class="countdown__item"><span class="countdown__num" data-m>00</span><span class="countdown__unit">Menit</span></div>
        <div class="countdown__item"><span class="countdown__num" data-s>00</span><span class="countdown__unit">Detik</span></div>
      </div>
    </div>
  </div>
</section>

<section class="section" id="agenda" aria-labelledby="judul-agenda">
  <div class="container">
    <div class="s-head"><p class="tag s-head__no">01 — Agenda</p>
      <div><h2 class="display" id="judul-agenda">Sembilan agenda,<br>satu lengkung bersama</h2>
      <p>Desember 2026 sampai November 2027. Setiap agenda adalah satu titik tumpu pada jembatan menuju Puncak Civil Reunion.</p></div></div>
    {span_graphic()}
    <ol class="rows">{rows}</ol>
  </div>
</section>

<section class="section tema" aria-labelledby="judul-tema">
  <div class="container">
    <div class="s-head"><p class="tag tag--light s-head__no">02 — Tema</p>
      <div><h2 class="display" id="judul-tema">Sambung Rasa <em>Sambang Kampus</em></h2>
      <p>Visualisasi 70 tahun keeratan alumni Teknik Sipil ITS dalam membangun individu, institusi, dan bangsa.</p></div></div>
    <div class="pillars">
      <svg class="pillars__span" viewBox="0 0 200 64" aria-hidden="true" focusable="false"><path d="M0 64 Q100 -40 200 64"/><circle cx="100" cy="14" r="6"/></svg>
      <article class="pillar pillar--a"><p class="tag tag--light">Sambung · Rasa</p><h3 class="display">Sambung Rasa</h3><p>Sambung rasa - menyambung kembali ikatan dan rasa kekeluargaan antar alumni lintas angkatan, yang selama 70 tahun tumbuh dari ruang kuliah, laboratorium, hingga proyek-proyek pembangunan di seluruh negeri.</p></article>
      <article class="pillar pillar--b"><p class="tag tag--light">Sambang · Kampus</p><h3 class="display">Sambang Kampus</h3><p>Sambang kampus - menyambangi kampus sebagai wujud cinta almamater: kembali ke rumah ilmu yang telah membentuk individu, institusi, dan bangsa.</p></article>
    </div>
  </div>
</section>

<section class="section blueprint" aria-labelledby="judul-logo">
  <div class="container logo-feature">
    <div class="plate"><img src="assets/logo/logo-color.svg" alt="Logo 70 Tahun Teknik Sipil ITS, 1957 - 2027, Sambung Rasa Sambang Kampus" width="440" height="414"><i aria-hidden="true"></i></div>
    <div>
      <p class="tag">03 — Identitas visual</p>
      <h2 class="display h-xl" id="judul-logo">The Connecting Span</h2>
      <p>Logo ini menjadi identitas resmi seluruh rangkaian Goes to 70th hingga Puncak Civil Reunion. [TODO: naskah makna logo dari pembuat/panitia - jangan diisi tafsir tanpa persetujuan.]</p>
      <div class="cobrand">
        <img src="assets/logo/its-teknik-sipil-warna.png" alt="{ITS_ALT}" width="184" height="56">
        <span class="cobrand__sep" aria-hidden="true"></span>
        <img src="assets/logo/logo-color.svg" alt="Logo 70 Tahun Teknik Sipil ITS" width="60" height="56">
      </div>
      <div class="winner-block" hidden data-flag="show_logo_winner"><strong>[Nama pembuat logo]</strong><br>Pemenang Sayembara Logo 70th Teknik Sipil ITS. <em>(blok ini default mati; dinyalakan dari panel admin setelah disetujui)</em></div>
      <p><a class="btn btn--primary" href="identitas-logo.html">Makna, varian &amp; unduhan</a></p>
    </div>
  </div>
</section>

<section class="sponsor on-dark" aria-labelledby="judul-sponsor">
  <div class="container"><div class="sponsor__inner">
    <p class="tag tag--light">04 — Kemitraan</p>
    <h2 class="display" id="judul-sponsor">Tumbuh bersama<br>70 tahun Teknik Sipil ITS</h2>
    <p>Jadilah bagian dari rangkaian peringatan: sembilan agenda dan alumni lintas generasi dalam satu perjalanan menuju Puncak Civil Reunion.</p>
    <a class="btn btn--light" href="sponsorship.html">Jadi Sponsor 70th</a>
  </div></div>
</section>

<section class="section" id="kontak" aria-labelledby="judul-kontak">
  <div class="container contact">
    <div><p class="tag">05 — Narahubung</p><h2 class="display" id="judul-kontak">Hubungi Panitia</h2>
      <p>Untuk pertanyaan seputar rangkaian 70th maupun sponsorship, hubungi admin kami melalui WhatsApp pada jam kerja (09.00–17.00 WIB) atau kirim email kapan saja.</p>
      <ul class="contact__list">
        <li><span class="tag">WhatsApp · Iqbal</span><a href="https://wa.me/628113328445">0811-3328-445</a></li>
        <li><span class="tag">Email</span><a href="mailto:official.civilits70@gmail.com">official.civilits70@gmail.com</a></li>
        <li><span class="tag">Media sosial</span><span><a href="https://www.instagram.com/civilits70/" rel="noopener">Instagram</a> · <a href="https://www.tiktok.com/@civilits70" rel="noopener">TikTok</a> · <a href="https://www.youtube.com/@civilits70" rel="noopener">YouTube</a> (@civilits70)</span></li>
      </ul></div>
    <div class="contact__photo"><div class="contact__place"><p><strong>Departemen Teknik Sipil ITS</strong><br>Kampus ITS Sukolilo, Surabaya</p>
      <a class="btn btn--light" href="https://www.google.com/maps/search/?api=1&amp;query=Departemen%20Teknik%20Sipil%20ITS%2C%20Kampus%20ITS%20Sukolilo%2C%20Surabaya" rel="noopener">Buka di Google Maps</a></div></div>
  </div>
</section>
</main>
""" + footer()


def agenda_page():
    a = AGENDAS[5]
    no, slug, title, date, venue, status, note, badge = a
    mini = "".join(
        f'<li{" aria-current=&quot;step&quot;" if x[1] == slug else ""}><a href="agenda-{x[1]}.html">{e(x[2].split(" · ")[0])}</a><br><small>{e(x[3])}</small></li>'.replace("&quot;", '"')
        for x in AGENDAS)
    prev, nxt = AGENDAS[4], AGENDAS[6]
    return head(f"{title} · Agenda {no:02d} · Goes to 70th Teknik Sipil ITS",
                f"{title}, {date}. Bagian dari rangkaian Goes to 70th Teknik Sipil ITS.") + header(current="/#agenda") + f"""
<main id="isi">
<section class="page-hero">
  <p class="page-hero__sta" aria-hidden="true">Stasiun<b>0+{no:02d}</b></p>
  <div class="container">
    <nav class="crumbs" aria-label="Jejak halaman"><a href="index.html">Beranda</a> / <a href="index.html#agenda">Agenda</a> / {no:02d}</nav>
    <h1 class="display">{e(title)}</h1>
    <p class="tag tag--light">Rangkaian Goes to 70th Teknik Sipil ITS · Sambung Rasa Sambang Kampus</p>
    <dl class="spec">
      <div><dt>Tanggal</dt><dd>{e(date)}</dd></div>
      <div><dt>Lokasi</dt><dd>{e(venue)}</dd></div>
      <div><dt>Status</dt><dd>Informasi &amp; pendaftaran segera dibuka</dd></div>
    </dl>
  </div>
  {ARC}
</section>

<section class="section section--tight">
  <div class="container layout">
    <article class="prose">
      <h2>Tentang agenda</h2>
      <p>Agenda ini merupakan bagian dari rangkaian <strong>Goes to 70th Teknik Sipil ITS</strong> bertema <em>Sambung Rasa Sambang Kampus</em>, menuju Puncak Civil Reunion pada 20 November 2027 di Graha ITS. Rincian acara, biaya, dan pendaftaran akan diumumkan di halaman ini serta kanal resmi panitia.</p>
      <p class="btn-row"><a class="btn btn--primary" href="agenda-civilrun.ics" download>Simpan ke Kalender</a>
        <a class="btn btn--outline" href="https://wa.me/628113328445?text=Halo%20Admin%2070th%20Teknik%20Sipil%20ITS%2C%20saya%20ingin%20bertanya%E2%80%A6">Tanya Panitia</a></p>
      <div class="pager">
        <a href="agenda-{prev[1]}.html"><small>← Sebelumnya</small><b>{e(prev[2])}</b></a>
        <a href="agenda-{nxt[1]}.html"><small>Berikutnya →</small><b>{e(nxt[2])}</b></a>
      </div>
    </article>
    <aside class="aside" aria-label="Informasi pendukung">
      <div class="panel"><h2>Rangkaian 70th</h2><ol class="stations">{mini}</ol></div>
      <div class="panel"><h2>Narahubung panitia</h2><p>Iqbal<br><a href="https://wa.me/628113328445">WhatsApp 0811-3328-445</a><br><a href="mailto:official.civilits70@gmail.com">Email panitia</a></p></div>
    </aside>
  </div>
</section>

<section class="sponsor on-dark" aria-labelledby="judul-sponsor">
  <div class="container"><div class="sponsor__inner">
    <p class="tag tag--light">Kemitraan</p>
    <h2 class="display" id="judul-sponsor">Sponsor {e(title)}</h2>
    <p>Tumbuh bersama 70 tahun Teknik Sipil ITS.</p>
    <a class="btn btn--light" href="sponsorship.html">Jadi Sponsor 70th</a>
  </div></div>
</section>
</main>
""" + footer()


def logo_page():
    def var(letter, cls, src, alt, cap, h=240):
        return (f'<figure class="variant"><div class="plate {cls}"><img src="assets/logo/{src}" alt="{alt}" style_h="{h}"><i aria-hidden="true"></i></div>'
                f'<figcaption><b>{letter}</b><span>{cap}</span></figcaption></figure>').replace(f' style_h="{h}"', '')
    return head("Identitas Logo · Goes to 70th Teknik Sipil ITS",
                "Makna, varian, aturan pemakaian, dan unduhan logo 70 Tahun Teknik Sipil ITS.") + header(solid=True, current="identitas-logo.html") + f"""
<main id="isi">
<section class="section blueprint">
  <div class="container">
    <div class="s-head"><p class="tag s-head__no">Identitas logo</p>
      <div><h1 class="display">The Connecting Span</h1><p>[TODO: naskah makna logo dari pembuat/panitia.]</p></div></div>
    <div class="variants">
      {var("A", "", "logo-color.svg", "Logo berwarna untuk latar putih", "Berwarna · latar putih/terang")}
      {var("B", "plate--navy", "logo-white.svg", "Logo putih untuk latar navy", "Putih · latar navy/foto gelap")}
      {var("C", "plate--grey", "logo-black.svg", "Logo hitam monokrom", "Hitam · cetak satu warna")}
      {var("D", "", "mark-color.svg", "Ikon 70 tanpa teks", "Ikon 70 · favicon, avatar")}
    </div>
  </div>
</section>
<section class="section">
  <div class="container">
    <div class="s-head"><p class="tag s-head__no">Co-brand</p>
      <div><h2 class="display">Bersama Departemen Teknik Sipil ITS</h2><p>Logo ITS dan Departemen Teknik Sipil selalu mendampingi logo 70th, dipisah garis tipis dan sejajar pada tinggi yang sama.</p></div></div>
    <div class="cobrand">
      <img src="assets/logo/its-teknik-sipil-warna.png" alt="{ITS_ALT}" width="184" height="56">
      <span class="cobrand__sep" aria-hidden="true"></span>
      <img src="assets/logo/logo-color.svg" alt="Logo 70 Tahun Teknik Sipil ITS" width="60" height="56">
    </div>
  </div>
</section>
<section class="section section--paper2">
  <div class="container">
    <div class="s-head"><p class="tag s-head__no">Aturan pemakaian</p><div><h2 class="display">Ruang bebas &amp; batasan</h2></div></div>
    <div class="rules">
      <div class="clear-space"><div class="clear-space__inner"><img src="assets/logo/logo-color.svg" alt="Contoh ruang bebas logo" width="300" height="282"></div></div>
      <div><ul class="rule-list">
        <li><strong>Ruang bebas:</strong> sisakan jarak minimal setinggi angka "7" pada logo (±¼ tinggi lambang) di semua sisi. <em>(usulan, menunggu pedoman resmi)</em></li>
        <li><strong>Ukuran minimum:</strong> lockup penuh 24 mm / 120 px lebar; ikon 70 saja 10 mm / 32 px lebar. <em>(usulan)</em></li>
        <li><strong>Jangan</strong> mengubah proporsi, memiringkan, memutar, mewarnai ulang, menambah bayangan, atau menaruh di atas latar berkontras rendah.</li>
        <li>Gunakan varian putih di atas foto/video gelap atau navy; hitam hanya untuk cetak satu warna.</li></ul>
        <p class="btn-row"><a class="btn btn--primary" href="assets/logo/logo-color.svg" download>Unduh SVG</a> <a class="btn btn--outline" href="#">Unduh PNG (menyusul)</a></p></div>
    </div>
  </div>
</section>
</main>
""" + footer()


def contrast(h1, h2):
    def lum(h):
        h = h.lstrip("#"); r, g, b = [int(h[i:i + 2], 16) / 255 for i in (0, 2, 4)]
        f = lambda c: c / 12.92 if c <= .03928 else ((c + .055) / 1.055) ** 2.4
        return .2126 * f(r) + .7152 * f(g) + .0722 * f(b)
    a, b = sorted([lum(h1), lum(h2)], reverse=True)
    return (a + .05) / (b + .05)


PAIRS = [("Teks isi", "#33445E", "#FFFFFF", "normal"), ("Teks sekunder", "#5A6B85", "#FFFFFF", "normal"),
         ("Judul (navy)", "#013880", "#FFFFFF", "normal"), ("Tautan", "#0458A9", "#FFFFFF", "normal"),
         ("Putih di navy", "#FFFFFF", "#013880", "normal"), ("Putih di navy gelap", "#FFFFFF", "#012456", "normal"),
         ("Biru muda di navy", "#49AFF7", "#013880", "normal"), ("Biru muda di navy gelap (footer)", "#49AFF7", "#012456", "normal"),
         ("Teks footer di navy gelap", "#C9D8EE", "#012456", "normal"), ("Navy di biru muda 100", "#013880", "#E4F2FE", "normal"),
         ("Eyebrow biru tengah di putih", "#0458A9", "#FFFFFF", "normal"), ("Teks isi di mist", "#33445E", "#F5F8FC", "normal"),
         ("Teks sekunder di mist", "#5A6B85", "#F5F8FC", "normal")]


def styleguide():
    sw = [("navy-950", "#012456"), ("navy-900", "#013880"), ("blue-700", "#02479A"), ("blue-600", "#0458A9"), ("blue-500", "#1B78CC"),
          ("blue-400", "#3496E4"), ("sky-300", "#49AFF7"), ("sky-100", "#E4F2FE"), ("ink-900", "#0A1A33"), ("ink-700", "#33445E"),
          ("ink-500", "#5A6B85"), ("line", "#D5E1F0"), ("mist", "#F5F8FC")]
    chips = "".join(f'<figure class="swatch"><div class="swatch__chip swatch__chip--{n}"></div><figcaption><b>--{n}</b><code>{h}</code></figcaption></figure>' for n, h in sw)
    rows = ""
    for name, fg, bg, _ in PAIRS:
        r = contrast(fg, bg)
        rows += f'<tr><td>{e(name)}</td><td><code>{fg}</code> / <code>{bg}</code></td><td>{r:.2f}:1</td><td class="{"pass" if r >= 4.5 else "fail"}">{"AA lulus" if r >= 4.5 else "GAGAL"}</td></tr>'
    return head("Panduan gaya (/_styleguide) · mockup", "Token desain dan komponen.") + header(solid=True) + f"""
<main id="isi"><section class="section"><div class="container">
<div class="s-head"><p class="tag s-head__no">/_styleguide · hanya admin</p><div><h1 class="display">Token &amp; komponen</h1><p>Satu sumber nilai: <code>assets/css/tokens.css</code>.</p></div></div>
<div class="sg-block"><h2>Warna</h2><div class="swatches">{chips}</div></div>
<div class="sg-block"><h2>Kontras (WCAG 2.1, dihitung otomatis)</h2>
<div class="table-scroll" tabindex="0" role="region" aria-label="Tabel kontras warna"><table class="sg-table"><thead><tr><th>Pasangan</th><th>Depan / belakang</th><th>Rasio</th><th>Hasil</th></tr></thead><tbody>{rows}</tbody></table></div></div>
<div class="sg-block"><h2>Tipografi</h2>
<p class="display h-xl">Archivo 800 rapat · Sambung Rasa</p>
<p class="tag">IBM Plex Mono 500 · STA 0+06 · 20 NOV 2027</p>
<p>Inter 400 · Teks isi netral, mudah dibaca di layar kecil. 1957 – 2027.</p></div>
<div class="sg-block"><h2>Tombol</h2><p class="btn-row"><a class="btn btn--primary" href="#">Utama</a> <a class="btn btn--outline" href="#">Garis</a> <span class="sg-dark"><a class="btn btn--light" href="#">Terang</a> <a class="btn btn--ghost" href="#">Ghost</a></span></p></div>
<div class="sg-block"><h2>Baris agenda</h2><ol class="rows">{row(AGENDAS[0])}{row(AGENDAS[1])}{row(AGENDAS[2])}</ol></div>
</div></section></main>
""" + footer()


pages = {"index.html": home(), "agenda-civilrun.html": agenda_page(), "identitas-logo.html": logo_page(), "styleguide.html": styleguide()}
for name, content in pages.items():
    with open(os.path.join(OUT, name), "w", encoding="utf8") as f:
        f.write(content)
    print("tulis", name, len(content))
