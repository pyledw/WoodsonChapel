<?php
require_once __DIR__ . '/partials/layout.php';

woodson_render_header(
    'events',
    w_t('Events, Watch & Give', 'Eventos, Video y Ofrendas'),
    w_t(
        'Upcoming gatherings at Woodson Chapel, livestream and sermon archives, and online giving.',
        'Próximas reuniones en Woodson Chapel, transmisión en vivo, archivo de sermones y ofrendas en línea.'
    )
);

$tz = new DateTimeZone('America/Chicago');
$today = new DateTime('today', $tz);
$seasonEnd = new DateTime('2027-05-31', $tz);
$upcoming = [];

for ($d = (clone $today)->modify(($today->format('N') == 3) ? 'today' : 'next wednesday'); $d <= $seasonEnd; $d->modify('+1 week')) {
    $upcoming[] = ['date' => clone $d, 'title' => w_t('Ladies Bible Class', 'Clase Bíblica de Damas'), 'time' => '10:00 – 11:00 AM', 'where' => w_t('Fireside Room', 'Salón Fireside'), 'tag' => ''];
}
for ($d = clone $today; $d <= $seasonEnd; $d->modify('+1 day')) {
    if ($d->format('N') == 2) {
        $nth = (int)ceil((int)$d->format('j') / 7);
        if (in_array($nth, [1, 3, 5], true)) {
            $upcoming[] = ['date' => clone $d, 'title' => w_t('Dorcas Sewing Ministry', 'Ministerio de Costura Dorcas'), 'time' => w_t('10:00 AM – Noon', '10:00 AM – 12:00 PM'), 'where' => w_t('Dorcas Sewing Room', 'Salón Dorcas'), 'tag' => 'meta-tag-clay'];
        }
    }
}
foreach (['2027-01-24', '2027-02-21', '2027-03-21', '2027-04-25'] as $ds) {
    $d = new DateTime($ds, $tz);
    if ($d >= $today) {
        $upcoming[] = ['date' => $d, 'title' => w_t('Youth Group Family Devo', 'Devocional Familiar de Jóvenes'), 'time' => '6:00 – 7:00 PM', 'where' => w_t('Teen Room', 'Salón Juvenil'), 'tag' => 'meta-tag-cedar'];
    }
}
usort($upcoming, fn($a, $b) => $a['date'] <=> $b['date']);
$upcoming = array_slice($upcoming, 0, 8);

function woodson_gcal_link(array $e): string {
    [$start, $end] = array_map('trim', explode('–', str_replace('Noon', '12:00 PM', $e['time'])));
    if (!preg_match('/(AM|PM)$/', $start)) {
        $start .= ' ' . substr($end, -2);
    }
    $tz = new DateTimeZone('America/Chicago');
    $s = new DateTime($e['date']->format('Y-m-d') . ' ' . $start, $tz);
    $en = new DateTime($e['date']->format('Y-m-d') . ' ' . $end, $tz);
    $s->setTimezone(new DateTimeZone('UTC'));
    $en->setTimezone(new DateTimeZone('UTC'));
    return 'https://www.google.com/calendar/render?action=TEMPLATE'
        . '&text=' . rawurlencode($e['title'] . ' — Woodson Chapel')
        . '&dates=' . $s->format('Ymd\THis\Z') . '/' . $en->format('Ymd\THis\Z')
        . '&location=' . rawurlencode('5800 Edmondson Pike, Nashville, TN 37211');
}

