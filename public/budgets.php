<?php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/functions.php';
$config = require __DIR__ . '/../src/config.php';
start_secure_session($config['app']['session_name']);
if (!is_logged_in()) redirect('login.php');

$user   = current_user($pdo);
$userId = $user['id'];

// Catégories de l'utilisateur
$stmt = $pdo->prepare('SELECT id, name FROM categories WHERE user_id = ? ORDER BY name');
$stmt->execute([$userId]);
$categories = $stmt->fetchAll();

// ── Ajout budget ────────────────────────────────────────────────────────────
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    csrf_verify();

    $limit       = parse_amount($_POST['limit_amount'] ?? '0');
    $start       = parse_date($_POST['period_start'] ?? '');
    $end         = parse_date($_POST['period_end'] ?? '');
    $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;

    if ($limit === false)  $errors[] = 'Montant limite invalide.';
    if ($start === null)   $errors[] = 'Date de début invalide.';
    if ($end === null)     $errors[] = 'Date de fin invalide.';
    if ($start && $end && $start > $end) $errors[] = 'La date de début doit être antérieure à la date de fin.';

    // Vérifier que category_id appartient bien à l'utilisateur (si fourni)
    if ($category_id !== null) {
        $chk = $pdo->prepare('SELECT id FROM categories WHERE id = ? AND user_id = ?');
        $chk->execute([$category_id, $userId]);
        if (!$chk->fetch()) {
            $errors[] = 'Catégorie invalide.';
            $category_id = null;
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'INSERT INTO budgets (limit_amount, period_start, period_end, category_id, user_id)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$limit, $start, $end, $category_id, $userId]);
        redirect('budgets.php');
    }
}

// ── Suppression budget ───────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    csrf_verify();
    $id = (int)($_POST['budget_id'] ?? 0);
    $stmt = $pdo->prepare('DELETE FROM budgets WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $userId]);
    redirect('budgets.php');
}

// ── Liste des budgets ────────────────────────────────────────────────────────
$stmt = $pdo->prepare(
    'SELECT b.*, c.name AS category_name
     FROM budgets b
     LEFT JOIN categories c ON b.category_id = c.id
     WHERE b.user_id = ?
     ORDER BY b.period_start DESC'
);
$stmt->execute([$userId]);
$budgets = $stmt->fetchAll();

// Calcul du suivi pour chaque budget
// CORRECTION : plus de concaténation SQL — requête entièrement paramétrée
foreach ($budgets as &$b) {
    if ($b['category_id'] !== null) {
        $q = $pdo->prepare(
            'SELECT COALESCE(SUM(amount), 0)
             FROM transactions
             WHERE user_id = ? AND type = "expense"
               AND date BETWEEN ? AND ?
               AND category_id = ?'
        );
        $q->execute([$userId, $b['period_start'], $b['period_end'], $b['category_id']]);
    } else {
        $q = $pdo->prepare(
            'SELECT COALESCE(SUM(amount), 0)
             FROM transactions
             WHERE user_id = ? AND type = "expense"
               AND date BETWEEN ? AND ?'
        );
        $q->execute([$userId, $b['period_start'], $b['period_end']]);
    }
    $spent          = (float)$q->fetchColumn();
    $b['spent']     = $spent;
    $b['remaining'] = $b['limit_amount'] - $spent;
    $b['progress']  = $b['limit_amount'] > 0
        ? min(100, round(($spent / $b['limit_amount']) * 100, 1))
        : 0;
}
unset($b);

$csrf = csrf_token();
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Budgets — Budget App</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <header class="site-header">
    <span class="site-title">Budget App</span>
    <nav>
      <a href="dashboard.php">Tableau de bord</a>
      <a href="transactions.php">Transactions</a>
      <a href="categories.php">Catégories</a>
      <a href="budgets.php" class="active">Budgets</a>
      <a href="goals.php">Objectifs</a>
      <a href="export.php">Export</a>
      <a href="profile.php">Profil</a>
      <a href="logout.php">Déconnexion</a>
    </nav>
  </header>

  <main class="container">

    <section class="card-section">
      <h2>Définir un budget</h2>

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

        <label>Montant limite (<?= e($user['currency']) ?>)
          <input type="text" name="limit_amount" placeholder="ex : 500" required
                 value="<?= e($_POST['limit_amount'] ?? '') ?>">
        </label>
        <label>Période début
          <input type="date" name="period_start" required
                 value="<?= e($_POST['period_start'] ?? '') ?>">
        </label>
        <label>Période fin
          <input type="date" name="period_end" required
                 value="<?= e($_POST['period_end'] ?? '') ?>">
        </label>
        <label>Catégorie (optionnel)
          <select name="category_id">
            <option value="">— Toutes les catégories —</option>
            <?php foreach ($categories as $c): ?>
              <option value="<?= e($c['id']) ?>"><?= e($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <button type="submit">Créer le budget</button>
      </form>
    </section>

    <section>
      <h2>Suivi des budgets</h2>

      <?php if (empty($budgets)): ?>
        <p class="muted">Aucun budget défini pour l'instant.</p>
      <?php endif; ?>

      <?php foreach ($budgets as $b): ?>
        <div class="budget-card <?= $b['spent'] > $b['limit_amount'] ? 'budget-over' : '' ?>">
          <div class="budget-card-header">
            <h3><?= e($b['category_name'] ?? 'Toutes catégories') ?></h3>
            <small><?= e($b['period_start']) ?> → <?= e($b['period_end']) ?></small>
          </div>
          <p>
            Limite : <strong><?= number_format($b['limit_amount'], 2, ',', ' ') ?> <?= e($user['currency']) ?></strong>
            &nbsp;|&nbsp; Dépensé : <strong><?= number_format($b['spent'], 2, ',', ' ') ?> <?= e($user['currency']) ?></strong>
            &nbsp;|&nbsp; Restant : <strong><?= number_format($b['remaining'], 2, ',', ' ') ?> <?= e($user['currency']) ?></strong>
          </p>
          <div class="progress-bar" role="progressbar"
               aria-valuenow="<?= e($b['progress']) ?>" aria-valuemin="0" aria-valuemax="100">
            <div class="progress-fill <?= $b['progress'] >= 100 ? 'over' : ($b['progress'] >= 80 ? 'warn' : '') ?>"
                 style="width:<?= e($b['progress']) ?>%"></div>
          </div>
          <p class="progress-label"><?= e($b['progress']) ?>%</p>
          <?php if ($b['spent'] > $b['limit_amount']): ?>
            <p class="alert" role="alert">⚠ Budget dépassé !</p>
          <?php endif; ?>

          <form method="post" action="" style="margin-top:8px;"
                onsubmit="return confirm('Supprimer ce budget ?')">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="budget_id" value="<?= e($b['id']) ?>">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <button type="submit" class="btn-danger">Supprimer</button>
          </form>
        </div>
      <?php endforeach; ?>
    </section>

  </main>
</body>
</html>
