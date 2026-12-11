<?php
require_once __DIR__ . '/partials/layout.php';

woodson_render_header(
    'classes',
    w_t('Bible Classes for Every Age', 'Clases Bíblicas para Todas las Edades'),
    w_t(
        'Bible classes at Woodson Chapel for children (WCKids), 5th & 6th graders (Club 56), teens (WCYG), college & young adults (CAYAC), and adults.',
        'Clases bíblicas en Woodson Chapel para niños (WCKids), 5.º y 6.º grado (Club 56), jóvenes (WCYG), universitarios (CAYAC) y adultos.'
    )
);
?>

<section class="page-masthead">
    <div class="container masthead-grid">
        <div>
            <span class="eyebrow"><?= w_t('Sundays 10:15 AM · Wednesdays 7:00 PM', 'Domingos 10:15 AM · Miércoles 7:00 PM') ?></span>
            <h1 class="page-title"><?= w_t('A class for everyone in your car.', 'Una clase para cada miembro de su familia.') ?></h1>
            <p class="page-subtitle">
                <?= w_t(
                    'After Sunday morning worship, we split into Bible classes for every age. Class sizes vary, so you can always find somewhere you’re comfortable, from the nursery to the auditorium.',
                    'Después de la adoración dominical, tenemos clases bíblicas para todas las edades. El tamaño de nuestras clases varía para que siempre encuentre un lugar donde sentirse cómodo.'
                ) ?>
            </p>
        </div>
        <div class="masthead-aside">
            <span class="eyebrow eyebrow-slate" style="margin-bottom:0.3rem;"><?= w_t('Jump to', 'Ir a') ?></span>
            <ul class="footer-links" style="font-size:0.96rem;">
                <li><a href="#wckids"><?= w_t('Children (WCKids)', 'Niños (WCKids)') ?></a></li>
                <li><a href="#club56"><?= w_t('5th & 6th Grade (Club 56)', '5.º y 6.º Grado (Club 56)') ?></a></li>
                <li><a href="#wcyg"><?= w_t('Youth Group (WCYG)', 'Grupo de Jóvenes (WCYG)') ?></a></li>
                <li><a href="#cayac"><?= w_t('College & Young Adult (CAYAC)', 'Universitarios y Jóvenes (CAYAC)') ?></a></li>
                <li><a href="#adult-classes"><?= w_t('Adult Education', 'Educación para Adultos') ?></a></li>
            </ul>
        </div>
    </div>
</section>

