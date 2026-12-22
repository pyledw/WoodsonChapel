<?php
require_once __DIR__ . '/partials/layout.php';

$extraScripts = '<script src="assets/js/visitors.js?v=' . urlencode(WOODSON_VERSION) . '"></script>';

woodson_render_header(
    'greeters',
    w_t('Greeter Portal & Visitor Directory', 'Portal de Bienvenida y Visitantes'),
    w_t(
        'Internal Woodson Chapel Greeter Portal for welcoming visitors, tracking visits by date, managing threaded notes, and coordinating with the greeting team.',
        'Portal interno de recepción de Woodson Chapel para dar la bienvenida a visitantes, registrar visitas por fecha y coordinar con el equipo.'
    ),
    ''
);
?>

<!-- Shown when signed out -->
<section class="section" id="vGreeterSignInGate" hidden>
    <div class="container" style="max-width:560px;">
        <div class="visit-form-card" style="text-align:center;">
            <span class="eyebrow"><?= w_t('Internal Greeter Portal', 'Portal Interno de Recepción') ?></span>
            <h1 style="font-size:1.85rem; margin-bottom:0.5rem;"><?= w_t('Greeter Sign In Required', 'Acceso Solo para Recepción') ?></h1>
            <p style="color:var(--ink-soft); font-size:0.97rem; margin-bottom:1.35rem;">
                <?= w_t(
                    'Sign in with your Woodson Chapel Greeter account to view visitors by date, update profiles & threaded notes, and message the greeting team.',
                    'Inicie sesión con su cuenta de recepción de Woodson Chapel para ver visitantes por fecha, actualizar perfiles y notas, y comunicarse con el equipo.'
                ) ?>
            </p>
            <div style="display:flex; flex-wrap:wrap; gap:0.7rem; justify-content:center;">
                <button type="button" class="btn btn-primary" id="gGateSignInBtn">
                    <?= w_t('Sign In as Greeter', 'Iniciar Sesión') ?>
                </button>
                <a class="btn btn-outline" href="visitors.php">
                    <?= w_t('Open Guest Connection Card', 'Abrir Tarjeta de Visitante') ?>
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Shown when signed in without Greeter role -->
<div class="container" id="vPendingGreeterNotice" hidden style="margin-top:2rem; margin-bottom:2.5rem; max-width:680px;">
    <div class="v-alert-banner">
        <div>
            <strong><?= w_t('Account Signed In — Greeter Role Pending', 'Sesión Iniciada — Rol de Recepción Pendiente') ?></strong>
            <p style="margin:0.35rem 0 0.85rem; font-size:0.94rem;">
                <?= w_t(
                    'Your Woodson Chapel login is active, but an administrator needs to enable "Greeter" access on your account before you can open the internal Visitor Directory and Greeters Team Chat.',
                    'Su cuenta está activa, pero un administrador debe habilitar el permiso de "Greeter" para acceder al directorio interno y al chat del equipo.'
                ) ?>
            </p>
            <a class="btn btn-outline btn-sm" href="visitors.php"><?= w_t('View Guest Connection Card', 'Ver Tarjeta de Visitante') ?></a>
        </div>
    </div>
</div>

<!-- =======================================================================
     INTERNAL GREETER WORKSPACE (VISIBLE ONLY TO GREETERS & ADMINS)
     ======================================================================= -->
