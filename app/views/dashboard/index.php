<h1 class="h3 mb-4"><?= htmlspecialchars(__('dashboard.title')) ?></h1>

<section class="card mb-4" aria-labelledby="alerts-title">
  <div class="card-body">
    <h2 class="h5 card-title" id="alerts-title"><?= htmlspecialchars(__('dashboard.alerts')) ?></h2>
    <?php if (empty($lowSeatAlerts) && $lateOrders === 0): ?>
      <p class="mb-0 text-success"><span aria-hidden="true">&#10004;</span> <?= htmlspecialchars(__('dashboard.no_alert')) ?></p>
    <?php else: ?>
    <ul class="list-unstyled mb-0">
      <?php if ($lateOrders > 0): ?>
      <li class="alert alert-danger d-flex justify-content-between align-items-center gap-2 mb-2" role="alert">
        <span><span aria-hidden="true">&#9200;</span> <strong><?= current_locale() === 'en' ? 'Late:' : 'Retard :' ?></strong>
          <?= htmlspecialchars(__('dashboard.alert_late', $lateOrders)) ?></span>
        <a class="btn btn-sm btn-outline-danger text-nowrap" href="/reservations?retard=1"><?= htmlspecialchars(__('dashboard.see_list')) ?></a>
      </li>
      <?php endif; ?>
      <?php foreach ($lowSeatAlerts as $a): ?>
      <li class="alert alert-warning d-flex justify-content-between align-items-center gap-2 mb-2" role="alert">
        <span><span aria-hidden="true">&#9888;</span> <strong><?= current_locale() === 'en' ? 'Low seats:' : 'Places basses :' ?></strong>
          <?= htmlspecialchars(__('dashboard.alert_low_seats', $a['name'], date('d/m/Y', strtotime($a['travel_date'])), max(0, (int) $a['places_restantes']), (int) $a['seats_available'])) ?></span>
        <a class="btn btn-sm btn-outline-dark text-nowrap" href="/reservations?<?= htmlspecialchars(http_build_query(['trajet' => $a['id'], 'date' => $a['travel_date']])) ?>"><?= htmlspecialchars(__('dashboard.see_list')) ?></a>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </div>
</section>

<div class="row g-3 mb-4">
  <div class="col-sm-6 col-lg-3">
    <div class="card text-bg-light h-100">
      <div class="card-body">
        <div class="text-muted small"><?= htmlspecialchars(__('dashboard.customers')) ?></div>
        <div class="fs-3 fw-bold"><?= number_format($totalCustomers, 0, ',', ' ') ?></div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-lg-3">
    <div class="card text-bg-light h-100">
      <div class="card-body">
        <div class="text-muted small"><?= htmlspecialchars(__('dashboard.orders')) ?></div>
        <div class="fs-3 fw-bold"><?= number_format($totalOrders, 0, ',', ' ') ?></div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-lg-3">
    <div class="card text-bg-light h-100">
      <div class="card-body">
        <div class="text-muted small"><?= htmlspecialchars(__('dashboard.revenue')) ?></div>
        <div class="fs-3 fw-bold"><?= number_format($totalRevenue, 0, ',', ' ') ?> Ar</div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-lg-3">
    <div class="card text-bg-light h-100">
      <div class="card-body">
        <div class="text-muted small"><?= htmlspecialchars(__('dashboard.upcoming')) ?></div>
        <div class="fs-3 fw-bold"><?= number_format($upcomingTravels, 0, ',', ' ') ?></div>
      </div>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-body">
        <h2 class="h5 card-title"><?= htmlspecialchars(__('dashboard.revenue_chart')) ?></h2>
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
        <h2 class="h5 card-title"><?= htmlspecialchars(__('dashboard.top_products')) ?></h2>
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
