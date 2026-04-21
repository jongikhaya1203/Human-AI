<?php
use HumanAI\Core\App;
use HumanAI\Core\View;

/** @var string $content */
/** @var array $flash */
/** @var array|null $authUser */
/** @var string $title */
$title = $title ?? 'Human AI';
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= View::e($title) ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="<?= View::e(App::url('/assets/css/app.css')) ?>">
</head>
<body>
<nav class="navbar navbar-expand-md navbar-dark bg-dark">
  <div class="container-fluid">
    <a class="navbar-brand fw-semibold" href="<?= View::e(App::url('/')) ?>">Human AI</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div id="nav" class="collapse navbar-collapse">
      <ul class="navbar-nav ms-auto align-items-md-center">
        <?php if ($authUser): ?>
          <li class="nav-item"><a class="nav-link" href="<?= View::e(App::url('/dashboard')) ?>">Dashboard</a></li>
          <?php if (($authUser['role'] ?? '') === 'admin'): ?>
            <li class="nav-item"><a class="nav-link" href="<?= View::e(App::url('/admin')) ?>">Admin</a></li>
          <?php endif; ?>
          <li class="nav-item text-light mx-2 small">Signed in as <?= View::e($authUser['email']) ?></li>
          <li class="nav-item">
            <form method="post" action="<?= View::e(App::url('/logout')) ?>" class="d-inline">
              <?= \HumanAI\Core\Csrf::field() ?>
              <button class="btn btn-sm btn-outline-light">Sign out</button>
            </form>
          </li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="<?= View::e(App::url('/login')) ?>">Sign in</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= View::e(App::url('/register')) ?>">Register</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<main class="container py-4">
  <?php foreach (($flash ?? []) as $msg): ?>
    <div class="alert alert-<?= View::e($msg['type']) ?> alert-dismissible fade show" role="alert">
      <?= View::e($msg['message']) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endforeach; ?>

  <?= $content ?>
</main>

<footer class="container py-4 text-center text-muted small">
  <?= date('Y') ?> · Human AI · Phase 1 scaffold
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
