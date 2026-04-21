<?php
use HumanAI\Core\App;
use HumanAI\Core\View;
/** @var array $doc */
/** @var array $structure */
/** @var array $headings */
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 mb-0"><?= View::e($doc['title']) ?></h1>
  <a href="<?= View::e(App::url('/templates')) ?>" class="btn btn-sm btn-outline-secondary">Back</a>
</div>

<div class="row g-3">
  <div class="col-md-5">
    <div class="card">
      <div class="card-header">Outline (<?= count($headings) ?> heading<?= count($headings) === 1 ? '' : 's' ?>)</div>
      <ul class="list-group list-group-flush">
        <?php foreach ($headings as $h): ?>
          <li class="list-group-item" style="padding-left: <?= 12 + (int) $h['level'] * 14 ?>px;">
            <span class="badge bg-secondary me-2">H<?= (int) $h['level'] ?></span>
            <?= View::e($h['text']) ?>
          </li>
        <?php endforeach; ?>
        <?php if (!$headings): ?>
          <li class="list-group-item text-muted">No headings detected.</li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
  <div class="col-md-7">
    <div class="card">
      <div class="card-header">Full paragraphs (<?= count($structure['paragraphs'] ?? []) ?>)</div>
      <div class="card-body" style="max-height:60vh; overflow:auto;">
        <?php foreach (($structure['paragraphs'] ?? []) as $p): ?>
          <p class="mb-2">
            <?php if ($p['level'] !== null): ?>
              <span class="badge bg-dark">H<?= (int) $p['level'] ?></span>
            <?php elseif ($p['style']): ?>
              <span class="badge bg-light text-dark border"><?= View::e($p['style']) ?></span>
            <?php endif; ?>
            <?= View::e($p['text']) ?>
          </p>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
