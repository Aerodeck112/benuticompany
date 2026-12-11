// Benuti Company — procedural European tractor unit (4x2 cab-over) + 3-axle box semitrailer.
// Original geometry built from Three.js primitives; no external model.
// Axes: X runs from the cab front (x = 0) towards the trailer rear (+X), Y is up, ground at y = 0.
// The truck drives towards -X. Units are metres.
import * as THREE from 'three';
import { RoundedBoxGeometry } from 'three/examples/jsm/geometries/RoundedBoxGeometry.js';
import { OUTER, INNER, STROKE, COLORS } from '../../tools/brand.mjs';
import wordmarkSvg from '../../brand/logo/benuti-wordmark-line-dark.svg';

const EPS = 0.006;
const WHEEL_R = 0.52;

/* ---------- textures ---------- */
function symbolTexture(aniso) {
  const c = document.createElement('canvas');
  c.width = c.height = 512;
  const g = c.getContext('2d');
  g.scale(8, 8);
  g.translate(4, 0);
  g.lineWidth = STROKE;
  g.lineJoin = 'round';
  g.strokeStyle = '#ffffff';
  g.stroke(new Path2D(OUTER));
  g.stroke(new Path2D(INNER));
  const t = new THREE.CanvasTexture(c);
  t.colorSpace = THREE.SRGBColorSpace;
  t.anisotropy = aniso;
  return t;
}
function wordmarkTexture(aniso) {
  const vb = /viewBox="0 0 ([\d.]+) ([\d.]+)"/.exec(wordmarkSvg);
  const d = /<path[^>]* d="([^"]+)"/.exec(wordmarkSvg)[1];
  const w = +vb[1], h = +vb[2];
  const c = document.createElement('canvas');
  c.width = 2048;
  c.height = Math.round((2048 * h) / w);
  const g = c.getContext('2d');
  g.scale(2048 / w, 2048 / w);
  g.fillStyle = COLORS.petrol800;
  g.fill(new Path2D(d));
  const t = new THREE.CanvasTexture(c);
  t.colorSpace = THREE.SRGBColorSpace;
  t.anisotropy = aniso;
  return { texture: t, aspect: w / h };
}

/* ---------- small geometry helpers ---------- */
function roundRect(w, h, r) {
  const s = new THREE.Shape();
  const x = -w / 2, y = -h / 2;
  s.moveTo(x + r, y);
  s.lineTo(x + w - r, y); s.quadraticCurveTo(x + w, y, x + w, y + r);
  s.lineTo(x + w, y + h - r); s.quadraticCurveTo(x + w, y + h, x + w - r, y + h);
  s.lineTo(x + r, y + h); s.quadraticCurveTo(x, y + h, x, y + h - r);
  s.lineTo(x, y + r); s.quadraticCurveTo(x, y, x + r, y);
  return s;
}
// Extrude an XY side profile across the vehicle width (centred on z = 0).
function extrudeZ(shape, width, bevel = 0) {
  const geo = new THREE.ExtrudeGeometry(shape, {
    depth: width - 2 * bevel, bevelEnabled: bevel > 0, bevelSize: bevel, bevelThickness: bevel,
    bevelOffset: -bevel, bevelSegments: 3, curveSegments: 24,
  });
  geo.translate(0, 0, -(width - 2 * bevel) / 2);
  return geo;
}
// Mudguard: an arc band over a wheel (centre at origin of the XY plane).
function archBand(r, t, a0, a1, width) {
  const s = new THREE.Shape();
  s.absarc(0, 0, r + t, a0, a1, false);
  s.absarc(0, 0, r, a1, a0, true);
  return extrudeZ(s, width);
}

