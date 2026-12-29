<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/core.php';
eb_start_session();

if (isset($_GET['logout'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && eb_same_origin()) {
        $_SESSION = [];
        session_destroy();
    }
    header('Location: login.php');
    exit;
}
if (eb_is_admin()) {
    header('Location: index.php');
    exit;
}

$setup = (int)$pdo->query('SELECT COUNT(*) FROM admin')->fetchColumn() === 0;
// Le premier compte ne peut être créé que depuis le serveur lui-même.
$local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$error = null;
$email = trim((string)($_POST['email'] ?? ''));
$nom = trim((string)($_POST['nomadmin'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = (string)($_POST['password'] ?? '');
    if (!eb_same_origin()) {
        $error = 'Requête refusée.';
    } elseif ($setup) {
        if (!$local) {
            $error = 'Le premier compte doit être créé depuis le serveur (http://localhost).';
        } elseif ($nom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Indiquez un nom et une adresse email valide.';
        } elseif (strlen($password) < 8) {
            $error = 'Le mot de passe doit contenir au moins 8 caractères.';
        } elseif ($password !== (string)($_POST['password2'] ?? '')) {
            $error = 'Les deux mots de passe sont différents.';
        } else {
            $pdo->prepare('INSERT INTO admin (nomadmin, email, password) VALUES (?, ?, ?)')
                ->execute([$nom, $email, password_hash($password, PASSWORD_DEFAULT)]);
            eb_login_admin(['idAdmin' => $pdo->lastInsertId(), 'nomadmin' => $nom, 'email' => $email]);
            header('Location: index.php');
            exit;
        }
    } elseif (eb_throttled($email)) {
        $error = 'Trop de tentatives. Réessayez dans 10 minutes.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM admin WHERE email = ?');
        $stmt->execute([$email]);
        $admin = $stmt->fetch();
        if ($admin && password_verify($password, $admin['password'])) {
            eb_throttle_clear($email);
            eb_login_admin($admin);
            header('Location: index.php');
            exit;
        }
        eb_throttle_fail($email);
        $error = 'Email ou mot de passe incorrect.';
    }
}
$e = static fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Connexion — EduBus Admin</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    body{display:flex;align-items:center;justify-content:center;min-height:100vh;padding:20px}
    .login-card{width:100%;max-width:400px;background:var(--surface);border:1px solid var(--border);border-radius:16px;padding:32px}
    .login-card .logo{justify-content:center;border:0;margin-bottom:8px;padding:0}
    .login-card .btn{width:100%;justify-content:center;margin-top:8px}
    .login-error{color:var(--danger);font-weight:600;font-size:.9rem;margin-bottom:14px}
  </style>
</head>
<body>
  <form method="post" class="login-card">
    <div class="logo"><div class="logo-icon"><i class="fas fa-bus"></i></div>Edu<span>Bus</span></div>
    <p style="text-align:center;color:var(--text2);font-size:.9rem;margin-bottom:22px">
      <?= $setup ? 'Première utilisation : créez le compte administrateur' : 'Espace administrateur' ?>
    </p>
    <?php if ($error): ?><div class="login-error" role="alert"><?= $e($error) ?></div><?php endif; ?>
    <?php if ($setup): ?>
      <div class="form-group"><label class="form-label" for="nomadmin">Nom</label>
        <input class="form-control" id="nomadmin" name="nomadmin" value="<?= $e($nom) ?>" required autofocus></div>
    <?php endif; ?>
    <div class="form-group"><label class="form-label" for="email">Email</label>
      <input class="form-control" id="email" type="email" name="email" value="<?= $e($email) ?>" autocomplete="username" required></div>
    <div class="form-group"><label class="form-label" for="password">Mot de passe</label>
      <input class="form-control" id="password" type="password" name="password" autocomplete="<?= $setup ? 'new-password' : 'current-password' ?>" required></div>
    <?php if ($setup): ?>
      <div class="form-group"><label class="form-label" for="password2">Confirmer le mot de passe</label>
        <input class="form-control" id="password2" type="password" name="password2" autocomplete="new-password" required></div>
    <?php endif; ?>
    <button class="btn btn-primary"><?= $setup ? 'Créer le compte' : 'Se connecter' ?></button>
  </form>
</body>
</html>
