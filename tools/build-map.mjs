// Hartă ilustrativă a Europei cu Italia evidențiată (Natural Earth, domeniu public, prin pachetul world-atlas).
import fs from 'fs';
import path from 'path';
import { createRequire } from 'module';
const require = createRequire(import.meta.url);
const { feature } = require('topojson-client');
const { geoConicConformal, geoPath } = await import('d3-geo');
const root = path.resolve(path.dirname(new URL(import.meta.url).pathname), '..');
const topo = JSON.parse(fs.readFileSync(path.join(root, 'node_modules/world-atlas/countries-110m.json'), 'utf8'));
const all = feature(topo, topo.objects.countries).features;
const W = 720, H = 640;
const projection = geoConicConformal().parallels([40, 56]).rotate([-13, 0]).center([0, 48.5]).scale(1180).translate([W / 2 - 20, H / 2 + 10]).clipExtent([[0, 0], [W, H]]).precision(0.4);
const p = geoPath(projection);
const round = (d) => d.replace(/-?\d+\.\d+/g, (n) => Math.round(+n));
let others = '', italy = '';
for (const f of all) {
  const d = p(f);
  if (!d) continue;
  if (f.properties.name === 'Italy') italy = round(d); else others += round(d);
}
const [ix, iy] = projection([12.6, 42.6]);
const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${W} ${H}">
<path fill="#12343F" stroke="#071D26" stroke-width="1.2" stroke-linejoin="round" d="${others}"/>
<path fill="#FF6A13" stroke="#071D26" stroke-width="1.2" stroke-linejoin="round" d="${italy}"/>
<circle cx="${ix.toFixed(0)}" cy="${iy.toFixed(0)}" r="26" fill="none" stroke="#F3EEE4" stroke-width="1.5" stroke-dasharray="5 6"/>
</svg>`;
fs.writeFileSync(path.join(root, 'public/assets/img/map-europe.svg'), svg);
console.log('map', (svg.length / 1024).toFixed(1), 'KB');
