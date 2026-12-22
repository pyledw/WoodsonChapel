<?php
require_once __DIR__ . '/partials/layout.php';

$extraScripts = '<script src="assets/js/visitors.js?v=' . urlencode(WOODSON_VERSION) . '"></script>';

woodson_render_header(
    'visitors',
    w_t('Visitor Connection Card', 'Tarjeta de Conexión para Visitantes'),
    w_t(
        'Welcome to Woodson Chapel Church of Christ! Fill out our quick digital Visitor Connection Card so we can welcome you, pray for you, and help you connect.',
        '¡Bienvenidos a la Iglesia de Cristo Woodson Chapel! Complete nuestra breve Tarjeta de Conexión para Visitantes para poder saludarle, orar por usted y servirle.'
    ),
    ''
);
?>

<!-- Clean Public Visitor Connection Card -->
<div id="publicConnectionCardSection">
    <section class="page-masthead">
        <div class="container masthead-grid">
            <div>
                <span class="eyebrow"><?= w_t('Woodson Chapel · Connection Card', 'Woodson Chapel · Tarjeta de Conexión') ?></span>
                <h1 class="page-title"><?= w_t('We’re honored to have you worship with us.', 'Es un honor que nos acompañe hoy.') ?></h1>
                <p class="page-subtitle">
                    <?= w_t(
                        'Say hello in just a few seconds below—or open any optional section to share family details, ministry interests, or prayer requests.',
                        'Salúdenos en pocos segundos a continuación, o abra cualquiera de las secciones opcionales para compartir detalles familiares, intereses o peticiones de oración.'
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
                <!-- Short, Fast Connection Card Form with Expandable Optional Drawers -->
                <div class="visit-form-card v-connection-card" id="connectionCardFormWrap">
                    <div class="v-card-head">
                        <span class="eyebrow" style="margin-bottom:0.2rem;"><?= w_t('Quick Guest Card', 'Tarjeta Rápida de Invitado') ?></span>
                        <h2 style="font-size:1.72rem; margin-bottom:0.3rem;"><?= w_t('Visitor Connection Card', 'Tarjeta Digital de Invitado') ?></h2>
                        <p style="color:var(--ink-soft); font-size:0.94rem;">
                            <?= w_t('Only your first name is required. Tap any optional section below if you’d like to share more!', 'Solo su nombre es obligatorio. ¡Toque cualquier sección opcional si desea compartir más!') ?>
                        </p>
                    </div>

                    <form id="visitorConnectionForm" novalidate>
                        <!-- Honeypot field for bots -->
                        <div style="position:absolute; left:-9999px; opacity:0; pointer-events:none;" aria-hidden="true">
                            <label for="vc_website_hp">Website</label>
                            <input type="text" id="vc_website_hp" name="website_url_hp" tabindex="-1" autocomplete="off">
                        </div>

                        <!-- Core Short Fields (Always Visible) -->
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
                                <label for="vc_phone"><?= w_t('Mobile / Phone (Optional)', 'Teléfono Celular (Opcional)') ?></label>
                                <input type="tel" id="vc_phone" name="phone" maxlength="40" placeholder="(615) 555-0123" autocomplete="tel">
                            </div>
                            <div class="form-field">
                                <label for="vc_email"><?= w_t('Email Address (Optional)', 'Correo Electrónico (Opcional)') ?></label>
                                <input type="email" id="vc_email" name="email" maxlength="120" placeholder="you@example.com" autocomplete="email">
                            </div>
                            <div class="form-field">
                                <label for="vc_guest_type"><?= w_t('Visit Type', 'Tipo de Visita') ?></label>
                                <select id="vc_guest_type" name="guest_type">
                                    <option value="first_time"><?= w_t('First-Time Guest', 'Visitante por Primera Vez') ?></option>
                                    <option value="second_time"><?= w_t('Returning Guest', 'Visitante Recurrente') ?></option>
                                    <option value="regular_guest"><?= w_t('Regular Visitor', 'Visitante Frecuente') ?></option>
                                    <option value="placing_membership"><?= w_t('Looking for a Church Home', 'Buscando Congregación') ?></option>
                                    <option value="out_of_town"><?= w_t('Visiting from Out of Town', 'Visitando desde Otra Ciudad') ?></option>
                                    <option value="member_family"><?= w_t('Family / Friend of Member', 'Familiar o Invitado de Miembro') ?></option>
                                </select>
                            </div>
                            <div class="form-field">
                                <label for="vc_service_slot"><?= w_t('Gathering Today', 'Reunión de Hoy') ?></label>
                                <select id="vc_service_slot" name="service_slot">
                                    <option value="sun_am"><?= w_t('Sunday Morning (9:00 / 10:15 AM)', 'Domingo Mañana (9:00 / 10:15 AM)') ?></option>
                                    <option value="sun_pm"><?= w_t('Sunday Evening (5:00 PM)', 'Domingo Tarde (5:00 PM)') ?></option>
                                    <option value="wed_pm"><?= w_t('Wednesday Study (7:00 PM)', 'Miércoles Estudio (7:00 PM)') ?></option>
                                    <option value="event"><?= w_t('Special Event / Fellowship', 'Evento Especial / Comunión') ?></option>
                                </select>
                            </div>
                        </div>

                        <!-- Optional Expandable Sections -->
                        <div class="v-expand-group" aria-label="<?= w_t('Optional details', 'Detalles opcionales') ?>">
                            <div class="v-expand-group-label"><?= w_t('Optional — Tap to Add More Details', 'Opcional — Toque para Agregar Más Detalles') ?></div>

                            <details class="v-expand-section" data-expand-section>
                                <summary class="v-expand-summary">
                                    <div class="v-expand-title-wrap">
                                        <span class="v-expand-title"><?= w_t('Family & Who’s Visiting With You', 'Familia y Quiénes le Acompañan') ?></span>
                                        <span class="v-expand-hint"><?= w_t('Spouse, children’s names & ages/grades, life stage', 'Esposo(a), nombres y edades de sus hijos, etapa de vida') ?></span>
                                    </div>
                                    <span class="v-expand-count" data-expand-badge hidden></span>
                                    <span class="v-expand-chevron" aria-hidden="true"></span>
                                </summary>
                                <div class="v-expand-body">
                                    <div class="form-grid">
                                        <div class="form-field">
                                            <label for="vc_spouse"><?= w_t('Spouse / Partner Visiting With You', 'Esposo(a) que le Acompaña') ?></label>
                                            <input type="text" id="vc_spouse" name="spouse_partner_name" maxlength="80" placeholder="<?= w_t('e.g., Mark Miller', 'ej., Carlos López') ?>">
                                        </div>
                                        <div class="form-field">
                                            <label for="vc_age_stage"><?= w_t('Life Stage', 'Etapa de Vida') ?></label>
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
                                </div>
                            </details>

                            <details class="v-expand-section" data-expand-section>
                                <summary class="v-expand-summary">
                                    <div class="v-expand-title-wrap">
                                        <span class="v-expand-title"><?= w_t('Interests & How You’d Like to Connect', 'Intereses y Cómo Desea Conectarse') ?></span>
                                        <span class="v-expand-hint"><?= w_t('Bible classes, kids/youth, personal study, preferred contact method', 'Clases bíblicas, niños/jóvenes, estudio personal, contacto preferido') ?></span>
                                    </div>
                                    <span class="v-expand-count" data-expand-badge hidden></span>
                                    <span class="v-expand-chevron" aria-hidden="true"></span>
                                </summary>
                                <div class="v-expand-body">
                                    <div class="form-field" style="margin-bottom:0.85rem;">
                                        <label for="vc_pref_contact"><?= w_t('Preferred Way to Follow Up', 'Medio Preferido de Contacto') ?></label>
                                        <select id="vc_pref_contact" name="preferred_contact">
                                            <option value=""><?= w_t('Any / No Preference', 'Cualquiera / Sin Preferencia') ?></option>
                                            <option value="text"><?= w_t('Text Message', 'Mensaje de Texto') ?></option>
                                            <option value="email"><?= w_t('Email', 'Correo Electrónico') ?></option>
                                            <option value="call"><?= w_t('Phone Call', 'Llamada Telefónica') ?></option>
                                            <option value="in_person"><?= w_t('Chat in Person at Church', 'Conversar en Persona') ?></option>
                                            <option value="no_contact"><?= w_t('Just Saying Hello Today (No Follow-Up Yet)', 'Solo Saludando Hoy') ?></option>
                                        </select>
                                    </div>
                                    <label style="display:block; font-size:0.86rem; font-weight:600; margin-bottom:0.45rem;">
                                        <?= w_t('I’d love to learn more about:', 'Me gustaría saber más sobre:') ?>
                                    </label>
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
                                </div>
                            </details>

                            <details class="v-expand-section" data-expand-section>
                                <summary class="v-expand-summary">
                                    <div class="v-expand-title-wrap">
                                        <span class="v-expand-title"><?= w_t('Prayer Requests or Questions', 'Peticiones de Oración o Preguntas') ?></span>
                                        <span class="v-expand-hint"><?= w_t('Share prayer needs for our shepherds or ask us anything today', 'Comparta peticiones de oración o cualquier pregunta que tenga hoy') ?></span>
                                    </div>
                                    <span class="v-expand-count" data-expand-badge hidden></span>
                                    <span class="v-expand-chevron" aria-hidden="true"></span>
                                </summary>
                                <div class="v-expand-body">
                                    <div class="form-grid">
                                        <div class="form-field form-field-full">
                                            <label for="vc_prayer"><?= w_t('How Can Our Shepherds & Church Family Pray for You?', '¿Cómo Podemos Orar por Usted y Su Familia?') ?></label>
                                            <textarea id="vc_prayer" name="prayer_requests" rows="2" maxlength="1000" placeholder="<?= w_t('Share any prayer needs...', 'Comparta cualquier petición de oración...') ?>"></textarea>
                                        </div>
                                        <div class="form-field form-field-full">
                                            <label for="vc_questions"><?= w_t('Questions or Comments for Our Greeting Team', 'Preguntas o Comentarios para Nuestro Equipo') ?></label>
                                            <textarea id="vc_questions" name="questions_notes" rows="2" maxlength="1000" placeholder="<?= w_t('Finding a classroom, nursery check-in, accessibility, or questions about Woodson Chapel...', 'Ubicación de salones, clases para niños, preguntas sobre la iglesia...') ?>"></textarea>
                                        </div>
                                    </div>
                                </div>
                            </details>

                            <details class="v-expand-section" data-expand-section>
                                <summary class="v-expand-summary">
                                    <div class="v-expand-title-wrap">
                                        <span class="v-expand-title"><?= w_t('Address & How You Found Woodson Chapel', 'Dirección y Cómo Nos Conoció') ?></span>
                                        <span class="v-expand-hint"><?= w_t('Who invited you, home congregation, or mailing address for a welcome note', 'Quién le invitó, congregación de origen o dirección postal') ?></span>
                                    </div>
                                    <span class="v-expand-count" data-expand-badge hidden></span>
                                    <span class="v-expand-chevron" aria-hidden="true"></span>
                                </summary>
                                <div class="v-expand-body">
                                    <div class="form-grid">
                                        <div class="form-field">
                                            <label for="vc_invited_by"><?= w_t('Who Invited You / How Did You Find Us?', '¿Quién le Invitó o Cómo Nos Conoció?') ?></label>
                                            <input type="text" id="vc_invited_by" name="invited_by" maxlength="120" placeholder="<?= w_t('e.g., Friend, neighbor, Edmondson Pike, Google', 'ej., Un amigo, vecino, Internet...') ?>">
                                        </div>
                                        <div class="form-field">
                                            <label for="vc_church_bg"><?= w_t('Home Congregation / Background', 'Congregación de Origen') ?></label>
                                            <input type="text" id="vc_church_bg" name="church_background" maxlength="160" placeholder="<?= w_t('If visiting or moving to Nashville...', 'Si nos visita o recién se mudó...') ?>">
                                        </div>
                                        <div class="form-field form-field-full">
                                            <label for="vc_street"><?= w_t('Street Address', 'Dirección') ?></label>
                                            <input type="text" id="vc_street" name="address_street" maxlength="120" placeholder="123 Main St, Apt 4" autocomplete="street-address">
                                        </div>
                                        <div class="form-field">
                                            <label for="vc_city"><?= w_t('City / Neighborhood', 'Ciudad o Vecindario') ?></label>
                                            <input type="text" id="vc_city" name="address_city" maxlength="60" placeholder="<?= w_t('e.g., Nashville / Brentwood', 'ej., Nashville / Antioch') ?>" autocomplete="address-level2">
                                        </div>
                                        <div class="form-field">
                                            <label for="vc_state"><?= w_t('State & ZIP', 'Estado y Código Postal') ?></label>
                                            <div style="display:grid; grid-template-columns:1fr 1.25fr; gap:0.5rem;">
                                                <input type="text" id="vc_state" name="address_state" maxlength="30" placeholder="TN" autocomplete="address-level1" aria-label="<?= w_t('State', 'Estado') ?>">
                                                <input type="text" id="vc_zip" name="address_zip" maxlength="20" placeholder="37211" autocomplete="postal-code" aria-label="<?= w_t('ZIP Code', 'Código Postal') ?>">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </details>
                        </div>

                        <p class="v-form-error" id="vcFormError" hidden></p>

                        <div style="display:flex; flex-wrap:wrap; gap:0.85rem; align-items:center; margin-top:1.25rem;">
                            <button type="submit" class="btn btn-primary" id="vcSubmitBtn">
                                <?= w_t('Submit Connection Card', 'Enviar Tarjeta de Conexión') ?>
                            </button>
                            <span style="font-size:0.86rem; color:var(--ink-faint);">
                                <?= w_t('Alerts our greeting team right away · Thank you for visiting!', 'Notifica a nuestro equipo de inmediato · ¡Gracias por visitarnos!') ?>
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
                            'We’ve notified our greeting team right away so we can welcome you properly. Feel free to stop by the Welcome Center in the foyer if you need directions to a Bible class or nursery check-in!',
                            'Hemos notificado de inmediato a nuestro equipo de bienvenida. Si necesita orientación hacia algún salón o clase bíblica, pase con confianza por nuestro Centro de Bienvenida.'
                        ) ?>
                    </p>
                    <div class="v-push-banner" id="vcThanksNotifPrompt" hidden style="margin:1.15rem 0;">
                        <div class="v-push-banner-copy">
                            <strong>&#128276; <?= w_t('Stay Connected with Our Greeting Team', 'Manténgase en Contacto con Nuestro Equipo') ?></strong>
                            <span id="vcThanksNotifText"><?= w_t('Turn on notifications so we can alert you if our greeting team replies to your questions in a welcome group chat.', 'Active las notificaciones para recibir un aviso cuando nuestro equipo responda en el chat de bienvenida.') ?></span>
                        </div>
                        <div class="v-push-banner-btns">
                            <button type="button" class="btn btn-primary btn-sm" id="vcEnableNotifBtn"><?= w_t('Enable Notifications', 'Activar Notificaciones') ?></button>
                        </div>
                    </div>
                    <div style="display:flex; flex-wrap:wrap; gap:0.75rem; margin-top:1rem;">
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

<div class="v-toast" id="vToast" hidden aria-live="polite"></div>

<?php
woodson_render_footer('', $extraScripts);
