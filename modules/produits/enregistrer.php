<?php
/**
 * modules/produits/enregistrer.php
 * Enregistrement d'un produit avec lecture de code-barres (Scanner 1)
 * Rôles autorisés : Manager, Super Administrateur
 */
if (!defined('BASE_PATH')) define('BASE_PATH', realpath(dirname(dirname(__DIR__))));
require_once BASE_PATH . '/auth/session.php';
require_once BASE_PATH . '/includes/fonctions-produits.php';

require_role([ROLE_MANAGER, ROLE_SUPERADMIN]);

$pageTitle = 'Enregistrement Produit';

$erreurs  = [];
$succes   = '';
$produit  = null;
$formData = [
    'code_barre'       => '',
    'nom'              => '',
    'prix_unitaire_ht' => '',
    'date_expiration'  => '',
    'quantite_stock'   => '',
];

// ── Traitement du formulaire ─────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'enregistrer') {
    $formData = [
        'code_barre'       => trim($_POST['code_barre']       ?? ''),
        'nom'              => trim($_POST['nom']              ?? ''),
        'prix_unitaire_ht' => trim($_POST['prix_unitaire_ht'] ?? ''),
        'date_expiration'  => trim($_POST['date_expiration']  ?? ''),
        'quantite_stock'   => trim($_POST['quantite_stock']   ?? ''),
    ];
    $result = enregistrer_produit($formData);
    if ($result['success']) {
        set_flash('success', $result['message'] . " ({$formData['code_barre']})");
        header('Location: ' . BASE_URL . 'modules/produits/liste.php');
        exit;
    } else {
        $erreurs[] = $result['message'];
    }
}

// ── Pré-remplissage si code fourni (via AJAX ou GET) ─────────────────────────
$codePrefill = htmlspecialchars(trim($_GET['code'] ?? ''));
if ($codePrefill) {
    $formData['code_barre'] = $codePrefill;
    $existant = trouver_produit($codePrefill);
    if ($existant) {
        $produit  = $existant;
        $formData = array_merge($formData, [
            'nom'              => $existant['nom'],
            'prix_unitaire_ht' => $existant['prix_unitaire_ht'],
            'date_expiration'  => $existant['date_expiration'],
            'quantite_stock'   => $existant['quantite_stock'],
        ]);
    }
}

require_once BASE_PATH . '/includes/header.php';
?>

