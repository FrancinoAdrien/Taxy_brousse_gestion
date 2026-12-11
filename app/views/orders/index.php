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
  <div class="col-sm-4 col-md-3">
    <label for="date" class="visually-hidden">Date du voyage</label>
    <input type="date" name="date" id="date" class="form-control" value="<?= htmlspecialchars($date) ?>" title="Date du voyage">
  </div>
  <?php if ($trajet): ?><input type="hidden" name="trajet" value="<?= (int) $trajet ?>"><?php endif; ?>
  <?php if ($retard): ?><input type="hidden" name="retard" value="1"><?php endif; ?>
  <div class="col-auto">
    <button type="submit" class="btn btn-outline-secondary">Filtrer</button>
  </div>
</form>

<?php if ($retard || $trajet): ?>
<div class="alert alert-info d-flex justify-content-between align-items-center" role="status">
  <span>
    <span aria-hidden="true">&#9888;</span>
    Filtre actif :
    <?= $retard ? 'reservations en retard (date passee, statut "en attente" ou "confirmee")' : '' ?>
    <?= $trajet ? 'trajet ' . htmlspecialchars($trajetInfo['name'] ?? ('#' . $trajet)) : '' ?>
  </span>
  <a href="/reservations" class="btn btn-sm btn-outline-secondary">Retirer les filtres</a>
</div>
<?php endif; ?>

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
<?= pagination_links($result, '/reservations', array_filter([
    'q' => $search, 'statut' => $status, 'date' => $date, 'trajet' => $trajet, 'retard' => $retard ? 1 : null,
])) ?>
<?php endif; ?>
