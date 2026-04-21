<?php
use HumanAI\Core\App;
use HumanAI\Core\View;
?>
<div class="row align-items-center py-5">
  <div class="col-lg-7">
    <h1 class="display-5 fw-semibold mb-3">Academic writing, humanized.</h1>
    <p class="lead text-muted">
      Upload a dissertation or research template, draft and rewrite content,
      auto-insert citations from CrossRef &amp; OpenAlex, and submit for plagiarism
      checks — all gated by per-module licensing an admin controls.
    </p>
    <div class="mt-4 d-flex gap-2">
      <a class="btn btn-primary btn-lg" href="<?= View::e(App::url('/register')) ?>">Get started</a>
      <a class="btn btn-outline-secondary btn-lg" href="<?= View::e(App::url('/login')) ?>">Sign in</a>
    </div>
  </div>
  <div class="col-lg-5 mt-4 mt-lg-0">
    <div class="card shadow-sm">
      <div class="card-body">
        <h5 class="card-title">Modules in this release</h5>
        <ul class="mb-0">
          <li>Humanize / Dehumanize</li>
          <li>Citations (CrossRef, OpenAlex, Semantic Scholar)</li>
          <li>Template upload (Word) with heading preservation</li>
          <li>Plagiarism (Copyleaks / Turnitin TCA)</li>
          <li>Proposal writer</li>
          <li>Project plan &amp; costing</li>
          <li>Admin cPanel + per-module licensing</li>
        </ul>
      </div>
    </div>
  </div>
</div>