<div class="row justify-content-center">
<div class="col-lg-10 col-xl-9">

  <div class="d-flex align-items-center mb-4">
    <i class="bi bi-upc-scan fs-2 text-primary me-3"></i>
    <div>
      <h3 class="mb-0 fw-bold">Enregistrement d'un produit</h3>
      <small class="text-muted">Scannez le code-barres ou entrez-le manuellement</small>
    </div>
  </div>

  <?php foreach ($erreurs as $e): ?>
    <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($e) ?></div>
  <?php endforeach; ?>

  <?php if ($produit): ?>
    <div class="alert alert-info">
      <i class="bi bi-info-circle-fill me-2"></i>
      Produit déjà référencé : <strong><?= htmlspecialchars($produit['nom']) ?></strong> –
      Stock actuel : <strong><?= (int)$produit['quantite_stock'] ?></strong> unités.
      Vous pouvez modifier les informations ci-dessous.
    </div>
  <?php endif; ?>

  <div class="row g-4">

    <!-- ── Scanner ──────────────────────────────────────────────────────── -->
    <div class="col-lg-5">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-header bg-dark text-white d-flex align-items-center">
          <i class="bi bi-camera-video-fill me-2"></i>
          <span class="fw-semibold">Scanner de codes-barres</span>
          <span id="scanner-status" class="badge bg-secondary ms-auto">Inactif</span>
        </div>
        <div class="card-body p-3">
          <div id="scanner-viewport" class="scanner-viewport mb-3">
            <div id="interactive" class="viewport"></div>
          </div>
          <div id="scanner-error" class="alert alert-danger py-2 small d-none"></div>
          <div class="d-flex gap-2">
            <button id="btn-start-scanner" class="btn btn-success btn-sm flex-fill" onclick="startScannerProduit()">
              <i class="bi bi-camera-video me-1"></i>Démarrer
            </button>
            <button id="btn-stop-scanner" class="btn btn-secondary btn-sm flex-fill" onclick="stopScanner()" disabled>
              <i class="bi bi-stop-circle me-1"></i>Arrêter
            </button>
          </div>
          <div class="mt-3">
            <label class="form-label fw-semibold small">Code détecté :</label>
            <div class="input-group input-group-sm">
              <input type="text" id="code-display" class="form-control font-monospace"
                     placeholder="En attente…" readonly>
              <button class="btn btn-outline-primary" type="button" onclick="appliquerCode()">
                <i class="bi bi-check2"></i> Appliquer
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ── Formulaire ───────────────────────────────────────────────────── -->
    <div class="col-lg-7">
      <div class="card border-0 shadow-sm">
        <div class="card-header bg-primary text-white">
          <i class="bi bi-pencil-square me-2"></i>
          <span class="fw-semibold">Informations du produit</span>
        </div>
        <div class="card-body p-4">
          <form method="POST" id="formProduit" novalidate>
            <input type="hidden" name="action" value="enregistrer">

            <div class="mb-3">
              <label class="form-label fw-semibold" for="code_barre">Code-barres <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text"><i class="bi bi-upc text-primary"></i></span>
                <input type="text" id="code_barre" name="code_barre" class="form-control font-monospace"
                       value="<?= htmlspecialchars($formData['code_barre']) ?>"
                       placeholder="ex: 3017620422003" required>
                <button type="button" class="btn btn-outline-secondary" onclick="verifierCode()">
                  <i class="bi bi-search"></i>
                </button>
              </div>
              <div id="code-feedback" class="form-text"></div>
            </div>

            <div class="mb-3">
              <label class="form-label fw-semibold" for="nom">Nom du produit <span class="text-danger">*</span></label>
              <input type="text" id="nom" name="nom" class="form-control"
                     value="<?= htmlspecialchars($formData['nom']) ?>"
                     placeholder="ex: Huile de palme 1L" required>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-sm-6">
                <label class="form-label fw-semibold" for="prix_unitaire_ht">
                  Prix unitaire HT (<?= DEVISE ?>) <span class="text-danger">*</span>
                </label>
                <div class="input-group">
                  <input type="number" id="prix_unitaire_ht" name="prix_unitaire_ht" class="form-control"
                         value="<?= htmlspecialchars($formData['prix_unitaire_ht']) ?>"
                         min="1" step="1" placeholder="ex: 1200" required>
                  <span class="input-group-text"><?= DEVISE ?></span>
                </div>
              </div>
              <div class="col-sm-6">
                <label class="form-label fw-semibold" for="quantite_stock">
                  Quantité en stock <span class="text-danger">*</span>
                </label>
                <input type="number" id="quantite_stock" name="quantite_stock" class="form-control"
                       value="<?= htmlspecialchars($formData['quantite_stock']) ?>"
                       min="0" step="1" placeholder="ex: 50" required>
              </div>
            </div>

            <div class="mb-4">
              <label class="form-label fw-semibold" for="date_expiration">
                Date d'expiration <span class="text-danger">*</span>
              </label>
              <input type="date" id="date_expiration" name="date_expiration" class="form-control"
                     value="<?= htmlspecialchars($formData['date_expiration']) ?>" required>
            </div>

            <div class="d-flex gap-2">
              <button type="submit" class="btn btn-primary flex-fill fw-semibold">
                <i class="bi bi-save2-fill me-2"></i>Enregistrer le produit
              </button>
              <a href="<?= BASE_URL ?>modules/produits/liste.php" class="btn btn-outline-secondary">
                <i class="bi bi-list-ul"></i>
              </a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
</div>

<!-- QuaggaJS -->
<script src="<?= BASE_URL ?>assets/js/quagga.min.js"></script>
<script src="<?= BASE_URL ?>assets/js/scanner.js"></script>
<script>
const BASE_URL = '<?= BASE_URL ?>';

function startScannerProduit() {
    BarcodeScanner.start('interactive', function(code) {
        document.getElementById('code-display').value = code;
        appliquerCode(code);
    });
}

function stopScanner() {
    BarcodeScanner.stop();
}

function appliquerCode(code) {
    const val = code || document.getElementById('code-display').value.trim();
    if (!val) return;
    document.getElementById('code_barre').value = val;
    verifierCode(val);
}

function verifierCode(codeParam) {
    const code = codeParam || document.getElementById('code_barre').value.trim();
    if (!code) return;
    const fb = document.getElementById('code-feedback');
    fb.textContent = 'Vérification…';
    fb.className = 'form-text text-muted';

    fetch(BASE_URL + 'modules/produits/lire.php?code=' + encodeURIComponent(code))
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const p = data.produit;
                document.getElementById('nom').value              = p.nom || '';
                document.getElementById('prix_unitaire_ht').value = p.prix_unitaire_ht || '';
                document.getElementById('date_expiration').value  = p.date_expiration || '';
                document.getElementById('quantite_stock').value   = p.quantite_stock ?? '';
                fb.textContent = '✔ Produit existant chargé – vous pouvez modifier les informations.';
                fb.className   = 'form-text text-success fw-semibold';
            } else {
                fb.textContent = '✚ Nouveau produit – remplissez le formulaire.';
                fb.className   = 'form-text text-info fw-semibold';
            }
        })
        .catch(() => {
            fb.textContent = 'Erreur réseau lors de la vérification.';
            fb.className   = 'form-text text-danger';
        });
}

// Auto-vérification si code pré-rempli
window.addEventListener('load', function() {
    const code = document.getElementById('code_barre').value.trim();
    if (code) verifierCode(code);
});
</script>

<?php require_once BASE_PATH . '/includes/footer.php'; ?>
