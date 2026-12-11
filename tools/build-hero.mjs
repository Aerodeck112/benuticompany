// Bundles the hero 3D scene (Three.js, tree-shaken) into public/assets/js/hero-scene.js.
import path from 'path';
import fs from 'fs';
import zlib from 'zlib';
import { fileURLToPath } from 'url';
import { build } from 'esbuild';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');

export async function buildHero({ quiet = false } = {}) {
  const outfile = path.join(root, 'public/assets/js/hero-scene.js');
  await build({
    entryPoints: [path.join(root, 'frontend/hero/scene.js')],
    outfile,
    bundle: true,
    format: 'esm',
    minify: true,
    target: 'es2020',
    treeShaking: true,
    legalComments: 'none',
    loader: { '.svg': 'text' },
    banner: { js: '/*! Benuti Company hero scene. Includes three.js (MIT, © three.js authors). */' },
  });
  const raw = fs.statSync(outfile).size;
  const gzip = zlib.gzipSync(fs.readFileSync(outfile), { level: 9 }).length;
  if (!quiet) console.log(`hero-scene.js: ${(raw / 1024).toFixed(1)} KB raw, ${(gzip / 1024).toFixed(1)} KB gzip`);
  return { outfile, raw, gzip };
}

if (process.argv[1] && path.resolve(process.argv[1]) === fileURLToPath(import.meta.url)) await buildHero();
