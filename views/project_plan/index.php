<?php
use HumanAI\Core\App;
use HumanAI\Core\Csrf;
use HumanAI\Core\View;
/** @var array $plans */
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 mb-0">Project plans</h1>
  <a href="<?= View::e(App::url('/project-plans/create')) ?>" class="btn btn-primary btn-sm">+ New plan</a>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table mb-0 align-middle">
      <thead><tr><th>Title</th><th>Status</th><th>Total cost</th><th>Created</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
        <?php if (!$plans): ?>
          <tr><td colspan="5" class="text-center text-muted py-4">No project plans yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($plans as $p): ?>
          <tr>
            <td><?= View::e($p['title']) ?></td>
            <td><span class="badge bg-secondary"><?= View::e($p['status']) ?></span></td>
            <td><?= View::e($p['currency']) ?> <?= number_format((float) ($p['total_cost'] ?? 0), 2) ?></td>
            <td class="small-muted"><?= View::e($p['created_at']) ?></td>
            <td class="text-end">
              <a href="<?= View::e(App::url('/project-plans/' . $p['id'])) ?>" class="btn btn-sm btn-outline-primary">Open</a>
              <a href="<?= View::e(App::url('/project-plans/' . $p['id'] . '/edit')) ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
              <form method="post" action="<?= View::e(App::url('/project-plans/' . $p['id'] . '/delete')) ?>"
                    class="d-inline" onsubmit="return confirm('Delete plan?');">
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
