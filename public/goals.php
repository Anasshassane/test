<?php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/functions.php';
$config = require __DIR__ . '/../src/config.php';
start_secure_session($config['app']['session_name']);
if (!is_logged_in()) redirect('login.php');

$user   = current_user($pdo);
$userId = $user['id'];

$errors = [];

// ── Ajout objectif ──────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    csrf_verify();

    $name = trim($_POST['name'] ?? '');
    $target = parse_amount($_POST['target_amount'] ?? '0');
    $currentAmount = trim($_POST['current_amount'] ?? '0');
    $currentAmount = str_replace(',', '.', $currentAmount);
    $current = $currentAmount === '' || !is_numeric($currentAmount) ? false : (float)$currentAmount;
    $deadline = !empty($_POST['deadline']) ? parse_date($_POST['deadline']) : null;
    $icon = trim($_POST['icon'] ?? '🎯');

    if ($name === '') $errors[] = 'Le nom est requis.';
    if ($target === false || $target <= 0) $errors[] = 'Montant cible invalide.';
    if ($current === false || $current < 0) $errors[] = 'Montant actuel invalide.';
    if ($current > $target) $errors[] = 'Le montant actuel ne peut pas dépasser la cible.';

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'INSERT INTO savings_goals (name, target_amount, current_amount, deadline, icon, user_id)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$name, $target, $current, $deadline, $icon, $userId]);
        redirect('goals.php');
    }
}

// ── Mise à jour progression ─────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update') {
    csrf_verify();

    $id = (int)($_POST['goal_id'] ?? 0);
    $amount = parse_amount($_POST['amount'] ?? '0');

    if ($amount === false || $amount <= 0) $errors[] = 'Montant invalide.';

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'UPDATE savings_goals SET current_amount = current_amount + ? WHERE id = ? AND user_id = ?'
        );
        $stmt->execute([$amount, $id, $userId]);
        redirect('goals.php');
    }
}

// ── Suppression objectif ────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    csrf_verify();

    $id = (int)($_POST['goal_id'] ?? 0);
    $stmt = $pdo->prepare('DELETE FROM savings_goals WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $userId]);
    redirect('goals.php');
}

// ── Liste objectifs ─────────────────────────────────────────────────────────
$stmt = $pdo->prepare(
    'SELECT * FROM savings_goals WHERE user_id = ? ORDER BY
     CASE WHEN deadline IS NOT NULL THEN DATEDIFF(deadline, CURDATE()) ELSE 9999 END ASC,
     created_at DESC'
);
$stmt->execute([$userId]);
$goals = $stmt->fetchAll();

