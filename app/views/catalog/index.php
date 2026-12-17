<?php /** catalog/index.php — Thực đơn & kho */
use Core\Auth;
$canMenu = Auth::can('menu.manage');
$canStock = Auth::can('inventory.manage');
?>
<div class="page-head">
  <div>
    <h1><?= e(t('nav.menu')) ?></h1>
    <div class="sub">Quản lý thực đơn, giá bán, định lượng nguyên vật liệu và cảnh báo tồn kho.</div>
  </div>
  <div class="row" style="gap:8px">
    <?php if ($canMenu): ?><button class="btn btn-primary" type="button" data-open="dlg-item"><?= icon('plus') ?> Thêm món</button><?php endif; ?>
    <?php if ($canStock): ?><button class="btn" type="button" data-open="dlg-stock"><?= icon('box') ?> Thêm nguyên vật liệu</button><?php endif; ?>
  </div>
</div>

<div class="card mb-3">
  <div class="card-head"><h2>Thực đơn</h2><span class="badge outline mono"><?= count($items) ?> món</span></div>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Mã</th><th>Tên món</th><th>Danh mục</th><th class="right">Giá bán</th><th class="right">Giá vốn</th><th class="right">Lãi gộp</th><th>ĐVT</th><th>Trạng thái</th><th class="right">Thao tác</th></tr></thead>
      <tbody>
      <?php foreach ($items as $m): $margin = (float)$m['price'] - (float)$m['cost_price']; ?>
        <tr>
          <td class="mono"><?= e($m['code']) ?></td>
          <td><div class="strong"><?= e($m['name_vi']) ?></div><div class="tiny muted"><?= e($m['name_en']) ?></div></td>
          <td><?= e($m['category_vi']) ?></td>
          <td class="right mono strong"><?= e(num($m['price'])) ?></td>
          <td class="right mono"><?= e(num($m['cost_price'])) ?></td>
          <td class="right mono <?= $margin > 0 ? 'text-green' : 'text-red' ?>"><?= e(num($margin)) ?></td>
          <td><?= e($m['unit']) ?></td>
          <td><span class="badge <?= (int)$m['is_available'] ? 'green' : 'red' ?>"><?= (int)$m['is_available'] ? 'Đang bán' : 'Ngừng bán' ?></span></td>
          <td class="right nowrap">
            <?php if ($canMenu): ?>
              <button class="btn btn-sm" data-open="dlg-item" data-fill='<?= e(json_encode([
                  'item_id' => $m['item_id'], 'code' => $m['code'], 'name_vi' => $m['name_vi'], 'name_en' => $m['name_en'],
                  'price' => $m['price'], 'cost_price' => $m['cost_price'], 'unit' => $m['unit'], 'category_id' => $m['category_id'],
              ], JSON_UNESCAPED_UNICODE)) ?>'><?= icon('edit') ?></button>
              <form method="post" action="<?= url('/menu/items/' . (int)$m['item_id'] . '/delete') ?>" style="display:inline" data-confirm="Xoá hoặc ngừng bán món này?">
                <?= csrf_field() ?><button class="btn btn-sm btn-ghost" type="submit"><?= icon('trash') ?></button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="grid-2" id="stock">
  <div class="card">
    <div class="card-head"><h2>Kho nguyên vật liệu</h2><span class="badge outline mono"><?= count($ings) ?></span></div>
    <div class="table-wrap">
      <table class="table compact">
        <thead><tr><th>Nguyên liệu</th><th class="right">Tồn</th><th class="right">Mức tối thiểu</th><th class="right">Giá vốn</th><th>Hạn dùng</th><th class="right">Cập nhật</th></tr></thead>
        <tbody>
        <?php foreach ($ings as $g): $low = (float)$g['stock_qty'] <= (float)$g['min_qty']; ?>
          <tr>
            <td class="strong"><?= e($g['name']) ?></td>
            <td class="right mono <?= $low ? 'text-red strong' : '' ?>"><?= e(num($g['stock_qty'], 1)) ?> <?= e($g['unit']) ?></td>
            <td class="right mono"><?= e(num($g['min_qty'], 1)) ?></td>
            <td class="right mono"><?= e(num($g['unit_cost'])) ?></td>
            <td class="small"><?= $g['expiry_date'] ? e(date('d/m/Y', strtotime((string)$g['expiry_date']))) : '—' ?></td>
            <td class="right">
              <?php if ($canStock): ?>
                <button class="btn btn-sm" data-open="dlg-stock" data-fill='<?= e(json_encode([
                    'ingredient_id' => $g['ingredient_id'], 'stock_qty' => $g['stock_qty'], 'min_qty' => $g['min_qty'],
                    'unit_cost' => $g['unit_cost'], 'expiry_date' => $g['expiry_date'] ?? '',
                ])) ?>'><?= icon('edit') ?></button>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-head"><h2>Định lượng (recipe)</h2></div>
    <div class="table-wrap">
      <table class="table compact">
        <thead><tr><th>Món</th><th>Nguyên liệu</th><th class="right">Định lượng / phần</th></tr></thead>
        <tbody>
        <?php foreach ($recipes as $r): ?>
          <tr><td><?= e($r['item_vi']) ?></td><td><?= e($r['ing_name']) ?></td><td class="right mono"><?= e(num($r['qty'], 2)) ?> <?= e($r['unit']) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$recipes): ?><tr><td colspan="3" class="empty">Chưa khai báo định lượng.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
    <div class="card-foot small">Mỗi lần thanh toán, hệ thống tự trừ kho theo định lượng trên. Hủy bill hoặc trả hàng sẽ hoàn kho tương ứng.</div>
  </div>
