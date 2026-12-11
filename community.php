<?php
require_once __DIR__ . '/partials/layout.php';

woodson_render_header(
    'community',
    w_t('Community Portal', 'Portal Comunitario'),
    w_t(
        'Food pantry, clothing assistance, free ministerial counseling, support groups, and Bible study help from Woodson Chapel Church of Christ in South Nashville.',
        'Despensa de alimentos, ayuda de ropa, consejería ministerial gratuita, grupos de apoyo y estudio bíblico en la Iglesia de Cristo Woodson Chapel.'
    )
);
?>

<section class="page-masthead">
    <div class="container masthead-grid">
        <div>
            <span class="eyebrow"><?= w_t('Community Portal', 'Portal Comunitario') ?></span>
            <h1 class="page-title"><?= w_t('Need a hand? Start here.', '¿Necesita una mano? Comience aquí.') ?></h1>
            <p class="page-subtitle">
                <?= w_t(
                    'You don’t have to be a member to get help. Food, clothing, counseling, support groups, or just someone to answer a question about the Bible: give us a call and we’ll take it from there.',
                    'No necesita ser miembro para recibir ayuda. Alimentos, ropa, consejería, grupos de apoyo o alguien que responda sus preguntas sobre la Biblia: llámenos y con gusto le ayudaremos.'
                ) ?>
            </p>
        </div>
        <div class="masthead-aside">
            <span class="eyebrow eyebrow-slate" style="margin-bottom:0.3rem;"><?= w_t('Quick contacts', 'Contactos rápidos') ?></span>
            <p style="font-size:0.96rem; margin-bottom:0.75rem;">
                <strong><?= w_t('Church office & pantry:', 'Oficina y despensa:') ?></strong><br><a href="<?= htmlspecialchars($WOODSON_SITE['phone_href']) ?>">(615) 833-8480</a><br>
                <strong><?= w_t('Counseling & Bible study:', 'Consejería y estudio bíblico:') ?></strong><br><a href="<?= htmlspecialchars($WOODSON_SITE['counseling_phone_href']) ?>">(615) 606-0576</a>
            </p>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="grid-2">
            <article class="card">
                <div class="card-media">
                    <img src="https://images.squarespace-cdn.com/content/v1/5dae04b9a24bbc53594ba819/49dd05d5-d713-4c20-bddc-bf8c7a2280b8/Food+Box.jpg?format=1000w" alt="Food pantry box" loading="lazy">
                </div>
                <div class="card-body">
                    <span class="meta-tag meta-tag-cedar" style="align-self:flex-start; margin-bottom:0.6rem;"><?= w_t('Monday – Thursday · 10 AM – 3 PM', 'Lunes – Jueves · 10 AM – 3 PM') ?></span>
                    <h2 class="card-title"><?= w_t('Food Pantry & Benevolence', 'Despensa de Alimentos y Benevolencia') ?></h2>
                    <p style="color:var(--ink-soft);">
                        <?= w_t(
                            'We have an active pantry and benevolence program. Food boxes and assistance are available Monday through Thursday from 10 a.m. to 3 p.m. Need a different time? Call and we’ll make arrangements.',
                            'Contamos con una despensa activa y programa de benevolencia. El horario normal para recoger cajas de alimentos es de lunes a jueves de 10:00 a.m. a 3:00 p.m. Si necesita otro horario, llámenos para coordinar.'
                        ) ?>
                    </p>
                    <div class="card-footer">
                        <a class="btn btn-primary btn-sm" href="<?= htmlspecialchars($WOODSON_SITE['phone_href']) ?>"><?= w_t('Call (615) 833-8480', 'Llamar (615) 833-8480') ?></a>
                        <a href="<?= htmlspecialchars($WOODSON_SITE['maps_url']) ?>" target="_blank" rel="noopener"><?= w_t('Directions &rarr;', 'Cómo llegar &rarr;') ?></a>
                    </div>
                </div>
            </article>

            <article class="card">
                <div class="card-media">
                    <img src="https://images.squarespace-cdn.com/content/v1/5dae04b9a24bbc53594ba819/3c136549-a654-42cc-af92-c13b6f24e417/Clothing.jpg?format=1000w" alt="Clothing assistance" loading="lazy">
                </div>
                <div class="card-body">
                    <span class="meta-tag" style="align-self:flex-start; margin-bottom:0.6rem;">ThriftSmart · Nolensville Road</span>
                    <h2 class="card-title"><?= w_t('Clothing & Related Assistance', 'Ropa y Asistencia Relacionada') ?></h2>
                    <p style="color:var(--ink-soft);">
                        <?= w_t(
                            'Woodson Chapel has a great relationship with ThriftSmart on Nolensville Road. A few times a year ThriftSmart sends gift cards to the church to share with the community. Call to check availability.',
                            'Woodson Chapel mantiene una excelente relación con ThriftSmart en Nolensville Road. Periódicamente durante el año nos envían tarjetas de regalo para compartir con la comunidad. Llame para consultar disponibilidad.'
                        ) ?>
                    </p>
                    <div class="card-footer">
                        <a class="btn btn-outline btn-sm" href="<?= htmlspecialchars($WOODSON_SITE['phone_href']) ?>"><?= w_t('Check availability', 'Consultar disponibilidad') ?></a>
                    </div>
                </div>
            </article>
        </div>
    </div>
