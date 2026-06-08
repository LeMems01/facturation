<?php
/** 
 * modules/admin/supprimer-compte.php
 * Suppression d'un compte utilisateur (Super Administrateur uniquement)
 */
if (!defined('BASE_PATH')) define('BASE_PATH', realpath(dirname(dirname(__DIR__))));
require_once BASE_PATH . '/auth/session.php';
require_once BASE_PATH . '/includes/fonctions-auth.php';

require_role([ROLE_SUPERADMIN]);

$identifiant = trim($_GET['id'] ?? '');

if ($identifiant === '') {
    set_flash('error', 'Identifiant manquant.');
    header('Location: ' . BASE_URL . 'modules/admin/gestion-comptes.php');
    exit;
}

// Impossible de supprimer son propre compte
if ($identifiant === get_identifiant_connecte()) {
    set_flash('error', 'Vous ne pouvez pas supprimer votre propre compte.');
    header('Location: ' . BASE_URL . 'modules/admin/gestion-comptes.php');
    exit;
}

$result = supprimer_utilisateur($identifiant);

if ($result['success']) {
    set_flash('success', "Compte « {$identifiant} » supprimé.");
} else {
    set_flash('error', $result['message']);
}

header('Location: ' . BASE_URL . 'modules/admin/gestion-comptes.php');
exit;
