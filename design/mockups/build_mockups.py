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
<link rel="preload" href="assets/fonts/archivo-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="assets/fonts/inter-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
{poster}<link rel="stylesheet" href="assets/css/tokens.css">
<link rel="stylesheet" href="assets/css/site.css">
<script src="assets/js/site.js" defer></script>
</head>
<body class="{page_class}">
<a class="skip-link" href="#isi">Lewati ke konten</a>
"""


def header(solid=False, current=""):
    li = "".join(
        f'<li><a href="{h}"{" aria-current=&quot;page&quot;" if h == current else ""}>{n}</a></li>'.replace("&quot;", '"')
        for h, n in NAV)
    return f"""<header class="site-header{' site-header--solid' if solid else ''}">
  <div class="container">
    <a class="brand" href="index.html">
      <img class="brand__mark-white" src="assets/logo/mark-white.svg" alt="" width="64" height="40">
      <img class="brand__mark-color" src="assets/logo/mark-color.svg" alt="" width="64" height="40">
      <span class="brand__text"><b>Goes to 70th</b><span>Teknik Sipil ITS · 1957 – 2027</span></span>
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
    <div class="footer__grid">
      <div class="footer__brand">
        <img src="assets/logo/logo-white.svg" alt="Logo 70 Tahun Teknik Sipil ITS, 1957 - 2027" width="220" height="207">
        <p>Penyelenggara: Departemen Teknik Sipil, FTSPK – Institut Teknologi Sepuluh Nopember, Surabaya. Panitia 70th Teknik Sipil ITS.</p>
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
    <div class="footer__bottom"><span>© 2026 70th Teknik Sipil ITS · Departemen Teknik Sipil ITS</span><span>{TAGLINE.title()} · 1957–2027</span></div>
  </div>
</footer>
</body>
</html>
"""


def card(a, variant=""):
    no, slug, title, date, venue, status, note, badge = a
    badge_html = f'<span class="badge badge--{badge}">{e(status)}</span>'
    note_html = f'<p class="card__note">{e(note)}</p>' if note else ('' if variant else '<p class="card__note">Rincian menyusul.</p>')
    more = '<span class="card__more">Lihat detail <span aria-hidden="true">→</span></span>'
    if variant:
        body = f'<div>{badge_html}<h3>{e(title)}</h3><span class="card__date">{e(date)} · {e(venue)}</span>{note_html}</div>'
        return f'<li class="timeline__feature"><a class="card card--row card--{variant}" href="agenda-{slug}.html"><span class="card__no" aria-hidden="true">{no:02d}</span>{body}{more}</a></li>'
    return (f'<li><a class="card" href="agenda-{slug}.html"><span class="card__no" aria-hidden="true">{no:02d}</span>{badge_html}'
            f'<h3>{e(title)}</h3><span class="card__date">{e(date)} · {e(venue)}</span>{note_html}{more}</a></li>')


def feature(a):
    a = list(a); a[6] = "Informasi & pendaftaran segera dibuka."; a[5] = "Agenda berikutnya"
    return card(tuple(a), "feature")


def home():
    cards_2027 = feature(AGENDAS[1]) + "".join(card(a) for a in AGENDAS[2:-1]) + card(AGENDAS[-1], "finale")
    return head("Goes to 70th Teknik Sipil ITS · Sambung Rasa Sambang Kampus",
                "Rangkaian peringatan 70 tahun Teknik Sipil ITS (1957 – 2027) menuju Puncak Civil Reunion, 20 November 2027 di Graha ITS, Surabaya.", preload_poster=True) + header() + f"""
