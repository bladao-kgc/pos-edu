<?php /** Danh sách bill treo & đơn giao sau */ ?>
<div class="page-head">
  <div>
    <h1><?= e(t('nav.pending')) ?></h1>
    <div class="sub">Hóa đơn tạm dừng và đơn đặt trước / giao sau. Dùng màn hình này để in <b>Biên nhận đặt hàng (R50061)</b>.</div>
  </div>
  <a class="btn" href="<?= url('/tables') ?>"><?= icon('plus') ?> Tạo order mới</a>
</div>

<?php
$groups = ['hold' => 'Bill treo', 'delivery' => 'Đơn đặt trước / giao sau'];
foreach ($groups as $type => $label):
    $list = array_values(array_filter($rows, fn($r) => $r['sale_type'] === $type));
?>
  <div class="card mb-3">
    <div class="card-head">
      <h2><?= e($label) ?> <span class="badge <?= $type === 'hold' ? 'yellow' : 'blue' ?>"><?= count($list) ?></span></h2>
    </div>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr><th>Mã đơn</th><th>Khách hàng</th><th>Bàn</th><th>Người tạo</th><th>Thời điểm</th><th class="right">Đặt cọc</th><th class="right">Tạm tính</th><th class="right">Thao tác</th></tr>
        </thead>
        <tbody>
        <?php foreach ($list as $r): ?>
          <tr>
            <td class="mono strong"><?= e($r['bill_no'] ?? 'TMP-' . str_pad((string)$r['sale_id'], 4, '0', STR_PAD_LEFT)) ?></td>
            <td><?= e($r['customer_name'] ?? 'Khách lẻ') ?></td>
            <td><?= e($r['table_code'] ?? '—') ?></td>
            <td><?= e($r['staff']) ?></td>
            <td class="small"><?= e(date('d/m H:i', strtotime((string)$r['created_at']))) ?></td>
            <td class="right mono"><?= e(money($r['deposit_amt'])) ?></td>
            <td class="right mono strong"><?= e(money($r['total_amount'])) ?></td>
            <td class="right nowrap">
              <a class="btn btn-sm" href="<?= url('/order/' . (int)$r['sale_id']) ?>"><?= icon('edit') ?> Tiếp tục</a>
              <a class="btn btn-sm btn-primary" href="<?= url('/pending/' . (int)$r['sale_id'] . '/bndh') ?>" target="_blank"><?= icon('qr') ?> BNĐH</a>
              <button class="btn btn-sm" type="button" data-open="dlg-deposit" data-fill='<?= e(json_encode(['sale_id' => $r['sale_id'], 'title' => $r['bill_no'] ?? $r['sale_id']])) ?>'><?= icon('cash') ?> Đặt cọc</button>
              <form method="post" action="<?= url('/pending/' . (int)$r['sale_id'] . '/deliver') ?>" style="display:inline" data-confirm="Chuyển đơn sang quầy thu ngân để thanh toán?">
                <?= csrf_field() ?><button class="btn btn-sm btn-dark" type="submit"><?= icon('check') ?> Thu tiền</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$list): ?><tr><td colspan="8" class="empty">Không có đơn nào.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endforeach; ?>

<dialog class="modal" id="dlg-deposit">
  <form method="post" id="form-deposit" data-once>
    <?= csrf_field() ?>
    <div class="m-head"><h2>Ghi nhận đặt cọc</h2><button type="button" class="close-x" data-close>×</button></div>
    <div class="m-body">
      <div class="field"><label>Số tiền đặt cọc (₫)</label><input class="input mono" type="number" min="0" step="1000" name="deposit_amt" required></div>
      <div class="field"><label>Thời điểm giao / nhận đồ</label><input class="input" type="datetime-local" name="delivery_at"></div>
      <div class="field"><label>Địa điểm / người nhận</label><input class="input" name="delivery_to" placeholder="VD: Sảnh khách sạn, phòng 1205"></div>
    </div>
    <div class="m-foot"><button type="button" class="btn" data-close>Huỷ</button><button class="btn btn-primary" type="submit">Lưu đặt cọc</button></div>
  </form>
</dialog>
<script>
(function () {
  const form = document.getElementById('form-deposit');
  document.querySelectorAll('[data-open="dlg-deposit"]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const data = JSON.parse(btn.dataset.fill || '{}');
      form.action = '<?= url('/pending') ?>/' + data.sale_id + '/deposit';
    });
  });
})();
</script>