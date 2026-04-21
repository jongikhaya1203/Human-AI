<?php use HumanAI\Core\View; /** @var string $message */ ?>
<!doctype html>
<html><head><meta charset="utf-8"><title>404</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"></head>
<body class="bg-light">
<div class="container py-5 text-center">
  <h1 class="display-4">404</h1>
  <p class="lead text-muted"><?= View::e($message ?: 'Page not found.') ?></p>
  <a class="btn btn-outline-dark" href="/">Home</a>
</div>
</body></html>
