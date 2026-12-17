<?php
namespace App\Modules\Reports;

use Core\Auth;
use Core\Database;

final class ReportController
{
    public function index(): void
    {
        $pdo = Database::pdo();
        $today = date('Y-m-d');
        $summary = $this->summary($today, $today, false);
        $shifts = $pdo->query(
            "SELECT sh.*, u.full_name FROM shifts sh JOIN users u ON u.user_id = sh.user_id ORDER BY sh.opened_at DESC LIMIT 12"
        )->fetchAll();
        layout('reports/index', ['title' => t('nav.reports'), 'summary' => $summary, 'shifts' => $shifts, 'date' => $today]);
    }

    public function shift(): void
    {
        $date = (string)input('date', date('Y-m-d'));
        $terminal = (int)input('terminal', (int)Auth::user()['pos_terminal_no']);
        $pdo = Database::pdo();
        $summary = $this->summary($date, $date, true, $terminal);
        $shifts = $pdo->prepare(
            "SELECT sh.*, u.full_name FROM shifts sh JOIN users u ON u.user_id = sh.user_id
             WHERE DATE(sh.opened_at) = ? AND sh.terminal_no = ? ORDER BY sh.shift_id"
        );
        $shifts->execute([$date, $terminal]);
        $currentShift = $this->currentShift();
        layout('reports/shift', [
            'title' => 'Báo cáo kết ca (Z/X)',
            'date' => $date, 'terminal' => $terminal, 'summary' => $summary,
            'shifts' => $shifts->fetchAll(), 'currentShift' => $currentShift,
        ]);
    }

    public function printShift(): void
    {
        $date = (string)input('date', date('Y-m-d'));
        $terminal = (int)input('terminal', (int)Auth::user()['pos_terminal_no']);
        $summary = $this->summary($date, $date, true, $terminal);
        layout('docs/shift-close', [
            'title' => 'Báo cáo kết ca R50065',
            'summary' => $summary, 'date' => $date, 'terminal' => $terminal,
        ], 'layouts/doc');
    }

    public function sales(): void
    {
        $from = (string)input('from', date('Y-m-01'));
        $to = (string)input('to', date('Y-m-d'));
        $pdo = Database::pdo();
        $daily = $pdo->prepare(
            "SELECT DATE(paid_at) d, COUNT(*) bills, SUM(subtotal) sub, SUM(discount_amt) disc, SUM(vat_amt) vat, SUM(total_amount + deposit_amt) total
             FROM sales WHERE status = 'paid' AND sale_type = 'pos' AND DATE(paid_at) BETWEEN ? AND ?
             GROUP BY DATE(paid_at) ORDER BY d DESC"
        );
        $daily->execute([$from, $to]);
        $top = $pdo->prepare(
            "SELECT m.name_vi, m.code, SUM(si.quantity) qty, SUM(si.quantity * si.unit_price) revenue
             FROM sale_items si JOIN sales s ON s.sale_id = si.sale_id AND s.status = 'paid'
             JOIN menu_items m ON m.item_id = si.item_id
             WHERE DATE(s.paid_at) BETWEEN ? AND ? GROUP BY m.item_id ORDER BY revenue DESC LIMIT 15"
        );
        $top->execute([$from, $to]);
        $staff = $pdo->prepare(
            "SELECT u.full_name, COUNT(*) bills, SUM(s.total_amount + s.deposit_amt) total
             FROM sales s JOIN users u ON u.user_id = s.user_id
             WHERE s.status = 'paid' AND s.sale_type = 'pos' AND DATE(s.paid_at) BETWEEN ? AND ?
             GROUP BY u.user_id ORDER BY total DESC"
        );
        $staff->execute([$from, $to]);
        $cat = $pdo->prepare(
            "SELECT c.name_vi, SUM(si.quantity * si.unit_price) revenue, SUM(si.quantity) qty
             FROM sale_items si JOIN sales s ON s.sale_id = si.sale_id AND s.status = 'paid'
             JOIN menu_items m ON m.item_id = si.item_id JOIN categories c ON c.category_id = m.category_id
             WHERE DATE(s.paid_at) BETWEEN ? AND ? GROUP BY c.category_id ORDER BY revenue DESC"
        );
        $cat->execute([$from, $to]);
        layout('reports/sales', [
            'title' => 'Báo cáo doanh thu', 'from' => $from, 'to' => $to,
            'daily' => $daily->fetchAll(), 'top' => $top->fetchAll(), 'staff' => $staff->fetchAll(), 'cat' => $cat->fetchAll(),
        ]);
    }

