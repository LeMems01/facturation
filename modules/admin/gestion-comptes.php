<?php 
/**
 * modules/admin/gestion-comptes.php
 * Liste et gestion des comptes utilisateurs (Super Administrateur uniquement)
 */
if (!defined('BASE_PATH')) define('BASE_PATH', realpath(dirname(dirname(__DIR__))));
require_once BASE_PATH . '/auth/session.php';
require_once BASE_PATH . '/includes/fonctions-auth.php';

require_role([ROLE_SUPERADMIN]);

$pageTitle    = 'Gestion des Comptes';
$utilisateurs = lire_utilisateurs();
$moi          = get_identifiant_connecte();

require_once BASE_PATH . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
  <h3 class="mb-0 fw-bold">
    <i class="bi bi-people-fill text-primary me-2"></i>Gestion des Comptes
    <span class="badge bg-secondary ms-2"><?= count($utilisateurs) ?></span>
  </h3>
  <a href="<?= BASE_URL ?>modules/admin/ajouter-compte.php" class="btn btn-primary">
    <i class="bi bi-person-plus-fill me-2"></i>Nouveau compte
  </a>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-dark">
          <tr>
            <th>Identifiant</th>
            <th>Nom complet</th>
            <th>Rôle</th>
            <th class="text-center">Statut</th>
            <th>Créé le</th>
            <th class="text-center">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($utilisateurs as $u):
            $roleLabel = match($u['role'] ?? '') {
                ROLE_SUPERADMIN => ['label' => 'Super Admin', 'class' => 'bg-danger'],
                ROLE_MANAGER    => ['label' => 'Manager',     'class' => 'bg-warning text-dark'],
                default         => ['label' => 'Caissier',    'class' => 'bg-info text-dark'],
            };
          ?>
          <tr>
            <td>
              <code><?= htmlspecialchars($u['identifiant'] ?? '') ?></code>
              <?php if (($u['identifiant'] ?? '') === $moi): ?>
                <span class="badge bg-secondary ms-1">Moi</span>
              <?php endif; ?>
            </td>
            <td class="fw-semibold"><?= htmlspecialchars($u['nom_complet'] ?? '') ?></td>
            <td><span class="badge <?= $roleLabel['class'] ?>"><?= $roleLabel['label'] ?></span></td>
            <td class="text-center">
              <?php if ($u['actif'] ?? false): ?>
                <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Actif</span>
              <?php else: ?>
                <span class="badge bg-secondary">Inactif</span>
              <?php endif; ?>
            </td>
            <td class="text-muted small"><?= htmlspecialchars($u['date_creation'] ?? '') ?></td>
            <td class="text-center">
              <?php if (($u['identifiant'] ?? '') !== $moi): ?>
                <a href="<?= BASE_URL ?>modules/admin/supprimer-compte.php?id=<?= urlencode($u['identifiant'] ?? '') ?>"
                   class="btn btn-sm btn-outline-danger"
                   onclick="return confirm('Supprimer le compte « <?= htmlspecialchars(addslashes($u['identifiant'] ?? '')) ?> » ?');"
                   title="Supprimer">
                  <i class="bi bi-trash3-fill"></i>
                </a>
              <?php else: ?>
                <span class="text-muted small">—</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once BASE_PATH . '/includes/footer.php'; ?>
