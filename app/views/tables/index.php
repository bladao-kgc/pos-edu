<?php
/** Sơ đồ bàn: 4 khu vực, trạng thái trực quan, thao tác mở bàn/đặt trước/chuyển bàn/gộp bàn */
?>
<div class="page-head">
  <div>
    <h1><?= e(t('nav.tables')) ?></h1>
    <div class="sub">Chọn bàn để mở hóa đơn, đặt trước, chuyển hoặc gộp bàn theo quy trình SOP.</div>
  </div>
  <div class="row" style="gap:8px">
    <span class="badge outline"><?= e(t('table.free')) ?>: <?= (int)$stats['free'] ?></span>
    <span class="badge blue"><?= e(t('table.occupied')) ?>: <?= (int)$stats['occupied'] ?></span>
    <span class="badge yellow"><?= e(t('table.reserved')) ?>: <?= (int)$stats['reserved'] ?></span>
    <span class="badge ink"><?= e(t('table.merged')) ?>: <?= (int)$stats['merged'] ?></span>
  </div>
</div>

<?php foreach ($areas as $a): $tables = $byArea[(int)$a['area_id']] ?? []; if (!$tables) continue; ?>
  <div class="card mb-3">
    <div class="card-head">
      <div>
        <h2><?= e($a['name_vi']) ?> <span class="muted small">· <?= e($a['name_en']) ?></span></h2>
        <div class="small muted"><?= count($tables) ?> bàn · <?= (int)array_sum(array_map(fn($t) => (int)$t['capacity'], $tables)) ?> chỗ ngồi</div>
      </div>
      <a class="btn btn-sm btn-primary" href="<?= url('/tables') ?>#area-<?= (int)$a['area_id'] ?>"><?= icon('refresh') ?> Làm mới</a>
    </div>
    <div class="card-body">
      <div class="table-map" id="area-<?= (int)$a['area_id'] ?>">
        <?php foreach ($tables as $tb): $status = (string)$tb['status']; ?>
          <div class="table-card <?= e($status) ?>"
               data-table-id="<?= (int)$tb['table_id'] ?>"
               data-table-code="<?= e($tb['table_code']) ?>"
               data-status="<?= e($status) ?>"
               data-sale="<?= (int)($tb['sale_id'] ?? 0) ?>"
               data-merged-into="<?= (int)($tb['merged_into'] ?? 0) ?>">
            <div class="t-flag"><?= e(table_status_label($status)) ?></div>
            <?php if ($status === 'free' || ($status === 'occupied' && $tb['sale_id'])): ?>
              <button type="button" class="t-more" data-tbl-more aria-label="Thao tác bàn <?= e($tb['table_code']) ?>" title="<?= $status === 'free' ? 'Đặt trước' : 'Gộp bàn' ?>">⋯</button>
            <?php endif; ?>
            <div>
              <div class="t-code"><?= e($tb['table_code']) ?></div>
              <div class="t-meta"><?= (int)$tb['capacity'] ?> chỗ<?= $tb['note'] ? ' · ' . e($tb['note']) : '' ?></div>
            </div>
            <div>
              <?php if ($tb['sale_id']): ?>
                <div class="t-meta"><?= icon('users') ?> <?= (int)$tb['guests'] ?> khách · <?= e($tb['staff']) ?></div>
                <div class="t-meta tiny">Mở lúc <?= e(date('H:i', strtotime((string)$tb['open_at']))) ?></div>
                <div class="t-amount mono"><?= e(money($tb['total_amount'])) ?></div>
              <?php elseif ($status === 'merged'): ?>
                <div class="t-meta">Đã ghép · xem bàn chính</div>
              <?php elseif ($status === 'reserved'): ?>
                <div class="t-meta"><?= e($tb['note'] ?: 'Đã giữ bàn') ?></div>
              <?php else: ?>
                <div class="t-meta">Sẵn sàng đón khách</div>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
<?php endforeach; ?>

