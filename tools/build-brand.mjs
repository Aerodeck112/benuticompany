// Generates the identity kit (brand/) and the copies used by the site (public/assets/brand/).
import fs from 'fs';
import path from 'path';
import { createRequire } from 'module';
import { COLORS as C, symbolGroup, BOUNDS } from './brand.mjs';
const require = createRequire(import.meta.url);
const opentype = require('opentype.js');
const sharp = require('sharp');
const root = path.resolve(path.dirname(new URL(import.meta.url).pathname), '..');
const font = (w) => opentype.loadSync(path.join(root, `node_modules/@fontsource/barlow-condensed/files/barlow-condensed-latin-${w}-normal.woff`));
const f700 = font(700), f500 = font(500);

function textPath(f, text, size, x, baseline, tracking = 0) {
  let cx = x, d = '';
  const scale = size / f.unitsPerEm;
  const glyphs = f.stringToGlyphs(text);
  glyphs.forEach((g, i) => {
    d += g.getPath(cx, baseline, size).toPathData(2);
    let adv = g.advanceWidth * scale;
    if (glyphs[i + 1]) adv += f.getKerningValue(g, glyphs[i + 1]) * scale;
    cx += adv + tracking;
  });
  return { d, width: cx - tracking - x };
}
const svg = (w, h, body, title) => `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${w} ${h}" width="${w}" height="${h}" role="img" aria-label="${title}"><title>${title}</title>${body}</svg>\n`;

