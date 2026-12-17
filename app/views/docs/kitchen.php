<?php /** docs/kitchen.php — Phiếu chế biến gửi bếp/bar (khổ 80mm) */
$slip = $slip ?? [];
?>
<div class="doc" style="width:80mm;min-height:120mm;padding:6mm;font-size:12px;box-shadow:none;border:1px dashed #bbb">
  <div style="text-align:center;font-weight:800;font-size:16px;letter-spacing:.04em">PHIẾU CHẾ BIẾN</div>
  <div class="center small">Bếp / Bar · <?= e(date('d/m/Y H:i', strtotime((string)($slip['at'] ?? 'now')))) ?></div>
  <div style="border-top:1px dashed #666;margin:8px 0"></div>
  <div class="row between small"><span>Bàn</span><b><?= e($sale['table_code'] ?? 'Mang về') ?></b></div>
  <div class="row between small"><span>Phiếu</span><b class="mono"><?= e($sale['bill_no'] ?? 'TMP-' . $sale['sale_id']) ?></b></div>
  <div class="row between small"><span>Nhân viên</span><b><?= e($sale['staff']) ?></b></div>
  <div class="row between small"><span>Khách</span><b><?= e($sale['guests']) ?> khách</b></div>
  <div style="border-top:1px dashed #666;margin:8px 0"></div>
  <table>
    <tbody>
    <?php foreach (($slip['items'] ?? []) as $it): ?>
      <tr>
        <td style="border:0;padding:4px 0"><b style="font-size:14px"><?= e($it['name_vi']) ?></b>
          <?php if ($it['modifier_note']): ?><div class="tiny" style="color:#8a6100">→ <?= e($it['modifier_note']) ?></div><?php endif; ?>
        </td>
        <td style="border:0;padding:4px 0;text-align:right;font-size:18px;font-weight:800">×<?= e(num($it['quantity'])) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <div style="border-top:1px dashed #666;margin:8px 0"></div>
  <div class="center tiny">SOP: bếp xác nhận món sau khi nhận phiếu. Hủy món phải báo thu ngân.</div>
</div>