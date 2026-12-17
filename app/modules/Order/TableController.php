<?php
namespace App\Modules\Order;

use Core\Auth;
use Core\Database;

final class TableController
{
    public function index(): void
    {
        $pdo = Database::pdo();
        $areas = $pdo->query('SELECT * FROM areas ORDER BY sort_order')->fetchAll();
        $tables = $pdo->query(
            "SELECT t.*, a.name_vi, a.name_en,
                    s.sale_id, s.total_amount, s.guests, s.created_at open_at, u.full_name staff
             FROM dining_tables t
             JOIN areas a ON a.area_id = t.area_id
             LEFT JOIN sales s ON s.table_id = t.table_id AND s.status = 'open' AND s.sale_type = 'pos'
             LEFT JOIN users u ON u.user_id = s.user_id
             ORDER BY a.sort_order, t.table_code"
        )->fetchAll();
        $byArea = [];
        foreach ($tables as $t) $byArea[(int)$t['area_id']][] = $t;
        $stats = ['free' => 0, 'occupied' => 0, 'reserved' => 0, 'merged' => 0];
        foreach ($tables as $t) $stats[$t['status']] = ($stats[$t['status']] ?? 0) + 1;

        layout('tables/index', [
            'title' => t('nav.tables'),
            'areas' => $areas,
            'byArea' => $byArea,
            'stats' => $stats,
            'customers' => $pdo->query('SELECT customer_id, name, phone FROM customers ORDER BY name')->fetchAll(),
        ]);
    }

    public function open(string $id): void
    {
        csrf_check();
        $tableId = (int)$id;
        $existing = OrderService::openOrderForTable($tableId);
        if ($existing) {
            redirect('/order/' . $existing['sale_id']);
        }
        $guests = int_input('guests', 2);
        $customerId = int_input('customer_id', 0) ?: null;
        $saleId = OrderService::create($tableId, Auth::id(), $guests, $customerId);
        flash('success', 'Đã mở hóa đơn cho bàn ' . (string)input('table_code', ''));
        redirect('/order/' . $saleId);
    }

    public function reserve(string $id): void
    {
        csrf_check();
        $tableId = (int)$id;
        $note = (string)input('note', 'Đặt trước');
        Database::pdo()->prepare("UPDATE dining_tables SET status = 'reserved', note = ? WHERE table_id = ? AND status = 'free'")
            ->execute([mb_substr($note, 0, 250), $tableId]);
        flash('success', 'Đã ghi nhận đặt trước cho bàn.');
        redirect('/tables');
    }

    public function merge(string $id): void
    {
        csrf_check();
        $target = (int)$id;                // bàn chính
        $sources = array_filter(array_map('intval', (array)($_POST['source_tables'] ?? [])));
        $pdo = Database::pdo();
        $main = OrderService::openOrderForTable($target);
        if (!$main) {
            flash('error', 'Bàn chính chưa có hóa đơn mở.');
            redirect('/tables');
        }
        foreach ($sources as $src) {
            if ($src === $target) continue;
            $srcSale = OrderService::openOrderForTable($src);
            if (!$srcSale) continue;
            $pdo->prepare('UPDATE sale_items SET sale_id = ? WHERE sale_id = ?')->execute([(int)$main['sale_id'], (int)$srcSale['sale_id']]);
            $pdo->prepare("UPDATE sales SET status = 'void', note = 'Đã gộp vào bàn khác', void_at = ? WHERE sale_id = ?")->execute([now(), (int)$srcSale['sale_id']]);
            $pdo->prepare("UPDATE dining_tables SET status = 'merged', merged_into = ? WHERE table_id = ?")->execute([$target, $src]);
        }
        OrderService::recalc((int)$main['sale_id']);
        flash('success', 'Đã gộp bàn thành công.');
        redirect('/order/' . $main['sale_id']);
    }

    public function move(string $id): void
    {
        csrf_check();
        $from = (int)$id;
        $to = int_input('to_table');
        $pdo = Database::pdo();
        $sale = OrderService::openOrderForTable($from);
        if (!$sale) {
            flash('error', 'Bàn nguồn không có hóa đơn mở.');
            redirect('/tables');
        }
        $st = $pdo->prepare("SELECT status FROM dining_tables WHERE table_id = ?");
        $st->execute([$to]);
        if ($st->fetchColumn() !== 'free') {
            flash('error', 'Bàn đích không trống, vui lòng chọn bàn khác.');
            redirect('/tables');
        }
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE sales SET table_id = ? WHERE sale_id = ?')->execute([$to, (int)$sale['sale_id']]);
        $pdo->prepare("UPDATE dining_tables SET status = 'free' WHERE table_id = ?")->execute([$from]);
        $pdo->prepare("UPDATE dining_tables SET status = 'occupied' WHERE table_id = ?")->execute([$to]);
        $pdo->commit();
        flash('success', 'Đã chuyển bàn.');
        redirect('/order/' . $sale['sale_id']);
    }

    public function unmerge(string $id): void
    {
        csrf_check();
        Database::pdo()->prepare("UPDATE dining_tables SET status = 'free', merged_into = NULL WHERE table_id = ?")->execute([(int)$id]);
        flash('success', 'Đã tách bàn ghép.');
        redirect('/tables');
    }

    public function detail(string $id): void
    {
        $tableId = (int)$id;
        $sale = OrderService::openOrderForTable($tableId);
        if ($sale) {
            redirect('/order/' . $sale['sale_id']);
        }
        redirect('/tables');
    }
}