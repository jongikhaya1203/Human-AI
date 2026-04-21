<?php
use HumanAI\Core\App;
use HumanAI\Core\Csrf;
use HumanAI\Core\View;
/** @var array $manuscript */
/** @var array $sections */
/** @var int $words */
/** @var int $max */
$target = (int) $manuscript['target_word_count'];
$pct = $target > 0 ? min(100, round($words * 100 / $target)) : 0;
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h5 mb-0"><?= View::e($manuscript['title']) ?>
    <span class="badge bg-secondary ms-2"><?= View::e($manuscript['status']) ?></span>
  </h1>
  <a href="<?= View::e(App::url('/manuscripts')) ?>" class="btn btn-sm btn-outline-secondary">Back</a>
</div>

<div class="card mb-3"><div class="card-body">
  <div class="d-flex justify-content-between small-muted mb-1">
    <span>Progress: <?= number_format($words) ?> / <?= number_format($target) ?> words</span>
    <span>Tone: <?= View::e($manuscript['tone'] ?? '—') ?> · CPP: <?= (int) $manuscript['citations_per_paragraph'] ?></span>
  </div>
  <div class="progress" style="height: 8px;">
    <div class="progress-bar" role="progressbar" style="width: <?= (int) $pct ?>%"></div>
  </div>
</div></div>

<?php foreach ($sections as $s): ?>
  <div class="card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center">
      <div>
        <span class="badge bg-dark me-2">H<?= (int) $s['level'] ?></span>
        <strong><?= View::e($s['heading']) ?></strong>
        <?php if (!empty($s['note'])): ?><span class="small-muted ms-2">— <?= View::e($s['note']) ?></span><?php endif; ?>
      </div>
      <div>
        <?php $cls = ['done'=>'success','failed'=>'danger','running'=>'warning','pending'=>'secondary']; $c = $cls[$s['status']] ?? 'secondary'; ?>
        <span class="badge badge-soft-<?= $c ?> me-2"><?= View::e($s['status']) ?></span>
        <span class="small-muted"><?= number_format((int) $s['word_count']) ?> words</span>
      </div>
    </div>
    <?php if ($s['status'] === 'done' && $s['content_md']): ?>
      <div class="card-body"><pre style="white-space:pre-wrap;" class="mb-0"><?= View::e((string) $s['content_md']) ?></pre></div>
    <?php elseif ($s['status'] === 'failed'): ?>
      <div class="card-body"><div class="alert alert-danger mb-0"><?= View::e($s['error'] ?? 'Failed') ?></div></div>
    <?php endif; ?>
    <div class="card-footer text-end">
      <form method="post" action="<?= View::e(App::url('/manuscripts/' . $manuscript['id'] . '/sections/' . $s['id'] . '/generate')) ?>" class="d-inline">
        <?= Csrf::field() ?>
        <button class="btn btn-sm btn-<?= $s['status'] === 'done' ? 'outline-secondary' : 'primary' ?>">
          <?= $s['status'] === 'done' ? 'Regenerate' : 'Generate this section' ?>
        </button>
      </form>
    </div>
  </div>
<?php endforeach; ?>
