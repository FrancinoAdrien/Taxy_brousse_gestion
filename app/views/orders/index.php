<div class="d-flex justify-content-between align-items-center mb-4">
  <h1 class="h3 mb-0">Reservations</h1>
  <a href="/reservations/nouvelle" class="btn btn-primary">Nouvelle reservation</a>
</div>

<form method="get" action="/reservations" class="row g-2 mb-4">
  <div class="col-sm-6 col-md-4">
    <input type="search" name="q" class="form-control" placeholder="Rechercher un client" value="<?= htmlspecialchars($search) ?>">
  </div>
  <div class="col-sm-4 col-md-3">
    <select name="statut" class="form-select">
      <option value="">Tous les statuts</option>
      <?php foreach ($statuses as $s): ?>
        <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= ucfirst(str_replace('_', ' ', $s)) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-auto">
    <button type="submit" class="btn btn-outline-secondary">Filtrer</button>
  </div>
</form>

<?php if (empty($result['data'])): ?>
  <div class="text-center py-5 text-muted"><p class="mb-0">Aucune reservation trouvee.</p></div>
<?php else: ?>
<div class="table-responsive">
  <table class="table table-hover align-middle">
    <thead><tr><th>#</th><th>Client</th><th>Date du voyage</th><th>Montant</th><th>Statut</th><th class="text-end">Actions</th></tr></thead>
    <tbody>
      <?php foreach ($result['data'] as $o): ?>
      <tr>
        <td>#<?= $o['id'] ?></td>
        <td><a href="/reservations/<?= $o['id'] ?>"><?= htmlspecialchars($o['last_name'] . ' ' . $o['first_name']) ?></a></td>
        <td><?= htmlspecialchars(date('d/m/Y', strtotime($o['travel_date']))) ?></td>
        <td><?= number_format($o['total_amount'], 0, ',', ' ') ?> Ar</td>
        <td><?= status_badge($o['status']) ?></td>
        <td class="text-end">
          <a href="/reservations/<?= $o['id'] ?>" class="btn btn-sm btn-outline-secondary">Voir</a>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?= pagination_links($result, '/reservations', ['q' => $search, 'statut' => $status]) ?>
<?php endif; ?>
