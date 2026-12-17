<?php
namespace App\Modules\Admin;

use App\Modules\Auth\AuthService;
use App\Modules\Order\OrderService;
use Core\Auth;
use Core\Database;

final class AdminController
{
    public function index(): void
    {
        Auth::requireRole(['admin']);
        $pdo = Database::pdo();
        $users = AuthService::all();
        $min = (int)$pdo->query("SELECT COALESCE(MIN(user_id),0) FROM users WHERE username = 'admin'")->fetchColumn();
        $loginUser = AuthService::findById($min) ?: [];
        layout('admin/index', [
            'title' => t('nav.admin'), 'users' => $users, 'adminUserId' => $min,
            'config' => [
                'driver' => mail_db_driver(),
                'store' => (string)env_get('APP_STORE_NAME', 'KGC POS LAB'),
                'php' => PHP_VERSION,
                'tz' => date_default_timezone_get(),
                'base' => base_path() ?: '/',
            ],
        ]);
    }

    public function saveUser(): void
    {
        Auth::requireRole(['admin']);
        csrf_check();
        $id = int_input('user_id', 0);
        $username = strtolower(preg_replace('/[^a-z0-9_]/', '', (string)input('username', '')) ?? '');
        $fullName = (string)input('full_name', '');
        $role = (string)input('role', 'cashier');
        $terminal = max(1, int_input('pos_terminal_no', 1));
        if (!in_array($role, ['admin', 'manager', 'cashier'], true)) $role = 'cashier';
        if ($username === '' || $fullName === '') {
            flash('error', 'Tên đăng nhập và họ tên không được để trống.');
            redirect('/admin');
        }
        $pdo = Database::pdo();
        if ($id > 0) {
            $pdo->prepare('UPDATE users SET username = ?, full_name = ?, role = ?, pos_terminal_no = ? WHERE user_id = ?')
                ->execute([$username, $fullName, $role, $terminal, $id]);
            flash('success', 'Đã cập nhật tài khoản ' . $username);
        } else {
            $password = (string)input('password', '');
            if (strlen($password) < 6) {
                flash('error', 'Mật khẩu tối thiểu 6 ký tự.');
                redirect('/admin');
            }
            $exists = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
            $exists->execute([$username]);
            if ((int)$exists->fetchColumn() > 0) {
                flash('error', 'Tên đăng nhập đã tồn tại.');
                redirect('/admin');
            }
            AuthService::create($username, $fullName, $password, $role, $terminal);
            flash('success', 'Đã tạo tài khoản thực hành ' . $username);
        }
        redirect('/admin');
    }

    public function resetPassword(string $id): void
    {
        Auth::requireRole(['admin']);
        csrf_check();
        $password = (string)input('password', '');
        if (strlen($password) < 6) {
            flash('error', 'Mật khẩu tối thiểu 6 ký tự.');
            redirect('/admin');
        }
        AuthService::resetPassword((int)$id, $password);
        flash('success', 'Đã đặt lại mật khẩu.');
        redirect('/admin');
    }

    public function toggleUser(string $id): void
    {
        Auth::requireRole(['admin']);
        csrf_check();
        if ((int)$id === Auth::id()) {
            flash('error', 'Không thể khóa chính tài khoản đang đăng nhập.');
            redirect('/admin');
        }
        AuthService::toggleActive((int)$id);
        flash('success', 'Đã đổi trạng thái tài khoản.');
        redirect('/admin');
    }

    public function resetDemo(): void
    {
        Auth::requireRole(['admin']);
        csrf_check();
        $pdo = Database::pdo();
        $driver = Database::driver();
        $tables = ['sale_items', 'sales', 'shifts', 'recipe', 'modifiers', 'menu_items', 'categories', 'ingredients', 'dining_tables', 'areas', 'customers', 'users'];
        if ($driver === 'mysql') $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        if ($driver === 'sqlite') $pdo->exec('PRAGMA foreign_keys = OFF');
        foreach ($tables as $t) $pdo->exec("DELETE FROM $t");
        if ($driver === 'sqlite') {
            $hasSeq = (bool)$pdo->query("SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name='sqlite_sequence'")->fetchColumn();
            if ($hasSeq) $pdo->exec("DELETE FROM sqlite_sequence WHERE name IN ('" . implode("','", $tables) . "')");
        }
        if ($driver === 'sqlite') $pdo->exec('PRAGMA foreign_keys = ON');
        if ($driver === 'mysql') $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        $seed = require dirname(__DIR__, 3) . '/database/seed.php';
        $seed($pdo);
        Auth::logout();
        flash('success', 'Đã đặt lại dữ liệu mẫu cho buổi thực hành mới. Vui lòng đăng nhập lại.');
        redirect('/login');
    }

    public function guide(): void
    {
        layout('admin/guide', ['title' => t('nav.guide')]);
    }
}

function mail_db_driver(): string
{
    return class_exists('Core\\Database') ? \Core\Database::driver() : 'unknown';
}