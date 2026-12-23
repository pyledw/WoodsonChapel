/**
 * Woodson Chapel — Global Sitewide Authentication & Floating Messaging App
 * Runs on every main-site page via partials/layout.php.
 * Provides header Sign In / Account menu + real-time Messaging App dock everywhere when logged in.
 */
(function () {
    'use strict';

    const scriptTag = document.querySelector('script[src*="site-auth-chat.js"]');
    const BASE_PATH = (scriptTag && scriptTag.getAttribute('data-base-path')) || '';
    const API_URL = `${BASE_PATH}study/api.php`;
    const GREETERS_CHAT_ID = -1;
    const isEs = (document.documentElement.lang || 'en').toLowerCase().startsWith('es');

    let authUser = null;
    let authReadyResolved = false;
    let authReadyCallbacks = [];

    let usersCache = [];
    let inboxCache = [];
    let sentCache = [];
    let typingIds = [];
    let greeterTypingNames = [];
    let groupThreads = [];
    let groupTypingNames = {};
    let threadStates = {};
    let archivedCount = 0;
    let showArchivedOnly = false;

    let isWindowOpen = false;
    let dockSuppressed = false;
    let activePane = 'list'; // 'list' | 'thread'
    let activePartnerId = null;
    let activePartnerName = '';

    let lastSeenMaxIncomingId = null;
    let lastThreadsSig = '';
    let lastBubblesSig = '';
    let lastTypingPingAt = 0;
    let pollTimer = null;
    let previewTimer = null;

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function initialsOf(name) {
        const parts = String(name || '?').trim().split(/\s+/).filter(Boolean);
        if (parts.length === 0) return '?';
        if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
        return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
    }

    function firstNameOf(name) {
        const parts = String(name || '').trim().split(/\s+/).filter(Boolean);
        return parts[0] || name || 'Account';
    }

    function getLocalNashvilleDate() {
        try {
            const parts = new Intl.DateTimeFormat('en-CA', {
                timeZone: 'America/Chicago',
                year: 'numeric',
                month: '2-digit',
                day: '2-digit'
            }).formatToParts(new Date());
            const m = {};
            parts.forEach((p) => { m[p.type] = p.value; });
            if (m.year && m.month && m.day) return `${m.year}-${m.month}-${m.day}`;
        } catch (_) {}
        const d = new Date();
        const pad = (n) => String(n).padStart(2, '0');
        return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
    }

    function formatShortTime(iso) {
        if (!iso) return '';
        const dt = new Date(iso);
        if (isNaN(dt.getTime())) return '';
        return dt.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
    }

    function formatDayDivider(iso) {
        if (!iso) return '';
        const dt = new Date(iso);
        if (isNaN(dt.getTime())) return '';
        const pad = (n) => String(n).padStart(2, '0');
        const ymd = `${dt.getFullYear()}-${pad(dt.getMonth() + 1)}-${pad(dt.getDate())}`;
        const today = getLocalNashvilleDate();
        if (ymd === today) return isEs ? 'Hoy' : 'Today';
        const [ty, tm, td] = today.split('-').map(Number);
        const yest = new Date(ty, tm - 1, td - 1, 12, 0, 0);
        const yestYmd = `${yest.getFullYear()}-${pad(yest.getMonth() + 1)}-${pad(yest.getDate())}`;
        if (ymd === yestYmd) return isEs ? 'Ayer' : 'Yesterday';
        return dt.toLocaleDateString(isEs ? 'es-US' : 'en-US', { weekday: 'short', month: 'short', day: 'numeric' });
    }

    async function apiGet(action, params = {}) {
        const qs = new URLSearchParams(Object.assign({ action }, params));
        const res = await fetch(`${API_URL}?${qs.toString()}`, { credentials: 'same-origin' });
        return res.json();
    }

    async function apiPost(action, payload = {}) {
        const res = await fetch(`${API_URL}?action=${encodeURIComponent(action)}`, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        return res.json();
    }

    // =========================================================================
    // 1. PUSH NOTIFICATIONS HELPER (USABLE FROM HEADER MENU OR /visitors)
    // =========================================================================
    function urlBase64ToUint8Array(base64String) {
        const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
        const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
        const rawData = window.atob(base64);
        const out = new Uint8Array(rawData.length);
        for (let i = 0; i < rawData.length; ++i) out[i] = rawData.charCodeAt(i);
        return out;
    }

    function syncPushMenuState() {
        const menuPushBtn = document.getElementById('wMenuPushBtn');
        if (!menuPushBtn) return;
        if (!authUser || !('Notification' in window) || !('serviceWorker' in navigator) || !('PushManager' in window)) {
            menuPushBtn.hidden = true;
            return;
        }
        if (Notification.permission === 'denied') {
            menuPushBtn.hidden = true;
            return;
        }
        navigator.serviceWorker.ready
            .then((reg) => reg.pushManager.getSubscription())
            .then((sub) => {
                if (sub && Notification.permission === 'granted') {
                    menuPushBtn.hidden = true;
                    apiPost('push_subscribe', {
                        subscription: sub.toJSON(),
                        tz_offset_min: new Date().getTimezoneOffset()
                    }).catch(() => {});
                } else {
                    menuPushBtn.hidden = false;
                }
            })
            .catch(() => { menuPushBtn.hidden = true; });
    }

    async function enablePushNotifications() {
        const keyRes = await apiGet('push_vapid_key');
        if (!keyRes || !keyRes.ok || !keyRes.publicKey) {
            throw new Error((keyRes && keyRes.error) || 'Push notifications are not configured on this server.');
        }
        const perm = await Notification.requestPermission();
        if (perm !== 'granted') {
            throw new Error('Notification permission was not granted.');
        }
        const reg = await navigator.serviceWorker.ready;
        const sub = await reg.pushManager.subscribe({
            userVisibleOnly: true,
            applicationServerKey: urlBase64ToUint8Array(keyRes.publicKey)
        });
        await apiPost('push_subscribe', {
            subscription: sub.toJSON(),
            tz_offset_min: new Date().getTimezoneOffset()
        });
        const menuPushBtn = document.getElementById('wMenuPushBtn');
        if (menuPushBtn) menuPushBtn.hidden = true;
        window.dispatchEvent(new CustomEvent('woodson:pushsubscribed'));
        return true;
    }

    // =========================================================================
    // 2. HEADER ACCOUNT CHIP, MOBILE DRAWER & GLOBAL SIGN-IN MODAL
    // =========================================================================
    function applyGlobalAuthState(user, emitEvent = true) {
        authUser = user || null;
        const isLogged = !!authUser;
        const isAdmin = !!(authUser && authUser.isAdmin);
        const isGreeter = !!(authUser && (authUser.isGreeter || authUser.isAdmin));
        const roleLabel = isAdmin ? 'Admin · Greeter' : (isGreeter ? 'Greeter' : 'Member');

        const signInBtn = document.getElementById('wHeaderSignInBtn');
        const accountBtn = document.getElementById('wHeaderAccountBtn');
        const accountMenu = document.getElementById('wHeaderAccountMenu');
        const hdrMsgBtn = document.getElementById('wHeaderMsgBtn');
        const hdrAvatar = document.getElementById('wHeaderAvatar');
        const hdrName = document.getElementById('wHeaderUserName');

        if (signInBtn) signInBtn.hidden = isLogged;
        if (accountBtn) {
            accountBtn.hidden = !isLogged;
            accountBtn.setAttribute('aria-expanded', 'false');
        }
        if (accountMenu) accountMenu.hidden = true;
        if (hdrMsgBtn) hdrMsgBtn.hidden = !isLogged;

        if (isLogged) {
            const init = initialsOf(authUser.name);
            if (hdrAvatar) hdrAvatar.textContent = init;
            if (hdrName) hdrName.textContent = firstNameOf(authUser.name);

            const mName = document.getElementById('wMenuFullName');
            const mHandle = document.getElementById('wMenuHandle');
            const mRole = document.getElementById('wMenuRoleBadge');
            const mVisLbl = document.getElementById('wMenuVisitorsLabel');
            if (mName) mName.textContent = authUser.name;
            if (mHandle) mHandle.textContent = `@${authUser.username}`;
            if (mRole) mRole.textContent = roleLabel;
            if (mVisLbl) {
                const visLink = document.getElementById('wMenuVisitorsLink');
                if (visLink) {
                    visLink.hidden = !isGreeter;
                    visLink.setAttribute('href', `${BASE_PATH}greeters.php`);
                }
                mVisLbl.innerHTML = `&#128075; ${isEs ? 'Portal de Recepción' : 'Greeter Portal'}`;
            }
        }

        // Mobile drawer controls
        const mobSignInBtn = document.getElementById('wMobileSignInBtn');
        const mobSignedRow = document.getElementById('wMobileSignedInRow');
        const mobAvatar = document.getElementById('wMobileAvatar');
        const mobName = document.getElementById('wMobileUserName');
        const mobRole = document.getElementById('wMobileUserRole');
        const mobGreeterLink = document.getElementById('wMobileGreeterLink');

        if (mobSignInBtn) mobSignInBtn.hidden = isLogged;
        if (mobSignedRow) mobSignedRow.hidden = !isLogged;
        if (isLogged) {
            if (mobAvatar) mobAvatar.textContent = initialsOf(authUser.name);
            if (mobName) mobName.textContent = authUser.name;
            if (mobRole) mobRole.textContent = `@${authUser.username} · ${roleLabel}`;
            if (mobGreeterLink) mobGreeterLink.hidden = !isGreeter;
        }

        // Floating Messaging Dock visibility
        updateDockVisibility();

        if (isLogged) {
            restoreSavedChatSessionState();
            syncPushMenuState();
            startPolling();
        } else {
            stopPolling();
            isWindowOpen = false;
            activePartnerId = null;
            lastSeenMaxIncomingId = null;
            setUnreadBadges(0);
            const win = document.getElementById('wChatWindow');
            if (win) win.hidden = true;
        }

        if (!authReadyResolved) {
            authReadyResolved = true;
            authReadyCallbacks.forEach((cb) => { try { cb(authUser); } catch (_) {} });
            authReadyCallbacks = [];
        }

        if (emitEvent) {
            window.dispatchEvent(new CustomEvent('woodson:authchange', { detail: { user: authUser } }));
        }
    }

    function updateDockVisibility() {
        const dock = document.getElementById('woodsonGlobalChatDock');
        if (!dock) return;
        dock.hidden = !authUser || dockSuppressed;
    }

    function restoreSavedChatSessionState() {
        try {
            const wasOpen = sessionStorage.getItem('woodson_gchat_open') === '1';
            const savedPartner = sessionStorage.getItem('woodson_gchat_partner');
            const savedPartnerName = sessionStorage.getItem('woodson_gchat_partner_name') || '';
            if (savedPartner !== null && savedPartner !== '') {
                const pid = parseInt(savedPartner, 10);
                if (!isNaN(pid) && (pid !== GREETERS_CHAT_ID || (authUser && (authUser.isGreeter || authUser.isAdmin)))) {
                    activePartnerId = pid;
                    activePartnerName = savedPartnerName;
                    activePane = 'thread';
                }
            } else if (authUser && (authUser.isGreeter || authUser.isAdmin)) {
                // Default pane stays 'list', with Greeters Team Chat pinned #1 at top
                activePane = 'list';
            }
            if (wasOpen && !dockSuppressed && window.innerWidth > 820) {
                setChatWindowOpen(true);
            }
        } catch (_) {}
    }

    function persistChatSessionState() {
        try {
            sessionStorage.setItem('woodson_gchat_open', isWindowOpen ? '1' : '0');
            if (activePane === 'thread' && activePartnerId !== null) {
                sessionStorage.setItem('woodson_gchat_partner', String(activePartnerId));
                sessionStorage.setItem('woodson_gchat_partner_name', activePartnerName || '');
            } else {
                sessionStorage.removeItem('woodson_gchat_partner');
                sessionStorage.removeItem('woodson_gchat_partner_name');
            }
        } catch (_) {}
    }

    let googleScriptLoaded = false;
    let googleBtnRendered = false;
    function ensureGoogleButton() {
        const wrap = document.getElementById('wGlobalGoogleWrap');
        if (!wrap || googleBtnRendered) return;
        const clientId = wrap.getAttribute('data-client-id');
        if (!clientId) return;

        const render = () => {
            if (googleBtnRendered || !window.google || !window.google.accounts || !window.google.accounts.id) return;
            googleBtnRendered = true;
            window.google.accounts.id.initialize({
                client_id: clientId,
                callback: async (resp) => {
                    if (!resp || !resp.credential) return;
                    const errEl = document.getElementById('wGlobalAuthError');
                    if (errEl) errEl.hidden = true;
                    const out = await apiPost('google_login', { credential: resp.credential });
                    if (out && out.ok && out.user) {
                        closeAuthModal();
                        applyGlobalAuthState(out.user);
                    } else if (errEl) {
                        errEl.textContent = (out && out.error) || 'Google sign-in failed.';
                        errEl.hidden = false;
                    }
                }
            });
            window.google.accounts.id.renderButton(wrap, { theme: 'outline', size: 'large', width: 280 });
        };

        if (window.google && window.google.accounts) {
            render();
        } else if (!googleScriptLoaded) {
            googleScriptLoaded = true;
            const s = document.createElement('script');
            s.src = 'https://accounts.google.com/gsi/client';
            s.async = true;
            s.defer = true;
            s.onload = render;
            document.head.appendChild(s);
        }
    }

    let currentAuthMode = 'login';
    function setAuthModalMode(mode) {
        currentAuthMode = (mode === 'register') ? 'register' : 'login';
        const isReg = (currentAuthMode === 'register');
        document.getElementById('wAuthTabLogin')?.classList.toggle('is-active', !isReg);
        document.getElementById('wAuthTabRegister')?.classList.toggle('is-active', isReg);
        const emailW = document.getElementById('wGlobalEmailWrap');
        const dispW = document.getElementById('wGlobalDisplayWrap');
        const userLbl = document.getElementById('wGlobalUsernameLbl');
        const titleEl = document.getElementById('wGlobalAuthTitle');
        const subBtn = document.getElementById('wGlobalAuthSubmitBtn');
        const errEl = document.getElementById('wGlobalAuthError');

        if (emailW) emailW.hidden = !isReg;
        if (dispW) dispW.hidden = !isReg;
        if (userLbl) userLbl.textContent = isReg
            ? (isEs ? 'Elija un Usuario (3–24 caracteres)' : 'Choose a Username (3–24 chars)')
            : (isEs ? 'Correo o Usuario' : 'Email or Username');
        if (titleEl) titleEl.textContent = isReg
            ? (isEs ? 'Crear Cuenta' : 'Create Account')
            : (isEs ? 'Iniciar Sesión' : 'Sign In');
        if (subBtn) subBtn.textContent = isReg
            ? (isEs ? 'Crear Cuenta' : 'Create Account')
            : (isEs ? 'Iniciar Sesión' : 'Sign In');
        if (errEl) errEl.hidden = true;
    }

    function openAuthModal(mode = 'login') {
        const modal = document.getElementById('wGlobalAuthModal');
        if (!modal) return;
        setAuthModalMode(mode);
        modal.hidden = false;
        ensureGoogleButton();
        setTimeout(() => document.getElementById('wGlobalUsername')?.focus(), 40);
    }

    function closeAuthModal() {
        const modal = document.getElementById('wGlobalAuthModal');
        if (modal) modal.hidden = true;
    }

    async function signOut() {
        if (authUser && authUser.isTemp && 'serviceWorker' in navigator && 'PushManager' in window) {
            try {
                const reg = await navigator.serviceWorker.getRegistration();
                const sub = reg ? await reg.pushManager.getSubscription() : null;
                if (sub) {
                    await apiPost('push_unsubscribe', { endpoint: sub.endpoint }).catch(() => {});
                    await sub.unsubscribe().catch(() => {});
                }
            } catch (_) {}
        }
        try {
            await apiPost('logout');
        } catch (_) {}
        try {
            sessionStorage.removeItem('woodson_gchat_open');
            sessionStorage.removeItem('woodson_gchat_partner');
            sessionStorage.removeItem('woodson_gchat_partner_name');
        } catch (_) {}
        applyGlobalAuthState(null);
    }

    function initAuthUI() {
        document.getElementById('wHeaderSignInBtn')?.addEventListener('click', () => openAuthModal('login'));
        document.getElementById('wMobileSignInBtn')?.addEventListener('click', () => {
            closeMobileNavDrawer();
            openAuthModal('login');
        });
        document.getElementById('wGlobalAuthCloseBtn')?.addEventListener('click', closeAuthModal);
        document.getElementById('wAuthTabLogin')?.addEventListener('click', () => setAuthModalMode('login'));
        document.getElementById('wAuthTabRegister')?.addEventListener('click', () => setAuthModalMode('register'));

        const modal = document.getElementById('wGlobalAuthModal');
        if (modal) {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) closeAuthModal();
            });
        }

        const form = document.getElementById('wGlobalAuthForm');
        if (form) {
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                const errEl = document.getElementById('wGlobalAuthError');
                const btn = document.getElementById('wGlobalAuthSubmitBtn');
                if (errEl) errEl.hidden = true;

                const username = (document.getElementById('wGlobalUsername')?.value || '').trim();
                const password = document.getElementById('wGlobalPassword')?.value || '';
                const email = (document.getElementById('wGlobalEmail')?.value || '').trim();
                const displayName = (document.getElementById('wGlobalDisplayName')?.value || '').trim();

                if (btn) btn.disabled = true;
                try {
                    const action = currentAuthMode === 'register' ? 'register' : 'login';
                    const payload = currentAuthMode === 'register'
                        ? { username, email, display_name: displayName || username, password }
                        : { username, password };
                    const out = await apiPost(action, payload);
                    if (out && out.ok && out.user) {
                        form.reset();
                        closeAuthModal();
                        applyGlobalAuthState(out.user);
                    } else if (errEl) {
                        errEl.textContent = (out && out.error) || 'Sign in failed. Please check your credentials.';
                        errEl.hidden = false;
                    }
                } catch (_) {
                    if (errEl) {
                        errEl.textContent = 'Network error — please try again.';
                        errEl.hidden = false;
                    }
                } finally {
                    if (btn) btn.disabled = false;
                }
            });
        }

        // Account chip dropdown menu
        const accBtn = document.getElementById('wHeaderAccountBtn');
        const accMenu = document.getElementById('wHeaderAccountMenu');
        if (accBtn && accMenu) {
            accBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                const nextOpen = accMenu.hidden;
                accMenu.hidden = !nextOpen;
                accBtn.setAttribute('aria-expanded', String(nextOpen));
            });
            document.addEventListener('click', (e) => {
                if (!accMenu.hidden && !accMenu.contains(e.target) && e.target !== accBtn) {
                    accMenu.hidden = true;
                    accBtn.setAttribute('aria-expanded', 'false');
                }
            });
        }

        document.getElementById('wMenuProfileBtn')?.addEventListener('click', () => {
            if (accMenu) accMenu.hidden = true;
            openProfileModal();
        });
        document.getElementById('wMobileProfileBtn')?.addEventListener('click', () => {
            closeMobileNavDrawer();
            openProfileModal();
        });
        document.getElementById('wMenuOpenChatBtn')?.addEventListener('click', () => {
            if (accMenu) accMenu.hidden = true;
            openChat();
        });
        document.getElementById('wHeaderMsgBtn')?.addEventListener('click', () => {
            toggleChatWindow();
        });
        document.getElementById('wMobileOpenChatBtn')?.addEventListener('click', () => {
            closeMobileNavDrawer();
            openChat();
        });
        document.getElementById('wMenuPushBtn')?.addEventListener('click', async () => {
            if (accMenu) accMenu.hidden = true;
            try {
                await enablePushNotifications();
            } catch (err) {
                alert((err && err.message) || 'Could not enable push notifications.');
            }
        });
        document.getElementById('wMenuSignOutBtn')?.addEventListener('click', () => {
            if (accMenu) accMenu.hidden = true;
            signOut();
        });
        document.getElementById('wMobileSignOutBtn')?.addEventListener('click', () => {
            closeMobileNavDrawer();
            signOut();
        });
    }

    function openProfileModal() {
        if (!authUser) {
            openAuthModal('login');
            return;
        }
        const modal = document.getElementById('wProfileModal');
        if (!modal) return;

        const isGreeter = !!(authUser.isGreeter || authUser.isAdmin);
        const prefs = authUser.notifPrefs || {};
        const nameInp = document.getElementById('wProfDisplayName');
        const dailyChk = document.getElementById('wProfNotifDaily');
        const timeInp = document.getElementById('wProfNotifTime');
        const svcChk = document.getElementById('wProfNotifService');
        const evtChk = document.getElementById('wProfNotifEvents');
        const msgChk = document.getElementById('wProfNotifMessages');
        const gGroup = document.getElementById('wProfGreeterGroup');
        const vCardChk = document.getElementById('wProfNotifVisitorCards');
        const gChatChk = document.getElementById('wProfNotifGreeterChat');
        const openChk = document.getElementById('wProfNotifWhenOpen');
        const statusEl = document.getElementById('wProfileStatus');
        const enablePushBtn = document.getElementById('wProfEnablePushBtn');

        if (nameInp) nameInp.value = authUser.name || '';
        if (dailyChk) dailyChk.checked = prefs.daily !== false;
        if (timeInp) timeInp.value = prefs.time || '19:00';
        if (svcChk) svcChk.checked = prefs.service !== false;
        if (evtChk) evtChk.checked = prefs.events !== false;
        if (msgChk) msgChk.checked = prefs.messages !== false;
        if (gGroup) gGroup.hidden = !isGreeter;
        if (vCardChk) vCardChk.checked = prefs.visitorCards !== false;
        if (gChatChk) gChatChk.checked = prefs.greeterChat !== false;
        if (openChk) openChk.checked = !!prefs.pushWhenOpen;
        if (statusEl) statusEl.hidden = true;

        if (enablePushBtn) {
            const supported = ('Notification' in window) && ('serviceWorker' in navigator) && ('PushManager' in window);
            if (!supported || Notification.permission === 'denied') {
                enablePushBtn.hidden = true;
            } else {
                navigator.serviceWorker.ready
                    .then((reg) => reg.pushManager.getSubscription())
                    .then((sub) => { enablePushBtn.hidden = !!(sub && Notification.permission === 'granted'); })
                    .catch(() => { enablePushBtn.hidden = true; });
            }
        }

        modal.hidden = false;
        setTimeout(() => nameInp?.focus(), 40);
    }

    function closeProfileModal() {
        const modal = document.getElementById('wProfileModal');
        if (modal) modal.hidden = true;
    }

    function initProfileModalUI() {
        const modal = document.getElementById('wProfileModal');
        const form = document.getElementById('wProfileForm');
        const statusEl = document.getElementById('wProfileStatus');
        const saveBtn = document.getElementById('wProfileSaveBtn');
        const pushBtn = document.getElementById('wProfEnablePushBtn');

        document.getElementById('wProfileModalCloseBtn')?.addEventListener('click', closeProfileModal);
        document.getElementById('wProfileCancelBtn')?.addEventListener('click', closeProfileModal);
        if (modal) {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) closeProfileModal();
            });
        }

        if (pushBtn) {
            pushBtn.addEventListener('click', async () => {
                pushBtn.disabled = true;
                try {
                    await enablePushNotifications();
                    pushBtn.hidden = true;
                    if (statusEl) {
                        statusEl.textContent = isEs ? 'Push activado en este dispositivo.' : 'Push notifications enabled on this device!';
                        statusEl.classList.remove('is-error');
                        statusEl.hidden = false;
                    }
                } catch (err) {
                    if (statusEl) {
                        statusEl.textContent = (err && err.message) || 'Could not enable push notifications.';
                        statusEl.classList.add('is-error');
                        statusEl.hidden = false;
                    }
                } finally {
                    pushBtn.disabled = false;
                }
            });
        }

        if (form) {
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                if (!authUser) return;
                const displayName = (document.getElementById('wProfDisplayName')?.value || '').trim();
                if (!displayName) return;

                const notifPrefs = {
                    daily: !!document.getElementById('wProfNotifDaily')?.checked,
                    time: document.getElementById('wProfNotifTime')?.value || '19:00',
                    service: !!document.getElementById('wProfNotifService')?.checked,
                    events: !!document.getElementById('wProfNotifEvents')?.checked,
                    messages: !!document.getElementById('wProfNotifMessages')?.checked,
                    visitorCards: !!document.getElementById('wProfNotifVisitorCards')?.checked,
                    greeterChat: !!document.getElementById('wProfNotifGreeterChat')?.checked,
                    pushWhenOpen: !!document.getElementById('wProfNotifWhenOpen')?.checked
                };

                if (saveBtn) saveBtn.disabled = true;
                try {
                    const out = await apiPost('update_profile', {
                        display_name: displayName,
                        notif_prefs: notifPrefs
                    });
                    if (out && out.ok && out.user) {
                        applyGlobalAuthState(out.user, true);
                        if (statusEl) {
                            statusEl.textContent = isEs ? 'Perfil y preferencias guardados.' : 'Profile & notification preferences saved!';
                            statusEl.classList.remove('is-error');
                            statusEl.hidden = false;
                        }
                        setTimeout(closeProfileModal, 700);
                    } else if (statusEl) {
                        statusEl.textContent = (out && out.error) || 'Could not save profile changes.';
                        statusEl.classList.add('is-error');
                        statusEl.hidden = false;
                    }
                } catch (_) {
                    if (statusEl) {
                        statusEl.textContent = 'Network error — please try again.';
                        statusEl.classList.add('is-error');
                        statusEl.hidden = false;
                    }
                } finally {
                    if (saveBtn) saveBtn.disabled = false;
                }
            });
        }
    }

    function closeMobileNavDrawer() {
        const menuBtn = document.getElementById('woodsonMenuBtn');
        const drawer = document.getElementById('woodsonMobileDrawer');
        if (drawer && drawer.classList.contains('is-open')) {
            menuBtn?.click();
        }
    }

    // =========================================================================
    // 3. GLOBAL FLOATING MESSAGING APP (EVERY PAGE WHEN LOGGED IN)
    // =========================================================================
    function formatUserPickerLabel(u) {
        if (u.id === GREETERS_CHAT_ID) return 'Greeters Team Chat (@greeters)';
        const badge = u.isGreeter ? ' · Greeter' : '';
        return `${u.name} (@${u.username}${badge})`;
    }

    function resolveUserFromPicker(text) {
        const val = String(text || '').trim().toLowerCase();
        if (!val) return null;
        for (const u of usersCache) {
            if (
                formatUserPickerLabel(u).toLowerCase() === val ||
                `${u.name} (@${u.username})`.toLowerCase() === val ||
                u.username.toLowerCase() === val ||
                `@${u.username.toLowerCase()}` === val ||
                u.name.toLowerCase() === val
            ) {
                return u;
            }
        }
        return null;
    }

    function buildThreads() {
        const map = new Map();
        const isGreeter = !!(authUser && (authUser.isGreeter || authUser.isAdmin));

        function ensure(pid, pname) {
            if (!map.has(pid)) {
                map.set(pid, {
                    partnerId: pid,
                    partnerName: pid === GREETERS_CHAT_ID ? 'Greeters Team Chat' : (pname || 'Woodson Chapel'),
                    messages: [],
                    unread: 0,
                    lastId: 0
                });
            }
            return map.get(pid);
        }

        if (isGreeter) {
            ensure(GREETERS_CHAT_ID, 'Greeters Team Chat');
        }

        groupThreads.forEach((gt) => {
            ensure(gt.threadId, gt.title);
        });

        inboxCache.forEach((m) => {
            const t = ensure(m.senderId, m.senderName);
            t.messages.push({
                id: m.id,
                mine: false,
                authorId: m.authorId !== undefined ? m.authorId : m.senderId,
                authorName: m.authorName || m.senderName || 'Member',
                subject: m.subject || '',
                body: m.body || '',
                isRead: !!m.isRead,
                createdAt: m.createdAt || ''
            });
            if (!m.isRead) t.unread++;
            if (m.id > t.lastId) t.lastId = m.id;
        });

        sentCache.forEach((m) => {
            const t = ensure(m.recipientId, m.recipientName);
            t.messages.push({
                id: m.id,
                mine: true,
                authorId: authUser ? authUser.id : 0,
                authorName: (authUser && authUser.name) || 'You',
                subject: m.subject || '',
                body: m.body || '',
                isRead: true,
                createdAt: m.createdAt || ''
            });
            if (m.id > t.lastId) t.lastId = m.id;
        });

        if (activePane === 'thread' && activePartnerId !== null && !map.has(activePartnerId)) {
            ensure(activePartnerId, activePartnerName);
        }

        const list = Array.from(map.values());
        list.forEach((t) => {
            t.messages.sort((a, b) => a.id - b.id);
            t.state = threadStates[String(t.partnerId)] || 'active';
        });
        list.sort((a, b) => {
            if (a.partnerId === GREETERS_CHAT_ID && b.partnerId !== GREETERS_CHAT_ID) return -1;
            if (b.partnerId === GREETERS_CHAT_ID && a.partnerId !== GREETERS_CHAT_ID) return 1;
            return b.lastId - a.lastId;
        });
        return list;
    }

    function setUnreadBadges(count) {
        ['wHeaderMsgBadge', 'wMenuMsgBadge', 'wMobileMsgBadge', 'wChatFabBadge'].forEach((id) => {
            const el = document.getElementById(id);
            if (!el) return;
            el.textContent = String(count);
            el.hidden = !(count > 0);
        });
        try {
            if (count > 0 && typeof navigator.setAppBadge === 'function') {
                navigator.setAppBadge(count).catch(() => {});
            } else if (typeof navigator.clearAppBadge === 'function') {
                navigator.clearAppBadge().catch(() => {});
            }
        } catch (_) {}
    }

    function showLiveArrivalPreview(partnerId, partnerName, senderLabel, bodyText) {
        if (isWindowOpen || dockSuppressed) return;
        const box = document.getElementById('wChatLivePreview');
        const titleEl = document.getElementById('wChatPreviewTitle');
        const textEl = document.getElementById('wChatPreviewText');
        const openBtn = document.getElementById('wChatLivePreviewOpen');
        if (!box || !titleEl || !textEl || !openBtn) return;

        const cleanBody = String(bodyText || '').replace(/\s*\[visitor:#\d+\]\s*$/, '');
        titleEl.textContent = partnerId === GREETERS_CHAT_ID
            ? `👋 ${senderLabel || 'Greeters Chat'}`
            : (partnerName || 'New Message');
        textEl.textContent = cleanBody.length > 85 ? `${cleanBody.slice(0, 82)}...` : cleanBody;
        box.hidden = false;

        openBtn.onclick = () => {
            box.hidden = true;
            openChat(partnerId, partnerName);
        };

        if (previewTimer) clearTimeout(previewTimer);
        previewTimer = setTimeout(() => {
            box.hidden = true;
        }, 7000);
    }

    async function refreshMessages() {
        if (!authUser) return null;
        try {
            const res = await apiGet('messages_list', { surface: 'website' });
            if (!res || !res.ok) return null;

            usersCache = Array.isArray(res.users) ? res.users : [];
            inboxCache = Array.isArray(res.messages) ? res.messages : [];
            sentCache = Array.isArray(res.sentMessages) ? res.sentMessages : [];
            typingIds = Array.isArray(res.typingIds) ? res.typingIds : [];
            greeterTypingNames = Array.isArray(res.greeterTypingNames) ? res.greeterTypingNames : [];
            groupThreads = Array.isArray(res.groupThreads) ? res.groupThreads : [];
            groupTypingNames = (res.groupTypingNames && typeof res.groupTypingNames === 'object') ? res.groupTypingNames : {};
            threadStates = (res.threadStates && typeof res.threadStates === 'object') ? res.threadStates : {};
            archivedCount = Number(res.archivedCount || 0);

            // Detect brand-new incoming unread message since last poll for live preview toast
            let maxUnreadMsg = null;
            inboxCache.forEach((m) => {
                if (!m.isRead && (!maxUnreadMsg || m.id > maxUnreadMsg.id)) {
                    maxUnreadMsg = m;
                }
            });
            if (lastSeenMaxIncomingId === null) {
                lastSeenMaxIncomingId = maxUnreadMsg ? maxUnreadMsg.id : 0;
            } else if (maxUnreadMsg && maxUnreadMsg.id > lastSeenMaxIncomingId) {
                lastSeenMaxIncomingId = maxUnreadMsg.id;
                showLiveArrivalPreview(
                    maxUnreadMsg.senderId,
                    maxUnreadMsg.senderName,
                    maxUnreadMsg.authorName || maxUnreadMsg.senderName,
                    maxUnreadMsg.body
                );
            }

            populateDatalist();
            renderChatDock();

            window.dispatchEvent(new CustomEvent('woodson:messagesupdate', { detail: res }));
            return res;
        } catch (_) {
            return null;
        }
    }

    function populateDatalist() {
        const dl = document.getElementById('wChatUsersDatalist');
        if (!dl) return;
        const sorted = usersCache.slice().sort((a, b) => {
            if (a.id === GREETERS_CHAT_ID) return -1;
            if (b.id === GREETERS_CHAT_ID) return 1;
            if (!!a.isGreeter !== !!b.isGreeter) return a.isGreeter ? -1 : 1;
            return String(a.name).localeCompare(String(b.name));
        });
        dl.innerHTML = '';
        sorted.forEach((u) => {
            const opt = document.createElement('option');
            opt.value = formatUserPickerLabel(u);
            dl.appendChild(opt);
        });
    }

    let savedScrollY = 0;
    let bodyScrollLocked = false;

    function lockBodyScroll() {
        if (bodyScrollLocked) return;
        savedScrollY = window.scrollY || window.pageYOffset || 0;
        bodyScrollLocked = true;
        document.documentElement.classList.add('w-chat-mobile-open');
        document.body.classList.add('w-chat-mobile-open');
        document.body.style.top = `-${savedScrollY}px`;
    }

    function unlockBodyScroll() {
        if (!bodyScrollLocked) return;
        bodyScrollLocked = false;
        document.documentElement.classList.remove('w-chat-mobile-open');
        document.body.classList.remove('w-chat-mobile-open');
        document.body.style.top = '';
        window.scrollTo(0, savedScrollY);
    }

    function syncMobileChatViewport() {
        const win = document.getElementById('wChatWindow');
        const bubbles = document.getElementById('wChatBubbles');
        const isMobile = window.innerWidth <= 780;
        if (!win || !isWindowOpen || !isMobile) {
            unlockBodyScroll();
            if (win) {
                win.style.top = '';
                win.style.bottom = '';
                win.style.height = '';
                win.style.maxHeight = '';
                win.classList.remove('is-keyboard-open');
            }
            return;
        }
        lockBodyScroll();
        if (window.visualViewport) {
            const vv = window.visualViewport;
            const kbOpen = (window.innerHeight - vv.height) > 120;
            win.style.top = `${Math.max(0, Math.round(vv.offsetTop))}px`;
            win.style.bottom = 'auto';
            win.style.height = `${Math.round(vv.height)}px`;
            win.style.maxHeight = `${Math.round(vv.height)}px`;
            win.classList.toggle('is-keyboard-open', kbOpen);
        }
        if (bubbles && activePane === 'thread') {
            bubbles.scrollTop = bubbles.scrollHeight;
        }
    }

    function setChatWindowOpen(open) {
        isWindowOpen = !!open;
        const win = document.getElementById('wChatWindow');
        const fab = document.getElementById('wChatFabBtn');
        const preview = document.getElementById('wChatLivePreview');
        if (win) win.hidden = !isWindowOpen;
        if (fab) fab.setAttribute('aria-expanded', String(isWindowOpen));
        if (isWindowOpen && preview) preview.hidden = true;
        persistChatSessionState();
        renderChatDock();
        syncMobileChatViewport();
        if (isWindowOpen && activePane === 'thread') {
            setTimeout(() => {
                document.getElementById('wChatReplyInput')?.focus();
                syncMobileChatViewport();
            }, 60);
        }
    }

    function toggleChatWindow() {
        if (dockSuppressed && typeof window.WoodsonFocusInlineChat === 'function') {
            window.WoodsonFocusInlineChat();
            return;
        }
        setChatWindowOpen(!isWindowOpen);
    }

    function openChat(partnerId = null, partnerName = '') {
        if (dockSuppressed && typeof window.WoodsonFocusInlineChat === 'function') {
            window.WoodsonFocusInlineChat(partnerId, partnerName);
            return;
        }
        if (partnerId !== null && !isNaN(Number(partnerId))) {
            activePartnerId = Number(partnerId);
            activePartnerName = activePartnerId === GREETERS_CHAT_ID
                ? 'Greeters Team Chat'
                : (partnerName || activePartnerName || 'Conversation');
            activePane = 'thread';
            lastBubblesSig = '';
        } else if (activePartnerId === null) {
            const threads = buildThreads();
            if (threads.length === 1 && threads[0].partnerId === GREETERS_CHAT_ID) {
                activePartnerId = GREETERS_CHAT_ID;
                activePartnerName = 'Greeters Team Chat';
                activePane = 'thread';
            } else {
                activePane = 'list';
            }
        }
        setChatWindowOpen(true);
    }

    function renderChatDock() {
        const threads = buildThreads();
        const win = document.getElementById('wChatWindow');
        const paneList = document.getElementById('wChatPaneList');
        const paneThread = document.getElementById('wChatPaneThread');
        const backBtn = document.getElementById('wChatBackToListBtn');
        const otherBadge = document.getElementById('wChatOtherUnreadBadge');
        const headAvatar = document.getElementById('wChatHeadAvatar');
        const headTitle = document.getElementById('wChatHeadTitle');
        const headSub = document.getElementById('wChatHeadSub');
        const newToggleBtn = document.getElementById('wChatNewComposeToggle');
        const archiveBtn = document.getElementById('wChatArchiveThreadBtn');
        const deleteBtn = document.getElementById('wChatDeleteThreadBtn');

        let activeThread = (activePartnerId !== null)
            ? threads.find((t) => t.partnerId === activePartnerId)
            : null;

        // Mark unread messages in open & visible thread as read
        if (isWindowOpen && !dockSuppressed && !document.hidden && activePane === 'thread' && activeThread) {
            activeThread.messages.forEach((m) => {
                if (!m.mine && !m.isRead) {
                    m.isRead = true;
                    activeThread.unread = Math.max(0, activeThread.unread - 1);
                    apiPost('message_mark_read', { message_id: m.id }).catch(() => {});
                }
            });
        }

        const totalUnread = threads.reduce((sum, t) => sum + (t.state === 'archived' ? 0 : t.unread), 0);
        setUnreadBadges(totalUnread);

        const archCountEl = document.getElementById('wChatArchivedCount');
        if (archCountEl) {
            const visibleArch = threads.filter((t) => t.state === 'archived' && t.messages.length > 0).length;
            archCountEl.textContent = `(${visibleArch})`;
            archCountEl.hidden = !(visibleArch > 0);
        }
        document.getElementById('wChatShowActiveBtn')?.classList.toggle('is-active', !showArchivedOnly);
        document.getElementById('wChatShowArchivedBtn')?.classList.toggle('is-active', showArchivedOnly);

        if (!win || win.hidden) return;

        win.setAttribute('data-wchat-pane', activePane);
        const inThread = (activePane === 'thread' && activePartnerId !== null);
        if (paneList) paneList.hidden = inThread;
        if (paneThread) paneThread.hidden = !inThread;
        if (backBtn) backBtn.hidden = !inThread;
        if (newToggleBtn) newToggleBtn.hidden = inThread || !!(authUser && authUser.isTemp);
        if (authUser && authUser.isTemp) {
            const nf = document.getElementById('wChatNewForm');
            if (nf) nf.hidden = true;
        }
        if (archiveBtn) {
            archiveBtn.hidden = !inThread;
            const isArch = !!(activeThread && activeThread.state === 'archived');
            archiveBtn.title = isArch
                ? (isEs ? 'Desarchivar conversación' : 'Unarchive conversation')
                : (isEs ? 'Archivar conversación' : 'Archive conversation');
            archiveBtn.innerHTML = isArch ? '&#128229;' : '&#128451;&#65039;';
        }
        if (deleteBtn) deleteBtn.hidden = !inThread;

        if (inThread) {
            const isGroup = (activePartnerId === GREETERS_CHAT_ID || activePartnerId <= -1001);
            const isVisitorGroup = (activePartnerId <= -1001);
            const tName = activeThread ? activeThread.partnerName : (activePartnerName || 'Conversation');
            const otherUnread = threads.reduce((sum, t) => sum + (t.partnerId === activePartnerId ? 0 : t.unread), 0);
            if (otherBadge) {
                otherBadge.textContent = String(otherUnread);
                otherBadge.hidden = !(otherUnread > 0);
            }
            if (headAvatar) {
                headAvatar.innerHTML = isVisitorGroup ? '&#128101;' : (isGroup ? '&#128075;' : escapeHtml(initialsOf(tName)));
                headAvatar.classList.toggle('is-group', isGroup);
            }
            if (headTitle) headTitle.textContent = tName;
            if (headSub) {
                if (isVisitorGroup) {
                    headSub.textContent = isEs ? 'Chat grupal con el equipo de bienvenida' : 'Visitor + Greeting Team Group Chat';
                } else if (isGroup) {
                    headSub.textContent = isEs ? 'Canal del equipo y alertas en vivo' : 'Greeter Team · Live Push Alerts';
                } else if (activePartnerId === 0) {
                    headSub.textContent = isEs ? 'Anuncios de la iglesia' : 'Church Announcements';
                } else {
                    const u = usersCache.find((x) => x.id === activePartnerId);
                    headSub.textContent = u ? `@${u.username}${u.isGreeter ? ' · Greeter' : ''}` : 'Direct Message';
                }
            }
            renderActiveThreadBubbles(activeThread);
        } else {
            if (headAvatar) {
                headAvatar.innerHTML = '&#128172;';
                headAvatar.classList.remove('is-group');
            }
            if (headTitle) headTitle.textContent = isEs ? 'Mensajes' : 'Messages';
            if (headSub) {
                headSub.textContent = authUser
                    ? `${authUser.name} (@${authUser.username})`
                    : 'Woodson Chapel';
            }
            renderThreadsList(threads);
        }
    }

    function renderThreadsList(threads) {
        const listEl = document.getElementById('wChatThreadList');
        if (!listEl) return;
        const filtered = threads.filter((t) => {
            if (showArchivedOnly) return t.state === 'archived' && t.messages.length > 0;
            if (t.state === 'archived') return false;
            if (t.state === 'deleted' && t.messages.length === 0 && t.partnerId !== GREETERS_CHAT_ID) return false;
            if (t.partnerId !== GREETERS_CHAT_ID && t.messages.length === 0) return false;
            return true;
        });
        const sig = `${showArchivedOnly ? 'A' : 'I'}:` + filtered.map((t) => `${t.partnerId}:${t.lastId}:${t.unread}:${t.state}`).join('|');
        if (sig === lastThreadsSig && listEl.children.length > 0) return;
        lastThreadsSig = sig;

        listEl.innerHTML = '';
        if (filtered.length === 0) {
            listEl.innerHTML = `
                <div class="w-chat-empty">
                    <strong>${showArchivedOnly ? (isEs ? 'Sin archivados' : 'No archived conversations') : (isEs ? 'Sin conversaciones aún' : 'No conversations yet')}</strong>
                    <span>${showArchivedOnly ? (isEs ? 'Las conversaciones archivadas aparecen aquí.' : 'Archived conversations appear here.') : (isEs ? 'Toque + arriba para enviar un mensaje.' : 'Tap + above to start a message with anyone in the Woodson Chapel community.')}</span>
                </div>
            `;
            return;
        }

        filtered.forEach((t) => {
            const isGroup = (t.partnerId === GREETERS_CHAT_ID || t.partnerId <= -1001);
            const isVisitorGroup = (t.partnerId <= -1001);
            const last = t.messages[t.messages.length - 1];
            let preview = isVisitorGroup ? 'Group chat with greeting team' : (isGroup ? 'Team chat & live Connection Card alerts' : 'Tap to message');
            if (last) {
                const cleanBody = String(last.body || '').replace(/\s*\[visitor:#\d+\]\s*$/, '');
                const who = last.mine ? 'You: ' : (isGroup && last.authorName ? `${last.authorName}: ` : '');
                preview = who + cleanBody;
            }
            const timeStr = last ? formatShortTime(last.createdAt) : '';

            const row = document.createElement('button');
            row.type = 'button';
            row.className = 'v-msg-thread-item' + (t.unread > 0 ? ' is-unread' : '');
            row.innerHTML = `
                <div class="v-msg-thread-avatar ${isGroup ? 'is-group' : ''}">
                    ${isVisitorGroup ? '&#128101;' : (isGroup ? '&#128075;' : escapeHtml(initialsOf(t.partnerName)))}
                </div>
                <div class="v-msg-thread-body">
                    <div class="v-msg-thread-top">
                        <span class="v-msg-thread-name">${escapeHtml(t.partnerName)}</span>
                        <span class="v-msg-thread-time">${escapeHtml(timeStr)}</span>
                    </div>
                    <div class="v-msg-thread-bottom">
                        <span class="v-msg-thread-preview">${escapeHtml(preview)}</span>
                        ${t.unread > 0 ? `<span class="v-msg-unread-pill">${t.unread}</span>` : ''}
                    </div>
                </div>
            `;
            row.addEventListener('click', () => {
                activePartnerId = t.partnerId;
                activePartnerName = t.partnerName;
                activePane = 'thread';
                lastBubblesSig = '';
                persistChatSessionState();
                renderChatDock();
                setTimeout(() => document.getElementById('wChatReplyInput')?.focus(), 40);
            });
            listEl.appendChild(row);
        });
    }

    function renderActiveThreadBubbles(thread) {
        const bubblesEl = document.getElementById('wChatBubbles');
        const typingEl = document.getElementById('wChatTypingBar');
        const replyForm = document.getElementById('wChatReplyForm');
        const replyInp = document.getElementById('wChatReplyInput');
        if (!bubblesEl) return;

        const isGroup = (activePartnerId === GREETERS_CHAT_ID || activePartnerId <= -1001);
        const isVisitorGroup = (activePartnerId <= -1001);
        if (replyForm) replyForm.hidden = (activePartnerId === 0);
        if (replyInp) {
            replyInp.placeholder = isVisitorGroup
                ? (isEs ? 'Mensaje al grupo...' : 'Message the group...')
                : (isGroup
                    ? (isEs ? 'Mensaje a todos los Greeters...' : 'Message all Greeters...')
                    : (isEs ? 'Escriba un mensaje...' : `Message ${activePartnerName || ''}...`));
        }

        if (typingEl) {
            const isTyping = typingIds.includes(activePartnerId);
            if (isTyping) {
                const gNames = isVisitorGroup
                    ? (groupTypingNames[String(activePartnerId)] || [])
                    : greeterTypingNames;
                if (isGroup && gNames.length > 0) {
                    typingEl.textContent = `${gNames.join(', ')} ${gNames.length === 1 ? 'is' : 'are'} typing...`;
                } else if (isGroup) {
                    typingEl.textContent = 'Someone is typing...';
                } else {
                    typingEl.textContent = `${activePartnerName} is typing...`;
                }
                typingEl.hidden = false;
            } else {
                typingEl.hidden = true;
            }
        }

        const msgs = thread ? thread.messages : [];
        const lastId = msgs.length ? msgs[msgs.length - 1].id : 0;
        const sig = `${activePartnerId}:${msgs.length}:${lastId}`;
        if (sig === lastBubblesSig) return;
        lastBubblesSig = sig;

        bubblesEl.innerHTML = '';
        if (msgs.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'w-chat-empty';
            empty.innerHTML = isGroup
                ? '<strong>👋 Greeters Team Chat</strong><span>Messages &amp; new Visitor Connection Cards appear here in real time.</span>'
                : `<strong>Chat with ${escapeHtml(activePartnerName)}</strong><span>Send a message below to start the conversation.</span>`;
            bubblesEl.appendChild(empty);
            return;
        }

        let prevDay = '';
        let prevAuthorKey = '';

        msgs.forEach((m) => {
            const day = formatDayDivider(m.createdAt);
            if (day && day !== prevDay) {
                prevDay = day;
                prevAuthorKey = '';
                const div = document.createElement('div');
                div.className = 'v-chat-day-divider';
                div.innerHTML = `<span>${escapeHtml(day)}</span>`;
                bubblesEl.appendChild(div);
            }

            const isSystemCard = isGroup && !m.mine && (m.authorId === 0 || m.authorName === 'Connection Card');
            const visitorMatch = String(m.body || '').match(/\s*\[visitor:#(\d+)\]\s*$/);
            const linkedVisitorId = visitorMatch ? parseInt(visitorMatch[1], 10) : 0;
            const cleanBody = visitorMatch ? String(m.body || '').replace(/\s*\[visitor:#\d+\]\s*$/, '') : String(m.body || '');

            const row = document.createElement('div');
            if (isSystemCard) {
                prevAuthorKey = 'system';
                row.className = 'v-chat-msg is-system';
                row.innerHTML = `
                    <div class="v-chat-system-card">
                        <div class="v-chat-sys-head">
                            <span class="v-chat-sys-badge">&#128203; New Connection Card</span>
                            <span class="v-chat-sys-time">${escapeHtml(formatShortTime(m.createdAt))}</span>
                        </div>
                        <div class="v-chat-sys-body"></div>
                        ${linkedVisitorId > 0 ? `<button type="button" class="v-chat-visitor-btn" data-vid="${linkedVisitorId}">Open Visitor Card &amp; Notes &rarr;</button>` : ''}
                    </div>
                `;
                row.querySelector('.v-chat-sys-body').textContent = cleanBody.replace(/^📋\s*New Connection Card\s*/i, '');
                row.querySelector('[data-vid]')?.addEventListener('click', () => {
                    navigateToVisitorProfile(linkedVisitorId);
                });
            } else {
                const authorKey = m.mine ? 'me' : `u:${m.authorName}`;
                const showSender = isGroup && !m.mine && authorKey !== prevAuthorKey;
                prevAuthorKey = authorKey;

                const showSubj = m.subject && m.subject !== 'Message' && m.subject !== 'Chat' && m.subject !== 'Greeters Chat' && m.subject !== 'Group Chat' && !m.subject.startsWith('Re:') && !m.subject.startsWith('Welcome: ');
                const displayText = showSubj ? `${m.subject}\n${cleanBody}` : cleanBody;

                row.className = 'v-chat-msg ' + (m.mine ? 'is-mine' : 'is-theirs');
                row.innerHTML = `
                    ${m.mine ? '' : `<div class="v-chat-avatar" title="${escapeHtml(m.authorName)}">${escapeHtml(initialsOf(m.authorName))}</div>`}
                    <div class="v-chat-bubble">
                        ${showSender ? `<div class="v-chat-sender">${escapeHtml(m.authorName)}</div>` : ''}
                        <div class="v-chat-text"></div>
                        ${linkedVisitorId > 0 ? `<button type="button" class="v-chat-visitor-btn" data-vid="${linkedVisitorId}">Open Visitor Profile &rarr;</button>` : ''}
                        <div class="v-chat-time">${escapeHtml(formatShortTime(m.createdAt))}</div>
                    </div>
                `;
                row.querySelector('.v-chat-text').textContent = displayText;
                row.querySelector('[data-vid]')?.addEventListener('click', () => {
                    navigateToVisitorProfile(linkedVisitorId);
                });
            }
            bubblesEl.appendChild(row);
        });

        bubblesEl.scrollTop = bubblesEl.scrollHeight;
    }

    function navigateToVisitorProfile(visitorId) {
        if (typeof window.WoodsonOpenVisitorProfile === 'function') {
            window.WoodsonOpenVisitorProfile(visitorId);
            return;
        }
        window.location.href = `${BASE_PATH}greeters.php?visitor=${encodeURIComponent(String(visitorId))}`;
    }

    function initChatDockUI() {
        document.getElementById('wChatFabBtn')?.addEventListener('click', toggleChatWindow);
        document.getElementById('wChatMinimizeBtn')?.addEventListener('click', () => setChatWindowOpen(false));
        document.getElementById('wChatExpandFullBtn')?.addEventListener('click', () => {
            const target = (activePane === 'thread' && activePartnerId !== null)
                ? `${BASE_PATH}messages.php?chat=${encodeURIComponent(String(activePartnerId))}`
                : `${BASE_PATH}messages.php`;
            window.location.href = target;
        });
        document.getElementById('wChatLivePreviewClose')?.addEventListener('click', () => {
            const p = document.getElementById('wChatLivePreview');
            if (p) p.hidden = true;
        });

        document.getElementById('wChatBackToListBtn')?.addEventListener('click', () => {
            activePane = 'list';
            lastThreadsSig = '';
            persistChatSessionState();
            renderChatDock();
        });

        document.getElementById('wChatShowActiveBtn')?.addEventListener('click', () => {
            showArchivedOnly = false;
            lastThreadsSig = '';
            renderChatDock();
        });
        document.getElementById('wChatShowArchivedBtn')?.addEventListener('click', () => {
            showArchivedOnly = true;
            lastThreadsSig = '';
            renderChatDock();
        });

        document.getElementById('wChatArchiveThreadBtn')?.addEventListener('click', async () => {
            if (activePartnerId === null) return;
            const curState = threadStates[String(activePartnerId)] || 'active';
            const nextArch = curState !== 'archived';
            const out = await apiPost('thread_archive', { partner_id: activePartnerId, archived: nextArch });
            if (out && out.ok) {
                threadStates[String(activePartnerId)] = out.state;
                activePane = 'list';
                lastThreadsSig = '';
                persistChatSessionState();
                await refreshMessages();
            }
        });

        const delThreadBtn = document.getElementById('wChatDeleteThreadBtn');
        delThreadBtn?.addEventListener('click', () => {
            if (activePartnerId === null) return;
            const runDelete = async () => {
                const out = await apiPost('thread_delete', { partner_id: activePartnerId });
                if (out && out.ok) {
                    activePane = 'list';
                    activePartnerId = null;
                    lastThreadsSig = '';
                    lastBubblesSig = '';
                    persistChatSessionState();
                    await refreshMessages();
                }
            };
            if (window.WoodsonChatCore && typeof window.WoodsonChatCore.twoTapConfirm === 'function') {
                window.WoodsonChatCore.twoTapConfirm(delThreadBtn, isEs ? '¿Borrar?' : 'Delete?', runDelete);
            } else {
                runDelete();
            }
        });

        const newToggle = document.getElementById('wChatNewComposeToggle');
        const newForm = document.getElementById('wChatNewForm');
        const newCancel = document.getElementById('wChatNewCancelBtn');
        const recInp = document.getElementById('wChatRecipientInput');

        if (newToggle && newForm) {
            newToggle.addEventListener('click', () => {
                activePane = 'list';
                renderChatDock();
                newForm.hidden = !newForm.hidden;
                if (!newForm.hidden) recInp?.focus();
            });
        }
        if (newCancel && newForm) {
            newCancel.addEventListener('click', () => {
                newForm.hidden = true;
                if (recInp) recInp.value = '';
            });
        }
        if (newForm) {
            newForm.addEventListener('submit', (e) => {
                e.preventDefault();
                const u = resolveUserFromPicker(recInp?.value || '');
                if (!u) return;
                if (recInp) recInp.value = '';
                newForm.hidden = true;
                activePartnerId = u.id;
                activePartnerName = u.name;
                activePane = 'thread';
                lastBubblesSig = '';
                persistChatSessionState();
                renderChatDock();
                setTimeout(() => document.getElementById('wChatReplyInput')?.focus(), 40);
            });
        }

        const replyInp = document.getElementById('wChatReplyInput');
        const replyForm = document.getElementById('wChatReplyForm');
        const sendBtn = document.getElementById('wChatSendBtn');

        if (replyInp) {
            replyInp.addEventListener('focus', () => {
                syncMobileChatViewport();
                setTimeout(syncMobileChatViewport, 120);
                setTimeout(syncMobileChatViewport, 320);
            });
            replyInp.addEventListener('blur', () => {
                setTimeout(syncMobileChatViewport, 150);
            });
            replyInp.addEventListener('input', () => {
                if (!authUser || activePartnerId === null || activePartnerId === 0) return;
                const now = Date.now();
                if (now - lastTypingPingAt < 2000) return;
                lastTypingPingAt = now;
                apiPost('chat_typing', { partner_id: activePartnerId }).catch(() => {});
            });
        }

        if (window.visualViewport) {
            window.visualViewport.addEventListener('resize', syncMobileChatViewport);
            window.visualViewport.addEventListener('scroll', syncMobileChatViewport);
        }
        const chatWinEl = document.getElementById('wChatWindow');
        if (chatWinEl) {
            chatWinEl.addEventListener('touchmove', (e) => {
                if (window.innerWidth > 780) return;
                const scrollable = e.target.closest('.w-chat-bubbles, .w-chat-threads');
                if (!scrollable) {
                    e.preventDefault();
                    return;
                }
                if (scrollable.scrollHeight <= scrollable.clientHeight + 1) {
                    e.preventDefault();
                }
            }, { passive: false });
        }
        window.addEventListener('resize', syncMobileChatViewport);

        if (replyForm) {
            replyForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                if (!authUser || activePartnerId === null || activePartnerId === 0) return;
                const body = (replyInp?.value || '').trim();
                if (!body) return;
                if (replyInp) replyInp.value = '';
                if (sendBtn) sendBtn.disabled = true;
                // Optimistic outgoing bubble for instant feedback
                const bubblesEl = document.getElementById('wChatBubbles');
                let tempRow = null;
                if (bubblesEl) {
                    tempRow = document.createElement('div');
                    tempRow.className = 'v-chat-row is-mine is-sending';
                    tempRow.innerHTML = '<div class="v-chat-bubble"><div class="v-chat-text"></div><span class="v-chat-meta">Sending…</span></div>';
                    tempRow.querySelector('.v-chat-text').textContent = body;
                    bubblesEl.appendChild(tempRow);
                    bubblesEl.scrollTop = bubblesEl.scrollHeight;
                }
                try {
                    const out = await apiPost('message_send', {
                        recipient_id: activePartnerId,
                        subject: activePartnerId === GREETERS_CHAT_ID ? 'Greeters Chat' : 'Chat',
                        body
                    });
                    if (out && out.ok) {
                        lastBubblesSig = '';
                        await refreshMessages();
                    } else {
                        if (tempRow) tempRow.remove();
                        if (replyInp) replyInp.value = body;
                        const typingEl = document.getElementById('wChatTypingBar');
                        if (typingEl) {
                            typingEl.textContent = (out && out.error) || 'Could not send message.';
                            typingEl.hidden = false;
                            setTimeout(() => { if (typingEl.textContent === ((out && out.error) || 'Could not send message.')) typingEl.hidden = true; }, 4000);
                        }
                    }
                } catch (err) {
                    if (tempRow) tempRow.remove();
                    if (replyInp) replyInp.value = body;
                    const typingEl = document.getElementById('wChatTypingBar');
                    if (typingEl) {
                        const msg = (err && err.message) || 'Network error — could not send message.';
                        typingEl.textContent = msg;
                        typingEl.hidden = false;
                        setTimeout(() => { if (typingEl.textContent === msg) typingEl.hidden = true; }, 4500);
                    }
                } finally {
                    if (sendBtn) sendBtn.disabled = false;
                    replyInp?.focus();
                }
            });
        }

        // Instant zero-delay push wakeup from Service Worker across EVERY page of the website
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.addEventListener('message', (ev) => {
                if (!ev || !ev.data || ev.data.type !== 'WOODSON_PUSH_EVENT' || !authUser) return;
                refreshMessages();
            });
        }

        document.addEventListener('visibilitychange', () => {
            if (!document.hidden && authUser) {
                refreshMessages();
            }
        });
    }

    let adaptivePoller = null;

    function startPolling() {
        stopPolling();
        refreshMessages();
        if (window.WoodsonChatCore && typeof window.WoodsonChatCore.createAdaptivePoller === 'function') {
            adaptivePoller = window.WoodsonChatCore.createAdaptivePoller({
                pollFn: async () => {
                    const r = await refreshMessages();
                    return r !== null;
                },
                isEnabled: () => !!authUser,
                isActive: () => (isWindowOpen && !dockSuppressed) || dockSuppressed,
                activeMs: 3500,
                idleMs: 15000,
                maxBackoffMs: 30000
            });
            return;
        }
        pollTimer = setInterval(() => {
            if (document.hidden || !authUser) return;
            refreshMessages();
        }, 4000);
    }

    function stopPolling() {
        if (adaptivePoller) {
            adaptivePoller.stop();
            adaptivePoller = null;
        }
        if (pollTimer) {
            clearInterval(pollTimer);
            pollTimer = null;
        }
    }

    // =========================================================================
    // PUBLIC API FOR PAGE SCRIPTS (e.g. visitors.js)
    // =========================================================================
    window.WoodsonAuthChat = {
        getUser: () => authUser,
        onReady: (cb) => {
            if (authReadyResolved) cb(authUser);
            else authReadyCallbacks.push(cb);
        },
        setUser: (user) => applyGlobalAuthState(user, true),
        openAuthModal,
        closeAuthModal,
        openProfileModal,
        closeProfileModal,
        signOut,
        openChat,
        closeChat: () => setChatWindowOpen(false),
        refreshMessages,
        enablePushNotifications,
        setDockSuppressed: (suppressed) => {
            dockSuppressed = !!suppressed;
            updateDockVisibility();
        }
    };

    document.addEventListener('DOMContentLoaded', async () => {
        initAuthUI();
        initProfileModalUI();
        initChatDockUI();

        try {
            const me = await apiGet('me');
            if (me && me.ok && me.authenticated && me.user) {
                applyGlobalAuthState(me.user, true);
            } else {
                applyGlobalAuthState(null, true);
            }
        } catch (_) {
            applyGlobalAuthState(null, true);
        }
    });
})();