    public function closeShift(): void
    {
        csrf_check();
        $shiftId = (int)input('shift_id', 0);
        $counted = (float)input('counted_cash', 0);
        $note = (string)input('note', '');
        $pdo = Database::pdo();
        $st = $pdo->prepare("SELECT * FROM shifts WHERE shift_id = ? AND status = 'open'");
        $st->execute([$shiftId]);
        $shift = $st->fetch();
        if (!$shift) {
            flash('error', 'Không tìm thấy ca đang mở.');
            redirect('/reports/shift');
        }
        if (!Auth::is('admin', 'manager') && (int)$shift['user_id'] !== Auth::id()) {
            flash('error', 'Bạn chỉ được đóng ca của chính mình.');
            redirect('/reports/shift');
        }
        $expected = $this->expectedCash((int)$shiftId) + (float)$shift['opening_cash'];
        $diff = $counted - $expected;
        $pdo->prepare("UPDATE shifts SET closed_at = ?, closing_cash = ?, counted_cash = ?, difference = ?, status = 'closed', note = ? WHERE shift_id = ?")
            ->execute([now(), $expected, $counted, $diff, $note, $shiftId]);
        flash('success', 'Đã chốt ca. Chênh lệch tiền mặt: ' . money($diff) . ($diff == 0 ? ' (khớp).' : ' – cần đối soát.'));
        redirect('/reports/shift/print?date=' . date('Y-m-d') . '&terminal=' . (int)$shift['terminal_no']);
    }

    public function openShift(): void
    {
        csrf_check();
        $pdo = Database::pdo();
        $current = $this->currentShift();
        if ($current) {
            flash('warn', 'Bạn đang có ca mở. Hãy chốt ca trước khi mở ca mới.');
            redirect('/reports/shift');
        }
        $opening = (float)input('opening_cash', 0);
        $pdo->prepare('INSERT INTO shifts (user_id, terminal_no, opened_at, opening_cash, status) VALUES (?,?,?,?, \'open\')')
            ->execute([Auth::id(), (int)Auth::user()['pos_terminal_no'], now(), $opening]);
        flash('success', 'Đã mở ca làm việc với tiền đầu ca ' . money($opening) . '.');
        redirect('/reports/shift');
    }

    public function showShift(string $id): void
    {
        $shiftId = (int)$id;
        $pdo = Database::pdo();
        $st = $pdo->prepare('SELECT sh.*, u.full_name FROM shifts sh JOIN users u ON u.user_id = sh.user_id WHERE sh.shift_id = ?');
        $st->execute([$shiftId]);
        $shift = $st->fetch();
        if (!$shift) {
            flash('error', 'Không tìm thấy ca làm việc.');
            redirect('/reports');
        }
        $cash = $this->expectedCash($shiftId);
        $expected = $cash + (float)$shift['opening_cash'];
        $tx = $pdo->prepare("SELECT s.*, t.table_code FROM sales s LEFT JOIN dining_tables t ON t.table_id = s.table_id WHERE s.shift_id = ? ORDER BY s.created_at");
        $tx->execute([$shiftId]);
        layout('reports/shift-detail', [
            'title' => 'Ca #' . $shiftId, 'shift' => $shift, 'cash' => $cash, 'expected' => $expected, 'transactions' => $tx->fetchAll(),
        ]);
    }

