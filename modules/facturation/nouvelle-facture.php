<?php
/**
 * modules/facturation/nouvelle-facture.php
 * Création d'une nouvelle facture avec lecture de codes-barres (Scanner 2)
 * Rôles autorisés : Caissier, Manager, Super Administrateur
 */
if (!defined('BASE_PATH')) define('BASE_PATH', realpath(dirname(dirname(__DIR__))));
require_once BASE_PATH . '/auth/session.php';
require_once BASE_PATH . '/includes/fonctions-produits.php';
require_once BASE_PATH . '/includes/fonctions-factures.php';

require_role([ROLE_CAISSIER, ROLE_MANAGER, ROLE_SUPERADMIN]);

$pageTitle = 'Nouvelle Facture';

// Initialiser le panier
if (!isset($_SESSION['panier'])) $_SESSION['panier'] = [];

require_once BASE_PATH . '/includes/header.php';
?>

<div class="d-flex align-items-center mb-4">
  <i class="bi bi-receipt fs-2 text-primary me-3"></i>
  <div>
    <h3 class="mb-0 fw-bold">Nouvelle Facture</h3>
    <small class="text-muted">Scannez ou saisissez le code-barres de chaque article</small>
  </div>
</div>

<div class="row g-4">

  <!-- ── Colonne gauche : scanner + ajout article ─────────────────────────── -->
  <div class="col-lg-5">

    <!-- Scanner -->
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-header bg-dark text-white d-flex align-items-center">
        <i class="bi bi-camera-video-fill me-2"></i>
        <span class="fw-semibold">Lecteur de codes-barres</span>
        <span id="scanner-status" class="badge bg-secondary ms-auto">Inactif</span>
      </div>
      <div class="card-body p-3">
        <div id="scanner-viewport" class="scanner-viewport mb-3">
          <div id="interactive" class="viewport"></div>
        </div>
        <div id="scanner-error" class="alert alert-danger py-2 small d-none"></div>
        <div class="d-flex gap-2 mb-3">
          <button id="btn-start-scanner" class="btn btn-success btn-sm flex-fill" onclick="startScannerFacture()">
            <i class="bi bi-camera-video me-1"></i>Démarrer
          </button>
          <button id="btn-stop-scanner" class="btn btn-secondary btn-sm flex-fill" onclick="stopScanner()" disabled>
            <i class="bi bi-stop-circle me-1"></i>Arrêter
          </button>
        </div>
        <div class="input-group input-group-sm">
          <span class="input-group-text"><i class="bi bi-upc"></i></span>
          <input type="text" id="code-display" class="form-control font-monospace"
                 placeholder="Code-barres détecté…"
                 onkeydown="if(event.key==='Enter'){event.preventDefault();rechercherProduit();}">
          <button class="btn btn-outline-primary btn-sm" onclick="rechercherProduit()">
            <i class="bi bi-search"></i>
          </button>
        </div>
      </div>
    </div>

    <!-- Informations article + quantité -->
    <div class="card border-0 shadow-sm" id="card-article" style="display:none!important">
      <div class="card-header bg-primary text-white">
        <i class="bi bi-box-seam me-2"></i><span class="fw-semibold">Article sélectionné</span>
      </div>
      <div class="card-body">
        <div id="info-produit" class="mb-3"></div>
        <div class="mb-3">
          <label class="form-label fw-semibold" for="quantite-input">Quantité</label>
          <div class="input-group">
            <button class="btn btn-outline-secondary" onclick="changerQt(-1)">−</button>
            <input type="number" id="quantite-input" class="form-control text-center fw-bold"
                   value="1" min="1" max="9999">
            <button class="btn btn-outline-secondary" onclick="changerQt(1)">+</button>
          </div>
        </div>
        <button class="btn btn-success w-100 fw-semibold" onclick="ajouterAuPanier()">
          <i class="bi bi-cart-plus-fill me-2"></i>Ajouter au panier
        </button>
        <div id="msg-article" class="mt-2 small"></div>
      </div>
    </div>

    <!-- Message produit non trouvé -->
    <div id="card-not-found" class="alert alert-warning" style="display:none">
      <i class="bi bi-exclamation-triangle-fill me-2"></i>
      Produit non référencé. <strong>Demandez au Manager de l'enregistrer.</strong>
    </div>

  </div>

  <!-- ── Colonne droite : panier / facture en cours  -->
  <div class="col-lg-7">
    <div class="card border-0 shadow-sm h-100 d-flex flex-column">
      <div class="card-header bg-primary text-white d-flex align-items-center">
        <i class="bi bi-cart3 me-2"></i>
        <span class="fw-semibold">Facture en cours</span>
        <span id="badge-articles" class="badge bg-warning text-dark ms-2">0 article(s)</span>
        <button class="btn btn-sm btn-outline-light ms-auto" onclick="viderPanier()"
                title="Vider le panier">
          <i class="bi bi-trash3"></i>
        </button>
      </div>

      <div class="card-body p-0 flex-grow-1">
        <div id="panier-vide" class="text-center text-muted py-5">
          <i class="bi bi-cart-x fs-1 opacity-25"></i>
          <p class="mt-2">Le panier est vide.<br>Scannez un article pour commencer.</p>
        </div>
        <div class="table-responsive" id="panier-table-wrapper" style="display:none">
          <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light sticky-top">
              <tr>
                <th>Désignation</th>
                <th class="text-end">P.U. HT</th>
                <th class="text-center">Qté</th>
                <th class="text-end">S-Total HT</th>
                <th></th>
              </tr>
            </thead>
            <tbody id="panier-body"></tbody>
          </table>
        </div>
      </div>

      <!-- Totaux -->
      <div class="card-footer bg-light p-3" id="totaux-section" style="display:none">
        <div class="d-flex justify-content-between mb-1">
          <span class="text-muted">Total HT</span>
          <strong id="total-ht">0 <?= DEVISE ?></strong>
        </div>
        <div class="d-flex justify-content-between mb-1">
          <span class="text-muted">TVA (<?= (int)(TVA_RATE*100) ?>%)</span>
          <strong id="total-tva">0 <?= DEVISE ?></strong>
        </div>
        <hr class="my-2">
        <div class="d-flex justify-content-between fs-5 fw-bold text-primary">
          <span>Net à payer</span>
          <span id="total-ttc">0 <?= DEVISE ?></strong>
        </div>
        <button class="btn btn-success w-100 mt-3 py-2 fw-bold fs-5" onclick="validerFacture()">
          <i class="bi bi-check-circle-fill me-2"></i>Valider et imprimer la facture
        </button>
      </div>

    </div>
  </div>
