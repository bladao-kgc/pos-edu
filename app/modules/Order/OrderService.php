<?php
namespace App\Modules\Order;

use Core\Database;

/**
 * Nghiệp vụ hóa đơn: tạo order, thêm món, gửi bếp, tách/gộp, thanh toán, trừ kho.
 * Đây là tầng Business Logic theo kiến trúc 3 tầng.
 */
final class OrderService
{
    public const SERVICE_RATE = 0.0;   // Phụ thu dịch vụ (%) - cấu hình theo nhà hàng
    public const VAT_RATE = 0.08;      // Thuế GTGT mặc định 8%

    public static function openOrders(): array
    {
        return Database::pdo()->query(
            "SELECT s.*, t.table_code, a.name_vi area_name, u.full_name staff,
                    (SELECT COALESCE(SUM(si.quantity),0) FROM sale_items si WHERE si.sale_id = s.sale_id) items
             FROM sales s
             LEFT JOIN dining_tables t ON t.table_id = s.table_id
             LEFT JOIN areas a ON a.area_id = t.area_id
             JOIN users u ON u.user_id = s.user_id
             WHERE s.status = 'open' ORDER BY s.created_at DESC"
        )->fetchAll();
    }

    public static function find(int $saleId): ?array
    {
        $st = Database::pdo()->prepare(
            "SELECT s.*, t.table_code, t.capacity, a.name_vi area_name, a.name_en area_en,
                    u.full_name staff, c.name customer_name, c.phone customer_phone, c.loyalty_tier
             FROM sales s
             LEFT JOIN dining_tables t ON t.table_id = s.table_id
             LEFT JOIN areas a ON a.area_id = t.area_id
             JOIN users u ON u.user_id = s.user_id
             LEFT JOIN customers c ON c.customer_id = s.customer_id
             WHERE s.sale_id = ?");
        $st->execute([$saleId]);
        $row = $st->fetch();
        return $row ?: null;
    }

    public static function items(int $saleId): array
    {
        $st = Database::pdo()->prepare(
            "SELECT si.*, m.code, m.name_vi, m.name_en, m.unit
             FROM sale_items si JOIN menu_items m ON m.item_id = si.item_id
             WHERE si.sale_id = ? ORDER BY si.sale_item_id");
        $st->execute([$saleId]);
        return $st->fetchAll();
    }

    public static function openOrderForTable(int $tableId): ?array
    {
        $st = Database::pdo()->prepare("SELECT * FROM sales WHERE table_id = ? AND status = 'open' AND sale_type = 'pos' ORDER BY sale_id DESC LIMIT 1");
        $st->execute([$tableId]);
        $row = $st->fetch();
        return $row ?: null;
    }

    public static function create(int $tableId, int $userId, int $guests = 2, ?int $customerId = null, string $type = 'pos'): int
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare("INSERT INTO sales (sale_type, table_id, user_id, shift_id, terminal_no, guests, customer_id, status, created_at)
                                 VALUES (?,?,?,?,?,?,?, 'open', ?)");
            $st->execute([$type, $tableId ?: null, $userId, self::currentShiftId($userId), self::terminalOf($userId), max(1, $guests), $customerId, now()]);
            $saleId = (int)$pdo->lastInsertId();
            if ($tableId) {
                $pdo->prepare("UPDATE dining_tables SET status = 'occupied' WHERE table_id = ?")->execute([$tableId]);
            }
            $pdo->commit();
            return $saleId;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function terminalOf(int $userId): int
    {
        $st = Database::pdo()->prepare('SELECT pos_terminal_no FROM users WHERE user_id = ?');
        $st->execute([$userId]);
        return (int)($st->fetchColumn() ?: 1);
    }

    public static function currentShiftId(int $userId): ?int
    {
        $st = Database::pdo()->prepare("SELECT shift_id FROM shifts WHERE user_id = ? AND status = 'open' ORDER BY shift_id DESC LIMIT 1");
        $st->execute([$userId]);
        $id = $st->fetchColumn();
        return $id ? (int)$id : null;
    }

    public static function addItem(int $saleId, int $itemId, float $qty, string $modifierNote = ''): void
    {
        $pdo = Database::pdo();
        $st = $pdo->prepare('SELECT price FROM menu_items WHERE item_id = ? AND is_available = 1');
        $st->execute([$itemId]);
        $price = $st->fetchColumn();
        if ($price === false) return;

        if ($modifierNote === '') {
            $st = $pdo->prepare("SELECT sale_item_id FROM sale_items WHERE sale_id = ? AND item_id = ? AND modifier_note IS NULL");
            $st->execute([$saleId, $itemId]);
            $existing = $st->fetchColumn();
            if ($existing) {
                $pdo->prepare('UPDATE sale_items SET quantity = quantity + ? WHERE sale_item_id = ?')->execute([$qty, $existing]);
                self::recalc($saleId);
                return;
            }
        }
        $pdo->prepare('INSERT INTO sale_items (sale_id, item_id, quantity, unit_price, modifier_note, created_at) VALUES (?,?,?,?,?,?)')
            ->execute([$saleId, $itemId, $qty, (int)$price, $modifierNote !== '' ? $modifierNote : null, now()]);
        self::recalc($saleId);
    }

    public static function setQty(int $saleId, int $saleItemId, float $qty): void
    {
        $pdo = Database::pdo();
        if ($qty <= 0) {
            $pdo->prepare('DELETE FROM sale_items WHERE sale_item_id = ? AND sale_id = ?')->execute([$saleItemId, $saleId]);
        } else {
            $pdo->prepare('UPDATE sale_items SET quantity = ? WHERE sale_item_id = ? AND sale_id = ?')->execute([$qty, $saleItemId, $saleId]);
        }
        self::recalc($saleId);
    }

    public static function removeItem(int $saleId, int $saleItemId): void
    {
        Database::pdo()->prepare('DELETE FROM sale_items WHERE sale_item_id = ? AND sale_id = ?')->execute([$saleItemId, $saleId]);
        self::recalc($saleId);
    }

    /** Tính lại tổng tiền hóa đơn. VAT tính theo tỷ lệ danh mục món (mặc định 8%). */
    public static function recalc(int $saleId): array
    {
        $pdo = Database::pdo();
        $sub = (float)$pdo->query("SELECT COALESCE(SUM(quantity * unit_price),0) FROM sale_items WHERE sale_id = " . (int)$saleId)->fetchColumn();
        $st = $pdo->prepare('SELECT discount_pct FROM sales WHERE sale_id = ?');
        $st->execute([$saleId]);
        $pct = (float)($st->fetchColumn() ?: 0);
        $disc = round($sub * $pct / 100);
        $service = round(($sub - $disc) * self::SERVICE_RATE);
        $vat = round(($sub - $disc + $service) * self::VAT_RATE);
        $total = $sub - $disc + $service + $vat;
        $pdo->prepare('UPDATE sales SET subtotal = ?, discount_amt = ?, service_amt = ?, vat_amt = ?, total_amount = ? WHERE sale_id = ?')
            ->execute([$sub, $disc, $service, $vat, $total, $saleId]);
        return ['subtotal' => $sub, 'discount' => $disc, 'service' => $service, 'vat' => $vat, 'total' => $total];
    }

    public static function setDiscount(int $saleId, float $pct): void
    {
        $pct = max(0, min(100, $pct));
        Database::pdo()->prepare('UPDATE sales SET discount_pct = ? WHERE sale_id = ?')->execute([$pct, $saleId]);
        self::recalc($saleId);
    }

    /** Thanh toán: gán số bill, trạng thái, giảm kho nguyên vật liệu, giải phóng bàn. */
    public static function pay(int $saleId, string $paymentType, float $cashReceived = 0, ?int $customerId = null, bool $sendKitchen = false): array
    {
        $pdo = Database::pdo();
        $sale = self::find($saleId);
        if (!$sale || $sale['status'] !== 'open') {
            return ['ok' => false, 'error' => 'Hóa đơn không ở trạng thái mở.'];
        }
        $items = self::items($saleId);
        if (!$items) {
            return ['ok' => false, 'error' => 'Hóa đơn chưa có món, không thể thanh toán.'];
        }
        $totals = self::recalc($saleId);
        if ($paymentType === 'cash' && $cashReceived > 0 && $cashReceived < $totals['total']) {
            return ['ok' => false, 'error' => 'Tiền khách đưa chưa đủ tổng thanh toán.'];
        }

        $pdo->beginTransaction();
        try {
            $billNo = $sale['bill_no'] ?: self::nextBillNo();
            $txNo = (int)$pdo->query('SELECT COALESCE(MAX(transaction_no),0) + 1 FROM sales')->fetchColumn();
            $paidAt = now();
            $shiftId = $sale['shift_id'] ?: self::currentShiftId((int)$sale['user_id']);
            $st = $pdo->prepare("UPDATE sales SET bill_no = ?, transaction_no = ?, status = 'paid', payment_type = ?, paid_at = ?,
                                 customer_id = COALESCE(?, customer_id), shift_id = ?, deposit_amt = 0 WHERE sale_id = ?");
            $st->execute([$billNo, $txNo, $paymentType, $paidAt, $customerId, $shiftId, $saleId]);

            self::deductStock($saleId);

            if ($sale['table_id']) {
                $pdo->prepare("UPDATE dining_tables SET status = 'free' WHERE table_id = ?")->execute([$sale['table_id']]);
                // giải phóng các bàn đã ghép vào bàn chính
                $pdo->prepare("UPDATE dining_tables SET status = 'free', merged_into = NULL WHERE merged_into = ?")->execute([$sale['table_id']]);
            }
            if ($customerId) {
                $points = (int)floor($totals['total'] / 10000);
                $pdo->prepare('UPDATE customers SET loyalty_points = loyalty_points + ? WHERE customer_id = ?')->execute([$points, $customerId]);
            }
            $pdo->commit();
            return ['ok' => true, 'bill_no' => $billNo, 'sale_id' => $saleId, 'cash_change' => max(0, $cashReceived - $totals['total'])];
        } catch (\Throwable $e) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Lỗi thanh toán: ' . $e->getMessage()];
        }
    }

    /** Trừ định lượng nguyên liệu theo recipe món đã bán. */
    private static function deductStock(int $saleId): void
    {
        $pdo = Database::pdo();
        $st = $pdo->prepare("SELECT si.item_id, si.quantity FROM sale_items si WHERE si.sale_id = ?");
        $st->execute([$saleId]);
        $qtyByItem = [];
        foreach ($st->fetchAll() as $row) {
            $qtyByItem[(int)$row['item_id']] = ($qtyByItem[(int)$row['item_id']] ?? 0) + (float)$row['quantity'];
        }
        $rec = $pdo->prepare('SELECT ingredient_id, qty FROM recipe WHERE item_id = ?');
        $upd = $pdo->prepare('UPDATE ingredients SET stock_qty = CASE WHEN stock_qty - ? < 0 THEN 0 ELSE stock_qty - ? END WHERE ingredient_id = ?');
        foreach ($qtyByItem as $itemId => $qty) {
            $rec->execute([$itemId]);
            foreach ($rec->fetchAll() as $r) {
                $used = (float)$r['qty'] * $qty;
                $upd->execute([$used, $used, (int)$r['ingredient_id']]);
            }
        }
    }

    public static function nextBillNo(): string
    {
        $pdo = Database::pdo();
        $prefix = 'P' . date('ymd');
        $st = $pdo->prepare("SELECT bill_no FROM sales WHERE bill_no LIKE ? ORDER BY bill_no DESC LIMIT 1");
        $st->execute([$prefix . '%']);
        $last = (string)($st->fetchColumn() ?: '');
        $n = $last ? (int)substr($last, -4) + 1 : 1;
        return $prefix . str_pad((string)$n, 4, '0', STR_PAD_LEFT);
    }

    /** Tách món sang một hóa đơn mới (cùng bàn hoặc bàn mới) */
    public static function split(int $saleId, array $moveItems, ?int $newTableId, int $userId): ?int
    {
        $pdo = Database::pdo();
        $sale = self::find($saleId);
        if (!$sale || !$moveItems) return null;
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare("INSERT INTO sales (sale_type, table_id, user_id, shift_id, terminal_no, guests, customer_id, status, created_at)
                                 VALUES ('pos', ?, ?, ?, ?, 1, NULL, 'open', ?)");
            $st->execute([$newTableId, $userId, self::currentShiftId($userId), self::terminalOf($userId), now()]);
            $newId = (int)$pdo->lastInsertId();
            $upd = $pdo->prepare('UPDATE sale_items SET sale_id = ? WHERE sale_item_id = ? AND sale_id = ?');
            foreach ($moveItems as $itemId) {
                $upd->execute([$newId, (int)$itemId, $saleId]);
            }
            if ($newTableId) {
                $pdo->prepare("UPDATE dining_tables SET status = 'occupied' WHERE table_id = ?")->execute([$newTableId]);
            }
            $pdo->commit();
            self::recalc($saleId);
            self::recalc($newId);
            return $newId;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            return null;
        }
    }

    /** Hủy bill – cần quyền quản lý */
    public static function void(int $saleId, int $managerId, string $reason): array
    {
        $pdo = Database::pdo();
        $sale = self::find($saleId);
        if (!$sale) return ['ok' => false, 'error' => 'Không tìm thấy hóa đơn.'];
        self::restock($saleId);
        $pdo->prepare("UPDATE sales SET status = 'void', void_at = ?, void_by = ?, void_reason = ? WHERE sale_id = ?")
            ->execute([now(), $managerId, $reason, $saleId]);
        if ($sale['table_id']) {
            $pdo->prepare("UPDATE dining_tables SET status = 'free' WHERE table_id = ?")->execute([$sale['table_id']]);
        }
        return ['ok' => true];
    }

    /** Hoàn kho khi hủy/trả */
    private static function restock(int $saleId): void
    {
        $pdo = Database::pdo();
        $st = $pdo->prepare("SELECT item_id, quantity FROM sale_items WHERE sale_id = ?");
        $st->execute([$saleId]);
        $rec = $pdo->prepare('SELECT ingredient_id, qty FROM recipe WHERE item_id = ?');
        $upd = $pdo->prepare('UPDATE ingredients SET stock_qty = stock_qty + ? WHERE ingredient_id = ?');
        foreach ($st->fetchAll() as $row) {
            $rec->execute([(int)$row['item_id']]);
            foreach ($rec->fetchAll() as $r) {
                $upd->execute([(float)$r['qty'] * (float)$row['quantity'], (int)$r['ingredient_id']]);
            }
        }
    }

    /** Tạo phiếu trả hàng (ghi âm) từ hóa đơn gốc */
    public static function createReturn(int $origSaleId, array $returnQty, int $managerId): ?int
    {
        $pdo = Database::pdo();
        $orig = self::find($origSaleId);
        if (!$orig || $orig['status'] !== 'paid') return null;
        $pdo->beginTransaction();
        try {
            $pdo->prepare("INSERT INTO sales (sale_type, table_id, customer_id, user_id, shift_id, terminal_no, guests,
                            subtotal, discount_pct, discount_amt, vat_amt, service_amt, total_amount, payment_type, status,
                            created_at, paid_at, parent_sale_id, note)
                           VALUES ('pos', NULL, ?, ?, ?, ?, 1, 0, 0, 0, 0, 0, 0, ?, 'returned', ?, ?, ?, ?)")
                ->execute([$orig['customer_id'], $managerId, self::currentShiftId($managerId), self::terminalOf($managerId),
                    $orig['payment_type'], now(), now(), $origSaleId, 'Trả hàng theo hóa đơn ' . $orig['bill_no']]);
            $returnId = (int)$pdo->lastInsertId();
            $ins = $pdo->prepare('INSERT INTO sale_items (sale_id, item_id, quantity, unit_price, modifier_note, created_at) VALUES (?,?,?,?,?,?)');
            $sub = 0.0;
            foreach ($returnQty as $saleItemId => $qty) {
                $qty = (float)$qty;
                if ($qty <= 0) continue;
                $st = $pdo->prepare('SELECT item_id, unit_price FROM sale_items WHERE sale_item_id = ? AND sale_id = ?');
                $st->execute([(int)$saleItemId, $origSaleId]);
                $row = $st->fetch();
                if (!$row) continue;
                $ins->execute([$returnId, (int)$row['item_id'], -$qty, (int)$row['unit_price'], 'Trả lại', now()]);
                $sub += $qty * (float)$row['unit_price'];
            }
            if ($sub <= 0) {
                $pdo->rollBack();
                return null;
            }
            $vat = round($sub * self::VAT_RATE);
            $pdo->prepare("UPDATE sales SET subtotal = ?, vat_amt = ?, total_amount = ?, bill_no = ? WHERE sale_id = ?")
                ->execute([-$sub, -$vat, -($sub + $vat), 'R' . date('ymd') . str_pad((string)$returnId, 4, '0', STR_PAD_LEFT), $returnId]);
            // hoàn kho phần trả
            $rec = $pdo->prepare('SELECT ingredient_id, qty FROM recipe WHERE item_id = ?');
            $upd = $pdo->prepare('UPDATE ingredients SET stock_qty = stock_qty + ? WHERE ingredient_id = ?');
            $st = $pdo->prepare('SELECT item_id, quantity FROM sale_items WHERE sale_id = ?');
            $st->execute([$returnId]);
            foreach ($st->fetchAll() as $row) {
                $rec->execute([(int)$row['item_id']]);
                foreach ($rec->fetchAll() as $r) {
                    $upd->execute([(float)$r['qty'] * abs((float)$row['quantity']), (int)$r['ingredient_id']]);
                }
            }
            $pdo->commit();
            return $returnId;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            return null;
        }
    }
}