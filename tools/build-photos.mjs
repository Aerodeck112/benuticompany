// Pregătește fotografiile firmei (brand/foto-originale) pentru site: WebP la 1280 și 640 px.
import fs from 'fs'; import path from 'path'; import { fileURLToPath } from 'url'; import sharp from 'sharp';
const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const src = path.join(root, 'brand/foto-originale'), out = path.join(root, 'public/assets/img/work');
fs.mkdirSync(out, { recursive: true });
const meta = {};
for (const f of fs.readdirSync(src).filter((x) => /\.(jpe?g|png)$/i.test(x)).sort()) {
  const name = path.parse(f).name;
  for (const w of [1280, 640]) {
    const info = await sharp(path.join(src, f)).rotate().resize({ width: w === 1280 ? 1100 : w, withoutEnlargement: true }).webp({ quality: 62, effort: 6 }).toFile(path.join(out, `${name}-${w}.webp`));
    if (w === 1280) meta[name] = [info.width, info.height];
    console.log(`${name}-${w}.webp ${(info.size / 1024).toFixed(0)} KB ${info.width}x${info.height}`);
  }
}
fs.writeFileSync(path.join(root, 'app/content/photos.php'), "<?php\n// Generat de tools/build-photos.mjs: dimensiunile fotografiilor (lățime, înălțime la 1280 px).\nreturn " + JSON.stringify(meta).replace(/\{/g, '[').replace(/\}/g, ']').replace(/":/g, "' => ").replace(/"/g, "'") + ";\n");
