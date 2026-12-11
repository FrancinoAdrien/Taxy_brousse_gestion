<h2 class="h4 mb-3">Creer un compte</h2>
<p class="text-muted small">L'inscription cree un compte "agent de guichet". Les droits gestionnaire/administrateur sont attribues ensuite par un administrateur.</p>
<form method="post" action="/inscription" novalidate>
  <?= $csrfField ?>
  <div class="mb-3">
    <label for="name" class="form-label">Nom complet</label>
    <input type="text" class="form-control" id="name" name="name" required maxlength="100" autofocus>
  </div>
  <div class="mb-3">
    <label for="email" class="form-label">Adresse e-mail</label>
    <input type="email" class="form-control" id="email" name="email" required maxlength="150">
  </div>
  <div class="mb-3">
    <label for="password" class="form-label">Mot de passe</label>
    <input type="password" class="form-control" id="password" name="password" required minlength="8">
    <div class="form-text">8 caracteres minimum.</div>
  </div>
  <button type="submit" class="btn btn-primary w-100">Creer mon compte</button>
</form>
<p class="text-center mt-3 mb-0">
  Deja un compte ? <a href="/connexion">Se connecter</a>
</p>