<main id="isi">
<section class="hero">
  <video class="hero__video" data-hero data-src-webm="assets/media/hero-home.webm" data-src-mp4="assets/media/hero-home.mp4"
         poster="assets/media/hero-home-poster.jpg" muted autoplay loop playsinline preload="metadata" aria-hidden="true" tabindex="-1"></video>
  <img class="hero__watermark" src="assets/logo/mark-white.svg" alt="" aria-hidden="true">
  <div class="container"><div class="hero__inner">
    <p class="hero__badge"><i></i> 1957 – 2027 · Departemen Teknik Sipil ITS</p>
    <h1 id="judul-hero"><span>Sambung Rasa</span> <em>Sambang Kampus</em></h1>
    <p class="hero__lead">Rangkaian <strong>Goes to 70th Teknik Sipil ITS</strong> menuju Puncak 70 Th Civil Reunion, <strong>20 November 2027</strong> di Graha ITS, Surabaya.</p>
    <div class="hero__cta"><a class="btn btn--light" href="#agenda">Lihat Agenda 70th</a><a class="btn btn--ghost" href="identitas-logo.html">Kenali Identitas Logo</a></div>
    <div class="countdown" data-countdown="2027-11-20T00:00:00+07:00" role="timer" aria-label="Hitung mundur menuju Civil Reunion">
      <p class="countdown__label">Menuju Puncak 70th · Civil Reunion</p>
      <div class="countdown__item"><span class="countdown__num" data-d>340</span><span class="countdown__unit">Hari</span></div>
      <div class="countdown__item"><span class="countdown__num" data-h>00</span><span class="countdown__unit">Jam</span></div>
      <div class="countdown__item"><span class="countdown__num" data-m>00</span><span class="countdown__unit">Menit</span></div>
      <div class="countdown__item"><span class="countdown__num" data-s>00</span><span class="countdown__unit">Detik</span></div>
    </div>
  </div></div>
  {ARC}
</section>

<section class="section" id="agenda" aria-labelledby="judul-agenda">
  <div class="container">
    <div class="section__head"><p class="eyebrow">Rangkaian 70th</p><h2 id="judul-agenda">Sembilan agenda, satu perjalanan bersama</h2>
      <p>Desember 2026 – November 2027. Klik setiap agenda untuk melihat detail dan menyimpannya ke kalender.</p></div>
    <ol class="timeline">
      <li class="timeline__year">2026</li>
      {card(AGENDAS[0], "wide")}
      <li class="timeline__year">2027</li>
      {cards_2027}
    </ol>
  </div>
</section>

<section class="section section--navy on-dark" aria-labelledby="judul-tema">
  <img class="section__watermark" src="assets/logo/mark-white.svg" alt="" aria-hidden="true">
  <div class="container">
    <p class="eyebrow">Tema Peringatan</p>
    <h2 id="judul-tema" class="hero__title-sm">Sambung Rasa Sambang Kampus</h2>
    <p class="tema__lead">Visualisasi 70 tahun keeratan alumni Teknik Sipil ITS dalam membangun individu, institusi, dan bangsa.</p>
    <div class="tema">
      <article class="tema__card"><h3>Sambung Rasa</h3><p>Sambung rasa - menyambung kembali ikatan dan rasa kekeluargaan antar alumni lintas angkatan, yang selama 70 tahun tumbuh dari ruang kuliah, laboratorium, hingga proyek-proyek pembangunan di seluruh negeri.</p></article>
      <article class="tema__card"><h3>Sambang Kampus</h3><p>Sambang kampus - menyambangi kampus sebagai wujud cinta almamater: kembali ke rumah ilmu yang telah membentuk individu, institusi, dan bangsa.</p></article>
    </div>
  </div>
</section>

<section class="section" aria-labelledby="judul-logo">
  <div class="container logo-feature">
    <div class="logo-feature__stage"><img src="assets/logo/logo-color.svg" alt="Logo 70 Tahun Teknik Sipil ITS, 1957 - 2027, Sambung Rasa Sambang Kampus" width="420" height="395"></div>
    <div>
      <p class="eyebrow">Identitas Visual</p>
      <h2 id="judul-logo">The Connecting Span</h2>
      <p>Logo ini menjadi identitas resmi seluruh rangkaian Goes to 70th hingga Puncak Civil Reunion. [TODO: naskah makna logo dari pembuat/panitia - jangan diisi tafsir tanpa persetujuan.]</p>
      <div class="winner-block" hidden data-flag="show_logo_winner"><strong>[Nama pembuat logo]</strong><br>Pemenang Sayembara Logo 70th Teknik Sipil ITS. <em>(blok ini default mati; dinyalakan dari panel admin setelah disetujui)</em></div>
      <p><a class="btn btn--primary" href="identitas-logo.html">Lihat makna, varian &amp; unduhan</a></p>
    </div>
  </div>
</section>

