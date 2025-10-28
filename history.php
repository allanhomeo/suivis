<?php
/**
 * history.php – Liste & recherche des envois (filtrage par représentante)
 */
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

$REP_ACCOUNTS = ['sophie', 'vanessa'];
$user         = strtolower($_SESSION['user']);

// Filtrer si l'utilisateur est une représentante
if (in_array($user, $REP_ACCOUNTS, true)) {
    $stmt      = db()->prepare('SELECT * FROM shipments WHERE representative = ? ORDER BY send_date DESC, id DESC');
    $stmt->execute([$user]);
    $shipments = $stmt->fetchAll();
} else {
    $shipments = db()->query('SELECT * FROM shipments ORDER BY send_date DESC, id DESC')->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Historique – Parcel Tracker</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container-fluid">
    <span class="navbar-brand">LHR - Suivis</span>
    <div class="d-flex">
      <?php if (!in_array($user, $REP_ACCOUNTS, true)): ?>
        <a class="btn btn-outline-light me-2" href="index.php">Nouvel envoi</a>
      <?php endif; ?>
	<?php
	// utilisateurs autorisés à voir le lien
	$DASH_USERS = ['admin', 'andre', 'michel'];
	if (in_array(strtolower($_SESSION['user']), $DASH_USERS, true)): ?>
    <a class="btn btn-outline-light me-2" href="dashboard.php">Dashboard</a>
	<?php endif; ?>
      <?php if ($user === 'admin'): ?>
        <a class="btn btn-outline-light me-2" href="admin.php">Admin</a>
      <?php endif; ?>
      <a class="btn btn-light" href="logout.php">Déconnexion</a>
    </div>
  </div>
</nav>

<div class="container my-4">
    <?php if (isset($_GET['ok'])): ?>
        <div class="alert alert-success">Envoi enregistré ✔</div>
    <?php endif; ?>

    <div class="card p-4">
        <h2 class="h5 mb-3">Historique des envois</h2>
        <div class="table-responsive">
            <table id="table" class="table table-striped table-hover w-100">
                <thead class="align-middle">
                    <tr>
                        <th>#</th>
                        <th>Numéro</th>
                        <th>Client</th>
                        <th>CP</th>
                        <th>Email</th>
                        <th>Représentante</th>
                        <th>Entité</th>
                        <th>Transporteur</th>
                        <th>Date</th>
                        <th>Suivi</th>
                    </tr>
                </thead>
                <tbody class="align-middle">
                    <?php foreach ($shipments as $s): ?>
                        <tr>
                            <td><?= $s['id'] ?></td>
                            <td><?= htmlspecialchars($s['tracking_number']) ?></td>
                            <td><?= htmlspecialchars($s['client_name']) ?></td>
                            <td><?= htmlspecialchars($s['postal_code']) ?></td>
                            <td><?= htmlspecialchars($s['client_email']) ?></td>
                            <td class="text-capitalize"><?= htmlspecialchars($s['representative']) ?></td>
                            <td><?= ENTITIES[$s['entity']]['label'] ?></td>
                            <td class="text-capitalize"><?= htmlspecialchars($s['carrier']) ?></td>
                            <td data-order="<?= $s['send_date'] ?>">
                                <?= date('d.m.Y', strtotime($s['send_date'])) ?>
                            </td>
                            <td>
                                <?php if ($s['carrier'] !== 'autre'): ?>
                                    <a href="<?= trackingUrl($s['carrier'], $s['tracking_number']) ?>" class="btn btn-sm btn-outline-primary" target="_blank">Suivre</a>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if (!in_array($user, $REP_ACCOUNTS, true)): ?>
            <a href="export_csv.php" class="btn btn-secondary mt-3">Exporter CSV</a>
        <?php endif; ?>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
<script>
$(function () {
    $('#table').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/fr-FR.json' },
        order: [[8, 'desc']], // colonne Date
        columnDefs: [ { orderable: false, targets: 9 } ]
    });
});
</script>
</body>
</html>