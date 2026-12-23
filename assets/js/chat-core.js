/**
 * Woodson Chapel — Shared Chat Core Utilities
 * Single source of truth for message formatting, typing indicators,
 * adaptive non-overlapping polling, and lightweight inline confirmations.
 */
(function (global) {
    'use strict';

    const GREETERS_CHAT_ID = -1;

    function escapeHtml(s) {
        return String(s || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function initialsOf(name) {
        return String(name || '?')
            .trim()
            .split(/\s+/)
            .map((w) => w[0] || '')
            .join('')
            .slice(0, 2)
            .toUpperCase() || '?';
    }

    function extractVisitorId(body) {
        const m = String(body || '').match(/\s*\[visitor:#(\d+)\]\s*$/);
        return m ? parseInt(m[1], 10) : 0;
    }

    function cleanBody(body) {
        return String(body || '').replace(/\s*\[visitor:#\d+\]\s*$/, '');
    }

    function shouldShowSubject(subject) {
        const s = String(subject || '').trim();
        if (!s) return false;
        if (s === 'Message' || s === 'Chat' || s === 'Greeters Chat' || s === 'Group Chat') return false;
        if (s.startsWith('Re:') || s.startsWith('Welcome: ')) return false;
        return true;
    }

    function formatMessageText(subject, body) {
        const clean = cleanBody(body);
        return shouldShowSubject(subject) ? `${subject}\n${clean}` : clean;
    }

    function formatTypingText(partnerId, partnerName, groupTypingNames, greeterTypingNames) {
        const pid = Number(partnerId);
        const isGroup = (pid === GREETERS_CHAT_ID || pid <= -1001);
        const isVisGroup = (pid <= -1001);
        if (isGroup) {
            const names = isVisGroup
                ? ((groupTypingNames && groupTypingNames[String(pid)]) || [])
                : (Array.isArray(greeterTypingNames) ? greeterTypingNames : []);
            if (names.length > 0) {
                return `${names.join(', ')} ${names.length === 1 ? 'is' : 'are'} typing...`;
            }
            return 'Someone is typing...';
        }
        return `${partnerName || 'User'} is typing...`;
    }

    /**
     * Non-overlapping adaptive poller:
     * - Fast interval (default 3500ms) when actively viewing chat
     * - Idle interval (default 15000ms) when minimized / on another tab
     * - Exponential backoff up to 30000ms on consecutive errors
     * - Immediately wakes up on visibilitychange / online
     */
    function createAdaptivePoller(opts) {
        const pollFn = opts.pollFn;
        const isEnabled = opts.isEnabled || (() => true);
        const isActive = opts.isActive || (() => true);
        const activeMs = opts.activeMs || 3500;
        const idleMs = opts.idleMs || 15000;
        const maxBackoffMs = opts.maxBackoffMs || 30000;

        let timer = null;
        let running = false;
        let failures = 0;

        function scheduleNext() {
            if (timer) clearTimeout(timer);
            const base = isActive() ? activeMs : idleMs;
            const delay = failures > 0
                ? Math.min(maxBackoffMs, base * Math.pow(2, Math.min(failures, 3)))
                : base;
            timer = setTimeout(tick, delay);
        }

        async function tick() {
            if (running) {
                scheduleNext();
                return;
            }
            if (document.hidden || !isEnabled() || (typeof navigator !== 'undefined' && navigator.onLine === false)) {
                scheduleNext();
                return;
            }
            running = true;
            try {
                const res = await pollFn();
                failures = (res === false) ? (failures + 1) : 0;
            } catch (_) {
                failures += 1;
            } finally {
                running = false;
                scheduleNext();
            }
        }

        function trigger() {
            if (timer) clearTimeout(timer);
            failures = 0;
            tick();
        }

        document.addEventListener('visibilitychange', () => {
            if (!document.hidden && isEnabled()) trigger();
        });
        window.addEventListener('online', () => {
            if (!document.hidden && isEnabled()) trigger();
        });

        scheduleNext();
        return {
            trigger,
            stop: () => { if (timer) clearTimeout(timer); timer = null; }
        };
    }

    /**
     * Lightweight two-tap inline confirmation (avoids jarring native confirm() dialogs in PWAs).
     * First click arms the button for 3.5s; second click runs onConfirm().
     */
    function twoTapConfirm(btnEl, armedLabel, onConfirm) {
        if (!btnEl) {
            onConfirm();
            return;
        }
        if (btnEl.dataset.confirmArmed === '1') {
            clearTimeout(Number(btnEl.dataset.confirmTimer || '0'));
            delete btnEl.dataset.confirmArmed;
            delete btnEl.dataset.confirmTimer;
            if (btnEl.dataset.confirmOrigHtml !== undefined) {
                btnEl.innerHTML = btnEl.dataset.confirmOrigHtml;
                delete btnEl.dataset.confirmOrigHtml;
            }
            btnEl.classList.remove('is-confirm-armed');
            onConfirm();
            return;
        }
        btnEl.dataset.confirmOrigHtml = btnEl.innerHTML;
        btnEl.dataset.confirmArmed = '1';
        btnEl.classList.add('is-confirm-armed');
        btnEl.textContent = armedLabel || 'Confirm?';
        const t = setTimeout(() => {
            delete btnEl.dataset.confirmArmed;
            delete btnEl.dataset.confirmTimer;
            if (btnEl.dataset.confirmOrigHtml !== undefined) {
                btnEl.innerHTML = btnEl.dataset.confirmOrigHtml;
                delete btnEl.dataset.confirmOrigHtml;
            }
            btnEl.classList.remove('is-confirm-armed');
        }, 3500);
        btnEl.dataset.confirmTimer = String(t);
    }

    global.WoodsonChatCore = {
        GREETERS_CHAT_ID,
        escapeHtml,
        initialsOf,
        extractVisitorId,
        cleanBody,
        shouldShowSubject,
        formatMessageText,
        formatTypingText,
        createAdaptivePoller,
        twoTapConfirm
    };
})(window);
