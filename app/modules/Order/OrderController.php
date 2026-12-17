<?php
namespace App\Modules\Order;

use Core\Auth;
use Core\Database;

final class OrderController
{
    public function show(string $id): void
    {
        $saleId = (int)$id;
        $sale = OrderService::find($saleId);
        if (!$sale) {
            flash('error', 'Không tìm thấy hóa đơn.');
            redirect('/tables');
        }
        $pdo = Database::pdo();
        $items = OrderService::items($saleId);
        $cats = $pdo->query('SELECT * FROM categories ORDER BY sort_order')->fetchAll();
        $menu = $pdo->query('SELECT * FROM menu_items WHERE is_available = 1 ORDER BY sort_order')->fetchAll();
        $mods = $pdo->query('SELECT * FROM modifiers ORDER BY sort_order')->fetchAll();
        $customers = $pdo->query('SELECT customer_id, name, phone, loyalty_tier FROM customers ORDER BY name')->fetchAll();
        $freeTables = $pdo->query("SELECT t.table_id, t.table_code, a.name_vi FROM dining_tables t JOIN areas a ON a.area_id = t.area_id WHERE t.status = 'free' ORDER BY a.sort_order, t.table_code")->fetchAll();
        $merged = $pdo->query("SELECT table_code FROM dining_tables WHERE merged_into = " . (int)$sale['table_id'] . " ORDER BY table_code")->fetchAll(\PDO::FETCH_COLUMN);

        layout('order/show', [
            'title' => 'Hóa đơn ' . ($sale['table_code'] ? '· Bàn ' . $sale['table_code'] : ''),
            'sale' => $sale,
            'items' => $items,
            'cats' => $cats,
            'menu' => $menu,
            'mods' => $mods,
            'customers' => $customers,
            'freeTables' => $freeTables,
            'merged' => $merged,
        ]);
    }

    public function addItem(string $id): void
    {
        csrf_check();
        $saleId = (int)$id;
        $sale = OrderService::find($saleId);
        if (!$sale || $sale['status'] !== 'open') {
            flash('error', 'Hóa đơn đã đóng, không thể thêm món.');
            redirect('/tables');
        }
        $itemId = int_input('item_id');
        $qty = (float)input('qty', 1);
        $mods = array_filter((array)($_POST['modifiers'] ?? []));
        $note = (string)input('modifier_note', '');
        if ($mods) {
            $note = implode(', ', array_map('strval', $mods)) . ($note !== '' ? ' – ' . $note : '');
        }
        if ($itemId > 0 && $qty > 0) {
            OrderService::addItem($saleId, $itemId, max(1, $qty), mb_substr($note, 0, 250));
        }
        redirect('/order/' . $saleId);
    }

    public function changeQty(string $id, string $itemId): void
    {
        csrf_check();
        $saleId = (int)$id;
        $delta = (float)input('delta', 0);
        $pdo = Database::pdo();
        $st = $pdo->prepare('SELECT quantity FROM sale_items WHERE sale_item_id = ? AND sale_id = ?');
        $st->execute([(int)$itemId, $saleId]);
        $current = $st->fetchColumn();
        if ($current === false) {
            redirect('/order/' . $saleId);
        }
        OrderService::setQty($saleId, (int)$itemId, (float)$current + $delta);
        redirect('/order/' . $saleId);
    }

    public function removeItem(string $id, string $itemId): void
    {
        csrf_check();
        OrderService::removeItem((int)$id, (int)$itemId);
        redirect('/order/' . (int)$id);
    }

    public function sendKitchen(string $id): void
    {
        csrf_check();
        $saleId = (int)$id;
        $items = OrderService::items($saleId);
        if (!$items) {
            flash('error', 'Chưa có món để gửi bếp.');
            redirect('/order/' . $saleId);
        }
        $_SESSION['kitchen'][$saleId] = ['at' => now(), 'items' => $items];
        flash('success', 'Đã gửi phiếu chế biến tới quầy bếp/bar.');
        redirect('/order/' . $saleId . '/kitchen');
    }

    public function kitchenSlip(string $id): void
    {
        $saleId = (int)$id;
        $slip = $_SESSION['kitchen'][$saleId] ?? null;
        $sale = OrderService::find($saleId);
        if (!$slip || !$sale) {
            flash('error', 'Chưa có phiếu bếp cho hóa đơn này.');
            redirect('/order/' . $saleId);
        }
        $this->renderDoc('docs/kitchen', ['sale' => $sale, 'slip' => $slip]);
    }

    public function applyPromo(string $id): void
    {
        csrf_check();
        $saleId = (int)$id;
        $pct = (float)input('discount_pct', 0);
        $customerId = int_input('customer_id', 0);
        if ($customerId > 0) {
            Database::pdo()->prepare('UPDATE sales SET customer_id = ? WHERE sale_id = ?')->execute([$customerId, $saleId]);
        }
        OrderService::setDiscount($saleId, $pct);
        flash('success', 'Đã áp dụng chiết khấu ' . num($pct) . '%.');
        redirect('/order/' . $saleId);
    }

