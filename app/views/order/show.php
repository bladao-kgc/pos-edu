<?php
/** Màn hình gọi món + phiếu order (bố cục POS thực tế) */
$subtotal = (float)$sale['subtotal'];
$discount = (float)$sale['discount_amt'];
$vat = (float)$sale['vat_amt'];
$grand = (float)$sale['total_amount'];
$isOpen = $sale['status'] === 'open';
$catLabel = fn(array $c) => current_lang() === 'en' ? $c['name_en'] : $c['name_vi'];
?>
<div class="page-head">
  <div class="row center-y" style="gap:12px">
    <a class="btn btn-ghost btn-icon" href="<?= url('/tables') ?>"><?= icon('back') ?></a>
    <div>
      <h1><?= $sale['table_code'] ? 'Bàn ' . e($sale['table_code']) : 'Mang về / Giao sau' ?></h1>
      <div class="sub">
        <?= e($sale['area_name'] ?? '') ?> ·
        <?= (int)$sale['guests'] ?> khách ·
        Thu ngân <?= e($sale['staff']) ?> ·
        Mở lúc <?= e(date('H:i d/m', strtotime((string)$sale['created_at']))) ?>
        <?php if ($merged): ?> · <span class="badge ink">Ghép: <?= e(implode(', ', $merged)) ?></span><?php endif; ?>
        <?php if ($sale['sale_type'] === 'hold'): ?> · <span class="badge yellow">Bill treo</span><?php endif; ?>
      </div>
    </div>
  </div>
  <div class="row" style="gap:8px">
    <?php if ($isOpen): ?>
      <form method="post" action="<?= url('/order/' . (int)$sale['sale_id'] . '/send') ?>"><?= csrf_field() ?><button class="btn" type="submit"><?= icon('send') ?> Gửi bếp/bar</button></form>
      <form method="post" action="<?= url('/order/' . (int)$sale['sale_id'] . '/hold') ?>" data-confirm="Tạm dừng hóa đơn và giải phóng bàn?"><?= csrf_field() ?><button class="btn" type="submit"><?= icon('pause') ?> Bill treo</button></form>
      <a class="btn btn-primary btn-lg" href="<?= url('/order/' . (int)$sale['sale_id'] . '/pay') ?>"><?= icon('cash') ?> Thanh toán</a>
    <?php else: ?>
      <a class="btn" href="<?= url('/history/' . (int)$sale['sale_id']) ?>">Xem giao dịch</a>
    <?php endif; ?>
  </div>
</div>

