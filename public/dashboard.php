<?php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/functions.php';
$config = require __DIR__ . '/../src/config.php';
start_secure_session($config['app']['session_name']);
if (!is_logged_in()) redirect('login.php');

$user   = current_user($pdo);
$userId = $user['id'];

$startOfMonth = date('Y-m-01');
$endOfMonth   = date('Y-m-t');

// Revenus du mois
$stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM transactions WHERE user_id = ? AND type = 'income' AND date BETWEEN ? AND ?");
$stmt->execute([$userId, $startOfMonth, $endOfMonth]);
$totalIncome = (float)$stmt->fetchColumn();

// Dépenses du mois
$stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM transactions WHERE user_id = ? AND type = 'expense' AND date BETWEEN ? AND ?");
$stmt->execute([$userId, $startOfMonth, $endOfMonth]);
$totalExpense = (float)$stmt->fetchColumn();

$balance = $totalIncome - $totalExpense;

// Dépenses par catégorie pour le graphique
// CORRECTION GROUP BY : inclure c.name et c.color dans le GROUP BY (conformité SQL strict)
$stmt = $pdo->prepare(
    "SELECT COALESCE(c.name, 'Sans catégorie') AS name,
            COALESCE(c.color, '#cccccc') AS color,
            SUM(t.amount) AS total
     FROM transactions t
     LEFT JOIN categories c ON t.category_id = c.id
     WHERE t.user_id = ? AND t.type = 'expense' AND t.date BETWEEN ? AND ?
     GROUP BY t.category_id, c.name, c.color
     ORDER BY total DESC"
);
$stmt->execute([$userId, $startOfMonth, $endOfMonth]);
$categoriesData = $stmt->fetchAll();

// Budgets actifs en alerte (>= 80 %)
$stmt = $pdo->prepare(
    'SELECT b.*, c.name AS category_name FROM budgets b
     LEFT JOIN categories c ON b.category_id = c.id
     WHERE b.user_id = ? AND b.period_start <= CURDATE() AND b.period_end >= CURDATE()'
);
$stmt->execute([$userId]);
$activeBudgets = $stmt->fetchAll();

foreach ($activeBudgets as &$b) {
    if ($b['category_id'] !== null) {
        $q = $pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM transactions WHERE user_id=? AND type="expense" AND date BETWEEN ? AND ? AND category_id=?');
        $q->execute([$userId, $b['period_start'], $b['period_end'], $b['category_id']]);
    } else {
        $q = $pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM transactions WHERE user_id=? AND type="expense" AND date BETWEEN ? AND ?');
        $q->execute([$userId, $b['period_start'], $b['period_end']]);
    }
    $b['spent']    = (float)$q->fetchColumn();
    $b['progress'] = $b['limit_amount'] > 0 ? round(($b['spent'] / $b['limit_amount']) * 100, 1) : 0;
}
unset($b);
$alertBudgets = array_filter($activeBudgets, fn($b) => $b['progress'] >= 80);

// 5 dernières transactions
$stmt = $pdo->prepare(
    'SELECT t.*, c.name AS category_name FROM transactions t
     LEFT JOIN categories c ON t.category_id = c.id
     WHERE t.user_id = ?
     ORDER BY t.date DESC, t.id DESC
     LIMIT 5'
);
$stmt->execute([$userId]);
$recentTransactions = $stmt->fetchAll();

