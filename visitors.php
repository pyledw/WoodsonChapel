<?php
require_once __DIR__ . '/partials/layout.php';

$googleClientId = trim((string)(getenv('GOOGLE_CLIENT_ID') ?: ''));
$extraHead = '';
if ($googleClientId !== '') {
    $extraHead = '<script src="https://accounts.google.com/gsi/client" async defer></script>';
}
$extraScripts = '<script src="assets/js/visitors.js?v=' . urlencode(WOODSON_VERSION) . '"></script>';

woodson_render_header(
    'visitors',
    w_t('Visitor Connection Card & Greeter Portal', 'Tarjeta de Conexión y Portal de Bienvenida'),
    w_t(
        'Welcome to Woodson Chapel Church of Christ! Fill out our digital Visitor Connection Card so we can get to know you, pray for you, and help you connect.',
        '¡Bienvenidos a la Iglesia de Cristo Woodson Chapel! Complete nuestra Tarjeta de Conexión para Visitantes para poder conocerle, orar por usted y servirle.'
    ),
    '',
    $extraHead
);
?>

<!-- Top Mode & Greeter Auth Bar -->
<div class="visitors-topbar" id="visitorsTopbar">
    <div class="container visitors-topbar-inner">
        <div class="visitors-topbar-left" id="visitorsModeTabs" hidden>
            <button type="button" class="v-mode-tab is-active" id="modeBtnGreeter" data-vmode="greeter">
                <span aria-hidden="true">&#128075;</span>
                <span><?= w_t('Greeter Workspace', 'Portal de Bienvenida') ?></span>
            </button>
            <button type="button" class="v-mode-tab" id="modeBtnCard" data-vmode="card">
                <span aria-hidden="true">&#128203;</span>
                <span><?= w_t('Guest Connection Card', 'Tarjeta de Visitante') ?></span>
            </button>
        </div>
        <div class="visitors-topbar-welcome" id="visitorsGuestHint">
            <span><?= w_t('Visiting Woodson Chapel today? We’re glad you’re here!', '¿Nos visita hoy en Woodson Chapel? ¡Nos alegra tenerle aquí!') ?></span>
        </div>
        <div class="visitors-topbar-right">
            <span class="v-user-status" id="vAuthUserLabel" hidden></span>
            <button type="button" class="btn btn-outline btn-sm" id="vPushEnableBtn" hidden>
                &#128276; <?= w_t('Enable Alerts', 'Activar Alertas') ?>
            </button>
            <button type="button" class="v-greeter-login-btn" id="vOpenLoginBtn">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                </svg>
                <span><?= w_t('Greeter Sign In', 'Acceso Recepción') ?></span>
            </button>
            <button type="button" class="v-greeter-login-btn" id="vSignOutBtn" hidden>
                <?= w_t('Sign Out', 'Salir') ?>
            </button>
        </div>
    </div>
</div>

<!-- Notice shown if a user signs in but hasn't been converted to a Greeter by an Admin yet -->
<div class="container" id="vPendingGreeterNotice" hidden style="margin-top:1.1rem;">
    <div class="v-alert-banner">
        <div>
            <strong><?= w_t('Account Signed In — Greeter Role Pending', 'Sesión Iniciada — Rol de Recepción Pendiente') ?></strong>
            <p style="margin:0.2rem 0 0; font-size:0.93rem;">
                <?= w_t(
                    'Your login is active, but an administrator needs to enable "Greeter" access on your account before you can view the internal visitor directory and Greeters Chat.',
                    'Su cuenta está activa, pero un administrador debe habilitar el permiso de "Greeter" para acceder al directorio interno y al chat del equipo.'
                ) ?>
            </p>
        </div>
    </div>
</div>

<!-- =======================================================================
     PART 1: PUBLIC VISITOR CONNECTION CARD
     ======================================================================= -->
