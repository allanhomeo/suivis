<?php
/**
 * dashboard.php – Tableau de bord KPI (expéditions)
 * Accessible à tous les comptes (lecture seule)
 */
require_once __DIR__.'/auth.php';
require_once __DIR__.'/functions.php';

// Récupère les stats – 30 derniers jours
$stats = db()->query(
    "SELECT DATE(send_date) d, COUNT(*) n
       FROM shipments
      WHERE send_date >= CURDATE() - INTERVAL 29 DAY
      GROUP BY d
      ORDER BY d"
)->fetchAll();

// Totaux
$total30   = array_sum(array_column($stats, 'n'));
$totalAll  = db()->query('SELECT COUNT(*) FROM shipments')->fetchColumn();
$byRep     = db()->query('SELECT representative rep, COUNT(*) n FROM shipments GROUP BY rep')->fetchAll(PDO::FETCH_KEY_PAIR);

// Prépare séries JS
$labels = [];
$data   = [];
for ($i = 29; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-$i day"));
    $labels[] = date('d/m', strtotime($day));
    $match = array_filter($stats, fn($r) => $r['d'] === $day);
    $data[]  = $match ? intval(array_values($match)[0]['n']) : 0;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Dashboard – Parcel Tracker</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="assets/css/style.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.5.0/dist/chart.umd.min.js"></script>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container-fluid">
    <span class="navbar-brand">LHR – Dashboard</span>
    <div class="d-flex">
      <a class="btn btn-outline-light me-2" href="history.php">Historique</a>
      <?php if (!in_array(strtolower($_SESSION['user']), ['sophie','vanessa'], true)): ?>
        <a class="btn btn-outline-light me-2" href="index.php">Nouvel envoi</a>
      <?php endif; ?>
      <?php if ($_SESSION['user'] === 'admin'): ?>
        <a class="btn btn-outline-light me-2" href="admin.php">Admin</a>
      <?php endif; ?>
      <a class="btn btn-light" href="logout.php">Déconnexion</a>
    </div>
  </div>
</nav>

<div class="container my-4">
  <div class="row g-4">
    <!-- KPI cards -->
    <div class="col-md-4">
      <div class="card text-center p-3 shadow-sm">
        <h5 class="text-muted mb-1">30 derniers jours</h5>
        <span class="display-6 fw-bold"><?= $total30 ?></span>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card text-center p-3 shadow-sm">
        <h5 class="text-muted mb-1">Total global</h5>
        <span class="display-6 fw-bold"><?= $totalAll ?></span>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card text-center p-3 shadow-sm">
        <h5 class="text-muted mb-1">Par représentante</h5>
        <?php foreach ($byRep as $rep=>$n): ?>
          <div><?= ucfirst($rep) ?> : <strong><?= $n ?></strong></div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- Line chart -->
  <div class="card mt-4 p-4 shadow-sm">
    <h5 class="mb-3">Expéditions quotidiennes (30 jours)</h5>
    <canvas id="chart" height="100"></canvas>
  </div>
</div>

<script>
const ctx = document.getElementById('chart');
new Chart(ctx, {
  type: 'line',
  data: {
    labels: <?= json_encode($labels) ?>,
    datasets: [{
      label: 'Colis / jour',
      data: <?= json_encode($data) ?>,
      fill: false,
      tension: 0.3
    }]
  },
  options: {
    responsive: true,
    plugins: { legend: { display: false } },
    scales: {
      y: { beginAtZero: true, ticks: { precision:0 } }
    }
  }
});
</script>
</body>
</html>
