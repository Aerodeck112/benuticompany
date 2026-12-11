// Panou Benuti Company — îmbunătățiri mici; toate operațiunile funcționează și fără JavaScript.
const toggle = document.querySelector('[data-side-toggle]');
const nav = document.getElementById('side-nav');
if (toggle && nav) {
  toggle.addEventListener('click', () => {
    const open = nav.classList.toggle('is-open');
    toggle.setAttribute('aria-expanded', String(open));
  });
}
document.querySelectorAll('[data-confirm]').forEach((btn) => {
  btn.addEventListener('click', (e) => { if (!window.confirm(btn.dataset.confirm)) e.preventDefault(); });
});
// Formularul de solicitare manuală: afișează secțiunea potrivită tipului ales.
const form = document.querySelector('[data-request-form]');
const type = form && form.querySelector('[data-type]');
if (type) {
  const sync = () => form.querySelectorAll('[data-for]').forEach((s) => { s.hidden = s.dataset.for !== type.value; });
  type.addEventListener('change', sync);
  sync();
}
// Un singur click pe butoanele de trimitere.
document.querySelectorAll('form').forEach((f) => {
  f.addEventListener('submit', (e) => {
    if (e.defaultPrevented) return;
    if (f.dataset.sent) { e.preventDefault(); return; }
    f.dataset.sent = '1';
    setTimeout(() => { delete f.dataset.sent; }, 8000);
  });
});
