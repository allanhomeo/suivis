<?php
ini_set('display_errors',1);
ini_set('display_startup_errors',1);
error_reporting(E_ALL);
/**
 * import_clients.php  – Upload CSV pour créer / mettre à jour des clients
 *  Accès : compte admin uniquement (auth.php déjà en place)
 */
require_once __DIR__.'/auth.php';
if ($_SESSION['user'] !== 'admin') { header('Location: index.php'); exit; }
require_once __DIR__.'/functions.php';

$report = '';
if (!empty($_FILES['csv']['tmp_name'])) {
    $tmp = $_FILES['csv']['tmp_name'];
    $ins = $upd = $skip = 0;
    if (($h = fopen($tmp, 'r')) !== false) {
        // détecte séparateur (virgule ou point‑virgule)
        $first = fgets($h);
        $sep   = (substr_count($first, ';') > substr_count($first, ',')) ? ';' : ',';
        rewind($h);

        db()->beginTransaction();
        // saute l'en‑tête si présent (name/email/postal_code...)
        $columns = array_map('strtolower', str_getcsv(trim($first), $sep));
        $hasHeader = in_array('name', $columns) && in_array('email', $columns);
        if ($hasHeader) fgetcsv($h, 0, $sep); // consume header line

        while (($row = fgetcsv($h, 0, $sep)) !== false) {
            if (count($row) < 3) { $skip++; continue; }
            [$name, $email, $cp] = array_map('trim', $row);
            if ($name === '') { $skip++; continue; }

            $stmt = db()->prepare('SELECT id FROM clients WHERE name = ?');
            $stmt->execute([$name]);
            $id = $stmt->fetchColumn();
            if ($id) {
                db()->prepare('UPDATE clients SET email = ?, postal_code = ? WHERE id = ?')
                   ->execute([$email, $cp, $id]);
                $upd++;
            } else {
                db()->prepare('INSERT INTO clients (name, email, postal_code, representative) VALUES (?,?,?,"autre")')
                   ->execute([$name, $email, $cp]);
                $ins++;
            }
        }
        db()->commit();
        fclose($h);
        $report = "Import terminé : $ins ajout(s), $upd mise(s) à jour, $skip ligne(s) ignorée(s).";
    } else {
        $report = 'Impossible de lire le fichier CSV.';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
 <meta charset="utf-8">
 <title>Import clients – Admin</title>
 <meta name="viewport" content="width=device-width,initial-scale=1">
 <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-dark bg-primary"><div class="container-fluid">
  <span class="navbar-brand">Admin – Import clients</span>
  <div class="d-flex">
    <a class="btn btn-outline-light me-2" href="admin.php">Retour Admin</a>
    <a class="btn btn-light" href="logout.php">Déconnexion</a>
  </div>
</div></nav>

<div class="container my-4">
  <div class="card p-4">
    <h5 class="mb-3">Téléverser un fichier CSV (name,email,postal_code)</h5>
    <?php if ($report): ?>
      <div class="alert alert-info"><?= htmlspecialchars($report) ?></div>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data">
      <div class="mb-3">
        <input type="file" name="csv" accept=".csv,text/csv" required class="form-control">
      </div>
      <button class="btn btn-primary">Importer</button>
    </form>
  </div>
</div>
</body>
</html>
