<?php
namespace App\Modules\Customer;

use Core\Database;

final class CustomerController
{
    public function index(): void
    {
        $q = (string)input('q', '');
        $pdo = Database::pdo();
        if ($q !== '') {
            $st = $pdo->prepare(
                "SELECT c.*,
                    (SELECT COUNT(*) FROM sales s WHERE s.customer_id = c.customer_id AND s.status = 'paid') visits,
                    (SELECT COALESCE(SUM(total_amount),0) FROM sales s WHERE s.customer_id = c.customer_id AND s.status = 'paid') spent
                 FROM customers c WHERE c.name LIKE ? OR c.phone LIKE ? ORDER BY c.name"
            );
            $st->execute(['%' . $q . '%', '%' . $q . '%']);
            $rows = $st->fetchAll();
        } else {
            $rows = $pdo->query(
                "SELECT c.*,
                    (SELECT COUNT(*) FROM sales s WHERE s.customer_id = c.customer_id AND s.status = 'paid') visits,
                    (SELECT COALESCE(SUM(total_amount),0) FROM sales s WHERE s.customer_id = c.customer_id AND s.status = 'paid') spent
                 FROM customers c ORDER BY c.loyalty_points DESC"
            )->fetchAll();
        }
        layout('customers/index', ['title' => t('nav.customers'), 'rows' => $rows, 'q' => $q]);
    }

    public function save(): void
    {
        csrf_check();
        $pdo = Database::pdo();
        $id = int_input('customer_id', 0);
        $name = (string)input('name', '');
        if ($name === '') {
            flash('error', 'Tên khách hàng không được để trống.');
            redirect('/customers');
        }
        $tier = (string)input('loyalty_tier', 'bronze');
        if (!in_array($tier, ['bronze', 'silver', 'gold', 'vip'], true)) $tier = 'bronze';
        if ($id > 0) {
            $pdo->prepare('UPDATE customers SET name = ?, phone = ?, email = ?, loyalty_tier = ?, room_no = ?, note = ? WHERE customer_id = ?')
                ->execute([$name, (string)input('phone', ''), (string)input('email', ''), $tier, (string)input('room_no', '') ?: null, (string)input('note', ''), $id]);
            flash('success', 'Đã cập nhật hồ sơ khách hàng.');
        } else {
            $pdo->prepare('INSERT INTO customers (name, phone, email, loyalty_tier, room_no, note, created_at) VALUES (?,?,?,?,?,?,?)')
                ->execute([$name, (string)input('phone', ''), (string)input('email', ''), $tier, (string)input('room_no', '') ?: null, (string)input('note', ''), now()]);
            flash('success', 'Đã thêm khách hàng ' . $name);
        }
        redirect('/customers');
    }

    public function detail(string $id): void
    {
        $pdo = Database::pdo();
        $st = $pdo->prepare('SELECT * FROM customers WHERE customer_id = ?');
        $st->execute([(int)$id]);
        $c = $st->fetch();
        if (!$c) {
            flash('error', 'Không tìm thấy khách hàng.');
            redirect('/customers');
        }
        $sales = $pdo->prepare("SELECT s.*, t.table_code FROM sales s LEFT JOIN dining_tables t ON t.table_id = s.table_id WHERE s.customer_id = ? ORDER BY s.created_at DESC LIMIT 30");
        $sales->execute([(int)$id]);
        $top = $pdo->prepare("SELECT m.name_vi, SUM(si.quantity) qty FROM sale_items si JOIN sales s ON s.sale_id = si.sale_id JOIN menu_items m ON m.item_id = si.item_id WHERE s.customer_id = ? GROUP BY m.item_id ORDER BY qty DESC LIMIT 5");
        $top->execute([(int)$id]);
        layout('customers/detail', ['title' => $c['name'], 'c' => $c, 'sales' => $sales->fetchAll(), 'top' => $top->fetchAll()]);
    }

    public function adjustLoyalty(string $id): void
    {
        csrf_check();
        $delta = (int)input('delta', 0);
        Database::pdo()->prepare('UPDATE customers SET loyalty_points = CASE WHEN loyalty_points + ? < 0 THEN 0 ELSE loyalty_points + ? END WHERE customer_id = ?')->execute([$delta, $delta, (int)$id]);
        flash('success', 'Đã điều chỉnh điểm tích luỹ.');
        redirect('/customers/' . (int)$id);
    }

    public function lookup(): void
    {
        $q = (string)input('q', '');
        $st = Database::pdo()->prepare('SELECT customer_id, name, phone, loyalty_tier, loyalty_points FROM customers WHERE name LIKE ? OR phone LIKE ? ORDER BY name LIMIT 20');
        $st->execute(['%' . $q . '%', '%' . $q . '%']);
        json_out(['results' => $st->fetchAll()]);
    }
}