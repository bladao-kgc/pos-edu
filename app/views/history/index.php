<?php /** Lịch sử giao dịch */ ?>
<div class="page-head">
  <div>
    <h1><?= e(t('nav.history')) ?></h1>
    <div class="sub">Tra cứu hóa đơn, xem chi tiết, hủy bill và lập phiếu trả hàng theo quy trình SOP.</div>
  </div>
</div>

<form method="get" action="<?= url('/history') ?>" class="card mb-2">
  <div class="card-body row wrap" style="gap:10px;align-items:end">
    <div class="field" style="min-width:140px"><label>Từ ngày</label><input class="input" type="date" name="from" value="<?= e($from) ?>"></div>
    <div class="field" style="min-width:140px"><label>Đến ngày</label><input class="input" type="date" name="to" value="<?= e($to) ?>"></div>
    <div class="field grow" style="min-width:200px"><label>Tìm kiếm (bill, bàn, khách)</label><input class="input" name="q" value="<?= e($q) ?>" placeholder="Ví dụ: P250001 hoặc tên khách"></div>
    <div class="field" style="min-width:150px"><label>Trạng thái</label>
      <select class="select" name="status">
        <option value="">Tất cả</option>
        <?php foreach (['paid' => 'Đã thanh toán', 'void' => 'Đã hủy', 'returned' => 'Trả hàng', 'open' => 'Đang mở'] as $k => $v): ?>
          <option value="<?= e($k) ?>" <?= $status === $k ? 'selected' : '' ?>><?= e($v) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field" style="min-width:150px"><label>Thanh toán</label>
      <select class="select" name="payment_type">
        <option value="">Tất cả</option>
        <?php foreach (['cash', 'card_domestic', 'card_intl', 'transfer', 'room'] as $k): ?>
          <option value="<?= e($k) ?>" <?= $pay === $k ? 'selected' : '' ?>><?= e(payment_label($k)) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button class="btn btn-primary" type="submit"><?= icon('search') ?> Lọc</button>
    <a class="btn" href="<?= url('/history?from=' . date('Y-m-d') . '&to=' . date('Y-m-d')) ?>">Hôm nay</a>
    <a class="btn btn-ghost" href="<?= url('/reports/export/sales?from=' . $from . '&to=' . $to) ?>"><?= icon('download') ?> CSV</a>
  </div>
</form>

<div class="grid-3 mb-2">
  <div class="card stat blue"><div class="card-body"><div class="label">Doanh thu đã thanh toán</div><div class="value mono"><?= e(money($sum['paid'])) ?></div></div></div>
  <div class="card stat red"><div class="card-body"><div class="label">Giá trị hoàn trả</div><div class="value mono">-<?= e(money($sum['returns'])) ?></div></div></div>
  <div class="card stat yellow"><div class="card-body"><div class="label">Số hóa đơn hủy</div><div class="value mono"><?= (int)$sum['void'] ?></div></div></div>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr><th>Bill</th><th>Thời gian</th><th>Bàn</th><th>Nhân viên</th><th>Khách</th><th>Hình thức</th><th class="right">Tổng tiền</th><th>Trạng thái</th><th class="right">Thao tác</th></tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="mono strong"><?= e($r['bill_no'] ?? 'TMP-' . str_pad((string)$r['sale_id'], 4, '0', STR_PAD_LEFT)) ?></td>
          <td class="small"><?= e(date('d/m/Y H:i', strtotime((string)$r['created_at']))) ?></td>
          <td><?= e($r['table_code'] ?? '—') ?></td>
          <td><?= e($r['staff']) ?></td>
          <td><?= e($r['customer_name'] ?? 'Khách lẻ') ?></td>
          <td><?= $r['payment_type'] ? e(payment_label((string)$r['payment_type'])) : '—' ?></td>
          <td class="right mono strong"><?= e(money($r['total_amount'])) ?></td>
          <td>
            <span class="badge <?= match ($r['status']) {
                'paid' => 'green', 'void' => 'red', 'returned' => 'yellow', default => 'blue',
            } ?>"><?= e(status_label((string)$r['status'])) ?></span>
          </td>
          <td class="right nowrap">
            <a class="btn btn-sm" href="<?= url('/history/' . (int)$r['sale_id']) ?>"><?= icon('search') ?></a>
            <?php if ($r['status'] === 'paid'): ?>
              <a class="btn btn-sm" href="<?= url('/history/' . (int)$r['sale_id'] . '/print') ?>" target="_blank"><?= icon('print') ?> In</a>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="9" class="empty">Không có giao dịch phù hợp bộ lọc.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>