<?php
/** Màn hình thanh toán: chọn phương thức, nhập tiền khách đưa, tính tiền thối */
$grand = (float)$totals['total'];
?>
<div class="page-head">
  <div class="row center-y" style="gap:12px">
    <a class="btn btn-ghost btn-icon" href="<?= url('/order/' . (int)$sale['sale_id']) ?>"><?= icon('back') ?></a>
    <div>
      <h1>Thanh toán</h1>
      <div class="sub"><?= $sale['table_code'] ? 'Bàn ' . e($sale['table_code']) . ' · ' : '' ?><?= (int)$sale['guests'] ?> khách · Thu ngân <?= e($sale['staff']) ?></div>
    </div>
  </div>
</div>

<form method="post" action="<?= url('/order/' . (int)$sale['sale_id'] . '/pay') ?>" data-once class="order-grid">
  <?= csrf_field() ?>
  <div class="stack">
    <div class="card">
      <div class="card-head"><h2>Chi tiết hóa đơn</h2><span class="badge blue mono"><?= count($items) ?> món</span></div>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>Diễn giải</th><th class="right">SL</th><th class="right">Đơn giá</th><th class="right">Thành tiền</th></tr></thead>
          <tbody>
          <?php foreach ($items as $it): ?>
            <tr>
              <td>
                <div class="strong"><?= e($it['name_vi']) ?></div>
                <?php if ($it['modifier_note']): ?><div class="tiny" style="color:var(--yellow-700)">↳ <?= e($it['modifier_note']) ?></div><?php endif; ?>
              </td>
              <td class="right mono"><?= e(num($it['quantity'])) ?></td>
              <td class="right mono"><?= e(num($it['unit_price'])) ?></td>
              <td class="right mono strong"><?= e(num($it['quantity'] * $it['unit_price'])) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr><td colspan="3">Tạm tính</td><td class="right mono"><?= e(money($totals['subtotal'])) ?></td></tr>
            <tr><td colspan="3">Chiết khấu (<?= e(num((float)$sale['discount_pct'])) ?>%)</td><td class="right mono text-red">-<?= e(money($totals['discount'])) ?></td></tr>
            <tr><td colspan="3">Thuế GTGT 8%</td><td class="right mono"><?= e(money($totals['vat'])) ?></td></tr>
            <tr><td colspan="3" style="font-size:18px">Tổng thanh toán</td><td class="right mono" style="font-size:20px"><?= e(money($grand)) ?></td></tr>
          </tfoot>
        </table>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><h2>Phương thức thanh toán</h2></div>
      <div class="card-body">
        <div class="grid-3" style="gap:10px">
          <?php
          $methods = [
              ['cash', 'Tiền mặt', 'cash'],
              ['card_domestic', 'Thẻ nội địa (Napas)', 'card'],
              ['card_intl', 'Thẻ quốc tế (Visa/Master)', 'card'],
              ['transfer', 'Chuyển khoản', 'bank'],
              ['room', 'Tính vào phòng', 'bed'],
          ];
          foreach ($methods as $i => [$key, $label, $ic]): ?>
            <label class="btn" style="justify-content:flex-start;height:auto;padding:12px 14px;<?= $i === 0 ? 'border-color:var(--blue);background:var(--blue-100)' : '' ?>">
              <input type="radio" name="payment_type" value="<?= e($key) ?>" <?= $i === 0 ? 'checked' : '' ?> style="accent-color:var(--blue)">
              <?= icon($ic) ?> <span style="font-weight:600"><?= e($label) ?></span>
            </label>
          <?php endforeach; ?>
        </div>

        <div class="grid-2 mt-2">
          <div class="field">
            <label>Tiền khách đưa (₫)</label>
            <input class="input mono" type="number" name="cash_received" min="0" step="1000" placeholder="0" data-cash-received data-total="<?= (int)$grand ?>">
            <div class="small">Tiền thối lại: <b class="mono" data-cash-change>0 ₫</b></div>
            <div class="row wrap mt-1" data-cash-calc="[name=cash_received]" style="gap:6px">
              <?php foreach ([50000, 100000, 200000, 500000] as $note): ?>
                <button type="button" class="btn btn-sm" data-note="<?= $note ?>"><?= e(num($note / 1000)) ?>k</button>
              <?php endforeach; ?>
              <button type="button" class="btn btn-sm" data-note="<?= (int)$grand ?>">Đủ tiền</button>
              <button type="button" class="btn btn-sm btn-ghost" data-clear>Xoá</button>
            </div>
          </div>
          <div class="field">
            <label>Gắn khách hàng (tích điểm CRM)</label>
            <select class="select" name="customer_id">
              <option value="0">Không tích điểm</option>
              <?php foreach ($customers as $c): ?>
                <option value="<?= (int)$c['customer_id'] ?>" <?= (int)$sale['customer_id'] === (int)$c['customer_id'] ? 'selected' : '' ?>><?= e($c['name']) ?> · <?= e($c['phone']) ?></option>
              <?php endforeach; ?>
            </select>
            <div class="alert info mt-1 small"><?= icon('info') ?> Mỗi <?= e(money(10000)) ?> chi tiêu tích <?= 1 ?> điểm.</div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <aside class="ticket">
    <div class="ticket-head">
      <div>
        <div class="tiny muted strong">SỐ TIỀN CẦN THU</div>
        <div class="mono" style="font-size:34px;font-weight:800;letter-spacing:-.02em"><?= e(money($grand)) ?></div>
      </div>
    </div>
    <div class="card-body stack" style="gap:10px">
      <div class="row between small"><span class="muted">Tạm tính</span><span class="mono"><?= e(money($totals['subtotal'])) ?></span></div>
      <div class="row between small"><span class="muted">Chiết khấu</span><span class="mono text-red">-<?= e(money($totals['discount'])) ?></span></div>
      <div class="row between small"><span class="muted">VAT 8%</span><span class="mono"><?= e(money($totals['vat'])) ?></span></div>
    </div>
    <div class="ticket-actions">
      <button class="btn btn-primary btn-lg full" type="submit"><?= icon('check') ?> Xác nhận thanh toán</button>
      <a class="btn full" href="<?= url('/order/' . (int)$sale['sale_id']) ?>"><?= icon('back') ?> Quay lại gọi món</a>
    </div>
  </aside>
</form>