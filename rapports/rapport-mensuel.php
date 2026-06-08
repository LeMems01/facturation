<?php
/**
 * rapports/rapport-mensuel.php
 * Rapport agrégé par mois avec évolution journalière
 */
if (!defined('BASE_PATH')) define('BASE_PATH', realpath(dirname(__DIR__)));
require_once BASE_PATH . '/auth/session.php';
require_once BASE_PATH . '/includes/fonctions-factures.php';

require_role([ROLE_MANAGER, ROLE_SUPERADMIN]);

$pageTitle = 'Rapport Mensuel';
$mois      = trim($_GET['mois'] ?? date('Y-m'));

if (!preg_match('/^\d{4}-\d{2}$/', $mois)) {
    $mois = date('Y-m');
}
$prefixe = $mois . '-';

$toutesFactures = lire_factures();
$factures = array_filter($toutesFactures, fn($f) => str_starts_with($f['date'] ?? '', $prefixe));

// Agrégation par jour
$parJour = [];
foreach ($factures as $f) {
    $d = $f['date'];
    if (!isset($parJour[$d])) {
        $parJour[$d] = ['nb' => 0, 'total_ht' => 0, 'tva' => 0, 'total_ttc' => 0];
    }
    $parJour[$d]['nb']++;
    $parJour[$d]['total_ht']  += (float)($f['total_ht'] ?? 0);
    $parJour[$d]['tva']       += (float)($f['tva']      ?? 0);
    $parJour[$d]['total_ttc'] += (float)($f['total_ttc'] ?? 0);
}
ksort($parJour);

$totalHT  = array_sum(array_column($parJour, 'total_ht'));
$totalTVA = array_sum(array_column($parJour, 'tva'));
$totalTTC = array_sum(array_column($parJour, 'total_ttc'));
$nbTotal  = count($factures);

require_once BASE_PATH . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
  <h3 class="mb-0 fw-bold">
    <i class="bi bi-calendar-month text-primary me-2"></i>Rapport Mensuel
  </h3>
  <button class="btn btn-outline-primary btn-sm" onclick="window.print()">
    <i class="bi bi-printer-fill me-1"></i>Imprimer
  </button>
</div>

<!-- Sélecteur de mois -->
<div class="card border-0 shadow-sm mb-4">
  <div class="card-body">
    <form method="GET" class="d-flex align-items-end gap-3 flex-wrap">
      <div>
        <label class="form-label fw-semibold mb-1">Mois</label>
        <input type="month" name="mois" value="<?= htmlspecialchars($mois) ?>"
               class="form-control" max="<?= date('Y-m') ?>">
      </div>
      <button type="submit" class="btn btn-primary">
        <i class="bi bi-funnel-fill me-1"></i>Filtrer
      </button>
    </form>
  </div>
</div>

<!-- KPIs -->
<div class="row g-3 mb-4">
  <?php
  $kpis = [
    ['icon'=>'bi-receipt',    'color'=>'primary', 'label'=>'Factures',   'value'=>$nbTotal],
    ['icon'=>'bi-calendar3',  'color'=>'info',    'label'=>'Jours actifs','value'=>count($parJour)],
    ['icon'=>'bi-cash-stack', 'color'=>'warning', 'label'=>'Total HT',   'value'=>formater_montant($totalHT)],
    ['icon'=>'bi-piggy-bank', 'color'=>'success', 'label'=>'Net à payer','value'=>formater_montant($totalTTC)],
  ];
  foreach ($kpis as $k): ?>
  <div class="col-6 col-md-3">
    <div class="card border-0 shadow-sm text-center">
      <div class="card-body py-3">
        <i class="bi <?= $k['icon'] ?> fs-2 text-<?= $k['color'] ?>"></i>
        <p class="fw-bold fs-5 mb-0 mt-2"><?= $k['value'] ?></p>
        <p class="text-muted small mb-0"><?= $k['label'] ?></p>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Tableau par jour -->
<?php if (empty($parJour)): ?>
  <div class="alert alert-info">
    <i class="bi bi-info-circle me-2"></i>Aucune vente pour <?= htmlspecialchars($mois) ?>.
  </div>
<?php else: ?>
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-dark text-white fw-semibold">
      <i class="bi bi-table me-2"></i>Détail par jour – <?= htmlspecialchars($mois) ?>
    </div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
          <thead class="table-secondary">
            <tr>
              <th>Date</th>
              <th class="text-center">Factures</th>
              <th class="text-end">Total HT</th>
              <th class="text-end">TVA</th>
              <th class="text-end">Net à payer</th>
              <th class="text-center">Détail</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($parJour as $jour => $stats): ?>
            <tr>
              <td><?= htmlspecialchars($jour) ?></td>
              <td class="text-center"><span class="badge bg-primary"><?= $stats['nb'] ?></span></td>
              <td class="text-end font-monospace"><?= formater_montant($stats['total_ht']) ?></td>
              <td class="text-end font-monospace"><?= formater_montant($stats['tva']) ?></td>
              <td class="text-end font-monospace fw-semibold"><?= formater_montant($stats['total_ttc']) ?></td>
              <td class="text-center">
                <a href="<?= BASE_URL ?>rapports/rapport-journalier.php?date=<?= urlencode($jour) ?>"
                   class="btn btn-sm btn-outline-primary py-0" title="Voir le rapport du <?= $jour ?>">
                  <i class="bi bi-eye-fill"></i>
                </a>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot class="table-light fw-semibold">
            <tr>
              <td>Total</td>
              <td class="text-center"><?= $nbTotal ?></td>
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
