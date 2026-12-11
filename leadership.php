<?php
require_once __DIR__ . '/partials/layout.php';

woodson_render_header(
    'leadership',
    w_t('Leadership', 'Liderazgo'),
    w_t(
        'Meet the shepherds, ministers, staff, and deacons who serve Woodson Chapel Church of Christ.',
        'Conozca a los ancianos, ministros, personal y diáconos que sirven en la Iglesia de Cristo Woodson Chapel.'
    )
);
?>

<section class="page-masthead">
    <div class="container masthead-grid">
        <div>
            <span class="eyebrow"><?= w_t('Shepherds · Ministers · Staff · Deacons', 'Ancianos · Ministros · Personal · Diáconos') ?></span>
            <h1 class="page-title"><?= w_t('The people who’ll learn your name.', 'Las personas que aprenderán su nombre.') ?></h1>
            <p class="page-subtitle">
                <?= w_t(
                    'Our elders, ministers, staff, and deacons are neighbors, parents, grandparents, teachers, and longtime members. Most have called Woodson home for decades, and every one of them would be glad to hear from you.',
                    'Nuestros ancianos, ministros, personal y diáconos son vecinos, padres, abuelos y miembros de muchos años. A cada uno de ellos le encantará conocerle y escucharle.'
                ) ?>
            </p>
        </div>
        <div class="masthead-aside">
            <span class="eyebrow eyebrow-slate" style="margin-bottom:0.3rem;"><?= w_t('Jump to', 'Ir a') ?></span>
            <ul class="footer-links" style="font-size:0.96rem;">
                <li><a href="#shepherds"><?= w_t('Shepherds', 'Ancianos') ?> (<?= count($WOODSON_SHEPHERDS) ?>)</a></li>
                <li><a href="#ministers"><?= w_t('Ministry Team', 'Equipo Ministerial') ?> (<?= count($WOODSON_MINISTERS) ?>)</a></li>
                <li><a href="#staff"><?= w_t('Staff', 'Personal') ?> (<?= count($WOODSON_STAFF) ?>)</a></li>
                <li><a href="#deacons"><?= w_t('Deacons', 'Diáconos') ?> (<?= count($WOODSON_DEACONS) ?>)</a></li>
            </ul>
        </div>
    </div>
</section>

