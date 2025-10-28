<?php
/**
 * admin.php – Gestion des utilisateurs (réservé à l'administrateur)
 */
require_once __DIR__.'/auth.php';
require_once __DIR__.'/functions.php';

// Seul le compte « admin » peut accéder à cette page
if ($_SESSION['user'] !== 'admin') {
    header('Location: index.php');
    exit;
}

// — Ajout d'utilisateur —
if (isset($_POST['action']) && $_POST['action'] === 'add') {
    $newUser     = trim($_POST['new_username'] ?? '');
    $newPassword = $_POST['new_password'] ?? '';

    if ($newUser && $newPassword) {
        // Vérifie si l'utilisateur existe déjà
        $stmt = db()->prepare('SELECT id FROM users WHERE username = ?');
        $stmt->execute([$newUser]);
        if ($stmt->fetch()) {
            $msg = ['danger', 'Utilisateur déjà existant.'];
        } else {
            $hash = password_hash($newPassword, PASSWORD_BCRYPT);
            $stmt = db()->prepare('INSERT INTO users (username, password) VALUES (?,?)');
            $stmt->execute([$newUser, $hash]);
            $msg = ['success', 'Utilisateur ajouté !'];
        }
    } else {
        $msg = ['danger', 'Champs requis manquants.'];
    }
}

// — Suppression d'utilisateur —
if (isset($_POST['action']) && $_POST['action'] === 'del') {
    $delId = (int)($_POST['del_id'] ?? 0);
    if ($delId > 0) {
        // Empêche la suppression du compte admin (id 1 ou username 'admin')
        $stmt = db()->prepare('SELECT username FROM users WHERE id = ?');
        $stmt->execute([$delId]);
        $row = $stmt->fetch();
        if ($row && $row['username'] !== 'admin') {
            db()->prepare('DELETE FROM users WHERE id = ?')->execute([$delId]);
            $msg = ['success', 'Utilisateur supprimé.'];
        } else {
            $msg = ['danger', 'Impossible de supprimer ce compte.'];
        }
    }
}

// — Liste des utilisateurs —
$users = db()->query('SELECT id, username, created_at FROM users ORDER BY id')->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Admin – Gestion utilisateurs</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container-fluid">
    <span class="navbar-brand">Parcel&nbsp;Tracker – Admin</span>
    <div class="d-flex">
      <a class="btn btn-outline-light me-2" href="index.php">Accueil</a>
	  <?php if ($_SESSION['user'] === 'admin'): ?>
  <a class="btn btn-outline-light me-2" href="logs.php">Logs</a>
<?php endif; ?>
      <a class="btn btn-light" href="logout.php">Déconnexion</a>
    </div>
  </div>
</nav>

<div class="container my-4">
    <?php if (!empty($msg)): ?>
        <div class="alert alert-<?= $msg[0] ?>" role="alert"><?= htmlspecialchars($msg[1]) ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Formulaire d'ajout -->
        <div class="col-md-4">
            <div class="card p-3 h-100">
                <h2 class="h5 mb-3">Ajouter un utilisateur</h2>
                <form method="post">
                    <input type="hidden" name="action" value="add">
                    <div class="mb-3">
                        <label class="form-label">Nom d'utilisateur</label>
                        <input type="text" name="new_username" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Mot de passe</label>
                        <input type="password" name="new_password" class="form-control" required>
                    </div>
                    <button class="btn btn-primary w-100">Ajouter</button>
                </form>
            </div>
        </div>

        <!-- Liste des utilisateurs -->
        <div class="col-md-8">
            <div class="card p-3 h-100">
                <h2 class="h5 mb-3">Utilisateurs existants</h2>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Nom</th>
                                <th>Créé le</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                                <tr>
                                    <td><?= $u['id'] ?></td>
                                    <td><?= htmlspecialchars($u['username']) ?></td>
                                    <td><?= date('d.m.Y H:i', strtotime($u['created_at'])) ?></td>
                                    <td>
                                        <?php if ($u['username'] !== 'admin'): ?>
                                        <form method="post" class="d-inline" onsubmit="return confirm('Supprimer cet utilisateur ?');">
                                            <input type="hidden" name="action" value="del">
                                            <input type="hidden" name="del_id" value="<?= $u['id'] ?>">
                                            <button class="btn btn-sm btn-danger">Supprimer</button>
                                        </form>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>

