<?php
/** layouts/doc.php — khung in chứng từ A4, ẩn sidebar/header khi in */
$storeName = (string)env_get('APP_STORE_NAME', 'KGC POS LAB');
$storeAddr = (string)env_get('APP_STORE_ADDRESS', 'Số 1, Đường Trần Hưng Đạo, TP. Rạch Giá, An Giang');
$storePhone = (string)env_get('APP_STORE_PHONE', '0297 3862 586');
$taxId = (string)env_get('APP_STORE_TAXID', '0312345678');
?>
<!doctype html>
<html lang="<?= e(current_lang()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($title ?? 'Chứng từ') ?> · <?= e($storeName) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/pos.css') ?>">
<link rel="icon" type="image/png" sizes="32x32" href="<?= asset('img/brand/favicon-32.png') ?>">
<link rel="icon" type="image/png" sizes="16x16" href="<?= asset('img/brand/favicon-16.png') ?>">
<link rel="apple-touch-icon" sizes="180x180" href="<?= asset('img/brand/apple-touch-icon.png') ?>">
<style>body{background:#eef1f5}</style>
</head>
<body>
<div style="padding-top:18px">
  <div class="print-toolbar no-print">
    <a class="btn" href="javascript:history.back()"><?= icon('back') ?> Quay lại</a>
    <button class="btn btn-primary" onclick="window.print()"><?= icon('print') ?> In chứng từ (Ctrl+P)</button>
    <a class="btn" href="<?= url('/dashboard') ?>"><?= icon('home') ?> Tổng quan</a>
  </div>
  <?= $content ?>
  <div style="text-align:center;padding:12px 0 28px" class="no-print tiny muted">
    <?= e($storeName) ?> · <?= e($storeAddr) ?> · ĐT <?= e($storePhone) ?> · MST <?= e($taxId) ?>
  </div>
</div>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>