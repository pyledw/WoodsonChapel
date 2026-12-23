<?php
require_once __DIR__ . '/../partials/version.php';
$v = urlencode(WOODSON_VERSION);
$googleClientId = trim((string)(getenv('GOOGLE_CLIENT_ID') ?: ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#243649">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="robots" content="noindex, nofollow">
    <title>Bible Basics Game — Woodson Chapel</title>
    <meta name="description" content="A fun, mobile-friendly Bible Basics trivia game with Pillars of the Faith, 66-book challenges, Bible characters, timed Lightning Blitz, and overall leaderboard.">
    <link rel="icon" href="../assets/img/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="../assets/img/favicon-32.png">
    <link rel="apple-touch-icon" sizes="180x180" href="../assets/img/apple-touch-icon.png">
    <link rel="manifest" href="../manifest.webmanifest?v=<?= $v ?>">
    <meta name="apple-mobile-web-app-title" content="Woodson Study">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Newsreader:ital,opsz,wght@0,6..72,500;0,6..72,600;1,6..72,500&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="study.css?v=<?= $v ?>">
    <script>
        (function () {
            try {
                var isStandalone = (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches)
                    || window.navigator.standalone === true;
                if (isStandalone) {
                    localStorage.setItem('woodson_pwa_last_app', 'study');
                }
            } catch (e) {}
        })();
    </script>
</head>
<body>

    <div class="app-shell">
        <!-- Compact App Header -->
        <header class="app-header">
            <div class="app-header-left">
                <a href="../index.php?pwa=website" title="Back to Woodson Chapel Website" style="display:inline-flex;align-items:center;">
                    <img class="study-header-logo" src="../assets/img/logo-color.png" alt="Woodson Chapel Church of Christ">
                </a>
                <div class="app-brand">
                    <span class="app-brand-title">Bible Basics</span>
                    <span class="app-brand-sub" id="headerLevelLabel">Level 1 · Seeker</span>
                </div>
            </div>
            <div class="app-header-right">
                <span class="stat-pill stat-pill-streak" title="Current Streak">
                    <span aria-hidden="true">&#128293;</span>
                    <span id="headerStreak">0</span>
                </span>
                <span class="stat-pill stat-pill-xp" title="Total XP">
                    <span aria-hidden="true">&#10022;</span>
                    <span id="headerXp">0</span>
                </span>
                <button type="button" class="header-mail-chip" id="headerMailBtn" hidden title="Messages" aria-label="Open messages">
                    <span aria-hidden="true">&#128172;</span>
                    <span class="header-mail-badge" id="headerMailBadge" hidden>0</span>
                </button>
                <div class="study-account-wrap" id="studyAccountWrap">
                    <button type="button" class="user-chip" id="openLoginBtn" title="Account" aria-expanded="false" aria-controls="studyAccountMenu">
                        <span class="user-chip-avatar" id="headerAvatar">?</span>
                        <span class="user-chip-name" id="headerUsername">Sign In</span>
                    </button>
                    <div class="study-account-popover" id="studyAccountMenu" hidden>
                        <div class="study-account-popover-head">
                            <strong id="studyMenuFullName">Member</strong>
                            <span id="studyMenuHandle">@username</span>
                            <span class="study-account-role-pill" id="studyMenuRoleBadge">Member</span>
                        </div>
                        <div class="study-account-popover-links">
                            <button type="button" class="study-account-menu-item" id="studyMenuProfileBtn">
                                <span>&#9881;&#65039; Profile &amp; Notifications</span>
                            </button>
                            <button type="button" class="study-account-menu-item" id="studyMenuMessagesBtn">
                                <span>&#128172; Messages</span>
                                <span class="study-menu-unread-pill" id="studyMenuMsgBadge" hidden>0</span>
                            </button>
                            <a class="study-account-menu-item" id="studyMenuGreeterLink" href="../greeters.php" hidden>
                                <span>&#128075; Greeter Portal</span>
                            </a>
                            <a class="study-account-menu-item" href="../index.php?pwa=website">
                                <span>&#127968; Back to Woodson Website</span>
                            </a>
                            <button type="button" class="study-account-menu-item is-signout" id="studyMenuSignOutBtn">
                                <span>Sign Out</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Scrollable App Body -->
        <main class="app-main" id="appMain">
            <!-- Offline / Syncing Status Pill -->
            <div class="offline-status-banner" id="offlineStatusBanner" hidden aria-live="polite"></div>
            <!-- Clear One-Tap Push Permission Banner (shown when signed in & push not yet enabled) -->
            <div class="push-prompt-banner" id="pushPromptBanner" hidden>
                <div class="push-prompt-text">
                    <strong>&#128276; Turn On Push Notifications</strong>
                    <span>Get daily study reminders, service alerts &amp; live chat messages.</span>
                </div>
                <div class="push-prompt-actions">
                    <button type="button" class="btn-cta btn-cta-primary" id="pushBannerEnableBtn">Enable</button>
                    <button type="button" class="admin-mini-btn" id="pushBannerDismissBtn">Later</button>
                </div>
            </div>

            <!-- TAB 1: PLAY ARENA -->
            <section class="app-view is-active" data-view="learn" aria-label="Play Bible Basics">
                <div class="welcome-banner">
                    <div class="welcome-banner-top">
                        <div>
                            <span class="banner-eyebrow">Woodson Chapel · Bible Basics Arena</span>
                            <h1 class="banner-title" id="welcomeGreeting">Ready to play?</h1>
                        </div>
                        <div class="level-ring">
                            <span class="level-ring-num" id="bannerLevelNum">1</span>
                            <span class="level-ring-lbl">LVL</span>
                        </div>
                    </div>
                    <div class="xp-bar-wrap">
                        <div class="xp-bar-track">
                            <div class="xp-bar-fill" id="bannerXpFill"></div>
                        </div>
                        <div class="xp-bar-meta">
                            <span id="bannerXpText">0 / 100 XP to Level 2</span>
                            <span id="bannerUnitsText">0 / 14 Categories · 319 Questions</span>
                        </div>
                    </div>
                    <div class="banner-cta-grid">
                        <button type="button" class="btn-cta btn-cta-sermon" id="startLastSermonBtn" title="What Are We Waiting For? — Wesley Walker">
                            &#127897;&#65039; Last Week’s Sermon
                        </button>
                        <button type="button" class="btn-cta btn-cta-primary" id="startQuickMixBtn">
                            &#9889; Quick Mix
                        </button>
                        <button type="button" class="btn-cta btn-cta-blitz" id="startLightningBtn">
                            &#9201; Lightning Blitz
                        </button>
                        <button type="button" class="btn-cta btn-cta-survival" id="startSurvivalBtn">
                            &#10084;&#65039; Survival (3 Lives)
                        </button>
                        <button type="button" class="btn-cta btn-cta-secondary" id="startDailyChallengeBtn">
                            &#127919; Daily Challenge
                        </button>
                        <button type="button" class="btn-cta btn-cta-secondary" id="startBookPointsQuizBtn">
                            &#128214; Book Blitz
                        </button>
                        <button type="button" class="btn-cta btn-cta-secondary" id="churchCheckInBtn">
                            &#128205; Check In
                        </button>
                    </div>
                    <p class="admin-status" id="checkInStatusMsg" hidden style="margin-top:0.55rem; text-align:center;"></p>
                </div>

                <div class="section-label">Game Categories</div>
                <div class="unit-list" id="unitList"></div>
            </section>

            <!-- TAB 2: STUDY LIBRARY (EASY / MEDIUM / HARD / EXPERT) -->
            <section class="app-view" data-view="study" aria-label="Study Library">
                <div class="section-hero-card">
                    <div>
                        <span class="banner-eyebrow">Prepare for the Arena</span>
                        <h2 class="section-hero-title">Scripture Study Library</h2>
                        <p class="section-hero-sub">Read the Bible passages and study notes by category and difficulty level before playing. Open each card, take time to read, and earn <strong>+3 XP</strong> per item studied.</p>
                    </div>
                </div>

                <div class="study-toolbar" style="margin-top:0.9rem;">
                    <div class="study-filter-row">
                        <select id="studyCategorySelect" class="study-select" aria-label="Select study category"></select>
                        <span class="pill-tag" id="studyProgressSummary">0 / 0 Studied</span>
                    </div>
                    <div class="filter-pills" id="studyLevelPills">
                        <button type="button" class="filter-pill is-active" data-slevel="1">Easy</button>
                        <button type="button" class="filter-pill" data-slevel="2">Medium</button>
                        <button type="button" class="filter-pill" data-slevel="3">Hard</button>
                        <button type="button" class="filter-pill" data-slevel="4">Expert</button>
                    </div>
                    <p class="study-cooldown-notice" id="studyCooldownNotice" hidden></p>
                </div>

                <div class="study-card-list" id="studyCardList"></div>
            </section>

            <!-- TAB 4: OVERALL LEADERBOARD -->
            <section class="app-view" data-view="leaderboard" aria-label="Overall Leaderboard">
                <div class="section-hero-card">
                    <div class="leaderboard-head-row">
                        <div>
                            <span class="banner-eyebrow">Community Study</span>
                            <h2 class="section-hero-title">Overall Leaderboard</h2>
                            <p class="section-hero-sub" id="leaderboardTotalMeta">Showing all tracked learners ranked by XP.</p>
                        </div>
                        <button type="button" class="text-btn" id="refreshLeaderboardBtn">&#8635; Refresh</button>
                    </div>
                </div>

                <div class="filter-pills" id="leaderboardGroupPills" style="margin-top:0.75rem;" hidden></div>

                <div class="leaderboard-card" id="leaderboardList" style="margin-top:0.9rem;">
                    <p class="leaderboard-empty">Loading leaderboard...</p>
                </div>
            </section>

            <!-- TAB 4: MAILBOX -->
            <section class="app-view" data-view="mailbox" aria-label="Messages">
                <div class="msg-inbox-header">
                    <div class="msg-inbox-title-wrap">
                        <h2 class="msg-inbox-title">Messages</h2>
                        <span class="msg-inbox-sub" id="mailboxMeta">Chat with the Woodson Chapel community.</span>
                    </div>
                    <div class="msg-inbox-actions">
                        <button type="button" class="msg-icon-btn" id="refreshMailboxBtn" title="Refresh" aria-label="Refresh messages">&#8635;</button>
                        <button type="button" class="msg-new-btn" id="mailNewChatBtn" aria-expanded="false" aria-controls="mailComposeCard">
                            <span aria-hidden="true">&#9998;</span> New Chat
                        </button>
                    </div>
                </div>

                <!-- Collapsible New Chat Picker (opens when tapping New Chat) -->
                <div class="mail-compose-card msg-compose-sheet" id="mailComposeCard" hidden>
                    <div class="msg-compose-head">
                        <h3 class="admin-subhead" style="margin:0;">New Message</h3>
                        <button type="button" class="admin-mini-btn" id="mailCancelComposeBtn">Cancel</button>
                    </div>
                    <form id="mailSendForm" class="admin-push-form" style="margin-top:0.55rem;">
                        <input type="text" id="mailRecipientInput" list="mailRecipientDatalist" autocomplete="off" placeholder="Search a name or @username...">
                        <datalist id="mailRecipientDatalist"></datalist>
                        <div class="msg-quick-users" id="mailQuickUsers"></div>
                        <textarea id="mailBodyInput" rows="2" maxlength="1000" required placeholder="Type a message..." hidden></textarea>
                        <button type="submit" class="btn-cta btn-cta-primary" id="mailSendBtn" hidden>Send Message</button>
                    </form>
                    <p class="admin-status" id="mailSendStatus" hidden style="margin-top:0.45rem;"></p>
                </div>

                <!-- Threaded Conversation View (hidden until a thread is opened) -->
                <div class="chat-thread-card" id="chatThreadView" hidden style="margin-top:0.9rem;">
                    <div class="chat-thread-head">
                        <button type="button" class="admin-mini-btn" id="chatBackBtn">&larr; All Chats</button>
                        <strong id="chatThreadPartner" style="flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">Conversation</strong>
                        <a href="../greeters.php" class="admin-mini-btn" id="chatOpenVisitorsLink" hidden style="text-decoration:none;">Greeters &rarr;</a>
                        <button type="button" class="admin-mini-btn" id="chatArchiveBtn" title="Archive conversation">Archive</button>
                        <button type="button" class="admin-mini-btn is-danger" id="chatDeleteBtn" title="Delete conversation">Delete</button>
                    </div>
                    <div class="chat-bubbles" id="chatBubblesList"></div>
                    <div class="chat-typing-bar" id="chatTypingIndicator" hidden></div>
                    <form id="chatReplyForm" class="chat-reply-bar">
                        <input type="text" id="chatReplyInput" maxlength="1000" required placeholder="Write a reply...">
                        <button type="submit" class="btn-cta btn-cta-primary">Send</button>
                    </form>
                </div>

                <div class="mail-filter-bar" id="mailFilterBar">
                    <span class="section-label" id="mailThreadsLabel" style="margin:0;">Conversations</span>
                    <div class="mail-filter-pills">
                        <button type="button" class="filter-pill is-active" id="mailShowActiveBtn">Active</button>
                        <button type="button" class="filter-pill" id="mailShowArchivedBtn">Archived <span id="mailArchivedCount" hidden>(0)</span></button>
                    </div>
                </div>
                <div class="mail-list msg-thread-list" id="mailboxList" style="margin-top:0.4rem;">
                    <p class="leaderboard-empty">Sign in to view and send messages.</p>
                </div>
            </section>

            <!-- TAB 5: PROFILE -->
            <section class="app-view" data-view="profile" aria-label="Your Profile">
                <div class="profile-card">
                    <div class="profile-head">
                        <div class="profile-avatar-lg" id="profileAvatar">?</div>
                        <div style="min-width:0;">
                            <h2 class="profile-name" id="profileUsername">Guest Player</h2>
                            <p class="profile-sub" id="profileSyncStatus">Sign in or create an account to save &amp; join the leaderboard</p>
                        </div>
                    </div>
                    <div class="profile-auth-actions">
                        <button type="button" class="btn-cta btn-cta-primary" id="profileSignInBtn">
                            <span>Sign In / Register</span>
                        </button>
                        <form id="profileDisplayNameForm" class="profile-name-form" hidden>
                            <label for="profileDisplayNameInput" class="profile-name-label">Display Name (shown on leaderboard &amp; messages)</label>
                            <div class="profile-name-row">
                                <input type="text" id="profileDisplayNameInput" maxlength="40" required placeholder="Your display name">
                                <button type="submit" class="btn-cta btn-cta-primary" id="profileSaveNameBtn">Save</button>
                            </div>
                            <p class="profile-name-status" id="profileNameStatus" hidden></p>
                        </form>
                        <div class="profile-notif-box" id="profileNotifBox">
                            <div class="reminder-head">
                                <div>
                                    <h3 class="reminder-title">&#128276; Push Notification Preferences</h3>
                                    <p class="reminder-sub">Choose which alerts push to your device and whether they pop up while the app is open.</p>
                                </div>
                            </div>
                            <div class="reminder-controls">
                                <label class="reminder-time-wrap" for="reminderTimeInput">
                                    <span>Daily Study Time</span>
                                    <input type="time" id="reminderTimeInput" value="19:00">
                                </label>
                                <label class="reminder-check-row">
                                    <input type="checkbox" id="reminderDailyCheck" checked>
                                    <span>Daily Bible Study reminder</span>
                                </label>
                                <label class="reminder-check-row">
                                    <input type="checkbox" id="reminderServiceCheck" checked>
                                    <span>Service reminders (45 min before Sun 9am, Sun 5pm &amp; Wed 7pm)</span>
                                </label>
                                <label class="reminder-check-row">
                                    <input type="checkbox" id="reminderEventCheck" checked>
                                    <span>Church event &amp; group announcements</span>
                                </label>
                                <label class="reminder-check-row">
                                    <input type="checkbox" id="reminderMessagesCheck" checked>
                                    <span>Direct messages &amp; chat replies</span>
                                </label>
                                <div class="notif-greeter-group" id="profileGreeterNotifGroup" hidden>
                                    <div class="notif-group-label">&#128075; Greeter Alerts</div>
                                    <label class="reminder-check-row">
                                        <input type="checkbox" id="reminderVisitorCardCheck" checked>
                                        <span>New Visitor Connection Cards (instant alert)</span>
                                    </label>
                                    <label class="reminder-check-row">
                                        <input type="checkbox" id="reminderGreeterChatCheck" checked>
                                        <span>Greeters Team Chat messages</span>
                                    </label>
                                </div>
                                <div class="notif-behavior-group">
                                    <div class="notif-group-label">Delivery Behavior</div>
                                    <label class="reminder-check-row">
                                        <input type="checkbox" id="reminderWhenOpenCheck">
                                        <span>Send push notifications even when the app is open</span>
                                    </label>
                                </div>
                                <div class="reminder-btn-row">
                                    <button type="button" class="btn-cta btn-cta-primary" id="reminderToggleBtn">Enable Push Notifications</button>
                                    <button type="button" class="btn-cta btn-cta-secondary" id="reminderTestBtn" hidden>Send Test Push</button>
                                </div>
                            </div>
                            <p class="reminder-status" id="reminderStatusText">Push notifications are currently off.</p>
                            <p class="profile-name-status" id="profileNotifSaveStatus" hidden></p>
                        </div>
                        <button type="button" class="btn-cta btn-cta-secondary" id="profileSignOutBtn" hidden>
                            Sign Out
                        </button>
                    </div>
                </div>

                <div class="stats-grid-4">
                    <div class="stat-tile">
                        <span class="stat-tile-val" id="statXp">0</span>
                        <span class="stat-tile-lbl">Total XP</span>
                    </div>
                    <div class="stat-tile">
                        <span class="stat-tile-val" id="statAccuracy">0%</span>
                        <span class="stat-tile-lbl">Accuracy</span>
                    </div>
                    <div class="stat-tile">
                        <span class="stat-tile-val" id="statBestStreak">0</span>
                        <span class="stat-tile-lbl">Best Streak</span>
                    </div>
                    <div class="stat-tile">
                        <span class="stat-tile-val" id="statBooksStudied">0/66</span>
                        <span class="stat-tile-lbl">Books Studied</span>
                    </div>
                </div>

                <div class="section-label">Daily Streak &amp; Freezes</div>
                <div class="streak-cal-card" id="streakCalendarCard">
                    <div class="streak-cal-head">
                        <div>
                            <span class="streak-cal-big" id="dailyStreakCount">&#128293; 0-Day Streak</span>
                            <span class="streak-cal-best" id="bestDailyStreakLabel">Best: 0 days</span>
                        </div>
                        <span class="streak-freeze-pill" id="streakFreezeCount">&#10052;&#65039; 0 Freezes</span>
                    </div>
                    <div class="streak-cal-grid" id="streakCalGrid"></div>
                    <p class="streak-cal-hint">Complete a <strong>Daily Challenge</strong> to earn a &#10052;&#65039; Streak Freeze (up to 5). Freezes automatically save your streak if you miss a day.</p>
                </div>

                <div class="section-label">Earned Badges</div>
                <div class="badges-grid">
                    <div class="badge-tile" id="badgeFirstSteps">
                        <span class="badge-icon">&#127793;</span>
                        <span class="badge-name">First Steps</span>
                        <span class="badge-desc">5+ questions</span>
                    </div>
                    <div class="badge-tile" id="badgeStreak5">
                        <span class="badge-icon">&#128293;</span>
                        <span class="badge-name">On Fire</span>
                        <span class="badge-desc">5-answer streak</span>
                    </div>
                    <div class="badge-tile" id="badgePerfect">
                        <span class="badge-icon">&#11088;</span>
                        <span class="badge-name">Perfect Round</span>
                        <span class="badge-desc">100% on a quiz</span>
                    </div>
                    <div class="badge-tile" id="badgeBooks">
                        <span class="badge-icon">&#128214;</span>
                        <span class="badge-name">Book Scholar</span>
                        <span class="badge-desc">10+ books studied/sorted</span>
                    </div>
                </div>

            </section>

            <!-- TAB 6: ADMIN (ONLY VISIBLE TO ADMINS) -->
            <section class="app-view" data-view="admin" aria-label="Admin Controls">
                <div class="section-hero-card">
                    <div>
                        <span class="banner-eyebrow">Church Administration</span>
                        <h2 class="section-hero-title">Admin Controls</h2>
                        <p class="section-hero-sub">Manage groups, assign <strong>Greeter</strong> &amp; Admin roles, send push notifications, and manage accounts. <a href="../greeters.php" style="font-weight:700;">Open /greeters Portal &rarr;</a></p>
                    </div>
                </div>
                <div id="adminPanelWrap" style="margin-top:0.9rem;">
                    <div class="admin-card">
                        <h3 class="admin-subhead">Groups</h3>
                        <form id="adminCreateGroupForm" class="admin-inline-form">
                            <input type="text" id="adminNewGroupName" maxlength="40" required placeholder="New group name (e.g. Youth, Adults)">
                            <button type="submit" class="btn-cta btn-cta-primary">Create Group</button>
                        </form>
                        <div class="admin-group-list" id="adminGroupList"></div>

                        <h3 class="admin-subhead" style="margin-top:1rem;">Send Push Notification</h3>
                        <form id="adminSendPushForm" class="admin-push-form">
                            <select id="adminPushTargetGroup" class="study-select" aria-label="Target group">
                                <option value="0">Everyone (All Subscribed Devices)</option>
                            </select>
                            <input type="text" id="adminPushTitle" maxlength="80" placeholder="Title (e.g. Wednesday Night Reminder)" value="Woodson Chapel">
                            <input type="text" id="adminPushBody" maxlength="500" required placeholder="Message to push to devices...">
                            <label class="reminder-time-wrap" for="adminPushScheduleAt" style="font-size:0.8rem;">
                                <span>Schedule (optional — leave blank to send now)</span>
                                <input type="datetime-local" id="adminPushScheduleAt">
                            </label>
                            <button type="submit" class="btn-cta btn-cta-primary">Send / Schedule Push</button>
                        </form>

                        <h3 class="admin-subhead" style="margin-top:1rem;">Merge Two Accounts</h3>
                        <form id="adminMergeUsersForm" class="admin-push-form" style="margin-bottom:1rem; padding:0.75rem; border:1px solid var(--rule); border-radius:12px; background:var(--bg-app);">
                            <label style="font-size:0.78rem; font-weight:700;">Account A
                                <select id="adminMergeUserA" class="study-select" required style="margin-top:0.25rem;">
                                    <option value="">Select first account...</option>
                                </select>
                            </label>
                            <label style="font-size:0.78rem; font-weight:700;">Account B
                                <select id="adminMergeUserB" class="study-select" required style="margin-top:0.25rem;">
                                    <option value="">Select second account...</option>
                                </select>
                            </label>
                            <div style="display:flex; flex-wrap:wrap; gap:0.75rem; font-size:0.82rem; align-items:center;">
                                <strong>Primary login to keep:</strong>
                                <label style="display:inline-flex; align-items:center; gap:0.3rem; cursor:pointer;">
                                    <input type="radio" name="adminMergePrimary" id="adminMergePrimaryA" value="A" checked>
                                    <span id="adminMergePrimaryALabel">Account A</span>
                                </label>
                                <label style="display:inline-flex; align-items:center; gap:0.3rem; cursor:pointer;">
                                    <input type="radio" name="adminMergePrimary" id="adminMergePrimaryB" value="B">
                                    <span id="adminMergePrimaryBLabel">Account B</span>
                                </label>
                            </div>
                            <p id="adminMergePreview" style="margin:0; font-size:0.78rem; color:var(--ink-soft);">Select two different accounts to combine their XP, progress, messages, groups, and visitor links into one login.</p>
                            <button type="submit" class="btn-cta btn-cta-primary" id="adminMergeSubmitBtn">Merge Accounts</button>
                        </form>

                        <h3 class="admin-subhead" style="margin-top:1rem;">Users &amp; Scores</h3>
                        <p class="admin-status" id="adminStatusMsg" hidden></p>
                        <div class="admin-user-list" id="adminUserList"></div>
                    </div>
                </div>
            </section>
        </main>

        <!-- Bottom Mobile Navigation Bar (5 Tabs) -->
        <nav class="bottom-nav bottom-nav-5" aria-label="Study app navigation">
            <button type="button" class="bottom-nav-btn is-active" data-tab="learn">
                <span class="nav-icon" aria-hidden="true">&#127918;</span>
                <span class="nav-label">Play</span>
            </button>
            <button type="button" class="bottom-nav-btn" data-tab="study">
                <span class="nav-icon" aria-hidden="true">&#128214;</span>
                <span class="nav-label">Study</span>
            </button>
            <button type="button" class="bottom-nav-btn" data-tab="leaderboard">
                <span class="nav-icon" aria-hidden="true">&#127942;</span>
                <span class="nav-label">Ranks</span>
            </button>
            <button type="button" class="bottom-nav-btn" data-tab="mailbox" style="position:relative;">
                <span class="nav-icon" aria-hidden="true">&#128236;</span>
                <span class="nav-label">Mail</span>
                <span class="mail-unread-dot" id="mailUnreadBadge" hidden>0</span>
            </button>
            <button type="button" class="bottom-nav-btn" data-tab="profile">
                <span class="nav-icon" aria-hidden="true">&#128100;</span>
                <span class="nav-label">Me</span>
            </button>
            <button type="button" class="bottom-nav-btn" data-tab="admin" id="navAdminBtn" hidden>
                <span class="nav-icon" aria-hidden="true">&#128737;&#65039;</span>
                <span class="nav-label">Admin</span>
            </button>
        </nav>
    </div>

    <!-- FULL-SCREEN QUIZ MODAL -->
    <div class="quiz-overlay" id="quizOverlay" hidden aria-modal="true" role="dialog" aria-label="Bible Basics Quiz">
        <div class="quiz-shell">
            <div class="quiz-top-bar">
                <button type="button" class="quiz-close-btn" id="quizCloseBtn" aria-label="Exit game">&times;</button>
                <div class="mini-progress-track" style="flex:1; margin:0;">
                    <div class="mini-progress-fill" id="quizProgressFill"></div>
                </div>
                <span class="quiz-timer-pill" id="quizTimerPill" hidden>60s</span>
                <span class="quiz-hearts-pill" id="quizHeartsPill" hidden>&#10084;&#65039;&#10084;&#65039;&#10084;&#65039;</span>
                <span class="quiz-combo-pill" id="quizComboPill" hidden>&#128293; 2x</span>
                <span class="quiz-counter" id="quizProgressText">1/10</span>
            </div>

            <div class="quiz-body" id="quizActiveArea">
                <div class="quiz-meta-row">
                    <span class="pill-tag" id="quizCatTag">Bible Basics</span>
                    <button type="button" class="quiz-hint-btn" id="quizHintBtn">&#128161; Hint</button>
                </div>
                <div class="quiz-hint-box" id="quizHintBox" hidden></div>
                <h2 class="quiz-question" id="quizQuestionText"></h2>
                <div class="quiz-options" id="quizOptions"></div>

                <div class="quiz-feedback" id="quizFeedback" aria-live="polite">
                    <div class="quiz-feedback-head">
                        <span id="quizFeedbackTitle"></span>
                        <span class="quiz-feedback-ref" id="quizFeedbackRef"></span>
                    </div>
                    <p id="quizFeedbackText"></p>
                </div>
            </div>

            <div class="quiz-summary" id="quizSummaryArea" hidden>
                <div class="summary-trophy" aria-hidden="true">&#127881;</div>
                <h2 class="summary-title" id="quizSummaryTitle">Round Complete!</h2>
                <div class="summary-score" id="quizSummaryScore"></div>
                <div class="summary-xp" id="quizSummaryXp">+0 XP Earned</div>
                <p class="summary-msg" id="quizSummaryMsg"></p>
                <div class="summary-actions">
                    <button type="button" class="btn-cta btn-cta-primary" id="quizRestartBtn">Play Again</button>
                    <button type="button" class="btn-cta btn-cta-secondary" id="quizDoneBtn">Back to Arena</button>
                </div>
            </div>

            <div class="quiz-bottom-bar" id="quizBottomBar">
                <button type="button" class="btn-cta btn-cta-primary" id="quizNextBtn" hidden>Continue &rarr;</button>
            </div>
        </div>
    </div>

    <!-- STANDALONE LOGIN / REGISTER MODAL -->
    <div class="login-overlay" id="loginOverlay" hidden aria-modal="true" role="dialog" aria-label="Sign in or Register">
        <div class="login-card">
            <div class="login-brand-logo">
                <img src="../assets/img/logo-color.png" alt="Woodson Chapel Church of Christ">
            </div>
            <h2 id="authModalTitle">Woodson Chapel Bible Basics</h2>
            <p class="login-sub">Sign in or create an account to save your XP, track your 66-book progress, and join the leaderboard.</p>

            <div class="auth-mode-tabs" role="tablist">
                <button type="button" class="auth-mode-tab is-active" id="authTabLogin" data-auth-mode="login" role="tab" aria-selected="true">Sign In</button>
                <button type="button" class="auth-mode-tab" id="authTabRegister" data-auth-mode="register" role="tab" aria-selected="false">Sign Up</button>
            </div>

            <p class="login-error" id="loginError" hidden></p>

            <?php if ($googleClientId !== ''): ?>
            <div id="googleSignInWrap" data-client-id="<?= htmlspecialchars($googleClientId, ENT_QUOTES, 'UTF-8') ?>" style="display:flex; justify-content:center; margin:0.4rem 0 0.75rem;"></div>
            <div class="google-auth-divider" style="margin:0 0 0.75rem; font-size:0.78rem; color:var(--ink-soft); text-align:center;">— or use email &amp; password —</div>
            <script src="https://accounts.google.com/gsi/client" async defer></script>
            <?php endif; ?>

            <form id="authForm" class="auth-form" autocomplete="on">
                <div class="auth-field">
                    <label for="authUsername" id="authUsernameLabel">Email or Username</label>
                    <input type="text" id="authUsername" name="username" required minlength="3" maxlength="60" placeholder="e.g. pyledw or you@email.com" autocomplete="username">
                </div>
                <div class="auth-field" id="authEmailWrap" hidden>
                    <label for="authEmail">Email Address</label>
                    <input type="email" id="authEmail" name="email" maxlength="80" placeholder="e.g. you@gmail.com" autocomplete="email">
                </div>
                <div class="auth-field" id="authDisplayNameWrap" hidden>
                    <label for="authDisplayName">Display Name (shown on leaderboard)</label>
                    <input type="text" id="authDisplayName" name="display_name" maxlength="40" placeholder="e.g. David" autocomplete="name">
                </div>
                <div class="auth-field">
                    <label for="authPassword">Password</label>
                    <input type="password" id="authPassword" name="password" required minlength="8" maxlength="128" placeholder="At least 8 characters" autocomplete="current-password">
                </div>
                <div class="auth-field" id="authConfirmWrap" hidden>
                    <label for="authConfirmPassword">Confirm Password</label>
                    <input type="password" id="authConfirmPassword" name="confirm_password" minlength="8" maxlength="128" placeholder="Re-enter password" autocomplete="new-password">
                </div>
                <button type="submit" class="btn-cta btn-cta-primary" id="authSubmitBtn" style="width:100%; margin-top:0.25rem;">
                    Sign In
                </button>
            </form>

            <p class="auth-switch-hint">
                <span id="authSwitchPrompt">Don't have an account?</span>
                <button type="button" class="auth-switch-link" id="authSwitchBtn">Sign up</button>
            </p>

            <button type="button" class="text-btn login-guest-btn" id="loginGuestBtn">Continue as Guest (this device only)</button>
            <div style="margin-top:0.5rem; font-size:0.72rem; color:var(--ink-soft,#64748b); opacity:0.75;">v<?= htmlspecialchars(WOODSON_VERSION) ?></div>
        </div>
    </div>

    <!-- SCRIPTURE VERSE READER MODAL -->
    <div class="verse-overlay" id="verseOverlay" hidden aria-modal="true" role="dialog" aria-label="Scripture Reader">
        <div class="verse-card">
            <div class="verse-card-head">
                <div>
                    <span class="banner-eyebrow" style="margin-bottom:0.15rem;">Scripture Lookup</span>
                    <h3 class="verse-card-title" id="verseModalRef">John 3:16</h3>
                </div>
                <button type="button" class="verse-close-btn" id="verseCloseBtn" aria-label="Close scripture">&times;</button>
            </div>
            <div class="verse-trans-bar" role="tablist" aria-label="Bible Translation">
                <button type="button" class="verse-trans-btn is-active" data-trans="web">WEB (Modern · Public Domain)</button>
                <button type="button" class="verse-trans-btn" data-trans="kjv">KJV (Classic · Public Domain)</button>
            </div>
            <div class="verse-card-body" id="verseModalBody">
                <p class="verse-loading">Loading scripture...</p>
            </div>
            <div class="verse-card-foot">
                <span class="verse-trans-note" id="verseModalMeta">World English Bible (Public Domain)</span>
                <button type="button" class="btn-cta btn-cta-secondary verse-done-btn" id="verseDoneBtn">Close</button>
            </div>
        </div>
    </div>

    <!-- CORNER CELEBRATION / MISS POPUP & CONFETTI LAYER -->
    <div class="fx-layer" id="fxLayer" aria-hidden="true"></div>
    <div class="corner-toast" id="cornerToast" hidden aria-live="polite"></div>

    <script src="study-data.js?v=<?= $v ?>"></script>
    <script src="study-extra-data.js?v=<?= $v ?>"></script>
    <script src="study-pillars-data.js?v=<?= $v ?>"></script>
    <script src="study-lesser-data.js?v=<?= $v ?>"></script>
    <script src="study-more-data.js?v=<?= $v ?>"></script>
    <script src="study-expert-data.js?v=<?= $v ?>"></script>
    <script src="study-library-pack.js?v=<?= $v ?>"></script>
    <script src="study-expanded-pack.js?v=<?= $v ?>"></script>
    <script src="study-hard-expert-pack.js?v=<?= $v ?>"></script>
    <script src="study-tiered-pack.js?v=<?= $v ?>"></script>
    <script src="packs/pack-ot-judges-prophets.js?v=<?= $v ?>"></script>
    <script src="packs/pack-jesus-miracles-covenants.js?v=<?= $v ?>"></script>
    <script src="packs/pack-church-paul-revelation.js?v=<?= $v ?>"></script>
    <script src="packs/pack-women-wisdom-geography.js?v=<?= $v ?>"></script>
    <script src="packs/pack-lesser-characters-verses.js?v=<?= $v ?>"></script>
    <script src="packs/pack-worship-pillars-books.js?v=<?= $v ?>"></script>
    <script src="packs/pack-2000-a.js?v=<?= $v ?>"></script>
    <script src="packs/pack-2000-b.js?v=<?= $v ?>"></script>
    <script src="packs/pack-2000-c.js?v=<?= $v ?>"></script>
    <script src="study-sermon-data.js?v=<?= $v ?>"></script>
    <script src="../assets/js/chat-core.js?v=<?= $v ?>"></script>
    <script src="study.js?v=<?= $v ?>"></script>
    <script src="../assets/js/pwa-install.js?v=<?= $v ?>" defer></script>
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('../sw.js').catch(function () {});
            });
        }
    </script>
</body>
</html>
