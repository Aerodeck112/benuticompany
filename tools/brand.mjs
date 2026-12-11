// Benuti Company — brand constants and symbol geometry (single source of truth).
// The symbol is "the road drawn in the letter B": two parallel open traces.
export const COLORS = {
  petrol900: '#071D26',
  petrol800: '#0A2530',
  petrol700: '#12343F',
  petrol500: '#3F5F6A',
  warmWhite: '#F3EEE4',
  paper: '#FBF8F2',
  orange: '#FF6A13',
  orangeInk: '#B54708',
  truckRed: '#C4161C',
};
export const STROKE = 5.6;
const OFFSET = 9.2;
function trace(off) {
  const L = 8 + off, T = 7 + off, B = 57 - off;
  const r1 = 12 - off, r2 = 13 - off;
  const cx1 = 33, cx2 = 35;
  const yU = T + 2 * r1, yL = B - 2 * r2;
  const n = (v) => +v.toFixed(2);
  let d = `M${n(L)} 57V${n(T)}H${cx1}A${n(r1)} ${n(r1)} 0 0 1 ${cx1} ${n(yU)}`;
  d += off === 0 ? `H${cx2}` : `A${n(off)} ${n(off)} 0 0 0 ${cx2} ${n(yL)}`;
  d += `A${n(r2)} ${n(r2)} 0 0 1 ${cx2} ${n(B)}H27`;
  return d;
}
export const OUTER = trace(0);
export const INNER = trace(OFFSET);
// Tight bounds of the drawn symbol inside the 64x64 grid.
export const BOUNDS = { x: 5.2, y: 4.2, w: 45.6, h: 55.6 };
export function symbolGroup(outerColor, innerColor) {
  return `<g fill="none" stroke-width="${STROKE}" stroke-linejoin="round"><path d="${OUTER}" stroke="${outerColor}"/><path d="${INNER}" stroke="${innerColor}"/></g>`;
}