<section class="section" id="wckids">
    <div class="container">
        <div class="grid-2" style="align-items:center; margin-bottom:2.5rem;">
            <div>
                <span class="eyebrow"><?= w_t('Children’s Ministry · WCKids', 'Ministerio Infantil · WCKids') ?></span>
                <h2 class="section-title"><?= w_t('Center-based learning that helps kids grow spiritually', 'Aprendizaje por centros para crecer espiritualmente') ?></h2>
                <p>
                    <?= w_t(
                        'Each Sunday, an event from the Bible is told in an engaging way through skits, blacklight drawings, puppets, and even campfire scenes. Over a three-year scope and sequence, children are guided through the story of God’s love from Genesis to Revelation.',
                        'Cada domingo contamos una historia bíblica de manera dinámica con dramatizaciones, títeres, dibujos con luz negra y fogatas. En un ciclo de tres años, los niños recorren la historia del amor de Dios desde Génesis hasta Apocalipsis.'
                    ) ?>
                </p>
                <p style="color:var(--ink-soft);">
                    <?= w_t(
                        '“And Jesus increased in wisdom and in stature and in favor with God and man.” <em>Luke 2:52</em>',
                        '“Y Jesús crecía en sabiduría y en estatura, y en gracia para con Dios y los hombres.” <em>Lucas 2:52</em>'
                    ) ?>
                </p>
            </div>
            <div style="border-radius:var(--radius-lg); overflow:hidden; border:1px solid var(--rule);">
                <img src="assets/img/kids-bible-table.jpg" alt="WCKids Bible table" loading="lazy">
            </div>
        </div>

        <div class="grid-4">
            <div class="care-item">
                <span class="meta-tag" style="margin-bottom:0.6rem;"><?= w_t('Story', 'Historia') ?></span>
                <h3><?= w_t('Storytime Center', 'Centro de Historias') ?></h3>
                <p style="font-size:0.94rem; color:var(--ink-soft);"><?= w_t('The week’s Bible event comes alive through skits, puppets, blacklight art, and campfire scenes where stories are reviewed and treasured.', 'La historia bíblica semanal cobra vida mediante dramatizaciones, títeres, arte y escenas alrededor de la fogata.') ?></p>
            </div>
            <div class="care-item">
                <span class="meta-tag meta-tag-cedar" style="margin-bottom:0.6rem;"><?= w_t('Discover', 'Descubrir') ?></span>
                <h3><?= w_t('Science Center', 'Centro de Ciencia') ?></h3>
                <p style="font-size:0.94rem; color:var(--ink-soft);"><?= w_t('It’s true: God and science can co-exist! Hands-on activities teach Christian evidences and make the Storytime lesson concrete.', '¡Dios y la ciencia van de la mano! Actividades prácticas enseñan evidencias cristianas que refuerzan la lección.') ?></p>
            </div>
            <div class="care-item">
                <span class="meta-tag meta-tag-clay" style="margin-bottom:0.6rem;"><?= w_t('Move', 'Moverse') ?></span>
                <h3><?= w_t('Game Center', 'Centro de Juegos') ?></h3>
                <p style="font-size:0.94rem; color:var(--ink-soft);"><?= w_t('Bible class doesn’t mean sitting still the whole time. Active learners review the lesson through games that get them moving.', 'Los niños activos repasan lo aprendido mediante juegos dinámicos mientras se divierten.') ?></p>
            </div>
            <div class="care-item">
                <span class="meta-tag" style="margin-bottom:0.6rem;"><?= w_t('Create', 'Crear') ?></span>
                <h3><?= w_t('Craft Center', 'Centro de Manualidades') ?></h3>
                <p style="font-size:0.94rem; color:var(--ink-soft);"><?= w_t('Students make a craft that helps them remember the lesson and gives them a chance to show off their originality.', 'Cada alumno crea una manualidad que le ayuda a recordar la lección bíblica y expresar su creatividad.') ?></p>
            </div>
        </div>

        <div class="grid-2" style="margin-top:2.25rem;">
            <div class="counselor-box">
                <span class="eyebrow eyebrow-slate"><?= w_t('Sunday Evenings · 5:00 PM', 'Domingos por la Tarde · 5:00 PM') ?></span>
                <h3 style="font-size:1.4rem;"><?= w_t('Children’s Bible Hour', 'Hora Bíblica Infantil') ?></h3>
                <p style="font-size:0.96rem; color:var(--ink-soft);">
                    <?= w_t(
                        'Each month has a theme and memory verse. After a group worship time with a short devotional, singing, Bible reading, and prayer, kids go to their class by age: <strong>Ages 3 through Kindergarten</strong> and <strong>1st & 2nd Grade</strong>.',
                        'Cada mes tiene un tema y versículo para memorizar. Después de un tiempo grupal de cantos, devocional, lectura y oración, los niños pasan a sus salones: <strong>3 años a Kínder</strong> y <strong>1.º y 2.º Grado</strong>.'
                    ) ?>
                </p>
            </div>
            <div class="counselor-box" style="border-top-color:var(--clay);">
                <div class="counselor-header">
                    <img src="https://images.squarespace-cdn.com/content/v1/5dae04b9a24bbc53594ba819/d494523f-d16c-4499-bc75-9675b801a6b0/Screenshot_20230206_100703.png?format=500w" alt="Tammy Hackett" loading="lazy">
                    <div>
                        <span class="eyebrow" style="margin-bottom:0.15rem;"><?= w_t('Meet Ms. Tammy', 'Conozca a Tammy') ?></span>
                        <h3 style="margin:0; font-size:1.35rem;">Tammy Hackett</h3>
                    </div>
                </div>
                <p style="font-size:0.96rem; color:var(--ink-soft);">
                    <?= w_t(
                        '“Our mission is to have children learn about the Word, grow in the Word, and then share it with others. Woodson Chapel has been my home for over thirty years, and our students are loved and supported by the whole congregation.”',
                        '“Nuestra misión es que los niños aprendan la Palabra, crezcan en ella y la compartan con otros. Woodson Chapel ha sido mi hogar por más de treinta años, y toda la congregación ama y apoya a nuestros niños.”'
                    ) ?>
                </p>
                <a class="btn btn-primary btn-sm" href="mailto:tammy@woodsonchapel.com"><?= w_t('Email Ms. Tammy', 'Escribir a Tammy') ?></a>
            </div>
        </div>
    </div>
