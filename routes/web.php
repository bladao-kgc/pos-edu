<?php
// routes/web.php — bảng định tuyến của hệ thống Web POS đào tạo
use App\LoginController;
use App\Modules\Admin\AdminController;
use App\Modules\Catalog\CatalogController;
use App\Modules\Customer\CustomerController;
use App\Modules\Dashboard\DashboardController;
use App\Modules\Order\OrderController;
use App\Modules\Order\TableController;
use App\Modules\Reports\ReportController;
use App\Modules\Sales\SalesController;
use Core\Auth;

$router->get('/', function () {
    redirect(Auth::check() ? '/dashboard' : '/login');
});

$router->get('/login', [LoginController::class, 'show']);
$router->post('/login', [LoginController::class, 'login']);
$router->post('/logout', [LoginController::class, 'logout']);

$router->get('/lang/{lang}', function (string $lang) {
    $lang = in_array($lang, ['vi', 'en'], true) ? $lang : 'vi';
    $_SESSION['lang'] = $lang;
    $back = $_SERVER['HTTP_REFERER'] ?? url('/dashboard');
    header('Location: ' . $back);
});

// Dashboard
$router->get('/dashboard', [DashboardController::class, 'index'], ['login']);

// Sơ đồ bàn & order
$router->get('/tables', [TableController::class, 'index'], ['login']);
$router->get('/tables/{id}', [TableController::class, 'detail'], ['login']);
$router->post('/tables/{id}/open', [TableController::class, 'open'], ['perm:order.create']);
$router->post('/tables/{id}/reserve', [TableController::class, 'reserve'], ['perm:order.create']);
$router->post('/tables/{id}/merge', [TableController::class, 'merge'], ['perm:table.move']);
$router->post('/tables/{id}/move', [TableController::class, 'move'], ['perm:table.move']);
$router->post('/tables/{id}/unmerge', [TableController::class, 'unmerge'], ['perm:table.move']);

// Order / hóa đơn đang mở
$router->get('/order/{id}', [OrderController::class, 'show'], ['login']);
$router->post('/order/{id}/items', [OrderController::class, 'addItem'], ['perm:order.create']);
$router->post('/order/{id}/items/{itemId}/qty', [OrderController::class, 'changeQty'], ['perm:order.create']);
$router->post('/order/{id}/items/{itemId}/remove', [OrderController::class, 'removeItem'], ['perm:order.create']);
$router->post('/order/{id}/send', [OrderController::class, 'sendKitchen'], ['perm:order.create']);
$router->get('/order/{id}/kitchen', [OrderController::class, 'kitchenSlip'], ['perm:order.create']);
$router->post('/order/{id}/promo', [OrderController::class, 'applyPromo'], ['perm:order.discount']);
$router->post('/order/{id}/hold', [OrderController::class, 'hold'], ['perm:order.create']);
$router->post('/order/{id}/split', [OrderController::class, 'split'], ['perm:table.move']);
$router->get('/order/{id}/pay', [OrderController::class, 'payForm'], ['perm:order.payment']);
$router->post('/order/{id}/pay', [OrderController::class, 'pay'], ['perm:order.payment']);

// Giao dịch
$router->get('/history', [SalesController::class, 'index'], ['login']);
$router->get('/history/{id}', [SalesController::class, 'detail'], ['login']);
$router->post('/history/{id}/void', [SalesController::class, 'requestVoid'], ['perm:approve_void']);
$router->post('/history/{id}/return', [SalesController::class, 'createReturn'], ['perm:approve_void']);
$router->get('/history/{id}/print', [SalesController::class, 'printBill'], ['login']);
$router->get('/history/{id}/return-print', [SalesController::class, 'printReturn'], ['login']);

// Bill treo & đơn giao sau
$router->get('/pending', [OrderController::class, 'pending'], ['login']);
$router->get('/pending/{id}/bndh', [OrderController::class, 'printBndh'], ['perm:doc.bndh']);
$router->post('/pending/{id}/deposit', [OrderController::class, 'deposit'], ['perm:order.payment']);
$router->post('/pending/{id}/deliver', [OrderController::class, 'deliver'], ['perm:order.payment']);

// Báo cáo
$router->get('/reports', [ReportController::class, 'index'], ['perm:reports.shift']);
$router->get('/reports/shift', [ReportController::class, 'shift'], ['perm:reports.shift']);
$router->get('/reports/shift/print', [ReportController::class, 'printShift'], ['perm:reports.shift']);
$router->post('/reports/shift/close', [ReportController::class, 'closeShift'], ['perm:shift.close']);
$router->post('/reports/shift/open', [ReportController::class, 'openShift'], ['perm:shift.open']);
$router->get('/reports/shift/{id}', [ReportController::class, 'showShift'], ['login']);
$router->get('/reports/sales', [ReportController::class, 'sales'], ['perm:reports.shift']);
$router->get('/reports/export/{type}', [ReportController::class, 'export'], ['perm:reports.shift']);

// Thực đơn & kho
$router->get('/menu', [CatalogController::class, 'index'], ['perm:menu.manage']);
$router->post('/menu/items', [CatalogController::class, 'saveItem'], ['perm:menu.manage']);
$router->post('/menu/items/{id}/delete', [CatalogController::class, 'deleteItem'], ['perm:menu.manage']);
$router->post('/menu/stock', [CatalogController::class, 'saveStock'], ['perm:inventory.manage']);

// Khách hàng
$router->get('/customers', [CustomerController::class, 'index'], ['login']);
$router->post('/customers', [CustomerController::class, 'save'], ['perm:customer.manage']);
$router->get('/customers/lookup', [CustomerController::class, 'lookup'], ['login']);
$router->get('/customers/{id}', [CustomerController::class, 'detail'], ['login']);
$router->post('/customers/{id}/loyalty', [CustomerController::class, 'adjustLoyalty'], ['perm:customer.manage']);

// Quản trị
$router->get('/admin', [AdminController::class, 'index'], ['login']);
$router->post('/admin/users', [AdminController::class, 'saveUser'], ['role:admin']);
$router->post('/admin/users/{id}/reset', [AdminController::class, 'resetPassword'], ['role:admin']);
$router->post('/admin/users/{id}/toggle', [AdminController::class, 'toggleUser'], ['role:admin']);
$router->post('/admin/reset-demo', [AdminController::class, 'resetDemo'], ['role:admin']);
$router->get('/admin/guide', [AdminController::class, 'guide'], ['login']);