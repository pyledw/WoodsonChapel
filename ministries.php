<?php
require_once __DIR__ . '/partials/layout.php';

woodson_render_header(
    'ministries',
    w_t('Ministries & Missions', 'Ministerios y Misiones'),
    w_t(
        'Prime Timers, Women’s Ministry, Woodson Widowed Warriors, congregational life, member outreach, and the domestic and global mission works Woodson Chapel supports.',
        'Prime Timers, Ministerio de Damas, Woodson Widowed Warriors, vida congregacional, alcance comunitario y las obras misioneras que apoya Woodson Chapel.'
    )
);

$regionLabels = [
    'domestic' => w_t('United States', 'Estados Unidos'),
    'americas' => w_t('Central & South America', 'Centro y Sudamérica'),
    'africa_asia' => w_t('Africa & Asia', 'África y Asia'),
];
?>

<section class="page-masthead">
    <div class="container masthead-grid">
        <div>
            <span class="eyebrow"><?= w_t('Fellowship · Service · Missions', 'Comunión · Servicio · Misiones') ?></span>
            <h1 class="page-title"><?= w_t('Find your people, then go serve with them.', 'Encuentre su comunidad y sirva junto a ella.') ?></h1>
            <p class="page-subtitle">
                <?= w_t(
                    'From sewing blankets for Healing Hands to hosting neighbors through Room in the Inn to supporting preachers in Zambia and Kenya, there’s a place for every member to plug in.',
                    'Desde coser cobijas para Healing Hands y hospedar vecinos en Room in the Inn hasta apoyar predicadores en Zambia y Kenia, hay un lugar para cada miembro.'
                ) ?>
            </p>
        </div>
        <div class="masthead-aside">
            <span class="eyebrow eyebrow-slate" style="margin-bottom:0.3rem;"><?= w_t('Jump to', 'Ir a') ?></span>
            <ul class="footer-links" style="font-size:0.96rem;">
                <li><a href="#fellowship"><?= w_t('Fellowship groups', 'Grupos de comunión') ?></a></li>
                <li><a href="#congregational"><?= w_t('Congregational life', 'Vida congregacional') ?></a></li>
                <li><a href="#outreach"><?= w_t('Member outreach', 'Alcance de miembros') ?></a></li>
                <li><a href="#missions"><?= w_t('Global & domestic missions', 'Misiones locales y globales') ?></a></li>
            </ul>
        </div>
    </div>
</section>

