import { store } from './store.js';
import { nowStr, yymmdd } from './helpers.js';
import type { PaymentType, Sale, SaleItemView, SaleType } from './types.js';

export const SERVICE_RATE = 0.0;
export const VAT_RATE = 0.08;

export interface EnrichedSale extends Sale {
  table_code: string | null;
  capacity: number | null;
  area_name: string | null;
  area_en: string | null;
  staff: string;
  customer_name: string | null;
  customer_phone: string | null;
  loyalty_tier: string | null;
}

export function enrichSale(sale: Sale): EnrichedSale {
  const table = sale.table_id ? store.diningTables.find((t) => t.table_id === sale.table_id) : undefined;
  const area = table ? store.areas.find((a) => a.area_id === table.area_id) : undefined;
  const user = store.users.find((u) => u.user_id === sale.user_id);
  const cust = sale.customer_id ? store.customers.find((c) => c.customer_id === sale.customer_id) : undefined;
  return {
    ...sale,
    table_code: table?.table_code ?? null,
    capacity: table?.capacity ?? null,
    area_name: area?.name_vi ?? null,
    area_en: area?.name_en ?? null,
    staff: user?.full_name ?? 'N/A',
    customer_name: cust?.name ?? null,
    customer_phone: cust?.phone ?? null,
    loyalty_tier: cust?.loyalty_tier ?? null,
  };
}

export function openOrders(): Array<EnrichedSale & { items: number }> {
  return store.sales
    .filter((s) => s.status === 'open')
    .sort((a, b) => b.created_at.localeCompare(a.created_at))
    .map((s) => {
      const itemsQty = store.saleItems
        .filter((si) => si.sale_id === s.sale_id)
        .reduce((acc, si) => acc + si.quantity, 0);
      return { ...enrichSale(s), items: itemsQty };
    });
}

export function findSale(saleId: number): EnrichedSale | null {
  const s = store.sales.find((x) => x.sale_id === saleId);
  return s ? enrichSale(s) : null;
}

export function getSaleItems(saleId: number): SaleItemView[] {
  return store.saleItems
    .filter((si) => si.sale_id === saleId)
    .sort((a, b) => a.sale_item_id - b.sale_item_id)
    .map((si) => {
      const item = store.menuItems.find((m) => m.item_id === si.item_id);
      return {
        ...si,
        code: item?.code ?? '',
        name_vi: item?.name_vi ?? '',
        name_en: item?.name_en ?? '',
        unit: item?.unit ?? 'phần',
      };
    });
}

export function openOrderForTable(tableId: number): Sale | null {
  const found = store.sales
    .filter((s) => s.table_id === tableId && s.status === 'open' && s.sale_type === 'pos')
    .sort((a, b) => b.sale_id - a.sale_id)[0];
  return found ?? null;
}

export function terminalOf(userId: number): number {
  return store.users.find((u) => u.user_id === userId)?.pos_terminal_no ?? 1;
}

export function currentShiftId(userId: number): number | null {
  const openShift = store.shifts
    .filter((sh) => sh.user_id === userId && sh.status === 'open')
    .sort((a, b) => b.shift_id - a.shift_id)[0];
  return openShift ? openShift.shift_id : null;
}

export function createSale(
  tableId: number | null,
  userId: number,
  guests = 2,
  customerId: number | null = null,
  type: SaleType = 'pos'
): number {
  const saleId = store.seq.sale++;
  store.sales.push({
    sale_id: saleId,
    bill_no: null,
    transaction_no: null,
    sale_type: type,
    table_id: tableId || null,
    customer_id: customerId,
    user_id: userId,
    shift_id: currentShiftId(userId),
    terminal_no: terminalOf(userId),
    guests: Math.max(1, guests),
    subtotal: 0,
    discount_pct: 0,
    discount_amt: 0,
    vat_amt: 0,
    service_amt: 0,
    total_amount: 0,
    deposit_amt: 0,
    payment_type: null,
    status: 'open',
    delivery_at: null,
    delivery_to: null,
    note: null,
    created_at: nowStr(),
    paid_at: null,
    void_at: null,
    void_by: null,
    void_reason: null,
    parent_sale_id: null,
  });
  if (tableId) {
    const tbl = store.diningTables.find((t) => t.table_id === tableId);
    if (tbl) tbl.status = 'occupied';
  }
  return saleId;
}