// Objectifs d'épargne actifs (non terminés)
$stmt = $pdo->prepare(
    'SELECT * FROM savings_goals WHERE user_id = ? AND current_amount < target_amount
     ORDER BY
     CASE WHEN deadline IS NOT NULL THEN DATEDIFF(deadline, CURDATE()) ELSE 9999 END ASC,
     created_at DESC
     LIMIT 3'
);
$stmt->execute([$userId]);
$activeGoals = $stmt->fetchAll();
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Tableau de bord — Budget App</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
</head>
<body>
  <header class="site-header">
    <span class="site-title">Budget App</span>
    <nav>
      <a href="dashboard.php" class="active">Tableau de bord</a>
      <a href="transactions.php">Transactions</a>
      <a href="categories.php">Catégories</a>
      <a href="budgets.php">Budgets</a>
      <a href="goals.php">Objectifs</a>
      <a href="export.php">Export</a>
      <a href="profile.php">Profil</a>
      <a href="logout.php">Déconnexion</a>
    </nav>
  </header>

  <main class="container">

    <h1>Bonjour, <?= e($user['name']) ?> 👋</h1>
    <!-- Actions rapides -->
    <section class="quick-actions">
      <h2>Actions rapides</h2>
      <div class="actions-grid">
        <a href="transactions.php" class="action-card">
          <i class="fas fa-plus-circle"></i>
          <span>Ajouter une transaction</span>
        </a>
        <a href="categories.php" class="action-card">
          <i class="fas fa-tags"></i>
          <span>Gérer les catégories</span>
        </a>
        <a href="budgets.php" class="action-card">
          <i class="fas fa-chart-pie"></i>
          <span>Créer un budget</span>
        </a>
        <a href="goals.php" class="action-card">
          <i class="fas fa-bullseye"></i>
          <span>Définir un objectif</span>
        </a>
        </a>
      </div>
    </section>

    <!-- Résumé financier -->
    <section class="summary">
      <div class="card">
        <h3>Solde</h3>
        <p class="big <?= $balance >= 0 ? 'income-tag' : 'expense-tag' ?>">
          <?= number_format($balance, 2, ',', ' ') ?> <?= e($user['currency']) ?>
        </p>
      </div>
      <div class="card">
        <h3>Revenus</h3>
        <p class="income-tag"><?= number_format($totalIncome, 2, ',', ' ') ?> <?= e($user['currency']) ?></p>
      </div>
      <div class="card">
        <h3>Dépenses</h3>
        <p class="expense-tag"><?= number_format($totalExpense, 2, ',', ' ') ?> <?= e($user['currency']) ?></p>
      </div>
    </section>

    <!-- Alertes budgets -->
    <?php if (!empty($alertBudgets)): ?>
    <section>
      <h2>⚠ Alertes budgets</h2>
      <?php foreach ($alertBudgets as $b): ?>
        <div class="budget-alert">
          <strong><?= e($b['category_name'] ?? 'Toutes catégories') ?></strong> :
          <?= e($b['progress']) ?>% utilisé
          (<?= number_format($b['spent'], 2, ',', ' ') ?> / <?= number_format($b['limit_amount'], 2, ',', ' ') ?> <?= e($user['currency']) ?>)
          <?= $b['progress'] > 100 ? ' — <span class="alert">Dépassé !</span>' : '' ?>
        </div>
      <?php endforeach; ?>
    </section>
    <?php endif; ?>

    <!-- Objectifs d'épargne actifs -->
    <?php if (!empty($activeGoals)): ?>
    <section>
      <h2>🎯 Objectifs d'épargne</h2>
      <div class="goals-preview">
        <?php foreach ($activeGoals as $goal): ?>
          <?php
          $progress = $goal['target_amount'] > 0 ? min(100, ($goal['current_amount'] / $goal['target_amount']) * 100) : 0;
          $remaining = $goal['target_amount'] - $goal['current_amount'];
          ?>
          <div class="goal-preview">
            <div class="goal-preview-header">
              <span class="goal-icon"><?= e($goal['icon']) ?></span>
              <span class="goal-title"><?= e($goal['name']) ?></span>
            </div>
            <div class="goal-preview-progress">
              <div class="progress-bar">
                <div class="progress-fill" style="width: <?= $progress ?>%"></div>
              </div>
              <div class="progress-text">
                <span class="progress-current">
                  <?= number_format($goal['current_amount'], 0, ',', ' ') ?> / <?= number_format($goal['target_amount'], 0, ',', ' ') ?> <?= e($user['currency']) ?>
                </span>
                <span class="progress-percent"><?= number_format($progress, 1) ?>%</span>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <div style="text-align: center; margin-top: 1rem;">
        <a href="goals.php" class="btn btn-outline">Voir tous les objectifs</a>
      </div>
    </section>
    <?php endif; ?>

    <div class="dashboard-grid">

      <!-- Graphique dépenses par catégorie -->
      <section>
        <h2>Dépenses par catégorie</h2>
        <?php if (empty($categoriesData)): ?>
          <p class="muted">Aucune dépense ce mois-ci.</p>
        <?php else: ?>
          <div style="max-width:360px; margin:auto;">
            <canvas id="expensesChart" aria-label="Dépenses par catégorie" role="img">
              Graphique des dépenses par catégorie.
            </canvas>
          </div>
        <?php endif; ?>
      </section>

      <!-- Transactions récentes -->
      <section>
        <h2>Dernières transactions</h2>
        <?php if (empty($recentTransactions)): ?>
          <p class="muted">Aucune transaction enregistrée.</p>
        <?php else: ?>
        <table>
          <thead><tr><th>Date</th><th>Type</th><th>Montant</th><th>Catégorie</th></tr></thead>
          <tbody>
            <?php foreach ($recentTransactions as $t): ?>
              <tr class="<?= $t['type'] === 'income' ? 'row-income' : 'row-expense' ?>">
                <td><?= e($t['date']) ?></td>
                <td><?= $t['type'] === 'income' ? 'Revenu' : 'Dépense' ?></td>
                <td><?= number_format((float)$t['amount'], 2, ',', ' ') ?> <?= e($user['currency']) ?></td>
                <td><?= e($t['category_name'] ?? '—') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <div style="text-align: center; margin-top: 1.5rem;">
          <a href="transactions.php" class="btn btn-outline" style="display: inline-flex; align-items: center; gap: 0.5rem;">
            <i class="fas fa-list"></i>
            Voir toutes les transactions
            <i class="fas fa-arrow-right"></i>
          </a>
        </div>
        <?php endif; ?>
      </section>

    </div>
  </main>

  <?php if (!empty($categoriesData)): ?>
  <script>
    const labels = <?= json_encode(array_column($categoriesData, 'name'), JSON_UNESCAPED_UNICODE) ?>;
    const data   = <?= json_encode(array_map(fn($r) => (float)$r['total'], $categoriesData)) ?>;
    const colors = <?= json_encode(array_column($categoriesData, 'color')) ?>;

    new Chart(document.getElementById('expensesChart'), {
      type: 'doughnut',
      data: {
        labels,
        datasets: [{ data, backgroundColor: colors, borderWidth: 2 }]
      },
      options: {
        responsive: true,
        plugins: {
          legend: { position: 'bottom' },
          tooltip: {
            callbacks: {
              label: ctx => ` ${ctx.label} : ${ctx.parsed.toLocaleString('fr-FR', {minimumFractionDigits:2})} <?= e($user['currency']) ?>`
            }
          }
        }
      }
    });
  </script>
  <?php endif; ?>
</body>
</html>
