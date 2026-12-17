<?php /** customers/index.php */ ?>
<div class="page-head">
  <div>
    <h1><?= e(t('nav.customers')) ?></h1>
    <div class="sub">Hồ sơ khách hàng, hạng thành viên và điểm tích luỹ (CRM).</div>
  </div>
  <button class="btn btn-primary" type="button" data-open="dlg-customer"><?= icon('plus') ?> Thêm khách hàng</button>
</div>

<form method="get" action="<?= url('/customers') ?>" class="card mb-2">
  <div class="card-body row" style="gap:10px;align-items:end">
    <div class="field grow"><label>Tìm theo tên hoặc số điện thoại</label><input class="input" name="q" value="<?= e($q) ?>" placeholder="VD: Nguyễn Hoàng Nam / 0912345678"></div>
    <button class="btn btn-primary" type="submit"><?= icon('search') ?> Tìm</button>
    <a class="btn btn-ghost" href="<?= url('/customers') ?>">Xoá lọc</a>
  </div>
</form>

<div class="card">
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Khách hàng</th><th>Điện thoại</th><th>Hạng</th><th class="right">Điểm</th><th class="right">Lượt đến</th><th class="right">Tổng chi tiêu</th><th>Phòng</th><th class="right"></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $c): ?>
        <tr>
          <td class="strong"><?= e($c['name']) ?></td>
          <td class="mono"><?= e($c['phone'] ?? '—') ?></td>
          <td>
            <?php $tierClass = ['bronze' => 'ink', 'silver' => 'outline', 'gold' => 'yellow', 'vip' => 'red'][$c['loyalty_tier']] ?? 'ink'; ?>
            <span class="badge <?= $tierClass ?>"><?= e(strtoupper($c['loyalty_tier'])) ?></span>
          </td>
          <td class="right mono"><?= e(num($c['loyalty_points'])) ?></td>
          <td class="right mono"><?= (int)$c['visits'] ?></td>
          <td class="right mono strong"><?= e(money($c['spent'])) ?></td>
          <td><?= e($c['room_no'] ?? '—') ?></td>
          <td class="right nowrap">
            <a class="btn btn-sm" href="<?= url('/customers/' . (int)$c['customer_id']) ?>"><?= icon('search') ?></a>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="8" class="empty">Không tìm thấy khách hàng.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<dialog class="modal" id="dlg-customer">
  <form method="post" action="<?= url('/customers') ?>" data-once>
    <?= csrf_field() ?>
    <div class="m-head"><h2>Thêm khách hàng</h2><button type="button" class="close-x" data-close>×</button></div>
    <div class="m-body">
      <div class="grid-2">
        <div class="field"><label>Tên khách hàng</label><input class="input" name="name" required></div>
        <div class="field"><label>Điện thoại</label><input class="input" name="phone" placeholder="09xxxxxxxx"></div>
        <div class="field"><label>Email</label><input class="input" type="email" name="email"></div>
        <div class="field"><label>Hạng thành viên</label>
          <select class="select" name="loyalty_tier">
            <option value="bronze">Bronze</option><option value="silver">Silver</option><option value="gold">Gold</option><option value="vip">VIP</option>
          </select>
        </div>
        <div class="field"><label>Số phòng (nếu là khách khách sạn)</label><input class="input" name="room_no"></div>
        <div class="field"><label>Ghi chú</label><input class="input" name="note"></div>
      </div>
    </div>
    <div class="m-foot"><button type="button" class="btn" data-close>Huỷ</button><button class="btn btn-primary" type="submit">Lưu khách hàng</button></div>
  </form>
</dialog>