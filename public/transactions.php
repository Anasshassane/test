<?php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/functions.php';
$config = require __DIR__ . '/../src/config.php';
start_secure_session($config['app']['session_name']);
if (!is_logged_in()) redirect('login.php');

$user   = current_user($pdo);
$userId = $user['id'];

// Catégories de l'utilisateur
$stmt = $pdo->prepare('SELECT id, name, color FROM categories WHERE user_id = ? ORDER BY name');
$stmt->execute([$userId]);
$categories = $stmt->fetchAll();

$errors = [];

// ── Ajout transaction ────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    csrf_verify();

    $amount      = parse_amount($_POST['amount'] ?? '0');
    $type        = $_POST['type'] ?? 'expense';
    $date        = parse_date($_POST['date'] ?? '');
    $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    $note        = mb_substr(trim($_POST['note'] ?? ''), 0, 255);

    if ($amount === false)                             $errors[] = 'Montant invalide.';
    if (!in_array($type, ['income', 'expense'], true)) $errors[] = 'Type invalide.';
    if ($date === null)                                $errors[] = 'Date invalide.';

    // Vérifier que la catégorie appartient à l'utilisateur
    if ($category_id !== null) {
        $chk = $pdo->prepare('SELECT id FROM categories WHERE id = ? AND user_id = ?');
        $chk->execute([$category_id, $userId]);
        if (!$chk->fetch()) { $errors[] = 'Catégorie invalide.'; $category_id = null; }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'INSERT INTO transactions (amount, type, date, note, category_id, user_id)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$amount, $type, $date, $note, $category_id, $userId]);
        redirect('transactions.php');
    }
}

// ── Suppression transaction ───────────────────────────────────────────────────
// CORRECTION : via POST+CSRF, plus via GET (vulnérable au CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    csrf_verify();
    $id = (int)($_POST['transaction_id'] ?? 0);
    $stmt = $pdo->prepare('DELETE FROM transactions WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $userId]);
    redirect('transactions.php');
}

// ── Liste transactions avec recherche et filtres ─────────────────────────────
$search = trim($_GET['search'] ?? '');
$type_filter = $_GET['type'] ?? '';
$category_filter = (int)($_GET['category'] ?? 0);

// Construction de la requête avec filtres
$query = 'SELECT t.*, c.name AS category_name, c.color AS category_color
          FROM transactions t
          LEFT JOIN categories c ON t.category_id = c.id
          WHERE t.user_id = ?';
$params = [$userId];

