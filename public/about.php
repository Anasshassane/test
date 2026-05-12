<?php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/functions.php';
$config = require __DIR__ . '/../src/config.php';
start_secure_session($config['app']['session_name']);
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>À propos — Budget App</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <main class="container container--narrow">
    <h1>À propos de Budget App</h1>
    <p>Budget App est une application web moderne et intuitive conçue pour vous aider à maîtriser vos finances personnelles. Que vous soyez un particulier cherchant à mieux gérer votre budget quotidien ou une petite entreprise souhaitant suivre ses dépenses, notre outil offre des fonctionnalités puissantes et faciles à utiliser.</p>

    <h2>Notre mission</h2>
    <p>Simplifier la gestion financière pour tous. Nous croyons que chacun mérite d'avoir le contrôle de ses finances sans complexité inutile.</p>

    <h2>Fonctionnalités principales</h2>
    <ul>
      <li><strong>Suivi des transactions</strong> : Enregistrez facilement vos revenus et dépenses.</li>
      <li><strong>Catégorisation intelligente</strong> : Organisez vos finances par catégories personnalisées.</li>
      <li><strong>Budgets personnalisés</strong> : Définissez des limites et suivez vos objectifs.</li>
      <li><strong>Analyses détaillées</strong> : Graphiques et rapports pour une vision claire de vos finances.</li>
      <li><strong>Interface responsive</strong> : Accessible sur tous vos appareils.</li>
    </ul>

    <h2>Technologies utilisées</h2>
    <p>Budget App est développé avec des technologies modernes et sécurisées :</p>
    <ul>
      <li><strong>Frontend</strong> : HTML5, CSS3, JavaScript (Chart.js pour les graphiques)</li>
      <li><strong>Backend</strong> : PHP 8+, MySQL</li>
      <li><strong>Sécurité</strong> : Sessions sécurisées, protection CSRF, hachage des mots de passe</li>
    </ul>

    <h2>Contact</h2>
    <p>Pour toute question ou suggestion, n'hésitez pas à nous contacter via notre <a href="mailto:contact@budgetapp.com">email</a>.</p>

    <p><a href="index.php" class="btn">Retour à l'accueil</a></p>
  </main>
</body>
</html>