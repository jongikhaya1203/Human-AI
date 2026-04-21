<?php
use HumanAI\Core\App;
use HumanAI\Core\Csrf;
use HumanAI\Core\View;
use HumanAI\Support\LlmClient;
/** @var array $reviews */
$llmReady = LlmClient::isConfigured();
?>
<h1 class="h4 mb-3">Literature Review</h1>

<?php if (!$llmReady): ?>
  <div class="alert alert-warning">
    <strong>LLM not configured.</strong> Set <span class="kbd">OPENAI_API_KEY</span>
    (or switch <span class="kbd">LLM_PROVIDER=anthropic</span> and set <span class="kbd">ANTHROPIC_API_KEY</span>)
    in <span class="kbd">.env</span>, then reload this page. The Generate button is disabled until a key is present.
  </div>
<?php endif; ?>

<div class="card mb-4">
  <div class="card-header">Generate a new review</div>
  <div class="card-body">
    <form method="post" action="<?= View::e(App::url('/literature-reviews/generate')) ?>">
      <?= Csrf::field() ?>
      <div class="row g-2">
        <div class="col-md-6">
          <label class="form-label small-muted">Topic</label>
          <input name="topic" class="form-control" required placeholder="e.g. AI detectors in higher education">
        </div>
        <div class="col-md-4">
          <label class="form-label small-muted">Scope (optional)</label>
          <input name="scope" class="form-control" placeholder="e.g. 2020–2026, English only">
        </div>
        <div class="col-md-2">
          <label class="form-label small-muted">Citations (1–30)</label>
          <input type="number" name="count" min="1" max="30" value="15" class="form-control">
        </div>
      </div>
      <button class="btn btn-primary mt-3" <?= $llmReady ? '' : 'disabled' ?>>Generate</button>
      <span class="small-muted ms-2">Fetches from CrossRef, OpenAlex, Semantic Scholar; dedupes; synthesises via LLM.</span>
    </form>
  </div>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table mb-0 align-middle">
      <thead><tr><th>Topic</th><th>Target</th><th>Status</th><th>When</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
        <?php if (!$reviews): ?><tr><td colspan="5" class="text-center text-muted py-4">None yet.</td></tr><?php endif; ?>
        <?php foreach ($reviews as $r): ?>
          <tr>
            <td><?= View::e($r['topic']) ?></td>
            <td><?= (int) $r['target_citation_count'] ?></td>
            <td>
              <?php $cls = ['done'=>'success','failed'=>'danger','running'=>'warning','pending'=>'secondary']; $c = $cls[$r['status']] ?? 'secondary'; ?>
              <span class="badge badge-soft-<?= $c ?>"><?= View::e($r['status']) ?></span>
            </td>
            <td class="small-muted"><?= View::e($r['created_at']) ?></td>
            <td class="text-end">
              <a href="<?= View::e(App::url('/literature-reviews/' . $r['id'])) ?>" class="btn btn-sm btn-outline-primary">Open</a>
              <form method="post" action="<?= View::e(App::url('/literature-reviews/' . $r['id'] . '/delete')) ?>"
                    class="d-inline" onsubmit="return confirm('Delete review?');">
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
