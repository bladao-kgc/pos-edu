<?php /** admin/index.php — quản trị tài khoản, cấu hình, reset dữ liệu */
use Core\Auth;
?>
<div class="page-head">
  <div>
    <h1><?= e(t('nav.admin')) ?></h1>
    <div class="sub">Tài khoản thực hành, cấu hình môi trường và công cụ đặt lại dữ liệu lớp học.</div>
  </div>
  <button class="btn btn-primary" type="button" data-open="dlg-user"><?= icon('plus') ?> Tạo tài khoản</button>
</div>

<div class="grid-4 mb-3">
  <div class="card stat blue"><div class="card-body"><div class="label">PHP</div><div class="value mono" style="font-size:22px"><?= e($config['php']) ?></div><div class="meta">Apache · <?= e($config['driver']) ?></div></div></div>
  <div class="card stat ink"><div class="card-body"><div class="label">Cửa hàng</div><div class="value" style="font-size:20px"><?= e($config['store']) ?></div><div class="meta"><?= e($config['base']) ?></div></div></div>
  <div class="card stat yellow"><div class="card-body"><div class="label">Múi giờ</div><div class="value" style="font-size:20px"><?= e($config['tz']) ?></div><div class="meta"><?= e(date('d/m/Y H:i:s')) ?></div></div></div>
  <div class="card stat red"><div class="card-body"><div class="label">Tài khoản</div><div class="value mono"><?= count($users) ?></div><div class="meta"><?= count(array_filter($users, fn($u) => (int)$u['is_active'] === 1)) ?> đang hoạt động</div></div></div>
</div>

