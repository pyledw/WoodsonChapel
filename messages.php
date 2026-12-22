<?php
require_once __DIR__ . '/partials/layout.php';

$extraScripts = '<script src="assets/js/messages-page.js?v=' . urlencode(WOODSON_VERSION) . '"></script>';

woodson_render_header(
    'messages',
    w_t('Messages', 'Mensajes'),
    w_t('Woodson Chapel full-screen community messages.', 'Mensajes en pantalla completa de Woodson Chapel.'),
    '',
    '',
    true
);
?>

<div class="w-fullmsg-wrap">
    <!-- Shown when signed out -->
    <div class="w-fullmsg-gate" id="fmSignInGate" hidden>
        <div class="visit-form-card">
            <h1 style="font-size:1.6rem; margin-bottom:0.5rem;"><?= w_t('Messages', 'Mensajes') ?></h1>
            <p style="color:var(--ink-soft); margin-bottom:1.2rem;">
                <?= w_t('Sign in to view your conversations and message the Woodson Chapel community.', 'Inicie sesión para ver sus conversaciones y enviar mensajes.') ?>
            </p>
            <button type="button" class="btn btn-primary" id="fmSignInBtn"><?= w_t('Sign In', 'Iniciar Sesión') ?></button>
        </div>
    </div>

    <!-- Full-Viewport 2-Pane Messaging App -->
    <div class="v-msg-app" id="fmMsgApp" data-mobile-pane="list" hidden>
        <aside class="v-msg-sidebar" aria-label="Conversations">
            <div class="v-msg-sidebar-head">
                <div>
                    <h2 class="v-msg-sidebar-title"><?= w_t('Messages', 'Mensajes') ?></h2>
                    <span class="v-msg-sidebar-sub" id="fmSubLabel">Woodson Chapel</span>
                </div>
                <button type="button" class="v-msg-action-icon" id="fmNewChatToggleBtn" title="<?= w_t('New conversation', 'Nueva conversación') ?>" aria-label="<?= w_t('New conversation', 'Nueva conversación') ?>">&#9998;</button>
            </div>
            <div class="v-msg-filter-row">
                <button type="button" class="v-msg-filter-btn is-active" id="fmShowActiveBtn"><?= w_t('Active', 'Activos') ?></button>
                <button type="button" class="v-msg-filter-btn" id="fmShowArchivedBtn"><?= w_t('Archived', 'Archivados') ?> <span id="fmArchivedCount" hidden>(0)</span></button>
            </div>
            <div class="v-msg-new-bar" id="fmNewChatBar" hidden>
                <input type="text" id="fmRecipientInput" list="fmUsersDatalist" autocomplete="off" placeholder="<?= w_t('Search a name or @username...', 'Busque un nombre o @usuario...') ?>">
                <datalist id="fmUsersDatalist"></datalist>
                <div style="display:flex; gap:0.4rem; margin-top:0.45rem;">
                    <button type="button" class="btn btn-primary btn-sm" id="fmStartChatBtn" style="flex:1;"><?= w_t('Start Chat', 'Abrir Chat') ?></button>
                    <button type="button" class="btn btn-outline btn-sm" id="fmCancelNewBtn"><?= w_t('Cancel', 'Cancelar') ?></button>
                </div>
            </div>
            <div class="v-msg-thread-list" id="fmThreadList"></div>
        </aside>

        <section class="v-msg-chatpane" aria-label="Conversation">
            <header class="v-msg-chathead">
                <button type="button" class="v-msg-back-btn" id="fmBackBtn" aria-label="<?= w_t('All conversations', 'Todas las conversaciones') ?>">&larr;</button>
                <div class="v-msg-chathead-avatar" id="fmHeadAvatar">&#128172;</div>
                <div class="v-msg-chathead-info">
                    <strong id="fmHeadTitle"><?= w_t('Select a conversation', 'Seleccione una conversación') ?></strong>
                    <span id="fmHeadSub"><?= w_t('Choose a thread on the left or start a new chat.', 'Elija un chat a la izquierda o inicie uno nuevo.') ?></span>
                </div>
                <div style="display:flex; gap:0.35rem; flex-shrink:0;">
                    <button type="button" class="v-msg-action-icon" id="fmArchiveBtn" hidden title="<?= w_t('Archive conversation', 'Archivar conversación') ?>">&#128451;&#65039;</button>
                    <button type="button" class="v-msg-action-icon is-danger" id="fmDeleteBtn" hidden title="<?= w_t('Delete conversation', 'Eliminar conversación') ?>">&#128465;&#65039;</button>
                </div>
            </header>
            <div class="v-chat-messages" id="fmMessagesStream" aria-live="polite"></div>
            <div class="w-chat-typing" id="fmTypingBar" hidden></div>
            <form class="w-chat-composer" id="fmReplyForm" hidden>
                <input type="text" id="fmReplyInput" maxlength="1000" required autocomplete="off" placeholder="<?= w_t('Write a message...', 'Escriba un mensaje...') ?>">
                <button type="submit" class="v-chat-send-circle" id="fmSendBtn" aria-label="<?= w_t('Send', 'Enviar') ?>">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="22" y1="2" x2="11" y2="13"></line>
                        <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                    </svg>
                </button>
            </form>
        </section>
    </div>
</div>

<?php
woodson_render_footer('', $extraScripts, true);
