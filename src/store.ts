import bcrypt from 'bcryptjs';
import type {
  Area,
  Category,
  Customer,
  DiningTable,
  Ingredient,
  MenuItem,
  Modifier,
  PaymentType,
  Recipe,
  Sale,
  SaleItem,
  Shift,
  User,
  UserRole,
} from './types.js';
import { dateStr, nowStr, shiftDateDays } from './helpers.js';

export interface PosDatabase {
  users: User[];
  areas: Area[];
  diningTables: DiningTable[];
  categories: Category[];
  menuItems: MenuItem[];
  ingredients: Ingredient[];
  recipes: Recipe[];
  modifiers: Modifier[];
  customers: Customer[];
  shifts: Shift[];
  sales: Sale[];
  saleItems: SaleItem[];
  seq: {
    user: number;
    table: number;
    item: number;
    ingredient: number;
    modifier: number;
    customer: number;
    shift: number;
    sale: number;
    saleItem: number;
  };
}

export const store: PosDatabase = {
  users: [],
  areas: [],
  diningTables: [],
  categories: [],
  menuItems: [],
  ingredients: [],
  recipes: [],
  modifiers: [],
  customers: [],
  shifts: [],
  sales: [],
  saleItems: [],
  seq: {
    user: 1,
    table: 1,
    item: 1,
    ingredient: 1,
    modifier: 1,
    customer: 1,
    shift: 1,
    sale: 1,
    saleItem: 1,
  },
};

