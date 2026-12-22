import {
    STATUS_TABS,
    escapeHtml,
    formatDate,
    formatDateTime,
    getBookings,
    icon,
    initials,
    markNoticeSeen,
    money,
    moneyDecimal,
    paymentSummary,
    statusMeta,
    subscribe,
} from './booking-store.js';
import { initBookingRequest } from './booking-request.js';

const BTN = {
    primary: 'inline-flex items-center justify-center gap-1.5 rounded-lg bg-wine px-3.5 py-2 text-[12px] font-semibold text-white shadow-xs transition hover:bg-wine-hover hover:shadow-md hover:shadow-wine/25',
    soft: 'inline-flex items-center justify-center gap-1.5 rounded-lg bg-chip-2 px-3.5 py-2 text-[12px] font-semibold text-wine-dark transition hover:bg-[#efdfdc]',
    outline: 'inline-flex items-center justify-center gap-1.5 rounded-lg border border-line bg-white px-3.5 py-2 text-[12px] font-semibold text-ink shadow-2xs transition hover:border-wine/30 hover:bg-bg-soft hover:text-wine',
    gold: 'inline-flex items-center justify-center gap-1.5 rounded-lg bg-[#fdebc9] px-3.5 py-2 text-[12px] font-semibold text-[#7a5a14] transition hover:bg-[#fbe0ab]',
};

const BADGE_TONES = {
    green: 'bg-[#dcf3dc] text-[#1f5a2c]',
    gold: 'bg-[#fdebc9] text-[#7a5a14]',
    red: 'bg-[#fde3e3] text-[#b3262f]',
    wine: 'bg-wine-dark text-white',
    gray: 'bg-[#efe5e3] text-[#4a3a3f]',
    outline: 'border border-line bg-white text-muted',
};

function badge(tone, label, iconName = null) {
    return `<span class="inline-flex items-center gap-1 whitespace-nowrap rounded-full px-2 py-[3px] text-[9.5px] font-bold uppercase leading-none tracking-[.03em] ${BADGE_TONES[tone] || BADGE_TONES.gray}">${iconName ? icon(iconName, 'size-3') : ''}${escapeHtml(label)}</span>`;
}

function thumbnail(booking, sizeClass = 'h-32 w-full md:w-[180px]') {
    const vendor = booking.vendor || {};
    return `
        <div class="relative ${sizeClass} shrink-0 overflow-hidden rounded-lg bg-gradient-to-br from-[#8a6a3a] to-[#3d2a1c]">
            <span class="absolute inset-0 flex items-center justify-center font-serif text-[22px] font-semibold text-white/85">${escapeHtml(initials(vendor.name))}</span>
            ${vendor.image ? `<img src="${escapeHtml(vendor.image)}" alt="" class="relative size-full object-cover" loading="lazy" onerror="this.style.display='none'">` : ''}
            <span class="absolute bottom-2 left-2 rounded bg-black/45 px-1.5 py-0.5 font-mono text-[9px] font-semibold text-white backdrop-blur-xs">${escapeHtml(booking.reference)}</span>
        </div>`;
}

function cardActions(booking, urls) {
    const actions = [];
    const ref = encodeURIComponent(booking.reference);

    actions.push(`<button type="button" class="${BTN.soft}" data-details="${escapeHtml(booking.reference)}">${icon('eye')} View Details</button>`);

    if (booking.status === 'accepted') {
        actions.push(`<a href="${urls.checkoutUrl}?ref=${ref}" class="${BTN.primary}">${icon('lock')} Pay Deposit — ${escapeHtml(money(booking.pricing.deposit))}</a>`);
    } else if (booking.status === 'rejected') {
        const retry = `${urls.requestUrl}&vendor=${encodeURIComponent(booking.vendor.slug)}&package=${encodeURIComponent(booking.package.key)}`;
        actions.push(`<a href="${retry}" class="${BTN.outline}">Request Again</a>`);
    } else if (booking.payment) {
        actions.push(`<a href="${urls.paymentSuccessUrl}?ref=${ref}&txn=${encodeURIComponent(booking.payment.transactionRef)}" class="${BTN.primary}">${icon('receipt')} View Receipt</a>`);
        actions.push(`<a href="${urls.invoicesUrl}?ref=${ref}" class="${BTN.soft}">${icon('file')} View Invoice</a>`);
    }

    return actions.join('');
}

