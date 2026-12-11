<!DOCTYPE html>
<html lang="<?= current_locale() ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($title ?? __('app.name')) ?> &middot; <?= htmlspecialchars(__('app.name')) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="/assets/css/style.css" rel="stylesheet">
</head>
<body data-msg-offline="<?= htmlspecialchars(__('offline.banner')) ?>"
      data-msg-failed="<?= htmlspecialchars(__('offline.failed')) ?>"
      data-msg-retry="<?= htmlspecialchars(__('offline.retry')) ?>"
      data-msg-sending="<?= htmlspecialchars(__('offline.sending')) ?>">
<div id="offline-banner" class="alert alert-warning rounded-0 mb-0 text-center d-none" role="status" aria-live="polite">
  <span aria-hidden="true">&#9888;</span> <span class="offline-text"><?= htmlspecialchars(__('offline.banner')) ?></span>
</div>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand" href="/"><?= htmlspecialchars(__('app.name')) ?></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="nav">
      <?php if ($authUser): ?>
      <ul class="navbar-nav me-auto">
        <li class="nav-item"><a class="nav-link <?= str_starts_with($currentPath, '/clients') ? 'active' : '' ?>" href="/clients"><?= htmlspecialchars(__('nav.customers')) ?></a></li>
        <li class="nav-item"><a class="nav-link <?= str_starts_with($currentPath, '/trajets') ? 'active' : '' ?>" href="/trajets"><?= htmlspecialchars(__('nav.products')) ?></a></li>
        <li class="nav-item"><a class="nav-link <?= str_starts_with($currentPath, '/compagnies') ? 'active' : '' ?>" href="/compagnies"><?= htmlspecialchars(__('nav.categories')) ?></a></li>
        <li class="nav-item"><a class="nav-link <?= str_starts_with($currentPath, '/reservations') ? 'active' : '' ?>" href="/reservations"><?= htmlspecialchars(__('nav.orders')) ?></a></li>
        <?php if (in_array($authUser['role'], ['gestionnaire', 'administrateur'], true)): ?>
        <li class="nav-item"><a class="nav-link <?= str_starts_with($currentPath, '/tableau-de-bord') ? 'active' : '' ?>" href="/tableau-de-bord"><?= htmlspecialchars(__('nav.dashboard')) ?></a></li>
        <li class="nav-item"><a class="nav-link <?= str_starts_with($currentPath, '/corbeille') ? 'active' : '' ?>" href="/corbeille"><?= htmlspecialchars(__('nav.trash')) ?></a></li>
        <?php endif; ?>
        <?php if ($authUser['role'] === 'administrateur'): ?>
        <li class="nav-item"><a class="nav-link <?= str_starts_with($currentPath, '/comptes') ? 'active' : '' ?>" href="/comptes"><?= htmlspecialchars(__('nav.users')) ?></a></li>
        <li class="nav-item"><a class="nav-link <?= str_starts_with($currentPath, '/admin/journal') ? 'active' : '' ?>" href="/admin/journal"><?= htmlspecialchars(__('nav.journal')) ?></a></li>
        <?php endif; ?>
      </ul>
      <ul class="navbar-nav">
        <li class="nav-item"><a class="nav-link" href="/profil"><?= htmlspecialchars(__('nav.hello', $authUser['name'])) ?></a></li>
        <li class="nav-item">
          <form method="post" action="/deconnexion" class="d-inline">
            <?= $csrfField ?>
            <button class="btn btn-link nav-link" type="submit"><?= htmlspecialchars(__('nav.logout')) ?></button>
          </form>
        </li>
      </ul>
      <?php else: ?>
      <ul class="navbar-nav ms-auto">
        <li class="nav-item"><a class="nav-link" href="/connexion"><?= htmlspecialchars(__('nav.login')) ?></a></li>
        <li class="nav-item"><a class="nav-link" href="/inscription"><?= htmlspecialchars(__('nav.register')) ?></a></li>
      </ul>
      <?php endif; ?>
    </div>
  </div>
</nav>

<main class="container py-4">
  <?php foreach (($flash['success'] ?? []) as $msg): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <span aria-hidden="true">&#10004;</span> <?= htmlspecialchars($msg) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
    </div>
  <?php endforeach; ?>
  <?php foreach (($flash['error'] ?? []) as $msg): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      <span aria-hidden="true">&#9888;</span> <?= htmlspecialchars($msg) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
    </div>
  <?php endforeach; ?>

  <?= $content ?>
</main>

<footer class="text-center text-muted py-4 small">
  <?= htmlspecialchars(__('app.footer')) ?>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4" defer></script>
<script src="/assets/js/app.js" defer></script>
</body>
</html>
