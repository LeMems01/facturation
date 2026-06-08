<?php
/**
 * includes/header.php
 * En-tête HTML commun – inclus dans chaque page protégée
 * Variables requises dans la page appelante :
 *   $pageTitle  (string) – titre de la page
 */
if (!isset($pageTitle)) $pageTitle = APP_NAME;
$role     = get_role();
$nomUser  = get_nom_connecte();
$idUser   = get_identifiant_connecte();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?> – <?= APP_NAME ?></title>
  <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/bootstrap.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
</head>
<body>

<!-- Barre de navigation -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
  <div class="container-fluid">
    <a class="navbar-brand fw-bold" href="<?= BASE_URL ?>index.php">
      <i class="bi bi-shop-window me-2"></i><?= APP_NAME ?>
    </a>
    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse"
            data-bs-target="#mainNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav me-auto">

        <?php if (in_array($role, [ROLE_CAISSIER, ROLE_MANAGER, ROLE_SUPERADMIN])): ?>
        <li class="nav-item">
          <a class="nav-link" href="<?= BASE_URL ?>modules/facturation/nouvelle-facture.php">
            <i class="bi bi-receipt me-1"></i>Nouvelle Facture
          </a>
        </li>
        <?php endif; ?>

        <?php if (in_array($role, [ROLE_MANAGER, ROLE_SUPERADMIN])): ?>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
            <i class="bi bi-box-seam me-1"></i>Produits
          </a>
          <ul class="dropdown-menu shadow">
            <li><a class="dropdown-item" href="<?= BASE_URL ?>modules/produits/enregistrer.php">
              <i class="bi bi-plus-circle me-2"></i>Enregistrer un produit</a></li>
            <li><a class="dropdown-item" href="<?= BASE_URL ?>modules/produits/liste.php">
              <i class="bi bi-list-ul me-2"></i>Liste des produits</a></li>
          </ul>
        </li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
            <i class="bi bi-graph-up me-1"></i>Rapports
          </a>
          <ul class="dropdown-menu shadow">
            <li><a class="dropdown-item" href="<?= BASE_URL ?>rapports/rapport-journalier.php">
              <i class="bi bi-calendar-day me-2"></i>Journalier</a></li>
            <li><a class="dropdown-item" href="<?= BASE_URL ?>rapports/rapport-mensuel.php">
              <i class="bi bi-calendar-month me-2"></i>Mensuel</a></li>
          </ul>
        </li>
        <?php endif; ?>

        <?php if ($role === ROLE_SUPERADMIN): ?>
        <li class="nav-item">
          <a class="nav-link" href="<?= BASE_URL ?>modules/admin/gestion-comptes.php">
            <i class="bi bi-people-fill me-1"></i>Comptes
          </a>
        </li>
        <?php endif; ?>

      </ul>

      <ul class="navbar-nav ms-auto align-items-center">
        <li class="nav-item me-3">
          <span class="text-white-50 small">
            <i class="bi bi-person-badge me-1"></i>
            <?= htmlspecialchars($nomUser) ?>
            <span class="badge role-badge ms-1"><?= htmlspecialchars(ucfirst($role)) ?></span>
          </span>
        </li>
        <li class="nav-item">
          <a class="btn btn-sm btn-outline-light" href="<?= BASE_URL ?>auth/logout.php">
            <i class="bi bi-box-arrow-right me-1"></i>Déconnexion
          </a>
        </li>
      </ul>
    </div>
  </div>
</nav>

<!-- Flash messages -->
<div class="container-fluid mt-3">
<?php
$fe = get_flash('error');
$fs = get_flash('success');
$fw = get_flash('warning');
if ($fe): ?>
  <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
    <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($fe) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; if ($fs): ?>
  <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
    <i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars($fs) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; if ($fw): ?>
  <div class="alert alert-warning alert-dismissible fade show shadow-sm" role="alert">
    <i class="bi bi-exclamation-circle-fill me-2"></i><?= htmlspecialchars($fw) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; ?>
</div>

<main class="container-fluid py-3">