<section class="section v-greeter-section" id="greeterWorkspaceSection" hidden>
    <div class="container">
        <!-- Prominent One-Tap Push Permission Banner for Greeters -->
        <div class="v-push-banner" id="vGreeterPushBanner" hidden>
            <div class="v-push-banner-copy">
                <strong>&#128276; Turn On Instant Greeter Push Alerts</strong>
                <span>Get notified on your phone right away the moment a guest submits a Connection Card or a greeter messages the team.</span>
            </div>
            <div class="v-push-banner-btns">
                <button type="button" class="btn btn-primary btn-sm" id="vBannerPushEnableBtn">Enable Push Alerts</button>
                <button type="button" class="btn btn-outline btn-sm" id="vBannerPushDismissBtn">Later</button>
            </div>
        </div>

        <!-- Workspace Header & Primary Tabs -->
        <div class="v-workspace-header">
            <div>
                <span class="eyebrow" style="margin-bottom:0.2rem;">Woodson Chapel · Internal Hospitality Portal</span>
                <h1 class="v-workspace-title">Greeter Portal &amp; Visitor Directory</h1>
            </div>
            <div class="v-workspace-actions">
                <a class="btn btn-outline btn-sm" href="visitors.php" title="Open the public Connection Card">
                    &#128203; Guest Card
                </a>
                <button type="button" class="btn btn-primary btn-sm" id="gOpenAddVisitorBtn">
                    + Record New Visitor
                </button>
                <button type="button" class="btn btn-outline btn-sm" id="gRefreshBtn" title="Refresh visitors &amp; messages">
                    &#8635; Refresh
                </button>
            </div>
        </div>

        <!-- Sub-Navigation Tabs inside Greeter Workspace -->
        <div class="v-gtabs" role="tablist" aria-label="Greeter workspace views">
            <button type="button" class="v-gtab is-active" data-gtab="date" role="tab" aria-selected="true">
                <span>&#128197; Visitors by Date</span>
                <span class="v-gtab-pill" id="gDateCountBadge">0</span>
            </button>
            <button type="button" class="v-gtab" data-gtab="directory" role="tab" aria-selected="false">
                <span>&#128450;&#65039; Visitor Database</span>
                <span class="v-gtab-pill" id="gTotalCountBadge">0</span>
            </button>
            <button type="button" class="v-gtab" data-gtab="chat" role="tab" aria-selected="false">
                <span>&#128172; Messages &amp; Greeter Chat</span>
                <span class="v-gtab-pill is-unread" id="gChatUnreadBadge" hidden>0</span>
            </button>
            <button type="button" class="v-gtab" data-gtab="admin" id="gAdminTabBtn" role="tab" aria-selected="false" hidden>
                <span>&#128737;&#65039; Manage Greeters</span>
            </button>
        </div>

        <!-- ===============================================================
             GREETER VIEW 1: VISITORS BY DATE + DATABASE QUICK CHECK-IN
             =============================================================== -->
        <div class="v-gpanel is-active" id="gPanelDate" data-gpanel="date">
            <div class="v-date-bar">
                <div class="v-date-controls">
                    <button type="button" class="v-icon-btn" id="gPrevDateBtn" title="Previous day" aria-label="Previous day">&larr;</button>
                    <input type="date" id="gSelectedDateInput" class="v-date-input" aria-label="Selected visit date">
                    <button type="button" class="v-icon-btn" id="gNextDateBtn" title="Next day" aria-label="Next day">&rarr;</button>
                    <button type="button" class="btn btn-outline btn-sm" id="gJumpTodayBtn">Today</button>
                </div>
                <div class="v-slot-selector">
                    <label for="gDefaultSlotSelect">Gathering:</label>
                    <select id="gDefaultSlotSelect" class="v-compact-select">
                        <option value="sun_am">Sunday AM (9:00 / 10:15)</option>
                        <option value="sun_pm">Sunday PM (5:00)</option>
                        <option value="wed_pm">Wednesday PM (7:00)</option>
                        <option value="event">Special Event</option>
                    </select>
                </div>
            </div>

            <div class="v-recent-dates" id="gRecentDatesStrip" aria-label="Recent gathering dates"></div>

            <div class="v-quick-lookup-card">
                <div class="v-quick-lookup-head">
                    <div>
                        <strong>Pull Returning Visitor from Database</strong>
                        <span>Search existing visitors to review their notes or mark that they visited on <strong id="gLookupDateLabel">today</strong>.</span>
                    </div>
                </div>
                <div class="v-lookup-input-wrap">
                    <input type="search" id="gQuickLookupInput" placeholder="Search by visitor name, spouse, kids, phone, email, or who invited them..." autocomplete="off">
                    <button type="button" class="v-clear-search-btn" id="gQuickLookupClear" hidden aria-label="Clear search">&times;</button>
                </div>
                <div class="v-lookup-results" id="gQuickLookupResults" hidden></div>
            </div>

            <div class="v-list-heading-row">
                <h2 class="v-list-heading" id="gActiveDateHeading">Visitors Today</h2>
                <span class="v-list-meta" id="gActiveDateSub">Loading...</span>
            </div>

            <div class="v-visitor-list" id="gDateVisitorsList"></div>
        </div>

        <!-- ===============================================================
             GREETER VIEW 2: ALL VISITORS DATABASE DIRECTORY
             =============================================================== -->
        <div class="v-gpanel" id="gPanelDirectory" data-gpanel="directory" hidden>
            <div class="v-directory-toolbar">
                <div class="v-dir-search-row">
                    <input type="search" id="gDirSearchInput" placeholder="Search all visitors (name, family, contact, church background, seating, notes)..." autocomplete="off">
                    <select id="gDirStatusFilter" class="v-compact-select" aria-label="Filter by follow-up status">
                        <option value="all">All Follow-Up Statuses</option>
                        <option value="new">New Guest</option>
                        <option value="welcomed">Greeted in Person</option>
                        <option value="contacted">Follow-Up Sent</option>
                        <option value="connected">Connected to Class/Group</option>
                        <option value="no_followup">No Follow-Up Needed</option>
                    </select>
                    <select id="gDirSortSelect" class="v-compact-select" aria-label="Sort visitors">
                        <option value="last_visit">Sort: Most Recent Visit</option>
                        <option value="first_visit">Sort: Newest Added</option>
                        <option value="most_visits">Sort: Most Visits</option>
                        <option value="name_az">Sort: Name (A–Z)</option>
                    </select>
                </div>
                <div class="v-filter-pills" id="gDirTypePills">
                    <button type="button" class="v-pill-btn is-active" data-gtype="all">All Guests</button>
                    <button type="button" class="v-pill-btn" data-gtype="first_time">First-Time</button>
                    <button type="button" class="v-pill-btn" data-gtype="second_time">Returning</button>
                    <button type="button" class="v-pill-btn" data-gtype="regular_guest">Regular</button>
                    <button type="button" class="v-pill-btn" data-gtype="placing_membership">Membership Interest</button>
                    <button type="button" class="v-pill-btn" data-gtype="out_of_town">Out of Town</button>
                </div>
            </div>

            <div class="v-list-heading-row">
                <h2 class="v-list-heading">All Recorded Visitors</h2>
                <span class="v-list-meta" id="gDirCountMeta">0 visitors</span>
            </div>

            <div class="v-visitor-list" id="gDirectoryVisitorsList"></div>
        </div>

        <!-- ===============================================================
             GREETER VIEW 3: INTEGRATED MESSAGING APP (GREETERS CHAT + DMs)
             =============================================================== -->
        <div class="v-gpanel" id="gPanelChat" data-gpanel="chat" hidden>
            <div class="v-msg-app" id="vMsgApp" data-mobile-pane="thread">
                <aside class="v-msg-sidebar" aria-label="Conversations">
                    <div class="v-msg-sidebar-head">
                        <div>
                            <h2 class="v-msg-sidebar-title">Messages</h2>
                            <span class="v-msg-sidebar-sub">Synced with Woodson Study App</span>
                        </div>
                        <button type="button" class="btn btn-outline btn-sm" id="vMsgNewBtn" title="Start a direct message">+ New</button>
                    </div>

                    <div class="v-msg-filter-row">
                        <button type="button" class="v-msg-filter-btn is-active" id="vMsgShowActiveBtn">Active</button>
                        <button type="button" class="v-msg-filter-btn" id="vMsgShowArchivedBtn">Archived <span id="vMsgArchivedCount" hidden>(0)</span></button>
                    </div>

                    <form class="v-msg-new-bar" id="vMsgNewForm" hidden>
                        <input type="text" id="vMsgRecipientInput" list="vMsgUsersDatalist" autocomplete="off" placeholder="To: type a Greeter or member name...">
                        <datalist id="vMsgUsersDatalist"></datalist>
                        <div style="display:flex; gap:0.4rem; margin-top:0.4rem;">
                            <button type="submit" class="btn btn-primary btn-sm" style="flex:1;">Open Chat</button>
                            <button type="button" class="btn btn-outline btn-sm" id="vMsgNewCancelBtn">Cancel</button>
                        </div>
                    </form>

                    <div class="v-msg-thread-list" id="vMsgThreadList"></div>
                </aside>

                <div class="v-msg-chatpane">
                    <div class="v-msg-chathead">
                        <button type="button" class="v-msg-back-btn" id="vMsgMobileBackBtn" aria-label="All conversations">
                            &larr; <span>Chats</span>
                            <span class="v-msg-back-badge" id="vMsgMobileBackUnread" hidden>0</span>
                        </button>
                        <div class="v-msg-chathead-avatar" id="vMsgActiveAvatar">&#128075;</div>
                        <div class="v-msg-chathead-info">
                            <strong id="vMsgActiveTitle">Greeters Team Chat</strong>
                            <span id="vMsgActiveSub">Unified Greeters channel &amp; instant Connection Card alerts</span>
                        </div>
                        <div class="v-msg-thread-actions">
                            <button type="button" class="v-msg-action-icon" id="vMsgArchiveBtn" title="Archive conversation" aria-label="Archive conversation">&#128451;&#65039;</button>
                            <button type="button" class="v-msg-action-icon is-danger" id="vMsgDeleteBtn" title="Delete conversation" aria-label="Delete conversation">&#128465;&#65039;</button>
                        </div>
                        <div class="v-chat-roster" id="gChatRosterPills" title="Active Greeters &amp; Admins"></div>
                    </div>

                    <div class="v-chat-messages" id="gChatMessagesList" aria-live="polite">
                        <p class="v-empty-state">Loading messages...</p>
                    </div>

                    <div class="v-chat-typing" id="gChatTypingBar" hidden></div>

                    <form class="v-chat-composer" id="gChatSendForm">
                        <input type="text" id="gChatInput" maxlength="1000" required placeholder="Message Greeters Team Chat..." autocomplete="off">
                        <button type="submit" class="v-chat-send-circle" id="gChatSendBtn" aria-label="Send message" title="Send">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="22" y1="2" x2="11" y2="13"></line>
                                <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- ===============================================================
             GREETER VIEW 4: ADMIN — MANAGE GREETER LOGINS
             =============================================================== -->
        <div class="v-gpanel" id="gPanelAdmin" data-gpanel="admin" hidden>
            <div class="v-admin-card">
                <div class="v-admin-head">
                    <div>
                        <h2 style="font-size:1.45rem; margin-bottom:0.25rem;">Convert User Logins to Greeters</h2>
                        <p style="color:var(--ink-soft); font-size:0.94rem; margin:0;">
                            Any member can create a Woodson Chapel login (here or in the Study app). Toggle <strong>Greeter</strong> below to grant them access to the Visitor Directory, Threaded Notes, and Unified Greeters Chat.
                        </p>
                    </div>
                    <input type="search" id="gAdminUserSearch" class="v-admin-search" placeholder="Filter users by name or @username...">
                </div>
                <p class="v-admin-status" id="gAdminStatusMsg" hidden></p>
                <div class="v-admin-user-list" id="gAdminUsersList"></div>
            </div>
        </div>
    </div>
