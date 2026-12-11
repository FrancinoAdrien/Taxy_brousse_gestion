<h2 class="h4 mb-3">Mot de passe oublie</h2>
<p class="text-muted small">Indiquez votre adresse e-mail : si un compte existe, un lien de reinitialisation valable 1 heure vous sera envoye.</p>
<form method="post" action="/mot-de-passe-oublie" novalidate>
  <?= $csrfField ?>
  <div class="mb-3">
    <label for="email" class="form-label">Adresse e-mail</label>
    <input type="email" class="form-control" id="email" name="email" required autofocus>
  </div>
  <button type="submit" class="btn btn-primary w-100">Envoyer le lien de reinitialisation</button>
</form>
<p class="text-center mt-3 mb-0">
  <a href="/connexion">Retour a la connexion</a>
</p>
