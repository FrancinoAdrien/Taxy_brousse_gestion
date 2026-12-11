<div class="d-flex justify-content-between align-items-center mb-4">
  <h1 class="h3 mb-0">Trajets</h1>
  <?php if (in_array($authUser['role'], ['gestionnaire', 'administrateur'], true)): ?>
  <a href="/trajets/nouveau" class="btn btn-primary">Nouveau trajet</a>
  <?php endif; ?>
</div>

<form method="get" action="/trajets" class="row g-2 mb-4">
  <div class="col-sm-6 col-md-4">
    <input type="search" name="q" class="form-control" placeholder="Rechercher une ville, un trajet" value="<?= htmlspecialchars($search) ?>">
  </div>
  <div class="col-sm-4 col-md-3">
    <select name="categorie" class="form-select">
      <option value="">Toutes les compagnies</option>
      <?php foreach ($categories as $cat): ?>
        <option value="<?= $cat['id'] ?>" <?= $categoryId === $cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-auto">
    <button type="submit" class="btn btn-outline-secondary">Filtrer</button>
  </div>
</form>

<?php if (empty($result['data'])): ?>
  <div class="text-center py-5 text-muted"><p class="mb-0">Aucun trajet trouve.</p></div>
<?php else: ?>
<div class="table-responsive">
  <table class="table table-hover align-middle">
    <thead>
      <tr><th>Trajet</th><th>Compagnie</th><th>Prix</th><th>Duree</th><th>Depart</th><th class="text-end">Actions</th></tr>
    </thead>
    <tbody>
      <?php foreach ($result['data'] as $p): ?>
      <tr>
        <td><a href="/trajets/<?= $p['id'] ?>"><?= htmlspecialchars($p['departure_city']) ?> &rarr; <?= htmlspecialchars($p['arrival_city']) ?></a></td>
        <td><?= htmlspecialchars($p['category_name']) ?></td>
        <td><?= number_format($p['price'], 0, ',', ' ') ?> Ar</td>
        <td><?= (int) floor($p['duration_minutes'] / 60) ?>h<?= str_pad($p['duration_minutes'] % 60, 2, '0', STR_PAD_LEFT) ?></td>
        <td><?= htmlspecialchars(substr($p['departure_time'], 0, 5)) ?></td>
        <td class="text-end">
          <a href="/trajets/<?= $p['id'] ?>" class="btn btn-sm btn-outline-secondary">Voir</a>
          <?php if (in_array($authUser['role'], ['gestionnaire', 'administrateur'], true)): ?>
          <a href="/trajets/<?= $p['id'] ?>/modifier" class="btn btn-sm btn-outline-secondary">Modifier</a>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?= pagination_links($result, '/trajets', ['q' => $search, 'categorie' => $categoryId]) ?>
<?php endif; ?>