<div id="publicConnectionCardSection">
    <section class="page-masthead">
        <div class="container masthead-grid">
            <div>
                <span class="eyebrow"><?= w_t('Woodson Chapel · Connection Card', 'Woodson Chapel · Tarjeta de Conexión') ?></span>
                <h1 class="page-title"><?= w_t('We’re honored to have you worship with us.', 'Es un honor que nos acompañe hoy.') ?></h1>
                <p class="page-subtitle">
                    <?= w_t(
                        'Share as much or as little as you’d like below. Our greeters, ministers, and shepherds would love to thank you for visiting, pray over any requests, and help your family feel right at home.',
                        'Comparta los datos que desee a continuación. A nuestro equipo de bienvenida, ministros y ancianos les encantaría saludarle, orar por sus peticiones y ayudarle a sentirse en casa.'
                    ) ?>
                </p>
            </div>
            <div class="masthead-aside">
                <span class="eyebrow eyebrow-slate" style="margin-bottom:0.3rem;"><?= w_t('Gathering Schedule', 'Horarios de Reunión') ?></span>
                <p style="font-size:0.95rem; margin-bottom:0.65rem;">
                    <strong><?= w_t('Sunday Worship:', 'Adoración Dominical:') ?></strong> 9:00 AM &amp; 5:00 PM<br>
                    <strong><?= w_t('Sunday Bible Class:', 'Clase Bíblica:') ?></strong> 10:15 AM<br>
                    <strong><?= w_t('Wednesday Study:', 'Estudio de Miércoles:') ?></strong> 7:00 PM
                </p>
                <a class="btn btn-outline btn-sm" href="classes.php"><?= w_t('Explore Bible Classes &rarr;', 'Ver Clases Bíblicas &rarr;') ?></a>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="v-card-layout">
                <!-- Connection Card Form -->
                <div class="visit-form-card v-connection-card" id="connectionCardFormWrap">
                    <div class="v-card-head">
                        <span class="eyebrow" style="margin-bottom:0.2rem;"><?= w_t('Digital Guest Card', 'Tarjeta Digital de Invitado') ?></span>
                        <h2 style="font-size:1.75rem; margin-bottom:0.35rem;"><?= w_t('Tell Us a Little About Yourself', 'Cuéntenos un Poco Sobre Usted') ?></h2>
                        <p style="color:var(--ink-soft); font-size:0.95rem;">
                            <?= w_t('Your information stays private with Woodson Chapel’s greeting and ministry team.', 'Su información es confidencial y solo la recibe el equipo ministerial y de bienvenida de Woodson Chapel.') ?>
                        </p>
                    </div>

                    <form id="visitorConnectionForm" novalidate>
                        <!-- Honeypot field for bots -->
                        <div style="position:absolute; left:-9999px; opacity:0; pointer-events:none;" aria-hidden="true">
                            <label for="vc_website_hp">Website</label>
                            <input type="text" id="vc_website_hp" name="website_url_hp" tabindex="-1" autocomplete="off">
                        </div>

                        <div class="v-form-section-label"><?= w_t('1. Who Is Visiting Today?', '1. ¿Quién Nos Visita Hoy?') ?></div>
                        <div class="form-grid">
                            <div class="form-field">
                                <label for="vc_first_name"><?= w_t('First Name *', 'Nombre *') ?></label>
                                <input type="text" id="vc_first_name" name="first_name" required maxlength="60" placeholder="<?= w_t('e.g., Sarah', 'ej., María') ?>" autocomplete="given-name">
                            </div>
                            <div class="form-field">
                                <label for="vc_last_name"><?= w_t('Last Name', 'Apellido') ?></label>
                                <input type="text" id="vc_last_name" name="last_name" maxlength="60" placeholder="<?= w_t('e.g., Miller', 'ej., López') ?>" autocomplete="family-name">
                            </div>
                            <div class="form-field">
                                <label for="vc_spouse"><?= w_t('Spouse / Partner Visiting With You', 'Esposo(a) que le Acompaña') ?></label>
                                <input type="text" id="vc_spouse" name="spouse_partner_name" maxlength="80" placeholder="<?= w_t('e.g., Mark Miller', 'ej., Carlos López') ?>">
                            </div>
                            <div class="form-field">
                                <label for="vc_age_stage"><?= w_t('Life Stage (Optional)', 'Etapa de Vida (Opcional)') ?></label>
                                <select id="vc_age_stage" name="age_stage">
                                    <option value=""><?= w_t('Select if you’d like...', 'Seleccione si desea...') ?></option>
                                    <option value="college_young_adult"><?= w_t('College / Young Adult', 'Universitario / Joven Adulto') ?></option>
                                    <option value="young_family"><?= w_t('Young Family', 'Familia Joven') ?></option>
                                    <option value="adult"><?= w_t('Adult', 'Adulto') ?></option>
                                    <option value="empty_nester_senior"><?= w_t('Empty Nester / Senior', 'Adulto Mayor') ?></option>
                                    <option value="youth"><?= w_t('Youth / Student', 'Joven / Estudiante') ?></option>
                                    <option value="mixed_family"><?= w_t('Multi-Generational Family', 'Familia Multigeneracional') ?></option>
                                </select>
                            </div>
                            <div class="form-field form-field-full">
                                <label for="vc_children"><?= w_t('Children or Family With You (Names & Ages/Grades)', 'Hijos o Familiares con Usted (Nombres y Edades)') ?></label>
                                <input type="text" id="vc_children" name="children_names_ages" maxlength="250" placeholder="<?= w_t('e.g., Emma (age 4), Lucas (6th grade)', 'ej., Sofía (4 años), Mateo (6.º grado)') ?>">
                            </div>
                        </div>

                        <div class="v-form-section-label"><?= w_t('2. How Can We Stay in Touch?', '2. ¿Cómo Podemos Comunicarnos?') ?></div>
                        <div class="form-grid">
                            <div class="form-field">
                                <label for="vc_phone"><?= w_t('Mobile / Phone', 'Teléfono Celular') ?></label>
                                <input type="tel" id="vc_phone" name="phone" maxlength="40" placeholder="(615) 555-0123" autocomplete="tel">
                            </div>
                            <div class="form-field">
                                <label for="vc_email"><?= w_t('Email Address', 'Correo Electrónico') ?></label>
                                <input type="email" id="vc_email" name="email" maxlength="120" placeholder="you@example.com" autocomplete="email">
                            </div>
                            <div class="form-field">
                                <label for="vc_pref_contact"><?= w_t('Preferred Way to Connect', 'Medio Preferido de Contacto') ?></label>
                                <select id="vc_pref_contact" name="preferred_contact">
                                    <option value="text"><?= w_t('Text Message', 'Mensaje de Texto') ?></option>
                                    <option value="email"><?= w_t('Email', 'Correo Electrónico') ?></option>
                                    <option value="call"><?= w_t('Phone Call', 'Llamada Telefónica') ?></option>
                                    <option value="in_person"><?= w_t('Chat in Person at Church', 'Conversar en Persona') ?></option>
                                    <option value="no_contact"><?= w_t('Just Saying Hello Today (No Follow-Up Yet)', 'Solo Saludando Hoy') ?></option>
                                </select>
                            </div>
                            <div class="form-field">
                                <label for="vc_city"><?= w_t('City / Neighborhood (Optional)', 'Ciudad o Vecindario (Opcional)') ?></label>
                                <input type="text" id="vc_city" name="address_city" maxlength="60" placeholder="<?= w_t('e.g., South Nashville / Brentwood', 'ej., Sur de Nashville / Antioch') ?>" autocomplete="address-level2">
                            </div>
                        </div>

                        <details class="v-optional-address">
                            <summary><?= w_t('+ Add Mailing Street Address (Optional — great if you’d like a welcome note!)', '+ Agregar Dirección Postal (Opcional)') ?></summary>
                            <div class="form-grid" style="margin-top:0.75rem;">
                                <div class="form-field form-field-full">
                                    <label for="vc_street"><?= w_t('Street Address', 'Dirección') ?></label>
                                    <input type="text" id="vc_street" name="address_street" maxlength="120" placeholder="123 Main St, Apt 4" autocomplete="street-address">
                                </div>
                                <div class="form-field">
                                    <label for="vc_state"><?= w_t('State', 'Estado') ?></label>
                                    <input type="text" id="vc_state" name="address_state" maxlength="30" placeholder="TN" autocomplete="address-level1">
                                </div>
                                <div class="form-field">
                                    <label for="vc_zip"><?= w_t('ZIP Code', 'Código Postal') ?></label>
                                    <input type="text" id="vc_zip" name="address_zip" maxlength="20" placeholder="37211" autocomplete="postal-code">
                                </div>
                            </div>
                        </details>

                        <div class="v-form-section-label"><?= w_t('3. About Your Visit', '3. Sobre Su Visita') ?></div>
                        <div class="form-grid">
                            <div class="form-field">
                                <label for="vc_guest_type"><?= w_t('Which Best Describes Your Visit?', '¿Cuál Describe Mejor Su Visita?') ?></label>
                                <select id="vc_guest_type" name="guest_type">
                                    <option value="first_time"><?= w_t('First-Time Guest', 'Visitante por Primera Vez') ?></option>
                                    <option value="second_time"><?= w_t('Returning Guest (2nd or 3rd Visit)', 'Visitante Recurrente') ?></option>
                                    <option value="regular_guest"><?= w_t('Regular Visitor', 'Visitante Frecuente') ?></option>
                                    <option value="placing_membership"><?= w_t('Looking for a Church Home / Membership', 'Buscando Congregación / Membresía') ?></option>
                                    <option value="out_of_town"><?= w_t('Visiting from Out of Town', 'Visitando desde Otra Ciudad') ?></option>
                                    <option value="member_family"><?= w_t('Visiting Family / Friend of Member', 'Familiar o Invitado de un Miembro') ?></option>
                                </select>
                            </div>
                            <div class="form-field">
                                <label for="vc_service_slot"><?= w_t('Gathering Attended', 'Reunión a la que Asiste') ?></label>
                                <select id="vc_service_slot" name="service_slot">
                                    <option value="sun_am"><?= w_t('Sunday Morning (9:00 AM Worship / 10:15 AM Class)', 'Domingo por la Mañana (9:00 AM / 10:15 AM)') ?></option>
                                    <option value="sun_pm"><?= w_t('Sunday Evening (5:00 PM)', 'Domingo por la Tarde (5:00 PM)') ?></option>
                                    <option value="wed_pm"><?= w_t('Wednesday Bible Study (7:00 PM)', 'Estudio de Miércoles (7:00 PM)') ?></option>
                                    <option value="event"><?= w_t('Special Event / Fellowship', 'Evento Especial / Comunión') ?></option>
                                </select>
                            </div>
                            <div class="form-field">
                                <label for="vc_invited_by"><?= w_t('Who Invited You / How Did You Find Us?', '¿Quién le Invitó o Cómo Nos Conoció?') ?></label>
                                <input type="text" id="vc_invited_by" name="invited_by" maxlength="120" placeholder="<?= w_t('e.g., Friend, neighbor, driving by Edmondson Pike, Google', 'ej., Un amigo, vecino, Internet...') ?>">
                            </div>
                            <div class="form-field">
                                <label for="vc_church_bg"><?= w_t('Home Congregation / Background (Optional)', 'Congregación de Origen (Opcional)') ?></label>
                                <input type="text" id="vc_church_bg" name="church_background" maxlength="160" placeholder="<?= w_t('If visiting or moving to Nashville...', 'Si nos visita o recién se mudó a Nashville...') ?>">
                            </div>
                        </div>

                        <div class="v-form-section-label"><?= w_t('4. I’d Love to Learn More About...', '4. Me Gustaría Saber Más Sobre...') ?></div>
                        <div class="v-interest-grid" id="vcInterestsGrid">
                            <label class="v-check-pill"><input type="checkbox" name="interests" value="adult_classes"><span><?= w_t('Adult Bible Classes', 'Clases Bíblicas Adultos') ?></span></label>
                            <label class="v-check-pill"><input type="checkbox" name="interests" value="childrens_ministry"><span><?= w_t('Children’s Ministry', 'Ministerio Infantil') ?></span></label>
                            <label class="v-check-pill"><input type="checkbox" name="interests" value="youth_ministry"><span><?= w_t('Youth & Club 56', 'Jóvenes y Club 56') ?></span></label>
                            <label class="v-check-pill"><input type="checkbox" name="interests" value="cayac_young_adults"><span><?= w_t('College & Young Adults', 'Universitarios y Jóvenes') ?></span></label>
                            <label class="v-check-pill"><input type="checkbox" name="interests" value="personal_bible_study"><span><?= w_t('Personal Bible Study', 'Estudio Bíblico Personal') ?></span></label>
                            <label class="v-check-pill"><input type="checkbox" name="interests" value="meet_minister_shepherd"><span><?= w_t('Coffee with a Minister / Shepherd', 'Conversar con un Ministro / Anciano') ?></span></label>
                            <label class="v-check-pill"><input type="checkbox" name="interests" value="small_groups_fellowship"><span><?= w_t('Fellowship & Small Groups', 'Comunión y Grupos') ?></span></label>
                            <label class="v-check-pill"><input type="checkbox" name="interests" value="community_care_counseling"><span><?= w_t('Counseling & Support Groups', 'Consejería y Apoyo') ?></span></label>
                            <label class="v-check-pill"><input type="checkbox" name="interests" value="spanish_international"><span><?= w_t('International / Spanish Class', 'Clase Internacional / Español') ?></span></label>
                            <label class="v-check-pill"><input type="checkbox" name="interests" value="baptism_faith_questions"><span><?= w_t('Baptism / Following Jesus', 'Bautismo / Seguir a Jesús') ?></span></label>
                        </div>

                        <div class="v-form-section-label"><?= w_t('5. Prayer Requests or Questions', '5. Peticiones de Oración o Preguntas') ?></div>
                        <div class="form-grid">
                            <div class="form-field form-field-full">
                                <label for="vc_prayer"><?= w_t('How Can Our Shepherds & Church Family Pray for You?', '¿Cómo Podemos Orar por Usted y Su Familia?') ?></label>
                                <textarea id="vc_prayer" name="prayer_requests" rows="2" maxlength="1000" placeholder="<?= w_t('Share any prayer needs (optional)...', 'Comparta cualquier petición de oración (opcional)...') ?>"></textarea>
                            </div>
                            <div class="form-field form-field-full">
                                <label for="vc_questions"><?= w_t('Anything Else We Can Help With Today?', '¿Alguna Pregunta o Comentario Adicional?') ?></label>
                                <textarea id="vc_questions" name="questions_notes" rows="2" maxlength="1000" placeholder="<?= w_t('Finding a classroom, nursery check-in, accessibility, or questions about Woodson Chapel...', 'Ubicación de salones, clases para niños, preguntas sobre la iglesia...') ?>"></textarea>
                            </div>
                        </div>

                        <p class="v-form-error" id="vcFormError" hidden></p>

                        <div style="display:flex; flex-wrap:wrap; gap:0.85rem; align-items:center; margin-top:1.35rem;">
                            <button type="submit" class="btn btn-primary" id="vcSubmitBtn">
                                <?= w_t('Submit Connection Card', 'Enviar Tarjeta de Conexión') ?>
                            </button>
                            <span style="font-size:0.88rem; color:var(--ink-faint);">
                                <?= w_t('Takes less than a minute · Thank you for visiting!', 'Toma menos de un minuto · ¡Gracias por visitarnos!') ?>
                            </span>
                        </div>
                    </form>
                </div>

                <!-- Thank-You Confirmation State -->
                <div class="visit-form-card v-connection-thanks" id="connectionCardSuccess" hidden>
                    <div class="v-thanks-badge" aria-hidden="true">&#10003;</div>
                    <span class="eyebrow"><?= w_t('Connection Card Received', 'Tarjeta Recibida') ?></span>
                    <h2 id="vcThanksHeading" style="font-size:1.95rem; margin-bottom:0.6rem;">
                        <?= w_t('Thank you for visiting Woodson Chapel!', '¡Gracias por visitar Woodson Chapel!') ?>
                    </h2>
                    <p style="color:var(--ink-soft); font-size:1.02rem; max-width:52ch;">
                        <?= w_t(
                            'We’ve shared your card with our greeting team so we can welcome you properly. Feel free to stop by the Welcome Center in the foyer if you need directions to a Bible class or nursery check-in!',
                            'Hemos recibido su tarjeta en nuestro equipo de bienvenida. Si necesita orientación hacia algún salón o clase bíblica, pase con confianza por nuestro Centro de Bienvenida.'
                        ) ?>
                    </p>
                    <div style="display:flex; flex-wrap:wrap; gap:0.75rem; margin-top:1.4rem;">
                        <a class="btn btn-primary" href="classes.php"><?= w_t('Find a Bible Class', 'Ver Clases Bíblicas') ?></a>
                        <a class="btn btn-outline" href="study/"><?= w_t('Play Bible Basics Game', 'Juego de Estudio Bíblico') ?></a>
                        <button type="button" class="btn btn-outline" id="vcResetCardBtn"><?= w_t('Submit Another Card', 'Enviar Otra Tarjeta') ?></button>
                    </div>
                </div>

                <!-- Helpful Sidebar for Guests -->
                <aside class="v-guest-sidebar">
                    <div class="care-item" style="margin-bottom:1.15rem;">
                        <span class="eyebrow eyebrow-slate"><?= w_t('Right Inside the Foyer', 'En el Vestíbulo Principal') ?></span>
                        <h3><?= w_t('Stop By Our Welcome Center', 'Centro de Bienvenida') ?></h3>
                        <p style="font-size:0.95rem; color:var(--ink-soft);">
                            <?= w_t(
                                'Our greeters are happy to walk with you to children’s check-in, point out restrooms and coffee, or introduce you to an adult or college Bible class.',
                                'Nuestro equipo de recepción con gusto le acompañará al registro infantil o le mostrará los salones de clases bíblicas para jóvenes y adultos.'
                            ) ?>
                        </p>
                    </div>

                    <div class="care-item">
                        <span class="eyebrow eyebrow-slate"><?= w_t('Sunday & Midweek', 'Domingos y Miércoles') ?></span>
                        <h3><?= w_t('Where Classes Meet', 'Clases para Toda la Familia') ?></h3>
                        <ul class="time-list" style="font-size:0.93rem;">
                            <li><span><strong><?= w_t('Cradle Roll – 4th Grade', 'Cuna a 4.º Grado') ?></strong></span><span>10:15 AM</span></li>
                            <li><span><strong><?= w_t('Club 56 & WCYG Teens', 'Club 56 y Jóvenes') ?></strong></span><span>10:15 AM</span></li>
                            <li><span><strong><?= w_t('CAYAC (College & Young Adults)', 'Universitarios y Jóvenes') ?></strong></span><span>10:15 AM</span></li>
                            <li><span><strong><?= w_t('Adult & International Classes', 'Adultos y Clase Internacional') ?></strong></span><span>10:15 AM</span></li>
                        </ul>
                    </div>
                </aside>
            </div>
        </div>
    </section>
