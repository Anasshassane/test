<?php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/functions.php';
$config = require __DIR__ . '/../src/config.php';
start_secure_session($config['app']['session_name']);
if (!is_logged_in()) redirect('login.php');

$user    = current_user($pdo);
$userId  = $user['id'];
$errors  = [];
$success = null;

// ── Mise à jour profil ───────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_profile') {
    csrf_verify();
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName  = trim($_POST['last_name'] ?? '');
    $currency  = strtoupper(trim($_POST['currency'] ?? 'EUR'));

    // Si la devise est vide, utiliser EUR par défaut
    if (empty($currency)) {
        $currency = 'EUR';
    }

    $fullName = trim($firstName . ' ' . $lastName);

    if ($firstName === '' || $lastName === '') $errors[] = 'Le prénom et le nom sont requis.';
    if (mb_strlen($fullName) > 100)            $errors[] = 'Nom complet trop long.';
    // Validation devise : seulement les valeurs autorisées
    $allowedCurrencies = ['EUR', 'USD', 'XOF'];
    if (!in_array($currency, $allowedCurrencies)) $errors[] = 'Devise invalide.';

    if (empty($errors)) {
        $stmt = $pdo->prepare('UPDATE users SET first_name = ?, last_name = ?, currency = ? WHERE id = ?');
        $stmt->execute([$firstName, $lastName, $currency, $userId]);
        $success = 'Profil mis à jour.';
        $user    = current_user($pdo);
    }
}

// ── Changement de mot de passe ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'change_password') {
    csrf_verify();
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password']     ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (strlen($new) < 8)    $errors[] = 'Nouveau mot de passe trop court (8 caractères min).';
    if ($new !== $confirm)   $errors[] = 'Les mots de passe ne correspondent pas.';

    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        if (!$row || !password_verify($current, $row['password_hash'])) {
            $errors[] = 'Mot de passe actuel incorrect.';
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $stmt->execute([$hash, $userId]);
            $success = 'Mot de passe modifié avec succès.';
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
  <title>Profil — Budget App</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <header class="site-header">
    <span class="site-title">Budget App</span>
    <nav>
      <a href="dashboard.php">Tableau de bord</a>
      <a href="transactions.php">Transactions</a>
      <a href="categories.php">Catégories</a>
      <a href="budgets.php">Budgets</a>
      <a href="goals.php">Objectifs</a>
      <a href="export.php">Export</a>
      <a href="profile.php" class="active">Profil</a>
      <a href="logout.php">Déconnexion</a>
    </nav>
  </header>

  <main class="container">

    <?php if ($success): ?>
      <div class="success" role="status"><?= e($success) ?></div>
    <?php endif; ?>
    <?php if (!empty($errors)): ?>
      <div class="errors" role="alert">
        <?php foreach ($errors as $err): ?><p><?= e($err) ?></p><?php endforeach; ?>
      </div>
    <?php endif; ?>

    <section class="card-section">
      <h2>Informations personnelles</h2>
      <form method="post" action="">
        <input type="hidden" name="action" value="update_profile">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
        <div class="form-row">
          <label>Prénom
            <input type="text" name="first_name" maxlength="50" required
                   value="<?= e($user['first_name'] ?? '') ?>">
          </label>
          <label>Nom
            <input type="text" name="last_name" maxlength="50" required
                   value="<?= e($user['last_name'] ?? '') ?>">
          </label>
        </div>
        <label>Devise
          <select name="currency" required>
            <option value="EUR" <?= ($user['currency'] ?? 'EUR') === 'EUR' ? 'selected' : '' ?>>EUR (€)</option>
            <option value="USD" <?= ($user['currency'] ?? 'EUR') === 'USD' ? 'selected' : '' ?>>USD ($)</option>
            <option value="XOF" <?= ($user['currency'] ?? 'EUR') === 'XOF' ? 'selected' : '' ?>>F CFA (Franc CFA)</option>
          </select>
        </label>
        <button type="submit">Enregistrer</button>
      </form>
    </section>

    <section class="card-section">
      <h2>Changer le mot de passe</h2>
      <form method="post" action="" autocomplete="off">
        <input type="hidden" name="action" value="change_password">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
        <label>Mot de passe actuel
          <input type="password" name="current_password" autocomplete="current-password" required>
        </label>
        <label>Nouveau mot de passe <small>(8 caractères min.)</small>
          <input type="password" name="new_password" autocomplete="new-password" required minlength="8">
        </label>
        <label>Confirmer le nouveau mot de passe
          <input type="password" name="confirm_password" autocomplete="new-password" required minlength="8">
        </label>
        <button type="submit">Modifier</button>
      </form>
    </section>

  </main>
</body>
</html>
