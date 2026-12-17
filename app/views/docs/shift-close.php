<?php /** docs/shift-close.php — Mẫu R50065: Báo cáo thu tiền kết ca (Z/X) */
$storeName = (string)env_get('APP_STORE_NAME', 'KGC POS LAB');
$storeAddr = (string)env_get('APP_STORE_ADDRESS', 'Số 1, Đường Trần Hưng Đạo, TP. Rạch Giá, An Giang');
$payRows = [];
foreach ($summary['pay'] as $p) $payRows[(string)$p['payment_type']] = $p;
$payKeys = ['cash', 'card_domestic', 'card_intl', 'transfer', 'room'];
$grand = 0.0;
foreach ($summary['staff'] as $s) $grand += (float)$s['total'];
?>
<div class="doc">
  <div class="doc-head">
    <div>
      <div class="store-name"><?= e($storeName) ?></div>
      <div><?= e($storeAddr) ?></div>
      <div>Điện thoại: <?= e((string)env_get('APP_STORE_PHONE', '0297 3862 586')) ?></div>
    </div>
    <div style="text-align:right">
      <div class="doc-title">Báo cáo thu tiền kết ca</div>
      <div class="tiny">Mẫu R50065 · Báo cáo Z/X · SOP-HDV-01</div>
      <div class="mono" style="font-size:13px">Ngày: <b><?= e(date('d/m/Y', strtotime($date))) ?></b></div>
    </div>
  </div>

  <div class="doc-meta">
    <div class="kv"><span>Máy POS (Terminal No.)</span><b>#<?= (int)$terminal ?></b></div>
    <div class="kv"><span>Cửa hàng (Store No.)</span><b>001 · <?= e($storeName) ?></b></div>
    <div class="kv"><span>Thời gian in báo cáo</span><b><?= e(date('d/m/Y H:i:s')) ?></b></div>
    <div class="kv"><span>Người in</span><b><?= e(user_fullname()) ?></b></div>
  </div>

  <h3 style="margin:14px 0 8px">A. Doanh thu theo hình thức thanh toán</h3>
  <table>
    <thead><tr><th>Hình thức</th><th class="right">Số bill</th><th class="right">Doanh thu (₫)</th></tr></thead>
    <tbody>
    <?php foreach ($payKeys as $k): $r = $payRows[$k] ?? null; ?>
      <tr>
        <td><?= e(payment_label($k)) ?></td>
        <td class="right mono"><?= (int)($r['cnt'] ?? 0) ?></td>
        <td class="right mono"><?= e(num($r['total'] ?? 0)) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot>
      <tr><td class="strong">Tổng doanh thu</td><td class="right mono strong"><?= (int)$summary['totals']['bills'] ?></td><td class="right mono strong" style="font-size:15px"><?= e(num($grand)) ?></td></tr>
    </tfoot>
  </table>

  <h3 style="margin:16px 0 8px">B. Doanh số theo nhân viên</h3>
  <table>
    <thead><tr><th>Nhân viên</th><th class="right">Số bill</th><th class="right">Tiền mặt</th><th class="right">Thẻ</th><th class="right">Chuyển khoản</th><th class="right">Tổng doanh thu</th></tr></thead>
    <tbody>
    <?php foreach ($summary['staff'] as $s): ?>
      <tr>
        <td><?= e($s['full_name']) ?></td>
        <td class="right mono"><?= (int)$s['bills'] ?></td>
        <td class="right mono"><?= e(num($s['cash'])) ?></td>
        <td class="right mono"><?= e(num($s['card'])) ?></td>
        <td class="right mono"><?= e(num($s['transfer'])) ?></td>
        <td class="right mono strong"><?= e(num($s['total'])) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$summary['staff']): ?><tr><td colspan="6" class="center">Không có giao dịch trong ngày.</td></tr><?php endif; ?>
    </tbody>
  </table>

  <h3 style="margin:16px 0 8px">C. Kiểm soát nội bộ</h3>
  <table>
    <tbody>
      <tr><td>Chiết khấu đã áp dụng</td><td class="right mono"><?= e(num($summary['totals']['discount'])) ?> ₫</td></tr>
      <tr><td>Thuế GTGT (8%)</td><td class="right mono"><?= e(num($summary['totals']['vat'])) ?> ₫</td></tr>
      <tr><td>Số hóa đơn huỷ</td><td class="right mono"><?= (int)$summary['voids'] ?> · <?= e(num($summary['void_amount'])) ?> ₫</td></tr>
      <tr><td>Số phiếu trả hàng</td><td class="right mono"><?= (int)$summary['returns'] ?> · -<?= e(num($summary['return_amount'])) ?> ₫</td></tr>
      <tr style="font-weight:800"><td>Doanh thu thuần</td><td class="right mono" style="font-size:15px"><?= e(num($summary['net'])) ?> ₫</td></tr>
    </tbody>
  </table>

  <div class="doc-sign">
    <div><div class="role">Nhân viên kết ca</div><div class="space"></div><div class="mono"><?= e(user_fullname()) ?></div></div>
    <div><div class="role">Quản lý ca (RSM)</div><div class="space"></div><div>(Ký xác nhận)</div></div>
    <div><div class="role">Kế toán</div><div class="space"></div><div>(Ký xác nhận)</div></div>
  </div>

  <div class="doc-foot">
    <div>Mã QR tra cứu báo cáo kết ca · <?= e('Z' . date('ymd', strtotime($date)) . $terminal) ?></div>
    <div class="qr"><?= qr_svg('Z' . $date . $terminal) ?></div>
  </div>
</div>