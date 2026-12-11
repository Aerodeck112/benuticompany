// Benuti Company — comportamentul paginilor publice. Formularele funcționează și fără acest fișier.
const doc = document.documentElement;
doc.classList.replace('no-js', 'js');
const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];

/* Meniul mobil */
const toggle = $('[data-nav-toggle]');
const nav = $('#nav');
if (toggle && nav) {
  const label = $('.vh', toggle);
  const set = (open) => {
    nav.classList.toggle('is-open', open);
    toggle.setAttribute('aria-expanded', String(open));
    label.textContent = open ? label.dataset.close : label.dataset.open;
  };
  toggle.addEventListener('click', () => set(toggle.getAttribute('aria-expanded') !== 'true'));
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') { set(false); toggle.focus(); }
  });
}

/* Bara „Sună / Cere ofertă”: se retrage cât timp un formular sau subsolul este pe ecran. */
const bar = $('[data-bar]');
if (bar && 'IntersectionObserver' in window) {
  const visible = new Set();
  const io = new IntersectionObserver((entries) => {
    entries.forEach((en) => (en.isIntersecting ? visible.add(en.target) : visible.delete(en.target)));
    bar.classList.toggle('is-hidden', visible.size > 0);
  }, { rootMargin: '0px 0px -60px 0px' });
  $$('form.qform, .foot__base').forEach((el) => io.observe(el));
  document.addEventListener('focusin', (e) => {
    if (e.target.matches('input, select, textarea')) bar.classList.add('is-hidden');
  });
}

/* Formularul de ofertă în doi pași */
const STORE = 'benuti-quote-v1';
const SKIP = new Set(['_token', 'website']);
const phoneOk = (v) => /^\+?\d{7,15}$/.test(v.replace(/[\s().\/-]/g, ''));
const emailOk = (v) => /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v);