</div>

<!-- QuaggaJS -->
<script src="<?= BASE_URL ?>assets/js/quagga.min.js"></script>
<script src="<?= BASE_URL ?>assets/js/scanner.js"></script>
<script>
const BASE_URL  = '<?= BASE_URL ?>';
const DEVISE    = '<?= DEVISE ?>';
let produitEnCours = null;

// ── Scanner ──────────────────────────────────────────────────────────────────
function startScannerFacture() {
    BarcodeScanner.start('interactive', function(code) {
        document.getElementById('code-display').value = code;
        rechercherProduit(code);
    });
}
function stopScanner() { BarcodeScanner.stop(); }

// ── Rechercher un produit ────────────────────────────────────────────────────
function rechercherProduit(code) {
    const val = code || document.getElementById('code-display').value.trim();
    if (!val) return;
    document.getElementById('code-display').value = val;

    hide('card-article');
    hide('card-not-found');

    fetch(BASE_URL + 'modules/produits/lire.php?code=' + encodeURIComponent(val))
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                produitEnCours = data.produit;
                document.getElementById('info-produit').innerHTML =
                    '<div class="bg-light rounded p-3">' +
                    '<p class="fw-bold mb-1 fs-6">' + esc(produitEnCours.nom) + '</p>' +
                    '<p class="mb-1 text-muted small">Code : <code>' + esc(produitEnCours.code_barre) + '</code></p>' +
                    '<p class="mb-1">Prix HT : <strong>' + fmt(produitEnCours.prix_unitaire_ht) + '</strong></p>' +
                    '<p class="mb-0">Stock : <span class="badge ' +
                    (produitEnCours.quantite_stock > 10 ? 'bg-success' : produitEnCours.quantite_stock > 0 ? 'bg-warning text-dark' : 'bg-danger') +
                    '">' + produitEnCours.quantite_stock + ' unités</span></p></div>';
                document.getElementById('quantite-input').max = produitEnCours.quantite_stock;
                document.getElementById('quantite-input').value = 1;
                show('card-article');
                document.getElementById('quantite-input').focus();
            } else {
                produitEnCours = null;
                show('card-not-found');
            }
        })
        .catch(() => alert('Erreur réseau.'));
}

// ── Panier ───────────────────────────────────────────────────────────────────
function changerQt(delta) {
    const el = document.getElementById('quantite-input');
    el.value = Math.max(1, parseInt(el.value || 1) + delta);
}

