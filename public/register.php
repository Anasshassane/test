<?php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/functions.php';
$config = require __DIR__ . '/../src/config.php';
start_secure_session($config['app']['session_name']);

if (is_logged_in()) redirect($config['app']['base_url'] . '/dashboard.php');

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $firstName        = trim($_POST['first_name'] ?? '');
    $lastName         = trim($_POST['last_name'] ?? '');
    $email            = trim($_POST['email'] ?? '');
    $password         = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';

    $fullName = trim($firstName . ' ' . $lastName);

    if ($firstName === '' || $lastName === '')       $errors[] = 'Le prénom et le nom sont requis.';
    if (mb_strlen($fullName) > 100)                  $errors[] = 'Nom complet trop long.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email invalide.';
    if (strlen($password) < 8)                      $errors[] = 'Mot de passe trop court (8 caractères min).';
    if ($password !== $password_confirm)            $errors[] = 'Les mots de passe ne correspondent pas.';

    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'Cet email est déjà utilisé.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO users (first_name, last_name, email, password_hash) VALUES (?, ?, ?, ?)');
            $stmt->execute([$firstName, $lastName, $email, $hash]);
            $userId = (int)$pdo->lastInsertId();
            $_SESSION['user_id'] = $userId;
            session_regenerate_id(true);
            redirect($config['app']['base_url'] . '/dashboard.php');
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
  <title>Inscription — Budget App</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <main class="container container--narrow">
    <h1>Créer un compte</h1>

    <?php if (!empty($errors)): ?>
      <div class="errors" role="alert">
        <?php foreach ($errors as $err): ?><p><?= e($err) ?></p><?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="post" action="" autocomplete="on">
      <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
      <div class="form-row">
        <label>Prénom
          <input type="text" name="first_name" maxlength="50" autocomplete="given-name" required
                 value="<?= e($_POST['first_name'] ?? '') ?>">
        </label>
        <label>Nom
          <input type="text" name="last_name" maxlength="50" autocomplete="family-name" required
                 value="<?= e($_POST['last_name'] ?? '') ?>">
        </label>
      </div>
      <label>Adresse e-mail
        <input type="email" name="email" autocomplete="email" required
               value="<?= e($_POST['email'] ?? '') ?>">
      </label>
      <label>Mot de passe <small>(8 caractères min.)</small>
        <input type="password" name="password" autocomplete="new-password" required minlength="8">
      </label>
      <label>Confirmer le mot de passe
        <input type="password" name="password_confirm" autocomplete="new-password" required minlength="8">
      </label>
      <button type="submit">S'inscrire</button>
    </form>
    <p>Déjà inscrit ? <a href="login.php">Se connecter</a></p>
  </main>
</body>
</html>