</div>

<dialog class="modal" id="dlg-item">
  <form method="post" action="<?= url('/menu/items') ?>" data-once>
    <?= csrf_field() ?>
    <input type="hidden" name="item_id" value="0">
    <div class="m-head"><h2>Thông tin món</h2><button type="button" class="close-x" data-close>×</button></div>
    <div class="m-body">
      <div class="grid-2">
        <div class="field"><label>Mã món</label><input class="input" name="code" required></div>
        <div class="field"><label>Danh mục</label>
          <select class="select" name="category_id"><?php foreach ($cats as $c): ?><option value="<?= (int)$c['category_id'] ?>"><?= e($c['name_vi']) ?></option><?php endforeach; ?></select>
        </div>
        <div class="field"><label>Tên (VN)</label><input class="input" name="name_vi" required></div>
        <div class="field"><label>Tên (EN)</label><input class="input" name="name_en"></div>
        <div class="field"><label>Giá bán</label><input class="input mono" type="number" name="price" min="0" step="1000" required></div>
        <div class="field"><label>Giá vốn</label><input class="input mono" type="number" name="cost_price" min="0" step="1000" value="0"></div>
        <div class="field"><label>Đơn vị tính</label><input class="input" name="unit" value="phần"></div>
        <div class="field"><label>Đang bán</label><label class="check"><input type="checkbox" name="is_available" value="1" checked> Cho phép gọi món</label></div>
      </div>
    </div>
    <div class="m-foot"><button type="button" class="btn" data-close>Huỷ</button><button class="btn btn-primary" type="submit">Lưu món</button></div>
  </form>
</dialog>

<dialog class="modal" id="dlg-stock">
  <form method="post" action="<?= url('/menu/stock') ?>" data-once>
    <?= csrf_field() ?>
    <input type="hidden" name="ingredient_id" value="0">
    <div class="m-head"><h2>Kho nguyên vật liệu</h2><button type="button" class="close-x" data-close>×</button></div>
    <div class="m-body">
      <div class="field" data-new-only><label>Tên nguyên liệu mới</label><input class="input" name="name" placeholder="Chỉ nhập khi thêm mới"></div>
      <div class="grid-2">
        <div class="field"><label>Tồn kho</label><input class="input mono" type="number" step="0.1" name="stock_qty" value="0"></div>
        <div class="field"><label>Mức tối thiểu</label><input class="input mono" type="number" step="0.1" name="min_qty" value="0"></div>
        <div class="field"><label>Giá vốn / đơn vị</label><input class="input mono" type="number" step="1000" name="unit_cost" value="0"></div>
        <div class="field"><label>Đơn vị</label><input class="input" name="unit" value="kg"></div>
        <div class="field"><label>Hạn dùng</label><input class="input" type="date" name="expiry_date"></div>
      </div>
    </div>
    <div class="m-foot"><button type="button" class="btn" data-close>Huỷ</button><button class="btn btn-primary" type="submit">Lưu kho</button></div>
  </form>
</dialog>
<script>
(function () {
  const dlgItem = document.getElementById('dlg-item');
  const dlgStock = document.getElementById('dlg-stock');
  document.querySelectorAll('[data-open="dlg-item"]').forEach((btn) => {
    btn.addEventListener('click', () => {
      dlgItem.querySelector('[name=item_id]').value = '0';
      dlgItem.querySelector('h2').textContent = btn.dataset.fill ? 'Sửa món' : 'Thêm món';
    });
  });
  document.querySelectorAll('[data-open="dlg-stock"]').forEach((btn) => {
    btn.addEventListener('click', () => {
      dlgStock.querySelector('[name=ingredient_id]').value = '0';
      dlgStock.querySelector('h2').textContent = btn.dataset.fill ? 'Cập nhật kho' : 'Thêm nguyên vật liệu';
      dlgStock.querySelector('[data-new-only]').style.display = btn.dataset.fill ? 'none' : 'grid';
    });
  });
})();
</script>