function renderCard(booking, urls, highlightedRef) {
    const status = statusMeta(booking.status);
    const payment = paymentSummary(booking);
    const addonNames = (booking.addons || []).map((addon) => addon.name);
    const packageLine = `${booking.package.name}${addonNames.length ? ` + ${addonNames.join(', ')}` : ''}`;
    const highlightClass = booking.reference === highlightedRef ? ' ring-2 ring-[#e0a030] ring-offset-2 ring-offset-bg' : '';

    let statusNote = '';
    if (booking.status === 'pending_approval') {
        statusNote = `<p class="mt-2 inline-flex items-start gap-1.5 rounded-lg bg-[#fff8ea] px-2.5 py-1.5 text-[10.5px] font-medium leading-relaxed text-[#7a5a14]">${icon('lock', 'mt-0.5 size-3')} Payment is not available until the vendor accepts this request.</p>`;
    } else if (booking.status === 'accepted') {
        statusNote = `<p class="mt-2 inline-flex items-start gap-1.5 rounded-lg bg-[#fff8ea] px-2.5 py-1.5 text-[10.5px] font-medium leading-relaxed text-[#7a5a14]">${icon('clock', 'mt-0.5 size-3')} Deposit is due now to confirm your booking.</p>`;
    } else if (booking.status === 'rejected') {
        statusNote = `<p class="mt-2 rounded-lg bg-[#fdecec] px-2.5 py-1.5 text-[10.5px] leading-relaxed text-[#b3262f]"><b>Reason:</b> ${escapeHtml(booking.rejectionReason || 'No reason given.')} Payment is not available.</p>`;
    } else if (booking.payment) {
        statusNote = `<p class="mt-2 inline-flex items-start gap-1.5 rounded-lg bg-[#f1f7f2] px-2.5 py-1.5 text-[10.5px] font-medium leading-relaxed text-[#236336]">${icon('check', 'mt-0.5 size-3')} Deposit paid on ${escapeHtml(formatDate(booking.payment.paidAt))}. Receipt ${escapeHtml(booking.payment.transactionRef)}.</p>`;
    }

    const order = [
        { icon: 'calendar', text: `${formatDate(booking.weddingDate)} · ${booking.eventName}`, tone: 'muted' },
        { icon: 'map-pin', text: booking.venue, tone: 'muted' },
        { icon: 'user', text: `${booking.guests} expected guest${booking.guests === 1 ? '' : 's'}`, tone: 'muted' },
    ];

    return `
    <article class="flex flex-col gap-4 rounded-xl border border-line/80 bg-white p-4 shadow-2xs transition duration-200 hover:-translate-y-0.5 hover:border-wine/20 hover:shadow-md md:flex-row md:items-center md:gap-5 md:p-5${highlightClass}"
             data-booking data-ref="${escapeHtml(booking.reference)}" data-status="${escapeHtml(booking.status)}" id="booking-card-${escapeHtml(booking.reference)}">
        ${thumbnail(booking)}
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-1.5">
                ${badge(status.tone, status.label, status.icon)}
                ${badge(payment.tone, payment.label)}
                <span class="text-[10px] font-medium text-muted">${escapeHtml(booking.vendor.categoryLabel)}</span>
            </div>
            <h2 class="mt-2 font-serif text-[19px] font-semibold leading-tight text-ink">${escapeHtml(booking.vendor.name)}</h2>
            <p class="mt-0.5 text-[11.5px] leading-relaxed text-muted">${escapeHtml(packageLine)}</p>
            <div class="mt-2.5 flex flex-wrap gap-x-4 gap-y-1.5 text-[10.5px] text-muted">
                ${order.map((line) => `<span class="inline-flex items-center gap-1.5">${icon(line.icon, 'size-3 text-wine/75')}<span>${escapeHtml(line.text)}</span></span>`).join('')}
            </div>
            ${statusNote}
        </div>
        <div class="flex shrink-0 flex-col gap-2.5 border-t border-line/60 pt-3 md:w-[240px] md:border-l md:border-t-0 md:pl-5 md:pt-0">
            <div class="text-left md:text-right">
                <p class="text-[9px] font-bold uppercase tracking-[.08em] text-muted">Total Booking Amount</p>
                <p class="font-serif text-[20px] font-semibold leading-tight text-wine-dark">${escapeHtml(money(booking.pricing.total))}</p>
                <p class="mt-0.5 text-[10.5px] font-medium ${payment.tone === 'green' ? 'text-[#2f7544]' : (payment.tone === 'gold' ? 'text-[#c47a14]' : 'text-muted')}">${escapeHtml(payment.text)}</p>
            </div>
            <div class="flex flex-wrap gap-1.5 md:justify-end">
                ${cardActions(booking, urls)}
            </div>
        </div>
    </article>`;
}

