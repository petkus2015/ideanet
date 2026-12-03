const { chromium } = require('playwright');
const fs = require('fs');
const [,, mode, outDir, n = '8', w = '1280', h = '720'] = process.argv;
(async () => {
  const b = await chromium.launch({ args: ['--use-gl=angle', '--use-angle=swiftshader', '--enable-unsafe-swiftshader'] });
  const p = await b.newPage({ viewport: { width: +w, height: +h } });
  p.on('console', m => console.log('console:', m.text()));
  p.on('pageerror', e => console.log('err:', e.message));
  await p.goto(`http://localhost:8765/scene.html?w=${w}&h=${h}`);
  await p.waitForFunction('window.ready === true', null, { timeout: 60000 });
  fs.mkdirSync(outDir, { recursive: true });
  const save = (f, d) => fs.writeFileSync(f, Buffer.from(d.split(',')[1], 'base64'));
  if (mode === 'layers') {
    const o = await p.evaluate(() => window.layers());
    save(outDir + '/hero-bg.webp', o.bg); save(outDir + '/hero-house.png', o.fg);
  } else {
    const N = +n;
    for (let i = 0; i < N; i++) {
      const t = N === 1 ? 0 : i / (N - 1);
      const d = await p.evaluate(([t, ty]) => window.frame(t, ty, 0.78), [t, mode === 'preview' ? 'image/jpeg' : 'image/webp']);
      save(`${outDir}/${String(i + 1).padStart(4, '0')}.${mode === 'preview' ? 'jpg' : 'webp'}`, d);
    }
  }
  await b.close();
})();