<div class="card mb-3">
  <div class="card-head">
    <h2>Tài khoản thực hành</h2>
    <span class="badge outline">Mật khẩu demo mặc định: Abc@12345</span>
  </div>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Tên đăng nhập</th><th>Họ tên</th><th>Vai trò</th><th>Máy POS</th><th>Đăng nhập gần nhất</th><th>Trạng thái</th><th class="right">Thao tác</th></tr></thead>
      <tbody>
      <?php foreach ($users as $u): ?>
        <tr>
          <td class="mono strong"><?= e($u['username']) ?></td>
          <td><?= e($u['full_name']) ?></td>
          <td><?php $rc = ['admin' => 'red', 'manager' => 'yellow', 'cashier' => 'blue'][$u['role']] ?? 'ink'; ?><span class="badge <?= $rc ?>"><?= e(role_label((string)$u['role'])) ?></span></td>
          <td class="mono">#<?= (int)$u['pos_terminal_no'] ?></td>
          <td class="small"><?= $u['last_login_at'] ? e(date('d/m H:i', strtotime((string)$u['last_login_at']))) : 'Chưa đăng nhập' ?></td>
          <td><span class="badge <?= (int)$u['is_active'] ? 'green' : 'red' ?>"><?= (int)$u['is_active'] ? 'Hoạt động' : 'Đã khóa' ?></span></td>
          <td class="right nowrap">
            <button class="btn btn-sm" data-open="dlg-reset" data-fill='<?= e(json_encode(['user_id' => $u['user_id'], 'name' => $u['username']])) ?>'><?= icon('lock') ?> Mật khẩu</button>
            <?php if ((int)$u['user_id'] !== Auth::id()): ?>
              <form method="post" action="<?= url('/admin/users/' . (int)$u['user_id'] . '/toggle') ?>" style="display:inline" data-confirm="Đổi trạng thái tài khoản <?= e($u['username']) ?>?">
                <?= csrf_field() ?><button class="btn btn-sm btn-ghost" type="submit"><?= icon('user') ?></button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="grid-2">
  <div class="card">
    <div class="card-head"><h2>Đặt lại dữ liệu lớp học</h2></div>
    <div class="card-body stack">
      <div class="alert warn"><?= icon('alert') ?><div class="small">Thao tác này xoá toàn bộ hóa đơn, ca làm việc, điều chỉnh tồn kho và nạp lại dữ liệu mẫu. Dùng sau mỗi buổi thực hành để mở kịch bản mới.</div></div>
      <form method="post" action="<?= url('/admin/reset-demo') ?>" data-confirm="Chắc chắn đặt lại toàn bộ dữ liệu? Tất cả tài khoản sẽ đăng xuất.">
        <?= csrf_field() ?>
        <button class="btn btn-danger btn-block" type="submit"><?= icon('refresh') ?> Đặt lại dữ liệu mẫu</button>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-head"><h2>Cấu hình môi trường</h2></div>
    <div class="card-body">
      <table class="table compact">
        <tbody>
          <tr><td class="muted">Máy chủ web</td><td class="mono"><?= e($_SERVER['SERVER_SOFTWARE'] ?? 'CLI') ?></td></tr>
          <tr><td class="muted">Phiên bản PHP</td><td class="mono"><?= e(PHP_VERSION) ?></td></tr>
          <tr><td class="muted">CSDL</td><td class="mono"><?= e($config['driver']) ?></td></tr>
          <tr><td class="muted">Kiến trúc</td><td class="mono">3-tier · MVC</td></tr>
          <tr><td class="muted">Đường dẫn cài</td><td class="mono"><?= e($config['base']) ?></td></tr>
          <tr><td class="muted">Chế độ môi trường</td><td class="mono"><?= e((string)env_get('APP_ENV', 'production')) ?></td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<dialog class="modal" id="dlg-user">
  <form method="post" action="<?= url('/admin/users') ?>" data-once>
    <?= csrf_field() ?>
    <div class="m-head"><h2>Tạo tài khoản thực hành</h2><button type="button" class="close-x" data-close>×</button></div>
    <div class="m-body">
      <div class="grid-2">
        <div class="field"><label>Tên đăng nhập</label><input class="input" name="username" required placeholder="VD: cashier3"></div>
        <div class="field"><label>Họ tên</label><input class="input" name="full_name" required></div>
        <div class="field"><label>Mật khẩu</label><input class="input" type="password" name="password" minlength="6" required placeholder="Tối thiểu 6 ký tự"></div>
        <div class="field"><label>Vai trò</label>
          <select class="select" name="role">
            <option value="cashier">Thu ngân / Phục vụ</option>
            <option value="manager">Quản lý ca (RSM)</option>
            <option value="admin">Giảng viên / Quản trị</option>
          </select>
        </div>
        <div class="field"><label>Máy POS</label><select class="select" name="pos_terminal_no"><option>1</option><option>2</option><option>3</option></select></div>
      </div>
    </div>
    <div class="m-foot"><button type="button" class="btn" data-close>Huỷ</button><button class="btn btn-primary" type="submit">Tạo tài khoản</button></div>
  </form>
</dialog>

<dialog class="modal" id="dlg-reset">
  <form method="post" action="<?= url('/admin/users') ?>/0/reset" data-once>
    <?= csrf_field() ?>
    <div class="m-head"><h2>Đặt lại mật khẩu</h2><button type="button" class="close-x" data-close>×</button></div>
    <div class="m-body">
      <div class="field"><label>Tài khoản</label><input class="input" id="reset-name" disabled></div>
      <div class="field"><label>Mật khẩu mới</label><input class="input" type="password" name="password" minlength="6" required></div>
    </div>
    <div class="m-foot"><button type="button" class="btn" data-close>Huỷ</button><button class="btn btn-primary" type="submit">Đặt lại</button></div>
  </form>
</dialog>
<script>
(function () {
  const form = document.querySelector('#dlg-reset form');
  document.querySelectorAll('[data-open="dlg-reset"]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const d = JSON.parse(btn.dataset.fill || '{}');
      form.action = '<?= url('/admin/users') ?>/' + d.user_id + '/reset';
      document.getElementById('reset-name').value = d.name || '';
    });
  });
})();
</script>