</section>

<section class="section section-alt" id="club56">
    <div class="container grid-2" style="align-items:center;">
        <div style="border-radius:var(--radius-lg); overflow:hidden; border:1px solid var(--rule);">
            <img src="https://images.squarespace-cdn.com/content/v1/5dae04b9a24bbc53594ba819/1590600675008-US38NMDOXK7DMVNAUMJH/IMG_0222.jpg?format=1000w" alt="Club 56" loading="lazy">
        </div>
        <div>
            <span class="eyebrow"><?= w_t('5th & 6th Grade', '5.º y 6.º Grado') ?></span>
            <h2 class="section-title">Club 56</h2>
            <p>
                <?= w_t(
                    'Fifth and sixth graders are often ready for a more mature curriculum that goes past basic Bible stories into practical application. Club 56 studies Christian evidences, Creation vs. Evolution, and Christian values to help students build and keep their faith.',
                    'Los alumnos de 5.º y 6.º grado están listos para un currículo más maduro con aplicación práctica. Club 56 estudia evidencias cristianas, Creación vs. Evolución y valores bíblicos para fortalecer su fe diaria.'
                ) ?>
            </p>
            <p style="color:var(--ink-soft);">
                <?= w_t(
                    'They also serve and play together: Room in the Inn, the trampoline park, a Christmas lights tour, laser tag, and restaurant outings. We would love for your 5th or 6th grader to join us!',
                    'También sirven y conviven juntos en Room in the Inn, parques de trampolines, recorridos de luces navideñas, laser tag y salidas a cenar.'
                ) ?>
            </p>
            <a class="btn btn-primary" href="mailto:dcalendine@hotmail.com"><?= w_t('Email Chad & Dayla Calendine', 'Escribir a Chad y Dayla Calendine') ?></a>
        </div>
    </div>
</section>