if ($search !== '') {
    $query .= ' AND (t.note LIKE ? OR c.name LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}
if ($type_filter !== '' && in_array($type_filter, ['income', 'expense'])) {
    $query .= ' AND t.type = ?';
    $params[] = $type_filter;
}
if ($category_filter > 0) {
    $query .= ' AND t.category_id = ?';
    $params[] = $category_filter;
}

$query .= ' ORDER BY t.date DESC, t.id DESC';

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

// Totaux de la période
$totalIncome  = array_sum(array_column(array_filter($transactions, fn($t) => $t['type'] === 'income'),  'amount'));
$totalExpense = array_sum(array_column(array_filter($transactions, fn($t) => $t['type'] === 'expense'), 'amount'));

$csrf = csrf_token();
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Transactions — Budget App</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <header class="site-header">
    <span class="site-title">Budget App</span>
    <nav>
      <a href="dashboard.php">Tableau de bord</a>
      <a href="transactions.php" class="active">Transactions</a>
      <a href="categories.php">Catégories</a>
      <a href="budgets.php">Budgets</a>
      <a href="goals.php">Objectifs</a>
      <a href="export.php">Export</a>
      <a href="profile.php">Profil</a>
      <a href="logout.php">Déconnexion</a>
    </nav>
  </header>

  <main class="container">

    <section class="card-section">
      <h2>Ajouter une transaction</h2>

      <?php if (!empty($errors)): ?>
        <div class="errors" role="alert">
          <?php foreach ($errors as $err): ?><p><?= e($err) ?></p><?php endforeach; ?>
        </div>
      <?php endif; ?>

      <form method="post" action="">
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">

        <div class="form-row">
          <label>Montant (<?= e($user['currency']) ?>)
            <input type="text" name="amount" placeholder="ex : 45,00" required
                   value="<?= e($_POST['amount'] ?? '') ?>">
          </label>
          <label>Type
            <select name="type">
              <option value="expense" <?= ($_POST['type'] ?? 'expense') === 'expense' ? 'selected' : '' ?>>Dépense</option>
              <option value="income"  <?= ($_POST['type'] ?? '') === 'income'  ? 'selected' : '' ?>>Revenu</option>
            </select>
          </label>
          <label>Date
            <input type="date" name="date" required
                   value="<?= e($_POST['date'] ?? date('Y-m-d')) ?>">
          </label>
        </div>
        <div class="form-row">
          <label>Catégorie
            <select name="category_id">
              <option value="">— Aucune —</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?= e($c['id']) ?>"
                  <?= ((int)($_POST['category_id'] ?? 0)) === (int)$c['id'] ? 'selected' : '' ?>>
                  <?= e($c['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Note
            <input type="text" name="note" maxlength="255"
                   value="<?= e($_POST['note'] ?? '') ?>">
          </label>
        </div>
        <button type="submit">Ajouter</button>
      </form>
    </section>

    <section class="card-section">
      <h2>Rechercher et filtrer</h2>
      <form method="get" action="" class="filters-form">
        <div class="form-row">
          <label>Rechercher
            <input type="text" name="search" placeholder="Note ou catégorie..."
                   value="<?= e($search) ?>">
          </label>
          <label>Type
            <select name="type">
              <option value="">Tous types</option>
              <option value="income" <?= $type_filter === 'income' ? 'selected' : '' ?>>Revenus</option>
              <option value="expense" <?= $type_filter === 'expense' ? 'selected' : '' ?>>Dépenses</option>
            </select>
          </label>
          <label>Catégorie
            <select name="category">
              <option value="">Toutes catégories</option>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>" <?= $category_filter === $cat['id'] ? 'selected' : '' ?>>
                  <?= e($cat['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>
        </div>
        <div class="form-actions">
          <button type="submit" class="btn">
            <i class="fas fa-search"></i> Rechercher
          </button>
          <a href="transactions.php" class="btn btn-outline">
            <i class="fas fa-times"></i> Effacer
          </a>
        </div>
      </form>
    </section>

    <section class="card-section">
      <div class="section-header">
        <h2>Transactions</h2>
        <div class="summary-mini">
          <span class="income-tag">+<?= number_format($totalIncome, 2, ',', ' ') ?> <?= e($user['currency']) ?></span>
          <span class="expense-tag">−<?= number_format($totalExpense, 2, ',', ' ') ?> <?= e($user['currency']) ?></span>
          <span>Solde : <strong><?= number_format($totalIncome - $totalExpense, 2, ',', ' ') ?> <?= e($user['currency']) ?></strong></span>
        </div>
      </div>

      <?php if (empty($transactions)): ?>
        <p class="muted">Aucune transaction sur cette période.</p>
      <?php else: ?>
      <table>
        <thead>
          <tr>
            <th>Date</th>
            <th>Type</th>
            <th>Montant</th>
            <th>Catégorie</th>
            <th>Note</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($transactions as $t): ?>
            <tr class="<?= $t['type'] === 'income' ? 'row-income' : 'row-expense' ?>">
              <td><?= e($t['date']) ?></td>
              <td><?= $t['type'] === 'income' ? 'Revenu' : 'Dépense' ?></td>
              <td><?= number_format((float)$t['amount'], 2, ',', ' ') ?> <?= e($user['currency']) ?></td>
              <td>
                <?php if ($t['category_color']): ?>
                  <span class="color-dot" style="background:<?= e($t['category_color']) ?>"></span>
                <?php endif; ?>
                <?= e($t['category_name'] ?? '—') ?>
              </td>
              <td><?= e($t['note'] ?? '') ?></td>
              <td>
                <form method="post" action=""
                      onsubmit="return confirm('Supprimer cette transaction ?')" style="margin:0">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="transaction_id" value="<?= e($t['id']) ?>">
                  <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                  <button type="submit" class="btn-danger btn-sm">✕</button>
                </form>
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
