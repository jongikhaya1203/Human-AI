<?php
use HumanAI\Core\App;
use HumanAI\Core\Csrf;
use HumanAI\Core\View;
/** @var array|null $manuscript */
/** @var int $max */
?>
<h1 class="h4 mb-3">New manuscript</h1>

<form method="post" action="<?= View::e(App::url('/manuscripts')) ?>">
  <?= Csrf::field() ?>
  <div class="row g-3">
    <div class="col-md-8">
      <div class="mb-3">
        <label class="form-label">Title</label>
        <input name="title" class="form-control" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Outline <span class="small-muted">(Markdown headings; optional note with " -- ")</span></label>
        <textarea name="outline" rows="14" class="form-control" required placeholder="# Introduction -- context + motivation
## Background
### Prior work
## Research questions
# Methodology
## Data
## Analysis
# Results
# Discussion
# Conclusion"></textarea>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card">
        <div class="card-body">
          <div class="mb-3">
            <label class="form-label">Target word count (max <?= number_format($max) ?>)</label>
            <input name="target_word_count" type="number" min="500" max="<?= $max ?>" value="10000" class="form-control">
          </div>
          <div class="mb-3">
            <label class="form-label">Tone</label>
            <select name="tone" class="form-select">
              <?php foreach (['scholarly','conversational','technical','reflective','persuasive'] as $t): ?>
                <option value="<?= $t ?>"><?= $t ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Citations per paragraph</label>
            <select name="citations_per_paragraph" class="form-select">
              <?php for ($i = 0; $i <= 5; $i++): ?><option value="<?= $i ?>"><?= $i ?></option><?php endfor; ?>
            </select>
          </div>
          <button class="btn btn-primary w-100">Create manuscript</button>
          <a href="<?= View::e(App::url('/manuscripts')) ?>" class="btn btn-outline-secondary w-100 mt-2">Back</a>
        </div>
      </div>
    </div>
  </div>
</form>
