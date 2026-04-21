<?php
use HumanAI\Core\App;
use HumanAI\Core\Csrf;
use HumanAI\Core\View;
use HumanAI\Support\LlmClient;
/** @var string $mode */
/** @var array $jobs */
/** @var array $docs */
$label = ucfirst($mode);
$llmReady = LlmClient::isConfigured();
?>
<h1 class="h4 mb-3"><?= View::e($label) ?></h1>

<?php if (!$llmReady): ?>
  <div class="alert alert-warning">
    <strong>LLM not configured.</strong> Set <span class="kbd">OPENAI_API_KEY</span> (or use Anthropic) in
    <span class="kbd">.env</span>, then reload. The submit button is disabled until a key is present.
  </div>
<?php endif; ?>

<div class="card mb-4">
  <div class="card-header">New <?= View::e($label) ?> job</div>
  <div class="card-body">
    <form method="post" action="<?= View::e(App::url('/' . $mode . '/run')) ?>">
      <?= Csrf::field() ?>
      <div class="row g-2 mb-2">
        <div class="col-md-4">
          <label class="form-label small-muted">Tone</label>
          <select name="tone" class="form-select">
            <?php foreach (['scholarly','conversational','technical','reflective','persuasive'] as $t): ?>
              <option value="<?= $t ?>"><?= $t ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php if ($mode === 'humanize'): ?>
          <div class="col-md-4">
            <label class="form-label small-muted">Citations per paragraph</label>
            <select name="citations_per_paragraph" class="form-select">
              <?php for ($i = 0; $i <= 5; $i++): ?>
                <option value="<?= $i ?>"><?= $i ?></option>
              <?php endfor; ?>
            </select>
          </div>
        <?php endif; ?>
        <div class="col-md-4">
          <label class="form-label small-muted">Related template (optional)</label>
          <select name="document_id" class="form-select">
            <option value="">—</option>
            <?php foreach ($docs as $d): ?>
              <option value="<?= (int) $d['id'] ?>"><?= View::e($d['title']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="mb-2">
        <label class="form-label small-muted">Source text (up to 25 000 chars)</label>
        <textarea name="source_text" rows="10" class="form-control" required placeholder="Paste the AI-generated text here..."></textarea>
      </div>
      <button class="btn btn-primary" <?= $llmReady ? '' : 'disabled' ?>><?= View::e($label) ?> now</button>
      <span class="small-muted ms-2">Needs OPENAI_API_KEY or ANTHROPIC_API_KEY in .env</span>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header">Recent <?= View::e($mode) ?> jobs</div>
  <div class="table-responsive">
    <table class="table mb-0 align-middle">
      <thead><tr>
        <th>When</th><th>Status</th><th>Model</th><th>Preview</th><th></th>
      </tr></thead>
      <tbody>
        <?php if (!$jobs): ?>
          <tr><td colspan="5" class="text-center text-muted py-4">No jobs yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($jobs as $j): ?>
          <tr>
            <td class="small-muted"><?= View::e($j['created_at']) ?></td>
            <td>
              <?php
                $cls = ['done' => 'success', 'failed' => 'danger', 'running' => 'warning', 'pending' => 'secondary'];
                $c = $cls[$j['status']] ?? 'secondary';
              ?>
              <span class="badge badge-soft-<?= $c ?>"><?= View::e($j['status']) ?></span>
            </td>
            <td class="small-muted"><?= View::e($j['model'] ?? '—') ?></td>
            <td class="small-muted" style="max-width:380px;">
              <?= View::e(mb_substr((string) ($j['result_text'] ?? $j['source_text']), 0, 120)) ?>…
            </td>
            <td class="text-end">
              <a href="<?= View::e(App::url('/' . $mode . '/' . $j['id'])) ?>" class="btn btn-sm btn-outline-primary">Open</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
