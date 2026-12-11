<div class="d-flex justify-content-between align-items-center mb-4">
  <h1 class="h3 mb-0">Reservation #<?= $order['id'] ?></h1>
  <?php if (in_array($authUser['role'], ['gestionnaire', 'administrateur'], true)): ?>
  <form method="post" action="/reservations/<?= $order['id'] ?>/supprimer" onsubmit="return confirm('Supprimer cette reservation ?');">
    <?= $csrfField ?>
    <button type="submit" class="btn btn-outline-danger">Supprimer</button>
  </form>
  <?php endif; ?>
</div>

<div class="row g-4">
  <div class="col-md-5">
    <div class="card">
      <div class="card-body">
        <h2 class="h6 text-muted">Informations</h2>
        <p class="mb-1"><strong>Client :</strong> <?= htmlspecialchars($order['last_name'] . ' ' . $order['first_name']) ?> (<?= htmlspecialchars($order['phone']) ?>)</p>
        <p class="mb-1"><strong>Date du voyage :</strong> <?= htmlspecialchars(date('d/m/Y', strtotime($order['travel_date']))) ?></p>
        <p class="mb-1"><strong>Enregistree par :</strong> <?= htmlspecialchars($order['agent_name']) ?></p>
        <p class="mb-3"><strong>Statut :</strong> <?= status_badge($order['status']) ?></p>
        <form method="post" action="/reservations/<?= $order['id'] ?>/statut" class="d-flex gap-2">
          <?= $csrfField ?>
          <select name="status" class="form-select">
            <?php foreach ($statuses as $s): ?>
              <option value="<?= $s ?>" <?= $order['status'] === $s ? 'selected' : '' ?>><?= ucfirst(str_replace('_', ' ', $s)) ?></option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="btn btn-outline-primary text-nowrap">Changer</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-md-7">
    <div class="card">
      <div class="card-body">
        <h2 class="h6 text-muted">Trajets reserves</h2>
        <table class="table table-sm mb-0">
          <thead><tr><th>Trajet</th><th>Places</th><th>Prix unitaire</th><th>Sous-total</th></tr></thead>
          <tbody>
            <?php $total = 0; foreach ($lines as $l): $sousTotal = $l['quantity'] * $l['unit_price']; $total += $sousTotal; ?>
            <tr>
              <td><?= htmlspecialchars($l['departure_city']) ?> &rarr; <?= htmlspecialchars($l['arrival_city']) ?></td>
              <td><?= (int) $l['quantity'] ?></td>
              <td><?= number_format($l['unit_price'], 0, ',', ' ') ?> Ar</td>
              <td><?= number_format($sousTotal, 0, ',', ' ') ?> Ar</td>
            </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr><th colspan="3" class="text-end">Total</th><th><?= number_format($total, 0, ',', ' ') ?> Ar</th></tr>
          </tfoot>
        </table>
      </div>
    </div>
  </div>
</div>
