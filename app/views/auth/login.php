<?php
// app/views/auth/login.php — trang đăng nhập (layout riêng, không có sidebar)
require_once __DIR__ . '/../partials/icons.php';
$lang = current_lang();
$demoAccounts = [
    ['username' => 'admin', 'role' => 'admin', 'color' => '#d92d20'],
    ['username' => 'manager', 'role' => 'manager', 'color' => '#f5b301'],
    ['username' => 'cashier', 'role' => 'cashier', 'color' => '#0a84ff'],
];
$storeName = (string)env_get('APP_STORE_NAME', 'KGC POS LAB');
?>
<!doctype html>
<html lang="<?= e($lang) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e(t('auth.title')) ?> · POS EDU</title>
<meta name="theme-color" content="#0A84FF">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="POS EDU">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/pos.css') ?>">
<link rel="icon" type="image/png" sizes="32x32" href="<?= asset('img/brand/favicon-32.png') ?>">
<link rel="icon" type="image/png" sizes="16x16" href="<?= asset('img/brand/favicon-16.png') ?>">
<link rel="apple-touch-icon" sizes="180x180" href="<?= asset('img/brand/apple-touch-icon.png') ?>">
<link rel="manifest" href="<?= asset('manifest.webmanifest') ?>">
</head>
<body>
<div class="auth-wrap">
  <section class="auth-brand">
    <div>
      <div class="auth-brand-row">
        <img class="auth-brand-banner" src="<?= asset('img/brand/pos-edu-horizontal.png') ?>" alt="POS EDU — Hệ thống POS - Bill nhà hàng khách sạn" width="480" height="107">
        <div class="auth-brand-store"><?= e($storeName) ?> · <?= e(t('app.school')) ?></div>
      </div>
      <h1><?= e(t('auth.hero_title')) ?></h1>
      <p class="mt-2"><?= e(t('auth.hero_desc')) ?></p>
      <div class="auth-features">
        <div class="auth-feature"><span class="ic"><?= icon('receipt') ?></span><span><?= e(t('auth.feature_1')) ?></span></div>
        <div class="auth-feature"><span class="ic"><?= icon('users') ?></span><span><?= e(t('auth.feature_2')) ?></span></div>
        <div class="auth-feature"><span class="ic"><?= icon('lock') ?></span><span><?= e(t('auth.feature_3')) ?></span></div>
      </div>
    </div>
    <div class="tiny auth-credit">
      POS EDU · <?= e($storeName) ?> · <?= e(t('app.school')) ?> · PHP 8 / MySQL · Nginx (aaPanel)
    </div>
  </section>

  <section class="auth-panel">
    <div class="auth-card">
      <div class="auth-mobile-brand">
        <img src="<?= asset('img/brand/pos-edu-mobile.png') ?>" alt="POS EDU" width="160" height="42">
        <div class="auth-mobile-store"><?= e($storeName) ?> · <?= e(t('app.school')) ?></div>
      </div>
      <div class="row between center-y mb-1">
        <h1 style="font-size:22px"><?= e(t('auth.title')) ?></h1>
        <a class="btn btn-ghost btn-sm" href="<?= url('/lang/' . ($lang === 'vi' ? 'en' : 'vi')) ?>"><?= icon('globe') ?> <?= $lang === 'vi' ? 'EN' : 'VI' ?></a>
      </div>
      <p class="desc"><?= e(t('auth.subtitle')) ?></p>

      <?php foreach (flashes() as $f): ?>
        <div class="alert <?= e($f['type']) ?> mb-2"><?= icon($f['type'] === 'success' ? 'check' : ($f['type'] === 'error' ? 'alert' : 'info')) ?><div><?= e($f['message']) ?></div></div>
      <?php endforeach; ?>

      <form method="post" action="<?= url('/login') ?>" class="stack" data-once>
        <?= csrf_field() ?>
        <div class="field">
          <label for="username"><?= e(t('auth.username')) ?></label>
          <input class="input" id="username" name="username" value="<?= e(old('username')) ?>" autocomplete="username" required autofocus>
        </div>
        <div class="field">
          <label for="password"><?= e(t('auth.password')) ?></label>
          <div style="position:relative">
            <input class="input" id="password" name="password" type="password" autocomplete="current-password" required style="padding-right:48px">
            <button type="button" class="btn btn-ghost btn-icon" style="position:absolute;right:2px;top:2px;min-height:40px" onclick="var p=document.getElementById('password');p.type=p.type==='password'?'text':'password'"><?= icon('search') ?></button>
          </div>
        </div>
        <button class="btn btn-primary btn-lg btn-block" type="submit"><?= e(t('auth.login')) ?></button>
      </form>

      <div class="demo-accounts">
        <div class="tiny muted strong" style="margin-top:8px"><?= e(t('auth.demo_accounts')) ?> — <?= e(t('auth.demo_hint')) ?></div>
        <?php foreach ($demoAccounts as $acc): ?>
          <button type="button" class="demo-account" onclick="document.getElementById('username').value='<?= e($acc['username']) ?>';document.getElementById('password').value='Abc@12345';document.getElementById('password').focus();">
            <span class="role-dot" style="background:<?= e($acc['color']) ?>"></span>
            <span class="grow"><b class="mono"><?= e($acc['username']) ?></b> · <?= e(role_label($acc['role'])) ?></span>
            <span class="tiny muted mono">Abc@12345</span>
          </button>
        <?php endforeach; ?>
      </div>

      <p class="tiny muted mt-3"><?= e(t('app.demo_banner')) ?></p>
    </div>
  </section>
</div>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>