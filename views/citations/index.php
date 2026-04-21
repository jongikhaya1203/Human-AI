<?php
use HumanAI\Core\App;
use HumanAI\Core\Csrf;
use HumanAI\Core\View;
use HumanAI\Support\Citations\CitationResult;
/** @var string $query */
/** @var string $source */
/** @var CitationResult[] $results */
/** @var array $saved */
/** @var array $docs */
/** @var string|null $error */
?>
<h1 class="h4 mb-3">Citations</h1>

<div class="card mb-4">
  <div class="card-header">Search scholarly sources</div>
  <div class="card-body">
    <form method="get" action="<?= View::e(App::url('/citations/search')) ?>" class="row g-2 align-items-end">
      <div class="col-md-3">
        <label class="form-label small-muted">Source</label>
        <select name="source" class="form-select">
          <?php foreach (['crossref','openalex','semantic_scholar'] as $s): ?>
            <option value="<?= $s ?>" <?= $source === $s ? 'selected' : '' ?>><?= $s ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-7">
        <label class="form-label small-muted">Query</label>
        <input name="q" class="form-control" value="<?= View::e($query) ?>" placeholder="e.g. large language models in education" required>
      </div>
      <div class="col-md-2 d-grid">
        <button class="btn btn-primary">Search</button>
      </div>
    </form>
    <?php if (!empty($error)): ?>
      <div class="alert alert-warning mt-3 mb-0"><?= View::e($error) ?></div>
    <?php endif; ?>
  </div>
</div>

<?php if ($results): ?>
  <div class="card mb-4">
    <div class="card-header">Results (<?= count($results) ?>)</div>
    <div class="list-group list-group-flush">
      <?php foreach ($results as $r): ?>
        <div class="list-group-item">
          <div class="d-flex justify-content-between align-items-start">
            <div class="pe-3">
              <div class="fw-semibold"><?= View::e($r->title) ?></div>
              <div class="small-muted"><?= View::e($r->authors) ?></div>
              <div class="small-muted">
                <?= View::e((string) ($r->year ?? '—')) ?> · <?= View::e($r->venue ?? '') ?>
                <?php if ($r->doi): ?>· DOI: <a href="https://doi.org/<?= View::e($r->doi) ?>" target="_blank"><?= View::e($r->doi) ?></a><?php endif; ?>
                · <span class="badge bg-secondary"><?= View::e($r->source) ?></span>
              </div>
              <div class="small-muted mt-1">Inline: <span class="kbd"><?= View::e($r->inline()) ?></span></div>
            </div>
            <form method="post" action="<?= View::e(App::url('/citations/save')) ?>" class="d-flex gap-2 align-items-start">
              <?= Csrf::field() ?>
              <select name="document_id" class="form-select form-select-sm" style="max-width:200px;">
                <option value="">No document</option>
                <?php foreach ($docs as $d): ?>
                  <option value="<?= (int) $d['id'] ?>"><?= View::e($d['title']) ?></option>
                <?php endforeach; ?>
              </select>
              <input type="hidden" name="payload" value='<?= View::e(json_encode($r->toRow(), JSON_UNESCAPED_UNICODE)) ?>'>
              <button class="btn btn-sm btn-outline-primary">Save</button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>

<div class="card">
  <div class="card-header">Saved citations</div>
  <div class="table-responsive">
    <table class="table mb-0 align-middle">
      <thead><tr><th>Title</th><th>Authors</th><th>Year</th><th>DOI</th><th>Source</th><th></th></tr></thead>
      <tbody>
        <?php if (!$saved): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">No citations saved yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($saved as $c): ?>
          <tr>
            <td><?= View::e($c['title']) ?></td>
            <td class="small-muted"><?= View::e($c['authors'] ?? '—') ?></td>
            <td><?= View::e((string) ($c['year'] ?? '—')) ?></td>
            <td class="small-muted"><?= View::e($c['doi'] ?? '—') ?></td>
            <td><span class="badge bg-secondary"><?= View::e($c['source_api']) ?></span></td>
            <td class="text-end">
              <form method="post" action="<?= View::e(App::url('/citations/' . $c['id'] . '/delete')) ?>"
                    class="d-inline" onsubmit="return confirm('Remove this citation?');">
                <?= Csrf::field() ?>
                <button class="btn btn-sm btn-outline-danger">Remove</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
