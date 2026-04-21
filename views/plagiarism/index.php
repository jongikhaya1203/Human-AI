<?php
use HumanAI\Core\App;
use HumanAI\Core\Csrf;
use HumanAI\Core\View;
/** @var array $reports */
/** @var array $docs */
?>
<h1 class="h4 mb-3">Plagiarism</h1>

<div class="alert alert-info small">
  Copyleaks works with a personal/business API key. Turnitin (TCA) is institution-only —
  the adapter will fail cleanly if TCA credentials aren't set in <span class="kbd">.env</span>.
</div>

<div class="card mb-4">
  <div class="card-header">Submit for plagiarism check</div>
  <div class="card-body">
    <form method="post" action="<?= View::e(App::url('/plagiarism/submit')) ?>">
      <?= Csrf::field() ?>
      <div class="row g-2">
        <div class="col-md-4">
          <label class="form-label small-muted">Provider</label>
          <select name="provider" class="form-select">
            <option value="">Default (from .env)</option>
            <option value="copyleaks">Copyleaks</option>
            <option value="turnitin_tca">Turnitin TCA</option>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label small-muted">Submission title</label>
          <input name="title" class="form-control" placeholder="e.g. Chapter 3 draft">
        </div>
        <div class="col-md-4">
          <label class="form-label small-muted">Document (optional; auto-fills text)</label>
          <select name="document_id" class="form-select">
            <option value="">— Use text below —</option>
            <?php foreach ($docs as $d): ?>
              <option value="<?= (int) $d['id'] ?>"><?= View::e($d['title']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="mt-2">
        <label class="form-label small-muted">Text</label>
        <textarea name="text" rows="8" class="form-control" placeholder="Paste the manuscript text here (or leave blank and pick a document)"></textarea>
      </div>
      <button class="btn btn-primary mt-2">Submit</button>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header">Reports</div>
  <div class="table-responsive">
    <table class="table mb-0 align-middle">
      <thead><tr><th>When</th><th>Provider</th><th>Status</th><th>Score</th><th>Document</th><th>External ID</th></tr></thead>
      <tbody>
        <?php if (!$reports): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">No submissions yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($reports as $r): ?>
          <tr>
            <td class="small-muted"><?= View::e($r['created_at']) ?></td>
            <td><span class="badge bg-secondary"><?= View::e($r['provider']) ?></span></td>
            <td>
              <?php
                $cls = ['complete' => 'success', 'failed' => 'danger', 'processing' => 'warning', 'submitted' => 'secondary'];
                $c = $cls[$r['status']] ?? 'secondary';
              ?>
              <span class="badge badge-soft-<?= $c ?>"><?= View::e($r['status']) ?></span>
            </td>
            <td><?= $r['similarity_score'] !== null ? View::e($r['similarity_score']) . '%' : '—' ?></td>
            <td class="small-muted"><?= View::e($r['doc_title'] ?? '—') ?></td>
            <td class="small-muted"><?= View::e($r['external_id'] ?? '—') ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