$csrf = csrf_token();
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Objectifs d'épargne — Budget App</title>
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
      <a href="goals.php" class="active">Objectifs</a>
      <a href="export.php">Export</a>
      <a href="profile.php">Profil</a>
      <a href="logout.php">Déconnexion</a>
    </nav>
  </header>

  <main class="container">
    <section class="card-section">
      <h1>🎯 Objectifs d'épargne</h1>
      <p class="section-sub">Définissez vos objectifs financiers et suivez vos progrès</p>
    </section>

    <!-- Ajouter un objectif -->
    <section class="card-section">
      <h2>Ajouter un objectif</h2>

      <?php if (!empty($errors)): ?>
        <div class="errors" role="alert">
          <?php foreach ($errors as $err): ?><p><?= e($err) ?></p><?php endforeach; ?>
        </div>
      <?php endif; ?>

      <form method="post" action="">
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">

        <div class="form-row">
          <label>Nom de l'objectif
            <input type="text" name="name" placeholder="ex: Voyage à Paris" required
                   value="<?= e($_POST['name'] ?? '') ?>">
          </label>
          <label>Montant cible (<?= e($user['currency']) ?>)
            <input type="text" name="target_amount" placeholder="ex: 2000,00" required
                   value="<?= e($_POST['target_amount'] ?? '') ?>">
          </label>
          <label>Montant actuel (<?= e($user['currency']) ?>)
            <input type="text" name="current_amount" placeholder="ex: 500,00"
                   value="<?= e($_POST['current_amount'] ?? '0') ?>">
          </label>
        </div>
        <div class="form-row">
          <label>Date limite (optionnel)
            <input type="date" name="deadline"
                   value="<?= e($_POST['deadline'] ?? '') ?>">
          </label>
          <label>Emoji
            <input type="text" name="icon" placeholder="🎯"
                   value="<?= e($_POST['icon'] ?? '🎯') ?>" maxlength="10">
          </label>
        </div>

        <button type="submit" class="btn">Créer l'objectif</button>
      </form>
    </section>

    <!-- Liste des objectifs -->
    <section class="card-section">
      <h2>Vos objectifs</h2>

      <?php if (empty($goals)): ?>
        <div class="empty-state">
          <div class="empty-icon">🎯</div>
          <h3>Aucun objectif défini</h3>
          <p>Créez votre premier objectif d'épargne pour commencer à suivre vos progrès !</p>
        </div>
      <?php else: ?>
        <div class="goals-grid">
          <?php foreach ($goals as $goal): ?>
            <?php
            $progress = $goal['target_amount'] > 0 ? min(100, ($goal['current_amount'] / $goal['target_amount']) * 100) : 0;
            $remaining = $goal['target_amount'] - $goal['current_amount'];
            $isCompleted = $goal['current_amount'] >= $goal['target_amount'];
            $daysLeft = $goal['deadline'] ? max(0, (strtotime($goal['deadline']) - time()) / (60*60*24)) : null;
            ?>

            <div class="goal-card <?= $isCompleted ? 'completed' : '' ?>">
              <div class="goal-header">
                <div class="goal-icon"><?= e($goal['icon']) ?></div>
                <div class="goal-actions">
                  <form method="post" action="" style="display:inline;">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="goal_id" value="<?= $goal['id'] ?>">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                    <button type="submit" class="btn-danger btn-sm"
                            onclick="return confirm('Supprimer cet objectif ?')">×</button>
                  </form>
                </div>
              </div>

              <h3 class="goal-title"><?= e($goal['name']) ?></h3>

              <div class="goal-progress">
                <div class="progress-bar">
                  <div class="progress-fill" style="width: <?= $progress ?>%"></div>
                </div>
                <div class="progress-text">
                  <span class="progress-current">
                    <?= number_format($goal['current_amount'], 2, ',', ' ') ?> <?= e($user['currency']) ?>
                  </span>
                  <span class="progress-target">
                    / <?= number_format($goal['target_amount'], 2, ',', ' ') ?> <?= e($user['currency']) ?>
                  </span>
                </div>
                <div class="progress-percent"><?= number_format($progress, 1) ?>%</div>
              </div>

              <?php if (!$isCompleted): ?>
                <div class="goal-remaining">
                  <strong><?= number_format($remaining, 2, ',', ' ') ?> <?= e($user['currency']) ?></strong> restants
                </div>

                <?php if ($daysLeft !== null): ?>
                  <div class="goal-deadline">
                    <i class="fas fa-clock"></i>
                    <?= $daysLeft > 0 ? round($daysLeft) . ' jours restants' : 'Échéance dépassée' ?>
                  </div>
                <?php endif; ?>

                <!-- Ajouter de l'argent -->
                <form method="post" action="" class="goal-contribute">
                  <input type="hidden" name="action" value="update">
                  <input type="hidden" name="goal_id" value="<?= $goal['id'] ?>">
                  <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                  <div class="form-row">
                    <input type="text" name="amount" placeholder="Montant" required>
                    <button type="submit" class="btn btn-sm">Ajouter</button>
                  </div>
                </form>
              <?php else: ?>
                <div class="goal-completed">
                  <i class="fas fa-check-circle"></i> Objectif atteint ! 🎉
                </div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  </main>

  <script src="assets/js/app.js"></script>
</body>
</html>