<?php
/** 
 * auth/login.php
 * Page de connexion
 */
if (!defined('BASE_PATH')) define('BASE_PATH', realpath(dirname(__DIR__)));
require_once BASE_PATH . '/auth/session.php';
require_once BASE_PATH . '/includes/fonctions-auth.php';

if (est_connecte()) {
    header('Location: ' . BASE_URL . 'index.php');
    exit;
}

$erreur     = '';
$identifiant = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifiant  = trim($_POST['identifiant']  ?? '');
    $mot_de_passe = trim($_POST['mot_de_passe'] ?? '');

    if ($identifiant === '' || $mot_de_passe === '') {
        $erreur = 'Veuillez remplir tous les champs.';
    } else {
        $utilisateur = authentifier($identifiant, $mot_de_passe);
        if ($utilisateur) {
            connecter_utilisateur($utilisateur);
            header('Location: ' . BASE_URL . 'index.php');
            exit;
        } else {
            $erreur = 'Identifiant ou mot de passe incorrect.';
        }
    }
}

$flashErr = get_flash('error');
$flashOk  = get_flash('success');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Connexion – <?= APP_NAME ?></title>
  <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/bootstrap.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100">

<div class="col-11 col-sm-8 col-md-5 col-lg-4">
  <div class="card shadow-lg border-0 rounded-4 overflow-hidden">
    <div class="card-header bg-primary text-white text-center py-4">
      <i class="bi bi-shop-window fs-1"></i>
      <h4 class="mb-0 mt-2 fw-bold"><?= htmlspecialchars(APP_NAME) ?></h4>
      <small class="opacity-75">Université Protestante au Congo – FASI</small>
    </div>
    <div class="card-body p-4 p-md-5">
      <?php if ($flashErr): ?>
        <div class="alert alert-danger py-2"><?= htmlspecialchars($flashErr) ?></div>
      <?php endif; ?>
      <?php if ($flashOk): ?>
        <div class="alert alert-success py-2"><?= htmlspecialchars($flashOk) ?></div>
      <?php endif; ?>
      <?php if ($erreur): ?>
        <div class="alert alert-danger py-2">
          <i class="bi bi-exclamation-triangle-fill me-1"></i>
          <?= htmlspecialchars($erreur) ?>
        </div>
      <?php endif; ?>

      <form method="POST">
        <div class="mb-3">
          <label class="form-label fw-semibold" for="identifiant">Identifiant</label>
          <div class="input-group">
            <span class="input-group-text bg-white"><i class="bi bi-person-fill text-primary"></i></span>
            <input type="text" id="identifiant" name="identifiant" class="form-control"
                   value="<?= htmlspecialchars($identifiant) ?>"
                   placeholder="ex: admin" required autofocus>
          </div>
        </div>
        <div class="mb-4">
          <label class="form-label fw-semibold" for="mot_de_passe">Mot de passe</label>
          <div class="input-group">
            <span class="input-group-text bg-white"><i class="bi bi-lock-fill text-primary"></i></span>
            <input type="password" id="mot_de_passe" name="mot_de_passe" class="form-control"
                   placeholder="••••••••" required>
            <button type="button" class="btn btn-outline-secondary" id="togglePwd">
              <i class="bi bi-eye-fill" id="eyeIcon"></i>
            </button>
          </div>
        </div>
        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold rounded-3">
          <i class="bi bi-box-arrow-in-right me-2"></i>Se connecter
        </button>
      </form>

      <hr class="my-4">
      <div class="bg-light rounded-3 p-3 small text-muted">
        <strong>Comptes par défaut :</strong><br>
        <code>admin</code> / <code>Admin@2026</code> (Super Administrateur)<br>
        <code>manager1</code> / <code>Manager@2026</code> (Manager)<br>
        <code>caissier1</code> / <code>Caissier@2026</code> (Caissier)
      </div>
    </div>
  </div>
  <p class="text-center text-muted small mt-3">© <?= date('Y') ?> <?= htmlspecialchars(APP_NAME) ?></p>
</div>

<script src="<?= BASE_URL ?>assets/js/bootstrap.bundle.min.js"></script>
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
</body>
</html>
