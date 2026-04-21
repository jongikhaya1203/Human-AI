<?php
use HumanAI\Core\App;
use HumanAI\Core\Csrf;
use HumanAI\Core\View;
?>
<div class="row justify-content-center">
  <div class="col-md-5">
    <div class="card shadow-sm">
      <div class="card-body">
        <h1 class="h4 mb-3">Create account</h1>
        <form method="post" action="<?= View::e(App::url('/register')) ?>">
          <?= Csrf::field() ?>
          <div class="mb-3">
            <label class="form-label">Name</label>
            <input name="name" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input name="email" type="email" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Password <span class="small-muted">(8+ chars)</span></label>
            <input name="password" type="password" class="form-control" required minlength="8">
          </div>
          <button class="btn btn-primary w-100">Create account</button>
        </form>
      </div>
    </div>
  </div>
</div>