</section>

<!-- =======================================================================
     MODAL 1: ADD NEW VISITOR (COMPACT CORE + EXPANDABLE OPTIONAL SECTIONS)
     ======================================================================= -->
<div class="v-modal-backdrop" id="addVisitorModal" hidden role="dialog" aria-modal="true" aria-labelledby="addVisitorModalTitle">
    <div class="v-modal-card v-modal-md">
        <div class="v-modal-head">
            <div>
                <span class="eyebrow" style="margin-bottom:0.15rem;">Quick Greeter Entry</span>
                <h2 id="addVisitorModalTitle" style="font-size:1.45rem; margin:0;">Record a New Visitor</h2>
            </div>
            <button type="button" class="v-modal-close" id="closeAddVisitorBtn" aria-label="Close">&times;</button>
        </div>
        <form id="greeterAddVisitorForm" class="v-modal-body">
            <div class="form-grid">
                <div class="form-field">
                    <label for="ga_first_name">First Name *</label>
                    <input type="text" id="ga_first_name" name="first_name" required maxlength="60" placeholder="e.g., David">
                </div>
                <div class="form-field">
                    <label for="ga_last_name">Last Name</label>
                    <input type="text" id="ga_last_name" name="last_name" maxlength="60" placeholder="e.g., Thompson">
                </div>
                <div class="form-field">
                    <label for="ga_visit_date">Visit Date</label>
                    <input type="date" id="ga_visit_date" name="visit_date" required>
                </div>
                <div class="form-field">
                    <label for="ga_service_slot">Gathering</label>
                    <select id="ga_service_slot" name="service_slot">
                        <option value="sun_am">Sunday Morning (9:00 / 10:15)</option>
                        <option value="sun_pm">Sunday Evening (5:00)</option>
                        <option value="wed_pm">Wednesday Study (7:00)</option>
                        <option value="event">Special Event / Other</option>
                    </select>
                </div>
                <div class="form-field">
                    <label for="ga_guest_type">Guest Type</label>
                    <select id="ga_guest_type" name="guest_type">
                        <option value="first_time">First-Time Guest</option>
                        <option value="second_time">Returning Guest</option>
                        <option value="regular_guest">Regular Visitor</option>
                        <option value="placing_membership">Interested in Membership</option>
                        <option value="out_of_town">Visiting from Out of Town</option>
                        <option value="member_family">Family of Member</option>
                    </select>
                </div>
                <div class="form-field">
                    <label for="ga_seating">Where You Met / Seating</label>
                    <input type="text" id="ga_seating" name="seating_context" maxlength="200" placeholder="e.g., Main foyer, center-left">
                </div>
                <div class="form-field form-field-full">
                    <label for="ga_initial_note">Quick Greeter Note (Optional — threaded with your name &amp; time)</label>
                    <textarea id="ga_initial_note" name="initial_note" rows="2" maxlength="2000" placeholder="Conversation notes, class you walked them to, or follow-up needed..."></textarea>
                </div>
            </div>

            <div class="v-expand-group" style="margin-top:0.9rem;">
                <details class="v-expand-section" data-expand-section>
                    <summary class="v-expand-summary">
                        <div class="v-expand-title-wrap">
                            <span class="v-expand-title">Family, Spouse &amp; Children</span>
                            <span class="v-expand-hint">Optional spouse/partner name, kids &amp; grades</span>
                        </div>
                        <span class="v-expand-count" data-expand-badge hidden></span>
                        <span class="v-expand-chevron" aria-hidden="true"></span>
                    </summary>
                    <div class="v-expand-body">
                        <div class="form-grid">
                            <div class="form-field">
                                <label for="ga_spouse">Spouse / Partner</label>
                                <input type="text" id="ga_spouse" name="spouse_partner_name" maxlength="80" placeholder="e.g., Rachel Thompson">
                            </div>
                            <div class="form-field">
                                <label for="ga_children">Children / Family &amp; Ages</label>
                                <input type="text" id="ga_children" name="children_names_ages" maxlength="250" placeholder="e.g., Twin boys in 2nd grade">
                            </div>
                        </div>
                    </div>
                </details>

                <details class="v-expand-section" data-expand-section>
                    <summary class="v-expand-summary">
                        <div class="v-expand-title-wrap">
                            <span class="v-expand-title">Contact Info &amp; Who Invited Them</span>
                            <span class="v-expand-hint">Optional phone, email, or member connection</span>
                        </div>
                        <span class="v-expand-count" data-expand-badge hidden></span>
                        <span class="v-expand-chevron" aria-hidden="true"></span>
                    </summary>
                    <div class="v-expand-body">
                        <div class="form-grid">
                            <div class="form-field">
                                <label for="ga_phone">Phone</label>
                                <input type="tel" id="ga_phone" name="phone" maxlength="40" placeholder="(615) 555-0199">
                            </div>
                            <div class="form-field">
                                <label for="ga_email">Email</label>
                                <input type="email" id="ga_email" name="email" maxlength="120" placeholder="guest@example.com">
                            </div>
                            <div class="form-field form-field-full">
                                <label for="ga_invited_by">Invited By / Connection</label>
                                <input type="text" id="ga_invited_by" name="invited_by" maxlength="120" placeholder="e.g., Neighbors of the Caylors">
                            </div>
                        </div>
                    </div>
                </details>
            </div>

            <p class="v-form-error" id="gaFormError" hidden></p>
            <div class="v-modal-foot">
                <button type="button" class="btn btn-outline" id="cancelAddVisitorBtn">Cancel</button>
                <button type="submit" class="btn btn-primary" id="gaSubmitBtn">Save Visitor</button>
            </div>
        </form>
    </div>
