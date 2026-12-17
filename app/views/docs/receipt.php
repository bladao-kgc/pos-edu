<?php
/** docs/receipt.php — Hóa đơn bán lẻ (in sau thanh toán) */
$storeName = (string)env_get('APP_STORE_NAME', 'KGC POS LAB');
$storeAddr = (string)env_get('APP_STORE_ADDRESS', 'Số 1, Đường Trần Hưng Đạo, TP. Rạch Giá, An Giang');
$storePhone = (string)env_get('APP_STORE_PHONE', '0297 3862 586');
$voucher = 'HD-' . ($sale['bill_no'] ?? '');
?>
<div class="doc">
  <div class="doc-head">
    <div>
      <div class="store-name"><?= e($storeName) ?></div>
      <div><?= e($storeAddr) ?></div>
      <div>Điện thoại: <?= e($storePhone) ?></div>
    </div>
    <div style="text-align:right">
      <div class="doc-title">Hóa đơn bán hàng</div>
      <div class="mono" style="font-size:13px">Số: <b><?= e($sale['bill_no'] ?? '') ?></b></div>
      <div class="tiny">Transaction No.: <?= (int)($sale['transaction_no'] ?? 0) ?></div>
    </div>
  </div>

  <div class="doc-meta">
    <div class="kv"><span>Ngày lập</span><b><?= e(date('d/m/Y H:i', strtotime((string)($sale['paid_at'] ?: $sale['created_at'])))) ?></b></div>
    <div class="kv"><span>Thu ngân</span><b><?= e($sale['staff']) ?></b></div>
    <div class="kv"><span>Bàn / khu vực</span><b><?= e($sale['table_code'] ?? 'Mang về') ?> · <?= e($sale['area_name'] ?? '') ?></b></div>
    <div class="kv"><span>Khách hàng</span><b><?= e($sale['customer_name'] ?? 'Khách lẻ') ?></b></div>
    <div class="kv"><span>Hình thức thanh toán</span><b><?= e(payment_label((string)$sale['payment_type'])) ?></b></div>
    <div class="kv"><span>Máy POS</span><b>#<?= (int)$sale['terminal_no'] ?></b></div>
  </div>

  <table>
    <thead><tr><th style="width:40px">STT</th><th>Diễn giải</th><th class="right" style="width:50px">SL</th><th class="right" style="width:90px">Đơn giá</th><th class="right" style="width:110px">Thành tiền</th></tr></thead>
    <tbody>
    <?php foreach ($items as $i => $it): ?>
      <tr>
        <td class="right"><?= $i + 1 ?></td>
        <td>
          <b><?= e($it['name_vi']) ?></b>
          <?php if ($it['modifier_note']): ?><div class="tiny" style="color:#8a6100">(<?= e($it['modifier_note']) ?>)</div><?php endif; ?>
        </td>
        <td class="right mono"><?= e(num($it['quantity'])) ?></td>
        <td class="right mono"><?= e(num($it['unit_price'])) ?></td>
        <td class="right mono"><?= e(num($it['quantity'] * $it['unit_price'])) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>

  <div class="doc-total">
    <div class="line"><span>Tạm tính</span><b class="mono"><?= e(money($sale['subtotal'])) ?></b></div>
    <?php if ((float)$sale['discount_amt'] != 0): ?>
      <div class="line"><span>Chiết khấu (<?= e(num((float)$sale['discount_pct'])) ?>%)</span><b class="mono neg">-<?= e(money($sale['discount_amt'])) ?></b></div>
    <?php endif; ?>
    <div class="line"><span>Thuế GTGT 8%</span><b class="mono"><?= e(money($sale['vat_amt'])) ?></b></div>
    <div class="line grand"><span>Tổng cộng</span><span class="mono"><?= e(money($sale['total_amount'])) ?></span></div>
  </div>

  <div class="doc-sign">
    <div><div class="role">Khách hàng</div><div class="space"></div><div>(Ký, ghi rõ họ tên)</div></div>
    <div><div class="role">Thu ngân</div><div class="space"></div><div class="mono"><?= e($sale['staff']) ?></div></div>
  </div>

  <div class="doc-foot">
    <div>Mã QR tra cứu hóa đơn · <?= e($voucher) ?></div>
    <div class="qr"><?= qr_svg($voucher) ?></div>
  </div>
</div>