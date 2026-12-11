<h1 class="h3 mb-4">Comptes utilisateurs</h1>

<?php if (empty($users)): ?>
  <p class="text-muted">Aucun compte pour le moment.</p>
<?php else: ?>
<div class="table-responsive">
  <table class="table table-hover align-middle">
    <thead>
      <tr>
        <th>Nom</th>
        <th>E-mail</th>
        <th>Role</th>
        <th>Cree le</th>
        <th class="text-end">Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($users as $u): ?>
      <tr>
        <td><?= htmlspecialchars($u['name']) ?></td>
        <td><?= htmlspecialchars($u['email']) ?></td>
        <td>
          <form method="post" action="/comptes/<?= $u['id'] ?>/role" class="d-flex gap-2">
            <?= $csrfField ?>
            <select name="role" class="form-select form-select-sm" onchange="this.form.submit()" <?= $u['id'] === $authUser['id'] ? 'disabled' : '' ?>>
              <?php foreach (['utilisateur', 'gestionnaire', 'administrateur'] as $role): ?>
                <option value="<?= $role ?>" <?= $u['role'] === $role ? 'selected' : '' ?>><?= ucfirst($role) ?></option>
              <?php endforeach; ?>
            </select>
          </form>
        </td>
        <td><?= htmlspecialchars(date('d/m/Y', strtotime($u['created_at']))) ?></td>
        <td class="text-end">
          <?php if ($u['id'] !== $authUser['id']): ?>
          <form method="post" action="/comptes/<?= $u['id'] ?>/supprimer" onsubmit="return confirm('Supprimer ce compte ?');" class="d-inline">
            <?= $csrfField ?>
            <button type="submit" class="btn btn-sm btn-outline-danger">Supprimer</button>
          </form>
          <?php else: ?>
          <span class="text-muted small">Vous</span>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
