<?php
use HumanAI\Core\App;
use HumanAI\Core\View;
/** @var array $plan */
/** @var array $phases */
/** @var array $tasks */
/** @var array $costs */
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 mb-0"><?= View::e($plan['title']) ?>
    <span class="badge bg-secondary ms-2"><?= View::e($plan['status']) ?></span>
  </h1>
  <div>
    <a href="<?= View::e(App::url('/project-plans/' . $plan['id'] . '/edit')) ?>" class="btn btn-sm btn-outline-primary">Edit</a>
    <a href="<?= View::e(App::url('/project-plans')) ?>" class="btn btn-sm btn-outline-secondary">Back</a>
  </div>
</div>

<div class="row g-3">
  <div class="col-md-6">
    <div class="card h-100">
      <div class="card-header">Phases</div>
      <div class="table-responsive">
        <table class="table mb-0"><thead><tr><th>Phase</th><th>Start</th><th>End</th><th>Deliverables</th></tr></thead><tbody>
          <?php foreach ($phases as $r): ?>
            <tr>
              <td><?= View::e($r['phase_name'] ?? '') ?></td>
              <td class="small-muted"><?= View::e($r['phase_start'] ?? '') ?></td>
              <td class="small-muted"><?= View::e($r['phase_end'] ?? '') ?></td>
              <td class="small-muted"><?= View::e($r['phase_deliverables'] ?? '') ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$phases): ?><tr><td colspan="4" class="text-muted">No phases.</td></tr><?php endif; ?>
        </tbody></table>
      </div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card h-100">
      <div class="card-header">Tasks</div>
      <div class="table-responsive">
        <table class="table mb-0"><thead><tr><th>Task</th><th>Owner</th><th>Duration</th></tr></thead><tbody>
          <?php foreach ($tasks as $r): ?>
            <tr>
              <td><?= View::e($r['task_name'] ?? '') ?></td>
              <td class="small-muted"><?= View::e($r['task_owner'] ?? '') ?></td>
              <td class="small-muted"><?= View::e($r['task_duration'] ?? '') ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$tasks): ?><tr><td colspan="3" class="text-muted">No tasks.</td></tr><?php endif; ?>
        </tbody></table>
      </div>
    </div>
  </div>
  <div class="col-12">
    <div class="card">
      <div class="card-header d-flex justify-content-between">
        <span>Cost breakdown</span>
        <span>Total: <strong><?= View::e($plan['currency']) ?> <?= number_format((float) ($plan['total_cost'] ?? 0), 2) ?></strong></span>
      </div>
      <div class="table-responsive">
        <table class="table mb-0"><thead><tr><th>Item</th><th class="text-end">Qty</th><th class="text-end">Unit cost</th><th class="text-end">Line total</th></tr></thead><tbody>
          <?php foreach ($costs as $c): ?>
            <tr>
              <td><?= View::e($c['cost_item'] ?? '') ?></td>
              <td class="text-end"><?= View::e((string) ($c['cost_qty'] ?? '')) ?></td>
              <td class="text-end"><?= number_format((float) ($c['cost_unit_cost'] ?? 0), 2) ?></td>
              <td class="text-end"><?= number_format((float) ($c['total'] ?? 0), 2) ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$costs): ?><tr><td colspan="4" class="text-muted">No cost items.</td></tr><?php endif; ?>
        </tbody></table>
      </div>
    </div>
  </div>
</div>
