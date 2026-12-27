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
// Artisan chat (floating messenger dock + full Messages pages)
// ---------------------------------------------------------
if (document.querySelector('[data-chat-dock], [data-chat-page]')) {
    import('./chat.js');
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

        // Close any other bell popovers and open profile menus before opening this one.
        document.querySelectorAll('[data-notification-bell]').forEach((other) => {
            if (other === bell) return;
            other.querySelector('[data-notification-popover]')?.setAttribute('hidden', '');
            other.querySelector('[data-notification-toggle]')?.setAttribute('aria-expanded', 'false');
        });
        document.querySelectorAll('[data-profile-menu]').forEach((menuWrap) => {
            menuWrap.querySelector('[data-profile-menu-popover]')?.setAttribute('hidden', '');
            menuWrap.querySelector('[data-profile-menu-toggle]')?.setAttribute('aria-expanded', 'false');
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

    // Live polling: keep the badge and freshly opened popover up to date
    // without a full page refresh. Errors are ignored so the bell simply
    // tries again on the next tick.
    const pollUrl = bell.dataset.notificationPollUrl;
    const pollInterval = parseInt(bell.dataset.notificationPollInterval || '0', 10);
    const emptyTitle = bell.dataset.notificationEmptyTitle || '';
    const emptyMessage = bell.dataset.notificationEmptyMessage || '';
    let polling = false;

    const applyBellPayload = (payload) => {
        if (!payload || typeof payload !== 'object') return;

        const unread = Math.max(0, parseInt(payload.unread, 10) || 0);
        toggle.setAttribute(
            'aria-label',
            unread > 0 ? `Notifications (${unread} unread)` : 'Notifications'
        );

        let badge = toggle.querySelector('[data-bell-count]');
        if (unread > 0) {
            if (!badge) {
                badge = document.createElement('span');
                badge.setAttribute('data-bell-count', '');
                badge.className = 'absolute -right-0.5 -top-0.5 inline-flex min-w-[16px] items-center justify-center rounded-full bg-[#c43d4b] px-1 text-[9px] font-bold leading-4 text-white ring-2 ring-white';
                toggle.appendChild(badge);
            }
            badge.textContent = unread > 99 ? '99+' : String(unread);
        } else if (badge) {
            badge.remove();
        }

        if (typeof payload.popover_html === 'string') {
            popover.innerHTML = payload.popover_html;
        }
    };

    const poll = async () => {
        if (!pollUrl || polling || document.hidden) return;

        polling = true;
        try {
            const url = new URL(pollUrl, window.location.href);
            if (emptyTitle) url.searchParams.set('empty_title', emptyTitle);
            if (emptyMessage) url.searchParams.set('empty_message', emptyMessage);

            const response = await fetch(url.toString(), {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
                cache: 'no-store',
            });

            if (!response.ok) return;
            applyBellPayload(await response.json());
        } catch (error) {
            // Network/parse failures are non-fatal; the next poll retries.
        } finally {
            polling = false;
        }
    };

    if (pollUrl && pollInterval > 0) {
        poll();
        setInterval(poll, pollInterval);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) poll();
        });
        window.addEventListener('focus', poll);
    }
});
// ---------------------------------------------------------
// Header avatar profile dropdown (<x-avatar />)
// ---------------------------------------------------------
document.querySelectorAll('[data-profile-menu]').forEach((menuWrap) => {
    const profileToggle = menuWrap.querySelector('[data-profile-menu-toggle]');
    const popover = menuWrap.querySelector('[data-profile-menu-popover]');
    if (!profileToggle || !popover) return;

    const setOpen = (open) => {
        popover.hidden = !open;
        profileToggle.setAttribute('aria-expanded', String(open));
    };

    profileToggle.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        const willOpen = popover.hidden;

        // Close other profile dropdowns and notification bell popovers
        document.querySelectorAll('[data-profile-menu]').forEach((other) => {
            if (other === menuWrap) return;
            other.querySelector('[data-profile-menu-popover]')?.setAttribute('hidden', '');
            other.querySelector('[data-profile-menu-toggle]')?.setAttribute('aria-expanded', 'false');
        });
        document.querySelectorAll('[data-notification-bell]').forEach((bell) => {
            bell.querySelector('[data-notification-popover]')?.setAttribute('hidden', '');
            bell.querySelector('[data-notification-toggle]')?.setAttribute('aria-expanded', 'false');
        });

        setOpen(willOpen);
    });

    document.addEventListener('click', (e) => {
        if (popover.hidden || menuWrap.contains(e.target)) return;
        setOpen(false);
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !popover.hidden) {
            setOpen(false);
            profileToggle.focus();
        }
    });
});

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
