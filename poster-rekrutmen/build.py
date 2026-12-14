# Generator poster open recruitment (PT MPA & Ramada). Jalankan: python3 build.py
import os
D = os.path.dirname(os.path.abspath(__file__))

TEMPLATE = """<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><title>__FILE__</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=__FONTS__&family=Allura&display=swap">
<style>
*{box-sizing:border-box;margin:0;padding:0}
:root{--ink:__INK__;--accent:__ACC__;--accent2:__ACC2__;--accent3:__ACC3__;--bg:__BG__;--hd:__HD__;--font:'__FONT__',sans-serif}
body{width:1080px;height:1350px;background:var(--bg);font-family:var(--font);color:var(--ink);position:relative;overflow:hidden}
.header{height:150px;background:var(--hd);display:flex;align-items:center;justify-content:space-between;padding:0 64px;position:relative;z-index:3}
.header img{height:__LOGOH__px}
.open{font-size:21px;letter-spacing:.42em;font-weight:500;color:__OPENC__}
.tri1{position:absolute;right:-30px;top:110px;width:0;height:0;border-left:280px solid transparent;border-bottom:360px solid var(--accent);transform:rotate(8deg);z-index:1}
.tri2{position:absolute;right:190px;top:330px;width:0;height:0;border-left:160px solid transparent;border-bottom:120px solid var(--accent3);transform:rotate(8deg);opacity:.55;z-index:1}
.main{position:relative;z-index:2;padding:40px 64px 0}
.tag{display:inline-block;background:var(--ink);color:#fff;font-size:21px;font-weight:600;letter-spacing:.32em;padding:15px 28px}
h1{font-size:__H1__px;font-weight:800;line-height:1;margin-top:22px;letter-spacing:-.02em}
h1 em{display:block;font-family:'Allura',cursive;font-style:normal;font-weight:400;color:var(--accent);font-size:__H1S__px;line-height:.95;margin-top:4px;letter-spacing:0}
.sub{font-size:23px;color:#6a615d;margin-top:14px;font-weight:400}
.rule{height:2px;background:var(--ink);margin:26px 0 0}
.info{display:grid;grid-template-columns:1fr 1fr 1fr;border-bottom:1.5px solid rgba(0,0,0,.1)}
.info div{padding:16px 16px 16px 0}.info div+div{padding-left:22px;border-left:1.5px solid rgba(0,0,0,.1)}
.info small{display:block;font-size:15px;letter-spacing:.3em;color:#6a615d;font-weight:500;margin-bottom:6px}
.info b{font-size:25px;font-weight:700;line-height:1.15}
.cols{display:grid;grid-template-columns:1fr 1fr;gap:40px;margin-top:26px}
.cols h3{font-size:19px;letter-spacing:.3em;font-weight:700;display:flex;align-items:center;gap:16px;margin-bottom:16px}
.cols h3:before{content:"";width:40px;height:5px;background:var(--accent);flex:none}
.cols li{list-style:none;font-size:23px;line-height:1.28;margin-bottom:15px;padding-left:32px;position:relative}
.cols li:before{content:"";position:absolute;left:0;top:9px;width:11px;height:11px;border:3px solid var(--accent);border-radius:50%}
.footer{position:absolute;left:0;right:0;bottom:0;height:200px;background:var(--ink);color:#fff;padding:0 64px;display:flex;align-items:center;justify-content:space-between;z-index:3;border-top:8px solid var(--accent)}
.footer small{font-size:15px;letter-spacing:.3em;color:__SMALLC__;display:block;margin-bottom:12px}
.footer .l p{font-size:22px;color:#ddd}
.footer .mail{font-size:__MAILS__px;font-weight:700;color:var(--accent2);margin:6px 0 10px}
.footer .subj{font-size:21px}.footer .subj b{font-weight:700}
.footer .r{text-align:right}.footer .wa{font-size:46px;font-weight:700;letter-spacing:.01em}
.footer .r p{font-size:21px;color:#ddd;margin-top:8px}
</style></head><body>
<div class="header"><img src="assets/__LOGO__" alt="logo"><div class="open">OPEN RECRUITMENT</div></div>
<div class="tri1"></div><div class="tri2"></div>
<div class="main">
 <div class="tag">WE'RE HIRING</div>
 <h1>__T1__<em>__T2__</em></h1>
 <div class="sub">__SUB__</div>
 <div class="rule"></div>
 <div class="info">__INFO__</div>
 <div class="cols">
  <div><h3>TUGAS UTAMA</h3><ul>__DUTIES__</ul></div>
  <div><h3>KUALIFIKASI</h3><ul>__QUALS__</ul></div>
 </div>
</div>
<div class="footer">
 <div class="l"><small>CARA MELAMAR</small><p>Kirim CV + portofolio ke</p><div class="mail">__MAIL__</div><div class="subj">Subjek: <b>__SUBJ__</b></div></div>
 <div class="r"><small>INFO</small><div class="wa">__WA__</div><p>WhatsApp</p></div>
</div>
</body></html>"""

