<?php
/**
 * config/config.php
 * Configuration globale de l'application
 */

if (!defined('BASE_PATH')) {
    define('BASE_PATH', realpath(dirname(__DIR__)));
}

//  Auto-détection de l'URL de base 
if (!defined('BASE_URL')) {
    $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $projRoot = str_replace('\\', '/', BASE_PATH);
    if (!empty($docRoot) && strpos($projRoot, $docRoot) === 0) {
        $rel = substr($projRoot, strlen($docRoot));
        define('BASE_URL', rtrim(str_replace('//', '/', $rel), '/') . '/');
    } else {
        define('BASE_URL', '/facturation/');   // <– modifier si nécessaire
    }
    unset($docRoot, $projRoot, $rel);
}

//  Paramètres métier 
define('TVA_RATE',  0.18);
define('DEVISE',    'CDF');
define('APP_NAME',  'Système de Facturation');

//  Fichiers de données 
define('DATA_DIR',          BASE_PATH . '/data/');
define('PRODUITS_FILE',     DATA_DIR . 'produits.json');
define('FACTURES_FILE',     DATA_DIR . 'factures.json');
define('UTILISATEURS_FILE', DATA_DIR . 'utilisateurs.json');

//  Rôles 
define('ROLE_CAISSIER',   'caissier');
define('ROLE_MANAGER',    'manager');
define('ROLE_SUPERADMIN', 'superadmin');
