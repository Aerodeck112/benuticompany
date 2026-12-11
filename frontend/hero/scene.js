// Benuti Company — hero scene. mount(stageEl, opts) → handle | null.
// Transparent canvas: the page background shows through; only truck + ground patch + shadow are drawn.
import * as THREE from 'three';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';
import { createTruck } from './truck.js';

const lerp = (a, b, t) => a + (b - a) * t;
const clamp01 = (v) => Math.min(1, Math.max(0, v));
const smooth = (t) => t * t * (3 - 2 * t);
const DEG = Math.PI / 180;

// Camera presets: [rest, fully scrolled] for the mobile (4:3) and desktop (3:2) stage.
// az = angle from the truck's forward axis towards the driver's side, el = elevation, d = distance.
const PRESET = {
  mobile: [
    { az: 27, el: 6, d: 21.5, tx: 5.6, ty: 1.7, fov: 24 },
    { az: 52, el: 8, d: 30, tx: 8.3, ty: 1.4, fov: 24 },
  ],
  desktop: [
    { az: 32, el: 5.5, d: 14.6, tx: 3.9, ty: 1.9, fov: 24 },
    { az: 60, el: 7.5, d: 27.5, tx: 7.7, ty: 1.5, fov: 24 },
  ],
};
// Pure function of stage aspect ratio and scroll progress (0..1).
export function framing(aspect, progress = 0) {
  const k = clamp01((aspect - 4 / 3) / (1.5 - 4 / 3));
  const p = smooth(clamp01(progress));
  const mix = (key) => lerp(lerp(PRESET.mobile[0][key], PRESET.mobile[1][key], p), lerp(PRESET.desktop[0][key], PRESET.desktop[1][key], p), k);
  const az = mix('az') * DEG, el = mix('el') * DEG;
  // keep the horizontal field stable on stages narrower than 4:3
  const d = mix('d') * Math.max(1, (4 / 3) / aspect);
  const target = new THREE.Vector3(mix('tx'), mix('ty'), 0);
  const position = new THREE.Vector3(-Math.cos(az) * Math.cos(el), Math.sin(el), Math.sin(az) * Math.cos(el)).multiplyScalar(d).add(target);
  return { position, target, fov: mix('fov') };
}

function radialTexture(stops) {
  const c = document.createElement('canvas');
  c.width = c.height = 256;
  const g = c.getContext('2d');
  const grad = g.createRadialGradient(128, 128, 0, 128, 128, 128);
  for (const [o, col] of stops) grad.addColorStop(o, col);
  g.fillStyle = grad;
  g.fillRect(0, 0, 256, 256);
  return new THREE.CanvasTexture(c);
}

const INTRO_DISTANCE = 3.4; // metres rolled during the intro
const INTRO_TIME = 1.5;     // seconds
const SETTLE_TIME = 0.9;