$traditions = [
    ['title' => w_t('Cookies with Santa', 'Galletas con Santa'), 'when' => w_t('Early December', 'Principios de diciembre'), 'img' => 'https://images.squarespace-cdn.com/content/v1/5dae04b9a24bbc53594ba819/1794753614780-QWW7I8E8ZEZLWKDBXG6U/Cookies+with+Santa+Holiday+Event.png?format=750w', 'text' => w_t('A free holiday afternoon for neighborhood families with cookies, photos, and a warm welcome.', 'Una tarde navideña gratuita para las familias del vecindario con galletas, fotos y bienvenida.')],
    ['title' => 'Trunk-or-Treat', 'when' => w_t('October', 'Octubre'), 'img' => 'https://images.squarespace-cdn.com/content/v1/5dae04b9a24bbc53594ba819/1790518476557-DZIIDRJ970MX2VRCCQFV/Trunk-or-Treat.png?format=750w', 'text' => w_t('Our parking lot fills with decorated trunks and candy for kids from all over South Nashville.', 'Nuestro estacionamiento se llena de autos decorados y dulces para niños de todo el sur de Nashville.')],
    ['title' => w_t('Congregational Retreat', 'Retiro Congregacional'), 'when' => w_t('Late October', 'Finales de octubre'), 'img' => 'https://images.squarespace-cdn.com/content/v1/5dae04b9a24bbc53594ba819/1790519260584-2O6A0V4WUYZHQB06N9RM/Congregational+Retreat.png?format=750w', 'text' => w_t('A weekend away together at Camp Garner Creek for worship, games, and unhurried fellowship.', 'Un fin de semana juntos en Camp Garner Creek para adorar, jugar y compartir sin prisas.')],
    ['title' => w_t('Fish Fry', 'Pescado Frito Comunitario'), 'when' => w_t('November', 'Noviembre'), 'img' => 'https://images.squarespace-cdn.com/content/v1/5dae04b9a24bbc53594ba819/1791725821370-EXIW15FTZGJCB3U0Y9SN/Fish+Fry.png?format=750w', 'text' => w_t('Plates of fried fish and sides, long tables, and plenty of conversation.', 'Platos de pescado frito, mesas largas y buena conversación en comunidad.')],
    ['title' => w_t('Sunday Night for the Master', 'Domingo por la Noche para el Maestro'), 'when' => w_t('Fall', 'Otoño'), 'img' => 'https://images.squarespace-cdn.com/content/v1/5dae04b9a24bbc53594ba819/1791727723395-48PMVIDOA4TWIRK1BLH3/Sunday+Night+For+The+Master.png?format=750w', 'text' => w_t('Members of every age spend the evening on service projects for people in need.', 'Miembros de todas las edades dedican la tarde a proyectos de servicio para personas necesitadas.')],
    ['title' => w_t('Prime Timers Friendsgiving', 'Almuerzo Prime Timers'), 'when' => w_t('November', 'Noviembre'), 'img' => 'https://images.squarespace-cdn.com/content/v1/5dae04b9a24bbc53594ba819/1792629608259-5KRQNPIVB1MYSKZ07RZW/Prime+Timers+Lunch.png?format=750w', 'text' => w_t('Our 50+ crowd heads out together for a Thanksgiving-season lunch.', 'Nuestro grupo de mayores de 50 años se reúne para un almuerzo de Acción de Gracias.')],
];

$sermonSeries = [
    ['title' => w_t('Thankful in All Things', 'Agradecidos en Todo'), 'date' => w_t('November 2020', 'Noviembre 2020'), 'text' => w_t('Being thankful is easy when things go well. Wesley shows how to stay thankful in every season, even in chaos.', 'Es fácil agradecer cuando todo va bien. Esta serie enseña cómo mantener un corazón agradecido en toda temporada.')],
    ['title' => w_t('Waiting with Hope', 'Esperando con Esperanza'), 'date' => w_t('December 2020', 'Diciembre 2020'), 'text' => w_t('Comparing the world’s wait for the Savior’s birth with our current wait for His glorious return.', 'Comparando la espera del nacimiento del Salvador con nuestra espera actual por Su regreso.')],
    ['title' => w_t('New Year, New You', 'Año Nuevo, Vida Nueva'), 'date' => w_t('January 2021', 'Enero 2021'), 'text' => w_t('Examining Peter, Lydia, and others who were transformed when they encountered Jesus.', 'Examinando a Pedro, Lidia y otros cuyas vidas fueron transformadas al encontrarse con Jesús.')],
    ['title' => w_t('This I Know', 'Esto Sé'), 'date' => '2021', 'text' => w_t('A series on the foundational truths every Christian can stand on with confidence.', 'Una serie sobre las verdades fundamentales en las que todo cristiano puede descansar con confianza.')],
];

$esDays = ['Monday' => 'Lunes', 'Tuesday' => 'Martes', 'Wednesday' => 'Miércoles', 'Thursday' => 'Jueves', 'Friday' => 'Viernes', 'Saturday' => 'Sábado', 'Sunday' => 'Domingo'];
$esMonths = ['Jan' => 'Ene', 'Feb' => 'Feb', 'Mar' => 'Mar', 'Apr' => 'Abr', 'May' => 'May', 'Jun' => 'Jun', 'Jul' => 'Jul', 'Aug' => 'Ago', 'Sep' => 'Sep', 'Oct' => 'Oct', 'Nov' => 'Nov', 'Dec' => 'Dic'];
?>

