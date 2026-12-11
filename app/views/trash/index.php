<h1 class="h3 mb-2"><?= htmlspecialchars(__('trash.title')) ?></h1>
<p class="text-muted mb-4">
  Elements supprimes (suppression logique). Restaurer un element ne restaure que lui-meme :
  un trajet ne peut etre restaure que si sa compagnie est active, une reservation que si son client et ses trajets le sont.
  <?php if ($canPurge): ?>La suppression definitive est irreversible.<?php else: ?>Seul un administrateur peut supprimer definitivement.<?php endif; ?>
</p>

<?php
$sections = [
    ['clients', 'Clients', $customers, 'Telephone', 'phone'],
    ['compagnies', 'Compagnies', $categories, null, null],
    ['trajets', 'Trajets', $products, 'Compagnie', 'category_name'],
    ['reservations', 'Reservations', $orders, 'Date du voyage', 'travel_date'],
];
$isEmpty = empty($customers) && empty($categories) && empty($products) && empty($orders);
?>

<?php if ($isEmpty): ?>
  <div class="text-center py-5 text-muted"><p class="mb-0">La corbeille est vide.</p></div>
<?php else: ?>
  <?php foreach ($sections as [$type, $heading, $items, $extraLabel, $extraKey]): ?>
    <?php if (empty($items)) continue; ?>
    <h2 class="h5 mt-4"><?= $heading ?> <span class="badge text-bg-secondary"><?= count($items) ?></span></h2>
    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th>#</th><th>Element</th>
            <?php if ($extraLabel): ?><th><?= $extraLabel ?></th><?php endif; ?>
            <th>Supprime le</th><th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $item): ?>
          <tr>
            <td>#<?= (int) $item['id'] ?></td>
            <td><?= htmlspecialchars($item['label']) ?></td>
            <?php if ($extraLabel): ?><td><?= htmlspecialchars((string) $item[$extraKey]) ?></td><?php endif; ?>
            <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($item['deleted_at']))) ?></td>
            <td class="text-end text-nowrap">
              <form method="post" action="/corbeille/<?= $type ?>/<?= (int) $item['id'] ?>/restaurer" class="d-inline">
                <?= $csrfField ?>
                <button type="submit" class="btn btn-sm btn-outline-success">Restaurer</button>
              </form>
              <?php if ($canPurge): ?>
              <form method="post" action="/corbeille/<?= $type ?>/<?= (int) $item['id'] ?>/supprimer" class="d-inline"
                    onsubmit="return confirm('Supprimer definitivement cet element ? Cette action est irreversible.');">
                <?= $csrfField ?>
                <button type="submit" class="btn btn-sm btn-outline-danger">Supprimer definitivement</button>
              </form>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endforeach; ?>
<?php endif; ?>
