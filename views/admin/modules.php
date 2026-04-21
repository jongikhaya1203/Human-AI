<?php
use HumanAI\Core\App;
use HumanAI\Core\Csrf;
use HumanAI\Core\View;
/** @var array $modules */
?>
<h1 class="h4 mb-3">Admin · Modules</h1>

<div class="card mb-4">
  <div class="card-header">Create module</div>
  <div class="card-body">
    <form method="post" action="<?= View::e(App::url('/admin/modules')) ?>" class="row g-2">
      <?= Csrf::field() ?>
      <div class="col-md-3">
        <input name="code" class="form-control" placeholder="code (e.g. tone_coach)" required>
      </div>
      <div class="col-md-3">
        <input name="name" class="form-control" placeholder="Display name" required>
      </div>
      <div class="col-md-5">
        <input name="description" class="form-control" placeholder="Short description">
      </div>
      <div class="col-md-1 d-grid">
        <button class="btn btn-primary">Add</button>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table mb-0 align-middle">
      <thead>
        <tr>
          <th style="width:140px">Code</th>
          <th>Name &amp; description</th>
          <th style="width:90px">Active</th>
          <th class="text-end" style="width:220px">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($modules as $m): ?>
          <tr>
            <td><span class="kbd"><?= View::e($m['code']) ?></span></td>
            <td>
              <form method="post" action="<?= View::e(App::url('/admin/modules/' . $m['id'] . '/update')) ?>" class="row g-2">
                <?= Csrf::field() ?>
                <div class="col-md-4">
                  <input name="name" class="form-control form-control-sm" value="<?= View::e($m['name']) ?>" required>
                </div>
                <div class="col-md-7">
                  <input name="description" class="form-control form-control-sm" value="<?= View::e($m['description'] ?? '') ?>">
                </div>
                <div class="col-md-1 d-grid">
                  <button class="btn btn-sm btn-outline-primary">Save</button>
                </div>
              </form>
            </td>
            <td>
              <?php if ((int) $m['is_active'] === 1): ?>
                <span class="badge badge-soft-success">on</span>
              <?php else: ?>
                <span class="badge badge-soft-danger">off</span>
              <?php endif; ?>
            </td>
            <td class="text-end">
              <form method="post" action="<?= View::e(App::url('/admin/modules/' . $m['id'] . '/toggle')) ?>" class="d-inline">
                <?= Csrf::field() ?>
                <button class="btn btn-sm btn-outline-secondary">Toggle</button>
              </form>
              <form method="post" action="<?= View::e(App::url('/admin/modules/' . $m['id'] . '/delete')) ?>"
                    class="d-inline" onsubmit="return confirm('Delete module and all its licenses?');">
                <?= Csrf::field() ?>
                <button class="btn btn-sm btn-outline-danger">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