</section>

<section class="section section-alt" id="counseling">
    <div class="container care-layout">
        <div class="counselor-box">
            <div class="counselor-header">
                <img src="https://images.squarespace-cdn.com/content/v1/5dae04b9a24bbc53594ba819/25d79685-bf65-4722-a4c4-670e3bdd9b3a/Philip+Heffington.jpg?format=500w" alt="Philip Heffington" loading="lazy">
                <div>
                    <span class="eyebrow eyebrow-slate" style="margin-bottom:0.15rem;"><?= w_t('Outreach Minister', 'Ministro de Alcance') ?></span>
                    <h3 style="margin:0; font-size:1.4rem;">Philip Heffington</h3>
                </div>
            </div>
            <p style="font-size:0.96rem; color:var(--ink-soft);">
                <?= w_t(
                    'Philip holds a Master of Ministry in Bible and Ministerial Counseling from Heritage Christian University and several AIHCP counseling certifications. He was baptized at Woodson Chapel almost 50 years ago.',
                    'Philip cuenta con una Maestría en Ministerio en Biblia y Consejería Ministerial de Heritage Christian University y diversas certificaciones AIHCP. Fue bautizado en Woodson Chapel hace casi 50 años.'
                ) ?>
            </p>
            <div style="display:flex; flex-wrap:wrap; gap:0.6rem;">
                <a class="btn btn-primary btn-sm" href="<?= htmlspecialchars($WOODSON_SITE['counseling_phone_href']) ?>">(615) 606-0576</a>
                <a class="btn btn-outline btn-sm" href="mailto:<?= htmlspecialchars($WOODSON_SITE['philip_email']) ?>"><?= htmlspecialchars($WOODSON_SITE['philip_email']) ?></a>
            </div>
        </div>

        <div class="care-items">
            <div class="care-item">
                <h3><?= w_t('Counseling & Related Services', 'Consejería y Servicios Relacionados') ?></h3>
                <p style="font-size:0.95rem; color:var(--ink-soft);">
                    <?= w_t(
                        'Counseling is available <strong>at no charge</strong> from certified ministerial counselor Philip Heffington. Call to set up a time. When it makes sense, he can also refer you to other resources.',
                        'La consejería está disponible <strong>sin costo</strong> con el consejero ministerial certificado Philip Heffington. Llame para agendar una cita; también podemos referirle a otros recursos cuando sea necesario.'
                    ) ?>
                </p>
            </div>
            <div class="care-item">
                <h3><?= w_t('Spiritual Needs', 'Necesidades Espirituales') ?></h3>
                <p style="font-size:0.95rem; color:var(--ink-soft);">
                    <?= w_t(
                        'Got a question about the Bible or faith? We offer online Bible classes and in-person studies, in a group or one-on-one, and we’ll do our best to answer whatever you’re wondering about.',
                        '¿Tiene preguntas sobre la Biblia o la fe? Ofrecemos clases bíblicas en línea y estudios presenciales, en grupo o individuales.'
                    ) ?>
                </p>
            </div>
            <div class="care-item" style="grid-column:1 / -1;">
                <span class="meta-tag meta-tag-clay" style="margin-bottom:0.6rem;"><?= w_t('Meets monthly', 'Reuniones mensuales') ?></span>
                <h3><?= w_t('Support Groups', 'Grupos de Apoyo') ?></h3>
                <p style="font-size:0.95rem; color:var(--ink-soft);">
                    <?= w_t(
                        'Monthly groups for anyone affected by <strong>divorce</strong>, <strong>grief</strong>, or <strong>trauma</strong>, and for parents whose <strong>children have walked away from their faith</strong>. Sign up for any or all of them.',
                        'Grupos mensuales para quienes han sido afectados por <strong>divorcio</strong>, <strong>duelo</strong> o <strong>trauma</strong>, y para padres cuyos <strong>hijos se han alejado de la fe</strong>. Inscríbase a cualquiera de ellos.'
                    ) ?>
                </p>
                <a class="btn btn-slate btn-sm" href="<?= htmlspecialchars($WOODSON_SITE['breeze_support_groups']) ?>" target="_blank" rel="noopener"><?= w_t('Sign up for a support group', 'Inscribirse a un grupo de apoyo') ?></a>
            </div>
        </div>
    </div>
</section>

<?php
woodson_render_footer();
