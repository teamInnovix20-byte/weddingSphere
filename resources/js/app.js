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
// Booking & payment demo (shared localStorage workflow)
// ---------------------------------------------------------
if (document.querySelector('[data-bookings-app]')) {
    import('./my-bookings.js');
}

if (document.querySelector('[data-checkout-app]')) {
    import('./booking-checkout.js');
}

if (document.querySelector('[data-confirmation-app]')) {
    import('./booking-confirmation.js');
}

if (document.querySelector('[data-invoices-app]')) {
    import('./booking-invoices.js');
}

if (document.querySelector('[data-vendor-booking-requests]')) {
    import('./vendor-booking-requests.js');
}
