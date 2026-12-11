<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($title ?? 'Taxi-Brousse Gestion') ?> &middot; Taxi-Brousse Gestion</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="/assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand" href="/">Taxi-Brousse Gestion</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="nav">
      <?php if ($authUser): ?>
      <ul class="navbar-nav me-auto">
        <li class="nav-item"><a class="nav-link <?= str_starts_with($currentPath, '/clients') ? 'active' : '' ?>" href="/clients">Clients</a></li>
        <li class="nav-item"><a class="nav-link <?= str_starts_with($currentPath, '/trajets') ? 'active' : '' ?>" href="/trajets">Trajets</a></li>
        <li class="nav-item"><a class="nav-link <?= str_starts_with($currentPath, '/compagnies') ? 'active' : '' ?>" href="/compagnies">Compagnies</a></li>
        <li class="nav-item"><a class="nav-link <?= str_starts_with($currentPath, '/reservations') ? 'active' : '' ?>" href="/reservations">Reservations</a></li>
        <?php if (in_array($authUser['role'], ['gestionnaire', 'administrateur'], true)): ?>
        <li class="nav-item"><a class="nav-link <?= str_starts_with($currentPath, '/tableau-de-bord') ? 'active' : '' ?>" href="/tableau-de-bord">Tableau de bord</a></li>
        <?php endif; ?>
        <?php if ($authUser['role'] === 'administrateur'): ?>
        <li class="nav-item"><a class="nav-link <?= str_starts_with($currentPath, '/comptes') ? 'active' : '' ?>" href="/comptes">Comptes</a></li>
        <?php endif; ?>
      </ul>
      <ul class="navbar-nav">
        <li class="nav-item"><a class="nav-link" href="/profil">Bonjour, <?= htmlspecialchars($authUser['name']) ?></a></li>
        <li class="nav-item">
          <form method="post" action="/deconnexion" class="d-inline">
            <?= $csrfField ?>
            <button class="btn btn-link nav-link" type="submit">Deconnexion</button>
          </form>
        </li>
      </ul>
      <?php else: ?>
      <ul class="navbar-nav ms-auto">
        <li class="nav-item"><a class="nav-link" href="/connexion">Connexion</a></li>
        <li class="nav-item"><a class="nav-link" href="/inscription">Inscription</a></li>
      </ul>
      <?php endif; ?>
    </div>
  </div>
</nav>

<main class="container py-4">
  <?php foreach (($flash['success'] ?? []) as $msg): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <?= htmlspecialchars($msg) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
    </div>
  <?php endforeach; ?>
  <?php foreach (($flash['error'] ?? []) as $msg): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      <?= htmlspecialchars($msg) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
    </div>
  <?php endforeach; ?>

  <?= $content ?>
</main>

<footer class="text-center text-muted py-4 small">
  Taxi-Brousse Gestion - Projet ITUniversity
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4" defer></script>
<script src="/assets/js/app.js" defer></script>
</body>
</html>