export function mount(stage, opts = {}) {
  const canvas = opts.canvas || stage.querySelector('[data-hero-canvas]') || stage.querySelector('canvas');
  if (!canvas) return null;
  let renderer;
  try {
    renderer = new THREE.WebGLRenderer({ canvas, alpha: true, antialias: true, powerPreference: 'high-performance', premultipliedAlpha: true });
  } catch (e) {
    return null;
  }
  if (!renderer.getContext()) return null;

  renderer.setClearColor(0x000000, 0);
  renderer.outputColorSpace = THREE.SRGBColorSpace;
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.12;
  renderer.shadowMap.enabled = true;
  renderer.shadowMap.type = THREE.PCFSoftShadowMap;

  const scene = new THREE.Scene();
  const pmrem = new THREE.PMREMGenerator(renderer);
  const room = new RoomEnvironment();
  const envTarget = pmrem.fromScene(room, 0.04);
  scene.environment = envTarget.texture;
  scene.environmentIntensity = 0.55;
  room.traverse?.((o) => { o.geometry?.dispose(); o.material?.dispose(); });
  pmrem.dispose();

  const truck = createTruck({ anisotropy: Math.min(8, renderer.capabilities.getMaxAnisotropy()) });
  scene.add(truck.group);

  // key (casts the shadow), cool rim from behind, soft fill
  const key = new THREE.DirectionalLight(0xfff1e0, 2.2);
  key.position.set(-5, 11, 11);
  key.target.position.set(7, 0, 0);
  key.castShadow = true;
  key.shadow.mapSize.set(2048, 2048);
  Object.assign(key.shadow.camera, { left: -13, right: 13, top: 8, bottom: -8, near: 1, far: 40 });
  key.shadow.bias = -0.0004;
  key.shadow.normalBias = 0.03;
  key.shadow.radius = 5;
  const rim = new THREE.DirectionalLight(0x9fd4e6, 1.9);
  rim.position.set(18, 7, -10);
  rim.target.position.set(5, 2, 0);
  const front = new THREE.DirectionalLight(0xffffff, 0.75);
  front.position.set(-14, 4, 2);
  front.target.position.set(0, 2, 0);
  const fill = new THREE.HemisphereLight(0xcfe6ee, 0x0a2530, 0.4);
  scene.add(key, key.target, rim, rim.target, front, front.target, fill);

  // ground: a faint lit patch of road that fades to transparent (so the shadow can read on a dark page)
  const patchAlpha = radialTexture([[0, '#d0d0d0'], [0.4, '#8a8a8a'], [0.75, '#1e1e1e'], [0.97, '#000000'], [1, '#000000']]);
  const patchMat = new THREE.MeshLambertMaterial({ color: 0x1f4a58, alphaMap: patchAlpha, transparent: true, depthWrite: false });
  const patch = new THREE.Mesh(new THREE.PlaneGeometry(27, 9), patchMat);
  patch.rotation.x = -Math.PI / 2;
  patch.position.set(8.2, 0, 0.2);
  patch.receiveShadow = true;
  patch.renderOrder = -2;
  const blobTex = radialTexture([[0, 'rgba(0,0,0,0.85)'], [0.55, 'rgba(0,0,0,0.6)'], [1, 'rgba(0,0,0,0)']]);
  const blobMat = new THREE.MeshBasicMaterial({ map: blobTex, transparent: true, depthWrite: false, toneMapped: false });
  const blob = new THREE.Mesh(new THREE.PlaneGeometry(19.5, 3.6), blobMat);
  blob.rotation.x = -Math.PI / 2;
  blob.position.set(8.3, 0.004, 0);
  blob.renderOrder = -1;
  scene.add(patch);
  truck.group.add(blob); // contact shadow travels with the truck

  const camera = new THREE.PerspectiveCamera(24, 1.5, 1, 120);

  /* ---------- state ---------- */
  const reduced = !!opts.reducedMotion;
  const isStatic = !!opts.static;
  const maxDelay = opts.introMaxDelay ?? 3500;
  let runIntro = !isStatic && !reduced && opts.intro !== false && performance.now() <= maxDelay;
  let introT = 0, introDone = !runIntro; // intro clock advances by capped frame deltas, starting after the first drawn frame
  let progress = 0, progressTarget = 0;
  let width = 0, height = 0;
  let onScreen = true, raf = 0, last = 0, firstFrame = false, lost = false, disposed = false, dirty = true;

  const readScroll = () => {
    if (isStatic) return 0;
    const span = Math.max(1, window.innerHeight * 0.6);
    return clamp01(window.scrollY / span);
  };

  function applyPose() {
    let offset = 0, pitch = 0, heave = 0;
    if (!introDone) {
      const t = introT;
      const u = clamp01(t / INTRO_TIME);
      offset = INTRO_DISTANCE * Math.pow(1 - u, 3); // ease-out cubic: decelerates to a stop
      // brake dive while stopping, then a damped settle
      const s = t - INTRO_TIME * 0.72;
      if (s > 0) {
        const env = Math.exp(-s * 4.2) * Math.min(1, s * 9);
        pitch = 0.016 * env * Math.cos(s * 8.5);
        heave = -0.012 * env * Math.cos(s * 8.5);
      }
      if (t >= INTRO_TIME + SETTLE_TIME) { introDone = true; offset = 0; pitch = 0; heave = 0; }
    }
    truck.group.position.x = offset;
    truck.setRoll(-offset);
    truck.cab.rotation.z = pitch;
    truck.tractor.position.y = heave;
    const f = framing(width / height, progress);
    camera.fov = f.fov;
    camera.aspect = width / height;
    camera.position.copy(f.position);
    camera.lookAt(f.target);
    camera.updateProjectionMatrix();
  }

  function frame(now) {
    raf = 0;
    if (disposed || lost) return;
    const dt = Math.min(0.05, (now - last) / 1000 || 0.016);
    last = now;
    if (!introDone && firstFrame) introT += dt;
    const delta = progressTarget - progress;
    if (Math.abs(delta) > 0.0004) { progress += delta * (1 - Math.exp(-dt * 7)); dirty = true; }
    else if (progress !== progressTarget) { progress = progressTarget; dirty = true; }
    if (!introDone) dirty = true;
    if (dirty) {
      applyPose();
      renderer.render(scene, camera);
      dirty = false;
      if (!firstFrame) {
        firstFrame = true;
        stage.classList.add('is-live');
        opts.onReady?.();
      }
    }
    if (!introDone || progress !== progressTarget) schedule();
  }
  function schedule() {
    if (raf || disposed || lost || !onScreen || document.hidden) return;
    last = performance.now();
    raf = requestAnimationFrame(frame);
  }
  const invalidate = () => { dirty = true; schedule(); };

  function resize() {
    const r = stage.getBoundingClientRect();
    const w = Math.max(1, Math.round(r.width)), h = Math.max(1, Math.round(r.height));
    if (w === width && h === height) return;
    width = w; height = h;
    const cap = opts.pixelRatio ?? Math.min(window.devicePixelRatio || 1, w < 640 ? 1.5 : 2);
    renderer.setPixelRatio(cap);
    renderer.setSize(w, h, false);
    invalidate();
  }

  const onScroll = () => { const t = readScroll(); if (t !== progressTarget) { progressTarget = t; schedule(); } };
  const onVisibility = () => { if (!document.hidden) invalidate(); };
  const onLost = (e) => { e.preventDefault(); lost = true; cancelAnimationFrame(raf); raf = 0; stage.classList.remove('is-live'); opts.onLost?.(); };
  const onRestored = () => { lost = false; introDone = true; firstFrame = false; invalidate(); };

  const ro = new ResizeObserver(resize);
  ro.observe(stage);
  const io = new IntersectionObserver((entries) => {
    onScreen = entries[entries.length - 1].isIntersecting;
    if (onScreen) invalidate();
    else if (raf) { cancelAnimationFrame(raf); raf = 0; }
  }, { rootMargin: '80px' });
  io.observe(stage);
  if (!isStatic) window.addEventListener('scroll', onScroll, { passive: true });
  document.addEventListener('visibilitychange', onVisibility);
  canvas.addEventListener('webglcontextlost', onLost);
  canvas.addEventListener('webglcontextrestored', onRestored);

  progress = progressTarget = readScroll();
  if (progress > 0.02) { runIntro = false; introDone = true; } // page restored mid-scroll: no intro
  resize();
  schedule();

  return {
    get intro() { return runIntro; },
    get atRest() { return introDone && progress === progressTarget; },
    get offset() { return truck.group.position.x; },
    invalidate,
    dispose() {
      disposed = true;
      cancelAnimationFrame(raf);
      ro.disconnect(); io.disconnect();
      window.removeEventListener('scroll', onScroll);
      document.removeEventListener('visibilitychange', onVisibility);
      canvas.removeEventListener('webglcontextlost', onLost);
      canvas.removeEventListener('webglcontextrestored', onRestored);
      stage.classList.remove('is-live');
      truck.dispose();
      patch.geometry.dispose(); patchMat.dispose(); patchAlpha.dispose();
      blob.geometry.dispose(); blobMat.dispose(); blobTex.dispose();
      envTarget.dispose();
      renderer.dispose();
    },
  };
}
