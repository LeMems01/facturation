<?php
/**
 * modules/produits/liste.php
 * Affichage de la liste de tous les produits
 */
if (!defined('BASE_PATH')) define('BASE_PATH', realpath(dirname(dirname(__DIR__))));
require_once BASE_PATH . '/auth/session.php';
require_once BASE_PATH . '/includes/fonctions-produits.php';

require_role([ROLE_MANAGER, ROLE_SUPERADMIN]);

$pageTitle = 'Catalogue Produits';
$produits  = lire_produits();

// Filtre recherche
$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $produits = array_filter($produits, function($p) use ($q) {
        return stripos($p['nom'] ?? '', $q) !== false
            || stripos($p['code_barre'] ?? '', $q) !== false;
    });
}

require_once BASE_PATH . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
  <h3 class="mb-0 fw-bold">
    <i class="bi bi-box-seam text-primary me-2"></i>Catalogue Produits
    <span class="badge bg-secondary ms-2"><?= count($produits) ?></span>
  </h3>
  <a href="<?= BASE_URL ?>modules/produits/enregistrer.php" class="btn btn-primary">
    <i class="bi bi-plus-circle-fill me-2"></i>Nouveau produit
  </a>
</div>

<!-- Recherche -->
<form method="GET" class="mb-4">
  <div class="input-group" style="max-width:400px">
    <span class="input-group-text"><i class="bi bi-search"></i></span>
    <input type="text" name="q" class="form-control" placeholder="Nom ou code-barres…"
           value="<?= htmlspecialchars($q) ?>">
    <button class="btn btn-outline-primary" type="submit">Filtrer</button>
    <?php if ($q): ?><a href="?" class="btn btn-outline-secondary">×</a><?php endif; ?>
  </div>
</form>

<?php if (empty($produits)): ?>
  <div class="alert alert-info">
    <i class="bi bi-info-circle me-2"></i>
    Aucun produit trouvé. <a href="<?= BASE_URL ?>modules/produits/enregistrer.php">Enregistrez le premier produit.</a>
  </div>
<?php else: ?>
  <div class="card border-0 shadow-sm">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-dark">
            <tr>
              <th>Code-barres</th>
              <th>Désignation</th>
              <th class="text-end">Prix HT (<?= DEVISE ?>)</th>
              <th class="text-center">Stock</th>
              <th>Expiration</th>
              <th>Enregistré le</th>
              <th class="text-center">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($produits as $p):
                $stock = (int)($p['quantite_stock'] ?? 0);
                $stockClass = $stock === 0 ? 'danger' : ($stock < 10 ? 'warning' : 'success');
                $dateExp = $p['date_expiration'] ?? '';
                $expired = $dateExp && $dateExp < date('Y-m-d');
            ?>
            <tr>
              <td><code class="small"><?= htmlspecialchars($p['code_barre'] ?? '') ?></code></td>
              <td class="fw-semibold"><?= htmlspecialchars($p['nom'] ?? '') ?></td>
              <td class="text-end font-monospace">
                <?= number_format((float)($p['prix_unitaire_ht'] ?? 0), 0, ',', ' ') ?>
              </td>
              <td class="text-center">
                <span class="badge bg-<?= $stockClass ?>"><?= $stock ?></span>
              </td>
              <td class="<?= $expired ? 'text-danger fw-semibold' : '' ?>">
                <?= htmlspecialchars($dateExp) ?>
                <?= $expired ? '<i class="bi bi-exclamation-triangle-fill ms-1"></i>' : '' ?>
              </td>
              <td class="text-muted small"><?= htmlspecialchars($p['date_enregistrement'] ?? '') ?></td>
              <td class="text-center">
                <a href="<?= BASE_URL ?>modules/produits/enregistrer.php?code=<?= urlencode($p['code_barre'] ?? '') ?>"
                   class="btn btn-sm btn-outline-primary" title="Modifier">
                  <i class="bi bi-pencil-fill"></i>
                </a>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php require_once BASE_PATH . '/includes/footer.php'; ?>
