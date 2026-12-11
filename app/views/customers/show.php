<div class="d-flex justify-content-between align-items-center mb-4">
  <h1 class="h3 mb-0"><?= htmlspecialchars($customer['last_name'] . ' ' . $customer['first_name']) ?></h1>
  <div>
    <a href="/clients/<?= $customer['id'] ?>/modifier" class="btn btn-outline-secondary">Modifier</a>
    <form method="post" action="/clients/<?= $customer['id'] ?>/supprimer" class="d-inline" onsubmit="return confirm('Placer ce client dans la corbeille ? Il pourra etre restaure.');">
      <?= $csrfField ?>
      <button type="submit" class="btn btn-outline-danger">Supprimer</button>
    </form>
  </div>
</div>

<div class="row g-4">
  <div class="col-md-4">
    <div class="card">
      <div class="card-body">
        <h2 class="h6 text-muted">Coordonnees</h2>
        <p class="mb-1"><strong>Telephone :</strong> <?= htmlspecialchars($customer['phone']) ?></p>
        <p class="mb-1"><strong>E-mail :</strong> <?= htmlspecialchars($customer['email'] ?? '-') ?></p>
        <p class="mb-1"><strong>CIN :</strong> <?= htmlspecialchars($customer['cin'] ?? '-') ?></p>
        <p class="mb-0"><strong>Adresse :</strong> <?= htmlspecialchars($customer['address'] ?? '-') ?></p>
      </div>
    </div>
  </div>
  <div class="col-md-8">
    <div class="card">
      <div class="card-body">
        <h2 class="h6 text-muted">Reservations</h2>
        <?php if (empty($orders)): ?>
          <p class="text-muted mb-0">Aucune reservation pour ce client.</p>
        <?php else: ?>
        <div class="table-responsive">
          <table class="table table-sm">
            <thead><tr><th>Trajet</th><th>Places</th><th>Prix unitaire</th><th>Date</th><th>Statut</th></tr></thead>
            <tbody>
              <?php foreach ($orders as $o): ?>
              <tr>
                <td><a href="/reservations/<?= $o['order_id'] ?>"><?= htmlspecialchars($o['product_name']) ?></a></td>
                <td><?= (int) $o['quantity'] ?></td>
                <td><?= number_format($o['unit_price'], 0, ',', ' ') ?> Ar</td>
                <td><?= htmlspecialchars(date('d/m/Y', strtotime($o['travel_date']))) ?></td>
                <td><?= status_badge($o['status']) ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