export function recalc(saleId: number): { subtotal: number; discount: number; service: number; vat: number; total: number } {
  const sale = store.sales.find((s) => s.sale_id === saleId);
  const sub = store.saleItems
    .filter((si) => si.sale_id === saleId)
    .reduce((acc, si) => acc + si.quantity * si.unit_price, 0);
  const pct = sale ? sale.discount_pct : 0;
  const disc = Math.round((sub * pct) / 100);
  const service = Math.round((sub - disc) * SERVICE_RATE);
  const vat = Math.round((sub - disc + service) * VAT_RATE);
  const total = sub - disc + service + vat;
  if (sale) {
    sale.subtotal = sub;
    sale.discount_amt = disc;
    sale.service_amt = service;
    sale.vat_amt = vat;
    sale.total_amount = total;
  }
  return { subtotal: sub, discount: disc, service, vat, total };
}

export function addItem(saleId: number, itemId: number, qty: number, modifierNote = ''): void {
  const item = store.menuItems.find((m) => m.item_id === itemId && m.is_available === 1);
  if (!item) return;

  if (modifierNote === '') {
    const existing = store.saleItems.find(
      (si) => si.sale_id === saleId && si.item_id === itemId && si.modifier_note === null
    );
    if (existing) {
      existing.quantity += qty;
      recalc(saleId);
      return;
    }
  }
  store.saleItems.push({
    sale_item_id: store.seq.saleItem++,
    sale_id: saleId,
    item_id: itemId,
    quantity: qty,
    unit_price: item.price,
    modifier_note: modifierNote !== '' ? modifierNote : null,
    is_returned: 0,
    created_at: nowStr(),
  });
  recalc(saleId);
}

export function setQty(saleId: number, saleItemId: number, qty: number): void {
  if (qty <= 0) {
    removeItem(saleId, saleItemId);
    return;
  }
  const si = store.saleItems.find((x) => x.sale_item_id === saleItemId && x.sale_id === saleId);
  if (si) {
    si.quantity = qty;
    recalc(saleId);
  }
}

export function removeItem(saleId: number, saleItemId: number): void {
  store.saleItems = store.saleItems.filter((x) => !(x.sale_item_id === saleItemId && x.sale_id === saleId));
  recalc(saleId);
}

export function setDiscount(saleId: number, pct: number): void {
  const clamped = Math.max(0, Math.min(100, pct));
  const sale = store.sales.find((s) => s.sale_id === saleId);
  if (sale) {
    sale.discount_pct = clamped;
    recalc(saleId);
  }
}

export function nextBillNo(): string {
  const prefix = `P${yymmdd()}`;
  const matching = store.sales
    .map((s) => s.bill_no)
    .filter((b): b is string => Boolean(b && b.startsWith(prefix)))
    .sort()
    .reverse();
  const last = matching[0] ?? '';
  const n = last ? parseInt(last.slice(-4), 10) + 1 : 1;
  return `${prefix}${String(n).padStart(4, '0')}`;
}

function deductStock(saleId: number): void {
  const qtyByItem = new Map<number, number>();
  for (const si of store.saleItems.filter((x) => x.sale_id === saleId)) {
    qtyByItem.set(si.item_id, (qtyByItem.get(si.item_id) ?? 0) + si.quantity);
  }
  for (const [itemId, qty] of qtyByItem.entries()) {
    for (const r of store.recipes.filter((rec) => rec.item_id === itemId)) {
      const ing = store.ingredients.find((g) => g.ingredient_id === r.ingredient_id);
      if (ing) {
        ing.stock_qty = Math.max(0, ing.stock_qty - r.qty * qty);
      }
    }
  }
}

function restock(saleId: number): void {
  for (const si of store.saleItems.filter((x) => x.sale_id === saleId)) {
    for (const r of store.recipes.filter((rec) => rec.item_id === si.item_id)) {
      const ing = store.ingredients.find((g) => g.ingredient_id === r.ingredient_id);
      if (ing) {
        ing.stock_qty += r.qty * Math.abs(si.quantity);
      }
    }
  }
}

