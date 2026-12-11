<h1 class="h3 mb-4"><?= htmlspecialchars($title) ?></h1>

<form method="post" action="<?= $customer && !empty($customer['id']) ? '/clients/' . $customer['id'] : '/clients' ?>" class="col-lg-8" novalidate>
  <?= $csrfField ?>
  <div class="row g-3">
    <div class="col-md-6">
      <label for="first_name" class="form-label">Prenom</label>
      <input type="text" class="<?= field_class($errors, 'first_name') ?>" id="first_name" name="first_name"
             value="<?= htmlspecialchars($customer['first_name'] ?? '') ?>" required maxlength="100">
      <?= field_error($errors, 'first_name') ?>
    </div>
    <div class="col-md-6">
      <label for="last_name" class="form-label">Nom</label>
      <input type="text" class="<?= field_class($errors, 'last_name') ?>" id="last_name" name="last_name"
             value="<?= htmlspecialchars($customer['last_name'] ?? '') ?>" required maxlength="100">
      <?= field_error($errors, 'last_name') ?>
    </div>
    <div class="col-md-6">
      <label for="phone" class="form-label">Telephone</label>
      <input type="text" class="<?= field_class($errors, 'phone') ?>" id="phone" name="phone"
             value="<?= htmlspecialchars($customer['phone'] ?? '') ?>" required maxlength="30">
      <?= field_error($errors, 'phone') ?>
    </div>
    <div class="col-md-6">
      <label for="email" class="form-label">E-mail (optionnel)</label>
      <input type="email" class="<?= field_class($errors, 'email') ?>" id="email" name="email"
             value="<?= htmlspecialchars($customer['email'] ?? '') ?>" maxlength="150">
      <?= field_error($errors, 'email') ?>
    </div>
    <div class="col-md-6">
      <label for="cin" class="form-label">CIN (optionnel)</label>
      <input type="text" class="form-control" id="cin" name="cin" value="<?= htmlspecialchars($customer['cin'] ?? '') ?>" maxlength="20">
    </div>
    <div class="col-12">
      <label for="address" class="form-label">Adresse (optionnelle)</label>
      <input type="text" class="form-control" id="address" name="address" value="<?= htmlspecialchars($customer['address'] ?? '') ?>" maxlength="255">
    </div>
  </div>
  <div class="mt-4">
    <button type="submit" class="btn btn-primary">Enregistrer</button>
    <a href="/clients" class="btn btn-link">Annuler</a>
  </div>
</form>
