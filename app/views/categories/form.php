<h1 class="h3 mb-4"><?= htmlspecialchars($title) ?></h1>

<form method="post" action="<?= $category && !empty($category['id']) ? '/compagnies/' . $category['id'] : '/compagnies' ?>" class="col-lg-8" novalidate>
  <?= $csrfField ?>
  <div class="mb-3">
    <label for="name" class="form-label">Nom de la compagnie</label>
    <input type="text" class="<?= field_class($errors, 'name') ?>" id="name" name="name"
           value="<?= htmlspecialchars($category['name'] ?? '') ?>" required maxlength="100">
    <?= field_error($errors, 'name') ?>
  </div>
  <div class="mb-3">
    <label for="description" class="form-label">Description (optionnelle)</label>
    <textarea class="form-control" id="description" name="description" rows="3" maxlength="255"><?= htmlspecialchars($category['description'] ?? '') ?></textarea>
  </div>
  <button type="submit" class="btn btn-primary">Enregistrer</button>
  <a href="/compagnies" class="btn btn-link">Annuler</a>
</form>
