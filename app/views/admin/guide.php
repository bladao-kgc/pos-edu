<?php /** admin/guide.php — Hướng dẫn thực hành theo SOP */ ?>
<div class="page-head">
  <div>
    <h1><?= e(t('nav.guide')) ?></h1>
    <div class="sub">5 bài thực hành theo quy trình thao tác chuẩn (SOP-HDV-01), dành cho sinh viên ngành Quản trị khách sạn và Quản trị nhà hàng.</div>
  </div>
  <a class="btn" href="<?= url('/tables') ?>"><?= icon('grid') ?> Bắt đầu thực hành</a>
</div>

<div class="stack">
  <?php
  $steps = [
      ['01', 'Đặt bàn và gọi món', 'Sơ đồ bàn → chọn bàn trống (chuột phải để đặt trước) → chọn món, gắn modifier (ít cay, không đá) → Gửi bếp/bar để in phiếu chế biến.', 'nav.tables'],
      ['02', 'Xử lý phát sinh trong ca', 'Chuyển bàn, gộp bàn (giữ chuột phải trên bàn đang phục vụ), tách phiếu khi khách trả riêng, tạm dừng hóa đơn để đưa vào Bill treo.', 'nav.tables'],
      ['03', 'In Biên nhận đặt hàng (R50061)', 'Bill treo & giao sau → chọn đơn → ghi nhận đặt cọc → bấm nút BNĐH → in bằng Ctrl+P. Kiểm tra mã đơn, ngày giao, số tiền còn lại và mã QR.', 'nav.pending'],
      ['04', 'Thanh toán và in hóa đơn', 'Màn hình order → Thanh toán → chọn hình thức → nhập tiền khách đưa → Xác nhận. Hệ thống tự mở trang in hóa đơn A4.', 'nav.tables'],
      ['05', 'Hủy bill, trả hàng, kết ca Z/X', 'Lịch sử giao dịch → mở giao dịch → Lập phiếu trả hàng (R50062) hoặc Hủy hóa đơn (cần Quản lý ca). Sau đó Báo cáo bán hàng → Báo cáo kết ca → In R50065 và Chốt ca.', 'nav.reports'],
  ];
  foreach ($steps as [$no, $title, $desc, $nav]):
  ?>
    <div class="card">
      <div class="card-body row" style="gap:18px;align-items:flex-start">
        <div style="width:52px;height:52px;flex:none;border-radius:14px;background:var(--blue-100);color:var(--blue-600);display:grid;place-items:center;font-weight:800;font-size:18px"><?= e($no) ?></div>
        <div class="grow">
          <h2><?= e($title) ?></h2>
          <p class="muted mt-1" style="margin-bottom:0"><?= e($desc) ?></p>
        </div>
        <a class="btn btn-sm" href="<?= url('/' . ['nav.tables' => 'tables', 'nav.pending' => 'pending', 'nav.reports' => 'reports'][$nav]) ?>"><?= icon('external') ?> Mở</a>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="grid-2 mt-3">
  <div class="card">
    <div class="card-head"><h2>Phân quyền trong mô hình đào tạo</h2></div>
    <div class="table-wrap">
      <table class="table compact">
        <thead><tr><th>Vai trò</th><th>Đối tượng</th><th>Quyền chính</th></tr></thead>
        <tbody>
          <tr><td><b class="text-red">Admin</b></td><td>Giảng viên</td><td>Quản lý tài khoản, thực đơn/định lượng, reset dữ liệu, xem mọi báo cáo</td></tr>
          <tr><td><b style="color:var(--yellow-700)">Manager</b></td><td>Quản lý ca (RSM)</td><td>Duyệt hủy bill, trả hàng, quản lý kho, xem báo cáo ngày/tháng</td></tr>
          <tr><td><b class="text-blue">Cashier</b></td><td>Thu ngân / Phục vụ</td><td>Mở bàn, gọi món, thanh toán, in hóa đơn, in BNĐH, mở ca</td></tr>
        </tbody>
      </table>
    </div>
  </div>
  <div class="card">
    <div class="card-head"><h2>Danh mục mẫu chứng từ</h2></div>
    <div class="card-body stack" style="gap:10px">
      <div class="row between center-y"><span><b class="mono">R50061</b> · Biên nhận đặt hàng</span><a class="btn btn-sm" href="<?= url('/pending') ?>">Xem</a></div>
      <div class="row between center-y"><span><b class="mono">R50062</b> · Phiếu đổi trả hàng</span><a class="btn btn-sm" href="<?= url('/history') ?>">Xem</a></div>
      <div class="row between center-y"><span><b class="mono">R50065</b> · Báo cáo kết ca Z/X</span><a class="btn btn-sm" href="<?= url('/reports/shift') ?>">Xem</a></div>
      <div class="alert info small mt-1"><?= icon('info') ?> Mẫu chứng từ in qua trình duyệt (Ctrl+P → lưu PDF hoặc in máy A4).</div>
    </div>
  </div>
</div>