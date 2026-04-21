<?php
use HumanAI\Core\App;
use HumanAI\Core\Csrf;
use HumanAI\Core\View;
use HumanAI\Support\LlmClient;
/** @var array $mss */
/** @var int $max */
$llmReady = LlmClient::isConfigured();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 mb-0">Long-form Writer</h1>
  <a href="<?= View::e(App::url('/manuscripts/create')) ?>" class="btn btn-primary btn-sm">+ New manuscript</a>
</div>

<?php if (!$llmReady): ?>
  <div class="alert alert-warning">
    <strong>LLM not configured.</strong> Section generation will fail until you set
    <span class="kbd">OPENAI_API_KEY</span> (or Anthropic) in <span class="kbd">.env</span>.
  </div>
<?php endif; ?>

<div class="alert alert-info small">
  Each section is drafted individually and stored in MySQL, so the manuscript grows without hitting LLM context limits.
  Hard ceiling per manuscript: <strong><?= number_format($max) ?></strong> words (adjustable in code).
  Targets beyond ~300k are impractical and usually indicate the work should be split into multiple manuscripts.
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table mb-0 align-middle">
      <thead><tr>
        <th>Title</th><th>Target</th><th>Sections</th><th>Progress</th><th>Words</th><th>Status</th><th class="text-end">Actions</th>
      </tr></thead>
      <tbody>
        <?php if (!$mss): ?><tr><td colspan="7" class="text-center text-muted py-4">No manuscripts yet.</td></tr><?php endif; ?>
        <?php foreach ($mss as $m): ?>
          <tr>
            <td><?= View::e($m['title']) ?></td>
            <td><?= number_format((int) $m['target_word_count']) ?></td>
            <td><?= (int) $m['total_sections'] ?></td>
            <td class="small-muted"><?= (int) $m['done_sections'] ?> / <?= (int) $m['total_sections'] ?> done</td>
            <td><?= number_format((int) $m['words']) ?></td>
            <td>
              <?php $cls = ['done'=>'success','failed'=>'danger','generating'=>'warning','draft'=>'secondary']; $c = $cls[$m['status']] ?? 'secondary'; ?>
              <span class="badge badge-soft-<?= $c ?>"><?= View::e($m['status']) ?></span>
            </td>
            <td class="text-end">
              <a href="<?= View::e(App::url('/manuscripts/' . $m['id'])) ?>" class="btn btn-sm btn-outline-primary">Open</a>
              <form method="post" action="<?= View::e(App::url('/manuscripts/' . $m['id'] . '/delete')) ?>"
                    class="d-inline" onsubmit="return confirm('Delete manuscript?');">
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
