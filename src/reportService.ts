import { store } from './store.js';
import { enrichSale } from './orderService.js';

export interface StaffSummaryRow {
  full_name: string;
  bills: number;
  total: number;
  cash: number;
  card: number;
  transfer: number;
  room: number;
}

export interface PaySummaryRow {
  payment_type: string;
  cnt: number;
  total: number;
}

export interface ReportSummary {
  from: string;
  to: string;
  staff: StaffSummaryRow[];
  pay: PaySummaryRow[];
  totals: { bills: number; total: number; discount: number; vat: number; guests: number };
  voids: number;
  void_amount: number;
  returns: number;
  return_amount: number;
  transactions: ReturnType<typeof enrichSale>[];
  net: number;
}

export function datePart(dt: string | null | undefined): string {
  return dt ? dt.slice(0, 10) : '';
}

export function expectedCashForShift(shiftId: number): number {
  return store.sales
    .filter(
      (s) =>
        s.shift_id === shiftId &&
        s.payment_type === 'cash' &&
        s.sale_type === 'pos' &&
        (s.status === 'paid' || s.status === 'returned')
    )
    .reduce((acc, s) => acc + s.total_amount + s.deposit_amt, 0);
}

export function buildSummary(from: string, to: string, terminal = 0): ReportSummary {
  const paidSales = store.sales.filter((s) => {
    if (s.status !== 'paid' || s.sale_type !== 'pos') return false;
    const d = datePart(s.paid_at);
    if (d < from || d > to) return false;
    if (terminal > 0 && s.terminal_no !== terminal) return false;
    return true;
  });

  const staffMap = new Map<number, StaffSummaryRow>();
  const payMap = new Map<string, PaySummaryRow>();
  let totalDiscount = 0;
  let totalVat = 0;

  for (const s of paidSales) {
    const val = s.total_amount + s.deposit_amt;
    totalDiscount += s.discount_amt;
    totalVat += s.vat_amt;

    const u = store.users.find((x) => x.user_id === s.user_id);
    const curStaff = staffMap.get(s.user_id) ?? {
      full_name: u?.full_name ?? 'N/A',
      bills: 0,
      total: 0,
      cash: 0,
      card: 0,
      transfer: 0,
      room: 0,
    };
    curStaff.bills += 1;
    curStaff.total += val;
    if (s.payment_type === 'cash') curStaff.cash += val;
    else if (s.payment_type === 'card_domestic' || s.payment_type === 'card_intl') curStaff.card += val;
    else if (s.payment_type === 'transfer') curStaff.transfer += val;
    else if (s.payment_type === 'room') curStaff.room += val;
    staffMap.set(s.user_id, curStaff);

    if (s.payment_type) {
      const curPay = payMap.get(s.payment_type) ?? { payment_type: s.payment_type, cnt: 0, total: 0 };
      curPay.cnt += 1;
      curPay.total += val;
      payMap.set(s.payment_type, curPay);
    }
  }

  const staff = Array.from(staffMap.values()).sort((a, b) => b.total - a.total);
  const pay = Array.from(payMap.values());
  const bills = staff.reduce((acc, r) => acc + r.bills, 0);
  const total = staff.reduce((acc, r) => acc + r.total, 0);

  const voidSales = store.sales.filter((s) => {
    if (s.status !== 'void') return false;
    const d = datePart(s.created_at);
    return d >= from && d <= to;
  });
  const voidAmount = voidSales.reduce((acc, s) => acc + s.total_amount, 0);

  const returnSales = store.sales.filter((s) => {
    if (s.status !== 'returned') return false;
    const d = datePart(s.created_at);
    return d >= from && d <= to;
  });
  const returnAmount = returnSales.reduce((acc, s) => acc + -s.total_amount, 0);

  const transactions = paidSales
    .slice()
    .sort((a, b) => (b.paid_at ?? '').localeCompare(a.paid_at ?? ''))
    .slice(0, 50)
    .map(enrichSale);

  return {
    from,
    to,
    staff,
    pay,
    totals: { bills, total, discount: totalDiscount, vat: totalVat, guests: 0 },
    voids: voidSales.length,
    void_amount: voidAmount,
    returns: returnSales.length,
    return_amount: returnAmount,
    transactions,
    net: total - returnAmount,
  };
}
