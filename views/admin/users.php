<?php
use HumanAI\Core\App;
use HumanAI\Core\View;
/** @var array $users */
?>
<h1 class="h4 mb-3">Admin · Users</h1>
<div class="card">
  <div class="table-responsive">
    <table class="table mb-0 align-middle">
      <thead><tr>
        <th>Name</th><th>Email</th><th>Role</th><th>Tenant</th>
        <th>Active</th><th>Active licenses</th><th></th>
      </tr></thead>
      <tbody>
        <?php foreach ($users as $u): ?>
          <tr>
            <td><?= View::e($u['name']) ?></td>
            <td><?= View::e($u['email']) ?></td>
            <td><span class="badge bg-secondary"><?= View::e($u['role']) ?></span></td>
            <td><?= View::e($u['tenant_name'] ?? '—') ?></td>
            <td>
              <?php if ((int) $u['is_active'] === 1): ?>
                <span class="badge badge-soft-success">yes</span>
              <?php else: ?>
                <span class="badge badge-soft-danger">no</span>
              <?php endif; ?>
            </td>
            <td><?= (int) $u['active_licenses'] ?></td>
            <td class="text-end">
              <a href="<?= View::e(App::url('/admin/users/' . $u['id'])) ?>" class="btn btn-sm btn-outline-primary">Manage</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
