/**
 * Woodson Chapel — /visitors Compact Expandable Connection Card & Greeter Portal
 * Integrates directly with Woodson Messaging (/study/api.php) for Greeters Team Chat & DMs.
 */
(function () {
    'use strict';

    const API_URL = 'study/api.php';
    const GREETERS_CHAT_ID = -1;
    const isEs = (document.documentElement.lang || 'en').toLowerCase().startsWith('es');

    let authUser = null;
    let activeMode = 'card'; // 'card' | 'greeter'
    let activeGreeterTab = 'date'; // 'date' | 'directory' | 'chat' | 'admin'

    let serverToday = getLocalNashvilleDate();
    let selectedDate = serverToday;
    let defaultServiceSlot = inferDefaultSlot();

    let dateVisitors = [];
    let directoryVisitors = [];
    let recentDates = [];
    let greetersRoster = [];
    let adminUsersCache = [];

    // Active Visitor Profile Modal state
    let currentProfile = null;
    let activeReplyNoteId = 0;
    let activeEditNoteId = 0;
    let profileDirty = false;

    // Integrated Messaging App state (shares exact endpoints & threads with /study Mailbox)
    let msgUsersCache = [];
    let msgInboxCache = [];
    let msgSentCache = [];
    let msgTypingIds = [];
    let msgGreeterTypingNames = [];
    let msgThreadStates = {};
    let msgGroupThreads = [];
    let msgGroupTypingNames = {};
    let msgShowArchived = false;
    let activePartnerId = GREETERS_CHAT_ID;
    let activePartnerName = 'Greeters Team Chat';
    let lastThreadListSig = '';
    let lastChatStreamSig = '';
    let lastTypingPingAt = 0;
    let pollTimer = null;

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
            if (m.year && m.month && m.day) {
                return `${m.year}-${m.month}-${m.day}`;
            }
        } catch (_) {}
        const d = new Date();
        const pad = (n) => String(n).padStart(2, '0');
        return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
    }

    function inferDefaultSlot() {
        try {
            const parts = new Intl.DateTimeFormat('en-US', {
                timeZone: 'America/Chicago',
                weekday: 'short',
                hour: 'numeric',
                hour12: false
            }).formatToParts(new Date());
            const m = {};
            parts.forEach((p) => { m[p.type] = p.value; });
            const hr = parseInt(m.hour || '9', 10) % 24;
            if (m.weekday === 'Sun') return hr >= 14 ? 'sun_pm' : 'sun_am';
            if (m.weekday === 'Wed') return 'wed_pm';
        } catch (_) {}
        return 'sun_am';
    }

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

    function formatFriendlyDate(ymd, includeYear = true) {
        if (!ymd || !/^\d{4}-\d{2}-\d{2}$/.test(ymd)) return ymd || '—';
        const [y, m, d] = ymd.split('-').map(Number);
        const dt = new Date(y, m - 1, d, 12, 0, 0);
        const opts = includeYear
            ? { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' }
            : { weekday: 'short', month: 'short', day: 'numeric' };
        return dt.toLocaleDateString('en-US', opts);
    }

    function formatDateTime(iso) {
        if (!iso) return '';
        const dt = new Date(iso);
        if (isNaN(dt.getTime())) return iso;
        const now = Date.now();
        const diffMin = Math.round((now - dt.getTime()) / 60000);
        let rel = '';
        if (diffMin >= 0 && diffMin < 1) rel = 'Just now · ';
        else if (diffMin >= 1 && diffMin < 60) rel = `${diffMin}m ago · `;
        else if (diffMin >= 60 && diffMin < 1440) rel = `${Math.floor(diffMin / 60)}h ago · `;
        return rel + dt.toLocaleString('en-US', {
            month: 'short',
            day: 'numeric',
            year: 'numeric',
            hour: 'numeric',
            minute: '2-digit'
        });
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
        if (ymd === serverToday) return 'Today';
        if (ymd === shiftDateYmd(serverToday, -1)) return 'Yesterday';
        return dt.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' });
    }

    function shiftDateYmd(ymd, deltaDays) {
        const [y, m, d] = (ymd || serverToday).split('-').map(Number);
        const dt = new Date(y, m - 1, d + deltaDays, 12, 0, 0);
        const pad = (n) => String(n).padStart(2, '0');
        return `${dt.getFullYear()}-${pad(dt.getMonth() + 1)}-${pad(dt.getDate())}`;
    }

    function guestTypeLabel(type) {
        const map = {
            first_time: 'First-Time Guest',
            second_time: 'Returning Guest',
            regular_guest: 'Regular Visitor',
            placing_membership: 'Membership Interest',
            out_of_town: 'Out of Town',
            member_family: 'Family of Member'
        };
        return map[type] || 'Guest';
    }

    function followUpStatusLabel(status) {
        const map = {
            new: 'New Guest',
            welcomed: 'Greeted',
            contacted: 'Follow-Up Sent',
            connected: 'Connected',
            no_followup: 'No Follow-Up'
        };
        return map[status] || 'New Guest';
    }

    function noteCategoryLabel(cat) {
        const map = {
            general: 'General',
            conversation: 'Conversation',
            followup: 'Follow-Up',
            family: 'Family & Class',
            prayer: 'Prayer / Care'
        };
        return map[cat] || 'Note';
    }

    function serviceSlotShort(slot) {
        const map = {
            sun_am: 'Sun AM',
            sun_pm: 'Sun PM',
            wed_pm: 'Wed PM',
            event: 'Event'
        };
        return map[slot] || 'Visit';
    }

    function interestLabel(key) {
        const map = {
            adult_classes: 'Adult Classes',
            childrens_ministry: 'Children’s Ministry',
            youth_ministry: 'Youth & Club 56',
            cayac_young_adults: 'College / CAYAC',
            personal_bible_study: 'Personal Bible Study',
            meet_minister_shepherd: 'Meet Minister/Shepherd',
            small_groups_fellowship: 'Fellowship / Groups',
            community_care_counseling: 'Counseling / Care',
            spanish_international: 'Spanish / International',
            baptism_faith_questions: 'Baptism / Faith'
        };
        return map[key] || key;
    }

    let toastTimeout = null;
    function showToast(msg, isError = false) {
        const el = document.getElementById('vToast');
        if (!el) return;
        el.textContent = msg;
        el.classList.toggle('is-error', !!isError);
        el.hidden = false;
        if (toastTimeout) clearTimeout(toastTimeout);
        toastTimeout = setTimeout(() => {
            el.hidden = true;
        }, 4200);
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
    // EXPANDABLE OPTIONAL FORM SECTIONS (LIVE FILLED-FIELD BADGES)
    // =========================================================================
    function refreshExpandSectionBadges(root = document) {
        root.querySelectorAll('[data-expand-section]').forEach((det) => {
            const badge = det.querySelector('[data-expand-badge]');
            if (!badge) return;
            let filled = 0;
            det.querySelectorAll('input, textarea, select').forEach((inp) => {
                if (inp.type === 'checkbox' || inp.type === 'radio') {
                    if (inp.checked) filled++;
                } else if ((inp.value || '').trim() !== '') {
                    filled++;
                }
            });
            if (filled > 0) {
                badge.textContent = isEs ? `${filled} agregado${filled > 1 ? 's' : ''}` : `${filled} added`;
                badge.hidden = false;
            } else {
                badge.hidden = true;
            }
        });
    }

    function initExpandableSections() {
        document.querySelectorAll('[data-expand-section]').forEach((det) => {
            det.addEventListener('input', () => refreshExpandSectionBadges(det.parentElement || document));
            det.addEventListener('change', () => refreshExpandSectionBadges(det.parentElement || document));
        });
        refreshExpandSectionBadges();
    }

    // =========================================================================
    // 1. PUBLIC VISITOR CONNECTION CARD
    // =========================================================================
    function initPublicConnectionCard() {
        const slotSel = document.getElementById('vc_service_slot');
        if (slotSel) slotSel.value = defaultServiceSlot;

        const form = document.getElementById('visitorConnectionForm');
        const formWrap = document.getElementById('connectionCardFormWrap');
        const successWrap = document.getElementById('connectionCardSuccess');
        const errEl = document.getElementById('vcFormError');
        const submitBtn = document.getElementById('vcSubmitBtn');
        const resetBtn = document.getElementById('vcResetCardBtn');

        if (form) {
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                if (errEl) errEl.hidden = true;

                const firstName = (form.first_name.value || '').trim();
                if (!firstName) {
                    if (errEl) {
                        errEl.textContent = isEs
                            ? 'Por favor ingrese su nombre.'
                            : 'Please enter your first name so we can welcome you.';
                        errEl.hidden = false;
                    }
                    form.first_name.focus();
                    return;
                }

                const interests = Array.from(form.querySelectorAll('input[name="interests"]:checked')).map((c) => c.value);
                const payload = {
                    website_url_hp: form.website_url_hp ? form.website_url_hp.value : '',
                    first_name: firstName,
                    last_name: (form.last_name.value || '').trim(),
                    spouse_partner_name: (form.spouse_partner_name.value || '').trim(),
                    age_stage: form.age_stage.value,
                    children_names_ages: (form.children_names_ages.value || '').trim(),
                    phone: (form.phone.value || '').trim(),
                    email: (form.email.value || '').trim(),
                    preferred_contact: form.preferred_contact.value,
                    address_city: (form.address_city.value || '').trim(),
                    address_street: (form.address_street.value || '').trim(),
                    address_state: (form.address_state.value || '').trim(),
                    address_zip: (form.address_zip.value || '').trim(),
                    guest_type: form.guest_type.value,
                    service_slot: form.service_slot.value,
                    invited_by: (form.invited_by.value || '').trim(),
                    church_background: (form.church_background.value || '').trim(),
                    interests,
                    prayer_requests: (form.prayer_requests.value || '').trim(),
                    questions_notes: (form.questions_notes.value || '').trim()
                };

                if (submitBtn) submitBtn.disabled = true;

                // Trigger browser notification permission synchronously inside the submit user gesture
                // so mobile browsers (iOS/Android) actually show the native prompt instead of blocking it after fetch().
                let notifPermPromise = null;
                const pushSupported = ('Notification' in window) && ('serviceWorker' in navigator) && ('PushManager' in window);
                if (pushSupported && Notification.permission === 'default') {
                    try {
                        notifPermPromise = Notification.requestPermission();
                    } catch (_) {
                        notifPermPromise = null;
                    }
                }

                try {
                    const out = await apiPost('visitor_card_submit', payload);
                    if (out && out.ok) {
                        form.reset();
                        form.querySelectorAll('[data-expand-section]').forEach((d) => { d.open = false; });
                        refreshExpandSectionBadges(form);
                        if (slotSel) slotSel.value = defaultServiceSlot;
                        if (formWrap) formWrap.hidden = true;

                        // Automatically sign guest into their background temp account so messaging works immediately
                        if (out.tempUser && window.WoodsonAuthChat && typeof window.WoodsonAuthChat.setUser === 'function') {
                            window.WoodsonAuthChat.setUser(out.tempUser);
                        }

                        // Complete Push subscription linked to the newly created temp account if permission was granted
                        let finalPerm = pushSupported ? Notification.permission : 'unsupported';
                        if (notifPermPromise) {
                            try { finalPerm = await notifPermPromise; } catch (_) {}
                        }
                        if (pushSupported && finalPerm === 'granted') {
                            try {
                                const keyRes = await apiGet('push_vapid_key');
                                if (keyRes && keyRes.ok && keyRes.publicKey) {
                                    const reg = await navigator.serviceWorker.ready;
                                    let sub = await reg.pushManager.getSubscription();
                                    if (!sub) {
                                        sub = await reg.pushManager.subscribe({
                                            userVisibleOnly: true,
                                            applicationServerKey: urlBase64ToUint8Array(keyRes.publicKey)
                                        });
                                    }
                                    await apiPost('push_subscribe', {
                                        subscription: sub.toJSON(),
                                        tz_offset_min: new Date().getTimezoneOffset()
                                    });
                                }
                            } catch (_) {}
                        }

                        if (successWrap) {
                            const heading = document.getElementById('vcThanksHeading');
                            if (heading && out.name) {
                                heading.textContent = isEs
                                    ? `¡Gracias por acompañarnos, ${out.name}!`
                                    : `Thank you for visiting, ${out.name}!`;
                            }
                            const notifBox = document.getElementById('vcThanksNotifPrompt');
                            if (notifBox) {
                                // Only show a fallback button if permission was never asked/resolved
                                notifBox.hidden = !(pushSupported && finalPerm === 'default');
                            }
                            successWrap.hidden = false;
                            successWrap.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }
                        if (authUser && (authUser.isGreeter || authUser.isAdmin)) {
                            loadGreeterDashboard(selectedDate);
                            loadMessaging();
                        }
                    } else if (errEl) {
                        errEl.textContent = (out && out.error) || 'Could not submit card right now. Please try again.';
                        errEl.hidden = false;
                    }
                } catch (_) {
                    if (errEl) {
                        errEl.textContent = 'Network error — please check your connection and try again.';
                        errEl.hidden = false;
                    }
                } finally {
                    if (submitBtn) submitBtn.disabled = false;
                }
            });
        }

        if (resetBtn) {
            resetBtn.addEventListener('click', () => {
                if (successWrap) successWrap.hidden = true;
                if (formWrap) formWrap.hidden = false;
            });
        }

        const vcNotifBtn = document.getElementById('vcEnableNotifBtn');
        if (vcNotifBtn) {
            vcNotifBtn.addEventListener('click', async () => {
                vcNotifBtn.disabled = true;
                const txt = document.getElementById('vcThanksNotifText');
                try {
                    if (window.WoodsonAuthChat && typeof window.WoodsonAuthChat.enablePushNotifications === 'function') {
                        await window.WoodsonAuthChat.enablePushNotifications();
                    } else {
                        await requestGreeterPushSubscription();
                    }
                    vcNotifBtn.hidden = true;
                    if (txt) {
                        txt.textContent = isEs
                            ? '✓ ¡Notificaciones activadas! Le avisaremos en cuanto el equipo responda.'
                            : '✓ Notifications enabled! We’ll alert you right away if our greeting team messages you.';
                    }
                } catch (err) {
                    vcNotifBtn.disabled = false;
                    if (txt) {
                        txt.textContent = (err && err.message) || 'Could not enable notifications on this device.';
                    }
                }
            });
        }
    }

    // =========================================================================
    // 2. AUTHENTICATION, PUSH PERMISSION BANNER & TOP MODE SWITCHING
    // =========================================================================
    function syncDockSuppression() {
        const inlineChatVisible = (activeMode === 'greeter' && activeGreeterTab === 'chat');
        if (window.WoodsonAuthChat && typeof window.WoodsonAuthChat.setDockSuppressed === 'function') {
            window.WoodsonAuthChat.setDockSuppressed(inlineChatVisible);
        }
    }

    function setViewMode(mode) {
        const canGreet = !!(authUser && (authUser.isGreeter || authUser.isAdmin));
        activeMode = (mode === 'greeter' && canGreet) ? 'greeter' : 'card';

        const cardSec = document.getElementById('publicConnectionCardSection');
        const greeterSec = document.getElementById('greeterWorkspaceSection');
        const btnGreeter = document.getElementById('modeBtnGreeter');
        const btnCard = document.getElementById('modeBtnCard');

        if (cardSec) cardSec.hidden = (activeMode !== 'card');
        if (greeterSec) greeterSec.hidden = (activeMode !== 'greeter');
        if (btnGreeter) btnGreeter.classList.toggle('is-active', activeMode === 'greeter');
        if (btnCard) btnCard.classList.toggle('is-active', activeMode === 'card');
        syncDockSuppression();
    }

    function applyAuthState(user) {
        authUser = user || null;
        const canGreet = !!(authUser && (authUser.isGreeter || authUser.isAdmin));
        const isAdmin = !!(authUser && authUser.isAdmin);
        const isGreeterPage = !!document.getElementById('greeterWorkspaceSection');

        const signInGate = document.getElementById('vGreeterSignInGate');
        const pendingNotice = document.getElementById('vPendingGreeterNotice');
        const adminTabBtn = document.getElementById('gAdminTabBtn');

        if (signInGate) signInGate.hidden = !!authUser;
        if (pendingNotice) pendingNotice.hidden = !(authUser && !canGreet);
        if (adminTabBtn) adminTabBtn.hidden = !isAdmin;

        if (!isGreeterPage) {
            // Public /visitors connection card page: never show Greeter UI
            stopLivePolling();
            return;
        }

        if (canGreet) {
            setViewMode('greeter');
            checkPushSubscriptionState();
            startLivePolling();
            loadGreeterDashboard().then(() => {
                handleInitialDeepLinks();
            });
            if (isAdmin && activeGreeterTab === 'admin') {
                loadAdminGreetersList();
            }
        } else {
            stopLivePolling();
            const pushBtn = document.getElementById('vPushEnableBtn');
            const pushBanner = document.getElementById('vGreeterPushBanner');
            if (pushBtn) pushBtn.hidden = true;
            if (pushBanner) pushBanner.hidden = true;
            const greeterSec = document.getElementById('greeterWorkspaceSection');
            if (greeterSec) greeterSec.hidden = true;
        }
    }

    function handleInitialDeepLinks() {
        const params = new URLSearchParams(window.location.search);
        const vid = parseInt(params.get('visitor') || '0', 10);
        if (vid > 0) {
            openVisitorProfile(vid);
        }
        const chatParam = parseInt(params.get('chat') || '0', 10);
        if (!isNaN(chatParam) && chatParam !== 0) {
            activePartnerId = chatParam;
            switchGreeterTab('chat');
        } else if (window.location.hash === '#chat') {
            activePartnerId = GREETERS_CHAT_ID;
            activePartnerName = 'Greeters Team Chat';
            switchGreeterTab('chat');
        }
    }

    function initAuthModal() {
        const modal = document.getElementById('greeterAuthModal');
        const openBtn = document.getElementById('vOpenLoginBtn');
        const closeBtn = document.getElementById('vCloseAuthModalBtn');
        const signOutBtn = document.getElementById('vSignOutBtn');
        const tabLogin = document.getElementById('vTabLogin');
        const tabReg = document.getElementById('vTabRegister');
        const form = document.getElementById('vAuthForm');
        const errEl = document.getElementById('vAuthError');
        const emailField = document.getElementById('vAuthEmailField');
        const dispField = document.getElementById('vAuthDisplayField');
        const userLbl = document.getElementById('vAuthUsernameLbl');
        const submitBtn = document.getElementById('vAuthSubmitBtn');
        let authMode = 'login';

        function setAuthMode(m) {
            authMode = m;
            const isReg = (m === 'register');
            if (tabLogin) tabLogin.classList.toggle('is-active', !isReg);
            if (tabReg) tabReg.classList.toggle('is-active', isReg);
            if (emailField) emailField.hidden = !isReg;
            if (dispField) dispField.hidden = !isReg;
            if (userLbl) userLbl.textContent = isReg ? 'Choose a Username (3–24 chars)' : 'Email or Username';
            if (submitBtn) submitBtn.textContent = isReg ? 'Create Account' : 'Sign In';
            if (errEl) errEl.hidden = true;
        }

        if (openBtn) {
            openBtn.addEventListener('click', () => {
                if (window.WoodsonAuthChat && typeof window.WoodsonAuthChat.openAuthModal === 'function') {
                    window.WoodsonAuthChat.openAuthModal('login');
                    return;
                }
                setAuthMode('login');
                if (modal) modal.hidden = false;
                document.getElementById('vAuthUsername')?.focus();
                initGoogleButtonIfAvailable();
            });
        }
        if (closeBtn) {
            closeBtn.addEventListener('click', () => { if (modal) modal.hidden = true; });
        }
        if (modal) {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) modal.hidden = true;
            });
        }
        if (tabLogin) tabLogin.addEventListener('click', () => setAuthMode('login'));
        if (tabReg) tabReg.addEventListener('click', () => setAuthMode('register'));

        if (form) {
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                if (errEl) errEl.hidden = true;
                const username = (document.getElementById('vAuthUsername')?.value || '').trim();
                const password = document.getElementById('vAuthPassword')?.value || '';
                const email = (document.getElementById('vAuthEmail')?.value || '').trim();
                const displayName = (document.getElementById('vAuthDisplayName')?.value || '').trim();

                if (submitBtn) submitBtn.disabled = true;
                try {
                    const action = authMode === 'register' ? 'register' : 'login';
                    const payload = authMode === 'register'
                        ? { username, email, display_name: displayName || username, password }
                        : { username, password };
                    const out = await apiPost(action, payload);
                    if (out && out.ok && out.user) {
                        form.reset();
                        if (modal) modal.hidden = true;
                        if (window.WoodsonAuthChat && typeof window.WoodsonAuthChat.setUser === 'function') {
                            window.WoodsonAuthChat.setUser(out.user);
                        } else {
                            applyAuthState(out.user);
                        }
                        showToast(`Welcome, ${out.user.name}!`);
                    } else if (errEl) {
                        errEl.textContent = (out && out.error) || 'Sign in failed. Please check your credentials.';
                        errEl.hidden = false;
                    }
                } catch (_) {
                    if (errEl) {
                        errEl.textContent = 'Could not reach server. Please try again.';
                        errEl.hidden = false;
                    }
                } finally {
                    if (submitBtn) submitBtn.disabled = false;
                }
            });
        }

        if (signOutBtn) {
            signOutBtn.addEventListener('click', async () => {
                if (window.WoodsonAuthChat && typeof window.WoodsonAuthChat.signOut === 'function') {
                    await window.WoodsonAuthChat.signOut();
                } else {
                    await apiPost('logout');
                    applyAuthState(null);
                }
                showToast('Signed out.');
            });
        }

        document.getElementById('modeBtnGreeter')?.addEventListener('click', () => setViewMode('greeter'));
        document.getElementById('modeBtnCard')?.addEventListener('click', () => setViewMode('card'));
    }

    let googleInitialized = false;
    function initGoogleButtonIfAvailable() {
        if (googleInitialized) return;
        const wrap = document.getElementById('vGoogleSignInWrap');
        if (!wrap || !window.google || !window.google.accounts || !window.google.accounts.id) return;
        const clientId = wrap.getAttribute('data-client-id');
        if (!clientId) return;
        googleInitialized = true;
        window.google.accounts.id.initialize({
            client_id: clientId,
            callback: async (resp) => {
                if (!resp || !resp.credential) return;
                const out = await apiPost('google_login', { credential: resp.credential });
                if (out && out.ok && out.user) {
                    const modal = document.getElementById('greeterAuthModal');
                    if (modal) modal.hidden = true;
                    applyAuthState(out.user);
                    showToast(`Welcome, ${out.user.name}!`);
                } else {
                    const errEl = document.getElementById('vAuthError');
                    if (errEl) {
                        errEl.textContent = (out && out.error) || 'Google sign-in could not complete.';
                        errEl.hidden = false;
                    }
                }
            }
        });
        window.google.accounts.id.renderButton(wrap, { theme: 'outline', size: 'large', width: 280 });
    }

    // Web Push Enablement for Greeters (ensures immediate Connection Card & Chat push alerts)
    function urlBase64ToUint8Array(base64String) {
        const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
        const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
        const rawData = window.atob(base64);
        const outputArray = new Uint8Array(rawData.length);
        for (let i = 0; i < rawData.length; ++i) {
            outputArray[i] = rawData.charCodeAt(i);
        }
        return outputArray;
    }

    function checkPushSubscriptionState() {
        const btn = document.getElementById('vPushEnableBtn');
        const banner = document.getElementById('vGreeterPushBanner');
        if (!('Notification' in window) || !('serviceWorker' in navigator) || !('PushManager' in window)) {
            if (btn) btn.hidden = true;
            if (banner) banner.hidden = true;
            return;
        }
        if (Notification.permission === 'denied') {
            if (btn) btn.hidden = true;
            if (banner) banner.hidden = true;
            return;
        }
        navigator.serviceWorker.ready.then((reg) => {
            return reg.pushManager.getSubscription();
        }).then((sub) => {
            if (sub && Notification.permission === 'granted') {
                if (btn) btn.hidden = true;
                if (banner) banner.hidden = true;
                apiPost('push_subscribe', {
                    subscription: sub.toJSON(),
                    tz_offset_min: new Date().getTimezoneOffset()
                }).catch(() => {});
            } else {
                if (btn) btn.hidden = false;
                if (banner && sessionStorage.getItem('woodson_greeter_push_later') !== '1') {
                    banner.hidden = false;
                }
            }
        }).catch(() => {
            if (btn) btn.hidden = true;
            if (banner) banner.hidden = true;
        });
    }

    async function requestGreeterPushSubscription() {
        const btn = document.getElementById('vPushEnableBtn');
        const banner = document.getElementById('vGreeterPushBanner');
        try {
            const keyRes = await apiGet('push_vapid_key');
            if (!keyRes || !keyRes.ok || !keyRes.publicKey) {
                showToast('Push notifications are not configured on this server.', true);
                return;
            }
            const perm = await Notification.requestPermission();
            if (perm !== 'granted') {
                showToast('Notification permission was not granted.', true);
                return;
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
            if (btn) btn.hidden = true;
            if (banner) banner.hidden = true;
            showToast('Instant Greeter push alerts enabled on this device!');
        } catch (_) {
            showToast('Could not enable push notifications on this browser.', true);
        }
    }

    document.getElementById('vPushEnableBtn')?.addEventListener('click', requestGreeterPushSubscription);
    document.getElementById('vBannerPushEnableBtn')?.addEventListener('click', requestGreeterPushSubscription);
    document.getElementById('vBannerPushDismissBtn')?.addEventListener('click', () => {
        const banner = document.getElementById('vGreeterPushBanner');
        if (banner) banner.hidden = true;
        try { sessionStorage.setItem('woodson_greeter_push_later', '1'); } catch (_) {}
    });

    // =========================================================================
    // 3. GREETER WORKSPACE TABS, DATE VIEW & DIRECTORY
    // =========================================================================
    function switchGreeterTab(tabName) {
        activeGreeterTab = tabName;
        document.querySelectorAll('.v-gtab').forEach((btn) => {
            const active = btn.getAttribute('data-gtab') === tabName;
            btn.classList.toggle('is-active', active);
            btn.setAttribute('aria-selected', String(active));
        });
        document.querySelectorAll('.v-gpanel').forEach((panel) => {
            const active = panel.getAttribute('data-gpanel') === tabName;
            panel.hidden = !active;
            panel.classList.toggle('is-active', active);
        });
        syncDockSuppression();

        if (tabName === 'chat') {
            loadMessaging();
            setTimeout(() => document.getElementById('gChatInput')?.focus(), 60);
        } else if (tabName === 'admin' && authUser && authUser.isAdmin) {
            loadAdminGreetersList();
        } else if (tabName === 'directory') {
            renderDirectoryList();
        }
    }

    async function loadGreeterDashboard(targetDate) {
        if (!authUser || !(authUser.isGreeter || authUser.isAdmin)) return;
        const reqDate = targetDate || selectedDate || serverToday;
        try {
            const res = await apiGet('visitors_dashboard', { date: reqDate });
            if (!res || !res.ok) return;

            serverToday = res.today || serverToday;
            selectedDate = res.selectedDate || reqDate;
            if (res.defaultServiceSlot && !document.getElementById('gDefaultSlotSelect')?.dataset.userChanged) {
                defaultServiceSlot = res.defaultServiceSlot;
                const slotEl = document.getElementById('gDefaultSlotSelect');
                if (slotEl) slotEl.value = defaultServiceSlot;
            }

            dateVisitors = Array.isArray(res.dateVisitors) ? res.dateVisitors : [];
            directoryVisitors = Array.isArray(res.directoryVisitors) ? res.directoryVisitors : [];
            recentDates = Array.isArray(res.recentDates) ? res.recentDates : [];
            greetersRoster = Array.isArray(res.greeters) ? res.greeters : [];

            const dateInp = document.getElementById('gSelectedDateInput');
            if (dateInp) dateInp.value = selectedDate;

            const dateCountBadge = document.getElementById('gDateCountBadge');
            if (dateCountBadge) dateCountBadge.textContent = String(dateVisitors.length);

            const totalBadge = document.getElementById('gTotalCountBadge');
            if (totalBadge) totalBadge.textContent = String(res.totalVisitors ?? directoryVisitors.length);

            renderRecentDatesStrip();
            renderDateVisitorsList();
            renderQuickLookupResults();
            renderDirectoryList();
        } catch (_) {}
    }

    function updateMessagingUnreadBadge(totalUnread) {
        const badge = document.getElementById('gChatUnreadBadge');
        if (badge) {
            badge.textContent = String(totalUnread);
            badge.hidden = !(totalUnread > 0);
        }
        try {
            if (totalUnread > 0 && typeof navigator.setAppBadge === 'function') {
                navigator.setAppBadge(totalUnread).catch(() => {});
            } else if (typeof navigator.clearAppBadge === 'function') {
                navigator.clearAppBadge().catch(() => {});
            }
        } catch (_) {}
    }

    function renderRecentDatesStrip() {
        const strip = document.getElementById('gRecentDatesStrip');
        if (!strip) return;
        strip.innerHTML = '';
        recentDates.slice(0, 14).forEach((d) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'v-date-chip' + (d.date === selectedDate ? ' is-active' : '');
            const label = d.isToday
                ? `Today · ${formatFriendlyDate(d.date, false)}`
                : formatFriendlyDate(d.date, false);
            btn.innerHTML = `<span>${escapeHtml(label)}</span><span class="v-date-chip-count">${d.count}</span>`;
            btn.addEventListener('click', () => {
                selectedDate = d.date;
                loadGreeterDashboard(selectedDate);
            });
            strip.appendChild(btn);
        });
    }

    function buildVisitorCardElement(v, contextMode) {
        const card = document.createElement('article');
        card.className = 'v-visitor-card';

        const isTodaySelected = (selectedDate === serverToday);
        const isMarkedTargetDate = isTodaySelected ? !!v.visitedToday : !!v.visitedSelectedDate;
        const targetBtnLabel = isTodaySelected
            ? (v.visitedToday ? '✓ Visited Today' : '+ Mark Visited Today')
            : (v.visitedSelectedDate ? `✓ Visited ${formatFriendlyDate(selectedDate, false)}` : `+ Mark Visited ${formatFriendlyDate(selectedDate, false)}`);

        const familyBits = [];
        if (v.spousePartnerName) familyBits.push(`Spouse: ${v.spousePartnerName}`);
        if (v.childrenNamesAges) familyBits.push(`Family/Kids: ${v.childrenNamesAges}`);

        const contextBits = [];
        if (contextMode === 'date' && v.dateVisit) {
            contextBits.push(serviceSlotShort(v.dateVisit.serviceSlot));
            if (v.dateVisit.recordedByName) contextBits.push(`Logged by ${v.dateVisit.recordedByName}`);
        } else if (v.lastVisitDate) {
            contextBits.push(`Last visit: ${formatFriendlyDate(v.lastVisitDate)}`);
        }
        if (v.invitedBy) contextBits.push(`Invited by: ${v.invitedBy}`);
        if (v.seatingContext) contextBits.push(`📍 ${v.seatingContext}`);

        const interestChips = (v.interests || []).slice(0, 4).map((k) => (
            `<span class="v-mini-tag">${escapeHtml(interestLabel(k))}</span>`
        )).join('');

        let latestNoteHtml = '';
        if (v.latestNote) {
            latestNoteHtml = `
                <div class="v-card-latest-note">
                    <span class="v-note-who">${escapeHtml(v.latestNote.authorName || 'Greeter')}</span>
                    <span class="v-note-when">· ${escapeHtml(formatDateTime(v.latestNote.createdAt))}</span>
                    <p>${escapeHtml(v.latestNote.body)}</p>
                </div>
            `;
        }

        const displayTitle = v.preferredName
            ? `${v.firstName} “${v.preferredName}” ${v.lastName}`.trim()
            : v.fullName;

        card.innerHTML = `
            <div class="v-vcard-top">
                <div class="v-vcard-avatar">${escapeHtml(initialsOf(v.fullName))}</div>
                <div class="v-vcard-main">
                    <div class="v-vcard-title-row">
                        <h3 class="v-vcard-name">${escapeHtml(displayTitle)}</h3>
                        <span class="v-badge v-badge-type-${escapeHtml(v.guestType)}">${escapeHtml(guestTypeLabel(v.guestType))}</span>
                        <span class="v-badge v-badge-status-${escapeHtml(v.followUpStatus)}">${escapeHtml(followUpStatusLabel(v.followUpStatus))}</span>
                        <span class="v-badge v-badge-visits">${v.visitCount} ${v.visitCount === 1 ? 'visit' : 'visits'}</span>
                    </div>
                    ${familyBits.length ? `<p class="v-vcard-family">${escapeHtml(familyBits.join(' · '))}</p>` : ''}
                    ${contextBits.length ? `<p class="v-vcard-context">${escapeHtml(contextBits.join(' · '))}</p>` : ''}
                    ${interestChips ? `<div class="v-vcard-tags">${interestChips}</div>` : ''}
                </div>
                <div class="v-vcard-actions">
                    <button type="button" class="btn btn-sm ${isMarkedTargetDate ? 'v-btn-checked' : 'btn-outline'}" data-toggle-visit="1">
                        ${escapeHtml(targetBtnLabel)}
                    </button>
                    <button type="button" class="btn btn-primary btn-sm" data-open-profile="1">
                        Profile &amp; Notes ${v.noteCount > 0 ? `(${v.noteCount})` : ''}
                    </button>
                </div>
            </div>
            ${latestNoteHtml}
        `;

        card.querySelector('[data-open-profile]')?.addEventListener('click', () => {
            openVisitorProfile(v.id);
        });

        card.querySelector('[data-toggle-visit]')?.addEventListener('click', async (e) => {
            e.stopPropagation();
            const targetDate = contextMode === 'directory' ? serverToday : selectedDate;
            const currentlyMarked = (targetDate === serverToday) ? !!v.visitedToday : !!v.visitedSelectedDate;
            if (currentlyMarked && !confirm(`Remove ${v.fullName}'s visit mark for ${formatFriendlyDate(targetDate)}?`)) {
                return;
            }
            const slot = document.getElementById('gDefaultSlotSelect')?.value || defaultServiceSlot;
            const out = await apiPost('visitor_mark_visit', {
                visitor_id: v.id,
                visit_date: targetDate,
                visited: !currentlyMarked,
                service_slot: slot
            });
            if (out && out.ok) {
                showToast(!currentlyMarked
                    ? `Marked ${v.fullName} as visited on ${formatFriendlyDate(targetDate, false)}!`
                    : `Removed visit record for ${formatFriendlyDate(targetDate, false)}.`);
                loadGreeterDashboard(selectedDate);
            } else {
                showToast((out && out.error) || 'Could not update visit.', true);
            }
        });

        return card;
    }

    function renderDateVisitorsList() {
        const heading = document.getElementById('gActiveDateHeading');
        const sub = document.getElementById('gActiveDateSub');
        const lookupLbl = document.getElementById('gLookupDateLabel');
        const listEl = document.getElementById('gDateVisitorsList');
        if (!listEl) return;

        const isToday = (selectedDate === serverToday);
        const niceDate = formatFriendlyDate(selectedDate);
        if (heading) {
            heading.textContent = isToday ? `Today’s Visitors (${niceDate})` : `Visitors on ${niceDate}`;
        }
        if (lookupLbl) {
            lookupLbl.textContent = isToday ? 'today' : niceDate;
        }
        if (sub) {
            sub.textContent = `${dateVisitors.length} ${dateVisitors.length === 1 ? 'visitor household' : 'visitor households'} recorded`;
        }

        listEl.innerHTML = '';
        if (dateVisitors.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'v-empty-card';
            empty.innerHTML = `
                <h3>No visitors recorded for ${escapeHtml(isToday ? 'today' : niceDate)} yet</h3>
                <p>Use the search box above to mark an existing visitor as visiting ${escapeHtml(isToday ? 'today' : 'on this date')}, click <strong>+ Record New Visitor</strong>, or share the Connection Card QR/link with guests.</p>
            `;
            listEl.appendChild(empty);
            return;
        }

        dateVisitors.forEach((v) => {
            listEl.appendChild(buildVisitorCardElement(v, 'date'));
        });
    }

    function visitorMatchesQuery(v, q) {
        if (!q) return true;
        const hay = [
            v.fullName,
            v.preferredName,
            v.spousePartnerName,
            v.childrenNamesAges,
            v.email,
            v.phone,
            v.invitedBy,
            v.churchBackground,
            v.seatingContext,
            v.addressCity,
            v.assignedTo,
            v.latestNote ? v.latestNote.body : ''
        ].join(' ').toLowerCase();
        return hay.includes(q);
    }

    function renderQuickLookupResults() {
        const inp = document.getElementById('gQuickLookupInput');
        const clearBtn = document.getElementById('gQuickLookupClear');
        const box = document.getElementById('gQuickLookupResults');
        if (!inp || !box) return;

        const q = (inp.value || '').trim().toLowerCase();
        if (clearBtn) clearBtn.hidden = !q;
        if (!q) {
            box.hidden = true;
            box.innerHTML = '';
            return;
        }

        const matches = directoryVisitors.filter((v) => visitorMatchesQuery(v, q)).slice(0, 8);
        box.hidden = false;
        box.innerHTML = '';

        if (matches.length === 0) {
            const none = document.createElement('div');
            none.className = 'v-lookup-empty';
            none.innerHTML = `
                <span>No matching visitor found for “<strong>${escapeHtml(inp.value.trim())}</strong>”.</span>
                <button type="button" class="btn btn-primary btn-sm" id="gQuickCreateFromSearchBtn">+ Add as New Visitor</button>
            `;
            box.appendChild(none);
            none.querySelector('#gQuickCreateFromSearchBtn')?.addEventListener('click', () => {
                openAddVisitorModal(inp.value.trim());
            });
            return;
        }

        const isToday = (selectedDate === serverToday);
        const slot = document.getElementById('gDefaultSlotSelect')?.value || defaultServiceSlot;

        matches.forEach((v) => {
            const row = document.createElement('div');
            row.className = 'v-lookup-row';
            const alreadyHere = isToday ? !!v.visitedToday : !!v.visitedSelectedDate;
            const markLabel = alreadyHere
                ? (isToday ? '✓ Visited Today' : `✓ Marked ${formatFriendlyDate(selectedDate, false)}`)
                : (isToday ? '✓ Mark Visited Today' : `✓ Mark Visited ${formatFriendlyDate(selectedDate, false)}`);

            const subBits = [guestTypeLabel(v.guestType), `${v.visitCount} visits`];
            if (v.lastVisitDate) subBits.push(`Last: ${formatFriendlyDate(v.lastVisitDate, false)}`);
            if (v.spousePartnerName) subBits.push(`Spouse: ${v.spousePartnerName}`);
            if (v.childrenNamesAges) subBits.push(`Family: ${v.childrenNamesAges}`);

            row.innerHTML = `
                <div class="v-lookup-info">
                    <strong>${escapeHtml(v.fullName)}</strong>
                    <span>${escapeHtml(subBits.join(' · '))}</span>
                    ${v.latestNote ? `<small>Latest note (${escapeHtml(v.latestNote.authorName)}): ${escapeHtml(v.latestNote.body)}</small>` : ''}
                </div>
                <div class="v-lookup-btns">
                    <button type="button" class="btn btn-outline btn-sm" data-view-notes="1">
                        Notes (${v.noteCount})
                    </button>
                    <button type="button" class="btn btn-sm ${alreadyHere ? 'v-btn-checked' : 'btn-primary'}" data-checkin="1" ${alreadyHere ? 'disabled' : ''}>
                        ${escapeHtml(markLabel)}
                    </button>
                </div>
            `;

            row.querySelector('[data-view-notes]')?.addEventListener('click', () => {
                openVisitorProfile(v.id);
            });

            row.querySelector('[data-checkin]')?.addEventListener('click', async () => {
                const out = await apiPost('visitor_mark_visit', {
                    visitor_id: v.id,
                    visit_date: selectedDate,
                    visited: true,
                    service_slot: slot
                });
                if (out && out.ok) {
                    inp.value = '';
                    if (clearBtn) clearBtn.hidden = true;
                    box.hidden = true;
                    showToast(`Checked in ${v.fullName} for ${isToday ? 'today' : formatFriendlyDate(selectedDate, false)}!`);
                    loadGreeterDashboard(selectedDate);
                } else {
                    showToast((out && out.error) || 'Could not record visit.', true);
                }
            });

            box.appendChild(row);
        });
    }

    let activeDirGuestType = 'all';
    function renderDirectoryList() {
        const listEl = document.getElementById('gDirectoryVisitorsList');
        const metaEl = document.getElementById('gDirCountMeta');
        if (!listEl) return;

        const q = (document.getElementById('gDirSearchInput')?.value || '').trim().toLowerCase();
        const statusFilter = document.getElementById('gDirStatusFilter')?.value || 'all';
        const sortBy = document.getElementById('gDirSortSelect')?.value || 'last_visit';

        const filtered = directoryVisitors.filter((v) => {
            if (activeDirGuestType !== 'all' && v.guestType !== activeDirGuestType) return false;
            if (statusFilter !== 'all' && v.followUpStatus !== statusFilter) return false;
            return visitorMatchesQuery(v, q);
        });

        filtered.sort((a, b) => {
            if (sortBy === 'name_az') {
                return a.fullName.localeCompare(b.fullName);
            }
            if (sortBy === 'most_visits') {
                if (b.visitCount !== a.visitCount) return b.visitCount - a.visitCount;
                return (b.lastVisitDate || '').localeCompare(a.lastVisitDate || '');
            }
            if (sortBy === 'first_visit') {
                if ((b.firstVisitDate || '') !== (a.firstVisitDate || '')) {
                    return (b.firstVisitDate || '').localeCompare(a.firstVisitDate || '');
                }
                return b.id - a.id;
            }
            if ((b.lastVisitDate || '') !== (a.lastVisitDate || '')) {
                return (b.lastVisitDate || '').localeCompare(a.lastVisitDate || '');
            }
            return b.id - a.id;
        });

        if (metaEl) {
            metaEl.textContent = `Showing ${filtered.length} of ${directoryVisitors.length} visitors`;
        }

        listEl.innerHTML = '';
        if (filtered.length === 0) {
            listEl.innerHTML = '<div class="v-empty-card"><h3>No matching visitors</h3><p>Try adjusting your search or filter selections.</p></div>';
            return;
        }

        filtered.forEach((v) => {
            const clone = Object.assign({}, v, { visitedSelectedDate: v.visitedToday });
            listEl.appendChild(buildVisitorCardElement(clone, 'directory'));
        });
    }

    // =========================================================================
    // 4. ADD NEW VISITOR MODAL
    // =========================================================================
    function openAddVisitorModal(prefillName = '') {
        const modal = document.getElementById('addVisitorModal');
        const form = document.getElementById('greeterAddVisitorForm');
        const errEl = document.getElementById('gaFormError');
        if (!modal || !form) return;

        form.reset();
        form.querySelectorAll('[data-expand-section]').forEach((d) => { d.open = false; });
        refreshExpandSectionBadges(form);
        if (errEl) errEl.hidden = true;
        form.visit_date.value = selectedDate || serverToday;
        form.service_slot.value = document.getElementById('gDefaultSlotSelect')?.value || defaultServiceSlot;

        if (prefillName) {
            const parts = prefillName.trim().split(/\s+/);
            form.first_name.value = parts[0] || '';
            form.last_name.value = parts.slice(1).join(' ');
        }

        modal.hidden = false;
        setTimeout(() => form.first_name.focus(), 50);
    }

    function initAddVisitorModal() {
        const modal = document.getElementById('addVisitorModal');
        const form = document.getElementById('greeterAddVisitorForm');
        const errEl = document.getElementById('gaFormError');
        const submitBtn = document.getElementById('gaSubmitBtn');

        document.getElementById('gOpenAddVisitorBtn')?.addEventListener('click', () => openAddVisitorModal());
        document.getElementById('closeAddVisitorBtn')?.addEventListener('click', () => { if (modal) modal.hidden = true; });
        document.getElementById('cancelAddVisitorBtn')?.addEventListener('click', () => { if (modal) modal.hidden = true; });
        if (modal) {
            modal.addEventListener('click', (e) => { if (e.target === modal) modal.hidden = true; });
        }

        if (form) {
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                if (errEl) errEl.hidden = true;
                const firstName = (form.first_name.value || '').trim();
                if (!firstName) {
                    if (errEl) {
                        errEl.textContent = 'First name is required.';
                        errEl.hidden = false;
                    }
                    return;
                }
                if (submitBtn) submitBtn.disabled = true;
                try {
                    const out = await apiPost('visitor_create', {
                        first_name: firstName,
                        last_name: (form.last_name.value || '').trim(),
                        visit_date: form.visit_date.value || selectedDate,
                        service_slot: form.service_slot.value,
                        spouse_partner_name: (form.spouse_partner_name.value || '').trim(),
                        guest_type: form.guest_type.value,
                        children_names_ages: (form.children_names_ages.value || '').trim(),
                        phone: (form.phone.value || '').trim(),
                        email: (form.email.value || '').trim(),
                        invited_by: (form.invited_by.value || '').trim(),
                        seating_context: (form.seating_context.value || '').trim(),
                        initial_note: (form.initial_note.value || '').trim(),
                        initial_note_category: 'conversation'
                    });
                    if (out && out.ok && out.visitor) {
                        if (modal) modal.hidden = true;
                        selectedDate = form.visit_date.value || selectedDate;
                        showToast(`Added ${out.visitor.fullName}!`);
                        await loadGreeterDashboard(selectedDate);
                        openVisitorProfile(out.visitor.id, out);
                    } else if (errEl) {
                        errEl.textContent = (out && out.error) || 'Could not save visitor.';
                        errEl.hidden = false;
                    }
                } catch (_) {
                    if (errEl) {
                        errEl.textContent = 'Network error — please try again.';
                        errEl.hidden = false;
                    }
                } finally {
                    if (submitBtn) submitBtn.disabled = false;
                }
            });
        }
    }

    // =========================================================================
    // 5. VISITOR PROFILE & THREADED NOTES MODAL
    // =========================================================================
    async function openVisitorProfile(visitorId, preloadedDetail = null) {
        const modal = document.getElementById('visitorProfileModal');
        if (!modal) return;

        activeReplyNoteId = 0;
        activeEditNoteId = 0;
        profileDirty = false;

        let detail = preloadedDetail;
        if (!detail) {
            const res = await apiGet('visitor_detail', { id: visitorId });
            if (!res || !res.ok || !res.visitor) {
                showToast((res && res.error) || 'Could not load visitor profile.', true);
                return;
            }
            detail = res;
        }

        currentProfile = {
            visitor: detail.visitor,
            visits: detail.visits || [],
            notes: detail.notes || [],
            groupChat: detail.groupChat || null
        };

        populateVisitorProfileModal();
        modal.hidden = false;

        const url = new URL(window.location.href);
        url.searchParams.set('visitor', String(visitorId));
        window.history.replaceState(null, '', url.toString());
    }

    function closeVisitorProfile() {
        if (profileDirty && !confirm('You have unsaved profile field edits. Close without saving?')) {
            return;
        }
        profileDirty = false;
        currentProfile = null;
        const modal = document.getElementById('visitorProfileModal');
        if (modal) modal.hidden = true;

        const url = new URL(window.location.href);
        if (url.searchParams.has('visitor')) {
            url.searchParams.delete('visitor');
            window.history.replaceState(null, '', url.toString());
        }
    }

    function populateVisitorProfileModal() {
        if (!currentProfile || !currentProfile.visitor) return;
        const v = currentProfile.visitor;

        const nameEl = document.getElementById('vpHeaderName');
        const subEl = document.getElementById('vpHeaderSub');
        const typeBadge = document.getElementById('vpGuestTypeBadge');
        const visitsBadge = document.getElementById('vpVisitCountBadge');
        const datesMeta = document.getElementById('vpFirstLastMeta');
        const todayBtn = document.getElementById('vpVisitedTodayBtn');
        const delBtn = document.getElementById('vpDeleteVisitorBtn');

        const title = v.preferredName
            ? `${v.firstName} “${v.preferredName}” ${v.lastName}`.trim()
            : v.fullName;
        if (nameEl) nameEl.textContent = title;

        const subParts = [];
        if (v.spousePartnerName) subParts.push(`Spouse/Partner: ${v.spousePartnerName}`);
        if (v.childrenNamesAges) subParts.push(`Household/Kids: ${v.childrenNamesAges}`);
        if (v.seatingContext) subParts.push(`📍 ${v.seatingContext}`);
        if (subEl) {
            subEl.textContent = subParts.join(' · ');
            subEl.hidden = subParts.length === 0;
        }

        if (typeBadge) {
            typeBadge.textContent = guestTypeLabel(v.guestType);
            typeBadge.className = `v-badge v-badge-type-${v.guestType}`;
        }
        if (visitsBadge) {
            visitsBadge.textContent = `${v.visitCount} ${v.visitCount === 1 ? 'Visit' : 'Visits'}`;
        }
        if (datesMeta) {
            const parts = [];
            if (v.firstVisitDate) parts.push(`First: ${formatFriendlyDate(v.firstVisitDate)}`);
            if (v.lastVisitDate && v.lastVisitDate !== v.firstVisitDate) {
                parts.push(`Last: ${formatFriendlyDate(v.lastVisitDate)}`);
            }
            datesMeta.textContent = parts.join(' · ');
        }

        if (todayBtn) {
            todayBtn.textContent = v.visitedToday ? '✓ Visited Today' : '+ Mark Visited Today';
            todayBtn.classList.toggle('v-btn-checked', !!v.visitedToday);
            todayBtn.classList.toggle('btn-outline', !v.visitedToday);
        }

        const grpBtn = document.getElementById('vpGroupChatBtn');
        if (grpBtn) {
            grpBtn.innerHTML = currentProfile.groupChat
                ? '&#128101; Open Group Chat'
                : '&#128101; Group Chat w/ Visitor';
        }

        const contactStrip = document.getElementById('vpQuickContactStrip');
        if (contactStrip) {
            const actions = [];
            if (v.phone) {
                const digits = v.phone.replace(/[^\d+]/g, '');
                actions.push(`<a class="btn btn-outline btn-sm" href="tel:${escapeHtml(digits)}">&#128222; Call ${escapeHtml(v.phone)}</a>`);
                actions.push(`<a class="btn btn-outline btn-sm" href="sms:${escapeHtml(digits)}">&#128172; Text</a>`);
            }
            if (v.email) {
                actions.push(`<a class="btn btn-outline btn-sm" href="mailto:${escapeHtml(v.email)}">&#9993; ${escapeHtml(v.email)}</a>`);
            }
            contactStrip.innerHTML = actions.join('');
            contactStrip.hidden = actions.length === 0;
        }

        const form = document.getElementById('vpEditProfileForm');
        if (form) {
            form.follow_up_status.value = v.followUpStatus || 'new';
            form.guest_type.value = v.guestType || 'first_time';
            form.assigned_to.value = v.assignedTo || '';
            form.invited_by.value = v.invitedBy || '';
            form.seating_context.value = v.seatingContext || '';
            form.hospitality_notes.value = v.hospitalityNotes || '';
            form.first_name.value = v.firstName || '';
            form.last_name.value = v.lastName || '';
            form.preferred_name.value = v.preferredName || '';
            form.age_stage.value = v.ageStage || '';
            form.spouse_partner_name.value = v.spousePartnerName || '';
            form.children_names_ages.value = v.childrenNamesAges || '';
            form.church_background.value = v.churchBackground || '';
            form.phone.value = v.phone || '';
            form.email.value = v.email || '';
            form.preferred_contact.value = v.preferredContact || '';
            form.address_street.value = v.addressStreet || '';
            form.address_city.value = v.addressCity || '';
            form.address_state.value = v.addressState || '';
            form.address_zip.value = v.addressZip || '';
            form.prayer_requests.value = v.prayerRequests || '';

            const interestSet = new Set(v.interests || []);
            form.querySelectorAll('input[name="vp_interests"]').forEach((cb) => {
                cb.checked = interestSet.has(cb.value);
            });
        }

        const statusTxt = document.getElementById('vpSaveStatusText');
        if (statusTxt) statusTxt.textContent = 'Record or update any details you learn.';
        profileDirty = false;

        if (delBtn) {
            const canDelete = !!(authUser && (authUser.isAdmin || (v.createdByUserId && v.createdByUserId === authUser.id)));
            delBtn.hidden = !canDelete;
        }

        const logDateInp = document.getElementById('vpLogVisitDate');
        if (logDateInp && !logDateInp.value) logDateInp.value = selectedDate || serverToday;

        populateAuthorFilterOptions();
        renderThreadedNotes();
        renderVisitDatesHistory();
    }

    function populateAuthorFilterOptions() {
        const sel = document.getElementById('vpFilterAuthor');
        if (!sel || !currentProfile) return;
        const prev = sel.value || 'all';
        const authors = new Map();
        (currentProfile.notes || []).forEach((n) => {
            const key = n.authorName || 'Greeter';
            authors.set(key, (authors.get(key) || 0) + 1);
        });
        sel.innerHTML = '<option value="all">Who: All Authors</option>';
        Array.from(authors.keys()).sort().forEach((name) => {
            const opt = document.createElement('option');
            opt.value = name;
            opt.textContent = `${name} (${authors.get(name)})`;
            sel.appendChild(opt);
        });
        if (Array.from(sel.options).some((o) => o.value === prev)) {
            sel.value = prev;
        }
    }

    function renderThreadedNotes() {
        const treeEl = document.getElementById('vpNotesTree');
        if (!treeEl || !currentProfile) return;

        const notes = currentProfile.notes || [];
        const filterAuthor = document.getElementById('vpFilterAuthor')?.value || 'all';
        const filterCat = document.getElementById('vpFilterCategory')?.value || 'all';
        const sortOrder = document.getElementById('vpSortNotes')?.value || 'newest';

        if (notes.length === 0) {
            treeEl.innerHTML = `
                <div class="v-notes-empty">
                    No notes recorded yet for ${escapeHtml(currentProfile.visitor.fullName)}. Add the first note above!
                </div>
            `;
            return;
        }

        const byId = new Map();
        notes.forEach((n) => byId.set(n.id, Object.assign({}, n, { replies: [] })));

        const roots = [];
        byId.forEach((node) => {
            if (node.parentNoteId > 0 && byId.has(node.parentNoteId)) {
                byId.get(node.parentNoteId).replies.push(node);
            } else {
                roots.push(node);
            }
        });

        function sortReplies(node) {
            node.replies.sort((a, b) => a.id - b.id);
            node.replies.forEach(sortReplies);
        }
        roots.forEach(sortReplies);

        function threadLastId(node) {
            let maxId = node.id;
            node.replies.forEach((r) => {
                const subMax = threadLastId(r);
                if (subMax > maxId) maxId = subMax;
            });
            return maxId;
        }

        function threadMatchesFilters(node) {
            const authorMatch = (filterAuthor === 'all' || node.authorName === filterAuthor);
            const catMatch = (filterCat === 'all' || node.category === filterCat);
            if (authorMatch && catMatch) return true;
            return node.replies.some(threadMatchesFilters);
        }

        const visibleRoots = roots.filter(threadMatchesFilters);
        visibleRoots.sort((a, b) => {
            return sortOrder === 'oldest'
                ? (a.id - b.id)
                : (threadLastId(b) - threadLastId(a));
        });

        treeEl.innerHTML = '';
        if (visibleRoots.length === 0) {
            treeEl.innerHTML = '<div class="v-notes-empty">No notes match the selected Who / Topic filter.</div>';
            return;
        }

        function renderNoteNode(node, depth) {
            const wrap = document.createElement('div');
            wrap.className = 'v-note-thread-node' + (depth > 0 ? ' is-reply' : '');
            if (depth > 0) {
                wrap.style.setProperty('--thread-depth', String(Math.min(depth, 3)));
            }

            const isSystemCard = (node.authorId === 0);
            const isEditing = (activeEditNoteId === node.id);
            const isReplying = (activeReplyNoteId === node.id);
            const editedHint = (node.updatedAt && node.updatedAt !== node.createdAt) ? ' · edited' : '';

            const card = document.createElement('article');
            card.className = 'v-note-card' + (isSystemCard ? ' is-guest-card-note' : '');
            card.innerHTML = `
                <div class="v-note-head">
                    <div class="v-note-author-block">
                        <span class="v-note-avatar">${escapeHtml(isSystemCard ? '📋' : initialsOf(node.authorName))}</span>
                        <div>
                            <strong class="v-note-author">${escapeHtml(node.authorName || 'Greeter')}</strong>
                            <span class="v-note-time">${escapeHtml(formatDateTime(node.createdAt))}${editedHint}</span>
                        </div>
                    </div>
                    <span class="v-note-cat v-note-cat-${escapeHtml(node.category)}">${escapeHtml(noteCategoryLabel(node.category))}</span>
                </div>
                <div class="v-note-body-area"></div>
                <div class="v-note-actions">
                    <button type="button" class="v-note-action-btn" data-reply-note="1">&#8617; Reply</button>
                    ${node.canEdit ? '<button type="button" class="v-note-action-btn" data-edit-note="1">Edit</button>' : ''}
                    ${node.canDelete ? '<button type="button" class="v-note-action-btn is-danger" data-del-note="1">Delete</button>' : ''}
                </div>
                <div class="v-note-inline-reply" hidden></div>
            `;

            const bodyArea = card.querySelector('.v-note-body-area');
            if (isEditing) {
                bodyArea.innerHTML = `
                    <form class="v-inline-edit-form">
                        <textarea rows="3" maxlength="2000" required></textarea>
                        <div class="v-inline-btns">
                            <button type="submit" class="btn btn-primary btn-sm">Save</button>
                            <button type="button" class="btn btn-outline btn-sm" data-cancel-edit="1">Cancel</button>
                        </div>
                    </form>
                `;
                const ta = bodyArea.querySelector('textarea');
                ta.value = node.body;
                bodyArea.querySelector('[data-cancel-edit]')?.addEventListener('click', () => {
                    activeEditNoteId = 0;
                    renderThreadedNotes();
                });
                bodyArea.querySelector('form')?.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    const updatedBody = (ta.value || '').trim();
                    if (!updatedBody) return;
                    const out = await apiPost('visitor_note_edit', { note_id: node.id, body: updatedBody });
                    if (out && out.ok) {
                        activeEditNoteId = 0;
                        currentProfile.notes = out.notes || currentProfile.notes;
                        currentProfile.visitor = out.visitor || currentProfile.visitor;
                        renderThreadedNotes();
                        loadGreeterDashboard(selectedDate);
                        showToast('Note updated.');
                    } else {
                        showToast((out && out.error) || 'Could not update note.', true);
                    }
                });
            } else {
                const p = document.createElement('p');
                p.className = 'v-note-body';
                p.textContent = node.body;
                bodyArea.appendChild(p);
            }

            const replyContainer = card.querySelector('.v-note-inline-reply');
            if (isReplying && replyContainer) {
                replyContainer.hidden = false;
                replyContainer.innerHTML = `
                    <form class="v-inline-reply-form">
                        <textarea rows="2" maxlength="2000" required placeholder="Reply to ${escapeHtml(node.authorName)}..."></textarea>
                        <div class="v-inline-btns">
                            <button type="submit" class="btn btn-primary btn-sm">Post Reply</button>
                            <button type="button" class="btn btn-outline btn-sm" data-cancel-reply="1">Cancel</button>
                        </div>
                    </form>
                `;
                const rta = replyContainer.querySelector('textarea');
                setTimeout(() => rta?.focus(), 40);
                replyContainer.querySelector('[data-cancel-reply]')?.addEventListener('click', () => {
                    activeReplyNoteId = 0;
                    renderThreadedNotes();
                });
                replyContainer.querySelector('form')?.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    const replyBody = (rta.value || '').trim();
                    if (!replyBody) return;
                    const out = await apiPost('visitor_note_add', {
                        visitor_id: currentProfile.visitor.id,
                        parent_note_id: node.id,
                        category: node.category,
                        visit_date: selectedDate || serverToday,
                        body: replyBody
                    });
                    if (out && out.ok) {
                        activeReplyNoteId = 0;
                        currentProfile.notes = out.notes || [];
                        currentProfile.visitor = out.visitor || currentProfile.visitor;
                        populateAuthorFilterOptions();
                        renderThreadedNotes();
                        loadGreeterDashboard(selectedDate);
                        showToast('Threaded reply posted.');
                    } else {
                        showToast((out && out.error) || 'Could not post reply.', true);
                    }
                });
            }

            card.querySelector('[data-reply-note]')?.addEventListener('click', () => {
                activeEditNoteId = 0;
                activeReplyNoteId = (activeReplyNoteId === node.id) ? 0 : node.id;
                renderThreadedNotes();
            });

            card.querySelector('[data-edit-note]')?.addEventListener('click', () => {
                activeReplyNoteId = 0;
                activeEditNoteId = (activeEditNoteId === node.id) ? 0 : node.id;
                renderThreadedNotes();
            });

            card.querySelector('[data-del-note]')?.addEventListener('click', async () => {
                if (!confirm('Delete this note?')) return;
                const out = await apiPost('visitor_note_delete', { note_id: node.id });
                if (out && out.ok) {
                    currentProfile.notes = out.notes || [];
                    currentProfile.visitor = out.visitor || currentProfile.visitor;
                    populateAuthorFilterOptions();
                    renderThreadedNotes();
                    loadGreeterDashboard(selectedDate);
                    showToast('Note deleted.');
                } else {
                    showToast((out && out.error) || 'Could not delete note.', true);
                }
            });

            wrap.appendChild(card);

            if (node.replies && node.replies.length > 0) {
                const repliesWrap = document.createElement('div');
                repliesWrap.className = 'v-note-replies';
                node.replies.forEach((child) => {
                    repliesWrap.appendChild(renderNoteNode(child, depth + 1));
                });
                wrap.appendChild(repliesWrap);
            }

            return wrap;
        }

        visibleRoots.forEach((root) => {
            treeEl.appendChild(renderNoteNode(root, 0));
        });
    }

    function renderVisitDatesHistory() {
        const listEl = document.getElementById('vpVisitsList');
        if (!listEl || !currentProfile) return;
        const visits = currentProfile.visits || [];
        listEl.innerHTML = '';

        if (visits.length === 0) {
            listEl.innerHTML = '<p style="font-size:0.88rem; color:var(--ink-faint); margin:0;">No visit dates logged yet.</p>';
            return;
        }

        visits.forEach((vis) => {
            const pill = document.createElement('div');
            pill.className = 'v-visit-history-row';
            const isToday = (vis.visitDate === serverToday);
            pill.innerHTML = `
                <div>
                    <strong>${escapeHtml(formatFriendlyDate(vis.visitDate))}${isToday ? ' (Today)' : ''}</strong>
                    <span> · ${escapeHtml(vis.serviceLabel || serviceSlotShort(vis.serviceSlot))}</span>
                    ${vis.recordedByName ? `<small> · by ${escapeHtml(vis.recordedByName)}</small>` : ''}
                </div>
                <button type="button" class="v-visit-remove-btn" title="Remove this visit date" aria-label="Remove visit date">&times;</button>
            `;
            pill.querySelector('.v-visit-remove-btn')?.addEventListener('click', async () => {
                if (!confirm(`Remove visit date ${formatFriendlyDate(vis.visitDate)}?`)) return;
                const out = await apiPost('visitor_mark_visit', {
                    visitor_id: currentProfile.visitor.id,
                    visit_date: vis.visitDate,
                    visited: false
                });
                if (out && out.ok) {
                    currentProfile.visitor = out.visitor;
                    currentProfile.visits = out.visits || [];
                    populateVisitorProfileModal();
                    loadGreeterDashboard(selectedDate);
                    showToast('Visit date removed.');
                }
            });
            listEl.appendChild(pill);
        });
    }

    function initVisitorProfileModal() {
        const modal = document.getElementById('visitorProfileModal');
        document.getElementById('vpCloseBtn')?.addEventListener('click', closeVisitorProfile);
        if (modal) {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) closeVisitorProfile();
            });
        }

        document.getElementById('vpVisitedTodayBtn')?.addEventListener('click', async () => {
            if (!currentProfile || !currentProfile.visitor) return;
            const v = currentProfile.visitor;
            const nextVisited = !v.visitedToday;
            if (!nextVisited && !confirm(`Unmark ${v.fullName} as visited today?`)) return;
            const slot = document.getElementById('gDefaultSlotSelect')?.value || defaultServiceSlot;
            const out = await apiPost('visitor_mark_visit', {
                visitor_id: v.id,
                visit_date: serverToday,
                visited: nextVisited,
                service_slot: slot
            });
            if (out && out.ok) {
                currentProfile.visitor = out.visitor;
                currentProfile.visits = out.visits || [];
                populateVisitorProfileModal();
                loadGreeterDashboard(selectedDate);
                showToast(nextVisited ? `Marked ${v.fullName} as visited today!` : 'Removed today’s visit mark.');
            }
        });

        document.getElementById('vpGroupChatBtn')?.addEventListener('click', async () => {
            if (!currentProfile || !currentProfile.visitor) return;
            const v = currentProfile.visitor;
            const btn = document.getElementById('vpGroupChatBtn');
            if (btn) btn.disabled = true;
            try {
                const out = await apiPost('visitor_group_chat_create', { visitor_id: v.id });
                if (out && out.ok && out.groupChat) {
                    currentProfile.groupChat = out.groupChat;
                    showToast(out.created
                        ? `Created group chat with ${v.fullName} & entire Greeter team!`
                        : `Opened group chat with ${v.fullName}.`);
                    closeVisitorProfile();
                    await loadMessaging();
                    openConversationThread(out.groupChat.threadId, out.groupChat.title);
                    switchGreeterTab('chat');
                } else {
                    showToast((out && out.error) || 'Could not create group chat.', true);
                }
            } finally {
                if (btn) btn.disabled = false;
            }
        });

        document.getElementById('vpShareToChatBtn')?.addEventListener('click', () => {
            if (!currentProfile || !currentProfile.visitor) return;
            const v = currentProfile.visitor;
            const seatBit = v.seatingContext ? ` (${v.seatingContext})` : '';
            const famBit = v.spousePartnerName ? ` & ${v.spousePartnerName}` : '';
            const prefill = `👋 Heads up: ${v.fullName}${famBit}${seatBit} is visiting — `;
            closeVisitorProfile();
            openConversationThread(GREETERS_CHAT_ID, 'Greeters Team Chat');
            switchGreeterTab('chat');
            const chatInp = document.getElementById('gChatInput');
            if (chatInp) {
                chatInp.value = prefill;
                chatInp.focus();
                chatInp.setSelectionRange(prefill.length, prefill.length);
            }
        });

        document.getElementById('vpNewNoteForm')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (!currentProfile || !currentProfile.visitor) return;
            const bodyEl = document.getElementById('vpNewNoteBody');
            const catEl = document.getElementById('vpNewNoteCategory');
            const btn = document.getElementById('vpAddNoteBtn');
            const body = (bodyEl?.value || '').trim();
            if (!body) return;

            if (btn) btn.disabled = true;
            try {
                const out = await apiPost('visitor_note_add', {
                    visitor_id: currentProfile.visitor.id,
                    parent_note_id: 0,
                    category: catEl?.value || 'general',
                    visit_date: selectedDate || serverToday,
                    body
                });
                if (out && out.ok) {
                    if (bodyEl) bodyEl.value = '';
                    currentProfile.notes = out.notes || [];
                    currentProfile.visitor = out.visitor || currentProfile.visitor;
                    populateAuthorFilterOptions();
                    renderThreadedNotes();
                    loadGreeterDashboard(selectedDate);
                    showToast('Note added.');
                } else {
                    showToast((out && out.error) || 'Could not save note.', true);
                }
            } finally {
                if (btn) btn.disabled = false;
            }
        });

        ['vpFilterAuthor', 'vpFilterCategory', 'vpSortNotes'].forEach((id) => {
            document.getElementById(id)?.addEventListener('change', renderThreadedNotes);
        });

        document.getElementById('vpLogPastVisitForm')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (!currentProfile || !currentProfile.visitor) return;
            const dVal = document.getElementById('vpLogVisitDate')?.value;
            const sVal = document.getElementById('vpLogVisitSlot')?.value || 'sun_am';
            if (!dVal) return;
            const out = await apiPost('visitor_mark_visit', {
                visitor_id: currentProfile.visitor.id,
                visit_date: dVal,
                visited: true,
                service_slot: sVal
            });
            if (out && out.ok) {
                currentProfile.visitor = out.visitor;
                currentProfile.visits = out.visits || [];
                populateVisitorProfileModal();
                loadGreeterDashboard(selectedDate);
                showToast(`Logged visit on ${formatFriendlyDate(dVal, false)}.`);
            }
        });

        const profileForm = document.getElementById('vpEditProfileForm');
        if (profileForm) {
            profileForm.addEventListener('input', () => {
                profileDirty = true;
                const statusTxt = document.getElementById('vpSaveStatusText');
                if (statusTxt) statusTxt.textContent = 'Unsaved changes — click Save Details.';
            });

            profileForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                if (!currentProfile || !currentProfile.visitor) return;
                const interests = Array.from(profileForm.querySelectorAll('input[name="vp_interests"]:checked')).map((c) => c.value);
                const payload = {
                    visitor_id: currentProfile.visitor.id,
                    follow_up_status: profileForm.follow_up_status.value,
                    guest_type: profileForm.guest_type.value,
                    assigned_to: (profileForm.assigned_to.value || '').trim(),
                    invited_by: (profileForm.invited_by.value || '').trim(),
                    seating_context: (profileForm.seating_context.value || '').trim(),
                    hospitality_notes: (profileForm.hospitality_notes.value || '').trim(),
                    first_name: (profileForm.first_name.value || '').trim(),
                    last_name: (profileForm.last_name.value || '').trim(),
                    preferred_name: (profileForm.preferred_name.value || '').trim(),
                    age_stage: profileForm.age_stage.value,
                    spouse_partner_name: (profileForm.spouse_partner_name.value || '').trim(),
                    children_names_ages: (profileForm.children_names_ages.value || '').trim(),
                    church_background: (profileForm.church_background.value || '').trim(),
                    phone: (profileForm.phone.value || '').trim(),
                    email: (profileForm.email.value || '').trim(),
                    preferred_contact: profileForm.preferred_contact.value,
                    address_street: (profileForm.address_street.value || '').trim(),
                    address_city: (profileForm.address_city.value || '').trim(),
                    address_state: (profileForm.address_state.value || '').trim(),
                    address_zip: (profileForm.address_zip.value || '').trim(),
                    interests,
                    prayer_requests: (profileForm.prayer_requests.value || '').trim()
                };

                const btnTop = document.getElementById('vpSaveProfileBtn');
                const btnBot = document.getElementById('vpSaveProfileBottomBtn');
                if (btnTop) btnTop.disabled = true;
                if (btnBot) btnBot.disabled = true;
                try {
                    const out = await apiPost('visitor_update', payload);
                    if (out && out.ok && out.visitor) {
                        profileDirty = false;
                        currentProfile.visitor = out.visitor;
                        currentProfile.visits = out.visits || currentProfile.visits;
                        currentProfile.notes = out.notes || currentProfile.notes;
                        populateVisitorProfileModal();
                        const statusTxt = document.getElementById('vpSaveStatusText');
                        if (statusTxt) statusTxt.textContent = '✓ All profile changes saved.';
                        loadGreeterDashboard(selectedDate);
                        showToast('Visitor profile updated.');
                    } else {
                        showToast((out && out.error) || 'Could not update profile.', true);
                    }
                } finally {
                    if (btnTop) btnTop.disabled = false;
                    if (btnBot) btnBot.disabled = false;
                }
            });
        }

        document.getElementById('vpDeleteVisitorBtn')?.addEventListener('click', async () => {
            if (!currentProfile || !currentProfile.visitor) return;
            const v = currentProfile.visitor;
            if (!confirm(`Permanently delete ${v.fullName} and all their visit history and notes?`)) return;
            const out = await apiPost('visitor_delete', { visitor_id: v.id });
            if (out && out.ok) {
                profileDirty = false;
                closeVisitorProfile();
                loadGreeterDashboard(selectedDate);
                showToast(`Deleted ${v.fullName}.`);
            } else {
                showToast((out && out.error) || 'Could not delete visitor.', true);
            }
        });
    }

    // =========================================================================
    // 6. INTEGRATED MESSAGING APP (SHARES EXISTING /study/api.php MESSAGING)
    // =========================================================================
    function formatUserPickerLabel(u) {
        if (u.id === GREETERS_CHAT_ID) return 'Greeters Team Chat (@greeters)';
        const badge = u.isGreeter ? ' · Greeter' : '';
        return `${u.name} (@${u.username}${badge})`;
    }

    function resolveUserFromPicker(text) {
        const val = String(text || '').trim().toLowerCase();
        if (!val) return null;
        for (const u of msgUsersCache) {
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

    function buildMessagingThreads() {
        const map = new Map();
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

        // Always pin Greeters Team Chat #1 for Greeters & Admins
        ensure(GREETERS_CHAT_ID, 'Greeters Team Chat');

        // Include all Visitor + Greeters Group Chats
        msgGroupThreads.forEach((gt) => {
            ensure(gt.threadId, gt.title);
        });

        msgInboxCache.forEach((m) => {
            const t = ensure(m.senderId, m.senderName);
            t.messages.push({
                id: m.id,
                mine: false,
                authorId: m.authorId !== undefined ? m.authorId : m.senderId,
                authorName: m.authorName || m.senderName || 'Greeter',
                subject: m.subject || '',
                body: m.body || '',
                isRead: !!m.isRead,
                createdAt: m.createdAt || ''
            });
            if (!m.isRead) t.unread++;
            if (m.id > t.lastId) t.lastId = m.id;
        });

        msgSentCache.forEach((m) => {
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

        // Also ensure currently open newly started DM thread exists even before 1st message
        if (activePartnerId !== null && !map.has(activePartnerId)) {
            ensure(activePartnerId, activePartnerName);
        }

        const threads = Array.from(map.values());
        threads.forEach((t) => {
            t.messages.sort((a, b) => a.id - b.id);
            t.state = msgThreadStates[String(t.partnerId)] || 'active';
        });
        threads.sort((a, b) => {
            if (a.partnerId === GREETERS_CHAT_ID && b.partnerId !== GREETERS_CHAT_ID) return -1;
            if (b.partnerId === GREETERS_CHAT_ID && a.partnerId !== GREETERS_CHAT_ID) return 1;
            return b.lastId - a.lastId;
        });
        return threads;
    }

    function ingestMessagesPayload(res) {
        if (!res || !res.ok) return;
        msgUsersCache = Array.isArray(res.users) ? res.users : [];
        msgInboxCache = Array.isArray(res.messages) ? res.messages : [];
        msgSentCache = Array.isArray(res.sentMessages) ? res.sentMessages : [];
        msgTypingIds = Array.isArray(res.typingIds) ? res.typingIds : [];
        msgGreeterTypingNames = Array.isArray(res.greeterTypingNames) ? res.greeterTypingNames : [];
        msgThreadStates = (res.threadStates && typeof res.threadStates === 'object') ? res.threadStates : {};
        msgGroupThreads = Array.isArray(res.groupThreads) ? res.groupThreads : [];
        msgGroupTypingNames = (res.groupTypingNames && typeof res.groupTypingNames === 'object') ? res.groupTypingNames : {};

        populateRecipientDatalist();
        renderMessagingApp();
    }

    async function loadMessaging() {
        if (!authUser || !(authUser.isGreeter || authUser.isAdmin)) return;
        if (window.WoodsonAuthChat && typeof window.WoodsonAuthChat.refreshMessages === 'function') {
            await window.WoodsonAuthChat.refreshMessages();
            return;
        }
        try {
            const res = await apiGet('messages_list', { surface: 'greeters' });
            ingestMessagesPayload(res);
        } catch (_) {}
    }

    function populateRecipientDatalist() {
        const dl = document.getElementById('vMsgUsersDatalist');
        if (!dl) return;
        const sorted = msgUsersCache.slice().sort((a, b) => {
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

    function openConversationThread(partnerId, partnerName) {
        activePartnerId = partnerId;
        activePartnerName = partnerId === GREETERS_CHAT_ID ? 'Greeters Team Chat' : (partnerName || 'Conversation');
        lastChatStreamSig = '';
        lastThreadListSig = '';
        const app = document.getElementById('vMsgApp');
        if (app) app.setAttribute('data-mobile-pane', 'thread');
        renderMessagingApp();
    }

    function renderMessagingApp() {
        const threads = buildMessagingThreads();
        const isChatVisible = (activeMode === 'greeter' && activeGreeterTab === 'chat' && !document.hidden);
        const appEl = document.getElementById('vMsgApp');
        const mobileInThread = !appEl || appEl.getAttribute('data-mobile-pane') !== 'list';

        // Mark unread messages in the actively viewed thread as read immediately
        let activeThread = threads.find((t) => t.partnerId === activePartnerId) || threads[0];
        if (activeThread) {
            activePartnerId = activeThread.partnerId;
            activePartnerName = activeThread.partnerName;
        }

        if (isChatVisible && mobileInThread && activeThread) {
            activeThread.messages.forEach((m) => {
                if (!m.mine && !m.isRead) {
                    m.isRead = true;
                    activeThread.unread = Math.max(0, activeThread.unread - 1);
                    apiPost('message_mark_read', { message_id: m.id }).catch(() => {});
                }
            });
        }

        const totalUnread = threads.reduce((sum, t) => sum + (t.state === 'archived' ? 0 : t.unread), 0);
        updateMessagingUnreadBadge(totalUnread);

        const archCountEl = document.getElementById('vMsgArchivedCount');
        if (archCountEl) {
            const visibleArch = threads.filter((t) => t.state === 'archived' && t.messages.length > 0).length;
            archCountEl.textContent = `(${visibleArch})`;
            archCountEl.hidden = !(visibleArch > 0);
        }
        document.getElementById('vMsgShowActiveBtn')?.classList.toggle('is-active', !msgShowArchived);
        document.getElementById('vMsgShowArchivedBtn')?.classList.toggle('is-active', msgShowArchived);

        const archBtn = document.getElementById('vMsgArchiveBtn');
        if (archBtn && activeThread) {
            const isArch = activeThread.state === 'archived';
            archBtn.title = isArch ? 'Unarchive conversation' : 'Archive conversation';
            archBtn.innerHTML = isArch ? '&#128229;' : '&#128451;&#65039;';
        }

        const otherUnread = threads.reduce((sum, t) => sum + (t.partnerId === activePartnerId || t.state === 'archived' ? 0 : t.unread), 0);
        const mobileBackUnread = document.getElementById('vMsgMobileBackUnread');
        if (mobileBackUnread) {
            mobileBackUnread.textContent = String(otherUnread);
            mobileBackUnread.hidden = !(otherUnread > 0);
        }

        // Render Left Thread List
        const threadListEl = document.getElementById('vMsgThreadList');
        if (threadListEl) {
            const visibleThreads = threads.filter((t) => {
                if (msgShowArchived) return t.state === 'archived' && t.messages.length > 0;
                if (t.state === 'archived') return false;
                if (t.state === 'deleted' && t.messages.length === 0 && t.partnerId !== GREETERS_CHAT_ID) return false;
                if (t.partnerId !== GREETERS_CHAT_ID && t.messages.length === 0) return false;
                return true;
            });
            const listSig = `${msgShowArchived ? 'A' : 'I'}:` + visibleThreads.map((t) => `${t.partnerId}:${t.lastId}:${t.unread}:${t.partnerId === activePartnerId ? 1 : 0}`).join('|');
            if (listSig !== lastThreadListSig) {
                lastThreadListSig = listSig;
                threadListEl.innerHTML = '';
                if (visibleThreads.length === 0) {
                    threadListEl.innerHTML = `<div class="w-chat-empty"><strong>${msgShowArchived ? 'No archived conversations' : 'No active conversations'}</strong><span>${msgShowArchived ? 'Archived threads appear here.' : 'Click + New to start a chat.'}</span></div>`;
                }
                visibleThreads.forEach((t) => {
                    const isGroup = (t.partnerId === GREETERS_CHAT_ID || t.partnerId <= -1001);
                    const isVisitorGroup = (t.partnerId <= -1001);
                    const isActive = (t.partnerId === activePartnerId);
                    const last = t.messages[t.messages.length - 1];
                    let preview = isVisitorGroup ? 'Group chat with visitor & greeting team' : (isGroup ? 'Team chat & live Connection Card alerts' : 'Start a conversation');
                    if (last) {
                        const cleanBody = String(last.body || '').replace(/\s*\[visitor:#\d+\]\s*$/, '');
                        const who = last.mine ? 'You: ' : (isGroup && last.authorName ? `${last.authorName}: ` : '');
                        preview = who + cleanBody;
                    }
                    const timeStr = last ? formatShortTime(last.createdAt) : '';

                    const item = document.createElement('button');
                    item.type = 'button';
                    item.className = 'v-msg-thread-item'
                        + (isActive ? ' is-active' : '')
                        + (t.unread > 0 ? ' is-unread' : '')
                        + (isGroup ? ' is-pinned-group' : '');

                    item.innerHTML = `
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
                    item.addEventListener('click', () => {
                        openConversationThread(t.partnerId, t.partnerName);
                    });
                    threadListEl.appendChild(item);
                });
            }
        }

        // Render Right Active Chat Header
        const isGroupChat = (activePartnerId === GREETERS_CHAT_ID || activePartnerId <= -1001);
        const isVisitorGroup = (activePartnerId <= -1001);
        const isSystemAnnouncements = (activePartnerId === 0);
        const avatarEl = document.getElementById('vMsgActiveAvatar');
        const titleEl = document.getElementById('vMsgActiveTitle');
        const subEl = document.getElementById('vMsgActiveSub');
        const rosterEl = document.getElementById('gChatRosterPills');
        const composerForm = document.getElementById('gChatSendForm');
        const chatInp = document.getElementById('gChatInput');

        if (avatarEl) {
            avatarEl.innerHTML = isVisitorGroup ? '&#128101;' : (isGroupChat ? '&#128075;' : escapeHtml(initialsOf(activePartnerName)));
            avatarEl.classList.toggle('is-group', isGroupChat);
        }
        if (titleEl) titleEl.textContent = activePartnerName;
        if (subEl) {
            if (isVisitorGroup) {
                subEl.textContent = 'Shared group chat: Visitor + Entire Greeting Team';
            } else if (isGroupChat) {
                subEl.textContent = `${greetersRoster.length || 'All'} Greeters & Admins · Live Push Channel`;
            } else if (isSystemAnnouncements) {
                subEl.textContent = 'Church Announcements';
            } else {
                const matchU = msgUsersCache.find((u) => u.id === activePartnerId);
                subEl.textContent = matchU
                    ? `@${matchU.username}${matchU.isGreeter ? ' · Greeter Team' : ''}`
                    : 'Direct Message';
            }
        }
        if (rosterEl) {
            if (isGroupChat && greetersRoster.length > 0) {
                rosterEl.hidden = false;
                rosterEl.innerHTML = greetersRoster.slice(0, 6).map((g) => (
                    `<span class="v-roster-avatar" title="${escapeHtml(g.name)} (@${escapeHtml(g.username)})">${escapeHtml(initialsOf(g.name))}</span>`
                )).join('') + (greetersRoster.length > 6 ? `<span class="v-roster-more">+${greetersRoster.length - 6}</span>` : '');
            } else {
                rosterEl.hidden = true;
            }
        }
        if (composerForm) {
            composerForm.hidden = isSystemAnnouncements;
        }
        if (chatInp) {
            chatInp.placeholder = isGroupChat
                ? 'Message all Greeters...'
                : `Message ${activePartnerName}...`;
        }

        // Typing Indicator
        const typingEl = document.getElementById('gChatTypingBar');
        if (typingEl) {
            const isTyping = msgTypingIds.includes(activePartnerId);
            if (isTyping) {
                const gNames = isVisitorGroup
                    ? (msgGroupTypingNames[String(activePartnerId)] || [])
                    : msgGreeterTypingNames;
                if (isGroupChat && gNames.length > 0) {
                    typingEl.textContent = `${gNames.join(', ')} ${gNames.length === 1 ? 'is' : 'are'} typing...`;
                } else if (isGroupChat) {
                    typingEl.textContent = 'Someone is typing...';
                } else {
                    typingEl.textContent = `${activePartnerName} is typing...`;
                }
                typingEl.hidden = false;
            } else {
                typingEl.hidden = true;
            }
        }

        // Render Message Bubble Stream
        const streamEl = document.getElementById('gChatMessagesList');
        if (!streamEl) return;
        const msgs = activeThread ? activeThread.messages : [];
        const lastMsgId = msgs.length ? msgs[msgs.length - 1].id : 0;
        const streamSig = `${activePartnerId}:${msgs.length}:${lastMsgId}`;
        if (streamSig === lastChatStreamSig) return;
        lastChatStreamSig = streamSig;

        streamEl.innerHTML = '';
        if (msgs.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'v-chat-empty-center';
            empty.innerHTML = isGroupChat
                ? '<strong>👋 Welcome to Greeters Team Chat</strong><span>Messages posted here sync live across every Greeter’s phone and the Woodson Study App, and new Visitor Connection Cards alert here automatically.</span>'
                : `<strong>Start chatting with ${escapeHtml(activePartnerName)}</strong><span>Messages deliver straight to their Woodson Chapel inbox &amp; push notifications.</span>`;
            streamEl.appendChild(empty);
            return;
        }

        let prevDay = '';
        let prevAuthorKey = '';

        msgs.forEach((m) => {
            const dayLabel = formatDayDivider(m.createdAt);
            if (dayLabel && dayLabel !== prevDay) {
                prevDay = dayLabel;
                prevAuthorKey = '';
                const div = document.createElement('div');
                div.className = 'v-chat-day-divider';
                div.innerHTML = `<span>${escapeHtml(dayLabel)}</span>`;
                streamEl.appendChild(div);
            }

            const isSystemCard = isGroupChat && !m.mine && (m.authorId === 0 || m.authorName === 'Connection Card');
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
                        ${linkedVisitorId > 0 ? `
                            <div style="display:flex; flex-wrap:wrap; gap:0.4rem; margin-top:0.5rem;">
                                <button type="button" class="v-chat-visitor-btn" style="margin-top:0;" data-open-vid="${linkedVisitorId}">Open Card &amp; Notes &rarr;</button>
                                <button type="button" class="v-chat-visitor-btn" style="margin-top:0; background:var(--clay);" data-group-vid="${linkedVisitorId}">&#128101; Group Chat</button>
                            </div>
                        ` : ''}
                    </div>
                `;
                row.querySelector('.v-chat-sys-body').textContent = cleanBody.replace(/^📋\s*New Connection Card\s*/i, '');
                row.querySelector('[data-open-vid]')?.addEventListener('click', () => {
                    openVisitorProfile(linkedVisitorId);
                });
                row.querySelector('[data-group-vid]')?.addEventListener('click', async () => {
                    const out = await apiPost('visitor_group_chat_create', { visitor_id: linkedVisitorId });
                    if (out && out.ok && out.groupChat) {
                        await loadMessaging();
                        openConversationThread(out.groupChat.threadId, out.groupChat.title);
                    } else {
                        showToast((out && out.error) || 'Could not start group chat.', true);
                    }
                });
            } else {
                const authorKey = m.mine ? 'me' : `u:${m.authorName}`;
                const showSenderHeader = isGroupChat && !m.mine && authorKey !== prevAuthorKey;
                prevAuthorKey = authorKey;

                const showSubj = m.subject && m.subject !== 'Message' && m.subject !== 'Chat' && m.subject !== 'Greeters Chat' && m.subject !== 'Group Chat' && !m.subject.startsWith('Re:') && !m.subject.startsWith('Welcome: ');
                const displayText = showSubj ? `${m.subject}\n${cleanBody}` : cleanBody;

                row.className = 'v-chat-msg ' + (m.mine ? 'is-mine' : 'is-theirs');
                row.innerHTML = `
                    ${m.mine ? '' : `<div class="v-chat-avatar" title="${escapeHtml(m.authorName)}">${escapeHtml(initialsOf(m.authorName))}</div>`}
                    <div class="v-chat-bubble">
                        ${showSenderHeader ? `<div class="v-chat-sender">${escapeHtml(m.authorName)}</div>` : ''}
                        <div class="v-chat-text"></div>
                        ${linkedVisitorId > 0 ? `<button type="button" class="v-chat-visitor-btn" data-open-vid="${linkedVisitorId}">Open Visitor Profile &rarr;</button>` : ''}
                        <div class="v-chat-time">${escapeHtml(formatShortTime(m.createdAt))}</div>
                    </div>
                `;
                row.querySelector('.v-chat-text').textContent = displayText;
                row.querySelector('[data-open-vid]')?.addEventListener('click', () => {
                    openVisitorProfile(linkedVisitorId);
                });
            }
            streamEl.appendChild(row);
        });

        streamEl.scrollTop = streamEl.scrollHeight;
    }

    function initMessagingControls() {
        const sendForm = document.getElementById('gChatSendForm');
        const chatInp = document.getElementById('gChatInput');
        const sendBtn = document.getElementById('gChatSendBtn');
        const newBtn = document.getElementById('vMsgNewBtn');
        const newForm = document.getElementById('vMsgNewForm');
        const newCancel = document.getElementById('vMsgNewCancelBtn');
        const recInp = document.getElementById('vMsgRecipientInput');
        const mobileBackBtn = document.getElementById('vMsgMobileBackBtn');

        if (mobileBackBtn) {
            mobileBackBtn.addEventListener('click', () => {
                const app = document.getElementById('vMsgApp');
                if (app) app.setAttribute('data-mobile-pane', 'list');
            });
        }

        document.getElementById('vMsgShowActiveBtn')?.addEventListener('click', () => {
            msgShowArchived = false;
            lastThreadListSig = '';
            renderMessagingApp();
        });
        document.getElementById('vMsgShowArchivedBtn')?.addEventListener('click', () => {
            msgShowArchived = true;
            lastThreadListSig = '';
            renderMessagingApp();
        });
        document.getElementById('vMsgArchiveBtn')?.addEventListener('click', async () => {
            if (activePartnerId === null) return;
            const curState = msgThreadStates[String(activePartnerId)] || 'active';
            const nextArch = curState !== 'archived';
            const out = await apiPost('thread_archive', { partner_id: activePartnerId, archived: nextArch });
            if (out && out.ok) {
                msgThreadStates[String(activePartnerId)] = out.state;
                lastThreadListSig = '';
                showToast(nextArch ? 'Conversation archived.' : 'Conversation moved back to Active.');
                await loadMessaging();
            }
        });
        document.getElementById('vMsgDeleteBtn')?.addEventListener('click', async () => {
            if (activePartnerId === null) return;
            if (!confirm(`Delete conversation with ${activePartnerName || 'this contact'} from your view? (Future messages will still arrive.)`)) return;
            const out = await apiPost('thread_delete', { partner_id: activePartnerId });
            if (out && out.ok) {
                activePartnerId = GREETERS_CHAT_ID;
                activePartnerName = 'Greeters Team Chat';
                lastThreadListSig = '';
                lastChatStreamSig = '';
                showToast('Conversation deleted from your view.');
                await loadMessaging();
            }
        });
        document.getElementById('gGateSignInBtn')?.addEventListener('click', () => {
            if (window.WoodsonAuthChat && typeof window.WoodsonAuthChat.openAuthModal === 'function') {
                window.WoodsonAuthChat.openAuthModal('login');
            }
        });

        if (newBtn && newForm) {
            newBtn.addEventListener('click', () => {
                newForm.hidden = !newForm.hidden;
                if (!newForm.hidden) {
                    const app = document.getElementById('vMsgApp');
                    if (app) app.setAttribute('data-mobile-pane', 'list');
                    recInp?.focus();
                }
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
                const target = resolveUserFromPicker(recInp?.value || '');
                if (!target) {
                    showToast('Choose a Greeter or member from the suggestions.', true);
                    return;
                }
                if (recInp) recInp.value = '';
                newForm.hidden = true;
                openConversationThread(target.id, target.name);
                setTimeout(() => chatInp?.focus(), 50);
            });
        }

        if (chatInp) {
            chatInp.addEventListener('input', () => {
                if (!authUser || !(authUser.isGreeter || authUser.isAdmin)) return;
                if (!activePartnerId || activePartnerId === 0) return;
                const now = Date.now();
                if (now - lastTypingPingAt < 2000) return;
                lastTypingPingAt = now;
                apiPost('chat_typing', { partner_id: activePartnerId }).catch(() => {});
            });
        }

        if (sendForm) {
            sendForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                if (!activePartnerId || activePartnerId === 0) return;
                const body = (chatInp?.value || '').trim();
                if (!body) return;
                if (chatInp) chatInp.value = '';
                if (sendBtn) sendBtn.disabled = true;
                try {
                    const out = await apiPost('message_send', {
                        recipient_id: activePartnerId,
                        subject: activePartnerId === GREETERS_CHAT_ID ? 'Greeters Chat' : 'Chat',
                        body
                    });
                    if (out && out.ok) {
                        await loadMessaging();
                    } else {
                        if (chatInp) chatInp.value = body;
                        showToast((out && out.error) || 'Could not send message.', true);
                    }
                } finally {
                    if (sendBtn) sendBtn.disabled = false;
                    chatInp?.focus();
                }
            });
        }

        // Instant zero-delay refresh whenever service worker receives a push event!
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.addEventListener('message', (ev) => {
                if (!ev || !ev.data || ev.data.type !== 'WOODSON_PUSH_EVENT') return;
                if (!authUser || !(authUser.isGreeter || authUser.isAdmin)) return;
                loadMessaging();
                if (ev.data.category === 'visitor_card') {
                    loadGreeterDashboard(selectedDate);
                    const p = ev.data.payload || {};
                    if (p.title) {
                        showToast(`${p.title} — ${p.body || 'Check Visitors list!'}`);
                    }
                }
            });
        }
    }

    function startLivePolling() {
        stopLivePolling();
        // When WoodsonAuthChat is present, it runs the shared 2.5s poller & emits woodson:messagesupdate
        if (window.WoodsonAuthChat) {
            window.WoodsonAuthChat.refreshMessages();
            return;
        }
        loadMessaging();
        if (window.WoodsonChatCore && typeof window.WoodsonChatCore.createAdaptivePoller === 'function') {
            pollTimer = window.WoodsonChatCore.createAdaptivePoller({
                pollFn: async () => { await loadMessaging(); return true; },
                isEnabled: () => !!(authUser && (authUser.isGreeter || authUser.isAdmin)),
                isActive: () => activeMode === 'greeter' && activeGreeterTab === 'chat',
                activeMs: 3500,
                idleMs: 15000
            });
            return;
        }
        pollTimer = setInterval(() => {
            if (document.hidden || !authUser || !(authUser.isGreeter || authUser.isAdmin)) return;
            loadMessaging();
        }, 4000);
    }

    function stopLivePolling() {
        if (pollTimer) {
            if (typeof pollTimer.stop === 'function') pollTimer.stop();
            else clearInterval(pollTimer);
            pollTimer = null;
        }
    }

    // =========================================================================
    // 7. ADMIN — CONVERT LOGINS TO GREETERS
    // =========================================================================
    async function loadAdminGreetersList() {
        if (!authUser || !authUser.isAdmin) return;
        const res = await apiGet('admin_greeters_list');
        if (!res || !res.ok) return;
        adminUsersCache = Array.isArray(res.users) ? res.users : [];
        renderAdminGreetersList();
    }

    function renderAdminGreetersList() {
        const listEl = document.getElementById('gAdminUsersList');
        if (!listEl) return;
        const q = (document.getElementById('gAdminUserSearch')?.value || '').trim().toLowerCase();

        const rows = adminUsersCache.filter((u) => {
            if (!q) return true;
            return `${u.displayName} ${u.username} ${u.email}`.toLowerCase().includes(q);
        });

        listEl.innerHTML = '';
        if (rows.length === 0) {
            listEl.innerHTML = '<p class="v-empty-state">No matching user accounts.</p>';
            return;
        }

        rows.forEach((u) => {
            const row = document.createElement('div');
            row.className = 'v-admin-user-row';
            const btnClass = u.isExplicitGreeter ? 'v-btn-checked' : 'btn-outline';
            const btnText = u.isExplicitGreeter
                ? '✓ Greeter Enabled'
                : (u.isAdmin ? 'Greeter (via Admin)' : '+ Convert to Greeter');

            row.innerHTML = `
                <div class="v-admin-user-meta">
                    <span class="v-vcard-avatar" style="width:36px;height:36px;font-size:0.85rem;">${escapeHtml(initialsOf(u.displayName))}</span>
                    <div>
                        <strong>${escapeHtml(u.displayName)}</strong>
                        <span>@${escapeHtml(u.username)}${u.email ? ` · ${escapeHtml(u.email)}` : ''}</span>
                        ${u.isAdmin ? '<span class="v-mini-tag">Admin</span>' : ''}
                        ${u.isExplicitGreeter ? '<span class="v-mini-tag is-greeter-tag">Greeter</span>' : ''}
                        ${u.isTemp ? '<span class="v-mini-tag">Temp Guest</span>' : ''}
                    </div>
                </div>
                <div>
                    <button type="button" class="btn btn-sm ${btnClass}" data-toggle-g="1">${escapeHtml(btnText)}</button>
                </div>
            `;

            row.querySelector('[data-toggle-g]')?.addEventListener('click', async () => {
                const out = await apiPost('admin_toggle_greeter', {
                    user_id: u.id,
                    is_greeter: !u.isExplicitGreeter
                });
                const statusEl = document.getElementById('gAdminStatusMsg');
                if (out && out.ok) {
                    const msg = `${out.is_explicit_greeter ? 'Enabled' : 'Removed'} Greeter role for ${u.displayName} (@${u.username}).`;
                    if (statusEl) {
                        statusEl.textContent = msg;
                        statusEl.hidden = false;
                    }
                    showToast(msg);
                    loadAdminGreetersList();
                    loadGreeterDashboard(selectedDate);
                } else {
                    showToast((out && out.error) || 'Could not update Greeter role.', true);
                }
            });

            listEl.appendChild(row);
        });
    }

    // =========================================================================
    // 8. WIRE WORKSPACE CONTROLS & INITIALIZE
    // =========================================================================
    function initWorkspaceControls() {
        document.querySelectorAll('.v-gtab').forEach((btn) => {
            btn.addEventListener('click', () => {
                switchGreeterTab(btn.getAttribute('data-gtab') || 'date');
            });
        });

        document.getElementById('gRefreshBtn')?.addEventListener('click', () => {
            loadGreeterDashboard(selectedDate);
            loadMessaging();
            showToast('Refreshed visitors & messages.');
        });

        const dateInp = document.getElementById('gSelectedDateInput');
        if (dateInp) {
            dateInp.value = selectedDate;
            dateInp.addEventListener('change', () => {
                if (dateInp.value) {
                    selectedDate = dateInp.value;
                    loadGreeterDashboard(selectedDate);
                }
            });
        }

        document.getElementById('gPrevDateBtn')?.addEventListener('click', () => {
            selectedDate = shiftDateYmd(selectedDate, -1);
            loadGreeterDashboard(selectedDate);
        });
        document.getElementById('gNextDateBtn')?.addEventListener('click', () => {
            selectedDate = shiftDateYmd(selectedDate, 1);
            loadGreeterDashboard(selectedDate);
        });
        document.getElementById('gJumpTodayBtn')?.addEventListener('click', () => {
            selectedDate = serverToday;
            loadGreeterDashboard(selectedDate);
        });

        const slotSel = document.getElementById('gDefaultSlotSelect');
        if (slotSel) {
            slotSel.value = defaultServiceSlot;
            slotSel.addEventListener('change', () => {
                slotSel.dataset.userChanged = '1';
                defaultServiceSlot = slotSel.value;
            });
        }

        const quickInp = document.getElementById('gQuickLookupInput');
        const quickClear = document.getElementById('gQuickLookupClear');
        if (quickInp) {
            quickInp.addEventListener('input', renderQuickLookupResults);
        }
        if (quickClear) {
            quickClear.addEventListener('click', () => {
                if (quickInp) quickInp.value = '';
                renderQuickLookupResults();
                quickInp?.focus();
            });
        }

        document.getElementById('gDirSearchInput')?.addEventListener('input', renderDirectoryList);
        document.getElementById('gDirStatusFilter')?.addEventListener('change', renderDirectoryList);
        document.getElementById('gDirSortSelect')?.addEventListener('change', renderDirectoryList);

        document.querySelectorAll('#gDirTypePills [data-gtype]').forEach((btn) => {
            btn.addEventListener('click', () => {
                activeDirGuestType = btn.getAttribute('data-gtype') || 'all';
                document.querySelectorAll('#gDirTypePills [data-gtype]').forEach((b) => {
                    b.classList.toggle('is-active', b === btn);
                });
                renderDirectoryList();
            });
        });

        const chatInp = document.getElementById('gChatInput');
        let greeterSavedScrollY = 0;
        let greeterBodyLocked = false;
        const lockGreeterBody = () => {
            if (greeterBodyLocked) return;
            greeterSavedScrollY = window.scrollY || window.pageYOffset || 0;
            greeterBodyLocked = true;
            document.documentElement.classList.add('w-chat-mobile-open');
            document.body.classList.add('w-chat-mobile-open');
            document.body.style.top = `-${greeterSavedScrollY}px`;
        };
        const unlockGreeterBody = () => {
            if (!greeterBodyLocked) return;
            greeterBodyLocked = false;
            document.documentElement.classList.remove('w-chat-mobile-open');
            document.body.classList.remove('w-chat-mobile-open');
            document.body.style.top = '';
            window.scrollTo(0, greeterSavedScrollY);
        };
        const syncGreeterChatViewport = () => {
            const msgApp = document.getElementById('vMsgApp');
            const stream = document.getElementById('gChatMessagesList');
            if (!msgApp || activeMode !== 'greeter' || activeGreeterTab !== 'chat') {
                unlockGreeterBody();
                return;
            }
            if (window.innerWidth > 820 || !window.visualViewport) {
                unlockGreeterBody();
                msgApp.style.height = '';
                msgApp.style.maxHeight = '';
                return;
            }
            const vv = window.visualViewport;
            const kbOpen = (window.innerHeight - vv.height) > 120;
            if (kbOpen) {
                lockGreeterBody();
                msgApp.style.position = 'fixed';
                msgApp.style.left = '0';
                msgApp.style.right = '0';
                msgApp.style.top = `${Math.max(0, Math.round(vv.offsetTop))}px`;
                msgApp.style.height = `${Math.round(vv.height)}px`;
                msgApp.style.maxHeight = `${Math.round(vv.height)}px`;
                msgApp.style.borderRadius = '0';
                msgApp.style.zIndex = '1020';
            } else {
                unlockGreeterBody();
                msgApp.style.position = '';
                msgApp.style.left = '';
                msgApp.style.right = '';
                msgApp.style.top = '';
                msgApp.style.height = '';
                msgApp.style.maxHeight = '';
                msgApp.style.borderRadius = '';
                msgApp.style.zIndex = '';
            }
            if (stream) stream.scrollTop = stream.scrollHeight;
        };
        const msgAppEl = document.getElementById('vMsgApp');
        if (msgAppEl) {
            msgAppEl.addEventListener('touchmove', (e) => {
                if (!greeterBodyLocked) return;
                const scrollable = e.target.closest('.v-chat-messages, .v-msg-thread-list');
                if (!scrollable || scrollable.scrollHeight <= scrollable.clientHeight + 1) {
                    e.preventDefault();
                }
            }, { passive: false });
        }
        if (window.visualViewport) {
            window.visualViewport.addEventListener('resize', syncGreeterChatViewport);
            window.visualViewport.addEventListener('scroll', syncGreeterChatViewport);
        }
        if (chatInp) {
            chatInp.addEventListener('focus', () => {
                syncGreeterChatViewport();
                setTimeout(syncGreeterChatViewport, 120);
                setTimeout(syncGreeterChatViewport, 320);
            });
            chatInp.addEventListener('blur', () => {
                setTimeout(syncGreeterChatViewport, 150);
            });
        }

        document.getElementById('gAdminUserSearch')?.addEventListener('input', renderAdminGreetersList);

        document.addEventListener('visibilitychange', () => {
            if (!document.hidden && authUser && (authUser.isGreeter || authUser.isAdmin)) {
                loadMessaging();
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                const profileModal = document.getElementById('visitorProfileModal');
                const addModal = document.getElementById('addVisitorModal');
                const authModal = document.getElementById('greeterAuthModal');
                if (profileModal && !profileModal.hidden) {
                    closeVisitorProfile();
                } else if (addModal && !addModal.hidden) {
                    addModal.hidden = true;
                } else if (authModal && !authModal.hidden) {
                    authModal.hidden = true;
                }
            }
        });
    }

    window.WoodsonOpenVisitorProfile = openVisitorProfile;
    window.WoodsonFocusInlineChat = (pid, pname) => {
        if (pid !== undefined && pid !== null) {
            openConversationThread(pid, pname);
        }
        document.getElementById('gChatInput')?.focus();
    };

    document.addEventListener('DOMContentLoaded', async () => {
        initExpandableSections();
        initPublicConnectionCard();
        initAuthModal();
        initWorkspaceControls();
        initAddVisitorModal();
        initVisitorProfileModal();
        initMessagingControls();

        window.addEventListener('woodson:authchange', (ev) => {
            applyAuthState((ev && ev.detail && ev.detail.user) || null);
        });
        window.addEventListener('woodson:messagesupdate', (ev) => {
            if (ev && ev.detail) ingestMessagesPayload(ev.detail);
        });
        window.addEventListener('woodson:pushsubscribed', () => {
            const btn = document.getElementById('vPushEnableBtn');
            const banner = document.getElementById('vGreeterPushBanner');
            if (btn) btn.hidden = true;
            if (banner) banner.hidden = true;
        });

        if (window.WoodsonAuthChat && typeof window.WoodsonAuthChat.onReady === 'function') {
            window.WoodsonAuthChat.onReady((u) => applyAuthState(u));
            return;
        }

        try {
            const me = await apiGet('me');
            if (me && me.ok && me.authenticated && me.user) {
                applyAuthState(me.user);
            } else {
                applyAuthState(null);
            }
        } catch (_) {
            applyAuthState(null);
        }
    });
})();
