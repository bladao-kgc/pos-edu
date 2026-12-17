<?php /** errors/404.php */ ?>
<div class="card" style="max-width:560px;margin:48px auto">
  <div class="card-body center">
    <div style="font-size:44px;font-weight:800;color:var(--blue)">404</div>
    <h2 class="mt-1"><?= e(t('errors.404')) ?></h2>
    <p class="muted mt-1"><?= e(t('errors.404_desc')) ?></p>
    <a class="btn btn-primary mt-2" href="<?= url('/dashboard') ?>"><?= e(t('errors.back_home')) ?></a>
  </div>
</div>