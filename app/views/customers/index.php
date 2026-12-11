<div class="d-flex justify-content-between align-items-center mb-4">
  <h1 class="h3 mb-0">Clients</h1>
  <a href="/clients/nouveau" class="btn btn-primary">Nouveau client</a>
</div>

<form method="get" action="/clients" class="row g-2 mb-4">
  <div class="col-sm-6 col-md-4">
    <input type="search" name="q" class="form-control" placeholder="Rechercher (nom, e-mail, telephone)" value="<?= htmlspecialchars($search) ?>">
  </div>
  <div class="col-auto">
    <button type="submit" class="btn btn-outline-secondary">Rechercher</button>
  </div>
</form>

<?php if (empty($result['data'])): ?>
  <div class="text-center py-5 text-muted">
    <p class="mb-0">Aucun client trouve<?= $search ? ' pour "' . htmlspecialchars($search) . '"' : '' ?>.</p>
  </div>
<?php else: ?>
<div class="table-responsive">
  <table class="table table-hover align-middle">
    <thead>
      <tr>
        <th>Nom</th>
        <th>Telephone</th>
        <th>E-mail</th>
        <th class="text-end">Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($result['data'] as $c): ?>
      <tr>
        <td><a href="/clients/<?= $c['id'] ?>"><?= htmlspecialchars($c['last_name'] . ' ' . $c['first_name']) ?></a></td>
        <td><?= htmlspecialchars($c['phone']) ?></td>
        <td><?= htmlspecialchars($c['email'] ?? '-') ?></td>
        <td class="text-end">
          <a href="/clients/<?= $c['id'] ?>" class="btn btn-sm btn-outline-secondary">Voir</a>
          <a href="/clients/<?= $c['id'] ?>/modifier" class="btn btn-sm btn-outline-secondary">Modifier</a>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<p class="text-muted small"><?= $result['total'] ?> client(s) au total.</p>
<?= pagination_links($result, '/clients', ['q' => $search]) ?>
<?php endif; ?>
