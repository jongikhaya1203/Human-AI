<?php
use HumanAI\Core\App;
use HumanAI\Core\Csrf;
use HumanAI\Core\View;
/** @var array|null $proposal */
$isNew = !$proposal;
$action = $isNew ? App::url('/proposals') : App::url('/proposals/' . $proposal['id'] . '/update');
$v = fn (string $k, $d = '') => View::e((string) ($proposal[$k] ?? $d));
?>
<h1 class="h4 mb-3"><?= $isNew ? 'New proposal' : 'Edit proposal' ?></h1>

<form method="post" action="<?= View::e($action) ?>">
  <?= Csrf::field() ?>
  <div class="row g-3">
    <div class="col-md-8">
      <div class="mb-3">
        <label class="form-label">Title</label>
        <input name="title" class="form-control" value="<?= $v('title') ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Problem statement</label>
        <textarea name="problem_statement" rows="4" class="form-control"><?= $v('problem_statement') ?></textarea>
      </div>
      <div class="mb-3">
        <label class="form-label">Objectives</label>
        <textarea name="objectives" rows="4" class="form-control" placeholder="One per line"><?= $v('objectives') ?></textarea>
      </div>
      <div class="mb-3">
        <label class="form-label">Methodology</label>
        <textarea name="methodology" rows="5" class="form-control"><?= $v('methodology') ?></textarea>
      </div>
      <div class="mb-3">
        <label class="form-label">Scope</label>
        <textarea name="scope" rows="3" class="form-control"><?= $v('scope') ?></textarea>
      </div>
      <div class="mb-3">
        <label class="form-label">Timeline</label>
        <textarea name="timeline" rows="3" class="form-control" placeholder="e.g. 12 months; Gantt milestones"><?= $v('timeline') ?></textarea>
      </div>
      <div class="mb-3">
        <label class="form-label">Full content (Markdown, optional)</label>
        <textarea name="content_md" rows="8" class="form-control"><?= $v('content_md') ?></textarea>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card">
        <div class="card-body">
          <div class="mb-3">
            <label class="form-label">Budget</label>
            <input name="budget" type="number" step="0.01" class="form-control" value="<?= $v('budget') ?>">
          </div>
          <button class="btn btn-primary w-100"><?= $isNew ? 'Create' : 'Save changes' ?></button>
          <a href="<?= View::e(App::url('/proposals')) ?>" class="btn btn-outline-secondary w-100 mt-2">Back</a>
        </div>
      </div>
    </div>
  </div>
</form>
