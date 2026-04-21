<?php
use HumanAI\Core\App;
use HumanAI\Core\View;

/** @var array $modules */
/** @var bool $isAdmin */

$routeFor = [
    'humanize'     => '/humanize',
    'dehumanize'   => '/dehumanize',
    'citations'    => '/citations',
    'template'     => '/templates',
    'plagiarism'   => '/plagiarism',
    'proposal'     => '/proposals',
    'project_plan' => '/project-plans',
    'literature_review' => '/literature-reviews',
    'longform_write'    => '/manuscripts',
];
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h2 class="h4 mb-0">Your modules</h2>
  <?php if ($isAdmin): ?>
    <a href="<?= View::e(App::url('/admin')) ?>" class="btn btn-sm btn-outline-dark">Open Admin cPanel</a>
  <?php endif; ?>
</div>

<?php if (!$modules): ?>
  <div class="alert alert-info">No modules are configured yet.</div>
<?php else: ?>
  <div class="row g-3">
    <?php foreach ($modules as $m): ?>
      <?php
        $active  = ($m['status'] ?? null) === 'active';
        $expired = !empty($m['expires_at']) && strtotime($m['expires_at']) < time();
        $route   = $routeFor[$m['code']] ?? null;
        $canOpen = ($isAdmin || ($active && !$expired)) && $route !== null;
      ?>
      <div class="col-md-6 col-lg-4">
        <div class="card module-card h-100">
          <div class="card-body d-flex flex-column">
            <div class="d-flex justify-content-between align-items-start mb-2">
              <h5 class="card-title mb-0"><?= View::e($m['name']) ?></h5>
              <?php if ($isAdmin): ?>
                <span class="badge badge-soft-success">admin</span>
              <?php elseif ($active && !$expired): ?>
                <span class="badge badge-soft-success">licensed</span>
              <?php elseif ($expired): ?>
                <span class="badge badge-soft-warning">expired</span>
              <?php else: ?>
                <span class="badge badge-soft-danger">locked</span>
              <?php endif; ?>
            </div>
            <p class="small-muted mb-3 flex-grow-1"><?= View::e($m['description'] ?? '') ?></p>
            <?php if ($canOpen): ?>
              <a href="<?= View::e(App::url($route)) ?>" class="btn btn-sm btn-primary">Open</a>
            <?php else: ?>
              <button class="btn btn-sm btn-outline-secondary" disabled>
                <?= $route === null ? 'No handler' : 'No license' ?>
              </button>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