<form method="post" action="<?= url('/order/' . (int)$sale['sale_id'] . '/items') ?>" class="order-grid" id="order-form" data-once>
  <?= csrf_field() ?>
  <div class="stack" style="gap:12px">
    <div class="card">
      <div class="card-body tight">
        <div class="row center-y mb-2" style="gap:10px">
          <div class="menu-search grow">
            <?= icon('search') ?>
            <input class="input" placeholder="Tìm món theo tên hoặc mã…" data-menu-search autocomplete="off">
          </div>
          <a class="btn" href="<?= url('/tables') ?>"><?= icon('grid') ?> Sơ đồ bàn</a>
        </div>
        <div class="cat-chips mb-2">
          <button type="button" class="chip active" data-cat="all">Tất cả</button>
          <?php foreach ($cats as $c): ?>
            <button type="button" class="chip" data-cat="<?= (int)$c['category_id'] ?>"><?= e($catLabel($c)) ?></button>
          <?php endforeach; ?>
        </div>
        <div class="menu-grid">
          <?php foreach ($menu as $m): ?>
            <button type="button" class="menu-item"
                    data-menu-card="<?= e($m['name_vi'] . ' ' . $m['name_en'] . ' ' . $m['code']) ?>"
                    data-cat="<?= (int)$m['category_id'] ?>"
                    data-item-id="<?= (int)$m['item_id'] ?>"
                    data-item-name="<?= e($m['name_vi']) ?>"
                    data-item-price="<?= (int)$m['price'] ?>"
                    <?= $isOpen ? '' : 'disabled' ?>>
              <span class="m-name"><?= e($m['name_vi']) ?></span>
              <span class="m-price mono"><?= e(money($m['price'])) ?></span>
              <span class="m-tag"><?= e($m['code']) ?> · <?= e($m['unit']) ?><?= (int)$m['is_signature'] ? ' · đặc trưng' : '' ?></span>
            </button>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><h2>Ghi chú chế biến & dịch vụ bàn</h2></div>
      <div class="card-body">
        <div class="grid-3">
          <div class="field"><label>Chiết khấu (%)</label><input class="input" type="number" min="0" max="100" name="discount_pct" value="<?= e(num((float)$sale['discount_pct'])) ?>" form="promo-form"></div>
          <div class="field"><label>Khách quen</label>
            <select class="select" name="customer_id" form="promo-form">
              <option value="0">Khách lẻ</option>
              <?php foreach ($customers as $c): ?>
                <option value="<?= (int)$c['customer_id'] ?>" <?= (int)$sale['customer_id'] === (int)$c['customer_id'] ? 'selected' : '' ?>><?= e($c['name']) ?> · <?= e($c['phone']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field"><label>&nbsp;</label><button class="btn" type="submit" form="promo-form" <?= $isOpen ? '' : 'disabled' ?>><?= icon('check') ?> Áp dụng</button></div>
        </div>
        <div class="alert warn mt-2"><?= icon('info') ?><div class="small">Ví dụ SOP: chọn món <b>Không đá</b>, <b>Ít đường</b> cho đồ uống; bấm <b>Gửi bếp/bar</b> để in phiếu chế biến.</div></div>
      </div>
    </div>
  </div>

  <aside class="ticket">
    <div class="ticket-head">
      <div>
        <div class="tiny muted strong" style="letter-spacing:.06em">PHIẾU ORDER</div>
        <div class="strong">Số bill <span class="mono"><?= e($sale['bill_no'] ?? 'TMP-' . str_pad((string)$sale['sale_id'], 4, '0', STR_PAD_LEFT)) ?></span></div>
      </div>
      <span class="badge <?= $isOpen ? 'blue' : 'green' ?>"><?= e(status_label((string)$sale['status'])) ?></span>
    </div>

    <div class="ticket-body">
      <table class="table compact ticket-lines" style="font-size:13px">
        <thead><tr><th>Diễn giải</th><th class="right">SL</th><th class="right">Giá</th><th class="right">T.Tiền</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($items as $it): ?>
          <tr>
            <td>
              <div class="strong"><?= e($it['name_vi']) ?></div>
              <?php if ($it['modifier_note']): ?><div class="tiny" style="color:var(--yellow-700)">↳ <?= e($it['modifier_note']) ?></div><?php endif; ?>
            </td>
            <td class="right mono"><?= e(num($it['quantity'], 0)) ?></td>
            <td class="right mono"><?= e(num($it['unit_price'])) ?></td>
            <td class="right mono strong"><?= e(num($it['quantity'] * $it['unit_price'])) ?></td>
            <td class="right">
              <?php if ($isOpen): ?>
                <form method="post" action="<?= url('/order/' . (int)$sale['sale_id'] . '/items/' . (int)$it['sale_item_id'] . '/remove') ?>" style="display:inline">
                  <?= csrf_field() ?><button class="btn btn-ghost btn-icon btn-sm" title="Xoá món"><?= icon('trash') ?></button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$items): ?>
          <tr><td colspan="5" class="empty">Chưa có món. Chọn món ở khung bên trái.</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>

    <div class="totals">
      <div class="line"><span>Tạm tính</span><span class="mono"><?= e(money($subtotal)) ?></span></div>
      <div class="line"><span>Chiết khấu (<?= e(num((float)$sale['discount_pct'])) ?>%)</span><span class="mono text-red">-<?= e(money($discount)) ?></span></div>
      <div class="line"><span>Thuế GTGT 8%</span><span class="mono"><?= e(money($vat)) ?></span></div>
      <div class="grand"><span>Tổng cộng</span><span class="mono"><?= e(money($grand)) ?></span></div>
    </div>

    <?php if ($isOpen): ?>
    <div class="ticket-actions">
      <button class="btn btn-primary btn-lg full" type="submit" formaction="<?= url('/order/' . (int)$sale['sale_id'] . '/pay') ?>" formmethod="get"><?= icon('cash') ?> Thanh toán ngay</button>
      <button class="btn" type="button" data-open="dlg-split"><?= icon('split') ?> Tách phiếu</button>
      <button class="btn" type="button" data-open="dlg-move-order"><?= icon('move') ?> Chuyển bàn</button>
    </div>
    <?php endif; ?>
  </aside>
</form>

<!-- Form chiết khấu riêng (ngoài form order để tránh lồng form) -->
<form method="post" action="<?= url('/order/' . (int)$sale['sale_id'] . '/promo') ?>" id="promo-form"><?= csrf_field() ?></form>

<!-- Hộp chọn modifier sau khi chọn món -->
<dialog class="modal" id="dlg-item">
  <div class="m-head"><h2 id="item-title">Thêm món</h2><button type="button" class="close-x" data-close>×</button></div>
  <div class="m-body">
    <div class="row between center-y">
      <div class="strong" id="item-price"></div>
      <div class="qty">
        <button type="button" id="q-minus">−</button>
        <span id="q-value">1</span>
        <button type="button" id="q-plus">+</button>
      </div>
    </div>
    <div class="field">
      <label>Tuỳ chỉnh (modifier)</label>
      <div class="row wrap" style="gap:8px">
        <?php foreach ($mods as $m): ?>
          <label class="check badge outline" style="padding:7px 10px;cursor:pointer">
            <input type="checkbox" class="mod-check" value="<?= e($m['name_vi']) ?>">
            <?= e($m['name_vi']) ?><?= (float)$m['price_delta'] > 0 ? ' +' . e(money($m['price_delta'])) : '' ?>
          </label>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="field"><label>Ghi chú thêm</label><input class="input" id="item-note" placeholder="VD: phục vụ cùng lúc, dị ứng hải sản…"></div>
  </div>
  <div class="m-foot"><button type="button" class="btn" data-close>Huỷ</button><button type="button" class="btn btn-primary" id="item-confirm"><?= icon('plus') ?> Thêm vào phiếu</button></div>
