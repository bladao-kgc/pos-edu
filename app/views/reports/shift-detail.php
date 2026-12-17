<?php /** reports/shift-detail.php — Chi tiết một ca */
?>
<div class="page-head">
  <div class="row center-y" style="gap:12px">
    <a class="btn btn-ghost btn-icon" href="<?= url('/reports') ?>"><?= icon('back') ?></a>
    <div>
      <h1>Ca #<?= (int)$shift['shift_id'] ?> · <?= e($shift['full_name']) ?></h1>
      <div class="sub">Máy POS #<?= (int)$shift['terminal_no'] ?> · Mở <?= e(date('d/m/Y H:i', strtotime((string)$shift['opened_at']))) ?><?= $shift['closed_at'] ? ' · Chốt ' . e(date('H:i d/m/Y', strtotime((string)$shift['closed_at']))) : '' ?></div>
    </div>
  </div>
  <span class="badge <?= $shift['status'] === 'open' ? 'blue' : 'green' ?>" style="align-self:center;padding:8px 12px"><?= $shift['status'] === 'open' ? 'Đang mở' : 'Đã chốt' ?></span>
</div>

<div class="grid-4 mb-3">
  <div class="card stat blue"><div class="card-body"><div class="label">Tiền đầu ca</div><div class="value mono"><?= e(money($shift['opening_cash'])) ?></div></div></div>
  <div class="card stat ink"><div class="card-body"><div class="label">Tiền mặt đã thu</div><div class="value mono"><?= e(money($cash)) ?></div></div></div>
  <div class="card stat yellow"><div class="card-body"><div class="label">Dự kiến trong két</div><div class="value mono"><?= e(money($expected)) ?></div></div></div>
  <div class="card stat <?= ($shift['difference'] !== null && (float)$shift['difference'] != 0) ? 'red' : 'blue' ?>"><div class="card-body"><div class="label">Chênh lệch</div><div class="value mono"><?= $shift['difference'] !== null ? e(money($shift['difference'])) : '—' ?></div><div class="meta">Thực đếm: <?= $shift['counted_cash'] !== null ? e(money($shift['counted_cash'])) : '—' ?></div></div></div>
</div>

<div class="card">
  <div class="card-head"><h2>Giao dịch trong ca</h2><span class="badge outline mono"><?= count($transactions) ?> giao dịch</span></div>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Bill</th><th>Thời gian</th><th>Bàn</th><th class="right">Tổng tiền</th><th>Hình thức</th><th>Trạng thái</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($transactions as $t): ?>
        <tr>
          <td class="mono strong"><?= e($t['bill_no'] ?? 'TMP-' . str_pad((string)$t['sale_id'], 4, '0', STR_PAD_LEFT)) ?></td>
          <td class="small"><?= e(date('H:i d/m', strtotime((string)$t['created_at']))) ?></td>
          <td><?= e($t['table_code'] ?? '—') ?></td>
          <td class="right mono"><?= e(money($t['total_amount'])) ?></td>
          <td><?= $t['payment_type'] ? e(payment_label((string)$t['payment_type'])) : '—' ?></td>
          <td><span class="badge <?= $t['status'] === 'paid' ? 'green' : ($t['status'] === 'void' ? 'red' : 'blue') ?>"><?= e(status_label((string)$t['status'])) ?></span></td>
          <td class="right"><a class="btn btn-sm" href="<?= url('/history/' . (int)$t['sale_id']) ?>"><?= icon('search') ?></a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$transactions): ?><tr><td colspan="7" class="empty">Ca chưa có giao dịch.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>