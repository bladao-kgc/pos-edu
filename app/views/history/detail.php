<?php /** Chi tiết giao dịch: hủy bill, trả hàng, in chứng từ */
use Core\Auth;
$canVoid = Auth::can('approve_void');
?>
<div class="page-head">
  <div class="row center-y" style="gap:12px">
    <a class="btn btn-ghost btn-icon" href="<?= url('/history') ?>"><?= icon('back') ?></a>
    <div>
      <h1>Giao dịch <span class="mono"><?= e($sale['bill_no'] ?? '#' . $sale['sale_id']) ?></span></h1>
      <div class="sub">
        <?= e(date('d/m/Y H:i', strtotime((string)$sale['created_at']))) ?>
        · Bàn <?= e($sale['table_code'] ?? 'mang về') ?>
        · Nhân viên <?= e($sale['staff']) ?>
        · Máy POS #<?= (int)$sale['terminal_no'] ?>
      </div>
    </div>
  </div>
  <div class="row" style="gap:8px">
    <span class="badge <?= match ($sale['status']) {
        'paid' => 'green', 'void' => 'red', 'returned' => 'yellow', default => 'blue',
    } ?>" style="align-self:center;padding:8px 12px"><?= e(status_label((string)$sale['status'])) ?></span>
    <?php if ($sale['status'] === 'paid'): ?>
      <a class="btn" href="<?= url('/history/' . (int)$sale['sale_id'] . '/print') ?>" target="_blank"><?= icon('print') ?> In hóa đơn</a>
    <?php endif; ?>
    <?php if ($sale['status'] === 'returned'): ?>
      <a class="btn" href="<?= url('/history/' . (int)$sale['sale_id'] . '/return-print') ?>" target="_blank"><?= icon('print') ?> In phiếu trả (R50062)</a>
    <?php endif; ?>
  </div>
</div>

<div class="order-grid">
  <div class="card">
    <div class="card-head"><h2>Chi tiết món</h2><span class="badge outline mono"><?= count($items) ?> dòng</span></div>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Món</th><th class="right">SL</th><th class="right">Đơn giá</th><th class="right">Thành tiền</th></tr></thead>
        <tbody>
        <?php foreach ($items as $it): ?>
          <tr>
            <td><div class="strong"><?= e($it['name_vi']) ?></div><?php if ($it['modifier_note']): ?><div class="tiny" style="color:var(--yellow-700)">↳ <?= e($it['modifier_note']) ?></div><?php endif; ?></td>
            <td class="right mono"><?= e(num($it['quantity'])) ?></td>
            <td class="right mono"><?= e(num($it['unit_price'])) ?></td>
            <td class="right mono strong <?= (float)$it['quantity'] < 0 ? 'text-red' : '' ?>"><?= e(num($it['quantity'] * $it['unit_price'])) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr><td colspan="3">Tạm tính</td><td class="right mono"><?= e(money($sale['subtotal'])) ?></td></tr>
          <tr><td colspan="3">Chiết khấu (<?= e(num((float)$sale['discount_pct'])) ?>%)</td><td class="right mono text-red">-<?= e(money($sale['discount_amt'])) ?></td></tr>
          <tr><td colspan="3">VAT 8%</td><td class="right mono"><?= e(money($sale['vat_amt'])) ?></td></tr>
          <tr><td colspan="3" style="font-size:17px">Tổng cộng</td><td class="right mono" style="font-size:18px"><?= e(money($sale['total_amount'])) ?></td></tr>
        </tfoot>
      </table>
    </div>
  </div>

  <div class="stack">
    <div class="card">
      <div class="card-head"><h2>Thông tin</h2></div>
      <div class="card-body stack" style="gap:8px">
        <div class="row between small"><span class="muted">Hình thức thanh toán</span><b><?= $sale['payment_type'] ? e(payment_label((string)$sale['payment_type'])) : '—' ?></b></div>
        <div class="row between small"><span class="muted">Khách hàng</span><b><?= e($sale['customer_name'] ?? 'Khách lẻ') ?></b></div>
        <div class="row between small"><span class="muted">Số khách</span><b><?= (int)$sale['guests'] ?></b></div>
        <div class="row between small"><span class="muted">Thời điểm thanh toán</span><b><?= $sale['paid_at'] ? e(date('H:i d/m/Y', strtotime((string)$sale['paid_at']))) : '—' ?></b></div>
        <div class="row between small"><span class="muted">Transaction No.</span><b class="mono"><?= (int)($sale['transaction_no'] ?? 0) ?></b></div>
        <?php if ($sale['status'] === 'void'): ?>
          <div class="alert error"><?= icon('alert') ?><div class="small">
            Hủy lúc <?= e(date('d/m/Y H:i', strtotime((string)$sale['void_at']))) ?> bởi <?= e($voidBy ?: 'N/A') ?><br>Lý do: <?= e($sale['void_reason']) ?>
          </div></div>
        <?php endif; ?>
        <?php if ($sale['note']): ?><div class="small muted">Ghi chú: <?= e($sale['note']) ?></div><?php endif; ?>
      </div>
    </div>

    <?php if ($canVoid && $sale['status'] === 'paid'): ?>
    <div class="card">
      <div class="card-head"><h2>Thao tác quản lý</h2></div>
      <div class="card-body stack" style="gap:10px">
        <button class="btn btn-warn" type="button" data-open="dlg-return"><?= icon('split') ?> Lập phiếu trả hàng</button>
        <button class="btn btn-danger" type="button" data-open="dlg-void"><?= icon('trash') ?> Hủy hóa đơn</button>
        <div class="tiny muted">Hủy bill phải có lý do và được ghi nhật ký để đối soát kết ca.</div>
      </div>
    </div>
    <?php endif; ?>

    <?php if ($returns): ?>
    <div class="card">
      <div class="card-head"><h2>Phiếu trả hàng liên quan</h2></div>
      <div class="card-body stack" style="gap:8px">
        <?php foreach ($returns as $r): ?>
          <div class="row between center-y">
            <a class="mono strong" href="<?= url('/history/' . (int)$r['sale_id']) ?>"><?= e($r['bill_no']) ?></a>
            <span class="mono text-red"><?= e(money($r['total_amount'])) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