function modalDetails(booking, urls) {
    const status = statusMeta(booking.status);
    const payment = paymentSummary(booking);
    const ref = encodeURIComponent(booking.reference);
    const addonRows = (booking.addons || []).length
        ? booking.addons.map((addon) => `<div class="flex justify-between gap-3 text-[11px] text-muted"><span>${escapeHtml(addon.name)}</span><span class="font-medium text-ink">${escapeHtml(money(addon.price))}</span></div>`).join('')
        : '<div class="flex justify-between gap-3 text-[11px] text-muted"><span>Add-ons</span><span>None</span></div>';

    let actions = `<button type="button" class="${BTN.soft}" data-modal-close>Close</button>`;
    if (booking.status === 'accepted') {
        actions += `<a href="${urls.checkoutUrl}?ref=${ref}" class="${BTN.primary}">${icon('lock')} Pay Deposit — ${escapeHtml(money(booking.pricing.deposit))}</a>`;
    } else if (booking.status === 'rejected') {
        const retry = `${urls.requestUrl}&vendor=${encodeURIComponent(booking.vendor.slug)}&package=${encodeURIComponent(booking.package.key)}`;
        actions += `<a href="${retry}" class="${BTN.outline}">Request Again</a>`;
    } else if (booking.payment) {
        actions += `<a href="${urls.paymentSuccessUrl}?ref=${ref}&txn=${encodeURIComponent(booking.payment.transactionRef)}" class="${BTN.primary}">${icon('receipt')} View Receipt</a>`;
        actions += `<a href="${urls.invoicesUrl}?ref=${ref}" class="${BTN.soft}">View Invoice</a>`;
    }

    const history = (booking.history || []).slice().reverse().map((item) => {
        const meta = statusMeta(item.status);
        return `
            <li class="flex gap-3">
                <span class="mt-1 flex size-6 shrink-0 items-center justify-center rounded-full bg-[#fbf1ef] text-wine">${icon(meta.icon, 'size-3')}</span>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-[11.5px] font-bold text-ink">${escapeHtml(meta.label)}</p>
                        <span class="text-[10px] text-muted">${escapeHtml(formatDateTime(item.at))}</span>
                    </div>
                    <p class="text-[10.5px] leading-relaxed text-muted">${escapeHtml(item.note || '')}</p>
                </div>
            </li>`;
    }).join('');

    return `
        <div class="flex items-start justify-between gap-4 border-b border-line/70 px-5 py-4 sm:px-6">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-[.08em] text-gold-ink">Booking Details</p>
                <h2 class="mt-1 font-serif text-[22px] font-semibold text-wine-dark">${escapeHtml(booking.reference)}</h2>
                <div class="mt-2 flex flex-wrap items-center gap-1.5">
                    ${badge(status.tone, status.label, status.icon)}
                    ${badge(payment.tone, payment.label)}
                </div>
            </div>
            <button type="button" class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-chip text-wine-dark transition hover:bg-[#ecdcd9]" data-modal-close aria-label="Close booking details">
                ${icon('x', 'size-4')}
            </button>
        </div>
        <div class="max-h-[66vh] space-y-5 overflow-y-auto px-5 py-5 sm:px-6">
            <div class="flex items-start gap-3 rounded-xl bg-[#fbf3f1] p-3.5">
                ${thumbnail(booking, 'h-20 w-24 md:w-24')}
                <div class="min-w-0">
                    <p class="text-[9.5px] font-bold uppercase tracking-[.08em] text-[#8a6410]">${escapeHtml(booking.vendor.categoryLabel)}</p>
                    <h3 class="font-serif text-[18px] font-semibold leading-tight text-wine-dark">${escapeHtml(booking.vendor.name)}</h3>
                    <p class="mt-0.5 text-[11px] text-muted">${escapeHtml(booking.package.name)}</p>
                    <p class="mt-1 text-[11px] text-muted">${escapeHtml(booking.vendor.tagline || '')}</p>
                </div>
            </div>

            ${booking.status === 'rejected' ? `
                <div class="rounded-xl border border-[#f5c2c7] bg-[#fdecec] px-4 py-3">
                    <p class="text-[10px] font-bold uppercase tracking-[.08em] text-[#b3262f]">Rejection reason</p>
                    <p class="mt-1 text-[12px] leading-relaxed text-[#8f2430]">${escapeHtml(booking.rejectionReason || 'No reason given.')}</p>
                    <p class="mt-1 text-[10.5px] text-[#b3262f]">Payment is not available for this booking.</p>
                </div>` : ''}

            <div class="grid gap-3 sm:grid-cols-2">
                <div class="rounded-xl border border-line/70 p-3.5">
                    <p class="inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-[.08em] text-muted">${icon('calendar', 'size-3')} Wedding date</p>
                    <p class="mt-1 text-[12.5px] font-bold text-ink">${escapeHtml(formatDate(booking.weddingDate))}</p>
                    <p class="text-[11px] text-muted">${escapeHtml(booking.startTime)} · ${escapeHtml(booking.eventName)}</p>
                </div>
                <div class="rounded-xl border border-line/70 p-3.5">
                    <p class="inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-[.08em] text-muted">${icon('map-pin', 'size-3')} Venue</p>
                    <p class="mt-1 text-[12.5px] font-bold text-ink">${escapeHtml(booking.venue)}</p>
                    <p class="text-[11px] text-muted">${escapeHtml(booking.guests)} expected guest${booking.guests === 1 ? '' : 's'}</p>
                </div>
            </div>

            <div>
                <h3 class="font-serif text-[17px] font-semibold text-wine-dark">Price Breakdown</h3>
                <dl class="mt-2 space-y-1.5 rounded-xl bg-[#fbf3f1] p-4 text-[11.5px]">
                    <div class="flex justify-between gap-3"><dt class="text-muted">Package</dt><dd class="font-semibold text-ink">${escapeHtml(money(booking.pricing.packagePrice))}</dd></div>
                    ${addonRows}
                    <div class="flex justify-between gap-3 border-t border-line/70 pt-2"><dt class="font-semibold text-ink">Total booking amount</dt><dd class="font-bold text-ink">${escapeHtml(money(booking.pricing.total))}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Deposit (20%)</dt><dd class="font-semibold text-wine-dark">${escapeHtml(money(booking.pricing.deposit))}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Balance later</dt><dd class="font-semibold text-ink">${escapeHtml(money(booking.pricing.balance))}</dd></div>
                </dl>
            </div>

            ${booking.payment ? `
                <div class="rounded-xl border border-[#c7e2cc] bg-[#f2f9f3] p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-[.08em] text-[#236336]">${icon('circle-check', 'size-3')} Payment recorded</p>
                        <span class="font-mono text-[10.5px] font-semibold text-[#236336]">${escapeHtml(booking.payment.transactionRef)}</span>
                    </div>
                    <dl class="mt-2 grid gap-1.5 text-[11px] sm:grid-cols-2">
                        <div class="flex justify-between gap-3"><dt class="text-muted">Amount paid</dt><dd class="font-bold text-ink">${escapeHtml(moneyDecimal(booking.payment.amount))}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-muted">Payment method</dt><dd class="font-medium text-ink">${escapeHtml(booking.payment.methodLabel)}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-muted">Paid on</dt><dd class="font-medium text-ink">${escapeHtml(formatDateTime(booking.payment.paidAt))}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-muted">Invoice</dt><dd class="font-medium text-ink">${escapeHtml(booking.payment.invoiceNo)}</dd></div>
                    </dl>
                </div>` : ''}

            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <h3 class="font-serif text-[17px] font-semibold text-wine-dark">Your Details</h3>
                    <div class="mt-2 space-y-1 rounded-xl border border-line/70 p-3.5 text-[11px]">
                        <p class="font-bold text-ink">${escapeHtml(booking.customer.name)}</p>
                        <p class="text-muted">${escapeHtml(booking.customer.email)}</p>
                        <p class="text-muted">${escapeHtml(booking.customer.phone)}</p>
                    </div>
                </div>
                <div>
                    <h3 class="font-serif text-[17px] font-semibold text-wine-dark">Notes for Vendor</h3>
                    <div class="mt-2 rounded-xl border border-line/70 p-3.5 text-[11px] leading-relaxed text-muted">
                        ${booking.notes ? escapeHtml(booking.notes) : 'No notes added.'}
                    </div>
                </div>
            </div>

            <div>
                <h3 class="font-serif text-[17px] font-semibold text-wine-dark">Status History</h3>
                <ul class="mt-3 space-y-3.5">${history}</ul>
            </div>
        </div>
        <div class="flex flex-wrap items-center justify-end gap-2 border-t border-line/70 bg-[#fffdfb] px-5 py-4 sm:px-6">
            ${actions}
        </div>`;
}

