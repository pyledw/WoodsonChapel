<?php
require_once __DIR__ . '/../partials/version.php';
$v = urlencode(WOODSON_VERSION);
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
    <link rel="icon" href="../assets/img/favicon.ico">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Newsreader:ital,opsz,wght@0,6..72,500;0,6..72,600;1,6..72,500&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="study.css?v=<?= $v ?>">
</head>
<body>

    <div class="app-shell">
        <!-- Compact App Header -->
        <header class="app-header">
            <div class="app-header-left">
                <a class="app-back-link" href="../" title="Back to Woodson Chapel" aria-label="Back to Woodson Chapel">&larr;</a>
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
                <button type="button" class="user-chip" id="openLoginBtn" title="Account">
                    <span class="user-chip-avatar" id="headerAvatar">?</span>
                    <span class="user-chip-name" id="headerUsername">Sign In</span>
                </button>
            </div>
        </header>

        <!-- Main Scrollable App Body -->
        <main class="app-main" id="appMain">

            <!-- TAB 1: PLAY ARENA -->
            <section class="app-view is-active" data-view="learn" aria-label="Play Bible Basics">
                <div class="welcome-banner">
                    <div class="welcome-banner-top">
                        <div>
                            <span class="banner-eyebrow">Bible Trivia Arena</span>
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
                            <span id="bannerUnitsText">0 / 10 Categories</span>
                        </div>
                    </div>
                    <div class="banner-cta-grid">
                        <button type="button" class="btn-cta btn-cta-primary" id="startQuickMixBtn">
                            &#9889; Quick Mix
                        </button>
                        <button type="button" class="btn-cta btn-cta-blitz" id="startLightningBtn">
                            &#9201; Lightning Blitz
                        </button>
                        <button type="button" class="btn-cta btn-cta-secondary" id="startDailyChallengeBtn">
                            &#127919; Daily Challenge
                        </button>
                        <button type="button" class="btn-cta btn-cta-secondary" id="startBookPointsQuizBtn">
                            &#128214; Book Blitz
                        </button>
                    </div>
                </div>

                <div class="section-label">Game Categories</div>
                <div class="unit-list" id="unitList"></div>
            </section>

            <!-- TAB 2: 66 BOOKS (OT/NT SORTER GAME + KEY POINTS REFERENCE) -->
            <section class="app-view" data-view="books" aria-label="66 Books of the Bible">
                <div class="subtab-bar" role="tablist">
                    <button type="button" class="subtab-btn is-active" data-book-sub="sorter">OT / NT Sorter Game</button>
                    <button type="button" class="subtab-btn" data-book-sub="keypoints">66 Books Reference</button>
                </div>

                <!-- Sub-panel A: 66 Books Key Points Explorer -->
                <div class="subpanel" data-book-panel="keypoints">
                    <div class="explorer-toolbar">
                        <input type="search" id="bookSearchInput" class="search-input" placeholder="Search all 66 books (e.g. Ruth, Romans, Jonah)...">
                        <div class="filter-pills" id="bookFilterPills">
                            <button type="button" class="filter-pill is-active" data-filter="all">All (66)</button>
                            <button type="button" class="filter-pill" data-filter="OT">Old Test. (39)</button>
                            <button type="button" class="filter-pill" data-filter="NT">New Test. (27)</button>
                            <button type="button" class="filter-pill" data-filter="studied">Studied (<span id="booksStudiedCount">0</span>)</button>
                        </div>
                    </div>
                    <div class="books-accordion" id="booksKeyPointsList"></div>
                </div>

                <!-- Sub-panel B: Old or New Testament Sorter -->
                <div class="subpanel is-active" data-book-panel="sorter">
                    <div class="game-card">
                        <div class="game-card-top">
                            <span class="pill-tag" id="sorterProgressText">Book 1 of 12</span>
                            <span class="pill-tag pill-tag-accent">+10 XP each</span>
                        </div>
                        <div class="mini-progress-track">
                            <div class="mini-progress-fill" id="sorterProgressFill"></div>
                        </div>

                        <div class="sorter-stage">
                            <span class="sorter-prompt">Old or New Testament?</span>
                            <h2 class="sorter-book-name" id="sorterBookName">Genesis</h2>
                            <p class="sorter-feedback" id="sorterBookSub" aria-live="polite"></p>
                        </div>

                        <div class="sorter-actions">
                            <button type="button" class="big-choice-btn choice-ot" id="sorterBtnOT">
                                <span class="choice-title">Old Testament</span>
                                <span class="choice-sub">39 Books · Gen – Mal</span>
                            </button>
                            <button type="button" class="big-choice-btn choice-nt" id="sorterBtnNT">
                                <span class="choice-title">New Testament</span>
                                <span class="choice-sub">27 Books · Matt – Rev</span>
                            </button>
                        </div>

                        <div class="game-footer-actions">
                            <button type="button" class="btn-cta btn-cta-primary" id="sorterNextBtn" hidden>Next Book &rarr;</button>
                            <button type="button" class="btn-cta btn-cta-primary" id="sorterRestartBtn" hidden>Play Another Round</button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- TAB 3: CHARACTERS OF THE BIBLE -->
            <section class="app-view" data-view="characters" aria-label="Characters of the Bible">
                <div class="section-hero-card">
                    <div>
                        <span class="banner-eyebrow">Targeted Study</span>
                        <h2 class="section-hero-title">Characters of the Bible</h2>
                        <p class="section-hero-sub">Explore both foundational figures and lesser-known heroes like Melchizedek, Bezalel, Abigail, Mephibosheth, Lydia, and Onesimus.</p>
                    </div>
                    <button type="button" class="btn-cta btn-cta-primary" id="startCharactersQuizBtn">
                        &#127919; Quiz Bible Characters
                    </button>
                </div>

                <div class="explorer-toolbar" style="margin-top:0.9rem;">
                    <div class="filter-pills" id="charFilterPills">
                        <button type="button" class="filter-pill is-active" data-cfilter="all">All (24)</button>
                        <button type="button" class="filter-pill" data-cfilter="Deeper Cut">Deeper Cuts</button>
                        <button type="button" class="filter-pill" data-cfilter="OT">Old Testament</button>
                        <button type="button" class="filter-pill" data-cfilter="NT">New Testament</button>
                    </div>
                </div>

                <div class="character-list" id="characterList"></div>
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

                <div class="leaderboard-card" id="leaderboardList" style="margin-top:0.9rem;">
                    <p class="leaderboard-empty">Loading leaderboard...</p>
                </div>
            </section>

            <!-- TAB 5: PROFILE & FLASHCARDS -->
            <section class="app-view" data-view="profile" aria-label="Your Profile and Flashcards">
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

                <div class="section-label">Quick Flashcards Review</div>
                <div class="game-card">
                    <div class="game-card-top">
                        <span class="pill-tag" id="fcCounter">Card 1 of 14</span>
                        <button type="button" class="text-btn" id="fcShuffleBtn">&#128256; Shuffle</button>
                    </div>
                    <div class="flashcard-stage">
                        <div class="flashcard" id="studyFlashcard" tabindex="0" role="button" aria-label="Tap to flip card">
                            <div class="flashcard-face flashcard-front">
                                <span class="fc-badge">Tap to Flip</span>
                                <div class="fc-text" id="fcFrontText"></div>
                            </div>
                            <div class="flashcard-face flashcard-back">
                                <span class="fc-badge">Bible Basics</span>
                                <div class="fc-text" id="fcBackText"></div>
                                <span class="fc-ref" id="fcRefText"></span>
                            </div>
                        </div>
                    </div>
                    <div class="fc-nav-row">
                        <button type="button" class="btn-cta btn-cta-secondary" id="fcPrevBtn">&larr; Prev</button>
                        <button type="button" class="btn-cta btn-cta-primary" id="fcFlipBtn">Flip</button>
                        <button type="button" class="btn-cta btn-cta-secondary" id="fcNextBtn">Next &rarr;</button>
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
            <button type="button" class="bottom-nav-btn" data-tab="books">
                <span class="nav-icon" aria-hidden="true">&#128218;</span>
                <span class="nav-label">66 Books</span>
            </button>
            <button type="button" class="bottom-nav-btn" data-tab="characters">
                <span class="nav-icon" aria-hidden="true">&#128101;</span>
                <span class="nav-label">People</span>
            </button>
            <button type="button" class="bottom-nav-btn" data-tab="leaderboard">
                <span class="nav-icon" aria-hidden="true">&#127942;</span>
                <span class="nav-label">Ranks</span>
            </button>
            <button type="button" class="bottom-nav-btn" data-tab="profile">
                <span class="nav-icon" aria-hidden="true">&#128100;</span>
                <span class="nav-label">Me</span>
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
                <span class="quiz-combo-pill" id="quizComboPill" hidden>&#128293; 2x</span>
                <span class="quiz-counter" id="quizProgressText">1/10</span>
            </div>

            <div class="quiz-body" id="quizActiveArea">
                <span class="pill-tag" id="quizCatTag">Bible Basics</span>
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
            <div class="login-icon" aria-hidden="true">&#128214;</div>
            <h2 id="authModalTitle">Welcome to Bible Basics</h2>
            <p class="login-sub">Sign in or create an account to save your XP, track your 66-book progress, and join the leaderboard.</p>

            <div class="auth-mode-tabs" role="tablist">
                <button type="button" class="auth-mode-tab is-active" id="authTabLogin" data-auth-mode="login" role="tab" aria-selected="true">Sign In</button>
                <button type="button" class="auth-mode-tab" id="authTabRegister" data-auth-mode="register" role="tab" aria-selected="false">Sign Up</button>
            </div>

            <p class="login-error" id="loginError" hidden></p>

            <form id="authForm" class="auth-form" autocomplete="on">
                <div class="auth-field">
                    <label for="authUsername">Username</label>
                    <input type="text" id="authUsername" name="username" required minlength="3" maxlength="24" placeholder="e.g. david_k" autocomplete="username">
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

    <script src="study-data.js?v=<?= $v ?>"></script>
    <script src="study-extra-data.js?v=<?= $v ?>"></script>
    <script src="study-pillars-data.js?v=<?= $v ?>"></script>
    <script src="study.js?v=<?= $v ?>"></script>
</body>
</html>