<section class="page-masthead">
    <div class="container masthead-grid">
        <div>
            <span class="eyebrow"><?= w_t('Events · Livestream · Giving', 'Eventos · Transmisión · Ofrendas') ?></span>
            <h1 class="page-title"><?= w_t('What’s happening at Woodson.', 'Lo que sucede en Woodson.') ?></h1>
            <p class="page-subtitle">
                <?= w_t(
                    'Weekly classes, monthly family nights, and the big yearly traditions our neighbors look forward to, plus ways to worship online and support the work.',
                    'Clases semanales, noches familiares mensuales, tradiciones anuales que disfrutan nuestros vecinos, además de transmisión en vivo y ofrendas en línea.'
                ) ?>
            </p>
        </div>
        <div class="masthead-aside">
            <span class="eyebrow eyebrow-slate" style="margin-bottom:0.3rem;"><?= w_t('Jump to', 'Ir a') ?></span>
            <ul class="footer-links" style="font-size:0.96rem;">
                <li><a href="#upcoming"><?= w_t('Coming up', 'Próximas fechas') ?></a></li>
                <li><a href="#traditions"><?= w_t('Yearly traditions', 'Tradiciones anuales') ?></a></li>
                <li><a href="#sermons"><?= w_t('Watch & sermons', 'Ver y sermones') ?></a></li>
                <li><a href="#give"><?= w_t('Give online', 'Ofrendar en línea') ?></a></li>
            </ul>
        </div>
    </div>
</section>

<section class="section" id="upcoming">
    <div class="container">
        <div class="section-header">
            <div class="section-header-copy">
                <span class="eyebrow"><?= w_t('Next few weeks', 'Próximas semanas') ?></span>
                <h2 class="section-title"><?= w_t('Coming Up', 'Próximamente') ?></h2>
                <p class="section-lead"><?= w_t('These are in addition to Sunday worship (9:00 AM & 5:00 PM), Sunday Bible class (10:15 AM), and Wednesday Bible study (7:00 PM).', 'Estas reuniones son adicionales a nuestra adoración dominical (9:00 AM y 5:00 PM), clase bíblica (10:15 AM) y estudio del miércoles (7:00 PM).') ?></p>
            </div>
        </div>

        <div style="display:grid; gap:0.85rem;">
            <?php foreach ($upcoming as $e):
                $m = $e['date']->format('M');
                $dayName = $e['date']->format('l');
                if (w_is_es()) {
                    $m = $esMonths[$m] ?? $m;
                    $dayName = $esDays[$dayName] ?? $dayName;
                }
            ?>
                <div class="event-row-card">
                    <div class="date-leaf">
                        <span class="date-leaf-month"><?= $m ?></span>
                        <span class="date-leaf-day"><?= $e['date']->format('j') ?></span>
                    </div>
                    <div>
                        <h3 style="font-size:1.2rem; margin-bottom:0.2rem;"><?= htmlspecialchars($e['title']) ?></h3>
                        <span style="font-size:0.93rem; color:var(--ink-soft);">
                            <?= htmlspecialchars($dayName) ?> · <?= htmlspecialchars($e['time']) ?> ·
                            <span class="meta-tag <?= $e['tag'] ?>" style="padding:0.1rem 0.5rem;"><?= htmlspecialchars($e['where']) ?></span>
                        </span>
                    </div>
                    <div class="event-actions">
                        <a class="btn btn-outline btn-sm" href="<?= htmlspecialchars(woodson_gcal_link($e)) ?>" target="_blank" rel="noopener"><?= w_t('Add to calendar', 'Agregar al calendario') ?></a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section-alt" id="traditions">
    <div class="container">
        <div class="section-header">
            <div class="section-header-copy">
                <span class="eyebrow"><?= w_t('Mark your calendar', 'Anótelo en su calendario') ?></span>
                <h2 class="section-title"><?= w_t('Yearly Traditions', 'Tradiciones Anuales') ?></h2>
                <p class="section-lead"><?= w_t('Bring a friend, bring the kids, bring the neighbors. These are some of the easiest ways to get to know us.', 'Traiga a un amigo, a los niños o a sus vecinos. Son algunas de las mejores maneras de conocernos.') ?></p>
            </div>
        </div>
        <div class="grid-3">
            <?php foreach ($traditions as $t): ?>
                <article class="card">
                    <div class="card-media"><img src="<?= htmlspecialchars($t['img']) ?>" alt="<?= htmlspecialchars($t['title']) ?>" loading="lazy"></div>
                    <div class="card-body">
                        <span class="meta-tag" style="align-self:flex-start; margin-bottom:0.6rem;"><?= htmlspecialchars($t['when']) ?></span>
                        <h3 class="card-title"><?= htmlspecialchars($t['title']) ?></h3>
                        <p style="font-size:0.95rem; color:var(--ink-soft);"><?= htmlspecialchars($t['text']) ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section-dark" id="sermons">
    <div class="container media-feature-grid">
        <div>
            <span class="eyebrow eyebrow-light"><?= w_t('Watch', 'Ver en Línea') ?></span>
            <h2 class="section-title"><?= w_t('Livestream & Sermon Archive', 'Transmisión en Vivo y Sermones') ?></h2>
            <p style="color:rgba(255,255,255,0.82);">
                <?= w_t(
                    'Sunday services stream live on YouTube, and past sermons are all there to watch anytime. Every Tuesday, Philip Heffington also posts a short 3–5 minute devotional.',
                    'Los servicios dominicales se transmiten en vivo por YouTube y los sermones anteriores están disponibles en cualquier momento. Cada martes, Philip Heffington también publica un breve devocional.'
                ) ?>
            </p>
            <div style="display:flex; flex-wrap:wrap; gap:0.75rem; margin:1.25rem 0 1.75rem;">
                <a class="btn btn-primary" href="<?= htmlspecialchars($WOODSON_SITE['youtube_streams_url']) ?>" target="_blank" rel="noopener"><?= w_t('Watch Live', 'Ver en Vivo') ?></a>
                <a class="btn btn-ghost-light" href="<?= htmlspecialchars($WOODSON_SITE['youtube_url']) ?>" target="_blank" rel="noopener"><?= w_t('All Videos', 'Todos los Videos') ?></a>
            </div>
            <div style="display:grid; gap:0.75rem;">
                <?php foreach ($sermonSeries as $s): ?>
                    <div style="border-top:1px solid rgba(255,255,255,0.14); padding-top:0.75rem;">
                        <strong style="color:#fff;"><?= htmlspecialchars($s['title']) ?></strong>
                        <span style="font-size:0.85rem; opacity:0.7;"> · <?= htmlspecialchars($s['date']) ?></span>
                        <p style="font-size:0.92rem; color:rgba(255,255,255,0.75); margin:0.2rem 0 0;"><?= htmlspecialchars($s['text']) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="video-frame-wrap">
            <iframe src="https://www.youtube-nocookie.com/embed/<?= htmlspecialchars($WOODSON_SITE['welcome_video_id']) ?>?rel=0" title="Woodson Chapel on YouTube" loading="lazy" allow="accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
        </div>
    </div>