<section class="section" id="fellowship">
    <div class="container">
        <div class="section-header">
            <div class="section-header-copy">
                <span class="eyebrow"><?= w_t('Fellowship Groups', 'Grupos de Comunión') ?></span>
                <h2 class="section-title"><?= w_t('Groups for every season of life', 'Grupos para cada etapa de la vida') ?></h2>
            </div>
        </div>

        <div class="grid-3">
            <article class="card">
                <div class="card-media">
                    <img src="https://images.squarespace-cdn.com/content/v1/5dae04b9a24bbc53594ba819/14839923-fd2a-4206-9a1c-cb6d96470db9/Prime+Timers+Logo_light.jpg?format=750w" alt="Prime Timers" loading="lazy">
                </div>
                <div class="card-body">
                    <span class="meta-tag" style="align-self:flex-start; margin-bottom:0.65rem;"><?= w_t('Ages 50 and up', 'Mayores de 50 años') ?></span>
                    <h3 class="card-title">Prime Timers</h3>
                    <p style="font-size:0.95rem; color:var(--ink-soft);">
                        <?= w_t(
                            'Formerly the 50’s Plus group, because after 50 you’re in the prime time of life. Alongside fun trips to the Hermitage, Lookout Mountain, and the Ark Encounter, the focus is outreach, service, and edification: seminar trips, packing at Disaster Relief & Healing Hands, fundraising for water wells in India, caroling, and sewing quilts.',
                            'Antes llamado 50’s Plus, porque a partir de los 50 comienza la mejor etapa. Además de paseos, su enfoque es el servicio y la edificación: viajes de seminarios, empaque en Disaster Relief y Healing Hands, cenas para pozos de agua en India, villancicos y costura de colchas.'
                        ) ?>
                    </p>
                    <p style="font-size:0.95rem; color:var(--ink-soft);">
                        <?= w_t(
                            '<strong>Dashboard Drivers</strong> receive two member names each quarter to pray for, write to, sit with, and invite to events.',
                            'Los <strong>Dashboard Drivers</strong> reciben dos nombres de miembros cada trimestre para orar por ellos, escribirles y acompañarles.'
                        ) ?>
                    </p>
                    <div class="card-footer">
                        <a href="<?= htmlspecialchars($WOODSON_SITE['breeze_dashboard_drivers']) ?>" target="_blank" rel="noopener"><?= w_t('Become a Dashboard Driver &rarr;', 'Ser Dashboard Driver &rarr;') ?></a>
                        <a href="mailto:billalderson@gmail.com?subject=Prime%20Timers%20Inquiry">Bill &amp; Rachel Alderson</a>
                        <a href="mailto:Tommy.Eubanks@nashville.gov?subject=Prime%20Timers%20Inquiry">Tommy &amp; Sherie Eubanks</a>
                    </div>
                </div>
            </article>

            <article class="card">
                <div class="card-media">
                    <img src="https://images.squarespace-cdn.com/content/v1/5dae04b9a24bbc53594ba819/1580161387982-36EH171LT9M72NLMYKOJ/dorcas+ministry.jpg?format=750w" alt="Dorcas Sewing Ministry" loading="lazy">
                </div>
                <div class="card-body">
                    <span class="meta-tag meta-tag-clay" style="align-self:flex-start; margin-bottom:0.65rem;"><?= w_t('Women 18 to 108', 'Mujeres de 18 a 108 años') ?></span>
                    <h3 class="card-title"><?= w_t('Women’s Ministry', 'Ministerio de Damas') ?></h3>
                    <p style="font-size:0.95rem; color:var(--ink-soft);">
                        <?= w_t(
                            '<strong>Heartfelt Friends</strong> pairs older and younger women as mentors and friends. The <strong>Weekly Women’s Bible Study</strong> meets Wednesdays at 10 AM in the Fireside Room (Sept–Apr).',
                            '<strong>Heartfelt Friends</strong> une a mujeres mayores y jóvenes como mentoras y amigas. El <strong>Estudio Bíblico de Damas</strong> se reúne los miércoles a las 10 AM en el Salón Fireside (Sept–Abr).'
                        ) ?>
                    </p>
                    <p style="font-size:0.95rem; color:var(--ink-soft);">
                        <?= w_t(
                            '<strong>Dorcas Sewing</strong> supplies Healing Hands with children’s clothing, sanitary bags, and blankets—3,391 items in 2019! No sewing experience needed.',
                            '<strong>Costura Dorcas</strong> provee a Healing Hands ropa infantil y cobijas (¡3,391 artículos en 2019!). No se requiere experiencia en costura.'
                        ) ?>
                    </p>
                    <div class="card-footer">
                        <a href="<?= htmlspecialchars($WOODSON_SITE['heartfelt_url']) ?>" target="_blank" rel="noopener"><?= w_t('About Heartfelt Friends &rarr;', 'Sobre Heartfelt Friends &rarr;') ?></a>
                        <span style="font-weight:400; color:var(--ink-soft);"><?= w_t('Leaders:', 'Líderes:') ?> Amy &amp; Ann Tarkington</span>
                    </div>
                </div>
            </article>

            <article class="card">
                <div class="card-media">
                    <img src="https://images.squarespace-cdn.com/content/v1/5dae04b9a24bbc53594ba819/89d25dfe-85bd-4a2e-8a21-5b81d58d73af/Widow+Luncheon+2.JPG?format=750w" alt="Woodson Widowed Warriors" loading="lazy">
                </div>
                <div class="card-body">
                    <span class="meta-tag meta-tag-cedar" style="align-self:flex-start; margin-bottom:0.65rem;"><?= w_t('For anyone who has lost a spouse', 'Para quienes han perdido a su cónyuge') ?></span>
                    <h3 class="card-title">Woodson Widowed Warriors</h3>
                    <p style="font-size:0.95rem; color:var(--ink-soft);">
                        <?= w_t(
                            'WWW exists to encourage and uplift one another and share fellowship. We meet regularly for a potluck or catered lunch, followed by a devotional and a fun activity so we can grow closer and laugh along the way.',
                            'WWW existe para animarnos mutuamente y compartir comunión. Nos reunimos regularmente para almorzar, tener un devocional y disfrutar actividades que fortalecen la amistad.'
                        ) ?>
                    </p>
                    <div class="card-footer">
                        <a href="mailto:office@woodsonchapel.com?subject=Woodson%20Widowed%20Warriors"><?= w_t('Ask about the next luncheon &rarr;', 'Preguntar por el próximo almuerzo &rarr;') ?></a>
                    </div>
                </div>
            </article>
        </div>
    </div>
</section>

