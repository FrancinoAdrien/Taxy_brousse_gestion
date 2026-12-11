<div class="d-flex justify-content-between align-items-center mb-4">
  <h1 class="h3 mb-0">Compagnies de transport</h1>
  <?php if (in_array($authUser['role'], ['gestionnaire', 'administrateur'], true)): ?>
  <a href="/compagnies/nouvelle" class="btn btn-primary">Nouvelle compagnie</a>
  <?php endif; ?>
</div>

<form method="get" action="/compagnies" class="row g-2 mb-4">
  <div class="col-sm-6 col-md-4">
    <input type="search" name="q" class="form-control" placeholder="Rechercher une compagnie" value="<?= htmlspecialchars($search) ?>">
  </div>
  <div class="col-auto">
    <button type="submit" class="btn btn-outline-secondary">Rechercher</button>
  </div>
</form>

<?php if (empty($result['data'])): ?>
  <div class="text-center py-5 text-muted"><p class="mb-0">Aucune compagnie trouvee.</p></div>
<?php else: ?>
<div class="table-responsive">
  <table class="table table-hover align-middle">
    <thead><tr><th>Nom</th><th>Description</th><th class="text-end">Actions</th></tr></thead>
    <tbody>
      <?php foreach ($result['data'] as $c): ?>
      <tr>
        <td><a href="/compagnies/<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></a></td>
        <td><?= htmlspecialchars($c['description'] ?? '-') ?></td>
        <td class="text-end">
          <a href="/compagnies/<?= $c['id'] ?>" class="btn btn-sm btn-outline-secondary">Voir</a>
          <?php if (in_array($authUser['role'], ['gestionnaire', 'administrateur'], true)): ?>
          <a href="/compagnies/<?= $c['id'] ?>/modifier" class="btn btn-sm btn-outline-secondary">Modifier</a>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?= pagination_links($result, '/compagnies', ['q' => $search]) ?>
<?php endif; ?>
