<?php
use HumanAI\Core\App;
use HumanAI\Core\Csrf;
use HumanAI\Core\View;
/** @var array $proposals */
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 mb-0">Proposals</h1>
  <a href="<?= View::e(App::url('/proposals/create')) ?>" class="btn btn-primary btn-sm">+ New proposal</a>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table mb-0 align-middle">
      <thead><tr><th>Title</th><th>Budget</th><th>Updated</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
        <?php if (!$proposals): ?>
          <tr><td colspan="4" class="text-center text-muted py-4">No proposals yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($proposals as $p): ?>
          <tr>
            <td><?= View::e($p['title']) ?></td>
            <td><?= $p['budget'] !== null ? number_format((float) $p['budget'], 2) : '—' ?></td>
            <td class="small-muted"><?= View::e($p['created_at']) ?></td>
            <td class="text-end">
              <a href="<?= View::e(App::url('/proposals/' . $p['id'])) ?>" class="btn btn-sm btn-outline-primary">Open</a>
              <a href="<?= View::e(App::url('/proposals/' . $p['id'] . '/edit')) ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
              <form method="post" action="<?= View::e(App::url('/proposals/' . $p['id'] . '/delete')) ?>"
                    class="d-inline" onsubmit="return confirm('Delete proposal?');">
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
