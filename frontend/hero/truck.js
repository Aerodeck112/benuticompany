// Benuti Company — procedural European tractor unit (4x2 cab-over) + extendable 3-axle semi low-loader
// carrying stacked steel lattice girders, modelled after the company's own photo of such a transport.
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
    frame: M(THREE.MeshStandardMaterial, { color: '#b3131b', roughness: 0.5, metalness: 0.15 }),
    yellow: M(THREE.MeshStandardMaterial, { color: '#f0b400', roughness: 0.55, emissive: '#f0b400', emissiveIntensity: 0.1 }),
    aluBox: M(THREE.MeshStandardMaterial, { color: '#c9cfd2', roughness: 0.5, metalness: 0.55 }),
    wood: M(THREE.MeshStandardMaterial, { color: '#a8834f', roughness: 0.85 }),
    deck: M(THREE.MeshStandardMaterial, { color: '#3a2f26', roughness: 0.9 }),
    steel: M(THREE.MeshStandardMaterial, { color: '#2b2f33', roughness: 0.6, metalness: 0.45 }),
    strap: M(THREE.MeshStandardMaterial, { color: '#e0181f', roughness: 0.6 }),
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
  const makeWheel = (parent, x, z, side, kind, scale = 1) => {
    // kind: 'steer' (single, convex rim), 'drive' (dual, dished rim), 'trailer' (wide single, dished rim)
    const w = new THREE.Group();
    w.position.set(x, WHEEL_R * scale, z);
    w.scale.setScalar(scale);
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
    wheels.push({ object: spin, radius: WHEEL_R * scale, dir: side });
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
  box(cabInner, mat.paint, -0.05, 0.12, 0.4, 0.68, -1.26, 1.26, 0.04); // lower bumper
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

  // roof: amber beacons and a dark air-intake strip, as on the photographed unit
  both((s) => {
    add(cabInner, new THREE.CylinderGeometry(0.07, 0.08, 0.13, 16), mat.amber, 1.0, 3.66, s * 0.85);
    box(cabInner, mat.plastic, 1.55, 2.25, 3.2, 3.5, s > 0 ? 1.25 : -1.262, s > 0 ? 1.262 : -1.25).castShadow = false;
  });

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
  both((s) => box(tractor, mat.paint, 2.32, 4.28, 0.44, 1.0, s > 0 ? 1.2 : -1.25, s > 0 ? 1.25 : -1.2, 0.03)); // side skirts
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

  /* ---------- trailer: extendable semi low-loader ---------- */
  const TW = 2.55, TZ = TW / 2;
  const NX0 = 3.15, NX1 = 6.55;          // gooseneck
  const NY = 1.55;                       // gooseneck deck height
  const DY = 0.98;                       // low deck height
  const AX0 = 6.55, AX1E = 9.5;          // front deck section
  const BX0 = 11.3, TX1 = 16.62;         // rear deck section (after the telescopic beam)
  const TR = 0.77;                       // small low-loader wheels
  const TWR = WHEEL_R * TR;

  // chevron plate texture (red / white)
  const chevTex = (() => {
    const c = document.createElement('canvas'); c.width = 128; c.height = 64;
    const g = c.getContext('2d'); g.fillStyle = '#f4f4f4'; g.fillRect(0, 0, 128, 64);
    g.fillStyle = '#d0121a';
    for (let i = -2; i < 6; i++) { g.beginPath(); g.moveTo(i * 32, 64); g.lineTo(i * 32 + 16, 64); g.lineTo(i * 32 + 48, 0); g.lineTo(i * 32 + 32, 0); g.fill(); }
    const t = track(new THREE.CanvasTexture(c)); t.colorSpace = THREE.SRGBColorSpace; return t;
  })();
  const chevMat = M(THREE.MeshStandardMaterial, { map: chevTex, roughness: 0.6 });

  // gooseneck
  box(trailer, mat.frame, NX0, NX1, NY - 0.3, NY - 0.04, -TZ, TZ, 0.02);
  box(trailer, mat.deck, NX0 + 0.02, NX1, NY - 0.04, NY, -TZ + 0.02, TZ - 0.02);
  box(trailer, mat.chassis, KING - 0.5, KING + 0.5, 1.1, NY - 0.3, -0.6, 0.6); // kingpin plate
  both((s) => {
    const zs = s > 0 ? [TZ, TZ + EPS] : [-TZ - EPS, -TZ];
    box(trailer, mat.yellow, NX0, NX1, NY - 0.1, NY - 0.04, ...zs).castShadow = false;
    // neck: beams dropping from the gooseneck to the low deck
    const n = new THREE.Shape();
    n.moveTo(NX1 - 0.9, NY - 0.04); n.lineTo(NX1, NY - 0.04); n.lineTo(NX1 + 0.55, DY); n.lineTo(NX1 + 0.55, DY - 0.34); n.lineTo(NX1 - 0.1, DY - 0.34); n.lineTo(NX1 - 0.9, NY - 0.3);
    add(trailer, extrudeZ(n, 0.16), mat.frame, 0, 0, s * (TZ - 0.08));
  });
  // aluminium tool box on the gooseneck, carrying the wordmark
  const BXA = NX0 + 0.08, BXB = NX0 + 2.12, BYB = NY + 0.58;
  box(trailer, mat.aluBox, BXA, BXB, NY, BYB, -TZ + 0.03, TZ - 0.03, 0.025);
  box(trailer, mat.chassis, BXA - 0.01, BXB + 0.01, BYB - 0.05, BYB - 0.035, -TZ + 0.02, TZ - 0.02).castShadow = false; // lid seam
  const wm = wordmarkTexture(anisotropy); track(wm.texture);
  const wmMat = M(THREE.MeshStandardMaterial, { map: wm.texture, transparent: true, roughness: 0.6, depthWrite: false, polygonOffset: true, polygonOffsetFactor: -4 });
  const WM_H = 0.27, WM_W = WM_H * wm.aspect;
  const wmGeo = track(new THREE.PlaneGeometry(WM_W, WM_H));
  both((s) => {
    const m = new THREE.Mesh(wmGeo, wmMat);
    m.position.set((BXA + BXB) / 2, NY + 0.27, s * (TZ - 0.03 + EPS * 1.6));
    if (s < 0) m.rotation.y = Math.PI;
    m.renderOrder = 2;
    trailer.add(m);
  });
  // timber headboard posts behind the box
  both((s) => box(trailer, mat.wood, BXB + 0.12, BXB + 0.3, NY, NY + 1.05, s * 0.75 - 0.09, s * 0.75 + 0.09));

  // low deck sections and the telescopic centre beam between them
  const deckSection = (x0, x1) => {
    box(trailer, mat.frame, x0, x1, DY - 0.16, DY - 0.03, -TZ, TZ, 0.015);
    box(trailer, mat.deck, x0 + 0.02, x1 - 0.02, DY - 0.03, DY, -TZ + 0.03, TZ - 0.03);
    both((s) => {
      const zs = s > 0 ? [TZ, TZ + EPS] : [-TZ - EPS, -TZ];
      box(trailer, mat.yellow, x0, x1, DY - 0.085, DY - 0.035, ...zs).castShadow = false;
      for (let x = x0 + 0.5; x < x1 - 0.2; x += 1.3) box(trailer, mat.amber, x, x + 0.09, DY - 0.15, DY - 0.11, s > 0 ? TZ : -TZ - 0.012, s > 0 ? TZ + 0.012 : -TZ).castShadow = false;
    });
  };
  deckSection(AX0 + 0.5, AX1E);
  deckSection(BX0, TX1);
  both((s) => box(trailer, mat.frame, AX0 + 0.5, AX1E, DY - 0.36, DY - 0.16, s * (TZ - 0.09) - 0.08, s * (TZ - 0.09) + 0.08)); // outer beams, front section
  box(trailer, mat.frame, AX0 + 0.3, TX1 - 0.3, DY - 0.5, DY - 0.16, -0.42, 0.42, 0.02);   // centre spine
  box(trailer, mat.chassis, AX1E - 0.4, BX0 + 0.4, DY - 0.44, DY - 0.2, -0.36, 0.36);    // inner telescopic beam
  both((s) => {
    const zs = s > 0 ? [0.42, 0.42 + EPS] : [-0.42 - EPS, -0.42];
    box(trailer, mat.yellow, AX1E, BX0, DY - 0.26, DY - 0.21, ...zs).castShadow = false;
    // chevron plates at the ends of the front section and at the rear
    for (const [x, y] of [[AX1E - 0.3, DY - 0.42], [TX1 - 0.32, DY - 0.42]]) {
      const pl = add(trailer, new THREE.BoxGeometry(0.28, 0.24, 0.02), chevMat, x + 0.14, y + 0.02, s * (TZ - 0.011));
      pl.castShadow = false;
    }
  });
  // landing legs under the neck
  const LEG = AX0 + 0.95;
  both((s) => {
    box(trailer, mat.chassis, LEG - 0.05, LEG + 0.05, 0.16, DY - 0.16, s * 0.72 - 0.05, s * 0.72 + 0.05);
    box(trailer, mat.chassis, LEG - 0.12, LEG + 0.12, 0.12, 0.16, s * 0.72 - 0.1, s * 0.72 + 0.1);
  });
  // axles
  const TAX = [13.1, 14.4, 15.7];
  for (const ax of TAX) {
    const g = new THREE.CylinderGeometry(0.065, 0.065, 2.0, 12); g.rotateX(Math.PI / 2); add(trailer, g, mat.chassis, ax, TWR, 0);
    both((s) => makeWheel(trailer, ax, s * 1.06, s, 'trailer', TR));
  }
  // rear cross member and lamps
  box(trailer, mat.frame, TX1 - 0.1, TX1, DY - 0.5, DY - 0.03, -TZ, TZ);
  both((s) => {
    box(trailer, mat.tail, TX1 - 0.01, TX1 + 0.02, DY - 0.42, DY - 0.28, s * 0.95 - 0.24, s * 0.95 + 0.24).castShadow = false;
    box(trailer, mat.plastic, TAX[2] + 0.5, TAX[2] + 0.53, 0.22, DY - 0.16, s * 1.06 - 0.2, s * 1.06 + 0.2); // mud flap
  });

  /* ---------- load: stacked steel lattice girders ---------- */
  const LX0 = BXB + 0.42, LX1 = TX1 - 0.25, LLEN = LX1 - LX0;
  const LY0 = NY + 0.14, LAYERS = 7, LH = 0.085, LGAP = 0.028, LZ = 1.12;
  const LTOP = LY0 + LAYERS * (LH + LGAP) - LGAP;
  // zig-zag web of a lattice girder, drawn once and tiled along the load
  const webTex = (() => {
    const c = document.createElement('canvas'); c.width = 64; c.height = 64;
    const g = c.getContext('2d'); g.clearRect(0, 0, 64, 64);
    g.strokeStyle = '#555c62'; g.lineWidth = 9; g.lineCap = 'round';
    g.beginPath(); g.moveTo(-2, 62); g.lineTo(32, 2); g.lineTo(66, 62); g.stroke();
    const t = track(new THREE.CanvasTexture(c)); t.colorSpace = THREE.SRGBColorSpace;
    t.wrapS = THREE.RepeatWrapping; t.repeat.set(Math.round(LLEN / 0.2), 1); t.anisotropy = anisotropy; return t;
  })();
  const webMat = M(THREE.MeshStandardMaterial, { map: webTex, alphaTest: 0.4, side: THREE.DoubleSide, roughness: 0.6, metalness: 0.5 });
  const gridTex = (() => {
    const c = document.createElement('canvas'); c.width = 64; c.height = 64;
    const g = c.getContext('2d'); g.clearRect(0, 0, 64, 64);
    g.fillStyle = '#555c62'; g.fillRect(0, 0, 64, 12); g.fillRect(0, 0, 7, 64);
    const t = track(new THREE.CanvasTexture(c)); t.colorSpace = THREE.SRGBColorSpace;
    t.wrapS = t.wrapT = THREE.RepeatWrapping; t.repeat.set(Math.round(LLEN / 0.6), 14); t.anisotropy = anisotropy; return t;
  })();
  const gridMat = M(THREE.MeshStandardMaterial, { map: gridTex, alphaTest: 0.4, side: THREE.DoubleSide, roughness: 0.6, metalness: 0.5 });
  const webGeo = track(new THREE.PlaneGeometry(LLEN, LH));
  const topGeo = track(new THREE.PlaneGeometry(LLEN, LZ * 2));
  const chordGeo = track(new THREE.BoxGeometry(LLEN, 0.022, 0.022));
  const endGeo = track(new THREE.PlaneGeometry(LZ * 2, LH));
  const endTex = track(webTex.clone()); endTex.repeat.set(12, 1); endTex.needsUpdate = true;
  const endMat = M(THREE.MeshStandardMaterial, { map: endTex, alphaTest: 0.4, side: THREE.DoubleSide, roughness: 0.6, metalness: 0.5 });
  const LXC = (LX0 + LX1) / 2;
  // dark core so the stack reads as dense steel rather than as wireframe
  box(trailer, mat.steel, LX0 + 0.05, LX1 - 0.05, LY0 + 0.01, LY0 + LAYERS * (LH + LGAP) - LGAP - 0.012, -LZ + 0.07, LZ - 0.07);
  for (let i = 0; i < LAYERS; i++) {
    const y0 = LY0 + i * (LH + LGAP), yc = y0 + LH / 2;
    for (const z of [-LZ, -LZ * 0.5, 0, LZ * 0.5, LZ]) {
      const w = new THREE.Mesh(webGeo, webMat); w.position.set(LXC, yc, z); w.castShadow = true; trailer.add(w);
      for (const y of [y0, y0 + LH]) { const c = new THREE.Mesh(chordGeo, mat.steel); c.position.set(LXC, y, z); c.castShadow = true; trailer.add(c); }
    }
    const top = new THREE.Mesh(topGeo, gridMat); top.rotation.x = -Math.PI / 2; top.position.set(LXC, y0 + LH + 0.012, 0); top.castShadow = true; trailer.add(top);
    for (const x of [LX0, LX1]) { const e = new THREE.Mesh(endGeo, endMat); e.rotation.y = Math.PI / 2; e.position.set(x, yc, 0); trailer.add(e); }
    // timber spacers between layers
    if (i > 0) for (let x = LX0 + 0.6; x < LX1; x += 2.35) box(trailer, mat.wood, x - 0.05, x + 0.05, y0 - LGAP, y0, -LZ - 0.04, LZ + 0.04);
  }
  // bearers on the gooseneck and trestles on the low deck carry the stack level
  for (const x of [LX0 + 0.35, NX1 - 0.25]) box(trailer, mat.wood, x - 0.07, x + 0.07, NY, LY0, -LZ - 0.03, LZ + 0.03);
  for (const x of [AX0 + 1.5, AX1E - 0.45, BX0 + 0.55, TAX[1] - 0.1, TX1 - 0.75]) {
    both((s) => box(trailer, mat.frame, x - 0.05, x + 0.05, DY, LY0 - 0.1, s * 0.8 - 0.05, s * 0.8 + 0.05));
    box(trailer, mat.frame, x - 0.06, x + 0.06, LY0 - 0.2, LY0 - 0.1, -LZ, LZ);
    box(trailer, mat.wood, x - 0.07, x + 0.07, LY0 - 0.1, LY0, -LZ - 0.03, LZ + 0.03);
  }
  // red lashing straps over the stack
  const strap = (x, yBottom) => {
    box(trailer, mat.strap, x - 0.03, x + 0.03, LTOP + 0.012, LTOP + 0.022, -LZ - 0.03, LZ + 0.03).castShadow = false;
    both((s) => {
      const z = s * (LZ + 0.03), zb = s * (TZ - 0.02), h = LTOP + 0.02 - yBottom;
      const len = Math.hypot(h, zb - z);
      const m = add(trailer, new THREE.BoxGeometry(0.06, len, 0.01), mat.strap, x, (LTOP + 0.02 + yBottom) / 2, (z + zb) / 2);
      m.rotation.x = Math.atan2(zb - z, -h) + Math.PI; m.castShadow = false;
    });
  };
  for (const x of [LX0 + 0.9, NX1 - 0.6]) strap(x, NY - 0.04);
  for (const x of [AX0 + 2.1, AX1E - 0.9, BX0 + 1.1, TAX[0] + 0.4, TAX[2] - 0.3, TX1 - 0.55]) strap(x, DY - 0.05);

  group.traverse((o) => { if (o.isMesh) o.receiveShadow = true; });

  return {
    group, tractor, trailer, cab, wheels,
    length: TX1,
    // roll all wheels for a travelled distance (metres, positive = forwards, i.e. towards -X)
    setRoll(distance) { for (const w of wheels) w.object.rotation.z = (distance / w.radius) * w.dir; },
    dispose() { for (const d of disposables) d.dispose(); },
  };
}
