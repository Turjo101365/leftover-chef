/**
 * The plated-dish picture for a recipe composed in the browser.
 *
 * A port of App\Support\DishArtwork, for the same reason as the rest of this
 * folder: there is no server to draw it. The same title gives the same picture
 * as on the laptop.
 */
const WIDTH = 800;
const HEIGHT = 600;

// [ground, plate rim, food body, food shade, garnish A, garnish B]
const PALETTES = {
  spice: ["#f5efe4", "#fcf9f3", "#c98432", "#a66722", "#e0b96a", "#7d4a2a"],
  tomato: ["#f4ece7", "#fbf7f4", "#c0533a", "#9c3f2c", "#e8a06a", "#5c7f4e"],
  golden: ["#f6f2e6", "#fdfbf5", "#dcb45f", "#bf9540", "#f0dca4", "#8a6a34"],
  meat: ["#f2ece8", "#faf7f5", "#8f5637", "#6f402a", "#c98432", "#5c7f4e"],
};

function crc32(text) {
  let crc = 0xffffffff;
  for (const byte of new TextEncoder().encode(text)) {
    crc ^= byte;
    for (let bit = 0; bit < 8; bit++) crc = (crc >>> 1) ^ (crc & 1 ? 0xedb88320 : 0);
  }
  return (crc ^ 0xffffffff) >>> 0;
}

/** Deterministic 0..1 generator (xorshift), so the picture is stable per title. */
function generator(seed) {
  let state = seed || 0x9e3779b9;
  return () => {
    state = (state ^ (state << 13)) >>> 0;
    state = (state ^ (state >>> 17)) >>> 0;
    state = (state ^ (state << 5)) >>> 0;
    return state / 0xffffffff;
  };
}

// Composed dishes have no categories or diet tags, so the title decides.
function paletteFor(title, rand) {
  const has = (...words) => words.some((word) => title.includes(word));
  if (has("curry", "tikka", "tagine")) return PALETTES.spice;
  if (has("tomato", "shakshuka", "pizza")) return PALETTES.tomato;
  if (has("rice", "katsu", "pasta")) return PALETTES.golden;
  return rand() > 0.5 ? PALETTES.meat : PALETTES.golden;
}

const n = (value) => value.toFixed(1);
const point = ([x, y]) => `${n(x)} ${n(y)}`;

/** A closed organic shape: a jittered circle joined with a Catmull-Rom spline. */
function blob(cx, cy, radius, points, jitter, rand) {
  const at = Array.from({ length: points }, (_, i) => {
    const angle = (i / points) * 2 * Math.PI;
    const r = radius * (1 - jitter + rand() * jitter * 2);
    return [cx + Math.cos(angle) * r, cy + Math.sin(angle) * r];
  });

  let path = `M${point(at[0])}`;
  for (let i = 0; i < points; i++) {
    const [p0, p1, p2, p3] = [-1, 0, 1, 2].map((step) => at[(i + step + points) % points]);
    const c1 = [p1[0] + (p2[0] - p0[0]) / 6, p1[1] + (p2[1] - p0[1]) / 6];
    const c2 = [p2[0] - (p3[0] - p1[0]) / 6, p2[1] - (p3[1] - p1[1]) / 6];
    path += `C${point(c1)} ${point(c2)} ${point(p2)}`;
  }
  return `${path}Z`;
}

/** Small ellipses and leaf shapes scattered within a radius. */
function garnish(cx, cy, radius, count, colours, rand, scale = 1) {
  let shapes = "";

  for (let i = 0; i < count; i++) {
    const angle = rand() * 2 * Math.PI;
    const distance = Math.sqrt(rand()) * radius;
    const x = cx + Math.cos(angle) * distance;
    const y = cy + Math.sin(angle) * distance;
    const colour = colours[Math.floor(rand() * colours.length)] ?? colours[0];
    const size = (5 + rand() * 9) * scale;
    const turn = `transform="rotate(${n(rand() * 360)} ${n(x)} ${n(y)})" opacity="0.92"/>`;

    shapes +=
      rand() > 0.45
        ? `<ellipse cx="${n(x)}" cy="${n(y)}" rx="${n(size)}" ry="${n(size * 0.55)}" fill="${colour}" ${turn}`
        : `<path d="M${n(x - size)} ${n(y)} Q${n(x)} ${n(y - size * 0.85)} ${n(x + size)} ${n(y)} ` +
          `Q${n(x)} ${n(y + size * 0.85)} ${n(x - size)} ${n(y)} Z" fill="${colour}" ${turn}`;
  }

  return shapes;
}

export function dishSvg(title) {
  const key = title.trim().toLowerCase();
  const rand = generator(crc32(key));
  const [ground, plate, body, shade, garnishA, garnishB] = paletteFor(key, rand);
  const cx = WIDTH / 2;
  const cy = HEIGHT / 2;
  const full = `width="${WIDTH}" height="${HEIGHT}"`;
  const circle = (r, rest) => `<circle cx="${cx}" cy="${cy}" r="${r}" ${rest}/>`;

  return [
    `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${WIDTH} ${HEIGHT}" ${full}>`,
    `<defs><radialGradient id="wash" cx="30%" cy="20%" r="85%">`,
    `<stop offset="0%" stop-color="#ffffff" stop-opacity="0.85"/>`,
    `<stop offset="60%" stop-color="${ground}" stop-opacity="0"/>`,
    `<stop offset="100%" stop-color="${body}" stop-opacity="0.16"/></radialGradient></defs>`,
    `<rect ${full} fill="${ground}"/><rect ${full} fill="url(#wash)"/>`,
    `<ellipse cx="${cx}" cy="${cy + 14}" rx="212" ry="206" fill="rgba(16,24,32,0.10)"/>`,
    circle(208, `fill="${plate}"`),
    circle(208, `fill="none" stroke="rgba(16,24,32,0.10)" stroke-width="2"`),
    circle(176, `fill="none" stroke="rgba(16,24,32,0.06)" stroke-width="1.5"`),
    `<path d="${blob(cx, cy + 6, 128, 10, 0.16, rand)}" fill="${shade}"/>`,
    `<path d="${blob(cx, cy - 4, 124, 10, 0.18, rand)}" fill="${body}"/>`,
    `<path d="${blob(cx - 14, cy - 16, 74, 9, 0.22, rand)}" fill="rgba(255,255,255,0.14)"/>`,
    garnish(cx, cy, 118, 11, [garnishA, garnishB], rand),
    garnish(cx, cy, 190, 4, [garnishA], rand, 0.5),
    `</svg>`,
  ].join("");
}

export const dishPicture = (title) => `data:image/svg+xml,${encodeURIComponent(dishSvg(title))}`;
