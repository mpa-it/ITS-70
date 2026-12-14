// Render an SVG file to a PNG of a given width (transparent background unless bg is given).
// Usage: node render_svg.js in.svg out.png width [bg]
const { chromium } = require('playwright');
const fs = require('fs');
(async () => {
  const [, , inp, out, w, bg] = process.argv;
  const svg = fs.readFileSync(inp, 'utf8');
  const b = await chromium.launch();
  const p = await b.newPage({ viewport: { width: +w, height: +w } });
  await p.setContent(`<body style="margin:0;background:${bg || 'transparent'}"><div id=s style="width:${w}px;height:${w}px">${svg.replace(/<\?xml[^>]*\?>/, '')}</div><style>svg{width:100%;height:100%;display:block}</style></body>`);
  await p.screenshot({ path: out, omitBackground: !bg });
  await b.close();
})();
