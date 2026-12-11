<?php
require_once __DIR__ . '/partials/layout.php';

woodson_render_header(
    'home',
    '',
    w_t(
        'Welcome to Woodson Chapel Church of Christ at 5800 Edmondson Pike in Nashville, TN. Casual dress, passionate a cappella singing, Bible classes for every age, and an active community care ministry.',
        'Bienvenidos a la Iglesia de Cristo Woodson Chapel en 5800 Edmondson Pike, Nashville, TN. Vestimenta casual, canto a capella, clases bíblicas para todas las edades y un ministerio activo de ayuda comunitaria.'
    )
);
?>

<section class="hero-home">
    <div class="container hero-grid">
        <div class="hero-copy">
            <span class="eyebrow"><?= w_t('5800 Edmondson Pike · South Nashville', '5800 Edmondson Pike · Sur de Nashville') ?></span>
            <h1 class="hero-title">
                <?= w_t(
                    'A church family built around <em>Scripture</em>, honest worship, and genuine care for one another.',
                    'Una familia de fe basada en <em>las Escrituras</em>, adoración sincera y amor genuino por el prójimo.'
                ) ?>
            </h1>
            <p class="hero-welcome">
                <?= w_t(
                    'Every Sunday at Woodson Chapel, neighbors of all ages gather to encourage one another, sing together a cappella, open God’s Word, and share the Lord’s Supper. Whether you’ve been in church your whole life or are stepping through the doors for the first time, there’s a seat here for you.',
                    'Cada domingo en Woodson Chapel, vecinos de todas las edades se reúnen para animarse unos a otros, cantar a capella, abrir la Palabra de Dios y participar de la Cena del Señor. Ya sea que haya asistido a la iglesia toda su vida o nos visite por primera vez, aquí hay un lugar para usted.'
                ) ?>
            </p>

            <div class="hero-cta-row">
                <a class="btn btn-primary" href="visit.php"><?= w_t('Plan Your First Visit', 'Planee su Primera Visita') ?></a>
                <a class="btn btn-slate" href="<?= htmlspecialchars($WOODSON_SITE['youtube_url']) ?>" target="_blank" rel="noopener">
                    <?= w_t('Watch on YouTube', 'Ver en YouTube') ?>
                </a>
                <a class="btn btn-outline" href="community.php"><?= w_t('Food Pantry & Counseling', 'Despensa y Consejería') ?></a>
            </div>

            <div class="hero-reassurance">
                <div class="reassurance-item">
                    <strong><?= w_t('Come as you are', 'Venga tal como es') ?></strong>
                    <span><?= w_t('Dress is casual and everyone is welcome.', 'La vestimenta es casual y todos son bienvenidos.') ?></span>
                </div>
                <div class="reassurance-item">
                    <strong><?= w_t('No awkward spotlight', 'Sin incomodidades') ?></strong>
                    <span><?= w_t('We won’t ask guests to stand—though someone may invite you to lunch!', 'No le pediremos ponerse de pie, ¡aunque alguien podría invitarle a almorzar!') ?></span>
                </div>
                <div class="reassurance-item">
                    <strong><?= w_t('Classes for all ages', 'Clases para todas las edades') ?></strong>
                    <span><?= w_t('Hands-on kids’ centers, teen & college groups, and 6 adult classes.', 'Centros dinámicos para niños, jóvenes, universitarios y 6 clases para adultos.') ?></span>
                </div>
            </div>
        </div>

        <div class="hero-visual">
            <div class="hero-main-photo">
                <img src="assets/img/fellowship-doors.jpg" alt="<?= w_t('Members and guests greeting one another by the glass doors at Woodson Chapel', 'Miembros e invitados saludándose en la entrada de Woodson Chapel') ?>" width="900" height="675">
            </div>
            <div class="hero-inset-row">
                <div class="hero-inset-photo">
                    <img src="assets/img/kids-hands.jpg" alt="<?= w_t('Children raising their hands during Sunday morning Bible class at Woodson Chapel', 'Niños participando en la clase bíblica dominical en Woodson Chapel') ?>" loading="lazy">
                </div>
                <div class="hero-note-card">
                    <blockquote>
                        <?= w_t(
                            '“You will be greeted with a smile and a handshake… At the end of our gathering, we want everyone to feel encouraged, challenged, and ready for the week ahead.”',
                            '“Será recibido con una sonrisa y un saludo afectuoso… Al final de nuestra reunión, deseamos que todos salgan animados, edificados y listos para la semana.”'
                        ) ?>
                    </blockquote>
                    <cite><?= w_t('Welcome Center · Main Foyer', 'Centro de Bienvenida · Vestíbulo Principal') ?></cite>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="schedule-band" aria-label="<?= w_t('Weekly Service Times and Location', 'Horarios de Servicio y Ubicación') ?>">
    <div class="container schedule-ledger">
        <div class="ledger-col">
            <div class="ledger-heading"><?= w_t('Sundays Together', 'Domingos Juntos') ?></div>
            <ul class="time-list">
                <li>
                    <span class="time-label">
                        <?= w_t('Morning Worship', 'Adoración Matutina') ?>
                        <small><?= w_t('A cappella singing, prayer, preaching & Lord’s Supper', 'Canto a capella, oración, predicación y Cena del Señor') ?></small>
                    </span>
                    <span class="time-hour">9:00 AM</span>
                </li>
                <li>
                    <span class="time-label">
                        <?= w_t('Bible Classes for All Ages', 'Clases Bíblicas para Todas las Edades') ?>
                        <small><?= w_t('Nursery through Adult Education classes', 'Desde guardería hasta clases para adultos') ?></small>
                    </span>
                    <span class="time-hour">10:15 AM</span>
                </li>
                <li>
                    <span class="time-label">
                        <?= w_t('Sunday Evening Worship', 'Adoración Dominical de la Tarde') ?>
                        <small><?= w_t('Includes Children’s Bible Hour (Ages 3 – 2nd Grade)', 'Incluye Hora Bíblica Infantil (3 años – 2.º grado)') ?></small>
                    </span>
                    <span class="time-hour">5:00 PM</span>
                </li>
            </ul>
        </div>

        <div class="ledger-col">
            <div class="ledger-heading"><?= w_t('Midweek Bible Study', 'Estudio Bíblico Entre Semana') ?></div>
            <ul class="time-list">
                <li>
                    <span class="time-label">
                        <?= w_t('Ladies Morning Bible Class', 'Clase Bíblica de Damas') ?>
                        <small><?= w_t('Wednesdays (Sept – April) · South Fireside Room', 'Miércoles (Sept – Abr) · Salón Fireside Sur') ?></small>
                    </span>
                    <span class="time-hour">10:00 AM</span>
                </li>
                <li>
                    <span class="time-label">
                        <?= w_t('Wednesday Early Bible Study', 'Estudio Bíblico Temprano') ?>
                        <small><?= w_t('October through May', 'Miércoles de octubre a mayo') ?></small>
                    </span>
                    <span class="time-hour">5:00 PM</span>
                </li>
                <li>
                    <span class="time-label">
                        <?= w_t('Wednesday Evening Bible Study', 'Estudio Bíblico de los Miércoles') ?>
                        <small><?= w_t('Classes for kids, teens, CAYAC & adults', 'Clases para niños, jóvenes, universitarios y adultos') ?></small>
                    </span>
                    <span class="time-hour">7:00 PM</span>
                </li>
            </ul>
        </div>

        <div class="ledger-col location-box">
            <div class="ledger-heading"><?= w_t('Find Us on Edmondson Pike', 'Encuéntrenos en Edmondson Pike') ?></div>
            <address>
                <strong><?= w_t('Woodson Chapel Church of Christ', 'Iglesia de Cristo Woodson Chapel') ?></strong><br>
                5800 Edmondson Pike<br>
                Nashville, TN 37211
            </address>
            <div class="location-links">
                <a href="<?= htmlspecialchars($WOODSON_SITE['maps_url']) ?>" target="_blank" rel="noopener"><?= w_t('Open in Google Maps &rarr;', 'Abrir en Google Maps &rarr;') ?></a>
                <a href="<?= htmlspecialchars($WOODSON_SITE['phone_href']) ?>">(615) 833-8480</a>
                <a href="mailto:<?= htmlspecialchars($WOODSON_SITE['email']) ?>"><?= htmlspecialchars($WOODSON_SITE['email']) ?></a>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-header">
            <div class="section-header-copy">
                <span class="eyebrow"><?= w_t('Every Age & Stage of Life', 'Cada Edad y Etapa de la Vida') ?></span>
                <h2 class="section-title"><?= w_t('Where will you and your family connect?', '¿Dónde conectarán usted y su familia?') ?></h2>
                <p class="section-lead">
                    <?= w_t(
                        'After Sunday morning worship at 9:00 AM, our whole building comes alive at 10:15 AM with classes sized so everyone can find a comfortable place to study Scripture and build real friendships.',
                        'Después de la adoración dominical de las 9:00 AM, todo nuestro edificio cobra vida a las 10:15 AM con clases de diversos tamaños para que cada persona encuentre un lugar cómodo para estudiar las Escrituras.'
                    ) ?>
                </p>
            </div>
            <a class="btn btn-outline" href="classes.php"><?= w_t('See Full Class & Room Guide &rarr;', 'Ver Guía Completa de Clases &rarr;') ?></a>
        </div>

        <div class="stage-tabs" role="tablist" aria-label="<?= w_t('Age groups and communities', 'Grupos de edad y comunidades') ?>" data-tab-group="stages">
            <button type="button" class="stage-tab is-active" role="tab" aria-selected="true" data-tab-target="stage-kids"><?= w_t('WCKids (Preschool–4th)', 'Niños (Preescolar–4.º)') ?></button>
            <button type="button" class="stage-tab" role="tab" aria-selected="false" data-tab-target="stage-club56"><?= w_t('Club 56 (5th & 6th)', 'Club 56 (5.º y 6.º)') ?></button>
            <button type="button" class="stage-tab" role="tab" aria-selected="false" data-tab-target="stage-youth"><?= w_t('Youth Group (WCYG)', 'Grupo de Jóvenes') ?></button>
            <button type="button" class="stage-tab" role="tab" aria-selected="false" data-tab-target="stage-cayac"><?= w_t('College & Young Adults', 'Universitarios y Jóvenes') ?></button>
            <button type="button" class="stage-tab" role="tab" aria-selected="false" data-tab-target="stage-adults"><?= w_t('Adult Classes', 'Clases de Adultos') ?></button>
            <button type="button" class="stage-tab" role="tab" aria-selected="false" data-tab-target="stage-fellowship"><?= w_t('Prime Timers, Women & WWW', 'Mayores 50+, Damas y WWW') ?></button>
        </div>

        <div class="stage-panel is-active" id="stage-kids" role="tabpanel" data-tab-panel="stages">
            <div class="stage-panel-media">
                <img src="assets/img/kids-circle.jpg" alt="<?= w_t('WCKids teacher engaging children in a lively circle lesson', 'Maestra de WCKids enseñando a los niños en clase bíblica') ?>">
            </div>
            <div class="stage-panel-body">
                <div class="stage-meta-pills">
                    <span class="meta-tag"><?= w_t('Preschool – 4th Grade', 'Preescolar – 4.º Grado') ?></span>
                    <span class="meta-tag meta-tag-cedar"><?= w_t('4 Interactive Learning Centers', '4 Centros Interactivos') ?></span>
                    <span class="meta-tag meta-tag-clay"><?= w_t('Led by Tammy Hackett', 'Dirigido por Tammy Hackett') ?></span>
                </div>
                <h3><?= w_t('Center-Based Learning That Brings the Bible Alive', 'Aprendizaje por Centros que Da Vida a la Biblia') ?></h3>
                <p>
                    <?= w_t(
                        'Over a three-year journey from Genesis to Revelation, WCKids rotates through our <strong>Storytime Center</strong> (skits, puppets, blacklight drawings, and campfire scenes), <strong>Science Center</strong> (hands-on Christian evidences), <strong>Game Center</strong>, and <strong>Craft Center</strong>. On Sunday evenings, Ages 3 through 2nd Grade also enjoy <strong>Children’s Bible Hour</strong> rooted in Luke 2:52.',
                        'En un recorrido de tres años desde Génesis hasta Apocalipsis, los niños rotan por nuestros centros de <strong>Historias</strong> (títeres, dramatizaciones y fogatas), <strong>Ciencia</strong> (evidencias cristianas prácticas), <strong>Juegos</strong> y <strong>Manualidades</strong>. Los domingos por la tarde, niños de 3 años a 2.º grado disfrutan de la <strong>Hora Bíblica Infantil</strong> basada en Lucas 2:52.'
                    ) ?>
                </p>
                <div class="card-footer">
                    <a class="btn btn-primary btn-sm" href="classes.php#wckids"><?= w_t('Explore WCKids', 'Explorar WCKids') ?></a>
                    <a href="mailto:tammy@woodsonchapel.com"><?= w_t('Email Ms. Tammy &rarr;', 'Escribir a Tammy &rarr;') ?></a>
                </div>
            </div>
        </div>

        <div class="stage-panel" id="stage-club56" role="tabpanel" data-tab-panel="stages">
            <div class="stage-panel-media">
                <img src="assets/img/boy-bible.jpg" alt="<?= w_t('Pre-teen student reading an open Bible attentively at Woodson Chapel', 'Estudiante preadolescente leyendo la Biblia en Woodson Chapel') ?>" loading="lazy">
            </div>
            <div class="stage-panel-body">
                <div class="stage-meta-pills">
                    <span class="meta-tag"><?= w_t('5th & 6th Grade', '5.º y 6.º Grado') ?></span>
                    <span class="meta-tag meta-tag-cedar"><?= w_t('Christian Evidences & Service', 'Evidencias Cristianas y Servicio') ?></span>
                </div>
                <h3><?= w_t('Club 56 — A Bridge Built for Pre-Teens', 'Club 56 — Un Puente para Preadolescentes') ?></h3>
                <p>
                    <?= w_t(
                        'Fifth and sixth graders are ready for deeper questions beyond basic Bible stories. Club 56 studies Christian evidences, Creation vs. Evolution, and practical Christian values for daily school life—paired with Room in the Inn service, trampoline park outings, laser tag, and Christmas lights tours.',
                        'Los alumnos de 5.º y 6.º grado están listos para ir más allá de las historias básicas. Club 56 estudia evidencias cristianas, Creación vs. Evolución y valores bíblicos prácticos, combinados con servicio en Room in the Inn y actividades de compañerismo.'
                    ) ?>
                </p>
                <div class="card-footer">
                    <a class="btn btn-primary btn-sm" href="classes.php#club56"><?= w_t('Learn About Club 56', 'Conocer Club 56') ?></a>
                    <a href="mailto:dcalendine@hotmail.com"><?= w_t('Email Chad & Dayla Calendine &rarr;', 'Escribir a Chad y Dayla Calendine &rarr;') ?></a>
                </div>
            </div>
        </div>

        <div class="stage-panel" id="stage-youth" role="tabpanel" data-tab-panel="stages">
            <div class="stage-panel-media">
                <img src="https://images.squarespace-cdn.com/content/v1/5dae04b9a24bbc53594ba819/f04a2cfb-437a-4cb4-916c-664bd785f7fe/Woodson+Chapel+YM-fall+retreat+2022-46356012484.jpg?format=1000w" alt="<?= w_t('Woodson Chapel Youth Group students smiling together at Fall Retreat', 'Grupo de jóvenes de Woodson Chapel en retiro de otoño') ?>" loading="lazy">
            </div>
            <div class="stage-panel-body">
                <div class="stage-meta-pills">
                    <span class="meta-tag"><?= w_t('Middle & High School', 'Secundaria y Preparatoria') ?></span>
                    <span class="meta-tag meta-tag-clay"><?= w_t('Monthly Family Devos · Teen Room', 'Devocionales Familiares · Salón Juvenil') ?></span>
                </div>
                <h3><?= w_t('Woodson Chapel Youth Group (WCYG)', 'Grupo de Jóvenes de Woodson Chapel (WCYG)') ?></h3>
                <p>
                    <?= w_t(
                        'From weekly teen Bible studies and monthly Sunday-night Family Devotionals in the Teen Room to Fall Retreats, DEEP Conference, summer camp, and annual Mystery Trips, WCYG surrounds teenagers with lifelong Christian friends and mentors.',
                        'Desde estudios bíblicos semanales y devocionales familiares mensuales los domingos por la noche hasta retiros de otoño, la conferencia DEEP, campamentos de verano y viajes sorpresa, WCYG rodea a los jóvenes de amistades cristianas para toda la vida.'
                    ) ?>
                </p>
                <div class="card-footer">
                    <a class="btn btn-primary btn-sm" href="classes.php#wcyg"><?= w_t('Youth Group Details', 'Detalles de Jóvenes') ?></a>
                    <a href="<?= htmlspecialchars($WOODSON_SITE['wcyg_calendar_url']) ?>" target="_blank" rel="noopener"><?= w_t('Open WCYG Google Calendar &rarr;', 'Ver Calendario de WCYG &rarr;') ?></a>
                </div>
            </div>
        </div>

        <div class="stage-panel" id="stage-cayac" role="tabpanel" data-tab-panel="stages">
            <div class="stage-panel-media">
                <img src="https://images.squarespace-cdn.com/content/v1/5dae04b9a24bbc53594ba819/1579647807841-9MB4GO529YK7H37WPE7D/5F517B11-A718-40FE-B44E-1CA4C176D26F.jpeg?format=1000w" alt="<?= w_t('College and Young Adult Class (CAYAC) gathering together', 'Clase de Universitarios y Jóvenes Adultos (CAYAC)') ?>" loading="lazy">
            </div>
            <div class="stage-panel-body">
                <div class="stage-meta-pills">
                    <span class="meta-tag"><?= w_t('College Students & Young Adults', 'Universitarios y Jóvenes Adultos') ?></span>
                    <span class="meta-tag meta-tag-cedar"><?= w_t('Wednesday Dinners & Twice-Weekly Class', 'Cenas los Miércoles y 2 Clases Semanales') ?></span>
                </div>
                <h3><?= w_t('CAYAC — College And Young Adult Class', 'CAYAC — Clase de Universitarios y Jóvenes Adultos') ?></h3>
                <p>
                    <?= w_t(
                        'Made up of students in and out of Nashville and young adults working and living life, CAYAC meets twice a week for intentional Bible study and open discussion, gathers every Wednesday for dinner and laughter, and serves neighbors experiencing homelessness through Room in the Inn.',
                        'Formado por estudiantes universitarios y jóvenes profesionistas, CAYAC se reúne dos veces por semana para estudiar la Biblia y conversar abiertamente, cena junto cada miércoles y sirve a personas sin hogar a través de Room in the Inn.'
                    ) ?>
                </p>
                <div class="card-footer">
                    <a class="btn btn-primary btn-sm" href="classes.php#cayac"><?= w_t('Meet CAYAC', 'Conocer CAYAC') ?></a>
                    <a href="mailto:cardinals.vols@gmail.com"><?= w_t('Email Greg Adams &rarr;', 'Escribir a Greg Adams &rarr;') ?></a>
                </div>
            </div>
        </div>

        <div class="stage-panel" id="stage-adults" role="tabpanel" data-tab-panel="stages">
            <div class="stage-panel-media">
                <img src="https://images.squarespace-cdn.com/content/v1/5dae04b9a24bbc53594ba819/80f3328f-241d-4def-b4e3-0d52a74386f7/International+Class.jpg?format=1000w" alt="<?= w_t('Adult Bible study class at Woodson Chapel', 'Clase bíblica para adultos en Woodson Chapel') ?>" loading="lazy">
            </div>
            <div class="stage-panel-body">
                <div class="stage-meta-pills">
                    <span class="meta-tag"><?= w_t('Main Floor & South Wing 2nd Floor', 'Planta Baja y 2.º Piso Ala Sur') ?></span>
                    <span class="meta-tag meta-tag-cedar"><?= w_t('Sunday 10:15 AM & Wednesdays', 'Domingos 10:15 AM y Miércoles') ?></span>
                </div>
                <h3><?= w_t('Experienced Teachers & Six Adult Class Options', 'Maestros con Experiencia y Seis Clases para Adultos') ?></h3>
                <p>
                    <?= w_t(
                        'Choose from our <strong>Auditorium</strong>, <strong>Fellowship Room</strong>, and <strong>Fireside Room</strong> classes on the main floor, or head upstairs to the South Wing 2nd Floor for <strong>Young Marrieds & Young Professionals (#200S)</strong>, <strong>International Class (#202S)</strong>, and <strong>Families Class (#204S)</strong>—plus Wednesday morning and evening Ladies Bible Studies.',
                        'Elija entre las clases del <strong>Auditorio</strong>, <strong>Salón de Comunión</strong> y <strong>Salón Fireside</strong> en planta baja, o suba al 2.º piso del Ala Sur para <strong>Matrimonios y Profesionistas Jóvenes (#200S)</strong>, <strong>Clase Internacional (#202S)</strong> y <strong>Clase de Familias (#204S)</strong>.'
                    ) ?>
                </p>
                <div class="card-footer">
                    <a class="btn btn-primary btn-sm" href="classes.php#adult-classes"><?= w_t('View Classroom Numbers', 'Ver Números de Salón') ?></a>
                    <a href="visit.php"><?= w_t('Plan a Sunday Visit &rarr;', 'Planear una Visita &rarr;') ?></a>
                </div>
            </div>
        </div>

        <div class="stage-panel" id="stage-fellowship" role="tabpanel" data-tab-panel="stages">
            <div class="stage-panel-media">
                <img src="https://images.squarespace-cdn.com/content/v1/5dae04b9a24bbc53594ba819/44ab29ba-7b2c-42eb-8b54-6e743ed56cf8/Widow+Luncheon+1.JPG?format=1000w" alt="<?= w_t('Fellowship luncheon around tables at Woodson Chapel', 'Almuerzo de compañerismo en Woodson Chapel') ?>" loading="lazy">
            </div>
            <div class="stage-panel-body">
                <div class="stage-meta-pills">
                    <span class="meta-tag"><?= w_t('Prime Timers (50+)', 'Prime Timers (50+)') ?></span>
                    <span class="meta-tag meta-tag-clay"><?= w_t('Women’s Ministry', 'Ministerio de Damas') ?></span>
                    <span class="meta-tag meta-tag-cedar"><?= w_t('Woodson Widowed Warriors', 'Guerreros en Viudez (WWW)') ?></span>
                </div>
                <h3><?= w_t('Rich Fellowship Through Every Season', 'Comunión Profunda en Cada Etapa') ?></h3>
                <p>
                    <?= w_t(
                        'Our 50+ <strong>Prime Timers</strong> haven’t gone into church retirement—leading quarterly “Dashboard Driver” encouragement, trips, and service. Our <strong>Women’s Ministry</strong> connects ages 18 to 108 through Heartfelt Friends and Dorcas Sewing, while <strong>Woodson Widowed Warriors</strong> uplifts those who have lost a spouse with regular luncheons, devotions, and outings.',
                        'Nuestro grupo <strong>Prime Timers (50+)</strong> se mantiene activo con viajes, servicio y el ministerio “Dashboard Drivers”. El <strong>Ministerio de Damas</strong> une a mujeres de 18 a 108 años mediante Heartfelt Friends y Costura Dorcas, y <strong>Woodson Widowed Warriors</strong> acompaña a quienes han perdido a su cónyuge.'
                    ) ?>
                </p>
                <div class="card-footer">
                    <a class="btn btn-primary btn-sm" href="ministries.php"><?= w_t('Explore All Ministries', 'Explorar Ministerios') ?></a>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section section-dark">
    <div class="container media-feature-grid">
        <div>
            <span class="eyebrow eyebrow-light"><?= w_t('Worship & Midweek Encouragement', 'Adoración y Ánimo Entre Semana') ?></span>
            <h2 class="section-title"><?= w_t('Join Our Livestream or Catch Up During the Week', 'Únase en Vivo o Vea Sermones Durante la Semana') ?></h2>
            <p style="color: rgba(255,255,255,0.82); margin-bottom: 1.5rem;">
                <?= w_t(
                    'Can’t make it in person this Sunday, or want to see what worship at Woodson Chapel feels like before visiting? Stream our services live and browse archived sermons on our YouTube channel.',
                    '¿No puede acompañarnos en persona este domingo o desea conocer cómo adoramos antes de visitarnos? Vea nuestros servicios en vivo y sermones grabados en nuestro canal de YouTube.'
                ) ?>
            </p>

            <div class="devotional-card">
                <img src="assets/img/tuesdays-philip.png" alt="Tuesdays with Philip" loading="lazy">
                <div>
                    <h3 style="font-size: 1.28rem; margin-bottom: 0.35rem;"><?= w_t('Tuesdays with Philip', 'Martes con Philip') ?></h3>
                    <p style="font-size: 0.95rem; color: rgba(255,255,255,0.82); margin-bottom: 0.85rem;">
                        <?= w_t(
                            'Every Tuesday our Outreach Minister, <strong>Philip Heffington</strong>, shares a short 3–5 minute devotional on our YouTube page.',
                            'Cada martes nuestro Ministro de Alcance, <strong>Philip Heffington</strong>, comparte un breve devocional de 3 a 5 minutos en nuestro canal de YouTube.'
                        ) ?>
                    </p>
                    <a class="btn btn-light btn-sm" href="<?= htmlspecialchars($WOODSON_SITE['youtube_url']) ?>" target="_blank" rel="noopener">
                        <?= w_t('Watch on YouTube &rarr;', 'Ver en YouTube &rarr;') ?>
                    </a>
                </div>
            </div>

            <div style="display:flex; flex-wrap:wrap; gap:0.75rem; margin-top: 1.5rem;">
                <a class="btn btn-primary" href="<?= htmlspecialchars($WOODSON_SITE['youtube_streams_url']) ?>" target="_blank" rel="noopener"><?= w_t('Sunday Livestream', 'Transmisión Dominical') ?></a>
                <a class="btn btn-ghost-light" href="events.php#sermons"><?= w_t('Archived Sermon Series', 'Archivo de Sermones') ?></a>
            </div>
        </div>

        <div>
            <div class="video-frame-wrap">
                <iframe
                    src="https://www.youtube-nocookie.com/embed/<?= htmlspecialchars($WOODSON_SITE['welcome_video_id']) ?>?rel=0"
                    title="Woodson Chapel Church of Christ Video"
                    loading="lazy"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                    allowfullscreen>
                </iframe>
            </div>
        </div>
    </div>
