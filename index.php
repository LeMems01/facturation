<?php
/**
 * index.php
 * Tableau de bord principal – point d'entrée de l'application
 */
if (!defined('BASE_PATH')) define('BASE_PATH', realpath(__DIR__));
require_once BASE_PATH . '/auth/session.php';
require_once BASE_PATH . '/includes/fonctions-produits.php';
require_once BASE_PATH . '/includes/fonctions-factures.php';
require_once BASE_PATH . '/includes/fonctions-auth.php';

require_auth();

$pageTitle = 'Tableau de bord';
$role      = get_role();

// Statistiques (Manager / Super Administrateur uniquement)
$statsActives = in_array($role, [ROLE_MANAGER, ROLE_SUPERADMIN]);
if ($statsActives) {
    $produits         = lire_produits();
    $factures         = lire_factures();
    $utilisateurs     = lire_utilisateurs();
    $today            = date('Y-m-d');
    $facturesAujourd  = array_values(
        array_filter($factures, fn($f) => ($f['date'] ?? '') === $today)
    );
    $caAujourd        = array_sum(array_column($facturesAujourd, 'total_ttc'));
    $stockAlerte      = array_filter($produits, fn($p) => (int)($p['quantite_stock'] ?? 0) < 10);
}

require_once BASE_PATH . '/includes/header.php';
?>

<div class="mb-4">
  <h3 class="fw-bold mb-1">
    <i class="bi bi-speedometer2 text-primary me-2"></i>Tableau de bord
  </h3>
  <p class="text-muted mb-0">
    Bienvenue, <strong><?= htmlspecialchars(get_nom_connecte()) ?></strong> —
    <?= date('l d F Y') ?>
  </p>
</div>

<?php if ($statsActives): ?>
<!-- KPI Cards -->
<div class="row g-3 mb-4">
  <?php
  $kpis = [
    ['icon' => 'bi-box-seam',      'color' => 'primary', 'label' => 'Produits',            'value' => count($produits)],
    ['icon' => 'bi-receipt',       'color' => 'success', 'label' => 'Factures aujourd\'hui','value' => count($facturesAujourd)],
    ['icon' => 'bi-cash-coin',     'color' => 'warning', 'label' => 'CA du jour (' . DEVISE . ')','value' => number_format($caAujourd, 0, ',', ' ')],
    ['icon' => 'bi-exclamation-triangle','color'=> count($stockAlerte) > 0 ? 'danger' : 'secondary',
      'label'=> 'Stocks faibles (<10)', 'value' => count($stockAlerte)],
  ];
  foreach ($kpis as $k): ?>
  <div class="col-6 col-md-3">
    <div class="card border-0 shadow-sm text-center h-100">
      <div class="card-body py-4">
        <i class="bi <?= $k['icon'] ?> fs-1 text-<?= $k['color'] ?>"></i>
        <p class="fw-bold fs-3 mb-0 mt-2"><?= $k['value'] ?></p>
        <p class="text-muted mb-0 small"><?= $k['label'] ?></p>
      </div>
    </div>
  </div>
  <?php endforeach; ?> 
</div>
<?php endif; ?>

<!-- Actions rapides -->
<h5 class="fw-bold text-muted text-uppercase small mb-3">
  <i class="bi bi-lightning-charge-fill me-1"></i>Actions rapides
</h5>
<div class="row g-3">

  <?php if (in_array($role, [ROLE_CAISSIER, ROLE_MANAGER, ROLE_SUPERADMIN])): ?>
  <div class="col-sm-6 col-lg-4">
    <a href="<?= BASE_URL ?>modules/facturation/nouvelle-facture.php"
       class="card border-0 shadow-sm text-decoration-none action-card h-100">
      <div class="card-body d-flex align-items-center gap-3 p-4">
        <div class="rounded-3 bg-success bg-opacity-10 p-3">
          <i class="bi bi-receipt fs-2 text-success"></i>
        </div>
        <div>
          <p class="fw-bold mb-0">Nouvelle Facture</p>
          <small class="text-muted">Scanner et facturer des articles</small>
        </div>
      </div>
    </a>
  </div>
  <?php endif; ?>

  <?php if (in_array($role, [ROLE_MANAGER, ROLE_SUPERADMIN])): ?>
  <div class="col-sm-6 col-lg-4">
    <a href="<?= BASE_URL ?>modules/produits/enregistrer.php"
       class="card border-0 shadow-sm text-decoration-none action-card h-100">
      <div class="card-body d-flex align-items-center gap-3 p-4">
        <div class="rounded-3 bg-primary bg-opacity-10 p-3">
          <i class="bi bi-upc-scan fs-2 text-primary"></i>
        </div>
        <div>
          <p class="fw-bold mb-0">Enregistrer un produit</p>
          <small class="text-muted">Ajouter au catalogue par scan</small>
        </div>
      </div>
    </a>
  </div>
  <div class="col-sm-6 col-lg-4">
    <a href="<?= BASE_URL ?>modules/produits/liste.php"
       class="card border-0 shadow-sm text-decoration-none action-card h-100">
      <div class="card-body d-flex align-items-center gap-3 p-4">
        <div class="rounded-3 bg-info bg-opacity-10 p-3">
          <i class="bi bi-list-ul fs-2 text-info"></i>
        </div>
        <div>
          <p class="fw-bold mb-0">Catalogue produits</p>
          <small class="text-muted">Voir et gérer les articles</small>
        </div>
      </div>
    </a>
  </div>
  <div class="col-sm-6 col-lg-4">
    <a href="<?= BASE_URL ?>rapports/rapport-journalier.php"
       class="card border-0 shadow-sm text-decoration-none action-card h-100">
      <div class="card-body d-flex align-items-center gap-3 p-4">
        <div class="rounded-3 bg-warning bg-opacity-10 p-3">
          <i class="bi bi-graph-up fs-2 text-warning"></i>
        </div>
        <div>
          <p class="fw-bold mb-0">Rapport journalier</p>
          <small class="text-muted">Ventes du jour</small>
        </div>
      </div>
    </a>
  </div>
  <div class="col-sm-6 col-lg-4">
    <a href="<?= BASE_URL ?>rapports/rapport-mensuel.php"
       class="card border-0 shadow-sm text-decoration-none action-card h-100">
      <div class="card-body d-flex align-items-center gap-3 p-4">
        <div class="rounded-3 bg-secondary bg-opacity-10 p-3">
          <i class="bi bi-calendar-month fs-2 text-secondary"></i>
        </div>
        <div>
          <p class="fw-bold mb-0">Rapport mensuel</p>
          <small class="text-muted">Ventes du mois</small>
        </div>
      </div>
    </a>
  </div>
  <?php endif; ?>

  <?php if ($role === ROLE_SUPERADMIN): ?>
  <div class="col-sm-6 col-lg-4">
    <a href="<?= BASE_URL ?>modules/admin/gestion-comptes.php"
       class="card border-0 shadow-sm text-decoration-none action-card h-100">
      <div class="card-body d-flex align-items-center gap-3 p-4">
        <div class="rounded-3 bg-danger bg-opacity-10 p-3">
          <i class="bi bi-people-fill fs-2 text-danger"></i>
        </div>
        <div>
          <p class="fw-bold mb-0">Gestion des comptes</p>
          <small class="text-muted">Créer / supprimer des utilisateurs</small>
        </div>
      </div>
    </a>
  </div>
  <?php endif; ?>

</div>

<?php require_once BASE_PATH . '/includes/footer.php'; ?>