    public function export(string $type): void
    {
        $from = (string)input('from', date('Y-m-d'));
        $to = (string)input('to', date('Y-m-d'));
        $pdo = Database::pdo();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="pos-' . $type . '-' . $from . '_' . $to . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        if ($type === 'sales') {
            fputcsv($out, ['So bill', 'Thoi gian', 'Ban', 'Nhan vien', 'Khach hang', 'Tam tinh', 'Chiet khau', 'VAT', 'Tong tien', 'Hinh thuc', 'Trang thai'], ';', '"', '');
            $st = $pdo->prepare("SELECT s.bill_no, s.paid_at, t.table_code, u.full_name, c.name, s.subtotal, s.discount_amt, s.vat_amt, s.total_amount + s.deposit_amt, s.payment_type, s.status
                FROM sales s JOIN users u ON u.user_id = s.user_id LEFT JOIN dining_tables t ON t.table_id = s.table_id LEFT JOIN customers c ON c.customer_id = s.customer_id
                WHERE DATE(s.created_at) BETWEEN ? AND ? ORDER BY s.created_at DESC");
            $st->execute([$from, $to]);
            foreach ($st->fetchAll() as $r) fputcsv($out, array_values($r), ';', '"', '');
        } else {
            fputcsv($out, ['Hang muc', 'So luong', 'Doanh thu'], ';', '"', '');
            $st = $pdo->prepare("SELECT m.name_vi, SUM(si.quantity), SUM(si.quantity * si.unit_price)
                FROM sale_items si JOIN sales s ON s.sale_id = si.sale_id AND s.status = 'paid' JOIN menu_items m ON m.item_id = si.item_id
                WHERE DATE(s.paid_at) BETWEEN ? AND ? GROUP BY m.item_id ORDER BY 3 DESC");
            $st->execute([$from, $to]);
            foreach ($st->fetchAll(\PDO::FETCH_NUM) as $r) fputcsv($out, $r, ';', '"', '');
        }
        fclose($out);
        exit;
    }

    private function currentShift(): ?array
    {
        $st = Database::pdo()->prepare("SELECT * FROM shifts WHERE user_id = ? AND status = 'open' ORDER BY shift_id DESC LIMIT 1");
        $st->execute([Auth::id()]);
        $row = $st->fetch();
        return $row ?: null;
    }

    private function expectedCash(int $shiftId): float
    {
        $st = Database::pdo()->prepare("SELECT COALESCE(SUM(total_amount + deposit_amt),0) FROM sales WHERE shift_id = ? AND status = 'paid' AND payment_type = 'cash' AND sale_type = 'pos'");
        $st->execute([$shiftId]);
        return (float)$st->fetchColumn();
    }

    /** Tổng hợp báo cáo theo ngày / ca / máy POS */
    public function summary(string $from, string $to, bool $byShift = false, int $terminal = 0): array
    {
        $pdo = Database::pdo();
        $where = "s.status = 'paid' AND s.sale_type = 'pos' AND DATE(s.paid_at) BETWEEN ? AND ?";
        $params = [$from, $to];
        if ($terminal > 0) {
            $where .= ' AND s.terminal_no = ?';
            $params[] = $terminal;
        }
        $byStaff = $pdo->prepare("SELECT u.full_name, COUNT(*) bills, SUM(s.total_amount + s.deposit_amt) total,
            SUM(CASE WHEN s.payment_type = 'cash' THEN s.total_amount + s.deposit_amt ELSE 0 END) cash,
            SUM(CASE WHEN s.payment_type IN ('card_domestic','card_intl') THEN s.total_amount + s.deposit_amt ELSE 0 END) card,
            SUM(CASE WHEN s.payment_type = 'transfer' THEN s.total_amount + s.deposit_amt ELSE 0 END) transfer,
            SUM(CASE WHEN s.payment_type = 'room' THEN s.total_amount + s.deposit_amt ELSE 0 END) room
            FROM sales s JOIN users u ON u.user_id = s.user_id WHERE $where GROUP BY u.user_id ORDER BY total DESC");
        $byStaff->execute($params);
        $staff = $byStaff->fetchAll();

        $byPay = $pdo->prepare("SELECT s.payment_type, COUNT(*) cnt, SUM(s.total_amount + s.deposit_amt) total FROM sales s WHERE $where GROUP BY s.payment_type");
        $byPay->execute($params);
        $pay = $byPay->fetchAll();

        $tot = ['bills' => 0, 'total' => 0.0, 'discount' => 0.0, 'vat' => 0.0, 'guests' => 0];
        foreach ($staff as $r) {
            $tot['bills'] += (int)$r['bills'];
            $tot['total'] += (float)$r['total'];
            $tot['guests'] += 0;
        }
        $discSt = $pdo->prepare("SELECT COALESCE(SUM(s.discount_amt),0), COALESCE(SUM(s.vat_amt),0) FROM sales s WHERE $where");
        $discSt->execute($params);
        [$tot['discount'], $tot['vat']] = array_map('floatval', $discSt->fetch(\PDO::FETCH_NUM) ?: [0, 0]);

        $voids = $pdo->prepare("SELECT COUNT(*), COALESCE(SUM(s.total_amount),0) FROM sales s WHERE s.status = 'void' AND DATE(s.created_at) BETWEEN ? AND ?");
        $voids->execute([$from, $to]);
        $voidInfo = $voids->fetch(\PDO::FETCH_NUM) ?: [0, 0];

        $returns = $pdo->prepare("SELECT COUNT(*), COALESCE(SUM(-s.total_amount),0) FROM sales s WHERE s.status = 'returned' AND DATE(s.created_at) BETWEEN ? AND ?");
        $returns->execute([$from, $to]);
        $returnInfo = $returns->fetch(\PDO::FETCH_NUM) ?: [0, 0];

        $tx = $pdo->prepare("SELECT s.*, u.full_name staff, t.table_code FROM sales s JOIN users u ON u.user_id = s.user_id LEFT JOIN dining_tables t ON t.table_id = s.table_id WHERE $where ORDER BY s.paid_at DESC LIMIT 50");
        $tx->execute($params);

        return [
            'from' => $from, 'to' => $to,
            'staff' => $staff, 'pay' => $pay, 'totals' => $tot,
            'voids' => (int)$voidInfo[0], 'void_amount' => (float)$voidInfo[1],
            'returns' => (int)$returnInfo[0], 'return_amount' => (float)$returnInfo[1],
            'transactions' => $tx->fetchAll(),
            'net' => $tot['total'] - (float)$returnInfo[1],
        ];
    }
}