</section>

<section class="section section-alt">
    <div class="container">
        <div class="section-header">
            <div class="section-header-copy">
                <span class="eyebrow"><?= w_t('Community Portal · Practical & Spiritual Care', 'Portal Comunitario · Ayuda Práctica y Espiritual') ?></span>
                <h2 class="section-title"><?= w_t('Here for South Nashville—Not Just on Sundays', 'Aquí para el Sur de Nashville—No Solo los Domingos') ?></h2>
                <p class="section-lead">
                    <?= w_t(
                        'Whether you need groceries for the week, confidential counseling at no cost, a support group walking through grief or family heartache, or someone to open the Bible with you one-on-one, our doors are open.',
                        'Ya sea que necesite despensa de alimentos, consejería confidencial gratuita, un grupo de apoyo en tiempos de duelo o alguien con quien estudiar la Biblia, nuestras puertas están abiertas.'
                    ) ?>
                </p>
            </div>
            <a class="btn btn-slate" href="community.php"><?= w_t('Open Community Portal &rarr;', 'Abrir Portal Comunitario &rarr;') ?></a>
        </div>

        <div class="care-layout">
            <div class="counselor-box">
                <div class="counselor-header">
                    <img src="https://images.squarespace-cdn.com/content/v1/5dae04b9a24bbc53594ba819/3cde43d9-f124-4756-9819-d956a4e6d796/Philip+Heffington.jpg?format=500w" alt="Philip Heffington" loading="lazy">
                    <div>
                        <span class="eyebrow eyebrow-slate" style="margin-bottom:0.15rem;"><?= w_t('Direct Care Contact', 'Contacto Directo de Ayuda') ?></span>
                        <h3 style="margin-bottom:0.15rem; font-size:1.35rem;">Philip Heffington</h3>
                        <span style="font-size:0.92rem; color:var(--ink-soft);"><?= w_t('Outreach Minister & Certified Counselor', 'Ministro de Alcance y Consejero Certificado') ?></span>
                    </div>
                </div>
                <p style="font-size:0.97rem; color:var(--ink-soft);">
                    <?= w_t(
                        'Counseling is available at <strong>no charge</strong> from certified ministerial counselor Philip Heffington, along with personal or online Bible studies and confidential referrals.',
                        'Ofrecemos consejería <strong>sin costo</strong> con el consejero ministerial certificado Philip Heffington, además de estudios bíblicos personales o en línea.'
                    ) ?>
                </p>
                <div style="display:flex; flex-wrap:wrap; gap:0.6rem; margin-top:1.1rem;">
                    <a class="btn btn-primary btn-sm" href="<?= htmlspecialchars($WOODSON_SITE['counseling_phone_href']) ?>"><?= w_t('Call (615) 606-0576', 'Llamar (615) 606-0576') ?></a>
                    <a class="btn btn-outline btn-sm" href="mailto:<?= htmlspecialchars($WOODSON_SITE['philip_email']) ?>"><?= w_t('Email Philip', 'Escribir a Philip') ?></a>
                </div>
            </div>

            <div class="care-items">
                <div class="care-item">
                    <span class="meta-tag meta-tag-cedar" style="margin-bottom:0.6rem;"><?= w_t('Mon – Thu · 10 AM – 3 PM', 'Lun – Jue · 10 AM – 3 PM') ?></span>
                    <h3><?= w_t('Food Pantry & Benevolence', 'Despensa de Alimentos') ?></h3>
                    <p style="font-size:0.95rem; color:var(--ink-soft);">
                        <?= w_t(
                            'Pick up food boxes Monday through Thursday from 10:00 AM to 3:00 PM, or call <a href="tel:+16158338480">(615) 833-8480</a> to arrange another time.',
                            'Recoja cajas de alimentos de lunes a jueves de 10:00 AM a 3:00 PM, o llame al <a href="tel:+16158338480">(615) 833-8480</a> para coordinar otro horario.'
                        ) ?>
                    </p>
                </div>

                <div class="care-item">
                    <span class="meta-tag meta-tag-clay" style="margin-bottom:0.6rem;"><?= w_t('Monthly Gatherings', 'Reuniones Mensuales') ?></span>
                    <h3><?= w_t('Grief, Divorce & Family Support', 'Grupos de Apoyo Familiar') ?></h3>
                    <p style="font-size:0.95rem; color:var(--ink-soft);">
                        <?= w_t(
                            'Monthly support groups for those affected by divorce, grief, trauma, or children who have walked away from their faith.',
                            'Grupos mensuales para quienes atraviesan divorcio, duelo, trauma o tienen hijos alejados de la fe.'
                        ) ?>
                        <a href="<?= htmlspecialchars($WOODSON_SITE['breeze_support_groups']) ?>" target="_blank" rel="noopener"><?= w_t('Sign up here &rarr;', 'Inscribirse aquí &rarr;') ?></a>
                    </p>
                </div>

                <div class="care-item">
                    <span class="meta-tag" style="margin-bottom:0.6rem;"><?= w_t('Nolensville Rd Partnership', 'Alianza en Nolensville Rd') ?></span>
                    <h3><?= w_t('ThriftSmart Clothing Assistance', 'Ayuda de Ropa con ThriftSmart') ?></h3>
                    <p style="font-size:0.95rem; color:var(--ink-soft);">
                        <?= w_t(
                            'Through our partnership with ThriftSmart on Nolensville Road, gift cards are distributed periodically to neighbors in need. Call the office for availability.',
                            'Gracias a nuestra relación con ThriftSmart en Nolensville Road, distribuimos tarjetas de regalo a vecinos con necesidad. Llame a la oficina para disponibilidad.'
                        ) ?>
                    </p>
                </div>

                <div class="care-item">
                    <span class="meta-tag" style="margin-bottom:0.6rem;"><?= w_t('Nov – Mar · Veterans Care', 'Nov – Mar · Veteranos') ?></span>
                    <h3><?= w_t('Room in the Inn & Veterans', 'Room in the Inn y Veteranos') ?></h3>
                    <p style="font-size:0.95rem; color:var(--ink-soft);">
                        <?= w_t(
                            'Hosting 12–13 unhoused men every winter Friday night, plus free veteran counseling through',
                            'Hospedamos a 12–13 hombres sin hogar cada viernes de invierno, además de consejería gratuita para veteranos con'
                        ) ?>
                        <a href="<?= htmlspecialchars($WOODSON_SITE['gwfw_url']) ?>" target="_blank" rel="noopener">God’s Word for Warriors</a>.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-header">
            <div class="section-header-copy">
                <span class="eyebrow"><?= w_t('Life Together', 'Vida en Comunidad') ?></span>
                <h2 class="section-title"><?= w_t('Upcoming Gatherings & Ongoing Rhythms', 'Próximas Reuniones y Actividades') ?></h2>
                <p class="section-lead">
                    <?= w_t(
                        'A few of the weekly and monthly gatherings happening around the building. Everyone is welcome at all of them.',
                        'Algunas de las reuniones semanales y mensuales en nuestro edificio. Todos son bienvenidos a participar.'
                    ) ?>
                </p>
            </div>
            <a class="btn btn-outline" href="events.php"><?= w_t('See What’s Coming Up &rarr;', 'Ver Calendario Completo &rarr;') ?></a>
        </div>

        <div class="grid-3">
            <article class="card">
                <div class="card-media">
                    <img src="https://images.squarespace-cdn.com/content/v1/5dae04b9a24bbc53594ba819/1789173214482-FXJ6X3OJXMEME3W506I0/Ladies+Bible+Class.png?format=750w" alt="Ladies Bible Class" loading="lazy">
                </div>
                <div class="card-body">
                    <span class="meta-tag" style="align-self:flex-start; margin-bottom:0.65rem;"><?= w_t('Wednesdays · 10:00 – 11:00 AM', 'Miércoles · 10:00 – 11:00 AM') ?></span>
                    <h3 class="card-title"><?= w_t('Ladies Morning Bible Class', 'Clase Bíblica de Damas') ?></h3>
                    <p style="font-size:0.96rem; color:var(--ink-soft);">
                        <?= w_t(
                            'Women of all ages gather every Wednesday morning (September through April) in the <strong>Fireside Room</strong> to study Scripture and pray together.',
                            'Mujeres de todas las edades se reúnen cada miércoles por la mañana (septiembre a abril) en el <strong>Salón Fireside</strong> para estudiar la Biblia y orar juntas.'
                        ) ?>
                    </p>
                    <div class="card-footer">
                        <a href="http://www.google.com/calendar/event?action=TEMPLATE&amp;text=Ladies%20Bible%20Class&amp;dates=20261216T160000Z/20261216T170000Z" target="_blank" rel="noopener"><?= w_t('Add to Google Calendar &rarr;', 'Agregar al Calendario &rarr;') ?></a>
                    </div>
                </div>
            </article>

            <article class="card">
                <div class="card-media">
                    <img src="https://images.squarespace-cdn.com/content/v1/5dae04b9a24bbc53594ba819/1789173590678-TBREXGBPVRZ2H8CXU4NM/Dorcas+Sewing.png?format=750w" alt="Dorcas Sewing Ministry" loading="lazy">
                </div>
                <div class="card-body">
                    <span class="meta-tag meta-tag-clay" style="align-self:flex-start; margin-bottom:0.65rem;"><?= w_t('1st, 3rd & 5th Tuesdays · 10 AM – Noon', '1.º, 3.º y 5.º Martes · 10 AM – 12 PM') ?></span>
                    <h3 class="card-title"><?= w_t('Dorcas Sewing Ministry', 'Ministerio de Costura Dorcas') ?></h3>
                    <p style="font-size:0.96rem; color:var(--ink-soft);">
                        <?= w_t(
                            'No sewing experience needed! Women gather in the <strong>Dorcas Sewing Room</strong> to cut, press, and sew children’s clothing and blankets for Healing Hands.',
                            '¡No se necesita experiencia en costura! Las damas se reúnen en el <strong>Salón Dorcas</strong> para preparar ropa infantil y cobijas para Healing Hands.'
                        ) ?>
                    </p>
                    <div class="card-footer">
                        <a href="http://www.google.com/calendar/event?action=TEMPLATE&amp;text=Dorcas%20Sewing%20Ministry&amp;dates=20261215T160000Z/20261215T170000Z" target="_blank" rel="noopener"><?= w_t('Add to Google Calendar &rarr;', 'Agregar al Calendario &rarr;') ?></a>
                    </div>
                </div>
            </article>

            <article class="card">
                <div class="card-media">
                    <img src="https://images.squarespace-cdn.com/content/v1/5dae04b9a24bbc53594ba819/1792602605040-0A20QIZHKDX3L83RMOTQ/Youth+Group+Family+Devo.png?format=750w" alt="Youth Group Family Devo" loading="lazy">
                </div>
                <div class="card-body">
                    <span class="meta-tag meta-tag-cedar" style="align-self:flex-start; margin-bottom:0.65rem;"><?= w_t('Monthly Sundays · 6:00 – 7:00 PM', 'Domingos Mensuales · 6:00 – 7:00 PM') ?></span>
                    <h3 class="card-title"><?= w_t('Youth Group Family Devo', 'Devocional Familiar de Jóvenes') ?></h3>
                    <p style="font-size:0.96rem; color:var(--ink-soft);">
                        <?= w_t(
                            'Teens and parents gather right after Sunday evening worship in the <strong>Teen Room</strong> for singing, devotionals, food, and encouragement.',
                            'Jóvenes y padres se reúnen justo después del servicio dominical de la tarde en el <strong>Salón Juvenil</strong> para cantar, compartir un devocional y convivir.'
                        ) ?>
                    </p>
                    <div class="card-footer">
                        <a href="http://www.google.com/calendar/event?action=TEMPLATE&amp;text=Youth%20Group%20Family%20Devo&amp;dates=20270125T000000Z/20270125T010000Z" target="_blank" rel="noopener"><?= w_t('Add to Google Calendar &rarr;', 'Agregar al Calendario &rarr;') ?></a>
                    </div>
                </div>
            </article>
        </div>
    </div>