<section class="section" id="wcyg">
    <div class="container">
        <div class="section-header">
            <div class="section-header-copy">
                <span class="eyebrow"><?= w_t('Middle & High School', 'Secundaria y Preparatoria') ?></span>
                <h2 class="section-title"><?= w_t('Woodson Chapel Youth Group', 'Grupo de Jóvenes de Woodson Chapel') ?></h2>
                <p class="section-lead">
                    <?= w_t(
                        'Teen Bible studies, monthly Family Devos in the Teen Room after Sunday evening worship, fall retreats, the DEEP conference, and the yearly Mystery Trip.',
                        'Estudios bíblicos juveniles, devocionales familiares mensuales después del servicio dominical, retiros de otoño, conferencia DEEP y el viaje sorpresa anual.'
                    ) ?>
                </p>
            </div>
            <a class="btn btn-slate" href="<?= htmlspecialchars($WOODSON_SITE['wcyg_calendar_url']) ?>" target="_blank" rel="noopener"><?= w_t('WCYG Google Calendar', 'Calendario de WCYG') ?></a>
        </div>
        <div class="photo-mosaic">
            <figure><img src="https://images.squarespace-cdn.com/content/v1/5dae04b9a24bbc53594ba819/f04a2cfb-437a-4cb4-916c-664bd785f7fe/Woodson+Chapel+YM-fall+retreat+2022-46356012484.jpg?format=750w" alt="Fall Retreat" loading="lazy"><figcaption><?= w_t('Fall Retreat', 'Retiro de Otoño') ?></figcaption></figure>
            <figure><img src="https://images.squarespace-cdn.com/content/v1/5dae04b9a24bbc53594ba819/0bc30c87-3cc6-496a-a5bc-72e9186407af/Mystery+Trip.jpg?format=750w" alt="Mystery Trip" loading="lazy"><figcaption><?= w_t('Mystery Trip', 'Viaje Sorpresa') ?></figcaption></figure>
            <figure><img src="https://images.squarespace-cdn.com/content/v1/5dae04b9a24bbc53594ba819/a70eb3d9-feb5-4831-8fa4-df8e97c77aa8/Woodson+Chapel+YM-mystery+trip+2022-41495397581.jpg?format=750w" alt="Youth trip" loading="lazy"><figcaption><?= w_t('Friends for life', 'Amigos para toda la vida') ?></figcaption></figure>
            <figure><img src="https://images.squarespace-cdn.com/content/v1/5dae04b9a24bbc53594ba819/2c527e43-a0c9-47f9-8dd8-baf54b22da1d/teens.jpg?format=750w" alt="Teens" loading="lazy"><figcaption><?= w_t('Sunday & Wednesday classes', 'Clases domingos y miércoles') ?></figcaption></figure>
        </div>
    </div>
</section>

<section class="section section-alt" id="cayac">
    <div class="container grid-2" style="align-items:center;">
        <div>
            <span class="eyebrow"><?= w_t('College And Young Adult Class', 'Clase de Universitarios y Jóvenes Adultos') ?></span>
            <h2 class="section-title">CAYAC</h2>
            <p>
                <?= w_t(
                    'We’re students in and out of Nashville and young adults working and living life. We meet twice a week in class to study the Bible directly and intentionally. We’re a praying group that treasures visitors and newcomers, and we love open discussion and sharing needs.',
                    'Somos estudiantes universitarios y jóvenes adultos en Nashville. Nos reunimos dos veces por semana para estudiar la Biblia con intención, orar unos por otros y dar una cálida bienvenida a cada visitante.'
                ) ?>
            </p>
            <p style="color:var(--ink-soft);">
                <?= w_t(
                    'Every Wednesday we get together for dinner and laughter, and as a class we help our homeless neighbors through Room in the Inn. Come join us on a Sunday morning!',
                    'Cada miércoles nos reunimos a cenar y convivir, y como clase servimos a personas sin hogar mediante Room in the Inn. ¡Acompáñenos este domingo!'
                ) ?>
            </p>
            <p style="font-family:var(--font-serif); font-style:italic; font-size:1.1rem;"><?= w_t('“Whatever you do, do all to the glory of God.” 1 Corinthians 10:31', '“Hacedlo todo para la gloria de Dios.” 1 Corintios 10:31') ?></p>
            <div class="counselor-header" style="margin-top:1.25rem;">
                <img src="https://images.squarespace-cdn.com/content/v1/5dae04b9a24bbc53594ba819/1658948727810-3K5HQ4T482RDGICF6HW6/GregAdams1.jpg?format=500w" alt="Greg Adams" loading="lazy">
                <div>
                    <strong>Greg Adams</strong><br>
                    <span style="font-size:0.92rem; color:var(--ink-soft);"><?= w_t('CAYAC Minister since 2014', 'Ministro de CAYAC desde 2014') ?></span><br>
                    <a href="mailto:cardinals.vols@gmail.com" style="font-size:0.92rem; font-weight:600;"><?= w_t('Email Greg &rarr;', 'Escribir a Greg &rarr;') ?></a>
                </div>
            </div>
        </div>
        <div style="border-radius:var(--radius-lg); overflow:hidden; border:1px solid var(--rule);">
            <img src="https://images.squarespace-cdn.com/content/v1/5dae04b9a24bbc53594ba819/d3a8a741-2edf-4189-9674-9211c63cebcb/IMG_0424.jpg?format=1000w" alt="CAYAC" loading="lazy">
        </div>
    </div>