<!-- Hộp thoại mở bàn -->
<dialog class="modal" id="dlg-open">
  <form method="post" id="form-open" data-once>
    <?= csrf_field() ?>
    <input type="hidden" name="table_code" id="open-code">
    <div class="m-head"><h2>Mở hóa đơn <span class="text-blue" id="open-title"></span></h2><button type="button" class="close-x" data-close>×</button></div>
    <div class="m-body">
      <div class="grid-2">
        <div class="field"><label>Số khách</label><input class="input" type="number" name="guests" min="1" max="30" value="2"></div>
        <div class="field"><label>Khách quen</label>
          <select class="select" name="customer_id">
            <option value="0">Khách lẻ (không tích điểm)</option>
            <?php foreach ($customers as $c): ?>
              <option value="<?= (int)$c['customer_id'] ?>"><?= e($c['name']) ?> · <?= e($c['phone']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="alert info"><?= icon('info') ?><div class="small">Sau khi mở, bạn sẽ được đưa tới màn hình gọi món. Món chỉ được gửi bếp khi bấm <b>Gửi bếp/bar</b>.</div></div>
    </div>
    <div class="m-foot"><button type="button" class="btn" data-close>Huỷ</button><button class="btn btn-primary" type="submit">Mở bàn</button></div>
  </form>
</dialog>

<!-- Hộp thoại đặt trước -->
<dialog class="modal" id="dlg-reserve">
  <form method="post" id="form-reserve" data-once>
    <?= csrf_field() ?>
    <div class="m-head"><h2>Đặt trước <span class="text-blue" id="res-title"></span></h2><button type="button" class="close-x" data-close>×</button></div>
    <div class="m-body">
      <div class="field"><label>Ghi chú (tên khách, giờ đến)</label><input class="input" name="note" placeholder="VD: Anh Nam – 19h00, 4 khách"></div>
    </div>
    <div class="m-foot"><button type="button" class="btn" data-close>Huỷ</button><button class="btn btn-warn" type="submit">Giữ bàn</button></div>
  </form>
</dialog>

<!-- Hộp thoại chuyển bàn -->
<dialog class="modal" id="dlg-move">
  <form method="post" id="form-move" data-once>
    <?= csrf_field() ?>
    <div class="m-head"><h2>Chuyển bàn <span class="text-blue" id="move-title"></span></h2><button type="button" class="close-x" data-close>×</button></div>
    <div class="m-body">
      <div class="field"><label>Bàn đích (đang trống)</label>
        <select class="select" name="to_table" required>
          <?php foreach ($byArea as $areaId => $tables): ?>
            <optgroup label="<?= e($areas[array_search($areaId, array_column($areas, 'area_id'))]['name_vi'] ?? '') ?>">
            <?php foreach ($tables as $t): if ($t['status'] !== 'free') continue; ?>
              <option value="<?= (int)$t['table_id'] ?>"><?= e($t['table_code']) ?> · <?= (int)$t['capacity'] ?> chỗ</option>
            <?php endforeach; ?>
            </optgroup>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="m-foot"><button type="button" class="btn" data-close>Huỷ</button><button class="btn btn-primary" type="submit">Chuyển bàn</button></div>
  </form>
</dialog>

<!-- Hộp thoại gộp bàn -->
<dialog class="modal" id="dlg-merge">
  <form method="post" id="form-merge" data-once>
    <?= csrf_field() ?>
    <div class="m-head"><h2>Gộp bàn vào <span class="text-blue" id="merge-title"></span></h2><button type="button" class="close-x" data-close>×</button></div>
    <div class="m-body">
      <div class="field"><label>Chọn bàn cần gộp (hóa đơn được chuyển sang bàn chính)</label>
        <div class="stack" style="gap:8px;max-height:240px;overflow:auto">
          <?php foreach ($byArea as $areaId => $tables): foreach ($tables as $t): if ($t['status'] !== 'occupied') continue; ?>
            <label class="check"><input type="checkbox" name="source_tables[]" value="<?= (int)$t['table_id'] ?>"> <span><b><?= e($t['table_code']) ?></b> · <?= e(money($t['total_amount'])) ?> · <?= (int)$t['guests'] ?> khách</span></label>
          <?php endforeach; endforeach; ?>
        </div>
      </div>
      <div class="alert warn"><?= icon('alert') ?><div class="small">Bàn đã gộp sẽ chuyển sang trạng thái <b>Ghép bàn</b> và hóa đơn được cộng vào bàn chính.</div></div>
    </div>
    <div class="m-foot"><button type="button" class="btn" data-close>Huỷ</button><button class="btn btn-dark" type="submit">Gộp bàn</button></div>
  </form>
</dialog>

<script>
(function () {
  const open = document.getElementById('dlg-open');
  const reserve = document.getElementById('dlg-reserve');
  const move = document.getElementById('dlg-move');
  const merge = document.getElementById('dlg-merge');
  const formOpen = document.getElementById('form-open');

  const moveField = document.querySelector('#form-move .field');
  const moveFieldHtml = moveField ? moveField.innerHTML : '';
  const moveSubmit = document.querySelector('#form-move button[type=submit]');
  const openReserve = (card) => {
    document.getElementById('form-reserve').action = '<?= url('/tables') ?>/' + card.dataset.tableId + '/reserve';
    document.getElementById('res-title').textContent = card.dataset.tableCode;
    reserve.showModal();
  };
  const openMerge = (card) => {
    document.getElementById('form-merge').action = '<?= url('/tables') ?>/' + card.dataset.tableId + '/merge';
    document.getElementById('merge-title').textContent = card.dataset.tableCode;
    merge.showModal();
  };
  const openMove = (card) => {
    if (moveField) moveField.innerHTML = moveFieldHtml;
    if (moveSubmit) moveSubmit.textContent = 'Chuyển bàn';
    document.getElementById('form-move').action = '<?= url('/tables') ?>/' + card.dataset.tableId + '/move';
    document.getElementById('move-title').textContent = card.dataset.tableCode;
    move.showModal();
  };
  const openUnmerge = (card) => {
    document.getElementById('form-move').action = '<?= url('/tables') ?>/' + card.dataset.tableId + '/unmerge';
    document.getElementById('move-title').textContent = card.dataset.tableCode;
    if (moveField) moveField.innerHTML = '<div class="alert info">Bàn này đang bị ghép. Tách ra để dùng lại như bàn riêng.</div>';
    if (moveSubmit) moveSubmit.textContent = 'Tách bàn';
    move.showModal();
  };

  document.querySelectorAll('.table-card').forEach((card) => {
    card.addEventListener('click', (e) => {
      if (e.target.closest('[data-tbl-more]')) return;
      const status = card.dataset.status;
      const sale = card.dataset.sale;
      if (status === 'merged') { openUnmerge(card); return; }
      if (status === 'occupied' && sale !== '0') {
        window.location.href = '<?= url('/order') ?>/' + sale;
        return;
      }
      if (status === 'occupied' && sale === '0') { openMove(card); return; }
      formOpen.action = '<?= url('/tables') ?>/' + card.dataset.tableId + '/open';
      document.getElementById('open-title').textContent = card.dataset.tableCode;
      document.getElementById('open-code').value = card.dataset.tableCode;
      open.showModal();
    });

    const moreBtn = card.querySelector('[data-tbl-more]');
    if (moreBtn) {
      moreBtn.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        if (card.dataset.status === 'free') openReserve(card);
        else openMerge(card);
      });
    }

    // Chuột phải (máy tính) vẫn mở nhanh thao tác phụ
    card.addEventListener('contextmenu', (e) => {
      e.preventDefault();
      const status = card.dataset.status;
      const sale = card.dataset.sale;
      if (status === 'free') openReserve(card);
      else if (status === 'occupied' && sale !== '0') openMerge(card);
      else if (status === 'occupied') openMove(card);
    });
  });

  // Phím tắt bàn phím: Enter/Space trên thẻ bàn
  document.querySelectorAll('.table-card').forEach((card) => {
    card.setAttribute('tabindex', '0');
    card.setAttribute('role', 'button');
    card.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); card.click(); }
    });
  });
})();
</script>