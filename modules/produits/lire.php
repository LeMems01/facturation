<?php
/**
 * modules/produits/lire.php
 * Endpoint AJAX – retourne un produit au format JSON par code-barres
 */
header('Content-Type: application/json; charset=utf-8');

if (!defined('BASE_PATH')) define('BASE_PATH', realpath(dirname(dirname(__DIR__))));
require_once BASE_PATH . '/auth/session.php';
require_once BASE_PATH . '/includes/fonctions-produits.php';

require_auth();

$code = trim($_GET['code'] ?? '');

if ($code === '') {
    echo json_encode(['success' => false, 'message' => 'Code-barres manquant.']);
    exit;
}

$produit = trouver_produit($code);

if ($produit) {
    echo json_encode(['success' => true, 'produit' => $produit]);
} else {
    echo json_encode(['success' => false, 'message' => 'Produit non trouvé dans le catalogue.']);
}
exit;
