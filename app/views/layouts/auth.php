<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($title ?? 'Taxi-Brousse Gestion') ?> &middot; Taxi-Brousse Gestion</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="/assets/css/style.css" rel="stylesheet">
</head>
<body class="auth-body">
<main class="container">
  <div class="row justify-content-center">
    <div class="col-12 col-md-6 col-lg-4">
      <div class="text-center mb-4">
        <h1 class="h3">Taxi-Brousse Gestion</h1>
        <p class="text-muted">Application de gestion de reservations</p>
      </div>
      <?php foreach (($flash['success'] ?? []) as $msg): ?>
        <div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
      <?php endforeach; ?>
      <?php foreach (($flash['error'] ?? []) as $msg): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($msg) ?></div>
      <?php endforeach; ?>
      <div class="card shadow-sm">
        <div class="card-body p-4">
          <?= $content ?>
        </div>
      </div>
    </div>
  </div>
</main>
<script src="/assets/js/app.js" defer></script>
</body>
</html>
