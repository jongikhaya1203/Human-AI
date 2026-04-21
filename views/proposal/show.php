<?php
use HumanAI\Core\App;
use HumanAI\Core\View;
/** @var array $proposal */
$section = function (string $label, ?string $body): void {
    if (!$body) return;
    echo '<h5 class="mt-4">' . View::e($label) . '</h5><p style="white-space:pre-wrap;">' . View::e($body) . '</p>';
};
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 mb-0"><?= View::e($proposal['title']) ?></h1>
  <div>
    <a href="<?= View::e(App::url('/proposals/' . $proposal['id'] . '/edit')) ?>" class="btn btn-sm btn-outline-primary">Edit</a>
    <a href="<?= View::e(App::url('/proposals')) ?>" class="btn btn-sm btn-outline-secondary">Back</a>
  </div>
</div>

<div class="card"><div class="card-body">
  <?php $section('Problem statement', $proposal['problem_statement']); ?>
  <?php $section('Objectives',         $proposal['objectives']); ?>
  <?php $section('Methodology',        $proposal['methodology']); ?>
  <?php $section('Scope',              $proposal['scope']); ?>
  <?php $section('Timeline',           $proposal['timeline']); ?>
  <?php if ($proposal['budget'] !== null): ?>
    <h5 class="mt-4">Budget</h5>
    <p><?= number_format((float) $proposal['budget'], 2) ?></p>
  <?php endif; ?>
  <?php if (!empty($proposal['content_md'])): ?>
    <h5 class="mt-4">Full content</h5>
    <pre style="white-space:pre-wrap;"><?= View::e($proposal['content_md']) ?></pre>
  <?php endif; ?>
</div></div>