export function paySale(
  saleId: number,
  paymentType: PaymentType,
  cashReceived = 0,
  customerId: number | null = null
): { ok: true; bill_no: string; sale_id: number; cash_change: number } | { ok: false; error: string } {
  const sale = store.sales.find((s) => s.sale_id === saleId);
  if (!sale || sale.status !== 'open') {
    return { ok: false, error: 'Hóa đơn không ở trạng thái mở.' };
  }
  const items = getSaleItems(saleId);
  if (items.length === 0) {
    return { ok: false, error: 'Hóa đơn chưa có món, không thể thanh toán.' };
  }
  const totals = recalc(saleId);
  if (paymentType === 'cash' && cashReceived > 0 && cashReceived < totals.total) {
    return { ok: false, error: 'Tiền khách đưa chưa đủ tổng thanh toán.' };
  }

  const billNo = sale.bill_no || nextBillNo();
  const maxTx = store.sales.reduce((m, s) => Math.max(m, s.transaction_no ?? 0), 0);
  sale.bill_no = billNo;
  sale.transaction_no = maxTx + 1;
  sale.status = 'paid';
  sale.sale_type = 'pos';
  sale.payment_type = paymentType;
  sale.paid_at = nowStr();
  if (customerId) sale.customer_id = customerId;
  sale.shift_id = sale.shift_id || currentShiftId(sale.user_id);
  sale.deposit_amt = 0;

  deductStock(saleId);

  if (sale.table_id) {
    const tbl = store.diningTables.find((t) => t.table_id === sale.table_id);
    if (tbl) tbl.status = 'free';
    for (const m of store.diningTables.filter((t) => t.merged_into === sale.table_id)) {
      m.status = 'free';
      m.merged_into = null;
    }
  }

  const finalCustId = customerId || sale.customer_id;
  if (finalCustId) {
    const cust = store.customers.find((c) => c.customer_id === finalCustId);
    if (cust) {
      cust.loyalty_points += Math.floor(totals.total / 10000);
    }
  }

  return {
    ok: true,
    bill_no: billNo,
    sale_id: saleId,
    cash_change: Math.max(0, cashReceived - totals.total),
  };
}

export function splitSale(
  saleId: number,
  moveItems: number[],
  newTableId: number | null,
  userId: number
): number | null {
  const sale = store.sales.find((s) => s.sale_id === saleId);
  if (!sale || sale.status !== 'open' || moveItems.length === 0) return null;

  const newId = store.seq.sale++;
  store.sales.push({
    sale_id: newId,
    bill_no: null,
    transaction_no: null,
    sale_type: 'pos',
    table_id: newTableId,
    customer_id: null,
    user_id: userId,
    shift_id: currentShiftId(userId),
    terminal_no: terminalOf(userId),
    guests: 1,
    subtotal: 0,
    discount_pct: 0,
    discount_amt: 0,
    vat_amt: 0,
    service_amt: 0,
    total_amount: 0,
    deposit_amt: 0,
    payment_type: null,
    status: 'open',
    delivery_at: null,
    delivery_to: null,
    note: null,
    created_at: nowStr(),
    paid_at: null,
    void_at: null,
    void_by: null,
    void_reason: null,
    parent_sale_id: null,
  });

  const moveSet = new Set(moveItems);
  for (const si of store.saleItems) {
    if (si.sale_id === saleId && moveSet.has(si.sale_item_id)) {
      si.sale_id = newId;
    }
  }
  if (newTableId) {
    const tbl = store.diningTables.find((t) => t.table_id === newTableId);
    if (tbl) tbl.status = 'occupied';
  }
  recalc(saleId);
  recalc(newId);
  return newId;
}