</section>

<section class="section" id="adult-classes">
    <div class="container">
        <div class="section-header">
            <div class="section-header-copy">
                <span class="eyebrow"><?= w_t('Adult Education', 'Educación para Adultos') ?></span>
                <h2 class="section-title"><?= w_t('Experienced teachers, plenty of options', 'Maestros con experiencia y varias opciones') ?></h2>
                <p class="section-lead">
                    <?= w_t(
                        'One of Woodson Chapel’s strengths is the number of experienced teachers who volunteer to lead our adult classes. Pick a room below and come on in, no sign-up needed.',
                        'Una de las fortalezas de Woodson Chapel es la experiencia de nuestros maestros voluntarios. Elija un salón y pase adelante, sin necesidad de inscripción.'
                    ) ?>
                </p>
            </div>
        </div>

        <div class="room-directory">
            <div class="room-row room-row-head">
                <span><?= w_t('Class', 'Clase') ?></span><span><?= w_t('Where', 'Ubicación') ?></span><span><?= w_t('Room', 'Salón') ?></span>
            </div>
            <div class="room-row"><strong><?= w_t('Young Marrieds & Young Professionals', 'Matrimonios y Profesionistas Jóvenes') ?></strong><span><?= w_t('South Wing, 2nd Floor', 'Ala Sur, 2.º Piso') ?></span><span class="room-badge">#200S</span></div>
            <div class="room-row"><strong><?= w_t('International Class', 'Clase Internacional') ?></strong><span><?= w_t('South Wing, 2nd Floor', 'Ala Sur, 2.º Piso') ?></span><span class="room-badge">#202S</span></div>
            <div class="room-row"><strong><?= w_t('Families Class', 'Clase de Familias') ?></strong><span><?= w_t('South Wing, 2nd Floor', 'Ala Sur, 2.º Piso') ?></span><span class="room-badge">#204S</span></div>
            <div class="room-row"><strong><?= w_t('Auditorium Class', 'Clase del Auditorio') ?></strong><span><?= w_t('Main Floor', 'Planta Baja') ?></span><span class="room-badge"><?= w_t('Main Auditorium', 'Auditorio Principal') ?></span></div>
            <div class="room-row"><strong><?= w_t('Fellowship Room Class', 'Clase del Salón de Comunión') ?></strong><span><?= w_t('Main Floor', 'Planta Baja') ?></span><span class="room-badge"><?= w_t('South Fellowship Room', 'Salón de Comunión Sur') ?></span></div>
            <div class="room-row"><strong><?= w_t('Fireside Room Class', 'Clase del Salón Fireside') ?></strong><span><?= w_t('Main Floor', 'Planta Baja') ?></span><span class="room-badge"><?= w_t('South Fireside Room', 'Salón Fireside Sur') ?></span></div>
            <div class="room-row"><strong><?= w_t('Ladies Bible Study', 'Estudio Bíblico de Damas') ?></strong><span><?= w_t('Wednesday mornings & evenings, September to May', 'Miércoles mañana y noche, septiembre a mayo') ?></span><span class="room-badge"><?= w_t('South Fireside Room', 'Salón Fireside Sur') ?></span></div>
        </div>
        <p style="margin-top:1rem; font-size:0.94rem; color:var(--ink-soft);">
            <?= w_t('Questions about adult classes? Email deacon', '¿Preguntas sobre las clases de adultos? Escriba al diácono') ?> <a href="mailto:Jasonmathews74@gmail.com">Jason Mathews</a>.
        </p>
    </div>
</section>

<?php
woodson_render_footer();
