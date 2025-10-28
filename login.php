<?php
require_once __DIR__.'/config.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = db()->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    $pwdHash = $user['password'] ?? '';
    if ($user && $pwdHash && password_verify($password, $pwdHash)) {
        $_SESSION['user'] = $user['username'];
		logAction('login_success');
        header('Location: index.php');
        exit;
    }
	logAction('login_fail', $username);
    $error = 'Identifiants invalides';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Connexion – Gestion des suivis</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        /* Ajouts mineurs spécifiques à la page login */
        .login-wrapper { min-height: 100vh; display: flex; flex-direction: column; justify-content: center; }
        footer { font-size: .85rem; }
    </style>
</head>
<body class="bg-light">
<div class="container login-wrapper">
    <!-- Header / Logo & titre -->
    <div class="text-center mb-4">
        <img src="assets/img/logo.png" alt="Logo entreprise" style="max-height:70px" class="mb-2">
		<br>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-4">
            <div class="card shadow-sm p-4">
                <h2 class="h5 text-center mb-3">Connexion</h2>
                <?php if ($error): ?>
                    <div class="alert alert-danger py-2" role="alert"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <form method="post" novalidate>
                    <div class="mb-3">
                        <label class="form-label">Utilisateur</label>
                        <input type="text" name="username" class="form-control" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Mot de passe</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <button class="btn btn-primary w-100">Se connecter</button>
                </form>
            </div>
        </div>
    </div>

    <!-- footer -->
    <footer class="text-center mt-5 text-muted">
        Laboratoire Reboh & fils SA – © <?= date('Y') ?> Tous droits réservés
    </footer>
</div>
</body>
</html>