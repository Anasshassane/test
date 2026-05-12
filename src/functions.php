<?php
// functions.php — Fonctions utilitaires communes

/**
 * Démarre une session sécurisée avec des paramètres renforcés.
 */
function start_secure_session(string $sessionName = 'budget_app_session'): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_name($sessionName);
        // Paramètres de cookie sécurisés
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => isset($_SERVER['HTTPS']), // true si HTTPS
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
        // Régénération ID à la première visite pour éviter la fixation de session
        if (!isset($_SESSION['initiated'])) {
            session_regenerate_id(true);
            $_SESSION['initiated'] = true;
        }
    }
}

/**
 * Vérifie si l'utilisateur est connecté.
 */
function is_logged_in(): bool {
    return !empty($_SESSION['user_id']);
}

/**
 * Redirige vers une URL et arrête l'exécution.
 */
function redirect(string $url): never {
    header('Location: ' . $url);
    exit;
}

/**
 * Retourne l'utilisateur courant depuis la BDD.
 * Retourne null si non connecté ou introuvable.
 */
function current_user(PDO $pdo): ?array {
    if (empty($_SESSION['user_id'])) return null;
    $stmt = $pdo->prepare('SELECT id, first_name, last_name, email, currency FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if ($user) {
        // Reconstruire le nom complet pour la compatibilité
        $user['name'] = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
    }
    return $user ?: null;
}

/**
 * Échappe une valeur pour l'affichage HTML (protection XSS).
 */
function e(mixed $str): string {
    return htmlspecialchars((string)$str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Génère un token CSRF et le stocke en session.
 */
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Vérifie le token CSRF soumis via POST.
 * Arrête l'exécution avec une erreur 403 si invalide.
 */
function csrf_verify(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        die('Token CSRF invalide. Veuillez recharger la page.');
    }
}

/**
 * Valide et retourne une date Y-m-d ou null si invalide.
 */
function parse_date(string $input): ?string {
    $d = DateTime::createFromFormat('Y-m-d', $input);
    return ($d && $d->format('Y-m-d') === $input) ? $input : null;
}

/**
 * Valide et nettoie un montant numérique (virgule → point).
 * Retourne false si invalide.
 */
function parse_amount(string $input): float|false {
    $val = str_replace(',', '.', trim($input));
    if (!is_numeric($val) || (float)$val <= 0) return false;
    return (float)$val;
}
