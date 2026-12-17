<?php /** docs/bndh.php — Mẫu R50061: Biên nhận đặt hàng / Bill đặt cọc */
$storeName = (string)env_get('APP_STORE_NAME', 'KGC POS LAB');
$storeAddr = (string)env_get('APP_STORE_ADDRESS', 'Số 1, Đường Trần Hưng Đạo, TP. Rạch Giá, An Giang');
$storePhone = (string)env_get('APP_STORE_PHONE', '0297 3862 586');
$docId = 'BNĐH-' . ($sale['bill_no'] ?? str_pad((string)$sale['sale_id'], 6, '0', STR_PAD_LEFT));
$paid = (float)$sale['deposit_amt'];
$remaining = (float)$sale['total_amount'] - $paid;
?>
<div class="doc">
  <div class="doc-head">
    <div>
      <div class="store-name"><?= e($storeName) ?></div>
      <div><?= e($storeAddr) ?></div>
      <div>Điện thoại: <?= e($storePhone) ?></div>
    </div>
    <div style="text-align:right">
      <div class="doc-title">Biên nhận đặt hàng</div>
      <div class="tiny">Mẫu R50061 · SOP-HDV-01</div>
      <div class="mono" style="font-size:13px">Mã đơn: <b><?= e($docId) ?></b></div>
    </div>
  </div>

  <div class="doc-meta">
    <div class="kv"><span>Ngày lập</span><b><?= e(date('d/m/Y H:i', strtotime((string)$sale['created_at']))) ?></b></div>
    <div class="kv"><span>Người lập</span><b><?= e($sale['staff']) ?></b></div>
    <div class="kv"><span>Khách hàng</span><b><?= e($sale['customer_name'] ?? 'Khách lẻ') ?></b></div>
    <div class="kv"><span>Điện thoại</span><b><?= e($sale['customer_phone'] ?? '—') ?></b></div>
    <div class="kv"><span>Ngày giao</span><b><?= $sale['delivery_at'] ? e(date('d/m/Y H:i', strtotime((string)$sale['delivery_at']))) : '—' ?></b></div>
    <div class="kv"><span>Địa điểm nhận</span><b><?= e($sale['delivery_to'] ?: 'Tại nhà hàng') ?></b></div>
    <div class="kv"><span>Bàn / khu vực</span><b><?= e($sale['table_code'] ?? 'Mang về') ?></b></div>
    <div class="kv"><span>Máy POS / Số bill</span><b>#<?= (int)$sale['terminal_no'] ?> · <?= e($sale['bill_no'] ?? 'Chưa có') ?></b></div>
  </div>

  <table>
    <thead><tr><th style="width:40px">STT</th><th>Diễn giải</th><th class="right" style="width:50px">SL</th><th class="right" style="width:90px">Đơn giá</th><th class="right" style="width:110px">Thành tiền</th></tr></thead>
    <tbody>
    <?php foreach ($items as $i => $it): ?>
      <tr>
        <td class="right"><?= $i + 1 ?></td>
        <td><b><?= e($it['name_vi']) ?></b><?php if ($it['modifier_note']): ?><div class="tiny" style="color:#8a6100">(<?= e($it['modifier_note']) ?>)</div><?php endif; ?></td>
        <td class="right mono"><?= e(num($it['quantity'])) ?></td>
        <td class="right mono"><?= e(num($it['unit_price'])) ?></td>
        <td class="right mono"><?= e(num($it['quantity'] * $it['unit_price'])) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>

  <div class="doc-total">
    <div class="line"><span>Tạm tính</span><b class="mono"><?= e(money($sale['subtotal'])) ?></b></div>
    <div class="line"><span>Chiết khấu</span><b class="mono neg">-<?= e(money($sale['discount_amt'])) ?></b></div>
    <div class="line"><span>Thuế GTGT 8%</span><b class="mono"><?= e(money($sale['vat_amt'])) ?></b></div>
    <div class="line grand"><span>Tổng cộng</span><span class="mono"><?= e(money($sale['total_amount'])) ?></span></div>
    <div class="line"><span>Đã thanh toán (đặt cọc)</span><b class="mono"><?= e(money($paid)) ?></b></div>
    <div class="line"><span>Còn lại</span><b class="mono"><?= e(money($remaining)) ?></b></div>
  </div>

  <div class="doc-sign">
    <div><div class="role">Khách hàng</div><div class="space"></div><div>(Ký, ghi rõ họ tên)</div></div>
    <div><div class="role">Nhân viên lập</div><div class="space"></div><div class="mono"><?= e($sale['staff']) ?></div></div>
  </div>

  <div class="doc-foot">
    <div>Quét mã QR để tra cứu đơn hàng · <?= e($docId) ?></div>
    <div class="qr"><?= qr_svg($docId) ?></div>
  </div>
</div>