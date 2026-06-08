<?php
/**
 * includes/fonctions-produits.php
 * Fonctions de gestion du catalogue produits
 */
if (!defined('BASE_PATH')) define('BASE_PATH', realpath(dirname(__DIR__)));
require_once BASE_PATH . '/config/config.php';
if (!function_exists('lire_json_securise')) {
    require_once BASE_PATH . '/includes/fonctions-auth.php';
}

function lire_produits(): array {
    return lire_json_securise(PRODUITS_FILE);
}

function sauvegarder_produits(array $produits): bool {
    return ecrire_json_securise(PRODUITS_FILE, array_values($produits));
}

function trouver_produit(string $code_barre): ?array {
    foreach (lire_produits() as $p) {
        if (($p['code_barre'] ?? '') === $code_barre) return $p;
    }
    return null;
}

function enregistrer_produit(array $data): array {
    $erreurs = valider_produit($data);
    if ($erreurs) return ['success' => false, 'message' => implode(' ', $erreurs)];

    $produits = lire_produits();
    $existant = false;

    foreach ($produits as &$p) {
        if (($p['code_barre'] ?? '') === $data['code_barre']) {
            // Mise à jour
            $p['nom']               = trim($data['nom']);
            $p['prix_unitaire_ht']  = (float) $data['prix_unitaire_ht'];
            $p['date_expiration']   = $data['date_expiration'];
            $p['quantite_stock']    = (int)   $data['quantite_stock'];
            $existant = true;
            break;
        }
    }
    unset($p);

    if (!$existant) {
        $produits[] = [
            'code_barre'          => $data['code_barre'],
            'nom'                 => trim($data['nom']),
            'prix_unitaire_ht'    => (float) $data['prix_unitaire_ht'],
            'date_expiration'     => $data['date_expiration'],
            'quantite_stock'      => (int)   $data['quantite_stock'],
            'date_enregistrement' => date('Y-m-d'),
        ];
    }

    sauvegarder_produits($produits);
    return ['success' => true, 'message' => $existant ? 'Produit mis à jour.' : 'Produit enregistré.'];
}

function modifier_stock(string $code_barre, int $qtVendue): bool {
    $produits = lire_produits();
    foreach ($produits as &$p) {
        if (($p['code_barre'] ?? '') === $code_barre) {
            $p['quantite_stock'] = max(0, (int)($p['quantite_stock'] ?? 0) - $qtVendue);
            sauvegarder_produits($produits);
            return true;
        }
    }
    return false;
}

function valider_produit(array $d): array {
    $e = [];
    if (empty($d['code_barre']))                          $e[] = 'Code-barres manquant.';
    if (empty($d['nom']))                                 $e[] = 'Nom du produit manquant.';
    if (!isset($d['prix_unitaire_ht']) || !is_numeric($d['prix_unitaire_ht']) || (float)$d['prix_unitaire_ht'] <= 0)
                                                          $e[] = 'Prix HT invalide (nombre > 0).';
    if (!isset($d['quantite_stock']) || !ctype_digit((string)(int)$d['quantite_stock']) || (int)$d['quantite_stock'] < 0)
                                                          $e[] = 'Quantité invalide (entier ≥ 0).';
    if (empty($d['date_expiration']) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['date_expiration']))
                                                          $e[] = 'Date d\'expiration invalide (AAAA-MM-JJ).';
    return $e;
}
 