</div>

<dialog class="modal" id="dlg-void">
  <form method="post" action="<?= url('/history/' . (int)$sale['sale_id'] . '/void') ?>">
    <?= csrf_field() ?>
    <div class="m-head"><h2>Xác nhận hủy hóa đơn</h2><button type="button" class="close-x" data-close>×</button></div>
    <div class="m-body">
      <div class="alert error"><?= icon('alert') ?><div class="small">Hóa đơn sẽ chuyển sang trạng thái <b>Đã hủy</b>. Nếu hóa đơn đã thanh toán, hệ thống sẽ hoàn kho nguyên vật liệu. Doanh thu kết ca sẽ bị trừ đúng theo giá trị bill.</div></div>
      <div class="field"><label>Lý do hủy (bắt buộc)</label><textarea class="textarea" name="reason" rows="3" required placeholder="VD: Nhập sai món, khách đổi ý, thanh toán trùng…"></textarea></div>
    </div>
    <div class="m-foot"><button type="button" class="btn" data-close>Thôi</button><button class="btn btn-danger" type="submit">Xác nhận hủy</button></div>
  </form>
</dialog>

<dialog class="modal" id="dlg-return">
  <form method="post" action="<?= url('/history/' . (int)$sale['sale_id'] . '/return') ?>" data-once>
    <?= csrf_field() ?>
    <div class="m-head"><h2>Lập phiếu trả hàng</h2><button type="button" class="close-x" data-close>×</button></div>
    <div class="m-body">
      <div class="table-wrap" style="max-height:300px;overflow:auto">
        <table class="table compact">
          <thead><tr><th>Món</th><th class="right">Đã bán</th><th class="right" style="width:110px">SL trả</th></tr></thead>
          <tbody>
          <?php foreach ($items as $it): ?>
            <tr>
              <td><?= e($it['name_vi']) ?></td>
              <td class="right mono"><?= e(num($it['quantity'])) ?></td>
              <td class="right"><input class="input mono" type="number" min="0" max="<?= (float)$it['quantity'] ?>" step="0.5" name="return_qty[<?= (int)$it['sale_item_id'] ?>]" placeholder="0"></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="alert warn small"><?= icon('info') ?> Phiếu trả hàng ghi âm số lượng và thành tiền để đối soát. Chỉ lập khi đã được Quản lý ca phê duyệt.</div>
    </div>
    <div class="m-foot"><button type="button" class="btn" data-close>Thôi</button><button class="btn btn-primary" type="submit">Lập phiếu & in</button></div>
  </form>
</dialog>