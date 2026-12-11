/**
 * Woodson Chapel — Mobile & Tablet PWA Install Prompt
 * - Shows a one-time install prompt with platform-specific instructions on compatible mobile/tablet devices.
 * - If previously dismissed, shows a quiet install bar at the very bottom of the page (mobile & tablet only).
 * - Never shown on desktop or when already running as an installed standalone PWA.
 */
(function () {
    'use strict';

    var STORAGE_KEY = 'woodson_pwa_prompt_dismissed_v1';

    // Already running as an installed PWA? Do nothing.
    var isStandalone = (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches)
        || window.navigator.standalone === true;
    if (isStandalone) return;

    // Mobile & tablet detection only (exclude desktop)
    var ua = navigator.userAgent || '';
    var isIOS = /iPhone|iPad|iPod/i.test(ua)
        || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    var isAndroid = /Android/i.test(ua);
    var isTouchTabletOrMobile = isIOS || isAndroid
        || (/Mobile|Tablet|Silk|Kindle/i.test(ua))
        || (window.matchMedia && window.matchMedia('(pointer: coarse)').matches && window.innerWidth <= 1024);

    if (!isTouchTabletOrMobile) return;

    // Must be a PWA-compatible environment (HTTPS or localhost, or iOS Safari)
    var isSecure = window.isSecureContext || location.hostname === 'localhost' || location.hostname === '127.0.0.1';
    if (!isSecure && !isIOS) return;

    var deferredPrompt = null;
    var modalEl = null;
    var bottomBarEl = null;

    function isDismissed() {
        try { return localStorage.getItem(STORAGE_KEY) === '1'; } catch (e) { return false; }
    }

    function markDismissed() {
        try { localStorage.setItem(STORAGE_KEY, '1'); } catch (e) {}
    }

    function injectStyles() {
        if (document.getElementById('woodsonPwaStyles')) return;
        var style = document.createElement('style');
        style.id = 'woodsonPwaStyles';
        style.textContent =
            '.wpwa-overlay{position:fixed;inset:0;z-index:10050;background:rgba(15,23,42,.58);backdrop-filter:blur(4px);display:flex;align-items:flex-end;justify-content:center;padding:1rem;}' +
            '.wpwa-overlay[hidden]{display:none!important;}' +
            '.wpwa-card{width:100%;max-width:440px;background:#fff;color:#1e293b;border-radius:18px;padding:1.25rem 1.25rem 1.15rem;box-shadow:0 18px 48px rgba(15,23,42,.28);font-family:system-ui,-apple-system,sans-serif;}' +
            '.wpwa-head{display:flex;align-items:center;gap:.75rem;margin-bottom:.7rem;}' +
            '.wpwa-icon{width:46px;height:46px;border-radius:12px;flex-shrink:0;box-shadow:0 4px 10px rgba(36,54,73,.2);}' +
            '.wpwa-title{margin:0;font-size:1.05rem;font-weight:800;color:#243649;line-height:1.2;}' +
            '.wpwa-sub{margin:.15rem 0 0;font-size:.82rem;color:#475569;}' +
            '.wpwa-close{margin-left:auto;background:none;border:none;font-size:1.5rem;line-height:1;color:#64748b;cursor:pointer;padding:.2rem .4rem;}' +
            '.wpwa-steps{margin:.65rem 0 .9rem;padding:.7rem .85rem;background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;font-size:.84rem;line-height:1.45;color:#334155;}' +
            '.wpwa-steps ol{margin:.35rem 0 0;padding-left:1.2rem;}' +
            '.wpwa-steps li{margin-bottom:.25rem;}' +
            '.wpwa-actions{display:flex;gap:.55rem;}' +
            '.wpwa-btn{flex:1;padding:.65rem .9rem;border-radius:11px;font-weight:700;font-size:.88rem;cursor:pointer;border:none;text-align:center;}' +
            '.wpwa-btn-primary{background:#243649;color:#fff;}' +
            '.wpwa-btn-secondary{background:#e2e8f0;color:#334155;}' +
            '.wpwa-bottom-bar{display:flex;align-items:center;justify-content:space-between;gap:.75rem;padding:.85rem 1rem;background:#243649;color:#fff;font-family:system-ui,-apple-system,sans-serif;font-size:.86rem;}' +
            '.wpwa-bottom-bar[hidden]{display:none!important;}' +
            '.wpwa-bottom-left{display:flex;align-items:center;gap:.6rem;min-width:0;}' +
            '.wpwa-bottom-left img{width:30px;height:30px;border-radius:7px;flex-shrink:0;}' +
            '.wpwa-bottom-btn{background:#fff;color:#243649;border:none;border-radius:9px;padding:.45rem .8rem;font-weight:800;font-size:.8rem;cursor:pointer;white-space:nowrap;flex-shrink:0;}' +
            '@media (min-width:1025px) and (pointer:fine){.wpwa-overlay,.wpwa-bottom-bar{display:none!important;}}';
        document.head.appendChild(style);
    }

    function getInstructionsHtml() {
        if (isIOS) {
            return '<strong>How to install on iPhone / iPad:</strong>' +
                '<ol>' +
                '<li>Tap the <strong>Share</strong> button (&#8593;&#65038;) in Safari.</li>' +
                '<li>Scroll down and tap <strong>Add to Home Screen</strong>.</li>' +
                '<li>Tap <strong>Add</strong> in the top-right corner.</li>' +
                '</ol>';
        }
        return '<strong>How to install on Android / Tablet:</strong>' +
            '<ol>' +
            '<li>Tap <strong>Install App</strong> below (or open your browser menu <strong>&#8942;</strong>).</li>' +
            '<li>Select <strong>Install app</strong> or <strong>Add to Home screen</strong>.</li>' +
            '<li>Confirm to add Woodson Chapel &amp; Study Game to your home screen.</li>' +
            '</ol>';
    }

    function buildModal() {
        if (modalEl) return modalEl;
        modalEl = document.createElement('div');
        modalEl.className = 'wpwa-overlay';
        modalEl.id = 'woodsonPwaModal';
        modalEl.setAttribute('role', 'dialog');
        modalEl.setAttribute('aria-modal', 'true');
        modalEl.setAttribute('aria-label', 'Install Woodson Chapel App');
        modalEl.hidden = true;

        modalEl.innerHTML =
            '<div class="wpwa-card">' +
                '<div class="wpwa-head">' +
                    '<img class="wpwa-icon" src="/assets/img/pwa-192.png" alt="Woodson Chapel">' +
                    '<div>' +
                        '<h3 class="wpwa-title">Install Woodson Chapel</h3>' +
                        '<p class="wpwa-sub">Quick access to worship times &amp; the Bible Study Game</p>' +
                    '</div>' +
                    '<button type="button" class="wpwa-close" id="wpwaCloseBtn" aria-label="Dismiss">&times;</button>' +
                '</div>' +
                '<div class="wpwa-steps">' + getInstructionsHtml() + '</div>' +
                '<div class="wpwa-actions">' +
                    '<button type="button" class="wpwa-btn wpwa-btn-primary" id="wpwaInstallBtn" hidden>Install App</button>' +
                    '<button type="button" class="wpwa-btn wpwa-btn-secondary" id="wpwaDismissBtn">Got It / Not Now</button>' +
                '</div>' +
            '</div>';

        document.body.appendChild(modalEl);

        function dismiss() {
            markDismissed();
            modalEl.hidden = true;
            showBottomBar();
        }

        modalEl.querySelector('#wpwaCloseBtn').addEventListener('click', dismiss);
        modalEl.querySelector('#wpwaDismissBtn').addEventListener('click', dismiss);
        modalEl.addEventListener('click', function (e) {
            if (e.target === modalEl) dismiss();
        });

        var installBtn = modalEl.querySelector('#wpwaInstallBtn');
        installBtn.addEventListener('click', function () {
            if (!deferredPrompt) return;
            deferredPrompt.prompt();
            deferredPrompt.userChoice.then(function () {
                deferredPrompt = null;
                markDismissed();
                modalEl.hidden = true;
            });
        });

        return modalEl;
    }

    function openModal() {
        var m = buildModal();
        var installBtn = m.querySelector('#wpwaInstallBtn');
        if (installBtn) installBtn.hidden = !deferredPrompt;
        m.hidden = false;
    }

    function showBottomBar() {
        if (bottomBarEl) {
            bottomBarEl.hidden = false;
            return;
        }
        bottomBarEl = document.createElement('div');
        bottomBarEl.className = 'wpwa-bottom-bar';
        bottomBarEl.id = 'woodsonPwaBottomBar';
        bottomBarEl.innerHTML =
            '<div class="wpwa-bottom-left">' +
                '<img src="/assets/img/pwa-192.png" alt="">' +
                '<span><strong>Install Woodson Chapel App</strong> — quick access to /study</span>' +
            '</div>' +
            '<button type="button" class="wpwa-bottom-btn" id="wpwaBottomInstallBtn">Install</button>';

        // Place at the very bottom of the page
        document.body.appendChild(bottomBarEl);
        bottomBarEl.querySelector('#wpwaBottomInstallBtn').addEventListener('click', function () {
            if (deferredPrompt) {
                deferredPrompt.prompt();
                deferredPrompt.userChoice.then(function (choice) {
                    deferredPrompt = null;
                    if (choice && choice.outcome === 'accepted') {
                        bottomBarEl.hidden = true;
                    }
                });
            } else {
                openModal();
            }
        });
    }

    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        deferredPrompt = e;
        if (modalEl && !modalEl.hidden) {
            var btn = modalEl.querySelector('#wpwaInstallBtn');
            if (btn) btn.hidden = false;
        }
    });

    window.addEventListener('appinstalled', function () {
        markDismissed();
        if (modalEl) modalEl.hidden = true;
        if (bottomBarEl) bottomBarEl.hidden = true;
    });

    function init() {
        injectStyles();
        if (isDismissed()) {
            showBottomBar();
        } else {
            // Show one-time prompt after a brief beat so the page settles
            setTimeout(function () {
                if (!isDismissed()) openModal();
            }, 1400);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
