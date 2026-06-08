<?php
/**
 * includes/fonctions-factures.php
 * Fonctions de gestion des factures
 */
if (!defined('BASE_PATH')) define('BASE_PATH', realpath(dirname(__DIR__)));
require_once BASE_PATH . '/config/config.php';
if (!function_exists('lire_json_securise')) {
    require_once BASE_PATH . '/includes/fonctions-auth.php';
}

function lire_factures(): array {
    return lire_json_securise(FACTURES_FILE);
}

function sauvegarder_factures(array $factures): bool {
    return ecrire_json_securise(FACTURES_FILE, array_values($factures));
}

function generer_id_facture(): string {
    $date     = date('Ymd');
    $factures = lire_factures();
    $count    = 0;
    foreach ($factures as $f) {
        if (isset($f['date']) && str_replace('-', '', $f['date']) === $date) {
            $count++;
        }
    }
    return 'FAC-' . $date . '-' . str_pad((string)($count + 1), 3, '0', STR_PAD_LEFT);
}

function calculer_totaux(array $articles): array {
    $totalHT = 0.0;
    foreach ($articles as $a) {
        $totalHT += (float)($a['sous_total_ht'] ?? 0);
    }
    $tva      = round($totalHT * TVA_RATE, 2);
    $totalTTC = round($totalHT + $tva, 2);
    return [
        'total_ht'  => round($totalHT, 2),
        'tva'       => $tva,
        'total_ttc' => $totalTTC,
    ];
}

function creer_facture(string $caissier, array $articles): array {
    if (empty($articles)) return ['success' => false, 'message' => 'La facture est vide.'];

    $totaux   = calculer_totaux($articles);
    $facture  = [
        'id_facture' => generer_id_facture(),
        'date'       => date('Y-m-d'),
        'heure'      => date('H:i:s'),
        'caissier'   => $caissier,
        'articles'   => $articles,
        'total_ht'   => $totaux['total_ht'],
        'tva'        => $totaux['tva'],
        'total_ttc'  => $totaux['total_ttc'],
    ];

    $factures   = lire_factures();
    $factures[] = $facture;
    sauvegarder_factures($factures);
    return ['success' => true, 'facture' => $facture];
}

function trouver_facture(string $id): ?array {
    foreach (lire_factures() as $f) {
        if (($f['id_facture'] ?? '') === $id) return $f;
    }
    return null;
}

function formater_montant(float $montant): string {
    return number_format($montant, 0, ',', ' ') . ' ' . DEVISE;
}
 