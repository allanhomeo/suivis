<?php
/**
 * logs.php – Consultation de l'audit trail (admin only)
 */
require_once __DIR__.'/auth.php';
require_once __DIR__.'/config.php';

if ($_SESSION['user'] !== 'admin') {
    header('Location: index.php');
    exit;
}

$logs = db()->query('SELECT * FROM logs ORDER BY id DESC LIMIT 500')->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Logs – Parcel Tracker</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container-fluid">
    <span class="navbar-brand">Audit Trail</span>
    <div class="d-flex">
      <a class="btn btn-outline-light me-2" href="dashboard.php">Dashboard</a>
      <a class="btn btn-outline-light me-2" href="history.php">Historique</a>
      <a class="btn btn-light" href="logout.php">Déconnexion</a>
    </div>
  </div>
</nav>

<div class="container my-4">
  <div class="card p-3">
    <h5 class="mb-3">500 dernières actions</h5>
    <div class="table-responsive" style="max-height:70vh;">
      <table class="table table-sm table-hover">
        <thead class="table-light">
          <tr>
            <th>#</th>
            <th>Date</th>
            <th>Utilisateur</th>
            <th>Action</th>
            <th>Détails</th>
            <th>IP</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($logs as $l): ?>
            <tr>
              <td><?= $l['id'] ?></td>
              <td><?= date('d.m.Y H:i:s', strtotime($l['created_at'])) ?></td>
              <td><?= htmlspecialchars($l['user']) ?></td>
              <td><?= htmlspecialchars($l['action']) ?></td>
              <td><?= htmlspecialchars($l['details'] ?? '') ?></td>
              <td><?= $l['ip'] ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
</body>
</html>