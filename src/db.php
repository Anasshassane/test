<?php
// db.php — Connexion PDO unique et sécurisée
$config  = require __DIR__ . '/config.php';
$dbConf  = $config['db'];

$dsn = sprintf(
    'mysql:host=%s;port=%s;dbname=%s;charset=%s',
    $dbConf['host'],
    $dbConf['port'],
    $dbConf['dbname'],
    $dbConf['charset']
);

try {
    $pdo = new PDO($dsn, $dbConf['user'], $dbConf['pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false, // vraies requêtes préparées
    ]);
} catch (PDOException $e) {
    // En production : ne jamais exposer les détails de connexion
    error_log('DB connection error: ' . $e->getMessage());
    http_response_code(500);
    die('Erreur de connexion à la base de données. Veuillez réessayer plus tard.');
}