</section>

<section class="section" id="give">
    <div class="container grid-2" style="align-items:center;">
        <div>
            <span class="eyebrow"><?= w_t('Give Online', 'Ofrendar en Línea') ?></span>
            <h2 class="section-title"><?= w_t('Support the work at Woodson', 'Apoye la obra en Woodson') ?></h2>
            <p>
                <?= w_t(
                    'Each Sunday, members give to further the cause of Christ: the food pantry, Room in the Inn, children’s ministry, and the ' . count($WOODSON_MISSIONS) . ' mission works we support. If you’d like to give during the week or from out of town, you can do it securely online.',
                    'Cada domingo, los miembros ofrendan para apoyar la obra de Cristo: la despensa de alimentos, Room in the Inn, el ministerio infantil y las ' . count($WOODSON_MISSIONS) . ' obras misioneras que respaldamos.'
                ) ?>
            </p>
            <p style="color:var(--ink-soft); font-size:0.95rem;"><?= w_t('Guests are never expected to give. We’re just glad you’re here.', 'Nunca se espera que los visitantes ofrenden. Simplemente nos alegra que esté aquí.') ?></p>
        </div>
        <div class="counselor-box" style="border-top-color:var(--clay);">
            <h3 style="font-size:1.35rem;"><?= w_t('Give securely through PayPal', 'Ofrendar de forma segura por PayPal') ?></h3>
            <p style="font-size:0.95rem; color:var(--ink-soft);"><?= w_t('Questions about giving or contribution statements? Contact our treasurer,', '¿Preguntas sobre ofrendas o comprobantes? Contacte a nuestro tesorero,') ?> <a href="mailto:woodson.finance@outlook.com">Russ Cooper</a>.</p>
            <a class="btn btn-primary" href="<?= htmlspecialchars($WOODSON_SITE['give_url']) ?>" target="_blank" rel="noopener"><?= w_t('Give Online', 'Ofrendar en Línea') ?></a>
        </div>
    </div>
</section>

<?php
woodson_render_footer();
