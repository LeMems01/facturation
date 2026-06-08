═══════════════════════════════════════════════════════════════════════════════
  SYSTÈME DE FACTURATION AVEC LECTURE DE CODES-BARRES
  Université Protestante au Congo – FASI – PHP Procédural – 2025/2026
═══════════════════════════════════════════════════════════════════════════════

─── PRÉREQUIS ──────────────────────────────────────────────────────────────────
  • PHP 8.0 ou supérieur (extensions : json, session)
  • Serveur web : Apache (XAMPP/WAMP) ou PHP built-in server
  • Navigateur moderne avec accès HTTPS ou localhost (requis pour la caméra)
  • Connexion internet pour charger Bootstrap 5 et QuaggaJS (CDN)

─── INSTALLATION RAPIDE ────────────────────────────────────────────────────────

  Option 1 – XAMPP / WAMP (recommandé)
  ─────────────────────────────────────
  1. Copier le dossier « facturation » dans :
       XAMPP : C:\xampp\htdocs\
       WAMP  : C:\wamp64\www\
  2. Démarrer Apache.
  3. Ouvrir : http://localhost/facturation/
  4. La BASE_URL est auto-détectée. Si le dossier porte un autre nom,
     modifier la ligne dans config/config.php :
       define('BASE_URL', '/NOM_DU_DOSSIER/');

  Option 2 – Serveur PHP intégré
  ────────────────────────────────
  Dans un terminal, depuis le dossier « facturation » :
       php -S localhost:8080
  Puis ouvrir : http://localhost:8080/

  Option 3 – Serveur distant (HTTPS)
  ─────────────────────────────────────
  Uploader le dossier « facturation » via FTP/SFTP dans le répertoire public.
  La caméra fonctionne nativement en HTTPS.

─── COMPTES PAR DÉFAUT ──────────────────────────────────────────────────────────

  ┌─────────────────┬──────────────────┬───────────────────────────┐
  │  Identifiant    │  Mot de passe    │  Rôle                     │
  ├─────────────────┼──────────────────┼───────────────────────────┤
  │  admin          │  Admin@2026      │  Super Administrateur     │
  │  manager1       │  Manager@2026    │  Manager                  │
  │  caissier1      │  Caissier@2026   │  Caissier                 │
  └─────────────────┴──────────────────┴───────────────────────────┘

  ⚠  Changer les mots de passe après la première connexion.

─── UTILISATION DU SCANNER ──────────────────────────────────────────────────────

  Les deux pages avec scanner de codes-barres :
    1. modules/produits/enregistrer.php   → Enregistrement d'un produit
    2. modules/facturation/nouvelle-facture.php → Création d'une facture

  Pour utiliser le scanner :
    • Cliquer « Démarrer » → autoriser l'accès à la caméra dans le navigateur
    • Présenter un code-barres EAN-13, EAN-8, Code128, UPC, etc.
    • Le code est détecté automatiquement et affiché dans le champ
    • Cliquer « Appliquer » (enregistrement) ou attendre l'auto-remplissage (facture)
    • Saisir le code manuellement si la caméra n'est pas disponible

  ⚠  La caméra nécessite HTTPS ou localhost (restriction des navigateurs modernes).
  ⚠  Sur mobile, utiliser Chrome ou Firefox avec accès à la caméra arrière.

─── STRUCTURE DES FICHIERS ──────────────────────────────────────────────────────

  facturation/
  ├── index.php                        Tableau de bord
  ├── config/config.php                Configuration globale (TVA, chemins…)
  ├── auth/
  │   ├── login.php                    Page de connexion
  │   ├── logout.php                   Déconnexion
  │   └── session.php                  Gestion sessions et contrôle d'accès
  ├── modules/
  │   ├── produits/
  │   │   ├── enregistrer.php   [★ SCANNER 1]  Enregistrement produit
  │   │   ├── lire.php                  Endpoint AJAX – lecture produit
  │   │   └── liste.php                 Catalogue des produits
  │   ├── facturation/
  │   │   ├── nouvelle-facture.php [★ SCANNER 2]  Création de facture
  │   │   ├── calcul.php                Endpoint AJAX – gestion panier
  │   │   └── afficher-facture.php      Affichage et impression
  │   └── admin/
  │       ├── gestion-comptes.php       Liste des utilisateurs
  │       ├── ajouter-compte.php        Création d'un compte
  │       └── supprimer-compte.php      Suppression d'un compte
  ├── data/
  │   ├── produits.json                 Catalogue produits (persistance)
  │   ├── factures.json                 Factures enregistrées (persistance)
  │   └── utilisateurs.json             Comptes utilisateurs (persistance)
  ├── includes/
  │   ├── fonctions-auth.php            Authentification et gestion comptes
  │   ├── fonctions-produits.php        CRUD produits + validation
  │   ├── fonctions-factures.php        Calculs et création de factures
  │   ├── header.php                    En-tête HTML + navigation
  │   └── footer.php                    Pied de page HTML
  ├── assets/
  │   ├── css/style.css                 Styles CSS personnalisés
  │   └── js/scanner.js       [★ SCANNER]  Module QuaggaJS
  ├── rapports/
  │   ├── rapport-journalier.php        Ventes par jour
  │   └── rapport-mensuel.php           Ventes par mois
  └── README.txt                        Ce fichier

─── PERMISSIONS FICHIERS (Linux/Mac) ───────────────────────────────────────────

  chmod 664 data/*.json
  chmod 755 data/

─── SÉCURITÉ ────────────────────────────────────────────────────────────────────

  • Mots de passe hachés avec password_hash() (bcrypt, coût 10)
  • Sessions sécurisées avec session_regenerate_id() à la connexion
  • Sorties HTML protégées avec htmlspecialchars()
  • Verrouillage des fichiers JSON (flock) pour les écritures concurrentes
  • Contrôle d'accès RBAC sur chaque page

─── LIBRAIRIES EXTERNES (CDN) ───────────────────────────────────────────────────

  • Bootstrap 5.3.2   https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/
  • Bootstrap Icons   https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/
  • QuaggaJS 0.12.1   https://cdnjs.cloudflare.com/ajax/libs/quagga/0.12.1/

═══════════════════════════════════════════════════════════════════════════════
