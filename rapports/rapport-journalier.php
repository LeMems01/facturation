<?php
/**
 * rapports/rapport-journalier.php
 * Rapport des ventes du jour (ou d'une date choisie)
 */
if (!defined('BASE_PATH')) define('BASE_PATH', realpath(dirname(__DIR__)));
require_once BASE_PATH . '/auth/session.php';
require_once BASE_PATH . '/includes/fonctions-factures.php';

require_role([ROLE_MANAGER, ROLE_SUPERADMIN]);

$pageTitle = 'Rapport Journalier';
$date      = trim($_GET['date'] ?? date('Y-m-d'));

// Valider la date
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    $date = date('Y-m-d');
}

$toutesFactures = lire_factures();
$factures = array_filter($toutesFactures, fn($f) => ($f['date'] ?? '') === $date);

// Statistiques
$nbFactures  = count($factures);
$totalHT     = array_sum(array_column($factures, 'total_ht'));
$totalTVA    = array_sum(array_column($factures, 'tva'));
$totalTTC    = array_sum(array_column($factures, 'total_ttc'));
$nbArticles  = array_sum(array_map(fn($f) => array_sum(array_column($f['articles'] ?? [], 'quantite')), $factures));

require_once BASE_PATH . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
  <h3 class="mb-0 fw-bold">
    <i class="bi bi-calendar-day text-primary me-2"></i>Rapport Journalier
  </h3>
  <button class="btn btn-outline-primary btn-sm" onclick="window.print()">
    <i class="bi bi-printer-fill me-1"></i>Imprimer
  </button>
</div>

<!-- Sélecteur de date -->
<div class="card border-0 shadow-sm mb-4">
  <div class="card-body">
    <form method="GET" class="d-flex align-items-end gap-3 flex-wrap">
      <div>
        <label class="form-label fw-semibold mb-1">Date du rapport</label>
        <input type="date" name="date" value="<?= htmlspecialchars($date) ?>"
               class="form-control" max="<?= date('Y-m-d') ?>">
      </div>
      <button type="submit" class="btn btn-primary">
        <i class="bi bi-funnel-fill me-1"></i>Filtrer
      </button>
    </form>
  </div>
</div>

<!-- Cartes KPI -->
<div class="row g-3 mb-4">
  <?php
  $kpis = [
    ['icon'=>'bi-receipt',        'color'=>'primary', 'label'=>'Factures',       'value'=> $nbFactures],
    ['icon'=>'bi-bag-check-fill', 'color'=>'success', 'label'=>'Articles vendus', 'value'=> $nbArticles],
    ['icon'=>'bi-cash-stack',     'color'=>'warning',  'label'=>'Total HT',       'value'=> formater_montant($totalHT)],
    ['icon'=>'bi-currency-dollar','color'=>'info',    'label'=>'Net à payer',     'value'=> formater_montant($totalTTC)],
  ];
  foreach ($kpis as $k): ?>
  <div class="col-6 col-md-3">
    <div class="card border-0 shadow-sm text-center h-100">
      <div class="card-body py-3">
        <i class="bi <?= $k['icon'] ?> fs-2 text-<?= $k['color'] ?>"></i>
        <p class="fw-bold fs-5 mb-0 mt-2"><?= $k['value'] ?></p>
        <p class="text-muted small mb-0"><?= $k['label'] ?></p>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Tableau des factures -->
<?php if (empty($factures)): ?>
  <div class="alert alert-info">
    <i class="bi bi-info-circle me-2"></i>Aucune facture enregistrée pour le <?= htmlspecialchars($date) ?>.
  </div>
<?php else: ?>
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-dark text-white fw-semibold">
      <i class="bi bi-table me-2"></i>Détail des factures – <?= htmlspecialchars($date) ?>
    </div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
          <thead class="table-secondary">
            <tr>
              <th>N° Facture</th>
              <th>Heure</th>
              <th>Caissier</th>
              <th class="text-center">Articles</th>
              <th class="text-end">Total HT</th>
              <th class="text-end">TVA</th>
              <th class="text-end">Net à payer</th>
              <th class="text-center">Voir</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($factures as $f): ?>
            <tr>
              <td><code><?= htmlspecialchars($f['id_facture']) ?></code></td>
              <td><?= htmlspecialchars($f['heure']) ?></td>
              <td><?= htmlspecialchars($f['caissier']) ?></td>
              <td class="text-center"><?= count($f['articles'] ?? []) ?></td>
              <td class="text-end font-monospace"><?= formater_montant((float)$f['total_ht']) ?></td>
              <td class="text-end font-monospace"><?= formater_montant((float)$f['tva']) ?></td>
              <td class="text-end font-monospace fw-semibold"><?= formater_montant((float)$f['total_ttc']) ?></td>
              <td class="text-center">
                <a href="<?= BASE_URL ?>modules/facturation/afficher-facture.php?id=<?= urlencode($f['id_facture']) ?>"
                   class="btn btn-sm btn-outline-primary py-0">
                  <i class="bi bi-eye-fill"></i>
                </a>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot class="table-light fw-semibold">
            <tr>
              <td colspan="4" class="text-end">Totaux</td>
              <td class="text-end font-monospace"><?= formater_montant($totalHT) ?></td>
              <td class="text-end font-monospace"><?= formater_montant($totalTVA) ?></td>
              <td class="text-end font-monospace text-primary"><?= formater_montant($totalTTC) ?></td>
              <td></td>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php require_once BASE_PATH . '/includes/footer.php'; ?>
