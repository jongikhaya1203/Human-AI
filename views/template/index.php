<?php
use HumanAI\Core\App;
use HumanAI\Core\Csrf;
use HumanAI\Core\View;
/** @var array $docs */
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 mb-0">Templates</h1>
</div>

<div class="card mb-4">
  <div class="card-header">Upload Word template (.docx)</div>
  <div class="card-body">
    <form method="post" action="<?= View::e(App::url('/templates/upload')) ?>" enctype="multipart/form-data" class="row g-2 align-items-end">
      <?= Csrf::field() ?>
      <div class="col-md-5">
        <label class="form-label small-muted">Title</label>
        <input name="title" class="form-control" placeholder="e.g. PhD dissertation template" required>
      </div>
      <div class="col-md-5">
        <label class="form-label small-muted">.docx file (max 10 MB)</label>
        <input type="file" name="docx" accept=".docx" class="form-control" required>
      </div>
      <div class="col-md-2 d-grid">
        <button class="btn btn-primary">Upload & Parse</button>
      </div>
    </form>
    <p class="small-muted mb-0 mt-2">Headings (Heading 1–9 styles) are auto-detected and stored as the template outline.</p>
  </div>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table mb-0 align-middle">
      <thead><tr>
        <th>Title</th><th>Original file</th><th>Uploaded</th><th class="text-end">Actions</th>
      </tr></thead>
      <tbody>
        <?php if (!$docs): ?>
          <tr><td colspan="4" class="text-center text-muted py-4">No templates yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($docs as $d): ?>
          <tr>
            <td><?= View::e($d['title']) ?></td>
            <td class="small-muted"><?= View::e($d['original_filename'] ?? '—') ?></td>
            <td class="small-muted"><?= View::e($d['created_at']) ?></td>
            <td class="text-end">
              <a href="<?= View::e(App::url('/templates/' . $d['id'])) ?>" class="btn btn-sm btn-outline-primary">View</a>
              <form method="post" action="<?= View::e(App::url('/templates/' . $d['id'] . '/delete')) ?>"
                    class="d-inline" onsubmit="return confirm('Delete this template?');">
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
