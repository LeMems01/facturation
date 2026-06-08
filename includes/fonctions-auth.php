<?php
/**
 * includes/fonctions-auth.php
 * Fonctions d'authentification et de gestion des utilisateurs
 */
if (!defined('BASE_PATH')) define('BASE_PATH', realpath(dirname(__DIR__)));
require_once BASE_PATH . '/config/config.php';

//  Lecture/écriture JSON 

function lire_json_securise(string $fichier): array {
    if (!file_exists($fichier) || !is_readable($fichier)) return [];
    $contenu = file_get_contents($fichier);
    if ($contenu === false || trim($contenu) === '') return [];
    $data = json_decode($contenu, true);
    return (is_array($data) && json_last_error() === JSON_ERROR_NONE) ? $data : [];
}

function ecrire_json_securise(string $fichier, array $data): bool {
    $dir = dirname($fichier);
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) return false;
    $fp = fopen($fichier, 'c');
    if (!$fp) return false;
    $ok = false;
    if (flock($fp, LOCK_EX)) {
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, $json);
        fflush($fp);
        flock($fp, LOCK_UN);
        $ok = true;
    }
    fclose($fp);
    return $ok;
}

//  Utilisateurs 

function lire_utilisateurs(): array {
    return lire_json_securise(UTILISATEURS_FILE);
}

function sauvegarder_utilisateurs(array $utilisateurs): bool {
    return ecrire_json_securise(UTILISATEURS_FILE, array_values($utilisateurs));
}

function authentifier(string $identifiant, string $mot_de_passe): ?array {
    foreach (lire_utilisateurs() as $u) {
        if (
            isset($u['identifiant'], $u['mot_de_passe'], $u['actif']) &&
            $u['actif'] === true &&
            $u['identifiant'] === $identifiant &&
            password_verify($mot_de_passe, $u['mot_de_passe'])
        ) {
            return $u;
        }
    }
    return null;
}

function trouver_utilisateur(string $identifiant): ?array {
    foreach (lire_utilisateurs() as $u) {
        if (($u['identifiant'] ?? '') === $identifiant) return $u;
    }
    return null;
}

function creer_utilisateur(array $data): array {
    $erreurs = valider_utilisateur($data);
    if ($erreurs) return ['success' => false, 'message' => implode(' ', $erreurs)];

    if (trouver_utilisateur($data['identifiant'])) {
        return ['success' => false, 'message' => "L'identifiant « {$data['identifiant']} » est déjà utilisé."];
    }

    $rolesValides = [ROLE_CAISSIER, ROLE_MANAGER, ROLE_SUPERADMIN];
    if (!in_array($data['role'], $rolesValides, true)) {
        return ['success' => false, 'message' => 'Rôle invalide.'];
    }

    $utilisateurs   = lire_utilisateurs();
    $utilisateurs[] = [
        'identifiant'    => $data['identifiant'],
        'mot_de_passe'   => password_hash($data['mot_de_passe'], PASSWORD_DEFAULT),
        'role'           => $data['role'],
        'nom_complet'    => trim($data['nom_complet']),
        'date_creation'  => date('Y-m-d'),
        'actif'          => true,
    ];
    sauvegarder_utilisateurs($utilisateurs);
    return ['success' => true, 'message' => 'Compte créé avec succès.'];
}

function supprimer_utilisateur(string $identifiant): array {
    $utilisateurs = lire_utilisateurs();
    $nouveau      = array_filter($utilisateurs, fn($u) => ($u['identifiant'] ?? '') !== $identifiant);
    if (count($nouveau) === count($utilisateurs)) {
        return ['success' => false, 'message' => 'Utilisateur introuvable.'];
    }
    sauvegarder_utilisateurs(array_values($nouveau));
    return ['success' => true, 'message' => 'Compte supprimé.'];
}

function valider_utilisateur(array $data): array {
    $erreurs = [];
    if (empty($data['identifiant']) || !preg_match('/^[a-z0-9._\-]{3,50}$/i', $data['identifiant'])) {
        $erreurs[] = "Identifiant invalide (3-50 caractères alphanumériques, ., _, -).";
    }
    if (empty($data['mot_de_passe']) || strlen($data['mot_de_passe']) < 6) {
        $erreurs[] = "Mot de passe trop court (6 caractères minimum).";
    }
    if (empty($data['nom_complet'])) {
        $erreurs[] = "Le nom complet est obligatoire.";
    }
    return $erreurs;
}
