/** Applique la couleur d'un client en surchargeant les variables CSS du thème (clair et sombre). */

type Rgb = [number, number, number];
type Hsl = [number, number, number];

const DARK_TEXT: Hsl = [215, 25, 12];
const SIDEBAR: Hsl = [215, 25, 12];
const WHITE: Hsl = [0, 0, 100];
const STYLE_ID = 'brand-theme';

function parseHex(hex: string): Rgb | null {
  const match = /^#?([0-9a-f]{6})$/i.exec(hex.trim());
  if (!match) return null;
  const value = parseInt(match[1], 16);
  return [(value >> 16) & 255, (value >> 8) & 255, value & 255];
}

function toHsl([r, g, b]: Rgb): Hsl {
  const [R, G, B] = [r / 255, g / 255, b / 255];
  const max = Math.max(R, G, B);
  const min = Math.min(R, G, B);
  const delta = max - min;
  const l = (max + min) / 2;
  if (delta === 0) return [0, 0, l * 100];
  const s = l > 0.5 ? delta / (2 - max - min) : delta / (max + min);
  const h = max === R ? (G - B) / delta + (G < B ? 6 : 0) : max === G ? (B - R) / delta + 2 : (R - G) / delta + 4;
  return [h * 60, s * 100, l * 100];
}

function luminance([h, s, l]: Hsl): number {
  const a = (s / 100) * Math.min(l / 100, 1 - l / 100);
  const channel = (n: number) => {
    const k = (n + h / 30) % 12;
    const c = l / 100 - a * Math.max(-1, Math.min(k - 3, 9 - k, 1));
    return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
  };
  return 0.2126 * channel(0) + 0.7152 * channel(8) + 0.0722 * channel(4);
}

export function contrast(a: Hsl, b: Hsl): number {
  const [x, y] = [luminance(a), luminance(b)];
  return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05);
}

/** Change la luminosité, sans toucher à la teinte, jusqu'au contraste voulu. */
function readableOn(color: Hsl, background: Hsl, minimum: number): Hsl {
  const step = background[2] > 50 ? -1 : 1;
  let [h, s, l] = color;
  while (contrast([h, s, l], background) < minimum && l > 0 && l < 100) l += step;
  return [h, s, Math.min(100, Math.max(0, l))];
}

const textOn = (color: Hsl): Hsl => (contrast(WHITE, color) >= 3 ? WHITE : DARK_TEXT);
const css = ([h, s, l]: Hsl) => `${h.toFixed(1)} ${s.toFixed(1)}% ${l.toFixed(1)}%`;

export function brandVariables(hex: string): { light: Record<string, string>; dark: Record<string, string> } | null {
  const rgb = parseHex(hex);
  if (!rgb) return null;
  const base = toHsl(rgb);
  // Une couleur très claire est foncée : elle sert aussi de texte et d'icône sur fond blanc.
  const light = readableOn(base, WHITE, 3);
  const onDark = readableOn(base, SIDEBAR, 4.5);
  const variables = (main: Hsl) => ({
    '--primary': css(main),
    '--primary-foreground': css(textOn(main)),
    '--ring': css(main),
    '--info': css(main),
    '--info-foreground': css(textOn(main)),
    '--sidebar-primary': css(onDark),
    '--sidebar-primary-foreground': css(textOn(onDark)),
    '--sidebar-ring': css(onDark),
  });
  return { light: variables(light), dark: variables(onDark) };
}

/** `null` rétablit le thème QualiMoji. */
export function applyBrand(hex: string | null | undefined): void {
  document.getElementById(STYLE_ID)?.remove();
  const variables = hex ? brandVariables(hex) : null;
  if (!variables) return;
  const block = (values: Record<string, string>) => Object.entries(values).map(([key, value]) => `${key}:${value}`).join(';');
  const style = document.createElement('style');
  style.id = STYLE_ID;
  style.textContent = `html:root{${block(variables.light)}}html.dark{${block(variables.dark)}}`;
  document.head.appendChild(style);
}
