// E2E ringan (Playwright, desktop + mobile). Jalankan: BASE=http://127.0.0.1:8081 AXE=/path/axe.min.js node e2e/run.js
// Keluar dengan kode 1 bila ada pemeriksaan gagal. Tidak mengirim email nyata (outbox hanya mencatat).
const { chromium } = require('playwright');
const fs = require('fs');
const BASE = process.env.BASE || 'http://127.0.0.1:8081';
const AXE = process.env.AXE && fs.existsSync(process.env.AXE) ? fs.readFileSync(process.env.AXE, 'utf8') : null;
const PAGES = ['/', '/agenda', '/agenda?tampil=selesai', '/agenda/civilrun', '/agenda/reunion', '/sponsorship', '/panitia', '/identitas-logo', '/privasi', '/admin/masuk'];
const NOT_FOUND = '/halaman-tidak-ada';
const results = [];
const check = (name, ok, detail = '') => { results.push({ name, ok }); console.log((ok ? 'PASS' : 'FAIL') + '  ' + name + (detail && !ok ? '  -> ' + detail : '')); };

(async () => {
  const browser = await chromium.launch();
  for (const [dev, vp, mobile] of [['desktop', { width: 1440, height: 900 }, false], ['mobile', { width: 390, height: 844 }, true]]) {
    const ctx = await browser.newContext({ viewport: vp, isMobile: mobile, hasTouch: mobile, bypassCSP: !!AXE });
    const seen = new Set(); const queue = [];
    for (const p of PAGES) {
      const page = await ctx.newPage(); const errs = [];
      page.on('pageerror', (e) => errs.push(String(e)));
      page.on('console', (m) => { if (['error', 'warning'].includes(m.type())) errs.push(m.text()); });
      page.on('requestfailed', (r) => errs.push('FAILED ' + r.url()));
      const res = await page.goto(BASE + p); await page.waitForTimeout(1500);
      check(`[${dev}] ${p} 200`, res.status() === 200, String(res.status()));
      check(`[${dev}] ${p} tanpa error konsol/CSP`, errs.length === 0, errs.join(' | '));
      const over = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
      check(`[${dev}] ${p} tanpa scroll horizontal`, over <= 1, String(over));
      const h = res.headers();
      check(`[${dev}] ${p} header keamanan`, /nonce-/.test(h['content-security-policy'] || '') && !/unsafe-inline/.test((h['content-security-policy'] || '').replace(/style-src[^;]*/, '')) && h['x-content-type-options'] === 'nosniff', h['content-security-policy']);
      check(`[${dev}] ${p} satu h1`, (await page.locator('h1').count()) === 1);
      if (AXE) {
        // Uji kontras pada keadaan akhir: semua elemen animasi ditampilkan penuh (bukan saat masih transparan).
        await page.evaluate(() => { document.documentElement.classList.remove('motion'); document.documentElement.classList.add('reveal-all'); });
        await page.waitForTimeout(400);
        await page.addScriptTag({ content: AXE });
        const v = (await page.evaluate(() => axe.run())).violations;
        check(`[${dev}] ${p} axe tanpa pelanggaran`, v.length === 0, v.map((x) => x.id + ':' + x.nodes.length).join(', '));
      }
      for (const a of await page.locator('a[href^="/"]').evaluateAll((els) => els.map((e) => e.getAttribute('href')))) { const u = a.split('#')[0]; if (u && !seen.has(u)) { seen.add(u); queue.push(u); } }
      await page.close();
    }
    // tautan internal tidak rusak
    const bad = [];
    for (const u of queue) { if (u.startsWith('/admin')) continue; const r = await ctx.request.get(BASE + u, { maxRedirects: 0 }); if (![200, 301].includes(r.status()) && !(u.startsWith('/mitra/') && r.status() === 302)) bad.push(u + ' ' + r.status()); }
    check(`[${dev}] ${queue.length} tautan internal tidak rusak`, bad.length === 0, bad.join(', '));
    await ctx.close();
  }

  const ctx = await browser.newContext(); const api = ctx.request;
  for (const [from, to] of [['/logo', '/identitas-logo'], ['/logo/apa-saja', '/identitas-logo'], ['/masuk', '/'], ['/akun', '/']]) {
    const r = await api.get(BASE + from, { maxRedirects: 0 });
    check(`redirect 301 ${from}`, r.status() === 301 && new URL(r.headers().location, BASE).pathname === to, r.status() + ' ' + r.headers().location);
  }
  for (const p of ['/admin', '/admin/pengguna', '/admin/audit', '/admin/konten', '/admin/identitas-logo', '/admin/agenda']) {
    const r = await api.get(BASE + p, { maxRedirects: 0 });
    check(`anonim dialihkan ke login: ${p}`, [301, 302, 303].includes(r.status()) && /\/admin\/masuk/.test(r.headers().location || ''), String(r.status()));
  }
  for (const p of ['/sayembara', '/akun/profil', '/logo/unduh/x', '/.env', '/config/app.php', '/vendor/autoload.php', '/storage/private/proposal/current.pdf', '/sponsorship/proposal/palsu']) {
    const r = await api.get(BASE + p, { maxRedirects: 0 });
    check(`tidak terbuka: ${p}`, [301, 404].includes(r.status()), String(r.status()));
  }
  const robots = await (await api.get(BASE + '/robots.txt')).text();
  check('robots.txt menutup /admin', /Disallow: \/admin/.test(robots));
  check('sitemap.xml valid', /<urlset/.test(await (await api.get(BASE + '/sitemap.xml')).text()));
  await ctx.close();

  // Halaman 404 bergaya situs: status 404, satu h1, tautan pulang, axe bersih
  const nf = await (await browser.newContext({ bypassCSP: !!AXE })).newPage();
  const nfr = await nf.goto(BASE + NOT_FOUND);
  check('404 berstatus 404 dan bergaya situs', nfr.status() === 404 && (await nf.locator('h1').count()) === 1 && (await nf.locator('a[href="/"]').count()) > 0);
  if (AXE) { await nf.addScriptTag({ content: AXE }); const v = (await nf.evaluate(() => axe.run())).violations; check('404 axe tanpa pelanggaran', v.length === 0, v.map((x) => x.id).join(', ')); }

  // Login staf: kredensial salah -> pesan generik
  const pg = await (await browser.newContext()).newPage();
  await pg.goto(BASE + '/admin/masuk'); await pg.fill('input[name=email]', 'tidak-ada@example.test'); await pg.fill('input[name=password]', 'salah-salah-salah');
  await pg.click('button[type=submit]'); await pg.waitForLoadState();
  const body = await pg.textContent('body');
  check('login salah: pesan generik, tetap di halaman login', /\/admin\/masuk/.test(pg.url()) && !/tidak ditemukan|tidak terdaftar/i.test(body));

  // Formulir sponsor, kirim dua kali (idempoten)
  const sp = await (await browser.newContext()).newPage();
  await sp.goto(BASE + '/sponsorship');
  await sp.fill('#f-name', 'Budi E2E'); await sp.fill('#f-company', 'PT E2E'); await sp.fill('#f-job', 'Manajer E2E'); await sp.fill('#f-email', 'e2e@example.test');
  await sp.selectOption('#f-pkg', 'gold'); await sp.check('#f-prop'); await sp.check('#f-consent'); await sp.waitForTimeout(3500);
  await Promise.all([sp.waitForURL('**/sponsorship/terima-kasih'), sp.click('button[type=submit].btn--primary')]);
  check('formulir sponsor -> terima kasih', /terima-kasih/.test(sp.url()));
  await browser.close();
  const failed = results.filter((r) => !r.ok).length;
  console.log(`\nTotal ${results.length} pemeriksaan, gagal ${failed}`);
  process.exit(failed ? 1 : 0);
})();
