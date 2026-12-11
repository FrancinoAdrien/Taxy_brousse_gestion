<div class="d-flex justify-content-between align-items-center mb-4">
  <h1 class="h3 mb-0"><?= htmlspecialchars($category['name']) ?></h1>
  <?php if (in_array($authUser['role'], ['gestionnaire', 'administrateur'], true)): ?>
  <div>
    <a href="/compagnies/<?= $category['id'] ?>/modifier" class="btn btn-outline-secondary">Modifier</a>
    <form method="post" action="/compagnies/<?= $category['id'] ?>/supprimer" class="d-inline" onsubmit="return confirm('Placer cette compagnie dans la corbeille ? Elle pourra etre restauree.');">
      <?= $csrfField ?>
      <button type="submit" class="btn btn-outline-danger">Supprimer</button>
    </form>
  </div>
  <?php endif; ?>
</div>
<p><?= htmlspecialchars($category['description'] ?? 'Aucune description.') ?></p>
<a href="/trajets?categorie=<?= $category['id'] ?>" class="btn btn-link ps-0">Voir les trajets de cette compagnie &rarr;</a>
