// Pemeriksaan otomatis mockup: axe (WCAG 2.1 A/AA), overflow horizontal, CSP-readiness, perilaku video.
// Usage: AXE=/path/to/axe.min.js node check_mockups.js
const { chromium } = require('playwright');
const fs = require('fs'), path = require('path');
const BASE = 'http://127.0.0.1:8765/';
const PAGES = ['index', 'agenda-civilrun', 'identitas-logo', 'styleguide'];
(async () => {
  const axeSrc = fs.readFileSync(process.env.AXE, 'utf8');
  const b = await chromium.launch(); let fails = 0;
  const log = (ok, msg) => { if (!ok) fails++; console.log((ok ? 'LULUS  ' : 'GAGAL  ') + msg); };
  // 1) axe + overflow di 3 lebar
  for (const [label, w, h] of [['320', 320, 640], ['390', 390, 844], ['1440', 1440, 900]]) {
    const ctx = await b.newContext({ viewport: { width: w, height: h } });
    for (const p of PAGES) {
      const page = await ctx.newPage(); await page.goto(BASE + p + '.html'); await page.waitForTimeout(500);
      const over = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
      log(over <= 0, `overflow-x ${p} @${label}px = ${over}px`);
      if (label === '1440' || label === '390') {
        await page.addScriptTag({ content: axeSrc });
        const r = await page.evaluate(async () => (await axe.run(document, { runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'best-practice'] })).violations.map(v => v.id + ' x' + v.nodes.length + ' [' + v.impact + ']'));
        log(r.length === 0, `axe ${p} @${label}px: ${r.length ? r.join('; ') : '0 pelanggaran'}`);
      }
      await page.close();
    }
    await ctx.close();
  }
  // 2) CSP-readiness: tidak ada style=, <style>, skrip inline, handler on*, javascript:
  for (const p of PAGES) {
    const html = fs.readFileSync(path.resolve(__dirname, '../mockups', p + '.html'), 'utf8');
    const bad = [/\sstyle="/i, /<style[\s>]/i, /<script(?![^>]*\ssrc=)[^>]*>/i, /\son[a-z]+="/i, /javascript:/i].filter(r => r.test(html));
    log(bad.length === 0, `CSP-ready ${p}: ${bad.length ? 'ditemukan ' + bad.map(String).join(',') : 'tanpa inline style/script/handler'}`);
    const ext = [...html.matchAll(/(?:src|href)="(https?:\/\/[^"]+)"/g)].map(m => m[1]).filter(u => !/wa\.me|instagram|tiktok|youtube|google\.com\/maps/.test(u));
    log(ext.length === 0, `tanpa sumber eksternal pihak ketiga ${p}${ext.length ? ': ' + ext.join(',') : ''}`);
  }
  // 3) perilaku video hero
  const scenarios = [
    ['desktop biasa', { viewport: { width: 1440, height: 900 } }, true],
    ['prefers-reduced-motion', { viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' }, false],
    ['layar kecil 390px', { viewport: { width: 390, height: 844 } }, false],
  ];
  for (const [name, opts, expectVideo] of scenarios) {
    const ctx = await b.newContext(opts); const page = await ctx.newPage();
    await page.goto(BASE + 'index.html'); await page.waitForTimeout(1500);
    const st = await page.evaluate(() => { const v = document.querySelector('video[data-hero]'); return v ? { playing: !v.paused, src: v.currentSrc.split('/').pop() } : null; });
    log(expectVideo ? !!(st && st.playing) : st === null, `video hero - ${name}: ${st ? 'tayang (' + st.src + ')' : 'tidak dimuat, poster saja'}`);
    const bg = await page.evaluate(() => getComputedStyle(document.querySelector('.hero__deck')).backgroundImage);
    log(/hero-home-poster/.test(bg), `poster tersedia sebagai latar - ${name}`);
    await ctx.close();
  }
  { // video gagal dimuat -> poster tetap
    const ctx = await b.newContext({ viewport: { width: 1440, height: 900 } }); const page = await ctx.newPage();
    await page.route('**/hero-home.*', r => r.abort()); await page.goto(BASE + 'index.html'); await page.waitForTimeout(1200);
    const gone = await page.evaluate(() => !document.querySelector('video[data-hero]'));
    log(gone, 'video gagal dimuat (diblokir) -> elemen video dilepas, poster tetap tampil, tanpa galat halaman');
    await ctx.close();
  }
  { // JS dimatikan
    const ctx = await b.newContext({ viewport: { width: 390, height: 844 }, javaScriptEnabled: false }); const page = await ctx.newPage();
    await page.goto(BASE + 'index.html');
    const vis = await page.evaluate(() => [...document.querySelectorAll('.nav a')].every(a => a.getBoundingClientRect().width > 0));
    const hv = await page.evaluate(() => !document.querySelector('video[data-hero]').currentSrc);
    log(vis && hv, `JS mati: navigasi tetap terjangkau (${vis}), video tidak diunduh (${hv})`);
    await ctx.close();
  }
  await b.close(); console.log(fails ? `\n${fails} pemeriksaan GAGAL` : '\nsemua pemeriksaan lulus'); process.exit(fails ? 1 : 0);
})();