function bannerMarkup(tone, title, message, actions = '') {
    const tones = {
        success: 'border-[#c7e2cc] bg-[#f2f9f3] text-[#236336]',
        error: 'border-[#f5c2c7] bg-[#fdecec] text-[#8f2430]',
        info: 'border-[#f0d9a8] bg-[#fffaf0] text-[#7a5a14]',
    };
    const iconName = tone === 'error' ? 'alert' : (tone === 'info' ? 'clock' : 'circle-check');
    return `
        <div class="flex flex-col gap-3 rounded-xl border px-4 py-3.5 text-[11.5px] sm:flex-row sm:items-center sm:justify-between ${tones[tone] || tones.info}" role="status">
            <div class="flex items-start gap-2.5">
                <span class="mt-0.5 shrink-0">${icon(iconName, 'size-4')}</span>
                <div>
                    <p class="font-bold">${escapeHtml(title)}</p>
                    <p class="mt-0.5 leading-relaxed opacity-90">${escapeHtml(message)}</p>
                </div>
            </div>
            ${actions ? `<div class="flex shrink-0 flex-wrap items-center gap-1.5 pl-6 sm:pl-0">${actions}</div>` : ''}
        </div>`;
}

export function initMyBookings() {
    const root = document.getElementById('bookings-app');
    if (!root) return;

    const urls = {
        bookingsUrl: root.dataset.bookingsUrl || '/workspace/bookings',
        requestUrl: root.dataset.requestUrl || '/workspace/bookings?request=1',
        checkoutUrl: root.dataset.checkoutUrl || '/workspace/bookings/checkout',
        paymentSuccessUrl: root.dataset.paymentSuccessUrl || '/workspace/bookings/payment-success',
        invoicesUrl: root.dataset.invoicesUrl || '/workspace/bookings/invoices',
        vendorsUrl: root.dataset.vendorsUrl || '/vendors',
    };

    const listView = root.querySelector('[data-bookings-list-view]');
    const requestView = root.querySelector('[data-booking-request-view]');
    const params = new URLSearchParams(window.location.search);

    if (params.get('request') === '1') {
        listView.classList.add('hidden');
        requestView.classList.remove('hidden');
        document.title = 'New Booking Request — WeddingSphere';
        initBookingRequest(requestView, urls);
        window.scrollTo({ top: 0, behavior: 'auto' });
        return;
    }

    listView.classList.remove('hidden');
    requestView.classList.add('hidden');

    const list = root.querySelector('#booking-list');
    const loading = root.querySelector('#booking-loading');
    const empty = root.querySelector('#booking-empty');
    const tabsWrap = root.querySelector('#booking-tabs');
    const searchInput = root.querySelector('#booking-search');
    const sortBtn = root.querySelector('#sort-btn');
    const sortLabel = root.querySelector('#sort-label');
    const resetBtn = root.querySelector('#reset-filters');
    const countEl = root.querySelector('#booking-count');
    const banners = root.querySelector('#bookings-banners');
    const printBtn = root.querySelector('#print-bookings');

    const state = {
        tab: 'all',
        query: '',
        sort: 'asc',
        submittedRef: params.get('submitted') || null,
    };

    if (state.submittedRef) {
        const cleanUrl = `${window.location.pathname}${window.location.hash || ''}`;
        window.history.replaceState({}, document.title, cleanUrl);
    }

    // Detail modal (created once, kept outside the booking list).
    const modal = document.createElement('div');
    modal.id = 'booking-details-modal';
    modal.className = 'fixed inset-0 z-[70] hidden items-center justify-center bg-black/45 p-4 backdrop-blur-xs';
    modal.setAttribute('role', 'dialog');
    modal.setAttribute('aria-modal', 'true');
    modal.setAttribute('aria-label', 'Booking details');
    modal.innerHTML = '<div class="w-full max-w-2xl overflow-hidden rounded-2xl border border-line bg-white shadow-2xl" data-modal-panel></div>';
    document.body.appendChild(modal);
    const modalPanel = modal.querySelector('[data-modal-panel]');

    function openModal(reference) {
        const booking = getBookings().find((item) => item.reference === reference);
        if (!booking) return;
        modalPanel.innerHTML = modalDetails(booking, urls);
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.style.overflow = 'hidden';
        modal.querySelector('[data-modal-close]')?.focus();
    }

    function closeModal() {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.style.overflow = '';
    }

    modal.addEventListener('click', (event) => {
        if (event.target === modal || event.target.closest('[data-modal-close]')) {
            closeModal();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
    });

    function filteredBookings(bookings) {
        const query = state.query.trim().toLowerCase();
        const filtered = bookings.filter((booking) => {
            const inTab = state.tab === 'all' || statusMeta(booking.status).tab === state.tab;
            const haystack = [
                booking.reference,
                booking.vendor.name,
                booking.vendor.categoryLabel,
                booking.package.name,
                booking.eventName,
                booking.venue,
                ...(booking.addons || []).map((addon) => addon.name),
            ].join(' ').toLowerCase();
            return inTab && (!query || haystack.includes(query));
        });

        return filtered.sort((a, b) => {
            const first = `${a.weddingDate}`.localeCompare(`${b.weddingDate}`);
            return state.sort === 'asc' ? first : -first;
        });
    }

    function renderKpis(bookings) {
        const pending = bookings.filter((booking) => booking.status === 'pending_approval').length;
        const accepted = bookings.filter((booking) => booking.status === 'accepted').length;
        const paid = bookings.filter((booking) => booking.payment && booking.payment.status === 'paid');
        const committed = bookings
            .filter((booking) => ['accepted', 'deposit_paid', 'confirmed'].includes(booking.status))
            .reduce((sum, booking) => sum + Number(booking.pricing.total || 0), 0);
        const paidTotal = paid.reduce((sum, booking) => sum + Number(booking.payment.amount || 0), 0);
        const categories = new Set(bookings.map((booking) => booking.vendor.category)).size;
        const actionCount = pending + accepted;

        root.querySelector('#kpi-total').textContent = String(bookings.length);
        root.querySelector('#kpi-total-sub').textContent = `Across ${categories} categor${categories === 1 ? 'y' : 'ies'} · ${pending} awaiting approval`;
        root.querySelector('#kpi-committed').textContent = money(committed);
        root.querySelector('#kpi-committed-sub').textContent = `${accepted} accepted booking${accepted === 1 ? '' : 's'} awaiting deposit`;
        root.querySelector('#kpi-paid').textContent = money(paidTotal);
        root.querySelector('#kpi-paid-sub').textContent = `${paid.length} deposit${paid.length === 1 ? '' : 's'} paid and recorded`;
        const actionEl = root.querySelector('#kpi-action');
        actionEl.querySelector('span:last-child').textContent = actionCount === 0 ? 'Nothing needs attention' : `${actionCount} item${actionCount === 1 ? '' : 's'} need attention`;
        root.querySelector('#kpi-action-sub').textContent = `${pending} pending approval · ${accepted} deposit due`;
    }

    function renderTabs(bookings) {
        const counts = {
            all: bookings.length,
            pending: 0,
            accepted: 0,
            rejected: 0,
            deposit_paid: 0,
            confirmed: 0,
        };
        bookings.forEach((booking) => {
            const tab = statusMeta(booking.status).tab;
            if (counts[tab] !== undefined) counts[tab] += 1;
        });

        tabsWrap.innerHTML = STATUS_TABS.map((tab) => {
            const active = state.tab === tab.key;
            const classes = active
                ? 'rounded-full bg-wine-dark px-3 py-1.5 text-[11.5px] font-medium text-white shadow-xs transition'
                : 'rounded-full bg-chip px-3 py-1.5 text-[11.5px] font-medium text-[#4e3c42] transition hover:bg-[#ecdcd9] hover:text-wine';
            return `<button type="button" role="tab" aria-selected="${active}" data-tab="${tab.key}" class="${classes}">${escapeHtml(tab.label)} (${counts[tab.key]})</button>`;
        }).join('');
    }

    function renderBanners(bookings) {
        const parts = [];

        if (state.submittedRef) {
            const booking = bookings.find((item) => item.reference === state.submittedRef);
            if (booking) {
                parts.push(bannerMarkup(
                    'success',
                    `Booking request ${booking.reference} submitted`,
                    `Your request has been sent to ${booking.vendor.name}. It is waiting for vendor approval. No payment is needed now.`,
                    `<button type="button" class="${BTN.outline} !px-2.5 !py-1.5 !text-[11px]" data-dismiss-submitted>Dismiss</button>`
                ));
            }
        }

        bookings.forEach((booking) => {
            if (!booking.customerNotice || booking.customerNotice.seen) return;
            const notice = booking.customerNotice;
            const tone = notice.type === 'rejected' ? 'error' : (notice.type === 'accepted' ? 'success' : 'success');
            const title = notice.type === 'accepted'
                ? `Booking ${booking.reference} was accepted`
                : (notice.type === 'rejected' ? `Booking ${booking.reference} was rejected` : `Deposit received for ${booking.reference}`);
            const extra = notice.type === 'accepted'
                ? `<a href="${urls.checkoutUrl}?ref=${encodeURIComponent(booking.reference)}" class="${BTN.primary} !px-2.5 !py-1.5 !text-[11px]">${icon('lock', 'size-3')} Pay Deposit</a>`
                : `<button type="button" class="${BTN.outline} !px-2.5 !py-1.5 !text-[11px]" data-scroll-to="${escapeHtml(booking.reference)}">View Booking</button>`;
            parts.push(bannerMarkup(
                tone,
                title,
                notice.message,
                `${extra}<button type="button" class="${BTN.outline} !px-2.5 !py-1.5 !text-[11px]" data-dismiss-notice="${escapeHtml(booking.reference)}">Dismiss</button>`
            ));
        });

        banners.innerHTML = parts.join('');
        banners.classList.toggle('hidden', parts.length === 0);
    }

    function render() {
        const bookings = getBookings().slice().sort((a, b) => `${b.createdAt || ''}`.localeCompare(`${a.createdAt || ''}`));
        const visible = filteredBookings(bookings);

        loading.classList.add('hidden');
        list.classList.remove('hidden');

        renderKpis(bookings);
        renderTabs(bookings);
        renderBanners(bookings);

        list.innerHTML = visible.map((booking) => renderCard(booking, urls, state.submittedRef)).join('');
        const isEmpty = visible.length === 0;
        empty.classList.toggle('hidden', !isEmpty);
        list.classList.toggle('hidden', isEmpty);

        if (isEmpty) {
            empty.querySelector('h2').textContent = bookings.length === 0 ? 'You have no bookings yet' : 'No bookings match your search';
            if (bookings.length === 0) {
                empty.querySelector('p').innerHTML = 'When you send a booking request, it will appear here. <a href="' + escapeHtml(urls.requestUrl) + '" class="font-semibold text-wine underline">Create your first booking request</a>.';
            } else {
                empty.querySelector('p').textContent = 'Try another status, search word or clear the filters to see all of your bookings.';
            }
        }

        countEl.textContent = bookings.length === 0
            ? 'No bookings saved yet.'
            : `Showing ${visible.length} of ${bookings.length} booking${bookings.length === 1 ? '' : 's'}.`;
        sortLabel.textContent = state.sort === 'asc' ? 'Sort: Nearest event date' : 'Sort: Furthest event date';
        resetBtn.classList.toggle('hidden', state.tab === 'all' && !state.query.trim() && state.sort === 'asc');
    }

    tabsWrap.addEventListener('click', (event) => {
        const button = event.target.closest('[data-tab]');
        if (!button) return;
        state.tab = button.dataset.tab;
        render();
    });

    searchInput.addEventListener('input', (event) => {
        state.query = event.target.value;
        render();
    });

    sortBtn.addEventListener('click', () => {
        state.sort = state.sort === 'asc' ? 'desc' : 'asc';
        render();
    });

    resetBtn.addEventListener('click', () => {
        state.tab = 'all';
        state.query = '';
        state.sort = 'asc';
        searchInput.value = '';
        render();
    });

    list.addEventListener('click', (event) => {
        const detailsButton = event.target.closest('[data-details]');
        if (detailsButton) openModal(detailsButton.dataset.details);
    });

    banners.addEventListener('click', (event) => {
        const dismissSubmitted = event.target.closest('[data-dismiss-submitted]');
        if (dismissSubmitted) {
            state.submittedRef = null;
            render();
            return;
        }

        const dismissNotice = event.target.closest('[data-dismiss-notice]');
        if (dismissNotice) {
            markNoticeSeen(dismissNotice.dataset.dismissNotice);
            return;
        }

        const scrollToCard = event.target.closest('[data-scroll-to]');
        if (scrollToCard) {
            const card = document.getElementById(`booking-card-${scrollToCard.dataset.scrollTo}`);
            card?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });

    printBtn?.addEventListener('click', () => window.print());

    subscribe(render);
    window.addEventListener('pageshow', render);

    render();
}

initMyBookings();