// Symbol alone, cropped to a square with a little clear space.
function symbol(outer, inner, bg) {
  const body = (bg ? `<rect width="64" height="64" fill="${bg}"/>` : '') + `<g transform="translate(4 0)">${symbolGroup(outer, inner)}</g>`;
  return svg(64, 64, body, 'Benuti Company');
}
// Horizontal lockup: symbol + BENUTI / COMPANY in two lines.
function lockup(outer, inner, textColor, bg) {
  const H = 64, sx = -BOUNDS.x;
  const big = textPath(f700, 'BENUTI', 46, 0, 0);
  const smallProbe = textPath(f500, 'COMPANY', 17, 0, 0);
  const tracking = (big.width - smallProbe.width) / 6;
  const tx = BOUNDS.w + 14;
  const t1 = textPath(f700, 'BENUTI', 46, tx, 39.5);
  const t2 = textPath(f500, 'COMPANY', 17, tx + 0.6, 59.3, tracking - 0.2);
  const W = Math.ceil(tx + big.width + 1);
  const body = (bg ? `<rect x="-16" y="-16" width="${W + 32}" height="${H + 32}" fill="${bg}"/>` : '')
    + `<g transform="translate(${sx} 0)">${symbolGroup(outer, inner)}</g><path fill="${textColor}" d="${t1.d}${t2.d}"/>`;
  return bg ? `<svg xmlns="http://www.w3.org/2000/svg" viewBox="-16 -16 ${W + 32} ${H + 32}" width="${W + 32}" height="${H + 32}" role="img" aria-label="Benuti Company"><title>Benuti Company</title>${body}</svg>\n`
            : svg(W, H, body, 'Benuti Company');
}
// Single-line wordmark (trailer side, e-mail footers).
function wordline(color) {
  const a = textPath(f700, 'BENUTI', 40, 0, 34);
  const b = textPath(f500, 'COMPANY', 40, a.width + 11, 34, 1.2);
  return svg(Math.ceil(a.width + 11 + b.width + 1), 40, `<path fill="${color}" d="${a.d}${b.d}"/>`, 'Benuti Company');
}
// Editable source: live strokes + live text (needs Barlow Condensed installed).
function source() {
  return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 260 64" width="520" height="128">
  <!-- Sursă editabilă. Simbolul: două trasee cu contur (stroke) de 5.6 unități pe o grilă de 64.
       Textul este live și cere fontul Barlow Condensed (OFL), livrat în brand/fonts. -->
  <g id="simbol" transform="translate(${-BOUNDS.x} 0)" fill="none" stroke-width="5.6" stroke-linejoin="round">
    <path id="traseu-exterior" d="${symbolGroup('', '').match(/d="([^"]+)"/)[1]}" stroke="${C.petrol800}"/>
    <path id="traseu-interior" d="${symbolGroup('', '').match(/d="([^"]+)"/g)[1].slice(3, -1)}" stroke="${C.orange}"/>
  </g>
  <text id="benuti" x="59.6" y="39.5" font-family="'Barlow Condensed'" font-weight="700" font-size="46" fill="${C.petrol800}">BENUTI</text>
  <text id="company" x="60.2" y="59.3" font-family="'Barlow Condensed'" font-weight="500" font-size="17" letter-spacing="7.6" fill="${C.petrol800}">COMPANY</text>
</svg>\n`;
}

const out = {
  'benuti-symbol-on-light.svg': symbol(C.petrol800, C.orange),
  'benuti-symbol-on-dark.svg': symbol(C.warmWhite, C.orange),
  'benuti-symbol-mono-black.svg': symbol('#000000', '#000000'),
  'benuti-symbol-mono-white.svg': symbol('#FFFFFF', '#FFFFFF'),
  'benuti-logo-on-light.svg': lockup(C.petrol800, C.orange, C.petrol800),
  'benuti-logo-on-dark.svg': lockup(C.warmWhite, C.orange, C.warmWhite),
  'benuti-logo-mono-black.svg': lockup('#000000', '#000000', '#000000'),
  'benuti-logo-mono-white.svg': lockup('#FFFFFF', '#FFFFFF', '#FFFFFF'),
  'benuti-wordmark-line-dark.svg': wordline(C.petrol800),
  'benuti-wordmark-line-white.svg': wordline('#FFFFFF'),
  'benuti-logo-source-editable.svg': source(),
  'favicon.svg': `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="12" fill="${C.petrol800}"/><g transform="translate(4.5 5.6) scale(.825)"><g transform="translate(4 0)">${symbolGroup(C.warmWhite, C.orange)}</g></g></svg>\n`,
};
const kit = path.join(root, 'brand/logo'), pub = path.join(root, 'public/assets/brand');
fs.mkdirSync(kit, { recursive: true }); fs.mkdirSync(pub, { recursive: true });
for (const [name, data] of Object.entries(out)) fs.writeFileSync(path.join(kit, name), data);
for (const n of ['benuti-symbol-on-light.svg', 'benuti-symbol-on-dark.svg', 'benuti-logo-on-light.svg', 'benuti-logo-on-dark.svg', 'benuti-logo-mono-black.svg', 'benuti-wordmark-line-white.svg', 'benuti-wordmark-line-dark.svg', 'favicon.svg'])
  fs.copyFileSync(path.join(kit, n), path.join(pub, n));

// Raster derivatives.
const png = (src, size, dest, opts = {}) => sharp(Buffer.from(src), { density: 600 }).resize(size, size, { fit: 'contain', background: { r: 0, g: 0, b: 0, alpha: 0 }, ...opts }).png().toFile(dest);
await png(out['favicon.svg'], 32, path.join(pub, 'favicon-32.png'));
await png(out['favicon.svg'], 48, path.join(pub, 'favicon-48.png'));
await png(out['favicon.svg'].replace('rx="12"', 'rx="0"'), 180, path.join(pub, 'apple-touch-icon.png'));
await png(out['favicon.svg'], 192, path.join(pub, 'icon-192.png'));
await png(out['favicon.svg'], 512, path.join(pub, 'icon-512.png'));
await sharp(Buffer.from(out['benuti-logo-on-light.svg']), { density: 400 }).resize({ height: 128 }).png().toFile(path.join(pub, 'benuti-logo-email.png'));
await sharp(Buffer.from(out['benuti-logo-on-light.svg']), { density: 600 }).resize({ width: 1600 }).png().toFile(path.join(kit, 'benuti-logo-on-light.png'));
await sharp(Buffer.from(out['benuti-logo-on-dark.svg']), { density: 600 }).resize({ width: 1600 }).png().toFile(path.join(kit, 'benuti-logo-on-dark.png'));
// favicon.ico (PNG-in-ICO, 32px + 48px)
{
  const imgs = [fs.readFileSync(path.join(pub, 'favicon-32.png')), fs.readFileSync(path.join(pub, 'favicon-48.png'))];
  const sizes = [32, 48];
  const head = Buffer.alloc(6 + 16 * imgs.length); head.writeUInt16LE(0, 0); head.writeUInt16LE(1, 2); head.writeUInt16LE(imgs.length, 4);
  let off = head.length;
  imgs.forEach((b, i) => { const p = 6 + 16 * i; head.writeUInt8(sizes[i], p); head.writeUInt8(sizes[i], p + 1); head.writeUInt16LE(1, p + 4); head.writeUInt16LE(32, p + 6); head.writeUInt32LE(b.length, p + 8); head.writeUInt32LE(off, p + 12); off += b.length; });
  fs.writeFileSync(path.join(root, 'public/favicon.ico'), Buffer.concat([head, ...imgs]));
}
// Fonts for the kit + licences.
const fdir = path.join(root, 'brand/fonts'); fs.mkdirSync(fdir, { recursive: true });
fs.copyFileSync(path.join(root, 'node_modules/@fontsource/barlow/LICENSE'), path.join(fdir, 'OFL-Barlow.txt'));
fs.copyFileSync(path.join(root, 'node_modules/@fontsource/barlow-condensed/LICENSE'), path.join(fdir, 'OFL-Barlow-Condensed.txt'));
console.log('brand kit written:', Object.keys(out).length, 'svg files');
