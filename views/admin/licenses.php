<?php
use HumanAI\Core\App;
use HumanAI\Core\Csrf;
use HumanAI\Core\View;
/** @var array $licenses */
/** @var array $modules */
/** @var array $users */
/** @var array $tenants */
?>
<h1 class="h4 mb-3">Admin · Licenses</h1>

<div class="card mb-4">
  <div class="card-header">Grant license</div>
  <div class="card-body">
    <form method="post" action="<?= View::e(App::url('/admin/licenses')) ?>" class="row g-2 align-items-end">
      <?= Csrf::field() ?>
      <div class="col-md-3">
        <label class="form-label small-muted">Module</label>
        <select name="module_id" class="form-select" required>
          <option value="">— Module —</option>
          <?php foreach ($modules as $m): ?>
            <option value="<?= (int) $m['id'] ?>"><?= View::e($m['name']) ?> (<?= View::e($m['code']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label small-muted">User (optional)</label>
        <select name="user_id" class="form-select">
          <option value="">—</option>
          <?php foreach ($users as $u): ?>
            <option value="<?= (int) $u['id'] ?>"><?= View::e($u['email']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small-muted">Tenant (optional)</label>
        <select name="tenant_id" class="form-select">
          <option value="">—</option>
          <?php foreach ($tenants as $t): ?>
            <option value="<?= (int) $t['id'] ?>"><?= View::e($t['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small-muted">Status</label>
        <select name="status" class="form-select">
          <option value="active">active</option>
          <option value="suspended">suspended</option>
          <option value="expired">expired</option>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small-muted">Expires (optional)</label>
        <input name="expires_at" type="datetime-local" class="form-control">
      </div>
      <div class="col-12">
        <button class="btn btn-primary">Grant</button>
        <span class="small-muted ms-2">Tip: set user OR tenant (not both) to scope the license.</span>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table mb-0 align-middle">
      <thead><tr>
        <th>Module</th><th>User</th><th>Tenant</th>
        <th>Edit</th>
        <th class="text-end" style="width:140px">Actions</th>
      </tr></thead>
      <tbody>
        <?php foreach ($licenses as $l): ?>
          <tr>
            <td>
              <strong><?= View::e($l['module_name']) ?></strong>
              <div class="small-muted"><?= View::e($l['module_code']) ?></div>
            </td>
            <td><?= View::e($l['user_email'] ?? '—') ?></td>
            <td><?= View::e($l['tenant_name'] ?? '—') ?></td>
            <td>
              <form method="post" action="<?= View::e(App::url('/admin/licenses/' . $l['id'] . '/update')) ?>" class="row g-1 align-items-center">
                <?= Csrf::field() ?>
                <div class="col-auto">
                  <select name="status" class="form-select form-select-sm">
                    <?php foreach (['active','suspended','expired'] as $s): ?>
                      <option value="<?= $s ?>" <?= $l['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-auto">
                  <input name="expires_at" type="datetime-local" class="form-control form-control-sm"
                         value="<?= View::e($l['expires_at'] ? date('Y-m-d\TH:i', strtotime($l['expires_at'])) : '') ?>">
                </div>
                <div class="col-auto">
                  <button class="btn btn-sm btn-outline-primary">Save</button>
                </div>
              </form>
            </td>
            <td class="text-end">
              <form method="post" action="<?= View::e(App::url('/admin/licenses/' . $l['id'] . '/delete')) ?>"
                    class="d-inline" onsubmit="return confirm('Revoke this license?');">
                <?= Csrf::field() ?>
                <button class="btn btn-sm btn-outline-danger">Revoke</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
