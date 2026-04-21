<?php
use HumanAI\Core\App;
use HumanAI\Core\Csrf;
use HumanAI\Core\View;
/** @var array|null $plan */
/** @var array $proposals */
$isNew = !$plan;
$action = $isNew ? App::url('/project-plans') : App::url('/project-plans/' . $plan['id'] . '/update');

$phases = $plan ? (json_decode($plan['phases_json']     ?? '[]', true) ?: []) : [];
$tasks  = $plan ? (json_decode($plan['tasks_json']      ?? '[]', true) ?: []) : [];
$costs  = $plan ? (json_decode($plan['cost_items_json'] ?? '[]', true) ?: []) : [];

// At least one row for the UI
if (!$phases) $phases = [['phase_name'=>'','phase_start'=>'','phase_end'=>'','phase_deliverables'=>'']];
if (!$tasks)  $tasks  = [['task_name'=>'','task_owner'=>'','task_duration'=>'']];
if (!$costs)  $costs  = [['cost_item'=>'','cost_qty'=>'','cost_unit_cost'=>'']];
?>
<h1 class="h4 mb-3"><?= $isNew ? 'New project plan' : 'Edit project plan' ?></h1>

<form method="post" action="<?= View::e($action) ?>" id="planForm">
  <?= Csrf::field() ?>
  <div class="row g-3 mb-3">
    <div class="col-md-5">
      <label class="form-label">Title</label>
      <input name="title" class="form-control" value="<?= View::e($plan['title'] ?? '') ?>" required>
    </div>
    <div class="col-md-4">
      <label class="form-label">Linked proposal (optional)</label>
      <select name="proposal_id" class="form-select">
        <option value="">—</option>
        <?php foreach ($proposals as $p): ?>
          <option value="<?= (int) $p['id'] ?>" <?= ($plan['proposal_id'] ?? 0) == $p['id'] ? 'selected' : '' ?>>
            <?= View::e($p['title']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2">
      <label class="form-label">Currency</label>
      <input name="currency" class="form-control" value="<?= View::e($plan['currency'] ?? 'USD') ?>">
    </div>
    <div class="col-md-1">
      <label class="form-label">Status</label>
      <select name="status" class="form-select">
        <?php foreach (['draft','active','done','cancelled'] as $s): ?>
          <option value="<?= $s ?>" <?= ($plan['status'] ?? 'draft') === $s ? 'selected' : '' ?>><?= $s ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>

  <div class="card mb-3">
    <div class="card-header d-flex justify-content-between">
      <span>Phases</span>
      <button type="button" class="btn btn-sm btn-outline-primary" data-add="phases">+ Add</button>
    </div>
    <div class="table-responsive">
      <table class="table mb-0 align-middle" data-rows="phases">
        <thead><tr>
          <th>Phase name</th><th>Start</th><th>End</th><th>Deliverables</th><th></th>
        </tr></thead>
        <tbody>
          <?php foreach ($phases as $r): ?>
            <tr>
              <td><input name="phase_name[]"         class="form-control form-control-sm" value="<?= View::e($r['phase_name'] ?? '') ?>"></td>
              <td><input name="phase_start[]"        type="date" class="form-control form-control-sm" value="<?= View::e($r['phase_start'] ?? '') ?>"></td>
              <td><input name="phase_end[]"          type="date" class="form-control form-control-sm" value="<?= View::e($r['phase_end'] ?? '') ?>"></td>
              <td><input name="phase_deliverables[]" class="form-control form-control-sm" value="<?= View::e($r['phase_deliverables'] ?? '') ?>"></td>
              <td><button type="button" class="btn btn-sm btn-outline-danger" data-remove>×</button></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card mb-3">
    <div class="card-header d-flex justify-content-between">
      <span>Tasks (WBS)</span>
      <button type="button" class="btn btn-sm btn-outline-primary" data-add="tasks">+ Add</button>
    </div>
    <div class="table-responsive">
      <table class="table mb-0 align-middle" data-rows="tasks">
        <thead><tr>
          <th>Task</th><th>Owner</th><th>Duration</th><th></th>
        </tr></thead>
        <tbody>
          <?php foreach ($tasks as $r): ?>
            <tr>
              <td><input name="task_name[]"     class="form-control form-control-sm" value="<?= View::e($r['task_name']     ?? '') ?>"></td>
              <td><input name="task_owner[]"    class="form-control form-control-sm" value="<?= View::e($r['task_owner']    ?? '') ?>"></td>
              <td><input name="task_duration[]" class="form-control form-control-sm" value="<?= View::e($r['task_duration'] ?? '') ?>" placeholder="e.g. 5 days"></td>
              <td><button type="button" class="btn btn-sm btn-outline-danger" data-remove>×</button></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card mb-3">
    <div class="card-header d-flex justify-content-between">
      <span>Cost items</span>
      <button type="button" class="btn btn-sm btn-outline-primary" data-add="costs">+ Add</button>
    </div>
    <div class="table-responsive">
      <table class="table mb-0 align-middle" data-rows="costs">
        <thead><tr>
          <th>Item</th><th>Qty</th><th>Unit cost</th><th>Line total</th><th></th>
        </tr></thead>
        <tbody>
          <?php foreach ($costs as $r): $total = ((float)($r['cost_qty'] ?? 0)) * ((float)($r['cost_unit_cost'] ?? 0)); ?>
            <tr>
              <td><input name="cost_item[]"      class="form-control form-control-sm" value="<?= View::e($r['cost_item']      ?? '') ?>"></td>
              <td><input name="cost_qty[]"       type="number" step="0.01" class="form-control form-control-sm js-qty"  value="<?= View::e((string) ($r['cost_qty']       ?? '')) ?>"></td>
              <td><input name="cost_unit_cost[]" type="number" step="0.01" class="form-control form-control-sm js-unit" value="<?= View::e((string) ($r['cost_unit_cost'] ?? '')) ?>"></td>
              <td class="js-line"><?= number_format($total, 2) ?></td>
              <td><button type="button" class="btn btn-sm btn-outline-danger" data-remove>×</button></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr><th colspan="3" class="text-end">Total</th><th id="grandTotal">0.00</th><th></th></tr>
        </tfoot>
      </table>
    </div>
  </div>

  <button class="btn btn-primary"><?= $isNew ? 'Create plan' : 'Save changes' ?></button>
  <a href="<?= View::e(App::url('/project-plans')) ?>" class="btn btn-outline-secondary">Back</a>
</form>

<script>
(function() {
  const cloneLastRow = (table) => {
    const body = table.querySelector('tbody');
    const last = body.querySelector('tr:last-child');
    const clone = last.cloneNode(true);
    clone.querySelectorAll('input').forEach(i => i.value = '');
    const line = clone.querySelector('.js-line'); if (line) line.textContent = '0.00';
    body.appendChild(clone);
  };
  document.querySelectorAll('[data-add]').forEach(btn => {
    btn.addEventListener('click', () => {
      const key = btn.getAttribute('data-add');
      cloneLastRow(document.querySelector(`[data-rows="${key}"]`));
    });
  });
  document.addEventListener('click', e => {
    if (e.target.matches('[data-remove]')) {
      const tr = e.target.closest('tr');
      const tbody = tr.parentElement;
      if (tbody.children.length > 1) tr.remove();
      else tr.querySelectorAll('input').forEach(i => i.value = '');
      recalc();
    }
  });
  const recalc = () => {
    let total = 0;
    document.querySelectorAll('[data-rows="costs"] tbody tr').forEach(tr => {
      const qty  = parseFloat(tr.querySelector('.js-qty')?.value  || 0) || 0;
      const unit = parseFloat(tr.querySelector('.js-unit')?.value || 0) || 0;
      const line = qty * unit;
      const cell = tr.querySelector('.js-line'); if (cell) cell.textContent = line.toFixed(2);
      total += line;
    });
    const gt = document.getElementById('grandTotal'); if (gt) gt.textContent = total.toFixed(2);
  };
  document.addEventListener('input', e => {
    if (e.target.classList.contains('js-qty') || e.target.classList.contains('js-unit')) recalc();
  });
  recalc();
})();
</script>
