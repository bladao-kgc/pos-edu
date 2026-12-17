<?php /** docs/return.php — Mẫu R50062: Phiếu đổi trả hàng */
$storeName = (string)env_get('APP_STORE_NAME', 'KGC POS LAB');
$storeAddr = (string)env_get('APP_STORE_ADDRESS', 'Số 1, Đường Trần Hưng Đạo, TP. Rạch Giá, An Giang');
$storePhone = (string)env_get('APP_STORE_PHONE', '0297 3862 586');
$docId = 'TH-' . ($sale['bill_no'] ?? '');
?>
<div class="doc">
  <div class="doc-head">
    <div>
      <div class="store-name"><?= e($storeName) ?></div>
      <div><?= e($storeAddr) ?></div>
      <div>Điện thoại: <?= e($storePhone) ?></div>
    </div>
    <div style="text-align:right">
      <div class="doc-title">Phiếu đổi trả hàng</div>
      <div class="tiny">Mẫu R50062 · SOP-HDV-01</div>
      <div class="mono" style="font-size:13px">Mã chứng từ: <b><?= e($docId) ?></b></div>
    </div>
  </div>

  <div class="doc-meta">
    <div class="kv"><span>Ngày lập</span><b><?= e(date('d/m/Y H:i', strtotime((string)$sale['created_at']))) ?></b></div>
    <div class="kv"><span>Người lập</span><b><?= e($sale['staff']) ?></b></div>
    <div class="kv"><span>Bill gốc</span><b><?= e($orig['bill_no'] ?? '—') ?></b></div>
    <div class="kv"><span>Ngày bán gốc</span><b><?= !empty($orig['paid_at']) ? e(date('d/m/Y H:i', strtotime((string)$orig['paid_at']))) : '—' ?></b></div>
    <div class="kv"><span>Store No. / POS No.</span><b>001 / <?= (int)$sale['terminal_no'] ?></b></div>
    <div class="kv"><span>Transaction No.</span><b><?= (int)($orig['transaction_no'] ?? 0) ?></b></div>
  </div>

  <table>
    <thead><tr><th style="width:40px">STT</th><th>Mặt hàng trả</th><th class="right" style="width:50px">SL</th><th class="right" style="width:90px">Đơn giá</th><th class="right" style="width:110px">Thành tiền</th></tr></thead>
    <tbody>
    <?php foreach ($items as $i => $it): ?>
      <tr>
        <td class="right"><?= $i + 1 ?></td>
        <td><b><?= e($it['name_vi']) ?></b><div class="tiny" style="color:#8a6100"><?= e($it['modifier_note'] ?? '') ?></div></td>
        <td class="right mono"><?= e(num($it['quantity'])) ?></td>
        <td class="right mono neg">-<?= e(num(abs((float)$it['unit_price']))) ?></td>
        <td class="right mono neg">-<?= e(num(abs((float)$it['quantity'] * (float)$it['unit_price']))) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>

  <div class="doc-total">
    <div class="line"><span>Tổng tiền hoàn trả</span><b class="mono neg"><?= e(money(abs((float)$sale['total_amount']))) ?></b></div>
    <div class="line"><span>Hình thức hoàn</span><b><?= e(payment_label((string)($orig['payment_type'] ?? 'cash'))) ?></b></div>
  </div>

  <p class="small" style="margin-top:14px">Ghi chú: Số lượng và thành tiền của phiếu trả được ghi âm để đối soát doanh thu cuối ca. Phiếu được lập sau khi Quản lý ca (RSM) phê duyệt.</p>

  <div class="doc-sign">
    <div><div class="role">Khách hàng</div><div class="space"></div><div>(Ký, ghi rõ họ tên)</div></div>
    <div><div class="role">Quản lý ca (RSM)</div><div class="space"></div><div class="mono"><?= e($sale['staff']) ?></div></div>
  </div>

  <div class="doc-foot">
    <div>Mã QR đối soát · <?= e($docId) ?></div>
    <div class="qr"><?= qr_svg($docId) ?></div>
  </div>
</div>