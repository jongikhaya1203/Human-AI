<?php
use HumanAI\Core\App;
use HumanAI\Core\Csrf;
use HumanAI\Core\View;
/** @var array $user */
/** @var array $rows */
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 mb-0"><?= View::e($user['name']) ?> <span class="small-muted">· <?= View::e($user['email']) ?></span></h1>
  <a href="<?= View::e(App::url('/admin/users')) ?>" class="btn btn-sm btn-outline-secondary">Back</a>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card h-100"><div class="card-body">
      <div class="small-muted">Role</div>
      <div class="h5 mb-0"><?= View::e($user['role']) ?></div>
    </div></div>
  </div>
  <div class="col-md-4">
    <div class="card h-100"><div class="card-body d-flex justify-content-between align-items-center">
      <div>
        <div class="small-muted">Active</div>
        <div class="h5 mb-0"><?= ((int) $user['is_active'] === 1) ? 'Yes' : 'No' ?></div>
      </div>
      <form method="post" action="<?= View::e(App::url('/admin/users/' . $user['id'] . '/toggle')) ?>">
        <?= Csrf::field() ?>
        <button class="btn btn-sm btn-outline-dark">Toggle</button>
      </form>
    </div></div>
  </div>
  <div class="col-md-4">
    <div class="card h-100"><div class="card-body">
      <div class="small-muted">Joined</div>
      <div class="h6 mb-0"><?= View::e($user['created_at']) ?></div>
    </div></div>
  </div>
</div>

<div class="card">
  <div class="card-header">Module licenses</div>
  <form method="post" action="<?= View::e(App::url('/admin/users/' . $user['id'] . '/licenses')) ?>">
    <?= Csrf::field() ?>
    <div class="table-responsive">
      <table class="table mb-0 align-middle">
        <thead><tr>
          <th style="width:60px"></th>
          <th>Module</th><th>Code</th><th>Module active</th><th>Current license</th><th>Expires</th>
        </tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td class="text-center">
                <input class="form-check-input" type="checkbox" name="modules[]"
                       value="<?= (int) $r['module_id'] ?>"
                       <?= $r['license_id'] && $r['status'] === 'active' ? 'checked' : '' ?>>
              </td>
              <td><?= View::e($r['name']) ?></td>
              <td><span class="kbd"><?= View::e($r['code']) ?></span></td>
              <td>
                <?php if ((int) $r['is_active'] === 1): ?>
                  <span class="badge badge-soft-success">yes</span>
                <?php else: ?>
                  <span class="badge badge-soft-danger">no</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if (!$r['license_id']): ?>
                  <span class="small-muted">—</span>
                <?php else: ?>
                  <span class="badge badge-soft-success"><?= View::e($r['status']) ?></span>
                <?php endif; ?>
              </td>
              <td class="small-muted"><?= View::e($r['expires_at'] ?? '—') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="card-body">
      <button class="btn btn-primary">Save licenses</button>
      <span class="small-muted ms-2">Check/uncheck then save. Unchecking revokes the user-scoped license.</span>
    </div>
  </form>
</div>
