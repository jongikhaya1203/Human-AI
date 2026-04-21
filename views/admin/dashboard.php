<?php
use HumanAI\Core\App;
use HumanAI\Core\View;
/** @var array $stats */
/** @var array $recent */
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 mb-0">cPanel · Admin Dashboard</h1>
  <div class="btn-group">
    <a class="btn btn-outline-dark btn-sm" href="<?= View::e(App::url('/admin/modules')) ?>">Modules</a>
    <a class="btn btn-outline-dark btn-sm" href="<?= View::e(App::url('/admin/licenses')) ?>">Licenses</a>
    <a class="btn btn-outline-dark btn-sm" href="<?= View::e(App::url('/admin/users')) ?>">Users</a>
  </div>
</div>

<div class="row g-3 mb-4">
  <?php foreach ([
    'Users'             => $stats['users'],
    'Active modules'    => $stats['modules'],
    'Active licenses'   => $stats['licenses'],
    'Tenants'           => $stats['tenants'],
  ] as $label => $value): ?>
    <div class="col-6 col-md-3">
      <div class="card h-100"><div class="card-body">
        <div class="small-muted"><?= View::e($label) ?></div>
        <div class="h3 mb-0"><?= View::e((string) $value) ?></div>
      </div></div>
    </div>
  <?php endforeach; ?>
</div>

<div class="card">
  <div class="card-header">Recent users</div>
  <div class="table-responsive">
    <table class="table mb-0">
      <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Joined</th></tr></thead>
      <tbody>
        <?php foreach ($recent as $u): ?>
          <tr>
            <td><?= View::e($u['name']) ?></td>
            <td><?= View::e($u['email']) ?></td>
            <td><span class="badge bg-secondary"><?= View::e($u['role']) ?></span></td>
            <td class="small-muted"><?= View::e($u['created_at']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