</div>

<!-- =======================================================================
     PART 2: INTERNAL GREETER WORKSPACE (VISIBLE TO GREETERS & ADMINS)
     ======================================================================= -->
<section class="section v-greeter-section" id="greeterWorkspaceSection" hidden>
    <div class="container">
        <!-- Workspace Header & Primary Tabs -->
        <div class="v-workspace-header">
            <div>
                <span class="eyebrow" style="margin-bottom:0.2rem;">Woodson Chapel · Hospitality &amp; Follow-Up</span>
                <h1 class="v-workspace-title">Greeter Portal &amp; Visitor Directory</h1>
            </div>
            <div class="v-workspace-actions">
                <button type="button" class="btn btn-primary btn-sm" id="gOpenAddVisitorBtn">
                    + Record New Visitor
                </button>
                <button type="button" class="btn btn-outline btn-sm" id="gRefreshBtn" title="Refresh visitors &amp; chat">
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
                <span>&#128172; Greeters Chat</span>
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
            <!-- Date Selector Strip -->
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

            <!-- Recent Gathering Dates Pills -->
            <div class="v-recent-dates" id="gRecentDatesStrip" aria-label="Recent gathering dates"></div>

            <!-- Pull From Existing Database & Mark Visited Today -->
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

            <!-- Active Date Heading -->
            <div class="v-list-heading-row">
                <h2 class="v-list-heading" id="gActiveDateHeading">Visitors Today</h2>
                <span class="v-list-meta" id="gActiveDateSub">Loading...</span>
            </div>

            <!-- Date Visitor Cards Grid -->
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
             GREETER VIEW 3: UNIFIED GREETERS TEAM CHAT
             =============================================================== -->
        <div class="v-gpanel" id="gPanelChat" data-gpanel="chat" hidden>
            <div class="v-chat-shell">
                <div class="v-chat-header">
                    <div>
                        <h2 class="v-chat-title">Unified Greeters Chat</h2>
                        <p class="v-chat-sub">Real-time team channel synced with Woodson Chapel Messaging &amp; Connection Card alerts.</p>
                    </div>
                    <div class="v-chat-roster" id="gChatRosterPills" title="Active Greeters &amp; Admins"></div>
                </div>

                <div class="v-chat-messages" id="gChatMessagesList" aria-live="polite">
                    <p class="v-empty-state">Loading Greeters Team Chat...</p>
                </div>

                <div class="v-chat-typing" id="gChatTypingBar" hidden></div>

                <form class="v-chat-composer" id="gChatSendForm">
                    <input type="text" id="gChatInput" maxlength="1000" required placeholder="Message all greeters (e.g., 'Couple with two kids at east doors looking for 3rd grade class')..." autocomplete="off">
                    <button type="submit" class="btn btn-primary" id="gChatSendBtn">Send</button>
                </form>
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
     MODAL 1: ADD NEW VISITOR (QUICK OR DETAILED ENTRY BY GREETER)
     ======================================================================= -->
