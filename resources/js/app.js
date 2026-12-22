// ---------------------------------------------------------
// Responsive header: hamburger button opens / closes the mobile menu
// ---------------------------------------------------------
const toggle = document.querySelector('[data-menu-toggle]');
const menu = document.querySelector('[data-mobile-menu]');

if (toggle && menu) {
    const setOpen = (open) => {
        menu.classList.toggle('hidden', !open);
        toggle.setAttribute('aria-expanded', String(open));
        toggle.querySelector('[data-icon-open]')?.classList.toggle('hidden', open);
        toggle.querySelector('[data-icon-close]')?.classList.toggle('hidden', !open);
    };

    toggle.addEventListener('click', () => setOpen(menu.classList.contains('hidden')));

    // close with Esc, after tapping a link, or when the screen grows to desktop size
    document.addEventListener('keydown', (e) => e.key === 'Escape' && setOpen(false));
    menu.querySelectorAll('a').forEach((a) => a.addEventListener('click', () => setOpen(false)));
    const desktopQuery = toggle.classList.contains('xl:hidden') ? '(min-width: 1280px)' : '(min-width: 1024px)';
    window.matchMedia(desktopQuery).addEventListener('change', (e) => e.matches && setOpen(false));
}

// ---------------------------------------------------------
// Explore Vendors directory interactivity
// ---------------------------------------------------------
if (document.querySelector('[data-directory]')) {
    import('./explore-vendors.js');
}

// ---------------------------------------------------------
// Vendor Profile page interactivity
// ---------------------------------------------------------
if (document.querySelector('[data-vendor-profile]')) {
    import('./vendor-profile.js');
}

// ---------------------------------------------------------
// Digital Invitation Studio (editor autosave + live preview)
// ---------------------------------------------------------
if (document.getElementById('studio-form')) {
    import('./invitation-studio.js');
}

// ---------------------------------------------------------
// Notification bell popover (<x-ws.notification-bell>)
// Works on any layout: dashboard, vendor and admin.
// ---------------------------------------------------------
document.querySelectorAll('[data-notification-bell]').forEach((bell) => {
    const toggle = bell.querySelector('[data-notification-toggle]');
    const popover = bell.querySelector('[data-notification-popover]');
    if (!toggle || !popover) return;

    const setOpen = (open) => {
        popover.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
    };

    toggle.addEventListener('click', (e) => {
        e.preventDefault();
        const willOpen = popover.hidden;

        // Close any other bell popovers before opening this one.
        document.querySelectorAll('[data-notification-bell]').forEach((other) => {
            if (other === bell) return;
            other.querySelector('[data-notification-popover]')?.setAttribute('hidden', '');
            other.querySelector('[data-notification-toggle]')?.setAttribute('aria-expanded', 'false');
        });

        setOpen(willOpen);
    });

    document.addEventListener('click', (e) => {
        if (popover.hidden || bell.contains(e.target)) return;
        setOpen(false);
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !popover.hidden) {
            setOpen(false);
            toggle.focus();
        }
    });
});
