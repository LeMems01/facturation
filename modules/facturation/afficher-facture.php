<?php
/**
 * modules/facturation/afficher-facture.php
 * Affichage et impression d'une facture
 */
if (!defined('BASE_PATH')) define('BASE_PATH', realpath(dirname(dirname(__DIR__))));
require_once BASE_PATH . '/auth/session.php';
require_once BASE_PATH . '/includes/fonctions-factures.php';

require_role([ROLE_CAISSIER, ROLE_MANAGER, ROLE_SUPERADMIN]);

$id      = trim($_GET['id'] ?? '');
$facture = $id ? trouver_facture($id) : null;

if (!$facture) {
    set_flash('error', 'Facture introuvable.');
    header('Location: ' . BASE_URL . 'modules/facturation/nouvelle-facture.php');
    exit;
}

$pageTitle = 'Facture ' . htmlspecialchars($facture['id_facture']);
require_once BASE_PATH . '/includes/header.php';
?>

<div class="row justify-content-center">
<div class="col-lg-8 col-xl-7">

  <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h3 class="mb-0 fw-bold"><i class="bi bi-receipt-cutoff text-success me-2"></i>Facture générée</h3>
    <div class="d-flex gap-2">
      <button class="btn btn-outline-primary btn-sm" onclick="window.print()">
        <i class="bi bi-printer-fill me-1"></i>Imprimer
      </button>
      <a href="<?= BASE_URL ?>modules/facturation/nouvelle-facture.php"
         class="btn btn-success btn-sm">
        <i class="bi bi-plus-circle-fill me-1"></i>Nouvelle facture
      </a>
    </div>
  </div>

  <div class="card border-0 shadow print-card" id="facture-print">
    <div class="card-body p-4 p-md-5">

      <!-- En-tête facture -->
      <div class="row align-items-start mb-4">
        <div class="col-7">
          <h2 class="fw-bold text-primary mb-0"><?= APP_NAME ?></h2>
          <p class="text-muted small mb-0">Université Protestante au Congo – FASI</p>
        </div>
        <div class="col-5 text-end">
          <h4 class="fw-bold text-uppercase text-muted mb-0">Facture</h4>
          <code class="fs-6 text-primary"><?= htmlspecialchars($facture['id_facture']) ?></code>
        </div>
      </div>

      <!-- Infos -->
      <div class="row mb-4 bg-light rounded-3 p-3">
        <div class="col-6">
          <div class="mb-1"><span class="text-muted small">Date :</span>
            <strong><?= htmlspecialchars($facture['date']) ?></strong></div>
          <div><span class="text-muted small">Heure :</span>
            <strong><?= htmlspecialchars($facture['heure']) ?></strong></div>
        </div>
        <div class="col-6 text-end">
          <div class="mb-1"><span class="text-muted small">Caissier :</span>
            <strong><?= htmlspecialchars($facture['caissier']) ?></strong></div>
        </div>
      </div>

      <!-- Articles -->
      <div class="table-responsive mb-4">
        <table class="table table-bordered align-middle small">
          <thead class="table-dark text-center">
            <tr>
              <th class="text-start">Désignation</th>
              <th>Prix unit. HT</th>
              <th>Qté</th>
              <th>Sous-total HT</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($facture['articles'] as $a): ?>
            <tr>
              <td><?= htmlspecialchars($a['nom']) ?></td>
              <td class="text-end font-monospace"><?= formater_montant((float)$a['prix_unitaire_ht']) ?></td>
              <td class="text-center"><?= (int)$a['quantite'] ?></td>
              <td class="text-end font-monospace"><?= formater_montant((float)$a['sous_total_ht']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot class="table-light fw-semibold">
            <tr>
              <td colspan="3" class="text-end">Total HT</td>
              <td class="text-end font-monospace"><?= formater_montant((float)$facture['total_ht']) ?></td>
            </tr>
            <tr>
              <td colspan="3" class="text-end">TVA (<?= (int)(TVA_RATE*100) ?>%)</td>
              <td class="text-end font-monospace"><?= formater_montant((float)$facture['tva']) ?></td>
            </tr>
            <tr class="table-primary fs-5">
              <td colspan="3" class="text-end fw-bold">Net à payer</td>
              <td class="text-end font-monospace fw-bold"><?= formater_montant((float)$facture['total_ttc']) ?></td>
            </tr>
          </tfoot>
        </table>
      </div>

      <div class="text-center text-muted small border-top pt-3">
        Merci de votre confiance – <?= APP_NAME ?>
      </div>
    </div>
  </div>
</div>
</div>

<style>
@media print {
  nav, footer, .btn, .d-flex.justify-content-between { display: none !important; }
  .col-lg-8 { max-width: 100%; flex: 0 0 100%; }
  .card { box-shadow: none !important; }
}
</style>

<?php require_once BASE_PATH . '/includes/footer.php'; ?>
