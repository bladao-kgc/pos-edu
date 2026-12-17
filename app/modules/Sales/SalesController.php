<?php
namespace App\Modules\Sales;

use App\Modules\Order\OrderService;
use Core\Auth;
use Core\Database;

final class SalesController
{
    public function index(): void
    {
        $pdo = Database::pdo();
        $from = (string)input('from', date('Y-m-d', strtotime('-7 days')));
        $to = (string)input('to', date('Y-m-d'));
        $q = (string)input('q', '');
        $status = (string)input('status', '');
        $pay = (string)input('payment_type', '');

        $where = ['DATE(s.created_at) BETWEEN ? AND ?'];
        $params = [$from, $to];
        if ($q !== '') {
            $where[] = '(s.bill_no LIKE ? OR s.transaction_no = ? OR c.name LIKE ? OR t.table_code LIKE ?)';
            $params[] = '%' . $q . '%';
            $params[] = (int)$q;
            $params[] = '%' . $q . '%';
            $params[] = '%' . $q . '%';
        }
        if (in_array($status, ['paid', 'void', 'returned', 'open'], true)) {
            $where[] = 's.status = ?';
            $params[] = $status;
        }
        if ($pay !== '') {
            $where[] = 's.payment_type = ?';
            $params[] = $pay;
        }
        $sql = "SELECT s.*, u.full_name staff, t.table_code, c.name customer_name
                FROM sales s
                JOIN users u ON u.user_id = s.user_id
                LEFT JOIN dining_tables t ON t.table_id = s.table_id
                LEFT JOIN customers c ON c.customer_id = s.customer_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY s.created_at DESC LIMIT 300";
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $rows = $st->fetchAll();

        $sum = ['paid' => 0.0, 'void' => 0, 'returns' => 0.0];
        foreach ($rows as $r) {
            if ($r['status'] === 'paid') $sum['paid'] += (float)$r['total_amount'] + (float)$r['deposit_amt'];
            if ($r['status'] === 'returned') $sum['returns'] += abs((float)$r['total_amount']);
            if ($r['status'] === 'void') $sum['void']++;
        }

        layout('history/index', [
            'title' => t('nav.history'),
            'rows' => $rows,
            'from' => $from, 'to' => $to, 'q' => $q, 'status' => $status, 'pay' => $pay,
            'sum' => $sum,
        ]);
    }

    public function detail(string $id): void
    {
        $saleId = (int)$id;
        $sale = OrderService::find($saleId);
        if (!$sale) {
            flash('error', 'Không tìm thấy giao dịch.');
            redirect('/history');
        }
        $items = OrderService::items($saleId);
        $st = Database::pdo()->prepare('SELECT u.full_name FROM users u JOIN sales s ON s.void_by = u.user_id WHERE s.sale_id = ?');
        $st->execute([$saleId]);
        $voidBy = $st->fetchColumn();
        $children = Database::pdo()->prepare("SELECT * FROM sales WHERE parent_sale_id = ? ORDER BY sale_id DESC");
        $children->execute([$saleId]);
        layout('history/detail', [
            'title' => 'Giao dịch ' . ($sale['bill_no'] ?? '#' . $saleId),
            'sale' => $sale, 'items' => $items, 'voidBy' => $voidBy, 'returns' => $children->fetchAll(),
        ]);
    }

    public function requestVoid(string $id): void
    {
        csrf_check();
        $saleId = (int)$id;
        $reason = (string)input('reason', '');
        if (mb_strlen($reason) < 3) {
            flash('error', 'Vui lòng ghi rõ lý do hủy hóa đơn.');
            redirect('/history/' . $saleId);
        }
        $sale = OrderService::find($saleId);
        if (!$sale) {
            flash('error', 'Không tìm thấy hóa đơn.');
            redirect('/history');
        }
        if ($sale['status'] === 'void') {
            flash('warn', 'Hóa đơn đã được hủy trước đó.');
            redirect('/history/' . $saleId);
        }
        $res = OrderService::void($saleId, Auth::id(), $reason);
        if ($res['ok']) {
            flash('success', 'Đã hủy hóa đơn và hoàn kho nguyên vật liệu.');
        } else {
            flash('error', $res['error'] ?? 'Không hủy được hóa đơn.');
        }
        redirect('/history/' . $saleId);
    }

    public function createReturn(string $id): void
    {
        csrf_check();
        $saleId = (int)$id;
        $qty = array_map('floatval', (array)($_POST['return_qty'] ?? []));
        $qty = array_filter($qty, fn($v) => $v > 0);
        if (!$qty) {
            flash('error', 'Chưa nhập số lượng trả cho món nào.');
            redirect('/history/' . $saleId);
        }
        $returnId = OrderService::createReturn($saleId, $qty, Auth::id());
        if ($returnId) {
            flash('success', 'Đã lập phiếu trả hàng, mã chứng từ R50062 đã sẵn sàng để in.');
            redirect('/history/' . $returnId . '/return-print');
        }
        flash('error', 'Không lập được phiếu trả hàng.');
        redirect('/history/' . $saleId);
    }

    public function printBill(string $id): void
    {
        $saleId = (int)$id;
        $sale = OrderService::find($saleId);
        if (!$sale) redirect('/history');
        $items = OrderService::items($saleId);
        layout('docs/receipt', ['title' => 'Hóa đơn ' . $sale['bill_no'], 'sale' => $sale, 'items' => $items], 'layouts/doc');
    }

    public function printReturn(string $id): void
    {
        $saleId = (int)$id;
        $sale = OrderService::find($saleId);
        if (!$sale || $sale['status'] !== 'returned') {
            flash('error', 'Đây không phải phiếu trả hàng.');
            redirect('/history');
        }
        $items = OrderService::items($saleId);
        $orig = $sale['parent_sale_id'] ? Database::pdo()->query('SELECT * FROM sales WHERE sale_id = ' . (int)$sale['parent_sale_id'])->fetch() : null;
        layout('docs/return', ['title' => 'Phiếu đổi trả ' . $sale['bill_no'], 'sale' => $sale, 'items' => $items, 'orig' => $orig], 'layouts/doc');
    }
}