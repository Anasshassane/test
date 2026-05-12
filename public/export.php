<?php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/functions.php';
$config = require __DIR__ . '/../src/config.php';
start_secure_session($config['app']['session_name']);
if (!is_logged_in()) redirect('login.php');

$user   = current_user($pdo);
$userId = $user['id'];

// Validation des dates en GET (pas de données sensibles, mais on valide quand même)
$start = parse_date($_GET['start'] ?? '') ?? date('Y-m-01');
$end   = parse_date($_GET['end']   ?? '') ?? date('Y-m-t');
if ($start > $end) $start = $end; // cohérence

$stmt = $pdo->prepare(
    'SELECT t.date, t.type, t.amount, c.name AS category_name, t.note
     FROM transactions t
     LEFT JOIN categories c ON t.category_id = c.id
     WHERE t.user_id = ? AND t.date BETWEEN ? AND ?
     ORDER BY t.date DESC'
);
$stmt->execute([$userId, $start, $end]);
$rows = $stmt->fetchAll();

// ── Export CSV ───────────────────────────────────────────────────────────────
if (isset($_GET['format']) && $_GET['format'] === 'csv') {
    // Nom de fichier sécurisé (pas de caractères arbitraires)
    $filename = 'transactions_' . $start . '_' . $end . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-cache, no-store, must-revalidate');

    $output = fopen('php://output', 'w');
    // BOM UTF-8 pour compatibilité Excel
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, ['Date', 'Type', 'Montant', 'Catégorie', 'Note'], ';');
    foreach ($rows as $r) {
        fputcsv($output, [
            $r['date'],
            $r['type'] === 'income' ? 'Revenu' : 'Dépense',
            number_format((float)$r['amount'], 2, ',', ''),
            $r['category_name'] ?? '',
            $r['note'] ?? '',
        ], ';');
    }
    fclose($output);
    exit;
}
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Export — Budget App</title>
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
      <a href="export.php" class="active">Export</a>
      <a href="profile.php">Profil</a>
      <a href="logout.php">Déconnexion</a>
    </nav>
  </header>

  <main class="container">
    <section class="card-section">
      <h2>Exporter les transactions</h2>
      <form method="get" action="">
        <label>Date début
          <input type="date" name="start" value="<?= e($start) ?>">
        </label>
        <label>Date fin
          <input type="date" name="end" value="<?= e($end) ?>">
        </label>
        <button type="submit" name="format" value="csv">⬇ Télécharger CSV</button>
      </form>
    </section>

    <?php if (!empty($rows)): ?>
    <section>
      <h2>Aperçu (<?= count($rows) ?> transaction(s))</h2>
      <table>
        <thead>
          <tr><th>Date</th><th>Type</th><th>Montant</th><th>Catégorie</th><th>Note</th></tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><?= e($r['date']) ?></td>
              <td><?= $r['type'] === 'income' ? 'Revenu' : 'Dépense' ?></td>
              <td><?= number_format((float)$r['amount'], 2, ',', ' ') ?> <?= e($user['currency']) ?></td>
              <td><?= e($r['category_name'] ?? '—') ?></td>
              <td><?= e($r['note'] ?? '') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </section>
    <?php else: ?>
      <p class="muted">Aucune transaction sur cette période.</p>
    <?php endif; ?>
  </main>
</body>
</html>
