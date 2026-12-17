<?php
use Core\Auth;
$user = Auth::user();
$isAdmin = Auth::is('admin');
$stats = [
    ['label' => 'Doanh thu hôm nay', 'value' => money($todayStats['revenue']), 'meta' => ($todayStats['bills'] ?? 0) . ' hóa đơn đã thanh toán', 'tone' => 'blue', 'icon' => 'cash'],
    ['label' => 'Bàn đang phục vụ', 'value' => count($openOrders), 'meta' => money(array_sum(array_map(fn($o) => (float)$o['total_amount'], $openOrders))) . ' đang mở', 'tone' => 'ink', 'icon' => 'grid'],
    ['label' => 'Khách trong nhà hàng', 'value' => $guests . ' khách', 'meta' => 'Tổng số khách của các bàn đang mở', 'tone' => 'yellow', 'icon' => 'users'],
    ['label' => 'Hóa đơn huỷ hôm nay', 'value' => $voidToday, 'meta' => 'Cần quản lý ca phê duyệt', 'tone' => 'red', 'icon' => 'alert'],
];
$payColors = ['cash' => 'var(--green)', 'card_domestic' => 'var(--blue)', 'card_intl' => 'var(--blue-600)', 'transfer' => 'var(--yellow)', 'room' => 'var(--ink)'];
$payTotal = array_sum(array_map(fn($p) => (float)$p['amt'], $payMix)) ?: 1;
?>
<div class="page-head">
  <div>
    <h1>Xin chào, <?= e($user['full_name'] ?? '') ?>.</h1>
    <div class="sub"><?= e(role_label((string)($user['role'] ?? ''))) ?> · Máy POS #<?= (int)($user['pos_terminal_no'] ?? 1) ?> · <?= e(date('l, d/m/Y')) ?></div>
  </div>
  <div class="row" style="gap:8px">
    <a class="btn btn-primary" href="<?= url('/tables') ?>"><?= icon('grid') ?> Mở sơ đồ bàn</a>
    <a class="btn" href="<?= url('/history') ?>"><?= icon('receipt') ?> Giao dịch gần đây</a>
  </div>
</div>

<div class="alert info mb-2"><?= icon('info') ?><div><b>Môi trường đào tạo.</b> Toàn bộ dữ liệu trên màn hình là bản mô phỏng cho lớp học. Giảng viên có thể đặt lại dữ liệu trong mục Quản trị trước mỗi buổi.</div></div>

<div class="grid-4 mb-3">
  <?php foreach ($stats as $s): ?>
    <div class="card stat <?= e($s['tone']) ?>">
      <div class="card-body">
        <div class="row between center-y">
          <div class="label"><?= e($s['label']) ?></div>
          <span class="muted"><?= icon($s['icon']) ?></span>
        </div>
        <div class="value mono"><?= is_numeric($s['value']) ? e(num($s['value'])) : e($s['value']) ?></div>
        <div class="meta"><?= e($s['meta']) ?></div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="grid-2 mb-3" style="grid-template-columns: minmax(0,1.6fr) minmax(0,1fr)">
  <div class="card">
    <div class="card-head">
      <div>
        <h2>Doanh thu 7 ngày</h2>
        <div class="small muted">Đã gồm VAT, chưa trừ hóa đơn huỷ</div>
      </div>
      <a class="btn btn-sm btn-ghost" href="<?= url('/reports/sales') ?>">Báo cáo chi tiết</a>
    </div>
    <div class="card-body">
      <div style="display:flex;align-items:flex-end;gap:12px;height:190px;padding-top:8px">
        <?php foreach ($week as $i => $w): $h = max(4, (int)round($w['revenue'] / $maxRev * 100)); ?>
          <div style="flex:1;display:grid;align-items:end;height:100%;text-align:center;gap:6px">
            <div class="tiny muted mono"><?= $w['revenue'] > 0 ? e(num($w['revenue'] / 1000)) . 'k' : '—' ?></div>
            <div title="<?= e(money($w['revenue'])) ?>"
                 style="height:<?= $h ?>%;background:<?= $i === count($week) - 1 ? 'var(--blue)' : 'var(--blue-300)' ?>;border-radius:8px 8px 4px 4px;min-height:6px"></div>
            <div class="tiny muted"><?= e(date('d/m', strtotime($w['date']))) ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-head"><h2>Cơ cấu thanh toán hôm nay</h2></div>
    <div class="card-body stack" style="gap:12px">
      <?php if (!$payMix): ?>
        <div class="empty">Chưa có giao dịch nào hôm nay.</div>
      <?php else: ?>
        <?php foreach ($payMix as $p): $pct = round((float)$p['amt'] / $payTotal * 100); ?>
          <div>
            <div class="row between small mb-1"><span class="strong"><?= e(payment_label((string)$p['payment_type'])) ?> · <?= (int)$p['cnt'] ?> bill</span><span class="mono"><?= e(money($p['amt'])) ?></span></div>
            <div style="height:8px;background:var(--line);border-radius:999px;overflow:hidden">
              <div style="width:<?= $pct ?>%;height:100%;background:<?= $payColors[$p['payment_type']] ?? 'var(--blue)' ?>"></div>
            </div>
            <div class="tiny muted"><?= $pct ?>% tổng doanh thu</div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
      <div class="card-foot" style="margin:8px -18px -18px;border-radius:0 0 var(--radius) var(--radius)">
        <div class="row between small"><span>Giá trị tồn kho NV</span><b class="mono"><?= e(money($inventoryValue)) ?></b></div>
      </div>
    </div>
  </div>
