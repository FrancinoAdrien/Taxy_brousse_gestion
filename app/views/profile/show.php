<h1 class="h3 mb-4"><?= htmlspecialchars(__('profile.title')) ?></h1>

<div class="card mb-4">
  <div class="card-body">
    <h2 class="h5 card-title"><?= htmlspecialchars(__('profile.email_status')) ?></h2>
    <?php if (!empty($user['email_verified_at'])): ?>
      <p class="mb-2 text-success"><span aria-hidden="true">&#10004;</span> <?= htmlspecialchars(__('profile.email_verified')) ?> (<?= htmlspecialchars($user['email']) ?>)</p>
    <?php else: ?>
      <p class="mb-2 text-danger"><span aria-hidden="true">&#9888;</span> <?= htmlspecialchars(__('profile.email_not_verified')) ?></p>
    <?php endif; ?>
    <?php if (!empty($user['pending_email'])): ?>
      <p class="mb-2 text-warning-emphasis"><span aria-hidden="true">&#9993;</span> <?= htmlspecialchars(__('profile.email_pending', $user['pending_email'])) ?></p>
    <?php endif; ?>
    <?php if (empty($user['email_verified_at']) || !empty($user['pending_email'])): ?>
    <form method="post" action="/verifier-email/renvoyer">
      <?= $csrfField ?>
      <button type="submit" class="btn btn-sm btn-outline-primary"><?= htmlspecialchars(__('profile.resend')) ?></button>
    </form>
    <?php endif; ?>
  </div>
</div>

<div class="row g-4">
  <div class="col-md-6">
    <div class="card">
      <div class="card-body">
        <h2 class="h5 card-title"><?= htmlspecialchars(__('profile.info')) ?></h2>
        <form method="post" action="/profil" novalidate>
          <?= $csrfField ?>
          <div class="mb-3">
            <label for="name" class="form-label">Nom complet</label>
            <input type="text" class="form-control" id="name" name="name" value="<?= htmlspecialchars($user['name']) ?>" required maxlength="100">
          </div>
          <div class="mb-3">
            <label for="email" class="form-label">Adresse e-mail</label>
            <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required maxlength="150">
          </div>
          <div class="mb-3">
            <label for="current_password" class="form-label">Mot de passe actuel</label>
            <input type="password" class="form-control" id="current_password" name="current_password">
            <div class="form-text">Requis uniquement si vous changez l'adresse e-mail. La nouvelle adresse devra etre confirmee par le lien recu avant de remplacer l'ancienne.</div>
          </div>
          <button type="submit" class="btn btn-primary">Enregistrer</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-md-6">
    <div class="card">
      <div class="card-body">
        <h2 class="h5 card-title"><?= htmlspecialchars(__('profile.password')) ?></h2>
        <form method="post" action="/profil/mot-de-passe" novalidate>
          <?= $csrfField ?>
          <div class="mb-3">
            <label for="current_password2" class="form-label">Mot de passe actuel</label>
            <input type="password" class="form-control" id="current_password2" name="current_password" required>
          </div>
          <div class="mb-3">
            <label for="new_password" class="form-label">Nouveau mot de passe</label>
            <input type="password" class="form-control" id="new_password" name="new_password" required minlength="8">
          </div>
          <button type="submit" class="btn btn-outline-primary">Changer le mot de passe</button>
        </form>
      </div>
    </div>
    <div class="card mt-4">
      <div class="card-body">
        <h2 class="h5 card-title"><?= htmlspecialchars(__('profile.preferences')) ?></h2>
        <form method="post" action="/profil/preferences">
          <?= $csrfField ?>
          <div class="mb-3">
            <label for="locale" class="form-label"><?= htmlspecialchars(__('profile.language')) ?></label>
            <select class="form-select" id="locale" name="locale">
              <option value="fr" <?= ($user['locale'] ?? 'fr') === 'fr' ? 'selected' : '' ?>>Francais</option>
              <option value="en" <?= ($user['locale'] ?? 'fr') === 'en' ? 'selected' : '' ?>>English</option>
            </select>
          </div>
          <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" id="notifications_enabled" name="notifications_enabled" value="1" <?= !empty($user['notifications_enabled']) ? 'checked' : '' ?>>
            <label class="form-check-label" for="notifications_enabled"><?= htmlspecialchars(__('profile.notifications')) ?></label>
          </div>
          <button type="submit" class="btn btn-outline-primary"><?= htmlspecialchars(__('profile.save')) ?></button>
        </form>
      </div>
    </div>
    <p class="text-muted small mt-3">
      Role actuel : <strong><?= htmlspecialchars($user['role']) ?></strong>.
      Membre depuis le <?= htmlspecialchars(date('d/m/Y', strtotime($user['created_at']))) ?>.
    </p>
  </div>
</div>
