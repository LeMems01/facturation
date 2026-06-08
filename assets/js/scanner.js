/**
 * assets/js/scanner.js
 * Module de lecture de codes-barres basé sur QuaggaJS
 *
 * API publique :
 *   BarcodeScanner.start(containerId, onDetected, options)
 *   BarcodeScanner.stop()
 *   BarcodeScanner.reset()
 *   BarcodeScanner.isRunning()
 */
'use strict';

const BarcodeScanner = (function () {

    // ── État interne 
    let _running       = false;
    let _onDetected    = null;
    let _lastCode      = null;
    let _lastTime      = 0;
    const DEBOUNCE_MS  = 1500; // Délai anti-rebond entre deux détections identiques

    // ── Dessin overlay 
    function _onProcessed(result) {
        const ctx    = Quagga.canvas.ctx.overlay;
        const canvas = Quagga.canvas.dom.overlay;
        if (!ctx || !canvas) return;

        const W = parseInt(canvas.getAttribute('width')  || 0);
        const H = parseInt(canvas.getAttribute('height') || 0);
        ctx.clearRect(0, 0, W, H);

        if (!result) return;

        // Boîtes secondaires (vert pâle)
        if (Array.isArray(result.boxes)) {
            result.boxes
                .filter(b => b !== result.box)
                .forEach(b => Quagga.ImageDebug.drawPath(b, { x: 0, y: 1 }, ctx, {
                    color: 'rgba(0,200,0,0.4)', lineWidth: 2
                }));
        }

        // Boîte principale (bleu)
        if (result.box) {
            Quagga.ImageDebug.drawPath(result.box, { x: 0, y: 1 }, ctx, {
                color: '#007bff', lineWidth: 2
            });
        }

        // Ligne de lecture (rouge) si code trouvé
        if (result.codeResult && result.codeResult.code && result.line) {
            Quagga.ImageDebug.drawPath(result.line, { x: 'x', y: 'y' }, ctx, {
                color: '#ff3333', lineWidth: 3
            });
        }
    }

    // ── Détection 
    function _onDetectedInternal(result) {
        const code = result && result.codeResult && result.codeResult.code;
        if (!code) return;

        const now = Date.now();
        // Anti-rebond : ignorer le même code dans la fenêtre de debounce
        if (code === _lastCode && now - _lastTime < DEBOUNCE_MS) return;

        _lastCode = code;
        _lastTime = now;

        // Flash visuel
        const vp = document.getElementById('scanner-viewport');
        if (vp) {
            vp.classList.add('detected');
            setTimeout(() => vp.classList.remove('detected'), 350);
        }

        if (typeof _onDetected === 'function') {
            _onDetected(code);
        }
    }

    // ── Affichage d'erreur 
    function _setError(msg) {
        console.error('[BarcodeScanner]', msg);
        const el = document.getElementById('scanner-error');
        if (el) {
            el.textContent = msg;
            el.classList.remove('d-none');
        }
    }

    function _clearError() {
        const el = document.getElementById('scanner-error');
        if (el) el.classList.add('d-none');
    }

    function _setStatus(text, badgeClass) {
        const el = document.getElementById('scanner-status');
        if (!el) return;
        el.textContent = text;
        el.className = 'badge ' + (badgeClass || 'bg-secondary') + ' ms-auto';
    }

    // ── API publique 

    function start(containerId, onDetected, options) {
        if (_running) {
            console.warn('[BarcodeScanner] Déjà actif, ignoré.');
            return;
        }

        options = options || {};
        _onDetected = onDetected;
        _clearError();

        const container = document.getElementById(containerId);
        if (!container) {
            _setError('Conteneur #' + containerId + ' introuvable.');
            return;
        }

        // Vérification de la disponibilité de la caméra
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            _setError(
                'Caméra non disponible. ' +
                'Vérifiez que la page est servie en HTTPS ou sur localhost, ' +
                'et que les permissions sont accordées.'
            );
            return;
        }

        _setStatus('Initialisation…', 'bg-warning text-dark');

        const config = {
            inputStream: {
                name: 'Live',
                type: 'LiveStream',
                target: container,
                constraints: {
                    width:       { min: 320, ideal: 640,  max: 1280 },
                    height:      { min: 240, ideal: 480,  max: 720  },
                    facingMode:  options.facingMode || 'environment',
                    aspectRatio: { ideal: 1.333 }
                }
            },
            locator: {
                patchSize:  'medium',
                halfSample: true
            },
            numOfWorkers: Math.min(navigator.hardwareConcurrency || 2, 4),
            frequency: 10,
            decoder: {
                readers: [
                    'ean_reader',
                    'ean_8_reader',
                    'code_128_reader',
                    'code_39_reader',
                    'upc_reader',
                    'upc_e_reader',
                    'codabar_reader',
                    'i2of5_reader'
                ]
            },
            locate: true
        };

        Quagga.init(config, function (err) {
            if (err) {
                let msg = 'Erreur caméra.';
                if (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError') {
                    msg = 'Accès caméra refusé. Autorisez-le dans les paramètres du navigateur.';
                } else if (err.name === 'NotFoundError' || err.name === 'DevicesNotFoundError') {
                    msg = 'Aucune caméra détectée sur cet appareil.';
                } else if (err.name === 'NotReadableError' || err.name === 'TrackStartError') {
                    msg = 'Caméra déjà utilisée par une autre application.';
                } else if (err.name === 'OverconstrainedError') {
                    msg = 'Résolution caméra non supportée. Essayez avec une autre caméra.';
                } else if (err.message) {
                    msg = 'Erreur : ' + err.message;
                }
                _setError(msg);
                _setStatus('Erreur', 'bg-danger');
                _updateButtons(false);
                return;
            }

            Quagga.start();
            _running = true;
            _setStatus('Scanner actif – Présentez un code-barres', 'bg-success');
            _updateButtons(true);
        });

        Quagga.onProcessed(_onProcessed);
        Quagga.onDetected(_onDetectedInternal);
    }

    /**
     * Arrête le scanner et libère la caméra.
     */
    function stop() {
        if (!_running) return;
        try { Quagga.stop(); } catch (e) { /* ignore */ }
        _running   = false;
        _lastCode  = null;
        _lastTime  = 0;
        _setStatus('Scanner arrêté', 'bg-secondary');
        _updateButtons(false);
    }

    /**
     * Réinitialise le debounce (permet de re-scanner le même code immédiatement).
     */
    function reset() {
        _lastCode = null;
        _lastTime = 0;
    }

    /** @returns {boolean} */
    function isRunning() { return _running; }

    // ── Helpers UI 
    function _updateButtons(scanning) {
        const startBtn = document.getElementById('btn-start-scanner');
        const stopBtn  = document.getElementById('btn-stop-scanner');
        if (startBtn) startBtn.disabled = scanning;
        if (stopBtn)  stopBtn.disabled  = !scanning;
    }

    // ── Export 
    return { start, stop, reset, isRunning };

})();
