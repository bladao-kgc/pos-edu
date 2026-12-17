<?php /** reports/sales.php — Báo cáo doanh thu theo khoảng ngày */
$grand = 0.0;
foreach ($daily as $d) $grand += (float)$d['total'];
$maxRev = 1.0;
foreach ($daily as $d) $maxRev = max($maxRev, (float)$d['total']);
?>
<div class="page-head">
  <div>
    <h1>Báo cáo doanh thu</h1>
    <div class="sub">Tổng hợp theo ngày, món bán chạy, nhân viên và danh mục.</div>
  </div>
  <div class="row" style="gap:8px">
    <a class="btn" href="<?= url('/reports/export/sales?from=' . $from . '&to=' . $to) ?>"><?= icon('download') ?> CSV giao dịch</a>
    <a class="btn" href="<?= url('/reports/export/items?from=' . $from . '&to=' . $to) ?>"><?= icon('download') ?> CSV món bán</a>
  </div>
</div>

<form method="get" action="<?= url('/reports/sales') ?>" class="card mb-2">
  <div class="card-body row wrap" style="gap:10px;align-items:end">
    <div class="field" style="min-width:150px"><label>Từ ngày</label><input class="input" type="date" name="from" value="<?= e($from) ?>"></div>
    <div class="field" style="min-width:150px"><label>Đến ngày</label><input class="input" type="date" name="to" value="<?= e($to) ?>"></div>
    <button class="btn btn-primary" type="submit"><?= icon('search') ?> Xem</button>
    <a class="btn" href="<?= url('/reports/sales?from=' . date('Y-m-01') . '&to=' . date('Y-m-d')) ?>">Tháng này</a>
  </div>
</form>

<div class="grid-2 mb-2" style="grid-template-columns: minmax(0,1.4fr) minmax(0,1fr)">
  <div class="card">
    <div class="card-head"><h2>Doanh thu theo ngày</h2><span class="badge outline mono">Tổng <?= e(money($grand)) ?></span></div>
    <div class="card-body">
      <div style="display:flex;align-items:flex-end;gap:6px;height:170px;overflow-x:auto;padding-top:8px">
        <?php foreach (array_reverse($daily) as $d): $h = max(3, (int)round((float)$d['total'] / $maxRev * 100)); ?>
          <div style="flex:1;min-width:22px;display:grid;align-items:end;height:100%;text-align:center;gap:4px" title="<?= e(money($d['total'])) ?>">
            <div style="height:<?= $h ?>%;background:var(--blue-300);border-radius:6px 6px 3px 3px"></div>
            <div class="tiny muted"><?= e(date('d/m', strtotime((string)$d['d']))) ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <div class="card">
    <div class="card-head"><h2>Theo doanh số nhân viên</h2></div>
    <div class="table-wrap">
      <table class="table compact">
        <thead><tr><th>Nhân viên</th><th class="right">Bill</th><th class="right">Doanh thu</th></tr></thead>
        <tbody>
        <?php foreach ($staff as $s): ?>
          <tr><td><?= e($s['full_name']) ?></td><td class="right mono"><?= (int)$s['bills'] ?></td><td class="right mono strong"><?= e(num($s['total'])) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$staff): ?><tr><td colspan="3" class="empty">Không có dữ liệu.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="grid-2">
  <div class="card">
    <div class="card-head"><h2>Món bán chạy</h2></div>
    <div class="table-wrap">
      <table class="table compact">
        <thead><tr><th>#</th><th>Món</th><th class="right">SL</th><th class="right">Doanh thu</th></tr></thead>
        <tbody>
        <?php foreach ($top as $i => $t): ?>
          <tr><td class="mono"><?= $i + 1 ?></td><td><?= e($t['name_vi']) ?> <span class="tiny muted mono"><?= e($t['code']) ?></span></td><td class="right mono"><?= e(num($t['qty'])) ?></td><td class="right mono strong"><?= e(num($t['revenue'])) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$top): ?><tr><td colspan="4" class="empty">Không có dữ liệu.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
  <div class="card">
    <div class="card-head"><h2>Theo danh mục</h2></div>
    <div class="table-wrap">
      <table class="table compact">
        <thead><tr><th>Danh mục</th><th class="right">SL</th><th class="right">Doanh thu</th><th class="right">Tỷ trọng</th></tr></thead>
        <tbody>
        <?php $sumCat = array_sum(array_map(fn($c) => (float)$c['revenue'], $cat)) ?: 1; foreach ($cat as $c): ?>
          <tr><td><?= e($c['name_vi']) ?></td><td class="right mono"><?= e(num($c['qty'])) ?></td><td class="right mono strong"><?= e(num($c['revenue'])) ?></td><td class="right mono"><?= round((float)$c['revenue'] / $sumCat * 100) ?>%</td></tr>
        <?php endforeach; ?>
        <?php if (!$cat): ?><tr><td colspan="4" class="empty">Không có dữ liệu.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="card mt-3">
  <div class="card-head"><h2>Đối soát theo ngày</h2></div>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Ngày</th><th class="right">Bill</th><th class="right">Tạm tính</th><th class="right">Chiết khấu</th><th class="right">VAT</th><th class="right">Tổng doanh thu</th></tr></thead>
      <tbody>
      <?php foreach ($daily as $d): ?>
        <tr>
          <td class="strong"><?= e(date('d/m/Y', strtotime((string)$d['d']))) ?></td>
          <td class="right mono"><?= (int)$d['bills'] ?></td>
          <td class="right mono"><?= e(num($d['sub'])) ?></td>
          <td class="right mono text-red"><?= e(num($d['disc'])) ?></td>
          <td class="right mono"><?= e(num($d['vat'])) ?></td>
          <td class="right mono strong"><?= e(num($d['total'])) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$daily): ?><tr><td colspan="6" class="empty">Không có giao dịch trong khoảng thời gian này.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>