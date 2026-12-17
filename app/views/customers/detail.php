<?php /** customers/detail.php */
?>
<div class="page-head">
  <div class="row center-y" style="gap:12px">
    <a class="btn btn-ghost btn-icon" href="<?= url('/customers') ?>"><?= icon('back') ?></a>
    <div>
      <h1><?= e($c['name']) ?></h1>
      <div class="sub"><?= e($c['phone'] ?? 'Không có SĐT') ?> · <?= e($c['email'] ?? '') ?> · Hạng <?= e(strtoupper($c['loyalty_tier'])) ?></div>
    </div>
  </div>
</div>

<div class="grid-4 mb-3">
  <div class="card stat blue"><div class="card-body"><div class="label">Điểm tích luỹ</div><div class="value mono"><?= e(num($c['loyalty_points'])) ?></div></div></div>
  <div class="card stat ink"><div class="card-body"><div class="label">Số lượt đến</div><div class="value mono"><?= count($sales) ?></div></div></div>
  <div class="card stat yellow"><div class="card-body"><div class="label">Phòng khách sạn</div><div class="value mono"><?= e($c['room_no'] ?? '—') ?></div></div></div>
  <div class="card stat blue"><div class="card-body"><div class="label">Ghi chú</div><div class="small"><?= e($c['note'] ?? 'Không có') ?></div></div></div>
</div>

<div class="grid-2">
  <div class="card">
    <div class="card-head"><h2>Lịch sử giao dịch</h2></div>
    <div class="table-wrap">
      <table class="table compact">
        <thead><tr><th>Bill</th><th>Thời gian</th><th>Bàn</th><th class="right">Tổng tiền</th><th>Trạng thái</th></tr></thead>
        <tbody>
        <?php foreach ($sales as $s): ?>
          <tr>
            <td class="mono"><a href="<?= url('/history/' . (int)$s['sale_id']) ?>"><?= e($s['bill_no'] ?? 'TMP-' . $s['sale_id']) ?></a></td>
            <td class="small"><?= e(date('d/m/Y H:i', strtotime((string)$s['created_at']))) ?></td>
            <td><?= e($s['table_code'] ?? '—') ?></td>
            <td class="right mono strong"><?= e(money($s['total_amount'])) ?></td>
            <td class="small"><?= e(status_label((string)$s['status'])) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$sales): ?><tr><td colspan="5" class="empty">Khách chưa có giao dịch.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
  <div class="stack">
    <div class="card">
      <div class="card-head"><h2>Món yêu thích</h2></div>
      <div class="card-body stack" style="gap:10px">
        <?php foreach ($top as $t): ?>
          <div class="row between"><span><?= e($t['name_vi']) ?></span><b class="mono">×<?= e(num($t['qty'])) ?></b></div>
        <?php endforeach; ?>
        <?php if (!$top): ?><div class="empty">Chưa đủ dữ liệu.</div><?php endif; ?>
      </div>
    </div>
    <div class="card">
      <div class="card-head"><h2>Điều chỉnh điểm</h2></div>
      <div class="card-body">
        <form method="post" action="<?= url('/customers/' . (int)$c['customer_id'] . '/loyalty') ?>" class="row" style="gap:8px;align-items:end" data-once>
          <?= csrf_field() ?>
          <div class="field grow"><label>Điểm cộng / trừ</label><input class="input mono" type="number" name="delta" value="0"></div>
          <button class="btn btn-primary" type="submit">Cập nhật</button>
        </form>
      </div>
    </div>
  </div>
</div>