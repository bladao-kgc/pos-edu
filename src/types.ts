export type UserRole = 'admin' | 'manager' | 'cashier';
export type TableStatus = 'free' | 'occupied' | 'reserved' | 'merged';
export type SaleType = 'pos' | 'hold' | 'delivery';
export type SaleStatus = 'open' | 'paid' | 'void' | 'returned';
export type PaymentType = 'cash' | 'card_domestic' | 'card_intl' | 'transfer' | 'room';
export type LoyaltyTier = 'bronze' | 'silver' | 'gold' | 'vip';

export interface User {
  user_id: number;
  username: string;
  password_hash: string;
  full_name: string;
  email: string | null;
  role: UserRole;
  pos_terminal_no: number;
  is_active: number;
  last_login_at: string | null;
  created_at: string;
}

export interface Area {
  area_id: number;
  name_vi: string;
  name_en: string;
  sort_order: number;
}

export interface DiningTable {
  table_id: number;
  area_id: number;
  table_code: string;
  capacity: number;
  status: TableStatus;
  merged_into: number | null;
  note: string | null;
}

export interface Category {
  category_id: number;
  code: string;
  name_vi: string;
  name_en: string;
  icon: string;
  sort_order: number;
}

export interface MenuItem {
  item_id: number;
  category_id: number;
  code: string;
  name_vi: string;
  name_en: string;
  price: number;
  cost_price: number;
  unit: string;
  is_available: number;
  is_signature: number;
  vat_rate: number;
  sort_order: number;
}

export interface Ingredient {
  ingredient_id: number;
  name: string;
  unit: string;
  stock_qty: number;
  min_qty: number;
  unit_cost: number;
  expiry_date: string | null;
}

export interface Recipe {
  item_id: number;
  ingredient_id: number;
  qty: number;
}

export interface Modifier {
  modifier_id: number;
  name_vi: string;
  name_en: string;
  price_delta: number;
  sort_order: number;
}

export interface Customer {
  customer_id: number;
  name: string;
  phone: string | null;
  email: string | null;
  loyalty_tier: LoyaltyTier;
  loyalty_points: number;
  room_no: string | null;
  note: string | null;
  created_at: string;
}

export interface Shift {
  shift_id: number;
  user_id: number;
  terminal_no: number;
  opened_at: string;
  closed_at: string | null;
  opening_cash: number;
  closing_cash: number | null;
  counted_cash: number | null;
  difference: number | null;
  status: 'open' | 'closed';
  note: string | null;
}

export interface Sale {
  sale_id: number;
  bill_no: string | null;
  transaction_no: number | null;
  sale_type: SaleType;
  table_id: number | null;
  customer_id: number | null;
  user_id: number;
  shift_id: number | null;
  terminal_no: number;
  guests: number;
  subtotal: number;
  discount_pct: number;
  discount_amt: number;
  vat_amt: number;
  service_amt: number;
  total_amount: number;
  deposit_amt: number;
  payment_type: PaymentType | null;
  status: SaleStatus;
  delivery_at: string | null;
  delivery_to: string | null;
  note: string | null;
  created_at: string;
  paid_at: string | null;
  void_at: string | null;
  void_by: number | null;
  void_reason: string | null;
  parent_sale_id: number | null;
}

export interface SaleItem {
  sale_item_id: number;
  sale_id: number;
  item_id: number;
  quantity: number;
  unit_price: number;
  modifier_note: string | null;
  is_returned: number;
  created_at: string;
}

export interface SaleItemView extends SaleItem {
  code: string;
  name_vi: string;
  name_en: string;
  unit: string;
}

export interface KitchenSlip {
  at: string;
  items: SaleItemView[];
}

export interface FlashMessage {
  type: 'success' | 'error' | 'warn' | 'info';
  message: string;
}