    public function hold(string $id): void
    {
        csrf_check();
        $saleId = (int)$id;
        $sale = OrderService::find($saleId);
        if ($sale) {
            Database::pdo()->prepare("UPDATE sales SET sale_type = 'hold', status = 'open' WHERE sale_id = ?")->execute([$saleId]);
            if ($sale['table_id']) {
                Database::pdo()->prepare("UPDATE dining_tables SET status = 'free' WHERE table_id = ?")->execute([(int)$sale['table_id']]);
            }
            flash('success', 'Đã tạm dừng hóa đơn và chuyển vào danh sách Bill treo.');
        }
        redirect('/pending');
    }

    public function split(string $id): void
    {
        csrf_check();
        $saleId = (int)$id;
        $move = array_filter(array_map('intval', (array)($_POST['items'] ?? [])));
        if (!$move) {
            flash('error', 'Chưa chọn món để tách.');
            redirect('/order/' . $saleId);
        }
        $newTable = int_input('new_table', 0) ?: null;
        $newId = OrderService::split($saleId, $move, $newTable, Auth::id());
        if ($newId) {
            flash('success', 'Đã tách món sang hóa đơn mới.');
            redirect('/order/' . $newId);
        }
        flash('error', 'Không tách được hóa đơn. Kiểm tra lại món đã chọn.');
        redirect('/order/' . $saleId);
    }

    public function payForm(string $id): void
    {
        $saleId = (int)$id;
        $sale = OrderService::find($saleId);
        if (!$sale) redirect('/tables');
        $items = OrderService::items($saleId);
        if (!$items) {
            flash('error', 'Hóa đơn chưa có món, chưa thể thanh toán.');
            redirect('/order/' . $saleId);
        }
        $totals = OrderService::recalc($saleId);
        $sale = OrderService::find($saleId);
        $customers = Database::pdo()->query('SELECT customer_id, name, phone, loyalty_tier FROM customers ORDER BY name')->fetchAll();
        layout('order/pay', ['title' => 'Thanh toán', 'sale' => $sale, 'items' => $items, 'totals' => $totals, 'customers' => $customers]);
    }

    public function pay(string $id): void
    {
        csrf_check();
        $saleId = (int)$id;
        $payType = (string)input('payment_type', 'cash');
        if (!in_array($payType, ['cash', 'card_domestic', 'card_intl', 'transfer', 'room'], true)) $payType = 'cash';
        $cash = (float)input('cash_received', 0);
        $customerId = int_input('customer_id', 0) ?: null;
        $res = OrderService::pay($saleId, $payType, $cash, $customerId);
        if (!$res['ok']) {
            flash('error', $res['error']);
            redirect('/order/' . $saleId . '/pay');
        }
        flash('success', 'Thanh toán thành công. Hóa đơn ' . $res['bill_no'] . ($payType === 'cash' ? ' – tiền thối ' . money($res['cash_change']) : ''));
        redirect('/history/' . $saleId . '/print');
    }

    public function pending(): void
    {
        $pdo = Database::pdo();
        $rows = $pdo->query(
            "SELECT s.*, u.full_name staff, t.table_code, c.name customer_name
             FROM sales s JOIN users u ON u.user_id = s.user_id
             LEFT JOIN dining_tables t ON t.table_id = s.table_id
             LEFT JOIN customers c ON c.customer_id = s.customer_id
             WHERE s.sale_type IN ('hold','delivery') AND s.status = 'open'
             ORDER BY s.sale_type, s.created_at DESC"
        )->fetchAll();
        layout('order/pending', ['title' => t('nav.pending'), 'rows' => $rows]);
    }

    public function printBndh(string $id): void
    {
        $saleId = (int)$id;
        $sale = OrderService::find($saleId);
        if (!$sale) redirect('/pending');
        $items = OrderService::items($saleId);
        $this->renderDoc('docs/bndh', ['sale' => $sale, 'items' => $items]);
    }

    public function deposit(string $id): void
    {
        csrf_check();
        $saleId = (int)$id;
        $amount = (float)input('deposit_amt', 0);
        $deliveryAt = (string)input('delivery_at', '');
        $to = (string)input('delivery_to', '');
        if ($amount > 0) {
            Database::pdo()->prepare('UPDATE sales SET deposit_amt = deposit_amt + ?, delivery_at = ?, delivery_to = ? WHERE sale_id = ?')
                ->execute([$amount, $deliveryAt !== '' ? str_replace('T', ' ', $deliveryAt) . ':00' : null, $to, $saleId]);
            flash('success', 'Đã ghi nhận đặt cọc ' . money($amount) . '.');
        } else {
            flash('error', 'Số tiền đặt cọc phải lớn hơn 0.');
        }
        redirect('/pending');
    }

    public function deliver(string $id): void
    {
        csrf_check();
        $saleId = (int)$id;
        Database::pdo()->prepare("UPDATE sales SET sale_type = 'pos' WHERE sale_id = ? AND status = 'open'")->execute([$saleId]);
        flash('success', 'Đã chuyển đơn sang quầy thu ngân để thanh toán.');
        redirect('/order/' . $saleId . '/pay');
    }

    private function renderDoc(string $view, array $data): void
    {
        layout($view, $data + ['title' => 'Chứng từ'], 'layouts/doc');
    }
}