<?php 
/**
 * modules/admin/ajouter-compte.php
 * Formulaire de création d'un nouveau compte utilisateur
 */
if (!defined('BASE_PATH')) define('BASE_PATH', realpath(dirname(dirname(__DIR__))));
require_once BASE_PATH . '/auth/session.php';
require_once BASE_PATH . '/includes/fonctions-auth.php';

require_role([ROLE_SUPERADMIN]);

$pageTitle = 'Ajouter un compte';
$erreur    = '';
$formData  = ['identifiant' => '', 'nom_complet' => '', 'role' => ROLE_CAISSIER];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = [
        'identifiant'  => trim($_POST['identifiant']  ?? ''),
        'mot_de_passe' => $_POST['mot_de_passe']      ?? '',
        'nom_complet'  => trim($_POST['nom_complet']  ?? ''),
        'role'         => trim($_POST['role']         ?? ROLE_CAISSIER),
    ];

    // Vérifier que le super admin ne peut créer qu'un Caissier ou Manager
    if ($formData['role'] === ROLE_SUPERADMIN) {
        $erreur = 'Impossible de créer un autre Super Administrateur depuis cette interface.';
    } else {
        $result = creer_utilisateur($formData);
        if ($result['success']) {
            set_flash('success', $result['message']);
            header('Location: ' . BASE_URL . 'modules/admin/gestion-comptes.php');
            exit;
        } else {
            $erreur = $result['message'];
        }
    }
}

require_once BASE_PATH . '/includes/header.php';
?>

<div class="row justify-content-center">
<div class="col-lg-6 col-md-8">

  <div class="d-flex align-items-center mb-4">
    <i class="bi bi-person-plus-fill fs-2 text-primary me-3"></i>
    <div>
      <h3 class="mb-0 fw-bold">Nouveau compte utilisateur</h3>
      <small class="text-muted">Créer un compte Caissier ou Manager</small>
    </div>
  </div>

  <?php if ($erreur): ?>
    <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($erreur) ?></div>
  <?php endif; ?>

  <div class="card border-0 shadow-sm">
    <div class="card-body p-4">
      <form method="POST" novalidate>

        <div class="mb-3">
          <label class="form-label fw-semibold" for="identifiant">
            Identifiant <span class="text-danger">*</span>
          </label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-person-fill text-primary"></i></span>
            <input type="text" id="identifiant" name="identifiant" class="form-control"
                   value="<?= htmlspecialchars($formData['identifiant']) ?>"
                   placeholder="ex: jean.dupont" pattern="[a-zA-Z0-9._\-]{3,50}"
                   title="3 à 50 caractères : lettres, chiffres, . _ -" required autofocus>
          </div>
          <div class="form-text">Lettres, chiffres, points, tirets (3–50 caractères).</div>
        </div>

        <div class="mb-3">
          <label class="form-label fw-semibold" for="nom_complet">
            Nom complet <span class="text-danger">*</span>
          </label>
          <input type="text" id="nom_complet" name="nom_complet" class="form-control"
                 value="<?= htmlspecialchars($formData['nom_complet']) ?>"
                 placeholder="ex: Jean-Pierre Dupont" required>
        </div>

        <div class="mb-3">
          <label class="form-label fw-semibold" for="mot_de_passe">
            Mot de passe <span class="text-danger">*</span>
          </label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-lock-fill text-primary"></i></span>
            <input type="password" id="mot_de_passe" name="mot_de_passe" class="form-control"
                   minlength="6" placeholder="Minimum 6 caractères" required>
            <button type="button" class="btn btn-outline-secondary" id="togglePwd">
              <i class="bi bi-eye-fill" id="eyeIcon"></i>
            </button>
          </div>
          <div class="form-text">Au moins 6 caractères.</div>
        </div>

        <div class="mb-4">
          <label class="form-label fw-semibold" for="role">
            Rôle <span class="text-danger">*</span>
          </label>
          <select id="role" name="role" class="form-select" required>
            <option value="<?= ROLE_CAISSIER ?>"
              <?= $formData['role'] === ROLE_CAISSIER ? 'selected' : '' ?>>
              Caissier – Création et consultation de factures
            </option>
            <option value="<?= ROLE_MANAGER ?>"
              <?= $formData['role'] === ROLE_MANAGER ? 'selected' : '' ?>>
              Manager – Caissier + gestion des produits et rapports
            </option>
          </select>
        </div>

        <div class="d-flex gap-2">
          <button type="submit" class="btn btn-primary flex-fill fw-semibold">
            <i class="bi bi-person-check-fill me-2"></i>Créer le compte
          </button>
          <a href="<?= BASE_URL ?>modules/admin/gestion-comptes.php"
             class="btn btn-outline-secondary">Annuler</a>
        </div>

      </form>
    </div>
  </div>
</div>
</div>

<script>
document.getElementById('togglePwd').addEventListener('click', function () {
    const p = document.getElementById('mot_de_passe');
    const i = document.getElementById('eyeIcon');
    if (p.type === 'password') {
        p.type = 'text';
        i.classList.replace('bi-eye-fill', 'bi-eye-slash-fill');
    } else {
        p.type = 'password';
        i.classList.replace('bi-eye-slash-fill', 'bi-eye-fill');
    }
});
</script>

<?php require_once BASE_PATH . '/includes/footer.php'; ?>
