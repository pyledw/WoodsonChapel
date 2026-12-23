/**
 * Full-Screen Unified Messages Page (/messages.php)
 * Reuses the exact same /study/api.php messaging backend as the floating dock,
 * /greeters.php chat tab, and /study Mailbox.
 */
(function () {
    'use strict';

    const API_BASE = 'study/api.php';
    const GREETERS_CHAT_ID = -1;

    let authUser = null;
    let inboxCache = [];
    let sentCache = [];
    let usersCache = [];
    let threadStates = {};
    let groupThreadsMeta = [];
    let typingIds = [];
    let greeterTypingNames = [];
    let groupTypingNames = {};

    let activePartnerId = null;
    let activePartnerName = '';
    let showArchivedOnly = false;
    let lastStreamSig = '';
    let lastTypingPingAt = 0;

    function esc(s) {
        return String(s || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function initialsOf(name) {
        return String(name || '?').trim().split(/\s+/).map((w) => w[0] || '').join('').slice(0, 2).toUpperCase() || '?';
    }

    async function apiGet(action, params = {}) {
        const qs = new URLSearchParams(Object.assign({ action }, params));
        const res = await fetch(`${API_BASE}?${qs.toString()}`, { credentials: 'same-origin' });
        return res.json();
    }

    async function apiPost(action, body) {
        const res = await fetch(`${API_BASE}?action=${encodeURIComponent(action)}`, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(body || {})
        });
        return res.json();
    }

    function buildThreads() {
        const map = {};
        const ensure = (pid, pName) => {
            const key = String(pid);
            if (!map[key]) {
                map[key] = {
                    partnerId: Number(pid),
                    partnerName: pName || (pid === GREETERS_CHAT_ID ? 'Greeters Team Chat' : 'Conversation'),
                    messages: [],
                    unread: 0,
                    state: threadStates[key] || 'active'
                };
            }
            return map[key];
        };

        if (authUser && (authUser.isGreeter || authUser.isAdmin)) {
            ensure(GREETERS_CHAT_ID, 'Greeters Team Chat');
        }
        groupThreadsMeta.forEach((g) => ensure(g.threadId, g.title));

        inboxCache.forEach((m) => {
            const t = ensure(m.senderId, m.senderName);
            t.messages.push({ ...m, mine: false });
            if (!m.isRead && t.state !== 'archived') t.unread += 1;
        });
        sentCache.forEach((m) => {
            const t = ensure(m.recipientId, m.recipientName);
            t.messages.push({ ...m, mine: true, isRead: true });
        });

        const arr = Object.values(map);
        arr.forEach((t) => {
            t.messages.sort((a, b) => a.id - b.id);
            const last = t.messages[t.messages.length - 1];
            t.lastTime = last && last.createdAt ? new Date(last.createdAt).getTime() : 0;
        });
        arr.sort((a, b) => {
            if (a.partnerId === GREETERS_CHAT_ID) return -1;
            if (b.partnerId === GREETERS_CHAT_ID) return 1;
            return b.lastTime - a.lastTime;
        });
        return arr;
    }

    function showNotice(msg) {
        const bar = document.getElementById('fmTypingBar');
        if (!bar) return;
        bar.textContent = msg;
        bar.hidden = false;
        setTimeout(() => { if (bar.textContent === msg) bar.hidden = true; }, 4500);
    }

    function renderDatalist() {
        const dl = document.getElementById('fmUsersDatalist');
        if (!dl) return;
        dl.innerHTML = '';
        usersCache.forEach((u) => {
            const opt = document.createElement('option');
            opt.value = `${u.name} (@${u.username})`;
            dl.appendChild(opt);
        });
    }

    function resolveUserId(val) {
        const clean = String(val || '').trim();
        if (!clean) return 0;
        const m = clean.match(/\(@([^)]+)\)\s*$/);
        const uname = (m ? m[1] : clean.replace(/^@/, '')).toLowerCase();
        const hit = usersCache.find((u) => String(u.username || '').toLowerCase() === uname || String(u.name || '').toLowerCase() === clean.toLowerCase());
        return hit ? Number(hit.id) : 0;
    }

    function render() {
        const threads = buildThreads();
        const listEl = document.getElementById('fmThreadList');
        const archCountEl = document.getElementById('fmArchivedCount');
        const activeBtn = document.getElementById('fmShowActiveBtn');
        const archBtn = document.getElementById('fmShowArchivedBtn');

        if (activeBtn) activeBtn.classList.toggle('is-active', !showArchivedOnly);
        if (archBtn) archBtn.classList.toggle('is-active', showArchivedOnly);
        if (archCountEl) {
            const ac = threads.filter((t) => t.state === 'archived' && t.messages.length > 0).length;
            archCountEl.textContent = `(${ac})`;
            archCountEl.hidden = !(ac > 0);
        }

        if (listEl) {
            const visible = threads.filter((t) => {
                if (showArchivedOnly) return t.state === 'archived' && t.messages.length > 0;
                if (t.state === 'archived') return false;
                if (t.partnerId !== GREETERS_CHAT_ID && t.partnerId > -1001 && t.messages.length === 0) return false;
                return true;
            });
            listEl.innerHTML = '';
            if (visible.length === 0) {
                listEl.innerHTML = `<div class="v-chat-empty-center"><span>${showArchivedOnly ? 'No archived conversations.' : 'No conversations yet. Tap the pencil button above to start a chat.'}</span></div>`;
            } else {
                visible.forEach((t) => {
                    const isGrp = (t.partnerId === GREETERS_CHAT_ID || t.partnerId <= -1001);
                    const isVisGrp = (t.partnerId <= -1001);
                    const last = t.messages[t.messages.length - 1];
                    let preview = isVisGrp ? 'Group chat with greeting team' : (isGrp ? 'Team chat & Connection Card alerts' : 'Tap to message');
                    if (last) {
                        const cleanBody = String(last.body || '').replace(/\s*\[visitor:#\d+\]\s*$/, '');
                        const who = last.mine ? 'You: ' : (isGrp && last.authorName ? `${last.authorName}: ` : '');
                        preview = who + cleanBody;
                    }
                    const dt = last && last.createdAt
                        ? new Date(last.createdAt).toLocaleString([], { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' })
                        : '';
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'v-msg-thread-item' + (t.partnerId === activePartnerId ? ' is-active' : '') + (t.unread > 0 ? ' is-unread' : '');
                    btn.innerHTML = `
                        <div class="v-msg-thread-avatar ${isGrp ? 'is-group' : ''}">${isVisGrp ? '&#128101;' : (isGrp ? '&#128075;' : esc(initialsOf(t.partnerName)))}</div>
                        <div class="v-msg-thread-body">
                            <div class="v-msg-thread-top">
                                <span class="v-msg-thread-name">${esc(t.partnerName)}</span>
                                <span class="v-msg-thread-time">${esc(dt)}</span>
                            </div>
                            <div class="v-msg-thread-bottom">
                                <span class="v-msg-thread-preview">${esc(preview)}</span>
                                ${t.unread > 0 ? `<span class="v-msg-unread-pill">${t.unread}</span>` : ''}
                            </div>
                        </div>
                    `;
                    btn.addEventListener('click', () => openThread(t.partnerId, t.partnerName));
                    listEl.appendChild(btn);
                });
            }
        }

        const activeThread = activePartnerId !== null
            ? threads.find((t) => t.partnerId === activePartnerId)
            : null;

        const appEl = document.getElementById('fmMsgApp');
        const headAvatar = document.getElementById('fmHeadAvatar');
        const headTitle = document.getElementById('fmHeadTitle');
        const headSub = document.getElementById('fmHeadSub');
        const archAction = document.getElementById('fmArchiveBtn');
        const delAction = document.getElementById('fmDeleteBtn');
        const replyForm = document.getElementById('fmReplyForm');
        const streamEl = document.getElementById('fmMessagesStream');
        const typingEl = document.getElementById('fmTypingBar');

        if (activePartnerId === null) {
            if (appEl) appEl.setAttribute('data-mobile-pane', 'list');
            if (replyForm) replyForm.hidden = true;
            if (archAction) archAction.hidden = true;
            if (delAction) delAction.hidden = true;
            if (streamEl) streamEl.innerHTML = '<div class="v-chat-empty-center"><strong>Select a conversation</strong><span>Pick a chat from the sidebar or start a new one.</span></div>';
            lastStreamSig = '';
            return;
        }

        if (appEl) appEl.setAttribute('data-mobile-pane', 'thread');
        const isGroup = (activePartnerId === GREETERS_CHAT_ID || activePartnerId <= -1001);
        const isVisGroup = (activePartnerId <= -1001);
        const title = activeThread ? activeThread.partnerName : (activePartnerName || 'Conversation');

        if (headAvatar) {
            headAvatar.innerHTML = isVisGroup ? '&#128101;' : (isGroup ? '&#128075;' : esc(initialsOf(title)));
            headAvatar.classList.toggle('is-group', isGroup);
        }
        if (headTitle) headTitle.textContent = title;
        if (headSub) {
            headSub.textContent = isVisGroup
                ? 'Visitor + Greeting Team Group Chat'
                : (isGroup ? 'Greeter Team · Live Push Alerts' : (activePartnerId === 0 ? 'Church Announcements' : 'Direct Message'));
        }
        if (archAction) {
            archAction.hidden = false;
            const isArch = !!(activeThread && activeThread.state === 'archived');
            archAction.title = isArch ? 'Unarchive conversation' : 'Archive conversation';
            archAction.innerHTML = isArch ? '&#128229;' : '&#128451;&#65039;';
        }
        if (delAction) delAction.hidden = false;
        if (replyForm) replyForm.hidden = (activePartnerId === 0);

        if (typingEl) {
            const isTyping = typingIds.includes(activePartnerId);
            if (isTyping) {
                const names = isVisGroup ? (groupTypingNames[String(activePartnerId)] || []) : greeterTypingNames;
                if (isGroup && names.length > 0) {
                    typingEl.textContent = `${names.join(', ')} ${names.length === 1 ? 'is' : 'are'} typing...`;
                } else if (isGroup) {
                    typingEl.textContent = 'Someone is typing...';
                } else {
                    typingEl.textContent = `${title} is typing...`;
                }
                typingEl.hidden = false;
            } else {
                typingEl.hidden = true;
            }
        }

        // Mark unread as read
        if (activeThread && !document.hidden) {
            activeThread.messages.forEach((m) => {
                if (!m.mine && !m.isRead) {
                    m.isRead = true;
                    apiPost('message_mark_read', { id: m.id }).catch(() => {});
                }
            });
        }

        if (!streamEl) return;
        const msgs = activeThread ? activeThread.messages : [];
        const sig = `${activePartnerId}:${msgs.length}:${msgs.length ? msgs[msgs.length - 1].id : 0}`;
        if (sig === lastStreamSig) return;
        lastStreamSig = sig;

        streamEl.innerHTML = '';
        if (msgs.length === 0) {
            streamEl.innerHTML = `<div class="v-chat-empty-center"><strong>${esc(title)}</strong><span>Send a message below to start the conversation.</span></div>`;
            return;
        }
        let prevAuthor = '';
        msgs.forEach((m) => {
            const cleanBody = String(m.body || '').replace(/\s*\[visitor:#\d+\]\s*$/, '');
            const showSubj = m.subject && m.subject !== 'Message' && m.subject !== 'Chat' && m.subject !== 'Greeters Chat' && m.subject !== 'Group Chat' && !m.subject.startsWith('Re:') && !m.subject.startsWith('Welcome: ');
            const displayText = showSubj ? `${m.subject}\n${cleanBody}` : cleanBody;
            const dt = m.createdAt ? new Date(m.createdAt).toLocaleString([], { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' }) : '';
            const row = document.createElement('div');
            row.className = `v-chat-row ${m.mine ? 'is-mine' : 'is-theirs'}`;
            const authorKey = m.mine ? 'me' : String(m.authorId || m.authorName || 'other');
            const showSender = isGroup && !m.mine && authorKey !== prevAuthor;
            prevAuthor = authorKey;
            row.innerHTML = `
                ${showSender ? `<span class="v-chat-sender">${esc(m.authorName || 'Member')}</span>` : ''}
                <div class="v-chat-bubble">
                    <div class="v-chat-text"></div>
                    <span class="v-chat-meta">${esc(dt)}</span>
                </div>
            `;
            row.querySelector('.v-chat-text').textContent = displayText;
            streamEl.appendChild(row);
        });
        streamEl.scrollTop = streamEl.scrollHeight;
    }

    function openThread(pid, pname) {
        activePartnerId = Number(pid);
        activePartnerName = pname || 'Conversation';
        lastStreamSig = '';
        render();
    }

    async function refresh() {
        if (!authUser) return;
        try {
            const res = await apiGet('messages_list', { surface: 'website' });
            if (!res || !res.ok) return;
            inboxCache = Array.isArray(res.messages) ? res.messages : [];
            sentCache = Array.isArray(res.sentMessages) ? res.sentMessages : [];
            usersCache = Array.isArray(res.users) ? res.users : [];
            threadStates = (res.threadStates && typeof res.threadStates === 'object') ? res.threadStates : {};
            groupThreadsMeta = Array.isArray(res.groupThreads) ? res.groupThreads : [];
            typingIds = Array.isArray(res.typingIds) ? res.typingIds : [];
            greeterTypingNames = Array.isArray(res.greeterTypingNames) ? res.greeterTypingNames : [];
            groupTypingNames = (res.groupTypingNames && typeof res.groupTypingNames === 'object') ? res.groupTypingNames : {};
            renderDatalist();
            render();
        } catch (_) {}
    }

    async function init() {
        const me = await apiGet('me');
        const gate = document.getElementById('fmSignInGate');
        const app = document.getElementById('fmMsgApp');
        if (!me || !me.authenticated || !me.user) {
            if (gate) gate.hidden = false;
            if (app) app.hidden = true;
            document.getElementById('fmSignInBtn')?.addEventListener('click', () => {
                window.WoodsonAuthChat?.openLoginModal?.();
            });
            return;
        }
        authUser = me.user;
        if (gate) gate.hidden = true;
        if (app) app.hidden = false;
        const newChatBtn = document.getElementById('fmNewChatToggleBtn');
        const newChatBar = document.getElementById('fmNewChatBar');
        if (authUser.isTemp) {
            if (newChatBtn) newChatBtn.hidden = true;
            if (newChatBar) newChatBar.hidden = true;
        } else if (newChatBtn) {
            newChatBtn.hidden = false;
        }

        const chatParam = new URLSearchParams(window.location.search).get('chat');
        if (chatParam !== null && !isNaN(Number(chatParam))) {
            activePartnerId = Number(chatParam);
        }

        await refresh();
        if (window.WoodsonChatCore && typeof window.WoodsonChatCore.createAdaptivePoller === 'function') {
            window.WoodsonChatCore.createAdaptivePoller({
                pollFn: async () => { await refresh(); return true; },
                isEnabled: () => !!authUser,
                isActive: () => true,
                activeMs: 3500,
                idleMs: 15000
            });
        } else {
            setInterval(() => { if (!document.hidden) refresh(); }, 4000);
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        if (window.WoodsonAuthChat && typeof window.WoodsonAuthChat.setDockSuppressed === 'function') {
            window.WoodsonAuthChat.setDockSuppressed(true);
        }

        document.getElementById('fmBackBtn')?.addEventListener('click', () => {
            activePartnerId = null;
            render();
        });
        document.getElementById('fmShowActiveBtn')?.addEventListener('click', () => { showArchivedOnly = false; render(); });
        document.getElementById('fmShowArchivedBtn')?.addEventListener('click', () => { showArchivedOnly = true; render(); });

        const newBar = document.getElementById('fmNewChatBar');
        document.getElementById('fmNewChatToggleBtn')?.addEventListener('click', () => {
            if (!newBar) return;
            newBar.hidden = !newBar.hidden;
            if (!newBar.hidden) document.getElementById('fmRecipientInput')?.focus();
        });
        document.getElementById('fmCancelNewBtn')?.addEventListener('click', () => {
            if (newBar) newBar.hidden = true;
        });
        document.getElementById('fmStartChatBtn')?.addEventListener('click', () => {
            const inp = document.getElementById('fmRecipientInput');
            const uid = resolveUserId(inp ? inp.value : '');
            if (!uid) return;
            const u = usersCache.find((x) => Number(x.id) === uid);
            if (newBar) newBar.hidden = true;
            if (inp) inp.value = '';
            openThread(uid, u ? u.name : 'Conversation');
            document.getElementById('fmReplyInput')?.focus();
        });

        document.getElementById('fmArchiveBtn')?.addEventListener('click', async () => {
            if (activePartnerId === null) return;
            const isArch = (threadStates[String(activePartnerId)] || 'active') === 'archived';
            const out = await apiPost('thread_archive', { partner_id: activePartnerId, archived: !isArch });
            if (out && out.ok) {
                activePartnerId = null;
                await refresh();
            }
        });
        const fmDelBtn = document.getElementById('fmDeleteBtn');
        fmDelBtn?.addEventListener('click', () => {
            if (activePartnerId === null) return;
            const runDelete = async () => {
                const out = await apiPost('thread_delete', { partner_id: activePartnerId });
                if (out && out.ok) {
                    activePartnerId = null;
                    await refresh();
                }
            };
            if (window.WoodsonChatCore && typeof window.WoodsonChatCore.twoTapConfirm === 'function') {
                window.WoodsonChatCore.twoTapConfirm(fmDelBtn, 'Delete?', runDelete);
            } else {
                runDelete();
            }
        });

        const replyInp = document.getElementById('fmReplyInput');
        if (replyInp) {
            replyInp.addEventListener('input', () => {
                if (!activePartnerId || activePartnerId === 0) return;
                const now = Date.now();
                if (now - lastTypingPingAt < 2000) return;
                lastTypingPingAt = now;
                apiPost('chat_typing', { partner_id: activePartnerId }).catch(() => {});
            });
        }

        document.getElementById('fmReplyForm')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (!authUser || activePartnerId === null || activePartnerId === 0) return;
            const body = (replyInp?.value || '').trim();
            if (!body) return;
            if (replyInp) replyInp.value = '';
            const streamEl = document.getElementById('fmMessagesStream');
            let tempRow = null;
            if (streamEl) {
                tempRow = document.createElement('div');
                tempRow.className = 'v-chat-row is-mine is-sending';
                tempRow.innerHTML = '<div class="v-chat-bubble"><div class="v-chat-text"></div><span class="v-chat-meta">Sending…</span></div>';
                tempRow.querySelector('.v-chat-text').textContent = body;
                streamEl.appendChild(tempRow);
                streamEl.scrollTop = streamEl.scrollHeight;
            }
            try {
                const out = await apiPost('message_send', {
                    recipient_id: activePartnerId,
                    subject: activePartnerId === GREETERS_CHAT_ID ? 'Greeters Chat' : 'Chat',
                    body
                });
                if (out && out.ok) {
                    lastStreamSig = '';
                    await refresh();
                } else {
                    if (tempRow) tempRow.remove();
                    if (replyInp) replyInp.value = body;
                    showNotice((out && out.error) || 'Could not send message.');
                }
            } catch (_) {
                if (tempRow) tempRow.remove();
                if (replyInp) replyInp.value = body;
                showNotice('Network error — could not send message.');
            }
        });

        window.addEventListener('woodson:authchange', () => init());
        init();
    });
})();