function ajouterAuPanier() {
    if (!produitEnCours) return;
    const qt = parseInt(document.getElementById('quantite-input').value) || 1;
    const msg = document.getElementById('msg-article');

    const fd = new FormData();
    fd.append('action',      'ajouter_article');
    fd.append('code_barre',  produitEnCours.code_barre);
    fd.append('quantite',    qt);

    fetch(BASE_URL + 'modules/facturation/calcul.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                renderPanier(data.panier, data.totaux);
                msg.innerHTML = '<span class="text-success"><i class="bi bi-check-circle-fill"></i> ' + esc(data.message) + '</span>';
                hide('card-article');
                document.getElementById('code-display').value = '';
                produitEnCours = null;
                BarcodeScanner.reset();
            } else {
                msg.innerHTML = '<span class="text-danger"><i class="bi bi-x-circle-fill"></i> ' + esc(data.message) + '</span>';
            }
        })
        .catch(() => { msg.innerHTML = '<span class="text-danger">Erreur réseau.</span>'; });
}

function supprimerLigne(code) {
    const fd = new FormData();
    fd.append('action', 'supprimer_article');
    fd.append('code_barre', code);
    fetch(BASE_URL + 'modules/facturation/calcul.php', { method: 'POST', body: fd })
        .then(r => r.json()).then(data => { if (data.success) renderPanier(data.panier, data.totaux); });
}

function viderPanier() {
    if (!confirm('Vider le panier ?')) return;
    const fd = new FormData(); fd.append('action', 'vider_panier');
    fetch(BASE_URL + 'modules/facturation/calcul.php', { method: 'POST', body: fd })
        .then(r => r.json()).then(data => { if (data.success) renderPanier(data.panier, data.totaux); });
}

function validerFacture() {
    if (!confirm('Valider et enregistrer la facture ?')) return;
    const fd = new FormData(); fd.append('action', 'valider_facture');
    fetch(BASE_URL + 'modules/facturation/calcul.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                window.location.href = BASE_URL + 'modules/facturation/afficher-facture.php?id=' +
                    encodeURIComponent(data.id_facture);
            } else {
                alert('Erreur : ' + data.message);
            }
        });
}

function renderPanier(panier, totaux) {
    const tbody  = document.getElementById('panier-body');
    const badge  = document.getElementById('badge-articles');
    const vide   = document.getElementById('panier-vide');
    const table  = document.getElementById('panier-table-wrapper');
    const totSec = document.getElementById('totaux-section');

    tbody.innerHTML = '';
    badge.textContent = panier.length + ' article(s)';

    if (panier.length === 0) {
        show('panier-vide'); hide('panier-table-wrapper'); hide('totaux-section'); return;
    }
    hide('panier-vide'); show('panier-table-wrapper'); show('totaux-section');

    panier.forEach(item => {
        const tr = document.createElement('tr');
        tr.innerHTML =
            '<td>' + esc(item.nom) + '</td>' +
            '<td class="text-end font-monospace">' + fmt(item.prix_unitaire_ht) + '</td>' +
            '<td class="text-center">' + item.quantite + '</td>' +
            '<td class="text-end font-monospace fw-semibold">' + fmt(item.sous_total_ht) + '</td>' +
            '<td class="text-center"><button class="btn btn-sm btn-outline-danger py-0" ' +
            'onclick="supprimerLigne(\'' + esc(item.code_barre) + '\')"><i class="bi bi-x-lg"></i></button></td>';
        tbody.appendChild(tr);
    });

    document.getElementById('total-ht').textContent  = fmt(totaux.total_ht);
    document.getElementById('total-tva').textContent = fmt(totaux.tva);
    document.getElementById('total-ttc').textContent = fmt(totaux.total_ttc);
}

// ── Utilitaires ──────────────────────────────────────────────────────────────
function fmt(n) { return new Intl.NumberFormat('fr-FR').format(n) + ' ' + DEVISE; }
function esc(s) { return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
function show(id) { const e = document.getElementById(id); if(e) e.style.display = ''; }
function hide(id) { const e = document.getElementById(id); if(e) e.style.display = 'none'; }

// Charger le panier depuis la session au démarrage
window.addEventListener('load', function() {
    const fd = new FormData(); fd.append('action', 'get_panier');
    fetch(BASE_URL + 'modules/facturation/calcul.php', { method: 'POST', body: fd })
        .then(r => r.json()).then(data => { if (data.success) renderPanier(data.panier, data.totaux); });
});
</script>

<?php require_once BASE_PATH . '/includes/footer.php'; ?>
