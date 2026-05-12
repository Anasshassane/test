<?php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/functions.php';
$config = require __DIR__ . '/../src/config.php';
start_secure_session($config['app']['session_name']);
if (!is_logged_in()) redirect('login.php');

$user   = current_user($pdo);
$userId = $user['id'];

$errors = [];

// ── Ajout catégorie ──────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    csrf_verify();
    $name  = trim($_POST['name'] ?? '');
    $color = trim($_POST['color'] ?? '#cccccc');

    if ($name === '') $errors[] = 'Le nom est requis.';
    if (mb_strlen($name) > 100) $errors[] = 'Nom trop long (100 caractères max).';
    // Validation format couleur hexadécimale
    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
        $color = '#cccccc'; // valeur par défaut si invalide
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('INSERT INTO categories (name, color, user_id) VALUES (?, ?, ?)');
        $stmt->execute([$name, $color, $userId]);
        redirect('categories.php');
    }
}

// ── Suppression catégorie ────────────────────────────────────────────────────
// CORRECTION : suppression via POST+CSRF, plus via GET (vulnérable au CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    csrf_verify();
    $id = (int)($_POST['category_id'] ?? 0);
    $stmt = $pdo->prepare('DELETE FROM categories WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $userId]);
    redirect('categories.php');
}

// ── Liste ────────────────────────────────────────────────────────────────────
$stmt = $pdo->prepare(
    'SELECT c.*, COUNT(t.id) AS usage_count
     FROM categories c
     LEFT JOIN transactions t ON t.category_id = c.id AND t.user_id = c.user_id
     WHERE c.user_id = ?
     GROUP BY c.id
     ORDER BY c.name'
);
$stmt->execute([$userId]);
$categories = $stmt->fetchAll();

$csrf = csrf_token();
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Catégories — Budget App</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <header class="site-header">
    <span class="site-title">Budget App</span>
    <nav>
      <a href="dashboard.php">Tableau de bord</a>
      <a href="transactions.php">Transactions</a>
      <a href="categories.php" class="active">Catégories</a>
      <a href="budgets.php">Budgets</a>
      <a href="goals.php">Objectifs</a>
      <a href="export.php">Export</a>
      <a href="profile.php">Profil</a>
      <a href="logout.php">Déconnexion</a>
    </nav>
  </header>

  <main class="container">

    <section class="card-section">
      <h2>Ajouter une catégorie</h2>

      <?php if (!empty($errors)): ?>
        <div class="errors" role="alert">
          <?php foreach ($errors as $err): ?>
            <p><?= e($err) ?></p>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <form method="post" action="">
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
        <label>Nom
          <input type="text" name="name" maxlength="100" required
                 value="<?= e($_POST['name'] ?? '') ?>">
        </label>
        <label>Couleur
          <input type="color" name="color" value="<?= e($_POST['color'] ?? '#3498db') ?>">
        </label>
        <button type="submit">Ajouter</button>
      </form>
    </section>

    <section>
      <h2>Mes catégories (<?= count($categories) ?>)</h2>
      <?php if (empty($categories)): ?>
        <p class="muted">Aucune catégorie créée pour l'instant.</p>
      <?php else: ?>
      <table>
        <thead>
          <tr>
            <th>Couleur</th>
            <th>Nom</th>
            <th>Utilisations</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($categories as $c): ?>
            <tr>
              <td>
                <span class="color-swatch" style="background:<?= e($c['color']) ?>"></span>
                <code><?= e($c['color']) ?></code>
              </td>
              <td><?= e($c['name']) ?></td>
              <td><?= (int)$c['usage_count'] ?> transaction(s)</td>
              <td>
                <?php if ((int)$c['usage_count'] === 0): ?>
                  <form method="post" action=""
                        onsubmit="return confirm('Supprimer la catégorie « <?= e($c['name']) ?> » ?')">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="category_id" value="<?= e($c['id']) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                    <button type="submit" class="btn-danger btn-sm">Supprimer</button>
                  </form>
                <?php else: ?>
                  <span class="muted" title="Suppression impossible : catégorie utilisée">—</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </section>

  </main>
</body>
</html>
