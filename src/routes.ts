import { Router, type Request, type Response } from 'express';
import { getLang, renderLayout, renderStandalone } from './render.js';
import bcrypt from 'bcryptjs';
import {
  addFlash,
  attemptLogin,
  consumeFlashes,
  createUser,
  currentUser,
  getCsrfToken,
  hasPermission,
  requireLogin,
  requirePerm,
  requireRole,
  verifyCsrf,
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
  nowStr,
  num,
  paymentLabel,
  qrSvg,
  roleLabel,
  shiftDateDays,
  statusLabel,
  tableStatusLabel,
  toArray,
  url,
} from './helpers.js';
import { t, type LangCode } from './lang.js';
import {
  addItem,
  createReturn,
  createSale,
  enrichSale,
  findSale,
  getSaleItems,
  openOrderForTable,
  openOrders,
  paySale,
  recalc,
  removeItem,
  setDiscount,
  setQty,
  splitSale,
  voidSale,
} from './orderService.js';
import { buildSummary, datePart, expectedCashForShift } from './reportService.js';
import { seedStore, store } from './store.js';
import type { LoyaltyTier, PaymentType, UserRole } from './types.js';

export function createRouter(): Router {
  const router = Router();

  const safeOrderBack = (saleId: number): string =>
    store.sales.some((s) => s.sale_id === saleId) ? `/order/${saleId}` : '/tables';

  // Root
  router.get('/', (req, res) => {
    res.redirect(currentUser(req) ? '/dashboard' : '/login');
  });

  // Language switch
  router.get('/lang/:lang', (req, res) => {
    const langParam = req.params.lang === 'en' ? 'en' : 'vi';
    req.session.lang = langParam;
    let target = '/dashboard';
    const back = req.get('referer');
    if (back) {
      try {
        const ref = new URL(back);
        if (ref.host === req.get('host')) {
          target = ref.pathname + ref.search + ref.hash;
          const base = basePath();
          if (base && (target === base || target.startsWith(base + '/') || target.startsWith(base + '?'))) {
            target = target.slice(base.length) || '/';
          }
        }
      } catch {
        target = '/dashboard';
      }
    }
    res.redirect(target.startsWith('/') && !target.startsWith('//') ? target : '/dashboard');
  });

  // Auth
  router.get('/login', (req, res) => {
    if (currentUser(req)) {
      res.redirect('/dashboard');
      return;
    }
    const lang = getLang(req);
    renderStandalone(req, res, 'auth/login', { title: t(lang, 'auth.title') });
  });

  router.post('/login', (req, res) => {
    if (!verifyCsrf(req, res)) return;
    const username = String(req.body.username ?? '').trim();
    const password = String(req.body.password ?? '');
    const result = attemptLogin(req, username, password);
    const lang = getLang(req);
    if (!result.ok) {
      req.session.old = { username };
      addFlash(req, 'error', t(lang, 'auth.invalid'));
      res.redirect('/login');
      return;
    }
    delete req.session.old;
    const prevLang = req.session.lang;
    const remember = Boolean(req.body.remember);
    const welcome = t(lang, 'auth.welcome', { name: result.user.full_name });
    // Regenerate session id on login to prevent session fixation
    req.session.regenerate((err) => {
      if (err) {
        console.error('[POS EDU] Session regenerate failed:', err);
        res.redirect('/login');
        return;
      }
      req.session.uid = result.user.user_id;
      if (prevLang) req.session.lang = prevLang;
      req.session.cookie.maxAge = remember ? 30 * 24 * 60 * 60 * 1000 : 12 * 60 * 60 * 1000;
      addFlash(req, 'success', welcome);
      res.redirect('/dashboard');
    });
  });

  router.post('/logout', (req, res) => {
    if (!verifyCsrf(req, res)) return;
    const lang = getLang(req);
    const msg = t(lang, 'auth.logged_out');
    req.session.regenerate((err) => {
      if (err) console.error('[POS EDU] Session regenerate failed:', err);
      if (req.session) {
        req.session.lang = lang;
        addFlash(req, 'success', msg);
      }
      res.redirect('/login');
    });
  });

  // Dashboard
  router.get('/dashboard', requireLogin, (req, res) => {
    const lang = getLang(req);
    const today = dateStr();

    const paidToday = store.sales.filter(
      (s) => s.status === 'paid' && s.sale_type === 'pos' && datePart(s.paid_at) === today
    );
    const todayRev = paidToday.reduce((a, s) => a + s.total_amount + s.deposit_amt, 0);
    const avgBill = paidToday.length
      ? paidToday.reduce((a, s) => a + s.total_amount, 0) / paidToday.length
      : 0;
    const todayStats = { bills: paidToday.length, revenue: todayRev, avg_bill: avgBill };

    const voidToday = store.sales.filter(
      (s) => s.status === 'void' && datePart(s.created_at) === today
    ).length;

    const currentOpen = openOrders();
    const guests = currentOpen.reduce((a, o) => a + o.guests, 0);

    const inventoryValue = store.ingredients.reduce((a, i) => a + i.stock_qty * i.unit_cost, 0);
    const lowStock = store.ingredients
      .filter((i) => i.stock_qty <= i.min_qty)
      .sort((a, b) => (a.min_qty ? a.stock_qty / a.min_qty : 0) - (b.min_qty ? b.stock_qty / b.min_qty : 0));

    // 7-day revenue
    const week: Array<{ date: string; revenue: number; bills: number }> = [];
    for (let i = 6; i >= 0; i--) {
      const d = dateStr(shiftDateDays(new Date(), -i));
      const daySales = store.sales.filter(
        (s) => s.status === 'paid' && s.sale_type === 'pos' && datePart(s.paid_at) === d
      );
      week.push({
        date: d,
        revenue: daySales.reduce((a, s) => a + s.total_amount + s.deposit_amt, 0),
        bills: daySales.length,
      });
    }
    const maxRev = Math.max(1, ...week.map((w) => w.revenue));

    // Top 6 items last 30 days
    const minDate30 = dateStr(shiftDateDays(new Date(), -30));
    const topMap = new Map<number, { code: string; name_vi: string; name_en: string; qty: number; revenue: number }>();
    for (const s of store.sales) {
      if (s.status !== 'paid' || datePart(s.paid_at) < minDate30) continue;
      for (const si of store.saleItems.filter((x) => x.sale_id === s.sale_id)) {
        const m = store.menuItems.find((item) => item.item_id === si.item_id);
        if (!m) continue;
        const cur = topMap.get(m.item_id) ?? {
          code: m.code,
          name_vi: m.name_vi,
          name_en: m.name_en,
          qty: 0,
          revenue: 0,
        };
        cur.qty += si.quantity;
        cur.revenue += si.quantity * si.unit_price;
        topMap.set(m.item_id, cur);
      }
    }
    const top = Array.from(topMap.values())
      .sort((a, b) => b.qty - a.qty)
      .slice(0, 6);

    // Pay mix today
    const payMixMap = new Map<string, { payment_type: string; amt: number; cnt: number }>();
    for (const s of paidToday) {
      if (!s.payment_type) continue;
      const cur = payMixMap.get(s.payment_type) ?? { payment_type: s.payment_type, amt: 0, cnt: 0 };
      cur.amt += s.total_amount + s.deposit_amt;
      cur.cnt += 1;
      payMixMap.set(s.payment_type, cur);
    }
    const payMix = Array.from(payMixMap.values());

    // Recent 8 paid/void
    const recent = store.sales
      .filter((s) => s.status === 'paid' || s.status === 'void')
      .sort((a, b) => (b.paid_at ?? b.created_at).localeCompare(a.paid_at ?? a.created_at))
      .slice(0, 8)
      .map(enrichSale);

    renderLayout(req, res, 'dashboard/index', {
      title: t(lang, 'nav.dashboard'),
      todayStats,
      voidToday,
      openOrders: currentOpen,
      guests,
      inventoryValue,
      lowStock,
      week,
      maxRev,
      top,
      payMix,
      recent,
    });
  });

  // Tables
  router.get('/tables', requireLogin, (req, res) => {
    const lang = getLang(req);
    const areas = store.areas.slice().sort((a, b) => a.sort_order - b.sort_order);
    const areaMap = new Map(areas.map((a) => [a.area_id, a]));
    const tables = store.diningTables
      .map((tb) => {
        const area = areaMap.get(tb.area_id);
        const openSale = store.sales.find(
          (s) => s.table_id === tb.table_id && s.status === 'open' && s.sale_type === 'pos'
        );
        const staff = openSale ? store.users.find((u) => u.user_id === openSale.user_id)?.full_name ?? '' : '';
        return {
          ...tb,
          name_vi: area?.name_vi ?? '',
          name_en: area?.name_en ?? '',
          area_sort: area?.sort_order ?? 0,
          sale_id: openSale?.sale_id ?? null,
          total_amount: openSale?.total_amount ?? 0,
          guests: openSale?.guests ?? 0,
          open_at: openSale?.created_at ?? null,
          staff,
        };
      })
      .sort((a, b) => a.area_sort - b.area_sort || a.table_code.localeCompare(b.table_code));

    const byArea: Record<number, typeof tables> = {};
    const stats: Record<string, number> = { free: 0, occupied: 0, reserved: 0, merged: 0 };
    for (const tb of tables) {
      if (!byArea[tb.area_id]) byArea[tb.area_id] = [];
      byArea[tb.area_id].push(tb);
      stats[tb.status] = (stats[tb.status] ?? 0) + 1;
    }

    const customers = store.customers
      .slice()
      .sort((a, b) => a.name.localeCompare(b.name))
      .map((c) => ({ customer_id: c.customer_id, name: c.name, phone: c.phone }));

    renderLayout(req, res, 'tables/index', {
      title: t(lang, 'nav.tables'),
      areas,
      byArea,
      stats,
      customers,
    });
  });

  router.get('/tables/:id', requireLogin, (req, res) => {
    const tableId = Number(req.params.id);
    const sale = openOrderForTable(tableId);
    if (sale) {
      res.redirect(`/order/${sale.sale_id}`);
      return;
    }
    res.redirect('/tables');
  });

  router.post('/tables/:id/open', requirePerm('order.create'), (req, res) => {
    if (!verifyCsrf(req, res)) return;
    const tableId = Number(req.params.id);
    const table = store.diningTables.find((t) => t.table_id === tableId);
    if (!table) {
      addFlash(req, 'error', 'Không tìm thấy bàn.');
      res.redirect('/tables');
      return;
    }
    const existing = openOrderForTable(tableId);
    if (existing) {
      res.redirect(`/order/${existing.sale_id}`);
      return;
    }
    const guests = Math.max(1, Number(req.body.guests ?? 2) || 2);
    const customerId = Number(req.body.customer_id ?? 0) || null;
    const user = currentUser(req)!;
    const saleId = createSale(tableId, user.user_id, guests, customerId);
    addFlash(req, 'success', `Đã mở hóa đơn cho bàn ${table.table_code}`);
    res.redirect(`/order/${saleId}`);
  });

  router.post('/tables/:id/reserve', requirePerm('order.create'), (req, res) => {
    if (!verifyCsrf(req, res)) return;
    const tableId = Number(req.params.id);
    const note = String(req.body.note ?? 'Đặt trước').trim().slice(0, 250);
    const tbl = store.diningTables.find((t) => t.table_id === tableId && t.status === 'free');
    if (tbl) {
      tbl.status = 'reserved';
      tbl.note = note || 'Đặt trước';
    }
    addFlash(req, 'success', 'Đã ghi nhận đặt trước cho bàn.');
    res.redirect('/tables');
  });

  router.post('/tables/:id/merge', requirePerm('table.move'), (req, res) => {
    if (!verifyCsrf(req, res)) return;
    const target = Number(req.params.id);
    const sources = toArray(req.body.source_tables).map(Number).filter((n) => n > 0);
    const main = openOrderForTable(target);
    if (!main) {
      addFlash(req, 'error', 'Bàn chính chưa có hóa đơn mở.');
      res.redirect('/tables');
      return;
    }
    for (const src of sources) {
      if (src === target) continue;
      const srcSale = openOrderForTable(src);
      if (!srcSale) continue;
      for (const si of store.saleItems) {
        if (si.sale_id === srcSale.sale_id) si.sale_id = main.sale_id;
      }
      srcSale.status = 'void';
      srcSale.note = 'Đã gộp vào bàn khác';
      srcSale.void_at = nowStr();
      const srcTbl = store.diningTables.find((t) => t.table_id === src);
      if (srcTbl) {
        srcTbl.status = 'merged';
        srcTbl.merged_into = target;
      }
    }
    recalc(main.sale_id);
    addFlash(req, 'success', 'Đã gộp bàn thành công.');
    res.redirect(`/order/${main.sale_id}`);
  });

  router.post('/tables/:id/move', requirePerm('table.move'), (req, res) => {
    if (!verifyCsrf(req, res)) return;
    const from = Number(req.params.id);
    const to = Number(req.body.to_table ?? 0);
    const sale = openOrderForTable(from);
    if (!sale) {
      addFlash(req, 'error', 'Bàn nguồn không có hóa đơn mở.');
      res.redirect('/tables');
      return;
    }
    const toTbl = store.diningTables.find((t) => t.table_id === to);
    if (!toTbl || toTbl.status !== 'free') {
      addFlash(req, 'error', 'Bàn đích không trống, vui lòng chọn bàn khác.');
      res.redirect('/tables');
      return;
    }
    sale.table_id = to;
    const fromTbl = store.diningTables.find((t) => t.table_id === from);
    if (fromTbl) fromTbl.status = 'free';
    toTbl.status = 'occupied';
    addFlash(req, 'success', 'Đã chuyển bàn.');
    res.redirect(`/order/${sale.sale_id}`);
  });

  router.post('/tables/:id/unmerge', requirePerm('table.move'), (req, res) => {
    if (!verifyCsrf(req, res)) return;
    const tableId = Number(req.params.id);
    const tbl = store.diningTables.find((t) => t.table_id === tableId);
    if (tbl) {
      tbl.status = 'free';
      tbl.merged_into = null;
    }
    addFlash(req, 'success', 'Đã tách bàn ghép.');
    res.redirect('/tables');
  });

  // Order screen
  router.get('/order/:id', requireLogin, (req, res) => {
    const saleId = Number(req.params.id);
    const sale = findSale(saleId);
    if (!sale) {
      addFlash(req, 'error', 'Không tìm thấy hóa đơn.');
      res.redirect('/tables');
      return;
    }
    const items = getSaleItems(saleId);
    const cats = store.categories.slice().sort((a, b) => a.sort_order - b.sort_order);
    const menu = store.menuItems.filter((m) => m.is_available === 1).sort((a, b) => a.sort_order - b.sort_order);
    const mods = store.modifiers.slice().sort((a, b) => a.sort_order - b.sort_order);
    const customers = store.customers.slice().sort((a, b) => a.name.localeCompare(b.name));
    const areasById = new Map(store.areas.map((a) => [a.area_id, a]));
    const freeTables = store.diningTables
      .filter((t) => t.status === 'free')
      .map((t) => ({
        table_id: t.table_id,
        table_code: t.table_code,
        name_vi: areasById.get(t.area_id)?.name_vi ?? '',
        sort_order: areasById.get(t.area_id)?.sort_order ?? 0,
      }))
      .sort((a, b) => a.sort_order - b.sort_order || a.table_code.localeCompare(b.table_code));
    const merged = sale.table_id
      ? store.diningTables
          .filter((t) => t.merged_into === sale.table_id)
          .sort((a, b) => a.table_code.localeCompare(b.table_code))
          .map((t) => t.table_code)
      : [];

    renderLayout(req, res, 'order/show', {
      title: `Hóa đơn ${sale.table_code ? '· Bàn ' + sale.table_code : ''}`,
      sale,
      items,
      cats,
      menu,
      mods,
      customers,
      freeTables,
      merged,
    });
  });

  router.post('/order/:id/items', requirePerm('order.create'), (req, res) => {
    if (!verifyCsrf(req, res)) return;
    const saleId = Number(req.params.id);
    const sale = findSale(saleId);
    if (!sale || sale.status !== 'open') {
      addFlash(req, 'error', 'Hóa đơn đã đóng, không thể thêm món.');
      res.redirect('/tables');
      return;
    }
    const itemId = Number(req.body.item_id ?? 0);
    const qty = Number(req.body.qty ?? 1) || 1;
    const mods = toArray(req.body.modifiers).filter(Boolean);
    let note = String(req.body.modifier_note ?? '').trim();
    if (mods.length > 0) {
      note = mods.join(', ') + (note !== '' ? ' – ' + note : '');
    }
    if (itemId > 0 && qty > 0) {
      addItem(saleId, itemId, Math.max(1, qty), note.slice(0, 250));
    }
    res.redirect(`/order/${saleId}`);
  });

  router.post('/order/:id/items/:itemId/qty', requirePerm('order.create'), (req, res) => {
    if (!verifyCsrf(req, res)) return;
    const saleId = Number(req.params.id);
    const sale = findSale(saleId);
    if (!sale || sale.status !== 'open') {
      addFlash(req, 'error', 'Hóa đơn đã đóng, không thể sửa món.');
      res.redirect(sale ? `/order/${saleId}` : '/tables');
      return;
    }
    const saleItemId = Number(req.params.itemId);
    const delta = Number(req.body.delta ?? 0) || 0;
    const si = store.saleItems.find((x) => x.sale_item_id === saleItemId && x.sale_id === saleId);
    if (si) {
      setQty(saleId, saleItemId, si.quantity + delta);
    }
    res.redirect(`/order/${saleId}`);
  });

  router.post('/order/:id/items/:itemId/remove', requirePerm('order.create'), (req, res) => {
    if (!verifyCsrf(req, res)) return;
    const saleId = Number(req.params.id);
    const sale = findSale(saleId);
    if (!sale || sale.status !== 'open') {
      addFlash(req, 'error', 'Hóa đơn đã đóng, không thể xoá món.');
      res.redirect(sale ? `/order/${saleId}` : '/tables');
      return;
    }
    const saleItemId = Number(req.params.itemId);
    removeItem(saleId, saleItemId);
    res.redirect(`/order/${saleId}`);
  });

  router.post('/order/:id/send', requirePerm('order.create'), (req, res) => {
    if (!verifyCsrf(req, res)) return;
    const saleId = Number(req.params.id);
    const sale = findSale(saleId);
    if (!sale || sale.status !== 'open') {
      addFlash(req, 'error', 'Hóa đơn đã đóng, không thể gửi bếp.');
      res.redirect(sale ? `/order/${saleId}` : '/tables');
      return;
    }
    const items = getSaleItems(saleId);
    if (items.length === 0) {
      addFlash(req, 'error', 'Chưa có món để gửi bếp.');
      res.redirect(`/order/${saleId}`);
      return;
    }
    if (!req.session.kitchen) req.session.kitchen = {};
    req.session.kitchen[saleId] = { at: nowStr(), items };
    addFlash(req, 'success', 'Đã gửi phiếu chế biến tới quầy bếp/bar.');
    res.redirect(`/order/${saleId}/kitchen`);
  });

  router.get('/order/:id/kitchen', requirePerm('order.create'), (req, res) => {
    const saleId = Number(req.params.id);
    const slip = req.session.kitchen?.[saleId];
    const sale = findSale(saleId);
    if (!slip || !sale) {
      addFlash(req, 'error', 'Chưa có phiếu bếp cho hóa đơn này.');
      res.redirect(`/order/${saleId}`);
      return;
    }
    renderLayout(req, res, 'docs/kitchen', { title: 'Chứng từ', sale, slip }, 'layouts/doc');
  });

  router.post('/order/:id/promo', requirePerm('order.discount'), (req, res) => {
    if (!verifyCsrf(req, res)) return;
    const saleId = Number(req.params.id);
    const pct = Number(req.body.discount_pct ?? 0) || 0;
    const customerId = Number(req.body.customer_id ?? 0) || 0;
    const sale = store.sales.find((s) => s.sale_id === saleId);
    if (!sale || sale.status !== 'open') {
      addFlash(req, 'error', 'Hóa đơn đã đóng, không thể đổi chiết khấu/khách hàng.');
      res.redirect(safeOrderBack(saleId));
      return;
    }
    if (customerId > 0 && store.customers.some((c) => c.customer_id === customerId)) {
      sale.customer_id = customerId;
    }
    setDiscount(saleId, pct);
    addFlash(req, 'success', `Đã áp dụng chiết khấu ${num(pct)}%.`);
    res.redirect(`/order/${saleId}`);
  });

  router.post('/order/:id/hold', requirePerm('order.create'), (req, res) => {
    if (!verifyCsrf(req, res)) return;
    const saleId = Number(req.params.id);
    const sale = store.sales.find((s) => s.sale_id === saleId);
    if (!sale || sale.status !== 'open') {
      addFlash(req, 'error', 'Hóa đơn đã đóng, không thể treo.');
      res.redirect(safeOrderBack(saleId));
      return;
    }
    sale.sale_type = 'hold';
    sale.status = 'open';
    if (sale.table_id) {
      const tbl = store.diningTables.find((t) => t.table_id === sale.table_id);
      if (tbl) tbl.status = 'free';
      sale.table_id = null;
    }
    addFlash(req, 'success', 'Đã tạm dừng hóa đơn và chuyển vào danh sách Bill treo.');
    res.redirect('/pending');
  });

  router.post('/order/:id/split', requirePerm('table.move'), (req, res) => {
    if (!verifyCsrf(req, res)) return;
    const saleId = Number(req.params.id);
    const sale = findSale(saleId);
    if (!sale || sale.status !== 'open') {
      addFlash(req, 'error', 'Hóa đơn đã đóng, không thể tách món.');
      res.redirect(safeOrderBack(saleId));
      return;
    }
    const move = toArray(req.body.items).map(Number).filter((n) => n > 0);
    if (move.length === 0) {
      addFlash(req, 'error', 'Chưa chọn món để tách.');
      res.redirect(`/order/${saleId}`);
      return;
    }
    const newTable = Number(req.body.new_table ?? 0) || null;
    const newId = splitSale(saleId, move, newTable, currentUser(req)!.user_id);
    if (newId) {
      addFlash(req, 'success', 'Đã tách món sang hóa đơn mới.');
      res.redirect(`/order/${newId}`);
      return;
    }
    addFlash(req, 'error', 'Không tách được hóa đơn. Kiểm tra lại món đã chọn.');
    res.redirect(`/order/${saleId}`);
  });

  router.get('/order/:id/pay', requirePerm('order.payment'), (req, res) => {
    const saleId = Number(req.params.id);
    const sale = findSale(saleId);
    if (!sale) {
      res.redirect('/tables');
      return;
    }
    if (sale.status !== 'open') {
      addFlash(req, 'warn', 'Hóa đơn không còn ở trạng thái mở.');
      res.redirect(`/history/${saleId}`);
      return;
    }
    const items = getSaleItems(saleId);
    if (items.length === 0) {
      addFlash(req, 'error', 'Hóa đơn chưa có món, chưa thể thanh toán.');
      res.redirect(`/order/${saleId}`);
      return;
    }
    const totals = recalc(saleId);
    const refreshedSale = findSale(saleId)!;
    const customers = store.customers.slice().sort((a, b) => a.name.localeCompare(b.name));
    renderLayout(req, res, 'order/pay', {
      title: 'Thanh toán',
      sale: refreshedSale,
      items,
      totals,
      customers,
    });
  });

  router.post('/order/:id/pay', requirePerm('order.payment'), (req, res) => {
    if (!verifyCsrf(req, res)) return;
    const saleId = Number(req.params.id);
    const rawPay = String(req.body.payment_type ?? 'cash');
    const payType: PaymentType = ['cash', 'card_domestic', 'card_intl', 'transfer', 'room'].includes(rawPay)
      ? (rawPay as PaymentType)
      : 'cash';
    const cash = Number(req.body.cash_received ?? 0) || 0;
    const customerId = Number(req.body.customer_id ?? 0) || null;
    const result = paySale(saleId, payType, cash, customerId);
    if (!result.ok) {
      addFlash(req, 'error', result.error);
      res.redirect(`/order/${saleId}/pay`);
      return;
    }
    addFlash(
      req,
      'success',
      `Thanh toán thành công. Hóa đơn ${result.bill_no}${payType === 'cash' ? ' – tiền thối ' + money(result.cash_change) : ''}`
    );
    res.redirect(`/history/${saleId}/print`);
  });

  // Pending & BNĐH
  router.get('/pending', requireLogin, (req, res) => {
    const lang = getLang(req);
    const rows = store.sales
      .filter((s) => (s.sale_type === 'hold' || s.sale_type === 'delivery') && s.status === 'open')
      .sort((a, b) => a.sale_type.localeCompare(b.sale_type) || b.created_at.localeCompare(a.created_at))
      .map(enrichSale);
    renderLayout(req, res, 'order/pending', { title: t(lang, 'nav.pending'), rows });
  });

  router.get('/pending/:id/bndh', requirePerm('doc.bndh'), (req, res) => {
    const saleId = Number(req.params.id);
    const sale = findSale(saleId);
    if (!sale) {
      res.redirect('/pending');
      return;
    }
    const items = getSaleItems(saleId);
    renderLayout(req, res, 'docs/bndh', { title: 'Chứng từ', sale, items }, 'layouts/doc');
  });

  router.post('/pending/:id/deposit', requirePerm('order.payment'), (req, res) => {
    if (!verifyCsrf(req, res)) return;
    const saleId = Number(req.params.id);
    const amount = Number(req.body.deposit_amt ?? 0) || 0;
    const deliveryAt = String(req.body.delivery_at ?? '').trim();
    const to = String(req.body.delivery_to ?? '').trim();
    const sale = store.sales.find(
      (s) => s.sale_id === saleId && s.status === 'open' && (s.sale_type === 'hold' || s.sale_type === 'delivery')
    );
    if (!sale) {
      addFlash(req, 'error', 'Không tìm thấy đơn đang treo/giao sau.');
      res.redirect('/pending');
      return;
    }
    if (amount > 0) {
      sale.deposit_amt += amount;
      sale.delivery_at = deliveryAt !== '' ? deliveryAt.replace('T', ' ') + ':00' : null;
      sale.delivery_to = to;
      addFlash(req, 'success', `Đã ghi nhận đặt cọc ${money(amount)}.`);
    } else {
      addFlash(req, 'error', 'Số tiền đặt cọc phải lớn hơn 0.');
    }
    res.redirect('/pending');
  });

  router.post('/pending/:id/deliver', requirePerm('order.payment'), (req, res) => {
    if (!verifyCsrf(req, res)) return;
    const saleId = Number(req.params.id);
    const sale = store.sales.find((s) => s.sale_id === saleId && s.status === 'open');
    if (!sale) {
      addFlash(req, 'error', 'Đơn không còn ở trạng thái mở.');
      res.redirect('/pending');
      return;
    }
    sale.sale_type = 'pos';
    addFlash(req, 'success', 'Đã chuyển đơn sang quầy thu ngân để thanh toán.');
    res.redirect(`/order/${saleId}/pay`);
  });

  // Sales history
  router.get('/history', requireLogin, (req, res) => {
    const lang = getLang(req);
    const from = String(req.query.from ?? dateStr(shiftDateDays(new Date(), -7)));
    const to = String(req.query.to ?? dateStr());
    const q = String(req.query.q ?? '').trim();
    const status = String(req.query.status ?? '');
    const pay = String(req.query.payment_type ?? '');

    const rows = store.sales
      .map(enrichSale)
      .filter((s) => {
        const d = datePart(s.created_at);
        if (d < from || d > to) return false;
        if (q !== '') {
          const ql = q.toLowerCase();
          const matchBill = (s.bill_no ?? '').toLowerCase().includes(ql);
          const matchTx = s.transaction_no !== null && String(s.transaction_no) === q;
          const matchCust = (s.customer_name ?? '').toLowerCase().includes(ql);
          const matchTbl = (s.table_code ?? '').toLowerCase().includes(ql);
          if (!matchBill && !matchTx && !matchCust && !matchTbl) return false;
        }
        if (['paid', 'void', 'returned', 'open'].includes(status) && s.status !== status) return false;
        if (pay !== '' && s.payment_type !== pay) return false;
        return true;
      })
      .sort((a, b) => b.created_at.localeCompare(a.created_at))
      .slice(0, 300);

    const sum = { paid: 0, void: 0, returns: 0 };
    for (const r of rows) {
      if (r.status === 'paid') sum.paid += r.total_amount + r.deposit_amt;
      if (r.status === 'returned') sum.returns += Math.abs(r.total_amount);
      if (r.status === 'void') sum.void += 1;
    }

    renderLayout(req, res, 'history/index', {
      title: t(lang, 'nav.history'),
      rows,
      from,
      to,
      q,
      status,
      pay,
      sum,
    });
  });

  router.get('/history/:id', requireLogin, (req, res) => {
    const saleId = Number(req.params.id);
    const sale = findSale(saleId);
    if (!sale) {
      addFlash(req, 'error', 'Không tìm thấy giao dịch.');
      res.redirect('/history');
      return;
    }
    const items = getSaleItems(saleId);
    const voidBy = sale.void_by ? store.users.find((u) => u.user_id === sale.void_by)?.full_name ?? null : null;
    const returns = store.sales
      .filter((s) => s.parent_sale_id === saleId)
      .sort((a, b) => b.sale_id - a.sale_id);
    renderLayout(req, res, 'history/detail', {
      title: `Giao dịch ${sale.bill_no ?? '#' + saleId}`,
      sale,
      items,
      voidBy,
      returns,
    });
  });

  router.post('/history/:id/void', requirePerm('approve_void'), (req, res) => {
    if (!verifyCsrf(req, res)) return;
    const saleId = Number(req.params.id);
    const reason = String(req.body.reason ?? '').trim();
    if (reason.length < 3) {
      addFlash(req, 'error', 'Vui lòng ghi rõ lý do hủy hóa đơn.');
      res.redirect(`/history/${saleId}`);
      return;
    }
    const sale = findSale(saleId);
    if (!sale) {
      addFlash(req, 'error', 'Không tìm thấy hóa đơn.');
      res.redirect('/history');
      return;
    }
    if (sale.status === 'void') {
      addFlash(req, 'warn', 'Hóa đơn đã được hủy trước đó.');
      res.redirect(`/history/${saleId}`);
      return;
    }
    const result = voidSale(saleId, currentUser(req)!.user_id, reason);
    if (result.ok) {
      addFlash(req, 'success', 'Đã hủy hóa đơn và hoàn kho nguyên vật liệu.');
    } else {
      addFlash(req, 'error', result.error ?? 'Không hủy được hóa đơn.');
    }
    res.redirect(`/history/${saleId}`);
  });

  router.post('/history/:id/return', requirePerm('approve_void'), (req, res) => {
    if (!verifyCsrf(req, res)) return;
    const saleId = Number(req.params.id);
    const body = (req.body ?? {}) as Record<string, unknown>;
    const qtyMap: Record<number, number> = {};
    const addQty = (siId: number, raw: unknown): void => {
      const n = Number(Array.isArray(raw) ? raw[0] : raw);
      if (Number.isFinite(n) && n > 0 && siId > 0) qtyMap[siId] = n;
    };
    // Form gửi dạng return_qty_<sale_item_id> để tránh qs biến key số thành mảng.
    for (const [k, v] of Object.entries(body)) {
      const m = k.match(/^return_qty_(\d+)$/);
      if (m) addQty(Number(m[1]), v);
    }
    // Tương thích ngược với dạng return_qty[<sale_item_id>].
    const legacy = body.return_qty;
    if (legacy && typeof legacy === 'object') {
      for (const [k, v] of Object.entries(legacy as Record<string, unknown>)) {
        if (Number.isFinite(Number(k))) addQty(Number(k), v);
      }
    }
    if (Object.keys(qtyMap).length === 0) {
      addFlash(req, 'error', 'Chưa nhập số lượng trả cho món nào.');
      res.redirect(`/history/${saleId}`);
      return;
    }
    const returnId = createReturn(saleId, qtyMap, currentUser(req)!.user_id);
    if (returnId) {
      const ret = store.sales.find((s) => s.sale_id === returnId);
      addFlash(req, 'success', `Đã lập phiếu trả hàng ${ret?.bill_no ?? ''}, sẵn sàng để in.`);
      res.redirect(`/history/${returnId}/return-print`);
      return;
    }
    addFlash(req, 'error', 'Không lập được phiếu trả hàng.');
    res.redirect(`/history/${saleId}`);
  });

  router.get('/history/:id/print', requireLogin, (req, res) => {
    const saleId = Number(req.params.id);
    const sale = findSale(saleId);
    if (!sale) {
      res.redirect('/history');
      return;
    }
    const items = getSaleItems(saleId);
    renderLayout(
      req,
      res,
      'docs/receipt',
      { title: `Hóa đơn ${sale.bill_no ?? ''}`, sale, items },
      'layouts/doc'
    );
  });

  router.get('/history/:id/return-print', requireLogin, (req, res) => {
    const saleId = Number(req.params.id);
    const sale = findSale(saleId);
    if (!sale || sale.status !== 'returned') {
      addFlash(req, 'error', 'Đây không phải phiếu trả hàng.');
      res.redirect('/history');
      return;
    }
    const items = getSaleItems(saleId);
    const orig = sale.parent_sale_id ? store.sales.find((s) => s.sale_id === sale.parent_sale_id) ?? null : null;
    renderLayout(
      req,
      res,
      'docs/return',
      { title: `Phiếu đổi trả ${sale.bill_no ?? ''}`, sale, items, orig },
      'layouts/doc'
    );
  });

  // Reports
  router.get('/reports', requirePerm('reports.shift'), (req, res) => {
    const lang = getLang(req);
    const today = dateStr();
    const summary = buildSummary(today, today);
    const shifts = store.shifts
      .slice()
      .sort((a, b) => b.opened_at.localeCompare(a.opened_at))
      .slice(0, 12)
      .map((sh) => ({
        ...sh,
        full_name: store.users.find((u) => u.user_id === sh.user_id)?.full_name ?? 'N/A',
      }));
    renderLayout(req, res, 'reports/index', {
      title: t(lang, 'nav.reports'),
      summary,
      shifts,
      date: today,
    });
  });

  router.get('/reports/shift', requirePerm('reports.shift'), (req, res) => {
    const user = currentUser(req)!;
    const date = String(req.query.date ?? dateStr());
    const terminal = Number(req.query.terminal ?? user.pos_terminal_no) || user.pos_terminal_no;
    const summary = buildSummary(date, date, terminal);
    const shifts = store.shifts
      .filter((sh) => datePart(sh.opened_at) === date && sh.terminal_no === terminal)
      .sort((a, b) => a.shift_id - b.shift_id)
      .map((sh) => ({
        ...sh,
        full_name: store.users.find((u) => u.user_id === sh.user_id)?.full_name ?? 'N/A',
      }));
    const currentShift =
      store.shifts
        .filter((sh) => sh.user_id === user.user_id && sh.status === 'open')
        .sort((a, b) => b.shift_id - a.shift_id)[0] ?? null;

    renderLayout(req, res, 'reports/shift', {
      title: 'Báo cáo kết ca (Z/X)',
      date,
      terminal,
      summary,
      shifts,
      currentShift,
    });
  });

  router.get('/reports/shift/print', requirePerm('reports.shift'), (req, res) => {
    const user = currentUser(req)!;
    const date = String(req.query.date ?? dateStr());
    const terminal = Number(req.query.terminal ?? user.pos_terminal_no) || user.pos_terminal_no;
    const summary = buildSummary(date, date, terminal);
    renderLayout(
      req,
      res,
      'docs/shift-close',
      { title: 'Báo cáo kết ca R50065', summary, date, terminal },
      'layouts/doc'
    );
  });

  router.post('/reports/shift/open', requirePerm('shift.open'), (req, res) => {
    if (!verifyCsrf(req, res)) return;
    const user = currentUser(req)!;
    const current = store.shifts.find((sh) => sh.user_id === user.user_id && sh.status === 'open');
    if (current) {
      addFlash(req, 'warn', 'Bạn đang có ca mở. Hãy chốt ca trước khi mở ca mới.');
      res.redirect('/reports/shift');
      return;
    }
    const opening = Number(req.body.opening_cash ?? 0) || 0;
    store.shifts.push({
      shift_id: store.seq.shift++,
      user_id: user.user_id,
      terminal_no: user.pos_terminal_no,
      opened_at: nowStr(),
      closed_at: null,
      opening_cash: opening,
      closing_cash: null,
      counted_cash: null,
      difference: null,
      status: 'open',
      note: null,
    });
    addFlash(req, 'success', `Đã mở ca làm việc với tiền đầu ca ${money(opening)}.`);
    res.redirect('/reports/shift');
  });

  router.post('/reports/shift/close', requirePerm('shift.close'), (req, res) => {
    if (!verifyCsrf(req, res)) return;
    const user = currentUser(req)!;
    const shiftId = Number(req.body.shift_id ?? 0);
    const counted = Number(req.body.counted_cash ?? 0) || 0;
    const note = String(req.body.note ?? '').trim();
    const shift = store.shifts.find((sh) => sh.shift_id === shiftId && sh.status === 'open');
    if (!shift) {
      addFlash(req, 'error', 'Không tìm thấy ca đang mở.');
      res.redirect('/reports/shift');
      return;
    }
    if (user.role !== 'admin' && user.role !== 'manager' && shift.user_id !== user.user_id) {
      addFlash(req, 'error', 'Bạn chỉ được đóng ca của chính mình.');
      res.redirect('/reports/shift');
      return;
    }
    const expected = expectedCashForShift(shiftId) + shift.opening_cash;
    const diff = counted - expected;
    shift.closed_at = nowStr();
    shift.closing_cash = expected;
    shift.counted_cash = counted;
    shift.difference = diff;
    shift.status = 'closed';
    shift.note = note || null;
    addFlash(
      req,
      'success',
      `Đã chốt ca. Chênh lệch tiền mặt: ${money(diff)}${diff === 0 ? ' (khớp).' : ' – cần đối soát.'}`
    );
    res.redirect(`/reports/shift/print?date=${dateStr()}&terminal=${shift.terminal_no}`);
  });

  router.get('/reports/sales', requirePerm('reports.shift'), (req, res) => {
    const from = String(req.query.from ?? `${dateStr().slice(0, 7)}-01`);
    const to = String(req.query.to ?? dateStr());
    const paid = store.sales.filter((s) => {
      if (s.status !== 'paid' || s.sale_type !== 'pos') return false;
      const d = datePart(s.paid_at);
      return d >= from && d <= to;
    });

    const dailyMap = new Map<string, { d: string; bills: number; sub: number; disc: number; vat: number; total: number }>();
    const staffMap = new Map<number, { full_name: string; bills: number; total: number }>();
    for (const s of paid) {
      const d = datePart(s.paid_at);
      const curD = dailyMap.get(d) ?? { d, bills: 0, sub: 0, disc: 0, vat: 0, total: 0 };
      curD.bills += 1;
      curD.sub += s.subtotal;
      curD.disc += s.discount_amt;
      curD.vat += s.vat_amt;
      curD.total += s.total_amount + s.deposit_amt;
      dailyMap.set(d, curD);

      const u = store.users.find((x) => x.user_id === s.user_id);
      const curS = staffMap.get(s.user_id) ?? { full_name: u?.full_name ?? 'N/A', bills: 0, total: 0 };
      curS.bills += 1;
      curS.total += s.total_amount + s.deposit_amt;
      staffMap.set(s.user_id, curS);
    }

    const topMap = new Map<number, { name_vi: string; code: string; qty: number; revenue: number }>();
    const catMap = new Map<number, { name_vi: string; revenue: number; qty: number }>();
    for (const s of store.sales) {
      if (s.status !== 'paid') continue;
      const d = datePart(s.paid_at);
      if (d < from || d > to) continue;
      for (const si of store.saleItems.filter((x) => x.sale_id === s.sale_id)) {
        const m = store.menuItems.find((item) => item.item_id === si.item_id);
        if (!m) continue;
        const rev = si.quantity * si.unit_price;
        const curT = topMap.get(m.item_id) ?? { name_vi: m.name_vi, code: m.code, qty: 0, revenue: 0 };
        curT.qty += si.quantity;
        curT.revenue += rev;
        topMap.set(m.item_id, curT);

        const c = store.categories.find((cat) => cat.category_id === m.category_id);
        if (c) {
          const curC = catMap.get(c.category_id) ?? { name_vi: c.name_vi, revenue: 0, qty: 0 };
          curC.revenue += rev;
          curC.qty += si.quantity;
          catMap.set(c.category_id, curC);
        }
      }
    }

    const daily = Array.from(dailyMap.values()).sort((a, b) => b.d.localeCompare(a.d));
    const top = Array.from(topMap.values()).sort((a, b) => b.revenue - a.revenue).slice(0, 15);
    const staff = Array.from(staffMap.values()).sort((a, b) => b.total - a.total);
    const cat = Array.from(catMap.values()).sort((a, b) => b.revenue - a.revenue);

    renderLayout(req, res, 'reports/sales', {
      title: 'Báo cáo doanh thu',
      from,
      to,
      daily,
      top,
      staff,
      cat,
    });
  });

  router.get('/reports/shift/:id', requireLogin, (req, res) => {
    const shiftId = Number(req.params.id);
    const sh = store.shifts.find((x) => x.shift_id === shiftId);
    if (!sh) {
      addFlash(req, 'error', 'Không tìm thấy ca làm việc.');
      res.redirect('/reports');
      return;
    }
    const shift = {
      ...sh,
      full_name: store.users.find((u) => u.user_id === sh.user_id)?.full_name ?? 'N/A',
    };
    const cash = expectedCashForShift(shiftId);
    const expected = cash + shift.opening_cash;
    const transactions = store.sales
      .filter((s) => s.shift_id === shiftId)
      .sort((a, b) => a.created_at.localeCompare(b.created_at))
      .map(enrichSale);
    renderLayout(req, res, 'reports/shift-detail', {
      title: `Ca #${shiftId}`,
      shift,
      cash,
      expected,
      transactions,
    });
  });

  router.get('/reports/export/:type', requirePerm('reports.shift'), (req, res) => {
    const type = String(req.params.type);
    const from = String(req.query.from ?? dateStr());
    const to = String(req.query.to ?? dateStr());
    res.setHeader('Content-Type', 'text/csv; charset=utf-8');
    res.setHeader('Content-Disposition', `attachment; filename="pos-${type}-${from}_${to}.csv"`);
    const csvCell = (v: unknown) => `"${String(v ?? '').replace(/"/g, '""')}"`;
    const lines: string[] = [];
    if (type === 'sales') {
      lines.push(['So bill', 'Thoi gian', 'Ban', 'Nhan vien', 'Khach hang', 'Tam tinh', 'Chiet khau', 'VAT', 'Tong tien', 'Hinh thuc', 'Trang thai'].map(csvCell).join(';'));
      const rows = store.sales
        .filter((s) => {
          const d = datePart(s.created_at);
          return d >= from && d <= to;
        })
        .sort((a, b) => b.created_at.localeCompare(a.created_at))
        .map(enrichSale);
      for (const r of rows) {
        lines.push([r.bill_no, r.paid_at, r.table_code, r.staff, r.customer_name, r.subtotal, r.discount_amt, r.vat_amt, r.total_amount + r.deposit_amt, r.payment_type, r.status].map(csvCell).join(';'));
      }
    } else {
      lines.push(['Hang muc', 'So luong', 'Doanh thu'].map(csvCell).join(';'));
      const map = new Map<number, { name: string; qty: number; rev: number }>();
      for (const s of store.sales) {
        if (s.status !== 'paid') continue;
        const d = datePart(s.paid_at);
        if (d < from || d > to) continue;
        for (const si of store.saleItems.filter((x) => x.sale_id === s.sale_id)) {
          const m = store.menuItems.find((item) => item.item_id === si.item_id);
          if (!m) continue;
          const cur = map.get(m.item_id) ?? { name: m.name_vi, qty: 0, rev: 0 };
          cur.qty += si.quantity;
          cur.rev += si.quantity * si.unit_price;
          map.set(m.item_id, cur);
        }
      }
      for (const r of Array.from(map.values()).sort((a, b) => b.rev - a.rev)) {
        lines.push([r.name, r.qty, r.rev].map(csvCell).join(';'));
      }
    }
    res.send('\uFEFF' + lines.join('\n'));
  });

  // Catalog & Inventory
  router.get('/menu', requirePerm('menu.manage'), (req, res) => {
    const lang = getLang(req);
    const cats = store.categories.slice().sort((a, b) => a.sort_order - b.sort_order);
    const catMap = new Map(cats.map((c) => [c.category_id, c]));
    const items = store.menuItems
      .map((m) => ({
        ...m,
        category_vi: catMap.get(m.category_id)?.name_vi ?? '',
        category_en: catMap.get(m.category_id)?.name_en ?? '',
        cat_sort: catMap.get(m.category_id)?.sort_order ?? 0,
      }))
      .sort((a, b) => a.cat_sort - b.cat_sort || a.sort_order - b.sort_order);
    const ings = store.ingredients
      .slice()
      .sort((a, b) => Number(b.stock_qty <= b.min_qty) - Number(a.stock_qty <= a.min_qty) || a.name.localeCompare(b.name));
    const recipes = store.recipes
      .map((r) => {
        const m = store.menuItems.find((x) => x.item_id === r.item_id);
        const i = store.ingredients.find((x) => x.ingredient_id === r.ingredient_id);
        return {
          ...r,
          item_vi: m?.name_vi ?? '',
          ing_name: i?.name ?? '',
          unit: i?.unit ?? '',
          sort_order: m?.sort_order ?? 0,
        };
      })
      .sort((a, b) => a.sort_order - b.sort_order);

    renderLayout(req, res, 'catalog/index', {
      title: t(lang, 'nav.menu'),
      cats,
      items,
      ings,
      recipes,
    });
  });

  router.post('/menu/items', requirePerm('menu.manage'), (req, res) => {
    if (!verifyCsrf(req, res)) return;
    const id = Number(req.body.item_id ?? 0);
    const categoryId = Number(req.body.category_id ?? 1) || 1;
    const code = String(req.body.code ?? '').trim().toUpperCase();
    const nameVi = String(req.body.name_vi ?? '').trim();
    const nameEn = String(req.body.name_en ?? '').trim();
    const price = Number(req.body.price ?? 0) || 0;
    const costPrice = Number(req.body.cost_price ?? 0) || 0;
    const unit = String(req.body.unit ?? 'phần').trim() || 'phần';
    const isAvailable = req.body.is_available ? 1 : 0;

    if (!code || !nameVi) {
      addFlash(req, 'error', 'Mã món và tên món không được để trống.');
      res.redirect('/menu');
      return;
    }

    if (id > 0) {
      const item = store.menuItems.find((m) => m.item_id === id);
      if (item) {
        item.category_id = categoryId;
        item.code = code;
        item.name_vi = nameVi;
        item.name_en = nameEn;
        item.price = price;
        item.cost_price = costPrice;
        item.unit = unit;
        item.is_available = isAvailable;
      }
      addFlash(req, 'success', `Đã cập nhật món ${nameVi}`);
    } else {
      const maxSort = store.menuItems.reduce((m, x) => Math.max(m, x.sort_order), 0);
      store.menuItems.push({
        item_id: store.seq.item++,
        category_id: categoryId,
        code,
        name_vi: nameVi,
        name_en: nameEn,
        price,
        cost_price: costPrice,
        unit,
        is_available: isAvailable,
        is_signature: 0,
        vat_rate: 8.0,
        sort_order: maxSort + 1,
      });
      addFlash(req, 'success', `Đã thêm món ${nameVi}`);
    }
    res.redirect('/menu');
  });

  router.post('/menu/items/:id/delete', requirePerm('menu.manage'), (req, res) => {
    if (!verifyCsrf(req, res)) return;
    const id = Number(req.params.id);
    const used = store.saleItems.some((si) => si.item_id === id);
    if (used) {
      const item = store.menuItems.find((m) => m.item_id === id);
      if (item) item.is_available = 0;
      addFlash(req, 'warn', 'Món đã có giao dịch nên được chuyển sang trạng thái ngừng bán thay vì xoá.');
    } else {
      store.menuItems = store.menuItems.filter((m) => m.item_id !== id);
      addFlash(req, 'success', 'Đã xoá món khỏi thực đơn.');
    }
    res.redirect('/menu');
  });

  router.post('/menu/stock', requirePerm('inventory.manage'), (req, res) => {
    if (!verifyCsrf(req, res)) return;
    const id = Number(req.body.ingredient_id ?? 0);
    const stockQty = Number(req.body.stock_qty ?? 0) || 0;
    const minQty = Number(req.body.min_qty ?? 0) || 0;
    const unitCost = Number(req.body.unit_cost ?? 0) || 0;
    const expiryDate = String(req.body.expiry_date ?? '').trim() || null;

    if (id > 0) {
      const ing = store.ingredients.find((g) => g.ingredient_id === id);
      if (ing) {
        ing.stock_qty = stockQty;
        ing.min_qty = minQty;
        ing.unit_cost = unitCost;
        ing.expiry_date = expiryDate;
      }
      addFlash(req, 'success', 'Đã cập nhật tồn kho nguyên vật liệu.');
    } else {
      const name = String(req.body.name ?? '').trim();
      if (name !== '') {
        store.ingredients.push({
          ingredient_id: store.seq.ingredient++,
          name,
          unit: String(req.body.unit ?? 'kg').trim() || 'kg',
          stock_qty: stockQty,
          min_qty: minQty,
          unit_cost: unitCost,
          expiry_date: expiryDate,
        });
        addFlash(req, 'success', `Đã thêm nguyên vật liệu ${name}`);
      }
    }
    res.redirect('/menu');
  });

  // Customers (CRM)
  router.get('/customers', requireLogin, (req, res) => {
    const lang = getLang(req);
    const q = String(req.query.q ?? '').trim();
    const ql = q.toLowerCase();
    const rows = store.customers
      .filter((c) => !q || c.name.toLowerCase().includes(ql) || (c.phone ?? '').toLowerCase().includes(ql))
      .map((c) => {
        const paid = store.sales.filter((s) => s.customer_id === c.customer_id && s.status === 'paid');
        return {
          ...c,
          visits: paid.length,
          spent: paid.reduce((a, s) => a + s.total_amount, 0),
        };
      })
      .sort((a, b) => (q ? a.name.localeCompare(b.name) : b.loyalty_points - a.loyalty_points));

    renderLayout(req, res, 'customers/index', { title: t(lang, 'nav.customers'), rows, q });
  });

  router.post('/customers', requirePerm('customer.manage'), (req, res) => {
    if (!verifyCsrf(req, res)) return;
    const id = Number(req.body.customer_id ?? 0);
    const name = String(req.body.name ?? '').trim();
    if (!name) {
      addFlash(req, 'error', 'Tên khách hàng không được để trống.');
      res.redirect('/customers');
      return;
    }
    const rawTier = String(req.body.loyalty_tier ?? 'bronze');
    const tier: LoyaltyTier = ['bronze', 'silver', 'gold', 'vip'].includes(rawTier)
      ? (rawTier as LoyaltyTier)
      : 'bronze';
    const phone = String(req.body.phone ?? '').trim();
    const email = String(req.body.email ?? '').trim();
    const roomNo = String(req.body.room_no ?? '').trim() || null;
    const note = String(req.body.note ?? '').trim();

    if (id > 0) {
      const c = store.customers.find((x) => x.customer_id === id);
      if (c) {
        c.name = name;
        c.phone = phone;
        c.email = email;
        c.loyalty_tier = tier;
        c.room_no = roomNo;
        c.note = note;
      }
      addFlash(req, 'success', 'Đã cập nhật hồ sơ khách hàng.');
    } else {
      store.customers.push({
        customer_id: store.seq.customer++,
        name,
        phone,
        email,
        loyalty_tier: tier,
        loyalty_points: 0,
        room_no: roomNo,
        note,
        created_at: nowStr(),
      });
      addFlash(req, 'success', `Đã thêm khách hàng ${name}`);
    }
    res.redirect('/customers');
  });

  router.get('/customers/lookup', requireLogin, (req, res) => {
    const q = String(req.query.q ?? '').trim().toLowerCase();
    const results = store.customers
      .filter((c) => c.name.toLowerCase().includes(q) || (c.phone ?? '').toLowerCase().includes(q))
      .sort((a, b) => a.name.localeCompare(b.name))
      .slice(0, 20)
      .map((c) => ({
        customer_id: c.customer_id,
        name: c.name,
        phone: c.phone,
        loyalty_tier: c.loyalty_tier,
        loyalty_points: c.loyalty_points,
      }));
    res.json({ results });
  });

  router.get('/customers/:id', requireLogin, (req, res) => {
    const id = Number(req.params.id);
    const c = store.customers.find((x) => x.customer_id === id);
    if (!c) {
      addFlash(req, 'error', 'Không tìm thấy khách hàng.');
      res.redirect('/customers');
      return;
    }
    const sales = store.sales
      .filter((s) => s.customer_id === id)
      .sort((a, b) => b.created_at.localeCompare(a.created_at))
      .slice(0, 30)
      .map(enrichSale);
    const topMap = new Map<number, { name_vi: string; qty: number }>();
    for (const s of store.sales.filter((x) => x.customer_id === id)) {
      for (const si of store.saleItems.filter((x) => x.sale_id === s.sale_id)) {
        const m = store.menuItems.find((item) => item.item_id === si.item_id);
        if (!m) continue;
        const cur = topMap.get(m.item_id) ?? { name_vi: m.name_vi, qty: 0 };
        cur.qty += si.quantity;
        topMap.set(m.item_id, cur);
      }
    }
    const top = Array.from(topMap.values()).sort((a, b) => b.qty - a.qty).slice(0, 5);
    renderLayout(req, res, 'customers/detail', { title: c.name, c, sales, top });
  });

  router.post('/customers/:id/loyalty', requirePerm('customer.manage'), (req, res) => {
    if (!verifyCsrf(req, res)) return;
    const id = Number(req.params.id);
    const delta = Number(req.body.delta ?? 0) || 0;
    const c = store.customers.find((x) => x.customer_id === id);
    if (c) {
      c.loyalty_points = Math.max(0, c.loyalty_points + delta);
    }
    addFlash(req, 'success', 'Đã điều chỉnh điểm tích luỹ.');
    res.redirect(`/customers/${id}`);
  });

  // Admin & Guide
  router.get('/admin', requireRole('admin'), (req, res) => {
    const lang = getLang(req);
    const users = store.users.slice().sort((a, b) => a.role.localeCompare(b.role) || a.username.localeCompare(b.username));
    renderLayout(req, res, 'admin/index', {
      title: t(lang, 'nav.admin'),
      users,
      config: {
        driver: 'in-memory',
        store: envGet('APP_STORE_NAME', 'AG POS LAB') === 'KGC POS LAB' ? 'AG POS LAB' : envGet('APP_STORE_NAME', 'AG POS LAB'),
        runtime: process.version,
        tz: Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC',
        base: '/',
      },
    });
  });

  router.post('/admin/users', requireRole('admin'), (req, res) => {
    if (!verifyCsrf(req, res)) return;
    const id = Number(req.body.user_id ?? 0);
    const username = String(req.body.username ?? '').toLowerCase().replace(/[^a-z0-9_]/g, '');
    const fullName = String(req.body.full_name ?? '').trim();
    const rawRole = String(req.body.role ?? 'cashier');
    const role: UserRole = ['admin', 'manager', 'cashier'].includes(rawRole) ? (rawRole as UserRole) : 'cashier';
    const terminal = Math.max(1, Number(req.body.pos_terminal_no ?? 1) || 1);

    if (!username || !fullName) {
      addFlash(req, 'error', 'Tên đăng nhập và họ tên không được để trống.');
      res.redirect('/admin');
      return;
    }

    if (id > 0) {
      const u = store.users.find((x) => x.user_id === id);
      if (u) {
        if (store.users.some((x) => x.username === username && x.user_id !== id)) {
          addFlash(req, 'error', 'Tên đăng nhập đã tồn tại.');
          res.redirect('/admin');
          return;
        }
        u.username = username;
        u.full_name = fullName;
        u.role = role;
        u.pos_terminal_no = terminal;
      }
      addFlash(req, 'success', `Đã cập nhật tài khoản ${username}`);
    } else {
      const password = String(req.body.password ?? '');
      if (password.length < 6) {
        addFlash(req, 'error', 'Mật khẩu tối thiểu 6 ký tự.');
        res.redirect('/admin');
        return;
      }
      if (store.users.some((x) => x.username === username)) {
        addFlash(req, 'error', 'Tên đăng nhập đã tồn tại.');
        res.redirect('/admin');
        return;
      }
      createUser(username, fullName, password, role, terminal);
      addFlash(req, 'success', `Đã tạo tài khoản thực hành ${username}`);
    }
    res.redirect('/admin');
  });

  router.post('/admin/users/:id/reset', requireRole('admin'), (req, res) => {
    if (!verifyCsrf(req, res)) return;
    const id = Number(req.params.id);
    const password = String(req.body.password ?? '');
    if (password.length < 6) {
      addFlash(req, 'error', 'Mật khẩu tối thiểu 6 ký tự.');
      res.redirect('/admin');
      return;
    }
    const u = store.users.find((x) => x.user_id === id);
    if (u) u.password_hash = bcrypt.hashSync(password, 8);
    addFlash(req, 'success', 'Đã đặt lại mật khẩu.');
    res.redirect('/admin');
  });

  router.post('/admin/users/:id/toggle', requireRole('admin'), (req, res) => {
    if (!verifyCsrf(req, res)) return;
    const id = Number(req.params.id);
    if (id === currentUser(req)?.user_id) {
      addFlash(req, 'error', 'Không thể khóa chính tài khoản đang đăng nhập.');
      res.redirect('/admin');
      return;
    }
    const u = store.users.find((x) => x.user_id === id);
    if (u) u.is_active = u.is_active === 1 ? 0 : 1;
    addFlash(req, 'success', 'Đã đổi trạng thái tài khoản.');
    res.redirect('/admin');
  });

  router.post('/admin/reset-demo', requireRole('admin'), (req, res) => {
    if (!verifyCsrf(req, res)) return;
    seedStore();
    delete req.session.uid;
    addFlash(req, 'success', 'Đã đặt lại dữ liệu mẫu cho buổi thực hành mới. Vui lòng đăng nhập lại.');
    res.redirect('/login');
  });

  router.get('/admin/guide', requireLogin, (req, res) => {
    const lang = getLang(req);
    renderLayout(req, res, 'admin/guide', { title: t(lang, 'nav.guide') });
  });

  return router;
}