<div class="v-modal-backdrop" id="addVisitorModal" hidden role="dialog" aria-modal="true" aria-labelledby="addVisitorModalTitle">
    <div class="v-modal-card v-modal-md">
        <div class="v-modal-head">
            <div>
                <span class="eyebrow" style="margin-bottom:0.15rem;">Greeter Entry</span>
                <h2 id="addVisitorModalTitle" style="font-size:1.5rem; margin:0;">Record a New Visitor</h2>
            </div>
            <button type="button" class="v-modal-close" id="closeAddVisitorBtn" aria-label="Close">&times;</button>
        </div>
        <form id="greeterAddVisitorForm" class="v-modal-body">
            <p style="font-size:0.9rem; color:var(--ink-soft); margin-bottom:1rem;">
                Only a first name is required to start a record — you can add more profile details and threaded notes anytime.
            </p>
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
                    <label for="ga_spouse">Spouse / Partner</label>
                    <input type="text" id="ga_spouse" name="spouse_partner_name" maxlength="80" placeholder="e.g., Rachel Thompson">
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
                <div class="form-field form-field-full">
                    <label for="ga_children">Children / Family Members &amp; Ages</label>
                    <input type="text" id="ga_children" name="children_names_ages" maxlength="250" placeholder="e.g., Twin boys in 2nd grade">
                </div>
                <div class="form-field">
                    <label for="ga_phone">Phone</label>
                    <input type="tel" id="ga_phone" name="phone" maxlength="40" placeholder="(615) 555-0199">
                </div>
                <div class="form-field">
                    <label for="ga_email">Email</label>
                    <input type="email" id="ga_email" name="email" maxlength="120" placeholder="guest@example.com">
                </div>
                <div class="form-field">
                    <label for="ga_invited_by">Invited By / Connection</label>
                    <input type="text" id="ga_invited_by" name="invited_by" maxlength="120" placeholder="e.g., Neighbors of the Caylors">
                </div>
                <div class="form-field">
                    <label for="ga_seating">Seating / Where You Met Them</label>
                    <input type="text" id="ga_seating" name="seating_context" maxlength="200" placeholder="e.g., Main foyer, sat center-left row 6">
                </div>
                <div class="form-field form-field-full">
                    <label for="ga_initial_note">First Greeter Note (Optional — threaded with your name &amp; timestamp)</label>
                    <textarea id="ga_initial_note" name="initial_note" rows="3" maxlength="2000" placeholder="Jot down your conversation, interests, class you walked them to, or follow-up needed..."></textarea>
                </div>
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
        <!-- Sticky Profile Header -->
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
                <button type="button" class="btn btn-outline btn-sm" id="vpShareToChatBtn" title="Mention this visitor in Greeters Chat">
                    &#128172; Share to Chat
                </button>
                <button type="button" class="v-modal-close" id="vpCloseBtn" aria-label="Close visitor profile">&times;</button>
            </div>
        </div>

        <!-- Scrollable Two-Column Profile Content -->
        <div class="v-profile-body">
            <!-- LEFT / PRIMARY COLUMN: THREADED NOTES & VISIT DATES -->
            <div class="v-profile-col-notes">
                <div class="v-panel-box">
                    <div class="v-panel-box-head">
                        <div>
                            <h3 class="v-panel-box-title">&#128172; Threaded Greeter Notes</h3>
                            <p class="v-panel-box-sub">Every note records who entered it and when. Reply to any note to keep follow-ups threaded.</p>
                        </div>
                    </div>

                    <!-- New Top-Level Note Composer -->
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

                    <!-- Quick Review Filters (Who & When) -->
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

                    <!-- Threaded Notes Container -->
                    <div class="v-notes-tree" id="vpNotesTree"></div>
                </div>

                <!-- Visit Dates Log -->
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

            <!-- RIGHT COLUMN: COMPLETE EDITABLE VISITOR PROFILE -->
            <div class="v-profile-col-details">
                <form id="vpEditProfileForm" class="v-panel-box">
                    <div class="v-panel-box-head v-panel-box-head-sticky">
                        <div>
                            <h3 class="v-panel-box-title">&#128221; Visitor Profile Details</h3>
                            <p class="v-panel-box-sub" id="vpSaveStatusText">Record or update any details you learn.</p>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm" id="vpSaveProfileBtn">Save Details</button>
                    </div>

                    <!-- Quick Contact Links (populated dynamically when phone/email exist) -->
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
                                <label for="vp_state_zip">State &amp; ZIP</label>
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