<section class="section section--tight" aria-labelledby="judul-sponsor">
  <div class="container"><div class="cta-band">
    <div><h2 id="judul-sponsor">Tumbuh bersama 70 tahun Teknik Sipil ITS</h2><p>Jadilah bagian dari rangkaian peringatan: sembilan agenda, ribuan alumni lintas generasi.</p></div>
    <a class="btn btn--light" href="sponsorship.html">Jadi Sponsor 70th <span aria-hidden="true">→</span></a>
  </div></div>
</section>

<section class="section section--mist" id="kontak" aria-labelledby="judul-kontak">
  <div class="container contact">
    <div><p class="eyebrow">Narahubung</p><h2 id="judul-kontak">Hubungi Panitia</h2>
      <p>Untuk pertanyaan seputar rangkaian 70th maupun sponsorship, hubungi admin kami melalui WhatsApp pada jam kerja (09.00–17.00 WIB) atau kirim email kapan saja.</p>
      <ul class="contact__list">
        <li><small>WhatsApp · Iqbal</small><a href="https://wa.me/628113328445">0811-3328-445</a></li>
        <li><small>Email</small><a href="mailto:official.civilits70@gmail.com">official.civilits70@gmail.com</a></li>
        <li><small>Media sosial</small><span><a href="https://www.instagram.com/civilits70/" rel="noopener">Instagram</a> · <a href="https://www.tiktok.com/@civilits70" rel="noopener">TikTok</a> · <a href="https://www.youtube.com/@civilits70" rel="noopener">YouTube</a> (@civilits70)</span></li>
      </ul></div>
    <div class="contact__map"><div><p><strong>Departemen Teknik Sipil ITS</strong><br>Kampus ITS Sukolilo, Surabaya</p>
      <a class="btn btn--outline" href="https://www.google.com/maps/search/?api=1&amp;query=Departemen%20Teknik%20Sipil%20ITS%2C%20Kampus%20ITS%20Sukolilo%2C%20Surabaya" rel="noopener">Buka di Google Maps</a></div></div>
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
  <span class="page-hero__no" aria-hidden="true">{no:02d}</span>
  <div class="container">
    <nav class="crumbs" aria-label="Jejak halaman"><a href="index.html">Beranda</a> / <a href="index.html#agenda">Agenda</a> / Agenda {no:02d}</nav>
    <h1>{e(title)}</h1>
    <p class="page-hero__sub">Bagian dari rangkaian Goes to 70th Teknik Sipil ITS bertema Sambung Rasa Sambang Kampus.</p>
    <dl class="meta">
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
      <p class="hero__cta"><a class="btn btn--primary" href="agenda-civilrun.ics" download>Simpan ke Kalender</a>
        <a class="btn btn--outline" href="https://wa.me/628113328445?text=Halo%20Admin%2070th%20Teknik%20Sipil%20ITS%2C%20saya%20ingin%20bertanya%E2%80%A6">Tanya Panitia</a></p>
      <div class="pager">
        <a href="agenda-{prev[1]}.html"><small>← Sebelumnya</small><b>{e(prev[2])}</b></a>
        <a class="next" href="agenda-{nxt[1]}.html"><small>Berikutnya →</small><b>{e(nxt[2])}</b></a>
      </div>
    </article>
    <aside class="aside" aria-label="Informasi pendukung">
      <div class="panel"><h2>Rangkaian 70th</h2><ol class="mini-timeline">{mini}</ol></div>
      <div class="panel"><h2>Narahubung panitia</h2><p>Iqbal<br><a href="https://wa.me/628113328445">WhatsApp 0811-3328-445</a><br><a href="mailto:official.civilits70@gmail.com">Email panitia</a></p></div>
    </aside>
  </div>
</section>

<section class="section section--tight">
  <div class="container"><div class="cta-band">
    <div><h2>Sponsor {e(title)}</h2><p>Tumbuh bersama 70 tahun Teknik Sipil ITS.</p></div>
    <a class="btn btn--light" href="sponsorship.html">Jadi Sponsor 70th <span aria-hidden="true">→</span></a>
  </div></div>
</section>
</main>
""" + footer()


def logo_page():
    return head("Identitas Logo · Goes to 70th Teknik Sipil ITS",
                "Makna, varian, aturan pemakaian, dan unduhan logo 70 Tahun Teknik Sipil ITS.") + header(solid=True, current="identitas-logo.html") + f"""
