<h1 class="h3 mb-4"><?= htmlspecialchars($title) ?></h1>

<form method="post" action="<?= $product && !empty($product['id']) ? '/trajets/' . $product['id'] : '/trajets' ?>" class="col-lg-8" novalidate>
  <?= $csrfField ?>
  <div class="row g-3">
    <div class="col-md-6">
      <label for="category_id" class="form-label">Compagnie</label>
      <select class="<?= field_class($errors, 'category_id', 'form-select') ?>" id="category_id" name="category_id" required>
        <option value="">Choisir...</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= $cat['id'] ?>" <?= (int) ($product['category_id'] ?? 0) === $cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <?= field_error($errors, 'category_id') ?>
    </div>
    <div class="col-md-6">
      <label for="name" class="form-label">Nom du trajet</label>
      <input type="text" class="<?= field_class($errors, 'name') ?>" id="name" name="name"
             value="<?= htmlspecialchars($product['name'] ?? '') ?>" required maxlength="150" placeholder="Ex: Antananarivo - Toamasina">
      <?= field_error($errors, 'name') ?>
    </div>
    <div class="col-md-6">
      <label for="departure_city" class="form-label">Ville de depart</label>
      <input type="text" class="<?= field_class($errors, 'departure_city') ?>" id="departure_city" name="departure_city"
             value="<?= htmlspecialchars($product['departure_city'] ?? '') ?>" required maxlength="100">
      <?= field_error($errors, 'departure_city') ?>
    </div>
    <div class="col-md-6">
      <label for="arrival_city" class="form-label">Ville d'arrivee</label>
      <input type="text" class="<?= field_class($errors, 'arrival_city') ?>" id="arrival_city" name="arrival_city"
             value="<?= htmlspecialchars($product['arrival_city'] ?? '') ?>" required maxlength="100">
      <?= field_error($errors, 'arrival_city') ?>
    </div>
    <div class="col-md-4">
      <label for="price" class="form-label">Prix (Ar)</label>
      <input type="number" step="0.01" min="0" class="<?= field_class($errors, 'price') ?>" id="price" name="price"
             value="<?= htmlspecialchars($product['price'] ?? '') ?>" required>
      <?= field_error($errors, 'price') ?>
    </div>
    <div class="col-md-4">
      <label for="duration_minutes" class="form-label">Duree (minutes)</label>
      <input type="number" min="1" class="<?= field_class($errors, 'duration_minutes') ?>" id="duration_minutes" name="duration_minutes"
             value="<?= htmlspecialchars($product['duration_minutes'] ?? '') ?>" required>
      <?= field_error($errors, 'duration_minutes') ?>
    </div>
    <div class="col-md-4">
      <label for="seats_available" class="form-label">Places disponibles</label>
      <input type="number" min="1" max="60" class="<?= field_class($errors, 'seats_available') ?>" id="seats_available" name="seats_available"
             value="<?= htmlspecialchars($product['seats_available'] ?? 18) ?>" required>
      <?= field_error($errors, 'seats_available') ?>
    </div>
    <div class="col-md-4">
      <label for="departure_time" class="form-label">Heure de depart habituelle</label>
      <input type="time" class="<?= field_class($errors, 'departure_time') ?>" id="departure_time" name="departure_time"
             value="<?= htmlspecialchars(substr($product['departure_time'] ?? '', 0, 5)) ?>" required>
      <?= field_error($errors, 'departure_time') ?>
    </div>
    <div class="col-md-4 d-flex align-items-end">
      <div class="form-check">
        <input type="checkbox" class="form-check-input" id="is_active" name="is_active" value="1"
               <?= ($product['is_active'] ?? true) ? 'checked' : '' ?>>
        <label class="form-check-label" for="is_active">Trajet actif (visible a la reservation)</label>
      </div>
    </div>
  </div>
  <div class="mt-4">
    <button type="submit" class="btn btn-primary">Enregistrer</button>
    <a href="/trajets" class="btn btn-link">Annuler</a>
  </div>
</form>
