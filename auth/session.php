<?php
/**
 * auth/session.php
 * Gestion des sessions et du contrôle d'accès
 */

if (session_status() === PHP_SESSION_NONE) {
    session_name('FACTSESSID');
    session_start();
}

if (!defined('BASE_PATH')) {
    define('BASE_PATH', realpath(dirname(__DIR__)));
}
require_once BASE_PATH . '/config/config.php';

// ── Fonctions de session ────────────────────────────────────────────────────

function est_connecte(): bool {
    return isset($_SESSION['utilisateur']) && is_array($_SESSION['utilisateur']);
}

function get_utilisateur_connecte(): ?array {
    return $_SESSION['utilisateur'] ?? null;
}

function get_role(): string {
    return $_SESSION['utilisateur']['role'] ?? '';
}

function get_nom_connecte(): string {
    return $_SESSION['utilisateur']['nom_complet'] ?? 'Inconnu';
}

function get_identifiant_connecte(): string {
    return $_SESSION['utilisateur']['identifiant'] ?? '';
}

function connecter_utilisateur(array $utilisateur): void {
    unset($utilisateur['mot_de_passe']);
    $_SESSION['utilisateur'] = $utilisateur;
    session_regenerate_id(true);
}

function deconnecter_utilisateur(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 86400,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

// ── Contrôle d'accès ────────────────────────────────────────────────────────

function require_auth(): void {
    if (!est_connecte()) {
        set_flash('error', 'Veuillez vous connecter pour accéder à cette page.');
        header('Location: ' . BASE_URL . 'auth/login.php');
        exit;
    }
}

/**
 * @param string|string[] $roles Rôle(s) autorisé(s)
 */
function require_role($roles): void {
    require_auth();
    if (!is_array($roles)) $roles = [$roles];
    if (!in_array(get_role(), $roles, true)) {
        set_flash('error', "Accès refusé : vous n'avez pas les permissions requises.");
        header('Location: ' . BASE_URL . 'index.php');
        exit;
    }
}

// ── Messages flash ───────────────────────────────────────────────────────────

function set_flash(string $type, string $msg): void {
    $_SESSION['flash_' . $type] = $msg;
}

function get_flash(string $type): string {
    $key = 'flash_' . $type;
    $val = $_SESSION[$key] ?? '';
    unset($_SESSION[$key]);
    return $val;
}
