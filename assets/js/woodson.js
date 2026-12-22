/* ==========================================================================
   Woodson Chapel Church of Christ — Interactive Client Enhancements
   ========================================================================== */

document.addEventListener('DOMContentLoaded', () => {
    const isEs = (document.documentElement.lang || 'en').toLowerCase().startsWith('es');

    // 1. Mobile navigation drawer toggle (with body scroll lock so drawer scrolls, not background)
    const menuBtn = document.getElementById('woodsonMenuBtn');
    const mobileDrawer = document.getElementById('woodsonMobileDrawer');
    if (menuBtn && mobileDrawer) {
        let menuSavedScrollY = 0;
        let menuScrollLocked = false;
        const syncMenuScrollLock = (isOpen) => {
            if (isOpen && !menuScrollLocked) {
                menuSavedScrollY = window.scrollY || window.pageYOffset || 0;
                menuScrollLocked = true;
                document.documentElement.classList.add('w-menu-open');
                document.body.classList.add('w-menu-open');
                document.body.style.top = `-${menuSavedScrollY}px`;
            } else if (!isOpen && menuScrollLocked) {
                menuScrollLocked = false;
                document.documentElement.classList.remove('w-menu-open');
                document.body.classList.remove('w-menu-open');
                document.body.style.top = '';
                window.scrollTo(0, menuSavedScrollY);
            }
        };
        menuBtn.addEventListener('click', () => {
            const willOpen = menuBtn.getAttribute('aria-expanded') !== 'true';
            menuBtn.setAttribute('aria-expanded', String(willOpen));
            mobileDrawer.classList.toggle('is-open', willOpen);
            syncMenuScrollLock(willOpen);
            const lbl = menuBtn.querySelector('.menu-label');
            if (lbl) {
                lbl.textContent = willOpen
                    ? (isEs ? 'Cerrar' : 'Close')
                    : (isEs ? 'Menú' : 'Menu');
            }
        });
        // Keep scroll lock in sync if another script closes the drawer
        new MutationObserver(() => {
            syncMenuScrollLock(mobileDrawer.classList.contains('is-open'));
        }).observe(mobileDrawer, { attributes: true, attributeFilter: ['class'] });
    }

    // 2. Live Nashville (America/Chicago) "Next Gathering" banner
    const nextServiceEl = document.getElementById('nextServiceText');
    if (nextServiceEl) {
        try {
            const now = new Date();
            const parts = new Intl.DateTimeFormat('en-US', {
                timeZone: 'America/Chicago',
                weekday: 'short',
                hour: 'numeric',
                minute: 'numeric',
                hour12: false
            }).formatToParts(now);

            const map = {};
            parts.forEach(p => { map[p.type] = p.value; });
            const dayMap = { Sun: 0, Mon: 1, Tue: 2, Wed: 3, Thu: 4, Fri: 5, Sat: 6 };
            const d = dayMap[map.weekday] ?? now.getDay();
            const mins = (parseInt(map.hour || '0', 10) % 24) * 60 + parseInt(map.minute || '0', 10);

            let msg = isEs
                ? 'Acompáñenos este domingo — Adoración 9:00 AM y Clase Bíblica 10:15 AM'
                : 'Join us this Sunday — Worship at 9:00 AM & Bible Class at 10:15 AM';
            if (d === 0) {
                if (mins < 9 * 60) {
                    msg = isEs
                        ? '¡Buenos días! La adoración dominical comienza hoy a las 9:00 AM (Clase Bíblica 10:15 AM)'
                        : 'Good morning! Sunday Worship begins today at 9:00 AM (Bible Class at 10:15 AM)';
                } else if (mins < 10 * 60 + 15) {
                    msg = isEs
                        ? 'La adoración está en curso — Clases Bíblicas para todas las edades a las 10:15 AM'
                        : 'Morning Worship is underway — Bible Classes for all ages start at 10:15 AM';
                } else if (mins < 17 * 60) {
                    msg = isEs
                        ? '¿Nos acompaña esta tarde? Adoración dominical a las 5:00 PM'
                        : 'Joining us tonight? Sunday Evening Worship gathers at 5:00 PM';
                } else {
                    msg = isEs
                        ? 'Estudio Bíblico entre semana: miércoles a las 5:00 PM (Oct–May) y 7:00 PM'
                        : 'Midweek Bible Study meets Wednesday at 5:00 PM (Oct–May) & 7:00 PM';
                }
            } else if (d === 1 || d === 2) {
                msg = isEs
                    ? 'Este miércoles: Clase de Damas 10:00 AM · Estudio Temprano 5:00 PM · Estudio 7:00 PM'
                    : 'This Wednesday: Ladies Class 10:00 AM · Early Study 5:00 PM · Evening Study 7:00 PM';
            } else if (d === 3) {
                if (mins < 10 * 60) {
                    msg = isEs
                        ? 'Hoy en Woodson: Clase de Damas a las 10:00 AM y Estudio Bíblico a las 7:00 PM'
                        : 'Today at Woodson: Ladies Bible Class at 10:00 AM & Evening Bible Study at 7:00 PM';
                } else if (mins < 19 * 60) {
                    msg = isEs
                        ? 'Esta noche en Woodson: Estudio Bíblico para todas las edades a las 7:00 PM (Temprano 5:00 PM)'
                        : 'Tonight at Woodson: Midweek Bible Study for all ages at 7:00 PM (Early Study 5:00 PM)';
                } else {
                    msg = isEs
                        ? 'Este domingo en Woodson: Adoración a las 9:00 AM y Clase Bíblica a las 10:15 AM'
                        : 'This Sunday at Woodson: Morning Worship at 9:00 AM & Bible Class at 10:15 AM';
                }
            } else if (d === 6) {
                msg = isEs
                    ? '¡Nos encantaría verle mañana! Adoración dominical 9:00 AM · Vestimenta casual'
                    : 'We’d love to see you tomorrow! Sunday Worship at 9:00 AM · Casual dress, friendly faces';
            }
            nextServiceEl.textContent = msg;
        } catch (_) {
            // Keep default server-rendered text
        }
    }

    // 3. Interactive Tabbed Explorers (Life-Stage Explorer, Language Toggle, etc.)
    document.querySelectorAll('[data-tab-group]').forEach(group => {
        const groupName = group.getAttribute('data-tab-group');
        const buttons = group.querySelectorAll('[data-tab-target]');
        const panels = document.querySelectorAll(`[data-tab-panel="${groupName}"]`);

        buttons.forEach(btn => {
            btn.addEventListener('click', () => {
                const targetId = btn.getAttribute('data-tab-target');
                buttons.forEach(b => {
                    const active = b === btn;
                    b.classList.toggle('is-active', active);
                    b.setAttribute('aria-selected', String(active));
                });
                panels.forEach(panel => {
                    panel.classList.toggle('is-active', panel.id === targetId);
                });
            });
        });
    });

    // 4. Category & Search Filters (Missions region filter, Deacons ministry filter)
    document.querySelectorAll('[data-filter-root]').forEach(root => {
        const buttons = root.querySelectorAll('[data-filter-btn]');
        const searchInput = root.querySelector('[data-filter-search]');
        const items = root.querySelectorAll('[data-filter-item]');
        const countEl = root.querySelector('[data-filter-count]');
        let activeCategory = 'all';

        const applyFilter = () => {
            const query = (searchInput ? searchInput.value : '').trim().toLowerCase();
            let shown = 0;
            items.forEach(item => {
                const cats = (item.getAttribute('data-category') || '').toLowerCase();
                const text = item.textContent.toLowerCase();
                const catMatch = activeCategory === 'all' || cats.split(',').includes(activeCategory);
                const queryMatch = !query || text.includes(query);
                const visible = catMatch && queryMatch;
                item.style.display = visible ? '' : 'none';
                if (visible) shown++;
            });
            if (countEl) {
                countEl.textContent = isEs
                    ? `Mostrando ${shown} de ${items.length}`
                    : `Showing ${shown} of ${items.length}`;
            }
        };

        buttons.forEach(btn => {
            btn.addEventListener('click', () => {
                activeCategory = btn.getAttribute('data-filter-btn') || 'all';
                buttons.forEach(b => b.classList.toggle('is-active', b === btn));
                applyFilter();
            });
        });

        if (searchInput) {
            searchInput.addEventListener('input', applyFilter);
        }
    });

    // 5. Friendly "Plan Your Visit" Email Composer (opens pre-filled email to office@woodsonchapel.com or Breeze form)
    const visitForm = document.getElementById('planVisitForm');
    if (visitForm) {
        visitForm.addEventListener('submit', e => {
            e.preventDefault();
            const name = (visitForm.querySelector('[name="visitor_name"]')?.value || '').trim();
            const service = (visitForm.querySelector('[name="service_time"]')?.value || '').trim();
            const group = (visitForm.querySelector('[name="family_notes"]')?.value || '').trim();
            const questions = (visitForm.querySelector('[name="questions"]')?.value || '').trim();

            const lines = [
                `Hello Woodson Chapel team,`,
                ``,
                `I'm planning a visit and wanted to say hello ahead of time!`,
                name ? `Name: ${name}` : '',
                service ? `Planning to attend: ${service}` : '',
                group ? `Who's coming / ages for Bible class: ${group}` : '',
                questions ? `Questions: ${questions}` : '',
                ``
            ].filter(Boolean).join('\r\n');

            const subject = encodeURIComponent(`Planning a Visit to Woodson Chapel${name ? ' — ' + name : ''}`);
            const body = encodeURIComponent(lines);
            window.location.href = `mailto:office@woodsonchapel.com?subject=${subject}&body=${body}`;

            const status = document.getElementById('visitFormStatus');
            if (status) {
                status.hidden = false;
            }
        });
    }

    // 6. Dismissible Floating Layout & Theme Switcher
    const dock = document.getElementById('woodsonThemeDock');
    const toggleBtn = document.getElementById('woodsonThemeToggle');
    const popover = document.getElementById('woodsonThemePopover');
    const closeBtn = document.getElementById('woodsonThemeClose');
    const dismissBtn = document.getElementById('woodsonThemeDismiss');
    const dismissInsideBtn = document.getElementById('woodsonThemeDismissInside');
    const restoreBtn = document.getElementById('woodsonRestoreThemes');
    const themeBtns = document.querySelectorAll('[data-set-theme]');

    if (dock && toggleBtn && popover) {
        const validThemes = ['limestone', 'sanctuary', 'journal', 'modern-civic', 'hearth', 'vespers'];

        const applyTheme = (theme) => {
            const safe = validThemes.includes(theme) ? theme : 'limestone';
            document.body.setAttribute('data-theme', safe);
            localStorage.setItem('woodson_theme', safe);
            themeBtns.forEach(btn => {
                const active = btn.getAttribute('data-set-theme') === safe;
                btn.classList.toggle('is-active', active);
                btn.setAttribute('aria-checked', String(active));
            });
        };

        // Respect URL ?theme= override or saved theme
        const urlTheme = new URLSearchParams(window.location.search).get('theme');
        const initialTheme = (urlTheme && validThemes.includes(urlTheme))
            ? urlTheme
            : (localStorage.getItem('woodson_theme') || 'limestone');
        applyTheme(initialTheme);

        // Respect dismissed state
        if (localStorage.getItem('woodson_theme_dock_dismissed') === '1') {
            dock.hidden = true;
        }

        const setPopoverOpen = (open) => {
            popover.hidden = !open;
            toggleBtn.setAttribute('aria-expanded', String(open));
        };

        toggleBtn.addEventListener('click', () => setPopoverOpen(popover.hidden));
        if (closeBtn) closeBtn.addEventListener('click', () => setPopoverOpen(false));

        const dismissDock = () => {
            setPopoverOpen(false);
            dock.hidden = true;
            localStorage.setItem('woodson_theme_dock_dismissed', '1');
        };
        if (dismissBtn) dismissBtn.addEventListener('click', dismissDock);
        if (dismissInsideBtn) dismissInsideBtn.addEventListener('click', dismissDock);

        if (restoreBtn) {
            restoreBtn.addEventListener('click', () => {
                localStorage.removeItem('woodson_theme_dock_dismissed');
                dock.hidden = false;
                setPopoverOpen(true);
            });
        }

        themeBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                applyTheme(btn.getAttribute('data-set-theme'));
            });
        });

        document.addEventListener('click', (e) => {
            if (!popover.hidden && !dock.contains(e.target) && e.target !== restoreBtn) {
                setPopoverOpen(false);
            }
        });
    }
});
