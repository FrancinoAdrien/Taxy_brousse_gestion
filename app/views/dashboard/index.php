<h1 class="h3 mb-4">Tableau de bord</h1>

<div class="row g-3 mb-4">
  <div class="col-sm-6 col-lg-3">
    <div class="card text-bg-light h-100">
      <div class="card-body">
        <div class="text-muted small">Clients enregistres</div>
        <div class="fs-3 fw-bold"><?= number_format($totalCustomers, 0, ',', ' ') ?></div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-lg-3">
    <div class="card text-bg-light h-100">
      <div class="card-body">
        <div class="text-muted small">Reservations totales</div>
        <div class="fs-3 fw-bold"><?= number_format($totalOrders, 0, ',', ' ') ?></div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-lg-3">
    <div class="card text-bg-light h-100">
      <div class="card-body">
        <div class="text-muted small">Chiffre d'affaires (hors annulations)</div>
        <div class="fs-3 fw-bold"><?= number_format($totalRevenue, 0, ',', ' ') ?> Ar</div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-lg-3">
    <div class="card text-bg-light h-100">
      <div class="card-body">
        <div class="text-muted small">Departs a venir</div>
        <div class="fs-3 fw-bold"><?= number_format($upcomingTravels, 0, ',', ' ') ?></div>
      </div>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-body">
        <h2 class="h5 card-title">Chiffre d'affaires des 6 derniers mois</h2>
        <?php if (empty($revenueByMonth)): ?>
          <p class="text-muted">Aucune donnee pour la periode.</p>
        <?php else: ?>
          <canvas id="revenueChart" height="220"></canvas>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-body">
        <h2 class="h5 card-title">Trajets les plus vendus</h2>
        <?php if (empty($topProducts)): ?>
          <p class="text-muted">Aucune reservation pour le moment.</p>
        <?php else: ?>
        <ol class="list-group list-group-numbered">
          <?php foreach ($topProducts as $p): ?>
          <li class="list-group-item d-flex justify-content-between align-items-start">
            <div class="ms-2 me-auto">
              <?= htmlspecialchars($p['departure_city']) ?> &rarr; <?= htmlspecialchars($p['arrival_city']) ?>
            </div>
            <span class="badge text-bg-primary rounded-pill"><?= (int) $p['places_vendues'] ?> places</span>
          </li>
          <?php endforeach; ?>
        </ol>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php if (!empty($revenueByMonth)): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  new Chart(document.getElementById('revenueChart'), {
    type: 'bar',
    data: {
      labels: <?= json_encode(array_column($revenueByMonth, 'month')) ?>,
      datasets: [{
        label: "Chiffre d'affaires (Ar)",
        data: <?= json_encode(array_map('floatval', array_column($revenueByMonth, 'revenue'))) ?>,
        backgroundColor: '#0d6efd'
      }]
    },
    options: {
      responsive: true,
      plugins: { legend: { display: false } },
      scales: { y: { beginAtZero: true } }
    }
  });
});
</script>
<?php endif; ?>
