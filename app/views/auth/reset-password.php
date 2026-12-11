<h2 class="h4 mb-3">Nouveau mot de passe</h2>
<form method="post" action="/reinitialiser-mot-de-passe/<?= htmlspecialchars($token) ?>" novalidate>
  <?= $csrfField ?>
  <div class="mb-3">
    <label for="password" class="form-label">Nouveau mot de passe</label>
    <input type="password" class="form-control" id="password" name="password" required minlength="8" autofocus>
    <div class="form-text">8 caracteres minimum.</div>
  </div>
  <div class="mb-3">
    <label for="password_confirmation" class="form-label">Confirmer le mot de passe</label>
    <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" required minlength="8">
  </div>
  <button type="submit" class="btn btn-primary w-100">Reinitialiser le mot de passe</button>
</form>