</section>

<section class="section section-tight" style="padding-top: 0;">
    <div class="container">
        <div class="photo-mosaic" aria-label="<?= w_t('Snapshots around Woodson Chapel', 'Momentos en Woodson Chapel') ?>">
            <figure>
                <img src="assets/img/preschool-care.jpg" alt="Preschool Bible class" loading="lazy">
                <figcaption><?= w_t('Loving nursery & preschool teachers', 'Maestras cariñosas en preescolar') ?></figcaption>
            </figure>
            <figure>
                <img src="https://images.squarespace-cdn.com/content/v1/5dae04b9a24bbc53594ba819/1579886354926-K7IDJUAD7YI8I4OA5E64/room+in+the+inn.jpg?format=750w" alt="Room in the Inn" loading="lazy">
                <figcaption><?= w_t('Room in the Inn winter hospitality', 'Hospitalidad invernal en Room in the Inn') ?></figcaption>
            </figure>
            <figure>
                <img src="https://images.squarespace-cdn.com/content/v1/5dae04b9a24bbc53594ba819/6e6b7cde-0f4e-4c5a-bee2-88462b75825a/Panama+2.jpg?format=750w" alt="Panama mission" loading="lazy">
                <figcaption><?= w_t('12 Domestic & Global Mission Works', '12 Obras Misioneras Locales y Globales') ?></figcaption>
            </figure>
            <figure>
                <img src="https://images.squarespace-cdn.com/content/v1/5dae04b9a24bbc53594ba819/e2f3cd1c-3c5d-4c24-abc9-75272a53cc7e/caroling1.jpg?format=750w" alt="Caroling" loading="lazy">
                <figcaption><?= w_t('Generations serving & caroling together', 'Generaciones sirviendo y cantando juntas') ?></figcaption>
            </figure>
        </div>
    </div>
</section>

<?php
woodson_render_footer();