<section class="section" id="shepherds">
    <div class="container">
        <div class="section-header">
            <div class="section-header-copy">
                <span class="eyebrow"><?= w_t('Elders', 'Ancianos') ?></span>
                <h2 class="section-title"><?= w_t('Our Shepherds', 'Nuestros Ancianos') ?></h2>
            </div>
        </div>
        <div class="grid-2">
            <?php foreach ($WOODSON_SHEPHERDS as $p): ?>
                <article class="leader-card">
                    <div class="leader-photo">
                        <img src="<?= htmlspecialchars($p['photo']) ?>" alt="<?= htmlspecialchars($p['name']) ?>" loading="lazy">
                    </div>
                    <div class="leader-info">
                        <span class="leader-role"><?= htmlspecialchars($p['since']) ?></span>
                        <h3 style="font-size:1.45rem;"><?= htmlspecialchars($p['name']) ?></h3>
                        <p class="leader-bio"><?= htmlspecialchars($p['bio']) ?></p>
                        <a style="margin-top:auto; font-weight:600;" href="mailto:<?= htmlspecialchars($p['email']) ?>"><?= w_t('Email', 'Escribir a') ?> <?= htmlspecialchars(strtok($p['name'], ' ')) ?> &rarr;</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section-alt" id="ministers">
    <div class="container">
        <div class="section-header">
            <div class="section-header-copy">
                <span class="eyebrow"><?= w_t('Ministry Team', 'Equipo Ministerial') ?></span>
                <h2 class="section-title"><?= w_t('Our Ministers', 'Nuestros Ministros') ?></h2>
            </div>
        </div>
        <div class="grid-2">
            <?php foreach ($WOODSON_MINISTERS as $p): ?>
                <article class="leader-card">
                    <div class="leader-photo">
                        <img src="<?= htmlspecialchars($p['photo']) ?>" alt="<?= htmlspecialchars($p['name']) ?>" loading="lazy">
                    </div>
                    <div class="leader-info">
                        <span class="leader-role"><?= htmlspecialchars($p['role']) ?></span>
                        <h3 style="font-size:1.45rem;"><?= htmlspecialchars($p['name']) ?></h3>
                        <p class="leader-bio"><?= htmlspecialchars($p['bio']) ?></p>
                        <div style="margin-top:auto; display:flex; flex-wrap:wrap; gap:1rem; font-weight:600;">
                            <a href="mailto:<?= htmlspecialchars($p['email']) ?>"><?= w_t('Email', 'Escribir a') ?> <?= htmlspecialchars(strtok($p['name'], ' ')) ?> &rarr;</a>
                            <?php if (!empty($p['phone'])): ?>
                                <a href="tel:<?= preg_replace('/\D/', '', $p['phone']) ?>"><?= htmlspecialchars($p['phone']) ?></a>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section" id="staff">
    <div class="container">
        <div class="section-header">
            <div class="section-header-copy">
                <span class="eyebrow"><?= w_t('Office & Facilities', 'Oficina e Instalaciones') ?></span>
                <h2 class="section-title"><?= w_t('Our Staff', 'Nuestro Personal') ?></h2>
            </div>
        </div>
        <div class="grid-3">
            <?php foreach ($WOODSON_STAFF as $p): ?>
                <article class="deacon-card">
                    <div class="deacon-photo">
                        <img src="<?= htmlspecialchars($p['photo']) ?>" alt="<?= htmlspecialchars($p['name']) ?>" loading="lazy">
                    </div>
                    <div class="deacon-body">
                        <span class="leader-role"><?= htmlspecialchars($p['role']) ?></span>
                        <div class="deacon-name"><?= htmlspecialchars($p['name']) ?></div>
                        <p class="deacon-ministry"><?= htmlspecialchars($p['bio']) ?></p>
                        <?php if (!empty($p['email'])): ?>
                            <a style="margin-top:auto; font-weight:600; font-size:0.94rem;" href="mailto:<?= htmlspecialchars($p['email']) ?>"><?= htmlspecialchars($p['email']) ?></a>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section-alt" id="deacons" data-filter-root>
    <div class="container">
        <div class="section-header">
            <div class="section-header-copy">
                <span class="eyebrow"><?= w_t('Servant Leaders', 'Líderes de Servicio') ?></span>
                <h2 class="section-title"><?= w_t('Our Deacons', 'Nuestros Diáconos') ?></h2>
                <p class="section-lead"><?= w_t('Want to help with a specific ministry? Find the deacon who leads it and send a quick email.', '¿Desea colaborar en un ministerio? Encuentre al diácono encargado y envíele un correo.') ?></p>
            </div>
        </div>

        <div class="filter-bar">
            <div class="stage-tabs" style="margin:0;">
                <button type="button" class="stage-tab is-active" data-filter-btn="all"><?= w_t('All', 'Todos') ?></button>
                <button type="button" class="stage-tab" data-filter-btn="outreach"><?= w_t('Outreach & Missions', 'Alcance y Misiones') ?></button>
                <button type="button" class="stage-tab" data-filter-btn="family"><?= w_t('Families & Fellowship', 'Familias y Comunión') ?></button>
                <button type="button" class="stage-tab" data-filter-btn="operations"><?= w_t('Worship & Operations', 'Adoración y Operaciones') ?></button>
            </div>
            <input type="search" class="search-input" data-filter-search placeholder="<?= w_t('Search name or ministry…', 'Buscar nombre o ministerio…') ?>" aria-label="<?= w_t('Search deacons', 'Buscar diáconos') ?>">
        </div>
        <p data-filter-count style="font-size:0.9rem; color:var(--ink-faint); margin-top:-0.75rem;"><?= w_t('Showing', 'Mostrando') ?> <?= count($WOODSON_DEACONS) ?> <?= w_t('of', 'de') ?> <?= count($WOODSON_DEACONS) ?></p>

        <div class="grid-4">
            <?php foreach ($WOODSON_DEACONS as $d): ?>
                <article class="deacon-card" data-filter-item data-category="<?= htmlspecialchars($d['cat']) ?>">
                    <div class="deacon-photo">
                        <img src="<?= htmlspecialchars($d['photo']) ?>" alt="<?= htmlspecialchars($d['name']) ?>" loading="lazy">
                    </div>
                    <div class="deacon-body">
                        <div class="deacon-name"><?= htmlspecialchars($d['name']) ?></div>
                        <p class="deacon-ministry"><?= htmlspecialchars($d['ministry']) ?></p>
                        <a style="margin-top:auto; font-weight:600; font-size:0.92rem;" href="<?= htmlspecialchars($d['email']) ?>"><?= w_t('Send an email &rarr;', 'Enviar correo &rarr;') ?></a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php
woodson_render_footer();