export function seedStore(): void {
  store.users = [];
  store.areas = [];
  store.diningTables = [];
  store.categories = [];
  store.menuItems = [];
  store.ingredients = [];
  store.recipes = [];
  store.modifiers = [];
  store.customers = [];
  store.shifts = [];
  store.sales = [];
  store.saleItems = [];
  store.seq = {
    user: 1,
    table: 1,
    item: 1,
    ingredient: 1,
    modifier: 1,
    customer: 1,
    shift: 1,
    sale: 1,
    saleItem: 1,
  };

  const hash = bcrypt.hashSync('Abc@12345', 8);
  const now = nowStr();

  // 1) Users
  const seedUsers: Array<[string, string, UserRole, number]> = [
    ['admin', 'Trần Thị Minh Châu', 'admin', 1],
    ['manager', 'Nguyễn Quốc Hùng', 'manager', 1],
    ['cashier', 'Lê Thị Ngọc Hân', 'cashier', 1],
    ['cashier2', 'Phạm Minh Tuấn', 'cashier', 2],
  ];
  const userIdByUsername: Record<string, number> = {};
  for (const [username, fullName, role, term] of seedUsers) {
    const id = store.seq.user++;
    store.users.push({
      user_id: id,
      username,
      password_hash: hash,
      full_name: fullName,
      email: `${username}@agc.edu.vn`,
      role,
      pos_terminal_no: term,
      is_active: 1,
      last_login_at: null,
      created_at: now,
    });
    userIdByUsername[username] = id;
  }

  // 2) Areas & Dining Tables
  store.areas = [
    { area_id: 1, name_vi: 'Sảnh nhà hàng', name_en: 'Main dining hall', sort_order: 1 },
    { area_id: 2, name_vi: 'Sân vườn', name_en: 'Garden terrace', sort_order: 2 },
    { area_id: 3, name_vi: 'Phòng VIP', name_en: 'VIP rooms', sort_order: 3 },
    { area_id: 4, name_vi: 'Quầy bar', name_en: 'Bar counter', sort_order: 4 },
  ];

  const pad2 = (n: number) => String(n).padStart(2, '0');
  const pushTable = (areaId: number, code: string, capacity: number) => {
    store.diningTables.push({
      table_id: store.seq.table++,
      area_id: areaId,
      table_code: code,
      capacity,
      status: 'free',
      merged_into: null,
      note: null,
    });
  };
  for (let i = 1; i <= 8; i++) pushTable(1, `A${pad2(i)}`, i <= 4 ? 4 : 6);
  for (let i = 1; i <= 6; i++) pushTable(2, `G${pad2(i)}`, 4);
  for (let i = 1; i <= 4; i++) pushTable(3, `VIP${pad2(i)}`, 10);
  for (let i = 1; i <= 6; i++) pushTable(4, `B${pad2(i)}`, 2);

  // 3) Categories
  store.categories = [
    { category_id: 1, code: 'khai_vi', name_vi: 'Khai vị', name_en: 'Starters', icon: 'leaf', sort_order: 1 },
    { category_id: 2, code: 'mon_chinh', name_vi: 'Món chính', name_en: 'Main courses', icon: 'flame', sort_order: 2 },
    { category_id: 3, code: 'trang_mieng', name_vi: 'Tráng miệng', name_en: 'Desserts', icon: 'check', sort_order: 3 },
    { category_id: 4, code: 'do_uong', name_vi: 'Đồ uống', name_en: 'Beverages', icon: 'receipt', sort_order: 4 },
    { category_id: 5, code: 'ruou_cocktail', name_vi: 'Rượu & Cocktail', name_en: 'Wine & cocktails', icon: 'grid', sort_order: 5 },
    { category_id: 6, code: 'combo', name_vi: 'Combo tiệc', name_en: 'Set menus', icon: 'users', sort_order: 6 },
  ];

  // 4) Menu items
  const items: Array<[number, string, string, string, number, string, number]> = [
    [1, 'KV01', 'Gỏi cuốn tôm thịt', 'Shrimp & pork spring rolls', 65000, 'phần', 1],
    [1, 'KV02', 'Chả giò rế hải sản', 'Seafood net spring rolls', 85000, 'phần', 0],
    [1, 'KV03', 'Súp măng cua', 'Crab & asparagus soup', 75000, 'chén', 0],
    [1, 'KV04', 'Salad cá ngừ', 'Tuna salad', 95000, 'phần', 0],
    [2, 'MC01', 'Lẩu thái hải sản', 'Thai seafood hotpot', 420000, 'nồi', 1],
    [2, 'MC02', 'Cá lóc kho tộ', 'Braised snakehead fish', 185000, 'phần', 1],
    [2, 'MC03', 'Sườn nướng mật ong', 'Honey glazed ribs', 215000, 'phần', 0],
    [2, 'MC04', 'Bò lúc lắc', 'Shaking beef', 265000, 'phần', 1],
    [2, 'MC05', 'Cơm chiên hải sản', 'Seafood fried rice', 120000, 'phần', 0],
    [2, 'MC06', 'Phở bò đặc biệt', 'Special beef pho', 98000, 'tô', 0],
    [2, 'MC07', 'Gà nướng muối ớt', 'Salt & chili grilled chicken', 245000, 'phần', 0],
    [2, 'MC08', 'Rau muống xào tỏi', 'Garlic water spinach', 55000, 'phần', 0],
    [3, 'TM01', 'Chè ba màu', 'Three-colour chè', 35000, 'ly', 0],
    [3, 'TM02', 'Bánh flan caramel', 'Caramel flan', 40000, 'phần', 0],
    [3, 'TM03', 'Trái cây thập cẩm', 'Seasonal fruit platter', 85000, 'phần', 1],
    [4, 'DU01', 'Trà đào cam sả', 'Peach tea with lemongrass', 45000, 'ly', 1],
    [4, 'DU02', 'Cà phê sữa đá', 'Iced milk coffee', 30000, 'ly', 0],
    [4, 'DU03', 'Nước chanh dây', 'Passion fruit juice', 38000, 'ly', 0],
    [4, 'DU04', 'Bia Tiger lon', 'Tiger beer (can)', 35000, 'lon', 0],
    [4, 'DU05', 'Nước suối Aquafina', 'Aquafina water', 15000, 'chai', 0],
    [4, 'DU06', 'Sinh tố bơ', 'Avocado smoothie', 48000, 'ly', 0],
    [5, 'RU01', 'Vang đỏ Chile', 'Chilean red wine', 650000, 'chai', 1],
    [5, 'RU02', 'Mojito chanh bạc hà', 'Mojito', 95000, 'ly', 1],
    [5, 'RU03', 'Pina colada', 'Pina colada', 110000, 'ly', 0],
    [6, 'CB01', 'Combo tiệc gia đình 04 người', 'Family set for 4', 850000, 'combo', 1],
    [6, 'CB02', 'Combo hội nghị 10 người', 'Conference set for 10', 2900000, 'combo', 0],
  ];
  items.forEach(([catId, code, nameVi, nameEn, price, unit, isSig], idx) => {
    const cost = Math.round((price * 0.38) / 1000) * 1000;
    store.menuItems.push({
      item_id: store.seq.item++,
      category_id: catId,
      code,
      name_vi: nameVi,
      name_en: nameEn,
      price,
      cost_price: cost,
      unit,
      is_available: 1,
      is_signature: isSig,
      vat_rate: 8.0,
      sort_order: idx + 1,
    });
  });

  // 5) Ingredients
  const ings: Array<[string, string, number, number, number]> = [
    ['Tôm sú tươi', 'kg', 18.5, 5, 280000],
    ['Thịt ba chỉ', 'kg', 26, 8, 145000],
    ['Cá lóc', 'kg', 12, 4, 75000],
    ['Bò Úc fillet', 'kg', 9.5, 3, 520000],
    ['Gạo thơm ST25', 'kg', 120, 30, 26000],
    ['Rau muống', 'kg', 15, 5, 18000],
    ['Bia Tiger lon', 'lon', 240, 48, 26000],
    ['Vang đỏ Chile', 'chai', 36, 12, 320000],
    ['Trà đào hộp', 'hộp', 48, 10, 65000],
    ['Dầu ăn', 'lít', 40, 10, 42000],
  ];
  ings.forEach(([name, unit, stockQty, minQty, unitCost], idx) => {
    store.ingredients.push({
      ingredient_id: store.seq.ingredient++,
      name,
      unit,
      stock_qty: stockQty,
      min_qty: minQty,
      unit_cost: unitCost,
      expiry_date: dateStr(shiftDateDays(new Date(), 30 + idx * 15)),
    });
  });

  // 6) Recipes
  const recipes: Array<[string, string, number]> = [
    ['MC01', 'Tôm sú tươi', 0.4], ['MC01', 'Rau muống', 0.3],
    ['MC02', 'Cá lóc', 0.6],
    ['MC04', 'Bò Úc fillet', 0.25],
    ['MC05', 'Gạo thơm ST25', 0.2],
    ['MC08', 'Rau muống', 0.4], ['MC08', 'Dầu ăn', 0.02],
    ['DU04', 'Bia Tiger lon', 1], ['RU01', 'Vang đỏ Chile', 1], ['DU01', 'Trà đào hộp', 0.05],
  ];
  for (const [code, ingName, qty] of recipes) {
    const item = store.menuItems.find((m) => m.code === code);
    const ing = store.ingredients.find((g) => g.name === ingName);
    if (item && ing) {
      store.recipes.push({ item_id: item.item_id, ingredient_id: ing.ingredient_id, qty });
    }
  }

  // 7) Modifiers
  const mods: Array<[string, string, number]> = [
    ['Ít cay', 'Less spicy', 0], ['Không cay', 'No chili', 0], ['Nhiều cay', 'Extra spicy', 0],
    ['Không đá', 'No ice', 0], ['Ít đường', 'Less sugar', 0], ['Không hành', 'No onion', 0],
    ['Thêm phô mai', 'Extra cheese', 15000], ['Thêm trứng', 'Extra egg', 10000], ['Làm nóng', 'Served hot', 0],
  ];
  mods.forEach(([nameVi, nameEn, priceDelta], idx) => {
    store.modifiers.push({
      modifier_id: store.seq.modifier++,
      name_vi: nameVi,
      name_en: nameEn,
      price_delta: priceDelta,
      sort_order: idx + 1,
    });
  });

  // 8) Customers
  const custs: Array<[string, string, 'bronze' | 'silver' | 'gold' | 'vip', number, string | null]> = [
    ['Nguyễn Hoàng Nam', '0912345678', 'gold', 320, null],
    ['Trần Thị Lan', '0907654321', 'silver', 150, null],
    ['Công ty Du lịch An Giang Tour', '0296388888', 'vip', 1250, null],
    ['David Miller', '+84901234567', 'bronze', 20, '1205'],
    ['Phạm Thu Hà', '0933112233', 'bronze', 45, '806'],
    ['Khách đoàn Hội nghị AG', '0296399999', 'vip', 860, null],
  ];
  for (const [name, phone, tier, points, roomNo] of custs) {
    store.customers.push({
      customer_id: store.seq.customer++,
      name,
      phone,
      email: null,
      loyalty_tier: tier,
      loyalty_points: points,
      room_no: roomNo,
      note: null,
      created_at: now,
    });
  }

  // 9) Sample closed shift & sample paid bills
  const yesterday = dateStr(shiftDateDays(new Date(), -1));
  const sampleShiftId = store.seq.shift++;
  store.shifts.push({
    shift_id: sampleShiftId,
    user_id: userIdByUsername.cashier,
    terminal_no: 1,
    opened_at: `${yesterday} 08:00:00`,
    closed_at: `${yesterday} 15:00:00`,
    opening_cash: 500000,
    closing_cash: 4285000,
    counted_cash: 4285000,
    difference: 0,
    status: 'closed',
    note: null,
  });

  const samples: Array<[string, string, string, number, number, Array<[string, number]>, number, PaymentType]> = [
    ['P250001', 'A01', 'Nguyễn Hoàng Nam', userIdByUsername.cashier, 2, [['KV01', 2], ['MC04', 1], ['DU01', 2]], 0, 'cash'],
    ['P250002', 'A02', 'Trần Thị Lan', userIdByUsername.cashier2, 4, [['MC01', 1], ['DU04', 4], ['TM03', 1]], 10, 'card_domestic'],
    ['P250003', 'A03', 'Công ty Du lịch An Giang Tour', userIdByUsername.manager, 2, [['MC02', 1], ['DU02', 2]], 0, 'card_intl'],
    ['P250004', 'A04', 'David Miller', userIdByUsername.admin, 3, [['CB01', 1], ['RU02', 2]], 5, 'transfer'],
    ['P250005', 'A05', 'Phạm Thu Hà', userIdByUsername.cashier, 1, [['MC06', 1], ['DU05', 1]], 0, 'cash'],
  ];

  const baseTime = new Date(`${yesterday}T12:00:00`).getTime();
  samples.forEach(([bill, tableCode, custName, userId, guests, lines, dpct, pay], idx) => {
    const tbl = store.diningTables.find((t) => t.table_code === tableCode);
    const cust = store.customers.find((c) => c.name === custName);
    let subtotal = 0;
    const details: Array<[number, number, number]> = [];
    for (const [code, qty] of lines) {
      const item = store.menuItems.find((m) => m.code === code);
      if (!item) continue;
      details.push([item.item_id, qty, item.price]);
      subtotal += item.price * qty;
    }
    const disc = Math.round((subtotal * dpct) / 100);
    const vat = Math.round((subtotal - disc) * 0.08);
    const total = subtotal - disc + vat;
    const time = nowStr(new Date(baseTime + idx * 1800 * 1000));
    const saleId = store.seq.sale++;
    store.sales.push({
      sale_id: saleId,
      bill_no: bill,
      transaction_no: idx + 1,
      sale_type: 'pos',
      table_id: tbl ? tbl.table_id : null,
      customer_id: cust ? cust.customer_id : null,
      user_id: userId,
      shift_id: sampleShiftId,
      terminal_no: 1,
      guests,
      subtotal,
      discount_pct: dpct,
      discount_amt: disc,
      vat_amt: vat,
      service_amt: 0,
      total_amount: total,
      deposit_amt: total,
      payment_type: pay,
      status: 'paid',
      delivery_at: null,
      delivery_to: null,
      note: null,
      created_at: time,
      paid_at: time,
      void_at: null,
      void_by: null,
      void_reason: null,
      parent_sale_id: null,
    });
    for (const [itemId, qty, price] of details) {
      store.saleItems.push({
        sale_item_id: store.seq.saleItem++,
        sale_id: saleId,
        item_id: itemId,
        quantity: qty,
        unit_price: price,
        modifier_note: null,
        is_returned: 0,
        created_at: time,
      });
    }
  });
}

// Initialize on startup
seedStore();
