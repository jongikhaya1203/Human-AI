<?php
use HumanAI\Core\App;
use HumanAI\Core\View;
/** @var array $review */
/** @var array $citations */
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h5 mb-0">Literature Review · <?= View::e($review['topic']) ?></h1>
  <a href="<?= View::e(App::url('/literature-reviews')) ?>" class="btn btn-sm btn-outline-secondary">Back</a>
</div>

<?php if ($review['status'] === 'failed'): ?>
  <div class="alert alert-danger"><?= View::e($review['error'] ?? 'Failed') ?></div>
<?php elseif ($review['status'] !== 'done'): ?>
  <div class="alert alert-warning">Status: <?= View::e($review['status']) ?></div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header">Review</div>
      <div class="card-body">
        <pre style="white-space:pre-wrap;" class="mb-0"><?= View::e((string) $review['content_md']) ?></pre>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header">Sources (<?= count($citations) ?>)</div>
      <ol class="list-group list-group-numbered list-group-flush">
        <?php foreach ($citations as $c): ?>
          <li class="list-group-item">
            <div class="fw-semibold"><?= View::e($c['title'] ?? '') ?></div>
            <div class="small-muted"><?= View::e($c['authors'] ?? '') ?></div>
            <div class="small-muted">
              <?= View::e((string) ($c['year'] ?? '—')) ?>
              <?php if (!empty($c['doi'])): ?>· <a target="_blank" href="https://doi.org/<?= View::e($c['doi']) ?>"><?= View::e($c['doi']) ?></a><?php endif; ?>
              · <span class="badge bg-secondary"><?= View::e($c['source_api'] ?? '') ?></span>
            </div>
          </li>
        <?php endforeach; ?>
      </ol>
    </div>
  </div>
</div>
