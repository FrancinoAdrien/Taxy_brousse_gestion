<div class="d-flex justify-content-between align-items-center mb-4">
  <h1 class="h3 mb-0"><?= htmlspecialchars($product['departure_city']) ?> &rarr; <?= htmlspecialchars($product['arrival_city']) ?></h1>
  <?php if (in_array($authUser['role'], ['gestionnaire', 'administrateur'], true)): ?>
  <div>
    <a href="/trajets/<?= $product['id'] ?>/modifier" class="btn btn-outline-secondary">Modifier</a>
    <form method="post" action="/trajets/<?= $product['id'] ?>/supprimer" class="d-inline" onsubmit="return confirm('Placer ce trajet dans la corbeille ? Il pourra etre restaure.');">
      <?= $csrfField ?>
      <button type="submit" class="btn btn-outline-danger">Supprimer</button>
    </form>
  </div>
  <?php endif; ?>
</div>

<div class="card col-lg-6">
  <div class="card-body">
    <p class="mb-1"><strong>Compagnie :</strong> <a href="/compagnies/<?= $product['category_id'] ?>"><?= htmlspecialchars($product['category_name']) ?></a></p>
    <p class="mb-1"><strong>Prix :</strong> <?= number_format($product['price'], 0, ',', ' ') ?> Ar</p>
    <p class="mb-1"><strong>Duree :</strong> <?= (int) floor($product['duration_minutes'] / 60) ?> h <?= $product['duration_minutes'] % 60 ?> min</p>
    <p class="mb-1"><strong>Heure de depart habituelle :</strong> <?= htmlspecialchars(substr($product['departure_time'], 0, 5)) ?></p>
    <p class="mb-1"><strong>Places disponibles :</strong> <?= (int) $product['seats_available'] ?></p>
    <p class="mb-0"><strong>Statut :</strong> <?= $product['is_active'] ? '<span class="badge text-bg-success">Actif</span>' : '<span class="badge text-bg-secondary">Inactif</span>' ?></p>
  </div>
</div>
