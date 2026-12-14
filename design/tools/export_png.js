// Ekspor PNG dari SVG final. Server http lokal harus berjalan di :8765 (folder design/mockups).
const { chromium } = require('playwright'); const fs = require('fs'); const path = require('path');
const OUT = path.resolve(__dirname, '../logo/png'); fs.mkdirSync(OUT, { recursive: true });
const L = 'http://127.0.0.1:8765/assets/logo/';
const html = (w, h, bg, body) => `<style>html,body{margin:0}body{width:${w}px;height:${h}px;background:${bg};display:grid;place-items:center;overflow:hidden}img{display:block}</style>${body}`;
(async () => {
  const b = await chromium.launch();
  const shot = async (name, w, h, bg, body, transparent = false, extra) => {
    const p = await b.newPage({ viewport: { width: w, height: h } });
    await p.setContent(html(w, h, bg, body), { waitUntil: 'load' });
    if (extra) await extra(p);
    await p.waitForFunction(() => [...document.images].every(i => i.complete)); await p.evaluate(() => document.fonts.ready);
    await p.screenshot({ path: path.join(OUT, name), omitBackground: transparent }); await p.close(); console.log('ok', name);
  };
  const img = (f, w, h) => `<img src="${L}${f}" width="${w}" height="${h}" alt="">`;
  // Lockup penuh (rasio 1852:1742) dan ikon (rasio 1831:1141) transparan
  await shot('logo-color-2400.png', 2400, Math.round(2400 * 1742 / 1852), 'transparent', img('logo-color.svg', 2400, Math.round(2400 * 1742 / 1852)), true);
  await shot('logo-white-2400.png', 2400, Math.round(2400 * 1742 / 1852), 'transparent', img('logo-white.svg', 2400, Math.round(2400 * 1742 / 1852)), true);
  await shot('logo-black-2400.png', 2400, Math.round(2400 * 1742 / 1852), 'transparent', img('logo-black.svg', 2400, Math.round(2400 * 1742 / 1852)), true);
  await shot('mark-color-1200.png', 1200, Math.round(1200 * 1141 / 1831), 'transparent', img('mark-color.svg', 1200, Math.round(1200 * 1141 / 1831)), true);
  await shot('mark-white-1200.png', 1200, Math.round(1200 * 1141 / 1831), 'transparent', img('mark-white.svg', 1200, Math.round(1200 * 1141 / 1831)), true);
  // Ikon aplikasi: lambang di tengah (rasio dipertahankan), latar putih
  for (const [name, size, ratio, bg] of [['favicon-32.png', 32, .92, 'transparent'], ['favicon-192.png', 192, .82, '#fff'], ['apple-touch-icon-180.png', 180, .78, '#fff'], ['icon-512.png', 512, .82, '#fff'], ['icon-maskable-512.png', 512, .56, '#fff']]) {
    const w = Math.round(size * ratio), h = Math.round(w * 1141 / 1831);
    await shot(name, size, size, bg, img('mark-color.svg', w, h), bg === 'transparent');
  }
  // OG 1200x630 - dirender dari halaman nyata (font same-origin)
  { const p = await b.newPage({ viewport: { width: 1200, height: 630 } });
    await p.goto('http://127.0.0.1:8765/og.html'); await p.evaluate(() => document.fonts.ready); await p.waitForTimeout(300);
    await p.screenshot({ path: path.join(OUT, 'og-image-1200x630.png') }); await p.close(); console.log('ok og-image-1200x630.png'); }
  await b.close();
})();
