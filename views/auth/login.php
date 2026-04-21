<?php
use HumanAI\Core\App;
use HumanAI\Core\Csrf;
use HumanAI\Core\View;
?>
<div class="row justify-content-center">
  <div class="col-md-5">
    <div class="card shadow-sm">
      <div class="card-body">
        <h1 class="h4 mb-3">Sign in</h1>
        <form method="post" action="<?= View::e(App::url('/login')) ?>">
          <?= Csrf::field() ?>
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input name="email" type="email" class="form-control" required autofocus>
          </div>
          <div class="mb-3">
            <label class="form-label">Password</label>
            <input name="password" type="password" class="form-control" required>
          </div>
          <button class="btn btn-primary w-100">Sign in</button>
        </form>
        <hr>
        <p class="small-muted mb-0">
          Default admin: <span class="kbd">admin@example.com</span> / <span class="kbd">Admin@123</span>
          (change immediately after install)
        </p>
      </div>
    </div>
  </div>
</div>