export function createTruck({ anisotropy = 4 } = {}) {
  const disposables = [];
  const track = (o) => { disposables.push(o); return o; };
  const M = (Cls, p) => track(new Cls(p));

  const mat = {
    paint: M(THREE.MeshPhysicalMaterial, { color: '#b01018', roughness: 0.45, metalness: 0.05, clearcoat: 0.3, clearcoatRoughness: 0.35, envMapIntensity: 0.22, specularIntensity: 0.6 }),
    plastic: M(THREE.MeshStandardMaterial, { color: '#15191c', roughness: 0.72, metalness: 0.1 }),
    gloss: M(THREE.MeshStandardMaterial, { color: '#0b0e10', roughness: 0.25, metalness: 0.4 }),
    chassis: M(THREE.MeshStandardMaterial, { color: '#20282d', roughness: 0.6, metalness: 0.35 }),
    alu: M(THREE.MeshStandardMaterial, { color: '#b8c0c4', roughness: 0.36, metalness: 0.9 }),
    rim: M(THREE.MeshStandardMaterial, { color: '#d3d8da', roughness: 0.32, metalness: 0.8, side: THREE.DoubleSide }),
    rimDark: M(THREE.MeshStandardMaterial, { color: '#0e1113', roughness: 0.8 }),
    tyre: M(THREE.MeshStandardMaterial, { color: '#101112', roughness: 0.9, side: THREE.DoubleSide }),
    glass: M(THREE.MeshPhysicalMaterial, { color: '#1c3944', roughness: 0.1, metalness: 0.55, clearcoat: 1, clearcoatRoughness: 0.04, envMapIntensity: 2.2 }),
    black: M(THREE.MeshStandardMaterial, { color: '#07090a', roughness: 0.9 }),
    lamp: M(THREE.MeshStandardMaterial, { color: '#e9edf0', roughness: 0.15, metalness: 0.6, emissive: '#fff3d6', emissiveIntensity: 0.55 }),
    drl: M(THREE.MeshStandardMaterial, { color: '#ffffff', emissive: '#ffffff', emissiveIntensity: 1.6 }),
    amber: M(THREE.MeshStandardMaterial, { color: COLORS.orange, emissive: COLORS.orange, emissiveIntensity: 0.5, roughness: 0.4 }),
    tail: M(THREE.MeshStandardMaterial, { color: '#b00d14', emissive: '#d0101a', emissiveIntensity: 0.5, roughness: 0.4 }),
    body: M(THREE.MeshStandardMaterial, { color: COLORS.warmWhite, roughness: 0.62, metalness: 0.02 }),
    seam: M(THREE.MeshStandardMaterial, { color: '#d6cfc2', roughness: 0.7 }),
    stripe: M(THREE.MeshStandardMaterial, { color: COLORS.orange, roughness: 0.5, emissive: COLORS.orange, emissiveIntensity: 0.12 }),
  };

  const group = new THREE.Group();
  const tractor = new THREE.Group();
  const trailer = new THREE.Group();
  group.add(tractor, trailer);
  const wheels = [];

  const add = (parent, geo, material, x = 0, y = 0, z = 0) => {
    const m = new THREE.Mesh(track(geo), material);
    m.position.set(x, y, z);
    m.castShadow = true;
    parent.add(m);
    return m;
  };
  // box given by min/max extents
  const box = (parent, material, x0, x1, y0, y1, z0, z1, r = 0) => {
    const w = x1 - x0, h = y1 - y0, d = z1 - z0;
    const geo = r > 0 ? new RoundedBoxGeometry(w, h, d, 3, Math.min(r, w / 2, h / 2, d / 2)) : new THREE.BoxGeometry(w, h, d);
    return add(parent, geo, material, (x0 + x1) / 2, (y0 + y1) / 2, (z0 + z1) / 2);
  };
  const both = (fn) => { fn(1); fn(-1); };

  /* ---------- wheels ---------- */
  const tyreGeo = (w) => {
    const h = w / 2;
    const pts = [[0.3, -h + 0.03], [0.43, -h], [0.495, -h + 0.03], [WHEEL_R, -h + 0.09], [WHEEL_R, h - 0.09], [0.495, h - 0.03], [0.43, h], [0.3, h - 0.03]]
      .map(([r, y]) => new THREE.Vector2(r, y));
    const g = new THREE.LatheGeometry(pts, 40);
    g.rotateX(Math.PI / 2);
    return g;
  };
  const rimGeo = (out, convex) => {
    const p = convex
      ? [[0, out + 0.07], [0.09, out + 0.07], [0.12, out + 0.01], [0.2, out - 0.035], [0.285, out - 0.03], [0.305, out]]
      : [[0, out - 0.03], [0.08, out - 0.03], [0.1, out - 0.13], [0.23, out - 0.15], [0.285, out - 0.03], [0.305, out]];
    const g = new THREE.LatheGeometry(p.map(([r, y]) => new THREE.Vector2(r, y)), 32);
    g.rotateX(Math.PI / 2);
    return g;
  };
  const makeWheel = (parent, x, z, side, kind) => {
    // kind: 'steer' (single, convex rim), 'drive' (dual, dished rim), 'trailer' (wide single, dished rim)
    const w = new THREE.Group();
    w.position.set(x, WHEEL_R, z);
    if (side < 0) w.rotation.y = Math.PI; // local +Z always points outboard
    const spin = new THREE.Group();
    w.add(spin);
    const width = kind === 'steer' ? 0.32 : kind === 'trailer' ? 0.39 : 0.3;
    if (kind === 'drive') {
      add(spin, tyreGeo(width), mat.tyre, 0, 0, 0.165);
      add(spin, tyreGeo(width), mat.tyre, 0, 0, -0.165);
    } else add(spin, tyreGeo(width), mat.tyre);
    const out = (kind === 'drive' ? 0.165 : 0) + width / 2 - 0.035;
    add(spin, rimGeo(out, kind === 'steer'), mat.rim);
    const barrel = new THREE.CylinderGeometry(0.3, 0.3, kind === 'drive' ? 0.6 : width * 0.9, 24, 1, true);
    barrel.rotateX(Math.PI / 2);
    add(spin, barrel, mat.rimDark);
    // hand holes + nuts: make the rotation readable
    const n = 10;
    for (let i = 0; i < n; i++) {
      const a = (i / n) * Math.PI * 2;
      const convex = kind === 'steer';
      const hole = new THREE.CircleGeometry(0.03, 12);
      const hr = convex ? 0.235 : 0.165;
      const hz = convex ? out - 0.03 : out - 0.139;
      const h = add(spin, hole, mat.rimDark, Math.cos(a) * hr, Math.sin(a) * hr, hz + 0.004);
      h.castShadow = false;
      const nut = new THREE.CylinderGeometry(0.014, 0.014, 0.03, 6);
      nut.rotateX(Math.PI / 2);
      const nr = convex ? 0.15 : 0.062;
      add(spin, nut, mat.alu, Math.cos(a + 0.3) * nr, Math.sin(a + 0.3) * nr, convex ? out + 0.0 : out - 0.02).castShadow = false;
    }
    parent.add(w);
    // rolling towards -X means counter-clockwise seen from +Z; mirrored wheels spin the other way locally
    wheels.push({ object: spin, radius: WHEEL_R, dir: side });
    return w;
  };

  /* ---------- tractor: cab ---------- */
  const cab = new THREE.Group(); // pivots at the rear lower edge for the brake-dive settle
  const CAB_PIVOT = new THREE.Vector3(2.3, 1.0, 0);
  cab.position.copy(CAB_PIVOT);
  tractor.add(cab);
  const cabInner = new THREE.Group();
  cabInner.position.copy(CAB_PIVOT).negate();
  cab.add(cabInner);

  const AX1 = 1.35, AX2 = 5.0;
  const ARCH = 0.68;
  const prof = new THREE.Shape();
  prof.moveTo(0.07, 0.42);
  prof.lineTo(0, 0.62);
  prof.lineTo(0, 2.15);
  prof.lineTo(0.17, 3.12);
  prof.quadraticCurveTo(0.21, 3.52, 0.62, 3.57);
  prof.lineTo(2.3, 3.62);
  prof.lineTo(2.3, 0.95);
  prof.lineTo(AX1 + 0.527, 0.95);
  prof.absarc(AX1, WHEEL_R, ARCH, Math.atan2(0.43, 0.527), Math.PI + Math.atan2(0.1, 0.673), false);
  prof.lineTo(0.07, 0.42);
  add(cabInner, extrudeZ(prof, 2.5, 0.06), mat.paint);
  // wheel tunnel lining so the arch reads dark
  box(cabInner, mat.black, 0.62, 2.1, 0.5, 1.26, -1.12, 1.12);

  // raked windscreen plane group
  const rake = Math.atan2(0.17, 0.97);
  const screen = new THREE.Group();
  screen.position.set(0, 2.15, 0);
  screen.rotation.z = -rake;
  cabInner.add(screen);
  const facing = (mesh) => { mesh.rotation.y = -Math.PI / 2; mesh.castShadow = false; return mesh; };
  facing(add(screen, new THREE.ShapeGeometry(roundRect(2.3, 0.9, 0.09)), mat.black, -EPS, 0.5, 0));
  facing(add(screen, new THREE.ShapeGeometry(roundRect(2.2, 0.8, 0.07)), mat.glass, -EPS * 2, 0.5, 0));
  both((s) => { // wipers
    const w = box(screen, mat.black, -0.03, -0.012, 0.1, 0.125, s * 0.25 - 0.42, s * 0.25 + 0.42);
    w.rotation.x = 0.16; w.castShadow = false;
  });
  // sun visor
  const visor = box(cabInner, mat.gloss, -0.2, 0.2, 3.1, 3.15, -1.17, 1.17, 0.02);
  visor.rotation.z = 0.12;
  // roof marker lamps
  for (const z of [-0.9, -0.3, 0.3, 0.9]) box(cabInner, mat.amber, 0.12, 0.17, 3.24, 3.275, z - 0.06, z + 0.06).castShadow = false;

  // front face
  facing(add(cabInner, new THREE.ShapeGeometry(roundRect(1.84, 0.74, 0.06)), mat.gloss, -EPS, 1.42, 0)); // grille panel
  for (let i = 0; i < 5; i++) box(cabInner, mat.chassis, -0.03, 0.0, 1.14 + i * 0.14, 1.18 + i * 0.14, -0.84, 0.84).castShadow = false;
  box(cabInner, mat.alu, -0.022, 0, 1.8, 1.825, -0.92, 0.92).castShadow = false; // trim above grille
  box(cabInner, mat.plastic, -0.05, 0.12, 0.4, 0.68, -1.26, 1.26, 0.04); // lower bumper
  box(cabInner, mat.black, -0.056, -0.04, 0.47, 0.61, -0.6, 0.6).castShadow = false; // air intake
  both((s) => {
    facing(add(cabInner, new THREE.ShapeGeometry(roundRect(0.46, 0.2, 0.05)), mat.gloss, -EPS, 0.86, s * 0.94));
    facing(add(cabInner, new THREE.ShapeGeometry(roundRect(0.4, 0.13, 0.04)), mat.lamp, -EPS * 2, 0.845, s * 0.94));
    facing(add(cabInner, new THREE.ShapeGeometry(roundRect(0.4, 0.025, 0.01)), mat.drl, -EPS * 2, 0.935, s * 0.94));
    box(cabInner, mat.lamp, -0.058, -0.04, 0.5, 0.58, s * 0.98 - 0.1, s * 0.98 + 0.1).castShadow = false; // fog lamp
  });

  // sides: windows, door seams, handles, steps, arch trim, mirrors
  const win = new THREE.Shape();
  win.moveTo(0.33, 2.27); win.lineTo(0.45, 3.02); win.quadraticCurveTo(0.47, 3.08, 0.54, 3.08);
  win.lineTo(1.26, 3.08); win.quadraticCurveTo(1.32, 3.08, 1.32, 3.02); win.lineTo(1.32, 2.27); win.lineTo(0.33, 2.27);
  const winGeo = track(new THREE.ShapeGeometry(win));
  const sideGlass = track(mat.glass.clone()); sideGlass.side = THREE.DoubleSide;
  const trimGeo = (() => {
    const s = new THREE.Shape();
    const a0 = Math.atan2(0.43, 0.527), a1 = Math.PI + Math.atan2(0.1, 0.673);
    s.absarc(AX1, WHEEL_R, ARCH + 0.06, a0, a1, false);
    s.absarc(AX1, WHEEL_R, ARCH - 0.005, a1, a0, true);
    return track(new THREE.ShapeGeometry(s, 24));
  })();
  const trimMat = track(mat.plastic.clone()); trimMat.side = THREE.DoubleSide;
  both((s) => {
    const z = s * (1.25 + EPS);
    const w = new THREE.Mesh(winGeo, sideGlass); w.position.z = z; cabInner.add(w);
    const t = new THREE.Mesh(trimGeo, trimMat); t.position.z = z; cabInner.add(t);
    const zs = s > 0 ? [1.25, 1.256] : [-1.256, -1.25];
    box(cabInner, mat.black, 1.43, 1.444, 1.2, 3.16, ...zs).castShadow = false;   // rear door seam
    box(cabInner, mat.black, 0.2, 0.214, 1.0, 2.2, ...zs).castShadow = false;      // front door seam
    box(cabInner, mat.black, 0.38, 1.444, 3.16, 3.172, ...zs).castShadow = false;  // top seam
    box(cabInner, mat.gloss, 1.22, 1.38, 2.08, 2.13, s > 0 ? 1.25 : -1.28, s > 0 ? 1.28 : -1.25).castShadow = false; // handle
    box(cabInner, mat.black, 0.26, 0.6, 0.56, 0.68, s > 0 ? 1.2 : -1.262, s > 0 ? 1.262 : -1.2).castShadow = false;  // steps
    box(cabInner, mat.black, 0.26, 0.6, 0.84, 0.95, s > 0 ? 1.2 : -1.262, s > 0 ? 1.262 : -1.2).castShadow = false;
    // side skirt behind the front wheel
    box(cabInner, mat.paint, 2.0, 2.3, 0.6, 0.97, s > 0 ? 1.19 : -1.25, s > 0 ? 1.25 : -1.19, 0.02);
    // cab side extender
    box(cabInner, mat.paint, 2.28, 2.7, 1.25, 3.6, s > 0 ? 1.2 : -1.245, s > 0 ? 1.245 : -1.2, 0.02);
    // mirrors
    box(cabInner, mat.plastic, 0.02, 0.07, 2.42, 2.46, s > 0 ? 1.22 : -1.52, s > 0 ? 1.52 : -1.22);
    box(cabInner, mat.plastic, 0.02, 0.07, 3.0, 3.04, s > 0 ? 1.22 : -1.52, s > 0 ? 1.52 : -1.22);
    box(cabInner, mat.plastic, -0.06, 0.08, 2.5, 3.08, s > 0 ? 1.46 : -1.7, s > 0 ? 1.7 : -1.46, 0.05);
    box(cabInner, mat.plastic, -0.05, 0.07, 2.2, 2.44, s > 0 ? 1.47 : -1.69, s > 0 ? 1.69 : -1.47, 0.05);
    // corner turn signal
    box(cabInner, mat.amber, 0.03, 0.16, 1.02, 1.08, s > 0 ? 1.24 : -1.262, s > 0 ? 1.262 : -1.24).castShadow = false;
  });

  // roof deflector
  const defl = new THREE.Shape();
  defl.moveTo(0.72, 3.55); defl.quadraticCurveTo(1.5, 3.86, 2.3, 3.97); defl.lineTo(2.3, 3.55); defl.lineTo(0.72, 3.55);
  add(cabInner, extrudeZ(defl, 2.3, 0.05), mat.paint);

  // brand decals on the cab
  const symTex = track(symbolTexture(anisotropy));
  const decalMat = M(THREE.MeshStandardMaterial, { map: symTex, transparent: true, roughness: 0.5, depthWrite: false, polygonOffset: true, polygonOffsetFactor: -4 });
  const symGeo = track(new THREE.PlaneGeometry(1, 1));
  const decal = (parent, size, x, y, z, ry) => {
    const m = new THREE.Mesh(symGeo, decalMat);
    m.scale.setScalar(size); m.position.set(x, y, z); m.rotation.y = ry; m.renderOrder = 2;
    parent.add(m); return m;
  };
  decal(cabInner, 0.64, 0.8, 1.72, 1.25 + EPS * 1.5, 0);
  decal(cabInner, 0.64, 0.8, 1.72, -1.25 - EPS * 1.5, Math.PI);
  decal(cabInner, 0.3, -EPS * 1.5, 1.985, 0, -Math.PI / 2);

  /* ---------- tractor: chassis ---------- */
  both((s) => box(tractor, mat.chassis, 0.7, 5.95, 0.74, 0.96, s * 0.43 - 0.05, s * 0.43 + 0.05));
  box(tractor, mat.chassis, 2.35, 5.9, 0.9, 0.98, -0.48, 0.48); // deck
  box(tractor, mat.black, 2.3, 2.42, 1.0, 3.3, -1.1, 1.1); // back-of-cab shadow wall (hoses etc.)
  // fuel tank (driver side) + battery / AdBlue box (far side)
  { const g = new THREE.CylinderGeometry(0.34, 0.34, 1.35, 28); g.rotateZ(Math.PI / 2); add(tractor, g, mat.alu, 3.2, 0.7, 0.9);
    for (const dx of [-0.42, 0.42]) { const b = new THREE.CylinderGeometry(0.348, 0.348, 0.05, 28); b.rotateZ(Math.PI / 2); add(tractor, b, mat.chassis, 3.2 + dx, 0.7, 0.9); } }
  box(tractor, mat.plastic, 2.6, 3.8, 0.42, 1.0, -1.22, -0.62, 0.04);
  // exhaust / air tanks hint
  { const g = new THREE.CylinderGeometry(0.11, 0.11, 0.9, 16); g.rotateZ(Math.PI / 2); add(tractor, g, mat.chassis, 4.0, 0.62, 0.0); }
  // fifth wheel
  const KING = 4.62;
  add(tractor, new THREE.CylinderGeometry(0.46, 0.5, 0.09, 28), mat.gloss, KING, 1.06, 0);
  box(tractor, mat.chassis, KING - 0.3, KING + 0.3, 0.96, 1.03, -0.5, 0.5);
  // axles
  for (const ax of [AX1, AX2]) { const g = new THREE.CylinderGeometry(0.07, 0.07, 2.0, 12); g.rotateX(Math.PI / 2); add(tractor, g, mat.chassis, ax, WHEEL_R, 0); }
  // rear mudguards + lights
  both((s) => {
    add(tractor, archBand(0.6, 0.035, 0.12, Math.PI - 0.12, 0.68), mat.plastic, AX2, WHEEL_R, s * 0.93);
    box(tractor, mat.tail, 5.93, 5.97, 0.78, 0.92, s * 0.75 - 0.16, s * 0.75 + 0.16).castShadow = false;
    makeWheel(tractor, AX1, s * 1.06, s, 'steer');
    makeWheel(tractor, AX2, s * 0.93, s, 'drive');
  });
  box(tractor, mat.chassis, 5.86, 5.95, 0.7, 0.96, -1.0, 1.0);

  /* ---------- trailer ---------- */
  const TX0 = 3.02, TLEN = 13.6, TX1 = TX0 + TLEN;
  const TY0 = 1.26, TY1 = 4.0, TW = 2.55, TZ = TW / 2;
  box(trailer, mat.body, TX0, TX1, TY0, TY1, -TZ, TZ, 0.035);
  box(trailer, mat.chassis, TX0 - 0.01, TX1 + 0.01, TY0 - 0.12, TY0 + 0.01, -TZ - 0.01, TZ + 0.01); // bottom rail
  box(trailer, mat.alu, TX0 - 0.008, TX1 + 0.008, TY1 - 0.07, TY1 + 0.006, -TZ - 0.008, TZ + 0.008); // top rail
  both((s) => {
    const zs = s > 0 ? [TZ, TZ + EPS] : [-TZ - EPS, -TZ];
    box(trailer, mat.stripe, TX0, TX1, TY0 + 0.06, TY0 + 0.15, ...zs).castShadow = false; // signal stripe
    for (let i = 1; i < 12; i++) box(trailer, mat.seam, TX0 + i * (TLEN / 12) - 0.007, TX0 + i * (TLEN / 12) + 0.007, TY0 + 0.15, TY1 - 0.07, s > 0 ? TZ : -TZ - 0.003, s > 0 ? TZ + 0.003 : -TZ).castShadow = false;
    box(trailer, mat.alu, TX0 - 0.012, TX0 + 0.07, TY0, TY1, s > 0 ? TZ - 0.06 : -TZ - 0.012, s > 0 ? TZ + 0.012 : -TZ + 0.06); // front corner post
    box(trailer, mat.alu, TX1 - 0.07, TX1 + 0.012, TY0, TY1, s > 0 ? TZ - 0.06 : -TZ - 0.012, s > 0 ? TZ + 0.012 : -TZ + 0.06); // rear corner post
    // side marker lamps
    for (let i = 0; i < 5; i++) box(trailer, mat.amber, TX0 + 1.4 + i * 2.7, TX0 + 1.5 + i * 2.7, TY0 - 0.08, TY0 - 0.04, s > 0 ? TZ : -TZ - 0.014, s > 0 ? TZ + 0.014 : -TZ).castShadow = false;
  });
  box(trailer, mat.stripe, TX0 - EPS, TX0, TY0 + 0.06, TY0 + 0.15, -TZ + 0.07, TZ - 0.07).castShadow = false;
  // rear doors
  box(trailer, mat.seam, TX1, TX1 + 0.004, TY0 + 0.02, TY1 - 0.08, -0.008, 0.008).castShadow = false;
  for (const z of [-0.85, -0.28, 0.28, 0.85]) { const g = new THREE.CylinderGeometry(0.018, 0.018, TY1 - TY0 - 0.1, 8); add(trailer, g, mat.alu, TX1 + 0.025, (TY0 + TY1) / 2, z); }
  // wordmark on both sides, front third
  const wm = wordmarkTexture(anisotropy); track(wm.texture);
  const wmMat = M(THREE.MeshStandardMaterial, { map: wm.texture, transparent: true, roughness: 0.6, depthWrite: false, polygonOffset: true, polygonOffsetFactor: -4 });
  const WM_H = 0.84, WM_W = WM_H * wm.aspect;
  const wmGeo = track(new THREE.PlaneGeometry(WM_W, WM_H));
  both((s) => {
    const m = new THREE.Mesh(wmGeo, wmMat);
    m.position.set(TX0 + 0.9 + WM_W / 2, 2.72, s * (TZ + EPS * 1.6));
    if (s < 0) m.rotation.y = Math.PI;
    m.renderOrder = 2;
    trailer.add(m);
  });
  // trailer frame
  both((s) => box(trailer, mat.chassis, TX0 + 0.9, TX1 - 0.1, 0.94, TY0 - 0.12, s * 0.5 - 0.06, s * 0.5 + 0.06));
  box(trailer, mat.chassis, KING - 0.5, KING + 0.5, 1.1, 1.15, -0.6, 0.6);
  const TAX = [KING + 6.35, KING + 7.66, KING + 8.97];
  for (const ax of TAX) {
    const g = new THREE.CylinderGeometry(0.075, 0.075, 2.0, 12); g.rotateX(Math.PI / 2); add(trailer, g, mat.chassis, ax, WHEEL_R, 0);
    both((s) => {
      add(trailer, archBand(0.6, 0.03, 0.2, Math.PI - 0.2, 0.44), mat.plastic, ax, WHEEL_R, s * 1.03);
      makeWheel(trailer, ax, s * 1.03, s, 'trailer');
    });
  }
  // landing legs
  const LEG = KING + 2.35;
  both((s) => {
    box(trailer, mat.chassis, LEG - 0.06, LEG + 0.06, 0.2, 1.14, s * 0.8 - 0.06, s * 0.8 + 0.06);
    box(trailer, mat.chassis, LEG - 0.14, LEG + 0.14, 0.14, 0.2, s * 0.8 - 0.12, s * 0.8 + 0.12);
  });
  box(trailer, mat.chassis, LEG - 0.03, LEG + 0.03, 0.62, 0.68, -0.8, 0.8);
  // side under-run guards + pallet box
  both((s) => {
    const z0 = s * 1.2 - 0.025, z1 = s * 1.2 + 0.025;
    box(trailer, mat.alu, LEG + 0.5, TAX[0] - 0.75, 0.52, 0.64, z0, z1);
    box(trailer, mat.alu, LEG + 0.5, TAX[0] - 0.75, 0.84, 0.96, z0, z1);
    for (const x of [LEG + 0.9, (LEG + TAX[0]) / 2 - 0.1, TAX[0] - 1.15]) box(trailer, mat.chassis, x - 0.03, x + 0.03, 0.5, 1.14, s * 1.16 - 0.02, s * 1.16 + 0.02);
  });
  box(trailer, mat.plastic, LEG + 1.0, LEG + 2.6, 0.5, 1.0, -1.05, 1.05, 0.03);
  // rear under-run bar and lamps
  box(trailer, mat.chassis, TX1 - 0.16, TX1 - 0.04, 0.48, 0.62, -1.22, 1.22);
  both((s) => {
    box(trailer, mat.chassis, TX1 - 0.14, TX1 - 0.06, 0.6, 1.14, s * 0.55 - 0.04, s * 0.55 + 0.04);
    box(trailer, mat.tail, TX1 - 0.03, TX1 + 0.015, 0.95, 1.1, s * 0.92 - 0.26, s * 0.92 + 0.26).castShadow = false;
  });
  box(trailer, mat.chassis, TX1 - 0.05, TX1, 0.9, 1.14, -1.24, 1.24);

  group.traverse((o) => { if (o.isMesh) o.receiveShadow = true; });

  return {
    group, tractor, trailer, cab, wheels,
    length: TX1,
    // roll all wheels for a travelled distance (metres, positive = forwards, i.e. towards -X)
    setRoll(distance) { for (const w of wheels) w.object.rotation.z = (distance / w.radius) * w.dir; },
    dispose() { for (const d of disposables) d.dispose(); },
  };
}