export function voidSale(saleId: number, managerId: number, reason: string): { ok: boolean; error?: string } {
  const sale = store.sales.find((s) => s.sale_id === saleId);
  if (!sale) return { ok: false, error: 'Không tìm thấy hóa đơn.' };
  if (sale.status === 'void') return { ok: false, error: 'Hóa đơn đã được hủy trước đó.' };
  if (sale.status === 'returned') return { ok: false, error: 'Không thể hủy phiếu trả hàng.' };
  // Chỉ hóa đơn đã thanh toán mới đã trừ kho; hóa đơn đang mở chưa trừ kho nên không hoàn kho.
  if (sale.status === 'paid') restock(saleId);
  sale.status = 'void';
  sale.void_at = nowStr();
  sale.void_by = managerId;
  sale.void_reason = reason;
  if (sale.table_id) {
    const tbl = store.diningTables.find((t) => t.table_id === sale.table_id);
    if (tbl) tbl.status = 'free';
    for (const m of store.diningTables.filter((t) => t.merged_into === sale.table_id)) {
      m.status = 'free';
      m.merged_into = null;
    }
  }
  return { ok: true };
}

function returnedQtyForItem(origSaleId: number, itemId: number): number {
  const returnSaleIds = new Set(
    store.sales
      .filter((s) => s.parent_sale_id === origSaleId && s.status === 'returned')
      .map((s) => s.sale_id)
  );
  return store.saleItems
    .filter((si) => returnSaleIds.has(si.sale_id) && si.item_id === itemId)
    .reduce((acc, si) => acc + Math.abs(si.quantity), 0);
}

export function createReturn(origSaleId: number, returnQty: Record<number, number>, managerId: number): number | null {
  const orig = store.sales.find((s) => s.sale_id === origSaleId);
  if (!orig || orig.status !== 'paid') return null;

  const returnId = store.seq.sale++;
  const now = nowStr();
  let sub = 0;
  const createdItems: typeof store.saleItems = [];
  const soldByItem = new Map<number, number>();
  for (const si of store.saleItems.filter((x) => x.sale_id === origSaleId)) {
    soldByItem.set(si.item_id, (soldByItem.get(si.item_id) ?? 0) + si.quantity);
  }
  const requestedByItem = new Map<number, number>();

  for (const [siIdStr, qty] of Object.entries(returnQty)) {
    const siId = Number(siIdStr);
    const q = Number(qty);
    if (!Number.isFinite(q) || q <= 0) continue;
    const origItem = store.saleItems.find((si) => si.sale_item_id === siId && si.sale_id === origSaleId);
    if (!origItem) continue;
    const already = returnedQtyForItem(origSaleId, origItem.item_id) + (requestedByItem.get(origItem.item_id) ?? 0);
    const remaining = (soldByItem.get(origItem.item_id) ?? 0) - already;
    const actualQty = Math.min(q, Math.max(0, remaining));
    if (actualQty <= 0) continue;
    requestedByItem.set(origItem.item_id, (requestedByItem.get(origItem.item_id) ?? 0) + actualQty);
    const returnItemId = store.seq.saleItem++;
    createdItems.push({
      sale_item_id: returnItemId,
      sale_id: returnId,
      item_id: origItem.item_id,
      quantity: -actualQty,
      unit_price: origItem.unit_price,
      modifier_note: 'Trả lại',
      is_returned: 0,
      created_at: now,
    });
    sub += actualQty * origItem.unit_price;
  }

  if (sub <= 0) return null;

  const vat = Math.round(sub * VAT_RATE);
  const billNo = `R${yymmdd()}${String(returnId).padStart(4, '0')}`;
  store.sales.push({
    sale_id: returnId,
    bill_no: billNo,
    transaction_no: null,
    sale_type: 'pos',
    table_id: null,
    customer_id: orig.customer_id,
    user_id: managerId,
    shift_id: currentShiftId(managerId),
    terminal_no: terminalOf(managerId),
    guests: 1,
    subtotal: -sub,
    discount_pct: 0,
    discount_amt: 0,
    vat_amt: -vat,
    service_amt: 0,
    total_amount: -(sub + vat),
    deposit_amt: 0,
    payment_type: orig.payment_type,
    status: 'returned',
    delivery_at: null,
    delivery_to: null,
    note: `Trả hàng theo hóa đơn ${orig.bill_no ?? ''}`,
    created_at: now,
    paid_at: now,
    void_at: null,
    void_by: null,
    void_reason: null,
    parent_sale_id: origSaleId,
  });
  store.saleItems.push(...createdItems);
  restock(returnId);
  return returnId;
}
