<h1 class="h3 mb-4"><?= htmlspecialchars(__('journal.title')) ?></h1>

<form method="get" action="/admin/journal" class="row g-2 mb-4">
  <div class="col-md-3">
    <label for="action" class="form-label small mb-1">Action</label>
    <select name="action" id="action" class="form-select">
      <option value="">Toutes les actions</option>
      <?php foreach ($actions as $key => $label): ?>
        <option value="<?= $key ?>" <?= $filters['action'] === $key ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-3">
    <label for="utilisateur" class="form-label small mb-1">Utilisateur</label>
    <select name="utilisateur" id="utilisateur" class="form-select">
      <option value="">Tous les utilisateurs</option>
      <?php foreach ($users as $u): ?>
        <option value="<?= (int) $u['id'] ?>" <?= $filters['user_id'] === (int) $u['id'] ? 'selected' : '' ?>><?= htmlspecialchars($u['name'] . ' (' . $u['email'] . ')') ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-sm-6 col-md-2">
    <label for="du" class="form-label small mb-1">Du</label>
    <input type="date" name="du" id="du" class="form-control" value="<?= htmlspecialchars($filters['date_from']) ?>">
  </div>
  <div class="col-sm-6 col-md-2">
    <label for="au" class="form-label small mb-1">Au</label>
    <input type="date" name="au" id="au" class="form-control" value="<?= htmlspecialchars($filters['date_to']) ?>">
  </div>
  <div class="col-md-2 d-flex align-items-end gap-2">
    <button type="submit" class="btn btn-outline-secondary">Filtrer</button>
    <a href="/admin/journal" class="btn btn-link">Effacer</a>
  </div>
</form>

<?php if (empty($result['data'])): ?>
  <div class="text-center py-5 text-muted"><p class="mb-0">Aucune action ne correspond a ces filtres.</p></div>
<?php else: ?>
<p class="text-muted small"><?= (int) $result['total'] ?> action(s) trouvee(s).</p>
<div class="table-responsive">
  <table class="table table-sm table-hover align-middle">
    <thead><tr><th>Date</th><th>Action</th><th>Utilisateur</th><th>Element</th><th>Details</th><th>Adresse IP</th></tr></thead>
    <tbody>
      <?php foreach ($result['data'] as $log): ?>
      <tr>
        <td class="text-nowrap"><?= htmlspecialchars(date('d/m/Y H:i:s', strtotime($log['created_at']))) ?></td>
        <td><?= htmlspecialchars($actions[$log['action']] ?? $log['action']) ?></td>
        <td><?= $log['user_name'] !== null ? htmlspecialchars($log['user_name']) : '<span class="text-muted">non connecte</span>' ?></td>
        <td><?= $log['entity_type'] !== null ? htmlspecialchars($log['entity_type'] . ' #' . $log['entity_id']) : '-' ?></td>
        <td><?= htmlspecialchars((string) $log['details']) ?></td>
        <td class="text-muted small"><?= htmlspecialchars((string) $log['ip_address']) ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?= pagination_links($result, '/admin/journal', array_filter([
    'action' => $filters['action'],
    'utilisateur' => $filters['user_id'],
    'du' => $filters['date_from'],
    'au' => $filters['date_to'],
])) ?>
<?php endif; ?>
