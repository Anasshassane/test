<?php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/functions.php';
$config = require __DIR__ . '/../src/config.php';
start_secure_session($config['app']['session_name']);

// Rediriger si déjà connecté
if (is_logged_in()) redirect($config['app']['base_url'] . '/dashboard.php');

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email invalide.';
    if ($password === '')                            $errors[] = 'Mot de passe requis.';

    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT id, password_hash FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $row = $stmt->fetch();

        // Timing constant : on vérifie le hash même si l'utilisateur n'existe pas
        $hash = $row['password_hash'] ?? '$2y$10$InvalidHashToPreventTimingAttack000000000000000000000';
        if ($row && password_verify($password, $hash)) {
            $_SESSION['user_id'] = $row['id'];
            session_regenerate_id(true); // Empêche la fixation de session
            redirect($config['app']['base_url'] . '/dashboard.php');
        } else {
            // Message générique : ne pas indiquer si c'est l'email ou le mot de passe
            $errors[] = 'Identifiants incorrects.';
        }
    }
}

$csrf = csrf_token();
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Connexion — Budget App</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <main class="container container--narrow">
    <h1>Connexion</h1>

    <?php if (!empty($errors)): ?>
      <div class="errors" role="alert">
        <?php foreach ($errors as $err): ?><p><?= e($err) ?></p><?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="post" action="" autocomplete="on">
      <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
      <label>Adresse e-mail
        <input type="email" name="email" autocomplete="email" required
               value="<?= e($_POST['email'] ?? '') ?>">
      </label>
      <label>Mot de passe
        <input type="password" name="password" autocomplete="current-password" required>
      </label>
      <button type="submit">Se connecter</button>
    </form>
    <p>Pas encore inscrit ? <a href="register.php">Créer un compte</a></p>
  </main>
</body>
</html>