</dialog>

<!-- Tách phiếu -->
<dialog class="modal" id="dlg-split">
  <form method="post" action="<?= url('/order/' . (int)$sale['sale_id'] . '/split') ?>" data-once>
    <?= csrf_field() ?>
    <div class="m-head"><h2>Tách phiếu</h2><button type="button" class="close-x" data-close>×</button></div>
    <div class="m-body">
      <div class="field"><label>Chọn món chuyển sang phiếu mới</label>
        <div class="stack" style="gap:6px;max-height:220px;overflow:auto">
          <?php foreach ($items as $it): ?>
            <label class="check"><input type="checkbox" name="items[]" value="<?= (int)$it['sale_item_id'] ?>"> <?= e($it['name_vi']) ?> × <?= e(num($it['quantity'])) ?></label>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="field"><label>Bàn cho phiếu mới</label>
        <select class="select" name="new_table">
          <option value="0">Không gán bàn (mang về)</option>
          <?php foreach ($freeTables as $ft): ?>
            <option value="<?= (int)$ft['table_id'] ?>"><?= e($ft['table_code']) ?> · <?= e($ft['name_vi']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="m-foot"><button type="button" class="btn" data-close>Huỷ</button><button class="btn btn-primary" type="submit">Tách phiếu</button></div>
  </form>
</dialog>

<!-- Chuyển bàn -->
<dialog class="modal" id="dlg-move-order">
  <form method="post" action="<?= url('/tables/' . (int)($sale['table_id'] ?? 0) . '/move') ?>" data-once>
    <?= csrf_field() ?>
    <div class="m-head"><h2>Chuyển sang bàn trống</h2><button type="button" class="close-x" data-close>×</button></div>
    <div class="m-body">
      <div class="field">
        <select class="select" name="to_table" required>
          <?php foreach ($freeTables as $ft): ?>
            <option value="<?= (int)$ft['table_id'] ?>"><?= e($ft['table_code']) ?> · <?= e($ft['name_vi']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="m-foot"><button type="button" class="btn" data-close>Huỷ</button><button class="btn btn-primary" type="submit">Chuyển bàn</button></div>
  </form>
</dialog>

<script>
(function () {
  const form = document.getElementById('order-form');
  const dlg = document.getElementById('dlg-item');
  let selected = null;
  let qty = 1;

  const money = (n) => new Intl.NumberFormat('vi-VN').format(n) + ' ₫';
  const refresh = () => {
    document.getElementById('q-value').textContent = qty;
    if (selected) document.getElementById('item-price').textContent = money(selected.price * qty);
  };

  document.querySelectorAll('.menu-item').forEach((btn) => {
    btn.addEventListener('click', () => {
      selected = { id: btn.dataset.itemId, name: btn.dataset.itemName, price: parseInt(btn.dataset.itemPrice, 10) };
      qty = 1;
      document.getElementById('item-title').textContent = selected.name;
      document.getElementById('item-note').value = '';
      document.querySelectorAll('.mod-check').forEach((c) => { c.checked = false; });
      refresh();
      if (typeof dlg.showModal === 'function') dlg.showModal();
      else dlg.setAttribute('open', '');
    });
  });
  document.getElementById('q-minus').addEventListener('click', () => { qty = Math.max(1, qty - 1); refresh(); });
  document.getElementById('q-plus').addEventListener('click', () => { qty += 1; refresh(); });

  document.getElementById('item-confirm').addEventListener('click', () => {
    if (!selected) return;
    const mods = Array.from(document.querySelectorAll('.mod-check:checked')).map((c) => c.value);
    const note = document.getElementById('item-note').value.trim();
    const hide = (name, value) => {
      const input = document.createElement('input');
      input.type = 'hidden'; input.name = name; input.value = value;
      form.appendChild(input);
    };
    hide('item_id', selected.id);
    hide('qty', String(qty));
    if (note) hide('modifier_note', note);
    mods.forEach((m) => hide('modifiers[]', m));
    if (mods.length === 0 && !note) {
      // không có modifier → gửi ngay
    }
    dlg.close();
    form.requestSubmit ? form.requestSubmit() : form.submit();
  });
})();
</script>