import type { Request, Response } from 'express';
import {
  consumeFlashes,
  currentUser,
  getCsrfToken,
  hasPermission,
} from './auth.js';
import {
  asset,
  basePath,
  dateStr,
  e,
  envGet,
  formatDateTime,
  icon,
  money,
  num,
  paymentLabel,
  qrSvg,
  roleLabel,
  statusLabel,
  tableStatusLabel,
  url,
} from './helpers.js';
import { t, type LangCode } from './lang.js';
import { store } from './store.js';

export function getLang(req: Request): LangCode {
  const sLang = req.session?.lang;
  if (sLang === 'vi' || sLang === 'en') return sLang;
  const def = envGet('APP_DEFAULT_LANG', 'vi');
  return def === 'en' ? 'en' : 'vi';
}

export function buildViewLocals(req: Request): Record<string, unknown> {
  const lang = getLang(req);
  const user = currentUser(req);
  const csrf = req.session ? getCsrfToken(req) : '';
  const oldVals = req.session?.old ?? {};
  const pendingCount = store.sales.filter(
    (s) => s.status === 'open' && (s.sale_type === 'hold' || s.sale_type === 'delivery')
  ).length;

  const rawStoreName = envGet('APP_STORE_NAME', 'AG POS LAB');
  const rawStoreAddr = envGet('APP_STORE_ADDRESS', 'Số 165, Đường Ung Văn Khiêm, P. Đông Xuyên, TP. Long Xuyên, An Giang');
  const rawStorePhone = envGet('APP_STORE_PHONE', '0296 3841 322');
  const storeName = rawStoreName === 'KGC POS LAB' ? 'AG POS LAB' : rawStoreName;
  const storeAddr = /Rạch Giá/i.test(rawStoreAddr)
    ? 'Số 165, Đường Ung Văn Khiêm, P. Đông Xuyên, TP. Long Xuyên, An Giang'
    : rawStoreAddr;
  const storePhone = rawStorePhone === '0297 3862 586' ? '0296 3841 322' : rawStorePhone;

  return {
    user,
    lang,
    t: (key: string, params?: Record<string, string | number>) => t(lang, key, params),
    e,
    num,
    money,
    formatDateTime,
    url,
    asset,
    basePath: basePath(),
    icon,
    qrSvg,
    envGet,
    roleLabel: (r: string) => roleLabel(lang, r),
    tableStatusLabel: (s: string) => tableStatusLabel(lang, s),
    paymentLabel: (p: string) => paymentLabel(lang, p),
    statusLabel: (s: string) => statusLabel(lang, s),
    csrfToken: csrf,
    csrfField: `<input type="hidden" name="_token" value="${e(csrf)}">`,
    flashes: () => consumeFlashes(req),
    old: (key: string, def = '') => oldVals[key] ?? def,
    can: (perm: string) => hasPermission(user, perm),
    isRole: (...roles: string[]) => Boolean(user && (user.role === 'admin' || roles.includes(user.role))),
    navActive: (...prefixes: string[]) => {
      const p = req.path || '/';
      return prefixes.some((pre) => p === pre || p.startsWith(pre.replace(/\/$/, '') + '/'));
    },
    pendingCount,
    storeName,
    storeAddr,
    storePhone,
    taxId: envGet('APP_STORE_TAXID', '0312345678'),
    todayIso: dateStr(),
    monthStartIso: `${dateStr().slice(0, 7)}-01`,
  };
}

export function renderLayout(
  req: Request,
  res: Response,
  viewName: string,
  data: Record<string, unknown> = {},
  layoutName = 'layouts/app'
): void {
  const locals = { ...buildViewLocals(req), ...data };
  res.app.render(viewName, locals, (err, html) => {
    if (err) {
      res.status(500).send(`View error (${viewName}): ${err.message}`);
      return;
    }
    res.render(layoutName, { ...locals, content: html }, (layoutErr, page) => {
      if (layoutErr) {
        res.status(500).send(`Layout error (${layoutName}): ${layoutErr.message}`);
        return;
      }
      res.send(page);
    });
  });
}

export function renderStandalone(
  req: Request,
  res: Response,
  viewName: string,
  data: Record<string, unknown> = {}
): void {
  const locals = { ...buildViewLocals(req), ...data };
  res.render(viewName, locals);
}

export function renderErrorPage(
  req: Request,
  res: Response,
  status: number,
  viewName: 'errors/403' | 'errors/404' | 'errors/419' | 'errors/500',
  title?: string
): void {
  res.status(status);
  renderLayout(req, res, viewName, { title });
}
