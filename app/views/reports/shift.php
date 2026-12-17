<?php /** reports/shift.php — Quản lý ca & chốt ca Z/X */
use Core\Auth;
?>
<div class="page-head">
  <div>
    <h1>Báo cáo kết ca (Z/X)</h1>
    <div class="sub">Chọn ngày và máy POS, sau đó in báo cáo thu tiền kết ca theo mẫu R50065.</div>
  </div>
  <div class="row" style="gap:8px">
    <?php if (!$currentShift): ?>
      <button class="btn btn-primary" type="button" data-open="dlg-open-shift"><?= icon('plus') ?> Mở ca</button>
    <?php else: ?>
      <span class="badge blue" style="align-self:center;padding:8px 12px">Ca mở từ <?= e(date('H:i d/m', strtotime((string)$currentShift['opened_at']))) ?></span>
    <?php endif; ?>
    <a class="btn btn-dark" href="<?= url('/reports/shift/print?date=' . $date . '&terminal=' . $terminal) ?>" target="_blank"><?= icon('print') ?> In báo cáo kết ca</a>
  </div>
</div>

<form method="get" action="<?= url('/reports/shift') ?>" class="card mb-2">
  <div class="card-body row wrap" style="gap:10px;align-items:end">
    <div class="field" style="min-width:160px"><label>Ngày làm việc</label><input class="input" type="date" name="date" value="<?= e($date) ?>"></div>
    <div class="field" style="min-width:160px"><label>Máy POS</label>
      <select class="select" name="terminal">
        <?php foreach ([1, 2, 3] as $t): ?><option value="<?= $t ?>" <?= $terminal === $t ? 'selected' : '' ?>>Máy POS #<?= $t ?></option><?php endforeach; ?>
      </select>
    </div>
    <button class="btn btn-primary" type="submit"><?= icon('search') ?> Xem báo cáo</button>
    <a class="btn" href="<?= url('/reports/shift?date=' . date('Y-m-d') . '&terminal=' . $terminal) ?>">Hôm nay</a>
  </div>
</form>

<div class="grid-4 mb-3">
  <div class="card stat blue"><div class="card-body"><div class="label">Doanh thu</div><div class="value mono"><?= e(money($summary['totals']['total'])) ?></div><div class="meta"><?= (int)$summary['totals']['bills'] ?> bill</div></div></div>
  <div class="card stat ink"><div class="card-body"><div class="label">Doanh thu thuần</div><div class="value mono"><?= e(money($summary['net'])) ?></div><div class="meta">Sau trả hàng</div></div></div>
  <div class="card stat yellow"><div class="card-body"><div class="label">Chiết khấu</div><div class="value mono"><?= e(money($summary['totals']['discount'])) ?></div><div class="meta">VAT <?= e(money($summary['totals']['vat'])) ?></div></div></div>
  <div class="card stat red"><div class="card-body"><div class="label">Huỷ / Trả</div><div class="value mono"><?= (int)$summary['voids'] ?> / <?= (int)$summary['returns'] ?></div><div class="meta"><?= e(money($summary['void_amount'] + $summary['return_amount'])) ?></div></div></div>
</div>

