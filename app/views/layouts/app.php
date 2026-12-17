<?php
/** @var string $content */
require_once __DIR__ . '/../partials/icons.php';
$user = \Core\Auth::user();
$pendingCount = 0;
try {
    $pendingCount = (int)db()->query("SELECT COUNT(*) FROM sales WHERE status = 'open' AND (sale_type = 'hold' OR sale_type = 'delivery')")->fetchColumn();
} catch (\Throwable $e) {
    $pendingCount = 0;
}
$storeName = (string)env_get('APP_STORE_NAME', 'KGC POS LAB');
$terminalNo = (string)($user['pos_terminal_no'] ?? '1');
?>
<!doctype html>
<html lang="<?= e(current_lang()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? t('app.name')) ?> · <?= e($storeName) ?></title>
<meta name="theme-color" content="#0A84FF">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/pos.css') ?>">
<link rel="icon" href="data:image/svg+xml,<?= rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="14" fill="#0A84FF"/><text x="32" y="43" font-family="Arial" font-size="28" font-weight="bold" fill="#fff" text-anchor="middle">P</text></svg>') ?>">
</head>
<body>
<div class="shell">
  <aside class="sidebar" id="app-sidebar" aria-label="Menu chính">
    <div class="brand">
      <div class="brand-logo">POS</div>
      <div>
        <div class="brand-name"><?= e($storeName) ?></div>
        <div class="brand-sub"><?= e(t('app.tagline')) ?></div>
      </div>
    </div>

    <a href="<?= url('/dashboard') ?>" class="nav-item <?= nav_active('/dashboard') ? 'active' : '' ?>">
      <?= icon('home') ?><span><?= e(t('nav.dashboard')) ?></span>
    </a>
    <a href="<?= url('/tables') ?>" class="nav-item <?= nav_active('/tables', '/order') ? 'active' : '' ?>">
      <?= icon('grid') ?><span><?= e(t('nav.tables')) ?></span>
    </a>

    <div class="nav-group"><?= e(t('nav.group.sales')) ?></div>
    <a href="<?= url('/history') ?>" class="nav-item <?= nav_active('/history') ? 'active' : '' ?>">
      <?= icon('receipt') ?><span><?= e(t('nav.history')) ?></span>
    </a>
    <a href="<?= url('/pending') ?>" class="nav-item <?= nav_active('/pending') ? 'active' : '' ?>">
      <?= icon('clock-list') ?><span><?= e(t('nav.pending')) ?></span>
      <?php if ($pendingCount > 0): ?><span class="nav-badge"><?= $pendingCount ?></span><?php endif; ?>
    </a>
    <a href="<?= url('/reports') ?>" class="nav-item <?= nav_active('/reports') ? 'active' : '' ?>">
      <?= icon('chart') ?><span><?= e(t('nav.reports')) ?></span>
    </a>

    <div class="nav-group"><?= e(t('nav.group.catalog')) ?></div>
    <a href="<?= url('/menu') ?>" class="nav-item <?= nav_active('/menu') ? 'active' : '' ?>">
      <?= icon('box') ?><span><?= e(t('nav.menu')) ?></span>
    </a>
    <a href="<?= url('/customers') ?>" class="nav-item <?= nav_active('/customers') ? 'active' : '' ?>">
      <?= icon('users') ?><span><?= e(t('nav.customers')) ?></span>
    </a>

    <div class="nav-group"><?= e(t('nav.group.system')) ?></div>
    <?php if (\Core\Auth::is('admin')): ?>
    <a href="<?= url('/admin') ?>" class="nav-item <?= nav_active('/admin') ? 'active' : '' ?>">
      <?= icon('settings') ?><span><?= e(t('nav.admin')) ?></span>
    </a>
    <?php endif; ?>
    <a href="<?= url('/admin/guide') ?>" class="nav-item <?= nav_active('/admin/guide') ? 'active' : '' ?>">
      <?= icon('book') ?><span><?= e(t('nav.guide')) ?></span>
    </a>

    <div class="sidebar-foot">
      <div><?= e(t('app.version')) ?> · PHP/MySQL · 3-Tier</div>
      <div class="tiny"><?= e(t('app.school')) ?></div>
    </div>
  </aside>

  <div class="main">
    <header class="topbar">
      <button class="btn btn-ghost btn-icon nav-toggle" type="button" data-nav-toggle aria-label="Mở menu" aria-controls="app-sidebar" aria-expanded="false"><?= icon('menu') ?></button>
      <a class="topbar-brand" href="<?= url('/dashboard') ?>" aria-label="<?= e($storeName) ?>">
        <span class="brand-logo">POS</span>
        <span><?= e($storeName) ?></span>
      </a>
      <div class="pos-strip">
        <span class="pos-chip"><span class="dot live"></span> <?= e(t('pos.online')) ?></span>
        <span class="hide-sm"><?= e(t('pos.terminal')) ?> <b><?= e($terminalNo) ?></b></span>
        <span class="hide-sm">POS <b>#<?= e($terminalNo) ?></b></span>
        <span class="hide-sm mono" data-clock></span>
      </div>
      <div class="grow"></div>
      <a class="btn btn-ghost btn-sm lang-btn" href="<?= url('/lang/' . (current_lang() === 'vi' ? 'en' : 'vi')) ?>" title="<?= e(t('lang.switch')) ?>" aria-label="<?= e(t('lang.switch')) ?>">
        <?= icon('globe') ?> <?= current_lang() === 'vi' ? 'EN' : 'VI' ?>
      </a>
      <div class="row center-y user-box" style="gap:10px">
        <div class="right user-meta">
          <div class="strong" style="font-size:13.5px"><?= e($user['full_name'] ?? '') ?></div>
          <div class="tiny muted"><?= e(role_label((string)($user['role'] ?? ''))) ?> · <?= e(strtoupper((string)($user['username'] ?? ''))) ?></div>
        </div>
        <form method="post" action="<?= url('/logout') ?>" data-confirm="<?= e(t('auth.confirm_logout')) ?>">
          <?= csrf_field() ?>
          <button class="btn btn-ghost btn-icon" title="<?= e(t('auth.logout')) ?>" aria-label="<?= e(t('auth.logout')) ?>"><?= icon('logout') ?></button>
        </form>
      </div>
    </header>

    <main class="page">
      <?php foreach (flashes() as $f): ?>
        <div class="alert <?= e($f['type']) ?> mb-2"><?= icon($f['type'] === 'success' ? 'check' : ($f['type'] === 'error' ? 'alert' : 'info')) ?><div><?= e($f['message']) ?></div></div>
      <?php endforeach; ?>
      <?= $content ?>
    </main>
  </div>
</div>
<div class="toasts" aria-live="polite"></div>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>