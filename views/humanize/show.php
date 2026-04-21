<?php
use HumanAI\Core\App;
use HumanAI\Core\View;
/** @var array $job */
/** @var string $mode */
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h5 mb-0"><?= View::e(ucfirst($job['mode'])) ?> · Job #<?= (int) $job['id'] ?></h1>
  <a href="<?= View::e(App::url('/' . $mode)) ?>" class="btn btn-sm btn-outline-secondary">Back</a>
</div>

<div class="row g-3">
  <div class="col-md-6">
    <div class="card h-100">
      <div class="card-header">Source</div>
      <div class="card-body"><pre class="mb-0" style="white-space:pre-wrap;"><?= View::e($job['source_text']) ?></pre></div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between">
        <span>Result</span>
        <span class="small-muted">
          tone: <?= View::e($job['tone'] ?? '—') ?> · cpp: <?= (int) $job['citations_per_paragraph'] ?>
        </span>
      </div>
      <div class="card-body">
        <?php if ($job['status'] === 'failed'): ?>
          <div class="alert alert-danger"><?= View::e($job['error'] ?? 'Failed.') ?></div>
        <?php endif; ?>
        <pre class="mb-0" style="white-space:pre-wrap;"><?= View::e($job['result_text'] ?? '') ?></pre>
      </div>
    </div>
  </div>
</div>