<section class="section section-alt" id="congregational">
    <div class="container">
        <div class="section-header">
            <div class="section-header-copy">
                <span class="eyebrow"><?= w_t('Congregational Life', 'Vida Congregacional') ?></span>
                <h2 class="section-title"><?= w_t('The things we do all together', 'Lo que hacemos toda la iglesia juntos') ?></h2>
            </div>
        </div>
        <div class="photo-mosaic">
            <figure><img src="https://images.squarespace-cdn.com/content/v1/5dae04b9a24bbc53594ba819/06f009c5-a8d1-4e68-8fdc-328b170a395a/20220708_082711.jpg?format=750w" alt="VBS" loading="lazy"><figcaption><?= w_t('Vacation Bible School', 'Escuela Bíblica de Vacaciones') ?></figcaption></figure>
            <figure><img src="https://images.squarespace-cdn.com/content/v1/5dae04b9a24bbc53594ba819/caea822f-3351-477f-a1fe-3d5d3da09613/20220706_170121.jpg?format=750w" alt="Bible Camp" loading="lazy"><figcaption><?= w_t('Bible Camp', 'Campamento Bíblico') ?></figcaption></figure>
            <figure><img src="https://images.squarespace-cdn.com/content/v1/5dae04b9a24bbc53594ba819/25ac4668-4b60-40b5-8dd6-811cf4d67d16/311993914_10158475667657134_6279543129540089808_n.jpg?format=750w" alt="Retreat" loading="lazy"><figcaption><?= w_t('Congregational Retreat', 'Retiro Congregacional') ?></figcaption></figure>
            <figure><img src="https://images.squarespace-cdn.com/content/v1/5dae04b9a24bbc53594ba819/e2f3cd1c-3c5d-4c24-abc9-75272a53cc7e/caroling1.jpg?format=750w" alt="Caroling" loading="lazy"><figcaption><?= w_t('Caroling to Shut-Ins', 'Villancicos para Enfermos') ?></figcaption></figure>
        </div>
    </div>
</section>

<section class="section" id="outreach">
    <div class="container">
        <div class="section-header">
            <div class="section-header-copy">
                <span class="eyebrow"><?= w_t('Member Outreach Opportunities', 'Oportunidades de Servicio') ?></span>
                <h2 class="section-title"><?= w_t('Ways to serve right here in Nashville', 'Formas de servir aquí en Nashville') ?></h2>
            </div>
        </div>

        <div class="grid-2">
            <div class="care-item">
                <span class="meta-tag meta-tag-clay" style="margin-bottom:0.6rem;"><?= w_t('Fridays · November to March', 'Viernes · Noviembre a Marzo') ?></span>
                <h3>Room in the Inn</h3>
                <p style="font-size:0.95rem; color:var(--ink-soft);">
                    <?= w_t(
                        'Each winter Friday night Woodson hosts 12–13 unhoused men with a bed, shower, clothing, hot dinner, breakfast, and sack lunch. Volunteers are always needed! Contact the office, <a href="mailto:rcrouch@enfinityeng.com">Russell Crouch</a>, or <a href="mailto:peeler7114@comcast.net">Frank Peeler</a>.',
                        'Cada viernes de invierno hospedamos a 12–13 hombres sin hogar con cama, ducha, ropa, cena caliente, desayuno y almuerzo. ¡Siempre necesitamos voluntarios! Contacte a la oficina, a <a href="mailto:rcrouch@enfinityeng.com">Russell Crouch</a> o a <a href="mailto:peeler7114@comcast.net">Frank Peeler</a>.'
                    ) ?>
                </p>
            </div>
            <div class="care-item">
                <span class="meta-tag" style="margin-bottom:0.6rem;"><?= w_t('One Sunday each November', 'Un domingo cada noviembre') ?></span>
                <h3>Pack the Pulpit</h3>
                <p style="font-size:0.95rem; color:var(--ink-soft);">
                    <?= w_t(
                        'Once a year we fill the pulpit with items for a chosen ministry—recently packing gift bags with blankets, toiletries, and puzzles for residents at three local senior living facilities.',
                        'Una vez al año llenamos el púlpito con donaciones para un ministerio local, recientemente preparando bolsas de regalo para residentes de tres centros para adultos mayores.'
                    ) ?>
                </p>
            </div>
            <div class="care-item">
                <span class="meta-tag meta-tag-cedar" style="margin-bottom:0.6rem;"><?= w_t('Free for veterans', 'Gratuito para veteranos') ?></span>
                <h3>God’s Word for Warriors</h3>
                <p style="font-size:0.95rem; color:var(--ink-soft);">
                    <?= w_t('Through God’s Word for Warriors, Woodson Chapel offers free counseling for veterans.', 'A través de God’s Word for Warriors, Woodson Chapel ofrece consejería gratuita para veteranos.') ?>
                    <a href="<?= htmlspecialchars($WOODSON_SITE['gwfw_url']) ?>" target="_blank" rel="noopener"><?= w_t('Visit their website &rarr;', 'Visitar su sitio web &rarr;') ?></a>
                </p>
            </div>
            <div class="care-item">
                <span class="meta-tag" style="margin-bottom:0.6rem;"><?= w_t('Weekend workshops', 'Talleres de fin de semana') ?></span>
                <h3><?= w_t('Bus Trips to Mission Points', 'Viajes en Autobús a Misiones') ?></h3>
                <p style="font-size:0.95rem; color:var(--ink-soft);">
                    <?= w_t('We love taking bus trips to encourage our mission points, usually joining the congregation for a weekend workshop.', 'Nos encanta organizar viajes para animar a nuestras congregaciones misioneras durante talleres de fin de semana.') ?>
                </p>
            </div>
        </div>
    </div>
