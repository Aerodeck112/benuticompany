// Reconstruiește resursele compilate livrate în public/assets:
//   scena 3D (hero-scene.js), harta ilustrativă și fișierele de identitate.
// Posterele eroului se regenerează separat cu `npm run poster` (necesită Chromium prin Playwright).
import { spawnSync } from 'child_process';
import path from 'path';
import { fileURLToPath } from 'url';
import { buildHero } from './build-hero.mjs';

const dir = path.dirname(fileURLToPath(import.meta.url));
await buildHero();
for (const script of ['build-map.mjs', 'build-brand.mjs']) {
  const r = spawnSync(process.execPath, [path.join(dir, script)], { stdio: 'inherit' });
  if (r.status !== 0) process.exit(r.status ?? 1);
}
