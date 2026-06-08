<?php
/**
 * modules/facturation/calcul.php
 * Endpoint AJAX – gestion du panier en session
 * Actions : ajouter_article, supprimer_article, vider_panier, get_panier
 */
header('Content-Type: application/json; charset=utf-8');

if (!defined('BASE_PATH')) define('BASE_PATH', realpath(dirname(dirname(__DIR__))));
require_once BASE_PATH . '/auth/session.php';
require_once BASE_PATH . '/includes/fonctions-produits.php';
require_once BASE_PATH . '/includes/fonctions-factures.php';

require_auth();

$action = trim($_POST['action'] ?? $_GET['action'] ?? '');

// Initialiser le panier en session
if (!isset($_SESSION['panier'])) {
    $_SESSION['panier'] = [];
}

switch ($action) {

    // ── Ajouter un article au panier ─────────────────────────────────────────
    case 'ajouter_article':
        $code     = trim($_POST['code_barre'] ?? '');
        $quantite = (int)($_POST['quantite'] ?? 1);

        if ($code === '') {
            echo json_encode(['success' => false, 'message' => 'Code-barres manquant.']);
            exit;
        }
        if ($quantite <= 0) {
            echo json_encode(['success' => false, 'message' => 'Quantité invalide (doit être > 0).']);
            exit;
        }

        $produit = trouver_produit($code);
        if (!$produit) {
            echo json_encode(['success' => false,
                'message' => 'Produit introuvable. Demandez au Manager de l\'enregistrer.']);
            exit;
        }

        // Calculer la quantité déjà dans le panier
        $qtPanier = 0;
        foreach ($_SESSION['panier'] as $item) {
            if ($item['code_barre'] === $code) {
                $qtPanier = $item['quantite'];
                break;
            }
        }

        $stockDispo = (int)($produit['quantite_stock'] ?? 0);
        if (($qtPanier + $quantite) > $stockDispo) {
            echo json_encode(['success' => false,
                'message' => "Stock insuffisant. Disponible : {$stockDispo} unité(s), déjà dans panier : {$qtPanier}."]); 
            exit;
        }

        // Ajouter ou mettre à jour la ligne
        $trouve = false;
        foreach ($_SESSION['panier'] as &$item) {
            if ($item['code_barre'] === $code) {
                $item['quantite']     += $quantite;
                $item['sous_total_ht'] = round($item['quantite'] * $item['prix_unitaire_ht'], 2);
                $trouve = true;
                break;
            }
        }
        unset($item);

        if (!$trouve) {
            $_SESSION['panier'][] = [
                'code_barre'       => $code,
                'nom'              => $produit['nom'],
                'prix_unitaire_ht' => (float)$produit['prix_unitaire_ht'],
                'quantite'         => $quantite,
                'sous_total_ht'    => round($quantite * (float)$produit['prix_unitaire_ht'], 2),
            ];
        }

        $totaux = calculer_totaux($_SESSION['panier']);
        echo json_encode([
            'success' => true,
            'message' => "« {$produit['nom']} » ajouté.",
            'panier'  => $_SESSION['panier'],
            'totaux'  => $totaux,
        ]);
        break;

    // ── Supprimer une ligne du panier ────────────────────────────────────────
    case 'supprimer_article':
        $code = trim($_POST['code_barre'] ?? '');
        $_SESSION['panier'] = array_values(
            array_filter($_SESSION['panier'], fn($i) => $i['code_barre'] !== $code)
        );
        $totaux = calculer_totaux($_SESSION['panier']);
        echo json_encode(['success' => true, 'panier' => $_SESSION['panier'], 'totaux' => $totaux]);
        break;

    // ── Vider le panier ──────────────────────────────────────────────────────
    case 'vider_panier':
        $_SESSION['panier'] = [];
        echo json_encode(['success' => true, 'panier' => [], 'totaux' => calculer_totaux([])]);
        break;

    // ── Obtenir le panier ────────────────────────────────────────────────────
    case 'get_panier':
        $totaux = calculer_totaux($_SESSION['panier']);
        echo json_encode(['success' => true, 'panier' => $_SESSION['panier'], 'totaux' => $totaux]);
        break;

    // ── Valider la facture ───────────────────────────────────────────────────
    case 'valider_facture':
        require_once BASE_PATH . '/includes/fonctions-factures.php';
        if (empty($_SESSION['panier'])) {
            echo json_encode(['success' => false, 'message' => 'Panier vide.']);
            exit;
        }
        $result = creer_facture(get_identifiant_connecte(), $_SESSION['panier']);
        if ($result['success']) {
            // Décrémenter les stocks
            foreach ($_SESSION['panier'] as $item) {
                modifier_stock($item['code_barre'], $item['quantite']);
            }
            $_SESSION['panier'] = [];
            echo json_encode([
                'success'    => true,
                'id_facture' => $result['facture']['id_facture'],
                'message'    => 'Facture enregistrée avec succès.',
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => $result['message']]);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Action non reconnue.']);
}
exit;
