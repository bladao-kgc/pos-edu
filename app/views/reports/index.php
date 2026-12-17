<?php /** Trang báo cáo tổng hợp + lối vào báo cáo kết ca */ ?>
<div class="page-head">
  <div>
    <h1><?= e(t('nav.reports')) ?></h1>
    <div class="sub">Theo dõi doanh thu, chốt ca (Z/X) và theo dõi KPI nhân viên theo đúng quy trình SOP.</div>
  </div>
  <div class="row" style="gap:8px">
    <a class="btn" href="<?= url('/reports/shift') ?>"><?= icon('clock-list') ?> Báo cáo kết ca</a>
    <a class="btn btn-primary" href="<?= url('/reports/sales') ?>"><?= icon('chart') ?> Doanh thu chi tiết</a>
  </div>
</div>

<div class="grid-4 mb-3">
  <div class="card stat blue"><div class="card-body"><div class="label">Doanh thu hôm nay</div><div class="value mono"><?= e(money($summary['totals']['total'])) ?></div><div class="meta"><?= (int)$summary['totals']['bills'] ?> bill đã thanh toán</div></div></div>
  <div class="card stat ink"><div class="card-body"><div class="label">Doanh thu thuần</div><div class="value mono"><?= e(money($summary['net'])) ?></div><div class="meta">Đã trừ phiếu trả hàng</div></div></div>
  <div class="card stat yellow"><div class="card-body"><div class="label">Chiết khấu</div><div class="value mono"><?= e(money($summary['totals']['discount'])) ?></div><div class="meta">Thuế VAT <?= e(money($summary['totals']['vat'])) ?></div></div></div>
  <div class="card stat red"><div class="card-body"><div class="label">Hủy / Trả hàng</div><div class="value mono"><?= (int)$summary['voids'] ?> / <?= (int)$summary['returns'] ?></div><div class="meta"><?= e(money($summary['void_amount'] + $summary['return_amount'])) ?> cần đối soát</div></div></div>
</div>

<div class="grid-2">
  <div class="card">
    <div class="card-head"><h2>Doanh thu theo nhân viên (hôm nay)</h2></div>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Nhân viên</th><th class="right">Bill</th><th class="right">Tổng doanh thu</th></tr></thead>
        <tbody>
        <?php foreach ($summary['staff'] as $s): ?>
          <tr><td class="strong"><?= e($s['full_name']) ?></td><td class="right mono"><?= (int)$s['bills'] ?></td><td class="right mono strong"><?= e(money($s['total'])) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$summary['staff']): ?><tr><td colspan="3" class="empty">Chưa có giao dịch hôm nay.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-head"><h2>Hình thức thanh toán (hôm nay)</h2></div>
    <div class="card-body stack" style="gap:10px">
      <?php foreach ($summary['pay'] as $p): ?>
        <div class="row between center-y">
          <span><?= e(payment_label((string)$p['payment_type'])) ?> <span class="muted small">· <?= (int)$p['cnt'] ?> bill</span></span>
          <b class="mono"><?= e(money($p['total'])) ?></b>
        </div>
      <?php endforeach; ?>
      <?php if (!$summary['pay']): ?><div class="empty">Chưa có giao dịch.</div><?php endif; ?>
    </div>
  </div>
</div>

<div class="card mt-3">
  <div class="card-head">
    <h2>Lịch sử ca làm việc</h2>
    <a class="btn btn-sm btn-ghost" href="<?= url('/reports/shift') ?>">Quản lý ca</a>
  </div>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Ca</th><th>Nhân viên</th><th>Máy</th><th>Mở ca</th><th>Chốt ca</th><th class="right">Tiền đầu ca</th><th class="right">Tiền cuối ca</th><th class="right">Chênh lệch</th><th>Trạng thái</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($shifts as $sh): ?>
        <tr>
          <td class="mono">#<?= (int)$sh['shift_id'] ?></td>
          <td><?= e($sh['full_name']) ?></td>
          <td class="mono">#<?= (int)$sh['terminal_no'] ?></td>
          <td class="small"><?= e(date('d/m H:i', strtotime((string)$sh['opened_at']))) ?></td>
          <td class="small"><?= $sh['closed_at'] ? e(date('d/m H:i', strtotime((string)$sh['closed_at']))) : '—' ?></td>
          <td class="right mono"><?= e(num($sh['opening_cash'])) ?></td>
          <td class="right mono"><?= $sh['closing_cash'] !== null ? e(num($sh['closing_cash'])) : '—' ?></td>
          <td class="right mono <?= $sh['difference'] !== null && (float)$sh['difference'] != 0 ? 'text-red strong' : '' ?>"><?= $sh['difference'] !== null ? e(num($sh['difference'])) : '—' ?></td>
          <td><span class="badge <?= $sh['status'] === 'open' ? 'blue' : 'green' ?>"><?= $sh['status'] === 'open' ? 'Đang mở' : 'Đã chốt' ?></span></td>
          <td class="right"><a class="btn btn-sm" href="<?= url('/reports/shift/' . (int)$sh['shift_id']) ?>"><?= icon('search') ?> Xem</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$shifts): ?><tr><td colspan="10" class="empty">Chưa có ca nào.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>