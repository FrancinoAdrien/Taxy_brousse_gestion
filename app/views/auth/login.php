<h2 class="h4 mb-3">Connexion</h2>
<form method="post" action="/connexion" novalidate>
  <?= $csrfField ?>
  <div class="mb-3">
    <label for="email" class="form-label">Adresse e-mail</label>
    <input type="email" class="form-control" id="email" name="email" required autofocus>
  </div>
  <div class="mb-3">
    <label for="password" class="form-label">Mot de passe</label>
    <input type="password" class="form-control" id="password" name="password" required minlength="8">
  </div>
  <div class="mb-3 text-end">
    <a href="/mot-de-passe-oublie" class="small">Mot de passe oublie ?</a>
  </div>
  <button type="submit" class="btn btn-primary w-100">Se connecter</button>
</form>
<p class="text-center mt-3 mb-0">
  Pas encore de compte ? <a href="/inscription">S'inscrire</a>
</p>
