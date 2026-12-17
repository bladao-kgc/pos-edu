<?php
namespace App\Modules\Dashboard;

use App\Modules\Order\OrderService;
use Core\Auth;
use Core\Database;

final class DashboardController
{
    public function index(): void
    {
        $pdo = Database::pdo();
        $today = date('Y-m-d');

        $st = $pdo->prepare("SELECT COUNT(*) bills, COALESCE(SUM(total_amount + deposit_amt),0) revenue, COALESCE(AVG(total_amount),0) avg_bill
            FROM sales WHERE status = 'paid' AND sale_type = 'pos' AND DATE(paid_at) = ?");
        $st->execute([$today]);
        $todayStats = $st->fetch();

        $st = $pdo->prepare("SELECT COUNT(*) FROM sales WHERE status = 'void' AND DATE(created_at) = ?");
        $st->execute([$today]);
        $voidToday = (int)$st->fetchColumn();

        $openOrders = OrderService::openOrders();
        $guests = 0;
        foreach ($openOrders as $o) $guests += (int)$o['guests'];

        $st = $pdo->prepare("SELECT COALESCE(SUM(i.stock_qty * i.unit_cost),0) FROM ingredients i");
        $inventoryValue = (float)$st->fetchColumn();

        $lowStock = $pdo->query("SELECT name, unit, stock_qty, min_qty FROM ingredients WHERE stock_qty <= min_qty ORDER BY stock_qty / NULLIF(min_qty,0)")->fetchAll();

        // Doanh thu 7 ngày gần nhất
        $st = $pdo->prepare("SELECT DATE(paid_at) d, SUM(total_amount + deposit_amt) revenue, COUNT(*) bills
            FROM sales WHERE status = 'paid' AND sale_type = 'pos' AND paid_at >= ?
            GROUP BY DATE(paid_at) ORDER BY d");
        $st->execute([date('Y-m-d', strtotime('-6 days')) . ' 00:00:00']);
        $daily = $st->fetchAll();
        $map = [];
        foreach ($daily as $row) $map[(string)$row['d']] = $row;
        $week = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-$i days"));
            $week[] = ['date' => $d, 'revenue' => (float)($map[$d]['revenue'] ?? 0), 'bills' => (int)($map[$d]['bills'] ?? 0)];
        }
        $maxRev = max(1.0, ...array_map(fn($w) => $w['revenue'], $week));

        // Top món bán chạy 30 ngày
        $top = $pdo->query("SELECT m.code, m.name_vi, m.name_en, SUM(si.quantity) qty, SUM(si.quantity * si.unit_price) revenue
            FROM sale_items si
            JOIN sales s ON s.sale_id = si.sale_id AND s.status = 'paid'
            JOIN menu_items m ON m.item_id = si.item_id
            WHERE s.paid_at >= '" . date('Y-m-d', strtotime('-30 days')) . "'
            GROUP BY m.item_id ORDER BY qty DESC LIMIT 6")->fetchAll();

        $st = $pdo->prepare("SELECT payment_type, COALESCE(SUM(total_amount + deposit_amt),0) amt, COUNT(*) cnt
            FROM sales WHERE status = 'paid' AND DATE(paid_at) = ? GROUP BY payment_type");
        $st->execute([$today]);
        $payMix = $st->fetchAll();

        $recent = $pdo->prepare("SELECT s.*, u.full_name staff, t.table_code FROM sales s
            JOIN users u ON u.user_id = s.user_id LEFT JOIN dining_tables t ON t.table_id = s.table_id
            WHERE s.status IN ('paid','void') ORDER BY s.paid_at DESC, s.created_at DESC LIMIT 8");
        $recent->execute();

        layout('dashboard/index', [
            'title' => t('nav.dashboard'),
            'todayStats' => $todayStats,
            'voidToday' => $voidToday,
            'openOrders' => $openOrders,
            'guests' => $guests,
            'inventoryValue' => $inventoryValue,
            'lowStock' => $lowStock,
            'week' => $week,
            'maxRev' => $maxRev,
            'top' => $top,
            'payMix' => $payMix,
            'recent' => $recent->fetchAll(),
        ]);
    }
}