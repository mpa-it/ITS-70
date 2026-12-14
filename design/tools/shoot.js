// Usage: node shoot.js <outdir> <scale> [pages...]   (pages default: index agenda-civilrun identitas-logo styleguide)
const { chromium } = require('playwright');
const path = require('path');
(async () => {
  const out = process.argv[2], scale = +process.argv[3] || 1;
  const pages = process.argv.slice(4).length ? process.argv.slice(4) : ['index', 'agenda-civilrun', 'identitas-logo', 'styleguide'];
  const root = path.resolve(__dirname, '../mockups');
  const b = await chromium.launch();
  for (const [name, vp, mobile] of [['desktop', { width: 1440, height: 900 }, false], ['mobile', { width: 390, height: 844 }, true]]) {
    const ctx = await b.newContext({ viewport: vp, deviceScaleFactor: scale, isMobile: mobile, hasTouch: mobile });
    for (const p of pages) {
      const page = await ctx.newPage();
      const errs = [];
      page.on('pageerror', e => errs.push(String(e)));
      page.on('console', m => { if (m.type() === 'error') errs.push(m.text()); });
      await page.goto('http://127.0.0.1:8765/' + p + '.html');
      await page.waitForTimeout(p === 'index' ? 1800 : 400);
      await page.screenshot({ path: `${out}/${p}-${name}-fold.png` });
      await page.screenshot({ path: `${out}/${p}-${name}-full.png`, fullPage: true });
      console.log(name, p, 'errors:', errs.length ? errs.join(' | ') : 'none');
      await page.close();
    }
    await ctx.close();
  }
  await b.close();
})();
