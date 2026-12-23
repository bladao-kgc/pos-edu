import crypto from 'node:crypto';
import type { LangCode } from './lang.js';
import { t } from './lang.js';

export function envGet(key: string, fallback = ''): string {
  const val = process.env[key];
  return val !== undefined && val !== '' ? val : fallback;
}

export function e(value: unknown): string {
  return String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

export function num(n: unknown, dec = 0): string {
  const v = Number(n ?? 0);
  if (!Number.isFinite(v)) return '0';
  const fixed = v.toFixed(dec);
  const [intPart, fracPart] = fixed.split('.');
  const formattedInt = intPart.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  return dec > 0 && fracPart !== undefined ? `${formattedInt},${fracPart}` : formattedInt;
}

export function money(amount: unknown, withSymbol = true): string {
  const s = num(amount, 0);
  return withSymbol ? `${s} ₫` : s;
}

export function nowStr(d: Date = new Date()): string {
  const pad = (x: number) => String(x).padStart(2, '0');
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
}

export function dateStr(d: Date = new Date()): string {
  const pad = (x: number) => String(x).padStart(2, '0');
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
}

export function yymmdd(d: Date = new Date()): string {
  const pad = (x: number) => String(x).padStart(2, '0');
  return `${String(d.getFullYear()).slice(-2)}${pad(d.getMonth() + 1)}${pad(d.getDate())}`;
}

export function shiftDateDays(base: Date, days: number): Date {
  const d = new Date(base);
  d.setDate(d.getDate() + days);
  return d;
}

export function formatDateTime(value: string | null | undefined, fmt: 'd/m/Y H:i' | 'd/m H:i' | 'H:i d/m' | 'H:i' | 'd/m/Y' | 'd/m' | 'H:i d/m/Y' | 'd/m/Y H:i:s' = 'd/m/Y H:i'): string {
  if (!value) return '—';
  const normalized = value.includes('T') ? value : value.replace(' ', 'T');
  const d = new Date(normalized);
  if (Number.isNaN(d.getTime())) return String(value);
  const pad = (x: number) => String(x).padStart(2, '0');
  const dd = pad(d.getDate());
  const mm = pad(d.getMonth() + 1);
  const yyyy = String(d.getFullYear());
  const HH = pad(d.getHours());
  const ii = pad(d.getMinutes());
  const ss = pad(d.getSeconds());
  switch (fmt) {
    case 'd/m/Y H:i': return `${dd}/${mm}/${yyyy} ${HH}:${ii}`;
    case 'd/m H:i': return `${dd}/${mm} ${HH}:${ii}`;
    case 'H:i d/m': return `${HH}:${ii} ${dd}/${mm}`;
    case 'H:i': return `${HH}:${ii}`;
    case 'd/m/Y': return `${dd}/${mm}/${yyyy}`;
    case 'd/m': return `${dd}/${mm}`;
    case 'H:i d/m/Y': return `${HH}:${ii} ${dd}/${mm}/${yyyy}`;
    case 'd/m/Y H:i:s': return `${dd}/${mm}/${yyyy} ${HH}:${ii}:${ss}`;
  }
}

export function url(path = '/'): string {
  const clean = !path ? '/' : path[0] === '/' ? path : '/' + path;
  const base = basePath();
  if (!base) return clean;
  if (clean === base || clean.startsWith(base + '/') || clean.startsWith(base + '?') || clean.startsWith(base + '#')) {
    return clean;
  }
  return base + clean;
}

export function basePath(): string {
  let b = envGet('APP_BASE_PATH', '').trim();
  if (!b || b === '/') return '';
  if (!b.startsWith('/')) b = '/' + b;
  return b.replace(/\/+$/, '');
}

const ASSET_VERSION = Date.now().toString(36);

export function asset(path: string): string {
  const clean = path.replace(/^\/+/, '');
  const prefix = `${basePath()}/assets/${clean}`;
  if (clean.endsWith('.css') || clean.endsWith('.js')) {
    return `${prefix}?v=${ASSET_VERSION}`;
  }
  return prefix;
}

export function roleLabel(lang: LangCode, role: string): string {
  if (role === 'admin' || role === 'manager' || role === 'cashier') {
    return t(lang, `role.${role}`);
  }
  return role;
}

export function tableStatusLabel(lang: LangCode, status: string): string {
  if (['free', 'occupied', 'reserved', 'merged'].includes(status)) {
    return t(lang, `table.${status}`);
  }
  return status;
}

export function paymentLabel(lang: LangCode, type: string): string {
  if (['cash', 'card_domestic', 'card_intl', 'transfer', 'room'].includes(type)) {
    return t(lang, `pay.${type}`);
  }
  return type;
}

export function statusLabel(lang: LangCode, s: string): string {
  if (['open', 'paid', 'void', 'returned', 'pending'].includes(s)) {
    return t(lang, `sale.status.${s}`);
  }
  return s;
}

export function qrSvg(text: string, size = 96): string {
  const hash = crypto.createHash('sha256').update(text).digest('hex');
  const cells = 21;
  const cellSize = size / cells;
  let svg = `<svg xmlns='http://www.w3.org/2000/svg' width='${size}' height='${size}' viewBox='0 0 ${size} ${size}'>`;
  svg += `<rect width='${size}' height='${size}' fill='#fff'/>`;
  for (let y = 0; y < cells; y++) {
    for (let x = 0; x < cells; x++) {
      let bit = parseInt(hash[(x + y * cells) % 64], 16) & 1;
      const finder =
        (x < 7 && y < 7) ||
        (x >= cells - 7 && y < 7) ||
        (x < 7 && y >= cells - 7);
      if (finder) {
        const border =
          x === 0 || y === 0 || x === 6 || y === 6 ||
          x === cells - 1 || y === cells - 1 ||
          x === cells - 7 || y === cells - 7;
        const inner =
          (x >= 2 && x <= 4 && y >= 2 && y <= 4) ||
          (x >= cells - 5 && x <= cells - 3 && y >= 2 && y <= 4) ||
          (x >= 2 && x <= 4 && y >= cells - 5 && y <= cells - 3);
        bit = border || inner ? 1 : 0;
      }
      if (bit) {
        svg += `<rect x='${(x * cellSize).toFixed(2)}' y='${(y * cellSize).toFixed(2)}' width='${cellSize.toFixed(2)}' height='${cellSize.toFixed(2)}' fill='#0A84FF'/>`;
      }
    }
  }
  return svg + '</svg>';
}

const ICON_PATHS: Record<string, string> = {
  home: '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/>',
  grid: '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
  receipt: '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3z"/><path d="M9 8h6M9 12h6"/>',
  'clock-list': '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
  chart: '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
  box: '<path d="m3 7 9-4 9 4-9 4-9-4z"/><path d="M3 7v10l9 4 9-4V7"/><path d="M12 11v10"/>',
  users: '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 21c0-3.6 2.9-6.5 6.5-6.5s6.5 2.9 6.5 6.5"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M17.5 14.6c2.4.7 4 2.9 4 5.4"/>',
  settings: '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.9.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.9 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.9.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.9-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.9V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
  logout: '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
  search: '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
  plus: '<path d="M12 5v14M5 12h14"/>',
  minus: '<path d="M5 12h14"/>',
  print: '<path d="M6 9V3h12v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M6 17h12v4H6z"/>',
  card: '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/>',
  cash: '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 12h.01M18 12h.01"/>',
  bank: '<path d="m3 9 9-6 9 6"/><path d="M4 9h16v11H4z"/><path d="M8 13v4M12 13v4M16 13v4"/>',
  bed: '<path d="M3 18V6"/><path d="M3 12h18v6"/><path d="M7 8h4a2 2 0 0 1 2 2"/><path d="M21 18v2"/>',
  merge: '<path d="M6 3v6a4 4 0 0 0 4 4h4"/><path d="m17 10 3 3-3 3"/><path d="M6 21v-4"/>',
  move: '<path d="M12 3v18"/><path d="m8 7 4-4 4 4"/><path d="m8 17 4 4 4-4"/>',
  split: '<path d="M12 3v6"/><path d="M6 9h12"/><path d="m6 9 0 12"/><path d="m18 9 0 12"/>',
  send: '<path d="m22 2-7 20-4-9-9-4 20-7z"/>',
  pause: '<rect x="6" y="4" width="4" height="16" rx="1"/><rect x="14" y="4" width="4" height="16" rx="1"/>',
  check: '<path d="m4 12 5 5L20 6"/>',
  x: '<path d="M18 6 6 18M6 6l12 12"/>',
  back: '<path d="m15 18-6-6 6-6"/>',
  download: '<path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 21h14"/>',
  alert: '<path d="M12 9v4"/><path d="M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/>',
  info: '<circle cx="12" cy="12" r="9"/><path d="M12 8h.01M11 12h1v5"/>',
  menu: '<path d="M3 6h18M3 12h18M3 18h18"/>',
  refresh: '<path d="M21 12a9 9 0 1 1-2.6-6.4"/><path d="M21 3v6h-6"/>',
  book: '<path d="M4 4h11a3 3 0 0 1 3 3v13H7a3 3 0 0 1-3-3V4z"/><path d="M18 20h2V7"/>',
  qr: '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3h-3zM20 20h1v1h-1z"/>',
  user: '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-8 8-8s8 3.6 8 8"/>',
  lock: '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
  calendar: '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/>',
  globe: '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.6 3.8 5.6 3.8 9S14.5 18.4 12 21c-2.5-2.6-3.8-5.6-3.8-9S9.5 5.6 12 3z"/>',
  flame: '<path d="M12 22c4 0 7-2.8 7-6.5 0-4.5-5-7.5-7-12.5-2 5-7 8-7 12.5C5 19.2 8 22 12 22z"/>',
  leaf: '<path d="M4 20c0-8 6-14 16-16-2 10-8 16-16 16z"/><path d="M4 20 14 10"/>',
  trash: '<path d="M4 7h16"/><path d="M9 7V4h6v3"/><path d="M6 7l1 13h10l1-13"/>',
  edit: '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
  bell: '<path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/>',
  external: '<path d="M14 3h7v7"/><path d="M21 3 10 14"/><path d="M21 14v5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5"/>',
  eye: '<path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6z"/><circle cx="12" cy="12" r="2.8"/>',
  'eye-off': '<path d="M17.94 17.94A10.9 10.9 0 0 1 12 18c-6.5 0-10-6-10-6a18.5 18.5 0 0 1 5.06-5.94"/><path d="M9.9 4.24A10.4 10.4 0 0 1 12 4c6.5 0 10 6 10 6a18.4 18.4 0 0 1-2.16 3.19"/><path d="m2 2 20 20"/>',
  'arrow-right': '<path d="M5 12h14"/><path d="m13 6 6 6-6 6"/>',
};

export function icon(name: string, className = ''): string {
  const path = ICON_PATHS[name] ?? ICON_PATHS.info;
  const cls = className ? ` class="${e(className)}"` : '';
  return `<svg${cls} width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${path}</svg>`;
}

export function toArray(val: unknown): string[] {
  if (Array.isArray(val)) return val.map(String);
  if (val === undefined || val === null || val === '') return [];
  return [String(val)];
}
