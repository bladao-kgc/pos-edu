<?php
// database/seed.php — dữ liệu mẫu cho lớp thực hành
return function (PDO $pdo): void {
    $hash = password_hash('Abc@12345', PASSWORD_DEFAULT);
    $now = date('Y-m-d H:i:s');

    // 1) Người dùng
    $users = [
        ['admin', 'Trần Thị Giảng Viên', 'admin', 1],
        ['manager', 'Nguyễn Văn Quản Lý', 'manager', 1],
        ['cashier', 'Lê Thị Thu Ngân', 'cashier', 1],
        ['cashier2', 'Phạm Minh Phục Vụ', 'cashier', 2],
    ];
    $st = $pdo->prepare('INSERT INTO users (username, password_hash, full_name, email, role, pos_terminal_no, is_active, created_at) VALUES (?,?,?,?,?,?,1,?)');
    $userIdByUsername = [];
    foreach ($users as [$u, $name, $role, $term]) {
        $st->execute([$u, $hash, $name, "$u@kgc.edu.vn", $role, $term, $now]);
        $userIdByUsername[$u] = (int)$pdo->lastInsertId();
    }
    $cashierId = $userIdByUsername['cashier'];
    // ID người dùng dùng cho giao dịch mẫu: lấy theo tên đăng nhập, không dùng số cố định
    $managerId = $userIdByUsername['manager'];
    $adminId = $userIdByUsername['admin'];
    $cashier2Id = $userIdByUsername['cashier2'];

    // 2) Khu vực & bàn
    $areas = [
        [1, 'Sảnh nhà hàng', 'Main dining hall', 1],
        [2, 'Sân vườn', 'Garden terrace', 2],
        [3, 'Phòng VIP', 'VIP rooms', 3],
        [4, 'Quầy bar', 'Bar counter', 4],
    ];
    $st = $pdo->prepare('INSERT INTO areas (area_id, name_vi, name_en, sort_order) VALUES (?,?,?,?)');
    foreach ($areas as $a) $st->execute($a);

    $tables = [];
    for ($i = 1; $i <= 8; $i++) $tables[] = [1, 'A' . str_pad((string)$i, 2, '0', STR_PAD_LEFT), $i <= 4 ? 4 : 6];
    for ($i = 1; $i <= 6; $i++) $tables[] = [2, 'G' . str_pad((string)$i, 2, '0', STR_PAD_LEFT), 4];
    for ($i = 1; $i <= 4; $i++) $tables[] = [3, 'VIP' . str_pad((string)$i, 2, '0', STR_PAD_LEFT), 10];
    for ($i = 1; $i <= 6; $i++) $tables[] = [4, 'B' . str_pad((string)$i, 2, '0', STR_PAD_LEFT), 2];
    $st = $pdo->prepare('INSERT INTO dining_tables (area_id, table_code, capacity, status) VALUES (?,?,?,\'free\')');
    foreach ($tables as $t) $st->execute($t);

    // 3) Danh mục món
    $cats = [
        [1, 'khai_vi', 'Khai vị', 'Starters', 'leaf', 1],
        [2, 'mon_chinh', 'Món chính', 'Main courses', 'flame', 2],
        [3, 'trang_mieng', 'Tráng miệng', 'Desserts', 'check', 3],
        [4, 'do_uong', 'Đồ uống', 'Beverages', 'receipt', 4],
        [5, 'ruou_cocktail', 'Rượu & Cocktail', 'Wine & cocktails', 'grid', 5],
        [6, 'combo', 'Combo tiệc', 'Set menus', 'users', 6],
    ];
    $st = $pdo->prepare('INSERT INTO categories (category_id, code, name_vi, name_en, icon, sort_order) VALUES (?,?,?,?,?,?)');
    foreach ($cats as $c) $st->execute($c);

    // 4) Món ăn
    $items = [
        // [cat, code, vi, en, price, unit, signature]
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
    $st = $pdo->prepare('INSERT INTO menu_items (category_id, code, name_vi, name_en, price, cost_price, unit, is_available, is_signature, sort_order) VALUES (?,?,?,?,?,?,?,1,?,?)');
    foreach ($items as $i => $it) {
        $cost = (int)round($it[4] * 0.38 / 1000) * 1000;
        $st->execute([$it[0], $it[1], $it[2], $it[3], $it[4], $cost, $it[5], $it[6], $i + 1]);
    }

    // 5) Nguyên vật liệu
    $ing = [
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
    $st = $pdo->prepare('INSERT INTO ingredients (name, unit, stock_qty, min_qty, unit_cost, expiry_date) VALUES (?,?,?,?,?,?)');
    foreach ($ing as $i => $g) {
        $st->execute([$g[0], $g[1], $g[2], $g[3], $g[4], date('Y-m-d', strtotime('+' . (30 + $i * 15) . ' days'))]);
    }

    // 6) Định lượng (recipe) cho một số món bán chạy
    $recipes = [
        ['MC01', 'Tôm sú tươi', 0.4], ['MC01', 'Rau muống', 0.3],
        ['MC02', 'Cá lóc', 0.6],
        ['MC04', 'Bò Úc fillet', 0.25],
        ['MC05', 'Gạo thơm ST25', 0.2],
        ['MC08', 'Rau muống', 0.4], ['MC08', 'Dầu ăn', 0.02],
        ['DU04', 'Bia Tiger lon', 1], ['RU01', 'Vang đỏ Chile', 1], ['DU01', 'Trà đào hộp', 0.05],
    ];
    $idOf = $pdo->prepare("SELECT item_id FROM menu_items WHERE code = ?");
    $idIng = $pdo->prepare("SELECT ingredient_id FROM ingredients WHERE name = ?");
    $st = $pdo->prepare('INSERT INTO recipe (item_id, ingredient_id, qty) VALUES (?,?,?)');
    foreach ($recipes as [$code, $ingName, $qty]) {
        $idOf->execute([$code]); $itemId = (int)$idOf->fetchColumn();
        $idIng->execute([$ingName]); $ingId = (int)$idIng->fetchColumn();
        if ($itemId && $ingId) $st->execute([$itemId, $ingId, $qty]);
    }

    // 7) Modifier
    $mods = [
        ['Ít cay', 'Less spicy', 0], ['Không cay', 'No chili', 0], ['Nhiều cay', 'Extra spicy', 0],
        ['Không đá', 'No ice', 0], ['Ít đường', 'Less sugar', 0], ['Không hành', 'No onion', 0],
        ['Thêm phô mai', 'Extra cheese', 15000], ['Thêm trứng', 'Extra egg', 10000], ['Làm nóng', 'Served hot', 0],
    ];
    $st = $pdo->prepare('INSERT INTO modifiers (name_vi, name_en, price_delta, sort_order) VALUES (?,?,?,?)');
    foreach ($mods as $i => $m) $st->execute([$m[0], $m[1], $m[2], $i + 1]);

    // 8) Khách hàng
    $cust = [
        ['Nguyễn Hoàng Nam', '0912345678', 'gold', 320, null],
        ['Trần Thị Lan', '0907654321', 'silver', 150, null],
        ['Công ty Du lịch An Giang Tour', '0296388888', 'vip', 1250, null],
        ['David Miller', '+84901234567', 'bronze', 20, '1205'],
        ['Phạm Thu Hà', '0933112233', 'bronze', 45, '806'],
        ['Khách đoàn Hội nghị AG', '0296399999', 'vip', 860, null],
    ];
    $st = $pdo->prepare('INSERT INTO customers (name, phone, loyalty_tier, loyalty_points, room_no, created_at) VALUES (?,?,?,?,?,?)');
    foreach ($cust as $c) $st->execute([$c[0], $c[1], $c[2], $c[3], $c[4], $now]);

    // 9) Ca làm việc mẫu (đã đóng) + giao dịch mẫu để báo cáo có dữ liệu
    $shiftSt = $pdo->prepare('INSERT INTO shifts (user_id, terminal_no, opened_at, closed_at, opening_cash, closing_cash, counted_cash, difference, status) VALUES (?,1,?,?,?,?,?,?,?)');
    $shiftSt->execute([$cashierId, date('Y-m-d 08:00:00', strtotime('-1 day')), date('Y-m-d 15:00:00', strtotime('-1 day')), 500000, 4285000, 4285000, 0, 'closed']);
    $sampleShiftId = (int)$pdo->lastInsertId();

    // shift_id của giao dịch mẫu trỏ tới ca vừa tạo (không phụ thuộc AUTO_INCREMENT)
    $saleSt = $pdo->prepare('INSERT INTO sales (bill_no, transaction_no, sale_type, table_id, customer_id, user_id, shift_id, terminal_no, guests, subtotal, discount_pct, discount_amt, vat_amt, service_amt, total_amount, deposit_amt, payment_type, status, created_at, paid_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    $itemSt = $pdo->prepare('INSERT INTO sale_items (sale_id, item_id, quantity, unit_price, modifier_note, created_at) VALUES (?,?,?,?,?,?)');

    // [bill, bàn (mã), khách (tên), người bán, số khách, món, chiết khấu %, hình thức]
    $samples = [
        ['P250001', 'A01', 'Nguyễn Hoàng Nam', $cashierId, 2, [['KV01', 2], ['MC04', 1], ['DU01', 2]], 0, 'cash'],
        ['P250002', 'A02', 'Trần Thị Lan', $cashier2Id, 4, [['MC01', 1], ['DU04', 4], ['TM03', 1]], 10, 'card_domestic'],
        ['P250003', 'A03', 'Công ty Du lịch An Giang Tour', $managerId, 2, [['MC02', 1], ['DU02', 2]], 0, 'card_intl'],
        ['P250004', 'A04', 'David Miller', $adminId, 3, [['CB01', 1], ['RU02', 2]], 5, 'transfer'],
        ['P250005', 'A05', 'Phạm Thu Hà', $cashierId, 1, [['MC06', 1], ['DU05', 1]], 0, 'cash'],
    ];
    // Tra cứu theo mã/tên để không phụ thuộc ID cố định (MySQL AUTO_INCREMENT có thể tăng dần qua các lần reset).
    $tableByCode = $pdo->prepare('SELECT table_id FROM dining_tables WHERE table_code = ?');
    $custIdByName = $pdo->prepare('SELECT customer_id FROM customers WHERE name = ?');
    $base = strtotime('-1 day 12:00');
    foreach ($samples as $idx => $s) {
        [$bill, $tableCode, $custName, $userId, $guests, $lines, $dpct, $pay] = $s;
        $tableByCode->execute([$tableCode]);
        $table = (int)$tableByCode->fetchColumn();
        $custIdByName->execute([$custName]);
        $custId = (int)$custIdByName->fetchColumn();
        $subtotal = 0;
        $details = [];
        foreach ($lines as [$code, $qty]) {
            $idOf->execute([$code]);
            $itemId = (int)$idOf->fetchColumn();
            if (!$itemId) continue;
            $priceSt = $pdo->prepare('SELECT price FROM menu_items WHERE item_id = ?');
            $priceSt->execute([$itemId]);
            $price = (int)$priceSt->fetchColumn();
            $details[] = [$itemId, $qty, $price];
            $subtotal += $price * $qty;
        }
        $disc = (int)round($subtotal * $dpct / 100);
        $vat = (int)round(($subtotal - $disc) * 0.08);
        $total = $subtotal - $disc + $vat;
        $time = date('Y-m-d H:i:s', $base + $idx * 1800);
        $saleSt->execute([$bill, $idx + 1, 'pos', $table, $custId, $userId, $sampleShiftId, 1, $guests, $subtotal, $dpct, $disc, $vat, 0, $total, $total, $pay, 'paid', $time, $time]);
        $saleId = (int)$pdo->lastInsertId();
        foreach ($details as [$itemId, $qty, $price]) {
            $itemSt->execute([$saleId, $itemId, $qty, $price, null, $time]);
        }
    }
};