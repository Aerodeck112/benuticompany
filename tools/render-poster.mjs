// Renders the hero posters from the very same scene bundle (rest pose, scroll 0, transparent background)
// and writes AVIF/WebP with alpha plus the default Open Graph image.
import http from 'http';
import fs from 'fs';
import path from 'path';
import { createRequire } from 'module';
import { fileURLToPath } from 'url';
import { buildHero } from './build-hero.mjs';

const require = createRequire(import.meta.url);
const sharp = require('sharp');
let chromium;
try { ({ chromium } = require('playwright')); }
catch { ({ chromium } = createRequire('/opt/node22/lib/node_modules/')('playwright')); }

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const pub = path.join(root, 'public');
const img = path.join(pub, 'assets/img');
fs.mkdirSync(img, { recursive: true });
await buildHero({ quiet: true });

const html = (w, h) => `<!doctype html><html><body style="margin:0;background:transparent">
<div id="s" style="width:${w}px;height:${h}px"><canvas data-hero-canvas style="width:100%;height:100%;display:block"></canvas></div>
<script type="module">import { mount } from '/assets/js/hero-scene.js';
window.handle = mount(document.getElementById('s'), { static: true, pixelRatio: 2, onReady() { window.ready = true; } });
if (!window.handle) window.failed = true;</script></body></html>`;
const server = http.createServer((req, res) => {
  const u = new URL(req.url, 'http://localhost');
  if (u.pathname === '/poster') { res.setHeader('content-type', 'text/html'); return res.end(html(+u.searchParams.get('w'), +u.searchParams.get('h'))); }
  const f = path.join(pub, path.normalize(u.pathname));
  if (!f.startsWith(pub) || !fs.existsSync(f)) { res.statusCode = 404; return res.end(); }
  res.setHeader('content-type', 'text/javascript'); res.end(fs.readFileSync(f));
}).listen(0);
const port = server.address().port;

const browser = await chromium.launch({ args: ['--use-gl=angle', '--use-angle=swiftshader', '--enable-unsafe-swiftshader', '--ignore-gpu-blocklist'] });
async function capture(w, h) {
  const page = await browser.newPage({ viewport: { width: w, height: h }, deviceScaleFactor: 2 });
  await page.goto(`http://localhost:${port}/poster?w=${w}&h=${h}`);
  await page.waitForFunction('window.ready || window.failed', null, { timeout: 120000 });
  if (await page.evaluate('window.failed')) throw new Error('WebGL unavailable in headless Chromium');
  await page.waitForTimeout(300);
  const buf = await page.locator('#s').screenshot({ omitBackground: true, type: 'png' });
  await page.close();
  return buf; // 2x supersampled
}
const kb = (f) => `${(fs.statSync(f).size / 1024).toFixed(1)} KB`;
async function write(src, name, w, h, webp = true) {
  const base = sharp(src).resize(w, h, { kernel: 'lanczos3' });
  const a = path.join(img, `${name}.avif`), b = path.join(img, `${name}.webp`);
  await base.clone().avif({ quality: 58, effort: 7 }).toFile(a);
  if (webp) await base.clone().webp({ quality: 74, alphaQuality: 80, effort: 6 }).toFile(b);
  console.log(`${name}: avif ${kb(a)}${webp ? `, webp ${kb(b)}` : ''}`);
}
const desktop = await capture(1440, 960);
const mobile = await capture(960, 720);
await browser.close(); server.close();

await write(desktop, 'hero-truck-desktop', 1440, 960);
await write(desktop, 'hero-truck-desktop-2160', 2160, 1440, false); // doar AVIF: ține pachetul sub 2 MB
await write(mobile, 'hero-truck-mobile', 960, 720);

// Open Graph default: truck on petrol with the on-dark logo top-left.
{
  const truck = await sharp(mobile).resize(800, 600).png().toBuffer();
  const logo = await sharp(path.join(root, 'brand/logo/benuti-logo-on-dark.svg'), { density: 300 }).resize({ width: 330 }).png().toBuffer();
  const bg = Buffer.from(`<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="630"><defs><linearGradient id="g" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#0A2530"/><stop offset="1" stop-color="#071D26"/></linearGradient></defs><rect width="1200" height="630" fill="url(#g)"/><path d="M70 566H1130" stroke="#FF6A13" stroke-width="5" stroke-dasharray="44 30"/></svg>`);
  const out = path.join(img, 'og-default.jpg');
  await sharp(bg).composite([{ input: truck, left: 380, top: 5 }, { input: logo, left: 70, top: 64 }]).jpeg({ quality: 84, mozjpeg: true }).toFile(out);
  console.log(`og-default.jpg: ${kb(out)}`);
}