</section>

<section class="section section-alt" id="missions" data-filter-root>
    <div class="container">
        <div class="section-header">
            <div class="section-header-copy">
                <span class="eyebrow"><?= w_t('Global Outreach', 'Alcance Global') ?></span>
                <h2 class="section-title"><?= w_t('Serving around the world', 'Sirviendo alrededor del mundo') ?></h2>
                <p class="section-lead">
                    <?= w_t(
                        'Woodson Chapel supports ' . count($WOODSON_MISSIONS) . ' mission works across the U.S. and around the globe, from church plants in Omaha and Pittsfield to preacher training in India and Zambia.',
                        'Woodson Chapel apoya ' . count($WOODSON_MISSIONS) . ' obras misioneras en Estados Unidos y alrededor del mundo, desde nuevas congregaciones hasta escuelas bíblicas en India y Zambia.'
                    ) ?>
                </p>
            </div>
        </div>

        <div class="filter-bar">
            <div class="stage-tabs" style="margin:0;">
                <button type="button" class="stage-tab is-active" data-filter-btn="all"><?= w_t('All works', 'Todas las obras') ?></button>
                <?php foreach ($regionLabels as $key => $label): ?>
                    <button type="button" class="stage-tab" data-filter-btn="<?= $key ?>"><?= htmlspecialchars($label) ?></button>
                <?php endforeach; ?>
            </div>
            <span data-filter-count style="font-size:0.9rem; color:var(--ink-faint);"><?= w_t('Showing', 'Mostrando') ?> <?= count($WOODSON_MISSIONS) ?> <?= w_t('of', 'de') ?> <?= count($WOODSON_MISSIONS) ?></span>
        </div>

        <div class="grid-3">
            <?php foreach ($WOODSON_MISSIONS as $m): ?>
                <article class="card" data-filter-item data-category="<?= htmlspecialchars($m['region']) ?>">
                    <div class="card-media">
                        <img src="<?= htmlspecialchars($m['photo']) ?>" alt="<?= htmlspecialchars($m['title']) ?>" loading="lazy">
                    </div>
                    <div class="card-body">
                        <span class="meta-tag meta-tag-cedar" style="align-self:flex-start; margin-bottom:0.6rem;"><?= htmlspecialchars($m['location']) ?></span>
                        <h3 class="card-title"><?= htmlspecialchars($m['title']) ?></h3>
                        <p style="font-size:0.88rem; font-weight:600; color:var(--slate); margin-bottom:0.5rem;"><?= htmlspecialchars($m['leader']) ?></p>
                        <p style="font-size:0.94rem; color:var(--ink-soft);"><?= htmlspecialchars($m['summary']) ?></p>
                        <?php if (!empty($m['link'])): ?>
                            <div class="card-footer">
                                <a href="<?= htmlspecialchars($m['link']) ?>" target="_blank" rel="noopener"><?= w_t('Learn more &rarr;', 'Conocer más &rarr;') ?></a>
                            </div>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <p style="margin-top:1.5rem; font-size:0.94rem; color:var(--ink-soft);">
            <?= w_t('Questions about missions? Email deacon', '¿Preguntas sobre misiones? Escriba al diácono') ?> <a href="mailto:michael-meek@att.net?subject=Missions">Michael Meek</a>.
        </p>
    </div>
</section>

<?php
woodson_render_footer();
