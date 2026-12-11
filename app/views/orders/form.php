<h1 class="h3 mb-4">Nouvelle reservation</h1>

<form method="post" action="/reservations" class="col-lg-9" novalidate id="orderForm">
  <?= $csrfField ?>
  <div class="row g-3 mb-3">
    <div class="col-md-6">
      <label for="customer_id" class="form-label">Client</label>
      <select class="<?= field_class($errors, 'customer_id', 'form-select') ?>" id="customer_id" name="customer_id" required>
        <option value="">Choisir un client...</option>
        <?php foreach ($customers as $c): ?>
          <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['last_name'] . ' ' . $c['first_name']) ?> &mdash; <?= htmlspecialchars($c['phone']) ?></option>
        <?php endforeach; ?>
      </select>
      <?= field_error($errors, 'customer_id') ?>
      <div class="form-text">Pas encore client ? <a href="/clients/nouveau" target="_blank">Creer une fiche</a> puis revenir ici.</div>
    </div>
    <div class="col-md-6">
      <label for="travel_date" class="form-label">Date du voyage</label>
      <input type="date" class="<?= field_class($errors, 'travel_date') ?>" id="travel_date" name="travel_date"
             min="<?= date('Y-m-d') ?>" required>
      <?= field_error($errors, 'travel_date') ?>
    </div>
  </div>

  <h2 class="h6">Trajets</h2>
  <div id="lines">
    <div class="row g-2 mb-2 line-row">
      <div class="col-md-7">
        <select name="product_id[]" class="form-select" required>
          <option value="">Choisir un trajet...</option>
          <?php foreach ($products as $p): ?>
            <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['departure_city']) ?> &rarr; <?= htmlspecialchars($p['arrival_city']) ?> (<?= number_format($p['price'], 0, ',', ' ') ?> Ar)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <input type="number" name="quantity[]" class="form-control" min="1" max="20" value="1" required placeholder="Places">
      </div>
      <div class="col-md-2">
        <button type="button" class="btn btn-outline-danger w-100 remove-line" aria-label="Retirer cette ligne">&times;</button>
      </div>
    </div>
  </div>
  <button type="button" class="btn btn-sm btn-outline-secondary mb-4" id="addLine">+ Ajouter un trajet</button>

  <div>
    <button type="submit" class="btn btn-primary">Creer la reservation</button>
    <a href="/reservations" class="btn btn-link">Annuler</a>
  </div>
</form>

<template id="lineTemplate">
  <div class="row g-2 mb-2 line-row">
    <div class="col-md-7">
      <select name="product_id[]" class="form-select" required>
        <option value="">Choisir un trajet...</option>
        <?php foreach ($products as $p): ?>
          <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['departure_city']) ?> &rarr; <?= htmlspecialchars($p['arrival_city']) ?> (<?= number_format($p['price'], 0, ',', ' ') ?> Ar)</option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3">
      <input type="number" name="quantity[]" class="form-control" min="1" max="20" value="1" required placeholder="Places">
    </div>
    <div class="col-md-2">
      <button type="button" class="btn btn-outline-danger w-100 remove-line" aria-label="Retirer cette ligne">&times;</button>
    </div>
  </div>
</template>
