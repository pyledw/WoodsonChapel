<?php
require_once __DIR__ . '/partials/layout.php';

woodson_render_header(
    'visit',
    w_t('About Us, Purpose & Plan a Visit', 'Nosotros, Propósito y Planee su Visita'),
    w_t(
        'Learn who we are, our biblical purpose, what to expect on Sunday morning, and how to plan your first visit to Woodson Chapel Church of Christ in Nashville, TN.',
        'Conozca quiénes somos, nuestro propósito bíblico, qué esperar el domingo por la mañana y cómo planear su primera visita a Woodson Chapel en Nashville, TN.'
    )
);
?>

<section class="page-masthead">
    <div class="container masthead-grid">
        <div>
            <span class="eyebrow"><?= w_t('Who We Are & First-Time Guests', 'Quiénes Somos y Visitantes') ?></span>
            <h1 class="page-title"><?= w_t('We’d love to welcome you home this Sunday.', 'Nos encantaría darle la bienvenida este domingo.') ?></h1>
            <p class="page-subtitle">
                <?= w_t(
                    'Making that first visit to a new church can come with some apprehension—so here is an honest look at who we are, what we believe, and exactly what Sunday morning feels like at 5800 Edmondson Pike.',
                    'Visitar una iglesia nueva por primera vez puede generar preguntas; aquí le compartimos con claridad quiénes somos, qué creemos y cómo es un domingo por la mañana en 5800 Edmondson Pike.'
                ) ?>
            </p>
        </div>
        <div class="masthead-aside">
            <span class="eyebrow eyebrow-slate" style="margin-bottom:0.3rem;"><?= w_t('This Sunday', 'Este Domingo') ?></span>
            <p style="font-size:0.96rem; margin-bottom:0.75rem;">
                <strong><?= w_t('Worship:', 'Adoración:') ?></strong> 9:00 AM &amp; 5:00 PM<br>
                <strong><?= w_t('Bible Class:', 'Clase Bíblica:') ?></strong> 10:15 AM (<?= w_t('Wednesdays 7:00 PM', 'Miércoles 7:00 PM') ?>)<br>
                <strong><?= w_t('Dress:', 'Vestimenta:') ?></strong> <?= w_t('Casual — everyone is welcome!', 'Casual — ¡todos son bienvenidos!') ?>
            </p>
            <div style="display:flex; flex-wrap:wrap; gap:0.5rem; margin-top:0.2rem;">
                <a class="btn btn-primary btn-sm" href="visitors.php"><?= w_t('Visitor Connection Card', 'Tarjeta de Conexión') ?></a>
                <a class="btn btn-outline btn-sm" href="#plan-visit"><?= w_t('Say Hello Ahead of Time', 'Avísenos que Viene') ?></a>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-header">
            <div class="section-header-copy">
                <span class="eyebrow"><?= w_t('Hebrews 10:25', 'Hebreos 10:25') ?></span>
                <h2 class="section-title"><?= w_t('What to Expect When You Walk In', 'Qué Esperar al Llegar') ?></h2>
                <p class="section-lead">
                    <?= w_t(
                        'Each Sunday we gather to encourage one another and worship God. Here is what you’ll experience from the parking lot to Bible class.',
                        'Cada domingo nos reunimos para animarnos unos a otros y adorar a Dios. Esto es lo que encontrará desde la entrada hasta la clase bíblica.'
                    ) ?>
                </p>
            </div>
        </div>

        <div class="grid-2">
            <div class="card">
                <div class="card-body">
                    <span class="meta-tag meta-tag-clay" style="align-self:flex-start; margin-bottom:0.65rem;"><?= w_t('01 · At the Doors', '01 · En la Entrada') ?></span>
                    <h3 class="card-title"><?= w_t('Friendly Faces (Without Being Singled Out)', 'Rostros Amables (Sin Sentirse Señalado)') ?></h3>
                    <p style="color:var(--ink-soft);">
                        <?= w_t(
                            'We want to be the friendliest church around, and we love welcoming guests into our church home every week. You will be greeted with a smile and a handshake, and our <strong>Welcome Center</strong> is right inside if you’d like to pick up information about Woodson Chapel. Do not worry about being embarrassed—we will not have you stand or single you out. However, you may have someone ask you to lunch!',
                            'Nos encanta recibir a nuestros invitados cada semana con una sonrisa y un saludo cordial. Contamos con un <strong>Centro de Bienvenida</strong> para brindarle información. No se preocupe por pasar vergüenza: no le pediremos ponerse de pie ni le señalaremos. ¡Eso sí, alguien podría invitarle a almorzar!'
                        ) ?>
                    </p>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <span class="meta-tag" style="align-self:flex-start; margin-bottom:0.65rem;"><?= w_t('02 · 9:00 AM Assembly', '02 · Servicio 9:00 AM') ?></span>
                    <h3 class="card-title"><?= w_t('God-Honoring A Cappella Worship', 'Adoración a Capella que Honra a Dios') ?></h3>
                    <p style="color:var(--ink-soft);">
                        <?= w_t(
                            'We worship for an audience of One, seeking to be the worshippers God desires (John 4:23–24). In our gatherings you will experience passionate <strong>a cappella singing</strong>, public prayers, Bible reading, a message from God’s Word applicable to your life, and time set aside every first day of the week to honor Jesus through the <strong>Lord’s Supper</strong>. Members also contribute financially—guests are never expected to give.',
                            'Adoramos para honrar a Dios en espíritu y verdad (Juan 4:23–24). En nuestras reuniones experimentará <strong>canto a capella</strong>, oraciones, lectura bíblica, un mensaje práctico de la Palabra de Dios y la <strong>Cena del Señor</strong> cada primer día de la semana. Los miembros ofrendan para la obra del Señor; nunca se espera que los invitados den.'
                        ) ?>
                    </p>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <span class="meta-tag meta-tag-cedar" style="align-self:flex-start; margin-bottom:0.65rem;"><?= w_t('03 · 10:15 AM Study', '03 · Estudio 10:15 AM') ?></span>
                    <h3 class="card-title"><?= w_t('Meaningful Bible Classes for Every Age', 'Clases Bíblicas para Todas las Edades') ?></h3>
                    <p style="color:var(--ink-soft);">
                        <?= w_t(
                            'After worshiping together, we divide into Bible classes geared toward deeper study of God’s Word. Our children’s classes are taught by qualified, loving teachers who ignite kids’ curiosity about Jesus, while our teen, college, and adult classes dig deeply into the treasures of Scripture.',
                            'Después de adorar juntos, nos dividimos en clases bíblicas para profundizar en la Palabra de Dios. Nuestras clases infantiles cuentan con maestros amables que despiertan la curiosidad de los niños por Dios, y nuestras clases de adultos ofrecen un estudio profundo de las Escrituras.'
                        ) ?>
                    </p>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <span class="meta-tag" style="align-self:flex-start; margin-bottom:0.65rem;"><?= w_t('04 · Walking Into Your Week', '04 · Para su Semana') ?></span>
                    <h3 class="card-title"><?= w_t('An Edifying Experience', 'Una Experiencia Edificante') ?></h3>
                    <p style="color:var(--ink-soft);">
                        <?= w_t(
                            'At the end of our gathering, we want everyone to feel truly edified—encouraged, challenged, and committed to following Jesus with zeal throughout the coming week.',
                            'Al concluir nuestra reunión, deseamos que cada persona salga verdaderamente edificada: animada, desafiada y comprometida a seguir a Jesús durante toda la semana.'
                        ) ?>
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section section-alt">
    <div class="container">
        <div class="grid-2" style="align-items:center; margin-bottom: 2.75rem;">
            <div>
                <span class="eyebrow"><?= w_t('Our Conviction & Purpose', 'Nuestra Convicción y Propósito') ?></span>
                <h2 class="section-title"><?= w_t('Followers of Jesus Committed to Scripture', 'Seguidores de Jesús Comprometidos con la Biblia') ?></h2>
                <p>
                    <?= w_t(
                        'We are followers of Jesus Christ committed to the sole authority that we find in the Bible. We believe that salvation comes by grace through faith, repentance, and baptism by immersion for the remission of sins.',
                        'Somos seguidores de Jesucristo comprometidos con la autoridad exclusiva de la Biblia. Creemos que la salvación viene por gracia mediante la fe, el arrepentimiento y el bautismo por inmersión para el perdón de los pecados.'
                    ) ?>
                </p>
                <p style="color:var(--ink-soft);">
                    <?= w_t(
                        'Our overarching purpose is simple: <strong>Glorify God</strong>. In everything we do we want to show God to be great—which is why God created the world in general (Psalm 19:1–6) and the church in particular (Ephesians 3:21).',
                        'Nuestro propósito principal es sencillo: <strong>Glorificar a Dios</strong>. En todo lo que hacemos queremos mostrar la grandeza de Dios (Salmo 19:1–6; Efesios 3:21).'
                    ) ?>
                </p>
            </div>
            <div style="border-radius:var(--radius-lg); overflow:hidden; border:1px solid var(--rule);">
                <img src="https://images.squarespace-cdn.com/content/v1/5dae04b9a24bbc53594ba819/1579676839090-911WG9FR746Z4VTTYWLY/couch.jpg?format=1000w" alt="Woodson Chapel" loading="lazy">
            </div>
        </div>

        <div class="grid-3">
            <div class="care-item">
                <span class="eyebrow eyebrow-slate"><?= w_t('Luke 6:40 · Luke 9:23 · 1 John 2:3', 'Lucas 6:40 · Lucas 9:23 · 1 Juan 2:3') ?></span>
                <h3><?= w_t('Being Disciples', 'Ser Discípulos') ?></h3>
                <p style="font-size:0.96rem; color:var(--ink-soft);">
                    <?= w_t(
                        'God receives glory when we become fully devoted followers of His Son. A disciple follows Jesus with the goal of becoming like our Leader—denying ourselves and obeying Jesus’ teachings out of love and a desire to know Him deeply (Luke 6:46).',
                        'Dios recibe gloria cuando somos seguidores devotos de Su Hijo. Un discípulo sigue a Jesús buscando parecerse a Él, negándose a sí mismo y obedeciendo Sus enseñanzas por amor.'
                    ) ?>
                </p>
            </div>

            <div class="care-item">
                <span class="eyebrow eyebrow-slate"><?= w_t('Mark 16:15–16 · Matthew 28:18–20', 'Marcos 16:15–16 · Mateo 28:18–20') ?></span>
                <h3><?= w_t('Making Disciples', 'Hacer Discípulos') ?></h3>
                <p style="font-size:0.96rem; color:var(--ink-soft);">
                    <?= w_t(
                        'Disciples bring others into a relationship with Jesus. We make disciples by teaching the good news of Jesus—and when people believe this story, they become disciples through baptism and observing all Jesus taught.',
                        'Los discípulos llevan a otros a una relación con Jesús. Hacemos discípulos enseñando las buenas nuevas de Cristo para que, al creer, sean bautizados y guarden Sus enseñanzas.'
                    ) ?>
                </p>
            </div>

            <div class="care-item">
                <span class="eyebrow eyebrow-slate"><?= w_t('Acts 10:38 · Matthew 5:13–16', 'Hechos 10:38 · Mateo 5:13–16') ?></span>
                <h3><?= w_t('Making a Difference', 'Hacer la Diferencia') ?></h3>
                <p style="font-size:0.96rem; color:var(--ink-soft);">
                    <?= w_t(
                        'A disciple lives to continue the ministry of Jesus as His hands and feet today. Everywhere Jesus went He made a difference in people’s lives; we follow His example through good works so neighbors experience God’s love.',
                        'Un discípulo continúa el ministerio de Jesús como Sus manos y pies hoy, haciendo buenas obras para que nuestros vecinos vean y experimenten el amor transformador de Dios.'
                    ) ?>
                </p>
            </div>
        </div>
    </div>