<main id="isi">
<section class="section">
  <div class="container">
    <div class="section__head"><p class="eyebrow">Identitas Logo</p><h1 class="hero__title-sm">The Connecting Span</h1>
      <p>[TODO: naskah makna logo dari pembuat/panitia.]</p></div>
    <h2>Varian</h2>
    <div class="sg-grid">
      <figure class="lockup-box"><img src="assets/logo/logo-color.svg" alt="Logo berwarna untuk latar putih" width="300" height="282"><figcaption>Berwarna · latar putih/terang</figcaption></figure>
      <figure class="lockup-box lockup-box--navy"><img src="assets/logo/logo-white.svg" alt="Logo putih untuk latar navy" width="300" height="282"><figcaption class="on-dark"><span class="pass-light">Putih · latar navy/foto gelap</span></figcaption></figure>
      <figure class="lockup-box lockup-box--grey"><img src="assets/logo/logo-black.svg" alt="Logo hitam monokrom" width="300" height="282"><figcaption>Hitam · cetak satu warna</figcaption></figure>
      <figure class="lockup-box"><img src="assets/logo/mark-color.svg" alt="Ikon 70 tanpa teks" width="220" height="137"><figcaption>Ikon 70 · favicon, avatar</figcaption></figure>
    </div>
  </div>
</section>
<section class="section section--mist">
  <div class="container">
    <h2>Aturan pemakaian</h2>
    <div class="sg-grid">
      <div class="lockup-box clear-space"><div class="clear-space__inner"><img src="assets/logo/logo-color.svg" alt="Contoh ruang bebas logo" width="300" height="282"></div></div>
      <div class="prose"><ul>
        <li><strong>Ruang bebas:</strong> sisakan jarak minimal setinggi angka "7" pada logo (±¼ tinggi lambang) di semua sisi.</li>
        <li><strong>Ukuran minimum:</strong> lockup penuh 24 mm / 120 px lebar; ikon 70 saja 10 mm / 32 px lebar.</li>
        <li><strong>Jangan</strong> mengubah proporsi, memiringkan, memutar, mewarnai ulang, menambah bayangan, atau menaruh di atas latar yang kontrasnya rendah.</li>
        <li>Gunakan varian putih di atas foto/video gelap atau navy; hitam hanya untuk cetak satu warna.</li></ul>
        <p><a class="btn btn--primary" href="assets/logo/logo-color.svg" download>Unduh SVG</a> <a class="btn btn--outline" href="#">Unduh PNG (menyusul)</a></p></div>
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
<div class="section__head"><p class="eyebrow">/_styleguide · hanya admin</p><h1 class="hero__title-sm">Token &amp; komponen</h1><p>Satu sumber nilai: <code>assets/css/tokens.css</code>.</p></div>
<h2>Warna</h2><div class="swatches">{chips}</div>
<h2>Kontras (WCAG 2.1, dihitung otomatis)</h2>
<div class="table-scroll" tabindex="0" role="region" aria-label="Tabel kontras warna"><table class="sg-table"><thead><tr><th>Pasangan</th><th>Depan / belakang</th><th>Rasio</th><th>Hasil</th></tr></thead><tbody>{rows}</tbody></table></div>
<h2>Tipografi</h2>
<p class="hero__title-sm sg-type">Archivo 800 · Judul tebal bergaya grotesk</p>
<p>Inter 400 · Teks isi netral, mudah dibaca di layar kecil. 1957 – 2027.</p>
<h2>Tombol</h2><p class="hero__cta"><a class="btn btn--primary" href="#">Utama</a> <a class="btn btn--outline" href="#">Garis</a> <span class="on-dark sg-dark"><a class="btn btn--light" href="#">Terang</a> <a class="btn btn--ghost" href="#">Ghost</a></span></p>
<h2>Lencana</h2><p><span class="badge badge--done">Telah berlangsung</span> <span class="badge badge--soon">Segera</span> <span class="badge sg-next-on-navy badge--next">Agenda berikutnya</span></p>
</div></section></main>
""" + footer()


pages = {"index.html": home(), "agenda-civilrun.html": agenda_page(), "identitas-logo.html": logo_page(), "styleguide.html": styleguide()}
for name, content in pages.items():
    with open(os.path.join(OUT, name), "w", encoding="utf8") as f:
        f.write(content)
    print("tulis", name, len(content))
