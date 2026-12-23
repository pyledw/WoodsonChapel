<?php
require_once __DIR__ . '/version.php';
require_once __DIR__ . '/i18n.php';
require_once __DIR__ . '/data.php';

function woodson_flag_svg(string $code): string {
    if ($code === 'es') {
        // Mexico flag (widely recognized for Spanish in Nashville/US)
        return '<svg viewBox="0 0 24 16" aria-hidden="true"><rect width="8" height="16" fill="#006847"/><rect x="8" width="8" height="16" fill="#ffffff"/><rect x="16" width="8" height="16" fill="#ce1126"/><circle cx="12" cy="8" r="2.2" fill="#8c6239"/></svg>';
    }
    // US flag
    return '<svg viewBox="0 0 24 16" aria-hidden="true"><rect width="24" height="16" fill="#ffffff"/><rect width="24" height="2" y="0" fill="#b22234"/><rect width="24" height="2" y="4" fill="#b22234"/><rect width="24" height="2" y="8" fill="#b22234"/><rect width="24" height="2" y="12" fill="#b22234"/><rect width="10" height="8" fill="#3c3b6e"/></svg>';
}

function woodson_render_header(string $activePage = 'home', string $pageTitle = '', string $metaDescription = '', string $basePath = '', string $extraHeadHtml = '', bool $appShell = false): void {
    global $WOODSON_SITE, $WOODSON_LANG;
    $isEs = ($WOODSON_LANG === 'es');
    $bp = $basePath;
    $siteName = $isEs ? 'Iglesia de Cristo Woodson Chapel' : $WOODSON_SITE['name'];
    $fullTitle = $pageTitle
        ? htmlspecialchars($pageTitle . ' — ' . $siteName, ENT_QUOTES, 'UTF-8')
        : htmlspecialchars($siteName . ' | Nashville, TN', ENT_QUOTES, 'UTF-8');
    $desc = $metaDescription ?: ($isEs
        ? 'Bienvenidos a la Iglesia de Cristo Woodson Chapel en 5800 Edmondson Pike, Nashville, TN. Acompáñenos los domingos a las 9:00 AM y 10:15 AM, y los miércoles a las 7:00 PM.'
        : 'Welcome to Woodson Chapel Church of Christ at 5800 Edmondson Pike in Nashville, TN. Join us Sundays at 9:00 AM & 10:15 AM and Wednesdays at 7:00 PM.');

    $navItems = [
        'home' => ['label' => w_t('Welcome', 'Inicio'), 'href' => $bp . 'index.php'],
        'visit' => ['label' => w_t('Visit', 'Visita'), 'href' => $bp . 'visit.php'],
        'classes' => ['label' => w_t('Classes', 'Clases'), 'href' => $bp . 'classes.php'],
        'study' => ['label' => w_t('Study Game', 'Juego Bíblico'), 'href' => $bp . 'study/'],
        'ministries' => ['label' => w_t('Ministries', 'Ministerios'), 'href' => $bp . 'ministries.php'],
        'community' => ['label' => w_t('Care', 'Ayuda'), 'href' => $bp . 'community.php'],
        'leadership' => ['label' => w_t('Leadership', 'Liderazgo'), 'href' => $bp . 'leadership.php'],
        'events' => ['label' => w_t('Events', 'Eventos'), 'href' => $bp . 'events.php'],
    ];
    ?>
<!DOCTYPE html>
<html lang="<?= $WOODSON_LANG ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= $fullTitle ?></title>
    <meta name="description" content="<?= htmlspecialchars($desc, ENT_QUOTES, 'UTF-8') ?>">
    <link rel="icon" href="<?= $bp ?>assets/img/favicon.ico">
    <link rel="icon" href="<?= $bp ?>assets/img/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= $bp ?>assets/img/favicon-32.png">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= $bp ?>assets/img/apple-touch-icon.png">
    <link rel="manifest" href="<?= $bp ?>manifest.webmanifest?v=<?= urlencode(WOODSON_VERSION) ?>">
    <meta name="theme-color" content="#243649">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Woodson Chapel">
    <script>
        (function () {
            try {
                var isStandalone = (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches)
                    || window.navigator.standalone === true;
                if (!isStandalone) return;
                var params = new URLSearchParams(window.location.search);
                var pwaParam = params.get('pwa');
                var path = window.location.pathname || '/';
                var isHome = (path === '/' || path === '/index.php');
                if (pwaParam === 'website') {
                    localStorage.setItem('woodson_pwa_last_app', 'website');
                    params.delete('pwa');
                    var cleanUrl = path + (params.toString() ? ('?' + params.toString()) : '') + window.location.hash;
                    if (window.history && window.history.replaceState) {
                        window.history.replaceState(null, '', cleanUrl);
                    }
                    return;
                }
                var navEntry = (window.performance && performance.getEntriesByType) ? performance.getEntriesByType('navigation')[0] : null;
                var isBackForward = !!(navEntry && navEntry.type === 'back_forward');
                if (isHome && !document.referrer && !isBackForward && localStorage.getItem('woodson_pwa_last_app') === 'study') {
                    window.location.replace('<?= $bp ?>study/');
                    return;
                }
                localStorage.setItem('woodson_pwa_last_app', 'website');
                if ('serviceWorker' in navigator) {
                    var dismissSvc = function () {
                        if (document.visibilityState && document.visibilityState !== 'visible') return;
                        navigator.serviceWorker.ready.then(function (reg) {
                            if (reg && reg.active) {
                                reg.active.postMessage({ type: 'DISMISS_NOTIFICATIONS', categories: ['service'] });
                            }
                            if (reg && typeof reg.getNotifications === 'function') {
                                reg.getNotifications({ tag: 'woodson-service-reminder' }).then(function (list) {
                                    list.forEach(function (n) { try { n.close(); } catch (e) {} });
                                }).catch(function () {});
                            }
                        }).catch(function () {});
                    };
                    dismissSvc();
                    document.addEventListener('visibilitychange', dismissSvc);
                }
            } catch (e) {}
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Libre+Baskerville:ital,wght@0,400;0,700;1,400&family=Lora:ital,wght@0,400;0,600;1,400&family=Newsreader:ital,opsz,wght@0,6..72,400;0,6..72,500;0,6..72,600;1,6..72,400&family=Playfair+Display:ital,wght@0,500;0,600;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Source+Sans+3:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $bp ?>assets/css/woodson.css?v=<?= urlencode(WOODSON_VERSION) ?>">
    <link rel="stylesheet" href="<?= $bp ?>assets/css/themes.css?v=<?= urlencode(WOODSON_VERSION) ?>">
    <?= $extraHeadHtml ?>
</head>
<body data-theme="limestone"<?= $appShell ? ' class="is-app-shell' . ($activePage === 'messages' ? ' is-fullmsg-page' : '') . '"' : '' ?>>
    <script>
        (function(){
            var valid = ['limestone','sanctuary','journal','modern-civic','hearth','vespers'];
            var q = new URLSearchParams(window.location.search).get('theme');
            var t = (q && valid.indexOf(q) !== -1) ? q : localStorage.getItem('woodson_theme');
            if (t && valid.indexOf(t) !== -1) { document.body.setAttribute('data-theme', t); }
            // Client-side Spanish auto-detection if no explicit preference is saved yet
            var hasCookie = document.cookie.indexOf('woodson_lang=') !== -1;
            var hasParam = new URLSearchParams(window.location.search).has('lang');
            if (!hasCookie && !hasParam && document.documentElement.lang === 'en') {
                var langs = navigator.languages || [navigator.language || ''];
                if (langs.length && String(langs[0]).toLowerCase().indexOf('es') === 0) {
                    var u = new URL(window.location.href);
                    u.searchParams.set('lang', 'es');
                    window.location.replace(u.toString());
                }
            }
        })();
    </script>
    <a class="skip-link" href="#main-content"><?= w_t('Skip to main content', 'Ir al contenido principal') ?></a>

    <?php if (!$appShell): ?>
    <div class="top-bar">
        <div class="container top-bar-inner">
            <div class="next-service-callout">
                <span class="pulse-dot" aria-hidden="true"></span>
                <span id="nextServiceText"><?= w_t('Sundays: Worship 9:00 AM · Bible Class 10:15 AM · Evening 5:00 PM', 'Domingos: Adoración 9:00 AM · Clase Bíblica 10:15 AM · Tarde 5:00 PM') ?></span>
            </div>
            <div class="top-bar-links">
                <a href="<?= htmlspecialchars($WOODSON_SITE['maps_url']) ?>" target="_blank" rel="noopener">5800 Edmondson Pike, Nashville</a>
                <span class="top-bar-sep" aria-hidden="true">|</span>
                <a href="<?= htmlspecialchars($WOODSON_SITE['phone_href']) ?>">(615) 833-8480</a>
                <span class="top-bar-sep" aria-hidden="true">|</span>
                <a href="<?= htmlspecialchars($WOODSON_SITE['give_url']) ?>" target="_blank" rel="noopener"><?= w_t('Give Online', 'Ofrendar') ?></a>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <header class="site-header<?= $appShell ? ' is-app-shell-header' : '' ?>">
        <div class="container header-inner">
            <a class="brand-logo" href="<?= $bp ?>index.php" aria-label="<?= htmlspecialchars($siteName) ?>">
                <img class="logo-color" src="<?= $bp ?>assets/img/logo-color.png?v=2" alt="<?= htmlspecialchars($siteName) ?>" width="186" height="38">
                <img class="logo-white" src="<?= $bp ?>assets/img/logo-white.png?v=2" alt="<?= htmlspecialchars($siteName) ?>" width="186" height="38">
            </a>

            <?php if ($appShell): ?>
                <div class="w-appshell-title">
                    <?= htmlspecialchars($pageTitle !== '' ? $pageTitle : $siteName) ?>
                </div>
            <?php else: ?>
            <nav class="primary-nav" aria-label="<?= w_t('Main navigation', 'Navegación principal') ?>">
                <?php foreach ($navItems as $key => $item): ?>
                    <a class="nav-link<?= $activePage === $key ? ' is-active' : '' ?>" href="<?= $item['href'] ?>"<?= $activePage === $key ? ' aria-current="page"' : '' ?>>
                        <?= htmlspecialchars($item['label']) ?>
                    </a>
                <?php endforeach; ?>
            </nav>
            <?php endif; ?>

            <div class="header-actions">
                <?php if (!$appShell): ?>
                <div class="lang-switch" role="group" aria-label="<?= w_t('Language', 'Idioma') ?>">
                    <a class="lang-btn<?= !$isEs ? ' is-active' : '' ?>" href="<?= htmlspecialchars(w_lang_url('en')) ?>" hreflang="en" title="English">
                        <?= woodson_flag_svg('en') ?><span>EN</span>
                    </a>
                    <a class="lang-btn<?= $isEs ? ' is-active' : '' ?>" href="<?= htmlspecialchars(w_lang_url('es')) ?>" hreflang="es" title="Español">
                        <?= woodson_flag_svg('es') ?><span>ES</span>
                    </a>
                </div>
                <a class="btn btn-outline btn-sm hide-tablet" href="<?= htmlspecialchars($WOODSON_SITE['youtube_url']) ?>" target="_blank" rel="noopener">
                    <?= w_t('Watch', 'Ver') ?>
                </a>
                <a class="btn btn-primary btn-sm btn-visit-top" href="<?= $bp ?>visit.php">
                    <?= w_t('Plan a Visit', 'Planee su Visita') ?>
                </a>
                <?php endif; ?>

                <!-- Global Header Messages Button (visible whenever signed in) -->
                <button type="button" class="w-hdr-msg-btn" id="wHeaderMsgBtn" hidden title="<?= w_t('Messages', 'Mensajes') ?>" aria-label="<?= w_t('Open messages', 'Abrir mensajes') ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                    </svg>
                    <span class="w-hdr-unread-dot" id="wHeaderMsgBadge" hidden>0</span>
                </button>

                <!-- Global Header Sign In / Account Chip -->
                <div class="w-hdr-auth" id="wHeaderAuthWrap">
                    <button type="button" class="w-hdr-signin-btn" id="wHeaderSignInBtn" title="<?= w_t('Sign In', 'Iniciar Sesión') ?>">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                        <span class="w-hdr-signin-lbl"><?= w_t('Sign In', 'Entrar') ?></span>
                    </button>

                    <button type="button" class="w-hdr-user-chip" id="wHeaderAccountBtn" hidden aria-expanded="false" aria-controls="wHeaderAccountMenu">
                        <span class="w-hdr-avatar" id="wHeaderAvatar">?</span>
                        <span class="w-hdr-uname" id="wHeaderUserName">Account</span>
                    </button>

                    <div class="w-account-popover" id="wHeaderAccountMenu" hidden>
                        <div class="w-account-popover-head">
                            <strong id="wMenuFullName">Member</strong>
                            <span id="wMenuHandle">@username</span>
                            <span class="w-account-role-pill" id="wMenuRoleBadge">Member</span>
                        </div>
                        <div class="w-account-popover-links">
                            <button type="button" class="w-account-menu-item" id="wMenuProfileBtn">
                                <span>&#9881;&#65039; <?= w_t('Profile & Notifications', 'Perfil y Notificaciones') ?></span>
                            </button>
                            <button type="button" class="w-account-menu-item" id="wMenuOpenChatBtn">
                                <span>&#128172; <?= w_t('Messages', 'Mensajes') ?></span>
                                <span class="w-menu-unread-pill" id="wMenuMsgBadge" hidden>0</span>
                            </button>
                            <a class="w-account-menu-item" id="wMenuVisitorsLink" href="<?= $bp ?>greeters.php" hidden>
                                <span id="wMenuVisitorsLabel">&#128075; <?= w_t('Greeter Portal', 'Portal de Recepción') ?></span>
                            </a>
                            <a class="w-account-menu-item" href="<?= $bp ?>study/">
                                <span>&#128214; <?= w_t('Bible Basics Study Game', 'Juego de Estudio Bíblico') ?></span>
                            </a>
                            <?php if ($appShell): ?>
                            <a class="w-account-menu-item" href="<?= $bp ?>index.php">
                                <span>&#127968; <?= w_t('Back to Woodson Website', 'Volver al Sitio Principal') ?></span>
                            </a>
                            <?php endif; ?>
                            <button type="button" class="w-account-menu-item" id="wMenuPushBtn" hidden>
                                <span>&#128276; <?= w_t('Enable Push Notifications', 'Activar Notificaciones') ?></span>
                            </button>
                            <button type="button" class="w-account-menu-item is-signout" id="wMenuSignOutBtn">
                                <span><?= w_t('Sign Out', 'Cerrar Sesión') ?></span>
                            </button>
                        </div>
                    </div>
                </div>

                <button type="button" class="menu-toggle" id="woodsonMenuBtn" aria-expanded="false" aria-controls="woodsonMobileDrawer" aria-label="<?= w_t('Menu', 'Menú') ?>">
                    <svg class="menu-icon-bars" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <line x1="3" y1="12" x2="21" y2="12"></line>
                        <line x1="3" y1="18" x2="21" y2="18"></line>
                    </svg>
                    <svg class="menu-icon-close" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>
        </div>

        <div class="mobile-drawer" id="woodsonMobileDrawer">
            <ul class="mobile-nav-list">
                <?php foreach ($navItems as $key => $item): ?>
                    <li>
                        <a class="<?= $activePage === $key ? 'is-active' : '' ?>" href="<?= $item['href'] ?>">
                            <?= htmlspecialchars($item['label']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="mobile-drawer-meta">
                <div class="w-mobile-auth-bar">
                    <button type="button" class="btn btn-outline btn-sm" id="wMobileSignInBtn" style="width:100%;">
                        <?= w_t('Sign In / Create Account', 'Iniciar Sesión / Crear Cuenta') ?>
                    </button>
                    <div class="w-mobile-signedin" id="wMobileSignedInRow" hidden>
                        <div class="w-mobile-user-info">
                            <span class="w-hdr-avatar" id="wMobileAvatar">?</span>
                            <div>
                                <strong id="wMobileUserName">Member</strong>
                                <small id="wMobileUserRole">Signed in</small>
                            </div>
                        </div>
                        <div style="display:flex; gap:0.45rem; flex-wrap:wrap; margin-top:0.55rem;">
                            <button type="button" class="btn btn-primary btn-sm" id="wMobileOpenChatBtn">
                                &#128172; <?= w_t('Messages', 'Mensajes') ?>
                                <span class="w-menu-unread-pill" id="wMobileMsgBadge" hidden style="margin-left:0.25rem;">0</span>
                            </button>
                            <button type="button" class="btn btn-outline btn-sm" id="wMobileProfileBtn">
                                &#9881;&#65039; <?= w_t('Profile & Alerts', 'Perfil y Alertas') ?>
                            </button>
                            <a class="btn btn-outline btn-sm" href="<?= $bp ?>greeters.php" id="wMobileGreeterLink" hidden>
                                &#128075; <?= w_t('Greeter Portal', 'Portal Recepción') ?>
                            </a>
                            <button type="button" class="btn btn-outline btn-sm" id="wMobileSignOutBtn">
                                <?= w_t('Sign Out', 'Salir') ?>
                            </button>
                        </div>
                    </div>
                </div>
                <div>
                    <strong><?= w_t('Gathering Times:', 'Horarios de Reunión:') ?></strong><br>
                    <?= w_t('Sunday Worship 9:00 AM · Bible Class 10:15 AM · Evening 5:00 PM', 'Domingo: Adoración 9:00 AM · Clase Bíblica 10:15 AM · Tarde 5:00 PM') ?><br>
                    <?= w_t('Wednesday Study 5:00 PM (Oct–May) & 7:00 PM', 'Miércoles: Estudio 5:00 PM (Oct–May) y 7:00 PM') ?>
                </div>
                <div>
                    <strong><?= w_t('Campus:', 'Dirección:') ?></strong> 5800 Edmondson Pike, Nashville, TN 37211
                </div>
                <div class="mobile-drawer-actions">
                    <a class="btn btn-primary btn-sm" href="<?= $bp ?>visit.php"><?= w_t('Plan a Visit', 'Planee su Visita') ?></a>
                    <a class="btn btn-outline btn-sm" href="<?= htmlspecialchars($WOODSON_SITE['maps_url']) ?>" target="_blank" rel="noopener"><?= w_t('Directions', 'Cómo llegar') ?></a>
                    <a class="btn btn-outline btn-sm" href="<?= htmlspecialchars($WOODSON_SITE['phone_href']) ?>"><?= w_t('Call Office', 'Llamar') ?></a>
                    <a class="btn btn-outline btn-sm" href="<?= htmlspecialchars($WOODSON_SITE['give_url']) ?>" target="_blank" rel="noopener"><?= w_t('Give Online', 'Ofrendar') ?></a>
                </div>
            </div>
        </div>
    </header>

    <main id="main-content">
    <?php
}

function woodson_render_footer(string $basePath = '', string $extraScriptsHtml = '', bool $appShell = false): void {
    global $WOODSON_SITE;
    $bp = $basePath;
    $googleClientId = trim((string)(getenv('GOOGLE_CLIENT_ID') ?: ''));
    ?>
    </main>

    <?php if (!$appShell): ?>
    <footer class="site-footer">
        <div class="container">
            <div class="footer-grid">
                <div>
                    <a class="footer-logo" href="<?= $bp ?>index.php">
                        <img src="<?= $bp ?>assets/img/logo-white.png?v=2" alt="Woodson Chapel Church of Christ" width="178" height="36">
                    </a>
                    <p style="color: rgba(255,255,255,0.78); font-size: 0.96rem; max-width: 36ch;">
                        <?= w_t(
                            'Followers of Jesus Christ in South Nashville committed to Scripture, warm fellowship, and serving our neighbors near and far.',
                            'Seguidores de Jesucristo en el sur de Nashville comprometidos con las Escrituras, la comunión sincera y el servicio a nuestros vecinos.'
                        ) ?>
                    </p>
                    <p style="font-size: 0.95rem; margin-top: 1rem;">
                        <a href="<?= htmlspecialchars($WOODSON_SITE['maps_url']) ?>" target="_blank" rel="noopener">
                            5800 Edmondson Pike, Nashville, TN 37211
                        </a><br>
                        <?= w_t('Office:', 'Oficina:') ?> <a href="<?= htmlspecialchars($WOODSON_SITE['phone_href']) ?>">(615) 833-8480</a><br>
                        <?= w_t('Email:', 'Correo:') ?> <a href="mailto:<?= htmlspecialchars($WOODSON_SITE['email']) ?>"><?= htmlspecialchars($WOODSON_SITE['email']) ?></a>
                    </p>
                </div>

                <div>
                    <h4><?= w_t('Service Times', 'Horarios de Servicio') ?></h4>
                    <ul class="footer-links">
                        <li><strong style="color:#fff;"><?= w_t('Sunday Morning:', 'Domingo Mañana:') ?></strong> 9:00 AM</li>
                        <li><strong style="color:#fff;"><?= w_t('Sunday Bible Class:', 'Clase Bíblica:') ?></strong> 10:15 AM</li>
                        <li><strong style="color:#fff;"><?= w_t('Sunday Evening:', 'Domingo Tarde:') ?></strong> 5:00 PM</li>
                        <li><strong style="color:#fff;"><?= w_t('Wed. Early Study:', 'Miérc. Temprano:') ?></strong> 5:00 PM <span style="opacity:0.7;">(<?= w_t('Oct–May', 'Oct–May') ?>)</span></li>
                        <li><strong style="color:#fff;"><?= w_t('Wed. Bible Study:', 'Miérc. Estudio:') ?></strong> 7:00 PM</li>
                        <li><strong style="color:#fff;"><?= w_t('Ladies Class:', 'Clase de Damas:') ?></strong> <?= w_t('Wed.', 'Miérc.') ?> 10:00 AM <span style="opacity:0.7;">(<?= w_t('Sept–Apr', 'Sept–Abr') ?>)</span></li>
                    </ul>
                </div>

                <div>
                    <h4><?= w_t('Explore', 'Explorar') ?></h4>
                    <ul class="footer-links">
                        <li><a href="<?= $bp ?>visit.php"><?= w_t('Who We Are & Purpose', 'Quiénes Somos y Propósito') ?></a></li>
                        <li><a href="<?= $bp ?>visit.php#plan-visit"><?= w_t('Plan Your First Visit', 'Planee su Primera Visita') ?></a></li>
                        <li><a href="<?= $bp ?>visitors.php"><?= w_t('Visitor Connection Card & Greeters', 'Tarjeta de Conexión para Visitantes') ?></a></li>
                        <li><a href="<?= $bp ?>classes.php"><?= w_t('Children, Youth & CAYAC', 'Niños, Jóvenes y Universitarios') ?></a></li>
                        <li><a href="<?= $bp ?>classes.php#adult-classes"><?= w_t('Adult Bible Classes', 'Clases Bíblicas para Adultos') ?></a></li>
                        <li><a href="<?= $bp ?>study/"><?= w_t('Bible Basics Study Game', 'Juego de Estudio Bíblico') ?></a></li>
                        <li><a href="<?= $bp ?>ministries.php"><?= w_t('Ministries & Fellowship', 'Ministerios y Comunión') ?></a></li>
                        <li><a href="<?= $bp ?>ministries.php#missions"><?= w_t('Global & Domestic Outreach', 'Misiones Locales y Globales') ?></a></li>
                        <li><a href="<?= $bp ?>leadership.php"><?= w_t('Shepherds, Ministers & Deacons', 'Ancianos, Ministros y Diáconos') ?></a></li>
                    </ul>
                </div>

                <div>
                    <h4><?= w_t('Connect & Care', 'Conexión y Ayuda') ?></h4>
                    <ul class="footer-links">
                        <li><a href="<?= $bp ?>community.php"><?= w_t('Community Portal & Food Pantry', 'Portal Comunitario y Despensa') ?></a></li>
                        <li><a href="<?= $bp ?>community.php#counseling"><?= w_t('Free Ministerial Counseling', 'Consejería Ministerial Gratuita') ?></a></li>
                        <li><a href="<?= htmlspecialchars($WOODSON_SITE['breeze_support_groups']) ?>" target="_blank" rel="noopener"><?= w_t('Monthly Support Groups', 'Grupos de Apoyo Mensuales') ?></a></li>
                        <li><a href="<?= $bp ?>events.php"><?= w_t('Events & Weekly Rhythms', 'Eventos y Reuniones') ?></a></li>
                        <li><a href="<?= $bp ?>study/"><?= w_t('Bible Basics Study Game', 'Juego de Estudio Bíblico') ?></a></li>
                        <li><a href="<?= htmlspecialchars($WOODSON_SITE['youtube_url']) ?>" target="_blank" rel="noopener"><?= w_t('YouTube & Livestream', 'YouTube y Transmisión en Vivo') ?></a></li>
                        <li><a href="<?= htmlspecialchars($WOODSON_SITE['give_url']) ?>" target="_blank" rel="noopener"><?= w_t('Give Online (PayPal)', 'Ofrendar en Línea (PayPal)') ?></a></li>
                    </ul>
                </div>
            </div>

            <div class="footer-bottom">
                <span>&copy; <?= date('Y') ?> <?= w_t('Woodson Chapel Church of Christ', 'Iglesia de Cristo Woodson Chapel') ?> · 5800 Edmondson Pike, Nashville, TN 37211</span>
                <span>
                    <?= w_t('Everyone is welcome — dress is casual, and we’d love to meet you this Sunday.', 'Todos son bienvenidos — vestimenta casual, y nos encantaría conocerle este domingo.') ?>
                    &nbsp;·&nbsp;
                    <button type="button" class="footer-theme-restore" id="woodsonRestoreThemes"><?= w_t('Layouts & Themes', 'Diseños y Temas') ?></button>
                    &nbsp;·&nbsp;
                    <span class="site-version" title="App version">App v<?= htmlspecialchars(WOODSON_VERSION) ?></span>
                    &nbsp;·&nbsp;
                    <span class="site-credit">Created by @PyleAdventures</span>
                </span>
            </div>
        </div>
    </footer>
    <?php endif; ?>

    <!-- Dismissible Floating Layout & Theme Switcher -->
    <aside class="theme-dock" id="woodsonThemeDock" aria-label="<?= w_t('Demo layout and theme switcher', 'Selector de diseño y tema') ?>">
        <div class="theme-popover" id="woodsonThemePopover" hidden>
            <div class="theme-popover-head">
                <span class="theme-popover-title"><?= w_t('Choose a Layout & Theme', 'Elija un Diseño y Tema') ?></span>
                <button type="button" class="theme-popover-close" id="woodsonThemeClose" aria-label="<?= w_t('Close layout picker', 'Cerrar selector') ?>">&times;</button>
            </div>
            <div class="theme-options" role="radiogroup" aria-label="<?= w_t('Site layouts', 'Diseños del sitio') ?>">
                <button type="button" class="theme-option" data-set-theme="limestone">
                    <span class="theme-swatch"><span style="background:#f8f5ef"></span><span style="background:#45607c"></span><span style="background:#b55435"></span></span>
                    <span>
                        <span class="theme-option-name"><?= w_t('1. Warm Limestone (Default)', '1. Piedra Caliza (Predeterminado)') ?></span>
                        <span class="theme-option-desc"><?= w_t('Asymmetric photo split · Parchment & slate blue', 'Portada asimétrica · Pergamino y azul pizarra') ?></span>
                    </span>
                </button>
                <button type="button" class="theme-option" data-set-theme="sanctuary">
                    <span class="theme-swatch"><span style="background:#153127"></span><span style="background:#faf8f3"></span><span style="background:#a87b32"></span></span>
                    <span>
                        <span class="theme-option-name"><?= w_t('2. Full-Bleed Sanctuary', '2. Santuario Panorámico') ?></span>
                        <span class="theme-option-desc"><?= w_t('Centered header · Full-width photo hero & forest gold', 'Encabezado centrado · Foto completa y verde bosque') ?></span>
                    </span>
                </button>
                <button type="button" class="theme-option" data-set-theme="journal">
                    <span class="theme-swatch"><span style="background:#fffdf9"></span><span style="background:#141414"></span><span style="background:#9c2f24"></span></span>
                    <span>
                        <span class="theme-option-name"><?= w_t('3. Nashville Gazette', '3. Gaceta de Nashville') ?></span>
                        <span class="theme-option-desc"><?= w_t('Broadsheet editorial · Double rules & Playfair serif', 'Estilo editorial · Líneas dobles y tipografía clásica') ?></span>
                    </span>
                </button>
                <button type="button" class="theme-option" data-set-theme="modern-civic">
                    <span class="theme-swatch"><span style="background:#ffffff"></span><span style="background:#234c78"></span><span style="background:#d95d39"></span></span>
                    <span>
                        <span class="theme-option-name"><?= w_t('4. Modern Civic', '4. Cívico Moderno') ?></span>
                        <span class="theme-option-desc"><?= w_t('Reversed bento hero · Bold sans & rounded pills', 'Portada invertida · Sans moderna y botones redondeados') ?></span>
                    </span>
                </button>
                <button type="button" class="theme-option" data-set-theme="hearth">
                    <span class="theme-swatch"><span style="background:#2b2118"></span><span style="background:#f4ece1"></span><span style="background:#b85d38"></span></span>
                    <span>
                        <span class="theme-option-name"><?= w_t('5. Southern Hearth', '5. Hogar del Sur') ?></span>
                        <span class="theme-option-desc"><?= w_t('Walnut header · Panoramic hero & warm linen', 'Encabezado nogal · Portada panorámica y lino cálido') ?></span>
                    </span>
                </button>
                <button type="button" class="theme-option" data-set-theme="vespers">
                    <span class="theme-swatch"><span style="background:#121a24"></span><span style="background:#1d2938"></span><span style="background:#d8a35d"></span></span>
                    <span>
                        <span class="theme-option-name"><?= w_t('6. Evening Vespers', '6. Vísperas Nocturnas') ?></span>
                        <span class="theme-option-desc"><?= w_t('Candlelit dark slate · Photo-left split & soft gold', 'Tema oscuro cálido · Foto a la izquierda y dorado') ?></span>
                    </span>
                </button>
            </div>
            <div class="theme-popover-foot">
                <span><?= w_t('Saved across all pages', 'Guardado en todas las páginas') ?></span>
                <button type="button" id="woodsonThemeDismissInside"><?= w_t('Hide switcher', 'Ocultar') ?></button>
            </div>
        </div>

        <div class="theme-fab-wrap">
            <button type="button" class="theme-fab-btn" id="woodsonThemeToggle" aria-expanded="false" aria-controls="woodsonThemePopover">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="3" width="7" height="7" rx="1"></rect>
                    <rect x="14" y="3" width="7" height="7" rx="1"></rect>
                    <rect x="3" y="14" width="7" height="7" rx="1"></rect>
                    <rect x="14" y="14" width="7" height="7" rx="1"></rect>
                </svg>
                <span><?= w_t('Layouts', 'Diseños') ?></span>
            </button>
            <button type="button" class="theme-fab-dismiss" id="woodsonThemeDismiss" title="<?= w_t('Dismiss layout switcher', 'Ocultar selector de diseños') ?>" aria-label="<?= w_t('Dismiss layout switcher', 'Ocultar selector de diseños') ?>">&times;</button>
        </div>
    </aside>

    <!-- Global Sign In / Create Account Modal (Available on Every Page) -->
    <div class="v-modal-backdrop" id="wGlobalAuthModal" hidden role="dialog" aria-modal="true" aria-labelledby="wGlobalAuthTitle">
        <div class="v-modal-card v-modal-sm">
            <div class="v-modal-head">
                <div>
                    <span class="eyebrow" style="margin-bottom:0.15rem;">Woodson Chapel Account</span>
                    <h2 id="wGlobalAuthTitle" style="font-size:1.38rem; margin:0;"><?= w_t('Sign In', 'Iniciar Sesión') ?></h2>
                </div>
                <button type="button" class="v-modal-close" id="wGlobalAuthCloseBtn" aria-label="<?= w_t('Close', 'Cerrar') ?>">&times;</button>
            </div>
            <div class="v-modal-body">
                <p style="font-size:0.89rem; color:var(--ink-soft); margin-bottom:0.85rem;">
                    <?= w_t(
                        'Sign in to message fellow members, receive church announcements, save Bible Basics progress, or access the Greeter Portal.',
                        'Inicie sesión para enviar mensajes, recibir anuncios, guardar su progreso en el Juego Bíblico o acceder al Portal de Recepción.'
                    ) ?>
                </p>

                <div class="v-auth-tabs" role="tablist">
                    <button type="button" class="v-auth-tab is-active" id="wAuthTabLogin" data-wamode="login"><?= w_t('Sign In', 'Iniciar Sesión') ?></button>
                    <button type="button" class="v-auth-tab" id="wAuthTabRegister" data-wamode="register"><?= w_t('Create Account', 'Crear Cuenta') ?></button>
                </div>

                <p class="v-form-error" id="wGlobalAuthError" hidden></p>

                <?php if ($googleClientId !== ''): ?>
                <div id="wGlobalGoogleWrap" data-client-id="<?= htmlspecialchars($googleClientId, ENT_QUOTES, 'UTF-8') ?>" style="display:flex; justify-content:center; margin:0.7rem 0;"></div>
                <div style="text-align:center; font-size:0.79rem; color:var(--ink-faint); margin-bottom:0.7rem;">— <?= w_t('or use username & password', 'o use usuario y contraseña') ?> —</div>
                <?php endif; ?>

                <form id="wGlobalAuthForm" autocomplete="on">
                    <div class="form-field" style="margin-bottom:0.75rem;">
                        <label for="wGlobalUsername" id="wGlobalUsernameLbl"><?= w_t('Email or Username', 'Correo o Usuario') ?></label>
                        <input type="text" id="wGlobalUsername" required minlength="3" maxlength="60" placeholder="e.g., sarahm or you@email.com" autocomplete="username">
                    </div>
                    <div class="form-field" id="wGlobalEmailWrap" hidden style="margin-bottom:0.75rem;">
                        <label for="wGlobalEmail"><?= w_t('Email Address', 'Correo Electrónico') ?></label>
                        <input type="email" id="wGlobalEmail" maxlength="80" placeholder="you@email.com" autocomplete="email">
                    </div>
                    <div class="form-field" id="wGlobalDisplayWrap" hidden style="margin-bottom:0.75rem;">
                        <label for="wGlobalDisplayName"><?= w_t('Your Display Name', 'Su Nombre Completo') ?></label>
                        <input type="text" id="wGlobalDisplayName" maxlength="40" placeholder="e.g., Sarah Miller" autocomplete="name">
                    </div>
                    <div class="form-field" style="margin-bottom:0.95rem;">
                        <label for="wGlobalPassword"><?= w_t('Password', 'Contraseña') ?></label>
                        <input type="password" id="wGlobalPassword" required minlength="8" maxlength="128" placeholder="<?= w_t('At least 8 characters', 'Mínimo 8 caracteres') ?>" autocomplete="current-password">
                    </div>
                    <button type="submit" class="btn btn-primary" id="wGlobalAuthSubmitBtn" style="width:100%;">
                        <?= w_t('Sign In', 'Iniciar Sesión') ?>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Global Profile & Notification Preferences Modal (Available on Every Page) -->
    <div class="v-modal-backdrop" id="wProfileModal" hidden role="dialog" aria-modal="true" aria-labelledby="wProfileModalTitle">
        <div class="v-modal-card v-modal-md">
            <div class="v-modal-head">
                <div>
                    <span class="eyebrow" style="margin-bottom:0.15rem;"><?= w_t('Account Settings', 'Configuración de Cuenta') ?></span>
                    <h2 id="wProfileModalTitle" style="font-size:1.38rem; margin:0;"><?= w_t('Profile & Push Notifications', 'Perfil y Notificaciones') ?></h2>
                </div>
                <button type="button" class="v-modal-close" id="wProfileModalCloseBtn" aria-label="<?= w_t('Close', 'Cerrar') ?>">&times;</button>
            </div>
            <form id="wProfileForm" class="v-modal-body">
                <div class="form-field" style="margin-bottom:1rem;">
                    <label for="wProfDisplayName"><?= w_t('Display Name (shown in chat, notes & leaderboard)', 'Nombre Visible (en chat, notas y tabla)') ?></label>
                    <input type="text" id="wProfDisplayName" maxlength="40" required placeholder="<?= w_t('Your name', 'Su nombre') ?>">
                </div>

                <div class="w-prof-section-label"><?= w_t('Which Notifications Should Push to You?', '¿Qué Notificaciones Desea Recibir?') ?></div>
                <div class="w-prof-checks">
                    <label class="w-prof-check">
                        <input type="checkbox" id="wProfNotifDaily" checked>
                        <span><?= w_t('Daily Bible Study reminder', 'Recordatorio diario de Estudio Bíblico') ?></span>
                    </label>
                    <div class="w-prof-time-row">
                        <label for="wProfNotifTime"><?= w_t('Daily Study Time', 'Hora de Estudio Diario') ?></label>
                        <input type="time" id="wProfNotifTime" value="19:00">
                    </div>
                    <label class="w-prof-check">
                        <input type="checkbox" id="wProfNotifService" checked>
                        <span><?= w_t('Service reminders (45 min before Sun 9am, Sun 5pm & Wed 7pm)', 'Recordatorios de servicios (45 min antes)') ?></span>
                    </label>
                    <label class="w-prof-check">
                        <input type="checkbox" id="wProfNotifEvents" checked>
                        <span><?= w_t('Church event & group announcements', 'Eventos y anuncios de la iglesia') ?></span>
                    </label>
                    <label class="w-prof-check">
                        <input type="checkbox" id="wProfNotifMessages" checked>
                        <span><?= w_t('Direct messages & chat replies', 'Mensajes directos y respuestas de chat') ?></span>
                    </label>
                </div>

                <!-- Greeter-Only Preferences (only rendered/shown when signed in as a Greeter or Admin) -->
                <div class="w-prof-group" id="wProfGreeterGroup" hidden>
                    <div class="w-prof-section-label">&#128075; <?= w_t('Greeter Notifications', 'Notificaciones de Recepción') ?></div>
                    <div class="w-prof-checks">
                        <label class="w-prof-check">
                            <input type="checkbox" id="wProfNotifVisitorCards" checked>
                            <span><?= w_t('New Visitor Connection Cards (instant alert)', 'Nuevas Tarjetas de Visitante (alerta inmediata)') ?></span>
                        </label>
                        <label class="w-prof-check">
                            <input type="checkbox" id="wProfNotifGreeterChat" checked>
                            <span><?= w_t('Greeters Team Chat messages', 'Mensajes del Chat de Recepción') ?></span>
                        </label>
                    </div>
                </div>

                <div class="w-prof-group">
                    <div class="w-prof-section-label"><?= w_t('Delivery Behavior', 'Comportamiento de Entrega') ?></div>
                    <div class="w-prof-checks">
                        <label class="w-prof-check">
                            <input type="checkbox" id="wProfNotifWhenOpen">
                            <span><?= w_t('Send push notifications even when the app is open', 'Enviar notificaciones incluso cuando la app esté abierta') ?></span>
                        </label>
                    </div>
                </div>

                <p class="w-prof-status" id="wProfileStatus" hidden></p>

                <div class="v-modal-foot" style="justify-content:space-between; flex-wrap:wrap;">
                    <button type="button" class="btn btn-outline btn-sm" id="wProfEnablePushBtn" hidden>&#128276; <?= w_t('Enable Push on This Device', 'Activar Push en Este Dispositivo') ?></button>
                    <div style="display:flex; gap:0.55rem; margin-left:auto;">
                        <button type="button" class="btn btn-outline" id="wProfileCancelBtn"><?= w_t('Cancel', 'Cancelar') ?></button>
                        <button type="submit" class="btn btn-primary" id="wProfileSaveBtn"><?= w_t('Save Changes', 'Guardar Cambios') ?></button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Global Floating Messaging App Dock (Visible Anywhere on the Site When Signed In) -->
    <aside class="w-chat-dock" id="woodsonGlobalChatDock" hidden aria-label="<?= w_t('Woodson Chapel Messaging', 'Mensajería Woodson Chapel') ?>">
        <!-- Live New Message / Connection Card Arrival Preview Bubble -->
        <div class="w-chat-toast-preview" id="wChatLivePreview" hidden>
            <button type="button" class="w-chat-toast-body" id="wChatLivePreviewOpen">
                <strong id="wChatPreviewTitle">New Message</strong>
                <span id="wChatPreviewText">Tap to reply</span>
            </button>
            <button type="button" class="w-chat-toast-close" id="wChatLivePreviewClose" aria-label="<?= w_t('Dismiss preview', 'Cerrar aviso') ?>">&times;</button>
        </div>

        <!-- Expanded Messaging App Window -->
        <div class="w-chat-window" id="wChatWindow" hidden data-wchat-pane="list">
            <!-- Window Top Header -->
            <div class="w-chat-win-head">
                <button type="button" class="w-chat-win-back" id="wChatBackToListBtn" hidden aria-label="<?= w_t('All conversations', 'Todas las conversaciones') ?>">
                    &larr;
                    <span class="w-chat-back-unread" id="wChatOtherUnreadBadge" hidden>0</span>
                </button>
                <div class="w-chat-win-avatar" id="wChatHeadAvatar">&#128172;</div>
                <div class="w-chat-win-title-wrap">
                    <strong id="wChatHeadTitle"><?= w_t('Messages', 'Mensajes') ?></strong>
                    <span id="wChatHeadSub"><?= w_t('Woodson Chapel Community', 'Comunidad Woodson Chapel') ?></span>
                </div>
                <div class="w-chat-win-actions">
                    <button type="button" class="w-chat-win-iconbtn" id="wChatArchiveThreadBtn" hidden title="<?= w_t('Archive conversation', 'Archivar conversación') ?>" aria-label="<?= w_t('Archive conversation', 'Archivar conversación') ?>">&#128451;&#65039;</button>
                    <button type="button" class="w-chat-win-iconbtn" id="wChatDeleteThreadBtn" hidden title="<?= w_t('Delete conversation', 'Eliminar conversación') ?>" aria-label="<?= w_t('Delete conversation', 'Eliminar conversación') ?>">&#128465;&#65039;</button>
                    <button type="button" class="w-chat-win-iconbtn" id="wChatExpandFullBtn" title="<?= w_t('Open full-screen messages', 'Abrir mensajes en pantalla completa') ?>" aria-label="<?= w_t('Open full-screen messages', 'Abrir mensajes en pantalla completa') ?>">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="15 3 21 3 21 9"></polyline>
                            <polyline points="9 21 3 21 3 15"></polyline>
                            <line x1="21" y1="3" x2="14" y2="10"></line>
                            <line x1="3" y1="21" x2="10" y2="14"></line>
                        </svg>
                    </button>
                    <button type="button" class="w-chat-win-iconbtn" id="wChatNewComposeToggle" title="<?= w_t('New conversation', 'Nueva conversación') ?>" aria-label="<?= w_t('New conversation', 'Nueva conversación') ?>">+</button>
                    <button type="button" class="w-chat-win-iconbtn" id="wChatMinimizeBtn" title="<?= w_t('Minimize', 'Minimizar') ?>" aria-label="<?= w_t('Minimize messages', 'Minimizar mensajes') ?>">&times;</button>
                </div>
            </div>

            <!-- Pane 1: Conversations List + New Chat Picker -->
            <div class="w-chat-pane-list" id="wChatPaneList">
                <div class="v-msg-filter-row">
                    <button type="button" class="v-msg-filter-btn is-active" id="wChatShowActiveBtn"><?= w_t('Active', 'Activos') ?></button>
                    <button type="button" class="v-msg-filter-btn" id="wChatShowArchivedBtn"><?= w_t('Archived', 'Archivados') ?> <span id="wChatArchivedCount" hidden>(0)</span></button>
                </div>
                <form class="w-chat-new-form" id="wChatNewForm" hidden>
                    <input type="text" id="wChatRecipientInput" list="wChatUsersDatalist" autocomplete="off" placeholder="<?= w_t('To: search a name or @username...', 'Para: busque un nombre o @usuario...') ?>">
                    <datalist id="wChatUsersDatalist"></datalist>
                    <div class="w-chat-new-btns">
                        <button type="submit" class="btn btn-primary btn-sm" style="flex:1;"><?= w_t('Start Chat', 'Abrir Chat') ?></button>
                        <button type="button" class="btn btn-outline btn-sm" id="wChatNewCancelBtn"><?= w_t('Cancel', 'Cancelar') ?></button>
                    </div>
                </form>
                <div class="w-chat-threads" id="wChatThreadList"></div>
            </div>

            <!-- Pane 2: Active Chat Bubble Stream + Composer -->
            <div class="w-chat-pane-thread" id="wChatPaneThread" hidden>
                <div class="w-chat-bubbles" id="wChatBubbles" aria-live="polite"></div>
                <div class="w-chat-typing" id="wChatTypingBar" hidden></div>
                <form class="w-chat-composer" id="wChatReplyForm">
                    <input type="text" id="wChatReplyInput" maxlength="1000" required autocomplete="off" placeholder="<?= w_t('Write a message...', 'Escriba un mensaje...') ?>">
                    <button type="submit" class="v-chat-send-circle" id="wChatSendBtn" aria-label="<?= w_t('Send', 'Enviar') ?>">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="22" y1="2" x2="11" y2="13"></line>
                            <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                        </svg>
                    </button>
                </form>
            </div>
        </div>

        <!-- Floating Messages FAB Pill -->
        <button type="button" class="w-chat-fab" id="wChatFabBtn" aria-expanded="false" aria-controls="wChatWindow">
            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
            </svg>
            <span class="w-chat-fab-label"><?= w_t('Messages', 'Mensajes') ?></span>
            <span class="w-chat-fab-badge" id="wChatFabBadge" hidden>0</span>
        </button>
    </aside>

    <script src="<?= $bp ?>assets/js/woodson.js?v=<?= urlencode(WOODSON_VERSION) ?>"></script>
    <script src="<?= $bp ?>assets/js/chat-core.js?v=<?= urlencode(WOODSON_VERSION) ?>"></script>
    <script src="<?= $bp ?>assets/js/site-auth-chat.js?v=<?= urlencode(WOODSON_VERSION) ?>" data-base-path="<?= htmlspecialchars($bp, ENT_QUOTES, 'UTF-8') ?>"></script>
    <script src="<?= $bp ?>assets/js/pwa-install.js?v=<?= urlencode(WOODSON_VERSION) ?>" defer></script>
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('<?= $bp ?>sw.js').catch(function () {});
            });
        }
    </script>
    <?= $extraScriptsHtml ?>
</body>
</html>
    <?php
}