MPA = dict(FONT="Poppins", FONTS="Poppins:wght@400;500;600;700;800", INK="#1e1e1e", ACC="#ad1a1a", ACC2="#ff9a1f",
           ACC3="#7e0000", BG="#f6f4f1", HD="#f6f4f1", LOGO="mpa-logo.png", LOGOH="100", OPENC="#4a4a4a",
           SMALLC="#aaa", MAIL="multipowerabadi@gmail.com", MAILS="34", WA="0811-272-825")
RAM = dict(FONT="Outfit", FONTS="Outfit:wght@400;500;600;700;800", INK="#2c1e18", ACC="#c9a227", ACC2="#e6c14d",
           ACC3="#eae6db", BG="#f5f4f2", HD="#2c1e18", LOGO="ramada-logo-putih.png", LOGOH="128", OPENC="#e6c14d",
           SMALLC="#b9a98f", MAIL="ramada.organizer@gmail.com", MAILS="34", WA="0857-3384-4255")

def info(rows):
    return "".join(f"<div><small>{k}</small><b>{v}</b></div>" for k, v in rows)
def li(xs): return "".join(f"<li>{x}</li>" for x in xs)

POSTERS = [
 ("01-site-manager", MPA, dict(T1="Site", T2="Manager", H1="112", H1S="120", SUBJ="SiteManager_Nama_Domisili",
   SUB="General Contractor · Interior · Renovation · Construction",
   INFO=info([("PERUSAHAAN","PT Multi Power Abadi"),("PENGALAMAN","Min. 5 Tahun"),("PENEMPATAN","Surabaya")]),
   DUTIES=li(["Memimpin &amp; mengendalikan pelaksanaan proyek di lapangan","Mengawasi jadwal, mutu, biaya &amp; K3","Koordinasi subkontraktor, mandor &amp; pengawas","Membuat laporan progres harian &amp; mingguan","Berkoordinasi dengan owner &amp; konsultan"]),
   QUALS=li(["Min. S1 Teknik Sipil / Arsitektur","Pengalaman min. 5 tahun sebagai Site Manager / Pelaksana","Menguasai gambar kerja, RAB &amp; time schedule","Memahami K3 &amp; kontrol mutu","Tegas, bertanggung jawab &amp; siap ditempatkan di proyek"]))),
 ("02-estimator", MPA, dict(T1="Estimator", T2="Konstruksi", H1="104", H1S="110", SUBJ="Estimator_Nama_Domisili",
   SUB="General Contractor · Interior · Renovation · Construction",
   INFO=info([("PERUSAHAAN","PT Multi Power Abadi"),("PENGALAMAN","Min. 5 Tahun"),("PENEMPATAN","Surabaya")]),
   DUTIES=li(["Menghitung volume pekerjaan (BQ) dari gambar kerja","Menyusun RAB &amp; analisa harga satuan","Survei harga material, upah &amp; subkontraktor","Menyiapkan dokumen penawaran &amp; tender","Evaluasi biaya &amp; value engineering"]),
   QUALS=li(["Min. S1 Teknik Sipil / Arsitektur","Pengalaman min. 5 tahun sebagai Estimator","Menguasai AutoCAD &amp; Microsoft Excel","Memahami AHSP, BQ &amp; spesifikasi teknis","Teliti, analitis &amp; mampu bekerja dengan target waktu"]))),
 ("03-editor-video", RAM, dict(T1="Editor", T2="Video", H1="118", H1S="130", SUBJ="EditorVideo_Nama_Domisili",
   SUB="Event organizer profesional · konten visual &amp; dokumentasi event",
   INFO=info([("PERUSAHAAN","Ramada Event Organizer"),("PENGALAMAN","Min. 3 Tahun"),("KANAL","IG · TikTok · YT")]),
   DUTIES=li(["Edit video event: highlight, recap &amp; after movie","Produksi konten Reels, TikTok &amp; YouTube","Motion graphic, subtitle, color grading &amp; audio","Mengelola arsip footage &amp; file project","Revisi cepat sesuai brief &amp; deadline"]),
   QUALS=li(["Pengalaman editor video min. 3 tahun","Menguasai Premiere Pro / After Effects / DaVinci","Wajib melampirkan portofolio / showreel","Kreatif, rapi &amp; disiplin deadline","Siap standby / meliput saat event"]))),
]

for name, base, p in POSTERS:
    html = TEMPLATE
    for k, v in {**base, **p, "FILE": name}.items():
        html = html.replace(f"__{k}__", v)
    open(os.path.join(D, name + ".html"), "w", encoding="utf-8").write(html)
    print("ok", name)