<div class="grid-2">
  <div class="card">
    <div class="card-head"><h2>Doanh số theo nhân viên</h2></div>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Nhân viên</th><th class="right">Bill</th><th class="right">Tiền mặt</th><th class="right">Thẻ</th><th class="right">Chuyển khoản</th><th class="right">Tổng</th></tr></thead>
        <tbody>
        <?php foreach ($summary['staff'] as $s): ?>
          <tr>
            <td class="strong"><?= e($s['full_name']) ?></td>
            <td class="right mono"><?= (int)$s['bills'] ?></td>
            <td class="right mono"><?= e(num($s['cash'])) ?></td>
            <td class="right mono"><?= e(num($s['card'])) ?></td>
            <td class="right mono"><?= e(num($s['transfer'])) ?></td>
            <td class="right mono strong"><?= e(num($s['total'])) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$summary['staff']): ?><tr><td colspan="6" class="empty">Không có giao dịch.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-head"><h2>Hình thức thanh toán</h2></div>
    <div class="card-body stack" style="gap:10px">
      <?php foreach ($summary['pay'] as $p): ?>
        <div class="row between center-y"><span><?= e(payment_label((string)$p['payment_type'])) ?></span><b class="mono"><?= e(money($p['total'])) ?></b></div>
      <?php endforeach; ?>
      <?php if (!$summary['pay']): ?><div class="empty">Không có giao dịch.</div><?php endif; ?>
      <?php if ($currentShift): ?>
        <hr style="border:0;border-top:1px solid var(--line);margin:6px 0">
        <button class="btn btn-dark" type="button" data-open="dlg-close-shift"><?= icon('lock') ?> Chốt ca hiện tại</button>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="card mt-3">
  <div class="card-head"><h2>Ca làm việc ngày <?= e(date('d/m/Y', strtotime($date))) ?> · Máy #<?= $terminal ?></h2></div>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Ca</th><th>Nhân viên</th><th>Mở ca</th><th>Chốt ca</th><th class="right">Đầu ca</th><th class="right">Dự kiến</th><th class="right">Thực đếm</th><th class="right">Chênh lệch</th><th>Trạng thái</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($shifts as $sh): ?>
        <tr>
          <td class="mono">#<?= (int)$sh['shift_id'] ?></td>
          <td><?= e($sh['full_name']) ?></td>
          <td class="small"><?= e(date('H:i', strtotime((string)$sh['opened_at']))) ?></td>
          <td class="small"><?= $sh['closed_at'] ? e(date('H:i', strtotime((string)$sh['closed_at']))) : '—' ?></td>
          <td class="right mono"><?= e(num($sh['opening_cash'])) ?></td>
          <td class="right mono"><?= $sh['closing_cash'] !== null ? e(num($sh['closing_cash'])) : '—' ?></td>
          <td class="right mono"><?= $sh['counted_cash'] !== null ? e(num($sh['counted_cash'])) : '—' ?></td>
          <td class="right mono <?= $sh['difference'] !== null && (float)$sh['difference'] != 0 ? 'text-red strong' : '' ?>"><?= $sh['difference'] !== null ? e(num($sh['difference'])) : '—' ?></td>
          <td><span class="badge <?= $sh['status'] === 'open' ? 'blue' : 'green' ?>"><?= $sh['status'] === 'open' ? 'Đang mở' : 'Đã chốt' ?></span></td>
          <td class="right"><a class="btn btn-sm" href="<?= url('/reports/shift/' . (int)$sh['shift_id']) ?>"><?= icon('search') ?></a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$shifts): ?><tr><td colspan="10" class="empty">Chưa có ca trong ngày.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<dialog class="modal" id="dlg-open-shift">
  <form method="post" action="<?= url('/reports/shift/open') ?>">
    <?= csrf_field() ?>
    <div class="m-head"><h2>Mở ca làm việc</h2><button type="button" class="close-x" data-close>×</button></div>
    <div class="m-body">
      <div class="field"><label>Tiền mặt đầu ca (₫)</label><input class="input mono" type="number" min="0" step="1000" name="opening_cash" value="500000"></div>
      <div class="alert info small"><?= icon('info') ?> Nhập số tiền lẻ đầu ca bàn giao từ ca trước. Con số này dùng để tính chênh lệch khi chốt ca.</div>
    </div>
    <div class="m-foot"><button type="button" class="btn" data-close>Huỷ</button><button class="btn btn-primary" type="submit">Mở ca</button></div>
  </form>
</dialog>

<?php if ($currentShift): ?>
<dialog class="modal" id="dlg-close-shift">
  <form method="post" action="<?= url('/reports/shift/close') ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="shift_id" value="<?= (int)$currentShift['shift_id'] ?>">
    <div class="m-head"><h2>Chốt ca #<?= (int)$currentShift['shift_id'] ?></h2><button type="button" class="close-x" data-close>×</button></div>
    <div class="m-body">
      <div class="grid-2">
        <div class="field"><label>Tiền đầu ca</label><input class="input mono" value="<?= e(num($currentShift['opening_cash'])) ?>" disabled></div>
        <div class="field"><label>Dự kiến trong két được tính tự động</label><input class="input mono" placeholder="≈ tiền mặt đã thu + đầu ca" disabled></div>
      </div>
      <div class="field"><label>Số tiền mặt thực đếm (₫)</label><input class="input mono" type="number" min="0" step="5000" name="counted_cash" required></div>
      <div class="field"><label>Ghi chú đối soát</label><textarea class="textarea" name="note" rows="2" placeholder="VD: Khớp quỹ, hoặc ghi rõ chênh lệch"></textarea></div>
      <div class="alert warn small"><?= icon('alert') ?> Chỉ chốt ca sau khi đã kiểm tra hóa đơn huỷ và phiếu trả hàng.</div>
    </div>
    <div class="m-foot"><button type="button" class="btn" data-close>Huỷ</button><button class="btn btn-dark" type="submit">Chốt ca & in</button></div>
  </form>
</dialog>
<?php endif; ?>