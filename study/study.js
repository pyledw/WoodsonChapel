/**
 * Woodson Bible Basics — Standalone Mobile-First Study App Controller (V3)
 * Google OAuth authentication + Full Overall Leaderboard + Characters of the Bible + 66 Books Key Points.
 */
(function () {
    'use strict';

    var DATA = window.WOODSON_STUDY_DATA;
    var EXTRA = window.WOODSON_STUDY_EXTRA;
    var PILLARS = window.WOODSON_STUDY_PILLARS || { questions: [] };
    var LESSER = window.WOODSON_STUDY_LESSER || { questions: [] };
    var MORE = window.WOODSON_STUDY_MORE || { questions: [] };
    var EXPERT = window.WOODSON_STUDY_EXPERT || { questions: [] };
    var PACK = window.WOODSON_STUDY_PACK || { questions: [] };
    var EXPANDED = window.WOODSON_STUDY_EXPANDED || { questions: [] };
    var HARD_EXPERT = window.WOODSON_STUDY_HARD_EXPERT || { questions: [] };
    var TIERED = window.WOODSON_STUDY_TIERED || { questions: [] };
    var PACK1 = window.WOODSON_PACK_1 || { questions: [] };
    var PACK2 = window.WOODSON_PACK_2 || { questions: [] };
    var PACK3 = window.WOODSON_PACK_3 || { questions: [] };
    var PACK4 = window.WOODSON_PACK_4 || { questions: [] };
    var PACK5 = window.WOODSON_PACK_5 || { questions: [] };
    var PACK6 = window.WOODSON_PACK_6 || { questions: [] };
    var PACK7 = window.WOODSON_PACK_7 || { questions: [] };
    var PACK8 = window.WOODSON_PACK_8 || { questions: [] };
    var PACK9 = window.WOODSON_PACK_9 || { questions: [] };
    var SERMON = window.WOODSON_SERMON || { meta: { title: "Last Week's Sermon" }, questions: [] };
    if (!DATA || !EXTRA) return;

    var STORAGE_PROG = 'woodson_study_guest_progress_v3';
    var STORAGE_GUEST_NAME = 'woodson_study_guest_name_v1';
    var STORAGE_SESSIONS = 'woodson_study_sessions_v1';
    var STORAGE_DAILY_DONE = 'woodson_study_daily_done_v1';
    var STORAGE_REMINDER = 'woodson_study_reminder_v1';
    var STORAGE_CACHED_USER = 'woodson_study_cached_user_v1';
    var STORAGE_LAST_SYNCED = 'woodson_study_last_synced_v1';
    var STORAGE_PENDING_SYNC = 'woodson_study_pending_sync_v1';
    var STORAGE_CACHED_LB = 'woodson_study_cached_lb_v1';

    var DAILY_ONCE_MODES = ['sermon', 'all', 'lightning', 'survival', 'daily', 'bookpoints'];

    function isDailyOnceArenaMode(unitId, levelKey) {
        return !levelKey && DAILY_ONCE_MODES.indexOf(unitId) !== -1;
    }

    function getTodayDateKey() {
        var d = new Date();
        return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    }

    function loadDailyDoneMap() {
        var today = getTodayDateKey();
        var modes = {};
        if (progress && progress.dailyDoneDate === today && Array.isArray(progress.dailyDoneModes)) {
            progress.dailyDoneModes.forEach(function (k) {
                if (k) modes[k] = true;
            });
        }
        if (!authUser) {
            try {
                var raw = localStorage.getItem(STORAGE_DAILY_DONE);
                if (raw) {
                    var parsed = JSON.parse(raw);
                    if (parsed && parsed.date === today && parsed.modes) {
                        Object.keys(parsed.modes).forEach(function (k) {
                            if (parsed.modes[k]) modes[k] = true;
                        });
                    }
                }
            } catch (e) {}
        }
        return modes;
    }

    function isDailyModeDone(modeKey) {
        if (!modeKey) return false;
        return !!loadDailyDoneMap()[modeKey];
    }

    function markDailyModeDone(modeKey) {
        if (!modeKey) return;
        var today = getTodayDateKey();
        if (progress) {
            if (progress.dailyDoneDate !== today || !Array.isArray(progress.dailyDoneModes)) {
                progress.dailyDoneDate = today;
                progress.dailyDoneModes = [];
            }
            if (progress.dailyDoneModes.indexOf(modeKey) === -1) {
                progress.dailyDoneModes.push(modeKey);
            }
        }
        if (!authUser) {
            try {
                var modes = loadDailyDoneMap();
                modes[modeKey] = true;
                localStorage.setItem(STORAGE_DAILY_DONE, JSON.stringify({
                    date: today,
                    modes: modes
                }));
            } catch (e) {}
        }
        updateDailyModeHighlights();
    }

    function dateKeyOffset(daysAgo) {
        var d = new Date();
        d.setDate(d.getDate() - daysAgo);
        return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    }

    function recordDailyActivity(awardFreeze) {
        if (!Array.isArray(progress.activeDates)) progress.activeDates = [];
        if (!Array.isArray(progress.frozenDates)) progress.frozenDates = [];
        var today = dateKeyOffset(0);
        var yesterday = dateKeyOffset(1);
        var twoDaysAgo = dateKeyOffset(2);

        if (progress.activeDates.indexOf(today) === -1) {
            progress.activeDates.push(today);
            if (progress.activeDates.length > 60) progress.activeDates = progress.activeDates.slice(-60);
        }

        // Auto-apply a Streak Freeze if yesterday was missed but 2 days ago was active
        if (
            progress.activeDates.indexOf(yesterday) === -1 &&
            progress.frozenDates.indexOf(yesterday) === -1 &&
            (progress.activeDates.indexOf(twoDaysAgo) !== -1 || progress.frozenDates.indexOf(twoDaysAgo) !== -1) &&
            (progress.streakFreezes || 0) > 0
        ) {
            progress.streakFreezes = Math.max(0, (progress.streakFreezes || 0) - 1);
            progress.frozenDates.push(yesterday);
            if (progress.frozenDates.length > 60) progress.frozenDates = progress.frozenDates.slice(-60);
        }

        // Recalculate consecutive daily streak walking backward from today
        var streak = 0;
        for (var d = 0; d < 60; d++) {
            var k = dateKeyOffset(d);
            if (progress.activeDates.indexOf(k) !== -1 || progress.frozenDates.indexOf(k) !== -1) {
                streak += 1;
            } else {
                break;
            }
        }
        progress.dailyStreak = streak;
        if (streak > (progress.bestDailyStreak || 0)) {
            progress.bestDailyStreak = streak;
        }

        if (awardFreeze && (progress.streakFreezes || 0) < 5) {
            progress.streakFreezes = (progress.streakFreezes || 0) + 1;
        }
    }

    function renderStreakCalendar() {
        var countEl = document.getElementById('dailyStreakCount');
        var bestEl = document.getElementById('bestDailyStreakLabel');
        var freezeEl = document.getElementById('streakFreezeCount');
        var gridEl = document.getElementById('streakCalGrid');
        if (!gridEl) return;

        var ds = progress.dailyStreak || 0;
        var bds = progress.bestDailyStreak || 0;
        var frz = progress.streakFreezes || 0;
        if (countEl) countEl.textContent = '🔥 ' + ds + '-Day Streak';
        if (bestEl) bestEl.textContent = 'Best: ' + bds + ' day' + (bds === 1 ? '' : 's');
        if (freezeEl) freezeEl.textContent = '❄️ ' + frz + ' Freeze' + (frz === 1 ? '' : 's');

        var active = Array.isArray(progress.activeDates) ? progress.activeDates : [];
        var frozen = Array.isArray(progress.frozenDates) ? progress.frozenDates : [];
        var dayLetters = ['S', 'M', 'T', 'W', 'T', 'F', 'S'];
        gridEl.innerHTML = '';

        for (var i = 13; i >= 0; i--) {
            var dt = new Date();
            dt.setDate(dt.getDate() - i);
            var key = dt.getFullYear() + '-' + String(dt.getMonth() + 1).padStart(2, '0') + '-' + String(dt.getDate()).padStart(2, '0');
            var isToday = (i === 0);
            var isActive = active.indexOf(key) !== -1;
            var isFrozen = !isActive && frozen.indexOf(key) !== -1;

            var cell = document.createElement('div');
            cell.className = 'streak-day' + (isActive ? ' is-active' : (isFrozen ? ' is-frozen' : '')) + (isToday ? ' is-today' : '');
            cell.title = key + (isActive ? ' — Studied' : (isFrozen ? ' — Protected by Streak Freeze' : ''));
            cell.innerHTML =
                '<span class="streak-day-lbl">' + dayLetters[dt.getDay()] + '</span>' +
                '<span class="streak-day-num">' + (isActive ? '🔥' : (isFrozen ? '❄️' : dt.getDate())) + '</span>';
            gridEl.appendChild(cell);
        }
    }

    function updateDailyModeHighlights() {
        var done = loadDailyDoneMap();
        var map = [
            { id: 'startLastSermonBtn', key: 'sermon', lockWhenDone: true },
            { id: 'startQuickMixBtn', key: 'all', lockWhenDone: true },
            { id: 'startLightningBtn', key: 'lightning', lockWhenDone: true },
            { id: 'startSurvivalBtn', key: 'survival', lockWhenDone: true },
            { id: 'startDailyChallengeBtn', key: 'daily', lockWhenDone: true },
            { id: 'startBookPointsQuizBtn', key: 'bookpoints', lockWhenDone: true },
            { id: 'churchCheckInBtn', key: 'checkin', lockWhenDone: false }
        ];
        map.forEach(function (item) {
            var btn = document.getElementById(item.id);
            if (!btn) return;
            if (!btn.hasAttribute('data-base-title')) {
                btn.setAttribute('data-base-title', btn.getAttribute('title') || '');
            }
            var isDone = !!done[item.key];
            btn.classList.toggle('is-done-today', isDone);
            btn.setAttribute('data-done-today', isDone ? 'true' : 'false');
            if (item.lockWhenDone) {
                btn.disabled = isDone;
                btn.setAttribute('aria-disabled', isDone ? 'true' : 'false');
                if (isDone) {
                    btn.title = 'Completed today — resets tomorrow!';
                } else {
                    var baseTitle = btn.getAttribute('data-base-title') || '';
                    if (baseTitle) btn.title = baseTitle;
                    else btn.removeAttribute('title');
                }
            }
        });
    }

    function loadSavedSessions() {
        try {
            var raw = localStorage.getItem(STORAGE_SESSIONS);
            if (!raw) return {};
            var parsed = JSON.parse(raw);
            return (parsed && typeof parsed === 'object') ? parsed : {};
        } catch (e) {
            return {};
        }
    }

    function saveSessionState(unitId, levelKey) {
        if (!unitId || !levelKey || unitId === 'lightning' || unitId === 'survival' || unitId === 'daily' || unitId === 'all') return;
        try {
            var all = loadSavedSessions();
            all[unitId + '_' + levelKey] = {
                queue: quizQueue,
                idx: quizIdx,
                score: quizScore,
                initialTotal: quizInitialTotal,
                wrongCount: quizWrongCount,
                roundXp: quizRoundXp,
                combo: quizCombo,
                updatedAt: Date.now()
            };
            localStorage.setItem(STORAGE_SESSIONS, JSON.stringify(all));
        } catch (e) {}
    }

    function clearSessionState(unitId, levelKey) {
        if (!unitId || !levelKey) return;
        try {
            var all = loadSavedSessions();
            delete all[unitId + '_' + levelKey];
            localStorage.setItem(STORAGE_SESSIONS, JSON.stringify(all));
        } catch (e) {}
    }

    function getSavedSession(unitId, levelKey) {
        if (!unitId || !levelKey) return null;
        var all = loadSavedSessions();
        var s = all[unitId + '_' + levelKey];
        if (!s || !Array.isArray(s.queue) || s.idx >= s.queue.length) return null;
        return s;
    }

    function getGuestName() {
        try {
            var existing = localStorage.getItem(STORAGE_GUEST_NAME);
            if (existing) return existing;
            var num = Math.floor(1000 + Math.random() * 9000);
            var label = 'Guest ' + num;
            localStorage.setItem(STORAGE_GUEST_NAME, label);
            return label;
        } catch (e) {
            return 'Guest 1001';
        }
    }
    var ALL_QUESTIONS = DATA.questions.concat(
        EXTRA.characterQuestions || [],
        PILLARS.questions || [],
        LESSER.questions || [],
        MORE.questions || [],
        EXPERT.questions || [],
        PACK.questions || [],
        EXPANDED.questions || [],
        HARD_EXPERT.questions || [],
        TIERED.questions || [],
        PACK1.questions || [],
        PACK2.questions || [],
        PACK3.questions || [],
        PACK4.questions || [],
        PACK5.questions || [],
        PACK6.questions || [],
        PACK7.questions || [],
        PACK8.questions || [],
        PACK9.questions || []
    );

    // Filter out unrealistic same-book Chapter:Verse guessing questions and deduplicate prompts
    (function filterAndCleanQuestions() {
        var seenPrompts = {};
        ALL_QUESTIONS = ALL_QUESTIONS.filter(function (q) {
            if (!q || !q.q || !q.q.en) return false;
            var norm = q.q.en.toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim();
            if (seenPrompts[norm]) return false;
            var opts = (q.options && Array.isArray(q.options.en)) ? q.options.en : [];
            var verseBooks = opts.map(function (o) {
                var m = String(o).match(/^([1-3]?\s?[A-Za-z]+)\s+\d+:\d+/);
                return m ? m[1].trim().toLowerCase() : null;
            }).filter(Boolean);
            if (verseBooks.length >= 3) {
                var uniq = {};
                verseBooks.forEach(function (b) { uniq[b] = true; });
                if (Object.keys(uniq).length === 1) return false; // Drop same-book Ch:V guessing
            }
            seenPrompts[norm] = true;
            return true;
        });
    })();

    // Keep each question's genuine difficulty tier (only assign default Medium=2 if untagged)
    ALL_QUESTIONS.forEach(function (q) {
        if (!q.tier) q.tier = 2;
    });

    var DIFFICULTY_LEVELS = [
        { key: 'easy', label: 'Easy', tier: 1 },
        { key: 'medium', label: 'Medium', tier: 2 },
        { key: 'hard', label: 'Hard', tier: 3 },
        { key: 'expert', label: 'Expert', tier: 4 }
    ];
    var PACK_SIZE = 15;

    function getLevelPoolForUnit(unitId, levelKey) {
        var lvlObj = DIFFICULTY_LEVELS.filter(function (l) { return l.key === levelKey; })[0];
        var tier = lvlObj ? lvlObj.tier : 1;
        if (unitId === 'sermon') {
            quizQueue = (SERMON.questions || []).slice();
        } else if (unitId === 'bookpoints') {
            var allBooks = EXTRA.booksKeyPoints || [];
            if (tier === 1) return allBooks;
            if (tier === 2) return allBooks.filter(function (b) { return COMMON_BOOKS.indexOf(b.book) !== -1; });
            return allBooks.filter(function (b) { return COMMON_BOOKS.indexOf(b.book) === -1; });
        }
        var catPool = ALL_QUESTIONS.filter(function (q) { return q.cat === unitId; });
        var tierPool = catPool.filter(function (q) { return (q.tier || 2) === tier; });
        return tierPool.length > 0 ? tierPool : catPool;
    }

    function getPackCountForLevel(unitId, levelKey) {
        var pool = getLevelPoolForUnit(unitId, levelKey);
        return Math.max(1, Math.ceil(pool.length / PACK_SIZE));
    }

    function isPackCompleted(unitId, levelKey, packIdx) {
        return progress.completedUnits.indexOf(unitId + '_' + levelKey + '_p' + (packIdx + 1)) !== -1;
    }

    function getNextPackIndex(unitId, levelKey) {
        var totalPacks = getPackCountForLevel(unitId, levelKey);
        for (var i = 0; i < totalPacks; i++) {
            if (!isPackCompleted(unitId, levelKey, i)) return i;
        }
        return 0;
    }

    var UNIT_META = [
        { id: 'bookpoints', icon: '&#128218;', title: '66 Books of the Bible', desc: 'OT/NT, sections, book order, topics, authors & deep details' },
        { id: 'jesus', icon: '&#10013;', title: 'Life & Teachings of Jesus', desc: 'Gospels, miracles, parables & the resurrection' },
        { id: 'ot', icon: '&#127757;', title: 'Old Testament Story', desc: 'Creation, Noah, Abraham, Moses, David & Prophets' },
        { id: 'miracles', icon: '&#10024;', title: 'Miracles & Parables', desc: 'Water to wine, Good Samaritan, Prodigal Son & Mount Carmel' },
        { id: 'lesser', icon: '&#128269;', title: 'Lesser Known Facts', desc: 'Rarely studied passages — Moses on the road to Egypt, Ehud, Eutychus & more' },
        { id: 'paul', icon: '&#9973;', title: 'Life of Paul & Journeys', desc: 'Damascus Road, missionary journeys, Ephesus, Rome & Roman trial' },
        { id: 'judges', icon: '&#128737;', title: 'Joshua, Judges & Conquest', desc: 'Jericho, Rahab, Gideon’s 300, Samson, Deborah & Caleb' },
        { id: 'covenants', icon: '&#128591;', title: 'Sermons, Prayers & Covenants', desc: 'Noah’s rainbow, Sinai, Beatitudes, Davidic & New Covenants' },
        { id: 'revelation', icon: '&#128293;', title: 'Revelation & Prophecy', desc: 'Seven churches of Asia, Alpha & Omega, Lamb & New Jerusalem' },
        { id: 'women', icon: '&#127801;', title: 'Women of the Bible', desc: 'Ruth, Esther, Deborah, Abigail, Lydia, Priscilla & Phoebe' },
        { id: 'wisdom', icon: '&#128214;', title: 'Psalms & Wisdom', desc: 'Proverbs, Job, Ecclesiastes, Psalm 23, Psalm 51 & Psalm 119' },
        { id: 'geography', icon: '&#129517;', title: 'Geography & Journeys', desc: 'Jordan River, Damascus Road, Capernaum, Malta, Antioch & Mount Nebo' },
        { id: 'prophets', icon: '&#128081;', title: 'Prophets & Kings', desc: 'Saul, Solomon, Elijah, Isaiah, Daniel, Jeremiah & Jonah' },
        { id: 'church', icon: '&#128293;', title: 'The Early Church', desc: 'Acts, Pentecost, Stephen, Cornelius & the Fruit of the Spirit' },
        { id: 'characters', icon: '&#128101;', title: 'Characters of the Bible', desc: 'Foundational figures & deeper cuts like Melchizedek, Lydia & Onesimus' },
        { id: 'worship', icon: '&#127926;', title: 'Worship & Church Life', desc: 'Five acts of worship, Lord’s Supper, singing, elders & deacons' },
        { id: 'pillars', icon: '&#127963;', title: 'Pillars of the Faith', desc: 'Plan of Salvation, Scripture authority, one church & Christ as Head' },
        { id: 'books', icon: '&#128214;', title: 'How the Bible is Built', desc: '66 books, Old & New Testaments, and divisions' },
        { id: 'verses', icon: '&#128220;', title: 'Core Verses & People', desc: 'John 3:16, Psalm 23, 2 Timothy 3:16 & key figures' }
    ];

    var LEVEL_TITLES = ['Seeker', 'Explorer', 'Student', 'Disciple', 'Scholar', 'Bible Master'];

    function defaultProgress() {
        return {
            xp: 0,
            answered: 0,
            correct: 0,
            streak: 0,
            bestStreak: 0,
            perfectRounds: 0,
            booksSorted: 0,
            booksStudied: [],
            completedUnits: [],
            answeredCorrectIds: [],
            studiedIds: [],
            dailyStreak: 0,
            bestDailyStreak: 0,
            streakFreezes: 0,
            activeDates: [],
            frozenDates: [],
            dailyDoneDate: '',
            dailyDoneModes: []
        };
    }

    var authUser = null; // { id, name, picture } when signed in via OAuth
    var progress = defaultProgress();
    var isFlushingOfflineSync = false;

    function normalizeProgress(raw) {
        var p = Object.assign(defaultProgress(), raw || {});
        if (!Array.isArray(p.completedUnits)) p.completedUnits = [];
        if (!Array.isArray(p.booksStudied)) p.booksStudied = [];
        if (!Array.isArray(p.answeredCorrectIds)) p.answeredCorrectIds = [];
        if (!Array.isArray(p.studiedIds)) p.studiedIds = [];
        if (!Array.isArray(p.activeDates)) p.activeDates = [];
        if (!Array.isArray(p.frozenDates)) p.frozenDates = [];
        if (!Array.isArray(p.dailyDoneModes)) p.dailyDoneModes = [];
        return p;
    }

    function unionStringArrays(a, b) {
        var out = [];
        var seen = {};
        (Array.isArray(a) ? a : []).concat(Array.isArray(b) ? b : []).forEach(function (v) {
            var s = String(v || '');
            if (s && !seen[s]) {
                seen[s] = true;
                out.push(s);
            }
        });
        return out;
    }

    function mergeProgressClient(serverRaw, localRaw, baseRaw) {
        var srv = normalizeProgress(serverRaw);
        var loc = normalizeProgress(localRaw);
        var base = baseRaw ? normalizeProgress(baseRaw) : null;

        function mergeCounter(field) {
            var sVal = Number(srv[field] || 0);
            var lVal = Number(loc[field] || 0);
            if (base) {
                var delta = Math.max(0, lVal - Number(base[field] || 0));
                return Math.max(sVal, lVal, sVal + delta);
            }
            return Math.max(sVal, lVal);
        }

        var dailyDate = srv.dailyDoneDate || '';
        var dailyModes = srv.dailyDoneModes.slice();
        if (loc.dailyDoneDate && loc.dailyDoneDate > dailyDate) {
            dailyDate = loc.dailyDoneDate;
            dailyModes = loc.dailyDoneModes.slice();
        } else if (loc.dailyDoneDate && loc.dailyDoneDate === dailyDate) {
            dailyModes = unionStringArrays(srv.dailyDoneModes, loc.dailyDoneModes);
        }

        return normalizeProgress({
            xp: mergeCounter('xp'),
            answered: mergeCounter('answered'),
            correct: mergeCounter('correct'),
            streak: Math.max(srv.streak || 0, loc.streak || 0),
            bestStreak: Math.max(srv.bestStreak || 0, loc.bestStreak || 0),
            perfectRounds: mergeCounter('perfectRounds'),
            booksSorted: mergeCounter('booksSorted'),
            booksStudied: unionStringArrays(srv.booksStudied, loc.booksStudied),
            completedUnits: unionStringArrays(srv.completedUnits, loc.completedUnits),
            answeredCorrectIds: unionStringArrays(srv.answeredCorrectIds, loc.answeredCorrectIds),
            studiedIds: unionStringArrays(srv.studiedIds, loc.studiedIds),
            dailyStreak: Math.max(srv.dailyStreak || 0, loc.dailyStreak || 0),
            bestDailyStreak: Math.max(srv.bestDailyStreak || 0, loc.bestDailyStreak || 0),
            streakFreezes: Math.max(srv.streakFreezes || 0, loc.streakFreezes || 0),
            activeDates: unionStringArrays(srv.activeDates, loc.activeDates),
            frozenDates: unionStringArrays(srv.frozenDates, loc.frozenDates),
            dailyDoneDate: dailyDate,
            dailyDoneModes: dailyModes
        });
    }

    function saveCachedUser(user) {
        try {
            if (user) localStorage.setItem(STORAGE_CACHED_USER, JSON.stringify(user));
            else localStorage.removeItem(STORAGE_CACHED_USER);
        } catch (e) {}
    }

    function loadCachedUser() {
        try {
            var raw = localStorage.getItem(STORAGE_CACHED_USER);
            return raw ? JSON.parse(raw) : null;
        } catch (e) {
            return null;
        }
    }

    function saveLastSyncedProgress(prog) {
        try {
            if (prog) localStorage.setItem(STORAGE_LAST_SYNCED, JSON.stringify(normalizeProgress(prog)));
            else localStorage.removeItem(STORAGE_LAST_SYNCED);
        } catch (e) {}
    }

    function loadLastSyncedProgress() {
        try {
            var raw = localStorage.getItem(STORAGE_LAST_SYNCED);
            return raw ? normalizeProgress(JSON.parse(raw)) : null;
        } catch (e) {
            return null;
        }
    }

    function loadPendingSync() {
        try {
            var raw = localStorage.getItem(STORAGE_PENDING_SYNC);
            return raw ? JSON.parse(raw) : null;
        } catch (e) {
            return null;
        }
    }

    function markPendingSync() {
        try {
            var existing = loadPendingSync();
            var base = (existing && existing.base) ? existing.base : (loadLastSyncedProgress() || normalizeProgress(progress));
            localStorage.setItem(STORAGE_PENDING_SYNC, JSON.stringify({
                pending: true,
                base: base,
                updatedAt: Date.now()
            }));
        } catch (e) {}
        if ('serviceWorker' in navigator && 'SyncManager' in window) {
            navigator.serviceWorker.ready.then(function (reg) {
                if (reg && reg.sync) reg.sync.register('woodson-progress-sync').catch(function () {});
            }).catch(function () {});
        }
        updateOfflineStatusBanner();
    }

    function clearPendingSync() {
        try { localStorage.removeItem(STORAGE_PENDING_SYNC); } catch (e) {}
        updateOfflineStatusBanner();
    }

    function updateOfflineStatusBanner() {
        var el = document.getElementById('offlineStatusBanner');
        if (!el) return;
        var pending = loadPendingSync();
        var isOffline = (typeof navigator !== 'undefined' && navigator.onLine === false);
        if (isOffline) {
            el.className = 'offline-status-banner';
            el.textContent = pending && pending.pending
                ? 'Offline Mode — progress saved on this device and will sync automatically when back online.'
                : 'Offline Mode — all Bible Basics questions are available offline.';
            el.hidden = false;
        } else if (isFlushingOfflineSync || (pending && pending.pending && authUser)) {
            el.className = 'offline-status-banner is-syncing';
            el.textContent = 'Syncing your offline progress with the server...';
            el.hidden = false;
        } else {
            el.hidden = true;
        }
    }

    function loadGuestLocal() {
        try {
            var raw = localStorage.getItem(STORAGE_PROG);
            if (raw) {
                progress = normalizeProgress(JSON.parse(raw));
            }
        } catch (e) {}
    }

    function saveGuestLocal() {
        try {
            localStorage.setItem(STORAGE_PROG, JSON.stringify(progress));
        } catch (e) {}
    }

    function syncProgress() {
        saveGuestLocal();
        renderAllProgress();
        if (!authUser) return;

        if (typeof navigator !== 'undefined' && navigator.onLine === false) {
            markPendingSync();
            return;
        }

        var pending = loadPendingSync();
        var shouldMerge = !!(pending && pending.pending);

        fetch('api.php?action=save', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ progress: progress, merge: shouldMerge })
        })
            .then(function (r) {
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.json();
            })
            .then(function (res) {
                if (res && res.ok && res.progress) {
                    progress = normalizeProgress(res.progress);
                    saveGuestLocal();
                    saveLastSyncedProgress(progress);
                    clearPendingSync();
                    renderAllProgress();
                } else {
                    markPendingSync();
                }
            })
            .catch(function () {
                markPendingSync();
            });
    }

    function flushOfflineSyncIfNeeded(showToast) {
        if (isFlushingOfflineSync) return Promise.resolve(false);
        if (typeof navigator !== 'undefined' && navigator.onLine === false) {
            updateOfflineStatusBanner();
            return Promise.resolve(false);
        }
        var pending = loadPendingSync();
        if (!pending || !pending.pending) {
            updateOfflineStatusBanner();
            return Promise.resolve(false);
        }
        isFlushingOfflineSync = true;
        updateOfflineStatusBanner();

        var localSnapshot = normalizeProgress(progress);
        return fetch('api.php?action=me', { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (meRes) {
                if (!meRes || !meRes.ok || !meRes.authenticated || !meRes.user) {
                    isFlushingOfflineSync = false;
                    updateOfflineStatusBanner();
                    return false;
                }
                authUser = meRes.user;
                saveCachedUser(authUser);
                var merged = mergeProgressClient(meRes.progress || {}, localSnapshot, pending.base || null);
                progress = merged;
                saveGuestLocal();
                return fetch('api.php?action=save', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ progress: merged, merge: true })
                })
                    .then(function (r) { return r.json(); })
                    .then(function (saveRes) {
                        isFlushingOfflineSync = false;
                        if (saveRes && saveRes.ok && saveRes.progress) {
                            progress = normalizeProgress(saveRes.progress);
                            saveGuestLocal();
                            saveLastSyncedProgress(progress);
                            clearPendingSync();
                            renderAllProgress();
                            loadLeaderboard();
                            if (showToast && typeof showCornerToast === 'function') {
                                showCornerToast('✓ Back online — progress synced!', true);
                            }
                            return true;
                        }
                        updateOfflineStatusBanner();
                        return false;
                    });
            })
            .catch(function () {
                isFlushingOfflineSync = false;
                updateOfflineStatusBanner();
                return false;
            });
    }

    function warmOfflineResourcesInBackground() {
        if (typeof navigator !== 'undefined' && navigator.onLine === false) return;
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.ready.then(function (reg) {
                if (reg && reg.active) {
                    reg.active.postMessage({ type: 'WARM_OFFLINE_CACHE' });
                }
            }).catch(function () {});
        }
    }

    window.addEventListener('online', function () {
        updateOfflineStatusBanner();
        warmOfflineResourcesInBackground();
        flushOfflineSyncIfNeeded(true).then(function (synced) {
            if (!synced) {
                fetchMe();
                loadLeaderboard();
            }
        });
    });

    window.addEventListener('offline', function () {
        updateOfflineStatusBanner();
    });

    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.addEventListener('message', function (ev) {
            if (ev.data && ev.data.type === 'TRIGGER_PROGRESS_SYNC') {
                flushOfflineSyncIfNeeded(false);
            }
        });
    }

    // --- OAuth Session Check & Google Identity Services ---
    function fetchMe() {
        loadGuestLocal();
        var cachedUser = loadCachedUser();
        var pending = loadPendingSync();

        return fetch('api.php?action=me', { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (res && res.ok && res.authenticated && res.user) {
                    authUser = res.user;
                    saveCachedUser(authUser);
                    var serverProg = normalizeProgress(res.progress || {});
                    if (pending && pending.pending) {
                        progress = mergeProgressClient(serverProg, progress, pending.base || null);
                        saveGuestLocal();
                        renderAllProgress();
                        flushOfflineSyncIfNeeded(true);
                    } else {
                        progress = serverProg;
                        saveGuestLocal();
                        saveLastSyncedProgress(progress);
                        renderAllProgress();
                    }
                } else {
                    authUser = null;
                    saveCachedUser(null);
                    loadGuestLocal();
                    renderAllProgress();
                }
                updateOfflineStatusBanner();
                return res;
            })
            .catch(function () {
                // Offline fallback: restore cached signed-in user & local progress seamlessly
                if (cachedUser) {
                    authUser = cachedUser;
                }
                loadGuestLocal();
                renderAllProgress();
                updateOfflineStatusBanner();
                return { ok: true, offline: true, authenticated: !!authUser, user: authUser, progress: progress };
            });
    }

    // --- Standalone Auth (Login / Register / Logout) ---
    var authMode = 'login';
    var authForm = document.getElementById('authForm');
    var authTabLogin = document.getElementById('authTabLogin');
    var authTabRegister = document.getElementById('authTabRegister');
    var authDisplayNameWrap = document.getElementById('authDisplayNameWrap');
    var authEmailWrap = document.getElementById('authEmailWrap');
    var authEmailInput = document.getElementById('authEmail');
    var authUsernameLabel = document.getElementById('authUsernameLabel');
    var authConfirmWrap = document.getElementById('authConfirmWrap');
    var authSubmitBtn = document.getElementById('authSubmitBtn');
    var authPasswordInput = document.getElementById('authPassword');
    var authConfirmInput = document.getElementById('authConfirmPassword');
    var authModalTitle = document.getElementById('authModalTitle');
    var authSwitchPrompt = document.getElementById('authSwitchPrompt');
    var authSwitchBtn = document.getElementById('authSwitchBtn');

    function setAuthMode(mode) {
        authMode = mode === 'register' ? 'register' : 'login';
        var isRegister = authMode === 'register';
        if (authTabLogin) {
            authTabLogin.classList.toggle('is-active', !isRegister);
            authTabLogin.setAttribute('aria-selected', isRegister ? 'false' : 'true');
        }
        if (authTabRegister) {
            authTabRegister.classList.toggle('is-active', isRegister);
            authTabRegister.setAttribute('aria-selected', isRegister ? 'true' : 'false');
        }
        if (authDisplayNameWrap) authDisplayNameWrap.hidden = !isRegister;
        if (authEmailWrap) authEmailWrap.hidden = !isRegister;
        if (authEmailInput) authEmailInput.required = isRegister;
        if (authUsernameLabel) authUsernameLabel.textContent = isRegister ? 'Username' : 'Email or Username';
        if (authConfirmWrap) authConfirmWrap.hidden = !isRegister;
        if (authConfirmInput) authConfirmInput.required = isRegister;
        if (authModalTitle) authModalTitle.textContent = isRegister ? 'Create Your Account' : 'Welcome to Bible Basics';
        if (authSubmitBtn) authSubmitBtn.textContent = isRegister ? 'Sign Up' : 'Sign In';
        if (authSwitchPrompt) authSwitchPrompt.textContent = isRegister ? 'Already have an account?' : "Don't have an account?";
        if (authSwitchBtn) authSwitchBtn.textContent = isRegister ? 'Sign in' : 'Sign up';
        if (authPasswordInput) authPasswordInput.setAttribute('autocomplete', isRegister ? 'new-password' : 'current-password');
        var errEl = document.getElementById('loginError');
        if (errEl) errEl.hidden = true;
    }

    if (authTabLogin) authTabLogin.addEventListener('click', function () { setAuthMode('login'); });
    if (authTabRegister) authTabRegister.addEventListener('click', function () { setAuthMode('register'); });
    if (authSwitchBtn) authSwitchBtn.addEventListener('click', function () {
        setAuthMode(authMode === 'login' ? 'register' : 'login');
    });
    setAuthMode('login');

    function handleAuthSubmit(e) {
        e.preventDefault();
        var errEl = document.getElementById('loginError');
        if (errEl) errEl.hidden = true;

        var username = (document.getElementById('authUsername').value || '').trim();
        var email = (document.getElementById('authEmail') ? document.getElementById('authEmail').value : '').trim();
        var displayName = (document.getElementById('authDisplayName').value || '').trim();
        var password = document.getElementById('authPassword').value || '';
        var confirmPw = document.getElementById('authConfirmPassword').value || '';

        if (authMode === 'register' && password !== confirmPw) {
            showLoginError('Passwords do not match.');
            return;
        }

        if (authSubmitBtn) authSubmitBtn.disabled = true;
        var endpoint = authMode === 'register' ? 'api.php?action=register' : 'api.php?action=login';
        var payload = authMode === 'register'
            ? { username: username, email: email, display_name: displayName || username, password: password, progress: progress }
            : { username: username, password: password };

        fetch(endpoint, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (!res || !res.ok) {
                    throw new Error((res && res.error) || 'Authentication failed.');
                }
                authUser = res.user;
                saveCachedUser(authUser);
                progress = normalizeProgress(res.progress || {});
                saveGuestLocal();
                saveLastSyncedProgress(progress);
                clearPendingSync();
                renderAllProgress();
                closeLoginModal();
                ensurePushSubscribedOnLogin();
                loadMailbox();
                loadLeaderboard();
                if (authForm) authForm.reset();
            })
            .catch(function (err) {
                showLoginError(err.message || 'Could not sign in. Please try again.');
            })
            .finally(function () {
                if (authSubmitBtn) authSubmitBtn.disabled = false;
            });
    }

    if (authForm) authForm.addEventListener('submit', handleAuthSubmit);

    function signOutUser() {
        fetch('api.php?action=logout', { method: 'POST', credentials: 'same-origin' })
            .finally(function () {
                authUser = null;
                saveCachedUser(null);
                saveLastSyncedProgress(null);
                clearPendingSync();
                progress = defaultProgress();
                saveGuestLocal();
                renderAllProgress();
                loadLeaderboard();
            });
    }

    function showLoginError(msg) {
        var el = document.getElementById('loginError');
        if (el) {
            el.textContent = msg;
            el.hidden = false;
        }
    }

    // --- Overall Leaderboard (ALL tracked users) ---
    var selectedLeaderboardGroupId = 0;

    function renderLeaderboardPayload(res, isOfflineCache) {
        var box = document.getElementById('leaderboardList');
        var meta = document.getElementById('leaderboardTotalMeta');
        var pillsWrap = document.getElementById('leaderboardGroupPills');
        if (!box) return;

        if (pillsWrap && res && res.ok) {
            var avail = Array.isArray(res.availableGroups) ? res.availableGroups : [];
            if (avail.length > 0) {
                pillsWrap.hidden = false;
                pillsWrap.innerHTML = '';
                var allBtn = document.createElement('button');
                allBtn.type = 'button';
                allBtn.className = 'filter-pill' + (selectedLeaderboardGroupId === 0 ? ' is-active' : '');
                allBtn.textContent = 'Overall';
                allBtn.addEventListener('click', function () {
                    selectedLeaderboardGroupId = 0;
                    loadLeaderboard();
                });
                pillsWrap.appendChild(allBtn);

                avail.forEach(function (g) {
                    var gBtn = document.createElement('button');
                    gBtn.type = 'button';
                    gBtn.className = 'filter-pill' + (selectedLeaderboardGroupId === g.id ? ' is-active' : '');
                    gBtn.textContent = g.name;
                    gBtn.addEventListener('click', function () {
                        selectedLeaderboardGroupId = g.id;
                        loadLeaderboard();
                    });
                    pillsWrap.appendChild(gBtn);
                });
            } else {
                pillsWrap.hidden = true;
            }
        }

        if (!res || !res.ok || !res.leaders || !res.leaders.length) {
            if (meta) meta.textContent = res && res.groupName ? ('Group: ' + res.groupName + ' · No members with XP yet.') : 'No tracked learners yet — sign in to be #1!';
            box.innerHTML = '<p class="leaderboard-empty">Sign in and earn XP to appear on this leaderboard!</p>';
            return;
        }
        if (meta) {
            var scopeText = res.groupName ? ('Group: ' + res.groupName + ' · ') : 'Overall · ';
            meta.textContent = scopeText + res.totalUsers + ' tracked learner' + (res.totalUsers === 1 ? '' : 's') + ' ranked by XP.' + (isOfflineCache ? ' (Cached offline)' : '');
        }
        box.innerHTML = '';
        res.leaders.forEach(function (row) {
            var div = document.createElement('div');
            div.className = 'lb-row' + (row.isMe ? ' is-me' : '');

            var rankText = row.rank <= 3 ? ['&#129351;', '&#129352;', '&#129353;'][row.rank - 1] : ('#' + row.rank);
            var avatarHtml = row.picture
                ? '<img src="' + escapeAttr(row.picture) + '" alt="" referrerpolicy="no-referrer">'
                : escapeHtml((row.username || 'L').charAt(0).toUpperCase());

            div.innerHTML =
                '<span class="lb-rank' + (row.rank <= 3 ? ' top-3' : '') + '">' + rankText + '</span>' +
                '<span class="lb-avatar">' + avatarHtml + '</span>' +
                '<span class="lb-info">' +
                    '<span class="lb-name">' + escapeHtml(row.username) + (row.isMe ? ' (You)' : '') + '</span>' +
                    '<span class="lb-sub">' + row.accuracy + '% acc · &#128293; ' + row.bestStreak + ' · ' + row.booksStudiedCount + '/66 books</span>' +
                '</span>' +
                '<span class="lb-score">' +
                    '<span class="lb-xp">' + row.xp + ' XP</span>' +
                    '<span class="lb-lvl">Lvl ' + row.level + '</span>' +
                '</span>';
            box.appendChild(div);
        });
    }

    function loadLeaderboard() {
        var box = document.getElementById('leaderboardList');
        if (!box) return;

        var url = 'api.php?action=leaderboard' + (selectedLeaderboardGroupId > 0 ? ('&group_id=' + selectedLeaderboardGroupId) : '');
        fetch(url, { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (res && res.ok && selectedLeaderboardGroupId === 0) {
                    try { localStorage.setItem(STORAGE_CACHED_LB, JSON.stringify(res)); } catch (e) {}
                }
                renderLeaderboardPayload(res, false);
            })
            .catch(function () {
                try {
                    var cachedRaw = localStorage.getItem(STORAGE_CACHED_LB);
                    if (cachedRaw) {
                        renderLeaderboardPayload(JSON.parse(cachedRaw), true);
                        return;
                    }
                } catch (e) {}
                box.innerHTML = '<p class="leaderboard-empty">Offline — leaderboard will refresh when you reconnect.</p>';
            });
    }

    function escapeHtml(s) {
        return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }

    function escapeAttr(s) {
        return escapeHtml(s).replace(/"/g, '&quot;');
    }

    // =========================================================================
    // CLICKABLE SCRIPTURE VERSE READER (PUBLIC DOMAIN: WEB & KJV)
    // =========================================================================
    var VERSE_BOOKS_PATTERN =
        '(?:1\\s*Samuel|2\\s*Samuel|1\\s*Kings|2\\s*Kings|1\\s*Chronicles|2\\s*Chronicles|' +
        '1\\s*Corinthians|2\\s*Corinthians|1\\s*Thessalonians|2\\s*Thessalonians|' +
        '1\\s*Timothy|2\\s*Timothy|1\\s*Peter|2\\s*Peter|1\\s*John|2\\s*John|3\\s*John|' +
        '1\\s*Sam|2\\s*Sam|1\\s*Kgs|2\\s*Kgs|1\\s*Chr|2\\s*Chr|1\\s*Cor|2\\s*Cor|' +
        '1\\s*Thess|2\\s*Thess|1\\s*Tim|2\\s*Tim|1\\s*Pet|2\\s*Pet|' +
        'Genesis|Exodus|Leviticus|Numbers|Deuteronomy|Joshua|Judges|Ruth|Ezra|Nehemiah|Esther|' +
        'Job|Psalms|Psalm|Proverbs|Ecclesiastes|Song of Solomon|Isaiah|Jeremiah|Lamentations|' +
        'Ezekiel|Daniel|Hosea|Joel|Amos|Obadiah|Jonah|Micah|Nahum|Habakkuk|Zephaniah|Haggai|' +
        'Zechariah|Malachi|Matthew|Mark|Luke|John|Acts|Romans|Galatians|Ephesians|Philippians|' +
        'Colossians|Titus|Philemon|Hebrews|James|Jude|Revelation|' +
        'Gen|Exod|Exo|Lev|Num|Deut|Josh|Judg|Neh|Esth|Psa|Ps|Prov|Eccl|Isa|Jer|Lam|Ezek|Dan|' +
        'Hos|Mic|Nah|Hab|Zeph|Hag|Zech|Mal|Matt|Rom|Gal|Eph|Phil|Col|Phlm|Heb|Jas|Rev)';

    var VERSE_REGEX = new RegExp('\\b(' + VERSE_BOOKS_PATTERN + ')\\.?\\s+(\\d{1,3}:\\d{1,3}(?:[\\-–—]\\d{1,3})?)', 'gi');

    function linkifyScripture(text) {
        if (!text) return '';
        var str = String(text);
        var out = '';
        var lastIdx = 0;
        VERSE_REGEX.lastIndex = 0;
        var match;
        while ((match = VERSE_REGEX.exec(str)) !== null) {
            out += escapeHtml(str.slice(lastIdx, match.index));
            var fullRef = match[0];
            out += '<button type="button" class="verse-link" data-verse="' + escapeAttr(fullRef) + '" title="Read ' + escapeAttr(fullRef) + '">&#128214; ' + escapeHtml(fullRef) + '</button>';
            lastIdx = VERSE_REGEX.lastIndex;
        }
        out += escapeHtml(str.slice(lastIdx));
        return out;
    }

    var verseOverlay = document.getElementById('verseOverlay');
    var verseModalRef = document.getElementById('verseModalRef');
    var verseModalBody = document.getElementById('verseModalBody');
    var verseModalMeta = document.getElementById('verseModalMeta');
    var verseTransBtns = document.querySelectorAll('.verse-trans-btn');
    var currentVerseRef = '';
    var currentVerseTrans = 'web';
    var verseMemCache = {};

    try {
        var savedTrans = localStorage.getItem('woodson_verse_trans');
        if (savedTrans === 'kjv' || savedTrans === 'web') currentVerseTrans = savedTrans;
    } catch (e) {}

    function updateVerseTransUI() {
        verseTransBtns.forEach(function (b) {
            b.classList.toggle('is-active', b.getAttribute('data-trans') === currentVerseTrans);
        });
    }
    updateVerseTransUI();

    function renderVerseData(data) {
        if (verseModalRef) verseModalRef.textContent = data.reference || currentVerseRef;
        if (verseModalMeta) verseModalMeta.textContent = data.translation_name || 'Public Domain';
        if (!verseModalBody) return;

        if (Array.isArray(data.verses) && data.verses.length) {
            verseModalBody.innerHTML = data.verses.map(function (v) {
                return '<p class="verse-line"><span class="verse-num">' + escapeHtml(v.verse) + '</span>' + escapeHtml((v.text || '').trim()) + '</p>';
            }).join('');
        } else {
            verseModalBody.innerHTML = '<p class="verse-line">' + escapeHtml(data.text || '') + '</p>';
        }
    }

    function openVerseModal(ref) {
        if (!verseOverlay || !ref) return;
        currentVerseRef = ref;
        if (quizAutoAdvanceTimeout) {
            clearTimeout(quizAutoAdvanceTimeout);
            quizAutoAdvanceTimeout = null;
            if (quizUnitId === 'lightning' && quizNextBtn) {
                quizNextBtn.textContent = 'Continue →';
                quizNextBtn.hidden = false;
            }
        }
        updateVerseTransUI();
        if (verseModalRef) verseModalRef.textContent = ref;
        if (verseModalBody) verseModalBody.innerHTML = '<p class="verse-loading">Loading scripture...</p>';
        verseOverlay.hidden = false;

        var cacheKey = ref.toLowerCase() + '|' + currentVerseTrans;
        if (verseMemCache[cacheKey]) {
            renderVerseData(verseMemCache[cacheKey]);
            return;
        }

        fetch('api.php?action=verse&ref=' + encodeURIComponent(ref) + '&translation=' + encodeURIComponent(currentVerseTrans), {
            credentials: 'same-origin'
        })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (!res || !res.ok) {
                    throw new Error((res && res.error) || 'Could not load that verse.');
                }
                verseMemCache[cacheKey] = res;
                if (currentVerseRef === ref) {
                    renderVerseData(res);
                }
            })
            .catch(function (err) {
                if (verseModalBody) {
                    verseModalBody.innerHTML = '<p class="verse-error">' + escapeHtml(err.message || 'Unable to load verse right now.') + '</p>';
                }
            });
    }

    function closeVerseModal() {
        if (verseOverlay) verseOverlay.hidden = true;
    }

    verseTransBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var nextTrans = btn.getAttribute('data-trans');
            if (nextTrans === currentVerseTrans) return;
            currentVerseTrans = nextTrans;
            try { localStorage.setItem('woodson_verse_trans', currentVerseTrans); } catch (e) {}
            updateVerseTransUI();
            if (currentVerseRef) openVerseModal(currentVerseRef);
        });
    });

    var verseCloseBtn = document.getElementById('verseCloseBtn');
    var verseDoneBtn = document.getElementById('verseDoneBtn');
    if (verseCloseBtn) verseCloseBtn.addEventListener('click', closeVerseModal);
    if (verseDoneBtn) verseDoneBtn.addEventListener('click', closeVerseModal);
    if (verseOverlay) {
        verseOverlay.addEventListener('click', function (e) {
            if (e.target === verseOverlay) closeVerseModal();
        });
    }
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && verseOverlay && !verseOverlay.hidden) {
            closeVerseModal();
        }
    });
    document.addEventListener('click', function (e) {
        var link = e.target.closest ? e.target.closest('.verse-link') : null;
        if (!link) return;
        e.preventDefault();
        e.stopPropagation();
        var ref = link.getAttribute('data-verse');
        if (ref) openVerseModal(ref);
    });

    function getLevelInfo(xp) {
        var level = Math.floor(xp / 100) + 1;
        var intoLevel = xp % 100;
        var title = LEVEL_TITLES[Math.min(level - 1, LEVEL_TITLES.length - 1)];
        return { level: level, intoLevel: intoLevel, title: title };
    }

    function setAvatarEl(el, user) {
        if (!el) return;
        if (user && user.picture) {
            el.innerHTML = '<img src="' + escapeAttr(user.picture) + '" alt="" referrerpolicy="no-referrer">';
        } else {
            el.textContent = user ? user.name.charAt(0).toUpperCase() : 'G';
        }
    }

    function renderAllProgress() {
        var lv = getLevelInfo(progress.xp);
        var acc = progress.answered ? Math.round((progress.correct / progress.answered) * 100) : 0;
        var firstName = authUser ? authUser.name.split(' ')[0] : '';

        // Header
        document.getElementById('headerLevelLabel').textContent = 'Level ' + lv.level + ' · ' + lv.title;
        document.getElementById('headerStreak').textContent = String(progress.streak);
        document.getElementById('headerXp').textContent = String(progress.xp);
        setAvatarEl(document.getElementById('headerAvatar'), authUser);
        document.getElementById('headerUsername').textContent = authUser ? firstName : 'Sign In';
        var headerMailBtn = document.getElementById('headerMailBtn');
        if (headerMailBtn) headerMailBtn.hidden = !authUser;
        var sMenuName = document.getElementById('studyMenuFullName');
        var sMenuHandle = document.getElementById('studyMenuHandle');
        var sMenuRole = document.getElementById('studyMenuRoleBadge');
        var sMenuGreeter = document.getElementById('studyMenuGreeterLink');
        if (authUser) {
            var isAdm = !!authUser.isAdmin;
            var isGr = !!(authUser.isGreeter || authUser.isAdmin);
            if (sMenuName) sMenuName.textContent = authUser.name || authUser.username;
            if (sMenuHandle) sMenuHandle.textContent = '@' + (authUser.username || '');
            if (sMenuRole) sMenuRole.textContent = isAdm ? 'Admin · Greeter' : (isGr ? 'Greeter' : 'Member');
            if (sMenuGreeter) sMenuGreeter.hidden = !isGr;
        } else {
            var sMenu = document.getElementById('studyAccountMenu');
            if (sMenu) sMenu.hidden = true;
            if (sMenuGreeter) sMenuGreeter.hidden = true;
        }

        // Play Banner
        document.getElementById('welcomeGreeting').textContent = authUser ? ('Hi, ' + firstName + '!') : 'Ready to play?';
        document.getElementById('bannerLevelNum').textContent = String(lv.level);
        document.getElementById('bannerXpFill').style.width = lv.intoLevel + '%';
        document.getElementById('bannerXpText').textContent = lv.intoLevel + ' / 100 XP to Level ' + (lv.level + 1);
        // Exact unique question count: curated questions + unique 66-Books items (66 Easy + 25 Medium + 41 Hard/Expert = 132)
        var uniqueBookQs = (EXTRA.booksKeyPoints ? EXTRA.booksKeyPoints.length * 2 : 0);
        var totalAvailableQs = ALL_QUESTIONS.length + uniqueBookQs;
        document.getElementById('bannerUnitsText').textContent =
            progress.completedUnits.length + ' / ' + UNIT_META.length + ' Categories · ' + totalAvailableQs + ' Questions';

        // Profile
        var guestLabel = getGuestName();
        var headerNameEl = document.getElementById('headerUsername');
        if (headerNameEl) headerNameEl.textContent = authUser ? authUser.name : guestLabel;
        setAvatarEl(document.getElementById('profileAvatar'), authUser);
        document.getElementById('profileUsername').textContent = authUser ? authUser.name : guestLabel;
        document.getElementById('profileSyncStatus').textContent = authUser
            ? ('Signed in as @' + (authUser.username || authUser.name) + ' · Progress synced')
            : ('Playing as ' + guestLabel + ' · Create an account anytime to keep this progress on the leaderboard');

        var profSignInBtn = document.getElementById('profileSignInBtn');
        if (profSignInBtn) profSignInBtn.hidden = !!authUser;
        document.getElementById('profileSignOutBtn').hidden = !authUser;
        var nameForm = document.getElementById('profileDisplayNameForm');
        var nameInput = document.getElementById('profileDisplayNameInput');
        if (nameForm) nameForm.hidden = !authUser;
        if (nameInput && authUser && document.activeElement !== nameInput) {
            nameInput.value = authUser.name || '';
        }
        var greeterNotifGroup = document.getElementById('profileGreeterNotifGroup');
        if (greeterNotifGroup) {
            greeterNotifGroup.hidden = !(authUser && (authUser.isGreeter || authUser.isAdmin));
        }
        if (authUser && authUser.notifPrefs && typeof applyReminderPrefsToUI === 'function') {
            applyReminderPrefsToUI(authUser.notifPrefs);
        }

        document.getElementById('statXp').textContent = String(progress.xp);
        document.getElementById('statAccuracy').textContent = acc + '%';
        document.getElementById('statBestStreak').textContent = String(progress.bestStreak);
        document.getElementById('statBooksStudied').textContent = progress.booksStudied.length + '/66';

        var studiedCountEl = document.getElementById('booksStudiedCount');
        if (studiedCountEl) studiedCountEl.textContent = String(progress.booksStudied.length);

        toggleClass('badgeFirstSteps', 'is-earned', progress.answered >= 5);
        toggleClass('badgeStreak5', 'is-earned', progress.bestStreak >= 5);
        toggleClass('badgePerfect', 'is-earned', progress.perfectRounds >= 1);
        toggleClass('badgeBooks', 'is-earned', (progress.booksSorted + progress.booksStudied.length) >= 10);

        var isAdmin = !!(authUser && (authUser.isAdmin || String(authUser.username || '').toLowerCase() === 'pyledw'));
        var navAdminBtn = document.getElementById('navAdminBtn');
        var bottomNav = document.querySelector('.bottom-nav');
        if (navAdminBtn) navAdminBtn.hidden = !isAdmin;
        if (bottomNav) bottomNav.classList.toggle('has-admin', isAdmin);
        if (isAdmin) loadAdminOverview();

        renderUnitList();
        updateDailyModeHighlights();
        renderStreakCalendar();
        if (typeof renderStudyLibrary === 'function') renderStudyLibrary();
    }

    function toggleClass(id, cls, on) {
        var el = document.getElementById(id);
        if (el) el.classList.toggle(cls, !!on);
    }

    function shuffle(arr) {
        var copy = arr.slice();
        for (var i = copy.length - 1; i > 0; i--) {
            var j = Math.floor(Math.random() * (i + 1));
            var tmp = copy[i];
            copy[i] = copy[j];
            copy[j] = tmp;
        }
        return copy;
    }

    // --- Bottom Navigation ---
    var navBtns = document.querySelectorAll('.bottom-nav-btn');
    var views = document.querySelectorAll('.app-view');

    function switchTab(tabName) {
        navBtns.forEach(function (b) {
            b.classList.toggle('is-active', b.getAttribute('data-tab') === tabName);
        });
        views.forEach(function (v) {
            v.classList.toggle('is-active', v.getAttribute('data-view') === tabName);
        });
        try {
            sessionStorage.setItem('woodson_study_active_tab', tabName);
            var u = new URL(window.location.href);
            u.searchParams.set('tab', tabName);
            if (tabName !== 'mailbox') u.searchParams.delete('chat');
            history.replaceState(null, '', u.pathname + u.search);
        } catch (e) {}
        if (tabName === 'leaderboard') loadLeaderboard();
        if (tabName === 'study') renderStudyLibrary();
        if (tabName === 'mailbox') loadMailbox();
        if (tabName === 'admin') loadAdminOverview();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    navBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            switchTab(btn.getAttribute('data-tab'));
        });
    });

    // --- Login Modal ---
    var loginOverlay = document.getElementById('loginOverlay');
    function openLoginModal() {
        document.getElementById('loginError').hidden = true;
        loginOverlay.hidden = false;
    }
    function closeLoginModal() {
        loginOverlay.hidden = true;
    }

    var studyLoginBtn = document.getElementById('openLoginBtn');
    var studyAccMenu = document.getElementById('studyAccountMenu');
    if (studyLoginBtn) {
        studyLoginBtn.addEventListener('click', function (e) {
            if (!authUser || !studyAccMenu) {
                openLoginModal();
                return;
            }
            e.stopPropagation();
            var nextOpen = studyAccMenu.hidden;
            studyAccMenu.hidden = !nextOpen;
            studyLoginBtn.setAttribute('aria-expanded', String(nextOpen));
        });
    }
    if (studyAccMenu) {
        document.addEventListener('click', function (e) {
            if (!studyAccMenu.hidden && !studyAccMenu.contains(e.target) && e.target !== studyLoginBtn && (!studyLoginBtn || !studyLoginBtn.contains(e.target))) {
                studyAccMenu.hidden = true;
                if (studyLoginBtn) studyLoginBtn.setAttribute('aria-expanded', 'false');
            }
        });
    }
    var studyMenuProfileBtn = document.getElementById('studyMenuProfileBtn');
    if (studyMenuProfileBtn) {
        studyMenuProfileBtn.addEventListener('click', function () {
            if (studyAccMenu) studyAccMenu.hidden = true;
            switchTab('profile');
        });
    }
    var studyMenuMessagesBtn = document.getElementById('studyMenuMessagesBtn');
    if (studyMenuMessagesBtn) {
        studyMenuMessagesBtn.addEventListener('click', function () {
            if (studyAccMenu) studyAccMenu.hidden = true;
            switchTab('mailbox');
        });
    }
    var studyMenuSignOutBtn = document.getElementById('studyMenuSignOutBtn');
    if (studyMenuSignOutBtn) {
        studyMenuSignOutBtn.addEventListener('click', function () {
            if (studyAccMenu) studyAccMenu.hidden = true;
            signOutUser();
        });
    }
    var profileSignInBtn = document.getElementById('profileSignInBtn');
    if (profileSignInBtn) profileSignInBtn.addEventListener('click', openLoginModal);
    document.getElementById('profileSignOutBtn').addEventListener('click', signOutUser);
    var profileNameForm = document.getElementById('profileDisplayNameForm');
    if (profileNameForm) {
        profileNameForm.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!authUser) return;
            var inputEl = document.getElementById('profileDisplayNameInput');
            var statusEl = document.getElementById('profileNameStatus');
            var saveBtn = document.getElementById('profileSaveNameBtn');
            var newName = (inputEl ? inputEl.value : '').trim();
            if (!newName) return;
            if (saveBtn) saveBtn.disabled = true;
            if (statusEl) statusEl.hidden = true;
            fetch('api.php?action=update_profile', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ display_name: newName })
            })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (saveBtn) saveBtn.disabled = false;
                if (res && res.ok && res.user) {
                    authUser = res.user;
                    updateUI();
                    loadLeaderboard();
                    if (statusEl) {
                        statusEl.textContent = 'Display name updated!';
                        statusEl.className = 'profile-name-status is-ok';
                        statusEl.hidden = false;
                    }
                } else if (statusEl) {
                    statusEl.textContent = (res && res.error) ? res.error : 'Could not update display name.';
                    statusEl.className = 'profile-name-status is-err';
                    statusEl.hidden = false;
                }
            })
            .catch(function () {
                if (saveBtn) saveBtn.disabled = false;
                if (statusEl) {
                    statusEl.textContent = 'Connection error. Please try again.';
                    statusEl.className = 'profile-name-status is-err';
                    statusEl.hidden = false;
                }
            });
        });
    }
    document.getElementById('loginGuestBtn').addEventListener('click', closeLoginModal);
    document.getElementById('refreshLeaderboardBtn').addEventListener('click', loadLeaderboard);

    // --- Learn Path Units ---
    function isLevelCompleted(unitId, levelKey) {
        var totalPacks = getPackCountForLevel(unitId, levelKey);
        if (totalPacks > 1) {
            for (var i = 0; i < totalPacks; i++) {
                if (!isPackCompleted(unitId, levelKey, i)) return false;
            }
            return true;
        }
        return progress.completedUnits.indexOf(unitId + '_' + levelKey) !== -1
            || isPackCompleted(unitId, levelKey, 0);
    }

    function isLevelUnlocked(unitId, levelIdx) {
        if (levelIdx === 0) return true;
        var prevKey = DIFFICULTY_LEVELS[levelIdx - 1].key;
        return isLevelCompleted(unitId, prevKey);
    }

    function renderUnitList() {
        var list = document.getElementById('unitList');
        if (!list) return;
        list.innerHTML = '';
        UNIT_META.forEach(function (u) {
            var allDone = isLevelCompleted(u.id, 'expert');
            var anyDone = isLevelCompleted(u.id, 'easy');
            var card = document.createElement('div');
            card.className = 'unit-card unit-card-leveled' + (allDone ? ' is-done' : '');

            var topHtml =
                '<div class="unit-card-top">' +
                    '<span class="unit-icon" aria-hidden="true">' + (allDone ? '&#10003;' : u.icon) + '</span>' +
                    '<span class="unit-info">' +
                        '<span class="unit-title"></span>' +
                        '<span class="unit-desc"></span>' +
                    '</span>' +
                '</div>' +
                '<div class="unit-levels-row"></div>';

            card.innerHTML = topHtml;
            card.querySelector('.unit-title').textContent = u.title;
            card.querySelector('.unit-desc').textContent = u.desc;

            var levelsRow = card.querySelector('.unit-levels-row');
            var currentUnlockedKey = 'easy';
            DIFFICULTY_LEVELS.forEach(function (lvl, idx) {
                var done = isLevelCompleted(u.id, lvl.key);
                var unlocked = isLevelUnlocked(u.id, idx);
                if (unlocked) currentUnlockedKey = lvl.key;
                var totalPacks = getPackCountForLevel(u.id, lvl.key);
                var nextPack = getNextPackIndex(u.id, lvl.key);
                var sessionKey = lvl.key + '_p' + (nextPack + 1);
                var savedSess = unlocked ? getSavedSession(u.id, sessionKey) : null;
                var lBtn = document.createElement('button');
                lBtn.type = 'button';
                lBtn.className = 'unit-level-btn' + (done ? ' is-done' : (unlocked ? ' is-unlocked' : ' is-locked'));
                lBtn.disabled = !unlocked;
                if (savedSess) {
                    lBtn.innerHTML = '<span class="lvl-name">&#9654; ' + lvl.label + '</span><span class="lvl-prog">P' + (nextPack + 1) + ' ' + savedSess.score + '/' + savedSess.initialTotal + '</span>';
                    lBtn.title = 'Resume Pack ' + (nextPack + 1) + ' of ' + totalPacks;
                } else if (!done && unlocked && totalPacks > 1) {
                    lBtn.innerHTML = '<span class="lvl-name">' + lvl.label + '</span><span class="lvl-prog">Pack ' + (nextPack + 1) + '/' + totalPacks + '</span>';
                } else {
                    lBtn.innerHTML = '<span class="lvl-name">' + (done ? '&#10003; ' : (unlocked ? '' : '&#128274; ')) + lvl.label + '</span>';
                }
                if (unlocked) {
                    lBtn.addEventListener('click', function (e) {
                        e.stopPropagation();
                        openQuiz(u.id, u.title, lvl.key);
                    });
                }
                levelsRow.appendChild(lBtn);
            });

            card.addEventListener('click', function () {
                openQuiz(u.id, u.title, currentUnlockedKey);
            });

            list.appendChild(card);
        });
    }

    var lastSermonBtn = document.getElementById('startLastSermonBtn');
    if (lastSermonBtn) {
        lastSermonBtn.addEventListener('click', function () {
            var sTitle = (SERMON.meta && SERMON.meta.title) ? ("Last Week's Sermon · " + SERMON.meta.title) : "Last Week's Sermon";
            openQuiz('sermon', sTitle);
        });
    }
    document.getElementById('startQuickMixBtn').addEventListener('click', function () {
        openQuiz('all', 'Quick Mix');
    });
    var lightningBtn = document.getElementById('startLightningBtn');
    if (lightningBtn) {
        lightningBtn.addEventListener('click', function () {
            openQuiz('lightning', 'Lightning Blitz (60s)');
        });
    }
    var dailyBtn = document.getElementById('startDailyChallengeBtn');
    if (dailyBtn) {
        dailyBtn.addEventListener('click', function () {
            openQuiz('daily', 'Daily Challenge');
        });
    }
    document.getElementById('startBookPointsQuizBtn').addEventListener('click', function () {
        openQuiz('bookpoints', 'Book Blitz');
    });
    var charsQuizBtn = document.getElementById('startCharactersQuizBtn');
    if (charsQuizBtn) {
        charsQuizBtn.addEventListener('click', function () {
            openQuiz('characters', 'Characters of the Bible');
        });
    }

    // =========================================================================
    // 66 BOOKS SUB-TABS & KEY POINTS EXPLORER
    // =========================================================================
    var bookSubBtns = document.querySelectorAll('.subtab-btn');
    var bookSubPanels = document.querySelectorAll('.subpanel');
    bookSubBtns.forEach(function (b) {
        b.addEventListener('click', function () {
            var target = b.getAttribute('data-book-sub');
            bookSubBtns.forEach(function (x) { x.classList.toggle('is-active', x === b); });
            bookSubPanels.forEach(function (p) { p.classList.toggle('is-active', p.getAttribute('data-book-panel') === target); });
        });
    });

    var bookFilter = 'all';
    var bookSearch = '';
    var booksListEl = document.getElementById('booksKeyPointsList');
    var bookSearchInput = document.getElementById('bookSearchInput');

    document.querySelectorAll('#bookFilterPills .filter-pill').forEach(function (p) {
        p.addEventListener('click', function () {
            bookFilter = p.getAttribute('data-filter');
            document.querySelectorAll('#bookFilterPills .filter-pill').forEach(function (x) {
                x.classList.toggle('is-active', x === p);
            });
            renderBooksKeyPoints();
        });
    });

    if (bookSearchInput) {
        bookSearchInput.addEventListener('input', function () {
            bookSearch = bookSearchInput.value.trim().toLowerCase();
            renderBooksKeyPoints();
        });
    }

    function renderBooksKeyPoints() {
        if (!booksListEl) return;
        var items = EXTRA.booksKeyPoints.filter(function (b) {
            if (bookFilter === 'OT' && b.t !== 'OT') return false;
            if (bookFilter === 'NT' && b.t !== 'NT') return false;
            if (bookFilter === 'studied' && progress.booksStudied.indexOf(b.book) === -1) return false;
            if (bookSearch) {
                var hay = (b.book + ' ' + b.sec + ' ' + b.theme + ' ' + b.author).toLowerCase();
                if (hay.indexOf(bookSearch) === -1) return false;
            }
            return true;
        });

        booksListEl.innerHTML = '';
        if (!items.length) {
            booksListEl.innerHTML = '<p class="leaderboard-empty">No books match that filter.</p>';
            return;
        }

        items.forEach(function (b) {
            var isStudied = progress.booksStudied.indexOf(b.book) !== -1;
            var card = document.createElement('div');
            card.className = 'book-kp-card' + (isStudied ? ' is-studied' : '');

            var ptsHtml = b.keyPoints.map(function (pt) { return '<li>' + escapeHtml(pt) + '</li>'; }).join('');
            card.innerHTML =
                '<button type="button" class="book-kp-head" aria-expanded="false">' +
                    '<span>' +
                        '<span class="book-kp-title">' + escapeHtml(b.book) + '</span>' +
                        '<span class="book-kp-meta">' + (b.t === 'OT' ? 'Old Testament' : 'New Testament') + ' · ' + escapeHtml(b.sec) + ' · ' + escapeHtml(b.author) + '</span>' +
                    '</span>' +
                    '<span class="book-kp-badge">' + (isStudied ? '&#10003; Studied' : 'Key Points') + '</span>' +
                '</button>' +
                '<div class="book-kp-body">' +
                    '<p class="book-kp-theme">' + escapeHtml(b.theme) + '</p>' +
                    '<ul class="book-kp-list">' + ptsHtml + '</ul>' +
                    '<div class="book-kp-foot">' +
                        '<span class="book-kp-verse">Key Verse: ' + linkifyScripture(b.keyVerse) + '</span>' +
                        '<button type="button" class="study-mark-btn' + (isStudied ? ' is-studied' : '') + '">' +
                            (isStudied ? '&#10003; Studied' : 'Mark Studied (+10 XP)') +
                        '</button>' +
                    '</div>' +
                '</div>';

            var headBtn = card.querySelector('.book-kp-head');
            headBtn.addEventListener('click', function () {
                var open = card.classList.toggle('is-open');
                headBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            });

            var markBtn = card.querySelector('.study-mark-btn');
            markBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                if (progress.booksStudied.indexOf(b.book) === -1) {
                    progress.booksStudied.push(b.book);
                    progress.xp += 10;
                    syncProgress();
                    card.classList.add('is-studied');
                    card.querySelector('.book-kp-badge').innerHTML = '&#10003; Studied';
                    markBtn.classList.add('is-studied');
                    markBtn.innerHTML = '&#10003; Studied';
                }
            });

            booksListEl.appendChild(card);
        });
    }

    // =========================================================================
    // STUDY LIBRARY (BY CATEGORY & EASY/MEDIUM/HARD/EXPERT + READING SAFEGUARD)
    // =========================================================================
    var studyCatSelect = document.getElementById('studyCategorySelect');
    var studyListEl = document.getElementById('studyCardList');
    var studySummaryEl = document.getElementById('studyProgressSummary');
    var studyCooldownEl = document.getElementById('studyCooldownNotice');
    var studySelectedCat = 'all';
    var studySelectedTier = 1;
    var lastStudyCreditAt = 0;
    var STUDY_READ_SECONDS = 6;
    var STUDY_COOLDOWN_MS = 5000;
    var STUDY_XP_REWARD = 3;

    function buildStudyItems() {
        var items = ALL_QUESTIONS.map(function (q, idx) {
            var tier = q.tier || ((idx % 4) + 1);
            var ansText = (q.options && q.options.en && q.options.en[q.answer]) ? q.options.en[q.answer] : '';
            return {
                id: 'st_' + (q.id || idx),
                cat: q.cat || 'all',
                tier: Math.min(4, Math.max(1, tier)),
                topic: q.q ? q.q.en : '',
                answer: ansText,
                ref: q.ref || '',
                note: (q.explain && q.explain.en) ? q.explain.en : ''
            };
        });
        // 66 Books Study items match the exact 66-Books game structure:
        // Easy (1) = OT vs NT for all 66 books; Medium (2) = Topical for 25 common books;
        // Hard (3) & Expert (4) = Summary/details for the 41 more obscure books.
        var studyCommon = [
            'Genesis', 'Exodus', 'Ruth', '1 Samuel', '2 Samuel', 'Esther', 'Job',
            'Psalms', 'Proverbs', 'Ecclesiastes', 'Isaiah', 'Daniel', 'Jonah',
            'Matthew', 'Mark', 'Luke', 'John', 'Acts', 'Romans', '1 Corinthians',
            'Ephesians', 'Philippians', 'Hebrews', 'James', 'Revelation'
        ];
        (EXTRA.booksKeyPoints || []).forEach(function (b, idx) {
            var testLabel = b.t === 'OT' ? 'Old Testament' : 'New Testament';
            // Easy (1): OT vs NT classification
            items.push({
                id: 'st_book_easy_' + b.book.replace(/\s+/g, '_'),
                cat: 'bookpoints',
                tier: 1,
                topic: b.book + ' — Which Testament?',
                answer: testLabel + ' (' + b.sec + ')',
                ref: b.book + ' (' + b.keyVerse + ')',
                note: b.book + ' is part of the ' + testLabel + ' in the ' + b.sec + ' division.'
            });
            var isCommon = studyCommon.indexOf(b.book) !== -1;
            if (isCommon) {
                // Medium (2): Common books topical summary
                items.push({
                    id: 'st_book_med_' + b.book.replace(/\s+/g, '_'),
                    cat: 'bookpoints',
                    tier: 2,
                    topic: b.book + ' — Main Topic & Focus',
                    answer: b.theme,
                    ref: b.book + ' (' + b.keyVerse + ')',
                    note: (b.keyPoints || []).join(' ')
                });
            } else {
                // Hard (3) & Expert (4): Obscure books summary & deep details
                items.push({
                    id: 'st_book_deep_' + b.book.replace(/\s+/g, '_'),
                    cat: 'bookpoints',
                    tier: (idx % 2 === 0) ? 3 : 4,
                    topic: b.book + ' (' + b.sec + ') — Summary & Key Details',
                    answer: b.theme + (b.author ? (' · Author: ' + b.author) : ''),
                    ref: b.book + ' (' + b.keyVerse + ')',
                    note: (b.keyPoints || []).join(' ')
                });
            }
        });
        return items;
    }

    var ALL_STUDY_ITEMS = buildStudyItems();

    function initStudyControls() {
        if (studyCatSelect) {
            studyCatSelect.innerHTML = '<option value="all">All Categories</option>';
            UNIT_META.forEach(function (u) {
                var opt = document.createElement('option');
                opt.value = u.id;
                opt.textContent = u.title;
                studyCatSelect.appendChild(opt);
            });
            studyCatSelect.addEventListener('change', function () {
                studySelectedCat = studyCatSelect.value || 'all';
                renderStudyLibrary();
            });
        }

        document.querySelectorAll('#studyLevelPills .filter-pill').forEach(function (pill) {
            pill.addEventListener('click', function () {
                studySelectedTier = parseInt(pill.getAttribute('data-slevel'), 10) || 1;
                document.querySelectorAll('#studyLevelPills .filter-pill').forEach(function (p) {
                    p.classList.toggle('is-active', p === pill);
                });
                renderStudyLibrary();
            });
        });
    }

    function renderStudyLibrary() {
        if (!studyListEl) return;
        if (!Array.isArray(progress.studiedIds)) progress.studiedIds = [];
        var filtered = ALL_STUDY_ITEMS.filter(function (it) {
            if (studySelectedCat !== 'all' && it.cat !== studySelectedCat) return false;
            return it.tier === studySelectedTier;
        });

        var studiedCount = filtered.filter(function (it) {
            return progress.studiedIds.indexOf(it.id) !== -1;
        }).length;

        if (studySummaryEl) {
            var tierName = studySelectedTier === 4 ? 'Expert' : (studySelectedTier === 3 ? 'Hard' : (studySelectedTier === 2 ? 'Medium' : 'Easy'));
            studySummaryEl.textContent = studiedCount + ' / ' + filtered.length + ' Studied (' + tierName + ')';
        }

        studyListEl.innerHTML = '';
        if (filtered.length === 0) {
            studyListEl.innerHTML = '<p class="leaderboard-empty">No study items in this category at this difficulty yet—try another level or "All Categories".</p>';
            return;
        }

        filtered.forEach(function (it) {
            var isStudied = progress.studiedIds.indexOf(it.id) !== -1;
            var card = document.createElement('article');
            card.className = 'study-item-card' + (isStudied ? ' is-studied' : '');

            card.innerHTML =
                '<div class="study-item-head">' +
                    '<div class="study-item-topic"></div>' +
                    '<button type="button" class="study-expand-btn">' + (isStudied ? '&#10003; Review' : '&#128214; Read &amp; Study') + '</button>' +
                '</div>' +
                '<div class="study-item-body" hidden>' +
                    '<p class="study-item-answer"><strong>Key Truth:</strong> <span></span></p>' +
                    '<p class="study-item-note"></p>' +
                    '<div class="study-item-foot">' +
                        '<span class="study-item-ref"></span>' +
                        '<button type="button" class="study-mark-credit-btn"' + (isStudied ? ' disabled' : '') + '>' +
                            (isStudied ? '&#10003; Studied (+3 XP)' : ('Read to unlock (' + STUDY_READ_SECONDS + 's)...')) +
                        '</button>' +
                    '</div>' +
                '</div>';

            card.querySelector('.study-item-topic').textContent = it.topic;
            card.querySelector('.study-item-answer span').textContent = it.answer;
            card.querySelector('.study-item-note').innerHTML = linkifyScripture(it.note);
            card.querySelector('.study-item-ref').innerHTML = it.ref ? ('&#128214; ' + linkifyScripture(it.ref)) : '';

            var expandBtn = card.querySelector('.study-expand-btn');
            var bodyEl = card.querySelector('.study-item-body');
            var markBtn = card.querySelector('.study-mark-credit-btn');
            var timerStarted = false;
            var unlocked = isStudied;

            expandBtn.addEventListener('click', function () {
                var opening = bodyEl.hidden;
                bodyEl.hidden = !opening;
                expandBtn.innerHTML = opening ? 'Hide' : (progress.studiedIds.indexOf(it.id) !== -1 ? '&#10003; Review' : '&#128214; Read &amp; Study');

                if (opening && !isStudied && !timerStarted) {
                    timerStarted = true;
                    markBtn.disabled = true;
                    var secsLeft = STUDY_READ_SECONDS;
                    var iv = setInterval(function () {
                        secsLeft -= 1;
                        if (secsLeft > 0) {
                            markBtn.textContent = 'Read to unlock (' + secsLeft + 's)...';
                        } else {
                            clearInterval(iv);
                            unlocked = true;
                            if (progress.studiedIds.indexOf(it.id) === -1) {
                                markBtn.disabled = false;
                                markBtn.textContent = '✓ Mark as Studied (+' + STUDY_XP_REWARD + ' XP)';
                            }
                        }
                    }, 1000);
                }
            });

            markBtn.addEventListener('click', function () {
                if (!unlocked || progress.studiedIds.indexOf(it.id) !== -1) return;
                var now = Date.now();
                var waitMs = STUDY_COOLDOWN_MS - (now - lastStudyCreditAt);
                if (lastStudyCreditAt > 0 && waitMs > 0) {
                    var waitSec = Math.ceil(waitMs / 1000);
                    if (studyCooldownEl) {
                        studyCooldownEl.textContent = 'Take a moment to read — next study credit available in ' + waitSec + 's.';
                        studyCooldownEl.hidden = false;
                    }
                    return;
                }
                if (studyCooldownEl) studyCooldownEl.hidden = true;
                lastStudyCreditAt = now;
                progress.studiedIds.push(it.id);
                progress.xp += STUDY_XP_REWARD;
                recordDailyActivity(false);
                syncProgress();
                card.classList.add('is-studied');
                markBtn.disabled = true;
                markBtn.innerHTML = '&#10003; Studied (+' + STUDY_XP_REWARD + ' XP)';
                expandBtn.innerHTML = '&#10003; Review';
                renderStudyLibrary();
            });

            studyListEl.appendChild(card);
        });
    }

    function renderCharacters() {
        renderStudyLibrary();
    }

    // =========================================================================
    // DYNAMIC BOOK KEY POINTS QUIZ GENERATOR (OT/NT -> COMMON TOPICAL -> OBSCURE SUMMARY)
    // =========================================================================
    var COMMON_BOOKS = [
        'Genesis', 'Exodus', 'Ruth', '1 Samuel', '2 Samuel', 'Esther', 'Job',
        'Psalms', 'Proverbs', 'Ecclesiastes', 'Isaiah', 'Daniel', 'Jonah',
        'Matthew', 'Mark', 'Luke', 'John', 'Acts', 'Romans', '1 Corinthians',
        'Ephesians', 'Philippians', 'Hebrews', 'James', 'Revelation'
    ];

    function generateBookKeyPointsQuiz(count, forcedTier) {
        var tier = forcedTier || 1;
        var allBooks = EXTRA.booksKeyPoints || [];
        var commonPool = allBooks.filter(function (b) { return COMMON_BOOKS.indexOf(b.book) !== -1; });
        var obscurePool = allBooks.filter(function (b) { return COMMON_BOOKS.indexOf(b.book) === -1; });

        var sourcePool = allBooks;
        if (tier === 2 && commonPool.length >= count) sourcePool = commonPool;
        else if (tier >= 3 && obscurePool.length >= count) sourcePool = obscurePool;

        var seenSet = {};
        (progress.answeredCorrectIds || []).forEach(function (id) { seenSet[id] = true; });
        var unseenBooks = sourcePool.filter(function (b) { return !seenSet['bkp_' + tier + '_' + b.book]; });
        var seenBooks = sourcePool.filter(function (b) { return !!seenSet['bkp_' + tier + '_' + b.book]; });
        var picked = shuffle(unseenBooks).concat(shuffle(seenBooks));
        if (count && count > 0) picked = picked.slice(0, count);

        return picked.map(function (target, i) {
            var qId = 'bkp_' + tier + '_' + target.book;

            // Easy (Tier 1): ALL questions ask Old Testament vs. New Testament
            if (tier === 1) {
                return {
                    id: qId,
                    cat: 'bookpoints',
                    tier: 1,
                    q: { en: 'Which Testament is the book of ' + target.book + ' in?' },
                    options: { en: ['Old Testament', 'New Testament'] },
                    answer: target.t === 'OT' ? 0 : 1,
                    ref: target.book + ' (' + target.keyVerse + ')',
                    explain: { en: target.book + ' is in the ' + (target.t === 'OT' ? 'Old Testament' : 'New Testament') + ' (' + target.sec + '): ' + target.theme }
                };
            }

            var distractorCount = tier >= 4 ? 5 : 3; // 6 total options on Expert, 4 on Medium/Hard
            var distractorPool = sourcePool.filter(function (b) { return b.book !== target.book; });
            if (tier >= 4) {
                var sameSec = allBooks.filter(function (b) { return b.book !== target.book && b.sec === target.sec; });
                if (sameSec.length >= distractorCount) distractorPool = sameSec;
            } else if (tier === 3) {
                var sameT = distractorPool.filter(function (b) { return b.t === target.t; });
                if (sameT.length >= distractorCount) distractorPool = sameT;
            }

            var distractors = shuffle(distractorPool).slice(0, distractorCount);
            var choices = shuffle([target].concat(distractors));
            var answerIdx = choices.indexOf(target);

            // Medium (Tier 2): Topical questions for the more common books
            if (tier === 2) {
                if (i % 2 === 0) {
                    return {
                        id: qId,
                        cat: 'bookpoints',
                        tier: 2,
                        q: { en: 'What is the main topic or focus of the book of ' + target.book + '?' },
                        options: { en: choices.map(function (c) { return c.theme; }) },
                        answer: answerIdx,
                        ref: target.book + ' (' + target.keyVerse + ')',
                        explain: { en: target.book + ' (' + target.sec + '): ' + target.keyPoints[0] }
                    };
                }
                return {
                    id: qId,
                    cat: 'bookpoints',
                    tier: 2,
                    q: { en: 'Which well-known book focuses on: "' + target.theme + '"?' },
                    options: { en: choices.map(function (c) { return c.book; }) },
                    answer: answerIdx,
                    ref: target.book + ' (' + target.keyVerse + ')',
                    explain: { en: target.book + ' (' + target.sec + '): ' + target.keyPoints[0] }
                };
            }

            // Hard (Tier 3) & Expert (Tier 4): Categorize more obscure books from their summary / key details
            var summaryDetail = (target.keyPoints && target.keyPoints.length > 0)
                ? target.keyPoints[tier >= 4 ? target.keyPoints.length - 1 : 0]
                : target.theme;
            return {
                id: qId,
                cat: 'bookpoints',
                tier: tier,
                q: { en: (tier >= 4 ? 'Expert Book Match: ' : 'Book Summary: ') + 'Which book is summarized by "' + summaryDetail + '"?' },
                options: { en: choices.map(function (c) { return c.book; }) },
                answer: answerIdx,
                ref: target.book + ' (' + target.keyVerse + ')',
                explain: { en: target.book + ' (' + target.sec + ' · ' + target.author + '): ' + target.theme }
            };
        });
    }

    // =========================================================================
    // FULL-SCREEN QUIZ ENGINE
    // =========================================================================
    var quizOverlay = document.getElementById('quizOverlay');
    var quizActiveArea = document.getElementById('quizActiveArea');
    var quizSummaryArea = document.getElementById('quizSummaryArea');
    var quizBottomBar = document.getElementById('quizBottomBar');
    var quizProgressText = document.getElementById('quizProgressText');
    var quizProgressFill = document.getElementById('quizProgressFill');
    var quizCatTag = document.getElementById('quizCatTag');
    var quizQuestionText = document.getElementById('quizQuestionText');
    var quizOptions = document.getElementById('quizOptions');
    var quizFeedback = document.getElementById('quizFeedback');
    var quizFeedbackTitle = document.getElementById('quizFeedbackTitle');
    var quizFeedbackRef = document.getElementById('quizFeedbackRef');
    var quizFeedbackText = document.getElementById('quizFeedbackText');
    var quizNextBtn = document.getElementById('quizNextBtn');
    var quizTimerPill = document.getElementById('quizTimerPill');
    var quizComboPill = document.getElementById('quizComboPill');

    var quizUnitId = 'all';
    var quizUnitTitle = 'Quick Mix';
    var quizQueue = [];
    var quizIdx = 0;
    var quizScore = 0;
    var quizRoundXp = 0;
    var quizInitialTotal = 0;
    var quizWrongCount = 0;
    var quizHearts = 3;
    var quizHeartsPill = document.getElementById('quizHeartsPill');
    var quizLevelKey = '';
    var quizPackIdx = 0;
    var quizTotalPacks = 1;
    var quizHintBtn = document.getElementById('quizHintBtn');
    var quizHintBox = document.getElementById('quizHintBox');

    if (quizHintBtn) {
        quizHintBtn.addEventListener('click', function () {
            var item = quizQueue[quizIdx];
            if (!item || !quizHintBox) return;
            quizHintBox.innerHTML = '&#128161; <strong>Scripture Hint:</strong> ' + linkifyScripture(item.ref || 'Check Scripture');
            quizHintBox.hidden = false;
            quizHintBtn.disabled = true;
        });
    }

    // =========================================================================
    // CORNER CELEBRATION / MISS OVERLAYS & CONFETTI BURST
    // =========================================================================
    var fxLayer = document.getElementById('fxLayer');
    var cornerToast = document.getElementById('cornerToast');
    var cornerToastTimer = null;

    function triggerAnswerFx(isCorrect, combo) {
        if (cornerToast) {
            clearTimeout(cornerToastTimer);
            var winMsgs = ['🎉 Nailed It!', '⭐ Spot On!', '🙌 Well Done!', '✨ Great Job!'];
            var fireMsgs = ['🔥 On Fire! ' + combo + 'x', '⚡ Unstoppable! ' + combo + 'x', '🏆 Crushing It!'];
            var missMsgs = ['😔 Not quite!', '💔 Ouch! -10 XP', '📖 Keep going!'];
            var text = isCorrect
                ? (combo >= 3 ? fireMsgs[Math.floor(Math.random() * fireMsgs.length)] : winMsgs[Math.floor(Math.random() * winMsgs.length)])
                : missMsgs[Math.floor(Math.random() * missMsgs.length)];
            cornerToast.textContent = text;
            cornerToast.className = 'corner-toast ' + (isCorrect ? 'is-win' : 'is-miss');
            cornerToast.hidden = false;
            void cornerToast.offsetWidth;
            cornerToast.classList.add('is-show');
            cornerToastTimer = setTimeout(function () {
                cornerToast.classList.remove('is-show');
                setTimeout(function () { cornerToast.hidden = true; }, 260);
            }, 1350);
        }

        if (!fxLayer) return;
        var count = isCorrect ? 26 : 10;
        var winColors = ['#2e7d5b', '#d97706', '#2563eb', '#b45309', '#10b981', '#f59e0b'];
        var missIcons = ['😔', '💧', '✖'];

        for (var i = 0; i < count; i++) {
            var p = document.createElement('span');
            p.className = isCorrect ? 'fx-confetti' : 'fx-miss-drop';
            var fromRight = (i % 2 === 0);
            p.style.left = fromRight ? (88 + Math.random() * 10) + 'vw' : (2 + Math.random() * 10) + 'vw';
            p.style.bottom = '0px';
            var dx = (fromRight ? -1 : 1) * (40 + Math.random() * 240);
            var dy = -(140 + Math.random() * 260);
            p.style.setProperty('--dx', dx + 'px');
            p.style.setProperty('--dy', dy + 'px');
            p.style.setProperty('--rot', (Math.random() * 540 - 270) + 'deg');
            p.style.animationDelay = (Math.random() * 120) + 'ms';
            if (isCorrect) {
                p.style.background = winColors[i % winColors.length];
            } else {
                p.textContent = missIcons[i % missIcons.length];
            }
            fxLayer.appendChild(p);
            (function (el) {
                setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 1250);
            })(p);
        }
    }

    function updateHeartsPill() {
        if (!quizHeartsPill) return;
        if (quizUnitId !== 'survival') {
            quizHeartsPill.hidden = true;
            return;
        }
        var hearts = '';
        for (var i = 0; i < 3; i++) {
            hearts += i < quizHearts ? '❤️' : '🖤';
        }
        quizHeartsPill.textContent = hearts;
        quizHeartsPill.hidden = false;
    }
    var quizCombo = 0;
    var quizLocked = false;
    var quizTimerInterval = null;
    var quizTimeLeft = 60;
    var quizAutoAdvanceTimeout = null;

    function clearQuizTimers() {
        if (quizTimerInterval) {
            clearInterval(quizTimerInterval);
            quizTimerInterval = null;
        }
        if (quizAutoAdvanceTimeout) {
            clearTimeout(quizAutoAdvanceTimeout);
            quizAutoAdvanceTimeout = null;
        }
    }

    function getDailyQuestions(count) {
        var today = new Date();
        var seed = today.getFullYear() * 10000 + (today.getMonth() + 1) * 100 + today.getDate();
        var copy = ALL_QUESTIONS.slice();
        for (var i = copy.length - 1; i > 0; i--) {
            seed = (seed * 1664525 + 1013904223) % 4294967296;
            var j = seed % (i + 1);
            var tmp = copy[i];
            copy[i] = copy[j];
            copy[j] = tmp;
        }
        return copy.slice(0, count);
    }

    function updateComboPill() {
        if (!quizComboPill) return;
        if (quizCombo >= 5) {
            quizComboPill.innerHTML = '&#128293; 3x';
            quizComboPill.hidden = false;
        } else if (quizCombo >= 3) {
            quizComboPill.innerHTML = '&#128293; 2x';
            quizComboPill.hidden = false;
        } else if (quizCombo === 2) {
            quizComboPill.innerHTML = '&#9889; 2';
            quizComboPill.hidden = false;
        } else {
            quizComboPill.hidden = true;
        }
    }

    function scrambleQuestionOptions(item) {
        if (!item || !item.options || !Array.isArray(item.options.en)) return item;
        var opts = item.options.en;
        // Keep fixed 2-choice OT/NT order intact
        if (opts.length <= 2 && opts[0] === 'Old Testament' && opts[1] === 'New Testament') {
            return item;
        }
        var pairs = opts.map(function (text, idx) {
            return { text: text, isAns: idx === item.answer };
        });
        pairs = shuffle(pairs);
        var newAns = 0;
        var newOpts = pairs.map(function (p, idx) {
            if (p.isAns) newAns = idx;
            return p.text;
        });
        return Object.assign({}, item, {
            options: Object.assign({}, item.options, { en: newOpts }),
            answer: newAns
        });
    }

    function preferUnseenQuestions(pool, count) {
        var seenSet = {};
        (progress.answeredCorrectIds || []).forEach(function (id) { seenSet[id] = true; });
        var unseen = shuffle(pool.filter(function (q) { return !q.id || !seenSet[q.id]; }));
        var seen = shuffle(pool.filter(function (q) { return q.id && !!seenSet[q.id]; }));
        return unseen.concat(seen).slice(0, count);
    }

    var quizHistoryPushed = false;

    function pushQuizHistory() {
        if (quizHistoryPushed) return;
        try {
            history.pushState({ woodsonStudyQuiz: true }, '');
            quizHistoryPushed = true;
        } catch (e) {}
    }

    window.addEventListener('popstate', function () {
        if (quizOverlay && !quizOverlay.hidden) {
            quizHistoryPushed = false;
            closeQuiz(true);
        }
    });

    function openQuiz(unitId, title, levelKey, forceRestart) {
        if (isDailyOnceArenaMode(unitId, levelKey) && isDailyModeDone(unitId)) {
            if (typeof showCornerToast === 'function') {
                showCornerToast('✓ Already completed today — come back tomorrow!', true);
            }
            return;
        }
        clearQuizTimers();
        pushQuizHistory();
        quizUnitId = unitId;
        quizLevelKey = levelKey || '';
        var lvlObj = DIFFICULTY_LEVELS.filter(function (l) { return l.key === quizLevelKey; })[0] || null;
        quizTotalPacks = lvlObj ? getPackCountForLevel(unitId, quizLevelKey) : 1;
        quizPackIdx = lvlObj ? getNextPackIndex(unitId, quizLevelKey) : 0;
        var sessionLevelKey = lvlObj ? (quizLevelKey + '_p' + (quizPackIdx + 1)) : '';
        var packSuffix = (lvlObj && quizTotalPacks > 1) ? (' · Pack ' + (quizPackIdx + 1) + '/' + quizTotalPacks) : '';
        quizUnitTitle = (title || 'Bible Basics') + (lvlObj ? (' · ' + lvlObj.label) : '') + packSuffix;

        if (forceRestart && sessionLevelKey) {
            clearSessionState(unitId, sessionLevelKey);
        }

        // Resume saved in-progress session if one exists for this category + level + pack
        var resumed = (!forceRestart && sessionLevelKey) ? getSavedSession(unitId, sessionLevelKey) : null;
        if (resumed) {
            quizQueue = resumed.queue;
            quizIdx = resumed.idx;
            quizScore = resumed.score || 0;
            quizInitialTotal = resumed.initialTotal || quizQueue.length;
            quizWrongCount = resumed.wrongCount || 0;
            quizRoundXp = resumed.roundXp || 0;
            quizCombo = resumed.combo || 0;
            quizHearts = 3;
            quizLocked = false;
            updateComboPill();
            updateHeartsPill();
            if (quizTimerPill) quizTimerPill.hidden = true;
            quizActiveArea.hidden = false;
            quizBottomBar.hidden = false;
            quizSummaryArea.hidden = true;
            quizOverlay.hidden = false;
            renderQuizQuestion();
            return;
        }

        if (unitId === 'sermon') {
            quizQueue = (SERMON.questions || []).slice();
        } else if (unitId === 'bookpoints') {
            var allBookQs = generateBookKeyPointsQuiz(0, lvlObj ? lvlObj.tier : 1);
            if (lvlObj) {
                var startB = quizPackIdx * PACK_SIZE;
                quizQueue = allBookQs.slice(startB, startB + PACK_SIZE);
            } else {
                quizQueue = allBookQs.slice(0, 10);
            }
        } else if (unitId === 'lightning') {
            quizQueue = shuffle(ALL_QUESTIONS).slice(0, 40);
        } else if (unitId === 'survival') {
            var survPool = ALL_QUESTIONS.map(function (q, idx) {
                return q.tier ? q : Object.assign({}, q, { tier: (idx % 3) + 1 });
            });
            quizQueue = shuffle(survPool.filter(function (q) { return q.tier === 1; }))
                .concat(shuffle(survPool.filter(function (q) { return q.tier === 2; })))
                .concat(shuffle(survPool.filter(function (q) { return q.tier === 3; })));
        } else if (unitId === 'daily') {
            quizQueue = getDailyQuestions(10);
        } else {
            var pool = unitId === 'all'
                ? ALL_QUESTIONS
                : ALL_QUESTIONS.filter(function (q) { return q.cat === unitId; });
            // Quick Mix stays 10; category levels include ALL available questions in that category!
            var count = unitId === 'all' ? 10 : pool.length;
            // Assign progressive difficulty tiers (1 = Easy, 2 = Medium, 3 = Hard, 4 = Expert)
            var tieredPool = pool.map(function (q, idx) {
                if (q.tier) return q;
                var autoTier = (idx % 4) + 1;
                return Object.assign({}, q, { tier: autoTier });
            });
            if (lvlObj) {
                // Slice into bite-sized Packs of at most PACK_SIZE (15) questions per level
                var exactTierPool = tieredPool.filter(function (q) { return (q.tier || 2) === lvlObj.tier; });
                var levelPool = exactTierPool.length > 0 ? exactTierPool : tieredPool;
                var startIdx = quizPackIdx * PACK_SIZE;
                var packSlice = levelPool.slice(startIdx, startIdx + PACK_SIZE);
                quizQueue = shuffle(packSlice);
            } else {
                // Quick Mix: strictly cap at the highest difficulty tier the user has unlocked in ANY category,
                // and pick a truly random mix of 10 questions (preferring unseen first).
                var maxUnlockedTier = 1;
                UNIT_META.forEach(function (u) {
                    if (isLevelUnlocked(u.id, 3)) maxUnlockedTier = Math.max(maxUnlockedTier, 4);
                    else if (isLevelUnlocked(u.id, 2)) maxUnlockedTier = Math.max(maxUnlockedTier, 3);
                    else if (isLevelUnlocked(u.id, 1)) maxUnlockedTier = Math.max(maxUnlockedTier, 2);
                });
                var eligiblePool = tieredPool.filter(function (q) {
                    return (q.tier || 2) <= maxUnlockedTier;
                });
                if (eligiblePool.length < count) eligiblePool = tieredPool;
                quizQueue = shuffle(preferUnseenQuestions(eligiblePool, count));
            }
        }

        // Scramble multiple-choice option order on every question so answers are never in fixed positions
        quizQueue = quizQueue.map(scrambleQuestionOptions);

        quizIdx = 0;
        quizScore = 0;
        quizInitialTotal = quizQueue.length;
        quizWrongCount = 0;
        quizRoundXp = 0;
        quizCombo = 0;
        quizHearts = 3;
        quizLocked = false;
        updateComboPill();
        updateHeartsPill();

        if (quizTimerPill) {
            if (unitId === 'lightning') {
                quizTimeLeft = 60;
                quizTimerPill.textContent = '60s';
                quizTimerPill.classList.remove('is-urgent');
                quizTimerPill.hidden = false;
                quizTimerInterval = setInterval(function () {
                    quizTimeLeft -= 1;
                    quizTimerPill.textContent = Math.max(0, quizTimeLeft) + 's';
                    if (quizTimeLeft <= 10) quizTimerPill.classList.add('is-urgent');
                    if (quizTimeLeft <= 0) {
                        clearQuizTimers();
                        showQuizSummary();
                    }
                }, 1000);
            } else {
                quizTimerPill.hidden = true;
            }
        }

        quizActiveArea.hidden = false;
        quizBottomBar.hidden = false;
        quizSummaryArea.hidden = true;
        quizOverlay.hidden = false;
        renderQuizQuestion();
    }

    function closeQuiz(fromPopstate) {
        clearQuizTimers();
        if (quizLevelKey && quizIdx < quizQueue.length && !quizSummaryArea.hidden === false) {
            saveSessionState(quizUnitId, quizLevelKey + '_p' + (quizPackIdx + 1));
        }
        quizOverlay.hidden = true;
        if (!fromPopstate && quizHistoryPushed) {
            quizHistoryPushed = false;
            try { history.back(); } catch (e) {}
        }
        renderUnitList();
    }

    function renderQuizQuestion() {
        if (!quizQueue[quizIdx]) return;
        // Freshly scramble options every single time a question is displayed (including retries)
        quizQueue[quizIdx] = scrambleQuestionOptions(quizQueue[quizIdx]);
        var item = quizQueue[quizIdx];
        quizLocked = false;

        if (quizUnitId === 'lightning' || quizUnitId === 'survival') {
            quizProgressText.textContent = 'Score: ' + quizScore;
            if (quizUnitId === 'lightning') {
                quizProgressFill.style.width = Math.round(((60 - quizTimeLeft) / 60) * 100) + '%';
            } else {
                quizProgressFill.style.width = Math.min(100, Math.round((quizScore / 15) * 100)) + '%';
            }
        } else {
            quizProgressText.textContent = (quizIdx + 1) + '/' + quizQueue.length;
            quizProgressFill.style.width = Math.round((quizScore / Math.max(1, quizInitialTotal)) * 100) + '%';
        }
        var tierLabel = item.tier >= 4 ? 'Expert' : (item.tier === 3 ? 'Hard' : (item.tier === 2 ? 'Medium' : 'Easy'));
        quizCatTag.textContent = item._isRetry
            ? (quizUnitTitle + ' · Retry Missed')
            : (quizLevelKey ? quizUnitTitle : (quizUnitTitle + ' · ' + tierLabel));
        quizQuestionText.textContent = item.q.en;

        if (quizHintBox) {
            quizHintBox.hidden = true;
            quizHintBox.innerHTML = '';
        }
        if (quizHintBtn) {
            quizHintBtn.hidden = !item.ref;
            quizHintBtn.disabled = false;
        }

        quizFeedback.className = 'quiz-feedback';
        quizNextBtn.hidden = true;

        quizOptions.innerHTML = '';
        item.options.en.forEach(function (optText, idx) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'quiz-option-btn';
            btn.innerHTML = '<span class="quiz-option-key">' + (idx + 1) + '</span><span></span>';
            btn.querySelector('span:last-child').textContent = optText;
            btn.addEventListener('click', function () { handleQuizAnswer(idx); });
            quizOptions.appendChild(btn);
        });
    }

    function handleQuizAnswer(selectedIdx) {
        if (quizLocked) return;
        quizLocked = true;

        var item = quizQueue[quizIdx];
        var isCorrect = selectedIdx === item.answer;
        var buttons = quizOptions.querySelectorAll('.quiz-option-btn');

        buttons.forEach(function (b, idx) {
            b.disabled = true;
            if (idx === item.answer) b.classList.add('is-correct');
            else if (idx === selectedIdx && !isCorrect) b.classList.add('is-wrong');
        });

        progress.answered += 1;
        var gainedXp = 0;
        var lostXp = 0;
        if (isCorrect) {
            quizScore += 1;
            quizCombo += 1;
            gainedXp = quizCombo >= 5 ? 25 : (quizCombo >= 3 ? 20 : 15);
            quizRoundXp += gainedXp;
            progress.xp += gainedXp;
            progress.correct += 1;
            progress.streak += 1;
            if (!Array.isArray(progress.answeredCorrectIds)) progress.answeredCorrectIds = [];
            if (item.id && progress.answeredCorrectIds.indexOf(item.id) === -1) {
                progress.answeredCorrectIds.push(item.id);
            }
            if (progress.streak > progress.bestStreak) progress.bestStreak = progress.streak;
        } else {
            quizWrongCount += 1;
            quizCombo = 0;
            progress.streak = 0;
            lostXp = 10;
            progress.xp = Math.max(0, progress.xp - lostXp);
            quizRoundXp -= lostXp;
            if (quizUnitId === 'survival') {
                quizHearts = Math.max(0, quizHearts - 1);
                updateHeartsPill();
            } else if (quizUnitId !== 'lightning') {
                // Re-ask missed questions at the end of the round until answered correctly
                quizQueue.push(Object.assign({}, item, { _isRetry: true }));
            }
        }
        triggerAnswerFx(isCorrect, quizCombo);
        updateComboPill();
        syncProgress();

        if (quizUnitId === 'survival') {
            quizProgressText.textContent = 'Score: ' + quizScore;
            quizProgressFill.style.width = Math.min(100, Math.round((quizScore / 15) * 100)) + '%';
            var survCombo = quizCombo >= 5 ? ' · 3x FIRE!' : (quizCombo >= 3 ? ' · 2x COMBO!' : '');
            quizFeedbackTitle.textContent = isCorrect
                ? ('Correct! (+' + gainedXp + ' XP' + survCombo + ')')
                : (quizHearts > 0 ? ('Missed (-' + lostXp + ' XP) · ' + quizHearts + ' ' + (quizHearts === 1 ? 'life' : 'lives') + ' left!') : 'Out of lives!');
            quizFeedbackRef.innerHTML = linkifyScripture(item.ref);
            quizFeedbackText.innerHTML = linkifyScripture(item.explain.en);
            quizFeedback.className = 'quiz-feedback is-visible ' + (isCorrect ? 'is-correct' : 'is-wrong');
            quizNextBtn.textContent = (quizHearts > 0 && quizIdx + 1 < quizQueue.length) ? 'Next Question →' : 'See Survival Results';
            quizNextBtn.hidden = false;
            return;
        }

        if (quizUnitId === 'lightning') {
            quizProgressText.textContent = 'Score: ' + quizScore;
            quizFeedbackTitle.textContent = isCorrect ? ('Correct! (+' + gainedXp + ' XP)') : ('Missed! (-' + lostXp + ' XP)');
            quizFeedbackRef.innerHTML = linkifyScripture(item.ref);
            quizFeedbackText.innerHTML = linkifyScripture(item.explain.en);
            quizFeedback.className = 'quiz-feedback is-visible ' + (isCorrect ? 'is-correct' : 'is-wrong');
            quizAutoAdvanceTimeout = setTimeout(function () {
                if (quizTimeLeft > 0 && quizIdx + 1 < quizQueue.length) {
                    quizIdx += 1;
                    renderQuizQuestion();
                } else {
                    clearQuizTimers();
                    showQuizSummary();
                }
            }, 700);
            return;
        }

        quizProgressText.textContent = (quizIdx + 1) + '/' + quizQueue.length;
        quizProgressFill.style.width = Math.round((quizScore / Math.max(1, quizInitialTotal)) * 100) + '%';
        var comboLabel = quizCombo >= 5 ? ' · 3x FIRE!' : (quizCombo >= 3 ? ' · 2x COMBO!' : '');
        quizFeedbackTitle.textContent = isCorrect
            ? ('Correct! (+' + gainedXp + ' XP' + comboLabel + ')')
            : ('Missed (-' + lostXp + ' XP) · We’ll ask this again at the end');
        quizFeedbackRef.innerHTML = linkifyScripture(item.ref);
        quizFeedbackText.innerHTML = linkifyScripture(item.explain.en);
        quizFeedback.className = 'quiz-feedback is-visible ' + (isCorrect ? 'is-correct' : 'is-wrong');

        quizNextBtn.textContent = (quizIdx + 1 < quizQueue.length) ? 'Continue →' : 'See Results';
        quizNextBtn.hidden = false;
    }

    function showQuizSummary() {
        clearQuizTimers();
        var totalAttempted = quizUnitId === 'lightning'
            ? Math.max(1, quizIdx + (quizLocked ? 1 : 0))
            : Math.max(1, quizInitialTotal + quizWrongCount);
        var pct = quizUnitId === 'lightning'
            ? Math.round((quizScore / totalAttempted) * 100)
            : Math.round((quizInitialTotal / totalAttempted) * 100);

        if (quizUnitId !== 'lightning' && quizWrongCount === 0) {
            progress.perfectRounds += 1;
            progress.xp += 25;
            quizRoundXp += 25;
        }
        var earnedFreeze = false;
        if (quizUnitId === 'daily' && pct >= 60) {
            progress.xp += 50;
            quizRoundXp += 50;
            if ((progress.streakFreezes || 0) < 5) earnedFreeze = true;
        }
        recordDailyActivity(earnedFreeze);
        if (quizUnitId !== 'all' && quizUnitId !== 'lightning' && quizUnitId !== 'daily' && quizUnitId !== 'survival') {
            if (quizLevelKey) {
                var packTag = quizUnitId + '_' + quizLevelKey + '_p' + (quizPackIdx + 1);
                if (progress.completedUnits.indexOf(packTag) === -1) {
                    progress.completedUnits.push(packTag);
                }
                clearSessionState(quizUnitId, quizLevelKey + '_p' + (quizPackIdx + 1));
                // Unlock the next difficulty level ONLY once ALL packs in this level are completed
                var allPacksDone = true;
                for (var pi = 0; pi < quizTotalPacks; pi++) {
                    if (!isPackCompleted(quizUnitId, quizLevelKey, pi)) {
                        allPacksDone = false;
                        break;
                    }
                }
                if (allPacksDone) {
                    var lvlTag = quizUnitId + '_' + quizLevelKey;
                    if (progress.completedUnits.indexOf(lvlTag) === -1) {
                        progress.completedUnits.push(lvlTag);
                    }
                    if (quizLevelKey === 'expert' && progress.completedUnits.indexOf(quizUnitId) === -1) {
                        progress.completedUnits.push(quizUnitId);
                    }
                }
            }
        }
        var isDailyOnce = isDailyOnceArenaMode(quizUnitId, quizLevelKey);
        if (isDailyOnce) {
            markDailyModeDone(quizUnitId);
        }
        syncProgress();

        var restartBtn = document.getElementById('quizRestartBtn');
        if (restartBtn) {
            restartBtn.hidden = isDailyOnce;
        }

        quizActiveArea.hidden = true;
        quizBottomBar.hidden = true;
        quizSummaryArea.hidden = false;

        var xpLabel = (quizRoundXp >= 0 ? '+' : '') + quizRoundXp + ' XP Net';

        if (quizUnitId === 'survival') {
            if (quizScore >= 10) {
                progress.xp += 50;
                quizRoundXp += 50;
                syncProgress();
            }
            document.getElementById('quizSummaryTitle').textContent = quizScore >= 10 ? 'Survival Legend! ❤️' : 'Survival Run Complete!';
            document.getElementById('quizSummaryScore').textContent = quizScore + ' Answered Before Out of Lives';
            document.getElementById('quizSummaryXp').textContent = (quizRoundXp >= 0 ? '+' : '') + quizRoundXp + ' XP Net';
            document.getElementById('quizSummaryMsg').textContent = quizScore >= 10
                ? 'Incredible endurance! +50 Survival bonus XP awarded!'
                : 'Great run! Come back tomorrow to push past 10 in Survival Mode.';
            return;
        }

        if (quizUnitId === 'lightning') {
            document.getElementById('quizSummaryTitle').textContent = 'Time’s Up! ⚡';
            document.getElementById('quizSummaryScore').textContent = quizScore + ' Correct · ' + quizWrongCount + ' Missed';
            document.getElementById('quizSummaryXp').textContent = xpLabel;
            document.getElementById('quizSummaryMsg').textContent = quizScore >= 10
                ? 'Blazing fast! You crushed the Lightning Blitz!'
                : 'Nice speed! Come back tomorrow to beat your 60-second record.';
            return;
        }

        document.getElementById('quizSummaryTitle').textContent = quizWrongCount === 0 ? 'Flawless Round!' : 'All Questions Mastered!';
        document.getElementById('quizSummaryScore').textContent = quizInitialTotal + ' / ' + quizInitialTotal + ' Mastered (' + quizWrongCount + ' missed)';
        document.getElementById('quizSummaryXp').textContent = xpLabel;

        var msg = 'You stuck with it and mastered every question!';
        if (quizUnitId === 'daily' && pct >= 60) msg = 'Daily Challenge cleared! +50 bonus XP' + (earnedFreeze ? ' & +1 ❄️ Streak Freeze' : '') + ' awarded!';
        else if (quizWrongCount === 0) msg = 'Zero misses! +25 bonus XP. You really know your Scripture!';
        else if (pct >= 80) msg = 'Strong work! You corrected every miss and finished strong.';
        document.getElementById('quizSummaryMsg').textContent = msg;
    }

    quizNextBtn.addEventListener('click', function () {
        if (quizUnitId === 'survival' && quizHearts <= 0) {
            showQuizSummary();
            return;
        }
        if (quizIdx + 1 < quizQueue.length) {
            quizIdx += 1;
            if (quizLevelKey) saveSessionState(quizUnitId, quizLevelKey + '_p' + (quizPackIdx + 1));
            renderQuizQuestion();
        } else {
            showQuizSummary();
        }
    });

    document.getElementById('quizCloseBtn').addEventListener('click', closeQuiz);
    document.getElementById('quizDoneBtn').addEventListener('click', closeQuiz);
    document.getElementById('quizRestartBtn').addEventListener('click', function () {
        var baseTitle = quizUnitTitle.split(' · ')[0];
        openQuiz(quizUnitId, baseTitle, quizLevelKey, true);
    });
    var survivalBtn = document.getElementById('startSurvivalBtn');
    if (survivalBtn) {
        survivalBtn.addEventListener('click', function () {
            openQuiz('survival', 'Survival Mode');
        });
    }
    var openBooksGuideBtn = document.getElementById('openBooksGuideBtn');
    var closeBooksGuideBtn = document.getElementById('closeBooksGuideBtn');
    var booksGuideDrawer = document.getElementById('booksGuideDrawer');
    if (openBooksGuideBtn && booksGuideDrawer) {
        openBooksGuideBtn.addEventListener('click', function () {
            booksGuideDrawer.hidden = !booksGuideDrawer.hidden;
            if (!booksGuideDrawer.hidden) {
                renderBooksKeyPoints();
                booksGuideDrawer.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    }
    if (closeBooksGuideBtn && booksGuideDrawer) {
        closeBooksGuideBtn.addEventListener('click', function () {
            booksGuideDrawer.hidden = true;
        });
    }

    // =========================================================================
    // 66 BOOKS SORTER
    // =========================================================================
    var sorterQueue = [];
    var sorterIdx = 0;
    var sorterScore = 0;
    var sorterLocked = false;
    var SORTER_ROUND = 12;

    var sorterProgressText = document.getElementById('sorterProgressText');
    var sorterProgressFill = document.getElementById('sorterProgressFill');
    var sorterBookName = document.getElementById('sorterBookName');
    var sorterBookSub = document.getElementById('sorterBookSub');
    var sorterBtnOT = document.getElementById('sorterBtnOT');
    var sorterBtnNT = document.getElementById('sorterBtnNT');
    var sorterNextBtn = document.getElementById('sorterNextBtn');
    var sorterRestartBtn = document.getElementById('sorterRestartBtn');

    function startSorterRound() {
        if (!sorterBookName) return;
        sorterQueue = shuffle(DATA.books66).slice(0, SORTER_ROUND);
        sorterIdx = 0;
        sorterScore = 0;
        sorterLocked = false;
        sorterRestartBtn.hidden = true;
        renderSorterBook();
    }

    function renderSorterBook() {
        var b = sorterQueue[sorterIdx];
        if (!b) return;
        sorterLocked = false;
        sorterProgressText.textContent = 'Book ' + (sorterIdx + 1) + ' of ' + sorterQueue.length;
        sorterProgressFill.style.width = Math.round((sorterIdx / sorterQueue.length) * 100) + '%';
        sorterBookName.textContent = b.en;
        sorterBookSub.textContent = '';
        sorterBookSub.style.color = '';
        sorterBtnOT.disabled = false;
        sorterBtnNT.disabled = false;
        sorterNextBtn.hidden = true;
    }

    function handleSorterGuess(choice) {
        if (sorterLocked) return;
        sorterLocked = true;
        sorterBtnOT.disabled = true;
        sorterBtnNT.disabled = true;

        var b = sorterQueue[sorterIdx];
        var ok = b.t === choice;
        var testName = b.t === 'OT' ? 'Old Testament' : 'New Testament';

        progress.answered += 1;
        if (ok) {
            sorterScore += 1;
            progress.xp += 10;
            progress.correct += 1;
            progress.booksSorted += 1;
            progress.streak += 1;
            if (progress.streak > progress.bestStreak) progress.bestStreak = progress.streak;
            sorterBookSub.textContent = 'Correct! +10 XP · ' + b.en + ' is in the ' + testName + ' (' + b.secEn + ').';
            sorterBookSub.style.color = 'var(--green)';
        } else {
            progress.streak = 0;
            sorterBookSub.textContent = b.en + ' is in the ' + testName + ' (' + b.secEn + ').';
            sorterBookSub.style.color = 'var(--clay)';
        }
        syncProgress();
        sorterProgressFill.style.width = Math.round(((sorterIdx + 1) / sorterQueue.length) * 100) + '%';

        if (sorterIdx + 1 < sorterQueue.length) {
            sorterNextBtn.hidden = false;
        } else {
            sorterRestartBtn.hidden = false;
            sorterRestartBtn.textContent = 'Play Again (' + sorterScore + '/' + sorterQueue.length + ')';
        }
    }

    if (sorterBtnOT) sorterBtnOT.addEventListener('click', function () { handleSorterGuess('OT'); });
    if (sorterBtnNT) sorterBtnNT.addEventListener('click', function () { handleSorterGuess('NT'); });
    if (sorterNextBtn) sorterNextBtn.addEventListener('click', function () {
        sorterIdx += 1;
        renderSorterBook();
    });
    if (sorterRestartBtn) sorterRestartBtn.addEventListener('click', startSorterRound);

    // =========================================================================
    // DAILY STUDY REMINDER NOTIFICATIONS
    // =========================================================================
    function loadReminderConfig() {
        try {
            var raw = localStorage.getItem(STORAGE_REMINDER);
            var defaults = {
                enabled: false,
                time: '19:00',
                daily: true,
                service: true,
                events: true,
                messages: true,
                greeterChat: true,
                visitorCards: true,
                pushWhenOpen: false,
                lastNotifiedDate: ''
            };
            if (!raw) return defaults;
            var parsed = JSON.parse(raw);
            return Object.assign(defaults, parsed || {});
        } catch (e) {
            return {
                enabled: false,
                time: '19:00',
                daily: true,
                service: true,
                events: true,
                messages: true,
                greeterChat: true,
                visitorCards: true,
                pushWhenOpen: false,
                lastNotifiedDate: ''
            };
        }
    }

    function applyReminderPrefsToUI(prefs) {
        if (!prefs || typeof prefs !== 'object') return;
        var timeInput = document.getElementById('reminderTimeInput');
        var dailyChk = document.getElementById('reminderDailyCheck');
        var svcChk = document.getElementById('reminderServiceCheck');
        var evtChk = document.getElementById('reminderEventCheck');
        var msgChk = document.getElementById('reminderMessagesCheck');
        var vCardChk = document.getElementById('reminderVisitorCardCheck');
        var gChatChk = document.getElementById('reminderGreeterChatCheck');
        var openChk = document.getElementById('reminderWhenOpenCheck');
        if (timeInput && prefs.time) timeInput.value = prefs.time;
        if (dailyChk && 'daily' in prefs) dailyChk.checked = !!prefs.daily;
        if (svcChk && 'service' in prefs) svcChk.checked = !!prefs.service;
        if (evtChk && 'events' in prefs) evtChk.checked = !!prefs.events;
        if (msgChk && 'messages' in prefs) msgChk.checked = !!prefs.messages;
        if (vCardChk && 'visitorCards' in prefs) vCardChk.checked = !!prefs.visitorCards;
        if (gChatChk && 'greeterChat' in prefs) gChatChk.checked = !!prefs.greeterChat;
        if (openChk && 'pushWhenOpen' in prefs) openChk.checked = !!prefs.pushWhenOpen;
        var c = loadReminderConfig();
        saveReminderConfig(Object.assign(c, prefs));
    }

    function saveReminderConfig(cfg) {
        try { localStorage.setItem(STORAGE_REMINDER, JSON.stringify(cfg)); } catch (e) {}
    }

    function formatReminderTime(hhmm) {
        var parts = (hhmm || '19:00').split(':');
        var h = parseInt(parts[0], 10);
        var m = parts[1] || '00';
        var ampm = h >= 12 ? 'PM' : 'AM';
        var h12 = h % 12 || 12;
        return h12 + ':' + m + ' ' + ampm;
    }

    function showStudyNotification(title, body) {
        var opts = {
            body: body,
            icon: '/assets/img/pwa-192.png',
            badge: '/assets/img/favicon-32.png',
            tag: 'woodson-daily-study',
            data: { url: '/study/' }
        };
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.ready.then(function (reg) {
                if (reg && reg.showNotification) {
                    reg.showNotification(title, opts);
                } else if ('Notification' in window && Notification.permission === 'granted') {
                    new Notification(title, opts);
                }
            }).catch(function () {
                if ('Notification' in window && Notification.permission === 'granted') {
                    new Notification(title, opts);
                }
            });
        } else if ('Notification' in window && Notification.permission === 'granted') {
            new Notification(title, opts);
        }
    }

    function urlBase64ToUint8Array(base64String) {
        var padding = '='.repeat((4 - (base64String.length % 4)) % 4);
        var base64 = (base64String + padding).replace(/\-/g, '+').replace(/_/g, '/');
        var rawData = window.atob(base64);
        var outputArray = new Uint8Array(rawData.length);
        for (var i = 0; i < rawData.length; ++i) {
            outputArray[i] = rawData.charCodeAt(i);
        }
        return outputArray;
    }

    function initStudyReminders() {
        var timeInput = document.getElementById('reminderTimeInput');
        var dailyChk = document.getElementById('reminderDailyCheck');
        var svcChk = document.getElementById('reminderServiceCheck');
        var evtChk = document.getElementById('reminderEventCheck');
        var msgChk = document.getElementById('reminderMessagesCheck');
        var vCardChk = document.getElementById('reminderVisitorCardCheck');
        var gChatChk = document.getElementById('reminderGreeterChatCheck');
        var openChk = document.getElementById('reminderWhenOpenCheck');
        var toggleBtn = document.getElementById('reminderToggleBtn');
        var testBtn = document.getElementById('reminderTestBtn');
        var statusEl = document.getElementById('reminderStatusText');
        var saveStatusEl = document.getElementById('profileNotifSaveStatus');
        if (!timeInput || !toggleBtn || !statusEl) return;

        var supported = ('Notification' in window) && ('serviceWorker' in navigator) && ('PushManager' in window);
        var cfg = loadReminderConfig();
        applyReminderPrefsToUI(cfg);

        var activeSubscription = null;

        function readCurrentPrefs() {
            return {
                time: timeInput.value || '19:00',
                daily: dailyChk ? dailyChk.checked : true,
                service: svcChk ? svcChk.checked : true,
                events: evtChk ? evtChk.checked : true,
                messages: msgChk ? msgChk.checked : true,
                visitorCards: vCardChk ? vCardChk.checked : true,
                greeterChat: gChatChk ? gChatChk.checked : true,
                pushWhenOpen: openChk ? openChk.checked : false
            };
        }

        function flashSavedNotice(text) {
            if (!saveStatusEl) return;
            saveStatusEl.textContent = text;
            saveStatusEl.hidden = false;
            setTimeout(function () {
                if (saveStatusEl.textContent === text) saveStatusEl.hidden = true;
            }, 2600);
        }

        function syncSubscriptionPrefs(saveToAccount) {
            var prefs = readCurrentPrefs();
            var c = loadReminderConfig();
            saveReminderConfig(Object.assign(c, prefs));

            var tasks = [];
            if (saveToAccount && authUser) {
                tasks.push(
                    fetch('api.php?action=update_profile', {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ notif_prefs: prefs })
                    })
                    .then(function (r) { return r.json(); })
                    .then(function (res) {
                        if (res && res.ok && res.user) {
                            authUser = res.user;
                            flashSavedNotice('Notification preferences saved.');
                        }
                    })
                    .catch(function () {})
                );
            }
            if (activeSubscription) {
                tasks.push(
                    fetch('api.php?action=push_subscribe', {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            subscription: activeSubscription.toJSON(),
                            reminder_enabled: prefs.daily,
                            reminder_time: prefs.time,
                            service_reminders: prefs.service,
                            event_reminders: prefs.events,
                            message_alerts: prefs.messages,
                            greeter_chat_alerts: prefs.greeterChat,
                            visitor_card_alerts: prefs.visitorCards,
                            push_when_open: prefs.pushWhenOpen,
                            tz_offset_min: new Date().getTimezoneOffset()
                        })
                    }).then(function (r) { return r.json(); }).catch(function () {})
                );
            }
            return Promise.all(tasks);
        }

        function renderReminderUI() {
            if (!supported) {
                toggleBtn.disabled = true;
                toggleBtn.textContent = 'Not Supported';
                if (testBtn) testBtn.hidden = true;
                statusEl.textContent = 'True Push requires HTTPS and a compatible browser (on iPhone/iPad, install the app to your Home Screen first).';
                return;
            }
            if (Notification.permission === 'denied') {
                toggleBtn.textContent = 'Blocked in Browser';
                toggleBtn.disabled = true;
                if (testBtn) testBtn.hidden = true;
                statusEl.textContent = 'Notifications are blocked in browser settings. Enable them for this site to receive push alerts.';
                return;
            }
            toggleBtn.disabled = false;
            if (activeSubscription && Notification.permission === 'granted') {
                toggleBtn.textContent = 'Disable Push';
                toggleBtn.className = 'btn-cta btn-cta-secondary';
                if (testBtn) testBtn.hidden = false;
                var whenOpenText = (openChk && openChk.checked) ? ' · pushes while open' : ' · muted while open';
                statusEl.textContent = 'Push active — daily study at ' + formatReminderTime(timeInput.value) + whenOpenText + '.';
            } else {
                toggleBtn.textContent = 'Enable Push Notifications';
                toggleBtn.className = 'btn-cta btn-cta-primary';
                if (testBtn) testBtn.hidden = true;
                statusEl.textContent = 'Push notifications are currently off on this device.';
            }
        }

        if (supported) {
            navigator.serviceWorker.ready.then(function (reg) {
                return reg.pushManager.getSubscription();
            }).then(function (sub) {
                activeSubscription = sub || null;
                if (activeSubscription) syncSubscriptionPrefs(false);
                renderReminderUI();
            }).catch(function () {
                renderReminderUI();
            });
        } else {
            renderReminderUI();
        }

        [timeInput, dailyChk, svcChk, evtChk, msgChk, vCardChk, gChatChk, openChk].forEach(function (el) {
            if (!el) return;
            el.addEventListener('change', function () {
                syncSubscriptionPrefs(true).then(renderReminderUI);
            });
        });

        toggleBtn.addEventListener('click', function () {
            if (!supported) return;
            if (activeSubscription) {
                var oldEndpoint = activeSubscription.endpoint;
                activeSubscription.unsubscribe().then(function () {
                    activeSubscription = null;
                    return fetch('api.php?action=push_unsubscribe', {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ endpoint: oldEndpoint })
                    });
                }).then(renderReminderUI);
                return;
            }

            toggleBtn.disabled = true;
            statusEl.textContent = 'Subscribing device for push notifications...';
            Notification.requestPermission().then(function (perm) {
                if (perm !== 'granted') {
                    renderReminderUI();
                    return;
                }
                return fetch('api.php?action=push_vapid_key', { credentials: 'same-origin' })
                    .then(function (r) { return r.json(); })
                    .then(function (res) {
                        if (!res || !res.ok || !res.publicKey) {
                            throw new Error((res && res.error) || 'VAPID key unavailable.');
                        }
                        return navigator.serviceWorker.ready.then(function (reg) {
                            return reg.pushManager.subscribe({
                                userVisibleOnly: true,
                                applicationServerKey: urlBase64ToUint8Array(res.publicKey)
                            });
                        });
                    })
                    .then(function (sub) {
                        activeSubscription = sub;
                        return syncSubscriptionPrefs();
                    })
                    .then(function () {
                        renderReminderUI();
                    })
                    .catch(function (err) {
                        statusEl.textContent = 'Could not enable push: ' + (err && err.message ? err.message : 'Unknown error');
                        toggleBtn.disabled = false;
                    });
            });
        });

        if (testBtn) {
            testBtn.addEventListener('click', function () {
                if (!activeSubscription) return;
                testBtn.disabled = true;
                fetch('api.php?action=push_test', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ endpoint: activeSubscription.endpoint })
                })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    testBtn.disabled = false;
                    statusEl.textContent = (res && res.ok && res.sent > 0)
                        ? 'Test push sent! You should see it on your device.'
                        : ('Push test failed: ' + ((res && res.error) || 'Check HTTPS & browser permissions.'));
                })
                .catch(function () {
                    testBtn.disabled = false;
                    statusEl.textContent = 'Connection error sending test push.';
                });
            });
        }
    }

    // =========================================================================
    // ADMIN PANEL (pyledw ONLY: GROUPS, SCORE ADJUSTMENTS, USER DELETION)
    // =========================================================================
    var adminMergeUsersCache = [];
    window.__updateAdminMergePreview = function (usersList) {
        if (Array.isArray(usersList)) adminMergeUsersCache = usersList;
        var selA = document.getElementById('adminMergeUserA');
        var selB = document.getElementById('adminMergeUserB');
        var lblA = document.getElementById('adminMergePrimaryALabel');
        var lblB = document.getElementById('adminMergePrimaryBLabel');
        var radB = document.getElementById('adminMergePrimaryB');
        var prev = document.getElementById('adminMergePreview');
        if (!selA || !selB) return;
        var idA = parseInt(selA.value || '0', 10);
        var idB = parseInt(selB.value || '0', 10);
        var uA = adminMergeUsersCache.filter(function (u) { return u.id === idA; })[0];
        var uB = adminMergeUsersCache.filter(function (u) { return u.id === idB; })[0];
        if (lblA) lblA.textContent = uA ? ('@' + uA.username + ' (' + uA.displayName + ')') : 'Account A';
        if (lblB) lblB.textContent = uB ? ('@' + uB.username + ' (' + uB.displayName + ')') : 'Account B';
        if (!prev) return;
        if (!uA || !uB) {
            prev.textContent = 'Select two different accounts to combine their XP, progress, messages, groups, and visitor links into one login.';
            return;
        }
        if (uA.id === uB.id) {
            prev.textContent = 'Please choose two different accounts.';
            return;
        }
        var keepB = !!(radB && radB.checked);
        var primary = keepB ? uB : uA;
        var duplicate = keepB ? uA : uB;
        prev.textContent = 'Will keep @' + primary.username + ' as the primary login, merge @' + duplicate.username + '’s progress, messages, groups, push subscriptions, and visitor links into it, and delete @' + duplicate.username + '.';
    };

    var adminMergeForm = document.getElementById('adminMergeUsersForm');
    if (adminMergeForm) {
        ['adminMergeUserA', 'adminMergeUserB', 'adminMergePrimaryA', 'adminMergePrimaryB'].forEach(function (id) {
            var el = document.getElementById(id);
            if (el) {
                el.addEventListener('change', function () {
                    window.__updateAdminMergePreview();
                });
            }
        });
        adminMergeForm.addEventListener('submit', function (e) {
            e.preventDefault();
            var selA = document.getElementById('adminMergeUserA');
            var selB = document.getElementById('adminMergeUserB');
            var radB = document.getElementById('adminMergePrimaryB');
            var idA = parseInt(selA ? selA.value : '0', 10);
            var idB = parseInt(selB ? selB.value : '0', 10);
            if (!idA || !idB || idA === idB) {
                setAdminStatus('Please choose two different accounts to merge.');
                return;
            }
            var keepB = !!(radB && radB.checked);
            var targetId = keepB ? idB : idA;
            var sourceId = keepB ? idA : idB;
            var uTarget = adminMergeUsersCache.filter(function (u) { return u.id === targetId; })[0];
            var uSource = adminMergeUsersCache.filter(function (u) { return u.id === sourceId; })[0];
            var tName = uTarget ? ('@' + uTarget.username) : ('#' + targetId);
            var sName = uSource ? ('@' + uSource.username) : ('#' + sourceId);
            if (!confirm('Merge ' + sName + ' INTO ' + tName + '?\n\n' + tName + ' will be kept as the primary login, and ' + sName + ' will be deleted.')) return;
            fetch('api.php?action=admin_merge_users', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ source_user_id: sourceId, target_user_id: targetId })
            }).then(function (r) { return r.json(); }).then(function (out) {
                if (out && out.ok) {
                    setAdminStatus('Merged ' + sName + ' into ' + tName + '.');
                    if (selA) selA.value = '';
                    if (selB) selB.value = '';
                    window.__updateAdminMergePreview();
                    loadAdminOverview();
                    loadLeaderboard();
                } else {
                    setAdminStatus((out && out.error) || 'Could not merge accounts.');
                }
            });
        });
    }

    var adminCreateGroupForm = document.getElementById('adminCreateGroupForm');
    if (adminCreateGroupForm) {
        adminCreateGroupForm.addEventListener('submit', function (e) {
            e.preventDefault();
            var inp = document.getElementById('adminNewGroupName');
            var name = (inp ? inp.value : '').trim();
            if (!name) return;
            fetch('api.php?action=admin_create_group', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ name: name })
            })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (res && res.ok) {
                    if (inp) inp.value = '';
                    setAdminStatus('Group "' + res.name + '" created.');
                    loadAdminOverview();
                    loadLeaderboard();
                } else {
                    setAdminStatus((res && res.error) || 'Could not create group.');
                }
            });
        });
    }

    var adminSendPushForm = document.getElementById('adminSendPushForm');
    if (adminSendPushForm) {
        adminSendPushForm.addEventListener('submit', function (e) {
            e.preventDefault();
            var gidEl = document.getElementById('adminPushTargetGroup');
            var titleEl = document.getElementById('adminPushTitle');
            var bodyEl = document.getElementById('adminPushBody');
            var schedEl = document.getElementById('adminPushScheduleAt');
            var body = (bodyEl ? bodyEl.value : '').trim();
            if (!body) return;
            fetch('api.php?action=admin_send_push', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    group_id: parseInt(gidEl ? gidEl.value : '0', 10) || 0,
                    title: (titleEl ? titleEl.value : '').trim() || 'Woodson Chapel',
                    body: body,
                    send_at: (schedEl && schedEl.value) ? new Date(schedEl.value).toISOString() : '',
                    url: '/study/?tab=mailbox'
                })
            })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (res && res.ok) {
                    if (bodyEl) bodyEl.value = '';
                    if (schedEl) schedEl.value = '';
                    if (res.scheduled) {
                        setAdminStatus('Push scheduled for ' + res.send_at + ' UTC.');
                    } else {
                        setAdminStatus('Delivered to ' + (res.deliveredToMailbox || 0) + ' mailbox(es) & pushed to ' + (res.sent || 0) + ' device(s).');
                    }
                } else {
                    setAdminStatus((res && res.error) || 'Could not send push notification.');
                }
            });
        });
    }

    function setAdminStatus(msg) {
        var el = document.getElementById('adminStatusMsg');
        if (!el) return;
        el.textContent = msg;
        el.hidden = !msg;
    }

    function loadAdminOverview() {
        var gList = document.getElementById('adminGroupList');
        var uList = document.getElementById('adminUserList');
        if (!gList || !uList) return;
        fetch('api.php?action=admin_overview', { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (!res || !res.ok) return;
                var groups = res.groups || [];
                var users = res.users || [];

                var targetSel = document.getElementById('adminPushTargetGroup');
                if (targetSel) {
                    targetSel.innerHTML = '<option value="0">Everyone (All Subscribed Devices)</option>';
                    groups.forEach(function (g) {
                        var opt = document.createElement('option');
                        opt.value = String(g.id);
                        opt.textContent = 'Group: ' + g.name + ' (' + g.memberCount + ')';
                        targetSel.appendChild(opt);
                    });
                }

                gList.innerHTML = '';
                if (groups.length === 0) {
                    gList.innerHTML = '<p style="margin:0; font-size:0.82rem; color:var(--ink-soft);">No groups yet.</p>';
                } else {
                    groups.forEach(function (g) {
                        var row = document.createElement('div');
                        row.className = 'admin-row';
                        row.innerHTML =
                            '<div class="admin-row-head">' +
                                '<strong>' + escapeHtml(g.name) + ' <span style="font-weight:600; color:var(--ink-soft);">(' + g.memberCount + ' members)</span></strong>' +
                                '<button type="button" class="admin-mini-btn is-danger">Delete Group</button>' +
                            '</div>';
                        row.querySelector('button').addEventListener('click', function () {
                            if (!confirm('Delete group "' + g.name + '"?')) return;
                            fetch('api.php?action=admin_delete_group', {
                                method: 'POST',
                                credentials: 'same-origin',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({ group_id: g.id })
                            }).then(function () {
                                setAdminStatus('Deleted group "' + g.name + '".');
                                loadAdminOverview();
                                loadLeaderboard();
                            });
                        });
                        gList.appendChild(row);
                    });
                }

                uList.innerHTML = '';
                // Populate Merge Two Accounts dropdowns
                var mergeSelA = document.getElementById('adminMergeUserA');
                var mergeSelB = document.getElementById('adminMergeUserB');
                var mergeLabelOf = function (u) {
                    return u.displayName + ' (@' + u.username + (u.email ? (' · ' + u.email) : '') + ') — ' + u.xp + ' XP';
                };
                if (mergeSelA && mergeSelB) {
                    var prevA = mergeSelA.value;
                    var prevB = mergeSelB.value;
                    mergeSelA.innerHTML = '<option value="">Select first account...</option>';
                    mergeSelB.innerHTML = '<option value="">Select second account...</option>';
                    users.forEach(function (u) {
                        var oA = document.createElement('option');
                        oA.value = String(u.id);
                        oA.textContent = mergeLabelOf(u);
                        mergeSelA.appendChild(oA);
                        var oB = document.createElement('option');
                        oB.value = String(u.id);
                        oB.textContent = mergeLabelOf(u);
                        mergeSelB.appendChild(oB);
                    });
                    mergeSelA.value = prevA;
                    mergeSelB.value = prevB;
                    if (typeof window.__updateAdminMergePreview === 'function') {
                        window.__updateAdminMergePreview(users);
                    }
                }

                users.forEach(function (u) {
                    var row = document.createElement('div');
                    row.className = 'admin-row';
                    var memberIds = (u.groups || []).map(function (g) { return g.id; });
                    var groupChecks = groups.map(function (g) {
                        var inG = memberIds.indexOf(g.id) !== -1;
                        return '<button type="button" class="admin-mini-btn" data-gid="' + g.id + '" data-in="' + (inG ? '1' : '0') + '">' +
                            (inG ? '&#10003; ' : '+ ') + escapeHtml(g.name) + '</button>';
                    }).join('');

                    var isSelf = !!(authUser && authUser.id === u.id);
                    var greeterBtnLabel = u.isExplicitGreeter
                        ? '&#128075; Greeter'
                        : (u.isAdmin ? '&#128075; Greeter (via Admin)' : '+ Make Greeter');
                    row.innerHTML =
                        '<div class="admin-row-head">' +
                            '<span><strong>' + escapeHtml(u.displayName) + '</strong> <small style="color:var(--ink-soft);">@' + escapeHtml(u.username) + (u.email ? (' · ' + escapeHtml(u.email)) : '') + '</small></span>' +
                            '<div style="display:flex; gap:0.35rem; align-items:center; flex-wrap:wrap;">' +
                                '<button type="button" class="admin-mini-btn" data-toggle-greeter="1">' + greeterBtnLabel + '</button>' +
                                '<button type="button" class="admin-mini-btn" data-toggle-admin="1">' + (u.isAdmin ? '&#9733; Admin' : '+ Make Admin') + '</button>' +
                                (isSelf ? '' : '<button type="button" class="admin-mini-btn" data-merge="1">Merge...</button>') +
                                (isSelf ? '' : '<button type="button" class="admin-mini-btn is-danger" data-del="1">Delete</button>') +
                            '</div>' +
                        '</div>' +
                        '<div class="admin-row-controls">' +
                            '<label style="font-size:0.78rem; font-weight:700;">XP:</label>' +
                            '<input type="number" class="admin-xp-input" min="0" max="500000" value="' + u.xp + '">' +
                            '<button type="button" class="admin-mini-btn" data-save-xp="1">Save XP</button>' +
                            groupChecks +
                        '</div>';

                    var mergeBtn = row.querySelector('[data-merge]');
                    if (mergeBtn) {
                        mergeBtn.addEventListener('click', function () {
                            var selA = document.getElementById('adminMergeUserA');
                            var selB = document.getElementById('adminMergeUserB');
                            var form = document.getElementById('adminMergeUsersForm');
                            if (selA && selB) {
                                selA.value = String(u.id);
                                if (selB.value === String(u.id)) selB.value = '';
                                if (typeof window.__updateAdminMergePreview === 'function') {
                                    window.__updateAdminMergePreview(users);
                                }
                                if (form) {
                                    form.scrollIntoView({ behavior: 'smooth', block: 'center' });
                                }
                                selB.focus();
                            }
                        });
                    }

                    var greeterToggleBtn = row.querySelector('[data-toggle-greeter]');
                    if (greeterToggleBtn) {
                        greeterToggleBtn.addEventListener('click', function () {
                            fetch('api.php?action=admin_toggle_greeter', {
                                method: 'POST',
                                credentials: 'same-origin',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({ user_id: u.id, is_greeter: !u.isExplicitGreeter })
                            }).then(function (r) { return r.json(); }).then(function (out) {
                                if (out && out.ok) {
                                    setAdminStatus((out.is_explicit_greeter ? 'Granted' : 'Removed') + ' Greeter role for ' + u.displayName + '.');
                                    loadAdminOverview();
                                } else {
                                    setAdminStatus((out && out.error) || 'Could not update Greeter status.');
                                }
                            });
                        });
                    }

                    var adminToggleBtn = row.querySelector('[data-toggle-admin]');
                    if (adminToggleBtn) {
                        adminToggleBtn.addEventListener('click', function () {
                            fetch('api.php?action=admin_toggle_admin', {
                                method: 'POST',
                                credentials: 'same-origin',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({ user_id: u.id, is_admin: !u.isAdmin })
                            }).then(function (r) { return r.json(); }).then(function (out) {
                                if (out && out.ok) {
                                    setAdminStatus((out.is_admin ? 'Granted' : 'Removed') + ' Admin for ' + u.displayName + '.');
                                    loadAdminOverview();
                                } else {
                                    setAdminStatus((out && out.error) || 'Could not update admin status.');
                                }
                            });
                        });
                    }

                    var saveXpBtn = row.querySelector('[data-save-xp]');
                    var xpInput = row.querySelector('.admin-xp-input');
                    if (saveXpBtn && xpInput) {
                        saveXpBtn.addEventListener('click', function () {
                            var val = parseInt(xpInput.value, 10) || 0;
                            fetch('api.php?action=admin_adjust_score', {
                                method: 'POST',
                                credentials: 'same-origin',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({ user_id: u.id, xp: val })
                            }).then(function (r) { return r.json(); }).then(function (out) {
                                if (out && out.ok) {
                                    setAdminStatus('Updated ' + u.displayName + ' to ' + out.xp + ' XP.');
                                    loadLeaderboard();
                                }
                            });
                        });
                    }

                    var delBtn = row.querySelector('[data-del]');
                    if (delBtn) {
                        delBtn.addEventListener('click', function () {
                            if (!confirm('Delete user @' + u.username + ' permanently?')) return;
                            fetch('api.php?action=admin_delete_user', {
                                method: 'POST',
                                credentials: 'same-origin',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({ user_id: u.id })
                            }).then(function (r) { return r.json(); }).then(function (out) {
                                if (out && out.ok) {
                                    setAdminStatus('Deleted user @' + u.username + '.');
                                    loadAdminOverview();
                                    loadLeaderboard();
                                }
                            });
                        });
                    }

                    row.querySelectorAll('[data-gid]').forEach(function (gBtn) {
                        gBtn.addEventListener('click', function () {
                            var gid = parseInt(gBtn.getAttribute('data-gid'), 10);
                            var currentlyIn = gBtn.getAttribute('data-in') === '1';
                            fetch('api.php?action=admin_assign_group', {
                                method: 'POST',
                                credentials: 'same-origin',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({ user_id: u.id, group_id: gid, member: !currentlyIn })
                            }).then(function () {
                                setAdminStatus((currentlyIn ? 'Removed ' : 'Added ') + u.displayName + ' ' + (currentlyIn ? 'from' : 'to') + ' group.');
                                loadAdminOverview();
                                loadLeaderboard();
                            });
                        });
                    });

                    uList.appendChild(row);
                });
            });
    }

    // =========================================================================
    // AUTO-CHECK PUSH PERMISSION ON LOGIN / NEW DEVICE + IN-APP MAILBOX
    // =========================================================================
    function ensurePushSubscribedOnLogin() {
        var banner = document.getElementById('pushPromptBanner');
        if (!authUser) {
            if (banner) banner.hidden = true;
            return;
        }
        if (!('Notification' in window) || !('serviceWorker' in navigator) || !('PushManager' in window)) return;
        if (Notification.permission === 'denied') {
            if (banner) banner.hidden = true;
            return;
        }
        navigator.serviceWorker.ready.then(function (reg) {
            return reg.pushManager.getSubscription().then(function (existing) {
                if (existing && Notification.permission === 'granted') {
                    if (banner) banner.hidden = true;
                    var cfg = loadReminderConfig();
                    return fetch('api.php?action=push_subscribe', {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            subscription: existing.toJSON(),
                            reminder_enabled: cfg.daily !== false,
                            reminder_time: cfg.time || '19:00',
                            service_reminders: cfg.service !== false,
                            event_reminders: cfg.events !== false,
                            tz_offset_min: new Date().getTimezoneOffset()
                        })
                    });
                }
                if (banner && sessionStorage.getItem('woodson_push_banner_later') !== '1') {
                    banner.hidden = false;
                }
            });
        }).catch(function () {});
    }

    var pushBannerEnableBtn = document.getElementById('pushBannerEnableBtn');
    var pushBannerDismissBtn = document.getElementById('pushBannerDismissBtn');
    if (pushBannerDismissBtn) {
        pushBannerDismissBtn.addEventListener('click', function () {
            var banner = document.getElementById('pushPromptBanner');
            if (banner) banner.hidden = true;
            try { sessionStorage.setItem('woodson_push_banner_later', '1'); } catch (e) {}
        });
    }
    if (pushBannerEnableBtn) {
        pushBannerEnableBtn.addEventListener('click', function () {
            var toggleBtn = document.getElementById('reminderToggleBtn');
            var banner = document.getElementById('pushPromptBanner');
            if (toggleBtn && !toggleBtn.disabled) {
                toggleBtn.click();
            }
            if (banner) banner.hidden = true;
        });
    }

    var mailboxUsersCache = [];
    var mailboxInboxCache = [];
    var mailboxSentCache = [];
    var mailboxTypingIds = [];
    var mailboxGreeterTypingNames = [];
    var mailboxGroupThreads = [];
    var mailboxGroupTypingNames = {};
    var mailboxThreadStates = {};
    var mailboxShowArchived = false;
    var activeChatPartnerId = null;
    var activeChatPartnerName = '';
    var lastChatRenderSig = '';
    var lastTypingPingAt = 0;
    var pendingDeepLinkChatId = 0;

    function formatRecipientOption(u) {
        return u.name + ' (@' + u.username + ')';
    }

    function resolveRecipientId(inputText) {
        var val = (inputText || '').trim().toLowerCase();
        if (!val) return 0;
        for (var i = 0; i < mailboxUsersCache.length; i++) {
            var u = mailboxUsersCache[i];
            if (formatRecipientOption(u).toLowerCase() === val || u.username.toLowerCase() === val || ('@' + u.username.toLowerCase()) === val || u.name.toLowerCase() === val) {
                return u.id;
            }
        }
        return 0;
    }

    function buildThreads() {
        var map = {};
        function ensureThread(pid, pname) {
            var key = String(pid);
            if (!map[key]) {
                map[key] = { partnerId: pid, partnerName: pname || 'Woodson Chapel', messages: [], unread: 0, lastId: 0 };
            }
            return map[key];
        }

        if (authUser && (authUser.isGreeter || authUser.isAdmin)) {
            ensureThread(-1, 'Greeters Team Chat');
        }
        mailboxGroupThreads.forEach(function (gt) {
            ensureThread(gt.threadId, gt.title);
        });

        mailboxInboxCache.forEach(function (m) {
            var t = ensureThread(m.senderId, m.senderName);
            t.messages.push({
                id: m.id,
                mine: false,
                authorId: m.authorId !== undefined ? m.authorId : m.senderId,
                authorName: m.authorName || '',
                body: m.body,
                subject: m.subject,
                isRead: m.isRead,
                createdAt: m.createdAt
            });
            if (!m.isRead) t.unread += 1;
            if (m.id > t.lastId) t.lastId = m.id;
        });

        mailboxSentCache.forEach(function (m) {
            var t = ensureThread(m.recipientId, m.recipientName);
            t.messages.push({
                id: m.id,
                mine: true,
                authorName: (authUser && authUser.name) || 'You',
                body: m.body,
                subject: m.subject,
                isRead: true,
                createdAt: m.createdAt
            });
            if (m.id > t.lastId) t.lastId = m.id;
        });

        var list = Object.keys(map).map(function (k) {
            map[k].messages.sort(function (a, b) { return a.id - b.id; });
            map[k].state = mailboxThreadStates[String(map[k].partnerId)] || 'active';
            return map[k];
        });
        list.sort(function (a, b) {
            if (a.partnerId === -1 && b.partnerId !== -1) return -1;
            if (b.partnerId === -1 && a.partnerId !== -1) return 1;
            return b.lastId - a.lastId;
        });
        return list;
    }

    function classifyNotifMeta(n) {
        var d = (n && n.data && typeof n.data === 'object') ? n.data : {};
        var cat = d.category || '';
        var pid = (d.partnerId !== undefined && d.partnerId !== null) ? Number(d.partnerId) : null;
        var tag = String((n && n.tag) || '');
        var url = String(d.url || '');
        if (!cat) {
            var chatTag = tag.match(/^woodson-chat-(\d+)$/);
            var chatUrl = url.match(/[?&]chat=(\d+)/);
            if (chatTag) {
                cat = 'message';
                pid = Number(chatTag[1]);
            } else if (chatUrl) {
                cat = 'message';
                pid = Number(chatUrl[1]);
            } else if (tag === 'woodson-announcement' || url.indexOf('tab=mailbox') !== -1) {
                cat = 'announcement';
                pid = 0;
            } else if (tag === 'woodson-service-reminder' || url.indexOf('/visit') !== -1) {
                cat = 'service';
            } else {
                cat = 'study';
            }
        }
        return { category: cat, partnerId: pid };
    }

    function dismissAppNotifications(opts) {
        if (!('serviceWorker' in navigator)) return;
        var categories = (opts && Array.isArray(opts.categories)) ? opts.categories : null;
        var targetPartner = (opts && opts.partnerId !== undefined && opts.partnerId !== null) ? Number(opts.partnerId) : null;
        navigator.serviceWorker.ready.then(function (reg) {
            if (reg && reg.active) {
                try {
                    reg.active.postMessage({
                        type: 'DISMISS_NOTIFICATIONS',
                        categories: categories,
                        partnerId: targetPartner
                    });
                } catch (e) {}
            }
            if (reg && typeof reg.getNotifications === 'function') {
                reg.getNotifications().then(function (list) {
                    list.forEach(function (n) {
                        var meta = classifyNotifMeta(n);
                        if (categories && categories.indexOf(meta.category) === -1) return;
                        if (targetPartner !== null && (meta.category === 'message' || meta.category === 'announcement')) {
                            if (meta.partnerId === null || isNaN(meta.partnerId)) {
                                if (targetPartner !== 0) return;
                            } else if (meta.partnerId !== targetPartner) {
                                return;
                            }
                        }
                        try { n.close(); } catch (e) {}
                    });
                }).catch(function () {});
            }
        }).catch(function () {});
    }

    function syncAppBadge(unreadCount) {
        try {
            if (unreadCount > 0 && typeof navigator.setAppBadge === 'function') {
                navigator.setAppBadge(unreadCount).catch(function () {});
            } else if (typeof navigator.clearAppBadge === 'function') {
                navigator.clearAppBadge().catch(function () {});
            }
        } catch (e) {}
    }

    function onStudyAppVisible() {
        if (document.visibilityState && document.visibilityState !== 'visible') return;
        // Opening or returning to the Study app auto-dismisses study & service reminders
        dismissAppNotifications({ categories: ['study', 'service'] });
        if (activeChatPartnerId !== null) {
            dismissAppNotifications({ categories: ['message', 'announcement'], partnerId: activeChatPartnerId });
        }
        updateOfflineStatusBanner();
        if (typeof navigator === 'undefined' || navigator.onLine !== false) {
            flushOfflineSyncIfNeeded(true);
        }
    }

    document.addEventListener('visibilitychange', onStudyAppVisible);
    window.addEventListener('focus', onStudyAppVisible);

    function openChatThread(partnerId, partnerName) {
        activeChatPartnerId = partnerId;
        activeChatPartnerName = partnerName || 'Conversation';
        dismissAppNotifications({ categories: ['message', 'announcement'], partnerId: partnerId });
        renderMailboxList();
    }

    function renderMailboxList() {
        var listEl = document.getElementById('mailboxList');
        var threadView = document.getElementById('chatThreadView');
        var threadsLabel = document.getElementById('mailThreadsLabel');
        var composeCard = document.getElementById('mailComposeCard');
        if (!listEl) return;

        var threads = buildThreads();

        if (activeChatPartnerId !== null && threadView) {
            var thread = threads.filter(function (t) { return t.partnerId === activeChatPartnerId; })[0];
            if (composeCard) composeCard.hidden = true;
            if (threadsLabel) threadsLabel.hidden = true;
            listEl.hidden = true;
            threadView.hidden = false;
            syncChatViewportHeight();

            var partnerEl = document.getElementById('chatThreadPartner');
            var visitorPortalLink = document.getElementById('chatOpenVisitorsLink');
            var bubblesEl = document.getElementById('chatBubblesList');
            var replyForm = document.getElementById('chatReplyForm');
            var isGroupChat = (activeChatPartnerId === -1 || activeChatPartnerId <= -1001);
            if (partnerEl) {
                partnerEl.textContent = (activeChatPartnerId === -1)
                    ? '👋 Greeters Team Chat'
                    : (activeChatPartnerId <= -1001 ? ('👥 ' + (thread ? thread.partnerName : activeChatPartnerName)) : (thread ? thread.partnerName : activeChatPartnerName));
            }
            if (visitorPortalLink) {
                visitorPortalLink.hidden = !(isGroupChat && authUser && (authUser.isGreeter || authUser.isAdmin));
            }
            if (replyForm) replyForm.hidden = (activeChatPartnerId === 0);

            if (bubblesEl) {
                var msgs = thread ? thread.messages : [];
                var sig = activeChatPartnerId + ':' + msgs.length + ':' + (msgs.length ? msgs[msgs.length - 1].id : 0);
                if (sig !== lastChatRenderSig) {
                    lastChatRenderSig = sig;
                    bubblesEl.innerHTML = '';
                    if (msgs.length === 0 && activeChatPartnerId === -1) {
                        var emptyNote = document.createElement('p');
                        emptyNote.className = 'leaderboard-empty';
                        emptyNote.textContent = 'Greeters Team Chat — messages & Connection Card alerts appear here live.';
                        bubblesEl.appendChild(emptyNote);
                    }
                    msgs.forEach(function (m) {
                        var isSystemCard = (activeChatPartnerId === -1 && !m.mine && (m.authorId === 0 || m.authorName === 'Connection Card'));
                        var b = document.createElement('div');
                        b.className = 'chat-bubble ' + (isSystemCard ? 'is-system-card' : (m.mine ? 'is-mine' : 'is-theirs'));
                        var dt = m.createdAt ? new Date(m.createdAt).toLocaleString([], { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' }) : '';
                        var showSubj = m.subject && m.subject !== 'Message' && m.subject !== 'Chat' && m.subject !== 'Greeters Chat' && m.subject !== 'Group Chat' && m.subject.indexOf('Re:') !== 0 && m.subject.indexOf('Welcome: ') !== 0;
                        var rawText = showSubj ? (m.subject + '\n' + m.body) : m.body;

                        var visitorMatch = String(rawText || '').match(/\s*\[visitor:#(\d+)\]\s*$/);
                        var linkedVisitorId = visitorMatch ? parseInt(visitorMatch[1], 10) : 0;
                        var cleanText = visitorMatch ? rawText.replace(/\s*\[visitor:#\d+\]\s*$/, '') : rawText;

                        if (isGroupChat && !m.mine && !isSystemCard) {
                            var senderEl = document.createElement('strong');
                            senderEl.className = 'chat-bubble-sender';
                            senderEl.textContent = m.authorName || 'Greeter';
                            b.appendChild(senderEl);
                        }

                        var bodySpan = document.createElement('span');
                        bodySpan.textContent = cleanText;
                        b.appendChild(bodySpan);

                        if (linkedVisitorId > 0) {
                            var vLink = document.createElement('a');
                            vLink.className = 'chat-visitor-chip';
                            vLink.href = '../greeters.php?visitor=' + linkedVisitorId;
                            vLink.textContent = 'View Visitor Card & Notes →';
                            b.appendChild(vLink);
                        }

                        var metaSpan = document.createElement('span');
                        metaSpan.className = 'chat-bubble-meta';
                        metaSpan.textContent = dt;
                        b.appendChild(metaSpan);

                        bubblesEl.appendChild(b);

                        if (!m.mine && !m.isRead) {
                            m.isRead = true;
                            fetch('api.php?action=message_mark_read', {
                                method: 'POST',
                                credentials: 'same-origin',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({ message_id: m.id })
                            });
                        }
                    });
                    bubblesEl.scrollTop = bubblesEl.scrollHeight;
                    dismissAppNotifications({ categories: ['message', 'announcement'], partnerId: activeChatPartnerId });
                }
            }
            var archBtn = document.getElementById('chatArchiveBtn');
            if (archBtn) {
                var isCurArch = !!(thread && thread.state === 'archived');
                archBtn.textContent = isCurArch ? 'Unarchive' : 'Archive';
            }
            var typingEl = document.getElementById('chatTypingIndicator');
            if (typingEl) {
                var isTyping = mailboxTypingIds.indexOf(activeChatPartnerId) !== -1;
                var isGrpChat = (activeChatPartnerId === -1 || activeChatPartnerId <= -1001);
                var gTypeNames = activeChatPartnerId <= -1001
                    ? (mailboxGroupTypingNames[String(activeChatPartnerId)] || [])
                    : mailboxGreeterTypingNames;
                if (isGrpChat && gTypeNames.length > 0) {
                    typingEl.textContent = gTypeNames.join(', ') + (gTypeNames.length === 1 ? ' is typing...' : ' are typing...');
                } else if (isGrpChat) {
                    typingEl.textContent = 'Someone is typing...';
                } else {
                    typingEl.textContent = (thread ? thread.partnerName : activeChatPartnerName) + ' is typing...';
                }
                typingEl.hidden = !isTyping;
            }
            return;
        }
        lastChatRenderSig = '';

        var filterBar = document.getElementById('mailFilterBar');
        if (filterBar) filterBar.hidden = false;
        var archCountEl = document.getElementById('mailArchivedCount');
        if (archCountEl) {
            var visibleArchCount = threads.filter(function (t) { return t.state === 'archived' && t.messages.length > 0; }).length;
            archCountEl.textContent = '(' + visibleArchCount + ')';
            archCountEl.hidden = !(visibleArchCount > 0);
        }
        var showActiveBtn = document.getElementById('mailShowActiveBtn');
        var showArchBtn = document.getElementById('mailShowArchivedBtn');
        if (showActiveBtn) showActiveBtn.classList.toggle('is-active', !mailboxShowArchived);
        if (showArchBtn) showArchBtn.classList.toggle('is-active', mailboxShowArchived);

        if (threadView) threadView.hidden = true;
        syncChatViewportHeight();
        var isTempGuest = !!(authUser && authUser.isTemp);
        var mailNewBtnEl = document.getElementById('mailNewChatBtn');
        if (mailNewBtnEl) mailNewBtnEl.hidden = isTempGuest;
        if (isTempGuest && composeCard) composeCard.hidden = true;
        if (threadsLabel) threadsLabel.hidden = false;
        listEl.hidden = false;
        listEl.innerHTML = '';

        var visibleThreads = threads.filter(function (t) {
            if (mailboxShowArchived) return t.state === 'archived' && t.messages.length > 0;
            if (t.state === 'archived') return false;
            if (t.state === 'deleted' && t.messages.length === 0 && t.partnerId !== -1) return false;
            if (t.partnerId !== -1 && t.messages.length === 0) return false;
            return true;
        });

        if (visibleThreads.length === 0) {
            listEl.innerHTML = mailboxShowArchived
                ? '<p class="leaderboard-empty">No archived conversations.</p>'
                : '<p class="leaderboard-empty">No conversations yet — tap <strong>New Chat</strong> to start texting!</p>';
            return;
        }

        visibleThreads.forEach(function (t) {
            var last = t.messages[t.messages.length - 1];
            var isGrp = (t.partnerId === -1 || t.partnerId <= -1001);
            var isVisGrp = (t.partnerId <= -1001);
            var card = document.createElement('article');
            card.className = 'msg-row-card' + (t.unread > 0 ? ' is-unread' : '');
            var dtStr = '';
            if (last && last.createdAt) {
                var d = new Date(last.createdAt);
                var sameDay = d.toDateString() === new Date().toDateString();
                dtStr = sameDay
                    ? d.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' })
                    : d.toLocaleDateString([], { month: 'short', day: 'numeric' });
            }
            var preview = '';
            if (last) {
                var cleanLastBody = String(last.body || '').replace(/\s*\[visitor:#\d+\]\s*$/, '');
                var prefix = last.mine ? 'You: ' : ((isGrp && last.authorName) ? (last.authorName + ': ') : '');
                preview = prefix + cleanLastBody;
            } else if (t.partnerId === -1) {
                preview = 'Team chat & live Connection Card alerts';
            } else if (isVisGrp) {
                preview = 'Group chat with greeting team';
            }
            var initials = String(t.partnerName || '?').trim().split(/\s+/).map(function (w) { return w[0] || ''; }).join('').slice(0, 2).toUpperCase() || '?';
            var avatarContent = isVisGrp ? '&#128101;' : (t.partnerId === -1 ? '&#128075;' : escapeHtml(initials));
            card.innerHTML =
                '<div class="msg-row-avatar' + (isGrp ? ' is-group' : '') + '">' + avatarContent + '</div>' +
                '<div class="msg-row-content">' +
                    '<div class="msg-row-top">' +
                        '<span class="msg-row-name">' + escapeHtml(t.partnerName) + '</span>' +
                        '<span class="msg-row-time">' + escapeHtml(dtStr) + '</span>' +
                    '</div>' +
                    '<div class="msg-row-bottom">' +
                        '<span class="msg-row-preview">' + escapeHtml(preview) + '</span>' +
                        (t.unread > 0 ? '<span class="msg-unread-dot">' + t.unread + '</span>' : '') +
                    '</div>' +
                '</div>';
            card.addEventListener('click', function () {
                if (composeCard) composeCard.hidden = true;
                var newBtn = document.getElementById('mailNewChatBtn');
                if (newBtn) newBtn.setAttribute('aria-expanded', 'false');
                openChatThread(t.partnerId, t.partnerName);
            });
            listEl.appendChild(card);
        });
    }

    var chatBackBtn = document.getElementById('chatBackBtn');
    if (chatBackBtn) {
        chatBackBtn.addEventListener('click', function () {
            activeChatPartnerId = null;
            loadMailbox();
        });
    }

    var mailShowActiveBtn = document.getElementById('mailShowActiveBtn');
    var mailShowArchivedBtn = document.getElementById('mailShowArchivedBtn');
    if (mailShowActiveBtn) {
        mailShowActiveBtn.addEventListener('click', function () {
            mailboxShowArchived = false;
            renderMailboxList();
        });
    }
    if (mailShowArchivedBtn) {
        mailShowArchivedBtn.addEventListener('click', function () {
            mailboxShowArchived = true;
            renderMailboxList();
        });
    }

    var chatArchiveBtn = document.getElementById('chatArchiveBtn');
    if (chatArchiveBtn) {
        chatArchiveBtn.addEventListener('click', function () {
            if (activeChatPartnerId === null) return;
            var cur = mailboxThreadStates[String(activeChatPartnerId)] || 'active';
            var nextArch = cur !== 'archived';
            fetch('api.php?action=thread_archive', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ partner_id: activeChatPartnerId, archived: nextArch })
            }).then(function (r) { return r.json(); }).then(function (res) {
                if (res && res.ok) {
                    mailboxThreadStates[String(activeChatPartnerId)] = res.state;
                    activeChatPartnerId = null;
                    loadMailbox();
                }
            });
        });
    }

    var chatDeleteBtn = document.getElementById('chatDeleteBtn');
    if (chatDeleteBtn) {
        chatDeleteBtn.addEventListener('click', function () {
            if (activeChatPartnerId === null) return;
            var runDelete = function () {
                fetch('api.php?action=thread_delete', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ partner_id: activeChatPartnerId })
                }).then(function (r) { return r.json(); }).then(function (res) {
                    if (res && res.ok) {
                        activeChatPartnerId = null;
                        loadMailbox();
                    }
                });
            };
            if (window.WoodsonChatCore && typeof window.WoodsonChatCore.twoTapConfirm === 'function') {
                window.WoodsonChatCore.twoTapConfirm(chatDeleteBtn, 'Confirm Delete?', runDelete);
            } else {
                runDelete();
            }
        });
    }

    var chatReplyForm = document.getElementById('chatReplyForm');
    if (chatReplyForm) {
        chatReplyForm.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!activeChatPartnerId) return;
            var inp = document.getElementById('chatReplyInput');
            var body = (inp ? inp.value : '').trim();
            if (!body) return;
            if (inp) inp.value = '';
            // Optimistic outgoing bubble for instant feedback
            var bubblesEl = document.getElementById('chatBubblesList');
            var tempBubble = null;
            if (bubblesEl) {
                tempBubble = document.createElement('div');
                tempBubble.className = 'chat-bubble is-mine is-sending';
                tempBubble.textContent = body;
                var mSpan = document.createElement('span');
                mSpan.className = 'chat-bubble-meta';
                mSpan.textContent = 'Sending…';
                tempBubble.appendChild(mSpan);
                bubblesEl.appendChild(tempBubble);
                bubblesEl.scrollTop = bubblesEl.scrollHeight;
            }
            fetch('api.php?action=message_send', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    recipient_id: activeChatPartnerId,
                    subject: activeChatPartnerId === -1 ? 'Greeters Chat' : 'Chat',
                    body: body
                })
            })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (res && res.ok) {
                    lastChatRenderSig = '';
                    loadMailbox();
                } else {
                    if (tempBubble) tempBubble.remove();
                    if (inp) inp.value = body;
                    var typingEl = document.getElementById('chatTypingIndicator');
                    if (typingEl) {
                        var errMsg = (res && res.error) || 'Could not send message.';
                        typingEl.textContent = errMsg;
                        typingEl.hidden = false;
                        setTimeout(function () { if (typingEl.textContent === errMsg) typingEl.hidden = true; }, 4500);
                    }
                }
            })
            .catch(function () {
                if (tempBubble) tempBubble.remove();
                if (inp) inp.value = body;
                var typingEl = document.getElementById('chatTypingIndicator');
                if (typingEl) {
                    typingEl.textContent = 'Network error — could not send message.';
                    typingEl.hidden = false;
                    setTimeout(function () { typingEl.hidden = true; }, 4500);
                }
            });
        });
    }

    var chatReplyInput = document.getElementById('chatReplyInput');
    var chatSavedScrollY = 0;
    var chatBodyLocked = false;
    function setChatBodyLock(locked) {
        if (locked && !chatBodyLocked) {
            chatSavedScrollY = window.scrollY || window.pageYOffset || 0;
            chatBodyLocked = true;
            document.documentElement.classList.add('chat-overlay-open');
            document.body.classList.add('chat-overlay-open');
            document.body.style.top = '-' + chatSavedScrollY + 'px';
        } else if (!locked && chatBodyLocked) {
            chatBodyLocked = false;
            document.documentElement.classList.remove('chat-overlay-open');
            document.body.classList.remove('chat-overlay-open');
            document.body.style.top = '';
            window.scrollTo(0, chatSavedScrollY);
        }
    }
    function syncChatViewportHeight() {
        var threadView = document.getElementById('chatThreadView');
        var bubblesEl = document.getElementById('chatBubblesList');
        if (!threadView || threadView.hidden) {
            setChatBodyLock(false);
            return;
        }
        setChatBodyLock(true);
        if (window.visualViewport) {
            threadView.style.height = window.visualViewport.height + 'px';
            threadView.style.top = window.visualViewport.offsetTop + 'px';
            threadView.style.bottom = 'auto';
        }
        if (bubblesEl) {
            bubblesEl.scrollTop = bubblesEl.scrollHeight;
        }
    }
    var chatThreadCardEl = document.getElementById('chatThreadView');
    if (chatThreadCardEl) {
        chatThreadCardEl.addEventListener('touchmove', function (e) {
            var scrollable = e.target.closest ? e.target.closest('.chat-bubbles') : null;
            if (!scrollable || scrollable.scrollHeight <= scrollable.clientHeight + 1) {
                e.preventDefault();
            }
        }, { passive: false });
    }
    if (window.visualViewport) {
        window.visualViewport.addEventListener('resize', syncChatViewportHeight);
        window.visualViewport.addEventListener('scroll', syncChatViewportHeight);
    }
    if (chatReplyInput) {
        chatReplyInput.addEventListener('focus', function () {
            setTimeout(syncChatViewportHeight, 120);
        });
        chatReplyInput.addEventListener('input', function () {
            if (!activeChatPartnerId || activeChatPartnerId === 0) return;
            var now = Date.now();
            if (now - lastTypingPingAt < 2000) return;
            lastTypingPingAt = now;
            fetch('api.php?action=chat_typing', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ partner_id: activeChatPartnerId })
            }).catch(function () {});
        });
    }

    // Real-time refresh when service worker receives a background Web Push
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.addEventListener('message', function (ev) {
            if (ev && ev.data && ev.data.type === 'WOODSON_PUSH_EVENT' && authUser) {
                loadMailbox();
            }
        });
    }

    // Adaptive polling: 3.5s when Mailbox tab is open, 15s when on other tabs (plus instant push wakeups)
    if (window.WoodsonChatCore && typeof window.WoodsonChatCore.createAdaptivePoller === 'function') {
        window.WoodsonChatCore.createAdaptivePoller({
            pollFn: function () {
                loadMailbox();
                return Promise.resolve(true);
            },
            isEnabled: function () { return !!authUser; },
            isActive: function () {
                var mb = document.querySelector('.app-view[data-view="mailbox"]');
                return !!(mb && mb.classList.contains('is-active'));
            },
            activeMs: 3500,
            idleMs: 15000
        });
    } else {
        setInterval(function () {
            if (!authUser || document.hidden) return;
            loadMailbox();
        }, 4000);
    }

    function loadMailbox() {
        var listEl = document.getElementById('mailboxList');
        var dlEl = document.getElementById('mailRecipientDatalist');
        var badgeEl = document.getElementById('mailUnreadBadge');
        var hdrBadgeEl = document.getElementById('headerMailBadge');
        var menuBadgeEl = document.getElementById('studyMenuMsgBadge');
        if (!listEl) return;
        if (!authUser) {
            listEl.innerHTML = '<p class="leaderboard-empty">Sign in to read and send messages.</p>';
            if (badgeEl) badgeEl.hidden = true;
            if (hdrBadgeEl) hdrBadgeEl.hidden = true;
            if (menuBadgeEl) menuBadgeEl.hidden = true;
            return;
        }
        fetch('api.php?action=messages_list&surface=study', { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (!res || !res.ok) return;
                if (badgeEl) {
                    badgeEl.textContent = String(res.unread || 0);
                    badgeEl.hidden = !(res.unread > 0);
                }
                if (hdrBadgeEl) {
                    hdrBadgeEl.textContent = String(res.unread || 0);
                    hdrBadgeEl.hidden = !(res.unread > 0);
                }
                if (menuBadgeEl) {
                    menuBadgeEl.textContent = String(res.unread || 0);
                    menuBadgeEl.hidden = !(res.unread > 0);
                }
                syncAppBadge(res.unread || 0);
                if ((res.unread || 0) === 0) {
                    dismissAppNotifications({ categories: ['message', 'announcement'] });
                }
                mailboxUsersCache = res.users || [];
                mailboxInboxCache = res.messages || [];
                mailboxSentCache = res.sentMessages || [];
                mailboxTypingIds = Array.isArray(res.typingIds) ? res.typingIds : [];
                mailboxGreeterTypingNames = Array.isArray(res.greeterTypingNames) ? res.greeterTypingNames : [];
                mailboxGroupThreads = Array.isArray(res.groupThreads) ? res.groupThreads : [];
                mailboxGroupTypingNames = (res.groupTypingNames && typeof res.groupTypingNames === 'object') ? res.groupTypingNames : {};
                mailboxThreadStates = (res.threadStates && typeof res.threadStates === 'object') ? res.threadStates : {};
                if (pendingDeepLinkChatId !== 0) {
                    var targetU = mailboxUsersCache.filter(function (u) { return u.id === pendingDeepLinkChatId; })[0];
                    activeChatPartnerId = pendingDeepLinkChatId;
                    activeChatPartnerName = pendingDeepLinkChatId === -1
                        ? 'Greeters Team Chat'
                        : (targetU ? targetU.name : 'Conversation');
                    pendingDeepLinkChatId = 0;
                }
                if (dlEl) {
                    dlEl.innerHTML = '';
                    mailboxUsersCache.forEach(function (u) {
                        var opt = document.createElement('option');
                        opt.value = formatRecipientOption(u);
                        dlEl.appendChild(opt);
                    });
                }
                renderMailboxList();
            });
    }

    function renderQuickUserPicker(query) {
        var box = document.getElementById('mailQuickUsers');
        if (!box) return;
        var q = String(query || '').trim().toLowerCase();
        var matches = (mailboxUsersCache || []).filter(function (u) {
            if (!q) return true;
            return String(u.name || '').toLowerCase().indexOf(q) !== -1
                || String(u.username || '').toLowerCase().indexOf(q) !== -1;
        }).slice(0, 12);
        box.innerHTML = '';
        matches.forEach(function (u) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'msg-quick-user-btn';
            var isGrp = (u.id === -1 || u.id <= -1001);
            var initials = String(u.name || '?').trim().split(/\s+/).map(function (w) { return w[0] || ''; }).join('').slice(0, 2).toUpperCase() || '?';
            btn.innerHTML =
                '<span class="msg-row-avatar' + (isGrp ? ' is-group' : '') + '" style="width:32px;height:32px;font-size:0.78rem;">' + (isGrp ? '&#128075;' : escapeHtml(initials)) + '</span>' +
                '<span style="min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><strong>' + escapeHtml(u.name) + '</strong>' + (u.username ? ' <small style="color:var(--ink-soft);">@' + escapeHtml(u.username) + '</small>' : '') + '</span>';
            btn.addEventListener('click', function () {
                var cCard = document.getElementById('mailComposeCard');
                var nBtn = document.getElementById('mailNewChatBtn');
                var recIn = document.getElementById('mailRecipientInput');
                if (cCard) cCard.hidden = true;
                if (nBtn) nBtn.setAttribute('aria-expanded', 'false');
                if (recIn) recIn.value = '';
                openChatThread(u.id, u.name);
                setTimeout(function () {
                    var rInp = document.getElementById('chatReplyInput');
                    if (rInp) rInp.focus();
                }, 60);
            });
            box.appendChild(btn);
        });
    }

    var mailNewChatBtn = document.getElementById('mailNewChatBtn');
    var mailCancelComposeBtn = document.getElementById('mailCancelComposeBtn');
    var mailRecFilterInput = document.getElementById('mailRecipientInput');
    if (mailNewChatBtn) {
        mailNewChatBtn.addEventListener('click', function () {
            var cCard = document.getElementById('mailComposeCard');
            if (!cCard) return;
            var willOpen = cCard.hidden;
            cCard.hidden = !willOpen;
            mailNewChatBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            if (willOpen) {
                renderQuickUserPicker('');
                if (mailRecFilterInput) {
                    mailRecFilterInput.value = '';
                    mailRecFilterInput.focus();
                }
            }
        });
    }
    if (mailCancelComposeBtn) {
        mailCancelComposeBtn.addEventListener('click', function () {
            var cCard = document.getElementById('mailComposeCard');
            if (cCard) cCard.hidden = true;
            if (mailNewChatBtn) mailNewChatBtn.setAttribute('aria-expanded', 'false');
        });
    }
    if (mailRecFilterInput) {
        mailRecFilterInput.addEventListener('input', function () {
            renderQuickUserPicker(mailRecFilterInput.value);
        });
    }

    var mailSendForm = document.getElementById('mailSendForm');
    if (mailSendForm) {
        mailSendForm.addEventListener('submit', function (e) {
            e.preventDefault();
            var recIn = document.getElementById('mailRecipientInput');
            var bodyIn = document.getElementById('mailBodyInput');
            var stEl = document.getElementById('mailSendStatus');
            var rid = resolveRecipientId(recIn ? recIn.value : '');
            var body = (bodyIn ? bodyIn.value : '').trim();
            if (!rid) {
                if (stEl) {
                    stEl.textContent = 'Please choose a valid user from the suggestions.';
                    stEl.hidden = false;
                }
                return;
            }
            if (!body) return;
            var matchU = mailboxUsersCache.filter(function (u) { return u.id === rid; })[0];
            fetch('api.php?action=message_send', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    recipient_id: rid,
                    subject: 'Chat',
                    body: body
                })
            })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (res && res.ok) {
                    if (recIn) recIn.value = '';
                    if (bodyIn) bodyIn.value = '';
                    if (stEl) stEl.hidden = true;
                    activeChatPartnerId = rid;
                    activeChatPartnerName = matchU ? matchU.name : 'Conversation';
                    loadMailbox();
                } else if (stEl) {
                    stEl.textContent = (res && res.error) || 'Could not send message.';
                    stEl.hidden = false;
                }
            });
        });
    }
    var refreshMailBtn = document.getElementById('refreshMailboxBtn');
    if (refreshMailBtn) refreshMailBtn.addEventListener('click', loadMailbox);

    var headerMailChip = document.getElementById('headerMailBtn');
    if (headerMailChip) {
        headerMailChip.addEventListener('click', function () {
            switchTab('mailbox');
        });
    }

    var checkInBtn = document.getElementById('churchCheckInBtn');
    if (checkInBtn) {
        checkInBtn.addEventListener('click', function () {
            var stEl = document.getElementById('checkInStatusMsg');
            if (!authUser) {
                openLoginModal();
                return;
            }
            if (!('geolocation' in navigator)) {
                if (stEl) {
                    stEl.textContent = 'Location services are not supported on this device.';
                    stEl.hidden = false;
                }
                return;
            }
            checkInBtn.disabled = true;
            if (stEl) {
                stEl.textContent = 'Checking your location at Woodson Chapel...';
                stEl.hidden = false;
            }
            navigator.geolocation.getCurrentPosition(
                function (pos) {
                    fetch('api.php?action=church_checkin', {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            lat: pos.coords.latitude,
                            lng: pos.coords.longitude
                        })
                    })
                    .then(function (r) { return r.json(); })
                    .then(function (res) {
                        checkInBtn.disabled = false;
                        if (res && res.ok) {
                            if (res.progress) {
                                progress = Object.assign(defaultProgress(), res.progress);
                                markDailyModeDone('checkin');
                                saveGuestLocal();
                                renderAllProgress();
                            } else {
                                markDailyModeDone('checkin');
                            }
                            loadLeaderboard();
                            triggerAnswerFx(true, res.isService ? 5 : 1);
                            if (stEl) {
                                stEl.textContent = res.message || ('Checked in! +' + res.xpAwarded + ' XP');
                                stEl.hidden = false;
                            }
                        } else if (stEl) {
                            stEl.textContent = (res && res.error) || 'Could not complete Check In.';
                            stEl.hidden = false;
                        }
                    })
                    .catch(function () {
                        checkInBtn.disabled = false;
                        if (stEl) {
                            stEl.textContent = 'Connection error while checking in.';
                            stEl.hidden = false;
                        }
                    });
                },
                function () {
                    checkInBtn.disabled = false;
                    if (stEl) {
                        stEl.textContent = 'Please allow location permission to Check In at Woodson Chapel.';
                        stEl.hidden = false;
                    }
                },
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 }
            );
        });
    }

    // --- Google Sign-In (auto-enabled when GOOGLE_CLIENT_ID is set) ---
    function initGoogleSignIn() {
        var wrap = document.getElementById('googleSignInWrap');
        if (!wrap) return;
        var clientId = wrap.getAttribute('data-client-id');
        if (!clientId) return;

        function tryRender() {
            if (!window.google || !window.google.accounts || !window.google.accounts.id) {
                setTimeout(tryRender, 250);
                return;
            }
            window.google.accounts.id.initialize({
                client_id: clientId,
                callback: function (response) {
                    if (!response || !response.credential) return;
                    function submitGoogle(chosenUsername) {
                        fetch('api.php?action=google_login', {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                credential: response.credential,
                                chosen_username: chosenUsername || '',
                                progress: progress
                            })
                        })
                        .then(function (r) { return r.json(); })
                        .then(function (res) {
                            if (res && res.needsUsername) {
                                var picked = prompt(res.error || 'Choose a unique username:', res.suggestedUsername || '');
                                if (picked && picked.trim()) {
                                    submitGoogle(picked.trim());
                                }
                                return;
                            }
                            if (!res || !res.ok) {
                                showLoginError((res && res.error) || 'Google Sign-In failed.');
                                return;
                            }
                            authUser = res.user;
                            saveCachedUser(authUser);
                            progress = normalizeProgress(res.progress || {});
                            saveGuestLocal();
                            saveLastSyncedProgress(progress);
                            clearPendingSync();
                            renderAllProgress();
                            closeLoginModal();
                            ensurePushSubscribedOnLogin();
                            loadMailbox();
                        })
                        .catch(function () {
                            showLoginError('Connection error during Google Sign-In.');
                        });
                    }
                    submitGoogle('');
                }
            });
            window.google.accounts.id.renderButton(wrap, {
                theme: 'outline',
                size: 'large',
                width: 280,
                text: 'continue_with'
            });
        }
        tryRender();
    }

    // --- Init ---
    initGoogleSignIn();
    initStudyControls();
    initStudyReminders();
    onStudyAppVisible();
    startSorterRound();
    renderCharacters();
    renderAllProgress();

    // Restore exact tab on refresh / pull-to-refresh (or deep-link from push notification)
    try {
        var qs = new URLSearchParams(window.location.search);
        var savedTab = qs.get('tab') || sessionStorage.getItem('woodson_study_active_tab') || '';
        if (savedTab && ['learn', 'study', 'leaderboard', 'mailbox', 'profile', 'admin'].indexOf(savedTab) !== -1) {
            switchTab(savedTab);
            var chatParam = parseInt(qs.get('chat') || '0', 10);
            if (savedTab === 'mailbox' && !isNaN(chatParam) && chatParam !== 0) pendingDeepLinkChatId = chatParam;
        }
    } catch (e) {}

    fetchMe().then(function (res) {
        renderBooksKeyPoints();
        updateOfflineStatusBanner();
        warmOfflineResourcesInBackground();
        if (!res || !res.authenticated) {
            if (!res || !res.offline) openLoginModal();
        } else if (!res.offline) {
            ensurePushSubscribedOnLogin();
            loadMailbox();
            loadLeaderboard();
        }
    });
})();