</div>

<!-- =======================================================================
     MODAL 2: FULL VISITOR PROFILE, VISIT HISTORY & THREADED NOTES DRAWER
     ======================================================================= -->
<div class="v-modal-backdrop" id="visitorProfileModal" hidden role="dialog" aria-modal="true" aria-labelledby="vpHeaderName">
    <div class="v-modal-card v-modal-xl">
        <div class="v-profile-header">
            <div class="v-profile-title-wrap">
                <div class="v-profile-badges-row">
                    <span class="v-badge" id="vpGuestTypeBadge">First-Time Guest</span>
                    <span class="v-badge v-badge-visits" id="vpVisitCountBadge">1 Visit</span>
                    <span class="v-meta-dates" id="vpFirstLastMeta"></span>
                </div>
                <h2 class="v-profile-name" id="vpHeaderName">Visitor Name</h2>
                <p class="v-profile-family-sub" id="vpHeaderSub" hidden></p>
            </div>

            <div class="v-profile-header-controls">
                <button type="button" class="btn btn-sm v-visited-today-btn" id="vpVisitedTodayBtn">
                    &#10003; Mark Visited Today
                </button>
                <button type="button" class="btn btn-primary btn-sm" id="vpGroupChatBtn" title="Create or open a group chat with this visitor and the entire Greeter team">
                    &#128101; Group Chat w/ Visitor
                </button>
                <button type="button" class="btn btn-outline btn-sm" id="vpShareToChatBtn" title="Mention this visitor in Greeters Team Chat">
                    &#128172; Team Chat
                </button>
                <button type="button" class="v-modal-close" id="vpCloseBtn" aria-label="Close visitor profile">&times;</button>
            </div>
        </div>

        <div class="v-profile-body">
            <div class="v-profile-col-notes">
                <div class="v-panel-box">
                    <div class="v-panel-box-head">
                        <div>
                            <h3 class="v-panel-box-title">&#128172; Threaded Greeter Notes</h3>
                            <p class="v-panel-box-sub">Every note records who entered it and when. Reply to any note to keep follow-ups threaded.</p>
                        </div>
                    </div>

                    <form id="vpNewNoteForm" class="v-note-composer">
                        <textarea id="vpNewNoteBody" rows="3" maxlength="2000" required placeholder="Add a note about this visitor (conversation details, family context, class visited, follow-up)..."></textarea>
                        <div class="v-note-composer-bar">
                            <div style="display:flex; gap:0.5rem; align-items:center; flex-wrap:wrap;">
                                <label for="vpNewNoteCategory" class="sr-only">Note Category</label>
                                <select id="vpNewNoteCategory" class="v-compact-select">
                                    <option value="general">General Note</option>
                                    <option value="conversation">Conversation / Connection</option>
                                    <option value="followup">Follow-Up</option>
                                    <option value="family">Family &amp; Bible Class</option>
                                    <option value="prayer">Prayer / Care</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm" id="vpAddNoteBtn">Post Note</button>
                        </div>
                    </form>

                    <div class="v-notes-filter-bar" id="vpNotesFilterBar">
                        <select id="vpFilterAuthor" class="v-compact-select" aria-label="Filter notes by author">
                            <option value="all">Who: All Greeters</option>
                        </select>
                        <select id="vpFilterCategory" class="v-compact-select" aria-label="Filter notes by topic">
                            <option value="all">Topic: All Notes</option>
                            <option value="general">General</option>
                            <option value="conversation">Conversation</option>
                            <option value="followup">Follow-Up</option>
                            <option value="family">Family &amp; Class</option>
                            <option value="prayer">Prayer / Care</option>
                        </select>
                        <select id="vpSortNotes" class="v-compact-select" aria-label="Order notes by date">
                            <option value="newest">When: Newest Threads First</option>
                            <option value="oldest">When: Oldest First</option>
                        </select>
                    </div>

                    <div class="v-notes-tree" id="vpNotesTree"></div>
                </div>

                <div class="v-panel-box" style="margin-top:1.15rem;">
                    <div class="v-panel-box-head">
                        <div>
                            <h3 class="v-panel-box-title">&#128197; Recorded Visit Dates</h3>
                            <p class="v-panel-box-sub">Track attendance history across Sundays, Wednesdays, and events.</p>
                        </div>
                    </div>
                    <div class="v-visits-history-list" id="vpVisitsList"></div>
                    <form id="vpLogPastVisitForm" class="v-log-visit-bar">
                        <input type="date" id="vpLogVisitDate" class="v-date-input" required aria-label="Visit date to log">
                        <select id="vpLogVisitSlot" class="v-compact-select" aria-label="Gathering">
                            <option value="sun_am">Sunday AM</option>
                            <option value="sun_pm">Sunday PM</option>
                            <option value="wed_pm">Wednesday PM</option>
                            <option value="event">Special Event</option>
                        </select>
                        <button type="submit" class="btn btn-outline btn-sm">+ Log Visit Date</button>
                    </form>
                </div>
            </div>

            <div class="v-profile-col-details">
                <form id="vpEditProfileForm" class="v-panel-box">
                    <div class="v-panel-box-head v-panel-box-head-sticky">
                        <div>
                            <h3 class="v-panel-box-title">&#128221; Visitor Profile Details</h3>
                            <p class="v-panel-box-sub" id="vpSaveStatusText">Record or update any details you learn.</p>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm" id="vpSaveProfileBtn">Save Details</button>
                    </div>

                    <div class="v-quick-contact-strip" id="vpQuickContactStrip" hidden></div>

                    <div class="v-profile-fieldset">
                        <div class="v-fieldset-title">Follow-Up &amp; Hospitality Context</div>
                        <div class="form-grid">
                            <div class="form-field">
                                <label for="vp_follow_up_status">Follow-Up Status</label>
                                <select id="vp_follow_up_status" name="follow_up_status">
                                    <option value="new">New Guest</option>
                                    <option value="welcomed">Greeted in Person</option>
                                    <option value="contacted">Follow-Up Sent</option>
                                    <option value="connected">Connected to Class / Group</option>
                                    <option value="no_followup">No Follow-Up Needed</option>
                                </select>
                            </div>
                            <div class="form-field">
                                <label for="vp_guest_type">Guest Classification</label>
                                <select id="vp_guest_type" name="guest_type">
                                    <option value="first_time">First-Time Guest</option>
                                    <option value="second_time">Returning Guest</option>
                                    <option value="regular_guest">Regular Visitor</option>
                                    <option value="placing_membership">Interested in Membership</option>
                                    <option value="out_of_town">Visiting from Out of Town</option>
                                    <option value="member_family">Family of Member</option>
                                </select>
                            </div>
                            <div class="form-field">
                                <label for="vp_assigned_to">Follow-Up Point Person</label>
                                <input type="text" id="vp_assigned_to" name="assigned_to" maxlength="80" placeholder="e.g., Philip Heffington / Greeter name">
                            </div>
                            <div class="form-field">
                                <label for="vp_invited_by">Invited By / How Found Woodson</label>
                                <input type="text" id="vp_invited_by" name="invited_by" maxlength="120" placeholder="Who invited them or how they heard">
                            </div>
                            <div class="form-field form-field-full">
                                <label for="vp_seating_context">Seating &amp; Recognition Notes (Where they sit / usual service)</label>
                                <input type="text" id="vp_seating_context" name="seating_context" maxlength="300" placeholder="e.g., 9am service, left auditorium section near middle; very friendly">
                            </div>
                            <div class="form-field form-field-full">
                                <label for="vp_hospitality_notes">Hospitality, Nursery, Allergy, or Accessibility Notes</label>
                                <input type="text" id="vp_hospitality_notes" name="hospitality_notes" maxlength="300" placeholder="e.g., Gluten allergy, stroller / accessibility needs, prefers quiet greeting">
                            </div>
                        </div>
                    </div>

                    <div class="v-profile-fieldset">
                        <div class="v-fieldset-title">Identity &amp; Household</div>
                        <div class="form-grid">
                            <div class="form-field">
                                <label for="vp_first_name">First Name *</label>
                                <input type="text" id="vp_first_name" name="first_name" required maxlength="60">
                            </div>
                            <div class="form-field">
                                <label for="vp_last_name">Last Name</label>
                                <input type="text" id="vp_last_name" name="last_name" maxlength="60">
                            </div>
                            <div class="form-field">
                                <label for="vp_preferred_name">Preferred Name / Nickname</label>
                                <input type="text" id="vp_preferred_name" name="preferred_name" maxlength="60" placeholder="What they go by">
                            </div>
                            <div class="form-field">
                                <label for="vp_age_stage">Life Stage</label>
                                <select id="vp_age_stage" name="age_stage">
                                    <option value="">Unspecified</option>
                                    <option value="college_young_adult">College / Young Adult</option>
                                    <option value="young_family">Young Family</option>
                                    <option value="adult">Adult</option>
                                    <option value="empty_nester_senior">Empty Nester / Senior</option>
                                    <option value="youth">Youth / Student</option>
                                    <option value="mixed_family">Multi-Generational Family</option>
                                </select>
                            </div>
                            <div class="form-field form-field-full">
                                <label for="vp_spouse">Spouse / Partner Name</label>
                                <input type="text" id="vp_spouse" name="spouse_partner_name" maxlength="80">
                            </div>
                            <div class="form-field form-field-full">
                                <label for="vp_children">Children / Other Family Members &amp; Ages/Grades</label>
                                <textarea id="vp_children" name="children_names_ages" rows="2" maxlength="300" placeholder="Names, ages, grades, or Bible classes attended"></textarea>
                            </div>
                            <div class="form-field form-field-full">
                                <label for="vp_church_bg">Church Background / Home Congregation</label>
                                <input type="text" id="vp_church_bg" name="church_background" maxlength="160" placeholder="Previous or home congregation">
                            </div>
                        </div>
                    </div>

                    <div class="v-profile-fieldset">
                        <div class="v-fieldset-title">Contact &amp; Address</div>
                        <div class="form-grid">
                            <div class="form-field">
                                <label for="vp_phone">Phone Number</label>
                                <input type="tel" id="vp_phone" name="phone" maxlength="40">
                            </div>
                            <div class="form-field">
                                <label for="vp_email">Email Address</label>
                                <input type="email" id="vp_email" name="email" maxlength="120">
                            </div>
                            <div class="form-field">
                                <label for="vp_pref_contact">Preferred Contact</label>
                                <select id="vp_pref_contact" name="preferred_contact">
                                    <option value="">Unspecified</option>
                                    <option value="text">Text Message</option>
                                    <option value="call">Phone Call</option>
                                    <option value="email">Email</option>
                                    <option value="in_person">In Person at Church</option>
                                    <option value="no_contact">No Follow-Up Requested</option>
                                </select>
                            </div>
                            <div class="form-field">
                                <label for="vp_street">Street Address</label>
                                <input type="text" id="vp_street" name="address_street" maxlength="120">
                            </div>
                            <div class="form-field">
                                <label for="vp_city">City</label>
                                <input type="text" id="vp_city" name="address_city" maxlength="60">
                            </div>
                            <div class="form-field">
                                <label for="vp_state">State &amp; ZIP</label>
                                <div style="display:grid; grid-template-columns:1fr 1.2fr; gap:0.5rem;">
                                    <input type="text" id="vp_state" name="address_state" maxlength="30" placeholder="TN" aria-label="State">
                                    <input type="text" id="vp_zip" name="address_zip" maxlength="20" placeholder="37211" aria-label="ZIP Code">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="v-profile-fieldset">
                        <div class="v-fieldset-title">Ministry Interests &amp; Prayer Requests</div>
                        <div class="v-interest-grid v-interest-grid-compact" id="vpInterestsGrid">
                            <label class="v-check-pill"><input type="checkbox" name="vp_interests" value="adult_classes"><span>Adult Classes</span></label>
                            <label class="v-check-pill"><input type="checkbox" name="vp_interests" value="childrens_ministry"><span>Children’s Ministry</span></label>
                            <label class="v-check-pill"><input type="checkbox" name="vp_interests" value="youth_ministry"><span>Youth &amp; Club 56</span></label>
                            <label class="v-check-pill"><input type="checkbox" name="vp_interests" value="cayac_young_adults"><span>College / CAYAC</span></label>
                            <label class="v-check-pill"><input type="checkbox" name="vp_interests" value="personal_bible_study"><span>Personal Bible Study</span></label>
                            <label class="v-check-pill"><input type="checkbox" name="vp_interests" value="meet_minister_shepherd"><span>Meet Minister / Shepherd</span></label>
                            <label class="v-check-pill"><input type="checkbox" name="vp_interests" value="small_groups_fellowship"><span>Fellowship / Groups</span></label>
                            <label class="v-check-pill"><input type="checkbox" name="vp_interests" value="community_care_counseling"><span>Counseling / Care</span></label>
                            <label class="v-check-pill"><input type="checkbox" name="vp_interests" value="spanish_international"><span>Spanish / International</span></label>
                            <label class="v-check-pill"><input type="checkbox" name="vp_interests" value="baptism_faith_questions"><span>Baptism / Faith</span></label>
                        </div>
                        <div class="form-field" style="margin-top:0.85rem;">
                            <label for="vp_prayer">Prayer Requests</label>
                            <textarea id="vp_prayer" name="prayer_requests" rows="3" maxlength="1000" placeholder="Ongoing prayer needs shared by this visitor"></textarea>
                        </div>
                    </div>

                    <div class="v-profile-bottom-actions">
                        <button type="submit" class="btn btn-primary" id="vpSaveProfileBottomBtn">Save Visitor Profile</button>
                        <button type="button" class="btn btn-outline v-btn-danger" id="vpDeleteVisitorBtn" hidden>Delete Visitor</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="v-toast" id="vToast" hidden aria-live="polite"></div>

<?php
woodson_render_footer('', $extraScripts);