<!-- =======================================================================
     MODAL 3: GREETER SIGN IN / CREATE ACCOUNT
     ======================================================================= -->
<div class="v-modal-backdrop" id="greeterAuthModal" hidden role="dialog" aria-modal="true" aria-labelledby="vAuthModalTitle">
    <div class="v-modal-card v-modal-sm">
        <div class="v-modal-head">
            <div>
                <span class="eyebrow" style="margin-bottom:0.15rem;">Woodson Chapel Login</span>
                <h2 id="vAuthModalTitle" style="font-size:1.4rem; margin:0;">Greeter Sign In</h2>
            </div>
            <button type="button" class="v-modal-close" id="vCloseAuthModalBtn" aria-label="Close sign in">&times;</button>
        </div>
        <div class="v-modal-body">
            <p style="font-size:0.9rem; color:var(--ink-soft); margin-bottom:0.9rem;">
                Sign in with your Woodson Chapel account. Need Greeter access? Create a login below and ask an administrator to mark your account as a Greeter.
            </p>

            <div class="v-auth-tabs" role="tablist">
                <button type="button" class="v-auth-tab is-active" id="vTabLogin" data-amode="login">Sign In</button>
                <button type="button" class="v-auth-tab" id="vTabRegister" data-amode="register">Create Login</button>
            </div>

            <p class="v-form-error" id="vAuthError" hidden></p>

            <?php if ($googleClientId !== ''): ?>
            <div id="vGoogleSignInWrap" data-client-id="<?= htmlspecialchars($googleClientId, ENT_QUOTES, 'UTF-8') ?>" style="display:flex; justify-content:center; margin:0.75rem 0;"></div>
            <div style="text-align:center; font-size:0.8rem; color:var(--ink-faint); margin-bottom:0.75rem;">— or use username &amp; password —</div>
            <?php endif; ?>

            <form id="vAuthForm" autocomplete="on">
                <div class="form-field" style="margin-bottom:0.75rem;">
                    <label for="vAuthUsername" id="vAuthUsernameLbl">Email or Username</label>
                    <input type="text" id="vAuthUsername" required minlength="3" maxlength="60" placeholder="e.g., sarahm or you@email.com" autocomplete="username">
                </div>
                <div class="form-field" id="vAuthEmailField" hidden style="margin-bottom:0.75rem;">
                    <label for="vAuthEmail">Email Address</label>
                    <input type="email" id="vAuthEmail" maxlength="80" placeholder="you@email.com" autocomplete="email">
                </div>
                <div class="form-field" id="vAuthDisplayField" hidden style="margin-bottom:0.75rem;">
                    <label for="vAuthDisplayName">Your Full Name (shown on notes &amp; chat)</label>
                    <input type="text" id="vAuthDisplayName" maxlength="40" placeholder="e.g., Sarah Miller" autocomplete="name">
                </div>
                <div class="form-field" style="margin-bottom:0.95rem;">
                    <label for="vAuthPassword">Password</label>
                    <input type="password" id="vAuthPassword" required minlength="8" maxlength="128" placeholder="At least 8 characters" autocomplete="current-password">
                </div>
                <button type="submit" class="btn btn-primary" id="vAuthSubmitBtn" style="width:100%;">Sign In</button>
            </form>
        </div>
    </div>
</div>

<!-- Toast notification -->
<div class="v-toast" id="vToast" hidden aria-live="polite"></div>

<?php
woodson_render_footer('', $extraScripts);