</section>

<section class="section" id="plan-visit">
    <div class="container">
        <div class="grid-2" style="align-items: start;">
            <div class="visit-form-card">
                <div style="display:flex; justify-content:space-between; align-items:baseline; gap:1rem; flex-wrap:wrap; margin-bottom:0.5rem;">
                    <span class="eyebrow" style="margin-bottom:0;"><?= w_t('Let Us Know You’re Coming', 'Avísenos que Viene') ?></span>
                    <a href="visitors.php" style="font-size:0.9rem; font-weight:600;">
                        <?= w_t('Here today? Fill out our Digital Visitor Connection Card &rarr;', '¿Nos visita hoy? Llene nuestra Tarjeta de Conexión &rarr;') ?>
                    </a>
                </div>
                <h2 style="font-size:1.85rem; margin-bottom:0.5rem;"><?= w_t('Say Hello Before Sunday', 'Salúdenos Antes del Domingo') ?></h2>
                <p style="color:var(--ink-soft); font-size:0.97rem; margin-bottom:1.35rem;">
                    <?= w_t(
                        'Want someone to meet you at the entrance, help you find nursery or kids’ check-in, or point you to an adult class? Send a quick note directly to our church office or use our online guest card.',
                        '¿Desea que alguien le reciba en la entrada, le ayude a ubicar las clases para sus hijos o le muestre la Clase Internacional? Envíenos un mensaje breve o llene el formulario familiar.'
                    ) ?>
                </p>

                <form id="planVisitForm">
                    <div class="form-grid">
                        <div class="form-field">
                            <label for="visitor_name"><?= w_t('Your Name', 'Su Nombre') ?></label>
                            <input type="text" id="visitor_name" name="visitor_name" placeholder="<?= w_t('e.g., Sarah & Mark Miller', 'ej., Carlos y María López') ?>" required>
                        </div>
                        <div class="form-field">
                            <label for="service_time"><?= w_t('When are you thinking of visiting?', '¿Cuándo planea visitarnos?') ?></label>
                            <select id="service_time" name="service_time">
                                <option value="<?= w_t('This Sunday Morning (9:00 AM Worship / 10:15 AM Class)', 'Este Domingo (9:00 AM Adoración / 10:15 AM Clase)') ?>"><?= w_t('This Sunday (9:00 AM Worship / 10:15 AM Class)', 'Este Domingo (9:00 AM Adoración / 10:15 AM Clase)') ?></option>
                                <option value="<?= w_t('Sunday Evening (5:00 PM)', 'Domingo por la Tarde (5:00 PM)') ?>"><?= w_t('Sunday Evening (5:00 PM)', 'Domingo por la Tarde (5:00 PM)') ?></option>
                                <option value="<?= w_t('Wednesday Bible Study (7:00 PM)', 'Estudio Bíblico de Miércoles (7:00 PM)') ?>"><?= w_t('Wednesday Bible Study (7:00 PM)', 'Estudio Bíblico de Miércoles (7:00 PM)') ?></option>
                                <option value="<?= w_t('Upcoming Week / Just Exploring', 'Próxima semana / Solo tengo una pregunta') ?>"><?= w_t('An upcoming week / Just asking a question', 'Próxima semana / Solo tengo una pregunta') ?></option>
                            </select>
                        </div>
                        <div class="form-field form-field-full">
                            <label for="family_notes"><?= w_t('Who’s coming with you? (Optional)', '¿Quiénes le acompañan? (Opcional)') ?></label>
                            <input type="text" id="family_notes" name="family_notes" placeholder="<?= w_t('e.g., Just me, or bringing a 4-year-old and a 6th grader', 'ej., Solo yo, o con hijos de 4 y 11 años') ?>">
                        </div>
                        <div class="form-field form-field-full">
                            <label for="questions"><?= w_t('Any questions we can answer?', '¿Alguna pregunta que podamos responder?') ?></label>
                            <textarea id="questions" name="questions" rows="3" placeholder="<?= w_t('Parking, Bible classes, accessibility, personal Bible study...', 'Estacionamiento, clases bíblicas, estudio personal...') ?>"></textarea>
                        </div>
                    </div>
                    <div style="display:flex; flex-wrap:wrap; gap:0.75rem; align-items:center; margin-top:1.25rem;">
                        <button type="submit" class="btn btn-primary"><?= w_t('Send Note to Church Office', 'Enviar Mensaje a la Oficina') ?></button>
                        <a class="btn btn-outline" href="visitors.php">
                            <?= w_t('Visitor Connection Card', 'Tarjeta de Conexión') ?>
                        </a>
                    </div>
                    <p id="visitFormStatus" hidden style="margin-top:0.9rem; font-size:0.92rem; color:var(--cedar); font-weight:600;">
                        <?= w_t(
                            'Opening your email client addressed to office@woodsonchapel.com — you can also call us anytime at (615) 833-8480!',
                            'Abriendo su correo dirigido a office@woodsonchapel.com — ¡también puede llamarnos al (615) 833-8480!'
                        ) ?>
                    </p>
                </form>
            </div>

            <div>
                <div style="border-radius:var(--radius-lg); overflow:hidden; border:1px solid var(--rule); height:320px; margin-bottom:1.35rem; background:var(--slate-mist);">
                    <iframe
                        title="Map to Woodson Chapel Church of Christ, 5800 Edmondson Pike, Nashville, TN 37211"
                        src="https://www.google.com/maps?q=5800+Edmondson+Pike,+Nashville,+TN+37211&amp;output=embed"
                        width="100%"
                        height="320"
                        style="border:0;"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade">
                    </iframe>
                </div>

                <div class="care-item">
                    <h3><?= w_t('Direct Ministry Contacts for Guests', 'Contactos Directos para Visitantes') ?></h3>
                    <p style="font-size:0.95rem; color:var(--ink-soft); margin-bottom:0.85rem;">
                        <?= w_t('Have a specific question before you arrive? Reach out directly:', '¿Tiene alguna pregunta antes de llegar? Contáctenos directamente:') ?>
                    </p>
                    <ul class="time-list" style="font-size:0.94rem;">
                        <li><span><strong><?= w_t('Church Office', 'Oficina de la Iglesia') ?></strong> (Stephanie Spear)</span><a href="mailto:office@woodsonchapel.com">office@woodsonchapel.com</a></li>
                        <li><span><strong><?= w_t('Counseling & Bible Study', 'Consejería y Estudio Bíblico') ?></strong> (Philip Heffington)</span><a href="mailto:philip@woodsonchapel.com">philip@woodsonchapel.com</a></li>
                        <li><span><strong><?= w_t('Preaching Minister', 'Ministro de Predicación') ?></strong> (Wesley Walker)</span><a href="mailto:preacherwesley@gmail.com">preacherwesley@gmail.com</a></li>
                        <li><span><strong><?= w_t('Children’s Ministry', 'Ministerio Infantil') ?></strong> (Tammy Hackett)</span><a href="mailto:tammy@woodsonchapel.com">tammy@woodsonchapel.com</a></li>
                        <li><span><strong><?= w_t('5th & 6th Grade / Club 56', '5.º y 6.º Grado / Club 56') ?></strong> (Calendines)</span><a href="mailto:dcalendine@hotmail.com">dcalendine@hotmail.com</a></li>
                        <li><span><strong><?= w_t('College & Young Adults', 'Universitarios y Jóvenes') ?></strong> (Greg Adams)</span><a href="mailto:cardinals.vols@gmail.com">cardinals.vols@gmail.com</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<?php
woodson_render_footer();
