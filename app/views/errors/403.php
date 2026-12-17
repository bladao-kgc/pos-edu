<?php /** errors/403.php */ ?>
<div class="card" style="max-width:560px;margin:48px auto">
  <div class="card-body center">
    <div style="font-size:44px;font-weight:800;color:var(--red)">403</div>
    <h2 class="mt-1"><?= e($title ?? 'Không có quyền') ?></h2>
    <p class="muted mt-1"><?= e(t('errors.403')) ?></p>
    <a class="btn btn-primary mt-2" href="<?= url('/dashboard') ?>"><?= e(t('errors.back_home')) ?></a>
  </div>
</div>