function quoteForm(form) {
  const msg = JSON.parse(form.dataset.messages || '{}');
  const steps = $$('[data-step]', form);
  const progress = $('[data-progress]', form);
  const el = (n) => form.elements[n];
  const serverErrors = form.hasAttribute('data-has-errors');
  let current = 1;

  // Valorile se păstrează în sessionStorage (numai în browser) până la trimitere.
  const save = () => {
    const data = {};
    new FormData(form).forEach((v, k) => { if (!SKIP.has(k)) data[k] = v; });
    data.date_flexible = el('date_flexible').checked ? '1' : '';
    data._step = current;
    try { sessionStorage.setItem(STORE, JSON.stringify(data)); } catch { /* stocare indisponibilă */ }
  };
  const restore = () => {
    let data = null;
    try { data = JSON.parse(sessionStorage.getItem(STORE) || 'null'); } catch { /* ignorat */ }
    if (!data) return 1;
    Object.entries(data).forEach(([k, v]) => {
      const f = el(k);
      if (!f || k.startsWith('_')) return;
      if (f instanceof RadioNodeList) { [...f].forEach((r) => { r.checked = r.value === v; }); }
      else if (f.type === 'checkbox') f.checked = v === '1';
      else f.value = v;
    });
    return data._step === 2 ? 2 : 1;
  };

  const setError = (name, text) => {
    const box = $(`[data-err-for="${name}"]`, form);
    const field = el(name);
    if (!box || !field) return;
    box.textContent = text || '';
    box.hidden = !text;
    if (text) field.setAttribute('aria-invalid', 'true'); else field.removeAttribute('aria-invalid');
  };

  const rules = {
    load_country: () => (el('load_country').value ? '' : msg.load_country),
    unload_country: () => (el('unload_country').value ? '' : msg.unload_country),
    load_city: () => (el('load_city').value.trim().length >= 2 ? '' : msg.load_city),
    unload_city: () => (el('unload_city').value.trim().length >= 2 ? '' : msg.unload_city),
    load_date: () => {
      const v = el('load_date').value;
      if (!v) return el('date_flexible').checked ? '' : msg.date_or_flex;
      return v < new Date().toLocaleDateString('sv-SE') ? msg.date_past : '';
    },
    cargo: () => (el('cargo').value.trim().length >= 3 ? '' : msg.cargo),
    weight: () => { const v = el('weight').value.trim().replace(',', '.'); return !v || (Number(v) > 0) ? '' : msg.weight; },
    pieces: () => { const v = el('pieces').value.trim(); return !v || (/^\d+$/.test(v) && Number(v) > 0) ? '' : msg.pieces; },
    contact_name: () => (el('contact_name').value.trim().length >= 2 ? '' : msg.contact_name),
    phone: () => {
      const p = el('phone').value.trim(), m = el('email').value.trim();
      if (!p && !m) return msg.contact_one;
      return p && !phoneOk(p) ? msg.phone : '';
    },
    email: () => { const m = el('email').value.trim(); return m && !emailOk(m) ? msg.email : ''; },
  };
  const byStep = { 1: ['load_country', 'load_city', 'unload_country', 'unload_city', 'load_date', 'cargo', 'weight', 'pieces'], 2: ['contact_name', 'phone', 'email'] };

  const validate = (step) => {
    let first = null;
    byStep[step].forEach((n) => {
      const text = rules[n]();
      setError(n, text);
      if (text && !first) first = el(n);
    });
    if (first) first.focus();
    return !first;
  };

  const summary = $('[data-summary]', form);
  const optText = (s) => (s.value ? s.options[s.selectedIndex].text : '');
  const show = (n, focus) => {
    current = n;
    steps.forEach((s) => s.classList.toggle('is-current', Number(s.dataset.step) === n));
    $$('[data-progress-step]', form).forEach((li) => {
      const i = Number(li.dataset.progressStep);
      if (i === n) li.setAttribute('aria-current', 'step'); else li.removeAttribute('aria-current');
      li.classList.toggle('is-done', i < n);
    });
    progress.setAttribute('aria-label', form.dataset.stepLabel.replace('{n}', n));
    if (n === 2 && summary) {
      const a = [optText(el('load_country')), el('load_city').value.trim()].filter(Boolean).join(', ');
      const b = [optText(el('unload_country')), el('unload_city').value.trim()].filter(Boolean).join(', ');
      summary.textContent = `${a} → ${b}`;
      summary.hidden = !(a && b);
    }
    if (focus) {
      const legend = $('legend', steps[n - 1]);
      legend.tabIndex = -1;
      legend.focus({ preventScroll: true });
      form.scrollIntoView({ block: 'start', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
    }
    save();
  };

  // Italia: vizitatorul alege sensul; nimic nu este presupus.
  const italy = $('[data-italy]', form);
  if (italy) {
    $$('[data-italy-role]', form).forEach((r) => r.addEventListener('change', () => {
      const side = r.value === 'load' ? 'load_country' : 'unload_country';
      const other = r.value === 'load' ? 'unload_country' : 'load_country';
      el(side).value = 'IT';
      if (el(other).value === 'IT') el(other).value = '';
      setError(side, '');
      save();
    }));
  }

  $$('[data-wizard-only]', form).forEach((n) => { n.hidden = false; });
  form.classList.add('is-wizard');
  const start = serverErrors ? Number(form.dataset.start) : restore();
  if (!serverErrors && new URLSearchParams(location.search).has('italia') && italy) italy.hidden = false;
  show(start === 2 ? 2 : 1, false);
  if (serverErrors) { const alert = $('[data-form-alert]', form); if (alert) alert.focus(); }

  $('[data-next]', form).addEventListener('click', () => { if (validate(1)) show(2, true); });
  $('[data-back]', form).addEventListener('click', () => show(1, true));
  form.addEventListener('input', (e) => { if (e.target.name && rules[e.target.name] && e.target.getAttribute('aria-invalid')) setError(e.target.name, rules[e.target.name]()); save(); });
  form.addEventListener('change', save);
  el('date_flexible').addEventListener('change', () => setError('load_date', rules.load_date()));

  let sending = false;
  form.addEventListener('submit', (e) => {
    if (sending) { e.preventDefault(); return; }
    if (current === 1) { e.preventDefault(); if (validate(1)) show(2, true); return; }
    if (!validate(1)) { e.preventDefault(); show(1, true); validate(1); return; }
    if (!validate(2)) { e.preventDefault(); return; }
    sending = true;
    const btn = $('[data-submit]', form);
    btn.setAttribute('aria-disabled', 'true');
    btn.dataset.label = btn.textContent;
    btn.textContent = form.dataset.sending;
  });
  // La revenirea din istoric butonul redevine utilizabil (același jeton: serverul nu creează o a doua cerere).
  addEventListener('pageshow', (e) => {
    if (!e.persisted) return;
    sending = false;
    const btn = $('[data-submit]', form);
    btn.removeAttribute('aria-disabled');
    if (btn.dataset.label) btn.textContent = btn.dataset.label;
  });
}
$$('[data-quote-form]').forEach(quoteForm);

/* Formularul scurt de contact: protecție la dublu click. */
$$('[data-simple-form]').forEach((form) => {
  let sending = false;
  const alert = $('[data-form-alert]', form);
  if (alert) alert.focus();
  form.addEventListener('submit', (e) => {
    if (sending) { e.preventDefault(); return; }
    sending = true;
    const btn = $('[data-submit]', form);
    btn.setAttribute('aria-disabled', 'true');
    btn.textContent = form.dataset.sending;
  });
  addEventListener('pageshow', (e) => { if (e.persisted) sending = false; });
});

/* După o trimitere reușită, valorile păstrate local se șterg. */
if ($('[data-sent]')) {
  try { sessionStorage.removeItem(STORE); } catch { /* ignorat */ }
}

/* Harta: se încarcă numai la cerere. */
$$('[data-map]').forEach((box) => {
  const btn = $('[data-map-load]', box);
  btn.hidden = false;
  btn.addEventListener('click', () => {
    const frame = document.createElement('iframe');
    frame.src = box.dataset.map;
    frame.title = btn.textContent;
    frame.loading = 'lazy';
    frame.referrerPolicy = 'no-referrer';
    btn.replaceWith(frame);
  });
});

/* Scena 3D: îmbunătățire progresivă peste poster. */
const stage = $('[data-hero-stage]');
if (stage) {
  const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const conn = navigator.connection || {};
  const weak = conn.saveData || /(^|-)2g$/.test(conn.effectiveType || '') || (navigator.deviceMemory && navigator.deviceMemory < 4) || (navigator.hardwareConcurrency && navigator.hardwareConcurrency < 4);
  const webgl = () => {
    // Fără accelerare grafică reală (redare software) rămâne posterul.
    try {
      const c = document.createElement('canvas'), o = { failIfMajorPerformanceCaveat: true };
      const gl = c.getContext('webgl2', o) || c.getContext('webgl', o);
      if (!gl) return false;
      const info = gl.getExtension('WEBGL_debug_renderer_info');
      const name = info ? String(gl.getParameter(info.UNMASKED_RENDERER_WEBGL)) : '';
      gl.getExtension('WEBGL_lose_context')?.loseContext();
      return !/swiftshader|llvmpipe|softpipe|software/i.test(name);
    } catch { return false; }
  };
  if (!reduced && !weak && webgl()) {
    const load = () => import(stage.dataset.scene)
      .then((m) => m.mount(stage, { canvas: $('[data-hero-canvas]', stage) }))
      .catch(() => { /* posterul rămâne afișat */ });
    const idle = () => ('requestIdleCallback' in window ? requestIdleCallback(load, { timeout: 1200 }) : setTimeout(load, 200));
    if (document.readyState === 'complete') idle(); else addEventListener('load', idle, { once: true });
  }
}