</div>

<div class="grid-2" style="grid-template-columns: minmax(0,1.3fr) minmax(0,1fr)">
  <div class="card">
    <div class="card-head">
      <h2>Hoạt động gần đây</h2>
      <a class="btn btn-sm btn-ghost" href="<?= url('/history') ?>">Xem tất cả</a>
    </div>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Bill</th><th>Bàn</th><th>Nhân viên</th><th class="right">Số tiền</th><th>Trạng thái</th></tr></thead>
        <tbody>
        <?php foreach ($recent as $r): ?>
          <tr>
            <td><a href="<?= url('/history/' . (int)$r['sale_id']) ?>" class="mono strong"><?= e($r['bill_no'] ?? '#' . $r['sale_id']) ?></a></td>
            <td><?= e($r['table_code'] ?? '—') ?></td>
            <td><?= e($r['staff']) ?></td>
            <td class="right mono"><?= e(money($r['total_amount'])) ?></td>
            <td><span class="badge <?= $r['status'] === 'paid' ? 'green' : 'red' ?>"><?= e(status_label((string)$r['status'])) ?></span></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$recent): ?><tr><td colspan="5" class="empty">Chưa có giao dịch.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="stack">
    <div class="card">
      <div class="card-head"><h2>Top món bán chạy 30 ngày</h2></div>
      <div class="card-body stack" style="gap:10px">
        <?php foreach ($top as $t): ?>
          <div class="row between center-y">
            <div class="grow">
              <div class="strong small"><?= e($t['name_vi']) ?></div>
              <div class="tiny muted mono"><?= e($t['code']) ?></div>
            </div>
            <div class="right">
              <div class="small strong mono"><?= e(num($t['qty'])) ?></div>
              <div class="tiny muted"><?= e(money($t['revenue'])) ?></div>
            </div>
          </div>
        <?php endforeach; ?>
        <?php if (!$top): ?><div class="empty">Chưa có dữ liệu bán hàng.</div><?php endif; ?>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><h2>Cảnh báo tồn kho</h2><?php if (Auth::can('inventory.manage')): ?><a class="btn btn-sm btn-ghost" href="<?= url('/menu#stock') ?>">Quản lý kho</a><?php endif; ?></div>
      <div class="card-body stack" style="gap:10px">
        <?php foreach ($lowStock as $l): ?>
          <div class="row between center-y">
            <div class="small strong"><?= e($l['name']) ?></div>
            <span class="badge red mono"><?= e(num($l['stock_qty'], 1)) ?> / <?= e(num($l['min_qty'], 1)) ?> <?= e($l['unit']) ?></span>
          </div>
        <?php endforeach; ?>
        <?php if (!$lowStock): ?><div class="empty">Tất cả nguyên vật liệu trên mức tối thiểu.</div><?php endif; ?>
      </div>
    </div>
  </div>
</div>