<?php
// config.php — Paramètres de l'application
// En production, stocker les secrets dans des variables d'environnement
// et ne jamais versionner ce fichier avec de vrais identifiants.
return [
    'db' => [
        'host'    => getenv('DB_HOST') ?: 'localhost',
        'port'    => getenv('DB_PORT') ?: '3306',
        'dbname'  => getenv('DB_NAME') ?: 'budget_app',
        'user'    => getenv('DB_USER') ?: 'root',
        'pass'    => getenv('DB_PASS') ?: '',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'base_url'     => getenv('APP_URL') ?: 'http://localhost/budget-app-fixed/public',
        'session_name' => 'budget_app_session',
    ],
];
